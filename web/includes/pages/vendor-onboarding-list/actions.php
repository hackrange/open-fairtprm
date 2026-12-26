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
                $before = $db->fetchOne('SELECT vendor_name, last_annual_review_due FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
                if (!$before) redirect('vendor-onboarding-list.php?error=not_found');
                $db->update('vendor_onboarding_requests', ['last_annual_review_due' => date('Y-m-d')], 'id = :id', [':id' => $requestId]);
                $auth->audit($user['id'], 'vendor_force_review', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['review_due' => $before['last_annual_review_due']],
                    'new' => ['review_due' => date('Y-m-d'), 'vendor_name' => $before['vendor_name'] ?? '']
                ]);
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
            try {
                $result = VendorStatus::set($db, $auth, (int)$user['id'], $requestId, $newStatus);
                redirect('vendor-onboarding-list.php?' . ($result === 'ok' ? 'success=' . $newStatus : 'error=' . $result));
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
            if ($req && $req['status'] === 'draft' && $canDeleteThis && ContractHoldService::vendorHeld($db, $requestId)) {
                ContractHoldService::refused((int)$user['id'], 'vendor_onboarding_requests', $requestId);
                redirect('vendor-onboarding-list.php?error=legal_hold');
            }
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
                    if (ContractHoldService::vendorHeld($db, $delId)) {
                        ContractHoldService::refused((int)$user['id'], 'vendor_onboarding_requests', $delId);
                        continue;
                    }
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
