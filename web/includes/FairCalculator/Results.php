<?php
// FairCalculator: Revenue cap, risk level, recommended liability, money parsing, results formatting and accessors. A
// trait of FairCalculator: methods only; its constants and properties stay on the class.

trait FairCalculatorResults
{
    /**
     * Applies the revenue-based cap to ALE and loss magnitudes.
     *
     * A $5M company at 10% cap means no single vendor's ALE exceeds $500K.
     * Loss magnitudes are also capped at annual revenue -- a $5M company
     * cannot realistically suffer $8B in per-incident losses from one vendor.
     */
    private static function applyRevenueCap(array $results, array $defaults): array
    {
        $annualRevenue = floatval($defaults['fair_annual_revenue'] ?? 0);
        $capPct = floatval($defaults['fair_revenue_cap_pct'] ?? 10);

        if ($annualRevenue > 0 && $capPct > 0) {
            $maxALE = $annualRevenue * ($capPct / 100);
            $results['revenue_cap_max'] = $maxALE;

            if ($results['annualized_loss_expectancy'] > $maxALE) {
                $results['annualized_loss_expectancy'] = $maxALE;
                $results['revenue_cap_applied'] = true;
            }

            // Cap per-incident loss magnitudes at annual revenue
            if ($results['primary_loss'] > $annualRevenue) {
                $results['primary_loss'] = $annualRevenue;
                $results['revenue_cap_applied'] = true;
            }
            if ($results['secondary_loss'] > $annualRevenue) {
                $results['secondary_loss'] = $annualRevenue;
                $results['revenue_cap_applied'] = true;
            }
            $results['loss_magnitude'] = $results['primary_loss'] + $results['secondary_loss'];
        }

        return $results;
    }

    /**
     * Turns an ALE dollar amount into a human-friendly risk level label.
     */
    public static function determineRiskLevel(float $ale): string
    {
        if ($ale <= self::RISK_VERY_LOW_MAX) {
            return 'Very Low';
        } elseif ($ale < self::RISK_LOW_MAX) {
            return 'Low';
        } elseif ($ale < self::RISK_MEDIUM_MAX) {
            return 'Medium';
        } elseif ($ale < self::RISK_HIGH_MAX) {
            return 'High';
        } elseif ($ale < self::RISK_VERY_HIGH_MAX) {
            return 'Very High';
        } else {
            return 'Critical';
        }
    }

    /**
     * Suggested cyber insurance: enough for one major incident and never less than 3 x ALE, rounded up to a limit that
     * is sold. A suggestion only: what a vendor must carry is set in its contract.
     */
    public static function calculateRecommendedLiability(float $ale, float $incident): float
    {
        $need = max($incident, $ale * self::LIABILITY_MULTIPLIER);
        if ($need <= 0) return 0.0;
        $step = $need <= 10e6 ? 1e6 : 5e6;
        return ceil($need / $step) * $step;
    }

    /**
     * A decrypted analysis with the suggested insurance by today's rule, whatever was stored with it. A row without
     * figures (a draft) is left alone.
     */
    public static function withInsurance(array $row): array
    {
        if (is_numeric($row['ale'] ?? null) && is_numeric($row['loss_magnitude'] ?? null)) {
            $row['recommended_liability'] = (string)self::calculateRecommendedLiability((float)$row['ale'], (float)$row['loss_magnitude']);
        }
        return $row;
    }

    /**
     * The amount a text states and nothing else: "$1,000", "1000.50", "$1.5M", "500 thousand USD". Null for anything
     * that is not plainly one amount ("$50,000 per month", "high"), so that a caller can ask instead of guessing.
     */
    public static function plainAmount(string $value): ?float
    {
        $value = trim($value);
        if (is_numeric($value)) return (float)$value >= 0 ? (float)$value : null;
        if (!preg_match('/^(?:usd|us)?\s*\$?\s*(\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+(?:\.\d+)?|\.\d+)\s*(k|thousand|mm?|million|bn?|billion)?\s*(?:usd|dollars?)?$/i', $value, $m)) return null;
        return self::scaledAmount($m[1], $m[2] ?? '');
    }

