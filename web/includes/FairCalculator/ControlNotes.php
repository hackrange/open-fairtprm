<?php
// FairCalculator: reading the free-text control notes. A trait of FairCalculator: methods only.
// A note moves the number only when it plainly says so. Text that says the opposite ("no MFA"), a plan ("MFA planned"),
// or wording we do not know leaves the score alone. Everything counted is returned with the words that triggered it,
// so the result page can show why the number moved.

trait FairCalculatorControlNotes
{
    /** Words that turn a statement around, or say it is not there yet. */
    private static string $noteDenied = '/\b(no|not|none|never|without|lack(s|ing)?|missing|absent|disabled|cannot|isn\'?t|aren\'?t|don\'?t'
        . '|doesn\'?t|haven\'?t|hasn\'?t|won\'?t|planned|planning|plans?\s+to|will|future|roadmap|partial(ly)?|incomplete|unknown|unsure|unclear)\b/i';

    /** The first part of $text that matches $pattern and is not turned around; null when there is none. */
    private static function noteSays(string $text, string $pattern): ?string
    {
        // "No exceptions" strengthens a statement; it must not read as a denial
        $text = preg_replace('/\b(with(out)?|no)\s+exceptions?\b/i', '', str_replace("\u{2019}", "'", $text)) ?? $text;
        foreach (preg_split('/[;,\n\r]+|\.(?=\s|$)|\b(?:but|however|although|though|while|and)\b/i', $text) ?: [] as $part) {
            if (preg_match($pattern, $part) && !preg_match(self::$noteDenied, $part)) return trim($part);
        }
        return null;
    }

    /** The part of $text that plainly says the control is not there ($control: what the control is called). */
    private static function noteAbsent(string $text, string $control): ?string
    {
        if (preg_match('/^\s*(none|no|nothing)\s*[.!]?\s*$/i', $text)) return trim($text);
        $absent = '/\b(no|without|lack(s|ing)?|not\s+have|does\s?n[o\']t\s+have)\s+(any\s+|an?\s+)?((formal|documented|established|regular|real)\s+)*(' . $control . ')\b(?!\s+(delay|gap|issue|exception|backlog|fail|problem|finding))'
            . '|\b(' . $control . ')\b(\s+\w+){0,2}\s+(is|are)\s+(not\s+(in\s+place|done|performed|established)|missing|absent)\b/i';
        foreach (preg_split('/[;\n\r]+|\.(?=\s|$)/', $text) ?: [] as $part) {
            if (preg_match($absent, $part)) return trim($part);
        }
        return self::noteSays($text, '/\b(poor|weak|inadequate|ineffective|ad[\s-]?hoc)\b/i');
    }

    /** True for an answer that says data is shared. */
    private static function saysShared(string $answer): bool
    {
        return self::noteSays($answer, '/\b(yes|shared|shares|sharing)\b/i') !== null;
    }

    /** True for a clear answer that no data is shared. No answer is not one. */
    private static function saysNotShared(string $answer): bool
    {
        return preg_match('/^\s*(no|none|not\s+shared)\b/i', $answer) === 1 && !self::saysShared($answer);
    }

    /**
     * What the notes change. Each entry: field (the form field), effect (its key), factor (the multiplier), on
     * ('frequency' or 'vulnerability') and words (the text that triggered it).
     */
    public static function controlFactors(array $data): array
    {
        $out = [];
        $add = function (string $on, string $field, string $effect, float $factor, ?string $words) use (&$out): bool {
            if ($words === null) return false;
            $out[] = ['on' => $on, 'field' => $field, 'effect' => $effect, 'factor' => $factor, 'words' => mb_substr($words, 0, 160)];
            return true;
        };
        $note = fn(string $f): string => (string)($data[$f] ?? '');

        // Threat intelligence: a statement about the threat itself. CVE counts pasted in by the scanner are not one;
        // the scanner's own findings are scored separately.
        $threat = fn(string $level): string => '/^\s*(' . $level . ')\s*$|\b(' . $level . ')\s+(threat|alert)s?\b'
            . '|\b(threat|alert)(\s+(level|activity|rating))?\s*(is|:|=|-)?\s*(' . $level . ')\b/i';
        $add('frequency', 'threat_intelligence', 'threat_high', self::TEF_THREAT_INTEL_HIGH,
                self::noteSays($note('threat_intelligence'), $threat('high|severe|critical|active|elevated'))
                ?? self::noteSays($note('threat_intelligence'), '/\bactively\s+(exploited|targeted|attacked)\b|\bactive\s+(\w+\s+)?(threats?|campaigns?|attacks?|exploitation)\b/i'))
            || $add('frequency', 'threat_intelligence', 'threat_medium', self::TEF_THREAT_INTEL_MEDIUM,
                self::noteSays($note('threat_intelligence'), $threat('medium|moderate')));

        $vuln = $note('vulnerability_management');
        $add('vulnerability', 'vulnerability_management', 'vuln_mgmt_none', self::VULN_NO_VULN_MGMT,
                self::noteAbsent($vuln, 'vulnerability\s+(management|scanning|program|process)|vulnerability\s+scans?|scanning|process|program'))
            || $add('vulnerability', 'vulnerability_management', 'vuln_mgmt_strong', self::VULN_EXCELLENT_VULN_MGMT,
                self::noteSays($vuln, '/\b(excellent|automated|automatic(ally)?|continuous)\b/i'));

        $patch = $note('patch_management');
        $add('vulnerability', 'patch_management', 'patching_none', self::VULN_NO_PATCHING,
                self::noteAbsent($patch, 'patch(ing|es)?(\s+(management|process|program|policy))*|process|program'))
            || $add('vulnerability', 'patch_management', 'patching_fast', self::VULN_AUTO_PATCHING,
                self::noteSays($patch, '/\b(automated|automatic(ally)?)\b|\b24\s*-?\s*(h|hrs?|hours?)\b|\b(within|in)\s+(a|one|1)\s+day\b/i'));

        $access = $note('access_controls');
        $add('vulnerability', 'access_controls', 'mfa', self::VULN_MFA_DISCOUNT,
            self::noteSays($access, '/\b(mfa|2fa|multi[\s-]?factor|two[\s-]?factor)\b/i'));
        $add('vulnerability', 'access_controls', 'least_privilege', self::VULN_LEAST_PRIVILEGE,
            self::noteSays($access, '/\bleast[\s-]privileged?\b/i'));
        return $out;
    }

