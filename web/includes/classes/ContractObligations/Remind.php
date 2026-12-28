<?php
/**
 * ContractObligations: reminder emails, and the list of all obligations a person may see.
 *
 * Every step of an item is told once (contract_obligation_alerts): coming up, overdue, proof to check, start not
 * known, nobody left to do it. The step holds the due time, so a moved date is told again. An email names the
 * obligation, the contract and the date, never the passage.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractObligationsRemind
{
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
        $now = $this->now();
        $rows = $this->db->fetchAll("SELECT i.id, i.item_key, i.state, i.due_at, i.sent_at, i.sent_by, i.trigger_at, o.title, o.kind, o.owner_id, o.backup_id, o.contract_id,
                       k.title AS contract_title, COALESCE(v.vendor_name, k.counterparty_name) AS party_name
                  FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id JOIN contracts k ON k.id = o.contract_id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id
                 WHERE k.inactive = 0 AND (i.state = 'sent' OR (i.state = 'open' AND " . self::owedSql() . " AND " . self::NEAR . "))
                 ORDER BY i.due_at IS NULL, i.due_at, i.id LIMIT 2000", [':n' => $now]);
        foreach ($rows as $i) {
            $k = $this->contract((int)$i['contract_id']);
            $do = $i['state'] === 'open' ? $this->doer($k, $i) : null;
            if ($i['state'] === 'sent') $step = 'check:' . $i['sent_at'];
            elseif ($i['kind'] === 'event' && $i['trigger_at'] === null) $step = 'start';
            elseif ($do === null) $step = 'lost:' . $i['due_at'];
            else $step = ($i['due_at'] !== null && $i['due_at'] < $now ? 'late:' : 'soon:') . $i['due_at'];
            $what = strtok($step, ':');
            $to = in_array($what, ['soon', 'late'], true) ? [$do] : [];
            if ($what !== 'soon') $to = array_merge($to, $this->legalFor($k, $what === 'check' ? (int)$i['sent_by'] : 0));
            $to = array_unique(array_filter($to));
            if (!$to || $this->db->query("INSERT IGNORE INTO contract_obligation_alerts (item_id, step, created_at) VALUES (:i, :s, :n)",
                                         [':i' => (int)$i['id'], ':s' => $step, ':n' => $now])->rowCount() !== 1) continue;
            $ok = 0;
            foreach ($to as $email) {
                try { $sent = $send($this->letter($i, $what), $email); } catch (Throwable $e) { error_log('Obligation email: ' . $e->getMessage()); $sent = false; }
                $sent ? $ok++ : $st['failed']++;
            }
            $st['emails'] += $ok;
            if ($ok) { $st['steps']++; continue; }
            // Nobody was reached: the next run tries again.
            $this->db->query("DELETE FROM contract_obligation_alerts WHERE item_id = :i AND step = :s", [':i' => (int)$i['id'], ':s' => $step]);
        }
        return $st;
    }

    /** Email of the person who has to do it: the owner, or the backup when the owner cannot do it any more. */
    private function doer(array $k, array $i): ?string
    {
        foreach ([$i['owner_id'], $i['backup_id']] as $id) {
            if (!$id) continue;
            $u = $this->db->fetchOne("SELECT id, email FROM users WHERE id = :u AND is_active = 1", [':u' => (int)$id]);
            if ($u && ContractPolicy::mayNotify($this->db, $k, [(int)$id])) return filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL) ? (string)$u['email'] : null;
        }
        return null;
    }

    /** The Legal owner of the contract, else everyone in Legal; without the person who sent the proof to check. */
    private function legalFor(array $k, int $not): array
    {
        $p = new ContractPortalService($this->db, $this->svc);
        $to = $p->legalRecipients($k);
        if (!$not) return $to;
        $me = (string)($this->db->fetchOne("SELECT email FROM users WHERE id = :u", [':u' => $not])['email'] ?? '');
        $rest = array_diff($to, [$me]);
        return $rest ?: array_diff($p->legalRecipients(['legal_owner_id' => null] + $k), [$me]);
    }

    private function letter(array $i, string $what): array
    {
        $head = ['soon' => 'Obligation coming up', 'late' => 'Obligation overdue', 'check' => 'Proof to check', 'start' => 'Start of an event is missing', 'lost' => 'Obligation without an owner'][$what];
        $text = ['soon' => 'This is due by %s. When it is done, report it with the proof on the page below.',
                 'late' => 'This was due by %s and is not reported as done.',
                 'check' => 'It was reported as done. Somebody who did not send the proof has to check it.',
                 'start' => 'Something happened that starts a deadline, but nobody entered when it became known. Without it there is no due date.',
                 'lost' => 'This is due by %s, but neither the owner nor the backup can do it any more. Name somebody else on the contract page.'][$what];
        $due = $i['due_at'] ? ContractService::localTime((string)$i['due_at']) : 'an unknown time';
        return ['headline' => $head . ': ' . $i['title'], 'what' => sprintf($text, $due), 'contract_title' => (string)$i['contract_title'], 'party' => (string)($i['party_name'] ?: '-'),
                'renewal' => '-', 'notice_deadline' => '-', 'expiration' => '-', 'decision' => '-', 'value' => '-', 'contract_url' => baseUrl('contract-obligation.php?id=' . (int)$i['id'])];
    }

    const SHOW = ['todo', 'overdue', 'sent', 'done', 'waived', 'unowned'];
    const PAGE = 100;

    /** Items of all contracts the caller may open: ['rows', 'total', 'counts' => [overdue, sent, unowned]]. */
    public function all(array $c, string $show = 'todo', string $q = '', int $page = 1, int $size = self::PAGE): array
    {
        if (!ContractService::enabled() || !ContractService::canView($c)) return ['rows' => [], 'total' => 0, 'counts' => ['overdue' => 0, 'sent' => 0, 'unowned' => 0]];
        $where = fn(string $s): string => match ($s) {
            'overdue' => "i.state = 'open' AND i.due_at < :n AND " . self::owedSql(),
            'unowned' => "i.state = 'open' AND :n <> '' AND " . self::goneSql('u') . " AND " . self::goneSql('b') . " AND " . self::owedSql(),
            'sent', 'done', 'waived' => "i.state = '$s' AND :n <> ''",
            default => "i.state = 'open' AND :n <> '' AND " . self::owedSql(),
        };
        $from = " FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id JOIN contracts k ON k.id = o.contract_id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id LEFT JOIN users u ON u.id = o.owner_id LEFT JOIN users b ON b.id = o.backup_id WHERE ";
        $count = function (string $s) use ($c, $where, $from): int {
            [$vis, $p] = ContractPolicy::scope($c, 'k');
            return (int)$this->db->fetchOne("SELECT COUNT(*) n $from $vis AND " . $where($s), [':n' => $this->now()] + $p)['n'];
        };
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        $p[':n'] = $this->now(); $more = '';
        if (($q = self::text($q, 100)) !== '') {
            $more = " AND (o.title LIKE :q1 OR k.title LIKE :q2 OR COALESCE(v.vendor_name, k.counterparty_name) LIKE :q3)";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . addcslashes($q, '\\%_') . '%';
        }
        $size = max(1, min(5000, $size)); $skip = (max(1, min(100000, $page)) - 1) * $size;
        $rows = $this->db->fetchAll("SELECT i.id, i.item_key, i.state, i.due_at, i.trigger_at, i.performed_at, i.late, i.unclear, o.title, o.who, o.kind, k.id AS contract_id, k.title AS contract_title,
                       COALESCE(v.vendor_name, k.counterparty_name) AS party_name, IF(" . self::goneSql('u') . " AND NOT " . self::goneSql('b') . ", b.full_name, u.full_name) AS owner_name
                       $from $vis AND " . $where($show) . $more . " ORDER BY i.due_at IS NULL, i.due_at" . ($show === 'done' ? ' DESC' : '') . ", i.id LIMIT $size OFFSET $skip", $p);
        $total = (int)$this->db->fetchOne("SELECT COUNT(*) n $from $vis AND " . $where($show) . $more, $p)['n'];
        foreach ($rows as &$r) $r['overdue'] = $r['state'] === 'open' && $r['due_at'] !== null && $r['due_at'] < $this->now();
        unset($r);
        return ['rows' => $rows, 'total' => $total, 'counts' => ['overdue' => $count('overdue'), 'sent' => $count('sent'), 'unowned' => $count('unowned')]];
    }

    /** What a vendor owes us and has not done in time, from its contracts the caller may open; oldest first, at most 50. */
    public function missedByVendor(array $c, int $vendorId): array
    {
        if (!ContractService::enabled() || !ContractService::canView($c)) return [];
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        return $this->db->fetchAll("SELECT i.id, i.due_at, o.title, k.title AS contract_title FROM contract_obligation_items i JOIN contract_obligations o ON o.id = i.obligation_id
            JOIN contracts k ON k.id = o.contract_id WHERE $vis AND k.vendor_request_id = :v AND o.who = 'them' AND i.state = 'open' AND i.due_at < :n AND " . self::owedSql() . "
            ORDER BY i.due_at, i.id LIMIT 50", $p + [':v' => $vendorId, ':n' => $this->now()]);
    }

    /** Save the company holidays: one date (YYYY-MM-DD) per line. Administrators only, checked by the caller. */
    public static function saveHolidays(Database $db, string $text): int
    {
        $days = array_values(array_filter(preg_split('/[\s,;]+/', $text) ?: [], 'strlen'));
        if (count($days) > 500) throw new InvalidArgumentException('contracts.err_ob_holiday_list');
        foreach ($days as $d) try { self::day($d); } catch (InvalidArgumentException $e) { throw new InvalidArgumentException('contracts.err_ob_holiday_list'); }
        $days = array_values(array_unique($days)); sort($days);
        $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES (:k, :v, :d) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)",
                   [':k' => self::HOLIDAYS_KEY, ':v' => implode("\n", $days), ':d' => 'CLM: company holidays that business days leave out']);
        getAppConfig('x', null, true);
        return count($days);
    }
}
