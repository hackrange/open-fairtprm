<?php
/**
 * ContractDocx - reads and writes Word (.docx) contracts for the CLM module.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * analyze(): reads a .docx without changing it (the original bytes are kept
 * elsewhere, byte-for-byte) and returns three text views:
 *   - accepted: every tracked change accepted (the document as proposed),
 *   - rejected: every tracked change rejected (the baseline the other side
 *     claims to have started from),
 *   - visible: the accepted view without hidden, white or tiny text (what a
 *     reader sees; the only text ever given to AI review),
 * plus tracked-change counts and authors, comments, document metadata, text a
 * reader would not see (hidden, white, tiny), and risky content (macros,
 * external templates or objects, field codes that pull in outside content).
 * Comparing the text we sent with the REJECTED view of the returned file shows
 * edits made without track changes ("silent" changes).
 *
 * buildRedline(): writes a new .docx whose differences are native Word
 * tracked changes (w:ins / w:del), so it opens in Word, LibreOffice or Google
 * Docs and each change can be accepted or rejected there.
 *
 * pdfText(): text of a PDF version via pdftotext (no tracked changes exist).
 *
 * Hardening: ZIP entry count and expanded-size limits (zip bombs), no DTDs
 * (OOXML never has one; refuses XXE and entity expansion), LIBXML_NONET, and
 * macro-enabled documents are refused outright.
 */

class ContractDocxException extends RuntimeException {}

class ContractDocx
{
    const W  = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    const MC = 'http://schemas.openxmlformats.org/markup-compatibility/2006';
    const MAX_ENTRIES = 3000;
    const MAX_PART = 40 * 1024 * 1024;
    const MAX_TOTAL = 150 * 1024 * 1024;
    const MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    /** Is this file a Word document package (not a macro-enabled one)? */
    /**
     * Is this hidden text only the field tags another e-signature tool left to
     * position its boxes (for example "[companySignerSignature_JSMOAjW]",
     * "{{Sig_es_:signer1:signature}}", "[sig|req|signer1]", "\\s1\\")? Such tags are
     * white on purpose and harmless. Only whole, space-free tokens with a
     * signing word count, so a hidden sentence (an instruction to an AI
     * reviewer, say) never passes as a placeholder.
     */
    public static function isSignaturePlaceholder(string $text): bool
    {
        $t = trim($text);
        if ($t === '' || mb_strlen($t) > 300) return false;
        $tag = '(?:'
             . '\[[A-Za-z][A-Za-z0-9]{2,60}(?:_[A-Za-z0-9]{2,30}){0,3}(?:\|\|\d{1,3})?\]'        // [companySignerName_uq4Gefh], [x_y||3]
             . '|\[[A-Za-z]{2,12}(?:\|[A-Za-z0-9_:-]{0,30}){1,4}\]'                              // [sig|req|signer1]
             . '|\{\{\*?[A-Za-z0-9_:\-.]{2,80}\}\}'                                              // {{Sig_es_:signer1:signature}}
             . '|\\\\[A-Za-z]{1,12}\d{0,2}\\\\'                                                       // \s1\
             . '|/[A-Za-z]{1,6}\d{1,2}/'                                                          // /sn1/
             . ')';
        if (!preg_match('~^' . $tag . '(?:\s+' . $tag . ')*$~', $t)) return false;
        preg_match_all('~' . $tag . '~', $t, $m);
        foreach ($m[0] as $one) {
            if (!preg_match('~sig|sign|initial|date|name|title|text|check|email|company|party|^\\\\[sdnti]\d|^/(?:sn|dt|nm|tl|in)\d~i', $one)) return false;
        }
        return true;
    }

    /** Hidden findings that are not signature placeholders (the ones that matter). */
    public static function realHidden(array $hidden): array
    {
        return array_values(array_filter($hidden, fn($h) => !self::isSignaturePlaceholder((string)($h['text'] ?? ''))));
    }

    public static function isDocx(string $path): bool
    {
        $z = new ZipArchive();
        if ($z->open($path, ZipArchive::RDONLY) !== true) return false;
        $ok = $z->locateName('word/document.xml') !== false && $z->locateName('[Content_Types].xml') !== false;
        $z->close();
        return $ok;
    }

