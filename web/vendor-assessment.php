<?php
/**
 * Public Vendor Assessment Form - The Questionnaire From the Outside
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the public-facing assessment form that vendors fill out -- no login required.
 * Access is controlled via a unique UUID token in the URL, so basically a secret link.
 * It's a multi-step wizard with autosave (because nobody wants to lose 30 minutes of
 * typing to a browser crash), section navigation, progress tracking, and even an
 * option to upload an ISO 27001 certificate to skip the whole questionnaire.
 * Vendors can drag-and-drop files, navigate between sections, and submit when done.
 * Think of it as a really polished Google Form, but for security questionnaires.
 */

// Boot up the app. No auth required here -- this is a public form.
require_once 'includes/init.php';

// No authentication required - this is a public form accessed via UUID token
$security = Security::getInstance();
$db = Database::getInstance();

// Fire up the assessment service and make sure the tables exist
require_once __DIR__ . '/includes/classes/VendorAssessmentService.php';

/** Escaped HTML for a question's "?" help panel (see VendorAssessmentService::renderHelpHtml). */
/** Extra statement the template asks the submitter to attest to ('' if none). Set after the template loads. */
$attestationExtra = '';

function renderQuestionHelp(string $text): string {
    return VendorAssessmentService::renderHelpHtml($text);
}
$assessmentService = new VendorAssessmentService();
$assessmentService->initializeTables();

// ============================================================================
// TOKEN VALIDATION
// The UUID token in the URL is the vendor's "key" to this assessment.
// No token = no assessment. Wrong token = also no assessment.
// ============================================================================
$uuid = $_GET['token'] ?? '';
if (empty($uuid)) {
    http_response_code(404);
    die(e(t('vendor-assessment.not_found')));
}

// Look up the assessment by UUID
$assessment = $assessmentService->getAssessmentByUUID($uuid);
if (!$assessment) {
    http_response_code(404);
    die(e(t('vendor-assessment.not_found')));
}

// ============================================================================
// COMPLETED / EXPIRED ASSESSMENTS ARE NOT PUBLIC
// A valid token grants PUBLIC access only while the assessment is still open
// (not yet submitted and not past its expiry). Once it is completed or expired,
// the secret link must stop working for anonymous visitors -- otherwise anyone
// who ever held the link (or it leaks) could read the vendor's filled-out
// answers back through ?edit=1. From that point on, only authenticated
// administrators or cyber_tprm members may open it; everyone else gets a 404
// that is indistinguishable from a bad token, so we never confirm the
// assessment exists. hasGroup()/isAdmin()/is_super_admin are all safe to call
// on this public (no requireAuth) page -- they read the session and return
// false for anonymous visitors rather than redirecting.
$isExpired = $assessmentService->isExpired($assessment);
$isCompleted = ($assessment['status'] === 'completed');

$session = Session::getInstance();
$isPrivilegedViewer = VendorAssessmentService::privilegedViewer();

if (($isCompleted || $isExpired) && !$isPrivilegedViewer) {
    http_response_code(404);
    die(e(t('vendor-assessment.not_found')));
}
// Past this point the assessment is either still open, or a privileged reviewer
// is looking at a completed/expired one -- expiry no longer blocks them so they
// can still review or correct the responses.
// ============================================================================

// A Shadow SaaS "User Request" form (an employee explaining how they use an
// app): the attestation asks for first and last name and the configured
// statement; the email is the one the request was sent to and cannot be edited.
$isUserRequest = (($assessment['template_category'] ?? '') === 'user_request');
$userRequestAttestation = '';
if ($isUserRequest) {
    require_once __DIR__ . '/includes/classes/ShadowSaasRequestService.php';
    $userRequestAttestation = ShadowSaasRequestService::attestationText();
}

// Check if they already submitted this thing. If so, show a "thanks" message.
// The ?edit=1 parameter allows re-editing a completed assessment (used by internal Edit button)
// without changing the assessment status -- status stays completed until re-submitted.
// A signed-in user who fills in the onboarding request is our own staff, not the vendor: they are told what happens
// next, get a way back, and their own name and title are filled in at sign-off.
$staffRequester = null;
if (($assessment['template_category'] ?? '') === 'onboarding' && Session::getInstance()->get('authenticated', false) === true) {
    $staffRequester = Database::getInstance()->fetchOne('SELECT full_name, job_title, email FROM users WHERE id = :id',
        [':id' => (int)Auth::getInstance()->getUserId()]) ?: null;
}

