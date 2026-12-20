<?php
// grip-saas-users.php: POST: send a FairTPRM request, or a Grip justification request, for this app (rights checked,
// CSRF). Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_fairtprm_request') {
    if (!$canJustify || !$ssrFairTprm) {
        http_response_code(403);
        die(t('breach-alerts.access_denied'));
    }
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $justifyErr = t('grip-saas-users.justify_invalid_request');
    } else {
        $picked = array_values(array_unique(array_filter(array_map('strval', (array)($_POST['justify_users'] ?? [])), [GripService::class, 'isGripUuid'])));
        if (!$picked) {
            $justifyErr = t('grip-saas-users.justify_none_selected');
        } elseif (count($picked) > ShadowSaasRequestService::MAX_RECIPIENTS) {
            $justifyErr = t('grip-saas-users.justify_too_many', ShadowSaasRequestService::MAX_RECIPIENTS);
        } else {
            // Every picked id is re-checked against this app's roster; the address
            // and name come from the roster, never from the browser.
            $roster = [];
            foreach ($db->fetchAll("SELECT user_grip_id, mail, full_name, display_name FROM shadow_saas_grip_app_users WHERE grip_saas_id = :g", [':g' => $gripId]) as $r) {
                $r = $grip->decryptGripRow('shadow_saas_grip_app_users', $r);
                $roster[strtolower((string)$r['user_grip_id'])] = [(string)($r['mail'] ?? ''), trim((string)($r['full_name'] ?? '')) ?: trim((string)($r['display_name'] ?? ''))];
            }
            if (array_diff(array_map('strtolower', $picked), array_keys($roster)) && $useLive) {
                foreach ($grip->getUsersForApp($gripId) as $entry) {
                    $uid = strtolower((string)($entry['user']['id'] ?? ($entry['saasUser']['userId'] ?? '')));
                    if ($uid !== '' && !isset($roster[$uid])) $roster[$uid] = [(string)($entry['user']['mail'] ?? ''), trim((string)($entry['user']['fullName'] ?? ''))];
                }
            }
            $emails = []; $names = []; $skipped = 0;
            foreach ($picked as $uid) {
                [$mail, $name] = $roster[strtolower($uid)] ?? ['', ''];
                if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) { $skipped++; continue; }
                $emails[] = strtolower($mail);
                if ($name !== '') $names[strtolower($mail)] = $name;
            }
            $ssrSvc = new ShadowSaasRequestService($db);
            $res = $emails ? $ssrSvc->createRequests($ssrSvc->appFromGripId($gripId, $appName, $appDomain), $emails, (string)($_POST['message'] ?? ''), (int)$user['id'], $names)
                           : ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'error' => 'no_recipients'];
            $auth->audit($user['id'], 'shadow_saas_request_send', 'shadow_saas_requests', null, [
                'new' => ['grip_saas_id' => $gripId, 'sent' => $res['sent'], 'failed' => $res['failed'], 'already_open' => $res['skipped'], 'no_email' => $skipped, 'error' => $res['error']],
            ]);
            if ($res['error'] === 'no_choices') {
                $justifyErr = t('shadow-saas-requests.no_choices');
            } else {
                if ($res['sent'] > 0) $justifyMsg = t('grip-saas-users.ssr_sent', $res['sent']);
                if ($res['skipped'] > 0) $justifyMsg = trim(($justifyMsg ?? '') . ' ' . t('shadow-saas-requests.skipped_n', $res['skipped']));
                if ($res['failed'] > 0 || $skipped > 0) $justifyErr = t('grip-saas-users.justify_failed', $res['failed'] + $skipped);
            }
        }
    }
}
if (!$ssrFairTprm && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_justification') {
    if (!$canJustify) {
        http_response_code(403);
        die(t('breach-alerts.access_denied'));
    }
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $justifyErr = t('grip-saas-users.justify_invalid_request');
    } else {
        $platform = (string)($_POST['platform'] ?? '');
        $picked = array_values(array_unique(array_filter(array_map('strval', (array)($_POST['justify_users'] ?? [])), [GripService::class, 'isGripUuid'])));
        if (!in_array($platform, GripService::JUSTIFICATION_PLATFORMS, true)) {
            $justifyErr = t('grip-saas-users.justify_bad_platform');
        } elseif (!$picked) {
            $justifyErr = t('grip-saas-users.justify_none_selected');
        } elseif (count($picked) > 50) {
            $justifyErr = t('grip-saas-users.justify_too_many', 50);
        } else {
            // Roster lookup: the hydrated snapshot first, then (Live mode) Grip.
            $roster = [];
            foreach ($db->fetchAll("SELECT user_grip_id, mail FROM shadow_saas_grip_app_users WHERE grip_saas_id = :g", [':g' => $gripId]) as $r) {
                $r = $grip->decryptGripRow('shadow_saas_grip_app_users', $r);
                $roster[strtolower((string)$r['user_grip_id'])] = (string)($r['mail'] ?? '');
            }
            if (array_diff(array_map('strtolower', $picked), array_keys($roster)) && $useLive) {
                foreach ($grip->getUsersForApp($gripId) as $entry) {
                    $uid = strtolower((string)($entry['user']['id'] ?? ($entry['saasUser']['userId'] ?? '')));
                    if ($uid !== '' && !isset($roster[$uid])) $roster[$uid] = (string)($entry['user']['mail'] ?? '');
                }
            }
            $sent = 0; $failed = 0; $skipped = 0;
            foreach ($picked as $uid) {
                if (!array_key_exists(strtolower($uid), $roster)) { $skipped++; continue; }
                $r = $grip->sendJustification($gripId, $uid, $roster[strtolower($uid)], $platform, (int)$user['id']);
                if ($r['success']) $sent++; else $failed++;
                usleep(100000);
            }
            $auth->audit($user['id'], 'grip_justification_send', 'shadow_saas_grip_apps', null, [
                'new' => ['grip_saas_id' => $gripId, 'platform' => $platform, 'sent' => $sent, 'failed' => $failed, 'not_in_roster' => $skipped],
            ]);
            if ($sent > 0) $justifyMsg = t('grip-saas-users.justify_sent', $sent, $platform);
            if ($failed > 0 || $skipped > 0) $justifyErr = t('grip-saas-users.justify_failed', $failed + $skipped);
        }
    }
}
