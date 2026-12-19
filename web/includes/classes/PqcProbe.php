<?php
/**
 * PqcProbe: does a vendor's server agree to a quantum-safe TLS key exchange?
 *
 * Sends a TLS 1.3 ClientHello to port 443 that offers the hybrid
 * post-quantum groups X25519MLKEM768 and SecP256r1MLKEM768 (ML-KEM, FIPS 203)
 * next to the classical X25519 / P-256, with a key share for X25519MLKEM768
 * only, then reads the server's first handshake message and closes:
 *   - ServerHello that takes the X25519MLKEM768 share, or a HelloRetryRequest
 *     asking for SecP256r1MLKEM768: quantum-safe ('pqc');
 *   - HelloRetryRequest asking for a classical group: 'classical';
 *   - an alert: 'refused' (no TLS 1.3 or none of the offered groups);
 *   - no connection or no answer: 'unreachable'.
 * No handshake is completed and nothing else is sent. The ML-KEM key in the
 * share is a well-formed public key with random coefficients (the server only
 * encapsulates to it); its secret is never needed.
 *
 * The host must resolve to a public address, which is the one connected to
 * (globally routable unicast only; resolved once). Pure PHP: the
 * image's OpenSSL predates ML-KEM, and no handshake library is needed to read
 * a ServerHello.
 */
class PqcProbe
{
    public const G_X25519MLKEM768 = 0x11EC;
    public const G_P256MLKEM768 = 0x11EB;
    public const G_MLKEM1024 = 0x0202;
    public const G_MLKEM768 = 0x0201;
    private const PQC_GROUPS = [self::G_X25519MLKEM768, self::G_P256MLKEM768, self::G_MLKEM768, self::G_MLKEM1024];
    private const GROUP_NAMES = [
        0x11EC => 'X25519MLKEM768', 0x11EB => 'SecP256r1MLKEM768', 0x0201 => 'MLKEM768', 0x0202 => 'MLKEM1024',
        0x001D => 'X25519', 0x0017 => 'secp256r1', 0x0018 => 'secp384r1', 0x0019 => 'secp521r1',
    ];
    /** SHA-256("HelloRetryRequest"): the random of a HelloRetryRequest. */
    private const HRR = 'cf21ad74e59a6111be1d8c021e65b891c2a211167abb8c5e079e09e2c8a8339c';

    /** Testing only (CLI): allow a loopback address and another port. */
    private static bool $allowLocal = false;
    private static int $port = 443;

    public static function testTarget(bool $allowLocal, int $port): void
    {
        if (PHP_SAPI !== 'cli') return;
        self::$allowLocal = $allowLocal;
        self::$port = $port;
    }

