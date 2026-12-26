<?php
/**
 * Shodan Service - Business Logic Layer for Shodan SRS Integration
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The brains behind the Shodan scoring operation. Wraps ShodanClient with
 * database persistence, grade calculations, and history tracking. Same
 * pattern as SRSService (which wraps UpGuard) but tailored for Shodan's
 * 0-100 scoring scale and port/CVE-based findings.
 *
 * Shodan's score is deduction-based: start at 100, lose points for open
 * high-risk ports, known CVEs, etc. UpGuard's scale is 0-950 additive.
 * Different tools, different philosophies, but both tell you if a vendor
 * is leaving the digital front door wide open.
 */

require_once __DIR__ . '/ShodanClient.php';
require_once __DIR__ . '/ShodanService/Config.php';
require_once __DIR__ . '/ShodanService/Scoring.php';
require_once __DIR__ . '/ShodanService/Waivers.php';
require_once __DIR__ . '/ShodanService/CveWaivers.php';
require_once __DIR__ . '/ShodanService/Store.php';
require_once __DIR__ . '/ShodanService/History.php';
require_once __DIR__ . '/ShodanService/Technologies.php';
require_once __DIR__ . '/ShodanService/CriticalDomains.php';


class ShodanService
{
    use ShodanServiceConfig,
        ShodanServiceCriticalDomains,
        ShodanServiceScoring,
        ShodanServiceWaivers,
        ShodanServiceCveWaivers,
        ShodanServiceStore,
        ShodanServiceHistory,
        ShodanServiceTechnologies;

    private Database $db;
    private ShodanClient $shodan;
    private ?array $scoringConfig = null;

    // Default scoring thresholds for Shodan's 0-100 scale.
    // More lenient than UpGuard's because Shodan's deduction-based scoring
    // means even decent vendors rarely hit 100 if they have any web presence.
    private const DEFAULT_SCORING = [
        'method' => 'range',
        'display_name' => 'Shodan',
        'max_score' => 100,
        'grade_a_min' => 90,
        'grade_b_min' => 75,
        'grade_c_min' => 60,
        'grade_d_min' => 40
    ];

    /**
     * Technology name normalization map.
     * Maps variant names (lowercase) → canonical display name.
     * Shodan detects the same product under different labels depending on
     * banner strings, HTTP headers, and probe type. This map collapses
     * those variants so the concentration grid doesn't show duplicates.
     */
    private const TECH_NAME_MAP = [
        // Apache
        'apache http server'                    => 'Apache',
        'apache httpd'                          => 'Apache',
        // Amazon S3
        'amazons3'                              => 'Amazon S3',
        'aws s3'                                => 'Amazon S3',
        // Amazon ELB
        'aws elb'                               => 'Amazon ELB',
        'awselb'                                => 'Amazon ELB',
        // Amazon CloudFront
        'cloudfront'                            => 'Amazon CloudFront',
        'cloudfront httpd'                      => 'Amazon CloudFront',
        // AWS
        'amazon web services'                   => 'AWS',
        // Akamai
        'akamaighost'                           => 'Akamai',
        // Microsoft IIS
        'iis'                                   => 'Microsoft IIS',
        'microsoft iis httpd'                   => 'Microsoft IIS',
        'microsoft-iis'                         => 'Microsoft IIS',
        // Microsoft HTTPAPI
        'microsoft httpapi httpd'               => 'Microsoft HTTPAPI',
        'microsoft-httpapi'                     => 'Microsoft HTTPAPI',
        // Microsoft Azure Application Gateway
        'microsoft-azure-application-gateway'   => 'Microsoft Azure Application Gateway',
        // F5 BIG-IP
        'f5 bigip'                              => 'F5 BIG-IP',
        'bigip'                                 => 'F5 BIG-IP',
        // Google Cloud
        'gcp'                                   => 'Google Cloud',
        // Envoy
        'istio-envoy'                           => 'Envoy',
        'envoy'                                 => 'Envoy',
        // Visa
        'visa'                                  => 'Visa',
        'visa inc.'                             => 'Visa',
        // Cloudflare (case normalization)
        'cloudflare'                            => 'Cloudflare',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->shodan = new ShodanClient();
    }

    /**
     * Technology names to exclude from the concentration grid.
     * These are protocol flags, version strings, or generic detections
     * that don't represent meaningful technologies for supply chain analysis.
     */
    private const TECH_EXCLUDE = [
        'hsts',
        'http/3',
        'http/2',
        'webserver',
        'localhost',
    ];

    // =========================================================================
    // Risk Waiver Management (per-vendor, per-subdomain)
    // =========================================================================

    /**
     * Checks if the vendor_shodan_waivers table exists (migrate_08).
     */
    private ?bool $waiversTableCache = null;
    // =========================================================================
    // CVE Waiver Management (vendor-wide CVE false positive suppression)
    // =========================================================================

    /**
     * Checks if the vendor_shodan_cve_waivers table exists.
     */
    private ?bool $cveWaiversTableCache = null;
    /**
     * Checks if the enhanced Shodan columns (migrate_06) exist in the database.
     * Caches the result per-request to avoid repeated INFORMATION_SCHEMA queries.
     */
    private ?bool $enhancedColumnsCache = null;
    private function hasEnhancedColumns(): bool
    {
        if ($this->enhancedColumnsCache !== null) {
            return $this->enhancedColumnsCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_scores' AND COLUMN_NAME = 'traffic_light'"
            );
            $this->enhancedColumnsCache = !empty($result);
        } catch (Exception $e) {
            $this->enhancedColumnsCache = false;
        }

        return $this->enhancedColumnsCache;
    }

    /**
     * Checks if the proof column (migrate_07) exists on vendor_shodan_findings.
     */
    private ?bool $proofColumnCache = null;
    private function hasProofColumn(): bool
    {
        if ($this->proofColumnCache !== null) {
            return $this->proofColumnCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_findings' AND COLUMN_NAME = 'proof'"
            );
            $this->proofColumnCache = !empty($result);
        } catch (Exception $e) {
            $this->proofColumnCache = false;
        }

        return $this->proofColumnCache;
    }

    private ?bool $verifiedColumnCache = null;
    private function hasVerifiedColumn(): bool
    {
        if ($this->verifiedColumnCache !== null) {
            return $this->verifiedColumnCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_findings' AND COLUMN_NAME = 'verified'"
            );
            $this->verifiedColumnCache = !empty($result);
        } catch (Exception $e) {
            $this->verifiedColumnCache = false;
        }

        return $this->verifiedColumnCache;
    }

    /**
     * Removes old score records (and their cascading findings) beyond the retention limit.
     * Keeps the most recent N scores per vendor to prevent unbounded database growth.
     * Findings are automatically deleted via ON DELETE CASCADE foreign key.
     */
    private const SCORE_RETENTION_LIMIT = 10;

    // =========================================================================
    // 4TH PARTY RISK — TECHNOLOGY INVENTORY
    // =========================================================================

    /**
     * Checks if the vendor_technologies table exists.
     */
    private ?bool $technologiesTableCache = null;
}
