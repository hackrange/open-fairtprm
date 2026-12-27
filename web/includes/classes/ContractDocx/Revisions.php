<?php
// ContractDocx: Flattening, accepting and retagging revisions, applying edits and inserting clauses. A trait of
// ContractDocx: methods only; its constants and properties stay on the class.

trait ContractDocxRevisions
{
    /**
     * The document with every tracked change accepted and change tracking
     * switched off, everything else (styles, numbering, headers, images,
     * comments, hidden text) kept as it is. Used as the clean input for a
     * formatting-preserving compare and for a clean PDF; the stored version
     * itself is never changed. Same package limits as analyze().
     *
     * External references are neutralized so rendering the copy cannot make
     * the server fetch anything: external non-hyperlink relationships (linked
     * images, attached templates, linked objects) point at about:blank, and
     * fields that pull outside content (INCLUDETEXT, INCLUDEPICTURE, DDE,
     * LINK, IMPORT) lose their instruction but keep their last shown result.
     */
    public static function flatten(string $bytes): string
    {
        $src = tempnam(sys_get_temp_dir(), 'cfl_');
        $dst = tempnam(sys_get_temp_dir(), 'cfl_');
        try {
            file_put_contents($src, $bytes);
            $z = new ZipArchive();
            if ($z->open($src, ZipArchive::RDONLY) !== true) throw new ContractDocxException('contracts.err_corrupt');
            if ($z->numFiles > self::MAX_ENTRIES) throw new ContractDocxException('contracts.err_too_large');
            $names = []; $total = 0;
            for ($i = 0; $i < $z->numFiles; $i++) {
                $st = $z->statIndex($i);
                if (!$st) throw new ContractDocxException('contracts.err_corrupt');
                $total += (int)$st['size'];
                $names[] = (string)$st['name'];
            }
            if ($total > self::MAX_TOTAL) throw new ContractDocxException('contracts.err_too_large');
            $ct = self::part($z, '[Content_Types].xml') ?? '';
            if (in_array('word/vbaProject.bin', $names, true) || stripos($ct, 'macroEnabled') !== false) {
                throw new ContractDocxException('contracts.err_macros');
            }
            $fix = array_flip(self::revisionParts($names));
            $out = new ZipArchive();
            if ($out->open($dst, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write flattened copy');
            foreach ($names as $n) {
                if (substr($n, -1) === '/') continue;
                $data = self::part($z, $n);
                if ($data === null) continue;
                if (isset($fix[$n])) $data = self::neutralizeFields(self::acceptAll($data));
                elseif ($n === 'word/settings.xml') $data = self::trackingOff($data);
                elseif (substr($n, -5) === '.rels') $data = self::neutralizeRels($data);
                $out->addFromString($n, $data);
            }
            $z->close();
            $out->close();
            return (string)file_get_contents($dst);
        } finally {
            @unlink($src);
            @unlink($dst);
        }
    }

    /** Accept every revision in one WordprocessingML part. */
    private static function acceptAll(string $xml): string
    {
        if (strpos($xml, ':ins') === false && strpos($xml, ':del') === false && strpos($xml, 'Change') === false
            && strpos($xml, ':move') === false && strpos($xml, ':cell') === false) {
            return $xml;
        }
        $d = self::dom($xml);
        $x = self::xp($d);
        $remove = function (string $q) use ($x) {
            foreach (iterator_to_array($x->query($q)) as $n) {
                if ($n->parentNode) $n->parentNode->removeChild($n);
            }
        };
        $unwrap = function (string $q) use ($x) {
            foreach (iterator_to_array($x->query($q)) as $n) {
                $p = $n->parentNode;
                if (!$p) continue;
                while ($n->firstChild) $p->insertBefore($n->firstChild, $n);
                $p->removeChild($n);
            }
        };
        // Deleted table rows and cells go; their markers on kept rows go.
        foreach (iterator_to_array($x->query('//w:tr[w:trPr/w:del]')) as $tr) $tr->parentNode->removeChild($tr);
        foreach (iterator_to_array($x->query('//w:tc[w:tcPr/w:cellDel]')) as $tc) $tc->parentNode->removeChild($tc);
        $remove('//w:trPr/w:ins | //w:tcPr/w:cellIns | //w:tcPr/w:cellMerge');
        // Paragraph marks. An inserted mark stays (drop the marker); a deleted
        // mark joins the paragraph to the next one, which keeps its own
        // properties, as Word does on Accept.
        $remove('//w:pPr/w:rPr/w:ins | //w:pPr/w:rPr/w:moveTo');
        foreach (iterator_to_array($x->query('//w:p[w:pPr/w:rPr/w:del or w:pPr/w:rPr/w:moveFrom]')) as $p) {
            foreach (iterator_to_array($x->query('w:pPr/w:rPr/w:del | w:pPr/w:rPr/w:moveFrom', $p)) as $m) $m->parentNode->removeChild($m);
            $next = $p->nextSibling;
            while ($next && $next->nodeType !== XML_ELEMENT_NODE) $next = $next->nextSibling;
            if (!$next || $next->localName !== 'p' || $next->namespaceURI !== self::W) continue;
            $anchor = null;
            foreach ($next->childNodes as $ch) {
                if (!($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'pPr')) { $anchor = $ch; break; }
            }
            foreach (iterator_to_array($p->childNodes) as $ch) {
                if ($ch->nodeType === XML_ELEMENT_NODE && $ch->localName === 'pPr') continue;
                $next->insertBefore($ch, $anchor);
            }
            $p->parentNode->removeChild($p);
        }
        // Content: deletions and moved-away text go, insertions and moved-in text stay.
        $remove('//w:del | //w:moveFrom | //w:moveFromRangeStart | //w:moveFromRangeEnd'
              . ' | //w:moveToRangeStart | //w:moveToRangeEnd'
              . ' | //w:customXmlDelRangeStart | //w:customXmlDelRangeEnd | //w:customXmlInsRangeStart | //w:customXmlInsRangeEnd'
              . ' | //w:customXmlMoveFromRangeStart | //w:customXmlMoveFromRangeEnd | //w:customXmlMoveToRangeStart | //w:customXmlMoveToRangeEnd');
        $unwrap('//w:ins | //w:moveTo');
        // Formatting changes: the current formatting is the accepted one.
        $remove('//w:rPrChange | //w:pPrChange | //w:sectPrChange | //w:tblPrChange | //w:tblPrExChange'
              . ' | //w:trPrChange | //w:tcPrChange | //w:tblGridChange | //w:numberingChange');
        return (string)$d->saveXML();
    }

    /**
     * Set the author and date of every tracked change in a generated redline
     * (its inputs were flattened, so every revision in it is the compare's),
     * and the document properties, so nothing of the converter's profile or
     * the inputs' authors is left in the file.
     */
    public static function retagRevisions(string $bytes, string $author, string $dateUtc): string
    {
        $src = tempnam(sys_get_temp_dir(), 'crt_');
        $dst = tempnam(sys_get_temp_dir(), 'crt_');
        try {
            file_put_contents($src, $bytes);
            $z = new ZipArchive();
            if ($z->open($src, ZipArchive::RDONLY) !== true) throw new ContractDocxException('contracts.err_corrupt');
            if ($z->numFiles > self::MAX_ENTRIES) throw new ContractDocxException('contracts.err_too_large');
            $names = [];
            for ($i = 0; $i < $z->numFiles; $i++) $names[] = (string)$z->getNameIndex($i);
            $fix = array_flip(self::revisionParts($names));
            $out = new ZipArchive();
            if ($out->open($dst, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write redline');
            foreach ($names as $n) {
                if (substr($n, -1) === '/') continue;
                $data = self::part($z, $n);
                if ($data === null) continue;
                if (isset($fix[$n]) && strpos($data, 'w:author') !== false) {
                    $d = self::dom($data);
                    foreach (self::xp($d)->query('//*[@w:author]') as $e) {
                        if ($e->localName === 'comment') continue;
                        $e->setAttributeNS(self::W, 'w:author', $author);
                        $e->setAttributeNS(self::W, 'w:date', $dateUtc);
                    }
                    $data = (string)$d->saveXML();
                } elseif ($n === 'docProps/core.xml') {
                    $d = self::dom($data);
                    foreach (['creator', 'lastModifiedBy'] as $tag) {
                        foreach ($d->getElementsByTagName($tag) as $e) $e->textContent = $author;
                    }
                    $data = (string)$d->saveXML();
                }
                $out->addFromString($n, $data);
            }
            $z->close();
            $out->close();
            return (string)file_get_contents($dst);
        } finally {
            @unlink($src);
            @unlink($dst);
        }
    }

    /**
     * Apply text edits to word/document.xml as tracked changes (w:del + w:ins)
     * by $author, the way a lawyer redlines: the other side sees exactly what
     * changed and can accept or reject it in Word.
     *
     * Each edit: ['paragraph' => full visible text of the target paragraph,
     *             'before' => exact text inside it ('' = add after the paragraph's text),
     *             'after' => new text].
     * The paragraph is found by its visible text (tracked deletions excluded);
     * "before" must occur in it exactly once, in plain runs or in the author's
     * own pending insertions, otherwise the edit is refused rather than
     * guessed: inside another author's tracked change (decide it first), a
     * hyperlink, a field or a content control. In the author's own pending
     * insertion the text is changed in place, as Word does.
     */
    public static function applyEdits(string $bytes, array $edits, string $author, string $dateUtc): string
    {
        $src = tempnam(sys_get_temp_dir(), 'cae_');
        $dst = tempnam(sys_get_temp_dir(), 'cae_');
        try {
            file_put_contents($src, $bytes);
            $z = new ZipArchive();
            if ($z->open($src, ZipArchive::RDONLY) !== true) throw new ContractDocxException('contracts.err_corrupt');
            if ($z->numFiles > self::MAX_ENTRIES) throw new ContractDocxException('contracts.err_too_large');
            $names = [];
            for ($i = 0; $i < $z->numFiles; $i++) $names[] = (string)$z->getNameIndex($i);
            $ct = self::part($z, '[Content_Types].xml') ?? '';
            if (in_array('word/vbaProject.bin', $names, true) || stripos($ct, 'macroEnabled') !== false) throw new ContractDocxException('contracts.err_macros');
            $xml = self::part($z, 'word/document.xml');
            if ($xml === null) throw new ContractDocxException('contracts.err_corrupt');
            $d = self::dom($xml);
            $x = self::xp($d);
            $nextId = 1;
            foreach ($x->query('//w:ins/@w:id | //w:del/@w:id | //w:comment/@w:id | //w:bookmarkStart/@w:id') as $a) $nextId = max($nextId, (int)$a->value + 1);
            $nextId = max($nextId, 9000);

            // Find every target paragraph by its text BEFORE editing: several
            // edits may land in the same paragraph.
            $paraEls = iterator_to_array($x->query('//w:body//w:p[not(ancestor::w:del)]'));
            $paraTexts = array_map(fn($p) => self::squash(self::paraText($x, $p)), $paraEls);
            $targets = [];
            foreach ($edits as $k => $ed) {
                $hits = array_keys($paraTexts, self::squash((string)$ed['paragraph']), true);
                if (count($hits) !== 1) throw new ContractDocxException('contracts.err_apply_not_found');
                $targets[$k] = $paraEls[$hits[0]];
            }
            foreach ($edits as $k => $ed) {
                $target = $targets[$k];
                $before = (string)$ed['before'];
                $after = (string)$ed['after'];
                $runs = self::plainRuns($x, $target, $author);   // [[run, text, true|false|'theirs'], ...]
                $full = implode('', array_column($runs, 1));
                $rPrSrc = null;
                if ($before === '' && $after === '') continue;
                if ($before === '') {
                    $start = $end = mb_strlen($full);
                    $after = ($full !== '' && !preg_match('/\s$/u', $full) ? ' ' : '') . $after;
                } else {
                    if (mb_substr_count($full, $before) !== 1) throw new ContractDocxException('contracts.err_apply_not_found');
                    $start = mb_strlen(mb_substr($full, 0, mb_strpos($full, $before)));
                    $end = $start + mb_strlen($before);
                }
                // Split runs at start and end so whole runs cover [start, end).
                $pos = 0; $covered = []; $insertAfter = null;
                foreach ($runs as [$run, $text, $plain]) {
                    $len = mb_strlen($text);
                    $rs = $pos; $re = $pos + $len; $pos = $re;
                    if ($len === 0) continue;
                    if ($re <= $start) { $insertAfter = $run; continue; }
                    if ($rs >= $end) break;
                    // Inside someone else's insertion: struck there, as Word does; their change stays visible.
                    if ($plain !== true && $plain !== 'theirs') throw new ContractDocxException('contracts.err_apply_complex');
                    $cut1 = max(0, $start - $rs); $cut2 = min($len, $end - $rs);
                    if ($cut1 > 0) { $run = self::splitRun($d, $run, $cut1, $text); $text = mb_substr($text, $cut1); $len = mb_strlen($text); $cut2 -= $cut1; }
                    if ($cut2 < $len) self::splitRun($d, $run, $cut2, $text);
                    $covered[] = $run;
                }
                $rPrSrc = $covered ? $covered[0] : $insertAfter;
                // Where the new text goes: right after the last covered run,
                // else after the run before the insertion point. Captured
                // before any run is removed.
                $ref = $covered ? end($covered) : $insertAfter;
                $refIns = $ref && self::isIns($ref->parentNode) && $ref->parentNode->parentNode === $target ? $ref->parentNode : null;
                $own = $refIns && $refIns->getAttributeNS(self::W, 'author') === $author;
                if ($own && $after !== '') {
                    // Typing inside your own pending insertion just adds to it.
                    $nr = $d->createElementNS(self::W, 'w:r');
                    $rpr0 = $rPrSrc ? $x->query('./w:rPr', $rPrSrc)->item(0) : null;
                    if ($rpr0) {
                        $copy0 = $rpr0->cloneNode(true);
                        foreach (iterator_to_array($x->query('./w:rPrChange | ./w:vanish | ./w:webHidden | ./w:specVanish', $copy0)) as $rm) $copy0->removeChild($rm);
                        $nr->appendChild($copy0);
                    }
                    $nt = $d->createElementNS(self::W, 'w:t');
                    $nt->setAttribute('xml:space', 'preserve');
                    $nt->appendChild($d->createTextNode($after));
                    $nr->appendChild($nt);
                    $refIns->insertBefore($nr, $ref->nextSibling);
                }
                // Deleted runs: in your own pending insertion they simply go
                // (as in Word); otherwise wrap each in w:del, w:t -> w:delText.
                foreach ($covered as $run) {
                    $parIns = self::isIns($run->parentNode) ? $run->parentNode : null;
                    if ($parIns && $parIns->getAttributeNS(self::W, 'author') === $author) {
                        $parIns->removeChild($run);
                        if (!$x->query('./*', $parIns)->length) $parIns->parentNode->removeChild($parIns);
                        continue;
                    }
                    $del = $d->createElementNS(self::W, 'w:del');
                    $del->setAttributeNS(self::W, 'w:id', (string)$nextId++);
                    $del->setAttributeNS(self::W, 'w:author', $author);
                    $del->setAttributeNS(self::W, 'w:date', $dateUtc);
                    $run->parentNode->insertBefore($del, $run);
                    $del->appendChild($run);
                    foreach (iterator_to_array($x->query('./w:t', $run)) as $t) {
                        $dt = $d->createElementNS(self::W, 'w:delText');
                        $dt->setAttribute('xml:space', 'preserve');
                        $dt->appendChild($d->createTextNode($t->textContent));
                        $run->replaceChild($dt, $t);
                    }
                }
                // Inserted text, formatted like the text it replaces.
                $ins = $d->createElementNS(self::W, 'w:ins');
                $ins->setAttributeNS(self::W, 'w:id', (string)$nextId++);
                $ins->setAttributeNS(self::W, 'w:author', $author);
                $ins->setAttributeNS(self::W, 'w:date', $dateUtc);
                $r = $d->createElementNS(self::W, 'w:r');
                if ($rPrSrc) {
                    $rpr = $x->query('./w:rPr', $rPrSrc)->item(0);
                    if ($rpr) {
                        $copy = $rpr->cloneNode(true);
                        foreach (iterator_to_array($x->query('./w:rPrChange | ./w:vanish | ./w:webHidden | ./w:specVanish', $copy)) as $rm) $copy->removeChild($rm);
                        $r->appendChild($copy);
                    }
                }
                $t = $d->createElementNS(self::W, 'w:t');
                $t->setAttribute('xml:space', 'preserve');
                $t->appendChild($d->createTextNode($after));
                $r->appendChild($t);
                $ins->appendChild($r);
                // Insert at paragraph level, never inside another tracked change.
                // A pure deletion inserts nothing.
                if ($after === '' || $own) continue;
                $top = function (DOMNode $n) use ($target) { while ($n->parentNode && $n->parentNode !== $target) $n = $n->parentNode; return $n; };
                if ($covered) {
                    $anchor = $top(end($covered)->parentNode);
                    if (self::isIns($anchor)) $nextId = self::splitInsAfter($anchor, end($covered)->parentNode, $nextId);
                    $target->insertBefore($ins, $anchor->nextSibling);
                } elseif ($insertAfter) {
                    $anchor = $top($insertAfter);
                    $target->insertBefore($ins, $anchor->nextSibling);
                } else {
                    $target->appendChild($ins);
                }
            }

            $out = new ZipArchive();
            if ($out->open($dst, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write edited copy');
            foreach ($names as $n) {
                if (substr($n, -1) === '/') continue;
                $data = $n === 'word/document.xml' ? (string)$d->saveXML() : self::part($z, $n);
                if ($data === null) continue;
                $out->addFromString($n, $data);
            }
            $z->close();
            $out->close();
            return (string)file_get_contents($dst);
        } finally {
            @unlink($src);
            @unlink($dst);
        }
    }

    /**
     * Where the signature block starts: "IN WITNESS WHEREOF" or a signature field anywhere, else a blank "Signature: ____"
     * or "By:" line with the short lines right above it (the "Signatures" heading, the party's name). Null when none.
     */
    private static function signatureStart(DOMXPath $x, array $paras): ?DOMNode
    {
        $lines = [];
        foreach ($paras as $p) if (($t = self::squash(self::paraText($x, $p))) !== '') $lines[] = [$p, $t];
        foreach ($lines as [$p, $t]) if (preg_match('/^IN WITNESS WHEREOF/i', $t) || self::isSignaturePlaceholder($t)) return $p;
        // Contract text: numbered clauses, or long sentences where nothing is numbered
        $clause = fn(DOMNode $p, string $t): bool => (bool)preg_match('/^(?:\d{1,3}(?:\.\d{1,3})*[.)]|\d{1,3}(?:\.\d{1,3})+ |\([a-z0-9]{1,4}\)|[a-z0-9]{1,2}\)|(?:section|article) \d)/i', $t)
            || $x->query('./w:pPr/w:numPr', $p)->length > 0;
        $isText = array_map(fn($l) => $clause($l[0], $l[1]), $lines);
        if (!in_array(true, $isText, true)) $isText = array_map(fn($l) => mb_strlen($l[1]) > 90, $lines);
        $last = array_keys($isText, true, true); $last = $last ? end($last) : -1;
        $prev = []; $head = null; $sentences = 0; $seen = false;
        foreach ($lines as $i => [$p, $t]) {
            if (preg_match('/^(?:(?:authori[sz]ed )?signature|signed(?: by)?|by|sign here) ?:? ?(?:[_.\x{2026}]{3,}.*)?$/iu', $t)
                && (str_contains($t, ':') || str_contains($t, '__'))) {
                // A signature line on a front page, with all the clauses after it, is not the end of the contract
                if ($seen || $last < $i) return $head ?? $prev[0] ?? $p;
                $prev = []; $head = null; continue;
            }
            $sentence = mb_strlen($t) > 90 || preg_match('/[.;]$/', preg_replace('/\b(?:inc|ltd|co|corp|llc|l\.p|n\.a|s\.a)\.$/i', '', $t));
            if ($isText[$i]) $seen = true;
            // A clause ends the run. A sentence does too, but may stand under the "Signatures" heading.
            if ($clause($p, $t) || ($sentence && $head && ++$sentences > 2)) { $prev = []; $head = null; }
            elseif (preg_match('/^signatures?(?: page| block)?:?$/i', $t)) { $prev = []; $head = $p; $sentences = 0; }
            elseif ($sentence) $prev = [];
            else { $prev[] = $p; $prev = array_slice($prev, -4); }
        }
        return null;
    }

    /**
     * Insert whole clauses as new paragraphs, each a tracked insertion by
     * $author (the paragraph mark too), so the other party can accept or
     * reject each one in Word. Each clause: ['heading' => 'Title', 'text' =>
     * '...'] -> one paragraph "Title. text" with the title in bold.
     *
     * $after: visible text of the paragraph to insert after ('' = before the
     * signature block, see signatureStart(), else after the last paragraph). A paragraph inside a table puts
     * the clauses after (or before) the whole table. Returns
     * [bytes, [visible text of each inserted paragraph]].
     */
    public static function insertClauses(string $bytes, string $after, array $clauses, string $author, string $dateUtc): array
    {
        $texts = [];
        $out = self::rewrite($bytes, function (ZipArchive $z, array $names) use ($after, $clauses, $author, $dateUtc, &$texts) {
            $doc = self::part($z, 'word/document.xml');
            if ($doc === null) throw new ContractDocxException('contracts.err_corrupt');
            $d = self::dom($doc); $x = self::xp($d);
            $body = $x->query('/w:document/w:body')->item(0);
            if (!$body) throw new ContractDocxException('contracts.err_corrupt');
            $nextId = 9000;
            foreach ($x->query('//w:ins/@w:id | //w:del/@w:id | //w:comment/@w:id | //w:bookmarkStart/@w:id') as $a) $nextId = max($nextId, (int)$a->value + 1);
            $paras = iterator_to_array($x->query('//w:body//w:p[not(ancestor::w:del)]'));
            $top = function (DOMNode $n) use ($body) { while ($n->parentNode && $n->parentNode !== $body) $n = $n->parentNode; return $n; };
            $ref = null; $before = false;
            if ($after !== '') {
                $want = self::squash($after);
                $hits = array_values(array_filter($paras, fn($p) => self::squash(self::paraText($x, $p)) === $want));
                if (count($hits) !== 1) throw new ContractDocxException('contracts.err_apply_not_found');
                $ref = $hits[0];
            } else {
                $ref = self::signatureStart($x, $paras);
                $before = $ref !== null;
                if (!$ref) {
                    foreach (array_reverse($paras) as $p) if (self::squash(self::paraText($x, $p)) !== '') { $ref = $p; break; }
                }
                if (!$ref) throw new ContractDocxException('contracts.err_apply_not_found');
            }
            $refTop = $top($ref);
            // Look of the new paragraphs: the reference paragraph's, without
            // numbering, heading style or its own tracked-change marks.
            $basePPr = null;
            $ppr = $x->query('./w:pPr', $ref)->item(0);
            if ($ppr) {
                $basePPr = $ppr->cloneNode(true);
                foreach (iterator_to_array($x->query('./w:numPr | ./w:rPr | ./w:sectPr | ./w:pPrChange', $basePPr)) as $rm) $basePPr->removeChild($rm);
                $st = $x->query('./w:pStyle', $basePPr)->item(0);
                if ($st && preg_match('/^(heading|title|subtitle|toc)/i', (string)$st->getAttributeNS(self::W, 'val'))) $basePPr->removeChild($st);
            }
            $baseRPr = null;
            foreach ($x->query('.//w:r[w:t]/w:rPr', $ref) as $rp) { $baseRPr = $rp->cloneNode(true); break; }
            if ($baseRPr) foreach (iterator_to_array($x->query('./w:b | ./w:bCs | ./w:i | ./w:iCs | ./w:u | ./w:caps | ./w:smallCaps | ./w:vanish | ./w:webHidden | ./w:specVanish | ./w:rPrChange | ./w:highlight | ./w:strike | ./w:dstrike', $baseRPr)) as $rm) $baseRPr->removeChild($rm);
            $mark = function (string $tag) use ($d, &$nextId, $author, $dateUtc) {
                $e = $d->createElementNS(self::W, $tag);
                $e->setAttributeNS(self::W, 'w:id', (string)$nextId++);
                $e->setAttributeNS(self::W, 'w:author', $author);
                $e->setAttributeNS(self::W, 'w:date', $dateUtc);
                return $e;
            };
            $run = function (string $text, bool $bold) use ($d, $baseRPr) {
                $r = $d->createElementNS(self::W, 'w:r');
                $rp = $baseRPr ? $baseRPr->cloneNode(true) : $d->createElementNS(self::W, 'w:rPr');
                if ($bold) $rp->insertBefore($d->createElementNS(self::W, 'w:b'), $rp->firstChild);
                if ($rp->hasChildNodes()) $r->appendChild($rp);
                $t = $d->createElementNS(self::W, 'w:t');
                $t->setAttribute('xml:space', 'preserve');
                $t->appendChild($d->createTextNode($text));
                $r->appendChild($t);
                return $r;
            };
            $insertAt = $before ? $refTop : $refTop->nextSibling;
            foreach ($clauses as $cl) {
                $heading = trim((string)($cl['heading'] ?? ''));
                $text = trim(preg_replace('/\s+/u', ' ', (string)($cl['text'] ?? '')) ?? '');
                if ($text === '') continue;
                $p = $d->createElementNS(self::W, 'w:p');
                $pp = $basePPr ? $basePPr->cloneNode(true) : $d->createElementNS(self::W, 'w:pPr');
                $prp = $d->createElementNS(self::W, 'w:rPr');
                $prp->appendChild($mark('w:ins'));         // the paragraph mark is inserted too
                $pp->appendChild($prp);
                $p->appendChild($pp);
                $ins = $mark('w:ins');
                $head = $heading !== '' ? rtrim($heading, '. ') . '. ' : '';
                if ($head !== '') $ins->appendChild($run($head, true));
                $ins->appendChild($run($text, false));
                $p->appendChild($ins);
                $body->insertBefore($p, $insertAt);
                $texts[] = $head . $text;
            }
            if (!$texts) throw new ContractDocxException('contracts.err_prot_none');
            return ['word/document.xml' => (string)$d->saveXML()];
        });
        return [$out, $texts];
    }
}
