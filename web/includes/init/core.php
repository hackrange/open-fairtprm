<?php
// includes/init.php helpers: Config, escaping, CSV safety, URL and domain checks, languages and t(), redirect and baseUrl.
// Declarations only; required first thing by init.php.

/**
 * Fetches a value from the app_config table, with optional decryption.
 * Caches results in a static variable so repeated calls for the same key
 * don't hammer the database. Falls back to $default if the key doesn't exist.
 *
 * Think of this as the "just give me that setting" function.
 */
function getAppConfig($key, $default = null, bool $_clearCache = false) {
    static $configCache = [];

    if ($_clearCache) {
        $configCache = [];
        return null;
    }

    // Already fetched this key? Return from cache.
    if (isset($configCache[$key])) {
        return $configCache[$key];
    }

    try {
        $db = Database::getInstance();
        $result = $db->fetchOne(
            'SELECT config_value, is_encrypted FROM app_config WHERE config_key = :key',
            [':key' => $key]
        );

        if ($result) {
            $value = $result['config_value'];

            // If it's encrypted, decrypt it before returning
            if ($result['is_encrypted']) {
                $encryption = new Encryption();
                $value = $encryption->decrypt($value);
            }

            $configCache[$key] = $value;
            return $value;
        }

        return $default;
    } catch (Exception $e) {
        error_log('Failed to get config value: ' . $e->getMessage());
        return $default;
    }
}

/**
 * Returns the CSP nonce for the current request.
 * Use in templates: <script nonce="<?php echo cspNonce(); ?>">
 */
function cspNonce() {
    return Security::getInstance()->getNonce();
}

/**
 * Shorthand for htmlspecialchars() with all the right flags.
 * Because typing htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8')
 * every time is a crime against developer productivity.
 * Usage: <?= e($userInput) ?> -- done.
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * SECURITY: neutralize CSV/formula injection for a single CSV cell.
 * Spreadsheet apps (Excel/Sheets/LibreOffice) execute a cell whose value begins
 * with = + - @ (or a leading tab/CR), e.g. =HYPERLINK(...)/=cmd|'/c calc'!A1.
 * Since vendor-supplied fields (names, justifications, domains) end up in CSV
 * exports opened by admins, prefix any such cell with a single quote so it is
 * treated as literal text. Spreadsheets skip leading blanks and control characters
 * before they decide, so the first visible character is the one that is checked; the
 * full-width forms of the four characters count too. The text itself is never changed.
 * Write rows with csvPutRow(), which applies this to every cell.
 */
function csvSafeCell($value) {
    $s = (string)$value;
    if ($s === '') {
        return $s;
    }
    if ($s[0] === "\t" || $s[0] === "\r") {
        return "'" . $s;
    }
    // Skip what a spreadsheet ignores at the start of a cell: ASCII blanks and control characters, the no-break
    // space, the Unicode spaces and zero-width marks (U+2000 to U+200F, U+2028 to U+202F, U+205F to U+2064),
    // the ideographic space and the byte order mark.
    $t = preg_replace('/^(?:[\x00-\x20\x7F]|\xC2[\x80-\xA0]|\xC2\xAD|\xE2\x80[\x80-\x8F\xA8-\xAF]|\xE2\x81[\x9F-\xA4]'
        . '|\xE3\x80\x80|\xEF\xBB\xBF)+/', '', $s);
    if ($t === null) {
        $t = ltrim($s, "\x00..\x20\x7F");
    }
    if ($t === '') {
        return $s;
    }
    if (strpos('=+-@', $t[0]) !== false) {
        return "'" . $s;
    }
    // Full-width = + - @ (U+FF1D, U+FF0B, U+FF0D, U+FF20) are read as their ASCII forms by some spreadsheets.
    if (in_array(substr($t, 0, 3), ["\xEF\xBC\x9D", "\xEF\xBC\x8B", "\xEF\xBC\x8D", "\xEF\xBC\xA0"], true)) {
        return "'" . $s;
    }
    return $s;
}

/**
 * Write one row of a CSV export: every cell goes through csvSafeCell(), and the row is written with no escape
 * character, so a double quote inside a value is always doubled. With the default backslash escape a value
 * holding \" is written with its quote undoubled, which ends the field early in a spreadsheet and lets the rest
 * of the value start new cells. Import templates that hold only fixed sample text may call fputcsv() directly,
 * with the same '' escape argument.
 */
function csvPutRow($handle, array $row) {
    return fputcsv($handle, array_map('csvSafeCell', $row), ',', '"', '');
}

