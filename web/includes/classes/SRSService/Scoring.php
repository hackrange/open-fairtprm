<?php
// SRSService: Scoring config, availability, scoring a vendor, and storing scores and subdomains. A trait of SRSService:
// methods only; its constants and properties stay on the class.

trait SRSServiceScoring
{
    /**
     * Loads scoring configuration from the app_config table.
     * Uses a local cache so we only hit the DB once per request.
     * Falls back to hardcoded defaults if the DB decides to be uncooperative.
     * The config lets admins tweak grade thresholds and rescore intervals
     * without touching code -- which is how it should be.
     */
    private function loadScoringConfig(): array
    {
        // Already loaded? Return the cached version. No need to bother the DB again.
        if ($this->scoringConfig !== null) {
            return $this->scoringConfig;
        }

        // Start with sane defaults, then override with whatever's in the DB
        $this->scoringConfig = self::DEFAULT_SCORING;

        try {
            $configs = $this->db->fetchAll(
                "SELECT config_key, config_value FROM app_config WHERE config_key LIKE 'upguard_%'"
            );

            // Walk through each config row and slot it into the right place.
            // The switch statement is verbose but makes it crystal clear what maps where.
            foreach ($configs as $row) {
                $key = str_replace('upguard_', '', $row['config_key']);
                switch ($key) {
                    case 'scoring_method':
                        $this->scoringConfig['method'] = $row['config_value'] ?: 'range';
                        break;
                    case 'display_mode':
                        $this->scoringConfig['display_mode'] = in_array($row['config_value'], ['raw', 'percentage']) ? $row['config_value'] : 'raw';
                        break;
                    case 'display_name':
                        $this->scoringConfig['display_name'] = !empty($row['config_value']) ? $row['config_value'] : 'UpGuard';
                        break;
                    case 'max_score':
                        $this->scoringConfig['max_score'] = (int)($row['config_value'] ?: 950);
                        break;
                    case 'grade_a_min':
                        $this->scoringConfig['grade_a_min'] = (int)($row['config_value'] ?: 850);
                        break;
                    case 'grade_b_min':
                        $this->scoringConfig['grade_b_min'] = (int)($row['config_value'] ?: 700);
                        break;
                    case 'grade_c_min':
                        $this->scoringConfig['grade_c_min'] = (int)($row['config_value'] ?: 500);
                        break;
                    case 'grade_d_min':
                        $this->scoringConfig['grade_d_min'] = (int)($row['config_value'] ?: 300);
                        break;
                    case 'tier1_days':
                        $this->scoringConfig['tier1_days'] = (int)($row['config_value'] ?: 30);
                        break;
                    case 'tier2_days':
                        $this->scoringConfig['tier2_days'] = (int)($row['config_value'] ?: 90);
                        break;
                    case 'tier3_days':
                        $this->scoringConfig['tier3_days'] = (int)($row['config_value'] ?: 365);
                        break;
                    case 'trending_days':
                        $this->scoringConfig['trending_days'] = (int)($row['config_value'] ?: 90);
                        break;
                }
            }
        } catch (Exception $e) {
            // DB hiccup -- we'll just roll with the defaults and log the incident
            error_log('SRSService: Failed to load scoring config: ' . $e->getMessage());
        }

        return $this->scoringConfig;
    }

    /**
     * The scoring config for pages. While no outside provider is switched on, display_name is a neutral
     * "Outside rating": the provider is named only by an installation that uses it. configured_name is the saved name
     * (its own settings page shows that one).
     */
    public function getScoringConfig(): array
    {
        $config = $this->loadScoringConfig();
        $config['configured_name'] = $config['display_name'];
        if (!$this->isAvailable()) $config['display_name'] = t('common.outside_rating');
        return $config;
    }

    /** Is there anything to show from an outside provider: it is switched on, or it left scores behind. */
    public function hasOutsideRatings(): bool
    {
        return $this->isAvailable()
            || (bool)$this->db->fetchOne('SELECT 1 AS x FROM vendor_onboarding_requests WHERE current_srs_score > 0 LIMIT 1');
    }

