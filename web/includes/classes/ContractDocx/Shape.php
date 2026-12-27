<?php
/**
 * ContractDocx: the shape a document from the browser editor must have. A trait of ContractDocx.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * trackedOnly() compares what two files say and leaves out what says nothing (marks of the spelling checker, column
 * widths, how text is cut into runs). Whatever it leaves out must really say nothing: this check refuses content put
 * into such a place, and change marks where Word does not look for them.
 */
trait ContractDocxShape
{
    /** Elements that never hold anything. */
    private const SHAPE_EMPTY = ['proofErr', 'lastRenderedPageBreak', 'commentRangeStart', 'commentRangeEnd', 'commentReference', 'tab', 'cr', 'br',
        'noBreakHyphen', 'softHyphen', 'gridCol', 'bookmarkStart', 'bookmarkEnd', 'b', 'i', 'vanish', 'webHidden', 'specVanish', 'vMerge', 'gridSpan'];
    /** Elements that hold text and nothing else. */
    private const SHAPE_TEXT = ['t', 'delText', 'instrText', 'delInstrText'];
    /** Properties, and what they may stand in. At most one of a kind, before everything they describe. */
    private const SHAPE_PROPS = ['rPr' => ['r', 'pPr', 'rPrChange', 'sdtPr', 'sdtEndPr', 'ctrlPr', 'ins', 'del'], 'pPr' => ['p', 'pPrChange'], 'trPr' => ['tr', 'trPrChange'],
        'tcPr' => ['tc', 'tcPrChange'], 'tblPr' => ['tbl', 'tblPrChange'], 'tblPrEx' => ['tr', 'tblPrExChange'], 'tblGrid' => ['tbl', 'tblGridChange'], 'sectPr' => ['body', 'pPr', 'sectPrChange']];
    /** Marks that may stand before the properties of a table or a row. */
    private const SHAPE_RANGES = ['bookmarkStart', 'bookmarkEnd', 'commentRangeStart', 'commentRangeEnd', 'permStart', 'permEnd', 'proofErr'];

    /** Refuse a text or comment part whose shape could hide something from the comparison. */
    private static function shape(DOMDocument $d): void
    {
        $bad = fn() => throw new ContractDocxException('contracts.ed_err_content');
        foreach (self::xp($d)->query('//*') as $e) {
            $up = $e->parentNode instanceof DOMElement ? $e->parentNode : null;
            foreach ($e->attributes as $a) {
                // Instructions to skip or need parts of the file belong on the root (rootSame).
                if ($up && $a->namespaceURI === self::MC) $bad();
                if ($a->namespaceURI !== self::W && in_array($a->nodeName, ['w:author', 'w:id', 'w:date', 'w:val'], true)) $bad();
            }
            if ($e->namespaceURI !== self::W) continue;
            $ln = $e->localName; $in = $up ? $up->localName : '';
            if (in_array($ln, self::SHAPE_EMPTY, true)) {
                if ($e->firstElementChild || trim($e->textContent) !== '') $bad();
                if (str_starts_with($ln, 'comment') && (isset(self::SHAPE_PROPS[$in]) || ($ln === 'commentReference') !== ($in === 'r'))) $bad();
            } elseif (in_array($ln, self::SHAPE_TEXT, true)) {
                self::shapeText($e, $in, $bad);
            } elseif (isset(self::SHAPE_PROPS[$ln])) {
                self::shapeProps($e, $ln, $in, $bad);
            } elseif (in_array($ln, ['ins', 'del', 'moveFrom', 'moveTo'], true)) {
                if (!$e->hasAttributeNS(self::W, 'author')) $bad();
                if (isset(self::SHAPE_PROPS[$in])) {
                    // On the mark of a paragraph or on a row, and an empty note there.
                    $mark = $in === 'rPr' && $up->parentNode->localName === 'pPr' && $up->parentNode->parentNode->localName === 'p';
                    if ((!$mark && $in !== 'trPr') || $e->firstElementChild || trim($e->textContent) !== '') $bad();
                }
            } elseif (str_ends_with($ln, 'Change') && $ln !== 'numberingChange') {
                $what = substr($ln, 0, -6); $n = 0;
                if ($in !== $what || !$e->hasAttributeNS(self::W, 'author') && $ln !== 'tblGridChange') $bad();
                foreach ($e->childNodes as $k) if ($k instanceof DOMElement && ($k->localName !== $what || ++$n > 1)) $bad();
            } elseif ($ln === 'r') {
                foreach ($e->childNodes as $k) if ($k instanceof DOMText && trim($k->data) !== '') $bad();
            }
        }
    }

