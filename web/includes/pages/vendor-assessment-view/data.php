<?php
// vendor-assessment-view.php: Permission checks, the assessment and its status, sections and responses, custom field
// visibility and gap rights. Included in place; runs in the page's scope.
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
require_once __DIR__ . '/../../classes/VendorAssessmentService.php';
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
