<?php
/**
 * ContractVendorRisk - what legal must know about the vendor behind a contract.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Builds the vendor's risk factors (AI use, personal and sensitive data,
 * hosting, access, critical function, CCPA scope, security grade, open breach
 * alerts, privacy review) from data the system already holds, and maps them to
 * the playbook clauses they make required (contract_playbook.risk_triggers;
 * NULL = the defaults below, '' = legal turned them all off). The status of
 * each required clause comes from the latest AI review of the contract's
 * newest version, so legal sees which protections are missing and what to
 * include. Internal only: never shown on the vendor portal or sent to the
 * vendor.
 */
final class ContractVendorRisk
{
    /** Factor keys, in display order. */
    public const FACTORS = ['ai', 'pii', 'sensitive_pii', 'ccpa', 'ccpa_third_party', 'ccpa_data_source', 'ccpa_high_risk', 'confidential', 'cross_border', 'hosting',
                            'remote_access', 'source_code', 'critical', 'high_impact', 'sox', 'tier1',
                            'weak_security', 'breach', 'privacy_policy', 'auto_renewal'];

    /** English labels for the AI prompt (the page uses contracts.vr_f_<key>). */
    private const PROMPT_LABELS = [
        'ai' => 'The vendor uses AI', 'pii' => 'Handles our personal information (PII/PHI)',
        'sensitive_pii' => 'Handles sensitive personal information', 'ccpa' => 'In scope for CCPA (California privacy law)',
        'ccpa_third_party' => 'CCPA: receives consumer data for advertising, through tags or SDKs, or for its own use (third party)',
        'ccpa_data_source' => 'CCPA: provides us data about people it did not collect from them (data source or data broker)',
        'ccpa_high_risk' => 'CCPA: data of consumers under 16, or automated decisions about significant matters',
        'auto_renewal' => 'The contract renews automatically',
        'confidential' => 'Receives our confidential information', 'cross_border' => 'Transfers our data across borders',
        'hosting' => 'Hosts our data off-site (SaaS or hosted)', 'remote_access' => 'Has remote access to our network',
        'source_code' => 'Has access to our source code', 'critical' => 'Supports a critical business function',
        'high_impact' => 'High impact if our data is disclosed or changed', 'sox' => 'Handles financial reporting (SOX) data',
        'tier1' => 'Tier 1 (highest risk) vendor', 'weak_security' => 'Weak external security rating',
        'breach' => 'Open security breach alert about this vendor', 'privacy_policy' => 'Privacy policy rated high risk',
    ];

    /** Which risks make each starter clause required (used while risk_triggers is NULL). */
    public const DEFAULT_TRIGGERS = [
        'limitation_of_liability'    => ['pii', 'sensitive_pii', 'confidential', 'high_impact', 'critical', 'breach'],
        'indemnification'            => ['pii', 'sensitive_pii', 'ai', 'source_code', 'breach'],
        'termination'                => ['critical', 'hosting', 'breach'],
        'confidentiality'            => ['confidential', 'source_code', 'pii'],
        'data_protection'            => ['pii', 'sensitive_pii', 'ccpa', 'cross_border', 'hosting', 'ai', 'privacy_policy'],
        'security_and_breach_notice' => ['pii', 'sensitive_pii', 'hosting', 'remote_access', 'confidential', 'high_impact', 'weak_security', 'breach'],
        'subcontracting'             => ['pii', 'hosting', 'ai', 'critical'],
        'audit_rights'               => ['pii', 'sensitive_pii', 'remote_access', 'sox', 'tier1', 'weak_security'],
        'insurance'                  => ['pii', 'sensitive_pii', 'hosting', 'remote_access', 'breach'],
        'intellectual_property'      => ['source_code', 'ai'],
        'ai_use'                     => ['ai'],
        'service_levels_continuity'  => ['critical', 'tier1', 'hosting'],
        'security_inquiry_response'  => ['pii', 'sensitive_pii', 'confidential', 'hosting', 'remote_access', 'critical', 'tier1', 'breach', 'weak_security'],
        'security_contact_disclosure' => ['pii', 'sensitive_pii', 'confidential', 'hosting', 'remote_access', 'critical', 'tier1', 'breach', 'weak_security'],
        'security_attestation'       => ['pii', 'sensitive_pii', 'confidential', 'sox'],
    ];

