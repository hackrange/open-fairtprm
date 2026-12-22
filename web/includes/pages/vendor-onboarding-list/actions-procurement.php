<?php
// vendor-onboarding-list.php: POST: provide procurement with an update. Included in place; runs in the page's scope.
// ============================================================================
// CONTRACT CASE POST HANDLERS
// Must run BEFORE generateCSRFToken() so validation uses the session token
// from the previous page load (same pattern as status change handler above).
// ============================================================================
require_once __DIR__ . '/contract-case.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($isAdmin || $isProcurement || $isCyberTPRM)) {
    // The token was checked (once) in actions.php.
    if (!empty($volPostOk)) {
        // Reassign contract case (auto-creates case if needed)
        if (isset($_POST['reassign_contract_case'])) {
            $caseId = intval($_POST['case_id'] ?? 0);
            $documentId = intval($_POST['document_id'] ?? 0);
            $newAssigneeId = intval($_POST['new_assignee_id'] ?? 0);
            // Only contract cases, and only to the people the page offers: the id and the assignee come from the
            // request, and other kinds of case (the cyber team's) are not this page's to change.
            if (($caseId > 0 && !_isContractCase($db, $caseId)) || ($newAssigneeId > 0 && !_contractCaseAssignee($db, $newAssigneeId))) {
                http_response_code(403);
            } elseif ($newAssigneeId > 0 && ($caseId > 0 || $documentId > 0)) {
                try {
                    require_once __DIR__ . '/../../classes/CyberTodoService.php';
                    $todoService = new CyberTodoService($db, $srsService);

                    // Auto-create case if none exists
                    if ($caseId <= 0 && $documentId > 0) {
                        $caseId = _ensureContractCase($db, $documentId, $auth, $user['id']);
                    }

                    $updatedCase = $todoService->reassignCase($caseId, $newAssigneeId, $user['id']);

                    // Audit log the case assignment
                    $auth->audit($user['id'], 'case_assign', 'cyber_todo_activities', $caseId, [
                        'new' => [
                            'assigned_to' => $newAssigneeId,
                            'assigned_to_name' => $updatedCase['assigned_to_name'] ?? null,
                            'case_title' => $updatedCase['title'] ?? null,
                            'vendor_name' => $updatedCase['vendor_name'] ?? null,
                        ]
                    ]);

                    // Try to send notification email
                    try {
                        require_once __DIR__ . '/../../classes/EmailService.php';
                        require_once __DIR__ . '/../../classes/Encryption.php';
                        $encryption = new Encryption();
                        $emailService = new EmailService($db, $encryption);
                        if ($emailService->isEnabled() && $updatedCase && !empty($updatedCase['assigned_to_email'])) {
                            $emailService->sendCaseAssignmentNotification($updatedCase, $updatedCase['assigned_to_email'], $user['full_name']);
                        }
                    } catch (Exception $e) {
                        error_log('Contract case assignment email failed: ' . $e->getMessage());
                    }

                    header('Location: vendor-onboarding-list.php?view=expiring_contracts&msg=reassigned');
                    exit;
                } catch (Exception $e) {
                    error_log('Reassign contract case error: ' . $e->getMessage());
                }
            }
        }

        // Update contract case status (close/reopen, auto-creates case if needed)
        if (isset($_POST['update_contract_case_status'])) {
            $caseId = intval($_POST['case_id'] ?? 0);
            $documentId = intval($_POST['document_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';
            if ($caseId > 0 && !_isContractCase($db, $caseId)) {
                http_response_code(403);
            } elseif (in_array($newStatus, ['closed', 'open']) && ($caseId > 0 || $documentId > 0)) {
                try {
                    require_once __DIR__ . '/../../classes/CyberTodoService.php';
                    $todoService = new CyberTodoService($db, $srsService);

                    // Auto-create case if none exists
                    if ($caseId <= 0 && $documentId > 0) {
                        $caseId = _ensureContractCase($db, $documentId, $auth, $user['id']);
                    }

                    $todoService->updateActivityStatus($caseId, $newStatus, $user['id']);

                    // Audit log the case status change
                    $auth->audit($user['id'], 'case_status_update', 'cyber_todo_activities', $caseId, [
                        'new' => ['status' => $newStatus]
                    ]);

                    header('Location: vendor-onboarding-list.php?view=expiring_contracts&msg=' . ($newStatus === 'closed' ? 'closed' : 'reopened'));
                    exit;
                } catch (Exception $e) {
                    error_log('Update contract case status error: ' . $e->getMessage());
                }
            }
        }
    }
}
