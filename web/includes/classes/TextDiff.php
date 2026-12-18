<?php
/**
 * TextDiff - paragraph and word level comparison for contract versions.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Pure PHP, no dependencies. Sequences are compared with an exact LCS when the
 * changed middle is small, and by anchoring on lines that occur once in each
 * side (patience diff) when it is large, so a 300-page agreement stays fast and
 * bounded in memory. Ops are [op, value] with op '=' (same), '-' (only in the
 * old side) or '+' (only in the new side).
 *
 * Used by the CLM module for: version redlines (HTML and .docx with native
 * tracked changes) and silent-change detection (the text we sent compared with
 * the counterparty's returned document with its tracked changes rejected).
 */

class TextDiff
{
    /** Largest LCS table (old x new) computed exactly; larger gaps are anchored. */
    const LCS_CELLS = 250000;

    /**
     * Normalize a paragraph for comparison: Word autocorrect and copy/paste
     * churn (curly quotes, dashes, non-breaking spaces, runs of whitespace) is
     * not a change of meaning and would bury the real ones.
     */
    public static function normalize(string $s): string
    {
        $s = strtr($s, [
            "\u{00A0}" => ' ', "\u{2007}" => ' ', "\u{202F}" => ' ', "\u{2009}" => ' ', "\u{200B}" => '',
            "\u{2018}" => "'", "\u{2019}" => "'", "\u{201A}" => "'", "\u{201B}" => "'",
            "\u{201C}" => '"', "\u{201D}" => '"', "\u{201E}" => '"', "\u{201F}" => '"',
            "\u{2010}" => '-', "\u{2011}" => '-', "\u{2012}" => '-', "\u{2013}" => '-', "\u{2014}" => '-', "\u{2212}" => '-',
            "\u{2026}" => '...', "\t" => ' ',
        ]);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return trim($s);
    }

    /** Normalized, non-empty paragraphs. */
    public static function prepare(array $paras): array
    {
        $out = [];
        foreach ($paras as $p) {
            $n = self::normalize((string)$p);
            if ($n !== '') $out[] = $n;
        }
        return $out;
    }

    /** Diff two sequences of strings. */
    public static function diff(array $a, array $b): array
    {
        $a = array_values($a);
        $b = array_values($b);
        $na = count($a); $nb = count($b);
        $pre = 0;
        while ($pre < $na && $pre < $nb && $a[$pre] === $b[$pre]) $pre++;
        $suf = 0;
        while ($suf < $na - $pre && $suf < $nb - $pre && $a[$na - 1 - $suf] === $b[$nb - 1 - $suf]) $suf++;
        $ops = [];
        for ($i = 0; $i < $pre; $i++) $ops[] = ['=', $a[$i]];
        $midA = array_slice($a, $pre, $na - $pre - $suf);
        $midB = array_slice($b, $pre, $nb - $pre - $suf);
        foreach (self::diffMiddle($midA, $midB) as $op) $ops[] = $op;
        for ($i = $na - $suf; $i < $na; $i++) $ops[] = ['=', $a[$i]];
        return $ops;
    }

    private static function diffMiddle(array $a, array $b): array
    {
        $na = count($a); $nb = count($b);
        if ($na === 0) return array_map(fn($x) => ['+', $x], $b);
        if ($nb === 0) return array_map(fn($x) => ['-', $x], $a);
        if ($na * $nb <= self::LCS_CELLS) return self::lcs($a, $b);

        // Patience: anchor on lines unique to both sides, in increasing order.
        $ca = array_count_values($a); $cb = array_count_values($b);
        $posB = [];
        foreach ($b as $j => $x) if (($cb[$x] ?? 0) === 1) $posB[$x] = $j;
        $pairs = [];
        foreach ($a as $i => $x) {
            if (($ca[$x] ?? 0) === 1 && isset($posB[$x])) $pairs[] = [$i, $posB[$x]];
        }
        $anchors = self::longestIncreasing($pairs);
        if (!$anchors) {
            // Nothing in common to anchor on: report a block replacement.
            return array_merge(array_map(fn($x) => ['-', $x], $a), array_map(fn($x) => ['+', $x], $b));
        }
        $ops = [];
        $pi = 0; $pj = 0;
        foreach ($anchors as [$i, $j]) {
            foreach (self::diff(array_slice($a, $pi, $i - $pi), array_slice($b, $pj, $j - $pj)) as $op) $ops[] = $op;
            $ops[] = ['=', $a[$i]];
            $pi = $i + 1; $pj = $j + 1;
        }
        foreach (self::diff(array_slice($a, $pi), array_slice($b, $pj)) as $op) $ops[] = $op;
        return $ops;
    }

    /** Exact LCS diff; deletions are emitted before insertions in a change. */
    private static function lcs(array $a, array $b): array
    {
        $na = count($a); $nb = count($b);
        $w = $nb + 1;
        $t = array_fill(0, ($na + 1) * $w, 0);
        for ($i = $na - 1; $i >= 0; $i--) {
            for ($j = $nb - 1; $j >= 0; $j--) {
                $t[$i * $w + $j] = ($a[$i] === $b[$j])
                    ? $t[($i + 1) * $w + $j + 1] + 1
                    : max($t[($i + 1) * $w + $j], $t[$i * $w + $j + 1]);
            }
        }
        $ops = []; $i = 0; $j = 0;
        while ($i < $na && $j < $nb) {
            if ($a[$i] === $b[$j]) { $ops[] = ['=', $a[$i]]; $i++; $j++; }
            elseif ($t[($i + 1) * $w + $j] >= $t[$i * $w + $j + 1]) { $ops[] = ['-', $a[$i]]; $i++; }
            else { $ops[] = ['+', $b[$j]]; $j++; }
        }
        while ($i < $na) $ops[] = ['-', $a[$i++]];
        while ($j < $nb) $ops[] = ['+', $b[$j++]];
        return $ops;
    }

