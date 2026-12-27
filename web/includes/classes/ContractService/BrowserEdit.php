<?php
// ContractService: editing a Word version in the browser with Track Changes locked on. A trait of ContractService:
// methods only; its constants and properties stay on the class.

trait ContractServiceBrowserEdit
{
    /**
     * Is this person assigned to the contract? Its legal owner, its procurement owner, someone given edit rights on it
     * or someone on its access list. Temporary read access and exceptional access do not count, nor does a role alone.
     */
    public function isAssigned(array $c, array $contract): bool
    {
        $uid = (int)($c['uid'] ?? 0); $id = (int)$contract['id'];
        if ($uid <= 0) return false;
        if ($uid === (int)($contract['legal_owner_id'] ?? 0) || $uid === (int)($contract['procurement_owner_id'] ?? 0)) return true;
        return $this->isDelegate($id, $uid) || (bool)$this->db->fetchOne(
            "SELECT id FROM contract_access_grants WHERE contract_id = :c AND user_id = :u AND kind = 'grant' AND revoked_at IS NULL
                AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) LIMIT 1", [':c' => $id, ':u' => $uid]);
    }

    /**
     * Procurement asked to approve the newest version, with the decision still open: may change it in the browser, also
     * while the contract is with Legal. The new version ends that approval request, so nobody approves their own edit on it.
     */
    private function isAskedToReview(array $c, array $contract): bool
    {
        if (empty($c['procurement']) || (int)($c['uid'] ?? 0) <= 0 || in_array((string)$contract['status'], self::NO_UPLOAD, true)) return false;
        if (!ContractPolicy::sees($this->db, $c, $contract) || !($v = $this->newestWord((int)$contract['id']))) return false;
        if (!class_exists('ContractApprovalService')) require_once __DIR__ . '/../ContractApprovalService.php';
        return (new ContractApprovalService($this->db, $this))->waitingFor((int)$contract['id'], (int)$v['id'], (int)$c['uid']) > 0;
    }

    /** In intake and drafting the contract is with procurement: its members may upload any version then, so also edit here. */
    private static function isWithProcurement(array $c, array $contract): bool
    {
        return !empty($c['procurement']) && in_array((string)$contract['status'], ['intake', 'drafting'], true);
    }

    /**
     * May this person edit the contract's Word document in the browser? Whoever may add versions and is assigned, or is
     * in procurement while the contract is in intake or drafting; and procurement asked to review it.
     */
    public function canEditInBrowser(array $c, array $contract): bool
    {
        return self::enabled() && empty($c['api']) && empty($c['impersonated']) && empty($c['read_only']) && empty($contract['inactive'])
            && !ContractPolicy::readOnly($this->db, $c, $contract)
            && (($this->canUpload($c, $contract) && ($this->isAssigned($c, $contract) || self::isWithProcurement($c, $contract))) || $this->isAskedToReview($c, $contract));
    }

