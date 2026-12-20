<?php
// shadow-saas-posture.php: POST actions: refresh from Grip, waivers and waiver requests. Included in place; runs in the
// page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas-posture.invalid_request');
    } elseif (($_POST['action'] ?? '') === 'request_waiver' && $gripEnabled && $canRequest) {
        // A Posture Management member asks for findings of one of THEIR tenants'
        // checks to be waived. Scope and keys are re-checked server-side.
        $wUuid = (string)($_POST['check_uuid'] ?? '');
        $in = GripService::validateWaiverInput((string)($_POST['justification'] ?? ''), (string)($_POST['expires_at'] ?? ''));
        $keys = array_values(array_unique(array_filter(array_map('strval', (array)($_POST['finding_keys'] ?? [])), fn($k) => preg_match('/^[0-9a-f]{64}$/', $k))));
        $chk = $checkInScope($wUuid);
        if (!$chk) {
            $error = t('shadow-saas-posture.check_not_found');
        } elseif (isset($in['error'])) {
            $error = t('shadow-saas-waiver.' . $in['error'], GripService::WAIVER_JUSTIFICATION_MIN);
        } elseif (!$keys) {
            $error = t('shadow-saas-waiver.none_selected');
        } elseif (count($keys) > 200) {
            $error = t('shadow-saas-waiver.too_many', 200);
        } elseif (($ents = $currentFindingEntities($grip, $wUuid, $keys)) === null) {
            $error = t('shadow-saas-posture.findings_failed');
        } else {
            $added = $ents ? $grip->addPostureWaiverRequests($wUuid, $ents, $in['justification'], $in['expires'], (int)$user['id']) : 0;
            $mailed = $added ? $grip->notifyPostureWaiverRequested($chk, $added, $in['justification'], $in['expires'], $user) : 0;
            $auth->audit($user['id'], 'shadow_saas_posture_waiver_request', 'shadow_saas_posture_waiver_requests', null, ['new' => [
                'check_uuid' => $wUuid, 'posture_check_id' => $chk['posture_check_id'], 'tenant' => $chk['tenant_name'], 'requested' => $added,
                'not_current' => count($keys) - count($ents), 'expires_at' => $in['expires'], 'justification' => $in['justification'],
                'approvers_emailed' => $mailed,
            ]]);
            $success = t('shadow-saas-waiver.requested', $added);
            if (count($ents) < count($keys)) $error = t('shadow-saas-waiver.stale', count($keys) - count($ents));
        }
    } elseif (($_POST['action'] ?? '') === 'withdraw_waiver_request' && $gripEnabled && $canRequest) {
        // Only the requester, only while pending.
        $rid = (int)($_POST['request_id'] ?? 0);
        $mine = $grip->postureWaiverRequests(['id' => $rid, 'status' => 'pending', 'requested_by' => (int)$user['id']], 1)[0] ?? null;
        $res = $mine ? $grip->decidePostureWaiverRequest($rid, 'withdraw', (int)$user['id']) : ['ok' => false];
        if (empty($res['ok'])) {
            $error = t('shadow-saas-waiver.request_not_found');
        } else {
            $auth->audit($user['id'], 'shadow_saas_posture_waiver_request_withdraw', 'shadow_saas_posture_waiver_requests', $rid, ['new' => ['check_uuid' => $mine['check_uuid']]]);
            $success = t('shadow-saas-waiver.request_withdrawn');
        }
    } elseif (in_array(($_POST['action'] ?? ''), ['approve_waiver_request', 'reject_waiver_request'], true) && $gripEnabled && $canApprove) {
        // posture.waiver_approve (admin / cyber_tprm always). The request's check
        // must be inside the approver's own tenant scope.
        $rid = (int)($_POST['request_id'] ?? 0);
        $decision = $_POST['action'] === 'approve_waiver_request' ? 'approve' : 'reject';
        $pend = $grip->postureWaiverRequests(['id' => $rid, 'status' => 'pending'], 1)[0] ?? null;
        $res = ($pend && $checkInScope((string)$pend['check_uuid']))
            ? $grip->decidePostureWaiverRequest($rid, $decision, (int)$user['id'], (string)($_POST['decision_note'] ?? ''))
            : ['ok' => false, 'error' => 'request_not_found'];
        if (empty($res['ok'])) {
            $ek = (string)($res['error'] ?? 'request_not_found');
            $error = $ek === 'findings_failed' ? t('shadow-saas-posture.findings_failed') : t('shadow-saas-waiver.' . $ek, GripService::WAIVER_JUSTIFICATION_MIN);
        } else {
            $note = trim((string)($_POST['decision_note'] ?? ''));
            $mailed = $grip->notifyPostureWaiverDecided($res['request'], $res['status'], (string)($user['full_name'] ?? ''), $note !== '' ? $note : null);
            $auth->audit($user['id'], 'shadow_saas_posture_waiver_request_' . ($decision === 'approve' ? 'approve' : 'reject'), 'shadow_saas_posture_waiver_requests', $rid, ['new' => [
                'check_uuid' => $res['request']['check_uuid'], 'status' => $res['status'],
                'requested_by' => (int)($res['request']['requested_by'] ?? 0), 'decision_note' => $note, 'requester_emailed' => $mailed,
            ]]);
            $success = t('shadow-saas-waiver.request_' . $res['status']);
        }
    } elseif (!$canManage) {
        http_response_code(403);
        $error = t('shadow-saas.access_denied');
    } elseif (($_POST['action'] ?? '') === 'refresh_posture' && $gripEnabled) {
        try {
            $n = $grip->syncPostureChecks();
            $grip->refreshPostureWaiverCoverage();
            $auth->audit($user['id'], 'shadow_saas_posture_refresh', 'shadow_saas_grip_posture_checks', null, ['new' => ['checks' => $n]]);
            $success = t('shadow-saas-posture.refreshed', $n);
        } catch (Throwable $e) {
            error_log('Posture refresh failed: ' . $e->getMessage());
            $error = t('shadow-saas-posture.refresh_failed');
        }
    } elseif (($_POST['action'] ?? '') === 'waive_findings' && $gripEnabled) {
        // Waive selected findings of one check. The posted keys are only a UI
        // hint: each must match a finding Grip currently returns for this check.
        $wUuid = (string)($_POST['check_uuid'] ?? '');
        $in = GripService::validateWaiverInput((string)($_POST['justification'] ?? ''), (string)($_POST['expires_at'] ?? ''));
        $keys = array_values(array_unique(array_filter(array_map('strval', (array)($_POST['finding_keys'] ?? [])), fn($k) => preg_match('/^[0-9a-f]{64}$/', $k))));
        $chk = preg_match('/^[0-9a-f-]{36}$/i', $wUuid) ? $db->fetchOne("SELECT uuid, posture_check_id FROM shadow_saas_grip_posture_checks WHERE uuid = :u", [':u' => $wUuid]) : null;
        if (!$chk) {
            $error = t('shadow-saas-posture.check_not_found');
        } elseif (isset($in['error'])) {
            $error = t('shadow-saas-waiver.' . $in['error'], GripService::WAIVER_JUSTIFICATION_MIN);
        } elseif (!$keys) {
            $error = t('shadow-saas-waiver.none_selected');
        } elseif (count($keys) > 200) {
            $error = t('shadow-saas-waiver.too_many', 200);
        } elseif (($live = $grip->getAllPostureFindings($wUuid)) === null) {
            $error = t('shadow-saas-posture.findings_failed');
        } else {
            $byKey = [];
            foreach ($live as $f) $byKey[GripService::findingKey($f)] = $f;
            $ents = [];
            foreach ($keys as $k) {
                if (!isset($byKey[$k])) continue;
                $f = $byKey[$k];
                $ents[] = ['key' => $k, 'label' => (string)($f['displayName'] ?? ($f['entityIdentifier'] ?? ''))];
            }
            $added = $ents ? $grip->addWaivers('posture', $wUuid, $ents, $in['justification'], $in['expires'], (int)$user['id']) : 0;
            $grip->refreshPostureWaiverCoverage($wUuid);
            $auth->audit($user['id'], 'shadow_saas_posture_waive', 'shadow_saas_grip_posture_checks', null, ['new' => [
                'check_uuid' => $wUuid, 'posture_check_id' => $chk['posture_check_id'], 'waived' => $added,
                'not_current' => count($keys) - count($ents), 'expires_at' => $in['expires'], 'justification' => $in['justification'],
            ]]);
            $success = t('shadow-saas-waiver.waived', $added);
            if (count($ents) < count($keys)) $error = t('shadow-saas-waiver.stale', count($keys) - count($ents));
        }
    } elseif (($_POST['action'] ?? '') === 'revoke_waiver' && $gripEnabled) {
        $row = $grip->revokeWaiver((int)($_POST['waiver_id'] ?? 0), (int)$user['id'], (string)($_POST['revoke_reason'] ?? ''), 'posture');
        if (!$row || $row['kind'] !== 'posture') {
            $error = t('shadow-saas-waiver.not_found');
        } else {
            $grip->refreshPostureWaiverCoverage((string)$row['subject_id']);
            $auth->audit($user['id'], 'shadow_saas_posture_waiver_revoke', 'shadow_saas_grip_posture_checks', null, ['new' => ['waiver_id' => (int)$row['id'], 'check_uuid' => $row['subject_id']]]);
            $success = t('shadow-saas-waiver.revoked');
        }
    }
}
$csrfToken = $security->generateCSRFToken();

// ---------------------------------------------------------------------------
