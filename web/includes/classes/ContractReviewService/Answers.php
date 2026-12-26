<?php
// ContractReviewService: Inserting and applying suggestions, and parsing and grounding AI answers. A trait of
// ContractReviewService: methods only; its constants and properties stay on the class.

trait ContractReviewServiceAnswers
{
    /**
     * Put a clause suggestion from a stored review into the newest Word
     * version, as edited by legal: 'replace' swaps the paragraph the review
     * quoted (only for a clause it found: meets, fallback, deviates, with a
     * verified quote); 'add' inserts it as a new clause like "Add to
     * document". The clause and its quote come from the stored review; only
     * the wording (and an optional comment) comes from the form.
     */
    public function insertSuggestion(array $c, int $contractId, int $reviewId, string $key, string $text, string $mode, string $comment, string $vis): int
    {
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $rv = $this->get($contractId, $reviewId);
        $cl = null;
        foreach ((array)($rv['result']['clauses'] ?? []) as $x) if (($x['key'] ?? null) === $key) { $cl = $x; break; }
        if (!$rv || $rv['status'] !== 'completed' || !$cl || trim((string)($cl['suggestion'] ?? '')) === '') throw new InvalidArgumentException('contracts.err_not_found');
        $edited = TextDiff::normalize($text) !== TextDiff::normalize((string)$cl['suggestion']);
        if ($mode === 'replace') {
            if (!in_array($cl['status'], ['meets', 'fallback', 'deviates'], true) || empty($cl['verified']) || trim((string)$cl['quote']) === '') {
                throw new InvalidArgumentException('contracts.err_sug_find');
            }
            return $this->contracts->replaceClause($c, $contractId, $key, (string)$cl['quote'], $text, $comment, $vis, $edited);
        }
        if ($mode !== 'add') throw new InvalidArgumentException('contracts.err_generic');
        $latest = $this->contracts->versions($contractId)[0] ?? null;
        if (!$latest) throw new InvalidArgumentException('contracts.err_version');
        return $this->contracts->addProtections($c, $contractId, (int)$latest['id'],
            [$key => ['text' => $text, 'override' => false, 'comment' => $comment, 'comment_vis' => $vis]], '');
    }

