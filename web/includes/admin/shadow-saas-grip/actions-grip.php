<?php
// includes/admin/shadow-saas-grip.php: POST handlers: request method, Grip and Zscaler settings and tests, Run Now and
// the privacy review run. Included in place; runs in the page's scope.
// ============================================================================
// POST: Shadow SaaS request method (Grip justification vs FairTPRM email + forms)
// ============================================================================
require_once __DIR__ . '/../../classes/ShadowSaasRequestService.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ss_request_method'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        $ssrMethod = ($_POST['shadow_saas_request_method'] ?? '') === ShadowSaasRequestService::METHOD_FAIRTPRM
            ? ShadowSaasRequestService::METHOD_FAIRTPRM : ShadowSaasRequestService::METHOD_GRIP;
        if ($ssrMethod === ShadowSaasRequestService::METHOD_GRIP && getAppConfig('grip_enabled', '0') !== '1') {
            $error = t('admin_shadow-saas-grip.ssr_grip_needs_grip');
        } else {
            $ssrOld = ShadowSaasRequestService::configuredMethod();
            if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => 'shadow_saas_request_method'])) {
                $db->update('app_config', ['config_value' => $ssrMethod], 'config_key = :k', [':k' => 'shadow_saas_request_method']);
            } else {
                $db->insert('app_config', ['config_key' => 'shadow_saas_request_method', 'config_value' => $ssrMethod, 'is_encrypted' => 0]);
            }
            getAppConfig('shadow_saas_request_method', null, true);
            $auth->audit($user['id'], 'config_update_shadow_saas_request_method', 'app_config', null, [
                'old' => ['shadow_saas_request_method' => $ssrOld], 'new' => ['shadow_saas_request_method' => $ssrMethod],
            ]);
            $success = t('admin_shadow-saas-grip.ssr_saved');
        }
    }
}

