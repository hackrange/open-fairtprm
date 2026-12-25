<?php
/**
 * Vendor Document Upload API
 *
 * Handles file uploads for vendor onboarding documents (contracts, certifications,
 * other documents). Files are validated, encrypted with AES-256, and stored as
 * BLOBs in the vendor_documents table. Only admin, procurement, and cyber_tprm
 * users can upload documents.
 */

header('Content-Type: application/json');

require_once '../includes/init.php';

$security = Security::getInstance();

// Method enforcement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Auth check
requireAuth();
$auth = Auth::getInstance();
$session = Session::getInstance();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');

if (!$isAdmin && !$isProcurement && !$isCyberTPRM) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// CSRF check
if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Invalid request']);
    exit;
}

// Required fields
$vendorRequestId = intval($_POST['vendor_request_id'] ?? 0);
$documentType = $_POST['document_type'] ?? '';

if (!$vendorRequestId) {
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Missing vendor request ID']);
    exit;
}

if (!in_array($documentType, ['contract', 'certification', 'other'], true)) {
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Invalid document type']);
    exit;
}

// Procurement and legal users work with contracts only: the same rule as the edit endpoint and the upload form.
if ($isProcurement && !$isAdmin && !$isCyberTPRM && $documentType !== 'contract') {
    http_response_code(403);
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Access denied. Procurement can only upload contract documents.']);
    exit;
}

$db = Database::getInstance();

// Verify the vendor request exists
$vendorRequest = $db->fetchOne(
    "SELECT id FROM vendor_onboarding_requests WHERE id = ?",
    [$vendorRequestId]
);

if (!$vendorRequest) {
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Vendor request not found']);
    exit;
}

// Validate type-specific fields
$contractName = null;
$contractType = null;
$contractCreationDate = null;
$contractExpirationDate = null;
$contractPricing = null;
$certificationType = null;
$certificationExpirationDate = null;
$description = null;

$allowedContractTypes = ['NDA', 'DPA', 'Master Service Agreement', 'Privacy', 'Order Form', 'PO',
                         // also the types an executed CLM contract is filed as
                         'Professional Services Agreement', 'Statement of Work', 'Business Associate Agreement', 'Amendment', 'Renewal', 'License Agreement', 'Other',
                         'Certificate of Insurance'];
$allowedCertTypes = [...require __DIR__ . '/../includes/partials/certification-types.php', 'Other'];

if ($documentType === 'contract') {
    $contractName = trim($_POST['contract_name'] ?? '');
    $contractType = trim($_POST['contract_type'] ?? '');
    $contractCreationDate = trim($_POST['contract_creation_date'] ?? '');
    $contractExpirationDate = trim($_POST['contract_expiration_date'] ?? '');

    if (empty($contractName)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Contract name is required']);
        exit;
    }
    if (!in_array($contractType, $allowedContractTypes, true)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Invalid contract type']);
        exit;
    }
    if (empty($contractCreationDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $contractCreationDate)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Valid creation date is required']);
        exit;
    }
    // Expiration date required only for Master Service Agreement and PO
    if (in_array($contractType, ['Master Service Agreement', 'PO'], true)) {
        if (empty($contractExpirationDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $contractExpirationDate)) {
            echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Valid expiration date is required for this contract type']);
            exit;
        }
    } elseif (!empty($contractExpirationDate) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $contractExpirationDate)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Invalid expiration date format']);
        exit;
    }

    $contractName = $security->cleanInput($contractName);

    // Parse contract pricing for Order Form / PO
    if (in_array($contractType, ['Order Form', 'PO'], true) && !empty($_POST['contract_pricing'])) {
        $rawPricing = json_decode($_POST['contract_pricing'], true);
        if (is_array($rawPricing)) {
            $cleanPricing = [];
            $textFields = ['contractId', 'renewalNoticeWindow', 'terminationRights'];
            $selectFields = ['renewalType' => ['Auto-Renew', 'Manual', 'Evergreen'],
                             'billingFrequency' => ['Monthly', 'Quarterly', 'Annually'],
                             'renewalUplift' => ['Y', 'N']];
            $numericFields = ['annualFee', 'unitPrice', 'overagePrice', 'oneTimeFees', 'priceIncreaseCap'];

            foreach ($textFields as $f) {
                if (!empty($rawPricing[$f])) {
                    $cleanPricing[$f] = $security->cleanInput(trim($rawPricing[$f]));
                }
            }
            // A link is kept only when it is a web address: FILTER_VALIDATE_URL alone accepts any scheme.
            if (!empty($rawPricing['systemOfRecordLink']) && is_string($rawPricing['systemOfRecordLink'])
                && filter_var($rawPricing['systemOfRecordLink'], FILTER_VALIDATE_URL)
                && preg_match('#^https?://#i', $rawPricing['systemOfRecordLink'])) {
                $cleanPricing['systemOfRecordLink'] = $rawPricing['systemOfRecordLink'];
            }
            foreach ($selectFields as $f => $allowed) {
                if (!empty($rawPricing[$f]) && in_array($rawPricing[$f], $allowed, true)) {
                    $cleanPricing[$f] = $rawPricing[$f];
                }
            }
            foreach ($numericFields as $f) {
                if (isset($rawPricing[$f]) && $rawPricing[$f] !== '' && is_numeric($rawPricing[$f]) && floatval($rawPricing[$f]) >= 0) {
                    $cleanPricing[$f] = floatval($rawPricing[$f]);
                }
            }
            if (isset($rawPricing['includedUnits']) && $rawPricing['includedUnits'] !== '' && is_numeric($rawPricing['includedUnits']) && intval($rawPricing['includedUnits']) >= 0) {
                $cleanPricing['includedUnits'] = intval($rawPricing['includedUnits']);
            }
            if (!empty($cleanPricing)) {
                $contractPricing = json_encode($cleanPricing);
            }
        }
    }
} elseif ($documentType === 'certification') {
    $certificationType = trim($_POST['certification_type'] ?? '');
    if (!in_array($certificationType, $allowedCertTypes, true)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Invalid certification type']);
        exit;
    }
    $certificationExpirationDate = trim($_POST['certification_expiration_date'] ?? '');
    if (empty($certificationExpirationDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $certificationExpirationDate)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Valid certification expiration date is required']);
        exit;
    }
    $certificationValidFrom = trim((string)($_POST['certification_valid_from'] ?? ''));
    if ($certificationValidFrom !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $certificationValidFrom) || $certificationValidFrom > $certificationExpirationDate)) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'The start date must be a date before the expiration date']);
        exit;
    }
} elseif ($documentType === 'other') {
    $description = trim($_POST['description'] ?? '');
    if (!empty($description)) {
        $description = $security->cleanInput($description);
    }
}

