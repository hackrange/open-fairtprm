<?php
/**
 * ContractImportService: dates as people and spreadsheets write them, stored as YYYY-MM-DD.
 *
 * Read: 2027-01-31, 2027/1/31, 1/31/2027, 31.1.2027, Jan 31, 2027, January 31 2027, 31 Jan 2027, 31-Jan-2027; a time
 * of midnight behind the date (as spreadsheets add it) is ignored. Not read: years of two digits.
 *
 * 3/4/2027 is March 4 or April 3. The person who uploads says which (mdy or dmy); without that, a date is only
 * accepted when it can be read one way (1/31/2027, 5/5/2027).
 */
trait ContractImportDates
{
    /** YYYY-MM-DD, null when it is not a date, false when it can be read two ways and nobody said which. */
    public static function readDate(string $raw, string $order = ''): string|null|false
    {
        $s = trim((string)preg_replace('/\s+/u', ' ', $raw));
        $s = (string)preg_replace('/(?:[T ]0{1,2}:00(:00(\.0+)?)?Z?| 12:00(:00)? ?AM)$/Di', '', $s);
        if (preg_match('/^(\d{4})([-\/.])(\d{1,2})\2(\d{1,2})$/D', $s, $m)) return self::ymd((int)$m[1], (int)$m[3], (int)$m[4]);
        if (preg_match('/^(\d{1,2})([-\/.])(\d{1,2})\2(\d{4})$/D', $s, $m)) {
            [$a, $b, $y] = [(int)$m[1], (int)$m[3], (int)$m[4]];
            if ($order === 'mdy') return self::ymd($y, $a, $b);
            if ($order === 'dmy') return self::ymd($y, $b, $a);
            $mdy = self::ymd($y, $a, $b);
            $dmy = self::ymd($y, $b, $a);
            return $mdy !== null && $dmy !== null && $mdy !== $dmy ? false : ($mdy ?? $dmy);
        }
        if (preg_match('/^([a-z]{3,9})\.? (\d{1,2})(?:st|nd|rd|th)?,? ?(\d{4})$/Di', $s, $m)) return self::ymd((int)$m[3], self::month($m[1]), (int)$m[2]);
        if (preg_match('/^(\d{1,2})(?:st|nd|rd|th)?[ -]([a-z]{3,9})\.?,?[ -](\d{4})$/Di', $s, $m)) return self::ymd((int)$m[3], self::month($m[2]), (int)$m[1]);
        return null;
    }

    private static function ymd(int $y, int $m, int $d): ?string
    {
        return $y >= 1900 && $y <= 2199 && checkdate($m, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : null;
    }

    /** 1 to 12 for an English month name or its short form, else 0. */
    private static function month(string $name): int
    {
        $n = strtolower($name);
        if ($n === 'sept') return 9;
        foreach (['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'] as $i => $full) {
            if ($n === $full || $n === substr($full, 0, 3)) return $i + 1;
        }
        return 0;
    }
}
