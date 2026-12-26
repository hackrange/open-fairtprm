<?php
// FairCalculator: The FAIR model: incident loss cap, the calculation, threat event frequency, vulnerability, primary
// and secondary loss, risk modifiers. A trait of FairCalculator: methods only; its constants and properties stay on the
// class.

trait FairCalculatorModel
{
    /** Per-incident loss magnitude ceiling (primary + secondary); 0 = none. */
    public static function incidentLossCap(): float
    {
        return (float)self::getCalculationDefaults()['fair_incident_loss_cap'];
    }

    public static function calculate(array $data, ?int $vendorOnboardingId = null): array
    {
        $data['security_score'] = self::gradeFor($data['security_score'] ?? null, $vendorOnboardingId)
            ?? throw new DomainException('A FAIR analysis needs a security score grade'); // unknown is not a C
        // Step 1: Pull real security intelligence if we have a vendor ID
        $shodanIntel = ['available' => false];
        $upguardIntel = ['available' => false];

        if ($vendorOnboardingId) {
            $shodanIntel = self::getShodanIntelligence($vendorOnboardingId);
            $upguardIntel = self::getUpGuardIntelligence($vendorOnboardingId);
        }

        // Initialize all result fields to zero
        $results = [
            'threat_event_frequency' => 0,
            'vulnerability_score' => 0,
            'loss_event_frequency' => 0,
            'primary_loss' => 0,
            'secondary_loss' => 0,
            'loss_magnitude' => 0,
            'annualized_loss_expectancy' => 0,
            'risk_level' => 'Unknown',
            'recommended_liability' => 0,
            'calculations_performed' => true,
            // Auto-calculated financial breakdown fields
            'cost_of_outage' => 0,
            'sec_fines' => 0,
            'compliance_fines' => 0,
            'total_cost_of_breach' => 0,
            'pii_breach_cost' => 0,
            'spii_breach_cost' => 0,
            'sox_breach_cost' => 0,
            // Intelligence metadata (for display/audit)
            'shodan_available' => $shodanIntel['available'],
            'upguard_available' => $upguardIntel['available'],
            'revenue_cap_applied' => false,
            'revenue_cap_max' => 0,
            'incident_cap_applied' => false,
            'low_exposure_cap_applied' => false,
            'control_factors' => self::controlFactors($data),
        ];

        // Step 2: Threat Event Frequency
        $results['threat_event_frequency'] = self::calculateThreatEventFrequency($data, $shodanIntel);

        // Step 3: Vulnerability
        $results['vulnerability_score'] = self::calculateVulnerability($data, $shodanIntel, $upguardIntel);

        // Step 4: Loss Event Frequency = TEF x Vulnerability, capped at the real-world
        // ceiling (>1 material loss event/yr for a single vendor is not realistic).
        $results['loss_event_frequency'] = min(
            self::LEF_CEILING,
            $results['threat_event_frequency'] * $results['vulnerability_score']
        );

        // Step 4a: The organization's tier rule (see tierFactor)
        $results['tier_factor'] = self::tierFactor($vendorOnboardingId);
        $beforeTier = $results['loss_event_frequency'];
        $results['loss_event_frequency'] *= $results['tier_factor'];

        // Step 5: Primary Loss
        $results['primary_loss'] = self::calculatePrimaryLoss($data, $results);

        // Step 6: Secondary Loss
        $results['secondary_loss'] = self::calculateSecondaryLoss($data, $results, $upguardIntel);

        // Total loss if a breach occurs = primary + secondary
        $results['loss_magnitude'] = $results['primary_loss'] + $results['secondary_loss'];

        // Step 6a: Per-incident ceiling (admin-set; off by default). Scales primary
        // and secondary down together so their split is kept.
        $incidentCap = self::incidentLossCap();
        if ($incidentCap > 0 && $results['loss_magnitude'] > $incidentCap) {
            $f = $incidentCap / $results['loss_magnitude'];
            $results['primary_loss'] *= $f;
            $results['secondary_loss'] *= $f;
            $results['loss_magnitude'] = $incidentCap;
            $results['incident_cap_applied'] = true;
        }

        // What the evidence gives before the organization's own rules: tier, the $1,000 rule and the revenue limit
        $results['ale_before_rules'] = $beforeTier * $results['loss_magnitude'];
        $results['impact_given'] = trim((string)($data['business_impact'] ?? '')) !== '';
        $results['grade_used'] = strtoupper((string)($data['security_score'] ?? ''));
        $results['grade_on_file'] = $vendorOnboardingId ? self::gradeOnFile($vendorOnboardingId) : null;

        return self::finish($results, $data);
    }

