<?php
/**
 * Registry of the third-party security rating sources SRSService can read a vendor's score from.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One source is active at a time (app_config "srs_rating_provider", UpGuard by default): vendor_srs_scores holds
 * one external rating per vendor, on that source's scale. Switching the source resets the shared scale settings
 * (the upguard_* display name, maximum and grade thresholds) to the new source's defaults; older scores keep the
 * scale they were stored on. Product names are trademarks of their owners; FairTPRM is not associated with them.
 */
class SrsRatingProviders
{
    public const KEY = 'srs_rating_provider';
    public const LICENSES = ['ContinuousAnnual', 'Continuous60day', 'Inventory-only'];

    /**
     * key => label (product name), owner (for the trademark notice), class, site, scale (max, A, B, C, D minimums),
     * fields (name => [type, secret]) saved as "<key>_<name>".
     */
    public static function all(): array
    {
        return [
            'upguard' => ['label' => 'UpGuard', 'owner' => 'UpGuard, Inc.', 'class' => 'UpGuardClient', 'site' => 'https://www.upguard.com',
                          'scale' => [950, 850, 700, 500, 300], 'fields' => []],
            'bitsight' => ['label' => 'Bitsight', 'owner' => 'BitSight Technologies, Inc.', 'class' => 'BitsightClient', 'site' => 'https://www.bitsight.com',
                           'scale' => [900, 800, 740, 640, 500],
                           'fields' => ['api_token' => ['secret', true], 'subscription_type' => ['slug', false]]],
            'securityscorecard' => ['label' => 'SecurityScorecard', 'owner' => 'SecurityScorecard, Inc.', 'class' => 'SecurityScorecardClient',
                                    'site' => 'https://securityscorecard.com', 'scale' => [100, 90, 80, 70, 60],
                                    'fields' => ['api_token' => ['secret', true], 'portfolio_id' => ['slug', false]]],
            'blackkite' => ['label' => 'Black Kite', 'owner' => 'Black Kite, Inc.', 'class' => 'BlackKiteClient', 'site' => 'https://blackkite.com',
                            'scale' => [100, 90, 80, 70, 60],
                            'fields' => ['client_id' => ['slug', false], 'client_secret' => ['secret', true], 'ecosystem_id' => ['int', false],
                                         'license_type' => ['license', false]]],
        ];
    }

    /** The active source's key. Anything unknown, or a missing setting, means UpGuard. */
    public static function active(?Database $db = null): string
    {
        try {
            $r = ($db ?? Database::getInstance())->fetchOne('SELECT config_value FROM app_config WHERE config_key = :k', [':k' => self::KEY]);
            $k = $r ? (string)$r['config_value'] : 'upguard';
            return isset(self::all()[$k]) ? $k : 'upguard';
        } catch (Throwable $e) {
            return 'upguard';
        }
    }

    /** A client for one source. Each exposes isConfigured, getLastError, testConnection and scoreVendor. */
    public static function client(string $key): object
    {
        switch ($key) {
            case 'bitsight':
                require_once __DIR__ . '/BitsightClient.php';
                return new BitsightClient();
            case 'securityscorecard':
                require_once __DIR__ . '/SecurityScorecardClient.php';
                return new SecurityScorecardClient();
            case 'blackkite':
                require_once __DIR__ . '/BlackKiteClient.php';
                return new BlackKiteClient();
        }
        require_once __DIR__ . '/UpGuardClient.php';
        return new UpGuardClient();
    }

    /** One submitted field value, checked for its type. Null means "refuse". */
    public static function clean(string $type, string $value): ?string
    {
        $value = trim($value);
        if ($value === '') return '';
        switch ($type) {
            case 'secret':  return strlen($value) <= 500 && !preg_match('/[\x00-\x1f\x7f\s]/', $value) ? $value : null;
            case 'slug':    return preg_match('/^[A-Za-z0-9_.:-]{1,128}$/', $value) ? $value : null;
            case 'int':     return ctype_digit($value) && strlen($value) <= 9 ? (string)(int)$value : null;
            case 'license': return in_array($value, self::LICENSES, true) ? $value : null;
        }
        return null;
    }

    /** Insert or update one app_config row. */
    public static function put(Database $db, string $key, string $value, bool $encrypted = false): void
    {
        if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :key', [':key' => $key])) {
            $db->update('app_config', ['config_value' => $value, 'is_encrypted' => $encrypted ? 1 : 0], 'config_key = :key', [':key' => $key]);
        } else {
            $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => $encrypted ? 1 : 0]);
        }
    }

    /**
     * Make $key the active source and reset the shared scale settings to its defaults. The current scores came from the
     * source before, on another scale: they are taken off the vendors, which are then due for a score of the new source.
     * The dated history (vendor_srs_scores) keeps them with their source.
     */
    public static function activate(Database $db, string $key): void
    {
        $p = self::all()[$key] ?? null;
        if ($p === null) throw new InvalidArgumentException('Unknown rating source');
        [$max, $a, $b, $c, $d] = $p['scale'];
        if (self::active($db) !== $key) {
            foreach (['vendor_onboarding_requests', 'shadow_saas'] as $t) {
                $db->query("UPDATE {$t} SET current_srs_score = NULL, last_srs_score_at = NULL WHERE current_srs_score IS NOT NULL OR last_srs_score_at IS NOT NULL");
            }
            $db->query('UPDATE vendor_subdomain_scores SET score = NULL, score_grade = NULL WHERE score IS NOT NULL');
        }
        self::put($db, self::KEY, $key);
        foreach (['upguard_display_name' => $p['label'], 'upguard_max_score' => $max, 'upguard_grade_a_min' => $a, 'upguard_grade_b_min' => $b,
                  'upguard_grade_c_min' => $c, 'upguard_grade_d_min' => $d, 'upguard_scoring_method' => 'range', 'upguard_display_mode' => 'raw'] as $k => $v) {
            self::put($db, $k, (string)$v);
        }
    }
}
