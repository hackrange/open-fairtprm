<?php
// includes/admin/email.php: POST handlers: breach and Shadow SaaS alerts, posture waiver email, request settings,
// digests. Included in place; runs in the page's scope.
// ============================================================================
// POST Handler: save_breach_alert_settings
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_breach_alert_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $breachEnabled = $_POST['breach_alert_enabled'] === '1' ? '1' : '0';
        $breachRecipients = trim($_POST['breach_alert_recipients'] ?? '');

        $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('breach_alert_enabled', :v, 'Enable/disable breach alert monitoring') ON DUPLICATE KEY UPDATE config_value = :v2", [':v' => $breachEnabled, ':v2' => $breachEnabled]);
        $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('breach_alert_recipients', :v, 'Comma-separated email addresses for breach alerts') ON DUPLICATE KEY UPDATE config_value = :v2", [':v' => $breachRecipients, ':v2' => $breachRecipients]);

        $success = t('admin_email.breach_settings_saved');
    }
}

// ============================================================================
// POST Handler: save_assessment_submitted_settings (AssessmentNotice)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assessment_submitted_settings'])) {
    $anOn = isset($_POST['assessment_submitted_email_enabled']);
    $anGroup = isset($_POST['assessment_submitted_email_cyber_tprm']);
    $anTyped = $_POST['assessment_submitted_email_recipients'] ?? '';
    $anList = is_string($anTyped) ? CertificateReminders::parseEmails($anTyped) : null;
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } elseif ($anList === null) {
        $error = t('admin_email.an_err_emails', CertificateReminders::MAX_EMAILS);
    } elseif ($anOn && !$anGroup && !$anList) {
        $error = t('admin_email.an_err_nobody');
    } else {
        AssessmentNotice::save($db, $anOn, $anGroup, $anList);
        $auth->audit($user['id'], 'config_update_assessment_submitted_email', 'app_config', null,
            ['new' => ['enabled' => $anOn, 'cyber_tprm' => $anGroup, 'recipients' => $anList]]);
        $success = t('admin_email.an_saved');
    }
}

// ============================================================================
// POST Handler: save_shadow_saas_alert_settings
// Who gets the "privacy risk increased" digest (VendorPrivacyService), and when.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shadow_saas_alert_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        require_once __DIR__ . '/../../classes/VendorPrivacyService.php';
        $ssRaw = trim((string)($_POST['shadow_saas_alert_recipients'] ?? ''));
        $ssBad = [];
        foreach (preg_split('/[\s,;]+/', $ssRaw) as $a) {
            $a = trim($a);
            if ($a !== '' && !filter_var($a, FILTER_VALIDATE_EMAIL)) $ssBad[] = $a;
        }
        $ssEnabled = isset($_POST['shadow_saas_alert_enabled']) ? '1' : '0';
        $ssList = VendorPrivacyService::parseRecipients($ssRaw);
        if ($ssBad) {
            $error = t('admin_email.ss_invalid_recipients', implode(', ', array_slice($ssBad, 0, 5)));
        } elseif ($ssEnabled === '1' && !$ssList) {
            $error = t('admin_email.ss_recipients_required');
        } else {
            $ssVals = [
                'shadow_saas_alert_enabled'    => $ssEnabled,
                'shadow_saas_alert_recipients' => implode(', ', $ssList),
                'shadow_saas_alert_trigger'    => (($_POST['shadow_saas_alert_trigger'] ?? 'any') === 'high') ? 'high' : 'any',
            ];
            foreach ($ssVals as $k => $v) {
                if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $k])) {
                    $db->update('app_config', ['config_value' => $v], 'config_key = :k', [':k' => $k]);
                } else {
                    $db->insert('app_config', ['config_key' => $k, 'config_value' => $v, 'is_encrypted' => 0]);
                }
            }
            $auth->audit($user['id'], 'config_update_shadow_saas_alerts', 'app_config', null, ['new' => $ssVals]);
            $success = t('admin_email.ss_saved');
        }
    }
}

