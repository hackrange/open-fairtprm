<?php
// includes/admin/api-integration.php: Loading AI settings per platform and the sample custom request. Included in
// place; runs in the page's scope.
// ============================================================================
// Data Loading
// ============================================================================
$encryption = new Encryption();

// Load all AI config keys
$aiRows = $db->fetchAll(
    'SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ? OR config_key = ?',
    ['openwebui_%', 'librechat_%', 'custom_%', 'ai_platform_%', 'anthropic_%', 'openai_%', 'fair_ai_model']
);
$aiConfig = [];
foreach ($aiRows as $row) {
    if ($row['is_encrypted'] && !empty($row['config_value'])) {
        $aiConfig[$row['config_key']] = $encryption->decrypt($row['config_value']);
    } else {
        $aiConfig[$row['config_key']] = $row['config_value'];
    }
}

$activePlatform = $aiConfig['ai_platform_active'] ?? 'disabled';

// OpenWebUI values
$owApiUrl = $aiConfig['openwebui_api_url'] ?? '';
$owJwtToken = $aiConfig['openwebui_jwt_token'] ?? '';
$owModel = $aiConfig['openwebui_model'] ?? '';
$owTemperature = $aiConfig['openwebui_temperature'] ?? '0.7';
$owMaxTokens = $aiConfig['openwebui_max_tokens'] ?? '4096';
$fairAiModel = $aiConfig['fair_ai_model'] ?? '';

// LibreChat values
$lcApiUrl = $aiConfig['librechat_api_url'] ?? '';
$lcApiKey = $aiConfig['librechat_api_key'] ?? '';
$lcModel = $aiConfig['librechat_model'] ?? '';
$lcTemperature = $aiConfig['librechat_temperature'] ?? '0.7';
$lcMaxTokens = $aiConfig['librechat_max_tokens'] ?? '4096';

// Custom platform values
$customApiUrl            = $aiConfig['custom_api_url']            ?? '';
$customSearchUrl         = $aiConfig['custom_search_url']         ?? '';
$customHeaders           = $aiConfig['custom_headers']            ?? '';
$customSecretHeaderName  = $aiConfig['custom_secret_header_name'] ?? 'x-app-secret';
// Decrypted value is loaded into $aiConfig by the data-load loop, but we
// only check for presence here — the actual secret is never echoed back to
// the browser. Replacement is the only path; viewing is impossible after save.
$customSecretIsSet       = !empty($aiConfig['custom_secret_header_value']);

// Anthropic (Claude) values
$anthropicApiUrl    = $aiConfig['anthropic_api_url']    ?? 'https://api.anthropic.com/v1/messages';
$anthropicApiKey    = $aiConfig['anthropic_api_key']    ?? '';
$anthropicModel     = $aiConfig['anthropic_model']      ?? 'claude-opus-4-8';
$anthropicMaxTokens = $aiConfig['anthropic_max_tokens'] ?? '4096';

// OpenAI (ChatGPT) values
$openaiApiUrl      = $aiConfig['openai_api_url']      ?? 'https://api.openai.com/v1/chat/completions';
$openaiApiKey      = $aiConfig['openai_api_key']      ?? '';
$openaiModel       = $aiConfig['openai_model']        ?? 'gpt-4o';
$openaiSearchModel = $aiConfig['openai_search_model'] ?? 'gpt-4o-search-preview';
$openaiTemperature = $aiConfig['openai_temperature']  ?? '0.7';
$openaiMaxTokens   = $aiConfig['openai_max_tokens']   ?? '4096';

// Sanitized example shown when the headers field is empty.
// Only the additional headers and the body template are listed — the request
// URL comes from the API URL field above. The literal token SAMPLE inside
// --data-raw's JSON body is the dynamic prompt placeholder; the runtime
// JSON-escapes the actual prompt and substitutes it for SAMPLE, then sends
// the resulting JSON as the request body.
$customHeadersExample = <<<'CURL'
  -H 'Content-Type: application/json'
  -H 'x-app-id: your-app-id'
  -H 'x-user-name: firstname.lastname@example.com'
  --data-raw '{"model_class":"strong-fast","input_text":"SAMPLE"}'
CURL;

