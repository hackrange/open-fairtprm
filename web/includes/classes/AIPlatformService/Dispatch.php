<?php
// AIPlatformService: Dispatching a chat completion and the Custom platform's request and headers. A trait of
// AIPlatformService: methods only; its constants and properties stay on the class.

trait AIPlatformServiceDispatch
{
    /** Provider dispatch (no logging or budget checks; see chatCompletion()). */
    private function dispatchChatCompletion(array $messages, array $options): array {

        // Custom platform uses an admin-supplied curl-style template; dispatch separately.
        if ($this->getActivePlatform() === 'custom') {
            return $this->customChatCompletion($messages, $options);
        }

        // Native Anthropic (Claude) and OpenAI (ChatGPT) platforms each speak
        // their own wire format (and ground breach/OSINT scans via a built-in
        // web-search tool), so they dispatch separately too.
        if ($this->getActivePlatform() === 'anthropic') {
            return $this->anthropicChatCompletion($messages, $options);
        }
        if ($this->getActivePlatform() === 'openai') {
            return $this->openaiChatCompletion($messages, $options);
        }

        $apiUrl = $this->getApiUrl();
        $authToken = $this->getAuthToken();
        $model = $options['model'] ?? $this->getModel($options['purpose'] ?? null);
        $temperature = $options['temperature'] ?? $this->getTemperature();
        $maxTokens = $options['max_tokens'] ?? $this->getMaxTokens();

        if (empty($apiUrl) || empty($authToken)) {
            return ['success' => false, 'content' => null, 'error' => 'AI platform not configured'];
        }

        // Adapt messages for the active platform
        $messages = $this->prepareMessages($messages);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => $maxTokens,
        ];

        // LibreChat agents manage their own sampling parameters (temperature/top_p/top_k)
        // via the agent config. Sending temperature from our side conflicts with top_p
        // set in the agent, causing Anthropic to reject the request. Only send temperature
        // for non-LibreChat platforms (OpenWebUI).
        if ($this->getActivePlatform() !== 'librechat') {
            $payload['temperature'] = $temperature;
        }

