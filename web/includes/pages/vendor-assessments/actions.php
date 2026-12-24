<?php
// vendor-assessments.php: POST actions: create (or create and download the fillable PDF), delete and resend
// assessments. Included in place; runs in the page's scope.
// ============================================================
// FORM SUBMISSION HANDLING
// This is where the magic happens when someone clicks a button.
// We validate CSRF tokens first because we're not savages.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-assessments.invalid_request');
    } elseif ($isAuditor) {
        // SECURITY (authz): auditors are read-only on assessments. Hiding the
        // New Assessment / Delete / Resend controls is not enough -- a forged POST
        // could delete or resend any assessment, or create a vendor plus an
        // assessment (emailing the vendor) via the new-vendor path. Any auditor
        // membership makes this page read-only, matching the UI here and the
        // assessment import APIs.
        http_response_code(403);
        $error = t('vendor-assessments.auditor_read_only');
    } elseif (isset($_POST['create_assessment'])) {
        // The "Download Fillable PDF" button reuses this handler but asks us
        // to redirect to the PDF endpoint instead of emailing and rendering a
        // success card. This lets a single code path own vendor/validation
        // logic so the two buttons can't drift.
        $pdfDownloadMode = !empty($_POST['download_pdf']);

        // Pull all the form data out and sanitize it. Trust no one, not even Karen from Procurement.
        $templateId = intval($_POST['template_id'] ?? 0);

        // Who may send this template: a template that lists send groups is sent
        // only by admin, cyber_tprm and members of those groups holding
        // assessment.send_assigned (legal sends the CCPA questionnaire this way).
        // Otherwise the usual rules: procurement and legal cannot create.
        $sendCtx = VendorAssessmentService::sendContext();
        $sendTpl = $templateId ? $db->fetchOne(
            "SELECT id, category, is_active, send_groups, module FROM assessment_templates WHERE id = :id",
            [':id' => $templateId]) : null;
        $sendAccess = $sendTpl ? VendorAssessmentService::templateSendAccess($sendTpl, $sendCtx) : 'default';
        if ($templateId && (!$sendTpl || empty($sendTpl['is_active'])
                || !in_array($sendTpl['category'], ['vendor_assessment', 'onboarding'], true))) {
            // Only active vendor assessment / onboarding templates can be sent from here.
            $error = t('vendor-assessments.template_not_allowed');
        } elseif ($sendAccess === 'deny') {
            $error = t('vendor-assessments.template_not_allowed');
        } elseif ($sendAccess === 'default' && $isProcurement && !$isAdmin && !$isCyberTPRM) {
            // Procurement cannot create assessments -- read-only access for them
            $error = t('vendor-assessments.procurement_cannot_create');
        }
        $vendorName = trim($_POST['vendor_name'] ?? '');
        $vendorEmail = trim($_POST['vendor_email'] ?? '');
        $vendorContact = trim($_POST['vendor_contact'] ?? '');
        $vendorContactEmail = trim($_POST['vendor_contact_email'] ?? '');
        $expiresInDays = intval($_POST['expires_in_days'] ?? 30);
        $vendorRequestId = !empty($_POST['vendor_request_id']) ? intval($_POST['vendor_request_id']) : null;
        $isNewVendor = !empty($_POST['is_new_vendor']);
        $vendorDomain = normalizeVendorDomain($_POST['vendor_domain'] ?? '');  // https://www.acme.com/ -> acme.com
        // Optional copy to the vendor's stakeholder: with a note they get their
        // own copy with a "For the Stakeholder" banner, without one just a CC.
        $includeStakeholder = !empty($_POST['include_stakeholder']);
        $stakeholderNote = (string)($_POST['stakeholder_note'] ?? '');
        // Alternate stakeholders ticked in the form (unticked by default). Only ids
        // that are alternates on the chosen vendor are honored by the send path.
        $alternateIds = array_values(array_filter(array_map('intval', (array)($_POST['alternate_stakeholder_ids'] ?? [])), fn($i) => $i > 0));

        // Check if selected template is an onboarding category template
        $isOnboardingTemplate = false;
        if ($templateId) {
            $templateRecord = $db->fetchOne("SELECT category FROM assessment_templates WHERE id = :id", [':id' => $templateId]);
            $isOnboardingTemplate = ($templateRecord && $templateRecord['category'] === 'onboarding');
        }

        // For onboarding templates, create a new vendor_onboarding_requests record first
        if ($isOnboardingTemplate && $isNewVendor && empty($error) && $templateId && !empty($vendorName) && !empty($vendorEmail)) {
            try {
                $newVendorData = [
                    'vendor_name' => $security->cleanInput($vendorName),
                    'vendor_domain' => $security->cleanInput($vendorDomain),
                    'primary_contact_email' => $security->cleanInput($vendorEmail),
                    'primary_contact_details' => $security->cleanInput($vendorContact),
                    'status' => 'draft',
                    'created_by' => $user['id'],
                    'last_autosave' => date('Y-m-d H:i:s'),
                ];
                $vendorRequestId = $db->insert('vendor_onboarding_requests', $newVendorData);

                // Set up stakeholder ownership -- creator is the owner
                $db->insert('vendor_onboarding_stakeholders', [
                    'request_id' => $vendorRequestId,
                    'user_id' => $user['id'],
                    'role' => 'owner',
                    'assigned_by' => $user['id']
                ]);
            } catch (Exception $e) {
                error_log('Create vendor for onboarding assessment error: ' . $e->getMessage());
                $error = t('vendor-assessments.failed_create_vendor');
            }
        }

        // Validation gauntlet -- your form data must survive all of these checks
        if (!empty($error)) {
            // Error already set above -- skip creation
        } elseif (!$templateId || empty($vendorName) || empty($vendorEmail)) {
            $error = t('vendor-assessments.fill_required_fields');
        } elseif (!$vendorRequestId) {
            $error = t('vendor-assessments.select_valid_vendor_existing');
        } elseif (!$isOnboardingTemplate && !$db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id AND status IN ('submitted', 'in_review', 'ai_review', 'approved')", [':id' => $vendorRequestId])) {
            $error = t('vendor-assessments.vendor_not_valid');
        } elseif (!$isAdmin && !$isCyberTPRM && !vendorRequestOwnedBy($db, $vendorRequestId, $user['id'])
                  && !($sendAccess === 'assigned' && !empty($sendCtx['all_vendors']))) {
            // (A template assigned to the user's group, e.g. legal's CCPA
            // questionnaire, may be sent to any vendor: that exemption is last.)
            // BOLA fix (OPE-036): block creation against a vendor the caller neither
            // created nor is a linked stakeholder for. Applies to both onboarding and
            // non-onboarding templates. A stakeholder creating a brand-new vendor via
            // the is_new_vendor path already owns it (created_by + stakeholder row set
            // above), so that legitimate flow still passes.
            $error = t('vendor-assessments.vendor_not_valid');
        } elseif (!filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
            $error = t('vendor-assessments.enter_valid_email');
        } else {
            // All validations passed -- let's actually create this thing
            try {
                $result = $assessmentService->createAssessment(
                    $templateId,
                    $vendorName,
                    $vendorEmail,
                    $vendorContact,
                    $vendorContactEmail,
                    $vendorRequestId,
                    $user['id'],
                    $expiresInDays,
                    true   // prefill from the vendor's prior completed assessment (re-assessment convenience)
                );

                // Build the magic link URL using the admin-configured Application URL
                $assessmentUrl = baseUrl('vendor-assessment.php?token=' . $result['uuid']);

                // PDF download mode: create + audit exactly like the normal
                // flow, but skip email and redirect straight to the PDF
                // endpoint so the user receives the fillable document.
                if (!empty($pdfDownloadMode) && !empty($result['id'])) {
                    $auth->audit($user['id'], 'assessment_create', 'vendor_assessments', $result['id'], [
                        'new' => ['vendor_name' => $vendorName, 'vendor_email' => $vendorEmail, 'template_id' => $templateId, 'vendor_request_id' => $vendorRequestId, 'via' => 'pdf_download']
                    ]);
                    header('Location: api/assessment-download-pdf.php?assessment_id=' . (int)$result['id']);
                    exit;
                }

                // Auto-send email to the contact person if email is enabled
                $emailSent = false;
                $stakeholderOutcome = null;
                $stakeholderEmail = '';
                $alternateOutcomes = [];
                try {
                    require_once __DIR__ . '/../../classes/EmailService.php';
                    $encryption = new Encryption();
                    $emailService = new EmailService($db, $encryption);

                    if ($emailService->isEnabled() && !empty($vendorContactEmail)) {
                        // Look up full name from onboarding record
                        $onboardingRecord = $db->fetchOne(
                            "SELECT primary_contact_details FROM vendor_onboarding_requests WHERE id = ?",
                            [$vendorRequestId]
                        );
                        $fullName = !empty($onboardingRecord['primary_contact_details']) ? $onboardingRecord['primary_contact_details'] : null;

                        $emailResult = VendorAssessmentService::sendAssessmentWithStakeholder(
                            $emailService,
                            $db,
                            (int)$vendorRequestId,
                            $includeStakeholder,
                            $stakeholderNote,
                            $vendorContactEmail,
                            $vendorName,
                            $assessmentUrl,
                            $vendorContact,
                            $templateId,
                            $fullName,
                            $result['expires_at'],
                            $alternateIds
                        );
                        $emailSent = !empty($emailResult['success']);
                        $stakeholderOutcome = $emailResult['stakeholder'] ?? null;
                        $stakeholderEmail = $emailResult['stakeholder_email'] ?? '';
                        $alternateOutcomes = $emailResult['alternates'] ?? [];
                        if (!empty($result['id'])) {
                            VendorAssessmentService::auditEvent($db, $emailSent ? 'assessment_sent' : 'assessment_send_failed', (int)$result['id'], [
                                'recipient_email'   => $vendorContactEmail,
                                'recipient_name'    => $vendorContact,
                                'stakeholder_email' => in_array($stakeholderOutcome, ['cc', 'copy'], true) ? $stakeholderEmail : null,
                                'stakeholder_delivery' => $stakeholderOutcome,
                                'alternate_stakeholders' => $alternateOutcomes ?: null,
                                'trigger'           => 'create',
                                'error'             => $emailSent ? null : ($emailResult['message'] ?? null),
                            ], (int)$user['id']);
                        }

                        // Record in tracking table so cron won't re-send
                        if ($emailSent && !empty($result['id'])) {
                            try {
                                $expiresDate = !empty($result['expires_at']) ? date('Y-m-d', strtotime($result['expires_at'])) : date('Y-m-d', strtotime('+30 days'));
                                $db->query(
                                    "INSERT INTO vendor_assessment_reminders (assessment_id, reminder_type, expires_at, sent_at, email_sent_to, status)
                                     VALUES (?, 'initial', ?, NOW(), ?, 'sent')
                                     ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW(), email_sent_to = VALUES(email_sent_to)",
                                    [$result['id'], $expiresDate, $vendorContactEmail]
                                );
                            } catch (Exception $trackEx) {
                                error_log('Assessment reminder tracking insert failed: ' . $trackEx->getMessage());
                            }
                        }
                    }
                } catch (Exception $emailEx) {
                    error_log('Auto-send assessment email error: ' . $emailEx->getMessage());
                }

                // Show a success message with the link and a handy copy button
                $emailNote = $emailSent
                    ? '<br><span style="color:#166534;">' . t('vendor-assessments.email_sent_auto_prefix') . htmlspecialchars($vendorContactEmail) . '</span>'
                    : '';
                if ($stakeholderOutcome === 'copy' || $stakeholderOutcome === 'cc') {
                    $emailNote .= '<br><span style="color:#166534;">' . htmlspecialchars(t('vendor-assessments.stakeholder_' . $stakeholderOutcome . '_sent', $stakeholderEmail)) . '</span>';
                } elseif ($stakeholderOutcome === 'copy_failed') {
                    $emailNote .= '<br><span style="color:#991b1b;">' . htmlspecialchars(t('vendor-assessments.stakeholder_copy_failed', $stakeholderEmail)) . '</span>';
                }
                foreach ($alternateOutcomes as $ao) {
                    if (($ao['delivery'] ?? '') === 'copy_failed') {
                        $emailNote .= '<br><span style="color:#991b1b;">' . htmlspecialchars(t('vendor-assessments.alternate_copy_failed', $ao['email'])) . '</span>';
                    } else {
                        $emailNote .= '<br><span style="color:#166534;">' . htmlspecialchars(t('vendor-assessments.alternate_' . (($ao['delivery'] ?? '') === 'cc' ? 'cc' : 'copy') . '_sent', $ao['email'])) . '</span>';
                    }
                }

                // Let the admin know we carried answers over from a prior assessment
                if (!empty($result['prefilled_count'])) {
                    $emailNote .= '<br><span style="color:#166534;">' . t('vendor-assessments.prefilled_prefix') . (int)$result['prefilled_count'] .
                                  t('vendor-assessments.prefilled_suffix') . '</span>';
                }
                $auth->audit($user['id'], 'assessment_create', 'vendor_assessments', $result['id'] ?? null, [
                    'new' => ['vendor_name' => $vendorName, 'vendor_email' => $vendorEmail, 'template_id' => $templateId, 'vendor_request_id' => $vendorRequestId, 'stakeholder' => $stakeholderOutcome, 'alternate_stakeholders' => count($alternateOutcomes)]
                ]);
                $successHtml = t('vendor-assessments.created_success_html') . $emailNote . t('vendor-assessments.share_link_text') .
                           '<br><br><code style="background:#f3f4f6;padding:8px 12px;border-radius:4px;word-break:break-all;">' .
                           htmlspecialchars($assessmentUrl) . '</code>' .
                           '<br><br><button type="button" data-clipboard="' . htmlspecialchars($assessmentUrl, ENT_QUOTES, 'UTF-8') . '" class="btn btn-sm" style="background:#6b7280;color:white;">' . t('vendor-assessments.btn_copy_link') . '</button>';
            } catch (Exception $e) {
                error_log('Create assessment error: ' . $e->getMessage());
                $error = t('vendor-assessments.failed_create_assessment');
            }
        }
    } elseif (isset($_POST['delete_assessment'])) {
        // Nuke an assessment from orbit. It's the only way to be sure.
        $assessmentId = intval($_POST['assessment_id'] ?? 0);
        if ($assessmentId && assessmentManageable($assessmentId, $isAdmin, $isCyberTPRM, $isProcurement, $assessmentService, $user)) {
            try {
                $auth->audit($user['id'], 'assessment_delete', 'vendor_assessments', $assessmentId);
                $assessmentService->deleteAssessment($assessmentId);
                $success = t('vendor-assessments.deleted_success');
            } catch (Exception $e) {
                error_log('Delete assessment error: ' . $e->getMessage());
                $error = t('vendor-assessments.failed_delete');
            }
        } elseif ($assessmentId) {
            http_response_code(403);
            $error = t('vendor-assessments.failed_delete');
        }
    } elseif (isset($_POST['resend_assessment'])) {
        // Open the link for another 30 days, then email it to the vendor contact again.
        $assessmentId = intval($_POST['assessment_id'] ?? 0);
        if ($assessmentId && assessmentManageable($assessmentId, $isAdmin, $isCyberTPRM, $isProcurement, $assessmentService, $user)) {
            try {
                if (!$assessmentService->resendAssessment($assessmentId, 30)) {
                    $error = t('vendor-assessments.resend_completed');
                } else {
                    VendorAssessmentService::auditEvent($db, 'assessment_resend', $assessmentId, ['link_extended_days' => 30], (int)$user['id']);
                    require_once __DIR__ . '/../../classes/EmailService.php';
                    $mailer = new EmailService($db, new Encryption());
                    $to = trim((string)($assessmentService->getAssessmentById($assessmentId)['vendor_contact_email'] ?? ''));
                    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                        $error = t('vendor-assessments.resend_no_contact');
                    } elseif (!$mailer->isEnabled()) {
                        $error = t('vendor-assessments.resend_email_off');
                    } elseif (VendorAssessmentService::emailLink($db, $mailer, $assessmentId, $to, (int)$user['id'], 'resend')['success']) {
                        $success = t('vendor-assessments.resend_sent', $to);
                    } else {
                        $error = t('vendor-assessments.resend_failed_mail', $to);
                    }
                }
            } catch (Exception $e) {
                error_log('Resend assessment error: ' . $e->getMessage());
                $error = t('vendor-assessments.failed_resend');
            }
        } elseif ($assessmentId) {
            http_response_code(403);
            $error = t('vendor-assessments.failed_resend');
        }
    }
}

