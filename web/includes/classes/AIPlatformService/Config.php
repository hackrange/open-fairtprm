<?php
// AIPlatformService: The shared instance, platform settings, messages and the chat completion entry point. A trait of
// AIPlatformService: methods only; its constants and properties stay on the class.

trait AIPlatformServiceConfig
{
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadConfig(): void {
        // Load all AI-related config keys
        $rows = $this->db->fetchAll(
            'SELECT config_key, config_value, is_encrypted FROM app_config
             WHERE config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ? OR config_key LIKE ?
                OR config_key LIKE ? OR config_key LIKE ?',
            ['openwebui_%', 'librechat_%', 'custom_%', 'ai_platform_%', 'anthropic_%', 'openai_%']
        );

        foreach ($rows as $row) {
            $value = ($row['is_encrypted'] && !empty($row['config_value']))
                ? $this->encryption->decrypt($row['config_value'])
                : $row['config_value'];
            $this->config[$row['config_key']] = $value;
        }

        // Also load fair_ai_model
        $fairModel = $this->db->fetchOne(
            'SELECT config_value FROM app_config WHERE config_key = ?', ['fair_ai_model']
        );
        if ($fairModel) {
            $this->config['fair_ai_model'] = $fairModel['config_value'];
        }
    }

    /**
     * Get a config value by key.
     */
    public function getConfig(string $key): string {
        return $this->config[$key] ?? '';
    }

    /**
     * Get the active platform name.
     * @return string 'openwebui' or 'librechat'
     */
    public function getActivePlatform(): string {
        return $this->config['ai_platform_active'] ?? 'openwebui';
    }

    /**
     * Check if AI integration is enabled.
     */
    public function isEnabled(): bool {
        $platform = $this->getActivePlatform();
        if ($platform === 'disabled') {
            return false;
        }
        if ($platform === 'librechat') {
            return ($this->config['librechat_enabled'] ?? '0') === '1';
        }
        if ($platform === 'custom') {
            return ($this->config['custom_enabled'] ?? '0') === '1';
        }
        if ($platform === 'anthropic') {
            return ($this->config['anthropic_enabled'] ?? '0') === '1';
        }
        if ($platform === 'openai') {
            return ($this->config['openai_enabled'] ?? '0') === '1';
        }
        return ($this->config['openwebui_enabled'] ?? '0') === '1';
    }

    /**
     * Get the API URL for the active platform.
     */
    public function getApiUrl(): string {
        $platform = $this->getActivePlatform();
        if ($platform === 'librechat') {
            return $this->config['librechat_api_url'] ?? '';
        }
        if ($platform === 'anthropic') {
            $u = $this->config['anthropic_api_url'] ?? '';
            return $u !== '' ? $u : 'https://api.anthropic.com/v1/messages';
        }
        if ($platform === 'openai') {
            $u = $this->config['openai_api_url'] ?? '';
            return $u !== '' ? $u : 'https://api.openai.com/v1/chat/completions';
        }
        return $this->config['openwebui_api_url'] ?? '';
    }

    /**
     * Get the auth token for the active platform.
     */
    public function getAuthToken(): string {
        $platform = $this->getActivePlatform();
        if ($platform === 'librechat') {
            return $this->config['librechat_api_key'] ?? '';
        }
        if ($platform === 'anthropic') {
            return $this->config['anthropic_api_key'] ?? '';
        }
        if ($platform === 'openai') {
            return $this->config['openai_api_key'] ?? '';
        }
        return $this->config['openwebui_jwt_token'] ?? '';
    }

    /**
     * Get the default model for the active platform.
     * LibreChat uses agent IDs; the fair_ai_model override is only
     * applicable to OpenWebUI where raw model names are supported.
     */
    public function getModel(?string $purpose = null): string {
        $platform = $this->getActivePlatform();

        // Native Anthropic / OpenAI platforms carry their own model field. The
        // fair_ai_model override is an OpenWebUI raw-model convenience and must
        // not leak an incompatible model name into these APIs.
        if ($platform === 'anthropic') {
            $m = $this->config['anthropic_model'] ?? '';
            return $m !== '' ? $m : 'claude-opus-4-8';
        }
        if ($platform === 'openai') {
            $m = $this->config['openai_model'] ?? '';
            return $m !== '' ? $m : 'gpt-4o';
        }

        // The Custom platform sends the admin's own request template, so the model
        // is whatever that template calls; report the admin's label for it rather
        // than a leftover OpenWebUI model name.
        if ($platform === 'custom') {
            $m = trim($this->config['custom_model_label'] ?? '');
            return $m !== '' ? $m : 'custom (set in the request template)';
        }

        // fair_ai_model override only works for OpenWebUI (raw model names)
        if ($platform === 'openwebui' && ($purpose === 'fair' || $purpose === 'structured')) {
            $model = $this->config['fair_ai_model'] ?? '';
            if (!empty($model)) return $model;
        }

        if ($platform === 'librechat') {
            return $this->config['librechat_model'] ?? '';
        }
        return $this->config['openwebui_model'] ?? '';
    }

