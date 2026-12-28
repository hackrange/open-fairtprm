<?php
/**
 * Employee NDAs: for the roles HR and Employment Legal.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access comes from EmployeeNdaAccess only: no other role opens this page, administrators included. An administrator sees one
 * form here, to ask for emergency access with a written reason. Rules live in EmployeeNdas and EmployeeNdaTemplates.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$isAdmin = $auth->isAdmin();
if (!EmployeeNdaAccess::enabled()) { http_response_code(404); accessDeniedPage(t('contracts.access_denied')); }
$enActing = $session->get('impersonation_original') !== null;
$enUid = (int)$session->get('user_id');
$enCtx = EmployeeNdaAccess::ctx();
$enMayAsk = !$enCtx && !$enActing && ACL::getInstance()->isAdminAccount($enUid);
if (!$enCtx && !$enMayAsk) accessDeniedPage(t('contracts.access_denied'));
header('Cache-Control: no-store');
$enTpl = new EmployeeNdaTemplates($db);
$enSvc = new EmployeeNdas($db);
$enId = (int)($_GET['id'] ?? 0);

require __DIR__ . '/includes/pages/employee-ndas/actions.php';

$enOne = null;
if ($enCtx && $enId) {
    // Someone else's, one's own and a missing one look the same.
    try { $enOne = $enSvc->look($enCtx, $enId); } catch (Throwable $e) { http_response_code(404); }
}
$enFlash = $session->get('employee_ndas_flash');
if ($enFlash) $session->set('employee_ndas_flash', null);
$csrfToken = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('employee-nda.feature_title')); ?></title>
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
            <?php $currentPage = 'employee_ndas'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="enPage">
<?php if ($enOne) require __DIR__ . '/includes/pages/employee-ndas/one.php'; else require __DIR__ . '/includes/pages/employee-ndas/list.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
