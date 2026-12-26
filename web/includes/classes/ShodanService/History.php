<?php
// ShodanService: Score cleanup, current score, history, findings, trend, recalculation and grades. A trait of
// ShodanService: methods only; its constants and properties stay on the class.

trait ShodanServiceHistory
{
    private function cleanupOldScores(int $vendorOnboardingId): void
    {
        try {
            // Find the ID cutoff: the Nth most recent score for this vendor
            $cutoff = $this->db->fetchOne(
                'SELECT id FROM vendor_shodan_scores
                 WHERE vendor_onboarding_id = :vid
                 ORDER BY scored_at DESC
                 LIMIT 1 OFFSET ' . self::SCORE_RETENTION_LIMIT,
                [':vid' => $vendorOnboardingId]
            );

            if (!empty($cutoff['id'])) {
                // Delete all scores older than the cutoff (findings cascade-delete)
                $this->db->delete(
                    'vendor_shodan_scores',
                    'vendor_onboarding_id = :vid AND id <= :cutoff_id',
                    [':vid' => $vendorOnboardingId, ':cutoff_id' => $cutoff['id']]
                );
            }
        } catch (Exception $e) {
            error_log('Shodan score cleanup error: ' . $e->getMessage());
        }
    }

    /**
     * Updates the vendor's current Shodan score on their main record.
     */
    private function updateCurrentScore(int $vendorOnboardingId, ?int $score, string $tableName = 'vendor_onboarding_requests'): void
    {
        $this->db->update(
            $tableName,
            [
                'current_shodan_score' => $score,
                'last_shodan_score_at' => date('Y-m-d H:i:s')
            ],
            'id = :id',
            [':id' => $vendorOnboardingId]
        );
    }

