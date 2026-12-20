<?php /*
   includes/admin/email.php: Breach and cyber alerts tab: recipients and template, and the email preview modal.
   Included in place; runs in the page's scope.
*/ ?>
<!-- ================================================================== -->
<!-- BREACH/CYBER ALERTS TAB -->
<!-- ================================================================== -->
<div id="emailSection_breach_alert" <?php echo $activeTab !== 'breach_alert' ? 'style="display: none;"' : ''; ?>>
<?php echo $renderWafNotice('breach_alert'); ?>

<!-- Breach Alert Recipients -->
<div class="card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.breach_settings_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo e(t('admin_email.breach_settings_desc')); ?>
    </p>

    <?php
    $breachEnabled = getAppConfig('breach_alert_enabled', '1');
    $breachRecipients = getAppConfig('breach_alert_recipients', '');
    $breachLastRun = getAppConfig('breach_alert_last_run', '');
    ?>

    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <div class="form-group">
            <label><?php echo e(t('admin_email.label_enable_breach')); ?></label>
            <select name="breach_alert_enabled" class="form-control" style="max-width:200px;">
                <option value="1" <?php echo $breachEnabled === '1' ? 'selected' : ''; ?>><?php echo e(t('admin_email.opt_enabled')); ?></option>
                <option value="0" <?php echo $breachEnabled !== '1' ? 'selected' : ''; ?>><?php echo e(t('admin_email.opt_disabled')); ?></option>
            </select>
            <div class="form-help"><?php echo e(t('admin_email.help_enable_breach')); ?></div>
        </div>

        <div class="form-group">
            <label><?php echo e(t('admin_email.label_alert_recipients')); ?></label>
            <textarea name="breach_alert_recipients" class="form-control" rows="4" placeholder="security@example.com, ciso@example.com" style="font-family: monospace; font-size: 13px;"><?php echo e($breachRecipients); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.help_alert_recipients')); ?></div>
        </div>

        <?php if ($breachLastRun): ?>
        <div style="background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 10px 14px; margin-bottom: 15px; font-size: 13px;">
            <strong style="color: #3730a3;"><?php echo e(t('admin_email.last_scan_label')); ?></strong> <span style="color: #4338ca;"><?php echo e($breachLastRun); ?></span>
        </div>
        <?php endif; ?>

        <button type="submit" name="save_breach_alert_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_breach')); ?></button>
    </form>
</div>

<!-- Breach Alert Email Template -->
<div class="card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.breach_template_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo t('admin_email.breach_template_desc'); ?>
    </p>

    <?php if (empty($emailTemplates['breach_alert'])): ?>
    <div style="text-align: center; padding: 40px 20px; color: #666;">
        <p style="font-size: 14px;"><?php echo e(t('admin_email.no_breach_template')); ?></p>
        <p style="font-size: 13px; color: #999;"><?php echo e(t('admin_email.breach_template_migration')); ?></p>
    </div>
    <?php else: ?>
        <?php foreach ($emailTemplates['breach_alert'] as $tpl): ?>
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
                            <button type="button" class="btn btn-sm btn-secondary email-editor-toggle" data-target="htmlEditor_ba_<?php echo $tplId; ?>" data-source="htmlSource_ba_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px;"><?php echo e(t('admin_email.btn_switch_source')); ?></button>
                            <button type="button" class="btn btn-sm btn-secondary email-preview-btn" data-source="htmlSource_ba_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px; margin-left: 4px;"><?php echo e(t('admin_email.btn_preview')); ?></button>
                        </div>
                        <div id="htmlEditor_ba_<?php echo $tplId; ?>">
                            <textarea name="email_body_html" class="form-control email-html-editor" id="htmlSource_ba_<?php echo $tplId; ?>" rows="14"><?php echo e($tpl['email_body_html']); ?></textarea>
                        </div>
                        <div class="form-help"><?php echo e(t('admin_email.help_html_editor_short')); ?></div>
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
</div><!-- end emailSection_breach_alert -->

<link rel="stylesheet" href="app/vendor/jodit/jodit.min.css?v=4.22.3">
<script nonce="<?php echo cspNonce(); ?>" src="app/vendor/jodit/jodit.min.js?v=4.22.3"></script>

<!-- Email Preview Modal -->
<div id="emailPreviewModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.6); z-index:10000; justify-content:center; align-items:center;">
    <div style="background:#fff; border-radius:8px; width:90%; max-width:700px; max-height:85vh; display:flex; flex-direction:column; box-shadow:0 8px 32px rgba(0,0,0,0.3);">
        <div style="padding:12px 16px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">
            <strong style="font-size:14px; color:#374151;"><?php echo e(t('admin_email.email_preview')); ?></strong>
            <button type="button" id="emailPreviewClose" style="background:none; border:none; font-size:20px; cursor:pointer; color:#6b7280; padding:0 4px;">&times;</button>
        </div>
        <div style="flex:1; overflow:auto; padding:0;">
            <iframe id="emailPreviewFrame" style="width:100%; height:600px; border:none;"></iframe>
        </div>
    </div>
</div>

