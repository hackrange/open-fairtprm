<?php /*
   includes/admin/email.php: Shadow SaaS tab: privacy risk alerts, posture waiver email, requests and templates.
   Included in place; runs in the page's scope.
*/ ?>
<!-- ================================================================== -->
<!-- SHADOW SAAS TAB: privacy risk increase alerts -->
<!-- ================================================================== -->
<div id="emailSection_shadow_saas" <?php echo $activeTab !== 'shadow_saas' ? 'style="display: none;"' : ''; ?>>
<?php echo $renderWafNotice('shadow_saas'); ?>
<?php
$ssEnabled  = getAppConfig('shadow_saas_alert_enabled', '0');
$ssRecip    = getAppConfig('shadow_saas_alert_recipients', '');
$ssTrigger  = getAppConfig('shadow_saas_alert_trigger', 'any') === 'high' ? 'high' : 'any';
?>
<div class="card" style="margin-bottom: 20px;" id="ss-alert-card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.ss_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;"><?php echo e(t('admin_email.ss_desc')); ?></p>
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shadow_saas_alert_enabled" value="1" <?php echo $ssEnabled === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_email.ss_enable')); ?></span>
            </label>
        </div>
        <div class="form-group">
            <label for="shadow_saas_alert_recipients"><?php echo e(t('admin_email.ss_recipients')); ?></label>
            <textarea id="shadow_saas_alert_recipients" name="shadow_saas_alert_recipients" class="form-control" rows="3" placeholder="security@example.com, privacy@example.com" style="font-family: monospace;"><?php echo e($ssRecip); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.ss_recipients_help')); ?></div>
        </div>
        <div class="form-group" style="max-width: 420px;">
            <label for="shadow_saas_alert_trigger"><?php echo e(t('admin_email.ss_trigger')); ?></label>
            <select id="shadow_saas_alert_trigger" name="shadow_saas_alert_trigger" class="form-control">
                <option value="any" <?php echo $ssTrigger === 'any' ? 'selected' : ''; ?>><?php echo e(t('admin_email.ss_trigger_any')); ?></option>
                <option value="high" <?php echo $ssTrigger === 'high' ? 'selected' : ''; ?>><?php echo e(t('admin_email.ss_trigger_high')); ?></option>
            </select>
            <div class="form-help"><?php echo e(t('admin_email.ss_trigger_help')); ?></div>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="submit" name="save_shadow_saas_alert_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_settings_generic')); ?></button>
            <button type="submit" name="send_shadow_saas_alert_test" class="btn btn-secondary"><?php echo e(t('admin_email.ss_send_test')); ?></button>
        </div>
    </form>
</div>

<?php
$pwEnabled = getAppConfig('posture_waiver_email_enabled', '1') !== '0';
// After a refused save, show what was typed so the bad address can be fixed.
$pwRecipView = isset($_POST['save_posture_waiver_email_settings']) && $error !== ''
    ? (string)($_POST['posture_waiver_email_recipients'] ?? '')
    : (string)getAppConfig('posture_waiver_email_recipients', '');
?>
<div class="card" style="margin-bottom: 20px;" id="pw-email-card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.pw_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 16px;"><?php echo e(t('admin_email.pw_desc')); ?></p>
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="posture_waiver_email_enabled" id="posture_waiver_email_enabled" value="1" <?php echo $pwEnabled ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_email.pw_enable')); ?></span>
            </label>
        </div>
        <div class="form-group">
            <label for="posture_waiver_email_recipients"><?php echo e(t('admin_email.pw_recipients')); ?></label>
            <textarea id="posture_waiver_email_recipients" name="posture_waiver_email_recipients" class="form-control" rows="2" placeholder="grc@example.com, security@example.com" style="font-family: monospace; font-size: 13px;"><?php echo e($pwRecipView); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.pw_recipients_help')); ?></div>
        </div>
        <button type="submit" name="save_posture_waiver_email_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_settings_generic')); ?></button>
    </form>