    /**
     * Get temperature setting.
     */
    public function getTemperature(): float {
        $platform = $this->getActivePlatform();
        if ($platform === 'librechat') {
            return (float)($this->config['librechat_temperature'] ?? 0.7);
        }
        if ($platform === 'openai') {
            return (float)($this->config['openai_temperature'] ?? 0.7);
        }
        if ($platform === 'anthropic') {
            // Not sent to the API (current Claude models reject sampling params);
            // returned only for completeness.
            return (float)($this->config['anthropic_temperature'] ?? 1.0);
        }
        return (float)($this->config['openwebui_temperature'] ?? 0.7);
    }

    /**
     * Get max tokens setting.
     */
    public function getMaxTokens(): int {
        $platform = $this->getActivePlatform();
        if ($platform === 'librechat') {
            return (int)($this->config['librechat_max_tokens'] ?? 500);
        }
        if ($platform === 'anthropic') {
            return (int)($this->config['anthropic_max_tokens'] ?? 4096);
        }
        if ($platform === 'openai') {
            return (int)($this->config['openai_max_tokens'] ?? 4096);
        }
        return (int)($this->config['openwebui_max_tokens'] ?? 500);
    }

    /**
     * Prepare messages for the active platform.
     * LibreChat Agents API does not allow system messages (the agent's
     * built-in instructions serve as the system prompt). Any system
     * messages are converted to a user-role context preamble.
     */
    private function prepareMessages(array $messages): array {
        if ($this->getActivePlatform() !== 'librechat') {
            return $messages;
        }

        $systemParts = [];
        $otherMessages = [];

        foreach ($messages as $msg) {
            if (($msg['role'] ?? '') === 'system') {
                $systemParts[] = $msg['content'];
            } else {
                $otherMessages[] = $msg;
            }
        }

        if (empty($systemParts)) {
            return $messages;
        }

        // Prepend system context as a user message before the real user messages
        $contextMsg = [
            'role' => 'user',
            'content' => "Context and instructions:\n" . implode("\n\n", $systemParts)
        ];

        return array_merge([$contextMsg], $otherMessages);
    }

    /**
     * Saves and unlocks the session for the length of an AI call. PHP holds the session file locked, so without this
     * every other page the same user opens waits until the answer is in. True when the caller must open it again.
     */
    private static function releaseSession(): bool {
        // Once output has begun the session cannot be opened again, so it stays as it is
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) return false;
        return session_write_close();
    }

    /**
     * Opens the session again after an AI call, without sending its cookie: another tab may have been given a new ID
     * meanwhile, and the old one would sign the user out. Then the request ends with the values it had, unsaved.
     */
    private static function reopenSession(string $id, array $values): void {
        session_start(['cache_limiter' => '', 'use_cookies' => '0']);
        if (session_id() === $id) return;
        $_SESSION = $values;
        register_shutdown_function(function () { if (session_status() === PHP_SESSION_ACTIVE) session_destroy(); });
    }

    /**
     * Send a chat completion request to the active AI platform.
     * This is the unified method that works with both OpenWebUI and LibreChat.
     *
     * @param array $messages Array of { role, content } message objects
     * @param array $options Override defaults: model, temperature, max_tokens; effort (low, medium, high) for
     *                       Claude models that have the setting, where low answers soonest
     * @return array{ success: bool, content: ?string, error: ?string, usage: ?array }
     */
    public function chatCompletion(array $messages, array $options = []): array {
        if (!$this->isEnabled()) {
            return ['success' => false, 'content' => null, 'error' => 'AI integration is not enabled'];
        }
        // Feature tag for the usage log: the caller's own tag, else the calling
        // script's name (generate-srs-summary, BreachAlertService, ...).
        $feature = (string)($options['feature'] ?? '');
        if ($feature === '') {
            $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
            $feature = basename((string)($bt[0]['file'] ?? 'unknown'), '.php');
        }
        $blocked = $this->budgetBlocks(!empty($options['background']));
        if ($blocked !== null) {
            $this->logUsage($feature, $options, $messages, ['success' => false, 'error' => $blocked], 0, true);
            return ['success' => false, 'content' => null, 'error' => $blocked, 'budget_blocked' => true];
        }
        $t0 = microtime(true);
        $sid = (string)session_id(); $values = $_SESSION ?? [];
        $reopen = self::releaseSession();
        try {
            $res = $this->dispatchChatCompletion($messages, $options);
        } finally {
            if ($reopen) self::reopenSession($sid, $values);
        }
        $res['cost_usd'] = $this->logUsage($feature, $options, $messages, $res, (int)round((microtime(true) - $t0) * 1000), false);
        return $res;
    }
}
