<?php
// includes/admin/general.php: POST handlers (CSRF checked): general settings, the default theme and branding uploads.
// Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_config'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin.general.error_invalid_request');
    } else {
        try {
            $authType = $_POST['auth_type'] ?? 'local';

            $db->beginTransaction();

            // Validate auth_type against allowed values
            if (!in_array($authType, ['local', 'saml'], true)) {
                $authType = 'local';
            }

            // Validate timezone against PHP's known timezone list
            $appTimezone = $_POST['app_timezone'] ?? 'America/New_York';
            if (!in_array($appTimezone, timezone_identifiers_list(), true)) {
                $appTimezone = 'America/New_York';
            }

            // Validate app_url: must be a valid URL with http(s) scheme, strip trailing slash
            $appUrl = trim($_POST['app_url'] ?? '');
            if ($appUrl !== '' && !preg_match('#^https?://[a-zA-Z0-9.\-]+(:[0-9]+)?(/.*)?$#', $appUrl)) {
                $appUrl = '';
            }
            $appUrl = rtrim($appUrl, '/');

            // Language settings. Default must be a known code; the enabled set is
            // validated against the known codes with English always forced in.
            $knownLanguages = i18nLanguages();
            $defaultLanguage = $_POST['default_language'] ?? 'en';
            if (!isset($knownLanguages[$defaultLanguage])) {
                $defaultLanguage = 'en';
            }
            $enabledLanguages = array_values(array_filter(
                (array)($_POST['enabled_languages'] ?? []),
                function ($code) use ($knownLanguages) { return isset($knownLanguages[$code]); }
            ));
            if (!in_array('en', $enabledLanguages, true)) {
                array_unshift($enabledLanguages, 'en');
            }
            // Don't let the default get switched off in the enabled set.
            if (!in_array($defaultLanguage, $enabledLanguages, true)) {
                $enabledLanguages[] = $defaultLanguage;
            }

            $configs = [
                'company_name' => trim($_POST['company_name'] ?? ''),
                'app_url' => $appUrl,
                'auth_type' => $authType,
                'session_timeout' => max(300, min(86400, intval($_POST['session_timeout'] ?? 3600))),
                'max_login_attempts' => max(1, min(50, intval($_POST['max_login_attempts'] ?? 5))),
                'lockout_duration' => max(60, min(86400, intval($_POST['lockout_duration'] ?? 1800))),
                'app_timezone' => $appTimezone,
                'log_retention_days' => max(0, min(3650, intval($_POST['log_retention_days'] ?? 90))),
                'default_language' => $defaultLanguage,
                'enabled_languages' => json_encode($enabledLanguages)
            ];

            foreach ($configs as $key => $value) {
                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => $key]
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        ['config_value' => $value],
                        'config_key = :key',
                        [':key' => $key]
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => $key,
                        'config_value' => $value,
                        'is_encrypted' => 0
                    ]);
                }
            }

            $db->commit();
            $auth->audit($user['id'], 'config_update', 'app_config', null, [
                'new' => $configs
            ]);
            $success = t('admin.general.config_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating config: ' . $e->getMessage());
            $error = t('admin.general.config_update_failed');
        }
    }
}

// ============================================================================
// POST Handler: update_default_theme
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_default_theme'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin.general.error_invalid_request');
    } else {
        try {
            $db->beginTransaction();

            $themeConfigs = [
                'header_color' => safeColor($_POST['header_color'] ?? '', '#35a0a3'),
                'footer_color' => safeColor($_POST['footer_color'] ?? '', '#1a365d'),
                'button_color' => safeColor($_POST['button_color'] ?? '', '#35a0a3'),
                'nav_fill_color' => safeColor($_POST['nav_fill_color'] ?? '', '#e9ecef'),
                'nav_font_color' => safeColor($_POST['nav_font_color'] ?? '', '#1f1e1e'),
                'nav_width' => max(150, min(400, intval($_POST['nav_width'] ?? 220))),
            ];

            foreach ($themeConfigs as $key => $value) {
                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => $key]
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        ['config_value' => $value],
                        'config_key = :key',
                        [':key' => $key]
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => $key,
                        'config_value' => $value,
                        'is_encrypted' => 0
                    ]);
                }
            }

            $db->commit();
            $auth->audit($user['id'], 'config_update_theme', 'app_config', null, [
                'new' => $themeConfigs
            ]);
            $success = t('admin.general.theme_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating default theme: ' . $e->getMessage());
            $error = t('admin.general.theme_update_failed');
        }
    }
}

