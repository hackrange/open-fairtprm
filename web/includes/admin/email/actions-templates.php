<?php
// includes/admin/email.php: POST handlers: template save, reset and test send, and procurement settings. Included in
// place; runs in the page's scope.
// POST Handler: update_email_template
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_email_template'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $templateId = intval($_POST['template_id'] ?? 0);
        $emailSubject = trim($_POST['email_subject'] ?? '');
        $emailBodyHtml = $_POST['email_body_html'] ?? '';
        $emailBodyText = $_POST['email_body_text'] ?? '';

        if (!$templateId || empty($emailSubject)) {
            $error = t('admin_email.template_id_subject_required');
        } else {
            try {
                $db->query(
                    "UPDATE email_templates SET email_subject = ?, email_body_html = ?, email_body_text = ?, updated_at = NOW() WHERE id = ?",
                    [$emailSubject, $emailBodyHtml, $emailBodyText, $templateId]
                );
                $auth->audit($user['id'], 'email_template_update', 'email_templates', $templateId, [
                    'new' => ['subject' => $emailSubject]
                ]);
                $success = t('admin_email.template_updated');
            } catch (Exception $e) {
                error_log('Error updating email template: ' . $e->getMessage());
                $error = t('admin_email.template_update_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: reset_email_template
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_email_template'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $templateId = intval($_POST['template_id'] ?? 0);
        if (!$templateId) {
            $error = t('admin_email.template_id_required');
        } else {
            try {
                $tpl = $db->fetchOne("SELECT template_category, template_key FROM email_templates WHERE id = ?", [$templateId]);
                if ($tpl) {
                    $defaults = EmailService::getDefaultTemplateContent($tpl['template_category'], $tpl['template_key']);
                    if ($defaults) {
                        $db->query(
                            "UPDATE email_templates SET email_subject = ?, email_body_html = ?, email_body_text = ?, updated_at = NOW() WHERE id = ?",
                            [$defaults['subject'], $defaults['html'], $defaults['text'], $templateId]
                        );
                        $success = t('admin_email.template_reset');
                    } else {
                        $error = t('admin_email.no_default_template');
                    }
                } else {
                    $error = t('admin_email.template_not_found');
                }
            } catch (Exception $e) {
                error_log('Error resetting email template: ' . $e->getMessage());
                $error = t('admin_email.template_reset_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: send_template_test
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_template_test'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $templateId = intval($_POST['template_id'] ?? 0);
        $testRecipient = filter_var(trim($_POST['test_recipient'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!$templateId || !$testRecipient) {
            $error = t('admin_email.template_id_email_required');
        } else {
            $encryption = new Encryption();
            $emailService = new EmailService($db, $encryption);
            if (!$emailService->isEnabled()) {
                $error = t('admin_email.disabled_enable_settings');
            } else {
                $tpl = $db->fetchOne("SELECT * FROM email_templates WHERE id = ?", [$templateId]);
                if (!$tpl) {
                    $error = t('admin_email.template_not_found');
                } else {
                    $result = $emailService->sendTemplateTest($tpl, $testRecipient);
                    if ($result['success']) {
                        $auth->audit($user['id'], 'template_test_sent', 'email_templates', $templateId, [
                            'new' => ['recipient' => $testRecipient, 'template' => $tpl['template_key']]
                        ]);
                        $success = $result['message'];
                    } else {
                        $error = $result['message'];
                    }
                }
            }
        }
    }
}

// ============================================================================
// POST Handler: update_procurement_settings
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_procurement_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        try {
            $procSettings = [
                'procurement_notifications_enabled' => isset($_POST['procurement_notifications_enabled']) ? '1' : '0',
                'procurement_notification_recipients' => in_array($_POST['procurement_notification_recipients'] ?? 'all', ['all', 'selected', 'none']) ? $_POST['procurement_notification_recipients'] : 'all',
                'procurement_notification_warning_days' => (string)max(1, min(365, intval($_POST['procurement_notification_warning_days'] ?? 30))),
            ];

            // Handle selected users (JSON array of user IDs)
            $selectedUsers = [];
            if (!empty($_POST['procurement_notification_selected_users']) && is_array($_POST['procurement_notification_selected_users'])) {
                $selectedUsers = array_map('intval', $_POST['procurement_notification_selected_users']);
            }
            $procSettings['procurement_notification_selected_users'] = json_encode($selectedUsers);

            foreach ($procSettings as $key => $value) {
                $existing = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :key', [':key' => $key]);
                if ($existing) {
                    $db->update('app_config', ['config_value' => $value], 'config_key = :key', [':key' => $key]);
                } else {
                    $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => 0]);
                }
            }

            $auth->audit($user['id'], 'config_update_procurement_email', 'app_config', null, ['new' => $procSettings]);
            $success = t('admin_email.proc_settings_saved');
            $activeTab = 'procurement';
        } catch (Exception $e) {
            error_log('Error updating procurement settings: ' . $e->getMessage());
            $error = t('admin_email.proc_settings_failed');
        }
    }
}