        // Both platforms accept the same JSON payload format
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout'] ?? 120);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $authToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            error_log('AI platform cURL error: ' . $curlError);
            return ['success' => false, 'content' => null, 'error' => 'Connection failed: ' . $curlError];
        }

        if ($httpCode !== 200) {
            error_log("AI platform HTTP {$httpCode}: " . substr((string)$response, 0, 500));
            // Surface the platform's own error detail (e.g. OpenWebUI's
            // {"detail":"..."} for an invalid token or unknown model) so the
            // operator can see *why* a request failed, not just the status code.
            $detail = '';
            $decoded = json_decode((string)$response, true);
            if (is_array($decoded)) {
                $detail = is_string($decoded['detail'] ?? null)
                    ? $decoded['detail']
                    : ($decoded['error']['message'] ?? ($decoded['message'] ?? ''));
            }
            if ($detail === '') {
                $detail = trim(strip_tags((string)$response));
            }
            if (strlen($detail) > 300) {
                $detail = substr($detail, 0, 300) . '…';
            }
            $error = "API returned HTTP {$httpCode}";
            if ($detail !== '') {
                $error .= ': ' . $detail;
            }
            return ['success' => false, 'content' => null, 'error' => $error];
        }

        $data = json_decode($response, true);
        if (!$data) {
            return ['success' => false, 'content' => null, 'error' => 'Invalid JSON response'];
        }

        // Both platforms return OpenAI-compatible response format
        $content = $data['choices'][0]['message']['content'] ?? null;
        if ($content === null) {
            return ['success' => false, 'content' => null, 'error' => 'No content in response'];
        }

        return [
            'success' => true,
            'content' => $content,
            'error' => null,
            'usage' => $data['usage'] ?? null,
        ];
    }

    /**
     * Dispatch a chat completion via the admin-supplied custom curl template.
     *
     * The admin pastes a block like:
     *     -H 'Content-Type: application/json'
     *     -H 'x-app-id: ...'
     *     -H 'x-app-secret: ...'
     *     --data-raw '{"model_class":"strong-fast","input_text":"SAMPLE"}'
     *
     * We extract -H lines as request headers, pull the --data-raw '...' body
     * template, JSON-string-escape the flattened prompt, and substitute it
     * for the literal token "SAMPLE" inside the body before sending.
     *
     * Response parsing prefers FairTPRM Orchestrator's top-level output_text,
     * then falls back to OpenAI-compatible choices[0].message.content for
     * other custom APIs.
     */
    private function customChatCompletion(array $messages, array $options): array {
        $apiUrl      = $this->config['custom_api_url'] ?? '';
        $headersBlob = $this->config['custom_headers']  ?? '';

        if (empty($apiUrl)) {
            return ['success' => false, 'content' => null, 'error' => 'Custom AI: API URL not configured'];
        }
        if (empty($headersBlob)) {
            return ['success' => false, 'content' => null, 'error' => 'Custom AI: headers/body template not configured'];
        }

        $httpHeaders = $this->buildCustomHeaders($headersBlob);

        // Web grounding: when the caller provides search_queries (e.g., breach
        // research), hit the orchestrator's /v1/safe-search for each query and
        // prepend the joined results as a user-role context message. The model
        // gets the same kind of fresh evidence a LibreChat agent would gather
        // from its built-in browsing tool, but we stay entirely on Custom.
        //
        // search_max_age_days (optional): drop search hits older than N days
        // before the model sees them. Filtering at the input is more reliable
        // than asking the model to honor a date rule — observed failure mode
        // was Haiku reporting months-old breaches because they appeared in
        // search results despite a 7-day prompt rule.
        if (!empty($options['search_queries']) && is_array($options['search_queries'])) {
            $searchUrl = $this->getCustomSearchUrl();
            if ($searchUrl === '') {
                error_log('Custom AI: search_queries supplied but no safe-search URL is configured or derivable; proceeding without web grounding.');
            } else {
                $maxResults = (int)($options['search_max_results']  ?? 8);
                $maxAgeDays = (int)($options['search_max_age_days'] ?? 0);
                $context = $this->fetchCustomSearchContext($searchUrl, $httpHeaders, $options['search_queries'], $maxResults, $maxAgeDays);

                $insertAt = 0;
                foreach ($messages as $i => $m) {
                    if (($m['role'] ?? 'user') !== 'system') { $insertAt = $i; break; }
                    $insertAt = $i + 1;
                }
                $ageNote = $maxAgeDays > 0
                    ? "pre-filtered to articles published in the last {$maxAgeDays} days"
                    : 'unfiltered';
                // Always inject the preamble — even when the context is empty
                // after filtering — so the "use ONLY these results, do not
                // recall from training data" instruction is always in scope.
                $body = $context !== ''
                    ? $context
                    : '(No results within the time window. Return an empty result set; do NOT recall historical incidents from training data.)';
                array_splice($messages, $insertAt, 0, [[
                    'role' => 'user',
                    'content' => "[Web Search Results — {$ageNote}. Use ONLY URLs and facts that appear below; do not invent sources or dates and do not recall content from your training data. If the results are empty or do not contain a credible incident matching the request, return an empty result set — do NOT fall back to historical incidents from memory.]\n\n" . $body,
                ]]);
            }
        }

        // Extract --data-raw '...' body template. Greedy to last quote on a
        // trailing line, with /s for multiline JSON.
        if (!preg_match("/--data-raw\s+'([\s\S]*?)'\s*\\\\?\s*$/", $headersBlob, $bm)) {
            return ['success' => false, 'content' => null, 'error' => "Custom AI: --data-raw '...' body template not found"];
        }
        $bodyTemplate = $bm[1];

        // Flatten the messages array into a single prompt string. System
        // messages get a [System] preamble; user/assistant content is joined
        // verbatim. This mirrors how prepareMessages() folds system context
        // for LibreChat agents.
        $promptParts = [];
        foreach ($messages as $msg) {
            $role    = $msg['role']    ?? 'user';
            $content = $msg['content'] ?? '';
            if ($content === '' || !is_string($content)) continue;
            if ($role === 'system') {
                $promptParts[] = "[System]\n" . $content;
            } else {
                $promptParts[] = $content;
            }
        }
        $prompt = implode("\n\n", $promptParts);

        // JSON-string-escape so the prompt is safe to drop inside a JSON
        // string literal (handles quotes, backslashes, newlines, unicode).
        // json_encode wraps in quotes; strip the surrounding pair.
        $jsonEncoded = json_encode($prompt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $escaped     = ($jsonEncoded === false) ? '' : substr($jsonEncoded, 1, -1);

        // Substitute SAMPLE token. str_replace touches every occurrence so
        // templates can echo the prompt in multiple JSON fields if desired.
        $body = str_replace('SAMPLE', $escaped, $bodyTemplate);

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST,           true);
        curl_setopt($ch, CURLOPT_TIMEOUT,        $options['timeout'] ?? 120);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POSTFIELDS,     $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER,     $httpHeaders);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            error_log('Custom AI cURL error: ' . $curlError);
            return ['success' => false, 'content' => null, 'error' => 'Connection failed: ' . $curlError];
        }
        if ($httpCode !== 200) {
            error_log("Custom AI HTTP {$httpCode}: " . substr((string)$response, 0, 500));
            return ['success' => false, 'content' => null, 'error' => "Custom AI returned HTTP {$httpCode}"];
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            return ['success' => false, 'content' => null, 'error' => 'Custom AI: invalid JSON response'];
        }

        // FairTPRM Orchestrator returns output_text at the top level. Fall back
        // to OpenAI-compatible chat completion shape so this dispatcher also
        // works against other custom endpoints.
        $content = $data['output_text']
            ?? $data['choices'][0]['message']['content']
            ?? null;

        if ($content === null || $content === '') {
            return ['success' => false, 'content' => null, 'error' => 'Custom AI: no content in response'];
        }

        return [
            'success' => true,
            'content' => $content,
            'error'   => null,
            'usage'   => $data['usage'] ?? null,
        ];
    }

    /**
     * Parse the curl-style headers blob into the array libcurl expects, with
     * the encrypted secret header spliced back in at request time. Shared by
     * the inference call and any safe-search calls so they authenticate the
     * same way against the orchestrator.
     */
    private function buildCustomHeaders(string $headersBlob): array {
        $httpHeaders = [];
        if (preg_match_all("/-H\s+'([^']+)'/", $headersBlob, $hm)) {
            foreach ($hm[1] as $line) {
                $httpHeaders[] = $line;
            }
        }

        $secretName  = trim($this->config['custom_secret_header_name']  ?? '');
        $secretValue = $this->config['custom_secret_header_value']      ?? '';
        if ($secretName !== '' && $secretValue !== '') {
            $secretNameLower = strtolower($secretName);
            $httpHeaders = array_values(array_filter($httpHeaders, function ($h) use ($secretNameLower) {
                $colon = strpos($h, ':');
                if ($colon === false) return true;
                return strtolower(trim(substr($h, 0, $colon))) !== $secretNameLower;
            }));
            $httpHeaders[] = $secretName . ': ' . $secretValue;
        }
        return $httpHeaders;
    }
}
