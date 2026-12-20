<?php
// ShodanClient: HTTP: header extraction, active probes, API requests, rescans and on-demand scan settings. A trait of
// ShodanClient: methods only; its constants and properties stay on the class.

require_once __DIR__ . '/../OutboundGuard.php';

trait ShodanClientHttp
{
    /**
     * Returns a lowercase-keyed HTTP headers array for a Shodan banner.
     * Shodan does not populate banner['http']['headers'] as a dict — it only
     * exposes a headers_hash. The raw HTTP response (status line + headers +
     * body) lives in the top-level banner['data'] field as plain text, so we
     * parse it out of there. Falls back to banner['http']['headers'] if ever
     * populated (defensive).
     */
    private function extractHttpHeaders(array $banner): array
    {
        $existing = $banner['http']['headers'] ?? null;
        if (is_array($existing) && !empty($existing)) {
            return array_change_key_case($existing, CASE_LOWER);
        }
        $raw = $banner['data'] ?? '';
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $split = preg_split("/\r?\n\r?\n/", $raw, 2);
        $headerBlock = $split[0] ?? '';
        if ($headerBlock === '') {
            return [];
        }
        $lines = preg_split("/\r?\n/", $headerBlock);
        $headers = [];
        foreach ($lines as $i => $line) {
            if ($i === 0 && preg_match('#^HTTP/\d#', $line)) {
                continue; // skip status line
            }
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }
            $name = strtolower(trim(substr($line, 0, $pos)));
            $value = trim(substr($line, $pos + 1));
            if ($name === '') {
                continue;
            }
            if (isset($headers[$name])) {
                if (is_array($headers[$name])) {
                    $headers[$name][] = $value;
                } else {
                    $headers[$name] = [$headers[$name], $value];
                }
            } else {
                $headers[$name] = $value;
            }
        }
        return $headers;
    }

    /**
     * Actively probes HTTPS subdomains in parallel with real SNI/Host headers to
     * capture security-header posture that Shodan's IP-indexed passive scan misses.
     *
     * Shodan probes by IP without SNI, so CDN/WAF edges (Cloudflare, Fastly, ELB)
     * return 400/403/301 defaults that don't carry HSTS/CSP/XFO/etc. This method
     * fires parallel HEAD requests (curl_multi) to each hostname and returns
     * synthetic banner records that downstream analyzers (analyzeTlsCrypto,
     * analyzeAppHardening) will treat alongside real Shodan banners.
     *
     * @param string[] $hostnames          Hostnames to probe.
     * @param array    $hostnameToIp       Map of hostname => IP (for proof/context).
     * @return array[] Synthetic banner records (port=443, _active_probe=true, data=raw HTTP response).
     */
    private function probeActiveHeaders(array $hostnames, array $hostnameToIp): array
    {
        if (empty($hostnames) || !function_exists('curl_multi_init')) {
            return [];
        }

        // Filter exclusions + dedupe + cap to maxSubdomains to bound work
        $hostnames = array_values(array_unique(array_filter(
            $hostnames,
            fn($h) => !empty($h) && !$this->isExcludedDomain($h)
        )));
        if ($this->maxSubdomains > 0) {
            $hostnames = array_slice($hostnames, 0, $this->maxSubdomains);
        }
        if (empty($hostnames)) {
            return [];
        }

        // SECURITY (SSRF): the probed host chooses its own DNS answers and redirect targets. Every connection,
        // the first one and each redirect hop, is checked once it is up and dropped before any request is sent
        // when its address is not globally routable. Where this PHP/curl build cannot check connections, the
        // host is checked and pinned up front and redirects are not followed.
        $guardOpts = OutboundGuard::connectCheckOptions($perHopCheck);

        $multi = curl_multi_init();
        $handles = [];
        foreach ($hostnames as $hostname) {
            $pinOpts = [];
            if (!$perHopCheck) {
                $target = OutboundGuard::publicTarget("https://{$hostname}/");
                if ($target === null) continue;
                $pinOpts = OutboundGuard::curlOptions($target);
            }
            $ch = curl_init();
            curl_setopt_array($ch, $guardOpts + $pinOpts + [
                CURLOPT_URL            => "https://{$hostname}/",
                CURLOPT_NOBODY         => true,   // HEAD
                CURLOPT_HEADER         => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => $perHopCheck,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; FairTPRM-Probe/1.0)',
            ]);
            $handles[$hostname] = $ch;
            curl_multi_add_handle($multi, $ch);
        }

        $running = null;
        do {
            curl_multi_exec($multi, $running);
            if ($running > 0) {
                curl_multi_select($multi, 1.0);
            }
        } while ($running > 0);

        $results = [];
        foreach ($handles as $hostname => $ch) {
            $response = curl_multi_getcontent($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($multi, $ch);

            if ($httpCode > 0 && is_string($response) && $response !== '') {
                $ip = $hostnameToIp[$hostname] ?? '';
                $results[] = [
                    'port'           => 443,
                    'transport'      => 'tcp',
                    '_ip'            => $ip,
                    '_hostnames'     => [$hostname],
                    '_active_probe'  => true,
                    'data'           => $response,
                    'http'           => [],
                    'timestamp'      => date('c'),
                ];
            }
        }
        curl_multi_close($multi);

        if (!empty($results)) {
            error_log("Shodan: Active HTTPS probe captured " . count($results) . " of " . count($hostnames) . " hostnames");
        }
        return $results;
    }

    /**
     * Low-level HTTP GET request to the Shodan API.
     */
    private function request(string $endpoint, array $params = []): ?array
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'Shodan integration is not configured';
            return null;
        }

        $params['key'] = $this->apiKey;
        $url = self::API_BASE_URL . $endpoint . '?' . http_build_query($params);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        unset($ch);

        if ($curlError) {
            $this->lastError = 'cURL error: ' . $curlError;
            error_log('Shodan API error: ' . $curlError);
            return null;
        }

        $data = json_decode($response, true);

        if ($httpCode >= 400) {
            $this->lastError = $data['error'] ?? "HTTP error $httpCode";
            error_log("Shodan API error ($httpCode): " . json_encode($data));
            return null;
        }

        return $data;
    }

    /**
     * Low-level HTTP POST request to the Shodan API.
     */
    private function postRequest(string $endpoint, array $params = []): ?array
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'Shodan integration is not configured';
            return null;
        }

        $url = self::API_BASE_URL . $endpoint . '?key=' . urlencode($this->apiKey);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        unset($ch);

        if ($curlError) {
            $this->lastError = 'cURL error: ' . $curlError;
            error_log('Shodan API error: ' . $curlError);
            return null;
        }

        $data = json_decode($response, true);

        if ($httpCode >= 400) {
            $this->lastError = $data['error'] ?? "HTTP error $httpCode";
            error_log("Shodan API error ($httpCode): " . json_encode($data));
            return null;
        }

        return $data;
    }

    /**
     * Request an on-demand rescan of a specific IP address.
     *
     * Uses Shodan's /shodan/scan endpoint which requires scan credits.
     * Returns the scan ID if successful, or null on failure.
     *
     * @param string $ip IP address to rescan
     * @return array ['success' => bool, 'message' => string, 'scan_id' => string|null]
     */
    public function requestRescan(string $ip): array
    {
        return $this->requestRescanBatch([$ip]);
    }

    /**
     * Request Shodan to rescan one or more IPs in a single API call.
     * Shodan's /shodan/scan endpoint accepts comma-separated IPs.
     *
     * @param array $ips Array of IP address strings
     * @return array {success: bool, message: string, scan_id: string|null}
     */
    public function requestRescanBatch(array $ips): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'Shodan integration is not configured', 'scan_id' => null];
        }

        // Validate and filter IPs
        $validIps = array_filter($ips, function ($ip) {
            return filter_var($ip, FILTER_VALIDATE_IP);
        });

        if (empty($validIps)) {
            return ['success' => false, 'message' => 'No valid IP addresses provided', 'scan_id' => null];
        }

        // Shodan /shodan/scan accepts comma-separated IPs in a single request
        $ipList = implode(',', $validIps);
        $result = $this->postRequest('/shodan/scan', ['ips' => $ipList]);

        if ($result === null) {
            return ['success' => false, 'message' => $this->lastError ?? 'Rescan request failed', 'scan_id' => null];
        }

        // Shodan returns: {"id": "scan_id", "count": N, "credits_left": N}
        if (!empty($result['id'])) {
            $count = $result['count'] ?? count($validIps);
            $creditsLeft = $result['credits_left'] ?? 'unknown';
            return [
                'success' => true,
                'message' => "Rescan initiated for {$count} IP(s) (scan ID: {$result['id']}). Credits remaining: {$creditsLeft}. Results typically available within 1-5 minutes.",
                'scan_id' => $result['id']
            ];
        }

        return ['success' => false, 'message' => 'Unexpected response from Shodan API', 'scan_id' => null];
    }

    /**
     * Request on-demand scans for multiple IPs in a single API call.
     * Shodan's /shodan/scan endpoint accepts comma-separated IPs.
     *
     * @param array $ips Array of IP address strings
     * @return array ['success' => bool, 'message' => string, 'scan_id' => string|null, 'credits_left' => int|null]
     */
    public function requestScanMultiple(array $ips): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'Shodan integration is not configured', 'scan_id' => null, 'credits_left' => null];
        }

        $validIps = array_filter($ips, fn($ip) => filter_var($ip, FILTER_VALIDATE_IP));
        if (empty($validIps)) {
            return ['success' => false, 'message' => 'No valid IP addresses provided', 'scan_id' => null, 'credits_left' => null];
        }

        $ipList = implode(',', $validIps);
        $result = $this->postRequest('/shodan/scan', ['ips' => $ipList]);

        if ($result === null) {
            return ['success' => false, 'message' => $this->lastError ?? 'On-demand scan request failed', 'scan_id' => null, 'credits_left' => null];
        }

        if (!empty($result['id'])) {
            $creditsLeft = $result['credits_left'] ?? null;
            $count = count($validIps);
            error_log("Shodan: On-demand scan initiated for {$count} IP(s) (scan ID: {$result['id']}, credits left: " . ($creditsLeft ?? 'unknown') . ")");
            return [
                'success' => true,
                'message' => "On-demand scan initiated for {$count} IP(s) (scan ID: {$result['id']}). Credits remaining: " . ($creditsLeft ?? 'unknown') . ".",
                'scan_id' => $result['id'],
                'credits_left' => $creditsLeft,
            ];
        }

        return ['success' => false, 'message' => 'Unexpected response from Shodan API', 'scan_id' => null, 'credits_left' => null];
    }

    /**
     * Whether on-demand scanning is enabled.
     */
    public function isOnDemandScanEnabled(): bool
    {
        return $this->onDemandScan;
    }

    /**
     * Override on-demand scan setting for this request (ad-hoc usage).
     */
    public function setOnDemandScan(bool $enabled): void
    {
        $this->onDemandScan = $enabled;
    }

    /** Enable/disable active TCP verification of reported open ports. */
    public function setVerifyOpenPorts(bool $enabled): void
    {
        $this->verifyOpenPorts = $enabled;
    }

    /** Enable/disable cross-checking Shodan-attributed IPs against live authoritative DNS. */
    public function setVerifyAttribution(bool $enabled): void
    {
        $this->verifyAttribution = $enabled;
    }
}
