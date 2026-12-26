<?php
// ShodanClient: Live resolution, open-port filtering, connection test, DNS resolution, host info, subdomains, DNS
// analysis. A trait of ShodanClient: methods only; its constants and properties stay on the class.

trait ShodanClientResolve
{
    /**
     * Current authoritative A/AAAA addresses for a hostname, following CNAME chains
     * (what `dig` returns). Used to catch stale Shodan attributions: Shodan's cached
     * /dns/resolve can point a host at an IP it no longer uses. Returns [] on lookup
     * failure so callers can fail OPEN and never drop data on a transient DNS error.
     */
    private function liveResolve(string $hostname): array
    {
        $ips = [];
        foreach ([DNS_A, DNS_AAAA] as $type) {
            $recs = @dns_get_record($hostname, $type);
            if (is_array($recs)) {
                foreach ($recs as $r) {
                    if (!empty($r['ip']))   { $ips[] = $r['ip']; }
                    if (!empty($r['ipv6'])) { $ips[] = $r['ipv6']; }
                }
            }
        }
        if (empty($ips)) {
            $a = @gethostbynamel($hostname);   // all A records, follows CNAME
            if (is_array($a)) {
                $ips = array_merge($ips, $a);
            }
        }
        return array_values(array_unique($ips));
    }

    /**
     * Active TCP verification of reported ports (nmap -sT equivalent). Shodan's port
     * data is historical and vantage-dependent, so it can report a port as open when
     * it is currently FILTERED (no handshake) or closed. Confirm each port with a real,
     * concurrent, non-blocking TCP connect and return only those that complete the
     * handshake. Anything still pending at the deadline is treated as filtered/closed.
     */
    private function filterOpenPorts(array $ports, float $timeout = 2.0): array
    {
        $pending = []; // "ip:port" => ['sock'=>resource, 'data'=>portData]
        foreach ($ports as $pd) {
            $ip   = (string) ($pd['ip'] ?? '');
            $port = (int) ($pd['port'] ?? 0);
            if ($ip === '' || $port < 1 || $port > 65535) {
                continue;
            }
            $host = (strpos($ip, ':') !== false) ? '[' . $ip . ']' : $ip; // bracket IPv6
            $errno = 0; $errstr = '';
            $sock = @stream_socket_client(
                "tcp://{$host}:{$port}",
                $errno,
                $errstr,
                $timeout,
                STREAM_CLIENT_ASYNC_CONNECT | STREAM_CLIENT_CONNECT
            );
            if ($sock !== false) {
                $pending[$ip . ':' . $port] = ['sock' => $sock, 'data' => $pd];
            }
        }

        $open     = [];
        $deadline = microtime(true) + $timeout;
        while (!empty($pending) && microtime(true) < $deadline) {
            $write = [];
            foreach ($pending as $k => $p) {
                $write[$k] = $p['sock'];
            }
            $read = null; $except = null; $wsel = $write;
            $n = @stream_select($read, $wsel, $except, 0, 200000); // 0.2s slices
            if ($n === false) {
                break;
            }
            if ($n === 0) {
                continue; // nothing settled yet; loop until the deadline
            }
            foreach ($pending as $k => $p) {
                $ready = false;
                foreach ($wsel as $ws) {
                    if ($ws === $p['sock']) { $ready = true; break; }
                }
                if (!$ready) {
                    continue;
                }
                // A settled async connect is writable; a real peer name means it connected.
                if (@stream_socket_get_name($p['sock'], true) !== false) {
                    $open[$k] = $p['data'];
                }
                @fclose($p['sock']);
                unset($pending[$k]);
            }
        }
        // Anything still pending timed out => filtered => not open.
        foreach ($pending as $p) {
            @fclose($p['sock']);
        }
        return array_values($open);
    }

