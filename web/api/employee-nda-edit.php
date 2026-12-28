<?php
/**
 * The document behind "Suggest changes" of an employee NDA (the invited employee, no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * POST only, with the same operations as api/contract-portal-edit.php: open, check, draft, copy, submit, discard. Every call
 * needs an open invitation that allows other wording and a browser that proved who it is. All rules live in EmployeeNdaTalk.
 */

require_once __DIR__ . '/../includes/init.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

$peOut = function (int $code, array $d): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $peOut(405, ['ok' => false]);
$peText = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$ndas = new EmployeeNdas();
$nda = $ndas->findByToken($peText('t'));
if (!$nda) $peOut(404, ['ok' => false]);
$security = Security::getInstance();
if (!$security->validateCSRFToken($peText('csrf_token'))) {
    $peOut(403, ['ok' => false, 'code' => 'csrf', 'error' => t('contract-portal.err_session'), 'csrf' => $security->generateCSRFToken()]);
}
$peSend = function (string $bytes, int $rev) use ($security): never {
    header('Content-Type: ' . ContractDocx::MIME);
    header('Content-Disposition: attachment; filename="document.docx"');
    header('Content-Length: ' . strlen($bytes));
    header('X-Rev: ' . $rev);
    header('X-Form-Key: ' . $security->generateCSRFToken());
    echo $bytes;
    exit;
};
try {
    $op = $peText('op');
    $rev = (int)$peText('rev');
    if ($op === 'open') {
        [$bytes, $rev] = $ndas->openEditor($nda);
        $peSend($bytes, $rev);
    }
    if ($op === 'discard') {
        $ndas->discardDraft($nda);
        $peOut(200, ['ok' => true, 'csrf' => $security->generateCSRFToken()]);
    }
    if (!in_array($op, ['check', 'draft', 'copy', 'submit'], true)) throw new InvalidArgumentException('contract-portal.err_generic');
    $up = $_FILES['document'] ?? null;
    if (!is_array($up) || is_array($up['error']) || (int)$up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$up['tmp_name'])
        || (int)$up['size'] > ContractService::MAX_BYTES) {
        throw new InvalidArgumentException('contracts.err_too_large');
    }
    $doc = (string)file_get_contents((string)$up['tmp_name']);
    if ($op === 'copy') $peSend($ndas->editorFile($nda, $doc, $rev), $rev);
    if ($op === 'check') {
        $ok = $ndas->editorCanKeep($nda, $doc, $rev);
        $peOut(200, ['ok' => $ok, 'code' => $ok ? '' : 'unfit', 'error' => $ok ? '' : t('contract-portal.err_edit_unfit'), 'csrf' => $security->generateCSRFToken()]);
    }
    if ($op === 'draft') {
        $rev = $ndas->saveDraft($nda, $doc, $rev);
        $peOut(200, ['ok' => true, 'rev' => $rev, 'csrf' => $security->generateCSRFToken()]);
    }
    $ndas->propose($nda, $doc, $rev, $peText('note'));
    Session::getInstance()->set('employee_nda_flash', ['ok', 'employee-nda.done_ask']);
    $peOut(200, ['ok' => true, 'back' => 'employee-nda.php?t=' . rawurlencode($peText('t'))]);
} catch (Throwable $e) {
    $m = $e->getMessage();
    if (!preg_match('/^(contract-portal\.err_|nda\.err_|contracts\.(ed_)?err_)[a-z_]+$/', $m)) {
        error_log('employee-nda-edit: ' . $m);
        $m = 'contract-portal.err_generic';
    }
    $code = ['contract-portal.err_verify' => 401, 'contract-portal.err_closed' => 410, 'contract-portal.err_edit_closed' => 403, 'contract-portal.err_edit_newer' => 409,
             'contract-portal.err_slow_down' => 429, 'contract-portal.err_generic' => 500][$m] ?? 422;
    $peOut($code, ['ok' => false, 'code' => substr($m, strrpos($m, '.') + 1), 'error' => t($m, (int)(ContractService::MAX_BYTES / 1048576)), 'csrf' => $security->generateCSRFToken()]);
}
