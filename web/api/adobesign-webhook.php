<?php
/**
 * Acrobat Sign webhook listener for the CLM connector.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Acrobat Sign calls this address (registered by the connector, with a random secret in k=) when an agreement it
 * sent changes. It first checks the address with a GET, and every call carries the application's client id in the
 * X-AdobeSign-ClientId header, which must be sent back. Messages are not signed, so a call is answered only when
 * both the secret and the client id match, and nothing in the message is believed: it only marks that agreement
 * as due and makes the connector read it from the Acrobat Sign API. The answer says nothing about contracts.
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$asMethod = (string)($_SERVER['REQUEST_METHOD'] ?? '');
if ($asMethod !== 'GET' && $asMethod !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('{}');
}
$asClient = (string)($_SERVER['HTTP_X_ADOBESIGN_CLIENTID'] ?? '');
$asKey = is_string($_GET['k'] ?? null) ? $_GET['k'] : '';
if (!ContractAdobeSignService::ready() || !ContractAdobeSignService::webhookAuthentic($asKey, $asClient)) {
    http_response_code(404);
    exit('{}');
}
$asCode = 200;
$asRow = 0;
if ($asMethod === 'POST') {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > ContractAdobeSignService::WEBHOOK_MAX_BYTES) {
        http_response_code(413);
        exit('{}');
    }
    $asRaw = (string)file_get_contents('php://input', false, null, 0, ContractAdobeSignService::WEBHOOK_MAX_BYTES + 1);
    try {
        [$asCode, $asRow] = (new ContractAdobeSignService())->webhook($asRaw);
    } catch (Throwable $e) {
        error_log('adobesign-webhook: ' . $e->getMessage());
        $asCode = 500;
    }
}
// The echo that tells Acrobat Sign the address is ours (header and body, both accepted by Acrobat Sign). The
// answer goes out in full first: Acrobat Sign waits five seconds at most, reading the agreement may take longer.
$asOut = (string)json_encode(['xAdobeSignClientId' => $asClient]);
header('X-AdobeSign-ClientId: ' . $asClient);
header('Content-Length: ' . strlen($asOut));
header('Connection: close');
http_response_code($asCode);
echo $asOut;
if ($asRow > 0) {
    ignore_user_abort(true);
    while (ob_get_level() > 0) ob_end_flush();
    flush();
    (new ContractAdobeSignService())->nudge($asRow);
}
