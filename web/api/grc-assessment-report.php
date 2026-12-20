<?php
/**
 * API: Generate Cybersecurity Program Overview PDF Report
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Generates a professional landscape PDF Cyber Report from a completed
 * CSF Maturity Assessment. Uses application branding colors from app_config.
 * The report title follows the pattern: "{CompanyName} Cyber Report"
 *
 * Actions:
 *   generate  - Creates the PDF, encrypts (AES-256-CBC), stores in grc_assessments
 *   download  - Streams the decrypted PDF for download
 *
 * Security:
 *   - CSRF validated on generate, session validated on download
 *   - ACL: administrator, cyber_grc, auditor, grc_contributors
 *   - PDF encrypted at rest in database LONGBLOB
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();
// Report helpers: brand colors and maturity score color and tier (declared before first use).
require_once __DIR__ . '/../includes/partials/grc-report-helpers.php';

$auth     = Auth::getInstance();
$user     = $auth->getUser();
$security = Security::getInstance();
$session  = Session::getInstance();
$db       = Database::getInstance();

// ACL
$isAdmin       = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC    = hasGroup('cyber_grc');
$isAuditor     = hasGroup('auditor');
$isContributor = hasGroup('grc_contributors');

if (!$isAdmin && !$isCyberGRC && !$isAuditor && !$isContributor) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

// ─── DOWNLOAD action (GET with ?action=download&id=N) ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'download') {
    $assessmentId = (int)($_GET['id'] ?? 0);
    if ($assessmentId <= 0) {
        http_response_code(400);
        echo 'Assessment ID required.';
        exit;
    }

    $row = $db->fetchOne(
        'SELECT report_encrypted_data, report_file_name, report_file_mime FROM grc_assessments WHERE id = :id',
        [':id' => $assessmentId]
    );

    if (!$row || empty($row['report_encrypted_data'])) {
        http_response_code(404);
        echo 'No report found. Generate the report first.';
        exit;
    }

    $encryption = new Encryption();
    $pdfData = $encryption->decryptRaw($row['report_encrypted_data']);
    if (empty($pdfData)) {
        http_response_code(500);
        echo 'Failed to decrypt report.';
        exit;
    }

    $fileName = $row['report_file_name'] ?: 'Cyber_Report.pdf';
    // Header-injection hygiene: strip CR/LF/quote/NUL and any path component.
    $fileName = str_replace(["\r", "\n", '"', "\0"], '', basename($fileName));
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . strlen($pdfData));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo $pdfData;
    exit;
}

// ─── GENERATE action (POST JSON) ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

// BOLA fix: the auditor role is read-only and must not author/overwrite report
// content (the report page renders these fields read-only for auditors). Download
// (GET, above) stays open to all reviewers; generation requires an editor role.
if ($isAuditor && !$isAdmin && !$isCyberGRC && !$isContributor) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Read-only access: report generation requires editor privileges.']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input.']);
    exit;
}

if (!$security->validateCSRFToken($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$newToken = $security->getCSRFToken();
$assessmentId = (int)($input['assessment_id'] ?? 0);

if ($assessmentId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Assessment ID required.', 'csrf_token' => $newToken]);
    exit;
}

require __DIR__ . '/../includes/reports/grc-cyber-report/data.php';

// ─── Build PDF HTML ─────────────────────────────────────────────────────────

$h = function($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); };



require __DIR__ . '/../includes/reports/grc-cyber-report/pages-intro.php';

require __DIR__ . '/../includes/reports/grc-cyber-report/chart.php';

require __DIR__ . '/../includes/reports/grc-cyber-report/pages-scores.php';

require __DIR__ . '/../includes/reports/grc-cyber-report/pages-findings.php';

require __DIR__ . '/../includes/reports/grc-cyber-report/scorecards.php';

// ─── HEADER/FOOTER SCRIPT ───────────────────────────────────────────────────

// SECURITY: $orgName comes from the user-supplied company_name. The header/footer
// runs inside a Dompdf <script type="text/php"> block with isPhpEnabled=true, where
// addslashes() is NOT sufficient — PHP evaluates ${...}/{$...} interpolation inside
// double-quoted strings, allowing arbitrary code execution (SQLi/SSRF/RCE). Encode
// user-controlled values as Base64 and decode them at render time so the bytes are
// passed to page_text() as inert data and never re-parsed as PHP. The Base64 alphabet
// ([A-Za-z0-9+/=]) contains none of " \ $ { }, so it cannot break out of the literal.
$orgNameHeaderB64  = base64_encode($orgName . " \xc2\xb7 Cyber Report");
$reportDateB64     = base64_encode($reportDate);

// Brand colors for the page script (RGB 0-1 floats)
$brandR = $brandRgb[0]; $brandG = $brandRgb[1]; $brandB = $brandRgb[2];
$brandDkR = $brandDarkRgb[0]; $brandDkG = $brandDarkRgb[1]; $brandDkB = $brandDarkRgb[2];

$pdfHtml .= '<script type="text/php">
if (isset($pdf)) {
    $fontNormal = $fontMetrics->getFont("Helvetica", "normal");
    $fontBold = $fontMetrics->getFont("Helvetica", "bold");
    $white = array(1, 1, 1);
    $grey = array(0.6, 0.65, 0.7);
    $lightGrey = array(0.9, 0.91, 0.92);
    $brand = array(' . $brandR . ', ' . $brandG . ', ' . $brandB . ');
    $brandDk = array(' . $brandDkR . ', ' . $brandDkG . ', ' . $brandDkB . ');

    if ($PAGE_NUM == 1) {
        // Cover decorations: left brand stripe + bottom brand bar
        $pdf->filled_rectangle(0, 0, 6, 612, $brandDk);
        $pdf->filled_rectangle(0, 572, 792, 40, $brandDk);
        $pdf->page_text(36, 582, "Prepared by FairTPRM Cyber Report Engine", $fontNormal, 7, $white);
        $confText = "Proprietary & Confidential";
        $confW = $fontMetrics->getTextWidth($confText, $fontNormal, 7);
        $pdf->page_text(756 - $confW, 582, $confText, $fontNormal, 7, $white);
    } else {
        // Header bar (brand color, 28pt tall, full width)
        $pdf->filled_rectangle(0, 0, 792, 28, $brand);
        $pdf->page_text(36, 9, base64_decode("' . $orgNameHeaderB64 . '"), $fontBold, 7, $white);
        $fairText = "FairTPRM";
        $fairW = $fontMetrics->getTextWidth($fairText, $fontBold, 8);
        $pdf->page_text(756 - $fairW, 8, $fairText, $fontBold, 8, $white);

        // Footer
        $pdf->line(36, 578, 756, 578, $lightGrey, 0.5);
        $pdf->page_text(36, 586, "Proprietary & Confidential", $fontNormal, 6.5, $grey);
        $pageText = "Page {PAGE_NUM} of {PAGE_COUNT}";
        $pdf->page_text(370, 586, $pageText, $fontNormal, 6.5, $grey);
        $genText = base64_decode("' . $reportDateB64 . '");
        $genW = $fontMetrics->getTextWidth($genText, $fontNormal, 6.5);
        $pdf->page_text(756 - $genW, 586, $genText, $fontNormal, 6.5, $grey);
    }
}
</script>';

$pdfHtml .= '</body></html>';

// ─── Generate PDF ───────────────────────────────────────────────────────────
try {
    require_once '/var/www/html/vendor/autoload.php';

    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', false);
    $options->set('isHtml5ParserEnabled', true);
    $options->set('defaultFont', 'Helvetica');
    $options->set('isPhpEnabled', true);
    $options->set('isJavascriptEnabled', false);
    $options->set('chroot', '/var/www/html');

    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($pdfHtml);
    $dompdf->setPaper('letter', 'landscape');
    $dompdf->render();

    $pdfData = $dompdf->output();

    if (empty($pdfData)) {
        echo json_encode(['success' => false, 'error' => 'PDF generation produced empty output.', 'csrf_token' => $newToken]);
        exit;
    }

    // Encrypt the PDF
    $encryption = new Encryption();
    $encryptedData = $encryption->encryptRaw($pdfData);

    if (empty($encryptedData)) {
        echo json_encode(['success' => false, 'error' => 'PDF encryption failed.', 'csrf_token' => $newToken]);
        exit;
    }

    // Store in grc_assessments — need columns for report storage
    // Check if columns exist, add them if not
    try {
        $db->query("ALTER TABLE grc_assessments ADD COLUMN report_encrypted_data LONGBLOB DEFAULT NULL");
    } catch (Exception $e) { /* column may already exist */ }
    try {
        $db->query("ALTER TABLE grc_assessments ADD COLUMN report_file_name VARCHAR(255) DEFAULT NULL");
    } catch (Exception $e) { /* column may already exist */ }
    try {
        $db->query("ALTER TABLE grc_assessments ADD COLUMN report_file_mime VARCHAR(100) DEFAULT NULL");
    } catch (Exception $e) { /* column may already exist */ }

    $db->query(
        'UPDATE grc_assessments SET report_encrypted_data = :data, report_file_name = :fname, report_file_mime = :mime WHERE id = :id',
        [':data' => $encryptedData, ':fname' => $fileName, ':mime' => 'application/pdf', ':id' => $assessmentId]
    );

    echo json_encode([
        'success'   => true,
        'message'   => 'Report generated: ' . $fileName,
        'file_name' => $fileName,
        'download_url' => 'api/grc-assessment-report.php?action=download&id=' . $assessmentId,
        'csrf_token' => $newToken,
    ]);

} catch (Exception $ex) {
    error_log('Assessment report PDF error: ' . $ex->getMessage());
    echo json_encode([
        'success' => false,
        'error'   => 'PDF generation failed. Please try again.',
        'csrf_token' => $newToken,
    ]);
}
