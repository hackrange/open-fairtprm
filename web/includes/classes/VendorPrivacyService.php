<?php
/**
 * Vendor privacy and file-sharing review.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For every vendor domain FairTPRM knows about (all Shadow SaaS rows, including
 * Tolerated and Unsanctioned, plus onboarded vendors) this reads the vendor's
 * own published privacy policy and terms and records two risks:
 *
 *   Privacy risk - what the vendor may do with your data: trains on customer
 *                  content, claims a broad license over it, sells or shares it
 *                  for advertising, keeps it indefinitely.
 *   Sharing risk - whether employees can upload files, and whether those files
 *                  are processed by AI or can be shared outside the company.
 *
 * Pipeline per domain, cheapest step first:
 *   1. Grip's AI privacy answers and policy links (free, already synced).
 *   2. The vendor homepage, its privacy/terms/legal links, and common policy
 *      paths, fetched through BreachEvidenceValidator's SSRF-hardened fetcher.
 *   3. Only when no policy text was found and the AI platform can search the
 *      web: one search call that returns candidate policy URLs, which are then
 *      fetched the same way. (Bedrock has no web search; step 2 carries it.)
 *   4. One AI call reads relevant excerpts and returns facts with verbatim
 *      quotes. Every quote is checked against the fetched text; a fact without
 *      a verified quote (or a Grip answer) is dropped to 'unknown'. Vendor pages
 *      are untrusted input, so the model only extracts; the ratings themselves
 *      are computed here by fixed rules (scoreFacts()).
 *
 * Freshness: each domain is re-checked every N days (default 30). The policy
 * text is fingerprinted; when it has not changed since the last AI read, the
 * AI call is skipped and only the check date moves, so steady-state cost is
 * driven by policy changes, not by the vendor count.
 *
 * Cost: every AI call goes through AIPlatformService, which logs tokens,
 * searches and cost to ai_usage_log (feature 'vendor_privacy', subject = the
 * domain) using the rates on Admin > API Integration, and enforces the monthly
 * AI budget: this is a background job, so it pauses when the budget is reached.
 */

require_once __DIR__ . '/BreachEvidenceValidator.php';
require_once __DIR__ . '/AIPlatformService.php';
require_once __DIR__ . '/GripService.php';
require_once __DIR__ . '/VendorPrivacyService/Runner.php';
require_once __DIR__ . '/VendorPrivacyService/Review.php';
require_once __DIR__ . '/VendorPrivacyService/Evidence.php';
require_once __DIR__ . '/VendorPrivacyService/Extraction.php';
require_once __DIR__ . '/VendorPrivacyService/Stats.php';


class VendorPrivacyService
{
    use VendorPrivacyServiceRunner,
        VendorPrivacyServiceReview,
        VendorPrivacyServiceEvidence,
        VendorPrivacyServiceExtraction,
        VendorPrivacyServiceStats;

    public const RISK_LEVELS = ['High', 'Medium', 'Low', 'Unknown'];

    /** Fact fields the AI extracts, with their allowed values. */
    public const FACTS = [
        'trains_on_customer_data'         => ['yes', 'opt_out', 'no', 'unknown'],
        'customer_content_license'        => ['broad', 'service_only', 'unknown'],
        'sells_or_shares_for_advertising' => ['yes', 'no', 'unknown'],
        'shares_with_third_parties'       => ['yes', 'limited', 'no', 'unknown'],
        'retention'                       => ['indefinite', 'defined', 'unknown'],
        'file_upload'                     => ['yes', 'no', 'unknown'],
        'ai_processes_files'              => ['yes', 'no', 'unknown'],
        'external_file_sharing'           => ['yes', 'no', 'unknown'],
    ];

    /** Planning figures for the cost estimate before any review has run. */
    public const EST_INPUT_TOKENS  = 14000;
    public const EST_OUTPUT_TOKENS = 1200;