// ============================================================================
// POST: save Grip settings
// ----------------------------------------------------------------------------
// The page renders two independent <form>s (connection card + schedule card),
// each with its own "Save" button bound to name="update_grip". A hidden
// grip_form input identifies which form was submitted so we only touch the
// settings that belong to that form - saving the connection card no longer
// resets the cron schedule, and vice versa.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_grip'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();
            $formId = in_array($_POST['grip_form'] ?? '', ['schedule', 'privacy'], true) ? $_POST['grip_form'] : 'connection';
            $settings = [];

            if ($formId === 'connection') {
                $rawBase = trim($_POST['grip_base_url'] ?? '');
                if ($rawBase === '') {
                    $rawBase = 'https://tenant.dep.grip.security/public/saas';
                }
                // Strip trailing slash; reject anything that isn't an http(s) URL.
                $rawBase = rtrim($rawBase, '/');
                if (!preg_match('#^https?://[^\s]+$#i', $rawBase)) {
                    throw new Exception(t('admin_shadow-saas-grip.server_url_invalid'));
                }
                // SECURITY (SSRF): reject cloud-metadata / loopback hosts (the API token is
                // sent to this endpoint). Private LAN hosts remain allowed for on-prem Grip.
                if (!isConfigUrlHostSafe($rawBase)) {
                    throw new Exception(t('admin_shadow-saas-grip.server_url_host_not_allowed'));
                }

                $settings['grip_enabled']  = isset($_POST['grip_enabled']) ? '1' : '0';
                $settings['grip_base_url'] = $rawBase;
                // Data source: 'live' = query the Grip API on every view;
                // 'local' = serve the hydrated DB snapshot (caching, lighter on the
                // API) and full-refresh (truncate + re-hydrate) on each sync.
                $settings['grip_data_source'] = (($_POST['grip_data_source'] ?? 'live') === 'local') ? 'local' : 'live';
                // Flow Grip "Security Incident Detected" alerts into the Breach Alerts
                // system on each hydration. Also requires Grip enabled (above) and the
                // Breach/Cyber Alert master switch (admin.php?section=email).
                $settings['grip_breach_sync_enabled'] = isset($_POST['grip_breach_sync_enabled']) ? '1' : '0';
                // Write TPRM status back into Grip: FairTPRM labels and the vendor
                // relationship manager as the app's primary contact.
                $settings['grip_writeback_enabled'] = isset($_POST['grip_writeback_enabled']) ? '1' : '0';
                // With write-back on, also label apps with their AI privacy ratings.
                $settings['grip_writeback_privacy_labels'] = isset($_POST['grip_writeback_privacy_labels']) ? '1' : '0';

                $newToken = trim($_POST['grip_api_token'] ?? '');
                if ($newToken !== '') {
                    $settings['grip_api_token'] = $encryption->encrypt($newToken);
                }

                // Mutual exclusion: Grip and Hero can't both be enabled.
                if ($settings['grip_enabled'] === '1') {
                    $settings['hero_enabled'] = '0';
                }
            } elseif ($formId === 'privacy') {
                // AI vendor privacy review (VendorPrivacyService). "Use AI" can only
                // be switched on while an AI platform is enabled.
                $wantAi = isset($_POST['grip_ai_privacy_enabled']);
                if ($wantAi && !AIPlatformService::getInstance()->isEnabled()) {
                    throw new Exception(t('admin_shadow-saas-grip.privacy_needs_ai'));
                }
                $settings['grip_ai_privacy_enabled']       = $wantAi ? '1' : '0';
                $settings['grip_ai_privacy_interval_days'] = (string)max(7, min(365, (int)($_POST['grip_ai_privacy_interval_days'] ?? 30) ?: 30));
                $settings['grip_ai_privacy_daily_cap']     = (string)max(1, min(5000, (int)($_POST['grip_ai_privacy_daily_cap'] ?? 150) ?: 150));
                $settings['grip_ai_privacy_web_search']    = isset($_POST['grip_ai_privacy_web_search']) ? '1' : '0';
                $model = trim((string)($_POST['grip_ai_privacy_model'] ?? ''));
                if ($model !== '' && !preg_match('~^[A-Za-z0-9._:/@-]{1,100}$~', $model)) {
                    throw new Exception(t('admin_shadow-saas-grip.privacy_model_invalid'));
                }
                $settings['grip_ai_privacy_model'] = $model;
                $pSchedule = trim($_POST['privacy_schedule'] ?? '30 3 * * *');
                if (!isValidCronExpression($pSchedule)) {
                    throw new Exception(t('admin_shadow-saas-grip.invalid_cron'));
                }
                $settings['cron_vendor_privacy_review_enabled']  = $wantAi ? '1' : '0';
                $settings['cron_vendor_privacy_review_schedule'] = $pSchedule;
            } else { // 'schedule'
                // Shared rehydration schedule. Stored under the cron_* convention
                // (cron_<key>_enabled / cron_<key>_schedule) so regenerateCrontab()
                // installs it exactly like every other job, and edited here instead
                // of on the Scheduler page (the job is 'hidden' there).
                $schedule = trim($_POST['rehydrate_schedule'] ?? '0 2 * * *');
                if (!isValidCronExpression($schedule)) {
                    throw new Exception(t('admin_shadow-saas-grip.invalid_cron'));
                }
                $settings['cron_shadow_saas_rehydrate_enabled']  = isset($_POST['rehydrate_enabled']) ? '1' : '0';
                $settings['cron_shadow_saas_rehydrate_schedule'] = $schedule;
                // Grip new-app discovery (hidden grip_discovery job), saved with
                // the same form so both Grip schedules live in one place.
                $discSchedule = trim($_POST['discovery_schedule'] ?? '*/15 * * * *');
                if (!isValidCronExpression($discSchedule)) {
                    throw new Exception(t('admin_shadow-saas-grip.invalid_cron'));
                }
                $settings['cron_grip_discovery_enabled']  = isset($_POST['discovery_enabled']) ? '1' : '0';
                $settings['cron_grip_discovery_schedule'] = $discSchedule;
            }

            foreach ($settings as $key => $value) {
                // Defensive: every config_value column is NOT NULL; coerce to string.
                if ($value === null) { $value = ''; }
                $isEncrypted = ($key === 'grip_api_token') ? 1 : 0;
                $existing = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $key]);
                if ($existing) {
                    $db->update('app_config', ['config_value' => $value, 'is_encrypted' => $isEncrypted], 'config_key = :k', [':k' => $key]);
                } else {
                    $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => $isEncrypted]);
                }
            }

            $db->commit();
            $auth->audit($user['id'], 'config_update_grip', 'app_config', null, ['form' => $formId, 'new' => $settings]);
            if ($formId === 'privacy') {
                $success = regenerateCrontab($db, cronJobDefinitions()) ? t('admin_shadow-saas-grip.privacy_saved') : t('admin_shadow-saas-grip.schedule_save_crontab_failed');
            } elseif ($formId === 'schedule') {
                // Install/refresh the crontab so the schedule change takes effect
                // immediately (same mechanism the Scheduler page uses).
                if (regenerateCrontab($db, cronJobDefinitions())) {
                    $success = t('admin_shadow-saas-grip.schedule_updated');
                } else {
                    $error = t('admin_shadow-saas-grip.schedule_save_crontab_failed');
                }
            } else {
                $success = t('admin_shadow-saas-grip.grip_config_updated');
            }
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $e2) {}
            error_log('Error updating Grip config: ' . $e->getMessage());
            $error = t('admin_shadow-saas-grip.grip_config_update_failed_prefix') . $e->getMessage();
        }
    }
}

