<?php
/**
 * Documentation Portal - Open TPRM & GRC Platform
 *
 * Comprehensive user documentation for TPRM, GRC, and Admin modules.
 * Uses the same sidebar navigation and layout as all other pages.
 * Only accessible to users in the administrator group.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
if (!$isAdmin) {
    header('Location: index.php');
    exit;
}

$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor = hasGroup('auditor');
$isCyberGRC = hasGroup('cyber_grc');

$nonce = cspNonce();
$currentPage = 'documentation';
$logoUrl = $theme['logo_url'] ?? 'app/template/site/images/logo-default-418x78.png';
$csrfToken = $security->getCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title>Documentation - Fair TPRM &amp; GRC</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/documentation/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/includes/sidebar_nav.php'; ?>

        <main class="main-content">
            <div class="doc-wrapper">
                <div class="doc-search-wrap">
                    <div class="doc-search-inner">
                        <span class="doc-search-icon">&#128269;</span>
                        <input type="search" class="doc-search-input" id="docSearch"
                               placeholder="Search documentation..."
                               autocomplete="off" spellcheck="false">
                        <button class="doc-search-clear" id="docSearchClear" type="button" aria-label="Clear search">&times;</button>
                    </div>
                </div>
                <div class="doc-search-status" id="docSearchStatus"></div>
                <div class="doc-no-results" id="docNoResults">No sections match your search. Try different keywords.</div>
<?php
// Documentation body is factored per-language under lang/<code>/documentation.php
// so it can be pre-translated ONCE (offline) and served statically — no runtime
// AI. currentLanguage() comes from the user's preferred_language / default_language.
// Any language without a translated file falls back to the English body.
$docLang = currentLanguage();
$docBody = __DIR__ . '/lang/' . $docLang . '/documentation.php';
if (!is_file($docBody)) { $docBody = __DIR__ . '/lang/en/documentation.php'; }
include $docBody;
?>
            </div><!-- /.doc-wrapper -->
        </main>
    </div>
</div>

<?php require __DIR__ . '/includes/pages/documentation/view/script.php'; ?>
</body>
</html>
