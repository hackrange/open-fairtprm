<?php
// cyber-todo.php: POST actions: activities, annual review, close/reopen, tier, import revert, snooze. Included in
// place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('cyber-todo.invalid_request');
    } elseif ($isAuditor && !$isAdmin && !$isCyberTPRM) {
        // Auditor is a read-only role: it may VIEW the to-do list but must not
        // drive any state-changing action (add_activity, update_tier,
        // close/reopen, revert_import, ...). The UI hides these controls; this
        // is the matching server-side enforcement so a hand-crafted POST with a
        // scraped CSRF token cannot mutate or delete data.
        http_response_code(403);
        $error = t('cyber-todo.readonly_role');
    } elseif (isset($_POST['add_activity']) && in_array(trim($_POST['activity_title'] ?? ''), ['Send Assessment', 'Force Annual Review'], true)) {
        // Action Plan actions invoked immediately from the manual Create Todo modal.
        // These actually perform the action (send the assessment / force the review)
        // via the same executor the Vendor Remediation Schedule cron uses.
        $title = trim($_POST['activity_title'] ?? '');
        $referenceId = intval($_POST['reference_id'] ?? 0);
        $description = trim($_POST['activity_description'] ?? $_POST['description'] ?? '');
        $templateId = !empty($_POST['assessment_template_id']) ? intval($_POST['assessment_template_id']) : null;
        $actionKey = $title === 'Send Assessment' ? 'send_assessment' : 'force_annual_review';

        if ($referenceId <= 0) {
            $error = t('cyber-todo.select_valid_vendor');
        } elseif ($description === '') {
            $error = t('cyber-todo.enter_description');
        } elseif ($actionKey === 'send_assessment' && !$templateId) {
            $error = t('cyber-todo.select_valid_vendor');
        } else {
            try {
                $result = $todoService->executeScheduledAction([
                    'request_id' => $referenceId,
                    'action' => $actionKey,
                    'assessment_template_id' => $templateId,
                    'description' => $description,
                ], (int)$user['id']);
                if (empty($result['error'])) {
                    $auth->audit($user['id'], 'todo_action_plan_immediate', 'vendor_onboarding_requests', $referenceId, [
                        'new' => ['action' => $actionKey, 'assessment_template_id' => $templateId]
                    ]);
                    $success = t('cyber-todo.activity_added');
                } else {
                    $error = $result['error'];
                }
            } catch (Exception $e) {
                error_log('Immediate action plan error: ' . $e->getMessage());
                $error = t('cyber-todo.activity_add_failed');
            }
        }
    } elseif (isset($_POST['add_activity'])) {
        $todoType = $_POST['todo_type'] ?? '';
        $referenceType = $_POST['reference_type'] ?? '';
        $referenceId = intval($_POST['reference_id'] ?? 0);
        $activityType = $_POST['activity_type'] ?? 'note';
        $title = trim($_POST['activity_title'] ?? $_POST['title'] ?? '');
        $description = trim($_POST['activity_description'] ?? $_POST['description'] ?? '');
        $status = $_POST['activity_status'] ?? 'open';
        $dueDate = !empty($_POST['activity_due_date']) ? $_POST['activity_due_date'] : (!empty($_POST['due_date']) ? $_POST['due_date'] : null);
        $assignedTo = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : null;
        $vendorName = trim($_POST['vendor_name'] ?? '');

        // For custom todos, validate that a valid vendor is selected
        if ($todoType === 'custom' && $referenceType === 'vendor_onboarding_requests') {
            if ($referenceId <= 0) {
                $error = t('cyber-todo.select_valid_vendor');
            } else {
                $vendor = $db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id AND status = 'approved'", [':id' => $referenceId]);
                if (!$vendor) {
                    $error = t('cyber-todo.select_approved_vendor');
                }
            }
        }

        // For notes on custom todos, prepend vendor name if available
        if ($todoType === 'custom' && $activityType === 'note' && !empty($vendorName)) {
            $description = '[Vendor: ' . $vendorName . '] ' . $description;
        }

        if (!empty($error)) {
            // Error already set above
        } elseif (empty($description) && empty($assignedTo)) {
            $error = t('cyber-todo.enter_description_or_assign');
        } else {
            // Auto-generate description for assignment-only activities
            if (empty($description) && !empty($assignedTo)) {
                $assigneeName = $db->fetchOne("SELECT full_name FROM users WHERE id = :id", [':id' => $assignedTo]);
                $description = 'Assigned to ' . ($assigneeName['full_name'] ?? 'user #' . $assignedTo);
            }
            try {
                $todoService->addActivity($todoType, $referenceType, $referenceId, $activityType, $title, $description, $status, $dueDate, (int)$user['id'], $assignedTo);
                $auth->audit($user['id'], 'todo_add_activity', 'cyber_todo_activities', $referenceId, [
                    'new' => ['todo_type' => $todoType, 'reference_type' => $referenceType, 'activity_type' => $activityType, 'title' => $title, 'status' => $status, 'assigned_to' => $assignedTo]
                ]);
                $success = t('cyber-todo.activity_added');
            } catch (Exception $e) {
                error_log('Add activity error: ' . $e->getMessage());
                $error = t('cyber-todo.activity_add_failed');
            }
        }
    } elseif (isset($_POST['update_activity_status'])) {
        $activityId = intval($_POST['activity_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';

        if ($activityId && in_array($newStatus, ['open', 'in_progress', 'closed', 'deferred'])) {
            try {
                $todoService->updateActivityStatus($activityId, $newStatus, (int)$user['id']);
                $auth->audit($user['id'], 'todo_update_status', 'cyber_todo_activities', $activityId, [
                    'new' => ['status' => $newStatus]
                ]);
                $success = t('cyber-todo.activity_status_updated');
            } catch (Exception $e) {
                $error = t('cyber-todo.activity_status_failed');
            }
        }
    } elseif (isset($_POST['edit_activity'])) {
        // Author-only note edit. CyberTodoService::editActivity() re-checks that
        // the requesting user owns the row and that it is an editable note type,
        // so a forged activity_id for someone else's note simply returns false.
        $activityId = intval($_POST['activity_id'] ?? 0);
        $newDescription = trim($_POST['activity_description'] ?? $_POST['description'] ?? '');

        if (!$activityId) {
            $error = t('cyber-todo.activity_edit_failed');
        } elseif ($newDescription === '') {
            $error = t('cyber-todo.enter_description');
        } else {
            try {
                if ($todoService->editActivity($activityId, $newDescription, (int)$user['id'])) {
                    $auth->audit($user['id'], 'todo_edit_activity', 'cyber_todo_activities', $activityId, [
                        'new' => ['description' => $newDescription]
                    ]);
                    $success = t('cyber-todo.activity_updated');
                } else {
                    $error = t('cyber-todo.activity_edit_denied');
                }
            } catch (Exception $e) {
                error_log('Edit activity error: ' . $e->getMessage());
                $error = t('cyber-todo.activity_edit_failed');
            }
        }
    } elseif (isset($_POST['delete_activity'])) {
        // Author-only note delete -- ownership/type enforced in the service.
        $activityId = intval($_POST['activity_id'] ?? 0);

        if (!$activityId) {
            $error = t('cyber-todo.activity_delete_failed');
        } else {
            try {
                if ($todoService->deleteActivity($activityId, (int)$user['id'])) {
                    $auth->audit($user['id'], 'todo_delete_activity', 'cyber_todo_activities', $activityId);
                    $success = t('cyber-todo.activity_deleted');
                } else {
                    $error = t('cyber-todo.activity_delete_denied');
                }
            } catch (Exception $e) {
                error_log('Delete activity error: ' . $e->getMessage());
                $error = t('cyber-todo.activity_delete_failed');
            }
        }
    } elseif (isset($_POST['mark_annual_review'])) {
        $vendorId = intval($_POST['vendor_id'] ?? 0);
        if ($vendorId) {
            try {
                $todoService->markAnnualReview($vendorId);
                $auth->audit($user['id'], 'todo_mark_annual_review', 'vendor_onboarding_requests', $vendorId);
                $success = t('cyber-todo.vendor_reviewed');
            } catch (Exception $e) {
                $error = t('cyber-todo.vendor_reviewed_failed');
            }
        }
    } elseif (isset($_POST['close_todo'])) {
        $todoType = $_POST['todo_type'] ?? '';
        $referenceType = $_POST['reference_type'] ?? '';
        $referenceId = intval($_POST['reference_id'] ?? 0);
        $closureNote = trim($_POST['closure_note'] ?? 'Marked as complete');

        if ($referenceId) {
            try {
                $todoService->closeTodo($todoType, $referenceType, $referenceId, $closureNote, (int)$user['id']);
                $auth->audit($user['id'], 'todo_close', 'cyber_todo_activities', $referenceId, [
                    'new' => ['todo_type' => $todoType, 'reference_type' => $referenceType, 'closure_note' => $closureNote]
                ]);
                $success = t('cyber-todo.todo_completed');
            } catch (Exception $e) {
                error_log('Close todo error: ' . $e->getMessage());
                $error = t('cyber-todo.todo_close_failed');
            }
        }
    } elseif (isset($_POST['reopen_todo'])) {
        $referenceType = $_POST['reference_type'] ?? '';
        $referenceId = intval($_POST['reference_id'] ?? 0);
        $todoType = $_POST['todo_type'] ?? '';

        if ($referenceId) {
            try {
                $todoService->reopenTodo($todoType, $referenceType, $referenceId, (int)$user['id']);
                $auth->audit($user['id'], 'todo_reopen', 'cyber_todo_activities', $referenceId, [
                    'new' => ['todo_type' => $todoType, 'reference_type' => $referenceType]
                ]);
                $success = t('cyber-todo.todo_reopened');
            } catch (Exception $e) {
                $error = t('cyber-todo.todo_reopen_failed');
            }
        }
    } elseif (isset($_POST['update_tier'])) {
        // Inline tier assignment -- so you can tier a vendor without leaving
        // the todo list. Because context-switching is the enemy of productivity.
        $vendorId = intval($_POST['tier_vendor_id'] ?? 0);
        $newTier = $_POST['new_tier'] ?? '';
        $justification = trim($_POST['tier_justification'] ?? '');

        if (!in_array($newTier, ['', '1', '2', '3'])) {
            $error = t('cyber-todo.invalid_tier');
        } elseif (empty($justification)) {
            $error = t('cyber-todo.justification_required');
        } elseif ($vendorId) {
            try {
                $vendor = $db->fetchOne('SELECT vendor_tier, additional_information FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
                $oldTier = $vendor['vendor_tier'] ?? '';
                $userName = $user['full_name'] ?? $user['username'] ?? 'Unknown User';
                $tierMap = [
                    '' => 'Not Assigned',
                    '1' => 'Tier 1 - Critical (Monthly rescoring)',
                    '2' => 'Tier 2 - Standard (90-day rescoring)',
                    '3' => 'Tier 3 - Low Priority (Annual rescoring)'
                ];
                $logEntry = "\n\n--- Tier Change Log ---\nDate: " . date('m/d/Y, h:i A') . "\nUser: {$userName}\nChanged From: " . ($tierMap[$oldTier] ?? 'Unknown') . "\nChanged To: " . ($tierMap[$newTier] ?? 'Unknown') . "\nReason: {$justification}\n-----------------------";

                $db->update('vendor_onboarding_requests', [
                    'vendor_tier' => $newTier === '' ? null : $newTier,
                    'additional_information' => ($vendor['additional_information'] ?? '') . $logEntry
                ], 'id = :id', [':id' => $vendorId]);
                $auth->audit($user['id'], 'vendor_tier_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['vendor_tier' => $oldTier],
                    'new' => ['vendor_tier' => $newTier, 'justification' => $justification]
                ]);
                $success = t('cyber-todo.tier_updated');
            } catch (Exception $e) {
                error_log('Tier update error: ' . $e->getMessage());
                $error = t('cyber-todo.tier_update_failed');
            }
        }
    } elseif (isset($_POST['revert_import'])) {
        // The "oh no, I imported the wrong file" escape hatch.
        $activityId = intval($_POST['activity_id'] ?? 0);

        if ($activityId) {
            try {
                $result = $todoService->revertImport($activityId, (int)$user['id']);
                $auth->audit($user['id'], 'todo_revert_import', 'cyber_todo_activities', $activityId, [
                    'new' => ['reverted' => $result['reverted'], 'already_deleted' => $result['already_deleted']]
                ]);
                if ($result['reverted'] === 0 && $result['already_deleted'] > 0) {
                    $success = "All {$result['already_deleted']} records from this import were already deleted.";
                } else {
                    $success = "Import reverted successfully. {$result['reverted']} records deleted.";
                    if ($result['already_deleted'] > 0) {
                        $success .= " ({$result['already_deleted']} were already deleted)";
                    }
                }
                if (!empty($result['errors'])) {
                    $success .= " Some errors occurred: " . implode('; ', $result['errors']);
                }
            } catch (Exception $e) {
                error_log('Revert import error: ' . $e->getMessage());
                $error = $e->getMessage();
            }
        }
    } elseif (isset($_POST['snooze_todo'])) {
        $snoozeDays = intval($_POST['snooze_days'] ?? 7);
        if ($snoozeDays < 1) $snoozeDays = 7;
        if ($snoozeDays > 365) $snoozeDays = 365;
        try {
            $db = Database::getInstance();
            $db->query(
                "INSERT INTO cyber_todo_snoozes (todo_type, reference_type, reference_id, snoozed_until, snoozed_by)
                 VALUES (:todo_type, :ref_type, :ref_id, DATE_ADD(NOW(), INTERVAL :days DAY), :user_id)
                 ON DUPLICATE KEY UPDATE snoozed_until = DATE_ADD(NOW(), INTERVAL :days2 DAY), snoozed_by = :user_id2",
                [
                    ':todo_type' => $_POST['todo_type'] ?? '',
                    ':ref_type' => $_POST['reference_type'] ?? '',
                    ':ref_id' => intval($_POST['reference_id'] ?? 0),
                    ':days' => $snoozeDays,
                    ':user_id' => (int)$user['id'],
                    ':days2' => $snoozeDays,
                    ':user_id2' => (int)$user['id'],
                ]
            );
            $success = 'Item snoozed for ' . $snoozeDays . ' day' . ($snoozeDays > 1 ? 's' : '') . '.';
        } catch (Exception $e) {
            error_log('Snooze error: ' . $e->getMessage());
            $error = t('cyber-todo.snooze_failed');
        }
    } elseif (isset($_POST['unsnooze_todo'])) {
        try {
            $db = Database::getInstance();
            $db->query(
                "DELETE FROM cyber_todo_snoozes WHERE todo_type = :todo_type AND reference_type = :ref_type AND reference_id = :ref_id",
                [
                    ':todo_type' => $_POST['todo_type'] ?? '',
                    ':ref_type' => $_POST['reference_type'] ?? '',
                    ':ref_id' => intval($_POST['reference_id'] ?? 0),
                ]
            );
            $success = t('cyber-todo.item_unsnoozed');
        } catch (Exception $e) {
            // Table may not exist yet
        }
    }
}
