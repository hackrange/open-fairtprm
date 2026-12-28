<?php
/**
 * EmployeeNdaTalk - questions, comments and proposed wording on an employee NDA. A trait of EmployeeNdas.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A question, a comment or a proposed change stops signing until Employment Legal closes it. The employee sees shared
 * messages only; HR sees that something is open, not what. Proposed wording is checked like that of any outside editor
 * (ContractDocx::trackedOnly): only tracked changes and comments under the employee's own name.
 */
trait EmployeeNdaTalk
{
    /** A question, or with $paragraph (its number on the page) a comment on that part of the text. */
    public function ask(array $r, string $text, int $paragraph = -1, int $generation = 0): void
    {
        $this->working($r);
        $text = self::clean($text, 4000);
        if ($text === '') throw new InvalidArgumentException('contract-portal.err_message_empty');
        $quote = null;
        if ($paragraph >= 0) {
            if ($r['mode'] === 'sign') throw new RuntimeException('contracts.err_denied');
            if ($r['preview'] === null || $generation !== (int)$r['generation']) throw new RuntimeException('nda.err_stale');
            $quote = $this->paragraphs($r)[$paragraph] ?? throw new InvalidArgumentException('nda.err_stale');
        }
        $n = (int)$this->db->fetchOne("SELECT COUNT(*) n FROM employee_nda_messages WHERE nda_id = :i AND user_id IS NULL", [':i' => (int)$r['id']])['n'];
        if ($n >= 100) throw new RuntimeException('contract-portal.err_message_limit');
        $this->together(function () use ($r, $text, $quote) {
            $now = $this->locked($r); $event = $quote !== null ? 'comment' : 'question';
            // Already with Employment Legal: one more message. Otherwise it goes there, and what HR waited for comes back afterwards.
            if (in_array($now['hold'], ['question', 'change'], true)) $this->log((int)$r['id'], null, $event, []);
            else $this->move($now, self::OPEN, 'held', ['hold' => 'question', 'hold_before' => $now['hold']], null, $event, []);
            $this->message((int)$r['id'], null, 'shared', $text, $quote);
        });
        $this->tellLegal($quote !== null ? 'An employee commented on the agreement.' : 'An employee has a question about the agreement.', $r);
    }

    private function message(int $id, ?int $uid, string $audience, string $text, ?string $quote = null): void
    {
        $this->db->insert('employee_nda_messages', ['nda_id' => $id, 'user_id' => $uid, 'audience' => $audience, 'body' => $this->enc()->encrypt($text), 'quote' => $quote !== null ? $this->enc()->encrypt(mb_substr($quote, 0, 2000)) : null, 'created_at' => self::now()]);
    }

    /** Employment Legal answers ($shared: the employee reads it) or writes a note for itself. */
    public function answer(?array $c, int $id, string $text, bool $shared): void
    {
        $r = $this->decided($c, $id);
        $text = self::clean($text, 4000);
        if ($text === '') throw new InvalidArgumentException('contract-portal.err_message_empty');
        if ($shared && !in_array($r['state'], self::OPEN, true)) throw new RuntimeException('contracts.nda_err_state');
        $this->message($id, $c['uid'], $shared ? 'shared' : 'private', $text);
        $this->log($id, $c, $shared ? 'answer' : 'note', []);
        if ($shared) $this->tellEmployee($r, 'You have an answer');
    }

    /** Everything is answered: the employee can go on. $seen: the newest message on the page of whoever closes it. */
    public function closeQuestion(?array $c, int $id, int $seen): void
    {
        $r = $this->decided($c, $id); $before = (string)$r['hold_before'];
        if ($r['hold'] !== 'question') throw new RuntimeException('contracts.nda_err_state');
        $this->together(function () use ($r, $c, $id, $seen, $before) {
            $this->allRead($r, $seen);
            // Asked before they had a text to read: they go on with their details.
            $this->move($r, ['held'], $before !== '' ? 'held' : ($r['preview'] !== null ? 'preview' : 'invited'), ['hold' => $before, 'hold_before' => ''], $c, 'question_closed');
        });
        if ($before === '') $this->tellEmployee($r, 'You can continue with the agreement');
    }

