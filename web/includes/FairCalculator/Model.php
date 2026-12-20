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
        $defaults = self::getCalculationDefaults();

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

        // Step 4a: Tier-based LEF reduction
        // Tier 2 vendors have less frequent exposure to high-impact data, so cut LEF by 70%.
        // Tier 3 vendors have minimal exposure, so cut LEF by 90%. Tier 1 is unchanged.
        if ($vendorOnboardingId) {
            try {
                $db = Database::getInstance();
                $tierRow = $db->fetchOne(
                    'SELECT vendor_tier FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorOnboardingId]
                );
                $tier = $tierRow['vendor_tier'] ?? null;
                if ($tier === '2' || $tier === 2) {
                    $results['loss_event_frequency'] *= 0.30;
                } elseif ($tier === '3' || $tier === 3) {
                    $results['loss_event_frequency'] *= 0.10;
                }
            } catch (Exception $e) {
                // If the lookup fails, leave LEF untouched rather than blowing up the calc
            }
        }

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

        // Step 7: ALE = LEF x Loss Magnitude
        $results['annualized_loss_expectancy'] = $results['loss_event_frequency'] * $results['loss_magnitude'];

        // Step 8: Apply risk modifiers + revenue cap
        $results = self::applyRiskModifiers($results, $data);
        $results = self::applyRevenueCap($results, $defaults);

        // Step 9: Risk level and insurance recommendation
        $results['risk_level'] = self::determineRiskLevel($results['annualized_loss_expectancy']);
        $results['recommended_liability'] = self::calculateRecommendedLiability($results['annualized_loss_expectancy']);

        return $results;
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
        } elseif (stripos($dataClassification, 'public') !== false || stripos($dataClassification, 'none') !== false) {
            $tef *= self::TEF_PUBLIC_DATA;
        }

        // Factor 2: Data sharing
        $dataSharing = strtolower($data['data_sharing'] ?? '');
        if (stripos($dataSharing, 'yes') !== false || stripos($dataSharing, 'shared') !== false) {
            $tef *= self::TEF_DATA_SHARING_BOOST;
        }

        // Factor 3: Threat intelligence
        $threatIntel = strtolower($data['threat_intelligence'] ?? '');
        if (stripos($threatIntel, 'high') !== false || stripos($threatIntel, 'active') !== false) {
            $tef *= self::TEF_THREAT_INTEL_HIGH;
        } elseif (stripos($threatIntel, 'medium') !== false || stripos($threatIntel, 'moderate') !== false) {
            $tef *= self::TEF_THREAT_INTEL_MEDIUM;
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
     * - UpGuard A-grade scores provide an additional discount
     */
    private static function calculateVulnerability(array $data, array $shodanIntel, array $upguardIntel): float
    {
        $vulnerability = self::VULN_BASELINE;

        // Factor 1: Security Score (the big one)
        $securityScore = strtoupper($data['security_score'] ?? 'C');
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

        // Factor 3: Vulnerability Management
        $vulnMgmt = strtolower($data['vulnerability_management'] ?? '');
        if (stripos($vulnMgmt, 'none') !== false || stripos($vulnMgmt, 'poor') !== false) {
            $vulnerability *= self::VULN_NO_VULN_MGMT;
        } elseif (stripos($vulnMgmt, 'excellent') !== false || stripos($vulnMgmt, 'automated') !== false) {
            $vulnerability *= self::VULN_EXCELLENT_VULN_MGMT;
        }

        // Factor 4: Patch Management
        $patchMgmt = strtolower($data['patch_management'] ?? '');
        if (stripos($patchMgmt, 'none') !== false || stripos($patchMgmt, 'poor') !== false) {
            $vulnerability *= self::VULN_NO_PATCHING;
        } elseif (stripos($patchMgmt, 'automated') !== false || stripos($patchMgmt, '24') !== false) {
            $vulnerability *= self::VULN_AUTO_PATCHING;
        }

        // Factor 5: Access Controls
        $accessControls = strtolower($data['access_controls'] ?? '');
        if (stripos($accessControls, 'mfa') !== false || stripos($accessControls, 'multi-factor') !== false) {
            $vulnerability *= self::VULN_MFA_DISCOUNT;
        }
        if (stripos($accessControls, 'least privilege') !== false) {
            $vulnerability *= self::VULN_LEAST_PRIVILEGE;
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

            // Grade-level bonuses/penalties
            $ugGrade = strtoupper($upguardIntel['grade']);
            if ($ugGrade === 'A') {
                $vulnerability += self::VULN_UG_GRADE_A_BONUS;
            } elseif ($ugGrade === 'F') {
                $vulnerability += self::VULN_UG_GRADE_F_PENALTY;
            }
        }

        // Clamp to floor-ceiling range
        return min(self::VULN_CEILING, max(self::VULN_FLOOR, $vulnerability));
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

        // Insurance premium increases
        $currentCoverage = self::parseMonetaryValue($data['vendor_cyber_insurance_coverage'] ?? '0');
        $secondaryLoss += $currentCoverage * self::INSURANCE_PREMIUM_MULTIPLIER;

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
     * Applies special-case risk modifiers that can override the raw calculations.
     * The big one: if a vendor has NO data sharing AND low business impact,
     * the risk is capped at $1,000. Context matters.
     */
    private static function applyRiskModifiers(array $results, array $data): array
    {
        $originalALE = $results['annualized_loss_expectancy'];

        $dataSharing = strtolower($data['data_sharing'] ?? '');
        $businessImpact = self::parseMonetaryValue($data['business_impact'] ?? '0');
        $soxRecords = intval($data['sox_record_count'] ?? 0);
        $piiRecords = intval($data['pii_record_count'] ?? 0);
        $spiiRecords = intval($data['spii_record_count'] ?? 0);

        $noDataExchange = (stripos($dataSharing, 'no') !== false || empty($dataSharing));
        $noSensitiveRecords = ($soxRecords == 0 && $piiRecords == 0 && $spiiRecords == 0);
        $lowBusinessImpact = ($businessImpact < self::RISK_LOW_MAX);

        if ($noDataExchange && $lowBusinessImpact) {
            $results['annualized_loss_expectancy'] = min($originalALE, self::LOW_RISK_ALE_CAP);
            $results['risk_level'] = 'Very Low';

            if ($noSensitiveRecords) {
                $results['secondary_loss'] = $businessImpact * self::REPUTATIONAL_DAMAGE_PERCENT;
                $results['compliance_fines'] = 0;
                $results['sec_fines'] = 0;
                $results['total_cost_of_breach'] = $results['cost_of_outage'];
                $results['loss_magnitude'] = $results['primary_loss'] + $results['secondary_loss'];
            }
        }

        return $results;
    }
}
