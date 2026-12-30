<?php
/**
 * Vendor Assessment View - The Admin's Crystal Ball
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the admin-side read-only view of a vendor's assessment responses.
 * Think of it as the teacher grading the test -- you can see everything the
 * vendor submitted, section by section, question by question. It shows summary
 * cards with status, completion percentage, timestamps, and whether the vendor
 * took the shortcut by uploading an ISO cert instead of answering 50 questions.
 * Access is locked down to admins, cyber TPRM, and procurement groups.
 */

// Standard init -- gotta log in and have the right permissions for this one
require_once 'includes/init.php';
requireAuth();

// Grab our trusty singletons
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

require __DIR__ . '/includes/pages/vendor-assessment-view/data.php';
require __DIR__ . '/includes/pages/vendor-assessment-view/actions.php';
$gaps = $assessmentService->evaluateGaps((int)$assessment['id']);
$gapOpenCount = count(array_filter($gaps, fn($g) => in_array($g['status'], ['open', 'remediating'], true)));

$csrfToken = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e($assessmentName); ?> - Assessment View</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/vendor-assessment-view/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>

    <!-- Page header with assessment name, vendor email, and status -->
    <div class="header">
        <div>
            <h1><?php echo e($assessmentName); ?></h1>
            <div class="header-meta">
                <?php echo e($assessment['template_name']); ?> |
                <?php echo e($assessment['vendor_email']); ?>
                <?php if ($assessment['vendor_contact_name']): ?>
                | Contact: <?php echo e($assessment['vendor_contact_name']); ?>
                <?php if ($assessment['vendor_contact_email']): ?>
                    (<?php echo e($assessment['vendor_contact_email']); ?>)
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <a href="api/assessment-report-pdf.php?assessment_id=<?php echo (int)$assessment['id']; ?>" class="pdf-report-btn"><?php echo e(t('assessment-report.btn_download')); ?></a>
            <span class="badge badge-<?php echo $isExpired ? 'expired' : $assessment['status']; ?>">
                <?php echo ucfirst(str_replace('_', ' ', $isExpired ? 'expired' : $assessment['status'])); ?>
            </span>
        </div>
    </div>

    <div class="container">
        <a href="vendor-assessments.php" class="back-link">&larr; <?php echo e(t('vendor-assessment-view.back_to_assessments')); ?></a>

        <!-- Summary Cards -- the TL;DR section -->
        <div class="summary-cards">
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.status')); ?></label>
                <span class="badge badge-<?php echo $isExpired ? 'expired' : $assessment['status']; ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $isExpired ? 'expired' : $assessment['status'])); ?>
                </span>
            </div>
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.completion')); ?></label>
                <div class="value"><?php echo $completionStatus['percentage']; ?>%</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $completionStatus['percentage']; ?>%; background: <?php echo $completionStatus['percentage'] == 100 ? '#22c55e' : '#3b82f6'; ?>;"></div>
                </div>
            </div>
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.created')); ?></label>
                <div class="value"><?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></div>
            </div>
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.expires')); ?></label>
                <div class="value" style="<?php echo $isExpired ? 'color:#ef4444;' : ''; ?>">
                    <?php echo $assessment['expires_at'] ? date('M j, Y', strtotime($assessment['expires_at'])) : e(t('vendor-assessment-view.never')); ?>
                </div>
            </div>
            <?php if ($assessment['started_at']): ?>
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.started')); ?></label>
                <div class="value"><?php echo date('M j, Y g:i A', strtotime($assessment['started_at'])); ?></div>
            </div>
            <?php endif; ?>
            <?php if ($assessment['completed_at']): ?>
            <div class="summary-card">
                <label><?php echo e(t('vendor-assessment-view.completed')); ?></label>
                <div class="value"><?php echo date('M j, Y g:i A', strtotime($assessment['completed_at'])); ?></div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($isAdmin || $isCyberTPRM): ?>
        <!-- Submitter attestation -- recorded at final submission. Admin + cyber TPRM only. -->
        <div class="attestation-panel" style="background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:18px 20px; margin-bottom:24px;">
            <h3 style="margin:0 0 12px 0; font-size:1.05em; display:flex; align-items:center; gap:8px;">
                <?php echo e(t('vendor-assessment-view.submitter_attestation')); ?>
                <?php if (!empty($assessment['submitter_attested'])): ?>
                <span class="badge badge-completed" style="font-size:0.7em;"><?php echo e(t('vendor-assessment-view.attested')); ?></span>
                <?php endif; ?>
            </h3>
            <?php if (!empty($assessment['submitter_name']) || !empty($assessment['submitter_attested'])): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px 24px;">
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_name')); ?></label><div><?php echo e($assessment['submitter_name'] ?: '—'); ?></div></div>
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_title')); ?></label><div><?php echo e($assessment['submitter_title'] ?: '—'); ?></div></div>
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_email')); ?></label><div><?php echo e($assessment['submitter_email'] ?: '—'); ?></div></div>
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_phone')); ?></label><div><?php echo e($assessment['submitter_phone'] ?: '—'); ?></div></div>
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_ip')); ?></label><div><?php echo e($assessment['submitter_ip_address'] ?: '—'); ?></div></div>
                <div><label style="display:block; font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment-view.att_attested_at')); ?></label><div><?php echo $assessment['attested_at'] ? e(date('M j, Y g:i A', strtotime($assessment['attested_at']))) : '—'; ?></div></div>
            </div>
            <p style="margin:14px 0 0 0; font-size:13px; color:#374151;">
                <?php if (!empty($assessment['submitter_attested'])): ?>
                &#10003; <?php echo e(t('vendor-assessment-view.attestation_certified')); ?>
                <?php else: ?>
                <?php echo e(t('vendor-assessment-view.attestation_not_confirmed')); ?>
                <?php endif; ?>
            </p>
            <?php else: ?>
            <p style="margin:0; color:#6b7280; font-size:13px;"><?php echo e(t('vendor-assessment-view.no_attestation')); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php
        // Auto-Fill: AI must be on, and there must be something to read (a current certification, or a questionnaire
        // that asks for the vendor's policy page). Legal gets it on the latter only.
        require_once INCLUDES_PATH . '/classes/AssessmentPolicyPage.php';
        $policyQuestion = AssessmentPolicyPage::question($db, (int)$assessment['template_id']);
        $autofillAccess = $assessment['vendor_request_id'] ? AssessmentPolicyPage::access($db, $assessment) : null;
        $showAiAutofill = false;
        if ($autofillAccess && $assessment['status'] !== 'completed' && AIPlatformService::getInstance()->isEnabled()) {
            $showAiAutofill = $policyQuestion || (int)($db->fetchOne(
                "SELECT COUNT(*) as cnt FROM vendor_documents
                 WHERE vendor_request_id = :id AND document_type = 'certification'
                   AND is_active = 1
                   AND mime_type IN ('application/pdf', 'text/csv', 'text/html', 'application/vnd.ms-excel',
                                     'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                   AND (certification_expiration_date IS NULL OR certification_expiration_date >= CURDATE())",
                [':id' => $assessment['vendor_request_id']]
            )['cnt'] ?? 0) > 0;
        }
        ?>
        <?php
        // Import-from-PDF is available whenever the assessment is not yet at
        // 100% completion and not yet marked completed. The endpoint will also
        // re-verify the PDF Reference against this assessment's UUID before
        // writing anything.
        $showImportPdf = !$isAuditor
            && $assessment['status'] !== 'completed'
            && (int)($completionStatus['percentage'] ?? 0) < 100;
        ?>
        <!-- Download the assessment as a fillable PDF or Excel workbook. Both
             carry this assessment's Reference so the unified importer below can
             match answers back. Available to anyone who can view the page. -->
        <div style="margin-bottom: 12px; text-align: right; display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
            <a href="api/assessment-download-pdf.php?assessment_id=<?php echo (int)$assessment['id']; ?>"
               class="btn" style="background:#b91c1c; color:white; padding: 10px 20px; border-radius: 6px; font-size: 14px; font-weight: 500; text-decoration:none; display: inline-flex; align-items: center; gap: 8px;">
                <?php echo e(t('vendor-assessment-view.download_pdf')); ?>
            </a>
            <a href="api/assessment-download-xlsx.php?assessment_id=<?php echo (int)$assessment['id']; ?>"
               class="btn" style="background:#15803d; color:white; padding: 10px 20px; border-radius: 6px; font-size: 14px; font-weight: 500; text-decoration:none; display: inline-flex; align-items: center; gap: 8px;">
                <?php echo e(t('vendor-assessment-view.download_excel')); ?>
            </a>
        </div>

        <?php if ($showAiAutofill || $showImportPdf): ?>
        <div style="margin-bottom: 20px; text-align: right; display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
            <?php if ($showAiAutofill && $policyQuestion): ?>
            <label for="aiPolicyUrl" style="align-self: center; font-size: 14px; color: #374151;"><?php echo e(t('vendor-assessment-view.policy_url')); ?></label>
            <input type="url" id="aiPolicyUrl" maxlength="2000" placeholder="https://" title="<?php echo e(t('vendor-assessment-view.policy_url_hint')); ?>"
                   value="<?php echo e($responses[$policyQuestion['id']]['response_value'] ?? ''); ?>"
                   style="flex: 1 1 260px; max-width: 460px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
            <?php endif; ?>
            <?php if ($showAiAutofill): ?>
            <button type="button" id="aiAutofillBtn" data-action="aiAutofillAssessment"
                    class="btn" style="background: var(--theme-header-color, #2563eb); color: white; padding: 10px 20px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 8px;">
                <img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> <?php echo e(t('vendor-assessment-view.autofill_button')); ?>
            </button>
            <?php endif; ?>

            <?php if ($showImportPdf): ?>
            <button type="button" id="importPdfBtn"
                    class="btn" style="background:#0f766e; color:white; padding: 10px 20px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; display: inline-flex; align-items: center; gap: 8px;"
                    title="<?php echo e(t('vendor-assessment-view.import_assessment_title')); ?>">
                <?php echo e(t('vendor-assessment-view.import_assessment')); ?>
            </button>
            <?php endif; ?>
        </div>
        <?php require __DIR__ . '/includes/pages/vendor-assessment-view/view/autofill-files.php'; ?>
        <?php if ($showAiAutofill): ?>
        <div id="aiAutofillStatus" style="display:none; margin-top: 8px; font-size: 13px; text-align:right;"></div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($showImportPdf): ?>
        <!-- Import PDF modal -->
        <div id="importPdfModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
            <div style="background:white; padding:24px; border-radius:8px; max-width:520px; width:90%; box-shadow:0 4px 20px rgba(0,0,0,0.3);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h3 style="margin:0; color:#333; font-size:18px;"><?php echo e(t('vendor-assessment-view.import_assessment')); ?></h3>
                    <button type="button" id="importPdfCloseX" style="background:none; border:none; font-size:22px; cursor:pointer; color:#999; line-height:1;">&times;</button>
                </div>
                <p style="margin:0 0 12px; color:#555; font-size:14px;">
                    <?php echo e(t('vendor-assessment-view.import_assessment_desc')); ?>
                </p>
                <form id="importPdfForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="assessment_id" value="<?php echo (int)$assessment['id']; ?>">
                    <input type="file" name="file" accept=".pdf,.xlsx,.csv,application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                           style="display:block; width:100%; padding:10px; border:1px dashed #d1d5db; border-radius:6px; background:#f9fafb; font-size:13px;">
                    <div id="importPdfStatus" style="display:none; margin-top:12px; padding:10px; border-radius:4px; font-size:13px;"></div>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:18px;">
                        <button type="button" id="importPdfCancelBtn" class="btn btn-secondary" style="padding:8px 18px;"><?php echo e(t('vendor-assessment-view.cancel')); ?></button>
                        <button type="submit" id="importPdfSubmitBtn" class="btn btn-primary" style="padding:8px 18px;"><?php echo e(t('vendor-assessment-view.import')); ?></button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($assessment['certificate_uploaded']): ?>
        <!-- Certificate section -- vendor took the express lane with their ISO cert -->
        <div class="certificate-section">
            <h3>&#9989; <?php echo e(t('vendor-assessment-view.cert_uploaded_title')); ?></h3>
            <p><?php echo e(t('vendor-assessment-view.cert_uploaded_desc')); ?></p>
            <?php if ($assessment['certificate_path']): ?>
            <p><a href="api/assessment-file-download.php?assessment_id=<?php echo $assessment['id']; ?>&file=<?php echo urlencode($assessment['certificate_path']); ?>" target="_blank"><?php echo e(t('vendor-assessment-view.view_certificate')); ?></a></p>
            <?php endif; ?>
            <?php if ($assessment['certificate_expiry']): ?>
            <p><?php echo e(t('vendor-assessment-view.cert_expiry', date('M j, Y', strtotime($assessment['certificate_expiry'])))); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($gapFlash !== ''): ?><div class="gap-flash gap-flash-ok"><?php echo e($gapFlash); ?></div><?php endif; ?>
        <?php if ($gapError !== ''): ?><div class="gap-flash gap-flash-err"><?php echo e($gapError); ?></div><?php endif; ?>
        <?php if ($gaps): ?>
        <!-- Gaps: answers that miss a requirement (internal; never shown to the vendor) -->
        <div class="section-card gaps-card" id="gaps">
            <div class="section-header">
                <h3><?php echo e(t('assessment-gaps.heading')); ?></h3>
                <span class="section-status <?php echo $gapOpenCount ? 'section-incomplete' : 'section-complete'; ?>"><?php echo e(t('assessment-gaps.open_count', $gapOpenCount, count($gaps))); ?></span>
            </div>
            <div class="section-body">
                <p class="gap-intro"><?php echo e($assessment['status'] === 'completed' ? t('assessment-gaps.intro') : t('assessment-gaps.intro_preliminary')); ?></p>
                <?php
                $gapSevLabel = ['high' => t('assessment-gaps.severity_high'), 'medium' => t('assessment-gaps.severity_medium'), 'low' => t('assessment-gaps.severity_low')];
                $gapStatusLabel = ['open' => t('assessment-gaps.status_open'), 'remediating' => t('assessment-gaps.status_remediating'), 'accepted' => t('assessment-gaps.status_accepted'), 'resolved' => t('assessment-gaps.status_resolved'), 'not_applicable' => t('assessment-gaps.status_not_applicable')];
                foreach ($gaps as $g):
                    $gAns = $g['answer'] === '' ? t('assessment-report.no_answer') : implode(', ', (array)(json_decode($g['answer'], true) ?: [$g['answer']]));
                ?>
                <div class="gap-item gap-sev-<?php echo e($g['severity']); ?>">
                    <div class="gap-top">
                        <span class="gap-sev"><?php echo e($gapSevLabel[$g['severity']] ?? $g['severity']); ?></span>
                        <span class="gap-status gap-status-<?php echo e($g['status']); ?>"><?php echo e($gapStatusLabel[$g['status']] ?? $g['status']); ?></span>
                        <span class="gap-section"><?php echo e($g['section']); ?></span>
                    </div>
                    <div class="question-text"><?php echo e($g['question']); ?></div>
                    <div class="gap-answer"><strong><?php echo e(t('assessment-gaps.vendor_answered')); ?></strong> <?php echo e($gAns); ?></div>
                    <?php if ($g['compliant']): ?><div class="gap-expected"><strong><?php echo e(t('assessment-gaps.expected')); ?></strong> <?php echo e(implode(' / ', $g['compliant'])); ?></div><?php endif; ?>
                    <?php if ($g['guidance'] !== ''): ?><div class="gap-guidance"><?php echo e($g['guidance']); ?></div><?php endif; ?>
                    <?php if ($g['note'] !== '' || $g['updated_by_name'] !== ''): ?>
                    <div class="gap-note"><?php echo $g['note'] !== '' ? nl2br(e($g['note'])) : ''; ?>
                        <?php if ($g['updated_by_name'] !== ''): ?><span class="gap-by"><?php echo e($g['updated_by_name'] . ($g['updated_at'] ? ' - ' . date('M j, Y', strtotime($g['updated_at'])) : '')); ?></span><?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($g['action_id'])): ?>
                    <div class="gap-action-link"><a href="vendor-onboarding.php?id=<?php echo (int)$assessment['vendor_request_id']; ?>&amp;tab=action_plan"><?php echo e(t('assessment-gaps.on_action_plan')); ?></a></div>
                    <?php endif; ?>
                    <?php if ($canReviewGaps): ?>
                    <form method="POST" class="gap-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="gap_op" value="review">
                        <input type="hidden" name="question_id" value="<?php echo (int)$g['question_id']; ?>">
                        <select name="gap_status" aria-label="<?php echo e(t('assessment-gaps.label_status')); ?>">
                            <?php foreach ($gapStatusLabel as $sk => $sl): ?>
                            <option value="<?php echo e($sk); ?>"<?php echo $g['status'] === $sk ? ' selected' : ''; ?>><?php echo e($sl); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="gap_note" maxlength="4000" value="<?php echo e($g['note']); ?>" placeholder="<?php echo e(t('assessment-gaps.placeholder_note')); ?>">
                        <button type="submit" class="gap-btn"><?php echo e(t('assessment-gaps.btn_save')); ?></button>
                    </form>
                    <?php if ($canGapAction && empty($g['action_id'])): ?>
                    <form method="POST" class="gap-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="gap_op" value="action">
                        <input type="hidden" name="question_id" value="<?php echo (int)$g['question_id']; ?>">
                        <button type="submit" class="gap-btn gap-btn-outline"><?php echo e(t('assessment-gaps.btn_add_action')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Sections and Responses -- the meat of the assessment view -->
        <?php foreach ($sections as $section): ?>
        <?php
            // Load questions for this section and check completion
            $questions = $assessmentService->getQuestions($section['id'], $assessment['id']);
            // Drop role-restricted questions this reviewer can't see.
            $questions = array_values(array_filter($questions, function($q) use ($avViewerGroups, $avViewerSuper, $avCustomMaps) {
                return VendorAssessmentService::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $avViewerGroups, $avViewerSuper, isset($avCustomMaps['questions'][(int)$q['id']]));
            }));
            // Questions hidden by conditional logic were never shown to the respondent.
            $questions = array_values(array_filter($questions, function($q) use ($assessmentService, $responses) {
                return $assessmentService->isQuestionVisible($q, $responses);
            }));
            if (!$questions) continue;
            $sectionStatus = $completionStatus['sections'][$section['id']] ?? ['complete' => false];
        ?>
        <div class="section-card">
            <div class="section-header">
                <h3><?php echo e($section['name']); ?></h3>
                <span class="section-status <?php echo $sectionStatus['complete'] ? 'section-complete' : 'section-incomplete'; ?>">
                    <?php echo $sectionStatus['complete'] ? e(t('vendor-assessment-view.complete')) : e(t('vendor-assessment-view.incomplete')); ?>
                </span>
            </div>
            <div class="section-body">
                <?php foreach ($questions as $q): ?>
                <?php
                    // Get the response for this question, handling different types
                    $response = $responses[$q['id']] ?? null;
                    $value = $response ? $response['response_value'] : '';
                    $filePath = $response ? $response['file_path'] : '';

                    // Checkboxes are stored as JSON arrays -- decode for display
                    if (in_array($q['question_type'], ['checkbox', 'button_group_multi']) && $value) {
                        $decoded = json_decode($value, true);
                        if (is_array($decoded)) {
                            $value = implode(', ', $decoded);
                        }
                    }
                ?>
                <div class="question-item">
                    <div class="question-text">
                        <?php echo e($q['question_text']); ?>
                        <?php if ($q['is_required']): ?><span class="required">*</span><?php endif; ?>
                    </div>
                    <?php if ($q['question_type'] === 'file'): ?>
                    <!-- File type question -- show download link or "no file" -->
                    <div class="response-value <?php echo empty($filePath) ? 'empty' : ''; ?>">
                        <?php if ($filePath): ?>
                        <span class="response-file">
                            <a href="api/assessment-file-download.php?assessment_id=<?php echo $assessment['id']; ?>&file=<?php echo urlencode($filePath); ?>" target="_blank"><?php echo e($value ?: t('vendor-assessment-view.view_file')); ?></a>
                        </span>
                        <?php else: ?>
                        <?php echo e(t('vendor-assessment-view.no_file_uploaded')); ?>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <!-- Text/select/radio/checkbox response -->
                    <div class="response-value <?php echo empty($value) ? 'empty' : ''; ?>">
                        <?php echo !empty($value) ? nl2br(e($value)) : e(t('vendor-assessment-view.no_response')); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php if ($showAiAutofill): ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment-view/view/script-ai.php'; ?>
    <?php endif; ?>

    <?php if ($showImportPdf): ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment-view/view/script-import.php'; ?>
    <?php endif; ?>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
