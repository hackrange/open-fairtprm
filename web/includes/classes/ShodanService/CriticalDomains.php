<?php
// ShodanService: business-critical domains of a vendor. A trait of ShodanService: methods only.

trait ShodanServiceCriticalDomains
{
    /** The vendor's other domains, one per line in the vendor record. */
    public static function otherDomains(array $vendor): array
    {
        $main = strtolower(trim((string)($vendor['vendor_domain'] ?? '')));
        $all = array_map(fn($d) => strtolower(trim($d)), explode("\n", (string)($vendor['vendor_sisterdomains'] ?? '')));
        return array_values(array_unique(array_filter($all, fn($d) => $d !== '' && $d !== $main)));
    }

    /** Those an administrator marked as business-critical; one that was removed from the vendor since no longer counts. */
    public static function criticalDomains(array $vendor): array
    {
        return array_values(array_intersect(self::otherDomains($vendor), explode("\n", (string)($vendor['critical_domains'] ?? ''))));
    }

    /** The business-critical domains a scan could not check enough. $score: a stored or fresh scan. */
    public static function uncheckedCritical(array $vendor, array $score): array
    {
        $share = $score['domain_coverage'] ?? []; $share = is_array($share) ? $share : (json_decode((string)$share, true) ?: []);
        return array_values(array_filter(self::criticalDomains($vendor), fn($d) => (int)($share[$d] ?? 0) < ShodanClient::MIN_COVERAGE));
    }

    /** No green light while a business-critical domain could not be checked enough. */
    private function criticalDomainLight(?string $light, int $vendorId, array $score): ?string
    {
        if ($light !== 'green') return $light;
        $vendor = $this->db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
        return $vendor && self::uncheckedCritical($vendor, $score) ? 'yellow' : $light;
    }

    /** Save which domains are business-critical and set the light of the latest scan by it. Returns what was saved. */
    public function saveCriticalDomains(int $vendorId, array $domains): array
    {
        $vendor = $this->db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]) ?: [];
        $domains = array_map(fn($d) => is_string($d) ? strtolower(trim($d)) : '', $domains);
        $saved = array_values(array_intersect(self::otherDomains($vendor), $domains));
        $this->storeCritical($vendorId, $saved);
        return $saved;
    }

    /** All domains of a vendor record as they are compared: www., https:// and capitals make no other domain. */
    private static function allDomains(array $vendor): array
    {
        $all = array_map('normalizeVendorDomain', array_merge([$vendor['vendor_domain'] ?? ''], explode("\n", (string)($vendor['vendor_sisterdomains'] ?? ''))));
        $all = array_values(array_unique(array_filter($all, fn($d) => $d !== ''))); sort($all);
        return $all;
    }

    /**
     * A vendor record was saved; $before is the record as it was. When its domains are others now, marks of removed
     * domains go too (audited), and the light follows at once.
     */
    public function domainsChanged(int $vendorId, ?int $userId, array $before): void
    {
        $vendor = $this->db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
        if (!$vendor || self::allDomains($vendor) === self::allDomains($before)) return;
        // Hosts of a domain that is no longer the vendor's belong to somebody else
        $mine = self::allDomains($vendor);
        foreach ($this->db->fetchAll('SELECT DISTINCT vendor_domain FROM vendor_subdomain_scores WHERE vendor_onboarding_id = :id', [':id' => $vendorId]) as $row) {
            if (!in_array(normalizeVendorDomain($row['vendor_domain']), $mine, true)) {
                $this->db->delete('vendor_subdomain_scores', 'vendor_onboarding_id = :id AND vendor_domain = :d', [':id' => $vendorId, ':d' => $row['vendor_domain']]);
            }
        }
        if (($vendor['critical_domains'] ?? '') === '') return;
        $old = explode("\n", $vendor['critical_domains']); $kept = self::criticalDomains($vendor);
        if (count($old) === count($kept)) return;
        $this->storeCritical($vendorId, $kept);
        Auth::getInstance()->audit($userId, 'vendor_critical_domains_updated', 'vendor_onboarding_requests', $vendorId, ['old' => ['critical_domains' => $old], 'new' => ['critical_domains' => $kept, 'reason' => 'domain removed from the vendor']]);
    }

    private function storeCritical(int $vendorId, array $saved): void
    {
        $this->db->update('vendor_onboarding_requests', ['critical_domains' => $saved ? implode("\n", $saved) : null], 'id = :id', [':id' => $vendorId]);
        $s = $this->getLatestScore($vendorId);
        if ($s && !empty($s['traffic_light'])) {
            $light = ShodanClient::trafficLightFor((int)$s['positive_count'], (int)$s['negative_count'], (int)$s['critical_vulns'], isset($s['coverage']) ? (int)$s['coverage'] : null);
            $this->db->update('vendor_shodan_scores', ['traffic_light' => $this->criticalDomainLight($light, $vendorId, $s)], 'id = :id', [':id' => $s['id']]);
        }
    }
}
