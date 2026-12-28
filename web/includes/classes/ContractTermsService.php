<?php
/**
 * Effective terms: which agreement's term governs a contract on a given day.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A master agreement, its orders and later amendments can each state a different value for the same term (an
 * incident notice period, a deletion deadline). Each stated term is a row in contract_terms with its source passage;
 * how the agreements act on each other is a row in contract_relations (an amendment amends the master, optionally
 * for one order only, from a date). The parent link of a contract stays what it is: navigation, and the line of
 * agreements a term can come down from.
 *
 * Rules, in this order:
 *  - Only a confirmed term of a signed agreement counts (executed, expired or terminated): a draft has no effect.
 *  - A term applies to a contract when it is stated in that contract or one above it (the parent line), or in an
 *    agreement that amends or supersedes one of those (for all of them, or for this contract only), and the term
 *    and the relation are in effect on the day.
 *  - One term overrides another only for a recorded reason: its agreement amends or supersedes the other's (directly
 *    or through others), or, in the same agreement, it is narrower (stated for this contract only). Precedence is
 *    never taken from upload or entry order. Two terms left standing with different values are a conflict for a
 *    person to settle.
 *  - A person who cannot open one of the agreements involved never gets an answer that leaves it out. Legal,
 *    Procurement and administrators get "restricted" (ask Legal); anyone else gets "hidden": the term is left off
 *    entirely, so they cannot tell that a restricted agreement exists.
 */
require_once __DIR__ . '/ContractTerms/Records.php';
require_once __DIR__ . '/ContractTerms/Portfolio.php';

class ContractTermsService
{
    use ContractTermsRecords;
    use ContractTermsPortfolio;

    const KINDS = ['amends', 'supersedes', 'incorporates', 'renews', 'applies_to'];
    // Kinds through which the acting agreement's terms take precedence over the target's.
    const OVERRIDING = ['amends', 'supersedes'];
    const SIGNED = ['executed', 'expired', 'terminated'];
    const KEY_RE = '/^[a-z][a-z0-9_]{1,39}$/';
    const DATE_RE = '/^\d{4}-\d{2}-\d{2}$/';
    const DEPTH = 20;

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** The contract and every one above it through the parent link, nearest first (loop-safe). */
    public function lineage(int $contractId): array
    {
        $out = [];
        for ($at = $contractId, $i = 0; $at > 0 && !in_array($at, $out, true) && $i < self::DEPTH; $i++) {
            $out[] = $at;
            $at = (int)($this->db->fetchOne("SELECT parent_contract_id p FROM contracts WHERE id = :id", [':id' => $at])['p'] ?? 0);
        }
        return $out;
    }

    /** Is the parent line not complete: longer than the DEPTH agreements that lineage() reads, or running in a circle? */
    private function lineCut(array $lineage): bool
    {
        if (!$lineage) return false;
        return (int)($this->db->fetchOne("SELECT parent_contract_id p FROM contracts WHERE id = :id", [':id' => (int)end($lineage)])['p'] ?? 0) > 0;
    }

    /** Do agreements that reach this contract amend or supersede each other in a circle? Then none of them governs. */
    private static function circle(array $reach, array $rels, int $contractId): bool
    {
        foreach ($reach as $id) if (self::actsOn((int)$id, (int)$id, $rels, $contractId)) return true;
        return false;
    }

    /** Are more agreements stacked above this one than can be read? Then no term of it can be answered. */
    public function tooDeep(int $contractId): bool
    {
        return $this->lineCut($this->lineage($contractId));
    }

