<?php
/**
 * ContractClauses - approved wording for single clauses, put into a contract unchanged and as a tracked change.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Plain paragraphs, no fields. Whoever wants other words changes them afterwards, where the change can be seen.
 */
require_once __DIR__ . '/ContractService.php';
require_once __DIR__ . '/NdaTemplates.php';
require_once __DIR__ . '/ContractApprovedText.php';

class ContractClauses
{
    use ContractApprovedText;

    const TABLE = 'contract_clauses', KIND = 'clause', PAGE = 50;
    const COLUMNS = 't.id, t.contract_types, t.name, t.revision, t.based_on_id, t.status, t.body, t.guidance, t.created_by, t.created_at, t.published_by, t.published_at, t.closed_by, t.closed_at, t.close_reason';
    const SEALED = ['id', 'contract_types', 'name', 'body', 'guidance'];
    const BODY_MAX = 20000;
    const MAX_PARAGRAPHS = 40;

    private static function typeSql(): string { return "(t.contract_types = '' OR FIND_IN_SET(:ty, t.contract_types) > 0)"; }

    private function row(array $r): array
    {
        $b = $this->enc()->decrypt((string)$r['body']);
        if (!is_string($b) || $b === '') throw new RuntimeException('contracts.err_integrity');
        return ['body' => $b] + $r;
    }

    public function create(array $c, array $types, string $name, string $body, string $guidance, ?int $basedOn = null): int
    {
        $this->mayManage($c);
        $base = $basedOn ? $this->get($basedOn) : null;
        if ($basedOn && !$base) throw new InvalidArgumentException('contracts.lib_err_state');
        $name = $base ? (string)$base['name'] : self::line($name, 150);
        if ($name === '') throw new InvalidArgumentException('contracts.lib_err_name');
        self::plainName($name);
        $types = array_values(array_intersect(ContractService::TYPES, array_filter($types, 'is_string')));
        $body = implode("\n", self::paragraphs($body));
        return $this->draft($c, $name, $base, ['contract_types' => implode(',', $types), 'body' => $this->enc()->encrypt($body), 'guidance' => self::line($guidance, 500)]);
    }

    /** The text as paragraphs. Refused, not cut: too long, letters nobody sees, fields, marks of a signature service. */
    public static function paragraphs(string $body): array
    {
        if (!mb_check_encoding($body, 'UTF-8')) throw new InvalidArgumentException('contracts.lib_err_body');
        $body = Normalizer::normalize(str_replace(["\r\n", "\r"], "\n", $body), Normalizer::FORM_C) ?: '';
        if (mb_strlen($body) > self::BODY_MAX || preg_match('/[\x{0}-\x{8}\x{B}-\x{1F}\x{7F}]|\p{Cf}|\p{Co}|[\x{34F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{E0100}-\x{E01EF}]/u', $body)
            || preg_match(NdaTemplates::MARK, $body) || str_contains($body, '{{') || str_contains($body, '}}')) throw new InvalidArgumentException('contracts.lib_err_body');
        $p = array_values(array_filter(array_map(fn($l) => trim((string)preg_replace('/[\p{Z}\t]+/u', ' ', $l)), explode("\n", $body)), fn($l) => $l !== ''));
        if (!$p || count($p) > self::MAX_PARAGRAPHS) throw new InvalidArgumentException('contracts.lib_err_body');
        return $p;
    }

    /** The name becomes the heading in the contract, so it follows the rules of the text. */
    private static function plainName(string $name): void
    {
        try { $ok = self::paragraphs($name) === [$name]; } catch (InvalidArgumentException $e) { $ok = false; }
        if (!$ok) throw new InvalidArgumentException('contracts.lib_err_plain');
    }

    private function verify(array $t): void
    {
        self::plainName((string)$t['name']);
        if (implode("\n", self::paragraphs($t['body'])) !== $t['body']) throw new RuntimeException('contracts.err_integrity');
    }

    /** The newest version, when a clause can go into it: a Word file of a contract this user may add a version to. */
    public function target(array $c, array $contract): ?array
    {
        if (!empty($contract['inactive']) || !empty($c['auditor']) || !empty($c['impersonated']) || !$this->svc->canUpload($c, $contract)) return null;
        $v = $this->svc->versions((int)$contract['id'])[0] ?? null;
        return $v && $v['mime_type'] !== ContractService::PDF ? $v : null;
    }

    /** Paragraphs of the newest version, to choose the place: from 0. */
    public function places(int $contractId, int $versionId): array
    {
        $v = $this->svc->version($contractId, $versionId);
        return $v ? array_values(array_filter(array_map('strval', $this->svc->versionText($v, 'accepted')), fn($t) => trim($t) !== '')) : [];
    }

    /** Put a published clause into the newest version, as a tracked insertion in a new version. $after: number of a paragraph, '' = before the signatures. */
    public function insert(array $c, int $contractId, int $versionId, int $id, string $seen, string $after): int
    {
        $k = $this->editable($c, $contractId);
        $v = $this->target($c, $k);
        if (!$v) throw new RuntimeException('contracts.err_prot_pdf');
        if ((int)$v['id'] !== $versionId) throw new RuntimeException('contracts.lib_err_stale');
        $t = $this->get($id);
        $types = $t && $t['contract_types'] !== '' ? explode(',', $t['contract_types']) : [];
        if (!$t || $t['status'] !== 'published' || ($types && !in_array($k['contract_type'], $types, true)) || !hash_equals(self::fingerprint($t), $seen)) throw new InvalidArgumentException('contracts.lib_err_gone');
        $anchor = '';
        if ($after !== '') {
            if (!ctype_digit($after)) throw new InvalidArgumentException('contracts.err_generic');
            $anchor = $this->places($contractId, $versionId)[(int)$after - 1] ?? throw new InvalidArgumentException('contracts.lib_err_place');
        }
        $parts = [];
        foreach (self::paragraphs($t['body']) as $i => $p) $parts[] = ['heading' => $i === 0 ? $t['name'] : '', 'text' => $p];
        [$bytes] = ContractDocx::insertClauses($this->svc->versionBytes($this->svc->version($contractId, $versionId)), $anchor, $parts, mb_substr((string)$c['name'] ?: 'Legal', 0, 120), gmdate('Y-m-d\TH:i:s\Z'));
        $vid = $this->svc->addClauseVersion($c, $contractId, $bytes, $v, t('contracts.lib_note_clause', $t['name'], (int)$t['revision']), function (int $vid) use ($c, $contractId, $k, $t, $id, $v) {
            $this->stillGood($id, $contractId, $k);
            $this->used($c, $id, $contractId, $vid);
            $this->svc->logEvent($contractId, $c, 'clause_from_library', ['clause' => $t['name'], 'clause_id' => $id, 'revision' => (int)$t['revision'], 'from' => (int)$v['version_no'],
                'text_sha256' => hash('sha256', $t['body'])]);
        });
        Auth::recordEvent((int)$c['uid'] ?: null, 'contract_clause_from_library', 'contracts', $contractId, ['new' => ['clause' => $t['name'], 'revision' => (int)$t['revision']]]);
        return $vid;
    }
}
