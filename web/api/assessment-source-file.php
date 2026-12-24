<?php
/**
 * API: Files attached to an assessment as sources for Auto-Fill
 *
 * POST op=upload (file) or op=delete (file id) from vendor-assessment-view.php; GET ?file=<id> downloads one.
 * For administrators, Cyber TPRM and Legal, on a questionnaire that asks for the vendor's policy page. A saved web page
 * is stored encrypted after a virus scan and only ever leaves as a download, so nothing in it can run in the app.
 *
 * Author: Tim Rice
 */
require_once __DIR__ . '/../includes/init.php';
requireAuth();
require_once __DIR__ . '/../includes/classes/AssessmentPolicyPage.php';

$db = Database::getInstance();
$security = Security::getInstance();
$service = new VendorAssessmentService();
$userId = (int)Auth::getInstance()->getUserId();

$fail = function (int $code, string $message) use ($security): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $message, 'csrf_token' => $security->getCSRFToken()]);
    exit;
};
// The file with this id and its assessment, when the user may use both
$load = function (string $uuid) use ($db, $service, $fail): array {
    $row = preg_match('/^[0-9a-f]{32}$/', $uuid) ? $db->fetchOne(
        'SELECT * FROM assessment_files WHERE file_uuid = :u AND file_type = :t',
        [':u' => $uuid, ':t' => AssessmentPolicyPage::FILE_TYPE]) : null;
    $assessment = $row ? $service->getAssessmentById((int)$row['assessment_id']) : null;
    if (!$assessment || AssessmentPolicyPage::access($db, $assessment) === null) $fail(404, t('vendor-assessment-view.source_failed'));
    return [$row, $assessment];
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    [$row] = $load(is_string($_GET['file'] ?? null) ? $_GET['file'] : '');
    try {
        $content = (new Encryption())->decryptRaw($row['encrypted_data']);
    } catch (Exception $e) {
        error_log('Assessment source file: ' . $e->getMessage());
        $fail(500, t('vendor-assessment-view.source_failed'));
    }
    Auth::recordEvent($userId, 'assessment_source_download', 'vendor_assessments', (int)$row['assessment_id'], ['filename' => $row['original_filename']]);
    header('Content-Type: application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($row['original_filename']));
    header('Content-Length: ' . strlen($content));
    header('Cache-Control: private, no-store');
    echo $content;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') $fail(405, 'Method not allowed');
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !$security->validateCSRFToken($token)) $fail(403, 'Invalid CSRF token');

header('Content-Type: application/json');
$op = $_POST['op'] ?? '';
if ($op === 'delete') {
    [$row, $assessment] = $load(is_string($_POST['file'] ?? null) ? $_POST['file'] : '');
    if ($assessment['status'] === 'completed') $fail(400, t('vendor-assessment-view.source_completed'));
    $db->query('DELETE FROM assessment_files WHERE id = :i', [':i' => $row['id']]);
    Auth::recordEvent($userId, 'assessment_source_delete', 'vendor_assessments', (int)$assessment['id'], ['filename' => $row['original_filename']]);
    echo json_encode(['success' => true, 'csrf_token' => $security->getCSRFToken()]);
    exit;
}
if ($op !== 'upload') $fail(400, 'Unknown operation');

$assessment = $service->getAssessmentById((int)($_POST['assessment_id'] ?? 0));
if (!$assessment || AssessmentPolicyPage::access($db, $assessment) === null) $fail(403, 'Access denied');
if (!AssessmentPolicyPage::question($db, (int)$assessment['template_id'])) $fail(400, 'This questionnaire takes no attached pages');
if ($assessment['status'] === 'completed') $fail(400, t('vendor-assessment-view.source_completed'));
if (count(AssessmentPolicyPage::files($db, (int)$assessment['id'])) >= AssessmentPolicyPage::MAX_FILES) {
    $fail(400, t('vendor-assessment-view.source_limit', AssessmentPolicyPage::MAX_FILES));
}

$upload = new FileUploadService();
$checked = $upload->validate('file', true);
if ($checked['error']) $fail(400, $checked['error']);
$file = $checked['file'];
if (!in_array($file['detected_mime'], ['text/html', 'application/pdf', 'text/csv'], true)) $fail(400, t('vendor-assessment-view.source_type'));
$file['name'] = mb_substr(trim((string)preg_replace('/[\x00-\x1f\x7f]+/', '', mb_scrub(basename((string)$file['name']), 'UTF-8'))), -200);

try {
    $uuid = substr($upload->encryptAndStore($file, (int)$assessment['id'], AssessmentPolicyPage::FILE_TYPE), 3);
} catch (Exception $e) {
    error_log('Assessment source file: ' . $e->getMessage());
    $fail(500, t('vendor-assessment-view.source_failed'));
}
Auth::recordEvent($userId, 'assessment_source_upload', 'vendor_assessments', (int)$assessment['id'],
    ['filename' => $file['name'], 'type' => $file['detected_mime'], 'size' => (int)$file['size']]);
echo json_encode(['success' => true, 'file' => $uuid, 'name' => $file['name'], 'csrf_token' => $security->getCSRFToken()]);
