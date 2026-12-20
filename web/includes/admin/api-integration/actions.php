<?php
// includes/admin/api-integration.php: POST handlers: AI platform settings, connection and FAIR tests, pricing and the
// monthly limit. Included in place; runs in the page's scope.
// ============================================================================
// POST Handler: update_ai_settings
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['update_openwebui']) || isset($_POST['update_ai_settings']))) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_api-integration.invalid_request_retry');
    } else {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();

            // Active platform selection (disabled / openwebui / librechat / custom)
            $activePlatform = in_array($_POST['ai_platform_active'] ?? '', ['openwebui', 'librechat', 'custom', 'anthropic', 'openai', 'disabled'])
                ? $_POST['ai_platform_active']
                : 'disabled';

            $settings = ['ai_platform_active' => $activePlatform];

            // OpenWebUI settings
            $apiUrl = trim($_POST['openwebui_api_url'] ?? '');
            $settings['openwebui_enabled'] = ($activePlatform === 'openwebui') ? '1' : '0';
            $settings['openwebui_api_url'] = (!empty($apiUrl) && filter_var($apiUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $apiUrl) && isConfigUrlHostSafe($apiUrl)) ? $apiUrl : '';
            $settings['openwebui_model'] = trim($_POST['openwebui_model'] ?? '');
            $settings['fair_ai_model'] = trim($_POST['fair_ai_model'] ?? '');
            $settings['openwebui_temperature'] = (string)max(0.0, min(2.0, floatval($_POST['openwebui_temperature'] ?? 0.7)));
            $settings['openwebui_max_tokens'] = (string)max(1, min(100000, intval($_POST['openwebui_max_tokens'] ?? 500)));

            // OpenWebUI JWT token (encrypted)
            $jwtToken = trim($_POST['openwebui_jwt_token'] ?? '');
            if (!empty($jwtToken)) {
                $settings['openwebui_jwt_token'] = $encryption->encrypt($jwtToken);
            } else {
                $existingToken = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'openwebui_jwt_token']
                );
                if ($existingToken) {
                    $settings['openwebui_jwt_token'] = $existingToken['config_value'];
                }
            }

            // LibreChat settings
            $lcApiUrl = trim($_POST['librechat_api_url'] ?? '');
            $settings['librechat_enabled'] = ($activePlatform === 'librechat') ? '1' : '0';
            $settings['librechat_api_url'] = (!empty($lcApiUrl) && filter_var($lcApiUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $lcApiUrl) && isConfigUrlHostSafe($lcApiUrl)) ? $lcApiUrl : '';
            $settings['librechat_model'] = trim($_POST['librechat_model'] ?? '');
            $settings['librechat_temperature'] = (string)max(0.0, min(2.0, floatval($_POST['librechat_temperature'] ?? 0.7)));
            $settings['librechat_max_tokens'] = (string)max(1, min(100000, intval($_POST['librechat_max_tokens'] ?? 500)));

            // LibreChat API key (encrypted)
            $lcApiKey = trim($_POST['librechat_api_key'] ?? '');
            if (!empty($lcApiKey)) {
                $settings['librechat_api_key'] = $encryption->encrypt($lcApiKey);
            } else {
                $existingKey = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'librechat_api_key']
                );
                if ($existingKey) {
                    $settings['librechat_api_key'] = $existingKey['config_value'];
                }
            }

            // Custom platform settings (curl-template style)
            $customApiUrl = trim($_POST['custom_api_url'] ?? '');
            $settings['custom_enabled'] = ($activePlatform === 'custom') ? '1' : '0';
            $settings['custom_api_url'] = (!empty($customApiUrl) && filter_var($customApiUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $customApiUrl) && isConfigUrlHostSafe($customApiUrl)) ? $customApiUrl : '';
            $settings['custom_headers'] = $_POST['custom_headers'] ?? '';
            $settings['custom_secret_header_name'] = trim($_POST['custom_secret_header_name'] ?? '');

            // Optional override for the orchestrator's web-search endpoint. If
            // empty, AIPlatformService auto-derives /v1/safe-search from the
            // API URL above. Setting this lets admins point at a different
            // search backend without changing the inference URL.
            $customSearchUrl = trim($_POST['custom_search_url'] ?? '');
            $settings['custom_search_url'] = (!empty($customSearchUrl) && filter_var($customSearchUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $customSearchUrl) && isConfigUrlHostSafe($customSearchUrl)) ? $customSearchUrl : '';

            // Custom secret header value (encrypted, leave blank to keep existing)
            $customSecretValue = trim($_POST['custom_secret_header_value'] ?? '');
            if (!empty($customSecretValue)) {
                $settings['custom_secret_header_value'] = $encryption->encrypt($customSecretValue);
            } else {
                $existingSecret = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'custom_secret_header_value']
                );
                if ($existingSecret) {
                    $settings['custom_secret_header_value'] = $existingSecret['config_value'];
                }
            }

            // Anthropic (Claude) native settings. The API URL defaults to the
            // canonical Messages endpoint when left blank so admins only have to
            // paste a key. Web search is attached automatically during scans.
            $anthropicApiUrl = trim($_POST['anthropic_api_url'] ?? '');
            $settings['anthropic_enabled'] = ($activePlatform === 'anthropic') ? '1' : '0';
            $settings['anthropic_api_url'] = (!empty($anthropicApiUrl) && filter_var($anthropicApiUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $anthropicApiUrl) && isConfigUrlHostSafe($anthropicApiUrl)) ? $anthropicApiUrl : 'https://api.anthropic.com/v1/messages';
            $settings['anthropic_model'] = trim($_POST['anthropic_model'] ?? '');
            $settings['anthropic_max_tokens'] = (string)max(1, min(100000, intval($_POST['anthropic_max_tokens'] ?? 4096)));

            // Anthropic API key (encrypted, leave blank to keep existing)
            $anthropicKey = trim($_POST['anthropic_api_key'] ?? '');
            if (!empty($anthropicKey)) {
                $settings['anthropic_api_key'] = $encryption->encrypt($anthropicKey);
            } else {
                $existingAnthropicKey = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'anthropic_api_key']
                );
                if ($existingAnthropicKey) {
                    $settings['anthropic_api_key'] = $existingAnthropicKey['config_value'];
                }
            }

            // OpenAI (ChatGPT) native settings. The search model is used only
            // for breach/OSINT scans, which need a web-search-capable model.
            $openaiApiUrl = trim($_POST['openai_api_url'] ?? '');
            $settings['openai_enabled'] = ($activePlatform === 'openai') ? '1' : '0';
            $settings['openai_api_url'] = (!empty($openaiApiUrl) && filter_var($openaiApiUrl, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $openaiApiUrl) && isConfigUrlHostSafe($openaiApiUrl)) ? $openaiApiUrl : 'https://api.openai.com/v1/chat/completions';
            $settings['openai_model'] = trim($_POST['openai_model'] ?? '');
            $settings['openai_search_model'] = trim($_POST['openai_search_model'] ?? '');
            $settings['openai_temperature'] = (string)max(0.0, min(2.0, floatval($_POST['openai_temperature'] ?? 0.7)));
            $settings['openai_max_tokens'] = (string)max(1, min(100000, intval($_POST['openai_max_tokens'] ?? 4096)));

            // OpenAI API key (encrypted, leave blank to keep existing)
            $openaiKey = trim($_POST['openai_api_key'] ?? '');
            if (!empty($openaiKey)) {
                $settings['openai_api_key'] = $encryption->encrypt($openaiKey);
            } else {
                $existingOpenaiKey = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'openai_api_key']
                );
                if ($existingOpenaiKey) {
                    $settings['openai_api_key'] = $existingOpenaiKey['config_value'];
                }
            }

            // Save all settings
            foreach ($settings as $key => $value) {
                $isEncrypted = in_array($key, ['openwebui_jwt_token', 'librechat_api_key', 'custom_secret_header_value', 'anthropic_api_key', 'openai_api_key']) ? 1 : 0;
                $existing = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :key', [':key' => $key]);
                if ($existing) {
                    $db->update('app_config', ['config_value' => $value, 'is_encrypted' => $isEncrypted], 'config_key = :key', [':key' => $key]);
                } else {
                    $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => $isEncrypted]);
                }
            }

            $db->commit();

            $auditData = $settings;
            unset(
                $auditData['openwebui_jwt_token'],
                $auditData['librechat_api_key'],
                $auditData['custom_headers'],
                $auditData['custom_secret_header_value'],
                $auditData['anthropic_api_key'],
                $auditData['openai_api_key']
            );
            $auth->audit($user['id'], 'config_update_ai_settings', 'app_config', null, ['new' => $auditData]);
            $success = t('admin_api-integration.settings_saved');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating AI config: ' . $e->getMessage());
            $error = t('admin_api-integration.update_failed');
        }
    }
}

