<?php
// includes/init.php helpers: Themes, admin checks, CSRF, local time, version, impersonation banner and the dark mode filter.
// Declarations only; required first thing by init.php.

/**
 * Loads the user's theme settings with a layered fallback system.
 *
 * Priority order:
 * 1. User-specific theme settings (from the users table)
 * 2. App-wide theme settings (from app_config)
 * 3. Hardcoded defaults (teal header and buttons)
 *
 * Cached in a static variable because theme doesn't change mid-request.
 * Returns an array with logo_url, colors, nav settings, etc.
 */
function getUserTheme() {
    static $theme = null;

    // Already loaded? Ship it.
    if ($theme !== null) {
        return $theme;
    }

    // Layer 1: Hardcoded defaults -- the fallback of last resort
    $theme = [
        'logo_url' => 'app/images/logo-default-418x78.png',
        'footer_logo_url' => 'app/images/logo-inverse-416x78.png',
        'header_color' => '#35a0a3',
        'footer_color' => '#1a365d',
        'button_color' => '#35a0a3',
        'nav_fill_color' => '#e9ecef',
        'nav_font_color' => '#1f1e1e',
        'nav_width' => '220'
    ];

    try {
        $db = Database::getInstance();

        // Layer 2: App-wide theme defaults from app_config
        $appTheme = $db->fetchAll(
            'SELECT config_key, config_value FROM app_config WHERE config_key IN (?, ?, ?, ?, ?, ?, ?, ?)',
            ['logo_url', 'footer_logo_url', 'header_color', 'footer_color', 'button_color', 'nav_fill_color', 'nav_font_color', 'nav_width']
        );

        // Override defaults with anything the admin has set
        foreach ($appTheme as $setting) {
            if (!empty($setting['config_value'])) {
                $theme[$setting['config_key']] = $setting['config_value'];
            }
        }

        // Layer 3: Per-user theme overrides (if they're logged in and have custom settings)
        $auth = Auth::getInstance();
        if ($auth->isAuthenticated()) {
            $user = $auth->getUser();

            // Try to fetch all theme columns, including the newer nav ones
            try {
                $userTheme = $db->fetchOne(
                    'SELECT theme_logo_url, theme_footer_logo_url, theme_header_color, theme_footer_color, theme_button_color, theme_nav_fill_color, theme_nav_font_color, theme_nav_width FROM users WHERE id = :id',
                    [':id' => $user['id']]
                );
            } catch (Exception $e) {
                // If the newer nav columns don't exist yet (schema migration pending),
                // fall back to just the original columns
                $userTheme = $db->fetchOne(
                    'SELECT theme_logo_url, theme_footer_logo_url, theme_header_color, theme_footer_color, theme_button_color FROM users WHERE id = :id',
                    [':id' => $user['id']]
                );
            }

            // User theme overrides app theme, but only if they've actually set values
            if ($userTheme) {
                if (!empty($userTheme['theme_logo_url'])) {
                    $logoScheme = parse_url($userTheme['theme_logo_url'], PHP_URL_SCHEME);
                    $logoValid = ($logoScheme !== null && in_array(strtolower($logoScheme), ['http', 'https'], true))
                              || ($logoScheme === null && preg_match('#[/.]#', $userTheme['theme_logo_url']));
                    if ($logoValid) {
                        $theme['logo_url'] = $userTheme['theme_logo_url'];
                    }
                }
                if (!empty($userTheme['theme_footer_logo_url'])) {
                    $footerLogoScheme = parse_url($userTheme['theme_footer_logo_url'], PHP_URL_SCHEME);
                    $footerLogoValid = ($footerLogoScheme !== null && in_array(strtolower($footerLogoScheme), ['http', 'https'], true))
                                    || ($footerLogoScheme === null && preg_match('#[/.]#', $userTheme['theme_footer_logo_url']));
                    if ($footerLogoValid) {
                        $theme['footer_logo_url'] = $userTheme['theme_footer_logo_url'];
                    }
                }
                // Defense-in-depth: only accept valid hex colors from DB
                $hexColorRx = '/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/';
                if (!empty($userTheme['theme_header_color']) && preg_match($hexColorRx, $userTheme['theme_header_color'])) {
                    $theme['header_color'] = $userTheme['theme_header_color'];
                }
                if (!empty($userTheme['theme_footer_color']) && preg_match($hexColorRx, $userTheme['theme_footer_color'])) {
                    $theme['footer_color'] = $userTheme['theme_footer_color'];
                }
                if (!empty($userTheme['theme_button_color']) && preg_match($hexColorRx, $userTheme['theme_button_color'])) {
                    $theme['button_color'] = $userTheme['theme_button_color'];
                }
                // Nav columns might not exist on older schemas, hence the isset() checks
                if (isset($userTheme['theme_nav_fill_color']) && !empty($userTheme['theme_nav_fill_color']) && preg_match($hexColorRx, $userTheme['theme_nav_fill_color'])) {
                    $theme['nav_fill_color'] = $userTheme['theme_nav_fill_color'];
                }
                if (isset($userTheme['theme_nav_font_color']) && !empty($userTheme['theme_nav_font_color']) && preg_match($hexColorRx, $userTheme['theme_nav_font_color'])) {
                    $theme['nav_font_color'] = $userTheme['theme_nav_font_color'];
                }
                if (isset($userTheme['theme_nav_width']) && !empty($userTheme['theme_nav_width'])) {
                    $theme['nav_width'] = $userTheme['theme_nav_width'];
                }
                $theme['nav_width'] = (is_numeric($theme['nav_width']) && $theme['nav_width'] >= 150 && $theme['nav_width'] <= 400)
                    ? intval($theme['nav_width'])
                    : 220;
            }
        }
    } catch (Exception $e) {
        // Theme loading failure = not the end of the world. Use defaults.
        error_log('Failed to load theme settings: ' . $e->getMessage());
    }

    // Validate all color values to prevent CSS injection when output in <style> blocks.
    // htmlspecialchars (e()) does not protect against injection in CSS context.
    $colorDefaults = [
        'header_color' => '#35a0a3',
        'footer_color' => '#1a365d',
        'button_color' => '#35a0a3',
        'nav_fill_color' => '#e9ecef',
        'nav_font_color' => '#1f1e1e'
    ];
    foreach ($colorDefaults as $key => $default) {
        $theme[$key] = safeColor($theme[$key] ?? '', $default);
    }

    return $theme;
}

