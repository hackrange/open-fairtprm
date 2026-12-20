<?php
/**
 * TPRM Main Dashboard - Mission Control
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the main dashboard -- the command center, the cockpit, the place
 * where all the magic happens after you log in. It figures out who you are
 * (admin? procurement? cyber team? just some stakeholder?), then builds a
 * custom dashboard with the modules you're allowed to see. Think of it like
 * a restaurant menu, but instead of appetizers and entrees, you get FAIR
 * analyses, vendor onboarding, and SRS scoring. Bon appetit.
 *
 * The page also pulls in a bunch of stats: SRS scores, cyber todo items,
 * expiring certs, vendors needing reviews, and a partridge in a pear tree.
 * It's basically a one-stop-shop for "things you should probably worry about."
 */

require_once 'includes/init.php';
requireAuth(); // No ticket, no ride

require __DIR__ . '/includes/pages/index/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('index.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
    <!-- style.css removed - causes layout conflicts with custom page styling -->
<?php require __DIR__ . '/includes/pages/index/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/index/view/body.php'; ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        document.querySelectorAll('.snooze-toggle').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var dropdown = btn.nextElementSibling;
                // Close all other open dropdowns first
                document.querySelectorAll('.snooze-dropdown').forEach(function(d) {
                    if (d !== dropdown) d.style.display = 'none';
                });
                dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
            });
        });
        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            document.querySelectorAll('.snooze-dropdown').forEach(function(d) {
                d.style.display = 'none';
            });
        });
    })();
    </script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
