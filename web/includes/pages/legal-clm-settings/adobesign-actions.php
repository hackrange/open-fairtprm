<?php
// CLM Settings: what the Acrobat Sign card does (administrators). Page scope ($db, $session, $clmCtx, $csAdmin).
// A POST with an as_* op: save, test, clear. A GET with ?as_connect and the CSRF token: off to Acrobat Sign's
// sign-in page (a link, because the CSP's form-action stops a form from leading to another site). A GET with the
// state of our own sign-in: the return from Acrobat Sign. Everything else ends with a redirect to the card.
if (!$csAdmin) throw new RuntimeException('contracts.err_denied');
$asUid = $clmCtx['uid'] ?: null;
$asRedirect = baseUrl('legal-clm-settings.php');
$asFlash = ['err', 'contracts.err_generic', ''];
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['as_connect'])) {
        if (!is_string($_GET['t'] ?? null) || !Security::getInstance()->validateCSRFToken($_GET['t'])) throw new RuntimeException('contracts.err_csrf');
        $asCfg = AdobeSignClient::config();
        if ($asCfg['client_id'] === '' || $asCfg['client_secret'] === '') throw new InvalidArgumentException('contracts.as_err_f_missing');
        $asS = 'as-' . bin2hex(random_bytes(16));
        $session->set('clm_as_oauth', ['s' => $asS, 't' => time()]);
        Auth::recordEvent($asUid, 'clm_adobesign_connect_started', 'app_config', null, []);
        header('Location: ' . (new AdobeSignClient($db, $asCfg))->authorizeUrl($asRedirect, $asS));
        exit;
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Back from Acrobat Sign. The state must be the one this session asked for, within ten minutes, once.
        $asWant = $session->get('clm_as_oauth');
        $session->set('clm_as_oauth', null);
        $asState = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
        $asFlash = ['err', 'contracts.as_err_signin', 'state'];
        $asMine = is_array($asWant) && hash_equals((string)($asWant['s'] ?? ''), $asState) && (int)($asWant['t'] ?? 0) > time() - 600;
        if ($asMine && !isset($_GET['error']) && is_string($_GET['code'] ?? null)) {
            $asCli = new AdobeSignClient($db);
            $asCli->exchangeCode($_GET['code'], (string)($_GET['api_access_point'] ?? ''), (string)($_GET['web_access_point'] ?? ''), $asRedirect);
            $asRes = (new AdobeSignClient($db))->testConnection();
            Auth::recordEvent($asUid, 'clm_adobesign_connected', 'app_config', null, ['ok' => $asRes['ok'], 'account' => $asRes['account'], 'api_base' => AdobeSignClient::config()['api_base']]);
            $asFlash = $asRes['ok'] ? ['ok', 'contracts.as_connected_flash', ''] : ['err', (string)$asRes['error'], (string)$asRes['detail']];
            if ($asRes['ok']) {
                $asHook = ContractAdobeSignService::syncWebhook($db);
                if ($asHook !== '') $asFlash = ['err', $asHook, ''];
            }
        } elseif (isset($_GET['error'])) {
            $asFlash = ['err', 'contracts.as_err_signin', preg_replace('/[^a-z_]/', '', mb_substr(is_string($_GET['error']) ? $_GET['error'] : '', 0, 40))];
            // Acrobat Sign's own explanation, only on an answer to this session's request.
            $asWhy = $asMine && is_string($_GET['error_description'] ?? null) ? $_GET['error_description'] : '';
            $asWhy = trim(preg_replace('/[^\p{L}\p{N} .,:_\'()-]+/u', ' ', mb_substr(mb_scrub($asWhy, 'UTF-8'), 0, 200)) ?? '');
            if ($asWhy !== '') $asFlash[2] = trim($asFlash[2] . ': ' . $asWhy, ': ');
        }
    } elseif ($op === 'as_save') {
        $asErrs = AdobeSignClient::saveSettings($db, $_POST);
        if ($asErrs) {
            $asFlash = ['err', $asErrs[0], ''];
            $session->set('clm_settings_errors', $asErrs);
        } else {
            $asCfg = AdobeSignClient::config();
            Auth::recordEvent($asUid, 'clm_adobesign_settings_saved', 'app_config', null,
                ['enabled' => $asCfg['enabled'], 'client_id' => $asCfg['client_id'], 'auth_host' => $asCfg['auth_host'], 'webhook' => $asCfg['webhook'],
                 'secret_changed' => trim((string)($_POST['client_secret'] ?? '')) !== '', 'signed_in' => $asCfg['refresh_token'] !== '']);
            $asFlash = ['ok', $asCfg['refresh_token'] !== '' ? 'contracts.as_saved' : 'contracts.as_saved_connect', ''];
            if (AdobeSignClient::ready($asCfg)) {
                $asHook = ContractAdobeSignService::syncWebhook($db);
                if ($asHook !== '') $asFlash = ['err', $asHook, ''];
            }
        }
    } elseif ($op === 'as_test') {
        $asRes = (new AdobeSignClient($db))->testConnection();
        $asFlash = $asRes['ok'] ? ['ok', 'contracts.as_test_ok', ''] : ['err', (string)$asRes['error'], (string)$asRes['detail']];
    } elseif ($op === 'as_clear') {
        if (empty($_POST['confirm_clear'])) throw new InvalidArgumentException('contracts.cs_err_confirm');
        // The listener goes first (it needs the sign-in); the credentials are cleared even when that fails.
        try { ContractAdobeSignService::dropWebhook($db); } catch (Throwable $e) { error_log('Acrobat Sign webhook removal: ' . $e->getMessage()); }
        AdobeSignClient::clearCredentials($db);
        Auth::recordEvent($asUid, 'clm_adobesign_credentials_cleared', 'app_config', null, []);
        $asFlash = ['ok', 'contracts.as_cleared', ''];
    }
} catch (Throwable $e) {
    $asMsg = $e->getMessage();
    if (!str_starts_with($asMsg, 'contracts.')) { error_log('legal-clm-settings Acrobat Sign: ' . $asMsg); $asMsg = 'contracts.err_generic'; }
    $asFlash = ['err', $asMsg, $e instanceof AdobeSignException ? $e->detail : ''];
}
$session->set('contracts_flash', $asFlash);
header('Location: legal-clm-settings.php#adobesign');
exit;
