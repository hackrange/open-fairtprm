<?php
/**
 * GRC Unified Compliance Engine - Policy Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Full policy lifecycle management: list policies with status/owner/review date,
 * create/edit with a plain-text Markdown editor, version history with diff,
 * approve/publish workflow, and acknowledgment tracking. Supports autosave
 * for policy content editing via AJAX to /api/grc-autosave.php.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die('Access denied. GRC module requires cyber_grc, administrator, or auditor role.');
}

$readOnly = $isAuditor && !$isAdmin && !$isCyberGRC;

$policyService = PolicyService::getInstance();
$msg = '';
$msgType = '';

// POST handlers
require __DIR__ . '/includes/pages/grc-policies/actions.php';

// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

if (isset($_GET['msg']) && $_GET['msg'] === 'created') {
    $msg = t('grc_policies.policy_created');
    $msgType = 'success';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'details_saved') {
    $msg = t('grc_policies.details_saved');
    $msgType = 'success';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $msg = t('grc_policies.policy_deleted');
    $msgType = 'success';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'force_deleted') {
    $msg = t('grc_policies.policy_force_deleted');
    $msgType = 'success';
}

// Filters
$filters = [];
if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
if (!empty($_GET['category'])) $filters['category'] = $_GET['category'];
if (!empty($_GET['search'])) $filters['search'] = $_GET['search'];
if (!empty($_GET['needs_review'])) $filters['needs_review'] = true;
if (!empty($_GET['show_retired'])) $filters['show_retired'] = true;

$policies = $policyService->getPolicies($filters);

// Detail view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$policyDetail = null;
if ($viewId > 0) {
    $policyDetail = $policyService->getPolicy($viewId);
}

// Edit mode
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editPolicy = null;
if ($editId > 0 && !$readOnly) {
    $editPolicy = $policyService->getPolicy($editId);
}

// Users for owner dropdown
$users = $db->fetchAll('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name');

// An owner whose account was turned off stays in the list of their own policy
if ($editPolicy && $editPolicy['owner_user_id'] && !in_array((int)$editPolicy['owner_user_id'], array_map('intval', array_column($users, 'id')), true)) {
    $owner = $db->fetchOne('SELECT id, full_name FROM users WHERE id = :id', [':id' => $editPolicy['owner_user_id']]);
    if ($owner) $users[] = $owner;
}

$currentPage = 'grc_policies';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc_policies.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-policies/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/includes/sidebar_nav.php'; ?>

        <main class="main-content">
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc_policies.heading')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc_policies.subheading')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

            <?php if ($policyDetail): ?>
<?php require __DIR__ . '/includes/pages/grc-policies/view/detail.php'; ?>

            <?php elseif ($editPolicy && !$readOnly): ?>
            <!-- Edit / New Version -->
            <a href="grc-policies.php?view=<?php echo (int)$editPolicy['id']; ?>" class="back-link">&larr; <?php echo e(t('grc_policies.back_to_policy')); ?></a>

<?php require __DIR__ . '/includes/pages/grc-policies/view/details-form.php'; ?>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo e(t('grc_policies.edit_policy_new_version')); ?><span class="autosave-status"></span></h3>
                <?php
                $latestContent = '';
                if (!empty($editPolicy['versions'])) {
                    $latestContent = $editPolicy['versions'][0]['content_markdown'] ?? '';
                }
                ?>
                <form method="post" class="grc-autosave-form" data-form-type="policy_edit" data-form-id="<?php echo (int)$editPolicy['id']; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="new_version">
                    <input type="hidden" name="policy_id" value="<?php echo (int)$editPolicy['id']; ?>">

                    <label for="change_summary"><?php echo e(t('grc_policies.change_summary')); ?></label>
                    <input type="text" id="change_summary" name="change_summary" placeholder="<?php echo e(t('grc_policies.change_summary_placeholder')); ?>" required>

                    <label for="content"><?php echo e(t('grc_policies.policy_content')); ?></label>
                    <textarea id="content" name="content"><?php echo e($latestContent); ?></textarea>

                    <div style="margin-top:8px;">
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc_policies.save_new_version')); ?></button>
                        <a href="grc-policies.php?view=<?php echo (int)$editPolicy['id']; ?>" class="btn btn-outline"><?php echo e(t('grc_policies.cancel')); ?></a>
                    </div>
                </form>
            </div>

            <?php elseif (isset($_GET['new']) && !$readOnly): ?>
            <!-- Create Policy -->
            <a href="grc-policies.php" class="back-link">&larr; <?php echo e(t('grc_policies.back_to_policies')); ?></a>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo e(t('grc_policies.create_policy')); ?><span class="autosave-status"></span></h3>
                <form method="post" class="grc-autosave-form" data-form-type="policy_edit" data-form-id="new">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="create">

                    <label for="title"><?php echo e(t('grc_policies.title')); ?></label>
                    <input type="text" id="title" name="title" required placeholder="<?php echo e(t('grc_policies.title_placeholder')); ?>">

                    <label for="description"><?php echo e(t('grc_policies.description')); ?></label>
                    <input type="text" id="description" name="description" placeholder="<?php echo e(t('grc_policies.description_placeholder')); ?>">

                    <div class="form-row-3">
                        <div>
                            <label for="category"><?php echo e(t('grc_policies.category')); ?></label>
                            <select id="category" name="category">
                                <?php foreach (GRCService::policyCategories() as $cat): ?>
                                <option value="<?php echo e($cat); ?>"><?php echo e(GRCService::policyCategoryLabel($cat)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="owner_user_id"><?php echo e(t('grc_policies.owner')); ?></label>
                            <select id="owner_user_id" name="owner_user_id">
                                <?php foreach ($users as $u): ?>
                                <option value="<?php echo (int)$u['id']; ?>" <?php echo ((int)$user['id']) === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="review_frequency_months"><?php echo e(t('grc_policies.review_frequency')); ?></label>
                            <input type="number" id="review_frequency_months" name="review_frequency_months" value="12" min="1" max="60">
                        </div>
                    </div>

                    <div class="form-row">
                        <div>
                            <label style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
                                <input type="checkbox" name="requires_acknowledgment" checked style="width:auto;margin:0;">
                                <?php echo e(t('grc_policies.require_acknowledgment')); ?>
                            </label>
                        </div>
                        <div>
                            <label for="acknowledgment_deadline_days"><?php echo e(t('grc_policies.acknowledgment_deadline')); ?></label>
                            <input type="number" id="acknowledgment_deadline_days" name="acknowledgment_deadline_days" value="30" min="1" max="365">
                        </div>
                    </div>

                    <label><?php echo e(t('grc_policies.audience_label')); ?></label>
                    <p style="font-size:12px;color:#6b7280;margin:0 0 8px;"><?php echo e(t('grc_policies.audience_help')); ?></p>
                    <?php foreach ($policyService->getSelectableGroups() as $g): ?>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:400;margin-bottom:6px;">
                        <input type="checkbox" name="ack_groups[]" value="<?php echo (int)$g['id']; ?>" style="width:auto;margin:0;">
                        <span><?php echo e($g['display_name'] ?: $g['group_name']); ?>
                            <span style="color:#6b7280;">(<?php echo (int)$g['member_count']; ?>)</span></span>
                    </label>
                    <?php endforeach; ?>

                    <label for="content" style="margin-top:12px;"><?php echo e(t('grc_policies.policy_content')); ?></label>
                    <textarea id="content" name="content" placeholder="<?php echo e(t('grc_policies.content_placeholder')); ?>"></textarea>

                    <div style="margin-top:8px;">
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc_policies.create_policy')); ?></button>
                        <a href="grc-policies.php" class="btn btn-outline"><?php echo e(t('grc_policies.cancel')); ?></a>
                    </div>
                </form>
            </div>

            <?php else: ?>
<?php require __DIR__ . '/includes/pages/grc-policies/view/list.php'; ?>
            <?php endif; ?>

        </main>
    </div>
    <!-- Footer -->
    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('grc_policies.footer_logo_alt')); ?>" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('grc_policies.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

<?php require __DIR__ . '/includes/pages/grc-policies/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
