<?php
// CyberTodoService: Scheduled actions: run, notify assignees, resolve the stakeholder, send assessments; close, reopen
// and revert imports. A trait of CyberTodoService: methods only; its constants and properties stay on the class.

trait CyberTodoServiceScheduledActions
{
    /**
     * Execute one action against a vendor. Used by the cron (for a due
     * vendor_scheduled_actions row) and by the cyber-todo modal (immediately).
     *
     * $params: request_id (int), action (string key above),
     *          assessment_template_id (int|null, send_assessment only),
     *          description (string, carried into the To-Do).
     * $actorUserId: the user the action is attributed to (cron passes a system/admin id).
     *
     * Returns ['result_type'=>?string, 'result_id'=>?int, 'error'=>?string].
     * A non-null 'error' means nothing was performed (caller should mark failed).
     */
    public function executeScheduledAction(array $params, int $actorUserId): array
    {
        $requestId   = (int)($params['request_id'] ?? 0);
        $action      = (string)($params['action'] ?? '');
        $description = trim((string)($params['description'] ?? ''));
        $templateId  = !empty($params['assessment_template_id']) ? (int)$params['assessment_template_id'] : null;
        $notify      = !empty($params['notify_assignees']);
        $notifyEmailsRaw = trim((string)($params['notify_emails'] ?? ''));

        // Explicit assignees (cyber_tprm users chosen on the Action Plan).
        $assigneeIds = [];
        if (!empty($params['assignees']) && is_array($params['assignees'])) {
            foreach ($params['assignees'] as $aid) {
                $aid = (int)$aid;
                if ($aid > 0) { $assigneeIds[$aid] = $aid; }
            }
            $assigneeIds = array_values($assigneeIds);
        }

        if (!isset(self::SCHEDULED_ACTION_LABELS[$action])) {
            return ['result_type' => null, 'result_id' => null, 'error' => 'Unknown action: ' . $action];
        }
        $label = self::SCHEDULED_ACTION_LABELS[$action];

        $vendor = $this->db->fetchOne(
            "SELECT * FROM vendor_onboarding_requests WHERE id = :id",
            [':id' => $requestId]
        );
        if (!$vendor) {
            return ['result_type' => null, 'result_id' => null, 'error' => 'Vendor not found (id ' . $requestId . ')'];
        }

        $vendorName  = $vendor['vendor_name'] ?? ('Vendor #' . $requestId);
        $stakeholder = $this->resolveScheduledActionStakeholder($requestId);
        $link        = baseUrl('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan');

        // Who receives the generated To-Do (and the optional email): the chosen
        // assignees, or the resolved stakeholder when none were selected.
        $recipients = [];
        if (!empty($assigneeIds)) {
            $ph = implode(',', array_fill(0, count($assigneeIds), '?'));
            foreach ($this->db->fetchAll("SELECT id, full_name, email FROM users WHERE id IN ($ph)", $assigneeIds) as $u) {
                $recipients[] = ['id' => (int)$u['id'], 'name' => $u['full_name'] ?? null, 'email' => $u['email'] ?? null];
            }
        }
        if (empty($recipients)) {
            $recipients[] = ['id' => $stakeholder['user_id'], 'name' => $stakeholder['name'], 'email' => $stakeholder['email']];
        }

        // Every generated To-Do carries the configured description plus a deep
        // link back to the vendor's Action Plan tab.
        $base = ($description !== '' ? $description : $label);
        $todoDesc = $base . "\n\nVendor: " . $vendorName . "\nAction Plan: " . $link;

        try {
            $todoType    = 'custom';
            $todoDueDate = null;
            $effectNote  = '';
            $resultType  = 'cyber_todo_activities';
            $resultId    = null;

            // Perform the action's side effect ONCE, before fanning out To-Dos.
            if ($action === 'send_assessment') {
                if (!$templateId) {
                    return ['result_type' => null, 'result_id' => null, 'error' => 'No assessment template selected'];
                }
                $res = $this->dispatchSendAssessment($vendor, $templateId, $actorUserId);
                if (!empty($res['error'])) {
                    return ['result_type' => null, 'result_id' => null, 'error' => $res['error']];
                }
                $effectNote = ($res['email_success']
                    ? 'Assessment "' . $res['assessment_name'] . '" sent to ' . $res['sent_to'] . '.'
                    : 'Assessment "' . $res['assessment_name'] . '" created (email not sent — check Email Settings). Vendor link issued.') . "\n\n";
                $resultType = 'vendor_assessments';
                $resultId   = $res['assessment_id'];
            } elseif ($action === 'force_annual_review') {
                // Force the review DUE now -- NOT markAnnualReview(), which marks it complete.
                $this->db->query(
                    "UPDATE vendor_onboarding_requests SET last_annual_review_due = CURDATE() WHERE id = :id",
                    [':id' => $requestId]
                );
                $effectNote  = 'Annual review forced due. Stakeholder: ' . ($stakeholder['name'] ?? 'Unknown') . "\n\n";
                $todoType    = 'annual_review';
                $todoDueDate = date('Y-m-d');
                $resultType  = 'vendor_onboarding_requests';
                $resultId    = $requestId;
            }

            $fullDesc = $effectNote . $todoDesc;

            // One To-Do per recipient so each shows up in their assigned queue.
            $firstTodoId = null;
            foreach ($recipients as $rcpt) {
                $this->addActivity(
                    $todoType, 'vendor_onboarding_requests', $requestId, 'action',
                    $label, $fullDesc, 'open', $todoDueDate, $actorUserId, $rcpt['id']
                );
                if ($firstTodoId === null) { $firstTodoId = (int)$this->db->lastInsertId(); }
            }
            if ($resultType === 'cyber_todo_activities' && $resultId === null) {
                $resultId = $firstTodoId;
            }

            // Optionally email about the action. An explicit notify_emails list
            // overrides the assignees' account emails; otherwise fall back to them.
            if ($notify) {
                $emailList = [];
                if ($notifyEmailsRaw !== '') {
                    foreach (explode(',', $notifyEmailsRaw) as $e) {
                        $e = trim($e);
                        if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) { $emailList[$e] = $e; }
                    }
                } else {
                    foreach ($recipients as $r) {
                        if (!empty($r['email']) && filter_var($r['email'], FILTER_VALIDATE_EMAIL)) { $emailList[$r['email']] = $r['email']; }
                    }
                }
                if (!empty($emailList)) {
                    $this->notifyScheduledActionAssignees(array_values($emailList), $label, $vendorName, $actorUserId, $link);
                }
            }

            return ['result_type' => $resultType, 'result_id' => $resultId, 'error' => null];
        } catch (Exception $e) {
            return ['result_type' => null, 'result_id' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Email each recipient that has an address, reusing the case-assignment
     * template. Failures are logged, never fatal to the action.
     */
    private function notifyScheduledActionAssignees(array $emailList, string $label, string $vendorName, int $actorUserId, string $link = ''): void
    {
        $emails = [];
        foreach ($emailList as $e) {
            $e = trim((string)$e);
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) { $emails[$e] = $e; }
        }
        if (empty($emails)) { return; }

        require_once __DIR__ . '/../EmailService.php';
        require_once __DIR__ . '/../Encryption.php';
        try {
            $emailService = new EmailService($this->db, new Encryption());
            if (!$emailService->isEnabled()) { return; }
            $assigner = 'Vendor Remediation Schedule';
            $actor = $this->db->fetchOne("SELECT full_name FROM users WHERE id = :id", [':id' => $actorUserId]);
            if ($actor && !empty($actor['full_name'])) { $assigner = $actor['full_name']; }
            foreach ($emails as $email) {
                try {
                    $emailService->sendCaseAssignmentNotification(
                        ['title' => $label, 'vendor_name' => $vendorName, 'url' => $link], $email, $assigner
                    );
                } catch (Exception $e) {
                    error_log('Scheduled action assignee email failed: ' . $e->getMessage());
                }
            }
        } catch (Exception $e) {
            error_log('Scheduled action notify setup failed: ' . $e->getMessage());
        }
    }

    /**
     * Resolve the human a scheduled action should target/assign to, using the
     * same precedence as getAnnualReviewsDue(): assigned stakeholder, then owner,
     * then the record creator. Returns ['user_id'=>?int,'name'=>?string,'email'=>?string].
     */
    private function resolveScheduledActionStakeholder(int $requestId): array
    {
        $row = $this->db->fetchOne(
            "SELECT COALESCE(su.id, ou.id, cu.id)               AS user_id,
                    COALESCE(su.full_name, ou.full_name, cu.full_name) AS name,
                    COALESCE(su.email, ou.email, cu.email)      AS email
             FROM vendor_onboarding_requests r
             LEFT JOIN users cu ON r.created_by = cu.id
             LEFT JOIN vendor_onboarding_stakeholders vs ON r.id = vs.request_id AND vs.role = 'stakeholder'
             LEFT JOIN users su ON vs.user_id = su.id
             LEFT JOIN vendor_onboarding_stakeholders vo ON r.id = vo.request_id AND vo.role = 'owner'
             LEFT JOIN users ou ON vo.user_id = ou.id
             WHERE r.id = :id
             ORDER BY vs.assigned_at DESC, vo.assigned_at DESC
             LIMIT 1",
            [':id' => $requestId]
        );
        return [
            'user_id' => ($row && !empty($row['user_id'])) ? (int)$row['user_id'] : null,
            'name'    => $row['name'] ?? null,
            'email'   => $row['email'] ?? null,
        ];
    }

    /**
     * Create + send a Vendor Assessment to the vendor's primary contact, mirroring
     * api/send-assessment-email.php. Returns
     * ['error'=>?string,'assessment_id'=>int,'assessment_name'=>string,'sent_to'=>string,'email_success'=>bool].
     */
    private function dispatchSendAssessment(array $vendor, int $templateId, int $actorUserId): array
    {
        require_once __DIR__ . '/../VendorAssessmentService.php';
        require_once __DIR__ . '/../EmailService.php';
        require_once __DIR__ . '/../Encryption.php';

        $template = $this->db->fetchOne(
            "SELECT id, name, module FROM assessment_templates WHERE id = :id AND category = 'vendor_assessment' AND is_active = 1",
            [':id' => $templateId]
        );
        if ($template && !VendorAssessmentService::moduleEnabled($template['module'] ?? null)) {
            return ['error' => 'Assessment template belongs to a module that is turned off (id ' . $templateId . ')'];
        }
        if (!$template) {
            return ['error' => 'Assessment template unavailable (id ' . $templateId . ')'];
        }

        $vendorName  = $vendor['vendor_name'] ?? '';
        // Questionnaire respondent when set as the vendor's default, else the primary contact.
        require_once __DIR__ . '/../VendorAssessmentService.php';
        $rcpt = VendorAssessmentService::assessmentRecipientFor($this->db, $vendor);
        $contactName = $rcpt['name'];
        $vendorEmail = $rcpt['email'];
        if ($vendorEmail === '' || !filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Vendor has no valid primary contact email'];
        }

        $vas = new VendorAssessmentService();
        $created = $vas->createAssessment(
            $templateId, $vendorName, $vendorEmail, $contactName, $vendorEmail,
            (int)$vendor['id'], $actorUserId, 30, false
        );
        $assessmentId = (int)$created['id'];
        $uuid         = $created['uuid'];
        $expiresAt    = $created['expires_at'] ?? null;
        $assessmentUrl = baseUrl("vendor-assessment.php?token={$uuid}");

        $emailSuccess = false;
        $emailService = new EmailService($this->db, new Encryption());
        if ($emailService->isEnabled()) {
            $sent = $emailService->sendAssessmentEmail(
                $vendorEmail, $vendorName, $assessmentUrl, $contactName,
                $templateId, $contactName, $expiresAt, $template['name']
            );
            $emailSuccess = !empty($sent['success']);
            VendorAssessmentService::auditEvent($this->db, $emailSuccess ? 'assessment_sent' : 'assessment_send_failed', $assessmentId, [
                'recipient_email' => $vendorEmail,
                'recipient_name'  => $contactName,
                'trigger'         => 'scheduled_action',
                'error'           => $emailSuccess ? null : ($sent['message'] ?? null),
            ], $actorUserId ? (int)$actorUserId : null);
            if ($emailSuccess) {
                // Record in tracking table so the reminder cron won't re-send.
                try {
                    $expiresDate = $expiresAt ? date('Y-m-d', strtotime($expiresAt)) : date('Y-m-d', strtotime('+30 days'));
                    $this->db->query(
                        "INSERT INTO vendor_assessment_reminders (assessment_id, reminder_type, expires_at, sent_at, email_sent_to, status)
                         VALUES (?, 'initial', ?, NOW(), ?, 'sent')
                         ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW(), email_sent_to = VALUES(email_sent_to)",
                        [$assessmentId, $expiresDate, $vendorEmail]
                    );
                } catch (Exception $e) {
                    error_log('Scheduled action: assessment reminder tracking insert failed: ' . $e->getMessage());
                }
            }
        }

        return [
            'error'           => null,
            'assessment_id'   => $assessmentId,
            'assessment_name' => $template['name'],
            'sent_to'         => $vendorEmail,
            'email_success'   => $emailSuccess,
        ];
    }

    /**
     * Close/complete a todo item by adding a closure activity.
     */
    public function closeTodo(string $todoType, string $referenceType, int $referenceId, string $closureNote, int $userId): void
    {
        if ($referenceType === 'cyber_todo_activities') {
            // Custom todos get directly updated
            $this->db->query(
                "UPDATE cyber_todo_activities SET status = 'closed', closed_at = UTC_TIMESTAMP(), closed_by = :closed_by, description = CONCAT(description, '\n\n--- Closed: ', :closure_note)
                 WHERE id = :id",
                [':closed_by' => $userId, ':closure_note' => $closureNote, ':id' => $referenceId]
            );
        } else {
            // Other types get a closure activity record
            $this->db->query(
                "INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, description, status, closed_at, created_by, closed_by)
                 VALUES (:todo_type, :reference_type, :reference_id, 'status_change', :description, 'closed', UTC_TIMESTAMP(), :created_by, :closed_by)",
                [
                    ':todo_type' => $todoType,
                    ':reference_type' => $referenceType,
                    ':reference_id' => $referenceId,
                    ':description' => $closureNote,
                    ':created_by' => $userId,
                    ':closed_by' => $userId
                ]
            );
            // Also close any open activities for this item
            $this->db->query(
                "UPDATE cyber_todo_activities SET status = 'closed', closed_at = UTC_TIMESTAMP(), closed_by = :closed_by
                 WHERE todo_type = :todo_type AND reference_type = :ref_type AND reference_id = :ref_id AND status != 'closed'",
                [':closed_by' => $userId, ':todo_type' => $todoType, ':ref_type' => $referenceType, ':ref_id' => $referenceId]
            );
        }
    }

    /**
     * Reopen a closed todo item. Everyone deserves a second chance.
     */
    public function reopenTodo(string $todoType, string $referenceType, int $referenceId, int $userId): void
    {
        if ($referenceType === 'cyber_todo_activities') {
            $this->db->query(
                "UPDATE cyber_todo_activities SET status = 'open', closed_at = NULL, closed_by = NULL WHERE id = :id",
                [':id' => $referenceId]
            );
        } else {
            $this->db->query(
                "INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, description, status, created_by)
                 VALUES (:todo_type, :reference_type, :reference_id, 'status_change', 'Reopened', 'open', :created_by)",
                [
                    ':todo_type' => $todoType,
                    ':reference_type' => $referenceType,
                    ':reference_id' => $referenceId,
                    ':created_by' => $userId
                ]
            );
        }
    }

    /**
     * Revert a bulk import -- the "oh no, I imported the wrong file" escape hatch.
     * Uses metadata stored in the import activity record to know what to delete.
     *
     * @return array{reverted: int, already_deleted: int, errors: string[]}
     */
    public function revertImport(int $activityId, int $userId): array
    {
        $activity = $this->db->fetchOne(
            "SELECT * FROM cyber_todo_activities WHERE id = :id AND activity_type = 'import'",
            [':id' => $activityId]
        );

        if (!$activity) {
            throw new \Exception('Import activity not found.');
        }
        if ($activity['status'] === 'reverted') {
            throw new \Exception('This import has already been reverted.');
        }

        $metadata = json_decode($activity['metadata'], true);
        $revertedCount = 0;
        $alreadyDeletedCount = 0;
        $revertErrors = [];

        $this->db->beginTransaction();

        try {
            if ($activity['todo_type'] === 'user_import' && !empty($metadata['user_ids'])) {
                foreach ($metadata['user_ids'] as $uid) {
                    // Vendors and documents go with the account they belong to: not when a legal hold protects one.
                    if (ContractHoldService::userHeld($this->db, (int)$uid)) {
                        ContractHoldService::refused($userId, 'users', (int)$uid);
                        $revertErrors[] = "User ID {$uid}: " . t('contracts.hold_err_user');
                        continue;
                    }
                    $this->db->query('SAVEPOINT revert_user');
                    try {
                        // A vendor has one FAIR analysis, on which others work too: it stays, with who reverts the import
                        $this->db->query('UPDATE tprm_results SET user_id = :me, updated_at = updated_at WHERE user_id = :user_id', [':me' => $userId, ':user_id' => $uid]);
                        $this->db->query("DELETE FROM user_acl_groups WHERE user_id = :user_id", [':user_id' => $uid]);
                        $stmt = $this->db->query("DELETE FROM users WHERE id = :user_id", [':user_id' => $uid]);
                        if ($stmt->rowCount() > 0) {
                            $revertedCount++;
                        } else {
                            $alreadyDeletedCount++;
                        }
                    } catch (\Exception $e) {
                        $this->db->query('ROLLBACK TO SAVEPOINT revert_user');
                        $revertErrors[] = "User ID {$uid}: " . $e->getMessage();
                    }
                }
            } elseif ($activity['todo_type'] === 'vendor_import' && !empty($metadata['vendor_ids'])) {
                foreach ($metadata['vendor_ids'] as $vid) {
                    if (ContractHoldService::vendorHeld($this->db, (int)$vid)) {
                        ContractHoldService::refused($userId, 'vendor_onboarding_requests', (int)$vid);
                        $revertErrors[] = "Vendor ID {$vid}: " . t('contracts.hold_err_vendor');
                        continue;
                    }
                    try {
                        $this->db->query("DELETE FROM vendor_onboarding_stakeholders WHERE request_id = :id", [':id' => $vid]);
                        $stmt = $this->db->query("DELETE FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vid]);
                        if ($stmt->rowCount() > 0) {
                            $revertedCount++;
                        } else {
                            $alreadyDeletedCount++;
                        }
                    } catch (\Exception $e) {
                        $revertErrors[] = "Vendor ID {$vid}: " . $e->getMessage();
                    }
                }
            }

            // Mark the import activity as reverted
            $revertNote = "Reverted on " . date('Y-m-d H:i:s') . ". {$revertedCount} records deleted.";
            if ($alreadyDeletedCount > 0) {
                $revertNote .= " {$alreadyDeletedCount} records were already deleted.";
            }
            if (!empty($revertErrors)) {
                $revertNote .= " Errors: " . implode('; ', $revertErrors);
            }

            $this->db->query(
                "UPDATE cyber_todo_activities SET status = 'reverted', closed_at = UTC_TIMESTAMP(), closed_by = :closed_by,
                 description = CONCAT(description, '\n\n--- ', :revert_note) WHERE id = :id",
                [':closed_by' => $userId, ':revert_note' => $revertNote, ':id' => $activityId]
            );

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }

        return [
            'reverted' => $revertedCount,
            'already_deleted' => $alreadyDeletedCount,
            'errors' => $revertErrors
        ];
    }
}
