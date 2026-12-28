<?php
// ContractDocx: fields of a template, written in the text as {{name}}. A trait of ContractDocx: methods only.

trait ContractDocxFields
{
    private const FIELD = '/\{\{\s*([a-z][a-z0-9_]{0,40})\s*\}\}/';
    /** A signature tag of an e-signature service (ContractSignSpots), not a field. */
    private const SIGN_TAG = '/\{\{[^{}]*_es_:[^{}]*\}\}/';

    /** Does Word take a text of this document from its properties or a data part? It would show that one, not what we fill in. */
    public static function hasBoundText(string $bytes): bool
    {
        $found = false;
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$found) {
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $x = new DOMXPath(self::dom((string)self::part($z, $n)));
                if ($x->query('//*[local-name() = "dataBinding"]')->length) $found = true;
            }
            return null;
        });
        return $found;
    }

    /** Names of the fields in this document, each once, in reading order. */
    public static function fieldNames(string $bytes): array
    {
        $found = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$found) {
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                foreach (self::fieldParagraphs(self::dom((string)self::part($z, $n))) as $nodes) {
                    $text = implode('', array_map(fn($t) => $t->nodeValue, $nodes));
                    if (preg_match_all(self::FIELD, $text, $m)) foreach ($m[1] as $f) $found[$f] = true;
                    // Something that looks like a field and is none would go out as it is.
                    if (preg_match('/\{\{|\}\}/', (string)preg_replace([self::FIELD, self::SIGN_TAG], '', $text))) $found['?'] = true;
                }
            }
            return null;
        });
        return array_map('strval', array_keys($found));
    }

    /**
     * The document with every field replaced. A value goes in as the text of the run where the field starts, never as
     * markup. A field without a value is an error: nothing half filled leaves here.
     */
    public static function fillFields(string $bytes, array $values): string
    {
        return self::rewrite($bytes, function (ZipArchive $z, array $names) use ($values) {
            $put = [];
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $d = self::dom((string)self::part($z, $n)); $was = false;
                foreach (self::fieldParagraphs($d) as $nodes) {
                    $text = implode('', array_map(fn($t) => $t->nodeValue, $nodes));
                    if (!preg_match_all(self::FIELD, $text, $m, PREG_OFFSET_CAPTURE)) continue;
                    // Last one first: what stands before it keeps its place.
                    for ($i = count($m[0]) - 1; $i >= 0; $i--) {
                        $f = $m[1][$i][0];
                        if (!isset($values[$f]) || !is_string($values[$f]) || $values[$f] === '') throw new ContractDocxException('contracts.nda_err_field');
                        self::replaceIn($nodes, $m[0][$i][1], strlen($m[0][$i][0]), $values[$f]);
                    }
                    $was = true;
                }
                if ($was) $put[$n] = (string)$d->saveXML();
            }
            return $put;
        });
    }

    /**
     * What the file says, whatever the packing: a digest over the names and bytes of its parts. Two files made from the
     * same template and values have the same one, although a ZIP file also holds the time it was written.
     */
    public static function contentDigest(string $bytes): string
    {
        $all = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$all) {
            foreach ($names as $n) if (!str_ends_with($n, '/')) $all[] = hash('sha256', $n) . hash('sha256', (string)self::part($z, $n));
            return null;
        });
        sort($all, SORT_STRING);
        return hash('sha256', implode('', $all));
    }

    /** The text nodes of each paragraph; those of a text box inside it belong to its own paragraphs. */
    private static function fieldParagraphs(DOMDocument $d): array
    {
        $x = self::xp($d); $out = [];
        foreach ($x->query('//w:p') as $p) {
            $nodes = [];
            foreach ($x->query('.//w:t', $p) as $t) {
                for ($up = $t->parentNode; $up && !($up instanceof DOMElement && $up->localName === 'p' && $up->namespaceURI === self::W); $up = $up->parentNode);
                if ($up && $up->isSameNode($p)) $nodes[] = $t;
            }
            if ($nodes) $out[] = $nodes;
        }
        return $out;
    }

    private static function replaceIn(array $nodes, int $at, int $len, string $value): void
    {
        $pos = 0; $end = $at + $len; $first = true;
        foreach ($nodes as $t) {
            $s = $t->nodeValue; $l = strlen($s); $from = max($at, $pos); $to = min($end, $pos + $l);
            if ($from < $to) {
                $t->textContent = substr($s, 0, $from - $pos) . ($first ? $value : '') . substr($s, $to - $pos);
                $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                $first = false;
            }
            $pos += $l;
        }
    }
}