    /** Nothing opens signing while the employee wrote something the person deciding has not seen. */
    private function allRead(array $r, int $seen): void
    {
        $this->locked($r);
        $last = (int)$this->db->fetchOne("SELECT COALESCE(MAX(id), 0) n FROM employee_nda_messages WHERE nda_id = :i AND user_id IS NULL", [':i' => (int)$r['id']])['n'];
        if ($last > $seen) throw new RuntimeException('employee-nda.err_unread');
    }

    private function messages(int $id, bool $all): array
    {
        $rows = $this->db->fetchAll("SELECT m.id, m.user_id, m.audience, m.body, m.quote, m.created_at, u.full_name FROM employee_nda_messages m LEFT JOIN users u ON u.id = m.user_id
                                      WHERE m.nda_id = :i" . ($all ? '' : " AND m.audience = 'shared'") . " ORDER BY m.id", [':i' => $id]);
        return array_map(fn($m) => ['body' => (string)$this->enc()->decrypt((string)$m['body']), 'quote' => $m['quote'] !== null ? (string)$this->enc()->decrypt((string)$m['quote']) : ''] + $m, $rows);
    }

    public function messagesForEmployee(array $r): array { $this->working($r); return $this->messages((int)$r['id'], false); }

    /** Only Employment Legal, and an administrator during emergency access. */
    public function messagesFor(?array $c, int $id): array { $this->reads($c, $id); return $this->messages($id, true); }

    private function reads(?array $c, int $id): array
    {
        $r = $this->open($c, $id);
        if (!$c['legal'] && !$c['emergency']) throw new RuntimeException('contracts.err_denied');
        return $r;
    }

    // ------------------------------------------------------------------ proposed wording

    /** May they edit the text in the browser now? Only while nothing of theirs waits for an answer. */
    public function mayEdit(array $r): bool { return $r['mode'] === 'redline' && $r['state'] === 'preview' && $this->state($r) === 'open' && $this->isVerified($r); }

    private function draft(array $r, bool $count = true): array
    {
        $this->working($r);
        if (!$this->mayEdit($r)) throw new RuntimeException('contract-portal.err_edit_closed');
        $p = [':i' => (int)$r['id'], ':g' => (int)$r['generation']];
        // A draft belongs to one text: with new details or another text it starts again.
        $this->db->query("INSERT INTO employee_nda_drafts (nda_id, generation) VALUES (:i, :g) ON DUPLICATE KEY UPDATE rev = IF(generation = VALUES(generation), rev, rev + 1),
                          draft = IF(generation = VALUES(generation), draft, NULL), saved_at = IF(generation = VALUES(generation), saved_at, NULL), generation = VALUES(generation)", $p);
        if ($count) {
            $h = self::now(-3600);
            $st = $this->db->query("UPDATE employee_nda_drafts SET calls = IF(calls_at IS NULL OR calls_at <= :h1, 1, calls + 1), calls_at = IF(calls_at IS NULL OR calls_at <= :h2, :n, calls_at)
                                     WHERE nda_id = :i AND (calls_at IS NULL OR calls_at <= :h3 OR calls < 240)", [':h1' => $h, ':h2' => $h, ':h3' => $h, ':n' => self::now(), ':i' => (int)$r['id']]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contract-portal.err_slow_down');
        }
        return $this->db->fetchOne("SELECT * FROM employee_nda_drafts WHERE nda_id = :i", [':i' => (int)$r['id']]);
    }

    /** For the editor page: ['author', 'saved_at']. */
    public function editInfo(array $r): array
    {
        $d = $this->draft($r);
        return ['author' => ContractDocx::editorAuthor($this->text($r), $r['name']), 'saved_at' => $d['draft'] !== null ? (string)$d['saved_at'] : ''];
    }

    public function editSince(array $r): string
    {
        return (string)($this->db->fetchOne("SELECT saved_at FROM employee_nda_drafts WHERE nda_id = :i AND generation = :g AND draft IS NOT NULL", [':i' => (int)$r['id'], ':g' => (int)$r['generation']])['saved_at'] ?? '');
    }

    /** [bytes for the editor, revision] */
    public function openEditor(array $r): array
    {
        $d = $this->draft($r); $doc = $this->text($r);
        if ($d['draft'] !== null && !is_string($doc = $this->enc()->decryptRaw($d['draft']))) throw new RuntimeException('contracts.err_integrity');
        return [ContractDocx::editorCopy($doc, 'trackedChanges'), (int)$d['rev']];
    }

    /** [clean bytes under their name, changes, comments, draft row] of what the editor sent. */
    private function edited(array $r, string $sent, int $rev): array
    {
        $d = $this->draft($r);
        if ((int)$d['rev'] !== $rev) throw new RuntimeException('contract-portal.err_edit_newer');
        if ($sent === '' || strlen($sent) > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $base = $this->text($r);
        return [...array_slice(ContractDocx::trackedOnly($base, $sent, ContractDocx::editorAuthor($base, $r['name']), $r['name'], gmdate('Y-m-d\TH:i:s\Z')), 0, 3), $d];
    }

    public function editorCanKeep(array $r, string $sent, int $rev): bool
    {
        try {
            [, $changes, $comments, $d] = $this->edited($r, $sent, $rev);
            return $d['draft'] !== null || (!$changes && !$comments);
        } catch (ContractDocxException $e) {
            return false;
        }
    }

    public function editorFile(array $r, string $sent, int $rev): string { return $this->edited($r, $sent, $rev)[0]; }

    public function saveDraft(array $r, string $sent, int $rev): int
    {
        $this->edited($r, $sent, $rev);
        $st = $this->db->query("UPDATE employee_nda_drafts SET draft = :d, rev = rev + 1, saved_at = :n WHERE nda_id = :i AND rev = :r AND generation = :g",
                               [':d' => $this->enc()->encryptRaw($sent), ':n' => self::now(), ':i' => (int)$r['id'], ':r' => $rev, ':g' => (int)$r['generation']]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contract-portal.err_edit_newer');
        return $rev + 1;
    }

    public function discardDraft(array $r): void
    {
        $this->draft($r);
        $this->db->query("UPDATE employee_nda_drafts SET draft = NULL, saved_at = NULL, rev = rev + 1 WHERE nda_id = :i", [':i' => (int)$r['id']]);
    }

    /** Send the proposal to Employment Legal. */
    public function propose(array $r, string $sent, int $rev, string $note): void
    {
        [$bytes, $changes, $comments] = $this->edited($r, $sent, $rev);
        if (!$changes && !$comments) throw new InvalidArgumentException('contract-portal.err_edit_nothing');
        $f = tempnam(sys_get_temp_dir(), 'enda_');
        try {
            file_put_contents($f, $bytes);
            try { $scan = (new VirusScanService())->scan($f); } catch (Throwable $e) { throw new RuntimeException('contracts.err_scan_unavailable'); }
            if (empty($scan['clean'])) throw new InvalidArgumentException('contracts.err_malware');
        } finally {
            @unlink($f);
        }
        $note = self::clean($note, 4000);
        $this->together(function () use ($r, $bytes, $changes, $comments, $note) {
            // One of two clicks wins here.
            $this->move($r, ['preview'], 'held', ['hold' => 'change'], null, 'proposal', ['changes' => $changes, 'comments' => $comments, 'sha256' => hash('sha256', $bytes)]);
            $this->db->insert('employee_nda_versions', ['nda_id' => (int)$r['id'], 'generation' => (int)$r['generation'], 'document' => $this->enc()->encryptRaw($bytes), 'sha256' => hash('sha256', $bytes),
                'changes' => $changes, 'comments' => $comments, 'created_at' => self::now()]);
            $this->db->query("UPDATE employee_nda_drafts SET draft = NULL, saved_at = NULL, rev = rev + 1 WHERE nda_id = :i", [':i' => (int)$r['id']]);
            if ($note !== '') $this->message((int)$r['id'], null, 'shared', $note);
        });
        $this->tellLegal('An employee proposed changes to the agreement.', $r);
    }

    public function proposals(?array $c, int $id): array
    {
        $this->reads($c, $id);
        return $this->db->fetchAll("SELECT id, status, changes, comments, sha256, created_at, decided_at FROM employee_nda_versions WHERE nda_id = :i ORDER BY id DESC", [':i' => $id]);
    }

    public function proposal(?array $c, int $id, int $version): string
    {
        $this->reads($c, $id);
        $v = $this->db->fetchOne("SELECT document, sha256 FROM employee_nda_versions WHERE id = :v AND nda_id = :i", [':v' => $version, ':i' => $id]);
        $b = $v ? $this->enc()->decryptRaw($v['document']) : null;
        if (!is_string($b) || !hash_equals((string)$v['sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** The text the employee has now, for Employment Legal to work on. */
    public function current(?array $c, int $id): string { return $this->text($this->decided($c, $id)); }

    /**
     * Employment Legal decides on proposed wording ($version, $sha: what they read): 'refused' keeps the text as it was,
     * 'accepted' takes the employee's, 'replaced' puts in $upload. New wording is read again by the employee before it can be signed.
     */
    public function decide(?array $c, int $id, int $version, string $sha, string $how, int $seen, string $upload = ''): void
    {
        $r = $this->decided($c, $id);
        $v = $this->db->fetchOne("SELECT id, sha256 FROM employee_nda_versions WHERE id = :v AND nda_id = :i AND status = 'sent'", [':v' => $version, ':i' => $id]);
        if ($r['hold'] !== 'change' || !$v || !hash_equals((string)$v['sha256'], $sha) || !in_array($how, ['refused', 'accepted', 'replaced'], true)) throw new RuntimeException('contracts.nda_err_state');
        $set = ['hold' => ''];
        if ($how !== 'refused') {
            $doc = $how === 'replaced' ? $upload : ContractDocx::flatten($this->proposal($c, $id, $version));
            if ($how === 'accepted' && ($ids = array_column(ContractDocx::listComments($doc), 'id'))) $doc = ContractDocx::removeComments($doc, $ids)[0];
            self::checkWording($doc, $r['name']);
            $set = ['hold' => '', 'custom' => 1, 'preview' => $this->enc()->encryptRaw($doc), 'preview_digest' => ContractDocx::contentDigest($doc)] + $this->noText($r);
        }
        $this->together(function () use ($r, $c, $version, $how, $set, $seen) {
            $this->allRead($r, $seen);
            $this->move($r, ['held'], 'preview', $set, $c, 'proposal_' . $how, ['version' => $version, 'digest' => $set['preview_digest'] ?? $r['preview_digest']]);
            $this->db->query("UPDATE employee_nda_versions SET status = :s, decided_by = :u, decided_at = :n WHERE id = :v", [':s' => $how, ':u' => $c['uid'], ':n' => self::now(), ':v' => $version]);
        });
        $this->tellEmployee($r, $how === 'refused' ? 'You have an answer' : 'The agreement changed. Please read it');
    }

    /** Wording for one person: clean, with the trade secret notice, the person's name and a place to sign, and no open field. */
    private static function checkWording(string $doc, string $name): void
    {
        EmployeeNdaTemplates::check($doc, []);
        if (!str_contains(implode("\n", self::read($doc)), $name)) throw new InvalidArgumentException('employee-nda.err_wording');
        $spots = self::spots((new ContractSeal(Database::getInstance()))->words(ContractOffice::pdf($doc)));
        if (!in_array('signature', array_column($spots, 'kind'), true)) throw new InvalidArgumentException('employee-nda.err_wording');
    }
}