    /** Clause statuses that mean "not good enough", worst first. */
    private const STATUS_RANK = ['missing' => 0, 'deviates' => 1, 'not_checked' => 2, 'not_reviewed' => 2,
                                 'not_applicable' => 3, 'added' => 4, 'fallback' => 5, 'meets' => 6];

    private const HIGH_LEVELS = ['high', 'severe'];

    private static function yes($v): bool { return strtolower(trim((string)$v)) === 'yes'; }

    /** Risk triggers of one playbook row (NULL column = defaults for its key). */
    public static function triggers(array $pb): array
    {
        if (!array_key_exists('risk_triggers', $pb) || $pb['risk_triggers'] === null) {
            return self::DEFAULT_TRIGGERS[(string)($pb['clause_key'] ?? '')] ?? [];
        }
        return array_values(array_intersect(self::FACTORS, array_map('trim', explode(',', (string)$pb['risk_triggers']))));
    }

    /** Clean a submitted trigger list to a stored value. */
    public static function cleanTriggers($in): string
    {
        $in = array_map('strval', array_filter(is_array($in) ? $in : [], 'is_scalar'));
        return implode(',', array_values(array_intersect(self::FACTORS, $in)));
    }

    /**
     * The vendor's risk profile, or null when the contract has no vendor.
     * factors: key => ['key', 'facts' => [display strings], 'note' => the
     * vendor's own justification text ('' if none)].
     */
    public static function profile(Database $db, ?int $vendorId): ?array
    {
        if (!$vendorId) return null;
        $v = $db->fetchOne("SELECT id, vendor_name, vendor_domain, vendor_tier, vendor_use_ai, pii_phi_exchange, pii_phi_justification,
                                   confidential_info_shared, confidential_info_justification, cross_border_transfer, cross_border_justification,
                                   offsite_data_hosting, offsite_data_justification, remote_network_access, remote_access_justification,
                                   source_code_access, source_code_justification, critical_business_function, critical_function_justification,
                                   unauthorized_disclosure_impact, unauthorized_disclosure_justification, unauthorized_modification_impact,
                                   disruption_impact, is_saas, pii_record_count, spii_record_count, sox_record_count, current_srs_score,
                                   ccpa_in_scope, ccpa_q_sensitive, ccpa_risk, ccpa_q_adtech, ccpa_q_data_source, ccpa_q_high_risk
                              FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vendorId]);
        if (!$v) return null;

        $f = [];
        $add = function (string $key, array $facts = [], string $note = '') use (&$f) {
            $f[$key] ??= ['key' => $key, 'facts' => [], 'note' => ''];
            $f[$key]['facts'] = array_values(array_unique(array_merge($f[$key]['facts'], array_filter($facts, 'strlen'))));
            if ($note !== '' && $f[$key]['note'] === '') $f[$key]['note'] = mb_substr($note, 0, 600);
        };
        $num = fn($n) => number_format((int)$n);
        $lvl = fn($x) => t('contracts.vr_lvl_' . strtolower((string)$x));
        $note = fn($k) => trim((string)($v[$k] ?? ''));

