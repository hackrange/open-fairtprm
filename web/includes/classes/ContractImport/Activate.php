<?php
// ContractImportService: imported contracts waiting for activation, and activating them. A trait of
// ContractImportService: methods only; its constants stay on the class.

trait ContractImportActivate
{
    /**
     * Imported contracts $c may activate or delete (their own imports; administrators: all), oldest import first,
     * with the import row each came from and its Auto Attribution proposal.
     */
    public function inactive(array $c, int $limit = 500): array
    {
        [$w, $p] = ContractPolicy::inactiveSql($c, 'k');
        $rows = $this->db->fetchAll("SELECT k.id, k.title, k.contract_type, k.status, k.external_ref, k.restricted, k.counterparty_name, k.vendor_request_id,
                       k.parent_contract_id, k.requested_by, k.created_at, v.vendor_name, v.status AS vendor_status, u.full_name AS imported_by_name,
                       r.id AS row_id, r.batch_id, r.row_no, r.proposed_vendor_id, r.proposal, pv.vendor_name AS proposed_name, pv.vendor_domain AS proposed_domain,
                       pv.status AS proposed_status, pk.title AS parent_title, pk.inactive AS parent_inactive
                  FROM contracts k
                  LEFT JOIN contract_import_rows r ON r.contract_id = k.id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id
                  LEFT JOIN vendor_onboarding_requests pv ON pv.id = r.proposed_vendor_id
                  LEFT JOIN contracts pk ON pk.id = k.parent_contract_id
                  LEFT JOIN users u ON u.id = k.requested_by
                 WHERE $w ORDER BY r.batch_id, r.row_no, k.id LIMIT " . max(1, min(1000, $limit)), $p);
        foreach ($rows as &$r) $r['proposal'] = json_decode((string)$r['proposal'], true) ?: null;
        return $rows;
    }

    /** How many imported contracts wait for $c to activate them (the notice on the contracts list). */
    public function inactiveCount(array $c): int
    {
        [$w, $p] = ContractPolicy::inactiveSql($c, 'k');
        return (int)($this->db->fetchOne("SELECT COUNT(*) n FROM contracts k WHERE $w", $p)['n'] ?? 0);
    }

    /**
     * Activate imported contracts: from now on they are like any other contract (lists, renewals, notices, the
     * API), and their signed copies are filed with the vendor. A contract under a master that stays inactive is not
     * activated. Returns [activated ids, [id => error key]].
     */
    public function activate(array $c, array $ids): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) throw new InvalidArgumentException('contracts.act_err_none');
        $parent = [];
        foreach ($this->db->fetchAll("SELECT id, parent_contract_id p FROM contracts WHERE id IN (" . implode(',', $ids) . ")") as $r) $parent[(int)$r['id']] = (int)$r['p'];
        // Masters first, so their orders can be activated in the same step.
        $depth = function (int $id) use ($parent): int { $d = 0; $seen = []; while (!empty($parent[$id]) && isset($parent[$parent[$id]]) && !isset($seen[$id])) { $seen[$id] = 1; $id = $parent[$id]; $d++; } return $d; };
        usort($ids, fn($a, $b) => $depth($a) <=> $depth($b) ?: $a <=> $b);
        $done = []; $err = [];
        $sig = new ContractSignatureService($this->db, $this->svc);
        foreach ($ids as $id) {
            $this->db->beginTransaction();
            try {
                $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive, parent_contract_id FROM contracts WHERE id = :c FOR UPDATE", [':c' => $id]);
                if (!$k || !ContractPolicy::handlesInactive($c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
                if (empty($k['inactive'])) throw new RuntimeException('contracts.act_err_active');
                if ($k['parent_contract_id'] && (int)($this->db->fetchOne("SELECT inactive FROM contracts WHERE id = :p", [':p' => (int)$k['parent_contract_id']])['inactive'] ?? 0) === 1) {
                    throw new RuntimeException('contracts.act_err_parent');
                }
                $this->db->query("UPDATE contracts SET inactive = 0, activated_by = :u, activated_at = UTC_TIMESTAMP() WHERE id = :c", [':u' => (int)$c['uid'], ':c' => $id]);
                $this->svc->logEvent($id, $c, 'activated', []);
                $this->db->commit();
                $done[] = $id;
            } catch (Throwable $e) {
                $this->db->rollback();
                $m = $e->getMessage();
                if (!str_starts_with($m, 'contracts.')) { error_log('contract activate ' . $id . ': ' . $m); $m = 'contracts.err_generic'; }
                $err[$id] = $m;
                continue;
            }
            Auth::recordEvent((int)$c['uid'], 'contract_activated', 'contracts', $id, ['old' => ['inactive' => 1], 'new' => ['inactive' => 0]]);
            foreach ($this->db->fetchAll("SELECT id FROM contract_signature_requests WHERE contract_id = :c AND status = 'completed' AND vendor_document_id IS NULL", [':c' => $id]) as $s) {
                try {
                    $sig->fileWithVendor($c, $id, (int)$s['id']);
                } catch (Throwable $e) {
                    if ($e->getMessage() !== 'contracts.err_file_no_vendor') error_log('contract activate ' . $id . ': copy not filed: ' . $e->getMessage());
                }
            }
        }
        return [$done, $err];
    }
}
