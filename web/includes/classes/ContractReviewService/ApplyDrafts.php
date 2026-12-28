<?php
// ContractReviewService: Drafted edits of several clauses, applied together as one new version. A trait of
// ContractReviewService: methods only, and the cache they need.

trait ContractReviewServiceApplyDrafts
{
    private array $draftsRead = [];
    private array $draftsLeft = [];

    /**
     * Drafted edits that are waiting: the newest draft of each clause, not applied. A draft made on an earlier version
     * still counts while only our own versions came after it. Each edit was tried on the newest version: "not" is empty
     * when it can go in, else the text key that says why not. A draft none of whose edits can go in is in leftDrafts().
     * clause key => [key, title, question_id, version (drafted on), edits: [i, paragraph, before, after, why, not], fits (how many)].
     */
    public function pendingDrafts(int $contractId): array
    {
        if (isset($this->draftsRead[$contractId])) return $this->draftsRead[$contractId];
        $out = [];
        $drafts = array_filter($this->contracts->draftsByClause($contractId), fn($d) => !$d['applied'] && $d['edits'] > 0);
        $versions = $this->contracts->versions($contractId);
        if (!$drafts || !$versions || $versions[0]['mime_type'] === ContractService::PDF) return $this->draftsRead[$contractId] = [];
        $gone = $this->contracts->droppedVersions($contractId);
        $added = $this->contracts->protectionsAdded($contractId);
        // Drafts from before the other party's last version were about another text.
        $since = max([0, ...array_map(fn($v) => (int)$v['version_no'], array_filter($versions, fn($v) => $v['source'] !== 'internal'))]);
        $byNo = array_column($versions, null, 'version_no');
        $read = []; $bytes = null;
        $dropped = $this->contracts->draftsDropped($contractId);
        $this->draftsLeft[$contractId] = [];
        $paras = function (array $v) use (&$read, $contractId): array {
            return $read[(int)$v['id']] ??= $this->paragraphs($this->contracts->version($contractId, (int)$v['id']));
        };
        foreach ($drafts as $key => $d) {
            // In the document since this draft was made: done. Drafted again after that: a new draft that waits.
            $on = $byNo[$d['version']] ?? null;
            if (!$on || $d['version'] < $since || in_array($d['version'], $gone, true) || ($added[$key] ?? 0) > $d['version']) continue;
            $q = $this->draftAnswer($contractId, $d['question_id']);
            if (!$q || (int)$q['version_id'] !== (int)$on['id']) continue;
            $edits = [];
            foreach ($q['answer']['suggestions'] ?? [] as $i => $sg) {
                $in = (int)($sg['applied_version'] ?? 0); // undone when that version was left behind by a restore
                if (!is_array($sg) || empty($sg['applicable']) || ($in && !in_array($in, $gone, true))) continue;
                $para = isset($sg['clause']) ? '' : ($paras($on)[(int)$sg['paragraph'] - 1] ?? '');
                $edits[] = ['i' => (int)$i, 'paragraph' => $para, 'before' => (string)$sg['before'], 'after' => (string)$sg['after'], 'why' => (string)($sg['why'] ?? ''), 'not' => '', 'whole' => !empty($sg['whole']),
                            'missing' => array_map('strval', (array)($sg['missing'] ?? []))]
                           + (isset($sg['clause']) ? ['clause' => (string)$sg['clause'], 'at' => (string)($sg['at'] ?? '')] : []);
            }
            $bytes ??= $this->contracts->versionBytes($this->contracts->version($contractId, (int)$versions[0]['id']));
            if (self::whyNot($bytes, $edits) !== '') foreach ($edits as &$e) $e['not'] = self::whyNot($bytes, [$e]);
            unset($e);
            foreach ($edits as &$e) if (self::cutEdit($e)) $e['not'] = 'contracts.dr_cut';
            unset($e);
            $fits = count(array_filter($edits, fn($e) => $e['not'] === ''));
            if (!$edits) continue;
            $wait = ['key' => (string)$key, 'title' => (string)($q['answer']['draft']['title'] ?? $key), 'question_id' => $d['question_id'], 'version' => $d['version'],
                                      'edits' => $edits, 'fits' => $fits, 'comment' => (string)($q['answer']['draft']['comment'] ?? ''), 'vis' => (string)($q['answer']['draft']['vis'] ?? 'internal')];
            if ($fits) $out[$key] = $wait;
            elseif (!in_array($d['question_id'], $dropped, true)) $this->draftsLeft[$contractId][$key] = $wait;
        }
        return $this->draftsRead[$contractId] = $out;
    }

