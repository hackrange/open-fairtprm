<?php
/**
 * Legal > NDAs: invitations to other companies, and the templates Legal publishes for them.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: Procurement, Cyber TPRM and the people who manage contracts, while self-service NDAs are on (Admin >
 * Features). Everyone sees their own invitations, the legal side all of them and the templates. Rules live in
 * NdaRequests and NdaTemplates; this page only asks them.
 */
require_once 'includes/init.php';
requireAuth();
require_once __DIR__ . '/includes/classes/NdaRequests.php';
require_once __DIR__ . '/includes/classes/NdaStart.php';
require_once __DIR__ . '/includes/classes/NdaDefaultText.php';

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$isAdmin = $auth->isAdmin();
$ndCtx = ContractService::ctx();
if (!NdaRequests::maySend($ndCtx)) accessDeniedPage(t('contracts.access_denied'));
$ndLegal = ContractService::isLegalSide($ndCtx);
$ndReq = new NdaRequests($db);
$ndTpl = new NdaTemplates($db);
$ndStart = new NdaStart($db);

if (isset($_GET['template']) && $ndLegal) {
    $ndT = $ndTpl->get((int)$_GET['template']);
    if (!$ndT) { http_response_code(404); exit; }
    $ndBytes = $ndTpl->document((int)$ndT['id']);
    header('Content-Type: ' . ContractDocx::MIME);
    header('Content-Disposition: attachment; filename="NDA-template-r' . (int)$ndT['revision'] . '.docx"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo $ndBytes;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $flash = ['ok', 'nda.saved_' . preg_replace('/[^a-z_]/', '', $p('op')), ''];
    try {
        if (!$security->validateCSRFToken($p('csrf_token'))) throw new RuntimeException('contracts.err_csrf');
        switch ($p('op')) {
            case 'invite':
                $r = $ndReq->create($ndCtx, (int)$p('template_id'), $p('purpose'), $p('name'), $p('email'), $p('send') === '1');
                $flash = ['ok', $r['emailed'] ? 'nda.saved_invite_mailed' : 'nda.saved_invite', $r['url']];
                break;
            case 'resend':
                $r = $ndReq->resend($ndCtx, (int)$p('id'), $p('send') === '1');
                $flash = ['ok', $r['emailed'] ? 'nda.saved_invite_mailed' : 'nda.saved_invite', $r['url']];
                break;
            case 'cancel':
                $ndReq->cancel($ndCtx, (int)$p('id'));
                break;
            case 'start_invite':
                $r = $ndStart->invite($ndCtx, (int)$p('id'), (int)$p('template_id'), $p('purpose'));
                $flash = ['ok', $r['emailed'] ? 'nda.saved_invite_mailed' : 'nda.saved_invite', $r['url']];
                break;
            case 'start_dismiss':
                $ndStart->dismiss($ndCtx, (int)$p('id'));
                break;
            case 'start_dismiss_all':
                $ndStart->dismissAll($ndCtx, $p('ids'));
                break;
            case 'start_link':
                $ndStart->makeLink($ndCtx);
                break;
            case 'start_close':
                $ndStart->closeLink($ndCtx);
                break;
            case 'template_default':
                $ndTpl->create($ndCtx, NdaDefaultText::NAME, NdaDefaultText::docx(), NdaDefaultText::PURPOSES, (int)$p('signer'));
                break;
            case 'template_add':
                $f = $_FILES['document'] ?? null;
                if (!is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new InvalidArgumentException('contracts.err_file');
                if ((int)$f['size'] > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
                $ndTpl->create($ndCtx, $p('name'), (string)file_get_contents($f['tmp_name']), explode("\n", str_replace("\r", '', $p('purposes'))), (int)$p('signer'), (int)$p('based_on') ?: null);
                break;
            case 'template_publish':
                if ($p('confirm') !== '1') throw new InvalidArgumentException('nda.err_confirm');
                $ndTpl->publish($ndCtx, (int)$p('id'), $p('sha'));
                break;
            case 'template_close':
                $ndTpl->close($ndCtx, (int)$p('id'), $p('how'), $p('reason'));
                break;
            default:
                $flash = ['err', 'contracts.err_generic', ''];
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^(nda|contracts)\.(nda_)?err_[a-z_]+$/', $msg)) { error_log('legal-nda: ' . $msg); $msg = 'contracts.err_generic'; }
        $flash = ['err', $msg, ''];
    }
    $session->set('nda_admin_flash', $flash);
    header('Location: legal-nda.php' . (str_starts_with($p('op'), 'template') ? '#templates' : ''));
    exit;
}
$ndFlash = $session->get('nda_admin_flash');
if ($ndFlash) $session->set('nda_admin_flash', null);
$csrfToken = $security->generateCSRFToken();
$ndPublished = $ndTpl->published();
$ndList = $ndReq->listFor($ndCtx);
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('nda.list_title')); ?></title>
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
            <main class="main-content sa-page" id="ndPage">
<?php require __DIR__ . '/includes/pages/legal-nda/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
