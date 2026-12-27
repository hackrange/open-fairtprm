<?php
// ContractService: Comments and notes, adding protections, clause replacement, quotes and review copies. A trait of
// ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceComments
{
    /** Lower-cased names our users go by (full name and username). */
    private function ourNames(): array
    {
        $n = [];
        foreach ($this->db->fetchAll("SELECT full_name, username FROM users") as $u) {
            foreach ([$u['full_name'], $u['username']] as $x) { $x = mb_strtolower(trim((string)$x)); if ($x !== '') $n[$x] = true; }
        }
        return $n;
    }

    /**
     * Word comments of one version with their visibility. A comment goes to the other party only when a person here
     * shared it: a name in a Word file proves nothing about who wrote it. 'asks' marks one from a name we do not know
     * that nobody has decided on yet.
     */
    public function comments(int $contractId, int $versionId): array
    {
        $v = $this->version($contractId, $versionId);
        if (!$v || $v['mime_type'] === self::PDF) return [];
        $list = ContractDocx::listComments($this->versionBytes($v));
        if (!$list) return [];
        $flags = [];
        foreach ($this->db->fetchAll("SELECT comment_id, visibility, set_by FROM contract_comment_visibility WHERE version_id = :v", [':v' => (int)$v['id']]) as $f) {
            // "Shared" without a person behind it is an old default, not a decision.
            if ($f['visibility'] === 'internal' || $f['set_by'] !== null) $flags[$f['comment_id']] = $f;
        }
        $ours = $this->ourNames();
        foreach ($list as &$c) {
            $mine = isset($ours[mb_strtolower(trim($c['author']))]);
            $c['ours'] = $mine;
            $c['set'] = isset($flags[$c['id']]);
            $c['visibility'] = $flags[$c['id']]['visibility'] ?? 'internal';
            $c['own'] = $c['visibility'];
            $c['asks'] = !$mine && $c['visibility'] === 'internal' && ($flags[$c['id']]['set_by'] ?? null) === null;
        }
        unset($c);
        // A reply to an internal comment cannot be shared on its own, and neither can a reply to that reply.
        do {
            $vis = array_column($list, 'visibility', 'id'); $more = false;
            foreach ($list as &$c) if ($c['visibility'] !== 'internal' && $c['parent'] !== '' && ($vis[$c['parent']] ?? '') === 'internal') { $c['visibility'] = 'internal'; $more = true; }
            unset($c);
        } while ($more);
        return $list;
    }

    /** Names that belong to no user here, on comments kept private until someone shares them: name => how many. */
    public static function outsideAuthors(array $comments): array
    {
        return array_count_values(array_map(fn($c) => trim((string)$c['author']) ?: '?', array_filter($comments, fn($c) => !empty($c['asks']))));
    }

    /** What the share preview shows, as one value: sharing is refused when the comments are no longer the ones shown. */
    public static function shareKey(int $versionId, array $comments): string
    {
        return hash('sha256', (string)json_encode([$versionId, array_values(array_map(fn($c) => [(string)$c['id'], (string)$c['author'], (string)($c['full'] ?? $c['text'])], $comments))],
                                                  JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** The undecided comments of one outside author. */
    public static function undecidedBy(array $comments, string $author): array
    {
        return array_values(array_filter($comments, fn($c) => !empty($c['asks']) && (trim((string)$c['author']) ?: '?') === $author));
    }

    /** These comments and every reply that was marked as shared but waits for one of them: all that goes out with them. */
    public static function withReplies(array $all, array $what): array
    {
        $go = array_fill_keys(array_map('strval', array_column($what, 'id')), true);
        do {
            $grew = false;
            foreach ($all as $c) {
                if (isset($go[$c['id']]) || !isset($go[$c['parent']]) || ($c['own'] ?? '') !== 'shared' || $c['visibility'] === 'shared') continue;
                $go[$c['id']] = $grew = true;
            }
        } while ($grew);
        return array_values(array_filter($all, fn($c) => isset($go[$c['id']])));
    }

    /** Share comments after the person saw exactly what goes out: one comment, or all of one outside author. */
    public function shareSeen(array $c, int $contractId, int $versionId, string $commentId, ?string $author, string $key): void
    {
        $all = $this->comments($contractId, $versionId);
        $what = $author !== null ? self::undecidedBy($all, $author) : array_values(array_filter($all, fn($x) => (string)$x['id'] === $commentId));
        if (!$what) throw new InvalidArgumentException('contracts.err_not_found');
        if (!hash_equals(self::shareKey($versionId, self::withReplies($all, $what)), $key)) throw new RuntimeException('contracts.err_share_changed');
        foreach ($what as $x) $this->setCommentVisibility($c, $contractId, $versionId, (string)$x['id'], 'shared');
    }

    public function canComment(array $c, array $contract): bool
    {
        return self::canView($c) && ContractPolicy::sees($this->db, $c, $contract) && (self::canReview($c) || $this->canUpload($c, $contract));
    }

    public function setCommentVisibility(array $c, int $contractId, int $versionId, string $commentId, string $visibility): void
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canComment($c, $contract)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($visibility, ['internal', 'shared'], true)) throw new InvalidArgumentException('contracts.err_generic');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if (!in_array($commentId, array_column($this->comments($contractId, $versionId), 'id'), true)) throw new InvalidArgumentException('contracts.err_not_found');
        $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, :vis, :u)
                          ON DUPLICATE KEY UPDATE visibility = VALUES(visibility), set_by = VALUES(set_by), set_at = CURRENT_TIMESTAMP",
                         [':v' => (int)$v['id'], ':c' => $commentId, ':vis' => $visibility, ':u' => $c['uid'] ?: null]);
        $this->logEvent($contractId, $c, 'comment_visibility', ['version' => (int)$v['version_no'], 'comment_id' => $commentId, 'visibility' => $visibility]);
    }

    /**
     * Carry comment visibility into a version made from another one (restore,
     * applied suggestions, comment added, changes resolved), with who decided it.
     * A comment nobody decided on stays private and undecided in the new version.
     */
    public function copyCommentFlags(int $fromVersionId, int $toVersionId): void
    {
        $this->db->query("INSERT IGNORE INTO contract_comment_visibility (version_id, comment_id, visibility, set_by, set_at)
                          SELECT :to, comment_id, visibility, set_by, set_at FROM contract_comment_visibility WHERE version_id = :from",
                         [':to' => $toVersionId, ':from' => $fromVersionId]);
        $row = $this->db->fetchOne("SELECT contract_id FROM contract_versions WHERE id = :v", [':v' => $fromVersionId]);
        if (!$row) return;
        foreach ($this->comments((int)$row['contract_id'], $fromVersionId) as $cm) {
            if ($cm['set'] || $cm['asks']) continue;
            $this->db->query("INSERT IGNORE INTO contract_comment_visibility (version_id, comment_id, visibility, set_by, set_at)
                              VALUES (:v, :c, :vis, NULL, CURRENT_TIMESTAMP)", [':v' => $toVersionId, ':c' => (string)$cm['id'], ':vis' => $cm['visibility']]);
        }
    }

    public function notes(int $contractId, int $versionId): array
    {
        $rows = $this->db->fetchAll("SELECT n.id, n.body, n.quote, n.created_by, n.created_at, u.full_name, u.username
                                       FROM contract_notes n LEFT JOIN users u ON u.id = n.created_by
                                      WHERE n.contract_id = :c AND n.version_id = :v ORDER BY n.id",
                                    [':c' => $contractId, ':v' => $versionId]);
        foreach ($rows as &$r) {
            $b = $this->enc()->decrypt((string)$r['body']); $r['body'] = is_string($b) ? $b : '';
            $q = $r['quote'] !== null && $r['quote'] !== '' ? $this->enc()->decrypt((string)$r['quote']) : '';
            $r['quote'] = is_string($q) ? $q : '';
            $r['author'] = (string)($r['full_name'] ?: $r['username'] ?: '');
            unset($r['full_name'], $r['username']);
        }
        unset($r);
        return $rows;
    }

    public static function cleanText(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', mb_scrub($s, 'UTF-8')) ?? ''), 0, $max);
    }

    /** Contract wording, cleaned. Never shortened: a sentence cut off in a contract is worse than an error. */
    public static function wholeText(string $s, int $max): string
    {
        $s = self::cleanText($s, PHP_INT_MAX);
        if (mb_strlen($s) > $max) throw new InvalidArgumentException('contracts.err_edit_long');
        return $s;
    }

    /** Find the one visible paragraph of a version that contains $quote. */
    private function paragraphWith(array $v, string $quote): string
    {
        $q = TextDiff::normalize($quote);
        $hits = [];
        foreach ($this->versionText($v, 'accepted') as $p) {
            if ($q !== '' && str_contains(TextDiff::normalize((string)$p), $q)) $hits[] = (string)$p;
        }
        if (count($hits) !== 1) throw new InvalidArgumentException('contracts.err_comment_anchor');
        return $hits[0];
    }

    /**
     * Add a comment. 'internal': a note kept only in FairTPRM. 'shared': a real
     * Word comment, written into a new version of the latest Word file (upload
     * locks apply) and marked shared. Returns the note id or the new version id.
     */
    public function addComment(array $c, int $contractId, int $versionId, string $body, string $quote, string $visibility): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::canView($c)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $body = self::cleanText($body, 4000);
        $quote = self::cleanText($quote, 600);
        if (mb_strlen($body) < 1) throw new InvalidArgumentException('contracts.err_comment_empty');
        if ($visibility === 'internal') {
            $id = (int)$this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => (int)$v['id'],
                'body' => $this->enc()->encrypt($body), 'quote' => $quote !== '' ? $this->enc()->encrypt($quote) : null, 'created_by' => $c['uid'] ?: null]);
            $this->logEvent($contractId, $c, 'note_added', ['version' => (int)$v['version_no'], 'note_id' => $id]);
            return $id;
        }
        if ($visibility !== 'shared') throw new InvalidArgumentException('contracts.err_generic');
        if (!$this->canComment($c, $contract)) throw new RuntimeException('contracts.err_denied');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $latest = $this->versions($contractId)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        if ($quote === '') throw new InvalidArgumentException('contracts.err_comment_anchor');
        $para = $this->paragraphWith($v, $quote);
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        [$bytes, $cid] = ContractDocx::addComment($this->versionBytes($v), $para, $body, $author, gmdate('Y-m-d\TH:i:s\Z'));
        $tmp = tempnam(sys_get_temp_dir(), 'ccm_');
        try {
            file_put_contents($tmp, $bytes);
            $newVid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                        t('contracts.comment_note', (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                          ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $newVid, ':c' => $cid, ':u' => $c['uid'] ?: null]);
        $new = $this->version($contractId, $newVid);
        $this->logEvent($contractId, $c, 'comment_added', ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'comment_id' => $cid]);
        return $newVid;
    }

    /** The wording with the lead-in that puts it above conflicting terms, unless it has one. */
    public static function withOverride(string $text, bool $override): string
    {
        if (!$override || preg_match('/^notwithstanding\b/i', $text)) return $text;
        // Mid-sentence now: a common opening word loses its capital, a defined term or a name keeps it.
        $text = preg_replace_callback('/^(?:a|after|all|an|any|as|at|before|both|by|during|each|either|every|except|for|if|in|neither|no|on|once|subject|the|this|to|unless|until|upon|when|where|within|without)\b/i',
                                      fn($m) => strtolower($m[0]), $text) ?? $text;
        return 'Notwithstanding anything to the contrary in this Agreement, ' . $text;
    }

    /** Record Word comments of ours as shared, and save notes that stay with us ([body, quote] each), on a version just made. */
    public function attachNotes(array $c, int $contractId, int $versionId, array $shared, array $notes): void
    {
        foreach ($shared as $cid) {
            $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                              ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $versionId, ':c' => $cid, ':u' => $c['uid'] ?: null]);
        }
        foreach ($notes as $n) {
            $this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => $versionId, 'body' => $this->enc()->encrypt($n['body']),
                'quote' => $this->enc()->encrypt(mb_substr($n['quote'], 0, 600)), 'created_by' => $c['uid'] ?: null]);
        }
    }

    /**
     * Add playbook protections to the latest Word version as tracked
     * insertions (the other party accepts, rejects or comments on each one in
     * Word), in a new internal version. $items: clause_key => ['text' =>
     * clause wording, 'override' => bool (lead with "Notwithstanding anything
     * to the contrary"), 'comment' => optional text, 'comment_vis' =>
     * 'shared' (a Word comment on the clause) | 'internal' (a note)].
     * $after: '' = before the signature block, or the index (0-based) of a
     * visible paragraph to insert after. Titles come from the playbook, never
     * from the form. Returns the new version id.
     */
    public function addProtections(array $c, int $contractId, int $versionId, array $items, string $after, ?array &$skipped = null): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_prot_pdf');
        $latest = $this->versions($contractId)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        $pb = [];
        foreach ($this->db->fetchAll("SELECT clause_key, title, contract_types FROM contract_playbook WHERE is_active = 1") as $r) {
            $types = array_filter(array_map('trim', explode(',', (string)$r['contract_types'])));
            if (!$types || in_array((string)$contract['contract_type'], $types, true)) $pb[(string)$r['clause_key']] = (string)$r['title'];
        }
        $clauses = []; $notes = [];
        foreach ($items as $key => $it) {
            $key = (string)$key;
            if (!is_array($it) || !isset($pb[$key])) continue;
            $text = self::wholeText(preg_replace('/\s+/u', ' ', (string)($it['text'] ?? '')) ?? '', ContractReviewService::EDIT_MAX);
            if ($text === '') continue;
            // An editor's instruction ("Replace the second sentence of para. 25 ...") is never pasted in as contract text.
            if (ContractReviewService::looksLikeInstruction($text)) throw new InvalidArgumentException('contracts.err_text_instruction');
            $text = self::withOverride($text, !empty($it['override']));
            $comment = self::cleanText((string)($it['comment'] ?? ''), 2000);
            $vis = (string)($it['comment_vis'] ?? 'shared');
            if (!in_array($vis, ['shared', 'internal'], true)) throw new InvalidArgumentException('contracts.err_generic');
            $clauses[$key] = ['heading' => $pb[$key], 'text' => $text, 'quote' => (string)($it['quote'] ?? ''),
                              'raw' => self::wholeText(preg_replace('/\s+/u', ' ', (string)($it['text'] ?? '')) ?? '', ContractReviewService::EDIT_MAX), 'add_if_missing' => !empty($it['add_if_missing']), 'after' => (string)($it['after'] ?? $after)];
            if ($comment !== '') $notes[$key] = ['body' => $comment, 'vis' => $vis];
        }
        if (!$clauses) throw new InvalidArgumentException('contracts.err_prot_none');
        if (count($clauses) > 30) throw new InvalidArgumentException('contracts.err_generic');
        $anchors = ['' => ''];
        foreach ($clauses as $cl) {
            $at = $cl['after'];
            if (isset($anchors[$at])) continue;
            if (!ctype_digit($at)) throw new InvalidArgumentException('contracts.err_generic');
            $paras ??= array_values(array_filter(array_map('strval', $this->versionText($v, 'accepted')), fn($t) => trim($t) !== ''));
            if (!isset($paras[(int)$at])) throw new InvalidArgumentException('contracts.err_apply_not_found');
            $anchors[$at] = $paras[(int)$at];
        }
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $when = gmdate('Y-m-d\TH:i:s\Z');
        // A clause the review found in the document is rewritten where it is
        // (the quote comes from the stored review, never the form); one it
        // did not find is added as a new clause.
        $edits = []; $byKey = []; $usedParas = [];
        foreach ($clauses as $key => $cl) {
            if ($cl['quote'] === '') continue;
            $at = $this->locateQuote($v, $cl['quote']);
            if ($at !== null && isset($usedParas[$at['para']])) $at = null;
            if ($at === null) {
                if (!$cl['add_if_missing']) throw new InvalidArgumentException('contracts.err_sug_find');
                continue;
            }
            $usedParas[$at['para']] = true;
            $edits[$key] = ['paragraph' => $at['para'], 'before' => $at['before'], 'after' => $cl['raw']];
            $byKey[$key] = $at['prefix'] . $cl['raw'] . $at['suffix'];
        }
        $bytes = $this->versionBytes($v);
        // Several clauses at once ($skipped is an array): one that cannot be rewritten is left out, not the whole batch.
        foreach ($skipped === null ? [] : $edits as $key => $edit) {
            try {
                ContractDocx::applyEdits($bytes, [$edit], $author, $when);
            } catch (ContractDocxException $e) {
                if (!in_array($e->getMessage(), ['contracts.err_apply_complex', 'contracts.err_apply_not_found'], true)) throw $e;
                $skipped[$key] = $e->getMessage();
                unset($edits[$key], $clauses[$key], $notes[$key], $byKey[$key]);
            }
        }
        if (!$clauses) return 0;
        if ($edits) $bytes = ContractDocx::applyEdits($bytes, array_values($edits), $author, $when);
        // New clauses, one group for each place they go.
        foreach ($anchors as $at => $anchor) {
            $adds = array_filter(array_diff_key($clauses, $edits), fn($cl) => $cl['after'] === (string)$at);
            if (!$adds) continue;
            [$bytes, $texts] = ContractDocx::insertClauses($bytes, $anchor, array_values(array_map(fn($cl) => ['heading' => $cl['heading'], 'text' => $cl['text']], $adds)), $author, $when);
            $byKey += array_combine(array_keys($adds), $texts);
        }
        $shared = []; $ours = [];
        foreach ($notes as $key => $n) {
            if ($n['vis'] !== 'shared') { $ours[] = ['body' => $n['body'], 'quote' => $byKey[$key]]; continue; }
            [$bytes, $cid] = ContractDocx::addComment($bytes, $byKey[$key], $n['body'], $author, $when);
            $shared[] = $cid;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'cpr_');
        try {
            file_put_contents($tmp, $bytes);
            $newVid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                        t('contracts.prot_note', count($clauses), (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        $this->attachNotes($c, $contractId, $newVid, $shared, $ours);
        $new = $this->version($contractId, $newVid);
        $detail = ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'keys' => array_keys($clauses),
                   'replaced' => array_keys($edits), 'comments' => count($shared), 'notes' => count($notes) - count($shared)];
        $this->logEvent($contractId, $c, 'protections_added', $detail);
        Auth::recordEvent($c['uid'] ?: null, 'contract_protections_added', 'contracts', $contractId, ['new' => $detail]);
        return $newVid;
    }

    /**
     * Replace the paragraph holding $quote (the AI review's own quote of the
     * clause, never text from the browser) in the newest Word version with
     * $text, as a tracked deletion and insertion by this user, in a new
     * internal version. The quote must be found in exactly one paragraph.
     * Optional comment as with addProtections(). Returns the new version id.
     */
    public function replaceClause(array $c, int $contractId, string $key, string $quote, string $text, string $comment, string $vis, bool $edited): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->versions($contractId)[0] ?? null;
        $v = $v ? $this->version($contractId, (int)$v['id']) : null;
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_prot_pdf');
        if (!in_array($vis, ['shared', 'internal'], true)) throw new InvalidArgumentException('contracts.err_generic');
        $text = self::wholeText(preg_replace('/\s+/u', ' ', $text) ?? '', ContractReviewService::EDIT_MAX);
        if ($text === '') throw new InvalidArgumentException('contracts.err_sug_empty');
        if (ContractReviewService::looksLikeInstruction($text)) throw new InvalidArgumentException('contracts.err_text_instruction');
        $comment = self::cleanText($comment, 2000);
        $at = $this->locateQuote($v, $quote);
        if ($at === null) throw new InvalidArgumentException('contracts.err_sug_find');
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $when = gmdate('Y-m-d\TH:i:s\Z');
        $bytes = ContractDocx::applyEdits($this->versionBytes($v), [['paragraph' => $at['para'], 'before' => $at['before'], 'after' => $text]], $author, $when);
        $shared = null;
        if ($comment !== '' && $vis === 'shared') [$bytes, $shared] = ContractDocx::addComment($bytes, $at['prefix'] . $text . $at['suffix'], $comment, $author, $when);
        $tmp = tempnam(sys_get_temp_dir(), 'crc_');
        try {
            file_put_contents($tmp, $bytes);
            $title = (string)($this->db->fetchOne("SELECT title FROM contract_playbook WHERE clause_key = :k", [':k' => $key])['title'] ?? $key);
            $newVid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                        t('contracts.sug_ins_note', $title, (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        if ($shared !== null) {
            $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                              ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $newVid, ':c' => $shared, ':u' => $c['uid'] ?: null]);
        } elseif ($comment !== '') {
            $this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => $newVid, 'body' => $this->enc()->encrypt($comment),
                'quote' => $this->enc()->encrypt(mb_substr($text, 0, 600)), 'created_by' => $c['uid'] ?: null]);
        }
        $new = $this->version($contractId, $newVid);
        $detail = ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'key' => $key, 'edited' => $edited,
                   'comment' => $comment === '' ? 'none' : $vis];
        $this->logEvent($contractId, $c, 'clause_replaced', $detail);
        Auth::recordEvent($c['uid'] ?: null, 'contract_clause_replaced', 'contracts', $contractId, ['new' => $detail]);
        return $newVid;
    }

    /**
     * Where an AI review's quote of a clause sits in version $v: the one
     * paragraph holding its longest unbroken piece ("..." marks gaps), and
     * the span to rewrite, from the start of the sentence the quote begins in
     * to the end of the sentence it ends in, in the paragraph's own
     * characters. A number or heading before it ("4. Limitation of
     * Liability.") and sentences after it stay. Null when the quote is not
     * found in exactly one paragraph.
     * @return array{para:string, before:string, prefix:string, suffix:string}|null
     */
    private function locateQuote(array $v, string $quote): ?array
    {
        $pieces = array_values(array_filter(array_map('trim', preg_split('/\s*(?:\.\.\.|\x{2026})\s*/u', TextDiff::normalize($quote)) ?: []), fn($p) => $p !== ''));
        if (!$pieces) return null;
        $longest = $pieces; usort($longest, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $needle = $longest[0];
        if (mb_strlen($needle) < 8) return null;
        $paras = array_values(array_filter(array_map('strval', $this->versionText($v, 'accepted')), fn($t) => trim($t) !== ''));
        $hits = array_values(array_filter($paras, fn($p) => str_contains(TextDiff::normalize($p), $needle)));
        if (count($hits) !== 1) return null;
        $para = $hits[0];
        // Normalized text of the paragraph, with each character's position in the original.
        $chars = mb_str_split($para);
        $n = count($chars);
        $norm = ''; $map = []; $space = true;
        foreach ($chars as $i => $ch) {
            $t = TextDiff::normalize($ch);
            if ($t === '' && $ch !== "\u{200B}") $t = ' ';
            foreach (mb_str_split($t) as $nc) {
                if ($nc === ' ') { if ($space) continue; $space = true; } else { $space = false; }
                $norm .= $nc; $map[] = $i;
            }
        }
        $first = mb_strpos($norm, $pieces[0]);
        if ($first === false) $first = mb_strpos($norm, $needle);
        $last = end($pieces);
        $lastAt = mb_strpos($norm, $last, (int)$first);
        $endNorm = $lastAt === false ? mb_strpos($norm, $needle) + mb_strlen($needle) : $lastAt + mb_strlen($last);
        $start = $map[(int)$first];
        $end = $map[max(0, $endNorm - 1)] + 1;
        // Back to the start of the sentence, after ". ", ": " or "; ".
        for ($j = $start - 1; $j >= 1; $j--) {
            if (preg_match('/\s/u', $chars[$j]) && in_array($chars[$j - 1], ['.', ':', ';'], true)) { $start = $j + 1; break; }
            if ($j === 1) $start = 0;
        }
        if ($start === 1) $start = 0;
        // On to the end of the sentence: a "." or ";" before a space or the paragraph end.
        if (!in_array($chars[$end - 1], ['.', ';'], true)) {
            $stop = $n;
            for ($j = $end; $j < $n; $j++) {
                if (in_array($chars[$j], ['.', ';'], true) && ($j + 1 === $n || preg_match('/\s/u', $chars[$j + 1]))) { $stop = $j + 1; break; }
            }
            $end = $stop;
        }
        while ($start < $end && preg_match('/\s/u', $chars[$start])) $start++;
        while ($end > $start && preg_match('/\s/u', $chars[$end - 1])) $end--;
        if ($end <= $start) return null;
        return ['para' => $para, 'before' => implode('', array_slice($chars, $start, $end - $start)),
                'prefix' => implode('', array_slice($chars, 0, $start)), 'suffix' => implode('', array_slice($chars, $end))];
    }

    /**
     * A Word version prepared for internal review in SharePoint (or any
     * shared drive) by hand, when Word for the web is not connected: Track
     * Changes switched on, every comment kept (it stays inside our
     * organization). Legal only. Returns [bytes, file name]; logged.
     */
    public function reviewCopy(array $c, int $contractId, int $versionId): array
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_not_found');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.m365_err_pdf');
        $bytes = ContractDocx::trackingOn($this->versionBytes($v));
        $base = preg_replace('/\.docx$/i', '', (string)$v['original_filename']) ?? 'contract';
        $name = 'v' . (int)$v['version_no'] . ' - ' . mb_substr(preg_replace('/[\x00-\x1f\\\\\/:*?"<>|]/u', '_', $base) ?? 'contract', 0, 150) . ' (internal review).docx';
        $this->logEvent($contractId, $c, 'review_copy_downloaded', ['version' => (int)$v['version_no'], 'sha256' => hash('sha256', $bytes)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_review_copy_downloaded', 'contracts', $contractId, ['new' => ['version' => (int)$v['version_no']]]);
        return [$bytes, $name];
    }

    /**
     * The copy back from internal review: saved as a new internal version
     * based on the version it was made from, named file_vNN.docx, with that
     * version's comment visibility carried over. Word only. Returns the id.
     */
    public function returnReviewCopy(array $c, int $contractId, string $tmpPath, int $basedOn): int
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $from = $this->version($contractId, $basedOn);
        if (!$from) throw new InvalidArgumentException('contracts.err_version');
        $fh = @fopen($tmpPath, 'rb'); $magic = $fh ? (string)fread($fh, 4) : ''; if ($fh) fclose($fh);
        if ($magic !== "PK\x03\x04") throw new InvalidArgumentException('contracts.rc_err_word');
        $vid = $this->addVersion($c, $contractId, $tmpPath, $this->versionName($contractId, (string)$from['original_filename']), 'internal', (int)$from['id'],
                                 t('contracts.rc_note', (int)$from['version_no']));
        $this->copyCommentFlags((int)$from['id'], $vid);
        $nv = $this->version($contractId, $vid);
        $this->logEvent($contractId, $c, 'review_copy_returned', ['version' => (int)$nv['version_no'], 'from' => (int)$from['version_no']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_review_copy_returned', 'contracts', $contractId, ['new' => ['version' => (int)$nv['version_no'], 'from' => (int)$from['version_no']]]);
        return $vid;
    }
}
