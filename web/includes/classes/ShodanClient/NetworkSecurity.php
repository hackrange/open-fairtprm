<?php
// ShodanClient: Infrastructure-mitigated CVEs and the network security analyzer. A trait of ShodanClient: methods only;
// its constants and properties stay on the class.

trait ShodanClientNetworkSecurity
{
    /**
     * The set of infrastructure-mitigated CVE IDs (uppercased, keyed for O(1)
     * lookup): the INFRA_MITIGATED_CVES constant unioned with any extras configured
     * in app_config under 'shodan_infra_mitigated_cves' (JSON array). DB failures
     * are non-fatal -- the constant alone is a safe default.
     */
    private function infraMitigatedCves(): array
    {
        if ($this->infraMitigatedCveCache !== null) {
            return $this->infraMitigatedCveCache;
        }
        $set = [];
        foreach (self::INFRA_MITIGATED_CVES as $c) {
            $set[strtoupper($c)] = true;
        }
        try {
            $db = Database::getInstance();
            $row = $db->fetchOne(
                'SELECT config_value FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_infra_mitigated_cves']
            );
            if ($row && !empty($row['config_value'])) {
                $custom = json_decode($row['config_value'], true);
                if (is_array($custom)) {
                    foreach ($custom as $c) {
                        if (is_string($c) && $c !== '') {
                            $set[strtoupper(trim($c))] = true;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Defaults suffice; managed-infra CVE suppression still works offline.
        }
        return $this->infraMitigatedCveCache = $set;
    }

    /**
     * True if a CVE ID is on the infrastructure-mitigated / version-inference list.
     */
    private function isInfraMitigatedCve(string $cveId): bool
    {
        $cveId = strtoupper(trim($cveId));
        if ($cveId === '') {
            return false;
        }
        return isset($this->infraMitigatedCves()[$cveId]);
    }

    /**
     * Analyzes network security posture.
     * Weight: 20%
     */
    private function analyzeNetworkSecurity(array $hostResults, array $ports, array $banners): array
    {
        $score = 50;
        $findings = [];

        $wafDetected = false;
        $wafName = '';
        $wafIp = null;
        $wafSub = null;
        $wafProof = [];
        $wafSubs = [];

        // Check for WAF/CDN via headers, server name, and ASN
        foreach ($banners as $banner) {
            $ip = $banner['_ip'] ?? '';
            $hostnames = $banner['_hostnames'] ?? [];
            $subdomain = $hostnames[0] ?? null;

            // Check HTTP headers for WAF signatures
            $lowerHeaders = $this->extractHttpHeaders($banner);
            if (!empty($lowerHeaders)) {
                foreach (self::WAF_CDN_PATTERNS['headers'] as $headerKey => $name) {
                    if (isset($lowerHeaders[$headerKey])) {
                        if (!$wafDetected) {
                            $wafIp = $ip;
                            $wafSub = $subdomain;
                            $hdrVal = $lowerHeaders[$headerKey];
                            if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                            $wafProof = ['Detection Method' => "HTTP Header: $headerKey", 'Header Value' => substr($hdrVal, 0, 200)];
                        }
                        if (!empty($subdomain) && !in_array($subdomain, $wafSubs)) {
                            $wafSubs[] = $subdomain;
                        }
                        $wafDetected = true;
                        $wafName = $name;
                        break;
                    }
                }
            }

            // Check Server header
            $server = strtolower($banner['http']['server'] ?? $banner['product'] ?? '');
            if (!empty($server)) {
                foreach (self::WAF_CDN_PATTERNS['server'] as $pattern => $name) {
                    if (stripos($server, $pattern) !== false) {
                        if (!$wafDetected) {
                            $wafIp = $ip;
                            $wafSub = $subdomain;
                            $wafProof = ['Detection Method' => 'Server Header', 'Server' => $server];
                        }
                        if (!empty($subdomain) && !in_array($subdomain, $wafSubs)) {
                            $wafSubs[] = $subdomain;
                        }
                        $wafDetected = true;
                        $wafName = $name;
                        break;
                    }
                }
            }
        }

        // Count total unique HTTP subdomains for proportional WAF scoring
        $httpSubdomains = [];
        foreach ($banners as $b) {
            if (!empty($b['http'])) {
                $sub = ($b['_hostnames'][0] ?? null);
                if (!empty($sub)) $httpSubdomains[$sub] = true;
            }
        }
        $totalHttpSubs = count($httpSubdomains);

        // Check ASN/org for WAF/CDN and cloud hosting
        $enterpriseCloud = false;
        $cloudProvider = '';
        $cloudIp = null;
        $cloudOrg = '';
        $cloudIsp = '';
        $residentialISP = false;
        $residentialIp = null;
        $residentialOrg = '';

        foreach ($hostResults as $ip => $hostInfo) {
            $org = strtolower($hostInfo['org'] ?? '');
            $isp = strtolower($hostInfo['isp'] ?? '');

            // WAF/CDN via ASN
            foreach (self::WAF_CDN_PATTERNS['asn_org'] as $pattern => $name) {
                if (stripos($org, $pattern) !== false || stripos($isp, $pattern) !== false) {
                    if (!$wafDetected) {
                        $wafIp = $ip;
                        $wafProof = ['Detection Method' => 'ASN/Organization', 'Organization' => $org];
                    }
                    $wafDetected = true;
                    $wafName = $name;
                }
            }

            // Enterprise cloud
            foreach (self::ENTERPRISE_CLOUD as $pattern => $name) {
                if (stripos($org, $pattern) !== false || stripos($isp, $pattern) !== false) {
                    $enterpriseCloud = true;
                    $cloudProvider = $name;
                    $cloudIp = $ip;
                    $cloudOrg = $org;
                    $cloudIsp = $isp;
                    break;
                }
            }

            // Residential ISP
            foreach (self::RESIDENTIAL_ISPS as $pattern) {
                if (stripos($org, $pattern) !== false || stripos($isp, $pattern) !== false) {
                    $residentialISP = true;
                    $residentialIp = $ip;
                    $residentialOrg = $org ?: $isp;
                    break;
                }
            }
        }

        // Positive signals using configurable points
        $c = 'network_security';

        if ($wafDetected) {
            $basePts = $this->pts($c, 'waf_cdn_detected');
            $wafCount = count($wafSubs);
            $p = ($totalHttpSubs <= 1 || $wafCount <= 0) ? $basePts : (int)round($basePts * $wafCount / $totalHttpSubs);
            $score += $p;
            $wafProofFinal = $wafProof ?: null;
            if (count($wafSubs) > 1 && is_array($wafProofFinal)) {
                $wafProofFinal['Observed Subdomains'] = implode(', ', $wafSubs);
            }
            if ($totalHttpSubs > 1 && is_array($wafProofFinal)) {
                $pct = round(100 * $wafCount / $totalHttpSubs);
                $wafProofFinal['Adoption'] = "{$wafCount} of {$totalHttpSubs} HTTP hosts ({$pct}%)";
            }
            $findings[] = $this->makeFinding($c, 'waf_cdn_detected', 'positive', $p, 'high', 'WAF/CDN Detected', "Protected by {$wafName}", $wafIp, null, $wafSub, $wafProofFinal);
        }

        if ($enterpriseCloud) {
            $p = $this->pts($c, 'enterprise_cloud');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'enterprise_cloud', 'positive', $p, 'medium', 'Enterprise Cloud Hosting', "Hosted on {$cloudProvider}", $cloudIp, null, null, ['ASN Organization' => $cloudOrg, 'ISP' => $cloudIsp]);
        }

        // Check if only standard web ports
        $nonStandardPorts = array_diff($ports, self::STANDARD_WEB_PORTS);
        if (empty($nonStandardPorts) && !empty($ports)) {
            $p = $this->pts($c, 'standard_ports_only');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'standard_ports_only', 'positive', $p, 'high', 'Standard Ports Only', 'Only standard web ports (80, 443, 8080, 8443) are open', null, null, null, ['Open Ports' => implode(', ', $ports)]);
        }

        // Minimal open ports
        if (count($ports) > 0 && count($ports) <= 3) {
            $p = $this->pts($c, 'minimal_ports');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'minimal_ports', 'positive', $p, 'high', 'Minimal Open Ports', 'Only ' . count($ports) . ' port(s) open', null, null, null, ['Open Ports' => implode(', ', $ports)]);
        }

        // Negative signals
        $perPortPts = abs($this->pts($c, 'high_risk_port'));
        $highRiskDeduct = 0;
        $highRiskCap = $perPortPts * 4;
        foreach ($ports as $port) {
            if (isset(self::HIGH_RISK_PORTS[$port])) {
                $deduct = min($perPortPts, $highRiskCap - $highRiskDeduct);
                if ($deduct > 0) {
                    $highRiskDeduct += $deduct;
                    $score -= $deduct;
                    $findings[] = $this->makeFinding($c, 'high_risk_port_' . $port, 'negative', -$deduct, 'high', 'High-Risk Port Open: ' . self::HIGH_RISK_PORTS[$port], 'Port ' . $port . ' (' . self::HIGH_RISK_PORTS[$port] . ') is exposed to the internet', null, $port, null, ['Port' => $port, 'Service' => self::HIGH_RISK_PORTS[$port]]);
                }
            }
        }

        $perDbPts = abs($this->pts($c, 'db_port'));
        $dbDeduct = 0;
        $dbCap = $perDbPts * 4;
        foreach ($ports as $port) {
            if (isset(self::DATABASE_PORTS[$port])) {
                $deduct = min($perDbPts, $dbCap - $dbDeduct);
                if ($deduct > 0) {
                    $dbDeduct += $deduct;
                    $score -= $deduct;
                    $findings[] = $this->makeFinding($c, 'db_port_' . $port, 'negative', -$deduct, 'high', 'Database Port Exposed: ' . self::DATABASE_PORTS[$port], 'Port ' . $port . ' (' . self::DATABASE_PORTS[$port] . ') is exposed to the internet', null, $port, null, ['Port' => $port, 'Service' => self::DATABASE_PORTS[$port]]);
                }
            }
        }

        // Shared hosting detection
        // Skip if WAF/CDN detected -- Cloudflare uses ports 2082-2096 for its own services,
        // and detecting cPanel/WHM on CDN IPs is a false positive.
        $sharedHosting = false;
        $sharedIp = null;
        $sharedProof = [];
        if (!$wafDetected) {
            foreach ($ports as $port) {
                if (in_array($port, self::SHARED_HOSTING_PORTS)) {
                    $sharedHosting = true;
                    $sharedProof = ['Detection' => "Control panel port $port detected"];
                    break;
                }
            }
            if (!$sharedHosting) {
                foreach ($banners as $banner) {
                    $product = strtolower($banner['product'] ?? '');
                    foreach (self::SHARED_HOSTING_PRODUCTS as $pattern) {
                        if (stripos($product, $pattern) !== false) {
                            $sharedHosting = true;
                            $sharedIp = $banner['_ip'] ?? null;
                            $sharedProof = ['Detection' => "Product '$product' detected"];
                            break 2;
                        }
                    }
                }
            }
            if ($sharedHosting) {
                $p = $this->pts($c, 'shared_hosting');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'shared_hosting', 'negative', $p, 'high', 'Shared Hosting Detected', 'cPanel/WHM/Plesk control panel ports or products detected', $sharedIp, null, null, $sharedProof ?: null);
            }
        }

