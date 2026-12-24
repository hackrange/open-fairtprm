<?php
// fair_dashboard.php: The user's latest analysis of each vendor and the figures above the list. Included in place;
// runs in the page's scope.
$recentAnalyses = [];
try {
    $recentAnalyses = Database::getInstance()->fetchAll(
        "SELECT r.id, r.vendor_name, r.vendor_domain, r.status, r.risk_output, r.security_score, r.ale, r.updated_at
           FROM tprm_results r
           JOIN (SELECT MAX(id) AS max_id FROM tprm_results WHERE user_id = :user_id GROUP BY vendor_name) latest
             ON r.id = latest.max_id
          ORDER BY r.updated_at DESC, r.id DESC",
        [':user_id' => $user['id']]
    );
} catch (Throwable $e) {
    error_log('FAIR dashboard: ' . $e->getMessage());
}

$riskMix = array_fill_keys(['Critical', 'Very High', 'High', 'Medium', 'Low', 'Very Low'], 0);
$completedCount = 0;
$totalAle = 0.0;
$encryption = new Encryption();
foreach ($recentAnalyses as &$row) {
    // A draft has no figure of its own, even when it was completed once before
    $row['ale_value'] = null;
    if ($row['status'] !== 'completed') continue;
    $completedCount++;
    $plain = !empty($row['ale']) ? $encryption->decrypt($row['ale']) : false;
    if (is_numeric($plain)) {
        $row['ale_value'] = (float)$plain;
        $totalAle += (float)$plain;
    }
    if (isset($riskMix[$row['risk_output']])) $riskMix[$row['risk_output']]++;
}
unset($row);
$vendorCount = count($recentAnalyses);
$draftCount = $vendorCount - $completedCount;
$rated = array_sum($riskMix);
$canCreate = hasPermission('analysis.create');
