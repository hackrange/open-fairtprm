<?php
// vendor-srs-details.php: POST actions (vendor fields, stakeholder, delete, rescore, waivers, rescans, custom score).
// Included in place; runs in the page's scope.
// The POST handler section -- this page can do a LOT of things via POST:
// - Rescore a vendor (hit the UpGuard API again)
// - Update the vendor tier (with mandatory justification, because auditors love paper trails)
// - Update vendor type, status, or stakeholder assignment
// Basically, this is the Swiss Army knife of vendor management forms.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isStakeholderView && !$isAuditor) {
    $restoreScroll = intval($_POST['_scroll'] ?? 0);

    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-srs-details.err_invalid_request');
    } elseif (isset($_POST['update_tier'])) {
        require __DIR__ . '/actions/update-tier.php';
    } elseif (isset($_POST['update_critical_domains'])) {
        require __DIR__ . '/actions/critical-domains.php';
    } elseif (isset($_POST['update_vendor_name'])) {
        // Vendor name update -- sometimes you just need to fix a typo
        $newVendorName = trim($_POST['new_vendor_name'] ?? '');

        if (empty($newVendorName)) {
            $error = t('vendor-srs-details.err_vendor_name_empty');
        } else {
            try {
                $oldName = $vendor['vendor_name'] ?? '';
                $db->update('vendor_onboarding_requests', [
                    'vendor_name' => $newVendorName
                ], 'id = :id', [':id' => $vendorId]);

                // Update FAIR analyses that reference the old vendor name
                if (!empty($oldName) && $oldName !== $newVendorName) {
                    $db->query(
                        'UPDATE tprm_results SET vendor_name = :new WHERE vendor_name = :old',
                        [':new' => $newVendorName, ':old' => $oldName]
                    );

                    // Update vendor assessments so search and display stay in sync
                    $db->query(
                        'UPDATE vendor_assessments SET vendor_name = :new WHERE vendor_request_id = :vid',
                        [':new' => $newVendorName, ':vid' => $vendorId]
                    );
                }

                $auth->audit($user['id'], 'vendor_name_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['vendor_name' => $oldName],
                    'new' => ['vendor_name' => $newVendorName]
                ]);
                $success = t('vendor-srs-details.success_vendor_name_updated');

                // Refresh vendor data
                $vendor = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorId]
                );
            } catch (Exception $e) {
                error_log('Failed to update vendor name: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_vendor_name_update_failed');
            }
        }
    } elseif (isset($_POST['update_contact_info'])) {
        $newContactName = trim($_POST['new_contact_name'] ?? '');
        $newContactTitle = trim($_POST['new_contact_title'] ?? '');
        $newContactEmail = trim($_POST['new_contact_email'] ?? '');
        $newContactPhone = trim($_POST['new_contact_phone'] ?? '');

        if ($newContactEmail !== '' && !filter_var($newContactEmail, FILTER_VALIDATE_EMAIL)) {
            $error = t('vendor-srs-details.err_invalid_email');
        } else {
            try {
                $db->update('vendor_onboarding_requests', [
                    'primary_contact_details' => $newContactName,
                    'primary_contact_title' => $newContactTitle,
                    'primary_contact_email' => $newContactEmail,
                    'primary_contact_phone' => $newContactPhone,
                ], 'id = :id', [':id' => $vendorId]);

                $auth->audit($user['id'], 'vendor_contact_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => [
                        'primary_contact_details' => $vendor['primary_contact_details'] ?? '',
                        'primary_contact_title' => $vendor['primary_contact_title'] ?? '',
                        'primary_contact_email' => $vendor['primary_contact_email'] ?? '',
                        'primary_contact_phone' => $vendor['primary_contact_phone'] ?? '',
                    ],
                    'new' => [
                        'primary_contact_details' => $newContactName,
                        'primary_contact_title' => $newContactTitle,
                        'primary_contact_email' => $newContactEmail,
                        'primary_contact_phone' => $newContactPhone,
                    ]
                ]);
                $success = t('vendor-srs-details.success_contact_updated');

                $vendor = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorId]
                );
            } catch (Exception $e) {
                error_log('Failed to update contact info: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_contact_update_failed');
            }
        }
    } elseif (isset($_POST['update_vendor_type'])) {
        // Vendor type update -- categorize them (TECHNOLOGY, LEGAL, HR, etc.)
        // so the reports look organized and the execs feel warm and fuzzy
        $newVendorType = trim($_POST['new_vendor_type'] ?? '');

        $validTypes = [
            'GENERAL OPERATIONS',
            'TECHNOLOGY',
            'PROFESSIONAL SERVICES',
            'FINANCIAL SERVICES',
            'MARKETING',
            'HR/BENEFITS',
            'FACILITIES',
            'LEGAL',
            'OTHER'
        ];

        if ($newVendorType !== '' && !in_array($newVendorType, $validTypes)) {
            $error = t('vendor-srs-details.err_invalid_vendor_type');
        } else {
            // Update vendor type
            try {
                $db->update('vendor_onboarding_requests', [
                    'vendor_type' => $newVendorType
                ], 'id = :id', [':id' => $vendorId]);

                $auth->audit($user['id'], 'vendor_type_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['vendor_type' => $vendor['vendor_type'] ?? ''],
                    'new' => ['vendor_type' => $newVendorType]
                ]);
                $success = t('vendor-srs-details.success_vendor_type_updated');

                // Refresh vendor data
                $vendor = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorId]
                );
            } catch (Exception $e) {
                error_log('Failed to update vendor type: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_vendor_type_update_failed');
            }
        }
    } elseif (isset($_POST['update_status'])) {
        // Status update -- move the vendor through the lifecycle: draft -> submitted -> in_review -> approved/rejected
        $newStatus = trim($_POST['new_status'] ?? '');

        $validStatuses = ['draft', 'submitted', 'in_review', 'approved', 'rejected', 'inactive'];

        if (!in_array($newStatus, $validStatuses)) {
            $error = t('vendor-srs-details.err_invalid_status');
        } else {
            // Update vendor status
            try {
                $db->update('vendor_onboarding_requests', [
                    'status' => $newStatus
                ], 'id = :id', [':id' => $vendorId]);

                $auth->audit($user['id'], 'vendor_status_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['status' => $vendor['status'] ?? ''],
                    'new' => ['status' => $newStatus]
                ]);
                $success = t('vendor-srs-details.success_status_updated');

                // Refresh vendor data
                $vendor = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorId]
                );
            } catch (Exception $e) {
                error_log('Failed to update vendor status: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_status_update_failed');
            }
        }
    } elseif (isset($_POST['update_stakeholder'])) {
        // Stakeholder reassignment -- when someone leaves the team or you realize
        // the wrong person has been getting all the vendor security emails
        $newStakeholderId = intval($_POST['stakeholder_user_id'] ?? 0);

        if ($newStakeholderId <= 0) {
            $error = t('vendor-srs-details.err_select_stakeholder');
        } else {
            // Verify the user exists
            $userExists = $db->fetchOne(
                'SELECT id FROM users WHERE id = :id',
                [':id' => $newStakeholderId]
            );

            if (!$userExists) {
                $error = t('vendor-srs-details.err_user_not_exist');
            } else {
                try {
                    // Remove existing stakeholder assignments (role = 'stakeholder')
                    $db->delete(
                        'vendor_onboarding_stakeholders',
                        "request_id = :rid AND role = 'stakeholder'",
                        [':rid' => $vendorId]
                    );

                    // Add new stakeholder. Upsert: the user may already be linked
                    // (e.g. as an alternate stakeholder or owner), and the
                    // (request_id, user_id) key is unique -- promote that row.
                    $db->query(
                        "INSERT INTO vendor_onboarding_stakeholders (request_id, user_id, role, assigned_at, assigned_by)
                         VALUES (:rid, :uid, 'stakeholder', CURRENT_TIMESTAMP, :aby)
                         ON DUPLICATE KEY UPDATE role = 'stakeholder', assigned_by = VALUES(assigned_by), assigned_at = CURRENT_TIMESTAMP",
                        [':rid' => $vendorId, ':uid' => $newStakeholderId, ':aby' => $user['id']]
                    );

                    $auth->audit($user['id'], 'vendor_stakeholder_update', 'vendor_onboarding_stakeholders', $vendorId, [
                        'new' => ['stakeholder_user_id' => $newStakeholderId]
                    ]);
                    $success = t('vendor-srs-details.success_stakeholder_updated');

                    // Refresh vendor data
                    $vendor = $db->fetchOne(
                        'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                        [':id' => $vendorId]
                    );
                } catch (Exception $e) {
                    error_log('Failed to update stakeholder: ' . $e->getMessage());
                    $error = t('vendor-srs-details.err_stakeholder_update_failed');
                }
            }
        }
    } elseif (isset($_POST['delete_vendor'])) {
        require __DIR__ . '/actions/delete-vendor.php';
    } elseif (isset($_POST['clear_score_history'])) {
        if (!$canDelete) {
            $error = t('vendor-srs-details.err_no_clear_permission');
        } else {
            try {
                // Delete UpGuard SRS risks, then scores
                $srsScoreIds = $db->fetchAll(
                    'SELECT id FROM vendor_srs_scores WHERE vendor_onboarding_id = :vid',
                    [':vid' => $vendorId]
                );
                foreach ($srsScoreIds as $row) {
                    $db->delete('vendor_srs_risks', 'srs_score_id = :sid', [':sid' => $row['id']]);
                }
                $db->delete('vendor_srs_scores', 'vendor_onboarding_id = :vid', [':vid' => $vendorId]);

                // Delete Shodan findings, then scores
                try {
                    $shodanScoreIds = $db->fetchAll(
                        'SELECT id FROM vendor_shodan_scores WHERE vendor_onboarding_id = :vid',
                        [':vid' => $vendorId]
                    );
                    foreach ($shodanScoreIds as $row) {
                        $db->delete('vendor_shodan_findings', 'shodan_score_id = :sid', [':sid' => $row['id']]);
                    }
                    $db->delete('vendor_shodan_scores', 'vendor_onboarding_id = :vid', [':vid' => $vendorId]);
                } catch (Exception $e) {
                    // Shodan tables may not exist
                }

                // Clear current score fields
                $db->query(
                    'UPDATE vendor_onboarding_requests SET current_srs_score = NULL, current_shodan_score = NULL, last_srs_score_at = NULL, last_shodan_score_at = NULL WHERE id = :id',
                    [':id' => $vendorId]
                );

                $success = t('vendor-srs-details.success_history_cleared');
                // Reload vendor data to reflect cleared scores
                $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
            } catch (Exception $e) {
                error_log('Failed to clear score history: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_clear_history_failed');
            }
        }
    } elseif (isset($_POST['cancel_rescore'])) {
        // Cancel a pending (not yet processing) background rescore
        $rs = $vendor['rescore_status'] ?? '';
        if ($rs && strpos($rs, 'processing') !== 0) {
            $db->query(
                'UPDATE vendor_onboarding_requests SET rescore_status = NULL, rescore_started_at = NULL, rescore_result = NULL WHERE id = ? AND rescore_status = ?',
                [$vendorId, $rs]
            );
            $success = t('vendor-srs-details.success_scan_cancelled');
            // Refresh vendor data
            $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
        } else {
            $error = t('vendor-srs-details.err_cannot_cancel');
        }
    } elseif (isset($_POST['rescore']) || isset($_POST['rescore_upguard']) || isset($_POST['rescore_shodan'])) {
        require __DIR__ . '/actions/rescore.php';
    } elseif (isset($_POST['waive_risk'])) {
        $signalName = trim($_POST['waive_signal'] ?? '');
        $category = trim($_POST['waive_category'] ?? '');
        $subdomain = trim($_POST['waive_subdomain'] ?? '');
        $label = trim($_POST['waive_label'] ?? '');
        $reason = trim($_POST['waive_reason'] ?? '');
        $userName = $user['full_name'] ?? $user['username'] ?? 'Unknown';

        if (empty($signalName) || empty($category) || empty($subdomain)) {
            $error = t('vendor-srs-details.err_missing_waiver_info');
        } elseif (empty($reason)) {
            $error = t('vendor-srs-details.err_waiver_reason_required');
        } else {
            $result = $shodanService->addWaiver($vendorId, $signalName, $category, $subdomain, $label, $reason, $userName);
            if ($result !== false) {
                $auth->audit($user['id'], 'vendor_waive_risk', 'vendor_shodan_waivers', $vendorId, [
                    'new' => ['signal' => $signalName, 'category' => $category, 'subdomain' => $subdomain, 'reason' => $reason]
                ]);
                $shodanService->recalculateScoreFromFindings($vendorId);
                $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
                $success = t('vendor-srs-details.success_risk_waived');
            } else {
                $error = t('vendor-srs-details.err_waive_failed');
            }
        }
    } elseif (isset($_POST['unwaive_risk'])) {
        $waiverId = intval($_POST['waiver_id'] ?? 0);
        // BOLA fix: the waiver must belong to THIS vendor, else one vendor's page
        // could delete another vendor's waiver (cross-object) by tampering waiver_id.
        $ownWaiver = $waiverId > 0 ? $db->fetchOne(
            'SELECT id FROM vendor_shodan_waivers WHERE id = :id AND vendor_onboarding_id = :vid',
            [':id' => $waiverId, ':vid' => $vendorId]) : null;
        if ($waiverId > 0 && !empty($ownWaiver)) {
            if ($shodanService->removeWaiver($waiverId)) {
                $auth->audit($user['id'], 'vendor_unwaive_risk', 'vendor_shodan_waivers', $waiverId);
                $shodanService->recalculateScoreFromFindings($vendorId);
                $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
                $success = t('vendor-srs-details.success_waiver_removed');
            } else {
                $error = t('vendor-srs-details.err_remove_waiver_failed');
            }
        } elseif ($waiverId > 0) {
            $error = 'Failed to remove waiver.';
        }
    } elseif (isset($_POST['rescan_ip'])) {
        $rescanIp = trim($_POST['rescan_ip'] ?? '');
        if (!empty($rescanIp) && filter_var($rescanIp, FILTER_VALIDATE_IP)) {
            $cooldownRow = $db->fetchOne(
                'SELECT config_value FROM app_config WHERE config_key = ?',
                ['shodan_rescan_cooldown_hours']
            );
            $cooldownHours = max(0, intval($cooldownRow['config_value'] ?? 24));
            $recent = null;
            if ($cooldownHours > 0) {
                $recent = $db->fetchOne(
                    'SELECT requested_at FROM shodan_rescan_log WHERE ip_address = ? AND requested_at > NOW() - INTERVAL ? HOUR ORDER BY requested_at DESC LIMIT 1',
                    [$rescanIp, $cooldownHours]
                );
            }
            if ($recent) {
                $error = "Rescan skipped: {$rescanIp} was already rescanned at {$recent['requested_at']} (within the {$cooldownHours}-hour cooldown).";
            } else {
                $rescanResult = $shodanService->requestRescan($rescanIp);
                if ($rescanResult['success']) {
                    $db->insert('shodan_rescan_log', [
                        'ip_address' => $rescanIp,
                        'scan_id' => $rescanResult['scan_id'] ?? null,
                        'requested_by' => $user['username'] ?? null,
                    ]);
                    $success = $rescanResult['message'];
                } else {
                    $error = 'Rescan failed: ' . $rescanResult['message'];
                }
            }
        } else {
            $error = t('vendor-srs-details.err_invalid_ip');
        }
    } elseif (isset($_POST['rescan_all_ips'])) {
        require __DIR__ . '/actions/rescan-all-ips.php';
    } elseif (isset($_POST['exclude_subdomain'])) {
        $excludeDomain = strtolower(trim($_POST['exclude_subdomain'] ?? ''));
        if (empty($excludeDomain)) {
            $error = t('vendor-srs-details.err_no_subdomain');
        } else {
            // Fetch current excluded domains list
            $currentExcluded = $db->fetchOne(
                'SELECT config_value FROM app_config WHERE config_key = ?',
                ['shodan_excluded_domains']
            );
            $existingList = trim($currentExcluded['config_value'] ?? '');
            $existingDomains = array_filter(array_map(
                fn($d) => strtolower(trim($d)),
                preg_split('/[\r\n,]+/', $existingList)
            ));

            if (in_array($excludeDomain, $existingDomains, true)) {
                $success = "'{$excludeDomain}' is already in the excluded domains list.";
            } else {
                $existingDomains[] = $excludeDomain;
                $newValue = implode("\n", $existingDomains);
                $db->query(
                    'UPDATE app_config SET config_value = ? WHERE config_key = ?',
                    [$newValue, 'shodan_excluded_domains']
                );
                $auth->audit($user['id'], 'vendor_exclude_subdomain', 'app_config', $vendorId, [
                    'new' => ['excluded_domain' => $excludeDomain]
                ]);
                $success = "'{$excludeDomain}' has been added to the excluded domains list. It will be skipped on the next rescore.";
            }
        }
    } elseif (isset($_POST['update_custom_score'])) {
        $customScoreInput = trim($_POST['custom_score'] ?? '');
        // setCustomScore() writes the column and its vendor_custom_score_history
        // row in one transaction (the history feeds GET /api/v2/vendors/score-history).
        if ($customScoreInput === '' || $customScoreInput === 'null') {
            // Un-score: set to NULL
            try {
                $srsService->setCustomScore((int)$vendorId, null, (int)$user['id']);
                $auth->audit($user['id'], 'vendor_custom_score_cleared', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['custom_score' => $vendor['custom_score'] ?? null]
                ]);
                $success = 'Custom score has been removed.';
            } catch (Throwable $e) {
                error_log('Custom score clear failed for vendor ' . (int)$vendorId . ': ' . $e->getMessage());
                $error = 'Custom score could not be removed.';
            }
        } elseif (!preg_match('/^\d{1,3}$/', $customScoreInput) || (int)$customScoreInput < 1 || (int)$customScoreInput > 100) {
            $error = 'Custom score must be between 1 and 100.';
        } else {
            $customScoreVal = (int)$customScoreInput;
            try {
                $srsService->setCustomScore((int)$vendorId, $customScoreVal, (int)$user['id']);
                $auth->audit($user['id'], 'vendor_custom_score_updated', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['custom_score' => $vendor['custom_score'] ?? null],
                    'new' => ['custom_score' => $customScoreVal]
                ]);
                $success = 'Custom score updated to ' . $customScoreVal . '.';
            } catch (Throwable $e) {
                error_log('Custom score update failed for vendor ' . (int)$vendorId . ': ' . $e->getMessage());
                $error = 'Custom score could not be saved.';
            }
        }
        // Re-fetch vendor data after custom score change
        $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
    }
}
