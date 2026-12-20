<?php
// includes/sidebar_nav.php: Role checks, module visibility and badge counts for the sidebar, loaded once per request.
// Included in place; runs in the page's scope.
if (!isset($currentPage)) $currentPage = '';
require_once __DIR__ . '/../nav-settings.php';

// Get core instances if not already set
if (!isset($auth)) $auth = Auth::getInstance();
if (!isset($user)) $user = $auth->getUser();
if (!isset($theme)) $theme = getUserTheme();
if (!isset($acl)) $acl = ACL::getInstance();
$db = Database::getInstance();

// Role checks
if (!isset($isAdmin)) $isAdmin = (Session::getInstance()->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator'));
if (!isset($isProcurement)) $isProcurement = hasGroup(['procurement', 'legal']);
if (!isset($isCyberTPRM)) $isCyberTPRM = hasGroup('cyber_tprm');
if (!isset($isAuditor)) $isAuditor = hasGroup('auditor');
if (!isset($isCyberGRC)) $isCyberGRC = hasGroup('cyber_grc');
if (!isset($isStakeholderOnly)) {
    $isStakeholderGroup = hasGroup('stakeholder');
    $isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor && !$isCyberGRC;
}
if (!isset($isProcurementOnly)) {
    $isProcurementOnly = $isProcurement && !$isAdmin && !$isCyberTPRM;
}
// GRC module visibility
if (!isset($showGRCModule)) {
    $showGRCModule = $isCyberGRC || $isAdmin || $isAuditor;
}

// Module visibility
if (!isset($showOnboarding)) {
    $showOnboarding = hasPermission('onboarding.create') ||
                      hasPermission('onboarding.read') ||
                      hasPermission('onboarding.read_own') ||
                      hasPermission('onboarding.read_assigned') ||
                      hasGroup('stakeholder') || hasGroup(['procurement', 'legal']);
}
if (!isset($showFairModule)) {
    $showFairModule = (hasPermission('analysis.create') ||
                      hasPermission('analysis.read') ||
                      $isCyberTPRM ||
                      $isAdmin) && !$isStakeholderOnly && !$isProcurementOnly && !$isAuditor;
}
if (!isset($showSRSModule)) {
    $showSRSModule = ($isCyberTPRM || $isAdmin || $isAuditor) && !$isStakeholderOnly;
}

// SRS / Vendor Domains config
if (!isset($showVendorDomains)) {
    $showVendorDomains = false;
    $vendorDomainsDisplayName = '';
    if ($showSRSModule) {
        try {
            if (!class_exists('SRSService')) {
                require_once __DIR__ . '/../classes/SRSService.php';
            }
            $_sidebarSrs = new SRSService();
            if ($_sidebarSrs->isVendorDomainsEnabled()) {
                $showVendorDomains = true;
                $_srsConfig = $_sidebarSrs->getScoringConfig();
                $vendorDomainsDisplayName = ($_srsConfig['display_name'] ?? 'UpGuard') . ' Vendor Domains';
            }
        } catch (Exception $e) {}
    }
}
if (!isset($vendorDomainsDisplayName)) $vendorDomainsDisplayName = '';

// Badge counts -- compute only if not already set
if (!isset($_sidebarDataLoaded)) {
    $_sidebarDataLoaded = true;
    $dashboardData = new DashboardData($db);

    // SRS stats for badge
    if (!isset($srsStats)) {
        $srsStats = ['vendors_with_scores' => 0, 'avg_score' => 0, 'needs_rescore' => 0];
        if ($showSRSModule) {
            try {
                if (!class_exists('SRSService')) require_once __DIR__ . '/../classes/SRSService.php';
                $_srs = isset($_sidebarSrs) ? $_sidebarSrs : new SRSService();
                if ($_srs->isAvailable()) {
                    $srsStats = $dashboardData->getSRSStats($_srs);
                }
            } catch (Exception $e) {}
        }
    }

    // Cyber todo count
    if (!isset($cyberTodoItems)) {
        $cyberTodoItems = [];
        if ($showSRSModule) {
            try {
                if (!class_exists('SRSService')) require_once __DIR__ . '/../classes/SRSService.php';
                $_srs = isset($_sidebarSrs) ? $_sidebarSrs : new SRSService();
                $cyberTodoItems = $dashboardData->getCyberTodoItems($_srs);
            } catch (Exception $e) {}
        }
    }

    // Annual review count
    if (!isset($annualReviewCount)) {
        $annualReviewCount = 0;
        if ($showOnboarding || $isCyberTPRM || $isAdmin) {
            $canReadAll = hasPermission('annual_review.read');
            $canReadAssigned = hasPermission('annual_review.read_assigned');
            $annualReviewCount = $dashboardData->getAnnualReviewCount($user, $canReadAll, $canReadAssigned);
        }
    }

    // Stakeholder annual review count
    if (!isset($stakeholderAnnualReviewCount)) {
        $stakeholderAnnualReviewCount = 0;
        if ($isStakeholderOnly && (hasPermission('annual_review.read_assigned') || hasGroup('stakeholder'))) {
            $stakeholderAnnualReviewCount = $dashboardData->getStakeholderAnnualReviewCount($user['id']);
        }
    }

    // Request counts (for stakeholder badges)
    if (!isset($pendingRequestCount)) {
        $pendingRequestCount = 0;
        $vendorTaskCount = 0;
        if ($showOnboarding) {
            $counts = $dashboardData->getRequestCounts($user['id']);
            $pendingRequestCount = $counts['pending'];
            $canReadAll = hasPermission('onboarding.read') || hasGroup('administrator') || hasGroup('cyber_tprm');
            $canReadOwn = hasPermission('onboarding.read_own') || hasGroup('stakeholder') || hasGroup(['procurement', 'legal']);
            $canReadAssigned = hasPermission('onboarding.read_assigned') || hasGroup('stakeholder');
            $vendorTaskCount = $dashboardData->getVendorTaskCount($user['id'], $canReadAll, $canReadOwn, $canReadAssigned);
        }
    }
    if (!isset($vendorTaskCount)) $vendorTaskCount = 0;

    // Expiring contracts count
    if (!isset($expiringContractsCount)) {
        $expiringContractsCount = 0;
        if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor) {
            $expiringContractsCount = $dashboardData->getExpiringContractsCount();
        }
    }

    // Cyber-todo assigned-to-me count
    if (!isset($cyberTodoAssignedCount)) {
        $cyberTodoAssignedCount = 0;
        if ($isCyberTPRM || $isAdmin || $isAuditor) {
            try {
                $cyberTodoAssignedCount = intval($db->fetchOne(
                    "SELECT COUNT(DISTINCT CONCAT(a.reference_type, ':', a.reference_id)) as c
                     FROM cyber_todo_activities a
                     WHERE a.assigned_to = :uid AND a.status IN ('open','in_progress')",
                    [':uid' => $user['id']]
                )['c'] ?? 0);
            } catch (Exception $e) {}
        }
    }

    // Case management counts
    if (!isset($openCasesCount)) {
        $openCasesCount = 0;
        $closedCasesCount = 0;
        $assignedToMeCasesCount = 0;
        try {
            if ($isAdmin || $isProcurement || $isCyberTPRM) {
                $openCasesCount = intval($db->fetchOne(
                    "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)"
                )['c'] ?? 0);
                $closedCasesCount = intval($db->fetchOne(
                    "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND status='closed' AND (parent_id IS NULL OR parent_id = 0)"
                )['c'] ?? 0);
            } elseif ($isStakeholderOnly) {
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
            $assignedToMeCasesCount = intval($db->fetchOne(
                "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND assigned_to = :uid AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)",
                [':uid' => $user['id']]
            )['c'] ?? 0);
        } catch (Exception $e) {}
    }
    if (!isset($closedCasesCount)) $closedCasesCount = 0;
    if (!isset($assignedToMeCasesCount)) $assignedToMeCasesCount = 0;

    // Shadow SaaS pending count
    if (!isset($shadowSaasCount)) {
        $shadowSaasCount = 0;
        if ($isAdmin || $isCyberTPRM || $isAuditor) {
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as cnt FROM shadow_saas WHERE status = 'pending'");
                $shadowSaasCount = (int)($r['cnt'] ?? 0);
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
                } catch (Exception $e2) {}
            }
        }
    }

    // Shadow SaaS requests: submitted forms awaiting review (the Requests bubble),
    // and whether the Requests entry shows at all (FairTPRM method, or history).
    if (!isset($shadowSaasRequestCount)) {
        $shadowSaasRequestCount = 0;
        $shadowSaasRequestsNav = false;
        if ($isAdmin || $isCyberTPRM || $isAuditor) {
            try {
                require_once __DIR__ . '/../classes/ShadowSaasRequestService.php';
                $_ssrCounts = (new ShadowSaasRequestService($db))->counts();
                $shadowSaasRequestCount = $_ssrCounts['awaiting_review'];
                $shadowSaasRequestsNav = ShadowSaasRequestService::usesFairTprm() || $_ssrCounts['total'] > 0;
            } catch (Throwable $e) {}
        }
    }
    if (!isset($shadowSaasRequestsNav)) $shadowSaasRequestsNav = false;

    // Breach alert count
    if (!isset($breachAlertCount)) {
        $breachAlertCount = 0;
        if ($isAdmin || $isCyberTPRM || $isAuditor) {
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as cnt FROM cyber_breach_alerts WHERE status = 'new'");
                $breachAlertCount = (int)($r['cnt'] ?? 0);
            } catch (Exception $e) {}
        }
    }

    // GRC task count for current user
    if (!isset($grcMyTaskCount)) {
        $grcMyTaskCount = 0;
        try {
            $r = $db->fetchOne(
                "SELECT COUNT(*) as c FROM grc_assessment_tasks WHERE assigned_to = :uid AND status IN ('open', 'in_progress')",
                [':uid' => $user['id']]
            );
            $grcMyTaskCount = (int)($r['c'] ?? 0);
        } catch (Exception $e) {}
    }

    // GRC counts
    if (!isset($grcOpenFindings)) {
        $grcOpenFindings = 0;
        $grcPoliciesDueReview = 0;
        $grcEvidenceExpiring = 0;
        $grcMonitorsFailing = 0;
        if ($showGRCModule) {
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as c FROM grc_audit_findings WHERE status IN ('open', 'in_remediation')");
                $grcOpenFindings = (int)($r['c'] ?? 0);
            } catch (Exception $e) {}
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as c FROM grc_policies WHERE is_active = 1 AND next_review_date IS NOT NULL AND next_review_date <= CURDATE()");
                $grcPoliciesDueReview = (int)($r['c'] ?? 0);
            } catch (Exception $e) {}
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as c FROM grc_evidence WHERE status = 'current' AND valid_until IS NOT NULL AND valid_until BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)");
                $grcEvidenceExpiring = (int)($r['c'] ?? 0);
            } catch (Exception $e) {}
            try {
                $r = $db->fetchOne("SELECT COUNT(*) as c FROM grc_continuous_monitors WHERE is_enabled = 1 AND last_result IN ('fail', 'error')");
                $grcMonitorsFailing = (int)($r['c'] ?? 0);
            } catch (Exception $e) {}
        }
    }

    // GRC gap count (non-conforming/partial responses from the latest active assessment)
    if (!isset($grcGapCount)) {
        $grcGapCount = 0;
        if ($showGRCModule) {
            try {
                $latestAssessment = $db->fetchOne("SELECT id FROM grc_assessments WHERE status = 'active' ORDER BY created_at DESC LIMIT 1");
                if ($latestAssessment) {
                    $r = $db->fetchOne(
                        "SELECT COUNT(*) as c FROM grc_assessment_responses WHERE assessment_id = :aid AND conformity_status IN ('non_conforming', 'partial')",
                        [':aid' => $latestAssessment['id']]
                    );
                    $grcGapCount = (int)($r['c'] ?? 0);
                }
            } catch (Exception $e) {}
        }
    }

    // Expiring contract cases count
    if (!isset($expiringContractCasesCount)) {
        $expiringContractCasesCount = 0;
        try {
            if ($isAdmin || $isProcurement || $isCyberTPRM) {
                $expiringContractCasesCount = intval($db->fetchOne(
                    "SELECT COUNT(*) as c FROM vendor_documents
                     WHERE document_type = 'contract' AND is_active = 1
                       AND contract_expiration_date IS NOT NULL
                       AND contract_expiration_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)"
                )['c'] ?? 0);
            }
        } catch (Exception $e) {}
    }
}

// Helper to check active state
$_isActive = function($page) use ($currentPage) {
    if (is_array($page)) return in_array($currentPage, $page);
    return $currentPage === $page;
};
