<?php
// AIPlatformService: Web search context for the Custom platform, result filters, and listing available models. A trait
// of AIPlatformService: methods only; its constants and properties stay on the class.

trait AIPlatformServiceSearch
{
    /**
     * Resolve the safe-search endpoint for the Custom platform. Admins can set
     * `custom_search_url` explicitly; otherwise we auto-derive it by swapping
     * `/v1/infer` for `/v1/safe-search` on the configured API URL (the FairTPRM
     * orchestrator convention). Returns '' if neither is available — callers
     * should fall back to inference-only when this is empty.
     */
    private function getCustomSearchUrl(): string {
        $explicit = trim($this->config['custom_search_url'] ?? '');
        if ($explicit !== '') return $explicit;

        $apiUrl = trim($this->config['custom_api_url'] ?? '');
        if ($apiUrl === '') return '';

        if (preg_match('#^(https?://[^/]+)/v1/infer/?$#i', $apiUrl, $m)) {
            return $m[1] . '/v1/safe-search';
        }
        return '';
    }

    /**
     * Run each search query against the orchestrator's /v1/safe-search and
     * concatenate the result_text blocks. Best-effort: a failed query is
     * logged and skipped so a transient orchestrator hiccup can't block a
     * whole breach scan. Returns '' if every query failed.
     *
     * When $maxAgeDays > 0, each result_text is parsed and entries older than
     * the threshold (or with no parseable Age) are dropped before the model
     * sees them.
     */
    private function fetchCustomSearchContext(string $searchUrl, array $httpHeaders, array $queries, int $maxResults, int $maxAgeDays = 0): string {
        $blocks = [];
        foreach ($queries as $q) {
            if (!is_string($q) || trim($q) === '') continue;
            $payload = json_encode(['query' => $q, 'max_results' => $maxResults], JSON_UNESCAPED_SLASHES);

            $ch = curl_init($searchUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST,           true);
            curl_setopt($ch, CURLOPT_TIMEOUT,        30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_POSTFIELDS,     $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER,     $httpHeaders);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            if ($curlError || $httpCode !== 200) {
                error_log("Custom AI safe-search [{$q}]: HTTP {$httpCode} " . ($curlError ?: substr((string)$response, 0, 300)));
                continue;
            }
            $data = json_decode((string)$response, true);
            $text = $data['result_text'] ?? '';
            if (!is_string($text) || $text === '') continue;

            if ($maxAgeDays > 0) {
                $text = $this->filterSearchResultsByAge($text, $maxAgeDays);
                if ($text === '') continue;
            }

            // Drop rolling breach-roundup listicles and bare section indexes
            // before the model sees them. These rank for virtually every
            // "<company> data breach" query and are re-dated as they are
            // appended to, so they sail through the age filter above while
            // naming dozens of unrelated companies — exactly the material the
            // model was pairing with a vendor name from our own prompt.
            $text = $this->filterSearchResultsBySourceQuality($text);
            if ($text === '') continue;

            $blocks[] = "Query: {$q}\n{$text}";
        }
        return implode("\n\n---\n\n", $blocks);
    }

    /**
     * Drop entries older than $maxAgeDays from a /v1/safe-search result_text
     * block. The orchestrator emits each hit as a `[N] Title` block followed
     * by indented `URL:`, `Age:`, and snippet lines; entries are blank-line
     * separated, wrapped between `--- WEB SEARCH RESULTS ---` markers.
     *
     * Entries with no `Age:` line are dropped — without a date we can't tell
     * whether they fall in window, and the user-reported failure mode was
     * the model citing undated/old hits as if they were current. Better to
     * lose a hit than feed the model misleading evidence.
     */
    private function filterSearchResultsByAge(string $resultText, int $maxAgeDays): string {
        $kept = [];
        // Split on blank lines and keep only chunks that look like numbered hits.
        foreach (preg_split('/\n\n+/', $resultText) as $block) {
            $block = rtrim($block);
            if ($block === '' || !preg_match('/^\[\d+\]\s/', $block)) continue;
            if (!preg_match('/^\s*Age:\s*(.+?)\s*$/m', $block, $m)) continue;
            $days = $this->parseAgeToDays(trim($m[1]));
            if ($days === null || $days > $maxAgeDays) continue;
            $kept[] = $block;
        }

        if (empty($kept)) return '';

        // Renumber so the model sees a clean sequence after filtering.
        $renumbered = [];
        foreach ($kept as $i => $entry) {
            $renumbered[] = preg_replace('/^\[\d+\]/', '[' . ($i + 1) . ']', $entry, 1);
        }

        return "--- WEB SEARCH RESULTS (filtered to last {$maxAgeDays} days) ---\n\n"
             . implode("\n\n", $renumbered)
             . "\n\n--- END SEARCH RESULTS ---";
    }

