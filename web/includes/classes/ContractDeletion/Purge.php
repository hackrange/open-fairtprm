<?php
// ContractDeletionService: deleting inactive imports, the purge that removes a contract and writes its permanent
// record, and the emails. A trait of ContractDeletionService: methods only; its constants stay on the class.

trait ContractDeletionPurge
{
    /**
     * Delete imported contracts that are not activated yet: [deleted ids, [id => error key]]. Contracts under
     * another one in the same selection go first, so a master and its orders can be deleted together.
     */
    public function deleteInactive(array $c, array $ids, bool $accepted): array
    {
        if (!$accepted) throw new InvalidArgumentException('contracts.del_err_disclaimer');
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $done = []; $err = [];
        foreach ($this->childrenFirst($ids) as $id) {
            $this->db->beginTransaction();
            try {
                $k = $this->db->fetchOne("SELECT id, title, status, restricted, legal_owner_id, requested_by, inactive FROM contracts WHERE id = :c FOR UPDATE", [':c' => $id]);
                if (!$k || !ContractPolicy::handlesInactive($c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
                if (empty($k['inactive'])) throw new RuntimeException('contracts.del_err_active');
                if (($b = $this->blocker($id)) !== '') throw new RuntimeException($b);
                $this->purge($id, 'inactive_import', ['requested_by' => (int)$c['uid'], 'deleted_by' => (int)$c['uid'],
                    'reason' => 'Deleted before activation', 'disclaimers' => self::DISCLAIMER]);
                $this->db->commit();
                $done[] = $id;
                Auth::recordEvent((int)$c['uid'], 'contract_deleted_inactive', 'contracts', $id,
                                  ['old' => ['title' => (string)$k['title'], 'status' => (string)$k['status']], 'new' => ['disclaimer' => self::DISCLAIMER]]);
            } catch (Throwable $e) {
                $this->db->rollback();
                $this->noteHold($c, $id, $e);
                $m = $e->getMessage();
                $err[$id] = str_starts_with($m, 'contracts.') ? $m : 'contracts.err_generic';
                if (!str_starts_with($m, 'contracts.')) error_log('contract delete (inactive) ' . $id . ': ' . $m);
            }
        }
        return [$done, $err];
    }

    /** A row of an import failed half way: the inactive contract it made goes, with a record. System action. */
    public function purgeFailedImport(int $id, string $why): void
    {
        $this->db->beginTransaction();
        try {
            $k = $this->db->fetchOne("SELECT id, inactive FROM contracts WHERE id = :c FOR UPDATE", [':c' => $id]);
            if (!$k || empty($k['inactive']) || $this->blocker($id) !== '') { $this->db->commit(); return; }
            $this->purge($id, 'import_failed', ['reason' => mb_substr($why, 0, 500), 'disclaimers' => '']);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            error_log('contract import: could not remove the contract of a failed row ' . $id . ': ' . $e->getMessage());
            return;
        }
        Auth::recordEvent(null, 'contract_deleted_import_failed', 'contracts', $id, ['new' => ['reason' => $why]]);
    }

    /** Ids ordered so that a contract comes before its parent when both are in the list. */
    private function childrenFirst(array $ids): array
    {
        if (count($ids) < 2) return $ids;
        $parent = [];
        foreach ($this->db->fetchAll("SELECT id, parent_contract_id p FROM contracts WHERE id IN (" . implode(',', $ids) . ")") as $r) {
            $parent[(int)$r['id']] = (int)$r['p'];
        }
        $depth = function (int $id) use ($parent): int {
            $d = 0; $seen = [];
            while (!empty($parent[$id]) && isset($parent[$parent[$id]]) && !isset($seen[$id])) { $seen[$id] = true; $id = $parent[$id]; $d++; }
            return $d;
        };
        usort($ids, fn($a, $b) => $depth($b) <=> $depth($a) ?: $a <=> $b);
        return $ids;
    }

    /**
     * Remove a contract and everything that belongs to it; write its record first. Called inside a transaction
     * holding the contract row. Tables without a foreign key to contracts are cleared here, the rest cascade.
     */
    private function purge(int $id, string $kind, array $m): void
    {
        $k = $this->db->fetchOne("SELECT c.*, v.vendor_name FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id WHERE c.id = :c", [':c' => $id]);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        // The last word on legal holds: read with a lock, so a hold placed a moment ago counts.
        if (ContractHoldService::active($this->db, $id, true)) throw new RuntimeException(ContractHoldService::ERR_DELETE);
        if (!empty($m['deleted_by']) && $this->db->fetchOne("SELECT id FROM contract_holds WHERE contract_id = :c AND released_by = :u LIMIT 1", [':c' => $id, ':u' => (int)$m['deleted_by']])) {
            throw new RuntimeException('contracts.hold_err_releaser');
        }
        $files = [];
        foreach ($this->db->fetchAll("SELECT version_no, original_filename, file_size, sha256 FROM contract_versions WHERE contract_id = :c ORDER BY version_no", [':c' => $id]) as $v) {
            $files[] = ['version' => (int)$v['version_no'], 'name' => (string)$v['original_filename'], 'size' => (int)$v['file_size'], 'sha256' => (string)$v['sha256']];
        }
        foreach ($this->db->fetchAll("SELECT id, executed_sha256 FROM contract_signature_requests WHERE contract_id = :c AND executed_sha256 IS NOT NULL", [':c' => $id]) as $s) {
            $files[] = ['executed_copy' => (int)$s['id'], 'sha256' => (string)$s['executed_sha256']];
        }
        $events = (int)($this->db->fetchOne("SELECT COUNT(*) n FROM contract_events WHERE contract_id = :c", [':c' => $id])['n'] ?? 0);
        $this->db->insert('contract_deletions', [
            'contract_id' => $id, 'kind' => $kind, 'request_id' => $m['request_id'] ?? null,
            'title' => mb_substr((string)$k['title'], 0, 255), 'external_ref' => mb_substr((string)($k['external_ref'] ?? ''), 0, 100),
            'contract_type' => (string)$k['contract_type'], 'status' => (string)$k['status'], 'restricted' => (int)$k['restricted'],
            'vendor_request_id' => $k['vendor_request_id'] ?: null, 'vendor_name' => mb_substr((string)($k['vendor_name'] ?? ''), 0, 255),
            'counterparty_name' => mb_substr((string)($k['counterparty_name'] ?? ''), 0, 255), 'effective_date' => $k['effective_date'] ?: null,
            'expiration_date' => $k['expiration_date'] ?: null, 'contract_created_at' => $k['created_at'] ?? null,
            'requested_by' => $m['requested_by'] ?? null, 'reason' => (string)($m['reason'] ?? ''), 'deleted_by' => $m['deleted_by'] ?? null,
            'decision_note' => $m['decision_note'] ?? null, 'disclaimers' => (string)($m['disclaimers'] ?? ''),
            'files' => json_encode($files, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'event_count' => $events, 'deleted_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $p = [':c1' => $id, ':c2' => $id, ':c3' => $id];
        $this->db->query("DELETE FROM contract_relations WHERE source_contract_id = :c1 OR target_contract_id = :c2 OR scope_contract_id = :c3", $p);
        $this->db->query("DELETE FROM contract_terms WHERE contract_id = :c1 OR scope_contract_id = :c2", [':c1' => $id, ':c2' => $id]);
        $this->db->query("DELETE FROM contract_approvals WHERE contract_id = :c", [':c' => $id]);
        // An import row keeps its failure message; a row whose contract was deleted later says so.
        $this->db->query("UPDATE contract_import_rows SET contract_id = NULL" . ($kind === 'import_failed' ? '' : ", message = 'contracts.imp_row_deleted'")
                         . " WHERE contract_id = :c", [':c' => $id]);
        // Released holds stay as a record (contract_ref keeps the number of the contract).
        $this->db->query("UPDATE contract_holds SET contract_id = NULL WHERE contract_id = :c AND status = 'released'", [':c' => $id]);
        $this->db->query("DELETE FROM contracts WHERE id = :c", [':c' => $id]);
    }

    /** A deletion stopped by a legal hold goes on the audit log. */
    private function noteHold(array $c, int $cid, Throwable $e): void
    {
        if ($cid > 0 && $e->getMessage() === ContractHoldService::ERR_DELETE) ContractHoldService::refused((int)($c['uid'] ?? 0), 'contracts', $cid);
    }

    /** Email about a request: 'requested' to the people who may decide it, 'approved' or 'rejected' to its requester. */
    private function tell(int $reqId, string $what): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled()) return;
            $r = $this->db->fetchOne("SELECT r.*, u.full_name AS rq_name, u.email AS rq_email, d.full_name AS dc_name FROM contract_deletion_requests r
                                        LEFT JOIN users u ON u.id = r.requested_by LEFT JOIN users d ON d.id = r.decided_by WHERE r.id = :i", [':i' => $reqId]);
            if (!$r) return;
            $to = $what === 'requested' ? array_column($this->deciders($r), 'email') : [(string)$r['rq_email']];
            $text = $what === 'requested'
                ? $r['rq_name'] . ' asks for this contract to be deleted. It is deleted only when a second person agrees, by '
                  . ContractService::localTime((string)$r['expires_at']) . ' at the latest. Reason given: ' . $r['reason']
                : ($what === 'approved' ? $r['dc_name'] . ' agreed: the contract was deleted. A deletion record is kept.'
                                        : $r['dc_name'] . ' turned the deletion request down: ' . $r['decision_note']);
            $url = $what === 'approved' ? baseUrl('legal-contracts.php') : baseUrl('legal-contract.php?id=' . (int)$r['contract_id'] . '#deletion');
            foreach (array_filter(array_unique($to)) as $email) {
                $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => $what === 'requested' ? 'Contract deletion: your decision is needed' : ($what === 'approved' ? 'Contract deleted' : 'Contract deletion turned down'),
                    'contract_title' => (string)$r['contract_title'], 'what' => $text, 'party' => '-', 'renewal' => '-', 'notice_deadline' => '-',
                    'expiration' => '-', 'decision' => '-', 'value' => '-', 'contract_url' => $url,
                ], (string)$email);
            }
        } catch (Throwable $e) {
            error_log('Contract deletion email: ' . $e->getMessage());
        }
    }
}
