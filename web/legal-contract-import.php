<?php
/**
 * Legal > Contracts > Import executed contracts (Contract Lifecycle Management)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Upload a ZIP (contracts.csv and the contract files) or a CSV with https file URLs, check the preview, choose a
 * vendor where two match, then confirm: the import job creates the contracts in the background, as the person who
 * confirmed. The template (ZIP with an example CSV, a README of every column and two PDFs) is downloaded here.
 * Rules live in ContractImportService. Access: people who manage contracts, while the CLM module is on.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$clmCtx = ContractService::ctx();
if (!ContractImportService::mayImport($clmCtx) && !(ContractService::enabled() && !empty($clmCtx['admin']))) {
    http_response_code(403);
    die(e(t('contracts.access_denied')));
}
$isAdmin = $clmCtx['admin'];
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = ($isCyberTPRM || $isAdmin);
$showSRSModule = ($isCyberTPRM || $isAdmin);
$impSvc = new ContractImportService($db);

// The template: the ZIP to try the import with, or its CSV alone.
$impDl = (string)($_GET['download'] ?? '');
if ($impDl === 'template' || $impDl === 'csv') {
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    if ($impDl === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="contracts.csv"');
        echo ContractImportService::templateCsv();
        exit;
    }
    $impZip = ContractImportService::templateZip();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="fairtprm-contract-import-template.zip"');
    header('Content-Length: ' . filesize($impZip));
    readfile($impZip);
    @unlink($impZip);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contracts.saved'];
    $impBatch = (int)($_POST['batch_id'] ?? 0);
    // Where to go back to: the batch, the list of contracts waiting for activation, or one contract's page.
    $impBack = (string)($_POST['back'] ?? '');
    $impIds = fn(string $k) => array_values(array_filter(array_map('intval', (array)($_POST[$k] ?? []))));
    // Selected contracts of the waiting list are attributed through the import row each came from.
    $impRowsOf = fn(array $cids) => $cids ? array_map('intval', array_column($db->fetchAll("SELECT id FROM contract_import_rows WHERE contract_id IN ("
                                     . implode(',', $cids) . ")"), 'id')) : [];
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'upload':
                    $up = $_FILES['import_file'] ?? null;
                    if (!$up || !is_array($up) || (int)$up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$up['tmp_name'])) {
                        throw new InvalidArgumentException((int)($up['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? 'contracts.imp_err_upload_size' : 'contracts.imp_err_upload');
                    }
                    $impBatch = $impSvc->preview($clmCtx, (string)$up['tmp_name'], (string)$up['name'], (string)($_POST['date_order'] ?? ''));
                    $flash = ['ok', 'contracts.imp_previewed'];
                    break;
                case 'choose':
                    $impSvc->chooseVendor($clmCtx, $impBatch, (int)($_POST['row_id'] ?? 0), (int)($_POST['vendor_id'] ?? 0));
                    $flash = ['ok', 'contracts.imp_chosen'];
                    break;
                case 'settle':
                    $flash = ['ok', 'contracts.imp_settled', $impSvc->settle($clmCtx, $impBatch, (int)($_POST['row_id'] ?? 0), $_POST, !empty($_POST['all']))];
                    break;
                case 'queue':
                    if (empty($_POST['confirm'])) throw new InvalidArgumentException('contracts.imp_err_confirm');
                    $impSvc->queue($clmCtx, $impBatch);
                    $flash = ['ok', 'contracts.imp_queued'];
                    break;
                case 'propose':
                    [$impGot, $impNone, $impSkip] = $impSvc->propose($clmCtx, array_merge($impIds('rows'), $impRowsOf($impIds('contracts'))));
                    $flash = ['ok', 'contracts.att_proposed', $impGot, $impNone, $impSkip];
                    break;
                case 'accept':
                    $flash = ['ok', 'contracts.att_accepted', $impSvc->acceptProposals($clmCtx, array_merge($impIds('rows'), $impRowsOf($impIds('contracts'))))];
                    break;
                case 'activate':
                    [$impDone, $impErr] = $impSvc->activate($clmCtx, $impIds('contracts'));
                    $flash = $impErr ? ['err', 'contracts.act_partly', count($impDone), count($impErr), t((string)reset($impErr))] : ['ok', 'contracts.act_done', count($impDone)];
                    break;
                case 'delete_inactive':
                    [$impDone, $impErr] = (new ContractDeletionService($db))->deleteInactive($clmCtx, $impIds('contracts'), !empty($_POST['del_ok']));
                    $flash = $impErr ? ['err', 'contracts.del_partly', count($impDone), count($impErr), t((string)reset($impErr))] : ['ok', 'contracts.del_done', count($impDone)];
                    if ($impDone && $impBack === 'contract') $impBack = 'waiting';
                    break;
                case 'discard':
                    $impSvc->discard($clmCtx, $impBatch);
                    $flash = ['ok', 'contracts.imp_discarded'];
                    break;
                default:
                    $flash = ['err', 'contracts.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contracts.')) { error_log('legal-contract-import: ' . $msg); $msg = 'contracts.err_generic'; }
            $flash = ['err', $msg];
        }
    }
    $session->set('contracts_flash', $flash);
    $impCid = (int)($_POST['contract_id'] ?? 0);
    header('Location: ' . ($impBack === 'contract' && $impCid ? 'legal-contract.php?id=' . $impCid
                           : 'legal-contract-import.php' . ($impBatch && $impBack !== 'waiting' ? '?batch=' . $impBatch : '') . ($impBack === 'waiting' ? '#impWaiting' : '')));
    exit;
}

$impFlash = $session->get('contracts_flash');
if ($impFlash) $session->set('contracts_flash', null);
$impId = (int)($_GET['batch'] ?? 0);
$impB = $impId ? $impSvc->batchFor($clmCtx, $impId) : null;
$impRows = $impB ? $impSvc->rows($clmCtx, $impId) : [];
$impCand = [];
foreach ($impRows as $r) foreach ($r['vendor_candidates'] as $v) $impCand[$v] = true;
$impNames = $impSvc->vendorNames(array_keys($impCand));
$impHistory = $impSvc->batches(20);
$impWaiting = $impSvc->inactive($clmCtx);
$impAttOn = $impSvc->attributionOn();
$impMayImport = ContractImportService::mayImport($clmCtx);
$impMaxMb = (int)floor(min(ContractImportService::MAX_BATCH_BYTES, (float)ini_parse_quantity((string)ini_get('upload_max_filesize'))) / 1048576);
$csrfToken = $security->generateCSRFToken();

/** One error of a row, as text: [key, args...] */
function impErr(array $e): string
{
    $k = 'contracts.' . preg_replace('/[^a-z0-9_]/', '', (string)($e[0] ?? 'err_generic'));
    return t($k, ...array_map('strval', array_slice($e, 1)));
}

?>
<?php require __DIR__ . '/includes/pages/legal-contract-import/view.php'; ?>
