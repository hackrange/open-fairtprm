<?php
/**
 * CLM approval packages: named people approve one exact version of a contract.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The legal side asks one or more colleagues to approve the newest version. Each approval is tied to that file
 * by its SHA-256, so it never carries over to a later version: a new version needs a new package. Once a contract
 * has a package, it moves to Ready for signature only with an approved package for the version being locked.
 * Contracts with no package behave as before. Withdrawing a package (with a reason, logged) lifts the requirement.
 */
class ContractApprovalService
{
    const MAX_APPROVERS = 10;
    const REASON_MIN = 10;
    /** Groups whose members can open contracts, and so can be asked to approve. */
    const GROUPS = ['legal', 'procurement', 'cyber_tprm', 'administrator'];

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    /** Active users who can open contracts: id => row. Enterprise preset: an administrator account alone does not count. */
    public function candidates(): array
    {
        $ent = ContractPolicy::preset() === 'enterprise';
        $in = "'" . implode("','", $ent ? ['legal', 'procurement', 'cyber_tprm'] : self::GROUPS) . "'";
        $adm = $ent ? '0 = 1' : 'u.is_admin = 1 OR u.is_super_admin = 1';
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.full_name, u.username, u.email FROM users u
              WHERE u.is_active = 1 AND ($adm OR EXISTS (
                    SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
                     WHERE ug.user_id = u.id AND g.is_active = 1 AND g.group_name IN ($in)))
              ORDER BY u.full_name, u.username");
        $out = [];
        foreach ($rows as $r) $out[(int)$r['id']] = $r;
        return $out;
    }

