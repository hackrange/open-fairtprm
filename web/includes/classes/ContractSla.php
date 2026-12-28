<?php
/**
 * ContractSla: the time a service has to be up, what was measured, and the credits a vendor owes for a miss.
 *
 * Legal records a rule from the signed contract (target, credit steps, fee, limits) and confirms it. A rule is never
 * changed in place: replace() starts a successor from a later month, so judged months keep the rule they were judged
 * by. All rules for one service share a chain; downtime, months and money belong to the chain.
 *
 * Who may do what: people who can open the contract read; Legal sets rules; Legal and Procurement record downtime,
 * close months and book money. The named owner and backup record downtime and close months, also without access to
 * the contract, and are then never shown an amount. A credit counts as received only when it is booked.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once __DIR__ . '/ContractFollowUp.php';
require_once __DIR__ . '/ContractSla/Months.php';
require_once __DIR__ . '/ContractSla/Money.php';
require_once __DIR__ . '/ContractSla/View.php';
require_once __DIR__ . '/ContractSla/Remind.php';

class ContractSla
{
    use ContractFollowUp, ContractSlaMonths, ContractSlaMoney, ContractSlaView, ContractSlaRemind;

    const REASON_MIN = 10;
    const TIERS_MAX = 6;
    const FEE_MONTHS = [1, 3, 12];
    /** Currencies without two decimals. */
    const DIGITS = ['JPY' => 0, 'KRW' => 0, 'CLP' => 0, 'VND' => 0, 'ISK' => 0, 'XAF' => 0, 'XOF' => 0, 'BHD' => 3, 'KWD' => 3, 'OMR' => 3, 'JOD' => 3, 'TND' => 3];

    /** '1,234.50' in the smallest unit. More decimals than the currency has: an error, never a rounded amount. */
    public static function amount(string $s, string $currency, bool $signed = false): int
    {
        $d = self::DIGITS[$currency] ?? 2;
        if (!preg_match('/^(-?)(\d{1,3}(?:,\d{3})+|\d{1,13})(?:\.(\d{1,' . max(1, $d) . '}))?$/', trim($s), $m) || ($m[1] === '-' && !$signed) || (isset($m[3]) && $d === 0)) {
            throw new InvalidArgumentException('contracts.err_sla_money');
        }
        $n = (int)(str_replace(',', '', $m[2]) . str_pad($m[3] ?? '', $d, '0'));
        if ($n > ContractSlaMath::MONEY_MAX) throw new InvalidArgumentException('contracts.err_sla_money');
        return $m[1] === '-' ? -$n : $n;
    }

    public static function money(int $minor, string $currency): string
    {
        $d = self::DIGITS[$currency] ?? 2; $p = 10 ** $d; $a = abs($minor);
        return ($minor < 0 ? '-' : '') . number_format(intdiv($a, $p)) . ($d ? '.' . str_pad((string)($a % $p), $d, '0', STR_PAD_LEFT) : '') . ' ' . $currency;
    }

    /** Ten-thousandths of a percent as text: 999500 is '99.95'. */
    public static function pct(int $n): string
    {
        return rtrim(rtrim(sprintf('%d.%04d', intdiv($n, 10000), $n % 10000), '0'), '.');
    }

    private static function monthOf(string $m): string
    {
        if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $m)) throw new InvalidArgumentException('contracts.err_sla_month');
        return $m;
    }

    private static function addMonth(string $m, int $n): string
    {
        $n += (int)substr($m, 0, 4) * 12 + (int)substr($m, 5, 2) - 1;
        return sprintf('%04d-%02d', intdiv($n, 12), $n % 12 + 1);
    }

    /** The month that is running now, in a time zone. */
    private function thisMonth(string $zone): string
    {
        return (new DateTimeImmutable($this->now(), new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('Y-m');
    }

    /** The checked columns of a rule. */
    private function checked(array $k, array $in): array
    {
        $s = fn(string $f): string => is_string($in[$f] ?? null) || is_int($in[$f] ?? null) ? trim((string)$in[$f]) : '';
        $row = ['title' => self::text($s('title'), 200)];
        if ($row['title'] === '') throw new InvalidArgumentException('contracts.err_sla_title');
        $row['target'] = ContractSlaMath::percent($s('target'));
        if ($row['target'] === 0) throw new InvalidArgumentException('contracts.err_sla_percent');
        $row['currency'] = strtoupper($s('currency'));
        if (!preg_match('/^[A-Z]{3}$/', $row['currency'])) throw new InvalidArgumentException('contracts.err_currency');
        $row['fee_minor'] = $s('fee') === '' ? 0 : self::amount($s('fee'), $row['currency']);
        $row['fee_months'] = (int)$s('fee_months');
        if (!in_array($row['fee_months'], self::FEE_MONTHS, true)) throw new InvalidArgumentException('contracts.err_sla_money');
        $tiers = [];
        foreach (is_array($in['tiers'] ?? null) ? $in['tiers'] : [] as $t) {
            [$below, $credit] = [is_string($t[0] ?? null) ? trim($t[0]) : '', is_string($t[1] ?? null) ? trim($t[1]) : ''];
            if ($below === '' && $credit === '') continue;
            [$b, $n] = [ContractSlaMath::percent($below), ContractSlaMath::percent($credit)];
            // A credit above the target would be owed for a month that met it.
            if ($n === 0 || $b === 0 || $b > $row['target'] || isset($tiers[$b])) throw new InvalidArgumentException('contracts.err_sla_tiers');
            $tiers[$b] = [$b, $n];
        }
        krsort($tiers);
        if (count($tiers) > self::TIERS_MAX) throw new InvalidArgumentException('contracts.err_sla_tiers');
        // Less time up never earns a smaller credit.
        $last = 0;
        foreach ($tiers as $t) { if ($t[1] < $last) throw new InvalidArgumentException('contracts.err_sla_tiers'); $last = $t[1]; }
        if ($tiers && $row['fee_minor'] === 0) throw new InvalidArgumentException('contracts.err_sla_fee');
        $row['tiers'] = json_encode(array_values($tiers));
        $row['cap_month'] = $s('cap_month') === '' ? null : ContractSlaMath::percent($s('cap_month'));
        $row['cap_year'] = $s('cap_year') === '' ? null : self::amount($s('cap_year'), $row['currency']);
        $row['claim_days'] = $s('claim_days') === '' ? null : self::whole($s('claim_days'), 1, 730);
        $row['repeat_n'] = $s('repeat_n') === '' ? null : self::whole($s('repeat_n'), 1, 36);
        $row['repeat_m'] = $row['repeat_n'] === null ? null : self::whole($s('repeat_m'), $row['repeat_n'], 36);
        $row['first_month'] = self::monthOf($s('first_month'));
        $row['last_month'] = $s('last_month') === '' ? null : self::monthOf($s('last_month'));
        if ($row['last_month'] !== null && $row['last_month'] < $row['first_month']) throw new InvalidArgumentException('contracts.err_sla_month');
        $row['zone'] = $s('zone') === '' ? 'UTC' : $s('zone');
        if (!in_array($row['zone'], DateTimeZone::listIdentifiers(), true)) throw new InvalidArgumentException('contracts.err_ob_zone');
        $row['owner_id'] = $this->person($k, $in['owner_id'] ?? 0);
        $row['backup_id'] = $this->person($k, $in['backup_id'] ?? 0);
        if ($row['backup_id'] !== null && $row['backup_id'] === $row['owner_id']) throw new InvalidArgumentException('contracts.err_ob_backup');
        $v = (int)$s('version_id');
        if ($v && !$this->db->fetchOne("SELECT id FROM contract_versions WHERE id = :v AND contract_id = :c", [':v' => $v, ':c' => (int)$k['id']])) {
            throw new InvalidArgumentException('contracts.err_not_found');
        }
        $row['version_id'] = $v ?: null;
        $row['source_locator'] = self::text($s('source_locator'), 120);
        $row['source_quote'] = self::text($s('source_quote'), 2000, true);
        return $row;
    }

    private static function whole(string $s, int $min, int $max): int
    {
        if (!ctype_digit($s) || strlen($s) > 4 || (int)$s < $min || (int)$s > $max) throw new InvalidArgumentException('contracts.err_sla_number');
        return (int)$s;
    }

    /** Record a proposed rule of a signed contract. */
    public function add(array $c, int $contractId, array $in): int
    {
        return $this->inOne(function () use ($c, $contractId, $in) {
            $k = $this->forLegal($c, $contractId, true);
            if (!in_array($k['status'], ContractService::CLOSED, true)) throw new InvalidArgumentException('contracts.err_sla_unsigned');
            $row = $this->checked($k, $in);
            $id = (int)$this->db->insert('contract_sla_rules', $row + ['contract_id' => $contractId, 'year_from' => $row['first_month'], 'status' => 'proposed',
                'created_by' => (int)$c['uid'] ?: null, 'created_at' => $this->now()]);
            $this->db->update('contract_sla_rules', ['chain_id' => $id], 'id = :id', [':id' => $id]);
            $this->log($c, $contractId, 'sla_added', ['sla' => $id, 'title' => $row['title'], 'target' => self::pct($row['target'])]);
            return $id;
        });
    }

    public function confirm(array $c, int $contractId, int $id): void
    {
        $this->inOne(function () use ($c, $contractId, $id) {
            $this->forLegal($c, $contractId, true);
            $r = $this->rule($contractId, $id);
            if ($r['status'] !== 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->update('contract_sla_rules', ['status' => 'confirmed', 'confirmed_by' => (int)$c['uid'] ?: null, 'confirmed_at' => $this->now()], 'id = :id', [':id' => $id]);
            $this->log($c, $contractId, 'sla_confirmed', ['sla' => $id, 'title' => $r['title']]);
        });
    }

    public function dismiss(array $c, int $contractId, int $id): void
    {
        $this->inOne(function () use ($c, $contractId, $id) {
            $this->forLegal($c, $contractId, true);
            $r = $this->rule($contractId, $id);
            if ($r['status'] !== 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->query("DELETE FROM contract_sla_rules WHERE id = :id AND status = 'proposed'", [':id' => $id]);
            $this->log($c, $contractId, 'sla_dismissed', ['sla' => $id, 'title' => $r['title']]);
        });
    }

    /** New terms from $in['first_month'] on. Months already judged keep the old ones, so it has to start after them. */
    public function replace(array $c, int $contractId, int $id, array $in, string $reason): int
    {
        $reason = $this->reason($reason);
        return $this->inOne(function () use ($c, $contractId, $id, $in, $reason) {
            $k = $this->forLegal($c, $contractId, true);
            $r = $this->rule($contractId, $id);
            if ($r['status'] !== 'confirmed') throw new InvalidArgumentException('contracts.err_ob_state');
            $row = $this->checked($k, $in);
            $this->afterJudged((int)$r['chain_id'], $row['first_month']);
            // Terms with a wrong later start can be moved forward, but not before the service itself.
            if ($row['first_month'] < $r['year_from']) throw new InvalidArgumentException('contracts.err_sla_month');
            // One chain, one currency and one time zone: limits add amounts up, and recorded times belong to the same months.
            if ($row['currency'] !== $r['currency'] || $row['zone'] !== $r['zone']) throw new InvalidArgumentException('contracts.err_sla_currency');
            $now = $this->now(); $by = (int)$c['uid'] ?: null;
            $this->db->update('contract_sla_rules', ['status' => 'closed', 'closed_by' => $by, 'closed_at' => $now, 'close_reason' => $reason],
                              'id = :id', [':id' => $id]);
            $this->endBy((int)$r['chain_id'], self::addMonth($row['first_month'], -1));
            $new = (int)$this->db->insert('contract_sla_rules', $row + ['contract_id' => $contractId, 'chain_id' => (int)$r['chain_id'], 'year_from' => $r['year_from'], 'repeat_seen' => $r['repeat_seen'],
                'status' => 'confirmed', 'created_by' => $by, 'created_at' => $now, 'confirmed_by' => $by, 'confirmed_at' => $now]);
            // The people named now also finish the months before.
            $this->name((int)$r['chain_id'], $row['owner_id'], $row['backup_id']);
            $this->log($c, $contractId, 'sla_replaced', ['sla' => $new, 'old' => $id, 'title' => $row['title'], 'from' => $row['first_month'], 'reason' => $reason]);
            return $new;
        });
    }

    /** No months after $last any more. What was missed before stays owed. */
    public function close(array $c, int $contractId, int $id, string $last, string $reason): void
    {
        $reason = $this->reason($reason); $last = self::monthOf($last);
        $this->inOne(function () use ($c, $contractId, $id, $last, $reason) {
            $this->forLegal($c, $contractId, true);
            $r = $this->rule($contractId, $id);
            if ($r['status'] !== 'confirmed') throw new InvalidArgumentException('contracts.err_ob_state');
            $this->afterJudged((int)$r['chain_id'], self::addMonth($last, 1));
            $this->db->update('contract_sla_rules', ['status' => 'closed', 'closed_by' => (int)$c['uid'] ?: null, 'closed_at' => $this->now(), 'close_reason' => $reason],
                              'id = :id', [':id' => $id]);
            $this->endBy((int)$r['chain_id'], $last);
            $this->log($c, $contractId, 'sla_closed', ['sla' => $id, 'title' => $r['title'], 'last' => $last, 'reason' => $reason]);
        });
    }

    /** Judging a month and booking money are signed with a name, so nobody does them as somebody else. */
    private static function ownName(array $c): void
    {
        if (!empty($c['impersonated'])) throw new RuntimeException('contracts.err_sla_impersonated');
    }

    /** Name other people for a service, also after it was closed: its last months still have to be judged. */
    public function reassign(array $c, int $contractId, int $chain, $owner, $backup): void
    {
        $this->inOne(function () use ($c, $contractId, $chain, $owner, $backup) {
            $k = $this->forLegal($c, $contractId, true);
            $r = $this->rule($contractId, $chain);
            if ((int)$r['chain_id'] !== $chain || $r['status'] === 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
            [$o, $b] = [$this->person($k, $owner), $this->person($k, $backup)];
            if ($b !== null && $b === $o) throw new InvalidArgumentException('contracts.err_ob_backup');
            $this->name($chain, $o, $b);
            $this->log($c, $contractId, 'sla_reassigned', ['sla' => $chain, 'title' => $r['title'], 'owner' => $o, 'backup' => $b]);
        });
    }

    /** No rule of the service counts after this month. One that ended earlier is not made longer. */
    private function endBy(int $chain, string $last): void
    {
        $this->db->query("UPDATE contract_sla_rules SET last_month = :l WHERE chain_id = :c AND status <> 'proposed' AND (last_month IS NULL OR last_month > :m)", [':l' => $last, ':c' => $chain, ':m' => $last]);
    }

    /** Other people for a service. They have not been told about the months that wait, so those are told again. */
    private function name(int $chain, ?int $owner, ?int $backup): void
    {
        $old = $this->db->fetchOne("SELECT owner_id, backup_id FROM contract_sla_rules WHERE id = :c", [':c' => $chain]);
        $this->db->update('contract_sla_rules', ['owner_id' => $owner, 'backup_id' => $backup], 'chain_id = :c', [':c' => $chain]);
        if ([(int)$old['owner_id'], (int)$old['backup_id']] !== [(int)$owner, (int)$backup]) {
            $this->db->query("DELETE FROM contract_sla_alerts WHERE chain_id = :c AND (step LIKE 'month:%' OR step LIKE 'lost:%')", [':c' => $chain]);
        }
    }

    private function afterJudged(int $chain, string $month): void
    {
        if ($this->db->fetchOne("SELECT id FROM contract_sla_months WHERE chain_id = :c AND state <> 'open' AND month >= :m LIMIT 1", [':c' => $chain, ':m' => $month])) {
            throw new InvalidArgumentException('contracts.err_sla_judged');
        }
    }

    private function rule(int $contractId, int $id): array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_sla_rules WHERE id = :id AND contract_id = :c FOR UPDATE", [':id' => $id, ':c' => $contractId]);
        if (!$r) throw new InvalidArgumentException('contracts.err_not_found');
        return $r;
    }

    /** What $c is to a service: 'work' (Legal, Procurement), 'owner' (or backup), 'reader', '' = it does not exist for them. */
    private function standing(array $c, array $rule, array $k): string
    {
        if (!ContractService::enabled() || !empty($k['inactive'])) return '';
        $sees = ContractService::canView($c) && ContractPolicy::sees($this->db, $c, $k);
        if ($sees && ContractRenewalService::canManage($c) && !ContractPolicy::readOnly($this->db, $c, $k)) return 'work';
        $uid = (int)($c['uid'] ?? 0);
        $mine = $uid > 0 && empty($c['api']) && (empty($c['auditor']) || !empty($c['admin'])) && in_array($uid, [(int)$rule['owner_id'], (int)$rule['backup_id']], true) && $rule['status'] !== 'proposed';
        if ($mine && (empty($k['restricted']) || $sees)) return 'owner';
        return $sees ? 'reader' : '';
    }

    /**
     * The contract and the first rule of a service, locked in that order, for a person who may change it. $money:
     * only Legal and Procurement, and only under one's own name. An unknown service and one that is not theirs give the same error.
     */
    private function forWork(array $c, int $chain, bool $money = false): array
    {
        $r = $this->db->fetchOne("SELECT contract_id FROM contract_sla_rules WHERE id = :c AND chain_id = :d", [':c' => $chain, ':d' => $chain]);
        $k = $r ? $this->contract((int)$r['contract_id'], true) : null;
        $r = $k ? $this->rule((int)$k['id'], $chain) : null;
        $as = $r ? $this->standing($c, $r, $k) : '';
        if ($as === '') throw new InvalidArgumentException('contracts.err_not_found');
        if ($as === 'reader' || ($money && $as !== 'work')) throw new RuntimeException('contracts.err_denied');
        if ($r['status'] === 'proposed') throw new InvalidArgumentException('contracts.err_ob_state');
        if ($money) self::ownName($c);
        return [$k, $r];
    }
}
