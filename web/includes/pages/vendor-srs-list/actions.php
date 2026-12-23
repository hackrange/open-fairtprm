<?php
// vendor-srs-list.php: POST actions: rescore, score selected, re-tier, add case, evaluate selected. Included in place;
// runs in the page's scope.
// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-srs-list.err_invalid_request');
    } elseif ($isAuditor && !$isAdmin && !$isCyberTPRM && !Session::getInstance()->get('is_super_admin')) {
        // An auditor reads this page. Every action on it changes a vendor or starts a paid scan.
        http_response_code(403);
        $error = t('reports.auditor_read_only');
    } elseif (isset($_POST['rescore_vendor_id'])) {
        // Individual vendor rescore (supports provider selection)
        $vendorId = intval($_POST['rescore_vendor_id']);
        $provider = $_POST['rescore_provider'] ?? 'all';
        $useUpguard = in_array($provider, ['all', 'upguard']) && $srsAvailable;
        $useShodan = in_array($provider, ['all', 'shodan']) && $shodanAvailable;

        if (!$useUpguard && !$useShodan) {
            $error = t('vendor-srs-list.err_provider_unavailable');
        } else {
            $vendor = $db->fetchOne(
                'SELECT id, vendor_name, vendor_domain, status FROM vendor_onboarding_requests WHERE id = :id',
                [':id' => $vendorId]
            );

            if ($vendor && ($vendor['status'] ?? '') === 'inactive') {
                $error = t('vendor-srs-list.err_inactive_vendor');
            } elseif ($vendor && !empty($vendor['vendor_domain'])) {
                // Determine if cron mode applies
                $useCron = false;
                if ($provider === 'upguard') $useCron = $upguardUseCron;
                elseif ($provider === 'shodan') $useCron = $shodanUseCron;
                else $useCron = ($upguardUseCron || $shodanUseCron);

                if ($useCron) {
                    // CRON MODE: Queue the job — cron/rescore-queue.php picks it up
                    $statusLabel = $provider === 'all' ? 'rescoring' : 'rescoring_' . $provider;
                    $db->query(
                        'UPDATE vendor_onboarding_requests SET rescore_status = ?, rescore_started_at = NOW(), rescore_result = NULL WHERE id = ?',
                        [$statusLabel, $vendorId]
                    );
                    $success = t('vendor-srs-list.success_scoring_queued_one', $vendor['vendor_name']);
                } else {
                    // REALTIME MODE: Score synchronously
                    $messages = [];
                    $errors = [];
                    $outsideName = $srsService->getScoringConfig()['display_name'];
                    $scannerName = $shodanService->getScoringConfig()['display_name'];

                    if ($useUpguard) {
                        $result = $srsService->scoreVendor($vendorId, $vendor['vendor_domain'], $vendor['vendor_name']);
                        if ($result) {
                            $messages[] = "{$outsideName}: {$result['score']} ({$result['grade']})";
                        } else {
                            $errors[] = $outsideName . ': ' . ($srsService->getLastError() ?? 'Unknown error');
                        }
                    }

                    if ($useShodan) {
                        try {
                            $shodanResult = $shodanService->scoreVendor($vendorId, $vendor['vendor_domain']);
                            if ($shodanResult) {
                                $messages[] = "{$scannerName}: {$shodanResult['score']} ({$shodanResult['grade']})";
                            } else {
                                $errors[] = $scannerName . ': ' . ($shodanService->getLastError() ?? 'Unknown error');
                            }
                        } catch (Exception $e) {
                            $errors[] = $scannerName . ': ' . $e->getMessage();
                        }
                    }

                    // Refresh favicon while we're at it
                    try {
                        require_once __DIR__ . '/../../classes/FaviconService.php';
                        $faviconService = new FaviconService();
                        $favicon = $faviconService->fetchFavicon($vendor['vendor_domain']);
                        if ($favicon) {
                            $db->query(
                                'UPDATE vendor_onboarding_requests SET vendor_favicon = ?, vendor_favicon_mime = ? WHERE id = ?',
                                [$favicon['data'], $favicon['mime'], $vendorId]
                            );
                        }
                    } catch (Exception $e) {
                        // Non-critical -- don't report favicon failures to the user
                    }

                    // If any provider scored successfully, ensure last_srs_score_at is set
                    // (ShodanService doesn't update this field, causing perpetual "Needs Rescore")
                    if (!empty($messages)) {
                        $db->query(
                            'UPDATE vendor_onboarding_requests SET last_srs_score_at = NOW() WHERE id = ?',
                            [$vendorId]
                        );
                        $success = t('vendor-srs-list.success_vendor_scored_prefix', $vendor['vendor_name']) . implode(' | ', $messages);
                    }
                    if (!empty($errors)) {
                        $error = t('vendor-srs-list.err_some_scoring_failed') . implode(' | ', $errors);
                    }
                }
            } else {
                $error = t('vendor-srs-list.err_vendor_no_domain');
            }
        }
    } elseif (isset($_POST['score_selected'])) {
        // Score selected vendors (checkbox bulk action)
        $selectedIds = array_filter(array_map('intval', explode(',', $_POST['selected_vendor_ids'] ?? '')));
        if (empty($selectedIds)) {
            $error = t('vendor-srs-list.err_no_vendors_scoring');
        } else {
            $placeholders = implode(',', $selectedIds);
            $vendors = $db->fetchAll(
                "SELECT id, vendor_name, vendor_domain FROM vendor_onboarding_requests WHERE id IN ($placeholders) AND vendor_domain IS NOT NULL AND vendor_domain != '' AND status != 'inactive'"
            );

            if (empty($vendors)) {
                $error = t('vendor-srs-list.err_no_valid_vendors_domains');
            } else {
                $useCronSelected = ($upguardUseCron || $shodanUseCron);

                if ($useCronSelected) {
                    $queued = 0;
                    foreach ($vendors as $v) {
                        $db->query(
                            'UPDATE vendor_onboarding_requests SET rescore_status = ?, rescore_started_at = NOW(), rescore_result = NULL WHERE id = ? AND rescore_status IS NULL',
                            ['rescoring', $v['id']]
                        );
                        $queued++;
                    }
                    $success = t('vendor-srs-list.success_scoring_queued_many', $queued);
                } else {
                    $scored = 0;
                    $failed = 0;
                    require_once __DIR__ . '/../../classes/FaviconService.php';
                    $faviconService = new FaviconService();

                    foreach ($vendors as $v) {
                        if ($srsAvailable) {
                            try {
                                $result = $srsService->scoreVendor($v['id'], $v['vendor_domain'], $v['vendor_name']);
                                if ($result) $scored++; else $failed++;
                            } catch (Exception $e) {
                                $failed++;
                            }
                        }
                        if ($shodanAvailable) {
                            try {
                                $sResult = $shodanService->scoreVendor($v['id'], $v['vendor_domain']);
                                if ($sResult && !$srsAvailable) $scored++;
                                elseif (!$sResult && !$srsAvailable) $failed++;
                            } catch (Exception $e) {
                                if (!$srsAvailable) $failed++;
                            }
                        }
                        try {
                            $favicon = $faviconService->fetchFavicon($v['vendor_domain']);
                            if ($favicon) {
                                $db->query(
                                    'UPDATE vendor_onboarding_requests SET vendor_favicon = ?, vendor_favicon_mime = ? WHERE id = ?',
                                    [$favicon['data'], $favicon['mime'], $v['id']]
                                );
                            }
                        } catch (Exception $e) {}
                        $db->query(
                            'UPDATE vendor_onboarding_requests SET last_srs_score_at = COALESCE(last_srs_score_at, NOW()) WHERE id = ? AND (current_srs_score IS NOT NULL OR current_shodan_score IS NOT NULL)',
                            [$v['id']]
                        );
                    }
                    $success = t('vendor-srs-list.success_scoring_complete', $scored, $failed, count($vendors));
                }
            }
        }
    } elseif (isset($_POST['retier_selected'])) {
        // Re-tier selected vendors (bulk tier change)
        $selectedIds = array_filter(array_map('intval', explode(',', $_POST['retier_vendor_ids'] ?? '')));
        $newTier = $_POST['new_tier'] ?? '';
        $justification = trim($_POST['tier_justification'] ?? '');

        if (empty($selectedIds)) {
            $error = t('vendor-srs-list.err_no_vendors_retier');
        } elseif (!in_array($newTier, ['1', '2', '3'])) {
            $error = t('vendor-srs-list.err_invalid_tier');
        } elseif (empty($justification)) {
            $error = t('vendor-srs-list.err_justification_required');
        } else {
            $placeholders = implode(',', $selectedIds);
            $vendors = $db->fetchAll(
                "SELECT id, vendor_name, vendor_tier FROM vendor_onboarding_requests WHERE id IN ($placeholders)"
            );

            if (empty($vendors)) {
                $error = t('vendor-srs-list.err_no_valid_vendors');
            } else {
                $updated = 0;
                foreach ($vendors as $v) {
                    $oldTier = $v['vendor_tier'];
                    if ($oldTier === $newTier) continue;

                    $db->query(
                        'UPDATE vendor_onboarding_requests SET vendor_tier = ? WHERE id = ?',
                        [$newTier, $v['id']]
                    );

                    $auth->audit($user['id'], 'vendor_retier', 'vendor_onboarding_requests', $v['id'], [
                        'old' => ['vendor_tier' => $oldTier],
                        'new' => ['vendor_tier' => $newTier],
                        'justification' => $justification
                    ]);

                    $updated++;
                }

                $tierNames = ['1' => 'Tier 1', '2' => 'Tier 2', '3' => 'Tier 3'];
                $success = t('vendor-srs-list.success_vendors_retiered', $updated, $tierNames[$newTier]);
            }
        }
    } elseif (isset($_POST['add_case']) && ($isAdmin || $isCyberTPRM)) {
        // Add a case note for a vendor from the SRS list
        $caseVendorId = intval($_POST['case_vendor_id'] ?? 0);
        $caseTitle = trim($security->cleanInput($_POST['case_title'] ?? ''));
        $caseDescription = trim($security->cleanInput($_POST['case_description'] ?? ''));
        $caseDueDate = trim($security->cleanInput($_POST['case_due_date'] ?? ''));
        $caseAssignedTo = intval($_POST['case_assigned_to'] ?? 0);

        if ($caseVendorId <= 0) {
            $error = t('vendor-srs-list.err_invalid_vendor');
        } elseif (empty($caseTitle)) {
            $error = t('vendor-srs-list.err_case_title_required');
        } else {
            // Validate the vendor exists
            $caseVendor = $db->fetchOne(
                'SELECT id, vendor_name FROM vendor_onboarding_requests WHERE id = :id',
                [':id' => $caseVendorId]
            );
            if (!$caseVendor) {
                $error = t('vendor-srs-list.err_vendor_not_found');
            } else {
                // Validate assignee belongs to an allowed group
                $allowedCaseGroups = 'cyber_tprm,administrator';
                if ($caseAssignedTo > 0) {
                    $validAssignee = false;
                    try {
                        $assigneeGroups = $acl->getUserGroups($caseAssignedTo);
                        $allowedList = array_filter(array_map('trim', explode(',', $allowedCaseGroups)));
                        foreach ($assigneeGroups as $ag) {
                            $groupName = $ag['group_name'] ?? ($ag['name'] ?? '');
                            if (in_array($groupName, $allowedList)) {
                                $validAssignee = true;
                                break;
                            }
                        }
                    } catch (Exception $e) {}
                    if (!$validAssignee) {
                        $caseAssignedTo = 0;
                    }
                }

                try {
                    $insertData = [
                        'todo_type' => 'custom',
                        'reference_type' => 'vendor_onboarding_requests',
                        'reference_id' => $caseVendorId,
                        'activity_type' => 'note',
                        'title' => $caseTitle,
                        'description' => $caseDescription,
                        'status' => 'open',
                        'created_by' => $user['id']
                    ];
                    if (!empty($caseDueDate)) {
                        $insertData['due_date'] = $caseDueDate;
                    }
                    if ($caseAssignedTo > 0) {
                        $insertData['assigned_to'] = $caseAssignedTo;
                    }
                    $db->insert('cyber_todo_activities', $insertData);
                    $auth->audit($user['id'], 'case_add_note', 'cyber_todo_activities', $caseVendorId, [
                        'new' => ['title' => $caseTitle, 'assigned_to' => $caseAssignedTo ?: null, 'vendor_request_id' => $caseVendorId]
                    ]);
                    $success = t('vendor-srs-list.success_case_created', $caseVendor['vendor_name']);
                } catch (Exception $e) {
                    error_log('Add case error (SRS list): ' . $e->getMessage());
                    $error = t('vendor-srs-list.err_case_create_failed');
                }
            }
        }
    } elseif ((isset($_POST['create_ai_risk']) || isset($_POST['update_ai_risk'])) && ($isAdmin || $isCyberTPRM || $acl->hasGroup('cyber_grc'))) {
        // Create or update the "Uses AI" risk register entry for a vendor
        $aiVid = intval($_POST['ai_risk_vendor_id'] ?? 0);
        $vRow = $aiVid > 0 ? $db->fetchOne('SELECT id, vendor_name FROM vendor_onboarding_requests WHERE id = :id', [':id' => $aiVid]) : null;
        if (!$vRow) {
            $error = t('vendor-srs-list.err_invalid_vendor');
        } else {
            $aiTitle = trim($security->cleanInput($_POST['ai_risk_title'] ?? ''));
            if ($aiTitle === '') {
                $aiTitle = $vRow['vendor_name'] . ' - Uses AI in their services';
            }

            // Resolve owner: explicit id preferred, fall back to name lookup limited to cyber_grc/cyber_tprm
            $aiOwnerId = intval($_POST['ai_risk_owner_id'] ?? 0);
            if ($aiOwnerId <= 0 && !empty($_POST['ai_risk_owner_name'])) {
                $ownerNameQuery = trim($security->cleanInput($_POST['ai_risk_owner_name']));
                if ($ownerNameQuery !== '') {
                    $ownerRow = $db->fetchOne(
                        "SELECT DISTINCT u.id FROM users u
                         JOIN user_acl_groups uag ON uag.user_id = u.id
                         JOIN acl_groups ag ON ag.id = uag.group_id
                         WHERE u.is_active = 1 AND u.full_name = :n
                           AND ag.group_name IN ('cyber_grc','cyber_tprm')
                         LIMIT 1",
                        [':n' => $ownerNameQuery]
                    );
                    if ($ownerRow) $aiOwnerId = (int)$ownerRow['id'];
                }
            }
            if ($aiOwnerId > 0) {
                $ownerChk = $db->fetchOne(
                    "SELECT 1 FROM user_acl_groups uag
                     JOIN acl_groups ag ON ag.id = uag.group_id
                     WHERE uag.user_id = :uid AND ag.group_name IN ('cyber_grc','cyber_tprm')
                     LIMIT 1",
                    [':uid' => $aiOwnerId]
                );
                if (!$ownerChk) $aiOwnerId = 0;
            }

            $likelihoodNumeric = ['rare'=>1,'unlikely'=>2,'possible'=>3,'likely'=>4,'almost_certain'=>5];
            $impactNumeric = ['insignificant'=>1,'minor'=>2,'moderate'=>3,'major'=>4,'catastrophic'=>5];
            $aiLikelihood = $_POST['ai_risk_likelihood'] ?? 'possible';
            $aiImpact = $_POST['ai_risk_impact'] ?? 'moderate';
            if (!isset($likelihoodNumeric[$aiLikelihood])) $aiLikelihood = 'possible';
            if (!isset($impactNumeric[$aiImpact])) $aiImpact = 'moderate';
            $aiInherent = $likelihoodNumeric[$aiLikelihood] * $impactNumeric[$aiImpact];
            $aiResidual = (isset($_POST['ai_risk_residual']) && $_POST['ai_risk_residual'] !== '')
                ? (float)$_POST['ai_risk_residual'] : $aiInherent;

            $allowedTreatment = ['accept','mitigate','transfer','avoid'];
            $aiTreatment = $_POST['ai_risk_treatment'] ?? 'mitigate';
            if (!in_array($aiTreatment, $allowedTreatment, true)) $aiTreatment = 'mitigate';

            $allowedCats = ['strategic','operational','financial','compliance','reputational','technology','third_party'];
            $aiCategory = $_POST['ai_risk_category'] ?? 'technology';
            if (!in_array($aiCategory, $allowedCats, true)) $aiCategory = 'technology';

            $allowedStatus = ['identified','assessing','treating','monitoring','closed'];
            $aiStatus = $_POST['ai_risk_status'] ?? 'identified';
            if (!in_array($aiStatus, $allowedStatus, true)) $aiStatus = 'identified';

            $aiControlIdStr = null;
            if (!empty($_POST['ai_risk_control_ids'])) {
                $rawIds = is_array($_POST['ai_risk_control_ids'])
                    ? $_POST['ai_risk_control_ids']
                    : explode(',', $_POST['ai_risk_control_ids']);
                $cleanIds = array_values(array_filter(array_map('intval', $rawIds)));
                if (!empty($cleanIds)) $aiControlIdStr = implode(',', $cleanIds);
            }

            $aiData = [
                'title' => $aiTitle,
                'description' => trim($security->cleanInput($_POST['ai_risk_description'] ?? '')) ?: null,
                'risk_category' => $aiCategory,
                'likelihood' => $aiLikelihood,
                'impact' => $aiImpact,
                'inherent_risk_score' => $aiInherent,
                'residual_risk_score' => $aiResidual,
                'risk_treatment' => $aiTreatment,
                'treatment_plan' => trim($security->cleanInput($_POST['ai_risk_treatment_plan'] ?? '')) ?: null,
                'owner_user_id' => $aiOwnerId > 0 ? $aiOwnerId : null,
                'control_ids' => $aiControlIdStr,
                'status' => $aiStatus,
                'review_date' => !empty($_POST['ai_risk_review_date']) ? $_POST['ai_risk_review_date'] : null,
                'vendor_id' => $aiVid,
            ];

            // Look up existing AI risk for this vendor (link by vendor_id or fall back to title pattern)
            $existingAiRisk = $db->fetchOne(
                "SELECT id FROM grc_risk_register
                 WHERE (vendor_id = :vid OR title LIKE :pat)
                 ORDER BY (vendor_id = :vid_order) DESC
                 LIMIT 1",
                [
                    ':vid' => $aiVid,
                    ':vid_order' => $aiVid,
                    ':pat' => $vRow['vendor_name'] . ' - Uses AI in their services',
                ]
            );

            try {
                if ($existingAiRisk) {
                    $db->update('grc_risk_register', $aiData, 'id = :id', [':id' => (int)$existingAiRisk['id']]);
                    $auth->audit($user['id'], 'ai_risk_update', 'grc_risk_register', (int)$existingAiRisk['id'], [
                        'new' => ['vendor_id' => $aiVid, 'title' => $aiTitle]
                    ]);
                    $success = t('vendor-srs-list.success_ai_risk_updated', $vRow['vendor_name']);
                } else {
                    $lastRef = $db->fetchOne("SELECT risk_ref FROM grc_risk_register WHERE risk_ref LIKE 'RSK-%' ORDER BY id DESC LIMIT 1");
                    $newRef = $lastRef
                        ? 'RSK-' . str_pad((int)substr($lastRef['risk_ref'], 4) + 1, 3, '0', STR_PAD_LEFT)
                        : 'RSK-001';
                    $aiData['risk_ref'] = $newRef;
                    $aiData['created_by'] = (int)$user['id'];
                    $newId = $db->insert('grc_risk_register', $aiData);
                    $auth->audit($user['id'], 'ai_risk_create', 'grc_risk_register', (int)$newId, [
                        'new' => ['vendor_id' => $aiVid, 'title' => $aiTitle, 'risk_ref' => $newRef]
                    ]);
                    $success = t('vendor-srs-list.success_ai_risk_created', $vRow['vendor_name'], $newRef);
                }
            } catch (Exception $e) {
                error_log('AI risk save error: ' . $e->getMessage());
                $error = t('vendor-srs-list.err_ai_risk_save_failed');
            }
        }
    } elseif (isset($_POST['eval_selected'])) {
        // Mark selected vendors as Evaluation status
        $selectedIds = array_filter(array_map('intval', explode(',', $_POST['eval_vendor_ids'] ?? '')));
        if (empty($selectedIds)) {
            $error = t('vendor-srs-list.err_no_vendors_selected');
        } else {
            $placeholders = implode(',', $selectedIds);
            $vendors = $db->fetchAll(
                "SELECT id, vendor_name, vendor_id, status FROM vendor_onboarding_requests WHERE id IN ($placeholders)"
            );

            if (empty($vendors)) {
                $error = t('vendor-srs-list.err_no_valid_vendors');
            } else {
                $updated = 0;
                foreach ($vendors as $v) {
                    if ($v['status'] === 'evaluation') continue;

                    $updateData = ['status' => 'evaluation'];
                    if (empty($v['vendor_id'])) {
                        $updateData['vendor_id'] = 99999;
                    }

                    $db->update('vendor_onboarding_requests', $updateData, 'id = :id', [':id' => $v['id']]);

                    $auth->audit($user['id'], 'vendor_evaluation', 'vendor_onboarding_requests', $v['id'], [
                        'old' => ['status' => $v['status']],
                        'new' => ['status' => 'evaluation']
                    ]);

                    $updated++;
                }
                $success = t('vendor-srs-list.success_vendors_eval', $updated);
            }
        }
    }
}
