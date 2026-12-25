<?php
/**
 * FairRecovery: what our own insurance or contracts pay back on the events of a simulated year. Works on whole events after
 * shared losses are counted once, so that one yearly limit is spent once for all vendors under it.
 *
 * Order for one event: what is covered, less the deductible, times the insurer's share, at most the limit for one event, at
 * most what is left of the yearly limit. A vendor's own insurance gives us no such right and is never read here.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairRecovery
{
    public const VERSION = 'fair-recovery/2';

    /** @return array{terms:?array,errors:array} One contract's terms from form fields; an empty limit means none. */
    public static function normalize(array $in): array
    {
        $errors = [];
        $cents = function (string $k) use ($in, &$errors): ?int {
            $v = trim((string)($in[$k] ?? '')); if ($v === '') return null;
            $n = FairCalculator::plainAmount($v);
            if ($n === null || $n > 1e13) { $errors[] = [$k, 'not_an_amount']; return null; }
            return (int)round($n * 100);
        };
        $share = trim((string)($in['share'] ?? '')) === '' ? 100.0 : (is_numeric($in['share']) ? (float)$in['share'] : -1.0);
        if ($share < 0 || $share > 100) $errors[] = ['share', 'out_of_range'];
        $month = trim((string)($in['renewal_month'] ?? '')); $month = $month === '' ? 1 : (ctype_digit($month) ? (int)$month : 0); // empty: with the calendar year
        if ($month < 1 || $month > 12) $errors[] = ['renewal_month', 'out_of_range'];
        $name = mb_substr(trim((string)($in['name'] ?? '')), 0, 120); if ($name === '') $errors[] = ['name', 'required'];
        $list = fn(string $k): array => array_values(array_unique(array_filter(array_map(fn($x) => mb_strtolower(trim($x)), explode(',', (string)($in[$k] ?? ''))))));
        $t = ['name' => $name, 'deductible' => $cents('deductible') ?? 0, 'event_limit' => $cents('event_limit'), 'share' => $share / 100, 'year_limit' => $cents('year_limit'),
            'renews_at' => ($month - 1) / 12, 'processes' => $list('processes'), 'excluded' => $list('excluded')];
        sort($t['processes']); sort($t['excluded']);
        return ['terms' => $errors ? null : $t, 'errors' => $errors];
    }

    /**
     * @param array $events as FairSimulation::year gives them, in order of time
     * @param array $contracts list of terms; a later contract pays on what the earlier ones left
     * @return array{gross:int,recovered:int,retained:int,events:array,left:array}
     */
    public static function apply(array $events, array $contracts): array
    {
        $left = []; $out = []; $gross = $back = 0;
        foreach ($events as $e) {
            $open = [];
            foreach ($e['lines'] as $l) $open[$l['id']] = ['cents' => $l['cents'], 'process' => $l['process']];
            $cost = array_sum(array_column($open, 'cents')); $paid = 0; $cause = preg_replace('/^shared:/', '', $e['cause']);
            foreach ($contracts as $i => $t) {
                $covered = array_filter($open, fn($l, $id) => (!$t['processes'] || in_array($l['process'], $t['processes'], true))
                    && !in_array($cause, $t['excluded'], true) && !in_array(substr($id, strpos($id, '|') + 1), $t['excluded'], true), ARRAY_FILTER_USE_BOTH);
                $eligible = array_sum(array_column($covered, 'cents'));
                $period = $i . '/' . (int)floor($e['at'] - $t['renews_at'] + 1);
                $rest = $t['year_limit'] === null ? PHP_INT_MAX : ($left[$period] ?? $t['year_limit']);
                $pay = (int)floor(max(0, $eligible - $t['deductible']) * $t['share']);
                $pay = min($pay, $t['event_limit'] ?? PHP_INT_MAX, $rest, $eligible);
                if ($t['year_limit'] !== null) $left[$period] = $rest - $pay;
                $paid += $pay;
                foreach (array_keys($covered) as $id) { // the next contract sees only what is still open
                    $take = min($pay, $open[$id]['cents']); $open[$id]['cents'] -= $take; $pay -= $take;
                }
            }
            $gross += $cost; $back += $paid;
            $out[] = ['gross' => $cost, 'recovered' => $paid, 'retained' => $cost - $paid];
        }
        return ['gross' => $gross, 'recovered' => $back, 'retained' => $gross - $back, 'events' => $out, 'left' => $left];
    }
}
