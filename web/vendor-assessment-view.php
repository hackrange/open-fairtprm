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

// ============================================================================
// PERMISSION CHECK
// Only admins, cyber TPRM folks, and procurement can view assessments.
// Everyone else gets the boot. Sorry, stakeholders.
// ============================================================================
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor) {
    http_response_code(403);
    die(e(t('vendor-assessment-view.access_denied')));
}

// Load the assessment service
require_once __DIR__ . '/includes/classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();

// Get the assessment ID from the URL -- if it's missing or invalid, redirect
$assessmentId = intval($_GET['id'] ?? 0);
if (!$assessmentId) {
    header('Location: vendor-assessments.php');
    exit;
}

// Fetch the assessment. If it doesn't exist, back to the list you go.
$assessment = $assessmentService->getAssessmentById($assessmentId);
if (!$assessment) {
    header('Location: vendor-assessments.php');
    exit;
}
// A Shadow SaaS "User Request" form is an employee's own statement, managed on
// Shadow SaaS > Requests; only the Shadow SaaS roles may read it (not procurement).
if (($assessment['template_category'] ?? '') === 'user_request' && !$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('vendor-assessment-view.access_denied')));
}

// Load sections, responses, and completion status for this assessment
$sections = $assessmentService->getSections($assessment['template_id']);
// Onboarding role visibility: hide role-restricted sections from this reviewer.
$avViewerGroups = ACL::getInstance()->getUserGroups();
$avViewerSuper = (bool)$session->get('is_super_admin');
$avCustomMaps = $assessmentService->getOnboardingCustomMaps($assessment['template_id']);
$sections = array_values(array_filter($sections, function($s) use ($avViewerGroups, $avViewerSuper, $avCustomMaps) {
    return VendorAssessmentService::roleCanSee($s['visible_roles'] ?? null, $s['editable_roles'] ?? null, $avViewerGroups, $avViewerSuper, isset($avCustomMaps['sections'][(int)$s['id']]));
}));
$responses = $assessmentService->getResponses($assessment['id']);
$completionStatus = $assessmentService->getCompletionStatus($assessment['id']);

// Figure out if this assessment is expired (but completed ones are fine)
$isExpired = $assessment['expires_at'] && strtotime($assessment['expires_at']) < time() && $assessment['status'] !== 'completed';

// Build a nice display name for the page title
$assessmentName = $assessment['vendor_name'] . ' - ' . date('M j, Y', strtotime($assessment['created_at']));

