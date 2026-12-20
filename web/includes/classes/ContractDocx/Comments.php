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
                $text = trim(preg_replace('/\s+/u', ' ', implode(' ', array_map(fn($t) => $t->textContent, iterator_to_array($x->query('.//w:t', $c))))));
                foreach ($x->query('.//w:p/@w14:paraId', $c) as $pid) $byPara[$pid->value] = $id;
                $out[$id] = ['id' => $id, 'author' => mb_substr(self::wattr($c, 'author'), 0, 120), 'initials' => mb_substr(self::wattr($c, 'initials'), 0, 20),
                             'date' => mb_substr(self::wattr($c, 'date'), 0, 25), 'text' => mb_substr($text, 0, 4000), 'parent' => ''];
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
