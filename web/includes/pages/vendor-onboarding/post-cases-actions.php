<?php
// vendor-onboarding: form handlers: case replies, status, reassignment, notes, action plan items and notes.
// ============================================================
// CASE REPLY HANDLER
// Adds a threaded reply to an existing case.
// ============================================================
// SECURITY (IDOR): match the UI policy ($canAddNotes) -- procurement-only users may
// not write case replies/notes/status/reassignment even via a direct POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reply']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $parentCaseId = intval($_POST['parent_case_id'] ?? 0);
        $replyDescription = trim($security->cleanInput($_POST['reply_description'] ?? ''));

        if (empty($replyDescription)) {
            $error = t('vendor-onboarding.err_reply_text_required');
        } elseif ($parentCaseId <= 0) {
            $error = t('vendor-onboarding.err_invalid_parent_case');
        } else {
            try {
                // Verify parent exists and belongs to this vendor
                $parentCase = $db->fetchOne(
                    "SELECT * FROM cyber_todo_activities WHERE id = :id AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (parent_id IS NULL OR parent_id = 0)",
                    [':id' => $parentCaseId, ':rid' => $requestId]
                );
                if ($parentCase) {
                    $db->insert('cyber_todo_activities', [
                        'parent_id' => $parentCaseId,
                        'todo_type' => 'custom',
                        'reference_type' => $parentCase['reference_type'],
                        'reference_id' => $parentCase['reference_id'],
                        'activity_type' => 'note',
                        'title' => null,
                        'description' => $replyDescription,
                        'status' => 'open',
                        'created_by' => $user['id']
                    ]);
                    $auth->audit($user['id'], 'case_reply', 'cyber_todo_activities', $parentCaseId, [
                        'new' => ['parent_case_id' => $parentCaseId, 'vendor_request_id' => $requestId]
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes&success_note=1');
                } else {
                    $error = t('vendor-onboarding.err_parent_case_not_found');
                }
            } catch (Exception $e) {
                error_log('Add reply error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_add_reply_failed');
            }
        }
    }
}

// ============================================================
// CASE STATUS TOGGLE HANDLER
// Toggles a case between open and closed.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_case_status']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $toggleCaseId = intval($_POST['case_id'] ?? 0);
        if ($toggleCaseId > 0) {
            try {
                $caseRow = $db->fetchOne(
                    "SELECT id, status FROM cyber_todo_activities WHERE id = :id AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (parent_id IS NULL OR parent_id = 0)",
                    [':id' => $toggleCaseId, ':rid' => $requestId]
                );
                if ($caseRow) {
                    $oldStatus = $caseRow['status'];
                    if ($caseRow['status'] === 'closed') {
                        $db->query(
                            "UPDATE cyber_todo_activities SET status = 'open', closed_at = NULL, closed_by = NULL, updated_at = NOW() WHERE id = :id",
                            [':id' => $toggleCaseId]
                        );
                        $newStatus = 'open';
                    } else {
                        $db->query(
                            "UPDATE cyber_todo_activities SET status = 'closed', closed_at = NOW(), closed_by = :uid, updated_at = NOW() WHERE id = :id",
                            [':uid' => $user['id'], ':id' => $toggleCaseId]
                        );
                        $newStatus = 'closed';
                    }
                    $auth->audit($user['id'], 'case_toggle_status', 'cyber_todo_activities', $toggleCaseId, [
                        'old' => ['status' => $oldStatus],
                        'new' => ['status' => $newStatus, 'vendor_request_id' => $requestId]
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                }
            } catch (Exception $e) {
                error_log('Toggle case status error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_update_case_status_failed');
            }
        }
    }
}

