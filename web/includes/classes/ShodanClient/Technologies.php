<?php
// ShodanClient: Fourth-party risk: technology extraction, category inference, server header and CPE parsing. A trait of
// ShodanClient: methods only; its constants and properties stay on the class.

trait ShodanClientTechnologies
{

    /**
     * Extracts technology fingerprints from already-collected Shodan scan data.
     * No additional API calls — everything comes from banners, DNS, and host info
     * already gathered during scoreVendor().
     *
     * @param array  $banners     All banners collected during the scan
     * @param array  $hostResults Map of IP => hostInfo from Shodan
     * @param array  $dnsData     DNS analysis results (mx_records, ns_records, etc.)
     * @param string $domain      The primary domain being scanned
     * @param array  $vulns       All CVEs collected during scoring (optional)
     * @return array Array of technology records ready for storage
     */
    public function extractTechnologies(array $banners, array $hostResults, array $dnsData, string $domain, array $vulns = []): array
    {
        $technologies = [];
        $seen = []; // Dedup key: "name|category|detected_on"

        // Build IP:port => CVE list map from banner-level vulns
        $bannerCves = []; // "ip:port" => ["CVE-2024-1234" => ["cvss" => 9.8, "severity" => "critical"], ...]
        foreach ($banners as $banner) {
            if (!isset($banner['vulns']) || !is_array($banner['vulns'])) continue;
            $bIp = $banner['_ip'] ?? '';
            $bPort = $banner['port'] ?? 0;
            $key = $bIp . ':' . $bPort;
            foreach ($banner['vulns'] as $cveId => $vulnData) {
                if ($this->isCveTooOld($cveId)) continue;
                $cvss = null;
                $severity = 'unknown';
                if (is_array($vulnData) && isset($vulnData['cvss'])) {
                    $cvss = (float)$vulnData['cvss'];
                    $severity = $this->cvssToSeverity($cvss);
                }
                $bannerCves[$key][$cveId] = ['cvss' => $cvss, 'severity' => $severity];
            }
        }

        // Also build IP-level CVE map from host-level vulns
        $hostCves = []; // "ip" => ["CVE-..." => ...]
        foreach ($vulns as $v) {
            if ($this->isCveTooOld($v['cve_id'] ?? '')) continue;
            $hostCves[$v['ip']][$v['cve_id']] = [
                'cvss' => $v['cvss'],
                'severity' => $v['severity'],
            ];
        }

        $addTech = function(
            string $name,
            string $category,
            ?string $version = null,
            ?string $detectedOn = null,
            ?int $port = null,
            string $method = 'banner_product',
            string $confidence = 'medium',
            ?array $evidence = null,
            array $cves = []
        ) use (&$technologies, &$seen, $domain) {
            $detectedOn = $detectedOn ?: $domain;
            $key = strtolower($name) . '|' . $category . '|' . $detectedOn;
            if (isset($seen[$key])) {
                // Merge CVEs from additional detections and update version
                $idx = $seen[$key];
                if ($version && empty($technologies[$idx]['technology_version'])) {
                    $technologies[$idx]['technology_version'] = $version;
                }
                if (!empty($cves)) {
                    $existing = $technologies[$idx]['cves'] ?? [];
                    foreach ($cves as $cveId => $cveData) {
                        if (!isset($existing[$cveId])) {
                            $existing[$cveId] = $cveData;
                        }
                    }
                    $technologies[$idx]['cves'] = $existing;
                }
                return;
            }
            $seen[$key] = count($technologies);
            $technologies[] = [
                'technology_name'      => $name,
                'technology_category'  => $category,
                'technology_version'   => $version,
                'detected_on'          => $detectedOn,
                'detected_port'        => $port,
                'detection_method'     => $method,
                'detection_confidence' => $confidence,
                'raw_evidence'         => $evidence ? json_encode($evidence) : null,
                'cves'                 => $cves,
            ];
        };

        foreach ($banners as $banner) {
            $ip = $banner['_ip'] ?? '';
            $hostnames = $banner['_hostnames'] ?? [$domain];
            $subdomain = $hostnames[0] ?? $domain;
            $port = $banner['port'] ?? null;

            // Collect CVEs for this banner (IP:port level + IP-level fallback)
            $bCves = $bannerCves[$ip . ':' . $port] ?? [];
            if (empty($bCves) && isset($hostCves[$ip])) {
                $bCves = $hostCves[$ip];
            }

            // --- Banner product + version ---
            $product = $banner['product'] ?? null;
            if ($product) {
                $version = $banner['version'] ?? null;
                $cat = $this->inferCategoryFromProduct($product, $port);
                $addTech($product, $cat, $version, $subdomain, $port, 'banner_product', 'high',
                    ['product' => $product, 'version' => $version, 'port' => $port], $bCves);
            }

            // --- HTTP Server header ---
            $serverHeader = $banner['http']['server'] ?? null;
            if ($serverHeader) {
                $parsed = $this->parseServerHeader($serverHeader);
                if ($parsed) {
                    $addTech($parsed['name'], 'web_server', $parsed['version'], $subdomain, $port, 'http_server', 'high',
                        ['server_header' => $serverHeader], $bCves);
                }
            }

            // --- HTTP Components (Shodan's fingerprinted technologies) ---
            $components = $banner['http']['components'] ?? [];
            if (is_array($components)) {
                foreach ($components as $compName => $compData) {
                    $shodanCategories = $compData['categories'] ?? [];
                    $compVersion = null;
                    if (!empty($compData['versions'])) {
                        $compVersion = is_array($compData['versions']) ? end($compData['versions']) : (string)$compData['versions'];
                    }
                    $cat = 'other';
                    foreach ($shodanCategories as $sc) {
                        if (isset(self::COMPONENT_CATEGORY_MAP[$sc])) {
                            $cat = self::COMPONENT_CATEGORY_MAP[$sc];
                            break;
                        }
                    }
                    $addTech($compName, $cat, $compVersion, $subdomain, $port, 'http_component', 'high',
                        ['shodan_categories' => $shodanCategories], $bCves);
                }
            }

            // --- WAF/CDN from headers ---
            $httpHeaders = $this->extractHttpHeaders($banner);
            foreach (self::WAF_CDN_PATTERNS['headers'] as $headerKey => $wafName) {
                if (isset($httpHeaders[$headerKey])) {
                    $addTech($wafName, 'cdn_waf', null, $subdomain, $port, 'http_header', 'high',
                        ['header' => $headerKey], $bCves);
                }
            }

            // --- WAF/CDN from Server header ---
            if ($serverHeader) {
                $serverLower = strtolower($serverHeader);
                foreach (self::WAF_CDN_PATTERNS['server'] as $pattern => $wafName) {
                    if (stripos($serverLower, $pattern) !== false) {
                        $addTech($wafName, 'cdn_waf', null, $subdomain, $port, 'http_server', 'high',
                            ['server_header' => $serverHeader], $bCves);
                        break;
                    }
                }
            }

            // --- SSL Certificate Issuer ---
            $issuerCN = $banner['ssl']['cert']['issuer']['CN'] ?? null;
            $issuerO = $banner['ssl']['cert']['issuer']['O'] ?? null;
            $issuerName = $issuerO ?: $issuerCN;
            if ($issuerName) {
                $addTech($issuerName, 'ssl_ca', null, $subdomain, $port, 'ssl_cert', 'high',
                    ['issuer_cn' => $issuerCN, 'issuer_o' => $issuerO], $bCves);
            }

            // --- CPE identifiers ---
            $cpes = $banner['cpe'] ?? $banner['cpe23'] ?? [];
            if (is_array($cpes)) {
                foreach ($cpes as $cpe) {
                    $parsed = $this->parseCPE($cpe);
                    if ($parsed) {
                        $addTech($parsed['product'], $parsed['category'], $parsed['version'], $subdomain, $port, 'cpe', 'high',
                            ['cpe' => $cpe], $bCves);
                    }
                }
            }

            // --- Admin panels ---
            $title = strtolower($banner['http']['title'] ?? '');
            $prodLower = strtolower($product ?? '');
            foreach (self::ADMIN_PANELS as $pattern => $panelName) {
                if (stripos($title, $pattern) !== false || stripos($prodLower, $pattern) !== false) {
                    $addTech($panelName, 'admin_panel', null, $subdomain, $port, 'banner_product', 'high',
                        ['pattern' => $pattern, 'title' => $banner['http']['title'] ?? ''], $bCves);
                    break;
                }
            }

            // --- Database UIs ---
            foreach (self::DATABASE_UIS as $pattern => $dbName) {
                if (stripos($title, $pattern) !== false || stripos($prodLower, $pattern) !== false) {
                    $addTech($dbName, 'database', null, $subdomain, $port, 'banner_product', 'high',
                        ['pattern' => $pattern], $bCves);
                    break;
                }
            }
        }

        // --- Cloud platform from host org/ISP ---
        foreach ($hostResults as $ip => $hostInfo) {
            $org = strtolower($hostInfo['org'] ?? $hostInfo['isp'] ?? '');
            foreach (self::ENTERPRISE_CLOUD as $pattern => $cloudName) {
                if (stripos($org, $pattern) !== false) {
                    $addTech($cloudName, 'cloud_platform', null, $domain, null, 'asn_org', 'medium',
                        ['org' => $hostInfo['org'] ?? '', 'isp' => $hostInfo['isp'] ?? '']);
                    break;
                }
            }

            // --- WAF/CDN from ASN org ---
            foreach (self::WAF_CDN_PATTERNS['asn_org'] as $pattern => $wafName) {
                if (stripos($org, $pattern) !== false) {
                    $addTech($wafName, 'cdn_waf', null, $domain, null, 'asn_org', 'medium',
                        ['org' => $hostInfo['org'] ?? '']);
                    break;
                }
            }
        }

        // --- Database ports ---
        foreach ($banners as $banner) {
            $port = $banner['port'] ?? 0;
            if (isset(self::DATABASE_PORTS[$port])) {
                $bIp = $banner['_ip'] ?? '';
                $subdomain = ($banner['_hostnames'] ?? [$domain])[0] ?? $domain;
                $bCves = $bannerCves[$bIp . ':' . $port] ?? ($hostCves[$bIp] ?? []);
                $addTech(self::DATABASE_PORTS[$port], 'database', null, $subdomain, $port, 'open_port', 'medium',
                    ['port' => $port], $bCves);
            }
        }

        // --- Email gateways from MX records ---
        $mxRecords = $dnsData['mx_records'] ?? [];
        foreach ($mxRecords as $mx) {
            $mxLower = strtolower($mx);
            foreach (self::ENTERPRISE_EMAIL_GATEWAYS as $pattern => $gwName) {
                if (stripos($mxLower, $pattern) !== false) {
                    $addTech($gwName, 'email_gateway', null, $domain, null, 'dns_mx', 'high',
                        ['mx_record' => $mx]);
                    break;
                }
            }
        }

        // --- DNS providers from NS records ---
        $nsRecords = $dnsData['ns_records'] ?? [];
        foreach ($nsRecords as $ns) {
            $nsLower = strtolower($ns);
            foreach (self::MANAGED_DNS_PROVIDERS as $pattern => $dnsName) {
                if (stripos($nsLower, $pattern) !== false) {
                    $addTech($dnsName, 'dns_provider', null, $domain, null, 'dns_ns', 'high',
                        ['ns_record' => $ns]);
                    break;
                }
            }
        }

        // Convert CVE associative arrays to serializable format
        foreach ($technologies as &$tech) {
            if (!empty($tech['cves'])) {
                $cveList = [];
                foreach ($tech['cves'] as $cveId => $cveData) {
                    $cveList[] = [
                        'id' => $cveId,
                        'cvss' => $cveData['cvss'],
                        'severity' => $cveData['severity'],
                    ];
                }
                // Sort by CVSS descending (most severe first)
                usort($cveList, function($a, $b) {
                    return ($b['cvss'] ?? 0) <=> ($a['cvss'] ?? 0);
                });
                $tech['cves'] = $cveList;
            } else {
                $tech['cves'] = [];
            }
        }
        unset($tech);

        return $technologies;
    }

