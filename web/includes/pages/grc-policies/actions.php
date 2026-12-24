<?php
// grc-policies.php: POST handlers (CSRF checked): create, approve, publish, new version, retire, reinstate, delete,
// force delete, acknowledge, acknowledgment groups. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc_policies.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' && !$readOnly) {
            $title = trim($_POST['title'] ?? '');
            if ($title !== '') {
                $policyId = $policyService->createPolicy([
                    'title' => $title,
                    'description' => trim($_POST['description'] ?? ''),
                    'category' => in_array($_POST['category'] ?? '', GRCService::policyCategories(), true) ? $_POST['category'] : 'security',
                    'owner_user_id' => !empty($_POST['owner_user_id']) ? (int)$_POST['owner_user_id'] : (int)$user['id'],
                    'review_frequency_months' => max(1, min(60, (int)($_POST['review_frequency_months'] ?? 12))),
                    'requires_acknowledgment' => isset($_POST['requires_acknowledgment']) ? 1 : 0,
                    'acknowledgment_deadline_days' => (int)($_POST['acknowledgment_deadline_days'] ?? 30),
                    'ack_groups' => is_array($_POST['ack_groups'] ?? null) ? $_POST['ack_groups'] : [],
                    'content' => $_POST['content'] ?? '',
                ], (int)$user['id']);
                $msg = t('grc_policies.policy_created');
                $msgType = 'success';
                header('Location: grc-policies.php?view=' . $policyId . '&msg=created');
                exit;
            } else {
                $msg = t('grc_policies.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'update_details' && !$readOnly) {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            $field = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            $reason = $policyService->updateDetails($policyId, [
                'title' => $field('title'), 'description' => $field('description'), 'category' => $field('category'),
                'owner_user_id' => $field('owner_user_id'), 'review_frequency_months' => $field('review_frequency_months'),
            ]);
            if ($reason === '') {
                $auth->audit((int)$user['id'], 'grc_policy_details', 'grc_policies', $policyId, ['review_frequency_months' => (int)$field('review_frequency_months')]);
                header('Location: grc-policies.php?view=' . $policyId . '&msg=details_saved');
                exit;
            }
            $msg = t($reason === 'title' ? 'grc_policies.title_required' : 'grc_policies.details_error_' . $reason);
            $msgType = 'danger';
        } elseif ($action === 'new_version' && !$readOnly) {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            $content = $_POST['content'] ?? '';
            $changeSummary = trim($_POST['change_summary'] ?? 'Updated policy content');
            if ($policyId > 0) {
                $policyService->createVersion($policyId, $content, $changeSummary, (int)$user['id']);
                $msg = t('grc_policies.version_created');
                $msgType = 'success';
            }
        } elseif ($action === 'approve' && !$readOnly) {
            $versionId = (int)($_POST['version_id'] ?? 0);
            if ($versionId > 0) {
                $policyService->approveVersion($versionId, (int)$user['id']);
                $msg = t('grc_policies.version_approved');
                $msgType = 'success';
            }
        } elseif ($action === 'publish' && !$readOnly) {
            $versionId = (int)($_POST['version_id'] ?? 0);
            if ($versionId > 0) {
                $policyService->publishVersion($versionId);
                $msg = t('grc_policies.version_published');
                $msgType = 'success';
            }
        } elseif ($action === 'delete' && !$readOnly) {
            // The button is only drawn for deletable policies, but drawn-or-not is
            // not a control -- deletePolicy() re-checks is_system and the
            // acknowledgment count against the database before removing anything.
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if ($policyId > 0) {
                $reason = $policyService->deletePolicy($policyId);
                if ($reason === '') {
                    header('Location: grc-policies.php?msg=deleted');
                    exit;
                }
                $msg = t('grc_policies.delete_blocked_' . $reason);
                $msgType = 'danger';
            }
        } elseif ($action === 'set_ack_groups' && !$readOnly) {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if ($policyId > 0) {
                $groups = $_POST['ack_groups'] ?? [];
                // setAckGroups validates every id against acl_groups itself, so a
                // hand-edited checkbox value cannot address a policy to a group
                // that does not exist or has been deactivated.
                $reason = $policyService->setAckGroups($policyId, is_array($groups) ? $groups : []);
                if ($reason === '') {
                    $msg = t('grc_policies.audience_saved');
                    $msgType = 'success';
                } else {
                    $msg = t('grc_policies.retire_blocked_' . $reason);
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'retire' && !$readOnly) {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if ($policyId > 0) {
                $reason = $policyService->retirePolicy($policyId);
                if ($reason === '') {
                    $msg = t('grc_policies.policy_retired');
                    $msgType = 'success';
                } else {
                    $msg = t('grc_policies.retire_blocked_' . $reason);
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'reinstate' && !$readOnly) {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if ($policyId > 0) {
                $reason = $policyService->reinstatePolicy($policyId);
                if ($reason === '') {
                    $msg = t('grc_policies.policy_reinstated');
                    $msgType = 'success';
                } else {
                    $msg = t('grc_policies.retire_blocked_' . $reason);
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'force_delete') {
            // Administrators only -- cyber_grc can run the whole policy
            // lifecycle but cannot destroy signed attestations. The explicit
            // confirm_force field means a replayed plain delete POST can never
            // escalate into this branch by accident.
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if (!$isAdmin) {
                $msg = t('grc_policies.force_delete_blocked_not_admin');
                $msgType = 'danger';
            } elseif (($_POST['confirm_force'] ?? '') !== '1') {
                $msg = t('grc_policies.force_delete_blocked_unconfirmed');
                $msgType = 'danger';
            } elseif ($policyId > 0) {
                $reason = $policyService->forceDeletePolicy(
                    $policyId,
                    (int)$user['id'],
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                );
                if ($reason === '') {
                    header('Location: grc-policies.php?msg=force_deleted');
                    exit;
                }
                $msg = t('grc_policies.force_delete_blocked_' . $reason);
                $msgType = 'danger';
            }
        } elseif ($action === 'acknowledge') {
            $policyId = (int)($_POST['policy_id'] ?? 0);
            if ($policyId > 0) {
                $policyService->acknowledgePolicy(
                    $policyId,
                    (int)$user['id'],
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                );
                $msg = t('grc_policies.policy_acknowledged');
                $msgType = 'success';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}