    /** A bare DNS host name (no scheme, port, path or address literal), lower case; '' if not one. */
    public static function cleanHost(string $h): string
    {
        $h = strtolower(trim($h));
        $h = rtrim($h, '.');
        if (strlen($h) > 253 || !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/', $h)) return '';
        return $h;
    }

    /**
     * Probe one host. Returns ['result' => pqc|classical|refused|unreachable,
     * 'group' => name of the group the server chose ('' if none),
     * 'ip' => the address probed, 'detail' => short reason].
     */
    public static function probe(string $host, float $timeout = 6.0): array
    {
        $out = ['result' => 'unreachable', 'group' => '', 'ip' => '', 'detail' => ''];
        $host = self::cleanHost($host);
        if ($host === '') { $out['detail'] = 'bad_host'; return $out; }
        $ip = self::publicIp($host);   // resolved once; both hellos go to this address
        if ($ip === null) { $out['detail'] = 'no_public_address'; return $out; }
        // One time budget for everything below (both hellos).
        $deadline = microtime(true) + 2 * $timeout;
        $r = self::exchange($host, $ip, $deadline, true) + ['ip' => $ip];
        // Some servers reject a hello whose only key share they do not know
        // instead of asking for another: a classical hello tells "no
        // quantum-safe group" apart from "no TLS 1.3".
        if ($r['result'] === 'refused' && microtime(true) < $deadline) {
            $c = self::exchange($host, $ip, $deadline, false);
            if (in_array($c['result'], ['classical', 'pqc'], true)) {
                return ['result' => 'classical', 'group' => $c['group'], 'ip' => $ip, 'detail' => 'pqc_hello_refused'];
            }
        }
        return $r;
    }

    private static function exchange(string $host, string $ip, float $deadline, bool $pqc): array
    {
        $out = ['result' => 'unreachable', 'group' => '', 'detail' => ''];
        $left = fn() => $deadline - microtime(true);
        if ($left() <= 0) { $out['detail'] = 'timeout'; return $out; }
        $errno = 0; $errstr = '';
        $s = @stream_socket_client('tcp://' . $ip . ':' . self::$port, $errno, $errstr, max(0.5, min(6.0, $left())), STREAM_CLIENT_CONNECT);
        if (!$s) { $out['detail'] = 'connect_failed'; return $out; }
        try {
            $hello = self::clientHello($host, $pqc);
            stream_set_timeout($s, 5);
            if (@fwrite($s, $hello) !== strlen($hello)) { $out['detail'] = 'write_failed'; return $out; }
            $buf = '';
            while (strlen($buf) < 16384 && ($rem = $left()) > 0) {
                // No single read may run past the deadline.
                stream_set_timeout($s, (int)floor($rem), (int)(($rem - floor($rem)) * 1e6));
                $chunk = @fread($s, 4096);
                if ($chunk === false || $chunk === '') {
                    $meta = stream_get_meta_data($s);
                    if ($meta['timed_out'] || $meta['eof']) break;
                    continue;
                }
                $buf .= $chunk;
                $r = self::parse($buf, $pqc);
                if ($r !== null) return $r;
            }
            $r = self::parse($buf, $pqc);
            if ($r !== null) return $r;
            $out['detail'] = $buf === '' ? 'no_answer' : 'not_tls';
            return $out;
        } finally {
            @fclose($s);
        }
    }

    /** A globally routable IPv4 unicast address (no private, shared, reserved, documentation or multicast range). */
    public static function isPublicAddress(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) return false;
        $n = ip2long($ip);
        // Multicast and 6to4 relay anycast are not covered by the global-range flag.
        return ($n & 0xF0000000) !== 0xE0000000 && ($n & 0xFFFFFF00) !== ip2long('192.88.99.0');
    }

    /** The first public address of the host (null if none, or any address is not public). */
    private static function publicIp(string $host): ?string
    {
        if (self::$allowLocal) return '127.0.0.1'; // CLI tests only
        $ips = @gethostbynamel($host);
        if (!$ips) return null;
        foreach ($ips as $ip) {
            // Every address must be public: a name that also points inside is refused.
            if (!self::isPublicAddress($ip)) return null;
        }
        return $ips[0];
    }

    /**
     * Read the server's first answer. Returns null while more bytes are
     * needed, else the result (without 'ip').
     */
    public static function parse(string $buf, bool $pqc = true): ?array
    {
        if (strlen($buf) < 5) return null;
        $type = ord($buf[0]);
        $len = (ord($buf[3]) << 8) | ord($buf[4]);
        if ($type === 0x15 && ord($buf[1]) === 0x03) {
            if (strlen($buf) < 7) return null;
            return ['result' => 'refused', 'group' => '', 'detail' => 'alert_' . ord($buf[6])];
        }
        if ($type !== 0x16 || ord($buf[1]) !== 0x03) return ['result' => 'unreachable', 'group' => '', 'detail' => 'not_tls'];
        // The ServerHello may span records; collect handshake bytes.
        $hs = ''; $p = 0;
        while ($p + 5 <= strlen($buf) && ord($buf[$p]) === 0x16) {
            $rl = (ord($buf[$p + 3]) << 8) | ord($buf[$p + 4]);
            if ($p + 5 + $rl > strlen($buf)) { $hs .= substr($buf, $p + 5); $p = strlen($buf); break; }
            $hs .= substr($buf, $p + 5, $rl);
            $p += 5 + $rl;
        }
        if (strlen($hs) < 4) return null;
        if (ord($hs[0]) !== 0x02) return ['result' => 'unreachable', 'group' => '', 'detail' => 'unexpected_message'];
        $mlen = (ord($hs[1]) << 16) | (ord($hs[2]) << 8) | ord($hs[3]);
        if ($mlen > 65536) return ['result' => 'unreachable', 'group' => '', 'detail' => 'not_tls'];
        if (strlen($hs) < 4 + $mlen) return null;
        $m = substr($hs, 4, $mlen);
        $o = 2;
        if (strlen($m) < $o + 32 + 1) return ['result' => 'unreachable', 'group' => '', 'detail' => 'short_hello'];
        $isHrr = bin2hex(substr($m, $o, 32)) === self::HRR;
        $o += 32;
        $o += 1 + ord($m[$o]);           // session id
        $o += 2 + 1;                     // cipher suite, compression
        if (strlen($m) < $o + 2) return ['result' => 'classical', 'group' => '', 'detail' => 'tls12'];
        $extEnd = min(strlen($m), $o + 2 + ((ord($m[$o]) << 8) | ord($m[$o + 1])));
        $o += 2;
        $group = null; $tls13 = false;
        while ($o + 4 <= $extEnd) {
            $et = (ord($m[$o]) << 8) | ord($m[$o + 1]);
            $el = (ord($m[$o + 2]) << 8) | ord($m[$o + 3]);
            $ev = substr($m, $o + 4, $el);
            if ($et === 0x002b && strlen($ev) >= 2 && ord($ev[0]) === 0x03 && ord($ev[1]) === 0x04) $tls13 = true;
            if ($et === 0x0033 && strlen($ev) >= 2) $group = (ord($ev[0]) << 8) | ord($ev[1]);
            $o += 4 + $el;
        }
        if (!$tls13) return ['result' => 'classical', 'group' => '', 'detail' => 'tls12'];
        if ($group === null) return ['result' => 'unreachable', 'group' => '', 'detail' => 'no_key_share'];
        // Only a group this client offered counts; anything else is not a real answer.
        $offered = $pqc ? [self::G_X25519MLKEM768, self::G_P256MLKEM768, 0x001D, 0x0017, 0x0018] : [0x001D, 0x0017, 0x0018];
        if (!in_array($group, $offered, true)) return ['result' => 'unreachable', 'group' => '', 'detail' => 'unexpected_group'];
        $name = self::GROUP_NAMES[$group];
        $isPqc = in_array($group, self::PQC_GROUPS, true);
        return ['result' => $isPqc ? 'pqc' : 'classical', 'group' => $name, 'detail' => $isHrr ? 'retry' : 'hello'];
    }

