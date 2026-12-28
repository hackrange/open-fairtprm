<?php
// ContractDocx: Reading a .docx: signature placeholders, parts, styles, text walk, comments, risks and metadata. A
// trait of ContractDocx: methods only; its constants and properties stay on the class.

trait ContractDocxAnalyze
{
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
             . '\[[A-Za-z][A-Za-z0-9]{2,60}(?:_[A-Za-z0-9]{1,30}){0,3}(?:\|\|\d{1,3})?\]'        // [companySignerName_uq4Gefh], [x_y||3]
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
            // The strict spelling of the format: Word and LibreOffice show such text, this class would not see it.
            $imported = false;
            foreach ($names as $n) {
                if (!preg_match('~^word/.*\.xml$~i', $n)) continue;
                $raw = str_replace("\0", '', (string)self::part($z, $n));
                // Word writes UTF-8. In another encoding the checks on the bytes of a part would see nothing.
                if (!preg_match('~^(?:\xEF\xBB\xBF|\xFF\xFE|\xFE\xFF)?\s*<(?!\?xml[^>]*\sencoding\s*=\s*["\'](?!(?:utf-8|utf-16(?:le|be)?|us-ascii)["\']))~i', $raw)) throw new ContractDocxException('contracts.err_corrupt');
                $imported = $imported || stripos($raw, 'altChunk') !== false;
                if (preg_match('~xmlns(?::[^\s=]+)?\s*=\s*["\'](?:\s*http://purl\.oclc\.org/ooxml|[^"\']*&)~i', $raw)) throw new ContractDocxException('contracts.err_strict');
            }
            $docXml = self::part($z, 'word/document.xml');
            if ($docXml === null || !self::readAsNamed($z)) throw new ContractDocxException('contracts.err_corrupt');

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
                foreach (array_values($matches) as $n) $partsInOrder[] = [$n, $label];
            }
            $seen = []; $labeled = [];
            foreach ($partsInOrder as [$name, $label]) {
                $xml = $name === 'word/document.xml' ? $docXml : self::part($z, $name);
                if ($xml === null) continue;
                $acc = []; $rej = []; $vis = [];
                $read = $result;
                self::walkPart($xml, $name, $styles, $acc, $rej, $read, $vis);
                $hasText = array_filter($acc, 'strlen') || array_filter($rej, 'strlen');
                // LibreOffice 26 writes three header and three footer parts (first, even and default page) where
                // 7.4 wrote one: the unused one is empty and the others repeat the same text. A part that repeats
                // one already read in its group is read once; its counts and findings are not added again.
                if ($hasText && ($label === '[Headers]' || $label === '[Footers]')) {
                    $key = $label . serialize([$acc, $rej, $vis]);
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                }
                $result = $read;
                // The marker goes before the first part of its group that has text. Footnote and endnote
                // separators and unused header or footer parts are empty paragraphs and get none.
                if ($label !== '' && $hasText && empty($labeled[$label])) {
                    $labeled[$label] = true;
                    $result['accepted'][] = $label; $result['rejected'][] = $label; $result['visible'][] = $label;
                }
                foreach ($acc as $p) $result['accepted'][] = $p;
                foreach ($rej as $p) $result['rejected'][] = $p;
                foreach ($vis as $p) $result['visible'][] = $p;
            }

            self::readComments(self::part($z, 'word/comments.xml'), $result);
            self::readRisks($z, $names, $imported, $result);
            self::readMeta(self::part($z, 'docProps/core.xml'), self::part($z, 'docProps/app.xml'), $result);
            $result['authors'] = array_values(array_unique($result['authors']));
            return $result;
        } finally {
            $z->close();
        }
    }

    /**
     * Do we read what Word opens? Word follows the relationships of a file, this class the usual names. A file whose
     * text, headers, footers or notes are somewhere else would show us one text and its reader another.
     */
    private static function readAsNamed(ZipArchive $z): bool
    {
        $own = ['officeDocument' => '~^word/document\.xml$~', 'header' => '~^word/header\d*\.xml$~', 'footer' => '~^word/footer\d*\.xml$~',
                'footnotes' => '~^word/footnotes\d*\.xml$~', 'endnotes' => '~^word/endnotes\d*\.xml$~'];
        $main = 0;
        foreach (['_rels/.rels' => '', 'word/_rels/document.xml.rels' => 'word/'] as $n => $dir) {
            if (($xml = self::part($z, $n)) === null) continue;
            foreach (self::dom($xml)->documentElement->childNodes as $k) {
                if (!$k instanceof DOMElement) continue;
                $type = substr((string)strrchr($k->getAttribute('Type'), '/'), 1);
                if (!isset($own[$type]) || ($type === 'officeDocument') !== ($dir === '')) continue;
                $t = $k->getAttribute('Target');
                $path = str_starts_with($t, '/') ? substr($t, 1) : $dir . preg_replace('~^(?:\./)+~', '', $t);
                if (!preg_match($own[$type], $path) || strcasecmp($k->getAttribute('TargetMode'), 'External') === 0) return false;
                if ($type === 'officeDocument') $main++;
            }
        }
        return $main === 1;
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
        // Also when the file is written in another encoding, with a zero byte beside each letter.
        $plain = str_contains($xml, "\0") ? str_replace("\0", '', $xml) : $xml;
        if (stripos($plain, '<!DOCTYPE') !== false || stripos($plain, '<!ENTITY') !== false) {
            throw new ContractDocxException('contracts.err_corrupt');
        }
        $prev = libxml_use_internal_errors(true);
        $d = new DOMDocument();
        $ok = $d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || $d->doctype) throw new ContractDocxException('contracts.err_corrupt');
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
            // A new paragraph break without new text in that paragraph: a split, or an empty line.
            elseif ($e->localName === 'ins' && $e->parentNode->localName === 'rPr' && $x->query('../../../self::w:p[not(.//w:ins//w:t)]', $e)->length) $result['stats']['insertions']++;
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
        // $carries: text waiting for the paragraph it joins, [text, visible text, its place, that paragraph]. The joined
        // paragraph stands where the first one began, before a text box anchored in that one.
        $paraIndex = 0; $carryR = null; $carries = [];
        foreach ($x->query('//w:p[not(ancestor::mc:Fallback)]') as $p) {
            $paraIndex++;
            $markDel = $x->query('w:pPr/w:rPr/w:del | w:pPr/w:rPr/w:moveFrom', $p)->length > 0;
            $markIns = $x->query('w:pPr/w:rPr/w:ins | w:pPr/w:rPr/w:moveTo', $p)->length > 0;
            $rowDel = $x->query('ancestor::w:tr[w:trPr/w:del] | ancestor::w:tc[w:tcPr/w:cellDel] | ancestor::w:del | ancestor::w:moveFrom', $p)->length > 0;
            $rowIns = $x->query('ancestor::w:tr[w:trPr/w:ins] | ancestor::w:tc[w:tcPr/w:cellIns] | ancestor::w:ins | ancestor::w:moveTo', $p)->length > 0;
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
                $at = count($acc);
                foreach ($carries as $k => [$ca, $cv, $place, $into]) {
                    if (!$into->isSameNode($p)) continue;
                    [$a, $vis, $at] = [$ca . $a, $cv . $vis, $place];
                    unset($carries[$k]);
                }
                $into = $markDel ? $x->query('following-sibling::*[1][self::w:p]', $p)->item(0) : null;
                if ($into) $carries[] = [$a, $vis, $at, $into];
                else { array_splice($acc, $at, 0, [$a]); array_splice($visible, $at, 0, [$vis]); }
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
        foreach ($carries as [$a, $vis]) { $acc[] = $a; $visible[] = $vis; }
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

    private static function readRisks(ZipArchive $z, array $names, bool $imported, array &$result): void
    {
        $emb = count(array_filter($names, fn($n) => str_starts_with($n, 'word/embeddings/')));
        if ($emb) $result['risks'][] = ['code' => 'embedded_objects', 'detail' => (string)$emb];
        if ($imported) $result['risks'][] = ['code' => 'alt_chunk', 'detail' => ''];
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
}
