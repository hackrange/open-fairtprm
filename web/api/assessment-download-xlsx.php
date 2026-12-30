<?php
/**
 * Assessment Fillable Excel (.xlsx) Generator
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Produces a human-friendly Excel workbook of a vendor assessment so recipients
 * can complete it in Excel, Google Sheets, or LibreOffice and return it. It is a
 * companion to the fillable PDF (assessment-download-pdf.php) and round-trips
 * through the same importer (assessment-import.php).
 *
 * Two sheets:
 *   "Assessment"   -- visible, UNPROTECTED, the form the recipient fills in.
 *                     Column A = question text (+ colored section header bars,
 *                     merged A:B). Column B = the answer (single-choice questions
 *                     get a dropdown). Column C = question_id, hidden. There is a
 *                     hidden machine-header row so the importer can locate the
 *                     Answer + question_id columns.
 *   "Internal Use" -- hidden. Holds the Reference (assessment UUID), Vendor, and
 *                     Template. Kept off the form so the recipient works in a
 *                     clean, fully editable sheet; the importer reads the
 *                     Reference from here to match the file back to the
 *                     assessment.
 *
 * Nothing is sheet-protected: real Excel would not reliably honor per-cell
 * unlock exceptions, which blocked recipients from typing answers and hid the
 * dropdowns. Keeping the identity fields on a separate hidden sheet gives the
 * same "don't fat-finger the reference" safety without protecting the form.
 *
 * No external spreadsheet library is used -- the workbook is assembled from
 * hand-written OOXML parts zipped with ZipArchive.
 *
 * GET parameters:
 *   template_id     required when assessment_id is absent (blank form)
 *   assessment_id   load an existing assessment (prefills + stamps Reference)
 *   vendor_name     optional prefill
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();
// The workbook writer class
require_once __DIR__ . '/../includes/classes/AssessmentXlsxWriter.php';

$auth = Auth::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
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
    // they are linked to (mirrors assessment-download-pdf.php).
    if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor) {
        $vrid = (int)($assessment['vendor_request_id'] ?? 0);
        $link = $vrid ? $db->fetchOne(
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
// The reference is the assessment's link. A copy for someone who may not send the assessment carries none: it
// can be read, and it cannot be imported or used to open the vendor form.
$assessmentRef = ($assessment && VendorAssessmentService::mayHoldLink(Database::getInstance(), $assessment)) ? (string)$assessment['uuid'] : '';

$existingResponses = [];
if (!empty($assessment['id'])) {
    $existingResponses = $service->getResponses((int)$assessment['id']);
}

/**
 * Prefill value for a question: multi-select responses (stored as a JSON array)
 * are joined with ", "; everything else is a plain string.
 */
$prefillFor = function ($qid) use ($existingResponses) {
    $r = $existingResponses[$qid] ?? null;
    if (!$r) return '';
    $raw = $r['response_value'] ?? '';
    if ($raw === '' || $raw === null) return '';
    if (is_string($raw) && strlen($raw) > 0 && ($raw[0] === '[' || $raw[0] === '{')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return implode(', ', array_map('strval', $decoded));
    }
    return (string)$raw;
};

// ---------------------------------------------------------------------------
// Assemble the workbook.
// ---------------------------------------------------------------------------
// Match the section-header bars to the admin "Header Color" setting. That value
// is the application-wide app_config key (what admin.php saves and the app UI
// reads); read it straight from the DB -- init.php does not populate a $theme
// global in this endpoint context. Convert #RRGGBB -> FFRRGGBB (8-hex ARGB).
$headerColorRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'header_color'");
$headerHex = ltrim((string)($headerColorRow['config_value'] ?? '#35a0a3'), '#');
$headerArgb = preg_match('/^[0-9A-Fa-f]{6}$/', $headerHex) ? 'FF' . strtoupper($headerHex) : 'FF35A0A3';
$xlsx = new AssessmentXlsxWriter($headerArgb);

// Sheet 1: the fillable form (visible, unprotected).
$xlsx->addSheet('Assessment');
$titleRow = $xlsx->addRow([['OpenTPRM Vendor Security Assessment', 'title'], ['', 'title']]);
$xlsx->addMerge('A' . $titleRow . ':B' . $titleRow);
$xlsx->addRow([['Complete the Answer column (B). Single-choice questions have a dropdown.', 'sectiondesc'], ['', 'sectiondesc']]);
$xlsx->addMerge('A2:B2');
$xlsx->addRow([]); // spacer

// Hidden machine-header row: lets the importer find the Answer (B) and
// question_id (C) columns generically, without the user ever seeing it.
$xlsx->addRow([
    ['Question', 'marker'], ['Answer', 'marker'], ['question_id', 'marker'],
], ['hidden' => true]);

$multiTypes  = ['checkbox', 'button_group_multi'];
$singleTypes = ['select', 'radio', 'button_group'];

