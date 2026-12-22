<?php
// CLM Settings: the first stop back from Acrobat Sign's sign-in page, before any session is started.
// The session cookie is SameSite=Strict, so the browser leaves it off the redirect from Acrobat Sign and the
// person would look signed out (a new session, the sign-in request lost). This answers with a page that sets no
// cookie and reloads the same address from this site; that load carries the cookie. Only the sign-in return
// fields are passed on, once (as_b), and the address is never sent on as a referrer.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !isset($_GET['as_b']) && is_string($_GET['state'] ?? null)
    && preg_match('/^as-[0-9a-f]{32}$/', $_GET['state'])) {
    $asBack = ['as_b' => '1'];
    foreach (['code', 'state', 'api_access_point', 'web_access_point', 'error', 'error_description'] as $asK) {
        if (is_string($_GET[$asK] ?? null) && strlen($_GET[$asK]) <= 2000) $asBack[$asK] = $_GET[$asK];
    }
    $asUrl = 'legal-clm-settings.php?' . http_build_query($asBack, '', '&', PHP_QUERY_RFC3986);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $asH = htmlspecialchars($asUrl, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="referrer" content="no-referrer">',
        '<meta http-equiv="refresh" content="0;url=', $asH, '"><title>Acrobat Sign</title></head>',
        '<body><p><a href="', $asH, '">Continue</a></p></body></html>';
    exit;
}
