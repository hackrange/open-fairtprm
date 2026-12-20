<?php
// HeroService: HERO API: authentication, requests, connection test, cursor paging and domain extraction. A trait of
// HeroService: methods only; its constants and properties stay on the class.

trait HeroServiceApi
{

    // ------------------------------------------------------------------
    // Auth + HTTP
    // ------------------------------------------------------------------

    /** Exchange client credentials for a Bearer token (cached for the run). */
    private function authenticate(): array
    {
        if ($this->token !== '' && $this->tokenExpiry > time() + 30) {
            return ['success' => true];
        }
        if (!$this->isConfigured()) {
            return ['success' => false, 'http_code' => 0, 'error' => 'HERO is not configured'];
        }
        $ch = curl_init($this->baseUrl . '/v1/auth/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => self::REQUEST_TIMEOUT,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]),
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded',
                'User-Agent: FairTPRM-Hero-Integration/1.0',
            ],
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return ['success' => false, 'http_code' => $code, 'error' => $err ?: 'cURL error'];
        }
        $d = json_decode($body, true);
        if ($code < 200 || $code >= 300 || !is_array($d) || empty($d['access_token'])) {
            $msg = ($code === 401) ? 'Unauthorized — client credentials rejected' : ('Token request failed (HTTP ' . $code . ')');
            return ['success' => false, 'http_code' => $code, 'error' => $msg];
        }
        $this->token = (string)$d['access_token'];
        $this->tokenExpiry = time() + (int)($d['expires_in'] ?? 3600);
        return ['success' => true];
    }

    private function request(string $path, array $query = [], int $attempt = 1, ?int $timeout = null): array
    {
        $auth = $this->authenticate();
        if (empty($auth['success'])) {
            return ['success' => false, 'http_code' => $auth['http_code'] ?? 0, 'error' => $auth['error'] ?? 'auth failed', 'data' => null];
        }
        $url = $this->baseUrl . $path;
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        $retryAfter = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout ?? self::REQUEST_TIMEOUT,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Authorization: Bearer ' . $this->token,
                'User-Agent: FairTPRM-Hero-Integration/1.0',
            ],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$retryAfter) {
                if (stripos($header, 'Retry-After:') === 0) {
                    $retryAfter = (int)trim(substr($header, 12));
                }
                return strlen($header);
            },
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Rate limited — honour Retry-After (capped) or exponential backoff, then retry.
        if ($code === 429 && $attempt <= self::MAX_RETRIES) {
            // Honour Retry-After fully (HERO sends 50); cap at 60s as a safety net.
            $sleep = $retryAfter > 0 ? min($retryAfter, 60) : min((int)pow(2, $attempt), 60);
            sleep(max(1, $sleep));
            return $this->request($path, $query, $attempt + 1, $timeout);
        }

        if ($body === false) {
            return ['success' => false, 'http_code' => $code, 'error' => $err ?: 'cURL error', 'data' => null];
        }
        $decoded = json_decode($body, true);
        $jsonOk = (json_last_error() === JSON_ERROR_NONE);
        return [
            'success'   => ($code >= 200 && $code < 300 && $jsonOk),
            'http_code' => $code,
            'error'     => $jsonOk ? '' : ('Invalid JSON: ' . json_last_error_msg()),
            'data'      => $jsonOk ? $decoded : null,
        ];
    }

    public function testConnection(): array
    {
        $res = $this->request('/v1/vendors', ['page_size' => 1]);
        if (!$res['success']) {
            $reason = $res['error'] ?: ('HTTP ' . $res['http_code']);
            if ($res['http_code'] === 401) $reason = 'Unauthorized — client credentials rejected';
            if ($res['http_code'] === 404) $reason = 'Endpoint not found — check base URL';
            return ['success' => false, 'message' => $reason];
        }
        $count = isset($res['data']['data']) && is_array($res['data']['data']) ? count($res['data']['data']) : 0;
        return ['success' => true, 'message' => "Connected to HERO — sample returned {$count} record(s)"];
    }

    // ------------------------------------------------------------------
    // Cursor pagination
    // ------------------------------------------------------------------

    /**
     * Fetch only the FIRST page of a list endpoint (up to PAGE_SIZE items). Used
     * for per-vendor users, where paging every vendor's full list would make the
     * scheduled sync run for ~an hour. Exact for vendors with <= PAGE_SIZE users.
     */
    private function fetchUsersPage(string $path): array
    {
        // Use the shorter USERS_TIMEOUT: huge-tenant /users calls that hang should
        // fail fast and be skipped instead of stalling the whole run for 30s each.
        $res = $this->request($path, ['page_size' => self::PAGE_SIZE], 1, $this->usersTimeout);
        if (!$res['success']) {
            throw new RuntimeException("HERO fetch {$path} failed: " . ($res['error'] ?: 'HTTP ' . $res['http_code']));
        }
        $d = is_array($res['data']) ? $res['data'] : [];
        return is_array($d['data'] ?? null) ? $d['data'] : [];
    }

    /** @return array<int,array> All items across all pages of a list endpoint. */
    private function fetchAllCursor(string $path): array
    {
        $all = [];
        $cursor = null;
        $guard = 0;
        while (true) {
            $query = ['page_size' => self::PAGE_SIZE];
            if ($cursor !== null && $cursor !== '') $query['cursor'] = $cursor;
            $res = $this->request($path, $query);
            if (!$res['success']) {
                throw new RuntimeException("HERO fetch {$path} failed: " . ($res['error'] ?: 'HTTP ' . $res['http_code']));
            }
            $d = is_array($res['data']) ? $res['data'] : [];
            $page = is_array($d['data'] ?? null) ? $d['data'] : [];
            foreach ($page as $row) $all[] = $row;
            $cursor = $d['next_cursor'] ?? null;
            if ($cursor === null || $cursor === '' || empty($page)) break;
            if (++$guard > 1000) break; // runaway-pagination backstop
        }
        return $all;
    }

    // ------------------------------------------------------------------
    // Domain normalization (kept identical to GripService for consistent matching)
    // ------------------------------------------------------------------

    public static function extractDomain(?string $urlOrHost): string
    {
        if (!$urlOrHost) return '';
        $s = trim($urlOrHost);
        if ($s === '') return '';
        if (strpos($s, '://') === false) $s = '//' . $s;
        $parts = @parse_url($s);
        if (!$parts || empty($parts['host'])) {
            $s = ltrim($s, '/');
            $parts = ['host' => preg_replace('#[/?#].*$#', '', $s)];
        }
        $host = strtolower($parts['host']);
        if (strpos($host, ':') !== false) $host = explode(':', $host, 2)[0];
        if (strpos($host, 'www.') === 0) $host = substr($host, 4);
        if (filter_var($host, FILTER_VALIDATE_IP)) return $host;

        $labels = array_values(array_filter(explode('.', $host), fn($l) => $l !== ''));
        $n = count($labels);
        if ($n <= 2) return implode('.', $labels);
        $multiLabelTlds = [
            'co.uk','org.uk','ac.uk','gov.uk','com.au','net.au','org.au','co.nz',
            'co.jp','com.br','com.mx','co.in','co.za','com.sg','com.cn',
        ];
        $lastTwo = $labels[$n - 2] . '.' . $labels[$n - 1];
        if (in_array($lastTwo, $multiLabelTlds, true) && $n >= 3) {
            return $labels[$n - 3] . '.' . $lastTwo;
        }
        return $labels[$n - 2] . '.' . $labels[$n - 1];
    }
}