/**
 * SECURITY (SSRF): validate an admin-configured outbound URL (AI / Grip / Zscaler integration endpoints, whose
 * requests carry bearer tokens). Refuses loopback (127.0.0.0/8, ::1), link-local / cloud metadata
 * (169.254.0.0/16, fe80::/10) and unspecified (0.0.0.0/8, ::) hosts in every spelling: IPv4-mapped and other
 * IPv6 forms that carry such an address, and integer / octal / hex host forms. Private LAN ranges are allowed on
 * purpose, since on-prem AI and integration hosts are valid. Empty = allowed (clearing the setting).
 * Returns true if safe to save. The address logic lives in OutboundGuard.
 */
function isConfigUrlHostSafe($url) {
    if (!class_exists('OutboundGuard')) require_once __DIR__ . '/../classes/OutboundGuard.php';
    return OutboundGuard::isConfigUrlSafe((string)$url);
}

/**
 * Normalize a vendor domain entry to a bare host.
 *
 * People paste full URLs ("https://acme.com/", "https://www.acme.com/index.html")
 * when all we want is the domain ("acme.com"). Strip the scheme, anything from
 * the first path/query/fragment separator onward, user:password@ and :port,
 * trim stray dots/whitespace, lowercase, and drop a leading "www.". Other
 * subdomains (portal.acme.com) are kept.
 *
 * It does NOT blank out values that don't look like a domain, so
 * unusual-but-valid hosts survive.
 * Returns the cleaned string ('' stays '').
 */
function normalizeVendorDomain($input) {
    $s = trim((string)$input);
    if ($s === '') return '';
    $s = preg_replace('#^[a-z][a-z0-9+.\-]*://#i', '', $s);  // drop https://, http://, ftp:// ...
    $s = preg_replace('#^//#', '', $s);                      // protocol-relative //host
    $s = preg_replace('#[/?\#\\\\].*$#s', '', $s);           // drop path, query, fragment
    $s = preg_replace('#^[^@]*@#', '', $s);                  // drop user:password@
    $s = preg_replace('#:\d*$#', '', $s);                    // drop :port
    $s = trim($s, ". \t\n\r\0\x0B");
    $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    if (strpos($s, 'www.') === 0) $s = substr($s, 4);       // www.acme.com -> acme.com
    return $s;
}

/**
 * The canonical set of languages the application ships translations for.
 * Maps language code => human-readable label (autonym + English name).
 * English is the hard fallback and is always available; it cannot be disabled.
 * This is the single source of truth -- the admin and profile pickers, the
 * language validators, and t()'s fallback all read from here.
 */
function i18nLanguages() {
    return [
        'en'      => 'English',
        'es'      => 'Español (Spanish)',
        'it'      => 'Italiano (Italian)',
        'uk'      => 'Українська (Ukrainian)',
        'zh-Hans' => '中文 (简体) — Chinese (Simplified)',
        'hi'      => 'हिन्दी (Hindi)',
        'fr'      => 'Français (French)',
        'pt'      => 'Português (Portuguese)',
    ];
}

/**
 * The set of languages an admin has switched on (from app_config.enabled_languages),
 * as a list of codes. English is always forced in, and unknown codes are dropped,
 * so the result is always a non-empty subset of i18nLanguages().
 */
function i18nEnabledLanguages() {
    $known = i18nLanguages();
    $enabled = json_decode((string)getAppConfig('enabled_languages', '["en"]'), true);
    if (!is_array($enabled)) {
        $enabled = ['en'];
    }
    $enabled = array_values(array_filter($enabled, function ($code) use ($known) {
        return isset($known[$code]);
    }));
    if (!in_array('en', $enabled, true)) {
        array_unshift($enabled, 'en');
    }
    return $enabled;
}

/**
 * Resolves the active UI language for this request, exactly once.
 * Order: the signed-in user's preferred_language -> the admin default
 * (app_config.default_language) -> 'en'. The result is always a code we ship a
 * catalog for; anything unknown collapses to 'en'. The DB lookup is wrapped so
 * pre-login pages (no auth) and pre-migration databases (no column) fall back
 * cleanly to the default rather than erroring.
 */
function currentLanguage() {
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }

    $known = i18nLanguages();
    $resolved = getAppConfig('default_language', 'en');

    try {
        $userId = Auth::getInstance()->getUserId();
        if ($userId) {
            $row = Database::getInstance()->fetchOne(
                'SELECT preferred_language FROM users WHERE id = :id',
                [':id' => $userId]
            );
            if ($row && !empty($row['preferred_language'])) {
                $resolved = $row['preferred_language'];
            }
        }
    } catch (Exception $e) {
        // No auth yet, or the column doesn't exist on this DB -- keep the default.
    }

    $lang = isset($known[$resolved]) ? $resolved : 'en';
    return $lang;
}

