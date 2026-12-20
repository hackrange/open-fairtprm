<?php
/**
 * CSF Maturity Score Dashboard - Radar Charts & Maturity Visualization
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Comprehensive visual dashboard for CSF-aligned maturity scoring.
 * Centerpiece radar chart showing all 14 security domain scores, framework
 * compliance bars, gap analysis summary, domain score cards, and maturity target
 * vs actual comparison. Scoring aligned with NIST CSF Implementation Tiers (1-4).
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// ACL
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');
$isContributor = hasGroup('grc_contributors');
if (!$isAdmin && !$isCyberGRC && !$isAuditor && !$isContributor) {
    http_response_code(403);
    die(t('grc-fairscore.access_denied'));
}

$uas = UnifiedAssessmentService::getInstance();

require __DIR__ . '/includes/pages/grc-fairscore/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-fairscore.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <script src="app/js/chart.min.js"></script>
<?php require __DIR__ . '/includes/pages/grc-fairscore/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/grc-fairscore/view/body.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-fairscore/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
