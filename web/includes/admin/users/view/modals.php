<?php /*
   includes/admin/users.php: Create, edit, assign groups and delete modals, and the impersonation form. Included in
   place; runs in the page's scope.
*/ ?>
<!-- Create User Modal -->
<div id="createUserModal" class="modal">
    <div class="modal-content">
        <span class="close" data-action="closeCreateUserModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_users.create_user_heading')); ?></h3>
        <form method="POST" action="admin.php?section=users" data-disable-on-submit>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <div class="form-group">
                <label for="create_username"><?php echo e(t('admin_users.label_username_req')); ?></label>
                <input type="text" id="create_username" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="create_full_name"><?php echo e(t('admin_users.label_full_name_req')); ?></label>
                <input type="text" id="create_full_name" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="create_email"><?php echo e(t('admin_users.label_email_req')); ?></label>
                <input type="email" id="create_email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="create_password"><?php echo e(t('admin_users.label_password_req')); ?></label>
                <input type="password" id="create_password" name="password" class="form-control" required minlength="8">
                <div class="form-help"><?php echo e(t('admin_users.help_password_min')); ?></div>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input type="checkbox" name="is_admin" value="1"><span><?php echo e(t('admin_users.administrator')); ?></span></label>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input type="checkbox" name="is_super_admin" value="1"><span><?php echo e(t('admin_users.super_administrator')); ?></span></label>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="submit" name="create_user" class="btn btn-primary"><?php echo e(t('admin_users.create_user_btn')); ?></button>
                <button type="button" class="btn btn-secondary" data-action="closeCreateUserModal"><?php echo e(t('admin_users.cancel_btn')); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content">
        <span class="close" data-action="closeEditModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_users.edit_user_heading')); ?></h3>
        <form method="POST" action="admin.php?section=users" data-disable-on-submit>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="edit_user_id" name="user_id" value="">
            <div class="form-group">
                <label for="edit_full_name"><?php echo e(t('admin_users.label_full_name')); ?></label>
                <input type="text" id="edit_full_name" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="edit_email"><?php echo e(t('admin_users.label_email')); ?></label>
                <input type="email" id="edit_email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="edit_new_password"><?php echo e(t('admin_users.label_new_password')); ?></label>
                <input type="password" id="edit_new_password" name="new_password" class="form-control" minlength="8">
                <div class="form-help"><?php echo e(t('admin_users.help_leave_blank')); ?></div>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input type="checkbox" id="edit_is_admin" name="is_admin" value="1"><span><?php echo e(t('admin_users.administrator')); ?></span></label>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input type="checkbox" id="edit_is_super_admin" name="is_super_admin" value="1"><span><?php echo e(t('admin_users.super_administrator')); ?></span></label>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="submit" name="update_user" class="btn btn-primary"><?php echo e(t('admin_users.save_changes_btn')); ?></button>
                <button type="button" class="btn btn-secondary" data-action="closeEditModal"><?php echo e(t('admin_users.cancel_btn')); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Groups Modal -->
<div id="assignGroupsModal" class="modal">
    <div class="modal-content">
        <span class="close" data-action="closeAssignGroupsModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_users.assign_groups_heading')); ?></h3>
        <p id="assign_groups_username" style="color: #666; margin-bottom: 15px;"></p>
        <form id="assignGroupsForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="assign_user_id" value="">
            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                <?php foreach ($allGroups as $group): ?>
                <div class="form-group" style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0;">
                    <label class="checkbox-label" style="align-items: flex-start;">
                        <input type="checkbox" class="group-checkbox" data-group-id="<?php echo $group['id']; ?>" data-group-name="<?php echo e($group['group_name']); ?>"<?php echo in_array((int)$group['id'], $postureViewGroupIds, true) ? ' data-posture="1"' : ''; ?><?php echo ($group['group_name'] === 'administrator' && !$session->get('is_super_admin')) ? ' disabled title="' . e(t('admin_users.err_only_super_manage_admins')) . '"' : ''; ?> style="margin-top: 3px;">
                        <div>
                            <strong><?php echo e($group['display_name']); ?></strong>
                            <div class="form-help"><?php echo e($group['description']); ?></div>
                        </div>
                    </label>
                </div>
                <?php endforeach; ?>
                <?php if ($postureViewGroupIds): ?>
                    <div id="postureTenantPicker" style="display: none; margin: 0; padding: 10px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px;">
                        <div style="font-size: 13px; font-weight: 600; margin-bottom: 6px;"><?php echo e(t('admin_users.posture_tenants_label')); ?></div>
                        <?php if (!$postureTenants): ?>
                        <div class="form-help"><?php echo e(t('admin_users.posture_no_tenants')); ?></div>
                        <?php else: ?>
                        <?php foreach ($postureTenants as $pt): ?>
                        <label class="checkbox-label" style="margin: 4px 0;">
                            <input type="checkbox" class="posture-tenant-checkbox" value="<?php echo e($pt['key']); ?>">
                            <span><?php echo e($pt['tenant_name'] !== '' ? $pt['tenant_name'] : $pt['tenant_id']); ?> <span style="color: #6b7280; font-size: 12px;">(<?php echo e($pt['integration_type']); ?>, <?php echo e(t('admin_users.posture_tenant_checks', $pt['checks'])); ?>)</span></span>
                        </label>
                        <?php endforeach; ?>
                        <div class="form-help"><?php echo e(t('admin_users.posture_tenants_help')); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn btn-primary" data-action="saveGroupAssignments"><?php echo e(t('admin_users.save_assignments_btn')); ?></button>
                <button type="button" class="btn btn-secondary" data-action="closeAssignGroupsModal"><?php echo e(t('admin_users.cancel_btn')); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Delete User Modal -->