// Validate the uploaded file
$uploadService = new FileUploadService();
$result = $uploadService->validate('file', $documentType === 'certification');

if ($result['error']) {
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => $result['error']]);
    exit;
}

try {
    $file = $result['file'];

    // Read and encrypt file contents
    $fileContents = file_get_contents($file['tmp_name']);
    if ($fileContents === false) {
        echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Failed to read uploaded file']);
        exit;
    }

    $encryption = new Encryption();
    $encryptedData = $encryption->encryptRaw($fileContents);

    // Random (version 4) UUID from the system's secure source, so a file link cannot be guessed
    $rnd = random_bytes(16);
    $rnd[6] = chr((ord($rnd[6]) & 0x0f) | 0x40);
    $rnd[8] = chr((ord($rnd[8]) & 0x3f) | 0x80);
    $fileUuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($rnd), 4));

    $user = $auth->getUser();
    $safeFilename = $security->cleanInput(basename($file['name']));

    $docId = $db->insert('vendor_documents', [
        'file_uuid' => $fileUuid,
        'vendor_request_id' => $vendorRequestId,
        'document_type' => $documentType,
        'contract_name' => $contractName,
        'contract_type' => $contractType,
        'contract_creation_date' => $contractCreationDate ?: null,
        'contract_expiration_date' => $contractExpirationDate ?: null,
        'certification_type' => $certificationType,
        'certification_expiration_date' => $certificationExpirationDate ?: null,
        'certification_valid_from' => ($certificationValidFrom ?? '') ?: null,
        'certification_covers_service' => $documentType === 'certification' ? (['1' => 1, '0' => 0][$_POST['certification_covers_service'] ?? ''] ?? null) : null,
        'contract_pricing' => $contractPricing,
        'is_active' => 1,
        'description' => $description,
        'original_filename' => $safeFilename,
        'mime_type' => $file['detected_mime'],
        'file_size' => $file['size'],
        'encrypted_data' => $encryptedData,
        'uploaded_by' => $user['id'],
    ]);

    $auth->audit($user['id'], 'document_upload', 'vendor_documents', $docId, [
        'new' => ['filename' => $safeFilename, 'document_type' => $documentType, 'vendor_request_id' => $vendorRequestId]
    ]);

    if ($contractType === VendorCoiService::DOC_TYPE) {
        try {
            $limits = json_decode((string)($_POST['coi_limits'] ?? ''), true);
            (new VendorCoiService($db))->onDocumentFiled((int)$docId, is_array($limits) ? $limits : [], (int)$user['id']);
        } catch (Throwable $e) {
            error_log('Certificate of insurance record: ' . $e->getMessage()); // the document itself is filed
        }
    }

    echo json_encode([
        'success' => true,
        'document_id' => $docId,
        'csrf_token' => $security->getCSRFToken()
    ]);
} catch (Exception $e) {
    error_log('Vendor document upload error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'csrf_token' => $security->getCSRFToken(), 'message' => 'Failed to save document']);
}
