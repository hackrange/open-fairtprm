<?php
/**
 * ContractSeal - seals an executed contract PDF with a digital signature.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The seal makes any change to the executed PDF visible in every PDF reader
 * (Adobe, Preview, pdfsig, ...). It is not a person's signature: the people
 * sign electronically on contract-sign.php, and their record is the
 * certificate of completion appended to the document before sealing.
 *
 * How:
 *   1. pdfunite (poppler-utils, in the image) joins the signed document and
 *      the certificate. Its output always has a classic cross-reference table
 *      and no object streams, whatever produced the input, so the objects
 *      this class needs can be read in plain PHP.
 *   2. An incremental update appends a signature field (on the last page,
 *      invisible), an AcroForm and a /Sig dictionary whose /Contents is a
 *      zero-filled placeholder. The bytes before the update are not touched.
 *   3. The byte ranges around the placeholder are signed (CMS, detached,
 *      SHA-256) with this installation's seal key and written in.
 *   4. With a timestamp authority configured (app_config clm_tsa_url), a
 *      second update adds an RFC 3161 document timestamp over the sealed file.
 *
 * The seal key is a self-signed RSA key generated on first use; the private
 * key is stored encrypted (app_config clm_seal_key). Readers will report the
 * seal as valid but its signer as not trusted unless the certificate is
 * added to their trust list; integrity is what it proves.
 */

class ContractSeal
{
    const PLACEHOLDER = 32768;     // hex characters reserved for /Contents
    const TOOL_TIMEOUT = 60;
    const TSA_TIMEOUT = 20;
    const TOOL_MEM = 1073741824;    // bytes of address space for pdfunite
    const TOOL_FSIZE = 268435456;   // largest file a tool may write

    /** Tests only (CLI): let the TSA live on a private address. Never set by the web app. */
    public static bool $allowPrivateTsa = false;

