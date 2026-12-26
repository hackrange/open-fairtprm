<?php
/**
 * Legal holds on contracts (CLM).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A contract on legal hold cannot be deleted by anyone: not by two people, not by a super administrator, not by a
 * job. Its signed copies in the vendor's documents and the vendor itself cannot be deleted either. A contract can be
 * on several holds (one for each matter); every one must be released first.
 *
 * Someone who manages contracts places a hold. A different person, in Legal or an administrator, releases it with a
 * reason. Releasing deletes nothing, and the person who released a hold cannot be the one who deletes the contract.
 *
 * Enforced where a contract is removed (ContractDeletionPurge::purge) under the lock of the contract row, and by
 * the foreign keys of contract_holds and contract_hold_items, which refuse to remove what a hold protects.
 *
 * Not to be confused with ContractService::LEGAL_HOLD: the review stages in which Procurement does not edit.
 */
class ContractHoldService
{
    const REASON_MIN = 10;
    const MATTER_MAX = 120;
    const MAX_ACTIVE = 20;
    const ERR_DELETE = 'contracts.hold_err_delete';

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    /** A signed-in person acting as themselves who may change this contract. */
    private function acts(array $c, array $k): bool
    {
        return ContractService::enabled() && empty($c['api']) && empty($c['read_only']) && empty($c['impersonated']) && (int)($c['uid'] ?? 0) > 0
            && empty($k['inactive']) && ContractPolicy::sees($this->db, $c, $k) && !ContractPolicy::readOnly($this->db, $c, $k);
    }

    public function mayPlace(array $c, array $k): bool
    {
        return $this->acts($c, $k) && ContractService::isLegalSide($c);
    }

    /** May $c release this hold? Someone in Legal or an administrator, never the person who placed it. */
    public function mayRelease(array $c, array $hold, array $k): bool
    {
        return $this->acts($c, $k) && (!empty($c['legal']) || !empty($c['admin']))
            && $hold['status'] === 'active' && (int)$hold['placed_by'] !== (int)$c['uid'];
    }

    /** Is the contract on hold? $lock: read the newest state inside a transaction and keep it until its end. */
    public static function active(Database $db, int $contractId, bool $lock = false): bool
    {
        return (bool)$db->fetchOne("SELECT id FROM contract_holds WHERE contract_id = :c AND status = 'active' LIMIT 1" . ($lock ? ' FOR UPDATE' : ''),
                                   [':c' => $contractId]);
    }

