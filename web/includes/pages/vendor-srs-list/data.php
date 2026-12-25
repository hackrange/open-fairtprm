<?php
// vendor-srs-list.php: Filters, sorting, stats and the vendor query. Included in place; runs in the page's scope.
$shodanScoringConfig = $shodanService->getScoringConfig();

// Filter parameters
$tierFilter = isset($_GET['tier']) ? $_GET['tier'] : '';
$gradeFilter = isset($_GET['grade']) ? strtoupper($_GET['grade']) : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$showNeedsRescore = isset($_GET['needs_rescore']) && $_GET['needs_rescore'] === '1';
$showShadowSaas = isset($_GET['show_shadow_saas']) && $_GET['show_shadow_saas'] === '1';
$showUsesAi = isset($_GET['uses_ai']) && $_GET['uses_ai'] === '1';
// Inactive vendors are hidden by default; the "Show Inactive" toggle opts them back in
$showInactive = isset($_GET['show_inactive']) && $_GET['show_inactive'] === '1';
$statFilter = $_GET['filter'] ?? '';

// Map stat tile filter to specific filter behavior
if ($statFilter === 'needs_rescore') {
    $showNeedsRescore = true;
}

// Pagination and sorting via reusable helper
require_once __DIR__ . '/../../classes/Pagination.php';
$validSortColumns = ['vendor_name', 'vendor_tier', 'current_srs_score', 'last_srs_score_at', 'scheduled_score_at', 'stakeholder_name', 'avg_score', 'security_scorecard_rating'];
if ($shodanColumnsExist) {
    $validSortColumns[] = 'current_shodan_score';
}
$pgParams = Pagination::getParams([
    'per_page' => 25,
    'sort_column' => 'vendor_name',
    'sort_dir' => 'ASC',
    'valid_sort_columns' => $validSortColumns,
]);
$sortColumn = $pgParams['sort_column'];
// Defense-in-depth: map validated sort columns to their SQL expressions
$safeColumns = array_fill_keys(['vendor_name', 'vendor_tier', 'current_srs_score', 'last_srs_score_at', 'scheduled_score_at', 'stakeholder_name', 'avg_score', 'current_shodan_score', 'security_scorecard_rating'], true);
$sortColumn = isset($safeColumns[$sortColumn]) ? $sortColumn : 'vendor_name';
$sortOrder = $pgParams['sort_dir'];
$perPage = $pgParams['per_page'];
$currentPage = $pgParams['page'];

// SQL computed expressions for server-side sorting/filtering
$tier1Days = (int)($scoringConfig['tier1_days'] ?? 30);
$tier2Days = (int)($scoringConfig['tier2_days'] ?? 90);
$tier3Days = (int)($scoringConfig['tier3_days'] ?? 365);
$maxScoreInt = max(1, (int)$upguardMaxScore);

// avg_score: normalized 0-100% average across all scoring platforms (UpGuard, Shodan, Custom)
$avgScoreExpr = $shodanColumnsExist
    ? "CASE
        WHEN r.current_srs_score > 0 AND r.current_shodan_score > 0 AND r.custom_score > 0
        THEN ROUND((FLOOR(r.current_srs_score / {$maxScoreInt} * 100) + r.current_shodan_score + r.custom_score) / 3)
        WHEN r.current_srs_score > 0 AND r.current_shodan_score > 0
        THEN ROUND((FLOOR(r.current_srs_score / {$maxScoreInt} * 100) + r.current_shodan_score) / 2)
        WHEN r.current_srs_score > 0 AND r.custom_score > 0
        THEN ROUND((FLOOR(r.current_srs_score / {$maxScoreInt} * 100) + r.custom_score) / 2)
        WHEN r.current_shodan_score > 0 AND r.custom_score > 0
        THEN ROUND((r.current_shodan_score + r.custom_score) / 2)
        WHEN r.current_srs_score > 0
        THEN FLOOR(r.current_srs_score / {$maxScoreInt} * 100)
        WHEN r.current_shodan_score > 0
        THEN CAST(r.current_shodan_score AS SIGNED)
        WHEN r.custom_score > 0
        THEN r.custom_score
        ELSE NULL
    END"
    : "CASE
        WHEN r.current_srs_score > 0 AND r.custom_score > 0
        THEN ROUND((FLOOR(r.current_srs_score / {$maxScoreInt} * 100) + r.custom_score) / 2)
        WHEN r.current_srs_score > 0
        THEN FLOOR(r.current_srs_score / {$maxScoreInt} * 100)
        WHEN r.custom_score > 0
        THEN r.custom_score
        ELSE NULL
    END";

