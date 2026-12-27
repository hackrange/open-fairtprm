<?php
/**
 * Adobe Acrobat Sign REST API (v6) client for the CLM connector: OAuth sign-in, token refresh and the few agreement
 * calls the connector needs.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * - Sign-in is OAuth 2.0 (authorization code), done once by an administrator from CLM Settings. The refresh token
 *   is stored encrypted; an access token lasts an hour, is cached encrypted and renewed a quarter of an hour early.
 * - The account's API host (api_access_point) comes back with the sign-in and must be an Acrobat Sign host.
 * - The sign-in page is on the account's own host when one is set (secure.na4.adobesign.com, ...): some
 *   applications are refused at the shared secure.adobesign.com with "client configuration is invalid".
 * - Only Acrobat Sign hosts over HTTPS are called, redirects are not followed, and secrets, tokens and document
 *   bytes are never written to a log.
 * - Nothing here retries a create: the connector decides, after looking the agreement up by its own id.
 * Acrobat Sign is a trademark of Adobe. FairTPRM is not affiliated with or endorsed by Adobe.
 */
class AdobeSignClient
{
    /** Where an administrator signs in when no account host is set. */
    const AUTH_HOST = 'secure.adobesign.com';
    const SCOPE = 'user_read:self agreement_read:self agreement_write:self agreement_send:self webhook_read:self webhook_write:self';
    const TIMEOUT = 45;
    const TOKEN_MARGIN = 900;
    /** Tests only: see mockBase(). */
    const MOCK_FILE = '/tmp/fairtprm-adobesign-mock';
    /** app_config keys (without the clm_adobesign_ prefix) => stored encrypted? */
    const KEYS = ['enabled' => false, 'client_id' => false, 'auth_host' => false, 'client_secret' => true, 'refresh_token' => true, 'token' => true,
                  'api_base' => false, 'web_base' => false, 'account_email' => false, 'webhook' => false, 'webhook_secret' => true,
                  'webhook_id' => false, 'checked_at' => false, 'check_result' => false];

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
        foreach (self::KEYS as $k => $enc) $out[$k] = (string)getAppConfig('clm_adobesign_' . $k, '');
        return $out;
    }

    /** Switched on, the application's credentials present, and an administrator has signed in. */
    public static function ready(?array $cfg = null): bool
    {
        $cfg = $cfg ?? self::config();
        return $cfg['enabled'] === '1' && $cfg['client_id'] !== '' && $cfg['client_secret'] !== '' && $cfg['refresh_token'] !== ''
            && self::allowedBase($cfg['api_base']);
    }

    public static function setConfig(Database $db, string $key, string $value): void
    {
        if (!array_key_exists($key, self::KEYS)) throw new InvalidArgumentException('unknown setting');
        $enc = self::KEYS[$key];
        $stored = ($enc && $value !== '') ? (new Encryption())->encrypt($value) : $value;
        $db->query("INSERT INTO app_config (config_key, config_value, is_encrypted, description) VALUES (:k, :v, :e, :d)
                    ON DUPLICATE KEY UPDATE config_value = VALUES(config_value), is_encrypted = VALUES(is_encrypted)",
                   [':k' => 'clm_adobesign_' . $key, ':v' => $stored, ':e' => $enc ? 1 : 0, ':d' => 'CLM Acrobat Sign connector setting']);
        getAppConfig('', null, true);
    }

    /** Client ids and secrets of Acrobat Sign applications: letters, digits, dashes and underscores. */
    public static function isToken(string $v, int $min = 10, int $max = 200): bool
    {
        return strlen($v) >= $min && strlen($v) <= $max && (bool)preg_match('/^[A-Za-z0-9_.*-]+$/', $v);
    }

    /** Agreement ids as Acrobat Sign hands them out. */
    public static function isId(string $v): bool
    {
        return self::isToken($v, 8, 120);
    }

    /**
     * Save the settings form (CLM Settings, administrators). Returns a list of error keys; nothing is saved when
     * there is one. A blank secret keeps the stored one. Changing the application forgets the sign-in.
     */
    public static function saveSettings(Database $db, array $in): array
    {
        $old = self::config();
        $v = fn(string $k) => trim((string)($in[$k] ?? ''));
        $new = ['enabled' => empty($in['enabled']) ? '0' : '1', 'client_id' => $v('client_id'), 'webhook' => empty($in['webhook']) ? '0' : '1'];
        $errs = [];
        if ($new['client_id'] !== '' && !self::isToken($new['client_id'])) $errs[] = 'contracts.as_err_f_client';
        // Optional: the address of the account's Acrobat Sign pages, pasted from the browser or typed as a host.
        if (array_key_exists('auth_host', $in)) {
            $new['auth_host'] = self::normalizeAuthHost($v('auth_host'));
            if ($v('auth_host') !== '' && $new['auth_host'] === '') $errs[] = 'contracts.as_err_f_host';
        }
        $secret = $v('client_secret');
        if ($secret !== '') {
            if (!self::isToken($secret)) $errs[] = 'contracts.as_err_f_secret';
            else $new['client_secret'] = $secret;
        }
        $have = fn(string $k) => ($new[$k] ?? $old[$k]) !== '';
        if (!$errs && $new['enabled'] === '1' && !($have('client_id') && $have('client_secret'))) $errs[] = 'contracts.as_err_f_missing';
        if ($errs) return array_values(array_unique($errs));
        $changed = $new['client_id'] !== $old['client_id'] || isset($new['client_secret']);
        foreach ($new as $k => $val) self::setConfig($db, $k, $val);
        // Another application: the sign-in and the listener belonged to the old one. A new listener secret makes
        // the old registration's calls go nowhere (Acrobat Sign switches it off after its retries).
        if ($changed) foreach (['refresh_token', 'token', 'api_base', 'web_base', 'account_email', 'webhook_id', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        if ($changed || $old['webhook_secret'] === '') self::setConfig($db, 'webhook_secret', bin2hex(random_bytes(24)));
        return [];
    }

    /** Remove the secret, the sign-in and the cached token, and switch the connector off. */
    public static function clearCredentials(Database $db): void
    {
        foreach (['client_secret', 'refresh_token', 'token', 'api_base', 'web_base', 'account_email', 'webhook_id', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        self::setConfig($db, 'enabled', '0');
        self::setConfig($db, 'webhook', '0');
    }

    // ------------------------------------------------------------------ hosts

    /**
     * Tests only: a mock Acrobat Sign at http://127.0.0.1:<port>, named in a file that root owns and nobody else can
     * write (the web server cannot create it). Never set in production.
     */
    public static function mockBase(): ?string
    {
        clearstatcache(true, self::MOCK_FILE);
        if (!@is_file(self::MOCK_FILE) || @fileowner(self::MOCK_FILE) !== 0 || (@fileperms(self::MOCK_FILE) & 0022)) return null;
        $u = trim((string)@file_get_contents(self::MOCK_FILE));
        return preg_match('#^http://127\.0\.0\.1:\d{2,5}$#', $u) ? $u : null;
    }

    /** An Acrobat Sign host: https://api.<shard>.adobesign.com, secure.<shard>.echosign.com, ... nothing else. */
    public static function allowedBase(string $url): bool
    {
        if ($m = self::mockBase()) return $url === $m;
        return (bool)preg_match('#^https://(api|secure)(\.[a-z0-9]{2,12})?\.(adobesign\.com|echosign\.com|adobesign\.us)$#', $url);
    }

    /** The host part of an access point as Acrobat Sign gives it ("https://api.na1.adobesign.com/"), or ''. */
    public static function normalizeBase(string $url): string
    {
        $p = parse_url(trim($url));
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || (($p['path'] ?? '/') !== '/' && ($p['path'] ?? '') !== '')) return '';
        $b = strtolower($p['scheme'] ?? '') . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . (int)$p['port'] : '');
        return self::allowedBase($b) ? $b : '';
    }

    /**
     * The host of the account's Acrobat Sign pages from what an administrator entered: a bare host or any address on
     * it ("https://secure.na4.adobesign.com/account/..."). Only secure.<shard> hosts of Acrobat Sign; '' otherwise.
     */
    public static function normalizeAuthHost(string $in): string
    {
        $in = trim($in);
        if ($in === '' || strlen($in) > 300 || preg_match('/\s/', $in)) return '';
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $in)) $in = 'https://' . $in;
        $p = parse_url($in);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['port']) || strtolower($p['scheme'] ?? '') !== 'https') return '';
        $h = strtolower($p['host']);
        return preg_match('#^secure(\.[a-z0-9]{2,12})?\.(adobesign\.com|echosign\.com|adobesign\.us)$#', $h) ? $h : '';
    }

    /** The sign-in host for these settings: the account's own when set, else the shared one. */
    public static function signInHost(array $cfg): string
    {
        $h = self::normalizeAuthHost((string)($cfg['auth_host'] ?? ''));
        return $h !== '' ? $h : self::AUTH_HOST;
    }

    /**
     * The API host that goes with an account's sign-in host (secure.na4.adobesign.com -> https://api.na4.adobesign.com),
     * for a sign-in return without api_access_point. '' for the shared host: it does not know every application.
     */
    public static function apiBaseFor(string $signInHost): string
    {
        return ($m = self::mockBase()) ? $m : self::apiHostFor($signInHost);
    }

    /** The pure mapping behind apiBaseFor(), without the test mock. */
    public static function apiHostFor(string $signInHost): string
    {
        if (!preg_match('#^secure\.([a-z0-9]{2,12})\.(adobesign\.com|echosign\.com|adobesign\.us)$#', $signInHost, $mm)) return '';
        return 'https://api.' . $mm[1] . '.' . $mm[2];
    }

    private function authBase(): string
    {
        return ($m = self::mockBase()) ? $m : 'https://' . self::signInHost($this->cfg);
    }

    private function allowedUrl(string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return false;
        $base = strtolower($p['scheme'] ?? '') . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . (int)$p['port'] : '');
        return $base === $this->authBase() || self::allowedBase($base);
    }

    // ------------------------------------------------------------------ sign-in

    /** The page where an administrator signs in to Acrobat Sign and allows the application. */
    public function authorizeUrl(string $redirect, string $state): string
    {
        return $this->authBase() . '/public/oauth/v2?' . http_build_query(['response_type' => 'code', 'client_id' => $this->cfg['client_id'],
            'redirect_uri' => $redirect, 'scope' => self::SCOPE, 'state' => $state], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Back from the sign-in page: exchange the code for tokens at the account's API host. Stores the refresh token
     * and the host. Throws on anything that is not a clean success. Acrobat Sign does not always name the API host
     * in the return; then the host that goes with the sign-in host is used and the account's own is read after.
     */
    public function exchangeCode(string $code, string $apiAccessPoint, string $webAccessPoint, string $redirect): void
    {
        $derived = trim($apiAccessPoint) === '';
        $base = $derived ? self::apiBaseFor(self::signInHost($this->cfg)) : self::normalizeBase($apiAccessPoint);
        if ($base === '' || !self::isToken($code, 8, 400)) throw new AdobeSignException('contracts.as_err_signin', 'callback');
        $r = $this->http('POST', $base . '/oauth/v2/token', http_build_query(['grant_type' => 'authorization_code', 'code' => $code,
            'client_id' => $this->cfg['client_id'], 'client_secret' => $this->cfg['client_secret'], 'redirect_uri' => $redirect]),
            ['Content-Type: application/x-www-form-urlencoded'], false);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !is_array($j) || empty($j['access_token']) || empty($j['refresh_token'])) {
            throw new AdobeSignException($r['status'] === 0 ? 'contracts.as_err_network' : 'contracts.as_err_signin', self::clean((string)($j['error'] ?? $r['status'])), $r['status']);
        }
        $web = self::normalizeBase($webAccessPoint);
        foreach (['refresh_token' => (string)$j['refresh_token'], 'api_base' => $base, 'web_base' => $web] as $k => $val) {
            self::setConfig($this->db, $k, $val);
            $this->cfg[$k] = $val;
        }
        $this->keepToken((string)$j['access_token'], (int)($j['expires_in'] ?? 3600));
        if ($derived) $this->learnBaseUris((string)$j['access_token'], (int)($j['expires_in'] ?? 3600));
    }

    /** Ask Acrobat Sign for the account's own hosts (GET /baseUris) and keep them when they are Acrobat Sign hosts. */
    private function learnBaseUris(string $tok, int $expiresIn): void
    {
        try { $r = $this->api('GET', '/baseUris'); } catch (AdobeSignException $e) { return; }
        if ($r['status'] !== 200 || !is_array($r['json'])) return;
        $api = self::normalizeBase((string)($r['json']['apiAccessPoint'] ?? ''));
        $web = self::normalizeBase((string)($r['json']['webAccessPoint'] ?? ''));
        if ($web !== '') { self::setConfig($this->db, 'web_base', $web); $this->cfg['web_base'] = $web; }
        if ($api === '' || $api === $this->cfg['api_base']) return;
        self::setConfig($this->db, 'api_base', $api);
        $this->cfg['api_base'] = $api;
        $this->keepToken($tok, $expiresIn);
    }

    private function keepToken(string $tok, int $expiresIn): void
    {
        // Documented in seconds (3600); a value in milliseconds is read as such.
        if ($expiresIn > 86400) $expiresIn = intdiv($expiresIn, 1000);
        $this->cfg['token'] = json_encode(['t' => $tok, 'exp' => time() + max(60, min(3600, $expiresIn)), 'for' => $this->credentialId()]);
        self::setConfig($this->db, 'token', $this->cfg['token']);
    }

    private function credentialId(): string
    {
        return hash('sha256', $this->cfg['client_id'] . '|' . $this->cfg['api_base'] . '|' . hash('sha256', $this->cfg['refresh_token']));
    }

    /** A bearer token: the cached one while it has a quarter of an hour left, otherwise a refreshed one. */
    public function token(bool $fresh = false): string
    {
        if (!$fresh) {
            $c = json_decode($this->cfg['token'], true);
            if (is_array($c) && ($c['for'] ?? '') === $this->credentialId() && (int)($c['exp'] ?? 0) - self::TOKEN_MARGIN > time() && ($c['t'] ?? '') !== '') return (string)$c['t'];
        }
        if ($this->cfg['refresh_token'] === '' || !self::allowedBase($this->cfg['api_base'])) throw new AdobeSignException('contracts.as_err_signin', 'not signed in');
        $r = $this->http('POST', $this->cfg['api_base'] . '/oauth/v2/refresh', http_build_query(['grant_type' => 'refresh_token',
            'refresh_token' => $this->cfg['refresh_token'], 'client_id' => $this->cfg['client_id'], 'client_secret' => $this->cfg['client_secret']]),
            ['Content-Type: application/x-www-form-urlencoded'], false);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !is_array($j) || empty($j['access_token'])) {
            throw new AdobeSignException($r['status'] === 0 ? 'contracts.as_err_network' : 'contracts.as_err_signin', self::clean((string)($j['error'] ?? $j['code'] ?? $r['status'])), $r['status']);
        }
        if (!empty($j['refresh_token']) && is_string($j['refresh_token'])) {
            self::setConfig($this->db, 'refresh_token', $j['refresh_token']);
            $this->cfg['refresh_token'] = $j['refresh_token'];
        }
        $this->keepToken((string)$j['access_token'], (int)($j['expires_in'] ?? 3600));
        return (string)$j['access_token'];
    }

    /** Sign in with the refresh token and read who we are; stores the outcome. Returns ok, account, error, detail. */
    public function testConnection(): array
    {
        try {
            $this->token(true);
            $r = $this->api('GET', '/users/me');
            if ($r['status'] !== 200 || !is_array($r['json'])) $this->fail($r);
            $email = mb_substr((string)($r['json']['email'] ?? ''), 0, 200);
            self::setConfig($this->db, 'account_email', $email);
            $res = ['ok' => true, 'account' => $email, 'error' => '', 'detail' => ''];
        } catch (AdobeSignException $e) {
            $res = ['ok' => false, 'account' => '', 'error' => $e->getMessage(), 'detail' => $e->detail];
        }
        self::setConfig($this->db, 'checked_at', gmdate('Y-m-d H:i:s'));
        self::setConfig($this->db, 'check_result', (string)json_encode(['ok' => $res['ok'], 'error' => $res['error'], 'detail' => $res['detail']]));
        return $res;
    }

    // ------------------------------------------------------------------ agreements

    /** One call under /api/rest/v6; a 401 is retried once with a fresh token. Returns status, json, body, headers. */
    public function api(string $method, string $path, $body = null, array $query = [], string $accept = 'application/json', array $hdr = []): array
    {
        if (!self::allowedBase($this->cfg['api_base'])) throw new AdobeSignException('contracts.as_err_signin', 'base');
        $url = $this->cfg['api_base'] . '/api/rest/v6' . $path . ($query ? '?' . http_build_query($query) : '');
        if (is_array($body)) {
            $body = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $hdr[] = 'Content-Type: application/json';
        }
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
        $code = is_array($r['json'] ?? null) ? (string)($r['json']['code'] ?? '') : '';
        $key = match (true) {
            $r['status'] === 0 => 'contracts.as_err_network',
            $r['status'] === 429 => 'contracts.as_err_rate',
            $r['status'] === 401 || $r['status'] === 403 => 'contracts.as_err_auth',
            $r['status'] === 404 => 'contracts.as_err_not_found',
            $r['status'] >= 500 => 'contracts.as_err_server',
            default => 'contracts.as_err_request',
        };
        throw new AdobeSignException($key, self::clean($code !== '' ? $code : (string)$r['status']), $r['status']);
    }

    /** Upload the PDF; Acrobat Sign keeps it for seven days. Returns the transient document id. */
    public function upload(string $pdf, string $name): string
    {
        $bd = 'fairtprm' . bin2hex(random_bytes(12));
        $name = (preg_replace('/[^A-Za-z0-9 ._-]+/', ' ', $name) ?: 'Contract') . '.pdf';
        $body = "--$bd\r\nContent-Disposition: form-data; name=\"File-Name\"\r\n\r\n$name\r\n"
              . "--$bd\r\nContent-Disposition: form-data; name=\"Mime-Type\"\r\n\r\napplication/pdf\r\n"
              . "--$bd\r\nContent-Disposition: form-data; name=\"File\"; filename=\"$name\"\r\nContent-Type: application/pdf\r\n\r\n$pdf\r\n--$bd--\r\n";
        $r = $this->api('POST', '/transientDocuments', $body, [], 'application/json', ['Content-Type: multipart/form-data; boundary=' . $bd]);
        $id = is_array($r['json']) ? (string)($r['json']['transientDocumentId'] ?? '') : '';
        if (($r['status'] !== 201 && $r['status'] !== 200) || !self::isToken($id, 8, 1000)) $this->fail($r);
        return $id;
    }

    /** Create and send. Returns the agreement id. The caller stored its own id (externalId) before calling. */
    public function createAgreement(array $body): string
    {
        $r = $this->api('POST', '/agreements', $body);
        $id = is_array($r['json']) ? (string)($r['json']['id'] ?? '') : '';
        if (($r['status'] !== 201 && $r['status'] !== 200) || !self::isId($id)) $this->fail($r);
        return $id;
    }

    /** Put the fields on a draft agreement. All of them in one call: it is this call that sends the agreement out. */
    public function setFields(string $id, array $fields): void
    {
        if (!self::isId($id)) throw new AdobeSignException('contracts.as_err_request', 'id');
        $r = $this->api('PUT', '/agreements/' . rawurlencode($id) . '/formFields', ['fields' => $fields]);
        if (!in_array($r['status'], [200, 201, 204], true)) $this->fail($r);
    }

    /**
     * The agreement created with this external id, if Acrobat Sign has one. Looks through the newest agreements of
     * the signed-in user (a few pages); matches the external id, or the reference written into the agreement name.
     */
    public function findByExternalId(string $externalId, string $nameTag, int $maxPages = 3): ?array
    {
        $q = ['pageSize' => 100];
        for ($i = 0; $i < $maxPages; $i++) {
            $r = $this->api('GET', '/agreements', null, $q);
            if ($r['status'] !== 200) $this->fail($r);
            foreach ((array)($r['json']['userAgreementList'] ?? []) as $a) {
                if (!is_array($a) || !self::isId((string)($a['id'] ?? ''))) continue;
                $ext = is_array($a['externalId'] ?? null) ? (string)($a['externalId']['id'] ?? '') : (string)($a['externalId'] ?? '');
                if ($ext === $externalId || ($nameTag !== '' && str_contains((string)($a['name'] ?? ''), $nameTag))) return $a;
            }
            $next = (string)($r['json']['page']['nextCursor'] ?? '');
            if ($next === '') break;
            $q['cursor'] = $next;
        }
        return null;
    }

    /** Status and details of one agreement. */
    public function agreement(string $id): array
    {
        if (!self::isId($id)) throw new AdobeSignException('contracts.as_err_request', 'id');
        $r = $this->api('GET', '/agreements/' . rawurlencode($id));
        if ($r['status'] !== 200 || !is_array($r['json'])) $this->fail($r);
        return $r['json'];
    }

    /** The participants of an agreement with their status. */
    public function members(string $id): array
    {
        if (!self::isId($id)) throw new AdobeSignException('contracts.as_err_request', 'id');
        $r = $this->api('GET', '/agreements/' . rawurlencode($id) . '/members');
        if ($r['status'] !== 200 || !is_array($r['json'])) $this->fail($r);
        return $r['json'];
    }

    /** The signed PDF with Acrobat Sign's audit report attached. */
    public function combined(string $id): string
    {
        if (!self::isId($id)) throw new AdobeSignException('contracts.as_err_request', 'id');
        $r = $this->api('GET', '/agreements/' . rawurlencode($id) . '/combinedDocument', null, ['attachAuditReport' => 'true'], 'application/pdf');
        if ($r['status'] !== 200 || strncmp($r['body'], '%PDF-', 5) !== 0) $this->fail($r + ['json' => null]);
        return $r['body'];
    }

    /** Cancel an agreement that is still out; the participants are told. */
    public function cancel(string $id, string $reason): void
    {
        if (!self::isId($id)) throw new AdobeSignException('contracts.as_err_request', 'id');
        $r = $this->api('PUT', '/agreements/' . rawurlencode($id) . '/state',
                        ['state' => 'CANCELLED', 'agreementCancellationInfo' => ['comment' => mb_substr($reason, 0, 200), 'notifyOthers' => true]]);
        if ($r['status'] !== 200 && $r['status'] !== 204) $this->fail($r);
    }

    /** Register the listener for the signed-in user's agreements. Returns the webhook id. */
    public function createWebhook(string $url): string
    {
        $r = $this->api('POST', '/webhooks', ['name' => 'FairTPRM CLM', 'scope' => 'USER', 'state' => 'ACTIVE',
            'webhookSubscriptionEvents' => ['AGREEMENT_WORKFLOW_COMPLETED', 'AGREEMENT_ACTION_COMPLETED', 'AGREEMENT_RECALLED', 'AGREEMENT_REJECTED', 'AGREEMENT_EXPIRED'],
            'webhookUrlInfo' => ['url' => $url]]);
        $id = is_array($r['json']) ? (string)($r['json']['id'] ?? '') : '';
        if (($r['status'] !== 201 && $r['status'] !== 200) || !self::isId($id)) $this->fail($r);
        return $id;
    }

    public function deleteWebhook(string $id): void
    {
        if (!self::isId($id)) return;
        $r = $this->api('DELETE', '/webhooks/' . rawurlencode($id));
        if (!in_array($r['status'], [200, 204, 404], true)) $this->fail($r);
    }

    // ------------------------------------------------------------------ transport

    private static function clean(string $v): string
    {
        return preg_replace('/[^A-Za-z0-9_.]/', '', mb_substr($v, 0, 60)) ?: 'error';
    }

    private function http(string $method, string $url, ?string $body, array $headers, bool $auth = true, string $accept = 'application/json'): array
    {
        if (!$this->allowedUrl($url)) throw new AdobeSignException('contracts.as_err_request', 'host');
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

class AdobeSignException extends RuntimeException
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