// CSRF token in case we need it for any actions
// Gap review: admin, cyber_tprm and legal record a disposition for each gap;
// admin and cyber_tprm can also push a gap to the vendor's Action Plan.
$canReviewGaps = $isAdmin || $isCyberTPRM || hasGroup('legal');
$canGapAction = ($isAdmin || $isCyberTPRM) && (int)($assessment['vendor_request_id'] ?? 0) > 0;
$gapFlash = '';
$gapError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gap_op']) && $canReviewGaps) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $gapError = t('assessment-gaps.err_csrf');
    } else {
        $gapQid = (int)($_POST['question_id'] ?? 0);
        $gapRow = null;
        foreach ($assessmentService->evaluateGaps((int)$assessment['id']) as $g) {
            if ($g['question_id'] === $gapQid) { $gapRow = $g; break; }
        }
        if (!$gapRow) {
            $gapError = t('assessment-gaps.err_not_a_gap');
        } elseif ($_POST['gap_op'] === 'review') {
            $gapStatus = (string)($_POST['gap_status'] ?? '');
            $gapNote = (string)($_POST['gap_note'] ?? '');
            try {
                $assessmentService->saveGapReview((int)$assessment['id'], $gapQid, $gapStatus, $gapNote, null, $user);
                $auth->audit($user['id'], 'assessment_gap_review', 'vendor_assessments', (int)$assessment['id'], [
                    'old' => ['question_id' => $gapQid, 'status' => $gapRow['status'], 'note' => $gapRow['note']],
                    'new' => ['question_id' => $gapQid, 'status' => $gapStatus, 'note' => mb_substr(trim($gapNote), 0, 4000)],
                ]);
                $gapFlash = t('assessment-gaps.ok_saved');
            } catch (InvalidArgumentException $e) {
                $gapError = t('assessment-gaps.err_invalid_status');
            } catch (Exception $e) {
                error_log('Gap review save failed: ' . $e->getMessage());
                $gapError = t('assessment-gaps.err_save_failed');
            }
        } elseif ($_POST['gap_op'] === 'action' && $canGapAction) {
            if (!empty($gapRow['action_id'])) {
                $gapError = t('assessment-gaps.err_action_exists');
            } else {
                try {
                    $days = ['high' => 14, 'medium' => 30, 'low' => 60][$gapRow['severity']] ?? 30;
                    $desc = t('assessment-gaps.action_description', $assessment['template_name'], $gapRow['question'],
                        $gapRow['answer'] === '' ? t('assessment-report.no_answer') : implode(', ', (array)(json_decode($gapRow['answer'], true) ?: [$gapRow['answer']])),
                        $gapRow['guidance']);
                    $actionId = (int)$db->insert('vendor_scheduled_actions', [
                        'request_id' => (int)$assessment['vendor_request_id'],
                        'action' => 'contact_vendor',
                        'scheduled_date' => date('Y-m-d', strtotime('+' . $days . ' days')),
                        'description' => mb_substr($desc, 0, 60000),
                        'status' => 'pending',
                        'created_by' => (int)$user['id'],
                    ]);
                    $assessmentService->saveGapReview((int)$assessment['id'], $gapQid,
                        $gapRow['status'] === 'open' ? 'remediating' : $gapRow['status'], (string)$gapRow['note'], $actionId ?: null, $user);
                    $auth->audit($user['id'], 'scheduled_action_create', 'vendor_scheduled_actions', (int)$assessment['vendor_request_id'], [
                        'new' => ['action' => 'contact_vendor', 'source' => 'assessment_gap', 'assessment_id' => (int)$assessment['id'], 'question_id' => $gapQid, 'action_id' => $actionId],
                    ]);
                    $gapFlash = t('assessment-gaps.ok_action_created');
                } catch (Exception $e) {
                    error_log('Gap action create failed: ' . $e->getMessage());
                    $gapError = t('assessment-gaps.err_save_failed');
                }
            }
        }
    }
}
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
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', sans-serif; background: #f9fafb; }

        /* Top header bar with assessment name and status badge */
        .header {
            background: white;
            border-bottom: 3px solid var(--theme-header-color);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header h1 { font-size: 20px; margin: 0; color: #333; }
        .header-meta { color: #666; font-size: 13px; }

        .container { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }

        /* Back link -- the escape hatch */
        .back-link {
            display: inline-flex; align-items: center; gap: 5px;
            color: var(--theme-header-color); text-decoration: none;
            font-size: 14px; margin-bottom: 20px;
        }
        .back-link:hover { text-decoration: underline; }

        /* Summary cards -- at-a-glance info about the assessment */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
        }
        .summary-card label {
            display: block;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .summary-card .value {
            font-size: 16px;
            font-weight: 500;
            color: #333;
        }

        /* Status badges -- color-coded for your viewing pleasure */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-in-progress { background: #dbeafe; color: #1e40af; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-expired { background: #fef2f2; color: #991b1b; }

        /* Progress bar in the summary cards */
        .progress-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 8px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 0.3s;
        }

        /* Section cards -- each one holds a group of questions and responses */
        .section-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .section-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .section-header h3 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        .section-status {
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 12px;
        }
        .section-complete { background: #dcfce7; color: #166534; }
        .section-incomplete { background: #fef3c7; color: #92400e; }

        .section-body { padding: 20px; }

        /* Individual question/response pairs */
        .question-item {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .question-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .question-text {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .question-text .required { color: #ef4444; }
        .response-value {
            background: #f9fafb;
            padding: 12px 15px;
            border-radius: 6px;
            color: #333;
            font-size: 14px;
        }
        .response-value.empty {
            color: #999;
            font-style: italic;
        }
        .response-file a {
            color: var(--theme-header-color);
            text-decoration: none;
        }
        .response-file a:hover { text-decoration: underline; }

        /* Special section for when the vendor uploaded an ISO certificate */
        .certificate-section {
            background: #f0fdf4;
            border: 2px solid #22c55e;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }
        .certificate-section h3 {
            color: #166534;
            margin: 0 0 10px 0;
        }
        .certificate-section a {
            color: #166534;
            font-weight: 500;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: var(--theme-header-color); color: white; }

        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start; }
            .summary-cards { grid-template-columns: 1fr 1fr; }
        }
        .pdf-report-btn { display:inline-block; padding:7px 14px; border:1px solid var(--theme-header-color); color: var(--theme-header-color); border-radius:6px; text-decoration:none; font-size:13px; font-weight:500; background:#fff; }
        .pdf-report-btn:hover { background:#f3f4f6; }
        .gap-flash { padding:10px 14px; border-radius:6px; margin:0 0 14px; font-size:14px; }
        .gap-flash-ok { background:#dcfce7; color:#166534; } .gap-flash-err { background:#fef2f2; color:#991b1b; }
        .gaps-card { border-left:4px solid #dc2626; }
        .gap-intro { margin:0 0 12px; color:#4b5563; font-size:13px; }
        .gap-item { border:1px solid #e5e7eb; border-radius:8px; padding:12px 14px; margin-bottom:10px; background:#fff; }
        .gap-top { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px; font-size:12px; }
        .gap-sev { font-weight:700; padding:2px 8px; border-radius:10px; }
        .gap-sev-high .gap-sev { background:#fef2f2; color:#991b1b; } .gap-sev-medium .gap-sev { background:#fef3c7; color:#92400e; } .gap-sev-low .gap-sev { background:#f3f4f6; color:#374151; }
        .gap-status { padding:2px 8px; border-radius:10px; background:#eef2ff; color:#3730a3; }
        .gap-status-resolved, .gap-status-not_applicable { background:#dcfce7; color:#166534; } .gap-status-accepted { background:#f3f4f6; color:#374151; }
        .gap-section { color:#6b7280; }
        .gap-answer, .gap-expected { font-size:13px; margin-top:4px; } .gap-expected { color:#166534; }
        .gap-guidance { font-size:13px; color:#374151; background:#f9fafb; border-left:3px solid #9ca3af; padding:6px 10px; margin-top:6px; }
        .gap-note { font-size:13px; margin-top:6px; color:#1f2937; } .gap-by { display:block; color:#6b7280; font-size:12px; }
        .gap-action-link { font-size:13px; margin-top:6px; }
        .gap-form { display:inline-flex; gap:6px; align-items:center; margin:8px 8px 0 0; flex-wrap:wrap; }
        .gap-form select, .gap-form input[type=text] { padding:5px 8px; border:1px solid #d1d5db; border-radius:4px; font-size:13px; }
        .gap-form input[type=text] { min-width:260px; }
        .gap-btn { padding:5px 12px; border-radius:4px; border:1px solid var(--theme-header-color); background: var(--theme-header-color); color:#fff; font-size:13px; cursor:pointer; }
        .gap-btn-outline { background:#fff; color: var(--theme-header-color); }
    </style>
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
        // Check AI availability and cert doc count for auto-fill button
        $showAiAutofill = false;
        if (($isAdmin || $isCyberTPRM) && $assessment['vendor_request_id'] && $assessment['status'] !== 'completed') {
            if (AIPlatformService::getInstance()->isEnabled()) {
                $certDocCount = $db->fetchOne(
                    "SELECT COUNT(*) as cnt FROM vendor_documents
                     WHERE vendor_request_id = :id AND document_type = 'certification'
                       AND is_active = 1
                       AND mime_type IN ('application/pdf', 'text/csv', 'application/vnd.ms-excel',
                                         'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                       AND (certification_expiration_date IS NULL OR certification_expiration_date >= CURDATE())",
                    [':id' => $assessment['vendor_request_id']]
                );
                $showAiAutofill = ($certDocCount && $certDocCount['cnt'] > 0);
            }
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
            $questions = $assessmentService->getQuestions($section['id']);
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
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php if ($showAiAutofill): ?>
    <script nonce="<?php echo cspNonce(); ?>">
    var csrfToken = <?php echo json_encode($csrfToken); ?>;
    window.aiAutofillAssessment = function() {
        if (!confirm('This will analyze the vendor\'s certification documents and pre-fill unanswered questions. Existing answers will not be changed. Continue?')) return;

        var btn = document.getElementById('aiAutofillBtn');
        var status = document.getElementById('aiAutofillStatus');
        btn.disabled = true;
        btn.innerHTML = '\u23F3 Analyzing documents...';
        status.style.display = 'block';
        status.style.color = '#6b7280';
        status.textContent = 'Analyzing certification documents (PDF, CSV, Excel). This may take a minute...';

        fetch('api/assessment-ai-autofill.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                csrf_token: csrfToken,
                assessment_id: <?php echo $assessment['id']; ?>
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) csrfToken = data.csrf_token;
            if (data.error) {
                btn.disabled = false;
                btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                status.style.color = '#dc2626';
                status.textContent = data.error || 'Auto-fill failed.';
                return;
            }
            if (data.queued && data.job_id) {
                status.textContent = 'Analyzing certification documents. This may take a minute...';
                var pollInterval = setInterval(function() {
                    fetch('api/ai-job-status.php?id=' + data.job_id)
                    .then(function(r) { return r.json(); })
                    .then(function(poll) {
                        if (poll.csrf_token) csrfToken = poll.csrf_token;
                        if (poll.status === 'completed' && poll.result) {
                            clearInterval(pollInterval);
                            // Apply the validated answers to the assessment
                            fetch('api/assessment-ai-apply.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({ csrf_token: csrfToken, job_id: data.job_id })
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(applyData) {
                                if (applyData.csrf_token) csrfToken = applyData.csrf_token;
                                if (applyData.success) {
                                    status.style.color = '#16a34a';
                                    status.textContent = 'Filled ' + applyData.filled + ' of ' + applyData.total + ' unanswered questions. Reloading...';
                                    setTimeout(function() { location.reload(); }, 1500);
                                } else {
                                    btn.disabled = false;
                                    btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                                    status.style.color = '#dc2626';
                                    status.textContent = applyData.error || 'Failed to apply answers.';
                                }
                            })
                            .catch(function() {
                                btn.disabled = false;
                                btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                                status.style.color = '#dc2626';
                                status.textContent = 'Network error applying answers. Please try again.';
                            });
                        } else if (poll.status === 'failed') {
                            clearInterval(pollInterval);
                            btn.disabled = false;
                            btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                            status.style.color = '#dc2626';
                            status.textContent = poll.error || 'Processing failed. Please try again.';
                        }
                    })
                    .catch(function() {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                        status.style.color = '#dc2626';
                        status.textContent = 'Network error. Please try again.';
                    });
                }, 3000);
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
            status.style.display = 'block';
            status.style.color = '#dc2626';
            status.textContent = 'Network error. Please try again.';
        });
    };
    </script>
    <?php endif; ?>

    <?php if ($showImportPdf): ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var modal   = document.getElementById('importPdfModal');
        var btn     = document.getElementById('importPdfBtn');
        var closeX  = document.getElementById('importPdfCloseX');
        var cancel  = document.getElementById('importPdfCancelBtn');
        var form    = document.getElementById('importPdfForm');
        var submit  = document.getElementById('importPdfSubmitBtn');
        var status  = document.getElementById('importPdfStatus');
        if (!modal || !btn || !form) return;

        function open()  { status.style.display = 'none'; form.reset(); modal.style.display = 'flex'; }
        function close() { modal.style.display = 'none'; }

        btn.addEventListener('click', open);
        closeX.addEventListener('click', close);
        cancel.addEventListener('click', close);
        modal.addEventListener('click', function(e) { if (e.target === modal) close(); });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submit.disabled = true;
            submit.textContent = 'Importing...';
            status.style.display = 'block';
            status.style.background = '#eff6ff';
            status.style.color = '#1e40af';
            status.textContent = 'Reading the file and matching answers...';

            var data = new FormData(form);
            fetch('api/assessment-import.php', { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(json) {
                    if (json && json.success) {
                        status.style.background = '#f0fdf4';
                        status.style.color = '#166534';
                        status.textContent = json.message || 'Imported successfully.';
                        setTimeout(function() { window.location.reload(); }, 1200);
                    } else {
                        status.style.background = '#fef2f2';
                        status.style.color = '#991b1b';
                        status.textContent = (json && json.message) || 'Import failed.';
                        submit.disabled = false;
                        submit.textContent = 'Import';
                    }
                })
                .catch(function() {
                    status.style.background = '#fef2f2';
                    status.style.color = '#991b1b';
                    status.textContent = 'Network error during import.';
                    submit.disabled = false;
                    submit.textContent = 'Import';
                });
        });
    })();
    </script>
    <?php endif; ?>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
