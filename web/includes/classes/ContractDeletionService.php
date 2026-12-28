<?php
require_once __DIR__ . '/ContractDeletion/Purge.php';

/**
 * Deleting contracts (CLM).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * An active contract is deleted only when two people agree. Legal asks and an administrator deletes; an
 * administrator asks and the contract's legal owner or someone in Legal deletes. The requester never decides their
 * own request. Both accept the disclaimer, a request waits DAYS days at most, the second person may turn it down with
 * a reason and the requester may withdraw it. A contract other contracts depend on (orders or amendments under it,
 * relations or terms pointing at it) cannot be deleted until those are moved or deleted.
 *
 * An imported contract that is not activated yet is deleted by its importer or an administrator at once, with the
 * disclaimer. Every deletion leaves a permanent record in contract_deletions (who, why, the checksum of every file;
 * never the content) and an audit line; the signed copy filed in the vendor's documents stays with the vendor.
 *
 * A contract on legal hold is never deleted (ContractHoldService): every way ends in purge(), which checks again.
 *
 * A super administrator deletes an active contract at once, without a second person (deleteNow): the same
 * disclaimer, reason, dependency check and permanent record. Every other administrator follows the two person rule.
 */
class ContractDeletionService
{
    use ContractDeletionPurge;

    const DISCLAIMER = '2026-12-21';
    const DAYS = 14;
    const NOTE_MIN = 10;
    const SYSTEM = ['uid' => 0, 'name' => 'system', 'ip' => ''];

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    /** Which side $c asks from: 'admin' (an administrator), 'legal', or null (may not ask). */
    public static function side(array $c): ?string
    {
        if (!empty($c['api']) || !empty($c['read_only']) || (int)($c['uid'] ?? 0) <= 0) return null;
        if (!empty($c['admin'])) return 'admin';
        if (!empty($c['legal'])) return 'legal';
        return null;
    }

    /** May $c ask for this contract to be deleted? */
    public function mayRequest(array $c, array $k): bool
    {
        return ContractService::enabled() && self::side($c) !== null && empty($k['inactive']) && ContractPolicy::sees($this->db, $c, $k)
            && !ContractPolicy::readOnly($this->db, $c, $k);
    }

    /** May $c delete an active contract without a second person? A super administrator, under their own name. */
    public static function mayDeleteNow(array $c): bool
    {
        return self::side($c) !== null && !empty($c['super']) && empty($c['impersonated']);
    }

