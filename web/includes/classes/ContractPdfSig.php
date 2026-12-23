<?php
/**
 * Check the digital signatures inside a PDF signed elsewhere (DocuSign,
 * Adobe Acrobat Sign, ...), so legal can tell a genuine executed copy from
 * a printout or an edited file.
 *
 * For every signature (a /ByteRange plus /Contents pair):
 *  - integrity: the CMS signature verifies over exactly the bytes it covers
 *    (any change to the signed bytes fails this);
 *  - coverage: whether bytes were added after the signature (an
 *    incremental update after signing: a change, or just a later signature).
 *    One kind of addition is not a change: the validation data (certificates
 *    and revocation answers, a /DSS entry) that signing services append for
 *    long-term validation. ContractPdfTail decides that, strictly;
 *  - certificate: who signed (subject, issuer, validity) and whether the
 *    chain reaches a public root in the system trust store, or Adobe's document
 *    signing root (Acrobat Sign), which public stores do not carry;
 *  - the signing time from the signature dictionary (/M) and its /Name, /Reason.
 * Also reads the "Docusign Envelope ID" printed on DocuSign pages.
 *
 * Verdict, from the last signature (the one that must cover the file) and all others:
 *   valid            every signature intact, the last covers the whole file, chain trusted
 *   valid_untrusted  as valid, but a certificate chain could not be confirmed
 *                    (not a public CA, or the certificate has since expired)
 *   modified         intact, but the file was changed after the last signature
 *                    (anything but validation data, see above)
 *   invalid          a signature does not match the bytes it covers (tampered)
 *   unsupported      a signature format this check cannot read
 *   none             no digital signature (a scanned or printed copy)
 *
 * Pure PHP + openssl; no network (no revocation or online checks).
 */
require_once __DIR__ . '/ContractPdfTail.php';

class ContractPdfSig
{
    const MAX_SIGS = 20;

    /** Extra trusted CA file, honored on the CLI only (the test suite's own CA). */
    public static ?string $testCaFile = null;