// ============================================================================
// POST: save Zscaler settings
// ----------------------------------------------------------------------------
// Single connection card on the Grip tab. Mirrors the Grip save pattern:
// hidden zscaler_form input differentiates this submission from the Grip
// forms above. Sensitive values (password, api_key) are encrypted at rest.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_zscaler'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();
            $settings = [];

            $rawUrl = rtrim(trim($_POST['zscaler_api_url'] ?? ''), '/');
            if ($rawUrl !== '' && !preg_match('#^https?://[^\s]+$#i', $rawUrl)) {
                throw new Exception(t('admin_shadow-saas-grip.api_url_invalid'));
            }
            // SECURITY (SSRF): reject cloud-metadata / loopback hosts (credentials are POSTed
            // to this endpoint). Private LAN hosts remain allowed for on-prem Zscaler proxies.
            if ($rawUrl !== '' && !isConfigUrlHostSafe($rawUrl)) {
                throw new Exception(t('admin_shadow-saas-grip.api_url_host_not_allowed'));
            }

            $settings['zscaler_enabled']       = isset($_POST['zscaler_enabled']) ? '1' : '0';
            $settings['zscaler_api_url']       = $rawUrl;
            $settings['zscaler_vanity_domain'] = trim($_POST['zscaler_vanity_domain'] ?? '');
            $settings['zscaler_username']      = trim($_POST['zscaler_username'] ?? '');
            $settings['zscaler_url_category']  = trim($_POST['zscaler_url_category'] ?? '');

            $newPwd = (string)($_POST['zscaler_password'] ?? '');
            if ($newPwd !== '') {
                $settings['zscaler_password'] = $encryption->encrypt($newPwd);
            }
            $newKey = trim($_POST['zscaler_api_key'] ?? '');
            if ($newKey !== '') {
                $settings['zscaler_api_key'] = $encryption->encrypt($newKey);
            }

            foreach ($settings as $key => $value) {
                if ($value === null) { $value = ''; }
                $isEncrypted = in_array($key, ['zscaler_password', 'zscaler_api_key'], true) ? 1 : 0;
                $existing = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $key]);
                if ($existing) {
                    $db->update('app_config', ['config_value' => $value, 'is_encrypted' => $isEncrypted], 'config_key = :k', [':k' => $key]);
                } else {
                    $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => $isEncrypted]);
                }
            }

            $db->commit();
            // Audit without leaking encrypted values
            $auditPayload = $settings;
            foreach (['zscaler_password', 'zscaler_api_key'] as $k) {
                if (isset($auditPayload[$k])) $auditPayload[$k] = '[encrypted]';
            }
            $auth->audit($user['id'], 'config_update_zscaler', 'app_config', null, ['new' => $auditPayload]);
            $success = t('admin_shadow-saas-grip.zscaler_config_updated');
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $e2) {}
            error_log('Error updating Zscaler config: ' . $e->getMessage());
            $error = t('admin_shadow-saas-grip.zscaler_config_update_failed_prefix') . $e->getMessage();
        }
    }
}

