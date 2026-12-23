<?php
// fourth-party-risk.php: POST actions: waive or unwaive a CVE, mass waive, bulk assign an assessment. Included in
// place; runs in the page's scope.
// An auditor reads this page; waivers change a vendor's score. Refused here, not only left out of the page.
$fprReadOnly = $isAuditor && !$isAdmin && !$isCyberTPRM && !$isSuperAdmin;
// Handle single waive/unwaive CVE via AJAX POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['waive_single_cve', 'unwaive_single_cve'])) {
    header('Content-Type: application/json');
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => t('fourth-party-risk.api_csrf_invalid')]);
        exit;
    }
    if ($fprReadOnly) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => t('reports.auditor_read_only')]);
        exit;
    }
    $vid = intval($_POST['vendor_id'] ?? 0);
    $cve = strtoupper(trim($_POST['cve_id'] ?? ''));
    $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 1000);
    // The form key works once: every answer from here on carries the next one, so the page can act again.
    $fprAnswer = function (int $code, array $data) use ($security): never {
        http_response_code($code);
        echo json_encode($data + ['csrf_token' => $security->getCSRFToken()]);
        exit;
    };
    $fprVendor = $vid > 0 ? $db->fetchOne('SELECT vendor_name FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vid]) : null;
    if (!$fprVendor || !preg_match('/^CVE-\d{4}-\d+$/', $cve)) {
        $fprAnswer(400, ['success' => false, 'error' => t('fourth-party-risk.api_invalid_vendor_cve')]);
    }
    if ($_POST['action'] === 'waive_single_cve') {
        if ($reason === '') $fprAnswer(400, ['success' => false, 'error' => t('fourth-party-risk.api_reason_required')]);
        $result = $shodanService->addCveWaivers($vid, [$cve], $reason, $user['username']);
        if ($result['added'] < 1) $fprAnswer(409, ['success' => false, 'error' => t('fourth-party-risk.api_already_waived')]);
        $auth->audit($user['id'], 'waive_cve', 'vendor_shodan_cve_waivers', $vid, [
            'new' => ['vendor' => $fprVendor['vendor_name'], 'cve_id' => $cve, 'reason' => $reason],
        ]);
        $shodanService->recalculateScoreFromFindings($vid);
        $fprAnswer(200, ['success' => true, 'added' => 1, 'waived_by' => $user['username'], 'reason' => $reason]);
    }
    $waiver = $db->fetchOne(
        'SELECT id, reason, waived_by FROM vendor_shodan_cve_waivers WHERE vendor_onboarding_id = :vid AND cve_id = :cve',
        [':vid' => $vid, ':cve' => $cve]
    );
    if (!$waiver || !$shodanService->removeCveWaiver((int)$waiver['id'])) {
        $fprAnswer(404, ['success' => false, 'error' => t('fourth-party-risk.api_waiver_not_found')]);
    }
    $auth->audit($user['id'], 'unwaive_cve', 'vendor_shodan_cve_waivers', $vid, [
        'old' => ['vendor' => $fprVendor['vendor_name'], 'cve_id' => $cve, 'reason' => $waiver['reason'], 'waived_by' => $waiver['waived_by']],
    ]);
    $shodanService->recalculateScoreFromFindings($vid);
    $fprAnswer(200, ['success' => true, 'removed' => true]);
}

