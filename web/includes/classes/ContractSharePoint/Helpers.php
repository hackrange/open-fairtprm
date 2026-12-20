<?php
// ContractSharePoint: Host allowlist, mock endpoints, parsing and validation helpers. A trait of ContractSharePoint:
// methods only; its constants and properties stay on the class.

trait ContractSharePointHelpers
{

    // -------------------------------------------------------------- helpers

    /**
     * Tests only: a mock Graph at http://127.0.0.1:<port>, named in a file
     * that root owns and nobody else can write (the web server cannot create
     * it). Never set in production.
     */
    private static function mockBase(): ?string
    {
        clearstatcache(true, self::MOCK_FILE);
        if (!@is_file(self::MOCK_FILE) || @fileowner(self::MOCK_FILE) !== 0 || (@fileperms(self::MOCK_FILE) & 0022)) return null;
        $u = trim((string)@file_get_contents(self::MOCK_FILE));
        return preg_match('#^http://127\.0\.0\.1:\d{2,5}$#', $u) ? $u : null;
    }

    private function loginBase(): string { return ($m = self::mockBase()) ? $m . '/login' : self::LOGIN; }
    private function graphBase(): string { return ($m = self::mockBase()) ? $m . '/graph/v1.0' : self::GRAPH; }

    public static function allowedHost(string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return false;
        $host = strtolower($p['host']);
        $scheme = strtolower($p['scheme'] ?? '');
        if ($m = self::mockBase()) {
            $mp = parse_url($m);
            return $scheme === 'http' && $host === $mp['host'] && (int)($p['port'] ?? 80) === (int)$mp['port'];
        }
        if ($scheme !== 'https' || (isset($p['port']) && (int)$p['port'] !== 443)) return false;
        return $host === 'login.microsoftonline.com' || $host === 'graph.microsoft.com'
            || (bool)preg_match('/^[a-z0-9-]+(-my)?\.sharepoint\.com$/', $host);
    }

    /** https://<tenant>.sharepoint.com[/sites/<name>|/teams/<name>] => host + path. */
    public static function parseSiteUrl(string $url): ?array
    {
        $p = parse_url($url);
        if (!is_array($p) || strtolower($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['port']) || isset($p['query']) || isset($p['fragment'])) return null;
        $host = strtolower($p['host']);
        if (!preg_match('/^[a-z0-9-]+\.sharepoint\.com$/', $host)) return null;
        $path = rtrim((string)($p['path'] ?? ''), '/');
        if ($path !== '' && !preg_match('#^/(sites|teams)/[A-Za-z0-9._-]{1,120}$#', $path)) return null;
        return ['host' => $host, 'path' => $path];
    }

    public static function isGuid(string $s): bool
    {
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s);
    }

    public static function validTenant(string $s): bool
    {
        return self::isGuid($s) || (bool)preg_match('/^(?=.{3,120}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', $s);
    }

    /** SHA-1 of the certificate's DER bytes (the "x5t" Entra ID matches), or null. */
    public static function certThumb(string $pem): ?string
    {
        $x = @openssl_x509_read($pem);
        if (!$x) return null;
        if (!openssl_x509_export($x, $out)) return null;
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $out), true);
        return $der ? sha1($der, true) : null;
    }

    /** A name SharePoint accepts: no " * : < > ? / \ | # % or control characters, no leading/trailing dots or spaces. */
    public static function cleanName(string $s, int $max): string
    {
        $s = preg_replace('/[\x00-\x1f"*:<>?\/\\\\|#%~&{}]+/u', '-', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        $s = trim(mb_substr($s, 0, $max), " .-");
        return $s === '' ? 'Contract' : $s;
    }

    /** Folder path (segments split on /), each cleaned; null when it is unusable. */
    public static function cleanFolder(string $f): ?string
    {
        if ($f === '') return '';
        if (mb_strlen($f) > 200) return null;
        $segs = [];
        foreach (explode('/', $f) as $seg) {
            $seg = trim($seg);
            if ($seg === '') continue;
            if ($seg === '.' || $seg === '..') return null;
            $segs[] = self::cleanName($seg, 80);
        }
        return count($segs) > 5 ? null : implode('/', $segs);
    }

    private static function encPath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private static function utc($iso): ?string
    {
        if (!is_string($iso) || $iso === '') return null;
        $t = strtotime($iso);
        return $t ? gmdate('Y-m-d H:i:s', $t) : null;
    }
}
