<?php
require_once __DIR__ . '/../../FairCalculator.php';
// vendor-srs-details.php: Load the page data: stakeholder, scores, findings, waivers, technologies, assessments, FAIR.
// Included in place; runs in the page's scope.
// Fetch the currently assigned stakeholder for this vendor.
// Falls back to the vendor creator if nobody's been explicitly assigned.
// Someone's gotta be responsible, even if they don't want to be.
$assignedStakeholder = $db->fetchOne(
    "SELECT u.id, u.full_name, u.username, u.email
     FROM vendor_onboarding_stakeholders vs
     JOIN users u ON vs.user_id = u.id
     WHERE vs.request_id = :request_id AND vs.role = 'stakeholder'
     ORDER BY vs.assigned_at DESC
     LIMIT 1",
    [':request_id' => $vendorId]
);

// If no assigned stakeholder, show creator as fallback
if (!$assignedStakeholder && !empty($vendor['created_by'])) {
    $assignedStakeholder = $db->fetchOne(
        "SELECT id, full_name, username, email FROM users WHERE id = :id",
        [':id' => $vendor['created_by']]
    );
}

// Pull the last 30 score snapshots for the history table
$scoreHistory = $srsService->getScoreHistory($vendorId, 30);

// Get the most recent score with all the juicy details (risk counts, categories, etc.)
$latestScore = $srsService->getLatestScore($vendorId);

// Grab the individual risk items (vulnerabilities) tied to the latest score.
// These are the specific things UpGuard found wrong -- think of them as the vendor's rap sheet.
$risks = [];
if ($latestScore) {
    $risks = $srsService->getRisksForScore($latestScore['id']);
}

// Fetch vendor subdomain scores if the feature is enabled
$vendorSubdomains = [];
$vendorDomainsEnabled = $srsService->isVendorDomainsEnabled();
if ($vendorDomainsEnabled) {
    $vendorSubdomains = $srsService->getVendorSubdomains($vendorId);
}

// Load Shodan score data if available (wrapped in try/catch in case
// migration hasn't been applied yet and tables don't exist)
$shodanLatestScore = null;
$shodanFindings = [];
$shodanScoreHistory = [];
$shodanTrendData = [];
if ($shodanAvailable || !empty($vendor['current_shodan_score']) || !empty($vendor['last_shodan_score_at'])) {
    try {
        $shodanLatestScore = $shodanService->getLatestScore($vendorId);
        if ($shodanLatestScore) {
            $shodanFindings = $shodanService->getFindingsForScore($shodanLatestScore['id']);
        }
        $shodanScoreHistory = $shodanService->getScoreHistory($vendorId, 10);
        $shodanTrendData = $shodanService->getScoreTrend($vendorId, $trendingDays ?? 90);
        if (empty($shodanTrendData) && !empty($shodanScoreHistory)) {
            $shodanTrendData = array_reverse(array_map(function($h) {
                return [
                    'date' => date('Y-m-d', strtotime($h['scored_at'])),
                    'score' => (int)$h['score'],
                    'grade' => $h['score_grade']
                ];
            }, array_filter($shodanScoreHistory, fn($h) => $shodanService->gradeOf($h) !== null)));
        }
    } catch (Exception $e) {
        error_log('Shodan data loading failed (migration may not be applied): ' . $e->getMessage());
    }
}

// Load active waivers for this vendor (for showing "Waived" badges on findings)
$shodanWaivers = [];
$shodanWaiverLookup = []; // signal_name:subdomain => waiver row
$shodanWaivedSubdomains = []; // set of subdomains that have any active waiver
try {
    $shodanWaivers = $shodanService->getWaiversForVendor($vendorId);
    foreach ($shodanWaivers as $w) {
        $shodanWaiverLookup[$w['signal_name'] . ':' . $w['subdomain']] = $w;
        $shodanWaivedSubdomains[$w['subdomain']] = true;
    }
} catch (Exception $e) {
    // Table may not exist yet
}

// Load 4th party technology inventory for this vendor
$vendorTechnologies = [];
try {
    if ($shodanService->hasTechnologiesTable()) {
        $vendorTechnologies = $shodanService->getTechnologiesForVendor($vendorId);
    }
} catch (Exception $e) {
    // Table may not exist yet
}

// Check if AI platform is enabled for executive summary generation (OpenWebUI or LibreChat)
$aiEnabled = false;
try {
    $aiEnabled = AIPlatformService::getInstance()->isEnabled();
} catch (Exception $e) {}

// Grab the 5 most recent vendor assessments (questionnaires, reviews, etc.)
// to show alongside the security score for a complete picture
// Assigned stakeholders have neither the Assessments nor the FAIR tab on the vendor page, so both stay out here too.
// FAIR is matched by vendor name, which a stakeholder picks: it must not lead to another vendor's figures.
$stakeholderOnlyView = $isStakeholderView && !$acl->hasGroup('legal');
$vendorAssessments = $stakeholderOnlyView ? [] : $db->fetchAll(
    "SELECT va.id, va.uuid, va.status, va.completed_at, va.created_at, t.name as template_name
     FROM vendor_assessments va
     JOIN assessment_templates t ON va.template_id = t.id
     WHERE va.vendor_request_id = :vendor_id
     ORDER BY va.created_at DESC
     LIMIT 5",
    [':vendor_id' => $vendorId]
);

// Check if there's a FAIR (Factor Analysis of Information Risk) assessment for this vendor.
// FAIR gives us actual dollar amounts for potential losses, which is way more
// convincing in board meetings than just saying "their security is bad."
$fairAnalysis = null;
$encryption = new Encryption();
if (!$stakeholderOnlyView && !empty($vendor['vendor_name'])) {
    $fairAnalysis = $db->fetchOne(
        "SELECT id, user_id, vendor_name, status, risk_output, loss_event_frequency, ale,
                primary_loss_magnitude, secondary_loss_magnitude, loss_magnitude, recommended_liability,
                vendor_cyber_insurance_coverage, scope_of_work, iso_27001_certified, created_at
         FROM tprm_results
         WHERE vendor_name = :vendor_name
         ORDER BY created_at DESC
         LIMIT 1",
        [':vendor_name' => $vendor['vendor_name']]
    );

    // Decrypt encrypted fields
    if ($fairAnalysis) {
        $encryptedFairFields = ['loss_event_frequency', 'ale', 'primary_loss_magnitude',
            'secondary_loss_magnitude', 'loss_magnitude', 'recommended_liability', 'vendor_cyber_insurance_coverage', 'scope_of_work'];
        foreach ($encryptedFairFields as $field) {
            if (!empty($fairAnalysis[$field])) {
                $fairAnalysis[$field] = $encryption->decrypt($fairAnalysis[$field]);
            }
        }
        $fairAnalysis = FairCalculator::withInsurance($fairAnalysis);
    }
}

// Build the trend data for the Chart.js line graph. We use a configurable
// trending period (default 90 days) but fall back to all available history
// if there's no data in the recent window. Nobody likes an empty chart.
$scoringConfig = $srsService->getScoringConfig();
$trendingDays = $scoringConfig['trending_days'] ?? 90;
$upguardDisplayMode = $scoringConfig['display_mode'] ?? 'raw';
$upguardMaxScore = (int)($scoringConfig['max_score'] ?? 950);
$upguardName = $scoringConfig['display_name'] ?? t('common.outside_rating');
