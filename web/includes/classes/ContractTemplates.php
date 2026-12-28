<?php
/**
 * ContractTemplates - approved Word texts a contract can start from, one per contract type and name.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Fields are written {{name}} in the text. The known ones are taken from the contract record and are never typed here;
 * every other field gets a label from Legal and is filled in by the person who starts the contract. The filled text
 * becomes version 1. Later versions are compared with it like any others.
 */
require_once __DIR__ . '/ContractService.php';
require_once __DIR__ . '/NdaTemplates.php';
require_once __DIR__ . '/ContractApprovedText.php';

class ContractTemplates
{
    use ContractApprovedText;

    const TABLE = 'contract_templates', KIND = 'template', PAGE = 50;
    const COLUMNS = 't.id, t.contract_type, t.name, t.revision, t.based_on_id, t.status, t.sha256, t.labels, t.date_format, t.created_by, t.created_at, t.published_by, t.published_at, t.closed_by, t.closed_at, t.close_reason';
    const SEALED = ['id', 'contract_type', 'name', 'sha256', 'labels', 'date_format'];
    /** Taken from the contract record. */
    const KNOWN = ['our_company', 'their_company', 'contract_title', 'effective_date', 'expiration_date', 'contract_value'];
    const DATES = ['us' => 'F j, Y', 'eu' => 'j F Y', 'iso' => 'Y-m-d'];
    const MAX_OWN = 20;
    const VALUE_MAX = 250;
    /** Statuses in which a contract may start from a template. */
    const START = ['intake', 'drafting'];

    private static function typeSql(): string { return 't.contract_type = :ty'; }

    private function row(array $r): array
    {
        $r['labels'] = array_map('strval', (array)json_decode((string)$r['labels'], true));
        return $r;
    }

