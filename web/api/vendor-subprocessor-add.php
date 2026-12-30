<?php
/**
 * Vendor Subprocessor Add API
 *
 * Find-or-create a subprocessor entity, then create a mapping to the vendor.
 * Accepts either subprocessor_id (existing) or subprocessor_name (new/lookup).
 */

header('Content-Type: application/json');

require_once '../includes/init.php';

$security = Security::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireAuth();
$auth = Auth::getInstance();
$session = Session::getInstance();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);

if (!$isAdmin && !$isCyberTPRM && !$isProcurement) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$vendorId = intval($_POST['vendor_onboarding_id'] ?? 0);
$subprocessorId = intval($_POST['subprocessor_id'] ?? 0);
$subprocessorName = trim($_POST['subprocessor_name'] ?? '');
$subprocessorDomain = trim($_POST['subprocessor_domain'] ?? '');
$country = trim($_POST['country'] ?? '');
$linkedVendorId = intval($_POST['linked_vendor_id'] ?? 0);
$serviceDescription = trim($_POST['service_description'] ?? '');
$dataShared = trim($_POST['data_shared'] ?? '');

if (!$vendorId) {
    echo json_encode(['success' => false, 'message' => 'Missing vendor ID', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

if (!$subprocessorId && $subprocessorName === '') {
    echo json_encode(['success' => false, 'message' => 'Provide a subprocessor name or select an existing one', 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

// The columns' sizes (text columns hold 65,535 bytes)
$tooLong = mb_strlen(trim($_POST['subprocessor_name'] ?? '')) > 255 ? 'Name: 255 characters at most'
    : (mb_strlen(trim($_POST['subprocessor_domain'] ?? '')) > 255 ? 'Domain: 255 characters at most'
    : (mb_strlen(trim($_POST['country'] ?? '')) > 100 ? 'Country: 100 characters at most'
    : (max(strlen($_POST['service_description'] ?? ''), strlen($_POST['data_shared'] ?? '')) > 65535 ? 'Description: too long' : '')));
if ($tooLong !== '') {
    echo json_encode(['success' => false, 'message' => $tooLong, 'csrf_token' => $security->getCSRFToken()]);
    exit;
}

$db = Database::getInstance();
$user = $auth->getUser();

try {
    // Nobody else adds one while we look, so that the same company is not created twice
    $answer = SubprocessorMatcher::alone($db, function () use ($db, $auth, $user, $security, $vendorId, $subprocessorId, $subprocessorName, $subprocessorDomain, $country, $linkedVendorId, $serviceDescription, $dataShared): array {
    // A linked vendor that was deleted meanwhile is left out
    if ($linkedVendorId && !$db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = ?", [$linkedVendorId])) {
        $linkedVendorId = 0;
    }

    // Find or create the subprocessor entity
    if ($subprocessorId) {
        // Verify it exists
        $existing = $db->fetchOne("SELECT id FROM vendor_subprocessors WHERE id = ?", [$subprocessorId]);
        if (!$existing) {
            return ['success' => false, 'message' => 'Subprocessor not found'];
        }
    } else {
        // The exact name first, then the same domain or the same name in another form ("Acme, Inc." = "Acme")
        $existing = $db->fetchOne(
            "SELECT id FROM vendor_subprocessors WHERE subprocessor_name = ?",
            [$subprocessorName]
        );
        $match = SubprocessorMatcher::load($db);
        $subprocessorId = $existing ? (int)$existing['id'] : $match->find($subprocessorName, $subprocessorDomain);
        // Another name on the same domain can be the same company or another product of it: the user decides.
        if ($subprocessorId && !$existing && !$match->sameName($subprocessorId, $subprocessorName)) {
            return ['success' => false, 'message' => t('fourth-party-risk.fp_same_domain', $match->name($subprocessorId))];
        }
        if (!$subprocessorId) {
            // Create new subprocessor entity
            $insertData = [
                'subprocessor_name' => $subprocessorName,
                'subprocessor_domain' => $subprocessorDomain ?: null,
                'country' => $country ?: null,
                'linked_vendor_id' => $linkedVendorId ?: null,
                'created_by' => $user['id'],
            ];
            $subprocessorId = (int)$db->insert('vendor_subprocessors', $insertData);
        }
    }

    // The name on record, which can be written differently from the one that was typed
    $onRecord = (string)($db->fetchOne("SELECT subprocessor_name n FROM vendor_subprocessors WHERE id = ?", [$subprocessorId])['n'] ?? '');

    // Check if mapping already exists
    $existingMapping = $db->fetchOne(
        "SELECT id FROM vendor_subprocessor_mappings WHERE vendor_onboarding_id = ? AND subprocessor_id = ?",
        [$vendorId, $subprocessorId]
    );
    if ($existingMapping) {
        return ['success' => false, 'message' => 'This subprocessor is already linked to this vendor' . ($onRecord !== $subprocessorName && $subprocessorName !== '' ? ': ' . $onRecord : '')];
    }

    // Create the mapping
    $mappingId = (int)$db->insert('vendor_subprocessor_mappings', [
        'vendor_onboarding_id' => $vendorId,
        'subprocessor_id' => $subprocessorId,
        'service_description' => $serviceDescription ?: null,
        'data_shared' => $dataShared ?: null,
        'added_by' => $user['id'],
    ]);

    $auth->audit($user['id'], 'subprocessor_add', 'vendor_subprocessor_mappings', $mappingId, [
        'new' => ['vendor_id' => $vendorId, 'subprocessor_id' => $subprocessorId, 'subprocessor_name' => $onRecord]
    ]);

    return ['success' => true, 'subprocessor_id' => $subprocessorId];
    });
    echo json_encode($answer + ['csrf_token' => $security->getCSRFToken()]);
} catch (Exception $e) {
    error_log('Vendor subprocessor add error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to add subprocessor', 'csrf_token' => $security->getCSRFToken()]);
}
