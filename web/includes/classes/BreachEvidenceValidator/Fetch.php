<?php
// BreachEvidenceValidator: Incident wording, and fetching article text safely (public addresses only, pinned resolve,
// time limits). A trait of BreachEvidenceValidator: methods only; its constants and properties stay on the class.

require_once __DIR__ . '/../OutboundGuard.php';

trait BreachEvidenceValidatorFetch
{
    private function incidentLanguagePresent(string $text): bool {
        $hay = strtolower($text);
        foreach (self::INCIDENT_TERMS as $term) {
            if (strpos($hay, $term) !== false) return true;
        }
        return false;
    }

    // =========================================================================
    // LAYER 2 - CORROBORATION FETCH (SSRF-guarded)
    // =========================================================================

    /**
     * Resolve the host of a URL and confirm every address is globally routable.
     * Private, loopback, link-local, shared (100.64/10) and reserved ranges are
     * refused so a cited URL can never be used to reach internal infrastructure.
     * Returns the checked target with its CURLOPT_RESOLVE pin, or null when the
     * host must not be contacted.
     */
    private function publicTarget(string $url): ?array {
        return OutboundGuard::publicTarget($url);
    }

    /**
     * Fetch a cited page and return its visible text, or null if it could not
     * be retrieved. Redirects are followed manually so every hop is
     * re-validated, and the resolved address is pinned via CURLOPT_RESOLVE to
     * close the DNS-rebinding window between check and connect.
     */
    public function fetchPageText(string $url, int $maxRedirects = 3): ?string {
        if (array_key_exists($url, $this->fetchCache)) {
            return $this->fetchCache[$url];
        }

        $body = $this->fetchPageBody($url, $maxRedirects);
        if ($body === null || trim($body) === '') {
            $this->fetchCache[$url] = null;
            return null;
        }
        $text = self::htmlToText($body);

        // A near-empty body means a JS-rendered page or a bot wall: treat it as
        // "could not check", never as "entity absent".
        $this->fetchCache[$url] = (strlen($text) < 400) ? null : $text;
        return $this->fetchCache[$url];
    }

    /** Visible text of an HTML body: script/style dropped, tags stripped, entities decoded, whitespace collapsed. */
    public static function htmlToText(string $body): string {
        // Drop script/style bodies before stripping tags so JS string literals
        // can't supply a bogus entity match.
        $text = preg_replace('~<(script|style|noscript)\b[^>]*>.*?</\1>~is', ' ', $body);
        $text = strip_tags((string)$text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim((string)$text);
    }

    /** Collect the answer in $raw and stop past $max bytes, counted unpacked: a small compressed page can be huge. */
    private static function capBody(\CurlHandle $ch, int $max, string &$raw): void {
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, static function ($ch, string $chunk) use (&$raw, $max): int {
            if (strlen($raw) + strlen($chunk) > $max) return 0;
            $raw .= $chunk;
            return strlen($chunk);
        });
    }

    /**
     * Raw body of a page (HTML as served), or null. Same SSRF guards as
     * fetchPageText(): public addresses only, pinned IP, every redirect hop
     * re-validated, http/https only, 1 MB cap. $finalUrl receives the URL the
     * body was actually served from (after redirects) so relative links can be
     * resolved against it.
     */
    public function fetchPageBody(string $url, int $maxRedirects = 3, ?string &$finalUrl = null): ?string {
        $current = $url;
        $body    = null;
        $finalUrl = null;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $parts = parse_url($current);
            if (!$parts || empty($parts['host'])) break;

            $scheme = strtolower($parts['scheme'] ?? '');
            if ($scheme !== 'http' && $scheme !== 'https') break;

            $host = $parts['host'];
            $target = $this->publicTarget($current);
            if ($target === null) {
                error_log("BreachEvidenceValidator: refusing to fetch {$current} - host does not resolve to a public address");
                break;
            }

            $ch = curl_init($current);
            curl_setopt_array($ch, OutboundGuard::curlOptions($target) + [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HEADER         => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_CONNECTTIMEOUT => 7,
                CURLOPT_USERAGENT      => $this->userAgent,
                CURLOPT_HTTP_VERSION   => $this->forceHttp11 ? CURL_HTTP_VERSION_1_1 : CURL_HTTP_VERSION_NONE,
                CURLOPT_ENCODING       => '',
                CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: en-US,en;q=0.8'],
                // Cap the download so a huge or hostile response can't exhaust memory.
                CURLOPT_BUFFERSIZE     => 16384,
                CURLOPT_NOPROGRESS     => false,
                CURLOPT_PROGRESSFUNCTION => function ($res, $dlTotal, $dlNow) {
                    return ($dlNow > $this->maxBytes) ? 1 : 0; // abort past the limit
                },
            ]);

            $raw       = '';
            self::capBody($ch, $this->maxBytes, $raw);
            $done      = curl_exec($ch);
            $code      = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $headerLen = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $err       = curl_error($ch);
            // No curl_close(): deprecated as a no-op since PHP 8.0, and it
            // raises a deprecation notice on the 8.5 runtime this image ships.
            unset($ch);

            if ($done === false || $err !== '') {
                error_log("BreachEvidenceValidator: fetch failed for {$current}: {$err}");
                break;
            }

            $headers = substr((string)$raw, 0, $headerLen);
            $payload = substr((string)$raw, $headerLen);

            if ($code >= 300 && $code < 400) {
                if (preg_match('/^location:\s*(.+)$/mi', $headers, $m)) {
                    $next = trim($m[1]);
                    // Resolve a relative redirect against the current URL.
                    if (!preg_match('~^https?://~i', $next)) {
                        $base = $scheme . '://' . $host . (isset($parts['port']) ? ':' . $parts['port'] : '');
                        $next = (strpos($next, '/') === 0) ? $base . $next : $base . '/' . ltrim($next, '/');
                    }
                    $current = $next;
                    continue;
                }
                break;
            }

            if ($code !== 200) {
                error_log("BreachEvidenceValidator: fetch for {$current} returned HTTP {$code}");
                break;
            }

            $body = $payload;
            $finalUrl = $current;
            break;
        }

        return $body;
    }
}