</div>

<?php
require_once __DIR__ . '/../../../classes/ShadowSaasRequestService.php';
$ssrSvcView   = new ShadowSaasRequestService($db);
$ssrTemplates = $ssrSvcView->choiceTemplates();
$ssrChoiceRows = array_pad(array_map(fn($c) => ['label' => $c['label'], 'description' => $c['description'], 'template_id' => $c['template_id']], $ssrSvcView->choices()), ShadowSaasRequestService::MAX_CHOICES, ['label' => '', 'description' => '', 'template_id' => 0]);
if (isset($_POST['save_shadow_saas_request_settings']) && $error) {
    // Re-show what was typed so a rejected save does not lose the edits.
    $ssrChoiceRows = [];
    foreach (array_keys((array)($_POST['ssr_choice_label'] ?? [])) as $i) {
        $ssrChoiceRows[] = ['label' => (string)($_POST['ssr_choice_label'][$i] ?? ''), 'description' => (string)($_POST['ssr_choice_description'][$i] ?? ''), 'template_id' => (int)($_POST['ssr_choice_template'][$i] ?? 0)];
    }
    $ssrChoiceRows = array_slice(array_pad($ssrChoiceRows, ShadowSaasRequestService::MAX_CHOICES, ['label' => '', 'description' => '', 'template_id' => 0]), 0, ShadowSaasRequestService::MAX_CHOICES);
}
$ssrRecipVal  = isset($_POST['save_shadow_saas_request_settings']) && $error ? (string)($_POST['shadow_saas_request_recipients'] ?? '') : getAppConfig('shadow_saas_request_recipients', '');
$ssrDaysVal   = ShadowSaasRequestService::expiryDays();
$ssrAttestVal = getAppConfig('shadow_saas_request_attestation', '');
$ssrMethodNow = ShadowSaasRequestService::method();
?>
<div class="card" style="margin-bottom: 20px;" id="ss-request-card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.ssr_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 12px;"><?php echo e(t('admin_email.ssr_desc')); ?></p>
    <?php if ($ssrMethodNow !== 'fairtprm'): ?>
    <div class="form-help" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 8px 12px; border-radius: 6px; margin-bottom: 14px;"><?php echo t('admin_email.ssr_method_grip_note'); ?></div>
    <?php endif; ?>
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label for="shadow_saas_request_recipients"><?php echo e(t('admin_email.ssr_recipients')); ?></label>
            <textarea id="shadow_saas_request_recipients" name="shadow_saas_request_recipients" class="form-control" rows="3" placeholder="security@example.com&#10;it-governance@example.com" style="font-family: monospace;"><?php echo e($ssrRecipVal); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.ssr_recipients_help')); ?></div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_email.ssr_choices')); ?></label>
            <div class="form-help" style="margin: 0 0 8px;"><?php echo t('admin_email.ssr_choices_help'); ?></div>
            <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;" id="ssr-choices">
                <thead><tr>
                    <th style="text-align: left; padding: 6px; color: #6b7280; width: 22%;"><?php echo e(t('admin_email.ssr_col_label')); ?></th>
                    <th style="text-align: left; padding: 6px; color: #6b7280;"><?php echo e(t('admin_email.ssr_col_description')); ?></th>
                    <th style="text-align: left; padding: 6px; color: #6b7280; width: 34%;"><?php echo e(t('admin_email.ssr_col_template')); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($ssrChoiceRows as $ci => $cr): ?>
                <tr>
                    <td style="padding: 4px 6px;"><input type="text" name="ssr_choice_label[<?php echo (int)$ci; ?>]" class="form-control" maxlength="60" value="<?php echo e($cr['label']); ?>" aria-label="<?php echo e(t('admin_email.ssr_col_label')); ?>"></td>
                    <td style="padding: 4px 6px;"><input type="text" name="ssr_choice_description[<?php echo (int)$ci; ?>]" class="form-control" maxlength="200" value="<?php echo e($cr['description']); ?>" aria-label="<?php echo e(t('admin_email.ssr_col_description')); ?>"></td>
                    <td style="padding: 4px 6px;">
                        <select name="ssr_choice_template[<?php echo (int)$ci; ?>]" class="form-control" aria-label="<?php echo e(t('admin_email.ssr_col_template')); ?>">
                            <option value="0"><?php echo e(t('admin_email.ssr_select_template')); ?></option>
                            <?php foreach (['user_request', 'onboarding'] as $ssrCat): ?>
                            <optgroup label="<?php echo e(t('admin_assessment-templates.cat_' . $ssrCat)); ?>">
                                <?php foreach ($ssrTemplates as $ssrT): if ($ssrT['category'] !== $ssrCat) continue; ?>
                                <option value="<?php echo (int)$ssrT['id']; ?>" <?php echo (int)$cr['template_id'] === (int)$ssrT['id'] ? 'selected' : ''; ?>><?php echo e($ssrT['name']); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="form-group" style="max-width: 260px;">
            <label for="shadow_saas_request_expiry_days"><?php echo e(t('admin_email.ssr_expiry')); ?></label>
            <input type="number" id="shadow_saas_request_expiry_days" name="shadow_saas_request_expiry_days" class="form-control" min="1" max="365" value="<?php echo (int)$ssrDaysVal; ?>">
        </div>
        <div class="form-group">
            <label for="shadow_saas_request_attestation"><?php echo e(t('admin_email.ssr_attestation')); ?></label>
            <textarea id="shadow_saas_request_attestation" name="shadow_saas_request_attestation" class="form-control" rows="3" maxlength="1000" placeholder="<?php echo e(ShadowSaasRequestService::defaultAttestationText()); ?>"><?php echo e($ssrAttestVal); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_email.ssr_attestation_help')); ?></div>
        </div>
        <button type="submit" name="save_shadow_saas_request_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_settings_generic')); ?></button>
    </form>
