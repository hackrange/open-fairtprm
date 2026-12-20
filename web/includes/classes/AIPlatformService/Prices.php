<?php
// AIPlatformService: List prices, the price table, the cost of a call and the monthly limit. A trait of
// AIPlatformService: methods only; its constants and properties stay on the class.

trait AIPlatformServicePrices
{
    /** List price for a model id; tolerates Bedrock-style "anthropic." / "us.anthropic." prefixes and version suffixes. */
    public static function listPrice(string $model): ?array {
        // Bedrock ("us.anthropic."), Vertex ("anthropic/"), OpenRouter-style
        // ("openai/") and OpenWebUI connection ("openai.") prefixes all name
        // the same model; strip them before matching.
        $m = preg_replace('~^(?:(?:[a-z]{2}\.)?anthropic[./]|openai[./])~', '', strtolower(trim($model)));
        $best = null; $bestLen = 0;
        foreach (self::MODEL_PRICES as $prefix => $p) {
            if (str_starts_with($m, $prefix) && strlen($prefix) > $bestLen) { $best = $p; $bestLen = strlen($prefix); }
        }
        return $best;
    }

    /**
     * Rates for a platform: [input $/1M, output $/1M, search $/1K, source].
     * source = 'admin' when the admin entered them on API Integration, 'list'
     * when taken from the model's list price, 'none' when unknown (cost 0).
     */
    public function prices(?string $platform = null, ?string $model = null): array {
        $platform = $platform ?? $this->getActivePlatform();
        $model = $model ?? $this->platformBillingModel($platform);
        $k = 'ai_platform_price_' . $platform . '_';
        $in = $this->config[$k . 'input'] ?? ''; $out = $this->config[$k . 'output'] ?? ''; $srch = $this->config[$k . 'search'] ?? '';
        $list = self::listPrice($model);
        $defSearch = $platform === 'anthropic' ? self::ANTHROPIC_SEARCH_PER_1K : 0.0;
        if ($in !== '' || $out !== '') {
            return [max(0.0, (float)$in), max(0.0, (float)$out), $srch !== '' ? max(0.0, (float)$srch) : $defSearch, 'admin'];
        }
        if ($list) return [$list[0], $list[1], $srch !== '' ? max(0.0, (float)$srch) : $defSearch, 'list'];
        return [0.0, 0.0, $srch !== '' ? max(0.0, (float)$srch) : $defSearch, 'none'];
    }

    public static function costOf(int $in, int $out, int $searches, array $prices): float {
        return round($in * $prices[0] / 1e6 + $out * $prices[1] / 1e6 + $searches * $prices[2] / 1000, 6);
    }

    /**
     * Monthly AI limit: [limit (0 = none), unit 'usd'|'tokens', warn %, pause
     * background jobs at the warning threshold]. Reaching the limit stops every
     * AI call until the calendar month resets (the 1st, server time).
     */
    public function budget(): array {
        $unit = ($this->config['ai_platform_budget_unit'] ?? 'usd') === 'tokens' ? 'tokens' : 'usd';
        return [
            max(0.0, (float)($this->config['ai_platform_budget_limit'] ?? 0)),
            $unit,
            max(1, min(100, (int)($this->config['ai_platform_budget_warn_pct'] ?? 80) ?: 80)),
            ($this->config['ai_platform_budget_pause_background'] ?? '1') === '1',
        ];
    }
}
