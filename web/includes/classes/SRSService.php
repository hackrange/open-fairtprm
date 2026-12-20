<?php
/**
 * SRS (Security Rating Service) - The Vendor Report Card Generator
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Think of this as the brain behind vendor security scoring. It wraps the UpGuard
 * integration, keeps a historical record of every score (because auditors love
 * history), and handles tier-based rescoring schedules so your critical Tier 1
 * vendors get eyeballed monthly while your "meh, they just supply coffee" Tier 3
 * vendors get checked annually. Also does grade calculations with configurable
 * thresholds, because one company's A is another company's B+ and everyone has
 * opinions about grading curves.
 */

require_once __DIR__ . '/UpGuardClient.php';
require_once __DIR__ . '/SrsRatingProviders.php';
require_once __DIR__ . '/SRSService/Scoring.php';
require_once __DIR__ . '/SRSService/History.php';
require_once __DIR__ . '/SRSService/Tiers.php';


class SRSService
{
    use SRSServiceScoring,
        SRSServiceHistory,
        SRSServiceTiers;

    private Database $db;
    private object $upguard;  // the active rating source's client (UpGuard unless another source was chosen)
    private ?array $scoringConfig = null;  // Cached so we don't hammer the DB on every call

    // Default tier rescoring intervals -- how often we bug UpGuard about each tier
    // Tier 1 = "we really care about these guys" (monthly)
    // Tier 3 = "we'll get around to it" (annually)
    private const DEFAULT_TIER_DAYS = [
        '1' => 30,   // Tier 1: 30 days (monthly) -- the VIPs
        '2' => 90,   // Tier 2: 90 days (quarterly) -- the regulars
        '3' => 365   // Tier 3: 365 days (annual) -- the "we forgot they existed"
    ];

    // Default scoring thresholds -- UpGuard's standard grading system.
    // Think of it like school grades but for cybersecurity, and failing
    // means your vendor might get hacked, not just held back a year.
    private const DEFAULT_SCORING = [
        'method' => 'range',
        'display_mode' => 'raw', // 'raw' = 0-950, 'percentage' = 0-100%
        'display_name' => 'UpGuard',
        'max_score' => 950,
        'grade_a_min' => 850,   // Honor roll
        'grade_b_min' => 700,   // Above average, parents are proud
        'grade_c_min' => 500,   // Average -- technically passing
        'grade_d_min' => 300,   // Below average -- might want to have a talk
        'tier1_days' => 30,     // Everything below 300 is an F. Yikes.
        'tier2_days' => 90,
        'tier3_days' => 365,
        'trending_days' => 90
    ];

    /**
     * Boot up the service. Grabs the DB singleton and creates an UpGuard client.
     * If UpGuard isn't configured, isAvailable() will return false and we'll
     * gracefully sit here doing nothing like an intern on day one.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->upguard = SrsRatingProviders::client(SrsRatingProviders::active($this->db));
    }

    /**
     * Removes old SRS score records beyond the retention limit.
     * Keeps the most recent N scores per vendor. Associated risks are
     * automatically deleted via ON DELETE CASCADE foreign key.
     */
    private const SCORE_RETENTION_LIMIT = 10;

}
