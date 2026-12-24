<?php
// SRSService: Score cleanup, current score, history, risks, tier intervals, rescoring due and runs, and the trend. A
// trait of SRSService: methods only; its constants and properties stay on the class.

trait SRSServiceHistory
{
    private function cleanupOldScores(int $vendorOnboardingId): void
    {
        try {
            $cutoff = $this->db->fetchOne(
                'SELECT id FROM vendor_srs_scores
                 WHERE vendor_onboarding_id = :vid
                 ORDER BY scored_at DESC
                 LIMIT 1 OFFSET ' . self::SCORE_RETENTION_LIMIT,
                [':vid' => $vendorOnboardingId]
            );

            if (!empty($cutoff['id'])) {
                $this->db->delete(
                    'vendor_srs_scores',
                    'vendor_onboarding_id = :vid AND id <= :cutoff_id',
                    [':vid' => $vendorOnboardingId, ':cutoff_id' => $cutoff['id']]
                );
            }
        } catch (Exception $e) {
            error_log('SRS score cleanup error: ' . $e->getMessage());
        }
    }

    /**
     * Stamps the vendor's main record with their latest score and timestamp.
     * This is the "at a glance" score you see on the vendor list page.
     */
    private function updateCurrentScore(int $vendorOnboardingId, int $score, string $tableName = 'vendor_onboarding_requests'): void
    {
        $this->db->update(
            $tableName,
            [
                'current_srs_score' => $score,
                'last_srs_score_at' => date('Y-m-d H:i:s')
            ],
            'id = :id',
            [':id' => $vendorOnboardingId]
        );
    }

    /**
     * SQL condition: the vendor (id column $idColumn) still has an outside rating. A rating that was removed because its
     * source is switched off keeps its rows for the compliance report, but no page, report or calculation reads them.
     */
    public static function liveScoreSql(string $idColumn): string
    {
        return "EXISTS (SELECT 1 FROM vendor_onboarding_requests live WHERE live.id = {$idColumn} AND live.current_srs_score IS NOT NULL)";
    }

    /** SQL condition: the score came from the active rating source (one source's scale says nothing about another's). */
    private function sameSourceSql(): string
    {
        return "(source IS NULL OR source = '" . SrsRatingProviders::active($this->db) . "')";
    }

    /**
     * Called once a vendor has a new score from another source: removes its outside rating when that source is switched
     * off, since nothing would ever refresh it. A source that is on but failing keeps its last rating. True if removed.
     */
    public static function removeSwitchedOffScore(Database $db, int $vendorId, string $tableName = 'vendor_onboarding_requests'): bool
    {
        if (!in_array($tableName, ['vendor_onboarding_requests', 'shadow_saas'], true)) return false;
        $source = SrsRatingProviders::active($db);
        $on = $db->fetchOne('SELECT config_value FROM app_config WHERE config_key = :k', [':k' => $source . '_enabled']);
        if (($on['config_value'] ?? '0') === '1') return false;
        $row = $db->fetchOne("SELECT current_srs_score FROM {$tableName} WHERE id = :id AND current_srs_score IS NOT NULL", [':id' => $vendorId]);
        if (!$row) return false;
        $db->query("UPDATE {$tableName} SET current_srs_score = NULL WHERE id = :id", [':id' => $vendorId]);
        Auth::recordEvent(null, 'srs_score_removed', $tableName, $vendorId, ['score' => (int)$row['current_srs_score'], 'reason' => $source . ' is switched off']);
        return true;
    }

