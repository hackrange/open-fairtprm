<?php
/**
 * Signature spots in a document and the images placed in them.
 *
 * Spots are the signature tags e-signature tools leave in contracts (often
 * in white text), found with their position on the page:
 *   [companySignerSignature_x]  [counterpartySignerName_x]   party + field
 *   {{Sig_es_:signer1:signature}}                             numbered signer (Adobe Sign)
 *   [sig|req|signer1]                                         numbered signer (Dropbox Sign)
 *   \s1\  \d1\  /sn1/  /dn1/                                  numbered signer (anchor tags)
 * Each spot has a group (who signs there) and a kind: signature, initials,
 * name, title, date, company, email (others, like free text or checkboxes,
 * are left alone). Groups are matched to signers by side (company = ours,
 * counterparty = theirs) or number, else in order; legal can change it.
 *
 * Fields can also be placed by hand in the designer (legal-contract.php):
 * boxes in PDF points (top-left origin, as pdftotext), each with a kind and
 * a signer number. They become spots of group "signerN" marked 'placed',
 * drawn to fill their box on a transparent background, so a signature line
 * under them stays visible.
 *
 * Images: a typed name in a handwriting font, a drawn signature (from the
 * signing pad) or a photo of a signature (paper made transparent), always
 * re-drawn here so nothing from the upload except the ink is kept.
 */
class ContractSignSpots
{
    const KINDS = ['signature', 'initials', 'name', 'title', 'date', 'company', 'email'];
    const MAX_GROUPS = 12;
    const MAX_SPOTS = 200;
    /** Uploaded or drawn signature: bytes and pixel limits. */
    const IMG_MAX_BYTES = 2 * 1024 * 1024;
    const IMG_MAX_PIXELS = 4000 * 4000;
    const INK = [20, 40, 120];

    private static function fontScript(): string { return dirname(__DIR__, 2) . '/app/fonts/dancing-script/DancingScript.ttf'; }
    private static function fontSans(): string { return dirname(__DIR__, 2) . '/vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'; }

    /** Spots found in $words (ContractSeal::words): list of spot arrays, document order. */
    public static function detect(array $words): array
    {
        $out = [];
        foreach ($words as [$page, $x1, $y1, $x2, $y2, $text, $pw, $ph]) {
            $t = self::parseTag(trim($text, " \t,.;:"));
            if ($t === null) continue;
            $out[] = $t + ['page' => (int)$page, 'x1' => $x1, 'y1' => $y1, 'x2' => $x2, 'y2' => $y2, 'pw' => $pw, 'ph' => $ph, 'token' => mb_substr($text, 0, 120)];
            if (count($out) >= self::MAX_SPOTS) break;
        }
        // Free space above each spot (to the nearest word over the area a signature
        // takes), so a signature never runs into the line above.
        foreach ($out as &$s) {
            $ceil = 0.0;
            foreach ($words as [$page, $x1, $y1, $x2, $y2]) {
                if ($page !== $s['page'] || $y2 > $s['y1'] + 0.5 || $x2 < $s['x1'] || $x1 > $s['x1'] + 200) continue;
                if ($y2 > $ceil) $ceil = $y2;
            }
            $s['above'] = max(0.0, $s['y1'] - $ceil);
        }
        unset($s);
        return $out;
    }

    /** Most fields one layout may hold, and the smallest box (points). */
    const MAX_FIELDS = 200;
    const MIN_W = 12.0;
    const MIN_H = 8.0;

    /**
     * Designer fields, checked: $raw is the decoded JSON list
     * [{p, x, y, w, h, k, s}, ...] (0-based page, points, top-left origin,
     * kind, signer number). $sizes: page sizes of the PDF the fields were
     * placed on. Boxes are kept on their page. Throws on anything else.
     */
    public static function layoutFields($raw, array $sizes, int $maxSigners): array
    {
        if (!is_array($raw) || !array_is_list($raw) || count($raw) > self::MAX_FIELDS) throw new InvalidArgumentException('contracts.err_layout');
        $out = [];
        foreach ($raw as $f) {
            if (!is_array($f)) throw new InvalidArgumentException('contracts.err_layout');
            $p = $f['p'] ?? null; $k = $f['k'] ?? null; $sg = $f['s'] ?? null;
            if (!is_int($p) || !isset($sizes[$p]) || $sizes[$p][0] <= 0 || !is_string($k) || !in_array($k, self::KINDS, true)
                || !is_int($sg) || $sg < 1 || $sg > $maxSigners) throw new InvalidArgumentException('contracts.err_layout');
            $n = [];
            foreach (['x', 'y', 'w', 'h'] as $c) {
                $v = $f[$c] ?? null;
                if (!is_int($v) && !is_float($v)) throw new InvalidArgumentException('contracts.err_layout');
                $v = (float)$v;
                if (!is_finite($v)) throw new InvalidArgumentException('contracts.err_layout');
                $n[$c] = $v;
            }
            [$pw, $ph] = $sizes[$p];
            $w = min(max($n['w'], self::MIN_W), $pw);
            $h = min(max($n['h'], self::MIN_H), $ph, 300.0);
            $x = min(max($n['x'], 0.0), $pw - $w);
            $y = min(max($n['y'], 0.0), $ph - $h);
            $out[] = ['p' => $p, 'x' => round($x, 2), 'y' => round($y, 2), 'w' => round($w, 2), 'h' => round($h, 2), 'k' => $k, 's' => $sg];
        }
        return $out;
    }

