<?php
// ContractDocx: Version stamps, tracked revision lists and groups, and run helpers. A trait of ContractDocx: methods
// only; its constants and properties stay on the class.

trait ContractDocxStamps
{
    /**
     * Put $value in a custom document property (File > Info > Properties in
     * Word). Word keeps custom properties when the file is edited and saved,
     * so a copy that comes back can be matched to the version that was sent.
     */
    public static function stamp(string $bytes, string $value): string
    {
        return self::rewrite($bytes, function (ZipArchive $z, array $names) use ($value) {
            $ch = [];
            $xml = self::part($z, 'docProps/custom.xml');
            $d = self::dom($xml ?? '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="' . self::CUSTOM_NS . '" xmlns:vt="' . self::VT_NS . '"/>');
            $x = new DOMXPath($d); $x->registerNamespace('cp', self::CUSTOM_NS);
            $pid = 1;
            foreach ($x->query('/cp:Properties/cp:property') as $p) {
                if ($p->getAttribute('name') === self::STAMP_PROP) { $p->parentNode->removeChild($p); continue; }
                $pid = max($pid, (int)$p->getAttribute('pid'));
            }
            $p = $d->createElementNS(self::CUSTOM_NS, 'property');
            $p->setAttribute('fmtid', self::CUSTOM_FMTID);
            $p->setAttribute('pid', (string)($pid + 1));
            $p->setAttribute('name', self::STAMP_PROP);
            $v = $d->createElementNS(self::VT_NS, 'vt:lpwstr');
            $v->appendChild($d->createTextNode($value));
            $p->appendChild($v);
            $d->documentElement->appendChild($p);
            $ch['docProps/custom.xml'] = (string)$d->saveXML();
            if ($xml === null) {
                $ct = self::part($z, '[Content_Types].xml') ?? '';
                if (strpos($ct, '/docProps/custom.xml') === false) {
                    $ch['[Content_Types].xml'] = str_replace('</Types>', '<Override PartName="/docProps/custom.xml" ContentType="application/vnd.openxmlformats-officedocument.custom-properties+xml"/></Types>', $ct);
                }
                $rels = self::part($z, '_rels/.rels') ?? '';
                if (strpos($rels, 'relationships/custom-properties"') === false) {
                    $ch['_rels/.rels'] = str_replace('</Relationships>', '<Relationship Id="rIdFtprmP1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/custom-properties" Target="docProps/custom.xml"/></Relationships>', $rels);
                }
            }
            return $ch;
        });
    }

    /** The stamp written by stamp(), or '' if there is none. */
    public static function readStamp(string $bytes): string
    {
        $found = '';
        self::rewrite($bytes, function (ZipArchive $z) use (&$found) {
            $xml = self::part($z, 'docProps/custom.xml');
            if ($xml === null) return null;
            try { $d = self::dom($xml); } catch (Throwable $e) { return null; }
            $x = new DOMXPath($d); $x->registerNamespace('cp', self::CUSTOM_NS);
            foreach ($x->query('/cp:Properties/cp:property') as $p) {
                if ($p->getAttribute('name') === self::STAMP_PROP) $found = mb_substr(trim($p->textContent), 0, 200);
            }
            return null;
        });
        return $found;
    }

