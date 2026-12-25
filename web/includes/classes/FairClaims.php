<?php
/**
 * FairClaims: what is known about a vendor's controls at a moment, one claim for each finding, and which of them may count.
 *
 * Claims come from completed questionnaires, certificates and ratings (read, never changed) and from what a person
 * records. Recorded claims are only ever added: a correction, a withdrawal or a decision is a new row. Two times are kept
 * apart: observed_at (when it was so) and known_at (when we learned of it), so that a past moment can be read again.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairClaims
{
    /** Which question answers which control. Part of every snapshot: raise it when CONTROLS or QUESTIONS change. */
    public const MAP_VERSION = 'fair-map/1';
    public const FAMILIES = ['assessment', 'certificate', 'rating', 'scan', 'test'];
    public const CONTROLS = ['mfa' => 1, 'least_privilege' => 1, 'encryption_rest' => 1, 'encryption_transit' => 1, 'incident_plan' => 1, 'vulnerability_tests' => 1,
        'penetration_tests' => 1, 'patching' => 1, 'awareness' => 1, 'firewall' => 1, 'security_policy' => 1, 'continuity_plan' => 1, 'recovery_plan' => 1,
        'restore_test' => 1, 'iso_27001' => 1, 'outside_rating' => 1, 'outside_scan' => 1];
    private const QUESTIONS = ['tier-2-vendor' => ['security awareness training' => 'awareness', 'use a firewall' => 'firewall', 'applying security patches' => 'patching',
            'information security policy' => 'security_policy'],
        'iso-27001-2022' => ['documented information security policy' => 'security_policy', 'security awareness training program' => 'awareness', 'encrypted at rest' => 'encryption_rest',
            'encrypted in transit' => 'encryption_transit', 'principle of least privilege' => 'least_privilege', 'multi-factor authentication' => 'mfa',
            'incident response plan' => 'incident_plan', 'vulnerability assessment' => 'vulnerability_tests', 'penetration testing' => 'penetration_tests',
            'business continuity plan' => 'continuity_plan', 'disaster recovery plan' => 'recovery_plan']];

    public function __construct(private Database $db, private Encryption $encryption) {}

    /**
     * Every claim about a vendor, whatever its date. 'gaps' names the families whose past can no longer be read.
     *
     * @return array{claims:array,gaps:array} times in UTC
     */
    public function collect(int $vendorId, string $asOf): array
    {
        $utc = fn($t): ?string => $t ? gmdate('Y-m-d H:i:s', strtotime((string)$t)) : null; // PHP writes these in application time; what the database fills in itself is UTC
        $claims = $gaps = []; $source = SrsRatingProviders::active($this->db);
        if (($this->db->fetchOne('SELECT config_value FROM app_config WHERE config_key = ?', [$source . '_enabled'])['config_value'] ?? '0') !== '1') $source = ''; // no outside rating in use
        $base = ['service' => '', 'supersedes' => null, 'event' => 'claim', 'valid_from' => null, 'valid_until' => null, 'verified' => true, 'covers' => null];
        foreach ($this->db->fetchAll("SELECT va.id, va.completed_at, va.first_completed_at, t.slug FROM vendor_assessments va JOIN assessment_templates t ON t.id = va.template_id
                WHERE va.vendor_request_id = ? AND va.status = 'completed' AND va.completed_at IS NOT NULL ORDER BY va.id", [$vendorId]) as $a) {
            $done = $utc($a['completed_at']); $before = [];
            if ($a['first_completed_at'] && $asOf >= $utc($a['first_completed_at']) && $asOf < $done) $gaps[] = 'assessment'; // completed again since
            foreach ($this->db->fetchAll('SELECT question_id, old_value, old_since, replaced_at FROM vendor_answer_versions WHERE assessment_id = ? ORDER BY id', [$a['id']]) as $v) {
                if ($v['replaced_at'] >= $done) $before[$v['question_id']][] = $v; elseif ($asOf < $done) $gaps[] = 'assessment'; // completed a second time
            }
            foreach ($this->db->fetchAll('SELECT q.id, q.question_text, r.response_value, r.created_at, r.updated_at FROM vendor_assessment_responses r JOIN assessment_questions q ON q.id = r.question_id
                    WHERE r.assessment_id = ? ORDER BY q.id', [$a['id']]) as $q) {
                foreach (self::QUESTIONS[$a['slug']] ?? [] as $words => $control) {
                    if (stripos($q['question_text'], $words) === false) continue;
                    // One claim for each answer it had since the questionnaire was completed, each known from its own moment
                    $id = "assessment:{$a['id']}:{$q['id']}"; $from = $done; $n = 0;
                    $say = function (?string $value) use (&$claims, &$from, &$n, $id, $control, $a, $q, $base): void {
                        $claims[] = ['id' => $n ? "$id:$n" : $id, 'root' => $n ? "$id:$n" : $id, 'control' => $control, 'family' => 'assessment', 'finding' => self::answer((string)$value),
                            'observed_at' => $from, 'known_at' => $from, 'observation' => "template:{$a['slug']}:{$q['id']}"] + $base; $n++;
                    };
                    // Changed without the one before being kept (by an older version): what it said until then is not known
                    $lost = function (?string $changed) use (&$from, &$gaps, $done, $asOf): void { if ($changed > $done) { $from = $changed; if ($asOf >= $done && $asOf < $changed) $gaps[] = 'assessment'; } };
                    foreach ($before[$q['id']] ?? [] as $i => $v) { if (!$i) $lost($v['old_since']); $say($v['old_value']); $from = $v['replaced_at']; }
                    if (!$n) $lost($q['updated_at'] === $q['created_at'] ? $q['updated_at'] : $utc($q['updated_at'])); // the database fills both in UTC
                    $say($q['response_value']);
                    break;
                }
            }
        }
        $certificates = (new CertificateEvidence($this->db))->claims($vendorId); $claims = array_merge($claims, $certificates['claims']); if ($certificates['gap']) $gaps[] = 'certificate';
        if ($this->db->fetchOne("SELECT id FROM vendor_assessments WHERE vendor_request_id = ? AND status <> 'completed' AND completed_at IS NOT NULL LIMIT 1", [$vendorId])) $gaps[] = 'assessment'; // opened again
        foreach ([['vendor_srs_scores', 'rating', 'outside_rating', 'source, max_score'], ['vendor_shodan_scores', 'scan', 'outside_scan', "'scanner' AS source, 100 AS max_score, coverage"]] as [$table, $family, $control, $scale]) {
            $rows = $this->db->fetchAll("SELECT id, score, scored_at, $scale FROM $table WHERE vendor_onboarding_id = ? ORDER BY scored_at, id", [$vendorId]);
            // Only the newest scores are kept: a moment before the oldest one of a full list cannot be read again
            if (count($rows) >= 10 && $utc($rows[0]['scored_at']) > $asOf) $gaps[] = $family;
            // The scanner's past scores are worked out again when its rules or a waiver change
            if ($family === 'scan' && $rows && $utc($rows[0]['scored_at']) <= $asOf) $gaps[] = $family;
            // A source that is switched off says nothing about today. For a past day it counts when it still gave scores after that day.
            $live = array_filter($rows, fn($r) => $family === 'scan' || ($source !== '' && in_array((string)$r['source'], ['', $source], true)));
            $past = $asOf < gmdate('Y-m-d H:i:s', time() - 60);
            if ($past && ($gone = array_diff_key($rows, $live)) && max(array_map(fn($r) => $utc($r['scored_at']), $gone)) <= $asOf) $gaps[] = $family;
            foreach ($rows as $k => $r) $claims[] = ['off' => !$past && !isset($live[$k]), 'id' => "$table:{$r['id']}", 'root' => "$table:{$r['id']}", 'control' => $control, 'family' => $family, 'observed_at' => $utc($r['scored_at']),
                'known_at' => $utc($r['scored_at']), 'observation' => $family . ':' . $r['source'], 'series' => (string)$r['source']] + (isset($r['coverage']) && (int)$r['coverage'] < ShodanClient::MIN_COVERAGE ? ['finding' => 'unknown', 'state' => 'NOT_ENOUGH'] : self::score($r['score'], $r['max_score'], $family)) + $base;
        }
        foreach ($this->db->fetchAll('SELECT * FROM fair_claims WHERE vendor_request_id = ? ORDER BY known_at, id', [$vendorId]) as $r) {
            if (self::ofCertificate($r) && (int)$r['verified'] !== 2) $r['verified'] = 0; // from before certificates were confirmed by certain people only
            $claims[] = ['id' => 'claim:' . $r['id'], 'root' => $r['root'], 'control' => $r['control'], 'family' => $r['family'], 'finding' => $r['finding'], 'service' => $r['service'],
                'observed_at' => $r['observed_at'], 'known_at' => $r['known_at'], 'valid_from' => $r['valid_from'], 'valid_until' => $r['valid_until'], 'verified' => (bool)$r['verified'],
                'covers' => null, 'event' => $r['event'], 'supersedes' => $r['supersedes'] ?: null, 'observation' => $r['supersedes'] ? null : 'claim:' . $r['id']];
        }
        return ['claims' => $claims, 'gaps' => $gaps];
    }

    /** Does the claim speak of a certificate? The caller lets only those who confirm certificates mark one as checked (2). */
    public static function ofCertificate(array $c): bool
    {
        return $c['event'] === 'claim' && ($c['family'] === 'certificate' || $c['control'] === 'iso_27001');
    }

    /** 'good', 'weak' or 'unknown'. Only a plain answer is one. */
    public static function answer(string $v): string
    {
        $v = trim($v);
        if (preg_match('/^(yes(,.*)?|in place|always)$/i', $v)) return 'good';
        return preg_match('/^(no|not in place|never)$/i', $v) ? 'weak' : 'unknown';
    }

    /** A score with the scale it was taken on: the state says why it says nothing. A 0 is a value; missing is not a 0. */
    public static function score(mixed $score, mixed $max, string $family = 'rating'): array
    {
        if ($score === null || $score === '') return ['finding' => 'unknown', 'state' => 'MISSING'];
        if ($max === null || (int)$max <= 0) return ['finding' => 'unknown', 'state' => 'UNKNOWN_SCALE', 'value' => (int)$score];
        if ((int)$score < 0 || (int)$score > (int)$max) return ['finding' => 'unknown', 'state' => 'INVALID_RANGE', 'value' => (int)$score];
        if ((int)$score === 0 && $family === 'rating') return ['finding' => 'unknown', 'state' => 'NOT_SCORED', 'value' => 0]; // the sources give 0 before the first rating
        $grade = ScoreGrade::forPercent((int)round((int)$score / (int)$max * 100));
        return ['finding' => match ($grade) { 'A', 'B' => 'good', 'C' => 'unknown', default => 'weak' }, 'state' => 'OBSERVED', 'value' => (int)$score, 'max' => (int)$max, 'grade' => $grade];
    }

    /**
     * Which claims count for a service at a moment, and why the others do not. Pure: the same claims and moment give the
     * same answer in any order.
     *
     * @return array{used:array,left_out:array,conflicts:array,findings:array} findings: control|family => good or weak
     */
    public static function resolve(array $claims, string $service, string $asOf): array
    {
        usort($claims, fn($a, $b) => strcmp($a['known_at'], $b['known_at']) ?: strcmp($a['id'], $b['id']));
        $leftOut = []; $service = mb_strtolower(trim($service)); $byId = [];
        // 1. What was known then. A correction made later says nothing about what we knew before it.
        foreach ($claims as $c) if ($c['known_at'] <= $asOf && $c['observed_at'] <= $asOf) $byId[$c['id']] = $c;
        // 2. Corrections and withdrawals, before anything else: an invalid claim must not come back through a filter
        $decided = [];
        foreach ($byId as $id => $c) {
            if ($c['event'] === 'decision') { $decided[] = $c; unset($byId[$id]); continue; }
            if ($c['supersedes'] === null) continue;
            // A correction stands where the corrected one stood, so that an older answer does not come back beside it. After a
            // withdrawal the older one is again the newest that was really observed.
            if ($c['event'] === 'claim' && ($old = $byId[$c['supersedes']] ?? null)) $byId[$id] = ['observation' => $old['observation'] ?? null, 'observed_at' => max($c['observed_at'], $old['observed_at'])] + $c;
            if (isset($byId[$c['supersedes']])) { $leftOut[$c['supersedes']] = $c['event'] === 'withdrawal' ? 'WITHDRAWN' : 'CORRECTED'; unset($byId[$c['supersedes']]); }
            if ($c['event'] === 'withdrawal') unset($byId[$id]);
        }
        // 3. The newest answer to the same question or the newest score of the same source replaces the one before
        $newest = [];
        foreach ($byId as $id => $c) if (!empty($c['observation'])) {
            $k = $c['observation']; $old = $newest[$k] ?? null;
            if ($old === null || [$byId[$old]['observed_at'], $old] < [$c['observed_at'], $id]) { if ($old !== null) $leftOut[$old] = 'NEWER_ANSWER'; $newest[$k] = $id; } else $leftOut[$id] = 'NEWER_ANSWER';
        }
        // 4. Scope, dates and proof
        $day = self::localDay($asOf);
        foreach ($byId as $id => $c) {
            if (isset($leftOut[$id])) continue;
            $why = match (true) {
                !empty($c['off']) => 'SWITCHED_OFF',
                $c['service'] !== '' && mb_strtolower($c['service']) !== $service => 'OTHER_SERVICE',
                ($c['finding'] ?? 'unknown') === 'unknown' => ($c['state'] ?? '') === 'OBSERVED' ? 'MIDDLE_GRADE' : ($c['state'] ?? 'NO_CLEAR_ANSWER'),
                $c['valid_from'] !== null && $c['valid_from'] > $day => 'NOT_STARTED',
                $c['valid_until'] !== null && $c['valid_until'] < $day => 'EXPIRED', // its last day still counts
                $c['family'] === 'certificate' && $c['valid_until'] === null => 'NO_EXPIRY',
                $c['family'] === 'certificate' && $c['covers'] === 0 => 'OTHER_SERVICE',
                $c['family'] === 'certificate' && $c['covers'] === null && $c['service'] === '' => 'SCOPE_UNKNOWN',
                !$c['verified'] => 'UNVERIFIED',
                default => null,
            };
            if ($why !== null) $leftOut[$id] = $why;
        }
        // 5. One observation counts once, however often it was filed, translated or summarized. The first one in stands.
        $roots = []; $used = [];
        foreach ($byId as $id => $c) {
            if (isset($leftOut[$id])) continue;
            $k = $c['root'] . '|' . $c['control'];
            if (isset($roots[$k])) { $leftOut[$id] = 'SAME_OBSERVATION'; continue; }
            $roots[$k] = true; $used[$id] = $c;
        }
        // 6. Good and weak for the same control: open until a person decides it, for these very claims
        $conflicts = []; $byControl = [];
        foreach ($used as $id => $c) $byControl[$c['control']][$c['finding']][] = $id;
        foreach ($byControl as $control => $f) {
            if (count($f) < 2) continue;
            $about = array_merge($f['good'], $f['weak']); sort($about); $answer = null;
            foreach ($decided as $d) if ($d['control'] === $control && $d['root'] === self::about($about) && ($d['service'] === '' || mb_strtolower($d['service']) === $service)) $answer = $d;
            $conflicts[] = ['control' => $control, 'claims' => $about, 'decided' => $answer ? $answer['finding'] : null];
            foreach ($f as $finding => $ids) foreach ($ids as $id) {
                if ($answer ? $finding !== $answer['finding'] : $finding === 'good') { $leftOut[$id] = $answer ? 'DECIDED_AGAINST' : 'CONFLICT_OPEN'; unset($used[$id]); }
            }
        }
        $findings = [];
        foreach ($used as $c) $findings[$c['control'] . '|' . $c['family']][] = $c['finding'];
        foreach ($findings as $k => $list) $findings[$k] = in_array('weak', $list, true) ? 'weak' : 'good';
        ksort($findings); ksort($leftOut);
        return ['used' => array_values($used), 'left_out' => $leftOut, 'conflicts' => $conflicts, 'findings' => $findings];
    }

    /** The words a person wrote with a recorded claim. */
    public function note(string $id): string
    {
        $r = str_starts_with($id, 'claim:') ? $this->db->fetchOne('SELECT note FROM fair_claims WHERE id = ?', [(int)substr($id, 6)]) : null;
        return !empty($r['note']) ? (string)$this->encryption->decrypt($r['note']) : '';
    }

    /** The name of a disagreement: a new claim makes a new one, which an old decision does not settle. */
    public static function about(array $ids): string
    {
        sort($ids, SORT_STRING);
        return 'about:' . substr(hash('sha256', implode('|', $ids)), 0, 40);
    }

    private static function localDay(string $utc): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d');
    }

    /** The chance of weak controls for a scenario with evidence, with the effect of each finding. Null for any other scenario. */
    public static function weigh(array $rate, array $findings): ?array
    {
        if (($rate['kind'] ?? '') !== 'evidence') return null;
        $ratios = $effects = [];
        foreach ($rate['effects'] as $e) {
            $applies = ($findings[$e['control'] . '|' . $e['family']] ?? null) === $e['finding'];
            $effects[] = $e + ['applies' => $applies];
            if ($applies) $ratios[] = $e['ratio'];
        }
        return ['prior' => $rate['prior'], 'weak' => FairScenario::posterior($rate['prior'], $ratios), 'effects' => $effects];
    }

    /**
     * What a person enters about a control, checked. 'relation' says how it stands to an earlier claim: new, a copy of the
     * same observation, a correction of it, or its withdrawal; 'decision' settles an open disagreement.
     *
     * @return array{row:?array,errors:array}
     */
    public function check(int $vendorId, array $in, string $service = ''): array
    {
        $errors = []; $get = fn(string $k): string => is_scalar($in[$k] ?? null) ? trim((string)$in[$k]) : '';
        $relation = $get('relation') ?: 'new'; $known = array_column($this->collect($vendorId, gmdate('Y-m-d H:i:s'))['claims'], null, 'id'); $old = $known[$get('about')] ?? null;
        $row = ['service' => mb_substr($get('service'), 0, 120), 'root' => '', 'control' => $get('control'), 'family' => $get('family'), 'finding' => $get('finding'), 'event' => 'claim', 'supersedes' => null,
            'verified' => $get('verified') === '1', 'note' => mb_substr($get('note'), 0, 2000)];
        if ($relation === 'decision') {
            foreach (self::resolve(array_values($known), $service, gmdate('Y-m-d H:i:s'))['conflicts'] as $c) if ($c['control'] === $row['control'] && self::about($c['claims']) === $get('about')) $row['root'] = $get('about');
            $row = ['event' => 'decision', 'family' => 'test', 'service' => $service, 'verified' => true] + $row;
            if ($row['root'] === '') $errors[] = ['about', 'required'];
        } elseif ($relation !== 'new') {
            if (!$old || $old['event'] !== 'claim' || !in_array($relation, ['copy', 'correction', 'withdrawal'], true)) return ['row' => null, 'errors' => [['about', 'required']]];
            $row['root'] = $old['root']; $row['control'] = $old['control'];
            if ($relation !== 'copy') $row['supersedes'] = $old['id'];
            if ($relation === 'withdrawal') $row = ['event' => 'withdrawal', 'family' => $old['family'], 'finding' => $old['finding'], 'service' => $old['service']] + $row;
        }
        if (in_array($relation, ['decision', 'withdrawal'], true) && $row['note'] === '') $errors[] = ['note', 'required'];
        if (!isset(self::CONTROLS[$row['control']])) $errors[] = ['control', 'required'];
        if (!in_array($row['family'], self::FAMILIES, true)) $errors[] = ['family', 'required'];
        if ($relation !== 'withdrawal' && !in_array($row['finding'], ['good', 'weak'], true)) $errors[] = ['finding', 'required'];
        foreach (['observed_on', 'valid_from', 'valid_until'] as $k) {
            $v = $get($k); $d = $v === '' ? null : DateTime::createFromFormat('!Y-m-d', $v);
            if ($v !== '' && (!$d || $d->format('Y-m-d') !== $v)) { $errors[] = [$k, 'not_a_date']; continue; }
            if ($k !== 'observed_on') { $row[$k] = $v ?: null; continue; }
            if ($d && $d->getTimestamp() > time()) $errors[] = [$k, 'in_future'];
            elseif ($d) $row['observed_at'] = gmdate('Y-m-d H:i:s', $d->getTimestamp());
        }
        if (($row['valid_from'] ?? null) && ($row['valid_until'] ?? null) && $row['valid_until'] < $row['valid_from']) $errors[] = ['valid_until', 'out_of_range'];
        return ['row' => $errors ? null : $row, 'errors' => $errors];
    }

    /** Add one row that check() let through; nothing here changes or removes one. */
    public function add(int $vendorId, array $row, int $userId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $id = (int)$this->db->insert('fair_claims', ['vendor_request_id' => $vendorId, 'service' => $row['service'], 'root' => $row['root'] ?: 'new', 'control' => $row['control'], 'family' => $row['family'],
            'finding' => $row['finding'], 'event' => $row['event'], 'supersedes' => $row['supersedes'], 'observed_at' => $row['observed_at'] ?? $now, 'known_at' => $now, 'valid_from' => $row['valid_from'] ?? null,
            'valid_until' => $row['valid_until'] ?? null, 'verified' => !$row['verified'] ? 0 : (self::ofCertificate($row) ? 2 : 1), 'note' => $row['note'] !== '' ? $this->encryption->encrypt($row['note']) : null, 'entered_by' => $userId]);
        if (!$row['root']) $this->db->update('fair_claims', ['root' => 'claim:' . $id], 'id = :id', [':id' => $id]); // its own first observation
        return $id;
    }
}
