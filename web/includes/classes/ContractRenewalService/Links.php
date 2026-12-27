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
     * expiration within $within days, or already past one, soonest first. All of them: the page and the API cut them
     * into pages themselves and say how many there are.
     */
    public function upcoming(int $within = self::WINDOW_DAYS, ?string $today = null): array
    {
        $today = $today ?: self::today();
        $until = (new DateTime($today))->modify('+' . max(0, $within) . ' days')->format('Y-m-d');
        [$due, $dp] = self::due($until);
        [$vis, $vp] = ContractPolicy::actorScope('c');
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.status, c.counterparty_name, c.contract_value, c.currency,
                       c.effective_date, c.expiration_date, c.renewal_type, c.renewal_term_months, c.notice_period_days, c.notice_deadline,
                       c.renewal_decision, c.legal_owner_id, c.procurement_owner_id, c.external_ref, c.parent_contract_id,
                       v.vendor_name, o.full_name AS owner_name, po.full_name AS procurement_owner_name
                  FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                  LEFT JOIN users o ON o.id = c.legal_owner_id
                  LEFT JOIN users po ON po.id = c.procurement_owner_id
                 WHERE $due AND $vis
                 ORDER BY LEAST(COALESCE(c.notice_deadline, '9999-12-31'), COALESCE(c.expiration_date, '9999-12-31')), c.id", $dp + $vp);
        foreach ($rows as &$r) $r['standing'] = self::standing($r, $today);
        unset($r);
        usort($rows, fn($a, $b) => [$a['standing']['days'] ?? PHP_INT_MAX, (int)$a['id']] <=> [$b['standing']['days'] ?? PHP_INT_MAX, (int)$b['id']]);
        return $rows;
    }

    /** Where a row of upcoming() stands in its order, as a date that does not move with the day it is read. */
    public static function pageKey(array $r): string
    {
        return (string)($r['standing']['date'] ?? '') ?: '9999-12-31';
    }

    public function countUpcoming(?string $today = null): int
    {
        [$due, $dp] = self::due((new DateTime($today ?: self::today()))->modify('+' . self::WINDOW_DAYS . ' days')->format('Y-m-d'));
        [$vis, $vp] = ContractPolicy::actorScope('c');
        return (int)($this->db->fetchOne("SELECT COUNT(*) n FROM contracts c WHERE $due AND $vis", $dp + $vp)['n'] ?? 0);
    }

    /** In force, with a notice deadline or expiration up to this day. */
    private static function due(string $until): array
    {
        return ["c.status = 'executed' AND (c.expiration_date <= :u1 OR c.notice_deadline <= :u2)", [':u1' => $until, ':u2' => $until]];
    }

    /** The parent agreement and the agreements under this one. */
    public function related(int $contractId): array
    {
        $c = $this->db->fetchOne("SELECT parent_contract_id FROM contracts WHERE id = :id", [':id' => $contractId]);
        // Linked agreements the user may not open are left out: a visible child never names a restricted parent.
        [$v1, $p1] = ContractPolicy::actorScope('c');
        $parent = !empty($c['parent_contract_id']) ? $this->db->fetchOne(
            "SELECT c.id, c.title, c.contract_type, c.status, c.effective_date, c.expiration_date FROM contracts c WHERE c.id = :id AND $v1",
            [':id' => (int)$c['parent_contract_id']] + $p1) : null;
        [$v2, $p2] = ContractPolicy::actorScope('c');
        $children = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.status, c.effective_date, c.expiration_date
                  FROM contracts c WHERE c.parent_contract_id = :id AND $v2 ORDER BY c.effective_date IS NULL, c.effective_date, c.id", [':id' => $contractId] + $p2);
        return ['parent' => $parent ?: null, 'children' => $children, 'parent_hidden' => !empty($c['parent_contract_id']) && !$parent];
    }

    /** Agreements this one may sit under: not itself, not one of its own descendants. */
    public function parentCandidates(int $contractId, ?int $vendorId): array
    {
        $exclude = $contractId ? $this->descendants($contractId) : [];
        if ($contractId) $exclude[] = $contractId;
        [$vis, $vp] = ContractPolicy::actorScope('c');
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.vendor_request_id, v.vendor_name
                  FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                 WHERE c.status <> 'terminated' AND $vis ORDER BY (c.vendor_request_id <=> :v) DESC, c.title LIMIT 500",
                 [':v' => $vendorId ?: 0] + $vp);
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
        // Only an agreement the user may open can be chosen (an existing link to a hidden one is kept: Terms). An inactive
        // (imported, not activated) agreement is a parent only of another inactive contract, as an import makes them.
        $par = $this->db->fetchOne("SELECT id, restricted, legal_owner_id, inactive, requested_by FROM contracts WHERE id = :id", [':id' => $parentId]);
        if (!$par || !ContractPolicy::sees($this->db, ContractPolicy::actor(), $par)) throw new InvalidArgumentException('contracts.err_parent');
        if (!empty($par['inactive']) && (!$contractId || (int)($this->db->fetchOne("SELECT inactive FROM contracts WHERE id = :c", [':c' => $contractId])['inactive'] ?? 0) !== 1)) {
            throw new InvalidArgumentException('contracts.err_parent');
        }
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
