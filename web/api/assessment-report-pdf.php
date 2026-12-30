<?php
/**
 * Answered assessment report (PDF)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A printable record of a filled-in assessment: every question the respondent
 * could see (questions hidden by conditional logic are left out), the answers,
 * uploaded file names, and the attestation (name, title, email, phone, IP
 * address, time and the statement accepted).
 *
 * Two audiences:
 *   ?assessment_id=N  staff copy (signed in). Admin, cyber_tprm, procurement,
 *                     legal and auditor see any assessment; a stakeholder only
 *                     those of vendors they are linked to. Staff other than
 *                     stakeholders also get the Gaps section (internal rules
 *                     are never in the vendor copy).
 *   ?token=UUID       the respondent's own copy. Works while the assessment is
 *                     open, and for 30 minutes after this browser submitted it
 *                     (a session grant set on submit). After that the answers
 *                     are no longer public, the same rule as the form itself.
 */

require_once __DIR__ . '/../includes/init.php';

$db = Database::getInstance();
$session = Session::getInstance();
$service = new VendorAssessmentService();

$assessment = null;
$staffCopy = false;
$showGaps = false;

if (isset($_GET['token'])) {
    $uuid = (string)$_GET['token'];
    $assessment = preg_match('/^[A-Za-z0-9-]{16,64}$/', $uuid) ? $service->getAssessmentByUUID($uuid) : null;
    $open = $assessment && $assessment['status'] !== 'completed' && !$service->isExpired($assessment);
    $grants = $session->get('assessment_report_grants') ?: [];
    $granted = $assessment && isset($grants[$assessment['uuid']]) && (int)$grants[$assessment['uuid']] > time();
    if (!$assessment || (!$open && !$granted)) {
        http_response_code(404);
        die(e(t('vendor-assessment.not_found')));
    }
} else {
    requireAuth();
    $auth = Auth::getInstance();
    $user = $auth->getUser();
    $isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
    $isCyberTPRM = hasGroup('cyber_tprm');
    $isProcurement = hasGroup(['procurement', 'legal']);
    $isAuditor = hasGroup('auditor');
    $isStakeholder = hasGroup('stakeholder');
    if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor && !$isStakeholder) {
        http_response_code(403);
        die('Access denied.');
    }
    $assessment = $service->getAssessmentById((int)($_GET['assessment_id'] ?? 0));
    if (!$assessment) {
        http_response_code(404);
        die('Assessment not found.');
    }
    $broad = $isAdmin || $isCyberTPRM || $isProcurement || $isAuditor;
    if (!$broad) {
        $vrid = (int)($assessment['vendor_request_id'] ?? 0);
        $link = $vrid ? $db->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
            [':rid' => $vrid, ':uid' => (int)$user['id']]) : null;
        if (empty($link)) {
            http_response_code(403);
            die('Access denied.');
        }
    }
    if (($assessment['template_category'] ?? '') === 'user_request' && !$isAdmin && !$isCyberTPRM && !$isAuditor) {
        http_response_code(403);
        die('Access denied.');
    }
    $staffCopy = true;
    $showGaps = $broad;
}

$template = $service->getTemplate((int)$assessment['template_id']);
$responses = $service->getResponses((int)$assessment['id']);
// Same role gating as the form (vendor copy) and the staff view (staff copy).
$viewerGroups = $staffCopy ? ACL::getInstance()->getUserGroups() : [];
$viewerSuper = $staffCopy && (bool)$session->get('is_super_admin');
$customMaps = $service->getOnboardingCustomMaps((int)$assessment['template_id']);
$sections = [];
foreach ($service->getSections((int)$assessment['template_id']) as $sec) {
    if (!VendorAssessmentService::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $viewerGroups, $viewerSuper, isset($customMaps['sections'][(int)$sec['id']]))) continue;
    $qs = [];
    foreach ($service->getQuestions($sec['id'], $assessment['id']) as $qq) {
        if (!$service->isQuestionVisible($qq, $responses)) continue;
        if (!VendorAssessmentService::roleCanSee($qq['visible_roles'] ?? null, $qq['editable_roles'] ?? null, $viewerGroups, $viewerSuper, isset($customMaps['questions'][(int)$qq['id']]))) continue;
        $qs[] = $qq;
    }
    if ($qs) { $sec['questions'] = $qs; $sections[] = $sec; }
}
$gaps = $showGaps ? $service->evaluateGaps((int)$assessment['id']) : [];

