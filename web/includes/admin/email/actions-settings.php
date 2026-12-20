<?php
// includes/admin/email.php: POST handlers: the WAF quick toggle, email settings and the test email. Included in place;
// runs in the page's scope.
// ============================================================================
// POST Handler: WAF quick toggle (convenience for the template editors)
// ============================================================================
// The template editor legitimately authors {{placeholder}} markers and HTML,
// which a strict WAF can flag (HTTP 403 on save). This lets an admin disable and
// re-enable the WAF without leaving the page. Mirrors the canonical controls in
// admin.php?section=lockdown (disable_waf -> engine off, enable_waf -> enforcing).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['waf_action'])) {
    require_once __DIR__ . '/../../classes/LockdownService.php';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $wafToggle = new LockdownService($db);
        if (!$wafToggle->isModSecurityAvailable()) {
            $error = t('admin_email.modsecurity_unavailable');
        } elseif ($_POST['waf_action'] === 'disable_waf') {
            if ($wafToggle->setMode('disabled')) {
                $success = t('admin_email.waf_disabled_success');
                $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                    'new' => ['mode' => 'disabled', 'via' => 'email_templates'],
                ]);
            } else {
                $error = t('admin_email.waf_disable_failed');
            }
        } elseif ($_POST['waf_action'] === 'enable_waf') {
            if ($wafToggle->setMode('enforcing')) {
                $success = t('admin_email.waf_enabled_success');
                $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                    'new' => ['mode' => 'enforcing', 'via' => 'email_templates'],
                ]);
            } else {
                $error = t('admin_email.waf_enable_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: update_email_settings
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_email_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();

            $emailMethod = in_array($_POST['email_method'] ?? 'smtp', ['smtp', 'microsoft_graph']) ? $_POST['email_method'] : 'smtp';

            $emailSettings = [
                'email_enabled' => isset($_POST['email_enabled']) ? '1' : '0',
                'email_method' => $emailMethod,
                'smtp_host' => filter_var(trim($_POST['smtp_host'] ?? 'localhost'), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) ?: 'localhost',
                'smtp_port' => (string)max(1, min(65535, intval($_POST['smtp_port'] ?? 25))),
                'smtp_encryption' => in_array($_POST['smtp_encryption'] ?? 'none', ['none', 'tls', 'ssl']) ? $_POST['smtp_encryption'] : 'none',
                'smtp_username' => trim($_POST['smtp_username'] ?? ''),
                'email_from_email' => filter_var(trim($_POST['email_from_email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '',
                'email_from_name' => trim($_POST['email_from_name'] ?? 'TPRM System')
            ];

            // Microsoft 365 Graph API fields
            $msTenantId = trim($_POST['email_ms_tenant_id'] ?? '');
            $msClientId = trim($_POST['email_ms_client_id'] ?? '');
            $msSender = trim($_POST['email_ms_sender'] ?? '');
            $uuidPattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

            if ($emailMethod === 'microsoft_graph') {
                if (!empty($msTenantId) && !preg_match($uuidPattern, $msTenantId)) {
                    throw new Exception('Tenant ID must be a valid UUID format.');
                }
                if (!empty($msClientId) && !preg_match($uuidPattern, $msClientId)) {
                    throw new Exception('Client ID must be a valid UUID format.');
                }
            }

            $emailSettings['email_ms_tenant_id'] = $msTenantId;
            $emailSettings['email_ms_client_id'] = $msClientId;
            $emailSettings['email_ms_sender'] = $msSender;

            // Handle SMTP password (encrypt if provided)
            $smtpPassword = trim($_POST['smtp_password'] ?? '');
            if (!empty($smtpPassword)) {
                $emailSettings['smtp_password'] = $encryption->encrypt($smtpPassword);
            } else {
                $existingPassword = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'smtp_password']
                );
                if ($existingPassword) {
                    $emailSettings['smtp_password'] = $existingPassword['config_value'];
                }
            }

            // Handle Graph client secret (encrypt if provided)
            $msClientSecret = trim($_POST['email_ms_client_secret'] ?? '');
            if (!empty($msClientSecret)) {
                $emailSettings['email_ms_client_secret'] = $encryption->encrypt($msClientSecret);
            } else {
                $existingSecret = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'email_ms_client_secret']
                );
                if ($existingSecret) {
                    $emailSettings['email_ms_client_secret'] = $existingSecret['config_value'];
                }
            }

            foreach ($emailSettings as $key => $value) {
                $isEncrypted = ($key === 'smtp_password' || $key === 'email_ms_client_secret') ? 1 : 0;

                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => $key]
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        [
                            'config_value' => $value,
                            'is_encrypted' => $isEncrypted
                        ],
                        'config_key = :key',
                        [':key' => $key]
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => $key,
                        'config_value' => $value,
                        'is_encrypted' => $isEncrypted
                    ]);
                }
            }

            $db->commit();
            $auditSettings = $emailSettings;
            unset($auditSettings['smtp_password']);
            unset($auditSettings['email_ms_client_secret']);
            $auth->audit($user['id'], 'config_update_email', 'app_config', null, [
                'new' => $auditSettings
            ]);
            $success = t('admin_email.settings_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating email settings: ' . $e->getMessage());
            $error = t('admin_email.settings_update_failed');
        }
    }
}

// ============================================================================
// POST Handler: send_test_email
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test_email'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $testRecipient = filter_var(trim($_POST['test_email_recipient'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!$testRecipient) {
            $error = t('admin_email.invalid_email');
        } else {
            $encryption = new Encryption();
            $emailService = new EmailService($db, $encryption);
            if (!$emailService->isEnabled()) {
                $error = t('admin_email.disabled_enable_save');
            } else {
                $result = $emailService->sendTestEmail($testRecipient);
                if ($result['success']) {
                    $auth->audit($user['id'], 'test_email_sent', 'app_config', null, [
                        'new' => ['recipient' => $testRecipient]
                    ]);
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        }
    }
}
