<?php /*
   includes/admin/shadow-saas-grip.php: HERO tab: connection, last sync, mirror tables, API reference, about.
   Included in place; runs in the page's scope.
*/ ?>
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.hero_connection_heading')); ?></h3>
    <p id="heroNotAffiliated" style="font-size: 13px; color: #6b7280; margin: 0 0 16px 0;"><?php echo e(t('admin_srs.third_party_notice', 'HERO', 'HERO Security')); ?></p>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="hero_enabled" value="1" <?php echo ($heroCfg['enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.enable_hero')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.hero_enable_help')); ?></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="hero_base_url"><?php echo e(t('admin_shadow-saas-grip.hero_base_url_label')); ?></label>
                <input type="text" id="hero_base_url" name="hero_base_url" class="form-control" value="<?php echo e($heroCfg['base_url'] ?? ''); ?>" placeholder="https://api.herosecurity.ai/stable">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.hero_base_url_help'); ?></div>
            </div>
            <div class="form-group">
                <label for="hero_client_id"><?php echo e(t('admin_shadow-saas-grip.client_id_label')); ?></label>
                <input type="text" id="hero_client_id" name="hero_client_id" class="form-control" value="<?php echo e($heroCfg['client_id'] ?? ''); ?>" placeholder="hero_xxxxxxxxxxxxxxxx" autocomplete="off">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.hero_client_id_help'); ?></div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="hero_client_secret"><?php echo e(t('admin_shadow-saas-grip.client_secret_label')); ?></label>
                <input type="password" id="hero_client_secret" name="hero_client_secret" class="form-control" placeholder="<?php echo !empty($heroCfg['client_secret']) ? '••••••••••••••••' : e(t('admin_shadow-saas-grip.hero_client_secret_placeholder')); ?>" autocomplete="new-password">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.hero_client_secret_help'); ?></div>
            </div>
        </div>
        <details style="margin-top: 4px;">
            <summary style="cursor: pointer; color: #6b7280; font-size: 13px;"><?php echo e(t('admin_shadow-saas-grip.sync_pacing_summary')); ?></summary>
            <p class="form-help" style="margin: 8px 0;"><?php echo e(t('admin_shadow-saas-grip.hero_pacing_help')); ?></p>
            <div class="form-row">
                <div class="form-group">
                    <label for="hero_throttle_ms"><?php echo e(t('admin_shadow-saas-grip.hero_throttle_label')); ?></label>
                    <input type="number" id="hero_throttle_ms" name="hero_throttle_ms" class="form-control" min="0" max="10000" step="50" value="<?php echo e($heroCfg['throttle_ms'] ?? '1100'); ?>">
                    <div class="form-help"><?php echo t('admin_shadow-saas-grip.hero_throttle_help'); ?></div>
                </div>
                <div class="form-group">
                    <label for="hero_users_timeout"><?php echo e(t('admin_shadow-saas-grip.hero_timeout_label')); ?></label>
                    <input type="number" id="hero_users_timeout" name="hero_users_timeout" class="form-control" min="5" max="120" value="<?php echo e($heroCfg['users_timeout'] ?? '15'); ?>">
                    <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.hero_timeout_help')); ?></div>
                </div>
            </div>
        </details>
        <div style="display: flex; gap: 10px; margin-top: 8px;">
            <button type="submit" name="update_hero" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.save_configuration')); ?></button>
            <button type="submit" name="test_hero_connection" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.test_connection')); ?></button>
        </div>
    </form>
</div>

<?php if ($heroLastSync): ?>
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.last_sync_heading')); ?></h3>
    <table>
        <tr><th style="width: 220px;"><?php echo e(t('admin_shadow-saas-grip.th_started')); ?></th><td><?php echo e($heroLastSync['started_at']); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_finished')); ?></th><td><?php echo $heroLastSync['finished_at'] ? e($heroLastSync['finished_at']) : t('admin_shadow-saas-grip.still_running'); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_trigger')); ?></th><td><?php echo e($heroLastSync['trigger_source']); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_status')); ?></th><td><span class="badge <?php echo $heroLastSync['status'] === 'success' ? 'badge-success' : ($heroLastSync['status'] === 'error' ? 'badge-danger' : 'badge-blue'); ?>"><?php echo e($heroLastSync['status']); ?></span></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_vendors')); ?></th><td><?php echo (int)$heroLastSync['vendors_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_users')); ?></th><td><?php echo (int)$heroLastSync['users_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_issues')); ?></th><td><?php echo (int)$heroLastSync['issues_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_shadow_saas_upserts')); ?></th><td><?php echo (int)$heroLastSync['shadow_saas_upserted']; ?></td></tr>
        <?php if (!empty($heroLastSync['error_message'])): ?>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_error')); ?></th><td style="color: #991b1b;"><?php echo e($heroLastSync['error_message']); ?></td></tr>
        <?php endif; ?>
    </table>
    <?php if (($heroLastSync['status'] ?? '') === 'running'): ?>
    <form method="POST" action="admin.php?section=shadow-saas" style="margin-top: 12px;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="sync_provider" value="hero">
        <button type="submit" name="abort_shadow_sync" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shadow-saas-grip.abort_hero_confirm')); ?>"><?php echo e(t('admin_shadow-saas-grip.stop_sync_button')); ?></button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.mirror_tables_heading')); ?></h3>
    <table>
        <thead><tr><th><?php echo e(t('admin_shadow-saas-grip.th_table')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_rows')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_description')); ?></th><th style="width: 100px;"><?php echo e(t('admin_shadow-saas-grip.th_actions')); ?></th></tr></thead>
        <tbody>
            <tr><td><code>shadow_saas_hero_vendors</code></td><td><?php echo number_format($heroCounts['vendors']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.hero_mirror_vendors_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_hero_vendors"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_hero_vendors<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
            <tr><td><code>shadow_saas_hero_issues</code></td><td><?php echo number_format($heroCounts['issues']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.hero_mirror_issues_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_hero_issues"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_hero_issues<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
            <tr><td><code>shadow_saas_hero_users</code></td><td><?php echo number_format($heroCounts['users']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.hero_mirror_users_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_hero_users"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_hero_users<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
        </tbody>
    </table>
</div>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.api_reference_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;"><?php echo t('admin_shadow-saas-grip.hero_api_reference_intro'); ?></p>
    <table>
        <thead><tr><th><?php echo e(t('admin_shadow-saas-grip.th_method')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_path')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_purpose')); ?></th></tr></thead>
        <tbody>
            <tr><td><span class="badge badge-blue">POST</span></td><td><code>/v1/auth/token</code></td><td><?php echo e(t('admin_shadow-saas-grip.hero_ep_auth')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/v1/vendors</code></td><td><?php echo t('admin_shadow-saas-grip.hero_ep_vendors_list'); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/v1/vendors/{domain}</code></td><td><?php echo e(t('admin_shadow-saas-grip.hero_ep_vendor_get')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/v1/vendors/{domain}/users</code></td><td><?php echo e(t('admin_shadow-saas-grip.hero_ep_vendor_users')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/v1/issues</code></td><td><?php echo e(t('admin_shadow-saas-grip.hero_ep_issues_list')); ?></td></tr>
        </tbody>
    </table>
    <div style="display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap;">
        <a href="reference-doc.php?file=hero-openapi.yaml" target="_blank" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.view_openapi')); ?></a>
        <a href="reference-doc.php?file=hero-openapi.yaml&amp;download=1" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.download_swagger_yaml')); ?></a>
        <a href="https://herosecurity.ai/" target="_blank" rel="noopener" class="btn btn-secondary"><?php echo t('admin_shadow-saas-grip.hero_security_link'); ?></a>
    </div>
    <div class="form-help" style="margin-top: 10px;"><?php echo t('admin_shadow-saas-grip.hero_auth_help'); ?></div>
</div>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.about_hero_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;">
        <?php echo t('admin_shadow-saas-grip.about_hero_body'); ?>
    </p>
</div>