// Handle Mass Waive CVEs POST (before CSRF token generation so validation uses the old token)
$massWaiveMessage = '';
$massWaiveError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mass_waive_cves') {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $massWaiveError = t('fourth-party-risk.csrf_invalid');
    } elseif ($fprReadOnly) {
        http_response_code(403);
        $massWaiveError = t('reports.auditor_read_only');
    } else {
        $waiveVendorId = intval($_POST['vendor_id'] ?? 0);
        $waiveCveText = trim($_POST['cve_ids'] ?? '');
        $waiveReason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 1000);

        if (!$waiveVendorId) {
            $massWaiveError = t('fourth-party-risk.select_vendor_error');
        } elseif (empty($waiveCveText)) {
            $massWaiveError = t('fourth-party-risk.enter_cve_error');
        } elseif ($waiveReason === '') {
            http_response_code(400);
            $massWaiveError = t('fourth-party-risk.api_reason_required');
        } else {
            // Parse CVE IDs from textarea (one per line, or comma-separated)
            // Supports exact IDs (CVE-2024-38474) and wildcard prefixes (CVE-2007-*, CVE-2007-)
            $rawCves = preg_split('/[\s,]+/', $waiveCveText);
            $cveIds = [];
            $expandedCount = 0;
            foreach ($rawCves as $raw) {
                $raw = strtoupper(trim($raw));
                if (empty($raw)) continue;
                if (preg_match('/^CVE-\d{4}-\d+$/', $raw)) {
                    // Exact CVE ID
                    $cveIds[] = $raw;
                } elseif (preg_match('/^(CVE(?:-\d{0,4}(?:-\d*)?)?)[\-\*]*$/', $raw, $m)) {
                    // Wildcard prefix like CVE-2007-*, CVE-200*, CVE-*, CVE-2007
                    $matched = $shodanService->getCveIdsForVendorByPrefix($waiveVendorId, $m[1]);
                    $expandedCount += count($matched);
                    $cveIds = array_merge($cveIds, $matched);
                }
            }
            $cveIds = array_unique($cveIds);

            if (empty($cveIds)) {
                $massWaiveError = t('fourth-party-risk.no_matching_cve_error');
            } else {
                $result = $shodanService->addCveWaivers($waiveVendorId, $cveIds, $waiveReason, $user['username']);

                // Recalculate score in real time
                if ($result['added'] > 0) {
                    $shodanService->recalculateScoreFromFindings($waiveVendorId);
                }

                // Audit log
                $vendor = $db->fetchOne('SELECT vendor_name FROM vendor_onboarding_requests WHERE id = :id', [':id' => $waiveVendorId]);
                $vendorName = $vendor['vendor_name'] ?? 'ID:' . $waiveVendorId;
                try {
                    $db->insert('audit_log', [
                        'user_id' => $user['id'],
                        'action' => 'mass_waive_cves',
                        'table_name' => 'vendor_shodan_cve_waivers',
                        'record_id' => $waiveVendorId,
                        'new_values' => json_encode(['added' => $result['added'], 'skipped' => $result['skipped'], 'cves' => array_slice($cveIds, 0, 20), 'vendor' => $vendorName, 'reason' => $waiveReason]),
                        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    ]);
                } catch (Exception $e) {
                    error_log('CVE waiver audit log failed: ' . $e->getMessage());
                }

                $massWaiveMessage = "Added {$result['added']} CVE waiver(s) for {$vendorName}."
                    . ($expandedCount > 0 ? " ({$expandedCount} matched from wildcard pattern.)" : '')
                    . ($result['skipped'] > 0 ? " {$result['skipped']} already existed." : '');
            }
        }
    }
}