    /**
     * Public addresses a TSA URL may be fetched from, or null when it must not
     * be: the host has to resolve, and only to public unicast addresses (no
     * loopback, RFC 1918, link-local such as 169.254.169.254, or reserved).
     */
    public static function tsaTarget(string $url): ?array
    {
        $p = parse_url($url);
        if (!is_array($p) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])
            || isset($p['user']) || isset($p['pass'])) return null;
        $host = trim($p['host'], '[]');
        $port = (int)($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = [];
            foreach ((array)@dns_get_record($host, DNS_A | DNS_AAAA) as $r) {
                if (isset($r['ip'])) $ips[] = $r['ip'];
                if (isset($r['ipv6'])) $ips[] = $r['ipv6'];
            }
            if (!$ips) $ips = (array)@gethostbynamel($host);
        }
        $ips = array_values(array_unique(array_filter($ips)));
        if (!$ips) return null;
        if (!self::$allowPrivateTsa || PHP_SAPI !== 'cli') {
            foreach ($ips as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
            }
        }
        return ['host' => $host, 'port' => $port, 'ips' => $ips];
    }

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public static function available(): bool
    {
        // Probe by running it: is_executable() is false under the web server's
        // open_basedir (/usr/bin is outside it), proc_open is not limited by it.
        static $ok = null;
        if ($ok === null) {
            $ok = function_exists('openssl_cms_sign') && function_exists('proc_open')
               && (new self())->run(['/usr/bin/pdfunite', '-v']) === 0;
        }
        return $ok;
    }

    // ------------------------------------------------------------------
    // Seal key
    // ------------------------------------------------------------------

    /** [certificate PEM, private key] of this installation, created on first use. */
    public function keyPair(): array
    {
        $cert = (string)getAppConfig('clm_seal_cert', '');
        $keyEnc = (string)getAppConfig('clm_seal_key', '');
        if ($cert !== '' && $keyEnc !== '') {
            $pem = $this->enc()->decrypt($keyEnc);
            $key = is_string($pem) ? openssl_pkey_get_private($pem) : false;
            if ($key && openssl_x509_check_private_key($cert, $key)) return [$cert, $key];
            throw new RuntimeException('contracts.err_seal_key');
        }
        $key = openssl_pkey_new(['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if (!$key) throw new RuntimeException('contracts.err_seal_key');
        $company = trim((string)getAppConfig('company_name', '')) ?: 'FairTPRM';
        $dn = ['commonName' => mb_substr($company . ' contract seal', 0, 64), 'organizationName' => mb_substr($company, 0, 64)];
        // Own minimal config: the system openssl.cnf would add its sample
        // subject defaults (ST=Some-State, C=AU) to the certificate.
        $cnf = tempnam(sys_get_temp_dir(), 'seal');
        file_put_contents($cnf, "[req]\ndistinguished_name = dn\nprompt = no\n[dn]\n[v3]\nbasicConstraints = critical,CA:FALSE\nkeyUsage = critical,digitalSignature,nonRepudiation\n");
        try {
            $opt = ['digest_alg' => 'sha256', 'config' => $cnf, 'x509_extensions' => 'v3'];
            $csr = openssl_csr_new($dn, $key, $opt);
            $x509 = $csr ? openssl_csr_sign($csr, null, $key, 3650, $opt, random_int(1, PHP_INT_MAX)) : false;
        } finally {
            @unlink($cnf);
        }
        if (!$x509 || !openssl_x509_export($x509, $certPem) || !openssl_pkey_export($key, $keyPem)) {
            throw new RuntimeException('contracts.err_seal_key');
        }
        // Another request may have created one meanwhile: the first one stored wins.
        $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_seal_cert', :v)", [':v' => $certPem]);
        $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_seal_key', :v)", [':v' => $this->enc()->encrypt($keyPem)]);
        $stored = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_seal_cert'");
        if ($stored && (string)$stored['config_value'] !== $certPem) {
            if (function_exists('clearAppConfigCache')) clearAppConfigCache();
            $row = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_seal_key'");
            $pem = $this->enc()->decrypt((string)($row['config_value'] ?? ''));
            $k = is_string($pem) ? openssl_pkey_get_private($pem) : false;
            if (!$k) throw new RuntimeException('contracts.err_seal_key');
            return [(string)$stored['config_value'], $k];
        }
        return [$certPem, $key];
    }

    /** SHA-256 fingerprint of the seal certificate (hex), for the certificate page. */
    public function certFingerprint(): string
    {
        [$cert] = $this->keyPair();
        return (string)openssl_x509_fingerprint($cert, 'sha256');
    }

    // ------------------------------------------------------------------
    // Joining PDFs
    // ------------------------------------------------------------------

    /** Join PDFs (in order) into one normalized PDF. */
    public function unite(array $pdfs): string
    {
        if (!$pdfs) throw new InvalidArgumentException('contracts.err_seal');
        $dir = $this->tmpDir();
        try {
            $args = ['/usr/bin/pdfunite'];
            foreach (array_values($pdfs) as $i => $bytes) {
                if (strncmp($bytes, '%PDF-', 5) !== 0) throw new RuntimeException('contracts.err_sign_pdf');
                $f = $dir . '/in' . $i . '.pdf';
                file_put_contents($f, $bytes);
                $args[] = $f;
            }
            $out = $dir . '/out.pdf';
            $args[] = $out;
            if ($this->run($args) !== 0 || !is_file($out)) throw new RuntimeException('contracts.err_sign_pdf');
            $r = (string)file_get_contents($out);
            if (strncmp($r, '%PDF-', 5) !== 0) throw new RuntimeException('contracts.err_sign_pdf');
            return $r;
        } finally {
            $this->rmDir($dir);
        }
    }

    /** Page count of a PDF (0 when it cannot be read). */
    public function pageCount(string $pdf): int
    {
        try {
            $doc = $this->parse($pdf);
            $root = $this->dictOf($doc, $doc['root']);
            $pages = $this->refIn($root, 'Pages');
            return $pages ? count($this->leafPages($doc, $pages)) : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }

    // ------------------------------------------------------------------
    // Sealing
    // ------------------------------------------------------------------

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

    /**
     * Attach a file (the exact bytes signed) inside the PDF, as an incremental
     * update: an embedded file in the catalog's /Names /EmbeddedFiles and in
     * /AF (PDF 2.0 associated files). Anyone holding the executed copy can
     * extract it and check its SHA-256 against the certificate.
     */
    public function attach(string $pdf, string $name, string $bytes, string $desc, string $mime = 'application/pdf'): string
    {
        $doc = $this->parse($pdf);
        $root = $this->dictOf($doc, $doc['root']);
        $n = $doc['size'];
        $stream = $n; $spec = $n + 1;
        $objs = [];
        $len = strlen($bytes);
        $subtype = '/' . str_replace('/', '#2F', preg_replace('/[^a-z0-9.\/+-]/', '', strtolower($mime)));
        $objs[$stream] = '<< /Type /EmbeddedFile /Subtype ' . $subtype . ' /Length ' . $len
            . ' /Params << /Size ' . $len . ' /CheckSum <' . md5($bytes) . '> /ModDate ' . self::pdfString('D:' . gmdate('YmdHis') . 'Z') . ' >> >>'
            . "\nstream\n" . $bytes . "\nendstream";
        $objs[$spec] = '<< /Type /Filespec /F ' . self::pdfString(preg_replace('/[^\x20-\x7e]/', '_', $name)) . ' /UF ' . self::pdfString($name)
            . ' /Desc ' . self::pdfString($desc) . ' /AFRelationship /Source /EF << /F ' . $stream . ' 0 R /UF ' . $stream . ' 0 R >> >>';
        $entry = self::pdfString($name) . ' ' . $spec . ' 0 R';
        $tree = '<< /Names [' . $entry . '] >>';
        $names = $this->valueOf($root, 'Names');
        if ($names === null) {
            $root = $this->withEntry($root, 'Names', '<< /EmbeddedFiles ' . $tree . ' >>');
        } else {
            $ref = preg_match('/^(\d+)\s+\d+\s+R$/', $names, $m) ? (int)$m[1] : null;
            $nd = $ref !== null ? $this->dictOf($doc, $ref) : $names;
            $ef = $this->valueOf($nd, 'EmbeddedFiles');
            if ($ef === null) {
                $nd = $this->withEntry($nd, 'EmbeddedFiles', $tree);
            } elseif (str_starts_with($ef, '<<') && ($arr = $this->valueOf($ef, 'Names')) !== null && str_starts_with($arr, '[')
                      && $this->valueOf($ef, 'Kids') === null) {
                // A flat tree (one we added earlier): add the entry.
                $nd = $this->withEntry($nd, 'EmbeddedFiles', $this->withEntry($ef, 'Names', rtrim(substr($arr, 0, -1)) . ' ' . $entry . ']'));
            }
            // Any other existing attachment tree is left as it is; /AF still lists the file.
            if ($ref !== null) $objs[$ref] = $nd; else $root = $this->withEntry($root, 'Names', $nd);
        }
        $af = $this->valueOf($root, 'AF');
        $root = $this->withEntry($root, 'AF', ($af !== null && str_starts_with($af, '[')) ? rtrim(substr($af, 0, -1)) . ' ' . $spec . ' 0 R]' : '[' . $spec . ' 0 R]');
        $objs[$doc['root']] = $root;
        return $this->appendUpdate($pdf, $doc, $objs, $n + 2);
    }

    /** Add an RFC 3161 document timestamp (a second incremental update). */
    private function timestamp(string $pdf, string $url, int $sealWidget): array
    {
        if (!preg_match('#^https?://#i', $url)) throw new RuntimeException('contracts.err_tsa');
        $doc = $this->parse($pdf);
        $root = $this->dictOf($doc, $doc['root']);
        $formRef = $this->refIn($root, 'AcroForm');
        $pages = $this->leafPages($doc, (int)$this->refIn($root, 'Pages'));
        $page = end($pages);
        $n = $doc['size'];
        $sigObj = $n; $widget = $n + 1;
        $objs = [];
        $objs[$sigObj] = $this->sigDict('/Type /DocTimeStamp /Filter /Adobe.PPKLite /SubFilter /ETSI.RFC3161');
        $objs[$widget] = '<< /Type /Annot /Subtype /Widget /FT /Sig /F 132 /Rect [0 0 0 0] /T ' . self::pdfString('ContractTimestamp')
            . ' /V ' . $sigObj . ' 0 R /P ' . $page . ' 0 R >>';
        $objs[$formRef] = '<< /Fields [' . $sealWidget . ' 0 R ' . $widget . ' 0 R] /SigFlags 3 >>';
        $this->addAnnot($doc, $page, $widget, $objs);
        $out = $this->appendUpdate($pdf, $doc, $objs, $n + 2);
        $time = null;
        $out = $this->fillSignature($out, function (string $signed) use ($url, &$time): string {
            [$token, $time] = $this->tsaToken(hash('sha256', $signed, true), $url);
            return $token;
        });
        return [$out, $time];
    }

    private function sigDict(string $head): string
    {
        return '<< ' . $head . ' /ByteRange [0 0000000000 0000000000 0000000000] /Contents <' . str_repeat('0', self::PLACEHOLDER) . '> >>';
    }

    /** Compute the byte range around the last placeholder, sign it, write both in. */
    private function fillSignature(string $pdf, callable $sign): string
    {
        $ph = '<' . str_repeat('0', self::PLACEHOLDER) . '>';
        $at = strrpos($pdf, $ph);
        $brAt = strrpos($pdf, '/ByteRange [0 0000000000 0000000000 0000000000]');
        if ($at === false || $brAt === false || $brAt > $at) throw new RuntimeException('contracts.err_seal');
        $end = $at + strlen($ph);
        $range = sprintf('/ByteRange [0 %010d %010d %010d]', $at, $end, strlen($pdf) - $end);
        $pdf = substr_replace($pdf, $range, $brAt, strlen($range));
        $signed = substr($pdf, 0, $at) . substr($pdf, $end);
        $der = $sign($signed);
        $hex = bin2hex($der);
        if (strlen($hex) > self::PLACEHOLDER) throw new RuntimeException('contracts.err_seal');
        return substr_replace($pdf, '<' . str_pad($hex, self::PLACEHOLDER, '0') . '>', $at, strlen($ph));
    }

    private function cms(string $data, string $cert, $key): string
    {
        $dir = $this->tmpDir();
        try {
            $in = $dir . '/data'; $out = $dir . '/sig';
            file_put_contents($in, $data);
            $ok = openssl_cms_sign($in, $out, $cert, $key, [], OPENSSL_CMS_DETACHED | OPENSSL_CMS_BINARY, OPENSSL_ENCODING_DER);
            $der = $ok ? (string)file_get_contents($out) : '';
            if ($der === '') throw new RuntimeException('contracts.err_seal');
            return $der;
        } finally {
            $this->rmDir($dir);
        }
    }

    // ------------------------------------------------------------------
    // RFC 3161
    // ------------------------------------------------------------------

    private static function der(int $tag, string $body): string
    {
        $len = strlen($body);
        if ($len < 0x80) return chr($tag) . chr($len) . $body;
        $l = ltrim(pack('N', $len), "\0");
        return chr($tag) . chr(0x80 | strlen($l)) . $l . $body;
    }

    /** [tag, header length, body length] of the DER element at $off. */
    private static function derAt(string $s, int $off): array
    {
        if ($off + 2 > strlen($s)) throw new RuntimeException('contracts.err_tsa');
        $tag = ord($s[$off]);
        $l = ord($s[$off + 1]);
        if ($l < 0x80) return [$tag, 2, $l];
        $k = $l & 0x7f;
        if ($k < 1 || $k > 4) throw new RuntimeException('contracts.err_tsa');
        $len = 0;
        for ($i = 0; $i < $k; $i++) $len = ($len << 8) | ord($s[$off + 2 + $i]);
        return [$tag, 2 + $k, $len];
    }

    /** Ask the TSA for a token over $digest (raw SHA-256). Returns [token DER, UTC time]. */
    public function tsaToken(string $digest, string $url): array
    {
        $sha256 = "\x06\x09\x60\x86\x48\x01\x65\x03\x04\x02\x01";
        // A positive INTEGER in minimal DER: top bit clear, first byte not zero.
        $nonce = random_bytes(8);
        $nonce[0] = chr((ord($nonce[0]) & 0x7f) | 0x40);
        $req = self::der(0x30,
            self::der(0x02, "\x01")
            . self::der(0x30, self::der(0x30, $sha256 . "\x05\x00") . self::der(0x04, $digest))
            . self::der(0x02, $nonce)
            . self::der(0x01, "\xff"));
        // Resolved and checked once, then pinned: a DNS answer cannot change between check and connect.
        $target = self::tsaTarget($url);
        if ($target === null) throw new RuntimeException('contracts.err_tsa');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE => [$target['host'] . ':' . $target['port'] . ':' . (str_contains($target['ips'][0], ':') ? '[' . $target['ips'][0] . ']' : $target['ips'][0])],
            CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $req, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/timestamp-query', 'Accept: application/timestamp-reply'],
            CURLOPT_TIMEOUT => self::TSA_TIMEOUT, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (!is_string($resp) || $code !== 200 || $resp === '') throw new RuntimeException('contracts.err_tsa');
        // TimeStampResp ::= SEQUENCE { status PKIStatusInfo, timeStampToken ContentInfo OPTIONAL }
        [$t, $h] = self::derAt($resp, 0);
        if ($t !== 0x30) throw new RuntimeException('contracts.err_tsa');
        $p = $h;
        [$st, $sh, $sl] = self::derAt($resp, $p);
        $statusSeq = substr($resp, $p + $sh, $sl);
        [$it, $ih, $il] = self::derAt($statusSeq, 0);
        $status = $it === 0x02 ? ord(substr($statusSeq, $ih, $il)[-1]) : 99;
        if ($status > 1) throw new RuntimeException('contracts.err_tsa');
        $p += $sh + $sl;
        [$tt, $th, $tl] = self::derAt($resp, $p);
        $token = substr($resp, $p, $th + $tl);
        if ($tt !== 0x30) throw new RuntimeException('contracts.err_tsa');
        // The token's own signature must hold (the chain is judged by PDF readers),
        // and TSTInfo must be for our digest and nonce; its genTime is the time recorded.
        $tst = $this->tstInfo($token);
        if (!hash_equals($sha256, $tst['alg']) || !hash_equals($digest, $tst['imprint']) || !hash_equals($nonce, $tst['nonce'])) {
            throw new RuntimeException('contracts.err_tsa');
        }
        return [$token, $tst['time']];
    }

    /** Verify a timestamp token's CMS signature and parse its TSTInfo (RFC 3161 section 2.4.2). */
    private function tstInfo(string $token): array
    {
        $dir = $this->tmpDir();
        try {
            file_put_contents("$dir/t", $token);
            $ok = openssl_cms_verify("$dir/t", OPENSSL_CMS_BINARY | OPENSSL_CMS_NOVERIFY, null, [], null, "$dir/c", null, null, OPENSSL_ENCODING_DER);
            $tst = $ok === true ? (string)@file_get_contents("$dir/c") : '';
        } finally {
            $this->rmDir($dir);
        }
        if ($tst === '') throw new RuntimeException('contracts.err_tsa');
        // TSTInfo ::= SEQUENCE { version, policy, messageImprint, serialNumber, genTime, accuracy?, ordering?, nonce?, ... }
        [$t, $h, $l] = self::derAt($tst, 0);
        if ($t !== 0x30 || $h + $l !== strlen($tst)) throw new RuntimeException('contracts.err_tsa');
        $items = [];
        for ($p = $h; $p < strlen($tst); ) {
            [$it, $ih, $il] = self::derAt($tst, $p);
            if ($p + $ih + $il > strlen($tst)) throw new RuntimeException('contracts.err_tsa');
            $items[] = [$it, substr($tst, $p + $ih, $il)];
            $p += $ih + $il;
        }
        if (count($items) < 5 || $items[0][0] !== 0x02 || $items[1][0] !== 0x06 || $items[2][0] !== 0x30 || $items[3][0] !== 0x02 || $items[4][0] !== 0x18) {
            throw new RuntimeException('contracts.err_tsa');
        }
        // messageImprint ::= SEQUENCE { AlgorithmIdentifier SEQUENCE { OID, params? }, OCTET STRING }
        $mi = $items[2][1];
        [$at, $ah, $al] = self::derAt($mi, 0);
        $algSeq = substr($mi, $ah, $al);
        [$ot, $oh, $ol] = self::derAt($algSeq, 0);
        [$ht, $hh, $hl] = self::derAt($mi, $ah + $al);
        if ($at !== 0x30 || $ot !== 0x06 || $ht !== 0x04) throw new RuntimeException('contracts.err_tsa');
        $nonce = '';
        for ($i = 5; $i < count($items); $i++) {
            if ($items[$i][0] === 0x02) { $nonce = $items[$i][1]; break; }
        }
        if (!preg_match('/^(\d{14})(\.\d+)?Z$/', $items[4][1], $m)) throw new RuntimeException('contracts.err_tsa');
        $d = $m[1];
        return [
            'alg' => substr($algSeq, 0, $oh + $ol),
            'imprint' => substr($mi, $ah + $al + $hh, $hl),
            'nonce' => $nonce,
            'time' => substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6, 2) . ' ' . substr($d, 8, 2) . ':' . substr($d, 10, 2) . ':' . substr($d, 12, 2),
        ];
    }

    // ------------------------------------------------------------------
    // Minimal reader for classic-xref PDFs (pdfunite output)
    // ------------------------------------------------------------------

    /** ['offsets' => [num => offset], 'root' => num, 'size' => n, 'startxref' => offset, 'id' => string|null] */
    private function parse(string $pdf): array
    {
        if (!preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/', $pdf, $m)) throw new RuntimeException('contracts.err_sign_pdf');
        $sx = (int)$m[1];
        if (substr($pdf, $sx, 4) !== 'xref') throw new RuntimeException('contracts.err_sign_pdf');
        $offsets = [];
        $root = 0; $size = 0; $id = null;
        $pos = $sx;
        $seen = [];
        while ($pos !== null) {
            if (isset($seen[$pos]) || substr($pdf, $pos, 4) !== 'xref') throw new RuntimeException('contracts.err_sign_pdf');
            $seen[$pos] = true;
            $tAt = strpos($pdf, 'trailer', $pos);
            if ($tAt === false) throw new RuntimeException('contracts.err_sign_pdf');
            $table = substr($pdf, $pos + 4, $tAt - $pos - 4);
            $lines = preg_split('/\r\n|\r|\n/', trim($table));
            $first = 0; $count = 0; $i = 0;
            foreach ($lines as $ln) {
                $ln = trim($ln);
                if ($ln === '') continue;
                if (preg_match('/^(\d+)\s+(\d+)$/', $ln, $mm)) { $first = (int)$mm[1]; $count = (int)$mm[2]; $i = 0; continue; }
                if (preg_match('/^(\d{10})\s+(\d{5})\s+([nf])$/', $ln, $mm)) {
                    $num = $first + $i++;
                    if ($mm[3] === 'n' && !isset($offsets[$num])) $offsets[$num] = (int)$mm[1];
                    elseif (!isset($offsets[$num])) $offsets[$num] = null;
                    continue;
                }
                throw new RuntimeException('contracts.err_sign_pdf');
            }
            $trailer = $this->readDict($pdf, $tAt + 7);
            // Read entries with the string-aware reader: /ID is often a literal
            // string of raw bytes that can contain "]", ")" or "/Prev"-like text.
            if (!$root) $root = (int)($this->refIn($trailer, 'Root') ?? 0);
            $v = $this->valueOf($trailer, 'Size');
            if (!$size && $v !== null && ctype_digit($v)) $size = (int)$v;
            if ($id === null) $id = $this->valueOf($trailer, 'ID');
            if ($this->entrySpan($trailer, 'Encrypt')) throw new RuntimeException('contracts.err_sign_pdf');
            $v = $this->valueOf($trailer, 'Prev');
            $pos = $v !== null && ctype_digit($v) ? (int)$v : null;
        }
        $offsets = array_filter($offsets, fn($o) => $o !== null);
        if (!$root || !$size || !isset($offsets[$root])) throw new RuntimeException('contracts.err_sign_pdf');
        $size = max($size, $offsets ? max(array_keys($offsets)) + 1 : 0);
        return ['pdf' => $pdf, 'offsets' => $offsets, 'root' => $root, 'size' => $size, 'startxref' => $sx, 'id' => $id];
    }

    /** The dictionary text of object $num (no stream objects needed here). */
    private function dictOf(array $doc, int $num): string
    {
        $off = $doc['offsets'][$num] ?? null;
        if ($off === null || !preg_match('/\G\s*' . $num . '\s+(\d+)\s+obj\s*/', $doc['pdf'], $m, 0, $off)) {
            throw new RuntimeException('contracts.err_sign_pdf');
        }
        $start = $off + strlen($m[0]);
        if (substr($doc['pdf'], $start, 2) !== '<<') throw new RuntimeException('contracts.err_sign_pdf');
        return $this->readDict($doc['pdf'], $start);
    }

    /** Raw text of the object $num up to endobj (arrays, dicts). */
    private function rawOf(array $doc, int $num): string
    {
        $off = $doc['offsets'][$num] ?? null;
        if ($off === null || !preg_match('/\G\s*' . $num . '\s+\d+\s+obj\s*/', $doc['pdf'], $m, 0, $off)) {
            throw new RuntimeException('contracts.err_sign_pdf');
        }
        $start = $off + strlen($m[0]);
        $end = strpos($doc['pdf'], 'endobj', $start);
        if ($end === false) throw new RuntimeException('contracts.err_sign_pdf');
        $raw = trim(substr($doc['pdf'], $start, $end - $start));
        if (str_contains($raw, 'stream')) throw new RuntimeException('contracts.err_sign_pdf');
        return $raw;
    }

    /** The balanced << ... >> starting at or after $from. Strings and hex strings are skipped. */
    private function readDict(string $s, int $from): string
    {
        $start = strpos($s, '<<', $from);
        if ($start === false) throw new RuntimeException('contracts.err_sign_pdf');
        $depth = 0; $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === '(') {
                $par = 1;
                for ($i++; $i < $len && $par > 0; $i++) {
                    if ($s[$i] === '\\') { $i++; continue; }
                    if ($s[$i] === '(') $par++;
                    elseif ($s[$i] === ')') $par--;
                }
                $i--;
                continue;
            }
            if ($ch === '<' && ($s[$i + 1] ?? '') === '<') { $depth++; $i++; continue; }
            if ($ch === '>' && ($s[$i + 1] ?? '') === '>') {
                $depth--; $i++;
                if ($depth === 0) return substr($s, $start, $i - $start + 1);
                continue;
            }
            if ($ch === '<') { $e = strpos($s, '>', $i); if ($e === false) break; $i = $e; continue; }
        }
        throw new RuntimeException('contracts.err_sign_pdf');
    }

    /** Object number of "/Key n 0 R" at the top level of a dict. */
    private function refIn(string $dict, string $key): ?int
    {
        $v = $this->valueOf($dict, $key);
        return $v !== null && preg_match('/^(\d+)\s+\d+\s+R$/', $v, $m) ? (int)$m[1] : null;
    }

    /** Raw value of a top-level key, or null. */
    private function valueOf(string $dict, string $key): ?string
    {
        $span = $this->entrySpan($dict, $key);
        return $span ? trim(substr($dict, $span[1], $span[2] - $span[1])) : null;
    }

    /** [key start, value start, value end] of a top-level entry, or null. */
    private function entrySpan(string $dict, string $key): ?array
    {
        $len = strlen($dict);
        $depth = 0; $arr = 0;
        for ($i = 0; $i < $len; $i++) {
            $ch = $dict[$i];
            if ($ch === '(') {
                $par = 1;
                for ($i++; $i < $len && $par > 0; $i++) {
                    if ($dict[$i] === '\\') { $i++; continue; }
                    if ($dict[$i] === '(') $par++; elseif ($dict[$i] === ')') $par--;
                }
                $i--; continue;
            }
            if ($ch === '<' && ($dict[$i + 1] ?? '') === '<') { $depth++; $i++; continue; }
            if ($ch === '>' && ($dict[$i + 1] ?? '') === '>') { $depth--; $i++; continue; }
            if ($ch === '<') { $e = strpos($dict, '>', $i); if ($e === false) return null; $i = $e; continue; }
            if ($ch === '[') { $arr++; continue; }
            if ($ch === ']') { $arr--; continue; }
            if ($ch === '/' && $depth === 1 && $arr === 0) {
                if (!preg_match('/\G\/([^\s\/<>\[\]()]+)/', $dict, $m, 0, $i)) continue;
                $name = $m[1];
                $vStart = $i + strlen($m[0]);
                $vEnd = $this->valueEnd($dict, $vStart);
                if ($name === $key) return [$i, $vStart, $vEnd];
                $i = $vEnd - 1;
            }
        }
        return null;
    }

    /** End offset of the value starting at $p (after skipping whitespace). */
    private function valueEnd(string $s, int $p): int
    {
        $len = strlen($s);
        while ($p < $len && ctype_space($s[$p])) $p++;
        if ($p >= $len) return $p;
        $ch = $s[$p];
        if ($ch === '<' && ($s[$p + 1] ?? '') === '<') return $p + strlen($this->readDict($s, $p));
        if ($ch === '<') return (int)strpos($s, '>', $p) + 1;
        if ($ch === '(') {
            $par = 0;
            for ($i = $p; $i < $len; $i++) {
                if ($s[$i] === '\\') { $i++; continue; }
                if ($s[$i] === '(') $par++;
                elseif ($s[$i] === ')' && --$par === 0) return $i + 1;
            }
            return $len;
        }
        if ($ch === '[') {
            $d = 0;
            for ($i = $p; $i < $len; $i++) {
                $c = $s[$i];
                if ($c === '(') { $i = $this->valueEnd($s, $i) - 1; continue; }
                if ($c === '<') { $i = $this->valueEnd($s, $i) - 1; continue; }
                if ($c === '[') $d++;
                elseif ($c === ']' && --$d === 0) return $i + 1;
            }
            return $len;
        }
        if ($ch === '/') {
            preg_match('/\G\/[^\s\/<>\[\]()]*/', $s, $m, 0, $p);
            return $p + strlen($m[0]);
        }
        if (preg_match('/\G\d+\s+\d+\s+R\b/', $s, $m, 0, $p)) return $p + strlen($m[0]);
        preg_match('/\G[^\s\/<>\[\]()]+/', $s, $m, 0, $p);
        return $p + strlen($m[0] ?? 'x');
    }

    /** The dict with /Key set to $value (replaced or added). */
    private function withEntry(string $dict, string $key, string $value): string
    {
        $span = $this->entrySpan($dict, $key);
        if ($span) return substr($dict, 0, $span[0]) . '/' . $key . ' ' . $value . substr($dict, $span[2]);
        return substr($dict, 0, -2) . ' /' . $key . ' ' . $value . ' >>';
    }

    /** Leaf page object numbers in order. */
    private function leafPages(array $doc, int $node, int $depth = 0): array
    {
        if ($depth > 64) throw new RuntimeException('contracts.err_sign_pdf');
        $d = $this->dictOf($doc, $node);
        $type = $this->valueOf($d, 'Type');
        if ($type === '/Page') return [$node];
        $kids = $this->valueOf($d, 'Kids');
        if ($kids === null) return [];
        if (preg_match('/^(\d+)\s+\d+\s+R$/', $kids, $m)) $kids = $this->rawOf($doc, (int)$m[1]);
        preg_match_all('/(\d+)\s+\d+\s+R/', $kids, $mm);
        $out = [];
        foreach ($mm[1] as $k) foreach ($this->leafPages($doc, (int)$k, $depth + 1) as $p) $out[] = $p;
        return $out;
    }

    /** Add the widget to the page's /Annots (page or its Annots array object goes into $objs). */
    private function addAnnot(array $doc, int $page, int $widget, array &$objs): void
    {
        $pd = $objs[$page] ?? $this->dictOf($doc, $page);
        $annots = $this->valueOf($pd, 'Annots');
        $ref = $widget . ' 0 R';
        if ($annots === null) {
            $objs[$page] = $this->withEntry($pd, 'Annots', '[' . $ref . ']');
        } elseif (preg_match('/^(\d+)\s+\d+\s+R$/', $annots, $m)) {
            $num = (int)$m[1];
            $arr = $objs[$num] ?? $this->rawOf($doc, $num);
            $objs[$num] = rtrim(substr(trim($arr), 0, -1)) . ' ' . $ref . ']';
        } else {
            $objs[$page] = $this->withEntry($pd, 'Annots', rtrim(substr($annots, 0, -1)) . ' ' . $ref . ']');
        }
    }

    /** Append an incremental update with $objs (num => body). */
    private function appendUpdate(string $pdf, array $doc, array $objs, int $newSize): string
    {
        ksort($objs);
        $out = $pdf;
        if (substr($out, -1) !== "\n") $out .= "\n";
        $offs = [];
        foreach ($objs as $num => $body) {
            $offs[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n";
        // One subsection per run of consecutive numbers.
        $nums = array_keys($offs);
        $runs = [];
        foreach ($nums as $nm) {
            if ($runs && end($runs)[1] + 1 === $nm) { $runs[key($runs)][1] = $nm; continue; }
            $runs[] = [$nm, $nm];
        }
        foreach ($runs as [$a, $b]) {
            $out .= $a . ' ' . ($b - $a + 1) . "\n";
            for ($k = $a; $k <= $b; $k++) $out .= sprintf("%010d 00000 n \n", $offs[$k]);
        }
        $out .= 'trailer' . "\n" . '<< /Size ' . max($newSize, $doc['size']) . ' /Root ' . $doc['root'] . ' 0 R /Prev ' . $doc['startxref']
            . ($doc['id'] !== null ? ' /ID ' . $doc['id'] : '') . " >>\nstartxref\n" . $xref . "\n%%EOF\n";
        return $out;
    }

    /** A PDF text string (UTF-16BE with BOM when not plain ASCII). */
    public static function pdfString(string $s): string
    {
        if (preg_match('/^[\x20-\x7e]*$/', $s)) {
            return '(' . strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
        }
        return '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>';
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function tmpDir(): string
    {
        $d = rtrim(sys_get_temp_dir(), '/') . '/clmseal_' . bin2hex(random_bytes(8));
        if (!mkdir($d, 0700)) throw new RuntimeException('contracts.err_seal');
        return $d;
    }

    private function rmDir(string $d): void
    {
        foreach (glob($d . '/*') ?: [] as $f) @unlink($f);
        @rmdir($d);
    }

    /** Run a command (argv array, no shell). Pipes only: open_basedir blocks /dev/null descriptors. */
    /**
     * Run a tool. Its input can come from the other party (portal uploads),
     * so it runs under prlimit: memory, CPU time and output size are capped
     * on top of the wall-clock timeout.
     */
    private function run(array $argv): int
    {
        static $prlimit = null;
        if ($prlimit === null) {
            $prlimit = false;
            $prlimit = $this->exec(['/usr/bin/prlimit', '--version']) === 0;
        }
        if ($prlimit) {
            $argv = array_merge(['/usr/bin/prlimit', '--as=' . self::TOOL_MEM, '--cpu=' . self::TOOL_TIMEOUT, '--fsize=' . self::TOOL_FSIZE, '--core=0', '--'], $argv);
        }
        return $this->exec($argv);
    }

    private function exec(array $argv): int
    {
        $p = proc_open($argv, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($p)) return -1;
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $deadline = time() + self::TOOL_TIMEOUT;
        while (true) {
            $st = proc_get_status($p);
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            if (!$st['running']) break;
            if (time() > $deadline) { proc_terminate($p, 9); break; }
            usleep(20000);
        }
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($p);
        return isset($st['exitcode']) && $st['exitcode'] !== -1 ? (int)$st['exitcode'] : $code;
    }
}
