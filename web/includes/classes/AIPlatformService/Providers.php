<?php
// AIPlatformService: Anthropic and OpenAI chat completions and the connection test. A trait of AIPlatformService:
// methods only; its constants and properties stay on the class.

trait AIPlatformServiceProviders
{
    /**
     * Native Anthropic (Claude) Messages API dispatch.
     *
     * Differs from the OpenAI-compatible platforms: auth is the x-api-key
     * header (not a bearer), the endpoint is /v1/messages, system prompts are a
     * top-level field (not a message role), the response is a content[] block
     * array (not choices[]), and sampling params are rejected by current models
     * so we omit temperature. When the caller supplies search_queries
     * (breach/OSINT research) we attach Anthropic's server-side web_search tool
     * so Claude grounds on live, cited results — this is what makes Breach
     * Alerts work natively, with no external safe-search shim. The server runs
     * the search loop and may emit stop_reason "pause_turn"; we resend the
     * accumulated assistant turn to let it resume, up to a small bound.
     */
    private function anthropicChatCompletion(array $messages, array $options): array {
        $apiUrl = $this->getApiUrl();
        $apiKey = $this->getAuthToken();
        $model  = $options['model'] ?? $this->getModel($options['purpose'] ?? null);
        $maxTokens = (int)($options['max_tokens'] ?? $this->getMaxTokens());
        if ($maxTokens < 1) { $maxTokens = 4096; }

        if (empty($apiUrl) || empty($apiKey)) {
            return ['success' => false, 'content' => null, 'error' => 'Anthropic: API URL or key not configured'];
        }

        // Split system messages into the top-level "system" field; the rest stay
        // as user/assistant turns (Anthropic rejects a system role in messages[]).
        $systemParts = [];
        $apiMessages = [];
        foreach ($messages as $msg) {
            $role    = $msg['role']    ?? 'user';
            $content = $msg['content'] ?? '';
            if (!is_string($content) || $content === '') { continue; }
            if ($role === 'system') {
                $systemParts[] = $content;
            } else {
                $apiMessages[] = ['role' => ($role === 'assistant' ? 'assistant' : 'user'), 'content' => $content];
            }
        }
        if (empty($apiMessages)) {
            $apiMessages[] = ['role' => 'user', 'content' => ' '];
        }

        $payload = [
            'model'      => $model,
            'max_tokens' => $maxTokens,
            'messages'   => $apiMessages,
        ];
        if (!empty($systemParts)) {
            $payload['system'] = implode("\n\n", $systemParts);
        }

        // How much the model thinks before it answers; older models reject the field
        if (in_array($options['effort'] ?? '', ['low', 'medium', 'high'], true) && self::hasEffortSetting($model)) {
            $payload['output_config'] = ['effort' => $options['effort']];
        }

        // Grounded research: enable Claude's server-side web search so it can
        // cite live sources. Triggered by the same search_queries signal the
        // Custom platform uses, so Breach/OSINT scans light it up automatically.
        if (!empty($options['search_queries'])) {
            $tool = ['type' => 'web_search_20260209', 'name' => 'web_search'];
            // Optional cap on searches per call (each is billed).
            if (!empty($options['search_max_uses'])) $tool['max_uses'] = max(1, (int)$options['search_max_uses']);
            $payload['tools'] = [$tool];
        }

        $headers = [
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01',
            'content-type: application/json',
        ];

        $timeout   = (int)($options['timeout'] ?? 120);
        $maxRounds = 6;
        $carry     = null; // accumulated assistant content blocks for pause_turn resume
        $usage     = null; // summed across pause_turn rounds so callers can cost the whole call

        for ($round = 0; $round < $maxRounds; $round++) {
            $payload['messages'] = ($carry === null)
                ? $apiMessages
                : array_merge($apiMessages, [['role' => 'assistant', 'content' => $carry]]);

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $response  = curl_exec($ch);
            $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            if ($curlError) {
                error_log('Anthropic cURL error: ' . $curlError);
                return ['success' => false, 'content' => null, 'error' => 'Connection failed: ' . $curlError];
            }
            if ($httpCode !== 200) {
                error_log("Anthropic HTTP {$httpCode}: " . substr((string)$response, 0, 500));
                $detail  = '';
                $decoded = json_decode((string)$response, true);
                if (is_array($decoded)) {
                    $detail = $decoded['error']['message'] ?? ($decoded['message'] ?? '');
                }
                if ($detail === '') { $detail = trim(strip_tags((string)$response)); }
                if (strlen($detail) > 300) { $detail = substr($detail, 0, 300) . '…'; }
                $err = "API returned HTTP {$httpCode}";
                if ($detail !== '') { $err .= ': ' . $detail; }
                return ['success' => false, 'content' => null, 'error' => $err];
            }

            $data = json_decode((string)$response, true);
            if (!is_array($data)) {
                return ['success' => false, 'content' => null, 'error' => 'Invalid JSON response'];
            }

            $stopReason    = $data['stop_reason'] ?? null;
            $contentBlocks = (array)($data['content'] ?? []);
            $usage         = self::sumAnthropicUsage($usage, $data['usage'] ?? null);

            if ($stopReason === 'refusal') {
                return ['success' => false, 'content' => null, 'error' => 'Anthropic declined the request (refusal).'];
            }

            // pause_turn: server-tool loop hit its per-turn cap. Accumulate the
            // assistant content and resend so it resumes (no extra user turn).
            if ($stopReason === 'pause_turn' && !empty($contentBlocks)) {
                $carry = array_merge((array)($carry ?? []), $contentBlocks);
                continue;
            }

            // Terminal turn: concatenate text blocks across all rounds; skip
            // server_tool_use / web_search_tool_result / thinking blocks.
            $allBlocks = array_merge((array)($carry ?? []), $contentBlocks);
            $text = '';
            foreach ($allBlocks as $block) {
                if (is_array($block) && ($block['type'] ?? '') === 'text' && isset($block['text'])) {
                    $text .= $block['text'];
                }
            }
            $text = trim($text);
            if ($text === '') {
                return ['success' => false, 'content' => null, 'error' => 'No content in response'];
            }

            return [
                'success' => true,
                'content' => $text,
                'error'   => null,
                'usage'   => $usage,
            ];
        }

        return ['success' => false, 'content' => null, 'error' => 'Anthropic: exceeded web-search continuation rounds'];
    }

