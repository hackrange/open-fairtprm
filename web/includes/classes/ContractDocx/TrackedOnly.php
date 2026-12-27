<?php
// ContractDocx: the in-browser editor's two ends. The copy it opens has Track Changes locked on; what comes back is
// accepted only when nothing but tracked changes and comments was added. A trait of ContractDocx: methods only.

trait ContractDocxTrackedOnly
{
    private const EDITOR_COMMENT_PARTS = ['word/comments.xml', 'word/commentsExtended.xml', 'word/commentsIds.xml', 'word/commentsExtensible.xml', 'word/people.xml'];
    /** What a tracked insertion made in the editor may hold: text and its formatting, no pictures, links, fields or objects. */
    private const EDITOR_CONTENT = ['r', 'rPr', 't', 'delText', 'tab', 'br', 'cr', 'noBreakHyphen', 'softHyphen', 'del', 'ins', 'commentRangeStart', 'commentRangeEnd',
                                    'commentReference', 'proofErr', 'lastRenderedPageBreak'];

    /** Formatting that is on when it is named without a value. */
    private const ON_OFF = ['b', 'bCs', 'i', 'iCs', 'caps', 'smallCaps', 'strike', 'dstrike', 'outline', 'shadow', 'emboss', 'imprint', 'noProof', 'snapToGrid', 'vanish', 'webHidden',
                            'specVanish', 'rtl', 'cs', 'keepNext', 'keepLines', 'pageBreakBefore', 'widowControl', 'suppressLineNumbers', 'suppressAutoHyphens', 'bidi', 'contextualSpacing',
                            'mirrorIndents', 'autoSpaceDE', 'autoSpaceDN', 'adjustRightInd', 'kinsoku', 'wordWrap', 'overflowPunct', 'topLinePunct', 'cantSplit', 'tblHeader', 'noWrap', 'hideMark', 'titlePg'];

