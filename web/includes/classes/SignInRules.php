<?php
/**
 * SignInRules: the sign-in limits of Admin > General (session timeout, login attempts, lockout time).
 *
 * The page saves them in app_config; the sign-in code reads auth.* from Config. apply() puts the saved values over
 * the ones from config.php, once per request, before the session starts.
 */
class SignInRules
{
    /** Saved key => [Config key, smallest value, largest value]. The page uses the same limits when it saves. */
    public const RULES = [
        'session_timeout'    => ['auth.session_lifetime', 300, 86400],
        'max_login_attempts' => ['auth.max_login_attempts', 1, 50],
        'lockout_duration'   => ['auth.lockout_duration', 60, 86400],
    ];

    private static bool $applied = false;

    /** A usable number inside the limits, or null when the saved text is not a whole number. */
    public static function clean(string $key, $value): ?int
    {
        $text = trim((string)$value);
        if (!isset(self::RULES[$key]) || !preg_match('/^\d{1,9}$/D', $text)) return null;
        [, $min, $max] = self::RULES[$key];
        return max($min, min($max, (int)$text));
    }

    /** Missing or unreadable values leave the config.php value (and its built-in default) in force. */
    public static function apply(Config $config, Database $db): void
    {
        if (self::$applied) return;
        self::$applied = true;
        try {
            $rows = $db->fetchAll("SELECT config_key, config_value FROM app_config
                                    WHERE config_key IN ('session_timeout', 'max_login_attempts', 'lockout_duration')");
            foreach ($rows as $row) {
                $value = self::clean($row['config_key'], $row['config_value']);
                if ($value !== null) $config->set(self::RULES[$row['config_key']][0], $value);
            }
        } catch (Throwable $e) {
            error_log('Sign-in rules could not be read, config.php applies: ' . $e->getMessage());
        }
    }

    /** The value the page shows: the saved one, or what applies while nothing usable is saved. */
    public static function inForce(string $key, array $saved): int
    {
        $builtIn = ['session_timeout' => 3600, 'max_login_attempts' => 5, 'lockout_duration' => 1800];
        return self::clean($key, $saved[$key] ?? '')
            ?? (int)Config::getInstance()->get(self::RULES[$key][0], $builtIn[$key]);
    }
}
