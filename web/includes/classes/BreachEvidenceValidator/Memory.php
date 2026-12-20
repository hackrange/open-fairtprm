<?php
// BreachEvidenceValidator: Narrative similarity against dismissed alerts (false-positive memory). A trait of
// BreachEvidenceValidator: methods only; its constants and properties stay on the class.

trait BreachEvidenceValidatorMemory
{
    /**
     * Normalized significant tokens of a headline: stopwords dropped, crudely
     * singularized so "Credential" and "Credentials" collapse together, then
     * mapped through NARRATIVE_SYNONYMS.
     *
     * @return array<int,string>
     */
    private function titleTokens(string $title): array {
        $norm = strtolower($title);
        $norm = preg_replace('/[^a-z0-9]+/', ' ', $norm);
        $out  = [];
        foreach (explode(' ', (string)$norm) as $tok) {
            if (strlen($tok) < 3) continue;
            if (in_array($tok, self::TITLE_STOPWORDS, true)) continue;
            if (strlen($tok) > 4 && substr($tok, -1) === 's' && substr($tok, -2) !== 'ss') {
                $tok = substr($tok, 0, -1);
            }
            $tok = self::NARRATIVE_SYNONYMS[$tok] ?? $tok;
            $out[$tok] = true;
        }
        return array_keys($out);
    }

    /**
     * How much of the same story two headlines tell, 0-1.
     *
     * The entity name is removed from both sides first: it matches by
     * construction (we only compare headlines for the same entity) and would
     * otherwise inflate every score. What is left is the narrative -
     * "unauthorized access via exposed GitHub credential" - which is exactly
     * what the model re-proposes week after week under a different alert_type.
     *
     * Overlap coefficient rather than Jaccard, because the two headlines are
     * usually the same claim at different lengths ("...Developer Credential"
     * vs "...Credentials"), and Jaccard punishes that difference hard enough
     * to miss an obvious repeat.
     */
    public function narrativeSimilarity(string $a, string $b, string $entity = ''): float {
        $ta = $this->titleTokens($a);
        $tb = $this->titleTokens($b);
        if (empty($ta) || empty($tb)) return 0.0;

        if ($entity !== '') {
            $drop = $this->entityTokens($entity);
            $strippedA = array_values(array_diff($ta, $drop));
            $strippedB = array_values(array_diff($tb, $drop));
            // Only use the stripped forms while both still carry signal.
            if (!empty($strippedA) && !empty($strippedB)) {
                $ta = $strippedA;
                $tb = $strippedB;
            }
        }

        $inter = count(array_intersect($ta, $tb));
        $min   = min(count($ta), count($tb));
        return $min > 0 ? $inter / $min : 0.0;
    }

    /**
     * Has a human already dismissed this narrative for this entity? Marking an
     * alert as a false positive previously had no effect on future scans: the
     * dedup hash keys on entity + alert_type, so the same story came back a
     * week later under a different alert_type. This closes that loop.
     *
     * @return array{suppressed:bool, alert_id:int, title:string, similarity:float}
     */
    public function checkFalsePositiveMemory(string $entity, string $title, int $windowDays = 365): array {
        $none = ['suppressed' => false, 'alert_id' => 0, 'title' => '', 'similarity' => 0.0];
        if (!$this->boolSetting('breach_verify_suppress_fp', true)) return $none;

        $entity = trim($entity);
        if ($entity === '') return $none;

        try {
            $rows = $this->db->fetchAll(
                "SELECT id, title FROM cyber_breach_alerts
                  WHERE status = 'false_positive'
                    AND LOWER(affected_entity) = LOWER(:entity)
                    AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                  ORDER BY id DESC
                  LIMIT 50",
                [':entity' => $entity, ':days' => $windowDays]
            );
        } catch (Throwable $e) {
            return $none;
        }

        $threshold = (float)$this->setting('breach_verify_fp_similarity', '0.6');
        if ($threshold <= 0 || $threshold > 1) $threshold = 0.6;

        foreach ($rows as $r) {
            $sim = $this->narrativeSimilarity($title, (string)$r['title'], $entity);
            if ($sim >= $threshold) {
                return [
                    'suppressed' => true,
                    'alert_id'   => (int)$r['id'],
                    'title'      => (string)$r['title'],
                    'similarity' => round($sim, 2),
                ];
            }
        }
        return $none;
    }

    /**
     * Entity + headline pairs a human has dismissed, for injection into the
     * research prompt so the model stops re-proposing them.
     *
     * @return array<int,array{entity:string,title:string}>
     */
    public function getDismissedNarratives(int $limit = 40): array {
        try {
            $rows = $this->db->fetchAll(
                "SELECT affected_entity, title FROM cyber_breach_alerts
                  WHERE status = 'false_positive'
                  ORDER BY id DESC
                  LIMIT :lim",
                [':lim' => (int)$limit]
            );
        } catch (Throwable $e) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['entity' => (string)$r['affected_entity'], 'title' => (string)$r['title']];
        }
        return $out;
    }
}
