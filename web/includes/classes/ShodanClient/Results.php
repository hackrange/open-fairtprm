<?php
// ShodanClient: Scoring helpers: weighted score, traffic light, findings and CVSS severity. A trait of ShodanClient:
// methods only; its constants and properties stay on the class.

trait ShodanClientResults
{
    // =========================================================================
    // SCORING HELPERS
    // =========================================================================

    /**
     * Computes weighted final score from category scores.
     * Uses configurable weights (integer percentages that sum to 100).
     */
    public function computeWeightedScore(array $categoryScores, array $findings = [], array $notApplicable = []): int
    {
        $weights = $this->loadCategoryWeights();
        // Only the areas that were looked at count: one without a score is neither good nor bad
        $seen = array_intersect_key($weights, $categoryScores);
        $weighted = 0;
        foreach ($seen as $category => $weight) $weighted += $categoryScores[$category] * $weight;
        $score = array_sum($seen) > 0 ? (int)round($weighted / array_sum($seen)) : 50;

        // Clean posture bonus: if every category >= 70 and no negative findings, add +8
        if (!empty($findings)) {
            $allAbove70 = true;
            foreach (array_diff_key($weights, array_flip($notApplicable)) as $category => $weight) {
                if (($categoryScores[$category] ?? 50) < 70) {
                    $allAbove70 = false;
                    break;
                }
            }
            $hasNegative = false;
            foreach ($findings as $f) {
                if (($f['type'] ?? '') === 'negative' && empty($f['waived'])) {
                    $hasNegative = true;
                    break;
                }
            }
            if ($allAbove70 && !$hasNegative) {
                $score = min(100, $score + 8);
            }
        }

        return $score;
    }

    /** A grade, and a green light, need at least this share of the checks (by weight) to have found something to look at. */
    public const MIN_COVERAGE = 80;

    /** The scores of the areas that were looked at: an area without a single finding, good or bad, says nothing. */
    private function checkedCategories(array $categoryScores, array $findings): array
    {
        return array_intersect_key($categoryScores, array_flip(array_filter(array_column($findings, 'category'))));
    }

    /** How much was checked, in percent of the weights of the areas that apply to the domain. */
    public function coverageOf(array $checkedCategories, array $notApplicable = []): int
    {
        $weights = array_map(fn($w) => max(0, (int)$w), array_diff_key($this->loadCategoryWeights(), array_flip($notApplicable)));
        return array_sum($weights) > 0 ? (int)floor(array_sum(array_intersect_key($weights, $checkedCategories)) * 100 / array_sum($weights)) : 0;
    }

    /**
     * Public wrapper for traffic light computation (used by ShodanService for waiver recomputation).
     */
    public function computeTrafficLight(array $allFindings, int $criticalVulns, ?int $coverage): ?string
    {
        // Filter out waived findings before computing traffic light
        $activeFindings = array_filter($allFindings, fn($f) => empty($f['waived']));
        return $this->determineTrafficLight(array_values($activeFindings), $criticalVulns, $coverage);
    }

    /**
     * Determines risk rating based on the ratio of positive to total signals.
     *
     * Formula: positive / (positive + negative) * 100
     *   >= 80  → green  (Acceptable)
     *   < 50   → red    (Unacceptable)
     *   else   → yellow (Needs Improvement)
     * An open critical vulnerability is never green, and neither is a scan that saw too little (then: no light).
     */
    private function determineTrafficLight(array $allFindings, int $criticalVulns, ?int $coverage): ?string
    {
        $positiveCount = 0;
        $negativeCount = 0;

        foreach ($allFindings as $finding) {
            if (($finding['type'] ?? '') === 'positive') {
                $positiveCount++;
            } elseif (($finding['type'] ?? '') === 'negative') {
                $negativeCount++;
            }
        }

        return self::trafficLightFor($positiveCount, $negativeCount, $criticalVulns, $coverage);
    }

    /**
     * The one rule for the colored dot, from the number of passed and failed checks. Null: not enough was seen for one.
     * $coverage is null for a scan from before it was recorded.
     */
    public static function trafficLightFor(int $positiveCount, int $negativeCount, int $criticalVulns = 0, ?int $coverage = null): ?string
    {
        $total = $positiveCount + $negativeCount;
        $enough = $coverage === null || $coverage >= self::MIN_COVERAGE;

        // No signals at all → default to yellow
        if ($total === 0) {
            return $criticalVulns > 0 || $enough ? 'yellow' : null;
        }

        $ratio = ($positiveCount / $total) * 100;

        if ($ratio >= 80) {
            return $criticalVulns > 0 ? 'yellow' : ($enough ? 'green' : null);
        } elseif ($ratio < 50) {
            return 'red';
        }

        return 'yellow';
    }

    /**
     * Creates a standardized finding array.
     */
    private function makeFinding(
        string $category,
        string $signal,
        string $type,
        int $points,
        string $confidence,
        string $label,
        string $description,
        ?string $ip = null,
        ?int $port = null,
        ?string $subdomain = null,
        ?array $proof = null
    ): array {
        return [
            'category'    => $category,
            'signal'      => $signal,
            'type'        => $type,
            'points'      => $points,
            'confidence'  => $confidence,
            'label'       => $label,
            'description' => $description,
            'ip'          => $ip,
            'port'        => $port,
            'subdomain'   => $subdomain,
            'proof'       => $proof,
        ];
    }

    /**
     * Maps a CVSS score to a severity label.
     */
    private function cvssToSeverity(?float $cvss): string
    {
        if ($cvss === null) return 'unknown';
        if ($cvss >= 9.0) return 'critical';
        if ($cvss >= 7.0) return 'high';
        if ($cvss >= 4.0) return 'medium';
        if ($cvss >= 0.1) return 'low';
        return 'info';
    }
}