    /**
     * Infers a technology category from a banner product name and port.
     */
    private function inferCategoryFromProduct(string $product, ?int $port): string
    {
        $lower = strtolower($product);
        $webServers = ['apache', 'nginx', 'iis', 'lighttpd', 'caddy', 'litespeed', 'openresty'];
        foreach ($webServers as $ws) {
            if (stripos($lower, $ws) !== false) return 'web_server';
        }
        if (stripos($lower, 'openssl') !== false || stripos($lower, 'php') !== false) {
            return 'programming_language';
        }
        $cdnWafs = ['cloudflare', 'akamai', 'bigip', 'big-ip', 'f5 big', 'imperva', 'incapsula',
                    'sucuri', 'stackpath', 'fastly', 'cloudfront', 'awselb', 'amazon elb', 'aws elb'];
        foreach ($cdnWafs as $cw) {
            if (stripos($lower, $cw) !== false) return 'cdn_waf';
        }

        if ($port && isset(self::DATABASE_PORTS[$port])) return 'database';

        $dbProducts = ['mysql', 'mariadb', 'postgresql', 'mongodb', 'redis', 'elasticsearch', 'memcached'];
        foreach ($dbProducts as $db) {
            if (stripos($lower, $db) !== false) return 'database';
        }

        return 'other';
    }

