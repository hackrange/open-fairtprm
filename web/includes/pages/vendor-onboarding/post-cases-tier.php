<?php
// vendor-onboarding: form handlers: case and reply edits, tier, CCPA flag, rescore, template start.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_scheduled_action_note']) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $noteId = intval($_POST['note_id'] ?? 0);
        $saId = intval($_POST['scheduled_action_id'] ?? 0);
        $noteRow = $noteId > 0 ? $db->fetchOne(
            "SELECT a.id, a.created_by FROM cyber_todo_activities a
             JOIN vendor_scheduled_actions sa ON a.reference_id = sa.id
             WHERE a.id = :id AND a.reference_type = 'vendor_scheduled_actions' AND sa.request_id = :rid",
            [':id' => $noteId, ':rid' => $requestId]
        ) : null;
        if (!$noteRow) {
            $error = t('vendor-onboarding.err_status_note_not_found');
        } elseif (!$isAdmin && intval($noteRow['created_by']) !== intval($user['id'])) {
            $error = t('vendor-onboarding.err_delete_own_status_notes');
        } else {
            try {
                if ($isAdmin) {
                    $db->query("DELETE FROM cyber_todo_activities WHERE id = :id", [':id' => $noteId]);
                } else {
                    $db->query("DELETE FROM cyber_todo_activities WHERE id = :id AND created_by = :uid", [':id' => $noteId, ':uid' => $user['id']]);
                }
                $auth->audit($user['id'], 'scheduled_action_delete_note', 'cyber_todo_activities', $noteId, ['new' => ['vendor_request_id' => $requestId, 'scheduled_action_id' => $saId]]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&action_id=' . $saId . '&success_action=7');
            } catch (Exception $e) {
                error_log('Delete scheduled action note error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_delete_note_failed');
            }
        }
    }
}

