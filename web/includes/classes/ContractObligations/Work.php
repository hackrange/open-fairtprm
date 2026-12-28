<?php
/**
 * ContractObligations: reporting work as done, proof and its check, waivers, and the lists people see.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractObligationsWork
{
    private function lockItem(int $itemId, ?int $contractId = null): array
    {
        $i = $this->db->fetchOne("SELECT o.*, i.*, o.id AS obligation_id, o.status AS rule_status FROM contract_obligation_items i
                                    JOIN contract_obligations o ON o.id = i.obligation_id WHERE i.id = :i" . ($contractId === null ? '' : ' AND o.contract_id = :c') . ' FOR UPDATE',
                                 [':i' => $itemId] + ($contractId === null ? [] : [':c' => $contractId]));
        if (!$i) throw new InvalidArgumentException('contracts.err_not_found');
        return $i;
    }

    /**
     * What $c is to this item: 'legal', 'owner' (or backup), 'reader', or '' for a person it does not exist for.
     * An owner needs no access to the contract, except to a restricted one.
     */
    private function standing(array $c, array $i, array $k): string
    {
        if (!ContractService::enabled() || !empty($k['inactive'])) return '';
        $sees = ContractService::canView($c) && ContractPolicy::sees($this->db, $c, $k);
        if ($sees && ContractService::isLegalSide($c) && !ContractPolicy::readOnly($this->db, $c, $k)) return 'legal';
        $uid = (int)($c['uid'] ?? 0);
        $mine = $uid > 0 && empty($c['api']) && (empty($c['auditor']) || !empty($c['admin'])) && in_array($uid, [(int)$i['owner_id'], (int)$i['backup_id']], true) && ($i['rule_status'] ?? $i['status']) !== 'proposed';
        if ($mine && (empty($k['restricted']) || $sees)) return 'owner';
        return $sees ? 'reader' : '';
    }

    /**
     * The owner, the backup or the legal side reports an item as done. $at: the local time it was done. With proof
     * needed it then waits for a check by another person; without, it is done.
     */
    public function report(array $c, int $itemId, string $at, string $note = '', ?string $proofPath = null, string $proofName = '', string $validTo = ''): string
    {
        $performed = $this->localToUtc($at);
        if ($performed === null) throw new InvalidArgumentException('contracts.err_date');
        $note = self::text($note, 2000, true);
        $this->mayReport($c, $itemId);
        $valid = trim($validTo) === '' ? null : self::day(trim($validTo));
        if ($valid !== null && $valid < date('Y-m-d')) throw new InvalidArgumentException('contracts.err_ob_expired');
        // Scanned before the rows are locked, checked again under the lock.
        $proof = $proofPath !== null ? ContractNoticeService::proof($proofPath, $proofName) : null;
        return $this->inOne(function () use ($c, $itemId, $performed, $note, $proof, $valid) {
            [$i] = $this->mayReport($c, $itemId);
            if ($i['state'] !== 'open') throw new InvalidArgumentException('contracts.err_ob_state');
            if ($i['kind'] === 'event' && $i['trigger_at'] === null) throw new InvalidArgumentException('contracts.err_ob_start');
            if ($i['trigger_at'] !== null && $performed < $i['trigger_at']) throw new InvalidArgumentException('contracts.err_ob_before');
            if (!empty($i['proof_needed']) && $proof === null) throw new InvalidArgumentException('contracts.err_ob_proof');
            $now = $this->now();
            if ($proof !== null) {
                $this->db->insert('contract_obligation_proofs', $proof + ['item_id' => $itemId, 'valid_to' => $valid, 'sent_by' => (int)$c['uid'] ?: null, 'sent_at' => $now]);
            }
            $state = !empty($i['proof_needed']) ? 'sent' : 'done';
            $this->db->update('contract_obligation_items', ['state' => $state, 'performed_at' => $performed, 'late' => self::late($performed, $i['due_at']),
                'sent_by' => (int)$c['uid'] ?: null, 'sent_at' => $now, 'note' => $note === '' ? null : (new Encryption())->encrypt($note)], 'id = :id', [':id' => $itemId]);
            $this->log($c, (int)$i['contract_id'], 'obligation_sent', ['item' => $itemId, 'title' => $i['title'], 'ref' => $i['item_key'], 'performed' => $performed,
                'due' => $i['due_at'], 'state' => $state, 'sha256' => $proof['proof_sha256'] ?? null]);
            return $state;
        });
    }

    /** Late is measured when the work was done, not when somebody checked it. The due minute itself is on time. */
    private static function late(string $performed, ?string $due): ?int
    {
        return $due === null ? null : (int)($performed > $due);
    }

    private function mayReport(array $c, int $itemId): array
    {
        // The contract first, then the item: the order of every other change.
        $r = $this->db->fetchOne("SELECT o.contract_id FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id WHERE i.id = :i", [':i' => $itemId]);
        if (!$r) throw new InvalidArgumentException('contracts.err_not_found');
        $k = $this->contract((int)$r['contract_id'], true) ?? [];
        $i = $this->lockItem($itemId);
        $as = $k ? $this->standing($c, $i, $k) : '';
        if ($as === '') throw new InvalidArgumentException('contracts.err_not_found');
        if ($as === 'reader') throw new RuntimeException('contracts.err_denied');
        // Else one person could send proof as somebody else and accept it under their own name.
        if (!empty($c['impersonated'])) throw new RuntimeException('contracts.err_ob_impersonated');
        return [$i, $k];
    }

    /**
     * Legal checks proof that somebody else sent. Accepted: done. Refused, with a reason: open again, with its due
     * time. $sha: of the document that was looked at, so that nothing else is accepted by accident.
     */
    public function check(array $c, int $contractId, int $itemId, bool $accept, string $sha, string $reason = ''): void
    {
        $reason = $accept ? self::text($reason, 500) : $this->reason($reason);
        $this->inOne(function () use ($c, $contractId, $itemId, $accept, $sha, $reason) {
            $this->forLegal($c, $contractId, true);
            $i = $this->lockItem($itemId, $contractId);
            if ($i['state'] !== 'sent') throw new InvalidArgumentException('contracts.err_ob_state');
            $uid = (int)$c['uid'];
            if ($uid <= 0 || $uid === (int)$i['sent_by'] || !empty($c['impersonated'])) throw new RuntimeException('contracts.err_ob_self');
            $p = $this->db->fetchOne("SELECT id, proof_sha256, valid_to FROM contract_obligation_proofs WHERE item_id = :i AND status = 'sent' ORDER BY id DESC LIMIT 1 FOR UPDATE", [':i' => $itemId]);
            if (!$p || !hash_equals((string)$p['proof_sha256'], $sha)) throw new InvalidArgumentException('contracts.err_ob_changed');
            if ($accept && $p['valid_to'] !== null && (string)$p['valid_to'] < date('Y-m-d')) throw new InvalidArgumentException('contracts.err_ob_expired');
            $now = $this->now();
            $this->db->update('contract_obligation_proofs', ['status' => $accept ? 'accepted' : 'refused', 'reason' => $reason, 'checked_by' => $uid, 'checked_at' => $now],
                              'id = :id', [':id' => (int)$p['id']]);
            $set = $accept ? ['state' => 'done', 'checked_by' => $uid, 'checked_at' => $now]
                           : ['state' => 'open', 'performed_at' => null, 'late' => null, 'sent_by' => null, 'sent_at' => null, 'note' => null];
            $this->db->update('contract_obligation_items', $set, 'id = :id', [':id' => $itemId]);
            $this->log($c, $contractId, $accept ? 'obligation_accepted' : 'obligation_refused',
                       ['item' => $itemId, 'title' => $i['title'], 'ref' => $i['item_key'], 'sha256' => $sha, 'reason' => $reason]);
        });
    }

    /** Legal does without one item until a day; after it the item is open again (see refresh()). */
    public function waive(array $c, int $contractId, int $itemId, string $until, string $reason): void
    {
        $reason = $this->reason($reason);
        $until = self::day($until);
        if ($until < date('Y-m-d')) throw new InvalidArgumentException('contracts.err_ob_until');
        $this->inOne(function () use ($c, $contractId, $itemId, $until, $reason) {
            $this->forLegal($c, $contractId, true);
            $i = $this->lockItem($itemId, $contractId);
            if ($i['state'] !== 'open') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->update('contract_obligation_items', ['state' => 'waived', 'waived_until' => $until], 'id = :id', [':id' => $itemId]);
            $this->log($c, $contractId, 'obligation_waived', ['item' => $itemId, 'title' => $i['title'], 'ref' => $i['item_key'], 'until' => $until, 'reason' => $reason]);
        });
    }

    /** A proof document for someone the item exists for. Logged. */
    public function proofFile(array $c, int $itemId, int $proofId): array
    {
        $i = $this->db->fetchOne("SELECT o.*, o.status AS rule_status FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id WHERE i.id = :i", [':i' => $itemId]);
        $k = $i ? $this->contract((int)$i['contract_id']) : null;
        if (!$k || $this->standing($c, $i, $k) === '') throw new InvalidArgumentException('contracts.err_not_found');
        $p = $this->db->fetchOne("SELECT * FROM contract_obligation_proofs WHERE id = :p AND item_id = :i", [':p' => $proofId, ':i' => $itemId]);
        if (!$p) throw new InvalidArgumentException('contracts.err_not_found');
        $bytes = (new Encryption())->decryptRaw((string)$p['proof_data']);
        if (!is_string($bytes) || !hash_equals((string)$p['proof_sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $this->log($c, (int)$i['contract_id'], 'obligation_proof_downloaded', ['item' => $itemId, 'sha256' => $p['proof_sha256']]);
        return ['name' => (string)$p['proof_name'], 'mime' => (string)$p['proof_mime'], 'bytes' => $bytes];
    }

    /** Rules of a contract the caller may open, each with its items (newest due first) and their proof, no bytes. */
    public function forContract(array $c, int $contractId): array
    {
        $k = $this->contract($contractId);
        if (!$k || !ContractService::canView($c) || !ContractPolicy::sees($this->db, $c, $k)) return [];
        $rules = $this->db->fetchAll("SELECT o.*, u.full_name AS owner_name, u.is_active AS owner_active, b.full_name AS backup_name, b.is_active AS backup_active, v.version_no
                  FROM contract_obligations o LEFT JOIN users u ON u.id = o.owner_id LEFT JOIN users b ON b.id = o.backup_id LEFT JOIN contract_versions v ON v.id = o.version_id
                 WHERE o.contract_id = :c ORDER BY FIELD(o.status, 'proposed', 'confirmed', 'closed'), o.id", [':c' => $contractId]);
        $rules = array_map(fn($r) => $r + ['items' => []], array_column($rules, null, 'id'));
        $items = $this->db->fetchAll("SELECT i.*, s.full_name AS sent_name, h.full_name AS checked_name FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id
                  LEFT JOIN users s ON s.id = i.sent_by LEFT JOIN users h ON h.id = i.checked_by
                 WHERE o.contract_id = :c AND i.state <> 'replaced' ORDER BY i.due_at IS NOT NULL, i.due_at DESC, i.id DESC LIMIT 1000", [':c' => $contractId]);
        $proofs = [];
        foreach ($this->db->fetchAll("SELECT p.id, p.item_id, p.proof_name, p.proof_size, p.proof_sha256, p.valid_to, p.status, p.reason, p.sent_at FROM contract_obligation_proofs p
                  JOIN contract_obligation_items i ON i.id = p.item_id JOIN contract_obligations o ON o.id = i.obligation_id WHERE o.contract_id = :c ORDER BY p.id DESC", [':c' => $contractId]) as $p) {
            $proofs[(int)$p['item_id']][] = $p;
        }
        $enc = new Encryption();
        foreach ($items as $i) {
            $i['note'] = $i['note'] === null ? '' : (string)$enc->decrypt((string)$i['note']);
            $rules[(int)$i['obligation_id']]['items'][] = $i + ['proofs' => $proofs[(int)$i['id']] ?? [], 'overdue' => $i['state'] === 'open' && $i['due_at'] !== null && $i['due_at'] < $this->now()];
        }
        return array_values($rules);
    }

    private const LIST_SQL = "SELECT i.id, i.item_key, i.due_at, i.created_at, i.sent_at, i.unclear, o.title, o.who, o.kind, o.proof_needed, k.id AS contract_id,
                       k.title AS contract_title, COALESCE(v.vendor_name, k.counterparty_name) AS party_name, COALESCE(i.sent_at, i.trigger_at, i.created_at) AS since
                  FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id JOIN contracts k ON k.id = o.contract_id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id LEFT JOIN users u ON u.id = o.owner_id LEFT JOIN users b ON b.id = o.backup_id
                 WHERE k.inactive = 0 AND ";
    private const LIST_END = " ORDER BY i.due_at IS NULL, i.due_at, i.id LIMIT 500";
    /** From when an open item is on somebody's list: its reminder, or at once when its start is not known. */
    private const NEAR = "(i.due_at IS NULL OR i.due_at <= DATE_ADD(:n, INTERVAL o.remind_days DAY))";

    /** SQL: user $u ('u' or 'b') cannot do the work any more: no active account, or no way into a restricted contract. */
    private static function goneSql(string $u): string
    {
        return "(COALESCE($u.is_active, 0) = 0 OR (k.restricted = 1 AND COALESCE(k.legal_owner_id, 0) <> $u.id AND NOT EXISTS (SELECT 1 FROM contract_access_grants g$u
                   WHERE g$u.contract_id = k.id AND g$u.user_id = $u.id AND g$u.revoked_at IS NULL AND (g$u.expires_at IS NULL OR g$u.expires_at > UTC_TIMESTAMP()))))";
    }

    /**
     * Open items this person has to do. The backup gets them only when the owner cannot do them any more. Unlike
     * the lists of contracts this needs no contract role; a restricted contract must be one the person can open.
     */
    public function mine(array $c): array
    {
        $uid = (int)($c['uid'] ?? 0);
        if ($uid <= 0 || !ContractService::enabled() || !empty($c['api']) || (!empty($c['auditor']) && empty($c['admin']))) return [];
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        return $this->db->fetchAll(self::LIST_SQL . "i.state = 'open' AND " . self::owedSql() . " AND (k.restricted = 0 OR $vis)
                   AND (o.owner_id = :a OR (o.backup_id = :b AND " . self::goneSql('u') . ")) AND " . self::NEAR . self::LIST_END, [':a' => $uid, ':b' => $uid, ':n' => $this->now()] + $p);
    }

    /** For My CLM tasks: [items to do, proof to check, open items whose owner and backup are both gone]. */
    public function tasks(array $c): array
    {
        $mine = $this->mine($c);
        if (!ContractService::enabled() || !ContractService::isLegalSide($c) || !empty($c['api'])) return [$mine, [], []];
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        // Proof is on the list of the contract's Legal owner; without one, or when that person sent it, of all of Legal.
        $check = $this->db->fetchAll(self::LIST_SQL . "i.state = 'sent' AND $vis AND COALESCE(i.sent_by, 0) <> :me
                   AND (k.legal_owner_id = :o OR k.legal_owner_id IS NULL OR k.legal_owner_id = i.sent_by
                        OR NOT EXISTS (SELECT 1 FROM users lo WHERE lo.id = k.legal_owner_id AND lo.is_active = 1))" . self::LIST_END, [':me' => (int)$c['uid'], ':o' => (int)$c['uid']] + $p);
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        $lost = $this->db->fetchAll(self::LIST_SQL . "i.state = 'open' AND $vis AND " . self::owedSql() . " AND " . self::goneSql('u') . " AND " . self::goneSql('b') . "
                   AND " . self::NEAR . self::LIST_END, [':n' => $this->now()] + $p);
        return [$mine, $check, $lost];
    }

    /** One item for its page: the rule, the proof, what the caller may do. Null when it does not exist for them. */
    public function view(array $c, int $itemId): ?array
    {
        $i = $this->db->fetchOne("SELECT o.*, i.*, o.id AS obligation_id, o.status AS rule_status, o.created_at AS rule_created, u.full_name AS owner_name, b.full_name AS backup_name,
                       s.full_name AS sent_name, h.full_name AS checked_name
                  FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id LEFT JOIN users u ON u.id = o.owner_id LEFT JOIN users b ON b.id = o.backup_id
                  LEFT JOIN users s ON s.id = i.sent_by LEFT JOIN users h ON h.id = i.checked_by WHERE i.id = :i AND i.state <> 'replaced'", [':i' => $itemId]);
        $k = $i ? $this->contract((int)$i['contract_id']) : null;
        $as = $k ? $this->standing($c, $i, $k) : '';
        if ($as === '') return null;
        $i['note'] = $i['note'] === null ? '' : (string)(new Encryption())->decrypt((string)$i['note']);
        $i['proofs'] = $this->db->fetchAll("SELECT id, proof_name, proof_size, proof_sha256, valid_to, status, reason, sent_at FROM contract_obligation_proofs WHERE item_id = :i ORDER BY id DESC", [':i' => $itemId]);
        $sees = ContractService::canView($c) && ContractPolicy::sees($this->db, $c, $k);
        return ['item' => $i, 'as' => $as, 'contract' => $k, 'opens' => $sees, 'owed' => self::owed($i, $k, $i['due_at']), 'overdue' => $i['state'] === 'open' && $i['due_at'] !== null && $i['due_at'] < $this->now(),
                'may_report' => $i['state'] === 'open' && $as !== 'reader' && empty($c['impersonated']), 'may_check' => $i['state'] === 'sent' && $as === 'legal' && (int)$c['uid'] !== (int)$i['sent_by'] && empty($c['impersonated'])];
    }
}