    /** The newest version, if it is a Word file. */
    public function newestWord(int $contractId): ?array
    {
        $r = $this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $contractId]);
        $v = $r ? $this->version($contractId, (int)$r['id']) : null;
        return $v && $v['mime_type'] === ContractDocx::MIME ? $v : null;
    }

    /** The contract and the version to edit: always the newest. Throws when this person may not, or a newer one exists. */
    private function forBrowserEdit(array $c, int $contractId, int $versionId): array
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canEditInBrowser($c, $contract)) throw new RuntimeException('contracts.err_denied');
        if (!$this->version($contractId, $versionId)) throw new InvalidArgumentException('contracts.err_version');
        $v = $this->newestWord($contractId);
        if (!$v || (int)$v['id'] !== $versionId) throw new RuntimeException('contracts.ed_err_newer');
        return [$contract, $v];
    }

    /** The document as the editor opens it: tracking locked on. The lock is only in this copy, never in a version. */
    public function openInBrowser(array $c, int $contractId, int $versionId): string
    {
        [, $v] = $this->forBrowserEdit($c, $contractId, $versionId);
        $bytes = ContractDocx::editorCopy($this->versionBytes($v));
        $this->logEvent($contractId, $c, 'browser_edit_opened', ['version' => (int)$v['version_no']]);
        return $bytes;
    }

    /** The name the editor puts on new changes (the version saved shows the person's own name). */
    public function browserAuthor(array $c, array $v): string
    {
        return ContractDocx::editorAuthor($this->versionBytes($v), (string)$c['name']);
    }

    /**
     * "Create a Copy" in the editor: the file to keep on the own computer, without the lock. Still works when someone
     * added a newer version meanwhile, so no work is lost. Nothing is stored.
     */
    public function copyFromBrowser(array $c, int $contractId, int $versionId, string $sent): string
    {
        if (strlen($sent) > self::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canEditInBrowser($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v || $v['mime_type'] !== ContractDocx::MIME) throw new InvalidArgumentException('contracts.err_version');
        $bytes = ContractDocx::editorDownload($sent, $this->browserAuthor($c, $v), (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
        $this->logEvent($contractId, $c, 'browser_edit_copied', ['version' => (int)$v['version_no'], 'sha256' => hash('sha256', $bytes)]);
        return $bytes;
    }

    /**
     * Can the editor give this document back unchanged? Asked right after opening, before anyone types: a file with
     * something the editor writes differently is better edited in Word. $sent is the document as the editor saves it.
     */
    public function browserCanKeep(array $c, int $contractId, int $versionId, string $sent): bool
    {
        if (strlen($sent) > self::MAX_BYTES) return false;
        [, $v] = $this->forBrowserEdit($c, $contractId, $versionId);
        try {
            [, $changes, $comments] = ContractDocx::trackedOnly($this->versionBytes($v), $sent, $this->browserAuthor($c, $v), (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            return !$changes && !$comments;
        } catch (ContractDocxException $e) {
            $this->logEvent($contractId, $c, 'browser_edit_unfit', ['version' => (int)$v['version_no'], 'reason' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Save what the editor sent as a new version. Everything is checked against the version it was made from: only
     * tracked changes and comments may have been added (ContractDocx::trackedOnly). Returns the new version's row.
     */
    public function saveFromBrowser(array $c, int $contractId, int $versionId, string $sent): array
    {
        if (strlen($sent) > self::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        // Two people saving at the same moment: the second is told, not silently put on top.
        $lock = 'clm_edit_' . $contractId;
        if ((int)($this->db->fetchOne("SELECT GET_LOCK(:l, 10) AS ok", [':l' => $lock])['ok'] ?? 0) !== 1) throw new RuntimeException('contracts.err_generic');
        $tmp = tempnam(sys_get_temp_dir(), 'ced_');
        try {
            [, $v] = $this->forBrowserEdit($c, $contractId, $versionId);
            $base = $this->versionBytes($v);
            $as = ContractDocx::editorAuthor($base, (string)$c['name']);
            try {
                [$bytes, $changes, $comments] = ContractDocx::trackedOnly($base, $sent, $as, (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            } catch (ContractDocxException $e) {
                $this->logEvent($contractId, $c, 'browser_edit_refused', ['version' => (int)$v['version_no'], 'reason' => $e->getMessage()]);
                throw $e;
            }
            if (!$changes && !$comments) throw new InvalidArgumentException('contracts.ed_err_nothing');
            file_put_contents($tmp, $bytes);
            $this->savingReview = $contractId; // forBrowserEdit() above has checked the right to save
            $vid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                     t('contracts.ed_note', (int)$v['version_no']));
            $this->copyCommentFlags((int)$v['id'], $vid);
            $nv = $this->version($contractId, $vid);
            $this->logEvent($contractId, $c, 'browser_edit_saved', ['version' => (int)$nv['version_no'], 'from' => (int)$v['version_no'], 'changes' => $changes, 'comments' => $comments]);
            Auth::recordEvent($c['uid'] ?: null, 'contract_browser_edit', 'contracts', $contractId,
                              ['new' => ['version' => (int)$nv['version_no'], 'from' => (int)$v['version_no'], 'changes' => $changes, 'comments' => $comments]]);
            return $nv;
        } finally {
            $this->savingReview = 0;
            @unlink($tmp);
            $this->db->query("SELECT RELEASE_LOCK(:l)", [':l' => $lock]);
        }
    }
}
