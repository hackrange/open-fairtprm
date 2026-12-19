<?php
/**
 * The document a signing authority is asked to sign (PDF, shown in the browser). Records the first view.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   GET ?s=<signer id>   the signer row must be assigned to the logged-in user, who must be a signing authority.
 */
require_once __DIR__ . '/../includes/init.php';
if (!Auth::getInstance()->isAuthenticated()) { http_response_code(401); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET'); exit; }
$uid = (int)(Auth::getInstance()->getUser()['id'] ?? 0);
try {
    [$pdf, $name] = (new ContractSignatureService())->authorityDocument($uid, (int)($_GET['s'] ?? 0));
} catch (InvalidArgumentException $e) {
    http_response_code(404); exit;
} catch (Throwable $e) {
    http_response_code(in_array($e->getMessage(), ['contracts.err_denied', 'contracts.err_module_off'], true) ? 403 : 410); exit;
}
$ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'document.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
