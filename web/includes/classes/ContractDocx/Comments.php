<?php
// ContractDocx: Rewriting text, anchors, and listing, removing and adding comments. A trait of ContractDocx: methods
// only; its constants and properties stay on the class.

trait ContractDocxComments
{
    /**
     * Rewrite a Word package: $fn($z, $names) returns [partName => newData]
     * (null removes the part). Same limits and macro refusal as analyze().
     */
    private static function rewrite(string $bytes, callable $fn): string // $fn may return null: read only
    {
        $src = tempnam(sys_get_temp_dir(), 'crw_');
        $dst = tempnam(sys_get_temp_dir(), 'crw_');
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
            if (in_array('word/vbaProject.bin', $names, true) || stripos($ct, 'macroEnabled') !== false) throw new ContractDocxException('contracts.err_macros');
            $changes = $fn($z, $names);
            if ($changes === null) { $z->close(); return ''; } // read only
            $out = new ZipArchive();
            if ($out->open($dst, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write the document');
            foreach ($names as $n) {
                if (substr($n, -1) === '/') continue;
                if (array_key_exists($n, $changes)) {
                    if ($changes[$n] !== null) $out->addFromString($n, $changes[$n]);
                    continue;
                }
                $data = self::part($z, $n);
                if ($data !== null) $out->addFromString($n, $data);
            }
            foreach ($changes as $n => $data) if ($data !== null && !in_array($n, $names, true)) $out->addFromString($n, $data);
            $z->close();
            $out->close();
            return (string)file_get_contents($dst);
        } finally {
            @unlink($src);
            @unlink($dst);
        }
    }

    /** Parts that can carry comment anchors (body, headers, footers, notes). */
    private static function anchorParts(array $names): array
    {
        return array_values(array_filter($names, fn($n) => in_array($n, self::COMMENT_PARTS, true) || preg_match('#^word/(header|footer)\d*\.xml$#', $n)));
    }

    /**
     * Word comments in the file: [['id', 'author', 'initials', 'date', 'text', 'parent' (id of the
     * comment this one replies to, or '')], ...] in file order.
     */
    public static function listComments(string $bytes): array
    {
        $out = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$out) {
            $xml = self::part($z, 'word/comments.xml');
            if ($xml === null) return null;
            $d = self::dom($xml); $x = self::xp($d); $x->registerNamespace('w14', self::W14);
            $byPara = [];
            foreach ($x->query('//w:comment') as $c) {
                $id = self::wattr($c, 'id');
                $text = trim(preg_replace('/\s+/u', ' ', implode(' ', array_map(fn($t) => in_array($t->localName, ['drawing', 'pict', 'object'], true) ? '[picture]' : $t->textContent, iterator_to_array($x->query('.//w:t | .//w:delText | .//w:drawing | .//w:pict | .//w:object', $c))))));
                foreach ($x->query('.//w:p/@w14:paraId', $c) as $pid) $byPara[$pid->value] = $id;
                $out[$id] = ['id' => $id, 'author' => mb_substr(self::wattr($c, 'author'), 0, 120), 'initials' => mb_substr(self::wattr($c, 'initials'), 0, 20),
                             'date' => mb_substr(self::wattr($c, 'date'), 0, 25), 'text' => mb_substr($text, 0, 4000), 'full' => $text, 'parent' => ''];
            }
            $ex = self::part($z, 'word/commentsExtended.xml');
            if ($ex !== null) {
                $dx = self::dom($ex);
                foreach ($dx->getElementsByTagNameNS(self::W15, 'commentEx') as $e) {
                    $child = $byPara[$e->getAttributeNS(self::W15, 'paraId')] ?? null;
                    $parent = $byPara[$e->getAttributeNS(self::W15, 'paraIdParent')] ?? null;
                    if ($child !== null && $parent !== null && isset($out[$child])) $out[$child]['parent'] = $parent;
                }
            }
            return null;
        });
        return array_values($out);
    }

    /**
     * Remove the given Word comments (and replies to them) completely: the
     * comment, its anchors and reference marks in every part, and its entries
     * in Word's side files (commentsExtended / commentsIds / commentsExtensible).
     * Returns [bytes, removedIds].
     */
    public static function removeComments(string $bytes, array $ids): array
    {
        $all = self::listComments($bytes);
        $drop = array_flip(array_map('strval', $ids));
        do { // replies to a removed comment go too
            $grew = false;
            foreach ($all as $c) if (!isset($drop[$c['id']]) && $c['parent'] !== '' && isset($drop[$c['parent']])) { $drop[$c['id']] = true; $grew = true; }
        } while ($grew);
        $drop = array_intersect_key($drop, array_flip(array_column($all, 'id')));
        if (!$drop) return [$bytes, []];
        $out = self::rewrite($bytes, function (ZipArchive $z, array $names) use ($drop) {
            $ch = [];
            $paraIds = [];
            $xml = self::part($z, 'word/comments.xml');
            $d = self::dom($xml); $x = self::xp($d); $x->registerNamespace('w14', self::W14);
            foreach (iterator_to_array($x->query('//w:comment')) as $c) {
                if (!isset($drop[self::wattr($c, 'id')])) continue;
                foreach ($x->query('.//w:p/@w14:paraId', $c) as $pid) $paraIds[$pid->value] = true;
                $c->parentNode->removeChild($c);
            }
            $ch['word/comments.xml'] = (string)$d->saveXML();
            foreach (self::anchorParts($names) as $n) {
                $data = self::part($z, $n);
                if ($data === null || strpos($data, 'comment') === false) continue;
                $pd = self::dom($data); $px = self::xp($pd);
                foreach (iterator_to_array($px->query('//w:commentRangeStart | //w:commentRangeEnd | //w:commentReference')) as $e) {
                    if (!isset($drop[self::wattr($e, 'id')])) continue;
                    $parent = $e->parentNode;
                    $parent->removeChild($e);
                    // A run that only held the reference mark goes too.
                    if ($parent instanceof DOMElement && $parent->localName === 'r' && $px->query('./*[not(self::w:rPr)]', $parent)->length === 0) $parent->parentNode->removeChild($parent);
                }
                $ch[$n] = (string)$pd->saveXML();
            }
            $durable = [];
            $ids = self::part($z, 'word/commentsIds.xml');
            if ($ids !== null) {
                $dd = self::dom($ids);
                foreach (iterator_to_array($dd->getElementsByTagNameNS(self::W16CID, 'commentId')) as $e) {
                    if (!isset($paraIds[$e->getAttributeNS(self::W16CID, 'paraId')])) continue;
                    $durable[$e->getAttributeNS(self::W16CID, 'durableId')] = true;
                    $e->parentNode->removeChild($e);
                }
                $ch['word/commentsIds.xml'] = (string)$dd->saveXML();
            }
            $ex = self::part($z, 'word/commentsExtended.xml');
            if ($ex !== null) {
                $dx = self::dom($ex);
                foreach (iterator_to_array($dx->getElementsByTagNameNS(self::W15, 'commentEx')) as $e) {
                    if (isset($paraIds[$e->getAttributeNS(self::W15, 'paraId')])) $e->parentNode->removeChild($e);
                }
                $ch['word/commentsExtended.xml'] = (string)$dx->saveXML();
            }
            $cx = self::part($z, 'word/commentsExtensible.xml');
            if ($cx !== null) {
                $dc = self::dom($cx);
                foreach (iterator_to_array($dc->getElementsByTagNameNS(self::W16CEX, 'commentExtensible')) as $e) {
                    if (isset($durable[$e->getAttributeNS(self::W16CEX, 'durableId')])) $e->parentNode->removeChild($e);
                }
                $ch['word/commentsExtensible.xml'] = (string)$dc->saveXML();
            }
            return $ch;
        });
        return [$out, array_keys($drop)];
    }

    /**
     * Are all comments of the file where listComments() looks, each under an id of its own? A file that keeps them
     * elsewhere, or two under one id, would show us fewer than it hands out.
     */
    public static function commentsInPlace(string $bytes): bool
    {
        $ok = true;
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$ok) {
            foreach ($names as $n) {
                if (preg_match('~comments[^/]*\.xml$~i', $n) && !in_array($n, self::EDITOR_COMMENT_PARTS, true)) $ok = false;
                if (!str_ends_with(strtolower($n), '.rels')) continue;
                foreach (self::dom((string)self::part($z, $n))->documentElement->childNodes as $k) {
                    if ($k instanceof DOMElement && preg_match('~/comments$~i', $k->getAttribute('Type'))
                        && ($n !== 'word/_rels/document.xml.rels' || !in_array($k->getAttribute('Target'), ['comments.xml', '/word/comments.xml', './comments.xml'], true))) $ok = false;
                }
            }
            if (($ct = self::part($z, '[Content_Types].xml')) !== null) {
                foreach (self::dom($ct)->documentElement->childNodes as $k) {
                    if ($k instanceof DOMElement && str_ends_with($k->getAttribute('ContentType'), 'wordprocessingml.comments+xml') && $k->getAttribute('PartName') !== '/word/comments.xml') $ok = false;
                }
            }
            if (($xml = self::part($z, 'word/comments.xml')) !== null) {
                $d = self::dom($xml); $ids = array_map(fn($c) => self::wattr($c, 'id'), iterator_to_array(self::xp($d)->query('//w:comment')));
                if (count($ids) !== count(array_unique($ids)) || count($ids) !== self::xp($d)->query('/w:comments/w:comment')->length) $ok = false;
                foreach ($d->documentElement->childNodes as $k) if ($k instanceof DOMElement && $k->localName !== 'comment') $ok = false;
            }
            return null;
        });
        return $ok;
    }

    /** Names that are in the file for no reason the reader can see: people without a change or comment left, author, company. */
    public static function withoutNames(string $bytes): string
    {
        return self::rewrite($bytes, function (ZipArchive $z, array $names) {
            $put = []; $have = [];
            foreach (preg_grep('~^word/[^/]+\.xml$~', $names) as $n) {
                if ($n === 'word/people.xml') continue;
                if (preg_match_all('/:author="([^"]*)"/', (string)self::part($z, $n), $m)) foreach ($m[1] as $a) $have[html_entity_decode($a, ENT_QUOTES | ENT_XML1, 'UTF-8')] = true;
            }
            if (($xml = self::part($z, 'word/people.xml')) !== null) {
                $d = self::dom($xml);
                foreach (iterator_to_array($d->getElementsByTagNameNS(self::W15, 'person')) as $p) {
                    if (!isset($have[$p->getAttributeNS(self::W15, 'author')])) { $p->parentNode->removeChild($p); continue; }
                    // The account behind the name: an email address or an internal id.
                    foreach (iterator_to_array($p->getElementsByTagNameNS(self::W15, 'presenceInfo')) as $i) $p->removeChild($i);
                }
                $put['word/people.xml'] = (string)$d->saveXML();
            }
            // What the text shows through a field or a bound control stays: without it, that place would be empty.
            $shown = '';
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $d = self::dom((string)self::part($z, $n));
                foreach (self::xp($d)->query('//w:instrText | //w:fldSimple/@w:instr | //w:dataBinding/@w:xpath') as $k) $shown .= ($k instanceof DOMAttr ? ' ' : '') . $k->nodeValue;
            }
            $field = ['creator' => 'AUTHOR', 'lastModifiedBy' => 'LASTSAVEDBY', 'description' => 'COMMENTS'];
            foreach (['docProps/core.xml' => ['creator', 'lastModifiedBy', 'description', 'keywords', 'category', 'contentStatus'], 'docProps/app.xml' => ['Manager', 'Company', 'Template', 'HyperlinkBase']] as $n => $drop) {
                if (($xml = self::part($z, $n)) === null) continue;
                $drop = array_filter($drop, fn($w) => stripos($shown, $w) === false && (!isset($field[$w]) || stripos($shown, $field[$w]) === false));
                $d = self::dom($xml);
                foreach (iterator_to_array($d->documentElement->childNodes) as $k) if ($k instanceof DOMElement && in_array($k->localName, $drop, true)) $k->parentNode->removeChild($k);
                $put[$n] = (string)$d->saveXML();
            }
            // Labels of a document system: who set them, who owns the file. Other properties may be shown in the text.
            if (($xml = self::part($z, 'docProps/custom.xml')) !== null) {
                $d = self::dom($xml);
                foreach (iterator_to_array($d->documentElement->childNodes) as $k) {
                    if ($k instanceof DOMElement && $k->getAttribute('name') !== self::STAMP_PROP && stripos($shown, $k->getAttribute('name')) === false
                        && (str_contains($k->textContent, '@') || preg_match('/^MSIP_|owner|author|editor|manager|shared|person|user/i', $k->getAttribute('name')))) $k->parentNode->removeChild($k);
                }
                $put['docProps/custom.xml'] = (string)$d->saveXML();
            }
            // Data and tasks beside the text, and the path of the template on someone's computer.
            $gone = array_values(array_filter($names, fn($n) => preg_match('~^(?:customXml/|word/documenttasks/)~i', $n) && !str_ends_with($n, '/')));
            foreach ($gone as $n) $put[$n] = null;
            foreach (preg_grep('~\.rels$~', $names) as $n) {
                if (array_key_exists($n, $put)) continue;
                $d = self::dom((string)self::part($z, $n)); $was = false;
                foreach (iterator_to_array($d->documentElement->childNodes) as $k) {
                    if (!$k instanceof DOMElement || !preg_match('~/(?:attachedTemplate|customXml|documenttasks)$~i', $k->getAttribute('Type'))) continue;
                    $k->parentNode->removeChild($k); $was = true;
                }
                if ($was) $put[$n] = (string)$d->saveXML();
            }
            if (($xml = self::part($z, 'word/settings.xml')) !== null && str_contains($xml, 'attachedTemplate')) {
                $d = self::dom($xml);
                foreach (iterator_to_array(self::xp($d)->query('/w:settings/w:attachedTemplate')) as $k) $k->parentNode->removeChild($k);
                $put['word/settings.xml'] = (string)$d->saveXML();
            }
            if ($gone) {
                $d = self::dom((string)self::part($z, '[Content_Types].xml'));
                foreach (iterator_to_array($d->documentElement->childNodes) as $k) if ($k instanceof DOMElement && in_array(ltrim($k->getAttribute('PartName'), '/'), $gone, true)) $k->parentNode->removeChild($k);
                $put['[Content_Types].xml'] = (string)$d->saveXML();
            }
            return $put;
        });
    }

    /**
     * Add a Word comment by $author on the paragraph whose visible text is
     * $paragraph (anchored to the whole paragraph). Returns [bytes, commentId].
     */
    public static function addComment(string $bytes, string $paragraph, string $text, string $author, string $dateUtc): array
    {
        $newId = '';
        $out = self::rewrite($bytes, function (ZipArchive $z, array $names) use ($paragraph, $text, $author, $dateUtc, &$newId) {
            $ch = [];
            $doc = self::part($z, 'word/document.xml');
            if ($doc === null) throw new ContractDocxException('contracts.err_corrupt');
            $d = self::dom($doc); $x = self::xp($d);
            $want = self::squash($paragraph);
            $cands = [];
            foreach ($x->query('//w:body//w:p[not(ancestor::w:del)]') as $p) if (self::squash(self::paraText($x, $p)) === $want) $cands[] = $p;
            if (count($cands) !== 1) throw new ContractDocxException('contracts.err_apply_not_found');
            $p = $cands[0];
            $cxml = self::part($z, 'word/comments.xml');
            $cd = $cxml !== null ? self::dom($cxml) : self::dom('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:comments xmlns:w="' . self::W . '"/>');
            $cx = self::xp($cd);
            $max = -1;
            foreach ($cx->query('//w:comment/@w:id') as $a) $max = max($max, (int)$a->value);
            foreach ($x->query('//w:commentRangeStart/@w:id | //w:commentReference/@w:id') as $a) $max = max($max, (int)$a->value);
            $newId = (string)($max + 1);
            $initials = '';
            foreach (preg_split('/\s+/u', trim($author)) as $w) if ($w !== '') $initials .= mb_strtoupper(mb_substr($w, 0, 1));
            $c = $cd->createElementNS(self::W, 'w:comment');
            $c->setAttributeNS(self::W, 'w:id', $newId);
            $c->setAttributeNS(self::W, 'w:author', $author);
            $c->setAttributeNS(self::W, 'w:date', $dateUtc);
            $c->setAttributeNS(self::W, 'w:initials', mb_substr($initials, 0, 8));
            foreach (preg_split('/\R/u', $text) as $line) {
                $cp = $cd->createElementNS(self::W, 'w:p');
                $r = $cd->createElementNS(self::W, 'w:r');
                $t = $cd->createElementNS(self::W, 'w:t');
                $t->setAttribute('xml:space', 'preserve');
                $t->appendChild($cd->createTextNode($line));
                $r->appendChild($t); $cp->appendChild($r); $c->appendChild($cp);
            }
            $cd->documentElement->appendChild($c);
            $ch['word/comments.xml'] = (string)$cd->saveXML();
            // Anchor: start after the paragraph properties, end + reference at the end.
            $start = $d->createElementNS(self::W, 'w:commentRangeStart'); $start->setAttributeNS(self::W, 'w:id', $newId);
            $end = $d->createElementNS(self::W, 'w:commentRangeEnd'); $end->setAttributeNS(self::W, 'w:id', $newId);
            $ref = $d->createElementNS(self::W, 'w:r');
            $cr = $d->createElementNS(self::W, 'w:commentReference'); $cr->setAttributeNS(self::W, 'w:id', $newId);
            $ref->appendChild($cr);
            $ppr = $x->query('./w:pPr', $p)->item(0);
            $p->insertBefore($start, $ppr ? $ppr->nextSibling : $p->firstChild);
            $p->appendChild($end);
            $p->appendChild($ref);
            $ch['word/document.xml'] = (string)$d->saveXML();
            if ($cxml === null) {
                $ct = self::part($z, '[Content_Types].xml') ?? '';
                if (strpos($ct, '/word/comments.xml') === false) {
                    $ch['[Content_Types].xml'] = str_replace('</Types>', '<Override PartName="/word/comments.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.comments+xml"/></Types>', $ct);
                }
                $rels = self::part($z, 'word/_rels/document.xml.rels') ?? '';
                if (strpos($rels, 'relationships/comments"') === false) {
                    $rid = 'rIdFtprmC1';
                    $ch['word/_rels/document.xml.rels'] = str_replace('</Relationships>', '<Relationship Id="' . $rid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/comments" Target="comments.xml"/></Relationships>', $rels);
                }
            }
            return $ch;
        });
        return [$out, $newId];
    }
}
