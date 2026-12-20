<?php
// procurement-contracts.php: Sidebar flags, every contract with its vendor and pricing, the expiring list and sidebar
// counts. Included in place; runs in the page's scope.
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

// Fetch all contract documents with vendor info
$allContracts = $db->fetchAll("
    SELECT vd.id, vd.file_uuid, vd.document_type, vd.contract_name, vd.contract_type,
           vd.contract_creation_date, vd.contract_expiration_date, vd.is_active,
           vd.original_filename, vd.mime_type, vd.file_size, vd.created_at,
           vd.contract_pricing,
           r.vendor_name, r.id as vendor_request_id,
           u.full_name as uploaded_by_name
    FROM vendor_documents vd
    JOIN vendor_onboarding_requests r ON vd.vendor_request_id = r.id
    LEFT JOIN users u ON vd.uploaded_by = u.id
    WHERE vd.document_type = 'contract'
    ORDER BY vd.contract_expiration_date ASC
");

// Separate expiring/expired contracts (active, within 90 days or already expired)
$expiringContracts = [];
$today = new DateTime();
foreach ($allContracts as $contract) {
    if ($contract['is_active'] && !empty($contract['contract_expiration_date'])) {
        $expDate = new DateTime($contract['contract_expiration_date']);
        $diff = $today->diff($expDate);
        $daysUntil = (int) $diff->days;
        if ($expDate < $today) {
            $daysUntil = -$daysUntil; // negative = expired
        }

        $ninetyDaysFromNow = (clone $today)->modify('+90 days');
        if ($expDate <= $ninetyDaysFromNow) {
            $contract['days_until_expiry'] = $daysUntil;
            $expiringContracts[] = $contract;
        }
    }
}

// Dashboard data for sidebar badge
$dashboardData = new DashboardData($db);
$expiringContractsCount = $dashboardData->getExpiringContractsCount();

// Expiring contract count for sidebar (from vendor_documents directly)
$expiringContractCasesCount = 0;
try {
    $expiringContractCasesCount = intval($db->fetchOne(
        "SELECT COUNT(*) as c FROM vendor_documents
         WHERE document_type = 'contract' AND is_active = 1
           AND contract_expiration_date IS NOT NULL
           AND contract_expiration_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
    )['c'] ?? 0);
} catch (Exception $e) {}
