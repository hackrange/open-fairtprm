<?php
/**
 * Legal > Contracts > Templates: the library of approved texts, templates of whole contracts and single clauses.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the people who see Legal > Contracts read what is published. The legal side writes, and a second person of
 * the legal side publishes. Rules live in ContractTemplates and ContractClauses; this page only asks them.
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
if (!ContractService::enabled() || !ContractPolicy::roleCan($clmCtx, 'view')) {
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

$ltClauses = ($_GET['what'] ?? '') === 'clauses';
$ltSvc = $ltClauses ? new ContractClauses($db) : new ContractTemplates($db);
$ltMay = $ltSvc::manages($clmCtx);
$ltType = is_string($_GET['type'] ?? null) && in_array($_GET['type'], ContractService::TYPES, true) ? $_GET['type'] : '';
$ltQ = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
$ltUrl = fn(array $x = []): string => 'legal-templates.php?' . http_build_query(array_filter($x + ['what' => $ltClauses ? 'clauses' : '', 'type' => $ltType, 'q' => $ltQ], fn($v) => $v !== '' && $v !== null));

if (isset($_GET['file']) && !$ltClauses) {
    $ltT = $ltSvc->get((int)$_GET['file']);
    if (!$ltT || (!$ltMay && $ltT['status'] !== 'published')) { http_response_code(404); exit; }
    $ltBytes = $ltSvc->document((int)$ltT['id']);
    header('Content-Type: ' . ContractDocx::MIME);
    header('Content-Disposition: attachment; filename="template-' . (int)$ltT['id'] . '-r' . (int)$ltT['revision'] . '.docx"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo $ltBytes;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $list = fn(string $k): array => is_array($_POST[$k] ?? null) ? $_POST[$k] : [];
    $flash = ['ok', 'contracts.lib_saved'];
    try {
        if (!$security->validateCSRFToken($p('csrf_token'))) throw new RuntimeException('contracts.err_csrf');
        switch ($p('op')) {
            case 'add':
                if ($ltClauses) {
                    $ltSvc->create($clmCtx, $list('types'), $p('name'), $p('body'), $p('guidance'), (int)$p('based_on') ?: null);
                } else {
                    $f = $_FILES['document'] ?? null;
                    if (!is_array($f) || !is_int($f['error'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new InvalidArgumentException('contracts.err_file');
                    if ((int)$f['size'] > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
                    $ltSvc->create($clmCtx, $p('contract_type'), $p('name'), (string)file_get_contents($f['tmp_name']), $p('dates'), (int)$p('based_on') ?: null);
                }
                $flash = ['ok', 'contracts.lib_added'];
                break;
            case 'labels':
                if ($ltClauses) throw new InvalidArgumentException('contracts.err_generic');
                $ltSvc->setLabels($clmCtx, (int)$p('id'), $list('label'));
                break;
            case 'publish':
                if ($p('confirm') !== '1') throw new InvalidArgumentException('contracts.lib_err_confirm');
                $ltSvc->publish($clmCtx, (int)$p('id'), $p('seen'));
                $flash = ['ok', 'contracts.lib_published'];
                break;
            case 'close':
                $ltSvc->close($clmCtx, (int)$p('id'), $p('how'), $p('reason'));
                break;
            default:
                throw new InvalidArgumentException('contracts.err_generic');
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^contracts\.(lib_|nda_)?err_[a-z_]+$/', $msg)) { error_log('legal-templates: ' . $msg); $msg = 'contracts.err_generic'; }
        $flash = ['err', $msg];
    }
    $session->set('library_flash', $flash);
    header('Location: ' . $ltUrl());
    exit;
}
$ltFlash = $session->get('library_flash');
if ($ltFlash) $session->set('library_flash', null);
$csrfToken = $security->generateCSRFToken();
$ltPage = max(1, (int)($_GET['page'] ?? 1));
$lt = $ltSvc->page(!$ltMay, $ltType, $ltQ, $ltPage);
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.lib_heading')); ?></title>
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
            <?php $currentPage = 'legal_templates'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="ltPage">
<?php require __DIR__ . '/includes/pages/legal-templates/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
