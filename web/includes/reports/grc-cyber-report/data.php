<?php
// api/grc-assessment-report.php: Loads the assessment, brand colors, editor sections, responses and domain scores for
// the report. Included in place; runs in the page's scope.
// Load assessment
$assessment = $db->fetchOne(
    'SELECT a.*, u.full_name as lead_auditor_name
     FROM grc_assessments a
     LEFT JOIN users u ON u.id = a.lead_auditor_id
     WHERE a.id = :id',
    [':id' => $assessmentId]
);

if (!$assessment) {
    echo json_encode(['success' => false, 'error' => 'Assessment not found.', 'csrf_token' => $newToken]);
    exit;
}

// Load company name — use user-provided name if given, otherwise fall back to admin settings
$orgRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'company_name'");
$defaultOrgName = ($orgRow && !empty($orgRow['config_value'])) ? $orgRow['config_value'] : 'Organization';
$userOrgName = trim($input['company_name'] ?? '');
$orgName = ($userOrgName !== '') ? $userOrgName : $defaultOrgName;

$headerColorRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'header_color'");
$brandHex = ($headerColorRow && preg_match('/^#[0-9a-fA-F]{6}$/', $headerColorRow['config_value'] ?? '')) ? $headerColorRow['config_value'] : '#35a0a3';



$brandRgb = hexToRgbFloat($brandHex);
$brandDark = darkenHex($brandHex, 0.6);   // Darker variant for table headers, navy elements
$brandDarkRgb = hexToRgbFloat($brandDark);

// Editable sections from the report editor (if provided)
$sections = $input['sections'] ?? [];
$execSummary    = trim($sections['executive_summary'] ?? '');
$scopeNarrative = trim($sections['scope'] ?? '');
$methodology    = trim($sections['methodology'] ?? '');
$recommendations = trim($sections['recommendations'] ?? '');
$conclusion     = trim($sections['conclusion'] ?? '');

// Load service
$uas = UnifiedAssessmentService::getInstance();

// Load data
$progress   = $uas->getAssessmentProgress($assessmentId);
$domains    = $uas->getDomainScores($assessmentId);
$frameworks = $uas->calculateFrameworkCompliance($assessmentId);
$gaps       = $uas->getGapAnalysis($assessmentId);
$responses  = $uas->getResponses($assessmentId);

// Calculate summary stats
$totalQuestions = (int)($progress['total_questions'] ?? 0);
$answered       = (int)($progress['answered'] ?? 0);
$overallScore   = number_format((float)($assessment['overall_fairscore'] ?? 0), 1);
$compliancePct  = (int)($assessment['overall_compliance_pct'] ?? 0);
$gapCount       = count($gaps);
$domainCount    = (int)($db->fetchOne('SELECT COUNT(DISTINCT domain_id) AS c FROM grc_unified_questions')['c'] ?? 0);
$reportDate     = date('F j, Y');
$fileName       = str_replace(' ', '_', $orgName) . '_Cyber_Report_' . date('Ymd') . '.pdf';

// ─── Group responses by domain ──────────────────────────────────────────────
$responsesByDomain = [];
foreach ($responses as $r) {
    $dCode = $r['domain_code'] ?? 'UNKNOWN';
    $responsesByDomain[$dCode][] = $r;
}

// Group responses by maturity tier
$_mc_tier = getMaturityConfig();
$byTier   = [];
for ($_bi = 1; $_bi <= $_mc_tier['level_count']; $_bi++) { $byTier[$_bi] = []; }
foreach ($responses as $r) {
    $rating = (int)($r['maturity_rating'] ?? 0);
    if ($rating >= 1 && $rating <= $_mc_tier['level_count']) {
        $byTier[$rating][] = $r;
    }
}

// Normalize domain data with consistent keys
$domainData = [];
foreach ($domains as $d) {
    $score = (float)($d['average_score'] ?? $d['avg_score'] ?? $d['score'] ?? 0);
    $domainData[] = [
        'code' => $d['domain_code'] ?? '',
        'name' => $d['domain_name'] ?? '',
        'score' => $score,
    ];
}

// If no domain scores from DB, try to build from responses
if (empty($domainData) && !empty($responses)) {
    $domainScoreCalc = [];
    foreach ($responses as $r) {
        $dCode = $r['domain_code'] ?? '';
        if ($dCode === '') continue;
        if (!isset($domainScoreCalc[$dCode])) {
            $domainScoreCalc[$dCode] = ['code' => $dCode, 'name' => $r['domain_name'] ?? '', 'sum' => 0, 'count' => 0];
        }
        if (!empty($r['maturity_rating'])) {
            $domainScoreCalc[$dCode]['sum'] += (int)$r['maturity_rating'];
            $domainScoreCalc[$dCode]['count']++;
        }
    }
    foreach ($domainScoreCalc as $dc) {
        $domainData[] = [
            'code' => $dc['code'],
            'name' => $dc['name'],
            'score' => $dc['count'] > 0 ? round($dc['sum'] / $dc['count'], 2) : 0,
        ];
    }
}