        if (self::yes($v['vendor_use_ai'])) $add('ai');
        if (self::yes($v['pii_phi_exchange']) || (int)$v['pii_record_count'] > 0) {
            $add('pii', (int)$v['pii_record_count'] > 0 ? [t('contracts.vr_x_records', $num($v['pii_record_count']))] : [], $note('pii_phi_justification'));
        }
        if ((int)$v['spii_record_count'] > 0) $add('sensitive_pii', [t('contracts.vr_x_sensitive_records', $num($v['spii_record_count']))]);
        if (self::yes($v['ccpa_q_sensitive'])) $add('sensitive_pii', [t('contracts.vr_x_ccpa_sensitive')]);
        if (self::yes($v['ccpa_in_scope'])) {
            $add('ccpa', trim((string)$v['ccpa_risk']) !== '' ? [t('contracts.vr_x_ccpa_risk', $lvl($v['ccpa_risk']))] : []);
            // The vendor's CCPA role, from the onboarding answers (only while in scope).
            if (self::yes($v['ccpa_q_adtech'])) $add('ccpa_third_party');
            if (self::yes($v['ccpa_q_data_source'])) $add('ccpa_data_source');
            if (self::yes($v['ccpa_q_high_risk'])) $add('ccpa_high_risk');
        }
        if (self::yes($v['confidential_info_shared'])) $add('confidential', [], $note('confidential_info_justification'));
        if (self::yes($v['cross_border_transfer'])) $add('cross_border', [], $note('cross_border_justification'));
        if (self::yes($v['offsite_data_hosting']) || self::yes($v['is_saas'])) $add('hosting', [], $note('offsite_data_justification'));
        if (self::yes($v['remote_network_access'])) $add('remote_access', [], $note('remote_access_justification'));
        if (self::yes($v['source_code_access'])) $add('source_code', [], $note('source_code_justification'));
        $disrupt = strtolower((string)$v['disruption_impact']);
        if (self::yes($v['critical_business_function']) || in_array($disrupt, self::HIGH_LEVELS, true)) {
            $add('critical', in_array($disrupt, self::HIGH_LEVELS, true) ? [t('contracts.vr_x_disruption', $lvl($disrupt))] : [], $note('critical_function_justification'));
        }
        $disc = strtolower((string)$v['unauthorized_disclosure_impact']);
        $mod = strtolower((string)$v['unauthorized_modification_impact']);
        if (in_array($disc, self::HIGH_LEVELS, true) || in_array($mod, self::HIGH_LEVELS, true)) {
            $add('high_impact', array_filter([
                in_array($disc, self::HIGH_LEVELS, true) ? t('contracts.vr_x_disclosure', $lvl($disc)) : '',
                in_array($mod, self::HIGH_LEVELS, true) ? t('contracts.vr_x_modification', $lvl($mod)) : '',
            ]), $note('unauthorized_disclosure_justification'));
        }
        if ((int)$v['sox_record_count'] > 0) $add('sox', [t('contracts.vr_x_sox_records', $num($v['sox_record_count']))]);
        if ((string)$v['vendor_tier'] === '1') $add('tier1');

        // External security rating: a D or F grade.
        if ((int)$v['current_srs_score'] > 0) {
            try {
                if (!class_exists('SRSService')) require_once __DIR__ . '/SRSService.php';
                $grade = (new SRSService())->calculateGrade((int)$v['current_srs_score']);
                if (in_array(strtoupper(substr($grade, 0, 1)), ['D', 'F'], true)) {
                    $add('weak_security', [t('contracts.vr_x_score', (string)(int)$v['current_srs_score'], $grade)]);
                }
            } catch (Throwable $e) { /* no grade configured: say nothing */ }
        }

        // Open breach alerts naming this vendor (last 12 months).
        try {
            foreach ($db->fetchAll("SELECT title, created_at FROM cyber_breach_alerts
                                     WHERE status NOT IN ('resolved', 'dismissed', 'rejected', 'false_positive')
                                       AND created_at >= (UTC_TIMESTAMP() - INTERVAL 365 DAY)
                                       AND JSON_VALID(affected_vendor_ids) AND JSON_CONTAINS(affected_vendor_ids, :vid)
                                     ORDER BY created_at DESC LIMIT 3", [':vid' => (string)(int)$v['id']]) as $b) {
                $add('breach', [t('contracts.vr_x_breach', mb_substr((string)$b['title'], 0, 160), substr((string)$b['created_at'], 0, 10))]);
            }
        } catch (Throwable $e) { /* table absent on old installs */ }

        // Vendor privacy review of its policy (high privacy or sharing risk).
        $dom = function_exists('normalizeVendorDomain') ? normalizeVendorDomain((string)$v['vendor_domain']) : '';
        if ($dom !== '') {
            try {
                $pr = $db->fetchOne("SELECT privacy_risk, sharing_risk FROM vendor_privacy_reviews WHERE domain = :d AND status = 'ok' LIMIT 1", [':d' => $dom]);
                if ($pr && (strcasecmp((string)$pr['privacy_risk'], 'High') === 0 || strcasecmp((string)$pr['sharing_risk'], 'High') === 0)) {
                    $add('privacy_policy', [t('contracts.vr_x_privacy', (string)$pr['privacy_risk'], (string)$pr['sharing_risk'])]);
                }
            } catch (Throwable $e) { /* table absent */ }
        }

        $ordered = [];
        foreach (self::FACTORS as $k) if (isset($f[$k])) $ordered[$k] = $f[$k];
        return ['vendor_id' => (int)$v['id'], 'vendor_name' => (string)$v['vendor_name'], 'factors' => $ordered];
    }