    /**
     * Drop hits whose URL is a rolling breach roundup / listicle or a bare
     * site index. Classification lives in BreachEvidenceValidator so the
     * evidence the model is shown and the evidence we later accept are judged
     * by one rule set.
     */
    private function filterSearchResultsBySourceQuality(string $resultText): string {
        $file = __DIR__ . '/../BreachEvidenceValidator.php';
        if (!class_exists('BreachEvidenceValidator')) {
            if (!is_file($file)) return $resultText;
            require_once $file;
        }

        try {
            $validator = new BreachEvidenceValidator();
        } catch (Throwable $e) {
            return $resultText;
        }

        $header = '';
        if (preg_match('/^(---[^\n]*---)\s*\n/', $resultText, $hm)) {
            $header = $hm[1];
        }

        $kept    = [];
        $dropped = 0;
        foreach (preg_split('/\n\n+/', $resultText) as $block) {
            $block = rtrim($block);
            if ($block === '' || !preg_match('/^\[\d+\]\s/', $block)) continue;
            if (!preg_match('/^\s*URL:\s*(\S+)\s*$/m', $block, $m)) { $kept[] = $block; continue; }

            $class = $validator->classifySource($m[1])['class'];
            if ($class === BreachEvidenceValidator::SRC_ROUNDUP || $class === BreachEvidenceValidator::SRC_INDEX) {
                $dropped++;
                continue;
            }
            $kept[] = $block;
        }

        if ($dropped > 0) {
            error_log("Custom AI safe-search: dropped {$dropped} roundup/index hit(s) from web-search evidence");
        }
        if (empty($kept)) return '';

        $renumbered = [];
        foreach ($kept as $i => $entry) {
            $renumbered[] = preg_replace('/^\[\d+\]/', '[' . ($i + 1) . ']', $entry, 1);
        }

        $out = implode("\n\n", $renumbered);
        return $header !== ''
            ? $header . "\n\n" . $out . "\n\n--- END SEARCH RESULTS ---"
            : $out;
    }

    /**
     * Convert the orchestrator's Age field to whole days since publication.
     * Handles relative phrases ("3 days ago", "1 month", "2 weeks ago",
     * "1 hour ago") and absolute dates ("October 31, 2025", "March 3, 2026").
     * Returns null when the format isn't recognized — caller treats null as
     * "drop the entry" rather than "keep an undated hit."
     */
    private function parseAgeToDays(string $ageStr): ?int {
        $s = trim($ageStr);
        if ($s === '') return null;

        // Sub-day buckets — always within window.
        if (preg_match('/^(today|just now|moments? ago)\b/i', $s)) return 0;
        if (preg_match('/^\d+\s+(seconds?|minutes?|hours?)\b/i', $s)) return 0;

        if (preg_match('/^(\d+)\s+days?\b/i', $s, $m))   return (int)$m[1];
        if (preg_match('/^(\d+)\s+weeks?\b/i', $s, $m))  return (int)$m[1] * 7;
        // Months/years are coarse but always exceed any week-scale window
        // we'd actually filter on, so the approximation is safe.
        if (preg_match('/^(\d+)\s+months?\b/i', $s, $m)) return (int)$m[1] * 30;
        if (preg_match('/^(\d+)\s+years?\b/i', $s, $m))  return (int)$m[1] * 365;

        // Absolute date — fall back to PHP's date parser. Day-precision math
        // avoids timezone drift between the orchestrator and the PHP host.
        $ts = strtotime($s);
        if ($ts !== false && $ts > 0) {
            $today = strtotime(date('Y-m-d'));
            $pub   = strtotime(date('Y-m-d', $ts));
            $days  = (int)floor(($today - $pub) / 86400);
            return max(0, $days);
        }
        return null;
    }

