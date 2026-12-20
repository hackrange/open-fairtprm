<?php
// vendor-onboarding-list.php: Counts, cases, expiring contracts, and the contract case helper. Included in place; runs
// in the page's scope.
// Generate CSRF token AFTER all POST handlers so validation works correctly
$csrfToken = $security->generateCSRFToken();

// Calculate task count for the "Vendor Tasks" tab badge in the sidebar
$taskCount = 0;
$showOnboarding = $canReadAll || $canReadOwn || $canReadAssigned;
if ($showOnboarding) {
    $taskCountParams = [];
    $taskCountWhere = [];

    // Same permission pattern -- filter assessments based on what the user can see
    if ($canReadAll) {
        // Can see all assessments -- no filter
    } elseif ($canReadOwn && $canReadAssigned) {
        $taskCountWhere[] = "(va.created_by = :tc_user_id OR EXISTS (
            SELECT 1 FROM vendor_onboarding_stakeholders s
            WHERE s.request_id = va.vendor_request_id AND s.user_id = :tc_user_id2
        ))";
        $taskCountParams[':tc_user_id'] = $user['id'];
        $taskCountParams[':tc_user_id2'] = $user['id'];
    } elseif ($canReadOwn) {
        $taskCountWhere[] = "va.created_by = :tc_user_id";
        $taskCountParams[':tc_user_id'] = $user['id'];
    } elseif ($canReadAssigned) {
        $taskCountWhere[] = "EXISTS (
            SELECT 1 FROM vendor_onboarding_stakeholders s
            INNER JOIN vendor_onboarding_requests vor ON s.request_id = vor.id
            WHERE va.vendor_request_id = vor.id AND s.user_id = :tc_user_id
        )";
        $taskCountParams[':tc_user_id'] = $user['id'];
    }

    $taskCountWhereClause = !empty($taskCountWhere) ? 'WHERE ' . implode(' AND ', $taskCountWhere) : '';

    $taskCountQuery = "SELECT COUNT(*) as count FROM vendor_assessments va {$taskCountWhereClause}";
    try {
        $taskCountResult = $db->fetchOne($taskCountQuery, $taskCountParams);
        $taskCount = $taskCountResult['count'] ?? 0;
    } catch (Exception $e) {
        error_log('Task count error: ' . $e->getMessage());
    }
}

// Case management counts for sidebar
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
    // Assigned to me count (for all roles)
    $assignedToMeCasesCount = intval($db->fetchOne(
        "SELECT COUNT(*) as c FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests' AND assigned_to = :uid AND status IN ('open','in_progress') AND (parent_id IS NULL OR parent_id = 0)",
        [':uid' => $user['id']]
    )['c'] ?? 0);
} catch (Exception $e) {}

// Expiring contract count (from vendor_documents directly — no cron dependency)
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

// Current view mode
$currentView = isset($_GET['view']) ? $_GET['view'] : '';

// Fetch cases for case views
$casesList = [];
if (in_array($currentView, ['open_cases', 'closed_cases', 'assigned_to_me'])) {
    try {
        if ($currentView === 'assigned_to_me') {
            // Assigned to me - direct query by assigned_to
            $casesList = $db->fetchAll(
                "SELECT a.*, u.full_name as created_by_name, au.full_name as assigned_to_name,
                        v.vendor_name, v.id as vendor_id
                 FROM cyber_todo_activities a
                 LEFT JOIN users u ON a.created_by = u.id
                 LEFT JOIN users au ON a.assigned_to = au.id
                 LEFT JOIN vendor_onboarding_requests v ON a.reference_id = v.id
                 WHERE a.reference_type = 'vendor_onboarding_requests'
                   AND a.assigned_to = :uid
                   AND a.status IN ('open','in_progress')
                   AND (a.parent_id IS NULL OR a.parent_id = 0)
                 ORDER BY a.due_date ASC, a.created_at DESC",
                [':uid' => $user['id']]
            );
        } else {
            $caseVendorIds = [];
            if ($isStakeholderOnly) {
                $svRows = $db->fetchAll(
                    "SELECT request_id FROM vendor_onboarding_stakeholders WHERE user_id = :uid",
                    [':uid' => $user['id']]
                );
                $caseVendorIds = array_column($svRows, 'request_id');
            } elseif ($canReadAll) {
                // Admin/cyber_tprm/procurement - get all vendor IDs with cases
                $allRows = $db->fetchAll("SELECT DISTINCT reference_id FROM cyber_todo_activities WHERE reference_type='vendor_onboarding_requests'");
                $caseVendorIds = array_column($allRows, 'reference_id');
            }

            if (!empty($caseVendorIds)) {
                $placeholders = implode(',', array_fill(0, count($caseVendorIds), '?'));
                $statusCondition = $currentView === 'open_cases' ? "AND a.status IN ('open','in_progress')" : "AND a.status = 'closed'";
                $casesList = $db->fetchAll(
                    "SELECT a.*, u.full_name as created_by_name, au.full_name as assigned_to_name,
                            v.vendor_name, v.id as vendor_id
                     FROM cyber_todo_activities a
                     LEFT JOIN users u ON a.created_by = u.id
                     LEFT JOIN users au ON a.assigned_to = au.id
                     LEFT JOIN vendor_onboarding_requests v ON a.reference_id = v.id
                     WHERE a.reference_type = 'vendor_onboarding_requests'
                       AND a.reference_id IN ($placeholders)
                       AND (a.parent_id IS NULL OR a.parent_id = 0)
                       $statusCondition
                     ORDER BY a.due_date ASC, a.created_at DESC",
                    $caseVendorIds
                );
            }
        }
    } catch (Exception $e) {
        error_log('Cases list error: ' . $e->getMessage());
    }
}

