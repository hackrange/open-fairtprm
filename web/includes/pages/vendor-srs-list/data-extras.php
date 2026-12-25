<?php
// vendor-srs-list.php: Shadow SaaS rows, subprocessors and AI risk register data. Included in place; runs in the page's
// scope.
// ====================================================================
// SHADOW SAAS ENTRIES (pending entries with domains appear in SRS list)
// ====================================================================
// Show shadow SaaS when no scoring-specific filters are active
$shadowSaasTableExists = false;
try {
    $db->fetchOne("SELECT 1 FROM shadow_saas LIMIT 1");
    $shadowSaasTableExists = true;
} catch (Exception $e) {
    // Auto-create table if missing
    try {
        $db->query("CREATE TABLE IF NOT EXISTS shadow_saas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vendor_name VARCHAR(500) NOT NULL,
            vendor_domain VARCHAR(255) DEFAULT NULL,
            relationship_manager VARCHAR(255) DEFAULT NULL,
            number_of_users INT UNSIGNED DEFAULT NULL,
            current_srs_score INT DEFAULT NULL,
            last_srs_score_at DATETIME DEFAULT NULL,
            current_shodan_score INT DEFAULT NULL,
            last_shodan_score_at DATETIME DEFAULT NULL,
            rescore_status VARCHAR(30) DEFAULT NULL,
            rescore_started_at DATETIME DEFAULT NULL,
            rescore_result TEXT DEFAULT NULL,
            status ENUM('pending', 'onboarded', 'dismissed') DEFAULT 'pending',
            onboarded_vendor_id INT UNSIGNED DEFAULT NULL,
            onboarded_at DATETIME DEFAULT NULL,
            onboarded_by INT UNSIGNED DEFAULT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_vendor_name (vendor_name),
            INDEX idx_vendor_domain (vendor_domain),
            INDEX idx_created_by (created_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $shadowSaasTableExists = true;
    } catch (Exception $e2) {}
}

$includeShadowSaas = $shadowSaasTableExists && $showShadowSaas
    && empty($tierFilter) && empty($gradeFilter) && !$showNeedsRescore && !$isCveSearch
    && !in_array($statFilter, ['scored', 'not_scored', 'needs_rescore', 'in_review']);

$shadowSaasTotal = 0;
if ($includeShadowSaas) {
    // Build shadow SaaS WHERE clause with separate param names
    $ssWhereConditions = ["ss.status = 'pending'", "ss.vendor_domain IS NOT NULL", "ss.vendor_domain != ''"];
    $ssParams = [];
    if (!empty($searchQuery)) {
        $ssWhereConditions[] = "(ss.vendor_name LIKE :ss_search OR ss.vendor_domain LIKE :ss_search2)";
        $ssParams[':ss_search'] = '%' . $searchQuery . '%';
        $ssParams[':ss_search2'] = '%' . $searchQuery . '%';
    }
    $ssWhereClause = 'WHERE ' . implode(' AND ', $ssWhereConditions);

    // Count shadow SaaS entries
    try {
        $ssCntRow = $db->fetchOne("SELECT COUNT(*) AS cnt FROM shadow_saas ss {$ssWhereClause}", $ssParams);
        $shadowSaasTotal = (int)($ssCntRow['cnt'] ?? 0);
    } catch (Exception $e) { $shadowSaasTotal = 0; }

    // Adjust total for pagination
    $totalVendors += $shadowSaasTotal;
    $pg = Pagination::paginate($totalVendors, $perPage, $currentPage);
    $currentPage = $pg['current_page'];
    $totalPages = $pg['total_pages'];
    $offset = $pg['offset'];

    // Re-fetch paginated data using UNION ALL
    $ssShodanCols = $shodanColumnsExist ? ', ss.current_shodan_score, ss.last_shodan_score_at' : '';
    $ssTrafficLight = $shodanEnhancedExist ? ', NULL AS shodan_traffic_light, NULL AS shodan_coverage' : '';

    // Compute avg_score for shadow SaaS (no custom_score column)
    $ssAvgScoreExpr = $shodanColumnsExist
        ? "CASE
            WHEN ss.current_srs_score > 0 AND ss.current_shodan_score > 0
            THEN ROUND((FLOOR(ss.current_srs_score / {$maxScoreInt} * 100) + ss.current_shodan_score) / 2)
            WHEN ss.current_srs_score > 0
            THEN FLOOR(ss.current_srs_score / {$maxScoreInt} * 100)
            WHEN ss.current_shodan_score > 0
            THEN CAST(ss.current_shodan_score AS SIGNED)
            ELSE NULL
        END"
        : "CASE
            WHEN ss.current_srs_score > 0
            THEN FLOOR(ss.current_srs_score / {$maxScoreInt} * 100)
            ELSE NULL
        END";

    $shadowSaasSelect = "
        SELECT ss.id AS id, ss.vendor_name, ss.vendor_domain,
               NULL AS vendor_tier, NULL AS vendor_type,
               ss.current_srs_score, ss.last_srs_score_at{$ssShodanCols},
               'shadow_saas' AS status, ss.created_at,
               NULL AS primary_contact_email, NULL AS primary_contact_details, NULL AS primary_contact_title, NULL AS primary_contact_phone,
               NULL AS product_service_description, ss.security_scorecard_rating,
               ss.relationship_manager AS stakeholder_name,
               NULL AS stakeholder_email,
               ({$ssAvgScoreExpr}) AS avg_score,
               " . SRSService::lastScoredSql('ss') . " AS last_scored_at,
               NULL AS scheduled_score_at
               {$ssTrafficLight},
               1 AS is_shadow_saas
        FROM shadow_saas ss
        {$ssWhereClause}
    ";

    // Add is_shadow_saas flag to the main query
    $mainDataQuery = "
        SELECT r.id, r.vendor_name, r.vendor_domain, r.vendor_tier, r.vendor_type,
               r.current_srs_score, r.last_srs_score_at{$shodanSelectCols},
               r.status, r.created_at,
               r.primary_contact_email, r.primary_contact_details, r.primary_contact_title, r.primary_contact_phone,
               r.product_service_description, r.security_scorecard_rating,
               MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name)) as stakeholder_name,
               MAX(COALESCE(stakeholder_user.email, owner_user.email)) as stakeholder_email,
               ({$avgScoreExpr}) AS avg_score,
               {$lastScoredExpr} AS last_scored_at,
               ({$scheduledScoreExpr}) AS scheduled_score_at
               {$trafficLightSelect},
               0 AS is_shadow_saas
        {$fromJoin}
        {$whereClause}
        {$groupBy}
        {$havingClause}
    ";

    // Combine via UNION ALL, wrap in outer query for sorting/pagination
    // Merge params from both queries
    $combinedParams = array_merge($params, $ssParams);

    // Sort un-rated (NULL) SSC rows last regardless of direction.
    $combinedOrderBy = $sortColumn === 'security_scorecard_rating'
        ? "(combined.security_scorecard_rating IS NULL), combined.security_scorecard_rating {$sortOrder}"
        : 'combined.' . ($sortColumn === 'last_srs_score_at' ? 'last_scored_at' : $sortColumn) . " {$sortOrder}";
    $combinedQuery = "
        SELECT * FROM (
            {$mainDataQuery}
            UNION ALL
            {$shadowSaasSelect}
        ) AS combined
        ORDER BY {$combinedOrderBy}
        LIMIT {$perPage} OFFSET {$offset}
    ";

    $paginatedVendors = $db->fetchAll($combinedQuery, $combinedParams);
}