    /**
     * The yearly loss and everything that follows from it: caps, rating, suggested coverage. Form and
     * import both end here, so the saved figures always belong together.
     */
    private static function finish(array $results, array $data): array
    {
        $results['annualized_loss_expectancy'] = $results['loss_event_frequency'] * $results['loss_magnitude'];
        $results = self::applyRiskModifiers($results, $data);
        $results = self::applyRevenueCap($results, self::getCalculationDefaults());
        $results['risk_level'] = self::determineRiskLevel($results['annualized_loss_expectancy']);
        $results['recommended_liability'] = self::calculateRecommendedLiability($results['annualized_loss_expectancy'], $results['loss_magnitude']);
        return $results;
    }

    /**
     * The organization's rule for the vendor's tier: a Tier 2 vendor counts 30% of the frequency, a Tier 3 vendor 10%.
     * A policy choice, not a measurement. 1.0 for Tier 1 and when the tier is not known.
     */
    public static function tierFactor(?int $vendorOnboardingId): float
    {
        if (!$vendorOnboardingId) return 1.0;
        try {
            $row = Database::getInstance()->fetchOne(
                'SELECT vendor_tier FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorOnboardingId]
            );
        } catch (Exception $e) {
            return 1.0;
        }
        return ['2' => 0.30, '3' => 0.10][(string)($row['vendor_tier'] ?? '')] ?? 1.0;
    }

    /** The grade the vendor's scores give today, whatever the form says; null without a score. */
    private static function gradeOnFile(int $vendorOnboardingId): ?string
    {
        $row = Database::getInstance()->fetchOne(
            'SELECT current_srs_score, current_shodan_score, custom_score FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorOnboardingId]
        );
        return $row ? (new SRSService())->getCombinedScore(self::scoresOfToday($row))['grade'] : null;
    }

    /** A vendor row without the score that a switched-off rating source left behind. The form fills in its grade from this. */
    public static function scoresOfToday(array $vendor): array
    {
        $db = Database::getInstance();
        $on = $db->fetchOne('SELECT config_value FROM app_config WHERE config_key = :k', [':k' => SrsRatingProviders::active($db) . '_enabled'])['config_value'] ?? '0';
        return $on === '1' ? $vendor : ['current_srs_score' => null] + $vendor;
    }

    /** The grade to work with: the one given, else the one the vendor's own scores give. Null when nobody knows it. */
    public static function gradeFor(mixed $given, ?int $vendorOnboardingId): ?string
    {
        $given = is_string($given) ? strtoupper(trim($given)) : '';
        if (in_array($given, ['A', 'B', 'C', 'D', 'F'], true)) return $given;
        return $given === '' && $vendorOnboardingId ? self::gradeOnFile($vendorOnboardingId) : null;
    }

    /** The grade on file when the given one is another; null when they agree or none is on file. */
    public static function gradeReplaced(mixed $given, ?int $vendorOnboardingId): ?string
    {
        $onFile = $vendorOnboardingId ? self::gradeOnFile($vendorOnboardingId) : null;
        return $onFile !== null && $onFile !== strtoupper(trim((string)$given)) ? $onFile : null;
    }

