<?php
// ContractSeal: Attaching files, the timestamp, the signature dictionary, CMS and DER, and the TSA token. A trait of
// ContractSeal: methods only; its constants and properties stay on the class.

trait ContractSealSignature
{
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
}
