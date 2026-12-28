<?php
// ContractService: Adding versions, delegation, and the tamper-evident event chain. A trait of ContractService: methods
// only; its constants and properties stay on the class.

trait ContractServiceLifecycle
{
    // Events a reader causes without changing anything: allowed with temporary read access (logEvent).
    const READ_EVENTS = ['downloaded', 'pdf_downloaded', 'redline_downloaded', 'review_copy_downloaded', 'sign_pdf_downloaded',
                         'notice_letter_downloaded', 'notice_proof_downloaded',
                         // The named owner of an obligation reports on it, also with temporary read access only.
                         'obligation_sent', 'obligation_proof_downloaded'];

    /**
     * $c from ctx(), or from ContractPortalService::portalCtx() for an upload
     * through the vendor portal (that service checks the link first; here a
     * portal upload is always "counterparty" and only the status gates it).
     * $defaultBase: compare with this version when the file carries no stamp.
     */
    public function addVersion(array $c, int $id, string $path, string $origName, string $source, ?int $basedOn, string $note, ?int $defaultBase = null): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $portalLink = !empty($c['portal_link_id']) ? (int)$c['portal_link_id'] : null;
        if ($portalLink) {
            if (in_array((string)$contract['status'], self::NO_UPLOAD, true)) throw new RuntimeException('contracts.err_locked');
            $source = 'counterparty';
            $basedOn = null;
        } elseif (!$this->canUpload($c, $contract) && $this->savingReview !== $id) {
            throw new RuntimeException('contracts.err_locked');
        }
        if (!in_array($source, ['internal', 'counterparty'], true)) throw new InvalidArgumentException('contracts.err_source');
        $size = @filesize($path);
        if (!$size) throw new InvalidArgumentException('contracts.err_file');
        if ($size > self::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime !== self::PDF) {
            if (!in_array($mime, [ContractDocx::MIME, 'application/zip', 'application/octet-stream'], true) || !ContractDocx::isDocx($path)) {
                throw new InvalidArgumentException('contracts.err_type_file');
            }
            $mime = ContractDocx::MIME;
        }
        try {
            $scan = (new VirusScanService())->scan($path);
            if (empty($scan['clean'])) throw new InvalidArgumentException('contracts.err_malware');
        } catch (RuntimeException $e) {
            if ($e instanceof InvalidArgumentException) throw $e;
            throw new RuntimeException('contracts.err_scan_unavailable');
        }

        if ($mime === self::PDF) {
            $text = ContractDocx::pdfText($path);
            $an = ['format' => 'pdf', 'accepted' => $text, 'rejected' => $text, 'stats' => ['insertions' => 0, 'deletions' => 0, 'moves' => 0, 'formatting' => 0],
                   'authors' => [], 'hidden' => [], 'risks' => [], 'comments' => [], 'meta' => []];
        } else {
            $an = ContractDocx::analyze($path) + ['format' => 'docx'];
        }
        $bytes = (string)file_get_contents($path);
        $sha = hash('sha256', $bytes);
        $name = mb_substr(basename(str_replace(["\0", '\\'], ['', '/'], $origName)), 0, 255) ?: 'document';

        // A copy we sent ("for the other party") carries a stamp naming its
        // version: a returned copy is compared with exactly what was sent.
        if ($mime === ContractDocx::MIME) {
            $stampRaw = '';
            try { $stampRaw = ContractDocx::readStamp($bytes); } catch (Throwable $e) { }
            if ($stampRaw !== '') {
                $st = $this->readStamp($stampRaw);
                $sent = $st && $st[0] === $id ? $this->version($id, $st[1]) : null;
                if (!$st) $an['returned'] = ['status' => 'invalid'];
                elseif ($st[0] !== $id) $an['returned'] = ['status' => 'other_contract'];
                elseif (!$sent) $an['returned'] = ['status' => 'invalid'];
                else {
                    $an['returned'] = ['status' => 'matched', 'version_id' => (int)$sent['id'], 'version_no' => (int)$sent['version_no'],
                                       'override' => $basedOn && $basedOn !== (int)$sent['id']];
                    // A version of ours made from a returned file keeps that file's stamp: nobody sent this one back.
                    if ($source === 'internal' && !empty($an['returned']['override'])) unset($an['returned']);
                    if (!$basedOn) $basedOn = (int)$sent['id'];
                }
            }
        }

