<?php
// ShodanService: Storing a score with its findings. A trait of ShodanService: methods only; its constants and
// properties stay on the class.

trait ShodanServiceStore
{
    /**
     * Stores a score record and its individual findings in the database.
     * The score goes into vendor_shodan_scores, and each finding (port, CVE,
     * service, category signal) gets its own row in vendor_shodan_findings.
     */
    private function storeScore(int $vendorOnboardingId, string $domain, array $scoreData): void
    {
        $scoreRow = [
            'vendor_onboarding_id' => $vendorOnboardingId,
            'vendor_domain' => $domain,
            'score' => $scoreData['score'],
            'score_grade' => $scoreData['grade'],
            'open_ports_count' => $scoreData['open_ports_count'] ?? 0,
            'vuln_count' => $scoreData['vuln_count'] ?? 0,
            'critical_vulns' => $scoreData['critical_vulns'] ?? 0,
            'high_vulns' => $scoreData['high_vulns'] ?? 0,
            'medium_vulns' => $scoreData['medium_vulns'] ?? 0,
            'low_vulns' => $scoreData['low_vulns'] ?? 0,
            'ip_addresses' => !empty($scoreData['ip_addresses']) ? json_encode($scoreData['ip_addresses']) : null,
            'scored_at' => date('Y-m-d H:i:s'),
        ];

        // Enhanced columns (added by migrate_06) -- only include if DB columns exist
        $enhancedColumnsExist = $this->hasEnhancedColumns();
        if ($enhancedColumnsExist) {
            if (isset($scoreData['category_scores'])) {
                $scoreRow['category_scores'] = json_encode($scoreData['category_scores']);
            }
            if (isset($scoreData['traffic_light'])) {
                $scoreRow['traffic_light'] = $scoreData['traffic_light'];
            }
            if (isset($scoreData['coverage'])) {
                $scoreRow['coverage'] = $scoreData['coverage'];
            }
            $scoreRow['not_applicable'] = implode(',', $scoreData['not_applicable'] ?? []) ?: null;
            if (isset($scoreData['domain_coverage'])) {
                $scoreRow['domain_coverage'] = json_encode($scoreData['domain_coverage']);
            }
            if (isset($scoreData['positive_count'])) {
                $scoreRow['positive_count'] = $scoreData['positive_count'];
            }
            if (isset($scoreData['negative_count'])) {
                $scoreRow['negative_count'] = $scoreData['negative_count'];
            }
            if (isset($scoreData['subdomains_scanned'])) {
                $scoreRow['subdomains_scanned'] = json_encode($scoreData['subdomains_scanned']);
            }
        }

        $scoreId = $this->db->insert('vendor_shodan_scores', $scoreRow);

        if (!$scoreId) {
            return;
        }

        // Store enhanced findings (category-based signals from the scoring engine)
        if ($enhancedColumnsExist && !empty($scoreData['findings'])) {
            foreach ($scoreData['findings'] as $finding) {
                $findingType = $finding['category'] ?? 'positive_signal';
                // Map category to finding_type ENUM
                $validTypes = ['tls_crypto', 'network_security', 'app_hardening', 'email_security'];
                if (!in_array($findingType, $validTypes)) {
                    $findingType = ($finding['type'] ?? 'positive') === 'positive' ? 'positive_signal' : 'negative_signal';
                }

                $findingRow = [
                    'shodan_score_id' => $scoreId,
                    'finding_type'    => $findingType,
                    'ip_address'      => $finding['ip'] ?? null,
                    'port'            => $finding['port'] ?? null,
                    'service_name'    => $finding['signal'] ?? null,
                    'description'     => ($finding['label'] ?? '') . ': ' . ($finding['description'] ?? ''),
                    'severity'        => $finding['type'] === 'negative' ? 'negative' : 'positive',
                    'signal_type'     => $finding['type'] ?? null,
                    'category'        => $finding['category'] ?? null,
                    'points'          => $finding['points'] ?? null,
                    'confidence'      => $finding['confidence'] ?? null,
                    'subdomain'       => $finding['subdomain'] ?? null,
                ];
                if ($this->hasProofColumn() && !empty($finding['proof'])) {
                    $findingRow['proof'] = json_encode($finding['proof']);
                }
                $this->db->insert('vendor_shodan_findings', $findingRow);
            }
        }

        // Store open port findings
        if (!empty($scoreData['open_ports'])) {
            foreach ($scoreData['open_ports'] as $port) {
                $row = [
                    'shodan_score_id' => $scoreId,
                    'finding_type' => 'open_port',
                    'ip_address' => $port['ip'] ?? null,
                    'port' => $port['port'] ?? null,
                    'description' => ($port['is_high_risk'] ?? false) ? 'High-risk port' : 'Open port',
                ];
                if ($enhancedColumnsExist) {
                    $row['signal_type'] = ($port['is_high_risk'] ?? false) ? 'negative' : null;
                    $row['category'] = 'network_security';
                    $row['subdomain'] = $port['subdomain'] ?? null;
                }
                $this->db->insert('vendor_shodan_findings', $row);
            }
        }

        // Store vulnerability findings, waived ones too: a waiver hides a finding, it does not remove the evidence
        $vulns = array_merge($scoreData['vulns'] ?? [], $scoreData['waived_vulns'] ?? []);
        if ($vulns) {
            $hasVerifiedCol = $this->hasVerifiedColumn();
            foreach ($vulns as $vuln) {
                // Shodan-confirmed vs. version-inferred. Inferred CVEs are surfaced
                // but excluded from scoring, so mark them low-confidence for the UI.
                $isVerified = !empty($vuln['verified']);
                $row = [
                    'shodan_score_id' => $scoreId,
                    'finding_type' => 'vulnerability',
                    'ip_address' => $vuln['ip'] ?? null,
                    'port' => $vuln['port'] ?? null,
                    'cve_id' => $vuln['cve_id'] ?? null,
                    'cvss_score' => $vuln['cvss'] ?? null,
                    'description' => $vuln['severity'] ?? 'Unknown severity',
                ];
                if ($enhancedColumnsExist) {
                    $row['severity'] = $vuln['severity'] ?? null;
                    $row['signal_type'] = 'negative';
                    $row['category'] = 'vuln_exposure';
                    $row['subdomain'] = $vuln['subdomain'] ?? null;
                    $row['confidence'] = $isVerified ? 'high' : 'low';
                }
                if ($hasVerifiedCol) {
                    $row['verified'] = $isVerified ? 1 : 0;
                }
                $this->db->insert('vendor_shodan_findings', $row);
            }
        }

        // Store service findings
        if (!empty($scoreData['services'])) {
            foreach ($scoreData['services'] as $service) {
                $row = [
                    'shodan_score_id' => $scoreId,
                    'finding_type' => 'service',
                    'ip_address' => $service['ip'] ?? null,
                    'port' => $service['port'] ?? null,
                    'protocol' => $service['protocol'] ?? null,
                    'service_name' => $service['service_name'] ?? null,
                    'description' => isset($service['version']) ? $service['service_name'] . ' ' . $service['version'] : null,
                ];
                if ($enhancedColumnsExist) {
                    $row['subdomain'] = $service['subdomain'] ?? null;
                }
                $this->db->insert('vendor_shodan_findings', $row);
            }
        }

        // Store technology fingerprints for 4th Party Risk
        if (!empty($scoreData['technologies'])) {
            $this->storeTechnologies($vendorOnboardingId, $domain, $scoreData['technologies']);
        }

        // Clean up old scores beyond retention limit (findings cascade-delete)
        $this->cleanupOldScores($vendorOnboardingId);
    }
}
