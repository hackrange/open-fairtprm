<?php
// ContractService: Legal skips the final review and locks the newest version for signature as it is. A trait of
// ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceSignAsIs
{
    /** What still stops this version from being locked when the final review is skipped: '' or the text key that says it. */
    public function signAsIsIssue(array $contract, array $v): string
    {
        // Tracked changes and comments go in a clean copy; hidden text and outside content cannot.
        if (array_diff($this->finalityIssues($v), ['contracts.final_tracked', 'contracts.final_comments'])) return 'contracts.err_not_final';
        return $this->approvalIssue($contract, $v)?->getMessage() ?? '';
    }

    /** Why the approvals on record do not let this version (or a clean copy of it) be locked for signature, or null. */
    private function approvalIssue(array $contract, array $v): ?RuntimeException
    {
        if (!class_exists('ContractApprovalService')) require_once __DIR__ . '/../ContractApprovalService.php';
        try {
            $approval = (new ContractApprovalService($this->db, $this))->gate((int)$contract['id'], (int)$v['id']);
        } catch (RuntimeException $e) {
            return $e;
        }
        return $approval['state'] === 'none' && ContractPolicy::approvalRequired() ? new RuntimeException('contracts.err_ap_required') : null;
    }

    /** Numbers of the clean copies already made of a version the other party agreed to: number => true. */
    private function cleanCopyNumbers(int $id, int $fromNo): array
    {
        $made = [];
        foreach ($this->db->fetchAll("SELECT detail FROM contract_events WHERE contract_id = :c AND event = 'agreed_prepared'", [':c' => $id]) as $ev) {
            $d = json_decode((string)$ev['detail'], true);
            if (is_array($d) && (int)($d['from'] ?? 0) === $fromNo) $made[(int)($d['version'] ?? 0)] = true;
        }
        return $made;
    }

    /** The clean copy to lock when there is one from before: the approved one, else the newest. Its version id, or 0. */
    private function earlierCleanCopy(array $contract, int $fromNo): int
    {
        $made = $this->cleanCopyNumbers((int)$contract['id'], $fromNo);
        $copies = array_values(array_filter($this->versions((int)$contract['id']), fn($v) => isset($made[(int)$v['version_no']]) && $v['source'] === 'internal'));
        foreach ($copies as $v) if ($this->approvalIssue($contract, $v) === null) return (int)$v['id'];
        return (int)($copies[0]['id'] ?? 0);
    }

    /**
     * Lock the newest version for signature without a passing final review, for a recorded reason. When it still has
     * tracked changes or comments, a clean copy (changes accepted, comments removed) is added and locked instead;
     * $acceptChanges says the person agreed to that. Approvals stay required. Legal side only. Returns the locked version.
     */
    public function signAsIs(array $c, int $id, int $versionId, string $reason, bool $acceptChanges): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        if (in_array($contract['status'], self::CLOSED, true) || !in_array('ready_for_signature', $this->allowedTransitions($c, $contract), true)) throw new RuntimeException('contracts.err_transition');
        if ((int)($this->versions($id)[0]['id'] ?? 0) !== $versionId) throw new RuntimeException('contracts.err_sas_newer');
        $v = $this->version($id, $versionId);
        $reason = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($reason, 'UTF-8')) ?? '');
        if (mb_strlen($reason) < 10) throw new InvalidArgumentException('contracts.err_sas_reason');
        $issue = $this->signAsIsIssue($contract, $v);
        if ($issue === 'contracts.err_not_final') throw new ContractNotFinalError($this->finalityDetail($v));
        if ($issue !== '') throw $this->approvalIssue($contract, $v) ?? new RuntimeException($issue);
        $note = t('contracts.sas_note', (int)$v['version_no']);
        if (!$this->finalityIssues($v)) {
            $this->changeStatus($c, $id, 'ready_for_signature', $versionId, $note, $reason, null, null, $versionId);
            return $versionId;
        }
        if (!$acceptChanges) throw new InvalidArgumentException('contracts.err_sas_accept');
        [$vid] = $this->addCleanCopy($c, $id, $v, t('contracts.sas_clean_note', (int)$v['version_no']), true);
        $this->changeStatus($c, $id, 'ready_for_signature', $vid, $note, $reason, $versionId, null, $vid);
        return $vid;
    }

    /**
     * Add a clean copy of a version: every tracked change accepted, every Word comment removed. [version id, comments removed]
     * It must read exactly like the version it is made from, tables, headers and notes included. $v is the newest one when
     * $newest says so; an agreed version may have others after it. $then([version id, its number, comments removed]) is
     * stored in the same step.
     */
    private function addCleanCopy(array $c, int $id, array $v, string $note, bool $newest = false, ?Closure $then = null): array
    {
        $no = $newest ? (int)$v['version_no'] : (int)($this->versions($id)[0]['version_no'] ?? 0);
        $bytes = $this->versionBytes($v);
        if (!hash_equals((string)$v['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $flat = $this->cleanBytes($bytes);
        $ids = array_column(ContractDocx::listComments($flat), 'id');
        if ($ids) [$flat] = ContractDocx::removeComments($flat, $ids);
        $tmp = tempnam(sys_get_temp_dir(), 'cag_');
        try {
            file_put_contents($tmp, $flat);
            self::sameWording(self::wordsOf($bytes), self::wordsOf($flat));
            return [$this->guardedVersion($no + 1, 'contracts.err_sas_newer', $then ? fn(int $vid) => $then([$vid, $no + 1, count($ids)]) : null,
                fn() => $this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename'], 190), 'internal', (int)$v['id'], $note)), count($ids)];
        } finally {
            @unlink($tmp);
        }
    }

    /** The document with every tracked change accepted. */
    protected function cleanBytes(string $bytes): string
    {
        return ContractDocx::flatten($bytes);
    }

    /** What a Word file says with its changes accepted, read from the file itself and not from what was stored about it. */
    private static function wordsOf(string $bytes): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cwo_');
        try {
            file_put_contents($tmp, $bytes);
            return ContractDocx::analyze($tmp)['accepted'];
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Two texts with the same words in the same order, or an error that shows where they part. Spaces and paragraph breaks
     * do not count: accepting a deleted break joins two paragraphs. A header or footer that repeats another is read once.
     */
    public static function sameWording(array $from, array $copy): void
    {
        $words = function (array $paras): array {
            $out = []; $seen = []; $part = '';
            foreach ($paras as $p) {
                $p = trim((string)preg_replace('/\s+/u', ' ', (string)$p));
                if (in_array($p, ['[Headers]', '[Footers]', '[Footnotes]', '[Endnotes]'], true)) { $part = $p; continue; }
                if ($part === '[Headers]' || $part === '[Footers]') { if (isset($seen[$part . $p])) continue; $seen[$part . $p] = true; }
                if ($p !== '') array_push($out, ...explode(' ', $p));
            }
            return $out;
        };
        [$a, $b] = [$words($from), $words($copy)];
        if (implode('', $a) === implode('', $b)) return;
        for ($i = 0; isset($a[$i], $b[$i]) && $a[$i] === $b[$i]; $i++);
        $show = fn(array $w) => '"' . mb_substr(implode(' ', array_slice($w, max(0, $i - 6), 16)), 0, 160) . '"';
        throw new ContractCleanCopyError($show($a) . ' / ' . $show($b));
    }
}