// Fetch expiring contracts from vendor_documents, LEFT JOIN any existing cases
$expiringContractCases = [];
if ($currentView === 'expiring_contracts' && ($isAdmin || $isProcurement || $isCyberTPRM)) {
    try {
        $expiringContractCases = $db->fetchAll(
            "SELECT vd.id as document_id, vd.contract_name, vd.contract_type,
                    vd.contract_expiration_date, vd.vendor_request_id,
                    r.vendor_name, r.id as vendor_id,
                    DATEDIFF(vd.contract_expiration_date, CURDATE()) as days_until_expiry,
                    a.id as case_id, a.status as case_status, a.assigned_to,
                    au.full_name as assigned_to_name, au.email as assigned_to_email
             FROM vendor_documents vd
             JOIN vendor_onboarding_requests r ON vd.vendor_request_id = r.id
             LEFT JOIN cyber_todo_activities a ON a.todo_type = 'contract_expiry'
                 AND a.reference_type = 'vendor_onboarding_requests'
                 AND a.reference_id = vd.vendor_request_id
                 AND (a.parent_id IS NULL OR a.parent_id = 0)
                 AND a.metadata LIKE CONCAT('%\"document_id\":', vd.id, '%')
             LEFT JOIN users au ON a.assigned_to = au.id
             WHERE vd.document_type = 'contract'
               AND vd.is_active = 1
               AND vd.contract_expiration_date IS NOT NULL
               AND vd.contract_expiration_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
             ORDER BY vd.contract_expiration_date ASC"
        );
    } catch (Exception $e) {
        error_log('Expiring contracts list error: ' . $e->getMessage());
    }
}

/**
 * Auto-create a cyber_todo_activities case for a contract document if none exists.
 * Returns the case ID (existing or newly created).
 */
function _ensureContractCase($db, int $documentId, $auth = null, $userId = 0): int {
    $doc = $db->fetchOne(
        "SELECT vd.id, vd.contract_name, vd.contract_type, vd.contract_expiration_date,
                vd.vendor_request_id, r.vendor_name
         FROM vendor_documents vd
         JOIN vendor_onboarding_requests r ON vd.vendor_request_id = r.id
         WHERE vd.id = :id",
        [':id' => $documentId]
    );
    if (!$doc) throw new Exception('Contract document not found');

    // Check for existing case
    $existing = $db->fetchOne(
        "SELECT id FROM cyber_todo_activities
         WHERE todo_type = 'contract_expiry'
           AND reference_type = 'vendor_onboarding_requests'
           AND reference_id = :ref_id
           AND (parent_id IS NULL OR parent_id = 0)
           AND metadata LIKE :doc_pattern",
        [':ref_id' => $doc['vendor_request_id'], ':doc_pattern' => '%"document_id":' . $documentId . '%']
    );
    if ($existing) return (int)$existing['id'];

    $contractName = $doc['contract_name'] ?: 'Unnamed Contract';
    $daysUntil = (int)floor((strtotime($doc['contract_expiration_date']) - time()) / 86400);
    $title = $daysUntil < 0 ? "Contract Expired: {$contractName}" : "Contract Expiring: {$contractName}";

    $newId = $db->insert('cyber_todo_activities', [
        'todo_type' => 'contract_expiry',
        'reference_type' => 'vendor_onboarding_requests',
        'reference_id' => $doc['vendor_request_id'],
        'activity_type' => 'reminder',
        'title' => $title,
        'description' => "Vendor: {$doc['vendor_name']}. Contract: {$contractName}. Type: " . ($doc['contract_type'] ?? 'N/A') . ". Expires: {$doc['contract_expiration_date']}.",
        'metadata' => json_encode([
            'document_id' => $documentId,
            'contract_name' => $contractName,
            'contract_type' => $doc['contract_type'] ?? 'N/A',
            'expiration_date' => $doc['contract_expiration_date'],
        ]),
        'status' => 'open',
        'due_date' => $doc['contract_expiration_date'],
        'created_by' => 0,
    ]);

    // Audit log the case creation
    if ($auth) {
        $auth->audit($userId, 'case_create', 'cyber_todo_activities', (int)$newId, [
            'new' => [
                'todo_type' => 'contract_expiry',
                'title' => $title,
                'vendor_name' => $doc['vendor_name'],
                'contract_name' => $contractName,
                'expiration_date' => $doc['contract_expiration_date'],
            ]
        ]);
    }

    return (int)$newId;
}