/**
 * Translation lookup. Returns the RAW (unescaped) string for $key in the active
 * language, falling back to English and finally to the key itself, so a missing
 * translation never blanks the page. Any extra arguments are applied with
 * vsprintf(), matching printf-style placeholders in the catalog value.
 *
 * Output is NOT escaped -- wrap with e() at the call site, matching the
 * codebase convention: <?php echo e(t('nav.dashboard')); ?>
 */
function t($key, ...$args) {
    static $catalogs = [];

    foreach ([currentLanguage(), 'en'] as $candidate) {
        if (!array_key_exists($candidate, $catalogs)) {
            $file = dirname(__DIR__) . '/i18n/' . $candidate . '.php';
            $loaded = is_file($file) ? require $file : [];
            $catalogs[$candidate] = is_array($loaded) ? $loaded : [];
        }
        if (isset($catalogs[$candidate][$key])) {
            return $args ? vsprintf($catalogs[$candidate][$key], $args) : $catalogs[$candidate][$key];
        }
    }

    // Nothing anywhere -- return the key so the gap is visible but harmless.
    return $key;
}

/**
 * Redirect and die. Sets the Location header and exits immediately.
 * No output buffering shenanigans, no "headers already sent" surprises.
 * Just go there. Now.
 */
/**
 * A path on this site ("/page.php?x=1") or the fallback. For a "return" value taken from a request: another host is
 * refused in every spelling a browser follows ("//host", "/\host", a scheme), and so are control characters.
 */
function localPath(string $path, string $fallback = '/'): string {
    if (!preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1f\x7f]*$#', $path)) return $fallback;
    return $path;
}

/**
 * Where redirect() sends the browser: the URL as given when it stays on this site, "/" when it does not.
 * An absolute URL is followed only when it is the configured base URL or below it (the base followed by "/", "?" or
 * "#": a prefix test alone would accept "https://our.host.evil.example"). With no base URL set, none is followed.
 */
function redirectTarget(string $url, string $baseUrl): string {
    if (preg_match('/[\x00-\x1f\x7f\\\\]/', $url)) return '/';
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) || strncmp($url, '//', 2) === 0) {
        $base = rtrim($baseUrl, '/');
        if ($base === '' || strncasecmp($url, $base, strlen($base)) !== 0) return '/';
        $next = substr($url, strlen($base), 1);
        return ($next === '' || $next === '/' || $next === '?' || $next === '#') ? $url : '/';
    }
    return $url;
}

function redirect($url) {
    header('Location: ' . redirectTarget((string)$url, (string)Config::getInstance()->get('app.url', '')));
    exit;
}

/**
 * Whole days from today (the app's time zone) to a date: 0 today, negative when it is past, null without a date.
 * Only the calendar date counts, never the time of day.
 */
function daysUntilDate(?string $date): ?int {
    $day = $date ? DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10)) : false;
    return $day ? (int)(new DateTime('today'))->diff($day)->format('%r%a') : null;
}

/**
 * Builds a full URL from the app's base URL and a relative path.
 * If app.url isn't configured, it auto-detects the protocol and host
 * from the current request. Handles trailing/leading slashes so you
 * don't end up with "http://example.com//page.php" ugliness.
 */
function baseUrl($path = '') {
    // Priority: app_config DB setting > config.php file > auto-detect from request
    static $cachedBaseUrl = null;

    if ($cachedBaseUrl === null) {
        $cachedBaseUrl = '';

        // 1. Check app_config table (admin-configurable)
        try {
            $db = Database::getInstance();
            $row = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'app_url'");
            if ($row && !empty(trim($row['config_value']))) {
                $cachedBaseUrl = rtrim(trim($row['config_value']), '/');
            }
        } catch (Exception $e) {
            // DB not available yet (e.g. during setup)
        }

        // 2. Fall back to config.php
        if (empty($cachedBaseUrl)) {
            $config = Config::getInstance();
            $cachedBaseUrl = rtrim($config->get('app.url', ''), '/');
        }

        // 3. Fall back to auto-detect from current request
        if (empty($cachedBaseUrl)) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $host);
            $cachedBaseUrl = $protocol . '://' . $host;
        }
    }

    return $cachedBaseUrl . '/' . ltrim($path, '/');
}
