<?php
// BreachEvidenceValidator: Classifying the source and checking its structure (roundups, registrable domain). A trait of
// BreachEvidenceValidator: methods only; its constants and properties stay on the class.

trait BreachEvidenceValidatorSources
{
    /**
     * Classify a single cited URL.
     *
     * @return array{class:string, host:string, reason:string}
     */
    public function classifySource(string $url): array {
        $url = trim($url);
        if ($url === '') {
            return ['class' => self::SRC_INVALID, 'host' => '', 'reason' => 'empty URL'];
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            return ['class' => self::SRC_INVALID, 'host' => '', 'reason' => 'unparseable URL'];
        }
        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme !== 'http' && $scheme !== 'https') {
            return ['class' => self::SRC_INVALID, 'host' => '', 'reason' => 'non-HTTP scheme'];
        }

        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '/';

        foreach (self::ROUNDUP_PATTERNS as $re) {
            if (preg_match($re, $path)) {
                return ['class' => self::SRC_ROUNDUP, 'host' => $host, 'reason' => 'rolling breach roundup / listicle'];
            }
        }

        foreach (self::INDEX_PATTERNS as $re) {
            if (preg_match($re, $path)) {
                return ['class' => self::SRC_INDEX, 'host' => $host, 'reason' => 'site homepage or section index'];
            }
        }

        // A real article URL carries a slug. Require either two path segments
        // or one segment that reads like a headline slug, otherwise the link is
        // too coarse to be about one incident. "/mercor-cyberattack" qualifies;
        // "/cve" and "/news" do not.
        $segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
        $slugish  = false;
        foreach ($segments as $seg) {
            if ((substr_count($seg, '-') >= 1 && strlen($seg) >= 10) || strlen($seg) >= 20) { $slugish = true; break; }
        }
        if (count($segments) < 2 && !$slugish) {
            return ['class' => self::SRC_INDEX, 'host' => $host, 'reason' => 'no incident-specific path'];
        }

        return ['class' => self::SRC_ARTICLE, 'host' => $host, 'reason' => ''];
    }

    /**
     * Reduce a host to its registrable domain so news.example.com and
     * www.example.com count as one source, not two.
     */
    public function registrableDomain(string $host): string {
        $host = strtolower(trim($host, '.'));
        $parts = explode('.', $host);
        $n = count($parts);
        if ($n <= 2) return $host;

        // Handle the common two-label public suffixes we actually see in
        // security reporting (co.uk, com.au, co.in, ...). A full PSL is
        // overkill here - misgrouping only ever makes the check stricter.
        $twoLabelSuffixes = ['co.uk', 'org.uk', 'ac.uk', 'gov.uk', 'com.au', 'net.au', 'org.au',
                             'co.nz', 'co.in', 'co.za', 'com.br', 'com.mx', 'co.jp', 'or.jp'];
        $lastTwo = $parts[$n - 2] . '.' . $parts[$n - 1];
        if (in_array($lastTwo, $twoLabelSuffixes, true) && $n >= 3) {
            return $parts[$n - 3] . '.' . $lastTwo;
        }
        return $lastTwo;
    }

    /**
     * Structural pass over an alert's cited sources.
     *
     * @return array{ok:bool, articles:array<int,string>, roundups:int, indexes:int, reason:string}
     */
    public function checkSourceStructure(array $sourceUrls): array {
        $articles = [];
        $domains  = [];
        $roundups = 0;
        $indexes  = 0;
        $invalid  = 0;

        foreach ($sourceUrls as $url) {
            if (!is_string($url)) { $invalid++; continue; }
            $c = $this->classifySource($url);
            switch ($c['class']) {
                case self::SRC_ARTICLE:
                    $dom = $this->registrableDomain($c['host']);
                    // One article per domain - two links on the same outlet are
                    // one source, and the model likes to pad with them.
                    if (!isset($domains[$dom])) {
                        $domains[$dom] = true;
                        $articles[] = $url;
                    }
                    break;
                case self::SRC_ROUNDUP: $roundups++; break;
                case self::SRC_INDEX:   $indexes++;  break;
                default:                $invalid++;  break;
            }
        }

        $need = $this->minArticles();
        if (count($articles) >= $need) {
            return ['ok' => true, 'articles' => $articles, 'roundups' => $roundups, 'indexes' => $indexes, 'reason' => ''];
        }

        $bits = [];
        if ($roundups) $bits[] = "{$roundups} rolling breach roundup/listicle page(s)";
        if ($indexes)  $bits[] = "{$indexes} homepage/section-index page(s)";
        if ($invalid)  $bits[] = "{$invalid} unusable URL(s)";
        $detail = $bits ? ' Cited instead: ' . implode(', ', $bits) . '.' : '';

        return [
            'ok'       => false,
            'articles' => $articles,
            'roundups' => $roundups,
            'indexes'  => $indexes,
            'reason'   => 'Cited ' . count($articles) . ' incident-specific article(s) on distinct outlets; '
                        . $need . ' required.' . $detail,
        ];
    }
}