// ============================================================================
// POST Handler: upload_branding
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_branding'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin.general.error_invalid_request');
    } else {
        try {
            $allowedMimes = [
                'image/png', 'image/jpeg', 'image/gif',
                'image/x-icon', 'image/vnd.microsoft.icon',
                'image/svg+xml'
            ];
            $maxSize = 2 * 1024 * 1024; // 2MB
            $brandingDir = is_dir('/persistent/branding') ? '/persistent/branding' : APP_ROOT . '/app/images';

            $uploadFields = [
                'header_logo' => ['filename' => 'logo-default-418x78.png', 'config_key' => 'logo_url'],
                'footer_logo' => ['filename' => 'logo-inverse-416x78.png', 'config_key' => 'footer_logo_url'],
                'favicon'     => ['filename' => 'favicon.ico', 'config_key' => null],
            ];

            $changes = [];
            $db->beginTransaction();

            foreach ($uploadFields as $field => $info) {
                // Handle reset checkbox
                if (!empty($_POST['reset_' . $field])) {
                    $defaultBackup = $brandingDir . '/' . $info['filename'] . '.default';
                    if (file_exists($defaultBackup)) {
                        copy($defaultBackup, $brandingDir . '/' . $info['filename']);
                    }
                    if ($info['config_key']) {
                        $db->delete(
                            'app_config',
                            'config_key = :key',
                            [':key' => $info['config_key']]
                        );
                    }
                    $changes[] = $field . ' reset to default';
                    continue;
                }

                // Handle file upload
                if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('Upload error for ' . $field . '.');
                }
                if ($_FILES[$field]['size'] > $maxSize) {
                    throw new Exception('File too large for ' . $field . ' (max 2 MB).');
                }

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES[$field]['tmp_name']);
                if (!in_array($mime, $allowedMimes, true)) {
                    throw new Exception('Invalid file type for ' . $field . ': ' . $mime);
                }

                $targetPath = $brandingDir . '/' . $info['filename'];

                // Save a backup of the original on first custom upload
                $defaultBackup = $targetPath . '.default';
                if (!file_exists($defaultBackup) && file_exists($targetPath)) {
                    copy($targetPath, $defaultBackup);
                }

                if (!move_uploaded_file($_FILES[$field]['tmp_name'], $targetPath)) {
                    throw new Exception('Failed to save ' . $field . '.');
                }
                chmod($targetPath, 0644);

                // Store path in app_config
                if ($info['config_key']) {
                    $configValue = 'app/images/' . $info['filename'];
                    $existing = $db->fetchOne(
                        'SELECT id FROM app_config WHERE config_key = :key',
                        [':key' => $info['config_key']]
                    );
                    if ($existing) {
                        $db->update(
                            'app_config',
                            ['config_value' => $configValue],
                            'config_key = :key',
                            [':key' => $info['config_key']]
                        );
                    } else {
                        $db->insert('app_config', [
                            'config_key' => $info['config_key'],
                            'config_value' => $configValue,
                            'is_encrypted' => 0
                        ]);
                    }
                }

                $changes[] = $field . ' uploaded';
            }

            $db->commit();

            if (!empty($changes)) {
                $auth->audit($user['id'], 'branding_update', 'app_config', null, [
                    'changes' => $changes
                ]);
                $success = t('admin.general.branding_updated');
            } else {
                $success = t('admin.general.no_changes');
            }
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error uploading branding: ' . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}