    /** The document, checked against its fingerprint. */
    public function document(int $id): string
    {
        $r = $this->db->fetchOne('SELECT document, sha256 FROM contract_templates WHERE id = :i', [':i' => $id]);
        $b = $r ? $this->enc()->decryptRaw($r['document']) : null;
        if (!is_string($b) || !hash_equals((string)$r['sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** A new draft from a Word file. The labels of its own fields are made from their names, or taken over from $basedOn. */
    public function create(array $c, string $type, string $name, string $bytes, string $dates, ?int $basedOn = null): int
    {
        $this->mayManage($c);
        $base = $basedOn ? $this->get($basedOn) : null;
        if ($basedOn && !$base) throw new InvalidArgumentException('contracts.lib_err_state');
        [$type, $name] = $base ? [(string)$base['contract_type'], (string)$base['name']] : [$type, self::line($name, 150)];
        if ($name === '') throw new InvalidArgumentException('contracts.lib_err_name');
        if (!in_array($type, ContractService::TYPES, true)) throw new InvalidArgumentException('contracts.err_type');
        if (!isset(self::DATES[$dates])) throw new InvalidArgumentException('contracts.lib_err_state');
        $own = self::own($bytes);
        $labels = [];
        foreach ($own as $f) $labels[$f] = (string)($base['labels'][$f] ?? mb_strtoupper(substr($f, 0, 1)) . str_replace('_', ' ', substr($f, 1)));
        return $this->draft($c, $name, $base, ['contract_type' => $type, 'document' => $this->enc()->encryptRaw($bytes), 'sha256' => hash('sha256', $bytes),
            'labels' => json_encode((object)$labels, JSON_UNESCAPED_UNICODE), 'date_format' => $dates]);
    }

    /** The template's own fields, after the checks every standard text has to pass. */
    private static function own(string $bytes): array
    {
        NdaTemplates::check($bytes, null);
        $own = array_values(array_diff(ContractDocx::fieldNames($bytes), self::KNOWN));
        if (count($own) > self::MAX_OWN) throw new InvalidArgumentException('contracts.lib_err_many_fields');
        return $own;
    }

    /** What people read next to a field. Only while it is a draft. */
    public function setLabels(array $c, int $id, array $labels): void
    {
        $this->mayManage($c);
        $this->db->beginFresh('contract_templates', $id);
        try {
            $t = $this->get($id);
            if (!$t || $t['status'] !== 'draft') throw new RuntimeException('contracts.lib_err_state');
            // Whoever publishes reads the work of somebody else, the labels too.
            if ((int)$t['created_by'] !== (int)$c['uid']) throw new RuntimeException('contracts.lib_err_author');
            foreach ($t['labels'] as $f => $was) {
                $t['labels'][$f] = self::line(is_string($labels[$f] ?? null) ? $labels[$f] : '', 150);
                if ($t['labels'][$f] === '') throw new InvalidArgumentException('contracts.lib_err_label');
            }
            $this->db->update('contract_templates', ['labels' => json_encode((object)$t['labels'], JSON_UNESCAPED_UNICODE)], 'id = :i', [':i' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'labels', $id);
    }

    /** Before it is published: the file is still what was stored, and every field of its own has a label. */
    private function verify(array $t): void
    {
        $own = self::own($this->document((int)$t['id'])); $have = array_keys($t['labels']);
        sort($own); sort($have);
        if ($own !== $have) throw new RuntimeException('contracts.err_integrity');
    }

    /** May a contract start from a template now? Same rule as for a first version, and only while there is none. */
    public function startable(array $c, array $contract): bool
    {
        return in_array((string)$contract['status'], self::START, true) && empty($contract['inactive']) && empty($c['auditor']) && empty($c['impersonated']) && $this->svc->canUpload($c, $contract)
            && !$this->db->fetchOne('SELECT id FROM contract_versions WHERE contract_id = :c LIMIT 1', [':c' => (int)$contract['id']]);
    }

    private function forStart(array $c, int $contractId, int $id): array
    {
        $k = $this->editable($c, $contractId);
        if (!$this->startable($c, $k)) throw new RuntimeException('contracts.lib_err_started');
        $t = $this->get($id);
        if (!$t || $t['status'] !== 'published' || $t['contract_type'] !== $k['contract_type']) throw new InvalidArgumentException('contracts.lib_err_gone');
        return [$k, $t];
    }

    /** ['known' => field => value from the contract ('' = missing there), 'own' => field => label] for the form. */
    public function form(array $c, int $contractId, int $id): array
    {
        [$k, $t] = $this->forStart($c, $contractId, $id);
        return ['template' => $t, 'contract' => $k, 'known' => array_intersect_key($this->known($k, $t), array_flip(ContractDocx::fieldNames($this->document($id)))), 'own' => $t['labels']];
    }

    private function known(array $k, array $t): array
    {
        $day = function (?string $d) use ($t): string {
            $x = $d ? DateTime::createFromFormat('!Y-m-d', substr($d, 0, 10)) : false;
            return $x ? $x->format(self::DATES[$t['date_format']]) : '';
        };
        return ['our_company' => trim((string)getAppConfig('company_name', '')), 'their_company' => trim((string)$k['counterparty_name']), 'contract_title' => trim((string)$k['title']),
            'effective_date' => $day($k['effective_date']), 'expiration_date' => $day($k['expiration_date']),
            'contract_value' => $k['contract_value'] !== null ? number_format((float)$k['contract_value'], 2) . ' ' . $k['currency'] : ''];
    }

    /** One value a person typed: one line, no brackets of a template, nothing a signature service would read as a mark. */
    public static function value(string $v): string
    {
        $v = trim($v);
        // Amounts, percentages and quotation marks belong into a contract too; everything else is checked like a name.
        try { NdaTemplates::text(str_replace(['%', '$', "\u{20AC}", "\u{A3}", "\u{A5}", ';', '"'], '0', $v), self::VALUE_MAX); }
        catch (InvalidArgumentException $e) { throw new InvalidArgumentException('contracts.lib_err_value'); }
        return Normalizer::normalize($v, Normalizer::FORM_C);
    }

    /** The filled document: [bytes, digest, paragraphs to read]. Nothing is stored. $given: field => value typed by the person. */
    public function fill(array $c, int $contractId, int $id, array $given): array
    {
        $f = $this->form($c, $contractId, $id); $v = [];
        foreach ($f['known'] as $n => $x) {
            if ($x === '') throw new InvalidArgumentException('contracts.lib_err_record');
            try { $v[$n] = self::value($x); } catch (InvalidArgumentException $e) { throw new InvalidArgumentException('contracts.lib_err_record_value'); }
        }
        foreach ($f['own'] as $n => $label) $v[$n] = self::value(is_string($given[$n] ?? null) ? $given[$n] : '');
        $bytes = ContractDocx::fillFields($this->document($id), $v);
        $tmp = tempnam(sys_get_temp_dir(), 'ctp_');
        try {
            file_put_contents($tmp, $bytes);
            $text = array_values(array_filter(array_map('strval', ContractDocx::analyze($tmp)['accepted']), fn($p) => trim($p) !== ''));
        } finally {
            @unlink($tmp);
        }
        // The template is part of the digest: what they read is this text, from this revision.
        return [$bytes, hash('sha256', $id . "\0" . self::fingerprint($f['template']) . "\0" . ContractDocx::contentDigest($bytes)), $text, $f];
    }

    /** Version 1, if it is still what they read. Returns the version id. */
    public function start(array $c, int $contractId, int $id, array $given, string $seen): int
    {
        [$bytes, $digest, , $f] = $this->fill($c, $contractId, $id, $given);
        if (!hash_equals($digest, $seen)) throw new RuntimeException('contracts.lib_err_changed');
        $t = $f['template'];
        $tmp = tempnam(sys_get_temp_dir(), 'ctp_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->svc->addFirstVersion($c, $contractId, $tmp, str_replace(['/', '\\'], '-', $t['name']) . '.docx', t('contracts.lib_note', $t['name'], (int)$t['revision']), function (int $vid) use ($c, $contractId, $t, $id, $f) {
                $now = $this->stillGood($id, $contractId, $f['contract']);
                if (!in_array((string)$now['status'], self::START, true)) throw new RuntimeException('contracts.lib_err_started');
                if ($this->known($now, $t) !== $this->known($f['contract'], $t)) throw new RuntimeException('contracts.lib_err_changed');
                $this->used($c, $id, $contractId, $vid);
                $this->svc->logEvent($contractId, $c, 'started_from_template', ['template' => $t['name'], 'template_id' => $id, 'revision' => (int)$t['revision'], 'template_sha256' => $t['sha256'],
                    'fields' => array_merge(array_keys($f['known']), array_keys($f['own']))]);
            });
        } finally {
            @unlink($tmp);
        }
        Auth::recordEvent((int)$c['uid'] ?: null, 'contract_from_template', 'contracts', $contractId, ['new' => ['template' => $t['name'], 'revision' => (int)$t['revision']]]);
        return $vid;
    }
}
