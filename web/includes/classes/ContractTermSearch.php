<?php
/**
 * ContractTermSearch - signed contracts by the value of one confirmed term ("who must tell us within 48 hours?").
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The value compared is the governing one, decided by ContractTermsService exactly as on the contract page: a master agreement
 * answers for the orders under it, and an amendment for what it amends. Every contract ends up in one of three lists, so that a
 * missing or doubtful record is never read as "nobody":
 *   match    the governing value meets the filters
 *   check    it may meet them, a person has to look: conflicting values, a restricted source, another currency, nobody named
 *   missing  no confirmed term is on record
 * A contract whose value is known and does not meet the filters is in none of them; it is only counted.
 */
class ContractTermSearch
{
    const LISTS = ['match', 'check', 'missing'];
    const OPS = ['any', 'max', 'min', 'is'];
    const WHO = ['', 'them', 'us', 'both'];
    const PAGE = 50;

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** Filters from the address line. 'err' names the text for a value that cannot be read; then nothing is searched. */
    public static function filters(array $in): array
    {
        $s = fn(string $k, int $max = 100): string => mb_substr(trim(is_string($in[$k] ?? null) ? $in[$k] : ''), 0, $max);
        $one = fn(string $k, array $of, string $else): string => in_array($s($k), $of, true) ? $s($k) : $else;
        $f = ['term' => $one('term', array_keys(ContractTermsService::$TERMS), ''), 'op' => $one('op', self::OPS, 'any'), 'value' => $s('value'), 'num' => null,
              'currency' => strtoupper($s('currency', 3)), 'who' => $one('who', self::WHO, ''), 'type' => $one('type', ContractService::TYPES, ''),
              'ended' => $s('ended') === '1', 'q' => $s('q'), 'list' => $one('list', self::LISTS, 'match'), 'err' => ''];
        $kind = ContractTermsService::$TERMS[$f['term']] ?? '';
        if ($kind !== 'money') $f['currency'] = '';
        elseif ($f['currency'] === '') $f['currency'] = 'USD';
        elseif (!preg_match('/^[A-Z]{3}$/', $f['currency'])) $f['err'] = 'contracts.err_currency';
        if ($kind === 'text') $f['op'] = 'any';
        elseif ($f['op'] === 'any') $f['value'] = '';
        elseif ($kind !== '') {
            // A comma before one or two digits, or a point before three, may mean either thing: refused, never guessed.
            $raw = str_replace(' ', '', $f['value']);
            if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $raw)) $raw = str_replace(',', '', $raw);
            if (preg_match('/^\d{1,15}(\.\d{1,4})?$/', $raw) && ($kind === 'percent' || !preg_match('/\.\d{3}$/', $raw))) $f['num'] = (float)$raw;
            else $f['err'] = 'contracts.ts_err_value';
        }
        return $f;
    }

    /**
     * Search. Returns ['counts' => [list => n], 'other' => n, 'rows' => the chosen list]. A row holds the contract (id, title, contract_type,
     * status, party), 'answer' (ContractTermsService::resolveMany) and 'why' (check: conflict, cut, restricted, currency, who).
     */
    public function run(array $c, array $f): array
    {
        $out = ['counts' => array_fill_keys(self::LISTS, 0), 'other' => 0, 'rows' => []];
        if ($f['term'] === '' || $f['err'] !== '') return $out;
        [$vis, $p] = ContractPolicy::scope($c, 'k');
        $w = $f['ended'] ? "k.status IN ('executed', 'expired', 'terminated')" : "k.status = 'executed'";
        if ($f['type'] !== '') { $w .= ' AND k.contract_type = :ty'; $p[':ty'] = $f['type']; }
        if ($f['q'] !== '') {
            $w .= ' AND (k.title LIKE :q1 OR k.counterparty_name LIKE :q2 OR v.vendor_name LIKE :q3)';
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . addcslashes($f['q'], '\\%_') . '%';
        }
        $rows = $this->db->fetchAll("SELECT k.id, k.title, k.contract_type, k.status, k.restricted, k.legal_owner_id, COALESCE(NULLIF(v.vendor_name, ''), k.counterparty_name) AS party
                  FROM contracts k LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id WHERE $vis AND $w ORDER BY k.title, k.id", $p);
        // Opened through temporary read access only: answered as for a reader, whatever the role, as on the contract page.
        $role = ContractPolicy::roleCan($c, 'view'); $ids = [[], []];
        foreach ($rows as $r) $ids[(!$role || !empty($r['restricted'])) && ContractPolicy::readOnly($this->db, $c, $r) ? 1 : 0][] = (int)$r['id'];
        $terms = new ContractTermsService($this->db);
        $answers = $terms->resolveMany($c, $ids[0], $f['term']) + $terms->resolveMany(ContractPolicy::readerCtx($c), $ids[1], $f['term']);
        foreach ($rows as $r) {
            $r['answer'] = $answers[(int)$r['id']];
            [$list, $r['why']] = self::sort($r['answer'], $f);
            if ($list === '') { $out['other']++; continue; }
            $out['counts'][$list]++;
            if ($list === $f['list']) $out['rows'][] = $r;
        }
        if ($f['list'] === 'match' && ContractTermsService::$TERMS[$f['term']] !== 'text') {
            // Lowest value first; amounts by currency, which are never compared with each other. The titles keep their order.
            usort($out['rows'], fn($a, $b) => [$a['answer']['value']['unit'], (float)$a['answer']['value']['value_num']] <=> [$b['answer']['value']['unit'], (float)$b['answer']['value']['value_num']]);
        }
        return $out;
    }

    /** Which list an answer belongs to ('' = none: it is known and does not meet the filters), and why it needs a look. */
    private static function sort(array $a, array $f): array
    {
        // "hidden": something this user may not know about affects the term. For them it is not on record.
        if ($a['state'] === 'hidden') return ['missing', ''];
        // Said whatever the filters are: a list that changed with the figure typed would give the restricted value away.
        if ($a['state'] === 'restricted') return ['check', 'restricted'];
        if (!empty($a['cut'])) return ['check', 'cut'];
        if ($a['state'] === 'none') return ['missing', ''];
        $met = array_map(fn($r) => self::meets($r, $f), $a['standing']);
        $no = count(array_keys($met, 'no', true));
        if ($no === count($met)) return ['', ''];
        if ($a['state'] === 'conflict') return ['check', 'conflict'];
        if (array_unique($met) === ['yes']) return ['match', ''];
        // The same value stated twice, for different parties
        if ($no) return ['check', 'conflict'];
        return ['check', (string)current(array_diff($met, ['yes']))];
    }

    /** Does one stated term meet the filters: 'yes', 'no', or why that cannot be said ('currency', 'who'). */
    private static function meets(array $r, array $f): string
    {
        $who = (string)$r['responsible']; $maybe = '';
        if ($f['who'] !== '') {
            if ($who === '') $maybe = 'who';
            elseif ($who !== $f['who'] && ($who !== 'both' || $f['who'] === 'both')) return 'no';
        }
        if (ContractTermsService::$TERMS[$f['term']] === 'text') {
            return $f['value'] !== '' && mb_stripos((string)$r['value_text'], $f['value']) === false ? 'no' : ($maybe ?: 'yes');
        }
        if ($f['op'] === 'any') return $maybe ?: 'yes';
        if ($f['currency'] !== '' && strcasecmp((string)$r['unit'], $f['currency']) !== 0) return 'currency';
        $n = round((float)$r['value_num'], 4);
        $ok = match ($f['op']) { 'max' => $n <= $f['num'], 'min' => $n >= $f['num'], 'is' => abs($n - $f['num']) < 0.00005 };
        return $ok ? ($maybe ?: 'yes') : 'no';
    }

    /** A value as text, the same as on the contract page. */
    public static function show(array $r): string
    {
        if ($r['value_num'] === null) return (string)$r['value_text'];
        $n = rtrim(rtrim(number_format((float)$r['value_num'], 4, '.', ','), '0'), '.');
        $u = (string)$r['unit'];
        return (in_array($u, ['hours', 'days', 'percent'], true) ? t('contracts.tm_u_' . $u, $n) : $n . ' ' . $u) . ((string)$r['value_text'] !== '' ? ' (' . $r['value_text'] . ')' : '');
    }
}
