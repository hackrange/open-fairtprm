<?php
// FairCalculator: Calculation defaults, SRS and UpGuard intelligence, and breach cost records. A trait of
// FairCalculator: methods only; its constants and properties stay on the class.

trait FairCalculatorIntelligence
{
    /**
     * Loads configurable defaults from the app_config table.
     * Now includes breach costs, revenue, cap percentage, and AI toggle.
     */
    private static function getCalculationDefaults(): array
    {
        static $defaults = null;

        if ($defaults !== null) {
            return $defaults;
        }

        try {
            $db = Database::getInstance();
            $config = $db->fetchAll(
                'SELECT config_key, config_value FROM app_config WHERE config_key IN (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    'pii_breach_cost_per_record',
                    'spii_breach_cost_per_record',
                    'sox_breach_penalty',
                    'fair_record_scale_threshold',
                    'fair_record_scale_exponent',
                    'fair_incident_loss_cap',
                    'fair_annual_revenue',
                    'fair_revenue_cap_pct',
                    'fair_ai_enabled',
                ]
            );

            $defaults = [
                'pii_breach_cost_per_record' => self::DEFAULT_PII_COST,
                'spii_breach_cost_per_record' => self::DEFAULT_SPII_COST,
                'sox_breach_penalty' => self::DEFAULT_SOX_PENALTY,
                'fair_record_scale_threshold' => self::DEFAULT_RECORD_SCALE_THRESHOLD,
                'fair_record_scale_exponent' => self::DEFAULT_RECORD_SCALE_EXPONENT,
                'fair_incident_loss_cap' => 0,
                'fair_annual_revenue' => 0,
                'fair_revenue_cap_pct' => 10,
                'fair_ai_enabled' => '1',
            ];

            foreach ($config as $row) {
                $defaults[$row['config_key']] = $row['config_value'];
            }

            // Ensure numeric types
            $defaults['pii_breach_cost_per_record'] = floatval($defaults['pii_breach_cost_per_record']);
            $defaults['spii_breach_cost_per_record'] = floatval($defaults['spii_breach_cost_per_record']);
            $defaults['sox_breach_penalty'] = floatval($defaults['sox_breach_penalty']);
            $defaults['fair_record_scale_threshold'] = max(0, intval($defaults['fair_record_scale_threshold']));
            $defaults['fair_record_scale_exponent'] = max(0.1, min(1.0, floatval($defaults['fair_record_scale_exponent'])));
            $defaults['fair_incident_loss_cap'] = max(0, floatval($defaults['fair_incident_loss_cap']));
            $defaults['fair_annual_revenue'] = floatval($defaults['fair_annual_revenue']);
            $defaults['fair_revenue_cap_pct'] = floatval($defaults['fair_revenue_cap_pct']);
        } catch (Exception $e) {
            error_log('Failed to load calculation defaults: ' . $e->getMessage());
            $defaults = [
                'pii_breach_cost_per_record' => self::DEFAULT_PII_COST,
                'spii_breach_cost_per_record' => self::DEFAULT_SPII_COST,
                'sox_breach_penalty' => self::DEFAULT_SOX_PENALTY,
                'fair_record_scale_threshold' => self::DEFAULT_RECORD_SCALE_THRESHOLD,
                'fair_record_scale_exponent' => self::DEFAULT_RECORD_SCALE_EXPONENT,
                'fair_incident_loss_cap' => 0,
                'fair_annual_revenue' => 0,
                'fair_revenue_cap_pct' => 10,
                'fair_ai_enabled' => '1',
            ];
        }