    /** Is this change around text in a paragraph, and not around paragraphs or rows? */
    private static function inLine(DOMElement $e): bool
    {
        foreach ($e->childNodes as $k) {
            if ($k instanceof DOMElement && $k->namespaceURI === self::W && in_array($k->localName, ['p', 'tbl', 'tr', 'tc', 'sectPr', 'pPr', 'rPr', 'trPr', 'tcPr', 'tblPr', 'tblGrid'], true)) return false;
        }
        for ($p = $e->parentNode; $p instanceof DOMElement; $p = $p->parentNode) {
            if ($p->namespaceURI !== self::W) continue;
            if ($p->localName === 'p') return true;
            if (in_array($p->localName, ['tc', 'tr', 'tbl', 'body', 'txbxContent'], true)) return false;
        }
        return false;
    }

    /** Is there anything in this paragraph besides its settings and marks without content? */
    private static function holdsMore(DOMElement $p): bool
    {
        foreach ($p->childNodes as $k) if ($k instanceof DOMElement && $k->localName !== 'pPr' && !in_array($k->localName, self::SHAPE_RANGES, true)) return true;
        return false;
    }

    /**
     * Does a paragraph with these settings stay in the flow of the text, on the page and in line? The editor offers
     * alignment, indents, spacing, lists, borders and styles; frames it does not, and no indent leaves the page.
     */
    private static function calm(?DOMElement $pPr): bool
    {
        if (!$pPr) return true;
        foreach ($pPr->childNodes as $k) {
            if (!$k instanceof DOMElement) continue;
            if (in_array($k->localName, ['framePr', 'textDirection', 'textboxTightWrap', 'cnfStyle', 'divId'], true)) return false;
            if (!in_array($k->localName, ['ind', 'spacing'], true)) continue;
            foreach ($k->attributes as $a) {
                if (in_array($a->localName, ['left', 'right', 'start', 'end', 'firstLine', 'hanging', 'before', 'after', 'line'], true)
                    && (!is_numeric($a->value) || (float)$a->value > 14400 || (float)$a->value < ($k->localName === 'ind' ? -1440 : 0))) return false;
            }
        }
        return true;
    }

    /** The settings of a paragraph, without those of its mark and of a section that ends there. */
    private static function settings(?DOMElement $pPr): string
    {
        if (!$pPr) return '';
        $c = $pPr->cloneNode(true);
        foreach (iterator_to_array($c->childNodes) as $k) if ($k instanceof DOMElement && in_array($k->localName, ['rPr', 'sectPr'], true)) $c->removeChild($k);
        return self::props($c, []);
    }

    private static function shapeText(DOMElement $e, string $in, callable $bad): void
    {
        if ($in !== 'r' || $e->firstElementChild) $bad();
        // Deleted text is written as such, and only that: other text would show, or not show, against its mark.
        for ($p = $e->parentNode; $p instanceof DOMElement && $p->localName !== 'p' && $p->localName !== 'del'; $p = $p->parentNode);
        $del = $p instanceof DOMElement && $p->localName === 'del' && $p->namespaceURI === self::W;
        if ($del !== str_starts_with($e->localName, 'del')) $bad();
    }

