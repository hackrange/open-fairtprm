<?php
/**
 * Unified Assessment Import API (PDF or Excel)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Accepts a completed assessment that was previously generated for THIS
 * assessment and stores the answers. One upload control, three formats:
 *
 *   - Fillable PDF  (from assessment-download-pdf.php)   -> %PDF magic
 *   - Excel .xlsx   (from assessment-download-xlsx.php)  -> PK zip magic
 *   - CSV           (a saved-as-CSV copy of the .xlsx)   -> everything else
 *
 * Every format carries the assessment Reference (its UUID); we verify that
 * match before writing a single row, then map each value back to the correct
 * template question and persist via VendorAssessmentService::saveResponse().
 *
 * The PDF path reuses the exact pure-PHP AcroForm scanner from
 * assessment-import-pdf.php (which remains for backward compatibility). The
 * Excel/CSV paths key answers directly off the hidden question_id column the
 * exporter writes.
 *
 * POST multipart/form-data:
 *   csrf_token     required
 *   assessment_id  required -- target assessment
 *   file           uploaded PDF / XLSX / CSV  (also accepts legacy field "pdf")
 *
 * Response: JSON { success, imported, skipped, format, errors?, message }
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();
// Import helpers (ImportError, answer mapping, PDF/XLSX/CSV readers), declared before first use
require_once __DIR__ . '/../includes/partials/assessment-import-helpers.php';

header('Content-Type: application/json');

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');

// Auditors are read-only so they can't write responses.
if (!($isAdmin || $isCyberTPRM || $isProcurement) || $isAuditor) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
    exit;
}

$assessmentId = intval($_POST['assessment_id'] ?? 0);
if ($assessmentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing assessment_id.']);
    exit;
}

require_once __DIR__ . '/../includes/classes/VendorAssessmentService.php';
$service = new VendorAssessmentService();

$assessment = $service->getAssessmentById($assessmentId);
if (!$assessment) {
    echo json_encode(['success' => false, 'message' => 'Assessment not found.']);
    exit;
}
if ($assessment['status'] === 'completed') {
    echo json_encode(['success' => false, 'message' => 'This assessment is already completed -- import is disabled.']);
    exit;
}

// The exporter's BOLA rule: a scoped stakeholder path would not reach this
// endpoint (they lack write groups), so admin/cyber/procurement suffices here.

// Uploaded file -- accept the new "file" field or the legacy "pdf" field.
$upload = $_FILES['file'] ?? ($_FILES['pdf'] ?? null);
if (empty($upload) || $upload['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please attach a completed PDF or Excel file.']);
    exit;
}

$size = (int)$upload['size'];
if ($size <= 0 || $size > 25 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'File is empty or exceeds 25 MB.']);
    exit;
}

$bytes = @file_get_contents($upload['tmp_name']);
if ($bytes === false || $bytes === '') {
    echo json_encode(['success' => false, 'message' => 'Could not read the uploaded file.']);
    exit;
}

$expectedUuid = strtolower(trim((string)$assessment['uuid']));

// -------------------------------------------------------------------------
// Detect format by magic bytes and extract a normalized answer set.
// PDF  -> handled by the AcroForm walker (field-name keyed).
// XLSX -> ZIP (PK\x03\x04) parsed to a question_id => answer map.
// CSV  -> fallback, same question_id => answer map.
// -------------------------------------------------------------------------
$magic4 = substr($bytes, 0, 4);

try {
    if ($magic4 === '%PDF') {
        $result = importFromPdf($service, $assessment, $bytes, $expectedUuid);
    } elseif (substr($bytes, 0, 2) === 'PK') {
        $result = importFromSpreadsheet($service, $assessment, parseXlsx($bytes), $expectedUuid, 'xlsx');
    } else {
        $result = importFromSpreadsheet($service, $assessment, parseCsv($bytes), $expectedUuid, 'csv');
    }
} catch (ImportError $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
} catch (Throwable $e) {
    error_log('Assessment import error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not read answers from this file.']);
    exit;
}

// Bump status to in_progress if we imported something and it was still pending.
if ($result['imported'] > 0 && $assessment['status'] === 'pending') {
    try {
        $db->update('vendor_assessments', [
            'status' => 'in_progress',
            'started_at' => $assessment['started_at'] ?: date('Y-m-d H:i:s')
        ], 'id = :id', [':id' => $assessment['id']]);
    } catch (Throwable $e) {
        error_log('Import status bump failed: ' . $e->getMessage());
    }
}

$auth->audit($user['id'], 'assessment_import', 'vendor_assessments', $assessment['id'], [
    'format' => $result['format'],
    'imported' => $result['imported'],
    'skipped' => $result['skipped'],
    'error_count' => count($result['errors']),
]);

echo json_encode([
    'success'  => true,
    'format'   => $result['format'],
    'imported' => $result['imported'],
    'skipped'  => $result['skipped'],
    'errors'   => $result['errors'],
    'message'  => "Imported {$result['imported']} answer(s) from the {$result['format']} file. "
                . ($result['skipped'] ? "{$result['skipped']} question(s) had no value." : ''),
]);
exit;