// Handle Bulk Assign Assessment POST
$bulkAssessmentMessage = '';
$bulkAssessmentError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_assign_assessment' && !$isAuditor) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $bulkAssessmentError = t('fourth-party-risk.csrf_invalid');
    } else {
        $assessmentService = new VendorAssessmentService();
        $vendorIdsJson = $_POST['vendor_ids'] ?? '[]';
        $vendorIds = json_decode($vendorIdsJson, true);
        $templateId = intval($_POST['template_id'] ?? 0);
        $expiresInDays = intval($_POST['expires_in_days'] ?? 30);
        if ($expiresInDays < 1) $expiresInDays = 30;
        // Optional stakeholder copy; {vendor_name} / {vendor_contact_email} in the
        // note are filled per vendor. Empty note = CC only.
        $includeStakeholder = !empty($_POST['include_stakeholder']);
        $stakeholderNote = (string)($_POST['stakeholder_note'] ?? '');
        // Also copy each vendor's alternate stakeholders (off by default). The list
        // is read per vendor on the server, never taken from the request.
        $includeAlternates = !empty($_POST['include_alternates']);

        if (empty($vendorIds) || !is_array($vendorIds)) {
            $bulkAssessmentError = t('fourth-party-risk.no_vendors_selected_error');
        } elseif (!$templateId) {
            $bulkAssessmentError = t('fourth-party-risk.select_template_error');
        } elseif (!($bulkTpl = $assessmentService->getTemplate($templateId))
                  || empty($bulkTpl['is_active']) || ($bulkTpl['category'] ?? '') !== 'vendor_assessment') {
            // Only active vendor assessment templates (the list offers no others).
            $bulkAssessmentError = t('fourth-party-risk.invalid_template_error');
        } else {
            $created = 0;
            $emailed = 0;
            $skipped = 0;
            $failed = 0;
            $stakeholderSent = 0;
            $stakeholderFailed = 0;
            $alternateSent = 0;
            $alternateFailed = 0;
            $skippedNames = [];
            $failedNames = [];

            // Stand up the email service once for the whole batch. A failure here
            // (or email being disabled) must not block assessment creation -- the
            // reminder cron's Phase 1 picks up any unsent assessment later because
            // we populate vendor_contact_email below.
            $emailService = null;
            $emailEnabled = false;
            try {
                require_once __DIR__ . '/../../classes/EmailService.php';
                $encryption = new Encryption();
                $emailService = new EmailService($db, $encryption);
                $emailEnabled = $emailService->isEnabled();
            } catch (Exception $e) {
                error_log('Bulk assessment email service init failed: ' . $e->getMessage());
            }

            foreach ($vendorIds as $vid) {
                $vid = intval($vid);
                if (!$vid) continue;
                $vendor = $db->fetchOne(
                    'SELECT id, vendor_name, primary_contact_email, primary_contact_details FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vid]
                );
                if (!$vendor || empty($vendor['primary_contact_email'])) {
                    $skipped++;
                    if ($vendor) $skippedNames[] = $vendor['vendor_name'];
                    continue;
                }
                $contactEmail = $vendor['primary_contact_email'];
                $contactName = !empty($vendor['primary_contact_details']) ? $vendor['primary_contact_details'] : null;
                try {
                    // Populate BOTH vendor_email AND vendor_contact_email (5th arg):
                    // the single-send logic and the reminder cron both gate on and
                    // deliver to vendor_contact_email, so leaving it NULL orphans the
                    // record from every send path. This is the bug that left ids
                    // 529-637 undelivered.
                    $result = $assessmentService->createAssessment(
                        $templateId,
                        $vendor['vendor_name'],
                        $contactEmail,
                        $contactName,
                        $contactEmail,
                        $vendor['id'],
                        $user['id'],
                        $expiresInDays
                    );
                    $created++;
                } catch (Exception $e) {
                    error_log('Bulk assessment create failed for vendor ' . $vid . ': ' . $e->getMessage());
                    $skipped++;
                    $skippedNames[] = $vendor['vendor_name'];
                    continue;
                }

                // Auto-send the assessment email and record the 'initial' tracking
                // row, mirroring the proven single-create path in
                // vendor-assessments.php. One failed send must not abort the batch;
                // the cron will retry it since vendor_contact_email is set.
                if ($emailEnabled && $emailService) {
                    try {
                        $assessmentUrl = baseUrl('vendor-assessment.php?token=' . $result['uuid']);
                        $emailResult = VendorAssessmentService::sendAssessmentWithStakeholder(
                            $emailService,
                            $db,
                            (int)$vendor['id'],
                            $includeStakeholder,
                            $stakeholderNote,
                            $contactEmail,
                            $vendor['vendor_name'],
                            $assessmentUrl,
                            $contactName,
                            $templateId,
                            $contactName,
                            $result['expires_at'],
                            $includeAlternates ? array_column(VendorAssessmentService::alternatesFor($db, (int)$vendor['id']), 'user_id') : []
                        );
                        $so = $emailResult['stakeholder'] ?? null;
                        $altOut = $emailResult['alternates'] ?? [];
                        VendorAssessmentService::auditEvent($db, !empty($emailResult['success']) ? 'assessment_sent' : 'assessment_send_failed', (int)$result['id'], [
                            'recipient_email'   => $contactEmail,
                            'recipient_name'    => $contactName,
                            'stakeholder_email' => in_array($so, ['cc', 'copy'], true) ? ($emailResult['stakeholder_email'] ?? null) : null,
                            'stakeholder_delivery' => $so,
                            'alternate_stakeholders' => $altOut ?: null,
                            'trigger'           => 'bulk',
                            'error'             => !empty($emailResult['success']) ? null : ($emailResult['message'] ?? null),
                        ], (int)$user['id']);
                        if (!empty($emailResult['success'])) {
                            $emailed++;
                            if ($so === 'copy' || $so === 'cc') $stakeholderSent++;
                            elseif ($so === 'copy_failed') $stakeholderFailed++;
                            foreach ($altOut as $ao) {
                                if (($ao['delivery'] ?? '') === 'copy_failed') $alternateFailed++; else $alternateSent++;
                            }
                            try {
                                $expiresDate = !empty($result['expires_at']) ? date('Y-m-d', strtotime($result['expires_at'])) : date('Y-m-d', strtotime('+30 days'));
                                $db->query(
                                    "INSERT INTO vendor_assessment_reminders (assessment_id, reminder_type, expires_at, sent_at, email_sent_to, status)
                                     VALUES (?, 'initial', ?, NOW(), ?, 'sent')
                                     ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW(), email_sent_to = VALUES(email_sent_to)",
                                    [$result['id'], $expiresDate, $contactEmail]
                                );
                            } catch (Exception $trackEx) {
                                error_log('Bulk assessment reminder tracking insert failed for assessment ' . $result['id'] . ': ' . $trackEx->getMessage());
                            }
                        } else {
                            $failed++;
                            $failedNames[] = $vendor['vendor_name'];
                            error_log('Bulk assessment email send failed for vendor ' . $vid . ': ' . ($emailResult['message'] ?? 'unknown error'));
                        }
                    } catch (Exception $emailEx) {
                        $failed++;
                        $failedNames[] = $vendor['vendor_name'];
                        error_log('Bulk assessment email send exception for vendor ' . $vid . ': ' . $emailEx->getMessage());
                    }
                }
            }

            $bulkAssessmentMessage = "Created {$created} assessment(s)";
            if ($emailEnabled) {
                $bulkAssessmentMessage .= ", emailed {$emailed}";
                if ($stakeholderSent > 0) {
                    $bulkAssessmentMessage .= ", stakeholder copied on {$stakeholderSent}";
                }
                if ($stakeholderFailed > 0) {
                    $bulkAssessmentMessage .= ", {$stakeholderFailed} stakeholder copy(ies) failed";
                }
                if ($alternateSent > 0) {
                    $bulkAssessmentMessage .= ", {$alternateSent} alternate stakeholder copy(ies) sent";
                }
                if ($alternateFailed > 0) {
                    $bulkAssessmentMessage .= ", {$alternateFailed} alternate stakeholder copy(ies) failed";
                }
                if ($failed > 0) {
                    $bulkAssessmentMessage .= ", {$failed} email(s) failed and will be retried by the reminder cron"
                        . (!empty($failedNames) ? ' (' . implode(', ', array_slice($failedNames, 0, 5)) . (count($failedNames) > 5 ? '...' : '') . ')' : '');
                }
            } else {
                $bulkAssessmentMessage .= ' (email sending is disabled; the reminder cron will deliver these once enabled)';
            }
            $bulkAssessmentMessage .= '.';
            if ($skipped > 0) {
                $bulkAssessmentMessage .= " {$skipped} vendor(s) skipped (no email on file"
                    . (!empty($skippedNames) ? ': ' . implode(', ', array_slice($skippedNames, 0, 5)) : '')
                    . (count($skippedNames) > 5 ? '...' : '') . ').';
            }
        }
    }
}