    /** A super administrator deletes an active contract they can open, at once. An open request ends with it. */
    public function deleteNow(array $c, int $cid, string $reason, bool $accepted): void
    {
        $reason = trim($reason);
        if (!$accepted) throw new InvalidArgumentException('contracts.del_err_disclaimer');
        if (mb_strlen($reason) < ContractPolicy::REASON_MIN) throw new InvalidArgumentException('contracts.del_err_reason');
        if (!ContractService::enabled() || !self::mayDeleteNow($c)) throw new RuntimeException('contracts.err_denied');
        $this->db->beginFresh();
        try {
            $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive, status FROM contracts WHERE id = :c FOR UPDATE", [':c' => $cid]);
            if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
            if (!empty($k['inactive']) || ContractPolicy::readOnly($this->db, $c, $k)) throw new RuntimeException('contracts.err_denied');
            if (($b = $this->blocker($cid)) !== '') throw new RuntimeException($b);
            $this->db->query("UPDATE contract_deletion_requests SET status = 'cancelled', decided_by = :u, decided_at = UTC_TIMESTAMP(),
                                     decision_note = 'Deleted by a super administrator' WHERE contract_id = :c AND status = 'pending'", [':u' => (int)$c['uid'], ':c' => $cid]);
            $this->purge($cid, 'super_admin', ['requested_by' => (int)$c['uid'], 'deleted_by' => (int)$c['uid'], 'reason' => mb_substr($reason, 0, 2000),
                'disclaimers' => self::DISCLAIMER]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->noteHold($c, $cid, $e);
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_deleted_super_admin', 'contracts', $cid, ['old' => ['title' => (string)$k['title'], 'status' => (string)$k['status']],
            'new' => ['reason' => $reason, 'disclaimer' => self::DISCLAIMER]]);
    }

    /** May $c decide this request? Never its requester; the other side only; must be able to open the contract. */
    public function mayDecide(array $c, array $req, array $k): bool
    {
        if (!ContractService::enabled() || $req['status'] !== 'pending' || self::side($c) === null) return false;
        if ((int)$req['requested_by'] === (int)$c['uid']) return false;
        if (!ContractPolicy::sees($this->db, $c, $k) || ContractPolicy::readOnly($this->db, $c, $k)) return false;
        if ($req['requester_side'] === 'legal') return !empty($c['admin']);
        return !empty($c['legal']) || ((int)($k['legal_owner_id'] ?? 0) === (int)$c['uid'] && ContractPolicy::roleCan($c, 'view'));
    }

    /** Why this contract cannot be deleted now (an error key), or '' when nothing depends on it. */
    public function blocker(int $cid): string
    {
        if (ContractHoldService::active($this->db, $cid)) return ContractHoldService::ERR_DELETE;
        if ($this->db->fetchOne("SELECT id FROM contracts WHERE parent_contract_id = :c LIMIT 1", [':c' => $cid])) return 'contracts.del_err_children';
        $rel = $this->db->fetchOne("SELECT id FROM contract_relations WHERE (target_contract_id = :c1 OR scope_contract_id = :c2) AND source_contract_id <> :c3
                                       AND voided_at IS NULL LIMIT 1", [':c1' => $cid, ':c2' => $cid, ':c3' => $cid]);
        $term = $this->db->fetchOne("SELECT id FROM contract_terms WHERE scope_contract_id = :c1 AND contract_id <> :c2 AND voided_at IS NULL LIMIT 1",
                                    [':c1' => $cid, ':c2' => $cid]);
        return $rel || $term ? 'contracts.del_err_related' : '';
    }

    /** Requests past their end date become expired (on the activity log too). */
    public function expireDue(): int
    {
        $n = 0;
        foreach ($this->db->fetchAll("SELECT id, contract_id FROM contract_deletion_requests WHERE status = 'pending' AND expires_at <= UTC_TIMESTAMP()") as $r) {
            $st = $this->db->query("UPDATE contract_deletion_requests SET status = 'expired', decided_at = UTC_TIMESTAMP() WHERE id = :i AND status = 'pending'", [':i' => (int)$r['id']]);
            if ($st->rowCount() !== 1) continue;
            $n++;
            try { $this->svc->logEvent((int)$r['contract_id'], self::SYSTEM, 'delete_expired', ['request' => (int)$r['id']]); } catch (Throwable $e) {}
            Auth::recordEvent(null, 'contract_delete_request_expired', 'contracts', (int)$r['contract_id'], ['new' => ['request' => (int)$r['id']]]);
        }
        return $n;
    }

    /** The open request of a contract, with the requester's name, or null. */
    public function pending(int $cid): ?array
    {
        $this->expireDue();
        return $this->db->fetchOne("SELECT r.*, u.full_name AS requested_by_name FROM contract_deletion_requests r LEFT JOIN users u ON u.id = r.requested_by
                                     WHERE r.contract_id = :c AND r.status = 'pending' ORDER BY r.id DESC LIMIT 1", [':c' => $cid]) ?: null;
    }

    /** Open requests $c may decide, newest first: for the contracts list. */
    public function toDecide(array $c): array
    {
        if (self::side($c) === null) return [];
        $this->expireDue();
        $out = [];
        foreach ($this->db->fetchAll("SELECT r.*, u.full_name AS requested_by_name FROM contract_deletion_requests r LEFT JOIN users u ON u.id = r.requested_by
                                       WHERE r.status = 'pending' ORDER BY r.id DESC LIMIT 200") as $r) {
            $k = $this->svc->stub((int)$r['contract_id']);
            if ($k && $this->mayDecide($c, $r, $k)) $out[] = $r;
        }
        return $out;
    }

    public function request(array $c, int $cid, string $reason, bool $accepted): int
    {
        $reason = trim($reason);
        if (!$accepted) throw new InvalidArgumentException('contracts.del_err_disclaimer');
        if (mb_strlen($reason) < ContractPolicy::REASON_MIN) throw new InvalidArgumentException('contracts.del_err_reason');
        $this->expireDue();
        $this->db->beginFresh();
        try {
            $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive, status FROM contracts WHERE id = :c FOR UPDATE", [':c' => $cid]);
            if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
            if (!$this->mayRequest($c, $k)) throw new RuntimeException('contracts.err_denied');
            if ($this->db->fetchOne("SELECT id FROM contract_deletion_requests WHERE contract_id = :c AND status = 'pending'", [':c' => $cid])) {
                throw new RuntimeException('contracts.del_err_open');
            }
            if (($b = $this->blocker($cid)) !== '') throw new RuntimeException($b);
            $now = gmdate('Y-m-d H:i:s');
            $id = (int)$this->db->insert('contract_deletion_requests', ['contract_id' => $cid, 'contract_title' => mb_substr((string)$k['title'], 0, 255),
                'requested_by' => (int)$c['uid'], 'requester_side' => self::side($c), 'reason' => mb_substr($reason, 0, 2000), 'disclaimer' => self::DISCLAIMER,
                'status' => 'pending', 'created_at' => $now, 'expires_at' => gmdate('Y-m-d H:i:s', time() + self::DAYS * 86400)]);
            $this->svc->logEvent($cid, $c, 'delete_requested', ['request' => $id, 'side' => self::side($c), 'reason' => mb_substr($reason, 0, 500)]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->noteHold($c, $cid, $e);
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_delete_requested', 'contracts', $cid,
                          ['new' => ['request' => $id, 'side' => self::side($c), 'reason' => $reason, 'disclaimer' => self::DISCLAIMER]]);
        $this->tell($id, 'requested');
        return $id;
    }

    /** The second person agrees: the contract is deleted now. */
    public function approve(array $c, int $reqId, string $note, bool $accepted): void
    {
        if (!$accepted) throw new InvalidArgumentException('contracts.del_err_disclaimer');
        $this->expireDue();
        $this->db->beginFresh();
        try {
            [$r, $k] = $this->lockRequest($reqId);
            if (!$this->mayDecide($c, $r, $k)) throw new RuntimeException('contracts.err_denied');
            if (($b = $this->blocker((int)$k['id'])) !== '') throw new RuntimeException($b);
            $this->db->query("UPDATE contract_deletion_requests SET status = 'approved', decided_by = :u, decided_at = UTC_TIMESTAMP(), decision_note = :n,
                                     decision_disclaimer = :d WHERE id = :i", [':u' => (int)$c['uid'], ':n' => mb_substr(trim($note), 0, 2000), ':d' => self::DISCLAIMER, ':i' => $reqId]);
            $this->purge((int)$k['id'], 'workflow', ['request_id' => $reqId, 'requested_by' => (int)$r['requested_by'], 'reason' => (string)$r['reason'],
                'deleted_by' => (int)$c['uid'], 'decision_note' => trim($note), 'disclaimers' => $r['disclaimer'] . ',' . self::DISCLAIMER]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            $this->noteHold($c, (int)($k['id'] ?? 0), $e);
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_deleted', 'contracts', (int)$k['id'], ['old' => ['title' => (string)$k['title'], 'status' => (string)$k['status']],
            'new' => ['request' => $reqId, 'requested_by' => (int)$r['requested_by'], 'note' => trim($note), 'disclaimer' => self::DISCLAIMER]]);
        $this->tell($reqId, 'approved');
    }

    public function reject(array $c, int $reqId, string $note): void
    {
        $note = trim($note);
        if (mb_strlen($note) < self::NOTE_MIN) throw new InvalidArgumentException('contracts.del_err_note');
        $this->decideOther($c, $reqId, 'rejected', $note, fn($r, $k) => $this->mayDecide($c, $r, $k));
    }

    public function cancel(array $c, int $reqId): void
    {
        $this->decideOther($c, $reqId, 'cancelled', '', fn($r, $k) => (int)$r['requested_by'] === (int)$c['uid']);
    }

    private function decideOther(array $c, int $reqId, string $to, string $note, callable $may): void
    {
        $this->expireDue();
        $this->db->beginFresh();
        try {
            [$r, $k] = $this->lockRequest($reqId);
            if (!$may($r, $k) || !ContractPolicy::sees($this->db, $c, $k)) throw new RuntimeException('contracts.err_denied');
            $this->db->query("UPDATE contract_deletion_requests SET status = :s, decided_by = :u, decided_at = UTC_TIMESTAMP(), decision_note = :n WHERE id = :i",
                             [':s' => $to, ':u' => (int)$c['uid'], ':n' => $note, ':i' => $reqId]);
            $this->svc->logEvent((int)$k['id'], $c, $to === 'rejected' ? 'delete_rejected' : 'delete_cancelled', ['request' => $reqId, 'note' => mb_substr($note, 0, 500)]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_delete_request_' . $to, 'contracts', (int)$k['id'], ['new' => ['request' => $reqId, 'note' => $note]]);
        if ($to === 'rejected') $this->tell($reqId, 'rejected');
    }

    /** [request, contract] locked for update; the request must still be pending. */
    private function lockRequest(int $reqId): array
    {
        // The contract first, like everywhere: two people never wait for each other.
        $this->db->fetchOne("SELECT k.id FROM contracts k WHERE k.id = (SELECT contract_id FROM contract_deletion_requests WHERE id = :i) FOR UPDATE", [':i' => $reqId]);
        $r = $this->db->fetchOne("SELECT * FROM contract_deletion_requests WHERE id = :i FOR UPDATE", [':i' => $reqId]);
        if (!$r) throw new InvalidArgumentException('contracts.err_not_found');
        if ($r['status'] !== 'pending') throw new RuntimeException('contracts.del_err_state');
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive, status FROM contracts WHERE id = :c FOR UPDATE",
                                 [':c' => (int)$r['contract_id']]);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        return [$r, $k];
    }

    /** The people who may decide a request (for the email), at most 50. */
    public function deciders(array $req): array
    {
        $k = $this->svc->stub((int)$req['contract_id']);
        if (!$k) return [];
        $k['requested_by'] = (int)($this->db->fetchOne("SELECT requested_by FROM contracts WHERE id = :c", [':c' => (int)$k['id']])['requested_by'] ?? 0);
        $out = [];
        foreach ($this->db->fetchAll("SELECT DISTINCT u.id, u.email FROM users u LEFT JOIN user_acl_groups ug ON ug.user_id = u.id
                                        LEFT JOIN acl_groups g ON g.id = ug.group_id
                                       WHERE u.is_active = 1 AND u.id <> :r AND (u.is_admin = 1 OR u.is_super_admin = 1 OR g.group_name IN ('administrator', 'legal') OR u.id = :o)
                                       ORDER BY u.id LIMIT 500", [':r' => (int)$req['requested_by'], ':o' => (int)($k['legal_owner_id'] ?? 0)]) as $u) {
            $ctx = ContractAccessService::ctxOf($this->db, (int)$u['id']);
            if ($ctx && $this->mayDecide($ctx, $req, $k)) $out[] = ['id' => (int)$u['id'], 'email' => (string)$u['email']];
            if (count($out) >= 50) break;
        }
        return $out;
    }
}