    /**
     * Required protections: active playbook clauses (for the contract type)
     * that any of the vendor's risks trigger, with their status in the review
     * result (null = not reviewed). Worst first.
     */
    public static function protections(array $profile, array $playbook, ?array $review, array $added = [], int $reviewedVersionNo = 0): array
    {
        $have = array_keys($profile['factors'] ?? []);
        if (!$have) return [];
        $found = [];
        foreach (($review['clauses'] ?? []) as $cl) if (is_array($cl) && isset($cl['key'])) $found[(string)$cl['key']] = $cl;
        $out = [];
        foreach ($playbook as $pb) {
            if (empty($pb['is_active'])) continue;
            $because = array_values(array_intersect(self::triggers($pb), $have));
            if (!$because) continue;
            $cl = $found[$pb['clause_key']] ?? null;
            $status = $cl ? (string)$cl['status'] : 'not_checked';
            $out[] = [
                'key' => (string)$pb['clause_key'], 'title' => (string)$pb['title'], 'severity' => (string)$pb['severity'],
                'because' => $because, 'status' => $status, 'verified' => $cl ? !empty($cl['verified']) : true,
                'paragraphs' => $cl['paragraphs'] ?? [], 'analysis' => (string)($cl['analysis'] ?? ''),
                'suggestion' => (string)($cl['suggestion'] ?? ''), 'quote' => (string)($cl['quote'] ?? ''),
                'preferred' => (string)$pb['preferred'], 'fallback' => (string)$pb['fallback'], 'red_line' => (string)$pb['red_line'],
                'model_clause' => (string)($pb['model_clause'] ?? ''), 'added_in' => 0,
            ];
        }
        // Added as a tracked change after the reviewed version: waiting on the vendor.
        foreach ($out as &$o) {
            $in = (int)($added[$o['key']] ?? 0);
            if ($in > $reviewedVersionNo && !in_array($o['status'], ['meets', 'fallback'], true)) { $o['status'] = 'added'; $o['added_in'] = $in; }
        }
        unset($o);
        $sevRank = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($out, fn($a, $b) => [self::STATUS_RANK[$a['status']] ?? 2, $sevRank[$a['severity']] ?? 1]
                               <=> [self::STATUS_RANK[$b['status']] ?? 2, $sevRank[$b['severity']] ?? 1]);
        return $out;
    }

    private const OUR_TERMS = ['Customer', 'Client', 'Buyer', 'Purchaser', 'Licensee', 'Subscriber'];
    private const THEIR_TERMS = ['Supplier', 'Vendor', 'Service Provider', 'Provider', 'Contractor', 'Consultant', 'Licensor', 'Seller'];

    /** Defined terms that never name a party. */
    private const NOT_A_PARTY = '/^(?:part(?:y|ies)|(?:this |the )?(?:master )?(?:services? )?agreement|msa|sow|dpa|effective date|affiliates?|services?|term|exhibit.*|schedule.*)$/i';