        return $defaults;
    }

    /**
     * Pulls Shodan security intelligence for a vendor from the database.
     * Returns structured signal data for TEF and vulnerability adjustments.
     */
    private static function getShodanIntelligence(int $vendorOnboardingId): array
    {
        $intel = [
            'available' => false,
            'score' => 0,
            'grade' => '',
            'critical_cves' => 0,
            'high_cves' => 0,
            'medium_cves' => 0,
            'open_ports' => 0,
            'positive_count' => 0,
            'negative_count' => 0,
            // Signal flags for vulnerability adjustments
            'has_waf' => false,
            'has_tls13' => false,
            'has_hsts' => false,
            'has_enterprise_cloud' => false,
            'has_no_cves' => false,
            'has_dmarc_reject' => false,
            'has_spf_hard_fail' => false,
            'has_std_ports_only' => false,
            'has_tls10' => false,
            'has_self_signed' => false,
            'has_exposed_db' => false,
            'has_exposed_admin' => false,
            'has_shared_hosting' => false,
            'has_no_dmarc' => false,
            'has_no_spf' => false,
        ];

        try {
            $db = Database::getInstance();

            // Get latest Shodan score
            $score = $db->fetchOne(
                'SELECT * FROM vendor_shodan_scores
                 WHERE vendor_onboarding_id = :vid
                 ORDER BY scored_at DESC, id DESC LIMIT 1',
                [':vid' => $vendorOnboardingId]
            );

            if (!$score) {
                return $intel;
            }

            $intel['available'] = true;
            // Too little checked: no score and no grade. What was seen (findings, ports) still counts.
            $enough = !isset($score['coverage']) || (int)$score['coverage'] >= ShodanClient::MIN_COVERAGE;
            $intel['score'] = $enough ? intval($score['score'] ?? 0) : null;
            $intel['grade'] = $enough ? ($score['score_grade'] ?? '') : '';
            $intel['rating'] = $enough ? "{$intel['score']}/100 (Grade {$intel['grade']})" : "not enough evidence for a score or grade ({$score['coverage']}% of the checks could be made)";
            $intel['critical_cves'] = intval($score['critical_vulns'] ?? 0);
            $intel['high_cves'] = intval($score['high_vulns'] ?? 0);
            $intel['medium_cves'] = intval($score['medium_vulns'] ?? 0);
            $intel['open_ports'] = intval($score['open_ports_count'] ?? 0);
            $intel['positive_count'] = intval($score['positive_count'] ?? 0);
            $intel['negative_count'] = intval($score['negative_count'] ?? 0);

            // Get individual findings to determine specific signal flags
            $scoreId = intval($score['id']);
            $findings = $db->fetchAll(
                "SELECT finding_type, signal_type, category, service_name, port
                 FROM vendor_shodan_findings
                 WHERE shodan_score_id = :sid",
                [':sid' => $scoreId]
            );

            foreach ($findings as $f) {
                $signal = $f['signal_type'] ?? '';
                $svc = strtolower($f['service_name'] ?? '');

                if ($signal === 'positive') {
                    // Map positive signal findings to flags by service_name
                    if (stripos($svc, 'waf') !== false || stripos($svc, 'cdn') !== false) {
                        $intel['has_waf'] = true;
                    }
                    if (stripos($svc, 'tls_1_3') !== false || stripos($svc, 'tls 1.3') !== false) {
                        $intel['has_tls13'] = true;
                    }
                    if (stripos($svc, 'hsts') !== false) {
                        $intel['has_hsts'] = true;
                    }
                    if (stripos($svc, 'enterprise_cloud') !== false || stripos($svc, 'enterprise cloud') !== false) {
                        $intel['has_enterprise_cloud'] = true;
                    }
                    if (stripos($svc, 'no_cves') !== false || stripos($svc, 'no cve') !== false) {
                        $intel['has_no_cves'] = true;
                    }
                    if (stripos($svc, 'dmarc_reject') !== false || stripos($svc, 'dmarc reject') !== false) {
                        $intel['has_dmarc_reject'] = true;
                    }
                    if (stripos($svc, 'spf_hard_fail') !== false || stripos($svc, 'spf hard') !== false) {
                        $intel['has_spf_hard_fail'] = true;
                    }
                    if (stripos($svc, 'standard_ports_only') !== false || stripos($svc, 'standard ports') !== false) {
                        $intel['has_std_ports_only'] = true;
                    }
                } elseif ($signal === 'negative') {
                    // Map negative signal findings to flags by service_name
                    if (stripos($svc, 'tls_1_0') !== false || stripos($svc, 'tls 1.0') !== false) {
                        $intel['has_tls10'] = true;
                    }
                    if (stripos($svc, 'self_signed') !== false || stripos($svc, 'self-signed') !== false) {
                        $intel['has_self_signed'] = true;
                    }
                    if (stripos($svc, 'db_port') !== false || stripos($svc, 'database port') !== false) {
                        $intel['has_exposed_db'] = true;
                    }
                    if (stripos($svc, 'admin_panel') !== false || stripos($svc, 'admin panel') !== false
                        || stripos($svc, 'db_ui') !== false || stripos($svc, 'database ui') !== false) {
                        $intel['has_exposed_admin'] = true;
                    }
                    if (stripos($svc, 'shared_hosting') !== false || stripos($svc, 'residential') !== false) {
                        $intel['has_shared_hosting'] = true;
                    }
                    if (stripos($svc, 'no_dmarc') !== false || stripos($svc, 'no dmarc') !== false) {
                        $intel['has_no_dmarc'] = true;
                    }
                    if (stripos($svc, 'no_spf') !== false || stripos($svc, 'no spf') !== false) {
                        $intel['has_no_spf'] = true;
                    }
                }
            }
        } catch (Exception $e) {
            error_log('FairCalculator: Shodan intelligence lookup failed: ' . $e->getMessage());
        }

        return $intel;
    }

    /**
     * Pulls UpGuard security intelligence for a vendor from the database.
     * Returns score, grade, and risk counts.
     */
    private static function getUpGuardIntelligence(int $vendorOnboardingId): array
    {
        $intel = [
            'available' => false,
            'score' => 0,
            'grade' => '',
            'critical_risks' => 0,
            'high_risks' => 0,
            'medium_risks' => 0,
            'low_risks' => 0,
            'info_risks' => 0,
        ];

        try {
            $db = Database::getInstance();

            $score = $db->fetchOne(
                'SELECT * FROM vendor_srs_scores
                 WHERE vendor_onboarding_id = :vid AND ' . SRSService::liveScoreSql('vendor_onboarding_id') . '
                 ORDER BY scored_at DESC LIMIT 1',
                [':vid' => $vendorOnboardingId]
            );

            if (!$score) {
                return $intel;
            }

            $intel['available'] = true;
            $intel['score'] = intval($score['score'] ?? 0);
            $intel['grade'] = $score['score_grade'] ?? '';
            $intel['critical_risks'] = intval($score['critical_risks'] ?? 0);
            $intel['high_risks'] = intval($score['high_risks'] ?? 0);
            $intel['medium_risks'] = intval($score['medium_risks'] ?? 0);
            $intel['low_risks'] = intval($score['low_risks'] ?? 0);
            $intel['info_risks'] = intval($score['info_risks'] ?? 0);

            // Calculate grade from score if not stored
            if (empty($intel['grade'])) {
                if ($intel['score'] >= 850) $intel['grade'] = 'A';
                elseif ($intel['score'] >= 700) $intel['grade'] = 'B';
                elseif ($intel['score'] >= 500) $intel['grade'] = 'C';
                elseif ($intel['score'] >= 300) $intel['grade'] = 'D';
                else $intel['grade'] = 'F';
            }
        } catch (Exception $e) {
            error_log('FairCalculator: UpGuard intelligence lookup failed: ' . $e->getMessage());
        }

        return $intel;
    }

    /**
     * The main calculation engine -- takes decrypted TPRM data and cranks out
     * a full FAIR risk assessment.
     *
     * When $vendorOnboardingId is provided, the calculator enriches the
     * assessment with real Shodan and UpGuard intelligence from the database
     * instead of relying solely on manual form inputs.
     *
     * The 8-step process:
     * 1. Pull security intelligence (Shodan + UpGuard) if vendor ID available
     * 2. Calculate TEF (how often are bad guys knocking on the door?)
     * 3. Calculate Vulnerability (how likely are the defenses to fail?)
     * 4. Calculate LEF (TEF x Vulnerability = how often do breaches happen?)
     * 5. Calculate Primary Loss (direct costs: breach response, fines, etc.)
     * 6. Calculate Secondary Loss (indirect costs: reputation, insurance hikes)
     * 7. Calculate ALE (LEF x Total Loss = annual expected damage in $$$)
     * 8. Apply risk modifiers + revenue cap
     * 9. Determine risk level and recommended insurance coverage
     */
    /**
     * Breach cost of $records records at $rate per record: the full rate up to the
     * scaling threshold, then sublinear growth (see RECORD-COUNT SCALING). Shared by
     * the calculator and the AI FAIR prompt so both price records the same way.
     */
    public static function recordBreachCost(int $records, float $rate): float
    {
        if ($records <= 0 || $rate <= 0) return 0.0;
        $d = self::getCalculationDefaults();
        $k = (int)$d['fair_record_scale_threshold'];
        $e = (float)$d['fair_record_scale_exponent'];
        if ($k <= 0 || $e >= 1.0 || $records <= $k) return $records * $rate;
        return $rate * $k * pow($records / $k, $e);
    }
}
