<?php /*
   includes/admin/email.php: Settings tab: method, SMTP and Microsoft 365 Graph settings. Included in place; runs in
   the page's scope.
*/ ?>
<!-- ================================================================== -->
<!-- SETTINGS TAB -->
<!-- ================================================================== -->
<div id="emailSection_settings" <?php echo $activeTab !== 'settings' ? 'style="display: none;"' : ''; ?>>
<div class="card">
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="email_enabled" value="1" <?php echo ($emailConfig['email_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_email.enable_notifications')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_email.enable_notifications_help')); ?></div>
        </div>

        <h4 style="margin: 25px 0 15px; color: #666; font-size: 14px; font-weight: 600;"><?php echo e(t('admin_email.delivery_method')); ?></h4>

        <div class="form-group">
            <label style="display: inline-flex; align-items: center; gap: 6px; margin-right: 20px; cursor: pointer;">
                <input type="radio" name="email_method" value="smtp" <?php echo ($emailConfig['email_method'] ?? 'smtp') === 'smtp' ? 'checked' : ''; ?> data-action="toggleEmailMethod">
                <span><?php echo e(t('admin_email.method_smtp')); ?></span>
            </label>
            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                <input type="radio" name="email_method" value="microsoft_graph" <?php echo ($emailConfig['email_method'] ?? 'smtp') === 'microsoft_graph' ? 'checked' : ''; ?> data-action="toggleEmailMethod">
                <span><?php echo e(t('admin_email.method_graph')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_email.method_help')); ?></div>
        </div>

        <!-- SMTP Settings Section -->
        <div id="smtp_settings_section" style="<?php echo ($emailConfig['email_method'] ?? 'smtp') === 'microsoft_graph' ? 'display:none;' : ''; ?>">
            <h4 style="margin: 25px 0 15px; color: #666; font-size: 14px; font-weight: 600;"><?php echo e(t('admin_email.smtp_config_heading')); ?></h4>

            <div class="form-group">
                <label for="email_provider"><?php echo e(t('admin_email.label_provider')); ?></label>
                <select id="email_provider" class="form-control" data-action="fillProviderSettings">
                    <option value=""><?php echo e(t('admin_email.opt_select_provider')); ?></option>
                    <option value="mailgun"><?php echo e(t('admin_email.provider_mailgun')); ?></option>
                    <option value="office365"><?php echo e(t('admin_email.provider_office365')); ?></option>
                    <option value="gmail"><?php echo e(t('admin_email.provider_gmail')); ?></option>
                    <option value="sendgrid"><?php echo e(t('admin_email.provider_sendgrid')); ?></option>
                    <option value="amazon_ses"><?php echo e(t('admin_email.provider_amazon_ses')); ?></option>
                    <option value="custom"><?php echo e(t('admin_email.provider_custom')); ?></option>
                </select>
                <div class="form-help"><?php echo e(t('admin_email.provider_help')); ?></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="smtp_host"><?php echo e(t('admin_email.label_smtp_host')); ?></label>
                    <input type="text" id="smtp_host" name="smtp_host" class="form-control" value="<?php echo e($emailConfig['smtp_host'] ?? 'localhost'); ?>" placeholder="smtp.mailgun.org">
                    <div class="form-help"><?php echo e(t('admin_email.help_smtp_host')); ?></div>
                </div>
                <div class="form-group">
                    <label for="smtp_port"><?php echo e(t('admin_email.label_smtp_port')); ?></label>
                    <input type="number" id="smtp_port" name="smtp_port" class="form-control" min="1" max="65535" value="<?php echo e($emailConfig['smtp_port'] ?? '25'); ?>">
                    <div class="form-help"><?php echo e(t('admin_email.help_smtp_port')); ?></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="smtp_encryption"><?php echo e(t('admin_email.label_encryption_type')); ?></label>
                    <select id="smtp_encryption" name="smtp_encryption" class="form-control">
                        <option value="none" <?php echo ($emailConfig['smtp_encryption'] ?? 'none') === 'none' ? 'selected' : ''; ?>><?php echo e(t('admin_email.enc_none')); ?></option>
                        <option value="tls" <?php echo ($emailConfig['smtp_encryption'] ?? 'none') === 'tls' ? 'selected' : ''; ?>><?php echo e(t('admin_email.enc_tls')); ?></option>
                        <option value="ssl" <?php echo ($emailConfig['smtp_encryption'] ?? 'none') === 'ssl' ? 'selected' : ''; ?>><?php echo e(t('admin_email.enc_ssl')); ?></option>
                    </select>
                    <div class="form-help"><?php echo e(t('admin_email.help_encryption')); ?></div>
                </div>
                <div class="form-group">
                    <label for="smtp_username"><?php echo e(t('admin_email.label_smtp_username')); ?></label>
                    <input type="text" id="smtp_username" name="smtp_username" class="form-control" value="<?php echo e($emailConfig['smtp_username'] ?? ''); ?>" placeholder="postmaster@mg.yourdomain.com">
                    <div class="form-help"><?php echo e(t('admin_email.help_smtp_username')); ?></div>
                </div>
            </div>

            <div class="form-group">
                <label for="smtp_password"><?php echo e(t('admin_email.label_smtp_password')); ?></label>
                <input type="password" id="smtp_password" name="smtp_password" class="form-control" placeholder="<?php echo e(t('admin_email.placeholder_keep_password')); ?>">
                <div class="form-help">
                    <?php echo t('admin_email.smtp_password_help'); ?>
                </div>
            </div>

            <h4 style="margin: 25px 0 15px; color: #666; font-size: 14px; font-weight: 600;"><?php echo e(t('admin_email.from_config_heading')); ?></h4>

            <div class="form-row">
                <div class="form-group">
                    <label for="email_from_email"><?php echo e(t('admin_email.label_from_email')); ?></label>
                    <input type="email" id="email_from_email" name="email_from_email" class="form-control" value="<?php echo e($emailConfig['email_from_email'] ?? 'noreply@example.com'); ?>" placeholder="noreply@hackrange.com">
                    <div class="form-help"><?php echo e(t('admin_email.help_from_email')); ?></div>
                </div>
                <div class="form-group">
                    <label for="email_from_name"><?php echo e(t('admin_email.label_from_name')); ?></label>
                    <input type="text" id="email_from_name" name="email_from_name" class="form-control" value="<?php echo e($emailConfig['email_from_name'] ?? 'TPRM System'); ?>" placeholder="OPEN TPRM System">
                    <div class="form-help"><?php echo e(t('admin_email.help_from_name')); ?></div>
                </div>
            </div>
        </div><!-- end smtp_settings_section -->

        <!-- Microsoft 365 Graph API Settings Section -->
        <div id="graph_settings_section" style="<?php echo ($emailConfig['email_method'] ?? 'smtp') !== 'microsoft_graph' ? 'display:none;' : ''; ?>">
            <h4 style="margin: 25px 0 15px; color: #666; font-size: 14px; font-weight: 600;"><?php echo e(t('admin_email.graph_config_heading')); ?></h4>

            <div class="form-row">
                <div class="form-group">
                    <label for="email_ms_tenant_id"><?php echo e(t('admin_email.label_tenant_id')); ?></label>
                    <input type="text" id="email_ms_tenant_id" name="email_ms_tenant_id" class="form-control" value="<?php echo e($emailConfig['email_ms_tenant_id'] ?? ''); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                    <div class="form-help"><?php echo e(t('admin_email.help_tenant_id')); ?></div>
                </div>
                <div class="form-group">
                    <label for="email_ms_client_id"><?php echo e(t('admin_email.label_client_id')); ?></label>
                    <input type="text" id="email_ms_client_id" name="email_ms_client_id" class="form-control" value="<?php echo e($emailConfig['email_ms_client_id'] ?? ''); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                    <div class="form-help"><?php echo e(t('admin_email.help_client_id')); ?></div>
                </div>
            </div>

            <div class="form-group">
                <label for="email_ms_client_secret"><?php echo e(t('admin_email.label_client_secret')); ?></label>
                <input type="password" id="email_ms_client_secret" name="email_ms_client_secret" class="form-control" placeholder="<?php echo !empty($emailConfig['email_ms_client_secret']) ? e(t('admin_email.placeholder_keep_secret')) : e(t('admin_email.placeholder_enter_secret')); ?>">
                <div class="form-help"><?php echo e(t('admin_email.help_client_secret')); ?></div>
            </div>

            <div class="form-group">
                <label for="email_ms_sender"><?php echo e(t('admin_email.label_sender_email')); ?></label>
                <input type="email" id="email_ms_sender" name="email_ms_sender" class="form-control" value="<?php echo e($emailConfig['email_ms_sender'] ?? ''); ?>" placeholder="noreply@yourdomain.com">
                <div class="form-help"><?php echo e(t('admin_email.help_sender_email')); ?></div>
            </div>

            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 15px; margin: 15px 0;">
                <strong style="color: #1e40af;"><?php echo e(t('admin_email.azure_setup_heading')); ?></strong>
                <ol style="margin: 8px 0 0; color: #1e3a5f; font-size: 13px; padding-left: 20px; line-height: 1.8;">
                    <li><?php echo t('admin_email.azure_step_1'); ?></li>
                    <li><?php echo t('admin_email.azure_step_2'); ?></li>
                    <li><?php echo t('admin_email.azure_step_3'); ?></li>
                    <li><?php echo t('admin_email.azure_step_4'); ?></li>
                    <li><?php echo t('admin_email.azure_step_5'); ?></li>
                    <li><?php echo t('admin_email.azure_step_6'); ?></li>
                </ol>
            </div>
        </div><!-- end graph_settings_section -->

        <button type="submit" name="update_email_settings" class="btn btn-primary"><?php echo e(t('admin_email.btn_save_settings')); ?></button>
    </form>
</div>

<div class="card" style="margin-top: 20px;">
    <h4 style="margin: 0 0 15px; color: #333; font-size: 16px; font-weight: 600;"><?php echo e(t('admin_email.send_test_heading')); ?></h4>
    <p style="color: #666; font-size: 13px; margin: 0 0 15px;"><?php echo e(t('admin_email.send_test_desc')); ?></p>
    <form method="POST" action="admin.php?section=email">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group" style="display: flex; gap: 10px; align-items: flex-end;">
            <div style="flex: 1;">
                <label for="test_email_recipient"><?php echo e(t('admin_email.label_recipient_email')); ?></label>
                <input type="email" id="test_email_recipient" name="test_email_recipient" class="form-control" placeholder="you@example.com" required>
            </div>
            <button type="submit" name="send_test_email" class="btn btn-primary" style="white-space: nowrap; height: 38px;"><?php echo e(t('admin_email.btn_send_test')); ?></button>
        </div>
    </form>
</div>

<div class="card" style="margin-top: 20px;">
    <h4 style="margin: 0 0 10px; color: #333; font-size: 16px; font-weight: 600;"><?php echo e(t('admin_email.provider_notes_heading')); ?></h4>
    <div id="mailgunNotes" style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 10px;">
        <strong style="color: #92400e;"><?php echo e(t('admin_email.mailgun_notes_heading')); ?></strong>
        <p style="margin: 8px 0 0; color: #78350f; font-size: 13px;">
            <?php echo t('admin_email.mailgun_notes_body'); ?>
        </p>
    </div>
    <div id="ms365Notes" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 15px;">
        <strong style="color: #1e40af;"><?php echo e(t('admin_email.ms365_notes_heading')); ?></strong>
        <p style="margin: 8px 0 0; color: #1e3a5f; font-size: 13px;">
            <?php echo t('admin_email.ms365_notes_body'); ?>
        </p>
    </div>
</div>
</div><!-- end emailSection_settings -->

