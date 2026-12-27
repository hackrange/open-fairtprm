<?php
/**
 * ContractDocx: what the PDF of a Word file prints, compared with the text we read in the file.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A Word file can hold text that only shows when it is laid out: the result of a field, the label of a list, a chart,
 * imported content. Everything else in contract management works with the text of the file, so the words that only one
 * of the two has are listed for a person to look at before the PDF is signed. Part of ContractDocx (a trait).
 */
trait ContractDocxPrinted
{
    /** Labels that analyze() puts before the text of these parts. */
    private static array $partLabels = ['[Headers]', '[Footers]', '[Footnotes]', '[Endnotes]'];

    /** Numbers and signs that lists and pages add by themselves, with the usual words before them. */
    private const OWN_MARK = '/^(?:\(?(?:\d{1,3}(?:\.\d{1,3})*|[a-z]|[ivxl]{1,7})[.):]*|[\p{S}\p{P}\p{Co}]+|(?:section|article|exhibit|schedule|annex|appendix|clause|part)[.:]?)$/u';

    /**
     * $words: the words of the PDF in reading order. Returns ['extra' => phrases only the PDF has, 'missing' => phrases
     * only the file has, 'art' => text drawn as a picture (WordArt, watermarks)]; all empty when both say the same.
     */
    public static function printedDiff(string $docx, array $words): array
    {
        $f = tempnam(sys_get_temp_dir(), 'pr_');
        try {
            file_put_contents($f, $docx);
            $text = self::analyze($f)['accepted'];
            $art = self::drawnText($f);
        } finally {
            @unlink($f);
        }
        $at = array_filter(array_map(fn($l) => array_search($l, $text, true), self::$partLabels), 'is_int');
        $cut = $at ? min($at) : count($text);
        $body = self::tokens(array_slice($text, 0, $cut));
        $rest = array_count_values(self::tokens(array_diff(array_slice($text, $cut), self::$partLabels)));
        $notes = (bool)array_intersect(['[Footnotes]', '[Endnotes]'], $text);
        $need = array_count_values($body);
        $pdf = self::tokens($words);
        $take = function (string $w) use (&$need): bool {
            if (($need[$w] ?? 0) < 1) return false;
            $need[$w]--;
            return true;
        };
        $left = [];
        for ($i = 0, $n = count($pdf); $i < $n; $i++) {
            $w = $pdf[$i];
            // A word that was broken at the end of a line comes in two pieces.
            if ($i + 1 < $n && preg_match('~[-/]$~', $w) && $take($w . $pdf[$i + 1])) { $i++; continue; }
            if (!$take($w)) $left[$i] = $w;
        }
        foreach (array_keys($left) as $i) {
            if (!isset($left[$i])) continue;
            $w = $left[$i];
            for ($k = 1, $j = $w; $k <= 4 && isset($left[$i + $k]); $k++) {
                $j .= $left[$i + $k];
                if ($take($j)) { for (; $k >= 0; $k--) unset($left[$i + $k]); continue 2; }
            }
            // "1.Purpose", or a footnote number behind a word.
            if (preg_match('/^\(?(?:\d{1,3}(?:\.\d{1,3})*|[a-zA-Z]|[ivxIVX]{1,6})[.)]+(.+)$/u', $w, $m) && $take($m[1])) { unset($left[$i]); continue; }
            if ($notes && preg_match('/^(.*\D)\d{1,3}(\p{P}*)$/u', $w, $m) && $take($m[1] . $m[2])) { unset($left[$i]); continue; }
            for ($k = 1, $len = mb_strlen($w); $k < $len && $len < 60; $k++) {
                $a = mb_substr($w, 0, $k); $b = mb_substr($w, $k);
                if (($need[$a] ?? 0) > 0 && ($need[$b] ?? 0) > ($a === $b ? 1 : 0)) { $need[$a]--; $need[$b]--; unset($left[$i]); break; }
            }
        }
        // What the file has and the PDF does not, in its order (the last ones of each word).
        $missing = [];
        for ($i = count($body) - 1; $i >= 0; $i--) if (($need[$body[$i]] ?? 0) > 0 && preg_match('/[\p{L}\p{N}]/u', $body[$i])) { $need[$body[$i]]--; $missing[$i] = $body[$i]; }
        ksort($missing);
        // Page and list numbers are expected, unless a number of the text is gone: "30" may have become "90".
        // Two words of a footer with a tab between them can be one word in our text.
        $joined = implode(' ', array_keys($rest));
        $number = (bool)preg_grep('/\d/', $missing);
        foreach ($left as $i => $w) {
            if (isset($rest[$w]) || (mb_strlen($w) > 2 && preg_match('/\p{L}/u', $w) && preg_match('/(?:^| )' . preg_quote($w, '/') . '|' . preg_quote($w, '/') . '(?: |$)/u', $joined)) || (preg_match(self::OWN_MARK, $w) && !($number && preg_match('/\d/', $w)))) unset($left[$i]);
        }
        return ['extra' => self::phrases($left), 'missing' => self::phrases($missing), 'art' => $art];
    }

    private static function tokens(array $text): array
    {
        $s = Normalizer::normalize(mb_scrub(implode(' ', $text), 'UTF-8'), Normalizer::FORM_KC) ?: '';
        $s = preg_replace('/[\x{AD}\x{200B}-\x{200F}\x{2060}\x{FEFF}]+/u', '', $s);
        // Capitals can come from a style.
        return preg_split('/\s+/u', strtr(mb_strtolower($s, 'UTF-8'), ["\u{2010}" => '-', "\u{2011}" => '-']), -1, PREG_SPLIT_NO_EMPTY);
    }

    /** Words by position => the phrases they make, the first 40. */
    private static function phrases(array $w): array
    {
        $out = []; $last = null;
        foreach ($w as $i => $x) {
            if ($last !== null && $i === $last + 1) $out[count($out) - 1] .= ' ' . $x; else $out[] = $x;
            $last = $i;
        }
        return array_map(fn($p) => mb_substr($p, 0, 300), array_slice($out, 0, 40));
    }

    /** Text that is drawn as shapes: no reader of the PDF's text finds it. */
    private static function drawnText(string $path): array
    {
        $z = new ZipArchive(); $out = [];
        if ($z->open($path) !== true) throw new ContractDocxException('contracts.err_corrupt');
        try {
            for ($i = 0; $i < $z->numFiles; $i++) {
                $n = (string)$z->getNameIndex($i);
                if (!preg_match('~^word/.*\.xml$~i', $n) || stripos(str_replace("\0", '', (string)self::part($z, $n)), 'textpath') === false) continue;
                foreach ((new DOMXPath(self::dom((string)self::part($z, $n))))->query('//*[local-name()="textpath"]') as $e) $out[] = mb_substr(trim($e->getAttribute('string')), 0, 300);
            }
        } finally {
            $z->close();
        }
        return array_slice(array_values(array_unique(array_filter($out, 'strlen'))), 0, 20);
    }
}
