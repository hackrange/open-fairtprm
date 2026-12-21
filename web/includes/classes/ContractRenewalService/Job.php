<?php
// ContractRenewalService: The daily renewal job: rolling terms, milestones, alerts, recipients and email. A trait of
// ContractRenewalService: methods only; its constants and properties stay on the class.

trait ContractRenewalServiceJob
{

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
        $stats = ['rolled' => 0, 'expired' => 0, 'held' => 0, 'alerts' => 0, 'emails' => 0, 'skipped' => 0, 'errors' => []];
        $send = $send ?: [$this, 'email'];
        $sys = self::systemCtx();
        $rows = $this->db->fetchAll("SELECT c.*, v.vendor_name FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                 WHERE c.status = 'executed' AND c.inactive = 0 AND (c.expiration_date IS NOT NULL OR c.notice_deadline IS NOT NULL)");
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
                    // An auto-renewing contract ends only by a notice given in time. With the decision to terminate but
                    // no such notice on record, the term is not closed here: the owners are told once and Legal settles
                    // it (record the notice, change the decision, or end the contract by hand).
                    if ($k['renewal_type'] === 'auto' && !(new ContractNoticeService($this->db, $this->svc))->provenOnTime($k)) {
                        $stats['held']++;
                        if (!$dryRun && !$this->db->fetchOne("SELECT id FROM contract_events WHERE contract_id = :c AND event = 'termination_unconfirmed' AND detail LIKE :d",
                                                             [':c' => $id, ':d' => '%"expiration":"' . $k['expiration_date'] . '"%'])) {
                            $this->svc->logEvent($id, $sys, 'termination_unconfirmed', ['expiration' => (string)$k['expiration_date'], 'notice_deadline' => (string)$k['notice_deadline']]);
                        }
                        if ($enabled) $this->alert($k, 'notice_unproven', 0, (string)$k['expiration_date'], $dryRun, $send, $stats);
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
        // A restricted contract: only its legal owner and the people on its access list.
        return array_values(array_filter($out, function ($u) use ($k) {
            $ctx = $this->userCtx((int)$u['id']);
            return $ctx && ContractService::canView($ctx) && (empty($k['id']) || ContractPolicy::sees($this->db, $ctx, $k));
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
            'notice_unproven' => 'Termination not confirmed: no notice sent in time is on record',
            'auto_renewed' => 'Contract renewed automatically',
        ][$kind] ?? 'Contract renewal';
        $what = [
            'notice'       => 'This is the last day to give notice of non-renewal or termination. After it, the contract ' . ($k['renewal_type'] === 'auto' ? 'renews automatically for another term.' : 'runs to its expiration.'),
            'expiry'       => $k['renewal_type'] === 'auto' ? 'The contract renews automatically for another term unless the decision is to terminate.' : 'Decide whether to renew, renegotiate or let it end, and start the work now.',
            'expired'      => 'The expiration date passed and the contract is now marked expired.',
            'notice_unproven' => 'The term ended and the decision was to terminate, but no notice of non-renewal or termination sent by the notice deadline is on record. '
                               . 'The contract renews automatically without one, so it was not marked expired. Record the notice with its proof, change the decision, or end the contract on its page.',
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
