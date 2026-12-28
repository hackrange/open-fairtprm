<?php
/**
 * NdaTemplates - the NDA texts Legal approves in advance, with the fields the other party may fill in.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * draft > published > retired | withdrawn. A published revision never changes: an edit is a new draft. Someone other
 * than its author publishes it, because from then on an unchanged NDA goes to signing without a vote by Legal.
 * Retired: no new requests, those under way may finish. Withdrawn: everything not yet sent for signature stops.
 */
require_once __DIR__ . '/ContractService.php';
require_once __DIR__ . '/ContractSignSpots.php';
require_once __DIR__ . '/ContractSeal.php';
require_once __DIR__ . '/ContractOffice.php';

class NdaTemplates
{
    const FAMILY = 'vendor_mnda';
    const MAX_PURPOSES = 20;
    /** Field => [most characters, required in the text]. Everything else in {{ }} is refused. */
    const FIELDS = ['our_company' => [200, true], 'their_company' => [200, true], 'their_legal_form' => [100, false], 'their_address' => [250, true],
                    'purpose' => [200, true], 'effective_date' => [40, true]];

    /** A mark of a signature service, also in the middle of a word: /sn1/ \s1\ [sig|req|signer1] [companySignerDate_1]. */
    const MARK = '~/[sidnt]n\d{1,2}/|\\\\[sidnt]\d{1,2}\\\\|\[[^\[\]]*signer[^\[\]]*\]~i';

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    public static function enabled(): bool
    {
        return ContractService::enabled() && (string)getAppConfig('clm_nda_enabled', '0') === '1';
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public function get(int $id): ?array
    {
        $r = $this->db->fetchOne("SELECT id, family, name, revision, based_on_id, status, sha256, purposes, company_signer_id, created_by, created_at,
                                         published_by, published_at, closed_by, closed_at, close_reason FROM nda_templates WHERE id = :i AND family = :f",
                                 [':i' => $id, ':f' => self::FAMILY]);
        if ($r) $r['purposes'] = array_values(array_filter((array)json_decode((string)$r['purposes'], true), 'is_string'));
        return $r ?: null;
    }

    public function all(): array
    {
        return array_map(fn($r) => $this->get((int)$r['id']), $this->db->fetchAll(
            "SELECT id FROM nda_templates WHERE family = :f ORDER BY name, revision DESC", [':f' => self::FAMILY]));
    }

    /** Published ones, for the request form. */
    public function published(): array
    {
        return array_values(array_filter($this->all(), fn($t) => $t['status'] === 'published'));
    }

    /** The document, checked against its fingerprint. */
    public function document(int $id): string
    {
        $r = $this->db->fetchOne("SELECT document, sha256 FROM nda_templates WHERE id = :i AND family = :f", [':i' => $id, ':f' => self::FAMILY]);
        $b = $r ? $this->enc()->decryptRaw($r['document']) : null;
        if (!is_string($b) || !hash_equals((string)$r['sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** A new draft; $basedOn: the revision it replaces when published. */
    public function create(array $c, string $name, string $bytes, array $purposes, int $signerId, ?int $basedOn = null): int
    {
        $this->mayManage($c);
        $base = $basedOn ? $this->get($basedOn) : null;
        if ($basedOn && !$base) throw new InvalidArgumentException('contracts.nda_err_template');
        $name = $base ? (string)$base['name'] : self::line($name, 150);
        if ($name === '') throw new InvalidArgumentException('contracts.nda_err_name');
        $purposes = self::purposes($purposes);
        self::check($bytes);
        if ($signerId && !(new ContractSigningAuthority($this->db))->isAuthority($signerId)) throw new InvalidArgumentException('contracts.err_sign_authority');
        $this->db->beginTransaction();
        try {
            $last = $this->db->fetchOne("SELECT revision FROM nda_templates WHERE family = :f AND name = :n ORDER BY revision DESC LIMIT 1 FOR UPDATE",
                                        [':f' => self::FAMILY, ':n' => $name]);
            if ($last && !$base) throw new InvalidArgumentException('contracts.nda_err_name_used');
            $id = (int)$this->db->insert('nda_templates', [
                'family' => self::FAMILY, 'name' => $name, 'revision' => (int)($last['revision'] ?? 0) + 1, 'based_on_id' => $basedOn ?: null,
                'document' => $this->enc()->encryptRaw($bytes), 'sha256' => hash('sha256', $bytes),
                'purposes' => json_encode($purposes, JSON_UNESCAPED_UNICODE), 'company_signer_id' => $signerId ?: null,
                'created_by' => $c['uid'] ?: null, 'created_at' => gmdate('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'nda_template_created', $id);
        return $id;
    }

    /** A second person of the legal side publishes; the revision before it retires in the same step. */
    public function publish(array $c, int $id, string $sha): void
    {
        $this->mayManage($c);
        $t = $this->get($id);
        if (!$t || $t['status'] !== 'draft') throw new InvalidArgumentException('contracts.nda_err_state');
        // What they read is what gets published.
        if (!hash_equals(self::fingerprint($t), $sha)) throw new RuntimeException('contracts.nda_err_state');
        if ((int)$t['created_by'] === (int)$c['uid'] || !(int)$t['created_by']) throw new RuntimeException('contracts.nda_err_second');
        self::check($this->document($id));
        if (!(new ContractSigningAuthority($this->db))->isAuthority((int)$t['company_signer_id'])) throw new RuntimeException('contracts.nda_err_signer');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $this->db->fetchAll("SELECT id FROM nda_templates WHERE family = :f AND name = :n FOR UPDATE", [':f' => self::FAMILY, ':n' => $t['name']]);
            // An old draft never replaces a newer text.
            if ($this->db->fetchOne("SELECT id FROM nda_templates WHERE family = :f AND name = :n AND revision > :r AND published_at IS NOT NULL LIMIT 1",
                                    [':f' => self::FAMILY, ':n' => $t['name'], ':r' => (int)$t['revision']])) throw new RuntimeException('contracts.nda_err_older');
            $this->db->query("UPDATE nda_templates SET status = 'retired', closed_by = :u, closed_at = :n WHERE family = :f AND name = :m AND status = 'published'",
                             [':u' => $c['uid'], ':n' => $now, ':f' => self::FAMILY, ':m' => $t['name']]);
            $st = $this->db->query("UPDATE nda_templates SET status = 'published', published_by = :u, published_at = :n WHERE id = :i AND status = 'draft'",
                                   [':u' => $c['uid'], ':n' => $now, ':i' => $id]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.nda_err_state');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'nda_template_published', $id);
    }

    /** $how: retired (what is under way may finish) or withdrawn (it stops; a reason is needed). */
    public function close(array $c, int $id, string $how, string $reason = ''): void
    {
        $this->mayManage($c);
        $reason = self::line($reason, 500);
        if (!in_array($how, ['retired', 'withdrawn'], true)) throw new InvalidArgumentException('contracts.nda_err_state');
        if ($how === 'withdrawn' && mb_strlen($reason) < 10) throw new InvalidArgumentException('contracts.nda_err_reason');
        $from = $how === 'withdrawn' ? "'published', 'retired', 'draft'" : "'published'";
        $st = $this->db->query("UPDATE nda_templates SET status = :s, closed_by = :u, closed_at = :n, close_reason = :r WHERE id = :i AND family = :f AND status IN ($from)",
                               [':s' => $how, ':u' => $c['uid'], ':n' => gmdate('Y-m-d H:i:s'), ':r' => $reason, ':i' => $id, ':f' => self::FAMILY]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.nda_err_state');
        $this->audit($c, 'nda_template_' . $how, $id, $reason);
        if ($how === 'withdrawn') (new NdaRequests($this->db))->stopSigning($c, $id, $reason);
    }

    /** May a request made from this template still go to signing? */
    public static function stands(?array $t): bool
    {
        return $t !== null && in_array($t['status'], ['published', 'retired'], true) && !empty($t['published_by']);
    }

    /** Only clean text with known fields: anything a reader cannot see, or that is still open, has no place in a standard text. */
    public static function check(string $bytes, ?array $fields = self::FIELDS): void
    {
        $f = tempnam(sys_get_temp_dir(), 'nda_');
        try {
            file_put_contents($f, $bytes);
            if (strlen($bytes) > ContractService::MAX_BYTES || !ContractDocx::isDocx($f)) throw new InvalidArgumentException('contracts.err_type_file');
            $scan = null;
            try { $scan = (new VirusScanService())->scan($f); } catch (Throwable $e) { throw new RuntimeException('contracts.err_scan_unavailable'); }
            if (empty($scan['clean'])) throw new InvalidArgumentException('contracts.err_malware');
            $an = ContractDocx::analyze($f);
        } finally {
            @unlink($f);
        }
        if (array_sum($an['stats']) || $an['comments'] || $an['hidden'] || $an['risks'] || !ContractDocx::commentsInPlace($bytes)) throw new InvalidArgumentException('contracts.nda_err_clean');
        if ($fields !== [] && ContractDocx::hasBoundText($bytes)) throw new InvalidArgumentException('contracts.nda_err_bound');
        $have = ContractDocx::fieldNames($bytes);
        // null: any field with a well-formed name; the caller decides what each one means.
        if ($fields === null ? in_array('?', $have, true) : array_diff($have, array_keys($fields))) throw new InvalidArgumentException('contracts.nda_err_unknown_field');
        foreach ($fields ?? [] as $k => [, $must]) if ($must && !in_array($k, $have, true)) throw new InvalidArgumentException('contracts.nda_err_missing_field');
        $words = array_column((new ContractSeal(Database::getInstance()))->words(ContractOffice::pdf($bytes)), 5);
        if (array_filter(ContractDocx::printedDiff($bytes, $words))) throw new InvalidArgumentException('contracts.nda_err_pdf');
    }

    /**
     * One line of plain text for a field, or an exception. Letters, digits, spaces and the signs names and addresses use:
     * no line breaks, brackets of the template, or text long enough to be a clause.
     */
    public static function value(string $field, string $v): string
    {
        [$max] = self::FIELDS[$field] ?? throw new InvalidArgumentException('contracts.nda_err_unknown_field');
        return self::text($v, $max);
    }

    /** The same rules for any other short text that goes into a document. */
    public static function text(string $v, int $max): string
    {
        if (!mb_check_encoding($v, 'UTF-8')) throw new InvalidArgumentException('contracts.nda_err_value');
        $v = trim(Normalizer::normalize($v, Normalizer::FORM_C) ?: '');
        if ($v === '' || mb_strlen($v) > $max || !preg_match('~^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N} .,&\'’()/#+:-]*$~u', $v) || preg_match('/ {2}/', $v)
            // Marks that print nothing.
            || preg_match('/[\x{34F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{E0100}-\x{E01EF}]/u', $v)
            // A slash only inside a word: between spaces it can be a signature anchor.
            || preg_match('~(?<![\p{L}\p{N}])/|/(?![\p{L}\p{N}])~u', $v) || preg_match(self::MARK, $v) || array_filter(explode(' ', $v), fn($w) => ContractSignSpots::parseTag(trim($w, " \t,.;:")) !== null)) {
            throw new InvalidArgumentException('contracts.nda_err_value');
        }
        return $v;
    }

    /** Small words that names and addresses use. Any other word in small letters sends the NDA to Legal. */
    private const SMALL = 'of|the|and|at|de|del|della|di|do|da|das|dos|du|des|la|le|les|el|los|las|e|y|et|und|en|van|von|der|den|am|im|zum|zur|sur|sous|floor|suite|unit|rue|via|calle|rua|avenue|boulevard|bis|ter';

    /**
     * Does this read like a name or a part of an address, and not like a sentence? Strict on purpose: a value that
     * fails is not refused, Legal looks at it first. No filter is ever sure, so our signer confirms the values too.
     */
    public static function plain(string $kind, string $v): bool
    {
        [$chars, $words] = ['company' => [80, 10], 'street' => [70, 10], 'city' => [40, 5], 'region' => [40, 4], 'postal' => [12, 3], 'country' => [40, 5], 'address' => [150, 20]][$kind];
        $w = preg_split('/[ ,]+/u', $v, -1, PREG_SPLIT_NO_EMPTY);
        if (mb_strlen($v) > $chars || count($w) > $words) return false;
        // Letters of one script only (Han with Japanese or Korean letters counts as one).
        $scripts = array_filter(['Latin', 'Cyrillic', 'Greek', 'Armenian', 'Cherokee', 'Han}\p{Hiragana}\p{Katakana}\p{Hangul'], fn($x) => preg_match('/[\p{' . $x . '}]/u', $v));
        if (count($scripts) > 1) return false;
        // Scripts without capital letters show no difference between a name and a sentence: short ones only.
        if (preg_match('/\p{Lo}/u', $v) && mb_strlen($v) > ($kind === 'address' ? 60 : 25)) return false;
        $small = 0;
        foreach ($w as $x) {
            if (!preg_match('/^[\p{Ll}]/u', $x)) continue;
            if (!preg_match('/^(?:' . self::SMALL . ')\.?$/u', $x) && !preg_match('/^d[\'’]\p{Lu}/u', $x)) return false;
            $small++;
        }
        return $small <= 4
            // No web address, and no "Main St. The duties ...".
            && !preg_match('~www|://|\.\p{L}{2,}(?:/|$| )~iu', $v) && !preg_match('/[.:] The /u', $v)
            && !preg_match('/\b(?:shall|will|must|may|not|no|is|are|be|has|have|which|that|who|with|without|free|any|anyone|anything|all|every|owes?|pays?|share[sd]?|request|limit\w*|information|million|usd|eur|except|unless|only|'
                . 'despite|notwithstanding|here(?:in|by|to)|indemnif\w*|liab\w+|waive\w*|agree\w*|terminat\w*|expir\w*|prevail\w*|supersed\w*|govern\w*|oblig\w+|dut(?:y|ies)|part(?:y|ies)|disclos\w+|recipient\w*|confidential\w*|'
                . 'clause|section|days?|months?|years?|signed|signature|obliga\w*|partes|d[i\x{ed}]as|doit|doivent|jours|parties|soll|muss|haftet|haftung|tage|deve|devono|giorni|dias)\b/iu', $v);
    }

    /** What the publisher confirms: the text, the purposes that go into it, and who signs. */
    public static function fingerprint(array $t): string
    {
        return hash('sha256', json_encode([$t['sha256'], array_values($t['purposes']), (int)$t['company_signer_id']], JSON_UNESCAPED_UNICODE));
    }

    private function mayManage(array $c): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c) || !empty($c['impersonated'])) throw new RuntimeException('contracts.err_denied');
    }

    private static function purposes(array $in): array
    {
        $out = [];
        foreach ($in as $p) if (is_string($p) && trim($p) !== '') $out[] = self::value('purpose', $p);
        $out = array_values(array_unique($out));
        if (!$out || count($out) > self::MAX_PURPOSES) throw new InvalidArgumentException('contracts.nda_err_purpose');
        return $out;
    }

    private static function line(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', mb_scrub($s, 'UTF-8')) ?? ''), 0, $max);
    }

    private function audit(array $c, string $what, int $id, string $reason = ''): void
    {
        $t = $this->get($id);
        Auth::recordEvent($c['uid'] ?: null, $what, 'nda_templates', $id, ['new' => ['name' => $t['name'], 'revision' => (int)$t['revision'], 'sha256' => $t['sha256'], 'reason' => $reason]]);
    }
}