$forceEdit = isset($_GET['edit']) && $_GET['edit'] === '1';
$editQs = $forceEdit ? '&edit=1' : ''; // every link inside the form keeps the edit mode
if ($assessment['status'] === 'completed' && !$forceEdit) {
    $completedView = true;
} else {
    $completedView = false;
    // First time opening? Mark it as in_progress so the admin knows someone's working on it
    if ($assessment['status'] === 'pending') {
        $assessmentService->updateStatus($assessment['id'], 'in_progress');
        $assessment['status'] = 'in_progress';
    }
}

// Load up the sections, figure out how far along the vendor is, and grab existing responses
$sections = $assessmentService->getSections($assessment['template_id']);
$attestationTpl = $db->fetchOne('SELECT attestation_statement FROM assessment_templates WHERE id = :id',
    [':id' => (int)$assessment['template_id']]);
$attestationExtra = trim((string)($attestationTpl['attestation_statement'] ?? ''));

// Onboarding role visibility: hide role-restricted sections from this viewer. The
// public vendor (no login) has no role, so any restricted section/question is
// internal-only and hidden from them; logged-in privileged viewers see what their
// role allows; super admins see everything. (Safe to call on this public page.)
$vaViewerGroups = ACL::getInstance()->getUserGroups();
$vaViewerSuper = (bool)$session->get('is_super_admin');
// Custom (added) fields/sections are hidden by default; standard questions stay visible.
$vaCustomMaps = $assessmentService->getOnboardingCustomMaps($assessment['template_id']);
$sections = array_values(array_filter($sections, function($s) use ($vaViewerGroups, $vaViewerSuper, $vaCustomMaps) {
    return VendorAssessmentService::roleCanSee($s['visible_roles'] ?? null, $s['editable_roles'] ?? null, $vaViewerGroups, $vaViewerSuper, isset($vaCustomMaps['sections'][(int)$s['id']]));
}));

$completionStatus = $assessmentService->getCompletionStatus($assessment['id']);
$responses = $assessmentService->getResponses($assessment['id']);

// Certificate-upload mode for this template: none | skip | minimal. In "minimal"
// mode the vendor must BOTH upload a certificate AND answer the subset of questions
// the admin flagged (include_in_minimal); the certificate no longer auto-completes
// the assessment. getMinimalCompletionStatus() omits sections with no selected
// questions from $completionStatus['sections'], which we reuse to drive navigation.
$certMode = $assessmentService->getEffectiveCertificateMode($assessment);
$isMinimal = ($certMode === 'minimal');

// Section indexes the vendor actually steps through. In minimal mode, only the
// sections that carry selected questions are navigable; otherwise, all sections.
$navIndexes = [];
foreach ($sections as $i => $section) {
    if ($isMinimal && !isset($completionStatus['sections'][$section['id']])) {
        continue;
    }
    $navIndexes[] = $i;
}

// Figure out which section we're currently viewing. In minimal mode, land the
// vendor on the certificate step first until they've uploaded one, then on the
// first section that actually has selected questions.
$defaultSectionIndex = ($isMinimal && !$assessment['certificate_uploaded'])
    ? -1
    : (!empty($navIndexes) ? $navIndexes[0] : 0);
$currentSectionIndex = isset($_GET['section']) ? intval($_GET['section']) : $defaultSectionIndex;

// Section index -1 is the special "upload your certificate" section. In skip mode
// it disappears once a cert is uploaded; in minimal mode it stays available (so the
// vendor can review/replace the cert) since the cert alone doesn't finish the job.
$showCertificateUpload = $assessment['allow_certificate_upload'] && $currentSectionIndex === -1
    && ($isMinimal || !$assessment['certificate_uploaded']);

// Clamp the section index to valid bounds (no going off the rails)
if ($currentSectionIndex >= count($sections)) {
    $currentSectionIndex = count($sections) - 1;
}
if ($currentSectionIndex < -1) {
    $currentSectionIndex = $assessment['allow_certificate_upload'] ? -1 : 0;
}

// Load the questions for whatever section we're on. In minimal mode only the
// flagged subset is presented and counted.
$currentSection = null;
$currentQuestions = [];
if ($currentSectionIndex >= 0 && isset($sections[$currentSectionIndex])) {
    $currentSection = $sections[$currentSectionIndex];
    $currentQuestions = $assessmentService->getQuestions($currentSection['id'], $assessment['id']);
    // Drop role-restricted questions this viewer can't see (section already passed).
    $currentQuestions = array_values(array_filter($currentQuestions, function($q) use ($vaViewerGroups, $vaViewerSuper, $vaCustomMaps) {
        return VendorAssessmentService::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $vaViewerGroups, $vaViewerSuper, isset($vaCustomMaps['questions'][(int)$q['id']]));
    }));
    if ($isMinimal) {
        $currentQuestions = array_values(array_filter($currentQuestions, function($q) {
            return !empty($q['include_in_minimal']);
        }));
    }
}

