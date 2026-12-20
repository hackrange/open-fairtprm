<?php /*
   includes/admin/shadow-saas-grip.php: Grip tab: connection, privacy review, last sync, mirror tables, write-back,
   API reference, about. Included in place; runs in the page's scope.
*/ ?>
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.grip_connection_heading')); ?></h3>
    <p id="gripNotAffiliated" style="font-size: 13px; color: #6b7280; margin: 0 0 16px 0;"><?php echo e(t('admin_srs.third_party_notice', 'Grip', 'Grip Security')); ?></p>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="grip_form" value="connection">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="grip_enabled" value="1" <?php echo ($gripCfg['enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.enable_grip')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.grip_enable_help')); ?></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="grip_base_url"><?php echo e(t('admin_shadow-saas-grip.grip_base_url_label')); ?></label>
                <input type="text" id="grip_base_url" name="grip_base_url" class="form-control" value="<?php echo e($gripCfg['base_url'] ?? ''); ?>" placeholder="https://tenant.dep.grip.security/public/saas">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.grip_base_url_help'); ?></div>
            </div>
            <div class="form-group">
                <label for="grip_api_token"><?php echo e(t('admin_shadow-saas-grip.api_token_label')); ?></label>
                <input type="password" id="grip_api_token" name="grip_api_token" class="form-control" placeholder="<?php echo !empty($gripCfg['api_token']) ? '••••••••••••••••' : e(t('admin_shadow-saas-grip.enter_admin_api_key')); ?>">
                <div class="form-help"><?php echo t('admin_shadow-saas-grip.api_token_help'); ?></div>
            </div>
        </div>
        <div class="form-group" style="margin-top: 4px;">
            <label class="checkbox-label">
                <input type="checkbox" name="grip_breach_sync_enabled" value="1" <?php echo ($gripCfg['breach_sync_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo t('admin_shadow-saas-grip.flow_grip_breach_label'); ?></span>
            </label>
            <div class="form-help"><?php echo t('admin_shadow-saas-grip.grip_breach_help'); ?></div>
        </div>
        <div class="form-group" style="margin-top: 4px;">
            <label class="checkbox-label">
                <input type="checkbox" name="grip_writeback_enabled" value="1" <?php echo ($gripCfg['writeback_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.writeback_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.writeback_help')); ?></div>
            <label class="checkbox-label" style="margin: 8px 0 0 24px;">
                <input type="checkbox" name="grip_writeback_privacy_labels" value="1" <?php echo ($gripCfg['writeback_privacy_labels'] ?? '1') !== '0' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.writeback_privacy_label')); ?></span>
            </label>
            <div class="form-help" style="margin-left: 24px;"><?php echo e(t('admin_shadow-saas-grip.writeback_privacy_help')); ?></div>
        </div>
        <div class="form-group" style="margin-top: 4px;">
            <label for="grip_data_source"><?php echo e(t('admin_shadow-saas-grip.data_source_label')); ?></label>
            <?php $gripSrc = (($gripCfg['data_source'] ?? 'live') === 'local') ? 'local' : 'live'; ?>
            <select id="grip_data_source" name="grip_data_source" class="form-control">
                <option value="live"  <?php echo $gripSrc === 'live'  ? 'selected' : ''; ?>><?php echo e(t('admin_shadow-saas-grip.data_source_live')); ?></option>
                <option value="local" <?php echo $gripSrc === 'local' ? 'selected' : ''; ?>><?php echo e(t('admin_shadow-saas-grip.data_source_local')); ?></option>
            </select>
            <div class="form-help"><?php echo t('admin_shadow-saas-grip.data_source_help'); ?></div>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 8px;">
            <button type="submit" name="update_grip" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.save_configuration')); ?></button>
            <button type="submit" name="test_grip_connection" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.test_connection')); ?></button>
        </div>
    </form>
</div>

<div class="card" id="vendor-privacy-card">
    <h3><?php echo e(t('admin_shadow-saas-grip.privacy_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6; margin-top: -4px;"><?php echo e(t('admin_shadow-saas-grip.privacy_intro')); ?></p>
    <?php if ($aiBudgetLimit > 0 && ($aiBudgetUsed >= 1 || ($aiBudgetPauseBg && $aiBudgetUsed * 100 >= $aiBudgetWarn))): ?>
        <div class="alert alert-warning" id="vendor-privacy-budget" style="margin-bottom: 12px;"><?php echo e(t('admin_shadow-saas-grip.privacy_budget_paused', (int)round(100 * $aiBudgetUsed), AIPlatformService::budgetResetAt())); ?> <a href="admin.php?section=api"><?php echo e(t('admin_shadow-saas-grip.privacy_budget_link')); ?></a></div>
    <?php endif; ?>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="grip_form" value="privacy">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="grip_ai_privacy_enabled" value="1" <?php echo ($gripCfg['ai_privacy_enabled'] ?? '0') === '1' ? 'checked' : ''; ?> <?php echo $aiOn ? '' : 'disabled'; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.privacy_enable_label')); ?></span>
            </label>
            <div class="form-help"><?php if ($aiOn): ?><?php echo e(t('admin_shadow-saas-grip.privacy_enable_help')); ?><?php else: ?><?php echo e(t('admin_shadow-saas-grip.privacy_needs_ai')); ?> <a href="admin.php?section=api"><?php echo e(t('admin_shadow-saas-grip.privacy_ai_settings_link')); ?></a><?php endif; ?></div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
            <div class="form-group">
                <label for="grip_ai_privacy_interval_days"><?php echo e(t('admin_shadow-saas-grip.privacy_interval_label')); ?></label>
                <input type="number" min="7" max="365" id="grip_ai_privacy_interval_days" name="grip_ai_privacy_interval_days" class="form-control" value="<?php echo (int)($gripCfg['ai_privacy_interval_days'] ?? 30) ?: 30; ?>">
            </div>
            <div class="form-group">
                <label for="grip_ai_privacy_daily_cap"><?php echo e(t('admin_shadow-saas-grip.privacy_cap_label')); ?></label>
                <input type="number" min="1" max="5000" id="grip_ai_privacy_daily_cap" name="grip_ai_privacy_daily_cap" class="form-control" value="<?php echo (int)($gripCfg['ai_privacy_daily_cap'] ?? 150) ?: 150; ?>">
            </div>
            <div class="form-group">
                <label for="privacy_schedule"><?php echo e(t('admin_shadow-saas-grip.schedule_cron_label')); ?></label>
                <input type="text" id="privacy_schedule" name="privacy_schedule" class="form-control" style="font-family: monospace;" value="<?php echo e($privacySchedule); ?>" placeholder="30 3 * * *">
                <div class="form-help"><strong><?php echo e(describeCron($privacySchedule)); ?></strong></div>
            </div>
            <div class="form-group">
                <label for="grip_ai_privacy_model"><?php echo e(t('admin_shadow-saas-grip.privacy_model_label')); ?></label>
                <input type="text" id="grip_ai_privacy_model" name="grip_ai_privacy_model" class="form-control" value="<?php echo e($gripCfg['ai_privacy_model'] ?? ''); ?>" placeholder="<?php echo e(AIPlatformService::getInstance()->billingModel([])); ?>">
                <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.privacy_model_help')); ?></div>
            </div>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="grip_ai_privacy_web_search" value="1" <?php echo ($gripCfg['ai_privacy_web_search'] ?? '1') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shadow-saas-grip.privacy_search_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shadow-saas-grip.privacy_search_help')); ?></div>
        </div>
        <?php if ($privacyStats): $ps = $privacyStats; ?>
        <div id="vendor-privacy-stats" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px; margin: 6px 0 12px; font-size: 13px; line-height: 1.7;">
            <div><?php echo e(t('admin_shadow-saas-grip.privacy_stats_coverage', $ps['reviewed'], $ps['scope'], $ps['due'], $ps['privacy_high'], $ps['sharing_high'])); ?></div>
            <div>
                <?php if ($ps['measured']): ?>
                    <?php echo e(t('admin_shadow-saas-grip.privacy_cost_measured', '$' . number_format($ps['cost_per_vendor'], 4), $ps['measured_n'], number_format($ps['avg_in']), number_format($ps['avg_out']))); ?><?php if ($ps['estimated_tokens']): ?> <?php echo e(t('admin_shadow-saas-grip.privacy_cost_estimated_tokens')); ?><?php endif; ?>
                <?php else: ?>
                    <?php echo e(t('admin_shadow-saas-grip.privacy_cost_planning', '$' . number_format($ps['cost_per_vendor'], 4), number_format(VendorPrivacyService::EST_INPUT_TOKENS), number_format(VendorPrivacyService::EST_OUTPUT_TOKENS))); ?>
                <?php endif; ?>
            </div>
            <div><?php echo e(t('admin_shadow-saas-grip.privacy_cost_projection', '$' . number_format($ps['first_pass'], 2), $ps['scope'], '$' . number_format($ps['spend_30d'], 2))); ?></div>
            <div style="color: #6b7280;"><?php echo e(t('admin_shadow-saas-grip.privacy_rates', $ps['model'] !== '' ? $ps['model'] : '-', number_format($ps['prices'][0], 2), number_format($ps['prices'][1], 2), number_format($ps['prices'][2], 2))); ?><?php if (($ps['prices'][3] ?? '') === 'none'): ?> <strong><?php echo e(t('admin_shadow-saas-grip.privacy_rates_missing')); ?></strong><?php endif; ?> <a href="admin.php?section=api"><?php echo e(t('admin_shadow-saas-grip.privacy_rates_link')); ?></a></div>
            <?php if ($privacyRunning): ?><div id="vendor-privacy-running" style="color: #92400e; font-weight: 600;"><?php echo e(t('vendor-privacy.running', $privacyProgress)); ?></div><?php endif; ?>
            <?php if ($privacyLast): ?><div style="color: #6b7280;"><?php echo e(t('admin_shadow-saas-grip.discovery_last_run', date('M j, Y H:i', strtotime($privacyLast['started_at'])), (string)$privacyLast['status'], (int)$privacyLast['success_count'])); ?></div><?php endif; ?>
        </div>
        <?php endif; ?>
        <div style="display: flex; gap: 10px; margin-top: 8px; flex-wrap: wrap;">
            <button type="submit" name="update_grip" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.save_configuration')); ?></button>
            <button type="submit" name="run_privacy_now" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shadow-saas-grip.privacy_run_confirm')); ?>" ><?php echo e(t('admin_shadow-saas-grip.privacy_run_button')); ?></button>
            <?php if ($privacyNotReady !== null): ?><span class="form-help" id="vendor-privacy-not-ready" style="align-self:center;"><?php echo e(t('vendor-privacy.not_ready_' . $privacyNotReady)); ?></span><?php endif; ?>
        </div>
    </form>
</div>

<?php if ($lastSync): ?>
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.last_sync_heading')); ?></h3>
    <table>
        <tr><th style="width: 220px;"><?php echo e(t('admin_shadow-saas-grip.th_started')); ?></th><td><?php echo e($lastSync['started_at']); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_finished')); ?></th><td><?php echo $lastSync['finished_at'] ? e($lastSync['finished_at']) : t('admin_shadow-saas-grip.still_running'); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_trigger')); ?></th><td><?php echo e($lastSync['trigger_source']); ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_status')); ?></th><td><span class="badge <?php echo $lastSync['status'] === 'success' ? 'badge-success' : ($lastSync['status'] === 'error' ? 'badge-danger' : 'badge-blue'); ?>"><?php echo e($lastSync['status']); ?></span></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_saas_apps')); ?></th><td><?php echo (int)$lastSync['apps_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_users')); ?></th><td><?php echo (int)$lastSync['users_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_alerts')); ?></th><td><?php echo (int)$lastSync['alerts_fetched']; ?></td></tr>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_shadow_saas_upserts')); ?></th><td><?php echo (int)$lastSync['shadow_saas_upserted']; ?></td></tr>
        <?php if ((int)($lastSync['roster_total'] ?? 0) > 0): ?>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_rosters_hydrated')); ?></th><td><?php echo number_format((int)$lastSync['roster_done']) . ' / ' . number_format((int)$lastSync['roster_total']) . t('admin_shadow-saas-grip.apps_with_users_suffix'); ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($lastSync['error_message'])): ?>
        <tr><th><?php echo e(t('admin_shadow-saas-grip.th_error')); ?></th><td style="color: #991b1b;"><?php echo e($lastSync['error_message']); ?></td></tr>
        <?php endif; ?>
    </table>

    <?php
    // Total rows currently held across all locally-served Grip mirror tables.
    $gripLocalRows = $counts['apps'] + $counts['users'] + $counts['alerts'] + $counts['app_users'];
    ?>
    <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #eee;">
        <form method="POST" action="admin.php?section=shadow-saas" style="margin: 0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <button type="submit" name="truncate_grip_data"
                    data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_all_confirm')); ?>"
                    style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:8px 16px;font-size:13px;border-radius:4px;cursor:pointer;font-weight:600;white-space:nowrap;">
                <?php echo e(t('admin_shadow-saas-grip.truncate_data_button')); ?>
            </button>
            <span style="color:#6b7280;font-size:12px;">
                <?php echo t('admin_shadow-saas-grip.truncate_hint_line1'); ?>
                <?php echo e(t('admin_shadow-saas-grip.currently_holding_prefix')); ?><?php echo number_format($gripLocalRows); ?><?php echo e(t('admin_shadow-saas-grip.mirror_row_suffix')); ?><?php echo $gripLocalRows === 1 ? '' : 's'; ?>.
            </span>
        </form>
    </div>

    <?php if (($lastSync['status'] ?? '') === 'running'):
        $rDone  = (int)($lastSync['roster_done'] ?? 0);
        $rTotal = (int)($lastSync['roster_total'] ?? 0);
        $rPct   = $rTotal > 0 ? min(100, (int)floor($rDone * 100 / $rTotal)) : 0;
    ?>
    <!-- Live roster-hydration progress. Polls the JSON status endpoint while the
         sync runs and reloads the card when it finishes. -->
    <div id="grip-sync-progress" style="margin-top: 16px;">
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px;">
            <span style="font-size:13px;color:#374151;font-weight:600;"><?php echo e(t('admin_shadow-saas-grip.hydrating_rosters')); ?></span>
            <span id="grip-sync-progress-label" style="font-size:13px;color:#374151;font-variant-numeric:tabular-nums;">
                <?php echo $rTotal > 0 ? ($rPct . '% (' . number_format($rDone) . ' / ' . number_format($rTotal) . ' apps)') : e(t('admin_shadow-saas-grip.starting')); ?>
            </span>
        </div>
        <div style="height:10px;background:#e5e7eb;border-radius:5px;overflow:hidden;">
            <div id="grip-sync-progress-bar" style="height:100%;width:<?php echo $rPct; ?>%;background:#2563eb;border-radius:5px;transition:width .4s ease;"></div>
        </div>
    </div>
    <form method="POST" action="admin.php?section=shadow-saas" style="margin-top: 12px;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="sync_provider" value="grip">
        <button type="submit" name="abort_shadow_sync" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shadow-saas-grip.abort_grip_confirm')); ?>"><?php echo e(t('admin_shadow-saas-grip.stop_sync_button')); ?></button>
    </form>
    <script nonce="<?php echo cspNonce(); ?>">
    (function () {
        var bar = document.getElementById('grip-sync-progress-bar');
        var label = document.getElementById('grip-sync-progress-label');
        if (!bar || !label) return;
        var timer = setInterval(function () {
            fetch('admin.php?section=shadow-saas&grip_sync_status=1', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d) return;
                    // Sync finished (or aborted/errored) -> refresh to show final card.
                    if (!d.running) { clearInterval(timer); window.location.reload(); return; }
                    var pct = (d.percent === null || d.percent === undefined) ? 0 : d.percent;
                    bar.style.width = pct + '%';
                    label.textContent = (d.total > 0)
                        ? (pct + '% (' + d.done.toLocaleString() + ' / ' + d.total.toLocaleString() + ' apps)')
                        : <?php echo json_encode(t('admin_shadow-saas-grip.starting')); ?>;
                })
                .catch(function () { /* transient — keep polling */ });
        }, 2500);
    })();
    </script>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.mirror_tables_heading')); ?></h3>
    <table>
        <thead><tr><th><?php echo e(t('admin_shadow-saas-grip.th_table')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_rows')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_description')); ?></th><th style="width: 100px;"><?php echo e(t('admin_shadow-saas-grip.th_actions')); ?></th></tr></thead>
        <tbody>
            <tr><td><code>shadow_saas_grip_apps</code></td><td><?php echo number_format($counts['apps']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.mirror_apps_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_grip_apps"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_grip_apps<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
            <tr><td><code>shadow_saas_grip_users</code></td><td><?php echo number_format($counts['users']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.mirror_users_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_grip_users"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_grip_users<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
            <tr><td><code>shadow_saas_grip_alerts</code></td><td><?php echo number_format($counts['alerts']); ?></td><td><?php echo e(t('admin_shadow-saas-grip.mirror_alerts_desc')); ?></td><td><form method="POST" action="admin.php?section=shadow-saas" style="margin:0;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="mirror_table" value="shadow_saas_grip_alerts"><button type="submit" name="truncate_mirror_table" data-confirm="<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_prefix')); ?>shadow_saas_grip_alerts<?php echo e(t('admin_shadow-saas-grip.truncate_confirm_suffix')); ?>" style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 10px;font-size:12px;border-radius:4px;cursor:pointer;white-space:nowrap;"><?php echo e(t('admin_shadow-saas-grip.truncate_button')); ?></button></form></td></tr>
        </tbody>
    </table>
</div>

<?php
// Write-back status: what FairTPRM last wrote into Grip, and primary contacts it
// could not set (the relationship manager is not an email/FairTPRM user, or is
// not a Grip user). Table may not exist before the v2.6.2 update has run.
$wbStats = null; $wbProblems = [];
try {
    $wbStats = $db->fetchOne("SELECT COUNT(*) AS apps,
            SUM(labels IS NOT NULL AND labels != '[]') AS labeled,
            SUM(contact_status = 'set') AS contact_set,
            SUM(contact_status IN ('not_grip_user', 'no_email')) AS contact_unresolved,
            SUM(last_error IS NOT NULL) AS errored,
            MAX(updated_at) AS last_at
        FROM shadow_saas_grip_writeback");
    $wbProblems = $db->fetchAll("SELECT w.contact_status, w.contact_source, w.last_error, v.id AS vendor_id, v.vendor_name
        FROM shadow_saas_grip_writeback w LEFT JOIN vendor_onboarding_requests v ON v.id = w.vendor_id
        WHERE w.contact_status IN ('not_grip_user', 'no_email', 'error') OR w.last_error IS NOT NULL
        ORDER BY w.updated_at DESC LIMIT 25");
} catch (Throwable $e) { $wbStats = null; }
?>
<?php if ($wbStats !== null && ($gripCfg['writeback_enabled'] ?? '0') === '1'): ?>
<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.writeback_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;"><?php echo e(t('admin_shadow-saas-grip.writeback_summary', (int)$wbStats['labeled'], (int)$wbStats['contact_set'], (int)$wbStats['contact_unresolved'], (int)$wbStats['errored'])); ?></p>
    <?php if ($wbProblems): ?>
    <table>
        <thead><tr><th><?php echo e(t('admin_shadow-saas-grip.writeback_th_vendor')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.writeback_th_rm')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.writeback_th_problem')); ?></th></tr></thead>
        <tbody>
        <?php foreach ($wbProblems as $wp): ?>
            <tr>
                <td><?php if (!empty($wp['vendor_id'])): ?><a href="vendor-onboarding.php?id=<?php echo (int)$wp['vendor_id']; ?>"><?php echo e($wp['vendor_name'] ?? ''); ?></a><?php else: ?>—<?php endif; ?></td>
                <td><?php echo e($wp['contact_source'] ?? '—'); ?></td>
                <td><?php echo e(in_array($wp['contact_status'], ['not_grip_user', 'no_email'], true) ? t('admin_shadow-saas-grip.writeback_' . $wp['contact_status']) : ($wp['last_error'] ?? '')); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.api_reference_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;"><?php echo t('admin_shadow-saas-grip.grip_api_reference_intro'); ?></p>
    <table>
        <thead><tr><th><?php echo e(t('admin_shadow-saas-grip.th_method')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_path')); ?></th><th><?php echo e(t('admin_shadow-saas-grip.th_purpose')); ?></th></tr></thead>
        <tbody>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/saas</code></td><td><?php echo t('admin_shadow-saas-grip.grip_ep_saas_list'); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/saas/{id}</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_saas_get')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/saas/{name}/id</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_saas_id')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/saas/name/{name}</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_saas_by_name')); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/saas/{id}/users</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_saas_users')); ?></td></tr>
            <tr><td><span class="badge badge-success">POST</span></td><td><code>/public/saas/{id}/label</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_label_add')); ?></td></tr>
            <tr><td><span class="badge badge-danger">DELETE</span></td><td><code>/public/saas/{id}/label</code></td><td><?php echo e(t('admin_shadow-saas-grip.grip_ep_label_remove')); ?></td></tr>
            <tr><td><span class="badge badge-success">POST</span></td><td><code>/public/saas/{id}/update-primary-contact</code></td><td><?php echo t('admin_shadow-saas-grip.grip_ep_primary_contact'); ?></td></tr>
            <tr><td><span class="badge badge-success">POST</span></td><td><code>/public/saas/{id}/sanction_status</code></td><td><?php echo t('admin_shadow-saas-grip.grip_ep_sanction'); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/users</code></td><td><?php echo t('admin_shadow-saas-grip.grip_ep_users_list'); ?></td></tr>
            <tr><td><span class="badge badge-blue">GET</span></td><td><code>/public/alerts</code></td><td><?php echo t('admin_shadow-saas-grip.grip_ep_alerts_list'); ?></td></tr>
        </tbody>
    </table>
    <?php
    // The tenant serves its own Swagger UI and live spec under /public. Derive
    // them from the configured base URL; skip the unconfigured placeholder.
    $gripDocsHost = '';
    $gripBaseParts = parse_url((string)($gripCfg['base_url'] ?? ''));
    if (($gripBaseParts['scheme'] ?? '') === 'https' && !empty($gripBaseParts['host'])
        && strcasecmp($gripBaseParts['host'], 'tenant.dep.grip.security') !== 0) {
        $gripDocsHost = 'https://' . $gripBaseParts['host'] . (isset($gripBaseParts['port']) ? ':' . (int)$gripBaseParts['port'] : '');
    }
    ?>
    <div style="display: flex; gap: 10px; margin-top: 14px; flex-wrap: wrap;">
        <a href="reference-doc.php?file=grip-openapi.json" target="_blank" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.view_openapi_json')); ?></a>
        <a href="reference-doc.php?file=grip-openapi.json&amp;download=1" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.download_openapi_json')); ?></a>
        <a href="reference-doc.php?file=grip-openapi.yaml" target="_blank" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.view_openapi')); ?></a>
        <a href="reference-doc.php?file=grip-openapi.yaml&amp;download=1" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.download_swagger_yaml')); ?></a>
        <a href="reference-doc.php?file=grip-postman-collection.json" target="_blank" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.view_postman')); ?></a>
        <a href="reference-doc.php?file=grip-postman-collection.json&amp;download=1" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.download_postman_json')); ?></a>
        <a href="https://apidocs.grip.security/docs/api-docs/16b5e21308a0e-grip" target="_blank" rel="noopener" class="btn btn-secondary"><?php echo t('admin_shadow-saas-grip.official_grip_docs'); ?></a>
        <?php if ($gripDocsHost !== ''): ?>
        <a href="<?php echo e($gripDocsHost . '/public/docs'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.tenant_api_docs')); ?></a>
        <a href="<?php echo e($gripDocsHost . '/public/openapi.json'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary"><?php echo e(t('admin_shadow-saas-grip.tenant_openapi_spec')); ?></a>
        <?php endif; ?>
    </div>
    <div class="form-help" style="margin-top: 10px;"><?php echo e(t('admin_shadow-saas-grip.reference_formats_help')); ?></div>
    <div class="form-help" style="margin-top: 10px;"><?php echo t('admin_shadow-saas-grip.grip_auth_help'); ?></div>
</div>

<div class="card">
    <h3><?php echo e(t('admin_shadow-saas-grip.about_grip_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;">
        <?php echo t('admin_shadow-saas-grip.about_grip_body'); ?>
    </p>
</div>

