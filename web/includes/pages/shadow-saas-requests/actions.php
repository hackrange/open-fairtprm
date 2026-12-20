<?php
// shadow-saas-requests.php: POST handlers (CSRF checked, managers only): send, resend, approve, deny, onboard and
// delete requests. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas-requests.invalid_request');
    } elseif (!$canManage) {
        http_response_code(403);
        die(e(t('shadow-saas.access_denied')));
    } elseif ($srAction === 'send_request') {
        $srForm = [
            'ss'       => (int)($_POST['shadow_saas_id'] ?? 0),
            'app_name' => trim((string)($_POST['app_name'] ?? '')),
            'domain'   => trim((string)($_POST['app_domain'] ?? '')),
            'emails'   => (string)($_POST['recipients'] ?? ''),
            'message'  => (string)($_POST['message'] ?? ''),
        ];
        $parsed = ShadowSaasRequestService::parseEmails($srForm['emails']);
        $app = null;
        if ($srForm['ss'] > 0) {
            $app = $svc->appFromShadowRow($srForm['ss']);
        } elseif ($srForm['app_name'] !== '') {
            // A typed name that matches a Shadow SaaS app links the request to it.
            $match = $db->fetchOne("SELECT id FROM shadow_saas WHERE vendor_name = :n ORDER BY id LIMIT 1", [':n' => $srForm['app_name']]);
            $app = $match ? $svc->appFromShadowRow((int)$match['id'])
                : ['shadow_saas_id' => null, 'grip_saas_id' => null, 'app_name' => mb_substr($srForm['app_name'], 0, 500),
                   'app_domain' => $srForm['domain'] !== '' ? shadowSaasRequestDomain($srForm['domain']) : null];
        }
        if (!$usesFairTprm) {
            $error = t('shadow-saas-requests.method_is_grip');
        } elseif (!$app) {
            $error = t('shadow-saas-requests.app_required');
        } elseif ($parsed['invalid']) {
            $error = t('shadow-saas-requests.invalid_recipients', implode(', ', array_slice($parsed['invalid'], 0, 5)));
        } elseif (!$parsed['valid']) {
            $error = t('shadow-saas-requests.recipients_required');
        } elseif (count($parsed['valid']) > ShadowSaasRequestService::MAX_RECIPIENTS) {
            $error = t('shadow-saas-requests.too_many', ShadowSaasRequestService::MAX_RECIPIENTS);
        } else {
            $r = $svc->createRequests($app, $parsed['valid'], $srForm['message'], (int)$user['id']);
            $auth->audit($user['id'], 'shadow_saas_request_send', 'shadow_saas_requests', null, [
                'new' => ['app' => $app['app_name'], 'shadow_saas_id' => $app['shadow_saas_id'], 'recipients' => count($parsed['valid']),
                          'sent' => $r['sent'], 'failed' => $r['failed'], 'skipped' => $r['skipped'], 'error' => $r['error']],
            ]);
            if ($r['error'] === 'no_choices') {
                $error = t('shadow-saas-requests.no_choices');
            } elseif ($r['error'] !== null) {
                $error = t('shadow-saas-requests.send_failed');
            } else {
                $parts = [];
                if ($r['sent'])    $parts[] = t('shadow-saas-requests.sent_n', $r['sent']);
                if ($r['skipped']) $parts[] = t('shadow-saas-requests.skipped_n', $r['skipped']);
                if ($r['failed'])  $error = t('shadow-saas-requests.failed_n', $r['failed']);
                $success = implode(' ', $parts);
                $srForm = null;
            }
        }
    } elseif ($srAction === 'delete') {
        $rid = (int)($_POST['request_id'] ?? 0);
        if (!$isAdmin) {
            http_response_code(403);
            die(e(t('shadow-saas.access_denied')));
        }
        $gone = $svc->delete($rid);
        if (!$gone) {
            $error = t('shadow-saas-requests.not_found');
        } else {
            $auth->audit($user['id'], 'shadow_saas_request_delete', 'shadow_saas_requests', $rid, [
                'old' => array_intersect_key($gone, array_flip([
                    'app_name', 'app_domain', 'requester_email', 'status', 'choice_label', 'choice_kind', 'assessment_id', 'vendor_request_id',
                    'submitter_first_name', 'submitter_last_name', 'submitter_ip', 'attested_at', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_notes',
                ])),
            ]);
            $success = t('shadow-saas-requests.deleted', $gone['app_name']);
        }
    } elseif (in_array($srAction, ['resend', 'cancel', 'approve', 'deny', 'approve_onboard', 'onboard'], true)) {
        $rid = (int)($_POST['request_id'] ?? 0);
        $before = $svc->get($rid);
        if (!$before) {
            $error = t('shadow-saas-requests.not_found');
        } elseif ($srAction === 'resend') {
            if (!$usesFairTprm) {
                $error = t('shadow-saas-requests.method_is_grip');
            } elseif ($svc->resend($rid)) {
                $success = t('shadow-saas-requests.resent', $before['requester_email']);
            } else {
                $error = t('shadow-saas-requests.resend_failed');
            }
        } elseif ($srAction === 'onboard' || $srAction === 'approve_onboard') {
            $ok = $srAction === 'onboard' || $svc->decide($rid, 'approve', (string)($_POST['review_notes'] ?? ''), (int)$user['id']);
            $srOnboardedVid = $ok ? $svc->onboard($rid, (int)$user['id']) : null;
            if (!$ok) {
                $error = t('shadow-saas-requests.decide_failed');
            } elseif (!$srOnboardedVid) {
                $error = t('shadow-saas-requests.onboard_failed');
            }
        } elseif (($srReverse = ($srAction === 'approve' && $before['status'] === 'denied') || ($srAction === 'deny' && $before['status'] === 'approved'))
                  && trim((string)($_POST['review_notes'] ?? '')) === '') {
            $error = t('shadow-saas-requests.' . ($srAction === 'approve' ? 'reverse_reason_required' : 'reverse_approval_reason_required'));
        } elseif ($svc->decide($rid, $srAction, (string)($_POST['review_notes'] ?? ''), (int)$user['id'])) {
            $success = t('shadow-saas-requests.decided_' . ($srReverse ? ($srAction === 'approve' ? 'reverse' : 'reverse_deny') : $srAction));
        } else {
            $error = t('shadow-saas-requests.decide_failed');
        }
        if ($before) {
            $auth->audit($user['id'], 'shadow_saas_request_' . $srAction, 'shadow_saas_requests', $rid, [
                // The prior decision is kept here since a reversal overwrites it on the row.
                'old' => ['status' => $before['status'], 'reviewed_by' => $before['reviewed_by'], 'reviewed_at' => $before['reviewed_at'],
                          'notes' => $before['review_notes'] !== null ? mb_substr((string)$before['review_notes'], 0, 500) : null],
                'new' => ['ok' => $error === '', 'notes' => mb_substr((string)($_POST['review_notes'] ?? ''), 0, 500),
                          'vendor_onboarding_id' => $srOnboardedVid ?? null],
            ]);
        }
        // Onboarded: continue in the vendor's onboarding form.
        if (!empty($srOnboardedVid)) {
            header('Location: vendor-onboarding.php?id=' . (int)$srOnboardedVid);
            exit;
        }
        $_GET['id'] = $rid;
    }
}