// ============================================================
// CASE REASSIGNMENT HANDLER
// Reassigns an existing case to a different user.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reassign_case']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $reassignCaseId = intval($_POST['reassign_case_id'] ?? 0);
        $reassignToUserId = intval($_POST['reassign_case_user_id'] ?? 0);

        if ($reassignCaseId <= 0 || $reassignToUserId <= 0) {
            $error = t('vendor-onboarding.err_select_valid_user_case');
        } else {
            // Validate assignee belongs to an allowed group
            $validAssignee = false;
            try {
                $assigneeGroups = $acl->getUserGroups($reassignToUserId);
                $allowedList = array_filter(array_map('trim', explode(',', $allowedNoteGroups)));
                foreach ($assigneeGroups as $groupName) {
                    if (in_array($groupName, $allowedList)) {
                        $validAssignee = true;
                        break;
                    }
                }
            } catch (Exception $e) {}

            if (!$validAssignee) {
                $error = t('vendor-onboarding.err_user_not_allowed_group');
            } else {
                try {
                    $caseRow = $db->fetchOne(
                        "SELECT id, assigned_to FROM cyber_todo_activities WHERE id = :id AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (parent_id IS NULL OR parent_id = 0)",
                        [':id' => $reassignCaseId, ':rid' => $requestId]
                    );
                    if ($caseRow) {
                        $db->query(
                            "UPDATE cyber_todo_activities SET assigned_to = :uid, updated_at = NOW() WHERE id = :id",
                            [':uid' => $reassignToUserId, ':id' => $reassignCaseId]
                        );
                        $auth->audit($user['id'], 'case_reassign', 'cyber_todo_activities', $reassignCaseId, [
                            'old' => ['assigned_to' => $caseRow['assigned_to']],
                            'new' => ['assigned_to' => $reassignToUserId, 'vendor_request_id' => $requestId]
                        ]);
                        redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                    } else {
                        $error = t('vendor-onboarding.err_case_not_found');
                    }
                } catch (Exception $e) {
                    error_log('Case reassignment error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_reassign_case_failed');
                }
            }
        }
    }
}

// ============================================================
// CASE NOTE HANDLER
// Adds a note to the vendor via cyber_todo_activities table.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $noteTitle = trim($security->cleanInput($_POST['note_title'] ?? ''));
        $noteDescription = trim($security->cleanInput($_POST['note_description'] ?? ''));
        $noteDueDate = trim($security->cleanInput($_POST['note_due_date'] ?? ''));
        $noteAssignedTo = intval($_POST['note_assigned_to'] ?? 0);

        // Validate assignee belongs to an allowed group
        if ($noteAssignedTo > 0) {
            $validAssignee = false;
            try {
                $assigneeGroups = $acl->getUserGroups($noteAssignedTo);
                $allowedList = array_filter(array_map('trim', explode(',', $allowedNoteGroups)));
                foreach ($assigneeGroups as $groupName) {
                    if (in_array($groupName, $allowedList)) {
                        $validAssignee = true;
                        break;
                    }
                }
            } catch (Exception $e) {}
            if (!$validAssignee) {
                $noteAssignedTo = 0;
            }
        }

        if (empty($noteTitle)) {
            $error = t('vendor-onboarding.err_note_title_required');
        } else {
            try {
                $insertData = [
                    'todo_type' => 'custom',
                    'reference_type' => 'vendor_onboarding_requests',
                    'reference_id' => $requestId,
                    'activity_type' => 'note',
                    'title' => $noteTitle,
                    'description' => $noteDescription,
                    'status' => 'open',
                    'created_by' => $user['id']
                ];
                if (!empty($noteDueDate)) {
                    $insertData['due_date'] = $noteDueDate;
                }
                if ($noteAssignedTo > 0) {
                    $insertData['assigned_to'] = $noteAssignedTo;
                }
                $db->insert('cyber_todo_activities', $insertData);
                $auth->audit($user['id'], 'case_add_note', 'cyber_todo_activities', $requestId, [
                    'new' => ['title' => $noteTitle, 'assigned_to' => $noteAssignedTo ?: null, 'vendor_request_id' => $requestId]
                ]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes&success_note=1');
            } catch (Exception $e) {
                error_log('Add note error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_add_note_failed');
            }
        }
    }
}

