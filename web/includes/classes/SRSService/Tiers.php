<?php
// SRSService: Connection test, grades, combined and custom scores, tier names and intervals, vendor data and
// subdomains. A trait of SRSService: methods only; its constants and properties stay on the class.

trait SRSServiceTiers
{
    /**
     * Pings UpGuard to make sure the API key works and we can reach them.
     * Used by the admin settings page "Test Connection" button.
     */
    public function testConnection(): array
    {
        return $this->upguard->testConnection();
    }

    /**
     * Converts a raw numeric score to a letter grade (A through F).
     * Supports two modes:
     * - 'range' (default): compares score directly against threshold values
     * - 'percentage': converts score to a percentage of max_score first
     *
     * The thresholds are pulled from the configurable scoring config,
     * so admins can be as generous or ruthless with grading as they want.
     */
    public function calculateGrade(int $score): string
    {
        $config = $this->loadScoringConfig();

        // Use percentage grading when either the scoring method OR display mode
        // is set to percentage. This prevents mismatches where the score displays
        // as a percentage but the grade compares against raw thresholds.
        $usePercentage = $config['method'] === 'percentage'
                      || $config['display_mode'] === 'percentage';

        if ($usePercentage) {
            // Percentage mode: normalize the score against the max, then grade it
            // Use floor() so the grade matches the displayed (floored) percentage
            $maxScore = $config['max_score'] > 0 ? $config['max_score'] : 950;
            $percentage = floor(($score / $maxScore) * 100);

            if ($percentage >= $config['grade_a_min']) return 'A';
            if ($percentage >= $config['grade_b_min']) return 'B';
            if ($percentage >= $config['grade_c_min']) return 'C';
            if ($percentage >= $config['grade_d_min']) return 'D';
            return 'F';
        }

        // Range mode: just compare the raw score against the thresholds directly
        if ($score >= $config['grade_a_min']) return 'A';
        if ($score >= $config['grade_b_min']) return 'B';
        if ($score >= $config['grade_c_min']) return 'C';
        if ($score >= $config['grade_d_min']) return 'D';
        return 'F';  // Anything below grade_d_min is a big ol' F
    }

    /**
     * Computes a combined security score from all available sources (UpGuard, Shodan, Custom).
     * Each source is normalized to 0-100%, then averaged. Null/zero scores are excluded.
     *
     * @param array $vendor Row from vendor_onboarding_requests with score columns
     * @return array ['score' => int|null, 'grade' => string|null, 'source_count' => int]
     */
    public function getCombinedScore(array $vendor): array
    {
        $config = $this->loadScoringConfig();
        $maxScore = $config['max_score'] > 0 ? $config['max_score'] : 950;

        $percents = [];

        // UpGuard: normalize raw 0-950 (or whatever max) to 0-100
        if (!empty($vendor['current_srs_score']) && (int)$vendor['current_srs_score'] > 0) {
            $percents[] = ((int)$vendor['current_srs_score'] / $maxScore) * 100;
        }

        // Shodan: already 0-100
        if (!empty($vendor['current_shodan_score']) && (int)$vendor['current_shodan_score'] > 0) {
            $percents[] = (int)$vendor['current_shodan_score'];
        }

        // Custom: already 1-100
        if (!empty($vendor['custom_score']) && (int)$vendor['custom_score'] > 0) {
            $percents[] = (int)$vendor['custom_score'];
        }

        if (empty($percents)) {
            return ['score' => null, 'grade' => null, 'source_count' => 0];
        }

        $combined = (int)round(array_sum($percents) / count($percents));

        // Grade using admin-configured percentage thresholds
        $aMin = (int)($config['grade_a_min'] ?? 90);
        $bMin = (int)($config['grade_b_min'] ?? 80);
        $cMin = (int)($config['grade_c_min'] ?? 70);
        $dMin = (int)($config['grade_d_min'] ?? 60);

        if ($combined >= $aMin) $grade = 'A';
        elseif ($combined >= $bMin) $grade = 'B';
        elseif ($combined >= $cMin) $grade = 'C';
        elseif ($combined >= $dMin) $grade = 'D';
        else $grade = 'F';

        return ['score' => $combined, 'grade' => $grade, 'source_count' => count($percents)];
    }

    /**
     * The UpGuard maximum getCombinedScore() divides by (configured max_score,
     * 950 when unset or not positive).
     */
    public function getUpguardMaxScore(): int
    {
        $config = $this->loadScoringConfig();
        return $config['max_score'] > 0 ? (int)$config['max_score'] : 950;
    }

