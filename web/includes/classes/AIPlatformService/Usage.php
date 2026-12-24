<?php
// AIPlatformService: Monthly usage, how much of the limit is used, billing models, and the usage log and audit. A trait
// of AIPlatformService: methods only; its constants and properties stay on the class.

trait AIPlatformServiceUsage
{
    /**
     * What a user may read about a failed call: the monthly limit in full, anything else as a reference to the log,
     * since a provider's message can name hosts, models and keys.
     */
    public static function publicError(array $result, string $where): string {
        if (!empty($result['budget_blocked'])) return (string)$result['error'];
        $id = bin2hex(random_bytes(4));
        error_log("AI Platform API error ({$where}) [{$id}]: " . ($result['error'] ?? 'unknown'));
        return t('common.ai_failed_ref', $id);
    }

    /** This calendar month so far: ['usd' => float, 'tokens' => int], from ai_usage_log. */
    public function monthUsage(bool $fresh = false): array {
        if ($this->monthUsageCache !== null && !$fresh) return $this->monthUsageCache;
        try {
            $r = Database::getInstance()->fetchOne("SELECT COALESCE(SUM(cost_usd), 0) c, COALESCE(SUM(input_tokens + output_tokens), 0) t FROM ai_usage_log WHERE ran_at >= :m", [':m' => date('Y-m-01 00:00:00')]);
            $this->monthUsageCache = ['usd' => (float)($r['c'] ?? 0), 'tokens' => (int)($r['t'] ?? 0)];
        } catch (Throwable $e) {
            $this->monthUsageCache = ['usd' => 0.0, 'tokens' => 0];
        }
        return $this->monthUsageCache;
    }

    /** Fraction of the monthly limit used (0 when no limit is set). */
    public function budgetUsedFraction(bool $fresh = false): float {
        [$limit, $unit] = $this->budget();
        if ($limit <= 0) return 0.0;
        return $this->monthUsage($fresh)[$unit] / $limit;
    }

    /** First moment of next month: when a reached limit resets. */
    public static function budgetResetAt(): string {
        return date('Y-m-d', strtotime('first day of next month'));
    }

    /** Null when the call may proceed, else why the monthly limit blocks it. */
    public function budgetBlocks(bool $background): ?string {
        [$limit, $unit, $warn, $pauseBg] = $this->budget();
        if ($limit <= 0) return null;
        $used = $this->budgetUsedFraction(true);
        $amount = $unit === 'usd' ? '$' . number_format($limit, 2) : number_format($limit) . ' tokens';
        if ($used >= 1.0) {
            return sprintf('Monthly AI limit of %s reached; AI is paused until %s', $amount, self::budgetResetAt());
        }
        if ($background && $pauseBg && $used * 100 >= $warn) {
            return sprintf('Background AI jobs paused at %d%% of the monthly AI limit of %s (resets %s)', $warn, $amount, self::budgetResetAt());
        }
        return null;
    }

    /**
     * Record one call in ai_usage_log and return its cost. Token counts come
     * from the provider's usage block (Anthropic or OpenAI shape); when the
     * platform returns none (some Custom gateways), they are estimated from text
     * length (about 4 characters per token) and the row is flagged estimated.
     * Never throws: logging must not break an AI feature.
     */
    /**
     * The model a call is billed under. The Custom platform sends the admin's
     * own body template, so its model is whatever the admin labels it on API
     * Integration (e.g. a Bedrock id such as anthropic.claude-haiku-5-5).
     */
    public function billingModel(array $options): string {
        $platform = $this->getActivePlatform();
        if ($platform === 'custom') return trim($this->config['custom_model_label'] ?? '') ?: 'custom';  // see getModel()
        if ($platform === 'openai' && !empty($options['search_queries'])) {
            return ($this->config['openai_search_model'] ?? '') ?: 'gpt-4o-search-preview';
        }
        $label = isset(self::COST_MODEL_KEYS[$platform]) ? trim($this->config[self::COST_MODEL_KEYS[$platform]] ?? '') : '';
        if ($label !== '') return $label;
        return (string)($options['model'] ?? $this->getModel($options['purpose'] ?? null));
    }

    /**
     * The model a platform's calls are billed as, whether or not it is the
     * active one (the cost estimator prices every configured platform): its
     * cost-model label when set, else its configured default model.
     */
    public function platformBillingModel(string $platform): string {
        $label = isset(self::COST_MODEL_KEYS[$platform]) ? trim($this->config[self::COST_MODEL_KEYS[$platform]] ?? '') : '';
        if ($label !== '') return $label;
        switch ($platform) {
            case 'custom':    return 'custom';
            case 'anthropic': return ($this->config['anthropic_model'] ?? '') ?: 'claude-opus-4-8';
            case 'openai':    return ($this->config['openai_model'] ?? '') ?: 'gpt-4o';
            case 'librechat': return (string)($this->config['librechat_model'] ?? '');
            default:          return (string)(($this->config['openwebui_model'] ?? '') ?: ($this->config['fair_ai_model'] ?? ''));
        }
    }

