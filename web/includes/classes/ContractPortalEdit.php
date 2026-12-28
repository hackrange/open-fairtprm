<?php
/**
 * ContractPortalEdit - editing the shared version in the browser, for the other party. A trait of ContractPortalService.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Works only for a verified visitor of an open link that allows it, and only on the copy that link shares (internal
 * comments left out). Two modes: 'comment' (comments only) and 'redline' (tracked changes and comments).
 *   - The copy that was opened is kept, encrypted. Every save is checked against exactly that copy: anything that is
 *     not a tracked change or a comment by this person is refused (ContractDocx::trackedOnly).
 *   - A draft is private. No internal page, list, count or email shows it until the person submits it.
 *   - Submitting goes the same way as uploading a Word file: limits, malware scan, comparison, notice to Legal.
 */
trait ContractPortalEdit
{
    /** Editing modes of a link, from the least to the most it allows. */
    public static function editModes(): array
    {
        return ['none', 'comment', 'redline'];
    }

    private function draftRow(int $linkId): ?array
    {
        return $this->db->fetchOne("SELECT * FROM contract_portal_drafts WHERE link_id = :l", [':l' => $linkId]) ?: null;
    }

    /** 'comment', 'redline' or 'none'. A draft that was begun keeps the mode it was begun in, so no work is lost. */
    public function editMode(array $l, array $contract, ?array $row = null): string
    {
        $mode = (string)($l['edit_mode'] ?? 'none');
        if (!in_array($mode, ['comment', 'redline'], true) || !$this->canUploadVia($l, $contract)) return 'none';
        $row ??= $this->draftRow((int)$l['id']);
        return $row && $row['draft'] !== null && in_array($row['mode'], ['comment', 'redline'], true) ? (string)$row['mode'] : $mode;
    }

    /** What the portal page says about editing: mode, and when a draft was saved. Null when editing is not offered. */
    public function editInfo(array $l): ?array
    {
        $contract = $this->svc->get((int)$l['contract_id']);
        $v = $contract ? $this->svc->version((int)$l['contract_id'], (int)$l['version_id']) : null;
        if (!$v || $v['mime_type'] !== ContractDocx::MIME || $this->state($l, $contract) !== 'open') return null;
        $row = $this->draftRow((int)$l['id']);
        $mode = $this->editMode($l, $contract, $row);
        return $mode === 'none' ? null : ['mode' => $mode, 'draft_at' => $row && $row['draft'] !== null ? (string)$row['saved_at'] : ''];
    }

    /** [contract, version, draft row or null, mode] for a verified visitor who may edit; throws otherwise. */
    private function requireEdit(array $l): array
    {
        $contract = $this->requireOpen($l);
        if (!$this->isVerified($l)) throw new RuntimeException('contract-portal.err_verify');
        $v = $this->svc->version((int)$l['contract_id'], (int)$l['version_id']);
        $row = $this->draftRow((int)$l['id']);
        $mode = $this->editMode($l, $contract, $row);
        if ($mode === 'none' || !$v || $v['mime_type'] !== ContractDocx::MIME) throw new RuntimeException('contract-portal.err_edit_closed');
        return [$contract, $v, $row, $mode];
    }

    /** One more call for this link; refused past MAX_EDIT_CALLS an hour. A draft being sent is left alone meanwhile. */
    private function claimCall(array $row, bool $keepCopy = false): void
    {
        $hour = gmdate('Y-m-d H:i:s', time() - 3600);
        $st = $this->db->query(
            "UPDATE contract_portal_drafts SET calls = IF(calls_at IS NULL OR calls_at <= :h1, 1, calls + 1), calls_at = IF(calls_at IS NULL OR calls_at <= :h2, :n, calls_at)
              WHERE link_id = :l AND (calls_at IS NULL OR calls_at <= :h3 OR calls < :max)",
            [':h1' => $hour, ':h2' => $hour, ':h3' => $hour, ':n' => self::now(), ':l' => (int)$row['link_id'], ':max' => self::MAX_EDIT_CALLS + ($keepCopy ? 60 : 0)]);
        if ($st->rowCount() !== 1 || (!$keepCopy && $this->sending($row))) throw new RuntimeException('contract-portal.err_slow_down');
    }

