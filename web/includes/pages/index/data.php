<?php
// index.php: Permissions, dashboard modules, SRS stats, the snooze action, to-do items, reviews, counts. Included in
// place; runs in the page's scope.
// Gather our army of singletons and helpers
$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();

// ============================================================================
// PERMISSION CHECKS -- Who are you and what are you allowed to see?
// This is basically the bouncer logic for every section on the dashboard.
// ============================================================================
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');

// Stakeholder-only means they ONLY have the stakeholder hat on -- not also an admin or cyber guru.
// These folks get a simplified dashboard because they don't need to see the full buffet.
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor;
$isProcurementOnly = $isProcurement && !$isAdmin && !$isCyberTPRM;

// Posture Management only (no other group): the dashboard has nothing for them,
// so land on their tenants' posture. The role counts only while Grip is enabled.
if (!$isAdmin && getAppConfig('grip_enabled', '0') === '1') {
    $_ugs = array_map('strtolower', (array)$acl->getUserGroups((int)$user['id']));
    if ($_ugs === ['posture_management']) {
        header('Location: shadow-saas-posture.php');
        exit;
    }
}

// Figure out which modules to show based on permissions. It's like a feature flag system
// but built on ACL groups because we're fancy like that.
$showOnboarding = hasPermission('onboarding.create') ||
                  hasPermission('onboarding.read') ||
                  hasPermission('onboarding.read_own') ||
                  hasPermission('onboarding.read_assigned') ||
                  hasGroup('stakeholder') || hasGroup(['procurement', 'legal']);

$showFairModule = (hasPermission('analysis.create') ||
                  hasPermission('analysis.read') ||
                  $isCyberTPRM ||
                  $isAdmin) && !$isStakeholderOnly && !$isProcurementOnly && !$isAuditor;

$showSRSModule = ($isCyberTPRM || $isAdmin || $isAuditor) && !$isStakeholderOnly;

// ============================================================================
// DATA ASSEMBLY -- Let the DashboardData service do the heavy lifting.
// All those inline queries have been promoted to a proper class where they
// can be tested, reused, and generally not clutter up this file.
// ============================================================================
$db = Database::getInstance();
$dashboardData = new DashboardData($db);

// SRS Stats -- security rating numbers for the dashboard cards
$srsStats = ['vendors_with_scores' => 0, 'avg_score' => 0, 'needs_rescore' => 0];
$srsService = null;
$showVendorDomains = false;
$vendorDomainsDisplayName = '';
if ($showSRSModule) {
    try {
        require_once __DIR__ . '/../../classes/SRSService.php';
        $srsService = new SRSService();
        if ($srsService->isAvailable()) {
            $srsStats = $dashboardData->getSRSStats($srsService);
        }
        // Check if Vendor Domains nav item should be shown
        if ($srsService->isVendorDomainsEnabled()) {
            $showVendorDomains = true;
            $srsConfig = $srsService->getScoringConfig();
            $vendorDomainsDisplayName = ($srsConfig['display_name'] ?? 'UpGuard') . ' Vendor Domains';
        }
    } catch (Exception $e) {
        // SRS tables may not exist yet -- no biggie, we'll survive without the stats
    }
}