    /** Does this Claude model accept output_config.effort: Opus from 4.5, Sonnet from 4.6, Haiku from 5.5, Fable. */
    private static function hasEffortSetting(string $model): bool {
        return (bool)preg_match('/claude-(fable-|mythos-|opus-(4-[5-8]|[5-9])|sonnet-(4-6|[5-9])|haiku-(5-[5-9]|[6-9]))/', $model);
    }

    /** Add one Anthropic usage block into a running total (numeric fields, incl. server_tool_use counts). */
    private static function sumAnthropicUsage(?array $total, $round): ?array {
        if (!is_array($round)) return $total;
        if ($total === null) return $round;
        foreach ($round as $k => $v) {
            if (is_int($v) || is_float($v)) {
                $total[$k] = ($total[$k] ?? 0) + $v;
            } elseif (is_array($v)) {
                foreach ($v as $k2 => $v2) {
                    if (is_int($v2) || is_float($v2)) $total[$k][$k2] = ($total[$k][$k2] ?? 0) + $v2;
                }
            }
        }
        return $total;
    }

    /**
     * Native OpenAI (ChatGPT) chat-completions dispatch.
     *
     * Standard OpenAI shape: bearer auth, /v1/chat/completions, choices[] back.
     * For grounded research (search_queries present) we switch to a web-search
     * -capable model (openai_search_model, default gpt-4o-search-preview) and
     * attach web_search_options so Breach/OSINT scans get live, cited results.
     * The search-preview models reject temperature, so it is omitted there.
     */
    private function openaiChatCompletion(array $messages, array $options): array {
        $apiUrl = $this->getApiUrl();
        $apiKey = $this->getAuthToken();
        $maxTokens = (int)($options['max_tokens'] ?? $this->getMaxTokens());
        if ($maxTokens < 1) { $maxTokens = 4096; }

        if (empty($apiUrl) || empty($apiKey)) {
            return ['success' => false, 'content' => null, 'error' => 'OpenAI: API URL or key not configured'];
        }

        $useSearch = !empty($options['search_queries']);
        if ($useSearch) {
            $searchModel = $this->config['openai_search_model'] ?? '';
            $model = $searchModel !== '' ? $searchModel : 'gpt-4o-search-preview';
        } else {
            $model = $options['model'] ?? $this->getModel($options['purpose'] ?? null);
        }

        $payload = [
            'model'      => $model,
            'messages'   => $messages,
            'max_tokens' => $maxTokens,
        ];
        if ($useSearch) {
            // Built-in web search for the search-preview models. These models
            // reject temperature, so it is intentionally omitted on this path.
            $payload['web_search_options'] = new stdClass();
        } else {
            $payload['temperature'] = $options['temperature'] ?? $this->getTemperature();
        }

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)($options['timeout'] ?? 120));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            error_log('OpenAI cURL error: ' . $curlError);
            return ['success' => false, 'content' => null, 'error' => 'Connection failed: ' . $curlError];
        }
        if ($httpCode !== 200) {
            error_log("OpenAI HTTP {$httpCode}: " . substr((string)$response, 0, 500));
            $detail  = '';
            $decoded = json_decode((string)$response, true);
            if (is_array($decoded)) {
                $detail = $decoded['error']['message'] ?? ($decoded['message'] ?? '');
            }
            if ($detail === '') { $detail = trim(strip_tags((string)$response)); }
            if (strlen($detail) > 300) { $detail = substr($detail, 0, 300) . '…'; }
            $err = "API returned HTTP {$httpCode}";
            if ($detail !== '') { $err .= ': ' . $detail; }
            return ['success' => false, 'content' => null, 'error' => $err];
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            return ['success' => false, 'content' => null, 'error' => 'Invalid JSON response'];
        }
        $content = $data['choices'][0]['message']['content'] ?? null;
        if ($content === null || $content === '') {
            return ['success' => false, 'content' => null, 'error' => 'No content in response'];
        }
        return [
            'success' => true,
            'content' => $content,
            'error'   => null,
            'usage'   => $data['usage'] ?? null,
        ];
    }

    public function testConnection(): array {
        $result = $this->chatCompletion([
            ['role' => 'user', 'content' => 'Say "Connection successful" and nothing else.']
        ], ['max_tokens' => 20]);

        return [
            'platform' => $this->getActivePlatform(),
            'success' => $result['success'],
            'message' => $result['success'] ? 'Connected successfully' : ($result['error'] ?? 'Unknown error'),
            'model' => $this->getModel(),
        ];
    }
}
