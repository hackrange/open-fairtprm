<?php
/**
 * One obligation item: what has to be done, until when, the proof, and what this person may do with it.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the named owner or backup (also without any access to the contract), and people who can open the contract.
 * Everything is decided by ContractObligations; for anybody else the item does not exist. POSTs are CSRF-checked.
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
$obCtx = ContractService::ctx();
$obSvc = new ContractObligations($db);
$obId = (int)($_GET['id'] ?? 0);
$obView = $obSvc->view($obCtx, $obId);
if (!$obView) {
    accessDeniedPage(t('contracts.err_not_found'));
}
if (isset($_GET['proof'])) {
    try {
        $f = $obSvc->proofFile($obCtx, $obId, (int)$_GET['proof']);
    } catch (Throwable $e) {
        accessDeniedPage(t('contracts.err_not_found'));
    }
    header('Content-Type: ' . $f['mime']);
    header('Content-Disposition: attachment; filename="' . $f['name'] . '"');
    header('Content-Length: ' . strlen($f['bytes']));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo $f['bytes'];
    exit;
}
require __DIR__ . '/includes/pages/contract-obligation/actions.php';
$csrfToken = $security->generateCSRFToken();
$obFlash = $session->get('ob_flash');
if ($obFlash) $session->set('ob_flash', null);
$isAdmin = $auth->isAdmin();
$obI = $obView['item'];
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.ob_title')); ?></title>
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
            <?php $currentPage = 'my_clm_tasks'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="obPage">
<?php require __DIR__ . '/includes/pages/contract-obligation/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
