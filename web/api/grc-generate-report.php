<?php
/**
 * API: Generate a professional audit report (SOC 2 Type II, etc.)
 *
 * Generates report sections based on audit data, framework requirements,
 * controls, and assessment results. Uses AI when available, with non-AI
 * fallback templates.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once __DIR__ . '/../includes/init.php';
requireAuth();
// Report builders (SOC 2 with AI or template sections, generic report), declared before first use
require_once __DIR__ . '/../includes/partials/grc-generate-report-helpers.php';

header('Content-Type: application/json; charset=utf-8');

$auth = Auth::getInstance();
$user = $auth->getUser();
$security = Security::getInstance();
$db = Database::getInstance();
$session = Session::getInstance();
$grc = GRCService::getInstance();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !$security->validateCSRFToken($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$newCsrfToken = $security->getCSRFToken();
$auditId = (int)($input['audit_id'] ?? 0);

if ($auditId <= 0) {
    echo json_encode(['error' => 'Audit ID is required.', 'csrf_token' => $newCsrfToken]);
    exit;
}

// Load full audit data
$audit = $db->fetchOne(
    'SELECT a.*, f.code as framework_code, f.name as framework_name, f.version as framework_version,
            f.description as framework_description, u.full_name as lead_auditor_name,
            gs.name as scope_name
     FROM grc_audits a
     LEFT JOIN grc_frameworks f ON f.id = a.framework_id
     LEFT JOIN users u ON u.id = a.lead_auditor_user_id
     LEFT JOIN grc_scopes gs ON gs.id = a.scope_id
     WHERE a.id = :id',
    [':id' => $auditId]
);

if (!$audit) {
    echo json_encode(['error' => 'Audit not found.', 'csrf_token' => $newCsrfToken]);
    exit;
}

// Load requirements with assessments
$requirements = $db->fetchAll(
    'SELECT fr.requirement_ref, fr.title, fr.description,
            ara.assessment_status, ara.notes as auditor_notes
     FROM grc_framework_requirements fr
     LEFT JOIN grc_audit_requirement_assessments ara ON ara.requirement_id = fr.id AND ara.audit_id = :aid
     WHERE fr.framework_id = :fid
     ORDER BY fr.sort_order, fr.requirement_ref',
    [':aid' => $auditId, ':fid' => $audit['framework_id']]
);

// Derive category from requirement_ref prefix (e.g., CC1.1 → Security, A1.1 → Availability)
$refCategoryMap = [
    'CC' => 'Security (Common Criteria)',
    'A'  => 'Availability',
    'C'  => 'Confidentiality',
    'PI' => 'Processing Integrity',
    'P'  => 'Privacy',
];
foreach ($requirements as &$r) {
    $prefix = preg_replace('/[^A-Za-z]/', '', $r['requirement_ref']);
    $prefix = strtoupper($prefix);
    $r['category'] = 'General';
    // Match longest prefix first
    foreach (['CC', 'PI', 'A', 'C', 'P'] as $p) {
        if (strpos($prefix, $p) === 0) {
            $r['category'] = $refCategoryMap[$p];
            break;
        }
    }
}
unset($r);

// Load controls linked to this audit's framework requirements
$controls = $db->fetchAll(
    'SELECT DISTINCT ic.control_ref, ic.title, ic.description, ic.control_type,
            ic.control_category, ic.implementation_status, ic.frequency
     FROM grc_internal_controls ic
     JOIN grc_control_requirement_map crm ON crm.control_id = ic.id
     JOIN grc_framework_requirements fr ON fr.id = crm.requirement_id
     WHERE fr.framework_id = :fid AND ic.is_active = 1
     ORDER BY ic.control_ref',
    [':fid' => $audit['framework_id']]
);

// Load findings
$findings = $db->fetchAll(
    'SELECT f.finding_ref, f.title, f.description, f.severity, f.finding_type,
            f.status, f.remediation_plan
     FROM grc_audit_findings f
     WHERE f.audit_id = :aid
     ORDER BY f.finding_ref',
    [':aid' => $auditId]
);

// Build report context
$orgRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'company_name'");
$orgName = ($orgRow && !empty($orgRow['config_value'])) ? $orgRow['config_value'] : '[Organization Name]';
$auditPeriod = '';
if ($audit['planned_start'] && $audit['planned_end']) {
    $auditPeriod = date('F j, Y', strtotime($audit['planned_start'])) . ' to ' . date('F j, Y', strtotime($audit['planned_end']));
} else {
    $auditPeriod = '[Audit Period]';
}

$frameworkName = $audit['framework_name'] ?? $audit['framework_code'];
$isSOC2 = stripos($audit['framework_code'], 'SOC2') !== false || stripos($audit['framework_name'] ?? '', 'SOC 2') !== false;

// Summarize assessment stats
$totalReqs = count($requirements);
$assessedReqs = 0;
$compliantReqs = 0;
$nonCompliantReqs = 0;
$categorySummary = [];
foreach ($requirements as $r) {
    $cat = $r['category'] ?? 'General';
    if (!isset($categorySummary[$cat])) $categorySummary[$cat] = ['total' => 0, 'compliant' => 0, 'assessed' => 0];
    $categorySummary[$cat]['total']++;
    if (!empty($r['assessment_status']) && $r['assessment_status'] !== 'not_assessed') {
        $assessedReqs++;
        $categorySummary[$cat]['assessed']++;
        if (in_array($r['assessment_status'], ['conforming'])) {
            $compliantReqs++;
            $categorySummary[$cat]['compliant']++;
        }
        if (in_array($r['assessment_status'], ['non_conforming'])) {
            $nonCompliantReqs++;
        }
    }
}

$complianceRate = $assessedReqs > 0 ? round(($compliantReqs / $assessedReqs) * 100, 1) : 0;

// Try AI-enhanced report
require_once __DIR__ . '/../includes/classes/AIPlatformService.php';
$ai = AIPlatformService::getInstance();
// Only when asked: the editor loads this on every page view, and each AI draft costs money.
// A read-only auditor gets the template text.
$useAI = ($isAdmin || $isCyberGRC) && $ai->isEnabled() && ($input['use_ai'] ?? false) === true;

if ($isSOC2) {
    $report = generateSOC2Report($audit, $requirements, $controls, $findings, $categorySummary, $orgName, $auditPeriod, $frameworkName, $complianceRate, $assessedReqs, $totalReqs, $compliantReqs, $nonCompliantReqs, $ai, $useAI);
} else {
    $report = generateGenericReport($audit, $requirements, $controls, $findings, $categorySummary, $orgName, $auditPeriod, $frameworkName, $complianceRate, $assessedReqs, $totalReqs, $compliantReqs, $nonCompliantReqs, $ai, $useAI);
}

$response = [
    'success' => true,
    'report' => $report,
    'framework_code' => $audit['framework_code'],
    'framework_name' => $frameworkName,
    'csrf_token' => $newCsrfToken,
];
if (!empty($GLOBALS['_ai_report_job_id'])) {
    $response['ai_job_id'] = $GLOBALS['_ai_report_job_id'];
}
echo json_encode($response);