    /** The onboarding record an analysis belongs to, found by the vendor's name. */
    public static function vendorIdByName(string $name): ?int
    {
        if (trim($name) === '') return null;
        $row = Database::getInstance()->fetchOne(
            'SELECT id FROM vendor_onboarding_requests WHERE vendor_name = :name AND status != :status ORDER BY updated_at DESC LIMIT 1',
            [':name' => $name, ':status' => 'inactive']
        );
        return $row ? (int)$row['id'] : null;
    }

    /**
     * Calculates how often threat actors attempt attacks against this vendor.
     *
     * Now enhanced with Shodan intelligence:
     * - Known CVEs attract targeted exploitation attempts
     * - Exposed databases and admin panels draw automated scanners
     * - Large attack surfaces (many open ports) invite more probing
     */
    private static function calculateThreatEventFrequency(array $data, array $shodanIntel): float
    {
        $tef = self::TEF_BASELINE;

        // Factor 1: Data classification
        $dataClassification = strtolower($data['data_classification'] ?? '');
        if (stripos($dataClassification, 'critical') !== false || stripos($dataClassification, 'confidential') !== false) {
            $tef *= self::TEF_CRITICAL_DATA;
        } elseif (stripos($dataClassification, 'sensitive') !== false) {
            $tef *= self::TEF_SENSITIVE_DATA;
        } elseif (preg_match('/(?<!non-)(?<!non )(?<!not )\bpublic\b|\bnone\b/', $dataClassification)) {
            $tef *= self::TEF_PUBLIC_DATA;
        }

        // Factor 2: Data sharing
        if (self::saysShared((string)($data['data_sharing'] ?? ''))) {
            $tef *= self::TEF_DATA_SHARING_BOOST;
        }

        // Factor 3: Threat intelligence notes
        foreach (self::controlFactors($data) as $f) {
            if ($f['on'] === 'frequency') $tef *= $f['factor'];
        }

        // Factor 4: Shodan-driven TEF boosts (additive)
        // Known CVEs attract targeted attacks -- bots scan for these constantly
        if ($shodanIntel['available']) {
            $critCVEs = min($shodanIntel['critical_cves'], self::TEF_CRITICAL_CVE_CAP);
            $highCVEs = min($shodanIntel['high_cves'], self::TEF_HIGH_CVE_CAP);
            $tef += $critCVEs * self::TEF_PER_CRITICAL_CVE;
            $tef += $highCVEs * self::TEF_PER_HIGH_CVE;

            // Exposed infrastructure = automated scanners will find you
            if ($shodanIntel['has_exposed_db']) {
                $tef += self::TEF_EXPOSED_DB;
            }
            if ($shodanIntel['has_exposed_admin']) {
                $tef += self::TEF_EXPOSED_ADMIN;
            }
            if ($shodanIntel['open_ports'] > 10) {
                $tef += self::TEF_MANY_OPEN_PORTS;
            }
        }

        return min(self::TEF_CEILING, $tef);
    }