/**
 * Checks if the current user is any flavor of admin.
 * Returns true for super admins, legacy admins, or ACL administrator group members.
 * Useful for "show admin-only UI elements" checks without caring about HOW they're an admin.
 */
function isAnyAdmin() {
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) {
        return false;
    }

    $session = Session::getInstance();

    // Super admin? Yes.
    if ($session->get('is_super_admin')) {
        return true;
    }

    // Legacy admin flag? Also yes.
    if ($auth->isAdmin()) {
        return true;
    }

    // ACL group "administrator"? Yep, that counts too.
    $acl = ACL::getInstance();
    return $acl->hasGroup('administrator');
}

/**
 * Validates a CSRF token on API endpoints.
 * Checks for the token in POST data and verifies it against the session.
 * If it fails, returns a JSON error and kills the request immediately.
 * No token, no API call. That's the deal.
 */
function requireCsrfToken($tokenKey = 'csrf_token') {
    $security = Security::getInstance();
    if (!isset($_POST[$tokenKey]) || !$security->validateCSRFToken($_POST[$tokenKey])) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid security token']);
        exit;
    }
}

/**
 * Format a UTC datetime string to the app's configured timezone.
 * Because showing everything in UTC is a great way to confuse literally
 * everyone who doesn't live in Greenwich, England.
 *
 * Falls back to the app_config timezone setting, then America/New_York,
 * because at least that covers most of the East Coast where the compliance
 * folks tend to live.
 */
function formatLocalTime(string $utcDateTime, string $format = 'M j, Y g:i A'): string {
    if (empty($utcDateTime)) {
        return '-';
    }
    // Grab the timezone from app_config, fall back to a sensible default
    static $tz = null;
    if ($tz === null) {
        $tz = getAppConfig('app_timezone') ?: 'America/New_York';
    }
    try {
        $dt = new DateTime($utcDateTime, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone($tz));
        return $dt->format($format);
    } catch (Exception $e) {
        // If the timezone is bogus, just wing it with strtotime
        return date($format, strtotime($utcDateTime));
    }
}

/**
 * Renders the impersonation warning banner at the top of the page.
 * Shows who you're viewing as and who you actually are, with a big
 * orange/amber gradient so it's impossible to forget you're impersonating.
 * Call this right after the <body> tag on authenticated pages.
 * Does nothing if nobody's impersonating anybody.
 */
/**
 * Get the current application version from the VERSION file.
 * Falls back to .git/HEAD for backward compatibility.
 * Returns e.g. "v2.5.3" or "unknown" if unreadable.
 * Result is cached in a static variable so the file is only read once per request.
 */
function getAppVersion() {
    static $version = null;
    if ($version === null) {
        // Primary: read from VERSION file
        $versionFile = APP_ROOT . '/VERSION';
        if (file_exists($versionFile)) {
            $v = trim(@file_get_contents($versionFile));
            if ($v !== '' && $v !== false) {
                $version = $v;
                return $version;
            }
        }
        // Fallback: read from .git/HEAD
        $headFile = APP_ROOT . '/.git/HEAD';
        if (file_exists($headFile)) {
            $head = trim(@file_get_contents($headFile));
            if (strpos($head, 'ref: refs/heads/') === 0) {
                $version = substr($head, strlen('ref: refs/heads/'));
            } else {
                $version = substr($head, 0, 12) . '...';
            }
        } else {
            $version = 'unknown';
        }
    }
    return $version;
}