    /**
     * The tracked text changes in the body that can be decided one by one:
     * an insertion, a deletion, or a deletion directly followed by an
     * insertion from the same author (a replacement), also a deletion inside
     * someone's insertion. Moves, paragraph-mark, table-row and formatting
     * changes, other nested changes and changes in
     * headers, footers and notes are counted in 'other' and left for Word.
     * Returns ['groups' => [[kind, author, date, removed, added, paragraph]], 'other' => n].
     */
    public static function listRevisions(string $bytes): array
    {
        $out = ['groups' => [], 'other' => 0];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$out) {
            $xml = self::part($z, 'word/document.xml');
            if ($xml === null) throw new ContractDocxException('contracts.err_corrupt');
            $d = self::dom($xml); $x = self::xp($d);
            [$groups, $other] = self::revisionGroups($x);
            foreach ($groups as $g) {
                $removed = ''; $added = '';
                foreach ($g['els'] as $e) {
                    foreach ($x->query('.//w:delText | .//w:t | .//w:tab', $e) as $t) {
                        // Struck by someone inside this insertion: listed as that change, not as added text.
                        if ($e->localName === 'ins' && $x->query('ancestor::w:del', $t)->length) continue;
                        $txt = $t->localName === 'tab' ? "\t" : $t->textContent;
                        if ($e->localName === 'del') $removed .= $txt; else $added .= $txt;
                    }
                }
                $p = $g['els'][0]; while ($p && !($p instanceof DOMElement && $p->localName === 'p')) $p = $p->parentNode;
                $ctx = '';
                if ($p) foreach ($x->query('.//w:t | .//w:delText', $p) as $t) { if ($x->query('ancestor::w:del', $t)->length === 0) $ctx .= $t->textContent; }
                $out['groups'][] = ['kind' => $g['kind'], 'author' => self::wattr($g['els'][0], 'author'), 'date' => self::wattr($g['els'][0], 'date'),
                                    'removed' => mb_substr($removed, 0, ContractReviewService::EDIT_MAX), 'added' => mb_substr($added, 0, ContractReviewService::EDIT_MAX), 'paragraph' => mb_substr($ctx, 0, 600)];
            }
            $out['other'] = $other;
            foreach (self::revisionParts($names) as $n) {
                if ($n === 'word/document.xml') continue;
                $px = self::part($z, $n);
                if ($px !== null) $out['other'] += preg_match_all('/<w:(ins|del|moveFrom|moveTo)\b/', $px);
            }
            return null;
        });
        return $out;
    }

    /**
     * Accept or reject tracked changes chosen by listRevisions() index:
     * $decisions = [index => 'accept'|'reject'|'propose']. Undecided changes
     * stay tracked. 'propose' answers their change with our own wording
     * ($proposals[index]) as OUR tracked change: their insertion is replaced
     * by our inserted text, and text they deleted stays deleted, now as our
     * deletion, so the other party sees an ordinary counter-redline in Word.
     * Returns [bytes, accepted, rejected, proposed].
     */
    public static function resolveRevisions(string $bytes, array $decisions, array $proposals = [], string $author = '', string $dateUtc = ''): array
    {
        $acc = 0; $rej = 0; $prop = 0;
        $out = self::rewrite($bytes, function (ZipArchive $z) use ($decisions, $proposals, $author, $dateUtc, &$acc, &$rej, &$prop) {
            $xml = self::part($z, 'word/document.xml');
            if ($xml === null) throw new ContractDocxException('contracts.err_corrupt');
            $d = self::dom($xml); $x = self::xp($d);
            [$groups] = self::revisionGroups($x);
            foreach ($decisions as $i => $what) {
                if (!isset($groups[$i]) || !in_array($what, ['accept', 'reject', 'propose'], true)) throw new ContractDocxException('contracts.err_revision');
                if ($what === 'propose' && trim((string)($proposals[$i] ?? '')) === '') throw new ContractDocxException('contracts.err_propose_empty');
            }
            $nextId = 1;
            foreach ($x->query('//w:ins/@w:id | //w:del/@w:id | //w:comment/@w:id | //w:bookmarkStart/@w:id') as $a) $nextId = max($nextId, (int)$a->value + 1);
            $nextId = max($nextId, 9000);
            $touched = [];
            foreach ($decisions as $i => $what) {
                if ($what === 'propose') {
                    $els = $groups[$i]['els'];
                    // Run formatting of their text, so our wording looks the same.
                    $rPr = $x->query('./w:r/w:rPr', $els[0])->item(0);
                    $ins = $d->createElementNS(self::W, 'w:ins');
                    $ins->setAttributeNS(self::W, 'w:id', (string)$nextId++);
                    $ins->setAttributeNS(self::W, 'w:author', $author);
                    $ins->setAttributeNS(self::W, 'w:date', $dateUtc);
                    $r = $d->createElementNS(self::W, 'w:r');
                    if ($rPr) $r->appendChild($rPr->cloneNode(true));
                    $t = $d->createElementNS(self::W, 'w:t');
                    $t->setAttribute('xml:space', 'preserve');
                    $t->appendChild($d->createTextNode((string)$proposals[$i]));
                    $r->appendChild($t);
                    $ins->appendChild($r);
                    $last = $els[count($els) - 1];
                    $last->parentNode->insertBefore($ins, $last->nextSibling);
                    foreach ($els as $e) {
                        if ($e->localName === 'ins') { $e->parentNode->removeChild($e); continue; }
                        // Their deletion stands, as ours.
                        $e->setAttributeNS(self::W, 'w:author', $author);
                        $e->setAttributeNS(self::W, 'w:date', $dateUtc);
                    }
                    $prop++;
                    continue;
                }
                $p = $groups[$i]['els'][0]->parentNode;
                if ($p instanceof DOMElement && $p->localName === 'ins') $p = $p->parentNode;
                if ($p) { $touched[spl_object_id($p)][0] = $p; $touched[spl_object_id($p)][1][$what] = true; }
                foreach ($groups[$i]['els'] as $e) {
                    if (!($in = $e->parentNode)) continue; // went with the change around it
                    $keep = ($e->localName === 'ins') === ($what === 'accept');
                    if ($keep) {
                        // Becomes ordinary text: unwrap; deleted text becomes text again.
                        // Someone's deletion inside an accepted insertion stays a tracked deletion.
                        foreach ($e->localName === 'ins' ? [] : iterator_to_array($x->query('.//w:delText | .//w:delInstrText', $e)) as $t) {
                            $n = $d->createElementNS(self::W, $t->localName === 'delText' ? 'w:t' : 'w:instrText');
                            $n->setAttribute('xml:space', 'preserve');
                            $n->appendChild($d->createTextNode($t->textContent));
                            $t->parentNode->replaceChild($n, $t);
                        }
                        while ($e->firstChild) $e->parentNode->insertBefore($e->firstChild, $e);
                    }
                    $in->removeChild($e);
                    if (self::isIns($in) && !$x->query('./*', $in)->length && $in->parentNode) $in->parentNode->removeChild($in);
                }
                if ($what === 'accept') $acc++; else $rej++;
            }
            // A whole paragraph added (or removed) with a tracked paragraph mark:
            // once all of its text is decided the same way, settle the mark too,
            // so no empty tracked paragraph is left behind.
            foreach ($touched as [$p, $whats]) {
                if (count($whats) !== 1 || $x->query('./w:ins | ./w:del', $p)->length) continue;
                $mark = $x->query('./w:pPr/w:rPr/w:ins | ./w:pPr/w:rPr/w:del', $p)->item(0);
                if (!$mark) continue;
                $what = array_key_first($whats);
                $empty = $x->query('.//w:t', $p)->length === 0;
                $markGoes = ($mark->localName === 'ins') === ($what === 'accept');
                if ($markGoes) $mark->parentNode->removeChild($mark);
                elseif ($empty && $x->query('//w:body//w:p')->length > 1) $p->parentNode->removeChild($p);
            }
            return ['word/document.xml' => (string)$d->saveXML()];
        });
        return [$out, $acc, $rej, $prop];
    }

    /** The parts of a Word file that hold contract text. */
    private const TEXT_PARTS = '~^word/(?:document|header\d*|footer\d*|footnotes|endnotes)\.xml$~';

    /** Who made a tracked change and when. Word saves the time to the minute, so seconds are left out. */
    private static function changeKey(DOMElement $e): string
    {
        $t = strtotime(self::wattr($e, 'date'));
        return self::wattr($e, 'author') . "\0" . ($t ? gmdate('Y-m-d H:i', $t) : self::wattr($e, 'date'));
    }

    /** Keys of every tracked change in the file, nested ones included: [key => true]. */
    public static function changeKeys(string $bytes): array
    {
        $keys = [];
        self::rewrite($bytes, function (ZipArchive $z, array $names) use (&$keys) {
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $d = self::dom((string)self::part($z, $n));
                foreach (self::xp($d)->query('//w:ins | //w:del | //w:moveFrom | //w:moveTo') as $e) $keys[self::changeKey($e)] = true;
            }
            return null;
        });
        return $keys;
    }

    /**
     * Reject every tracked change whose key is not in $keep; the ones in $keep stay tracked. Changes nested in another
     * author's change are settled too: a deletion of theirs inside an insertion of ours gives our text back.
     * Returns [bytes, how many changes were kept].
     */
    public static function rejectOthers(string $bytes, array $keep): array
    {
        $kept = 0;
        $out = self::rewrite($bytes, function (ZipArchive $z, array $names) use ($keep, &$kept) {
            $parts = [];
            foreach (preg_grep(self::TEXT_PARTS, $names) as $n) {
                $d = self::dom((string)self::part($z, $n)); $x = self::xp($d);
                // Innermost first, so a change is settled before the one around it.
                foreach (array_reverse(iterator_to_array($x->query('//w:ins | //w:del | //w:moveFrom | //w:moveTo'))) as $e) {
                    if (isset($keep[self::changeKey($e)])) { $kept++; continue; }
                    $added = in_array($e->localName, ['ins', 'moveTo'], true);
                    $in = $e->parentNode->localName;
                    if ($in === 'rPr') {
                        // A paragraph mark they added goes again: marked deleted, it joins the next paragraph.
                        if ($added) $e->parentNode->insertBefore($d->createElementNS(self::W, 'w:del'), $e);
                        $e->parentNode->removeChild($e);
                    } elseif ($in === 'trPr') {
                        if ($added && ($row = $e->parentNode->parentNode) && $row->parentNode) $row->parentNode->removeChild($row);
                        else $e->parentNode->removeChild($e);
                    } else {
                        if (!$added) {
                            foreach (iterator_to_array($x->query('.//w:delText', $e)) as $t) {
                                $txt = $d->createElementNS(self::W, 'w:t');
                                $txt->setAttribute('xml:space', 'preserve');
                                $txt->appendChild($d->createTextNode($t->textContent));
                                $t->parentNode->replaceChild($txt, $t);
                            }
                            while ($e->firstChild) $e->parentNode->insertBefore($e->firstChild, $e);
                        }
                        $e->parentNode->removeChild($e);
                    }
                }
                $parts[$n] = (string)$d->saveXML();
            }
            return $parts;
        });
        return [$out, $kept];
    }

    /** Decidable tracked-change groups in document order, and the count of other tracked changes. */
    private static function revisionGroups(DOMXPath $x): array
    {
        $groups = []; $other = 0;
        $all = iterator_to_array($x->query('//w:body//w:ins | //w:body//w:del | //w:body//w:moveFrom | //w:body//w:moveTo | //w:body//w:rPrChange | //w:body//w:pPrChange'));
        $simple = [];
        foreach ($all as $e) {
            $ln = $e->localName;
            $ok = ($ln === 'ins' || $ln === 'del')
               // In the paragraph itself, or a deletion inside someone's insertion there.
               && ($x->query('parent::w:p', $e)->length || ($ln === 'del' && $x->query('parent::w:ins/parent::w:p', $e)->length))
               && $x->query('./w:r | ./w:del/w:r', $e)->length > 0
               && $x->query($ln === 'ins' ? './*[not(self::w:r or self::w:del)] | ./w:del/*[not(self::w:r)]' : './*[not(self::w:r)]', $e)->length === 0
               && $x->query('.//w:ins | .//w:fldChar | .//w:instrText | .//w:delInstrText | .//w:drawing | .//w:object', $e)->length === 0;
            if ($ok) { $simple[] = $e; continue; }
            // A paragraph mark inserted / deleted with whole-paragraph text is
            // settled with that text (resolveRevisions); not counted twice.
            if (($ln === 'ins' || $ln === 'del') && $e->parentNode instanceof DOMElement && $e->parentNode->localName === 'rPr'
                && $x->query('parent::w:rPr/parent::w:pPr', $e)->length) continue;
            $other++;
        }
        $skip = [];
        foreach ($simple as $k => $e) {
            if (isset($skip[$k])) continue;
            $g = ['kind' => $e->localName === 'ins' ? 'insert' : 'delete', 'els' => [$e]];
            if ($e->localName === 'del' && isset($simple[$k + 1])) {
                $n = $e->nextSibling ?? (self::isIns($e->parentNode) ? $e->parentNode->nextSibling : null);
                while ($n && ($n instanceof DOMText ? trim($n->data) === '' : in_array($n->localName, ['proofErr', 'bookmarkStart', 'bookmarkEnd', 'commentRangeStart', 'commentRangeEnd'], true))) $n = $n->nextSibling;
                if ($n === $simple[$k + 1] && $n->localName === 'ins' && self::wattr($n, 'author') === self::wattr($e, 'author')) {
                    $g = ['kind' => 'replace', 'els' => [$e, $n]];
                    $skip[$k + 1] = true;
                }
            }
            $groups[] = $g;
        }
        return [$groups, $other];
    }

    private static function squash(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $s)) ?? '');
    }

    /** Visible text of one paragraph (tracked deletions left out, insertions kept). */
    private static function paraText(DOMXPath $x, DOMElement $p): string
    {
        return implode('', array_column(self::plainRuns($x, $p), 1));
    }

    /**
     * The paragraph's text runs in order: [run, text, plain]. "plain" runs sit
     * directly in the paragraph (not in a tracked insertion, hyperlink, field
     * or content control), so they can be split and marked deleted safely.
     */
    private static function plainRuns(DOMXPath $x, DOMElement $p, ?string $author = null): array
    {
        $out = [];
        foreach ($x->query('.//w:r[not(ancestor::w:del) and not(ancestor::w:moveFrom)]', $p) as $r) {
            // Skip runs of nested paragraphs (text boxes).
            $owner = $r->parentNode;
            while ($owner && !($owner instanceof DOMElement && $owner->namespaceURI === self::W && $owner->localName === 'p')) $owner = $owner->parentNode;
            if ($owner !== $p) continue;
            $rpr = $x->query('./w:rPr', $r)->item(0);
            if ($rpr && $x->query('./w:vanish | ./w:webHidden', $rpr)->length) continue;
            $text = '';
            foreach ($x->query('./w:t | ./w:tab', $r) as $t) $text .= $t->localName === 'tab' ? "\t" : $t->textContent;
            // Editable (true): a run straight in the paragraph, or in this
            // author's own pending insertion straight in the paragraph.
            // 'theirs': in another author's insertion (struck inside it, never removed).
            // false: links, fields, content controls, tabs.
            $par = $r->parentNode;
            $simple = $x->query('./w:tab | ./w:fldChar | ./w:instrText', $r)->length === 0;
            if ($par === $p) $plain = $simple;
            elseif (self::isIns($par) && $par->parentNode === $p) $plain = !$simple ? false : ($author !== null && $par->getAttributeNS(self::W, 'author') === $author ? true : 'theirs');
            else $plain = false;
            $out[] = [$r, $text, $plain];
        }
        return $out;
    }

    private static function isIns($n): bool
    {
        return $n instanceof DOMElement && $n->namespaceURI === self::W && $n->localName === 'ins';
    }

    /** Split someone's insertion after $node: what follows goes to a second one like it, so new text can go between. */
    private static function splitInsAfter(DOMElement $ins, DOMNode $node, int $nextId): int
    {
        if (!$node->nextSibling) return $nextId;
        $rest = $ins->cloneNode(false);
        $rest->setAttributeNS(self::W, 'w:id', (string)$nextId++);
        while ($node->nextSibling) $rest->appendChild($node->nextSibling);
        $ins->parentNode->insertBefore($rest, $ins->nextSibling);
        return $nextId;
    }

    /** Split $run after $at characters; $run keeps the head, the new run (returned) the tail. */
    private static function splitRun(DOMDocument $d, DOMElement $run, int $at, string $text): DOMElement
    {
        $x = self::xp($d);
        $tail = $run->cloneNode(true);
        $set = function (DOMElement $r, string $s) use ($x, $d) {
            $ts = iterator_to_array($x->query('./w:t', $r));
            foreach (array_slice($ts, 1) as $t) $r->removeChild($t);
            $t = $ts[0];
            while ($t->firstChild) $t->removeChild($t->firstChild);
            $t->appendChild($d->createTextNode($s));
            $t->setAttribute('xml:space', 'preserve');
        };
        $set($run, mb_substr($text, 0, $at));
        $set($tail, mb_substr($text, $at));
        $run->parentNode->insertBefore($tail, $run->nextSibling);
        return $tail;
    }
}