    private function newestVersion(int $contractId): ?array
    {
        return $this->db->fetchOne("SELECT id, version_no, sha256 FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $contractId]) ?: null;
    }

    /** The package that counts for the gate: the newest one not withdrawn. */
    public function current(int $contractId): ?array
    {
        return $this->db->fetchOne(
            "SELECT p.*, v.version_no, v.sha256 AS version_sha256 FROM contract_approval_packages p JOIN contract_versions v ON v.id = p.version_id
              WHERE p.contract_id = :c AND p.status <> 'withdrawn' ORDER BY p.id DESC LIMIT 1", [':c' => $contractId]) ?: null;
    }

    /** Every package of a contract, newest first, each with its approvers. */
    public function forContract(int $contractId): array
    {
        $packs = $this->db->fetchAll(
            "SELECT p.*, v.version_no, r.full_name AS requested_by_name, w.full_name AS closed_by_name
               FROM contract_approval_packages p JOIN contract_versions v ON v.id = p.version_id
               LEFT JOIN users r ON r.id = p.requested_by LEFT JOIN users w ON w.id = p.closed_by
              WHERE p.contract_id = :c ORDER BY p.id DESC LIMIT 50", [':c' => $contractId]);
        if (!$packs) return [];
        $rows = $this->db->fetchAll(
            "SELECT a.id, a.package_id, a.user_id, a.status, a.comment, a.decided_at, a.replaced_by, a.released_at, a.released_cause,
                    COALESCE(u.full_name, t.former_name) AS full_name, u.username, COALESCE(u2.full_name, u2.username) AS replaced_by_name
               FROM contract_approvals a LEFT JOIN users u ON u.id = a.user_id
               LEFT JOIN contract_identity_tasks t ON t.kind = 'approval' AND t.ref_id = a.id AND t.former_user_id = a.user_id
               LEFT JOIN contract_approvals a2 ON a2.id = a.replaced_by LEFT JOIN users u2 ON u2.id = a2.user_id
              WHERE a.contract_id = :c ORDER BY a.id", [':c' => $contractId]);
        $by = [];
        foreach ($rows as $r) $by[(int)$r['package_id']][] = $r;
        foreach ($packs as &$p) $p['approvers'] = $by[(int)$p['id']] ?? [];
        return $packs;
    }

    /** Ask for approval of the newest version. Legal side only; the requester is never one of the approvers. */
    public function request(array $c, int $contractId, array $userIds, string $note = ''): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($contractId);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if (in_array((string)$k['status'], ContractService::CLOSED, true) || $k['status'] === 'ready_for_signature') throw new RuntimeException('contracts.err_ap_status');
        $v = $this->newestVersion($contractId);
        if (!$v) throw new InvalidArgumentException('contracts.err_ap_no_version');
        $ids = array_values(array_unique(array_filter(array_map('intval', array_filter($userIds, 'is_scalar')))));
        $can = $this->candidates();
        if (!$ids || count($ids) > self::MAX_APPROVERS) throw new InvalidArgumentException('contracts.err_ap_approvers');
        foreach ($ids as $u) if ($u === (int)$c['uid'] || !isset($can[$u])) throw new InvalidArgumentException('contracts.err_ap_approvers');
        $note = mb_substr(trim($note), 0, 1000);
        $this->db->beginTransaction();
        try {
            // One package in play at a time. The contract row is locked so two requests cannot both pass this check.
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            if ($this->db->fetchOne("SELECT id FROM contract_approval_packages WHERE contract_id = :c AND status = 'open' LIMIT 1", [':c' => $contractId])) {
                throw new RuntimeException('contracts.err_ap_open');
            }
            $pid = (int)$this->db->insert('contract_approval_packages', ['contract_id' => $contractId, 'version_id' => (int)$v['id'], 'sha256' => (string)$v['sha256'],
                'status' => 'open', 'note' => $note, 'requested_by' => (int)$c['uid'] ?: null]);
            foreach ($ids as $u) $this->db->insert('contract_approvals', ['package_id' => $pid, 'contract_id' => $contractId, 'user_id' => $u, 'status' => 'pending']);
            // An approver of a restricted contract must be able to open it.
            if (!empty($k['restricted'])) {
                $acc = new ContractAccessService($this->db, $this->svc);
                foreach ($ids as $u) $acc->ensureListed($contractId, $u, 'Asked to approve version ' . (int)$v['version_no'], (int)$c['uid']);
            }
            $this->svc->logEvent($contractId, $c, 'approval_requested', ['package' => $pid, 'version' => (int)$v['version_no'], 'sha256' => (string)$v['sha256'], 'approvers' => $ids]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_approval_request', 'contracts', $contractId, ['new' => ['package' => $pid, 'version' => (int)$v['version_no'], 'approvers' => $ids]]);
        foreach ($ids as $u) $this->tell($k, (string)$can[$u]['email'], (string)$c['name'], (int)$v['version_no']);
        return $pid;
    }

    /** One approver's decision on an open package. A rejection needs a reason and closes the package. */
    public function decide(array $c, int $contractId, int $packageId, string $decision, string $comment = ''): string
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::canView($c)) throw new RuntimeException('contracts.err_denied');
        // The decision is checked against the approver's roles as they are now, not as they were when asked.
        $kk = $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE id = :id", [':id' => $contractId]);
        if (!$kk || !ContractPolicy::sees($this->db, $c, $kk)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($decision, ['approved', 'rejected'], true)) throw new InvalidArgumentException('contracts.err_ap_decision');
        $comment = mb_substr(trim($comment), 0, 1000);
        if ($decision === 'rejected' && mb_strlen($comment) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_ap_reason');
        $p = $this->db->fetchOne(
            "SELECT p.id, p.version_id, p.sha256, p.status, v.version_no, v.sha256 AS version_sha256 FROM contract_approval_packages p
               JOIN contract_versions v ON v.id = p.version_id WHERE p.id = :p AND p.contract_id = :c", [':p' => $packageId, ':c' => $contractId]);
        if (!$p || $p['status'] !== 'open') throw new RuntimeException('contracts.err_ap_closed');
        // The approval is for one file: it must still be the newest version, byte for byte.
        $new = $this->newestVersion($contractId);
        if (!$new || (int)$new['id'] !== (int)$p['version_id'] || !hash_equals((string)$p['sha256'], (string)$p['version_sha256'])) throw new RuntimeException('contracts.err_ap_stale');
        $this->db->beginTransaction();
        try {
            // Only this user's own pending row, only once.
            $st = $this->db->query("UPDATE contract_approvals SET status = :s, comment = :m, decided_at = UTC_TIMESTAMP()
                                     WHERE package_id = :p AND user_id = :u AND status = 'pending'",
                                   [':s' => $decision, ':m' => $comment, ':p' => $packageId, ':u' => (int)$c['uid']]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.err_ap_not_yours');
            // A released approval with no replacement yet still counts: the package does not close without it.
            $left = (int)$this->db->fetchOne("SELECT COUNT(*) AS n FROM contract_approvals WHERE package_id = :p
                                               AND (status = 'pending' OR (status = 'reassigned' AND replaced_by IS NULL))", [':p' => $packageId])['n'];
            $to = $decision === 'rejected' ? 'rejected' : ($left === 0 ? 'approved' : 'open');
            if ($to !== 'open') {
                $this->db->query("UPDATE contract_approval_packages SET status = :s, closed_at = UTC_TIMESTAMP(), closed_by = :u WHERE id = :p AND status = 'open'",
                                 [':s' => $to, ':u' => (int)$c['uid'], ':p' => $packageId]);
            }
            $this->svc->logEvent($contractId, $c, 'approval_' . $decision, ['package' => $packageId, 'version' => (int)$p['version_no'], 'sha256' => (string)$p['sha256'],
                                 'package_status' => $to] + ($comment !== '' ? ['comment' => $comment] : []));
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_approval_' . $decision, 'contracts', $contractId, ['new' => ['package' => $packageId, 'package_status' => $to]]);
        return $to;
    }

    /**
     * An approver who can no longer act (account deactivated, deleted or out of the role): the pending approval is
     * released. The package stays open and waits for a replacement; what others decided is kept.
     */
    public function release(int $approvalId, string $cause, array $actor): bool
    {
        $a = $this->db->fetchOne("SELECT a.id, a.package_id, a.contract_id, a.user_id, v.version_no FROM contract_approvals a
                                   JOIN contract_approval_packages p ON p.id = a.package_id JOIN contract_versions v ON v.id = p.version_id
                                  WHERE a.id = :id", [':id' => $approvalId]);
        if (!$a) return false;
        $this->db->beginTransaction();
        try {
            $n = $this->db->query("UPDATE contract_approvals SET status = 'reassigned', released_at = UTC_TIMESTAMP(), released_cause = :c
                                    WHERE id = :id AND status = 'pending'", [':c' => $cause, ':id' => $approvalId])->rowCount();
            if ($n === 1) {
                $this->svc->logEvent((int)$a['contract_id'], $actor, 'approval_released', ['package' => (int)$a['package_id'], 'version' => (int)$a['version_no'],
                                     'user_id' => (int)$a['user_id'], 'cause' => $cause]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return $n === 1;
    }

    /**
     * Legal side names the person who takes over a released approval. Runs inside the caller's transaction. The new
     * approver gets a pending approval of the same package and sees everything decided so far; the released row stays.
     */
    public function replaceApprover(array $c, int $approvalId, int $newUserId, string $cause, string $formerName = ''): int
    {
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $a = $this->db->fetchOne("SELECT a.*, p.status AS package_status, p.requested_by, p.version_id, v.version_no FROM contract_approvals a
                                   JOIN contract_approval_packages p ON p.id = a.package_id JOIN contract_versions v ON v.id = p.version_id
                                  WHERE a.id = :id FOR UPDATE", [':id' => $approvalId]);
        if (!$a || $a['status'] !== 'reassigned' || $a['replaced_by'] !== null || $a['package_status'] !== 'open') throw new RuntimeException('contracts.err_id_task');
        $cid = (int)$a['contract_id'];
        $can = $this->candidates();
        $taken = array_map('intval', array_column($this->db->fetchAll("SELECT user_id FROM contract_approvals WHERE package_id = :p", [':p' => (int)$a['package_id']]), 'user_id'));
        if (!isset($can[$newUserId]) || $newUserId === (int)$a['requested_by'] || in_array($newUserId, $taken, true)) throw new InvalidArgumentException('contracts.err_id_replacement');
        $new = (int)$this->db->insert('contract_approvals', ['package_id' => (int)$a['package_id'], 'contract_id' => $cid, 'user_id' => $newUserId, 'status' => 'pending']);
        $this->db->query("UPDATE contract_approvals SET replaced_by = :n WHERE id = :id AND replaced_by IS NULL", [':n' => $new, ':id' => $approvalId]);
        $k = $this->svc->get($cid);
        if ($k && !empty($k['restricted'])) (new ContractAccessService($this->db, $this->svc))->ensureListed($cid, $newUserId, 'Asked to approve version ' . (int)$a['version_no'], (int)$c['uid']);
        $this->svc->logEvent($cid, $c, 'approval_reassigned', ['package' => (int)$a['package_id'], 'version' => (int)$a['version_no'], 'from' => (int)$a['user_id'],
                             'name' => $formerName, 'user_id' => $newUserId, 'cause' => $cause]);
        if ($k) $this->tell($k, (string)$can[$newUserId]['email'], (string)($c['name'] ?? ''), (int)$a['version_no']);
        return $new;
    }

    /** Legal side withdraws a package, with a reason. With none left in play, the contract no longer needs approval. */
    public function withdraw(array $c, int $contractId, int $packageId, string $reason): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $reason = mb_substr(trim($reason), 0, 1000);
        if (mb_strlen($reason) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_ap_reason');
        $k = $this->svc->get($contractId);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        // What a signed or locked contract was approved on stays on the record.
        if (in_array((string)$k['status'], ContractService::CLOSED, true) || $k['status'] === 'ready_for_signature') throw new RuntimeException('contracts.err_ap_status');
        $this->db->beginTransaction();
        try {
            $st = $this->db->query("UPDATE contract_approval_packages SET status = 'withdrawn', closed_at = UTC_TIMESTAMP(), closed_by = :u, withdraw_reason = :r
                                     WHERE id = :p AND contract_id = :c AND status <> 'withdrawn'",
                                   [':u' => (int)$c['uid'], ':r' => $reason, ':p' => $packageId, ':c' => $contractId]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.err_ap_closed');
            $this->svc->logEvent($contractId, $c, 'approval_withdrawn', ['package' => $packageId, 'reason' => $reason]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_approval_withdraw', 'contracts', $contractId, ['old' => ['package' => $packageId], 'new' => ['reason' => $reason]]);
    }

    /**
     * The check before a version is locked for signature. Returns 'none' when the contract has no package in play,
     * 'approved' when the package in play approves this file; throws otherwise. $coveredBy is the agreed version a
     * clean copy was made from (same text, changes accepted): approval of that version covers the clean copy.
     */
    public function gate(int $contractId, int $versionId, ?int $coveredBy = null): array
    {
        $p = $this->current($contractId);
        if (!$p) return ['state' => 'none'];
        $ok = $p['status'] === 'approved' && hash_equals((string)$p['sha256'], (string)$p['version_sha256'])
            && ((int)$p['version_id'] === $versionId || ($coveredBy && (int)$p['version_id'] === $coveredBy));
        if (!$ok) throw new RuntimeException($p['status'] === 'approved' ? 'contracts.err_ap_gate_version' : 'contracts.err_ap_gate');
        return ['state' => 'approved', 'package' => (int)$p['id'], 'version' => (int)$p['version_no'], 'sha256' => (string)$p['sha256']];
    }

    /** Open packages waiting on this user, for the contracts list. */
    public function pendingFor(int $uid): array
    {
        [$w, $p] = ContractPolicy::actorScope('k');
        return $this->db->fetchAll(
            "SELECT k.id, k.title, k.counterparty_name, v.version_no, p.created_at FROM contract_approvals a
               JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open'
               JOIN contracts k ON k.id = p.contract_id JOIN contract_versions v ON v.id = p.version_id
              WHERE a.user_id = :u AND a.status = 'pending' AND $w ORDER BY p.created_at LIMIT 100", [':u' => $uid] + $p);
    }

    /** Best effort: the request stands even when the email cannot be sent. */
    private function tell(array $k, string $email, string $from, int $versionNo): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if ($email === '' || !$mail->isEnabled()) return;
            $mail->sendContractEmail('contract_renewal_alert', [
                'headline' => 'Approval requested', 'contract_title' => (string)$k['title'],
                'what' => ($from !== '' ? $from : 'Legal') . ' asked you to approve version ' . $versionNo
                          . ' of this contract. Open the contract, read that version, then approve or reject it. Your decision applies to that version only.',
                'party' => (string)($k['counterparty_name'] ?? ''), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => '-', 'value' => '-',
                'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#approvals'),
            ], $email);
        } catch (Throwable $e) {
            error_log('Approval request email: ' . $e->getMessage());
        }
    }
}
