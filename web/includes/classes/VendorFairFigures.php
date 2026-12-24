<?php
/**
 * VendorFairFigures: what a vendor's FAIR analysis says in the few figures a contract negotiation needs.
 *
 * The yearly loss is an average over many years; one incident costs far more. The suggested insurance therefore covers
 * one major incident, and never less than the organization's multiple of the yearly loss. Internal only: never for the
 * other party, the vendor portal or an AI prompt.
 *
 * Author: Tim Rice
 */
final class VendorFairFigures
{
    public function __construct(private Database $db, private Encryption $encryption) {}

    /** Administrators, Cyber TPRM and legal (who may open vendors' analyses read-only). */
    public static function mayRead(): bool
    {
        return Auth::getInstance()->isAdmin() || hasGroup(['administrator', 'cyber_tprm']) || (hasGroup('legal') && hasPermission('analysis.read'));
    }

    /** The latest completed analysis of the vendor, whoever made it: by name, else by domain. Null when there is none. */
    public function forVendor(int $vendorId): ?array
    {
        $vendor = $this->db->fetchOne('SELECT vendor_name, vendor_domain FROM vendor_onboarding_requests WHERE id = ?', [$vendorId]);
        if (!$vendor) return null;
        $row = null;
        foreach (['vendor_name', 'vendor_domain'] as $by) {
            if ($row || trim((string)$vendor[$by]) === '') continue;
            $row = $this->db->fetchOne("SELECT * FROM tprm_results WHERE status = 'completed' AND $by = ? ORDER BY COALESCE(completed_at, created_at) DESC, id DESC LIMIT 1", [$vendor[$by]]);
        }
        if (!$row) return null;
        foreach (['ale', 'loss_magnitude', 'loss_event_frequency', 'secondary_loss_magnitude', 'recommended_liability', 'cost_of_outage', 'business_impact', 'vendor_cyber_insurance_coverage',
            'data_sharing', 'data_classification', 'vulnerability_management', 'patch_management', 'access_controls', 'threat_intelligence', 'calc_factors'] as $f) {
            $row[$f] = !empty($row[$f]) ? (string)$this->encryption->decrypt($row[$f]) : '';
        }
        if (!is_numeric($row['ale']) || !is_numeric($row['loss_magnitude'])) return null;
        $ale = (float)$row['ale'];
        $incident = max((float)$row['loss_magnitude'], $ale);
        return ['id' => (int)$row['id'], 'on' => $row['completed_at'] ?? $row['updated_at'], 'risk' => (string)$row['risk_output'], 'ale' => $ale, 'incident' => $incident,
            'years' => (float)$row['loss_event_frequency'] > 0 ? 1 / (float)$row['loss_event_frequency'] : null,
            'insurance' => self::insurance($ale, $incident), 'outdated' => FairCalculator::recheckReasons($row) !== []];
    }

    /** One major incident or the organization's multiple of the yearly loss, whichever is more, as a limit that is sold. */
    public static function insurance(float $ale, float $incident): float
    {
        $need = max($incident, FairCalculator::calculateRecommendedLiability($ale));
        if ($need <= 0) return 0.0;
        $step = $need <= 10e6 ? 1e6 : 5e6;
        return ceil($need / $step) * $step;
    }
}