$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$answerText = function (array $qq) use ($responses) {
    $r = $responses[$qq['id']] ?? null;
    if (!$r) return '';
    if ($qq['question_type'] === 'file') {
        return (string)($r['file_path'] ? ($r['response_value'] ?: basename((string)$r['file_path'])) : '');
    }
    $v = (string)($r['response_value'] ?? '');
    $d = json_decode($v, true);
    if (is_array($d)) $v = implode("\n", array_map(fn($x) => '- ' . (is_scalar($x) ? $x : ''), $d));
    if ($qq['question_type'] === 'phone' && $v !== '' && function_exists('phone_display')) $v = phone_display($v);
    return $v;
};

$companyName = (string)(getAppConfig('company_name', '') ?: '');
$generated = gmdate('Y-m-d H:i') . ' UTC';
$sevLabel = ['high' => t('assessment-gaps.severity_high'), 'medium' => t('assessment-gaps.severity_medium'), 'low' => t('assessment-gaps.severity_low')];
$statusLabel = [
    'open' => t('assessment-gaps.status_open'), 'remediating' => t('assessment-gaps.status_remediating'),
    'accepted' => t('assessment-gaps.status_accepted'), 'resolved' => t('assessment-gaps.status_resolved'),
    'not_applicable' => t('assessment-gaps.status_not_applicable'),
];

