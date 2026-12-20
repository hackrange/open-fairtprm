<?php
/**
 * OutboundGuard: one address check for every server-side request to a host we do not control.
 *
 * It works on parsed addresses, never on address text, so every spelling of an address gets the same answer:
 * IPv4-mapped (::ffff:a.b.c.d), NAT64 (64:ff9b::/96) and 6to4 (2002::/16) forms are judged by the IPv4 address
 * inside them, and integer / octal / hex host forms (2130706433, 0177.0.0.1, 0x7f.1) are refused outright.
 *
 * Two policies:
 *  - publicTarget(): the host must resolve, and only to globally routable addresses. The checked addresses come
 *    back with a CURLOPT_RESOLVE pin so the connection goes to what was checked (no DNS rebinding window).
 *  - isConfigUrlSafe(): for admin-configured integration URLs. Private LAN addresses stay allowed (on-prem AI
 *    gateways and local services are valid targets); loopback, link-local / cloud metadata and the unspecified
 *    address are refused.
 */
final class OutboundGuard
{
    /** Tests only: callable(string $host): string[] used in place of DNS. Never set by the web app. */
    public static $resolver = null;

    /** IPv4 blocks that are not globally routable, as [network, prefix length]. */
    private const V4_NON_GLOBAL = [
        ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8], ['169.254.0.0', 16],
        ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.0.2.0', 24], ['192.88.99.0', 24], ['192.168.0.0', 16],
        ['198.18.0.0', 15], ['198.51.100.0', 24], ['203.0.113.0', 24], ['224.0.0.0', 4], ['240.0.0.0', 4],
    ];

    /** IPv6 blocks that are not globally routable (embedded-IPv4 forms are handled before this list). */
    private const V6_NON_GLOBAL = [
        ['::', 96], ['64:ff9b:1::', 48], ['100::', 64], ['2001::', 23], ['2001:db8::', 32], ['2002::', 16],
        ['fc00::', 7], ['fe80::', 10], ['fec0::', 10], ['ff00::', 8],
    ];

    /** Loopback, link-local (cloud metadata lives there) and "this host": never a valid integration target. */
    private const V4_LOCAL = [['0.0.0.0', 8], ['127.0.0.0', 8], ['169.254.0.0', 16]];
    private const V6_LOCAL = [['::', 127], ['fe80::', 10]];

    private static function inBlocks(string $bin, array $blocks): bool
    {
        foreach ($blocks as [$net, $bits]) {
            $n = inet_pton($net);
            if (strlen($n) !== strlen($bin)) continue;
            $bytes = intdiv($bits, 8);
            $rest = $bits % 8;
            if (strncmp($bin, $n, $bytes) !== 0) continue;
            if ($rest === 0) return true;
            $mask = (0xff << (8 - $rest)) & 0xff;
            if ((ord($bin[$bytes]) & $mask) === (ord($n[$bytes]) & $mask)) return true;
        }
        return false;
    }

    /**
     * The IPv4 address carried inside an IPv6 address (4 packed bytes), or null when there is none.
     * $kind receives 'mapped', 'compat', 'nat64' or '6to4'.
     */
    private static function embeddedV4(string $bin, ?string &$kind = null): ?string
    {
        $kind = null;
        if (strlen($bin) !== 16) return null;
        if (strncmp($bin, str_repeat("\0", 10) . "\xff\xff", 12) === 0) { $kind = 'mapped'; return substr($bin, 12); }
        if (strncmp($bin, str_repeat("\0", 12), 12) === 0)              { $kind = 'compat'; return substr($bin, 12); }
        if (strncmp($bin, "\x00\x64\xff\x9b" . str_repeat("\0", 8), 12) === 0) { $kind = 'nat64'; return substr($bin, 12); }
        if (strncmp($bin, "\x20\x02", 2) === 0)                         { $kind = '6to4'; return substr($bin, 2, 4); }
        return null;
    }

    /** Canonical text of an address, or null when it is not one. IPv4-mapped IPv6 becomes plain IPv4. */
    public static function normalizeIp(string $ip): ?string
    {
        $bin = @inet_pton($ip);
        if ($bin === false) return null;
        $v4 = self::embeddedV4($bin, $kind);
        if ($kind === 'mapped') $bin = $v4;
        $text = inet_ntop($bin);
        return $text === false ? null : $text;
    }

    /** True only for an address that is globally routable, whatever its spelling. */
    public static function isGlobalIp(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) return false;
        if (strlen($bin) === 16) {
            $v4 = self::embeddedV4($bin, $kind);
            if ($kind === 'mapped' || $kind === 'nat64') {
                $bin = $v4;                    // judged by the IPv4 address it reaches
            } elseif ($kind !== null) {
                return false;                  // ::/96 (holds :: and ::1) and 6to4 are never valid targets
            } else {
                if (self::inBlocks($bin, self::V6_NON_GLOBAL)) return false;
                return self::filterGlobal(inet_ntop($bin));
            }
        }
        if (self::inBlocks($bin, self::V4_NON_GLOBAL)) return false;
        return self::filterGlobal(inet_ntop($bin));
    }

    /** PHP's own range flags as a second opinion (FILTER_FLAG_GLOBAL_RANGE exists from PHP 8.2). */
    private static function filterGlobal(string $ip): bool
    {
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (defined('FILTER_FLAG_GLOBAL_RANGE')) $flags |= FILTER_FLAG_GLOBAL_RANGE;
        return filter_var($ip, FILTER_VALIDATE_IP, $flags) !== false;
    }

    /** True for loopback, link-local / metadata and unspecified addresses, including IPv6 forms that carry one. */
    public static function isLocalIp(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) return true;       // not an address: treat as unsafe
        if (strlen($bin) === 16) {
            if (self::inBlocks($bin, self::V6_LOCAL)) return true;
            $v4 = self::embeddedV4($bin);
            if ($v4 === null) return false;
            $bin = $v4;
        }
        return self::inBlocks($bin, self::V4_LOCAL);
    }

    /**
     * Addresses of a URL host: the literal itself, or every A and AAAA answer for a name (IPv4 first).
     * Returns null for a host form that must never be used (integer, octal, hex or short IPv4 spellings, a bad
     * IPv6 literal, a zone id, characters outside a host name) and [] for a name that does not resolve.
     */
    public static function hostAddresses(string $host): ?array
    {
        $host = strtolower($host);
        if (strlen($host) > 2 && $host[0] === '[' && substr($host, -1) === ']') $host = substr($host, 1, -1);
        if ($host === '') return null;
        if (filter_var($host, FILTER_VALIDATE_IP)) return [self::normalizeIp($host)];
        if (!preg_match('/^[a-z0-9._-]+$/', $host)) return null;
        $name = rtrim($host, '.');
        if ($name === '') return null;
        // A host whose last label is a number is an IPv4 address to URL parsers and to curl. Only the plain
        // dotted form passed the test above, so anything left here is an alternate spelling.
        $labels = explode('.', $name);
        if (preg_match('/^(0x[0-9a-f]*|[0-9]+)$/', end($labels))) return null;

        if (is_callable(self::$resolver)) {
            $found = (array)call_user_func(self::$resolver, $name);
        } else {
            $found = (array)(@gethostbynamel($name) ?: []);
            foreach ((array)(@dns_get_record($name, DNS_A | DNS_AAAA) ?: []) as $r) {
                if (!empty($r['ip']))   $found[] = $r['ip'];
                if (!empty($r['ipv6'])) $found[] = $r['ipv6'];
            }
        }
        $ips = [];
        foreach ($found as $ip) {
            $n = is_string($ip) ? self::normalizeIp($ip) : null;
            if ($n === null) return null;      // a resolver answer that is not an address: do not guess
            $ips[$n] = true;
        }
        $ips = array_keys($ips);
        usort($ips, fn($a, $b) => (int)str_contains($a, ':') <=> (int)str_contains($b, ':'));
        return $ips;
    }

    /**
     * Check a URL for a fetch from the public Internet. Returns null when it must not be fetched, else
     * ['scheme','host','port','ips' => every checked address,'ip' => the first,'resolve' => CURLOPT_RESOLVE list].
     * http and https only, no credentials in the URL, and EVERY address of the host must be globally routable:
     * a name that answers with one public and one internal address is refused.
     */
    public static function publicTarget(string $url): ?array
    {
        $t = self::parse($url);
        if ($t === null) return null;
        $ips = self::hostAddresses($t['host']);
        if (!$ips) return null;
        foreach ($ips as $ip) {
            if (!self::isGlobalIp($ip)) return null;
        }
        return $t + ['ips' => $ips, 'ip' => $ips[0], 'resolve' => self::pin($t['host'], $t['port'], $ips)];
    }

    /** Scheme, bare host and port of an http(s) URL, or null when the URL is not one we fetch. */
    public static function parse(string $url): ?array
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return null;
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return null;
        $scheme = strtolower($p['scheme'] ?? '');
        if ($scheme !== 'http' && $scheme !== 'https') return null;
        $port = (int)($p['port'] ?? ($scheme === 'https' ? 443 : 80));
        if ($port < 1 || $port > 65535) return null;
        return ['scheme' => $scheme, 'host' => strtolower(trim($p['host'], '[]')), 'port' => $port];
    }

    /**
     * CURLOPT_RESOLVE entries ("host:port:addr[,addr]") that send a request for $host to the checked addresses.
     * A literal IP host needs none: curl does no lookup for it.
     */
    public static function pin(string $host, int $port, array $ips): array
    {
        $host = strtolower(trim($host, '[]'));
        if (!$ips || filter_var($host, FILTER_VALIDATE_IP)) return [];
        $list = implode(',', array_map(fn($ip) => str_contains($ip, ':') ? '[' . $ip . ']' : $ip, $ips));
        $name = rtrim($host, '.');
        // Both spellings, so the pin holds whether or not curl keeps a trailing dot for its lookup.
        return [$name . ':' . $port . ':' . $list, $name . '.:' . $port . ':' . $list];
    }

    /**
     * curl options for a request to a checked target: the pin, http/https only, and a check of the address
     * actually connected to. Add them to the request's own options.
     */
    public static function curlOptions(array $target): array
    {
        $opts = [
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ];
        if (!empty($target['resolve'])) $opts[CURLOPT_RESOLVE] = $target['resolve'];
        return $opts + self::connectCheckOptions();
    }

    /**
     * curl options that abort a transfer when the connection, on the first request or on any redirect hop, went
     * to an address that is not globally routable. For requests where curl itself follows redirects.
     * $available tells the caller whether this build can do it (PHP 8.4+ with curl 7.80+).
     */
    public static function connectCheckOptions(?bool &$available = null): array
    {
        // Through an egress proxy the connection is to the proxy, so its address says nothing about the target.
        $available = defined('CURLOPT_PREREQFUNCTION') && !self::proxyInUse();
        if (!$available) return [];
        return [CURLOPT_PREREQFUNCTION => [self::class, 'connectCheck']];
    }

    /** True when curl would send requests through a proxy named in the environment. */
    public static function proxyInUse(): bool
    {
        foreach (['http_proxy', 'https_proxy', 'HTTPS_PROXY', 'all_proxy', 'ALL_PROXY'] as $name) {
            if ((string)getenv($name) !== '') return true;
        }
        return false;
    }

    /** CURLOPT_PREREQFUNCTION callback: runs once the connection is up, before the request is sent. */
    public static function connectCheck($ch, string $remoteIp, string $localIp = '', int $remotePort = 0, int $localPort = 0): int
    {
        return self::isGlobalIp($remoteIp) ? CURL_PREREQFUNC_OK : CURL_PREREQFUNC_ABORT;
    }

    /**
     * Admin-configured integration URL (AI gateway, Grip, search): true when it may be saved. Empty is allowed
     * (clearing the setting). Private LAN hosts and names that do not resolve from here stay allowed; loopback,
     * link-local / cloud metadata and unspecified addresses are refused in every spelling.
     */
    public static function isConfigUrlSafe(string $url): bool
    {
        $url = trim($url);
        if ($url === '') return true;
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) return false;
        $ips = self::hostAddresses((string)$host);
        if ($ips === null) return false;
        foreach ($ips as $ip) {
            if (self::isLocalIp($ip)) return false;
        }
        return true;
    }
}