$qidRow = [];    // question id => its answer row on the Assessment sheet
$condMeta = [];  // conditional questions, resolved after all rows are placed

foreach ($sections as $section) {
    $hr = $xlsx->addRow([[strtoupper($section['name'] ?? ''), 'section'], ['', 'section']]);
    $xlsx->addMerge('A' . $hr . ':B' . $hr);

    $desc = trim(preg_replace('/\s+/', ' ', strip_tags($section['description'] ?? '')));
    if ($desc !== '') {
        $dr = $xlsx->addRow([[$desc, 'sectiondesc'], ['', 'sectiondesc']]);
        $xlsx->addMerge('A' . $dr . ':B' . $dr);
    }

    foreach (($section['questions'] ?? []) as $q) {
        $qid   = (int)$q['id'];
        $type  = $q['question_type'] ?? 'text';
        $req   = !empty($q['is_required']);
        $qtext = trim(preg_replace('/\s+/', ' ', strip_tags($q['question_text'] ?? '')));
        if ($req) $qtext .= ' *';
        $help  = trim(preg_replace('/\s+/', ' ', strip_tags($q['help_text'] ?? '')));
        if ($help !== '') $qtext .= "\n" . $help;
        $opts  = is_array($q['options'] ?? null) ? array_values(array_map('strval', $q['options'])) : [];

        if (in_array($type, $multiTypes, true) && !empty($opts)) {
            $qtext .= "\n(Select all that apply, comma-separated: " . implode(', ', $opts) . ")";
        }

        $row = $xlsx->addRow([
            [$qtext, 'question'],
            [$prefillFor($qid), 'answer'],
            [$qid, 'number'],
        ]);
        $qidRow[$qid] = $row;

        if (in_array($type, $singleTypes, true) && !empty($opts)) {
            $xlsx->addDropdown('B' . $row, $opts);
        }

        if (!empty($q['depends_on_question_id'])) {
            $condMeta[] = [
                'qid'    => $qid,
                'row'    => $row,
                'parent' => (int)$q['depends_on_question_id'],
                'values' => VendorAssessmentService::dependsValues($q['depends_on_value'] ?? ''),
            ];
        }
    }
}

// Conditional questions: gray the whole row (A:B) when the controlling answer
// does not match, so it visibly reads as "not applicable" without hiding it.
// A macro-free, cross-platform stand-in for the PDF's true show/hide -- it
// reacts live as the parent answer changes.
foreach ($condMeta as $cm) {
    $parentRow = $qidRow[$cm['parent']] ?? null;
    if ($parentRow === null) continue; // parent not on the sheet -- leave normal
    $childRow = $cm['row'];
    // SEARCH is a case-insensitive substring test, so it also works against a
    // multi-select parent's comma-separated answer (e.g. "OpenAI, Others").
    // Several wanted values mean "any of": the row is active if any matches.
    $pcell = '$B$' . $parentRow;
    if (!$cm['values']) {
        $formula = 'LEN(' . $pcell . ')=0';
    } else {
        $terms = array_map(function ($v) use ($pcell) {
            return 'ISNUMBER(SEARCH("' . str_replace('"', '""', $v) . '",' . $pcell . '))';
        }, $cm['values']);
        $formula = 'NOT(OR(' . implode(',', $terms) . '))';
    }
    $xlsx->addConditionalFormat('A' . $childRow . ':B' . $childRow, $formula);
}

$xlsx->setColumnWidths([64.0, 40.0, 10.0]); // A question, B answer, C question_id
$xlsx->hideColumn(3);                        // question_id

// Sheet 2: identity fields, hidden. The importer reads Reference from here.
$xlsx->addSheet('Internal Use', true);
$xlsx->addRow([['Do not edit -- used to match this file back to the assessment on import.', 'sectiondesc'], ['', 'sectiondesc']]);
$xlsx->addMerge('A1:B1');
$xlsx->addRow([['Reference', 'label'], [$assessmentRef, 'value']]);
$xlsx->addRow([['Vendor', 'label'], [$vendorName, 'value']]);
$xlsx->addRow([['Template', 'label'], [$template['name'] ?? '', 'value']]);
$xlsx->setColumnWidths([16.0, 44.0]);

$bytes = $xlsx->build();

$filename = xlsxSanitizeFilename($template['name']) . '-Assessment.xlsx';
if ($vendorName) {
    $filename = xlsxSanitizeFilename($vendorName) . '-' . $filename;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($bytes));
header('Cache-Control: private, no-cache, must-revalidate');
header('Pragma: public');
echo $bytes;
exit;

// ===========================================================================
// Helpers
// ===========================================================================

function xlsxSanitizeFilename($name) {
    $name = preg_replace('/[^A-Za-z0-9 _.-]/', '', (string)$name);
    $name = preg_replace('/\s+/', '_', trim($name));
    if ($name === '') $name = 'Vendor';
    return substr($name, 0, 80);
}
