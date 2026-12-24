<?php
require_once __DIR__ . '/AIPlatformService/Config.php';
require_once __DIR__ . '/AIPlatformService/Prices.php';
require_once __DIR__ . '/AIPlatformService/Usage.php';
require_once __DIR__ . '/AIPlatformService/Dispatch.php';
require_once __DIR__ . '/AIPlatformService/Search.php';
require_once __DIR__ . '/AIPlatformService/Providers.php';
require_once __DIR__ . '/AIPlatformService/PageReader.php';

/**
 * AI Platform Service - Unified OpenWebUI & LibreChat Integration
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Abstraction layer that talks to either OpenWebUI or LibreChat using the
 * same prompt logic. Both platforms expose OpenAI-compatible chat completion
 * endpoints, so the same prompts work on either. The admin configures which
 * platform is active (only one at a time), and this service handles the
 * differences in authentication and endpoint structure.
 *
 * OpenWebUI: Uses JWT bearer token auth, /api/chat/completions endpoint.
 * LibreChat: Uses API key auth, /api/agents/v1/chat/completions endpoint.
 *            Uses agent IDs as the model parameter. System messages are
 *            merged into user context since the agent has its own instructions.
 * Both accept the same { model, messages, temperature, max_tokens } payload.
 */

class AIPlatformService {
    use AIPlatformServiceConfig,
        AIPlatformServicePrices,
        AIPlatformServiceUsage,
        AIPlatformServiceDispatch,
        AIPlatformServiceSearch,
        AIPlatformServiceProviders,
        AIPlatformPageReader;

    private static $instance = null;
    private $db;
    private $encryption;
    private array $config = [];

    private function __construct() {
        $this->db = Database::getInstance();
        $this->encryption = new Encryption();
        $this->loadConfig();
    }

    // =========================================================================
    // Usage, cost and budget
    // =========================================================================

    /** List prices (USD per 1M input / output tokens) by model id prefix. Admin rates override. */
    public const MODEL_PRICES = [
        'claude-haiku-5-5'  => [0.10, 0.50],
        'claude-haiku-4-5'  => [1.00, 5.00],
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-sonnet-5'   => [2.00, 10.00],
        'claude-sonnet-4-6' => [3.00, 15.00],
        'claude-opus-5-5'   => [4.00, 20.00],
        'claude-opus-5'     => [5.00, 25.00],
        'claude-opus-4-8'   => [5.00, 25.00],
        'claude-opus-4-7'   => [5.00, 25.00],
        'claude-opus-4-6'   => [5.00, 25.00],
        'claude-fable-5'    => [10.00, 50.00],
        'claude-mythos-5'   => [10.00, 50.00],
        'gpt-5-nano'        => [0.05, 0.40],
        'gpt-5-mini'        => [0.25, 2.00],
        'gpt-5'             => [1.25, 10.00],
        'gpt-4.1-nano'      => [0.10, 0.40],
        'gpt-4.1-mini'      => [0.40, 1.60],
        'gpt-4.1'           => [2.00, 8.00],
        'gpt-4o-mini'       => [0.15, 0.60],
        'gpt-4o'            => [2.50, 10.00],
        'o4-mini'           => [1.10, 4.40],
        'o3'                => [2.00, 8.00],
        'o3-mini'           => [1.10, 4.40],
    ];
    /**
     * Per-platform config key naming the model a platform is billed as, for
     * platforms whose configured model is not a priceable id: Custom sends the
     * admin's own body template, LibreChat sends an agent id, OpenWebUI may
     * route a local alias to a hosted model.
     */
    public const COST_MODEL_KEYS = [
        'custom'    => 'custom_model_label',
        'librechat' => 'librechat_cost_model',
        'openwebui' => 'openwebui_cost_model',
    ];
    /** Anthropic web search list price, USD per 1,000 searches. */
    public const ANTHROPIC_SEARCH_PER_1K = 10.00;
    public const PLATFORMS = ['openwebui', 'librechat', 'custom', 'anthropic', 'openai'];

    private ?array $monthUsageCache = null;

}
