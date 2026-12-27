<?php
// ContractReviewService: Settings and access, the legal playbook, reading reviews, and instruction and quote checks. A
// trait of ContractReviewService: methods only; its constants and properties stay on the class.

trait ContractReviewServicePlaybook
{
    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    /** Option on (Admin > Features) and the CLM module on; AI platform state is separate. */
    public static function optionOn(): bool
    {
        return ContractService::enabled() && (string)getAppConfig('clm_ai_review_enabled', '0') === '1';
    }

    public function enabled(): bool
    {
        return self::optionOn() && ($this->complete !== null || AIPlatformService::getInstance()->isEnabled());
    }

    public static function canRun(array $c): bool
    {
        return ContractService::isLegalSide($c);
    }

    // ------------------------------------------------------------------
    // Playbook
    // ------------------------------------------------------------------

    public function playbook(bool $activeOnly = false, ?string $contractType = null): array
    {
        $rows = $this->db->fetchAll("SELECT * FROM contract_playbook" . ($activeOnly ? " WHERE is_active = 1" : "")
                                   . " ORDER BY sort_order, id");
        if ($contractType === null) return $rows;
        return array_values(array_filter($rows, function ($r) use ($contractType) {
            $types = array_filter(array_map('trim', explode(',', (string)$r['contract_types'])));
            return !$types || in_array($contractType, $types, true);
        }));
    }

