<?php
require_once __DIR__ . '/../../FairCalculator.php';
// reports.php: Delete action, filters, the latest analysis per vendor, decryption, sorting, paging, stats, CSV export.
// Included in place; runs in the page's scope.
// The usual gang of helpers and singletons
$auth = Auth::getInstance();
$db = Database::getInstance();
$encryption = new Encryption();
$user = $auth->getUser();
$theme = getUserTheme();

// Handle delete request -- someone wants to nuke an analysis from orbit
$acl = ACL::getInstance();
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"]) && $acl->hasGroup("auditor")) {
    $_SESSION["error_message"] = t('reports.auditor_read_only');
    header("Location: reports.php");
    exit;
} elseif ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $_SESSION['error_message'] = t('reports.invalid_request');
        header('Location: reports.php');
        exit;
    }
    $deleteId = intval($_POST['delete_id']);

    if (FairAnalysisAccess::delete($db, $deleteId, (int)$user['id'])) {
        $_SESSION['success_message'] = t('reports.deleted_success');
    } else {
        $_SESSION['error_message'] = t('reports.no_delete_permission');
    }

    // Redirect to avoid resubmission
    header('Location: reports.php');
    exit;
}

// Admins see everything, mortals see only their own work.
// The classic "WHERE 1=1" trick makes it easy to chain conditions later.
$seesAll = FairAnalysisAccess::isAdministrator();
$whereClause = $seesAll ? '1=1' : 'user_id = :user_id';
$params = $seesAll ? [] : [':user_id' => $user['id']];

// Grab all the search/filter/sort/pagination params from the query string.
// There's a lot of state to track here but it all flows through GET params
// so the URLs are shareable. Bookmarkable reports -- you're welcome.
$searchQuery = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$riskFilter = $_GET['risk'] ?? '';
$sortBy = $_GET['sort'] ?? 'created_at';
$sortOrder = $_GET['order'] ?? 'DESC';
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 25;
$perPage = in_array($perPage, [25, 50, 100, 500]) ? $perPage : 25;
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Whitelist allowed sort columns
$allowedSortColumns = ['vendor_name', 'status', 'risk_output', 'security_score', 'iso_27001_certified', 'created_at', 'completed_at', 'ale', 'loss_event_frequency'];
if (!in_array($sortBy, $allowedSortColumns)) {
    $sortBy = 'created_at';
}

// Validate sort order
$sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

// Get only the most recent analysis per vendor (distinct by vendor_name); the draft filter adds the drafts behind it
$orDraft = $statusFilter === 'draft' ? " OR (r.status = 'draft' AND " . ($seesAll ? '1=1' : 'r.user_id = :user_id2') . ')' : '';
if ($orDraft !== '' && !$seesAll) $params[':user_id2'] = $user['id'];
$analyses = $db->fetchAll(
    "SELECT r.id, r.vendor_name, r.status, r.security_score, r.user_id, latest.max_id IS NOT NULL AS is_latest,
            r.iso_27001_certified, r.risk_output, r.ale, r.loss_event_frequency,
            r.primary_loss_magnitude, r.secondary_loss_magnitude, r.loss_magnitude, r.recommended_liability,
            r.created_at, r.completed_at,
            MAX(COALESCE(stakeholder_user.full_name, owner_user.full_name, creator.full_name)) as stakeholder_name,
            MAX(COALESCE(stakeholder_user.email, owner_user.email, creator.email)) as stakeholder_email
     FROM tprm_results r
     LEFT JOIN (
         SELECT vendor_name, MAX(id) as max_id
         FROM tprm_results
         WHERE $whereClause
         GROUP BY vendor_name
     ) AS latest ON r.id = latest.max_id
     LEFT JOIN vendor_onboarding_requests vor ON r.vendor_name = vor.vendor_name
     LEFT JOIN users creator ON r.user_id = creator.id
     LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
         ON vor.id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
     LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
     LEFT JOIN vendor_onboarding_stakeholders vos_owner
         ON vor.id = vos_owner.request_id AND vos_owner.role = 'owner'
     LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id
     WHERE latest.max_id IS NOT NULL{$orDraft}
     GROUP BY r.id, r.vendor_name, r.status, r.security_score, r.user_id,
              r.iso_27001_certified, r.risk_output, r.ale, r.loss_event_frequency,
              r.primary_loss_magnitude, r.secondary_loss_magnitude, r.loss_magnitude, r.recommended_liability,
              latest.max_id, r.created_at, r.completed_at
     ORDER BY r.created_at DESC",
    $params
);

