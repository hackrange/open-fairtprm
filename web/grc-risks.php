<?php
/**
 * GRC Unified Compliance Engine - Risk Register
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Risk register with heatmap visualization, create/edit risks with
 * likelihood/impact assessment, link risks to controls, treatment plans,
 * and risk scoring (inherent vs residual).
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

// A GRC contributor may read the risks they own, nothing else
$ownOnly = !$isAdmin && !$isCyberGRC && !$isAuditor && hasGroup('grc_contributors');

if (!$isAdmin && !$isCyberGRC && !$isAuditor && !$ownOnly) {
    http_response_code(403);
    die(e(t('grc-risks.access_denied')));
}

$readOnly = ($isAuditor || $ownOnly) && !$isAdmin && !$isCyberGRC;

$grc = GRCService::getInstance();
$msg = '';
$msgType = '';

// Risk scoring config (thresholds, labels, colors, axis display names)
$rc = getRiskConfig();

// Enum mappings — display labels from config, internal keys unchanged
$likelihoodOptions = $rc['likelihood_labels'];
$impactOptions     = $rc['impact_labels'];
$likelihoodNumeric = ['rare' => 1, 'unlikely' => 2, 'possible' => 3, 'likely' => 4, 'almost_certain' => 5];
$impactNumeric = ['insignificant' => 1, 'minor' => 2, 'moderate' => 3, 'major' => 4, 'catastrophic' => 5];

$categoryOptions = array_keys($rc['category_labels']);
$statusOptions = ['identified', 'assessing', 'treating', 'monitoring', 'closed'];
$treatmentOptions = ['accept', 'mitigate', 'transfer', 'avoid'];

require __DIR__ . '/includes/pages/grc-risks/actions.php';
require __DIR__ . '/includes/pages/grc-risks/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-risks.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-risks/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/grc-risks/view/body.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-risks/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
