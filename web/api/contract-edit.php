<?php
/**
 * The document behind "Edit in browser" (Legal > Contracts).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   GET  ?contract_id=&version_id=   the newest Word version, with Track Changes locked on in this copy
 *   POST contract_id, version_id, csrf_token, document (file)   save it as a new version
 *   POST ..., check=1                right after opening: can the editor give the file back unchanged? Nothing is saved
 *   POST ..., copy=1                 the same document back as a file to keep, without the lock; nothing is saved
 *
 * Signed-in people assigned to the contract only (ContractService::canEditInBrowser, checked on every call). A save is
 * refused unless everything added is a tracked change or a comment, and when a newer version exists. Answers to POST
 * are JSON: ok, version, back, or error and a new CSRF token.
 */

require_once __DIR__ . '/../includes/init.php';

$edOut = function (int $code, array $d): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if (!Auth::getInstance()->isAuthenticated()) $edOut(401, ['ok' => false, 'code' => 'session']);
$edCtx = ContractService::ctx();
$edSvc = new ContractService();
$edPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!$edPost && $_SERVER['REQUEST_METHOD'] !== 'GET') $edOut(405, ['ok' => false]);
$edSecurity = Security::getInstance();
$edCid = (int)(($edPost ? $_POST : $_GET)['contract_id'] ?? 0);
$edVid = (int)(($edPost ? $_POST : $_GET)['version_id'] ?? 0);

try {
    $edSend = function (string $bytes): never {
        header('Content-Type: ' . ContractDocx::MIME);
        header('Content-Disposition: attachment; filename="document.docx"');
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $bytes;
        exit;
    };
    if (!$edPost) {
        $edSend($edSvc->openInBrowser($edCtx, $edCid, $edVid));
    }
    if (!is_string($_POST['csrf_token'] ?? null) || !$edSecurity->validateCSRFToken($_POST['csrf_token'])) {
        $edOut(403, ['ok' => false, 'code' => 'csrf', 'error' => t('contracts.err_csrf'), 'csrf' => $edSecurity->generateCSRFToken()]);
    }
    $up = $_FILES['document'] ?? null;
    if (!is_array($up) || is_array($up['error']) || (int)$up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$up['tmp_name'])) {
        throw new InvalidArgumentException('contracts.err_too_large');
    }
    $edDoc = (string)file_get_contents((string)$up['tmp_name']);
    if (!empty($_POST['check'])) {
        $edOk = $edSvc->browserCanKeep($edCtx, $edCid, $edVid, $edDoc);
        $edOut(200, ['ok' => $edOk, 'code' => $edOk ? '' : 'unfit', 'error' => $edOk ? '' : t('contracts.ed_err_unfit'), 'csrf' => $edSecurity->generateCSRFToken()]);
    }
    if (!empty($_POST['copy'])) {
        header('X-Form-Key: ' . $edSecurity->generateCSRFToken());
        $edSend($edSvc->copyFromBrowser($edCtx, $edCid, $edVid, $edDoc));
    }
    $nv = $edSvc->saveFromBrowser($edCtx, $edCid, $edVid, $edDoc);
    Session::getInstance()->set('contracts_flash', ['ok', 'contracts.ed_saved', 'v' . (int)$nv['version_no']]);
    $edOut(200, ['ok' => true, 'version' => (int)$nv['version_no'], 'back' => 'legal-contract.php?id=' . $edCid . '#versions']);
} catch (Throwable $e) {
    $m = $e->getMessage();
    if (!str_starts_with($m, 'contracts.')) { error_log('contract-edit: ' . $m); $m = 'contracts.err_generic'; }
    $code = ['contracts.err_denied' => 403, 'contracts.err_not_found' => 404, 'contracts.err_version' => 404, 'contracts.ed_err_newer' => 409, 'contracts.err_generic' => 500][$m] ?? 422;
    $edOut($code, ['ok' => false, 'code' => substr($m, 10), 'error' => t($m, (int)(ContractService::MAX_BYTES / 1048576)), 'csrf' => $edPost ? $edSecurity->generateCSRFToken() : '']);
}
