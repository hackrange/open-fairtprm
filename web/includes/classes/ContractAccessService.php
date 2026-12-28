<?php
/**
 * CLM access lists: restricting a contract, who is on its access list, exceptional access and its review, and
 * changing the access policy preset. The rules themselves are in ContractPolicy; this class makes the changes.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every change is written to the contract's hash-chained activity log and to the audit log, with the policy
 * revision in force. Exceptional access is never silent: the legal owner and the people on the access list get an
 * email, and the entry stays on the review list until a second person who manages contracts has reviewed it.
 */
require_once __DIR__ . '/ContractAccess/ReadAccess.php';
require_once __DIR__ . '/ContractAccess/Requests.php';

class ContractAccessService
{
    use ContractAccessRead;
    use ContractAccessRequests;

    const REASON_MAX = 1000;

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private function reason(string $r): string
    {
        $r = mb_substr(trim($r), 0, self::REASON_MAX);
        if (mb_strlen($r) < ContractPolicy::REASON_MIN) throw new InvalidArgumentException('contracts.err_acc_reason');
        return $r;
    }

    /** The contract, for someone who manages contracts and may open this one. */
    private function managed(array $c, int $contractId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $k = $this->db->fetchOne("SELECT id, title, status, restricted, legal_owner_id, procurement_owner_id, requested_by, counterparty_name FROM contracts WHERE id = :id",
                                 [':id' => $contractId]);
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        return $k;
    }

