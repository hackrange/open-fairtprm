<?php
/**
 * Admin User CSV Import Tool
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The "I have 200 new employees and I'm not creating accounts one by one"
 * tool. Upload a CSV, it validates everything, creates the user accounts,
 * assigns groups, and even generates random passwords for the lazy ones
 * who left the password column blank. It's like onboarding day, but automated
 * and with fewer awkward icebreaker games.
 *
 * Supports flexible CSV headers (it'll figure out what you meant by "Name"
 * vs "full_name" vs "displayname"), does the whole thing in a transaction
 * so it's all-or-nothing, and logs the import to the audit trail because
 * compliance loves a paper trail.
 */

require_once 'includes/init.php';

// Only admins get to play with the bulk import tool.
// Giving regular users the ability to create accounts would be... chaotic.
requireAdmin();

// Grab our authenticated user info and service instances
$auth = Auth::getInstance();
$user = $auth->getUser();
$db = Database::getInstance();
$security = Security::getInstance();

// Get the user's theme preferences so the page looks pretty
$theme = getUserTheme($user['id']);

// Status message holders -- we'll fill these in if something happens
$success = '';
$error = '';
$importResults = [];

/**
 * Generate a random password that'll make the security team happy.
 * 16 characters of mixed case, numbers, and special chars.
 * Good luck memorizing it -- that's what password managers are for.
 */
function generateRandomPassword($length = 16) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    $charLength = strlen($chars) - 1;
    // Using random_int() instead of rand() because we're security-conscious
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $charLength)];
    }
    return $password;
}

// Pre-load all active ACL groups so we can map group names from the CSV.
// Build a lookup table keyed by lowercase name for case-insensitive matching.
$allGroups = $db->fetchAll('SELECT id, group_name, display_name FROM acl_groups WHERE is_active = 1 ORDER BY group_name');
$groupsByName = [];
foreach ($allGroups as $g) {
    $groupsByName[strtolower($g['group_name'])] = $g;
}

require __DIR__ . '/includes/pages/admin-users-import/template.php';

// ============================================================================
// HANDLE CSV IMPORT (POST request with file upload)
// This is where the real magic happens. We parse the CSV, validate every row,
// create user accounts, assign groups, and track what worked and what didn't.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // CSRF check -- because we're not about to let someone trick an admin
    // into importing a bunch of rogue accounts via a sneaky form submission
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = t('admin-users-import.invalid_security_token');
        goto render;
    }

    require __DIR__ . '/includes/pages/admin-users-import/import.php';
}

