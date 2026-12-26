<?php
// vendor-srs-details.php: Action: delete the vendor and its records. Included in place; runs in the page's scope.
        // Delete vendor and all associated assessments -- the nuclear option.
        // Assessments use ON DELETE SET NULL (not CASCADE), so we must explicitly
        // delete them before removing the vendor record.
        if (!$canDelete) {
            $error = t('vendor-srs-details.err_no_delete_permission');
        } elseif (ContractHoldService::vendorHeld($db, (int)$vendorId)) {
            ContractHoldService::refused((int)$user['id'], 'vendor_onboarding_requests', (int)$vendorId);
            $error = t('contracts.hold_err_vendor');
        } else {
            try {
                $auth->audit($user['id'], 'vendor_delete', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['vendor_name' => $vendor['vendor_name'] ?? '', 'status' => $vendor['status'] ?? '']
                ]);
                // Load the assessment service to properly delete assessments (responses + files)
                require_once __DIR__ . '/../../../classes/VendorAssessmentService.php';
                $assessmentService = new VendorAssessmentService();

                // Fetch all assessments linked to this vendor
                $linkedAssessments = $db->fetchAll(
                    'SELECT id FROM vendor_assessments WHERE vendor_request_id = :vid',
                    [':vid' => $vendorId]
                );

                // Delete each assessment (responses, files cascade automatically)
                foreach ($linkedAssessments as $assessment) {
                    $assessmentService->deleteAssessment($assessment['id']);
                }

                // Delete any FAIR analysis reports tied to this vendor (linked by vendor_name)
                if (!empty($vendor['vendor_name'])) {
                    $db->delete('tprm_results', 'vendor_name = :vn', [':vn' => $vendor['vendor_name']]);
                }

                // Delete UpGuard SRS risks and scores
                $srsScoreIds = $db->fetchAll(
                    'SELECT id FROM vendor_srs_scores WHERE vendor_onboarding_id = :vid',
                    [':vid' => $vendorId]
                );
                foreach ($srsScoreIds as $row) {
                    $db->delete('vendor_srs_risks', 'srs_score_id = :sid', [':sid' => $row['id']]);
                }
                $db->delete('vendor_srs_scores', 'vendor_onboarding_id = :vid', [':vid' => $vendorId]);

                // Delete Shodan scores, findings, and waivers
                try {
                    $shodanScoreIds = $db->fetchAll(
                        'SELECT id FROM vendor_shodan_scores WHERE vendor_onboarding_id = :vid',
                        [':vid' => $vendorId]
                    );
                    foreach ($shodanScoreIds as $row) {
                        $db->delete('vendor_shodan_findings', 'shodan_score_id = :sid', [':sid' => $row['id']]);
                    }
                    $db->delete('vendor_shodan_scores', 'vendor_onboarding_id = :vid', [':vid' => $vendorId]);
                    $db->delete('vendor_shodan_waivers', 'vendor_onboarding_id = :vid', [':vid' => $vendorId]);
                } catch (Exception $e) {
                    // Shodan tables may not exist in all environments
                }

                // Now delete the vendor record itself.
                // DB cascades handle: stakeholders, annual reviews, reminders
                $db->delete('vendor_onboarding_requests', 'id = :id', [':id' => $vendorId]);

                redirect('vendor-srs-list.php');
            } catch (Exception $e) {
                error_log('Failed to delete vendor: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_delete_failed');
            }
        }
