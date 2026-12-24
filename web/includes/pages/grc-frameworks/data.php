<?php
// grc-frameworks.php: Flash messages, frameworks, assessments, compliance data, the requirement tree and the risk
// heatmap. Included in place; runs in the page's scope.
// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// Pick up flash messages from PRG redirects
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Load data
$scopes = $grc->getScopes();
$frameworks = $grc->getFrameworks(false);
$frameworkStatus = [];
foreach ($frameworks as $fw) {
    $frameworkStatus[$fw['id']] = $grc->getFrameworkComplianceStatus((int)$fw['id']);
}

// Load all assessments for the dropdown
$allAssessments = [];
try {
    $uas = UnifiedAssessmentService::getInstance();
    $allAssessments = $uas->getAssessments(null, true);
} catch (Exception $e) {}
$selectedAssessmentId = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;
if ($selectedAssessmentId === 0 && !empty($allAssessments)) {
    $selectedAssessmentId = (int)$allAssessments[0]['id']; // allAssessments is ordered by created_at DESC
}

// Load assessment-based compliance data (selected or latest assessment)
$assessmentCompliance = [];
try {
    if (!isset($uas)) $uas = UnifiedAssessmentService::getInstance();
    $latestAssessment = $selectedAssessmentId > 0
        ? $db->fetchOne("SELECT id FROM grc_assessments WHERE id = :id AND status != 'archived'", [':id' => $selectedAssessmentId])
        : $db->fetchOne("SELECT id FROM grc_assessments WHERE status != 'archived' ORDER BY created_at DESC LIMIT 1");
    if ($latestAssessment) {
        $fwCompliance = $uas->calculateFrameworkCompliance((int)$latestAssessment['id']);
        if (!empty($fwCompliance)) {
            foreach ($fwCompliance as $fc) {
                $code = $fc['framework_code'] ?? $fc['code'] ?? '';
                if ($code !== '') {
                    $assessmentCompliance[$code] = $fc;
                }
            }
        }
    }
} catch (Exception $e) {
    // Unified assessment tables may not exist yet
}

// Selected framework for requirement tree
$selectedFrameworkId = isset($_GET['framework_id']) ? (int)$_GET['framework_id'] : 0;
$selectedFramework = null;
$requirements = [];
if ($selectedFrameworkId > 0) {
    $selectedFramework = $grc->getFramework($selectedFrameworkId);
    if ($selectedFramework) {
        $requirements = $grc->getAllRequirements($selectedFrameworkId);
    }
}

// Edit mode for a requirement
$editReqId = isset($_GET['edit_req']) ? (int)$_GET['edit_req'] : 0;
$editReq = null;
if ($editReqId > 0 && !$readOnly) {
    $editReq = $grc->getRequirement($editReqId);
}

// Risk Heatmap data (5x5 grid from grc_risk_register)
$likelihoodNumeric = ['rare' => 1, 'unlikely' => 2, 'possible' => 3, 'likely' => 4, 'almost_certain' => 5];
$impactNumeric = ['insignificant' => 1, 'minor' => 2, 'moderate' => 3, 'major' => 4, 'catastrophic' => 5];
$fwRisks = $db->fetchAll('SELECT likelihood, impact FROM grc_risk_register WHERE status != :s', [':s' => 'closed']);
$heatmapData = [];
for ($hl = 1; $hl <= 5; $hl++) {
    for ($hi = 1; $hi <= 5; $hi++) {
        $heatmapData[$hl][$hi] = 0;
    }
}
foreach ($fwRisks as $hr) {
    $hlNum = $likelihoodNumeric[$hr['likelihood'] ?? 'possible'] ?? 3;
    $hiNum = $impactNumeric[$hr['impact'] ?? 'moderate'] ?? 3;
    $heatmapData[$hlNum][$hiNum]++;
}
$rc = getRiskConfig();
$heatmapTotal = count($fwRisks);

$currentPage = 'grc_frameworks';
