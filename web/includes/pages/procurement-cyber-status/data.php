<?php
// procurement-cyber-status.php: Approval rights, sidebar flags, vendors in cyber review, the selected vendor and its
// updates, and a status label helper. Included in place; runs in the page's scope.
// cyber_tprm / administrators may multi-select vendors and provide a procurement
// update (with an optional status change), just like vendor-onboarding-list.php.
$canApprove = $isAdmin || $isCyberTPRM;
$security = Security::getInstance();
$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();

// Sidebar nav flags (same pattern as index.php)
$showOnboarding = hasPermission('onboarding.create') ||
                  hasPermission('onboarding.read') ||
                  hasPermission('onboarding.read_own') ||
                  hasPermission('onboarding.read_assigned') ||
                  hasGroup('stakeholder') || hasGroup(['procurement', 'legal']);
$showFairModule = (hasPermission('analysis.create') ||
                  hasPermission('analysis.read') ||
                  $isCyberTPRM ||
                  $isAdmin) && !$isStakeholderOnly;
$showSRSModule = ($isCyberTPRM || $isAdmin || $isAuditor) && !$isStakeholderOnly;

require_once __DIR__ . '/../../classes/Pagination.php';

// Vendors currently in review (in_review + ai_review), with update counts.
$reviewVendors = [];
try {
    $reviewVendors = $db->fetchAll("
        SELECT r.id, r.vendor_name, r.status,
               COUNT(u.id) AS update_count,
               MAX(u.created_at) AS latest_update
        FROM vendor_onboarding_requests r
        LEFT JOIN vendor_procurement_updates u ON u.request_id = r.id
        WHERE r.status IN ('in_review', 'ai_review')
        GROUP BY r.id, r.vendor_name, r.status
        ORDER BY r.vendor_name ASC
    ");
} catch (Exception $e) {}

// Selected vendor detail
$vendorId = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$selectedVendor = null;
$updates = [];
$pg = null;
if ($vendorId > 0) {
    try {
        $selectedVendor = $db->fetchOne("
            SELECT id, vendor_name, status
            FROM vendor_onboarding_requests
            WHERE id = :id AND status IN ('in_review', 'ai_review')
        ", [':id' => $vendorId]);
    } catch (Exception $e) {}

    if ($selectedVendor) {
        $pgParams = Pagination::getParams([
            'per_page' => 5,
            'per_page_options' => [5, 10, 25],
            'sort_column' => 'created_at',
            'sort_dir' => 'DESC',
            'valid_sort_columns' => ['created_at'],
        ]);
        $perPage = $pgParams['per_page'];
        $currentPageNum = $pgParams['page'];

        $totalUpdates = 0;
        try {
            $countRow = $db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM vendor_procurement_updates WHERE request_id = :rid",
                [':rid' => $vendorId]
            );
            $totalUpdates = (int)($countRow['cnt'] ?? 0);
        } catch (Exception $e) {}

        $pg = Pagination::paginate($totalUpdates, $perPage, $currentPageNum);
        $offset = $pg['offset'];

        try {
            $updates = $db->fetchAll("
                SELECT pu.id, pu.update_text, pu.status_at_update, pu.created_at,
                       pu.created_by, pu.edited_at,
                       u.full_name AS author_name
                FROM vendor_procurement_updates pu
                LEFT JOIN users u ON pu.created_by = u.id
                WHERE pu.request_id = :rid
                ORDER BY pu.created_at DESC, pu.id DESC
                LIMIT {$perPage} OFFSET {$offset}
            ", [':rid' => $vendorId]);
        } catch (Exception $e) {}
    }
}

// Helper: human label for a review status value.
function cyberStatusLabel($status) {
    return $status === 'ai_review' ? t('procurement-cyber-status.status_ai_review') : t('procurement-cyber-status.status_in_review');
}