// ============================================================
// ACTION PLAN HANDLERS (Vendor Remediation Schedule)
// Create / cancel / delete per-vendor scheduled actions. Restricted to
// admin and cyber_tprm. The "Vendor Remediation Schedule" cron later fires
// any pending action whose scheduled_date has arrived.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_scheduled_action']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $saAction = trim($_POST['sa_action'] ?? '');
        $saDate = trim($security->cleanInput($_POST['sa_date'] ?? ''));
        $saDescription = trim($security->cleanInput($_POST['sa_description'] ?? ''));
        $saTemplateId = intval($_POST['sa_assessment_template_id'] ?? 0);
        $saNotify = !empty($_POST['sa_notify']) ? 1 : 0;
        $saNotifyEmails = sanitizeNotifyEmails($_POST['sa_notify_emails'] ?? '');

        // Assignees must be cyber_tprm members. Validate each id against the group.
        $saAssignees = [];
        $rawAssignees = $_POST['sa_assignees'] ?? [];
        if (is_array($rawAssignees) && !empty($rawAssignees)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $rawAssignees), function ($v) { return $v > 0; })));
            if (!empty($ids)) {
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $valid = $db->fetchAll(
                    "SELECT DISTINCT u.id FROM users u
                     JOIN user_acl_groups ug ON ug.user_id = u.id
                     JOIN acl_groups g ON g.id = ug.group_id
                     WHERE g.group_name = 'cyber_tprm' AND u.id IN ($ph)",
                    $ids
                );
                foreach ($valid as $v) { $saAssignees[] = (int)$v['id']; }
            }
        }

        $validActions = ['contact_vendor', 'contact_stakeholder', 'send_assessment', 'force_annual_review'];
        $dateOk = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $saDate) && strtotime($saDate) !== false;

        if (!in_array($saAction, $validActions, true)) {
            $error = t('vendor-onboarding.err_choose_valid_action');
        } elseif (!$dateOk) {
            $error = t('vendor-onboarding.err_choose_valid_date');
        } elseif ($saDescription === '') {
            $error = t('vendor-onboarding.err_description_required');
        } elseif ($saAction === 'send_assessment') {
            // The template must exist and be an active Vendor Assessment.
            $tpl = $db->fetchOne(
                "SELECT id FROM assessment_templates WHERE id = :id AND category = 'vendor_assessment' AND is_active = 1",
                [':id' => $saTemplateId]
            );
            if (!$tpl) {
                $error = t('vendor-onboarding.err_select_valid_assessment');
            }
        }

        if (empty($error)) {
            try {
                $db->insert('vendor_scheduled_actions', [
                    'request_id' => $requestId,
                    'action' => $saAction,
                    'assessment_template_id' => ($saAction === 'send_assessment' && $saTemplateId > 0) ? $saTemplateId : null,
                    'scheduled_date' => $saDate,
                    'description' => $saDescription,
                    'assignees' => !empty($saAssignees) ? json_encode($saAssignees) : null,
                    'notify_assignees' => $saNotify,
                    'notify_emails' => $saNotifyEmails !== '' ? $saNotifyEmails : null,
                    'status' => 'pending',
                    'created_by' => $user['id'],
                ]);
                $auth->audit($user['id'], 'scheduled_action_create', 'vendor_scheduled_actions', $requestId, [
                    'new' => ['action' => $saAction, 'scheduled_date' => $saDate, 'assessment_template_id' => $saTemplateId ?: null, 'assignees' => $saAssignees, 'notify_assignees' => $saNotify, 'vendor_request_id' => $requestId]
                ]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&success_action=1');
            } catch (Exception $e) {
                error_log('Create scheduled action error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_create_scheduled_action_failed');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_scheduled_action']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        if ($saId > 0) {
            try {
                // Only a still-pending action belonging to THIS vendor can be cancelled.
                $db->query(
                    "UPDATE vendor_scheduled_actions SET status = 'cancelled', updated_at = NOW()
                     WHERE id = :id AND request_id = :rid AND status = 'pending'",
                    [':id' => $saId, ':rid' => $requestId]
                );
                $auth->audit($user['id'], 'scheduled_action_cancel', 'vendor_scheduled_actions', $saId, [
                    'new' => ['status' => 'cancelled', 'vendor_request_id' => $requestId]
                ]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&success_action=2');
            } catch (Exception $e) {
                error_log('Cancel scheduled action error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_cancel_scheduled_action_failed');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_scheduled_action']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        if ($saId > 0) {
            try {
                // Vendor scope is enforced in the WHERE clause as defense in depth.
                $db->query(
                    "DELETE FROM vendor_scheduled_actions WHERE id = :id AND request_id = :rid",
                    [':id' => $saId, ':rid' => $requestId]
                );
                $auth->audit($user['id'], 'scheduled_action_delete', 'vendor_scheduled_actions', $saId, [
                    'new' => ['vendor_request_id' => $requestId]
                ]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&success_action=3');
            } catch (Exception $e) {
                error_log('Delete scheduled action error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_delete_scheduled_action_failed');
            }
        }
    }
}

// Edit a scheduled action. Status is always editable; the schedule fields are
// only editable while the action has not yet fired (executed_at IS NULL).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_scheduled_action']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        $row = $saId > 0 ? $db->fetchOne("SELECT * FROM vendor_scheduled_actions WHERE id = :id AND request_id = :rid", [':id' => $saId, ':rid' => $requestId]) : null;
        if (!$row) {
            $error = t('vendor-onboarding.err_scheduled_action_not_found');
        } else {
            $validStatuses = ['pending', 'in_progress', 'problem', 'completed', 'cancelled'];
            $newStatus = in_array(($_POST['sa_status'] ?? ''), $validStatuses, true) ? $_POST['sa_status'] : $row['status'];

            $update = ['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')];
            $auditNew = ['status' => $newStatus];

            // Schedule fields are only editable before the action fires.
            if (empty($row['executed_at']) && isset($_POST['sa_action'])) {
                $eAction = trim($_POST['sa_action'] ?? '');
                $eDate = trim($security->cleanInput($_POST['sa_date'] ?? ''));
                $eDescription = trim($security->cleanInput($_POST['sa_description'] ?? ''));
                $eTemplateId = intval($_POST['sa_assessment_template_id'] ?? 0);
                $eNotify = !empty($_POST['sa_notify']) ? 1 : 0;
                $eNotifyEmails = sanitizeNotifyEmails($_POST['sa_notify_emails'] ?? '');
                $validActions = ['contact_vendor', 'contact_stakeholder', 'send_assessment', 'force_annual_review'];
                $dateOk = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $eDate) && strtotime($eDate) !== false;

                // Validate assignees against cyber_tprm membership.
                $eAssignees = [];
                $rawA = $_POST['sa_assignees'] ?? [];
                if (is_array($rawA) && !empty($rawA)) {
                    $ids = array_values(array_unique(array_filter(array_map('intval', $rawA), function ($v) { return $v > 0; })));
                    if (!empty($ids)) {
                        $ph = implode(',', array_fill(0, count($ids), '?'));
                        $valid = $db->fetchAll(
                            "SELECT DISTINCT u.id FROM users u
                             JOIN user_acl_groups ug ON ug.user_id = u.id
                             JOIN acl_groups g ON g.id = ug.group_id
                             WHERE g.group_name = 'cyber_tprm' AND u.id IN ($ph)",
                            $ids
                        );
                        foreach ($valid as $v) { $eAssignees[] = (int)$v['id']; }
                    }
                }

                if (!in_array($eAction, $validActions, true)) {
                    $error = t('vendor-onboarding.err_choose_valid_action');
                } elseif (!$dateOk) {
                    $error = t('vendor-onboarding.err_choose_valid_date');
                } elseif ($eDescription === '') {
                    $error = t('vendor-onboarding.err_description_required');
                } elseif ($eAction === 'send_assessment') {
                    $tpl = $db->fetchOne("SELECT id FROM assessment_templates WHERE id = :id AND category = 'vendor_assessment' AND is_active = 1", [':id' => $eTemplateId]);
                    if (!$tpl) { $error = 'Please select a valid Vendor Assessment.'; }
                }

                if (empty($error)) {
                    $update['action'] = $eAction;
                    $update['assessment_template_id'] = ($eAction === 'send_assessment' && $eTemplateId > 0) ? $eTemplateId : null;
                    $update['scheduled_date'] = $eDate;
                    $update['description'] = $eDescription;
                    $update['assignees'] = !empty($eAssignees) ? json_encode($eAssignees) : null;
                    $update['notify_assignees'] = $eNotify;
                    $update['notify_emails'] = $eNotifyEmails !== '' ? $eNotifyEmails : null;
                    $auditNew = array_merge($auditNew, ['action' => $eAction, 'scheduled_date' => $eDate, 'assignees' => $eAssignees, 'notify_assignees' => $eNotify]);
                }
            }

            if (empty($error)) {
                try {
                    $db->update('vendor_scheduled_actions', $update, 'id = :id AND request_id = :rid', [':id' => $saId, ':rid' => $requestId]);
                    $auth->audit($user['id'], 'scheduled_action_edit', 'vendor_scheduled_actions', $saId, ['new' => $auditNew]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&action_id=' . $saId . '&success_action=4');
                } catch (Exception $e) {
                    error_log('Edit scheduled action error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_update_scheduled_action_failed');
                }
            }
        }
    }
}