// When a vendor was last scored by any source, and the date the rescore schedule counts from
$lastScoredExpr = SRSService::lastScoredSql('r');
$dueFromExpr = $srsService->rescoreFromSql('r');

// scheduled_score_at: next rescore date based on tier interval
$scheduledScoreExpr = "CASE
    WHEN {$dueFromExpr} IS NOT NULL AND r.vendor_tier IS NOT NULL THEN
        DATE_ADD({$dueFromExpr}, INTERVAL
            CASE r.vendor_tier
                WHEN '1' THEN {$tier1Days}
                WHEN '2' THEN {$tier2Days}
                WHEN '3' THEN {$tier3Days}
                ELSE 0
            END DAY)
    ELSE NULL
END";

// needs_rescore: boolean expression for tier-based rescore check
$needsRescoreExpr = "(
    r.vendor_tier IS NOT NULL
    AND r.vendor_domain IS NOT NULL AND r.vendor_domain != ''
    AND r.status != 'inactive'
    AND (
        {$dueFromExpr} IS NULL
        OR {$dueFromExpr} < DATE_SUB(NOW(), INTERVAL
            CASE r.vendor_tier
                WHEN '1' THEN {$tier1Days}
                WHEN '2' THEN {$tier2Days}
                WHEN '3' THEN {$tier3Days}
                ELSE 99999
            END DAY)
    )
)";

// Grade thresholds for SQL HAVING and stat queries
['A' => $aMin, 'B' => $bMin, 'C' => $cMin, 'D' => $dMin] = ScoreGrade::bands();

