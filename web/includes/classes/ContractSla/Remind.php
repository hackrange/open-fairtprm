<?php
/**
 * ContractSla: tasks and reminder emails for service credits.
 *
 * Each step is told once (contract_sla_alerts): a month to close, a month nobody can close, a credit to claim, the
 * last days to claim it, and misses that repeat. Only Legal and Procurement are told an amount.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSlaRemind
{
    /** Days before the last day to claim at which it is told again. */
    private static int $LAST_DAYS = 7;

    /** Services with a rule in force or months left, one row each, with what is needed to judge what is missing. */
    private function active(string $where, array $p): array
    {
        $heads = $this->db->fetchAll("SELECT r.chain_id, r.title, r.owner_id, r.backup_id, k.id, k.title AS contract_title, k.status, k.status_changed_at, k.restricted, k.legal_owner_id, k.procurement_owner_id,
                       COALESCE(v.vendor_name, k.counterparty_name) AS party_name FROM contract_sla_rules r JOIN contracts k ON k.id = r.contract_id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id LEFT JOIN users u ON u.id = r.owner_id LEFT JOIN users b ON b.id = r.backup_id
                 WHERE r.id = r.chain_id AND r.status <> 'proposed' AND k.inactive = 0 AND $where ORDER BY r.chain_id LIMIT 2000", $p);
        if (!$heads) return [];
        $in = implode(',', array_map(fn($h) => (int)$h['chain_id'], $heads));
        $chains = $this->chains("r.chain_id IN ($in)", []); $states = [];
        foreach ($this->db->fetchAll("SELECT chain_id, month, state FROM contract_sla_months WHERE chain_id IN ($in)") as $m) $states[(int)$m['chain_id']][$m['month']] = $m['state'];
        foreach ($heads as &$h) {
            $id = (int)$h['chain_id']; $rule = end($chains[$id]);
            $h = ['title' => $rule['title'], 'waiting' => $this->waiting($chains[$id], $h, $states[$id] ?? []), 'repeated' => self::repeated($chains[$id], $states[$id] ?? [])] + $h;
        }
        unset($h);
        return $heads;
    }

    /** For My CLM tasks: ['month' => services with a month to close, 'lost' => the same with nobody to do it, 'claim' => months to claim, 'exit' => repeated misses]. */
    public function tasks(array $c): array
    {
        $out = ['month' => [], 'lost' => [], 'claim' => [], 'exit' => []]; $uid = (int)($c['uid'] ?? 0);
        if ($uid <= 0 || !ContractService::enabled() || !empty($c['api']) || (!empty($c['auditor']) && empty($c['admin']))) return $out;
        $due = fn(array $h): bool => (bool)$h['waiting'];
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        $out['month'] = array_values(array_filter($this->active("(k.restricted = 0 OR $vis) AND (r.owner_id = :a OR (r.backup_id = :b AND " . self::goneSql('u') . "))", [':a' => $uid, ':b' => $uid] + $p), $due));
        if (!ContractRenewalService::canManage($c)) return $out;
        $legal = ContractService::isLegalSide($c);
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        // On the list of the contract's own Legal and Procurement owners; without an active one, of all of Legal.
        $out['claim'] = $this->db->fetchAll("SELECT m.chain_id, m.month, m.claim_due, m.closed_at, r.title, k.title AS contract_title, COALESCE(v.vendor_name, k.counterparty_name) AS party_name"
            . self::CREDIT_FROM . "$vis AND " . self::creditSql('due') . " AND (k.legal_owner_id = :o OR k.procurement_owner_id = :q" . ($legal ? ' OR NOT EXISTS (SELECT 1 FROM users lo WHERE lo.is_active = 1
                   AND lo.id IN (k.legal_owner_id, k.procurement_owner_id))' : '')
            . ") ORDER BY m.claim_due IS NULL, m.claim_due, m.id LIMIT 500", [':o' => $uid, ':q' => $uid] + $p);
        if (!$legal) return $out;
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        $out['lost'] = array_values(array_filter($this->active("$vis AND " . self::goneSql('u') . ' AND ' . self::goneSql('b'), $p), $due));
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        $out['exit'] = array_values(array_filter($this->active("$vis AND (k.legal_owner_id = :o OR NOT EXISTS (SELECT 1 FROM users lo WHERE lo.id = k.legal_owner_id AND lo.is_active = 1))
                   AND EXISTS (SELECT 1 FROM contract_sla_rules n WHERE n.chain_id = r.chain_id AND n.repeat_n IS NOT NULL)",
                                                               [':o' => $uid] + $p), fn($h) => $h['repeated'] !== null));
        return $out;
    }

    /** Legal has looked at the repeated misses up to $month. Nothing is ended by this. */
    public function seenRepeat(array $c, int $contractId, int $chain, string $month, string $reason): void
    {
        $month = self::monthOf($month); $reason = $this->reason($reason);
        $this->inOne(function () use ($c, $contractId, $chain, $month, $reason) {
            $this->forLegal($c, $contractId, true);
            $this->rule($contractId, $chain);
            $rules = $this->chains('r.chain_id = :c', [':c' => $chain])[$chain] ?? [];
            // The month on the page has to be the one that is open now: a later miss is not waved through with it.
            $now = $rules ? self::repeated($rules, $this->states($chain)) : null;
            if (!$now || $now[0] !== $month) throw new InvalidArgumentException('contracts.err_ob_state');
            $this->db->update('contract_sla_rules', ['repeat_seen' => $month], 'chain_id = :c', [':c' => $chain]);
            $this->log($c, $contractId, 'sla_repeat_seen', ['sla' => $chain, 'title' => end($rules)['title'], 'month' => $month, 'missed' => $now[1], 'reason' => $reason]);
        });
    }

    /** For the job. $send(array $plain, string $email): bool. Returns ['steps' => n, 'emails' => n, 'failed' => n]. */
    public function remind(?callable $send = null): array
    {
        $st = ['steps' => 0, 'emails' => 0, 'failed' => 0];
        if (!ContractService::enabled()) return $st;
        if ($send === null) {
            $mail = new EmailService($this->db, new Encryption());
            // Mail is off: nothing is marked as told, so nothing is lost when it is switched on.
            if (!$mail->isEnabled()) return $st;
            $send = fn(array $plain, string $to): bool => !empty($mail->sendContractEmail('contract_renewal_alert', $plain, $to)['success']);
        }
        $portal = new ContractPortalService($this->db, $this->svc);
        foreach ($this->active('1 = 1', []) as $h) {
            $k = $this->contract((int)$h['id']);
            if ($h['waiting']) {
                // One email for all months that wait, told again when the next month joins them.
                $last = end($h['waiting']); $do = $this->doer($k, $h);
                $this->tell($st, $send, $h, ($do ? 'month:' : 'lost:') . $last, $do ? [$do] : $portal->legalRecipients($k), implode(', ', array_slice($h['waiting'], -12)));
            }
            if ($h['repeated']) $this->tell($st, $send, $h, 'exit:' . $h['repeated'][0], $portal->legalRecipients($k), (string)$h['repeated'][1]);
        }
        $today = date('Y-m-d', strtotime($this->now() . ' UTC'));
        foreach ($this->db->fetchAll("SELECT m.chain_id, m.month, m.claim_due, m.currency, " . self::OWED . " AS owed, r.title, k.id, k.title AS contract_title, COALESCE(v.vendor_name, k.counterparty_name) AS party_name"
                                     . self::CREDIT_FROM . self::creditSql('due') . " ORDER BY m.id LIMIT 2000") as $m) {
            $k = $this->contract((int)$m['id']);
            $to = array_merge($portal->legalRecipients($k), [$this->doer($k, ['owner_id' => $k['procurement_owner_id'], 'backup_id' => null])]);
            $near = $m['claim_due'] !== null && $m['claim_due'] >= $today && $m['claim_due'] <= (new DateTime($today))->modify('+' . self::$LAST_DAYS . ' days')->format('Y-m-d');
            // Told in its last days already: nothing more once the day has passed.
            if (!$near && $this->db->fetchOne("SELECT id FROM contract_sla_alerts WHERE chain_id = :c AND step = :s", [':c' => (int)$m['chain_id'], ':s' => 'last:' . $m['month']])) continue;
            $this->tell($st, $send, $m, ($near ? 'last:' : 'claim:') . $m['month'], $to, self::money((int)$m['owed'], $m['currency']));
        }
        return $st;
    }

    private function tell(array &$st, callable $send, array $h, string $step, array $to, string $detail): void
    {
        $to = array_unique(array_filter($to)); $chain = (int)$h['chain_id'];
        if (!$to || $this->db->query("INSERT IGNORE INTO contract_sla_alerts (chain_id, step, created_at) VALUES (:c, :s, :n)", [':c' => $chain, ':s' => $step, ':n' => $this->now()])->rowCount() !== 1) return;
        $ok = 0;
        foreach ($to as $email) {
            try { $sent = $send($this->letter($h, $step, $detail), $email); } catch (Throwable $e) { error_log('Service credit email: ' . $e->getMessage()); $sent = false; }
            $sent ? $ok++ : $st['failed']++;
        }
        $st['emails'] += $ok;
        if ($ok) { $st['steps']++; return; }
        // Nobody was reached: the next run tries again.
        $this->db->query("DELETE FROM contract_sla_alerts WHERE chain_id = :c AND step = :s", [':c' => $chain, ':s' => $step]);
    }

    private function letter(array $h, string $step, string $detail): array
    {
        [$what, $month] = explode(':', $step, 2); $by = (string)($h['claim_due'] ?? '') ?: 'no date recorded';
        $head = ['month' => 'Service month to close', 'lost' => 'Service without an owner', 'claim' => 'Service credit to claim', 'last' => 'Last days to claim a service credit', 'exit' => 'Service missed its target again'][$what];
        $text = ['month' => "These months are over: $detail. Record all downtime, then close each month on the page below.",
                 'lost' => "These months are over: $detail. Neither the owner nor the backup can close them any more. Name somebody else on the page below.",
                 'claim' => "The service missed its target in $month. By the recorded terms the vendor owes $detail. Last day to claim: $by.",
                 'last' => "The credit for $month ($detail) has not been claimed yet. Last day to claim: $by.",
                 'exit' => "The service missed its target in $detail months, the last one $month. The contract may give you a right because of that. Legal has to look at it."][$what];
        return ['headline' => $head . ': ' . $h['title'], 'what' => $text, 'contract_title' => (string)$h['contract_title'], 'party' => (string)($h['party_name'] ?: '-'), 'renewal' => '-', 'notice_deadline' => '-',
                'expiration' => '-', 'decision' => '-', 'value' => '-', 'contract_url' => baseUrl('contract-sla.php?id=' . (int)$h['chain_id'])];
    }
}
