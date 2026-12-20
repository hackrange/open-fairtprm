<?php
// ContractSeal: Sealing a joined PDF and stamping pages: page boxes, images, words and bounding boxes. A trait of
// ContractSeal: methods only; its constants and properties stay on the class.

trait ContractSealStamp
{
    /**
     * Seal a normalized PDF (output of unite()). Returns
     * ['pdf' => bytes, 'tsa' => bool, 'tsa_time' => UTC string or null].
     */
    public function seal(string $pdf, string $reason, string $name): array
    {
        [$cert, $key] = $this->keyPair();
        $doc = $this->parse($pdf);
        $root = $this->dictOf($doc, $doc['root']);
        $pagesRef = $this->refIn($root, 'Pages');
        $leaves = $pagesRef ? $this->leafPages($doc, $pagesRef) : [];
        if (!$leaves) throw new RuntimeException('contracts.err_sign_pdf');
        $page = end($leaves);

        $n = $doc['size'];
        $sigObj = $n; $widget = $n + 1; $form = $n + 2;
        $objs = [];
        $objs[$sigObj] = $this->sigDict('/Type /Sig /Filter /Adobe.PPKLite /SubFilter /adbe.pkcs7.detached'
            . ' /Name ' . self::pdfString($name) . ' /Reason ' . self::pdfString($reason)
            . ' /M ' . self::pdfString('D:' . gmdate('YmdHis') . "Z"));
        $objs[$widget] = '<< /Type /Annot /Subtype /Widget /FT /Sig /F 132 /Rect [0 0 0 0] /T ' . self::pdfString('ContractSeal')
            . ' /V ' . $sigObj . ' 0 R /P ' . $page . ' 0 R >>';
        $objs[$form] = '<< /Fields [' . $widget . ' 0 R] /SigFlags 3 >>';
        $objs[$doc['root']] = $this->withEntry($root, 'AcroForm', $form . ' 0 R');
        $this->addAnnot($doc, $page, $widget, $objs);
        $out = $this->appendUpdate($pdf, $doc, $objs, $n + 3);
        $out = $this->fillSignature($out, function (string $signed) use ($cert, $key): string {
            return $this->cms($signed, $cert, $key);
        });

        $tsaTime = null;
        $url = trim((string)getAppConfig('clm_tsa_url', ''));
        if ($url !== '') {
            [$out, $tsaTime] = $this->timestamp($out, $url, $widget);
        }
        return ['pdf' => $out, 'tsa' => $tsaTime !== null, 'tsa_time' => $tsaTime];
    }

    /**
     * Put images on pages (signatures, names, dates in the document's own
     * signature spots) as an incremental update. Each image is a locked,
     * printable Stamp annotation with its own appearance, so the page's
     * content and resources are left as they are; the seal applied after
     * covers them. $stamps: [['page' => 0-based, 'rect' => [x1, y1, x2, y2]
     * in PDF points (origin bottom-left of the MediaBox), 'image' => GD image
     * (alpha kept), 'label' => text for readers' annotation lists], ...].
     * Pages that are rotated or have no MediaBox are skipped; returns
     * [pdf, the stamp indexes placed].
     */
    public function stamp(string $pdf, array $stamps): array
    {
        if (!$stamps) return [$pdf, []];
        $doc = $this->parse($pdf);
        $root = $this->dictOf($doc, $doc['root']);
        $pagesRef = $this->refIn($root, 'Pages');
        $leaves = $pagesRef ? $this->leafPages($doc, $pagesRef) : [];
        $n = $doc['size'];
        $objs = [];
        $placed = [];
        foreach ($stamps as $i => $st) {
            $page = $leaves[(int)$st['page']] ?? null;
            if ($page === null) continue;
            $box = $this->pageBox($doc, $page);
            if ($box === null) continue;
            [$x1, $y1, $x2, $y2] = array_map('floatval', $st['rect']);
            $x1 += $box[0]; $x2 += $box[0]; $y1 += $box[1]; $y2 += $box[1];
            $w = round($x2 - $x1, 2); $h = round($y2 - $y1, 2);
            if ($w <= 0 || $h <= 0) continue;
            [$img, $smask] = self::imageObjects($st['image']);
            $imNum = $n++; $maskNum = $n++; $formNum = $n++; $annNum = $n++;
            $objs[$maskNum] = $smask;
            $objs[$imNum] = str_replace('/SMask SMASK', '/SMask ' . $maskNum . ' 0 R', $img);
            $ops = sprintf('q %.2F 0 0 %.2F 0 0 cm /Im Do Q', $w, $h);
            $objs[$formNum] = sprintf('<< /Type /XObject /Subtype /Form /BBox [0 0 %.2F %.2F] /Resources << /XObject << /Im %d 0 R >> >> /Length %d >>' . "\nstream\n%s\nendstream",
                                      $w, $h, $imNum, strlen($ops), $ops);
            // Print (4) + ReadOnly (64) + Locked (128) + LockedContents (512).
            $objs[$annNum] = sprintf('<< /Type /Annot /Subtype /Stamp /Name /FairTPRMSignature /F 708 /Rect [%.2F %.2F %.2F %.2F] /Contents %s /AP << /N %d 0 R >> /P %d 0 R >>',
                                     $x1, $y1, $x2, $y2, self::pdfString((string)($st['label'] ?? '')), $formNum, $page);
            $this->addAnnot($doc, $page, $annNum, $objs);
            $placed[] = $i;
        }
        if (!$objs) return [$pdf, []];
        return [$this->appendUpdate($pdf, $doc, $objs, $n), $placed];
    }

