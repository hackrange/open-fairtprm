<?php
// grc-fairscore.php: Assessments, domain scores, scoring config, heatmap, stats, targets and color and label helpers.
// Included in place; runs in the page's scope.
// Load assessments for dropdown
$assessments = $uas->getAssessments(null, true);
$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$selectedId && !empty($assessments)) $selectedId = (int)$assessments[0]['id'];

// Load data for selected assessment
$domains = $uas->getDomains();
$domainScores = [];
$progress = null;
$frameworkCompliance = [];
$gaps = [];
$assessment = null;
$targets = [];

if ($selectedId > 0) {
    $assessment = $uas->getAssessment($selectedId);
    if ($assessment) {
        $domainScores = $uas->getDomainScores($selectedId);
        $progress = $uas->getAssessmentProgress($selectedId);
        $frameworkCompliance = $uas->calculateFrameworkCompliance($selectedId);
        $gaps = $uas->getGapAnalysis($selectedId);
        $targets = $uas->getMaturityTargets();
    }
}

// Risk scoring config and heatmap data
$rc = getRiskConfig();
$likelihoodNumeric = ['rare' => 1, 'unlikely' => 2, 'possible' => 3, 'likely' => 4, 'almost_certain' => 5];
$impactNumeric = ['insignificant' => 1, 'minor' => 2, 'moderate' => 3, 'major' => 4, 'catastrophic' => 5];
$heatmapData = [];
for ($l = 1; $l <= 5; $l++) { for ($i = 1; $i <= 5; $i++) { $heatmapData[$l][$i] = 0; } }
$riskRows = $db->fetchAll("SELECT likelihood, impact FROM grc_risk_register WHERE status != 'closed'");
$totalRisks = count($riskRows);
foreach ($riskRows as $rr) {
    $lNum = $likelihoodNumeric[$rr['likelihood'] ?? 'possible'] ?? 3;
    $iNum = $impactNumeric[$rr['impact'] ?? 'moderate'] ?? 3;
    $heatmapData[$lNum][$iNum]++;
}

// Compute overall stats from domain scores
$overallFairScore = 0;
$totalConforming = 0;
$totalApplicable = 0;
$totalAnswered = 0;
$totalQuestions = 0;
$gapCount = count($gaps);

if (!empty($domainScores)) {
    $weightedSum = 0;
    $weightedCount = 0;
    foreach ($domainScores as $ds) {
        $totalQuestions += (int)($ds['questions_total'] ?? 0);
        $totalAnswered += (int)($ds['questions_answered'] ?? 0);
        $totalConforming += (int)($ds['conforming_count'] ?? 0);
        $applicable = (int)($ds['questions_total'] ?? 0) - (int)($ds['not_applicable_count'] ?? 0);
        $totalApplicable += $applicable;
        if ($ds['average_score'] !== null) {
            $weightedSum += (float)$ds['average_score'] * (int)$ds['questions_answered'];
            $weightedCount += (int)$ds['questions_answered'];
        }
    }
    $overallFairScore = $weightedCount > 0 ? round($weightedSum / $weightedCount, 2) : 0;
}

// Use assessment header values if available (more authoritative)
if ($assessment && $assessment['overall_fairscore'] !== null) {
    $overallFairScore = (float)$assessment['overall_fairscore'];
}

$compliancePct = $totalApplicable > 0 ? round(($totalConforming / $totalApplicable) * 100, 1) : 0;
if ($assessment && $assessment['overall_compliance_pct'] !== null) {
    $compliancePct = (float)$assessment['overall_compliance_pct'];
}

$answeredPct = $totalQuestions > 0 ? round(($totalAnswered / $totalQuestions) * 100, 1) : 0;

// Build target lookup by domain_code
$targetLookup = [];
foreach ($targets as $t) {
    $targetLookup[$t['domain_code']] = $t;
}

// Helper: FairScore color — thresholds scale proportionally with the level count.
function fairScoreColor($score): string {
    if ($score === null || $score === 0) return '#6b7280';
    $mc  = getMaturityConfig();
    $max = $mc['level_count'];
    if ($score >= $max * 0.75) return '#28a745';
    if ($score >= $max * 0.50) return '#f59e0b';
    return '#dc3545';
}

// Helper: FairScore label — uses original i18n strings in default mode; uses
// configured level names when a custom model is enabled.
function fairScoreLabel($score): string {
    if ($score === null || $score === 0) return t('grc-fairscore.no_data');
    $mc = getMaturityConfig();
    if (!$mc['enabled']) {
        // Preserve exact original behavior
        if ($score >= 3.5) return t('grc-fairscore.level_optimized');
        if ($score >= 3.0) return t('grc-fairscore.level_managed');
        if ($score >= 2.0) return t('grc-fairscore.level_developing');
        if ($score >= 1.0) return t('grc-fairscore.level_initial');
        return t('grc-fairscore.no_data');
    }
    $max    = $mc['level_count'];
    $labels = $mc['labels'];
    if ($score >= $max - 0.5)  return $labels[$max]      ?? t('grc-fairscore.level_optimized');
    if ($score >= $max * 0.75) return $labels[$max - 1]  ?? t('grc-fairscore.level_managed');
    if ($score >= $max * 0.50) return $labels[2]         ?? t('grc-fairscore.level_developing');
    if ($score >= 1.0)         return $labels[1]         ?? t('grc-fairscore.level_initial');
    return t('grc-fairscore.no_data');
}

$_page = 'grc_fairscore';
$currentPage = 'grc_fairscore';
$csrfToken = $security->generateCSRFToken();
