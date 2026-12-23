<?php
// vendor-onboarding-list.php: POST actions on vendor requests. Included in place; runs in the page's scope.
// ============================================================================
// STATUS CHANGE HANDLER (POST)
// Admins and cyber TPRM can change a request's status right from the list.
// Two actions: set_in_review and set_approved. CSRF token required obviously.
// ============================================================================
$security = Security::getInstance();
$canDelete = $acl->hasPermission('onboarding.delete') || $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

// The form token is checked once per request. validateCSRFToken() replaces the token when it accepts one, so a second
// check of the same form further down (actions-procurement.php) would refuse it.
$volPostOk = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    && $security->validateCSRFToken($_POST['csrf_token']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($volPostOk) {
        $action = $_POST['action'] ?? '';
        $requestId = intval($_POST['request_id'] ?? 0);

        // Force annual review: set last_annual_review_due to today
        if ($action === 'force_review' && $requestId > 0 && $canApprove) {
            try {
                $db->update('vendor_onboarding_requests', ['last_annual_review_due' => date('Y-m-d')], 'id = :id', [':id' => $requestId]);
                redirect('vendor-onboarding-list.php?success=force_review');
            } catch (Exception $e) {
                error_log('Force review error: ' . $e->getMessage());
            }
        }

        if ($requestId > 0 && in_array($action, ['set_in_review', 'set_approved', 'set_evaluation']) && $canApprove) {
            $statusMap = [
                'set_in_review' => 'in_review',
                'set_approved' => 'approved',
                'set_evaluation' => 'evaluation',
            ];
            $newStatus = $statusMap[$action];
            // The same rules, audit entries and follow-up as the buttons on the vendor page.
            $from = [
                'in_review' => ['submitted', 'approved', 'inactive'],
                'approved' => ['draft', 'submitted', 'in_review', 'inactive'],
                'evaluation' => ['draft', 'submitted', 'in_review', 'ai_review', 'rejected'],
            ][$newStatus];
            $auditAs = ['in_review' => 'vendor_set_in_review', 'approved' => 'vendor_approve', 'evaluation' => 'vendor_evaluation'][$newStatus];
            $before = $db->fetchOne('SELECT vendor_name, status FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
            if (!$before) redirect('vendor-onboarding-list.php?error=not_found');
            if (!in_array($before['status'], $from, true)) redirect('vendor-onboarding-list.php?error=status_changed');
            try {
                $updateData = ['status' => $newStatus];
                if ($newStatus === 'approved') {
                    $updateData['submitted_at'] = date('Y-m-d H:i:s');
                    $updateData['last_annual_review_due'] = date('Y-m-d', strtotime('+365 days'));
                }
                // If approving/evaluating and vendor_id is null, assign placeholder vendor_id
                if (in_array($newStatus, ['approved', 'evaluation'])) {
                    $row = $db->fetchOne('SELECT vendor_id FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
                    if ($row && (empty($row['vendor_id']) || $row['vendor_id'] === null)) {
                        $updateData['vendor_id'] = 99999;
                    }
                }
                $db->update('vendor_onboarding_requests', $updateData, 'id = :id', [':id' => $requestId]);
                $auditNew = ['status' => $newStatus, 'vendor_name' => $before['vendor_name'] ?? ''];
                if ($newStatus === 'approved') $auditNew['review_due'] = $updateData['last_annual_review_due'];
                $auth->audit($user['id'], $auditAs, 'vendor_onboarding_requests', $requestId, [
                    'old' => ['status' => $before['status']],
                    'new' => $auditNew
                ]);
                if ($newStatus === 'approved') {
                    // Workflow rules "When a vendor is approved": create and send their assessments.
                    try {
                        require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
                        (new VendorAssessmentService())->processVendorApprovedTriggers($requestId, (int)$user['id']);
                    } catch (Throwable $e) {
                        error_log('Vendor-approved workflow rules failed for vendor ' . $requestId . ': ' . $e->getMessage());
                    }
                }

                redirect('vendor-onboarding-list.php?success=' . $newStatus);
            } catch (Exception $e) {
                error_log('Status change error: ' . $e->getMessage());
            }
        }

        // Delete draft requests (admins/cyber_tprm or creator of the draft)
        if ($action === 'delete_draft' && $requestId > 0) {
            $req = $db->fetchOne(
                'SELECT id, vendor_name, status, created_by FROM vendor_onboarding_requests WHERE id = :id',
                [':id' => $requestId]
            );
            $isReqOwner = $req && intval($req['created_by']) === intval($user['id']);
            $canDeleteThis = $canDelete || ($isReqOwner && $req['status'] === 'draft');
            if ($req && $req['status'] === 'draft' && $canDeleteThis) {
                try {
                    $auth->audit($user['id'], 'vendor_delete', 'vendor_onboarding_requests', $requestId, [
                        'old' => ['vendor_name' => $req['vendor_name'], 'status' => 'draft']
                    ]);
                    $db->query('DELETE FROM vendor_assessment_responses WHERE assessment_id IN (SELECT id FROM vendor_assessments WHERE vendor_request_id = :rid)', [':rid' => $requestId]);
                    $db->delete('vendor_assessments', 'vendor_request_id = :rid', [':rid' => $requestId]);
                    $db->delete('vendor_onboarding_stakeholders', 'request_id = :rid', [':rid' => $requestId]);
                    $db->delete('vendor_onboarding_requests', 'id = :id', [':id' => $requestId]);
                    redirect('vendor-onboarding-list.php?success=deleted');
                } catch (Exception $e) {
                    error_log('Delete draft error: ' . $e->getMessage());
                }
            }
        }

        // Mass delete draft requests (admin/cyber_tprm only)
        if ($action === 'mass_delete_drafts' && $canDelete) {
            $ids = $_POST['delete_ids'] ?? '';
            $idArray = array_filter(array_map('intval', explode(',', $ids)));
            if (!empty($idArray)) {
                $deletedCount = 0;
                foreach ($idArray as $delId) {
                    $req = $db->fetchOne(
                        'SELECT id, vendor_name, status FROM vendor_onboarding_requests WHERE id = :id AND status = :status',
                        [':id' => $delId, ':status' => 'draft']
                    );
                    if (!$req) continue;
                    try {
                        $auth->audit($user['id'], 'vendor_delete', 'vendor_onboarding_requests', $delId, [
                            'old' => ['vendor_name' => $req['vendor_name'], 'status' => 'draft', 'bulk_delete' => true]
                        ]);
                        $db->query('DELETE FROM vendor_assessment_responses WHERE assessment_id IN (SELECT id FROM vendor_assessments WHERE vendor_request_id = :rid)', [':rid' => $delId]);
                        $db->delete('vendor_assessments', 'vendor_request_id = :rid', [':rid' => $delId]);
                        $db->delete('vendor_onboarding_stakeholders', 'request_id = :rid', [':rid' => $delId]);
                        $db->delete('vendor_onboarding_requests', 'id = :id', [':id' => $delId]);
                        $deletedCount++;
                    } catch (Exception $e) {
                        error_log('Mass delete draft error (id=' . $delId . '): ' . $e->getMessage());
                    }
                }
                redirect('vendor-onboarding-list.php?success=mass_deleted&count=' . $deletedCount);
            }
        }
    }
}
