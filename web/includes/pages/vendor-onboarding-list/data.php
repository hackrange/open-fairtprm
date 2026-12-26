<?php
// vendor-onboarding-list.php: Flash messages, filters, scope by role and the vendor request query. Included in place;
// runs in the page's scope.
// ============================================================================
// SUCCESS/ERROR MESSAGES
// These come from query params set by redirects after actions
// ============================================================================
$success = '';
$error = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'submitted':
            $success = t('vendor-onboarding-list.success_submitted');
            break;
        case 'in_review':
            $success = t('vendor-onboarding-list.success_in_review');
            break;
        case 'approved':
            $success = t('vendor-onboarding-list.success_approved');
            break;
        case 'rejected':
            $success = t('vendor-onboarding-list.success_rejected');
            break;
        case 'deactivated':
            $success = t('vendor-onboarding-list.success_deactivated');
            break;
        case 'deleted':
            $success = t('vendor-onboarding-list.success_deleted');
            break;
        case 'mass_deleted':
            $delCount = intval($_GET['count'] ?? 0);
            $success = $delCount . t('vendor-onboarding-list.success_mass_deleted_suffix');
            break;
        case 'evaluation':
            $success = t('vendor-onboarding-list.success_evaluation');
            break;
        case 'force_review':
            $success = t('vendor-onboarding-list.success_force_review');
            break;
    }
}
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'legal_hold':
            $error = t('contracts.hold_err_vendor');
            break;
        case 'not_found':
            $error = t('vendor-onboarding-list.error_not_found');
            break;
        case 'status_changed':
            $error = t('vendor-onboarding-list.error_status_changed');
            break;
    }
}

// Filter parameters from the URL
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// Pagination
require_once __DIR__ . '/../../classes/Pagination.php';
// Sortable columns for the main onboarding table. Each whitelisted sort key maps to a
// fully-qualified SQL expression so ORDER BY is unambiguous AND injection-safe (only
// these keys can pass Pagination::getParams validation and reach the query).
$onbSortMap = [
    'vendor_name'      => 'r.vendor_name',
    'vendor_type'      => 'r.vendor_type',
    'status'           => 'r.status',
    'stakeholder_name' => 'stakeholder_name',
    'updated_at'       => 'r.updated_at',
];
$pgParams = Pagination::getParams([
    'per_page' => 25,
    'sort_column' => 'updated_at',
    'sort_dir' => 'DESC',
    'valid_sort_columns' => array_keys($onbSortMap),
]);
$onbPerPage = $pgParams['per_page'];
$onbCurrentPage = $pgParams['page'];
$onbSortSql = $onbSortMap[$pgParams['sort_column']] ?? 'r.updated_at';
// Renders a clickable, sort-toggling table header with a direction arrow.
$sortableTh = function (string $col, string $label) use ($pgParams) {
    $url = Pagination::buildSortUrl($col, $pgParams['sort_column'], $pgParams['sort_dir']);
    $ind = Pagination::getSortIndicator($col, $pgParams['sort_column'], $pgParams['sort_dir']);
    echo '<th><a href="' . e($url) . '" style="color:inherit;text-decoration:none;white-space:nowrap;">' . e($label) . $ind . '</a></th>';
};

// ============================================================================
// BUILD THE MAIN QUERY
// ============================================================================
$params = [];
$whereConditions = [];

if ($canReadAll) {
    // Admins see everything
} elseif ($canReadOwn && $canReadAssigned) {
    $whereConditions[] = "(r.created_by = :user_id OR EXISTS (
        SELECT 1 FROM vendor_onboarding_stakeholders s
        WHERE s.request_id = r.id AND s.user_id = :user_id2
    ))";
    $params[':user_id'] = $user['id'];
    $params[':user_id2'] = $user['id'];
} elseif ($canReadOwn) {
    $whereConditions[] = "r.created_by = :user_id";
    $params[':user_id'] = $user['id'];
} elseif ($canReadAssigned) {
    $whereConditions[] = "EXISTS (
        SELECT 1 FROM vendor_onboarding_stakeholders s
        WHERE s.request_id = r.id AND s.user_id = :user_id
    )";
    $params[':user_id'] = $user['id'];
}

if ($statusFilter === 'review') {
    // The "Review" pill is the union of In Review + AI Review.
    $whereConditions[] = "r.status IN ('in_review', 'ai_review')";
} elseif ($statusFilter === 'pending') {
    // What the home page card "Pending Review" counts: submitted and not decided yet.
    $whereConditions[] = "r.status IN ('submitted', 'in_review', 'ai_review')";
} elseif (!empty($statusFilter) && in_array($statusFilter, ['draft', 'submitted', 'in_review', 'ai_review', 'approved', 'rejected', 'inactive', 'evaluation'])) {
    $whereConditions[] = "r.status = :status";
    $params[':status'] = $statusFilter;
}

// Procurement multi-select ("Provide Procurement with Update") is available to
// cyber_tprm/admins only, and only while the Review pill is active.
$showProcurementSelect = $canApprove && ($statusFilter === 'review');

