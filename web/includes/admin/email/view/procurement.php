<?php /*
   includes/admin/email.php: Procurement tab: notification settings, the update digest and templates. Included in
   place; runs in the page's scope.
*/ ?>
<!-- ================================================================== -->
<!-- PROCUREMENT TAB -->
<!-- ================================================================== -->
<div id="emailSection_procurement" <?php echo $activeTab !== 'procurement' ? 'style="display: none;"' : ''; ?>>
<?php echo $renderWafNotice('procurement'); ?>

<!-- Notification Settings Card -->
<div class="card" style="margin-bottom: 20px;">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.contract_expiry_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo e(t('admin_email.contract_expiry_desc')); ?>
    </p>

    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="procurement_notifications_enabled" value="1" <?php echo ($procConfig['procurement_notifications_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_email.enable_proc_notifications')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_email.enable_proc_help')); ?></div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="procurement_notification_warning_days"><?php echo e(t('admin_email.label_warning_window')); ?></label>
                <input type="number" id="procurement_notification_warning_days" name="procurement_notification_warning_days" class="form-control" min="1" max="365" value="<?php echo e($procConfig['procurement_notification_warning_days'] ?? '30'); ?>">
                <div class="form-help"><?php echo e(t('admin_email.help_warning_window')); ?></div>
            </div>
            <div class="form-group">
                <label for="procurement_notification_recipients"><?php echo e(t('admin_email.label_recipient_mode')); ?></label>
                <select id="procurement_notification_recipients" name="procurement_notification_recipients" class="form-control" data-action="toggleProcurementUserSelect">
                    <option value="all" <?php echo ($procConfig['procurement_notification_recipients'] ?? 'all') === 'all' ? 'selected' : ''; ?>><?php echo e(t('admin_email.recipient_all')); ?></option>
                    <option value="selected" <?php echo ($procConfig['procurement_notification_recipients'] ?? 'all') === 'selected' ? 'selected' : ''; ?>><?php echo e(t('admin_email.recipient_selected')); ?></option>
                    <option value="none" <?php echo ($procConfig['procurement_notification_recipients'] ?? 'all') === 'none' ? 'selected' : ''; ?>><?php echo e(t('admin_email.recipient_none')); ?></option>
                </select>
                <div class="form-help"><?php echo e(t('admin_email.help_recipient_mode')); ?></div>
            </div>
        </div>

        <div id="procurementUserSelect" style="<?php echo ($procConfig['procurement_notification_recipients'] ?? 'all') === 'selected' ? '' : 'display: none;'; ?>">
            <div class="form-group">
                <label><?php echo e(t('admin_email.label_select_recipients')); ?></label>
                <div style="max-height: 200px; overflow-y: auto; border: 1px solid #d1d5db; border-radius: 6px; padding: 10px;">
                    <?php if (empty($procurementUsers)): ?>
                    <p style="color: #999; font-size: 13px; margin: 0;"><?php echo e(t('admin_email.no_procurement_users')); ?></p>
                    <?php else: ?>
                    <?php foreach ($procurementUsers as $pu): ?>
                    <label style="display: flex; align-items: center; gap: 8px; padding: 4px 0; cursor: pointer; font-size: 13px;">
                        <input type="checkbox" name="procurement_notification_selected_users[]" value="<?php echo $pu['id']; ?>"
                            <?php echo in_array($pu['id'], $procSelectedUsers) ? 'checked' : ''; ?>>
                        <span><?php echo e($pu['full_name']); ?></span>
                        <span style="color: #9ca3af; font-size: 12px;">(<?php echo e($pu['email']); ?>)</span>
                    </label>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="form-help"><?php echo e(t('admin_email.help_select_recipients')); ?></div>
            </div>
        </div>

        <button type="submit" name="update_procurement_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_notifications')); ?></button>
    </form>
</div>

<!-- Procurement Update Digest Card -->
<div class="card" style="margin-bottom: 20px;">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.digest_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo t('admin_email.digest_desc'); ?>
    </p>

    <?php
    $digestEnabled = getAppConfig('procurement_digest_enabled', '0');
    $digestRecipients = getAppConfig('procurement_digest_recipients', '');
    $digestLastRun = getAppConfig('procurement_digest_last_run', '');
    ?>

    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <div class="form-group">
            <label><?php echo e(t('admin_email.label_enable_digest')); ?></label>
            <select name="procurement_digest_enabled" class="form-control" style="max-width:200px;">
                <option value="1" <?php echo $digestEnabled === '1' ? 'selected' : ''; ?>><?php echo e(t('admin_email.opt_enabled')); ?></option>
                <option value="0" <?php echo $digestEnabled !== '1' ? 'selected' : ''; ?>><?php echo e(t('admin_email.opt_disabled')); ?></option>
            </select>
            <div class="form-help"><?php echo e(t('admin_email.help_enable_digest')); ?></div>
        </div>

        <div class="form-group">
            <label><?php echo e(t('admin_email.label_digest_recipients')); ?></label>
            <textarea name="procurement_digest_recipients" class="form-control" rows="4" placeholder="procurement@example.com, ciso@example.com" style="font-family: monospace; font-size: 13px;"><?php echo e($digestRecipients); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.help_digest_recipients')); ?></div>
        </div>

        <?php if ($digestLastRun): ?>
        <div style="background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 10px 14px; margin-bottom: 15px; font-size: 13px;">
            <strong style="color: #3730a3;"><?php echo e(t('admin_email.last_run_label')); ?></strong> <span style="color: #4338ca;"><?php echo e($digestLastRun); ?></span>
        </div>
        <?php endif; ?>

        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="submit" name="save_procurement_digest_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_settings_generic')); ?></button>
            <button type="submit" name="send_procurement_digest_now" class="btn btn-secondary"><?php echo e(t('admin_email.btn_send_digest_now')); ?></button>
        </div>
    </form>
</div>

<!-- Email Templates Card -->
<div class="card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.procurement_templates_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo t('admin_email.procurement_templates_desc'); ?>
    </p>

    <?php if (empty($emailTemplates['procurement'])): ?>
    <div style="text-align: center; padding: 40px 20px; color: #666;">
        <p style="font-size: 14px;"><?php echo e(t('admin_email.no_procurement_templates')); ?></p>
        <p style="font-size: 13px; color: #999;"><?php echo e(t('admin_email.run_migration')); ?></p>
    </div>
    <?php else: ?>
        <?php foreach ($emailTemplates['procurement'] as $tpl): ?>
        <?php
            $tplId = (int)$tpl['id'];
            $vars = json_decode($tpl['available_variables'] ?? '[]', true) ?: [];
        ?>
        <div style="margin-bottom: 15px; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
            <div data-action="toggleEmailTemplate" data-arg="emailTpl_<?php echo $tplId; ?>"
                 style="cursor: pointer; padding: 12px 16px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-weight: 600; color: #374151;"><?php echo e($tpl['display_name']); ?></span>
                <span id="arrow_emailTpl_<?php echo $tplId; ?>" style="color: #9ca3af; font-size: 12px;">&#9660;</span>
            </div>
            <div id="emailTpl_<?php echo $tplId; ?>" style="display: none; padding: 16px;">
                <?php if (!empty($vars)): ?>
                <div style="background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 10px 14px; margin-bottom: 15px; font-size: 12px;">
                    <strong style="color: #3730a3;"><?php echo e(t('admin_email.available_variables')); ?></strong>
                    <?php foreach ($vars as $v): ?>
                    <code style="background: #e0e7ff; padding: 1px 5px; border-radius: 3px; margin-left: 4px;">{{<?php echo e($v); ?>}}</code>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="admin.php?section=email">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="template_id" value="<?php echo $tplId; ?>">

                    <div class="form-group">
                        <label><?php echo e(t('admin_email.label_subject_line')); ?></label>
                        <input type="text" name="email_subject" class="form-control" value="<?php echo e($tpl['email_subject']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label><?php echo e(t('admin_email.label_html_body')); ?></label>
                        <div style="margin-bottom: 6px;">
                            <button type="button" class="btn btn-sm btn-secondary email-editor-toggle" data-target="htmlEditor_p_<?php echo $tplId; ?>" data-source="htmlSource_p_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px;"><?php echo e(t('admin_email.btn_switch_source')); ?></button>
                            <button type="button" class="btn btn-sm btn-secondary email-preview-btn" data-source="htmlSource_p_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px; margin-left: 4px;"><?php echo e(t('admin_email.btn_preview')); ?></button>
                        </div>
                        <div id="htmlEditor_p_<?php echo $tplId; ?>">
                            <textarea name="email_body_html" class="form-control email-html-editor" id="htmlSource_p_<?php echo $tplId; ?>" rows="14"><?php echo e($tpl['email_body_html']); ?></textarea>
                        </div>
                        <div class="form-help"><?php echo e(t('admin_email.help_html_editor')); ?></div>
                    </div>

                    <div class="form-group">
                        <label><?php echo e(t('admin_email.label_plain_text_body')); ?></label>
                        <textarea name="email_body_text" class="form-control" rows="8" style="font-family: 'Courier New', Courier, monospace; font-size: 12px; line-height: 1.4;"><?php echo e($tpl['email_body_text']); ?></textarea>
                        <div class="form-help"><?php echo e(t('admin_email.help_plain_text')); ?></div>
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                        <button type="submit" name="update_email_template" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_template')); ?></button>
                        <button type="submit" name="reset_email_template" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_email.confirm_reset')); ?>"><?php echo e(t('admin_email.btn_reset_default')); ?></button>
                    </div>
                </form>
                <form method="POST" action="admin.php?section=email" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="template_id" value="<?php echo $tplId; ?>">
                    <div style="display: flex; gap: 10px; align-items: flex-end;">
                        <div style="flex: 1; max-width: 300px;">
                            <label style="font-size: 12px; color: #666; margin-bottom: 4px; display: block;"><?php echo e(t('admin_email.label_send_test_to')); ?></label>
                            <input type="email" name="test_recipient" class="form-control" placeholder="you@example.com" value="<?php echo e($user['email'] ?? ''); ?>" required style="padding: 7px 10px; font-size: 13px;">
                        </div>
                        <button type="submit" name="send_template_test" class="btn btn-sm" style="background: #0ea5e9; color: white; padding: 8px 16px; white-space: nowrap;"><?php echo e(t('admin_email.btn_send_test')); ?></button>
                    </div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</div><!-- end emailSection_procurement -->

