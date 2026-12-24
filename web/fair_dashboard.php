<?php
/**
 * FAIR Module Dashboard
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The landing page of the FAIR module: what the user's vendors could cost in a year, how their risk levels are
 * spread, and the latest analysis of each vendor. The CSV export holds every field of every analysis, decrypted.
 */

require_once 'includes/init.php';
requireFairAccess();

// The usual lineup of singletons
$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();

require __DIR__ . '/includes/pages/fair_dashboard/actions.php';

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');

require __DIR__ . '/includes/pages/fair_dashboard/export.php';
require __DIR__ . '/includes/pages/fair_dashboard/data.php';

$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('fair_dashboard.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/partials/fair-page-styles.php'; ?>
<?php require __DIR__ . '/includes/pages/fair_dashboard/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar with User Menu -->
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'fair'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <!-- Main Content Area -->
            <main class="main-content">
<?php require __DIR__ . '/includes/pages/fair_dashboard/view/body.php'; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span>All Rights Reserved</span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var input = document.getElementById('recentAnalysesSearch'), tabs = document.getElementById('fdTabs');
        if (!input || !tabs) return;
        var rows = [].slice.call(document.querySelectorAll('#fdTable tbody tr')), status = '';
        function show() {
            var text = input.value.trim().toLowerCase(), any = false;
            rows.forEach(function(row) {
                var hit = (!status || row.dataset.status === status) && row.cells[0].textContent.toLowerCase().indexOf(text) !== -1;
                row.hidden = !hit;
                any = any || hit;
            });
            document.getElementById('fdNoMatch').hidden = any;
        }
        input.addEventListener('input', show);
        tabs.addEventListener('click', function(e) {
            var tab = e.target.closest('button');
            if (!tab) return;
            status = tab.dataset.status;
            tabs.querySelectorAll('button').forEach(function(b) { b.setAttribute('aria-pressed', String(b === tab)); });
            show();
        });
    })();
    </script>
    <script src="app/js/vendor-search.js?v=3.1.0"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
