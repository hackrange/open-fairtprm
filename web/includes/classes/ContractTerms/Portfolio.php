<?php
/**
 * ContractTermsService: one term for many contracts at once, by the same rules as for a single one (decide()).
 * Everything is read in a few queries, whatever the number of contracts.
 */
trait ContractTermsPortfolio
{
    /** [contract id => the answer of resolve() for it] for the given contracts, on a day. */
    public function resolveMany(?array $ctx, array $contractIds, string $key, ?string $asOf = null): array
    {
        $asOf = $asOf !== null && preg_match(self::DATE_RE, $asOf) ? $asOf : date('Y-m-d');
        if (!$contractIds || !preg_match(self::KEY_RE, $key)) return [];
        $parent = [];
        foreach ($this->db->fetchAll("SELECT id, parent_contract_id p FROM contracts WHERE parent_contract_id IS NOT NULL") as $r) $parent[(int)$r['id']] = (int)$r['p'];
        $stated = [];
        $sql = "SELECT t.*, c.title AS source_title, c.status AS source_status, c.restricted, c.legal_owner_id, c.inactive, c.requested_by
                  FROM contract_terms t JOIN contracts c ON c.id = t.contract_id
                 WHERE t.term_key = :k AND t.voided_at IS NULL
                   AND (t.effective_from IS NULL OR t.effective_from <= :d1) AND (t.effective_to IS NULL OR t.effective_to >= :d2)";
        foreach ($this->db->fetchAll($sql, [':k' => $key, ':d1' => $asOf, ':d2' => $asOf]) as $r) $stated[(int)$r['contract_id']][] = $r;
        [$group, $relsOf] = self::connected($this->relations($asOf, self::OVERRIDING));
        $open = [];
        $sees = function (array $r) use ($ctx, &$open): bool {
            return $open[(int)$r['contract_id']] ??= ContractPolicy::sees($this->db, $ctx, ['id' => (int)$r['contract_id'], 'restricted' => (int)$r['restricted'],
                'legal_owner_id' => $r['legal_owner_id'], 'inactive' => (int)$r['inactive'], 'requested_by' => $r['requested_by']]);
        };
        $out = [];
        foreach ($contractIds as $id) {
            $id = (int)$id; $line = [];
            for ($at = $id, $i = 0; $at > 0 && !in_array($at, $line, true) && $i < self::DEPTH; $i++) { $line[] = $at; $at = $parent[$at] ?? 0; }
            $cut = ($parent[(int)end($line)] ?? 0) > 0;
            // Only relations connected to this line of agreements can matter to it: usually none.
            $rels = [];
            foreach ($line as $a) if (isset($group[$a])) $rels[$group[$a]] = $relsOf[$group[$a]];
            $rels = $rels ? array_merge(...array_values($rels)) : [];
            $reach = $rels ? $this->reaching($id, $line, $rels) : $line;
            $rows = [];
            foreach ($reach as $a) foreach ($stated[$a] ?? [] as $r) {
                if ($r['scope_contract_id'] === null || (int)$r['scope_contract_id'] === $id) $rows[(int)$r['id']] = $r;
            }
            ksort($rows);
            $out[$id] = $this->decide($ctx, $id, $rows, $rels, $cut || ($rels && self::circle($reach, $rels, $id)), $sees, $asOf);
        }
        return $out;
    }

    /** Relations in groups that hang together: [agreement id => group, group => its relations]. */
    private static function connected(array $rels): array
    {
        $up = [];
        $top = function (int $x) use (&$up): int { while (($up[$x] ??= $x) !== $x) $x = $up[$x] = $up[$up[$x]]; return $x; };
        foreach ($rels as $r) $up[$top((int)$r['s'])] = $top((int)$r['t']);
        $group = $of = [];
        foreach (array_keys($up) as $x) $group[$x] = $top($x);
        foreach ($rels as $r) $of[$group[(int)$r['s']]][] = $r;
        return [$group, $of];
    }
}
