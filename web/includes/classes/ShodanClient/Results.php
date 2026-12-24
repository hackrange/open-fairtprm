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
    public function computeWeightedScore(array $categoryScores, array $findings = []): int
    {
        $weights = $this->loadCategoryWeights();
        $totalWeight = array_sum($weights);
        if ($totalWeight <= 0) {
            $totalWeight = 100;
        }

        $weighted = 0;
        foreach ($weights as $category => $weight) {
            $weighted += ($categoryScores[$category] ?? 50) * ($weight / $totalWeight);
        }
        $score = (int)round($weighted);

        // Clean posture bonus: if every category >= 70 and no negative findings, add +8
        if (!empty($findings)) {
            $allAbove70 = true;
            foreach ($weights as $category => $weight) {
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

    /**
     * Public wrapper for traffic light computation (used by ShodanService for waiver recomputation).
     */
    public function computeTrafficLight(array $categoryScores, array $allFindings): string
    {
        // Filter out waived findings before computing traffic light
        $activeFindings = array_filter($allFindings, fn($f) => empty($f['waived']));
        return $this->determineTrafficLight($categoryScores, array_values($activeFindings));
    }

    /**
     * Determines risk rating based on the ratio of positive to total signals.
     *
     * Formula: positive / (positive + negative) * 100
     *   >= 80  → green  (Acceptable)
     *   < 50   → red    (Unacceptable)
     *   else   → yellow (Needs Improvement)
     */
    private function determineTrafficLight(array $categoryScores, array $allFindings): string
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

        return self::trafficLightFor($positiveCount, $negativeCount);
    }

    /**
     * The one rule for the colored dot, from the number of passed and failed checks.
     */
    public static function trafficLightFor(int $positiveCount, int $negativeCount): string
    {
        $total = $positiveCount + $negativeCount;

        // No signals at all → default to yellow
        if ($total === 0) {
            return 'yellow';
        }

        $ratio = ($positiveCount / $total) * 100;

        if ($ratio >= 80) {
            return 'green';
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
