<?php
// VendorPrivacyService: Reviews for a domain and run statistics. A trait of VendorPrivacyService: methods only; its
// constants and properties stay on the class.

trait VendorPrivacyServiceStats
{
    /** Reviews keyed by domain for a list of (un-normalized) domains. */
    public static function reviewsFor(Database $db, array $domains): array
    {
        $norm = array_values(array_unique(array_filter(array_map([self::class, 'normDomain'], $domains))));
        if (!$norm) return [];
        $out = [];
        foreach (array_chunk($norm, 500) as $chunk) {
            $ph = []; $p = [];
            foreach ($chunk as $i => $d) { $ph[] = ":d{$i}"; $p[":d{$i}"] = $d; }
            try {
                foreach ($db->fetchAll('SELECT * FROM vendor_privacy_reviews WHERE domain IN (' . implode(',', $ph) . ')', $p) as $r) $out[$r['domain']] = $r;
            } catch (Throwable $e) {
                return [];
            }
        }
        return $out;
    }

    /** Admin-page numbers: coverage, measured cost per vendor, spend, projections. */
    public function stats(): array
    {
        $scope = count($this->scope());
        $r = $this->db->fetchOne("SELECT COUNT(*) n, SUM(status='ok') ok, SUM(status='unknown') unk, SUM(status='error') err,
                                  SUM(privacy_risk='High') ph, SUM(sharing_risk='High') sh, SUM(next_due_at <= :now) due
                                  FROM vendor_privacy_reviews", [':now' => date('Y-m-d H:i:s')]);
        // Measured cost of one full AI review (policy read, plus search when used).
        $c = $this->db->fetchOne("SELECT COUNT(*) n, AVG(last_cost_usd) avg_cost FROM vendor_privacy_reviews WHERE model IS NOT NULL AND last_cost_usd IS NOT NULL");
        $tok = $this->db->fetchOne("SELECT AVG(input_tokens) i, AVG(output_tokens) o, SUM(estimated) est, COUNT(*) n FROM ai_usage_log WHERE feature = 'vendor_privacy' AND outcome = 'ok'");
        $m30 = $this->db->fetchOne("SELECT COALESCE(SUM(cost_usd),0) c, COUNT(*) calls FROM ai_usage_log WHERE feature = 'vendor_privacy' AND ran_at >= :since", [':since' => date('Y-m-d H:i:s', time() - 30 * 86400)]);
        $p = $this->prices();
        $measured = (int)($c['n'] ?? 0) > 0;
        $perVendor = $measured ? (float)$c['avg_cost'] : AIPlatformService::costOf(self::EST_INPUT_TOKENS, self::EST_OUTPUT_TOKENS, 0, $p);
        $reviewed = (int)($r['n'] ?? 0);
        return [
            'scope' => $scope, 'reviewed' => $reviewed, 'ok' => (int)$r['ok'], 'unknown' => (int)$r['unk'], 'errors' => (int)$r['err'],
            'privacy_high' => (int)$r['ph'], 'sharing_high' => (int)$r['sh'],
            'due' => (int)$r['due'] + max(0, $scope - $reviewed),
            'measured' => $measured, 'measured_n' => (int)($c['n'] ?? 0),
            'avg_in' => (int)round((float)($tok['i'] ?? 0)), 'avg_out' => (int)round((float)($tok['o'] ?? 0)),
            'estimated_tokens' => (int)($tok['est'] ?? 0) > 0,
            'cost_per_vendor' => $perVendor,
            'first_pass' => $perVendor * $scope,
            'spend_30d' => (float)$m30['c'], 'calls_30d' => (int)$m30['calls'],
            'prices' => $p, 'model' => $this->effectiveModel(),
        ];
    }
}