    /** Longest chain of pairs increasing in both coordinates (pairs sorted by first). */
    private static function longestIncreasing(array $pairs): array
    {
        $tails = []; $tailIdx = []; $prev = [];
        foreach ($pairs as $k => [, $j]) {
            $lo = 0; $hi = count($tails);
            while ($lo < $hi) { $mid = ($lo + $hi) >> 1; if ($tails[$mid] < $j) $lo = $mid + 1; else $hi = $mid; }
            $tails[$lo] = $j; $tailIdx[$lo] = $k;
            $prev[$k] = $lo > 0 ? $tailIdx[$lo - 1] : -1;
        }
        if (!$tails) return [];
        $out = []; $k = $tailIdx[count($tails) - 1];
        while ($k >= 0) { $out[] = $pairs[$k]; $k = $prev[$k]; }
        return array_reverse($out);
    }

    /** Words, spaces and punctuation as separate tokens (spaces kept for rendering). */
    public static function tokens(string $s): array
    {
        preg_match_all('/\s+|[\p{L}\p{N}_]+|[^\s\p{L}\p{N}_]/u', $s, $m);
        return $m[0];
    }

    /** Word-level diff of two paragraphs, adjacent same ops merged. */
    public static function words(string $old, string $new): array
    {
        $ops = self::diff(self::tokens($old), self::tokens($new));
        $out = [];
        foreach ($ops as [$op, $v]) {
            $last = count($out) - 1;
            if ($last >= 0 && $out[$last][0] === $op) $out[$last][1] .= $v;
            else $out[] = [$op, $v];
        }
        return $out;
    }

    /** Similarity of two paragraphs by shared words (0..1). */
    public static function similarity(string $a, string $b): float
    {
        $wa = array_count_values(array_map('mb_strtolower', preg_split('/\W+/u', $a, -1, PREG_SPLIT_NO_EMPTY) ?: []));
        $wb = array_count_values(array_map('mb_strtolower', preg_split('/\W+/u', $b, -1, PREG_SPLIT_NO_EMPTY) ?: []));
        if (!$wa || !$wb) return $a === $b ? 1.0 : 0.0;
        $common = 0;
        foreach ($wa as $w => $n) $common += min($n, $wb[$w] ?? 0);
        return (2 * $common) / (array_sum($wa) + array_sum($wb));
    }

    /**
     * Paragraph redline: each entry ['mark' => '='|'+'|'-', 'segs' => [[op, text]...]].
     * A removed paragraph that resembles an added one nearby is shown as one
     * edited paragraph with word-level changes, the way Word shows a redline.
     */
    public static function redline(array $oldParas, array $newParas): array
    {
        $ops = self::diff(self::prepare($oldParas), self::prepare($newParas));
        $out = [];
        $n = count($ops);
        for ($k = 0; $k < $n; ) {
            if ($ops[$k][0] === '=') { $out[] = ['mark' => '=', 'segs' => [['=', $ops[$k][1]]]]; $k++; continue; }
            $del = []; $ins = [];
            while ($k < $n && $ops[$k][0] !== '=') {
                if ($ops[$k][0] === '-') $del[] = $ops[$k][1]; else $ins[] = $ops[$k][1];
                $k++;
            }
            $j = 0;
            foreach ($del as $d) {
                $best = -1; $bestSim = 0.45;
                for ($c = $j; $c < count($ins) && $c < $j + 4; $c++) {
                    $s = self::similarity($d, $ins[$c]);
                    if ($s > $bestSim) { $bestSim = $s; $best = $c; }
                }
                if ($best < 0) { $out[] = ['mark' => '-', 'segs' => [['-', $d]]]; continue; }
                for (; $j < $best; $j++) $out[] = ['mark' => '+', 'segs' => [['+', $ins[$j]]]];
                $out[] = ['mark' => '=', 'segs' => self::words($d, $ins[$best])];
                $j = $best + 1;
            }
            for (; $j < count($ins); $j++) $out[] = ['mark' => '+', 'segs' => [['+', $ins[$j]]]];
        }
        return $out;
    }

    /**
     * Changes only, with one paragraph of context on each side: for reports
     * such as silent (untracked) changes. Each change:
     * ['kind' => 'modified'|'added'|'removed', 'before' => text, 'after' => text,
     *  'segs' => word ops, 'context' => preceding unchanged paragraph].
     */
    public static function changes(array $oldParas, array $newParas, int $limit = 200): array
    {
        $red = self::redline($oldParas, $newParas);
        $out = [];
        $prevSame = '';
        foreach ($red as $p) {
            $changed = $p['mark'] !== '=' || count(array_filter($p['segs'], fn($s) => $s[0] !== '=')) > 0;
            if (!$changed) { $prevSame = $p['segs'][0][1]; continue; }
            $before = ''; $after = '';
            foreach ($p['segs'] as [$op, $v]) {
                if ($op !== '+') $before .= $v;
                if ($op !== '-') $after .= $v;
            }
            $out[] = [
                'kind' => $p['mark'] === '+' ? 'added' : ($p['mark'] === '-' ? 'removed' : 'modified'),
                'before' => $before, 'after' => $after, 'segs' => $p['segs'],
                'context' => mb_substr($prevSame, -160),
            ];
            if ($after !== '') $prevSame = $after;
            if (count($out) >= $limit) break;
        }
        return $out;
    }
}