// ============================================================================
// POST Handler: save_posture_waiver_email_settings
// On/off switch for the posture waiver emails (request -> approvers, decision
// -> requester; GripService::waiverMailer checks it). Default on.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_posture_waiver_email_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        require_once __DIR__ . '/../../classes/GripService.php';
        $pwRecip = GripService::parseWaiverRecipients((string)($_POST['posture_waiver_email_recipients'] ?? ''));
        if ($pwRecip['invalid']) {
            $error = t('admin_email.pw_invalid_recipients', implode(', ', array_slice($pwRecip['invalid'], 0, 5)));
        } else {
            $pwVals = [
                'posture_waiver_email_enabled'    => isset($_POST['posture_waiver_email_enabled']) ? '1' : '0',
                'posture_waiver_email_recipients' => implode(', ', $pwRecip['valid']),
            ];
            foreach ($pwVals as $k => $v) {
                if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $k])) {
                    $db->update('app_config', ['config_value' => $v], 'config_key = :k', [':k' => $k]);
                } else {
                    $db->insert('app_config', ['config_key' => $k, 'config_value' => $v, 'is_encrypted' => 0]);
                }
            }
            getAppConfig('posture_waiver_email_enabled', null, true);
            $auth->audit($user['id'], 'config_update_posture_waiver_email', 'app_config', null, ['new' => $pwVals]);
            $success = t('admin_email.pw_saved');
        }
    }
}

// ============================================================================
// POST Handler: save_shadow_saas_request_settings
// Shadow SaaS requests (FairTPRM method): who reviews submitted forms, which
// buttons the request email offers and the form each one opens, link expiry,
// and the attestation statement on the User Request form.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shadow_saas_request_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        require_once __DIR__ . '/../../classes/ShadowSaasRequestService.php';
        $ssrSvc = new ShadowSaasRequestService($db);
        $ssrRecip = ShadowSaasRequestService::parseEmails((string)($_POST['shadow_saas_request_recipients'] ?? ''));
        $ssrDays = (int)($_POST['shadow_saas_request_expiry_days'] ?? 14);
        $ssrAttest = trim((string)($_POST['shadow_saas_request_attestation'] ?? ''));
        [$ssrChoices, $ssrErrs] = $ssrSvc->validateChoices(
            (array)($_POST['ssr_choice_label'] ?? []),
            (array)($_POST['ssr_choice_description'] ?? []),
            (array)($_POST['ssr_choice_template'] ?? [])
        );
        if ($ssrRecip['invalid']) {
            $error = t('admin_email.ss_invalid_recipients', implode(', ', array_slice($ssrRecip['invalid'], 0, 5)));
        } elseif ($ssrDays < 1 || $ssrDays > 365) {
            $error = t('admin_email.ssr_expiry_invalid');
        } elseif (mb_strlen($ssrAttest) > 1000) {
            $error = t('admin_email.ssr_attestation_too_long');
        } elseif ($ssrErrs) {
            $error = t('admin_email.ssr_choice_error_' . $ssrErrs[0]);
        } else {
            $ssrVals = [
                'shadow_saas_request_recipients'  => implode(', ', $ssrRecip['valid']),
                'shadow_saas_request_expiry_days' => (string)$ssrDays,
                'shadow_saas_request_attestation' => $ssrAttest,
                'shadow_saas_request_choices'     => json_encode($ssrChoices),
            ];
            foreach ($ssrVals as $k => $v) {
                if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $k])) {
                    $db->update('app_config', ['config_value' => $v], 'config_key = :k', [':k' => $k]);
                } else {
                    $db->insert('app_config', ['config_key' => $k, 'config_value' => $v, 'is_encrypted' => 0]);
                }
            }
            getAppConfig('shadow_saas_request_recipients', null, true);
            $auth->audit($user['id'], 'config_update_shadow_saas_requests', 'app_config', null, ['new' => $ssrVals]);
            $success = t('admin_email.ssr_saved');
        }
    }
}

