<?php
/**
 * SRS Tier CSV Import - Bulk-Update Vendor Tiers Without Losing Your Sanity
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Got 200 vendors that need tier assignments and you don't feel like clicking
 * through each one individually? This page is your new best friend. Upload a CSV
 * with vendor IDs (or names, or domains -- we're flexible) and their desired tier
 * levels, and we'll match them up and update them in bulk inside a database
 * transaction. If anything goes sideways, the whole thing rolls back so you
 * won't end up with half-updated data and a splitting headache. Also includes a
 * handy template download so people stop asking "what format does the CSV need?"
 */

// Boot up and authenticate
require_once 'includes/init.php';
requireAuth();

// The usual suspects -- grab our service singletons
$auth = Auth::getInstance();
$user = $auth->getUser();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();

// Only admins and cyber_tprm users can import -- we don't want just anyone
// bulk-modifying vendor data. That's a recipe for a "we need to talk" meeting.
$canImport = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

if (!$canImport) {
    http_response_code(403);
    die(e(t('vendor-srs-import.access_denied')));
}

// Grab the theme so the page looks consistent with the rest of the app
$theme = getUserTheme($user['id']);

$success = '';
$error = '';
$importResults = [];

// If someone hits ?download_template=1, spit out a sample CSV file so they
// know exactly what columns we expect. Three sample rows, headers at the top.
// Basically the "here, let me draw you a picture" approach to documentation.
require __DIR__ . '/includes/pages/vendor-srs-import/template.php';

// The main import logic -- this fires when someone uploads a CSV file.
// We validate the file, parse each row, try to match it to an existing vendor
// (by ID, name, or domain -- in that order of preference), and update the tier.
// Everything runs inside a transaction because we're not animals.
require __DIR__ . '/includes/pages/vendor-srs-import/import.php';

$csrfToken = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('vendor-srs-import.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/style.css">
<?php require __DIR__ . '/includes/pages/vendor-srs-import/view/styles.php'; ?>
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
                                        <?php echo e(t('vendor-srs-import.brand_subtitle')); ?>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1;"></div>
                            <div class="user-menu">
                                <span style="color: #333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
                                <a href="index.php"><?php echo e(t('vendor-srs-import.dashboard')); ?></a>
                                <?php if ($auth->isAdmin()): ?>
                                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                                <?php endif; ?>
                                <a href="vendor-srs-list.php"><?php echo e(t('vendor-srs-import.srs_list')); ?></a>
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
                    <h1 class="page-title"><?php echo e(t('vendor-srs-import.heading')); ?></h1>
                    <a href="vendor-srs-list.php" class="btn-secondary">
                        &larr; <?php echo e(t('vendor-srs-import.back_to_list')); ?>
                    </a>
                </div>

                <?php if ($success): ?>
                <div class="message message-success">
                    <?php echo e($success); ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="message message-error">
                    <?php echo e($error); ?>
                </div>
                <?php endif; ?>

                <!-- Instructions Card -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-srs-import.how_to')); ?>
                    </h4>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('vendor-srs-import.step1')); ?></h5>
                            <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('vendor-srs-import.step1_desc')); ?></p>

                            <a href="?download_template=1" class="btn-success" style="display: inline-block; margin-bottom: 20px;">
                                <?php echo e(t('vendor-srs-import.download_template')); ?>
                            </a>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-srs-import.step2')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><?php echo e(t('vendor-srs-import.step2_open')); ?></li>
                                <li>For each vendor you want to update, provide either:
                                    <ul>
                                        <li>The <strong>id</strong> from an export</li>
                                        <li>Or the exact <strong>vendor_name</strong></li>
                                        <li>Or the <strong>vendor_domain</strong></li>
                                    </ul>
                                </li>
                                <li>Set the <strong>vendor_tier</strong> (1, 2, or 3)</li>
                                <li><?php echo e(t('vendor-srs-import.step2_save')); ?></li>
                            </ul>
                        </div>

                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('vendor-srs-import.csv_columns')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><strong>id</strong> - Vendor onboarding ID (for matching)</li>
                                <li><strong>vendor_name</strong> - Exact vendor name (for matching)</li>
                                <li><strong>vendor_domain</strong> - Vendor domain (for matching or to update)</li>
                                <li><strong>vendor_tier</strong> - Tier assignment (1, 2, 3, or empty)</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-srs-import.tier_definitions')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><span class="tier-badge tier-1">Tier 1</span> - Critical vendors (scored frequently)</li>
                                <li><span class="tier-badge tier-2">Tier 2</span> - Important vendors (scored quarterly)</li>
                                <li><span class="tier-badge tier-3">Tier 3</span> - Standard vendors (scored annually)</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('vendor-srs-import.important_notes')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><?php echo e(t('vendor-srs-import.note_existing_only')); ?></li>
                                <li><?php echo e(t('vendor-srs-import.note_must_exist')); ?></li>
                                <li><?php echo e(t('vendor-srs-import.note_export_first')); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Upload Form -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-srs-import.upload_csv')); ?>
                    </h4>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                        <div style="margin-bottom: 20px;">
                            <label for="csv_file" style="display: block; margin-bottom: 8px; font-weight: 500;"><?php echo e(t('vendor-srs-import.select_csv')); ?></label>
                            <input type="file" id="csv_file" name="csv_file"
                                   accept=".csv,text/csv" required
                                   style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 100%; max-width: 500px;">
                            <div style="margin-top: 5px; font-size: 14px; color: #666;"><?php echo e(t('vendor-srs-import.upload_hint')); ?></div>
                        </div>

                        <button type="submit" class="btn-primary" style="font-size: 16px;">
                            <?php echo e(t('vendor-srs-import.import_button')); ?>
                        </button>
                    </form>
                </div>

                <!-- Import Results -->
                <?php if (!empty($importResults)): ?>
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('vendor-srs-import.import_results')); ?>
                    </h4>

                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo e(t('vendor-srs-import.col_row')); ?></th>
                                    <th><?php echo e(t('vendor-srs-import.col_vendor_name')); ?></th>
                                    <th><?php echo e(t('vendor-srs-import.col_status')); ?></th>
                                    <th><?php echo e(t('vendor-srs-import.col_message')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($importResults as $result): ?>
                                <tr class="<?php echo $result['status'] === 'success' ? 'table-success' : ($result['status'] === 'skipped' ? 'table-warning' : 'table-danger'); ?>">
                                    <td><?php echo e($result['row']); ?></td>
                                    <td><?php echo e($result['vendor']); ?></td>
                                    <td>
                                        <?php if ($result['status'] === 'success'): ?>
                                            <span class="badge bg-success"><?php echo e(t('vendor-srs-import.status_updated')); ?></span>
                                        <?php elseif ($result['status'] === 'skipped'): ?>
                                            <span class="badge bg-warning"><?php echo e(t('vendor-srs-import.status_skipped')); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><?php echo e(t('vendor-srs-import.status_error')); ?></span>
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

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body section-lg">
                <div class="container">
                    <div class="row">
                        <div class="col-md-12 text-center">
                            <p class="rights">
                                <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                                <span class="copyright-year"><?php echo date('Y'); ?></span>
                                <span>.&nbsp;</span>
                                <span><?php echo e(t('vendor-srs-import.all_rights_reserved')); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/core.min.js"></script>
    <script src="app/js/script.js"></script>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
