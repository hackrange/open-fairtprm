<?php
/**
 * ContractSla: reading. One service, the services of a contract, and the credits of all contracts.
 *
 * An owner who cannot open the contract gets the record and the months but no amount: the figures are taken out here,
 * not on the page.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSlaView
{
    /** SQL: what is still owed for a month m. */
    const OWED = "GREATEST(0, m.credit_minor + COALESCE((SELECT SUM(IF(e.kind = 'settlement', -e.amount_minor, e.amount_minor)) FROM contract_sla_entries e WHERE e.month_id = m.id), 0))";
    /** SQL: what was received for a month m and not taken back. */
    const GOT = "COALESCE((SELECT SUM(CASE e.kind WHEN 'settlement' THEN e.amount_minor WHEN 'reversal' THEN -e.amount_minor ELSE 0 END) FROM contract_sla_entries e WHERE e.month_id = m.id), 0)";
    const SHOW = ['open', 'due', 'sent', 'refused', 'received', 'dropped', 'all'];
    const PAGE = 100;
    /** Recorded times on one page of a service. */
    const TIMES = 200;
    /** Rules hold these amounts and months those; an owner sees neither. */
    private const RULE_MONEY = ['fee_minor', 'fee_months', 'cap_month', 'cap_year', 'claim_days', 'tiers', 'currency', 'source_quote', 'source_locator'];
    private const MONTH_MONEY = ['full_minor', 'credit_minor', 'credit_pct', 'currency', 'claim', 'claim_due', 'claim_on', 'claim_ref', 'claim_reason'];

    /** All rules of some services: chain => rules, oldest first. A proposal is a service of its own. */
    private function chains(string $where, array $p): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT r.*, u.full_name AS owner_name, u.is_active AS owner_active, b.full_name AS backup_name, v.version_no FROM contract_sla_rules r
                  LEFT JOIN users u ON u.id = r.owner_id LEFT JOIN users b ON b.id = r.backup_id LEFT JOIN contract_versions v ON v.id = r.version_id WHERE $where ORDER BY r.chain_id, r.id", $p) as $r) {
            $out[(int)$r['chain_id']][] = $r;
        }
        return $out;
    }

    /** Months that are over and have not been judged, oldest first. $states: month => state. */
    private function waiting(array $rules, array $k, array $states): array
    {
        $out = [];
        foreach ($rules as $r) {
            if ($r['status'] === 'proposed') continue;
            $last = min(self::addMonth($this->thisMonth($r['zone']), -1), $r['last_month'] ?? '9999', self::ended($k, $r['zone']) ?? '9999');
            for ($m = $r['first_month']; $m <= $last; $m = self::addMonth($m, 1)) if (($states[$m] ?? 'open') === 'open') $out[$m] = $m;
        }
        ksort($out);
        return array_values($out);
    }

    /**
     * Has the vendor missed often enough to give a right, in months Legal has not looked at yet? [month, how many] or
     * null. Each month counts by the terms it was judged by, so new terms do not take away what was reached before.
     */
    private static function repeated(array $rules, array $states): ?array
    {
        $missed = array_keys($states, 'missed', true); rsort($missed);
        foreach ($missed as $m) {
            if ($m <= (string)$rules[0]['repeat_seen']) return null;
            $on = array_filter($rules, fn($r) => $r['status'] !== 'proposed' && $r['first_month'] <= $m && ($r['last_month'] === null || $r['last_month'] >= $m));
            $rule = end($on);
            if (!$rule || $rule['repeat_n'] === null) continue;
            $from = self::addMonth($m, 1 - (int)$rule['repeat_m']);
            $n = count(array_filter($missed, fn($x) => $x >= $from && $x <= $m));
            if ($n >= (int)$rule['repeat_n']) return [$m, $n];
        }
        return null;
    }

    private function states(int $chain): array
    {
        return array_column($this->db->fetchAll("SELECT month, state FROM contract_sla_months WHERE chain_id = :c", [':c' => $chain]), 'state', 'month');
    }

    /** One service for its page; null when it does not exist for the caller. */
    public function view(array $c, int $chain, int $timesPage = 1): ?array
    {
        $rules = $this->chains('r.chain_id = :c', [':c' => $chain])[$chain] ?? [];
        $k = $rules ? $this->contract((int)$rules[0]['contract_id']) : null;
        $as = $k ? $this->standing($c, $rules[0], $k) : '';
        if ($as === '' || $rules[0]['status'] === 'proposed') return null;
        $sees = ContractService::canView($c) && ContractPolicy::sees($this->db, $c, $k); $bare = !$sees;
        $enc = new Encryption(); $entries = [];
        foreach ($bare ? [] : $this->db->fetchAll("SELECT e.*, u.full_name AS by_name FROM contract_sla_entries e LEFT JOIN users u ON u.id = e.created_by WHERE e.chain_id = :c ORDER BY e.id", [':c' => $chain]) as $e) {
            $entries[(int)$e['month_id']][] = $e;
        }
        $months = [];
        foreach ($this->db->fetchAll("SELECT m.*, u.full_name AS closed_name FROM contract_sla_months m LEFT JOIN users u ON u.id = m.closed_by WHERE m.chain_id = :c ORDER BY m.month DESC", [':c' => $chain]) as $m) {
            $m['note'] = $m['note'] === null ? '' : (string)$enc->decrypt((string)$m['note']);
            $m['shown'] = $m['eligible_s'] === null ? null : ContractSlaMath::shown((int)$m['eligible_s'], (int)$m['down_s']);
            if ($bare) $m = array_diff_key($m, array_flip(self::MONTH_MONEY));
            else $m += ['entries' => $entries[(int)$m['id']] ?? [], 'owed' => $this->balance($m, $entries[(int)$m['id']] ?? [])];
            $months[] = $m;
        }
        $states = array_column($months, 'state', 'month'); $again = $bare ? null : self::repeated($rules, $states);
        $wait = $this->waiting($rules, $k, $states);
        $next = $wait ? $this->figures($this->ruleFor($chain, $wait[0]), $wait[0], $chain)['measure'] : null;
        // A rule that was moved before its start covers no month.
        $rules = array_values(array_filter($rules, fn($r) => $r['last_month'] === null || $r['last_month'] >= $r['first_month'] || $r === end($rules)));
        if ($bare) $rules = array_map(fn($r) => array_diff_key($r, array_flip(self::RULE_MONEY)), $rules);
        return ['chain' => $chain, 'as' => $as, 'contract' => $k, 'opens' => $sees, 'money' => !$bare, 'legal' => $as === 'work' && ContractService::isLegalSide($c),
                'rule' => end($rules), 'rules' => $rules, 'months' => $months, 'waiting' => $wait, 
                'next' => $next === null ? null : $next + ['shown' => ContractSlaMath::shown($next['eligible'], $next['down'])],
                'repeated' => $again, 'own_name' => empty($c['impersonated']),
                'times_pages' => max(1, (int)ceil($this->db->fetchOne("SELECT COUNT(*) n FROM contract_sla_times WHERE chain_id = :c", [':c' => $chain])['n'] / self::TIMES)),
                'times' => $this->db->fetchAll("SELECT t.*, u.full_name AS by_name FROM contract_sla_times t LEFT JOIN users u ON u.id = t.created_by WHERE t.chain_id = :c ORDER BY t.start_at DESC, t.id DESC LIMIT " . self::TIMES . ' OFFSET ' . (max(1, min(100000, $timesPage)) - 1) * self::TIMES, [':c' => $chain])];
    }

    /** The services of one contract for its page and the API: rules, months with amounts, what waits. */
    public function forContract(array $c, int $contractId): array
    {
        $k = $this->contract($contractId);
        if (!$k || !ContractService::enabled() || !ContractService::canView($c) || !ContractPolicy::sees($this->db, $c, $k)) return [];
        $months = [];
        foreach ($this->db->fetchAll("SELECT m.*, " . self::OWED . " AS owed, " . self::GOT . " AS received FROM contract_sla_months m JOIN contract_sla_rules r ON r.id = m.chain_id
                  WHERE r.contract_id = :c ORDER BY m.month DESC", [':c' => $contractId]) as $m) $months[(int)$m['chain_id']][] = $m;
        $out = [];
        foreach ($this->chains('r.contract_id = :c', [':c' => $contractId]) as $chain => $rules) {
            $ms = $months[$chain] ?? []; $states = array_column($ms, 'state', 'month');
            $out[] = ['chain' => $chain, 'rule' => end($rules), 'rules' => $rules, 'months' => $ms, 'waiting' => $this->waiting($rules, $k, $states), 'repeated' => self::repeated($rules, $states)];
        }
        return $out;
    }

    /** The uptime the contract's recorded terms give, when it is not the one of the rule. Null: nothing to point out. */
    public function otherTarget(array $c, int $contractId, int $target): ?string
    {
        $t = (new ContractTermsService($this->db))->resolve($c, $contractId, 'uptime');
        if ($t['state'] !== 'ok') return null;
        try { return ContractSlaMath::percent(rtrim(rtrim((string)$t['value']['value_num'], '0'), '.')) === $target ? null : rtrim(rtrim((string)$t['value']['value_num'], '0'), '.'); }
        catch (InvalidArgumentException $e) { return null; }
    }

    private static function creditSql(string $show): string
    {
        $some = '(m.credit_minor > 0 OR EXISTS (SELECT 1 FROM contract_sla_entries x WHERE x.month_id = m.id))';
        return "m.state = 'missed' AND $some" . match ($show) {
            'due', 'sent', 'refused' => " AND m.claim = '$show' AND " . self::OWED . ' > 0',
            'dropped' => " AND m.claim = 'dropped'",
            'received' => ' AND ' . self::GOT . ' > 0',
            'all' => '',
            default => " AND m.claim <> 'dropped' AND " . self::OWED . ' > 0',
        };
    }

    private const CREDIT_FROM = " FROM contract_sla_months m JOIN contract_sla_rules r ON r.id = m.rule_id JOIN contracts k ON k.id = r.contract_id
                  LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id WHERE k.inactive = 0 AND ";

    /**
     * Credits of all contracts the caller may open: rows, their number, and totals per currency over all pages (owed
     * and not given up, of that claimed, received). Currencies are never added together.
     */
    public function all(array $c, string $show = 'open', string $q = '', int $page = 1, int $size = self::PAGE): array
    {
        if (!ContractService::enabled() || !ContractService::canView($c)) return ['rows' => [], 'total' => 0, 'sums' => []];
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        $sums = $this->db->fetchAll("SELECT m.currency, SUM(IF(m.claim <> 'dropped', " . self::OWED . ", 0)) AS owed, SUM(IF(m.claim = 'sent', " . self::OWED . ", 0)) AS claimed, SUM(" . self::GOT . ") AS received"
                                    . self::CREDIT_FROM . "$vis AND " . self::creditSql('all') . " GROUP BY m.currency ORDER BY m.currency", $p);
        $more = '';
        if (($q = self::text($q, 100)) !== '') {
            $more = " AND (r.title LIKE :q1 OR k.title LIKE :q2 OR COALESCE(v.vendor_name, k.counterparty_name) LIKE :q3)";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . addcslashes($q, '\\%_') . '%';
        }
        $size = max(1, min(5000, $size)); $skip = (max(1, min(100000, $page)) - 1) * $size;
        $where = $vis . ' AND ' . self::creditSql($show) . $more;
        return ['rows' => $this->db->fetchAll("SELECT m.id, m.chain_id, m.month, m.eligible_s, m.down_s, m.target, m.credit_minor, m.currency, m.claim, m.claim_due, m.claim_on, m.claim_ref, r.title, k.id AS contract_id,
                       k.title AS contract_title, COALESCE(v.vendor_name, k.counterparty_name) AS party_name, " . self::OWED . " AS owed, " . self::GOT . " AS received"
                       . self::CREDIT_FROM . $where . " ORDER BY m.claim_due IS NULL, m.claim_due, m.month DESC, m.id LIMIT $size OFFSET $skip", $p),
                'total' => (int)$this->db->fetchOne("SELECT COUNT(*) n" . self::CREDIT_FROM . $where, $p)['n'], 'sums' => $sums];
    }
}
