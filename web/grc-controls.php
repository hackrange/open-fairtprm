<?php
/**
 * GRC Unified Compliance Engine - Internal Controls
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Lists internal controls with filters (status, type, framework), supports
 * create/edit with autosave, maps controls to requirements via multi-select,
 * and shows evidence count and framework coverage per control.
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

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die(t('grc-controls.access_denied'));
}

$readOnly = $isAuditor && !$isAdmin && !$isCyberGRC;

$grc = GRCService::getInstance();
$msg = '';
$msgType = '';

require __DIR__ . '/includes/pages/grc-controls/actions.php';
require __DIR__ . '/includes/pages/grc-controls/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-controls.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-controls/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/grc-controls/view/body.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-controls/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