// Handle snooze POST before loading items. Only admins and Cyber TPRM manage the to-do list (as on cyber-todo.php);
// anyone else (auditors included) is sent back with nothing written.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['snooze_todo'])) {
    $security = Security::getInstance();
    if (($isAdmin || $isCyberTPRM) && $security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $snoozeDays = intval($_POST['snooze_days'] ?? 0);
        if (in_array($snoozeDays, [5, 10, 30])) {
            $dbSnooze = Database::getInstance();
            // Auto-create table if it doesn't exist
            $dbSnooze->query("CREATE TABLE IF NOT EXISTS cyber_todo_snoozes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                todo_type VARCHAR(50) NOT NULL,
                reference_type VARCHAR(50) NOT NULL,
                reference_id INT UNSIGNED NOT NULL,
                snoozed_until DATETIME NOT NULL,
                snoozed_by INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY idx_unique_snooze (todo_type, reference_type, reference_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $snoozedUntil = date('Y-m-d H:i:s', strtotime("+{$snoozeDays} days"));
            $dbSnooze->query(
                "INSERT INTO cyber_todo_snoozes (todo_type, reference_type, reference_id, snoozed_until, snoozed_by)
                 VALUES (:todo_type, :ref_type, :ref_id, :until, :user_id)
                 ON DUPLICATE KEY UPDATE snoozed_until = VALUES(snoozed_until), snoozed_by = VALUES(snoozed_by)",
                [
                    ':todo_type' => $_POST['todo_type'] ?? '',
                    ':ref_type' => $_POST['reference_type'] ?? '',
                    ':ref_id' => intval($_POST['reference_id'] ?? 0),
                    ':until' => $snoozedUntil,
                    ':user_id' => $user['id'],
                ]
            );
        }
    }
    header('Location: index.php');
    exit;
}

// Cyber To-Do items -- the "stuff keeping the security team up at night" widget
$cyberTodoItems = $showSRSModule ? $dashboardData->getCyberTodoItems($srsService) : [];

// Filter out items whose cases have been fully closed in the Cyber To-Do system
if (!empty($cyberTodoItems)) {
    try {
        $closedRefs = [];
        $dbTodo = Database::getInstance();
        // Find vendor_onboarding_requests IDs where ALL activities are closed (none open/in_progress)
        $closedVendors = $dbTodo->fetchAll(
            "SELECT DISTINCT reference_id FROM cyber_todo_activities
             WHERE reference_type = 'vendor_onboarding_requests'
               AND status = 'closed'
               AND reference_id NOT IN (
                   SELECT reference_id FROM cyber_todo_activities
                   WHERE reference_type = 'vendor_onboarding_requests' AND status IN ('open','in_progress')
               )"
        );
        foreach ($closedVendors as $row) {
            $closedRefs['vendor_onboarding_requests:' . $row['reference_id']] = true;
        }
        // Same for vendor_assessments
        $closedAssessments = $dbTodo->fetchAll(
            "SELECT DISTINCT reference_id FROM cyber_todo_activities
             WHERE reference_type = 'vendor_assessments'
               AND status = 'closed'
               AND reference_id NOT IN (
                   SELECT reference_id FROM cyber_todo_activities
                   WHERE reference_type = 'vendor_assessments' AND status IN ('open','in_progress')
               )"
        );
        foreach ($closedAssessments as $row) {
            $closedRefs['vendor_assessments:' . $row['reference_id']] = true;
        }
        if (!empty($closedRefs)) {
            $cyberTodoItems = array_values(array_filter($cyberTodoItems, function($item) use ($closedRefs) {
                // Extract reference ID from the link URL
                if (preg_match('/[?&]id=(\d+)/', $item['link'] ?? '', $m)) {
                    $refId = $m[1];
                    $refType = (strpos($item['link'], 'vendor-assessment-view') !== false)
                        ? 'vendor_assessments' : 'vendor_onboarding_requests';
                    return !isset($closedRefs[$refType . ':' . $refId]);
                }
                return true;
            }));
        }
    } catch (Exception $e) {
        // Non-fatal — show unfiltered items
    }

    // Filter out snoozed items
    try {
        $dbSnooze = Database::getInstance();
        $snoozedRefs = [];
        $snoozedRows = $dbSnooze->fetchAll(
            "SELECT todo_type, reference_type, reference_id FROM cyber_todo_snoozes WHERE snoozed_until > NOW()"
        );
        foreach ($snoozedRows as $row) {
            $snoozedRefs[$row['todo_type'] . ':' . $row['reference_type'] . ':' . $row['reference_id']] = true;
        }
        if (!empty($snoozedRefs)) {
            $cyberTodoItems = array_values(array_filter($cyberTodoItems, function($item) use ($snoozedRefs) {
                $key = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
                return !isset($snoozedRefs[$key]);
            }));
        }
    } catch (Exception $e) {
        // Table may not exist yet — no biggie
    }
}

// Annual review countdown -- vendors due within 30 days or already overdue.
// Because nothing says "compliance" like a big scary number on the dashboard.
$annualReviewCount = 0;
if ($showOnboarding || $isCyberTPRM || $isAdmin || $isAuditor) {
    $canReadAll = hasPermission('annual_review.read');
    $canReadAssigned = hasPermission('annual_review.read_assigned');
    $annualReviewCount = $dashboardData->getAnnualReviewCount($user, $canReadAll, $canReadAssigned);
}

// Request counts for sidebar badges -- everyone loves badge counters.
// They're like unread emails but for vendor risk management.
$pendingRequestCount = 0;
$draftRequestCount = 0;
$approvedVendorCount = 0;
$vendorTaskCount = 0;
$totalVendorCount = 0;
if ($showOnboarding) {
    $counts = $dashboardData->getRequestCounts($user['id']);
    $pendingRequestCount = $counts['pending'];
    $draftRequestCount = $counts['drafts'];
    $approvedVendorCount = $counts['approved'];
    $totalVendorCount = $pendingRequestCount + $draftRequestCount + $approvedVendorCount;

    // Also count vendors assigned to this user (not just created by them)
    if ($isStakeholderOnly && $totalVendorCount === 0) {
        try {
            $db = Database::getInstance();
            $assignedCount = $db->fetchOne(
                "SELECT COUNT(DISTINCT s.request_id) as count FROM vendor_onboarding_stakeholders s
                 INNER JOIN vendor_onboarding_requests r ON s.request_id = r.id
                 WHERE s.user_id = :uid",
                [':uid' => $user['id']]
            );
            $totalVendorCount = intval($assignedCount['count'] ?? 0);
        } catch (\Exception $e) {
            // Table may not exist yet
        }
    }

    $canReadAll = hasPermission('onboarding.read') || hasGroup('administrator') || hasGroup('cyber_tprm');
    $canReadOwn = hasPermission('onboarding.read_own') || hasGroup('stakeholder') || hasGroup(['procurement', 'legal']);
    $canReadAssigned = hasPermission('onboarding.read_assigned') || hasGroup('stakeholder');
    $vendorTaskCount = $dashboardData->getVendorTaskCount($user['id'], $canReadAll, $canReadOwn, $canReadAssigned);
}

// Shadow SaaS requests (FairTPRM request method): the dashboard card shows
// while any request is open (waiting on the user, or submitted for review).
$ssRequestCounts = ['awaiting_review' => 0, 'awaiting_response' => 0, 'total' => 0];
if ($isAdmin || $isCyberTPRM || $isAuditor) {
    try {
        require_once __DIR__ . '/../../classes/ShadowSaasRequestService.php';
        $ssRequestCounts = (new ShadowSaasRequestService())->counts();
    } catch (Throwable $e) {}
}

// Dashboard modules: the user's Profile selection (or every module they may
// see, when they never saved one). Each card / section below shows only when
// its key is in here; dashboardAccessibleModules() holds the access rules.
$dashModules = dashboardSelectedModules();
$dashShow = fn(string $k): bool => in_array($k, $dashModules, true);

// Posture Management card (Grip SSPM): every tenant for admin / cyber_tprm /
// auditor, the granted tenants for posture.view users. Hidden without Grip,
// without posture access, or with no posture checks in scope.
$postureCard = null;
$postureCanApprove = false;
if ($dashShow('posture_management')) {
    try {
        require_once __DIR__ . '/../../classes/GripService.php';
        $_pmGrip = new GripService();
        $_pmScope = $_pmGrip->postureScopeForCurrentUser();
        if ($_pmScope !== false) {
            $postureCard = $_pmGrip->postureDashboardSummary($_pmScope);
            $postureCanApprove = $isAdmin || $isCyberTPRM || hasPermission(GripService::PERM_WAIVER_APPROVE);
        }
    } catch (Throwable $e) {
        error_log('Posture dashboard card failed: ' . $e->getMessage());
    }
}

// Expiring contracts count for the Procurement sidebar badge
$expiringContractsCount = 0;
if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor) {
    $expiringContractsCount = $dashboardData->getExpiringContractsCount();
}