// Load app-level theme from app_config (no user is logged in on this public page)
$themeKeys = ['logo_url', 'footer_logo_url', 'header_color', 'footer_color', 'button_color'];
$theme = [
    'logo_url' => 'app/images/logo-default-418x78.png',
    'footer_logo_url' => 'app/images/logo-inverse-416x78.png',
    'header_color' => '#35a0a3',
    'footer_color' => '#1a365d',
    'button_color' => '#35a0a3',
];
foreach ($themeKeys as $tk) {
    $val = getAppConfig($tk);
    if (!empty($val)) $theme[$tk] = $val;
}
$companyName = getAppConfig('company_name', '');

// CSRF token for form submissions -- yes, even public forms need this
$csrfToken = $security->generateCSRFToken();

// Localization note: assessment content is admin-authored dynamic text, so
// instead of a paid/slow AI translation service we let vendors use their
// browser's built-in "Translate page" feature (Chrome/Edge/Safari/Firefox).
// The page declares its source language as English below, which is what lets
// browsers detect it and offer to translate into the vendor's language. Answer
// option VALUES stay original English (only the visible label gets translated
// by the browser), so submitted responses, scoring, and logic are unaffected.
?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/head.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/styles-2.php'; ?>
<body>
    <header class="header">
        <?php if (!empty($theme['logo_url'])): ?>
        <div class="header-logo">
            <img src="<?php echo htmlspecialchars($theme['logo_url']); ?>" alt="Logo">
        </div>
        <?php endif; ?>
        <h1><?php echo htmlspecialchars($assessment['template_name']); ?></h1>
        <p><?php echo e(t($isUserRequest ? 'vendor-assessment.application_label' : 'vendor-assessment.vendor_label', $assessment['vendor_name'])); ?></p>
    </header>

    <div class="container">
        <?php if ($completedView): ?>
        <!-- They already submitted -- show the "thanks" screen -->
        <div class="form-card">
            <div class="completed-message">
                <div class="icon">&#9989;</div>
                <h2><?php echo e(t($staffRequester ? 'vendor-assessment.request_submitted_title' : 'vendor-assessment.completed_title')); ?></h2>
                <p><?php echo e(t($staffRequester ? 'vendor-assessment.request_submitted_message' : 'vendor-assessment.completed_message')); ?></p>
                <?php if ($staffRequester): ?>
                <p style="margin-top: 15px;"><a href="vendor-onboarding-list.php" class="btn btn-primary" style="display: inline-block;"><?php echo e(t('vendor-assessment.back_to_vendors')); ?></a></p>
                <?php endif; ?>
                <?php if ($assessment['certificate_uploaded']): ?>
                <p style="margin-top: 15px; color: #22c55e;"><strong><?php echo e(t('vendor-assessment.cert_uploaded_success')); ?></strong></p>
                <p style="margin-top: 10px;"><a href="api/assessment-certificate-download.php?token=<?php echo urlencode($uuid); ?>" class="btn btn-secondary" style="display: inline-block;" target="_blank"><?php echo e(t('vendor-assessment.download_certificate')); ?></a></p>
                <?php endif; ?>
            </div>
        </div>

        <?php else: ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/questionnaire.php'; ?>
        <?php endif; ?>
    </div>

<?php require __DIR__ . '/includes/pages/vendor-assessment/view/modals.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/script-autosave.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/script-submit.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessment/view/script-extras.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/phone-input.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/vat-input.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/domain-input.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>

    <footer class="assessment-footer">
        <div class="assessment-footer-body">
            <div class="assessment-footer-brand">
                <?php if (!empty($theme['footer_logo_url'])): ?>
                <img src="<?php echo htmlspecialchars($theme['footer_logo_url']); ?>" alt="Logo">
                <?php endif; ?>
            </div>
            <div>
                <?php if ($companyName): ?>
                <span><?php echo htmlspecialchars($companyName); ?> &copy; <?php echo date('Y'); ?>. All Rights Reserved</span>
                <?php endif; ?>
            </div>
        </div>
    </footer>

<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