    /**
     * Verifies the API key is valid by calling /api-info.
     */
    public function testConnection(): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'message' => 'Shodan integration is disabled'];
        }

        if (empty($this->apiKey)) {
            return ['success' => false, 'message' => 'API key is not configured'];
        }

        $result = $this->request('/api-info');

        if ($result === null) {
            return ['success' => false, 'message' => $this->lastError ?? 'API request failed'];
        }

        $plan = $result['plan'] ?? 'unknown';
        return ['success' => true, 'message' => "Connection successful (Plan: $plan)"];
    }

    /**
     * Resolves hostnames to IP addresses using Shodan's DNS endpoint.
     * Accepts comma-separated hostnames, returns [hostname => ip] map.
     */
    public function resolveDomain(string $domain): array
    {
        $result = $this->request('/dns/resolve', ['hostnames' => $domain]);

        if ($result === null || empty($result[$domain])) {
            // Fallback to native PHP DNS when Shodan can't resolve
            $ip = @gethostbyname($domain);
            if ($ip !== $domain) {
                return [$ip];
            }
            return [];
        }

        $ip = $result[$domain];
        return is_array($ip) ? $ip : [$ip];
    }

    /**
     * Resolves multiple hostnames to IPs in a single API call.
     * Returns [hostname => ip] map.
     */
    private function resolveMultiple(array $hostnames): array
    {
        if (empty($hostnames)) {
            return [];
        }

        // Shodan DNS resolve accepts comma-separated hostnames
        $hostnameStr = implode(',', $hostnames);
        $result = $this->request('/dns/resolve', ['hostnames' => $hostnameStr]);

        if ($result === null) {
            $result = [];
        }

        // Fallback to native PHP DNS for any hostnames Shodan couldn't resolve
        foreach ($hostnames as $hostname) {
            if (empty($result[$hostname])) {
                $ip = @gethostbyname($hostname);
                if ($ip !== $hostname) {
                    $result[$hostname] = $ip;
                }
            }
        }

        return $result;
    }

    /**
     * Gets host information from Shodan for a single IP address.
     */
    public function getHostInfo(string $ip): ?array
    {
        return $this->request("/shodan/host/{$ip}");
    }

    /**
     * Discovers subdomains for a domain using Shodan's DNS domain endpoint.
     * Returns array of subdomain strings, capped at MAX_SUBDOMAINS.
     */
    public function getSubdomains(string $domain): array
    {
        $result = $this->request("/dns/domain/{$domain}");

        if ($result === null || empty($result['subdomains'])) {
            return [];
        }

        $subdomains = [];
        foreach ($result['subdomains'] as $sub) {
            // Skip wildcards
            if ($sub === '*' || strpos($sub, '*') !== false) {
                continue;
            }
            $subdomains[] = $sub . '.' . $domain;
        }

        $subdomains = array_values(array_unique($subdomains));

        // Filter out excluded domains
        if (!empty($this->excludedDomains)) {
            $subdomains = array_values(array_filter($subdomains, fn($sub) => !$this->isExcludedDomain($sub)));
        }

        // Randomize selection if configured (gives broader coverage over repeated scans)
        if ($this->randomizeSubdomains) {
            shuffle($subdomains);
        }

        // Cap to manage API budget
        return array_slice($subdomains, 0, $this->maxSubdomains);
    }

    /**
     * Analyzes DNS records for email security and infrastructure signals.
     * Uses PHP dns_get_record() -- no Shodan API credits consumed.
     */
    public function analyzeDNS(string $domain): array
    {
        $result = [
            'spf' => null,
            'dmarc' => null,
            'dkim_found' => false,
            'dkim_selector' => null,
            'mx_records' => [],
            'mx_known' => true, // false: the lookup failed, so nobody knows whether the domain takes email
            'policy_known' => true, // the same for the SPF and DMARC lookups
            'ns_records' => [],
            'has_mta_sts' => false,
        ];

        // Query TXT records for SPF
        $txtRecords = @dns_get_record($domain, DNS_TXT);
        if ($txtRecords === false) $txtRecords = @dns_get_record($domain, DNS_TXT);
        if ($txtRecords) {
            foreach ($txtRecords as $record) {
                $txt = $record['txt'] ?? '';
                if (stripos($txt, 'v=spf1') === 0) {
                    $result['spf'] = $txt;
                }
            }
        }

        // Query DMARC
        $dmarcRecords = @dns_get_record('_dmarc.' . $domain, DNS_TXT);
        if ($dmarcRecords === false) $dmarcRecords = @dns_get_record('_dmarc.' . $domain, DNS_TXT);
        $result['policy_known'] = $txtRecords !== false && $dmarcRecords !== false;
        if ($dmarcRecords) {
            foreach ($dmarcRecords as $record) {
                $txt = $record['txt'] ?? '';
                if (stripos($txt, 'v=DMARC1') === 0) {
                    $result['dmarc'] = $txt;
                }
            }
        }

        // Check DKIM with common selectors
        foreach (self::DKIM_SELECTORS as $selector) {
            $dkimRecords = @dns_get_record($selector . '._domainkey.' . $domain, DNS_TXT);
            if ($dkimRecords && !empty($dkimRecords)) {
                foreach ($dkimRecords as $record) {
                    $txt = $record['txt'] ?? '';
                    if (stripos($txt, 'v=DKIM1') !== false || stripos($txt, 'p=') !== false) {
                        $result['dkim_found'] = true;
                        $result['dkim_selector'] = $selector;
                        break 2;
                    }
                }
            }
        }

        // Query MX records
        $mxRecords = @dns_get_record($domain, DNS_MX);
        if ($mxRecords === false) $mxRecords = @dns_get_record($domain, DNS_MX);
        $result['mx_known'] = $mxRecords !== false;
        foreach ($mxRecords ?: [] as $record) {
            $target = rtrim((string)($record['target'] ?? ''), '.');
            if ($target !== '') $result['mx_records'][] = $target; // "MX 0 ." says: no email here (RFC 7505)
        }

        // Query NS records
        $nsRecords = @dns_get_record($domain, DNS_NS);
        if ($nsRecords) {
            foreach ($nsRecords as $record) {
                $result['ns_records'][] = $record['target'] ?? '';
            }
        }

        // Check MTA-STS
        $mtaStsRecords = @dns_get_record('_mta-sts.' . $domain, DNS_TXT);
        if ($mtaStsRecords) {
            foreach ($mtaStsRecords as $record) {
                $txt = $record['txt'] ?? '';
                if (stripos($txt, 'v=STSv1') !== false) {
                    $result['has_mta_sts'] = true;
                    break;
                }
            }
        }

        return $result;
    }
}
