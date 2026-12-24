<?php
/**
 * API: Generate Detailed Summary AI Analysis via AI Platform
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Called via AJAX from vendor-detailed-summary.php. Collects ALL vendor data
 * from every source (UpGuard, Shodan, FAIR, technologies, assessments) plus
 * computed NIST CSF 2.0 scores and sends it to the AI Platform for narrative
 * analysis. Returns sanitized HTML with executive summary, gap analysis,
 * strengths, weaknesses, and recommendations — all mapped to NIST CSF.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/FairCalculator.php';
requireAuth();

header('Content-Type: application/json');

// Global error handler — convert real errors to exceptions (skip deprecations/notices)
set_error_handler(function($severity, $message, $file, $line) {
    if ($severity & (E_DEPRECATED | E_USER_DEPRECATED | E_NOTICE | E_USER_NOTICE)) {
        return false; // let PHP handle these normally
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try { // wrap entire endpoint

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();

// ACL check
$acl = ACL::getInstance();
$canView = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm') || $session->get('is_super_admin');
if (!$canView) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// CSRF validation
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !$security->validateCSRFToken($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$newCsrfToken = $security->getCSRFToken();

$vendorId = intval($input['vendor_id'] ?? 0);
if (!$vendorId) {
    echo json_encode(['error' => 'Missing vendor ID', 'csrf_token' => $newCsrfToken]);
    exit;
}

// ============================================================================
// Load AI Config
// ============================================================================
require_once __DIR__ . '/../includes/classes/AIPlatformService.php';
$ai = AIPlatformService::getInstance();

if (!$ai->isEnabled()) {
    echo json_encode(['error' => 'Service is not configured', 'csrf_token' => $newCsrfToken]);
    exit;
}

// Encryption instance needed for decrypting FAIR data and vendor documents
$encryption = new Encryption();

// ============================================================================
// Collect ALL Vendor Data
// ============================================================================
$vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
if (!$vendor) {
    echo json_encode(['error' => 'Vendor not found', 'csrf_token' => $newCsrfToken]);
    exit;
}

require_once __DIR__ . '/../includes/classes/SRSService.php';
require_once __DIR__ . '/../includes/classes/ShodanService.php';

$srsService = new SRSService();
$shodanService = new ShodanService();

$ugConfig = $srsService->getScoringConfig();
$shConfig = $shodanService->getScoringConfig();
$upguardName = $ugConfig['display_name'] ?? t('common.outside_rating');
$shodanName = $shConfig['display_name'] ?? 'Shodan';
$upguardMaxScore = (int)($ugConfig['max_score'] ?? 950);

// UpGuard
$latestScore = $srsService->getLatestScore($vendorId);
$risks = $latestScore ? $srsService->getRisksForScore($latestScore['id']) : [];
$ugCategoryScores = [];
if ($latestScore && !empty($latestScore['category_scores'])) {
    $ugCategoryScores = is_string($latestScore['category_scores'])
        ? json_decode($latestScore['category_scores'], true) : $latestScore['category_scores'];
    if (!is_array($ugCategoryScores)) $ugCategoryScores = [];
}

// Shodan
$shodanLatestScore = null;
$shodanFindings = [];
try {
    $shodanLatestScore = $shodanService->getLatestScore($vendorId);
    if ($shodanLatestScore) {
        $shodanFindings = $shodanService->getFindingsForScore($shodanLatestScore['id']);
    }
} catch (Exception $e) {}

$shCategoryScores = [];
if ($shodanLatestScore && !empty($shodanLatestScore['category_scores'])) {
    $shCategoryScores = is_string($shodanLatestScore['category_scores'])
        ? json_decode($shodanLatestScore['category_scores'], true) : $shodanLatestScore['category_scores'];
    if (!is_array($shCategoryScores)) $shCategoryScores = [];
}

// Combined
$combinedScore = $srsService->getCombinedScore($vendor);

// FAIR
$fairAnalysis = null;
if (!empty($vendor['vendor_name'])) {
    $fairRow = $db->fetchOne(
        "SELECT status, risk_output, loss_event_frequency, ale,
                primary_loss_magnitude, secondary_loss_magnitude, loss_magnitude, recommended_liability,
                vendor_cyber_insurance_coverage, scope_of_work
         FROM tprm_results
         WHERE vendor_name = :vendor_name
         ORDER BY created_at DESC LIMIT 1",
        [':vendor_name' => $vendor['vendor_name']]
    );
    if ($fairRow) {
        $fairEncFields = ['loss_event_frequency', 'ale', 'primary_loss_magnitude',
            'secondary_loss_magnitude', 'loss_magnitude', 'recommended_liability', 'vendor_cyber_insurance_coverage', 'scope_of_work'];
        foreach ($fairEncFields as $field) {
            if (!empty($fairRow[$field])) {
                $fairRow[$field] = $encryption->decrypt($fairRow[$field]);
            }
        }
        $fairAnalysis = FairCalculator::withInsurance($fairRow);
    }
}

// Technologies (deduplicated, filter version-only names, normalize aliases)
$rawTechs = $db->fetchAll(
    'SELECT DISTINCT technology_name, technology_category
     FROM vendor_technologies
     WHERE vendor_onboarding_id = :id AND is_current = 1
     ORDER BY technology_category, technology_name',
    [':id' => $vendorId]
);
$techAliases = [
    'gcp' => 'Google Cloud', 'google cloud platform' => 'Google Cloud',
    'aws' => 'Amazon Web Services', 'ms azure' => 'Microsoft Azure', 'azure' => 'Microsoft Azure',
    'letsencrypt' => "Let's Encrypt", "let's encrypt" => "Let's Encrypt",
    'cloudflare cdn' => 'Cloudflare', 'cloudflare dns' => 'Cloudflare',
];
$technologies = [];
$seenTechNames = [];
foreach ($rawTechs as $t) {
    $name = trim($t['technology_name'] ?? '');
    if ($name === '' || preg_match('/^\d[\d.]*$/', $name)) continue;
    $key = strtolower($name);
    if (isset($techAliases[$key])) {
        $name = $techAliases[$key];
        $t['technology_name'] = $name;
        $key = strtolower($name);
    }
    if (isset($seenTechNames[$key])) continue;
    $seenTechNames[$key] = true;
    $technologies[] = $t;
}

// Assessments
$assessmentCount = 0;
try {
    $aRow = $db->fetchOne(
        "SELECT COUNT(*) as cnt FROM vendor_assessments WHERE vendor_request_id = :id AND status = 'completed'",
        [':id' => $vendorId]
    );
    $assessmentCount = (int)($aRow['cnt'] ?? 0);
} catch (Exception $e) {}

// ============================================================================
// Compute NIST CSF Scores (same logic as vendor-detailed-summary.php)
// ============================================================================
$nistIdentify = 0;
if (count($technologies) > 0) $nistIdentify += 40;
if ($fairAnalysis) $nistIdentify += 30;
if (!empty($vendor['vendor_tier'])) $nistIdentify += 30;

$nistProtect = 0;
if (!empty($shCategoryScores)) {
    $protectCats = ['tls_crypto', 'app_hardening', 'email_security', 'network_security'];
    $protectSum = 0;
    $protectCount = 0;
    foreach ($protectCats as $cat) {
        if (isset($shCategoryScores[$cat])) {
            $protectSum += (int)$shCategoryScores[$cat];
            $protectCount++;
        }
    }
    $nistProtect = $protectCount > 0 ? round($protectSum / $protectCount) : 0;
}

$detectVuln = isset($shCategoryScores['vuln_exposure']) ? (int)$shCategoryScores['vuln_exposure'] : 0;
$detectMonitor = $latestScore ? 100 : 0;
$nistDetect = round($detectVuln * 0.6 + $detectMonitor * 0.4);

$nistRespond = 0;
if ($assessmentCount > 0) $nistRespond += 50;
$govAnswered = 0;
try {
    $govRow = $db->fetchOne(
        "SELECT COUNT(DISTINCT ar.question_id) as cnt
         FROM vendor_assessment_responses ar
         JOIN vendor_assessments a ON ar.assessment_id = a.id
         JOIN assessment_questions q ON ar.question_id = q.id
         WHERE a.vendor_request_id = :id AND a.status = 'completed'
           AND ar.response_value IS NOT NULL AND ar.response_value != ''",
        [':id' => $vendorId]
    );
    $govAnswered = (int)($govRow['cnt'] ?? 0);
} catch (Exception $e) {}
if ($govAnswered > 0) $nistRespond += 50;

$nistRecover = 0;
if ($fairAnalysis) {
    $recommended = (float)($fairAnalysis['recommended_liability'] ?? 0);
    $actual = (float)($fairAnalysis['vendor_cyber_insurance_coverage'] ?? 0);
    if ($recommended > 0 && $actual > 0) {
        $coverageRatio = min(1.0, $actual / $recommended);
        $nistRecover += round($coverageRatio * 50);
    }
    $nistRecover += 50;
} elseif ($assessmentCount > 0) {
    $nistRecover += 25;
}

require __DIR__ . '/../includes/partials/generate-detailed-summary-prompt.php';

// ============================================================================
// AI Prompt — NIST-focused detailed analysis
// ============================================================================
$prompt = "You are a cybersecurity analyst. Write a concise NIST CSF 2.0 gap analysis for a TPRM vendor assessment.

RULES: Use EXACT data values. Output clean HTML only (<h4>, <p>, <ul>/<li>, <strong>, <table>/<tr>/<th>/<td>). No markdown fences. No meta-commentary. Keep under 3000 characters total. Be concise.

Generate these sections:

1. <h4>Executive Summary</h4> — 3-4 sentences summarizing what the vendor does (from the Product/Service Description), their overall security posture, scores, and risk level.

2. <h4>NIST CSF 2.0 Gap Analysis</h4> — Table with columns: Function | Score | Key Gaps | Priority (Critical/High/Medium/Low). One row per function (Identify, Protect, Detect, Respond, Recover).

3. <h4>Key Strengths</h4> — 3-4 bullet points.

4. <h4>Key Weaknesses</h4> — 3-4 bullet points, de-duplicated across sources.

5. <h4>Vendor Claims Reality Check</h4> — Cross-reference vendor assessment responses AND vendor-supplied material (VSM) document excerpts against external {$shodanName}/{$upguardName} scores. Identify discrepancies where vendor claims strong security but external evidence shows otherwise (e.g., vendor says TLS 1.2 but {$shodanName} shows TLS 1.1, or vendor claims weekly scanning but critical unpatched CVEs exist). Note any expired/missing certifications, incomplete assessments, or contradictions. When VSM documents are available, note whether document content supports or contradicts external findings. 2-4 sentences.

6. <h4>Recommendations</h4> — 4-6 items as: <strong>[NIST Function]:</strong> Action.

VENDOR DATA:
{$vendorData}

Output ONLY HTML.";

// ============================================================================
// Queue AI job for background processing
// ============================================================================
$messages = [
    ['role' => 'user', 'content' => $prompt]
];

$user = $auth->getUser();

$jobPayload = json_encode([
    'messages' => $messages,
    'ai_options' => [
        'purpose' => 'fair',
        'max_tokens' => max($ai->getMaxTokens(), 3000),
        'audit' => ['table' => 'vendor_onboarding_requests', 'record_id' => $vendorId, 'vendor_name' => $vendor['vendor_name'] ?? null, 'report' => 'Detailed vendor summary'],
    ],
    'context' => [],
]);

$jobId = $db->insert('ai_job_queue', [
    'job_type' => 'detailed_summary',
    'status' => 'pending',
    'user_id' => $user['id'],
    'request_payload' => $jobPayload,
]);

echo json_encode([
    'success' => true,
    'queued' => true,
    'job_id' => $jobId,
    'csrf_token' => $newCsrfToken,
]);

} catch (Throwable $e) {
    error_log("generate-detailed-summary error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    $token = '';
    try { $token = Security::getInstance()->generateCSRFToken(); } catch (Throwable $ignored) {}
    // The detail is in the server log (above): an error text can carry file paths or SQL.
    echo json_encode(['error' => 'Server error. The details are in the server log.', 'csrf_token' => $token]);
}
