<?php
/**
 * ContractTermsService: recording terms and relations (legal side), and what the contract page reads.
 * Every change is written to the contract's activity log and the audit log; nothing is deleted, only voided.
 */
trait ContractTermsRecords
{
    // The terms that can be recorded, each with its unit ('money' takes the contract's currency).
    public static array $TERMS = [
        'incident_notice' => 'hours', 'breach_notice' => 'hours', 'data_deletion' => 'days', 'notice_period' => 'days',
        'payment_terms' => 'days', 'liability_cap' => 'money', 'cyber_insurance' => 'money', 'uptime' => 'percent',
        'audit_rights' => 'text', 'governing_law' => 'text',
    ];
    const RESPONSIBLE = ['', 'us', 'them', 'both'];
    const REASON_MIN = 10;
    private ?ContractService $termsSvc = null;

    private function svc(): ContractService
    {
        return $this->termsSvc ??= new ContractService($this->db);
    }

    private static function legal(array $c): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
    }

    /** The contract, when $c may open it; otherwise not found (never says it exists). */
    private function openable(array $c, int $contractId): array
    {
        $k = $contractId > 0 ? $this->db->fetchOne("SELECT id, title, status, restricted, legal_owner_id, parent_contract_id, currency FROM contracts WHERE id = :id",
                                                    [':id' => $contractId]) : null;
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        return $k;
    }

    private static function date(?string $d): ?string
    {
        $d = trim((string)$d);
        if ($d === '') return null;
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        if (!$dt || $dt->format('Y-m-d') !== $d) throw new InvalidArgumentException('contracts.err_date');
        return $d;
    }

    /** Is $scope this contract or one under it (so a term stated here may be narrowed to it)? */
    private function under(int $scope, int $contractId): bool
    {
        return in_array($contractId, $this->lineage($scope), true);
    }

    /** Record a term stated in $contractId (proposed until a legal user confirms it). */
    public function addTerm(array $c, int $contractId, array $in): int
    {
        self::legal($c);
        $k = $this->openable($c, $contractId);
        $key = (string)($in['term_key'] ?? '');
        if (!isset(self::$TERMS[$key])) throw new InvalidArgumentException('contracts.err_term_key');
        $unit = self::$TERMS[$key] === 'money' ? (string)($k['currency'] ?: 'USD') : self::$TERMS[$key];
        $num = null; $text = mb_substr(trim((string)($in['value_text'] ?? '')), 0, 500);
        if (self::$TERMS[$key] !== 'text') {
            $raw = str_replace([',', ' '], '', trim((string)($in['value_num'] ?? '')));
            if ($raw === '' || !is_numeric($raw) || (float)$raw < 0 || (float)$raw > 1e15) throw new InvalidArgumentException('contracts.err_term_value');
            if (self::$TERMS[$key] === 'percent' && (float)$raw > 100) throw new InvalidArgumentException('contracts.err_term_value');
            $num = round((float)$raw, 4);
        } elseif ($text === '') {
            throw new InvalidArgumentException('contracts.err_term_value');
        }
        $resp = (string)($in['responsible'] ?? '');
        if (!in_array($resp, self::RESPONSIBLE, true)) throw new InvalidArgumentException('contracts.err_generic');
        $scope = (int)($in['scope_contract_id'] ?? 0);
        if ($scope && ($scope === $contractId || !$this->under($scope, $contractId))) throw new InvalidArgumentException('contracts.err_term_scope');
        if ($scope) $this->openable($c, $scope);
        $from = self::date($in['effective_from'] ?? null); $to = self::date($in['effective_to'] ?? null);
        if ($from && $to && $to < $from) throw new InvalidArgumentException('contracts.err_rel_dates');
        $vid = (int)($in['version_id'] ?? 0); $sha = null;
        if ($vid) {
            $v = $this->db->fetchOne("SELECT id, sha256 FROM contract_versions WHERE id = :v AND contract_id = :c", [':v' => $vid, ':c' => $contractId]);
            if (!$v) throw new InvalidArgumentException('contracts.err_not_found');
            $sha = preg_match('/^[a-f0-9]{64}$/', (string)$v['sha256']) ? (string)$v['sha256'] : null;
        }
        $quote = mb_substr(trim((string)($in['source_quote'] ?? '')), 0, 2000);
        $loc = mb_substr(trim((string)($in['source_locator'] ?? '')), 0, 120);
        if ($quote === '' || $loc === '') throw new InvalidArgumentException('contracts.err_term_source');
        $pred = (int)($in['predecessor_id'] ?? 0);
        if ($pred && !$this->db->fetchOne("SELECT id FROM contract_terms WHERE id = :p AND contract_id = :c AND term_key = :k", [':p' => $pred, ':c' => $contractId, ':k' => $key])) {
            throw new InvalidArgumentException('contracts.err_not_found');
        }
        $row = ['contract_id' => $contractId, 'term_key' => $key, 'value_num' => $num, 'value_text' => $text, 'unit' => $unit, 'responsible' => $resp,
                'scope_contract_id' => $scope ?: null, 'effective_from' => $from, 'effective_to' => $to, 'version_id' => $vid ?: null, 'source_sha256' => $sha,
                'source_locator' => $loc, 'source_quote' => $quote, 'method' => 'manual', 'predecessor_id' => $pred ?: null, 'status' => 'proposed',
                'created_by' => (int)($c['uid'] ?? 0) ?: null, 'created_at' => gmdate('Y-m-d H:i:s')];
        $this->db->beginFresh('contracts', $contractId);
        try {
            $id = (int)$this->db->insert('contract_terms', $row);
            $this->svc()->logEvent($contractId, $c, 'term_added', ['term' => $id, 'key' => $key, 'value' => $num ?? $text, 'unit' => $unit, 'scope' => $scope ?: null,
                                                                   'from' => $from, 'to' => $to, 'locator' => $loc, 'version' => $vid ?: null]);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
        Auth::recordEvent((int)($c['uid'] ?? 0) ?: null, 'contract_term_added', 'contracts', $contractId, ['new' => ['term' => $id, 'key' => $key, 'unit' => $unit]]);
        return $id;
    }

    /** Confirm a proposed term: from now on it can govern. */
    public function confirmTerm(array $c, int $contractId, int $termId): void
    {
        self::legal($c);
        $this->openable($c, $contractId);
        $n = $this->db->update('contract_terms', ['status' => 'confirmed', 'confirmed_by' => (int)($c['uid'] ?? 0) ?: null, 'confirmed_at' => gmdate('Y-m-d H:i:s')],
                               "id = :id AND contract_id = :c AND status = 'proposed' AND voided_at IS NULL", [':id' => $termId, ':c' => $contractId]);
        if ($n !== 1) throw new InvalidArgumentException('contracts.err_not_found');
        $this->svc()->logEvent($contractId, $c, 'term_confirmed', ['term' => $termId]);
        Auth::recordEvent((int)($c['uid'] ?? 0) ?: null, 'contract_term_confirmed', 'contracts', $contractId, ['new' => ['term' => $termId]]);
    }

    /** Void a term or a relation with a reason; the row stays on record. $what is 'term' or 'relation'. */
    public function void(array $c, int $contractId, string $what, int $id, string $reason): void
    {
        self::legal($c);
        $this->openable($c, $contractId);
        $reason = mb_substr(trim($reason), 0, 500);
        if (mb_strlen($reason) < self::REASON_MIN) throw new InvalidArgumentException('contracts.err_void_reason');
        $set = ['voided_at' => gmdate('Y-m-d H:i:s'), 'voided_by' => (int)($c['uid'] ?? 0) ?: null, 'void_reason' => $reason];
        $n = $what === 'term'
            ? $this->db->update('contract_terms', $set, 'id = :id AND contract_id = :c AND voided_at IS NULL', [':id' => $id, ':c' => $contractId])
            : ($what === 'relation'
                ? $this->db->update('contract_relations', $set, 'id = :id AND (source_contract_id = :c OR target_contract_id = :c2) AND voided_at IS NULL',
                                    [':id' => $id, ':c' => $contractId, ':c2' => $contractId])
                : 0);
        if ($n !== 1) throw new InvalidArgumentException('contracts.err_not_found');
        $this->svc()->logEvent($contractId, $c, $what . '_voided', [$what => $id, 'reason' => $reason]);
        Auth::recordEvent((int)($c['uid'] ?? 0) ?: null, 'contract_' . $what . '_voided', 'contracts', $contractId, ['new' => [$what => $id, 'reason' => $reason]]);
    }

    /** Record a relation from the contract page: both agreements must be ones $c may open. */
    public function addRelation(array $c, int $contractId, array $in): int
    {
        self::legal($c);
        $this->openable($c, $contractId);
        $target = (int)($in['target_contract_id'] ?? 0);
        $this->openable($c, $target);
        $scope = (int)($in['scope_contract_id'] ?? 0);
        if ($scope) {
            $this->openable($c, $scope);
            if ($scope !== $target && !$this->under($scope, $target)) throw new InvalidArgumentException('contracts.err_term_scope');
        }
        $id = $this->relate($c, $contractId, $target, (string)($in['kind'] ?? ''), $scope ?: null,
                            self::date($in['effective_from'] ?? null), self::date($in['effective_to'] ?? null), (string)($in['note'] ?? ''));
        $this->svc()->logEvent($contractId, $c, 'relation_added', ['relation' => $id, 'kind' => (string)$in['kind'], 'target' => $target, 'scope' => $scope ?: null]);
        return $id;
    }

    /** Terms stated in this contract (all states), newest first, with who entered and confirmed them. */
    public function stated(int $contractId): array
    {
        return $this->db->fetchAll("SELECT t.*, u.full_name AS created_name, cu.full_name AS confirmed_name, v.version_no
                  FROM contract_terms t LEFT JOIN users u ON u.id = t.created_by LEFT JOIN users cu ON cu.id = t.confirmed_by
                  LEFT JOIN contract_versions v ON v.id = t.version_id WHERE t.contract_id = :c ORDER BY t.voided_at IS NOT NULL, t.term_key, t.id DESC",
            [':c' => $contractId]);
    }

    /**
     * Relations this contract is part of, as $c sees them. A relation with an agreement $c may not open is shown
     * without naming it ('hidden' = true) to Legal, Procurement and administrators, and left out for anyone else.
     */
    public function relationsOf(?array $c, int $contractId): array
    {
        $rows = $this->db->fetchAll("SELECT r.*, s.title s_title, s.restricted s_r, s.legal_owner_id s_o, t.title t_title, t.restricted t_r, t.legal_owner_id t_o,
                                            sc.title sc_title, sc.restricted sc_r, sc.legal_owner_id sc_o
                  FROM contract_relations r JOIN contracts s ON s.id = r.source_contract_id JOIN contracts t ON t.id = r.target_contract_id
                  LEFT JOIN contracts sc ON sc.id = r.scope_contract_id
                 WHERE r.source_contract_id = :a OR r.target_contract_id = :b ORDER BY r.voided_at IS NOT NULL, r.id DESC", [':a' => $contractId, ':b' => $contractId]);
        foreach ($rows as &$r) {
            $other = (int)$r['source_contract_id'] === $contractId ? 't' : 's';
            $r['direction'] = $other === 't' ? 'acts_on' : 'acted_on_by';
            $r['other_id'] = (int)$r[$other === 't' ? 'target_contract_id' : 'source_contract_id'];
            $r['other_title'] = $r[$other . '_title'];
            $r['hidden'] = !ContractPolicy::sees($this->db, $c, ['id' => $r['other_id'], 'restricted' => (int)$r[$other . '_r'], 'legal_owner_id' => $r[$other . '_o']]);
            if ($r['hidden']) $r['other_title'] = null;
            if ($r['hidden'] && !self::toldRestricted($c)) { $r = null; continue; }
            if ($r['scope_contract_id'] !== null && !ContractPolicy::sees($this->db, $c, ['id' => (int)$r['scope_contract_id'], 'restricted' => (int)$r['sc_r'], 'legal_owner_id' => $r['sc_o']])) {
                $r['sc_title'] = null;
            }
        }
        unset($r);
        return array_values(array_filter($rows));
    }

    /** Contracts under $contractId (children, their children...), loop-safe. */
    public function below(int $contractId): array
    {
        $out = []; $frontier = [$contractId];
        for ($d = 0; $frontier && $d < self::DEPTH; $d++) {
            $in = implode(',', array_map('intval', $frontier));
            $frontier = array_values(array_diff(array_map('intval', array_column($this->db->fetchAll("SELECT id FROM contracts WHERE parent_contract_id IN ($in)"), 'id')),
                                                $out, [$contractId]));
            $out = array_merge($out, $frontier);
        }
        return $out;
    }

    /**
     * The agreements of this contract's family that $c may open, other than itself: everything under the topmost
     * agreement of its parent line. [id => row with title, contract_type, status, parent_contract_id], by title.
     */
    public function family(?array $c, int $contractId): array
    {
        $line = $this->lineage($contractId);
        $root = (int)end($line);
        $ids = array_values(array_diff(array_merge([$root], $this->below($root)), [$contractId]));
        if (!$ids) return [];
        [$vis, $vp] = ContractPolicy::scope($c, 'c');
        $rows = $this->db->fetchAll("SELECT c.id, c.title, c.contract_type, c.status, c.parent_contract_id FROM contracts c
                 WHERE c.id IN (" . implode(',', array_map('intval', $ids)) . ") AND $vis ORDER BY c.title", $vp);
        return array_column($rows, null, 'id');
    }

    /** The answer for every term that has a statement reaching this contract, on the day. */
    public function panel(?array $c, int $contractId, ?string $asOf = null): array
    {
        $keys = [];
        $asOf = $asOf !== null && preg_match(self::DATE_RE, $asOf) ? $asOf : date('Y-m-d');
        $reach = $this->reaching($contractId, $this->lineage($contractId), $this->relations($asOf, self::OVERRIDING));
        $in = implode(',', array_map('intval', $reach));
        foreach ($this->db->fetchAll("SELECT DISTINCT term_key FROM contract_terms WHERE voided_at IS NULL AND contract_id IN ($in)
                                        AND (scope_contract_id IS NULL OR scope_contract_id = :x) ORDER BY term_key", [':x' => $contractId]) as $r) {
            $res = $this->resolve($c, $contractId, $r['term_key'], $asOf);
            if ($c !== null && !self::toldRestricted($c)) {
                // Somebody who is not told about restricted agreements sees what they would see if there were none.
                if (!$res['unconfirmed'] && in_array($res['state'], ['hidden', 'none'], true)) continue;
                if ($res['state'] === 'hidden') $res['state'] = 'none';
            }
            $keys[$r['term_key']] = $res;
        }
        return $keys;
    }
}