    /**
     * Parses a Server header like "Apache/2.4.54 (Ubuntu)" into name + version.
     */
    private function parseServerHeader(string $header): ?array
    {
        // Match "Product/Version" or just "Product"
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9._-]+)(?:\/(\S+))?/', trim($header), $m)) {
            return ['name' => $m[1], 'version' => $m[2] ?? null];
        }
        return null;
    }

    /**
     * Parses a CPE string (cpe:2.3:a:vendor:product:version:...) into useful fields.
     */
    private function parseCPE(string $cpe): ?array
    {
        // CPE 2.3 format: cpe:2.3:part:vendor:product:version:...
        $parts = explode(':', $cpe);
        if (count($parts) < 5) return null;

        $product = str_replace('_', ' ', $parts[4] ?? '');
        $version = ($parts[5] ?? '*') !== '*' ? $parts[5] : null;

        if (empty($product) || $product === '*') return null;

        // Infer category from CPE part field
        $part = $parts[2] ?? 'a';
        $category = 'other';
        if ($part === 'o') $category = 'other'; // OS
        elseif ($part === 'h') $category = 'other'; // Hardware
        else $category = $this->inferCategoryFromProduct($product, null);

        return ['product' => ucwords($product), 'category' => $category, 'version' => $version];
    }
}
