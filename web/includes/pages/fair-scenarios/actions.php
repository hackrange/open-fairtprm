<?php
// fair-scenarios.php: POST: save, simulate, review, evidence, contracts and the CSV import. A finished action goes back to
// a page with a GET; a refused form is shown again with what was typed. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $go = function (string $to, string $message = '', bool $good = true): never {
        if ($message !== '') $_SESSION[$good ? 'success_message' : 'error_message'] = $message;
        header('Location: fair-scenarios.php' . $to);
        exit;
    };
    $post = fn(string $k): string => is_scalar($_POST[$k] ?? null) ? trim((string)$_POST[$k]) : '';
    $lines = fn(array $errors): string => implode("\n", array_map($why, $errors));
    if (!$security->validateCSRFToken($post('csrf_token'))) $go('', t('fair-scenarios.bad_token'), false);
    $uid = (int)$user['id'];

    switch ($post('action')) {
        case 'save':
            $old = (int)$post('scenario') ? $runs->scenario((int)$post('scenario')) : null;
            $vid = $old ? (int)$old['vendor_request_id'] : (int)$post('vendor');
            if (!isset($vendorNames[$vid])) $fsErrors[] = ['vendor', 'required'];
            else {
                $r = $runs->submit(array_diff_key($_POST, array_flip(['csrf_token', 'action', 'scenario', 'vendor'])), $vid, 'form', $uid, $old ? (int)$old['chain'] : null); $fsErrors = $r['errors'];
                if ($r['id']) {
                    $auth->audit($uid, 'fair_scenario_save', 'fair_scenarios', $r['id'], ['vendor_request' => $vid]);
                    $s = $runs->start([$r['id']], [], $uid);
                    $go('?id=' . $r['id'], $s['errors'] ? $lines($s['errors']) : t('fair-scenarios.saved'), !$s['errors']);
                }
            }
            $fsView = 'form'; $scenario = $old; $fields = $_POST; // show the form again as it was sent
            break;

        case 'start':
            $ids = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['ids'] ?? null) ? array_filter($_POST['ids'], 'is_scalar') : []))));
            if (!$ids || count($ids) > 50) $go('', t('fair-scenarios.choose_some'), false);
            sort($ids); $back = count($ids) === 1 ? '?id=' . $ids[0] : ''; $o = [];
            if ($post('draws') !== '') $o['draws'] = (int)$post('draws');
            if ($post('seed') !== '') { if (!ctype_digit($post('seed')) || strlen($post('seed')) > 15) $go($back, $lines([['seed', 'not_a_number']]), false); $o['seed'] = (int)$post('seed'); }
            if ($post('as_of') !== '') {
                $d = DateTime::createFromFormat('Y-m-d\TH:i', $post('as_of'));
                if (!$d || $d->getTimestamp() > time()) $go($back, $lines([['as_of', 'in_future']]), false);
                $o['as_of'] = gmdate('Y-m-d H:i:s', $d->getTimestamp());
            }
            $s = $runs->start($ids, $o, $uid);
            if ($s['errors']) $go($back, $lines($s['errors']), false);
            $auth->audit($uid, 'fair_simulation_start', 'fair_runs', $s['run'], ['scenarios' => $ids, 'new' => $s['new']]);
            $go('?run=' . $s['run'] . '&request=' . $s['request'], t($s['new'] ? 'fair-scenarios.run_made' : 'fair-scenarios.run_known'));

        case 'net':
            $all = $runs->contracts(); $g = $runs->run((int)$post('run'));
            if (!$all || !$g || $g['kind'] !== 'gross' || $g['status'] !== 'complete' || !(int)$g['draws']) $go($g ? '?run=' . $g['id'] : '', t('fair-scenarios.no_contracts'), false);
            $n = $runs->startNet((int)$g['id'], array_column($all, 'terms'), $uid);
            $auth->audit($uid, 'fair_simulation_net', 'fair_runs', $n, ['gross' => (int)$g['id']]);
            $go('?run=' . $n);

        case 'review':
            if (!$mayApprove) { http_response_code(403); $go('', t('fair-scenarios.not_allowed'), false); }
            $sid = (int)$post('scenario'); $yes = $post('decision') === 'approve';
            $no = $runs->review($sid, (int)$post('run'), $yes, $post('reason'), $uid, (int)$post('request') ?: null);
            if ($no === null) $auth->audit($uid, $yes ? 'fair_scenario_approve' : 'fair_scenario_reject', 'fair_scenarios', $sid, ['run' => (int)$post('run')]);
            $go('?id=' . $sid, t('fair-scenarios.' . ($no === null ? ($yes ? 'approved_ok' : 'rejected_ok') : 'review_' . $no)), $no === null);

        case 'claim':
            $vid = (int)$post('vendor'); $service = mb_substr($post('for_service'), 0, 120);
            if (!isset($vendorNames[$vid])) $go('', t('fair-scenarios.not_found'), false);
            $c = $claims->check($vid, $_POST, $service); $back = '?evidence=' . $vid . '&service=' . rawurlencode($service);
            if ($c['errors']) $go($back, $lines($c['errors']), false);
            // A certificate is confirmed by the same people here as on the Documents tab
            if (!$mayApprove && $c['row']['verified'] && FairClaims::ofCertificate($c['row'])) $go($back, t('fair-scenarios.certificate_people'), false);
            $cid = $claims->add($vid, $c['row'], $uid);
            $auth->audit($uid, 'fair_evidence_' . $c['row']['event'], 'fair_claims', $cid, ['vendor_request' => $vid, 'control' => $c['row']['control']]);
            $go($back, t('fair-scenarios.evidence_saved'));

        case 'contract':
            if (!$mayApprove) $go('?contracts=1', t('fair-scenarios.not_allowed'), false);
            $r = $runs->addContract($_POST, $uid);
            if ($r['id']) {
                if ((int)$post('replaces')) $runs->dropContract((int)$post('replaces'));
                $auth->audit($uid, 'fair_contract_add', 'fair_contracts', $r['id'], ['replaces' => (int)$post('replaces') ?: null]);
                $go('?contracts=1', t('fair-scenarios.contract_saved'));
            }
            $fsErrors = $r['errors']; $fsView = 'contracts'; $contracts = $runs->contracts(); $fields = $_POST;
            break;

        case 'contract_off':
            if (!$mayApprove) $go('?contracts=1', t('fair-scenarios.not_allowed'), false);
            if ($runs->dropContract((int)$post('contract'))) $auth->audit($uid, 'fair_contract_remove', 'fair_contracts', (int)$post('contract'));
            $go('?contracts=1', t('fair-scenarios.contract_removed'));

        case 'import':
            $f = $_FILES['csv_file'] ?? null;
            if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2097152 || !is_uploaded_file($f['tmp_name'])) $go('', t('fair-scenarios.import_failed'), false);
            $made = 0; $bad = []; $until = microtime(true) + 20; // after that the scheduled job works out the rest
            foreach (FairScenarioCsv::read((string)file_get_contents($f['tmp_name']), $vendorNames) as $one) {
                $r = $one['errors'] ? $one : $runs->submit($one['fields'], $one['vendor'], 'csv', $uid);
                $s = $r['errors'] ? $r : $runs->start([$r['id']], ['until' => $until], $uid);
                if ($s['errors']) $bad[] = t('fair-scenarios.import_row', $one['row'], $lines($s['errors'])); else $made++;
                if (!empty($r['id'])) $auth->audit($uid, 'fair_scenario_import', 'fair_scenarios', $r['id'], ['vendor_request' => $one['vendor']]);
            }
            $go('', t('fair-scenarios.import_done', $made) . ($bad ? "\n" . implode("\n", array_slice($bad, 0, 20)) : ''), !$bad);

        default:
            $go('');
    }
}
