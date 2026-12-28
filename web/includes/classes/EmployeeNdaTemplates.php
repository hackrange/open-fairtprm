<?php
/**
 * EmployeeNdaTemplates - the NDA texts Employment Legal approves for employees, each for the states it was reviewed for.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * draft > published > retired | withdrawn. A published revision never changes: an edit is a new draft. A second person
 * of Employment Legal publishes it and states that counsel reviewed it for every state it names.
 */
class EmployeeNdaTemplates
{
    /** Field => [most characters, required in the text]. Everything else in {{ }} is refused. */
    const FIELDS = ['employer' => [200, true], 'employee_name' => [200, true], 'work_state' => [40, true], 'effective_date' => [40, true],
                    'job_title' => [100, false], 'department' => [100, false]];
    const MODES = ['sign', 'comment', 'redline'];
    /** The trade secret notice of 18 U.S.C. 1833(b): a text without it is not published. */
    private const NOTICE = '/1833\s*\(b\)/';
    const STATES = ['AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut',
        'DE' => 'Delaware', 'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana',
        'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan',
        'MN' => 'Minnesota', 'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey',
        'NM' => 'New Mexico', 'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania',
        'RI' => 'Rhode Island', 'SC' => 'South Carolina', 'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia',
        'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming'];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /** The code of a state from whatever single sign-on or a form sends ('tx', 'Texas', 'US-TX'), or ''. */
    public static function state(?string $v): string
    {
        $v = trim((string)$v);
        $code = strtoupper((string)preg_replace('/^US-/i', '', $v));
        if (isset(self::STATES[$code])) return $code;
        return (string)(array_search(strtolower($v), array_map('strtolower', self::STATES), true) ?: '');
    }

