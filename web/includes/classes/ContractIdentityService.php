<?php
/**
 * CLM: what happens to a person's contract duties when their account changes.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One handler, userChanged(), for every way an account can change: deactivated or deleted through SCIM, by an
 * administrator or by a scheduled action, or moved out of the groups that gave it a duty. It is safe to call any
 * number of times for the same change: a second call finds nothing left to do and creates no second task.
 *
 * What it does for a person who can no longer carry a duty:
 *   - a pending approval is released: the package stays open and the contract stays blocked until someone on the
 *     legal side names a replacement (or withdraws the package). What others already decided is kept.
 *   - a legal owner or procurement owner of a contract that is not closed gets a task to name a successor;
 *   - an in-app signature that person still owed gets a task: nobody is ever made a signer automatically;
 *   - edit rights given to that person, entries on access lists, a notice letter handed to them and a policy
 *     change they proposed are taken back.
 * Nothing is given back when the account is activated again: duties are assigned again by a person.
 */
class ContractIdentityService
{
    const KINDS = ['approval', 'legal_owner', 'procurement_owner', 'signer'];
    const NOTE_MIN = 10;

    private Database $db;
    private ContractService $svc;
    private ?ContractApprovalService $ap = null;
    private array $memo = [];

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    /** For callers outside CLM (SCIM, user administration): never throws, does nothing when the module is off. */
    public static function notify(?Database $db, int $userId, string $source, string $formerName = ''): void
    {
        try {
            if ($userId <= 0 || !ContractService::enabled()) return;
            (new self($db))->userChanged($userId, $source, $formerName);
        } catch (Throwable $e) {
            error_log('CLM identity change (user ' . $userId . '): ' . $e->getMessage());
        }
    }

    private function approvals(): ContractApprovalService
    {
        return $this->ap ??= new ContractApprovalService($this->db, $this->svc);
    }

    private function ids(string $what): array
    {
        if (!isset($this->memo[$what])) {
            $rows = $what === 'approve' ? $this->approvals()->candidates()
                  : ($what === 'own' ? $this->svc->ownerCandidates() : (new ContractRenewalService($this->db, $this->svc))->procurementOwnerCandidates());
            $this->memo[$what] = array_map('intval', $what === 'approve' ? array_keys($rows) : array_column($rows, 'id'));
        }
        return $this->memo[$what];
    }

    /** The actor written to the activity log: the system, naming where the change came from. */
    private static function sys(string $source): array
    {
        return ['uid' => 0, 'name' => 'System (' . $source . ')', 'ip' => ''];
    }