function renderImpersonationBanner() {
    $auth = Auth::getInstance();
    if (!$auth->isImpersonating()) {
        return;
    }

    $info = $auth->getImpersonationInfo();
    ?>
    <div class="impersonation-banner" style="background: linear-gradient(90deg, #f59e0b, #d97706); color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; font-size: 14px; flex-wrap: wrap; gap: 10px;">
        <div>
            <strong>Impersonation Active:</strong> You are viewing as <strong><?php echo e($info['impersonating_full_name']); ?></strong> (<?php echo e($info['impersonating_username']); ?>)
            <span style="opacity: 0.8; margin-left: 10px;">| Logged in as: <?php echo e($info['original_full_name']); ?></span>
        </div>
        <a href="admin.php?section=users&stop_impersonation=1" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.5); padding: 6px 15px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: 500;">
            Stop Impersonation
        </a>
    </div>
    <?php
}

// ============================================================================
// Dark mode
// ============================================================================

/**
 * The signed-in user's appearance: 'system' (follow the device setting, the
 * default for a user who has not chosen), 'light' or 'dark'. No signed-in
 * user, or a database without the column yet, is 'light'.
 */
function userThemeMode(): string {
    static $mode = null;
    if ($mode !== null) return $mode;
    $mode = 'light';
    // Only with the app's own session already running: pages that start a
    // session of their own (embed links) must not get one started here.
    if (defined('SKIP_SESSION_INIT') || session_status() !== PHP_SESSION_ACTIVE) return $mode;
    try {
        $auth = Auth::getInstance();
        if ($auth->isAuthenticated()) {
            $u = $auth->getUser();
            $row = Database::getInstance()->fetchOne('SELECT theme_mode FROM users WHERE id = :id', [':id' => (int)($u['id'] ?? 0)]);
            $m = (string)($row['theme_mode'] ?? '');
            $mode = in_array($m, ['light', 'dark'], true) ? $m : 'system';
        }
    } catch (Throwable $e) {
        $mode = 'light';
    }
    return $mode;
}

/**
 * Output filter for dark mode pages: marks <html> with data-theme and adds
 * the dark stylesheets (app/css/dark/, generated from the app's own CSS)
 * at the end of <head>, so the page paints dark from the first frame. Only
 * the start of the document up to </head> is held; the rest streams as
 * usual. Anything that is not an HTML page passes through untouched.
 */
function themeModeFilter(string $chunk, int $phase): string {
    static $buf = '', $done = false;
    if ($phase & PHP_OUTPUT_HANDLER_CLEAN) {          // ob_clean(): the page discarded its output
        $buf = '';
        if ($phase & PHP_OUTPUT_HANDLER_FINAL) $done = true;
        return '';
    }
    if ($done) return $chunk;
    $buf .= $chunk;
    foreach (headers_list() as $h) {
        if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
            $done = true; $out = $buf; $buf = ''; return $out;
        }
    }
    $end = stripos($buf, '</head>');
    if ($end === false) {
        // Not a page head (yet): output that never has a head, or that is
        // pushed out with ob_flush() before any <html>, is not held back.
        // A plain flush() does not reach this filter: a page that streams
        // progress output must define('SKIP_THEME_MODE', true) before
        // including init.php.
        if (strlen($buf) > 524288 || ($phase & PHP_OUTPUT_HANDLER_FINAL)
            || (($phase & PHP_OUTPUT_HANDLER_FLUSH) && stripos($buf, '<html') === false)) {
            $done = true; $out = $buf; $buf = ''; return $out;
        }
        return '';
    }
    $done = true;
    $head = substr($buf, 0, $end);
    $rest = substr($buf, $end);
    $buf = '';
    if (!preg_match('/<html\b/i', $head)) return $head . $rest;
    $mode = userThemeMode();
    $head = preg_replace('/<html\b/i', '<html data-theme="dark" data-theme-mode="' . ($mode === 'system' ? 'system' : 'dark') . '"', $head, 1);
    $media = $mode === 'system' ? 'screen and (prefers-color-scheme: dark)' : 'screen';
    $dir = APP_ROOT . '/app/css/dark/';
    $sheets = ['base'];
    if (preg_match_all('#href=["\']app/css/([A-Za-z0-9_-]+)\.css#', $head, $m)) {
        foreach ($m[1] as $s) if ($s !== 'base' && !in_array($s, $sheets, true)) $sheets[] = $s;
    }
    $page = basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''), '.php');
    if (preg_match('/^[A-Za-z0-9_-]+$/', $page)) $sheets[] = 'page-' . $page;
    $add = '<meta name="color-scheme" content="' . ($mode === 'system' ? 'light dark' : 'dark') . '">';
    foreach ($sheets as $s) {
        $f = $dir . $s . '.css';
        if (is_file($f)) $add .= '<link rel="stylesheet" media="' . $media . '" href="app/css/dark/' . $s . '.css?v=' . (int)filemtime($f) . '">';
    }
    $js = APP_ROOT . '/app/js/theme-mode.js';
    if (is_file($js)) $add .= '<script src="app/js/theme-mode.js?v=' . (int)filemtime($js) . '"></script>';
    return $head . $add . $rest;
}
