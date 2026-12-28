<?php
/**
 * ContractSlaMath: from recorded downtime to the credit a contract owes for a month.
 *
 * Only whole numbers: times are UTC seconds, money is the smallest unit of its currency, a percentage is counted in
 * ten-thousandths of a percent (99.99 % = 999900). A comparison never uses a rounded percentage, and an amount is
 * rounded once, half up, at the end.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class ContractSlaMath
{
    const FULL = 1000000;                  // 100 %
    const MONEY_MAX = 1000000000000;       // keeps every product below inside a 64 bit number

    /** '99.95' as ten-thousandths of a percent. More than 4 decimals, or not 0 to 100: an error, never a rounded value. */
    public static function percent(string $s): int
    {
        if (!preg_match('/^(\d{1,3})(?:\.(\d{1,4}))?$/', trim($s), $m)) throw new InvalidArgumentException('contracts.err_sla_percent');
        $n = (int)$m[1] * 10000 + (int)str_pad($m[2] ?? '', 4, '0');
        if ($n > self::FULL) throw new InvalidArgumentException('contracts.err_sla_percent');
        return $n;
    }

    /** [first second, first second after] of a month ('2027-03') in a time zone. A clock change makes it an hour shorter or longer. */
    public static function month(string $month, string $zone): array
    {
        if (!preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $month)) throw new InvalidArgumentException('contracts.err_date');
        $a = new DateTimeImmutable($month . '-01 00:00:00', new DateTimeZone($zone));
        return [$a->getTimestamp(), $a->modify('first day of next month')->getTimestamp()];
    }

    /** Intervals [start, end) inside [$from, $to), sorted, with those that touch or overlap made one. */
    public static function merge(array $times, int $from, int $to): array
    {
        $in = [];
        foreach ($times as [$a, $b]) {
            if ($b <= $a) throw new InvalidArgumentException('contracts.err_sla_times');
            [$a, $b] = [max($a, $from), min($b, $to)];
            if ($b > $a) $in[] = [$a, $b];
        }
        sort($in);
        $out = [];
        foreach ($in as [$a, $b]) {
            $n = count($out) - 1;
            if ($n >= 0 && $a <= $out[$n][1]) $out[$n][1] = max($out[$n][1], $b);
            else $out[] = [$a, $b];
        }
        return $out;
    }

    private static function length(array $merged): int
    {
        return array_sum(array_map(fn($x) => $x[1] - $x[0], $merged));
    }

    /**
     * ['eligible' => seconds that count, 'down' => seconds of downtime in them]. An excluded time, such as announced
     * maintenance, comes off both, once. Null when nothing is left to measure.
     */
    public static function measure(int $from, int $to, array $down, array $excluded): ?array
    {
        $ex = self::length(self::merge($excluded, $from, $to));
        $eligible = $to - $from - $ex;
        if ($eligible <= 0) return null;
        // Downtime outside the excluded times: everything together, less the excluded part.
        return ['eligible' => $eligible, 'down' => self::length(self::merge(array_merge($down, $excluded), $from, $to)) - $ex];
    }

    /** Is the time up below $percent (ten-thousandths)? Exactly the percentage is not below it. */
    public static function below(int $eligible, int $down, int $percent): bool
    {
        if ($eligible <= 0 || $down < 0 || $down > $eligible) throw new InvalidArgumentException('contracts.err_sla_times');
        return ($eligible - $down) * self::FULL < $percent * $eligible;
    }

    /** The percentage to show, cut off after 4 decimals: a missed target never looks like a met one. */
    public static function shown(int $eligible, int $down): string
    {
        $n = intdiv(($eligible - $down) * self::FULL, $eligible);
        return sprintf('%d.%04d', intdiv($n, 10000), $n % 10000);
    }

    /** The credit percentage of the month: the highest of the tiers [below, credit] that apply; 0 when none does. */
    public static function tier(int $eligible, int $down, array $tiers): int
    {
        $best = 0;
        foreach ($tiers as [$below, $credit]) if (self::below($eligible, $down, $below)) $best = max($best, $credit);
        return $best;
    }

    /** $percent of the fee for one month, when $fee covers $months months. */
    public static function share(int $fee, int $months, int $percent): int
    {
        if ($fee < 0 || $fee > self::MONEY_MAX || $months < 1 || $months > 12 || $percent < 0 || $percent > self::FULL) throw new InvalidArgumentException('contracts.err_sla_money');
        $d = self::FULL * $months;
        return intdiv(2 * $fee * $percent + $d, 2 * $d);
    }

    /**
     * ['full' => before limits, 'allowed' => what is owed, 'cut' => what the limits take off]. $capMonth: a percentage
     * of the monthly fee, $left: what is left of the limit for the contract year; null is no limit.
     */
    public static function credit(int $fee, int $months, int $percent, ?int $capMonth, ?int $left): array
    {
        $full = self::share($fee, $months, $percent);
        $allowed = $full;
        if ($capMonth !== null) $allowed = min($allowed, self::share($fee, $months, $capMonth));
        if ($left !== null) $allowed = min($allowed, max(0, $left));
        return ['full' => $full, 'allowed' => $allowed, 'cut' => $full - $allowed];
    }

    /** What is still open. Entries: [kind, amount]; kinds: adjustment (may be negative), settlement, reversal. */
    public static function outstanding(int $credit, array $entries): int
    {
        $sum = $credit;
        foreach ($entries as [$kind, $n]) {
            $sum += match ($kind) { 'adjustment', 'reversal' => $n, 'settlement' => -$n };
        }
        return $sum;
    }
}
