<?php
/**
 * API: Apply AI Auto-Fill Results to Assessment
 *
 * Called by the frontend after polling detects that an assessment_autofill
 * AI job has completed. Saves the validated answers to the assessment.
 *
 * Author: Tim Rice
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();

header('Content-Type: application/json');

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// CSRF validation
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['csrf_token']) || !$security->validateCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$newCsrfToken = $security->getCSRFToken();

// Validate job_id
$jobId = intval($input['job_id'] ?? 0);
if (!$jobId) {
    echo json_encode(['error' => 'Missing job ID', 'csrf_token' => $newCsrfToken]);
    exit;
}

// Load completed job (must belong to this user)
$job = $db->fetchOne(
    "SELECT id, status, result_payload, request_payload FROM ai_job_queue
     WHERE id = ? AND user_id = ? AND job_type = 'assessment_autofill'",
    [$jobId, $user['id']]
);

if (!$job || $job['status'] !== 'completed') {
    echo json_encode(['error' => 'Job not found or not yet completed', 'csrf_token' => $newCsrfToken]);
    exit;
}

$result = json_decode($job['result_payload'], true);
$requestPayload = json_decode($job['request_payload'], true);

if (!$result || empty($result['answers'])) {
    echo json_encode([
        'success' => true,
        'filled' => 0,
        'skipped' => $result['total'] ?? 0,
        'total' => $result['total'] ?? 0,
        'csrf_token' => $newCsrfToken,
    ]);
    exit;
}

$assessmentId = intval($requestPayload['context']['assessment_id'] ?? 0);
$assessmentStatus = $requestPayload['context']['assessment_status'] ?? '';

if (!$assessmentId) {
    echo json_encode(['error' => 'Invalid assessment data in job', 'csrf_token' => $newCsrfToken]);
    exit;
}

// Save each validated answer
require_once __DIR__ . '/../includes/classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();

// SECURITY (IDOR): only write answers whose question_id actually belongs to this
// assessment's template, mirroring the autosave/batch-save/file-upload guards.
// Prevents off-template / cross-template writes (and field-mapped mutations such
// as vendor_name) if a malformed/poisoned answer id reaches the apply step.
$applyAssessment = $assessmentService->getAssessmentById($assessmentId);
require_once __DIR__ . '/../includes/classes/AssessmentPolicyPage.php';
if (!$applyAssessment || AssessmentPolicyPage::access($db, $applyAssessment) === null) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied', 'csrf_token' => $newCsrfToken]);
    exit;
}
if ($applyAssessment['status'] === 'completed') {
    echo json_encode(['error' => 'Cannot auto-fill a completed assessment', 'csrf_token' => $newCsrfToken]);
    exit;
}
$applyTemplateId = $applyAssessment['template_id'];

// In the order of the questionnaire, so that the answer that opens a question is saved before the question itself.
$given = array_column($result['answers'], 'value', 'id');
$inferred = array_filter(array_column($result['answers'], 'inferred', 'id'));
$toCheck = [];
$filled = $applies = $waiting = 0;
$saved = $assessmentService->getResponses($assessmentId);
foreach ($assessmentService->getSections($applyTemplateId) as $section) {
    foreach ($assessmentService->getQuestions($section['id'], $assessmentId) as $q) {
        $qid = (int)$q['id'];
        if ($q['question_type'] === 'file' || (string)($saved[$qid]['response_value'] ?? '') !== '') continue;
        $visible = $assessmentService->isQuestionVisible($q, $saved);
        if ($visible) $applies++;
        if (!array_key_exists($qid, $given) || !$assessmentService->questionBelongsToTemplate($qid, $applyTemplateId, $assessmentId)) continue;
        // Its opening question has an answer that rules it out. Without an answer yet, ours waits for the reviewer.
        if (!$visible && (string)($saved[(int)$q['depends_on_question_id']]['response_value'] ?? '') !== '') continue;
        $assessmentService->saveResponse($assessmentId, $qid, $given[$qid]);
        $saved[$qid] = ['response_value' => $given[$qid]];
        $visible ? $filled++ : $waiting++;
        if (isset($inferred[$qid])) $toCheck[] = $q['question_text'];
    }
}

// Update assessment status from pending to in_progress if we filled anything
if ($filled + $waiting > 0 && $assessmentStatus === 'pending') {
    $assessmentService->updateStatus($assessmentId, 'in_progress');
}

echo json_encode([
    'success' => true,
    'filled' => $filled,
    'waiting' => $waiting,
    'skipped' => $applies - $filled,
    'total' => $applies,
    'to_check' => $toCheck, // answers drawn from the documents' context, not stated in them
    'csrf_token' => $newCsrfToken,
]);
