<?php
// fair_dashboard.php: The latest analysis of each vendor and the figures above the list. Administrators, Cyber TPRM and
// Legal see the whole company; anyone else their own analyses. Drafts are not listed here (Reports lists them).
// Included in place; runs in the page's scope.
require_once __DIR__ . '/../../FairCalculator.php';
$companyWide = $isAdmin || hasGroup(['cyber_tprm', 'legal']);
// Legal opens other people's analyses only when the vendor is on file (view-result/access.php): same here
$onFileOnly = $companyWide && !$isAdmin && !hasGroup('cyber_tprm');
$ownOnly = $companyWide ? '' : ' WHERE user_id = :user_id';
$ownParam = $companyWide ? [] : [':user_id' => $user['id']];
$recentAnalyses = $completedRows = [];
try {
    // One row for each vendor and author, so that nobody's analysis hides behind another person's
    $recentAnalyses = Database::getInstance()->fetchAll(
        "SELECT r.id, r.user_id, r.vendor_name, r.vendor_domain, r.risk_output, r.security_score, r.ale, r.updated_at, u.full_name AS author
           FROM tprm_results r
           JOIN (SELECT MAX(id) AS max_id FROM tprm_results" . ($ownOnly ?: ' WHERE 1 = 1') . " AND status = 'completed' GROUP BY vendor_name, user_id) latest ON r.id = latest.max_id
           LEFT JOIN users u ON u.id = r.user_id
          ORDER BY r.updated_at DESC, r.id DESC",
        $ownParam
    );
    $completedRows = Database::getInstance()->fetchAll(
        "SELECT user_id, vendor_name, vendor_domain, risk_output, ale FROM tprm_results" . ($ownOnly ?: ' WHERE 1 = 1') . " AND status = 'completed'
          ORDER BY COALESCE(completed_at, created_at) DESC, id DESC",
        $ownParam
    );
} catch (Throwable $e) {
    error_log('FAIR dashboard: ' . $e->getMessage());
}

// Where each vendor stands: approved is active; before that it is being evaluated. The rest is no risk of today:
// inactive, rejected, or an analysis that belongs to no vendor on file. Two records of one name: the active one counts.
$vendorStage = ['name' => [], 'domain' => []];
$stageRank = ['active' => 0, 'evaluated' => 1, 'other' => 2];
foreach (Database::getInstance()->fetchAll('SELECT id, vendor_name, vendor_domain, status FROM vendor_onboarding_requests ORDER BY id') as $v) {
    $stage = match ($v['status']) { 'approved' => 'active', 'inactive', 'rejected' => 'other', default => 'evaluated' };
    foreach (['name', 'domain'] as $by) {
        $key = mb_strtolower(trim((string)$v["vendor_$by"]));
        $known = $vendorStage[$by][$key] ?? null;
        if ($key !== '' && (!$known || $stageRank[$stage] < $stageRank[$known['stage']])) $vendorStage[$by][$key] = 
            ['stage' => $stage, 'vendor_status' => $v['status'] ?? 'draft', 'vendor_key' => 'v' . $v['id']];
    }
}
$stageOf = function (array $row) use ($vendorStage): array {
    foreach (['name', 'domain'] as $by) {
        $key = mb_strtolower(trim((string)$row["vendor_$by"]));
        if ($key !== '' && isset($vendorStage[$by][$key])) return $vendorStage[$by][$key];
    }
    return ['stage' => 'other', 'vendor_status' => '', 'vendor_key' => 'n' . mb_strtolower(trim((string)$row['vendor_name']))];
};

$mayList = fn(array $row): bool => !$onFileOnly || (int)$row['user_id'] === (int)$user['id'] || $stageOf($row)['vendor_status'] !== '';
$recentAnalyses = array_values(array_filter($recentAnalyses, $mayList));