    /** A TLS 1.3 ClientHello for the host (see the class comment). */
    public static function clientHello(string $host, bool $pqc = true): string
    {
        $u16 = fn(int $n) => chr(($n >> 8) & 0xff) . chr($n & 0xff);
        $vec16 = fn(string $s) => $u16(strlen($s)) . $s;
        $ext = fn(int $t, string $body) => $u16($t) . $vec16($body);

        $sni = $ext(0x0000, $vec16("\x00" . $vec16($host)));
        if ($pqc) {
            $groups = $ext(0x000a, $vec16(implode('', array_map($u16, [self::G_X25519MLKEM768, self::G_P256MLKEM768, 0x001D, 0x0017, 0x0018]))));
            $share = self::mlkem768PublicKey() . random_bytes(32); // ML-KEM-768 key, then X25519
            $keyShare = $ext(0x0033, $vec16($u16(self::G_X25519MLKEM768) . $vec16($share)));
        } else {
            $groups = $ext(0x000a, $vec16(implode('', array_map($u16, [0x001D, 0x0017, 0x0018]))));
            $keyShare = $ext(0x0033, $vec16($u16(0x001D) . $vec16(random_bytes(32))));
        }
        $versions = $ext(0x002b, "\x02\x03\x04");
        $sigs = $ext(0x000d, $vec16(implode('', array_map($u16, [0x0403, 0x0503, 0x0603, 0x0804, 0x0805, 0x0806, 0x0807, 0x0808, 0x0401, 0x0501, 0x0601]))));
        $pskModes = $ext(0x002d, "\x01\x01");
        $exts = $sni . $groups . $keyShare . $versions . $sigs . $pskModes;

        $body = "\x03\x03" . random_bytes(32) . "\x20" . random_bytes(32)
              . $vec16($u16(0x1301) . $u16(0x1302) . $u16(0x1303)) . "\x01\x00" . $vec16($exts);
        $hs = "\x01" . chr((strlen($body) >> 16) & 0xff) . $u16(strlen($body)) . $body;
        return "\x16\x03\x01" . $vec16($hs);
    }

    /** A well-formed ML-KEM-768 encapsulation key: 768 coefficients below q = 3329, 12 bits each, then a 32-byte seed. */
    private static function mlkem768PublicKey(): string
    {
        $out = '';
        for ($i = 0; $i < 384; $i++) {
            $a = random_int(0, 3328);
            $b = random_int(0, 3328);
            $out .= chr($a & 0xff) . chr((($a >> 8) & 0x0f) | (($b & 0x0f) << 4)) . chr(($b >> 4) & 0xff);
        }
        return $out . random_bytes(32);
    }
}