ob_start();
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 22mm 16mm 18mm 16mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1f2937; line-height: 1.4; }
  h1 { font-size: 15pt; margin: 0 0 2px; }
  .meta { color: #4b5563; font-size: 8.5pt; margin-bottom: 12px; }
  .meta td { padding: 1px 10px 1px 0; vertical-align: top; }
  h2 { font-size: 11.5pt; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1.5px solid #9ca3af; page-break-after: avoid; }
  .q { margin: 0 0 8px; page-break-inside: avoid; }
  .qt { font-weight: bold; }
  .qa { margin: 2px 0 0 10px; white-space: pre-wrap; }
  .qa.empty { color: #9ca3af; font-style: italic; }
  .box { border: 1px solid #d1d5db; padding: 8px 10px; margin-top: 8px; page-break-inside: avoid; }
  .box td { padding: 2px 12px 2px 0; vertical-align: top; }
  table.gaps { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
  table.gaps th, table.gaps td { border: 1px solid #d1d5db; padding: 4px 5px; vertical-align: top; text-align: left; }
  table.gaps th { background: #f3f4f6; }
  .sev-high { color: #991b1b; font-weight: bold; } .sev-medium { color: #92400e; font-weight: bold; } .sev-low { color: #374151; }
  .internal { color: #991b1b; font-size: 8pt; font-weight: bold; letter-spacing: .5px; }
  .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7.5pt; color: #6b7280; text-align: center; }
</style></head><body>
<div class="foot"><?php echo $h(($companyName !== '' ? $companyName . ' - ' : '') . ($template['name'] ?? '') . ' - ' . t('assessment-report.generated', $generated)); ?></div>
<?php if ($showGaps): ?><div class="internal"><?php echo $h(t('assessment-report.internal_copy')); ?></div><?php endif; ?>
<h1><?php echo $h($template['name'] ?? ''); ?></h1>
<table class="meta">
  <tr><td><?php echo $h(t('assessment-report.vendor')); ?></td><td><?php echo $h($assessment['vendor_name'] ?? ''); ?></td></tr>
  <?php if ($companyName !== ''): ?><tr><td><?php echo $h(t('assessment-report.requested_by')); ?></td><td><?php echo $h($companyName); ?></td></tr><?php endif; ?>
  <tr><td><?php echo $h(t('assessment-report.status')); ?></td><td><?php echo $h(ucfirst(str_replace('_', ' ', (string)$assessment['status']))); ?><?php echo !empty($assessment['completed_at']) ? $h(' - ' . date('Y-m-d H:i', strtotime($assessment['completed_at']))) : ''; ?></td></tr>
  <tr><td><?php echo $h(t('assessment-report.reference')); ?></td><td><?php echo $h($staffCopy ? ('#' . (int)$assessment['id']) : substr((string)$assessment['uuid'], 0, 8)); ?></td></tr>
</table>

<?php foreach ($sections as $sec): ?>
<h2><?php echo $h($sec['name']); ?></h2>
<?php foreach ($sec['questions'] as $qq): $ans = $answerText($qq); ?>
<div class="q">
  <div class="qt"><?php echo $h($qq['question_text']); ?></div>
  <div class="qa<?php echo $ans === '' ? ' empty' : ''; ?>"><?php echo $ans === '' ? $h(t('assessment-report.no_answer')) : $h($ans); ?></div>
</div>
<?php endforeach; ?>
<?php endforeach; ?>

<h2><?php echo $h(t('assessment-report.attestation')); ?></h2>
<?php if (!empty($assessment['submitter_attested'])): ?>
<div class="box">
  <table>
    <tr><td><?php echo $h(t('assessment-report.att_name')); ?></td><td><?php echo $h($assessment['submitter_name'] ?? ''); ?></td></tr>
    <tr><td><?php echo $h(t('assessment-report.att_title')); ?></td><td><?php echo $h($assessment['submitter_title'] ?? ''); ?></td></tr>
    <tr><td><?php echo $h(t('assessment-report.att_email')); ?></td><td><?php echo $h($assessment['submitter_email'] ?? ''); ?></td></tr>
    <tr><td><?php echo $h(t('assessment-report.att_phone')); ?></td><td><?php echo $h(!empty($assessment['submitter_phone']) && function_exists('phone_display') ? phone_display($assessment['submitter_phone']) : ($assessment['submitter_phone'] ?? '')); ?></td></tr>
    <tr><td><?php echo $h(t('assessment-report.att_ip')); ?></td><td><?php echo $h($assessment['submitter_ip_address'] ?? ''); ?></td></tr>
    <tr><td><?php echo $h(t('assessment-report.att_time')); ?></td><td><?php echo $h(!empty($assessment['attested_at']) ? date('Y-m-d H:i T', strtotime($assessment['attested_at'])) : ''); ?></td></tr>
  </table>
  <p style="margin:8px 0 0;"><?php echo $h(t('assessment-report.att_certified')); ?></p>
  <?php if (!empty($assessment['attestation_statement'])): ?>
  <p style="margin:6px 0 0; font-style: italic;"><?php echo nl2br($h($assessment['attestation_statement'])); ?></p>
  <?php endif; ?>
</div>
<?php else: ?>
<p class="qa empty"><?php echo $h(t('assessment-report.not_attested')); ?></p>
<?php endif; ?>

<?php if ($showGaps): ?>
<h2 style="page-break-before: always;"><?php echo $h(t('assessment-report.gaps_heading')); ?> <span class="internal">(<?php echo $h(t('assessment-report.internal_only')); ?>)</span></h2>
<?php if (!$gaps): ?>
<p><?php echo $h(t('assessment-report.no_gaps')); ?></p>
<?php else: ?>
<table class="gaps">
  <tr><th style="width:9%"><?php echo $h(t('assessment-report.th_severity')); ?></th><th style="width:30%"><?php echo $h(t('assessment-report.th_question')); ?></th><th style="width:17%"><?php echo $h(t('assessment-report.th_answer')); ?></th><th><?php echo $h(t('assessment-report.th_guidance')); ?></th><th style="width:13%"><?php echo $h(t('assessment-report.th_status')); ?></th></tr>
  <?php foreach ($gaps as $g): ?>
  <tr>
    <td class="sev-<?php echo $h($g['severity']); ?>"><?php echo $h($sevLabel[$g['severity']] ?? $g['severity']); ?></td>
    <td><?php echo $h($g['question']); ?></td>
    <td><?php echo $h($g['answer'] === '' ? t('assessment-report.no_answer') : implode(', ', (array)(json_decode($g['answer'], true) ?: [$g['answer']]))); ?></td>
    <td><?php echo $h($g['guidance']); ?></td>
    <td><?php echo $h($statusLabel[$g['status']] ?? $g['status']); ?><?php if ($g['note'] !== ''): ?><br><span style="color:#4b5563;"><?php echo $h($g['note']); ?></span><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
</body></html>
<?php
$html = ob_get_clean();

require_once __DIR__ . '/../vendor/autoload.php';
$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);
$options->set('isJavascriptEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');
$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('letter', 'portrait');
$dompdf->render();
$dompdf->addInfo('Title', (string)($template['name'] ?? 'Assessment') . ' - ' . (string)($assessment['vendor_name'] ?? ''));
$pdf = $dompdf->output();

if ($staffCopy) {
    Auth::recordEvent((int)$user['id'], 'assessment_report_pdf', 'vendor_assessments', (int)$assessment['id'], ['gaps_included' => $showGaps]);
}

$fname = preg_replace('/[^A-Za-z0-9._-]+/', '_', ($assessment['vendor_name'] ?: 'vendor') . '_' . ($template['name'] ?? 'assessment')) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['inline']) ? 'inline' : 'attachment') . '; filename="' . $fname . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;
exit;