// ============================================================================
// Test handlers: connection (default model) and FAIR Analysis (purpose=fair).
// Both use the SAVED config via AIPlatformService, so Save before testing.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_ai_connection'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_api-integration.invalid_request_retry');
    } else {
        require_once __DIR__ . '/../../classes/AIPlatformService.php';
        $r = AIPlatformService::getInstance()->testConnection();
        if ($r['success']) {
            $success = t('admin_ai-platform.test_connection') . ' — ' . t('admin_api-integration.settings_saved') . ' (' . $r['platform'] . ', ' . $r['model'] . ')';
        } else {
            $error = 'Connection failed: ' . ($r['message'] ?? 'Unknown error');
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_fair_analysis'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_api-integration.invalid_request_retry');
    } else {
        require_once __DIR__ . '/../../classes/AIPlatformService.php';
        $ai = AIPlatformService::getInstance();
        $r = $ai->chatCompletion(
            [['role' => 'user', 'content' => 'Reply with only this JSON and nothing else: {"ok": true}']],
            ['purpose' => 'fair', 'max_tokens' => 50]
        );
        if ($r['success']) {
            $success = t('admin_ai-platform.test_fair_ok') . ' (' . $ai->getModel('fair') . ') — ' . trim((string)$r['content']);
        } else {
            $error = t('admin_ai-platform.test_fair_fail') . ' ' . ($r['error'] ?? 'Unknown error');
        }
    }
}

