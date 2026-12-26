<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: User Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The people wrangler. Create users, edit them, reset their passwords, assign
 * them to ACL groups, impersonate them (for debugging, we promise), and
 * delete them when they leave the company. Features a typeahead search,
 * group filter tags, pagination, and more modals than a luxury car dealership.
 *
 * The impersonation feature lets admins see the app from another user's
 * perspective -- super useful for support tickets. Super admins can impersonate
 * anyone; regular admins can't impersonate super admins (nice try though).
 *
 * Removing a user keeps the account as departed (no sign-in, no contact details) and hands what they held to
 * the handover ledger (Admin > Departed users), or straight to the person chosen in the removal dialog.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

// ============================================================================
// POST Handlers: create_user, update_user, assign/remove group,
//                impersonate, stop_impersonation, delete_user
// ============================================================================
require __DIR__ . '/users/actions.php';
// ============================================================================
// Data Loading
// ============================================================================
// Departed people are not listed here: Admin > Departed users keeps them, with what they held and who took it over.
$allUsers = $db->fetchAll('SELECT id, username, email, full_name, is_active, is_admin, is_super_admin, totp_enabled, last_login,
    account_locked_until FROM users
    WHERE departed_at IS NULL ORDER BY id');
$umPictures = new UserPicture($db);
$umPictures->preload(array_column($allUsers, 'id'));
$umHandoverOpen = (new UserDepartureService($db))->openCount();
// One account per email is a database rule; shared addresses left from before it are named until fixed.
$umEmailRule = $acl->emailUniqueState();
$allGroups = $acl->getAllGroups();

// Posture Management: offered only while Grip is enabled, with a picker of the
// connected SaaS tenants (from the Grip posture mirror) and each user's grants.
require_once __DIR__ . '/../classes/GripService.php';
$_umGrip = new GripService();
$_umGripOn = $_umGrip->isEnabled();
$postureTenants = $_umGripOn ? $_umGrip->connectedPostureTenants() : [];
$postureGrants  = $_umGripOn ? $_umGrip->allPostureTenantGrants() : [];
$postureViewGroupIds = $_umGripOn ? $_umGrip->postureViewGroupIds() : [];
if (!$_umGripOn) {
    $allGroups = array_values(array_filter($allGroups, fn($g) => $g['group_name'] !== GripService::POSTURE_GROUP));
}

// Bulk fetch all user group assignments in a single query (avoids N+1 problem)
$userGroupAssignments = $acl->getAllUserGroups();

// ============================================================================
// HTML: User Management Table + Modals + JavaScript
// ============================================================================
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_users.page_title')); ?></h1>
    <p><?php echo e(t('admin_users.page_subtitle')); ?></p>
</div>
<?php if ($umEmailRule['duplicates']): ?>
<div class="alert alert-danger" id="umEmailDuplicates"><?php
    echo e(sprintf(t('admin_users.email_duplicates'), implode(', ', $umEmailRule['duplicates']))); ?></div>
<?php endif; ?>
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
        <div style="position: relative; flex: 1; min-width: 250px; max-width: 400px;">
            <input type="text" id="userSearchInput" placeholder="<?php echo e(t('admin_users.search_placeholder')); ?>"
                   class="focus-ring"
                   style="width: 100%; padding: 10px 70px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                   autocomplete="off">
            <span id="userSearchClear" data-action="clearUserSearch" style="position: absolute; right: 36px; top: 50%; transform: translateY(-50%); color: #999; cursor: pointer; display: none; font-size: 18px;">&times;</span>
            <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">🔍</span>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="admin.php?section=handover" class="btn btn-secondary" id="umHandoverLink"><?php echo e(t('admin_users.departed_link')); ?><?php if ($umHandoverOpen): ?>
                <span class="badge badge-warning" id="umHandoverCount"><?php echo (int)$umHandoverOpen; ?></span><?php endif; ?></a>
            <a href="admin-users-import.php" class="btn" style="background: #6c757d; color: white;"><?php echo e(t('admin_users.import_users')); ?></a>
            <button class="btn btn-primary" data-action="openCreateUserModal">+ <?php echo e(t('admin_users.create_user_btn')); ?></button>
        </div>
    </div>
    <div style="margin-bottom: 15px;">
        <span style="font-size: 13px; color: #666; margin-right: 10px;"><?php echo e(t('admin_users.filter_label')); ?></span>
        <span class="group-filter-tag" role="button" aria-pressed="false" data-group="__superadmin__" data-action="filterByGroup" data-arg="__superadmin__" style="display: inline-block; padding: 4px 12px; margin: 2px 4px 2px 0; background: #9333ea; color: white; border-radius: 16px; font-size: 12px; cursor: pointer; transition: all 0.2s;"><?php echo e(t('admin_users.super_admin')); ?></span>
        <?php foreach ($allGroups as $group): ?>
        <span class="group-filter-tag" role="button" aria-pressed="false" data-group="<?php echo e($group['group_name']); ?>" data-action="filterByGroup" data-arg="<?php echo e($group['group_name']); ?>" style="display: inline-block; padding: 4px 12px; margin: 2px 4px 2px 0; background: #e5e7eb; color: #374151; border-radius: 16px; font-size: 12px; cursor: pointer; transition: all 0.2s;"><?php echo e($group['display_name'] ?: $group['group_name']); ?></span>
        <?php endforeach; ?>
        <span style="margin-left: 10px; border-left: 1px solid #ddd; padding-left: 10px;"></span>
        <span class="group-filter-tag" role="button" aria-pressed="false" data-group="__active__" data-action="filterByGroup" data-arg="__active__" style="display: inline-block; padding: 4px 12px; margin: 2px 4px 2px 0; background: #10b981; color: white; border-radius: 16px; font-size: 12px; cursor: pointer; transition: all 0.2s;"><?php echo e(t('admin_users.active')); ?></span>
        <span class="group-filter-tag" role="button" aria-pressed="false" data-group="__inactive__" data-action="filterByGroup" data-arg="__inactive__" style="display: inline-block; padding: 4px 12px; margin: 2px 4px 2px 0; background: #ef4444; color: white; border-radius: 16px; font-size: 12px; cursor: pointer; transition: all 0.2s;"><?php echo e(t('admin_users.inactive')); ?></span>
        <style>
            .group-filter-tag:hover { opacity: 0.8; }
            .group-filter-tag.active { outline: 2px solid #2563eb; outline-offset: 2px; font-weight: 600; }
            .group-filter-tag.active::before { content: "\2713\00a0"; }
        </style>
    </div>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
        <div id="userSearchResults" style="color: #666; font-size: 13px;">
            <?php echo e(t('admin_users.showing_word')); ?> <span id="userShowingRange">1-<?php echo min(25, count($allUsers)); ?></span> <?php echo e(t('admin_users.of_word')); ?> <span id="userTotalCount"><?php echo count($allUsers); ?></span> <?php echo e(t('admin_users.users_word')); ?>
        </div>
        <div style="display: flex; align-items: center; gap: 15px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <label for="perPageSelect" style="font-size: 13px; color: #666;"><?php echo e(t('admin_users.show_label')); ?></label>
                <select id="perPageSelect" data-action="changePerPage" style="padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px;">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            <div id="paginationControls" style="display: flex; align-items: center; gap: 5px;">
                <button data-action="goToPage" data-arg="first" id="pageFirst" class="btn btn-sm" style="padding: 4px 8px; background: #f3f4f6; border: 1px solid #ddd;" title="<?php echo e(t('admin_users.first_page')); ?>">«</button>
                <button data-action="goToPage" data-arg="prev" id="pagePrev" class="btn btn-sm" style="padding: 4px 8px; background: #f3f4f6; border: 1px solid #ddd;" title="<?php echo e(t('admin_users.previous_page')); ?>">‹</button>
                <span id="pageInfo" style="font-size: 13px; color: #666; padding: 0 10px;"><?php echo e(t('admin_users.page_word')); ?> 1 <?php echo e(t('admin_users.of_word')); ?> 1</span>
                <button data-action="goToPage" data-arg="next" id="pageNext" class="btn btn-sm" style="padding: 4px 8px; background: #f3f4f6; border: 1px solid #ddd;" title="<?php echo e(t('admin_users.next_page')); ?>">›</button>
                <button data-action="goToPage" data-arg="last" id="pageLast" class="btn btn-sm" style="padding: 4px 8px; background: #f3f4f6; border: 1px solid #ddd;" title="<?php echo e(t('admin_users.last_page')); ?>">»</button>
            </div>
        </div>
    </div>
    <table id="usersTable">
        <thead>
            <tr>
                <th><?php echo e(t('admin_users.th_username')); ?></th>
                <th><?php echo e(t('admin_users.th_full_name')); ?></th>
                <th><?php echo e(t('admin_users.th_email')); ?></th>
                <th><?php echo e(t('admin_users.groups')); ?></th>
                <th><?php echo e(t('admin_users.th_status')); ?></th>
                <th><?php echo e(t('admin_users.th_last_login')); ?></th>
                <th><?php echo e(t('admin_users.th_actions')); ?></th>
            </tr>
        </thead>
        <tbody id="usersTableBody">
            <?php foreach ($allUsers as $u): ?>
            <tr class="user-row" data-username="<?php echo e(strtolower($u['username'])); ?>" data-fullname="<?php echo e(strtolower($u['full_name'])); ?>" data-email="<?php echo e(strtolower($u['email'])); ?>" data-groups="<?php echo e(strtolower(implode(' ', $userGroupAssignments[$u['id']] ?? []))); ?>" data-superadmin="<?php echo $u['is_super_admin'] ? '1' : '0'; ?>" data-active="<?php echo $u['is_active'] ? '1' : '0'; ?>">
                <td><?php echo $umPictures->circle((int)$u['id']); ?><strong><?php echo e($u['username']); ?></strong></td>
                <td><?php echo e($u['full_name']); ?></td>
                <td><?php echo e($u['email']); ?></td>
                <td>
                    <?php if ($u['is_super_admin']): ?>
                        <span class="badge badge-purple"><?php echo e(t('admin_users.super_admin')); ?></span>
                    <?php endif; ?>
                    <?php
                    $groups = $userGroupAssignments[$u['id']] ?? [];
                    foreach ($groups as $groupName) {
                        echo '<span class="badge badge-blue">' . e($groupName) . '</span> ';
                    }
                    if (empty($groups) && !$u['is_super_admin']) {
                        echo '<span style="color: #999;">' . e(t('admin_users.none')) . '</span>';
                    }
                    ?>
                </td>
                <td>
                    <?php echo $u['is_active'] ? '<span class="badge badge-success">' . e(t('admin_users.active')) . '</span>' : '<span class="badge badge-danger">' . e(t('admin_users.inactive')) . '</span>'; ?>
                    <?php $__locked = !empty($u['account_locked_until']) && strtotime($u['account_locked_until']) > time();
                    if ($__locked): ?>
                        <span class="badge badge-danger user-locked"><?php echo e(sprintf(t('admin_users.locked_until'), date('M j, Y g:i A', strtotime($u['account_locked_until'])))); ?></span>
                    <?php endif; ?>
                    <?php if ($u['totp_enabled']): ?>
                        <span class="badge badge-success"><?php echo e(t('admin_users.two_factor')); ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($u['last_login']): ?>
                        <?php echo date('M j, Y g:i A', strtotime($u['last_login'])); ?>
                    <?php else: ?>
                        <span style="color: #999;"><?php echo e(t('admin_users.never')); ?></span>
                    <?php endif; ?>
                </td>
                <td style="min-width: 250px; line-height: 2.6;">
                    <?php
                    // Only a super administrator manages admin accounts (flag or group).
                    // UI mirror of the server-side checks above; the server enforces it.
                    $__rowIsAdmin = !empty($u['is_admin']) || !empty($u['is_super_admin'])
                        || in_array('administrator', $userGroupAssignments[$u['id']] ?? [], true);
                    $__canManageRow = $session->get('is_super_admin') || !$__rowIsAdmin;
                    $__isSelfRow = ((int)$u['id'] === (int)$user['id']);
                    if ($__canManageRow || $__isSelfRow):
                    ?>
                    <button class="btn btn-primary btn-sm" data-action="openEditModal" data-args="[<?php echo (int)$u['id']; ?>, <?php echo e(json_encode($u['full_name'])); ?>, <?php echo e(json_encode($u['email'])); ?>, <?php echo $u['is_admin'] ? 'true' : 'false'; ?>, <?php echo $u['is_super_admin'] ? 'true' : 'false'; ?>]"><?php echo e(t('admin_users.edit_btn')); ?></button>
                    <button class="btn btn-sm" style="background: #3b82f6; color: white;" data-action="openAssignGroupsModal" data-args="[<?php echo $u['id']; ?>, <?php echo e(json_encode($u['full_name'])); ?>, <?php echo e(json_encode($userGroupAssignments[$u['id']] ?? [])); ?>, <?php echo e(json_encode(array_values($postureGrants[(int)$u['id']] ?? []))); ?>]"><?php echo e(t('admin_users.groups')); ?></button>
                    <?php endif; ?>
                    <?php
                    // Show impersonate button if:
                    // - Not impersonating currently
                    // - User is active
                    // - Not the current user
                    // - Current admin can impersonate (super admin can impersonate anyone, regular admin cannot impersonate super admins)
                    $canImpersonate = !$auth->isImpersonating()
                        && $u['is_active']
                        && $u['id'] != $auth->getUserId()
                        && $__canManageRow;
                    if ($canImpersonate):
                    ?>
                    <button class="btn btn-sm" style="background: #f59e0b; color: white;" data-action="confirmImpersonate" data-args="[<?php echo (int)$u['id']; ?>, <?php echo htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES, 'UTF-8'); ?>]"><?php echo e(t('admin_users.impersonate_btn')); ?></button>
                    <?php endif; ?>
                    <?php if ($__locked && $__canManageRow): ?>
                    <form method="POST" action="admin.php?section=users" style="display: inline;" data-confirm="<?php echo e(t('admin_users.unlock_confirm')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                        <button type="submit" name="unlock_user" value="1" class="btn btn-secondary btn-sm"><?php echo e(t('admin_users.unlock_btn')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($u['id'] != $user['id'] && $__canManageRow): ?>
                    <form method="POST" action="admin.php?section=users" style="display: inline;" data-confirm="<?php echo e(($u['is_active'] ? 'Deactivate' : 'Activate') . ' user ' . $u['full_name'] . '?'); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="toggle_user_id" value="<?php echo (int)$u['id']; ?>">
                        <?php if ($u['is_active']): ?>
                            <button type="submit" name="toggle_user_active" class="btn btn-sm" style="background: #ef4444; color: white;"><?php echo e(t('admin_users.deactivate_btn')); ?></button>
                        <?php else: ?>
                            <button type="submit" name="toggle_user_active" class="btn btn-sm" style="background: #10b981; color: white;"><?php echo e(t('admin_users.activate_btn')); ?></button>
                        <?php endif; ?>
                    </form>
                    <button class="btn btn-sm" style="background: #dc2626; color: white;" data-action="confirmDeleteUser" data-args="[<?php echo (int)$u['id']; ?>, <?php echo htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode($u['username']), ENT_QUOTES, 'UTF-8'); ?>]"><?php echo e(t('admin_users.remove_btn')); ?></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/users/view/modals.php'; ?>
<?php require __DIR__ . '/users/view/script-modals.php'; ?>

<?php require __DIR__ . '/users/view/script-table.php'; ?>
