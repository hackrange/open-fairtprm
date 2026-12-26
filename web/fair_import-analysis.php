<?php
/**
 * FAIR Bulk Import - The CSV Shoveling Machine
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Got 50 vendors to assess and don't feel like clicking through a form 50 times?
 * This page lets you upload a CSV file and create multiple FAIR analyses in one shot.
 * It'll validate your data, encrypt the sensitive stuff, run the FAIR calculations,
 * and give you a nice little report card showing which rows made it and which ones
 * face-planted. Also includes a template download so you don't have to guess the format.
 */

// Standard app bootstrap -- auth, DB, encryption, the whole gang
require_once 'includes/init.php';
require_once 'includes/FairCalculator.php';
requireFairAccess();
requirePermission("analysis.create");

$auth = Auth::getInstance();
$user = $auth->getUser();
$db = Database::getInstance();
$encryption = new Encryption();
$security = Security::getInstance();

// Grab the user's theme so the page doesn't look like a default Bootstrap nightmare
$theme = getUserTheme($user['id']);

// These will hold any messages we want to show the user after processing
$success = '';
$error = '';
$importResults = []; // Per-row results so the user knows what happened

// ============================================================================
// TEMPLATE DOWNLOAD
// Give the user a nice CSV template with headers and a sample row.
// This way they don't have to reverse-engineer the column order.
// ============================================================================
require __DIR__ . '/includes/pages/fair_import-analysis/template.php';

