<?php
/**
 * Admin Panel - The God Mode Console (Now With Less Spaghetti)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Welcome to the admin panel, the place where all the knobs and levers live.
 * This is the configuration hub for the entire app: general settings, FAIR
 * calculation defaults, email/SMTP configuration, SAML SSO, OpenWebUI/AI
 * integration, SRS/UpGuard security ratings, user management, and ACL groups.
 *
 * If the main dashboard is the cockpit, this is the engine room. Only admins
 * get in here, and with great power comes great responsibility. And also the
 * ability to accidentally lock yourself out if you change the auth settings
 * without thinking. Ask me how I know.
 *
 * This file is now a thin router. Each section lives in includes/admin/ and
 * handles its own POST logic and HTML output. We finally did the refactor.
 * You're welcome, future us.
 */

require_once 'includes/init.php';

// Handle stop impersonation BEFORE requireAdmin() check.
// This is important: if an admin is impersonating a non-admin user, they need
// to be able to stop impersonation from this page even though the "current user"
// wouldn't normally have admin access. Without this, you'd be stuck as that user. Awkward.
$auth = Auth::getInstance();
if (isset($_GET['stop_impersonation']) && $auth->isImpersonating()) {
    $auth->stopImpersonation();
    header('Location: admin.php?section=users');
    exit;
}

// Now that impersonation is handled, enforce the admin requirement.
// Exception: cyber_tprm group members can access assessment-templates, field-reference, and workflows sections.
$requestedSection = $_GET['section'] ?? 'general';
if (in_array($requestedSection, ['assessment-templates', 'field-reference', 'workflows'])) {
    requireAuth();
    $authCheck = Auth::getInstance();
    $aclCheck = ACL::getInstance();
    $sessionCheck = Session::getInstance();
    $isTplAdmin = $sessionCheck->get('is_super_admin') || $authCheck->isAdmin() || hasGroup('administrator') || hasGroup('cyber_tprm');
    if (!$isTplAdmin) {
        http_response_code(403);
        die('Access denied.');
    }
} else {
    requireAdmin();
}

// Singleton party -- everyone's invited
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$config = Config::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();

// Figure out which admin section we're looking at.
// Default to 'general' because you gotta start somewhere.
$section = $_GET['section'] ?? 'general';

// Whitelist of valid sections -> file mappings.
// If you're trying to sneak in a ../../../etc/passwd, think again.
// Backward compatibility: redirect old ?section=shodan to merged SRS page
if ($section === 'shodan') {
    $section = 'srs';
    $_GET['srs_tab'] = 'shodan';
}

$sectionFiles = [
    'general'   => 'general.php',
    'features'  => 'features.php',
    'fair'      => 'fair-defaults.php',
    'email'     => 'email.php',
    'saml'      => 'saml.php',
    'ai-integration' => 'api-integration.php',
    'openwebui' => 'api-integration.php',
    'api'       => 'api-integration.php',
    'ai-platform' => 'ai-platform.php',
    'api-management' => 'api-tokens.php',
    'api-tokens' => 'api-tokens.php',
    'srs'       => 'srs.php',
    'shadow-saas' => 'shadow-saas-grip.php',
    'users'     => 'users.php',
    'groups'    => 'groups.php',
    'backup'    => 'backup.php',
    'updates'   => 'updates.php',
    'activity'  => 'activity-log.php',
    'version'   => 'version.php',
    'assessment-templates' => 'assessment-templates.php',
    'field-reference' => 'field-reference.php',
    'workflows' => 'workflows.php',
    'risk-scoring' => 'risk-scoring.php',
    'scheduler' => 'scheduler.php',
    'lockdown'     => 'lockdown.php',
    'embed-tokens' => 'embed-tokens.php',
    'open-ctem'    => 'open-ctem.php',
];

if (!array_key_exists($section, $sectionFiles)) {
    $section = 'general'; // Nice try, hacker
}

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');

