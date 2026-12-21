<?php
/**
 * DocuSign eSignature REST API client for the CLM connector: JWT grant, account discovery and the few envelope
 * calls the connector needs.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * - Authentication is the JWT grant (RS256): the integration key, the impersonated user and an RSA private key.
 *   A token lasts an hour and is cached encrypted; a new one is requested a quarter of an hour before it ends.
 * - The account id and its base address come from /oauth/userinfo and are cached for a day, never typed in.
 * - Only DocuSign hosts over HTTPS are called, redirects are not followed, and the private key, tokens and
 *   document bytes are never written to a log.
 * - Nothing here retries a create: the connector decides, after looking the envelope up by its transaction id.
 */
class DocuSignClient
{
    const AUTH = ['demo' => 'account-d.docusign.com', 'production' => 'account.docusign.com'];
    const SCOPE = 'signature impersonation';
    const TIMEOUT = 45;
    const TOKEN_MARGIN = 900;
    const ACCOUNT_TTL = 86400;
    /** Tests only: see mockBase(). */
    const MOCK_FILE = '/tmp/fairtprm-docusign-mock';
    /** Marks the return from the consent page (the settings page then tests the connection). */
    const CONSENT_STATE = 'ds_consent';
    /** app_config keys (without the clm_docusign_ prefix) => stored encrypted? */
    const KEYS = ['enabled' => false, 'env' => false, 'integration_key' => false, 'user_id' => false, 'private_key' => true,
                  'account_id' => false, 'account_name' => false, 'base_uri' => false, 'account_at' => false, 'token' => true,
                  'webhook' => false, 'hmac_key' => true, 'checked_at' => false, 'check_result' => false];

    private Database $db;
    private array $cfg;
    private int $timeout = self::TIMEOUT;

    public function __construct(?Database $db = null, ?array $cfg = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->cfg = $cfg ?? self::config();
    }

    // ------------------------------------------------------------------ settings

    public static function config(): array
    {
        $out = [];
        foreach (self::KEYS as $k => $enc) $out[$k] = (string)getAppConfig('clm_docusign_' . $k, '');
        if ($out['env'] !== 'production') $out['env'] = 'demo';
        return $out;
    }

    /** Switched on, credentials present and a connection test has found the account. */
    public static function ready(?array $cfg = null): bool
    {
        $cfg = $cfg ?? self::config();
        return $cfg['enabled'] === '1' && $cfg['integration_key'] !== '' && $cfg['user_id'] !== '' && $cfg['private_key'] !== ''
            && $cfg['account_id'] !== '' && $cfg['base_uri'] !== '';
    }

    public static function setConfig(Database $db, string $key, string $value): void
    {
        if (!array_key_exists($key, self::KEYS)) throw new InvalidArgumentException('unknown setting');
        $enc = self::KEYS[$key];
        $stored = ($enc && $value !== '') ? (new Encryption())->encrypt($value) : $value;
        $db->query("INSERT INTO app_config (config_key, config_value, is_encrypted, description) VALUES (:k, :v, :e, :d)
                    ON DUPLICATE KEY UPDATE config_value = VALUES(config_value), is_encrypted = VALUES(is_encrypted)",
                   [':k' => 'clm_docusign_' . $key, ':v' => $stored, ':e' => $enc ? 1 : 0, ':d' => 'CLM DocuSign connector setting']);
        getAppConfig('', null, true);
    }

