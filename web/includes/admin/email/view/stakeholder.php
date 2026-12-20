<?php /*
   includes/admin/email.php: Stakeholder tab: stakeholder note and templates. Included in place; runs in the page's
   scope.
*/ ?>
<!-- ================================================================== -->
<!-- STAKEHOLDER TAB -->
<!-- ================================================================== -->
<div id="emailSection_stakeholder" <?php echo $activeTab !== 'stakeholder' ? 'style="display: none;"' : ''; ?>>
<?php echo $renderWafNotice('stakeholder'); ?>
<?php
    require_once __DIR__ . '/../../../classes/VendorAssessmentService.php';
    $snRow = $db->fetchOne('SELECT config_value FROM app_config WHERE config_key = :k', [':k' => VendorAssessmentService::STAKEHOLDER_NOTE_CONFIG_KEY]);
    $snCurrent = $snRow ? (string)$snRow['config_value'] : VendorAssessmentService::STAKEHOLDER_NOTE_BUILTIN;
?>
<div class="card" id="stakeholderNoteCard">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.sn_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 14px;"><?php echo e(t('admin_email.sn_desc')); ?></p>
    <div style="background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 10px 14px; margin-bottom: 15px; font-size: 12px;">
        <strong style="color: #3730a3;"><?php echo e(t('admin_email.available_variables')); ?></strong>
        <code style="background: #e0e7ff; padding: 1px 5px; border-radius: 3px; margin-left: 4px;">{vendor_name}</code>
        <code style="background: #e0e7ff; padding: 1px 5px; border-radius: 3px; margin-left: 4px;">{vendor_contact_email}</code>
    </div>
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label for="stakeholderDefaultNote"><?php echo e(t('admin_email.sn_label')); ?></label>
            <textarea name="stakeholder_default_note" id="stakeholderDefaultNote" class="form-control" rows="5" maxlength="<?php echo (int)VendorAssessmentService::STAKEHOLDER_NOTE_MAX; ?>"><?php echo e($snCurrent); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.sn_help')); ?></div>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="submit" name="save_stakeholder_note_settings" class="btn btn-primary"><?php echo e(t('admin_email.sn_btn_save')); ?></button>
            <button type="submit" name="reset_stakeholder_note" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_email.sn_confirm_reset')); ?>"><?php echo e(t('admin_email.btn_reset_default')); ?></button>
        </div>
    </form>
</div>
<div class="card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.stakeholder_templates_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo e(t('admin_email.stakeholder_templates_desc')); ?>
    </p>

    <?php if (empty($emailTemplates['stakeholder'])): ?>
    <div style="text-align: center; padding: 40px 20px; color: #666;">
        <p style="font-size: 14px;"><?php echo e(t('admin_email.no_stakeholder_templates')); ?></p>
        <p style="font-size: 13px; color: #999;"><?php echo e(t('admin_email.run_migration')); ?></p>
    </div>
    <?php else: ?>
        <?php foreach ($emailTemplates['stakeholder'] as $tpl): ?>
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
                            <button type="button" class="btn btn-sm btn-secondary email-editor-toggle" data-target="htmlEditor_s_<?php echo $tplId; ?>" data-source="htmlSource_s_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px;"><?php echo e(t('admin_email.btn_switch_source')); ?></button>
                            <button type="button" class="btn btn-sm btn-secondary email-preview-btn" data-source="htmlSource_s_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px; margin-left: 4px;"><?php echo e(t('admin_email.btn_preview')); ?></button>
                        </div>
                        <div id="htmlEditor_s_<?php echo $tplId; ?>">
                            <textarea name="email_body_html" class="form-control email-html-editor" id="htmlSource_s_<?php echo $tplId; ?>" rows="14"><?php echo e($tpl['email_body_html']); ?></textarea>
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
</div><!-- end emailSection_stakeholder -->

