<?php
/**
 * Base for the third-party security rating clients (Bitsight, SecurityScorecard, Black Kite).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Each client reads one company's rating from the customer's own account at that vendor and returns the same
 * array UpGuardClient::scoreVendor() returns, so SRSService can store it without knowing the source.
 *
 * Monitoring rules, the same for every client:
 *   - A company the account already monitors is read and never removed.
 *   - A company the account does not monitor is only added when the admin turned on "<prefix>_auto_monitor"
 *     (adding can consume a license). Otherwise scoring stops with a message.
 *   - A company this integration added stays monitored unless the admin turned on "<prefix>_allow_unmonitor".
 * FairTPRM is not associated with any of these vendors; the product names belong to their owners.
 */
abstract class SrsRatingClient
{
    protected const TIMEOUT = 30;
    protected const USER_AGENT = 'FairTPRM-Integration/3.0';

    protected bool $enabled = false;
    protected bool $autoMonitor = false;
    protected bool $allowUnmonitor = false;
    protected ?string $lastError = null;
    /** @var array<string,string> settings without the prefix, secrets decrypted */
    protected array $cfg = [];

    /** The app_config key prefix, without the trailing underscore. */
    abstract protected function prefix(): string;

    /** The product name used in messages. */
    abstract protected function product(): string;

    /** True when the credentials this client needs are all present. */
    abstract protected function hasCredentials(): bool;

    abstract public function testConnection(): array;

    abstract public function scoreVendor(string $hostname, ?string $vendorName = null, bool $fetchDomains = false): ?array;

    public function __construct()
    {
        try {
            $db = Database::getInstance();
            $enc = null;
            $rows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', [$this->prefix() . '\_%']);
            foreach ($rows as $r) {
                $v = (string)$r['config_value'];
                if ($r['is_encrypted'] && $v !== '') {
                    $enc ??= new Encryption();
                    $v = (string)$enc->decrypt($v);
                }
                $this->cfg[substr($r['config_key'], strlen($this->prefix()) + 1)] = $v;
            }
            $this->enabled = ($this->cfg['enabled'] ?? '0') === '1';
            $this->autoMonitor = ($this->cfg['auto_monitor'] ?? '0') === '1';
            $this->allowUnmonitor = ($this->cfg['allow_unmonitor'] ?? '0') === '1';
        } catch (Throwable $e) {
            error_log($this->product() . ': failed to load config: ' . $e->getMessage());
        }
    }

    public function isConfigured(): bool
    {
        return $this->enabled && $this->hasCredentials();
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /** Null and a stored message; lets callers write "return $this->fail(...)". */
    protected function fail(string $message): ?array
    {
        $this->lastError = $message;
        return null;
    }

    /** A lowercase host name, or '' when the input is not one. Keeps user data out of request paths. */
    protected static function host(string $hostname): string
    {
        $h = strtolower(trim($hostname));
        return preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $h) ? $h : '';
    }

    /** Message shown when a company is not monitored and the admin has not allowed adding it. */
    protected function notMonitored(string $host): string
    {
        return $host . ' is not monitored in your ' . $this->product() . ' account. Add it there, or turn on the setting that lets this '
             . 'integration add companies.';
    }

    /**
     * One HTTPS request to the vendor. Returns [status, decoded JSON or null, raw body]. Status 0 means the request
     * did not complete. The URL always starts with a constant of the client, never with user input.
     */
    protected function http(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => static::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => static::USER_AGENT,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers),
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            $this->lastError = $this->product() . ' request failed: ' . $err;
            return [0, null, ''];
        }
        $json = json_decode((string)$raw, true);
        return [$status, is_array($json) ? $json : null, (string)$raw];
    }

    /** A short reason for a failed call, without echoing the vendor's whole response. */
    protected function reason(int $status, ?array $json): string
    {
        $detail = '';
        foreach (['detail', 'Message', 'message', 'error'] as $k) {
            if (is_array($json) && isset($json[$k]) && is_string($json[$k])) { $detail = ': ' . mb_substr($json[$k], 0, 200); break; }
        }
        if ($status === 0) return $this->lastError ?? ($this->product() . ' request failed');
        if ($status === 401) return $this->product() . ' rejected the credentials (401)' . $detail;
        if ($status === 403) return $this->product() . ' denied access (403). Your license or API role may not include this' . $detail;
        if ($status === 429) return $this->product() . ' rate limit reached (429). Try again later';
        return $this->product() . ' answered ' . $status . $detail;
    }

    /** A vendor timestamp as a MySQL DATETIME, or null. */
    protected static function when($value): ?string
    {
        if (!is_string($value) || $value === '') return null;
        try {
            return (new DateTime($value))->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }

    /** The array every client returns from scoreVendor(). */
    protected function result(int $score, string $grade, bool $wasMonitored, array $counts, array $risks, array $categories, string $name): array
    {
        return ['score' => $score, 'grade' => $grade, 'was_already_monitored' => $wasMonitored,
                'critical_risks' => (int)($counts['critical'] ?? 0), 'high_risks' => (int)($counts['high'] ?? 0),
                'medium_risks' => (int)($counts['medium'] ?? 0), 'low_risks' => (int)($counts['low'] ?? 0),
                'info_risks' => (int)($counts['info'] ?? 0), 'risk_details' => $risks, 'category_scores' => $categories,
                'vendor_name' => $name, 'vendor_domains' => []];
    }

    /** One row for vendor_srs_risks, cut to the column sizes. */
    protected static function risk(string $id, string $name, string $category, string $severity, string $host, string $text, ?string $firstSeen): array
    {
        return ['risk_id' => mb_substr($id, 0, 100), 'risk_name' => mb_substr($name, 0, 255), 'risk_category' => mb_substr($category, 0, 100),
                'severity' => $severity, 'risk_host' => mb_substr($host, 0, 255), 'description' => mb_substr($text, 0, 2000), 'first_seen' => $firstSeen];
    }
}
