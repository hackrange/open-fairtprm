<?php /*
   includes/admin/srs.php: one tab for a third-party rating source (Bitsight, SecurityScorecard, Black Kite): its
   settings form, the monitoring switches with their disclaimers, and the trademark notice. Included once per source
   with $rpKey and $rpDef set; runs in the page's scope. Secrets are never printed, only whether one is stored.
*/
$rpCfg = [];
foreach ($db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', [$rpKey . '\_%']) as $rpRow) {
    $rpName = substr($rpRow['config_key'], strlen($rpKey) + 1);
    $rpCfg[$rpName] = $rpRow['is_encrypted'] ? ($rpRow['config_value'] !== '' ? '1' : '') : (string)$rpRow['config_value'];
}
$rpOn = fn(string $n) => ($rpCfg[$n] ?? '0') === '1' ? 'checked' : '';
$rpLabel = $rpDef['label'];
$rpIsActive = SrsRatingProviders::active($db) === $rpKey;
$rpBox = 'margin-top: 8px; padding: 10px 14px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 4px; font-size: 13px; color: #92400e;';
?>
<div id="srsSection_<?php echo e($rpKey); ?>" <?php echo $srsTab !== $rpKey ? 'style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_srs.rp_heading', $rpLabel)); ?>
        <?php if ($rpIsActive): ?><span class="badge badge-success rp-active" style="margin-left: 8px;"><?php echo e(t('admin_srs.rp_active_badge')); ?></span><?php endif; ?>
    </h3>
    <p class="rp-notice" style="font-size: 13px; color: #6b7280; margin: 0 0 16px 0;"><?php echo e(t('admin_srs.third_party_notice', $rpLabel, $rpDef['owner'])); ?></p>
    <form method="POST" action="admin.php?section=srs&amp;srs_tab=<?php echo e($rpKey); ?>" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="rating_provider" value="<?php echo e($rpKey); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="rp_enabled" value="1" <?php echo $rpOn('enabled'); ?>>
                <span><?php echo e(t('admin_srs.rp_use_label', $rpLabel)); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_srs.rp_use_help', $rpLabel)); ?></div>
        </div>
        <div class="form-row">
        <?php foreach ($rpDef['fields'] as $rpName => [$rpType, $rpIsSecret]): $rpId = 'rp_' . $rpKey . '_' . $rpName; ?>
            <div class="form-group">
                <label for="<?php echo e($rpId); ?>"><?php echo e(t('admin_srs.rp_f_' . $rpName)); ?></label>
                <?php if ($rpType === 'license'): ?>
                <select id="<?php echo e($rpId); ?>" name="rp_<?php echo e($rpName); ?>" class="form-control">
                    <option value=""><?php echo e(t('admin_srs.rp_not_set')); ?></option>
                    <?php foreach (SrsRatingProviders::LICENSES as $rpLic): ?>
                    <option value="<?php echo e($rpLic); ?>" <?php echo ($rpCfg[$rpName] ?? '') === $rpLic ? 'selected' : ''; ?>><?php echo e($rpLic); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php elseif ($rpIsSecret): ?>
                <input type="password" id="<?php echo e($rpId); ?>" name="rp_<?php echo e($rpName); ?>" class="form-control" autocomplete="new-password" maxlength="500"
                       placeholder="<?php echo ($rpCfg[$rpName] ?? '') !== '' ? '••••••••••••••••' : ''; ?>">
                <?php else: ?>
                <input type="text" id="<?php echo e($rpId); ?>" name="rp_<?php echo e($rpName); ?>" class="form-control" maxlength="128" value="<?php echo e($rpCfg[$rpName] ?? ''); ?>">
                <?php endif; ?>
                <div class="form-help"><?php echo e(t($rpIsSecret ? 'admin_srs.rp_h_secret' : 'admin_srs.rp_h_' . $rpName)); ?></div>
            </div>
        <?php endforeach; ?>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="rp_auto_monitor" value="1" <?php echo $rpOn('auto_monitor'); ?>>
                <span><?php echo e(t('admin_srs.rp_auto_label', $rpLabel)); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_srs.rp_auto_help', $rpLabel)); ?></div>
            <div class="rp-auto-disclaimer" style="<?php echo $rpBox; ?>"><?php echo e(t('admin_srs.rp_auto_disclaimer', $rpLabel, $rpDef['owner'])); ?></div>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="rp_allow_unmonitor" value="1" <?php echo $rpOn('allow_unmonitor'); ?>>
                <span><?php echo e(t('admin_srs.rp_unmon_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_srs.rp_unmon_help')); ?></div>
            <div class="rp-unmon-disclaimer" style="<?php echo $rpBox; ?>"><?php echo e(t('admin_srs.rp_unmon_disclaimer', $rpLabel, $rpDef['owner'])); ?></div>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button type="submit" name="update_rating_provider" value="1" class="btn btn-primary"><?php echo e(t('admin_srs.rp_save', $rpLabel)); ?></button>
            <button type="submit" name="test_rating_provider" value="1" class="btn btn-secondary"><?php echo e(t('admin_srs.test_connection_btn')); ?></button>
        </div>
    </form>
</div>
<div class="card">
    <h3><?php echo e(t('admin_srs.rp_about_heading', $rpLabel)); ?></h3>
    <p style="color: #666; line-height: 1.6;"><?php echo e(t('admin_srs.rp_about_body', $rpLabel)); ?></p>
    <p style="color: #666; line-height: 1.6; margin-top: 12px;"><?php echo e(t('admin_srs.third_party_notice', $rpLabel, $rpDef['owner'])); ?></p>
    <p style="margin-top: 15px;"><a href="<?php echo e($rpDef['site']); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--theme-header-color);"><?php echo e(t('admin_srs.rp_learn_more', $rpLabel)); ?></a></p>
</div>
</div><!-- end srsSection_<?php echo e($rpKey); ?> -->