        // Silent changes: what we sent vs what came back with its tracked changes rejected.
        $base = null;
        if (!$basedOn && $defaultBase) $basedOn = $defaultBase;
        if ($basedOn) {
            $base = $this->version($id, $basedOn);
            if (!$base) throw new InvalidArgumentException('contracts.err_version');
        } elseif ($source === 'counterparty') {
            $r = $this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c AND source = 'internal' ORDER BY version_no DESC LIMIT 1", [':c' => $id]);
            if ($r) $base = $this->version($id, (int)$r['id']);
        }
        $silent = null;
        if ($base && $source === 'counterparty') {
            $basePdf = $base['mime_type'] === self::PDF; $newPdf = $mime === self::PDF;
            $pdf = $basePdf || $newPdf;
            $theirs = $an['rejected'];
            $oursPending = [];
            if (!$pdf) [$theirs, $oursPending] = $this->asTheyLeftIt($base, $bytes, $an['rejected']);
            [$baseText, $newText] = self::comparable($this->versionText($base, 'accepted'), $basePdf, $theirs, $newPdf);
            $changes = TextDiff::changes(self::withoutMarkers($baseText), self::withoutMarkers($newText));
            // A paragraph of ours that was still a tracked insertion when we sent it and is
            // gone now: they rejected our change (Word leaves no trace of a rejection).
            $norm = fn($t) => trim((string)preg_replace('/\s+/u', ' ', (string)$t));
            foreach ($changes as &$chg) {
                if ($chg['kind'] === 'removed' && isset($oursPending[$norm($chg['before'])])) $chg['ours_rejected'] = true;
            }
            unset($chg);
            $an['silent'] = ['base_version_id' => (int)$base['id'], 'base_version_no' => (int)$base['version_no'],
                             'method' => $pdf ? 'pdf_text' : 'docx_rejected', 'changes' => $changes];
            $silent = count($changes);
        }

