<?php
/**
 * FairScenario: one way a vendor's service can cost us money: how often it happens and what one event costs.
 *
 * normalize() turns the fields of a form, a CSV row or a stored replay into one definition; every channel uses it.
 * compile() puts one or more definitions into the set the simulation runs. Neither knows a default rate, a vendor tier,
 * a cap or an insurance: a rate nobody gave stays unknown, and rules belong to the views on top of a finished run.
 * Money is in cents. A gamma distribution is held as shape and rate; people enter an average and a spread.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairScenario
{
    public const SCHEMA = 'fair-scenario/1';
    /** More than this many events a year is a running cost, not a scenario. */
    public const MAX_RATE = 1000.0;
    /** A hundred billion dollars for one part of the bill: sums of a year stay whole numbers. */
    public const MAX_CENTS = 1e13;
    private const MAX_ROWS = 50;
    private const LINE_KINDS = ['fixed', 'range', 'records', 'outage'];

    /** @var array<int,array{0:string,1:string}> field and reason of everything that cannot be used */
    private array $errors = [];

    /** @return array{definition:?array,errors:array} */
    public static function normalize(array $in): array
    {
        $s = new self();
        // One shape for every channel: plain values without the spaces around them, and lists of rows of such values
        $plain = fn(array $row): array => array_map(fn($v) => is_string($v) ? trim($v) : $v, array_filter($row, 'is_scalar'));
        $rows = array_map(fn($k) => array_map($plain, array_filter(is_array($in[$k] ?? null) ? $in[$k] : [], 'is_array')), ['lines' => 'lines', 'effects' => 'effects']);
        $in = $rows + $plain($in);
        foreach ($rows as $k => $list) if (count($list) > self::MAX_ROWS) return ['definition' => null, 'errors' => [[$k, 'too_many']]];
        $text = fn(string $k, int $max = 120): string => mb_substr(trim(preg_replace('/\s+/u', ' ', is_scalar($in[$k] ?? '') ? (string)($in[$k] ?? '') : '') ?? ''), 0, $max);
        $d = ['schema' => self::SCHEMA, 'currency' => 'USD', 'name' => $text('name'), 'service' => $text('service'), 'process' => $text('process'),
            'cause' => mb_strtolower($text('cause')), 'horizon' => 1.0];
        foreach (['name', 'service', 'process'] as $k) if ($d[$k] === '') $s->errors[] = [$k, 'required'];
        $d['rate'] = $s->rate($in);
        $d['lines'] = $s->lines(is_array($in['lines'] ?? null) ? $in['lines'] : []);
        return ['definition' => $s->errors ? null : $d, 'errors' => $s->errors];
    }

    private function given(array $in, string $k): bool
    {
        return is_scalar($in[$k] ?? null) && trim((string)$in[$k]) !== '';
    }

    /** A plain number within its limits; null when nothing was entered. "3 per month" is refused, not guessed. */
    private function number(array $in, string $k, float $min, float $max, bool $required = false): ?float
    {
        if (!$this->given($in, $k)) {
            if ($required) $this->errors[] = [$k, 'required'];
            return null;
        }
        $v = str_replace(',', '', trim((string)$in[$k]));
        if (!is_numeric($v) || !is_finite((float)$v)) { $this->errors[] = [$k, 'not_a_number']; return null; }
        if ((float)$v < $min || (float)$v > $max) { $this->errors[] = [$k, 'out_of_range']; return null; }
        return (float)$v;
    }

    private function cents(array $in, string $k, bool $required = true): ?int
    {
        if (!$this->given($in, $k)) { if ($required) $this->errors[] = [$k, 'required']; return null; }
        $v = FairCalculator::plainAmount((string)$in[$k]);
        if ($v === null) { $this->errors[] = [$k, 'not_an_amount']; return null; }
        if ($v * 100 > self::MAX_CENTS) { $this->errors[] = [$k, 'out_of_range']; return null; }
        return (int)round($v * 100);
    }

    /** Average and spread as a gamma distribution; without a spread the one number. */
    private function rateOf(array $in, string $k, bool $needSpread = false): ?array
    {
        $m = $this->number($in, $k, 0.0, self::MAX_RATE, true); $sd = $this->number($in, $k . '_sd', 0.0, self::MAX_RATE, $needSpread);
        if ($m === null) return null;
        if (!$sd) return $needSpread && $sd !== null ? $this->bad($k . '_sd', 'out_of_range') : ['kind' => 'fixed', 'value' => $m];
        if ($m <= 0.0) return $this->bad($k, 'out_of_range');
        // A spread beside which the average is nothing would put millions of events in one year; a tiny one is no spread
        if ($sd < $m / 1000 || $sd ** 2 / $m > self::MAX_RATE) return $this->bad($k . '_sd', 'out_of_range');
        return ['kind' => 'gamma', 'shape' => ($m / $sd) ** 2, 'rate' => $m / $sd ** 2];
    }

    private function bad(string $k, string $why): null { $this->errors[] = [$k, $why]; return null; }

    /** A chance between 0 and 1; with a spread it is a beta distribution, drawn once a year for all its events. */
    private function chanceOf(array $in, string $k): ?array
    {
        $m = $this->number($in, $k, 0.0, 1.0, true); $sd = $this->number($in, $k . '_sd', 0.0, 0.5);
        if ($m === null) return null;
        if (!$sd) return ['kind' => 'fixed', 'value' => $m];
        $v = $m * (1 - $m) / $sd ** 2 - 1;
        if ($m <= 0.0 || $m >= 1.0 || $v <= 0 || $v > 1e8) return $this->bad($k . '_sd', 'out_of_range');
        return ['kind' => 'beta', 'a' => $m * $v, 'b' => (1 - $m) * $v];
    }

    /**
     * How often. One route only: 'direct' counts events that cost us money; 'opportunity' counts tries and needs the
     * chance that one costs us money. A direct rate has that chance in it already, so both together are refused.
     */
    private function rate(array $in): array
    {
        $route = (string)($in['route'] ?? ''); $basis = mb_substr(trim((string)($in['rate_basis'] ?? '')), 0, 500);
        if ($route === 'unknown') return ['state' => 'unknown'];
        if (!in_array($route, ['direct', 'opportunity'], true)) { $this->errors[] = ['route', 'required']; return ['state' => 'unknown']; }
        if ($route === 'direct' && $this->given($in, 'loss_probability')) $this->errors[] = ['loss_probability', 'two_routes'];
        if ($basis === '') $this->errors[] = ['rate_basis', 'required'];
        $r = ['state' => 'known', 'route' => $route, 'basis' => $basis];
        if (($in['rate_kind'] ?? 'plain') === 'evidence') {
            $weak = $this->rateOf($in, 'weak_rate', true); $good = $this->rateOf($in, 'good_rate', true); $prior = $this->number($in, 'weak_prior', 0.0, 1.0, true);
            $r += ['kind' => 'evidence', 'prior' => $prior, 'weak' => $weak, 'good' => $good, 'effects' => $this->effects(is_array($in['effects'] ?? null) ? $in['effects'] : [])];
        } else {
            $r += $this->rateOf($in, 'rate') ?? [];
            $k = $this->number($in, 'incidents', 0, 1e6); $years = $this->number($in, 'service_years', 0.001, 1e6);
            if (($k !== null) !== ($years !== null) || ($k !== null && floor($k) !== $k)) $this->errors[] = [$k === null ? 'incidents' : 'service_years', 'incidents_need_years'];
            elseif ($k !== null && ($r['kind'] ?? '') !== 'gamma') $this->errors[] = ['rate_sd', 'incidents_need_spread'];
            elseif ($k !== null) { // observed events over fully watched service-years
                $r['shape'] += $k; $r['rate'] += $years; $r['observed'] = ['incidents' => (int)$k, 'years' => $years];
                if ($r['shape'] / $r['rate'] > self::MAX_RATE) $this->errors[] = ['incidents', 'out_of_range'];
            }
        }
        if ($route === 'opportunity') $r['chance'] = $this->chanceOf($in, 'loss_probability');
        return $r;
    }

    /** What a finding says about weak controls: how much likelier it is with weak ones than with good ones. */
    private function effects(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row) || trim(implode('', array_filter($row, 'is_scalar'))) === '' || !$this->given($row, 'ratio')) continue;
            $ratio = $this->number($row, 'ratio', 0.001, 1000.0);
            $e = ['control' => (string)($row['control'] ?? ''), 'family' => (string)($row['family'] ?? ''), 'finding' => (string)($row['finding'] ?? '')];
            if (!isset(FairClaims::CONTROLS[$e['control']]) || !in_array($e['family'], FairClaims::FAMILIES, true) || !in_array($e['finding'], ['weak', 'good'], true)) { $this->errors[] = ['effects', 'required']; continue; }
            $key = implode('|', $e);
            if (isset($out[$key])) $this->errors[] = ['effects', 'twice'];
            if ($ratio !== null) $out[$key] = $e + ['ratio' => $ratio];
        }
        ksort($out);
        return array_values($out);
    }

    /** What one event costs: the parts of the bill, each with its own id. A reaction is a part that only sometimes follows. */
    private function lines(array $rows): array
    {
        $out = []; $reactions = [];
        foreach ($rows as $row) {
            if (!$this->given($row, 'id') && !$this->given($row, 'label')) { // an empty row of the form, or a cost without a name
                if (array_filter(array_diff_key($row, ['kind' => 1, 'records_are' => 1]), fn($v) => (string)$v !== '')) $this->errors[] = ['label', 'required'];
                continue;
            }
            $id = mb_strtolower(mb_substr(trim((string)($row['id'] ?? '') ?: (string)$row['label']), 0, 80)); $n = count($this->errors);
            $kind = (string)($row['kind'] ?? '');
            $line = ['id' => $id, 'label' => mb_substr(trim((string)($row['label'] ?? '')) ?: $id, 0, 120)];
            if ($kind === 'unknown') $line['amount'] = ['state' => 'unknown'];
            elseif (in_array($kind, self::LINE_KINDS, true)) $line['amount'] = ['state' => 'known'] + ($this->$kind($row) ?? []);
            else $this->errors[] = ['kind', 'required'];
            if ($this->given($row, 'reaction_probability')) {
                $group = mb_strtolower(mb_substr(trim((string)($row['reaction'] ?? '')) ?: $id, 0, 80)); $chance = $this->chanceOf($row, 'reaction_probability');
                if (isset($reactions[$group]) && $reactions[$group] != $chance) $this->errors[] = ['reaction_probability', 'reaction_differs'];
                $reactions[$group] = $chance; $line['reaction'] = ['group' => $group, 'chance' => $chance];
            }
            if (isset($out[$id])) $this->errors[] = ['id', 'twice'];
            for ($i = $n; $i < count($this->errors); $i++) $this->errors[$i][2] = $line['label'];
            $out[$id] = $line;
        }
        if (!$out) $this->errors[] = ['lines', 'required'];
        ksort($out, SORT_STRING);
        return array_values($out);
    }

    private function fixed(array $r): ?array
    {
        return ($c = $this->cents($r, 'amount')) === null ? null : ['kind' => 'fixed', 'cents' => $c];
    }

    /** Low and high end that hold 9 of 10 events, as a lognormal distribution. */
    private function range(array $r): ?array
    {
        $lo = $this->cents($r, 'low'); $hi = $this->cents($r, 'high');
        if ($lo === null || $hi === null) return null;
        if ($lo <= 0 || $hi < $lo) return $this->bad('low', 'out_of_range');
        if ($hi === $lo) return ['kind' => 'fixed', 'cents' => $lo];
        return ['kind' => 'lognormal', 'mu' => (log($lo) + log($hi)) / 2, 'sigma' => (log($hi) - log($lo)) / (2 * 1.6448536269514722)];
    }

    /** Records: the inventory times the share one event reaches, or records already known to be affected. Never both. */
    private function records(array $r): ?array
    {
        $all = $this->number($r, 'records', 0, 1e11, true); $sens = $this->number($r, 'sensitive', 0, 1e11) ?? 0.0;
        $each = $this->cents($r, 'cost_each'); $extra = $this->cents($r, 'sensitive_extra', $sens > 0) ?? 0; $are = (string)($r['records_are'] ?? '');
        if (!in_array($are, ['held', 'affected'], true)) return $this->bad('records_are', 'required');
        $share = $are === 'held' ? $this->number($r, 'share', 0.0, 1.0, true) : 1.0;
        if ($are === 'affected' && $this->given($r, 'share') && (float)$r['share'] !== 1.0) $this->errors[] = ['share', 'already_affected'];
        if ($all === null || $each === null || $share === null) return null;
        if ($sens > $all) return $this->bad('sensitive', 'more_than_all');
        $cents = round($share * ($all * $each + $sens * $extra));
        if ($cents > self::MAX_CENTS) return $this->bad('records', 'out_of_range');
        return ['kind' => 'fixed', 'cents' => (int)$cents,
            'from' => ['records' => $all, 'sensitive' => $sens, 'share' => $share, 'each' => $each, 'extra' => $extra]];
    }

    private function outage(array $r): ?array
    {
        $h = $this->number($r, 'hours', 0.0, 8784.0, true); $fall = $this->number($r, 'fallback', 0.0, 1.0) ?? 0.0;
        $value = $this->cents($r, 'value_hour'); $lost = $this->number($r, 'lost_share', 0.0, 1.0, true); $response = $this->cents($r, 'response', false) ?? 0;
        if ($h === null || $value === null || $lost === null) return null;
        $cents = round($h * (1 - $fall) * $value * $lost) + $response;
        if ($cents > self::MAX_CENTS) return $this->bad('hours', 'out_of_range');
        return ['kind' => 'fixed', 'cents' => (int)$cents,
            'from' => ['hours' => $h, 'fallback' => $fall, 'value_hour' => $value, 'lost_share' => $lost, 'response' => $response]];
    }

    /** How likely controls are weak, after the ratios of the findings that count. */
    public static function posterior(float $prior, array $ratios): float
    {
        if ($prior <= 0.0 || $prior >= 1.0) return $prior;
        $odds = $prior / (1 - $prior);
        foreach ($ratios as $r) $odds *= $r;
        return $odds / (1 + $odds);
    }

    /**
     * One set out of definitions, each ['vendor' => name, 'definition' => ..., 'weak' => posterior or null]. The same cause
     * happens once for everybody it reaches; the same loss (process and line id) in it is one bill, whoever caused it.
     *
     * @return array{set:?array,errors:array,left_out:array}
     */
    public static function compile(array $items): array
    {
        $causes = []; $errors = []; $leftOut = [];
        foreach ($items as $it) {
            $d = $it['definition']; $who = $it['vendor'] . ' / ' . $d['name']; $state = self::state($d);
            if ($state !== 'annual') { $leftOut[] = [$who, $state]; if (count($items) > 1) continue; }
            $key = $d['cause'] !== '' ? 'shared:' . $d['cause'] : 'own:' . mb_strtolower($it['vendor'] . '|' . $d['service'] . '|' . $d['name']);
            $rate = $d['rate']; unset($rate['basis'], $rate['observed']);
            if (($rate['kind'] ?? '') === 'evidence') { $rate['p_weak'] = $it['weak'] ?? $rate['prior']; unset($rate['effects'], $rate['prior']); }
            if (isset($causes[$key]) && $causes[$key]['rate'] != $rate) { $errors[] = [$who, 'cause_rate_differs']; continue; }
            $causes[$key] ??= ['key' => $key, 'rate' => $rate, 'lines' => []];
            foreach ($d['lines'] as $line) {
                $id = mb_strtolower($d['process']) . '|' . $line['id']; $amount = $line['amount']; unset($amount['from']);
                $one = ['id' => $id, 'process' => mb_strtolower($d['process']), 'amount' => $amount, 'reaction' => $line['reaction'] ?? null];
                $have = $causes[$key]['lines'][$id] ?? null;
                if ($have && ($have['amount'] != $one['amount'] || $have['reaction'] != $one['reaction'])) { $errors[] = [$who, 'loss_differs', $line['label']]; continue; }
                $causes[$key]['lines'][$id] ??= $one + ['vendors' => []];
                if (!in_array($it['vendor'], $causes[$key]['lines'][$id]['vendors'], true)) $causes[$key]['lines'][$id]['vendors'][] = $it['vendor'];
            }
        }
        foreach ($causes as &$c) {
            ksort($c['lines'], SORT_STRING); $groups = [];
            foreach ($c['lines'] as &$l) {
                sort($l['vendors'], SORT_STRING);
                if (!$l['reaction']) continue;
                if (isset($groups[$l['reaction']['group']]) && $groups[$l['reaction']['group']] != $l['reaction']['chance']) $errors[] = [$c['key'], 'reaction_differs'];
                $groups[$l['reaction']['group']] = $l['reaction']['chance'];
            }
            unset($l); ksort($groups, SORT_STRING);
            $c['lines'] = array_values($c['lines']); $c['reactions'] = $groups;
        }
        unset($c); ksort($causes, SORT_STRING);
        $set = $errors ? null : ['schema' => self::SCHEMA, 'currency' => 'USD', 'horizon' => 1.0, 'causes' => array_values($causes)];
        return ['set' => $set, 'errors' => $errors, 'left_out' => $leftOut];
    }

    /** 'annual', 'conditional_only' (nobody can say how often) or 'incomplete_severity' (a part of the bill is missing). */
    public static function state(array $d): string
    {
        foreach ($d['lines'] as $l) if (($l['amount']['state'] ?? '') !== 'known') return 'incomplete_severity';
        return ($d['rate']['state'] ?? '') === 'known' ? 'annual' : 'conditional_only';
    }

    private static function meanOf(array $x): float
    {
        return match ($x['kind']) { 'fixed' => $x['value'], 'gamma' => $x['shape'] / $x['rate'], 'beta' => $x['a'] / ($x['a'] + $x['b']) };
    }

    /** Expected cost of one event in cents: [what always comes with it, that plus the reactions by their chance]. */
    public static function eventCost(array $lines): array
    {
        $always = $all = 0.0;
        foreach ($lines as $l) {
            $a = $l['amount']; if (($a['state'] ?? '') !== 'known') continue;
            $m = $a['kind'] === 'fixed' ? (float)$a['cents'] : exp($a['mu'] + $a['sigma'] ** 2 / 2);
            if (empty($l['reaction'])) { $always += $m; $all += $m; } else $all += self::meanOf($l['reaction']['chance']) * $m;
        }
        return [$always, $all];
    }

    /** Work in one simulated year: a step for each cause and drawn chance, and for each event, cost and follow-on. */
    public static function work(array $set): float
    {
        $w = 0.0;
        foreach ($set['causes'] as $c) $w += 1 + count($c['reactions']) + (float)self::exact(['causes' => [$c]] + $set)['events'] * (1 + count($c['lines']) + count($c['reactions']));
        return $w;
    }

    /** What can be worked out without a simulation; the simulation is checked against it. Null: no closed form. */
    public static function exact(array $set): array
    {
        $mean = $count = 0.0; $none = 1.0; $positive = true; $h = $set['horizon'];
        foreach ($set['causes'] as $c) {
            $r = $c['rate'];
            if (($r['state'] ?? '') !== 'known') return ['mean' => null, 'events' => null, 'p_no_event' => null, 'p_loss' => null];
            $thin = isset($r['chance']) ? self::meanOf($r['chance']) : 1.0;
            $parts = $r['kind'] === 'evidence' ? [[1 - $r['p_weak'], $r['good']], [$r['p_weak'], $r['weak']]] : [[1.0, $r]];
            $n = 0.0; $zero = 0.0; $closed = ($r['chance']['kind'] ?? 'fixed') === 'fixed';
            foreach ($parts as [$w, $x]) {
                $n += $w * self::meanOf($x) * $thin * $h;
                $zero += $w * ($x['kind'] === 'fixed' ? exp(-$x['value'] * $thin * $h) : exp($x['shape'] * (log($x['rate']) - log($x['rate'] + $thin * $h))));
            }
            [$always, $all] = self::eventCost($c['lines']);
            $mean += $n * $all; $count += $n; $none = $closed && $none !== null ? $none * $zero : null;
            if ($n > 0 && $always <= 0) $positive = $positive && $all <= 0 ? 'zero' : null;
        }
        return ['mean' => $mean, 'events' => $count, 'p_no_event' => $none, 'p_loss' => $mean <= 0.0 ? 0.0 : ($positive === true && $none !== null ? 1 - $none : null)];
    }

    /** One text for the same content, whatever the order of its keys. Names for people are no part of it. */
    public static function canonical(mixed $v): string
    {
        $walk = function ($x) use (&$walk) {
            if (is_float($x)) return $x == floor($x) && abs($x) < 1e15 ? (int)$x : sprintf('%.15g', $x);
            if (!is_array($x)) return $x;
            if (!array_is_list($x)) { unset($x['label'], $x['basis']); ksort($x, SORT_STRING); }
            return array_map($walk, $x);
        };
        return json_encode($walk($v), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
