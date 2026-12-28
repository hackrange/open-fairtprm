<?php
/**
 * ContractObligationClock: when an obligation is due. Pure calculation: no database, no current time of its own.
 *
 * Times go in and out as UTC 'Y-m-d H:i:s'. Hours are elapsed hours, also across a daylight-saving change. Days,
 * business days and months are counted on the local calendar and end at the end of that local day. Months are always
 * counted from the first date, so a series that starts on the 31st returns to the 31st after a shorter month.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class ContractObligationClock
{
    const UNITS = ['hours', 'days', 'business_days', 'months'];
    /** Largest offset per unit: about ten years, and a year of business days. */
    const MOST = ['hours' => 87600, 'days' => 3660, 'business_days' => 260, 'months' => 120];
    const FORMAT = 'Y-m-d H:i:s';

    /** Due time (UTC) of work that starts at $startUtc and has $n units. $holidays: local dates 'Y-m-d'. */
    public static function due(string $startUtc, int $n, string $unit, string $zone, array $holidays = []): string
    {
        if (!isset(self::MOST[$unit]) || $n < 0 || $n > self::MOST[$unit]) throw new InvalidArgumentException('contracts.err_ob_offset');
        $start = self::utc($startUtc);
        if ($unit === 'hours') return $start->modify('+' . $n . ' hours')->format(self::FORMAT);
        $day = $start->setTimezone(self::zone($zone))->format('Y-m-d');
        if ($unit === 'months') $day = self::addMonths($day, $n);
        elseif ($unit === 'days') $day = self::addDays($day, $n);
        else $day = self::businessDay($day, $n, $holidays);
        return self::endOfDay($day, $zone);
    }

    /** The end of a local day, in UTC. */
    public static function endOfDay(string $day, string $zone): string
    {
        return (new DateTimeImmutable(self::day($day) . ' 23:59:59', self::zone($zone)))->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }

    /** $day plus $n months; a day the month does not have becomes the last day of that month. */
    public static function addMonths(string $day, int $n): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', self::day($day)));
        $months = $y * 12 + $m - 1 + $n;
        $y = intdiv($months, 12); $m = $months % 12 + 1;
        return sprintf('%04d-%02d-%02d', $y, $m, min($d, (int)gmdate('t', gmmktime(0, 0, 0, $m, 1, $y))));
    }

    /**
     * The local dates of a series up to and including $until, each once: ['2027-01-31', '2027-02-28', ...].
     * $after leaves out the dates up to that one (already on record). At most $most dates; the next run continues.
     */
    public static function series(string $first, int $everyMonths, string $until, ?string $after = null, int $most = 120): array
    {
        if ($everyMonths < 1 || $everyMonths > self::MOST['months']) throw new InvalidArgumentException('contracts.err_ob_repeat');
        self::day($first); self::day($until);
        $out = [];
        for ($i = 0; count($out) < $most; $i++) {
            $d = self::addMonths($first, $i * $everyMonths);
            if ($d > $until) break;
            if ($after === null || $d > $after) $out[] = $d;
        }
        return $out;
    }

    private static function addDays(string $day, int $n): string
    {
        return (new DateTimeImmutable($day, new DateTimeZone('UTC')))->modify('+' . $n . ' days')->format('Y-m-d');
    }

    /** The $n-th business day after $day; the day itself never counts. Zero: the day itself, or the next business day. */
    private static function businessDay(string $day, int $n, array $holidays): string
    {
        $off = array_flip($holidays);
        $works = fn(string $d): bool => !isset($off[$d]) && (int)(new DateTimeImmutable($d, new DateTimeZone('UTC')))->format('N') < 6;
        // A holiday list that leaves no working day must not run forever.
        $left = 4000;
        while ($n === 0 && !$works($day) && $left-- > 0) $day = self::addDays($day, 1);
        while ($n > 0 && $left-- > 0) {
            $day = self::addDays($day, 1);
            if ($works($day)) $n--;
        }
        if ($left <= 0) throw new InvalidArgumentException('contracts.err_ob_holidays');
        return $day;
    }

    private static function day(string $day): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $day, new DateTimeZone('UTC'));
        if (!$d || $d->format('Y-m-d') !== $day) throw new InvalidArgumentException('contracts.err_date');
        return $day;
    }

    private static function utc(string $time): DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $time, new DateTimeZone('UTC'));
        if (!$d || $d->format(self::FORMAT) !== $time) throw new InvalidArgumentException('contracts.err_date');
        return $d;
    }

    private static function zone(string $zone): DateTimeZone
    {
        if (!in_array($zone, DateTimeZone::listIdentifiers(), true)) throw new InvalidArgumentException('contracts.err_ob_zone');
        return new DateTimeZone($zone);
    }
}
