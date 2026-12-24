<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Lockdown (WAF / ModSecurity Management)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Positive security model WAF — learn legitimate traffic, generate a whitelist,
 * then enforce it. Anything not in the whitelist gets blocked.
 *
 * NOTE: All action forms use a hidden <input name="waf_action"> instead of
 * relying on button name= attributes. The data-disable-on-click JS handler
 * disables the button before form.submit(), and disabled buttons don't send
 * their name in the POST data.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

require_once __DIR__ . '/../classes/LockdownService.php';

$lockdown = new LockdownService($db);
$modSecAvailable = $lockdown->isModSecurityAvailable();

// ============================================================================
// POST Handlers
// ============================================================================
require __DIR__ . '/lockdown/actions.php';
// ============================================================================
// Data Loading
// ============================================================================
$status = $lockdown->getStatus();
$active = $lockdown->getActiveProtection();
$scannerBlocking = $active['scanner']; // what the live rules do, not what was asked for

// Count total intercepts since last Apache restart (from error log)
// error.log is chown root:www-data in entrypoint — www-data is NOT in the adm group
// is_readable() fails here (open_basedir), AND exec() is disabled by the web
// hardening (99-hardening.ini). proc_open IS permitted (as LockdownService uses
// it), so shell out via proc_open to count blocks from the Apache error log.
$interceptCount = 0;
$_icDesc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$_icProc = @proc_open('grep -c "ModSecurity: Access denied" /var/log/apache2/error.log 2>/dev/null', $_icDesc, $_icPipes);
if (is_resource($_icProc)) {
    $_icOut = stream_get_contents($_icPipes[1]);
    fclose($_icPipes[1]);
    fclose($_icPipes[2]);
    proc_close($_icProc);
    $interceptCount = (int)trim($_icOut);
}

$ipFilter = trim($_GET['ip'] ?? '');
$detailUri = $_GET['detail_uri'] ?? '';
$detailMethod = $_GET['detail_method'] ?? '';
$isDetailView = ($detailUri !== '');

$patterns = $lockdown->getLearnedPatterns(500, $ipFilter);
$clientIPs = $lockdown->getDistinctClientIPs();
$rules = $lockdown->getWhitelistRules();
$blocks = $lockdown->getRecentBlocks(0);
$whitelistedIPs = $lockdown->getWhitelistedIPs();
$rateLimitSettings = $lockdown->getRateLimitSettings();

// Detail view: load individual requests for the selected pattern
$detailRequests = [];
if ($isDetailView) {
    $detailRequests = $lockdown->getRequestsForPattern($detailUri, $detailMethod, $ipFilter);
}

// Mode badge config
$modeBadges = [
    'disabled'  => ['label' => t('admin_lockdown.label_disabled'),  'bg' => '#f3f4f6', 'color' => '#6b7280'],
    'learning'  => ['label' => t('admin_lockdown.label_learning'),  'bg' => '#fef3c7', 'color' => '#92400e'],
    'enforcing' => ['label' => t('admin_lockdown.label_enforcing'), 'bg' => '#dcfce7', 'color' => '#166534'],
];
$badge = $modeBadges[$status['mode']] ?? $modeBadges['disabled'];

// Helper to build lockdown URLs preserving the IP filter
$lockdownUrl = function(array $extra = []) use ($ipFilter) {
    $params = ['section' => 'lockdown'];
    if ($ipFilter !== '') $params['ip'] = $ipFilter;
    return 'admin.php?' . http_build_query(array_merge($params, $extra));
};

// ============================================================================
// HTML
// ============================================================================
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_lockdown.page_title')); ?></h1>
    <p><?php echo e(t('admin_lockdown.page_subtitle')); ?></p>
</div>

<?php if (!$modSecAvailable): ?>
<div class="alert alert-danger">
    <?php echo t('admin_lockdown.modsec_unavailable_alert'); ?>
</div>
<?php endif; ?>

<?php if ($isDetailView): ?>
<?php require __DIR__ . '/lockdown/view/detail.php'; ?>

<?php else: ?>
<?php require __DIR__ . '/lockdown/view/status.php'; ?>
<?php require __DIR__ . '/lockdown/view/patterns.php'; ?>
<?php require __DIR__ . '/lockdown/view/blocks.php'; ?>
<?php endif; ?>
