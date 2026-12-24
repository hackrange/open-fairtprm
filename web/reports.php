<?php
/**
 * Reports List - The Trophy Case
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This page shows all your saved FAIR analyses in a sortable, filterable,
 * paginated table. Admins can see everything (because they're nosy like that),
 * while regular users only see their own analyses. Features include:
 *
 * - Search by vendor name, status, risk level, or stakeholder
 * - Filter by status (completed/draft) and risk level (clickable bar chart!)
 * - Sort by pretty much any column including encrypted fields (decrypted first, obviously)
 * - Pagination with configurable page sizes (25/50/100/500)
 * - CSV export for when you need to paste stuff into Excel like a civilized person
 * - Risk distribution bar chart that doubles as a filter (fancy, right?)
 * - Delete analyses (with permission checks, we're not barbarians)
 *
 * The encrypted field handling is worth noting: FAIR output values (ALE, LEF, etc.)
 * are stored encrypted in the database. We decrypt them all first, then do sorting
 * and filtering in PHP. Not the most performant approach, but security > speed here.
 */

require_once 'includes/init.php';
requireFairAccess();

require __DIR__ . '/includes/pages/reports/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('reports.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <!-- style.css removed - causes layout conflicts with custom page styling -->
<?php require __DIR__ . '/includes/pages/reports/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/reports/view/body.php'; ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Filter by status
        function filterByStatus(status) {
            const params = new URLSearchParams(window.location.search);
            if (status) {
                params.set('status', status);
            } else {
                params.delete('status');
            }
            params.delete('page'); // Reset to first page
            window.location.href = '?' + params.toString();
        }

        // Change per page
        function changePerPage(perPage) {
            const params = new URLSearchParams(window.location.search);
            params.set('per_page', perPage);
            params.delete('page'); // Reset to first page
            window.location.href = '?' + params.toString();
        }

    </script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
