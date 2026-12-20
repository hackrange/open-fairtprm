<?php
require_once __DIR__ . '/HeroService/Api.php';
require_once __DIR__ . '/HeroService/Sync.php';
require_once __DIR__ . '/HeroService/Store.php';

/**
 * HeroService — HERO Security public API client + Shadow SaaS ingest.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Parallel to GripService: talks to the HERO public API
 * (default https://api.herosecurity.ai/stable) and hydrates the
 * shadow_saas_hero_* mirror tables, then projects normalized rows into the
 * shared shadow_saas table so the existing UI renders HERO data with no further
 * wiring. Grip and Hero are MUTUALLY EXCLUSIVE (only one enabled at a time).
 *
 * Auth: OAuth 2.0 client-credentials. POST /v1/auth/token with client_id +
 * client_secret (form-urlencoded) -> Bearer token (~1h), sent as
 * "Authorization: Bearer <token>" on all data endpoints.
 *
 * Endpoints:
 *   GET  /v1/health                       — health (no auth)
 *   POST /v1/auth/token                   — client-credentials token exchange
 *   GET  /v1/vendors                      — list vendors (cursor paginated)
 *   GET  /v1/vendors/{domain}             — one vendor
 *   GET  /v1/vendors/{domain}/users       — users for a vendor (cursor paginated)
 *   GET  /v1/issues                       — list issues (cursor paginated)
 *   GET  /v1/issues/{issue_id}            — one issue
 *
 * Pagination is cursor-based (next_cursor -> cursor), page_size max 250.
 * HERO has no native vendor risk score, so we DERIVE a 1-5 score from the worst
 * open issue per vendor (low=2/medium=3/high=4/critical=5) and STORE it on
 * shadow_saas.risk_score — the same 1-5 scale Grip stores.
 */

class HeroService
{
    use HeroServiceApi,
        HeroServiceSync,
        HeroServiceStore;

    private const DEFAULT_BASE_URL = 'https://api.herosecurity.ai/stable';
    private const PAGE_SIZE = 250;
    private const REQUEST_TIMEOUT = 30;
    private const USERS_TIMEOUT = 15;       // shorter timeout for per-vendor users so a
                                            // slow huge-tenant /users call fails fast and
                                            // is skipped, rather than burning 30s each
    private const MAX_RETRIES = 5;          // 429 backoff attempts per request
    // HERO's limit is ~60 requests / 60s (account-wide, all endpoints), returning
    // Retry-After: 50 on 429. Pace per-vendor calls at ~1.1s (~55/min) to stay
    // under the cap and avoid 429 churn — the quota is the real floor anyway
    // (671 vendors / 60-per-min ≈ 11 min minimum).
    private const THROTTLE_USEC = 1100000;  // 1.1s between per-vendor calls

    // Worst-severity ranking + the 1-5 risk score we STORE (in the DB, not just a
    // UX transform) so Hero matches the same 1-5 scale Grip uses.
    //   low=2, medium=3, high=4, critical=5  (mirrors Grip's 0-100 -> 1-5 buckets)
    private const SEVERITY_RANK  = ['low' => 1, 'medium' => 2, 'high' => 3, 'critical' => 4];
    private const SEVERITY_SCORE = ['low' => 2, 'medium' => 3, 'high' => 4, 'critical' => 5];

    private Database $db;
    private string $baseUrl = '';
    private string $clientId = '';
    private string $clientSecret = '';
    private bool $enabled = false;

    private string $token = '';
    private int $tokenExpiry = 0;

    // Admin-tunable pacing (defaults to the constants; overridable in the GUI).
    private int $usersTimeout = self::USERS_TIMEOUT;  // seconds, per-vendor users call
    private int $throttleUsec = self::THROTTLE_USEC;  // microseconds between vendor calls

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
            ['hero_%']
        );
        foreach ($rows as $row) {
            $val = ($row['is_encrypted'] && !empty($row['config_value']))
                ? $encryption->decrypt($row['config_value'])
                : $row['config_value'];
            switch ($row['config_key']) {
                case 'hero_enabled':       $this->enabled = ($val === '1'); break;
                case 'hero_base_url':      $this->baseUrl = is_string($val) ? trim($val) : ''; break;
                case 'hero_client_id':     $this->clientId = is_string($val) ? trim($val) : ''; break;
                case 'hero_client_secret': $this->clientSecret = is_string($val) ? trim($val) : ''; break;
                case 'hero_users_timeout': // seconds (5–120)
                    $n = (int)$val; if ($n >= 5 && $n <= 120) $this->usersTimeout = $n; break;
                case 'hero_throttle_ms':   // milliseconds between vendor calls (0–10000) -> usec
                    $n = (int)$val; if ($n >= 0 && $n <= 10000) $this->throttleUsec = $n * 1000; break;
            }
        }
        if ($this->baseUrl === '') $this->baseUrl = self::DEFAULT_BASE_URL;
        $this->baseUrl = rtrim($this->baseUrl, '/');
    }

    public function isConfigured(): bool { return $this->clientId !== '' && $this->clientSecret !== '' && $this->baseUrl !== ''; }
    public function isEnabled(): bool { return $this->enabled && $this->isConfigured(); }
    public function getBaseUrl(): string { return $this->baseUrl; }
}
