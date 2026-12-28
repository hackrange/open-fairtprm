<?php
// Obligation page: form posts (CSRF checked), then post/redirect/get. Page scope variables; see contract-obligation.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $obFlash = ['err', 'contracts.err_generic'];
    $obCid = (int)$obView['contract']['id'];
    $in = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if (!$security->validateCSRFToken($in('csrf_token'))) {
        $obFlash = ['err', 'contracts.err_csrf'];
    } else {
        try {
            switch ($in('op')) {
                case 'report':
                    $f = $_FILES['proof'] ?? null; $tmp = null;
                    if (is_array($f) && is_int($f['error'] ?? null) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
                        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('contracts.err_too_large');
                        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new InvalidArgumentException('contracts.err_file');
                        $tmp = (string)$f['tmp_name'];
                    }
                    $st = $obSvc->report($obCtx, $obId, $in('performed_at'), $in('note'), $tmp, $tmp ? (string)$f['name'] : '', $in('valid_to'));
                    $obFlash = ['ok', $st === 'done' ? 'contracts.ob_saved_done' : 'contracts.ob_saved_sent'];
                    break;
                case 'accept': case 'refuse':
                    $obSvc->check($obCtx, $obCid, $obId, $in('op') === 'accept', $in('sha'), $in('reason'));
                    $obFlash = ['ok', $in('op') === 'accept' ? 'contracts.ob_saved_accepted' : 'contracts.ob_saved_refused'];
                    break;
                case 'waive':
                    $obSvc->waive($obCtx, $obCid, $obId, $in('until'), $in('reason'));
                    $obFlash = ['ok', 'contracts.ob_saved_waived'];
                    break;
                case 'start':
                    $obSvc->setStart($obCtx, $obCid, $obId, $in('trigger_at'));
                    $obFlash = ['ok', 'contracts.saved'];
                    break;
            }
        } catch (Throwable $e) {
            $m = $e->getMessage();
            if (!str_starts_with($m, 'contracts.')) { error_log('contract-obligation: ' . $m); $m = 'contracts.err_generic'; }
            $obFlash = ['err', $m];
        }
    }
    $session->set('ob_flash', $obFlash);
    header('Location: contract-obligation.php?id=' . $obId);
    exit;
}