    /** Standing relations in effect on the day, of the given kinds. */
    private function relations(string $asOf, array $kinds): array
    {
        $p = [':d1' => $asOf, ':d2' => $asOf]; $ph = [];
        foreach (array_values($kinds) as $i => $k) { $ph[] = ":k$i"; $p[":k$i"] = $k; }
        $in = implode(',', $ph);
        return $this->db->fetchAll("SELECT r.source_contract_id s, r.target_contract_id t, r.scope_contract_id sc, r.kind
                  FROM contract_relations r JOIN contracts c ON c.id = r.source_contract_id
                 WHERE r.voided_at IS NULL AND r.kind IN ($in) AND c.status IN ('executed', 'expired', 'terminated')
                   AND (r.effective_from IS NULL OR r.effective_from <= :d1) AND (r.effective_to IS NULL OR r.effective_to >= :d2)", $p);
    }

    /** Agreements whose terms can reach $contractId on the day: its lineage plus what amends or supersedes it. */
    private function reaching(int $contractId, array $lineage, array $rels): array
    {
        $reach = array_fill_keys($lineage, true);
        // An amendment of an amendment reaches as well: repeat until nothing is added (each round adds at least one).
        do {
            $added = false;
            foreach ($rels as $r) {
                $s = (int)$r['s'];
                if (isset($reach[$s]) || !isset($reach[(int)$r['t']])) continue;
                if ($r['sc'] !== null && (int)$r['sc'] !== $contractId) continue;
                $reach[$s] = true; $added = true;
            }
        } while ($added);
        return array_keys($reach);
    }

    /** Does agreement $a act on agreement $b (directly or through others) by amending or superseding it? */
    private static function actsOn(int $a, int $b, array $rels, int $contractId): bool
    {
        $seen = []; $todo = [$a];
        while ($todo) {
            $x = array_pop($todo);
            if (isset($seen[$x])) continue;
            $seen[$x] = true;
            foreach ($rels as $r) {
                if ((int)$r['s'] !== $x || ($r['sc'] !== null && (int)$r['sc'] !== $contractId)) continue;
                if ((int)$r['t'] === $b) return true;
                $todo[] = (int)$r['t'];
            }
        }
        return false;
    }

    /**
     * The governing value of one term for a contract on a day, as seen by $ctx (null = system).
     * Returns ['state' => ok|conflict|restricted|none, 'value' => row|null, 'standing' => rows, 'overridden' => rows,
     *          'unconfirmed' => n, 'cut' => true when the parent line is too long to read (then never 'ok')]. Rows carry the term and its source agreement's id, title and status.
     */
    public function resolve(?array $ctx, int $contractId, string $key, ?string $asOf = null): array
    {
        $asOf = $asOf !== null && preg_match(self::DATE_RE, $asOf) ? $asOf : date('Y-m-d');
        $none = ['state' => 'none', 'value' => null, 'standing' => [], 'overridden' => [], 'unconfirmed' => 0, 'as_of' => $asOf];
        if (!preg_match(self::KEY_RE, $key) || $contractId <= 0) return $none;
        $lineage = $this->lineage($contractId);
        $rels = $this->relations($asOf, self::OVERRIDING);
        $reach = $this->reaching($contractId, $lineage, $rels);
        $in = implode(',', array_map('intval', $reach));
        $rows = $this->db->fetchAll("SELECT t.*, c.title AS source_title, c.status AS source_status, c.restricted, c.legal_owner_id
                  FROM contract_terms t JOIN contracts c ON c.id = t.contract_id
                 WHERE t.term_key = :k AND t.voided_at IS NULL AND t.contract_id IN ($in)
                   AND (t.scope_contract_id IS NULL OR t.scope_contract_id = :x)
                   AND (t.effective_from IS NULL OR t.effective_from <= :d1) AND (t.effective_to IS NULL OR t.effective_to >= :d2)
                 ORDER BY t.id", [':k' => $key, ':x' => $contractId, ':d1' => $asOf, ':d2' => $asOf]);
        $sees = fn(array $r): bool => ContractPolicy::sees($this->db, $ctx, ['id' => (int)$r['contract_id'], 'restricted' => (int)$r['restricted'], 'legal_owner_id' => $r['legal_owner_id']]);
        return $this->decide($ctx, $contractId, $rows, $rels, $this->lineCut($lineage) || self::circle($reach, $rels, $contractId), $sees, $asOf);
    }

    /**
     * The rules themselves, for one contract: $rows are the terms that reach it (by id), $rels the relations in effect, $cut whether
     * the line of agreements could not be read to its end, $sees whether the user may open the agreement a row comes from.
     */
    private function decide(?array $ctx, int $contractId, array $rows, array $rels, bool $cut, callable $sees, string $asOf): array
    {
        $out = ['state' => 'none', 'value' => null, 'standing' => [], 'overridden' => [], 'unconfirmed' => 0, 'as_of' => $asOf, 'cut' => $cut];
        $told = $ctx === null || self::toldRestricted($ctx);
        $cand = [];
        foreach ($rows as $r) {
            if (!in_array($r['source_status'], self::SIGNED, true)) continue;
            if ($r['status'] === 'confirmed') $cand[(int)$r['id']] = $r;
            // Somebody who is not told about a restricted agreement does not learn of its drafts either.
            elseif ($told || $sees($r)) $out['unconfirmed']++;
        }
        if (!$cand && !$cut) return $out;
        $open = array_filter($cand, $sees);
        if (count($open) < count($cand)) {
            // "Not confirmed yet" is only true for a reader when no confirmed term is open to them.
            if (!$told && $open) $out['unconfirmed'] = 0;
            return ['state' => $told ? 'restricted' : 'hidden'] + $out;
        }
        $over = [];
        foreach ($cand as $i => $a) {
            foreach ($cand as $j => $b) {
                if ($i === $j) continue;
                $sa = (int)$a['contract_id']; $sb = (int)$b['contract_id'];
                if ($sa !== $sb) {
                    $wins = self::actsOn($sa, $sb, $rels, $contractId);
                } else {
                    // Same agreement: the narrower statement, or the one that replaced the other.
                    $wins = ($a['scope_contract_id'] !== null && $b['scope_contract_id'] === null) || (int)$a['predecessor_id'] === $j;
                }
                if ($wins) $over[$j] = $a;
            }
        }
        $standing = array_values(array_diff_key($cand, $over));
        $out['standing'] = $standing;
        $out['overridden'] = array_values(array_intersect_key($cand, $over));
        $sig = array_unique(array_map(fn($r) => self::valueKey($r), $standing));
        // The line of agreements is not complete or runs in a circle: whatever was found may not be the whole answer.
        if ($cut) $out['state'] = 'conflict';
        elseif (count($sig) === 1) { $out['state'] = 'ok'; $out['value'] = $standing[0]; }
        else $out['state'] = 'conflict';
        return $out;
    }

    /** Who is told that a restricted agreement affects a term (the others do not learn it exists). */
    public static function toldRestricted(?array $c): bool
    {
        return $c !== null && empty($c['read_only']) && (!empty($c['legal']) || !empty($c['procurement']) || !empty($c['admin']));
    }

    /** What "the same value" means: the number (to 4 places), unit and text. */
    public static function valueKey(array $r): string
    {
        return ($r['value_num'] === null ? '' : number_format((float)$r['value_num'], 4, '.', '')) . '|' . mb_strtolower((string)$r['unit']) . '|' . mb_strtolower(trim((string)$r['value_text']));
    }

    /**
     * Low level, no access check: the contract page goes through addRelation(), which checks both agreements.
     * Record that agreement $source acts on $target (kind KINDS), optionally only for $scope, from/to dates.
     * Refuses a relation to itself and an amends/supersedes loop (A supersedes B supersedes A).
     */
    public function relate(array $ctx, int $source, int $target, string $kind, ?int $scope, ?string $from, ?string $to, string $note = ''): int
    {
        if (!in_array($kind, self::KINDS, true)) throw new InvalidArgumentException('contracts.err_rel_kind');
        if ($source <= 0 || $target <= 0 || $source === $target) throw new InvalidArgumentException('contracts.err_rel_self');
        foreach ([$from, $to] as $d) if ($d !== null && !preg_match(self::DATE_RE, $d)) throw new InvalidArgumentException('contracts.err_date');
        if ($from !== null && $to !== null && $to < $from) throw new InvalidArgumentException('contracts.err_rel_dates');
        if (in_array($kind, self::OVERRIDING, true)) {
            $all = $this->db->fetchAll("SELECT source_contract_id s, target_contract_id t, scope_contract_id sc FROM contract_relations
                                         WHERE voided_at IS NULL AND kind IN ('amends', 'supersedes')");
            $all = array_map(fn($r) => ['s' => $r['s'], 't' => $r['t'], 'sc' => null], $all);
            if (self::actsOn($target, $source, $all, 0)) throw new InvalidArgumentException('contracts.err_rel_loop');
        }
        $id = (int)$this->db->insert('contract_relations', ['source_contract_id' => $source, 'target_contract_id' => $target, 'kind' => $kind,
            'scope_contract_id' => $scope ?: null, 'effective_from' => $from, 'effective_to' => $to, 'note' => mb_substr($note, 0, 1000),
            'created_by' => (int)($ctx['uid'] ?? 0) ?: null, 'created_at' => gmdate('Y-m-d H:i:s')]);
        Auth::recordEvent((int)($ctx['uid'] ?? 0) ?: null, 'contract_relation_added', 'contracts', $source,
            ['new' => ['relation' => $id, 'kind' => $kind, 'target' => $target, 'scope' => $scope, 'from' => $from, 'to' => $to]]);
        return $id;
    }
}
