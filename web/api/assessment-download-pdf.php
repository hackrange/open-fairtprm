<?php
/**
 * Assessment Fillable PDF Generator
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Produces a professional, IRS-W-9-style fillable PDF of a vendor assessment
 * template. Every input is a real AcroForm field so recipients can complete,
 * save, and return the document from any PDF reader -- no web portal required.
 *
 * Interactive behavior:
 *   - Text / textarea / email / number / date fields are real AcroForm text fields.
 *   - Single-choice questions render as clickable combo-box dropdowns.
 *   - Multi-choice questions render as real clickable Btn checkboxes.
 *   - Conditional questions (depends_on_question_id) hide their widgets until
 *     the controlling question has the expected value -- mirrors the web form
 *     behavior via document-level PDF JavaScript.
 *
 * The AcroForm dictionary sets NeedAppearances=true so modern readers (Adobe
 * Reader, Acrobat, Foxit, and macOS Preview) paint field visuals on open and
 * let the user save a completed copy.
 *
 * GET parameters:
 *   template_id         required when assessment_id is absent
 *   assessment_id       load an existing assessment (prefills vendor data)
 *   vendor_name         override vendor name prefill
 *   vendor_contact      override contact name prefill
 *   vendor_contact_email override contact email prefill
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();
// The PDF layout engine and its helpers (declared before first use).
require_once __DIR__ . '/../includes/partials/assessment-pdf-helpers.php';
require_once __DIR__ . '/../includes/classes/AssessmentPdfBuilder.php';

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
$isStakeholder = hasGroup('stakeholder');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isStakeholder && !$isAuditor) {
    http_response_code(403);
    die('Access denied.');
}

require_once __DIR__ . '/../includes/classes/VendorAssessmentService.php';
$service = new VendorAssessmentService();

$templateId = isset($_GET['template_id']) ? intval($_GET['template_id']) : 0;
$assessmentId = isset($_GET['assessment_id']) ? intval($_GET['assessment_id']) : 0;

$assessment = null;
if ($assessmentId) {
    $assessment = $service->getAssessmentById($assessmentId);
    if (!$assessment) {
        http_response_code(404);
        die('Assessment not found.');
    }
    // BOLA/IDOR fix: a scoped stakeholder may only export assessments for vendors
    // they are linked to (matches vendor-assessment-view.php / the list scoping).
    if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor) {
        $vrid = (int)($assessment['vendor_request_id'] ?? 0);
        $link = $vrid ? Database::getInstance()->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
            [':rid' => $vrid, ':uid' => (int)$user['id']]) : null;
        if (empty($link)) {
            http_response_code(403);
            die('Access denied.');
        }
    }
    // A user request form holds an employee's answers: read by administrators, Cyber TPRM and auditors only.
    if (($assessment['template_category'] ?? '') === 'user_request' && !$isAdmin && !$isCyberTPRM && !$isAuditor) {
        http_response_code(403);
        die('Access denied.');
    }
    $templateId = (int)$assessment['template_id'];
}

if (!$templateId) {
    http_response_code(400);
    die('Missing template_id or assessment_id.');
}

$template = $service->getTemplate($templateId);
if (!$template) {
    http_response_code(404);
    die('Template not found.');
}

// Sections and questions as this viewer's roles may see them: the rule of the form page and of the report.
$sections = $service->sectionsForViewer($templateId, $assessment ? (int)$assessment['id'] : null);

$vendorName = $assessment['vendor_name'] ?? ($_GET['vendor_name'] ?? '');
$vendorContact = $assessment['vendor_contact_name'] ?? ($_GET['vendor_contact'] ?? '');
$vendorContactEmail = $assessment['vendor_contact_email'] ?? ($_GET['vendor_contact_email'] ?? '');
// The reference is the assessment's link. A copy for someone who may not send the assessment carries none: it
// can be read, and it cannot be imported or used to open the vendor form.
$assessmentRef = ($assessment && VendorAssessmentService::mayHoldLink(Database::getInstance(), $assessment)) ? (string)$assessment['uuid'] : '';

// Pull any in-progress responses so the PDF reflects whatever the vendor has
// already filled in via the web form. Keyed by question_id.
$existingResponses = [];
if (!empty($assessment['id'])) {
    $existingResponses = $service->getResponses((int)$assessment['id']);
}

$companyName = getAppConfig('company_name', '') ?: '';
$theme = getUserTheme();

$logoPath = null;
$logoCandidate = $theme['logo_url'] ?? '';
if ($logoCandidate && !preg_match('#^https?://#i', $logoCandidate)) {
    $docRoot = realpath(dirname(__DIR__));
    $candidate = $docRoot . DIRECTORY_SEPARATOR . ltrim($logoCandidate, '/');
    if (is_file($candidate)) {
        $logoPath = $candidate;
    }
}

$hexColor = $theme['header_color'] ?? '#35a0a3';
$primaryColor = hexToRgb($hexColor);

require_once __DIR__ . '/../vendor/autoload.php';

$options = new \Dompdf\Options();
$options->set('isFontSubsettingEnabled', false);
$options->set('defaultFont', 'helvetica');
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->setPaper('letter', 'portrait');
$dompdf->loadHtml('<!DOCTYPE html><html><head></head><body></body></html>');
$dompdf->render();

$canvas = $dompdf->getCanvas();
$cpdf = $canvas->get_cpdf();

$pdfBuilder = new AssessmentPdfBuilder($canvas, $cpdf, $primaryColor, $logoPath, $companyName, $template['name']);
$pdfBuilder->setExistingResponses($existingResponses);

// Collect dependency info across all questions so conditional show/hide works
// in the generated PDF's JavaScript.
$pdfBuilder->registerDependencies($sections);

$pdfBuilder->startDocument();
$pdfBuilder->drawVendorInfoBlock([
    'Vendor Name'           => $vendorName,
    'Vendor Contact Name'   => $vendorContact,
    'Vendor Contact Email'  => $vendorContactEmail,
    'Reference'             => $assessmentRef,
]);

if (!empty($template['description'])) {
    $pdfBuilder->drawIntroBlock($template['description']);
}

foreach ($sections as $index => $section) {
    $pdfBuilder->drawSectionHeader($index + 1, $section['name'], $section['description'] ?? '');
    foreach ($section['questions'] as $q) {
        $pdfBuilder->drawQuestion($q);
    }
}

$pdfBuilder->drawSignatureBlock();
$pdfBuilder->finalize();

$filename = sanitizeFilename($template['name']) . '-Assessment.pdf';
if ($vendorName) {
    $filename = sanitizeFilename($vendorName) . '-' . $filename;
}

$pdfContent = $dompdf->output();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, no-cache, must-revalidate');
header('Pragma: public');
echo $pdfContent;
exit;