    /**
     * Test connection to the active AI platform.
     */
    /**
     * Query the active platform for the list of models it exposes.
     *
     * Both OpenWebUI and OpenAI-compatible backends serve a model list at the
     * sibling "/models" path of the chat-completions endpoint, authenticated
     * with the same bearer token. We derive that URL from the configured chat
     * URL so the admin only ever maintains one URL.
     *
     * @return array{ success: bool, models: array<int,array{id:string,name:string}>, error: ?string }
     */
    public function fetchAvailableModels(?string $platform = null): array {
        // Panel-aware: callers pass the platform whose model list they want (the
        // box the admin is editing), so "Load Models" follows the panel rather
        // than the saved active platform. Falls back to the active platform.
        if ($platform === null || $platform === '') {
            $platform = $this->getActivePlatform();
        }
        if ($platform === 'custom') {
            return ['success' => false, 'models' => [], 'error' => 'Model listing is not available for the Custom platform.'];
        }
        if ($platform === 'anthropic') {
            // Anthropic's models endpoint uses x-api-key + anthropic-version, not
            // the OpenAI bearer + /chat/completions→/models derivation below.
            return ['success' => false, 'models' => [], 'error' => 'Auto-listing is not available for Anthropic — type the model name (e.g. claude-opus-4-8).'];
        }

        // OpenAI-compatible /models listing for OpenWebUI / LibreChat / OpenAI.
        // Resolve the URL + token for the requested platform from saved config.
        switch ($platform) {
            case 'librechat':
                $apiUrl    = $this->config['librechat_api_url'] ?? '';
                $authToken = $this->config['librechat_api_key'] ?? '';
                break;
            case 'openai':
                $apiUrl    = ($this->config['openai_api_url'] ?? '') ?: 'https://api.openai.com/v1/chat/completions';
                $authToken = $this->config['openai_api_key'] ?? '';
                break;
            default: // openwebui
                $apiUrl    = $this->config['openwebui_api_url'] ?? '';
                $authToken = $this->config['openwebui_jwt_token'] ?? '';
                break;
        }
        if (empty($apiUrl) || empty($authToken)) {
            return ['success' => false, 'models' => [], 'error' => 'Set the API URL and token (and Save) before loading models.'];
        }

        // Derive ".../models" from ".../chat/completions"; fall back to appending.
        $modelsUrl = preg_replace('#/chat/completions/?$#i', '/models', $apiUrl);
        if ($modelsUrl === $apiUrl) {
            $modelsUrl = rtrim($apiUrl, '/') . '/models';
        }

        $ch = curl_init($modelsUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $authToken,
            'Accept: application/json',
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            return ['success' => false, 'models' => [], 'error' => 'Connection failed: ' . $curlError];
        }
        if ($httpCode !== 200) {
            $detail = '';
            $decoded = json_decode((string)$response, true);
            if (is_array($decoded)) {
                $detail = is_string($decoded['detail'] ?? null)
                    ? $decoded['detail']
                    : ($decoded['error']['message'] ?? ($decoded['message'] ?? ''));
            }
            if ($detail === '') { $detail = trim(strip_tags((string)$response)); }
            if (strlen($detail) > 200) { $detail = substr($detail, 0, 200) . '…'; }
            $msg = "Models request returned HTTP {$httpCode}";
            if ($detail !== '') { $msg .= ': ' . $detail; }
            return ['success' => false, 'models' => [], 'error' => $msg];
        }

        $data = json_decode((string)$response, true);
        // OpenAI/OpenWebUI shape: { "data": [ { "id": ..., "name": ... }, ... ] }
        $list = $data['data'] ?? (is_array($data) ? $data : []);
        $models = [];
        $seen = [];
        foreach ((array)$list as $m) {
            if (is_array($m) && !empty($m['id'])) {
                $id = (string)$m['id'];
                $name = (string)($m['name'] ?? $id);
            } elseif (is_string($m) && $m !== '') {
                $id = $name = $m;
            } else {
                continue;
            }
            if (isset($seen[$id])) { continue; }
            $seen[$id] = true;
            $models[] = ['id' => $id, 'name' => $name];
        }
        usort($models, fn($a, $b) => strcasecmp($a['id'], $b['id']));

        if (empty($models)) {
            return ['success' => false, 'models' => [], 'error' => 'The platform returned no models.'];
        }
        return ['success' => true, 'models' => $models, 'error' => null];
    }
}
