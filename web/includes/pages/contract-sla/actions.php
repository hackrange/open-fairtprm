<?php
// Service page: form posts (CSRF checked), then post/redirect/get. Page scope variables; see contract-sla.php.
// $slFlash = [ok|err, text key, its value or null, key of a second sentence or null].
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slFlash = ['err', 'contracts.err_generic', null, null];
    $in = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $slMonth = (int)$in('month_id');
    if (!$security->validateCSRFToken($in('csrf_token'))) {
        $slFlash[1] = 'contracts.err_csrf';
    } else {
        try {
            $slSaid = fn(bool $new, string $key): array => ['ok', $new ? $key : 'contracts.sl_known', null, null];
            // Every month named in the post has to be one of this service.
            if ($slMonth && !in_array($slMonth, array_map(fn($m) => (int)$m['id'], $slV['months']), true)) throw new InvalidArgumentException('contracts.err_not_found');
            switch ($in('op')) {
                case 'time':
                    $slFlash = $slSaid($slSvc->addTime($slCtx, $slId, $in('kind'), $in('start'), $in('end'), $in('ref'), $in('reason')), 'contracts.sl_time_saved');
                    break;
                case 'void': $slSvc->voidTime($slCtx, $slId, (int)$in('time_id'), $in('reason')); $slFlash = ['ok', 'contracts.saved', null, null]; break;
                case 'import':
                    $f = $_FILES['csv'] ?? null;
                    if (!is_array($f) || !is_int($f['error'] ?? null) || $f['error'] === UPLOAD_ERR_NO_FILE) throw new InvalidArgumentException('contracts.err_file');
                    if ($f['size'] > 1048576 || in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('contracts.err_sla_csv_size');
                    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new InvalidArgumentException('contracts.err_file');
                    [$slNew, $slOld] = $slSvc->import($slCtx, $slId, (string)file_get_contents((string)$f['tmp_name']));
                    $slFlash = ['ok', 'contracts.sl_imported', $slNew . ' / ' . ($slNew + $slOld), null];
                    break;
                case 'close':
                    $slFlash = ['ok', 'contracts.sl_closed_' . $slSvc->closeMonth($slCtx, $slId, $in('month'), $in('complete') === '1', $in('note')), $in('month'), null];
                    break;
                case 'reopen': $slSvc->reopenMonth($slCtx, $slMonth, $in('reason')); $slFlash = ['ok', 'contracts.sl_reopened', null, null]; break;
                case 'claim': $slSvc->claim($slCtx, $slMonth, $in('on'), $in('ref')); $slFlash = ['ok', 'contracts.saved', null, null]; break;
                case 'refused': case 'dropped': $slSvc->settleClaim($slCtx, $slMonth, $in('op'), $in('reason')); $slFlash = ['ok', 'contracts.saved', null, null]; break;
                case 'receive': $slFlash = $slSaid($slSvc->receive($slCtx, $slMonth, $in('amount'), $in('ref'), $in('on')), 'contracts.sl_booked'); break;
                case 'adjust': $slFlash = $slSaid($slSvc->adjust($slCtx, $slMonth, $in('amount'), $in('ref'), $in('on'), $in('reason')), 'contracts.sl_booked'); break;
                case 'reverse': $slFlash = $slSaid($slSvc->reverse($slCtx, $slMonth, (int)$in('entry_id'), $in('amount'), $in('ref'), $in('on'), $in('reason')), 'contracts.sl_booked'); break;
            }
        } catch (Throwable $e) {
            $m = $e->getMessage();
            if (!str_starts_with($m, 'contracts.')) { error_log('contract-sla: ' . $m); $m = 'contracts.err_generic'; }
            // A wrong row of a file is named; nothing of the file was added.
            $slFlash = $in('op') === 'import' && (int)$e->getCode() > 0 && str_starts_with($m, 'contracts.err_') ? ['err', 'contracts.sl_import_row', (int)$e->getCode(), $m] : ['err', $m, null, null];
        }
    }
    $session->set('sl_flash', $slFlash);
    header('Location: contract-sla.php?id=' . $slId);
    exit;
}
