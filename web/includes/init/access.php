<?php
// includes/init.php helpers: Sign-in and access checks: login URL, require*/has* guards, dashboard modules, impersonation.
// Declarations and the DASHBOARD_MODULE_MAX constant; required first thing by init.php.

/**
 * Resolve the effective unauthenticated-login URL.
 *
 * When auth.force_saml is true AND SAML is actually configured, send the user
 * straight to /saml/login (because /login.php returns 404 in that mode).
 * Otherwise fall back to /login.php as before.
 */
function getEffectiveLoginUrl($returnTo = '') {
    $base = '/login.php';
    try {
        $forceSaml = (bool)Config::getInstance()->get('auth.force_saml', false);
        if ($forceSaml) {
            $saml = new SAMLHandler();
            if ($saml->isEnabled()) {
                $base = '/saml/login';
            }
        }
    } catch (Exception $e) {
        // SAML not available; stay on /login.php
    }
    if (!empty($returnTo) && $returnTo !== '/' && $returnTo !== '/login.php') {
        $base .= '?return_to=' . urlencode($returnTo);
    }
    return $base;
}

/**
 * A link in an email opened from a web mailbox: the browser holds the session cookie back (SameSite=Strict), so someone
 * who is signed in looks signed out. The contract pages our emails link to load once more from our own site, where the
 * cookie comes along. Nothing is read or changed first, and no new session cookie may replace the one the browser has.
 */
function sameSiteReload(): void {
    $page = basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !in_array($page, ['legal-contract.php', 'legal-contracts.php', 'signatures-pending.php'], true)
        || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== 'cross-site' || ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') !== 'navigate'
        || ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'document' || isset($_GET['again']) || headers_sent()) return;
    header_remove('Set-Cookie');
    header('Cache-Control: no-store');
    header('Referrer-Policy: same-origin');
    // Built from the known page name and the query, never from the raw address.
    $to = $page . '?' . http_build_query(['again' => 1] + $_GET);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>...</title><noscript><meta http-equiv="refresh" content="0;url=' . e($to) . '"></noscript></head>'
        . '<body><a id="go" href="' . e($to) . '">' . e(t('chrome.access_denied_back')) . '</a>'
        . '<script nonce="' . cspNonce() . '">location.replace(document.getElementById("go").href + location.hash);</script></body></html>';
    exit;
}

/**
 * Checks if the user is logged in. If not, bounces them to the login page.
 * Call this at the top of any page that requires authentication.
 * Simple, effective, no-nonsense.
 */
function requireAuth() {
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) {
        sameSiteReload();
        // Preserve the original URL so the user lands back here after login
        $returnTo = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . getEffectiveLoginUrl($returnTo));
        exit;
    }
}

/**
 * Stops with a styled 403 page: the message and a way back, instead of a line of bare text.
 * $message is plain text; the page escapes it.
 */
function accessDeniedPage(string $message = '', string $back = 'index.php'): never {
    http_response_code(403);
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    try { $color = safeColor(getUserTheme()['header_color'] ?? '', '#35a0a3'); } catch (Throwable $e) { $color = '#35a0a3'; }
    $message = $message !== '' ? $message : t('chrome.access_denied_text');
    $backText = $back === 'index.php' ? t('chrome.access_denied_home') : t('chrome.access_denied_back');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . e(t('chrome.access_denied_title')) . '</title><link rel="icon" href="app/images/favicon.ico" type="image/x-icon">'
        . '<link rel="stylesheet" href="app/fonts/roboto/roboto.css"><style>'
        . 'body{margin:0;background:#f9fafb;font-family:Roboto,Arial,sans-serif;color:#333}'
        . '.denied{max-width:520px;margin:12vh auto 0;background:#fff;border:1px solid #e5e7eb;border-top:4px solid ' . e($color) . ';border-radius:8px;padding:32px}'
        . '.denied h1{font-size:20px;font-weight:600;margin:0 0 10px}.denied p{font-size:14px;line-height:1.5;color:#666;margin:0 0 22px}'
        . '.denied a{display:inline-block;padding:9px 18px;border-radius:6px;background:' . e($color) . ';color:#fff;text-decoration:none;font-size:14px;margin-right:8px}'
        . '</style></head><body><div class="denied"><h1>' . e(t('chrome.access_denied_title')) . '</h1><p>' . e($message) . '</p>'
        . '<a href="' . e($back) . '">' . e($backText) . '</a></div></body></html>';
    exit;
}

