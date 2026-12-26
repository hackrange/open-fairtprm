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
            $this->changeStatus($c, $id, 'ready_for_signature', $versionId, $note, $reason);
            return $versionId;
        }
        if (!$acceptChanges) throw new InvalidArgumentException('contracts.err_sas_accept');
        [$vid] = $this->addCleanCopy($c, $id, $v, t('contracts.sas_clean_note', (int)$v['version_no']));
        $this->changeStatus($c, $id, 'ready_for_signature', $vid, $note, $reason, $versionId);
        return $vid;
    }

    /** Add a clean copy of a version: every tracked change accepted, every Word comment removed. [version id, comments removed] */
    private function addCleanCopy(array $c, int $id, array $v, string $note): array
    {
        $bytes = $this->versionBytes($v);
        if (!hash_equals((string)$v['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $flat = ContractDocx::flatten($bytes);
        $ids = array_column(ContractDocx::listComments($flat), 'id');
        if ($ids) [$flat] = ContractDocx::removeComments($flat, $ids);
        $tmp = tempnam(sys_get_temp_dir(), 'cag_');
        try {
            file_put_contents($tmp, $flat);
            return [$this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename'], 190), 'internal', (int)$v['id'], $note), count($ids)];
        } finally {
            @unlink($tmp);
        }
    }
}
