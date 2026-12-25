<?php
// vendor-detailed-summary.php: Trend and severity data, NIST CSF mapping, display settings and score helpers. Included
// in place; runs in the page's scope.
// ============================================================================
// NIST CSF 2.0 Score Computation
// ============================================================================

// Identify: Tech count, FAIR exists, tier assigned
$nistIdentify = 0;
if (count($technologies) > 0) $nistIdentify += 40;
if ($fairAnalysis) $nistIdentify += 30;
if (!empty($vendor['vendor_tier'])) $nistIdentify += 30;

// Protect: Shodan category scores (tls_crypto, app_hardening, email_security, network_security)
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

// Detect: Shodan vuln_exposure (60%) + UpGuard monitoring active (40%)
$nistDetect = 0;
$detectVuln = (int)($shCategoryScores['vuln_exposure'] ?? ($shCategoryScores ? 50 : 0)); // scanned, but not this area: neutral
$detectMonitor = $latestScore ? 100 : 0; // UpGuard monitoring is active if we have a score
$nistDetect = round($detectVuln * 0.6 + $detectMonitor * 0.4);

// Respond: Completed assessments + governance signals
$nistRespond = 0;
if ($assessmentCount > 0) $nistRespond += 50;
// Check for governance-related assessment responses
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

// Recover: Insurance adequacy + business continuity
$nistRecover = 0;
if ($fairAnalysis) {
    $recommended = (float)($fairAnalysis['recommended_liability'] ?? 0);
    $actual = (float)($fairAnalysis['vendor_cyber_insurance_coverage'] ?? 0);
    if ($recommended > 0 && $actual > 0) {
        $coverageRatio = min(1.0, $actual / $recommended);
        $nistRecover += round($coverageRatio * 50);
    }
    // Business continuity: FAIR analysis existing means some continuity planning
    $nistRecover += 50;
} elseif ($assessmentCount > 0) {
    // Some partial credit for having completed assessments
    $nistRecover += 25;
}

$nistScores = [
    'Identify' => $nistIdentify,
    'Protect'  => $nistProtect,
    'Detect'   => $nistDetect,
    'Respond'  => $nistRespond,
    'Recover'  => $nistRecover,
];

// ============================================================================
// Risk Severity Distribution (combined UpGuard + Shodan)
// ============================================================================
$severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
foreach ($risks as $r) {
    $sev = strtolower($r['severity'] ?? 'info');
    if (isset($severityCounts[$sev])) $severityCounts[$sev]++;
}
if ($shodanLatestScore) {
    $severityCounts['critical'] += (int)($shodanLatestScore['critical_vulns'] ?? 0);
    $severityCounts['high'] += (int)($shodanLatestScore['high_vulns'] ?? 0);
    $severityCounts['medium'] += (int)($shodanLatestScore['medium_vulns'] ?? 0);
    $severityCounts['low'] += (int)($shodanLatestScore['low_vulns'] ?? 0);
}

// ============================================================================
// Prepare chart data for JSON
// ============================================================================
$trendLabels = [];
$ugTrendData = [];
$shTrendData = [];

// Merge trend dates
$allDates = [];
foreach ($ugTrend as $t) $allDates[$t['date']] = true;
foreach ($shTrend as $t) $allDates[$t['date']] = true;
ksort($allDates);

$ugTrendMap = [];
foreach ($ugTrend as $t) {
    $normalizedScore = $upguardMaxScore > 0 ? (int)floor(($t['score'] / $upguardMaxScore) * 100) : 0;
    $ugTrendMap[$t['date']] = $normalizedScore;
}
$shTrendMap = [];
foreach ($shTrend as $t) $shTrendMap[$t['date']] = $t['score'];

foreach ($allDates as $date => $_) {
    $trendLabels[] = $date;
    $ugTrendData[] = $ugTrendMap[$date] ?? null;
    $shTrendData[] = $shTrendMap[$date] ?? null;
}

// Negative Shodan signals
$negativeSignals = array_values(array_filter($shodanFindings, function($f) use ($shodanWaiverLookup) {
    if (($f['signal_type'] ?? '') !== 'negative') return false;
    $key = ($f['service_name'] ?? '') . ':' . ($f['subdomain'] ?? '');
    return !isset($shodanWaiverLookup[$key]);
}));
$positiveSignals = array_values(array_filter($shodanFindings, fn($f) => ($f['signal_type'] ?? '') === 'positive'));

// CVEs with CVSS >= 7.0 (exclude waived)
$highCVEs = array_values(array_filter($shodanFindings, function($f) use ($shodanWaiverLookup) {
    if (empty($f['cve_id']) || ($f['cvss_score'] ?? 0) < 7.0) return false;
    $key = ($f['service_name'] ?? '') . ':' . ($f['subdomain'] ?? '');
    return !isset($shodanWaiverLookup[$key]);
}));
usort($highCVEs, fn($a, $b) => ($b['cvss_score'] ?? 0) <=> ($a['cvss_score'] ?? 0));

// Top critical/high UpGuard risks
$topRisks = array_values(array_filter($risks, fn($r) => in_array($r['severity'] ?? '', ['critical', 'high'])));

// Grade helpers
$ugGrade = $latestScore ? $srsService->calculateGrade(intval($latestScore['score'])) : null;
$shGrade = $shodanLatestScore ? $shodanService->gradeOf($shodanLatestScore) : null;

// Theme + Branding
$theme = getUserTheme();
$headerColor = $theme['header_color'] ?? '#35a0a3';
$logoUrl = $theme['logo_url'];
$csrfToken = $security->generateCSRFToken();
$reportDate = date('F j, Y');
$reportTime = date('g:i A');

// Helper: score display for UpGuard
function displayUgScore(int $rawScore, string $mode, int $maxScore): string {
    if ($mode === 'percentage') {
        $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
        return $pct . '%';
    }
    return (string)$rawScore;
}

// Helper: grade CSS class
function gradeClass(string $grade): string {
    $map = ['A' => '#22c55e', 'B' => '#3b82f6', 'C' => '#f59e0b', 'D' => '#f97316', 'F' => '#ef4444'];
    return $map[$grade] ?? '#6b7280';
}