        $analysis = $an;
        unset($analysis['accepted'], $analysis['rejected']);
        $this->db->beginFresh('contracts', $id);
        try {
            $no = (int)($this->db->fetchOne("SELECT COALESCE(MAX(version_no), 0) + 1 AS n FROM contract_versions WHERE contract_id = :c", [':c' => $id])['n'] ?? 1);
            // The checks above took a while (virus scan, reading the file). Somebody may have locked the contract meanwhile.
            $now = $this->get($id);
            if (!$now || ($portalLink ? in_array((string)$now['status'], self::NO_UPLOAD, true) : !$this->canUpload($c, $now) && $this->savingReview !== $id)) throw new RuntimeException('contracts.err_locked');
            if ($portalLink && $this->db->fetchOne("SELECT 1 FROM contract_portal_links WHERE id = :l AND revoked_at IS NOT NULL", [':l' => $portalLink])) throw new RuntimeException('contract-portal.err_closed');
            if ($this->nextMustBe && $no !== $this->nextMustBe[0]) throw new RuntimeException($this->nextMustBe[1]);
            $vid = (int)$this->db->insert('contract_versions', [
                'contract_id' => $id, 'version_no' => $no, 'source' => $source,
                'based_on_version_id' => $base ? (int)$base['id'] : null,
                'original_filename' => $name, 'mime_type' => $mime, 'file_size' => strlen($bytes), 'sha256' => $sha,
                'encrypted_data' => $this->enc()->encryptRaw($bytes),
                'text_accepted' => $this->enc()->encrypt(array_values($an['accepted'])),
                'text_rejected' => $this->enc()->encrypt(array_values($an['rejected'])),
                'analysis' => $this->enc()->encrypt($analysis),
                'tracked_insertions' => (int)$an['stats']['insertions'] + (int)$an['stats']['moves'],
                'tracked_deletions' => (int)$an['stats']['deletions'],
                'tracked_formatting' => (int)$an['stats']['formatting'],
                // Signature-tool placeholders are listed but are not "hidden text".
                'comment_count' => count($an['comments']), 'hidden_count' => count(ContractDocx::realHidden($an['hidden'])),
                'risk_count' => count($an['risks']), 'silent_count' => $silent,
                'note' => mb_substr(trim($note), 0, 1000), 'uploaded_by' => $c['uid'] ?: null,
                'portal_link_id' => $portalLink,
            ]);
            $this->db->query("UPDATE contracts SET updated_at = CURRENT_TIMESTAMP WHERE id = :id", [':id' => $id]);
            $this->logEvent($id, $c, 'version_uploaded', [
                'version' => $no, 'source' => $source, 'file' => $name, 'sha256' => $sha, 'bytes' => strlen($bytes),
                'based_on' => $base ? (int)$base['version_no'] : null, 'silent_changes' => $silent,
                'hidden_text' => count(ContractDocx::realHidden($an['hidden'])),
                'signature_placeholders' => count($an['hidden']) - count(ContractDocx::realHidden($an['hidden'])), 'risks' => count($an['risks']),
                'returned' => $an['returned']['status'] ?? null,
                'portal_link' => $portalLink,
            ]);
            if ($this->withVersion) ($this->withVersion)($vid);
            // Whoever was here only to approve the version before this one is done.
            if (!class_exists('ContractAccessService')) require_once __DIR__ . '/../ContractAccessService.php';
            (new ContractAccessService($this->db, $this))->endTaskAccess($id, ['uid' => 0, 'name' => 'system']);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_version_upload', 'contracts', $id,
                          ['new' => ['version' => $no, 'source' => $source, 'sha256' => $sha, 'silent_changes' => $silent]]);
        return $vid;
    }

    public function delegate(array $c, int $id, int $userId): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        // Edit access has no effect on a finished contract.
        if (in_array($contract['status'], self::CLOSED, true)) throw new RuntimeException('contracts.err_delegate_closed');
        if (!in_array($userId, array_map(fn($u) => (int)$u['id'], $this->groupMembers('procurement')), true)) {
            throw new InvalidArgumentException('contracts.err_delegate_user');
        }
        if ($this->isDelegate($id, $userId)) return;
        $this->db->beginFresh('contracts', $id);
        try {
            $this->db->insert('contract_delegations', ['contract_id' => $id, 'user_id' => $userId, 'granted_by' => $c['uid'] ?: null]);
            // A delegate of a restricted contract must be able to open it.
            $k = $this->db->fetchOne("SELECT restricted FROM contracts WHERE id = :id", [':id' => $id]);
            if (!empty($k['restricted'])) (new ContractAccessService($this->db, $this))->ensureListed($id, $userId, 'Delegated edit rights', (int)$c['uid']);
            $this->logEvent($id, $c, 'delegated', ['user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_delegate', 'contracts', $id, ['new' => ['user_id' => $userId]]);
    }

    public function revokeDelegation(array $c, int $id, int $userId): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        if (!$this->isDelegate($id, $userId)) return;
        $this->db->beginFresh('contracts', $id);
        try {
            $this->db->update('contract_delegations', ['revoked_at' => gmdate('Y-m-d H:i:s'), 'revoked_by' => $c['uid'] ?: null],
                              'contract_id = :c AND user_id = :u AND revoked_at IS NULL', [':c' => $id, ':u' => $userId]);
            $this->logEvent($id, $c, 'delegation_revoked', ['user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_delegate_revoke', 'contracts', $id, ['old' => ['user_id' => $userId]]);
    }

    // ------------------------------------------------------------------
    // Hash-chained activity log
    // ------------------------------------------------------------------

    private static function chainHash(string $prev, int $cid, ?int $uid, string $event, string $detail, string $at): string
    {
        return hash('sha256', implode("\n", [$prev, $cid, (string)($uid ?? ''), $event, $detail, $at]));
    }

    /** Append an event. Callers that change data wrap both in one transaction. */
    public function logEvent(int $contractId, array $c, string $event, array $detail): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginFresh();
        try {
            $k = $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            // Every change of a contract is logged here: someone who only has temporary read access changes nothing.
            if ($k && !in_array($event, self::READ_EVENTS, true) && ContractPolicy::readOnly($this->db, $c, $k)) {
                throw new RuntimeException('contracts.err_read_only');
            }
            $prev = (string)($this->db->fetchOne("SELECT hash FROM contract_events WHERE contract_id = :c ORDER BY id DESC LIMIT 1",
                                                 [':c' => $contractId])['hash'] ?? str_repeat('0', 64));
            $uid = !empty($c['uid']) ? (int)$c['uid'] : null;
            $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $at = gmdate('Y-m-d H:i:s');
            $this->db->insert('contract_events', [
                'contract_id' => $contractId, 'user_id' => $uid, 'user_name' => mb_substr((string)($c['name'] ?? ''), 0, 255),
                'event' => $event, 'detail' => $json, 'ip_address' => mb_substr((string)($c['ip'] ?? ''), 0, 45),
                'created_at' => $at, 'prev_hash' => $prev, 'hash' => self::chainHash($prev, $contractId, $uid, $event, $json, $at),
            ]);
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own) $this->db->rollback();
            throw $e;
        }
    }

    public function events(int $contractId, int $limit = 500): array
    {
        return $this->db->fetchAll("SELECT * FROM contract_events WHERE contract_id = :c ORDER BY id DESC LIMIT " . max(1, min(5000, $limit)),
                                   [':c' => $contractId]);
    }

    /** ['ok' => bool, 'count' => n, 'broken_at' => event id or null]. */
    public function verifyChain(int $contractId): array
    {
        $prev = str_repeat('0', 64);
        $n = 0;
        foreach ($this->db->fetchAll("SELECT * FROM contract_events WHERE contract_id = :c ORDER BY id ASC", [':c' => $contractId]) as $e) {
            $n++;
            $uid = $e['user_id'] !== null ? (int)$e['user_id'] : null;
            $h = self::chainHash($prev, $contractId, $uid, (string)$e['event'], (string)$e['detail'], (string)$e['created_at']);
            if (!hash_equals((string)$e['prev_hash'], $prev) || !hash_equals((string)$e['hash'], $h)) {
                return ['ok' => false, 'count' => $n, 'broken_at' => (int)$e['id']];
            }
            $prev = $h;
        }
        return ['ok' => true, 'count' => $n, 'broken_at' => null];
    }
}