// ============================================================
// CASE / REPLY EDIT + DELETE HANDLERS (author-only)
// A note's author may edit or delete their own case or reply. Ownership
// (created_by) AND vendor scope (reference_type/reference_id) are re-checked
// server-side -- mirroring the cyber-todo activity edit/delete model -- so a
// forged id cannot touch another user's note or a note on another vendor even
// with a scraped CSRF token. The created_by guard is repeated in the write's
// WHERE clause as defense in depth.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_case']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $editCaseId = intval($_POST['case_id'] ?? 0);
        $newTitle = trim($security->cleanInput($_POST['note_title'] ?? ''));
        $newDescription = trim($security->cleanInput($_POST['note_description'] ?? ''));
        if ($editCaseId <= 0) {
            $error = t('vendor-onboarding.err_invalid_case');
        } elseif (empty($newTitle)) {
            $error = t('vendor-onboarding.err_note_title_required');
        } else {
            try {
                $caseRow = $db->fetchOne(
                    "SELECT id, created_by, status FROM cyber_todo_activities WHERE id = :id AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (parent_id IS NULL OR parent_id = 0)",
                    [':id' => $editCaseId, ':rid' => $requestId]
                );
                if (!$caseRow) {
                    $error = t('vendor-onboarding.err_case_not_found');
                } elseif (!$isAdmin && intval($caseRow['created_by']) !== intval($user['id'])) {
                    $error = t('vendor-onboarding.err_edit_own_cases');
                } elseif ($caseRow['status'] === 'closed') {
                    $error = t('vendor-onboarding.err_closed_case_edit');
                } else {
                    // Administrators may edit any case; authors only their own (guard kept in WHERE).
                    if ($isAdmin) {
                        $db->query(
                            "UPDATE cyber_todo_activities SET title = :title, description = :description, updated_at = NOW() WHERE id = :id",
                            [':title' => $newTitle, ':description' => $newDescription, ':id' => $editCaseId]
                        );
                    } else {
                        $db->query(
                            "UPDATE cyber_todo_activities SET title = :title, description = :description, updated_at = NOW() WHERE id = :id AND created_by = :uid",
                            [':title' => $newTitle, ':description' => $newDescription, ':id' => $editCaseId, ':uid' => $user['id']]
                        );
                    }
                    $auth->audit($user['id'], 'case_edit_note', 'cyber_todo_activities', $editCaseId, [
                        'new' => ['title' => $newTitle, 'vendor_request_id' => $requestId]
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                }
            } catch (Exception $e) {
                error_log('Edit case error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_update_case_failed');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_case']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $deleteCaseId = intval($_POST['case_id'] ?? 0);
        if ($deleteCaseId <= 0) {
            $error = t('vendor-onboarding.err_invalid_case');
        } else {
            try {
                $caseRow = $db->fetchOne(
                    "SELECT id, created_by, status FROM cyber_todo_activities WHERE id = :id AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (parent_id IS NULL OR parent_id = 0)",
                    [':id' => $deleteCaseId, ':rid' => $requestId]
                );
                if (!$caseRow) {
                    $error = t('vendor-onboarding.err_case_not_found');
                } elseif (!$isAdmin && intval($caseRow['created_by']) !== intval($user['id'])) {
                    $error = t('vendor-onboarding.err_delete_own_cases');
                } elseif ($caseRow['status'] === 'closed') {
                    $error = t('vendor-onboarding.err_closed_case_delete');
                } else {
                    // For a non-admin author, don't let a delete destroy other users'
                    // responses -- if anyone else replied, the thread is shared and must
                    // be Closed, not deleted. Administrators may remove the whole thread.
                    $otherReply = null;
                    if (!$isAdmin) {
                        $otherReply = $db->fetchOne(
                            "SELECT id FROM cyber_todo_activities WHERE parent_id = :pid AND reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND created_by != :uid LIMIT 1",
                            [':pid' => $deleteCaseId, ':rid' => $requestId, ':uid' => $user['id']]
                        );
                    }
                    if ($otherReply) {
                        $error = t('vendor-onboarding.err_case_has_responses');
                    } else {
                        // Remove the case and all of its replies (admin), or the author's
                        // own case + own replies (non-admin -- guaranteed no others above).
                        $db->query(
                            "DELETE FROM cyber_todo_activities WHERE reference_type = 'vendor_onboarding_requests' AND reference_id = :rid AND (id = :id OR parent_id = :pid)",
                            [':rid' => $requestId, ':id' => $deleteCaseId, ':pid' => $deleteCaseId]
                        );
                        $auth->audit($user['id'], 'case_delete_note', 'cyber_todo_activities', $deleteCaseId, [
                            'new' => ['vendor_request_id' => $requestId, 'as_admin' => $isAdmin ? 1 : 0]
                        ]);
                        redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                    }
                }
            } catch (Exception $e) {
                error_log('Delete case error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_delete_case_failed');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_reply']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $editReplyId = intval($_POST['reply_id'] ?? 0);
        $newDescription = trim($security->cleanInput($_POST['reply_description'] ?? ''));
        if ($editReplyId <= 0) {
            $error = t('vendor-onboarding.err_invalid_reply');
        } elseif (empty($newDescription)) {
            $error = t('vendor-onboarding.err_reply_text_required');
        } else {
            try {
                $replyRow = $db->fetchOne(
                    "SELECT a.id, a.created_by, p.status AS parent_status
                     FROM cyber_todo_activities a
                     JOIN cyber_todo_activities p ON a.parent_id = p.id
                     WHERE a.id = :id AND a.reference_type = 'vendor_onboarding_requests' AND a.reference_id = :rid AND a.parent_id IS NOT NULL AND a.parent_id > 0",
                    [':id' => $editReplyId, ':rid' => $requestId]
                );
                if (!$replyRow) {
                    $error = t('vendor-onboarding.err_reply_not_found');
                } elseif (!$isAdmin && intval($replyRow['created_by']) !== intval($user['id'])) {
                    $error = t('vendor-onboarding.err_edit_own_replies');
                } elseif ($replyRow['parent_status'] === 'closed') {
                    $error = t('vendor-onboarding.err_closed_case_response_edit');
                } else {
                    if ($isAdmin) {
                        $db->query(
                            "UPDATE cyber_todo_activities SET description = :description, updated_at = NOW() WHERE id = :id",
                            [':description' => $newDescription, ':id' => $editReplyId]
                        );
                    } else {
                        $db->query(
                            "UPDATE cyber_todo_activities SET description = :description, updated_at = NOW() WHERE id = :id AND created_by = :uid",
                            [':description' => $newDescription, ':id' => $editReplyId, ':uid' => $user['id']]
                        );
                    }
                    $auth->audit($user['id'], 'case_edit_reply', 'cyber_todo_activities', $editReplyId, [
                        'new' => ['vendor_request_id' => $requestId]
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                }
            } catch (Exception $e) {
                error_log('Edit reply error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_update_reply_failed');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_reply']) && $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } else {
        $deleteReplyId = intval($_POST['reply_id'] ?? 0);
        if ($deleteReplyId <= 0) {
            $error = t('vendor-onboarding.err_invalid_reply');
        } else {
            try {
                $replyRow = $db->fetchOne(
                    "SELECT a.id, a.created_by, p.status AS parent_status
                     FROM cyber_todo_activities a
                     JOIN cyber_todo_activities p ON a.parent_id = p.id
                     WHERE a.id = :id AND a.reference_type = 'vendor_onboarding_requests' AND a.reference_id = :rid AND a.parent_id IS NOT NULL AND a.parent_id > 0",
                    [':id' => $deleteReplyId, ':rid' => $requestId]
                );
                if (!$replyRow) {
                    $error = t('vendor-onboarding.err_reply_not_found');
                } elseif (!$isAdmin && intval($replyRow['created_by']) !== intval($user['id'])) {
                    $error = t('vendor-onboarding.err_delete_own_replies');
                } elseif ($replyRow['parent_status'] === 'closed') {
                    $error = t('vendor-onboarding.err_closed_case_response_delete');
                } else {
                    if ($isAdmin) {
                        $db->query(
                            "DELETE FROM cyber_todo_activities WHERE id = :id",
                            [':id' => $deleteReplyId]
                        );
                    } else {
                        $db->query(
                            "DELETE FROM cyber_todo_activities WHERE id = :id AND created_by = :uid",
                            [':id' => $deleteReplyId, ':uid' => $user['id']]
                        );
                    }
                    $auth->audit($user['id'], 'case_delete_reply', 'cyber_todo_activities', $deleteReplyId, [
                        'new' => ['vendor_request_id' => $requestId]
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&tab=notes');
                }
            } catch (Exception $e) {
                error_log('Delete reply error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_delete_reply_failed');
            }
        }
    }
}

// ============================================================
// FORM SUBMISSION HANDLING
// This is the big POST handler that processes saves, submissions,
// deletions, deactivations, status changes, and stakeholder
// reassignments. It's basically a Swiss Army knife of form processing.
// ============================================================
// TIER CHANGE -- handled separately from the main form because it uses a modal,
// not the main save flow. Same audit-trail logic as vendor-srs-details.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_tier']) && $canEditTier && $editMode && $requestId > 0) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf_retry');
    } else {
        $newTier = $_POST['new_tier'] ?? '';
        $justification = trim($_POST['tier_justification'] ?? '');

        if (!in_array($newTier, ['', '1', '2', '3'])) {
            $error = t('vendor-onboarding.err_invalid_tier');
        } elseif (empty($justification)) {
            $error = t('vendor-onboarding.err_tier_justification_required');
        } else {
            try {
                $oldTier = $request['vendor_tier'] ?? '';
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
                    'additional_information' => ($request['additional_information'] ?? '') . $logEntry
                ], 'id = :id', [':id' => $requestId]);
                $auth->audit($user['id'], 'vendor_tier_update', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['vendor_tier' => $oldTier],
                    'new' => ['vendor_tier' => $newTier, 'justification' => $justification]
                ]);

                $success = t('vendor-onboarding.ok_tier_updated');
                // Refresh request data so the page shows the new tier
                $request = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $requestId]
                );
            } catch (Exception $e) {
                error_log('Tier update error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_update_tier_failed');
            }
        }
    }
}

// CCPA status set by hand (admin / cyber_tprm only, CCPA module on). A manual
// setting overrides the onboarding scoping answers until it is reset to
// "Use onboarding answers". Audited; a vendor newly in scope is announced to legal.
$ccpaModuleOn = VendorAssessmentService::moduleEnabled('ccpa');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ccpa_flag']) && $canEditTier && $ccpaModuleOn && $editMode && $requestId > 0) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf_retry');
    } else {
        $ccpaChoice = (string)($_POST['ccpa_flag'] ?? '');
        $ccpaRiskIn = (string)($_POST['ccpa_risk'] ?? '');
        $ccpaReason = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($_POST['ccpa_reason'] ?? '')));
        if (!in_array($ccpaChoice, ['yes', 'no', 'auto'], true) || ($ccpaChoice === 'yes' && !in_array($ccpaRiskIn, ['high', 'standard'], true))) {
            $error = t('ccpa.err_invalid_choice');
        } elseif ($ccpaReason === '') {
            $error = t('ccpa.err_reason_required');
        } else {
            try {
                $ccpaOld = [
                    'ccpa_in_scope' => $request['ccpa_in_scope'] ?? '',
                    'ccpa_risk' => $request['ccpa_risk'] ?? null,
                    'ccpa_flag_source' => $request['ccpa_flag_source'] ?? null,
                ];
                if ($ccpaChoice === 'auto') {
                    $ccpaScope = VendorAssessmentService::ccpaScopeFromAnswers($request);
                    $ccpaNew = [
                        'ccpa_in_scope' => $ccpaScope['in_scope'],
                        'ccpa_risk' => $ccpaScope['risk'],
                        'ccpa_flag_source' => $ccpaScope['in_scope'] === '' ? null : 'onboarding',
                    ];
                } else {
                    $ccpaScope = VendorAssessmentService::ccpaScopeFromAnswers($request);
                    $ccpaNew = [
                        'ccpa_in_scope' => $ccpaChoice,
                        'ccpa_risk' => $ccpaChoice === 'yes' ? $ccpaRiskIn : null,
                        'ccpa_flag_source' => 'manual',
                    ];
                }
                $db->update('vendor_onboarding_requests', $ccpaNew + [
                    'ccpa_flag_updated_by' => (int)$user['id'],
                    'ccpa_flag_updated_at' => gmdate('Y-m-d H:i:s'),
                ], 'id = :id', [':id' => $requestId]);
                $auth->audit($user['id'], 'vendor_ccpa_update', 'vendor_onboarding_requests', $requestId, [
                    'old' => $ccpaOld,
                    'new' => $ccpaNew + ['reason' => mb_substr($ccpaReason, 0, 1000)],
                ]);
                if ($ccpaNew['ccpa_in_scope'] === 'yes' && $ccpaOld['ccpa_in_scope'] !== 'yes') {
                    VendorAssessmentService::notifyLegalCcpaInScope($db, $request,
                        ['risk' => $ccpaNew['ccpa_risk'], 'roles' => $ccpaScope['roles'] ?? []]);
                }
                $success = t('ccpa.ok_updated');
                $request = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
            } catch (Exception $e) {
                error_log('CCPA flag update error: ' . $e->getMessage());
                $error = t('ccpa.err_update_failed');
            }
        }
    }
}

