<?php
/**
 * One contract and the library: start it from an approved template, or put an approved clause into its newest version.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: who may add a version to this contract. Anybody else gets the same answer as for a contract that does not
 * exist. Rules live in ContractTemplates and ContractClauses; this page only asks them.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$clmCtx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::canView($clmCtx)) {
    accessDeniedPage(t('contracts.access_denied'));
}
$isAdmin = $clmCtx['admin'];
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = $showSRSModule = ($isCyberTPRM || $isAdmin);

$clId = (int)($_GET['id'] ?? 0);
$clSvc = new ContractService($db);
$clK = $clId > 0 ? $clSvc->get($clId) : null;
if (!$clK || !ContractPolicy::sees($db, $clmCtx, $clK) || ContractPolicy::readOnly($db, $clmCtx, $clK)) {
    http_response_code(404);
    accessDeniedPage(t('contracts.err_not_found'));
}
$clTpl = new ContractTemplates($db, $clSvc);
$clCls = new ContractClauses($db, $clSvc);
$clStart = $clTpl->startable($clmCtx, $clK);
$clTarget = $clStart ? null : $clCls->target($clmCtx, $clK);
$p = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$clGiven = is_array($_POST['field'] ?? null) ? array_filter($_POST['field'], 'is_string') : [];
$clErr = !empty($clmCtx['impersonated']) ? 'contracts.lib_err_impersonated' : ''; $clPreview = null; $clForm = null; $clT = (int)($_GET['template'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$security->validateCSRFToken($p('csrf_token'))) throw new RuntimeException('contracts.err_csrf');
        if ($p('op') === 'preview') {
            $clPreview = $clTpl->fill($clmCtx, $clId, $clT, $clGiven);
        } elseif ($p('op') === 'start' || $p('op') === 'clause') {
            if ($p('op') === 'start') $clTpl->start($clmCtx, $clId, $clT, $clGiven, $p('seen'));
            else $clCls->insert($clmCtx, $clId, (int)$p('version_id'), (int)$p('clause_id'), $p('seen'), $p('after'));
            $session->set('contracts_flash', ['ok', $p('op') === 'start' ? 'contracts.lib_started' : 'contracts.lib_inserted']);
            header('Location: legal-contract.php?id=' . $clId . '#versions');
            exit;
        } else throw new InvalidArgumentException('contracts.err_generic');
    } catch (Throwable $e) {
        $clErr = $e->getMessage();
        if (!preg_match('/^contracts\.(lib_|nda_)?err_[a-z_]+$/', $clErr)) { error_log('contract-library: ' . $clErr); $clErr = 'contracts.err_generic'; }
    }
}
if ($clStart && $clT) {
    try { $clForm = $clTpl->form($clmCtx, $clId, $clT); } catch (Throwable $e) { $clErr = $clErr ?: 'contracts.lib_err_gone'; }
}
$csrfToken = $security->generateCSRFToken();
$clQ = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
$clPage = max(1, (int)($_GET['page'] ?? 1));
$clList = $clForm || (!$clStart && !$clTarget) ? null : ($clStart ? $clTpl : $clCls)->page(true, (string)$clK['contract_type'], $clQ, $clPage);
$clPlaces = $clTarget && $clList && $clList['rows'] ? $clCls->places($clId, (int)$clTarget['id']) : [];
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t($clStart ? 'contracts.lib_start_h' : 'contracts.lib_clause_h')); ?></title>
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
            <?php $currentPage = 'legal_contracts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="clPage">
<?php require __DIR__ . '/includes/pages/contract-library/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