// SecurityScorecard "SSC" column (just left of Avg Score) shows only when Grip is
// connected — Grip is the rating's source. The rating itself comes from the row's
// own security_scorecard_rating (stamped on vendors during the Grip sync, and on
// shadow_saas rows), so the column is sortable.
$sscColumn = (function_exists('getAppConfig') && getAppConfig('grip_enabled', '0') === '1');
if (!function_exists('sscBadge')) {
    function sscBadge($rating): string {
        $r = strtoupper(trim((string)$rating));
        if (!in_array($r, ['A', 'B', 'C', 'D', 'F'], true)) {
            return '<span style="color:#9ca3af;font-size:11px;">—</span>';
        }
        $map = ['A' => ['#dcfce7', '#166534'], 'B' => ['#d1fae5', '#065f46'], 'C' => ['#fef3c7', '#92400e'], 'D' => ['#ffedd5', '#9a3412'], 'F' => ['#fee2e2', '#991b1b']];
        [$bg, $fg] = $map[$r];
        return '<span title="SecurityScorecard rating ' . $r . '" style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-weight:700;font-size:11px;background:' . $bg . ';color:' . $fg . ';">' . $r . '</span>';
    }
}

$displayTotalVendors = $totalVendors;

// Flag vendors that are also subprocessors of other vendors
$subprocessorVendorIds = [];
try {
    $spRows = $db->fetchAll(
        "SELECT DISTINCT linked_vendor_id FROM vendor_subprocessors WHERE linked_vendor_id IS NOT NULL"
    );
    foreach ($spRows as $sp) {
        $subprocessorVendorIds[(int)$sp['linked_vendor_id']] = true;
    }
} catch (Exception $e) {}