// Add a status note to a scheduled action (stored as a cyber_todo_activities row
// keyed to the action, mirroring the case-note model).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_scheduled_action_note']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        $noteText = trim($security->cleanInput($_POST['sa_note'] ?? ''));
        $row = $saId > 0 ? $db->fetchOne("SELECT id FROM vendor_scheduled_actions WHERE id = :id AND request_id = :rid", [':id' => $saId, ':rid' => $requestId]) : null;
        if (!$row) {
            $error = t('vendor-onboarding.err_scheduled_action_not_found');
        } elseif ($noteText === '') {
            $error = t('vendor-onboarding.err_enter_note');
        } else {
            try {
                $db->insert('cyber_todo_activities', [
                    'todo_type' => 'custom',
                    'reference_type' => 'vendor_scheduled_actions',
                    'reference_id' => $saId,
                    'activity_type' => 'note',
                    'description' => $noteText,
                    'status' => 'open',
                    'created_by' => $user['id'],
                ]);
                $auth->audit($user['id'], 'scheduled_action_add_note', 'vendor_scheduled_actions', $saId, ['new' => ['vendor_request_id' => $requestId]]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&action_id=' . $saId . '&success_action=5');
            } catch (Exception $e) {
                error_log('Add scheduled action note error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_add_the_note_failed');
            }
        }
    }
}

