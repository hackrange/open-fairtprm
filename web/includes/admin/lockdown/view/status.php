<?php /*
   includes/admin/lockdown.php: WAF status, action buttons, rate limiting and the IP whitelist. Included in place;
   runs in the page's scope.
*/ ?>
<!-- ======================================================================= -->
<!-- MAIN VIEW: Status, Patterns, Rules, Block Log                           -->
<!-- ======================================================================= -->

<!-- Card 1: WAF Status -->
<div class="card">
    <h3><?php echo e(t('admin_lockdown.waf_status_heading')); ?></h3>

    <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 20px; flex-wrap: wrap;">
        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.current_mode')); ?></span><br>
            <span class="badge" style="background: <?php echo e($badge['bg']); ?>; color: <?php echo e($badge['color']); ?>; font-size: 14px; padding: 5px 14px; margin-top: 4px; display: inline-block;">
                <?php echo e($badge['label']); ?>
            </span>
        </div>

        <?php if ($status['mode'] === 'learning' && $status['learning_duration']): ?>
        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.learning_since')); ?></span><br>
            <span style="font-size: 14px; font-weight: 500;"><?php echo e($status['learning_started']); ?></span>
            <span style="color: #666; font-size: 13px;">(<?php echo e($status['learning_duration']); ?>)</span>
        </div>
        <?php endif; ?>

        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.stat_patterns')); ?></span><br>
            <span style="font-size: 14px; font-weight: 500;"><?php echo number_format($status['pattern_count']); ?></span>
        </div>

        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.stat_rules')); ?></span><br>
            <span style="font-size: 14px; font-weight: 500;"><?php echo number_format($status['rule_count']); ?></span>
        </div>

        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.stat_unresolved_blocks')); ?></span><br>
            <span style="font-size: 14px; font-weight: 500; <?php echo $status['block_count'] > 0 ? 'color: #dc2626;' : ''; ?>"><?php echo number_format($status['block_count']); ?></span>
        </div>

        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.stat_scanner_blocking')); ?></span><br>
            <?php if ($scannerBlocking): ?>
                <span class="badge" style="background: #dcfce7; color: #166534; font-size: 14px; padding: 5px 14px; margin-top: 4px; display: inline-block;"><?php echo e(t('admin_lockdown.label_enabled')); ?></span>
            <?php else: ?>
                <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 14px; padding: 5px 14px; margin-top: 4px; display: inline-block;"><?php echo e(t('admin_lockdown.label_disabled')); ?></span>
            <?php endif; ?>
        </div>

        <div>
            <span style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px;"><?php echo e(t('admin_lockdown.stat_intercepts')); ?></span><br>
            <span style="font-size: 14px; font-weight: 500; <?php echo $interceptCount > 0 ? 'color: #dc2626;' : ''; ?>"><?php echo number_format($interceptCount); ?></span>
        </div>
    </div>

    <?php if ($modSecAvailable && !$active['in_sync']): ?>
    <div class="alert alert-warning" style="margin-bottom: 15px;"><?php echo e(t('admin_lockdown.rules_out_of_sync')); ?></div>
    <?php endif; ?>

    <!-- Action Buttons (state-dependent) -->
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <?php if ($status['mode'] === 'disabled'): ?>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="start_learning">
                <button type="submit" class="btn btn-primary" <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_starting')); ?>">
                    <?php echo e(t('admin_lockdown.btn_start_learning')); ?>
                </button>
            </form>
            <?php if ($status['rule_count'] > 0): ?>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="enable_enforcement">
                <button type="submit" class="btn" style="background: #166534; color: white;"
                        <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_enabling')); ?>">
                    <?php echo e(t('admin_lockdown.btn_enable_enforcement')); ?>
                </button>
            </form>
            <?php endif; ?>
        <?php elseif ($status['mode'] === 'learning'): ?>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="ingest_logs">
                <button type="submit" class="btn btn-primary"
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_ingesting')); ?>">
                    <?php echo e(t('admin_lockdown.btn_ingest_logs')); ?>
                </button>
            </form>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="stop_learning">
                <button type="submit" class="btn btn-secondary"
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_stopping')); ?>">
                    <?php echo e(t('admin_lockdown.btn_stop_learning')); ?>
                </button>
            </form>
        <?php elseif ($status['mode'] === 'enforcing'): ?>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="disable_waf">
                <button type="submit" class="btn" style="background: #dc2626; color: white;"
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_disabling')); ?>"
                        data-confirm="Disable WAF enforcement? All traffic will be allowed through.">
                    <?php echo e(t('admin_lockdown.btn_disable_waf')); ?>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($status['pattern_count'] > 0): ?>
        <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="waf_action" value="generate_whitelist">
            <button type="submit" class="btn" style="background: #1e40af; color: white;"
                    <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                    data-disable-on-click="<?php echo e(t('admin_lockdown.busy_generating')); ?>">
                <?php echo e(t('admin_lockdown.btn_generate_whitelist')); ?>
            </button>
        </form>
        <?php endif; ?>

        <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="waf_action" value="toggle_scanner_blocking">
            <input type="hidden" name="scanner_state" value="<?php echo $scannerBlocking ? 'off' : 'on'; ?>">
            <?php if ($scannerBlocking): ?>
                <button type="submit" class="btn" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;"
                        <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_disabling')); ?>">
                    <?php echo e(t('admin_lockdown.btn_disable_scanner')); ?>
                </button>
            <?php else: ?>
                <button type="submit" class="btn" style="background: #166534; color: white;"
                        <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_enabling')); ?>">
                    <?php echo e(t('admin_lockdown.btn_enable_scanner')); ?>
                </button>
            <?php endif; ?>
        </form>
    </div>

    <div style="margin-top: 15px; font-size: 12px; color: #999;">
        <?php echo t('admin_lockdown.workflow_hint'); ?>
    </div>