    /**
     * Set (1-100) or clear (null) a vendor's custom score and record the change
     * in vendor_custom_score_history in the same transaction. A save that does
     * not change the value writes no history row.
     *
     * changed_at is stored in UTC (like audit_log.created_at, which the history
     * was backfilled from); the API converts it to the server time zone.
     *
     * @return bool true when the stored value changed
     * @throws InvalidArgumentException for a score outside 1-100
     */
    public function setCustomScore(int $vendorOnboardingId, ?int $score, ?int $changedBy): bool
    {
        if ($score !== null && ($score < 1 || $score > 100)) {
            throw new InvalidArgumentException('Custom score must be between 1 and 100.');
        }
        $ownTxn = !$this->db->inTransaction();
        if ($ownTxn) $this->db->beginTransaction();
        try {
            $row = $this->db->fetchOne('SELECT custom_score FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorOnboardingId]);
            if (!$row) {
                throw new RuntimeException('Vendor not found');
            }
            $old = $row['custom_score'] !== null ? (int)$row['custom_score'] : null;
            if ($old === $score) {
                if ($ownTxn) $this->db->commit();
                return false;
            }
            $this->db->query('UPDATE vendor_onboarding_requests SET custom_score = :s WHERE id = :id',
                [':s' => $score, ':id' => $vendorOnboardingId]);
            $this->db->insert('vendor_custom_score_history', [
                'vendor_onboarding_id' => $vendorOnboardingId,
                'score'                => $score,
                'changed_at'           => gmdate('Y-m-d H:i:s'),
                'changed_by'           => $changedBy ?: null,
            ]);
            if ($ownTxn) $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($ownTxn && $this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Static grade calculation using hardcoded UpGuard defaults.
     * @deprecated Use calculateGrade() instead -- this one doesn't read the config.
     * Kept around for backward compatibility because ripping it out would
     * break who-knows-what in the codebase. Classic legacy code dilemma.
     */
    public static function scoreToGrade(int $score): string
    {
        return UpGuardClient::scoreToGrade($score);
    }

    /**
     * Returns a human-friendly tier label with the configured day interval.
     * e.g., "Tier 1 (30 days)" or "Tier 3 (365 days)".
     * Unknown tiers get labeled "Unassigned" because honesty is the best policy.
     */
    public function getTierDisplayName(string $tier): string
    {
        $config = $this->loadScoringConfig();
        $days = match ($tier) {
            '1' => $config['tier1_days'] ?? 30,
            '2' => $config['tier2_days'] ?? 90,
            '3' => $config['tier3_days'] ?? 365,
            default => null
        };

        if ($days === null) {
            return 'Unassigned';
        }

        return "Tier {$tier} ({$days} days)";
    }

    /**
     * Returns a description of how often a tier gets rescored.
     * e.g., "Rescored every 30 days". Good for tooltips and help text.
     */
    public function getTierIntervalDescription(string $tier): string
    {
        $config = $this->loadScoringConfig();
        $days = match ($tier) {
            '1' => $config['tier1_days'] ?? 30,
            '2' => $config['tier2_days'] ?? 90,
            '3' => $config['tier3_days'] ?? 365,
            default => null
        };

        if ($days === null) {
            return 'No automatic rescoring';
        }

        return "Rescored every {$days} days";
    }

    /**
     * Static tier name using hardcoded "Monthly/Quarterly/Annual" labels.
     * @deprecated Use getTierDisplayName() for configurable intervals.
     * This exists for the same reason your grandma still has a landline.
     */
    public static function getTierName(string $tier): string
    {
        return match ($tier) {
            '1' => 'Tier 1 (Monthly)',
            '2' => 'Tier 2 (Quarterly)',
            '3' => 'Tier 3 (Annual)',
            default => 'Unassigned'
        };
    }

    /**
     * Static tier interval description using hardcoded defaults.
     * @deprecated Use getTierIntervalDescription() for configurable intervals.
     * Another relic of simpler times.
     */
    public static function getTierInterval(string $tier): string
    {
        return match ($tier) {
            '1' => 'Rescored monthly',
            '2' => 'Rescored quarterly',
            '3' => 'Rescored annually',
            default => 'No automatic rescoring'
        };
    }

    /**
     * Fetches the latest SRS data for a vendor identified by domain.
     * This is the "give me everything you know about this domain" method,
     * primarily used to pre-populate FAIR analysis forms so users don't
     * have to manually re-enter risk data we already have.
     *
     * Returns a nicely packaged array with scores, grades, risk counts,
     * and even pre-categorized vulnerability/configuration data strings
     * ready to paste into FAIR form fields. Or null if we've got nothing.
     */
    public function getVendorDataByDomain(string $domain): ?array
    {
        $domain = strtolower(trim($domain));
        if (empty($domain)) {
            return null;
        }

        // Look up the vendor onboarding record for this domain
        $vendor = $this->db->fetchOne(
            'SELECT id, vendor_name, vendor_domain, current_srs_score
             FROM vendor_onboarding_requests
             WHERE LOWER(vendor_domain) = :domain
             ORDER BY last_srs_score_at DESC
             LIMIT 1',
            [':domain' => $domain]
        );

        if (!$vendor) {
            return null; // Never heard of 'em
        }

        // Get their latest score record
        $latestScore = $this->getLatestScore($vendor['id']);
        if (!$latestScore) {
            return null; // We know the vendor but they've never been scored
        }

        // Grab all the risk findings associated with that score
        $risks = $this->getRisksForScore($latestScore['id']);

        // Calculate the grade using our configurable thresholds
        $grade = $this->calculateGrade((int)$latestScore['score']);

        // Now the fun part: categorize risks into "vulnerability" vs "configuration"
        // buckets for the FAIR form. This saves the analyst from manually sorting
        // through 50 risk findings to figure out what goes where.
        $vulnerabilityRisks = [];
        $configurationRisks = [];

        // These UpGuard risk categories map to the "Vulnerability Data" FAIR field
        $vulnCategories = ['vulnerability_management', 'software_patching', 'network_security'];

        // These map to the "Configuration Data" FAIR field
        $configCategories = ['email_sec', 'email_security', 'encryption', 'website_sec', 'website_security', 'dns', 'dns_health', 'ip_reputation', 'ssl', 'tls'];

        foreach ($risks as $risk) {
            // Only pull in Critical and High severity -- no one wants to read 200 "info" findings
            $severity = strtolower($risk['severity'] ?? '');
            if (!in_array($severity, ['critical', 'high'])) {
                continue;
            }

            $category = strtolower($risk['risk_category'] ?? '');
            $riskEntry = sprintf(
                "[%s] %s: %s",
                strtoupper($severity),
                $risk['risk_name'] ?? 'Unknown',
                $risk['description'] ?? ''
            );

            // Sort each risk into the appropriate bucket
            foreach ($vulnCategories as $vulnCat) {
                if (strpos($category, $vulnCat) !== false) {
                    $vulnerabilityRisks[] = $riskEntry;
                    break;
                }
            }

            foreach ($configCategories as $confCat) {
                if (strpos($category, $confCat) !== false) {
                    $configurationRisks[] = $riskEntry;
                    break;
                }
            }
        }

        // Parse category scores JSON if we stored it
        $categoryScores = [];
        if (!empty($latestScore['category_scores'])) {
            $categoryScores = json_decode($latestScore['category_scores'], true) ?: [];
        }

        // Package it all up in a nice tidy array
        return [
            'vendor_id' => $vendor['id'],
            'vendor_name' => $vendor['vendor_name'],
            'vendor_domain' => $vendor['vendor_domain'],
            'score' => (int)$latestScore['score'],
            'grade' => $grade,
            'scored_at' => $latestScore['scored_at'],
            'critical_risks' => (int)($latestScore['critical_risks'] ?? 0),
            'high_risks' => (int)($latestScore['high_risks'] ?? 0),
            'medium_risks' => (int)($latestScore['medium_risks'] ?? 0),
            'low_risks' => (int)($latestScore['low_risks'] ?? 0),
            'category_scores' => $categoryScores,
            'vulnerability_data' => implode("\n\n", $vulnerabilityRisks),
            'configuration_data' => implode("\n\n", $configurationRisks)
        ];
    }

    /**
     * Fetches all vendor subdomain scores for a specific vendor.
     * Ordered by score ascending (worst first) so the riskiest domains bubble up.
     */
    public function getVendorSubdomains(int $vendorOnboardingId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM vendor_subdomain_scores
             WHERE vendor_onboarding_id = :id
             ORDER BY score ASC, subdomain ASC',
            [':id' => $vendorOnboardingId]
        );
    }

    /**
     * Fetches all vendor subdomain scores across all vendors, with optional
     * domain search filter. Used for the dedicated Vendor Domains list page.
     */
    public function getAllVendorSubdomains(?string $searchDomain = null): array
    {
        $sql = 'SELECT r.*, v.vendor_name, v.vendor_domain AS parent_domain, v.id AS vendor_id
                FROM vendor_subdomain_scores r
                JOIN vendor_onboarding_requests v ON v.id = r.vendor_onboarding_id';
        $params = [];

        if (!empty($searchDomain)) {
            $sql .= ' WHERE r.vendor_domain LIKE :search OR r.subdomain LIKE :search2 OR v.vendor_name LIKE :search3';
            $params[':search'] = '%' . $searchDomain . '%';
            $params[':search2'] = '%' . $searchDomain . '%';
            $params[':search3'] = '%' . $searchDomain . '%';
        }

        $sql .= ' ORDER BY r.score ASC, r.subdomain ASC';

        return $this->db->fetchAll($sql, $params);
    }
}
