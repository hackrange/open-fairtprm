<?php /*
   includes/admin/api-tokens.php: Edit Token: settings, IP allowlist and token info. Included in place; runs in the
   page's scope.
*/ ?>
<!-- Edit Token -->
<div class="card">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.edit_token_prefix')); ?> <?php echo e($editToken['name']); ?> <span style="font-weight:400;font-size:12px;color:#6b7280;">(<?php echo e($editToken['token_prefix']); ?>...)</span></h3>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="api_action" value="edit_token">
        <input type="hidden" name="token_id" value="<?php echo $editToken['id']; ?>">

        <div class="form-row">
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_token_name')); ?></label>
                <input type="text" name="token_name" class="form-control" required value="<?php echo e($editToken['name']); ?>">
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_api_user')); ?></label>
                <select name="token_user_id" class="form-control">
                    <?php foreach ($activeUsers as $u): ?>
                    <option value="<?php echo $u['id']; ?>" <?php echo $u['id'] == $editToken['user_id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?> (<?php echo e($u['email']); ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_description')); ?></label>
            <textarea name="token_description" class="form-control" rows="2"><?php echo e($editToken['description'] ?? ''); ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_access_scope')); ?></label>
                <select name="token_scope" class="form-control">
                    <option value="read" <?php echo $editToken['scope'] === 'read' ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.scope_read')); ?></option>
                    <option value="read_write" <?php echo $editToken['scope'] === 'read_write' ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.scope_read_write')); ?></option>
                </select>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_module_access')); ?></label>
                <?php $currentModules = json_decode($editToken['module_access'] ?? '["both"]', true) ?: ['both']; ?>
                <select name="module_access[]" class="form-control" multiple size="4">
                    <option value="both" <?php echo in_array('both', $currentModules) ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.module_both')); ?></option>
                    <option value="tprm" <?php echo in_array('tprm', $currentModules) ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.module_tprm')); ?></option>
                    <option value="grc" <?php echo in_array('grc', $currentModules) ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.module_grc')); ?></option>
                    <option value="clm" <?php echo in_array('clm', $currentModules) ? 'selected' : ''; ?>><?php echo e(t('admin_api-tokens.module_clm')); ?></option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_rate_limit')); ?></label>
                <input type="number" name="rate_limit" class="form-control" value="<?php echo (int)$editToken['rate_limit_per_minute']; ?>" min="1" max="1000">
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_api-tokens.label_expiration')); ?></label>
                <input type="datetime-local" name="expires_at" class="form-control" value="<?php echo $editToken['expires_at'] ? date('Y-m-d\TH:i', strtotime($editToken['expires_at'])) : ''; ?>">
                <div class="form-help"><?php echo e(t('admin_api-tokens.help_no_expiration')); ?></div>
            </div>
        </div>

        <div style="display:flex;gap:10px;margin-top:10px;">
            <button type="submit" class="btn btn-primary"><?php echo e(t('admin_api-tokens.btn_save_changes')); ?></button>
            <a href="admin.php?section=api-management&api_tab=tokens" class="btn btn-secondary"><?php echo e(t('admin_api-tokens.btn_cancel')); ?></a>
        </div>
    </form>
</div>

<!-- IP Whitelist -->
<div class="card" style="margin-top:20px;">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.ip_whitelist_heading')); ?></h3>
    <?php if (!empty($editTokenIps)): ?>
    <table style="width:100%;border-collapse:collapse;margin-bottom:16px;">
        <thead><tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
            <th style="padding:10px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_ip_address')); ?></th>
            <th style="padding:10px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_label')); ?></th>
            <th style="padding:10px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_added')); ?></th>
            <th style="padding:10px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_action')); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($editTokenIps as $tip): ?>
        <tr style="border-bottom:1px solid #e5e7eb;">
            <td style="padding:10px;font-family:monospace;"><?php echo e($tip['ip_address']); ?></td>
            <td style="padding:10px;"><?php echo e($tip['label'] ?? ''); ?></td>
            <td style="padding:10px;font-size:12px;"><?php echo e(date('M j, Y', strtotime($tip['created_at']))); ?></td>
            <td style="padding:10px;">
                <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('admin_api-tokens.confirm_remove_ip')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="api_action" value="remove_ip">
                    <input type="hidden" name="ip_id" value="<?php echo $tip['id']; ?>">
                    <button type="submit" style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;"><?php echo e(t('admin_api-tokens.action_remove')); ?></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="color:#9ca3af;font-size:13px;margin-bottom:16px;"><?php echo e(t('admin_api-tokens.no_ips')); ?></p>
    <?php endif; ?>
    <form method="POST" action="admin.php?section=api-management&edit_token=<?php echo $editToken['id']; ?>" style="display:flex;gap:10px;align-items:end;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="api_action" value="add_ip">
        <input type="hidden" name="token_id" value="<?php echo $editToken['id']; ?>">
        <div style="flex:1;">
            <label style="font-size:12px;display:block;margin-bottom:4px;"><?php echo e(t('admin_api-tokens.label_ip_single')); ?></label>
            <input type="text" name="ip_address" class="form-control" placeholder="192.168.1.100" required pattern="^[0-9a-fA-F.:]+$">
        </div>
        <div style="flex:1;">
            <label style="font-size:12px;display:block;margin-bottom:4px;"><?php echo e(t('admin_api-tokens.label_ip_label_optional')); ?></label>
            <input type="text" name="ip_label" class="form-control" placeholder="<?php echo e(t('admin_api-tokens.placeholder_office_gateway')); ?>">
        </div>
        <button type="submit" class="btn btn-primary" style="height:38px;"><?php echo e(t('admin_api-tokens.btn_add_ip')); ?></button>
    </form>
</div>

<!-- Token Info -->
<div class="card" style="margin-top:20px;">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.token_info_heading')); ?></h3>
    <table style="font-size:13px;">
        <tr><td style="padding:6px 20px 6px 0;color:#6b7280;font-weight:500;"><?php echo e(t('admin_api-tokens.info_status')); ?></td><td><?php echo $editToken['is_active'] ? '<span style="color:#059669;">' . t('admin_api-tokens.status_active') . '</span>' : '<span style="color:#dc2626;">' . t('admin_api-tokens.status_revoked') . '</span>'; ?></td></tr>
        <tr><td style="padding:6px 20px 6px 0;color:#6b7280;font-weight:500;"><?php echo e(t('admin_api-tokens.info_created')); ?></td><td><?php echo e(date('M j, Y g:i A', strtotime($editToken['created_at']))); ?></td></tr>
        <tr><td style="padding:6px 20px 6px 0;color:#6b7280;font-weight:500;"><?php echo e(t('admin_api-tokens.info_last_used')); ?></td><td><?php echo $editToken['last_used_at'] ? e(date('M j, Y g:i A', strtotime($editToken['last_used_at']))) : t('admin_api-tokens.never_used'); ?></td></tr>
        <tr><td style="padding:6px 20px 6px 0;color:#6b7280;font-weight:500;"><?php echo e(t('admin_api-tokens.info_last_ip')); ?></td><td style="font-family:monospace;"><?php echo e($editToken['last_used_ip'] ?? 'N/A'); ?></td></tr>
        <tr><td style="padding:6px 20px 6px 0;color:#6b7280;font-weight:500;"><?php echo e(t('admin_api-tokens.info_total_requests')); ?></td><td><?php echo number_format((int)$editToken['request_count']); ?></td></tr>
    </table>
</div>