/**
 * Checks if the current user has admin privileges. Dies with 403 if not.
 *
 * Admin access is granted through three paths (because backwards compatibility
 * is a harsh mistress):
 * 1. Super Admin flag (is_super_admin = 1) -- the nuclear option
 * 2. Legacy admin flag (is_admin = 1) -- from the Before Times
 * 3. "Administrator" ACL group membership -- the modern way
 *
 * If none of those are true, you get a nice 403 page and an invitation to
 * reconsider your life choices.
 */
function requireAdmin() {
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) {
        // Redirect to login instead of dying with 403 -- when a session expires
        // mid-use the user should land on the login page, not a dead-end error.
        $returnTo = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . getEffectiveLoginUrl($returnTo));
        exit;
    }

    $session = Session::getInstance();

    // Super admins always pass -- they're the root users of the app
    if ($session->get('is_super_admin')) {
        return;
    }

    // Legacy admin flag -- kept for backward compatibility with older user records
    if ($auth->isAdmin()) {
        return;
    }

    // Modern ACL-based admin check
    $acl = ACL::getInstance();
    if ($acl->hasGroup('administrator')) {
        return;
    }

    // None of the above? Access denied.
    http_response_code(403);
    die('Access denied. Admin privileges required.');
}

/**
 * Requires the user to be in one or more ACL groups. Dies with 403 if they're not.
 * Pass a single group name or an array of group names -- if the user is in ANY
 * of them, they pass. It's an OR check, not an AND.
 */
function requireGroup($groupNames) {
    requireAuth(); // Gotta be logged in first, obviously

    $acl = ACL::getInstance();
    if (!$acl->hasGroup($groupNames)) {
        $groups = is_array($groupNames) ? implode(', ', $groupNames) : $groupNames;
        http_response_code(403);
        die("Access denied. Required group membership: {$groups}");
    }
}

/**
 * Requires the user to have a specific permission code (e.g., 'vendor.create').
 * Dies with 403 if they don't. Used for fine-grained access control beyond
 * just group membership.
 */
function requirePermission($permissionCode) {
    requireAuth();

    $acl = ACL::getInstance();
    if (!$acl->hasPermission($permissionCode)) {
        http_response_code(403);
        die("Access denied. Required permission: {$permissionCode}");
    }
}

/**
 * The strictest gate -- only super admins get through.
 * Use this for things like "delete all users" or "drop database"
 * (kidding about the second one. mostly.)
 */
function requireSuperAdmin() {
    requireAuth();

    $session = Session::getInstance();
    if (!$session->get('is_super_admin')) {
        http_response_code(403);
        die('Access denied. Super admin privileges required.');
    }
}

/**
 * Non-fatal group check -- returns true/false instead of dying.
 * Useful for conditionally showing/hiding UI elements based on
 * group membership. "Show the delete button only if they're an admin."
 */
function hasGroup($groupNames) {
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) {
        return false;
    }

    $acl = ACL::getInstance();
    return $acl->hasGroup($groupNames);
}

/**
 * Non-fatal permission check -- returns true/false.
 * Same idea as hasGroup() but for specific permission codes.
 */
function hasPermission($permissionCode) {
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) {
        return false;
    }

    $acl = ACL::getInstance();
    return $acl->hasPermission($permissionCode);
}

/** May the signed-in user use the FAIR module? The one rule for the menu, the dashboard cards and the pages. */
function canUseFair(): bool
{
    if (!Auth::getInstance()->isAuthenticated()) return false;
    if (Session::getInstance()->get('is_super_admin') || Auth::getInstance()->isAdmin() || hasGroup(['administrator', 'cyber_tprm'])) return true;
    // Legal performs analyses of vendors; an auditor changes nothing, also when in the legal group
    if (hasGroup('legal') && !hasGroup('auditor')) return hasPermission('analysis.create');
    // Auditors and procurement have no FAIR module
    if (hasGroup(['auditor', 'procurement', 'legal'])) return false;
    if (hasGroup('stakeholder') && !hasGroup('cyber_grc')) return false;
    return hasPermission('analysis.create') || hasPermission('analysis.read');
}

/** Sends anyone without the FAIR module to the home page. */
function requireFairAccess(): void
{
    requireAuth();
    if (!canUseFair()) redirect('index.php');
}