// Live Grip sync progress (AJAX/JSON) - polled by the Shadow SaaS "Last Sync"
// card to render the roster-hydration percentage. Must answer BEFORE any layout
// HTML is emitted, so it lives here alongside the other pre-render handlers.
if ($section === 'shadow-saas' && isset($_GET['grip_sync_status'])) {
    header('Content-Type: application/json');
    $out = ['status' => 'none', 'running' => false, 'done' => 0, 'total' => 0, 'percent' => null];
    try {
        $row = $db->fetchOne("SELECT status, started_at, finished_at, roster_done, roster_total
                              FROM shadow_saas_grip_sync_log ORDER BY id DESC LIMIT 1");
        if ($row) {
            $done    = (int)($row['roster_done'] ?? 0);
            $total   = (int)($row['roster_total'] ?? 0);
            $running = ($row['status'] === 'running');
            $out = [
                'status'      => $row['status'],
                'running'     => $running,
                'done'        => $done,
                'total'       => $total,
                'percent'     => $total > 0 ? min(100, (int)floor($done * 100 / $total)) : ($running ? 0 : 100),
                'started_at'  => $row['started_at'],
                'finished_at' => $row['finished_at'],
            ];
        }
    } catch (Throwable $e) {
        $out['error'] = 'unavailable';
    }
    echo json_encode($out);
    exit;
}

// Load BackupService only when we actually need it (backup section).
// No sense dragging in the heavy machinery for every page load.
if ($section === 'backup' || $section === 'version') {
    require_once __DIR__ . '/includes/classes/BackupService.php';
}

// Handle database backup download (must be before any output).
// This streams the file directly, so it needs to happen before we start
// spitting out HTML. Headers and readfile don't mix with half-rendered pages.
if (isset($_GET['download_backup']) && $section === 'backup') {
    $backupDir = __DIR__ . '/db_backup';
    $requestedFile = basename($_GET['download_backup']); // basename prevents directory traversal
    $filePath = $backupDir . '/' . $requestedFile;

    if (preg_match('/^tprm_database_backup_\d{4}-\d{2}-\d{2}_\d{6}\.sql$/', $requestedFile)
        && file_exists($filePath) && is_file($filePath)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $requestedFile . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        readfile($filePath);
        exit;
    } else {
        header('HTTP/1.1 404 Not Found');
        exit('Backup file not found.');
    }
}

// Form submission result tracking -- sections set these as needed
$error = '';
$success = '';

// Defense-in-depth: mark that section files are being loaded via the
// admin dispatcher (each includes/admin/*.php refuses direct web access).
define('ADMIN_DISPATCH', true);

// Resolve the section file path once. Used for both POST handling and rendering.
$sectionPath = __DIR__ . '/includes/admin/' . $sectionFiles[$section];

// Include the section file under output buffering to run POST handlers.
// This sets $error/$success but we throw the HTML away -- forms need $csrfToken
// which doesn't exist until after POST processing. Chicken, meet egg.
$csrfToken = '';  // Placeholder so the first-pass include doesn't choke on undefined var
ob_start();
include $sectionPath;
ob_end_clean();

// POST handlers have run. Now neutralize $_SERVER['REQUEST_METHOD'] so the
// section's POST guards don't fire again on the second include below.
// We save the original method first because the CSRF token logic needs it.
$originalMethod = $_SERVER['REQUEST_METHOD'];
if ($originalMethod === 'POST') {
    $_SERVER['REQUEST_METHOD'] = 'GET'; // Shh, pretend it was a GET all along
}

// Generate CSRF token after POST processing.
// On successful POST we regenerate; otherwise reuse the existing one from session.
// validateCSRFToken() already rotated the session token if validation passed,
// so getCSRFToken() returns the fresh one. Neat, right?
if ($originalMethod !== 'POST' || !empty($success)) {
    $csrfToken = $security->generateCSRFToken();
} else {
    $csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
}

// Now the section file gets included for real inside the HTML layout below.
// POST handlers won't re-fire because we switched REQUEST_METHOD to GET.
// The section just loads its data and renders HTML with $csrfToken available.
?>
<!DOCTYPE html>
<html lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('admin.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/admin/styles.php'; ?>
</head>
<body>
    <div class="page">
        <?php if ($auth->isImpersonating()): ?>
        <?php $impersonationInfo = $auth->getImpersonationInfo(); ?>
        <div class="impersonation-banner" style="background: linear-gradient(90deg, #f59e0b, #d97706); color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center; font-size: 14px;">
            <div>
                <strong><?php echo e(t('admin.impersonation_active')); ?></strong> <?php echo e(t('admin.viewing_as')); ?> <strong><?php echo e($impersonationInfo['impersonating_full_name']); ?></strong> (<?php echo e($impersonationInfo['impersonating_username']); ?>)
                <span style="opacity: 0.8; margin-left: 10px;">| <?php echo e(t('admin.logged_in_as')); ?> <?php echo e($impersonationInfo['original_full_name']); ?></span>
            </div>
            <form method="POST" action="admin.php?section=users" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <button type="submit" name="stop_impersonation" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.5); padding: 6px 15px; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 500;">
                    <?php echo e(t('admin.stop_impersonation')); ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <a href="index.php"><?php echo e(t('admin.dashboard')); ?></a>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <aside class="sidebar">
                <div class="sidebar-brand">
                    <a href="index.php">
                        <img src="<?php echo e($theme['logo_url']); ?>" alt="<?php echo e(t('admin.header_logo_alt')); ?>"/>
                    </a>
                    <div class="brand-title"><?php echo e(t('admin.brand_title')); ?></div>
                </div>

                <div class="sidebar-content">
                    <details class="sidebar-section"<?php echo in_array($section, ['general', 'features', 'fair', 'email', 'risk-scoring']) ? ' open' : ''; ?>>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_configuration')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="?section=general" class="<?php echo $section === 'general' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/settings-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_general')); ?></span></a></li>
                            <li><a href="?section=features" class="<?php echo $section === 'features' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/lightning-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_features')); ?></span></a></li>
                            <li><a href="?section=fair" class="<?php echo $section === 'fair' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/bar-chart-11.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_fair_defaults')); ?></span></a></li>
                            <li><a href="?section=email" class="<?php echo $section === 'email' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/mail-04.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_email_settings')); ?></span></a></li>
                            <li><a href="?section=risk-scoring" class="<?php echo $section === 'risk-scoring' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/bar-chart-11.svg" alt="" width="18" height="18"></span><span>Risk Scoring</span></a></li>
                        </ul>
                    </details>

                    <details class="sidebar-section"<?php echo in_array($section, ['saml', 'openwebui', 'api', 'api-tokens', 'srs', 'shadow-saas', 'embed-tokens', 'open-ctem']) ? ' open' : ''; ?>>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_integrations')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="?section=saml" class="<?php echo $section === 'saml' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/users-01.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_saml_sso')); ?></span></a></li>
                            <li><a href="?section=ai-integration" class="<?php echo in_array($section, ['ai-integration', 'api', 'openwebui']) ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/message-text-square-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_ai_integration')); ?></span></a></li>
                            <li><a href="?section=api-management" class="<?php echo in_array($section, ['api-management', 'api-tokens']) ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/key-01.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_restful_api')); ?></span></a></li>
                            <li><a href="?section=srs" class="<?php echo $section === 'srs' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/cube-outline.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_srs')); ?></span></a></li>
                            <li><a href="?section=shadow-saas" class="<?php echo $section === 'shadow-saas' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/cube-outline.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_shadow_saas')); ?></span></a></li>
                            <li><a href="?section=embed-tokens" class="<?php echo $section === 'embed-tokens' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/globe-01.svg" alt="" width="18" height="18"></span><span>Embed Tokens</span></a></li>
                            <li><a href="?section=open-ctem" class="<?php echo $section === 'open-ctem' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/dataflow-02.svg" alt="" width="18" height="18"></span><span>open-ctem</span></a></li>
                        </ul>
                    </details>

                    <details class="sidebar-section"<?php echo in_array($section, ['users', 'groups']) ? ' open' : ''; ?>>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_access_control')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="?section=users" class="<?php echo $section === 'users' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/user-03.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_users')); ?></span></a></li>
                            <li><a href="?section=groups" class="<?php echo $section === 'groups' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/users-01.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_acl_groups')); ?></span></a></li>
                        </ul>
                    </details>

                    <details class="sidebar-section"<?php echo in_array($section, ['assessment-templates', 'field-reference', 'workflows']) ? ' open' : ''; ?>>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_assessments')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="?section=assessment-templates" class="<?php echo $section === 'assessment-templates' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/layout-alt-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_template_builder')); ?></span></a></li>
                            <li><a href="?section=field-reference" class="<?php echo $section === 'field-reference' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/file-03.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_field_reference')); ?></span></a></li>
                            <li><a href="?section=workflows" class="<?php echo $section === 'workflows' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/dataflow-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_workflow_rules')); ?></span></a></li>
                        </ul>
                    </details>

                    <details class="sidebar-section"<?php echo in_array($section, ['scheduler', 'lockdown', 'backup', 'updates', 'activity', 'version']) ? ' open' : ''; ?>>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_maintenance')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="?section=scheduler" class="<?php echo $section === 'scheduler' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/clock.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_scheduler')); ?></span></a></li>
                            <li><a href="?section=lockdown" class="<?php echo $section === 'lockdown' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_lockdown')); ?></span></a></li>
                            <li><a href="?section=backup" class="<?php echo $section === 'backup' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/database-01.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_database_backup')); ?></span></a></li>
                            <li><a href="?section=updates" class="<?php echo $section === 'updates' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/lightning-02.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_sql_updates')); ?></span></a></li>
                            <li><a href="?section=activity" class="<?php echo $section === 'activity' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/file-03.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_activity_log')); ?></span></a></li>
                            <li><a href="?section=version" class="<?php echo $section === 'version' ? 'active' : ''; ?>"><span class="icon"><img src="app/icons/git-branch-01.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_version')); ?></span></a></li>
                        </ul>
                    </details>

                    <details class="sidebar-section" open>
                        <summary class="sidebar-section-title"><?php echo e(t('admin.section_navigation')); ?></summary>
                        <ul class="sidebar-nav">
                            <li><a href="index.php"><span class="icon"><img src="app/icons/home-03.svg" alt="" width="18" height="18"></span><span><?php echo e(t('admin.nav_home')); ?></span></a></li>
                        </ul>
                    </details>
                </div>
            </aside>
            <script nonce="<?php echo cspNonce(); ?>">
            // Inline sidebar SVG icons so stroke="currentColor" inherits --nav-font-color
            document.querySelectorAll('.sidebar .icon img').forEach(function(img) {
                fetch(img.getAttribute('src')).then(function(r){return r.text()}).then(function(svg) {
                    var span = document.createElement('span');
                    span.innerHTML = svg.trim();
                    var el = span.querySelector('svg');
                    if (el) {
                        el.setAttribute('width', img.getAttribute('width') || '18');
                        el.setAttribute('height', img.getAttribute('height') || '18');
                        el.removeAttribute('class');
                        img.parentNode.replaceChild(el, img);
                    }
                });
            });
            </script>

            <main class="main-content">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <?php
                // Here's the magic -- include the section file which outputs its
                // HTML content. Each section is self-contained with its own page
                // header, cards, forms, modals, and scripts.
                //
                // POST handlers already ran during the ob_start() include above,
                // and we flipped REQUEST_METHOD to GET so they won't fire again.
                // The section loads fresh data and renders HTML with $csrfToken.
                include $sectionPath;
                ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('admin.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('admin.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/mobile-nav.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
<?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
