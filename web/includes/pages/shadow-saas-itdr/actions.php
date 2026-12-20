<?php
// shadow-saas-itdr.php: POST handlers (CSRF checked, managers only): refresh threats from Grip, waive a threat and
// revoke the waiver. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas-posture.invalid_request');
    } elseif (!$canManage) {
        http_response_code(403);
        $error = t('shadow-saas.access_denied');
    } elseif (($_POST['action'] ?? '') === 'refresh_threats' && $gripEnabled) {
        try {
            $n = $grip->syncThreats();
            $auth->audit($user['id'], 'shadow_saas_itdr_refresh', 'shadow_saas_grip_threats', null, ['new' => ['threats' => $n]]);
            $success = t('shadow-saas-itdr.refreshed', $n);
        } catch (Throwable $e) {
            error_log('ITDR refresh failed: ' . $e->getMessage());
            $error = t('shadow-saas-itdr.refresh_failed');
        }
    } elseif (($_POST['action'] ?? '') === 'waive_threat' && $gripEnabled) {
        $aid = (string)($_POST['alert_id'] ?? '');
        $in = GripService::validateWaiverInput((string)($_POST['justification'] ?? ''), (string)($_POST['expires_at'] ?? ''));
        $thr = $aid !== '' ? $db->fetchOne("SELECT alert_id, alert_name FROM shadow_saas_grip_threats WHERE alert_id = :a", [':a' => $aid]) : null;
        if (!$thr) {
            $error = t('shadow-saas-itdr.not_found');
        } elseif (isset($in['error'])) {
            $error = t('shadow-saas-waiver.' . $in['error'], GripService::WAIVER_JUSTIFICATION_MIN);
        } else {
            $added = $grip->addWaivers('threat', (string)$thr['alert_id'], [['key' => '', 'label' => (string)($thr['alert_name'] ?? '')]], $in['justification'], $in['expires'], (int)$user['id']);
            $auth->audit($user['id'], 'shadow_saas_itdr_waive', 'shadow_saas_grip_threats', null, ['new' => [
                'alert_id' => $thr['alert_id'], 'waived' => $added, 'expires_at' => $in['expires'], 'justification' => $in['justification'],
            ]]);
            $success = $added ? t('shadow-saas-waiver.threat_waived', (string)$thr['alert_id']) : t('shadow-saas-waiver.already_waived');
        }
    } elseif (($_POST['action'] ?? '') === 'revoke_waiver' && $gripEnabled) {
        $row = $grip->revokeWaiver((int)($_POST['waiver_id'] ?? 0), (int)$user['id'], (string)($_POST['revoke_reason'] ?? ''), 'threat');
        if (!$row || $row['kind'] !== 'threat') {
            $error = t('shadow-saas-waiver.not_found');
        } else {
            $auth->audit($user['id'], 'shadow_saas_itdr_waiver_revoke', 'shadow_saas_grip_threats', null, ['new' => ['waiver_id' => (int)$row['id'], 'alert_id' => $row['subject_id']]]);
            $success = t('shadow-saas-waiver.revoked');
        }
    }
}
