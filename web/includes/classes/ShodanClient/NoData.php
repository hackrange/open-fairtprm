<?php
// ShodanClient: The result for a vendor with no Shodan data. A trait of ShodanClient: methods only; its constants and
// properties stay on the class.

trait ShodanClientNoData
{
    /**
     * Builds a result when Shodan has no host data.
     * DNS checks still run; the other areas were not looked at and count as such.
     */
    private function buildNoDataResult(string $domain, array $ips, array $subdomains, array $dnsData): array
    {
        // Run email security analysis on DNS data alone
        // Pass false for allIpsBehindCdn since we have no IP data
        $emailResult = $this->analyzeEmailSecurity($dnsData, [], [], false);

        // Enrich email findings with domain context
        foreach ($emailResult['findings'] as &$f) {
            if (empty($f['subdomain'])) {
                $f['subdomain'] = $domain;
            }
        }
        unset($f);

        $categoryScores = [
            'tls_crypto'       => 50,
            'network_security' => 50,
            'app_hardening'    => 50,
            'vuln_exposure'    => 50,
            'email_security'   => $emailResult['score'],
        ];

        $categoryScores = $this->checkedCategories($categoryScores, $emailResult['findings']);
        $notApplicable = $emailResult['applies'] ? [] : ['email_security'];
        $finalScore = $this->computeWeightedScore($categoryScores, $emailResult['findings'], $notApplicable);

        $positiveCount = count(array_filter($emailResult['findings'], fn($f) => $f['type'] === 'positive'));
        $negativeCount = count(array_filter($emailResult['findings'], fn($f) => $f['type'] === 'negative'));

        $coverage = $this->coverageOf($categoryScores, $notApplicable);
        $trafficLight = $this->determineTrafficLight($emailResult['findings'], 0, $coverage);

        // Extract technologies from DNS data even with no host data
        $technologies = $this->extractTechnologies([], [], $dnsData, $domain);

        return [
            'score'              => $finalScore,
            'traffic_light'      => $trafficLight,
            'coverage'           => $coverage,
            'not_applicable'     => $notApplicable,
            'category_scores'    => $categoryScores,
            'positive_count'     => $positiveCount,
            'negative_count'     => $negativeCount,
            'subdomains_scanned' => $subdomains,
            'findings'           => $emailResult['findings'],
            'open_ports'         => [],
            'vulns'              => [],
            'services'           => [],
            'ip_addresses'       => $ips,
            'open_ports_count'   => 0,
            'vuln_count'         => 0,
            'critical_vulns'     => 0,
            'high_vulns'         => 0,
            'medium_vulns'       => 0,
            'low_vulns'          => 0,
            'dns_data'           => $dnsData,
            'technologies'       => $technologies,
        ];
    }
}
