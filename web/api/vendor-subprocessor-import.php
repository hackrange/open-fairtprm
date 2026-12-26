<?php
/**
 * Vendor subprocessors from a CSV file (SubprocessorImport). GET: the template to download. POST: vendor_onboarding_id
 * and csv_file; answers JSON with one line for each row. The same roles as adding one by hand.
 */
require_once '../includes/init.php';

requireAuth();
$security = Security::getInstance();
$auth = Auth::getInstance();
$may = Session::getInstance()->get('is_super_admin') || $auth->isAdmin() || hasGroup(['administrator', 'cyber_tprm', 'procurement', 'legal']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$answer = function (int $status, array $body) use ($security) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body + ['csrf_token' => $security->getCSRFToken()], JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if (!$may) $answer(403, ['success' => false, 'message' => 'Access denied.']);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subprocessors-template.csv"');
    echo SubprocessorImport::template();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $answer(405, ['success' => false, 'message' => 'Method not allowed']);
if (!$security->validateCSRFToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '')) $answer(403, ['success' => false, 'message' => 'Invalid request']);

try {
    $up = $_FILES['csv_file'] ?? null;
    if (!$up || is_array($up['error']) || $up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) throw new InvalidArgumentException('vendor-onboarding.spi_err_file');
    if ($up['size'] > SubprocessorImport::MAX_BYTES) throw new InvalidArgumentException('vendor-onboarding.spi_err_size');
    $rows = SubprocessorImport::parse((string)file_get_contents($up['tmp_name']));
    $lines = (new SubprocessorImport())->run((int)($_POST['vendor_onboarding_id'] ?? 0), $rows, (int)$auth->getUser()['id']);
} catch (InvalidArgumentException $e) {
    $m = $e->getMessage();
    $answer(200, ['success' => false, 'message' => t(str_starts_with($m, 'vendor-onboarding.') ? $m : 'vendor-onboarding.spi_err_failed', SubprocessorImport::MAX_ROWS)]);
} catch (Throwable $e) {
    error_log('Subprocessor import: ' . $e->getMessage());
    $answer(200, ['success' => false, 'message' => t('vendor-onboarding.spi_err_failed')]);
}
$n = array_count_values(array_column($lines, 'result')) + ['added' => 0, 'linked' => 0, 'already' => 0, 'error' => 0];
$answer(200, ['success' => true, 'changed' => $n['added'] + $n['linked'] > 0,
    'summary' => t('vendor-onboarding.spi_summary', $n['added'], $n['linked'], $n['already'], $n['error']),
    'lines' => array_map(fn($l) => ['ok' => $l['result'] !== 'error', 'result' => $l['result'],
        'text' => t('vendor-onboarding.spi_line', $l['row'], $l['name'], t('vendor-onboarding.' . ($l['why'] ?: 'spi_res_' . $l['result'])))], $lines)]);