    /**
     * Pull score history for a vendor, newest first.
     */
    public function getScoreHistory(int $vendorOnboardingId, int $limit = 10): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM vendor_shodan_scores
             WHERE vendor_onboarding_id = :id
             ORDER BY scored_at DESC, id DESC
             LIMIT ' . intval($limit),
            [':id' => $vendorOnboardingId]
        );
    }

    /**
     * Get the most recent Shodan score for a vendor.
     */
    public function getLatestScore(int $vendorOnboardingId): ?array
    {
        $result = $this->db->fetchOne(
            'SELECT * FROM vendor_shodan_scores
             WHERE vendor_onboarding_id = :id
             ORDER BY scored_at DESC, id DESC
             LIMIT 1',
            [':id' => $vendorOnboardingId]
        );

        return $result ?: null;
    }

    /**
     * The findings of a score as pages and reports show them: a CVE waived for the vendor is left out.
     */
    public function getFindingsForScore(int $scoreId): array
    {
        $rows = $this->storedFindings($scoreId);
        $waived = $this->waivedCvesForScore($scoreId);
        if (!$waived) return $rows;
        return array_values(array_filter($rows, fn($f) => !isset($waived[$f['cve_id'] ?? ''])
            && !(($f['category'] ?? '') === 'vuln_exposure' && isset($waived[$f['service_name'] ?? '']))));
    }

    /**
     * Every stored finding of a score record, waived or not.
     * Sorted: category signals first (grouped by category), then vulns, ports, services.
     */
    private function storedFindings(int $scoreId): array
    {
        // Use enhanced ordering if migrate_06 columns exist
        if ($this->hasEnhancedColumns()) {
            return $this->db->fetchAll(
                'SELECT * FROM vendor_shodan_findings
                 WHERE shodan_score_id = :id
                 ORDER BY
                    CASE finding_type
                        WHEN \'tls_crypto\' THEN 1
                        WHEN \'network_security\' THEN 2
                        WHEN \'app_hardening\' THEN 3
                        WHEN \'email_security\' THEN 4
                        WHEN \'positive_signal\' THEN 5
                        WHEN \'negative_signal\' THEN 6
                        WHEN \'vulnerability\' THEN 7
                        WHEN \'open_port\' THEN 8
                        WHEN \'service\' THEN 9
                        ELSE 10
                    END,
                    signal_type ASC,
                    cvss_score DESC,
                    port ASC',
                [':id' => $scoreId]
            );
        }

        // Pre-migration fallback ordering
        return $this->db->fetchAll(
            'SELECT * FROM vendor_shodan_findings
             WHERE shodan_score_id = :id
             ORDER BY
                CASE finding_type
                    WHEN \'vulnerability\' THEN 1
                    WHEN \'open_port\' THEN 2
                    WHEN \'service\' THEN 3
                END,
                cvss_score DESC,
                port ASC',
            [':id' => $scoreId]
        );
    }

    /**
     * Get score trend data for charting. Oldest first for proper chart rendering.
     */
    public function getScoreTrend(int $vendorOnboardingId, int $days = 90): array
    {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));

        $scores = $this->db->fetchAll(
            'SELECT score, score_grade, scored_at
             FROM vendor_shodan_scores
             WHERE vendor_onboarding_id = :id AND (coverage IS NULL OR coverage >= ' . ShodanClient::MIN_COVERAGE . ')
               AND scored_at >= :start_date
             ORDER BY scored_at ASC',
            [':id' => $vendorOnboardingId, ':start_date' => $startDate]
        );

        return array_map(function ($row) {
            return [
                'date' => date('Y-m-d', strtotime($row['scored_at'])),
                'score' => (int)$row['score'],
                'grade' => $row['score_grade']
            ];
        }, $scores);
    }

    /**
     * Recalculate the Shodan score from stored DB findings after a waiver change.
     * This avoids a full API rescan — it reads the existing findings from the
     * database, applies current waivers, recomputes category/overall scores,
     * and updates the score record in place.
     */
    public function recalculateScoreFromFindings(int $vendorOnboardingId): bool
    {
        $latestScore = $this->getLatestScore($vendorOnboardingId);
        if (!$latestScore) {
            return false;
        }

        $scoreId = (int)$latestScore['id'];
        $findings = $this->storedFindings($scoreId);
        if (empty($findings)) {
            return false;
        }

        $waivers = $this->getWaiversForVendor($vendorOnboardingId);

        // Build signal waiver lookup: signal_name:subdomain => true
        $waiverLookup = [];
        foreach ($waivers as $w) {
            $waiverLookup[$w['signal_name'] . ':' . $w['subdomain']] = true;
        }

        // Build CVE waiver lookup
        $cveWaiverLookup = [];
        if ($this->hasCveWaiversTable()) {
            $cveWaivers = $this->getCveWaiversForVendor($vendorOnboardingId);
            foreach ($cveWaivers as $cw) {
                $cveWaiverLookup[$cw['cve_id']] = true;
            }
        }

        // Walk findings, collect non-waived points per category
        $categoryPoints = [];
        $positiveCount = 0;
        $negativeCount = 0;

        // Build a findings array compatible with computeWeightedScore/computeTrafficLight
        $findingsForCompute = [];

        foreach ($findings as $f) {
            $signal = $f['service_name'] ?? '';
            $subdomain = $f['subdomain'] ?? '';
            $type = $f['signal_type'] ?? '';
            $category = $f['category'] ?? '';
            $points = (int)($f['points'] ?? 0);

            // Count signals only, as a scan does. Port, service and CVE rows describe the same facts and may carry
            // a type and a category of their own.
            if (empty($category) || empty($type) || in_array($f['finding_type'] ?? '', ['open_port', 'service', 'vulnerability'], true)) {
                continue;
            }

            // Check both signal waivers and CVE waivers
            $isWaived = (!empty($signal) && !empty($subdomain) && isset($waiverLookup[$signal . ':' . $subdomain]))
                || (!empty($signal) && isset($cveWaiverLookup[$signal]));

            // Build finding entry for computeWeightedScore/computeTrafficLight
            $computeFinding = [
                'signal' => $signal,
                'subdomain' => $subdomain,
                'type' => $type,
                'category' => $category,
                'points' => $points,
                'waived' => $isWaived,
            ];
            $findingsForCompute[] = $computeFinding;

            if (!$isWaived) {
                $categoryPoints[$category][] = $points;
                if ($type === 'positive') {
                    $positiveCount++;
                } elseif ($type === 'negative') {
                    $negativeCount++;
                }
            }
        }

        // Count remaining (non-waived) vulnerability findings for vuln_exposure bonus
        $remainingVulnCount = 0;
        foreach ($findings as $f) {
            if (($f['finding_type'] ?? '') !== 'vulnerability') continue;
            $cveId = $f['cve_id'] ?? '';
            if (!empty($cveId) && isset($cveWaiverLookup[$cveId])) continue;
            $signal = $f['service_name'] ?? '';
            $subdomain = $f['subdomain'] ?? '';
            if (!empty($signal) && !empty($subdomain) && isset($waiverLookup[$signal . ':' . $subdomain])) continue;
            $remainingVulnCount++;
        }

        // Recompute category scores from non-waived findings (baseline 50, clamp 0-100)
        $allCategories = ['tls_crypto', 'network_security', 'app_hardening', 'vuln_exposure', 'email_security'];
        $categoryScores = [];

        foreach ($allCategories as $cat) {
            if (isset($categoryPoints[$cat])) {
                $score = 50;
                foreach ($categoryPoints[$cat] as $p) {
                    $score += $p;
                }
                $categoryScores[$cat] = max(0, min(100, $score));
            } else {
                // Check if this category had any findings (all waived) → baseline + bonuses
                $hadFindings = false;
                foreach ($findingsForCompute as $cf) {
                    if ($cf['category'] === $cat) {
                        $hadFindings = true;
                        break;
                    }
                }
                if ($hadFindings) {
                    $score = 50;
                    // For vuln_exposure with 0 remaining vulns, add the no_cves bonus
                    if ($cat === 'vuln_exposure' && $remainingVulnCount === 0) {
                        $score += $this->shodan->getSignalPoints('vuln_exposure', 'no_cves');
                    }
                    $categoryScores[$cat] = max(0, min(100, $score));
                }
            }
        }

        // Fall back to stored category scores for categories with no findings at all
        $storedCategoryScores = !empty($latestScore['category_scores'])
            ? json_decode($latestScore['category_scores'], true)
            : [];
        foreach ($allCategories as $cat) {
            if (!isset($categoryScores[$cat]) && isset($storedCategoryScores[$cat])) {
                $categoryScores[$cat] = (int)$storedCategoryScores[$cat];
            }
        }

        // Recount vulnerability findings excluding CVE-waived ones
        $vulnCount = 0;
        $criticalVulns = 0;
        $highVulns = 0;
        $mediumVulns = 0;
        $lowVulns = 0;
        foreach ($findings as $f) {
            if (($f['finding_type'] ?? '') !== 'vulnerability') continue;
            $cveId = $f['cve_id'] ?? '';
            if (!empty($cveId) && isset($cveWaiverLookup[$cveId])) continue;
            $vulnCount++;
            $sev = strtolower($f['severity'] ?? 'unknown');
            if ($sev === 'critical') $criticalVulns++;
            elseif ($sev === 'high') $highVulns++;
            elseif ($sev === 'medium') $mediumVulns++;
            elseif ($sev === 'low') $lowVulns++;
        }

        // Recompute weighted final score and traffic light
        $newScore = $this->shodan->computeWeightedScore($categoryScores, $findingsForCompute, array_filter(explode(',', (string)($latestScore['not_applicable'] ?? ''))));
        $coverage = isset($latestScore['coverage']) ? (int)$latestScore['coverage'] : null;
        $trafficLight = $this->shodan->computeTrafficLight($findingsForCompute, $criticalVulns, $coverage);
        $grade = $this->gradeOf(['score' => $newScore, 'coverage' => $coverage]);

        // Update the score record in place
        try {
            $updateData = [
                'score' => $newScore,
                'score_grade' => $grade,
                'positive_count' => $positiveCount,
                'negative_count' => $negativeCount,
                'vuln_count' => $vulnCount,
                'critical_vulns' => $criticalVulns,
                'high_vulns' => $highVulns,
                'medium_vulns' => $mediumVulns,
                'low_vulns' => $lowVulns,
            ];

            // Nothing that counts toward the score changed (a CVE that is listed but carries no points): keep the
            // score, grade and categories exactly as the scan stored them. The light follows the open critical ones.
            $signalsChanged = !$this->hasEnhancedColumns() || $positiveCount !== (int)($latestScore['positive_count'] ?? -1)
                || $negativeCount !== (int)($latestScore['negative_count'] ?? -1);
            if (!$signalsChanged) {
                unset($updateData['score'], $updateData['score_grade']);
                $updateData['traffic_light'] = ShodanClient::trafficLightFor($positiveCount, $negativeCount, $criticalVulns, $coverage);
                $newScore = (int)$latestScore['score'];
            } elseif ($this->hasEnhancedColumns()) {
                $updateData['category_scores'] = json_encode($categoryScores);
                $updateData['traffic_light'] = $trafficLight;
            }

            if (isset($updateData['traffic_light'])) $updateData['traffic_light'] = $this->criticalDomainLight($updateData['traffic_light'], $vendorOnboardingId, $latestScore);

            $this->db->update(
                'vendor_shodan_scores',
                $updateData,
                'id = :id',
                [':id' => $scoreId]
            );

            $this->updateCurrentScore($vendorOnboardingId, $grade === null ? null : $newScore);
            return true;
        } catch (Exception $e) {
            error_log('ShodanService: Failed to recalculate score from findings: ' . $e->getMessage());
            return false;
        }
    }

    /** The grade of a stored or fresh scan. Null when too little was checked for one; a scan from before that was recorded has one. */
    public function gradeOf(array $row): ?string
    {
        return isset($row['coverage']) && (int)$row['coverage'] < ShodanClient::MIN_COVERAGE ? null : $this->calculateGrade((int)$row['score']);
    }

    /** A fresh result in one line: "96 (A)", or that too little could be checked. */
    public function resultLine(array $row): string
    {
        return ($g = $this->gradeOf($row)) !== null ? $row['score'] . ' (' . $g . ')' : t('vendor-srs-details.not_enough') . ' (' . t('vendor-srs-details.checked_share', (int)$row['coverage']) . ')';
    }

    /**
     * Converts a Shodan score to a letter grade using configurable thresholds.
     * Supports range and percentage modes, just like SRSService.
     */
    public function calculateGrade(int $score): string
    {
        $config = $this->loadScoringConfig();

        if ($config['method'] === 'percentage') {
            $maxScore = $config['max_score'] > 0 ? $config['max_score'] : 100;
            $percentage = ($score / $maxScore) * 100;

            if ($percentage >= $config['grade_a_min']) return 'A';
            if ($percentage >= $config['grade_b_min']) return 'B';
            if ($percentage >= $config['grade_c_min']) return 'C';
            if ($percentage >= $config['grade_d_min']) return 'D';
            return 'F';
        }

        if ($score >= $config['grade_a_min']) return 'A';
        if ($score >= $config['grade_b_min']) return 'B';
        if ($score >= $config['grade_c_min']) return 'C';
        if ($score >= $config['grade_d_min']) return 'D';
        return 'F';
    }
}