$encryption = new Encryption();
$aleOf = function (array $row) use ($encryption): ?float {
    $plain = !empty($row['ale']) ? $encryption->decrypt($row['ale']) : false;
    return is_numeric($plain) ? (float)$plain : null;
};
/** Where a risk level or a grade stands when the table is sorted: higher is more risk or a better grade; '' for none. */
function fairDashboardRank(string $kind, string $value): string
{
    $value = trim($value);
    if ($kind === 'risk') {
        $at = array_search(strtolower($value), ['very low', 'low', 'medium', 'high', 'very high', 'critical'], true);
        return $at === false ? '' : (string)$at;
    }
    if (is_numeric($value)) return (string)(float)$value;
    if (!preg_match('/^([A-F])([+-]?)/i', $value, $m)) return '';
    return (string)((ord('G') - ord(strtoupper($m[1]))) * 10 + ['+' => 3, '' => 0, '-' => -3][$m[2]]);
}

foreach ($recentAnalyses as &$row) {
    $row += $stageOf($row) + ['may_edit' => FairAnalysisAccess::mayEdit((int)$row['user_id'], (int)$user['id'])];
    $row['ale_value'] = $aleOf($row);
}
unset($row);

// The sums: the latest completed analysis of each vendor, whoever made it. A new draft does not take a risk away, and
// two analyses of one vendor count once.
$emptyMix = array_fill_keys(['Critical', 'Very High', 'High', 'Medium', 'Low', 'Very Low'], 0);
$totals = array_fill_keys(['active', 'evaluated', 'other'], ['ale' => 0.0, 'count' => 0, 'mix' => $emptyMix]);
$summed = [];
foreach (array_filter($completedRows, $mayList) as $done) {
    ['stage' => $stage, 'vendor_key' => $key] = $stageOf($done);
    if (isset($summed[$key])) continue;
    $summed[$key] = true;
    $totals[$stage]['count']++;
    $totals[$stage]['ale'] += $aleOf($done) ?? 0.0;
    if (isset($emptyMix[$done['risk_output']])) $totals[$stage]['mix'][$done['risk_output']]++;
}
$canCreate = hasPermission('analysis.create');

// Vendors with several analyses from before there was one for each: an administrator picks the one to keep
$duplicates = FairAnalysisAccess::isAdministrator() && !hasGroup('auditor') ? (new FairOnePerVendor(Database::getInstance(), $encryption))->duplicates() : [];

// Analyses whose figure would come out differently today: the latest of each vendor, everyone's for the oversight roles
$recheck = [];
try {
    $all = $isAdmin || hasGroup('cyber_tprm');
    $rows = Database::getInstance()->fetchAll(
        "SELECT r.* FROM tprm_results r
           JOIN (SELECT MAX(id) AS max_id FROM tprm_results WHERE status = 'completed'" . ($all ? '' : ' AND user_id = :user_id') . " GROUP BY vendor_name) latest
             ON r.id = latest.max_id
          ORDER BY r.vendor_name",
        $all ? [] : [':user_id' => $user['id']]
    );
    foreach ($rows as $row) {
        foreach (['ale', 'secondary_loss_magnitude', 'recommended_liability', 'cost_of_outage', 'business_impact',
                  'vendor_cyber_insurance_coverage', 'data_sharing', 'data_classification',
                  'vulnerability_management', 'patch_management', 'access_controls', 'threat_intelligence', 'calc_factors'] as $f) {
            $row[$f] = !empty($row[$f]) ? (string)$encryption->decrypt($row[$f]) : '';
        }
        if ($why = FairCalculator::recheckReasons($row)) {
            $recheck[] = ['id' => (int)$row['id'], 'vendor' => $row['vendor_name'], 'ale' => (float)$row['ale'], 'why' => $why,
                'may_edit' => FairAnalysisAccess::mayEdit((int)$row['user_id'], (int)$user['id'])];
        }
    }
} catch (Throwable $e) {
    error_log('FAIR dashboard, analyses to submit again: ' . $e->getMessage());
}