    /**
     * Checks if vendor domains feature is enabled in admin settings.
     */
    public function isVendorDomainsEnabled(): bool
    {
        try {
            $row = $this->db->fetchOne(
                "SELECT config_value FROM app_config WHERE config_key = 'upguard_vendor_domains'"
            );
            return $row && $row['config_value'] === '1';
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Checks if we can actually talk to UpGuard.
     * Returns false if the API key is missing or the integration is disabled.
     * Basically the "is anyone home?" check.
     */
    public function isAvailable(): bool
    {
        return $this->upguard->isConfigured();
    }

    /**
     * Passes through the last error from the UpGuard client.
     * Handy for showing users why their score request failed
     * instead of just a generic "something broke" message.
     */
    public function getLastError(): ?string
    {
        return $this->upguard->getLastError();
    }

    /**
     * The big kahuna -- scores a vendor and stores everything in the database.
     *
     * Here's the play-by-play:
     * 1. Ask UpGuard to score the vendor's domain
     * 2. Recalculate the grade using OUR configurable thresholds (not UpGuard's hardcoded ones)
     * 3. Store the score in the history table (auditors love paper trails)
     * 4. Update the vendor's current score on their main record
     *
     * Returns the full score data array or null if something went sideways.
     */
    public function scoreVendor(int $vendorOnboardingId, string $domain, ?string $vendorName = null, string $sourceTable = 'vendor_onboarding_requests'): ?array
    {
        if (!$this->isAvailable()) {
            return null;
        }

        // Check if vendor domains feature is enabled
        $fetchDomains = $this->isVendorDomainsEnabled();

        // Phone home to UpGuard and get the score
        $scoreData = $this->upguard->scoreVendor($domain, $vendorName, $fetchDomains);

        if (!$scoreData) {
            return null;
        }

        // UpGuardClient uses hardcoded grade thresholds, but we want to use
        // our admin-configurable thresholds. So we override the grade here.
        $scoreData['grade'] = $this->calculateGrade((int)$scoreData['score']);

        // Update the vendor's live score FIRST, then save history.
        // This ensures the current score is always set even if risk detail
        // storage fails (e.g. oversized risk_host values from UpGuard).
        $this->updateCurrentScore($vendorOnboardingId, $scoreData['score'], $sourceTable);

        // Only store history/risks for vendor_onboarding_requests (shadow_saas
        // entries don't have corresponding FK rows in history tables)
        if ($sourceTable === 'vendor_onboarding_requests') {
            $this->storeScore($vendorOnboardingId, $domain, $scoreData);
        }

        return $scoreData;
    }

    /**
     * Stuffs a score record into the vendor_srs_scores history table.
     * Also stores individual risk findings in vendor_srs_risks if we got 'em.
     * This gives us a full audit trail of how a vendor's security posture
     * has changed over time -- great for trend charts and "told you so" moments.
     */
    private function storeScore(int $vendorOnboardingId, string $domain, array $scoreData): void
    {
        $insertData = [
            'vendor_onboarding_id' => $vendorOnboardingId,
            'vendor_domain' => $domain,
            'score' => $scoreData['score'],
            'score_grade' => $scoreData['grade'],
            'source' => SrsRatingProviders::active($this->db),
            'max_score' => $this->getUpguardMaxScore(),
            'category_scores' => !empty($scoreData['category_scores']) ? json_encode($scoreData['category_scores']) : null,
            'critical_risks' => $scoreData['critical_risks'] ?? 0,
            'high_risks' => $scoreData['high_risks'],
            'medium_risks' => $scoreData['medium_risks'],
            'low_risks' => $scoreData['low_risks'],
            'info_risks' => $scoreData['info_risks'],
            'was_already_monitored' => $scoreData['was_already_monitored'] ? 1 : 0,
            'scored_at' => date('Y-m-d H:i:s')
        ];

        $scoreId = $this->db->insert('vendor_srs_scores', $insertData);

        // If we got detailed risk findings from UpGuard, store those too.
        // Each risk gets its own row so we can query/filter/sort them later.
        // Individual risk insertions are wrapped in try-catch so a single
        // oversized field (e.g. risk_host > column limit) doesn't prevent
        // the rest of the risks from being stored.
        if (!empty($scoreData['risk_details']) && $scoreId) {
            foreach ($scoreData['risk_details'] as $risk) {
                try {
                    $riskRow = [
                        'srs_score_id' => $scoreId,
                        'risk_id' => $risk['risk_id'],
                        'risk_name' => $risk['risk_name'],
                        'risk_category' => $risk['risk_category'],
                        'severity' => $risk['severity'],
                        'description' => $risk['description'],
                        'first_seen' => $risk['first_seen']
                    ];
                    if (!empty($risk['risk_host'])) {
                        $riskRow['risk_host'] = $risk['risk_host'];
                    }
                    $this->db->insert('vendor_srs_risks', $riskRow);
                } catch (\Exception $e) {
                    error_log("SRS risk insert failed for score {$scoreId}, risk {$risk['risk_id']}: " . $e->getMessage());
                }
            }
        }

        // Store vendor subdomain scores if present (upsert pattern)
        if (!empty($scoreData['vendor_domains'])) {
            $this->storeVendorSubdomains($vendorOnboardingId, $domain, $scoreData['vendor_domains']);
        }

        // Clean up old scores beyond retention limit (risks cascade-delete)
        $this->cleanupOldScores($vendorOnboardingId);
    }

    /**
     * Upserts vendor subdomain score rows.
     * Uses INSERT ... ON DUPLICATE KEY UPDATE so rescoring updates existing rows.
     */
    private function storeVendorSubdomains(int $vendorOnboardingId, string $vendorDomain, array $domains): void
    {
        foreach ($domains as $d) {
            $subdomain = $d['hostname'] ?? '';
            if (empty($subdomain)) {
                continue;
            }

            $score = isset($d['score']) ? (int)$d['score'] : null;
            $grade = $score !== null ? UpGuardClient::scoreToGrade($score) : null;
            $isActive = !empty($d['active']) ? 1 : 0;

            $scannedAt = null;
            if (!empty($d['scanned_at'])) {
                try {
                    $dt = new DateTime($d['scanned_at']);
                    $scannedAt = $dt->format('Y-m-d H:i:s');
                } catch (Exception $e) {
                    $scannedAt = null;
                }
            }

            $this->db->query(
                "INSERT INTO vendor_subdomain_scores
                    (vendor_onboarding_id, vendor_domain, subdomain, score, score_grade, is_active, last_scanned)
                 VALUES (:vid, :vd, :sub, :score, :grade, :active, :scanned)
                 ON DUPLICATE KEY UPDATE
                    score = VALUES(score),
                    score_grade = VALUES(score_grade),
                    is_active = VALUES(is_active),
                    last_scanned = VALUES(last_scanned),
                    vendor_domain = VALUES(vendor_domain)",
                [
                    ':vid' => $vendorOnboardingId,
                    ':vd' => $vendorDomain,
                    ':sub' => $subdomain,
                    ':score' => $score,
                    ':grade' => $grade,
                    ':active' => $isActive,
                    ':scanned' => $scannedAt
                ]
            );
        }
    }
}
