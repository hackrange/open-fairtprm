<?php
// BreachEvidenceValidator: Whether the vendor is really the subject: entity tokens, mentions and title match. A trait
// of BreachEvidenceValidator: methods only; its constants and properties stay on the class.

trait BreachEvidenceValidatorEntities
{
    /**
     * Distinctive lowercase tokens for an entity name, with corporate filler
     * removed. "Onestream Software Llc" -> ['onestream'].
     * Falls back to the full normalized name when every token is filler.
     *
     * @return array<int,string>
     */
    public function entityTokens(string $entity): array {
        $norm = strtolower($entity);
        $norm = preg_replace('/[^a-z0-9]+/', ' ', $norm);
        $raw  = array_values(array_filter(explode(' ', $norm), 'strlen'));

        $tokens = [];
        foreach ($raw as $tok) {
            if (strlen($tok) < 3) continue;
            if (in_array($tok, self::ENTITY_STOPWORDS, true)) continue;
            $tokens[$tok] = true;   // deduplicated: "Empower (Empower Retirement)" is two tokens, not three
        }
        if (empty($tokens)) {
            foreach ($raw as $tok) {
                if (strlen($tok) >= 3) $tokens[$tok] = true;
            }
        }
        return array_keys($tokens);
    }

    /**
     * Which of an entity's distinctive tokens appear in $text as whole words.
     *
     * Whole-word anchoring is what separates "Sonic Boom Wellness" from a page
     * about SonicWall: "sonic" does not match inside "SonicWall". Long tokens
     * (>= 8 chars) additionally match against a whitespace-stripped copy of the
     * text so a vendor recorded as "Edenredpay" is still found on a page that
     * writes it "Edenred Pay".
     *
     * `head` reports whether the FIRST distinctive token matched. That is the
     * brand token the press actually prints - a vendor record reading
     * "SAP America, Inc." or "First Advantage Background (Formerly Sterling)"
     * appears in coverage as "SAP" and "First Advantage", so requiring a
     * majority of its tokens would reject genuine reports.
     *
     * @return array{hits:int, total:int, head:bool}
     */
    private function entityTokenHits(string $text, string $entity): array {
        $tokens = $this->entityTokens($entity);
        if (empty($tokens)) return ['hits' => 0, 'total' => 0, 'head' => false];

        $hay     = strtolower($text);
        $compact = preg_replace('/[^a-z0-9]+/', '', $hay);

        $hits = 0;
        $head = false;
        foreach ($tokens as $i => $tok) {
            $found = (bool)preg_match('/\b' . preg_quote($tok, '/') . '(s|es)?\b/i', $hay);
            if (!$found && strlen($tok) >= 8 && $compact !== '') {
                $found = strpos($compact, $tok) !== false;
            }
            if ($found) {
                $hits++;
                if ($i === 0) $head = true;
            }
        }
        return ['hits' => $hits, 'total' => count($tokens), 'head' => $head];
    }

    /**
     * Does $text name $entity at all? True when any distinctive token matches.
     * Zero hits across a page that was successfully retrieved is the
     * unambiguous mis-attribution signal.
     */
    public function entityMentioned(string $text, string $entity, bool $strict = true): bool {
        $r = $this->entityTokenHits($text, $entity);
        if ($r['total'] === 0) return false;
        return $strict ? $r['head'] : ($r['hits'] >= 1);
    }

    /**
     * Does the alert's own headline name the entity it is attributed to?
     *
     * The sharpest mis-attribution signal in the observed data: the model
     * retrieves genuine coverage of one company and files it against a
     * different, similarly-named company from our monitored list - a SonicWall
     * advisory attributed to "Sonic Boom Wellness", a "The Miller Group"
     * ransomware post attributed to "Miller Safety Consultants". Whenever that
     * happens the entity is absent from the headline the model itself wrote.
     * A genuine alert practically always leads with the affected company.
     */
    public function entityMatchesTitle(string $title, string $entity): bool {
        return $this->entityMentioned($title, $entity, false);
    }
}
