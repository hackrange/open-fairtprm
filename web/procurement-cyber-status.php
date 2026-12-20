<?php
/**
 * Procurement Cyber Status - Vendors in Review & Update History
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A procurement-facing page listing vendors whose onboarding status is
 * 'in_review' or 'ai_review'. Selecting a vendor (?vendor_id=N) shows that
 * vendor's procurement update history — the most recent updates, paginated.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();

// Permission gate: admin, procurement, cyber_tprm only
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor;

if (!$isAdmin && !$isProcurement && !$isCyberTPRM) {
    http_response_code(403);
    die(e(t('procurement-cyber-status.access_denied')));
}

require __DIR__ . '/includes/pages/procurement-cyber-status/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('procurement-cyber-status.page_title_tag')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/procurement-cyber-status/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <!-- Sidebar Navigation -->
            <?php $currentPage = 'cyber_status'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <!-- Main Content -->
            <main class="main-content">
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('procurement-cyber-status.page_title')); ?></h1>
                </div>

                <!-- Vendors in Review -->
                <div class="section-title"><?php echo e(t('procurement-cyber-status.vendors_in_review_heading')); ?></div>
                <?php if (empty($reviewVendors)): ?>
                <div class="empty-state">
                    <h3><?php echo e(t('procurement-cyber-status.no_vendors_in_review_title')); ?></h3>
                    <p><?php echo e(t('procurement-cyber-status.no_vendors_in_review_body')); ?></p>
                </div>
                <?php else: ?>
                <table class="vendor-table">
                    <thead>
                        <tr>
                            <?php if ($canApprove): ?><th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAllReview" title="<?php echo e(t('procurement-cyber-status.select_all_vendors_title')); ?>" style="cursor: pointer;"></th><?php endif; ?>
                            <th><?php echo e(t('procurement-cyber-status.th_vendor')); ?></th>
                            <th><?php echo e(t('procurement-cyber-status.th_status')); ?></th>
                            <th><?php echo e(t('procurement-cyber-status.th_updates')); ?></th>
                            <th><?php echo e(t('procurement-cyber-status.th_latest_update')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviewVendors as $rv):
                            $rvId = (int)$rv['id'];
                            $isSelected = ($vendorId === $rvId && $selectedVendor);
                            $rvStatus = $rv['status'] === 'ai_review' ? 'ai_review' : 'in_review';
                        ?>
                        <tr class="<?php echo $isSelected ? 'selected' : ''; ?>">
                            <?php if ($canApprove): ?>
                            <td style="text-align: center;">
                                <input type="checkbox" class="review-checkbox" value="<?php echo $rvId; ?>" data-vendor="<?php echo e($rv['vendor_name']); ?>" style="cursor: pointer;">
                            </td>
                            <?php endif; ?>
                            <td>
                                <a href="?vendor_id=<?php echo $rvId; ?>" class="vendor-link"><?php echo e($rv['vendor_name']); ?></a>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $rvStatus; ?>"><?php echo e(cyberStatusLabel($rv['status'])); ?></span>
                            </td>
                            <td><?php echo (int)$rv['update_count']; ?></td>
                            <td class="meta-info">
                                <?php echo !empty($rv['latest_update'])
                                    ? e(date('M j, Y', strtotime($rv['latest_update'])))
                                    : '&mdash;'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>

                <?php if ($canApprove && !empty($reviewVendors)): ?>
                <!-- Procurement Update Action Bar (hidden until vendors are selected) -->
                <div id="procUpdateBar" style="display: none; position: sticky; bottom: 0; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 12px 20px; margin: -10px 0 30px; box-shadow: 0 -2px 8px rgba(0,0,0,0.1); z-index: 10; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 14px; color: #3730a3; font-weight: 500;"><span id="procSelectedCount">0</span> <?php echo e(t('procurement-cyber-status.vendors_selected_suffix')); ?></span>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" id="procClearSelection" style="padding: 8px 16px; border: 1px solid #d1d5db; border-radius: 6px; background: white; color: #374151; font-size: 13px; cursor: pointer;"><?php echo e(t('procurement-cyber-status.clear_selection')); ?></button>
                        <button type="button" id="procProvideUpdateBtn" style="padding: 8px 16px; border: none; border-radius: 6px; background: #4f46e5; color: white; font-size: 13px; font-weight: 600; cursor: pointer;"><?php echo e(t('procurement-cyber-status.provide_update_button')); ?></button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Selected Vendor Detail -->
                <?php if ($selectedVendor): ?>
                <div class="detail-panel">
                    <div class="detail-header">
                        <h2><?php echo e($selectedVendor['vendor_name']); ?></h2>
                        <?php $svStatus = $selectedVendor['status'] === 'ai_review' ? 'ai_review' : 'in_review'; ?>
                        <span class="status-badge <?php echo $svStatus; ?>"><?php echo e(cyberStatusLabel($selectedVendor['status'])); ?></span>
                    </div>

                    <div class="section-title"><?php echo e(t('procurement-cyber-status.procurement_update_history_heading')); ?></div>

                    <?php if (empty($updates)): ?>
                    <div class="empty-state">
                        <h3><?php echo e(t('procurement-cyber-status.no_updates_title')); ?></h3>
                        <p><?php echo e(t('procurement-cyber-status.no_updates_body')); ?></p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($updates as $upd):
                            $author = !empty($upd['author_name']) ? $upd['author_name'] : t('procurement-cyber-status.author_system');
                            // Per-object authz: cyber_tprm / admin, or the note's own author.
                            $isNoteAuthor = isset($upd['created_by']) && (int)$upd['created_by'] === (int)$user['id'];
                            $canManageNote = $isAdmin || $isCyberTPRM || $isNoteAuthor;
                        ?>
                        <div class="update-item" data-note-id="<?php echo (int)$upd['id']; ?>">
                            <div class="update-meta">
                                <span><?php echo e(date('M j, Y g:i A', strtotime($upd['created_at']))); ?></span>
                                <span class="update-author"><?php echo e($author); ?></span>
                                <?php if (!empty($upd['status_at_update'])): ?>
                                    <?php $suStatus = $upd['status_at_update'] === 'ai_review' ? 'ai_review' : ($upd['status_at_update'] === 'in_review' ? 'in_review' : ''); ?>
                                    <span class="status-badge <?php echo e($suStatus); ?>"><?php echo e($upd['status_at_update']); ?></span>
                                <?php endif; ?>
                                <span class="note-edited-marker" style="font-size:12px; color:#9ca3af; font-style:italic;<?php echo empty($upd['edited_at']) ? ' display:none;' : ''; ?>">(<?php echo e(t('procurement-cyber-status.edited_label')); ?><?php echo !empty($upd['edited_at']) ? ' ' . e(date('M j, Y g:i A', strtotime($upd['edited_at']))) : ''; ?>)</span>
                                <?php if ($canManageNote): ?>
                                <span class="note-actions" style="margin-left:auto; display:inline-flex; gap:10px;">
                                    <button type="button" class="note-edit-btn" style="background:none; border:none; padding:0; color:#4f46e5; font-size:13px; cursor:pointer;"><?php echo e(t('procurement-cyber-status.action_edit')); ?></button>
                                    <button type="button" class="note-delete-btn" style="background:none; border:none; padding:0; color:#dc2626; font-size:13px; cursor:pointer;"><?php echo e(t('procurement-cyber-status.action_delete')); ?></button>
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="update-text" style="white-space:pre-wrap;"><?php echo e($upd['update_text']); ?></div>
                            <?php if ($canManageNote): ?>
                            <div class="note-edit-form" style="display:none; margin-top:8px;">
                                <textarea class="note-edit-textarea" rows="4" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; font-family:inherit; box-sizing:border-box;"><?php echo e($upd['update_text']); ?></textarea>
                                <div style="margin-top:6px; display:flex; gap:8px; align-items:center;">
                                    <button type="button" class="note-edit-save" style="padding:6px 14px; border:none; border-radius:6px; background:#4f46e5; color:#fff; font-size:13px; font-weight:600; cursor:pointer;"><?php echo e(t('procurement-cyber-status.action_save')); ?></button>
                                    <button type="button" class="note-edit-cancel" style="padding:6px 14px; border:1px solid #d1d5db; border-radius:6px; background:#fff; color:#374151; font-size:13px; cursor:pointer;"><?php echo e(t('procurement-cyber-status.action_cancel')); ?></button>
                                    <span class="note-edit-msg" style="font-size:12px;"></span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>

                        <?php if ($pg) { Pagination::renderControls($pg, 'updates', [5, 10, 25]); } ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </main>
        </div>

        <?php if ($canApprove): ?>
        <!-- Provide Procurement with Update modal (cyber_tprm / admin) -->
        <div id="procUpdateModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
            <div style="background:#fff; border-radius:8px; width:90%; max-width:560px; max-height:90vh; overflow:auto; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
                <div style="padding:16px 20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:16px; color:#111827;"><?php echo e(t('procurement-cyber-status.provide_update_button')); ?></h3>
                    <button type="button" id="procModalClose" style="background:none; border:none; font-size:22px; line-height:1; cursor:pointer; color:#6b7280;">&times;</button>
                </div>
                <div style="padding:20px;">
                    <p style="margin:0 0 12px; font-size:13px; color:#6b7280;"><span id="procModalCount">0</span> <?php echo e(t('procurement-cyber-status.vendors_selected_colon')); ?> <span id="procModalVendors" style="color:#374151;"></span></p>
                    <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:6px;"><?php echo e(t('procurement-cyber-status.label_update')); ?></label>
                    <textarea id="procUpdateText" rows="5" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; font-family:inherit; box-sizing:border-box;" placeholder="<?php echo e(t('procurement-cyber-status.update_placeholder')); ?>"></textarea>
                    <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin:14px 0 6px;"><?php echo e(t('procurement-cyber-status.change_status_label')); ?></label>
                    <select id="procNewStatus" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px; font-size:14px;">
                        <option value=""><?php echo e(t('procurement-cyber-status.status_keep_current')); ?></option>
                        <option value="in_review"><?php echo e(t('procurement-cyber-status.status_in_review')); ?></option>
                        <option value="ai_review"><?php echo e(t('procurement-cyber-status.status_ai_review')); ?></option>
                        <option value="evaluation"><?php echo e(t('procurement-cyber-status.status_evaluation')); ?></option>
                        <option value="approved"><?php echo e(t('procurement-cyber-status.status_approved')); ?></option>
                        <option value="rejected"><?php echo e(t('procurement-cyber-status.status_rejected')); ?></option>
                        <option value="inactive"><?php echo e(t('procurement-cyber-status.status_inactive')); ?></option>
                    </select>
                    <div id="procModalMsg" style="margin-top:14px; font-size:13px;"></div>
                </div>
                <div style="padding:16px 20px; border-top:1px solid #e5e7eb; display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" id="procModalCancel" style="padding:8px 16px; border:1px solid #d1d5db; border-radius:6px; background:white; color:#374151; font-size:13px; cursor:pointer;"><?php echo e(t('procurement-cyber-status.close')); ?></button>
                    <button type="button" id="procModalSubmit" style="padding:8px 16px; border:none; border-radius:6px; background:#4f46e5; color:white; font-size:13px; font-weight:600; cursor:pointer;"><?php echo e(t('procurement-cyber-status.save_update')); ?></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('procurement-cyber-status.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php if ($canApprove): ?>
<?php require __DIR__ . '/includes/pages/procurement-cyber-status/view/script.php'; ?>
    <?php endif; ?>

    <?php if ($selectedVendor): ?>
<?php require __DIR__ . '/includes/pages/procurement-cyber-status/view/script-notes.php'; ?>
    <?php endif; ?>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