    /** The amount in a free text: the first one, or the upper end of a range. A letter counts only as a whole unit. */
    public static function parseMonetaryValue(string $value): float
    {
        if (($plain = self::plainAmount($value)) !== null) return $plain;
        $amount = '(\d[\d,]*(?:\.\d+)?|\.\d+)\s*(k|thousand|mm?|million|bn?|billion)?(?![a-z])';
        if (preg_match('/' . $amount . '\s*(?:-|to\b|\x{2013})\s*\$?\s*' . $amount . '/iu', $value, $m)) {
            return max(self::scaledAmount($m[1], $m[2] ?: ($m[4] ?? '')), self::scaledAmount($m[3], $m[4] ?? ''));
        }
        return preg_match('/(\d[\d,]*(?:\.\d+)?|\.\d+)(?:\s*(k|thousand|mm?|million|bn?|billion)(?![a-z]))?/i', $value, $m)
            ? self::scaledAmount($m[1], $m[2] ?? '') : 0.0;
    }

    private static function scaledAmount(string $number, string $unit): float
    {
        $scale = ['k' => 1e3, 't' => 1e3, 'm' => 1e6, 'b' => 1e9][strtolower($unit[0] ?? '')] ?? 1;
        return (float)str_replace(',', '', $number) * $scale;
    }

    /**
     * Formats the raw calculation results into a display-ready array.
     */
    public static function formatResults(array $results): array
    {
        $formatted = [
            'Threat Event Frequency (TEF)' => number_format($results['threat_event_frequency'], 2) . ' events/year',
            'Vulnerability Score' => number_format($results['vulnerability_score'] * 100, 1) . '%',
            'Loss Event Frequency (LEF)' => number_format($results['loss_event_frequency'], 2) . ' breaches/year',
            'PII Breach Cost' => '$' . number_format($results['pii_breach_cost'] ?? 0, 2),
            'SPII Breach Cost' => '$' . number_format($results['spii_breach_cost'] ?? 0, 2),
            'Cost of Outage' => '$' . number_format($results['cost_of_outage'] ?? 0, 2),
            'SEC Fines' => '$' . number_format($results['sec_fines'] ?? 0, 2),
            'Compliance Fines (SOX)' => '$' . number_format($results['compliance_fines'] ?? 0, 2),
            'Total Cost of Breach' => '$' . number_format($results['total_cost_of_breach'] ?? 0, 2),
            'Primary Loss Magnitude' => '$' . number_format($results['primary_loss'], 2),
            'Secondary Loss Magnitude' => '$' . number_format($results['secondary_loss'], 2),
            'Total Loss Magnitude' => '$' . number_format($results['loss_magnitude'], 2),
            'Annualized Loss Expectancy (ALE)' => '$' . number_format($results['annualized_loss_expectancy'], 2),
            'Risk Level' => $results['risk_level'],
            'Recommended Cyber Liability Coverage' => '$' . number_format($results['recommended_liability'], 2)
        ];

        // Add revenue cap note if it was applied
        if (!empty($results['revenue_cap_applied'])) {
            $formatted['Revenue Cap Applied'] = 'Yes (max $' . number_format($results['revenue_cap_max'], 2) . ')';
        }

        // Note which intelligence sources were used
        $sources = [];
        if (!empty($results['shodan_available'])) $sources[] = 'Security scanner';
        if (!empty($results['upguard_available'])) $sources[] = 'Outside rating';
        if (!empty($sources)) {
            $formatted['Security Intelligence Sources'] = implode(', ', $sources);
        }

        return $formatted;
    }

    /**
     * Returns the current calculation defaults (for use by AI analysis and other consumers).
     */
    public static function getDefaults(): array
    {
        return self::getCalculationDefaults();
    }

    /**
     * Returns Shodan intelligence for a vendor (public accessor for API endpoints).
     */
    public static function getShodanIntel(int $vendorOnboardingId): array
    {
        return self::getShodanIntelligence($vendorOnboardingId);
    }

    /**
     * Returns UpGuard intelligence for a vendor (public accessor for API endpoints).
     */
    public static function getUpGuardIntel(int $vendorOnboardingId): array
    {
        return self::getUpGuardIntelligence($vendorOnboardingId);
    }
}
