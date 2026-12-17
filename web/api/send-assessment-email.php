<?php
/**
 * Send Assessment Email API
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Sends a vendor security assessment request email via the configured SMTP
 * server instead of relying on mailto: links. This endpoint is called by the
 * "Email" button on the vendor assessments page when email notifications are
 * enabled in Admin > Email Settings, and by the Email button on a vendor's
 * Assessments tab. Returns JSON with success/failure status
 * so the frontend can show appropriate feedback.
 */

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once __DIR__ . '/../includes/classes/VendorAssessmentService.php';

requireAuth();

$auth = Auth::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();

// Same roles as vendor-assessments.php. Reviewers (admin, cyber_tprm,
// procurement, legal) may email any assessment whose template lists no send
// groups; a stakeholder only the assessments of vendors they own or are linked
// to. A template that lists send groups can be sent only by admin, cyber_tprm
// and members of those groups with assessment.send_assigned (all checked per
// assessment below). Auditors are read-only on assessments.
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
$isStakeholder = hasGroup('stakeholder');
$isReviewer = $isAdmin || $isCyberTPRM || $isProcurement;
$canSendAssigned = hasPermission('assessment.send_assigned');

if ((!$isReviewer && !$isStakeholder && !$canSendAssigned) || hasGroup('auditor')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

// CSRF validation
$csrfToken = $input['csrf_token'] ?? '';
if (!$security->validateCSRFToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

$uuid = trim((string)($input['uuid'] ?? ''));
$vendorEmail = trim((string)($input['vendor_email'] ?? ''));

if ($uuid === '' || $vendorEmail === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields.', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

if (!filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address.', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

// Load the assessment by its token and check this user may send it. A missing
// assessment and one the user may not send get the same answer. The vendor
// name in the email comes from the record, never from the request.
$db = Database::getInstance();
$assessment = $db->fetchOne(
    "SELECT va.id as assessment_id, va.uuid, va.vendor_name, va.vendor_contact_name, va.template_id, va.vendor_request_id,
            va.created_by, va.status, va.expires_at,
            vor.primary_contact_details as full_name,
            at.name as assessment_name
     FROM vendor_assessments va
     LEFT JOIN vendor_onboarding_requests vor ON va.vendor_request_id = vor.id
     LEFT JOIN assessment_templates at ON va.template_id = at.id
     WHERE va.uuid = ?",
    [$uuid]
);
$user = $auth->getUser();
if (!$assessment || !VendorAssessmentService::canSendAssessment($db, $assessment, (int)($user['id'] ?? 0), $isReviewer)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Assessment not found.', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}
if (($assessment['status'] ?? '') === 'completed') {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'This assessment is already completed.', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$assessmentUrl = baseUrl('vendor-assessment.php?token=' . rawurlencode((string)$assessment['uuid']));
$vendorName = (string)$assessment['vendor_name'];
$contactName = !empty($assessment['vendor_contact_name']) ? $assessment['vendor_contact_name'] : null;
$templateId = !empty($assessment['template_id']) ? (int)$assessment['template_id'] : null;
$fullName = !empty($assessment['full_name']) ? $assessment['full_name'] : null;
$expiresAt = !empty($assessment['expires_at']) ? $assessment['expires_at'] : null;
$assessmentName = !empty($assessment['assessment_name']) ? $assessment['assessment_name'] : null;

try {
    require_once __DIR__ . '/../includes/classes/EmailService.php';
    $encryption = new Encryption();
    $emailService = new EmailService($db, $encryption);

    if (!$emailService->isEnabled()) {
        echo json_encode(['success' => false, 'message' => 'Email notifications are not enabled.', 'csrf_token' => $security->getCSRFToken()]);
        exit;
    }

    $result = $emailService->sendAssessmentEmail($vendorEmail, $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt, $assessmentName);
    $result = ['success' => !empty($result['success']), 'message' => (string)($result['message'] ?? '')];

    $assessmentId = (int)$assessment['assessment_id'];
    VendorAssessmentService::auditEvent($db, !empty($result['success']) ? 'assessment_sent' : 'assessment_send_failed', $assessmentId, [
        'recipient_email' => $vendorEmail,
        'recipient_name'  => $contactName,
        'trigger'         => 'manual',
        'error'           => !empty($result['success']) ? null : ($result['message'] ?? null),
    ], (int)$user['id']);
    if (!empty($result['success'])) {
        // Record in tracking table so cron won't re-send
        VendorAssessmentService::recordInitialSend($db, $assessmentId, $vendorEmail, $expiresAt);
    }

    // Include refreshed CSRF token so the caller can update its state
    $result['csrf_token'] = $security->getCSRFToken();
    echo json_encode($result);

} catch (Exception $e) {
    error_log('Send assessment email API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to send email.']);
}
