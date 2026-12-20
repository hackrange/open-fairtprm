<?php
// ShodanService: CVE waivers: add, delete waived findings, remove, list, apply; applying finding waivers. A trait of
// ShodanService: methods only; its constants and properties stay on the class.

trait ShodanServiceCveWaivers
{
    public function hasCveWaiversTable(): bool
    {
        if ($this->cveWaiversTableCache !== null) {
            return $this->cveWaiversTableCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_cve_waivers'"
            );
            $this->cveWaiversTableCache = !empty($result);
        } catch (Exception $e) {
            $this->cveWaiversTableCache = false;
        }

        return $this->cveWaiversTableCache;
    }

    /**
     * Bulk-add CVE waivers for a vendor.
     * Returns ['added' => N, 'skipped' => N] counts.
     */
    public function addCveWaivers(int $vendorOnboardingId, array $cveIds, string $reason, string $waivedBy): array
    {
        if (!$this->hasCveWaiversTable()) {
            return ['added' => 0, 'skipped' => 0];
        }

        $added = 0;
        $skipped = 0;

        foreach ($cveIds as $cveId) {
            $cveId = strtoupper(trim($cveId));
            if (empty($cveId) || !preg_match('/^CVE-\d{4}-\d+$/', $cveId)) {
                continue;
            }

            try {
                $existing = $this->db->fetchOne(
                    'SELECT id FROM vendor_shodan_cve_waivers WHERE vendor_onboarding_id = :vid AND cve_id = :cve',
                    [':vid' => $vendorOnboardingId, ':cve' => $cveId]
                );

                if ($existing) {
                    $skipped++;
                    continue;
                }

                $this->db->insert('vendor_shodan_cve_waivers', [
                    'vendor_onboarding_id' => $vendorOnboardingId,
                    'cve_id' => $cveId,
                    'reason' => $reason ?: null,
                    'waived_by' => $waivedBy,
                ]);
                $added++;
            } catch (Exception $e) {
                error_log('Failed to add CVE waiver ' . $cveId . ': ' . $e->getMessage());
                $skipped++;
            }
        }

        // Delete waived CVE findings from the database
        if ($added > 0) {
            $this->deleteWaivedCveFindings($vendorOnboardingId);
        }

        return ['added' => $added, 'skipped' => $skipped];
    }

    /**
     * Delete CVE findings from vendor_shodan_findings that match active CVE waivers.
     * Removes them from the latest score's findings so they don't appear in search.
     */
    private function deleteWaivedCveFindings(int $vendorOnboardingId): void
    {
        try {
            $waivedCves = $this->getCveWaiversForVendor($vendorOnboardingId);
            if (empty($waivedCves)) return;

            $latestScore = $this->getLatestScore($vendorOnboardingId);
            if (!$latestScore) return;

            $scoreId = (int)$latestScore['id'];

            foreach ($waivedCves as $w) {
                // Delete vulnerability findings by cve_id
                $this->db->query(
                    'DELETE FROM vendor_shodan_findings
                     WHERE shodan_score_id = :sid AND cve_id = :cve',
                    [':sid' => $scoreId, ':cve' => $w['cve_id']]
                );
                // Delete category signal findings where service_name matches the CVE
                $this->db->query(
                    'DELETE FROM vendor_shodan_findings
                     WHERE shodan_score_id = :sid AND service_name = :cve AND category = :cat',
                    [':sid' => $scoreId, ':cve' => $w['cve_id'], ':cat' => 'vuln_exposure']
                );
            }
        } catch (Exception $e) {
            error_log('ShodanService: Failed to delete waived CVE findings: ' . $e->getMessage());
        }
    }

    /**
     * Remove a CVE waiver by its ID.
     */
    public function removeCveWaiver(int $waiverId): bool
    {
        if (!$this->hasCveWaiversTable()) {
            return false;
        }

        try {
            $this->db->delete('vendor_shodan_cve_waivers', 'id = :id', [':id' => $waiverId]);
            return true;
        } catch (Exception $e) {
            error_log('Failed to remove CVE waiver: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all CVE waivers for a vendor.
     */
    public function getCveWaiversForVendor(int $vendorOnboardingId): array
    {
        if (!$this->hasCveWaiversTable()) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT * FROM vendor_shodan_cve_waivers
             WHERE vendor_onboarding_id = :vid
             ORDER BY cve_id',
            [':vid' => $vendorOnboardingId]
        );
    }

    /**
     * Get all distinct CVE IDs for a vendor matching a prefix (e.g. "CVE-2007").
     * Searches the latest Shodan findings for this vendor.
     */
    public function getCveIdsForVendorByPrefix(int $vendorOnboardingId, string $prefix): array
    {
        try {
            $rows = $this->db->fetchAll(
                'SELECT DISTINCT vsf.cve_id
                 FROM vendor_shodan_findings vsf
                 INNER JOIN vendor_shodan_scores vss ON vss.id = vsf.shodan_score_id
                 INNER JOIN (
                     SELECT vendor_onboarding_id, MAX(id) AS latest_score_id
                     FROM vendor_shodan_scores
                     GROUP BY vendor_onboarding_id
                 ) latest ON latest.latest_score_id = vss.id
                 WHERE vss.vendor_onboarding_id = :vid
                   AND vsf.cve_id IS NOT NULL
                   AND vsf.cve_id LIKE :prefix
                 ORDER BY vsf.cve_id',
                [':vid' => $vendorOnboardingId, ':prefix' => $prefix . '%']
            );
            return array_column($rows, 'cve_id');
        } catch (Exception $e) {
            error_log('ShodanService: getCveIdsForVendorByPrefix error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Apply CVE waivers to score data during scoring.
     * Removes waived CVEs from the vulns array and recomputes vuln_exposure
     * category score, weighted final score, and traffic light.
     */
    public function applyCveWaivers(int $vendorOnboardingId, array $scoreData): array
    {
        if (!$this->hasCveWaiversTable()) {
            return $scoreData;
        }

        $waivers = $this->getCveWaiversForVendor($vendorOnboardingId);
        if (empty($waivers)) {
            return $scoreData;
        }

        $waivedCves = array_column($waivers, 'cve_id');
        $waivedLookup = array_flip($waivedCves);

        // Filter waived CVEs from vulns array
        $changed = false;
        if (!empty($scoreData['vulns'])) {
            $filtered = [];
            foreach ($scoreData['vulns'] as $vuln) {
                $cve = $vuln['cve_id'] ?? '';
                if (!empty($cve) && isset($waivedLookup[$cve])) {
                    $changed = true;
                    continue; // Skip waived CVEs
                }
                $filtered[] = $vuln;
            }
            $scoreData['vulns'] = $filtered;
        }

        // Also mark waived findings in the findings array (category signals)
        if (!empty($scoreData['findings'])) {
            foreach ($scoreData['findings'] as &$finding) {
                $signal = $finding['signal'] ?? '';
                if (!empty($signal) && isset($waivedLookup[$signal])) {
                    $finding['waived'] = true;
                    $changed = true;
                }
            }
            unset($finding);
        }

        if (!$changed) {
            return $scoreData;
        }

        // Recount vulns
        $criticalVulns = 0;
        $highVulns = 0;
        $mediumVulns = 0;
        $lowVulns = 0;
        foreach ($scoreData['vulns'] as $v) {
            $sev = strtolower($v['severity'] ?? 'unknown');
            if ($sev === 'critical') $criticalVulns++;
            elseif ($sev === 'high') $highVulns++;
            elseif ($sev === 'medium') $mediumVulns++;
            elseif ($sev === 'low') $lowVulns++;
        }
        $scoreData['vuln_count'] = count($scoreData['vulns']);
        $scoreData['critical_vulns'] = $criticalVulns;
        $scoreData['high_vulns'] = $highVulns;
        $scoreData['medium_vulns'] = $mediumVulns;
        $scoreData['low_vulns'] = $lowVulns;

        // Recompute category scores from non-waived findings
        $categoryPoints = [];
        $categoriesWithWaivedFindings = [];
        $positiveCount = 0;
        $negativeCount = 0;

        if (!empty($scoreData['findings'])) {
            foreach ($scoreData['findings'] as $f) {
                $cat = $f['category'] ?? '';
                if (!empty($f['waived'])) {
                    if (!empty($cat)) {
                        $categoriesWithWaivedFindings[$cat] = true;
                    }
                    continue;
                }
                if (!empty($cat)) {
                    $categoryPoints[$cat][] = (int)($f['points'] ?? 0);
                }
                if (($f['type'] ?? '') === 'positive') $positiveCount++;
                elseif (($f['type'] ?? '') === 'negative') $negativeCount++;
            }
        }

        $categoryScores = $scoreData['category_scores'] ?? [];
        foreach ($categoryPoints as $cat => $points) {
            $score = 50;
            foreach ($points as $p) $score += $p;
            $categoryScores[$cat] = max(0, min(100, $score));
        }

        // Handle categories where ALL findings were waived (no non-waived points collected)
        foreach ($categoriesWithWaivedFindings as $cat => $_) {
            if (!isset($categoryPoints[$cat])) {
                // All findings in this category are waived — score = baseline 50
                $score = 50;
                // For vuln_exposure with 0 remaining vulns, add the no_cves bonus
                if ($cat === 'vuln_exposure' && ($scoreData['vuln_count'] ?? 0) === 0) {
                    $score += $this->shodan->getSignalPoints('vuln_exposure', 'no_cves');
                }
                $categoryScores[$cat] = max(0, min(100, $score));
            }
        }

        $scoreData['category_scores'] = $categoryScores;
        $scoreData['positive_count'] = $positiveCount;
        $scoreData['negative_count'] = $negativeCount;
        $scoreData['score'] = $this->shodan->computeWeightedScore($categoryScores, $scoreData['findings']);
        $scoreData['traffic_light'] = $this->shodan->computeTrafficLight($categoryScores, $scoreData['findings']);

        return $scoreData;
    }

    /**
     * Get waivers for a vendor by vendor_onboarding_id, with vendor info included.
     * Used by the admin waiver search.
     */
    public function getWaiversForVendorWithInfo(int $vendorOnboardingId): array
    {
        if (!$this->hasWaiversTable()) {
            return [];
        }

        return $this->db->fetchAll(
            'SELECT w.*, v.vendor_name, v.vendor_domain
             FROM vendor_shodan_waivers w
             JOIN vendor_onboarding_requests v ON v.id = w.vendor_onboarding_id
             WHERE w.vendor_onboarding_id = :vid
             ORDER BY w.category, w.subdomain, w.signal_name',
            [':vid' => $vendorOnboardingId]
        );
    }

    /**
     * Check if a specific finding is waived for a vendor + subdomain.
     */
    public function isWaived(int $vendorOnboardingId, string $signalName, string $subdomain): bool
    {
        if (!$this->hasWaiversTable()) {
            return false;
        }

        $result = $this->db->fetchOne(
            'SELECT 1 AS ok FROM vendor_shodan_waivers
             WHERE vendor_onboarding_id = :vid AND signal_name = :sig AND subdomain = :sub',
            [':vid' => $vendorOnboardingId, ':sig' => $signalName, ':sub' => $subdomain]
        );

        return !empty($result);
    }

    /**
     * Apply waivers to score data: mark waived findings and recompute category scores.
     * Waived findings remain in the data (for display with "Waived" badge) but
     * their points are excluded from scoring.
     */
    private function applyWaivers(int $vendorOnboardingId, array $scoreData): array
    {
        $waivers = $this->getWaiversForVendor($vendorOnboardingId);
        if (empty($waivers)) {
            return $scoreData;
        }

        // Build lookup: category -> signal_name -> [subdomain1, subdomain2, ...]
        $waiverLookup = [];
        foreach ($waivers as $w) {
            $waiverLookup[$w['signal_name']][$w['subdomain']] = true;
        }

        $waived = false;
        $positiveCount = 0;
        $negativeCount = 0;

        // Mark waived findings and collect non-waived points per category
        $categoryPoints = []; // category => [points1, points2, ...]
        if (!empty($scoreData['findings'])) {
            foreach ($scoreData['findings'] as &$finding) {
                $signal = $finding['signal'] ?? '';
                $subdomain = $finding['subdomain'] ?? '';

                if (!empty($signal) && isset($waiverLookup[$signal][$subdomain])) {
                    $finding['waived'] = true;
                    $waived = true;
                } else {
                    $finding['waived'] = false;
                    $cat = $finding['category'] ?? '';
                    if (!empty($cat)) {
                        $categoryPoints[$cat][] = (int)($finding['points'] ?? 0);
                    }
                    // Count non-waived findings for positive/negative counts
                    if (($finding['type'] ?? '') === 'positive') {
                        $positiveCount++;
                    } elseif (($finding['type'] ?? '') === 'negative') {
                        $negativeCount++;
                    }
                }
            }
            unset($finding);
        }

        if (!$waived) {
            return $scoreData;
        }

        // Recompute category scores from non-waived findings (baseline 50, clamp 0-100)
        $categoryScores = $scoreData['category_scores'] ?? [];
        foreach ($categoryPoints as $cat => $points) {
            $score = 50;
            foreach ($points as $p) {
                $score += $p;
            }
            $categoryScores[$cat] = max(0, min(100, $score));
        }

        // For categories that had all findings waived, check if they had any findings at all
        $allCategories = ['tls_crypto', 'network_security', 'app_hardening', 'vuln_exposure', 'email_security'];
        foreach ($allCategories as $cat) {
            if (!isset($categoryPoints[$cat])) {
                // Check if this category had any findings (all waived)
                $hadFindings = false;
                foreach ($scoreData['findings'] as $f) {
                    if (($f['category'] ?? '') === $cat) {
                        $hadFindings = true;
                        break;
                    }
                }
                if ($hadFindings) {
                    // All findings in this category were waived -> baseline 50
                    $categoryScores[$cat] = 50;
                }
            }
        }

        $scoreData['category_scores'] = $categoryScores;
        $scoreData['positive_count'] = $positiveCount;
        $scoreData['negative_count'] = $negativeCount;

        // Recompute weighted final score (with clean posture bonus)
        $scoreData['score'] = $this->shodan->computeWeightedScore($categoryScores, $scoreData['findings']);

        // Recompute traffic light
        $scoreData['traffic_light'] = $this->shodan->computeTrafficLight($categoryScores, $scoreData['findings']);

        return $scoreData;
    }
}
