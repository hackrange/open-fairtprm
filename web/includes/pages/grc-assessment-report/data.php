<?php
// grc-assessment-report.php: Edit rights, the assessment with its scores, gaps and framework compliance, default report
// sections and score helpers. Included in place; runs in the page's scope.
$canEdit = $isAdmin || $isCyberGRC;
$uas = UnifiedAssessmentService::getInstance();
$aiEnabled = AIPlatformService::getInstance()->isEnabled();

// Load assessment
$assessmentId = (int)($_GET['id'] ?? 0);
if ($assessmentId <= 0) {
    header('Location: grc-fairscore.php');
    exit;
}

$assessment = $uas->getAssessment($assessmentId);
if (!$assessment || $assessment['status'] === 'archived') {
    header('Location: grc-fairscore.php');
    exit;
}

// Load company name
$orgRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'company_name'");
$orgName = ($orgRow && !empty($orgRow['config_value'])) ? $orgRow['config_value'] : 'Organization';

// Load data
$progress = $uas->getAssessmentProgress($assessmentId);
$domainScores = $uas->getDomainScores($assessmentId);
$frameworkCompliance = $uas->calculateFrameworkCompliance($assessmentId);
$gaps = $uas->getGapAnalysis($assessmentId);

// Stats
$totalQuestions = (int)($progress['total_questions'] ?? 0);
$answered = (int)($progress['answered'] ?? 0);
$overallScore = number_format((float)($assessment['overall_fairscore'] ?? 0), 1);
$compliancePct = (int)($assessment['overall_compliance_pct'] ?? 0);
$gapCount = count($gaps);
$domainCount = (int)($db->fetchOne('SELECT COUNT(DISTINCT domain_id) AS c FROM grc_unified_questions')['c'] ?? 0);
$frameworkNames = array_column($frameworkCompliance, 'framework_name');

// Has existing report?
$hasReport = false;
try {
    $rptCheck = $db->fetchOne('SELECT report_file_name FROM grc_assessments WHERE id = :id', [':id' => $assessmentId]);
    $hasReport = !empty($rptCheck['report_file_name']);
} catch (Exception $e) { /* column may not exist yet */ }

// Score helpers
function rptScoreColor(float $s): string {
    if ($s >= 3.5) return '#059669';
    if ($s >= 2.5) return '#3b82f6';
    if ($s >= 1.5) return '#f59e0b';
    return '#dc3545';
}
function rptScoreTier(float $s): string {
    if ($s >= 3.5) return t('grc-assessment-report.tier_adaptive');
    if ($s >= 2.5) return t('grc-assessment-report.tier_repeatable');
    if ($s >= 1.5) return t('grc-assessment-report.tier_risk_informed');
    if ($s >= 0.5) return t('grc-assessment-report.tier_partial');
    return t('grc-assessment-report.tier_not_assessed');
}

// Default section texts
$defaultExecSummary = $orgName . ' conducted a comprehensive cybersecurity maturity assessment covering '
    . $totalQuestions . ' unified security questions across ' . $domainCount . ' security domains. '
    . ($frameworkNames ? 'The questions map to these frameworks: ' . implode(', ', $frameworkNames) . '.' : '') . "\n\n"
    . 'The overall CSF Maturity Score is ' . $overallScore . '/4.0 (' . rptScoreTier((float)$overallScore)
    . '), with a composite compliance rate of ' . $compliancePct . '%.';

$defaultScope = $assessment['scope'] ?? 'This assessment covers the full organizational scope including all information systems, network infrastructure, personnel, and third-party service providers.';

$defaultMethodology = 'The assessment utilizes the FairTPRM Unified Cybersecurity Assessment Engine, which consolidates the requirements of ' . count($frameworkNames)
    . ' frameworks into ' . $totalQuestions . ' unique, non-duplicating questions across ' . $domainCount . ' security domains. Each question is scored on a 1-4 maturity scale aligned with NIST CSF 2.0 Implementation Tiers.' . "\n\n"
    . 'Tier 1 (Partial): Ad hoc, reactive practices with limited awareness.' . "\n"
    . 'Tier 2 (Risk-Informed): Practices are informed by risk but not organization-wide.' . "\n"
    . 'Tier 3 (Repeatable): Policies and procedures are established and consistently applied.' . "\n"
    . 'Tier 4 (Adaptive): Advanced practices with continuous improvement and adaptation.';

$defaultRecommendations = '';
if (!empty($domainScores)) {
    $weak = array_filter($domainScores, function($d) {
        return ((float)($d['average_score'] ?? $d['avg_score'] ?? $d['score'] ?? 0)) < 3.0;
    });
    usort($weak, function($a, $b) {
        return ($a['average_score'] ?? $a['avg_score'] ?? $a['score'] ?? 0) <=> ($b['average_score'] ?? $b['avg_score'] ?? $b['score'] ?? 0);
    });
    if (!empty($weak)) {
        $lines = [];
        foreach (array_slice($weak, 0, 5) as $w) {
            $ws = (float)($w['average_score'] ?? $w['avg_score'] ?? $w['score'] ?? 0);
            $dn = $w['domain_code'] ?? '';
            $lines[] = '- ' . $dn . ' (' . number_format($ws, 1) . '): Focus on improving ' . ($w['domain_name'] ?? 'this domain') . ' practices.';
        }
        $defaultRecommendations = "Priority areas for improvement:\n\n" . implode("\n", $lines);
    }
}

$defaultConclusion = 'This Cyber Report provides a comprehensive snapshot of ' . $orgName
    . '\'s current cybersecurity posture. The findings and recommendations should be reviewed by '
    . 'relevant stakeholders and incorporated into the organization\'s cybersecurity improvement roadmap.';