// Edit / delete a status note on a scheduled action. Allowed for the note's
// author or an administrator. The note must belong to a scheduled action of THIS
// vendor (joined via vendor_scheduled_actions.request_id) -- defense in depth so a
// forged id cannot reach another vendor's note.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_scheduled_action_note']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $noteId = intval($_POST['note_id'] ?? 0);
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        $noteText = trim($security->cleanInput($_POST['sa_note'] ?? ''));
        $noteRow = $noteId > 0 ? $db->fetchOne(
            "SELECT a.id, a.created_by FROM cyber_todo_activities a
             JOIN vendor_scheduled_actions sa ON a.reference_id = sa.id
             WHERE a.id = :id AND a.reference_type = 'vendor_scheduled_actions' AND sa.request_id = :rid",
            [':id' => $noteId, ':rid' => $requestId]
        ) : null;
        if (!$noteRow) {
            $error = t('vendor-onboarding.err_status_note_not_found');
        } elseif (!$isAdmin && intval($noteRow['created_by']) !== intval($user['id'])) {
            $error = t('vendor-onboarding.err_edit_own_status_notes');
        } elseif ($noteText === '') {
            $error = t('vendor-onboarding.err_enter_note');
        } else {
            try {
                if ($isAdmin) {
                    $db->query("UPDATE cyber_todo_activities SET description = :d, updated_at = NOW() WHERE id = :id", [':d' => $noteText, ':id' => $noteId]);
                } else {
                    $db->query("UPDATE cyber_todo_activities SET description = :d, updated_at = NOW() WHERE id = :id AND created_by = :uid", [':d' => $noteText, ':id' => $noteId, ':uid' => $user['id']]);
                }
                $auth->audit($user['id'], 'scheduled_action_edit_note', 'cyber_todo_activities', $noteId, ['new' => ['vendor_request_id' => $requestId, 'scheduled_action_id' => $saId]]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&action_id=' . $saId . '&success_action=6');
            } catch (Exception $e) {
                error_log('Edit scheduled action note error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_update_note_failed');
            }
        }
    }
}