// Stakeholder-specific annual review count -- simplified view for
// folks who only have the stakeholder hat on. They see their vendors, not the whole enchilada.
$stakeholderAnnualReviewCount = 0;
if ($isStakeholderOnly && (hasPermission('annual_review.read_assigned') || hasGroup('stakeholder'))) {
    $stakeholderAnnualReviewCount = $dashboardData->getStakeholderAnnualReviewCount($user['id']);
}

// Case management counts for sidebar
$openCasesCount = 0;
$closedCasesCount = 0;
$assignedToMeCasesCount = 0;
try {
    $db = Database::getInstance();
    if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor) {
        // Admin/procurement/cyber_tprm/auditor see all cases
        $openCasesCount = intval($db->fetchOne(
            "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)"
        )['c'] ?? 0);
        $closedCasesCount = intval($db->fetchOne(
            "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND status='closed' AND (parent_id IS NULL OR parent_id = 0)"
        )['c'] ?? 0);
    } elseif ($isStakeholderOnly) {
        // Stakeholders see cases for their assigned vendors
        $stakeholderVendorIds = $db->fetchAll(
            "SELECT request_id FROM vendor_onboarding_stakeholders WHERE user_id = :uid",
            [':uid' => $user['id']]
        );
        if (!empty($stakeholderVendorIds)) {
            $ids = array_column($stakeholderVendorIds, 'request_id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $openCasesCount = intval($db->fetchOne(
                "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND reference_id IN ($placeholders) AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)", $ids
            )['c'] ?? 0);
            $closedCasesCount = intval($db->fetchOne(
                "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND reference_id IN ($placeholders) AND status='closed' AND (parent_id IS NULL OR parent_id = 0)", $ids
            )['c'] ?? 0);
        }
    }
    // Assigned to me count (for all roles)
    $assignedToMeCasesCount = intval($db->fetchOne(
        "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND assigned_to = :uid AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)",
        [':uid' => $user['id']]
    )['c'] ?? 0);
} catch (Exception $e) {}

// Expiring contract count for sidebar (from vendor_documents directly)
$expiringContractCasesCount = 0;
try {
    if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor) {
        $expiringContractCasesCount = intval($db->fetchOne(
            "SELECT COUNT(*) as c FROM vendor_documents
             WHERE document_type = 'contract' AND is_active = 1
               AND contract_expiration_date IS NOT NULL
               AND contract_expiration_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
        )['c'] ?? 0);
    }
} catch (Exception $e) {}

$csrfToken = Security::getInstance()->generateCSRFToken();
