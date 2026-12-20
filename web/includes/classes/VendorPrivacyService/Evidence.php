<?php
// VendorPrivacyService: Grip data and collecting policy documents and links. A trait of VendorPrivacyService: methods
// only; its constants and properties stay on the class.

trait VendorPrivacyServiceEvidence
{
    private function gripData(string $domain): array
    {
        try {
            $r = $this->db->fetchOne("SELECT name, terms_questions, terms_references FROM shadow_saas_grip_apps WHERE domain = :d OR domain = :w ORDER BY number_of_users DESC LIMIT 1", [':d' => $domain, ':w' => 'www.' . $domain]);
        } catch (Throwable $e) {
            return [];
        }
        if (!$r) return [];
        $refs = [];
        foreach ((array)json_decode((string)$r['terms_references'], true) as $ref) {
            $u = is_array($ref) ? (string)($ref['url'] ?? '') : '';
            if (preg_match('~^https?://~i', $u)) $refs[] = $u;
        }
        return ['name' => (string)$r['name'], 'refs' => array_slice(array_unique($refs), 0, 3), 'answers' => GripService::aiPrivacyAnswers($r['terms_questions'])];
    }

    /** Homepage, its policy links, Grip's policy links, then common paths, up to MAX_DOCS. */
    private function collectDocs(string $domain, array $gripRefs): array
    {
        $docs = [];
        foreach ($gripRefs as $u) $this->addDoc($docs, $u, 'grip');

        $final = null;
        $home = ($this->fetch)('https://' . $domain . '/', $final);
        if ($home === null) $home = ($this->fetch)('https://www.' . $domain . '/', $final);
        $links = [];
        if ($home !== null) {
            if (!mb_check_encoding($home, 'UTF-8')) $home = mb_convert_encoding($home, 'UTF-8', 'Windows-1252');
            $text = BreachEvidenceValidator::htmlToText($home);
            if (strlen($text) >= 200) $docs[] = ['url' => $final ?: 'https://' . $domain . '/', 'kind' => 'homepage', 'text' => mb_substr($text, 0, 20000)];
            $links = self::policyLinks($home, $final ?: 'https://' . $domain . '/', $domain);
        }
        foreach ($links as $u) {
            if (count($docs) >= self::MAX_DOCS) break;
            $this->addDoc($docs, $u, 'link');
        }
        if (!$this->hasPolicyDoc($docs)) {
            foreach (['/privacy', '/privacy-policy', '/legal/privacy', '/terms', '/legal'] as $p) {
                if (count($docs) >= self::MAX_DOCS) break;
                $this->addDoc($docs, 'https://' . $domain . $p, 'path');
            }
        }
        return $docs;
    }

    private function addDoc(array &$docs, string $url, string $kind): void
    {
        foreach ($docs as $d) if ($d['url'] === $url) return;
        $final = null;
        $body = ($this->fetch)($url, $final);
        if ($body === null) return;
        // Some sites still serve Windows-1252; keep stored text valid UTF-8.
        if (!mb_check_encoding($body, 'UTF-8')) $body = mb_convert_encoding($body, 'UTF-8', 'Windows-1252');
        $text = BreachEvidenceValidator::htmlToText($body);
        if (strlen($text) < 400) return;   // bot wall or JS-only page
        foreach ($docs as $d) if ($d['text'] === $text) return;
        $docs[] = ['url' => $final ?: $url, 'kind' => $kind, 'text' => mb_substr($text, 0, 300000)];
    }

    private function hasPolicyDoc(array $docs): bool
    {
        foreach ($docs as $d) if ($d['kind'] !== 'homepage') return true;
        return false;
    }

    /** Privacy / terms / legal / DPA / AI links on a page, on the vendor's own domain, best first. */
    public static function policyLinks(string $html, string $baseUrl, string $domain): array
    {
        if (!preg_match_all('~<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>~is', $html, $m, PREG_SET_ORDER)) return [];
        $base = parse_url($baseUrl);
        $scored = [];
        foreach ($m as $a) {
            $href = html_entity_decode(trim($a[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $label = strtolower(trim(strip_tags($a[3])));
            $hay = strtolower($href) . ' ' . $label;
            $score = 0;
            if (preg_match('~privacy~', $hay)) $score = 4;
            elseif (preg_match('~\bterms\b|terms-of|/tos\b|terms_|user-agreement|conditions~', $hay)) $score = 3;
            elseif (preg_match('~\bai\b|artificial-intelligence|data-processing|\bdpa\b|trust|security~', $hay)) $score = 2;
            elseif (preg_match('~legal~', $hay)) $score = 1;
            if (!$score) continue;
            if (str_starts_with($href, '//')) $href = ($base['scheme'] ?? 'https') . ':' . $href;
            elseif (str_starts_with($href, '/')) $href = ($base['scheme'] ?? 'https') . '://' . ($base['host'] ?? $domain) . $href;
            elseif (!preg_match('~^https?://~i', $href)) continue;
            $host = strtolower((string)parse_url($href, PHP_URL_HOST));
            // Own domain or a subdomain of it (legal.vendor.com); third-party links are skipped.
            if ($host !== $domain && !str_ends_with($host, '.' . $domain)) continue;
            $href = preg_replace('~#.*$~', '', $href);
            $scored[$href] = max($scored[$href] ?? 0, $score);
        }
        arsort($scored);
        return array_slice(array_keys($scored), 0, 4);
    }
}
