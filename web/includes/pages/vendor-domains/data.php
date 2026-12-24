<?php
// vendor-domains.php: Scoring config, filters, sorting and paging of vendor domains with stats, and score display
// helpers. Included in place; runs in the page's scope.
$scoringConfig = $srsService->getScoringConfig();
$displayName = ($scoringConfig['display_name'] ?? t('common.outside_rating')) . ' Vendor Domains';
$upguardDisplayMode = $scoringConfig['display_mode'] ?? 'raw';
$upguardMaxScore = (int)($scoringConfig['max_score'] ?? 950);

$csrfToken = $security->generateCSRFToken();

// Search and pagination
require_once __DIR__ . '/../../classes/Pagination.php';

$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'active';

$validSortColumns = ['subdomain', 'score', 'score_grade', 'is_active', 'last_scanned', 'vendor_name', 'parent_domain'];
$pgParams = Pagination::getParams([
    'per_page' => 25,
    'sort_column' => 'score',
    'sort_dir' => 'ASC',
    'valid_sort_columns' => $validSortColumns,
]);
$sortColumn = $pgParams['sort_column'];
$sortOrder = $pgParams['sort_dir'];
$perPage = $pgParams['per_page'];
$paginationPage = $pgParams['page'];

// Fetch data
$allRisks = $srsService->getAllVendorSubdomains(!empty($searchQuery) ? $searchQuery : null);

// Filter by status
if ($statusFilter === 'active') {
    $allRisks = array_values(array_filter($allRisks, fn($r) => !empty($r['is_active'])));
} elseif ($statusFilter === 'inactive') {
    $allRisks = array_values(array_filter($allRisks, fn($r) => empty($r['is_active'])));
}

// Sort in PHP
usort($allRisks, function($a, $b) use ($sortColumn, $sortOrder) {
    $aVal = $a[$sortColumn] ?? '';
    $bVal = $b[$sortColumn] ?? '';

    if ($sortColumn === 'last_scanned') {
        $aVal = $aVal ? strtotime($aVal) : 0;
        $bVal = $bVal ? strtotime($bVal) : 0;
    } elseif (in_array($sortColumn, ['score', 'is_active'])) {
        $aVal = intval($aVal);
        $bVal = intval($bVal);
    } else {
        $aVal = strtolower($aVal);
        $bVal = strtolower($bVal);
    }

    if ($sortOrder === 'ASC') {
        return $aVal <=> $bVal;
    }
    return $bVal <=> $aVal;
});

// Stats
$totalDomains = count($allRisks);
$activeDomains = count(array_filter($allRisks, fn($r) => $r['is_active']));
$avgScore = $totalDomains > 0 ? round(array_sum(array_column($allRisks, 'score')) / $totalDomains) : 0;
$uniqueVendors = count(array_unique(array_column($allRisks, 'vendor_onboarding_id')));

// Pagination
$pg = Pagination::paginate($totalDomains, $perPage, $paginationPage);
$offset = $pg['offset'];
$paginatedRisks = array_slice($allRisks, $offset, $perPage);

function displayScore4p(int $rawScore, string $mode, int $maxScore): string {
    if ($mode === 'percentage') {
        $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
        return $pct . '%';
    }
    return (string)$rawScore;
}

// Using Pagination class for sort URLs and indicators

function getScoreColor4p(?int $score): string {
    if ($score === null) return '#6b7280';
    if ($score >= 850) return '#059669';
    if ($score >= 700) return '#10b981';
    if ($score >= 500) return '#f59e0b';
    if ($score >= 300) return '#f97316';
    return '#ef4444';
}

function getGradeBadgeColor4p(?string $grade): string {
    return match($grade) {
        'A' => '#059669',
        'B' => '#10b981',
        'C' => '#f59e0b',
        'D' => '#f97316',
        'F' => '#ef4444',
        default => '#6b7280'
    };
}