// Handle rescore from Risks tab
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['rescore']) || isset($_POST['rescore_upguard']) || isset($_POST['rescore_shodan'])) && $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM)) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf');
    } elseif (($request['status'] ?? '') === 'inactive') {
        $error = t('vendor-onboarding.err_score_inactive_vendor');
    } elseif (empty($request['vendor_domain'])) {
        $error = t('vendor-onboarding.err_score_no_domain');
    } elseif (!$upguardAvailable && !$shodanAvailable) {
        $error = t('vendor-onboarding.err_no_srs_integration');
    } else {
        $scoreType = 'all';
        if (isset($_POST['rescore_upguard'])) $scoreType = 'upguard';
        elseif (isset($_POST['rescore_shodan'])) $scoreType = 'shodan';

        $useCron = false;
        if ($scoreType === 'upguard') $useCron = $upguardUseCron;
        elseif ($scoreType === 'shodan') $useCron = $shodanUseCron;
        else $useCron = ($upguardUseCron || $shodanUseCron);

        if ($useCron) {
            $statusLabel = $scoreType === 'all' ? 'rescoring' : 'rescoring_' . $scoreType;
            $db->query(
                'UPDATE vendor_onboarding_requests SET rescore_status = ?, rescore_started_at = NOW(), rescore_result = NULL WHERE id = ?',
                [$statusLabel, $requestId]
            );
            header('Location: vendor-onboarding.php?id=' . $requestId . '&tab=risks');
            exit;
        }

        // Realtime scoring
        $domain = $request['vendor_domain'];
        $messages = [];
        $scoreErrors = [];

        if (($scoreType === 'all' || $scoreType === 'upguard') && $upguardAvailable) {
            try {
                $result = $srsService->scoreVendor($requestId, $domain, $request['vendor_name']);
                if ($result) {
                    $messages[] = $upguardDisplayName . ": {$result['score']} ({$result['grade']})";
                } else {
                    $scoreErrors[] = $upguardDisplayName . ': ' . ($srsService->getLastError() ?? 'Unknown error');
                }
            } catch (Exception $e) {
                $scoreErrors[] = $upguardDisplayName . ': ' . $e->getMessage();
            }
        }

        if (($scoreType === 'all' || $scoreType === 'shodan') && $shodanAvailable) {
            try {
                $shodanResult = $shodanService->scoreVendor($requestId, $domain);
                if ($shodanResult) {
                    $messages[] = $shodanDisplayName . ": {$shodanResult['score']} ({$shodanResult['grade']})";
                } else {
                    $scoreErrors[] = $shodanDisplayName . ': ' . ($shodanService->getLastError() ?? 'Unknown error');
                }
            } catch (Exception $e) {
                $scoreErrors[] = $shodanDisplayName . ': ' . $e->getMessage();
            }
        }

        if (!empty($messages)) $success = implode(' | ', $messages);
        if (!empty($scoreErrors)) $error = 'ERRORS: ' . implode(' | ', $scoreErrors);

        if (!empty($messages)) {
            try {
                $auth->audit($user['id'], 'vendor_rescore', 'vendor_onboarding_requests', $requestId, [
                    'new' => ['results' => implode(' | ', $messages)]
                ]);
            } catch (Exception $e) {}
        }

        // Re-fetch vendor data after scoring
        $request = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
    }
}