// ============================================================================
// POST: test Zscaler connection
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_zscaler_connection'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $svc = new ZscalerService();
            $result = $svc->testConnection();
            if ($result['success']) {
                $success = t('admin_shadow-saas-grip.zscaler_test_prefix') . $result['message'];
            } else {
                $error = t('admin_shadow-saas-grip.zscaler_test_failed_prefix') . $result['message'];
            }
        } catch (Throwable $e) {
            error_log('Zscaler connection test error: ' . $e->getMessage());
            $error = t('admin_shadow-saas-grip.zscaler_test_error');
        }
    }
}

// ============================================================================
// POST: test Grip connection
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_grip_connection'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $svc = new GripService();
            $result = $svc->testConnection();
            if ($result['success']) {
                $success = t('admin_shadow-saas-grip.grip_test_prefix') . $result['message'];
            } else {
                $error = t('admin_shadow-saas-grip.grip_test_failed_prefix') . $result['message'];
            }
        } catch (Throwable $e) {
            error_log('Grip connection test error: ' . $e->getMessage());
            $error = t('admin_shadow-saas-grip.grip_test_error');
        }
    }
}

// ============================================================================
// POST: Run Now (background hydration)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_grip_now'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        $cronScript = realpath(__DIR__ . '/../../../cron/shadow-saas-sync.php');
        if (!$cronScript || !is_file($cronScript)) {
            $error = t('admin_shadow-saas-grip.sync_script_not_found');
        } else {
            $logFile = '/var/log/php/cron-shadow-saas-rehydrate.log';
            $cmd = sprintf(
                'nohup /usr/bin/php %s --manual --user-id=%d --verbose >> %s 2>&1 &',
                escapeshellarg($cronScript),
                (int)($user['id'] ?? 0),
                escapeshellarg($logFile)
            );
            // exec() is disabled by the web hardening (99-hardening.ini); proc_open
            // is permitted. $cmd already backgrounds itself (nohup … &), so the
            // wrapping sh returns immediately.
            $_gsProc = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $_gsPipes);
            if (is_resource($_gsProc)) {
                if (isset($_gsPipes[1])) { fclose($_gsPipes[1]); }
                if (isset($_gsPipes[2])) { fclose($_gsPipes[2]); }
                proc_close($_gsProc);
            }
            $auth->audit($user['id'], 'shadow_saas_run_now', 'shadow_saas_grip_sync_log', null, ['log_file' => $logFile]);
            $success = t('admin_shadow-saas-grip.rehydration_started');
        }
    }
}

// ============================================================================
// POST: Run the vendor privacy review now (background, up to the daily cap)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_privacy_now'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } elseif (($why = VendorPrivacyService::notReadyReason($db)) !== null) {
        // Say exactly why, instead of a button that silently does nothing.
        $error = t('vendor-privacy.not_ready_' . $why);
    } elseif (($why = VendorPrivacyService::startBackground(['--manual', '--verbose'])) !== null) {
        $error = t('vendor-privacy.start_' . $why);
    } else {
        $auth->audit($user['id'], 'vendor_privacy_run_now', 'vendor_privacy_reviews', null, []);
        $success = t('admin_shadow-saas-grip.privacy_started');
    }
}