    /** [x0, y0, x1, y1] of a page's MediaBox (inherited if needed); null when rotated or unreadable. */
    private function pageBox(array $doc, int $page): ?array
    {
        $num = $page;
        for ($depth = 0; $num && $depth < 32; $depth++) {
            $d = $this->dictOf($doc, $num);
            $rot = $this->valueOf($d, 'Rotate');
            if ($rot !== null && (int)$rot % 360 !== 0) return null;
            $mb = $this->valueOf($d, 'MediaBox');
            if ($mb !== null) {
                if (preg_match('/^(\d+)\s+\d+\s+R$/', $mb, $m)) $mb = $this->rawOf($doc, (int)$m[1]);
                if (!preg_match('/^\[\s*(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s*\]$/', trim($mb), $m)) return null;
                return [(float)$m[1], (float)$m[2], (float)$m[3], (float)$m[4]];
            }
            $num = $this->refIn($d, 'Parent');
        }
        return null;
    }

    /** A GD image as a PDF RGB image object (with "/SMask SMASK" to fill in) and its alpha mask object. */
    private static function imageObjects($im): array
    {
        $w = imagesx($im); $h = imagesy($im);
        $rgb = ''; $a = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($im, $x, $y);
                $rgb .= chr(($c >> 16) & 0xff) . chr(($c >> 8) & 0xff) . chr($c & 0xff);
                $a .= chr(255 - (int)round(((($c >> 24) & 0x7f) / 127) * 255));
            }
        }
        $rgb = gzcompress($rgb, 9); $a = gzcompress($a, 9);
        $img = sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /SMask SMASK /Length %d >>', $w, $h, strlen($rgb))
             . "\nstream\n" . $rgb . "\nendstream";
        $mask = sprintf('<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>', $w, $h, strlen($a))
              . "\nstream\n" . $a . "\nendstream";
        return [$img, $mask];
    }

    /** Where words are on each page (pdftotext -bbox): [[page, xMin, yMin, xMax, yMax, text, pageW, pageH], ...], top-left origin. */
    public function words(string $pdf): array
    {
        return $this->bbox($pdf)[0];
    }

    /** Each page's size in points (as pdftotext sees it, the same as words()): [[w, h], ...]. */
    public function pageSizes(string $pdf): array
    {
        return $this->bbox($pdf)[1];
    }

    /**
     * One page as a PNG (0-based page), for the signature field designer.
     * $dpi 72 = one pixel per point.
     */
    public function pageImage(string $pdf, int $page, int $dpi = 144): string
    {
        $dpi = max(36, min(200, $dpi));
        $dir = $this->tmpDir();
        try {
            file_put_contents("$dir/in.pdf", $pdf);
            $n = (string)($page + 1);
            if ($this->run(['/usr/bin/pdftoppm', '-png', '-r', (string)$dpi, '-f', $n, '-l', $n, '-singlefile', "$dir/in.pdf", "$dir/out"]) !== 0) return '';
            $png = (string)@file_get_contents("$dir/out.png");
        } finally {
            $this->rmDir($dir);
        }
        return str_starts_with($png, "\x89PNG\r\n\x1a\n") ? $png : '';
    }

    /** [words, page sizes] from pdftotext -bbox. */
    private function bbox(string $pdf): array
    {
        $dir = $this->tmpDir();
        try {
            file_put_contents("$dir/in.pdf", $pdf);
            if ($this->run(['/usr/bin/pdftotext', '-bbox', '-enc', 'UTF-8', "$dir/in.pdf", "$dir/out.html"]) !== 0) return [[], []];
            $html = (string)@file_get_contents("$dir/out.html");
        } finally {
            $this->rmDir($dir);
        }
        $out = [];
        $sizes = [];
        $pages = preg_split('/<page\b/', $html);
        array_shift($pages);
        foreach ($pages as $pi => $pg) {
            if (!preg_match('/^\s*width="([\d.]+)"\s+height="([\d.]+)"/', $pg, $pm)) { $sizes[] = [0.0, 0.0]; continue; }
            $sizes[] = [(float)$pm[1], (float)$pm[2]];
            preg_match_all('/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">([^<]*)<\/word>/', $pg, $mm, PREG_SET_ORDER);
            foreach ($mm as $w) {
                $out[] = [$pi, (float)$w[1], (float)$w[2], (float)$w[3], (float)$w[4], html_entity_decode($w[5], ENT_QUOTES | ENT_HTML5, 'UTF-8'), (float)$pm[1], (float)$pm[2]];
            }
        }
        return [$out, $sizes];
    }
}
