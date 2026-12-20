<?php
// ContractRenewalService: Upcoming renewals, related, parent and descendant contracts, and who may manage renewals. A
// trait of ContractRenewalService: methods only; its constants and properties stay on the class.

trait ContractRenewalServiceLinks
{

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /**
     * Contracts to work on: in force (executed) with a notice deadline or
     * expiration within $within days, or already past one, soonest first.
     */
    public function upcoming(int $within = self::WINDOW_DAYS, ?string $today = null): array
    {
        $today = $today ?: self::today();
        $until = (new DateTime($today))->modify('+' . max(0, $within) . ' days')->format('Y-m-d');
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.status, c.counterparty_name, c.contract_value, c.currency,
                       c.effective_date, c.expiration_date, c.renewal_type, c.renewal_term_months, c.notice_period_days, c.notice_deadline,
                       c.renewal_decision, c.legal_owner_id, c.procurement_owner_id, c.external_ref, c.parent_contract_id,
                       v.vendor_name, o.full_name AS owner_name, po.full_name AS procurement_owner_name
                  FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                  LEFT JOIN users o ON o.id = c.legal_owner_id
                  LEFT JOIN users po ON po.id = c.procurement_owner_id
                 WHERE c.status = 'executed'
                   AND ((c.expiration_date IS NOT NULL AND c.expiration_date <= :u1)
                     OR (c.notice_deadline IS NOT NULL AND c.notice_deadline <= :u2))
                 ORDER BY LEAST(COALESCE(c.notice_deadline, '9999-12-31'), COALESCE(c.expiration_date, '9999-12-31')), c.id
                 LIMIT 2000", [':u1' => $until, ':u2' => $until]);
        foreach ($rows as &$r) $r['standing'] = self::standing($r, $today);
        unset($r);
        usort($rows, fn($a, $b) => [$a['standing']['days'] ?? PHP_INT_MAX, (int)$a['id']] <=> [$b['standing']['days'] ?? PHP_INT_MAX, (int)$b['id']]);
        return $rows;
    }

    public function countUpcoming(?string $today = null): int
    {
        return count($this->upcoming(self::WINDOW_DAYS, $today));
    }

    /** The parent agreement and the agreements under this one. */
    public function related(int $contractId): array
    {
        $c = $this->db->fetchOne("SELECT parent_contract_id FROM contracts WHERE id = :id", [':id' => $contractId]);
        $parent = !empty($c['parent_contract_id']) ? $this->db->fetchOne(
            "SELECT id, title, contract_type, status, effective_date, expiration_date FROM contracts WHERE id = :id",
            [':id' => (int)$c['parent_contract_id']]) : null;
        $children = $this->db->fetchAll("SELECT id, title, contract_type, status, effective_date, expiration_date
                  FROM contracts WHERE parent_contract_id = :id ORDER BY effective_date IS NULL, effective_date, id", [':id' => $contractId]);
        return ['parent' => $parent ?: null, 'children' => $children];
    }

    /** Agreements this one may sit under: not itself, not one of its own descendants. */
    public function parentCandidates(int $contractId, ?int $vendorId): array
    {
        $exclude = $contractId ? $this->descendants($contractId) : [];
        if ($contractId) $exclude[] = $contractId;
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.vendor_request_id, v.vendor_name
                  FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                 WHERE c.status <> 'terminated' ORDER BY (c.vendor_request_id <=> :v) DESC, c.title LIMIT 500",
                 [':v' => $vendorId ?: 0]);
        return array_values(array_filter($rows, fn($r) => !in_array((int)$r['id'], $exclude, true)));
    }

    private function descendants(int $id): array
    {
        $out = [];
        $frontier = [$id];
        for ($depth = 0; $frontier && $depth < 20; $depth++) {
            $in = implode(',', array_map('intval', $frontier));
            $frontier = array_map('intval', array_column($this->db->fetchAll("SELECT id FROM contracts WHERE parent_contract_id IN ($in)"), 'id'));
            $frontier = array_values(array_diff($frontier, $out));
            $out = array_merge($out, $frontier);
        }
        return $out;
    }

    /** Check a parent choice: exists, is not the contract, makes no loop. */
    public function validParent(int $contractId, int $parentId): ?int
    {
        if ($parentId <= 0) return null;
        if (!$this->db->fetchOne("SELECT id FROM contracts WHERE id = :id", [':id' => $parentId])) throw new InvalidArgumentException('contracts.err_parent');
        if ($contractId) {
            // Walk up from the proposed parent: reaching this contract means a loop.
            $seen = [];
            for ($at = $parentId; $at > 0 && !isset($seen[$at]); ) {
                if ($at === $contractId) throw new InvalidArgumentException('contracts.err_parent_loop');
                $seen[$at] = true;
                $r = $this->db->fetchOne("SELECT parent_contract_id p FROM contracts WHERE id = :id", [':id' => $at]);
                $at = (int)($r['p'] ?? 0);
            }
        }
        return $parentId;
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /** Who may change renewal terms and decide: legal side or procurement. */
    public static function canManage(array $c): bool
    {
        return ContractService::isLegalSide($c) || !empty($c['procurement']);
    }
}
