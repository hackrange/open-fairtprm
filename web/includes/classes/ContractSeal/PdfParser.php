<?php
// ContractSeal: A minimal PDF object parser and incremental update writer. A trait of ContractSeal: methods only; its
// constants and properties stay on the class.

trait ContractSealPdfParser
{
    /** ['offsets' => [num => offset], 'root' => num, 'size' => n, 'startxref' => offset, 'id' => string|null] */
    private function parse(string $pdf): array
    {
        if (!preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/', $pdf, $m)) throw new RuntimeException('contracts.err_sign_pdf');
        $sx = (int)$m[1];
        if (substr($pdf, $sx, 4) !== 'xref') throw new RuntimeException('contracts.err_sign_pdf');
        $offsets = [];
        $root = 0; $size = 0; $id = null;
        $pos = $sx;
        $seen = [];
        while ($pos !== null) {
            if (isset($seen[$pos]) || substr($pdf, $pos, 4) !== 'xref') throw new RuntimeException('contracts.err_sign_pdf');
            $seen[$pos] = true;
            $tAt = strpos($pdf, 'trailer', $pos);
            if ($tAt === false) throw new RuntimeException('contracts.err_sign_pdf');
            $table = substr($pdf, $pos + 4, $tAt - $pos - 4);
            $lines = preg_split('/\r\n|\r|\n/', trim($table));
            $first = 0; $count = 0; $i = 0;
            foreach ($lines as $ln) {
                $ln = trim($ln);
                if ($ln === '') continue;
                if (preg_match('/^(\d+)\s+(\d+)$/', $ln, $mm)) { $first = (int)$mm[1]; $count = (int)$mm[2]; $i = 0; continue; }
                if (preg_match('/^(\d{10})\s+(\d{5})\s+([nf])$/', $ln, $mm)) {
                    $num = $first + $i++;
                    if ($mm[3] === 'n' && !isset($offsets[$num])) $offsets[$num] = (int)$mm[1];
                    elseif (!isset($offsets[$num])) $offsets[$num] = null;
                    continue;
                }
                throw new RuntimeException('contracts.err_sign_pdf');
            }
            $trailer = $this->readDict($pdf, $tAt + 7);
            // Read entries with the string-aware reader: /ID is often a literal
            // string of raw bytes that can contain "]", ")" or "/Prev"-like text.
            if (!$root) $root = (int)($this->refIn($trailer, 'Root') ?? 0);
            $v = $this->valueOf($trailer, 'Size');
            if (!$size && $v !== null && ctype_digit($v)) $size = (int)$v;
            if ($id === null) $id = $this->valueOf($trailer, 'ID');
            if ($this->entrySpan($trailer, 'Encrypt')) throw new RuntimeException('contracts.err_sign_pdf');
            $v = $this->valueOf($trailer, 'Prev');
            $pos = $v !== null && ctype_digit($v) ? (int)$v : null;
        }
        $offsets = array_filter($offsets, fn($o) => $o !== null);
        if (!$root || !$size || !isset($offsets[$root])) throw new RuntimeException('contracts.err_sign_pdf');
        $size = max($size, $offsets ? max(array_keys($offsets)) + 1 : 0);
        return ['pdf' => $pdf, 'offsets' => $offsets, 'root' => $root, 'size' => $size, 'startxref' => $sx, 'id' => $id];
    }

    /** The dictionary text of object $num (no stream objects needed here). */
    private function dictOf(array $doc, int $num): string
    {
        $off = $doc['offsets'][$num] ?? null;
        if ($off === null || !preg_match('/\G\s*' . $num . '\s+(\d+)\s+obj\s*/', $doc['pdf'], $m, 0, $off)) {
            throw new RuntimeException('contracts.err_sign_pdf');
        }
        $start = $off + strlen($m[0]);
        if (substr($doc['pdf'], $start, 2) !== '<<') throw new RuntimeException('contracts.err_sign_pdf');
        return $this->readDict($doc['pdf'], $start);
    }

    /** Raw text of the object $num up to endobj (arrays, dicts). */
    private function rawOf(array $doc, int $num): string
    {
        $off = $doc['offsets'][$num] ?? null;
        if ($off === null || !preg_match('/\G\s*' . $num . '\s+\d+\s+obj\s*/', $doc['pdf'], $m, 0, $off)) {
            throw new RuntimeException('contracts.err_sign_pdf');
        }
        $start = $off + strlen($m[0]);
        $end = strpos($doc['pdf'], 'endobj', $start);
        if ($end === false) throw new RuntimeException('contracts.err_sign_pdf');
        $raw = trim(substr($doc['pdf'], $start, $end - $start));
        if (str_contains($raw, 'stream')) throw new RuntimeException('contracts.err_sign_pdf');
        return $raw;
    }

    /** The balanced << ... >> starting at or after $from. Strings and hex strings are skipped. */
    private function readDict(string $s, int $from): string
    {
        $start = strpos($s, '<<', $from);
        if ($start === false) throw new RuntimeException('contracts.err_sign_pdf');
        $depth = 0; $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === '(') {
                $par = 1;
                for ($i++; $i < $len && $par > 0; $i++) {
                    if ($s[$i] === '\\') { $i++; continue; }
                    if ($s[$i] === '(') $par++;
                    elseif ($s[$i] === ')') $par--;
                }
                $i--;
                continue;
            }
            if ($ch === '<' && ($s[$i + 1] ?? '') === '<') { $depth++; $i++; continue; }
            if ($ch === '>' && ($s[$i + 1] ?? '') === '>') {
                $depth--; $i++;
                if ($depth === 0) return substr($s, $start, $i - $start + 1);
                continue;
            }
            if ($ch === '<') { $e = strpos($s, '>', $i); if ($e === false) break; $i = $e; continue; }
        }
        throw new RuntimeException('contracts.err_sign_pdf');
    }

    /** Object number of "/Key n 0 R" at the top level of a dict. */
    private function refIn(string $dict, string $key): ?int
    {
        $v = $this->valueOf($dict, $key);
        return $v !== null && preg_match('/^(\d+)\s+\d+\s+R$/', $v, $m) ? (int)$m[1] : null;
    }

    /** Raw value of a top-level key, or null. */
    private function valueOf(string $dict, string $key): ?string
    {
        $span = $this->entrySpan($dict, $key);
        return $span ? trim(substr($dict, $span[1], $span[2] - $span[1])) : null;
    }

    /** [key start, value start, value end] of a top-level entry, or null. */
    private function entrySpan(string $dict, string $key): ?array
    {
        $len = strlen($dict);
        $depth = 0; $arr = 0;
        for ($i = 0; $i < $len; $i++) {
            $ch = $dict[$i];
            if ($ch === '(') {
                $par = 1;
                for ($i++; $i < $len && $par > 0; $i++) {
                    if ($dict[$i] === '\\') { $i++; continue; }
                    if ($dict[$i] === '(') $par++; elseif ($dict[$i] === ')') $par--;
                }
                $i--; continue;
            }
            if ($ch === '<' && ($dict[$i + 1] ?? '') === '<') { $depth++; $i++; continue; }
            if ($ch === '>' && ($dict[$i + 1] ?? '') === '>') { $depth--; $i++; continue; }
            if ($ch === '<') { $e = strpos($dict, '>', $i); if ($e === false) return null; $i = $e; continue; }
            if ($ch === '[') { $arr++; continue; }
            if ($ch === ']') { $arr--; continue; }
            if ($ch === '/' && $depth === 1 && $arr === 0) {
                if (!preg_match('/\G\/([^\s\/<>\[\]()]+)/', $dict, $m, 0, $i)) continue;
                $name = $m[1];
                $vStart = $i + strlen($m[0]);
                $vEnd = $this->valueEnd($dict, $vStart);
                if ($name === $key) return [$i, $vStart, $vEnd];
                $i = $vEnd - 1;
            }
        }
        return null;
    }

    /** End offset of the value starting at $p (after skipping whitespace). */
    private function valueEnd(string $s, int $p): int
    {
        $len = strlen($s);
        while ($p < $len && ctype_space($s[$p])) $p++;
        if ($p >= $len) return $p;
        $ch = $s[$p];
        if ($ch === '<' && ($s[$p + 1] ?? '') === '<') return $p + strlen($this->readDict($s, $p));
        if ($ch === '<') return (int)strpos($s, '>', $p) + 1;
        if ($ch === '(') {
            $par = 0;
            for ($i = $p; $i < $len; $i++) {
                if ($s[$i] === '\\') { $i++; continue; }
                if ($s[$i] === '(') $par++;
                elseif ($s[$i] === ')' && --$par === 0) return $i + 1;
            }
            return $len;
        }
        if ($ch === '[') {
            $d = 0;
            for ($i = $p; $i < $len; $i++) {
                $c = $s[$i];
                if ($c === '(') { $i = $this->valueEnd($s, $i) - 1; continue; }
                if ($c === '<') { $i = $this->valueEnd($s, $i) - 1; continue; }
                if ($c === '[') $d++;
                elseif ($c === ']' && --$d === 0) return $i + 1;
            }
            return $len;
        }
        if ($ch === '/') {
            preg_match('/\G\/[^\s\/<>\[\]()]*/', $s, $m, 0, $p);
            return $p + strlen($m[0]);
        }
        if (preg_match('/\G\d+\s+\d+\s+R\b/', $s, $m, 0, $p)) return $p + strlen($m[0]);
        preg_match('/\G[^\s\/<>\[\]()]+/', $s, $m, 0, $p);
        return $p + strlen($m[0] ?? 'x');
    }

    /** The dict with /Key set to $value (replaced or added). */
    private function withEntry(string $dict, string $key, string $value): string
    {
        $span = $this->entrySpan($dict, $key);
        if ($span) return substr($dict, 0, $span[0]) . '/' . $key . ' ' . $value . substr($dict, $span[2]);
        return substr($dict, 0, -2) . ' /' . $key . ' ' . $value . ' >>';
    }

    /** Leaf page object numbers in order. */
    private function leafPages(array $doc, int $node, int $depth = 0): array
    {
        if ($depth > 64) throw new RuntimeException('contracts.err_sign_pdf');
        $d = $this->dictOf($doc, $node);
        $type = $this->valueOf($d, 'Type');
        if ($type === '/Page') return [$node];
        $kids = $this->valueOf($d, 'Kids');
        if ($kids === null) return [];
        if (preg_match('/^(\d+)\s+\d+\s+R$/', $kids, $m)) $kids = $this->rawOf($doc, (int)$m[1]);
        preg_match_all('/(\d+)\s+\d+\s+R/', $kids, $mm);
        $out = [];
        foreach ($mm[1] as $k) foreach ($this->leafPages($doc, (int)$k, $depth + 1) as $p) $out[] = $p;
        return $out;
    }

    /** Add the widget to the page's /Annots (page or its Annots array object goes into $objs). */
    private function addAnnot(array $doc, int $page, int $widget, array &$objs): void
    {
        $pd = $objs[$page] ?? $this->dictOf($doc, $page);
        $annots = $this->valueOf($pd, 'Annots');
        $ref = $widget . ' 0 R';
        if ($annots === null) {
            $objs[$page] = $this->withEntry($pd, 'Annots', '[' . $ref . ']');
        } elseif (preg_match('/^(\d+)\s+\d+\s+R$/', $annots, $m)) {
            $num = (int)$m[1];
            $arr = $objs[$num] ?? $this->rawOf($doc, $num);
            $objs[$num] = rtrim(substr(trim($arr), 0, -1)) . ' ' . $ref . ']';
        } else {
            $objs[$page] = $this->withEntry($pd, 'Annots', rtrim(substr($annots, 0, -1)) . ' ' . $ref . ']');
        }
    }

    /** Append an incremental update with $objs (num => body). */
    private function appendUpdate(string $pdf, array $doc, array $objs, int $newSize): string
    {
        ksort($objs);
        $out = $pdf;
        if (substr($out, -1) !== "\n") $out .= "\n";
        $offs = [];
        foreach ($objs as $num => $body) {
            $offs[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n";
        // One subsection per run of consecutive numbers.
        $nums = array_keys($offs);
        $runs = [];
        foreach ($nums as $nm) {
            if ($runs && end($runs)[1] + 1 === $nm) { $runs[key($runs)][1] = $nm; continue; }
            $runs[] = [$nm, $nm];
        }
        foreach ($runs as [$a, $b]) {
            $out .= $a . ' ' . ($b - $a + 1) . "\n";
            for ($k = $a; $k <= $b; $k++) $out .= sprintf("%010d 00000 n \n", $offs[$k]);
        }
        $out .= 'trailer' . "\n" . '<< /Size ' . max($newSize, $doc['size']) . ' /Root ' . $doc['root'] . ' 0 R /Prev ' . $doc['startxref']
            . ($doc['id'] !== null ? ' /ID ' . $doc['id'] : '') . " >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $out;
    }

    /** A PDF text string (UTF-16BE with BOM when not plain ASCII). */
    public static function pdfString(string $s): string
    {
        if (preg_match('/^[\x20-\x7e]*$/', $s)) {
            return '(' . strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
        }
        return '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>';
    }
}