    /** What moved the number, as stored with the analysis (tprm_results.calc_factors, encrypted). */
    public static function factorsRecord(array $results): string
    {
        return json_encode([
            'model' => self::MODEL_VERSION,
            'tier_factor' => $results['tier_factor'] ?? 1.0,
            'low_exposure_cap' => !empty($results['low_exposure_cap_applied']),
            'factors' => $results['control_factors'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}';
    }

    /**
     * What a result was worked out from, for the saved version: the rule, the vendor's tier and scores, the scan findings,
     * the cost settings and the assessments and certificates on file at that moment.
     */
    public static function basis(array $results, ?int $vendorOnboardingId): array
    {
        $basis = ['model' => self::MODEL_VERSION, 'settings' => self::getCalculationDefaults(), 'incident_cap' => self::incidentLossCap(),
            'results' => array_filter($results, fn($v) => is_scalar($v) || is_array($v)), 'vendor_id' => $vendorOnboardingId];
        if (!$vendorOnboardingId) return $basis;
        $db = Database::getInstance();
        return $basis + [
            'vendor' => $db->fetchOne('SELECT vendor_tier, current_srs_score, last_srs_score_at, current_shodan_score, last_shodan_score_at, custom_score,
                                              pii_record_count, spii_record_count, sox_record_count
                                         FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorOnboardingId]) ?: null,
            'rating_source' => SrsRatingProviders::active($db),
            'scan' => self::getShodanIntelligence($vendorOnboardingId), 'rating' => self::getUpGuardIntelligence($vendorOnboardingId),
            'evidence' => (new FairEvidence($db, $vendorOnboardingId))->sources(),
        ];
    }

    /**
     * True for a figure saved before record counts decided the $1,000 cap: exactly $1,000 a year for a vendor that
     * holds records. Submitting the analysis again gives a new figure.
     */
    public static function cappedByOldRule(array $analysis): bool
    {
        return (float)($analysis['ale'] ?? 0) === (float)self::LOW_RISK_ALE_CAP && !self::lowExposureCapApplies($analysis);
    }

    /**
     * Why a saved figure would come out differently today; empty when it would not. $analysis is a decrypted
     * tprm_results row. 'insurance': the vendor's own coverage was counted as a loss. 'amount': a text was read as a
     * far larger amount. 'mismatch': rating or suggested coverage do not belong to the yearly loss. 'cap': the old
     * $1,000 rule. 'ai': an AI estimated how often a loss happens. 'counts': held at $1,000 when a 0 could also mean that nobody had answered.
     * 'sharing': held at $1,000 without a clear No to the sharing question. 'rating': an external rating counted twice.
     */
    public static function recheckReasons(array $analysis): array
    {
        if (($analysis['status'] ?? '') !== 'completed') return [];
        $record = json_decode((string)($analysis['calc_factors'] ?? ''), true);
        $model = (int)($record['model'] ?? 1);
        if ($model >= 4) return [];
        if (!empty($record['ai'])) return ['ai'];
        if ($model === 3) {
            if (!empty($record['low_exposure_cap']) && !self::lowExposureCapApplies($analysis)) return ['sharing'];
            return self::ratingCountedTwice($analysis) ? ['rating'] : [];
        }
        if (!empty($record['low_exposure_cap']) || ($record === null && (float)($analysis['ale'] ?? 0) === (float)self::LOW_RISK_ALE_CAP
            && self::lowExposureCapApplies($analysis))) return ['counts'];
        if ((int)($record['model'] ?? 1) >= 2) return [];
        $num = fn($k) => (float)($analysis[$k] ?? 0);
        $ale = $num('ale');
        $reasons = [];
        $coverage = self::parseMonetaryValue((string)($analysis['vendor_cyber_insurance_coverage'] ?? ''));
        // An AI estimate never counted it; its secondary loss is far below twice the coverage unless the losses are huge
        if ($coverage > 0 && empty($record['ai']) && $num('secondary_loss_magnitude') >= 2 * $coverage) $reasons[] = 'insurance';
        if (abs($num('cost_of_outage') - self::parseMonetaryValue((string)($analysis['business_impact'] ?? ''))) > 1) $reasons[] = 'amount';
        if ($ale > 0 && $ale !== (float)self::LOW_RISK_ALE_CAP
            && (abs($num('recommended_liability') - self::calculateRecommendedLiability($ale)) > 0.02 * self::calculateRecommendedLiability($ale) + 1
                || ($analysis['risk_output'] ?? '') !== self::determineRiskLevel($ale))) $reasons[] = 'mismatch';
        if (self::cappedByOldRule($analysis)) $reasons[] = 'cap';
        return $reasons;
    }

    /** Up to version 3 an A or F rating of the vendor counted a second time. True when that moved this vendor's figure. */
    private static function ratingCountedTwice(array $analysis): bool
    {
        $vendorId = self::vendorIdByName((string)($analysis['vendor_name'] ?? ''));
        $rating = $vendorId ? self::getUpGuardIntel($vendorId) : [];
        $extra = ['A' => -0.05, 'F' => 0.10][strtoupper((string)($rating['grade'] ?? ''))] ?? 0.0;
        if (!$extra || empty($rating['available'])) return false;
        $scan = self::getShodanIntel($vendorId);
        return abs(self::calculateVulnerability($analysis, $scan, $rating, $extra) - self::calculateVulnerability($analysis, $scan, $rating)) > 0.0001;
    }

    /** Every calculated column of an analysis, encrypted, ready to save. The form and the import both store this. */
    public static function savedResults(array $results, Encryption $encryption): array
    {
        $columns = ['risk_output' => $results['risk_level'], 'calc_factors' => $encryption->encrypt(self::factorsRecord($results))];
        foreach (['loss_event_frequency' => 'loss_event_frequency', 'loss_magnitude' => 'loss_magnitude', 'primary_loss_magnitude' => 'primary_loss',
            'secondary_loss_magnitude' => 'secondary_loss', 'ale' => 'annualized_loss_expectancy', 'recommended_liability' => 'recommended_liability',
            'cost_of_outage' => 'cost_of_outage', 'sec_fines' => 'sec_fines', 'compliance_fines' => 'compliance_fines', 'total_cost_of_breach' => 'total_cost_of_breach',
            'pii_breach_cost' => 'pii_breach_cost', 'spii_breach_cost' => 'spii_breach_cost', 'sox_breach_cost' => 'sox_breach_cost'] as $column => $result) {
            $columns[$column] = $encryption->encrypt((string)$results[$result]);
        }
        return $columns;
    }

    /** Yes or no from a file: true, false, or null when the text is neither. An empty cell is no. */
    public static function yesNo($value): ?bool
    {
        return match (strtolower(trim((string)$value))) {
            '1', 'yes', 'y', 'true' => true,
            '', '0', 'no', 'n', 'false' => false,
            default => null,
        };
    }

    /**
     * A record count from a form, file or database: null when it was not answered, which is not the same as 0.
     * A negative or broken number is no answer either.
     */
    public static function recordCount($value): ?int
    {
        $value = trim((string)$value);
        return preg_match('/^\d{1,10}(\.0+)?$/', $value) ? (int)$value : null;
    }

    /**
     * The three counts of a record saved before 0 and "not answered" were told apart. Where one of them is a real
     * number, somebody filled them in and a 0 means none. Three zeros may just be the old default: they come back null.
     */
    public static function storedCounts(array $row): array
    {
        $counts = [];
        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count'] as $f) $counts[$f] = self::recordCount($row[$f] ?? null);
        return max(array_map('intval', $counts)) > 0 ? $counts : array_fill_keys(array_keys($counts), null);
    }

    /**
     * The $1,000 cap is for a vendor that holds none of our records, shares no data and could not cost us much by
     * going down. All three counts must be known to be 0 and the sharing question answered No: an open one caps nothing.
     */
    public static function lowExposureCapApplies(array $data): bool
    {
        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count'] as $f) {
            if (self::recordCount($data[$f] ?? null) !== 0) return false;
        }
        return self::parseMonetaryValue($data['business_impact'] ?? '0') < self::RISK_LOW_MAX
            && self::saysNotShared((string)($data['data_sharing'] ?? ''));
    }
}