/** Loss scenarios: when switched on, for the FAIR users who see every vendor. An auditor is not one of them in any other group. */
function canUseFairScenarios(): bool
{
    if (!canUseFair() || !FairRuns::enabled()) return false;
    if (Session::getInstance()->get('is_super_admin') || Auth::getInstance()->isAdmin() || hasGroup('administrator')) return true;
    return !hasGroup('auditor') && hasGroup(['cyber_tprm', 'legal']);
}

/** Sends anyone without the loss scenarios to the home page. */
function requireFairScenarios(): void
{
    requireAuth();
    if (!canUseFairScenarios()) redirect('index.php');
}

/** Most dashboard modules a user can keep selected (Profile > Dashboard Modules). */
const DASHBOARD_MODULE_MAX = 10;

/**
 * Dashboard module keys the signed-in user may show, in display order. The
 * one definition used by both Profile (the picker) and the dashboard (the
 * cards), so the two cannot drift.
 */
function dashboardAccessibleModules(): array
{
    $auth = Auth::getInstance();
    if (!$auth->isAuthenticated()) return [];
    $isAdmin = Session::getInstance()->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
    $isCyberTPRM = hasGroup('cyber_tprm');
    $isProcurement = hasGroup(['procurement', 'legal']);
    $isAuditor = hasGroup('auditor');
    $isCyberGRC = hasGroup('cyber_grc');
    $isStakeholderOnly = hasGroup('stakeholder') && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor && !$isCyberGRC;
    $isProcurementOnly = $isProcurement && !$isAdmin && !$isCyberTPRM;
    $showFair = canUseFair();
    $showOnboard = hasPermission('onboarding.create') || hasPermission('onboarding.read') || hasPermission('onboarding.read_own') || hasPermission('onboarding.read_assigned') || hasGroup('stakeholder') || $isProcurement;
    $showSRS = ($isCyberTPRM || $isAdmin || $isAuditor) && !$isStakeholderOnly;

    $m = [];
    if ($showFair) $m[] = 'fair_analysis';
    if ($showOnboard) $m[] = 'vendor_onboarding';
    if ($isProcurement || $isAdmin) $m[] = 'contracts';
    if ($showSRS) $m[] = 'srs_scoring';
    if ($isAdmin || $isCyberTPRM || $isProcurement || $isAuditor) $m[] = 'vendor_assessments';
    if ($showOnboard || $isCyberTPRM || $isAdmin || $isAuditor) $m[] = 'annual_reviews';
    if ($showSRS || $isAdmin) $m[] = 'cyber_todo';
    if ($isCyberGRC || $isAdmin || $isAuditor) $m[] = 'grc_compliance';
    if (getAppConfig('grip_enabled', '0') === '1') {
        try {
            require_once dirname(__DIR__) . '/classes/GripService.php';
            if ((new GripService())->postureScopeForCurrentUser() !== false) $m[] = 'posture_management';
        } catch (Throwable $e) {}
    }
    if ($isAdmin) $m[] = 'system_admin';
    return $m;
}

/**
 * The modules the signed-in user's dashboard shows: their saved Profile
 * selection limited to what they may still see, or every accessible module
 * when they never saved one.
 */
function dashboardSelectedModules(): array
{
    $accessible = dashboardAccessibleModules();
    $saved = null;
    try {
        $uid = (int)(Session::getInstance()->get('user_id') ?? 0);
        $row = $uid ? Database::getInstance()->fetchOne('SELECT dashboard_modules FROM users WHERE id = :id', [':id' => $uid]) : null;
        $dec = $row && !empty($row['dashboard_modules']) ? json_decode((string)$row['dashboard_modules'], true) : null;
        if (is_array($dec) && $dec) $saved = array_map('strval', $dec);
    } catch (Throwable $e) {}
    return $saved === null ? $accessible : array_values(array_intersect($accessible, $saved));
}

/**
 * Quick check: are we currently impersonating another user?
 * Returns true if a super admin is "viewing as" someone else.
 */
function isImpersonating() {
    $auth = Auth::getInstance();
    return $auth->isImpersonating();
}

/**
 * Get details about the current impersonation session.
 * Returns who's impersonating whom, or null if nobody's pretending to be anyone.
 */
function getImpersonationInfo() {
    $auth = Auth::getInstance();
    return $auth->getImpersonationInfo();
}