    /**
     * Calculates the probability that an attack will succeed (0.0 to 1.0).
     *
     * Now enhanced with Shodan signals and UpGuard risk data:
     * - Negative Shodan signals (CVEs, exposed services) increase vulnerability
     * - Positive Shodan signals (WAF, TLS 1.3, HSTS) decrease vulnerability
     * - UpGuard critical/high risks increase vulnerability
     * $extra is an adjustment of an earlier version, for telling whether a saved figure is affected.
     */
    private static function calculateVulnerability(array $data, array $shodanIntel, array $upguardIntel, float $extra = 0.0): float
    {
        $vulnerability = self::VULN_BASELINE;

        // Factor 1: Security Score (the big one)
        $securityScore = strtoupper((string)($data['security_score'] ?? '')); // blank only in a figure saved by an old version
        $scoreMultipliers = [
            'A' => self::VULN_GRADE_A,
            'B' => self::VULN_GRADE_B,
            'C' => self::VULN_GRADE_C,
            'D' => self::VULN_GRADE_D,
            'F' => self::VULN_GRADE_F,
        ];
        $vulnerability *= ($scoreMultipliers[$securityScore] ?? self::VULN_GRADE_C);

        // (No separate D/F penalty: the grade multiplier above already encodes posture.
        // The old extra x5 / x15 penalty double-counted the grade and pinned every D/F
        // vendor at the ceiling, discarding every other signal.)

        // Factor 2: ISO 27001 Certification
        if (isset($data['iso_27001_certified']) && $data['iso_27001_certified']) {
            $vulnerability *= self::VULN_ISO_27001_DISCOUNT;
        }

        // Factors 3 to 5: what the vulnerability, patching and access notes plainly say
        foreach (self::controlFactors($data) as $f) {
            if ($f['on'] === 'vulnerability') $vulnerability *= $f['factor'];
        }

        // ---------------------------------------------------------------
        // Factor 6: Shodan Signal Adjustments (additive)
        // Real data from actual port scans and vulnerability detection.
        // These adjust the vulnerability score based on what's actually
        // exposed on the internet, not just what the vendor claims.
        // ---------------------------------------------------------------
        if ($shodanIntel['available']) {
            // Negative signals -- things that make attacks more likely to succeed
            $critCVEs = min($shodanIntel['critical_cves'], self::TEF_CRITICAL_CVE_CAP);
            $highCVEs = min($shodanIntel['high_cves'], self::TEF_HIGH_CVE_CAP);
            $vulnerability += $critCVEs * self::VULN_PER_CRITICAL_CVE;
            $vulnerability += $highCVEs * self::VULN_PER_HIGH_CVE;

            if ($shodanIntel['has_tls10'])          $vulnerability += self::VULN_TLS10_ENABLED;
            if ($shodanIntel['has_self_signed'])     $vulnerability += self::VULN_SELF_SIGNED;
            if ($shodanIntel['has_exposed_db'])      $vulnerability += self::VULN_EXPOSED_DB;
            if ($shodanIntel['has_exposed_admin'])   $vulnerability += self::VULN_EXPOSED_ADMIN;
            if ($shodanIntel['has_shared_hosting'])  $vulnerability += self::VULN_SHARED_HOSTING;
            if ($shodanIntel['has_no_dmarc'])        $vulnerability += self::VULN_NO_DMARC;
            if ($shodanIntel['has_no_spf'])          $vulnerability += self::VULN_NO_SPF;

            // Positive signals -- things that make attacks less likely to succeed
            if ($shodanIntel['has_waf'])             $vulnerability += self::VULN_WAF_DISCOUNT;
            if ($shodanIntel['has_tls13'])           $vulnerability += self::VULN_TLS13_DISCOUNT;
            if ($shodanIntel['has_hsts'])            $vulnerability += self::VULN_HSTS_DISCOUNT;
            if ($shodanIntel['has_enterprise_cloud'])$vulnerability += self::VULN_ENTERPRISE_CLOUD;
            if ($shodanIntel['has_no_cves'])         $vulnerability += self::VULN_NO_CVES_DISCOUNT;
            if ($shodanIntel['has_dmarc_reject'])    $vulnerability += self::VULN_DMARC_REJECT;
            if ($shodanIntel['has_spf_hard_fail'])   $vulnerability += self::VULN_SPF_HARD_FAIL;
            if ($shodanIntel['has_std_ports_only'])  $vulnerability += self::VULN_STD_PORTS_ONLY;
        }

        // ---------------------------------------------------------------
        // Factor 7: UpGuard Risk Adjustments (additive)
        // Risk counts from UpGuard's continuous monitoring.
        // ---------------------------------------------------------------
        if ($upguardIntel['available']) {
            $ugCritical = min($upguardIntel['critical_risks'], self::VULN_UG_CRITICAL_CAP);
            $ugHigh = min($upguardIntel['high_risks'], self::VULN_UG_HIGH_CAP);
            $vulnerability += $ugCritical * self::VULN_PER_UG_CRITICAL;
            $vulnerability += $ugHigh * self::VULN_PER_UG_HIGH;
            // The rating itself is already in the security score above: it counts once
        }

        // Clamp to floor-ceiling range
        return min(self::VULN_CEILING, max(self::VULN_FLOOR, $vulnerability + $extra));
    }