    /** Is this draft being sent right now? Only for a few minutes: a request that died does not block it for good. */
    private function sending(array $row): bool
    {
        return $row['sending_at'] !== null && self::ts($row['sending_at']) > time() - self::SENDING_TTL;
    }

    private static function editorName(array $l): string
    {
        return trim((string)$l['recipient_name']) !== '' ? (string)$l['recipient_name'] : (string)$l['recipient_email'];
    }

    /** The row with the copy to edit: made now, or the one there is while a draft is based on it. [row, version] */
    private function freshBase(array $l): array
    {
        [, $v, $row, $mode] = $this->requireEdit($l);
        $id = (int)$l['id'];
        if ($row) $this->claimCall($row);
        if (!$row || $row['draft'] === null) {
            [$base, , $kept] = $this->svc->shareableCopy((int)$l['contract_id'], $v);
            // The same comments are shared and the mode is the same: the copy already opened in another tab stays good.
            $key = hash('sha256', json_encode([$mode, (int)$v['id'], array_column($kept, 'id')]));
            if (!$row || !hash_equals((string)$row['base_key'], $key)) {
                $this->db->query(
                    "INSERT INTO contract_portal_drafts (link_id, mode, base_key, base, draft, rev, saved_at) VALUES (:l, :m, :k, :b, NULL, 1, NULL)
                     ON DUPLICATE KEY UPDATE rev = IF(draft IS NULL, rev + 1, rev), mode = IF(draft IS NULL, VALUES(mode), mode),
                         base_key = IF(draft IS NULL, VALUES(base_key), base_key), base = IF(draft IS NULL, VALUES(base), base)",
                    [':l' => $id, ':m' => $mode, ':k' => $key, ':b' => $this->enc()->encryptRaw($base)]);
                $row = $this->draftRow($id);
                if (!$row) throw new RuntimeException('contract-portal.err_generic');
            }
        }
        return [$row, $v];
    }

    /**
     * Open the shared copy, or the draft made from it. Returns [bytes for the editor, revision].
     * The copy is made once; it is made again only while there is no draft.
     */
    public function openEditor(array $l): array
    {
        [$row, $v] = $this->freshBase($l);
        $id = (int)$l['id'];
        $base = $this->draftBytes($row, 'base');
        $doc = $row['draft'] !== null ? $this->draftBytes($row, 'draft') : $base;
        $this->svc->logEvent((int)$l['contract_id'], self::portalCtx($l), 'portal_edit_opened', ['link' => $id, 'version' => (int)$v['version_no'], 'mode' => (string)$row['mode']]);
        return [ContractDocx::editorCopy($doc, $row['mode'] === 'comment' ? 'comments' : 'trackedChanges'), (int)$row['rev']];
    }

    /** The author name the editor puts on new changes. A name of its own, so nobody else's change can pass as theirs. */
    public function editAuthor(array $l): string
    {
        return ContractDocx::editorAuthor($this->draftBytes($this->freshBase($l)[0], 'base'), self::editorName($l));
    }

    private function draftBytes(array $row, string $col): string
    {
        $b = $this->enc()->decryptRaw((string)$row[$col]);
        if (!is_string($b) || $b === '') throw new RuntimeException('contract-portal.err_generic');
        return $b;
    }