    /**
     * Keep the vendor of a held contract and its filed signed copies from being deleted (contract_hold_items: the
     * foreign keys refuse it). Called when a hold is placed and when a copy is filed; does nothing without a hold.
     */
    public static function protect(Database $db, int $contractId): void
    {
        if (!self::active($db, $contractId, true)) return;
        $k = $db->fetchOne("SELECT vendor_request_id v FROM contracts WHERE id = :c", [':c' => $contractId]);
        if (!empty($k['v'])) $db->query("INSERT IGNORE INTO contract_hold_items (contract_id, vendor_request_id) VALUES (:c, :v)", [':c' => $contractId, ':v' => (int)$k['v']]);
        foreach ($db->fetchAll("SELECT d.id, d.vendor_request_id v FROM contract_signature_requests s JOIN vendor_documents d ON d.id = s.vendor_document_id
                                 WHERE s.contract_id = :c", [':c' => $contractId]) as $d) {
            $db->query("INSERT IGNORE INTO contract_hold_items (contract_id, vendor_document_id) VALUES (:c, :d)", [':c' => $contractId, ':d' => (int)$d['id']]);
            $db->query("INSERT IGNORE INTO contract_hold_items (contract_id, vendor_request_id) VALUES (:c, :v)", [':c' => $contractId, ':v' => (int)$d['v']]);
        }
    }

    /** Is a contract of this vendor on hold, or a signed copy in its documents? Then the vendor cannot be deleted. */
    public static function vendorHeld(Database $db, int $vendorId): bool
    {
        return (bool)$db->fetchOne("SELECT id FROM contract_hold_items WHERE vendor_request_id = :v LIMIT 1", [':v' => $vendorId]);
    }

    /** Is this vendor document the signed copy of a contract on hold? */
    public static function documentHeld(Database $db, int $documentId): bool
    {
        return (bool)$db->fetchOne("SELECT id FROM contract_hold_items WHERE vendor_document_id = :d LIMIT 1", [':d' => $documentId]);
    }

    /** Would deleting this user account take a protected vendor or signed copy with it? */
    public static function userHeld(Database $db, int $userId): bool
    {
        return (bool)$db->fetchOne("SELECT i.id FROM contract_hold_items i LEFT JOIN vendor_onboarding_requests v ON v.id = i.vendor_request_id
                                      LEFT JOIN vendor_documents d ON d.id = i.vendor_document_id
                                     WHERE v.created_by = :u1 OR d.uploaded_by = :u2 LIMIT 1", [':u1' => $userId, ':u2' => $userId]);
    }

    /** Record that a hold stopped a deletion. $what: contracts, vendor_documents or vendor_onboarding_requests. */
    public static function refused(?int $uid, string $what, int $id): void
    {
        Auth::recordEvent($uid ?: null, 'legal_hold_blocked_delete', $what, $id, ['new' => ['refused' => 'on legal hold']]);
    }

    /** All holds of a contract, newest first, with names. */
    public function all(int $contractId): array
    {
        return $this->db->fetchAll("SELECT h.*, p.full_name AS placed_name, r.full_name AS released_name FROM contract_holds h
                LEFT JOIN users p ON p.id = h.placed_by LEFT JOIN users r ON r.id = h.released_by
               WHERE h.contract_id = :c ORDER BY h.id DESC", [':c' => $contractId]);
    }

    public function place(array $c, int $contractId, string $matter, string $reason): int
    {
        $matter = self::line($matter);
        $reason = trim($reason);
        if ($matter === '' || mb_strlen($matter) > self::MATTER_MAX) throw new InvalidArgumentException('contracts.hold_err_matter');
        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > 2000) throw new InvalidArgumentException('contracts.hold_err_reason');
        $this->db->beginTransaction();
        try {
            $k = $this->locked($contractId);
            if (!ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
            if (!$this->mayPlace($c, $k)) throw new RuntimeException('contracts.err_denied');
            $n = (int)$this->db->fetchOne("SELECT COUNT(*) n FROM contract_holds WHERE contract_id = :c AND status = 'active'", [':c' => $contractId])['n'];
            if ($n >= self::MAX_ACTIVE) throw new RuntimeException('contracts.hold_err_many');
            $id = (int)$this->db->insert('contract_holds', ['contract_id' => $contractId, 'contract_ref' => $contractId,
                'contract_title' => mb_substr((string)$k['title'], 0, 255), 'matter' => $matter, 'reason' => $reason, 'status' => 'active',
                'placed_by' => (int)$c['uid'], 'placed_at' => gmdate('Y-m-d H:i:s')]);
            self::protect($this->db, $contractId);
            $this->svc->logEvent($contractId, $c, 'hold_placed', ['hold' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'legal_hold_placed', 'contracts', $contractId, ['new' => ['hold' => $id]]);
        return $id;
    }

    public function release(array $c, int $contractId, int $holdId, string $reason): void
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > 2000) throw new InvalidArgumentException('contracts.hold_err_reason');
        $this->db->beginTransaction();
        try {
            $k = $this->locked($contractId);
            if (!ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
            $h = $this->db->fetchOne("SELECT * FROM contract_holds WHERE id = :h AND contract_id = :c FOR UPDATE", [':h' => $holdId, ':c' => $contractId]);
            if (!$h) throw new InvalidArgumentException('contracts.err_not_found');
            if ($h['status'] !== 'active') throw new RuntimeException('contracts.hold_err_state');
            if ((int)$h['placed_by'] === (int)($c['uid'] ?? 0)) throw new RuntimeException('contracts.hold_err_self');
            if (!$this->mayRelease($c, $h, $k)) throw new RuntimeException('contracts.err_denied');
            $this->db->query("UPDATE contract_holds SET status = 'released', released_by = :u, released_at = UTC_TIMESTAMP(), release_reason = :r WHERE id = :h",
                             [':u' => (int)$c['uid'], ':r' => $reason, ':h' => $holdId]);
            if (!self::active($this->db, $contractId, true)) $this->db->query("DELETE FROM contract_hold_items WHERE contract_id = :c", [':c' => $contractId]);
            $this->svc->logEvent($contractId, $c, 'hold_released', ['hold' => $holdId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'legal_hold_released', 'contracts', $contractId, ['old' => ['hold' => $holdId, 'placed_by' => (int)$h['placed_by']]]);
    }

    private function locked(int $contractId): array
    {
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, requested_by, inactive, status FROM contracts WHERE id = :c FOR UPDATE", [':c' => $contractId]);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        return $k;
    }

    private static function line(string $s): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s)));
    }
}
