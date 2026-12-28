<?php
/**
 * ContractFollowUp: what obligations and service credits have in common. Who may touch the contract, who may be
 * named to do the work, dates, reasons, the activity log and one transaction for one action. The class that uses it
 * defines REASON_MIN.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractFollowUp
{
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
        return $this->db->fetchOne("SELECT id, title, status, status_changed_at, restricted, legal_owner_id, procurement_owner_id, inactive, requested_by FROM contracts WHERE id = :id"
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

    private static function day(string $d): string
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        if (!$dt || $dt->format('Y-m-d') !== $d || $d < '2000-01-01' || $d > '2100-12-31') throw new InvalidArgumentException('contracts.err_date');
        return $d;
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
        // What is read after waiting for the lock of the contract has to be what the person before us wrote.
        $this->db->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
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

    /** A local 'Y-m-dTH:i' as UTC; '' is null. Never in the future. */
    private function localToUtc(string $at): ?string
    {
        $at = str_replace(' ', 'T', trim($at));
        if ($at === '') return null;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $at);
        if (!$d || $d->format('Y-m-d\TH:i') !== $at || $at < '2000') throw new InvalidArgumentException('contracts.err_date');
        $utc = $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        if ($utc > $this->now()) throw new InvalidArgumentException('contracts.err_nt_future');
        return $utc;
    }

    /** SQL: user $u ('u' or 'b') cannot do the work any more: no active account, an auditor by now, or no way into a restricted contract. */
    private static function goneSql(string $u): string
    {
        return "(COALESCE($u.is_active, 0) = 0 OR NOT " . str_replace('u.id', "$u.id", self::NO_AUDITOR) . " OR (k.restricted = 1 AND COALESCE(k.legal_owner_id, 0) <> $u.id AND NOT EXISTS (SELECT 1 FROM contract_access_grants g$u
                   WHERE g$u.contract_id = k.id AND g$u.user_id = $u.id AND g$u.revoked_at IS NULL AND (g$u.expires_at IS NULL OR g$u.expires_at > UTC_TIMESTAMP()))))";
    }

    /** Email of the person who has to do it: the owner, or the backup when the owner cannot do it any more. */
    private function doer(array $k, array $i): ?string
    {
        foreach ([$i['owner_id'], $i['backup_id']] as $id) {
            if (!$id) continue;
            $u = $this->db->fetchOne("SELECT u.id, u.email FROM users u WHERE u.id = :u AND u.is_active = 1 AND " . self::NO_AUDITOR, [':u' => (int)$id]);
            if ($u && ContractPolicy::mayNotify($this->db, $k, [(int)$id])) return filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL) ? (string)$u['email'] : null;
        }
        return null;
    }
}