    /** Check what the editor sent. Returns [clean bytes under the person's name, changes, comments]. */
    private function checkEdit(array $l, array $row, string $sent, bool $log = true): array
    {
        if ($sent === '' || strlen($sent) > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $base = $this->draftBytes($row, 'base');
        $name = self::editorName($l);
        try {
            $r = ContractDocx::trackedOnly($base, $sent, ContractDocx::editorAuthor($base, $name), $name, gmdate('Y-m-d\TH:i:s\Z'));
        } catch (ContractDocxException $e) {
            if ($log) $this->svc->logEvent((int)$l['contract_id'], self::portalCtx($l), 'portal_edit_refused', ['link' => (int)$l['id'], 'reason' => $e->getMessage()]);
            throw $e;
        }
        // Comments only: a change of the text is refused here, whatever the page let through.
        if ($row['mode'] === 'comment' && $r[1] > 0) throw new RuntimeException('contract-portal.err_comment_only');
        return $r;
    }

    /** The draft row this call is about. Another tab saved or submitted meanwhile, or the copy changed: refused. */
    private function editRow(array $l, int $rev): array
    {
        [$contract, $v, $row] = $this->requireEdit($l);
        if (!$row || (int)$row['rev'] !== $rev) throw new RuntimeException('contract-portal.err_edit_newer');
        $this->claimCall($row);
        return [$contract, $v, $row];
    }

    /** Right after opening: can the editor give the document back unchanged? Nothing is stored. */
    public function editorCanKeep(array $l, string $sent, int $rev): bool
    {
        [, , $row] = $this->editRow($l, $rev);
        try {
            [, $changes, $comments] = $this->checkEdit($l, $row, $sent, false);
            return $row['draft'] !== null || (!$changes && !$comments);
        } catch (ContractDocxException $e) {
            return false;
        }
    }

    /** Keep a private draft. Returns the new revision. */
    public function saveDraft(array $l, string $sent, int $rev): int
    {
        [, , $row] = $this->editRow($l, $rev);
        $this->checkEdit($l, $row, $sent);
        $st = $this->db->query(
            "UPDATE contract_portal_drafts SET draft = :d, rev = rev + 1, saves = saves + 1, saved_at = :n
              WHERE link_id = :l AND rev = :r AND (sending_at IS NULL OR sending_at <= :s) AND saves < :max AND (saved_at IS NULL OR saved_at <= :gap)",
            [':d' => $this->enc()->encryptRaw($sent), ':n' => self::now(), ':l' => (int)$l['id'], ':r' => $rev, ':max' => self::MAX_DRAFT_SAVES,
             ':s' => gmdate('Y-m-d H:i:s', time() - self::SENDING_TTL), ':gap' => gmdate('Y-m-d H:i:s', time() - self::DRAFT_GAP)]);
        if ($st->rowCount() !== 1) {
            $now = $this->draftRow((int)$l['id']);
            throw new RuntimeException($now && (int)$now['rev'] === $rev ? 'contract-portal.err_slow_down' : 'contract-portal.err_edit_newer');
        }
        return $rev + 1;
    }

    /** Give up the draft and start from the shared copy again. */
    public function discardDraft(array $l): void
    {
        [, , $row] = $this->requireEdit($l);
        if (!$row) return;
        $this->claimCall($row);
        $this->emptyDraft((int)$l['id'], (int)$row['rev']);
    }

    /** A new link for the same person, name, version and mode: a draft begun with the old link comes along. Inside create(). */
    private function carryDraft(array $oldLinks, int $newLink, int $versionId, string $name, string $mode): void
    {
        foreach ($oldLinks as $o) {
            $st = $this->db->query(
                "UPDATE contract_portal_drafts d JOIN contract_portal_links l ON l.id = d.link_id SET d.link_id = :new
                  WHERE d.link_id = :old AND d.draft IS NOT NULL AND l.version_id = :v AND l.recipient_name = :n AND d.mode = :m AND (d.sending_at IS NULL OR d.sending_at <= :s)",
                [':m' => $mode, ':s' => gmdate('Y-m-d H:i:s', time() - self::SENDING_TTL), ':new' => $newLink, ':old' => (int)$o, ':v' => $versionId, ':n' => $name]);
            if ($st->rowCount() > 0) return;
        }
    }

    /** Emptied, not deleted: the revision goes on counting, so an old tab can never write over newer work. */
    private function emptyDraft(int $linkId, int $rev): void
    {
        $this->db->query("UPDATE contract_portal_drafts SET draft = NULL, base = '', base_key = '', saved_at = NULL, sending_at = NULL, rev = rev + 1 WHERE link_id = :l AND rev = :r", [':l' => $linkId, ':r' => $rev]);
    }

    /** The document as a file to keep: the person's changes under their name, the lock taken off. Nothing is stored. */
    public function editorFile(array $l, string $sent, int $rev): string
    {
        [, , $row] = $this->requireEdit($l);
        if (!$row || $row['base'] === '') throw new RuntimeException('contract-portal.err_edit_newer');
        $this->claimCall($row, true); // also while it is being sent: this is how work is kept
        if ((int)$row['rev'] === $rev) return $this->checkEdit($l, $row, $sent)[0];
        // Someone saved in another tab: nothing of ours goes in, the person only gets back what they sent.
        if ($sent === '' || strlen($sent) > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $name = self::editorName($l);
        return ContractDocx::editorDownload($sent, ContractDocx::editorAuthor($this->draftBytes($row, 'base'), $name), $name, gmdate('Y-m-d\TH:i:s\Z'));
    }

    /** Send the changes to Legal: a new version from the other party. Returns its number. */
    public function submitEdit(array $l, string $sent, int $rev, string $note): int
    {
        [, $v, $row] = $this->editRow($l, $rev);
        [$bytes, $changes, $comments] = $this->checkEdit($l, $row, $sent);
        if (!$changes && !$comments) throw new InvalidArgumentException('contract-portal.err_edit_nothing');
        $id = (int)$l['id'];
        // Claimed first: pressing twice, or in two tabs, sends it once. No tab can save or open the draft meanwhile.
        $st = $this->db->query("UPDATE contract_portal_drafts SET rev = rev + 1, sending_at = :n WHERE link_id = :l AND rev = :r AND (sending_at IS NULL OR sending_at <= :s)",
                               [':n' => self::now(), ':l' => $id, ':r' => $rev, ':s' => gmdate('Y-m-d H:i:s', time() - self::SENDING_TTL)]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contract-portal.err_edit_newer');
        $tmp = tempnam(sys_get_temp_dir(), 'cpe_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->upload($l, $tmp, (string)$v['original_filename'], $note);
        } catch (Throwable $e) {
            $this->db->query("UPDATE contract_portal_drafts SET rev = :r, sending_at = NULL WHERE link_id = :l AND rev = :n", [':r' => $rev, ':l' => $id, ':n' => $rev + 1]);
            throw $e;
        } finally {
            @unlink($tmp);
        }
        $this->emptyDraft($id, $rev + 1);
        $no = (int)($this->svc->version((int)$l['contract_id'], $vid)['version_no'] ?? 0);
        $this->svc->logEvent((int)$l['contract_id'], self::portalCtx($l), 'portal_edit_submitted',
                             ['link' => $id, 'version' => $no, 'from' => (int)$v['version_no'], 'changes' => $changes, 'comments' => $comments]);
        return $no;
    }

    /** Change what an open link allows. Legal side and delegates, like revoking; in the activity and the audit log. */
    public function setEditMode(array $c, int $contractId, int $linkId, string $mode): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canShare($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $l = $this->db->fetchOne("SELECT * FROM contract_portal_links WHERE id = :id AND contract_id = :c", [':id' => $linkId, ':c' => $contractId]);
        if (!$l || $this->state($l, $contract) !== 'open') throw new InvalidArgumentException('contracts.err_portal_link');
        if (!in_array($mode, self::editModes(), true) || ($mode !== 'none' && !(int)$l['allow_upload'])) throw new InvalidArgumentException('contracts.err_portal_mode');
        if ($mode === (string)$l['edit_mode']) return;
        $this->db->beginFresh('contracts', $contractId);
        try {
            $this->db->update('contract_portal_links', ['edit_mode' => $mode], 'id = :id', [':id' => $linkId]);
            $this->svc->logEvent($contractId, $c, 'portal_mode', ['link' => $linkId, 'email' => (string)$l['recipient_email'], 'from' => (string)$l['edit_mode'], 'to' => $mode]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_portal_mode', 'contracts', $contractId, ['old' => ['link' => $linkId, 'mode' => (string)$l['edit_mode']], 'new' => ['mode' => $mode]]);
    }

    /** Drafts of links that no longer work are deleted; those of an expired link stay 30 days, for a new link. Daily job. Returns how many. */
    public function purgeDrafts(): int
    {
        return $this->db->query(
            "DELETE d FROM contract_portal_drafts d JOIN contract_portal_links l ON l.id = d.link_id JOIN contracts k ON k.id = l.contract_id
              WHERE l.revoked_at IS NOT NULL OR l.expires_at <= :n OR k.status IN ('executed', 'expired', 'terminated')", [':n' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)])->rowCount();
    }
}
