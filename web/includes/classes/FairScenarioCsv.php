<?php
/**
 * FairScenarioCsv: loss scenarios as a table, one row for each part of the bill. Rows with the same vendor, service and name
 * are one scenario; its other columns are read from the first of them. The checks are those of the form (FairScenario).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairScenarioCsv
{
    private const TOP = ['service', 'name', 'process', 'cause', 'route', 'rate_basis', 'rate_kind', 'rate', 'rate_sd', 'incidents', 'service_years', 'weak_prior', 'weak_rate', 'weak_rate_sd',
        'good_rate', 'good_rate_sd', 'loss_probability', 'loss_probability_sd'];
    private const LINE = ['label', 'kind', 'amount', 'low', 'high', 'records', 'sensitive', 'records_are', 'share', 'cost_each', 'sensitive_extra', 'hours', 'fallback', 'value_hour', 'lost_share', 'response',
        'reaction', 'reaction_probability', 'reaction_probability_sd'];
    /** effects holds "control|family|finding|ratio", several with a semicolon between them. */
    public const COLUMNS = ['vendor_name', ...self::TOP, 'effects', ...self::LINE];
    private const MAX_ROWS = 5000;

    /** @param array<int,string> $vendors id => name. @return array<int,array{row:int,vendor:int,fields:array,errors:array}> */
    public static function read(string $text, array $vendors): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252'));
        $h = fopen('php://temp', 'w+'); fwrite($h, $text); rewind($h);
        $head = array_map(fn($c) => strtolower(trim((string)$c)), fgetcsv($h, 0, ',', '"', '') ?: []); $n = 1; $out = [];
        if (array_diff(['vendor_name', 'service', 'name', 'label', 'kind'], $head) || count(array_unique($head)) !== count($head)) return [['row' => 1, 'vendor' => 0, 'fields' => [], 'errors' => [['columns', 'required']]]];
        $byName = [];
        foreach ($vendors as $id => $name) $byName[mb_strtolower(trim($name))][] = (int)$id;
        while (($cells = fgetcsv($h, 0, ',', '"', '')) !== false) {
            // Never half a file: a scenario cut in two would cost too little
            if (++$n > self::MAX_ROWS) return [['row' => $n, 'vendor' => 0, 'fields' => [], 'errors' => [['lines', 'too_many']]]];
            if (trim(implode('', $cells)) === '') continue;
            // The export puts an apostrophe before a cell that a spreadsheet would run as a formula
            $r = array_map(fn($v) => preg_replace("/^'(?=[=+\-@\t\r])/", '', trim((string)$v)), array_combine($head, array_pad(array_slice($cells, 0, count($head)), count($head), '')));
            $key = mb_strtolower($r['vendor_name'] . '|' . $r['service'] . '|' . $r['name']);
            if (!isset($out[$key])) {
                $ids = $byName[mb_strtolower($r['vendor_name'])] ?? []; $effects = [];
                foreach (array_filter(array_map('trim', explode(';', $r['effects'] ?? ''))) as $e) $effects[] = array_combine(['control', 'family', 'finding', 'ratio'], array_pad(array_slice(array_map('trim', explode('|', $e)), 0, 4), 4, 'x'));
                $out[$key] = ['row' => $n, 'vendor' => $ids[0] ?? 0, 'errors' => count($ids) === 1 ? [] : [['vendor', $ids ? 'twice' : 'missing']],
                    'fields' => array_intersect_key($r, array_flip(self::TOP)) + ['effects' => $effects, 'lines' => []]];
            }
            $out[$key]['fields']['lines'][] = array_intersect_key($r, array_flip(self::LINE));
        }
        return array_values($out);
    }

    /** The rows of one scenario from the fields it was entered with. */
    public static function rows(string $vendor, array $f): array
    {
        $text = fn($v): string => is_scalar($v) ? (string)$v : '';
        $effects = implode('; ', array_map(fn($e) => implode('|', array_map(fn($k) => $text($e[$k] ?? ''), ['control', 'family', 'finding', 'ratio'])),
            array_filter(is_array($f['effects'] ?? null) ? $f['effects'] : [], fn($e) => is_array($e) && $text($e['ratio'] ?? '') !== '')));
        $top = [$vendor, ...array_map(fn($k) => $text($f[$k] ?? ''), self::TOP), $effects]; $rows = [];
        foreach (is_array($f['lines'] ?? null) ? $f['lines'] : [] as $l) if (is_array($l) && $text($l['label'] ?? $l['id'] ?? '') !== '') $rows[] = [...$top, ...array_map(fn($k) => $text($l[$k] ?? ($k === 'label' ? $l['id'] ?? '' : '')), self::LINE)];
        return $rows ?: [[...$top, ...array_fill(0, count(self::LINE), '')]];
    }
}
