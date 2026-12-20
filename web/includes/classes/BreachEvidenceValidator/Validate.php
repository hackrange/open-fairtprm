<?php
// BreachEvidenceValidator: The validation pipeline that combines the checks into a verdict. A trait of
// BreachEvidenceValidator: methods only; its constants and properties stay on the class.

trait BreachEvidenceValidatorValidate
{
    /**
     * Validate one candidate alert before it is written.
     *
     * @param array $alert  Parsed alert (title, affected_entity, source_urls, ...)
     * @return array{verdict:string, confidence:int, notes:string, checked_urls:array}
     */
    public function validate(array $alert): array {
        $title  = (string)($alert['title'] ?? '');
        $entity = (string)($alert['affected_entity'] ?? '');

        $sources = $alert['source_urls'] ?? [];
        if (is_string($sources)) {
            $decoded = json_decode($sources, true);
            $sources = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($sources)) $sources = [];

        // --- Layer 3: has a human already said no to this story? -------------
        $fp = $this->checkFalsePositiveMemory($entity, $title);
        if ($fp['suppressed']) {
            return [
                'verdict'      => self::VERDICT_REJECTED,
                'confidence'   => 0,
                'notes'        => sprintf(
                    'Suppressed: alert #%d for "%s" was marked a false positive by a reviewer and this headline is %d%% the same story.',
                    $fp['alert_id'], $entity, (int)round($fp['similarity'] * 100)
                ),
                'checked_urls' => [],
            ];
        }

        // --- Layer 1: structural source quality ------------------------------
        $structure = $this->checkSourceStructure($sources);
        if (!$structure['ok']) {
            return [
                'verdict'      => self::VERDICT_REJECTED,
                'confidence'   => 0,
                'notes'        => 'Insufficient evidence. ' . $structure['reason'],
                'checked_urls' => [],
            ];
        }

        // --- Coherence: does the alert's own headline name the entity? -------
        // A mismatch never rejects on its own - a vendor record can carry a
        // legal name the press never prints - but it caps the alert at
        // "unverified", so it is recorded and visible without being emailed.
        $coherent = $this->entityMatchesTitle($title, $entity);
        $coherenceNote = $coherent ? '' : sprintf(
            ' Possible mis-attribution: "%s" is not named in the alert headline ("%s"), which is the signature of a report about a similarly-named company.',
            $entity, $title
        );

        // --- Layer 2: does the cited article actually name the entity? -------
        if (!$this->fetchEnabled()) {
            return [
                'verdict'      => self::VERDICT_UNVERIFIED,
                'confidence'   => $coherent ? 50 : 25,
                'notes'        => 'Source structure passed; corroboration fetch is disabled (breach_verify_fetch=0).' . $coherenceNote,
                'checked_urls' => [],
            ];
        }

        $corroborating = [];   // page names the entity's brand token + incident language
        $unrelated     = [];   // page retrieved, entity not named on it at all
        $weak          = [];   // page names the entity only partially
        $unreachable   = [];

        foreach ($structure['articles'] as $url) {
            $text = $this->fetchPageText($url);
            if ($text === null) { $unreachable[] = $url; continue; }

            $hit = $this->entityTokenHits($text, $entity);
            if ($hit['hits'] === 0) {
                $unrelated[] = $url;
            } elseif ($hit['head'] && $this->incidentLanguagePresent($text)) {
                $corroborating[] = $url;
            } else {
                $weak[] = $url;
            }
        }

        $checked = [
            'corroborating' => $corroborating,
            'partial_match' => $weak,
            'not_matching'  => $unrelated,
            'unreachable'   => $unreachable,
        ];

        // Every article was retrieved and not one of them names the entity.
        // This is coverage of some other company's incident filed against our
        // vendor - the "SonicWall advisory attributed to Sonic Boom Wellness"
        // failure. Unambiguous, so it is rejected outright.
        if (empty($corroborating) && empty($weak) && empty($unreachable) && !empty($unrelated)) {
            return [
                'verdict'      => self::VERDICT_REJECTED,
                'confidence'   => 0,
                'notes'        => sprintf(
                    'Mis-attribution: every cited article was retrieved and none of them mentions "%s". Sources checked: %s.',
                    $entity, implode(', ', $unrelated)
                ) . $coherenceNote,
                'checked_urls' => $checked,
            ];
        }

        // Corroborated and self-consistent: safe to notify on.
        if (!empty($corroborating) && $coherent) {
            return [
                'verdict'      => self::VERDICT_VERIFIED,
                'confidence'   => min(100, 60 + 20 * count($corroborating)),
                'notes'        => sprintf(
                    '%d of %d cited article(s) name "%s" alongside incident language.',
                    count($corroborating), count($structure['articles']), $entity
                ),
                'checked_urls' => $checked,
            ];
        }

        // Anything else is recorded and shown, but never emailed: the evidence
        // is too thin to wake somebody at 3am over.
        $why = [];
        if (!$coherent)              $why[] = 'the headline does not name the entity';
        if (!empty($weak))           $why[] = count($weak) . ' article(s) mention the entity only in passing';
        if (!empty($unrelated))      $why[] = count($unrelated) . ' article(s) do not mention the entity';
        if (!empty($unreachable))    $why[] = count($unreachable) . ' article(s) could not be retrieved (paywall, bot wall, or network error)';

        return [
            'verdict'      => self::VERDICT_UNVERIFIED,
            'confidence'   => $coherent ? 40 : 20,
            'notes'        => 'Held for review, not emailed: ' . implode('; ', $why) . '.' . $coherenceNote,
            'checked_urls' => $checked,
        ];
    }
}