    /**
     * Adobe Root CA G2, valid to 2046-11-28, from Adobe's signed trust list. SHA-256 fingerprint:
     * 458E0E219698B18D2D4093D6336A12547953A54C05DD967C3A5A268B772D1B22
     * Used for signed PDFs only: it is not in the system store, so no web connection trusts it.
     */
    const ADOBE_ROOT = <<<'PEM'
-----BEGIN CERTIFICATE-----
MIIFpDCCA4ygAwIBAgIQXfEvX1enw+GwAtiTJwzd4TANBgkqhkiG9w0BAQsFADBs
MQswCQYDVQQGEwJVUzEjMCEGA1UEChMaQWRvYmUgU3lzdGVtcyBJbmNvcnBvcmF0
ZWQxHTAbBgNVBAsTFEFkb2JlIFRydXN0IFNlcnZpY2VzMRkwFwYDVQQDExBBZG9i
ZSBSb290IENBIEcyMB4XDTE2MTEyOTAwMDAwMFoXDTQ2MTEyODIzNTk1OVowbDEL
MAkGA1UEBhMCVVMxIzAhBgNVBAoTGkFkb2JlIFN5c3RlbXMgSW5jb3Jwb3JhdGVk
MR0wGwYDVQQLExRBZG9iZSBUcnVzdCBTZXJ2aWNlczEZMBcGA1UEAxMQQWRvYmUg
Um9vdCBDQSBHMjCCAiIwDQYJKoZIhvcNAQEBBQADggIPADCCAgoCggIBALbacmKb
7oN7MqJG44ojMpdXrC1zdFHLBv97MuaXDKzI59kgZ0hK900lgU8iXW9p2iwYQs/F
bJ0+cTRxUlKhthpbnRTNu42R5LGI+XAPbQznxqfr82ScT11BwF/mF4hATOsDy5Xv
sqXmjji9HCN5V8MicQTJcQ6zK9W9U52m7lLt3vK1T/eQKFL9UBd+JN032AoSGxOL
oxQ55qlJp8bVTBbBX220ZwrnGpl2Q59F7Mwc9KQSUG/6kJ/maqi7l5E//eUgj+CP
+WO82cW5XQmMp5aSZ6hg1dW2dBLDddEZe7/zl43eWp+S8DRByzQofDt+yAKkp7MJ
K5Vdhh4RnMGdAkkg1s7e2osxG090hIfqwV4pE5m7QT4ikNJmxxorvZNETfO+FxCJ
o72i7yMymZWHmKXObvluPvByzqVpuFPldywKvZgHIte730TZ2JZtnArX638/APjD
KH3hJRJNnx8KH2/WWNTek2IY8vuyMMrFukKMzDiglqfL2QGzyWpObMTazhvP/Z2M
MjtWVtMoZeGceUTfSq64HNwzFkZoz3rOPYu1ZYw493PEjqaY5fxIMtBd/kv2m5WS
FUUwBA2eJWKkx0u/cZ91ZAfxSwuGbaplDvr9NzIJXRdtiZRAI4fptFOVzSNvCQ9C
zK7QQRrbbLdFjsMP3VxSfsIJcrcMATSDLm6BAgMBAAGjQjBAMA4GA1UdDwEB/wQE
AwIBBjAPBgNVHRMBAf8EBTADAQH/MB0GA1UdDgQWBBSmHOFtVCRMqI9Icr9uqYzV
5Owx1DANBgkqhkiG9w0BAQsFAAOCAgEAlfp1Y79qJhM2l0QgpaXieeEB7wgURNlA
QRPQOjw24NlmnM4Kquzx9LSVoP1EPlTx+3ku0dGcTYhZiBsLTeOTjMT4j36j5jKT
WfWuuGwQboawtSftbmW7Bsy5x8ZEU7g70toZR2HVlXbaR46ChinHlNu79IXBtWZs
bdG+/btjGrVg6cQAs3U/GAFsoL4G1MkqV6shDvHQNjlzEBbkS0Idcvt+J3sqn/Om
JU8tAqzNx7e2RLUI2ZH4DT1QjVadgik5UVM9AAeTS1gTsIp3nCCid2aF0MpeIZp1
u25E8yQRxBYeVFoj1ZYtxwYfcz3X6A68gIb6ZBeRzPq+wt8bEpS8h47O6hJ5pyNB
bdqBDe6SVdwz7ZUtjGBEJM5oc68j+QNShnke23/duIeK0jopwpyCeEtFckyNjAoL
YsrGG3+MQQGVDqgYZ/W8Ow0AQz/Zt0RfcqQmfCdbxWbTusR8lpZf8reaPU2X5adp
YDpY8W+rVNULcsk/Sj+BZ8YpcrMk90BbXf2K7bbzQw2ODtzHphL6SQkt3Ja6oKLa
WRvQTsaK7K8w+WSilfCtt4u4AAxByxlwmt/KHeMfHZskty/rHLyk7kwgtRzXdvpA
7quYkGyLWtTtZoB5J1b7OYUraMDuqG1s39jMchHjda1GqOwsBWxDqC4HqtdY7TK2
ofZLvqTHvT4=
-----END CERTIFICATE-----
PEM;