// ============================================================================
// CSV IMPORT HANDLER
// The main event. User uploads a CSV, we parse it row by row, encrypt the
// sensitive fields, calculate FAIR metrics, and shove it all into the database.
// If something goes wrong on a row, we log the error and keep trucking.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // CSRF check -- standard operating procedure
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = t('fair_import-analysis.invalid_token');
        goto render;
    }

    $file = $_FILES['csv_file'];

    // Basic file validation -- size, type, upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = t('fair_import-analysis.upload_error');
    } elseif ($file['size'] > 10485760) { // 10MB -- if your CSV is bigger than this, we need to talk
        $error = t('fair_import-analysis.file_too_large');
    } elseif (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['csv', 'txt'])) {
        $error = t('fair_import-analysis.invalid_file_type');
    } else {
        // Alright, the file looks legit. Let's crack it open.
        $handle = fopen($file['tmp_name'], 'r');

        if ($handle !== false) {
            // First line is the header row -- we need this to map columns to data
            $headers = fgetcsv($handle, 0, ',', '"', '\\');

            $rowNumber = 1;
            $successCount = 0;
            $errorCount = 0;

            // Wrap everything in a transaction. If something catastrophic happens,
            // we can roll the whole thing back instead of leaving half-baked data.
            $onePerVendor = new FairOnePerVendor($db, $encryption);
            $inFile = []; // analyses this file has written already

            try {
                $onePerVendor->lock();
                $db->beginTransaction();
                // Process each row in the CSV
                while (($data = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                    $rowNumber++;

                    // Skip rows that are completely empty (blank lines happen)
                    if (empty(array_filter($data))) {
                        continue;
                    }

                    try {
                        // Marry the headers with the data so we get nice associative arrays
                        $row = array_combine($headers, $data);

                        // vendor_name is required -- can't assess a vendor with no name
                        if (empty($row['vendor_name'])) {
                            throw new Exception(t('fair_import-analysis.vendor_name_required'));
                        }

                        // One analysis for each vendor: the one it has is updated
                        $vendorHas = $onePerVendor->existing((string)$row['vendor_name'], (string)($row['vendor_domain'] ?? ''));
                        if ($vendorHas && isset($inFile[$vendorHas['id']])) throw new Exception(t('fair_import-analysis.twice_in_file'));
                        if ($vendorHas && !FairAnalysisAccess::mayEdit((int)$vendorHas['user_id'], (int)$user['id'])) throw new Exception(t('fair-analysis.one_exists_not_yours'));

                        // A letter grade; a blank one is taken from the vendor's own scores, never assumed
                        $row['security_score'] = FairCalculator::gradeFor($row['security_score'] ?? null, FairCalculator::vendorIdByName($row['vendor_name']));
                        if ($row['security_score'] === null) {
                            throw new Exception(t('fair_import-analysis.valid_score_required'));
                        }

                        // Another grade than the one on file needs a reason, as on the form
                        $gradeReason = FairCalculator::reasonText($row['grade_reason'] ?? '');
                        $onFile = FairCalculator::gradeReplaced($row['security_score'], FairCalculator::vendorIdByName($row['vendor_name']));
                        if ($gradeReason === '' && $onFile !== null) throw new Exception(t('fair-analysis.grade_reason_required', $onFile, $row['security_score']) . ' (grade_reason)');

                        // An amount that cannot be read for certain is asked for, not guessed
                        foreach (['business_impact', 'vendor_cyber_insurance_coverage'] as $f) {
                            $text = trim((string)($row[$f] ?? ''));
                            if ($text !== '' && ($amount = FairCalculator::plainAmount($text)) === null) {
                                throw new Exception(t('fair_import-analysis.amount_unclear', $f, mb_substr($text, 0, 60)));
                            }
                            if ($text !== '') $row[$f] = (string)$amount;
                        }

                        // Read once, so that the saved box and the calculation cannot differ
                        $iso = FairCalculator::yesNo($row['iso_27001_certified'] ?? '');
                        if ($iso === null) throw new Exception(t('fair_import-analysis.yes_no_unclear', 'iso_27001_certified', mb_substr((string)$row['iso_27001_certified'], 0, 60)));
                        if ($iso && !FairEvidence::isoBoxCounts($db, FairCalculator::vendorIdByName($row['vendor_name']))) throw new Exception(t('fair-analysis.iso_not_confirmed'));
                        $row['iso_27001_certified'] = $iso ? 1 : 0;

                        // A count that is not there is asked for: 0 says the vendor holds none
                        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count'] as $f) {
                            if (($row[$f] = FairCalculator::recordCount($row[$f] ?? null)) === null) throw new Exception(t('fair_import-analysis.count_missing', $f));
                        }

                        // Without records and without a business impact there is no loss to work out: $0 would be a guess
                        if (FairCalculator::lossUnknown($row)) throw new Exception(t('fair-analysis.impact_required'));

                        // Time to encrypt all the sensitive fields. There are a LOT of them.
                        // Everything that could contain proprietary vendor info gets locked up.
                        $encryptedData = [];
                        $encryptedFields = [
                            'msa', 'scope_of_work', 'medium_of_data', 'certifications', 'compliance',
                            'security_governance', 'incident_response_plan', 'continuous_monitoring',
                            'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management',
                            'patch_management', 'access_controls', 'data_encryption', 'network_security',
                            'daily_impact', 'vulnerability_data', 'configuration_data', 'compliance_data',
                            'risk_assessment', 'threat_intelligence', 'vendor_risk_assessment',
                            'security_questionnaire', 'compliance_questionnaire', 'data_classification',
                            'data_sharing', 'business_impact', 'vendor_performance', 'third_party_vendor_list',
                            'third_party_risk_assessment', 'third_party_security_questionnaire',
                            'third_party_compliance_questionnaire', 'vendor_cyber_insurance_coverage',
                            'cost_of_breach', 'cost_of_outage', 'sec_fines', 'compliance_fines',
                            'insurance_premiums'
                        ];

                        foreach ($encryptedFields as $field) {
                            $value = $row[$field] ?? '';
                            $encryptedData[$field] = !empty($value) ? $encryption->encrypt($value) : null;
                        }

                        // These fields stay in plain text -- they're either non-sensitive
                        // or we need them for queries/display without decrypting
                        $encryptedData['vendor_name'] = $row['vendor_name'];
                        $encryptedData['vendor_domain'] = $row['vendor_domain'] ?? null;
                        $encryptedData['security_score'] = $row['security_score'];
                        $encryptedData['iso_27001_certified'] = $row['iso_27001_certified'];
                        $encryptedData['securityscorecard_rating'] = !empty($row['securityscorecard_rating']) ? $row['securityscorecard_rating'] : null;
                        $encryptedData['pii_record_count'] = $row['pii_record_count'];
                        $encryptedData['spii_record_count'] = $row['spii_record_count'];
                        $encryptedData['sox_record_count'] = $row['sox_record_count'];
                        $encryptedData['user_id'] = $user['id'];
                        $encryptedData['status'] = 'completed'; // Imports come in fully baked

                        // Run the FAIR calculator on the plaintext data to get risk metrics.
                        // This is where the actual math happens -- loss event frequency,
                        // loss magnitude, annualized loss expectancy, the whole nine yards.
                        $importVendorId = FairCalculator::vendorIdByName($row['vendor_name']);
                        $fairResults = FairCalculator::withGradeReason(FairCalculator::calculate($row, $importVendorId), $gradeReason, $user);

                        // The same columns the form saves; the calculated amounts replace any in the file
                        $encryptedData = array_replace($encryptedData, FairCalculator::savedResults($fairResults, $encryption));
                        $encryptedData['completed_at'] = date('Y-m-d H:i:s');

                        // Shove it into the database
                        $versions = new FairAnalysisVersions($db, $encryption);
                        if ($vendorHas) {
                            $newId = (int)$vendorHas['id'];
                            $versions->keepOriginal($newId);
                            unset($encryptedData['user_id']); // the author stays; the version says who saved
                            $db->update('tprm_results', $encryptedData, 'id = :id', [':id' => $newId]);
                            (new FairPendingDrafts($db, $encryption))->drop($newId);
                        } else $newId = (int)$db->insert('tprm_results', $encryptedData);
                        $inFile[$newId] = true;
                        $versions->record($newId, (int)$user['id'], 'imported', FairCalculator::basis($fairResults, $importVendorId));

                        $successCount++;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'vendor' => $row['vendor_name'],
                            'status' => 'success',
                            'message' => t($vendorHas ? 'fair_import-analysis.updated_existing' : 'fair_import-analysis.imported_successfully')
                        ];

                    } catch (Exception $e) {
                        // This row didn't make it. Log the error but keep processing.
                        $errorCount++;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'vendor' => $row['vendor_name'] ?? 'Unknown',
                            'status' => 'error',
                            'message' => $e->getMessage()
                        ];
                    }
                }

                // If we got this far, commit everything that worked
                $db->commit();
                $onePerVendor->unlock();

                $auth->audit($user['id'], 'fair_analysis_import', 'tprm_results', null, [
                    'new' => ['imported' => $successCount, 'errors' => $errorCount]
                ]);

                $success = "Import completed: {$successCount} records imported successfully";
                if ($errorCount > 0) {
                    $success .= ", {$errorCount} records failed";
                }

            } catch (Exception $e) {
                // Something went really wrong -- roll back the whole transaction
                if ($db->inTransaction()) $db->rollback();
                $onePerVendor->unlock();
                $error = 'Import failed: ' . $e->getMessage();
            }

            fclose($handle);
        } else {
            $error = t('fair_import-analysis.unable_to_read');
        }
    }
}