// Human-friendly onboarding status labels (ai_review must render as "AI Review",
// not the ucfirst default "Ai review").
$statusLabels = [
    'draft' => t('vendor-onboarding-list.status_draft'), 'submitted' => t('vendor-onboarding-list.status_submitted'), 'in_review' => t('vendor-onboarding-list.status_in_review'),
    'ai_review' => t('vendor-onboarding-list.status_ai_review'), 'evaluation' => t('vendor-onboarding-list.status_evaluation'), 'approved' => t('vendor-onboarding-list.status_approved'),
    'rejected' => t('vendor-onboarding-list.status_rejected'), 'inactive' => t('vendor-onboarding-list.status_inactive'),
];

if (!empty($searchQuery)) {
    $whereConditions[] = "(r.vendor_name LIKE :search OR r.vendor_type LIKE :search2 OR r.relationship_manager LIKE :search3 OR r.project LIKE :search4 OR r.cost_center LIKE :search5)";
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
    $params[':search3'] = '%' . $searchQuery . '%';
    $params[':search4'] = '%' . $searchQuery . '%';
    $params[':search5'] = '%' . $searchQuery . '%';
}

// CCPA filter (CCPA module on): ?ccpa=1 lists only vendors in CCPA scope.
$ccpaModuleOn = VendorAssessmentService::moduleEnabled('ccpa');
$ccpaFilter = $ccpaModuleOn && ($_GET['ccpa'] ?? '') === '1';
if ($ccpaFilter) {
    $whereConditions[] = "r.ccpa_in_scope = 'yes'";
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Count query for pagination
$countRow = $db->fetchOne("SELECT COUNT(*) AS cnt FROM vendor_onboarding_requests r {$whereClause}", $params);
$onbTotalRows = (int)($countRow['cnt'] ?? 0);
$onbPg = Pagination::paginate($onbTotalRows, $onbPerPage, $onbCurrentPage);

$query = "
    SELECT r.*,
           u.full_name as created_by_name,
           u.email as created_by_email,
           (SELECT COUNT(*) FROM vendor_procurement_updates pu WHERE pu.request_id = r.id) as note_count,
           COALESCE((SELECT su.full_name
            FROM vendor_onboarding_stakeholders vs
            JOIN users su ON vs.user_id = su.id
            WHERE vs.request_id = r.id AND vs.role IN ('stakeholder', 'owner')
            ORDER BY vs.role = 'stakeholder' DESC, vs.assigned_at DESC LIMIT 1), u.full_name) as stakeholder_name
    FROM vendor_onboarding_requests r
    LEFT JOIN users u ON r.created_by = u.id
    {$whereClause}
    ORDER BY {$onbSortSql} {$pgParams['sort_dir']}, r.id DESC
    LIMIT {$onbPerPage} OFFSET {$onbPg['offset']}
";

$requests = $db->fetchAll($query, $params);

// ============================================================================
// PRE-FETCH STAKEHOLDER ASSIGNMENTS FOR CURRENT USER
// Avoids N+1 queries when checking edit permissions in the table loop
// ============================================================================
$userStakeholderRequestIds = [];
if ($acl->hasPermission('onboarding.update_assigned')) {
    // Drives the per-row EDIT permission; alternate stakeholders count too.
    $stakeholderRows = $db->fetchAll(
        'SELECT request_id FROM vendor_onboarding_stakeholders WHERE user_id = :uid',
        [':uid' => $user['id']]
    );
    $userStakeholderRequestIds = array_column($stakeholderRows, 'request_id');
}

// ============================================================================
// STATUS COUNTS FOR THE FILTER TAB BADGES
// Runs a separate GROUP BY query so we can show "Approved (12)" etc.
// Uses the same permission filters as the main query.
// ============================================================================
$countQuery = "
    SELECT r.status, COUNT(*) as count
    FROM vendor_onboarding_requests r
    " . ($canReadAll ? '' : (isset($params[':user_id']) ?
        "WHERE " . ($canReadOwn && $canReadAssigned ?
            "(r.created_by = :user_id OR EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders s WHERE s.request_id = r.id AND s.user_id = :user_id2))" :
            ($canReadOwn ? "r.created_by = :user_id" : "EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders s WHERE s.request_id = r.id AND s.user_id = :user_id)")
        ) : '')) . "
    GROUP BY r.status
";
$countParams = [];
if (isset($params[':user_id'])) {
    $countParams[':user_id'] = $params[':user_id'];
}
if (isset($params[':user_id2'])) {
    $countParams[':user_id2'] = $params[':user_id2'];
}
$statusCounts = [];
try {
    $countsResult = $db->fetchAll($countQuery, $countParams);
    foreach ($countsResult as $row) {
        $statusCounts[$row['status']] = $row['count'];
    }
} catch (Exception $e) {
    // If the count query fails, just show zeros -- not the end of the world
}