// ============================================================================
// POST Handler: send_shadow_saas_alert_test (sample digest to the saved recipients)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_shadow_saas_alert_test'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        require_once __DIR__ . '/../../classes/VendorPrivacyService.php';
        EmailService::seedDefaultTemplates($db);
        $ssTo = VendorPrivacyService::parseRecipients(getAppConfig('shadow_saas_alert_recipients', ''));
        $ssTpl = $db->fetchOne("SELECT * FROM email_templates WHERE template_category = 'shadow_saas' AND template_key = 'privacy_risk_increase' AND assessment_template_id IS NULL");
        $ssSvc = new EmailService($db, new Encryption());
        if (!$ssTo) {
            $error = t('admin_email.ss_recipients_required');
        } elseif (!$ssSvc->isEnabled()) {
            $error = t('admin_email.disabled_enable_settings');
        } elseif (!$ssTpl) {
            $error = t('admin_email.template_not_found');
        } else {
            $ssSent = 0; $ssErr = '';
            foreach ($ssTo as $addr) {
                $r = $ssSvc->sendTemplateTest($ssTpl, $addr);
                if (!empty($r['success'])) $ssSent++; else $ssErr = (string)($r['message'] ?? '');
            }
            $auth->audit($user['id'], 'shadow_saas_alert_test_sent', 'email_templates', (int)$ssTpl['id'], ['new' => ['recipients' => $ssTo, 'sent' => $ssSent]]);
            if ($ssSent > 0) $success = t('admin_email.ss_test_sent', $ssSent);
            if ($ssErr !== '') $error = $ssErr;
        }
    }
}

// ============================================================================
// POST Handler: save_procurement_digest_settings
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_procurement_digest_settings'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        $digestEnabled = ($_POST['procurement_digest_enabled'] ?? '0') === '1' ? '1' : '0';
        $digestRecipients = trim($_POST['procurement_digest_recipients'] ?? '');

        $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('procurement_digest_enabled', :v, 'Enable/disable the procurement update digest email') ON DUPLICATE KEY UPDATE config_value = :v2", [':v' => $digestEnabled, ':v2' => $digestEnabled]);
        $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('procurement_digest_recipients', :v, 'Comma-separated email addresses for the procurement update digest') ON DUPLICATE KEY UPDATE config_value = :v2", [':v' => $digestRecipients, ':v2' => $digestRecipients]);

        $success = t('admin_email.digest_settings_saved');
    }
}

// ============================================================================
// POST Handler: send_procurement_digest_now
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_procurement_digest_now'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        // Canonical "vendors in review with their latest update" query.
        $digestVendors = $db->fetchAll(
            "SELECT r.id, r.vendor_name, r.status, u.update_text, u.created_at AS update_date
             FROM vendor_onboarding_requests r
             JOIN vendor_procurement_updates u
               ON u.id = (SELECT u2.id FROM vendor_procurement_updates u2 WHERE u2.request_id = r.id ORDER BY u2.created_at DESC, u2.id DESC LIMIT 1)
             WHERE r.status IN ('in_review','ai_review')
             ORDER BY u.created_at DESC"
        );

        if (empty($digestVendors)) {
            $error = t('admin_email.no_vendors_in_review');
        } else {
            $digestRecipientStr = getAppConfig('procurement_digest_recipients', '');
            $digestRecipients = array_filter(array_map('trim', explode(',', $digestRecipientStr)));

            if (empty($digestRecipients)) {
                $error = t('admin_email.no_digest_recipients');
            } else {
                $emailService = new EmailService($db, new Encryption());
                if (!$emailService->isEnabled()) {
                    $error = t('admin_email.email_disabled_settings');
                } else {
                    $sentCount = 0;
                    foreach ($digestRecipients as $digestEmail) {
                        if (!filter_var($digestEmail, FILTER_VALIDATE_EMAIL)) continue;
                        $result = $emailService->sendProcurementDigest($digestVendors, $digestEmail);
                        if ($result['success'] ?? false) {
                            $sentCount++;
                        }
                    }

                    $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('procurement_digest_last_run', :v, 'Last time the procurement update digest ran') ON DUPLICATE KEY UPDATE config_value = :v2", [':v' => date('Y-m-d H:i:s'), ':v2' => date('Y-m-d H:i:s')]);

                    if ($sentCount > 0) {
                        $success = t('admin_email.digest_sent_prefix') . $sentCount . t('admin_email.digest_sent_suffix');
                    } else {
                        $error = t('admin_email.digest_send_failed');
                    }
                }
            }
        }
    }
}