// Handle template-based onboarding: create draft vendor record + assessment, then redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_template_onboarding']) && !$editMode && $canCreate) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = t('vendor-onboarding.err_invalid_request_retry');
    } else {
        $selectedTemplateId = intval($_POST['template_id'] ?? 0);
        // Only an active onboarding template can start a new vendor here.
        $startTpl = $selectedTemplateId > 0 ? $db->fetchOne(
            "SELECT id FROM assessment_templates WHERE id = :id AND category = 'onboarding' AND is_active = 1",
            [':id' => $selectedTemplateId]) : null;
        if (!$startTpl) {
            $selectedTemplateId = 0;
            $error = t('vendor-onboarding.err_invalid_request_retry');
        }
        if ($selectedTemplateId > 0) {
            // Create draft vendor record
            $newRequestId = $db->insert('vendor_onboarding_requests', [
                'status' => 'draft',
                'created_by' => $user['id'],
                'last_autosave' => date('Y-m-d H:i:s'),
            ]);
            // Stakeholder ownership
            $db->insert('vendor_onboarding_stakeholders', [
                'request_id' => $newRequestId,
                'user_id' => $user['id'],
                'role' => 'owner',
                'assigned_by' => $user['id']
            ]);
            // Create assessment and redirect
            if (!class_exists('VendorAssessmentService')) {
                require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
            }
            $svc = new VendorAssessmentService();
            $result = $svc->createAssessment(
                $selectedTemplateId, '(New Vendor)',
                $user['email'] ?? '', $user['full_name'] ?? '', $user['email'] ?? '',
                $newRequestId, $user['id'], 365
            );
            redirect('vendor-assessment.php?token=' . $result['uuid']);
        }
    }
}
