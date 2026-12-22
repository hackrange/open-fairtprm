<?php
// vendor-onboarding-list.php: helpers of the contract-case handlers (actions-procurement.php). Loaded before the
// handlers run: a function declared in a file that is included later does not exist yet when they call it.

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

/** Is this the id of a contract-expiry case (a top-level one)? The handlers on this page work on no other kind. */
function _isContractCase($db, int $caseId): bool {
    return $caseId > 0 && (bool)$db->fetchOne(
        "SELECT id FROM cyber_todo_activities WHERE id = :i AND todo_type = 'contract_expiry' AND (parent_id IS NULL OR parent_id = 0)",
        [':i' => $caseId]);
}

/** May a contract case be assigned to this user? The people the page offers: active, in a role that works on contracts. */
function _contractCaseAssignee($db, int $userId): bool {
    return $userId > 0 && (bool)$db->fetchOne(
        "SELECT u.id FROM users u JOIN user_acl_groups uag ON u.id = uag.user_id JOIN acl_groups ag ON uag.group_id = ag.id
          WHERE u.id = :u AND u.is_active = 1 AND ag.group_name IN ('procurement','legal','administrator','cyber_tprm') LIMIT 1",
        [':u' => $userId]);
}
