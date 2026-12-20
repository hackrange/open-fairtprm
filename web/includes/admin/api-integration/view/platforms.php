<?php /*
   includes/admin/api-integration.php: Platform selector and each platform's settings. Included in place; runs in the
   page's scope.
*/ ?>
    <!-- Platform Selector -->
    <div class="card" style="margin-bottom: 20px;">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.ai_platform')); ?></h3>
        <div style="display: flex; gap: 16px; flex-wrap: wrap;">
            <label class="api-choice <?php echo $activePlatform === 'disabled' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="disabled" <?php echo $activePlatform === 'disabled' ? 'checked' : ''; ?>>
                <span class="api-choice-label"><?php echo e(t('admin_api-integration.disabled')); ?></span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.disabled_desc')); ?></span>
            </label>
            <label class="api-choice <?php echo $activePlatform === 'openwebui' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="openwebui" <?php echo $activePlatform === 'openwebui' ? 'checked' : ''; ?>>
                <span class="api-choice-label"><?php echo e(t('admin_api-integration.openwebui')); ?></span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.jwt_authentication')); ?></span>
            </label>
            <label class="api-choice <?php echo $activePlatform === 'librechat' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="librechat" <?php echo $activePlatform === 'librechat' ? 'checked' : ''; ?>>
                <span class="api-choice-label"><?php echo e(t('admin_api-integration.librechat')); ?></span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.api_key_authentication')); ?></span>
            </label>
            <label class="api-choice <?php echo $activePlatform === 'custom' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="custom" <?php echo $activePlatform === 'custom' ? 'checked' : ''; ?>>
                <span class="api-choice-label"><?php echo e(t('admin_api-integration.custom')); ?></span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.curl_style_headers')); ?></span>
            </label>
            <label class="api-choice <?php echo $activePlatform === 'anthropic' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="anthropic" <?php echo $activePlatform === 'anthropic' ? 'checked' : ''; ?>>
                <span class="api-choice-label">Anthropic (Claude)</span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.native_api_web_search')); ?></span>
            </label>
            <label class="api-choice <?php echo $activePlatform === 'openai' ? 'api-choice-active' : ''; ?>">
                <input type="radio" name="ai_platform_active" value="openai" <?php echo $activePlatform === 'openai' ? 'checked' : ''; ?>>
                <span class="api-choice-label">OpenAI (ChatGPT)</span>
                <span class="api-choice-desc"><?php echo e(t('admin_api-integration.native_api_web_search')); ?></span>
            </label>
        </div>
    </div>

    <!-- OpenWebUI Settings -->
    <div class="card" id="panel-openwebui" style="margin-bottom: 20px;<?php echo $activePlatform !== 'openwebui' ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.openwebui_config')); ?></h3>
        <div class="form-group">
            <label for="openwebui_api_url"><?php echo e(t('admin_api-integration.api_url')); ?></label>
            <input type="text" id="openwebui_api_url" name="openwebui_api_url" class="form-control" value="<?php echo e($owApiUrl); ?>" placeholder="https://your-openwebui.com/api/chat/completions">
        </div>
        <div class="form-group">
            <label for="openwebui_jwt_token"><?php echo e(t('admin_api-integration.jwt_auth_token')); ?></label>
            <input type="password" id="openwebui_jwt_token" name="openwebui_jwt_token" class="form-control" placeholder="<?php echo e(!empty($owJwtToken) ? t('admin_api-integration.masked_leave_blank_to_keep') : t('admin_api-integration.enter_jwt_token_placeholder')); ?>">
            <div class="form-help"><?php echo e(t('admin_api-integration.stored_encrypted_token')); ?></div>
        </div>
        <div class="form-group">
            <label for="openwebui_model"><?php echo e(t('admin_api-integration.default_model')); ?></label>
            <input type="text" id="openwebui_model" name="openwebui_model" class="form-control" value="<?php echo e($owModel); ?>" placeholder="e.g. gemma-3-27b-it">
            <div style="display:flex;gap:8px;margin-top:6px;align-items:center;">
                <select class="form-control ai-model-select" data-target="openwebui_model" style="flex:1;">
                    <option value=""><?php echo e(t('admin_ai-platform.models_not_loaded')); ?></option>
                </select>
                <button type="button" class="btn ai-load-models" style="background:#6b7280;border-color:#6b7280;color:#fff;white-space:nowrap;"><?php echo e(t('admin_ai-platform.load_models')); ?></button>
            </div>
            <div class="form-help ai-models-msg" style="margin-top:4px;"></div>
        </div>
        <div style="display: flex; gap: 16px;">
            <div class="form-group" style="flex: 1;">
                <label for="openwebui_temperature"><?php echo e(t('admin_api-integration.temperature')); ?></label>
                <input type="number" id="openwebui_temperature" name="openwebui_temperature" class="form-control" step="0.1" min="0" max="2" value="<?php echo e($owTemperature); ?>">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="openwebui_max_tokens"><?php echo e(t('admin_api-integration.max_tokens')); ?></label>
                <input type="number" id="openwebui_max_tokens" name="openwebui_max_tokens" class="form-control" min="1" value="<?php echo e($owMaxTokens); ?>">
            </div>
        </div>
    </div>

    <!-- LibreChat Settings -->
    <div class="card" id="panel-librechat" style="margin-bottom: 20px;<?php echo $activePlatform !== 'librechat' ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.librechat_config')); ?></h3>
        <div class="form-group">
            <label for="librechat_api_url"><?php echo e(t('admin_api-integration.api_url')); ?></label>
            <input type="text" id="librechat_api_url" name="librechat_api_url" class="form-control" value="<?php echo e($lcApiUrl); ?>" placeholder="https://your-librechat.com/api/v1/chat/completions">
        </div>
        <div class="form-group">
            <label for="librechat_api_key"><?php echo e(t('admin_api-integration.api_key')); ?></label>
            <input type="password" id="librechat_api_key" name="librechat_api_key" class="form-control" placeholder="<?php echo e(!empty($lcApiKey) ? t('admin_api-integration.masked_leave_blank_to_keep') : t('admin_api-integration.enter_api_key_placeholder')); ?>">
            <div class="form-help"><?php echo e(t('admin_api-integration.stored_encrypted_key')); ?></div>
        </div>
        <div class="form-group">
            <label for="librechat_model"><?php echo e(t('admin_api-integration.default_model')); ?></label>
            <input type="text" id="librechat_model" name="librechat_model" class="form-control" value="<?php echo e($lcModel); ?>" placeholder="e.g. gpt-4o, claude-sonnet-4-6">
        </div>
        <div style="display: flex; gap: 16px;">
            <div class="form-group" style="flex: 1;">
                <label for="librechat_temperature"><?php echo e(t('admin_api-integration.temperature')); ?></label>
                <input type="number" id="librechat_temperature" name="librechat_temperature" class="form-control" step="0.1" min="0" max="2" value="<?php echo e($lcTemperature); ?>">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="librechat_max_tokens"><?php echo e(t('admin_api-integration.max_tokens')); ?></label>
                <input type="number" id="librechat_max_tokens" name="librechat_max_tokens" class="form-control" min="1" value="<?php echo e($lcMaxTokens); ?>">
            </div>
        </div>
    </div>

    <!-- Custom Settings -->
    <div class="card" id="panel-custom" style="margin-bottom: 20px;<?php echo $activePlatform !== 'custom' ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.custom_config')); ?></h3>
        <div class="form-group">
            <label for="custom_api_url"><?php echo e(t('admin_api-integration.api_url')); ?></label>
            <input type="text" id="custom_api_url" name="custom_api_url" class="form-control" value="<?php echo e($customApiUrl); ?>" placeholder="https://your-ai-api.example.com/v1/infer">
        </div>
        <div class="form-group">
            <label for="custom_search_url"><?php echo e(t('admin_api-integration.web_search_url')); ?> <span style="font-weight: 400; color: #6b7280;"><?php echo e(t('admin_api-integration.optional')); ?></span></label>
            <input type="text" id="custom_search_url" name="custom_search_url" class="form-control" value="<?php echo e($customSearchUrl); ?>" placeholder="<?php echo e(t('admin_api-integration.custom_search_url_placeholder')); ?>">
            <div class="form-help"><?php echo t('admin_api-integration.custom_search_url_help'); ?></div>
        </div>
        <div style="display: flex; gap: 16px;">
            <div class="form-group" style="flex: 0 0 240px;">
                <label for="custom_secret_header_name"><?php echo e(t('admin_api-integration.secret_header_name')); ?></label>
                <input type="text" id="custom_secret_header_name" name="custom_secret_header_name" class="form-control" value="<?php echo e($customSecretHeaderName); ?>" placeholder="x-app-secret">
                <div class="form-help"><?php echo t('admin_api-integration.secret_header_name_help'); ?></div>
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="custom_secret_header_value"><?php echo e(t('admin_api-integration.secret_header_value')); ?></label>
                <input type="password" id="custom_secret_header_value" name="custom_secret_header_value" class="form-control" autocomplete="off" placeholder="<?php echo $customSecretIsSet ? e(t('admin_api-integration.masked_saved_replace')) : 'sk_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'; ?>">
                <div class="form-help"><?php echo t('admin_api-integration.secret_header_value_help'); ?></div>
            </div>
        </div>
        <div class="form-group">
            <label for="custom_headers"><?php echo e(t('admin_api-integration.headers_body_template')); ?></label>
            <textarea id="custom_headers" name="custom_headers" class="form-control" rows="12" style="font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; white-space: pre;" placeholder="<?php echo e($customHeadersExample); ?>"><?php echo e($customHeaders); ?></textarea>
            <div class="form-help"><?php echo t('admin_api-integration.headers_body_template_help'); ?></div>
            <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="button" id="custom_copy_example" class="btn" style="background:#6b7280;border-color:#6b7280;color:#fff;font-size:12px;padding:6px 12px;"><?php echo e(t('admin_api-integration.copy_example')); ?></button>
                <button type="button" id="custom_download_postman" class="btn" style="background:#6b7280;border-color:#6b7280;color:#fff;font-size:12px;padding:6px 12px;"><?php echo e(t('admin_api-integration.download_postman')); ?></button>
                <span id="custom_action_status" style="font-size:12px;color:#10b981;align-self:center;display:none;"></span>
            </div>
        </div>
    </div>

    <!-- Anthropic (Claude) Settings -->
    <div class="card" id="panel-anthropic" style="margin-bottom: 20px;<?php echo $activePlatform !== 'anthropic' ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.anthropic_config_title')); ?></h3>
        <div class="form-group">
            <label for="anthropic_api_url"><?php echo e(t('admin_api-integration.api_url')); ?></label>
            <input type="text" id="anthropic_api_url" name="anthropic_api_url" class="form-control" value="<?php echo e($anthropicApiUrl); ?>" placeholder="https://api.anthropic.com/v1/messages">
            <div class="form-help"><?php echo e(t('admin_api-integration.anthropic_api_url_help')); ?></div>
        </div>
        <div class="form-group">
            <label for="anthropic_api_key"><?php echo e(t('admin_api-integration.api_key')); ?></label>
            <input type="password" id="anthropic_api_key" name="anthropic_api_key" class="form-control" autocomplete="off" placeholder="<?php echo !empty($anthropicApiKey) ? e(t('admin_api-integration.masked_leave_blank_to_keep')) : 'sk-ant-api03-...'; ?>">
            <div class="form-help"><?php echo t('admin_api-integration.anthropic_api_key_help'); ?></div>
        </div>
        <div class="form-group">
            <label for="anthropic_model"><?php echo e(t('admin_api-integration.default_model')); ?></label>
            <input type="text" id="anthropic_model" name="anthropic_model" class="form-control" value="<?php echo e($anthropicModel); ?>" placeholder="e.g. claude-opus-4-8">
            <div class="form-help"><?php echo t('admin_api-integration.anthropic_model_help'); ?></div>
        </div>
        <div style="display: flex; gap: 16px;">
            <div class="form-group" style="flex: 1;">
                <label for="anthropic_max_tokens"><?php echo e(t('admin_api-integration.max_tokens')); ?></label>
                <input type="number" id="anthropic_max_tokens" name="anthropic_max_tokens" class="form-control" min="1" value="<?php echo e($anthropicMaxTokens); ?>">
            </div>
        </div>
    </div>

    <!-- OpenAI (ChatGPT) Settings -->
    <div class="card" id="panel-openai" style="margin-bottom: 20px;<?php echo $activePlatform !== 'openai' ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.openai_config_title')); ?></h3>
        <div class="form-group">
            <label for="openai_api_url"><?php echo e(t('admin_api-integration.api_url')); ?></label>
            <input type="text" id="openai_api_url" name="openai_api_url" class="form-control" value="<?php echo e($openaiApiUrl); ?>" placeholder="https://api.openai.com/v1/chat/completions">
        </div>
        <div class="form-group">
            <label for="openai_api_key"><?php echo e(t('admin_api-integration.api_key')); ?></label>
            <input type="password" id="openai_api_key" name="openai_api_key" class="form-control" autocomplete="off" placeholder="<?php echo !empty($openaiApiKey) ? e(t('admin_api-integration.masked_leave_blank_to_keep')) : 'sk-...'; ?>">
            <div class="form-help"><?php echo t('admin_api-integration.openai_api_key_help'); ?></div>
        </div>
        <div class="form-group">
            <label for="openai_model"><?php echo e(t('admin_api-integration.default_model')); ?></label>
            <input type="text" id="openai_model" name="openai_model" class="form-control" value="<?php echo e($openaiModel); ?>" placeholder="e.g. gpt-4o">
            <div style="display:flex;gap:8px;margin-top:6px;align-items:center;">
                <select class="form-control ai-model-select" data-target="openai_model" style="flex:1;">
                    <option value=""><?php echo e(t('admin_ai-platform.models_not_loaded')); ?></option>
                </select>
                <button type="button" class="btn ai-load-models" style="background:#6b7280;border-color:#6b7280;color:#fff;white-space:nowrap;"><?php echo e(t('admin_ai-platform.load_models')); ?></button>
            </div>
            <div class="form-help ai-models-msg" style="margin-top:4px;"></div>
        </div>
        <div class="form-group">
            <label for="openai_search_model"><?php echo e(t('admin_api-integration.web_search_model_label')); ?></label>
            <input type="text" id="openai_search_model" name="openai_search_model" class="form-control" value="<?php echo e($openaiSearchModel); ?>" placeholder="gpt-4o-search-preview">
            <div class="form-help"><?php echo t('admin_api-integration.openai_search_model_help'); ?></div>
        </div>
        <div style="display: flex; gap: 16px;">
            <div class="form-group" style="flex: 1;">
                <label for="openai_temperature"><?php echo e(t('admin_api-integration.temperature')); ?></label>
                <input type="number" id="openai_temperature" name="openai_temperature" class="form-control" step="0.1" min="0" max="2" value="<?php echo e($openaiTemperature); ?>">
            </div>
            <div class="form-group" style="flex: 1;">
                <label for="openai_max_tokens"><?php echo e(t('admin_api-integration.max_tokens')); ?></label>
                <input type="number" id="openai_max_tokens" name="openai_max_tokens" class="form-control" min="1" value="<?php echo e($openaiMaxTokens); ?>">
            </div>
        </div>
    </div>

    <!-- Shared Settings (only relevant for OpenWebUI / LibreChat — Custom/Anthropic/OpenAI use their own model field) -->
    <div class="card" id="panel-shared" style="margin-bottom: 20px;<?php echo in_array($activePlatform, ['disabled', 'custom', 'anthropic', 'openai']) ? ' display:none;' : ''; ?>">
        <h3 style="margin: 0 0 16px; font-size: 15px; font-weight: 600;"><?php echo e(t('admin_api-integration.shared_model_settings')); ?></h3>
        <div class="form-group">
            <label for="fair_ai_model"><?php echo e(t('admin_api-integration.fair_structured_model')); ?></label>
            <input type="text" id="fair_ai_model" name="fair_ai_model" class="form-control" value="<?php echo e($fairAiModel); ?>" placeholder="e.g. deepseek/deepseek-v3-turbo">
            <div style="display:flex;gap:8px;margin-top:6px;align-items:center;">
                <select class="form-control ai-model-select" data-target="fair_ai_model" style="flex:1;">
                    <option value=""><?php echo e(t('admin_ai-platform.models_not_loaded')); ?></option>
                </select>
                <button type="button" class="btn ai-load-models" style="background:#6b7280;border-color:#6b7280;color:#fff;white-space:nowrap;"><?php echo e(t('admin_ai-platform.load_models')); ?></button>
            </div>
            <div class="form-help"><?php echo t('admin_api-integration.fair_model_help'); ?></div>
        </div>
    </div>

    <button type="submit" name="update_ai_settings" class="btn btn-primary"><?php echo e(t('admin_api-integration.save_configuration')); ?></button>
</form>

