<?php
/**
 * FairSimulation: many simulated years of a scenario set, and what they say. A year is a list of events; a shared cause
 * is drawn once for everybody it reaches. Gross loss only: no tier, no cap, no insurance.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairSimulation
{
    /** Part of the identity of every run: change it when a rule of the simulation changes. */
    public const ENGINE = 'fair-predictive-v1';

    /**
     * The events of one simulated horizon, in order of time: at (0 to the horizon, in years), cause, and lines with id,
     * process, vendors and cents. The same seed and number always give the same events.
     */
    public static function year(array $set, int $seed, int $draw): array
    {
        $events = [];
        foreach ($set['causes'] as $c) {
            $g = new FairRandom($seed, $c['key'], $draw); $r = $c['rate'];
            // One state of the controls, one rate and one reaction chance hold for the whole draw
            if ($r['kind'] === 'evidence') $r = ($g->uniform() < $r['p_weak'] ? $r['weak'] : $r['good']) + $r;
            $rate = $r['kind'] === 'gamma' ? $g->gamma($r['shape'], $r['rate']) : $r['value'];
            if (isset($r['chance'])) $rate *= self::chance($g, $r['chance']);
            $q = [];
            foreach ($c['reactions'] as $group => $x) $q[$group] = self::chance($g, $x);
            $n = $g->poisson($rate * $set['horizon']);
            for ($i = 0; $i < $n; $i++) {
                $at = $g->uniform() * $set['horizon']; $lines = []; $follows = [];
                foreach ($q as $group => $p) $follows[$group] = $g->uniform() < $p;
                foreach ($c['lines'] as $l) {
                    if ($l['reaction'] && !$follows[$l['reaction']['group']]) continue;
                    $a = $l['amount'];
                    $cents = $a['kind'] === 'fixed' ? $a['cents'] : (int)round(min(FairScenario::MAX_CENTS, exp($a['mu'] + $a['sigma'] * $g->normal())));
                    if ($cents > 0) $lines[] = ['id' => $l['id'], 'process' => $l['process'], 'vendors' => $l['vendors'], 'cents' => $cents];
                }
                $events[] = ['at' => $at, 'cause' => $c['key'], 'n' => $i, 'lines' => $lines];
            }
        }
        usort($events, fn($a, $b) => $a['at'] <=> $b['at'] ?: strcmp($a['cause'], $b['cause']) ?: $a['n'] <=> $b['n']);
        return $events;
    }

    private static function chance(FairRandom $g, array $x): float
    {
        return $x['kind'] === 'beta' ? $g->beta($x['a'], $x['b']) : (float)$x['value'];
    }

    /**
     * The bill of the events: every loss of one event once. The same loss twice in one event is one line when the amounts
     * agree, and an error when they do not: never quietly added or dropped.
     */
    public static function total(array $events): int
    {
        $sum = 0;
        foreach ($events as $e) {
            $seen = [];
            foreach ($e['lines'] as $l) {
                if (isset($seen[$l['id']])) {
                    if ($seen[$l['id']] !== $l['cents']) throw new DomainException('One loss with two amounts: ' . $l['id']);
                    continue;
                }
                $seen[$l['id']] = $l['cents']; $sum = min($sum, 4000000000000000000) + $l['cents'];
            }
        }
        return $sum;
    }

    /** Draws $first to $first + $count - 1 as packed 64-bit cents, one value for each year without losses too. */
    public static function batch(array $set, int $seed, int $first, int $count, ?array $coverage = null): string
    {
        $out = '';
        for ($i = $first; $i < $first + $count; $i++) {
            $events = self::year($set, $seed, $i); $gross = self::total($events);
            $out .= pack('P', $coverage === null ? $gross : $gross - ($gross > 0 ? FairRecovery::apply($events, $coverage)['recovered'] : 0));
        }
        return $out;
    }

    /** @param int[] $values cents of every draw. Mean, error of the mean, chance of a loss and percentiles. */
    public static function summary(array $values): array
    {
        $m = count($values);
        if ($m < 2) throw new DomainException('Too few draws');
        $sum = array_sum($values); $mean = $sum / $m; $sq = 0.0; $rest = 0.0; $positive = 0;
        foreach ($values as $v) { // compensated sum: a million small squares beside a few huge ones
            if ($v > 0) $positive++;
            $y = ($v - $mean) ** 2 - $rest; $t = $sq + $y; $rest = ($t - $sq) - $y; $sq = $t;
        }
        sort($values, SORT_NUMERIC);
        $error = sqrt($sq / ($m - 1) / $m); $p = $positive / $m;
        $at = fn(float $q): int => $values[(int)ceil($q * $m) - 1];
        return ['draws' => $m, 'mean' => $mean, 'mean_error' => $error, 'p_loss' => $p, 'p_loss_error' => sqrt($p * (1 - $p) / ($m - 1)),
            'p50' => $at(0.5), 'p90' => $at(0.9), 'p95' => $at(0.95), 'p99' => $at(0.99), 'max' => $values[$m - 1],
            // The figure may still move: more than $500 and more than 2% of the average either way
            'provisional' => 1.96 * $error > max(50000.0, 0.02 * $mean)];
    }

    /** Share of the draws above an amount, with its error. None seen is no proof of none: 'at_most' is the 95% limit. */
    public static function above(array $values, int $cents): array
    {
        $m = count($values); $k = 0;
        foreach ($values as $v) if ($v > $cents) $k++;
        $p = $k / $m;
        return ['p' => $p, 'error' => sqrt($p * (1 - $p) / max(1, $m - 1)), 'at_most' => $k === 0 ? min(1.0, 3 / $m) : null];
    }
}
