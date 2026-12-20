<?php
/**
 * Vendor Onboarding CSV Import / Mass Update - The Bulk Loading Dock
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Upload a CSV to bulk-create or mass-update vendor onboarding requests.
 * If a vendor_domain in the CSV matches an existing record, that record
 * is updated rather than duplicated. Stakeholders are assigned by username;
 * if no stakeholder is specified, the importing user is assigned. Alternate
 * stakeholders are added from a ';'-separated username list (additive; a blank
 * cell leaves the vendor's alternates alone). Features
 * a downloadable template with sample data, extensive field validation
 * (yes/no fields, impact levels, status values, vendor types), and audit
 * logging to the cyber_todo_activities table. Everything runs in a database
 * transaction so if row 47 blows up, you don't lose rows 1-46. Max file
 * size is 10MB because your vendor list shouldn't be bigger than a feature film.
 */

require_once 'includes/init.php';
requireAuth(); // No anonymous data imports, please

// The usual suspects
$auth = Auth::getInstance();
$user = $auth->getUser();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();

// ============================================================================
// PERMISSION CHECK
// Only admins and cyber TPRM can import -- too much power for mere mortals.
// One bad CSV could create hundreds of garbage records.
// ============================================================================
$canImport = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

if (!$canImport) {
    http_response_code(403);
    die(e(t('vendor-onboarding-import.access_denied')));
}

// Get theme for the page styling
$theme = getUserTheme($user['id']);

$success = '';
$error = '';
$importResults = [];

require __DIR__ . '/includes/pages/vendor-onboarding-import/template.php';
// ============================================================================
// CSV IMPORT HANDLER (POST)
// The big one -- reads the uploaded CSV, validates every field, inserts
// records into the database, assigns stakeholders, and logs the whole thing
// for audit purposes. All wrapped in a transaction for safety.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // CSRF validation -- because we're responsible adults
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = t('vendor-onboarding-import.invalid_token');
        goto render;
    }

    $file = $_FILES['csv_file'];

    // Basic file validation -- check for upload errors, size, and type
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = t('vendor-onboarding-import.upload_error');
    } elseif ($file['size'] > 10485760) { // 10MB -- if your CSV is bigger than this, something's wrong
        $error = t('vendor-onboarding-import.file_too_large');
    } elseif (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['csv', 'txt'])) {
        $error = t('vendor-onboarding-import.invalid_file_type');
    } else {
        require __DIR__ . '/includes/pages/vendor-onboarding-import/import.php';
    }
}