    private static function shapeProps(DOMElement $e, string $ln, string $in, callable $bad): void
    {
        if (!in_array($in, self::SHAPE_PROPS[$ln], true)) $bad();
        // In a tracked change only that of a formula's own marks.
        if (in_array($in, ['ins', 'del'], true) && $e->parentNode->parentNode->localName !== 'ctrlPr') $bad();
        if ($ln === 'tblGrid') {
            foreach ($e->childNodes as $k) if ($k instanceof DOMElement ? !in_array($k->localName, ['gridCol', 'tblGridChange'], true) : trim($k->textContent) !== '') $bad();
        }
        // What may stand before it: nothing, or marks without content; in a paragraph's or a content control's list, and in the body, anything.
        $before = ['tbl' => array_merge(self::SHAPE_RANGES, ['tblPr']), 'tr' => array_merge(self::SHAPE_RANGES, ['tblPrEx', 'trPr'])][$in] ?? [];
        $any = in_array($in, ['pPr', 'body', 'sdtPr'], true);
        for ($k = $e->previousElementSibling; $k; $k = $k->previousElementSibling) {
            if ($k->namespaceURI !== self::W && $in !== 'pPr') continue; // a formula has properties of its own, of the same name
            if ($k->localName === $ln || (!$any && !in_array($k->localName, $before, true))) $bad();
        }
        if ($in === 'body' && $e->nextElementSibling) $bad();
        if ($ln === 'sectPr' || $ln === 'tblGrid') return;
        $have = [];
        foreach ($e->childNodes as $k) {
            if (!$k instanceof DOMElement) { if (trim($k->textContent) !== '' && !$k instanceof DOMComment) $bad(); continue; }
            $n = $k->namespaceURI . '|' . $k->localName;
            // Said twice, the last one counts: which one that is would not show.
            if (isset($have[$n]) && $ln !== 'trPr') $bad();
            $have[$n] = true;
        }
    }

    /** The root may not tell Word to skip, or to insist on, other parts of the file than before. */
    private static function rootSame(DOMDocument $old, DOMDocument $new): void
    {
        $rules = function (DOMElement $r): array {
            $out = [];
            foreach ($r->attributes as $a) {
                if ($a->namespaceURI !== self::MC) continue;
                foreach (preg_split('/\s+/', trim($a->value)) as $p) if ($p !== '') $out[$a->localName . '|' . ($p === '*' ? $p : (string)$r->lookupNamespaceURI(explode(':', $p)[0]))] = true;
            }
            return $out;
        };
        if ($old->documentElement->localName !== $new->documentElement->localName || $new->documentElement->namespaceURI !== $old->documentElement->namespaceURI) throw new ContractDocxException('contracts.ed_err_content');
        foreach (array_keys(array_diff_key($rules($new->documentElement), $rules($old->documentElement))) as $k) {
            if (!preg_match('~^Ignorable\|http://schemas\.microsoft\.com/office/word/20\d\d/~', $k)) throw new ContractDocxException('contracts.ed_err_content');
        }
    }

    /**
     * The part as it was compared. Column widths are left out there, so the result keeps those of the version (no table
     * can be added or taken away); and spaces at the ends of a text count, so they are marked: Word drops them otherwise.
     */
    private static function asCompared(string $old, string $new): string
    {
        $d = self::dom($new);
        foreach (self::xp($d)->query('//w:t | //w:delText') as $t) {
            if ($t->textContent !== trim($t->textContent, " \t\r\n")) $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        }
        $grids = fn(DOMDocument $d) => array_map(fn($t) => self::xp($d)->query('./w:tblGrid', $t)->item(0), iterator_to_array(self::xp($d)->query('//w:tbl')));
        $a = $grids(self::dom($old)); $b = $grids($d);
        if (count($a) !== count($b)) throw new ContractDocxException('contracts.ed_err_untracked');
        $tables = self::xp($d)->query('//w:tbl');
        foreach ($b as $i => $g) {
            $was = $a[$i] ? $d->importNode($a[$i], true) : null;
            if ($g && $was) $g->parentNode->replaceChild($was, $g);
            elseif ($g) $g->parentNode->removeChild($g);
            elseif ($was) { $t = $tables->item($i); $pr = self::xp($d)->query('./w:tblPr', $t)->item(0); $t->insertBefore($was, $pr ? $pr->nextSibling : $t->firstChild); }
        }
        return (string)$d->saveXML();
    }
}