    /** A company name without its legal form: "ACME Cloud, Inc." gives "acme cloud". */
    private static function bareName(string $name): string
    {
        $n = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}&]+/u', ' ', $name) ?? ''));
        return trim(preg_replace('/(?:\s+(?:inc|incorporated|llc|ltd|limited|corp|corporation|company|co|gmbh|plc|llp|lp|ag|sa|bv|pty))+$/u', '', $n) ?? $n);
    }

    /**
     * Terms the opening paragraphs define for the parties, such as: ACME Cloud, Inc. ("ACME").
     * Returns [[term, the text naming the party], ...].
     */
    private static function definedParties(array $paragraphs): array
    {
        $open = mb_substr(implode("\n", array_map('strval', array_slice($paragraphs, 0, 25))), 0, 8000);
        if (!preg_match_all('/\(([^()]{2,200})\)/u', $open, $m, PREG_OFFSET_CAPTURE)) return [];
        $out = []; $from = 0;
        foreach ($m[1] as $i => [$inner, $at]) {
            if (!preg_match_all('/["\x{201C}\x{201D}]([^"\x{201C}\x{201D}]{2,40})["\x{201D}]/u', $inner, $q)) continue;
            $before = mb_substr(mb_scrub(substr($open, $from, $m[0][$i][1] - $from), 'UTF-8'), -300);
            $from = $m[0][$i][1] + strlen($m[0][$i][0]);
            $terms = array_values(array_filter(array_map([self::class, 'cleanTerm'], $q[1]), fn($t) => $t !== '' && !preg_match(self::NOT_A_PARTY, $t)));
            if (!$terms) continue;
            // ("ACME" or the "Supplier"): the role is the term the clauses use.
            $role = array_values(array_intersect($terms, self::OUR_TERMS, self::THEIR_TERMS)) ?: array_values(array_intersect($terms, array_merge(self::OUR_TERMS, self::THEIR_TERMS)));
            $out[] = [$role[0] ?? $terms[0], ' ' . trim(mb_strtolower(preg_replace('/[^\p{L}\p{N}&]+/u', ' ', $before) ?? '')) . ' '];
        }
        return $out;
    }

    /**
     * The defined terms the document uses for us and for the vendor. The vendor's (or our own) name next to a term
     * defined in the opening decides; then the usual role words, a defined one before one only mentioned. A side the
     * document does not settle is "Customer" / "Supplier" with us_known / them_known false.
     */
    public static function partyTerms(array $paragraphs, array $vendorNames = [], string $ourName = ''): array
    {
        $defs = self::definedParties($paragraphs);
        $named = function (array $names) use ($defs): ?int {
            foreach (array_filter(array_map([self::class, 'bareName'], $names), fn($n) => mb_strlen($n) >= 2) as $n) {
                foreach ($defs as $i => [, $who]) if (str_contains($who, " $n ")) return $i;
            }
            return null;
        };
        $iThem = $named($vendorNames); $iUs = $named([$ourName]);
        if ($iUs !== null && $iUs === $iThem) $iUs = $iThem = null;
        // Two parties are defined and one is known: the other is the other one.
        $firms = array_keys(array_filter($defs, fn($d) => preg_match('/ (?:inc|incorporated|llc|ltd|limited|corp|corporation|company|gmbh|plc|llp|lp|ag|bv|pty) /', $d[1])));
        if (count($firms) === 2) {
            if ($iUs === null && $iThem !== null && in_array($iThem, $firms, true)) $iUs = array_values(array_diff($firms, [$iThem]))[0];
            elseif ($iThem === null && $iUs !== null && in_array($iUs, $firms, true)) $iThem = array_values(array_diff($firms, [$iUs]))[0];
        }
        // Neither name is on record: two companies, and one alone carries a role word ("Client"). It settles both sides.
        if (count($firms) === 2 && $iUs === null && $iThem === null) {
            $role = fn(array $words) => array_values(array_filter($firms, fn($i) => in_array($defs[$i][0], $words, true)));
            [$ours, $theirs] = [$role(self::OUR_TERMS), $role(self::THEIR_TERMS)];
            if (count($ours) === 1) [$iUs, $iThem] = [$ours[0], array_values(array_diff($firms, $ours))[0]];
            elseif (!$ours && count($theirs) === 1) [$iThem, $iUs] = [$theirs[0], array_values(array_diff($firms, $theirs))[0]];
        }
        $us = $iUs !== null ? $defs[$iUs][0] : ''; $them = $iThem !== null ? $defs[$iThem][0] : '';
        if ($us !== '' && $us === $them) $us = $them = '';
        $text = implode("\n", array_map('strval', $paragraphs));
        $pick = function (array $cands, string $default) use ($text) {
            $best = $default; $bestScore = 0;
            foreach ($cands as $t) {
                $q = preg_quote($t, '/');
                $defined = preg_match('/["\x{201C}]' . $q . '["\x{201D}]/u', $text) ? 1000 : 0;
                $uses = preg_match_all('/\b' . $q . '\b/u', $text);
                $score = $uses ? $defined + $uses : 0;
                if ($score > $bestScore) { $best = $t; $bestScore = $score; }
            }
            // Mentioned once or twice only ("our vendors"): not a term the document uses for a party.
            return [$best, $bestScore >= 3];
        };
        $usKnown = $us !== ''; $themKnown = $them !== '';
        if (!$usKnown) [$us, $usKnown] = $pick(array_values(array_diff(self::OUR_TERMS, [$them])), 'Customer');
        if (!$themKnown) [$them, $themKnown] = $pick(array_values(array_diff(self::THEIR_TERMS, [$us])), 'Supplier');
        return ['us' => $us, 'them' => $them, 'us_known' => $usKnown, 'them_known' => $themKnown];
    }

    /** A clean defined term from a form ('' when unusable). */
    public static function cleanTerm(string $t): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', $t) ?? '');
        return preg_match('/^[\p{L}][\p{L}\p{N} .&\'-]{0,39}$/u', $t) ? $t : '';
    }

    /** The playbook's standard clause for this document ('' when it has none). */
    public static function clauseText(array $pb, array $terms): string
    {
        $tpl = trim((string)($pb['model_clause'] ?? ''));
        if ($tpl === '') return '';
        return strtr($tpl, ['{Customer}' => $terms['us'] ?? 'Customer', '{Supplier}' => $terms['them'] ?? 'Supplier']);
    }

    /**
     * A playbook position as guidance for this document, with the names its clauses use for the parties. A name that is
     * not a role ("Acme") replaces "the supplier" only: "a supplier" and "No supplier indemnity" stay as written.
     */
    public static function guidance(string $text, array $terms): string
    {
        $map = ['{Customer}' => $terms['us'] ?? 'Customer', '{Supplier}' => $terms['them'] ?? 'Supplier'];
        $text = strtr($text, $map);
        if (!empty($terms['us_known'])) $text = preg_replace('/\bCustomer\b/u', addcslashes($terms['us'], '\\$'), $text) ?? $text;
        if (empty($terms['them_known']) || $terms['them'] === 'Supplier') return $text;
        $words = in_array($terms['them'], self::THEIR_TERMS, true) ? '/\b[Ss]upplier\b/u' : '/\b[Tt]he supplier\b|\bSupplier\b/u';
        return preg_replace($words, addcslashes($terms['them'], '\\$'), $text) ?? $text;
    }

    /**
     * Everything the contract page needs: the profile, the required
     * protections (status from the most recent completed AI review of any
     * version; clauses added as tracked changes since then show as "added"),
     * the newest version, the document's paragraphs and defined terms.
     */
    public static function forContract(Database $db, ContractService $svc, ContractReviewService $ai, array $contract): array
    {
        $cid = (int)$contract['id'];
        $versions = $svc->versions($cid);
        $newest = $versions[0] ?? null;
        $out = ['profile' => null, 'prot' => [], 'gaps' => [], 'review' => null, 'review_version_no' => 0,
                'newest' => $newest, 'paras' => [], 'terms' => ['us' => 'Customer', 'them' => 'Supplier', 'us_known' => false, 'them_known' => false]];
        $out['profile'] = self::profile($db, $contract['vendor_request_id'] ? (int)$contract['vendor_request_id'] : null);
        // A risk of the contract itself: it renews automatically.
        if ($out['profile'] && in_array((string)($contract['renewal_type'] ?? ''), ['auto', 'evergreen'], true)) {
            $out['profile']['factors']['auto_renewal'] = ['key' => 'auto_renewal', 'facts' => [t('contracts.vr_x_renewal_' . $contract['renewal_type'])], 'note' => ''];
        }
        if (!$out['profile'] || !$out['profile']['factors']) return $out;
        if ($newest) {
            try {
                $out['paras'] = array_values(array_filter(array_map('strval', $svc->versionText($svc->version($cid, (int)$newest['id']) ?? [], 'accepted')), fn($t) => trim($t) !== ''));
            } catch (Throwable $e) { $out['paras'] = []; }
            $out['terms'] = self::partyTerms($out['paras'], [(string)($contract['vendor_name'] ?? ''), (string)($contract['counterparty_name'] ?? '')],
                                               (string)getAppConfig('company_name', ''));
        }
        if (ContractReviewService::optionOn()) {
            $latest = $ai->latestByVersion($cid);
            $gone = $svc->droppedVersions($cid);
            foreach ($versions as $v) {
                if (in_array((int)$v['version_no'], $gone, true)) continue; // a restore left this text behind
                $lr = $latest[(int)$v['id']] ?? null;
                if ($lr && $lr['status'] === 'completed') {
                    $out['review'] = $ai->get($cid, (int)$lr['id']);
                    $out['review_version_no'] = (int)$v['version_no'];
                    break;
                }
            }
        }
        $out['prot'] = self::protections($out['profile'], $ai->playbook(true, (string)$contract['contract_type']),
                                         $out['review']['result'] ?? null, $svc->protectionsAdded($cid), $out['review_version_no']);
        $out['gaps'] = array_values(array_filter($out['prot'], [self::class, 'isGap']));
        $out['prot'] = self::withDrafts($out['prot'], $svc->draftsByClause($cid), $newest ? (int)$newest['version_no'] : 0,
                                        $ai->pendingDrafts($cid));
        return $out;
    }

    /**
     * Where each protection stands for legal: 'todo', 'progress' (added and waiting on the vendor, AI edits drafted on
     * the newest version and not applied yet, or the draft found nothing to change) or 'done' (meets or fallback).
     * A draft on an older version counts only while it still fits ($waiting, see pendingDrafts()).
     */
    public static function withDrafts(array $prot, array $drafts, int $newestNo, array $waiting = []): array
    {
        foreach ($prot as &$p) {
            $d = $drafts[$p['key']] ?? null;
            $p['draft'] = ($d && (($d['version'] === $newestNo && !$d['edits']) || isset($waiting[$p['key']])) && !$d['applied'] && $p['status'] !== 'added'
                           && !in_array($p['status'], ['meets', 'fallback'], true)) ? $d : null;
            if (in_array($p['status'], ['meets', 'fallback'], true)) $p['phase'] = 'done';
            elseif ($p['draft'] || $p['status'] === 'added') $p['phase'] = 'progress';
            else $p['phase'] = 'todo';
        }
        unset($p);
        return $prot;
    }

    /** Protections not in the document yet (missing, below the playbook or not checked) and not drafted. */
    public static function addable(array $p): bool
    {
        // A clause with an AI draft waiting on the newest version is handled there, not added a second time.
        return !in_array($p['status'], ['meets', 'fallback', 'added'], true) && empty($p['draft']);
    }

    /** The default wording to add: the playbook's standard clause, else the AI review's suggestion. */
    public static function defaultWording(array $p, array $terms): string
    {
        $t = self::clauseText($p, $terms);
        return $t !== '' ? $t : trim((string)$p['suggestion']);
    }

    /** True when a protection is missing or below the fallback in the document. */
    public static function isGap(array $p): bool
    {
        return in_array($p['status'], ['missing', 'deviates'], true);
    }

    /** The profile as trusted context for the AI review (English, no free text from the vendor record). */
    public static function forPrompt(?array $profile): array
    {
        $out = [];
        foreach (($profile['factors'] ?? []) as $k => $f) {
            // Breach alert titles come from outside feeds: never sent as trusted context.
            $out[] = ['risk' => self::PROMPT_LABELS[$k] ?? $k] + ($f['facts'] && $k !== 'breach' ? ['detail' => implode('; ', $f['facts'])] : []);
        }
        return $out;
    }

    /** English labels of the given factor keys (for the AI prompt). */
    public static function promptLabels(array $keys): array
    {
        return array_values(array_map(fn($k) => self::PROMPT_LABELS[$k] ?? $k, $keys));
    }
}