render:
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('vendor-onboarding-import.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/style.css">
<?php require __DIR__ . '/includes/pages/vendor-onboarding-import/view/styles.php'; ?>
</head>
<body style="background: #fff;">
    <?php renderImpersonationBanner(); ?>
    <div class="page" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <!-- Header with logo and nav -->
        <header class="section page-header">
            <div class="rd-navbar-wrap">
                <nav class="rd-navbar rd-navbar-modern rd-navbar-modern-1">
                    <div class="rd-navbar-main-outer">
                        <div class="rd-navbar-main">
                            <div class="rd-navbar-panel">
                                <div class="rd-navbar-brand">
                                    <a class="brand" href="index.php">
                                        <img class="brand-logo-dark" src="<?php echo e($theme['logo_url']); ?>" alt="" width="209" height="39"/>
                                    </a>
                                    <div style="margin-top: 5px; color: #333; font-size: 16px; font-weight: 500;">
                                        <?php echo e(t('vendor-onboarding-import.brand_subtitle')); ?>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1;"></div>
                            <div class="user-menu">
                                <span style="color: #333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
                                <a href="index.php"><?php echo e(t('vendor-onboarding-import.dashboard')); ?></a>
                                <?php if ($auth->isAdmin()): ?>
                                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                                <?php endif; ?>
                                <a href="vendor-onboarding-list.php"><?php echo e(t('vendor-onboarding-import.onboarding_list')); ?></a>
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
                    <h1 class="page-title"><?php echo e(t('vendor-onboarding-import.heading')); ?></h1>
                    <a href="vendor-onboarding-list.php" class="btn-secondary">
                        &larr; <?php echo e(t('vendor-onboarding-import.back_to_list')); ?>
                    </a>
                </div>

                <?php // Success/error flash messages ?>
                <?php if ($success): ?>
                <div class="message message-success">
                    &#10003; <?php echo e($success); ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="message message-error">
                    &#10007; <?php echo e($error); ?>
                </div>
                <?php endif; ?>

                <!-- Instructions Card -- how to use the import feature -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-onboarding-import.how_to_title')); ?>
                    </h4>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('vendor-onboarding-import.step1_title')); ?></h5>
                            <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('vendor-onboarding-import.step1_desc')); ?></p>

                            <a href="?download_template=1" class="btn-success" style="display: inline-block; margin-bottom: 20px;">
                                <?php echo e(t('vendor-onboarding-import.download_template')); ?>
                            </a>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-onboarding-import.step2_title')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><?php echo e(t('vendor-onboarding-import.step2_open')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.step2_review')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.step2_delete')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.step2_add')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.step2_save')); ?></li>
                            </ul>
                        </div>

                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('vendor-onboarding-import.required_fields')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><strong>vendor_name</strong> - Vendor company name</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-onboarding-import.optional_fields')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><strong>stakeholder_username</strong> - Username of user to assign as stakeholder. If left blank, you (the importer) will be assigned as stakeholder.</li>
                                <li><strong>alternate_stakeholder_usernames</strong> - Usernames to add as alternate stakeholders, separated by semicolons (e.g., mjones;akhan). Adds only; existing alternates are kept and a blank cell changes nothing. Users already linked to the vendor are left as they are.</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-onboarding-import.mass_update_behavior')); ?></h5>
                            <ul style="color: #666; line-height: 1.8; font-size: 13px;">
                                <li><strong>Duplicate detection:</strong> If a vendor with the same <strong>vendor_domain</strong> already exists, the record will be <strong>updated</strong> instead of duplicated</li>
                                <li><strong>New vendors:</strong> Vendors with a new or empty domain will be created as new records</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-onboarding-import.valid_values')); ?></h5>
                            <ul style="color: #666; line-height: 1.8; font-size: 13px;">
                                <li><strong>Yes/No fields:</strong> yes, no, or empty</li>
                                <li><strong>Impact levels:</strong> low, moderate, high, severe</li>
                                <li><strong>Status:</strong> draft, submitted, in_review, approved, rejected, inactive</li>
                                <li><strong>vendor_tier:</strong> 1 (Critical/Monthly), 2 (Standard/90-day), 3 (Low Priority/Annual), or empty</li>
                                <li><strong>vendor_tier_justification:</strong> Reason for tier assignment (logged in additional information)</li>
                                <li><strong>Dates:</strong> YYYY-MM-DD format (e.g., 2025-06-01)</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-onboarding-import.important_notes')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><?php echo e(t('vendor-onboarding-import.note_file_size')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.note_format')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.note_new_records')); ?></li>
                                <li><?php echo e(t('vendor-onboarding-import.note_updated_records')); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Upload Form Card -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-onboarding-import.upload_csv_file')); ?>
                    </h4>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo e($security->getCSRFToken()); ?>">

                        <div style="margin-bottom: 20px;">
                            <label for="csv_file" style="display: block; margin-bottom: 8px; font-weight: 500;"><?php echo e(t('vendor-onboarding-import.select_csv_file')); ?></label>
                            <input type="file" id="csv_file" name="csv_file"
                                   accept=".csv,text/csv" required
                                   style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 100%; max-width: 500px;">
                            <div style="margin-top: 5px; font-size: 14px; color: #666;"><?php echo e(t('vendor-onboarding-import.upload_hint')); ?></div>
                        </div>

                        <button type="submit" class="btn-primary" style="font-size: 16px;">
                            <?php echo e(t('vendor-onboarding-import.submit_button')); ?>
                        </button>
                    </form>
                </div>

                <!-- Import Results Table -- shows after a successful import -->
                <?php if (!empty($importResults)): ?>
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-onboarding-import.import_results')); ?>
                    </h4>

                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo e(t('vendor-onboarding-import.col_row')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-import.col_vendor_name')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-import.col_status')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-import.col_message')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($importResults as $result): ?>
                                <tr class="<?php echo $result['status'] === 'success' ? 'table-success' : 'table-danger'; ?>">
                                    <td><?php echo e($result['row']); ?></td>
                                    <td><?php echo e($result['vendor']); ?></td>
                                    <td>
                                        <?php if ($result['status'] === 'success'): ?>
                                            <span class="badge bg-success"><?php echo e(t('vendor-onboarding-import.status_success')); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><?php echo e(t('vendor-onboarding-import.status_error')); ?></span>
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
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