// ====================================================================
// AI RISK REGISTER LOOKUP (for AI risk action button in detail row)
// ====================================================================
$aiRiskMap = [];          // vendor_id => risk row (for prefill)
$aiEligibleOwners = [];   // users in cyber_grc/cyber_tprm for typeahead & validation
$aiAllControls = [];      // grc_internal_controls for mitigating controls multi-select
try {
    $pageVendorIds = [];
    foreach ($paginatedVendors as $pv) {
        if (!empty($pv['id']) && (($pv['status'] ?? '') !== 'shadow_saas')) {
            $pageVendorIds[] = (int)$pv['id'];
        }
    }
    if (!empty($pageVendorIds)) {
        $inList = implode(',', $pageVendorIds);
        $aiRiskRows = $db->fetchAll(
            "SELECT r.id, r.risk_ref, r.vendor_id, r.title, r.description, r.risk_category,
                    r.likelihood, r.impact, r.inherent_risk_score, r.residual_risk_score,
                    r.risk_treatment, r.treatment_plan, r.owner_user_id, r.control_ids,
                    r.status, r.review_date, u.full_name AS owner_name
             FROM grc_risk_register r
             LEFT JOIN users u ON u.id = r.owner_user_id
             WHERE r.vendor_id IN ($inList)
               AND r.title LIKE '% - Uses AI in their services'
             ORDER BY r.id DESC"
        );
        foreach ($aiRiskRows as $ar) {
            $vid = (int)$ar['vendor_id'];
            if (!isset($aiRiskMap[$vid])) {
                $aiRiskMap[$vid] = $ar;
            }
        }
    }

    $aiEligibleOwners = $db->fetchAll(
        "SELECT DISTINCT u.id, u.full_name, u.email
         FROM users u
         JOIN user_acl_groups uag ON uag.user_id = u.id
         JOIN acl_groups ag ON ag.id = uag.group_id
         WHERE u.is_active = 1
           AND ag.group_name IN ('cyber_grc','cyber_tprm')
         ORDER BY u.full_name"
    );

    $aiAllControls = $db->fetchAll(
        "SELECT id, control_ref, title FROM grc_internal_controls
         WHERE is_active = 1 ORDER BY control_ref"
    );
} catch (Exception $e) {
    error_log('AI risk lookup error: ' . $e->getMessage());
}
