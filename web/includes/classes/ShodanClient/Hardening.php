<?php
// ShodanClient: Category analyzers: application hardening and vulnerability exposure. A trait of ShodanClient: methods
// only; its constants and properties stay on the class.

trait ShodanClientHardening
{
    /**
     * Analyzes application hardening via HTTP banners.
     * Weight: 20%
     */
    private function analyzeAppHardening(array $httpBanners, array $ports, array $services): array
    {
        $score = 50;
        $findings = [];

        // Track flags + source info (ip/port/subdomain) for each signal
        $flags = [];
        $src = []; // $src['signal_name'] = ['ip' => ..., 'sub' => ..., 'port' => ...]

        $adminPanelCount = 0;
        $dbUiCount = 0;
        $detectedAdminPanels = [];  // name => ['ip' => ..., 'port' => ..., 'sub' => ...]
        $detectedDbUis = [];        // name => ['ip' => ..., 'port' => ..., 'sub' => ...]

        foreach ($httpBanners as $banner) {
            $ip = $banner['_ip'] ?? '';
            $port = $banner['port'] ?? 0;
            $hostnames = $banner['_hostnames'] ?? [];
            $subdomain = $hostnames[0] ?? null;
            $bi = ['ip' => $ip, 'sub' => $subdomain, 'port' => $port];

            $product = strtolower($banner['product'] ?? '');
            $title = strtolower($banner['http']['title'] ?? '');
            $serverHeader = strtolower($banner['http']['server'] ?? '');

            // Helper to record first source + proof for a flag, accumulating subdomains
            $setFlag = function(string $key, array $proof = []) use (&$flags, &$src, $bi) {
                if (empty($flags[$key])) {
                    $flags[$key] = true;
                    $src[$key] = $bi;
                    $src[$key]['proof'] = $proof;
                    $src[$key]['allSubs'] = !empty($bi['sub']) ? [$bi['sub']] : [];
                } else {
                    $sub = $bi['sub'] ?? '';
                    if (!empty($sub) && !in_array($sub, $src[$key]['allSubs'])) {
                        $src[$key]['allSubs'][] = $sub;
                    }
                }
            };

            // Check headers (parsed from banner.data since Shodan doesn't populate http.headers)
            $lowerHeaders = $this->extractHttpHeaders($banner);

            // Server version disclosure -- skip managed edges (CDN/WAF/LB) whose
            // Server header version is fixed by the provider and not removable by
            // the vendor (e.g. AWS ELB always emits "awselb/2.0"). Penalizing it
            // would flag infrastructure the vendor cannot change.
            if (!empty($serverHeader)
                && preg_match('/\d+\.\d+/', $serverHeader)
                && !$this->isManagedEdgeServer($serverHeader)) {
                $setFlag('version_disclosure', ['Server Header' => $serverHeader]);
            }

            // Security headers (safely convert header values to strings)
            if (isset($lowerHeaders['content-security-policy'])) {
                $hdrVal = $lowerHeaders['content-security-policy'];
                if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                $setFlag('csp', ['Content-Security-Policy' => substr($hdrVal, 0, 300)]);
            }
            if (isset($lowerHeaders['x-frame-options'])) {
                $hdrVal = $lowerHeaders['x-frame-options'];
                if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                $setFlag('xfo', ['X-Frame-Options' => $hdrVal]);
            }
            if (isset($lowerHeaders['x-content-type-options'])) {
                $hdrVal = $lowerHeaders['x-content-type-options'];
                if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                $setFlag('xcto', ['X-Content-Type-Options' => $hdrVal]);
            }
            if (isset($lowerHeaders['referrer-policy'])) {
                $hdrVal = $lowerHeaders['referrer-policy'];
                if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                $setFlag('referrer', ['Referrer-Policy' => $hdrVal]);
            }
            if (isset($lowerHeaders['permissions-policy'])) {
                $hdrVal = $lowerHeaders['permissions-policy'];
                if (is_array($hdrVal)) $hdrVal = implode(', ', $hdrVal);
                $setFlag('permissions', ['Permissions-Policy' => substr($hdrVal, 0, 300)]);
            }

            // Default page detection
            foreach (self::DEFAULT_PAGES as $pattern) {
                if (stripos($title, $pattern) !== false) {
                    $setFlag('default_page', ['Page Title' => $title]);
                    break;
                }
            }

            // Directory listing
            if (stripos($title, 'index of /') !== false) {
                $setFlag('directory_listing', ['Page Title' => $title]);
            }

            // Swagger/OpenAPI
            if (stripos($title, 'swagger') !== false || stripos($title, 'openapi') !== false) {
                $setFlag('swagger', ['Page Title' => $title]);
            }

            // Admin panel detection
            foreach (self::ADMIN_PANELS as $pattern => $name) {
                if (stripos($product, $pattern) !== false || stripos($title, $pattern) !== false) {
                    if (!isset($detectedAdminPanels[$name])) {
                        $detectedAdminPanels[$name] = array_merge($bi, ['proof' => ['Detected' => $name, 'Product' => $product ?: '-', 'Page Title' => $title ?: '-']]);
                        $adminPanelCount++;
                    }
                    break;
                }
            }

            // Database UI detection
            foreach (self::DATABASE_UIS as $pattern => $name) {
                if (stripos($product, $pattern) !== false || stripos($title, $pattern) !== false) {
                    if (!isset($detectedDbUis[$name])) {
                        $detectedDbUis[$name] = array_merge($bi, ['proof' => ['Detected' => $name, 'Product' => $product ?: '-', 'Page Title' => $title ?: '-']]);
                        $dbUiCount++;
                    }
                    break;
                }
            }
        }

        // Count total unique HTTP subdomains for proportional scoring
        $httpSubdomains = [];
        foreach ($httpBanners as $b) {
            $sub = ($b['_hostnames'][0] ?? null);
            if (!empty($sub)) $httpSubdomains[$sub] = true;
        }
        $totalHttpSubs = count($httpSubdomains);

        // Scale signal points by adoption rate across HTTP subdomains
        $adoptionPts = function(string $flagKey, int $basePts) use (&$src, $totalHttpSubs) {
            if ($totalHttpSubs <= 1) return $basePts;
            $detected = count($src[$flagKey]['allSubs'] ?? []);
            if ($detected <= 0) return $basePts;
            return (int)round($basePts * $detected / $totalHttpSubs);
        };

        // Helpers to get source info and proof for a flag
        $s = function(string $key) use (&$src): array { return $src[$key] ?? []; };
        $prf = function(string $key) use (&$src, $totalHttpSubs) {
            $proof = $src[$key]['proof'] ?? null;
            $allSubs = $src[$key]['allSubs'] ?? [];
            $detected = count($allSubs);
            if ($totalHttpSubs > 1 && is_array($proof)) {
                if ($detected > 1) {
                    $proof['Observed Subdomains'] = implode(', ', $allSubs);
                }
                $pct = round(100 * $detected / $totalHttpSubs);
                $proof['Adoption'] = "{$detected} of {$totalHttpSubs} HTTP hosts ({$pct}%)";
            } elseif ($detected > 1 && is_array($proof)) {
                $proof['Observed Subdomains'] = implode(', ', $allSubs);
            }
            return $proof;
        };

        // Positive signals using configurable points
        $c = 'app_hardening';

        // Proportional: award points based on how many subdomains do NOT disclose version
        if (!empty($httpBanners)) {
            $disclosingSubs = count($src['version_disclosure']['allSubs'] ?? []);
            $nonDisclosing = max(0, $totalHttpSubs - $disclosingSubs);
            if ($nonDisclosing > 0 && $totalHttpSubs > 0) {
                $basePts = $this->pts($c, 'no_version_disclosure');
                $p = ($totalHttpSubs <= 1) ? $basePts : (int)round($basePts * $nonDisclosing / $totalHttpSubs);
                $proof = null;
                if ($totalHttpSubs > 1) {
                    $pct = round(100 * $nonDisclosing / $totalHttpSubs);
                    $proof = ['Adoption' => "{$nonDisclosing} of {$totalHttpSubs} HTTP hosts ({$pct}%)"];
                }
                $findings[] = $this->makeFinding($c, 'no_version_disclosure', 'positive', $p, 'high', 'No Server Version Disclosure', 'Server header does not reveal software version', null, null, null, $proof);
                $score += $p;
            }
        }

        if (!empty($flags['csp'])) {
            $p = $adoptionPts('csp', $this->pts($c, 'csp_present'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'csp_present', 'positive', $p, 'high', 'Content Security Policy', 'CSP header is present', $s('csp')['ip'] ?? null, $s('csp')['port'] ?? null, $s('csp')['sub'] ?? null, $prf('csp'));
        }

        if (!empty($flags['xfo'])) {
            $p = $adoptionPts('xfo', $this->pts($c, 'x_frame_options'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'x_frame_options', 'positive', $p, 'high', 'X-Frame-Options', 'Clickjacking protection header present', $s('xfo')['ip'] ?? null, $s('xfo')['port'] ?? null, $s('xfo')['sub'] ?? null, $prf('xfo'));
        }

        if (!empty($flags['xcto'])) {
            $p = $adoptionPts('xcto', $this->pts($c, 'x_content_type'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'x_content_type', 'positive', $p, 'high', 'X-Content-Type-Options', 'MIME type sniffing protection present', $s('xcto')['ip'] ?? null, $s('xcto')['port'] ?? null, $s('xcto')['sub'] ?? null, $prf('xcto'));
        }

        if (!empty($flags['referrer'])) {
            $p = $adoptionPts('referrer', $this->pts($c, 'referrer_policy'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'referrer_policy', 'positive', $p, 'high', 'Referrer-Policy', 'Referrer policy header present', $s('referrer')['ip'] ?? null, $s('referrer')['port'] ?? null, $s('referrer')['sub'] ?? null, $prf('referrer'));
        }

        if (!empty($flags['permissions'])) {
            $p = $adoptionPts('permissions', $this->pts($c, 'permissions_policy'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'permissions_policy', 'positive', $p, 'high', 'Permissions-Policy', 'Permissions policy header present', $s('permissions')['ip'] ?? null, $s('permissions')['port'] ?? null, $s('permissions')['sub'] ?? null, $prf('permissions'));
        }

        // Proportional: award points based on how many subdomains do NOT show default pages
        if (!empty($httpBanners)) {
            $defaultSubs = count($src['default_page']['allSubs'] ?? []);
            $nonDefault = max(0, $totalHttpSubs - $defaultSubs);
            if ($nonDefault > 0 && $totalHttpSubs > 0) {
                $basePts = $this->pts($c, 'no_default_page');
                $p = ($totalHttpSubs <= 1) ? $basePts : (int)round($basePts * $nonDefault / $totalHttpSubs);
                $proof = null;
                if ($totalHttpSubs > 1) {
                    $pct = round(100 * $nonDefault / $totalHttpSubs);
                    $proof = ['Adoption' => "{$nonDefault} of {$totalHttpSubs} HTTP hosts ({$pct}%)"];
                }
                $findings[] = $this->makeFinding($c, 'no_default_page', 'positive', $p, 'high', 'No Default Pages', 'No default/welcome pages detected', null, null, null, $proof);
                $score += $p;
            }
        }

        if ($adminPanelCount === 0 && !empty($httpBanners)) {
            $p = $this->pts($c, 'no_admin_panels');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_admin_panels', 'positive', $p, 'high', 'No Admin Interfaces Exposed', 'No exposed admin panels detected');
        }

        // Negative signals (proportional to affected hosts)
        if (!empty($flags['version_disclosure'])) {
            $p = $adoptionPts('version_disclosure', $this->pts($c, 'version_disclosure'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'version_disclosure', 'negative', $p, 'high', 'Server Version Disclosed', 'Server header reveals software version information', $s('version_disclosure')['ip'] ?? null, $s('version_disclosure')['port'] ?? null, $s('version_disclosure')['sub'] ?? null, $prf('version_disclosure'));
        }

        $perPanelPts = abs($this->pts($c, 'admin_panel'));
        $adminDeduct = 0;
        $adminCap = $perPanelPts * 2;
        foreach ($detectedAdminPanels as $panel => $panelSrc) {
            $deduct = min($perPanelPts, $adminCap - $adminDeduct);
            if ($deduct > 0) {
                $adminDeduct += $deduct;
                $score -= $deduct;
                $findings[] = $this->makeFinding($c, 'admin_panel_' . strtolower(str_replace(' ', '_', $panel)), 'negative', -$deduct, 'high', 'Admin Panel Exposed: ' . $panel, $panel . ' admin interface is exposed to the internet', $panelSrc['ip'] ?? null, $panelSrc['port'] ?? null, $panelSrc['sub'] ?? null, $panelSrc['proof'] ?? null);
            }
        }

        $perDbUiPts = abs($this->pts($c, 'db_ui'));
        $dbUiDeduct = 0;
        $dbUiCap = $perDbUiPts * 2;
        foreach ($detectedDbUis as $ui => $uiSrc) {
            $deduct = min($perDbUiPts, $dbUiCap - $dbUiDeduct);
            if ($deduct > 0) {
                $dbUiDeduct += $deduct;
                $score -= $deduct;
                $findings[] = $this->makeFinding($c, 'db_ui_' . strtolower(str_replace(' ', '_', $ui)), 'negative', -$deduct, 'high', 'Database UI Exposed: ' . $ui, $ui . ' is exposed to the internet', $uiSrc['ip'] ?? null, $uiSrc['port'] ?? null, $uiSrc['sub'] ?? null, $uiSrc['proof'] ?? null);
            }
        }

        if (!empty($flags['default_page'])) {
            $p = $adoptionPts('default_page', $this->pts($c, 'default_page'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'default_page', 'negative', $p, 'high', 'Default Page Detected', 'Server is showing a default/welcome page', $s('default_page')['ip'] ?? null, $s('default_page')['port'] ?? null, $s('default_page')['sub'] ?? null, $prf('default_page'));
        }

        if (!empty($flags['directory_listing'])) {
            $p = $adoptionPts('directory_listing', $this->pts($c, 'directory_listing'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'directory_listing', 'negative', $p, 'high', 'Directory Listing Enabled', 'Web server directory listing is enabled', $s('directory_listing')['ip'] ?? null, $s('directory_listing')['port'] ?? null, $s('directory_listing')['sub'] ?? null, $prf('directory_listing'));
        }

        if (!empty($flags['swagger'])) {
            $p = $adoptionPts('swagger', $this->pts($c, 'swagger_exposed'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'swagger_exposed', 'negative', $p, 'high', 'Swagger/OpenAPI Exposed', 'API documentation (Swagger/OpenAPI) is publicly accessible', $s('swagger')['ip'] ?? null, $s('swagger')['port'] ?? null, $s('swagger')['sub'] ?? null, $prf('swagger'));
        }

        return ['score' => max(0, min(100, $score)), 'findings' => $findings];
    }

    /**
     * Analyzes vulnerability exposure from CVE data and software versions.
     * Weight: 20%
     */
    private function analyzeVulnExposure(array $vulns, array $services): array
    {
        $score = 50;
        $findings = [];

        // Only CONFIRMED (verified) CVEs move the score. Version-inferred CVEs are
        // the dominant external-scan false positive (e.g. backported distro patches
        // that keep the original version string), so they are surfaced in the report
        // but never deducted. Split the input up front.
        $verifiedVulns = array_values(array_filter($vulns, fn($v) => !empty($v['verified'])));
        $inferredCount = count($vulns) - count($verifiedVulns);

        // Count CONFIRMED CVEs by severity (these drive the deductions below) and
        // collect their IDs for proof data.
        $criticalCount = 0;
        $highCount = 0;
        $mediumCount = 0;
        $lowCount = 0;
        $critCveIds = [];
        $highCveIds = [];
        $medCveIds = [];
        $lowCveIds = [];

        foreach ($verifiedVulns as $vuln) {
            $cvss = $vuln['cvss'] ?? null;
            $severity = $vuln['severity'] ?? $this->cvssToSeverity($cvss);
            $cveId = $vuln['cve_id'] ?? '';
            switch ($severity) {
                case 'critical': $criticalCount++; $critCveIds[] = $cveId; break;
                case 'high':     $highCount++;     $highCveIds[] = $cveId; break;
                case 'medium':   $mediumCount++;   $medCveIds[]  = $cveId; break;
                case 'low':      $lowCount++;      $lowCveIds[]  = $cveId; break;
            }
        }

        $verifiedTotal = count($verifiedVulns);
        $c = 'vuln_exposure';

        // When CVEs were excluded for inadequate validation, note it on whichever
        // finding we emit so the score stays explainable next to the report's
        // low-fidelity (not-counted) table.
        $inferredNote = $inferredCount > 0
            ? ['CVEs not validated' => $inferredCount . ' (version-inferred; not scored)']
            : [];

        // Positive: no VALIDATED CVEs. Version-inferred hosts still count as clean
        // here, since those findings lack the validation needed to confirm the
        // vulnerability and are deliberately excluded from scoring.
        if ($verifiedTotal === 0) {
            $p = $this->pts($c, 'no_cves');
            $score += $p;
            if ($inferredCount > 0) {
                $findings[] = $this->makeFinding($c, 'no_cves', 'positive', $p, 'high', 'No Validated CVEs', 'No validated vulnerabilities detected. ' . $inferredCount . ' version-inferred CVE' . ($inferredCount === 1 ? '' : 's') . ' observed but not validated, so excluded from the score.', null, null, null, array_merge(['Hosts Scanned' => count($services) . ' services across all IPs'], $inferredNote));
            } else {
                $findings[] = $this->makeFinding($c, 'no_cves', 'positive', $p, 'high', 'No CVEs Detected', 'No known vulnerabilities detected across all hosts', null, null, null, ['Hosts Scanned' => count($services) . ' services across all IPs']);
            }
        } elseif ($verifiedTotal <= 3 && $criticalCount === 0 && $highCount === 0) {
            $p = $this->pts($c, 'low_cve_count');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'low_cve_count', 'positive', $p, 'high', 'Low Validated CVE Count', "Only {$verifiedTotal} non-critical validated vulnerabilit" . ($verifiedTotal === 1 ? 'y' : 'ies') . " detected", null, null, null, array_merge(['Validated CVE Count' => $verifiedTotal, 'Severities' => 'No critical or high severity'], $inferredNote));
        }

        // Negative: CVEs by severity (with caps at 3x per-CVE points)
        $perCritPts = abs($this->pts($c, 'critical_cve'));
        $critDeduct = min($criticalCount * $perCritPts, $perCritPts * 3);
        if ($critDeduct > 0) {
            $score -= $critDeduct;
            $findings[] = $this->makeFinding($c, 'critical_cves', 'negative', -$critDeduct, 'high', "Critical CVEs ({$criticalCount})", "{$criticalCount} validated critical vulnerabilit" . ($criticalCount === 1 ? 'y' : 'ies') . " detected (CVSS >= 9.0)", null, null, null, ['CVE IDs' => implode(', ', $critCveIds)]);
        }

        $perHighPts = abs($this->pts($c, 'high_cve'));
        $highDeduct = min($highCount * $perHighPts, $perHighPts * 3);
        if ($highDeduct > 0) {
            $score -= $highDeduct;
            $findings[] = $this->makeFinding($c, 'high_cves', 'negative', -$highDeduct, 'high', "High CVEs ({$highCount})", "{$highCount} validated high-severity vulnerabilit" . ($highCount === 1 ? 'y' : 'ies') . " detected (CVSS 7.0-8.9)", null, null, null, ['CVE IDs' => implode(', ', $highCveIds)]);
        }

        $perMedPts = abs($this->pts($c, 'medium_cve'));
        $medDeduct = min($mediumCount * $perMedPts, $perMedPts * 5);
        if ($medDeduct > 0) {
            $score -= $medDeduct;
            $findings[] = $this->makeFinding($c, 'medium_cves', 'negative', -$medDeduct, 'high', "Medium CVEs ({$mediumCount})", "{$mediumCount} validated medium-severity vulnerabilit" . ($mediumCount === 1 ? 'y' : 'ies') . " detected (CVSS 4.0-6.9)", null, null, null, ['CVE IDs' => implode(', ', $medCveIds)]);
        }

        $perLowPts = abs($this->pts($c, 'low_cve'));
        $lowDeduct = min($lowCount * $perLowPts, $perLowPts * 5);
        if ($lowDeduct > 0) {
            $score -= $lowDeduct;
            $findings[] = $this->makeFinding($c, 'low_cves', 'negative', -$lowDeduct, 'high', "Low CVEs ({$lowCount})", "{$lowCount} validated low-severity vulnerabilit" . ($lowCount === 1 ? 'y' : 'ies') . " detected (CVSS < 4.0)", null, null, null, ['CVE IDs' => implode(', ', $lowCveIds)]);
        }

        // Check for outdated software
        $outdatedPts = abs($this->pts($c, 'outdated_software'));
        $foundOutdated = false;
        foreach ($services as $service) {
            $product = strtolower($service['service_name'] ?? '');
            $version = $service['version'] ?? null;

            if (empty($version)) {
                continue;
            }

            foreach (self::OUTDATED_SOFTWARE as $softwareName => $minVersion) {
                if (stripos($product, $softwareName) !== false) {
                    if (version_compare($version, $minVersion, '<')) {
                        $score -= $outdatedPts;
                        $foundOutdated = true;
                        $svcIp = $service['ip'] ?? null;
                        $svcPort = isset($service['port']) ? (int)$service['port'] : null;
                        $svcSub = $service['subdomain'] ?? null;
                        $findings[] = $this->makeFinding($c, 'outdated_' . $softwareName, 'negative', -$outdatedPts, 'medium', 'Outdated Software: ' . ucfirst($softwareName), ucfirst($softwareName) . " {$version} is below minimum acceptable version {$minVersion}", $svcIp, $svcPort, $svcSub, ['Software' => ucfirst($softwareName), 'Detected Version' => $version, 'Minimum Required' => $minVersion]);
                        break; // Only count each software type once
                    }
                }
            }
        }

        // Positive: no outdated software detected (only if services were actually scanned)
        if (!$foundOutdated && !empty($services)) {
            $p = $this->pts($c, 'no_outdated_software');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_outdated_software', 'positive', $p, 'medium', 'No Outdated Software Detected', 'All detected software versions are within acceptable ranges', null, null, null, ['Services Scanned' => count($services)]);
        }

        return ['score' => max(0, min(100, $score)), 'findings' => $findings];
    }
}
