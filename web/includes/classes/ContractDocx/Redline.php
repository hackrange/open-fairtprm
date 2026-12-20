<?php
// ContractDocx: Neutralizing links and fields, tracking on and off, PDF text, and building redlines. A trait of
// ContractDocx: methods only; its constants and properties stay on the class.

trait ContractDocxRedline
{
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
