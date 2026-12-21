<?php
/**
 * DocuSign Connect listener for the CLM connector.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * DocuSign posts a JSON message here when an envelope sent by the connector changes. There is no session: the
 * message is accepted only when its HMAC-SHA256 (header X-DocuSign-Signature-1, -2, ...) matches the key stored in
 * CLM Settings, computed over the body exactly as received. Nothing in the message is believed: it only makes the
 * connector read that envelope from the DocuSign API. The answer is always short and says nothing about contracts.
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('POST only');
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > ContractDocuSignService::WEBHOOK_MAX_BYTES) {
    http_response_code(413);
    exit('too large');
}
$dsRaw = (string)file_get_contents('php://input', false, null, 0, ContractDocuSignService::WEBHOOK_MAX_BYTES + 1);
$dsSigs = [];
foreach ($_SERVER as $dsK => $dsV) {
    if (is_string($dsV) && preg_match('/^HTTP_X_DOCUSIGN_SIGNATURE_\d{1,3}$/', (string)$dsK)) $dsSigs[] = $dsV;
}
try {
    $dsCode = (new ContractDocuSignService())->webhook($dsRaw, $dsSigs);
} catch (Throwable $e) {
    error_log('docusign-connect: ' . $e->getMessage());
    $dsCode = 500;
}
http_response_code($dsCode);
echo $dsCode === 200 ? 'ok' : 'refused';