    /** Live entries of a contract's access list, newest first, with names. */
    public function accessList(int $contractId): array
    {
        return $this->db->fetchAll(
            "SELECT g.id, g.user_id, g.kind, g.reason, g.created_at, g.expires_at, g.ends_with_task, g.granted_by, u.full_name, u.username, u.is_active, b.full_name AS granted_by_name
               FROM contract_access_grants g JOIN users u ON u.id = g.user_id LEFT JOIN users b ON b.id = g.granted_by
              WHERE g.contract_id = :c AND g.revoked_at IS NULL AND (g.expires_at IS NULL OR g.expires_at > UTC_TIMESTAMP())
              ORDER BY g.kind, u.full_name, g.id", [':c' => $contractId]);
    }

    /** Put a user on the list if not there already. Returns true when a row was added. No permission check: callers decide. */
    public function ensureListed(int $contractId, int $userId, string $why, ?int $by, bool $endsWithTask = false): bool
    {
        // Temporary read access does not count: someone who needs to act (an approver, a delegate) gets a full entry.
        if ($userId <= 0) return false;
        if (ContractPolicy::onList($this->db, $contractId, $userId, true)) {
            // Here through an approval task and now needed for something lasting: the entry no longer ends with the task.
            if (!$endsWithTask) $this->db->query("UPDATE contract_access_grants SET ends_with_task = 0 WHERE contract_id = :c AND user_id = :u AND kind = 'grant' AND revoked_at IS NULL",
                                                 [':c' => $contractId, ':u' => $userId]);
            return false;
        }
        $this->db->insert('contract_access_grants', ['contract_id' => $contractId, 'user_id' => $userId, 'kind' => 'grant',
            'reason' => mb_substr($why, 0, self::REASON_MAX), 'granted_by' => $by ?: null, 'created_at' => self::now(), 'ends_with_task' => $endsWithTask ? 1 : 0]);
        return true;
    }

    /**
     * End access that was given only for an approval task, once that task is closed: decided, released, withdrawn, or
     * about a version that is no longer the newest. Access given in any other way is never touched. Called where a
     * task closes, and by the daily job for every contract ($contractId null). Returns how many entries ended.
     */
    public function endTaskAccess(?int $contractId, array $actor): int
    {
        $n = 0;
        $rows = $this->db->fetchAll(
            "SELECT g.id, g.contract_id, g.user_id, k.restricted, k.legal_owner_id FROM contract_access_grants g JOIN contracts k ON k.id = g.contract_id
              WHERE g.kind = 'grant' AND g.ends_with_task = 1 AND g.revoked_at IS NULL" . ($contractId ? ' AND g.contract_id = :c' : '') . "
                AND NOT EXISTS (SELECT 1 FROM contract_approvals a JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open'
                                  JOIN contract_versions v ON v.id = p.version_id
                                 WHERE a.contract_id = g.contract_id AND a.user_id = g.user_id AND a.status = 'pending'
                                   AND v.version_no = (SELECT MAX(n.version_no) FROM contract_versions n WHERE n.contract_id = g.contract_id))",
            $contractId ? [':c' => $contractId] : []);
        foreach ($rows as $g) {
            $end = fn(?string $at) => $this->db->query("UPDATE contract_access_grants SET revoked_at = :t, revoked_by = NULL WHERE id = :g", [':t' => $at, ':g' => (int)$g['id']]);
            $end(self::now());
            // A restricted contract always keeps someone who manages it.
            if ((int)$g['restricted'] === 1 && !$this->hasManager(['id' => (int)$g['contract_id']] + $g)) { $end(null); continue; }
            $this->svc->logEvent((int)$g['contract_id'], $actor, 'access_revoked', ['user_id' => (int)$g['user_id'], 'kind' => 'grant', 'cause' => 'task_closed']);
            $n++;
        }
        return $n;
    }

    /** Legal keeps someone on the contract whose access would end with their approval task. */
    public function keep(array $c, int $contractId, int $grantId): void
    {
        $this->managed($c, $contractId);
        $g = $this->db->fetchOne("SELECT id, user_id FROM contract_access_grants WHERE id = :g AND contract_id = :c AND kind = 'grant' AND ends_with_task = 1 AND revoked_at IS NULL",
                                 [':g' => $grantId, ':c' => $contractId]);
        $st = $g ? $this->db->query("UPDATE contract_access_grants SET ends_with_task = 0 WHERE id = :g AND ends_with_task = 1 AND revoked_at IS NULL", [':g' => $grantId]) : null;
        if (!$st || $st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_acc_entry');
        $this->svc->logEvent($contractId, $c, 'access_kept', ['user_id' => (int)$g['user_id'], 'policy' => ContractPolicy::revision()]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_keep', 'contracts', $contractId, ['new' => ['user_id' => (int)$g['user_id']]]);
    }

    /**
     * Restrict a contract: from now on only its legal owner and the access list may open it. The people already
     * working on it stay on the list: whoever restricts it, the procurement owner, the requester, delegates and
     * anyone asked to approve it.
     */
    public function restrict(array $c, int $contractId, string $reason): array
    {
        $k = $this->managed($c, $contractId);
        if ((int)$k['restricted'] === 1) throw new RuntimeException('contracts.err_acc_state');
        $reason = $this->reason($reason);
        $keep = array_filter([(int)$c['uid'], (int)$k['procurement_owner_id'], (int)$k['requested_by']]);
        foreach ($this->db->fetchAll("SELECT user_id FROM contract_delegations WHERE contract_id = :c AND revoked_at IS NULL", [':c' => $contractId]) as $r) $keep[] = (int)$r['user_id'];
        foreach ($this->db->fetchAll("SELECT a.user_id FROM contract_approvals a JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open'
                                       WHERE a.contract_id = :c AND a.status = 'pending'", [':c' => $contractId]) as $r) $keep[] = (int)$r['user_id'];
        $keep = array_values(array_unique(array_diff($keep, [(int)$k['legal_owner_id']])));
        $active = $keep ? array_map('intval', array_column($this->db->fetchAll("SELECT id FROM users WHERE is_active = 1 AND id IN (" . implode(',', $keep) . ")"), 'id')) : [];
        $this->db->beginFresh();
        try {
            $st = $this->db->query("UPDATE contracts SET restricted = 1, restricted_by = :u, restricted_at = :t WHERE id = :id AND restricted = 0",
                                   [':u' => (int)$c['uid'] ?: null, ':t' => self::now(), ':id' => $contractId]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.err_acc_state');
            $added = [];
            foreach ($active as $u) if ($this->ensureListed($contractId, $u, 'On the contract when it was restricted', (int)$c['uid'])) $added[] = $u;
            // A signed copy filed with the vendor's documents is open to whole roles: it comes back out.
            $withdrawn = (new ContractSignatureService($this->db, $this->svc))->withdrawFiledCopies($c, $contractId);
            $this->svc->logEvent($contractId, $c, 'access_restricted', ['reason' => $reason, 'listed' => $added, 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_restrict', 'contracts', $contractId, ['new' => ['restricted' => 1, 'reason' => $reason, 'listed' => $added, 'filed_copies_withdrawn' => $withdrawn]]);
        return $added;
    }

    /** Lift the restriction. The access list is kept as history and no longer limits anything. */
    public function unrestrict(array $c, int $contractId, string $reason): void
    {
        $k = $this->managed($c, $contractId);
        if ((int)$k['restricted'] !== 1) throw new RuntimeException('contracts.err_acc_state');
        $reason = $this->reason($reason);
        $this->db->beginFresh();
        try {
            $st = $this->db->query("UPDATE contracts SET restricted = 0, restricted_by = NULL, restricted_at = NULL WHERE id = :id AND restricted = 1", [':id' => $contractId]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.err_acc_state');
            $this->svc->logEvent($contractId, $c, 'access_unrestricted', ['reason' => $reason, 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_unrestrict', 'contracts', $contractId, ['old' => ['restricted' => 1], 'new' => ['restricted' => 0, 'reason' => $reason]]);
    }

    /** Add a user to the access list. */
    public function grant(array $c, int $contractId, int $userId, string $reason): void
    {
        $this->managed($c, $contractId);
        $reason = $this->reason($reason);
        $u = $this->db->fetchOne("SELECT id, full_name FROM users WHERE id = :id AND is_active = 1", [':id' => $userId]);
        if (!$u) throw new InvalidArgumentException('contracts.err_acc_user');
        if (ContractPolicy::onList($this->db, $contractId, $userId, true)) throw new RuntimeException('contracts.err_acc_listed');
        $this->db->beginFresh('contracts', $contractId);
        try {
            if (ContractPolicy::onList($this->db, $contractId, $userId, true)) throw new RuntimeException('contracts.err_acc_listed');
            $this->ensureListed($contractId, $userId, $reason, (int)$c['uid']);
            $this->svc->logEvent($contractId, $c, 'access_granted', ['user_id' => $userId, 'reason' => $reason, 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_grant', 'contracts', $contractId, ['new' => ['user_id' => $userId, 'reason' => $reason]]);
    }

    /**
     * Take a user off the access list (or end exceptional access early). A restricted contract always keeps at
     * least one active person who manages contracts: its legal owner, or someone on the list.
     */
    public function revoke(array $c, int $contractId, int $grantId): void
    {
        $k = $this->managed($c, $contractId);
        $g = $this->db->fetchOne("SELECT id, user_id, kind FROM contract_access_grants WHERE id = :g AND contract_id = :c AND revoked_at IS NULL", [':g' => $grantId, ':c' => $contractId]);
        if (!$g) throw new InvalidArgumentException('contracts.err_acc_entry');
        $this->db->beginFresh('contracts', $contractId);
        try {
            $k = $this->managed($c, $contractId);
            $st = $this->db->query("UPDATE contract_access_grants SET revoked_at = :t, revoked_by = :u WHERE id = :g AND revoked_at IS NULL",
                                   [':t' => self::now(), ':u' => (int)$c['uid'] ?: null, ':g' => $grantId]);
            if ($st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_acc_entry');
            if ((int)$k['restricted'] === 1 && !$this->hasManager($k)) throw new RuntimeException('contracts.err_acc_last');
            $this->svc->logEvent($contractId, $c, 'access_revoked', ['user_id' => (int)$g['user_id'], 'kind' => $g['kind'], 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_revoke', 'contracts', $contractId, ['old' => ['user_id' => (int)$g['user_id'], 'kind' => $g['kind']]]);
    }

    /** Is an active person who manages contracts still able to open this restricted contract (not counting exceptional access)? */
    public function hasManager(array $k): bool
    {
        $ids = array_map('intval', array_column($this->db->fetchAll(
            "SELECT user_id FROM contract_access_grants WHERE contract_id = :c AND kind = 'grant' AND revoked_at IS NULL
                AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())", [':c' => (int)$k['id']]), 'user_id'));
        if (!empty($k['legal_owner_id'])) $ids[] = (int)$k['legal_owner_id'];
        foreach (array_unique($ids) as $u) {
            $ctx = self::ctxOf($this->db, $u);
            if ($ctx && ContractPolicy::roleCan($ctx, 'manage')) return true;
        }
        return false;
    }

    /** A user's roles as the policy takes them, read from the database (not the session). null = not an active user. */
    public static function ctxOf(Database $db, int $uid): ?array
    {
        $u = $db->fetchOne("SELECT id, full_name, username, email, is_admin, is_super_admin FROM users WHERE id = :id AND is_active = 1", [':id' => $uid]);
        if (!$u) return null;
        $groups = array_column($db->fetchAll("SELECT g.group_name FROM acl_groups g JOIN user_acl_groups ug ON ug.group_id = g.id
                                               WHERE ug.user_id = :u AND g.is_active = 1", [':u' => $uid]), 'group_name');
        return ['uid' => $uid, 'name' => (string)($u['full_name'] ?: $u['username']), 'email' => (string)$u['email'], 'ip' => '',
                'admin' => (int)$u['is_super_admin'] === 1 || (int)$u['is_admin'] === 1 || in_array('administrator', $groups, true),
                'super' => (int)$u['is_super_admin'] === 1,
                'cyber' => in_array('cyber_tprm', $groups, true), 'legal' => in_array('legal', $groups, true),
                'procurement' => in_array('procurement', $groups, true), 'auditor' => in_array('auditor', $groups, true)];
    }

    // ------------------------------------------------------------------
    // Exceptional access
    // ------------------------------------------------------------------

    /**
     * Exceptional access to a contract the user may not open: a written reason, a few hours, an email to the legal
     * owner and the access list, and a review by a second person afterwards. Returns the end time (UTC).
     */
    public function breakGlass(array $c, int $contractId, string $reason): string
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractPolicy::mayBreakGlass($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, counterparty_name, notice_deadline, expiration_date FROM contracts WHERE id = :id", [':id' => $contractId]);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if (ContractPolicy::sees($this->db, $c, $k)) throw new RuntimeException('contracts.err_acc_state');
        $reason = $this->reason($reason);
        $hours = ContractPolicy::exceptionalHours();
        $until = gmdate('Y-m-d H:i:s', time() + $hours * 3600);
        $this->db->beginFresh('contracts', $contractId);
        try {
            $gid = (int)$this->db->insert('contract_access_grants', ['contract_id' => $contractId, 'user_id' => (int)$c['uid'], 'kind' => 'exceptional',
                'reason' => $reason, 'granted_by' => (int)$c['uid'], 'created_at' => self::now(), 'expires_at' => $until]);
            $this->svc->logEvent($contractId, $c, 'access_exceptional', ['entry' => $gid, 'reason' => $reason, 'until' => $until, 'hours' => $hours, 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_exceptional', 'contracts', $contractId, ['new' => ['entry' => $gid, 'reason' => $reason, 'until' => $until]]);
        $this->tellExceptional($k, $c, $reason, $until, $gid);
        return $until;
    }

    /** Exceptional access not yet reviewed, oldest first. Titles only for contracts this user may open. */
    public function toReview(array $c): array
    {
        if (!ContractService::isLegalSide($c)) return [];
        $rows = $this->db->fetchAll(
            "SELECT g.id, g.contract_id, g.user_id, g.reason, g.created_at, g.expires_at, g.revoked_at, u.full_name, u.username,
                    k.title, k.restricted, k.legal_owner_id
               FROM contract_access_grants g JOIN users u ON u.id = g.user_id JOIN contracts k ON k.id = g.contract_id
              WHERE g.kind = 'exceptional' AND g.reviewed_at IS NULL ORDER BY g.id LIMIT 200");
        foreach ($rows as &$r) {
            $r['own'] = (int)$r['user_id'] === (int)$c['uid'];
            if (!ContractPolicy::sees($this->db, $c, ['id' => (int)$r['contract_id'], 'restricted' => $r['restricted'], 'legal_owner_id' => $r['legal_owner_id']])) $r['title'] = null;
        }
        unset($r);
        return $rows;
    }

    /** A second person who manages contracts reviews one exceptional access. Never the person who took it. */
    public function review(array $c, int $grantId, string $note): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $note = mb_substr(trim($note), 0, self::REASON_MAX);
        if (mb_strlen($note) < 10) throw new InvalidArgumentException('contracts.err_acc_note');
        $g = $this->db->fetchOne("SELECT id, contract_id, user_id FROM contract_access_grants WHERE id = :g AND kind = 'exceptional' AND reviewed_at IS NULL", [':g' => $grantId]);
        if (!$g) throw new InvalidArgumentException('contracts.err_acc_entry');
        if ((int)$g['user_id'] === (int)$c['uid']) throw new RuntimeException('contracts.err_acc_own');
        $this->db->beginFresh('contracts', (int)$g['contract_id']);
        try {
            $st = $this->db->query("UPDATE contract_access_grants SET reviewed_at = :t, reviewed_by = :u, review_note = :n WHERE id = :g AND reviewed_at IS NULL",
                                   [':t' => self::now(), ':u' => (int)$c['uid'], ':n' => $note, ':g' => $grantId]);
            if ($st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_acc_entry');
            $this->svc->logEvent((int)$g['contract_id'], $c, 'access_exceptional_reviewed', ['entry' => $grantId, 'user_id' => (int)$g['user_id'], 'note' => $note]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_access_exceptional_review', 'contracts', (int)$g['contract_id'], ['new' => ['entry' => $grantId, 'note' => $note]]);
    }

    /** Best effort: the access stands and stays on the review list even when no email can be sent. */
    private function tellExceptional(array $k, array $c, string $reason, string $until, int $gid): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled()) return;
            $ids = array_map('intval', array_column($this->db->fetchAll(
                "SELECT user_id FROM contract_access_grants WHERE contract_id = :c AND kind = 'grant' AND revoked_at IS NULL", [':c' => (int)$k['id']]), 'user_id'));
            if (!empty($k['legal_owner_id'])) $ids[] = (int)$k['legal_owner_id'];
            $ids = array_values(array_diff(array_unique($ids), [(int)$c['uid']]));
            if (!$ids) return;
            $to = array_filter(array_column($this->db->fetchAll("SELECT email FROM users WHERE is_active = 1 AND id IN (" . implode(',', $ids) . ")"), 'email'));
            foreach ($to as $email) {
                $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => 'Exceptional access taken', 'contract_title' => (string)$k['title'],
                    'what' => (string)$c['name'] . ' took exceptional access to this restricted contract until ' . ContractService::localTime($until)
                              . '. Reason given: ' . $reason . ' The access is on the review list in CLM Settings until a second person reviews it.',
                    'party' => (string)($k['counterparty_name'] ?? ''), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                    'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => '-', 'value' => '-',
                    'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#access'),
                ], (string)$email);
            }
        } catch (Throwable $e) {
            error_log('Exceptional access email: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // The preset
    // ------------------------------------------------------------------

    /** May start or confirm a change of the preset: someone who manages contracts, or an administrator. */
    public static function mayConfigure(array $c): bool
    {
        return !empty($c['uid']) && empty($c['api']) && (ContractPolicy::roleCan($c, 'manage') || !empty($c['admin']));
    }

    public function pendingPreset(): ?array
    {
        $p = json_decode((string)getAppConfig('clm_policy_pending', ''), true);
        return is_array($p) && in_array($p['to'] ?? '', ContractPolicy::PRESETS, true) ? $p : null;
    }

    private function setCfg(string $k, string $v): void
    {
        $this->db->query('INSERT INTO app_config (config_key, config_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)', [':k' => $k, ':v' => $v]);
    }

    /** Active users who would manage contracts under a preset. */
    public function managers(string $preset): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT id FROM users WHERE is_active = 1 LIMIT 5000") as $u) {
            $ctx = self::ctxOf($this->db, (int)$u['id']);
            if ($ctx && ContractPolicy::roleCan($ctx, 'manage', $preset)) $out[] = $ctx;
        }
        return $out;
    }

    /**
     * Change the preset. Tightening (to enterprise) takes effect at once, and needs at least one active Legal
     * user, or nobody could manage contracts. Loosening (to small_team) lets administrators manage contracts, so
     * it is proposed by one person and confirmed by a second person in the Legal group.
     * With no active Legal user left, an administrator's change applies at once (recovery), and is logged as such.
     * Returns 'applied' or 'pending'.
     */
    public function setPreset(array $c, string $to): string
    {
        if (!self::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($to, ContractPolicy::PRESETS, true)) throw new InvalidArgumentException('contracts.err_pol_preset');
        $from = ContractPolicy::preset();
        if ($to === $from) throw new RuntimeException('contracts.err_pol_same');
        $legal = $this->managers('enterprise');
        if ($to === 'enterprise') {
            if (!$legal) throw new RuntimeException('contracts.err_pol_no_legal');
            return $this->applyPreset($c, $from, $to, 'applied');
        }
        $others = array_filter($legal, fn($u) => (int)$u['uid'] !== (int)$c['uid']);
        if (!$others) {
            // Nobody else could confirm it. A lone Legal user or, with no Legal user at all, an administrator decides.
            return $this->applyPreset($c, $from, $to, $legal ? 'applied (no second Legal user)' : 'applied (recovery: no active Legal user)');
        }
        $this->setCfg('clm_policy_pending', json_encode(['to' => $to, 'by' => (int)$c['uid'], 'by_name' => (string)$c['name'], 'at' => self::now()]));
        getAppConfig('clm_policy_pending', '', true);
        Auth::recordEvent($c['uid'] ?: null, 'clm_policy_proposed', 'app_config', null, ['old' => ['clm_policy_preset' => $from], 'new' => ['proposed' => $to]]);
        return 'pending';
    }

    /** A second person in the Legal group confirms the pending change. */
    public function confirmPreset(array $c): void
    {
        $p = $this->pendingPreset();
        if (!$p) throw new RuntimeException('contracts.err_pol_none');
        if (empty($c['legal']) || (int)$p['by'] === (int)$c['uid']) throw new RuntimeException('contracts.err_pol_second');
        $this->applyPreset($c, ContractPolicy::preset(), (string)$p['to'], 'confirmed (proposed by user ' . (int)$p['by'] . ')');
    }

    /** Drop the pending change: whoever proposed it, or anyone who may configure. */
    public function cancelPreset(array $c): void
    {
        if (!self::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        $p = $this->pendingPreset();
        if (!$p) throw new RuntimeException('contracts.err_pol_none');
        $this->db->query("DELETE FROM app_config WHERE config_key = 'clm_policy_pending'");
        getAppConfig('clm_policy_pending', '', true);
        Auth::recordEvent($c['uid'] ?: null, 'clm_policy_cancelled', 'app_config', null, ['old' => ['proposed' => $p['to']]]);
    }

    private function applyPreset(array $c, string $from, string $to, string $how): string
    {
        $no = (int)getAppConfig('clm_policy_change_no', '0') + 1;
        $this->setCfg('clm_policy_preset', $to);
        $this->setCfg('clm_policy_change_no', (string)$no);
        $this->db->query("DELETE FROM app_config WHERE config_key = 'clm_policy_pending'");
        getAppConfig('clm_policy_preset', '', true);
        Auth::recordEvent($c['uid'] ?: null, 'clm_policy_changed', 'app_config', null,
                          ['old' => ['clm_policy_preset' => $from], 'new' => ['clm_policy_preset' => $to, 'how' => $how, 'revision' => ContractPolicy::revision()]]);
        return 'applied';
    }

    public function setExceptionalHours(array $c, int $hours): void
    {
        if (!self::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        if ($hours < ContractPolicy::HOURS_MIN || $hours > ContractPolicy::HOURS_MAX) throw new InvalidArgumentException('contracts.err_pol_hours');
        $old = ContractPolicy::exceptionalHours();
        if ($old === $hours) return;
        $this->setCfg('clm_exceptional_hours', (string)$hours);
        getAppConfig('clm_exceptional_hours', '', true);
        Auth::recordEvent($c['uid'] ?: null, 'clm_policy_hours', 'app_config', null, ['old' => ['clm_exceptional_hours' => $old], 'new' => ['clm_exceptional_hours' => $hours]]);
    }

    /**
     * What each active user with any CLM duty may do under each preset, for the comparison on the settings page.
     * Changes nothing. Rows: id, name, small_team, enterprise (manage | review | intake | view | none).
     */
    public function comparison(): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT id FROM users WHERE is_active = 1 ORDER BY full_name, username LIMIT 5000") as $u) {
            $ctx = self::ctxOf($this->db, (int)$u['id']);
            if (!$ctx) continue;
            $a = ContractPolicy::duty($ctx, 'small_team');
            $b = ContractPolicy::duty($ctx, 'enterprise');
            if ($a === 'none' && $b === 'none') continue;
            $out[] = ['id' => $ctx['uid'], 'name' => $ctx['name'], 'small_team' => $a, 'enterprise' => $b];
        }
        return $out;
    }
}