render:
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('fair_import-analysis.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/style.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/fair_import-analysis/view/styles.php'; ?>
</head>
<body style="background: #fff;">
    <?php renderImpersonationBanner(); ?>
    <div class="page" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <header class="section page-header">
            <div class="rd-navbar-wrap">
                <nav class="rd-navbar rd-navbar-modern rd-navbar-modern-1">
                    <div class="rd-navbar-main-outer">
                        <div class="rd-navbar-main">
                            <div class="rd-navbar-panel">
                                <div class="rd-navbar-brand">
                                    <a class="brand" href="index.php">
                                        <img class="brand-logo-dark" src="app/images/logo-default-418x78.png" alt="" width="209" height="39"/>
                                    </a>
                                    <div style="margin-top: 5px; color: #333; font-size: 16px; font-weight: 500;">
                                        <?php echo e(t('fair_import-analysis.brand_title')); ?>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1;"></div>
                            <div class="user-menu">
                                <span style="color: #333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
                                <a href="index.php"><?php echo e(t('fair_import-analysis.nav_dashboard')); ?></a>
                                <?php if ($auth->isAdmin()): ?>
                                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                                <?php endif; ?>
                                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <div class="import-container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
            <div class="container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h1 class="page-title"><?php echo e(t('fair_import-analysis.heading')); ?></h1>
                    <a href="fair_results.php" class="btn-secondary">
                        ← <?php echo e(t('fair_import-analysis.back_to_results')); ?>
                    </a>
                </div>

                <!-- Success/Error messages from the import attempt -->
                <?php if ($success): ?>
                <div class="message message-success">
                    ✓ <?php echo e($success); ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="message message-error">
                    ✗ <?php echo e($error); ?>
                </div>
                <?php endif; ?>

        <!-- Instructions Card -- because nobody reads documentation, but we try anyway -->
                <div class="card">
                    <h4 class="card-title">
                        📖 <?php echo e(t('fair_import-analysis.how_to_title')); ?>
                    </h4>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                            <div>
                                <h5 style="font-size: 16px; margin-bottom: 10px;">📥 <?php echo e(t('fair_import-analysis.step1_title')); ?></h5>
                                <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('fair_import-analysis.step1_desc')); ?></p>

                                <a href="?download_template=1" class="btn-success" style="display: inline-block; margin-bottom: 20px;">
                                    📥 <?php echo e(t('fair_import-analysis.download_template')); ?>
                                </a>

                                <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;">✏️ <?php echo e(t('fair_import-analysis.step2_title')); ?></h5>
                                <ul style="color: #666; line-height: 1.8;">
                                    <li><?php echo e(t('fair_import-analysis.step2_open')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.step2_review')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.step2_delete')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.step2_add')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.step2_save')); ?></li>
                                </ul>
                            </div>

                            <div>
                                <h5 style="font-size: 16px; margin-bottom: 10px;">📋 <?php echo e(t('fair_import-analysis.required_fields_title')); ?></h5>
                                <ul style="color: #666; line-height: 1.8;">
                                    <li><strong>vendor_name</strong> - <?php echo e(t('fair_import-analysis.req_vendor_name')); ?></li>
                                    <li><strong>security_score</strong> - <?php echo e(t('fair_import-analysis.req_security_score')); ?></li>
                                    <li><strong>grade_reason</strong> - <?php echo e(t('fair-analysis.grade_reason_help')); ?></li>
                                </ul>

                                <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;">⚠️ <?php echo e(t('fair_import-analysis.notes_title')); ?></h5>
                                <ul style="color: #666; line-height: 1.8;">
                                    <li><?php echo e(t('fair_import-analysis.note_size')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.note_format')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.note_encrypted')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.note_iso')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.note_numeric')); ?></li>
                                    <li><?php echo e(t('fair_import-analysis.note_draft')); ?></li>
                                </ul>
                            </div>
                        </div>
                </div>

        <!-- Upload Form -- the moment of truth -->
                <div class="card">
                    <h4 class="card-title">
                        📤 <?php echo e(t('fair_import-analysis.upload_title')); ?>
                    </h4>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo e($security->getCSRFToken()); ?>">

                            <div style="margin-bottom: 20px;">
                                <label for="csv_file" style="display: block; margin-bottom: 8px; font-weight: 500;"><?php echo e(t('fair_import-analysis.select_file')); ?></label>
                                <input type="file" id="csv_file" name="csv_file"
                                       accept=".csv,text/csv" required
                                       style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 100%; max-width: 500px;">
                                <div style="margin-top: 5px; font-size: 14px; color: #666;"><?php echo e(t('fair_import-analysis.upload_hint')); ?></div>
                            </div>

                            <button type="submit" class="btn-primary" style="font-size: 16px;">
                                📤 <?php echo e(t('fair_import-analysis.btn_import')); ?>
                            </button>
                        </form>
                </div>

        <!-- Import Results -- the scoreboard showing which rows survived the import -->
        <?php if (!empty($importResults)): ?>
                <div class="card">
                    <h4 class="card-title">
                        📊 <?php echo e(t('fair_import-analysis.results_title')); ?>
                    </h4>

                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th><?php echo e(t('fair_import-analysis.th_row')); ?></th>
                                        <th><?php echo e(t('fair_import-analysis.th_vendor_name')); ?></th>
                                        <th><?php echo e(t('fair_import-analysis.th_status')); ?></th>
                                        <th><?php echo e(t('fair_import-analysis.th_message')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($importResults as $result): ?>
                                    <tr class="<?php echo $result['status'] === 'success' ? 'table-success' : 'table-danger'; ?>">
                                        <td><?php echo e($result['row']); ?></td>
                                        <td><?php echo e($result['vendor']); ?></td>
                                        <td>
                                            <?php if ($result['status'] === 'success'): ?>
                                                <span class="badge bg-success"><?php echo e(t('fair_import-analysis.badge_success')); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><?php echo e(t('fair_import-analysis.badge_error')); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo e($result['message']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                </div>
        <?php endif; ?>

            </div>
        </div>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
