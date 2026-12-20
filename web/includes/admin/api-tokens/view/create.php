<?php /*
   includes/admin/api-tokens.php: Create Token form. Included in place; runs in the page's scope.
*/ ?>
<!-- Create Token -->
<div class="card">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.create_heading')); ?></h3>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="api_action" value="create_token">

        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_token_name')); ?></label>
            <input type="text" name="token_name" class="form-control" required placeholder="<?php echo e(t('admin_api-tokens.placeholder_token_name')); ?>">
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_description')); ?></label>
            <textarea name="token_description" class="form-control" rows="2" placeholder="<?php echo e(t('admin_api-tokens.placeholder_description')); ?>"></textarea>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_access_scope')); ?></label>
            <select name="token_scope" class="form-control">
                <option value="read"><?php echo e(t('admin_api-tokens.scope_read')); ?></option>
                <option value="read_write"><?php echo e(t('admin_api-tokens.scope_read_write')); ?></option>
            </select>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_module_access')); ?></label>
            <select name="module_access[]" class="form-control" multiple size="4">
                <option value="both" selected><?php echo e(t('admin_api-tokens.module_both')); ?></option>
                <option value="tprm"><?php echo e(t('admin_api-tokens.module_tprm')); ?></option>
                <option value="grc"><?php echo e(t('admin_api-tokens.module_grc')); ?></option>
                <option value="clm"><?php echo e(t('admin_api-tokens.module_clm')); ?></option>
            </select>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_api_user')); ?></label>
            <select name="token_user_id" class="form-control">
                <?php foreach ($activeUsers as $u): ?>
                <option value="<?php echo $u['id']; ?>" <?php echo $u['id'] == $user['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?> (<?php echo e($u['email']); ?>)</option>
                <?php endforeach; ?>
            </select>
            <div class="form-help"><?php echo e(t('admin_api-tokens.help_token_user')); ?></div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_rate_limit')); ?></label>
            <input type="number" name="rate_limit" class="form-control" value="60" min="1" max="1000">
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_expiration_optional')); ?></label>
            <input type="datetime-local" name="expires_at" class="form-control">
            <div class="form-help"><?php echo e(t('admin_api-tokens.help_no_expiration')); ?></div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_api-tokens.label_whitelisted_ips')); ?></label>
            <textarea name="allowed_ips" class="form-control" rows="4" required placeholder="192.168.1.100&#10;10.0.0.5&#10;2001:db8::1"></textarea>
            <div class="form-help"><?php echo e(t('admin_api-tokens.help_no_cidr')); ?></div>
        </div>

        <button type="submit" class="btn btn-primary"><?php echo e(t('admin_api-tokens.btn_create_token')); ?></button>
    </form>
</div>

