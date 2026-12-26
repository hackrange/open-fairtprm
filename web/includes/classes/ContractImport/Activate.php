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
     * activated. The chosen agreements that belong together (a master and what is under it) are activated in one
     * step: all of them or none. Returns [activated ids, [id => error key]].
     */
    public function activate(array $c, array $ids): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) throw new InvalidArgumentException('contracts.act_err_none');
        $done = []; $err = [];
        foreach ($this->families($ids) as $family) {
            $at = 0;
            $this->db->beginTransaction();
            try {
                $in = implode(',', $family);
                // Locked in one order, so that two people activating at once wait for each other
                $this->db->fetchAll("SELECT id FROM contracts WHERE id IN ($in) ORDER BY id FOR UPDATE");
                $was = [];
                foreach ($family as $at) if (!$this->activateOne($c, $at)) $was[] = $at;
                // Checked at the end: a master of the family is active by now, whatever the order
                $bad = $this->db->fetchOne("SELECT k.id FROM contracts k JOIN contracts m ON m.id = k.parent_contract_id WHERE k.id IN ($in) AND m.inactive = 1 ORDER BY k.id LIMIT 1");
                if ($bad) { $at = (int)$bad['id']; throw new RuntimeException('contracts.act_err_parent'); }
                $this->db->commit();
                // Active before: said, and no reason to hold back the others
                foreach ($was as $id) $err[$id] = 'contracts.act_err_active';
                $family = array_values(array_diff($family, $was));
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollback();
                $m = $e->getMessage();
                if (!str_starts_with($m, 'contracts.')) { error_log('contract activate ' . $at . ': ' . $m); $m = 'contracts.err_generic'; }
                // The one that failed first, so that its reason is the one shown
                if ($at) $err[$at] = $m;
                foreach ($family as $id) $err[$id] ??= $at ? 'contracts.act_err_family' : $m;
                continue;
            }
            foreach ($family as $id) { $done[] = $id; $this->afterActivation($c, $id); }
        }
        return [$done, $err];
    }

    /** The chosen contracts in groups that hang together by their master agreements; ids ascending in each. */
    private function families(array $ids): array
    {
        sort($ids);
        $of = array_combine($ids, $ids);
        $root = function (int $x) use (&$of): int { while ($of[$x] !== $x) $x = $of[$x]; return $x; };
        foreach ($this->db->fetchAll("SELECT id, parent_contract_id p FROM contracts WHERE parent_contract_id IS NOT NULL AND id IN (" . implode(',', $ids) . ")") as $r) {
            if (isset($of[(int)$r['p']])) $of[$root((int)$r['id'])] = $root((int)$r['p']);
        }
        $out = [];
        foreach ($ids as $id) $out[$root($id)][] = $id;
        return array_values($out);
    }

    /** Inside the caller's transaction. False when it was active already. */
    private function activateOne(array $c, int $id): bool
    {
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive FROM contracts WHERE id = :c", [':c' => $id]);
        if (!$k || !ContractPolicy::handlesInactive($c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (empty($k['inactive'])) return false;
        $this->db->query("UPDATE contracts SET inactive = 0, activated_by = :u, activated_at = UTC_TIMESTAMP() WHERE id = :c", [':u' => (int)$c['uid'], ':c' => $id]);
        $this->svc->logEvent($id, $c, 'activated', []);
        return true;
    }

    /** What follows once it is saved: the audit log, and the signed copies go to the vendor's documents. */
    private function afterActivation(array $c, int $id): void
    {
        Auth::recordEvent((int)$c['uid'], 'contract_activated', 'contracts', $id, ['old' => ['inactive' => 1], 'new' => ['inactive' => 0]]);
        $sig = new ContractSignatureService($this->db, $this->svc);
        foreach ($this->db->fetchAll("SELECT id FROM contract_signature_requests WHERE contract_id = :c AND status = 'completed' AND vendor_document_id IS NULL", [':c' => $id]) as $s) {
            try {
                $sig->fileWithVendor($c, $id, (int)$s['id']);
            } catch (Throwable $e) {
                if ($e->getMessage() !== 'contracts.err_file_no_vendor') error_log('contract activate ' . $id . ': copy not filed: ' . $e->getMessage());
            }
        }
    }
}