    /**
     * The handler. Returns what it did: ['cause', 'tasks' => new tasks, 'released', 'removed'].
     * $formerName is used when the account no longer exists.
     */
    public function userChanged(int $userId, string $source = 'admin', string $formerName = ''): array
    {
        $out = ['cause' => null, 'tasks' => 0, 'released' => 0, 'removed' => 0];
        if ($userId <= 0 || !ContractService::enabled()) return $out;
        $source = preg_match('/^[a-z_]{1,20}$/', $source) ? $source : 'other';
        // Who may hold which duty is read fresh for every change: group membership may just have been edited.
        $this->memo = [];
        $u = $this->db->fetchOne("SELECT id, full_name, username, is_active FROM users WHERE id = :id", [':id' => $userId]);
        $active = $u && (int)$u['is_active'] === 1;
        $cause = !$u ? 'deleted' : ($active ? 'entitlement' : 'deactivated');
        $name = $u ? (string)($u['full_name'] ?: $u['username']) : mb_substr(trim($formerName), 0, 200);
        if ($name === '') $name = 'User #' . $userId;
        $ctx = $active ? ContractAccessService::ctxOf($this->db, $userId) : null;
        $can = [
            'approve' => $active && in_array($userId, $this->ids('approve'), true),
            'own' => $active && in_array($userId, $this->ids('own'), true),
            'proc' => $active && in_array($userId, $this->ids('proc'), true),
            'view' => $ctx && ContractPolicy::roleCan($ctx, 'view'),
            'sign' => $active && (new ContractSigningAuthority($this->db))->isAuthority($userId),
            'handoff' => $ctx && ContractPolicy::roleCan($ctx, 'intake'),
        ];
        $sys = self::sys($source);
        $new = [];
        $closed = "'" . implode("','", ContractService::CLOSED) . "'";

        if (!$can['approve']) {
            foreach ($this->db->fetchAll("SELECT a.id, a.package_id, a.contract_id, a.by_name,
                             EXISTS (SELECT 1 FROM contract_versions n JOIN contract_versions v ON v.contract_id = n.contract_id AND n.version_no > v.version_no
                                      WHERE v.id = p.version_id) AS old_version FROM contract_approvals a
                       JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open'
                      WHERE a.user_id = :u AND a.status = 'pending'", [':u' => $userId]) as $a) {
                // Asked by name, without a contract role: stands while the account is active and still has access. About an
                // older version there is nothing left to decide, and nobody has to take it over.
                if ($active && (int)$a['by_name'] === 1 && (int)$a['old_version'] === 1) continue;
                if ($active && (int)$a['by_name'] === 1 && ContractPolicy::onList($this->db, (int)$a['contract_id'], $userId, true)) continue;
                if ($this->approvals()->release((int)$a['id'], $cause, $sys)) {
                    $out['released']++;
                    if ($this->open('approval', (int)$a['contract_id'], (int)$a['id'], $userId, $name, $cause, $source)) $new[] = (int)$a['contract_id'];
                }
            }
        }
        foreach ([['own', 'legal_owner', 'legal_owner_id'], ['proc', 'procurement_owner', 'procurement_owner_id']] as [$need, $kind, $col]) {
            if ($can[$need]) continue;
            foreach ($this->db->fetchAll("SELECT id FROM contracts WHERE $col = :u AND status NOT IN ($closed)", [':u' => $userId]) as $k) {
                if ($this->open($kind, (int)$k['id'], (int)$k['id'], $userId, $name, $cause, $source)) {
                    $new[] = (int)$k['id'];
                    $this->svc->logEvent((int)$k['id'], $sys, 'duty_unassigned', ['duty' => $kind, 'user_id' => $userId, 'name' => $name, 'cause' => $cause]);
                }
            }
        }
        if (!$can['sign']) {
            foreach ($this->db->fetchAll("SELECT s.id, s.contract_id FROM contract_signers s JOIN contract_signature_requests r ON r.id = s.request_id AND r.status = 'out'
                      WHERE s.user_id = :u AND s.signed_at IS NULL AND s.declined_at IS NULL", [':u' => $userId]) as $s) {
                if ($this->open('signer', (int)$s['contract_id'], (int)$s['id'], $userId, $name, $cause, $source)) {
                    $new[] = (int)$s['contract_id'];
                    $this->svc->logEvent((int)$s['contract_id'], $sys, 'duty_unassigned', ['duty' => 'signer', 'user_id' => $userId, 'name' => $name, 'cause' => $cause]);
                }
            }
        }
        if (!$can['view']) {
            foreach ($this->db->fetchAll("SELECT DISTINCT contract_id FROM contract_delegations WHERE user_id = :u AND revoked_at IS NULL", [':u' => $userId]) as $d) {
                $n = $this->db->query("UPDATE contract_delegations SET revoked_at = UTC_TIMESTAMP(), revoked_by = NULL WHERE contract_id = :c AND user_id = :u AND revoked_at IS NULL",
                                      [':c' => $d['contract_id'], ':u' => $userId])->rowCount();
                if ($n > 0) { $out['removed']++; $this->svc->logEvent((int)$d['contract_id'], $sys, 'delegation_revoked', ['user_id' => $userId, 'cause' => $cause]); }
            }
        }
        if (!$active) {
            foreach ($this->db->fetchAll("SELECT DISTINCT contract_id FROM contract_access_grants WHERE user_id = :u AND revoked_at IS NULL", [':u' => $userId]) as $g) {
                $n = $this->db->query("UPDATE contract_access_grants SET revoked_at = UTC_TIMESTAMP(), revoked_by = NULL WHERE contract_id = :c AND user_id = :u AND revoked_at IS NULL",
                                      [':c' => $g['contract_id'], ':u' => $userId])->rowCount();
                if ($n > 0) { $out['removed']++; $this->svc->logEvent((int)$g['contract_id'], $sys, 'access_revoked', ['user_id' => $userId, 'cause' => $cause]); }
            }
            $pending = json_decode((string)getAppConfig('clm_policy_pending', ''), true);
            if (is_array($pending) && (int)($pending['by'] ?? 0) === $userId) {
                $this->db->query("DELETE FROM app_config WHERE config_key = 'clm_policy_pending'");
                getAppConfig('x', null, true);
                Auth::recordEvent(null, 'clm_policy_change_cancelled', 'app_config', null, ['old' => $pending, 'new' => ['cause' => $cause, 'user_id' => $userId]]);
                $out['removed']++;
            }
        }
        if (!$can['handoff']) {
            foreach ($this->db->fetchAll("SELECT id, contract_id, kind FROM contract_notice_letters WHERE handoff_to = :u AND status = 'handed_off'", [':u' => $userId]) as $l) {
                $n = $this->db->query("UPDATE contract_notice_letters SET status = 'draft', handoff_to = NULL, handoff_by = NULL, handoff_at = NULL, updated_at = UTC_TIMESTAMP()
                                        WHERE id = :id AND status = 'handed_off' AND handoff_to = :u", [':id' => $l['id'], ':u' => $userId])->rowCount();
                if ($n > 0) { $out['removed']++; $this->svc->logEvent((int)$l['contract_id'], $sys, 'notice_letter_recalled', ['letter' => (int)$l['id'], 'kind' => $l['kind'], 'cause' => $cause]); }
            }
        }
        $out['tasks'] = count($new);
        if ($out['tasks'] || $out['released'] || $out['removed']) {
            $out['cause'] = $cause;
            Auth::recordEvent(null, 'clm_identity_change_handled', 'users', $userId, ['new' => ['cause' => $cause, 'source' => $source, 'tasks' => $out['tasks'],
                              'approvals_released' => $out['released'], 'access_removed' => $out['removed']]]);
        }
        if ($new) $this->tell($name, $cause, count($new));
        return $out;
    }

    /** One open task per duty and person, however often the change is reported. True when this call created it. */
    private function open(string $kind, int $contractId, int $refId, int $userId, string $name, string $cause, string $source): bool
    {
        return $this->db->query("INSERT IGNORE INTO contract_identity_tasks (contract_id, kind, ref_id, former_user_id, former_name, cause, source, status, open_key, created_at)
                                 VALUES (:c, :k, :r, :u, :n, :ca, :s, 'open', 1, UTC_TIMESTAMP())",
                                [':c' => $contractId, ':k' => $kind, ':r' => $refId, ':u' => $userId, ':n' => $name, ':ca' => $cause, ':s' => $source])->rowCount() === 1;
    }

    /** Every account that holds a duty is checked again: catches changes made where no hook runs (the daily job). */
    public function sweep(string $source = 'sweep'): array
    {
        $closed = "'" . implode("','", ContractService::CLOSED) . "'";
        $ids = array_map('intval', array_column($this->db->fetchAll(
            "SELECT a.user_id AS u FROM contract_approvals a JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open' WHERE a.status = 'pending'
             UNION SELECT legal_owner_id FROM contracts WHERE legal_owner_id IS NOT NULL AND status NOT IN ($closed)
             UNION SELECT procurement_owner_id FROM contracts WHERE procurement_owner_id IS NOT NULL AND status NOT IN ($closed)
             UNION SELECT user_id FROM contract_delegations WHERE revoked_at IS NULL
             UNION SELECT user_id FROM contract_access_grants WHERE revoked_at IS NULL
             UNION SELECT handoff_to FROM contract_notice_letters WHERE status = 'handed_off' AND handoff_to IS NOT NULL
             UNION SELECT s.user_id FROM contract_signers s JOIN contract_signature_requests r ON r.id = s.request_id AND r.status = 'out'
                    WHERE s.user_id IS NOT NULL AND s.signed_at IS NULL AND s.declined_at IS NULL"), 'u'));
        $sum = ['users' => 0, 'tasks' => 0, 'released' => 0, 'removed' => 0];
        foreach (array_unique(array_filter($ids)) as $uid) {
            $r = $this->userChanged($uid, $source);
            if ($r['cause'] !== null) $sum['users']++;
            foreach (['tasks', 'released', 'removed'] as $k) $sum[$k] += $r[$k];
        }
        $sum['closed'] = $this->tidy();
        return $sum;
    }

    /** Close tasks that no longer have a subject (package withdrawn, owner changed by hand, signature request ended). */
    public function tidy(): int
    {
        $n = 0;
        foreach ([
            "t.kind = 'approval' AND NOT EXISTS (SELECT 1 FROM contract_approvals a JOIN contract_approval_packages p ON p.id = a.package_id
                 WHERE a.id = t.ref_id AND a.status = 'reassigned' AND a.replaced_by IS NULL AND p.status = 'open')",
            "t.kind = 'legal_owner' AND NOT EXISTS (SELECT 1 FROM contracts c WHERE c.id = t.contract_id AND c.legal_owner_id = t.former_user_id)",
            "t.kind = 'procurement_owner' AND NOT EXISTS (SELECT 1 FROM contracts c WHERE c.id = t.contract_id AND c.procurement_owner_id = t.former_user_id)",
            "t.kind = 'signer' AND NOT EXISTS (SELECT 1 FROM contract_signers s JOIN contract_signature_requests r ON r.id = s.request_id
                 WHERE s.id = t.ref_id AND r.status = 'out' AND s.signed_at IS NULL AND s.declined_at IS NULL)",
        ] as $moot) {
            $n += $this->db->query("UPDATE contract_identity_tasks t SET t.status = 'closed', t.open_key = NULL, t.resolved_at = UTC_TIMESTAMP()
                                     WHERE t.status = 'open' AND $moot")->rowCount();
        }
        return $n;
    }

    /** Open tasks the reader may see, oldest first. Legal side only. */
    public function queue(array $c, int $limit = 200): array
    {
        if (!ContractService::isLegalSide($c)) return [];
        $this->tidy();
        [$w, $p] = ContractPolicy::scope($c, 'c');
        return $this->db->fetchAll("SELECT t.id, t.contract_id, t.kind, t.ref_id, t.former_user_id, t.former_name, t.cause, t.source, t.created_at, c.title, c.status
                                      FROM contract_identity_tasks t JOIN contracts c ON c.id = t.contract_id
                                     WHERE t.status = 'open' AND $w ORDER BY t.id LIMIT " . max(1, min(500, $limit)), $p);
    }

    public function openCount(array $c): int
    {
        return count($this->queue($c, 500));
    }

    /** Open tasks of one contract, by kind => [task]. */
    public function forContract(int $contractId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT * FROM contract_identity_tasks WHERE contract_id = :c AND status = 'open' ORDER BY id", [':c' => $contractId]) as $t) $out[$t['kind']][] = $t;
        return $out;
    }

    /** Who can take over a duty of this kind: [id => name]. A signer is never replaced here. */
    public function candidates(string $kind): array
    {
        $rows = $kind === 'approval' ? $this->approvals()->candidates()
              : ($kind === 'legal_owner' ? $this->svc->ownerCandidates()
              : ($kind === 'procurement_owner' ? (new ContractRenewalService($this->db, $this->svc))->procurementOwnerCandidates() : []));
        $out = [];
        foreach ($rows as $r) $out[(int)$r['id']] = (string)($r['full_name'] ?: $r['username']);
        return $out;
    }

    /**
     * The legal side settles a task: names the replacement (approval, owners) or, for a signature, writes down what
     * was done about it. The replacement is chosen by a person, checked against who may hold the duty today.
     */
    public function resolve(array $c, int $taskId, int $replacementId, string $note = ''): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $note = mb_substr(trim($note), 0, 1000);
        $this->tidy();
        $of = $this->db->fetchOne("SELECT contract_id FROM contract_identity_tasks WHERE id = :id", [':id' => $taskId]);
        $this->db->beginFresh('contracts', (int)($of['contract_id'] ?? 0));
        try {
            $t = $this->db->fetchOne("SELECT * FROM contract_identity_tasks WHERE id = :id FOR UPDATE", [':id' => $taskId]);
            if (!$t || $t['status'] !== 'open') throw new RuntimeException('contracts.err_id_task');
            $cid = (int)$t['contract_id'];
            $k = $this->svc->get($cid);
            if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
            $former = (int)$t['former_user_id'];
            if ($t['kind'] === 'signer') {
                if (mb_strlen($note) < self::NOTE_MIN) throw new InvalidArgumentException('contracts.err_id_note');
                $replacementId = 0;
            } else {
                if ($replacementId === $former || !isset($this->candidates($t['kind'])[$replacementId])) throw new InvalidArgumentException('contracts.err_id_replacement');
                if ($t['kind'] === 'approval') {
                    $this->approvals()->replaceApprover($c, (int)$t['ref_id'], $replacementId, (string)$t['cause']);
                } else {
                    $col = $t['kind'] === 'legal_owner' ? 'legal_owner_id' : 'procurement_owner_id';
                    $n = $this->db->query("UPDATE contracts SET $col = :n WHERE id = :id AND $col = :o", [':n' => $replacementId, ':id' => $cid, ':o' => $former])->rowCount();
                    if ($n !== 1) throw new RuntimeException('contracts.err_id_task');
                    if (!empty($k['restricted'])) (new ContractAccessService($this->db, $this->svc))->ensureListed($cid, $replacementId, 'Took over as ' . str_replace('_', ' ', $t['kind']), (int)$c['uid']);
                }
            }
            $this->db->query("UPDATE contract_identity_tasks SET status = 'resolved', open_key = NULL, replacement_user_id = :r, resolved_by = :b, resolved_at = UTC_TIMESTAMP(), note = :n
                               WHERE id = :id", [':r' => $replacementId ?: null, ':b' => (int)$c['uid'], ':n' => $note, ':id' => $taskId]);
            $this->svc->logEvent($cid, $c, 'duty_reassigned', ['duty' => $t['kind'], 'from' => $former, 'name' => (string)$t['former_name'], 'cause' => (string)$t['cause']]
                                 + ($replacementId ? ['user_id' => $replacementId] : []) + ($note !== '' ? ['note' => $note] : []));
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_duty_reassigned', 'contracts', $cid, ['old' => ['user_id' => $former, 'duty' => $t['kind']], 'new' => ['user_id' => $replacementId ?: null, 'task' => $taskId]]);
    }

    /** True while an in-app signature is waiting for a decision by the legal side (the signer's account changed). */
    public function signerHeld(int $signerId): bool
    {
        return (bool)$this->db->fetchOne("SELECT 1 FROM contract_identity_tasks WHERE kind = 'signer' AND ref_id = :r AND status = 'open' LIMIT 1", [':r' => $signerId]);
    }

    /** Best effort, once per change: the people who manage contracts are told that duties wait in the queue. No titles. */
    private function tell(string $name, string $cause, int $n): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled()) return;
            $why = $cause === 'entitlement' ? 'no longer has the role for them' : ($cause === 'deleted' ? 'was deleted' : 'was deactivated');
            foreach ((new ContractAccessService($this->db, $this->svc))->managers(ContractPolicy::preset()) as $m) {
                if (!filter_var($m['email'] ?? '', FILTER_VALIDATE_EMAIL)) continue;
                $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => 'Contract duties need a new person', 'contract_title' => $n . ' contract ' . ($n === 1 ? 'duty' : 'duties'),
                    'what' => 'The account of ' . $name . ' ' . $why . '. ' . $n . ' contract ' . ($n === 1 ? 'duty that person held needs' : 'duties that person held need')
                              . ' a replacement. Approvals wait and the contracts stay blocked until someone is named. Open the contracts list to see the queue.',
                    'party' => '-', 'renewal' => '-', 'notice_deadline' => '-', 'expiration' => '-', 'decision' => '-', 'value' => '-',
                    'contract_url' => baseUrl('legal-contracts.php#identityQueue'),
                ], (string)$m['email']);
            }
        } catch (Throwable $e) {
            error_log('CLM identity change email: ' . $e->getMessage());
        }
    }
}
