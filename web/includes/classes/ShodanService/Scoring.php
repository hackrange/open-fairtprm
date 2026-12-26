<?php
// ShodanService: Scoring a vendor and a single domain. A trait of ShodanService: methods only; its constants and
// properties stay on the class.

trait ShodanServiceScoring
{
    /**
     * The main scoring method -- scores a vendor and stores everything.
     *
     * 1. Ask Shodan to score the domain (resolve, scan IPs, calculate)
     * 2. Apply waivers (filter out waived findings, recompute scores)
     * 3. Calculate grade using our configurable thresholds
     * 4. Store score + findings in the database
     * 5. Update the vendor's current_shodan_score
     *
     * Returns the score data array or null if scoring failed.
     */
    public function scoreVendor(int $vendorOnboardingId, string $domain, string $sourceTable = 'vendor_onboarding_requests'): ?array
    {
        if (!$this->isAvailable()) {
            return null;
        }

        // Score the primary domain independently
        $scoreData = $this->scoreSingleDomain($vendorOnboardingId, $domain);
        if (!$scoreData) {
            return null;
        }

        // Score each sister domain independently, one by one
        // (shadow_saas entries don't have sister domains)
        $sisterDomains = [];
        if ($sourceTable === 'vendor_onboarding_requests') {
            try {
                $vendor = $this->db->fetchOne(
                    'SELECT vendor_sisterdomains FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorOnboardingId]
                );
                if (!empty($vendor['vendor_sisterdomains'])) {
                    $sisterDomains = array_filter(
                        array_map('trim', explode("\n", $vendor['vendor_sisterdomains'])),
                        fn($d) => !empty($d)
                    );
                }
            } catch (Exception $e) {
                // Column may not exist yet on older deployments -- ignore
            }
        }

        $allScores = [$scoreData]; $domainCoverage = [strtolower(trim($domain)) => $scoreData['coverage'] ?? 0];
        foreach ($sisterDomains as $sister) {
            $sister = strtolower(trim($sister));
            if (empty($sister) || $sister === strtolower($domain)) {
                continue;
            }
            $sisterScore = $this->scoreSingleDomain($vendorOnboardingId, $sister);
            if ($sisterScore) {
                $allScores[] = $sisterScore; $domainCoverage[$sister] = $sisterScore['coverage'] ?? 0;
            }
        }

        // Aggregate scores from all domains into a combined vendor score
        if (count($allScores) > 1) {
            // Merge subdomains scanned
            $allSubdomains = [];
            foreach ($allScores as $s) {
                foreach ($s['subdomains_scanned'] ?? [] as $sub) {
                    if (!in_array($sub, $allSubdomains)) {
                        $allSubdomains[] = $sub;
                    }
                }
            }
            // Add sister domain roots to subdomains list
            foreach ($sisterDomains as $sd) {
                $sd = strtolower(trim($sd));
                if (!empty($sd) && !in_array($sd, $allSubdomains)) {
                    $allSubdomains[] = $sd;
                }
            }

            // Merge all findings, ports, vulns, services, IPs
            $mergedFindings = [];
            $mergedPorts = [];
            $mergedVulns = [];
            $mergedWaivedVulns = [];
            $mergedServices = [];
            $mergedIps = [];
            $totalOpenPorts = 0;
            $totalVulns = 0;
            $totalCritical = 0;
            $totalHigh = 0;
            $totalMedium = 0;
            $totalLow = 0;
            $totalPositive = 0;
            $totalNegative = 0;

            // Average category scores
            $categoryTotals = [];
            $categoryCounts = [];

            foreach ($allScores as $s) {
                $mergedFindings = array_merge($mergedFindings, $s['findings'] ?? []);
                $mergedPorts = array_merge($mergedPorts, $s['open_ports'] ?? []);
                $mergedVulns = array_merge($mergedVulns, $s['vulns'] ?? []);
                $mergedWaivedVulns = array_merge($mergedWaivedVulns, $s['waived_vulns'] ?? []);
                $mergedServices = array_merge($mergedServices, $s['services'] ?? []);
                foreach ($s['ip_addresses'] ?? [] as $ip) {
                    if (!in_array($ip, $mergedIps)) {
                        $mergedIps[] = $ip;
                    }
                }
                $totalOpenPorts += $s['open_ports_count'] ?? 0;
                $totalVulns += $s['vuln_count'] ?? 0;
                $totalCritical += $s['critical_vulns'] ?? 0;
                $totalHigh += $s['high_vulns'] ?? 0;
                $totalMedium += $s['medium_vulns'] ?? 0;
                $totalLow += $s['low_vulns'] ?? 0;
                $totalPositive += $s['positive_count'] ?? 0;
                $totalNegative += $s['negative_count'] ?? 0;
                if (!empty($s['category_scores'])) {
                    foreach ($s['category_scores'] as $cat => $catScore) {
                        $categoryTotals[$cat] = ($categoryTotals[$cat] ?? 0) + $catScore;
                        $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
                    }
                }
            }

            // Dedupe findings merged from primary + sister domain scoring passes.
            // Each scoring pass produces its own copy of aggregate signals like
            // "HSTS Enabled" or "WAF Detected" anchored at whichever subdomain it
            // happened to see first — so a plain array_merge kept both rows with
            // different anchors, inflating counts and doubling scoring points.
            //
            // Collapse by (category, signal). The anchor subdomain is cosmetic
            // because the richer "Observed Subdomains" list in proof already
            // carries the full set of detections. When duplicates collide, keep
            // the row with the richest proof AND merge the Observed Subdomains
            // lists so no detection info is lost across passes.
            if (!empty($mergedFindings)) {
                $dedup = [];
                foreach ($mergedFindings as $f) {
                    $key = ($f['category'] ?? '') . '|' . ($f['signal'] ?? '');
                    if (!isset($dedup[$key])) {
                        $dedup[$key] = $f;
                        continue;
                    }
                    // Collide: pick the row with more proof keys as the base,
                    // then union the Observed Subdomains lists from both rows.
                    $existing = $dedup[$key];
                    $existingProofCount = is_array($existing['proof'] ?? null) ? count($existing['proof']) : 0;
                    $incomingProofCount = is_array($f['proof'] ?? null) ? count($f['proof']) : 0;
                    $base  = ($incomingProofCount > $existingProofCount) ? $f : $existing;
                    $other = ($incomingProofCount > $existingProofCount) ? $existing : $f;

                    $baseProof  = is_array($base['proof'] ?? null) ? $base['proof'] : [];
                    $otherProof = is_array($other['proof'] ?? null) ? $other['proof'] : [];

                    $parseSubs = function($v) {
                        if (empty($v)) return [];
                        if (is_array($v)) return array_map('trim', $v);
                        return array_values(array_filter(array_map('trim', explode(',', (string)$v))));
                    };
                    $unionSubs = array_values(array_unique(array_merge(
                        $parseSubs($baseProof['Observed Subdomains'] ?? null),
                        $parseSubs($otherProof['Observed Subdomains'] ?? null),
                        // Include the anchor subdomains as well so nothing is dropped
                        !empty($base['subdomain']) ? [$base['subdomain']] : [],
                        !empty($other['subdomain']) ? [$other['subdomain']] : []
                    )));
                    if (!empty($unionSubs)) {
                        $baseProof['Observed Subdomains'] = implode(', ', $unionSubs);
                    }
                    $base['proof'] = $baseProof;
                    $dedup[$key] = $base;
                }
                $mergedFindings = array_values($dedup);

                // Recount positive/negative after dedupe so UI counts match reality
                $totalPositive = 0;
                $totalNegative = 0;
                foreach ($mergedFindings as $f) {
                    $type = $f['type'] ?? '';
                    if ($type === 'positive') $totalPositive++;
                    elseif ($type === 'negative') $totalNegative++;
                }
            }

            $avgCategories = [];
            foreach ($categoryTotals as $cat => $total) {
                $avgCategories[$cat] = (int)round($total / $categoryCounts[$cat]); // over the domains where it was looked at
            }
            // The main domain decides whether enough was seen: other domains cannot fill its gaps, nor take its grade away.
            // The score comes from the areas, so what a domain did not show lowers nothing.
            $coverage = $scoreData['coverage'] ?? 0;
            $notApplicable = array_values(array_diff($scoreData['not_applicable'] ?? [], array_keys($avgCategories)));
            $avgScore = $this->shodan->computeWeightedScore($avgCategories, $mergedFindings, $notApplicable);

            // The same rule as a single scan: the share of passed checks
            $trafficLight = ShodanClient::trafficLightFor((int)$totalPositive, (int)$totalNegative, (int)$totalCritical, $coverage);

            // Build the aggregated scoreData
            $scoreData = [
                'score' => $avgScore,
                'traffic_light' => $trafficLight,
                'coverage' => $coverage,
                'domain_coverage' => $domainCoverage,
                'not_applicable' => $notApplicable,
                'category_scores' => $avgCategories,
                'positive_count' => $totalPositive,
                'negative_count' => $totalNegative,
                'subdomains_scanned' => $allSubdomains,
                'findings' => $mergedFindings,
                'open_ports' => $mergedPorts,
                'vulns' => $mergedVulns,
                'waived_vulns' => $mergedWaivedVulns,
                'services' => $mergedServices,
                'ip_addresses' => $mergedIps,
                'open_ports_count' => $totalOpenPorts,
                'vuln_count' => $totalVulns,
                'critical_vulns' => $totalCritical,
                'high_vulns' => $totalHigh,
                'medium_vulns' => $totalMedium,
                'low_vulns' => $totalLow,
            ];

        }

        if ($sourceTable === 'vendor_onboarding_requests') $scoreData['traffic_light'] = $this->criticalDomainLight($scoreData['traffic_light'] ?? null, $vendorOnboardingId, $scoreData);

        // Too little seen: no grade, and the vendor has no current scanner score, so nothing is averaged or priced from it
        $scoreData['grade'] = $this->gradeOf($scoreData);

        // Only store history for vendor_onboarding_requests (shadow_saas
        // entries don't have corresponding FK rows in history tables)
        if ($sourceTable === 'vendor_onboarding_requests') {
            $this->storeScore($vendorOnboardingId, $domain, $scoreData);
        }

        // Update the vendor's current score with the aggregated result
        $this->updateCurrentScore($vendorOnboardingId, $scoreData['grade'] === null ? null : (int)$scoreData['score'], $sourceTable);

        // An outside rating whose source was switched off would stay in the average for good
        require_once __DIR__ . '/../SRSService.php';
        SRSService::removeSwitchedOffScore($this->db, $vendorOnboardingId, $sourceTable);

        return $scoreData;
    }

    /**
     * Score a single domain and return the results (without storing).
     * Each domain is scored independently to avoid cross-contamination
     * from shared IPs, CDN infrastructure, and finding misattribution.
     * Storage is handled by scoreVendor() after aggregation.
     */
    private function scoreSingleDomain(int $vendorOnboardingId, string $domain): ?array
    {
        $scoreData = $this->shodan->scoreVendor($domain);

        if (!$scoreData) {
            return null;
        }

        // Apply per-subdomain signal waivers before storing
        if ($this->hasWaiversTable()) {
            $scoreData = $this->applyWaivers($vendorOnboardingId, $scoreData);
        }

        // Apply vendor-wide CVE waivers (remove false positive CVEs from scoring)
        if ($this->hasCveWaiversTable()) {
            $scoreData = $this->applyCveWaivers($vendorOnboardingId, $scoreData);
        }

        return $scoreData;
    }
}
