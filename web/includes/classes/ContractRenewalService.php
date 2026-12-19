<?php
/**
 * CLM renewals: renewal terms, notice deadlines, the renew / renegotiate /
 * terminate decision, related agreements, and the daily renewal job.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A contract in force (status executed) has up to two key dates: the notice
 * deadline (expiration minus the notice period, the last day to give notice
 * of non-renewal or termination) and the expiration. The daily job emails the
 * contract's owners plus the configured groups (legal and procurement by
 * default) as each date comes within the configured alert days, once per
 * milestone. At expiration a fixed-term contract is marked expired; an
 * auto-renewing one rolls to its next term unless the decision is terminate.
 * Every change is written to the contract's tamper-evident activity log.
 */
class ContractRenewalService
{
    const RENEWAL_TYPES = ['fixed', 'auto', 'evergreen'];
    const DECISIONS = ['renew', 'renegotiate', 'terminate'];
    const DEFAULT_ALERT_DAYS = [120, 90, 60, 30, 14, 7, 1];
    /** Contracts whose next key date falls inside this many days show as renewing. */
    const WINDOW_DAYS = 120;
    /** Types that sit under another agreement. */
    const CHILD_TYPES = ['sow', 'order_form', 'amendment', 'renewal', 'side_letter', 'dpa', 'baa'];

    private $db;
    private $svc;