    private function cleanItem(array $in): array
    {
        $title = trim((string)($in['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 150) throw new InvalidArgumentException('contracts.err_pb_title');
        $sev = (string)($in['severity'] ?? 'medium');
        if (!in_array($sev, self::SEVERITIES, true)) throw new InvalidArgumentException('contracts.err_pb_severity');
        $types = [];
        foreach ((array)($in['contract_types'] ?? []) as $t) {
            if (!in_array($t, ContractService::TYPES, true)) throw new InvalidArgumentException('contracts.err_type');
            $types[] = $t;
        }
        $txt = fn($k) => ContractService::wholeText((string)($in[$k] ?? ''), self::EDIT_MAX);
        if ($txt('preferred') === '') throw new InvalidArgumentException('contracts.err_pb_preferred');
        $row = [
            'title' => $title, 'severity' => $sev, 'contract_types' => implode(',', array_unique($types)),
            'preferred' => $txt('preferred'), 'fallback' => $txt('fallback'), 'red_line' => $txt('red_line'),
            'is_active' => !empty($in['is_active']) ? 1 : 0,
            'sort_order' => max(0, min(100000, (int)($in['sort_order'] ?? 0))),
        ];
        // Vendor risks that make the clause required. Only when the form sent
        // the list (risk_triggers_sent), so other callers never wipe it.
        if (!empty($in['risk_triggers_sent'])) $row['risk_triggers'] = ContractVendorRisk::cleanTriggers($in['risk_triggers'] ?? []);
        // Standard clause language inserted into documents (same rule).
        if (array_key_exists('model_clause', $in)) $row['model_clause'] = $txt('model_clause');
        return $row;
    }

    public function savePlaybookItem(array $c, ?int $id, array $in): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $row = $this->cleanItem($in) + ['updated_by' => $c['uid'] ?: null];
        if ($id) {
            $old = $this->db->fetchOne("SELECT * FROM contract_playbook WHERE id = :id", [':id' => $id]);
            if (!$old) throw new InvalidArgumentException('contracts.err_not_found');
            $this->db->update('contract_playbook', $row, 'id = :id', [':id' => $id]);
            $changed = array_diff_assoc(array_map('strval', array_diff_key($row, ['updated_by' => 1])), array_map('strval', array_intersect_key($old, $row)));
            Auth::recordEvent($c['uid'] ?: null, 'contract_playbook_update', 'contract_playbook', $id,
                              ['old' => array_intersect_key($old, $changed), 'new' => $changed]);
            return $id;
        }
        $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($row['title'])), '_') ?: 'clause';
        $key = substr($base, 0, 50);
        for ($i = 2; $this->db->fetchOne("SELECT id FROM contract_playbook WHERE clause_key = :k", [':k' => $key]); $i++) {
            $key = substr($base, 0, 50) . '_' . $i;
        }
        $newId = (int)$this->db->insert('contract_playbook', $row + ['clause_key' => $key]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_playbook_create', 'contract_playbook', $newId, ['new' => $row + ['clause_key' => $key]]);
        return $newId;
    }

    public function deletePlaybookItem(array $c, int $id): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $old = $this->db->fetchOne("SELECT * FROM contract_playbook WHERE id = :id", [':id' => $id]);
        if (!$old) throw new InvalidArgumentException('contracts.err_not_found');
        $this->db->query("DELETE FROM contract_playbook WHERE id = :id", [':id' => $id]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_playbook_delete', 'contract_playbook', $id, ['old' => $old]);
    }

    // ------------------------------------------------------------------
    // Reviews
    // ------------------------------------------------------------------

    /** Latest review row per version id (no result body). */
    public function latestByVersion(int $contractId): array
    {
        $out = [];
        foreach ($this->db->fetchAll(
            "SELECT r.id, r.version_id, r.base_version_id, r.status, r.model, r.error, r.high_count, r.unverified_count,
                    r.excluded_hidden, r.injection_count, r.created_at, r.requested_by, u.full_name AS requested_by_name
               FROM contract_ai_reviews r LEFT JOIN users u ON u.id = r.requested_by
              WHERE r.contract_id = :c ORDER BY r.id DESC", [':c' => $contractId]) as $r) {
            $out[(int)$r['version_id']] ??= $r;
        }
        return $out;
    }

    public function get(int $contractId, int $reviewId): ?array
    {
        $r = $this->db->fetchOne("SELECT r.*, u.full_name AS requested_by_name FROM contract_ai_reviews r
                                   LEFT JOIN users u ON u.id = r.requested_by
                                  WHERE r.id = :id AND r.contract_id = :c", [':id' => $reviewId, ':c' => $contractId]);
        if (!$r) return null;
        $d = !empty($r['result']) ? $this->enc()->decrypt($r['result']) : null;
        $r['result'] = is_array($d) ? $d : null;
        return $r;
    }

    /** Text of a version as a reader sees it, plus what was left out. */
    private function readerView(array $v): array
    {
        if ($v['mime_type'] === ContractService::PDF) {
            return ['text' => $this->contracts->versionText($v, 'accepted'), 'hidden' => [], 'comments' => []];
        }
        $tmp = tempnam(sys_get_temp_dir(), 'crv_');
        try {
            file_put_contents($tmp, $this->contracts->versionBytes($v));
            $a = ContractDocx::analyze($tmp);
        } finally {
            @unlink($tmp);
        }
        return ['text' => $a['visible'] ?? [], 'hidden' => $a['hidden'] ?? [], 'comments' => $a['comments'] ?? []];
    }

    /** The version the changes are explained against. */
    private function baseVersion(int $contractId, array $v): ?array
    {
        if ($v['based_on_version_id']) return $this->contracts->version($contractId, (int)$v['based_on_version_id']);
        $r = $this->db->fetchOne(
            "SELECT id FROM contract_versions WHERE contract_id = :c AND version_no < :n
              ORDER BY (source = 'internal') DESC, version_no DESC LIMIT 1", [':c' => $contractId, ':n' => (int)$v['version_no']]);
        return $r ? $this->contracts->version($contractId, (int)$r['id']) : null;
    }

    /**
     * Passages anywhere in the file that read like instructions to an AI:
     * visible text ("document"), hidden text ("hidden") and comments
     * ("comment"), one finding per passage.
     */
    public static function injectionScan(array $view): array
    {
        $found = [];
        $scan = function (string $where, string $text) use (&$found) {
            if (count($found) >= 20 || !preg_match(self::INJECTION, $text, $m, PREG_OFFSET_CAPTURE)) return;
            $start = max(0, $m[0][1] - 80);
            $found[] = ['where' => $where, 'text' => mb_substr(trim(mb_scrub(substr($text, $start, 400), 'UTF-8')), 0, 300)];
        };
        foreach ($view['text'] as $p) $scan('document', (string)$p);
        foreach ($view['hidden'] as $h) $scan('hidden', (string)$h['text']);
        foreach ($view['comments'] as $cm) $scan('comment', (string)($cm['text'] ?? ''));
        return $found;
    }

    /** Is $quote (allowing "..." between pieces) word for word in $haystack (normalized)? */
    public static function quoteFound(string $quote, string $haystack): bool
    {
        $q = TextDiff::normalize($quote);
        if (mb_strlen($q) < 8) return false;
        $pieces = array_values(array_filter(array_map('trim', preg_split('/\s*(?:\.\.\.|\x{2026})\s*/u', $q)), fn($p) => $p !== ''));
        $pos = 0;
        foreach ($pieces as $p) {
            if (mb_strlen($p) < 8) return false;
            $at = mb_stripos($haystack, $p, $pos);
            if ($at === false) return false;
            $pos = $at + mb_strlen($p);
        }
        return (bool)$pieces;
    }
}