render:
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('admin-users-import.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/style.css">
<?php require __DIR__ . '/includes/pages/admin-users-import/view/styles.php'; ?>
</head>
<body style="background: #fff;">
    <?php renderImpersonationBanner(); ?>
    <div class="page" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <!-- Page Header / Navigation -->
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
                                        <?php echo e(t('admin-users-import.import_users')); ?>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1;"></div>
                            <div class="user-menu">
                                <span style="color: #333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
                                <a href="index.php"><?php echo e(t('admin-users-import.dashboard')); ?></a>
                                <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                                <a href="admin.php?section=users"><?php echo e(t('admin-users-import.user_management')); ?></a>
                                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <!-- Main Content Area -->
        <div class="import-container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
            <div class="container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h1 class="page-title"><?php echo e(t('admin-users-import.bulk_import_users')); ?></h1>
                    <a href="admin.php?section=users" class="btn-secondary">
                        &larr; <?php echo e(t('admin-users-import.back_to_user_mgmt')); ?>
                    </a>
                </div>

                <!-- Success/Error Messages -->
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

                <!-- Security heads-up about generated passwords being visible -->
                <div class="message message-warning">
                    <strong><?php echo e(t('admin-users-import.security_notice_label')); ?></strong> <?php echo e(t('admin-users-import.security_notice_text')); ?>
                </div>

                <!-- Instructions Card -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('admin-users-import.how_to_import')); ?>
                    </h4>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('admin-users-import.step1')); ?></h5>
                            <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('admin-users-import.step1_desc')); ?></p>

                            <a href="?download_template=1" class="btn-success" style="display: inline-block; margin-bottom: 20px;">
                                <?php echo e(t('admin-users-import.download_template')); ?>
                            </a>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('admin-users-import.step2')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><?php echo e(t('admin-users-import.step2_open')); ?></li>
                                <li><?php echo e(t('admin-users-import.step2_review')); ?></li>
                                <li><?php echo e(t('admin-users-import.step2_delete')); ?></li>
                                <li><?php echo e(t('admin-users-import.step2_add')); ?></li>
                                <li><?php echo e(t('admin-users-import.step2_save')); ?></li>
                            </ul>
                        </div>

                        <div>
                            <h5 style="font-size: 16px; margin-bottom: 10px;"><?php echo e(t('admin-users-import.required_fields')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><strong>username</strong> - Unique login name (letters, numbers, dots, underscores, hyphens)</li>
                                <li><strong>full_name</strong> - User's display name</li>
                                <li><strong>email</strong> - Unique email address</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('admin-users-import.optional_fields')); ?></h5>
                            <ul style="color: #666; line-height: 1.8;">
                                <li><strong>password</strong> - Minimum 8 characters. If empty, a random 16-character password will be generated.</li>
                                <li><strong>groups</strong> - Comma-separated group names (e.g., <code>stakeholder,procurement</code>)</li>
                                <li><strong>status</strong> - <code>active</code> or <code>inactive</code> (default: active)</li>
                            </ul>

                            <h5 style="font-size: 16px; margin-bottom: 10px; margin-top: 25px;"><?php echo e(t('admin-users-import.available_groups')); ?></h5>
                            <div class="group-list">
                                <?php foreach ($allGroups as $g): ?>
                                <span class="group-chip"><?php echo e($g['group_name']); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload Form Card -->
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('admin-users-import.upload_csv_file')); ?>
                    </h4>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo e($security->getCSRFToken()); ?>">

                        <div style="margin-bottom: 20px;">
                            <label for="csv_file" style="display: block; margin-bottom: 8px; font-weight: 500;"><?php echo e(t('admin-users-import.select_csv_file')); ?></label>
                            <input type="file" id="csv_file" name="csv_file"
                                   accept=".csv,text/csv" required
                                   style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 100%; max-width: 500px;">
                            <div style="margin-top: 5px; font-size: 14px; color: #666;"><?php echo e(t('admin-users-import.upload_help')); ?></div>
                        </div>

                        <button type="submit" class="btn-primary" style="font-size: 16px;">
                            <?php echo e(t('admin-users-import.import_users_btn')); ?>
                        </button>
                    </form>
                </div>

                <!-- Import Results Table (only shows after an import attempt) -->
                <?php if (!empty($importResults)): ?>
                <div class="card">
                    <h4 class="card-title">
                        <?php echo e(t('admin-users-import.import_results')); ?>
                    </h4>

                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo e(t('admin-users-import.col_row')); ?></th>
                                    <th><?php echo e(t('admin-users-import.col_username')); ?></th>
                                    <th><?php echo e(t('admin-users-import.col_email')); ?></th>
                                    <th><?php echo e(t('admin-users-import.col_status')); ?></th>
                                    <th><?php echo e(t('admin-users-import.col_message')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($importResults as $result): ?>
                                <tr class="<?php echo $result['status'] === 'success' ? 'table-success' : 'table-danger'; ?>">
                                    <td><?php echo e($result['row']); ?></td>
                                    <td><strong><?php echo e($result['username']); ?></strong></td>
                                    <td><?php echo e($result['email']); ?></td>
                                    <td>
                                        <?php if ($result['status'] === 'success'): ?>
                                            <span class="badge bg-success"><?php echo e(t('admin-users-import.badge_success')); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><?php echo e(t('admin-users-import.badge_error')); ?></span>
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
