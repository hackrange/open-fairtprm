<?php
/**
 * Decides whether the bytes that follow the last signature of a PDF are only validation data.
 *
 * Signing services (DocuSign among them) add a last revision after their signature that holds
 * certificates and revocation answers for long-term validation (a /DSS entry in the catalog). That
 * revision is not covered by the signature, and it is harmless. Any other revision after a signature can
 * change what the document shows, which is how forged "signed" copies are made.
 *
 * The answer is yes only when all of this holds (anything that cannot be read counts as no):
 *  - the added bytes parse completely as objects, cross-reference data and trailers;
 *  - the added cross-reference data points only at the added objects (nothing signed is remapped or freed);
 *  - the only signed objects replaced are the catalog, the Info dictionary and the XMP metadata;
 *  - the new catalog equals the signed one except for /DSS, /Extensions and /Metadata, and has a /DSS.
 * Every object that draws the document is reached from the unchanged catalog entries through objects that
 * were not replaced, so the pages, the form and the signatures are what was signed.
 *
 * Pure PHP (zlib for compressed objects); no network, no external program.
 */
class ContractPdfTail
{
    const MAX_TAIL = 2097152;       // 2 MiB of added data at most
    const MAX_INFLATE = 8388608;    // per compressed stream
    const MAX_CHAIN = 64;           // cross-reference sections followed back through the signed part
    const ADDED_KEYS = ['DSS', 'Extensions', 'Metadata'];

