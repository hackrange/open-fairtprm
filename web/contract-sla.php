<?php
/**
 * One service with a promised uptime: recorded downtime, the months, and the credits for a miss.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the named owner or backup (also without any access to the contract, then without amounts), and people who can
 * open the contract. Everything is decided by ContractSla; for anybody else the service does not exist. POSTs are
 * CSRF-checked.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
if (!ContractService::enabled()) {
    accessDeniedPage(t('contracts.access_denied'));
}
$slCtx = ContractService::ctx();
$slSvc = new ContractSla($db);
$slId = (int)($_GET['id'] ?? 0);
$slTimes = max(1, min(100000, (int)($_GET['times'] ?? 1)));
$slV = $slSvc->view($slCtx, $slId, $slTimes);
if (!$slV) {
    accessDeniedPage(t('contracts.err_not_found'));
}
require __DIR__ . '/includes/pages/contract-sla/actions.php';
$csrfToken = $security->generateCSRFToken();
$slFlash = $session->get('sl_flash');
if ($slFlash) $session->set('sl_flash', null);
$isAdmin = $auth->isAdmin();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.sl_heading')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
<?php require __DIR__ . '/includes/pages/signatures-pending/style.php'; ?>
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
            <?php $currentPage = $slV['opens'] ? 'legal_service_credits' : 'my_clm_tasks'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="slPage" data-as="<?php echo e($slV['as']); ?>">
<?php require __DIR__ . '/includes/pages/contract-sla/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