    public function __construct($db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    // ------------------------------------------------------------------
    // Settings and pure date logic
    // ------------------------------------------------------------------

    private function config(string $key, string $default): string
    {
        $r = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = :k", [':k' => $key]);
        return $r && $r['config_value'] !== null ? (string)$r['config_value'] : $default;
    }

    public function alertsEnabled(): bool
    {
        return $this->config('clm_renewal_alerts_enabled', '1') === '1';
    }

    /** Alert milestones, largest first, each 1 to 365 days. */
    public function alertDays(): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', explode(',', $this->config('clm_renewal_alert_days', ''))),
                                                       fn($d) => $d >= 1 && $d <= 365)));
        if (!$days) $days = self::DEFAULT_ALERT_DAYS;
        rsort($days);
        return $days;
    }

    public function notifyGroups(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->config('clm_renewal_notify_groups', 'legal,procurement'))),
                                         fn($g) => preg_match('/^[a-z0-9_]{1,50}$/', $g)));
    }

    public function defaultTermMonths(): int
    {
        $m = (int)$this->config('clm_renewal_default_term_months', '12');
        return $m >= 1 && $m <= 120 ? $m : 12;
    }

    /**
     * Save the alert settings. Returns error keys (nothing saved if any).
     * Groups must be existing active groups; days are 1 to 365.
     */
    public function saveSettings(array $in): array
    {
        $errs = [];
        $days = array_values(array_unique(array_map('trim', explode(',', (string)($in['alert_days'] ?? '')))));
        $days = array_values(array_filter($days, fn($d) => $d !== ''));
        if (!$days || count($days) > 12 || array_filter($days, fn($d) => !ctype_digit($d) || (int)$d < 1 || (int)$d > 365)) $errs[] = 'contracts.rs_err_days';
        $valid = array_column($this->db->fetchAll("SELECT group_name FROM acl_groups WHERE is_active = 1"), 'group_name');
        $groups = array_values(array_unique(array_map('strval', (array)($in['groups'] ?? []))));
        if (array_diff($groups, $valid)) $errs[] = 'contracts.rs_err_groups';
        $term = trim((string)($in['default_term'] ?? ''));
        if (!ctype_digit($term) || (int)$term < 1 || (int)$term > 120) $errs[] = 'contracts.rs_err_term';
        if ($errs) return $errs;
        $intDays = array_map('intval', $days);
        rsort($intDays);
        $vals = ['clm_renewal_alerts_enabled' => !empty($in['enabled']) ? '1' : '0', 'clm_renewal_alert_days' => implode(',', $intDays),
                 'clm_renewal_notify_groups' => implode(',', $groups), 'clm_renewal_default_term_months' => (string)(int)$term];
        foreach ($vals as $k => $v) {
            $this->db->query("INSERT INTO app_config (config_key, config_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE config_value = :v2",
                             [':k' => $k, ':v' => $v, ':v2' => $v]);
        }
        return [];
    }

    /** The last day to give notice: expiration minus the notice period. */
    public static function noticeDeadline(?string $expiration, $noticeDays): ?string
    {
        if (!$expiration || $noticeDays === null || $noticeDays === '' || (int)$noticeDays <= 0) return null;
        $d = DateTime::createFromFormat('!Y-m-d', $expiration);
        return $d ? $d->modify('-' . (int)$noticeDays . ' days')->format('Y-m-d') : null;
    }

    /** Whole days from $today to $date (negative once past). */
    public static function daysUntil(?string $date, string $today): ?int
    {
        if (!$date) return null;
        $a = DateTime::createFromFormat('!Y-m-d', $today);
        $b = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$a || !$b) return null;
        return (int)$a->diff($b)->format('%r%a');
    }

    /** Add whole months, clamped to the month's last day (Jan 31 + 1 month = Feb 28/29). */
    public static function addMonths(string $date, int $months): string
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        $day = (int)$d->format('d');
        $first = (clone $d)->modify('first day of this month')->modify('+' . $months . ' months');
        $last = (int)$first->format('t');
        return $first->setDate((int)$first->format('Y'), (int)$first->format('m'), min($day, $last))->format('Y-m-d');
    }

    /** The application's today (app time zone), as the dates are business dates. */
    public static function today(): string
    {
        return (new DateTime('now'))->format('Y-m-d');
    }

    /**
     * Where a contract stands on renewal: the next key date, days left and a
     * level (overdue, urgent within 30 days, soon within 90, later, none).
     */
    public static function standing(array $k, ?string $today = null): array
    {
        $today = $today ?: self::today();
        $notice = $k['notice_deadline'] ?? null;
        $exp = $k['expiration_date'] ?? null;
        $type = (string)($k['renewal_type'] ?? 'fixed');
        $nDays = self::daysUntil($notice, $today);
        $eDays = self::daysUntil($exp, $today);
        if ($type === 'evergreen' && !$exp) return ['key' => null, 'date' => null, 'days' => null, 'level' => 'none'];
        if ($notice && $nDays !== null && $nDays >= 0 && ($k['renewal_decision'] ?? '') !== 'renew') {
            $key = 'notice'; $date = $notice; $days = $nDays;
        } elseif ($exp) {
            $key = 'expiry'; $date = $exp; $days = $eDays;
        } else {
            return ['key' => null, 'date' => null, 'days' => null, 'level' => 'none'];
        }
        $level = $days < 0 ? 'overdue' : ($days <= 30 ? 'urgent' : ($days <= 90 ? 'soon' : 'later'));
        return ['key' => $key, 'date' => $date, 'days' => $days, 'level' => $level];
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /**
     * Contracts to work on: in force (executed) with a notice deadline or
     * expiration within $within days, or already past one, soonest first.
     */
    public function upcoming(int $within = self::WINDOW_DAYS, ?string $today = null): array
    {
        $today = $today ?: self::today();
        $until = (new DateTime($today))->modify('+' . max(0, $within) . ' days')->format('Y-m-d');
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.status, c.counterparty_name, c.contract_value, c.currency,
                       c.effective_date, c.expiration_date, c.renewal_type, c.renewal_term_months, c.notice_period_days, c.notice_deadline,
                       c.renewal_decision, c.legal_owner_id, c.procurement_owner_id, c.external_ref, c.parent_contract_id,
                       v.vendor_name, o.full_name AS owner_name, po.full_name AS procurement_owner_name
                  FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                  LEFT JOIN users o ON o.id = c.legal_owner_id
                  LEFT JOIN users po ON po.id = c.procurement_owner_id
                 WHERE c.status = 'executed'
                   AND ((c.expiration_date IS NOT NULL AND c.expiration_date <= :u1)
                     OR (c.notice_deadline IS NOT NULL AND c.notice_deadline <= :u2))
                 ORDER BY LEAST(COALESCE(c.notice_deadline, '9999-12-31'), COALESCE(c.expiration_date, '9999-12-31')), c.id
                 LIMIT 2000", [':u1' => $until, ':u2' => $until]);
        foreach ($rows as &$r) $r['standing'] = self::standing($r, $today);
        unset($r);
        usort($rows, fn($a, $b) => [$a['standing']['days'] ?? PHP_INT_MAX, (int)$a['id']] <=> [$b['standing']['days'] ?? PHP_INT_MAX, (int)$b['id']]);
        return $rows;
    }

    public function countUpcoming(?string $today = null): int
    {
        return count($this->upcoming(self::WINDOW_DAYS, $today));
    }

    /** The parent agreement and the agreements under this one. */
    public function related(int $contractId): array
    {
        $c = $this->db->fetchOne("SELECT parent_contract_id FROM contracts WHERE id = :id", [':id' => $contractId]);
        $parent = !empty($c['parent_contract_id']) ? $this->db->fetchOne(
            "SELECT id, title, contract_type, status, effective_date, expiration_date FROM contracts WHERE id = :id",
            [':id' => (int)$c['parent_contract_id']]) : null;
        $children = $this->db->fetchAll("SELECT id, title, contract_type, status, effective_date, expiration_date
                  FROM contracts WHERE parent_contract_id = :id ORDER BY effective_date IS NULL, effective_date, id", [':id' => $contractId]);
        return ['parent' => $parent ?: null, 'children' => $children];
    }

    /** Agreements this one may sit under: not itself, not one of its own descendants. */
    public function parentCandidates(int $contractId, ?int $vendorId): array
    {
        $exclude = $contractId ? $this->descendants($contractId) : [];
        if ($contractId) $exclude[] = $contractId;
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.vendor_request_id, v.vendor_name
                  FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                 WHERE c.status <> 'terminated' ORDER BY (c.vendor_request_id <=> :v) DESC, c.title LIMIT 500",
                 [':v' => $vendorId ?: 0]);
        return array_values(array_filter($rows, fn($r) => !in_array((int)$r['id'], $exclude, true)));
    }

    private function descendants(int $id): array
    {
        $out = [];
        $frontier = [$id];
        for ($depth = 0; $frontier && $depth < 20; $depth++) {
            $in = implode(',', array_map('intval', $frontier));
            $frontier = array_map('intval', array_column($this->db->fetchAll("SELECT id FROM contracts WHERE parent_contract_id IN ($in)"), 'id'));
            $frontier = array_values(array_diff($frontier, $out));
            $out = array_merge($out, $frontier);
        }
        return $out;
    }

    /** Check a parent choice: exists, is not the contract, makes no loop. */
    public function validParent(int $contractId, int $parentId): ?int
    {
        if ($parentId <= 0) return null;
        if (!$this->db->fetchOne("SELECT id FROM contracts WHERE id = :id", [':id' => $parentId])) throw new InvalidArgumentException('contracts.err_parent');
        if ($contractId) {
            // Walk up from the proposed parent: reaching this contract means a loop.
            $seen = [];
            for ($at = $parentId; $at > 0 && !isset($seen[$at]); ) {
                if ($at === $contractId) throw new InvalidArgumentException('contracts.err_parent_loop');
                $seen[$at] = true;
                $r = $this->db->fetchOne("SELECT parent_contract_id p FROM contracts WHERE id = :id", [':id' => $at]);
                $at = (int)($r['p'] ?? 0);
            }
        }
        return $parentId;
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /** Who may change renewal terms and decide: legal side or procurement. */
    public static function canManage(array $c): bool
    {
        return ContractService::isLegalSide($c) || !empty($c['procurement']);
    }

    /**
     * Once legal holds a contract (legal review on, and after signature), its
     * renewal type, term, notice period and parent, which drive what the daily
     * job does to it (renew, expire), are the legal side's to change.
     * Procurement keeps its own owner field and the ERP reference current.
     */
    const PROCUREMENT_SIGNED_FIELDS = ['procurement_owner_id', 'external_ref'];

    /** The CLM role context of any user (for checks on someone other than the caller). */
    public function userCtx(int $uid): ?array
    {
        if ($uid <= 0) return null;
        $u = $this->db->fetchOne('SELECT id, is_admin, is_super_admin, is_active FROM users WHERE id = :id', [':id' => $uid]);
        if (!$u || (int)$u['is_active'] !== 1) return null;
        $g = array_column($this->db->fetchAll('SELECT g.group_name FROM acl_groups g JOIN user_acl_groups ug ON ug.group_id = g.id
                                                WHERE ug.user_id = :u AND g.is_active = 1', [':u' => $uid]), 'group_name');
        return ['uid' => $uid, 'admin' => (int)$u['is_super_admin'] === 1 || (int)$u['is_admin'] === 1 || in_array('administrator', $g, true),
                'cyber' => in_array('cyber_tprm', $g, true), 'legal' => in_array('legal', $g, true), 'procurement' => in_array('procurement', $g, true)];
    }

    /** A unique-key violation, whether raw PDO or wrapped by Database::query(). */
    public static function isDuplicateKey(Throwable $e): bool
    {
        for ($x = $e; $x; $x = $x->getPrevious()) {
            if ($x instanceof PDOException && (string)$x->getCode() === '23000') return true;
            if (preg_match('/SQLSTATE\[23000\].*\b1062\b|Duplicate entry/', $x->getMessage())) return true;
        }
        return false;
    }

    /** Refuse term changes the caller may not make (see PROCUREMENT_SIGNED_FIELDS); $row is from cleanTerms(). */
    public function assertTermsAllowed(array $c, array $k, array $row): void
    {
        // Procurement changes everything while it may edit the contract (intake,
        // drafting, or as a delegate); after that only its owner and the ERP reference.
        if (ContractService::isLegalSide($c) || $this->svc->canEdit($c, $k)) return;
        $changed = array_filter($row, fn($v, $f) => $f !== 'notice_deadline' && (string)($k[$f] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
        if (array_diff(array_keys($changed), self::PROCUREMENT_SIGNED_FIELDS)) throw new RuntimeException('contracts.err_rn_legal_only');
    }

    /** Serialize writes of one ERP reference (MariaDB/MySQL named lock, re-entrant in one session). */
    public function withRefLock(?string $ref, callable $fn)
    {
        if ($ref === null || $ref === '') return $fn();
        // Same equality as the unique key (utf8mb4_unicode_ci: case, accents, trailing spaces).
        $w = $this->db->fetchOne("SELECT HEX(WEIGHT_STRING(CONVERT(:r USING utf8mb4) COLLATE utf8mb4_unicode_ci)) w", [':r' => $ref]);
        $name = 'clm_ref_' . substr(hash('sha256', (string)($w['w'] ?? $ref)), 0, 40);
        $got = $this->db->fetchOne('SELECT GET_LOCK(:n, 10) l', [':n' => $name]);
        if ((int)($got['l'] ?? 0) !== 1) throw new RuntimeException('contracts.err_busy');
        try {
            return $fn();
        } finally {
            $this->db->fetchOne('SELECT RELEASE_LOCK(:n) l', [':n' => $name]);
        }
    }

    /** Procurement / sourcing owners: procurement members plus the legal-side owners. */
    public function procurementOwnerCandidates(): array
    {
        $seen = [];
        foreach ($this->svc->groupMembers('procurement') as $u) $seen[(int)$u['id']] = $u;
        foreach ($this->svc->ownerCandidates() as $u) $seen[(int)$u['id']] = $u;
        uasort($seen, fn($a, $b) => strcasecmp((string)$a['full_name'], (string)$b['full_name']));
        return array_values($seen);
    }

    /**
     * Renewal terms, relationships and the ERP reference. Allowed in every
     * status (these are about the agreement, not its text), so procurement can
     * keep a signed contract's renewal terms current.
     */
    public function updateTerms(array $c, int $id, array $in): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($id);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        $ref = array_key_exists('external_ref', $in) ? trim((string)$in['external_ref']) : null;
        $changed = $this->withRefLock($ref, function () use ($c, $id, $in, $k) {
            $row = $this->cleanTerms($id, $in, $k);
            $changed = array_filter($row, fn($v, $f) => (string)($k[$f] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
            if (!$changed) return [];
            $this->assertTermsAllowed($c, $k, $row);
            $this->db->beginTransaction();
            try {
                $this->db->update('contracts', $changed, 'id = :id', [':id' => $id]);
                $this->svc->logEvent($id, $c, 'renewal_updated', ['old' => array_intersect_key($k, $changed), 'new' => $changed]);
                $this->db->commit();
            } catch (Throwable $e) {
                $this->db->rollback();
                if (self::isDuplicateKey($e)) throw new InvalidArgumentException('contracts.err_external_ref_taken');
                throw $e;
            }
            return $changed;
        });
        if (!$changed) return;
        Auth::recordEvent($c['uid'] ?: null, 'contract_renewal_update', 'contracts', $id, ['old' => array_intersect_key($k, $changed), 'new' => $changed]);
    }

    /** Validated renewal fields; the notice deadline is always derived, never taken from input. */
    public function cleanTerms(int $id, array $in, array $current): array
    {
        $out = [];
        $type = array_key_exists('renewal_type', $in) ? (string)$in['renewal_type'] : (string)($current['renewal_type'] ?? 'fixed');
        if (!in_array($type, self::RENEWAL_TYPES, true)) throw new InvalidArgumentException('contracts.err_renewal_type');
        $out['renewal_type'] = $type;
        foreach (['renewal_term_months' => [1, 120], 'notice_period_days' => [1, 730]] as $f => [$lo, $hi]) {
            $v = array_key_exists($f, $in) ? trim((string)$in[$f]) : (string)($current[$f] ?? '');
            if ($v === '') { $out[$f] = null; continue; }
            if (!ctype_digit($v) || (int)$v < $lo || (int)$v > $hi) throw new InvalidArgumentException('contracts.err_' . $f);
            $out[$f] = (int)$v;
        }
        if ($type !== 'auto') $out['renewal_term_months'] = null;
        if (array_key_exists('procurement_owner_id', $in)) {
            $o = (int)$in['procurement_owner_id'];
            if ($o && !in_array($o, array_map(fn($u) => (int)$u['id'], $this->procurementOwnerCandidates()), true)) {
                throw new InvalidArgumentException('contracts.err_owner');
            }
            $out['procurement_owner_id'] = $o ?: null;
        }
        if (array_key_exists('parent_contract_id', $in)) $out['parent_contract_id'] = $this->validParent($id, (int)$in['parent_contract_id']);
        if (array_key_exists('external_ref', $in)) {
            $ref = trim((string)$in['external_ref']);
            if (!mb_check_encoding($ref, 'UTF-8') || mb_strlen($ref) > 100 || preg_match('/[\x00-\x1f\x7f]/u', $ref)) throw new InvalidArgumentException('contracts.err_external_ref');
            $out['external_ref'] = $ref === '' ? null : $ref;
            if ($out['external_ref'] !== null && $this->db->fetchOne("SELECT id FROM contracts WHERE external_ref = :r AND id <> :id",
                                                                     [':r' => $out['external_ref'], ':id' => $id])) {
                throw new InvalidArgumentException('contracts.err_external_ref_taken');
            }
        }
        $out['notice_deadline'] = self::noticeDeadline($current['expiration_date'] ?? null, $out['notice_period_days']);
        return $out;
    }

    /** Keep the stored notice deadline in step after the expiration changes. */
    public function syncNoticeDeadline(int $id): void
    {
        $k = $this->db->fetchOne("SELECT expiration_date, notice_period_days, notice_deadline FROM contracts WHERE id = :id", [':id' => $id]);
        if (!$k) return;
        $nd = self::noticeDeadline($k['expiration_date'], $k['notice_period_days']);
        if ((string)$nd !== (string)$k['notice_deadline']) $this->db->update('contracts', ['notice_deadline' => $nd], 'id = :id', [':id' => $id]);
    }

    public function decide(array $c, int $id, string $decision, string $note): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($id);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if ($decision === '') $decision = null;
        elseif (!in_array($decision, self::DECISIONS, true)) throw new InvalidArgumentException('contracts.err_decision');
        if (!ContractService::isLegalSide($c)) {
            // Procurement may record renew or renegotiate; ending a contract is legal's call,
            // and a decision the legal side recorded stays until the legal side changes it.
            if ($decision === 'terminate') throw new RuntimeException('contracts.err_rn_legal_only');
            if ($k['renewal_decision'] && !empty($k['renewal_decided_by_legal'])) {
                throw new RuntimeException('contracts.err_rn_legal_decided');
            }
        }
        $note = mb_substr(trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $note)), 0, 1000);
        $row = ['renewal_decision' => $decision, 'renewal_decision_note' => $note === '' ? null : $note,
                'renewal_decided_by' => $decision ? ((int)$c['uid'] ?: null) : null, 'renewal_decided_at' => $decision ? gmdate('Y-m-d H:i:s') : null,
                'renewal_decided_by_legal' => $decision && ContractService::isLegalSide($c) ? 1 : 0];
        $this->db->beginTransaction();
        try {
            $this->db->update('contracts', $row, 'id = :id', [':id' => $id]);
            $this->svc->logEvent($id, $c, 'renewal_decided', ['from' => $k['renewal_decision'], 'to' => $decision, 'note' => $row['renewal_decision_note']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_renewal_decision', 'contracts', $id, ['old' => ['renewal_decision' => $k['renewal_decision']], 'new' => $row]);
    }

    // ------------------------------------------------------------------
    // The daily job
    // ------------------------------------------------------------------

    public static function systemCtx(): array
    {
        return ['uid' => 0, 'name' => 'Renewal job', 'ip' => '', 'admin' => false, 'cyber' => false, 'legal' => false, 'procurement' => false];
    }

    /**
     * Roll auto-renewals, mark lapsed fixed terms expired, send due alerts.
     * $send receives (contract row, kind, days, recipients) and returns how
     * many emails went out; tests pass a recorder instead of email.
     */
    public function run(?string $today = null, bool $dryRun = false, ?callable $send = null): array
    {
        $today = $today ?: self::today();
        $stats = ['rolled' => 0, 'expired' => 0, 'alerts' => 0, 'emails' => 0, 'skipped' => 0, 'errors' => []];
        $send = $send ?: [$this, 'email'];
        $sys = self::systemCtx();
        $rows = $this->db->fetchAll("SELECT c.*, v.vendor_name FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                 WHERE c.status = 'executed' AND (c.expiration_date IS NOT NULL OR c.notice_deadline IS NOT NULL)");
        $alertDays = $this->alertDays();
        $enabled = $this->alertsEnabled();
        // Terms that lapsed before renewals were tracked are left for people to review
        // (they show as overdue on the Renewals tab), not expired or rolled in bulk.
        $since = $this->config('clm_renewals_since', '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $since)) $since = '';
        foreach ($rows as $k) {
            $id = (int)$k['id'];
            try {
                $eDays = self::daysUntil($k['expiration_date'], $today);
                // 1. Past the expiration.
                if ($eDays !== null && $eDays < 0) {
                    if ($since !== '' && (string)$k['expiration_date'] < $since) { $stats['skipped']++; continue; }
                    // Every write below only applies if the row is still what was read
                    // (no decision or status change slipped in meanwhile).
                    $guard = "id = :id AND status = 'executed' AND expiration_date = :oe AND renewal_type = :ot AND renewal_decision <=> :od";
                    $gp = [':id' => $id, ':oe' => $k['expiration_date'], ':ot' => $k['renewal_type'], ':od' => $k['renewal_decision']];
                    if ($k['renewal_type'] === 'auto' && $k['renewal_decision'] !== 'terminate') {
                        $term = (int)($k['renewal_term_months'] ?: $this->defaultTermMonths());
                        $rolls = self::termsToRoll((string)$k['expiration_date'], $term, $today);
                        $exp = self::addMonths((string)$k['expiration_date'], $rolls * $term);
                        $nd = self::noticeDeadline($exp, $k['notice_period_days']);
                        if (!$dryRun) {
                            $this->db->beginTransaction();
                            try {
                                $n = $this->db->update('contracts', ['expiration_date' => $exp, 'notice_deadline' => $nd, 'renewal_decision' => null,
                                                                'renewal_decision_note' => null, 'renewal_decided_by' => null, 'renewal_decided_at' => null, 'renewal_decided_by_legal' => 0],
                                                  $guard, $gp);
                                if ($n !== 1) { $this->db->rollback(); $stats['skipped']++; continue; }
                                $this->svc->logEvent($id, $sys, 'auto_renewed', ['from' => $k['expiration_date'], 'to' => $exp, 'term_months' => $term, 'terms' => $rolls]);
                                (new ContractFiledDates($this->db, $this->svc))->sync($sys, $id, 'auto_renewed');
                                $this->db->commit();
                            } catch (Throwable $e) { $this->db->rollback(); throw $e; }
                        }
                        $stats['rolled']++;
                        $k = array_merge($k, ['expiration_date' => $exp, 'notice_deadline' => $nd, 'renewal_decision' => null]);
                        if ($enabled) $this->alert($k, 'auto_renewed', 0, (string)$k['expiration_date'], $dryRun, $send, $stats);
                        continue;
                    }
                    if (!$dryRun) {
                        $this->db->beginTransaction();
                        try {
                            $n = $this->db->update('contracts', ['status' => 'expired', 'status_changed_at' => gmdate('Y-m-d H:i:s')], $guard, $gp);
                            if ($n !== 1) { $this->db->rollback(); $stats['skipped']++; continue; }
                            $this->svc->logEvent($id, $sys, 'status_changed', ['from' => 'executed', 'to' => 'expired', 'note' => 'expiration date ' . $k['expiration_date'] . ' passed']);
                            $this->db->commit();
                        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
                    }
                    $stats['expired']++;
                    if ($enabled) $this->alert($k, 'expired', 0, (string)$k['expiration_date'], $dryRun, $send, $stats);
                    continue;
                }
                if (!$enabled) continue;
                // 2. Coming up: the notice deadline (unless already renewing as is), then the expiration.
                $nDays = self::daysUntil($k['notice_deadline'], $today);
                if ($nDays !== null && $nDays >= 0 && !($k['renewal_decision'] === 'renew' && !empty($k['renewal_decided_by_legal'])) && $k['renewal_type'] !== 'evergreen') {
                    $m = self::milestone($nDays, $alertDays);
                    if ($m !== null) $this->alert($k, 'notice', $m, (string)$k['notice_deadline'], $dryRun, $send, $stats, $nDays);
                }
                if ($eDays !== null && $eDays >= 0) {
                    $m = self::milestone($eDays, $alertDays);
                    if ($m !== null) $this->alert($k, 'expiry', $m, (string)$k['expiration_date'], $dryRun, $send, $stats, $eDays);
                }
            } catch (Throwable $e) {
                $stats['errors'][] = 'contract ' . $id . ': ' . $e->getMessage();
            }
        }
        return $stats;
    }

    /** How many whole terms from $exp bring it to $today or later (at least 1). */
    public static function termsToRoll(string $exp, int $term, string $today): int
    {
        $term = max(1, $term);
        $a = new DateTime($exp); $b = new DateTime($today);
        $months = ((int)$b->format('Y') - (int)$a->format('Y')) * 12 + ((int)$b->format('n') - (int)$a->format('n'));
        $n = max(1, intdiv(max(0, $months), $term));
        while (self::addMonths($exp, $n * $term) < $today) $n++;
        while ($n > 1 && self::addMonths($exp, ($n - 1) * $term) >= $today) $n--;
        return $n;
    }

    /** The smallest milestone that $days has reached (days 0 counts as the last one), or null. */
    public static function milestone(int $days, array $alertDays): ?int
    {
        $hit = null;
        foreach ($alertDays as $m) if ($days <= $m) $hit = $hit === null ? $m : min($hit, $m);
        if ($hit === null && $days === 0 && $alertDays) $hit = min($alertDays);
        return $hit;
    }

    private function alert(array $k, string $kind, int $milestone, string $target, bool $dryRun, callable $send, array &$stats, ?int $days = null): void
    {
        $seen = $this->db->fetchOne("SELECT id FROM contract_renewal_alerts WHERE contract_id = :c AND kind = :k AND milestone_days = :m AND target_date = :t",
                                    [':c' => (int)$k['id'], ':k' => $kind, ':m' => $milestone, ':t' => $target]);
        // Never send a larger milestone after a smaller one went out for the same date.
        $smaller = $this->db->fetchOne("SELECT id FROM contract_renewal_alerts WHERE contract_id = :c AND kind = :k AND target_date = :t AND milestone_days < :m",
                                       [':c' => (int)$k['id'], ':k' => $kind, ':t' => $target, ':m' => $milestone]);
        if ($seen || $smaller) { $stats['skipped']++; return; }
        $to = $this->recipients($k);
        $stats['alerts']++;
        if ($dryRun) return;
        // Recorded only once something was delivered, so a mail outage is retried the next day.
        $sent = (int)$send($k, $kind, $days ?? 0, $to);
        $stats['emails'] += $sent;
        if ($sent > 0) {
            $this->db->insert('contract_renewal_alerts', ['contract_id' => (int)$k['id'], 'kind' => $kind, 'milestone_days' => $milestone,
                                                          'target_date' => $target, 'recipients' => $sent, 'sent_at' => gmdate('Y-m-d H:i:s')]);
        } else {
            $stats['undelivered'] = ($stats['undelivered'] ?? 0) + 1;
        }
    }

    /** Owners, the requester and the configured groups; active users with an email, once each. */
    public function recipients(array $k): array
    {
        $ids = array_filter([(int)($k['legal_owner_id'] ?? 0), (int)($k['procurement_owner_id'] ?? 0), (int)($k['requested_by'] ?? 0)]);
        $out = [];
        if ($ids) {
            foreach ($this->db->fetchAll("SELECT id, email, full_name FROM users WHERE is_active = 1 AND id IN (" . implode(',', array_map('intval', $ids)) . ")") as $u) {
                if (filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $out[strtolower($u['email'])] = $u;
            }
        }
        foreach ($this->notifyGroups() as $g) {
            foreach ($this->db->fetchAll("SELECT DISTINCT u.id, u.email, u.full_name FROM users u
                       JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups gr ON gr.id = ug.group_id
                      WHERE gr.group_name = :g AND gr.is_active = 1 AND u.is_active = 1", [':g' => $g]) as $u) {
                if (filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $out[strtolower($u['email'])] = $u;
            }
        }
        // Only people who can open the contract get its details.
        return array_values(array_filter($out, function ($u) {
            $ctx = $this->userCtx((int)$u['id']);
            return $ctx && ContractService::canView($ctx);
        }));
    }

    /** Send one alert to each recipient; returns how many went out. */
    public function email(array $k, string $kind, int $days, array $to): int
    {
        if (!$to) return 0;
        try {
            $mail = new EmailService($this->db, new Encryption());
        } catch (Throwable $e) {
            error_log('Contract renewal email: ' . $e->getMessage());
            return 0;
        }
        $headline = [
            'notice'       => $days === 0 ? 'Notice deadline is today' : 'Notice deadline in ' . $days . ' day' . ($days === 1 ? '' : 's'),
            'expiry'       => $days === 0 ? 'Contract expires today' : 'Contract expires in ' . $days . ' day' . ($days === 1 ? '' : 's'),
            'expired'      => 'Contract expired',
            'auto_renewed' => 'Contract renewed automatically',
        ][$kind] ?? 'Contract renewal';
        $what = [
            'notice'       => 'This is the last day to give notice of non-renewal or termination. After it, the contract ' . ($k['renewal_type'] === 'auto' ? 'renews automatically for another term.' : 'runs to its expiration.'),
            'expiry'       => $k['renewal_type'] === 'auto' ? 'The contract renews automatically for another term unless the decision is to terminate.' : 'Decide whether to renew, renegotiate or let it end, and start the work now.',
            'expired'      => 'The expiration date passed and the contract is now marked expired.',
            'auto_renewed' => 'The term passed without a decision to terminate, so the contract renewed. The new expiration is shown below.',
        ][$kind] ?? '';
        $label = ['fixed' => 'Fixed term', 'auto' => 'Renews automatically', 'evergreen' => 'Evergreen (no end date)'];
        $plain = [
            'headline' => $headline, 'what' => $what, 'contract_title' => (string)$k['title'],
            'party' => (string)($k['vendor_name'] ?: $k['counterparty_name']),
            'renewal' => $label[$k['renewal_type']] ?? (string)$k['renewal_type'],
            'notice_deadline' => (string)($k['notice_deadline'] ?: '-'), 'expiration' => (string)($k['expiration_date'] ?: '-'),
            'decision' => $k['renewal_decision'] ? ucfirst((string)$k['renewal_decision']) : 'Not decided',
            'value' => $k['contract_value'] !== null ? number_format((float)$k['contract_value'], 2) . ' ' . $k['currency'] : '-',
            'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#renewal'),
        ];
        $sent = 0;
        foreach ($to as $u) {
            $r = $mail->sendContractEmail('contract_renewal_alert', $plain, (string)$u['email']);
            if (!empty($r['success'])) $sent++;
        }
        return $sent;
    }
}