    public static function validationOnly(string $pdf, int $coveredTo): bool
    {
        try {
            return self::check($pdf, $coveredTo);
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function check(string $pdf, int $to): bool
    {
        $len = strlen($pdf);
        if ($to <= 0 || $to >= $len || $len - $to > self::MAX_TAIL) return false;
        $t = self::readTail($pdf, $to);
        if (!$t['trailers'] || !$t['objs']) return false;

        // The signed part's own last cross-reference section: every added trailer chain must lead to it.
        $head = substr($pdf, 0, $to);
        if (!preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/', substr($head, -64), $m)) return false;
        $headXref = (int)$m[1];
        $old = self::section($pdf, $headXref, $to);
        $prevSize = (int)($old['trailer']['Size'] ?? 0);
        $root = (string)($old['trailer']['Root'] ?? '');
        if ($prevSize <= 0 || !preg_match('/^(\d+) (\d+) R$/', $root, $rm)) return false;
        $rootNum = (int)$rm[1];

        $prevs = [];
        foreach ($t['trailers'] as $tr) {
            if (isset($tr['XRefStm']) || isset($tr['Encrypt']) !== isset($old['trailer']['Encrypt'])) return false;
            if ((string)($tr['Root'] ?? '') !== $root) return false;
            if (!isset($tr['Prev']) || !ctype_digit((string)$tr['Prev'])) return false;
            $prevs[] = (int)$tr['Prev'];
        }
        // One added section continues the signed chain; any further one continues an added section.
        $sectionAt = array_keys($t['sections']);
        $toHead = 0;
        foreach ($prevs as $p) {
            if ($p === $headXref) $toHead++;
            elseif (!in_array($p, $sectionAt, true)) return false;
        }
        if ($toHead !== 1) return false;

        // Cross-reference entries: only the added objects, at their real places. Nothing signed is remapped or freed.
        foreach ($t['sections'] as $entries) {
            foreach ($entries as $e) {
                [$num, $type, $a, $b] = $e;
                if ($type === 0) { if ($num !== 0) return false; continue; }
                if ($type === 1) { if (($t['plainAt'][$a] ?? -1) !== $num) return false; continue; }
                if ($type === 2) { if (!isset($t['streams'][$a]) || !in_array($num, $t['streams'][$a], true)) return false; continue; }
                return false;
            }
        }

        // Replaced signed objects: the catalog, Info and the metadata stream, nothing else.
        $oldCat = self::resolve($pdf, $to, $headXref, $rootNum);
        if (!is_array($oldCat) || !isset($oldCat['d'])) return false;
        $may = [$rootNum => true];
        foreach ([(string)($old['trailer']['Info'] ?? ''), (string)(is_string($oldCat['d']['Metadata'] ?? null) ? $oldCat['d']['Metadata'] : '')] as $ref) {
            if (preg_match('/^(\d+) \d+ R$/', $ref, $x)) $may[(int)$x[1]] = true;
        }
        foreach ($t['objs'] as $num => $val) {
            if ($num < $prevSize && !isset($may[$num])) return false;
        }

        // The catalog: as signed, plus validation data.
        $newCat = $t['objs'][$rootNum] ?? null;
        if (!is_array($newCat) || !isset($newCat['d']) || !isset($newCat['d']['DSS'])) return false;
        foreach ($oldCat['d'] as $k => $v) {
            if (in_array($k, self::ADDED_KEYS, true)) continue;
            if (!array_key_exists($k, $newCat['d']) || self::canon($newCat['d'][$k]) !== self::canon($v)) return false;
        }
        foreach ($newCat['d'] as $k => $v) {
            if (!array_key_exists($k, $oldCat['d']) && !in_array($k, self::ADDED_KEYS, true)) return false;
        }
        return true;
    }

    // ------------------------------------------------------------------ the added bytes

    /** Reads the added bytes from start to end; throws on anything that is not an object, xref data or a trailer. */
    private static function readTail(string $pdf, int $to): array
    {
        $len = strlen($pdf);
        $out = ['objs' => [], 'plainAt' => [], 'streams' => [], 'sections' => [], 'trailers' => []];
        $p = $to;
        $sawEof = false;
        while (true) {
            $p = self::skip($pdf, $p, $len);
            if ($p >= $len) break;
            if (substr($pdf, $p, 9) === 'startxref') {
                $p += 9;
                $n = self::value($pdf, $p, $len);
                if (!is_string($n) || !ctype_digit($n) || !isset($out['sections'][(int)$n])) throw new RuntimeException('startxref');
                $p = self::skipWs($pdf, $p, $len);
                if (substr($pdf, $p, 5) !== '%%EOF') throw new RuntimeException('eof');
                $p += 5;
                $sawEof = true;
                continue;
            }
            if (substr($pdf, $p, 4) === 'xref') {
                $at = $p;
                [$entries, $trailer, $p] = self::table($pdf, $p, $len);
                $out['sections'][$at] = $entries;
                $out['trailers'][] = $trailer;
                $sawEof = false;
                continue;
            }
            $at = $p;
            [$num, $val, $stream, $p] = self::object($pdf, $p, $len);
            if (isset($out['objs'][$num])) throw new RuntimeException('twice');
            $out['plainAt'][$at] = $num;
            $out['objs'][$num] = $val;
            $type = is_array($val) && isset($val['d']['Type']) ? $val['d']['Type'] : '';
            if ($type === '/ObjStm') {
                $members = self::objStm($val['d'], (string)$stream);
                $out['streams'][$num] = array_keys($members);
                foreach ($members as $mn => $mv) {
                    if (isset($out['objs'][$mn])) throw new RuntimeException('twice');
                    $out['objs'][$mn] = $mv;
                }
            } elseif ($type === '/XRef') {
                $out['sections'][$at] = self::xrefStream($val['d'], (string)$stream);
                $out['trailers'][] = self::plainDict($val['d']);
            }
            $sawEof = false;
        }
        if (!$sawEof) throw new RuntimeException('no eof');
        return $out;
    }

    /** "N G obj <value> [stream] endobj" at $p. Returns [number, value, stream bytes or null, next position]. */
    private static function object(string $s, int $p, int $len): array
    {
        if (!preg_match('/\G(\d{1,10})[ \t\r\n]+(\d{1,5})[ \t\r\n]+obj\b/', $s, $m, 0, $p)) throw new RuntimeException('obj');
        if ((int)$m[2] !== 0) throw new RuntimeException('gen');
        $p += strlen($m[0]);
        $val = self::value($s, $p, $len);
        $p = self::skip($s, $p, $len);
        $stream = null;
        if (substr($s, $p, 6) === 'stream') {
            if (!is_array($val) || !isset($val['d'])) throw new RuntimeException('stream');
            $p += 6;
            if (substr($s, $p, 2) === "\r\n") $p += 2; elseif (($s[$p] ?? '') === "\n") $p += 1; else throw new RuntimeException('stream eol');
            $l = $val['d']['Length'] ?? null;
            if (!is_string($l) || !ctype_digit($l) || (int)$l > self::MAX_TAIL) throw new RuntimeException('length');
            $stream = substr($s, $p, (int)$l);
            $p = self::skipWs($s, $p + (int)$l, $len);
            if (substr($s, $p, 9) !== 'endstream') throw new RuntimeException('endstream');
            $p = self::skip($s, $p + 9, $len);
        }
        if (substr($s, $p, 6) !== 'endobj') throw new RuntimeException('endobj');
        return [(int)$m[1], $val, $stream, $p + 6];
    }

    /** A classic "xref" table and its trailer. Returns [entries, trailer dict, next position]. */
    private static function table(string $s, int $p, int $len): array
    {
        $p += 4;
        $entries = [];
        while (true) {
            $p = self::skipWs($s, $p, $len);
            if (substr($s, $p, 7) === 'trailer') { $p += 7; break; }
            if (!preg_match('/\G(\d{1,10}) (\d{1,7})[ \t]*\r?\n/', $s, $m, 0, $p)) throw new RuntimeException('xref head');
            $p += strlen($m[0]);
            for ($i = 0; $i < (int)$m[2]; $i++) {
                if (!preg_match('/\G(\d{10}) (\d{5}) ([nf])[ \r\n]{2}/', $s, $e, 0, $p)) throw new RuntimeException('xref row');
                $p += 20;
                $entries[] = [(int)$m[1] + $i, $e[3] === 'n' ? 1 : 0, (int)$e[1], (int)$e[2]];
            }
        }
        $d = self::value($s, $p, $len);
        if (!is_array($d) || !isset($d['d'])) throw new RuntimeException('trailer');
        return [$entries, self::plainDict($d['d']), $p];
    }

    /** Top-level trailer entries as plain strings (refs "N G R", numbers), others dropped. */
    private static function plainDict(array $d): array
    {
        $o = [];
        foreach ($d as $k => $v) if (is_string($v)) $o[$k] = $v;
        return $o;
    }

    // ------------------------------------------------------------------ streams

    private static function inflate(array $d, string $raw): string
    {
        $f = $d['Filter'] ?? null;
        if ($f === null) $data = $raw;
        elseif ($f === '/FlateDecode' || (is_array($f) && ($f['a'] ?? null) === ['/FlateDecode'])) {
            $data = @zlib_decode($raw, self::MAX_INFLATE);
            if ($data === false) throw new RuntimeException('inflate');
        } else throw new RuntimeException('filter');
        $parms = $d['DecodeParms'] ?? null;
        if ($parms === null) return $data;
        if (!is_array($parms) || !isset($parms['d'])) throw new RuntimeException('parms');
        $pred = (int)($parms['d']['Predictor'] ?? 1);
        if ($pred === 1) return $data;
        $cols = (int)($parms['d']['Columns'] ?? 1);
        if ($pred < 10 || $cols < 1 || $cols > 64 || (int)($parms['d']['Colors'] ?? 1) !== 1 || (int)($parms['d']['BitsPerComponent'] ?? 8) !== 8) throw new RuntimeException('predictor');
        $out = '';
        $prev = str_repeat("\0", $cols);
        $n = strlen($data);
        if ($n % ($cols + 1) !== 0) throw new RuntimeException('rows');
        for ($i = 0; $i < $n; $i += $cols + 1) {
            $ft = ord($data[$i]);
            $row = substr($data, $i + 1, $cols);
            if ($ft === 2) { for ($j = 0; $j < $cols; $j++) $row[$j] = chr((ord($row[$j]) + ord($prev[$j])) & 255); }
            elseif ($ft === 1) { for ($j = 1; $j < $cols; $j++) $row[$j] = chr((ord($row[$j]) + ord($row[$j - 1])) & 255); }
            elseif ($ft !== 0) throw new RuntimeException('png filter');
            $out .= $row;
            $prev = $row;
        }
        return $out;
    }

    /** Members of an object stream: number => value. */
    private static function objStm(array $d, string $raw): array
    {
        if (isset($d['Extends'])) throw new RuntimeException('extends');
        $data = self::inflate($d, $raw);
        $n = (int)($d['N'] ?? -1);
        $first = (int)($d['First'] ?? -1);
        if ($n < 0 || $n > 5000 || $first < 0 || $first > strlen($data)) throw new RuntimeException('objstm');
        if (!preg_match_all('/\d+/', substr($data, 0, $first), $m) || count($m[0]) !== 2 * $n) throw new RuntimeException('objstm head');
        $out = [];
        $dl = strlen($data);
        for ($i = 0; $i < $n; $i++) {
            $num = (int)$m[0][2 * $i];
            $p = $first + (int)$m[0][2 * $i + 1];
            if ($p >= $dl || isset($out[$num])) throw new RuntimeException('objstm member');
            $out[$num] = self::value($data, $p, $dl);
        }
        return $out;
    }

    /** Entries of a cross-reference stream: [number, type, field 2, field 3]. */
    private static function xrefStream(array $d, string $raw): array
    {
        $data = self::inflate($d, $raw);
        $w = $d['W']['a'] ?? null;
        if (!is_array($w) || count($w) !== 3) throw new RuntimeException('W');
        $w = array_map('intval', $w);
        $rowLen = array_sum($w);
        if ($rowLen < 1 || $rowLen > 24 || $w[1] < 1) throw new RuntimeException('W');
        $size = (int)($d['Size'] ?? 0);
        $index = isset($d['Index']) ? array_map('intval', (array)($d['Index']['a'] ?? [])) : [0, $size];
        if (!$index || count($index) % 2) throw new RuntimeException('Index');
        $entries = [];
        $p = 0;
        $int = function (string $b): int { $v = 0; for ($i = 0, $n = strlen($b); $i < $n; $i++) $v = ($v << 8) | ord($b[$i]); return $v; };
        for ($k = 0; $k < count($index); $k += 2) {
            for ($i = 0; $i < $index[$k + 1]; $i++) {
                if ($p + $rowLen > strlen($data)) throw new RuntimeException('xref short');
                $type = $w[0] ? $int(substr($data, $p, $w[0])) : 1;
                $entries[] = [$index[$k] + $i, $type, $int(substr($data, $p + $w[0], $w[1])), $w[2] ? $int(substr($data, $p + $w[0] + $w[1], $w[2])) : 0];
                $p += $rowLen;
            }
        }
        return $entries;
    }

    // ------------------------------------------------------------------ the signed part

    /** The cross-reference section at $at (table or stream), inside the first $limit bytes: ['entries', 'trailer']. */
    private static function section(string $pdf, int $at, int $limit): array
    {
        if ($at <= 0 || $at >= $limit) throw new RuntimeException('xref place');
        if (substr($pdf, $at, 4) === 'xref') {
            [$entries, $trailer] = self::table($pdf, $at, $limit);
            if (isset($trailer['XRefStm'])) throw new RuntimeException('hybrid');
            return ['entries' => $entries, 'trailer' => $trailer];
        }
        [, $val, $stream] = self::object($pdf, $at, $limit);
        if (!is_array($val) || ($val['d']['Type'] ?? '') !== '/XRef') throw new RuntimeException('xref kind');
        return ['entries' => self::xrefStream($val['d'], (string)$stream), 'trailer' => self::plainDict($val['d'])];
    }

    /** The value of object $num as the signed part defines it (newest section first). */
    private static function resolve(string $pdf, int $limit, int $xrefAt, int $num, int $depth = 0)
    {
        $seen = [];
        for ($i = 0; $i < self::MAX_CHAIN; $i++) {
            if (isset($seen[$xrefAt])) throw new RuntimeException('loop');
            $seen[$xrefAt] = true;
            $sec = self::section($pdf, $xrefAt, $limit);
            foreach ($sec['entries'] as $e) {
                if ($e[0] !== $num) continue;
                if ($e[1] === 1) {
                    [$n, $val] = self::object($pdf, $e[2], $limit);
                    if ($n !== $num) throw new RuntimeException('wrong object');
                    return $val;
                }
                if ($e[1] === 2 && $depth === 0) {
                    [$n, $val, $stream] = self::object($pdf, self::offsetOf($pdf, $limit, $xrefAt, $e[2]), $limit);
                    if ($n !== $e[2] || ($val['d']['Type'] ?? '') !== '/ObjStm') throw new RuntimeException('objstm ref');
                    $members = self::objStm($val['d'], (string)$stream);
                    if (!array_key_exists($num, $members)) throw new RuntimeException('member');
                    return $members[$num];
                }
                throw new RuntimeException('entry');
            }
            $prev = $sec['trailer']['Prev'] ?? null;
            if ($prev === null || !ctype_digit((string)$prev)) break;
            $xrefAt = (int)$prev;
        }
        throw new RuntimeException('not found');
    }

    /** File offset of an uncompressed object, from the signed part's cross-reference chain. */
    private static function offsetOf(string $pdf, int $limit, int $xrefAt, int $num): int
    {
        $seen = [];
        for ($i = 0; $i < self::MAX_CHAIN; $i++) {
            if (isset($seen[$xrefAt])) break;
            $seen[$xrefAt] = true;
            $sec = self::section($pdf, $xrefAt, $limit);
            foreach ($sec['entries'] as $e) if ($e[0] === $num) { if ($e[1] !== 1) throw new RuntimeException('entry'); return $e[2]; }
            $prev = $sec['trailer']['Prev'] ?? null;
            if ($prev === null || !ctype_digit((string)$prev)) break;
            $xrefAt = (int)$prev;
        }
        throw new RuntimeException('not found');
    }

    // ------------------------------------------------------------------ PDF syntax

    private static function skipWs(string $s, int $p, int $len): int
    {
        while ($p < $len && strpos("\0\t\n\f\r ", $s[$p]) !== false) $p++;
        return $p;
    }

    /** White space and comments, except the %%EOF marker. */
    private static function skip(string $s, int $p, int $len): int
    {
        while (true) {
            $p = self::skipWs($s, $p, $len);
            if ($p < $len && $s[$p] === '%' && substr($s, $p, 5) !== '%%EOF') {
                while ($p < $len && $s[$p] !== "\n" && $s[$p] !== "\r") $p++;
                continue;
            }
            return $p;
        }
    }

    /**
     * One PDF value at $p (moved past it). Dictionaries become ['d' => [key => value]], arrays ['a' => [...]],
     * references "N G R", names "/Name", numbers and keywords their text, strings "(...)" or "<...>" as written.
     */
    private static function value(string $s, int &$p, int $len, int $depth = 0)
    {
        if ($depth > 40) throw new RuntimeException('depth');
        $p = self::skip($s, $p, $len);
        if ($p >= $len) throw new RuntimeException('end');
        $c = $s[$p];
        if ($c === '<' && ($s[$p + 1] ?? '') === '<') {
            $p += 2;
            $d = [];
            while (true) {
                $p = self::skip($s, $p, $len);
                if (substr($s, $p, 2) === '>>') { $p += 2; return ['d' => $d]; }
                $k = self::value($s, $p, $len, $depth + 1);
                if (!is_string($k) || ($k[0] ?? '') !== '/') throw new RuntimeException('key');
                $k = substr($k, 1);
                if (array_key_exists($k, $d)) throw new RuntimeException('key twice');
                $d[$k] = self::value($s, $p, $len, $depth + 1);
            }
        }
        if ($c === '[') {
            $p++;
            $a = [];
            while (true) {
                $p = self::skip($s, $p, $len);
                if (($s[$p] ?? '') === ']') { $p++; return ['a' => $a]; }
                $a[] = self::value($s, $p, $len, $depth + 1);
            }
        }
        if ($c === '(') {
            $start = $p;
            $nest = 0;
            for (; $p < $len; $p++) {
                if ($s[$p] === '\\') { $p++; continue; }
                if ($s[$p] === '(') $nest++;
                elseif ($s[$p] === ')' && --$nest === 0) { $p++; return substr($s, $start, $p - $start); }
            }
            throw new RuntimeException('string');
        }
        if ($c === '<') {
            if (!preg_match('/\G<[0-9A-Fa-f\s]*>/', $s, $m, 0, $p)) throw new RuntimeException('hex');
            $p += strlen($m[0]);
            return '<' . strtolower(preg_replace('/\s+/', '', substr($m[0], 1, -1))) . '>';
        }
        if ($c === '/') {
            if (!preg_match('/\G\/[^\x00\t\n\f\r ()<>\[\]{}\/%]*/', $s, $m, 0, $p)) throw new RuntimeException('name');
            $p += strlen($m[0]);
            // #xx escapes would let two spellings of one name differ: refuse them.
            if (strpos($m[0], '#') !== false) throw new RuntimeException('name escape');
            return $m[0];
        }
        if (preg_match('/\G(\d{1,10})[ \t\r\n]+(\d{1,5})[ \t\r\n]+R(?![A-Za-z0-9])/', $s, $m, 0, $p)) {
            $p += strlen($m[0]);
            return (int)$m[1] . ' ' . (int)$m[2] . ' R';
        }
        if (preg_match('/\G[+-]?(?:\d+\.?\d*|\.\d+)/', $s, $m, 0, $p)) { $p += strlen($m[0]); return $m[0]; }
        if (preg_match('/\G(?:true|false|null)(?![A-Za-z0-9])/', $s, $m, 0, $p)) { $p += strlen($m[0]); return $m[0]; }
        throw new RuntimeException('token');
    }

    private static function canon($v): string
    {
        if (is_array($v) && isset($v['d'])) {
            $d = $v['d'];
            ksort($d);
            return '{' . implode(',', array_map(fn($k) => $k . ':' . self::canon($d[$k]), array_keys($d))) . '}';
        }
        if (is_array($v)) return '[' . implode(',', array_map([self::class, 'canon'], $v['a'] ?? [])) . ']';
        return (string)$v;
    }
}