// ====================================================================
// STAT TILE COUNTS -- independent of current page filters
// ====================================================================
$baseWhere = "r.vendor_domain IS NOT NULL AND r.vendor_domain != ''";
$statsRow = $db->fetchOne("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN ({$avgScoreExpr}) IS NOT NULL THEN 1 ELSE 0 END) AS scored,
        SUM(CASE WHEN ({$avgScoreExpr}) IS NULL THEN 1 ELSE 0 END) AS unscored,
        SUM(CASE WHEN {$needsRescoreExpr} THEN 1 ELSE 0 END) AS needs_rescore,
        ROUND(AVG(({$avgScoreExpr}))) AS avg_score,
        SUM(CASE WHEN r.status = 'evaluation' THEN 1 ELSE 0 END) AS eval,
        SUM(CASE WHEN r.status = 'in_review' THEN 1 ELSE 0 END) AS in_review
    FROM vendor_onboarding_requests r
    WHERE {$baseWhere}
");

$gradeRow = $db->fetchOne("
    SELECT
        SUM(CASE WHEN avg_s >= {$aMin} THEN 1 ELSE 0 END) AS grade_a,
        SUM(CASE WHEN avg_s >= {$bMin} AND avg_s < {$aMin} THEN 1 ELSE 0 END) AS grade_b,
        SUM(CASE WHEN avg_s >= {$cMin} AND avg_s < {$bMin} THEN 1 ELSE 0 END) AS grade_c,
        SUM(CASE WHEN avg_s >= {$dMin} AND avg_s < {$cMin} THEN 1 ELSE 0 END) AS grade_d,
        SUM(CASE WHEN avg_s < {$dMin} THEN 1 ELSE 0 END) AS grade_f
    FROM (
        SELECT ({$avgScoreExpr}) AS avg_s
        FROM vendor_onboarding_requests r
        WHERE {$baseWhere}
    ) sub
    WHERE sub.avg_s IS NOT NULL
");

$stats = [
    'total' => (int)($statsRow['total'] ?? 0),
    'scored' => (int)($statsRow['scored'] ?? 0),
    'unscored' => (int)($statsRow['unscored'] ?? 0),
    'needs_rescore' => (int)($statsRow['needs_rescore'] ?? 0),
    'avg_score' => (int)($statsRow['avg_score'] ?? 0),
    'eval' => (int)($statsRow['eval'] ?? 0),
    'in_review' => (int)($statsRow['in_review'] ?? 0),
    'grades' => [
        'A' => (int)($gradeRow['grade_a'] ?? 0),
        'B' => (int)($gradeRow['grade_b'] ?? 0),
        'C' => (int)($gradeRow['grade_c'] ?? 0),
        'D' => (int)($gradeRow['grade_d'] ?? 0),
        'F' => (int)($gradeRow['grade_f'] ?? 0),
    ]
];

// ====================================================================
// BUILD FILTERED WHERE CLAUSE
// ====================================================================
$params = [];
$whereConditions = ["r.vendor_domain IS NOT NULL", "r.vendor_domain != ''"];

// Hide inactive vendors unless the user explicitly opts in via "Show Inactive"
if (!$showInactive) {
    $whereConditions[] = "r.status != 'inactive'";
}

if ($tierFilter === 'none') {
    $whereConditions[] = "(r.vendor_tier IS NULL OR r.vendor_tier = '')";
} elseif (!empty($tierFilter) && in_array($tierFilter, ['1', '2', '3'])) {
    $whereConditions[] = "r.vendor_tier = :tier";
    $params[':tier'] = $tierFilter;
}

// Stat tile filters
if ($statFilter === 'scored') {
    if ($shodanColumnsExist) {
        $whereConditions[] = "(r.current_srs_score > 0 OR r.current_shodan_score > 0)";
    } else {
        $whereConditions[] = "r.current_srs_score > 0";
    }
} elseif ($statFilter === 'evaluation') {
    $whereConditions[] = "r.status = 'evaluation'";
} elseif ($statFilter === 'in_review') {
    $whereConditions[] = "r.status = 'in_review'";
} elseif ($statFilter === 'not_scored') {
    if ($shodanColumnsExist) {
        $whereConditions[] = "(r.current_srs_score IS NULL OR r.current_srs_score = 0) AND (r.current_shodan_score IS NULL OR r.current_shodan_score = 0)";
    } else {
        $whereConditions[] = "(r.current_srs_score IS NULL OR r.current_srs_score = 0)";
    }
}

// Needs rescore filter (from checkbox or stat tile click)
if ($showNeedsRescore) {
    $whereConditions[] = $needsRescoreExpr;
}

// Uses AI filter: match vendors where Services Use AI checkbox is checked
if ($showUsesAi) {
    $whereConditions[] = "r.vendor_use_ai = 'yes'";
}

$isCveSearch = false;
$cveSearchQuery = '';
if (!empty($searchQuery) && preg_match('/^CVE-/i', trim($searchQuery))) {
    $isCveSearch = true;
    $cveSearchQuery = strtoupper(trim($searchQuery));
    $cveVendorIds = [];
    try {
        $isExact = (bool) preg_match('/^CVE-\d{4}-\d+$/i', $cveSearchQuery);
        if ($isExact) {
            $cveRows = $db->fetchAll('SELECT DISTINCT vendor_onboarding_id FROM view_cve_search WHERE waived = 0 AND cve_id = :cve', [':cve' => $cveSearchQuery]);
        } else {
            $cveRows = $db->fetchAll('SELECT DISTINCT vendor_onboarding_id FROM view_cve_search WHERE waived = 0 AND cve_id LIKE :cve', [':cve' => $cveSearchQuery . '%']);
        }
        foreach ($cveRows as $cr) {
            $cveVendorIds[] = (int) $cr['vendor_onboarding_id'];
        }
    } catch (Exception $e) {
        try {
            $cveRows = $db->fetchAll('SELECT DISTINCT vendor_onboarding_id FROM vendor_technologies WHERE is_current = 1 AND cves LIKE :cve', [':cve' => '%' . $cveSearchQuery . '%']);
            foreach ($cveRows as $cr) {
                $cveVendorIds[] = (int) $cr['vendor_onboarding_id'];
            }
        } catch (Exception $e2) {
        }
    }
    if (!empty($cveVendorIds)) {
        $placeholders = implode(',', $cveVendorIds);
        $whereConditions[] = "r.id IN ($placeholders)";
    } else {
        $whereConditions[] = "1 = 0";
    }
} elseif (!empty($searchQuery)) {
    $whereConditions[] = "(r.vendor_name LIKE :search OR r.vendor_domain LIKE :search2 OR stakeholder_user.full_name LIKE :search3 OR stakeholder_user.email LIKE :search4 OR owner_user.full_name LIKE :search5 OR owner_user.email LIKE :search6 OR r.project LIKE :search7 OR r.cost_center LIKE :search8)";
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
    $params[':search3'] = '%' . $searchQuery . '%';
    $params[':search4'] = '%' . $searchQuery . '%';
    $params[':search5'] = '%' . $searchQuery . '%';
    $params[':search6'] = '%' . $searchQuery . '%';
    $params[':search7'] = '%' . $searchQuery . '%';
    $params[':search8'] = '%' . $searchQuery . '%';
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// Grade filter via HAVING on computed avg_score
$havingClause = '';
if (!empty($gradeFilter)) {
    $gradeRanges = [
        'A' => "avg_score >= {$aMin}",
        'B' => "avg_score >= {$bMin} AND avg_score < {$aMin}",
        'C' => "avg_score >= {$cMin} AND avg_score < {$bMin}",
        'D' => "avg_score >= {$dMin} AND avg_score < {$cMin}",
        'F' => "avg_score < {$dMin}",
    ];
    if (isset($gradeRanges[$gradeFilter])) {
        $havingClause = "HAVING {$gradeRanges[$gradeFilter]}";
    }
}

// ====================================================================
// FILTERED AVERAGE SCORE -- reflects current filters (tier, stat card, etc.)
// ====================================================================
$filteredAvgQuery = "
    SELECT ROUND(AVG(avg_score)) AS filtered_avg FROM (
        SELECT ({$avgScoreExpr}) AS avg_score
        FROM vendor_onboarding_requests r
        LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
            ON r.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
        LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
        LEFT JOIN vendor_onboarding_stakeholders vos_owner
            ON r.id = vos_owner.request_id AND vos_owner.role = 'owner'
        LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
        {$whereClause}
        GROUP BY r.id
        {$havingClause}
    ) sub WHERE sub.avg_score IS NOT NULL
";
$filteredAvgRow = $db->fetchOne($filteredAvgQuery, $params);
$filteredAvgScore = (int)($filteredAvgRow['filtered_avg'] ?? 0);

// Build dynamic label for the avg score card
$avgScoreLabel = 'Avg Score';
$hasActiveFilter = !empty($statFilter) || $showNeedsRescore || $showUsesAi || $showInactive || !empty($tierFilter) || !empty($gradeFilter) || !empty($searchQuery);
if ($hasActiveFilter) {
    $parts = [];
    if ($tierFilter === 'none') $parts[] = 'No Tier';
    elseif (!empty($tierFilter)) $parts[] = 'Tier ' . $tierFilter;
    if ($statFilter === 'scored') $parts[] = 'Scored';
    elseif ($statFilter === 'not_scored') $parts[] = 'Not Scored';
    elseif ($statFilter === 'needs_rescore' || $showNeedsRescore) $parts[] = 'Rescore';
    elseif ($statFilter === 'evaluation') $parts[] = 'Eval';
    elseif ($statFilter === 'in_review') $parts[] = 'In Review';
    if (!empty($gradeFilter)) $parts[] = 'Grade ' . $gradeFilter;
    if ($showUsesAi) $parts[] = 'Uses AI';
    if ($showInactive) $parts[] = 'Incl. Inactive';
    if (!empty($searchQuery)) $parts[] = 'Search';
    $avgScoreLabel = 'Avg ' . (!empty($parts) ? implode(' + ', $parts) : 'Selected');
}

// ====================================================================
// SHARED FROM/JOIN
// ====================================================================
$shodanSelectCols = $shodanColumnsExist ? ', r.current_shodan_score, r.last_shodan_score_at' : '';
$shodanGroupCols = $shodanColumnsExist ? ', r.current_shodan_score, r.last_shodan_score_at' : '';

$trafficLightSelect = '';
if ($shodanEnhancedExist) {
    $trafficLightSelect = ", (SELECT vss.traffic_light FROM vendor_shodan_scores vss WHERE vss.vendor_onboarding_id = r.id ORDER BY vss.scored_at DESC, vss.id DESC LIMIT 1) AS shodan_traffic_light,
        (SELECT vss.coverage FROM vendor_shodan_scores vss WHERE vss.vendor_onboarding_id = r.id ORDER BY vss.scored_at DESC, vss.id DESC LIMIT 1) AS shodan_coverage";
}

$fromJoin = "
    FROM vendor_onboarding_requests r
    LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
        ON r.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
    LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
    LEFT JOIN vendor_onboarding_stakeholders vos_owner
        ON r.id = vos_owner.request_id AND vos_owner.role = 'owner'
    LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id";

$groupBy = "GROUP BY r.id, r.vendor_name, r.vendor_domain, r.vendor_tier, r.vendor_type,
             r.current_srs_score, r.last_srs_score_at{$shodanGroupCols},
             r.status, r.created_at,
             r.primary_contact_email, r.primary_contact_details, r.primary_contact_title, r.primary_contact_phone,
             r.product_service_description, r.security_scorecard_rating, r.vendor_use_ai";

// ====================================================================
// COUNT QUERY (total filtered rows)
// ====================================================================
$countQuery = "SELECT COUNT(*) AS cnt FROM (
    SELECT r.id, ({$avgScoreExpr}) AS avg_score
    {$fromJoin}
    {$whereClause}
    GROUP BY r.id
    {$havingClause}
) AS filtered";
$countRow = $db->fetchOne($countQuery, $params);
$totalVendors = (int)($countRow['cnt'] ?? 0);

// Compute pagination metadata
$pg = Pagination::paginate($totalVendors, $perPage, $currentPage);
$currentPage = $pg['current_page'];
$totalPages = $pg['total_pages'];
$offset = $pg['offset'];

// SQL ORDER BY mapping
$orderMap = [
    'vendor_name' => 'r.vendor_name',
    'vendor_tier' => 'CAST(r.vendor_tier AS UNSIGNED)',
    'current_srs_score' => 'r.current_srs_score',
    'current_shodan_score' => 'r.current_shodan_score',
    'last_srs_score_at' => 'last_scored_at',
    'scheduled_score_at' => 'scheduled_score_at',
    'stakeholder_name' => 'stakeholder_name',
    'avg_score' => 'avg_score',
    'security_scorecard_rating' => '(security_scorecard_rating IS NULL), security_scorecard_rating',
];
$sqlOrderCol = $orderMap[$sortColumn] ?? 'r.vendor_name';

// ====================================================================
// PAGINATED DATA QUERY
// ====================================================================
$dataQuery = "
    SELECT r.id, r.vendor_name, r.vendor_domain, r.vendor_tier, r.vendor_type,
           r.current_srs_score, r.last_srs_score_at{$shodanSelectCols},
           r.status, r.created_at, r.vendor_use_ai,
           r.primary_contact_email, r.primary_contact_details, r.primary_contact_title, r.primary_contact_phone,
           r.product_service_description, r.security_scorecard_rating,
           MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name)) as stakeholder_name,
           MAX(COALESCE(stakeholder_user.email, owner_user.email)) as stakeholder_email,
           ({$avgScoreExpr}) AS avg_score,
           {$lastScoredExpr} AS last_scored_at,
           ({$scheduledScoreExpr}) AS scheduled_score_at
           {$trafficLightSelect}
    {$fromJoin}
    {$whereClause}
    {$groupBy}
    {$havingClause}
    ORDER BY {$sqlOrderCol} {$sortOrder}
    LIMIT {$perPage} OFFSET {$offset}
";
$paginatedVendors = $db->fetchAll($dataQuery, $params);
