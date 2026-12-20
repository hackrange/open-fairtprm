<?php
// ShodanClient: Network helpers: CDN, multi-tenant, managed edge, public and enterprise cloud IPs, vuln filtering. A
// trait of ShodanClient: methods only; its constants and properties stay on the class.

trait ShodanClientNetwork
{
    /**
     * Checks whether an IP belongs to a known CDN/WAF provider based on its host info.
     * CDN IPs proxy only web traffic; other ports Shodan reports are filtered/unreachable.
     */
    private function isCdnIp(array $hostInfo): bool
    {
        $org = strtolower($hostInfo['org'] ?? '');
        $isp = strtolower($hostInfo['isp'] ?? '');

        foreach (self::WAF_CDN_PATTERNS['asn_org'] as $pattern => $name) {
            if (stripos($org, $pattern) !== false || stripos($isp, $pattern) !== false) {
                return true;
            }
        }

        // Also check banners for CDN headers
        if (isset($hostInfo['data']) && is_array($hostInfo['data'])) {
            foreach ($hostInfo['data'] as $banner) {
                $lowerHeaders = $this->extractHttpHeaders($banner);
                if (!empty($lowerHeaders)) {
                    foreach (self::WAF_CDN_PATTERNS['headers'] as $headerKey => $name) {
                        if (isset($lowerHeaders[$headerKey])) {
                            return true;
                        }
                    }
                }
                $server = strtolower($banner['http']['server'] ?? $banner['product'] ?? '');
                if (!empty($server)) {
                    foreach (self::WAF_CDN_PATTERNS['server'] as $pattern => $name) {
                        if (stripos($server, $pattern) !== false) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * True if the IP is a multi-tenant CDN/edge IP whose CVEs are always false
     * positives (Shodan fingerprints the shared edge, not the vendor origin).
     * Narrower than isCdnIp(): excludes single-tenant LBs (awselb/bigip).
     */
    private function isMultiTenantCdnIp(array $hostInfo): bool
    {
        $org = strtolower($hostInfo['org'] ?? '');
        $isp = strtolower($hostInfo['isp'] ?? '');
        foreach (self::MULTI_TENANT_CDN as $pat) {
            if (stripos($org, $pat) !== false || stripos($isp, $pat) !== false) {
                return true;
            }
        }
        if (isset($hostInfo['data']) && is_array($hostInfo['data'])) {
            foreach ($hostInfo['data'] as $banner) {
                $server = strtolower($banner['http']['server'] ?? $banner['product'] ?? '');
                foreach (self::MULTI_TENANT_CDN as $pat) {
                    if (stripos($server, $pat) !== false) {
                        return true;
                    }
                }
                // CloudFront/Cloudflare edge headers (org string is often just "Amazon")
                $hdrs = $this->extractHttpHeaders($banner);
                if (isset($hdrs['x-amz-cf-id']) || isset($hdrs['x-amz-cf-pop']) || isset($hdrs['cf-ray'])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * True if a Server header belongs to managed edge infrastructure (CDN/WAF/LB)
     * whose version string the vendor cannot control or remove -- e.g. AWS ELB
     * always emits "awselb/2.0". Such headers must NOT trigger a version-disclosure
     * deduction; the disclosed version is the provider's, not the vendor's app.
     */
    private function isManagedEdgeServer(string $server): bool
    {
        $server = strtolower($server);
        foreach (self::WAF_CDN_PATTERNS['server'] as $pattern => $name) {
            if (stripos($server, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * True only for globally-routable IPs. RFC1918 private ranges, loopback,
     * link-local, and other reserved ranges are unreachable from the Internet,
     * so no remotely-exploitable finding can legitimately attach to them.
     */
    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * Decides whether a single CVE finding survives false-positive filtering.
     *  - non-public IP (RFC1918/reserved): drop (not Internet-reachable)
     *  - multi-tenant CDN edge: drop (Shodan sees the edge fleet, not the origin)
     *  - other CDN/WAF/LB IP: keep only proxied-port vulns, drop host-level ones
     *  - anything else (real origin): keep
     */
    private function keepVuln(array $vuln, array $cdnIps, array $multiTenantCdnIps, array $managedInfraIps): bool
    {
        $ip = $vuln['ip'] ?? '';
        if ($ip !== '' && !$this->isPublicIp($ip)) {
            return false;
        }
        if (isset($multiTenantCdnIps[$ip])) {
            return false;
        }
        // 4th class: infrastructure-mitigated / version-inference CVEs on managed
        // cloud or edge hosts (AWS/Azure/GCP, CDN, LB). Drop only the curated CVE
        // IDs; any other (genuinely origin-exploitable) CVE on the same host stays.
        if (isset($managedInfraIps[$ip]) && $this->isInfraMitigatedCve($vuln['cve_id'] ?? '')) {
            return false;
        }
        if (isset($cdnIps[$ip])) {
            if (isset($vuln['port'])) {
                return in_array($vuln['port'], self::CDN_PROXIED_PORTS);
            }
            return false;
        }
        return true;
    }

    /**
     * True if the IP is on enterprise-cloud infrastructure (AWS/Azure/GCP/Oracle/
     * DigitalOcean/etc.) by ASN org or ISP. Used -- together with CDN/WAF/LB
     * detection -- to decide whether infrastructure-mitigated CVEs should be
     * dropped for a host. A raw EC2 origin is enterprise-cloud but NOT a CDN.
     */
    private function isEnterpriseCloudIp(array $hostInfo): bool
    {
        $org = strtolower($hostInfo['org'] ?? '');
        $isp = strtolower($hostInfo['isp'] ?? '');
        foreach (self::ENTERPRISE_CLOUD as $pattern => $name) {
            if (stripos($org, $pattern) !== false || stripos($isp, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }
}