    public function get(int $id): ?array
    {
        $r = $this->db->fetchOne("SELECT id, name, revision, based_on_id, status, employer, states, mode, sha256, created_by, created_at, published_by, published_at,
                                         closed_by, closed_at, close_reason FROM employee_nda_templates WHERE id = :i", [':i' => $id]);
        if ($r) $r['states'] = array_values(array_intersect((array)json_decode((string)$r['states'], true), array_keys(self::STATES)));
        return $r ?: null;
    }

    public function all(): array
    {
        return array_map(fn($r) => $this->get((int)$r['id']), $this->db->fetchAll("SELECT id FROM employee_nda_templates ORDER BY name, revision DESC"));
    }

    public function published(): array
    {
        return array_values(array_filter($this->all(), fn($t) => $t['status'] === 'published'));
    }

    /** May an NDA made from this template still be signed in this state? */
    public static function covers(?array $t, string $state): bool
    {
        return $t !== null && in_array($t['status'], ['published', 'retired'], true) && !empty($t['published_by']) && in_array($state, $t['states'], true);
    }

    /** The document, checked against its fingerprint. */
    public function document(int $id): string
    {
        $r = $this->db->fetchOne("SELECT document, sha256 FROM employee_nda_templates WHERE id = :i", [':i' => $id]);
        $b = $r ? (new Encryption())->decryptRaw($r['document']) : null;
        if (!is_string($b) || !hash_equals((string)$r['sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** A new draft; $basedOn: the revision it replaces when published. */
    public function create(?array $c, string $name, string $bytes, string $employer, array $states, string $mode, ?int $basedOn = null): int
    {
        $this->mayDecide($c);
        $base = $basedOn ? $this->get($basedOn) : null;
        if ($basedOn && !$base) throw new InvalidArgumentException('contracts.nda_err_template');
        $name = $base ? (string)$base['name'] : self::line($name, 150);
        if ($name === '') throw new InvalidArgumentException('contracts.nda_err_name');
        $employer = NdaTemplates::text($employer, self::FIELDS['employer'][0]);
        $states = array_values(array_intersect(array_keys(self::STATES), array_filter($states, 'is_string')));
        if (!$states) throw new InvalidArgumentException('employee-nda.err_states');
        if (!in_array($mode, self::MODES, true)) throw new InvalidArgumentException('employee-nda.err_mode');
        self::check($bytes);
        $this->db->beginTransaction();
        try {
            $last = $this->db->fetchOne("SELECT revision FROM employee_nda_templates WHERE name = :n ORDER BY revision DESC LIMIT 1 FOR UPDATE", [':n' => $name]);
            if ($last && !$base) throw new InvalidArgumentException('contracts.nda_err_name_used');
            $id = (int)$this->db->insert('employee_nda_templates', ['name' => $name, 'revision' => (int)($last['revision'] ?? 0) + 1, 'based_on_id' => $basedOn ?: null,
                'employer' => $employer, 'states' => json_encode($states), 'mode' => $mode, 'document' => (new Encryption())->encryptRaw($bytes),
                'sha256' => hash('sha256', $bytes), 'created_by' => $c['uid'], 'created_at' => gmdate('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'employee_nda_template_created', $id);
        return $id;
    }

    /** What the publisher confirms: the text, the employer, the states and how far an employee may change it. */
    public static function fingerprint(array $t): string
    {
        return hash('sha256', json_encode([$t['sha256'], $t['employer'], $t['states'], $t['mode']], JSON_UNESCAPED_UNICODE));
    }

    /** A second person publishes; $reviewed: they state that counsel reviewed the text for every state it names. */
    public function publish(?array $c, int $id, string $print, bool $reviewed): void
    {
        $this->mayDecide($c);
        $t = $this->get($id);
        if (!$t || $t['status'] !== 'draft' || !hash_equals(self::fingerprint($t), $print)) throw new RuntimeException('contracts.nda_err_state');
        if ((int)$t['created_by'] === $c['uid'] || !(int)$t['created_by']) throw new RuntimeException('contracts.nda_err_second');
        if (!$reviewed) throw new InvalidArgumentException('employee-nda.err_reviewed');
        self::check($this->document($id));
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $this->db->fetchAll("SELECT id FROM employee_nda_templates WHERE name = :n FOR UPDATE", [':n' => $t['name']]);
            // An old draft never replaces a newer text.
            if ($this->db->fetchOne("SELECT id FROM employee_nda_templates WHERE name = :n AND revision > :r AND published_at IS NOT NULL LIMIT 1",
                                    [':n' => $t['name'], ':r' => (int)$t['revision']])) throw new RuntimeException('contracts.nda_err_older');
            $this->db->query("UPDATE employee_nda_templates SET status = 'retired', closed_by = :u, closed_at = :n WHERE name = :m AND status = 'published'",
                             [':u' => $c['uid'], ':n' => $now, ':m' => $t['name']]);
            $st = $this->db->query("UPDATE employee_nda_templates SET status = 'published', published_by = :u, published_at = :n WHERE id = :i AND status = 'draft'",
                                   [':u' => $c['uid'], ':n' => $now, ':i' => $id]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.nda_err_state');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'employee_nda_template_published', $id);
    }

    /** $how: retired (what is under way may finish) or withdrawn (nothing more is signed from it; a reason is needed). */
    public function close(?array $c, int $id, string $how, string $reason = ''): void
    {
        $this->mayDecide($c);
        $reason = self::line($reason, 500);
        if (!in_array($how, ['retired', 'withdrawn'], true)) throw new InvalidArgumentException('contracts.nda_err_state');
        if ($how === 'withdrawn' && mb_strlen($reason) < 10) throw new InvalidArgumentException('contracts.nda_err_reason');
        $from = $how === 'withdrawn' ? "'published', 'retired', 'draft'" : "'published'";
        $st = $this->db->query("UPDATE employee_nda_templates SET status = :s, closed_by = :u, closed_at = :n, close_reason = :r WHERE id = :i AND status IN ($from)",
                               [':s' => $how, ':u' => $c['uid'], ':n' => gmdate('Y-m-d H:i:s'), ':r' => $reason, ':i' => $id]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.nda_err_state');
        $this->audit($c, 'employee_nda_template_' . $how, $id);
    }

    /** The rules of every standard text, and the trade secret notice in it. */
    public static function check(string $bytes, array $fields = self::FIELDS): void
    {
        NdaTemplates::check($bytes, $fields);
        $f = tempnam(sys_get_temp_dir(), 'nda_');
        try {
            file_put_contents($f, $bytes);
            if (!preg_match(self::NOTICE, implode("\n", ContractDocx::analyze($f)['accepted']))) throw new InvalidArgumentException('employee-nda.err_notice');
        } finally {
            @unlink($f);
        }
    }

    private function mayDecide(?array $c): void
    {
        if (!EmployeeNdaAccess::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!EmployeeNdaAccess::mayDecide($c)) throw new RuntimeException('contracts.err_denied');
    }

    private static function line(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', mb_scrub($s, 'UTF-8')) ?? ''), 0, $max);
    }

    private function audit(array $c, string $what, int $id): void
    {
        $t = $this->get($id);
        Auth::recordEvent($c['uid'], $what, 'employee_nda_templates', $id, ['new' => ['name' => $t['name'], 'revision' => (int)$t['revision'], 'sha256' => $t['sha256'], 'states' => $t['states'], 'mode' => $t['mode']]]);
    }
}