<div id="deleteUserModal" class="modal">
    <div class="modal-content" style="max-width: 550px;">
        <span class="close" data-action="closeDeleteUserModal">&times;</span>
        <h3 style="margin-top: 0; color: #dc2626;"><?php echo e(t('admin_users.remove_user')); ?></h3>
        <p id="delete_user_info" style="color: #666; margin-bottom: 15px;"></p>
        <p id="delete_user_departure" style="font-size: 13px; color: #374151; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px;"><?php echo e(t('admin_users.departure_note')); ?></p>

        <div id="delete_user_vendors_section" style="display: none; margin-bottom: 20px;">
            <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; padding: 15px; margin-bottom: 15px;">
                <div style="display: flex; align-items: start; gap: 10px;">
                    <span style="font-size: 20px;">⚠️</span>
                    <div>
                        <strong style="color: #92400e;"><?php echo e(t('admin_users.has_vendors_title')); ?></strong>
                        <p style="margin: 5px 0 0; font-size: 13px; color: #78350f;">
                            <?php echo e(t('admin_users.remove_reassign_prompt')); ?>
                        </p>
                    </div>
                </div>
            </div>

            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 15px; margin-bottom: 15px;">
                <h4 style="margin: 0 0 10px; font-size: 14px; color: #333;"><?php echo e(t('admin_users.vendors_created_heading')); ?></h4>
                <div id="delete_user_vendor_list" style="max-height: 150px; overflow-y: auto; font-size: 13px; color: #666;"></div>
            </div>

            <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 15px; margin-bottom: 15px;" id="delete_user_stakeholder_section">
                <h4 style="margin: 0 0 10px; font-size: 14px; color: #333;"><?php echo e(t('admin_users.stakeholder_assignments_heading')); ?></h4>
                <div id="delete_user_stakeholder_list" style="max-height: 100px; overflow-y: auto; font-size: 13px; color: #666;"></div>
            </div>

            <div class="form-group">
                <label for="reassign_user_input" style="font-weight: 500;"><?php echo e(t('admin_users.reassign_label')); ?></label>
                <div style="position: relative; margin-top: 5px;">
                    <input type="text" id="reassign_user_input" class="form-control"
                           placeholder="<?php echo e(t('admin_users.reassign_placeholder')); ?>"
                           autocomplete="off"
                           style="padding-right: 30px;">
                    <span id="reassign_clear_btn" data-action="clearReassignUser"
                          style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #999; display: none; font-size: 16px;">&times;</span>
                    <div id="reassign_user_dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; max-height: 200px; overflow-y: auto; background: white; border: 1px solid #ddd; border-top: none; border-radius: 0 0 6px 6px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 1000;">
                    </div>
                </div>
                <div id="reassign_user_selected" style="margin-top: 8px; padding: 8px 12px; background: #dbeafe; border-radius: 4px; display: none; font-size: 13px;">
                    <span style="color: #1e40af;"><?php echo e(t('admin_users.reassigning_to')); ?></span>
                    <strong id="reassign_user_selected_name"></strong>
                    <span data-action="clearReassignUser" style="margin-left: 10px; cursor: pointer; color: #1e40af;">&times; <?php echo e(t('admin_users.remove')); ?></span>
                </div>
                <div style="margin-top: 5px; font-size: 12px; color: #666;">
                    <?php echo e(t('admin_users.remove_reassign_hint')); ?>
                </div>
            </div>
            <!-- User data for typeahead -->
            <script type="application/json" id="reassign_users_data">
            <?php
            $usersForReassign = [];
            foreach ($allUsers as $u) {
                if (empty($u['is_active'])) continue;
                $usersForReassign[] = [
                    'id' => $u['id'],
                    'username' => $u['username'],
                    'full_name' => $u['full_name'],
                    'email' => $u['email']
                ];
            }
            echo json_encode($usersForReassign);
            ?>
            </script>
        </div>

        <div id="delete_user_no_vendors" style="display: none; background: #dcfce7; border: 1px solid #22c55e; border-radius: 6px; padding: 15px; margin-bottom: 15px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">✓</span>
                <div style="color: #166534; font-size: 13px;">
                    <?php echo e(t('admin_users.remove_no_vendors')); ?>
                </div>
            </div>
        </div>

        <form method="POST" action="admin.php?section=users" id="deleteUserForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="delete_user_id" name="delete_user_id" value="">
            <input type="hidden" id="reassign_user_id" name="reassign_user_id" value="0">
            <input type="hidden" name="delete_user" value="1">

            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <button type="button" class="btn btn-secondary" data-action="closeDeleteUserModal"><?php echo e(t('admin_users.cancel_btn')); ?></button>
                <button type="submit" class="btn" style="background: #dc2626; color: white;" id="confirmDeleteBtn"><?php echo e(t('admin_users.remove_user')); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Hidden form for impersonation -->
<form id="impersonateForm" method="POST" action="admin.php?section=users" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" id="impersonate_target_user_id" name="target_user_id" value="">
    <input type="hidden" name="impersonate_user" value="1">
</form>