</div>

<!-- Email Templates Card -->
<div class="card">
    <h3 style="color: var(--theme-header-color); margin: 0 0 10px; font-size: 16px;"><?php echo e(t('admin_email.ss_templates_heading')); ?></h3>
    <p style="color: #666; font-size: 13px; margin: 0 0 20px;">
        <?php echo e(t('admin_email.ss_templates_desc')); ?>
    </p>

    <?php if (empty($emailTemplates['shadow_saas'])): ?>
    <div style="text-align: center; padding: 40px 20px; color: #666;">
        <p style="font-size: 14px;"><?php echo e(t('admin_email.ss_no_templates')); ?></p>
        <p style="font-size: 13px; color: #999;"><?php echo e(t('admin_email.run_migration')); ?></p>
    </div>
    <?php else: ?>
        <?php foreach ($emailTemplates['shadow_saas'] as $tpl): ?>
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
                            <button type="button" class="btn btn-sm btn-secondary email-editor-toggle" data-target="htmlEditor_ss_<?php echo $tplId; ?>" data-source="htmlSource_ss_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px;"><?php echo e(t('admin_email.btn_switch_source')); ?></button>
                            <button type="button" class="btn btn-sm btn-secondary email-preview-btn" data-source="htmlSource_ss_<?php echo $tplId; ?>" style="font-size: 11px; padding: 3px 10px; margin-left: 4px;"><?php echo e(t('admin_email.btn_preview')); ?></button>
                        </div>
                        <div id="htmlEditor_ss_<?php echo $tplId; ?>">
                            <textarea name="email_body_html" class="form-control email-html-editor" id="htmlSource_ss_<?php echo $tplId; ?>" rows="14"><?php echo e($tpl['email_body_html']); ?></textarea>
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
</div><!-- end emailSection_shadow_saas -->

