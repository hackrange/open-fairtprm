<?php
// GripService: Encryption of mirrored PII, configuration and the HTTP client. A trait of GripService: methods only; its
// constants and properties stay on the class.

trait GripServiceCore
{
    /** Shared Encryption instance (key comes from config.php, same as everywhere else). */
    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    /**
     * Encrypt the PII columns of a row for a given mirror table, in place.
     * Null/empty values are left untouched. Safe to call right before insert/upsert.
     */
    private function encryptRow(string $table, array $row): array
    {
        foreach (self::ENCRYPTED_COLUMNS[$table] ?? [] as $col) {
            if (array_key_exists($col, $row) && $row[$col] !== null && $row[$col] !== '') {
                $row[$col] = $this->enc()->encrypt((string)$row[$col]);
            }
        }
        return $row;
    }

    /**
     * Decrypt the PII columns of a row read back from a mirror table, in place.
     * Tolerant: a value that isn't valid ciphertext (e.g. legacy plaintext written
     * before encryption shipped) is left exactly as-is rather than throwing, so a
     * mixed table never breaks a page render. Pages call this on each DB-read row.
     */
    public function decryptGripRow(string $table, array $row): array
    {
        foreach (self::ENCRYPTED_COLUMNS[$table] ?? [] as $col) {
            if (isset($row[$col]) && $row[$col] !== '') {
                try { $row[$col] = $this->enc()->decrypt((string)$row[$col]); }
                catch (Throwable $e) { /* not ciphertext (legacy plaintext) — keep original */ }
            }
        }
        return $row;
    }

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->loadConfig();
    }

    private function loadConfig(): void
    {
        $encryption = new Encryption();
        $rows = $this->db->fetchAll(
            'SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?',
            ['grip_%']
        );
        foreach ($rows as $row) {
            $val = ($row['is_encrypted'] && !empty($row['config_value']))
                ? $encryption->decrypt($row['config_value'])
                : $row['config_value'];
            switch ($row['config_key']) {
                case 'grip_enabled':            $this->enabled = ($val === '1'); break;
                case 'grip_base_url':           $this->baseUrl = is_string($val) ? trim($val) : ''; break;
                case 'grip_api_token':          $this->apiToken = is_string($val) ? trim($val) : ''; break;
                case 'grip_breach_sync_enabled':$this->breachSyncEnabled = ($val === '1'); break;
                case 'grip_writeback_enabled':  $this->writebackEnabled = ($val === '1'); break;
                case 'grip_writeback_privacy_labels': $this->privacyLabelsEnabled = ($val !== '0'); break;
                case 'grip_data_source':        $this->dataSource = ($val === 'local') ? 'local' : 'live'; break;
            }
        }
        if ($this->baseUrl === '') $this->baseUrl = self::DEFAULT_BASE_URL;
        $this->baseUrl = rtrim($this->baseUrl, '/');
    }

    public function isConfigured(): bool { return $this->apiToken !== '' && $this->baseUrl !== ''; }
    public function isEnabled(): bool { return $this->enabled && $this->isConfigured(); }
    public function getBaseUrl(): string { return $this->baseUrl; }

    /** Configured data source: 'live' (per-view API calls) or 'local' (hydrated DB snapshot). */
    public function dataSource(): string { return $this->dataSource; }
    /** True when the UI should read the hydrated DB snapshot instead of calling the live API. */
    public function useLocalData(): bool { return $this->dataSource === 'local'; }

    // ------------------------------------------------------------------
    // HTTP
    // ------------------------------------------------------------------

    /**
     * Call a Grip endpoint. $path is appended to base URL - pass '' for the
     * SaaS list endpoint, or '/users', '/alerts', '/{id}' as relative paths
     * (rooted at /public for /public/users and /public/alerts).
     * $method is GET, POST or DELETE. Most Grip write endpoints take their
     * arguments as query parameters with an empty body; label and action
     * endpoints take a JSON body ($jsonBody). A write that is not idempotent
     * (sending a justification request) passes $idempotent = false so a timeout
     * or 5xx is not retried into a duplicate - only a 429, which Grip rejected
     * before acting, is retried.
     */
    private function request(string $relativeUrl, array $query = [], string $method = 'GET', ?array $jsonBody = null, bool $idempotent = true): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'http_code' => 0, 'error' => 'Grip is not configured', 'data' => null];
        }
        $url = $this->buildUrl($relativeUrl, $query);

        $attempt = 0;
        while (true) {
            $retryAfter = null; // seconds, parsed from a Retry-After response header
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => self::REQUEST_TIMEOUT,
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                CURLOPT_HTTPHEADER     => array_merge([
                    'Accept: application/json',
                    'access-token: ' . $this->apiToken,
                    'User-Agent: FairTPRM-Grip-Integration/1.0',
                ], $jsonBody !== null ? ['Content-Type: application/json'] : []),
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$retryAfter) {
                    if (stripos($header, 'Retry-After:') === 0) {
                        $val = trim(substr($header, 12));
                        if (is_numeric($val)) {
                            $retryAfter = (int)$val;
                        } elseif (($ts = strtotime($val)) !== false) {
                            $retryAfter = max(0, $ts - time());
                        }
                    }
                    return strlen($header);
                },
            ]);
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody !== null ? json_encode($jsonBody) : '');
            } elseif ($method === 'DELETE') {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                if ($jsonBody !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody));
            }
            $body  = curl_exec($ch);
            $errno = curl_errno($ch);
            $err   = curl_error($ch);
            $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            // curl_close() is a deprecated no-op since PHP 8.0; the handle is freed
            // when $ch goes out of scope. Unset to be explicit without the warning.
            unset($ch);

            // A timeout or dropped connection is worth retrying; so are 429 and 5xx.
            // Numeric libcurl error codes: 28 operation timed out, 7 couldn't connect,
            // 52 got nothing, 56 recv error, 55 send error, 35 SSL connect error.
            $timedOut  = in_array($errno, [28, 7, 52, 56, 55, 35], true);
            $transient = $idempotent
                ? ($timedOut || $code === 429 || ($code >= 500 && $code < 600))
                : ($code === 429);

            if ($transient && $attempt < self::MAX_RETRIES) {
                $attempt++;
                if ($retryAfter !== null) {
                    $waitMs = min($retryAfter * 1000, self::BACKOFF_CAP_MS * 2);
                } else {
                    $waitMs = min(self::BACKOFF_CAP_MS, self::BACKOFF_BASE_MS * (1 << ($attempt - 1)));
                    $waitMs += random_int(0, (int)($waitMs / 2)); // jitter
                }
                usleep($waitMs * 1000);
                continue;
            }

            if ($body === false) {
                return [
                    'success' => false, 'http_code' => $code,
                    'error' => $err ?: 'cURL error', 'data' => null,
                    'timed_out' => $timedOut, 'attempts' => $attempt + 1,
                ];
            }
            // A write endpoint can answer 200 with an empty body.
            $decoded = trim((string)$body) === '' ? null : json_decode($body, true);
            $jsonOk = trim((string)$body) === '' || (json_last_error() === JSON_ERROR_NONE);

            return [
                'success'   => ($code >= 200 && $code < 300 && $jsonOk),
                'http_code' => $code,
                'error'     => $jsonOk ? '' : ('Invalid JSON: ' . json_last_error_msg()),
                'data'      => $jsonOk ? $decoded : null,
                'timed_out' => false,
                'attempts'  => $attempt + 1,
            ];
        }
    }

    /**
     * The user's BASE_URL points at /public/saas. Sibling endpoints
     * (/public/users, /public/alerts) hang off /public, so we resolve
     * relative paths starting with '/public/' against the host root and
     * everything else against the SaaS base URL.
     */
    private function buildUrl(string $relativeUrl, array $query): string
    {
        $relativeUrl = (string)$relativeUrl;
        if ($relativeUrl !== '' && strpos($relativeUrl, '/public/') === 0) {
            $parts = parse_url($this->baseUrl);
            $host = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
            if (!empty($parts['port'])) $host .= ':' . $parts['port'];
            $url = $host . $relativeUrl;
        } else {
            $url = $this->baseUrl . $relativeUrl;
        }
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        return $url;
    }

    public function testConnection(): array
    {
        $res = $this->request('', ['offset' => 0, 'limit' => 1]);
        if (!$res['success']) {
            $reason = $res['error'] ?: ('HTTP ' . $res['http_code']);
            if ($res['http_code'] === 401) $reason = 'Unauthorized — token rejected';
            if ($res['http_code'] === 404) $reason = 'Endpoint not found — check base URL';
            return ['success' => false, 'message' => $reason];
        }
        $count = is_array($res['data']) ? count($res['data']) : 0;
        return ['success' => true, 'message' => "Connected to Grip — sample returned {$count} record(s)"];
    }
}