// ============================================================================
// POST Handler: AI pricing and monthly budget (feeds ai_usage_log costs)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ai_costs'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_api-integration.invalid_request_retry');
    } else {
        require_once __DIR__ . '/../../classes/AIPlatformService.php';
        // Blank = use the model's list price. Otherwise a non-negative number.
        $num = function ($v, float $max) {
            $v = trim((string)$v);
            if ($v === '') return '';
            if (!is_numeric($v) || (float)$v < 0 || (float)$v > $max) return null;
            return rtrim(rtrim(number_format((float)$v, 6, '.', ''), '0'), '.') ?: '0';
        };
        $vals = [
            'ai_platform_budget_limit'               => $num($_POST['budget_limit'] ?? '', 1e12),
            'ai_platform_budget_unit'                => (($_POST['budget_unit'] ?? 'usd') === 'tokens') ? 'tokens' : 'usd',
            'ai_platform_budget_warn_pct'            => (string)max(1, min(100, (int)($_POST['budget_warn_pct'] ?? 80) ?: 80)),
            'ai_platform_budget_pause_background'    => isset($_POST['budget_pause_background']) ? '1' : '0',
        ];
        // Rates for every platform, not just the active one, so an admin can
        // price a switch before making it. Platform names come from the
        // fixed list, never from the submitted keys.
        $priceIn = is_array($_POST['price'] ?? null) ? $_POST['price'] : [];
        $costModelIn = is_array($_POST['cost_model'] ?? null) ? $_POST['cost_model'] : [];
        foreach (AIPlatformService::PLATFORMS as $plat) {
            $row = is_array($priceIn[$plat] ?? null) ? $priceIn[$plat] : [];
            foreach (['input', 'output', 'search'] as $kind) {
                $vals['ai_platform_price_' . $plat . '_' . $kind] = $num($row[$kind] ?? '', 10000);
            }
            if (isset(AIPlatformService::COST_MODEL_KEYS[$plat])) {
                $label = trim((string)($costModelIn[$plat] ?? ''));
                $vals[AIPlatformService::COST_MODEL_KEYS[$plat]] = preg_match('~^[A-Za-z0-9._:/@-]{0,100}$~', $label) ? $label : null;
            }
        }
        if (in_array(null, $vals, true)) {
            $error = t('admin_api-integration.costs_invalid');
        } else {
            foreach ($vals as $k => $v) {
                if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $k])) {
                    $db->update('app_config', ['config_value' => $v], 'config_key = :k', [':k' => $k]);
                } else {
                    $db->insert('app_config', ['config_key' => $k, 'config_value' => $v, 'is_encrypted' => 0]);
                }
            }
            $auth->audit($user['id'], 'config_update_ai_costs', 'app_config', null, ['new' => $vals]);
            $success = t('admin_api-integration.costs_saved');
        }
    }
}