    public static function analyze(string $path): array
    {
        $z = new ZipArchive();
        if ($z->open($path, ZipArchive::RDONLY) !== true) throw new ContractDocxException('contracts.err_corrupt');
        try {
            if ($z->numFiles > self::MAX_ENTRIES) throw new ContractDocxException('contracts.err_too_large');
            $total = 0; $names = [];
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
            $docXml = self::part($z, 'word/document.xml');
            if ($docXml === null) throw new ContractDocxException('contracts.err_corrupt');

            $styles = self::styleMap(self::part($z, 'word/styles.xml'));
            $result = [
                'accepted' => [], 'rejected' => [], 'visible' => [],
                'stats' => ['insertions' => 0, 'deletions' => 0, 'moves' => 0, 'formatting' => 0],
                'authors' => [], 'last_change' => '', 'hidden' => [], 'risks' => [],
                'comments' => [], 'meta' => [],
            ];

            $partsInOrder = [['word/document.xml', '']];
            $groups = ['header' => '[Headers]', 'footer' => '[Footers]', 'footnotes' => '[Footnotes]', 'endnotes' => '[Endnotes]'];
            foreach ($groups as $prefix => $label) {
                $matches = array_values(array_filter($names, fn($n) => preg_match('#^word/' . $prefix . '\d*\.xml$#', $n)));
                natsort($matches);
                foreach (array_values($matches) as $k => $n) $partsInOrder[] = [$n, $k === 0 ? $label : ''];
            }
            foreach ($partsInOrder as [$name, $label]) {
                $xml = $name === 'word/document.xml' ? $docXml : self::part($z, $name);
                if ($xml === null) continue;
                $acc = []; $rej = []; $vis = [];
                self::walkPart($xml, $name, $styles, $acc, $rej, $result, $vis);
                // Footnote/endnote separators are empty paragraphs; skip empty parts.
                if ($label !== '' && (array_filter($acc, 'strlen') || array_filter($rej, 'strlen'))) {
                    $result['accepted'][] = $label; $result['rejected'][] = $label; $result['visible'][] = $label;
                }
                foreach ($acc as $p) $result['accepted'][] = $p;
                foreach ($rej as $p) $result['rejected'][] = $p;
                foreach ($vis as $p) $result['visible'][] = $p;
            }

            self::readComments(self::part($z, 'word/comments.xml'), $result);
            self::readRisks($z, $names, $docXml, $result);
            self::readMeta(self::part($z, 'docProps/core.xml'), self::part($z, 'docProps/app.xml'), $result);
            $result['authors'] = array_values(array_unique($result['authors']));
            return $result;
        } finally {
            $z->close();
        }
    }

    private static function part(ZipArchive $z, string $name): ?string
    {
        $st = $z->statName($name);
        if ($st === false) return null;
        if ((int)$st['size'] > self::MAX_PART) throw new ContractDocxException('contracts.err_too_large');
        $s = $z->getFromName($name);
        if ($s === false) return null;
        if (strlen($s) > self::MAX_PART) throw new ContractDocxException('contracts.err_too_large');
        return $s;
    }