    private const MAX_DOCS          = 5;
    private const MAX_EXCERPT_CHARS = 48000;   // ~12K tokens: well under Haiku 5.5's 100K price step
    private const RECHECK_AI_DAYS   = 180;     // unchanged policy is still re-read by AI this often
    private const RETRY_ERROR_DAYS  = 3;
    private const UA = 'Mozilla/5.0 (compatible; FairTPRM-PrivacyReview/1.0; vendor privacy policy review)';
    /** Fact fields that describe product features, which policies rarely state; see extractFacts(). */
    public const PRODUCT_FACTS = ['file_upload', 'ai_processes_files', 'external_file_sharing'];

    /** Most vendors one "Review privacy now" click may queue. */
    public const MANUAL_MAX = 25;

    /** Set for person-requested reviews: they are interactive, not background jobs (budget pause). */
    public bool $interactive = false;

    /** Rating increases seen in this process (for the Shadow SaaS alert email). */
    public array $increases = [];

    /**
     * Called with a domain whenever its rating is set or changes, to bring the
     * Grip labels in line. Default: GripService write-back (a no-op unless the
     * admin enabled write-back). Tests replace it.
     * @var callable(string $domain): void|null
     */
    public $onRatingChange = null;

    private const RISK_RANK = ['Low' => 1, 'Medium' => 2, 'High' => 3];

    private Database $db;
    /** @var callable(array $messages, array $options): array */
    private $ai;
    /** @var callable(string $url, ?string &$finalUrl): ?string raw body */
    private $fetch;
    private array $cfg = [];

    /**
     * $ai and $fetch are injectable for tests; production uses
     * AIPlatformService::chatCompletion and BreachEvidenceValidator::fetchPageBody.
     */
    public function __construct(?Database $db = null, ?callable $ai = null, ?callable $fetch = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->ai = $ai ?: function (array $messages, array $options): array {
            return AIPlatformService::getInstance()->chatCompletion($messages, $options);
        };
        if ($fetch) {
            $this->fetch = $fetch;
        } else {
            $validator = new BreachEvidenceValidator($this->db);
            $validator->userAgent = self::UA;
            $validator->forceHttp11 = true;
            $this->fetch = function (string $url, ?string &$finalUrl = null) use ($validator): ?string {
                return $validator->fetchPageBody($url, 3, $finalUrl);
            };
        }
        foreach ($this->db->fetchAll("SELECT config_key, config_value FROM app_config WHERE config_key LIKE 'grip_ai_privacy_%'") as $r) {
            $this->cfg[substr($r['config_key'], strlen('grip_ai_privacy_'))] = (string)$r['config_value'];
        }
    }

    // =========================================================================
    // Settings
    // =========================================================================

    /** The review runs only with Grip on, an AI platform enabled, and the admin's "Use AI" box ticked. */
    public static function isEnabled(?Database $db = null): bool
    {
        $db = $db ?: Database::getInstance();
        $v = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'grip_ai_privacy_enabled'");
        if (($v['config_value'] ?? '0') !== '1') return false;
        $g = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'grip_enabled'");
        if (($g['config_value'] ?? '0') !== '1') return false;
        return AIPlatformService::getInstance()->isEnabled();
    }

    /** Shared by the cron script and the admin "Run" buttons. */
    public const LOCK_FILE = 'fairtprm_vendor_privacy.lock';
    public const QUEUE_LOCK_FILE = 'fairtprm_vendor_privacy_queue.lock';
    public const LOG_FILE = '/var/log/php/cron-vendor-privacy-review.log';

    // =========================================================================
    // One domain
    // =========================================================================

    // =========================================================================
    // Documents
    // =========================================================================

    // =========================================================================
    // AI calls
    // =========================================================================

    // =========================================================================
    // Reads for the UI
    // =========================================================================

}

/** Thrown when the monthly AI budget stops the review (the domain stays due). */
class VendorPrivacyBudgetReached extends RuntimeException {}