    /**
     * Apply chosen suggestions from one stored answer to the version it was
     * about, as tracked changes by this user, saved as a new version. Only the
     * stored suggestions are used (never text from the browser), only on the
     * latest version, and the usual upload locks apply.
     */
    public function applySuggestions(array $c, int $contractId, int $questionId, array $indexes, array $afters = []): int
    {
        if (!$this->enabled()) throw new RuntimeException('contracts.err_ai_off');
        if (!self::canRun($c)) throw new RuntimeException('contracts.err_denied');
        $q = $this->db->fetchOne("SELECT * FROM contract_ai_questions WHERE id = :id AND contract_id = :c AND status = 'answered'",
                                 [':id' => $questionId, ':c' => $contractId]);
        if (!$q) throw new InvalidArgumentException('contracts.err_not_found');
        $answer = $this->enc()->decrypt((string)$q['answer']);
        if (!is_array($answer)) throw new RuntimeException('contracts.err_generic');
        $v = $this->contracts->version($contractId, (int)$q['version_id']);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === ContractService::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $latest = $this->contracts->versions($contractId)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        $indexes = array_values(array_unique(array_map('intval', $indexes)));
        $sugs = $answer['suggestions'] ?? [];
        if (!$indexes) throw new InvalidArgumentException('contracts.err_apply_none');
        $view = $this->readerView($v);
        $paras = [];
        foreach ($view['text'] as $p) { $p = trim((string)$p); if ($p !== '') $paras[] = $p; }
        $edits = [];
        foreach ($indexes as $i) {
            $sg = $sugs[$i] ?? null;
            if (!is_array($sg) || empty($sg['applicable']) || !empty($sg['applied_version'])) throw new InvalidArgumentException('contracts.err_apply_none');
            $para = $paras[(int)$sg['paragraph'] - 1] ?? null;
            if ($para === null) throw new RuntimeException('contracts.err_apply_not_found');
            $after = (string)$sg['after'];
            // A drafted edit's new text may be changed by legal before applying; where it goes never can.
            if (!empty($answer['draft']) && isset($afters[$i]) && is_string($afters[$i])) {
                $after = mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', preg_replace('/\s+/u', ' ', mb_scrub($afters[$i], 'UTF-8')) ?? '') ?? ''), 0, 2000);
                if ($after === '' && (string)$sg['before'] === '') throw new InvalidArgumentException('contracts.err_sug_empty');
                if (self::looksLikeInstruction($after)) throw new InvalidArgumentException('contracts.err_text_instruction');
                if ($after !== (string)$sg['after']) $answer['suggestions'][$i]['after_applied'] = $after;
            }
            $edits[] = ['paragraph' => $para, 'before' => (string)$sg['before'], 'after' => $after];
        }
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $bytes = ContractDocx::applyEdits($this->contracts->versionBytes($v), $edits, $author, gmdate('Y-m-d\TH:i:s\Z'));
        $tmp = tempnam(sys_get_temp_dir(), 'cas_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->contracts->addVersion($c, $contractId, $tmp, $this->contracts->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                                t('contracts.applied_note', count($edits), (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->contracts->copyCommentFlags((int)$v['id'], $vid);
        $new = $this->contracts->version($contractId, $vid);
        foreach ($indexes as $i) $answer['suggestions'][$i]['applied_version'] = (int)$new['version_no'];
        $this->db->query("UPDATE contract_ai_questions SET answer = :a WHERE id = :id", [':a' => $this->enc()->encrypt($answer), ':id' => $questionId]);
        // A drafted edit names its playbook clause, so the vendor risk card can show it as added.
        $draftKey = is_string($answer['draft']['key'] ?? null) && preg_match('/^[a-z0-9_]{1,64}$/', $answer['draft']['key']) ? $answer['draft']['key'] : null;
        $this->contracts->logEvent($contractId, $c, 'ai_suggestions_applied', ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'],
                                   'question_id' => $questionId, 'count' => count($edits)] + ($draftKey ? ['key' => $draftKey] : []));
        Auth::recordEvent($c['uid'] ?: null, 'contract_ai_suggestions_applied', 'contracts', $contractId,
                          ['new' => ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'question_id' => $questionId, 'count' => count($edits)]]);
        return $vid;
    }

    /** The answer JSON, or null when it is missing or cut off. */
    public static function parseAnswer(string $content): ?array
    {
        $a = strpos($content, '{');
        $b = strrpos($content, '}');
        if ($a === false || $b === false || $b <= $a) return null;
        $d = json_decode(substr($content, $a, $b - $a + 1), true);
        return is_array($d) && isset($d['answer']) && is_string($d['answer']) && trim($d['answer']) !== '' ? $d : null;
    }

    /** Keep only the allowed shape; check every quote against the visible text. */
    private function groundAnswer(array $d, array $paras, int $maxSug = 3): array
    {
        $hay = TextDiff::normalize(implode("\n", array_column($paras, 'text')));
        $maxN = count($paras);
        $quotes = [];
        foreach (array_slice(is_array($d['quotes'] ?? null) ? $d['quotes'] : [], 0, 6) as $q) {
            if (!is_array($q) || !is_string($q['quote'] ?? null) || trim($q['quote']) === '') continue;
            $text = mb_substr(trim($q['quote']), 0, 600);
            $nums = [];
            foreach (is_array($q['paragraphs'] ?? null) ? $q['paragraphs'] : [] as $n) {
                if ((is_int($n) || ctype_digit((string)$n)) && (int)$n >= 1 && (int)$n <= $maxN) $nums[] = (int)$n;
            }
            $quotes[] = ['quote' => $text, 'verified' => self::quoteFound($text, $hay), 'paragraphs' => array_slice(array_values(array_unique($nums)), 0, 10)];
        }
        // Suggested language: "before" must be found, whole, inside the one
        // paragraph named, or the suggestion is shown but cannot be applied.
        $suggestions = [];
        foreach (array_slice(is_array($d['suggestions'] ?? null) ? $d['suggestions'] : [], 0, $maxSug) as $sg) {
            if (!is_array($sg) || !is_string($sg['after'] ?? null)) continue;
            $before = is_string($sg['before'] ?? null) ? mb_substr(trim($sg['before']), 0, 600) : '';
            if ($before === '' && trim($sg['after']) === '') continue; // no new text is a deletion, which needs the old text
            $after = mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $sg['after']) ?? ''), 0, 2000);
            $n = (int)($sg['paragraph'] ?? $sg['after_paragraph'] ?? 0);
            $para = ($n >= 1 && $n <= $maxN) ? (string)$paras[$n - 1]['text'] : '';
            $applicable = $para !== '' && ($before === '' || (!preg_match('/\.\.\.|\x{2026}/u', $before) && mb_substr_count($para, $before) === 1));
            $suggestions[] = ['paragraph' => $para !== '' ? $n : 0, 'before' => $before, 'after' => $after,
                              'why' => is_string($sg['why'] ?? null) ? mb_substr(trim($sg['why']), 0, 500) : '',
                              'applicable' => $applicable];
        }
        $basis = in_array($d['basis'] ?? '', self::ASK_BASIS, true) ? $d['basis'] : 'partial';
        return ['answer' => mb_substr(trim($d['answer']), 0, 4000), 'basis' => $basis, 'quotes' => $quotes, 'suggestions' => $suggestions];
    }

    /** The JSON answer for one task, or null when it is missing or cut off. */
    public static function parse(string $content, string $task = 'clauses'): ?array
    {
        $a = strpos($content, '{');
        $b = strrpos($content, '}');
        if ($a === false || $b === false || $b <= $a) return null;
        $d = json_decode(substr($content, $a, $b - $a + 1), true);
        if (!is_array($d)) return null;
        if ($task === 'overview') {
            if (!isset($d['summary']) || !is_string($d['summary'])) return null;
            if (!isset($d['other_issues']) || !is_array($d['other_issues'])) $d['other_issues'] = [];
            return $d;
        }
        return isset($d[$task]) && is_array($d[$task]) ? $d : null;
    }

    /** Keep only what we asked for, in the shapes we allow, with quotes checked. */
    private function ground(array $d, array $playbook, array $changes, array $paras): array
    {
        $hay = TextDiff::normalize(implode("\n", array_column($paras, 'text')));
        $maxN = count($paras);
        $str = fn($v, int $n) => is_string($v) ? mb_substr(trim($v), 0, $n) : '';
        $nums = function ($v) use ($maxN) {
            $out = [];
            foreach (is_array($v) ? $v : [] as $n) if (is_int($n) || ctype_digit((string)$n)) { $n = (int)$n; if ($n >= 1 && $n <= $maxN) $out[] = $n; }
            return array_slice(array_values(array_unique($out)), 0, 20);
        };
        $enum = fn($v, array $allowed, string $default) => in_array($v, $allowed, true) ? $v : $default;

        $byKey = [];
        foreach (is_array($d['clauses'] ?? null) ? $d['clauses'] : [] as $cl) {
            if (!is_array($cl)) continue;
            $key = (string)($cl['key'] ?? '');
            if (isset($byKey[$key])) continue;
            $byKey[$key] = $cl;
        }
        $clauses = [];
        foreach ($playbook as $p) {
            $cl = $byKey[$p['clause_key']] ?? null;
            if (!$cl) {
                $clauses[] = ['key' => $p['clause_key'], 'status' => 'not_reviewed', 'quote' => '', 'verified' => true,
                              'paragraphs' => [], 'analysis' => '', 'suggestion' => ''];
                continue;
            }
            $status = $enum($cl['status'] ?? '', self::CLAUSE_STATUS, 'deviates');
            $quote = $str($cl['quote'] ?? '', 600);
            // "Deviates" with nothing quoted means the clause is absent.
            if ($status === 'deviates' && $quote === '') $status = 'missing';
            // A finding about text in the contract must show that text.
            $needsQuote = in_array($status, ['meets', 'fallback', 'deviates'], true);
            $verified = $quote === '' ? !$needsQuote : self::quoteFound($quote, $hay);
            $clauses[] = ['key' => $p['clause_key'], 'status' => $status, 'quote' => $quote, 'verified' => $verified,
                          'paragraphs' => $nums($cl['paragraphs'] ?? []), 'analysis' => $str($cl['analysis'] ?? '', 2000),
                          'suggestion' => $str($cl['suggestion'] ?? '', 3000)];
        }

        $known = [];
        foreach ($changes as $ch) $known[$ch['id']] = $ch;
        $explained = [];
        foreach (is_array($d['changes'] ?? null) ? $d['changes'] : [] as $ch) {
            if (!is_array($ch) || !isset($known[(string)($ch['id'] ?? '')]) || isset($explained[(string)$ch['id']])) continue;
            $explained[(string)$ch['id']] = ['effect' => $str($ch['effect'] ?? '', 2000),
                                             'risk' => $enum($ch['risk'] ?? '', self::RISKS, 'medium'),
                                             'favors' => $enum($ch['favors'] ?? '', self::FAVORS, 'neutral')];
        }
        $outChanges = [];
        foreach ($changes as $ch) {
            $e = $explained[$ch['id']] ?? ['effect' => '', 'risk' => 'medium', 'favors' => 'neutral', 'missing' => true];
            $outChanges[] = $ch + $e;
        }

        $issues = [];
        foreach (array_slice(is_array($d['other_issues'] ?? null) ? $d['other_issues'] : [], 0, 15) as $is) {
            if (!is_array($is)) continue;
            $quote = $str($is['quote'] ?? '', 600);
            $issues[] = ['title' => $str($is['title'] ?? '', 200), 'quote' => $quote,
                         'verified' => $quote === '' || self::quoteFound($quote, $hay),
                         'paragraphs' => $nums($is['paragraphs'] ?? []), 'issue' => $str($is['issue'] ?? '', 2000),
                         'risk' => $enum($is['risk'] ?? '', self::RISKS, 'medium')];
        }
        return ['summary' => $str($d['summary'] ?? '', 3000), 'clauses' => $clauses, 'changes' => $outChanges, 'other_issues' => $issues];
    }
}