    /**
     * Drafts that never made it into the document and can no longer go in: the text they change is different now. Same
     * rows as pendingDrafts(). They stay listed until the clause is drafted again, added, or taken off the list.
     */
    public function leftDrafts(int $contractId): array
    {
        $this->pendingDrafts($contractId);
        return $this->draftsLeft[$contractId] ?? [];
    }

    /** Legal takes a draft that can no longer go in off the list. The draft itself and the log keep their record. */
    public function dropDraft(array $c, int $contractId, int $questionId): void
    {
        if (!self::canRun($c) || !ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->contracts->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->contracts->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $d = array_column($this->leftDrafts($contractId), null, 'question_id')[$questionId] ?? null;
        if (!$d) throw new InvalidArgumentException('contracts.err_not_found');
        $this->contracts->logEvent($contractId, $c, 'ai_draft_dropped', ['question_id' => $questionId, 'key' => $d['key'], 'version' => $d['version']]);
        unset($this->draftsRead[$contractId]);
    }

    /**
     * Apply the chosen drafts to the newest version as one new version of tracked changes. $picks: question id => indexes
     * of its edits; $afters: question id => index => changed wording. Each draft goes in whole or not at all: one that
     * changes the same words as an earlier one, or no longer fits, is left out and stays waiting.
     * Returns [new version id, titles applied, titles left out].
     */
    public function applyDrafts(array $c, int $contractId, int $versionId, array $picks, array $afters = []): array
    {
        if (!$this->enabled()) throw new RuntimeException('contracts.err_ai_off');
        if (!self::canRun($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->contracts->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->contracts->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $newest = $this->contracts->versions($contractId)[0] ?? null;
        if (!$newest || (int)$newest['id'] !== $versionId) throw new InvalidArgumentException('contracts.dr_err_newer');
        $v = $this->contracts->version($contractId, $versionId);
        if ($v['mime_type'] === ContractService::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        unset($this->draftsRead[$contractId]);
        $base = $this->contracts->versionBytes($v);
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $when = gmdate('Y-m-d\TH:i:s\Z');
        $edits = []; $done = []; $left = []; $bytes = null; $spots = [];
        foreach ($this->pendingDrafts($contractId) as $key => $d) {
            $want = array_map('intval', array_filter((array)($picks[$d['question_id']] ?? []), 'is_scalar'));
            $mine = array_filter($d['edits'], fn($e) => in_array($e['i'], $want, true));
            if (!$mine) continue;
            $try = [];
            foreach ($mine as $e) {
                $new = $afters[$d['question_id']][$e['i']] ?? null;
                $e['after'] = is_string($new) ? $this->draftWording($new, $e['before']) : $e['after'];
                $try[] = $e;
            }
            try {
                foreach ($try as $e) if ($e['not'] !== '' || self::sameWords($e, $edits)) throw new ContractDocxException('contracts.err_apply_not_found');
                $placed = [];
                $bytes = self::applyAll($base, [...$edits, ...$try], $author, $when, $placed);
                $spots = $placed;
            } catch (ContractDocxException $e) {
                $left[] = $d['title'];
                continue;
            }
            $edits = [...$edits, ...$try];
            $done[$key] = ['draft' => $d, 'edits' => $try];
        }
        if (!$done) throw new InvalidArgumentException($left ? 'contracts.dr_err_none_fit' : 'contracts.err_apply_none');
        // The comment of each draft, on the paragraph its first edit changed; ours only when it cannot be placed in Word.
        $shared = []; $notes = []; $n = 0;
        foreach ($done as $x) {
            $first = $n;
            $n += count($x['edits']);
            if ($x['draft']['comment'] === '') continue;
            $at = $spots[$first] ?? self::paragraphAfter($x['edits'][0]['paragraph'], $edits);
            if ($x['draft']['vis'] === 'shared') {
                try {
                    [$bytes, $cid] = ContractDocx::addComment($bytes, $at, $x['draft']['comment'], $author, $when);
                    $shared[] = $cid;
                    continue;
                } catch (ContractDocxException $e) { /* kept as a note of ours */ }
            }
            $notes[] = ['body' => $x['draft']['comment'], 'quote' => $at];
        }
        $no = (int)$v['version_no'] + 1;
        // Stored together with the version: a draft is never in the document and still waiting, nor marked as added without it.
        $vid = $this->saveApplied($c, $contractId, $v, $bytes, count($edits), function (int $vid) use ($c, $contractId, $v, $done, $shared, $notes, $no) {
            $this->contracts->attachNotes($c, $contractId, $vid, $shared, $notes);
            foreach ($done as $key => $x) {
                $qid = $x['draft']['question_id'];
                $answer = $this->draftAnswer($contractId, $qid)['answer'];
                foreach ($x['edits'] as $e) {
                    if ($e['after'] !== (string)$answer['suggestions'][$e['i']]['after']) $answer['suggestions'][$e['i']]['after_applied'] = $e['after'];
                    $answer['suggestions'][$e['i']]['applied_version'] = $no;
                }
                $this->markApplied($c, $contractId, $qid, $answer, $no, (int)$v['version_no'], count($x['edits']), (string)$key);
            }
        });
        unset($this->draftsRead[$contractId]);
        return [$vid, array_values(array_map(fn($x) => $x['draft']['title'], $done)), $left];
    }

    /** '' when these edits can go into the document together, else the text key that says why not. */
    private static function whyNot(string $bytes, array $edits): string
    {
        try {
            self::applyAll($bytes, $edits, 'x', '2000-01-01T00:00:00Z');
            return '';
        } catch (ContractDocxException $e) {
            return $e->getMessage() === 'contracts.err_apply_not_found' ? 'contracts.dr_changed' : $e->getMessage();
        }
    }

    /**
     * All edits of a list in one go: changes to existing paragraphs first, then the new clauses, each a paragraph of its
     * own at its place. $placed: index of a new clause in $edits => the paragraph as it reads in the document.
     */
    private static function applyAll(string $bytes, array $edits, string $author, string $when, array &$placed = []): string
    {
        $new = array_filter($edits, fn($e) => isset($e['clause']));
        $in = array_values(array_diff_key($edits, $new));
        if ($in) $bytes = ContractDocx::applyEdits($bytes, $in, $author, $when);
        foreach (array_unique(array_column($new, 'at')) as $at) {
            $group = array_filter($new, fn($e) => $e['at'] === $at);
            $clauses = array_map(fn($e) => ['heading' => $e['clause'], 'text' => self::withoutTitle($e['after'], $e['clause'])], array_values($group));
            [$bytes, $texts] = ContractDocx::insertClauses($bytes, $at === '' ? '' : self::paragraphAfter($at, $in), $clauses, $author, $when);
            $placed += array_combine(array_keys($group), $texts);
        }
        return $bytes;
    }

    /** Clause wording without its own title in front: the title is put there once, in bold. */
    private static function withoutTitle(string $text, string $title): string
    {
        $t = rtrim(trim($title), '.: ');
        $rest = $t === '' ? $text : preg_replace('/^(?:\d+(?:\.\d+)*\.?\s+)?' . preg_quote($t, '/') . '\s*[.:]\s*(?=\S)/iu', '', $text, 1);
        return is_string($rest) && $rest !== '' ? $rest : $text;
    }

    /** Was this wording cut off by an earlier release, which kept only the first 2,000 characters? */
    public static function cutEdit(array $sg): bool
    {
        return empty($sg['whole']) && mb_strlen((string)($sg['after'] ?? '')) === 2000;
    }

    /** Wording legal changed before applying: one line, no control characters, and not an instruction to an editor. */
    private function draftWording(string $text, string $before): string
    {
        $after = ContractService::wholeText(preg_replace('/\s+/u', ' ', mb_scrub($text, 'UTF-8')) ?? '', self::EDIT_MAX);
        if ($after === '' && $before === '') throw new InvalidArgumentException('contracts.err_sug_empty');
        if (self::looksLikeInstruction($after)) throw new InvalidArgumentException('contracts.err_text_instruction');
        return $after;
    }

    /** Save the edited document as the version after $v, the newest one. $then($id) is stored in the same step. Returns its id. */
    private function saveApplied(array $c, int $contractId, array $v, string $bytes, int $count, Closure $then): int
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cas_');
        try {
            file_put_contents($tmp, $bytes);
            return $this->contracts->addNext($c, $contractId, $tmp, $v, t('contracts.applied_note', $count, (int)$v['version_no']), function (int $vid) use ($v, $then) {
                $this->contracts->copyCommentFlags((int)$v['id'], $vid);
                $then($vid);
            }, 'contracts.dr_err_newer');
        } finally {
            @unlink($tmp);
        }
    }

    /** Store which edits of an answer went into which version, and record it. */
    private function markApplied(array $c, int $contractId, int $questionId, array $answer, int $no, int $from, int $count, ?string $key): void
    {
        $this->db->query("UPDATE contract_ai_questions SET answer = :a WHERE id = :id AND contract_id = :c", [':a' => $this->enc()->encrypt($answer), ':id' => $questionId, ':c' => $contractId]);
        $what = ['version' => $no, 'from' => $from, 'question_id' => $questionId, 'count' => $count];
        // A drafted edit names its playbook clause, so the vendor risk card can show it as added.
        $this->contracts->logEvent($contractId, $c, 'ai_suggestions_applied', $what + ($key !== null ? ['key' => $key] : []));
        Auth::recordEvent($c['uid'] ?: null, 'contract_ai_suggestions_applied', 'contracts', $contractId, ['new' => $what]);
    }

    /** A stored, answered question of this contract with its answer decrypted. */
    private function draftAnswer(int $contractId, int $questionId): ?array
    {
        $q = $this->db->fetchOne("SELECT id, version_id, answer FROM contract_ai_questions WHERE id = :id AND contract_id = :c AND status = 'answered'", [':id' => $questionId, ':c' => $contractId]);
        $a = $q ? $this->enc()->decrypt((string)$q['answer']) : null;
        return is_array($a) ? ['answer' => $a] + $q : null;
    }

    /** The paragraphs of a version as the AI read them: not empty, trimmed, in order. */
    private function paragraphs(array $v): array
    {
        return array_values(array_filter(array_map(fn($p) => trim((string)$p), $this->readerView($v)['text']), fn($p) => $p !== ''));
    }

    private static function oneLine(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $s)) ?? '');
    }

    /** A paragraph as it reads once these edits are in it. */
    private static function paragraphAfter(string $paragraph, array $edits): string
    {
        $out = $paragraph;
        foreach ($edits as $e) {
            if (self::oneLine($e['paragraph']) !== self::oneLine($paragraph)) continue;
            $at = $e['before'] === '' ? false : mb_strpos($out, $e['before']);
            if ($at !== false) $out = mb_substr($out, 0, $at) . $e['after'] . mb_substr($out, $at + mb_strlen($e['before']));
            elseif ($e['before'] === '') $out .= ' ' . $e['after'];
        }
        return $out;
    }

    /** Does this edit change words that one of $others changes too? */
    private static function sameWords(array $e, array $others): bool
    {
        foreach ($others as $o) {
            if ($e['before'] === '' || $o['before'] === '' || self::oneLine($o['paragraph']) !== self::oneLine($e['paragraph'])) continue;
            $a = mb_strpos($e['paragraph'], $e['before']); $b = mb_strpos($e['paragraph'], $o['before']);
            if ($a === false || $b === false || ($a < $b + mb_strlen($o['before']) && $b < $a + mb_strlen($e['before']))) return true;
        }
        return false;
    }
}