// Decrypt FAIR output fields -- because we store these bad boys encrypted in the DB.
// This loop hits every record and decrypts the financial values so we can display
// and sort on them. Yes, we're decrypting potentially hundreds of records in a loop.
// No, there's not really a better way to do this with field-level encryption.
foreach ($analyses as &$analysis) {
    // risk_output is plain text, not encrypted - skip it
    if (!empty($analysis['ale'])) {
        $decrypted = $encryption->decrypt($analysis['ale']);
        $analysis['ale'] = $decrypted !== false ? $decrypted : '';
    }
    if (!empty($analysis['loss_event_frequency'])) {
        $decrypted = $encryption->decrypt($analysis['loss_event_frequency']);
        $analysis['loss_event_frequency'] = $decrypted !== false ? $decrypted : '';
    }
    if (!empty($analysis['primary_loss_magnitude'])) {
        $decrypted = $encryption->decrypt($analysis['primary_loss_magnitude']);
        $analysis['primary_loss_magnitude'] = $decrypted !== false ? $decrypted : '';
    }
    if (!empty($analysis['secondary_loss_magnitude'])) {
        $decrypted = $encryption->decrypt($analysis['secondary_loss_magnitude']);
        $analysis['secondary_loss_magnitude'] = $decrypted !== false ? $decrypted : '';
    }
    if (!empty($analysis['recommended_liability'])) {
        $decrypted = $encryption->decrypt($analysis['recommended_liability']);
        $analysis['recommended_liability'] = $decrypted !== false ? $decrypted : '';
    }
    $analysis['loss_magnitude'] = !empty($analysis['loss_magnitude']) ? (string)$encryption->decrypt($analysis['loss_magnitude']) : '';
    $analysis = FairCalculator::withInsurance($analysis);
}
unset($analysis); // Break reference

// Totals and risk levels describe every analysis, whatever the filters below show
$latest = array_filter($analyses, fn($a) => (bool)$a['is_latest']);
$statsTotal = count($latest);
$completedAnalyses = count(array_filter($latest, fn($a) => $a['status'] === 'completed'));
$draftAnalyses = count(array_filter($latest, fn($a) => $a['status'] === 'draft'));

// Risk level distribution
$riskLevels = [
    'Very Low' => 0,
    'Low' => 0,
    'Medium' => 0,
    'High' => 0,
    'Very High' => 0,
    'Critical' => 0
];

foreach ($latest as $analysis) {
    if (!empty($analysis['risk_output']) && isset($riskLevels[$analysis['risk_output']])) {
        $riskLevels[$analysis['risk_output']]++;
    }
}

// Apply the status filter
if (in_array($statusFilter, ['completed', 'draft'], true)) {
    $analyses = array_values(array_filter($analyses, fn($a) => $a['status'] === $statusFilter));
} else {
    $statusFilter = '';
}