    /**
     * Calculates the direct costs if a breach actually occurs (Primary Loss).
     */
    private static function calculatePrimaryLoss(array &$data, array &$results): float
    {
        $primaryLoss = 0;
        $defaults = self::getCalculationDefaults();

        // Cost of Outage
        $businessImpact = self::parseMonetaryValue($data['business_impact'] ?? '0');
        $results['cost_of_outage'] = $businessImpact;
        $primaryLoss += $businessImpact;

        // PII breach costs
        $piiRecords = intval($data['pii_record_count'] ?? 0);
        $results['pii_breach_cost'] = self::recordBreachCost($piiRecords, $defaults['pii_breach_cost_per_record']);
        $primaryLoss += $results['pii_breach_cost'];

        // SPII breach costs
        $spiiRecords = intval($data['spii_record_count'] ?? 0);
        $results['spii_breach_cost'] = self::recordBreachCost($spiiRecords, $defaults['spii_breach_cost_per_record']);
        $primaryLoss += $results['spii_breach_cost'];

        // SOX records trigger compliance fine in secondary loss
        $results['sox_breach_cost'] = 0;

        return $primaryLoss;
    }

    /**
     * Calculates the indirect/secondary costs of a breach.
     *
     * Now enhanced: if UpGuard shows high risk counts (>10 critical+high),
     * the reputational damage estimate escalates from 20% to 30% because
     * a vendor with many known public vulnerabilities will draw more
     * media attention and customer scrutiny after a breach.
     */
    private static function calculateSecondaryLoss(array $data, array &$results, array $upguardIntel): float
    {
        $secondaryLoss = 0;
        $defaults = self::getCalculationDefaults();
        $soxRecords = intval($data['sox_record_count'] ?? 0);

        // SEC Fines: Placeholder
        $results['sec_fines'] = 0;
        $secondaryLoss += $results['sec_fines'];

        // Compliance Fines: SOX
        $results['compliance_fines'] = ($soxRecords > 0) ? $defaults['sox_breach_penalty'] : 0;
        $secondaryLoss += $results['compliance_fines'];

        // Total Cost of Breach summary
        $results['total_cost_of_breach'] = $results['cost_of_outage'] + $results['sec_fines'] + $results['compliance_fines'];

        // The vendor's insurance limit is not a cost: it is shown next to the suggested coverage and changes no loss.

        // Reputational damage -- escalated if UpGuard shows many critical/high risks
        $repDamageRate = self::REPUTATIONAL_DAMAGE_PERCENT;
        if ($upguardIntel['available']) {
            $totalHighRisks = $upguardIntel['critical_risks'] + $upguardIntel['high_risks'];
            if ($totalHighRisks > self::UG_HIGH_RISK_THRESHOLD) {
                $repDamageRate = self::REP_DAMAGE_ESCALATED;
            }
        }
        $reputationalDamage = $results['total_cost_of_breach'] * $repDamageRate;
        $secondaryLoss += $reputationalDamage;

        return $secondaryLoss;
    }

    /**
     * Caps the yearly loss of a vendor with next to nothing at stake (see lowExposureCapApplies).
     */
    private static function applyRiskModifiers(array $results, array $data): array
    {
        if (!self::lowExposureCapApplies($data)) return $results;

        // Only the yearly amount is held; frequency and loss per event stay as calculated, so their product is the
        // amount before the limit.
        $results['low_exposure_cap_applied'] = $results['annualized_loss_expectancy'] > self::LOW_RISK_ALE_CAP;
        $results['annualized_loss_expectancy'] = min($results['annualized_loss_expectancy'], self::LOW_RISK_ALE_CAP);

        return $results;
    }
}