    /**
     * The name the editor writes on new changes. It is one nobody has in this file, so a change made now is never
     * mistaken for one that was there, not even for an earlier one of the same person.
     */
    public static function editorAuthor(string $bytes, string $name): string
    {
        $name = mb_substr(trim((string)preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $name)), 0, 80) ?: 'User';
        $have = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$have) {
            foreach (preg_grep('~^word/[^/]+\.xml$~', $names) as $n) {
                if (preg_match_all('/:author="([^"]*)"/', (string)self::part($z, $n), $m)) foreach ($m[1] as $a) $have[html_entity_decode($a, ENT_QUOTES | ENT_XML1, 'UTF-8')] = true;
            }
            return null;
        });
        for ($i = 1, $a = "$name (new)"; isset($have[$a]); $i++) $a = "$name (new " . ($i + 1) . ')';
        return $a;
    }

    /** The copy the editor opens: Track Changes on and locked ($edit 'comments': comments only) with a password nobody knows. Never stored. */
    public static function editorCopy(string $bytes, string $edit = 'trackedChanges'): string
    {
        return self::rewrite(self::trackingOn($bytes), function (ZipArchive $z, array $names) use ($edit) {
            $put = [];
            // A table of contents marked to be made again when opened would be changed by opening it.
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $xml = (string)self::part($z, $n);
                $calm = preg_replace('/(<w:(?:fldChar|fldSimple)\b[^>]*?)\s+w:dirty="[^"]*"/', '$1', $xml);
                if ($calm !== null && $calm !== $xml) $put[$n] = $calm;
            }
            $d = self::dom((string)self::part($z, 'word/settings.xml')); $x = self::xp($d);
            foreach (iterator_to_array($x->query('/w:settings/w:documentProtection | /w:settings/w:writeProtection | /w:settings/w:updateFields')) as $n) $n->parentNode->removeChild($n);
            $lock = $d->createElementNS(self::W, 'w:documentProtection');
            foreach (['edit' => $edit === 'comments' ? 'comments' : 'trackedChanges', 'enforcement' => '1', 'cryptProviderType' => 'rsaAES', 'cryptAlgorithmClass' => 'hash', 'cryptAlgorithmType' => 'typeAny',
                      'cryptAlgorithmSid' => '14', 'cryptSpinCount' => '100000', 'hash' => base64_encode(random_bytes(64)), 'salt' => base64_encode(random_bytes(16))] as $k => $v) {
                $lock->setAttributeNS(self::W, 'w:' . $k, $v);
            }
            $after = $x->query('/w:settings/w:doNotTrackFormatting | /w:settings/w:doNotTrackMoves | /w:settings/w:trackRevisions');
            $after = $after->item($after->length - 1);
            $after->parentNode->insertBefore($lock, $after->nextSibling);
            return $put + ['word/settings.xml' => (string)$d->saveXML()];
        });
    }

    /**
     * What the editor sent back, checked against the version it opened ($base). $as is editorAuthor() of that version.
     * With the changes of $as undone, every text part must be what it was, and every other part of the file must be
     * untouched. The result is $base with the new changes and comments in it, under $name and the server's time.
     * Returns [bytes, changes, comments]; bytes is $base itself when nothing was added.
     */
    public static function trackedOnly(string $base, string $sent, string $as, string $name, string $dateUtc): array
    {
        $old = self::allParts($base); $new = self::allParts($sent);
        $free = array_merge(self::EDITOR_COMMENT_PARTS, ['word/settings.xml', 'word/_rels/document.xml.rels', '[Content_Types].xml', 'docProps/app.xml', 'docProps/core.xml']);
        foreach ($old + $new as $n => $_) {
            if (in_array($n, $free, true) || preg_match(self::TEXT_PARTS, $n)) continue;
            if (($old[$n] ?? null) !== ($new[$n] ?? null)) throw new ContractDocxException('contracts.ed_err_content');
        }
        [$comments, $oldIds] = self::editorComments($old['word/comments.xml'] ?? null, $new['word/comments.xml'] ?? null, $as);
        self::commentExtras($old, $new);
        // Marking a comment as resolved, or open again, is saved too.
        $is = self::resolvedComments($new);
        foreach (self::resolvedComments($old) as $id => $done) if ($is[$id] !== $done) $comments++;
        $put = []; $changes = 0;
        foreach ($old + $new as $n => $_) {
            if (!preg_match(self::TEXT_PARTS, $n)) continue;
            if (!isset($old[$n], $new[$n])) throw new ContractDocxException('contracts.ed_err_content');
            if ($old[$n] === $new[$n]) continue;
            $sentDom = self::dom($new[$n]); self::shape($sentDom); self::rootSame(self::dom($old[$n]), $sentDom);
            $new[$n] = self::ownSplits($old[$n], $new[$n], $as);
            $d = self::dom($new[$n]); $found = self::undoEditor($d, $as, $oldIds);
            if (self::canonicalPart($d, $oldIds) !== self::canonicalPart(self::dom($old[$n]), $oldIds)) throw new ContractDocxException('contracts.ed_err_untracked');
            $changes += $found;
            if ($found || ($comments && self::newAnchors($new[$n], $oldIds))) $put[$n] = self::signEditor(self::asCompared($old[$n], $new[$n]), $as, $name, $dateUtc);
        }
        if (!$changes && !$comments) return [$base, 0, 0];
        if ($comments) {
            // Ids, times and people of comments are not needed for a new one, and could say something else about an old one.
            $new = array_diff_key($new, array_flip(array_diff(self::EDITOR_COMMENT_PARTS, ['word/comments.xml', 'word/commentsExtended.xml'])));
            foreach (self::EDITOR_COMMENT_PARTS as $n) if (isset($new[$n])) $put[$n] = self::signEditor($new[$n], $as, $name, $dateUtc);
            $put += self::commentLinks($old, $new);
        }
        $out = self::rewrite($base, fn() => $put);
        return [$out, $changes, $comments];
    }

    private static function allParts(string $bytes): array
    {
        $parts = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$parts) {
            foreach ($names as $n) {
                if (substr($n, -1) === '/') continue;
                if (isset($parts[$n])) throw new ContractDocxException('contracts.err_corrupt');
                $parts[$n] = (string)self::part($z, $n);
            }
            return null;
        });
        return $parts;
    }

    /** [how many new comments, ids that were there]. Comments that were there keep their id, author, date and words. */
    private static function editorComments(?string $old, ?string $new, string $as): array
    {
        $read = function (?string $xml, bool $check): array {
            $out = [];
            if ($xml === null) return $out;
            $d = self::dom($xml);
            if ($check) {
                self::shape($d);
                foreach ($d->documentElement->childNodes as $k) if ($k instanceof DOMElement && ($k->localName !== 'comment' || $k->namespaceURI !== self::W)) throw new ContractDocxException('contracts.ed_err_comment');
                if (self::xp($d)->query('/w:comments/w:comment//w:comment')->length) throw new ContractDocxException('contracts.ed_err_comment');
            }
            foreach (self::xp($d)->query('/w:comments/w:comment') as $c) {
                $id = self::wattr($c, 'id');
                if (isset($out[$id])) throw new ContractDocxException('contracts.err_corrupt');
                $body = [];
                foreach ($c->childNodes as $k) self::canonical($k, [], '', $body);
                $out[$id] = [self::wattr($c, 'author'), self::wattr($c, 'date'), self::flat($body), $c,
                              array_map(fn($p) => $p->getAttributeNS(self::W14, 'paraId'), iterator_to_array($c->getElementsByTagNameNS(self::W, 'p')))];
            }
            return $out;
        };
        $was = $read($old, false); $is = $read($new, $new !== $old); $added = 0;
        foreach ($was as $id => $c) {
            if (!isset($is[$id]) || array_slice($is[$id], 0, 3) !== array_slice($c, 0, 3)
                || (implode('', $c[4]) !== '' && $is[$id][4] !== $c[4])) throw new ContractDocxException('contracts.ed_err_comment');
        }
        foreach (array_diff_key($is, $was) as $c) {
            if ($c[0] !== $as) throw new ContractDocxException('contracts.ed_err_comment');
            foreach ($c[3]->getElementsByTagName('*') as $e) {
                if ($e->namespaceURI !== self::W || $e->hasAttributeNS(self::W, 'author') || in_array($e->localName, ['hyperlink', 'drawing', 'pict', 'object', 'instrText', 'fldSimple', 'fldChar', 'altChunk'], true)) throw new ContractDocxException('contracts.ed_err_content');
            }
            $added++;
        }
        return [$added, array_fill_keys(array_map('strval', array_keys($was)), true)];
    }

    /**
     * Enter pressed inside a paragraph someone else added or deleted: the editor puts their mark on both halves, with
     * the same id. The later half has theirs; the breaks before it are new, and by $as. Checked like any other change.
     */
    private static function ownSplits(string $old, string $new, string $as): string
    {
        $marks = function (string $xml): array {
            $d = self::dom($xml); $by = [];
            foreach (self::xp($d)->query('//w:p/w:pPr/w:rPr/*[self::w:ins or self::w:del or self::w:moveFrom or self::w:moveTo]') as $m) {
                $by[$m->localName . "\0" . self::wattr($m, 'id') . "\0" . self::wattr($m, 'author') . "\0" . self::wattr($m, 'date')][] = $m;
            }
            return [$d, $by];
        };
        [$d, $is] = $marks($new);
        [, $was] = $marks($old);
        $fixed = false;
        foreach ($is as $key => $list) {
            if (count($list) < 2 || count($was[$key] ?? []) !== 1 || self::wattr($list[0], 'author') === $as) continue;
            foreach (array_slice($list, 0, -1) as $m) {
                $i = $d->createElementNS(self::W, 'w:ins');
                foreach (['id' => self::wattr($m, 'id'), 'author' => $as, 'date' => self::wattr($m, 'date')] as $k => $v) $i->setAttributeNS(self::W, "w:$k", $v);
                $m->parentNode->replaceChild($i, $m);
                $fixed = true;
            }
        }
        return $fixed ? (string)$d->saveXML() : $new;
    }

    /** Undo the changes of $as in place. Returns how many there were. Anything it cannot undo is left, and so is noticed. */
    private static function undoEditor(DOMDocument $d, string $as, array $oldIds): int
    {
        $x = self::xp($d); $n = 0; $join = [];
        $mine = fn(DOMElement $e) => self::wattr($e, 'author') === $as;
        foreach (iterator_to_array($x->query('//w:rPrChange | //w:pPrChange')) as $c) {
            if (!$mine($c)) continue;
            $n++; $p = $c->parentNode; self::plainOnly($p, $x, $as, $oldIds);
            $was = $x->query('./w:rPr | ./w:pPr', $c)->item(0);
            if ($c->localName === 'pPrChange' && !self::calm($p) && self::settings($p) !== self::settings($was)) throw new ContractDocxException('contracts.ed_err_content');
            foreach (iterator_to_array($p->childNodes) as $k) {
                // The mark's own formatting and the section are not part of what a paragraph change remembers.
                if ($c->localName === 'pPrChange' && $k instanceof DOMElement && in_array($k->localName, ['rPr', 'sectPr'], true)) continue;
                if ($c->localName === 'rPrChange' && $k instanceof DOMElement && $k !== $c && in_array($k->localName, ['ins', 'del', 'moveFrom', 'moveTo'], true)) continue;
                $p->removeChild($k);
            }
            if ($was) foreach (iterator_to_array($was->childNodes) as $k) $p->appendChild($k);
        }
        foreach (iterator_to_array($x->query('//w:ins | //w:del')) as $e) {
            if (!$mine($e) || !$e->parentNode) continue;
            $n++; $in = $e->parentNode->localName; $added = $e->localName === 'ins';
            if ($in === 'trPr') {
                $row = $e->parentNode->parentNode;
                if ($added) { self::plainOnly($row, $x, $as, $oldIds); $row->parentNode->removeChild($row); } else $e->parentNode->removeChild($e);
            } elseif ($in === 'rPr') {
                // A paragraph mark: an added one joins its paragraph to the next again (below).
                if ($added && ($p = $e->parentNode->parentNode->parentNode) && $p->localName === 'p') $join[spl_object_id($p)] = $p;
                $e->parentNode->removeChild($e);
            } elseif (!self::inLine($e)) {
                // Around whole paragraphs or rows: the editor marks those one by one.
                throw new ContractDocxException('contracts.ed_err_content');
            } elseif ($added) {
                self::plainOnly($e, $x, $as, $oldIds);
                $e->parentNode->removeChild($e);
            } else {
                foreach (iterator_to_array($x->query('.//w:delText | .//w:delInstrText', $e)) as $t) {
                    $k = $d->createElementNS(self::W, $t->localName === 'delText' ? 'w:t' : 'w:instrText');
                    $k->appendChild($d->createTextNode($t->textContent)); $t->parentNode->replaceChild($k, $t);
                }
                while ($e->firstChild) $e->parentNode->insertBefore($e->firstChild, $e);
                $e->parentNode->removeChild($e);
            }
        }
        foreach ($join as $p) {
            if (!$p->parentNode) continue;
            $next = $p->nextSibling;
            while ($next && $next->nodeType !== XML_ELEMENT_NODE) $next = $next->nextSibling;
            // No paragraph to join, or a section that ends here: not something the editor does. Stays, and is refused.
            if (!$next || $next->localName !== 'p' || $x->query('./w:pPr/w:sectPr', $p)->length) continue;
            if ($pPr = $x->query('./w:pPr', $p)->item(0)) self::plainOnly($pPr, $x, $as, $oldIds);
            // Text that was there looks as it did, also in the part before the new break: that part's settings go unseen below.
            // An empty one may look different, but it stays in the flow of the text: a frame could lie over other text.
            $like = self::settings($pPr) === self::settings($x->query('./w:pPr', $next)->item(0));
            if (!$like && (self::holdsMore($p) || !self::calm($pPr))) continue;
            $at = $next->firstChild;
            while ($at && ($at->nodeType !== XML_ELEMENT_NODE || $at->localName === 'pPr')) $at = $at->nextSibling;
            foreach (iterator_to_array($p->childNodes) as $k) if (!($k instanceof DOMElement && $k->localName === 'pPr')) $next->insertBefore($k, $at);
            $p->parentNode->removeChild($p);
        }
        return $n;
    }

    /**
     * What was added may hold text and its formatting only: a picture, link, field or object is refused, tracked or
     * not, and so is a change under another name or a second anchor for a comment that was there.
     */
    private static function plainOnly(DOMElement $e, DOMXPath $x, string $as, array $oldIds): void
    {
        $props = ['rPr', 'pPr', 'tcPr', 'trPr', 'tblPrEx']; $ok = self::EDITOR_CONTENT;
        if ($e->localName === 'tr') $ok = array_merge($ok, ['tc', 'p'], $props);
        foreach ($x->query('.//*', $e) as $k) {
            $look = in_array($e->localName, $props, true);
            for ($p = $k->parentNode; !$look && $p && $p !== $e; $p = $p->parentNode) $look = in_array($p->localName, $props, true);
            $good = $look ? in_array($k->namespaceURI, [self::W, self::W14], true) && !in_array($k->localName, ['p', 'r', 't', 'delText', 'drawing', 'pict', 'object', 'hyperlink', 'instrText', 'fldSimple', 'fldChar', 'altChunk'], true)
                          : $k->namespaceURI === self::W && in_array($k->localName, $ok, true);
            // What a formatting change was before is compared with the version, whoever made it.
            if ($good && $k->hasAttributeNS(self::W, 'author') && self::wattr($k, 'author') !== $as && $e->localName !== 'rPr' && $e->localName !== 'pPr') $good = false;
            if ($good && str_starts_with($k->localName, 'comment') && isset($oldIds[self::wattr($k, 'id')])) $good = false;
            if (!$good) throw new ContractDocxException('contracts.ed_err_content');
        }
    }

    /** The parts beside the comments (threads, who, when) hold attributes only, and threads that were there stay as they were. */
    private static function commentExtras(array $old, array $new): void
    {
        foreach (array_slice(self::EDITOR_COMMENT_PARTS, 1) as $n) {
            if (!isset($new[$n])) { if (isset($old[$n])) throw new ContractDocxException('contracts.ed_err_comment'); continue; }
            $d = self::dom($new[$n]);
            if (trim($d->documentElement->textContent) !== '') throw new ContractDocxException('contracts.ed_err_content');
            if ($n !== 'word/commentsExtended.xml') continue;
            $seen = [];
            foreach ($d->documentElement->childNodes as $k) {
                if (!$k instanceof DOMElement) continue;
                $id = $k->getAttributeNS(self::W15, 'paraId');
                if ($k->localName !== 'commentEx' || $k->namespaceURI !== self::W15 || $k->firstElementChild || isset($seen[$id])) throw new ContractDocxException('contracts.ed_err_comment');
                $seen[$id] = true;
            }
            if (!isset($old[$n])) continue;
            $threads = function (DOMDocument $d): array {
                $t = [];
                foreach ($d->getElementsByTagNameNS(self::W15, 'commentEx') as $e) $t[$e->getAttributeNS(self::W15, 'paraId')] = $e->getAttributeNS(self::W15, 'paraIdParent');
                return $t;
            };
            $is = $threads($d);
            foreach ($threads(self::dom($old[$n])) as $id => $parent) if (($is[$id] ?? null) !== $parent) throw new ContractDocxException('contracts.ed_err_comment');
        }
    }

    /** Which comments are marked as resolved: [id => bool]. */
    private static function resolvedComments(array $parts): array
    {
        $done = []; $out = [];
        if (isset($parts['word/commentsExtended.xml'])) {
            foreach (self::dom($parts['word/commentsExtended.xml'])->getElementsByTagNameNS(self::W15, 'commentEx') as $e) {
                $done[$e->getAttributeNS(self::W15, 'paraId')] = in_array($e->getAttributeNS(self::W15, 'done'), ['1', 'true', 'on'], true);
            }
        }
        if (!isset($parts['word/comments.xml'])) return [];
        foreach (self::dom($parts['word/comments.xml'])->getElementsByTagNameNS(self::W, 'comment') as $c) {
            $out[self::wattr($c, 'id')] = false;
            foreach ($c->getElementsByTagNameNS(self::W, 'p') as $p) if (!empty($done[$p->getAttributeNS(self::W14, 'paraId')])) $out[self::wattr($c, 'id')] = true;
        }
        return $out;
    }

    /** The editor's document as a file to keep: the lock taken off, the new changes under $name. Nothing is checked. */
    public static function editorDownload(string $sent, string $as, string $name, string $dateUtc): string
    {
        return self::rewrite($sent, function (ZipArchive $z, array $names) use ($as, $name, $dateUtc) {
            $put = [];
            foreach ($names as $n) {
                if (!preg_match(self::TEXT_PARTS, $n) && !in_array($n, self::EDITOR_COMMENT_PARTS, true)) continue;
                $put[$n] = self::signEditor((string)self::part($z, $n), $as, $name, $dateUtc);
            }
            $xml = self::part($z, 'word/settings.xml');
            if ($xml !== null) {
                $d = self::dom($xml);
                foreach (iterator_to_array(self::xp($d)->query('/w:settings/w:documentProtection')) as $n) $n->parentNode->removeChild($n);
                $put['word/settings.xml'] = (string)$d->saveXML();
            }
            return $put;
        });
    }

    private static function newAnchors(string $xml, array $oldIds): bool
    {
        if (!preg_match_all('/commentReference\b[^>]*:id="([^"]*)"/', $xml, $m)) return false;
        foreach ($m[1] as $id) if (!isset($oldIds[$id])) return true;
        return false;
    }

    /** Put the person's name and the server's time on what $as made. */
    private static function signEditor(string $xml, string $as, string $name, string $dateUtc): string
    {
        $d = self::dom($xml);
        foreach (self::xp($d)->query('//@*[local-name() = "author"]') as $a) {
            if ($a->value !== $as) continue;
            $e = $a->ownerElement;
            foreach (iterator_to_array($e->attributes) as $k) {
                if ($k->localName === 'author') $k->value = htmlspecialchars($name, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                elseif ($k->localName === 'date' || $k->localName === 'dateUtc') $k->value = $dateUtc;
                elseif ($k->localName === 'initials') $k->value = htmlspecialchars(mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', $name) ?: [], 0, 3)))), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            }
        }
        return (string)$d->saveXML();
    }

    /** The relationships and content types of the version, plus those of comment parts it did not have. */
    private static function commentLinks(array $old, array $new): array
    {
        $put = []; $rels = $old['word/_rels/document.xml.rels'] ?? '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';
        $types = $old['[Content_Types].xml'] ?? '';
        $kind = ['word/comments.xml' => ['http://schemas.openxmlformats.org/officeDocument/2006/relationships/comments', 'comments'],
                 'word/commentsExtended.xml' => ['http://schemas.microsoft.com/office/2011/relationships/commentsExtended', 'commentsExtended'],
                 'word/commentsIds.xml' => ['http://schemas.microsoft.com/office/2016/09/relationships/commentsIds', 'commentsIds'],
                 'word/commentsExtensible.xml' => ['http://schemas.microsoft.com/office/2018/08/relationships/commentsExtensible', 'commentsExtensible'],
                 'word/people.xml' => ['http://schemas.microsoft.com/office/2011/relationships/people', 'people']];
        foreach ($kind as $n => [$type, $ct]) {
            if (!isset($new[$n]) || isset($old[$n])) continue;
            for ($i = 1; strpos($rels, 'Id="rIdE' . $i . '"') !== false; $i++);
            $rels = preg_replace('~</(\w+:)?Relationships>\s*$~', '<$1Relationship Id="rIdE' . $i . '" Type="' . $type . '" Target="' . basename($n) . '"/></$1Relationships>', $rels);
            $types = preg_replace('~</(\w+:)?Types>\s*$~', '<$1Override PartName="/' . $n . '" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.' . $ct . '+xml"/></$1Types>', $types);
            $put['word/_rels/document.xml.rels'] = $rels; $put['[Content_Types].xml'] = $types;
        }
        return $put;
    }

    private static function canonicalPart(DOMDocument $d, array $oldIds): string
    {
        $out = [];
        foreach ($d->documentElement->childNodes as $k) self::canonical($k, $oldIds, '', $out);
        return self::flat($out);
    }

    /** Neighboring text with the same formatting in the same tracked change is one text, however it is cut into runs. */
    private static function flat(array $out): string
    {
        $s = ''; $last = null;
        foreach ($out as [$how, $text]) {
            if ($how === null || $how !== $last) $s .= $how === null ? '' : "\x02$how\x03";
            $s .= $text; $last = $how;
        }
        return $s;
    }

    /**
     * An element as text that is the same for two files that say the same thing: attributes and properties sorted,
     * editing marks without meaning left out, tracked changes as a property of each text in them. Fills $out with
     * [how the text looks, text], or [null, markup]. XML holds no control characters, so they separate safely.
     */
    private static function canonical(DOMNode $e, array $oldIds, string $in, array &$out): void
    {
        if (!$e instanceof DOMElement) { if ($e instanceof DOMText && trim($e->data) !== '') $out[] = [null, $e->data]; return; }
        $ln = $e->localName;
        if ($e->namespaceURI === self::W) {
            switch ($ln) {
                case 'proofErr': case 'lastRenderedPageBreak': return;
                case 'commentRangeStart': case 'commentRangeEnd': case 'commentReference':
                    if (isset($oldIds[self::wattr($e, 'id')])) $out[] = [null, "\x05$ln:" . self::wattr($e, 'id') . "\x06"];
                    return;
                case 'ins': case 'del': case 'moveFrom': case 'moveTo': case 'hyperlink': case 'smartTag':
                    if (in_array($e->parentNode->localName, ['rPr', 'trPr'], true)) break;
                    foreach ($e->childNodes as $k) self::canonical($k, $oldIds, $in . "\x07$ln" . self::attrs($e), $out);
                    return;
                case 'r':
                    $p = '';
                    foreach ($e->childNodes as $k) if ($k instanceof DOMElement && $k->localName === 'rPr' && $k->namespaceURI === self::W) $p = self::props($k, $oldIds);
                    foreach ($e->childNodes as $k) {
                        if (!($k instanceof DOMElement) || ($k->localName === 'rPr' && $k->namespaceURI === self::W)) continue;
                        // A tab or a hyphen that does not break is one character, written as such or as an element.
                        $text = $k->namespaceURI !== self::W ? null : (['noBreakHyphen' => "\u{2011}", 'softHyphen' => "\u{00AD}", 'tab' => "\t"][$k->localName]
                              ?? (in_array($k->localName, ['t', 'delText'], true) ? $k->textContent : null));
                        if ($text !== null) {
                            if ($text !== '') $out[] = ["$in\x07$p", $text];
                            continue;
                        }
                        $part = [];
                        self::canonical($k, $oldIds, $in, $part);
                        if (!$part) continue;
                        // An anchor of a comment looks like nothing; anything else in a run has the run's formatting.
                        if (!str_starts_with($k->localName, 'comment')) $out[] = [null, "\x08$in\x07$p"];
                        array_push($out, ...$part);
                    }
                    return;
                case 'rPr': case 'pPr': case 'trPr': case 'tcPr': case 'tblPr': case 'sectPr':
                    // Of a covered cell only its place in the table counts.
                    if ($ln === 'tcPr' && self::mergedAway($e->parentNode)) {
                        foreach ($e->childNodes as $k) if ($k instanceof DOMElement && $k->localName === 'gridSpan') $out[] = [null, "\x05gridSpan" . self::attrs($k) . "\x06"];
                        $out[] = [null, "\x05covered\x06"];
                        return;
                    }
                    $p = self::props($e, $oldIds);
                    if ($p !== '') $out[] = [null, $p];
                    return;
                case 'cr':
                    $out[] = [null, "\x05" . self::W . "|br\x06\x05/br\x06"];
                    return;
                case 'p':
                    // An empty paragraph has to follow a table that ends a cell or the document; the editor adds it.
                    if (!$e->firstChild && self::beside($e, 'previousSibling') === 'tbl' && in_array(self::beside($e, 'nextSibling'), ['', 'sectPr'], true)) return;
                    if ($e->textContent === '' && self::mergedAway($e->parentNode)) return;
                    break;
                case 'tblGrid':
                    // Only column widths, and made again from the cells when it is missing or does not fit them.
                    return;
            }
        }
        // What stands in someone's change is part of it, also when it is no text.
        $out[] = [null, ($e->namespaceURI === self::W && in_array($ln, self::SHAPE_RANGES, true) ? '' : $in) . "\x05" . $e->namespaceURI . '|' . $ln . self::attrs($e) . "\x06"];
        foreach ($e->childNodes as $k) self::canonical($k, $oldIds, $in, $out);
        $out[] = [null, "\x05/$ln\x06"];
    }

    /** The name of the element before or after this one, '' when it is the first or last. */
    private static function beside(DOMElement $e, string $way): string
    {
        for ($n = $e->$way; $n && !($n instanceof DOMElement); $n = $n->$way);
        return $n ? $n->localName : '';
    }

    /** Is this a table cell that a cell above it covers? What is in it is not shown. */
    private static function mergedAway(?DOMNode $tc): bool
    {
        if (!$tc instanceof DOMElement || $tc->localName !== 'tc') return false;
        foreach ($tc->childNodes as $pr) {
            if (!$pr instanceof DOMElement || $pr->localName !== 'tcPr') continue;
            foreach ($pr->childNodes as $m) if ($m instanceof DOMElement && $m->localName === 'vMerge') return in_array(self::wattr($m, 'val'), ['', 'continue'], true);
        }
        return false;
    }

    private static function props(DOMElement $e, array $oldIds): string
    {
        $c = [];
        foreach ($e->childNodes as $k) {
            if (!($k instanceof DOMElement)) continue;
            if (in_array($k->localName, ['rPr', 'pPr'], true)) $s = self::props($k, $oldIds);
            else { $o = []; self::canonical($k, $oldIds, '', $o); $s = self::flat($o); }
            if ($s !== '') $c[] = $s;
        }
        sort($c, SORT_STRING);
        return $c ? "\x05$e->localName\x06" . implode('', $c) . "\x05/$e->localName\x06" : '';
    }

    private static function attrs(DOMElement $e): string
    {
        $a = []; $change = $e->hasAttributeNS(self::W, 'author');
        foreach ($e->attributes as $k) {
            // Word's own numbering of editing sessions and paragraphs, and the running id of a change.
            if (str_starts_with($k->localName, 'rsid') || in_array($k->localName, ['paraId', 'textId'], true) || ($change && $k->localName === 'id')) continue;
            if ($k->prefix === 'xml' && $k->localName === 'space') continue;
            // Ids and the stacking number a drawing is given anew, and the note that a field's result is to be worked out again.
            if (in_array($k->localName, ['anchorId', 'editId', 'relativeHeight'], true) || ($k->localName === 'dirty' && in_array($e->localName, ['fldChar', 'fldSimple'], true))) continue;
            $v = $k->value;
            // Names of namespaces by their short form: what counts is what they stand for.
            if ($k->localName === 'Requires') $v = implode(' ', array_map(fn($p) => (string)$e->lookupNamespaceURI($p), preg_split('/\s+/', trim($v)) ?: []));
            if ($k->localName === 'val' && $k->namespaceURI === self::W) {
                if (in_array($e->localName, self::ON_OFF, true)) $v = ['0' => 'false', 'off' => 'false', '1' => 'true', 'on' => 'true'][$v] ?? $v;
                // Said or left out, these mean the same.
                if (($v === 'true' && in_array($e->localName, self::ON_OFF, true)) || ($v === 'continue' && $e->localName === 'vMerge')) continue;
            }
            $a[] = $k->namespaceURI . '|' . $k->localName . '=' . $v;
        }
        sort($a, SORT_STRING);
        return $a ? ' ' . implode("\x01", $a) : '';
    }
}
