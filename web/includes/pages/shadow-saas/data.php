<?php
// shadow-saas.php: Stats, filters and the Shadow SaaS query. Included in place; runs in the page's scope.

// Stats
$stats = ['pending' => 0, 'dismissed' => 0, 'unsanctioned' => 0, 'total' => 0, 'grip_sanctioned' => 0];
// An app Grip has tagged unsanctioned counts as Unsanctioned here too, unless an
// admin has dismissed it (an explicit local decision). Derived, not stored, so it
// always follows Grip: the row's own status stays 'pending' and flips back on its
// own if Grip later changes the tag. A local Deny still sets status='unsanctioned'.
$gripUnsanctionedSql = $gripEnabled
    ? "(s.status = 'pending' AND COALESCE(s.grip_sanction_tag, '') = 'unsanctioned')"
    : '0';
if ($tableExists) {
    try {
        $statsRow = $db->fetchOne("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN s.status = 'pending' AND NOT {$gripUnsanctionedSql} THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN s.status = 'dismissed' THEN 1 ELSE 0 END) AS dismissed,
                SUM(CASE WHEN s.status = 'unsanctioned' OR {$gripUnsanctionedSql} THEN 1 ELSE 0 END) AS unsanctioned
            FROM shadow_saas s
        ");
        $stats = [
            'total' => (int)($statsRow['total'] ?? 0),
            'pending' => (int)($statsRow['pending'] ?? 0),
            'dismissed' => (int)($statsRow['dismissed'] ?? 0),
            'unsanctioned' => (int)($statsRow['unsanctioned'] ?? 0),
            'grip_sanctioned' => 0,
        ];
    } catch (Exception $e) {}
    // Sanctioned in Grip but never onboarded: a TPRM visibility gap. Same
    // "not an active vendor" rule as the list below so the tile matches it.
    if ($gripEnabled) {
        try {
            $gsRow = $db->fetchOne("
                SELECT COUNT(*) AS cnt FROM shadow_saas s
                WHERE s.grip_sanction_tag = 'sanctioned'
                  AND NOT EXISTS (
                    SELECT 1 FROM vendor_onboarding_requests v
                    WHERE v.vendor_domain = s.vendor_domain
                      AND v.vendor_domain IS NOT NULL AND v.vendor_domain != ''
                      AND v.status != 'inactive'
                  )
            ");
            $stats['grip_sanctioned'] = (int)($gsRow['cnt'] ?? 0);
        } catch (Exception $e) {}
    }
}

// Filter
$statusFilter = $_GET['status'] ?? 'pending';
if ($statusFilter === 'all') $statusFilter = '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$riskFilter = $_GET['risk'] ?? '';
if ($riskFilter !== '' && !in_array($riskFilter, ['1', '2', '3', '4', '5', 'unscored'])) $riskFilter = '';
$riskTypeFilter = isset($_GET['risk_type']) ? trim($_GET['risk_type']) : '';

// Fetch distinct risk types (semicolon-separated values split into individual options)
$allRiskTypes = [];
if ($tableExists) {
    try {
        $rtRows = $db->fetchAll("SELECT DISTINCT risk_type FROM shadow_saas WHERE risk_type IS NOT NULL AND risk_type != ''");
        foreach ($rtRows as $rtRow) {
            foreach (explode(';', $rtRow['risk_type']) as $rt) {
                $rt = trim($rt);
                if ($rt !== '') $allRiskTypes[$rt] = true;
            }
        }
        $allRiskTypes = array_keys($allRiskTypes);
        sort($allRiskTypes, SORT_STRING | SORT_FLAG_CASE);
    } catch (Exception $e) {}
}
// The AI privacy review adds virtual Risk Types ("Privacy: High", "File Sharing:
// Medium", ...) computed from vendor_privacy_reviews, never written to risk_type
// (the Grip sync rewrites that column). Option value is a language-neutral token.
$privacyRiskTypes = [];   // token => label
$vpLevels = ['High', 'Medium', 'Low', 'Unknown'];
if ($tableExists) {
    try {
        $vpRows = $db->fetchAll("SELECT 'privacy' k, privacy_risk lvl FROM vendor_privacy_reviews WHERE status <> 'error' GROUP BY privacy_risk
                                 UNION SELECT 'sharing' k, sharing_risk lvl FROM vendor_privacy_reviews WHERE status <> 'error' GROUP BY sharing_risk");
        $vpHave = [];
        foreach ($vpRows as $r) $vpHave[$r['k'] . ':' . $r['lvl']] = true;
        foreach (['privacy', 'sharing'] as $k) foreach ($vpLevels as $lvl) {
            if (!empty($vpHave["$k:$lvl"])) $privacyRiskTypes["vp:$k:$lvl"] = t('vendor-privacy.badge_' . $k, t('vendor-privacy.level_' . strtolower($lvl)));
        }
    } catch (Throwable $e) {}
}
if ($riskTypeFilter !== '' && !in_array($riskTypeFilter, $allRiskTypes) && !isset($privacyRiskTypes[$riskTypeFilter])) $riskTypeFilter = '';
/** SQL: the shadow_saas row's domain as stored in vendor_privacy_reviews (lowercase, no "www."). */
$vpDomainSql = "IF(LOWER(s.vendor_domain) LIKE 'www.%', SUBSTRING(LOWER(s.vendor_domain), 5), LOWER(s.vendor_domain))";
$mfaFilter = isset($_GET['mfa']) ? trim($_GET['mfa']) : '';
// Grip sanction tag filter (values are Grip's SanctionTag enum).
$gripSanctionOptions = ['sanctioned', 'unsanctioned', 'tolerated', 'under review', 'new', 'untagged'];
$gripSanctionFilter = isset($_GET['grip_sanction']) ? trim((string)$_GET['grip_sanction']) : '';
if (!$gripEnabled || !in_array($gripSanctionFilter, $gripSanctionOptions, true)) $gripSanctionFilter = '';
// Grip's actual MFA enforcement and how the app is used (workspace vs mixed
// personal/work). Values are Grip's enums; anything else is ignored.
$gripMfaFilter = isset($_GET['grip_mfa']) ? trim((string)$_GET['grip_mfa']) : '';
if (!$gripEnabled || !in_array($gripMfaFilter, GripService::MFA_STATUSES, true)) $gripMfaFilter = '';
// AI: 'yes' = any AI telemetry other than "No AI" (Grip AI depth, or the
// "AI: ..." element of risk_type for CSV / other sources), 'no' = the rest.
$aiFilter = isset($_GET['ai']) ? trim((string)$_GET['ai']) : '';
if (!in_array($aiFilter, ['yes', 'no'], true)) $aiFilter = '';
$gripUsageFilter = isset($_GET['grip_usage']) ? trim((string)$_GET['grip_usage']) : '';
if (!$gripEnabled || !in_array($gripUsageFilter, GripService::APP_CLASSIFICATIONS, true)) $gripUsageFilter = '';

// Fetch distinct MFA values
$allMfaValues = [];
if ($tableExists) {
    try {
        $mfaRows = $db->fetchAll("SELECT DISTINCT mfasupport FROM shadow_saas WHERE mfasupport IS NOT NULL AND mfasupport != '' ORDER BY mfasupport");
        foreach ($mfaRows as $mfaRow) {
            $allMfaValues[] = $mfaRow['mfasupport'];
        }
    } catch (Exception $e) {}
}
if ($mfaFilter !== '' && !in_array($mfaFilter, $allMfaValues)) $mfaFilter = '';

// Pagination
require_once __DIR__ . '/../../classes/Pagination.php';
$pgParams = Pagination::getParams([
    'per_page' => 100,
    'per_page_options' => [100, 500, 1000],
    'sort_column' => 'created_at',
    'sort_dir' => 'DESC',
    'valid_sort_columns' => ['vendor_name', 'vendor_domain', 'description', 'risk_score', 'risk_type', 'relationship_manager', 'number_of_users', 'application_category', 'breaches_in_three_years', 'downloadbytes', 'uploadbytes', 'filesharing', 'mfasupport', 'security_scorecard_rating', 'current_srs_score', 'current_shodan_score', 'avg_score', 'status', 'created_at'],
]);
$sortColumn = $pgParams['sort_column'];
$sortOrder = $pgParams['sort_dir'];
$perPage = $pgParams['per_page'];
$currentPageNum = $pgParams['page'];

// Build query
$whereConditions = [];
$params = [];
if ($statusFilter === 'pending') {
    $whereConditions[] = "s.status = 'pending' AND NOT {$gripUnsanctionedSql}";
} elseif ($statusFilter === 'unsanctioned') {
    $whereConditions[] = "(s.status = 'unsanctioned' OR {$gripUnsanctionedSql})";
} elseif ($statusFilter === 'dismissed') {
    $whereConditions[] = "s.status = 'dismissed'";
}
if (!empty($searchQuery)) {
    // Search also matches the privacy Risk Types: "Privacy: High", "file sharing",
    // in English or the user's language (Unknown only when typed).
    $vpSearch = [];
    $needle = mb_strtolower(trim($searchQuery));
    foreach (['privacy', 'sharing'] as $k) foreach ($vpLevels as $lvl) {
        $labels = [mb_strtolower(t('vendor-privacy.badge_' . $k, t('vendor-privacy.level_' . strtolower($lvl)))),
                   strtolower(($k === 'privacy' ? 'Privacy: ' : 'File Sharing: ') . $lvl)];
        foreach ($labels as $lab) {
            if (mb_strlen($needle) >= 4 && str_contains($lab, $needle) && ($lvl !== 'Unknown' || str_contains($needle, mb_strtolower(t('vendor-privacy.level_unknown'))) || str_contains($needle, 'unknown'))) {
                $vpSearch[$k][$lvl] = true;
            }
        }
    }
    $vpSql = '';
    foreach ($vpSearch as $k => $lvls) {
        $col = $k === 'privacy' ? 'r.privacy_risk' : 'r.sharing_risk';
        $in = [];
        foreach (array_keys($lvls) as $i => $lvl) { $in[] = ":vps_{$k}_{$i}"; $params[":vps_{$k}_{$i}"] = $lvl; }
        $vpSql .= " OR EXISTS (SELECT 1 FROM vendor_privacy_reviews r WHERE r.domain = $vpDomainSql AND r.status <> 'error' AND $col IN (" . implode(',', $in) . "))";
    }
    $whereConditions[] = "(s.vendor_name LIKE :search OR s.vendor_domain LIKE :search2 OR s.relationship_manager LIKE :search3$vpSql)";
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
    $params[':search3'] = '%' . $searchQuery . '%';
}
if ($riskFilter === 'unscored') {
    $whereConditions[] = "s.risk_score IS NULL";
} elseif ($riskFilter !== '') {
    $whereConditions[] = "s.risk_score = :risk";
    $params[':risk'] = (int)$riskFilter;
}
if ($riskTypeFilter !== '' && isset($privacyRiskTypes[$riskTypeFilter])) {
    [, $vpK, $vpLvl] = explode(':', $riskTypeFilter, 3);
    $whereConditions[] = "EXISTS (SELECT 1 FROM vendor_privacy_reviews r WHERE r.domain = $vpDomainSql AND r.status <> 'error' AND " . ($vpK === 'privacy' ? 'r.privacy_risk' : 'r.sharing_risk') . " = :vp_rt)";
    $params[':vp_rt'] = $vpLvl;
} elseif ($riskTypeFilter !== '') {
    // risk_type holds a "; "-separated list (GripService writes implode('; '),
    // as does the CSV import). Normalize the separators to a bare ';' and wrap
    // the whole value in ';' so the first and last elements are bounded, then
    // match the selected type as a single delimited element. This tolerates
    // optional spaces around the ';' - a plain ";Type;" LIKE misses any type
    // that is not the first element because of the space after the semicolon.
    $whereConditions[] = "CONCAT(';', REPLACE(REPLACE(s.risk_type, '; ', ';'), ' ;', ';'), ';') LIKE :rt_like";
    $params[':rt_like'] = '%;' . $riskTypeFilter . ';%';
}
if ($mfaFilter !== '') {
    $whereConditions[] = "s.mfasupport = :mfa";
    $params[':mfa'] = $mfaFilter;
}
if ($gripSanctionFilter !== '') {
    $whereConditions[] = "s.grip_sanction_tag = :grip_sanction";
    $params[':grip_sanction'] = $gripSanctionFilter;
}
if ($gripMfaFilter !== '') {
    $whereConditions[] = "s.grip_mfa_status = :grip_mfa";
    $params[':grip_mfa'] = $gripMfaFilter;
}
if ($aiFilter !== '') {
    $usesAiSql = "((COALESCE(s.grip_ai_depth_level, '') <> '' AND s.grip_ai_depth_level NOT LIKE 'No AI')
        OR (COALESCE(s.grip_ai_depth_level, '') = '' AND s.risk_type LIKE '%AI:%' AND s.risk_type NOT LIKE '%AI: No AI%'))";
    $whereConditions[] = $aiFilter === 'yes' ? $usesAiSql : "NOT {$usesAiSql}";
}
if ($gripUsageFilter !== '') {
    $whereConditions[] = "s.grip_app_classification = :grip_usage";
    $params[':grip_usage'] = $gripUsageFilter;
}
// Hide rows whose domain matches an active onboarded vendor — by definition
// an onboarded vendor is not Shadow SaaS. Match the "active" rule used
// elsewhere in the app (status != 'inactive').
$whereConditions[] = "NOT EXISTS (
    SELECT 1 FROM vendor_onboarding_requests v
    WHERE v.vendor_domain = s.vendor_domain
      AND v.vendor_domain IS NOT NULL AND v.vendor_domain != ''
      AND v.status != 'inactive'
)";
$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$entries = [];
$totalEntries = 0;
if ($tableExists) {
    try {
        $countRow = $db->fetchOne("SELECT COUNT(*) AS cnt FROM shadow_saas s {$whereClause}", $params);
        $totalEntries = (int)($countRow['cnt'] ?? 0);
    } catch (Exception $e) {}

    $pg = Pagination::paginate($totalEntries, $perPage, $currentPageNum);
    $currentPageNum = $pg['current_page'];
    $totalPages = $pg['total_pages'];
    $offset = $pg['offset'];

    $orderMap = [
        'vendor_name' => 's.vendor_name',
        'vendor_domain' => 's.vendor_domain',
        'description' => 's.description',
        'risk_score' => 's.risk_score',
        'risk_type' => 's.risk_type',
        'relationship_manager' => 's.relationship_manager',
        'number_of_users' => 's.number_of_users',
        'application_category' => 's.application_category',
        'breaches_in_three_years' => 's.breaches_in_three_years',
        'downloadbytes' => 's.downloadbytes',
        'uploadbytes' => 's.uploadbytes',
        'filesharing' => 's.filesharing',
        'mfasupport' => 's.mfasupport',
        'current_srs_score' => 's.current_srs_score',
        'current_shodan_score' => 's.current_shodan_score',
        'security_scorecard_rating' => 's.security_scorecard_rating',
        'avg_score' => shadowSaasAvgScoreSql($shodanColumnsExist, $upguardMaxScore),
        'status' => 's.status',
        'created_at' => 's.created_at',
    ];
    $sqlOrderCol = $orderMap[$sortColumn] ?? 's.created_at';
    // Unscored / unrated rows sort last in either direction.
    if (in_array($sortColumn, ['avg_score', 'security_scorecard_rating'], true)) $sqlOrderCol = "({$sqlOrderCol}) IS NULL, ({$sqlOrderCol})";

    try {
        $entries = $db->fetchAll("
            SELECT s.*, u.full_name AS created_by_name
            FROM shadow_saas s
            LEFT JOIN users u ON s.created_by = u.id
            {$whereClause}
            ORDER BY {$sqlOrderCol} {$sortOrder}
            LIMIT {$perPage} OFFSET {$offset}
        ", $params);
    } catch (Exception $e) {}
} else {
    $totalPages = 0;
    $offset = 0;
}