    private function logUsage(string $feature, array $options, array $messages, array $res, int $ms, bool $blocked): float {
        $platform = $this->getActivePlatform();
        $model = $this->billingModel($options);
        $u = is_array($res['usage'] ?? null) ? $res['usage'] : null;
        $in = 0; $out = 0; $searches = 0; $estimated = 0;
        if ($u) {
            $in  = (int)($u['input_tokens'] ?? $u['prompt_tokens'] ?? 0) + (int)($u['cache_creation_input_tokens'] ?? 0) + (int)($u['cache_read_input_tokens'] ?? 0);
            $out = (int)($u['output_tokens'] ?? $u['completion_tokens'] ?? 0);
            $searches = (int)($u['server_tool_use']['web_search_requests'] ?? 0);
        } elseif (!$blocked && !empty($res['success'])) {
            $chars = 0;
            foreach ($messages as $m) $chars += strlen(is_string($m['content'] ?? null) ? $m['content'] : json_encode($m['content'] ?? ''));
            $in = (int)ceil($chars / 4);
            $out = (int)ceil(strlen((string)($res['content'] ?? '')) / 4);
            $estimated = 1;
        }
        if ($searches === 0 && !$blocked && !empty($options['search_queries']) && !empty($res['success']) && in_array($platform, ['openai', 'custom'], true)) {
            $searches = 1;   // these platforms bill (or run) one search pass per call
        }
        $cost = self::costOf($in, $out, $searches, $this->prices($platform, $model));
        try {
            Database::getInstance()->insert('ai_usage_log', [
                'ran_at'        => date('Y-m-d H:i:s'),
                'platform'      => substr($platform, 0, 20),
                'model'         => substr($model, 0, 100),
                'feature'       => substr($feature, 0, 64),
                'subject'       => isset($options['subject']) ? substr((string)$options['subject'], 0, 255) : null,
                'background'    => !empty($options['background']) ? 1 : 0,
                'input_tokens'  => $in,
                'output_tokens' => $out,
                'web_searches'  => $searches,
                'cost_usd'      => $cost,
                'estimated'     => $estimated,
                'outcome'       => $blocked ? 'budget_blocked' : (!empty($res['success']) ? 'ok' : 'error'),
                'duration_ms'   => $ms,
            ]);
            if ($this->monthUsageCache !== null) { $this->monthUsageCache['usd'] += $cost; $this->monthUsageCache['tokens'] += $in + $out; }
        } catch (Throwable $e) {
            error_log('AI usage log write failed: ' . $e->getMessage());
        }
        $this->auditUsage($feature, $options, $platform, $model, $in, $out, $searches, $cost, $estimated, $blocked ? 'budget_blocked' : (!empty($res['success']) ? 'ok' : 'error'));
        return $cost;
    }

    /**
     * Audit-log AI applied to a report or record, with tokens and cost. Callers
     * describe the work with $options['audit'] = [table, record_id, vendor_name,
     * report, user_id]; the queue worker passes the user who asked. Untagged
     * calls are audited only when a signed-in user made them in a web request,
     * so scheduled background jobs stay in the usage log alone.
     */
    private function auditUsage(string $feature, array $options, string $platform, string $model, int $in, int $out, int $searches, float $cost, int $estimated, string $outcome): void {
        $a = is_array($options['audit'] ?? null) ? $options['audit'] : null;
        $userId = isset($a['user_id']) ? ((int)$a['user_id'] ?: null) : null;
        if ($a === null && (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['user_id']))) return;
        $values = array_filter([
            'feature'       => $feature,
            'vendor_name'   => isset($a['vendor_name']) ? substr((string)$a['vendor_name'], 0, 255) : null,
            'report'        => isset($a['report']) ? substr((string)$a['report'], 0, 255) : (isset($options['subject']) ? substr((string)$options['subject'], 0, 255) : null),
            'platform'      => $platform,
            'model'         => $model,
            'input_tokens'  => $in,
            'output_tokens' => $out,
            'total_tokens'  => $in + $out,
            'web_searches'  => $searches ?: null,
            'cost_usd'      => round($cost, 6),
            'tokens_estimated' => $estimated ? true : null,
            'outcome'       => $outcome,
        ], fn($v) => $v !== null && $v !== '');
        $table = isset($a['table']) && preg_match('~^[a-z_]{1,64}$~', (string)$a['table']) ? (string)$a['table'] : null;
        $recordId = isset($a['record_id']) && (int)$a['record_id'] > 0 ? (int)$a['record_id'] : null;
        Auth::recordEvent($userId, 'ai_applied', $table, $recordId, $values);
    }
}