    public static function inspect(string $pdf): array
    {
        $len = strlen($pdf);
        $sigs = [];
        if (preg_match_all('#/ByteRange\s*\[\s*(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*\]#', $pdf, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach (array_slice($m, 0, self::MAX_SIGS) as $hit) {
                $sigs[] = self::one($pdf, $len, (int)$hit[1][0], (int)$hit[2][0], (int)$hit[3][0], (int)$hit[4][0], (int)$hit[0][1]);
            }
        }
        // Signatures in file order of what they cover: the one covering the most bytes is the last.
        usort($sigs, fn($a, $b) => $a['covered_to'] <=> $b['covered_to']);
        $verdict = 'none';
        if ($sigs) {
            $last = end($sigs);
            // Bytes after the last signature that are only validation data do not count as a change.
            $covered = $last['covers_all'];
            if (!$covered && $last['integrity'] === 'ok' && ContractPdfTail::validationOnly($pdf, (int)$last['covered_to'])) {
                $covered = true;
                $sigs[array_key_last($sigs)]['validation_added'] = true;
            }
            if (array_filter($sigs, fn($s) => $s['integrity'] === 'unsupported')) $verdict = 'unsupported';
            if (array_filter($sigs, fn($s) => $s['integrity'] === 'fail')) $verdict = 'invalid';
            elseif ($verdict !== 'unsupported') {
                if (!$covered) $verdict = 'modified';
                else $verdict = array_filter($sigs, fn($s) => !$s['trusted'] && !$s['timestamp']) ? 'valid_untrusted' : 'valid';
            }
        }
        return ['verdict' => $verdict, 'signatures' => $sigs, 'envelope_id' => self::envelopeId($pdf)];
    }

    /** "Docusign Envelope ID: XXXXXXXX-..." printed on each page (text layer), if any. */
    public static function envelopeId(string $pdf): string
    {
        $dir = self::tmpDir();
        try {
            file_put_contents("$dir/in.pdf", $pdf);
            self::run(['/usr/bin/pdftotext', '-l', '3', '-enc', 'UTF-8', "$dir/in.pdf", "$dir/out.txt"]);
            $t = (string)@file_get_contents("$dir/out.txt");
        } finally {
            self::rm($dir);
        }
        return preg_match('/Docu\s*Sign\s+Envelope\s+ID:\s*([0-9A-F]{8}-?[0-9A-F]{4}-?[0-9A-F]{4}-?[0-9A-F]{4}-?[0-9A-F]{12})/i', $t, $mm)
            ? strtoupper($mm[1]) : '';
    }

    private static function one(string $pdf, int $len, int $a, int $b, int $c, int $d, int $at): array
    {
        $out = ['integrity' => 'fail', 'covers_all' => false, 'covered_to' => $c + $d, 'trusted' => false, 'timestamp' => false,
                'subject' => '', 'organization' => '', 'issuer' => '', 'valid_from' => '', 'valid_to' => '', 'cert_expired' => false,
                'signed_at' => '', 'name' => '', 'reason' => '', 'subfilter' => ''];
        // The signature dictionary around this /ByteRange.
        $dict = substr($pdf, max(0, $at - 3000), 6000);
        if (preg_match('#/SubFilter\s*/([A-Za-z0-9.\#_-]+)#', $dict, $mm)) $out['subfilter'] = $mm[1];
        if (preg_match('#/M\s*\(D:(\d{4})(\d{2})(\d{2})(\d{2})?(\d{2})?(\d{2})?([Z+\-][^)]*)?\)#', $dict, $mm)) {
            $out['signed_at'] = sprintf('%s-%s-%s %s:%s:%s %s', $mm[1], $mm[2], $mm[3], $mm[4] ?: '00', $mm[5] ?: '00', $mm[6] ?: '00',
                                        trim(str_replace("'", '', $mm[7] ?? '')));
        }
        foreach (['Name' => 'name', 'Reason' => 'reason'] as $k => $f) {
            if (preg_match('#/' . $k . '\s*\(((?:[^()\\\\]|\\\\.){0,200})\)#s', $dict, $mm)) $out[$f] = self::pdfText($mm[1]);
        }
        $out['timestamp'] = $out['subfilter'] === 'ETSI.RFC3161';
        // A well-formed range: starts at 0, the gap holds exactly <hex>, nothing past the end.
        if ($a !== 0 || $b < 1 || $c <= $b || $c + $d > $len || $d < 0) return $out;
        $gap = substr($pdf, $b, $c - $b);
        if (!preg_match('/^<([0-9A-Fa-f\s]*)>$/', $gap, $hx)) return $out;
        $der = self::trimDer((string)hex2bin(preg_replace('/\s+/', '', $hx[1]) . (strlen(preg_replace('/\s+/', '', $hx[1])) % 2 ? '0' : '')));
        $out['covers_all'] = $c + $d === $len || trim(substr($pdf, $c + $d)) === '';
        if ($der === '') return $out;
        if (!in_array($out['subfilter'], ['adbe.pkcs7.detached', 'ETSI.CAdES.detached', 'ETSI.RFC3161', ''], true)) {
            $out['integrity'] = 'unsupported';
            return $out;
        }
        $dir = self::tmpDir();
        try {
            file_put_contents("$dir/data", substr($pdf, 0, $b) . substr($pdf, $c, $d));
            file_put_contents("$dir/sig", $der);
            // 1. Integrity only: the signature over these bytes, whatever the certificate.
            $ok = @openssl_cms_verify("$dir/data", OPENSSL_CMS_BINARY | OPENSSL_CMS_DETACHED | OPENSSL_CMS_NOVERIFY, "$dir/signer.pem",
                                      [], null, null, null, "$dir/sig", OPENSSL_ENCODING_DER);
            if ($out['timestamp'] && $ok !== true) {
                // A document timestamp: the token's imprint is the SHA-256 of the covered bytes.
                $ok = self::tokenCovers($dir, hash('sha256', substr($pdf, 0, $b) . substr($pdf, $c, $d), true));
            }
            while (openssl_error_string() !== false) {}
            $out['integrity'] = $ok === true ? 'ok' : 'fail';
            $pem = (string)@file_get_contents("$dir/signer.pem");
            if ($pem !== '' && preg_match('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', $pem, $cm)) {
                $x = openssl_x509_parse($cm[0]);
                if (is_array($x)) {
                    $out['subject'] = (string)($x['subject']['CN'] ?? '');
                    $out['organization'] = (string)(is_array($x['subject']['O'] ?? null) ? implode(', ', $x['subject']['O']) : ($x['subject']['O'] ?? ''));
                    $iss = $x['issuer'] ?? [];
                    $out['issuer'] = trim((string)($iss['CN'] ?? '') . (isset($iss['O']) ? ' (' . (is_array($iss['O']) ? implode(', ', $iss['O']) : $iss['O']) . ')' : ''));
                    $out['valid_from'] = gmdate('Y-m-d', (int)($x['validFrom_time_t'] ?? 0));
                    $out['valid_to'] = gmdate('Y-m-d', (int)($x['validTo_time_t'] ?? 0));
                    $out['cert_expired'] = (int)($x['validTo_time_t'] ?? 0) < time();
                }
                // 2. Chain: the certificates in the signature lead to a root in the system
                //    trust store. A certificate that has expired since signing (DocuSign's
                //    are short-lived) is checked with the dates ignored.
                file_put_contents("$dir/chain.pem", implode("\n", self::embedded($der)) ?: $pem);
                file_put_contents("$dir/leaf.pem", $cm[0]);
                $out['trusted'] = self::chain($dir, $out['cert_expired']) || self::adobeChain($dir, $out['cert_expired']);
            }
            while (openssl_error_string() !== false) {}
        } finally {
            self::rm($dir);
        }
        return $out;
    }

    /**
     * Every certificate the signature carries. The verify call above writes out the signer's only, and without the
     * intermediate ones no chain reaches its root. They only help build the path: trust comes from the system store.
     */
    private static function embedded(string $der): array
    {
        $certs = [];
        $ok = @openssl_pkcs7_read("-----BEGIN PKCS7-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PKCS7-----\n", $certs);
        while (openssl_error_string() !== false) {}
        return $ok && is_array($certs) ? array_slice(array_values(array_filter($certs, 'is_string')), 0, 20) : [];
    }

    /** openssl verify (a separate process: the web server's open_basedir keeps PHP out of /etc/ssl). */
    private static function chain(string $dir, bool $ignoreTime): bool
    {
        $argv = ['/usr/bin/openssl', 'verify', '-purpose', 'any'];
        if ($ignoreTime) $argv[] = '-no_check_time';
        if (PHP_SAPI === 'cli' && self::$testCaFile) {
            copy(self::$testCaFile, "$dir/testca.pem");
            array_push($argv, '-CApath', '/etc/ssl/certs', '-CAfile', "$dir/testca.pem");
        } else {
            array_push($argv, '-CAfile', '/etc/ssl/certs/ca-certificates.crt');
        }
        array_push($argv, '-untrusted', "$dir/chain.pem", "$dir/leaf.pem");
        return self::run($argv) === 0;
    }

    /**
     * Whether the chain ends at Adobe's root. Adobe's "Product Services" branch under the same root unlocks features of
     * a PDF form and signs no document, so Adobe's trust list does not trust it: such a certificate never counts here.
     */
    private static function adobeChain(string $dir, bool $ignoreTime): bool
    {
        $service = function (string $pem): bool {
            $x = openssl_x509_parse($pem);
            return !is_array($x) || stripos(json_encode([$x['subject'] ?? '', $x['issuer'] ?? '']) ?: 'Product Services', 'Product Services') !== false;
        };
        if ($service((string)file_get_contents("$dir/leaf.pem"))) return false;
        preg_match_all('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', (string)file_get_contents("$dir/chain.pem"), $m);
        $rest = array_filter($m[0], fn($c) => !$service($c));
        if (!$rest) return false;
        file_put_contents("$dir/adobe.pem", self::ADOBE_ROOT . "\n");
        file_put_contents("$dir/adobe_chain.pem", implode("\n", $rest) . "\n");
        // Only this root: the default stores are switched off, so the answer is about Adobe's root alone.
        $argv = ['/usr/bin/openssl', 'verify', '-purpose', 'any', '-no-CApath', '-no-CAstore', '-CAfile', "$dir/adobe.pem"];
        if ($ignoreTime) $argv[] = '-no_check_time';
        return self::run(array_merge($argv, ['-untrusted', "$dir/adobe_chain.pem", "$dir/leaf.pem"])) === 0;
    }

    /** Run a tool under prlimit with a 30 s limit; its exit code (-1 if it could not start). */
    private static function run(array $argv): int
    {
        static $prlimit = null;
        $exec = function (array $a): int {
            $p = @proc_open($a, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($p)) return -1;
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $deadline = time() + 30;
            while (true) {
                $st = proc_get_status($p);
                stream_get_contents($pipes[1]); stream_get_contents($pipes[2]);
                if (!$st['running']) break;
                if (time() > $deadline) { proc_terminate($p, 9); break; }
                usleep(20000);
            }
            fclose($pipes[1]); fclose($pipes[2]);
            $code = proc_close($p);
            return isset($st['exitcode']) && $st['exitcode'] !== -1 ? (int)$st['exitcode'] : $code;
        };
        if ($prlimit === null) $prlimit = $exec(['/usr/bin/prlimit', '--version']) === 0;
        if ($prlimit) $argv = array_merge(['/usr/bin/prlimit', '--as=1073741824', '--cpu=30', '--fsize=67108864', '--core=0', '--'], $argv);
        return $exec($argv);
    }

    /** RFC 3161 document timestamp: the token verifies and its imprint is $digest. */
    private static function tokenCovers(string $dir, string $digest): bool
    {
        $ok = @openssl_cms_verify("$dir/sig", OPENSSL_CMS_BINARY | OPENSSL_CMS_NOVERIFY, "$dir/signer.pem", [], null, "$dir/tst", null, null, OPENSSL_ENCODING_DER);
        $tst = $ok === true ? (string)@file_get_contents("$dir/tst") : '';
        // messageImprint is SEQUENCE { AlgorithmIdentifier, OCTET STRING digest }: find the 32-byte digest.
        return $tst !== '' && strpos($tst, "\x04\x20" . $digest) !== false;
    }

    /** The DER object without the zero padding of the /Contents placeholder. */
    private static function trimDer(string $s): string
    {
        if (strlen($s) < 4 || ord($s[0]) !== 0x30) return '';
        $l = ord($s[1]);
        if ($l < 0x80) return substr($s, 0, 2 + $l);
        $k = $l & 0x7f;
        if ($k < 1 || $k > 4 || strlen($s) < 2 + $k) return '';
        $n = 0;
        for ($i = 0; $i < $k; $i++) $n = ($n << 8) | ord($s[2 + $i]);
        return 2 + $k + $n <= strlen($s) ? substr($s, 0, 2 + $k + $n) : '';
    }

    /** A PDF literal string as plain text (escapes, UTF-16BE with BOM). */
    private static function pdfText(string $s): string
    {
        $s = preg_replace_callback('/\\\\([nrtbf()\\\\]|[0-7]{1,3})/', function ($m) {
            $map = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0c", '(' => '(', ')' => ')', '\\' => '\\'];
            return $map[$m[1]] ?? chr(octdec($m[1]) & 0xff);
        }, $s);
        if (strncmp($s, "\xFE\xFF", 2) === 0) $s = (string)@mb_convert_encoding(substr($s, 2), 'UTF-8', 'UTF-16BE');
        $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)@mb_convert_encoding($s, 'UTF-8', 'UTF-8'));
        return mb_substr(trim((string)$s), 0, 200);
    }

    private static function tmpDir(): string
    {
        $d = sys_get_temp_dir() . '/cps_' . bin2hex(random_bytes(8));
        if (!@mkdir($d, 0700)) throw new RuntimeException('contracts.err_generic');
        return $d;
    }

    private static function rm(string $d): void
    {
        foreach (glob($d . '/*') ?: [] as $f) @unlink($f);
        @rmdir($d);
    }
}
