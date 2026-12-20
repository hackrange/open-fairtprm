<?php
// download-pdf.php: Building the AI executive summary prompt from the analysis, and sanitizing its HTML. Included in
// place; runs in the page's scope.
// ============================================================================
// AI SUMMARY GENERATOR -- Calls the OpenWebUI API (basically an LLM endpoint)
// to generate a fancy executive summary. The prompt is carefully crafted to
// get concise, HTML-formatted output that fits on one page. If OpenWebUI is
// disabled or the API call fails, we fall back to a generic summary.
// Think of it as the "make me sound smart" button.
// ============================================================================
function generateExecutiveSummary($data) {
    // Load OpenWebUI configuration from app_config
    $db = Database::getInstance();
    $encryption = new Encryption();

    $config = $db->fetchAll(
        'SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?',
        ['openwebui_%']
    );

    $openWebUIConfig = [];
    foreach ($config as $setting) {
        $key = str_replace('openwebui_', '', $setting['config_key']);
        $value = $setting['is_encrypted'] ? $encryption->decrypt($setting['config_value']) : $setting['config_value'];
        $openWebUIConfig[$key] = $value;
    }

    // Check if OpenWebUI is enabled
    if (empty($openWebUIConfig['enabled']) || $openWebUIConfig['enabled'] !== '1') {
        return t('download-pdf.ai_disabled');
    }

    // Validate required settings
    if (empty($openWebUIConfig['api_url']) || empty($openWebUIConfig['jwt_token'])) {
        return t('download-pdf.ai_not_configured');
    }

    $apiUrl = $openWebUIConfig['api_url'];
    $jwtToken = $openWebUIConfig['jwt_token'];
    $model = $openWebUIConfig['model'] ?? 'novita.google/gemma-3-27b-it';
    $temperature = floatval($openWebUIConfig['temperature'] ?? 0.7);
    $maxTokens = intval($openWebUIConfig['max_tokens'] ?? 500);

    $prompt = "Generate a concise executive summary for a Third-Party Risk Management (TPRM) FAIR analysis report.

CRITICAL INSTRUCTIONS:
- Keep total length under 1500 characters to fit on one page
- Use ONLY the exact values provided below - DO NOT perform any calculations or recalculate any numbers
- When citing financial figures, use the EXACT dollar amounts shown in the data
- DO NOT include any meta-information about your response (no character counts, word counts, or notes about the response itself)
- Output ONLY the requested HTML content - no commentary, disclaimers, or explanations about the output

Based on the following data, provide:

1. **Executive Overview** (2-3 sentences summarizing the overall risk level and key findings)
2. **Key Risk Factors** (3-4 bullet points highlighting the most critical risks)
3. **Financial Impact Summary** (1-2 sentences citing the EXACT ALE value of \${$data['ale']})
4. **Recommendations** (3-4 brief, actionable recommendations)

VENDOR DATA (use these EXACT values):
Vendor: {$data['vendor_name']}
Domain: {$data['vendor_domain']}
Risk Level: {$data['risk_output']}
Annual Loss Expectancy (ALE): \${$data['ale']} (use this EXACT value)
Security Score: {$data['security_score']}
ISO 27001 Certified: " . ($data['iso_27001_certified'] ? 'Yes' : 'No') . "
Loss Event Frequency: {$data['loss_event_frequency']} events/year
Primary Loss Magnitude: \${$data['primary_loss_magnitude']}
Secondary Loss Magnitude: \${$data['secondary_loss_magnitude']}

Format the response in clean HTML with <h4> for headers, <p> for paragraphs, and <ul>/<li> for lists. Keep it professional and CONCISE. Output ONLY the HTML content - no character counts, no meta-commentary, no notes about the response.";

    $payload = [
        "model" => $model,
        "messages" => [
            [
                "role" => "user",
                "content" => $prompt
            ]
        ],
        "temperature" => $temperature,
        "max_tokens" => $maxTokens
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $jwtToken",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $result = json_decode($response, true);
        if (isset($result['choices'][0]['message']['content'])) {
            $content = $result['choices'][0]['message']['content'];

            // Clean up markdown code fences if present
            $content = preg_replace('/```html\s*/i', '', $content);
            $content = preg_replace('/```\s*$/s', '', $content);
            $content = preg_replace('/```/s', '', $content);

            // Remove any <!DOCTYPE html> and <html>/<body> tags if present
            $content = preg_replace('/<\!DOCTYPE[^>]*>/i', '', $content);
            $content = preg_replace('/<\/?html[^>]*>/i', '', $content);
            $content = preg_replace('/<\/?head[^>]*>/i', '', $content);
            $content = preg_replace('/<\/?body[^>]*>/i', '', $content);
            $content = preg_replace('/<title[^>]*>.*?<\/title>/is', '', $content);

            return trim($content);
        }
    }

    // Fallback if API fails
    $safeVendorName = htmlspecialchars($data['vendor_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return t('download-pdf.fallback_overview_prefix') . $safeVendorName . t('download-pdf.fallback_overview_suffix');
}

/**
 * Sanitize HTML from AI-generated content.
 * Only allows a safe whitelist of tags and strips everything else.
 * This prevents stored XSS from LLM output while preserving formatting.
 */
function sanitizeExecutiveSummaryHtml($html) {
    if (empty($html)) {
        return '';
    }
    // Allow only safe structural/formatting HTML tags
    $allowed = '<h3><h4><h5><p><ul><ol><li><strong><em><b><i><br>';
    $html = strip_tags($html, $allowed);
    $html = preg_replace('/<(\w+)\s+[^>]*>/', '<$1>', $html);
    return $html;
}

