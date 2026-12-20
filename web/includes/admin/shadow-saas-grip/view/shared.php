<?php /*
   includes/admin/shadow-saas-grip.php: Shared cards: scheduled rehydration and the Zscaler connection. Included in
   place; runs in the page's scope.
*/ ?>
<!-- ============================================================ -->
<!-- Shared across providers: Scheduled Rehydration + Zscaler.     -->
<!-- Always visible regardless of the selected provider tab.       -->
<!-- ============================================================ -->
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.sched_rehydration_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6; margin-top: -4px;"><?php echo t('admin_shadow-saas-grip.sched_rehydration_intro'); ?></p>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="grip_form" value="schedule">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="rehydrate_enabled" value="1" <?php echo $rehydrateEnabled === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.enable_scheduled_rehydration')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.sched_enable_help')); ?></div>
        </div>
        <div class="form-group" style="max-width: 400px;">
            <label for="rehydrate_schedule"><?php echo e(t('admin_shadow-saas-grip.schedule_cron_label')); ?></label>
            <input type="text" id="rehydrate_schedule" name="rehydrate_schedule" class="form-control" style="font-family: monospace;" value="<?php echo e($rehydrateSchedule); ?>" placeholder="0 2 * * *">
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.schedule_help_prefix')); ?><strong><?php echo e(describeCron($rehydrateSchedule)); ?></strong><?php echo t('admin_shadow-saas-grip.schedule_help_suffix'); ?></div>
        </div>
        <div class="form-group" style="margin-top: 18px;">
            <label class="checkbox-label">
                <input type="checkbox" name="discovery_enabled" value="1" <?php echo $discoveryEnabled === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.enable_discovery')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.discovery_help')); ?></div>
        </div>
        <div class="form-group" style="max-width: 400px;">
            <label for="discovery_schedule"><?php echo e(t('admin_shadow-saas-grip.discovery_cron_label')); ?></label>
            <input type="text" id="discovery_schedule" name="discovery_schedule" class="form-control" style="font-family: monospace;" value="<?php echo e($discoverySchedule); ?>" placeholder="*/15 * * * *">
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.schedule_help_prefix')); ?><strong><?php echo e(describeCron($discoverySchedule)); ?></strong><?php if ($discoveryLast): ?> &middot; <?php echo e(t('admin_shadow-saas-grip.discovery_last_run', date('M j, Y H:i', strtotime($discoveryLast['started_at'])), (string)$discoveryLast['status'], (int)$discoveryLast['success_count'])); ?><?php endif; ?></div>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 14px; align-items: center; flex-wrap: wrap;">
            <button type="submit" name="update_grip" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.save_schedule_button')); ?></button>
            <button type="submit" name="run_grip_now" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shadow-saas-grip.run_now_confirm')); ?>"><?php echo e(t('admin_shadow-saas-grip.run_now_button')); ?></button>
        </div>
    </form>
</div>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.zscaler_connection_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6; margin-top: -4px;"><?php echo t('admin_shadow-saas-grip.zscaler_intro'); ?></p>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="zscaler_form" value="connection">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="zscaler_enabled" value="1" <?php echo ($zscalerCfg['enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.enable_zscaler')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.zscaler_enable_help')); ?></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="zscaler_api_url"><?php echo e(t('admin_shadow-saas-grip.api_url_label')); ?></label>
                <input type="text" id="zscaler_api_url" name="zscaler_api_url" class="form-control" value="<?php echo e($zscalerCfg['api_url'] ?? ''); ?>" placeholder="https://api.zsapi.net">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.zscaler_api_url_help'); ?></div>
            </div>
            <div class="form-group">
                <label for="zscaler_vanity_domain"><?php echo e(t('admin_shadow-saas-grip.zscaler_vanity_label')); ?></label>
                <input type="text" id="zscaler_vanity_domain" name="zscaler_vanity_domain" class="form-control" value="<?php echo e($zscalerCfg['vanity_domain'] ?? ''); ?>" placeholder="fairtprm.zslogin.net">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.zscaler_vanity_help'); ?></div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="zscaler_username"><?php echo e(t('admin_shadow-saas-grip.client_id_label')); ?></label>
                <input type="text" id="zscaler_username" name="zscaler_username" class="form-control" value="<?php echo e($zscalerCfg['username'] ?? ''); ?>" placeholder="<?php echo e(t('admin_shadow-saas-grip.zscaler_username_placeholder')); ?>" autocomplete="off">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.zscaler_username_help'); ?></div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="zscaler_password"><?php echo e(t('admin_shadow-saas-grip.client_secret_label')); ?></label>
                <input type="password" id="zscaler_password" name="zscaler_password" class="form-control" placeholder="<?php echo !empty($zscalerCfg['password']) ? '••••••••••••••••' : e(t('admin_shadow-saas-grip.zscaler_password_placeholder')); ?>" autocomplete="new-password">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.zscaler_password_help'); ?></div>
            </div>
            <div class="form-group">
                <label for="zscaler_url_category"><?php echo e(t('admin_shadow-saas-grip.url_category_label')); ?></label>
                <input type="text" id="zscaler_url_category" name="zscaler_url_category" class="form-control" value="<?php echo e($zscalerCfg['url_category'] ?? ''); ?>" placeholder="URL_CATEGORY_BLOCK_SHADOW_SAAS_BLOCK">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.url_category_help'); ?></div>
            </div>
        </div>
        <details style="margin-top: 4px;">
            <summary style="cursor: pointer; color: #6b7280; font-size: 13px;"><?php echo e(t('admin_shadow-saas-grip.legacy_auth_summary')); ?></summary>
            <div class="form-group" style="margin-top: 10px;">
                <label for="zscaler_api_key"><?php echo e(t('admin_shadow-saas-grip.api_key_label')); ?></label>
                <input type="password" id="zscaler_api_key" name="zscaler_api_key" class="form-control" placeholder="<?php echo !empty($zscalerCfg['api_key']) ? '••••••••••••••••' : e(t('admin_shadow-saas-grip.zscaler_api_key_placeholder')); ?>" autocomplete="new-password">
                <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.zscaler_api_key_help')); ?></div>
            </div>
        </details>
        <div style="display: flex; gap: 10px; margin-top: 8px;">
            <button type="submit" name="update_zscaler" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.save_configuration')); ?></button>
            <button type="submit" name="test_zscaler_connection" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.test_connection')); ?></button>
        </div>
    </form>
</div>