    /**
     * Fields on the signature lines printed in a document ("By ____", "Name ____", ...), as designer fields. Each
     * column of lines is one signer: the one under the other party's name is signer 1, as in the list of signers.
     */
    public static function lines(array $words, array $sizes, string $theirs): array
    {
        $kinds = ['by' => 'signature', 'signature' => 'signature', 'signed' => 'signature', 'name' => 'name', 'title' => 'title', 'date' => 'date'];
        $cols = [];
        foreach ($words as [$p, $x1, $y1, $x2, $y2, $t]) {
            if (!preg_match('/^(by|signature|signed|name|title|date)\s*:?\s*(_{5,})?$/i', trim($t), $m)) continue;
            $line = !empty($m[2]) ? [$x1 + ($x2 - $x1) * 0.12, $x2] : null;
            if (!$line) foreach ($words as [$q, $a1, $b1, $a2, , $u]) {
                if ($q === $p && abs($b1 - $y1) < 4 && $a1 >= $x2 - 1 && $a1 - $x2 < 40 && preg_match('/^:?_{5,}$/', $u)) { $line = [$a1, $a2]; break; }
            }
            if (!$line || !isset($sizes[$p])) continue;
            $k = $kinds[strtolower($m[1])]; $h = $k === 'signature' ? 30.0 : 12.0;
            $f = ['p' => (int)$p, 'x' => round($line[0], 2), 'y' => round(max(0.0, $y2 - $h), 2), 'w' => round(min(200.0, max(60.0, $line[1] - $line[0])), 2), 'h' => $h, 'k' => $k];
            foreach ($cols as &$c) if ($c['p'] === (int)$p && abs($c['x'] - $x1) < 8 && $y1 - $c['y'] > 0 && $y1 - $c['y'] < 60 && !($k === 'signature' && $c['sig'])) {
                $c['f'][] = $f; $c['y'] = $y1; $c['sig'] = $c['sig'] || $k === 'signature';
                continue 2;
            }
            unset($c);
            $cols[] = ['p' => (int)$p, 'x' => $x1, 'y' => $y1, 'top' => $y1, 'sig' => $k === 'signature', 'f' => [$f]];
        }
        unset($c);
        $cols = array_slice(array_values(array_filter($cols, fn($c) => $c['sig'])), 0, 6);
        // Whose column: a word of the other party's name above it, the closest one when several have it.
        $name = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($theirs)) ?: [], fn($w) => mb_strlen($w) > 3);
        $is = [];
        foreach ($cols as $i => $c) foreach ($words as [$p, $x1, $y1, , , $t]) {
            if ($p === $c['p'] && $y1 < $c['top'] && $c['top'] - $y1 < 90 && $x1 >= $c['x'] - 10 && $x1 < $c['x'] + 200
                && in_array(trim(mb_strtolower($t), " ,.;:"), $name, true)) $is[$i] = min($is[$i] ?? 90, (int)round($c['top'] - $y1));
        }
        asort($is);
        $first = array_key_first($is) ?? 0;
        $out = [];
        foreach ($cols as $i => $c) foreach ($c['f'] as $f) $out[] = $f + ['s' => $i === $first ? 1 : ($i < $first ? $i + 2 : $i + 1)];
        return $out;
    }

    /** Designer fields as spots (see detect()). */
    public static function placedSpots(array $fields, array $sizes): array
    {
        $out = [];
        foreach ($fields as $f) {
            if (!isset($sizes[$f['p']])) continue;
            $out[] = ['group' => 'signer' . $f['s'], 'kind' => $f['k'], 'party' => null, 'index' => $f['s'], 'page' => $f['p'],
                      'x1' => $f['x'], 'y1' => $f['y'], 'x2' => $f['x'] + $f['w'], 'y2' => $f['y'] + $f['h'],
                      'pw' => $sizes[$f['p']][0], 'ph' => $sizes[$f['p']][1], 'token' => '', 'above' => 0.0, 'placed' => true];
        }
        return $out;
    }

    /** ['group', 'kind', 'party' (ours|theirs|null), 'index' (int|null)] for a tag, or null. */
    public static function parseTag(string $w): ?array
    {
        if (strlen($w) > 120) return null;
        // [companySignerSignature_x] / [counterpartySigner2DateField_x||3]
        if (preg_match('/^\[([A-Za-z]*?)Signer(\d*)([A-Za-z]+?)(?:_[A-Za-z0-9]+)?(?:\|\|\d+)?\]$/', $w, $m)) {
            $pre = strtolower($m[1]);
            $party = in_array($pre, ['company', 'our', 'internal', 'host', 'sender'], true) ? 'ours'
                : (in_array($pre, ['counterparty', 'vendor', 'supplier', 'their', 'other', 'partner', 'recipient'], true) ? 'theirs' : null);
            $idx = $m[2] !== '' ? (int)$m[2] : null;
            return ['group' => ($pre !== '' ? $pre : 'signer') . 'Signer' . ($idx ?? ''), 'kind' => self::kind($m[3]), 'party' => $party, 'index' => $idx];
        }
        // {{Sig_es_:signer1:signature}}
        if (preg_match('/^\{\{[^{}:]*_es_:signer(\d{1,2}):([a-z]+)[^{}]*\}\}$/i', $w, $m)) {
            return ['group' => 'signer' . (int)$m[1], 'kind' => self::kind($m[2]), 'party' => null, 'index' => (int)$m[1]];
        }
        // [sig|req|signer1]
        if (preg_match('/^\[(sig|signature|initial|initials|date|name|title|company|email|text|check)\|(?:req|noreq)\|signer(\d{1,2})\]$/i', $w, $m)) {
            return ['group' => 'signer' . (int)$m[2], 'kind' => self::kind($m[1]), 'party' => null, 'index' => (int)$m[2]];
        }
        // \s1\  /sn1/
        if (preg_match('#^(?:\\\\([sidnt])(\d{1,2})\\\\|/([sidnt])n(\d{1,2})/)$#', $w, $m)) {
            $k = ['s' => 'signature', 'i' => 'initials', 'd' => 'date', 'n' => 'name', 't' => 'title'][strtolower($m[1] !== '' ? $m[1] : $m[3])];
            $n = (int)($m[2] !== '' ? $m[2] : $m[4]);
            return ['group' => 'signer' . $n, 'kind' => $k, 'party' => null, 'index' => $n];
        }
        return null;
    }

    private static function kind(string $k): string
    {
        $k = strtolower(preg_replace('/field$/i', '', $k));
        return match (true) {
            in_array($k, ['signature', 'sig', 'sign'], true) => 'signature',
            in_array($k, ['initial', 'initials'], true) => 'initials',
            in_array($k, ['date', 'datesigned', 'signdate', 'signeddate'], true) => 'date',
            in_array($k, ['name', 'fullname', 'signername'], true) => 'name',
            in_array($k, ['title', 'jobtitle'], true) => 'title',
            $k === 'company' => 'company',
            $k === 'email' => 'email',
            default => 'other',
        };
    }

    /**
     * Who signs each group. $signers: in order (1-based position = signer
     * number), each with 'party'. $choice: group => 'auto' | 'none' | n.
     * Returns group => ['signer' => position or null, 'spots' => n, 'pages' => [1-based], 'kinds' => [...], 'auto' => position or null].
     */
    public static function assign(array $spots, array $signers, array $choice = []): array
    {
        $groups = [];
        foreach ($spots as $s) {
            if ($s['kind'] === 'other') continue;
            $g = $s['group'];
            if (!isset($groups[$g])) {
                if (count($groups) >= self::MAX_GROUPS) continue;
                $groups[$g] = ['signer' => null, 'auto' => null, 'spots' => 0, 'pages' => [], 'kinds' => [], 'party' => $s['party'], 'index' => $s['index']];
            }
            $groups[$g]['spots']++;
            $groups[$g]['pages'][$s['page'] + 1] = true;
            $groups[$g]['kinds'][$s['kind']] = true;
        }
        $n = count($signers);
        $used = [];
        // Automatic: numbered groups first, then by side, then the rest in order.
        foreach ($groups as $g => &$x) {
            if ($x['party'] === null && $x['index'] !== null && $x['index'] >= 1 && $x['index'] <= $n) { $x['auto'] = $x['index']; $used[$x['index']] = true; }
        }
        foreach ($groups as $g => &$x) {
            if ($x['auto'] !== null || $x['party'] === null) continue;
            $k = 0;
            foreach ($signers as $i => $sg) {
                if (($sg['party'] ?? '') !== $x['party']) continue;
                if (++$k === max(1, (int)($x['index'] ?? 1))) { $x['auto'] = $i + 1; $used[$i + 1] = true; break; }
            }
        }
        foreach ($groups as $g => &$x) {
            if ($x['auto'] !== null) continue;
            for ($i = 1; $i <= $n; $i++) if (!isset($used[$i])) { $x['auto'] = $i; $used[$i] = true; break; }
        }
        unset($x);
        foreach ($groups as $g => &$x) {
            $c = $choice[$g] ?? 'auto';
            $x['signer'] = $c === 'none' ? null : (ctype_digit((string)$c) && (int)$c >= 1 && (int)$c <= $n ? (int)$c : $x['auto']);
            $x['pages'] = array_keys($x['pages']);
            $x['kinds'] = array_keys($x['kinds']);
        }
        unset($x);
        return $groups;
    }

    // ------------------------------------------------------------------
    // Images
    // ------------------------------------------------------------------

    /** A typed name in the handwriting font: a PNG (transparent background). */
    public static function typedPng(string $name): string
    {
        return self::png(self::textImage($name, self::fontScript(), 120, self::INK, false));
    }

    /**
     * A drawn (signing pad) or uploaded signature, re-drawn: decoded, paper
     * made transparent, cropped to the ink, scaled to at most 1200x400.
     * Returns the PNG, or throws contract-sign.err_sig_image.
     */
    public static function cleanImage(string $bytes): string
    {
        if ($bytes === '' || strlen($bytes) > self::IMG_MAX_BYTES) throw new InvalidArgumentException('contract-sign.err_sig_image');
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) || $info[0] * $info[1] > self::IMG_MAX_PIXELS || $info[0] < 20 || $info[1] < 10) {
            throw new InvalidArgumentException('contract-sign.err_sig_image');
        }
        $src = @imagecreatefromstring($bytes);
        if (!$src) throw new InvalidArgumentException('contract-sign.err_sig_image');
        $w = imagesx($src); $h = imagesy($src);
        // Ink = clearly darker than the paper, or opaque on a transparent pad.
        $out = self::blank($w, $h);
        $minX = $w; $minY = $h; $maxX = -1; $maxY = -1;
        $step = max(1, (int)floor(sqrt($w * $h / 4000000)));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $c = imagecolorat($src, $x, $y);
                $a = ($c >> 24) & 0x7f;
                $r = ($c >> 16) & 0xff; $g = ($c >> 8) & 0xff; $b = $c & 0xff;
                $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                if ($a > 100 || $lum > 170) continue;
                $alpha = (int)max(0, min(127, round(($lum / 170) * 127 * 0.6 + $a)));
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, self::INK[0], self::INK[1], self::INK[2], $alpha));
                if ($step > 1) imagefilledrectangle($out, $x, $y, min($w - 1, $x + $step - 1), min($h - 1, $y + $step - 1), imagecolorallocatealpha($out, self::INK[0], self::INK[1], self::INK[2], $alpha));
                $minX = min($minX, $x); $minY = min($minY, $y); $maxX = max($maxX, $x + $step - 1); $maxY = max($maxY, $y + $step - 1);
            }
        }

        if ($maxX < 0 || ($maxX - $minX) < 15 || ($maxY - $minY) < 5) throw new InvalidArgumentException('contract-sign.err_sig_empty');
        $pad = 6;
        $cw = min($w, $maxX + $pad) - max(0, $minX - $pad); $ch = min($h, $maxY + $pad) - max(0, $minY - $pad);
        $crop = self::blank($cw, $ch);
        imagecopy($crop, $out, 0, 0, max(0, $minX - $pad), max(0, $minY - $pad), $cw, $ch);

        $scale = min(1, 1200 / $cw, 400 / $ch);
        if ($scale < 1) {
            $nw = max(1, (int)round($cw * $scale)); $nh = max(1, (int)round($ch * $scale));
            $sm = self::blank($nw, $nh);
            imagecopyresampled($sm, $crop, 0, 0, 0, 0, $nw, $nh, $cw, $ch);

            $crop = $sm;
        }
        return self::png($crop);
    }

    /** Initials from a name ("Pat Q. Counsel" => "PQC"), at most 4 letters. */
    public static function initials(string $name): string
    {
        $out = '';
        foreach (preg_split('/[\s\-]+/u', trim($name)) ?: [] as $p) {
            if ($p !== '' && preg_match('/\p{L}/u', $p, $m)) $out .= mb_strtoupper($m[0]);
        }
        return mb_substr($out, 0, 4);
    }

    /**
     * The stamps for one signer's spots. $spots: that signer's spots; $sigPng:
     * their signature; $f: name, title, company, email, date (text).
     * Returns ContractSeal::stamp() items (rect in PDF points, bottom-left origin).
     */
    public static function stampsFor(array $spots, string $sigPng, array $f): array
    {
        $out = [];
        foreach ($spots as $s) {
            if (!empty($s['placed'])) {
                $st = self::placedStamp($s, $sigPng, $f);
                if ($st !== null) $out[] = $st;
                continue;
            }
            $line = max(6.0, $s['y2'] - $s['y1']);
            $tokW = max(4.0, $s['x2'] - $s['x1']);
            $room = max(40.0, $s['pw'] - $s['x1'] - 24);
            if ($s['kind'] === 'signature' || $s['kind'] === 'initials') {
                $png = $s['kind'] === 'signature' ? $sigPng : self::png(self::textImage(self::initials($f['name']) ?: '-', self::fontScript(), 120, self::INK, false));
                $im = imagecreatefromstring($png);
                $ar = imagesx($im) / max(1, imagesy($im));
                $h = $s['kind'] === 'signature' ? max(22.0, $line * 2.6) : max(14.0, $line * 1.8);
                // No higher than the free space above the tag (but at least the line itself).
                $h = min($h, max($line * 1.2, $line + (float)($s['above'] ?? 99) + 1));
                $w = min($s['kind'] === 'signature' ? 200.0 : 60.0, $room, $h * $ar);
                $h = $w / $ar;
                // Cover the tag (white or not) under the image's bottom-left corner.
                $W = (int)ceil(max($w, $tokW) * 4); $H = (int)ceil(max($h, $line + 1.5) * 4);
                $canvas = self::blank($W, $H);
                imagefilledrectangle($canvas, 0, $H - (int)ceil(($line + 1.5) * 4), (int)ceil($tokW * 4) - 1, $H - 1, imagecolorallocatealpha($canvas, 255, 255, 255, 0));
                // Blended, so the ink's soft edge shows over the white, not as a dark seam.
                imagealphablending($canvas, true);
                imagecopyresampled($canvas, $im, 0, $H - (int)round($h * 4), 0, 0, (int)round($w * 4), (int)round($h * 4), imagesx($im), imagesy($im));
                imagealphablending($canvas, false);

                $bw = $W / 4; $bh = $H / 4;
                $bottom = $s['ph'] - ($s['y2'] + 1.5);
                $out[] = ['page' => $s['page'], 'rect' => [$s['x1'], $bottom, $s['x1'] + $bw, $bottom + $bh], 'image' => $canvas,
                          'label' => ($s['kind'] === 'signature' ? 'Signature: ' : 'Initials: ') . $f['name']];
                continue;
            }
            $text = match ($s['kind']) { 'name' => $f['name'], 'title' => $f['title'], 'company' => $f['company'], 'email' => $f['email'], 'date' => $f['date'], default => '' };
            if (trim($text) === '') continue;
            // The same size as the line it sits on.
            $im = self::textImage($text, self::fontSans(), 64, [17, 17, 17], true);
            $ar = imagesx($im) / max(1, imagesy($im));
            $h = $line * 0.92; $w = min($room, max($tokW, $h * $ar));
            if ($h * $ar > $w) $h = $w / $ar;
            $bottom = $s['ph'] - ($s['y2'] + $line * 0.08);
            $out[] = ['page' => $s['page'], 'rect' => [$s['x1'], $bottom, $s['x1'] + $w, $bottom + max($h, $line + 1.5)], 'image' => self::fit($im, $w, max($h, $line + 1.5), $h),
                      'label' => ucfirst($s['kind']) . ': ' . $text];
        }
        return $out;
    }

    /**
     * A designer field: the signature (or text) as large as fits its box,
     * aspect kept, sitting on the box's bottom edge, transparent around it.
     */
    private static function placedStamp(array $s, string $sigPng, array $f): ?array
    {
        $w = max(1.0, $s['x2'] - $s['x1']); $h = max(1.0, $s['y2'] - $s['y1']);
        if ($s['kind'] === 'signature' || $s['kind'] === 'initials') {
            $im = imagecreatefromstring($s['kind'] === 'signature' ? $sigPng
                : self::png(self::textImage(self::initials($f['name']) ?: '-', self::fontScript(), 120, self::INK, false)));
            if (!$im) return null;
            $label = ($s['kind'] === 'signature' ? 'Signature: ' : 'Initials: ') . $f['name'];
            $drawH = $h;
        } else {
            $text = match ($s['kind']) { 'name' => $f['name'], 'title' => $f['title'], 'company' => $f['company'], 'email' => $f['email'], 'date' => $f['date'], default => '' };
            if (trim($text) === '') return null;
            $im = self::textImage($text, self::fontSans(), 64, [17, 17, 17], true);
            $label = ucfirst($s['kind']) . ': ' . $text;
            // Text no taller than a line of about 11pt, so a tall box does not make huge text.
            $drawH = min($h, 14.0);
        }
        $bottom = $s['ph'] - $s['y2'];
        return ['page' => $s['page'], 'rect' => [$s['x1'], $bottom, $s['x1'] + $w, $bottom + $h], 'image' => self::fit($im, $w, $h, $drawH, false), 'label' => $label];
    }

    /** $im drawn bottom-left, $drawH points tall, on a canvas of w x h points (4 px per point), white or transparent. */
    private static function fit($im, float $w, float $h, float $drawH, bool $white = true)
    {
        $W = max(1, (int)ceil($w * 4)); $H = max(1, (int)ceil($h * 4));
        $c = self::blank($W, $H);
        if ($white) imagefilledrectangle($c, 0, 0, $W - 1, $H - 1, imagecolorallocatealpha($c, 255, 255, 255, 0));
        $ar = imagesx($im) / max(1, imagesy($im));
        $dh = min($H, (int)round($drawH * 4), (int)round($W / $ar)); $dw = (int)round($dh * $ar);
        imagealphablending($c, true);
        imagecopyresampled($c, $im, 0, $H - $dh, 0, 0, $dw, $dh, imagesx($im), imagesy($im));
        imagealphablending($c, false);

        return $c;
    }

    /** One line of text, cropped to its ink (plus padding). */
    private static function textImage(string $text, string $font, int $px, array $rgb, bool $tight)
    {
        $text = mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text), 0, 120);
        $box = imagettfbbox($px, 0, $font, $text);
        $w = max(1, $box[2] - $box[0]) + $px; $h = (int)($px * 1.9);
        $im = self::blank($w, $h);
        imagealphablending($im, true);
        imagettftext($im, $px, 0, (int)($px * 0.3) - $box[0], (int)($px * 1.35), imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]), $font, $text);
        imagealphablending($im, false);
        // Crop to the ink.
        $minX = $w; $maxX = -1; $minY = $h; $maxY = -1;
        for ($y = 0; $y < $h; $y += 2) for ($x = 0; $x < $w; $x += 2) {
            if (((imagecolorat($im, $x, $y) >> 24) & 0x7f) < 120) { $minX = min($minX, $x); $maxX = max($maxX, $x); $minY = min($minY, $y); $maxY = max($maxY, $y); }
        }
        if ($maxX < 0) return $im;
        $pad = $tight ? 2 : (int)($px * 0.08);
        if ($tight) { $minY = (int)($px * 0.25); $maxY = (int)($px * 1.75); }
        $cx = max(0, $minX - $pad); $cy = max(0, $minY - $pad);
        $cw = min($w, $maxX + $pad + 2) - $cx; $ch = min($h, $maxY + $pad + 2) - $cy;
        $c = self::blank($cw, $ch);
        imagecopy($c, $im, 0, 0, $cx, $cy, $cw, $ch);

        return $c;
    }

    private static function blank(int $w, int $h)
    {
        $im = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefilledrectangle($im, 0, 0, max(1, $w) - 1, max(1, $h) - 1, imagecolorallocatealpha($im, 255, 255, 255, 127));
        return $im;
    }

    private static function png($im): string
    {
        imagesavealpha($im, true);
        ob_start();
        imagepng($im, null, 6);

        return (string)ob_get_clean();
    }
}
