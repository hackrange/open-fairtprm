<?php
// Pending Signatures: form posts (CSRF checked), then post/redirect/get. Page scope variables; see signatures-pending.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'contracts.err_generic'];
    $back = '';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'sig_save':
                    // Typed (default), drawn on the pad (a PNG data URL) or an uploaded image; checked and re-drawn.
                    $kind = (string)($_POST['sig_kind'] ?? 'typed');
                    $bytes = '';
                    if ($kind === 'drawn') {
                        $d = (string)($_POST['sig_drawn'] ?? '');
                        if (strlen($d) > 3 * 1024 * 1024 || !preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $d, $dm)) throw new InvalidArgumentException('contract-sign.err_sig_empty');
                        $bytes = (string)base64_decode($dm[1], true);
                    } elseif ($kind === 'uploaded') {
                        $f = $_FILES['sig_upload'] ?? null;
                        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new InvalidArgumentException('contract-sign.err_sig_image');
                        $bytes = (string)file_get_contents($f['tmp_name']);
                    }
                    $saSvc->saveSignature($saUid, $kind, (string)($_POST['typed_name'] ?? ''), (string)($_POST['signed_title'] ?? ''), $bytes);
                    $flash = ['ok', 'contracts.sa_sig_saved'];
                    $back = '#saMySig';
                    break;
                case 'sig_delete':
                    $saSvc->deleteSignature($saUid);
                    $flash = ['ok', 'contracts.sa_sig_deleted'];
                    $back = '#saMySig';
                    break;
                case 'sign':
                    $sid = (int)($_POST['signer_id'] ?? 0);
                    $back = '?s=' . $sid . '#saSign';
                    $r = $sigSvc->authoritySign($saUid, $sid, (string)($_POST['password'] ?? ''), (string)($_POST['otp'] ?? ''),
                        (string)($_POST['doc_sha256'] ?? ''), ($_POST['intent'] ?? '') === '1', (string)($_POST['signed_title'] ?? ''), currentLanguage(), ($_POST['nda_read'] ?? '') === '1');
                    $flash = ['ok', $r === 'completed' ? 'contracts.sa_signed_all' : 'contracts.sa_signed'];
                    $back = '';
                    break;
                case 'decline':
                    $sid = (int)($_POST['signer_id'] ?? 0);
                    $back = '?s=' . $sid . '#saSign';
                    $sigSvc->authorityDecline($saUid, $sid, (string)($_POST['password'] ?? ''), (string)($_POST['otp'] ?? ''), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.sa_declined'];
                    $back = '';
                    break;
            }
        } catch (Throwable $e) {
            $m = $e->getMessage();
            if (!str_starts_with($m, 'contracts.') && !str_starts_with($m, 'contract-sign.')) { error_log('signatures-pending: ' . $m); $m = 'contracts.err_generic'; }
            $flash = ['err', $m];
        }
    }
    $session->set('sa_flash', $flash);
    header('Location: signatures-pending.php' . (str_starts_with($back, '?') || str_starts_with($back, '#') ? $back : ''));
    exit;
}