    private static function dom(string $xml): DOMDocument
    {
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw new ContractDocxException('contracts.err_corrupt');
        }
        $prev = libxml_use_internal_errors(true);
        $d = new DOMDocument();
        $ok = $d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) throw new ContractDocxException('contracts.err_corrupt');
        return $d;
    }

    private static function xp(DOMDocument $d): DOMXPath
    {
        $x = new DOMXPath($d);
        $x->registerNamespace('w', self::W);
        $x->registerNamespace('mc', self::MC);
        return $x;
    }

    private static function wattr(DOMElement $e, string $name): string
    {
        return $e->hasAttributeNS(self::W, $name) ? $e->getAttributeNS(self::W, $name) : $e->getAttribute('w:' . $name);
    }

    /** Character style props that make text invisible: vanish, white, tiny. */
    private static function rprFlags(?DOMElement $rpr): array
    {
        $f = [];
        if (!$rpr) return $f;
        foreach ($rpr->childNodes as $c) {
            if (!$c instanceof DOMElement || $c->namespaceURI !== self::W) continue;
            $v = strtolower(self::wattr($c, 'val'));
            switch ($c->localName) {
                case 'vanish': case 'specVanish': case 'webHidden':
                    $f['vanish'] = !in_array($v, ['0', 'false', 'off'], true); break;
                case 'color':
                    $f['white'] = ($v === 'ffffff'); break;
                case 'sz':
                    if ($v !== '' && ctype_digit($v)) $f['tiny'] = ((int)$v <= 4); break;
                case 'rStyle':
                    $f['_rStyle'] = self::wattr($c, 'val'); break;
            }
        }
        return $f;
    }

    private static function styleMap(?string $xml): array
    {
        if ($xml === null) return [];
        $map = [];
        try { $d = self::dom($xml); } catch (ContractDocxException $e) { return []; }
        $x = self::xp($d);
        foreach ($x->query('//w:style') as $s) {
            $id = self::wattr($s, 'styleId');
            if ($id === '') continue;
            $rpr = $x->query('w:rPr', $s)->item(0);
            $based = $x->query('w:basedOn', $s)->item(0);
            $map[$id] = ['flags' => self::rprFlags($rpr instanceof DOMElement ? $rpr : null),
                         'based' => $based instanceof DOMElement ? self::wattr($based, 'val') : ''];
        }
        // Resolve basedOn chains (depth-limited against cycles).
        $resolved = [];
        foreach ($map as $id => $_) {
            $flags = []; $cur = $id; $depth = 0;
            $chain = [];
            while ($cur !== '' && isset($map[$cur]) && $depth++ < 12) { $chain[] = $map[$cur]['flags']; $cur = $map[$cur]['based']; }
            foreach (array_reverse($chain) as $f) { unset($f['_rStyle']); $flags = array_merge($flags, $f); }
            $resolved[$id] = $flags;
        }
        return $resolved;
    }

    private static function walkPart(string $xml, string $partName, array $styles, array &$acc, array &$rej, array &$result, array &$visible): void
    {
        $d = self::dom($xml);
        $x = self::xp($d);

        foreach ($x->query('//w:ins | //w:moveTo') as $e) {
            if ($x->query('.//w:t', $e)->length || $e->parentNode->localName === 'trPr') { $result['stats'][$e->localName === 'ins' ? 'insertions' : 'moves']++; }
            self::noteAuthor($e, $result);
        }
        foreach ($x->query('//w:del | //w:moveFrom') as $e) {
            if (($x->query('.//w:delText | .//w:t', $e)->length || $e->parentNode->localName === 'trPr') && $e->localName === 'del') $result['stats']['deletions']++;
            self::noteAuthor($e, $result);
        }
        foreach ($x->query('//w:rPrChange | //w:pPrChange | //w:sectPrChange | //w:tblPrChange | //w:trPrChange | //w:tcPrChange') as $e) {
            $result['stats']['formatting']++;
            self::noteAuthor($e, $result);
        }
        foreach ($x->query('//w:instrText') as $e) {
            $code = strtoupper(trim($e->textContent));
            if (preg_match('/^(INCLUDETEXT|INCLUDEPICTURE|DDEAUTO|DDE|LINK|IMPORT)\b/', $code, $m)) {
                $result['risks'][] = ['code' => 'field_' . strtolower($m[1]), 'detail' => mb_substr(trim($e->textContent), 0, 200)];
            }
        }

        // A tracked paragraph mark joins its paragraph to the next one in the
        // view where the mark does not exist (deleted mark: accepted view;
        // inserted mark: rejected view). A tracked table row exists only in
        // the view where it was not deleted / inserted.
        $paraIndex = 0; $carryA = null; $carryR = null; $carryV = null;
        foreach ($x->query('//w:p[not(ancestor::mc:Fallback)]') as $p) {
            $paraIndex++;
            $markDel = $x->query('w:pPr/w:rPr/w:del | w:pPr/w:rPr/w:moveFrom', $p)->length > 0;
            $markIns = $x->query('w:pPr/w:rPr/w:ins | w:pPr/w:rPr/w:moveTo', $p)->length > 0;
            $rowDel = $x->query('ancestor::w:tr[1][w:trPr/w:del]', $p)->length > 0;
            $rowIns = $x->query('ancestor::w:tr[1][w:trPr/w:ins]', $p)->length > 0;
            $pStyle = $x->query('w:pPr/w:pStyle', $p)->item(0);
            $pFlags = ($pStyle instanceof DOMElement) ? ($styles[self::wattr($pStyle, 'val')] ?? []) : [];
            $a = ''; $r = ''; $vis = ''; $hidden = [];
            $nodes = $x->query('.//w:t | .//w:delText | .//w:tab[not(parent::w:tabs)] | .//w:br | .//w:cr | .//w:noBreakHyphen', $p);
            foreach ($nodes as $n) {
                // Text belongs to its nearest paragraph (text boxes are their own).
                $owner = $n->parentNode; $ins = false; $del = ($n->localName === 'delText'); $run = null;
                while ($owner && !($owner instanceof DOMElement && $owner->namespaceURI === self::W && $owner->localName === 'p')) {
                    if ($owner instanceof DOMElement && $owner->namespaceURI === self::W) {
                        $ln = $owner->localName;
                        if ($ln === 'ins' || $ln === 'moveTo') $ins = true;
                        elseif ($ln === 'del' || $ln === 'moveFrom') $del = true;
                        elseif ($ln === 'r' && !$run) $run = $owner;
                    }
                    $owner = $owner->parentNode;
                }
                if ($owner !== $p) continue;
                switch ($n->localName) {
                    case 't': case 'delText': $txt = $n->textContent; break;
                    case 'tab': $txt = "\t"; break;
                    case 'noBreakHyphen': $txt = '-'; break;
                    default: $txt = ' ';
                }
                if (!$del) $a .= $txt;
                if (!$ins) $r .= $txt;
                $isHidden = false;
                if ($run && trim($txt) !== '') {
                    $rpr = $x->query('w:rPr', $run)->item(0);
                    $f = self::rprFlags($rpr instanceof DOMElement ? $rpr : null);
                    $eff = $pFlags;
                    if (!empty($f['_rStyle']) && isset($styles[$f['_rStyle']])) $eff = array_merge($eff, $styles[$f['_rStyle']]);
                    unset($f['_rStyle']);
                    $eff = array_merge($eff, $f);
                    foreach (['vanish', 'white', 'tiny'] as $why) {
                        if (!empty($eff[$why])) { $hidden[$why] = ($hidden[$why] ?? '') . $txt; $isHidden = true; break; }
                    }
                }
                if (!$del && !$isHidden) $vis .= $txt;
            }
            if (!$rowDel) {
                if ($carryA !== null) { $a = $carryA . $a; $vis = $carryV . $vis; $carryA = null; $carryV = null; }
                if ($markDel) { $carryA = $a; $carryV = $vis; } else { $acc[] = $a; $visible[] = $vis; }
            }
            if (!$rowIns) {
                if ($carryR !== null) { $r = $carryR . $r; $carryR = null; }
                if ($markIns) $carryR = $r; else $rej[] = $r;
            }
            foreach ($hidden as $why => $t) {
                if (trim($t) === '' || count($result['hidden']) >= 100) continue;
                $result['hidden'][] = ['part' => basename($partName), 'paragraph' => $paraIndex, 'reason' => $why,
                                       'text' => mb_substr(trim($t), 0, 300)];
            }
        }
        if ($carryA !== null) { $acc[] = $carryA; $visible[] = $carryV; }
        if ($carryR !== null) $rej[] = $carryR;
    }

    private static function noteAuthor(DOMElement $e, array &$result): void
    {
        $a = trim(self::wattr($e, 'author'));
        if ($a !== '' && count($result['authors']) < 200) $result['authors'][] = mb_substr($a, 0, 120);
        $dt = self::wattr($e, 'date');
        if ($dt !== '' && $dt > $result['last_change']) $result['last_change'] = mb_substr($dt, 0, 25);
    }

    private static function readComments(?string $xml, array &$result): void
    {
        if ($xml === null) return;
        $d = self::dom($xml);
        $x = self::xp($d);
        foreach ($x->query('//w:comment') as $c) {
            $author = mb_substr(trim(self::wattr($c, 'author')), 0, 120);
            if ($author !== '') $result['authors'][] = $author;
            if (count($result['comments']) < 200) {
                $text = trim(preg_replace('/\s+/u', ' ', implode(' ', array_map(fn($t) => $t->textContent, iterator_to_array($x->query('.//w:t', $c))))));
                $result['comments'][] = ['author' => $author, 'date' => mb_substr(self::wattr($c, 'date'), 0, 25), 'text' => mb_substr($text, 0, 500)];
            }
        }
    }

    private static function readRisks(ZipArchive $z, array $names, string $docXml, array &$result): void
    {
        $emb = count(array_filter($names, fn($n) => str_starts_with($n, 'word/embeddings/')));
        if ($emb) $result['risks'][] = ['code' => 'embedded_objects', 'detail' => (string)$emb];
        if (stripos($docXml, 'altChunk') !== false) $result['risks'][] = ['code' => 'alt_chunk', 'detail' => ''];
        foreach ($names as $n) {
            if (!preg_match('#^word/_rels/[^/]+\.rels$#', $n)) continue;
            $xml = self::part($z, $n);
            if ($xml === null) continue;
            try { $d = self::dom($xml); } catch (ContractDocxException $e) { continue; }
            foreach ($d->getElementsByTagName('Relationship') as $rel) {
                if (strcasecmp($rel->getAttribute('TargetMode'), 'External') !== 0) continue;
                $type = basename($rel->getAttribute('Type'));
                if ($type === 'hyperlink') continue;
                $result['risks'][] = ['code' => 'external_' . preg_replace('/[^a-zA-Z]/', '', $type), 'detail' => mb_substr($rel->getAttribute('Target'), 0, 200)];
            }
        }
        $settings = self::part($z, 'word/settings.xml');
        if ($settings !== null && strpos($settings, 'documentProtection') !== false && preg_match('/documentProtection[^>]*enforcement="(1|true|on)"/', $settings)) {
            $result['risks'][] = ['code' => 'protected', 'detail' => ''];
        }
        $result['risks'] = array_slice($result['risks'], 0, 50);
    }

    private static function readMeta(?string $core, ?string $app, array &$result): void
    {
        $meta = [];
        foreach ([[$core, ['creator', 'lastModifiedBy', 'modified', 'title']], [$app, ['Company', 'Application']]] as [$xml, $keys]) {
            if ($xml === null) continue;
            try { $d = self::dom($xml); } catch (ContractDocxException $e) { continue; }
            foreach ($keys as $k) {
                $n = $d->getElementsByTagNameNS('*', $k)->item(0);
                if ($n && trim($n->textContent) !== '') $meta[$k] = mb_substr(trim($n->textContent), 0, 200);
            }
        }
        $result['meta'] = $meta;
    }

    /** Text of a PDF as paragraphs (blank-line separated, wrapped lines joined). */
    /** Parts whose tracked changes flatten() resolves. */
    private static function revisionParts(array $names): array
    {
        return array_values(array_filter($names, fn($n) =>
            preg_match('#^word/(document|header\d*|footer\d*|footnotes|endnotes|comments|styles|numbering)\.xml$#', $n)));
    }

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
                    if ($plain === 'theirs') throw new ContractDocxException('contracts.err_apply_theirs');
                    if ($plain !== true) throw new ContractDocxException('contracts.err_apply_complex');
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
     * Insert whole clauses as new paragraphs, each a tracked insertion by
     * $author (the paragraph mark too), so the other party can accept or
     * reject each one in Word. Each clause: ['heading' => 'Title', 'text' =>
     * '...'] -> one paragraph "Title. text" with the title in bold.
     *
     * $after: visible text of the paragraph to insert after ('' = before the
     * signature block: the "IN WITNESS WHEREOF" line or the first signature
     * line, else after the last paragraph). A paragraph inside a table puts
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
                foreach ($paras as $p) {
                    $t = self::squash(self::paraText($x, $p));
                    if ($t !== '' && (preg_match('/^IN WITNESS WHEREOF/i', $t) || self::isSignaturePlaceholder($t))) { $ref = $p; $before = true; break; }
                }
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

    const W14 = 'http://schemas.microsoft.com/office/word/2010/wordml';
    const W15 = 'http://schemas.microsoft.com/office/word/2012/wordml';
    const W16CID = 'http://schemas.microsoft.com/office/word/2016/wordml/cid';
    const W16CEX = 'http://schemas.microsoft.com/office/word/2018/wordml/cex';
    const COMMENT_PARTS = ['word/document.xml', 'word/footnotes.xml', 'word/endnotes.xml'];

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

    const STAMP_PROP = 'FairTPRMRef';
    const CUSTOM_FMTID = '{D5CDD505-2E9C-101B-9397-08002B2CF9AE}';
    const CUSTOM_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/custom-properties';
    const VT_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes';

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
     * insertion from the same author (a replacement). Moves, paragraph-mark,
     * table-row and formatting changes, nested changes and changes in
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
                        $txt = $t->localName === 'tab' ? "\t" : $t->textContent;
                        if ($e->localName === 'del') $removed .= $txt; else $added .= $txt;
                    }
                }
                $p = $g['els'][0]; while ($p && !($p instanceof DOMElement && $p->localName === 'p')) $p = $p->parentNode;
                $ctx = '';
                if ($p) foreach ($x->query('.//w:t | .//w:delText', $p) as $t) { if ($x->query('ancestor::w:del', $t)->length === 0) $ctx .= $t->textContent; }
                $out['groups'][] = ['kind' => $g['kind'], 'author' => self::wattr($g['els'][0], 'author'), 'date' => self::wattr($g['els'][0], 'date'),
                                    'removed' => mb_substr($removed, 0, 2000), 'added' => mb_substr($added, 0, 2000), 'paragraph' => mb_substr($ctx, 0, 600)];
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
                $touched[spl_object_id($p)][0] = $p;
                $touched[spl_object_id($p)][1][$what] = true;
                foreach ($groups[$i]['els'] as $e) {
                    $keep = ($e->localName === 'ins') === ($what === 'accept');
                    if ($keep) {
                        // Becomes ordinary text: unwrap; deleted text becomes text again.
                        foreach (iterator_to_array($x->query('.//w:delText | .//w:delInstrText', $e)) as $t) {
                            $n = $d->createElementNS(self::W, $t->localName === 'delText' ? 'w:t' : 'w:instrText');
                            $n->setAttribute('xml:space', 'preserve');
                            $n->appendChild($d->createTextNode($t->textContent));
                            $t->parentNode->replaceChild($n, $t);
                        }
                        while ($e->firstChild) $e->parentNode->insertBefore($e->firstChild, $e);
                    }
                    $e->parentNode->removeChild($e);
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

    /** Decidable tracked-change groups in document order, and the count of other tracked changes. */
    private static function revisionGroups(DOMXPath $x): array
    {
        $groups = []; $other = 0;
        $all = iterator_to_array($x->query('//w:body//w:ins | //w:body//w:del | //w:body//w:moveFrom | //w:body//w:moveTo | //w:body//w:rPrChange | //w:body//w:pPrChange'));
        $simple = [];
        foreach ($all as $e) {
            $ln = $e->localName;
            $ok = ($ln === 'ins' || $ln === 'del')
               && $e->parentNode instanceof DOMElement && $e->parentNode->localName === 'p'
               && $x->query('./w:r', $e)->length > 0
               && $x->query('./*[not(self::w:r)]', $e)->length === 0
               && $x->query('.//w:ins | .//w:del | .//w:fldChar | .//w:instrText | .//w:delInstrText | .//w:drawing | .//w:object', $e)->length === 0;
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
                $n = $e->nextSibling;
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
            // 'theirs': in another author's insertion (decide it first).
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

    const HYPERLINK_REL ='http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink';
    const OUTSIDE_FIELD = '/^\s*(INCLUDETEXT|INCLUDEPICTURE|DDEAUTO|DDE|LINK|IMPORT)\b/i';

    private static function neutralizeRels(string $xml): string
    {
        if (stripos($xml, 'External') === false) return $xml;
        $d = self::dom($xml);
        foreach ($d->getElementsByTagName('Relationship') as $r) {
            if ($r->getAttribute('TargetMode') === 'External' && $r->getAttribute('Type') !== self::HYPERLINK_REL) {
                $r->setAttribute('Target', 'about:blank');
            }
        }
        return (string)$d->saveXML();
    }

    private static function neutralizeFields(string $xml): string
    {
        if (strpos($xml, 'instr') === false) return $xml;
        $d = self::dom($xml);
        $x = self::xp($d);
        foreach (iterator_to_array($x->query('//w:instrText')) as $n) {
            if (preg_match(self::OUTSIDE_FIELD, $n->textContent)) $n->textContent = ' ';
        }
        foreach (iterator_to_array($x->query('//w:fldSimple')) as $f) {
            if (!preg_match(self::OUTSIDE_FIELD, $f->getAttributeNS(self::W, 'instr'))) continue;
            while ($f->firstChild) $f->parentNode->insertBefore($f->firstChild, $f);
            $f->parentNode->removeChild($f);
        }
        return (string)$d->saveXML();
    }

    /**
     * Switch Track Changes on in the file (word/settings.xml w:trackRevisions),
     * so edits made in Word or Word for the web are tracked from the start.
     */
    public static function trackingOn(string $bytes): string
    {
        return self::rewrite($bytes, function (ZipArchive $z, array $names) {
            $xml = self::part($z, 'word/settings.xml');
            if ($xml === null) {
                // No settings part (some generators skip it): add one, with its relationship and content type.
                $ch = ['word/settings.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                       . '<w:settings xmlns:w="' . self::W . '"><w:trackRevisions/></w:settings>'];
                $ct = self::part($z, '[Content_Types].xml') ?? '';
                if (strpos($ct, '/word/settings.xml') === false) {
                    $ch['[Content_Types].xml'] = str_replace('</Types>', '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/></Types>', $ct);
                }
                $rels = self::part($z, 'word/_rels/document.xml.rels')
                     ?? '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';
                if (strpos($rels, '/relationships/settings"') === false) {
                    $n = 1;
                    while (strpos($rels, 'Id="rIdS' . $n . '"') !== false) $n++;
                    $ch['word/_rels/document.xml.rels'] = str_replace('</Relationships>', '<Relationship Id="rIdS' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/></Relationships>', $rels);
                }
                return $ch;
            }
            $d = self::dom($xml);
            $x = self::xp($d);
            if ($x->query('/w:settings/w:trackRevisions')->length) return [];
            $n = $d->createElementNS(self::W, 'w:trackRevisions');
            // Schema order (CT_Settings): just before the first of these that is present.
            $before = null;
            foreach (['doNotTrackMoves', 'doNotTrackFormatting', 'documentProtection', 'autoFormatOverride', 'styleLockTheme', 'styleLockQFSet', 'defaultTabStop', 'autoHyphenation', 'characterSpacingControl', 'compat', 'rsids'] as $tag) {
                $q = $x->query('/w:settings/w:' . $tag);
                if ($q->length) { $before = $q->item(0); break; }
            }
            $d->documentElement->insertBefore($n, $before);
            return ['word/settings.xml' => (string)$d->saveXML()];
        });
    }

    private static function trackingOff(string $xml): string
    {
        if (strpos($xml, 'trackRevisions') === false) return $xml;
        $d = self::dom($xml);
        foreach (iterator_to_array(self::xp($d)->query('//w:trackRevisions')) as $n) $n->parentNode->removeChild($n);
        return (string)$d->saveXML();
    }

    public static function pdfText(string $path): array
    {
        $out = tempnam(sys_get_temp_dir(), 'ctp_');
        try {
            $proc = proc_open(['/usr/bin/pdftotext', '-enc', 'UTF-8', $path, $out],
                              [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($proc)) return [];
            fclose($pipes[0]);
            stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            if (proc_close($proc) !== 0) return [];
            $txt = (string)@file_get_contents($out, false, null, 0, 20 * 1024 * 1024);
        } finally {
            @unlink($out);
        }
        $txt = str_replace(["\r\n", "\r", "\f"], ["\n", "\n", "\n\n"], $txt);
        // pdftotext gives one line per printed line. A line continues the
        // previous one when that one was wrapped: long, and not ending a
        // sentence or heading; or when it starts in lower case.
        $paras = []; $cur = ''; $prevLen = 0;
        foreach (explode("\n", $txt) as $line) {
            $line = trim($line);
            if ($line === '') { if ($cur !== '') { $paras[] = $cur; $cur = ''; } continue; }
            $wrapped = $cur !== '' && (preg_match('/^\p{Ll}/u', $line)
                       || ($prevLen >= 60 && !preg_match('/[.:;!?"\')\]]$/u', $cur)));
            if ($wrapped) $cur .= ' ' . $line;
            else { if ($cur !== '') $paras[] = $cur; $cur = $line; }
            $prevLen = mb_strlen($line);
        }
        if ($cur !== '') $paras[] = $cur;
        return $paras;
    }

    // ------------------------------------------------------------------
    // Redline writer
    // ------------------------------------------------------------------

    private static function esc(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s) ?? '';
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Runs for text, tabs as <w:tab/>; $tag is w:t or w:delText. */
    private static function runs(string $text, string $tag, string $rPr = ''): string
    {
        $out = '';
        foreach (explode("\t", $text) as $i => $piece) {
            if ($i > 0) $out .= '<w:r>' . $rPr . '<w:tab/></w:r>';
            if ($piece !== '') $out .= '<w:r>' . $rPr . '<' . $tag . ' xml:space="preserve">' . self::esc($piece) . '</' . $tag . '></w:r>';
        }
        return $out;
    }

    /**
     * Build a .docx from TextDiff::redline() output. Differences are native
     * tracked changes by $author at $dateUtc (ISO 8601, Z).
     * $heading: untracked lines printed first (title, what is compared).
     */
    public static function buildRedline(array $redline, array $heading, string $author, string $dateUtc, string $title = ''): string
    {
        $id = 1;
        $attrs = function () use (&$id, $author, $dateUtc) {
            return ' w:id="' . ($id++) . '" w:author="' . self::esc($author) . '" w:date="' . self::esc($dateUtc) . '"';
        };
        $body = '';
        foreach ($heading as $i => $line) {
            $style = $i === 0 ? '<w:pPr><w:pStyle w:val="Title"/></w:pPr>' : '<w:pPr><w:pStyle w:val="Subtitle"/></w:pPr>';
            $body .= '<w:p>' . $style . self::runs((string)$line, 'w:t') . '</w:p>';
        }
        foreach ($redline as $p) {
            $pPr = '';
            if ($p['mark'] === '+') $pPr = '<w:pPr><w:rPr><w:ins' . $attrs() . '/></w:rPr></w:pPr>';
            elseif ($p['mark'] === '-') $pPr = '<w:pPr><w:rPr><w:del' . $attrs() . '/></w:rPr></w:pPr>';
            $runs = '';
            foreach ($p['segs'] as [$op, $text]) {
                if ($op === '=') $runs .= self::runs($text, 'w:t');
                elseif ($op === '+') $runs .= '<w:ins' . $attrs() . '>' . self::runs($text, 'w:t') . '</w:ins>';
                else $runs .= '<w:del' . $attrs() . '>' . self::runs($text, 'w:delText') . '</w:del>';
            }
            $body .= '<w:p>' . $pPr . $runs . '</w:p>';
        }
        $W = 'xmlns:w="' . self::W . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
        $doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<w:document ' . $W . '><w:body>' . $body
             . '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720" w:gutter="0"/></w:sectPr>'
             . '</w:body></w:document>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<w:styles xmlns:w="' . self::W . '">'
             . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:eastAsia="Calibri" w:cs="Calibri"/><w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="en-US"/></w:rPr></w:rPrDefault>'
             . '<w:pPrDefault><w:pPr><w:spacing w:after="160" w:line="259" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
             . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
             . '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:rPr><w:b/><w:sz w:val="32"/><w:szCs w:val="32"/></w:rPr></w:style>'
             . '<w:style w:type="paragraph" w:styleId="Subtitle"><w:name w:val="Subtitle"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:rPr><w:color w:val="595959"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr></w:style>'
             . '</w:styles>';
        $settings = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<w:settings xmlns:w="' . self::W . '"><w:defaultTabStop w:val="720"/><w:characterSpacingControl w:val="doNotCompress"/><w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat></w:settings>';
        $ctypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
             . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
             . '<Default Extension="xml" ContentType="application/xml"/>'
             . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
             . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
             . '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
             . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
             . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
             . '</Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
             . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
             . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
             . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
             . '</Relationships>';
        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
             . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
             . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
             . '</Relationships>';
        $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
             . '<dc:title>' . self::esc($title) . '</dc:title><dc:creator>' . self::esc($author) . '</dc:creator>'
             . '<dcterms:created xsi:type="dcterms:W3CDTF">' . self::esc($dateUtc) . '</dcterms:created>'
             . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . self::esc($dateUtc) . '</dcterms:modified>'
             . '</cp:coreProperties>';
        $app = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
             . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>FairTPRM</Application></Properties>';

        $tmp = tempnam(sys_get_temp_dir(), 'crl_');
        try {
            $z = new ZipArchive();
            if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write redline');
            $z->addFromString('[Content_Types].xml', $ctypes);
            $z->addFromString('_rels/.rels', $rels);
            $z->addFromString('word/document.xml', $doc);
            $z->addFromString('word/_rels/document.xml.rels', $docRels);
            $z->addFromString('word/styles.xml', $styles);
            $z->addFromString('word/settings.xml', $settings);
            $z->addFromString('docProps/core.xml', $core);
            $z->addFromString('docProps/app.xml', $app);
            $z->close();
            return (string)file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
    }
}