    /**
     * Save the settings form (CLM Settings, administrators). Returns a list of error keys; nothing is saved when
     * there is one. A blank private key or HMAC key keeps the stored one. Changing who we sign in as forgets the
     * account and the cached token, so the next connection test finds them again.
     */
    public static function saveSettings(Database $db, array $in): array
    {
        $old = self::config();
        $v = fn(string $k) => trim((string)($in[$k] ?? ''));
        $new = ['enabled' => empty($in['enabled']) ? '0' : '1', 'env' => $v('env') === 'production' ? 'production' : 'demo',
                'integration_key' => strtolower($v('integration_key')), 'user_id' => strtolower($v('user_id')), 'account_id' => strtolower($v('account_id')),
                'webhook' => empty($in['webhook']) ? '0' : '1'];
        $errs = [];
        if ($new['integration_key'] !== '' && !self::isGuid($new['integration_key'])) $errs[] = 'contracts.ds_err_f_key';
        if ($new['user_id'] !== '' && !self::isGuid($new['user_id'])) $errs[] = 'contracts.ds_err_f_user';
        if ($new['account_id'] !== '' && !self::isGuid($new['account_id'])) $errs[] = 'contracts.ds_err_f_account';
        $pem = str_replace("\r", '', $v('private_key'));
        if ($pem !== '') {
            $k = strlen($pem) <= 8000 ? @openssl_pkey_get_private($pem) : false;
            $d = $k ? openssl_pkey_get_details($k) : null;
            if (!$d || ($d['type'] ?? -1) !== OPENSSL_KEYTYPE_RSA || (int)($d['bits'] ?? 0) < 2048) $errs[] = 'contracts.ds_err_f_pem';
            else $new['private_key'] = $pem;
        }
        $hmac = $v('hmac_key');
        if ($hmac !== '') {
            if (strlen($hmac) < 20 || strlen($hmac) > 200 || preg_match('/\s/', $hmac)) $errs[] = 'contracts.ds_err_f_hmac';
            else $new['hmac_key'] = $hmac;
        }
        // A key that was entered (even a wrong one, reported above) is not also reported as missing.
        $have = fn(string $k) => ($new[$k] ?? $old[$k]) !== '' || ($k === 'private_key' && $pem !== '') || ($k === 'hmac_key' && $hmac !== '');
        if ($new['enabled'] === '1' && !($have('integration_key') && $have('user_id') && $have('private_key'))) $errs[] = 'contracts.ds_err_f_missing';
        if ($new['webhook'] === '1' && !$have('hmac_key')) $errs[] = 'contracts.ds_err_f_hmac_missing';
        if ($errs) return array_values(array_unique($errs));
        $changed = false;
        foreach (['env', 'integration_key', 'user_id', 'account_id', 'private_key'] as $k) if (isset($new[$k]) && $new[$k] !== $old[$k]) $changed = true;
        foreach ($new as $k => $val) self::setConfig($db, $k, $val);
        if ($changed) foreach (['base_uri', 'account_name', 'account_at', 'token', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        return [];
    }

    /** Remove the private key, the HMAC key and the cached token, and switch the connector off. */
    public static function clearCredentials(Database $db): void
    {
        foreach (['private_key', 'hmac_key', 'token', 'base_uri', 'account_at', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        self::setConfig($db, 'enabled', '0');
        self::setConfig($db, 'webhook', '0');
    }

    /**
     * Sign in, find the account and read it once. Stores the outcome; the connector is ready only after a test
     * that passed. Returns ['ok', 'account', 'error', 'detail'].
     */
    public function testConnection(): array
    {
        try {
            $this->token(true);
            $acc = $this->discover($this->cfg['account_id'] !== '' ? $this->cfg['account_id'] : null);
            $r = $this->api('GET', '');
            if ($r['status'] !== 200) $this->fail($r);
            $res = ['ok' => true, 'account' => $acc['account_name'], 'error' => '', 'detail' => ''];
        } catch (DocuSignException $e) {
            $res = ['ok' => false, 'account' => '', 'error' => $e->getMessage(), 'detail' => $e->detail];
            self::setConfig($this->db, 'base_uri', '');
        }
        self::setConfig($this->db, 'checked_at', gmdate('Y-m-d H:i:s'));
        self::setConfig($this->db, 'check_result', (string)json_encode(['ok' => $res['ok'], 'error' => $res['error'], 'detail' => $res['detail']]));
        return $res;
    }

    public static function isGuid(string $v): bool
    {
        return (bool)preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $v);
    }

    /** The page where an administrator of the DocuSign account grants the application consent, once. */
    public function consentUrl(string $redirect): string
    {
        return 'https://' . self::AUTH[$this->cfg['env']] . '/oauth/auth?response_type=code&scope=' . rawurlencode(self::SCOPE)
             . '&client_id=' . rawurlencode($this->cfg['integration_key']) . '&redirect_uri=' . rawurlencode($redirect) . '&state=' . self::CONSENT_STATE;
    }

    // ------------------------------------------------------------------ hosts

    /**
     * Tests only: a mock DocuSign at http://127.0.0.1:<port>, named in a file that root owns and nobody else can
     * write (the web server cannot create it). Never set in production.
     */
    public static function mockBase(): ?string
    {
        clearstatcache(true, self::MOCK_FILE);
        if (!@is_file(self::MOCK_FILE) || @fileowner(self::MOCK_FILE) !== 0 || (@fileperms(self::MOCK_FILE) & 0022)) return null;
        $u = trim((string)@file_get_contents(self::MOCK_FILE));
        return preg_match('#^http://127\.0\.0\.1:\d{2,5}$#', $u) ? $u : null;
    }

    private function authBase(): string
    {
        return ($m = self::mockBase()) ? $m : 'https://' . self::AUTH[$this->cfg['env']];
    }

    /** The audience claim is the real authorization host, also against the mock. */
    private function audience(): string
    {
        return self::AUTH[$this->cfg['env']];
    }

    /** An API base address DocuSign may hand out: https://<name>.docusign.net (or .com), nothing else. */
    public static function allowedBase(string $url): bool
    {
        if ($m = self::mockBase()) return $url === $m;
        return (bool)preg_match('#^https://[a-z0-9][a-z0-9.-]{0,60}\.docusign\.(net|com)$#', $url);
    }

    private function allowedUrl(string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return false;
        $base = strtolower($p['scheme'] ?? '') . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . (int)$p['port'] : '');
        return $base === $this->authBase() || self::allowedBase($base);
    }

    // ------------------------------------------------------------------ token and account

    private static function b64(string $x): string
    {
        return rtrim(strtr(base64_encode($x), '+/', '-_'), '=');
    }

    /** The signed assertion for the JWT grant. */
    public function assertion(?int $now = null): string
    {
        $now = $now ?? time();
        $key = @openssl_pkey_get_private($this->cfg['private_key']);
        if ($key === false) throw new DocuSignException('contracts.ds_err_key', 'private key');
        $d = openssl_pkey_get_details($key);
        if (($d['type'] ?? -1) !== OPENSSL_KEYTYPE_RSA || (int)($d['bits'] ?? 0) < 2048) throw new DocuSignException('contracts.ds_err_key', 'rsa 2048');
        $in = self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . self::b64(json_encode([
            'iss' => $this->cfg['integration_key'], 'sub' => $this->cfg['user_id'], 'aud' => $this->audience(),
            'iat' => $now, 'exp' => $now + 3600, 'scope' => self::SCOPE]));
        $sig = '';
        if (!openssl_sign($in, $sig, $key, OPENSSL_ALGO_SHA256)) throw new DocuSignException('contracts.ds_err_key', 'sign');
        return $in . '.' . self::b64($sig);
    }

    /** A bearer token: the cached one while it has a quarter of an hour left, otherwise a new one. */
    public function token(bool $fresh = false): string
    {
        if (!$fresh) {
            $c = json_decode($this->cfg['token'], true);
            // The cache is tied to the credentials it was issued for.
            if (is_array($c) && ($c['for'] ?? '') === $this->credentialId() && (int)($c['exp'] ?? 0) - self::TOKEN_MARGIN > time() && ($c['t'] ?? '') !== '') return (string)$c['t'];
        }
        $r = $this->http('POST', $this->authBase() . '/oauth/token',
                         http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $this->assertion()]),
                         ['Content-Type: application/x-www-form-urlencoded'], false);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !is_array($j) || empty($j['access_token'])) {
            $err = is_array($j) ? (string)($j['error'] ?? '') : '';
            throw new DocuSignException($err === 'consent_required' ? 'contracts.ds_err_consent' : ($r['status'] === 0 ? 'contracts.ds_err_network' : 'contracts.ds_err_auth'),
                                        self::clean($err !== '' ? $err : (string)$r['status']), $r['status']);
        }
        $tok = (string)$j['access_token'];
        $this->cfg['token'] = json_encode(['t' => $tok, 'exp' => time() + max(60, min(3600, (int)($j['expires_in'] ?? 3600))), 'for' => $this->credentialId()]);
        self::setConfig($this->db, 'token', $this->cfg['token']);
        return $tok;
    }

    private function credentialId(): string
    {
        return hash('sha256', $this->cfg['env'] . '|' . $this->cfg['integration_key'] . '|' . $this->cfg['user_id'] . '|' . hash('sha256', $this->cfg['private_key']));
    }

    /**
     * The account and its base address, from /oauth/userinfo; cached for a day. With $pick, that account id is
     * chosen (it must be one of the user's); otherwise the stored one if still listed, otherwise the default.
     * Returns ['account_id', 'account_name', 'base_uri', 'accounts' => [[id, name, default]]].
     */
    public function discover(?string $pick = null): array
    {
        $r = $this->http('GET', $this->authBase() . '/oauth/userinfo', null, []);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !is_array($j)) throw new DocuSignException($r['status'] === 0 ? 'contracts.ds_err_network' : 'contracts.ds_err_auth', (string)$r['status'], $r['status']);
        $list = [];
        foreach ((array)($j['accounts'] ?? []) as $a) {
            if (!is_array($a) || !self::isGuid((string)($a['account_id'] ?? '')) || !self::allowedBase((string)($a['base_uri'] ?? ''))) continue;
            $list[strtolower((string)$a['account_id'])] = ['id' => strtolower((string)$a['account_id']), 'name' => mb_substr((string)($a['account_name'] ?? ''), 0, 200),
                                                         'base_uri' => (string)$a['base_uri'], 'default' => !empty($a['is_default'])];
        }
        if (!$list) throw new DocuSignException('contracts.ds_err_no_account', 'accounts');
        $want = strtolower((string)($pick ?? $this->cfg['account_id']));
        if ($pick !== null && $pick !== '' && !isset($list[$want])) throw new DocuSignException('contracts.ds_err_account', 'not listed');
        $acc = $list[$want] ?? null;
        if (!$acc) foreach ($list as $a) if ($a['default']) $acc = $a;
        $acc = $acc ?: reset($list);
        foreach (['account_id' => $acc['id'], 'account_name' => $acc['name'], 'base_uri' => $acc['base_uri'], 'account_at' => (string)time()] as $k => $v) {
            self::setConfig($this->db, $k, $v);
            $this->cfg[$k] = $v;
        }
        return ['account_id' => $acc['id'], 'account_name' => $acc['name'], 'base_uri' => $acc['base_uri'], 'accounts' => array_values($list)];
    }

    private function apiBase(): string
    {
        if ($this->cfg['account_id'] === '' || $this->cfg['base_uri'] === '' || (int)$this->cfg['account_at'] < time() - self::ACCOUNT_TTL) $this->discover();
        if (!self::allowedBase($this->cfg['base_uri']) || !self::isGuid($this->cfg['account_id'])) throw new DocuSignException('contracts.ds_err_account', 'base');
        return $this->cfg['base_uri'] . '/restapi/v2.1/accounts/' . $this->cfg['account_id'];
    }

    // ------------------------------------------------------------------ envelopes

    /** One API call. A 401 is retried once with a fresh token. Returns ['status', 'json', 'body', 'headers']. */
    public function api(string $method, string $path, ?array $json = null, array $query = [], string $accept = 'application/json'): array
    {
        $url = $this->apiBase() . $path . ($query ? '?' . http_build_query($query) : '');
        $body = $json === null ? null : json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $hdr = $json === null ? [] : ['Content-Type: application/json'];
        $r = $this->http($method, $url, $body, $hdr, true, $accept);
        if ($r['status'] === 401) {
            $this->token(true);
            $r = $this->http($method, $url, $body, $hdr, true, $accept);
        }
        $r['json'] = $accept === 'application/json' ? (json_decode($r['body'], true) ?: null) : null;
        return $r;
    }

    /** Throw the right error for a response that is not a success. Never includes the response body. */
    public function fail(array $r): void
    {
        $code = is_array($r['json'] ?? null) ? (string)($r['json']['errorCode'] ?? '') : '';
        $key = match (true) {
            $r['status'] === 0 => 'contracts.ds_err_network',
            $r['status'] === 429 => 'contracts.ds_err_rate',
            $r['status'] === 401 || $r['status'] === 403 => 'contracts.ds_err_auth',
            $r['status'] === 404 => 'contracts.ds_err_not_found',
            $r['status'] >= 500 => 'contracts.ds_err_server',
            default => 'contracts.ds_err_request',
        };
        throw new DocuSignException($key, self::clean($code !== '' ? $code : (string)$r['status']), $r['status']);
    }

    /** Create and send. Returns the envelope id. The caller stored the transaction id before calling. */
    public function createEnvelope(array $body): string
    {
        $r = $this->api('POST', '/envelopes', $body);
        $id = is_array($r['json']) ? (string)($r['json']['envelopeId'] ?? '') : '';
        if ($r['status'] !== 201 || !self::isGuid($id)) $this->fail($r);
        return strtolower($id);
    }

    /** The envelope created with this transaction id, if DocuSign has one (it remembers the id for seven days). */
    public function findByTransaction(string $transactionId): ?array
    {
        $r = $this->api('GET', '/envelopes', null, ['transaction_ids' => $transactionId]);
        if ($r['status'] !== 200) $this->fail($r);
        foreach ((array)($r['json']['envelopes'] ?? []) as $e) if (is_array($e) && self::isGuid((string)($e['envelopeId'] ?? ''))) return $e;
        return null;
    }

    /** Status and dates of one envelope, with its recipients. */
    public function envelope(string $envelopeId): array
    {
        if (!self::isGuid($envelopeId)) throw new DocuSignException('contracts.ds_err_request', 'id');
        $r = $this->api('GET', '/envelopes/' . strtolower($envelopeId), null, ['include' => 'recipients']);
        if ($r['status'] !== 200 || !is_array($r['json'])) $this->fail($r);
        return $r['json'];
    }

    /** Envelopes whose status changed since $fromIso (UTC), newest page last; follows nextUri up to $maxPages. */
    public function changedSince(string $fromIso, int $maxPages = 5): array
    {
        $out = [];
        $q = ['from_date' => $fromIso, 'count' => 100, 'start_position' => 0];
        for ($i = 0; $i < $maxPages; $i++) {
            $r = $this->api('GET', '/envelopes', null, $q);
            if ($r['status'] !== 200) $this->fail($r);
            $rows = (array)($r['json']['envelopes'] ?? []);
            foreach ($rows as $e) if (is_array($e)) $out[] = $e;
            if (empty($r['json']['nextUri']) || !$rows) break;
            $q['start_position'] += count($rows);
        }
        return $out;
    }

    /** The bytes of a document of the envelope: 'combined' (all documents with the certificate) or 'certificate'. */
    public function document(string $envelopeId, string $which = 'combined'): string
    {
        if (!self::isGuid($envelopeId) || !in_array($which, ['combined', 'certificate'], true)) throw new DocuSignException('contracts.ds_err_request', 'id');
        $r = $this->api('GET', '/envelopes/' . strtolower($envelopeId) . '/documents/' . $which, null, $which === 'combined' ? ['certificate' => 'true'] : [], 'application/pdf');
        if ($r['status'] !== 200 || strncmp($r['body'], '%PDF-', 5) !== 0) $this->fail($r + ['json' => null]);
        return $r['body'];
    }

    /** Void an envelope that is still out. */
    public function void(string $envelopeId, string $reason): void
    {
        if (!self::isGuid($envelopeId)) throw new DocuSignException('contracts.ds_err_request', 'id');
        $r = $this->api('PUT', '/envelopes/' . strtolower($envelopeId), ['status' => 'voided', 'voidedReason' => mb_substr($reason, 0, 200)]);
        if ($r['status'] !== 200) $this->fail($r);
    }

    // ------------------------------------------------------------------ transport

    private static function clean(string $v): string
    {
        return preg_replace('/[^A-Za-z0-9_.]/', '', mb_substr($v, 0, 60)) ?: 'error';
    }

    private function http(string $method, string $url, ?string $body, array $headers, bool $auth = true, string $accept = 'application/json'): array
    {
        if (!$this->allowedUrl($url)) throw new DocuSignException('contracts.ds_err_request', 'host');
        if ($auth) $headers[] = 'Authorization: Bearer ' . $this->token();
        $headers[] = 'Accept: ' . $accept;
        $rh = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_PROTOCOLS => self::mockBase() ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$rh) {
                $p = strpos($line, ':');
                if ($p !== false) $rh[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                return strlen($line);
            },
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        elseif ($method === 'POST' || $method === 'PUT') curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        $out = curl_exec($ch);
        $status = $out === false ? 0 : (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch);
        return ['status' => $status, 'headers' => $rh, 'body' => $out === false ? '' : (string)$out];
    }

    public function setTimeout(int $seconds): void
    {
        $this->timeout = max(2, min(120, $seconds));
    }
}

class DocuSignException extends RuntimeException
{
    public string $detail;
    public int $status;

    public function __construct(string $key, string $detail = '', int $status = 0)
    {
        parent::__construct($key);
        $this->detail = $detail;
        $this->status = $status;
    }
}
