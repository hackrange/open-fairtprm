<?php
require_once __DIR__ . '/BreachEvidenceValidator/Settings.php';
require_once __DIR__ . '/BreachEvidenceValidator/Sources.php';
require_once __DIR__ . '/BreachEvidenceValidator/Entities.php';
require_once __DIR__ . '/BreachEvidenceValidator/Fetch.php';
require_once __DIR__ . '/BreachEvidenceValidator/Memory.php';
require_once __DIR__ . '/BreachEvidenceValidator/Validate.php';

/**
 * Breach Evidence Validator
 *
 * Guards the Breach / Cyber Alert pipeline against mis-attributed ("false
 * positive") alerts produced by AI breach research.
 *
 * Observed failure mode that motivated this class: the research model is handed
 * a list of monitored vendor names and a set of web-search hits. Evergreen
 * "2026 Data Breaches" style roundup pages rank for virtually every
 * "<vendor> data breach" query and are re-dated continuously, so they survive
 * the recency filter and look like credible security-industry sources. The
 * model then pairs a vendor name from our own prompt with a breach narrative
 * from the roundup and cites the roundup as proof. The second "corroborating"
 * source is frequently a bare homepage (https://www.securityweek.com/) or a
 * standing index page (CISA's advisories listing), which satisfies the
 * "2 credible source URLs" rule while carrying no evidence at all.
 *
 * The validator applies three layers:
 *
 *   1. Structural  - classify every cited URL as article / roundup / index and
 *                    require at least two independent, incident-specific
 *                    articles on distinct hosts. No network access.
 *   2. Corroborative - fetch the cited articles (SSRF-guarded) and require the
 *                    affected entity to actually be named on the page alongside
 *                    incident language. Network access; best effort.
 *   3. Memory      - refuse to re-raise a narrative a human already dismissed
 *                    as a false positive for the same entity.
 *
 * Verdicts:
 *   verified   - evidence corroborates the alert; eligible for email.
 *   unverified - evidence could not be checked (fetch blocked/failed). The
 *                alert is still recorded but is NOT emailed.
 *   rejected   - evidence contradicts or does not support the alert. The alert
 *                is not created; a row is written to cyber_breach_alert_rejections
 *                so nothing disappears silently.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

class BreachEvidenceValidator {
    use BreachEvidenceValidatorSettings,
        BreachEvidenceValidatorSources,
        BreachEvidenceValidatorEntities,
        BreachEvidenceValidatorFetch,
        BreachEvidenceValidatorMemory,
        BreachEvidenceValidatorValidate;


    public const VERDICT_VERIFIED   = 'verified';
    public const VERDICT_UNVERIFIED = 'unverified';
    public const VERDICT_REJECTED   = 'rejected';

    /** Source classes. */
    public const SRC_ARTICLE = 'article';
    public const SRC_ROUNDUP = 'roundup';
    public const SRC_INDEX   = 'index';
    public const SRC_INVALID = 'invalid';

    private Database $db;

    /** Cached app_config values for this request/process. */
    private array $settings = [];

    /** Per-process memo of fetched page text, keyed by URL. */
    private array $fetchCache = [];

    /** User-Agent for fetches; callers reading vendor sites may set their own. */
    public string $userAgent = 'FairTPRM-BreachEvidenceValidator/1.0';

    /**
     * Force HTTP/1.1. Some CDNs reset HTTP/2 streams from non-browser clients
     * ("stream was not closed cleanly"), so readers of vendor sites turn this on.
     */
    public bool $forceHttp11 = false;

    /** Most bytes read of one page (1 MB); a caller that reads a whole policy page may raise it. */
    public int $maxBytes = 1048576;

    public function __construct(?Database $db = null) {
        $this->db = $db ?: Database::getInstance();
    }

    // =========================================================================
    // SETTINGS
    // =========================================================================

    // =========================================================================
    // LAYER 1 - SOURCE CLASSIFICATION (no network)
    // =========================================================================

    /**
     * URL path fragments that mark a page as a rolling roundup / listicle
     * rather than coverage of one incident. These pages are re-dated as they
     * are appended to, so they defeat recency filtering, and they name dozens
     * of unrelated companies, so a model can "find" any vendor on them.
     *
     * Patterns are deliberately plural-anchored: "klue-data-breach-2026" is a
     * specific article, "2026-data-breaches" is a list.
     */
    private const ROUNDUP_PATTERNS = [
        '~(^|[/-])(20\d{2})-data-?breaches([/-]|$)~i',
        '~(^|[/-])data-?breaches-(20\d{2}|updated|list|latest)([/-]|$)~i',
        '~(^|[/-])(recent|latest|biggest|largest|major|notable|all|ongoing)-(data-?)?breach(es)?([/-]|$)~i',
        '~(^|[/-])(data-?)?breach(es)?-(roundup|round-up|tracker|list|digest|recap|summary)([/-]|$)~i',
        '~(^|[/-])week-?in-?breach([/-]|$)~i',
        '~(^|[/-])(weekly|monthly)-(breach|roundup|round-up|recap|review|digest)~i',
        '~(^|[/-])top-\d+-(data-?)?breach(es)?([/-]|$)~i',
        '~(^|[/-])breaches-of-the-(week|month|year)([/-]|$)~i',
        '~(^|[/-])threat-intelligence-report([/-]|$)~i',
        '~(^|[/-])intel-?feeds?([/-]|$)~i',
        '~(^|[/-])updated-list([/-]|$)~i',
        '~(^|[/-])(breach|incident)-(database|archive)([/-]|$)~i',
    ];

    /**
     * Whole-path patterns for standing index / landing pages. A homepage or a
     * section index proves nothing about a specific incident, yet it reads as a
     * "credible source" to both the model and the old count-the-URLs check.
     */
    private const INDEX_PATTERNS = [
        '~^/?$~',
        '~^/(news|newsroom|blog|blogs|articles?|advisories|alerts?|resources|research|security|insights|press|feed|rss|topics?|category|categories|tag|tags)/?$~i',
        '~^/news-events/[a-z0-9-]+/?$~i',   // cisa.gov/news-events/cybersecurity-advisories
        '~^/(en|en-us|us)/?$~i',
    ];

    // =========================================================================
    // ENTITY NAME MATCHING
    // =========================================================================

    /** Corporate suffixes and filler that carry no identifying signal. */
    private const ENTITY_STOPWORDS = [
        'inc', 'inc.', 'llc', 'l.l.c', 'ltd', 'limited', 'corp', 'corporation', 'co', 'company',
        'plc', 'gmbh', 'ag', 'sa', 'nv', 'bv', 'ab', 'oy', 'as', 'pty', 'pte', 'srl', 'spa',
        'holdings', 'holding', 'group', 'the', 'and', 'of', 'software', 'technologies',
        'technology', 'tech', 'solutions', 'services', 'systems', 'systems.', 'international',
        'global', 'worldwide', 'partners', 'labs', 'digital', 'data', 'cloud', 'security',
    ];

    /** Incident language that should appear on a page genuinely covering a breach. */
    private const INCIDENT_TERMS = [
        'breach', 'breached', 'ransomware', 'cyberattack', 'cyber attack', 'hacked', 'hack',
        'data leak', 'leaked', 'compromise', 'compromised', 'unauthorized access', 'intrusion',
        'exfiltrat', 'extortion', 'incident', 'vulnerability', 'exploited', 'cve-',
    ];

    // =========================================================================
    // LAYER 3 - FALSE-POSITIVE MEMORY
    // =========================================================================

    /** Tokens too common in breach headlines to carry narrative signal. */
    private const TITLE_STOPWORDS = [
        'the', 'a', 'an', 'and', 'or', 'of', 'in', 'on', 'to', 'for', 'via', 'by', 'with',
        'at', 'from', 'is', 'was', 'as', 'its', 'after', 'amid', 'over', 'into',
    ];

    /**
     * Synonym clusters collapsed before two headlines are compared.
     *
     * The recycled narrative arrives worded differently every week - "Data
     * Breach via Exposed Developer Credentials" one run, "Unauthorized Access
     * via Exposed GitHub Personal Access Token" the next - so raw token
     * overlap between two tellings of the same story can be close to zero.
     * Folding each cluster to one symbol lets the comparison see the claim
     * instead of the wording.
     */
    private const NARRATIVE_SYNONYMS = [
        'credential' => 'CRED', 'token' => 'CRED', 'pat' => 'CRED', 'secret' => 'CRED',
        'password' => 'CRED', 'key' => 'CRED', 'apikey' => 'CRED',
        'github' => 'REPO', 'gitlab' => 'REPO', 'bitbucket' => 'REPO',
        'repo' => 'REPO', 'repository' => 'REPO', 'repositorie' => 'REPO',
        'exposed' => 'EXPOSED', 'expose' => 'EXPOSED', 'exposure' => 'EXPOSED',
        'leaked' => 'EXPOSED', 'leak' => 'EXPOSED',
        'unauthorized' => 'ACCESS', 'access' => 'ACCESS', 'intrusion' => 'ACCESS',
        'compromise' => 'ACCESS', 'compromised' => 'ACCESS',
        'breach' => 'ACCESS', 'breached' => 'ACCESS',
        'ransomware' => 'RANSOM', 'ransom' => 'RANSOM', 'extortion' => 'RANSOM',
    ];

    // =========================================================================
    // TOP-LEVEL VALIDATION
    // =========================================================================

}