</div>

<!-- Card: Rate Limiting & IP Whitelist -->
<div class="card">
    <h3><?php echo t('admin_lockdown.rate_limit_ip_heading'); ?></h3>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Rate Limiting Settings -->
        <div>
            <h4 style="margin: 0 0 10px; font-size: 14px; color: #374151;"><?php echo e(t('admin_lockdown.rate_limiting_heading')); ?></h4>
            <p style="font-size: 12px; color: #666; margin-bottom: 12px;">
                <?php echo e(t('admin_lockdown.rate_limiting_desc')); ?>
            </p>
            <form method="POST" action="admin.php?section=lockdown">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="update_rate_limit">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="rl_enabled" value="1" <?php echo $rateLimitSettings['enabled'] ? 'checked' : ''; ?>>
                        <?php echo e(t('admin_lockdown.enable_rate_limiting')); ?>
                    </label>
                    <div style="display: grid; grid-template-columns: auto 1fr; gap: 6px 12px; align-items: center; font-size: 13px;">
                        <label><?php echo e(t('admin_lockdown.max_requests')); ?></label>
                        <input type="number" name="rl_requests" value="<?php echo (int)$rateLimitSettings['requests']; ?>" min="10" max="10000" style="width: 80px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px;">
                        <label><?php echo e(t('admin_lockdown.time_window')); ?></label>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <input type="number" name="rl_period" value="<?php echo (int)$rateLimitSettings['period']; ?>" min="10" max="3600" style="width: 80px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px;">
                            <span style="color: #666;"><?php echo e(t('admin_lockdown.seconds')); ?></span>
                        </div>
                        <label><?php echo e(t('admin_lockdown.block_duration')); ?></label>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <input type="number" name="rl_block" value="<?php echo (int)$rateLimitSettings['block_duration']; ?>" min="60" max="86400" style="width: 80px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px;">
                            <span style="color: #666;"><?php echo e(t('admin_lockdown.seconds')); ?></span>
                        </div>
                    </div>
                    <div style="margin-top: 6px;">
                        <button type="submit" class="btn btn-sm btn-primary" <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                                data-disable-on-click="<?php echo e(t('admin_lockdown.busy_saving')); ?>">
                            <?php echo e(t('admin_lockdown.btn_save_rate_limit')); ?>
                        </button>
                    </div>
                </div>
            </form>
            <?php if ($rateLimitSettings['enabled'] && !($active['rate_limit'] && $active['engine'] === 'On')): ?>
            <div style="margin-top: 10px; padding: 8px 12px; background: #fef3c7; border-radius: 6px; font-size: 12px; color: #92400e;" data-rate-limit="idle">
                <?php echo e(t($active['rate_limit'] ? 'admin_lockdown.rate_limit_engine_off' : 'admin_lockdown.rate_limit_not_loaded')); ?>
            </div>
            <?php elseif ($rateLimitSettings['enabled']): ?>
            <div style="margin-top: 10px; padding: 8px 12px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; font-size: 12px; color: #166534;">
                <?php echo e(t('admin_lockdown.rate_limit_active', number_format($rateLimitSettings['requests']), $rateLimitSettings['period'], $rateLimitSettings['block_duration'])); ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- IP Whitelist -->
        <div>
            <h4 style="margin: 0 0 10px; font-size: 14px; color: #374151;"><?php echo e(t('admin_lockdown.ip_whitelist_heading')); ?></h4>
            <p style="font-size: 12px; color: #666; margin-bottom: 12px;">
                <?php echo e(t('admin_lockdown.ip_whitelist_desc')); ?>
            </p>

            <!-- Add IP form -->
            <form method="POST" action="admin.php?section=lockdown" style="display: flex; gap: 8px; align-items: end; flex-wrap: wrap; margin-bottom: 12px;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="add_whitelisted_ip">
                <div>
                    <label style="font-size: 11px; color: #666; display: block; margin-bottom: 2px;"><?php echo e(t('admin_lockdown.ip_address_or_cidr')); ?></label>
                    <input type="text" name="whitelist_ip" required placeholder="<?php echo e(t('admin_lockdown.ip_placeholder')); ?>"
                           pattern="[0-9a-fA-F.:/]+" title="<?php echo e(t('admin_lockdown.ip_valid_title')); ?>"
                           style="width: 200px; padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px; font-family: monospace;">
                </div>
                <div>
                    <label style="font-size: 11px; color: #666; display: block; margin-bottom: 2px;"><?php echo e(t('admin_lockdown.label_optional')); ?></label>
                    <input type="text" name="whitelist_label" placeholder="<?php echo e(t('admin_lockdown.label_placeholder')); ?>"
                           style="width: 160px; padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px;">
                </div>
                <button type="submit" class="btn btn-sm" style="background: #166534; color: white;"
                        <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_adding')); ?>">
                    <?php echo e(t('admin_lockdown.btn_add_ip')); ?>
                </button>
            </form>

            <!-- IP list -->
            <?php if (empty($whitelistedIPs)): ?>
                <p style="color: #999; font-size: 12px;"><?php echo e(t('admin_lockdown.no_ips_whitelisted')); ?></p>
            <?php else: ?>
                <div style="max-height: 200px; overflow-y: auto;">
                    <table style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th><?php echo e(t('admin_lockdown.col_ip_cidr')); ?></th>
                                <th><?php echo e(t('admin_lockdown.col_label')); ?></th>
                                <th style="width: 120px;"><?php echo e(t('admin_lockdown.col_added')); ?></th>
                                <th style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($whitelistedIPs as $wip): ?>
                            <tr>
                                <td style="font-family: monospace;"><?php echo e($wip['ip_address']); ?></td>
                                <td style="color: #666;"><?php echo e($wip['label'] ?: '—'); ?></td>
                                <td style="color: #666;"><?php echo e(date('M j, Y', strtotime($wip['created_at']))); ?></td>
                                <td>
                                    <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="waf_action" value="remove_whitelisted_ip">
                                        <input type="hidden" name="whitelist_ip_id" value="<?php echo (int)$wip['id']; ?>">
                                        <button type="submit" class="btn btn-sm" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; font-size: 11px; padding: 2px 8px;"
                                                data-confirm="<?php echo e('Remove ' . $wip['ip_address'] . ' from whitelist?'); ?>">
                                            <?php echo e(t('admin_lockdown.btn_remove')); ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

