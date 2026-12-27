<?php
/**
 * Pending Signatures: contracts waiting for the logged-in signing authority, their stored signature, and signing
 * in the app.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: active members of the signing_authorities role while CLM is on (ContractSigningAuthority). Each contract
 * is reached by its signer id, which must be assigned to this user (ContractSignatureService::authoritySigner).
 * POSTs are CSRF-checked and redirect back with a flash message.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$saUid = (int)$user['id'];
$saSvc = new ContractSigningAuthority($db);
if (!$saSvc->isAuthority($saUid)) {
    accessDeniedPage(t('contracts.sa_denied'));
}
$isAdmin = $auth->isAdmin();
$sigSvc = new ContractSignatureService($db);

// Form posts first (they check the token the page was given), then a fresh token for this page.
require __DIR__ . '/includes/pages/signatures-pending/actions.php';
$csrfToken = $security->generateCSRFToken();

$saFlash = $session->get('sa_flash');
if ($saFlash) $session->set('sa_flash', null);
$saPending = $saSvc->pending($saUid);
$saSigned = $saSvc->signed($saUid);
$saSig = $saSvc->signature($saUid);
$saView = null;
$saOpen = (int)($_GET['s'] ?? 0);
if ($saOpen) {
    try {
        $saView = $sigSvc->authorityView($saUid, $saOpen);
    } catch (Throwable $e) {
        $m = $e->getMessage();
        $saFlash = ['err', str_starts_with($m, 'contracts.') || str_starts_with($m, 'contract-sign.') ? $m : 'contracts.err_generic'];
    }
}
$saMe = $db->fetchOne("SELECT totp_enabled, job_title FROM users WHERE id = :u", [':u' => $saUid]) ?: [];
$saTotp = !empty($saMe['totp_enabled']);
$saJobTitle = (string)($saMe['job_title'] ?? '');
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.sa_title')); ?></title>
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
            <?php $currentPage = 'signatures_pending'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="saPage">
                <h1 class="page-title"><?php echo e(t('contracts.sa_title')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.sa_intro')); ?></p>
                <?php $saFlashInCard = $saFlash && $saFlash[0] !== 'ok' && $saView; // shown in the card the page opens at
                if ($saFlash && !$saFlashInCard): ?>
                <div class="clm-banner <?php echo $saFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="saFlash" role="status"><?php echo e(t($saFlash[1])); ?></div>
                <?php endif; ?>
                <?php if ($saView): require __DIR__ . '/includes/pages/signatures-pending/cards/sign.php'; endif; ?>
                <?php require __DIR__ . '/includes/pages/signatures-pending/cards/list.php'; ?>
                <?php require __DIR__ . '/includes/pages/signatures-pending/cards/signed.php'; ?>
                <?php require __DIR__ . '/includes/pages/signatures-pending/cards/my-signature.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <script src="app/js/contract-sign.js"></script>
    <script src="app/js/signatures-pending.js"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