    /**
     * Pull score history for a vendor -- newest first.
     * Default limit is 30 records, which is plenty for a chart
     * or a "look how much they've improved" executive summary.
     */
    public function getScoreHistory(int $vendorOnboardingId, int $limit = 30): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM vendor_srs_scores
             WHERE vendor_onboarding_id = :id AND ' . self::liveScoreSql('vendor_onboarding_id') . ' AND ' . $this->sameSourceSql() . '
             ORDER BY scored_at DESC
             LIMIT ' . intval($limit),
            [':id' => $vendorOnboardingId]
        );
    }

    /**
     * Get the most recent score for a vendor.
     * Returns null if they've never been scored (new vendor? lazy admin? who knows).
     */
    public function getLatestScore(int $vendorOnboardingId): ?array
    {
        $result = $this->db->fetchOne(
            'SELECT * FROM vendor_srs_scores
             WHERE vendor_onboarding_id = :id AND ' . self::liveScoreSql('vendor_onboarding_id') . ' AND ' . $this->sameSourceSql() . '
             ORDER BY scored_at DESC
             LIMIT 1',
            [':id' => $vendorOnboardingId]
        );

        return $result ?: null;
    }

    /**
     * Get all risk findings for a specific score record.
     * Sorted by severity because you want to see the "critical" stuff first,
     * not buried under 47 "informational" findings about missing DNS TXT records.
     */
    public function getRisksForScore(int $scoreId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM vendor_srs_risks
             WHERE srs_score_id = :id
             ORDER BY
                CASE severity
                    WHEN \'critical\' THEN 1
                    WHEN \'high\' THEN 2
                    WHEN \'medium\' THEN 3
                    WHEN \'low\' THEN 4
                    ELSE 5
                END,
                risk_name',
            [':id' => $scoreId]
        );
    }

    /**
     * Converts tier-based day intervals to seconds.
     * Because PHP's time functions think in seconds, not days,
     * and multiplying by 86400 in twelve different places is a code smell.
     */
    public function getTierIntervalSeconds(string $tier): int
    {
        $config = $this->loadScoringConfig();

        // Match the tier to its configured interval (in days)
        $days = match ($tier) {
            '1' => $config['tier1_days'] ?? self::DEFAULT_TIER_DAYS['1'],
            '2' => $config['tier2_days'] ?? self::DEFAULT_TIER_DAYS['2'],
            '3' => $config['tier3_days'] ?? self::DEFAULT_TIER_DAYS['3'],
            default => $config['tier2_days'] ?? self::DEFAULT_TIER_DAYS['2'] // Unknown tier? Treat 'em like Tier 2.
        };

        // days * hours * minutes * seconds -- the universal "convert days to seconds" dance
        return $days * 24 * 60 * 60;
    }

    /** SQL: the newest date the vendor was scored on, by the outside provider or by the built-in scanner. */
    public static function lastScoredSql(string $alias = ''): string
    {
        $p = $alias !== '' ? $alias . '.' : '';
        return "GREATEST(COALESCE({$p}last_srs_score_at, {$p}last_shodan_score_at), "
             . "COALESCE({$p}last_shodan_score_at, {$p}last_srs_score_at))";
    }

    /** The same date from a vendor row, null when nothing has scored it. */
    public static function lastScoredAt(array $vendor): ?string
    {
        return max($vendor['last_srs_score_at'] ?? '', $vendor['last_shodan_score_at'] ?? '') ?: null;
    }

    /**
     * SQL: the date the rescore schedule counts from. With an outside provider switched on it is that provider's own
     * date (a scan in between must not postpone its score); without one it is the newest score of any source.
     */
    public function rescoreFromSql(string $alias = ''): string
    {
        return $this->isAvailable() ? ($alias !== '' ? $alias . '.' : '') . 'last_srs_score_at' : self::lastScoredSql($alias);
    }

    /**
     * Decides if a vendor is due for a rescore based on their tier schedule.
     *
     * Rules of engagement:
     * - No tier assigned? Not our problem. (returns false)
     * - No domain? Can't score what doesn't exist. (returns false)
     * - Never been scored? Definitely needs scoring. (returns true)
     * - Last scored beyond the tier interval? Time for a checkup. (returns true)
     */
    public function needsRescore(array $vendor): bool
    {
        // No tier = not enrolled in the rescoring program
        if (empty($vendor['vendor_tier'])) {
            return false;
        }

        // No domain = nothing to point UpGuard at
        if (empty($vendor['vendor_domain'])) {
            return false;
        }

        // Never been scored? That's a yes from me, dawg.
        $from = $this->isAvailable() ? ($vendor['last_srs_score_at'] ?? null) : self::lastScoredAt($vendor);
        if (empty($from)) {
            return true;
        }

        // Check if enough time has passed since the last score
        $lastScored = strtotime($from);
        $interval = $this->getTierIntervalSeconds($vendor['vendor_tier']);

        return (time() - $lastScored) >= $interval;
    }

    /**
     * Queries all vendors that have tiers and domains, then filters to those
     * that actually need rescoring. Results are sorted so never-scored vendors
     * bubble to the top (NULL last_srs_score_at first), followed by the stalest scores.
     *
     * Limit defaults to 50 because we don't want to fire off 500 API calls
     * to UpGuard in one go -- that's how you get rate limited and sad.
     */
    public function getVendorsNeedingRescore(int $limit = 50): array
    {
        // Resolve the per-tier rescore intervals (admin-configurable, days).
        $config = $this->loadScoringConfig();
        $t1 = (int)($config['tier1_days'] ?? self::DEFAULT_TIER_DAYS['1']);
        $t2 = (int)($config['tier2_days'] ?? self::DEFAULT_TIER_DAYS['2']);
        $t3 = (int)($config['tier3_days'] ?? self::DEFAULT_TIER_DAYS['3']);

        // Only pull vendors that are ACTUALLY due for a rescore, deciding
        // due-ness in SQL *before* the LIMIT is applied.
        //
        // This ordering matters a great deal. The previous version fetched a
        // tier-ordered page of candidates and only checked due-ness afterward
        // in PHP. On a large tenant that quietly starved the lower tiers: a
        // batch could fill up entirely with not-yet-due Tier 1 vendors (they
        // sort first purely by tier), every one of them then gets filtered out
        // as "not due," and the genuinely-overdue Tier 2 / Tier 3 vendors --
        // which sort *after* every Tier 1 row -- are never fetched at all. The
        // result is a handful of correctly-tiered, active vendors stuck on
        // "Needs Rescore" forever while the cron reports "nothing to do."
        // Filtering in SQL means the LIMIT can only ever select vendors that
        // are truly due, so lower tiers can no longer be crowded out.
        // $t1/$t2/$t3 are cast to int above, so they are safe to interpolate.
        $from = $this->rescoreFromSql();
        $vendors = $this->db->fetchAll(
            "SELECT * FROM vendor_onboarding_requests
             WHERE vendor_tier IS NOT NULL
               AND vendor_domain IS NOT NULL
               AND vendor_domain != ''
               AND status NOT IN ('inactive', 'rejected')
               AND (
                   {$from} IS NULL
                   OR {$from} < DATE_SUB(NOW(), INTERVAL
                       CASE vendor_tier
                           WHEN '1' THEN {$t1}
                           WHEN '2' THEN {$t2}
                           WHEN '3' THEN {$t3}
                           ELSE {$t2}
                       END DAY)
               )
             ORDER BY vendor_tier ASC, {$from} IS NULL DESC, {$from} ASC
             LIMIT " . intval($limit)
        );

        // Defense in depth: re-run the same tier check in PHP so any drift
        // between the SQL interval math and needsRescore() can only ever
        // REMOVE rows, never add ones that aren't genuinely due.
        return array_values(array_filter($vendors, function ($vendor) {
            return $this->needsRescore($vendor);
        }));
    }

    /**
     * The cron job's best friend -- processes a batch of vendors that need rescoring.
     *
     * Loops through vendors, scores each one, and keeps a running tally of
     * successes and failures. Has a 0.5 second delay between API calls
     * because UpGuard's rate limiter is not something you want to anger.
     *
     * Returns a nice summary array: how many processed, succeeded, failed,
     * and what went wrong (for the error-curious among us).
     */
    public function runScheduledRescoring(int $batchSize = 10): array
    {
        $results = [
            'processed' => 0,
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];

        // Can't do much if UpGuard isn't configured
        if (!$this->isAvailable()) {
            $results['errors'][] = 'SRS integration is not configured';
            return $results;
        }

        $vendors = $this->getVendorsNeedingRescore($batchSize);

        foreach ($vendors as $vendor) {
            $results['processed']++;

            try {
                $score = $this->scoreVendor(
                    $vendor['id'],
                    $vendor['vendor_domain'],
                    $vendor['vendor_name']
                );

                if ($score) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                    $results['errors'][] = "Failed to score {$vendor['vendor_domain']}: " . $this->getLastError();
                }
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Error scoring {$vendor['vendor_domain']}: " . $e->getMessage();
            }

            // Be nice to UpGuard's API -- half a second nap between calls.
            // Nobody likes the guy who hammers the API 100 times per second.
            usleep(500000); // 0.5 second delay
        }

        return $results;
    }

    /**
     * Pulls score trend data formatted nicely for chart libraries (Chart.js, etc).
     * Defaults to 90 days of history -- enough to see trends without drowning in data.
     * Returns an array of date/score/grade objects, sorted oldest-first for charting.
     */
    public function getScoreTrend(int $vendorOnboardingId, int $days = 90): array
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        $scores = $this->db->fetchAll(
            'SELECT score, score_grade, scored_at
             FROM vendor_srs_scores
             WHERE vendor_onboarding_id = :id AND ' . self::liveScoreSql('vendor_onboarding_id') . ' AND ' . $this->sameSourceSql() . '
               AND scored_at >= :start_date
             ORDER BY scored_at ASC',
            [':id' => $vendorOnboardingId, ':start_date' => $startDate]
        );

        // Reshape into clean chart-friendly objects
        return array_map(function ($row) {
            return [
                'date' => date('Y-m-d', strtotime($row['scored_at'])),
                'score' => (int)$row['score'],
                'grade' => $row['score_grade']
            ];
        }, $scores);
    }
}
