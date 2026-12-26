<?php
// ShodanClient: Scoring a vendor. A trait of ShodanClient: methods only; its constants and properties stay on the
// class.

trait ShodanClientScoring
{
    /**
     * The main scoring engine -- scores a vendor's domain by:
     * 1. Discovering subdomains
     * 2. Resolving all hostnames to unique IPs
     * 3. Querying Shodan for each IP
     * 4. Running DNS analysis
     * 5. Running 5 category analyzers
     * 6. Computing weighted final score + traffic light
     */
    public function scoreVendor(string $domain): ?array
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'Shodan integration is not configured';
            return null;
        }

        $domain = strtolower(trim($domain));

        // Check if the primary domain itself is excluded
        if ($this->isExcludedDomain($domain)) {
            $this->lastError = "Domain is in the excluded domains list: $domain";
            return null;
        }

        // Step 1: Discover subdomains (already filters excluded domains)
        $subdomains = $this->getSubdomains($domain);

        // Combine main domain + subdomains for resolution, then filter exclusions
        $allHostnames = array_unique(array_merge([$domain], $subdomains));
        if (!empty($this->excludedDomains)) {
            $allHostnames = array_values(array_filter($allHostnames, fn($h) => !$this->isExcludedDomain($h)));
            if (empty($allHostnames)) {
                $this->lastError = "All hostnames for $domain are excluded";
                return null;
            }
        }

        // Step 2: Resolve all hostnames to IPs
        $hostnameToIp = [];
        $ipToHostnames = [];

        // Resolve in batches (Shodan allows comma-separated)
        foreach (array_chunk($allHostnames, 10) as $batchIndex => $batch) {
            if ($batchIndex > 0) {
                usleep(self::API_DELAY_US);
            }
            $resolved = $this->resolveMultiple($batch);
            foreach ($resolved as $hostname => $ip) {
                if (!empty($ip)) {
                    $hostnameToIp[$hostname] = $ip;
                    $ipToHostnames[$ip][] = $hostname;
                }
            }
        }

        // Drop RFC1918 / reserved / loopback / link-local IPs. They are not
        // routable from the Internet, so no remotely-exploitable finding can
        // attach to them. Shodan occasionally returns these from stale or
        // split-horizon DNS records.
        foreach ($hostnameToIp as $hn => $ip) {
            if (!$this->isPublicIp($ip)) {
                unset($hostnameToIp[$hn], $ipToHostnames[$ip]);
                error_log("Shodan: Dropped non-public IP {$ip} ({$hn}) for {$domain}");
            }
        }

        // Attribution helper: Shodan's /dns/resolve is cached and can attribute an IP a
        // host no longer points to (e.g. after a move to Oracle Cloud WAAS / Cloudflare).
        // Cross-check each attribution against LIVE authoritative DNS and drop stale ones
        // -- but only on a positive contradiction (host resolves, and the IP isn't in the
        // live set); a failed/empty lookup keeps the data, so a DNS hiccup never nukes a scan.
        if ($this->verifyAttribution && !empty($hostnameToIp)) {
            // Bound total DNS time, but SCALE the budget to the host count. A flat 8s cap
            // silently skipped every host past ~#46 on a 100-host domain (measured ~0.18s
            // per live lookup), so late-listed stale attributions -- e.g. a Shodan-cached
            // Oracle WAAS edge on a subdomain near the end of the list -- survived unchecked.
            $numHosts = count($hostnameToIp);
            $deadline = microtime(true) + max(10.0, min(35.0, $numHosts * 0.30));
            // Fail fast on dead subdomains (NXDOMAIN) so they don't starve the budget.
            $prevRes = getenv('RES_OPTIONS');
            @putenv('RES_OPTIONS=timeout:2 attempts:1');
            $liveCache = [];
            $checked   = 0;
            foreach ($hostnameToIp as $hn => $ip) {
                if (microtime(true) > $deadline) {
                    break;
                }
                $checked++;
                if (!array_key_exists($hn, $liveCache)) {
                    $liveCache[$hn] = $this->liveResolve($hn);
                }
                $live = $liveCache[$hn];
                if (!empty($live) && !in_array($ip, $live, true)) {
                    unset($hostnameToIp[$hn]);
                    if (isset($ipToHostnames[$ip])) {
                        $ipToHostnames[$ip] = array_values(array_diff($ipToHostnames[$ip], [$hn]));
                        if (empty($ipToHostnames[$ip])) {
                            unset($ipToHostnames[$ip]);
                        }
                    }
                    error_log("Shodan attribution: dropped stale IP {$ip} for {$hn} (live: " . implode(',', $live) . ")");
                }
            }
            // Restore the resolver options for the rest of the process.
            @putenv($prevRes === false ? 'RES_OPTIONS' : "RES_OPTIONS={$prevRes}");
            // Never skip silently: if the budget ran out, say how many hosts went unchecked.
            if ($checked < $numHosts) {
                error_log("Shodan attribution: verified {$checked}/{$numHosts} hosts for {$domain}; "
                    . ($numHosts - $checked) . " unverified (DNS budget exhausted)");
            }
        }

        $uniqueIps = array_unique(array_values($hostnameToIp));

        if (empty($uniqueIps)) {
            $this->lastError = "Could not resolve domain: $domain";
            return null;
        }

        // Cap IPs to match the configured max subdomains setting
        $uniqueIps = array_slice($uniqueIps, 0, $this->maxSubdomains);

        // Step 2b: On-demand scan -- request Shodan to scan IPs that have no host data.
        // Shodan may not have scanned these IPs before, so we trigger a scan first,
        // wait briefly for results, then proceed with host queries as normal.
        if ($this->onDemandScan) {
            // Check which IPs Shodan already has data for
            $ipsNeedingScan = [];
            foreach ($uniqueIps as $ip) {
                $hostInfo = $this->getHostInfo($ip);
                if ($hostInfo === null) {
                    $ipsNeedingScan[] = $ip;
                }
                usleep(self::API_DELAY_US);
            }

            if (!empty($ipsNeedingScan)) {
                $scanResult = $this->requestScanMultiple($ipsNeedingScan);
                if ($scanResult['success']) {
                    // Wait for Shodan to process the scan. The /shodan/scan endpoint
                    // queues scans that typically complete within 1-5 minutes. We poll
                    // for up to 3 minutes with increasing intervals.
                    $scanId = $scanResult['scan_id'];
                    $maxWaitSeconds = 180;
                    $elapsed = 0;
                    $pollIntervals = [10, 10, 15, 15, 20, 20, 30, 30, 30];
                    $pollIndex = 0;

                    error_log("Shodan: Waiting for on-demand scan {$scanId} to complete (up to {$maxWaitSeconds}s)...");

                    while ($elapsed < $maxWaitSeconds) {
                        $sleepTime = $pollIntervals[$pollIndex] ?? 30;
                        sleep($sleepTime);
                        $elapsed += $sleepTime;
                        $pollIndex++;

                        // Check scan status via /shodan/scan/{id}
                        $status = $this->request("/shodan/scan/{$scanId}");
                        $scanStatus = $status['status'] ?? 'UNKNOWN';

                        if ($scanStatus === 'DONE') {
                            error_log("Shodan: On-demand scan {$scanId} completed after {$elapsed}s");
                            break;
                        }

                        error_log("Shodan: On-demand scan {$scanId} status: {$scanStatus} ({$elapsed}s elapsed)");
                    }

                    if ($elapsed >= $maxWaitSeconds) {
                        error_log("Shodan: On-demand scan {$scanId} did not complete within {$maxWaitSeconds}s, proceeding with available data");
                    }
                } else {
                    error_log("Shodan: On-demand scan request failed: " . $scanResult['message']);
                }
            }
        }

        // Step 3: Query each IP for host info
        $allPorts = [];
        $allVulns = [];
        $allServices = [];
        $allBanners = [];
        $hostResults = [];

        foreach ($uniqueIps as $ip) {
            if (!empty($hostResults)) {
                usleep(self::API_DELAY_US);
            }

            $hostInfo = $this->getHostInfo($ip);

            if ($hostInfo === null) {
                // Shodan might not have data for this IP -- skip
                continue;
            }

            $hostResults[$ip] = $hostInfo;

            // Determine subdomain(s) for this IP
            $hostSubdomains = $ipToHostnames[$ip] ?? [$domain];
            $primarySubdomain = $hostSubdomains[0] ?? $domain;

            // Extract open ports
            if (isset($hostInfo['ports']) && is_array($hostInfo['ports'])) {
                foreach ($hostInfo['ports'] as $port) {
                    $portKey = $ip . ':' . $port;
                    $allPorts[$portKey] = [
                        'ip' => $ip,
                        'port' => $port,
                        'is_high_risk' => isset(self::HIGH_RISK_PORTS[$port]),
                        'is_database' => isset(self::DATABASE_PORTS[$port]),
                        'subdomain' => $primarySubdomain,
                    ];
                }
            }

            // Extract vulnerabilities from host-level
            if (isset($hostInfo['vulns']) && is_array($hostInfo['vulns'])) {
                foreach ($hostInfo['vulns'] as $cve) {
                    if (!isset($allVulns[$cve])) {
                        $allVulns[$cve] = [
                            'cve_id' => $cve,
                            'ip' => $ip,
                            'cvss' => null,
                            'severity' => 'unknown',
                            'subdomain' => $primarySubdomain,
                            // Host-level `vulns` is a bare CVE-ID list with no
                            // confirmation detail, so treat as version-inferred
                            // until a banner-level entry (which carries Shodan's
                            // `verified` flag) overwrites it below.
                            'verified' => false,
                        ];
                    }
                }
            }

            // Extract services and banners from data array
            if (isset($hostInfo['data']) && is_array($hostInfo['data'])) {
                foreach ($hostInfo['data'] as $banner) {
                    // Skip banners older than configured max age -- Shodan keeps historical
                    // data for ports that may now be filtered/closed.
                    if ($this->bannerMaxAgeDays > 0) {
                        $bannerTs = $banner['timestamp'] ?? '';
                        if (!empty($bannerTs)) {
                            $bannerAge = time() - strtotime($bannerTs);
                            if ($bannerAge > $this->bannerMaxAgeDays * 86400) {
                                continue;
                            }
                        }
                    }

                    $port = $banner['port'] ?? 0;
                    $serviceName = $banner['product'] ?? $banner['_shodan']['module'] ?? 'unknown';
                    $transport = $banner['transport'] ?? 'tcp';

                    $allServices[] = [
                        'ip' => $ip,
                        'port' => $port,
                        'protocol' => $transport,
                        'service_name' => $serviceName,
                        'version' => $banner['version'] ?? null,
                        'subdomain' => $primarySubdomain,
                    ];

                    // Store full banner for category analysis
                    $banner['_ip'] = $ip;
                    $banner['_hostnames'] = $ipToHostnames[$ip] ?? [$domain];
                    $allBanners[] = $banner;

                    // Extract vulns from individual banners
                    if (isset($banner['vulns']) && is_array($banner['vulns'])) {
                        foreach ($banner['vulns'] as $cve => $vulnData) {
                            $cvss = null;
                            if (is_array($vulnData) && isset($vulnData['cvss'])) {
                                $cvss = (float)$vulnData['cvss'];
                            }

                            $allVulns[$cve] = [
                                'cve_id' => $cve,
                                'ip' => $ip,
                                'port' => $port,
                                'cvss' => $cvss,
                                'severity' => $this->cvssToSeverity($cvss),
                                'subdomain' => $primarySubdomain,
                                // Shodan sets `verified` true only when a check
                                // module actively confirmed the vuln; the common
                                // case (false/absent) is pure version-banner
                                // inference and a frequent false-positive source.
                                'verified' => (is_array($vulnData) && !empty($vulnData['verified'])),
                            ];
                        }
                    }
                }
            }
        }

        // Remove ports from $allPorts that have no fresh banners
        if ($this->bannerMaxAgeDays > 0) {
            $freshPortKeys = [];
            foreach ($allServices as $svc) {
                $freshPortKeys[$svc['ip'] . ':' . $svc['port']] = true;
            }
            $allPorts = array_filter($allPorts, function ($portData) use ($freshPortKeys) {
                return isset($freshPortKeys[$portData['ip'] . ':' . $portData['port']]);
            });
        }

        // Step 3b: Filter out non-proxied ports on CDN/WAF IPs.
        // CDN IPs (e.g. Cloudflare) only proxy web traffic; other ports Shodan reports
        // are actually filtered/unreachable (confirmed by nmap). Remove them so they
        // don't inflate open port counts or trigger false-positive findings.
        $cdnIps = [];
        $multiTenantCdnIps = [];
        $managedInfraIps = [];  // enterprise-cloud OR CDN/WAF/LB -- where curated CVEs are mitigated
        foreach ($hostResults as $ip => $hostInfo) {
            $isCdn = $this->isCdnIp($hostInfo);
            if ($isCdn) {
                $cdnIps[$ip] = true;
            }
            if ($this->isMultiTenantCdnIp($hostInfo)) {
                $multiTenantCdnIps[$ip] = true;
            }
            if ($isCdn || $this->isEnterpriseCloudIp($hostInfo)) {
                $managedInfraIps[$ip] = true;
            }
        }

        // Check if ALL IPs are behind CDN/WAF (e.g., fully proxied through Cloudflare).
        // Used to skip email security findings since CDN providers don't handle email.
        $allIpsBehindCdn = !empty($hostResults) && !empty($cdnIps) && count($cdnIps) === count($hostResults);

        if (!empty($cdnIps)) {
            // Filter ports: keep only CDN-proxied ports for CDN IPs
            $allPorts = array_filter($allPorts, function ($portData) use ($cdnIps) {
                if (isset($cdnIps[$portData['ip']])) {
                    return in_array($portData['port'], self::CDN_PROXIED_PORTS);
                }
                return true;
            });

            // Filter services on CDN IPs to only CDN-proxied ports
            $allServices = array_filter($allServices, function ($svc) use ($cdnIps) {
                if (isset($cdnIps[$svc['ip']])) {
                    return in_array($svc['port'], self::CDN_PROXIED_PORTS);
                }
                return true;
            });
            $allServices = array_values($allServices);

            // Filter banners on CDN IPs to only CDN-proxied ports
            $allBanners = array_filter($allBanners, function ($banner) use ($cdnIps) {
                $bannerIp = $banner['_ip'] ?? '';
                if (isset($cdnIps[$bannerIp])) {
                    return in_array($banner['port'] ?? 0, self::CDN_PROXIED_PORTS);
                }
                return true;
            });
            $allBanners = array_values($allBanners);

        }

        // Step 3c: Active TCP verification (nmap -sT equivalent). Shodan's port data
        // is historical and vantage-dependent, so it can report a port as open when
        // it is currently FILTERED (no handshake) or closed. Confirm every reported
        // port (except standard proxied web ports) with a real, concurrent TCP connect
        // from here, and drop any that don't complete the handshake -- then prune the
        // services/banners on those ports so they can't produce false-positive findings.
        if ($this->verifyOpenPorts && !empty($allPorts)) {
            $toVerify = [];
            foreach ($allPorts as $key => $pd) {
                if (!in_array((int) $pd['port'], self::ALWAYS_TRUST_PORTS, true)) {
                    $toVerify[$key] = $pd;
                }
            }
            if (!empty($toVerify)) {
                $confirmed = [];
                foreach ($this->filterOpenPorts(array_values($toVerify)) as $pd) {
                    $confirmed[$pd['ip'] . ':' . $pd['port']] = true;
                }
                $removed = []; // "ip:port" => true for ports that failed verification
                foreach ($toVerify as $key => $pd) {
                    $k = $pd['ip'] . ':' . $pd['port'];
                    if (empty($confirmed[$k])) {
                        unset($allPorts[$key]);
                        $removed[$k] = true;
                    }
                }
                if (!empty($removed)) {
                    error_log('Shodan: dropped ' . count($removed) . ' filtered/unreachable port(s) for ' . $domain . ' after active TCP check');
                    $allServices = array_values(array_filter($allServices, function ($s) use ($removed) {
                        return empty($removed[($s['ip'] ?? '') . ':' . ($s['port'] ?? 0)]);
                    }));
                    $allBanners = array_values(array_filter($allBanners, function ($b) use ($removed) {
                        return empty($removed[($b['_ip'] ?? '') . ':' . ($b['port'] ?? 0)]);
                    }));
                    // Drop CVEs tied to a port we could not confirm open. Host-level
                    // vulns (no port) are left to the existing keepVuln() logic.
                    $allVulns = array_filter($allVulns, function ($v) use ($removed) {
                        if (!isset($v['port']) || $v['port'] === null) return true;
                        return empty($removed[($v['ip'] ?? '') . ':' . ($v['port'] ?? 0)]);
                    });
                }
            }
        }

        // Drop CVE false positives in one pass. Runs unconditionally (not only
        // when isCdnIp ports were trimmed above) so it also covers CloudFront
        // edges detected solely by Server header / x-amz-cf-* response headers,
        // and non-routable IPs. See keepVuln() for the exact rules.
        $allVulns = array_filter(
            $allVulns,
            fn($vuln) => $this->keepVuln($vuln, $cdnIps, $multiTenantCdnIps, $managedInfraIps)
        );

        // Filter CVEs older than the configured minimum year
        if ($this->minCveYear > 0) {
            $preFilterCount = count($allVulns);
            $allVulns = array_filter($allVulns, fn($vuln) => !$this->isCveTooOld($vuln['cve_id'] ?? ''));
            $filtered = $preFilterCount - count($allVulns);
            if ($filtered > 0) {
                error_log("Shodan: Filtered {$filtered} CVEs older than {$this->minCveYear} for {$domain}");
            }
        }

        // Step 4: DNS analysis (free -- no API credits)
        $dnsData = $this->analyzeDNS($domain);

        // Step 5: Handle no-data scenario
        if (empty($hostResults)) {
            return $this->buildNoDataResult($domain, $uniqueIps, $subdomains, $dnsData);
        }

        // Step 5b: Active HTTPS probe. Shodan indexes by IP without SNI, so CDN/WAF
        // edges return default error responses that don't carry security headers
        // (HSTS, CSP, XFO, etc.). Actively probe each hostname with real SNI to
        // capture the real header posture and inject synthetic banners into the
        // pipeline so the existing header-aware analyzers light up for every
        // reachable subdomain, not just the few Shodan happens to see directly.
        $probeBanners = $this->probeActiveHeaders(array_keys($hostnameToIp), $hostnameToIp);
        if (!empty($probeBanners)) {
            $allBanners = array_merge($allBanners, $probeBanners);
        }

        // Step 6: Run 5 category analyzers
        $httpBanners = array_filter($allBanners, function ($b) {
            $module = $b['_shodan']['module'] ?? '';
            return in_array($b['port'] ?? 0, [80, 443, 8080, 8443])
                || stripos($module, 'http') !== false;
        });

        $portNumbers = array_unique(array_column(array_values($allPorts), 'port'));

        $tlsResult      = $this->analyzeTlsCrypto($allBanners, $domain);
        $networkResult   = $this->analyzeNetworkSecurity($hostResults, $portNumbers, $allBanners);
        $appResult       = $this->analyzeAppHardening($httpBanners, $portNumbers, $allServices);
        $vulnResult      = $this->analyzeVulnExposure(array_values($allVulns), $allServices);
        $emailResult     = $this->analyzeEmailSecurity($dnsData, $portNumbers, $allBanners, $allIpsBehindCdn);

        $categoryScores = [
            'tls_crypto'       => $tlsResult['score'],
            'network_security' => $networkResult['score'],
            'app_hardening'    => $appResult['score'],
            'vuln_exposure'    => $vulnResult['score'],
            'email_security'   => $emailResult['score'],
        ];

        // Gather all findings
        $allFindings = array_merge(
            $tlsResult['findings'],
            $networkResult['findings'],
            $appResult['findings'],
            $vulnResult['findings'],
            $emailResult['findings']
        );

        // Enrich findings missing IP/subdomain with context from the scan
        $firstIp = $uniqueIps[0] ?? null;
        $firstSub = $firstIp ? (($ipToHostnames[$firstIp] ?? [$domain])[0] ?? $domain) : $domain;
        foreach ($allFindings as &$f) {
            if (empty($f['ip']) && $firstIp) {
                $f['ip'] = $firstIp;
            }
            if (empty($f['subdomain'])) {
                // Look up subdomain from IP
                $fIp = $f['ip'] ?? $firstIp;
                $f['subdomain'] = $fIp ? (($ipToHostnames[$fIp] ?? [$domain])[0] ?? $domain) : $domain;
            }
        }
        unset($f);

        // Step 7: Compute weighted final score of the areas that were looked at (with clean posture bonus)
        $categoryScores = $this->checkedCategories($categoryScores, $allFindings);
        $notApplicable = $emailResult['applies'] ? [] : ['email_security'];
        $finalScore = $this->computeWeightedScore($categoryScores, $allFindings, $notApplicable);

        // Count positives/negatives
        $positiveCount = count(array_filter($allFindings, fn($f) => $f['type'] === 'positive'));
        $negativeCount = count(array_filter($allFindings, fn($f) => $f['type'] === 'negative'));

        // Classify vulns
        $vulnCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($allVulns as $vuln) {
            $sev = $vuln['severity'];
            if (isset($vulnCounts[$sev])) {
                $vulnCounts[$sev]++;
            }
        }

        // Step 8: How much was looked at, and the traffic light
        $coverage = $this->coverageOf($categoryScores, $notApplicable);
        $trafficLight = $this->determineTrafficLight($allFindings, $vulnCounts['critical'], $coverage);

        // Step 9: Extract technology fingerprints for 4th Party Risk
        $technologies = $this->extractTechnologies($allBanners, $hostResults, $dnsData, $domain, array_values($allVulns));

        return [
            'score'              => $finalScore,
            'traffic_light'      => $trafficLight,
            'coverage'           => $coverage,
            'not_applicable'     => $notApplicable,
            'category_scores'    => $categoryScores,
            'positive_count'     => $positiveCount,
            'negative_count'     => $negativeCount,
            'subdomains_scanned' => $subdomains,
            'findings'           => $allFindings,
            'open_ports'         => array_values($allPorts),
            'vulns'              => array_values($allVulns),
            'services'           => $allServices,
            'ip_addresses'       => $uniqueIps,
            'open_ports_count'   => count($allPorts),
            'vuln_count'         => count($allVulns),
            'critical_vulns'     => $vulnCounts['critical'],
            'high_vulns'         => $vulnCounts['high'],
            'medium_vulns'       => $vulnCounts['medium'],
            'low_vulns'          => $vulnCounts['low'],
            'dns_data'           => $dnsData,
            'technologies'       => $technologies,
        ];
    }
}
