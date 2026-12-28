<?php
/**
 * ContractObligations: what has to be done under a signed contract, by whom and by when, with proof.
 *
 * An obligation is a rule with its passage in the contract (contract_obligations). Legal confirms it; only then does
 * it make items (one per date or event), tasks and emails. A rule is never changed in place: replace() closes it and
 * starts a successor, so finished work keeps the rule it was done under.
 *
 * Who may do what: people who can open the contract read; the legal side adds, confirms, replaces and closes rules,
 * starts events, waives, and checks proof somebody else sent. The named owner and backup see and report their own
 * items, also without any access to the contract. A restricted contract tells nobody who may not open it.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once __DIR__ . '/ContractObligations/Items.php';
require_once __DIR__ . '/ContractObligations/Work.php';
require_once __DIR__ . '/ContractObligations/Remind.php';

class ContractObligations
{
    use ContractObligationsItems, ContractObligationsWork, ContractObligationsRemind;

    const WHO = ['us', 'them'];
    const KINDS = ['once', 'repeat', 'event'];
    const REASON_MIN = 10;
    const REMIND_MAX = 180;
    /** Terms that give the time after an event, with the unit they are stated in. */
    const TERMS = ['incident_notice' => 'hours', 'breach_notice' => 'hours', 'data_deletion' => 'days'];
    const HOLIDAYS_KEY = 'clm_holidays';

    private Database $db;
    private ContractService $svc;
    /** The time "now" (UTC), so that a test can move it. */
    private ?string $clock = null;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    public function setNow(?string $utc): void { $this->clock = $utc; }

    /** SQL: user u is not in the auditor group. */
    const NO_AUDITOR = "NOT EXISTS (SELECT 1 FROM user_acl_groups ag JOIN acl_groups gr ON gr.id = ag.group_id WHERE ag.user_id = u.id AND gr.group_name = 'auditor')";

    private function now(): string { return $this->clock ?? gmdate('Y-m-d H:i:s'); }

    private static function text(string $s, int $max, bool $lines = false): string
    {
        $s = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', mb_scrub($s, 'UTF-8')) ?? '';
        if (!$lines) $s = preg_replace('/\s+/u', ' ', $s) ?? '';
        return mb_substr(trim($s), 0, $max);
    }

    /** Company holidays (local dates) that business days leave out. */
    public static function holidays(): array
    {
        preg_match_all('/\b\d{4}-\d{2}-\d{2}\b/', (string)getAppConfig(self::HOLIDAYS_KEY, ''), $m);
        return array_values(array_unique($m[0]));
    }

    /** The contract for the legal side, or an error that never says whether it exists. */
    private function forLegal(array $c, int $contractId, bool $lock = false): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $k = $this->contract($contractId, $lock);
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        if (ContractPolicy::readOnly($this->db, $c, $k)) throw new RuntimeException('contracts.err_read_only');
        if (!empty($k['inactive'])) throw new RuntimeException('contracts.err_denied');
        return $k;
    }

    private function contract(int $id, bool $lock = false): ?array
    {
        return $this->db->fetchOne("SELECT id, title, status, status_changed_at, restricted, legal_owner_id, inactive, requested_by FROM contracts WHERE id = :id"
                                   . ($lock ? ' FOR UPDATE' : ''), [':id' => $id]) ?: null;
    }

    /** An active person who may be named: on a restricted contract only someone who can open it. */
    private function person(array $k, $id): ?int
    {
        $id = (int)$id;
        if ($id <= 0) return null;
        // Auditors only read, so they are never given work.
        if (!$this->db->fetchOne("SELECT u.id FROM users u WHERE u.id = :u AND u.is_active = 1 AND " . self::NO_AUDITOR, [':u' => $id]) || !ContractPolicy::mayNotify($this->db, $k, [$id])) {
            throw new InvalidArgumentException('contracts.err_ob_person');
        }
        return $id;
    }

    /** The checked columns of a rule. $found: a proposal of the AI review, whose missing dates Legal fills in when confirming. */
    private function checked(array $k, array $in, bool $found = false): array
    {
        $title = self::text((string)($in['title'] ?? ''), 200);
        $who = (string)($in['who'] ?? ''); $kind = (string)($in['kind'] ?? '');
        if ($title === '') throw new InvalidArgumentException('contracts.err_ob_title');
        if (!in_array($who, self::WHO, true) || !in_array($kind, self::KINDS, true)) throw new InvalidArgumentException('contracts.err_generic');
        $row = ['title' => $title, 'who' => $who, 'kind' => $kind, 'first_due' => null, 'every_months' => null, 'offset_n' => null, 'offset_unit' => null, 'term_key' => null];
        if ($kind === 'event') {
            $term = (string)($in['term_key'] ?? '');
            if ($term !== '') {
                if (!isset(self::TERMS[$term])) throw new InvalidArgumentException('contracts.err_term_key');
                $row['term_key'] = $term;
            } else {
                $n = trim((string)($in['offset_n'] ?? '')); $unit = (string)($in['offset_unit'] ?? '');
                if ($found && ($n === '0' || !isset(ContractObligationClock::MOST[$unit]) || (int)$n > ContractObligationClock::MOST[$unit])) $n = $unit = '';
                elseif (!ctype_digit($n) || strlen($n) > 6 || !isset(ContractObligationClock::MOST[$unit]) || (int)$n > ContractObligationClock::MOST[$unit]) {
                    throw new InvalidArgumentException('contracts.err_ob_offset');
                }
                $row['offset_n'] = $n === '' ? null : (int)$n; $row['offset_unit'] = $unit ?: null;
            }
        } else {
            try { $row['first_due'] = self::day((string)($in['first_due'] ?? '')); } catch (InvalidArgumentException $e) { if (!$found) throw $e; }
            if ($kind === 'repeat') {
                $every = (int)($in['every_months'] ?? 0);
                $ok = $every >= 1 && $every <= ContractObligationClock::MOST['months'];
                if (!$ok && !$found) throw new InvalidArgumentException('contracts.err_ob_repeat');
                $row['every_months'] = $ok ? $every : null;
            }
        }
        $row['owner_id'] = $this->person($k, $in['owner_id'] ?? 0);
        $row['backup_id'] = $this->person($k, $in['backup_id'] ?? 0);
        if ($row['backup_id'] !== null && $row['backup_id'] === $row['owner_id']) throw new InvalidArgumentException('contracts.err_ob_backup');
        $row['zone'] = date_default_timezone_get();
        $row['remind_days'] = max(0, min(self::REMIND_MAX, (int)($in['remind_days'] ?? 14)));
        $row['proof_needed'] = empty($in['proof_needed']) ? 0 : 1;
        $row['survives_end'] = empty($in['survives_end']) ? 0 : 1;
        $version = (int)($in['version_id'] ?? 0);
        if ($version && !$this->db->fetchOne("SELECT id FROM contract_versions WHERE id = :v AND contract_id = :c", [':v' => $version, ':c' => (int)$k['id']])) {
            throw new InvalidArgumentException('contracts.err_not_found');
        }
        $row['version_id'] = $version ?: null;
        $row['source_locator'] = self::text((string)($in['source_locator'] ?? ''), 120);
        $row['source_quote'] = self::text((string)($in['source_quote'] ?? ''), 2000, true);
        return $row;
    }

    private static function day(string $d): string
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        if (!$dt || $dt->format('Y-m-d') !== $d || $d < '2000-01-01' || $d > '2100-12-31') throw new InvalidArgumentException('contracts.err_date');
        return $d;
    }

    /** Record a proposed obligation of a signed contract. $method: who found it, a person or the AI review. */
    public function add(array $c, int $contractId, array $in, string $method = 'manual'): int
    {
        return $this->inOne(function () use ($c, $contractId, $in, $method) {
            $k = $this->forLegal($c, $contractId, true);
            if (!in_array($k['status'], ContractService::CLOSED, true)) throw new InvalidArgumentException('contracts.err_ob_unsigned');
            $row = $this->checked($k, $in, $method === 'ai');
            $id = (int)$this->db->insert('contract_obligations', $row + ['contract_id' => $contractId, 'method' => $method === 'ai' ? 'ai' : 'manual',
                'status' => 'proposed', 'created_by' => (int)$c['uid'] ?: null, 'created_at' => $this->now()]);
            $this->log($c, $contractId, 'obligation_added', ['obligation' => $id, 'title' => $row['title'], 'who' => $row['who'], 'method' => $method]);
            return $id;
        });
    }

    /** Legal confirms a proposal, as it is or with the fields of its form: from now on it makes items. Someone has to own it. */
    public function confirm(array $c, int $contractId, int $id, ?array $in = null): void
    {
        $this->inOne(function () use ($c, $contractId, $id, $in) {
            $k = $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] !== 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            // Checked again in full: a proposal of the AI review can lack its date, and an owner can have left.
            $row = $this->checked($k, $in === null ? $o : $in + ['version_id' => $o['version_id']]);
            if (!$row['owner_id']) throw new InvalidArgumentException('contracts.err_ob_owner');
            $this->db->update('contract_obligations', $row + ['status' => 'confirmed', 'confirmed_by' => (int)$c['uid'] ?: null, 'confirmed_at' => $this->now()], 'id = :id', [':id' => $id]);
            $this->makeItems($this->rule($contractId, $id));
            $this->log($c, $contractId, 'obligation_confirmed', ['obligation' => $id, 'title' => $row['title'], 'changed' => $in !== null]);
        });
    }

    /** Close a rule with a reason. Open items not due yet fall away; what was due before stays owed. */
    public function close(array $c, int $contractId, int $id, string $reason): void
    {
        $reason = $this->reason($reason);
        $this->inOne(function () use ($c, $contractId, $id, $reason) {
            $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] === 'closed') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->closeRule($c, $o, $reason);
            $this->log($c, $contractId, 'obligation_closed', ['obligation' => $id, 'title' => $o['title'], 'reason' => $reason]);
        });
    }

    /** Change a confirmed rule: the old one is closed, a confirmed successor takes over the open work. */
    public function replace(array $c, int $contractId, int $id, array $in, string $reason): int
    {
        $reason = $this->reason($reason);
        return $this->inOne(function () use ($c, $contractId, $id, $in, $reason) {
            $k = $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] !== 'confirmed') throw new InvalidArgumentException('contracts.err_ob_state');
            $row = $this->checked($k, $in);
            if (!$row['owner_id']) throw new InvalidArgumentException('contracts.err_ob_owner');
            $carried = $this->closeRule($c, $o, $reason);
            $last = null;
            if ($row['kind'] !== 'event') {
                $last = $this->db->fetchOne("SELECT MAX(item_key) k FROM contract_obligation_items WHERE obligation_id = :o AND state <> 'replaced'", [':o' => $id])['k'] ?? null;
                if ($o['kind'] === 'event') $last = null;
            }
            $now = $this->now();
            $new = (int)$this->db->insert('contract_obligations', $row + ['contract_id' => $contractId, 'method' => 'manual', 'status' => 'confirmed', 'predecessor_id' => $id,
                'items_after' => $last, 'created_by' => (int)$c['uid'] ?: null, 'created_at' => $now, 'confirmed_by' => (int)$c['uid'] ?: null, 'confirmed_at' => $now]);
            $o2 = $this->rule($contractId, $new);
            if ($row['kind'] !== 'event') $this->makeItems($o2);
            // Dates are not events: only an event that is still open goes on under the new rule.
            elseif ($o['kind'] === 'event') foreach ($carried as $i) $this->makeEvent($o2, (string)$i['item_key'], $i['trigger_at']);
            foreach ($carried as $i) $this->carry($o2, $i, $last !== null ? (string)$last : '');
            // Overdue work and proof to check stay with the old rule and its dates, but not with the old owner.
            $this->handOver($o, $row['owner_id'], $row['backup_id']);
            $this->log($c, $contractId, 'obligation_replaced', ['obligation' => $new, 'old' => $id, 'title' => $row['title'], 'reason' => $reason]);
            return $new;
        });
    }

    /** Give the work of a rule to somebody else, also when the rule is closed and only overdue work is left. */
    public function reassign(array $c, int $contractId, int $id, $owner, $backup): void
    {
        $this->inOne(function () use ($c, $contractId, $id, $owner, $backup) {
            $k = $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] === 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            [$owner, $backup] = [$this->person($k, $owner), $this->person($k, $backup)];
            if (!$owner) throw new InvalidArgumentException('contracts.err_ob_owner');
            if ($owner === $backup) throw new InvalidArgumentException('contracts.err_ob_backup');
            $this->handOver($o, $owner, $backup);
            $this->log($c, $contractId, 'obligation_reassigned', ['obligation' => $id, 'title' => $o['title'], 'owner' => $owner, 'backup' => $backup, 'from' => (int)$o['owner_id']]);
        });
    }

    private function handOver(array $o, int $owner, ?int $backup): void
    {
        $this->db->update('contract_obligations', ['owner_id' => $owner, 'backup_id' => $backup], 'id = :id', [':id' => (int)$o['id']]);
        // The new owner has not been told anything yet.
        if ($owner !== (int)$o['owner_id']) $this->db->query("DELETE a FROM contract_obligation_alerts a JOIN contract_obligation_items i ON i.id = a.item_id WHERE i.obligation_id = :o AND i.state = 'open'",
                                                             [':o' => (int)$o['id']]);
    }

    /** Remove a proposal nobody confirmed (kept on the activity log). */
    public function dismiss(array $c, int $contractId, int $id): void
    {
        $this->inOne(function () use ($c, $contractId, $id) {
            $this->forLegal($c, $contractId, true);
            $o = $this->rule($contractId, $id);
            if ($o['status'] !== 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->query("DELETE FROM contract_obligations WHERE id = :id AND status = 'proposed'", [':id' => $id]);
            $this->log($c, $contractId, 'obligation_dismissed', ['obligation' => $id, 'title' => $o['title']]);
        });
    }

    private function closeRule(array $c, array $o, string $reason): array
    {
        $now = $this->now();
        // Not due yet (open or waived), or an event with no known start: carried over to a successor, or no longer owed.
        $open = $this->db->fetchAll("SELECT * FROM contract_obligation_items WHERE obligation_id = :o AND state IN ('open', 'waived') AND (due_at IS NULL OR due_at > :n) FOR UPDATE",
                                    [':o' => (int)$o['id'], ':n' => $now]);
        foreach ($open as $i) $this->db->update('contract_obligation_items', ['state' => 'replaced'], 'id = :id', [':id' => (int)$i['id']]);
        $this->db->update('contract_obligations', ['status' => 'closed', 'closed_by' => (int)$c['uid'] ?: null, 'closed_at' => $now, 'close_reason' => $reason],
                          'id = :id', [':id' => (int)$o['id']]);
        return $open;
    }

    private function rule(int $contractId, int $id): array
    {
        $o = $this->db->fetchOne("SELECT * FROM contract_obligations WHERE id = :id AND contract_id = :c FOR UPDATE", [':id' => $id, ':c' => $contractId]);
        if (!$o) throw new InvalidArgumentException('contracts.err_not_found');
        return $o;
    }

    private function reason(string $s): string
    {
        $s = self::text($s, 500);
        if (mb_strlen($s) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_void_reason');
        return $s;
    }

    private function log(array $c, int $contractId, string $event, array $detail): void
    {
        $this->svc->logEvent($contractId, $c, $event, $detail);
        Auth::recordEvent((int)($c['uid'] ?? 0) ?: null, 'contract_' . $event, 'contracts', $contractId, ['new' => $detail]);
    }

    private function inOne(callable $fn)
    {
        if ($this->db->inTransaction()) return $fn();
        $this->db->beginTransaction();
        try {
            $r = $fn();
            $this->db->commit();
            return $r;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
