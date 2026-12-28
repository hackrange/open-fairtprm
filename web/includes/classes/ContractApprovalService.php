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
 *
 * Approval rules (ContractApprovalRouting) can require approvals by contract type and value, in steps: the approvers
 * of a step are asked together, a later step only when the earlier one is done. A rule's requirement is not lifted by
 * withdrawing a package, and is checked again when the version is locked and when it is sent for signature.
 */
require_once __DIR__ . '/ContractApprovalRouting.php';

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
        return ContractPeople::all($this->db, 'approver');
    }

    private function newestVersion(int $contractId): ?array
    {
        return $this->db->fetchOne("SELECT id, version_no, sha256 FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $contractId]) ?: null;
    }

    /**
     * The package in play for the gate: the newest one not withdrawn. 'superseded' = a newer request was made and
     * withdrawn: this one still holds the contract back, but its approval no longer counts.
     */
    public function current(int $contractId): ?array
    {
        $p = $this->db->fetchOne(
            "SELECT p.*, v.version_no, v.sha256 AS version_sha256,
                    EXISTS (SELECT 1 FROM contract_approval_packages n WHERE n.contract_id = p.contract_id AND n.id > p.id) AS superseded
               FROM contract_approval_packages p JOIN contract_versions v ON v.id = p.version_id
              WHERE p.contract_id = :c AND p.status <> 'withdrawn' ORDER BY p.id DESC LIMIT 1", [':c' => $contractId]);
        return $p ?: null;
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
            "SELECT a.id, a.package_id, a.user_id, a.status, a.comment, a.decided_at, a.replaced_by, a.released_at, a.released_cause, a.step_no, a.rule_id,
                    COALESCE(u.full_name, t.former_name) AS full_name, u.username, COALESCE(u2.full_name, u2.username) AS replaced_by_name
               FROM contract_approvals a LEFT JOIN users u ON u.id = a.user_id
               LEFT JOIN contract_identity_tasks t ON t.kind = 'approval' AND t.ref_id = a.id AND t.former_user_id = a.user_id
               LEFT JOIN contract_approvals a2 ON a2.id = a.replaced_by LEFT JOIN users u2 ON u2.id = a2.user_id
              WHERE a.contract_id = :c ORDER BY a.step_no, a.id", [':c' => $contractId]);
        $by = [];
        foreach ($rows as $r) $by[(int)$r['package_id']][] = $r;
        foreach ($packs as &$p) {
            $p['approvers'] = $by[(int)$p['id']] ?? [];
            // The step being decided now: the lowest one with an approval still owed (0 = none owed).
            $owed = array_filter($p['approvers'], fn($a) => $a['status'] === 'pending' || ($a['status'] === 'reassigned' && $a['replaced_by'] === null));
            $p['active_step'] = $owed ? min(array_map(fn($a) => (int)$a['step_no'], $owed)) : 0;
            $p['steps'] = count(array_unique(array_map(fn($a) => (int)$a['step_no'], $p['approvers'])));
        }
        return $packs;
    }

    /** The open package that waits for this person's decision on this version (it must be the newest one), or 0. */
    public function waitingFor(int $contractId, int $versionId, int $uid): int
    {
        if ((int)($this->newestVersion($contractId)['id'] ?? 0) !== $versionId) return 0;
        foreach ($this->forContract($contractId) as $p) {
            if ($p['status'] !== 'open' || (int)$p['version_id'] !== $versionId) continue;
            foreach ($p['approvers'] as $a) if ((int)$a['user_id'] === $uid && $a['status'] === 'pending' && (int)$a['step_no'] <= (int)$p['active_step']) return (int)$p['id'];
        }
        return 0;
    }

    /**
     * Ask for approval of the newest version. $userIds: approvers the legal side adds (step 1). $picked: for each
     * approval rule that applies, who answers for it (rule id => user id). Access this gives ends with each person's
     * task, unless legal keeps them on the contract ($keep). Legal side only; the requester is never an approver.
     */
    public function request(array $c, int $contractId, array $userIds, string $note = '', array $picked = [], bool $keep = false): int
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
        $routing = new ContractApprovalRouting($this->db);
        $plan = $routing->plan($k, array_map('intval', array_filter($picked, 'is_scalar')), $ids, $can, (int)$c['uid']);
        $ids = array_keys($plan);
        if (!$ids || count($ids) > self::MAX_APPROVERS) throw new InvalidArgumentException('contracts.err_ap_approvers');
        $first = min(array_column($plan, 'step'));
        // Rules are answered by people with the role. Besides them, legal may ask anyone by name.
        $named = array_diff_key(ContractPeople::all($this->db, 'named', $ids), $can);
        if ($named && ContractPolicy::approvalRequired() && count($named) === count($ids)) throw new InvalidArgumentException('contracts.err_ap_needs_role');
        $can += $named;
        foreach ($ids as $u) if ($u === (int)$c['uid'] || !isset($can[$u])) throw new InvalidArgumentException('contracts.err_ap_approvers');
        $note = mb_substr(trim($note), 0, 1000);
        $this->db->beginFresh();
        try {
            // One package in play at a time. The contract row is locked so two requests cannot both pass this check.
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            if ($this->db->fetchOne("SELECT id FROM contract_approval_packages WHERE contract_id = :c AND status = 'open' LIMIT 1", [':c' => $contractId])) {
                throw new RuntimeException('contracts.err_ap_open');
            }
            $pid = (int)$this->db->insert('contract_approval_packages', ['contract_id' => $contractId, 'version_id' => (int)$v['id'], 'sha256' => (string)$v['sha256'],
                'status' => 'open', 'note' => $note, 'requested_by' => (int)$c['uid'] ?: null, 'terms_hash' => ContractApprovalRouting::termsHash($k),
                'risk_keys' => $routing->riskKeys($contractId)]);
            foreach ($plan as $u => $pl) {
                $this->db->insert('contract_approvals', ['package_id' => $pid, 'contract_id' => $contractId, 'user_id' => $u, 'status' => 'pending',
                    'step_no' => $pl['step'], 'rule_id' => $pl['rule'], 'notified_at' => $pl['step'] === $first ? gmdate('Y-m-d H:i:s') : null,
                    'by_name' => isset($named[$u]) ? 1 : 0]);
            }
            // An approver must be able to open the contract: a restricted one, or any when they hold no contract role.
            $acc = new ContractAccessService($this->db, $this->svc);
            $why = 'Asked to approve version ' . (int)$v['version_no'];
            foreach (!empty($k['restricted']) ? $ids : array_keys($named) as $u) {
                if ($acc->ensureListed($contractId, $u, $why, (int)$c['uid'], !$keep) && isset($named[$u])) {
                    $this->svc->logEvent($contractId, $c, 'access_granted', ['user_id' => $u, 'reason' => $why, 'policy' => ContractPolicy::revision()]);
                }
            }
            $this->svc->logEvent($contractId, $c, 'approval_requested', ['package' => $pid, 'version' => (int)$v['version_no'], 'sha256' => (string)$v['sha256'], 'approvers' => $ids,
                                 'steps' => array_map(fn($pl) => $pl['step'], $plan), 'rules' => array_values(array_filter(array_column($plan, 'rule')))]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_approval_request', 'contracts', $contractId, ['new' => ['package' => $pid, 'version' => (int)$v['version_no'], 'approvers' => $ids]]);
        // Only the first step is asked now; a later step is asked when the one before it is done.
        foreach ($plan as $u => $pl) if ($pl['step'] === $first) $this->tell($k, (string)$can[$u]['email'], (string)$c['name'], (int)$v['version_no']);
        return $pid;
    }

    /** One approver's decision on an open package. A rejection needs a reason and closes the package. */
    public function decide(array $c, int $contractId, int $packageId, string $decision, string $comment = ''): string
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::canView($c)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($decision, ['approved', 'rejected'], true)) throw new InvalidArgumentException('contracts.err_ap_decision');
        $comment = mb_substr(trim($comment), 0, 1000);
        if ($decision === 'rejected' && mb_strlen($comment) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_ap_reason');
        $ask = [];
        $this->db->beginFresh('contracts', $contractId);
        try {
            // Everything is checked behind this lock: another decision, a withdrawal or a new version may have come first.
            // The decision is checked against the approver's roles as they are now, not as they were when asked.
            $kk = $this->db->fetchOne("SELECT id, title, counterparty_name, notice_deadline, expiration_date, restricted, legal_owner_id, contract_type, contract_value, currency
                                        FROM contracts WHERE id = :id", [':id' => $contractId]);
            if (!$kk || !ContractPolicy::sees($this->db, $c, $kk)) throw new RuntimeException('contracts.err_denied');
            $p = $this->db->fetchOne(
                "SELECT p.id, p.version_id, p.sha256, p.status, p.terms_hash, p.risk_keys, p.requested_by, v.version_no, v.sha256 AS version_sha256 FROM contract_approval_packages p
                   JOIN contract_versions v ON v.id = p.version_id WHERE p.id = :p AND p.contract_id = :c", [':p' => $packageId, ':c' => $contractId]);
            if (!$p || $p['status'] !== 'open') throw new RuntimeException('contracts.err_ap_closed');
            // The approval is for one file: it must still be the newest version, byte for byte.
            $new = $this->newestVersion($contractId);
            if (!$new || (int)$new['id'] !== (int)$p['version_id'] || !hash_equals((string)$p['sha256'], (string)$p['version_sha256'])) throw new RuntimeException('contracts.err_ap_stale');
            // And for the terms it was asked for: a changed value or type means asking again.
            $routing = new ContractApprovalRouting($this->db);
            if ($routing->bound($kk, $packageId) && (string)($p['terms_hash'] ?? '') !== '' && !hash_equals((string)$p['terms_hash'], ContractApprovalRouting::termsHash($kk))) {
                throw new RuntimeException('contracts.err_ap_stale_terms');
            }
            if ($routing->bound($kk, $packageId) && $routing->riskGrew($contractId, $p)) throw new RuntimeException('contracts.err_ap_stale_risk');
            // Steps run in order: a later step decides only when every earlier one is done.
            $mine = $this->db->fetchOne("SELECT step_no FROM contract_approvals WHERE package_id = :p AND user_id = :u AND status = 'pending' FOR UPDATE",
                                        [':p' => $packageId, ':u' => (int)$c['uid']]);
            if (!$mine) throw new RuntimeException('contracts.err_ap_not_yours');
            $active = $this->activeStep($packageId);
            if ((int)$mine['step_no'] > $active) throw new RuntimeException('contracts.err_ap_wait');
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
            // The step is done and another one follows: its approvers are asked now, once.
            $next = $to === 'open' ? $this->activeStep($packageId) : 0;
            if ($next > $active) {
                $ask = $this->db->fetchAll("SELECT a.id, u.email FROM contract_approvals a JOIN users u ON u.id = a.user_id
                                            WHERE a.package_id = :p AND a.step_no = :s AND a.status = 'pending' AND a.notified_at IS NULL", [':p' => $packageId, ':s' => $next]);
                $this->db->query("UPDATE contract_approvals SET notified_at = UTC_TIMESTAMP() WHERE package_id = :p AND step_no = :s AND notified_at IS NULL", [':p' => $packageId, ':s' => $next]);
                $this->svc->logEvent($contractId, $c, 'approval_step', ['package' => $packageId, 'step' => $next]);
            }
            $this->endTaskAccess($contractId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_approval_' . $decision, 'contracts', $contractId, ['new' => ['package' => $packageId, 'package_status' => $to]]);
        if ($ask) {
            $from = (string)($this->db->fetchOne("SELECT full_name FROM users WHERE id = :u", [':u' => (int)$p['requested_by']])['full_name'] ?? '');
            foreach ($ask as $a) $this->tell($kk, (string)$a['email'], $from, (int)$p['version_no']);
        }
        if ($to !== 'open') $this->tellRequester($kk, $c, (int)$p['requested_by'], $to, (int)$p['version_no']);
        return $to;
    }

    /** The person who asked hears the outcome once, when the package closes. Never the one who just decided. */
    private function tellRequester(array $k, array $c, int $requester, string $to, int $versionNo): void
    {
        if ($requester < 1 || $requester === (int)$c['uid']) return;
        $u = $this->db->fetchOne("SELECT email FROM users WHERE id = :u AND is_active = 1", [':u' => $requester]);
        if (!$u) return;
        $who = trim((string)($c['name'] ?? '')) ?: 'An approver';
        $what = $to === 'approved' ? 'Every approver you asked has approved version ' . $versionNo . ' of this contract. ' . $who . ' was the last one.'
                                   : $who . ' rejected version ' . $versionNo . ' of this contract. Open the contract to read the reason.';
        $this->mail($k, (string)$u['email'], $to === 'approved' ? 'Contract approved' : 'Approval rejected', $what);
    }

    /** Access given only for an approval ends when that approval is over. Inside the caller's transaction. */
    private function endTaskAccess(int $contractId): void
    {
        (new ContractAccessService($this->db, $this->svc))->endTaskAccess($contractId, ['uid' => 0, 'name' => 'system']);
    }

    /** The step being decided: the lowest one with an approval still owed (a released approval without a replacement counts). 0 = none. */
    private function activeStep(int $packageId): int
    {
        return (int)($this->db->fetchOne("SELECT MIN(step_no) AS s FROM contract_approvals WHERE package_id = :p
                                           AND (status = 'pending' OR (status = 'reassigned' AND replaced_by IS NULL))", [':p' => $packageId])['s'] ?? 0);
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
        $this->db->beginFresh('contracts', (int)$a['contract_id']);
        try {
            $n = $this->db->query("UPDATE contract_approvals SET status = 'reassigned', released_at = UTC_TIMESTAMP(), released_cause = :c
                                    WHERE id = :id AND status = 'pending'", [':c' => $cause, ':id' => $approvalId])->rowCount();
            if ($n === 1) {
                $this->svc->logEvent((int)$a['contract_id'], $actor, 'approval_released', ['package' => (int)$a['package_id'], 'version' => (int)$a['version_no'],
                                     'user_id' => (int)$a['user_id'], 'cause' => $cause]);
                $this->endTaskAccess((int)$a['contract_id']);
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
        // The contract first, like everywhere: two people never wait for each other.
        $this->db->fetchOne("SELECT k.id FROM contracts k JOIN contract_approvals a ON a.contract_id = k.id WHERE a.id = :id FOR UPDATE", [':id' => $approvalId]);
        $a = $this->db->fetchOne("SELECT a.*, p.status AS package_status, p.requested_by, p.version_id, v.version_no FROM contract_approvals a
                                   JOIN contract_approval_packages p ON p.id = a.package_id JOIN contract_versions v ON v.id = p.version_id
                                  WHERE a.id = :id FOR UPDATE", [':id' => $approvalId]);
        if (!$a || $a['status'] !== 'reassigned' || $a['replaced_by'] !== null || $a['package_status'] !== 'open') throw new RuntimeException('contracts.err_id_task');
        $cid = (int)$a['contract_id'];
        $can = $this->candidates();
        $taken = array_map('intval', array_column($this->db->fetchAll("SELECT user_id FROM contract_approvals WHERE package_id = :p", [':p' => (int)$a['package_id']]), 'user_id'));
        if (!isset($can[$newUserId]) || $newUserId === (int)$a['requested_by'] || in_array($newUserId, $taken, true)) throw new InvalidArgumentException('contracts.err_id_replacement');
        $new = (int)$this->db->insert('contract_approvals', ['package_id' => (int)$a['package_id'], 'contract_id' => $cid, 'user_id' => $newUserId, 'status' => 'pending',
                                      'step_no' => (int)$a['step_no'], 'rule_id' => $a['rule_id'], 'notified_at' => gmdate('Y-m-d H:i:s')]);
        $this->db->query("UPDATE contract_approvals SET replaced_by = :n WHERE id = :id AND replaced_by IS NULL", [':n' => $new, ':id' => $approvalId]);
        $k = $this->svc->get($cid);
        if ($k && !empty($k['restricted'])) (new ContractAccessService($this->db, $this->svc))->ensureListed($cid, $newUserId, 'Asked to approve version ' . (int)$a['version_no'], (int)$c['uid'], true);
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
        $this->db->beginFresh('contracts', $contractId);
        try {
            $st = $this->db->query("UPDATE contract_approval_packages SET status = 'withdrawn', closed_at = UTC_TIMESTAMP(), closed_by = :u, withdraw_reason = :r
                                     WHERE id = :p AND contract_id = :c AND status <> 'withdrawn'",
                                   [':u' => (int)$c['uid'], ':r' => $reason, ':p' => $packageId, ':c' => $contractId]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.err_ap_closed');
            $this->svc->logEvent($contractId, $c, 'approval_withdrawn', ['package' => $packageId, 'reason' => $reason]);
            $this->endTaskAccess($contractId);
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
        $routing = new ContractApprovalRouting($this->db);
        $k = $this->db->fetchOne("SELECT id, contract_type, contract_value, currency FROM contracts WHERE id = :id", [':id' => $contractId]);
        if (!$p) {
            // A rule's requirement stands with no package, and after one was withdrawn.
            if ($k && $routing->matched($k)) throw new RuntimeException('contracts.err_ap_required_rule');
            return ['state' => 'none'];
        }
        $ok = $p['status'] === 'approved' && hash_equals((string)$p['sha256'], (string)$p['version_sha256'])
            && ((int)$p['version_id'] === $versionId || ($coveredBy && (int)$p['version_id'] === $coveredBy));
        if (!$ok && $p['status'] === 'approved') {
            $no = (int)($this->db->fetchOne("SELECT version_no FROM contract_versions WHERE id = :v AND contract_id = :c", [':v' => $versionId, ':c' => $contractId])['version_no'] ?? 0);
            throw new ContractApprovalRuleError('contracts.err_ap_gate_version', t('contracts.ap_gate_versions', (int)$p['version_no'], $no));
        }
        if (!$ok) throw new RuntimeException('contracts.err_ap_gate');
        if ($p['superseded']) throw new RuntimeException($k && $routing->matched($k) ? 'contracts.err_ap_required_rule' : 'contracts.err_ap_gate');
        if ($k && ($why = $routing->standing($k, $p)) !== '') throw new RuntimeException($why);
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
              WHERE a.user_id = :u AND a.status = 'pending' AND $w
                AND a.step_no = (SELECT MIN(a2.step_no) FROM contract_approvals a2 WHERE a2.package_id = a.package_id
                                  AND (a2.status = 'pending' OR (a2.status = 'reassigned' AND a2.replaced_by IS NULL)))
              ORDER BY p.created_at, p.id", [':u' => $uid] + $p);
    }

    /**
     * Checked when a locked version is sent for signature: '' or why not (i18n key). The package in play must still
     * stand for the contract's terms and the rules as they are now. An older approval never stands in for one that was
     * rejected or is still open.
     */
    public function dispatchIssue(array $contract): string
    {
        // A standard NDA goes out on its template: one that was withdrawn stops it.
        if (!class_exists('NdaRequests')) require_once __DIR__ . '/NdaRequests.php';
        if (($nda = NdaRequests::standingIssue($this->db, $contract)) !== '') return $nda;
        $routing = new ContractApprovalRouting($this->db);
        $p = $this->current((int)$contract['id']);
        if (!$p || $p['superseded']) return $routing->matched($contract) ? 'contracts.err_ap_required_rule' : ($p ? 'contracts.err_ap_gate' : '');
        if ($p['status'] !== 'approved') return 'contracts.err_ap_gate';
        return $routing->standing($contract, $p);
    }

    /** Best effort: the request stands even when the email cannot be sent. */
    private function tell(array $k, string $email, string $from, int $versionNo): void
    {
        $this->mail($k, $email, 'Approval requested', ($from !== '' ? $from : 'Legal') . ' asked you to approve version ' . $versionNo
                    . ' of this contract. Open the contract, read that version, then approve or reject it. Your decision applies to that version only.');
    }

    private function mail(array $k, string $email, string $headline, string $what): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if ($email === '' || !$mail->isEnabled()) return;
            $mail->sendContractEmail('contract_renewal_alert', [
                'headline' => $headline, 'contract_title' => (string)$k['title'],
                'what' => $what,
                'party' => (string)($k['counterparty_name'] ?? ''), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => '-',
                'value' => ($k['contract_value'] ?? null) !== null ? number_format((float)$k['contract_value'], 2) . ' ' . $k['currency'] : '-',
                'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#approvals'),
            ], $email);
        } catch (Throwable $e) {
            error_log('Approval email: ' . $e->getMessage());
        }
    }
}
