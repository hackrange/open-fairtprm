<?php
/**
 * FAIR loss scenarios: how often something happens at a vendor and what it costs, simulated many times over.
 *
 * Off until an administrator switches it on under Admin > FAIR Defaults. For administrators, Cyber TPRM and Legal, who see
 * every vendor; administrators and Cyber TPRM approve. Views: the list, ?edit, ?id (one version), ?run, ?evidence, ?contracts.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once 'includes/init.php';
require_once 'includes/FairCalculator.php';
requireFairScenarios();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$mayApprove = $isAdmin || hasGroup('cyber_tprm');

require __DIR__ . '/includes/pages/fair-scenarios/data.php';
require __DIR__ . '/includes/pages/fair-scenarios/export.php';
require __DIR__ . '/includes/pages/fair-scenarios/actions.php';
$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo $T('title'); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/partials/fair-page-styles.php'; ?>
<?php require __DIR__ . '/includes/pages/fair_dashboard/view/styles.php'; ?>
<?php require __DIR__ . '/includes/pages/fair-scenarios/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>
        <div class="main-layout">
            <?php $currentPage = 'fair_scenarios'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content">
                <?php foreach (['success' => 'success_message', 'error' => 'error_message'] as $fsKind => $fsKey): if (!isset($_SESSION[$fsKey])) continue; ?>
                <div class="alert alert-<?php echo $fsKind; ?>" role="status"><?php echo nl2br(e($_SESSION[$fsKey])); unset($_SESSION[$fsKey]); ?></div>
                <?php endforeach; ?>
                <?php if ($fsErrors): ?>
                <div class="alert alert-error" role="alert" id="fsErrors"><strong><?php echo $T('not_saved'); ?></strong><ul><?php foreach ($fsErrors as $err) echo '<li>' . e($why($err)) . '</li>'; ?></ul></div>
                <?php endif; ?>
<?php
switch ($fsView) {
    case 'form': require __DIR__ . '/includes/pages/fair-scenarios/view/form.php'; break;
    case 'run': require __DIR__ . '/includes/pages/fair-scenarios/view/run.php'; break;
    case 'scenario': require __DIR__ . '/includes/pages/fair-scenarios/view/scenario.php'; break;
    case 'evidence': require __DIR__ . '/includes/pages/fair-scenarios/view/evidence.php'; break;
    case 'contracts': require __DIR__ . '/includes/pages/fair-scenarios/view/contracts.php'; break;
    default: require __DIR__ . '/includes/pages/fair-scenarios/view/list.php';
}
?>
            </main>
        </div>
        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                <p class="rights" style="margin: 0;"><?php echo e(getAppConfig('company_name', '')); ?> &copy;&nbsp;<?php echo date('Y'); ?></p>
            </div>
        </footer>
    </div>
<?php if ($fsView === 'form') require __DIR__ . '/includes/pages/fair-scenarios/view/script.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
