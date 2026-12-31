<?php
/**
 * ContractSla: recorded downtime, and closing a month.
 *
 * A month is judged only when a person says that its record is complete. Without that statement, or with nothing left
 * to measure, it is "not measured" and never counts as 100 percent.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSlaMonths
{
    private static int $CSV_ROWS = 1000;

    /** A local time of the rule's zone ('2027-03-01 14:05', seconds optional) or one with its own offset, as a UTC second. */
    private static function second(string $s, string $zone): int
    {
        $s = str_replace(' ', 'T', trim($s));
        if (!preg_match('/^(20\d\d-\d\d-\d\dT\d\d:\d\d)(:\d\d)?(Z|[+-]\d\d:\d\d)?$/', $s, $m)) throw new InvalidArgumentException('contracts.err_date');
        $local = $m[1] . (($m[2] ?? '') ?: ':00'); $off = $m[3] ?? '';
        // PHP normalises an offset like +05:99 into +06:39 instead of refusing it, and throws an
        // uncaught exception for +99:99. Only a real UTC offset may pass.
        if ($off !== '' && $off !== 'Z') {
            $mins = (int)substr($off, 1, 2) * 60 + (int)substr($off, 4, 2);
            if ((int)substr($off, 4, 2) > 59 || $mins > ($off[0] === '-' ? 720 : 840)) throw new InvalidArgumentException('contracts.err_date');
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $local, new DateTimeZone($off === '' ? $zone : ($off === 'Z' ? 'UTC' : $off)));
        // Also refuses the hour that a clock change leaves out.
        if (!$d || $d->format('Y-m-d\TH:i:s') !== $local) throw new InvalidArgumentException('contracts.err_date');
        return $d->getTimestamp();
    }

    /** Record downtime, or a time that does not count (with its reason). False: this reference is already on record. */
    public function addTime(array $c, int $chain, string $kind, string $start, string $end, string $ref, string $reason = ''): bool
    {
        return $this->inOne(function () use ($c, $chain, $kind, $start, $end, $ref, $reason) {
            [$k, $r] = $this->forWork($c, $chain);
            $new = $this->putTime($c, $r, $kind, $start, $end, $ref, $reason);
            if ($new) $this->log($c, (int)$k['id'], 'sla_time_added', ['sla' => $chain, 'title' => $r['title'], 'kind' => $kind, 'ref' => self::text($ref, 80)]);
            return $new;
        });
    }

    private function putTime(array $c, array $r, string $kind, string $start, string $end, string $ref, string $reason): bool
    {
        if (!in_array($kind, ['down', 'excluded'], true)) throw new InvalidArgumentException('contracts.err_sla_kind');
        $ref = self::text($ref, 80); $reason = self::text($reason, 500);
        if ($ref === '') throw new InvalidArgumentException('contracts.err_sla_ref');
        if ($kind === 'excluded' && mb_strlen($reason) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_void_reason');
        [$a, $b] = [self::second($start, $r['zone']), self::second($end, $r['zone'])];
        if ($b <= $a || $b - $a > 366 * 86400) throw new InvalidArgumentException('contracts.err_sla_times');
        if ($kind === 'down' && gmdate('Y-m-d H:i:s', $b) > $this->now()) throw new InvalidArgumentException('contracts.err_sla_future');
        $row = ['kind' => $kind, 'start_at' => gmdate('Y-m-d H:i:s', $a), 'end_at' => gmdate('Y-m-d H:i:s', $b)];
        $old = $this->db->fetchOne("SELECT kind, start_at, end_at FROM contract_sla_times WHERE chain_id = :c AND ref_key = :r", [':c' => (int)$r['chain_id'], ':r' => $ref]);
        if ($old) {
            if ($old == $row) return false;
            throw new InvalidArgumentException('contracts.err_sla_ref_other');
        }
        $this->notJudged($r, $a, $b);
        $this->db->insert('contract_sla_times', $row + ['chain_id' => (int)$r['chain_id'], 'ref' => $ref, 'ref_key' => $ref, 'reason' => $reason, 'created_by' => (int)$c['uid'] ?: null, 'created_at' => $this->now()]);
        return true;
    }

    /** A judged month keeps the record it was judged on; it has to be opened again first. */
    private function notJudged(array $r, int $a, int $b): void
    {
        $z = new DateTimeZone($r['zone']); $m = fn(int $t) => (new DateTimeImmutable('@' . $t))->setTimezone($z)->format('Y-m');
        if ($this->db->fetchOne("SELECT id FROM contract_sla_months WHERE chain_id = :c AND state <> 'open' AND month BETWEEN :a AND :b LIMIT 1",
                                [':c' => (int)$r['chain_id'], ':a' => $m($a), ':b' => $m($b - 1)])) throw new InvalidArgumentException('contracts.err_sla_judged');
    }

    public function voidTime(array $c, int $chain, int $timeId, string $reason): void
    {
        $reason = $this->reason($reason);
        $this->inOne(function () use ($c, $chain, $timeId, $reason) {
            [$k, $r] = $this->forWork($c, $chain);
            $t = $this->db->fetchOne("SELECT * FROM contract_sla_times WHERE id = :i AND chain_id = :c AND voided_at IS NULL FOR UPDATE", [':i' => $timeId, ':c' => $chain]);
            if (!$t) throw new InvalidArgumentException('contracts.err_not_found');
            $this->notJudged($r, strtotime($t['start_at'] . ' UTC'), strtotime($t['end_at'] . ' UTC'));
            $this->db->update('contract_sla_times', ['ref_key' => null, 'voided_by' => (int)$c['uid'] ?: null, 'voided_at' => $this->now(), 'void_reason' => $reason], 'id = :i', [':i' => $timeId]);
            $this->log($c, (int)$k['id'], 'sla_time_voided', ['sla' => $chain, 'title' => $r['title'], 'ref' => $t['ref'], 'reason' => $reason]);
        });
    }

    /**
     * Downtime from a CSV file with the columns start, end, ref, kind, reason (the first row names them). All rows or
     * none; the code of the exception is the row that is wrong. Returns [added, already on record].
     */
    public function import(array $c, int $chain, string $csv): array
    {
        if (strlen($csv) > 1048576) throw new InvalidArgumentException('contracts.err_too_large');
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        if (!mb_check_encoding($csv, 'UTF-8')) throw new InvalidArgumentException('contracts.err_sla_csv', 1);
        $rows = []; $f = fopen('php://temp', 'r+'); fwrite($f, $csv); rewind($f);
        while (($x = fgetcsv($f, null, ',', '"', '')) !== false) {
            $rows[] = $x;
            if (count($rows) > self::$CSV_ROWS + 1) { fclose($f); throw new InvalidArgumentException('contracts.err_sla_csv_rows'); }
        }
        fclose($f);
        $cols = array_map(fn($h) => strtolower(trim((string)$h)), $rows[0] ?? []);
        if (array_diff(['start', 'end', 'ref'], $cols) || count($cols) !== count(array_unique($cols))) throw new InvalidArgumentException('contracts.err_sla_csv', 1);
        return $this->inOne(function () use ($c, $chain, $rows, $cols) {
            [$k, $r] = $this->forWork($c, $chain);
            $n = [0, 0];
            foreach ($rows as $i => $x) {
                if ($i === 0 || $x === [null]) continue;
                if (count($x) !== count($cols)) throw new InvalidArgumentException('contracts.err_sla_csv', $i + 1);
                $x = array_combine($cols, $x);
                try { $n[$this->putTime($c, $r, trim($x['kind'] ?? '') ?: 'down', $x['start'], $x['end'], $x['ref'], $x['reason'] ?? '') ? 0 : 1]++; }
                catch (InvalidArgumentException $e) { throw new InvalidArgumentException($e->getMessage(), $i + 1); }
            }
            $this->log($c, (int)$k['id'], 'sla_imported', ['sla' => $chain, 'title' => $r['title'], 'added' => $n[0], 'known' => $n[1]]);
            return $n;
        });
    }

    /** The month in which the contract ended, the last one that counts; null while it runs. */
    private static function ended(array $k, string $zone): ?string
    {
        if ($k['status'] === 'executed') return null;
        return (new DateTimeImmutable((string)$k['status_changed_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($zone))->format('Y-m');
    }

    /** The rule that judges a month, or an error when no confirmed rule covers it. */
    private function ruleFor(int $chain, string $month): array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_sla_rules WHERE chain_id = :c AND status <> 'proposed' AND first_month <= :m AND (last_month IS NULL OR last_month >= :n) ORDER BY id DESC LIMIT 1",
                                 [':c' => $chain, ':m' => $month, ':n' => $month]);
        if (!$r) throw new InvalidArgumentException('contracts.err_sla_month');
        return $r;
    }

    /** The figures of a month as recorded so far; nothing is stored. 'measure' is null when nothing is left to measure. */
    private function figures(array $rule, string $month, int $chain): array
    {
        [$from, $to] = ContractSlaMath::month($month, $rule['zone']);
        $t = ['down' => [], 'excluded' => []];
        foreach ($this->db->fetchAll("SELECT kind, start_at, end_at FROM contract_sla_times WHERE chain_id = :c AND voided_at IS NULL AND start_at < :b AND end_at > :a",
                                     [':c' => $chain, ':a' => gmdate('Y-m-d H:i:s', $from), ':b' => gmdate('Y-m-d H:i:s', $to)]) as $x) {
            $t[$x['kind']][] = [strtotime($x['start_at'] . ' UTC'), strtotime($x['end_at'] . ' UTC')];
        }
        return ['from' => $from, 'to' => $to, 'measure' => ContractSlaMath::measure($from, $to, $t['down'], $t['excluded'])];
    }

    /**
     * Judge a month that is over. $complete: the person states that the record of the month is complete; else it is
     * stored as not measured, with the reason in $note. Returns the state: met, missed or unmeasured.
     */
    public function closeMonth(array $c, int $chain, string $month, bool $complete, string $note = ''): string
    {
        $month = self::monthOf($month); $note = self::text($note, 2000, true);
        if (!$complete && mb_strlen($note) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_void_reason');
        return $this->inOne(function () use ($c, $chain, $month, $complete, $note) {
            [$k] = $this->forWork($c, $chain);
            self::ownName($c);
            $rule = $this->ruleFor($chain, $month);
            if ($month > (self::ended($k, $rule['zone']) ?? '9999')) throw new InvalidArgumentException('contracts.err_sla_month');
            $f = $this->figures($rule, $month, $chain);
            if (gmdate('Y-m-d H:i:s', $f['to']) > $this->now()) throw new InvalidArgumentException('contracts.err_sla_running');
            $old = $this->db->fetchOne("SELECT id, state FROM contract_sla_months WHERE chain_id = :c AND month = :m FOR UPDATE", [':c' => $chain, ':m' => $month]);
            if ($old && $old['state'] !== 'open') throw new InvalidArgumentException('contracts.err_ob_state');
            $m = $complete ? $f['measure'] : null;
            $missed = $m && ContractSlaMath::below($m['eligible'], $m['down'], (int)$rule['target']);
            $pct = $missed ? ContractSlaMath::tier($m['eligible'], $m['down'], json_decode((string)$rule['tiers'], true)) : 0;
            $credit = ContractSlaMath::credit((int)$rule['fee_minor'], (int)$rule['fee_months'], $pct, $rule['cap_month'] === null ? null : (int)$rule['cap_month'],
                                              $rule['cap_year'] === null ? null : (int)$rule['cap_year'] - $this->yearUsed($rule, $month));
            $state = $m === null ? 'unmeasured' : ($missed ? 'missed' : 'met');
            $row = ['rule_id' => (int)$rule['id'], 'state' => $state, 'eligible_s' => $m['eligible'] ?? null, 'down_s' => $m['down'] ?? null, 'target' => (int)$rule['target'], 'credit_pct' => $pct,
                    'full_minor' => $credit['full'], 'credit_minor' => $credit['allowed'], 'currency' => $rule['currency'], 'note' => $note === '' ? null : (new Encryption())->encrypt($note),
                    'closed_by' => (int)$c['uid'] ?: null, 'closed_at' => $this->now(), 'claim' => $credit['allowed'] > 0 ? 'due' : 'none',
                    'claim_due' => $credit['allowed'] > 0 && $rule['claim_days'] !== null ? (new DateTimeImmutable($month . '-01'))->modify('last day of this month')->modify('+' . (int)$rule['claim_days'] . ' days')->format('Y-m-d') : null];
            if ($old) $this->db->update('contract_sla_months', $row, 'id = :i', [':i' => (int)$old['id']]);
            else $this->db->insert('contract_sla_months', $row + ['chain_id' => $chain, 'month' => $month]);
            $this->log($c, (int)$k['id'], 'sla_month', ['sla' => $chain, 'title' => $rule['title'], 'month' => $month, 'state' => $state]);
            return $state;
        });
    }

    /** Credits of the same contract year, corrections included, without this month. */
    private function yearUsed(array $rule, string $month): int
    {
        $n = ((int)substr($month, 0, 4) - (int)substr($rule['year_from'], 0, 4)) * 12 + (int)substr($month, 5) - (int)substr($rule['year_from'], 5);
        $from = self::addMonth($rule['year_from'], (int)floor($n / 12) * 12);
        return (int)$this->db->fetchOne("SELECT COALESCE(SUM(m.credit_minor + COALESCE((SELECT SUM(e.amount_minor) FROM contract_sla_entries e WHERE e.month_id = m.id AND e.kind = 'adjustment'), 0)), 0) n
                  FROM contract_sla_months m WHERE m.chain_id = :c AND m.month BETWEEN :a AND :b AND m.month <> :m AND m.state = 'missed'",
                [':c' => (int)$rule['chain_id'], ':a' => $from, ':b' => self::addMonth($from, 11), ':m' => $month])['n'];
    }

    /** Open a judged month again to correct its record. Not once a claim was sent or money booked: then a correction is booked. */
    public function reopenMonth(array $c, int $monthId, string $reason): void
    {
        $reason = $this->reason($reason);
        $this->inOne(function () use ($c, $monthId, $reason) {
            [$k, $r, $m] = $this->monthFor($c, $monthId);
            self::ownName($c);
            if ($m['state'] === 'open') throw new InvalidArgumentException('contracts.err_ob_state');
            if ($m['claim_on'] !== null || $this->entries($monthId)) {
                // An owner without access to the contract does not learn that there is a claim.
                $sees = ContractService::canView($c) && ContractPolicy::sees($this->db, $c, $k);
                throw new InvalidArgumentException($sees ? 'contracts.err_sla_claimed' : 'contracts.err_sla_locked');
            }
            $this->db->update('contract_sla_months', ['state' => 'open', 'eligible_s' => null, 'down_s' => null, 'credit_pct' => 0, 'full_minor' => 0, 'credit_minor' => 0, 'claim' => 'none',
                'claim_due' => null, 'claim_reason' => ''], 'id = :i', [':i' => $monthId]);
            $this->log($c, (int)$k['id'], 'sla_reopened', ['sla' => (int)$r['chain_id'], 'title' => $r['title'], 'month' => $m['month'], 'reason' => $reason]);
        });
    }

    private function monthFor(array $c, int $monthId, bool $money = false): array
    {
        $m = $this->db->fetchOne("SELECT chain_id FROM contract_sla_months WHERE id = :i", [':i' => $monthId]);
        if (!$m) throw new InvalidArgumentException('contracts.err_not_found');
        [$k, $r] = $this->forWork($c, (int)$m['chain_id'], $money);
        // Read under the lock of the contract, so nothing below works on an old state.
        return [$k, $r, $this->db->fetchOne("SELECT * FROM contract_sla_months WHERE id = :i FOR UPDATE", [':i' => $monthId])];
    }
}