// Apply search filter
if (!empty($searchQuery)) {
    $searchLower = strtolower($searchQuery);
    $analyses = array_filter($analyses, function($a) use ($searchLower) {
        return strpos(strtolower($a['vendor_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['status'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['risk_output'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['security_score'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['stakeholder_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['stakeholder_email'] ?? ''), $searchLower) !== false;
    });
    $analyses = array_values($analyses); // Re-index
}

// Apply risk level filter
if (!empty($riskFilter)) {
    $analyses = array_filter($analyses, function($a) use ($riskFilter) {
        return $a['risk_output'] === $riskFilter;
    });
    $analyses = array_values($analyses); // Re-index
}

// Sort here rather than in SQL: the figures are encrypted, and risk levels have an order of their own
$riskOrder = array_flip(['Very Low', 'Low', 'Medium', 'High', 'Very High', 'Critical']);
$sortKey = fn(array $a) => match ($sortBy) {
    'ale', 'loss_event_frequency' => is_numeric($a[$sortBy]) ? (float)$a[$sortBy] : -1.0,
    'risk_output' => $riskOrder[$a['risk_output'] ?? ''] ?? -1,
    'iso_27001_certified' => (int)$a['iso_27001_certified'],
    default => mb_strtolower((string)($a[$sortBy] ?? '')),
};
usort($analyses, fn($a, $b) => ($sortOrder === 'DESC' ? -1 : 1) * ($sortKey($a) <=> $sortKey($b)) ?: $b['id'] <=> $a['id']);

// Pagination
$totalAnalyses = count($analyses);
$totalPages = max(1, ceil($totalAnalyses / $perPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $perPage;
$paginatedAnalyses = array_slice($analyses, $offset, $perPage);

// Helper function to generate sort URLs
function getSortUrl($column, $currentSort, $currentOrder) {
    $params = $_GET;
    $params['sort'] = $column;
    $params['order'] = ($currentSort === $column && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    $params['page'] = 1; // Reset to first page on sort
    return '?' . http_build_query($params);
}

// Helper to build pagination URL
function buildPageUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

// Helper to build risk filter URL
function buildRiskFilterUrl($riskLevel) {
    $params = $_GET;
    if (!empty($riskLevel)) {
        $params['risk'] = $riskLevel;
    } else {
        unset($params['risk']);
    }
    $params['page'] = 1; // Reset to first page
    return '?' . http_build_query($params);
}

// Helper function to get sort indicator
function getSortIndicator($column, $currentSort, $currentOrder) {
    if ($column === $currentSort) {
        return $currentOrder === 'ASC' ? ' &#9650;' : ' &#9660;';
    }
    return '';
}

// CSV export -- for when management wants the data in a spreadsheet because
// apparently a beautiful web dashboard just isn't good enough for them
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="tprm_analysis_report_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');

    // CSV Headers
    csvPutRow($output, [
        'Vendor Name',
        'Status',
        'Security Score',
        'ISO 27001 Certified',
        'Risk Level',
        'LEF (Loss Event Frequency)',
        'Primary Loss Magnitude',
        'Secondary Loss Magnitude',
        'ALE (Annual Loss Expectancy)',
        'Recommended Cyber Insurance',
        'Created Date',
        'Completed Date'
    ]);

    // CSV Data
    foreach ($analyses as $analysis) {
        csvPutRow($output, [
            $analysis['vendor_name'],
            ucfirst($analysis['status']),
            $analysis['security_score'] ?? 'N/A',
            $analysis['iso_27001_certified'] ? 'Yes' : 'No',
            $analysis['risk_output'] ?? 'N/A',
            $analysis['loss_event_frequency'] ?? 'N/A',
            $analysis['primary_loss_magnitude'] ? '$' . number_format((float)$analysis['primary_loss_magnitude'], 2) : 'N/A',
            $analysis['secondary_loss_magnitude'] ? '$' . number_format((float)$analysis['secondary_loss_magnitude'], 2) : 'N/A',
            $analysis['ale'] ? '$' . number_format((float)$analysis['ale'], 2) : 'N/A',
            $analysis['recommended_liability'] ? '$' . number_format((float)$analysis['recommended_liability'], 2) : 'N/A',
            date('Y-m-d H:i', strtotime($analysis['created_at'])),
            $analysis['completed_at'] ? date('Y-m-d H:i', strtotime($analysis['completed_at'])) : 'N/A'
        ]);
    }

    fclose($output);
    exit;
}

$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