        // Residential ISP
        if ($residentialISP) {
            $p = $this->pts($c, 'residential_isp');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'residential_isp', 'negative', $p, 'medium', 'Residential ISP', 'Server appears to be hosted on a residential internet connection', $residentialIp, null, null, ['ISP/Organization' => $residentialOrg]);
        }

        // Many open ports
        // Skip if WAF/CDN detected -- CDN providers like Cloudflare have many ports open by design
        if (count($ports) > 10 && !$wafDetected) {
            $p = $this->pts($c, 'many_open_ports');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'many_open_ports', 'negative', $p, 'high', 'Many Open Ports', count($ports) . ' ports are open (>10 suggests poor network hardening)', null, null, null, ['Port Count' => count($ports), 'Open Ports' => implode(', ', $ports)]);
        }

        // Direct origin exposure (single IP, no WAF)
        if (count($hostResults) === 1 && !$wafDetected) {
            $singleIp = array_key_first($hostResults);
            $p = $this->pts($c, 'direct_origin');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'direct_origin', 'negative', $p, 'medium', 'Direct Origin Exposure', 'Single IP with no CDN/WAF detected -- origin server directly exposed', $singleIp, null, null, ['IP Address' => $singleIp, 'Note' => 'No CDN/WAF headers or ASN detected']);
        }

        // Absence-of-bad positives (same pattern as no_admin_panels / no_cves)
        if ($highRiskDeduct === 0 && !empty($ports)) {
            $p = $this->pts($c, 'no_high_risk_ports');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_high_risk_ports', 'positive', $p, 'high', 'No High-Risk Ports Detected', 'No high-risk service ports (RDP, Telnet, FTP, etc.) are exposed');
        }
        if ($dbDeduct === 0 && !empty($ports)) {
            $p = $this->pts($c, 'no_db_ports');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_db_ports', 'positive', $p, 'high', 'No Database Ports Exposed', 'No database ports (MySQL, PostgreSQL, MongoDB, etc.) are exposed');
        }

        return ['score' => max(0, min(100, $score)), 'findings' => $findings];
    }
}
