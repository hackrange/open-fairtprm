<?php
// Legal contract page: shown instead of a contract the user may not open (restricted, or no CLM role under the
// access policy). Names nothing about the contract. Someone who manages contracts, or an administrator, can take
// exceptional access here. Page scope variables; see legal-contract.php.
http_response_code(403);
$clmXaFlash = $session->get('contracts_flash');
if ($clmXaFlash) $session->set('contracts_flash', null);
$clmXaCan = ContractPolicy::mayBreakGlass($clmCtx);
$isAdmin = !empty($clmCtx['admin']);
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.restricted_title')); ?> - <?php echo e(t('contracts.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/../../partials/legal_page_styles.php'; ?>
<?php require __DIR__ . '/style.php'; ?>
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
            <?php $currentPage = 'legal_contracts'; include __DIR__ . '/../../sidebar_nav.php'; ?>
            <main class="main-content">
                <?php if (ContractService::canView($clmCtx)): ?><a class="clm-back" href="legal-contracts.php">&larr; <?php echo e(t('contracts.back')); ?></a><?php endif; ?>
                <div class="page-header-row" style="margin-top:8px;"><h1 class="page-title"><?php echo e(t('contracts.restricted_title')); ?></h1></div>
                <?php if ($clmXaFlash): ?>
                <div class="clm-banner <?php echo $clmXaFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" role="alert" id="clmFlash"><?php echo e(t((string)$clmXaFlash[1])); ?></div>
                <?php endif; ?>
                <div class="clm-card" id="restrictedNotice" data-contract="<?php echo (int)$clmId; ?>">
                    <p><?php echo e(!empty($clmStub['restricted']) ? t('contracts.restricted_text', (int)$clmId) : t('contracts.norole_text')); ?></p>
                    <?php if ($clmXaCan): ?>
                    <h2><?php echo e(t('contracts.xa_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.xa_help', ContractPolicy::exceptionalHours())); ?></p>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="xaForm" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="access_exceptional">
                        <label for="xa_reason"><?php echo e(t('contracts.xa_reason')); ?></label>
                        <textarea id="xa_reason" name="reason" maxlength="1000" minlength="20" required rows="3" style="width:100%;"></textarea>
                        <div style="margin-top:8px;"><button type="submit" class="clm-btn" id="xaBtn"><?php echo e(t('contracts.xa_btn')); ?></button></div>
                    </form>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    <?php include __DIR__ . '/../../scroll_to_top.php'; ?>
    <?php include __DIR__ . '/../../csp_behaviors.php'; ?>
</body>
</html>
