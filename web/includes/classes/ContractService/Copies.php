<?php
// ContractService: Version names, drafts, external and shareable copies, stamps, revisions, agreement, restore. A trait
// of ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceCopies
{
    /**
     * File name for a version this app makes from another: the original name
     * without any "_vNN" or suffix earlier steps added, then "_v" and the
     * number the new version gets ("ACME.docx" -> "ACME_v20.docx", and
     * "ACME-reviewed-protections.docx" or "ACME_v19.docx" -> "ACME_v20.docx").
     */
    public function versionName(int $contractId, string $original, int $max = 200): string
    {
        $base = preg_replace('/\.(docx|pdf)$/i', '', $original) ?? $original;
        $re = '/(?:[-_ ](?:' . implode('|', array_map(fn($x) => preg_quote($x, '/'), self::NAME_SUFFIXES)) . ')|[-_ ]v\d+)$/i';
        for ($i = 0; $i < 50 && preg_match($re, $base); $i++) $base = preg_replace($re, '', $base) ?? $base;
        $base = trim($base) !== '' ? trim($base) : 'contract';
        $next = (int)($this->db->fetchOne("SELECT COALESCE(MAX(version_no), 0) + 1 AS n FROM contract_versions WHERE contract_id = :c", [':c' => $contractId])['n'] ?? 1);
        return mb_substr($base, 0, $max) . '_v' . $next . '.docx';
    }

    /** Version numbers whose content a later restore of an earlier version left behind. */
    public function droppedVersions(int $contractId): array
    {
        $from = [];
        foreach ($this->db->fetchAll("SELECT detail FROM contract_events WHERE contract_id = :c AND event = 'version_restored' ORDER BY id", [':c' => $contractId]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            $a = (int)($d['from'] ?? 0); $b = (int)($d['version'] ?? 0);
            if ($a > 0 && $a < $b) $from[$b] = $a;
        }
        if (!$from) return [];
        // Back from the newest version; a restored one continues at the version it was made from.
        $newest = (int)($this->db->fetchOne("SELECT MAX(version_no) n FROM contract_versions WHERE contract_id = :c", [':c' => $contractId])['n'] ?? 0);
        $kept = [];
        for ($n = $newest; $n > 0; $n = $from[$n] ?? $n - 1) $kept[$n] = true;
        return array_values(array_filter(range(1, max(1, $newest)), fn($n) => !isset($kept[$n])));
    }

    /**
     * The newest AI draft per playbook clause: key => [question_id, version (drafted on), edits (applicable),
     * applied (version it went into, 0 if not applied)]. Built from the hash-chained activity log.
     */
    public function draftsByClause(int $contractId): array
    {
        $out = []; $applied = [];
        // A draft that was withdrawn does not count; the one before it does again.
        $gone = array_flip(array_column($this->db->fetchAll("SELECT id FROM contract_ai_questions WHERE contract_id = :c AND status <> 'answered'", [':c' => $contractId]), 'id'));
        foreach ($this->db->fetchAll("SELECT event, detail FROM contract_events WHERE contract_id = :c
                                        AND event IN ('ai_edits_drafted', 'ai_suggestions_applied') ORDER BY id", [':c' => $contractId]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            if (!is_array($d)) continue;
            $qid = (int)($d['question_id'] ?? 0);
            if ($r['event'] === 'ai_suggestions_applied') { if ($qid) $applied[$qid] = (int)($d['version'] ?? 0); continue; }
            $k = is_string($d['key'] ?? null) ? $d['key'] : '';
            if ($k === '' || !$qid || isset($gone[$qid])) continue;
            $out[$k] = ['question_id' => $qid, 'version' => (int)($d['version'] ?? 0), 'edits' => (int)($d['applicable'] ?? 0), 'applied' => 0];
        }
        $gone = $this->droppedVersions($contractId);
        foreach ($out as &$o) $o['applied'] = in_array($applied[$o['question_id']] ?? 0, $gone, true) ? 0 : ($applied[$o['question_id']] ?? 0);
        unset($o);
        return $out;
    }

    /** Drafts (question ids) legal took off the list because they could no longer go in. */
    public function draftsDropped(int $contractId): array
    {
        $rows = $this->db->fetchAll("SELECT detail FROM contract_events WHERE contract_id = :c AND event = 'ai_draft_dropped'", [':c' => $contractId]);
        return array_map(fn($r) => (int)(json_decode((string)$r['detail'], true)['question_id'] ?? 0), $rows);
    }

    /** Clause keys added as protections (or replaced from the AI review), by the version number they were added in. */
    public function protectionsAdded(int $contractId): array
    {
        $out = [];
        $drafted = []; // question id => clause key, for applied drafts logged before the key was recorded
        foreach ($this->db->fetchAll("SELECT event, detail FROM contract_events WHERE contract_id = :c
                                        AND event IN ('protections_added', 'clause_replaced', 'ai_edits_drafted', 'ai_suggestions_applied') ORDER BY id",
                                     [':c' => $contractId]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            if (!is_array($d)) continue;
            if ($r['event'] === 'ai_edits_drafted') {
                if (is_string($d['key'] ?? null) && $d['key'] !== '') $drafted[(int)($d['question_id'] ?? 0)] = $d['key'];
                continue;
            }
            if ($r['event'] === 'ai_suggestions_applied') {
                $k = (string)($d['key'] ?? ($drafted[(int)($d['question_id'] ?? 0)] ?? ''));
                if ($k !== '' && (int)($d['count'] ?? 0) > 0) $out[$k] = (int)($d['version'] ?? 0);
                continue;
            }
            foreach ($r['event'] === 'clause_replaced' ? [(string)($d['key'] ?? '')] : (array)($d['keys'] ?? []) as $k) if ($k !== '') $out[(string)$k] = (int)($d['version'] ?? 0);
        }
        $gone = $this->droppedVersions($contractId);
        return array_filter($out, fn($v) => !in_array($v, $gone, true));
    }

    /**
     * A copy of a Word version for the other party: every internal comment
     * (and replies to it) removed. The stored file is not changed.
     * Returns [bytes, removedCount, keptCount].
     */
    public function externalCopy(array $c, int $contractId, int $versionId): array
    {
        if (!self::canView($c)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        [$bytes, $removed, $left] = $this->shareableCopy($contractId, $v);
        $this->logEvent($contractId, $c, 'external_copy', ['version' => (int)$v['version_no'], 'removed' => count($removed), 'kept' => count($left)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_external_copy', 'contracts', $contractId,
                          ['new' => ['version' => (int)$v['version_no'], 'removed' => count($removed), 'kept' => count($left)]]);
        return [$bytes, count($removed), count($left)];
    }

    /**
     * The bytes the other party may see: a Word version with every internal
     * comment (and replies to it) removed, Track Changes switched on, and
     * stamped with its version. Does no
     * access check: callers (externalCopy, the vendor portal) do.
     * Returns [bytes, removedIds, keptComments].
     */
    public function shareableCopy(int $contractId, array $v): array
    {
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        if (!ContractDocx::commentsInPlace($this->versionBytes($v))) throw new RuntimeException('contracts.err_comments_place');
        $list = $this->comments($contractId, (int)$v['id']);
        $internal = array_column(array_filter($list, fn($x) => $x['visibility'] === 'internal'), 'id');
        [$bytes, $removed] = ContractDocx::removeComments($this->versionBytes($v), $internal);
        $left = ContractDocx::listComments($bytes);
        // Never hand out a file that still holds an internal comment.
        if (array_intersect(array_column($left, 'id'), $internal)) throw new RuntimeException('contracts.err_generic');
        $bytes = ContractDocx::withoutNames($bytes);
        // Track Changes on, so every edit the other party makes shows as a tracked change.
        $bytes = ContractDocx::trackingOn($bytes);
        // Stamp it, so the copy the other party sends back is matched to this version.
        $bytes = ContractDocx::stamp($bytes, $this->stampFor($contractId, (int)$v['id']));
        return [$bytes, $removed, $left];
    }

    /**
     * The text of a returned Word file as the other party left it, for the
     * silent-change check. Their tracked changes are rejected (they are listed
     * separately), but tracked changes that were already pending in the version
     * we sent are OURS, still waiting on them: those count as accepted, so an
     * untracked edit inside one of them is seen in place, and a clause of ours
     * they have not decided on is not "removed". A change is ours when its
     * author and date match a tracked change in what we sent. Word keeps both
     * but saves the date to the minute (22:15:12 comes back as 22:15:00), so
     * dates are compared to the minute.
     * Returns [paragraphs, set of our pending inserted paragraphs (normalized)].
     */
    private function asTheyLeftIt(array $base, string $newBytes, array $rejected): array
    {
        try {
            $baseBytes = $this->versionBytes($base);
            $ours = ContractDocx::changeKeys($baseBytes);
            if (!$ours) return [$rejected, []];
            $pending = [];
            foreach (ContractDocx::listRevisions($baseBytes)['groups'] as $g) {
                if ($g['kind'] === 'insert' && trim($g['added']) !== '' && trim($g['added']) === trim($g['paragraph'])) {
                    $pending[trim((string)preg_replace('/\s+/u', ' ', $g['added']))] = true;
                }
            }
            // Nested changes too: their deletion inside our insertion is theirs, the insertion stays ours.
            [$resolved, $kept] = ContractDocx::rejectOthers($newBytes, $ours);
            if (!$kept) return [$rejected, $pending];
            $t = tempnam(sys_get_temp_dir(), 'csl_');
            try {
                file_put_contents($t, $resolved);
                $text = ContractDocx::analyze($t)['accepted'] ?? null;
            } finally {
                @unlink($t);
            }
            return [is_array($text) ? $text : $rejected, $pending];
        } catch (Throwable $e) {
            error_log('contract silent baseline: ' . $e->getMessage());
            return [$rejected, []];
        }
    }

    /** Per-install key for stamps; created on first use. */
    private function stampKey(): string
    {
        $k = (string)getAppConfig('clm_stamp_key', '');
        if (strlen($k) < 32) {
            $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_stamp_key', :v)", [':v' => bin2hex(random_bytes(32))]);
            $k = (string)($this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_stamp_key'")['config_value'] ?? '');
            getAppConfig('x', null, true);
        }
        return $k;
    }

    /** "FT1.<contract>.<version>.<mac>": the mac stops anyone pointing a file at another version. */
    public function stampFor(int $contractId, int $versionId): string
    {
        $body = "FT1.$contractId.$versionId";
        return $body . '.' . substr(hash_hmac('sha256', $body, $this->stampKey()), 0, 32);
    }

    /** [contractId, versionId] from a genuine stamp, or null. */
    public function readStamp(string $stamp): ?array
    {
        if (!preg_match('/^FT1\.(\d{1,10})\.(\d{1,10})\.([0-9a-f]{32})$/', $stamp, $m)) return null;
        $want = substr(hash_hmac('sha256', "FT1.$m[1].$m[2]", $this->stampKey()), 0, 32);
        return hash_equals($want, $m[3]) ? [(int)$m[1], (int)$m[2]] : null;
    }

    /** Tracked changes in a Word version that can be accepted / rejected one by one. */
    public function revisions(int $contractId, int $versionId): array
    {
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) return ['groups' => [], 'other' => 0];
        return ContractDocx::listRevisions($this->versionBytes($v));
    }

    /**
     * Which tracked changes of a version are ours, one bool per revisions() group: the author is one of our users who
     * saved a version of this contract, or, in a version of ours, a name no version of the other party carries.
     */
    public function ownRevisions(int $contractId, array $version, array $groups): array
    {
        $key = fn($n) => mb_strtolower(trim((string)$n));
        $ours = [];
        foreach ($this->db->fetchAll("SELECT DISTINCT u.full_name, u.username FROM contract_versions v JOIN users u ON u.id = v.uploaded_by
                                      WHERE v.contract_id = :c AND v.source = 'internal'", [':c' => $contractId]) as $u) {
            foreach ([$u['full_name'], $u['username']] as $n) if ($key($n) !== '') $ours[$key($n)] = true;
        }
        $theirs = [];
        if ($version['source'] === 'internal') {
            foreach ($this->db->fetchAll("SELECT analysis FROM contract_versions WHERE contract_id = :c AND source = 'counterparty'", [':c' => $contractId]) as $v) {
                foreach ($this->versionAnalysis($v)['authors'] ?? [] as $a) $theirs[$key($a)] = true;
            }
        }
        return array_map(function (array $g) use ($key, $ours, $theirs, $version) {
            $a = $key($g['author']);
            return isset($ours[$a]) || ($version['source'] === 'internal' && $a !== '' && !isset($theirs[$a]));
        }, $groups);
    }

    /** Who may approve / reject the other party's changes: legal, or a delegate while uploads are open. */
    public function canResolve(array $c, array $contract): bool
    {
        return $this->canUpload($c, $contract)
            && (self::isLegalSide($c) || $this->isDelegate((int)$contract['id'], (int)$c['uid']));
    }

    /**
     * A tracked change that puts our wording back for one change made without
     * track changes: [paragraph (their text), before (theirs), after (ours)],
     * the smallest whole-word span that occurs once in their paragraph; null
     * when it cannot be done here (a removed paragraph).
     */
    public static function revertEdit(array $ch): ?array
    {
        $theirs = (string)($ch['after'] ?? ''); $ours = (string)($ch['before'] ?? '');
        if ($theirs === '' || ($ch['kind'] ?? '') === 'removed') return null;
        if (($ch['kind'] ?? '') === 'added') return ['paragraph' => $theirs, 'before' => $theirs, 'after' => ''];
        $tt = preg_split('/(\s+)/u', $theirs, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $to = preg_split('/(\s+)/u', $ours, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $n = count($tt); $m = count($to);
        $p = 0; while ($p < $n && $p < $m && $tt[$p] === $to[$p]) $p++;
        $q = 0; while ($q < $n - $p && $q < $m - $p && $tt[$n - 1 - $q] === $to[$m - 1 - $q]) $q++;
        for (;;) {
            $midT = implode('', array_slice($tt, $p, $n - $p - $q));
            $midO = implode('', array_slice($to, $p, $m - $p - $q));
            if (trim($midT) !== '' && mb_substr_count($theirs, $midT) === 1) break;
            if ($p > 0) $p--; elseif ($q > 0) $q--; else return null;
        }
        return ['paragraph' => $theirs, 'before' => $midT, 'after' => $midO];
    }

    /**
     * Approve or push back on the other party's version in one step: accept or
     * reject each of their tracked changes ($decisions = [index => accept|reject])
     * and put our wording back, as tracked changes in the user's name, for
     * changes they made without track changes ($reverts = [index of the
     * version's silent changes]). Saved as a NEW internal version based on
     * theirs; their version is kept as received.
     */
    public function resolveChanges(array $c, int $id, int $versionId, array $decisions, array $reverts, array $proposals = []): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canResolve($c, $contract)) throw new RuntimeException('contracts.err_locked');
        $v = $this->version($id, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $latest = $this->versions($id)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        $bytes = $this->versionBytes($v);
        if (!hash_equals((string)$v['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');

        $dec = []; $prop = [];
        foreach ($decisions as $i => $what) {
            if ($what === '' || $what === null) continue;
            if (!is_numeric($i) || !in_array($what, ['accept', 'reject', 'propose'], true)) throw new InvalidArgumentException('contracts.err_revision');
            $dec[(int)$i] = $what;
            if ($what === 'propose') {
                // One paragraph's worth of plain text: line breaks become spaces, control characters go.
                $w = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($proposals[$i] ?? ''))));
                if ($w === '') throw new InvalidArgumentException('contracts.err_propose_empty');
                if (mb_strlen($w) > ContractReviewService::EDIT_MAX) throw new InvalidArgumentException('contracts.err_propose_long');
                $prop[(int)$i] = $w;
            }
        }
        $silent = $this->versionAnalysis($v)['silent']['changes'] ?? [];
        $edits = [];
        foreach (array_unique(array_map('intval', $reverts)) as $i) {
            $e = isset($silent[$i]) ? self::revertEdit($silent[$i]) : null;
            if (!$e) throw new InvalidArgumentException('contracts.err_revert');
            $edits[] = $e;
        }
        if (!$dec && !$edits) throw new InvalidArgumentException('contracts.err_resolve_none');

        $acc = $rej = $pro = 0;
        if ($dec) {
            try {
                [$bytes, $acc, $rej, $pro] = ContractDocx::resolveRevisions($bytes, $dec, $prop, (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            } catch (ContractDocxException $e) {
                throw new InvalidArgumentException($e->getMessage());
            }
        }
        if ($edits) {
            try {
                $bytes = ContractDocx::applyEdits($bytes, $edits, (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            } catch (ContractDocxException $e) {
                throw new InvalidArgumentException(in_array($e->getMessage(), ['contracts.err_apply_not_found', 'contracts.err_apply_complex', 'contracts.err_apply_theirs'], true) ? 'contracts.err_revert_complex' : $e->getMessage());
            }
        }
        $detail = ['version' => (int)$v['version_no'] + 1, 'from' => (int)$v['version_no'],
                   'accepted' => $acc, 'rejected' => $rej, 'proposed' => $pro, 'reverted' => count($edits)];
        $tmp = tempnam(sys_get_temp_dir(), 'crv_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->addNext($c, $id, $tmp, $v, $pro ? t('contracts.resolved_note_proposed', (int)$v['version_no'], $acc, $rej, $pro, count($edits))
                                                          : t('contracts.resolved_note', (int)$v['version_no'], $acc, $rej, count($edits)),
                function (int $new) use ($c, $id, $v, $detail) {
                    $this->copyCommentFlags((int)$v['id'], $new);
                    $this->logEvent($id, $c, 'changes_resolved', $detail);
                });
        } finally {
            @unlink($tmp);
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_changes_resolved', 'contracts', $id, ['new' => $detail]);
        return $vid;
    }

    /**
     * The other party's latest "we agree" through the portal, while it still
     * waits for legal: the contract is not yet Ready for Signature or closed.
     * null when there is none (or it has been acted on). 'newer' = versions
     * added after the one they agreed to.
     */
    public function pendingAgreement(array $contract): ?array
    {
        if ($contract['status'] === 'ready_for_signature' || in_array($contract['status'], self::CLOSED, true)) return null;
        $a = $this->db->fetchOne(
            "SELECT m.id, m.version_id, m.created_at, v.version_no, v.mime_type, l.recipient_email, l.recipient_name
               FROM contract_portal_messages m
               JOIN contract_portal_links l ON l.id = m.link_id
               JOIN contract_versions v ON v.id = m.version_id AND v.contract_id = m.contract_id
              WHERE m.contract_id = :c AND m.kind = 'agreed' ORDER BY m.id DESC LIMIT 1", [':c' => (int)$contract['id']]);
        if (!$a) return null;
        // The clean copy made of the version they agreed to is not a newer one.
        $made = $this->cleanCopyNumbers((int)$contract['id'], (int)$a['version_no']);
        $later = $this->db->fetchAll("SELECT version_no FROM contract_versions WHERE contract_id = :c AND version_no > :n",
                                     [':c' => (int)$contract['id'], ':n' => (int)$a['version_no']]);
        $a['newer'] = count(array_filter($later, fn($r) => !isset($made[(int)$r['version_no']])));
        return $a;
    }

    /**
     * Prepare the version the other party agreed to for signature, in one
     * step: a clean copy of it (every tracked change accepted, every Word
     * comment removed, change tracking off) is added as a new internal version
     * based on it, and the contract moves to Ready for Signature with that copy
     * locked. A copy made earlier is used again: a new one would need its own
     * approval. A PDF is locked as it is. The agreed version itself is kept as
     * received. Legal side only (Ready for Signature is theirs to set).
     */
    public function prepareAgreed(array $c, int $id, int $agreementId, ?string $finalOverride = null): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $a = $this->pendingAgreement($contract);
        if (!$a || (int)$a['id'] !== $agreementId) throw new InvalidArgumentException('contracts.err_agreement');
        $v = $this->version($id, (int)$a['version_id']);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $who = $a['recipient_name'] !== '' ? $a['recipient_name'] : $a['recipient_email'];
        // The final review gate is checked on the agreed version before any clean copy is made.
        if (!class_exists('ContractReviewService')) require_once __DIR__ . '/../ContractReviewService.php';
        (new ContractReviewService($this->db))->finalGate($c, $id, (int)$v['id'], $finalOverride, true);
        // Already clean (or a PDF): lock the very version they agreed to.
        if ($v['mime_type'] === self::PDF || !$this->finalityIssues($v)) {
            $this->changeStatus($c, $id, 'ready_for_signature', (int)$v['id'], t('contracts.agreed_lock_note', (int)$v['version_no'], $who), $finalOverride);
            return (int)$v['id'];
        }
        if ($vid = $this->earlierCleanCopy($contract, (int)$v['version_no'])) {
            self::sameWording(self::wordsOf($this->versionBytes($v)), self::wordsOf($this->versionBytes($this->version($id, $vid))));
            $this->changeStatus($c, $id, 'ready_for_signature', $vid, t('contracts.agreed_lock_note', (int)$v['version_no'], $who), $finalOverride, (int)$v['id']);
            return $vid;
        }
        // Refused for a missing approval: say so before a copy is made that nobody asked for.
        if (($issue = $this->approvalIssue($contract, $v)) !== null) throw $issue;
        [$vid] = $this->addCleanCopy($c, $id, $v, t('contracts.agreed_clean_note', (int)$v['version_no'], $who), false, fn(array $made) =>
            $this->logEvent($id, $c, 'agreed_prepared', ['from' => (int)$v['version_no'], 'version' => $made[1], 'agreement' => (int)$a['id'], 'comments_removed' => $made[2]]));
        // Anything a clean copy cannot fix (hidden text, outside content) still stops the lock, with the reasons shown.
        $this->changeStatus($c, $id, 'ready_for_signature', $vid, t('contracts.agreed_lock_note', (int)$v['version_no'], $who), $finalOverride, (int)$v['id'], null, $vid);
        return $vid;
    }

    /**
     * Names for the counterparty field's suggestions: counterparties already
     * used on contracts, and vendor names. Only for people who can create or
     * edit contracts (who see every contract and vendor anyway).
     */
    public function counterpartySuggestions(): array
    {
        // The other party of a restricted contract is not suggested to someone who may not open it.
        [$w, $p] = ContractPolicy::actorScope('c');
        $rows = $this->db->fetchAll(
            "SELECT n FROM (SELECT DISTINCT c.counterparty_name AS n FROM contracts c WHERE c.counterparty_name <> '' AND $w
              UNION SELECT DISTINCT vendor_name FROM vendor_onboarding_requests WHERE status NOT IN ('rejected') AND vendor_name <> '') u
             ORDER BY n LIMIT 3000", $p);
        return array_values(array_unique(array_map(fn($r) => (string)$r['n'], $rows)));
    }

    /**
     * Restore an earlier version: adds a NEW version that is a byte-for-byte
     * copy of it. Nothing is deleted or overwritten, so the history keeps every
     * step (including the versions after the one restored), and the same
     * upload locks apply (legal review, Ready for Signature).
     */
    public function restoreVersion(array $c, int $id, int $fromVersionId): int
    {
        $from = $this->version($id, $fromVersionId);
        if (!$from) throw new InvalidArgumentException('contracts.err_version');
        $latest = $this->versions($id)[0] ?? null;
        if ($latest && (int)$latest['id'] === (int)$from['id']) throw new InvalidArgumentException('contracts.err_restore_latest');
        $bytes = $this->versionBytes($from);
        if (!hash_equals((string)$from['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $tmp = tempnam(sys_get_temp_dir(), 'crs_');
        try {
            file_put_contents($tmp, $bytes);
            // Somebody else's new version would be left behind without anyone having seen it.
            $no = (int)($latest['version_no'] ?? 0) + 1;
            $vid = $this->guardedVersion($no, 'contracts.err_sas_newer', function (int $new) use ($c, $id, $from, $no) {
                $this->copyCommentFlags((int)$from['id'], $new);
                $this->logEvent($id, $c, 'version_restored', ['version' => $no, 'from' => (int)$from['version_no'], 'sha256' => (string)$from['sha256']]);
            }, fn() => $this->addVersion($c, $id, $tmp, (string)$from['original_filename'], 'internal', (int)$from['id'], t('contracts.restored_note', (int)$from['version_no'])));
        } finally {
            @unlink($tmp);
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_version_restore', 'contracts', $id,
                          ['new' => ['version' => $no, 'from' => (int)$from['version_no']]]);
        return $vid;
    }
}
