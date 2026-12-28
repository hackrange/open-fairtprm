<?php
/**
 * ContractSla: claiming a credit and booking what was received.
 *
 * Bookings are never edited. Owed = credit + corrections - received + reversals, never below zero; a reference (credit
 * note, invoice, receipt) counts once for a service.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSlaMoney
{
    private function entries(int $monthId): array
    {
        return $this->db->fetchAll("SELECT * FROM contract_sla_entries WHERE month_id = :m ORDER BY id", [':m' => $monthId]);
    }

    private function balance(array $m, ?array $entries = null): int
    {
        return ContractSlaMath::outstanding((int)$m['credit_minor'], array_map(fn($e) => [$e['kind'], (int)$e['amount_minor']], $entries ?? $this->entries((int)$m['id'])));
    }

    /** The claim was sent to the vendor on this day. Again after a refusal, or after it was given up, is allowed. */
    public function claim(array $c, int $monthId, string $on, string $ref): void
    {
        $on = self::day($on); $ref = self::text($ref, 80);
        $this->inOne(function () use ($c, $monthId, $on, $ref) {
            [$k, $r, $m] = $this->monthFor($c, $monthId, true);
            if (!in_array($m['claim'], ['due', 'refused', 'dropped'], true)) throw new InvalidArgumentException('contracts.err_ob_state');
            if ($on > date('Y-m-d', strtotime($this->now() . ' UTC'))) throw new InvalidArgumentException('contracts.err_sla_future');
            if ($on < self::addMonth($m['month'], 1) . '-01') throw new InvalidArgumentException('contracts.err_date');
            $this->db->update('contract_sla_months', ['claim' => 'sent', 'claim_on' => $on, 'claim_ref' => $ref, 'claim_reason' => ''], 'id = :i', [':i' => $monthId]);
            $this->log($c, (int)$k['id'], 'sla_claimed', ['sla' => (int)$r['chain_id'], 'title' => $r['title'], 'month' => $m['month'], 'on' => $on, 'ref' => $ref]);
        });
    }

    /** 'refused': the vendor says no. 'dropped': we do not pursue it. Both with a reason; the amount stays on record. */
    public function settleClaim(array $c, int $monthId, string $as, string $reason): void
    {
        $reason = $this->reason($reason);
        if (!in_array($as, ['refused', 'dropped'], true)) throw new InvalidArgumentException('contracts.err_generic');
        $this->inOne(function () use ($c, $monthId, $as, $reason) {
            [$k, $r, $m] = $this->monthFor($c, $monthId, true);
            if (!in_array($m['claim'], $as === 'refused' ? ['sent'] : ['due', 'sent', 'refused'], true)) throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->update('contract_sla_months', ['claim' => $as, 'claim_reason' => $reason], 'id = :i', [':i' => $monthId]);
            $this->log($c, (int)$k['id'], 'sla_' . $as, ['sla' => (int)$r['chain_id'], 'title' => $r['title'], 'month' => $m['month'], 'reason' => $reason]);
        });
    }

    /** Money received. False: exactly this booking is already on record. */
    public function receive(array $c, int $monthId, string $amount, string $ref, string $on): bool
    {
        return $this->book($c, $monthId, 'settlement', $amount, $ref, $on, '');
    }

    /** A correction of what is owed, up or down, with its reason. */
    public function adjust(array $c, int $monthId, string $amount, string $ref, string $on, string $reason): bool
    {
        return $this->book($c, $monthId, 'adjustment', $amount, $ref, $on, $this->reason($reason));
    }

    /** All or part of a receipt was taken back. */
    public function reverse(array $c, int $monthId, int $entryId, string $amount, string $ref, string $on, string $reason): bool
    {
        return $this->book($c, $monthId, 'reversal', $amount, $ref, $on, $this->reason($reason), $entryId);
    }

    private function book(array $c, int $monthId, string $kind, string $amount, string $ref, string $on, string $reason, int $reverses = 0): bool
    {
        $on = self::day($on); $ref = self::text($ref, 80);
        if ($ref === '') throw new InvalidArgumentException('contracts.err_sla_ref');
        return $this->inOne(function () use ($c, $monthId, $kind, $amount, $ref, $on, $reason, $reverses) {
            [$k, $r, $m] = $this->monthFor($c, $monthId, true);
            $n = self::amount($amount, $m['currency'], $kind === 'adjustment');
            if ($n === 0) throw new InvalidArgumentException('contracts.err_sla_money');
            $old = $this->db->fetchOne("SELECT month_id, kind, amount_minor, reverses_id FROM contract_sla_entries WHERE chain_id = :c AND ref = :r", [':c' => (int)$m['chain_id'], ':r' => $ref]);
            if ($old) {
                if ((int)$old['month_id'] === $monthId && $old['kind'] === $kind && (int)$old['amount_minor'] === $n && (int)$old['reverses_id'] === $reverses) return false;
                throw new InvalidArgumentException('contracts.err_sla_ref_other');
            }
            if ($m['state'] !== 'missed') throw new InvalidArgumentException('contracts.err_ob_state');
            if ($on > date('Y-m-d', strtotime($this->now() . ' UTC'))) throw new InvalidArgumentException('contracts.err_sla_future');
            $entries = $this->entries($monthId);
            if ($kind === 'reversal') {
                $e = array_column($entries, null, 'id')[$reverses] ?? null;
                if (!$e || $e['kind'] !== 'settlement') throw new InvalidArgumentException('contracts.err_not_found');
                $back = array_sum(array_map(fn($x) => (int)$x['reverses_id'] === $reverses ? (int)$x['amount_minor'] : 0, $entries));
                if ($n > (int)$e['amount_minor'] - $back) throw new InvalidArgumentException('contracts.err_sla_too_much');
            } elseif ($kind === 'settlement') {
                if ($m['claim'] === 'dropped') throw new InvalidArgumentException('contracts.err_ob_state');
                if ($n > $this->balance($m, $entries)) throw new InvalidArgumentException('contracts.err_sla_too_much');
            } else {
                if ($this->balance($m, $entries) + $n < 0) throw new InvalidArgumentException('contracts.err_sla_too_much');
                $rule = $this->ruleFor((int)$m['chain_id'], $m['month']);
                $own = (int)$m['credit_minor'] + array_sum(array_map(fn($x) => $x['kind'] === 'adjustment' ? (int)$x['amount_minor'] : 0, $entries));
                if ($n > 0 && $rule['cap_year'] !== null && $this->yearUsed($rule, $m['month']) + $own + $n > (int)$rule['cap_year']) throw new InvalidArgumentException('contracts.err_sla_cap');
            }
            $this->db->insert('contract_sla_entries', ['month_id' => $monthId, 'chain_id' => (int)$m['chain_id'], 'kind' => $kind, 'amount_minor' => $n, 'ref' => $ref, 'reverses_id' => $reverses ?: null,
                'booked_on' => $on, 'reason' => $reason, 'created_by' => (int)$c['uid'] ?: null, 'created_at' => $this->now()]);
            // A correction can make a claim out of a month that owed nothing.
            if ($kind === 'adjustment' && $m['claim'] === 'none' && $n > 0) $this->db->update('contract_sla_months', ['claim' => 'due'], 'id = :i', [':i' => $monthId]);
            $this->log($c, (int)$k['id'], 'sla_booked', ['sla' => (int)$r['chain_id'], 'title' => $r['title'], 'month' => $m['month'], 'kind' => $kind, 'amount' => self::money($n, $m['currency']), 'ref' => $ref, 'reason' => $reason]);
            return true;
        });
    }
}
