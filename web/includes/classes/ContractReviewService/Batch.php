<?php
// ContractReviewService: Several playbook clauses at once, added to the document or drafted by the AI with the same
// settings. A trait of ContractReviewService: methods only; its constants and properties stay on the class.

trait ContractReviewServiceBatch
{
    /** Protections that can be picked: not in the document yet, no draft waiting, and with some wording. key => protection. */
    public static function pickable(array $st): array
    {
        $out = [];
        foreach ($st['prot'] as $p) if (ContractVendorRisk::addable($p) && ContractVendorRisk::defaultWording($p, $st['terms']) !== '') $out[(string)$p['key']] = $p;
        return $out;
    }

    /**
     * Add the picked clauses to the newest Word version as one new version, or let the AI draft the edits of each one.
     * $in is the form: pick[], version_id, draft (see drafts()), the shared settings (wording, place, override, after, comment,
     * comment_vis) and own[key] with the same settings for one clause. Returns [clauses done, what was left out and why, titles that
     * got the playbook's standard clause because the AI review had no wording for them].
     */
    public function batch(array $c, int $contractId, array $in): array
    {
        if (!self::canRun($c) || !ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->contracts->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->contracts->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $draft = $this->drafts($in);
        $st = ContractVendorRisk::forContract($this->db, $this->contracts, $this, $contract);
        if ((int)($st['newest']['id'] ?? 0) !== (int)($in['version_id'] ?? 0)) throw new InvalidArgumentException('contracts.err_apply_stale');
        [$items, $left, $swapped] = $this->batchItems($st, $in, $draft);
        if (!$items && !$left) throw new InvalidArgumentException('contracts.ba_err_none');
        if ($draft) return [...$this->draftBatch($c, $contractId, $items, $left), $swapped];
        $skipped = [];
        if ($items) $this->contracts->addProtections($c, $contractId, (int)$in['version_id'], $items, self::field($in, 'after'), $skipped);
        foreach ($skipped as $key => $why) $left[$items[$key]['title']] = $why === 'contracts.err_apply_complex' ? 'contracts.ba_complex' : 'contracts.ba_moved';
        $swapped = array_values(array_diff($swapped, array_keys($left)));
        return [count($items) - count($skipped), self::reasons($left), $swapped];
    }

    /** Titles left out, those with the same reason together: "Audit rights, Insurance (reason)". */
    private static function reasons(array $left): array
    {
        $by = [];
        foreach ($left as $title => $why) $by[$why][] = $title;
        return array_map(fn($why, $titles) => implode(', ', $titles) . ' (' . t($why) . ')', array_keys($by), $by);
    }

    /** Does this form ask for drafts? With the AI review's wording always: the AI fits it in and a person checks the edits. */
    public function drafts(array $in): bool
    {
        return !empty($in['draft']) || (self::field($in, 'wording') === 'ai' && $this->enabled());
    }

    private static function field(array $in, string $k): string
    {
        return is_scalar($in[$k] ?? null) ? (string)$in[$k] : '';
    }

    /** The picked clauses with their wording and settings, and the ones that cannot go in with the reason. */
    private function batchItems(array $st, array $in, bool $draft): array
    {
        $can = self::pickable($st);
        $items = []; $left = []; $swapped = [];
        $at = fn(string $i): string => ctype_digit($i) ? trim((string)($st['paras'][(int)$i] ?? '')) : '';
        foreach (array_unique(array_filter((array)($in['pick'] ?? []), 'is_string')) as $key) {
            $p = $can[$key] ?? null;
            if (!$p) continue;
            $mine = is_array($in['own'] ?? null) && is_array($in['own'][$key] ?? null) ? $in['own'][$key] : null;
            $set = $mine ?? $in;
            $ai = self::field($set, 'wording') === 'ai';
            $text = $mine !== null ? self::field($mine, $ai ? 'text_ai' : 'text_standard') : ($ai ? trim((string)$p['suggestion']) : ContractVendorRisk::clauseText($p, $st['terms']));
            // No usable wording from the AI review: the playbook's standard clause, and the person is told.
            if ($ai && (trim($text) === '' || (!$draft && self::looksLikeInstruction($text)))) {
                $std = $mine !== null && trim(self::field($mine, 'text_standard')) !== '' ? self::field($mine, 'text_standard') : ContractVendorRisk::clauseText($p, $st['terms']);
                if (trim($std) !== '') { $text = $std; $swapped[] = (string)$p['title']; }
            }
            $why = trim($text) === '' ? ($ai ? 'contracts.ba_no_ai' : 'contracts.ba_no_standard') : (!$draft && self::looksLikeInstruction($text) ? 'contracts.ba_instruction' : '');
            if ($why !== '') { $left[(string)$p['title']] = $why; continue; }
            // Rewriting in place uses the review's own quote of the clause, never text from the form.
            $quote = self::field($set, 'place') !== 'add' && $p['verified'] ? (string)$p['quote'] : '';
            $items[$key] = ['title' => (string)$p['title'], 'text' => $text, 'quote' => $quote, 'add_if_missing' => true, 'override' => $quote === '' && !empty($set['override']),
                            'after' => self::field($set, 'after'), 'place' => self::field($set, 'place'), 'paras' => $st['paras'],
                            // Asked for as a new clause, or the review found none to change: a paragraph of its own.
                            'at' => $at(self::field($set, 'after')), 'new' => self::field($set, 'place') === 'add' || $p['status'] === 'missing',
                            'comment' => self::field($set, 'comment'), 'comment_vis' => self::field($set, 'comment_vis') ?: 'shared'];
        }
        return [$items, $left, $swapped];
    }

    /** One AI draft per clause, one after another; a clause that fails does not stop the others. */
    private function draftBatch(array $c, int $contractId, array $items, array $left): array
    {
        if (!$this->enabled()) throw new RuntimeException('contracts.err_ai_off');
        $this->progress?->lines(array_map(fn($it) => [$it['title'], 'wait'], $items));
        $done = 0; $stop = null; $last = null;
        foreach ($items as $key => $it) {
            if ($stop === null) {
                @set_time_limit(600);
                $this->progress?->lines([$key => [null, 'run']]);
                try {
                    $id = $this->draftEdits($c, $contractId, 'risk', 0, (string)$key, $it['new'] ? ContractService::withOverride($it['text'], $it['override']) : self::draftRequest($it),
                                            ['body' => $it['comment'], 'vis' => $it['comment_vis']] + ($it['new'] ? ['place' => $it['at']] : []));
                    $n = count(array_filter($this->draftAnswer($contractId, $id)['answer']['suggestions'] ?? [], fn($x) => !empty($x['applicable'])));
                    $this->progress?->lines([$key => [null, 'done', $n ? t('contracts.ba_edits', $n) : t('contracts.vr_draft_none_pill'), $n ? 'good' : 'warn']]);
                    $done++;
                    continue;
                } catch (RuntimeException | InvalidArgumentException $e) {
                    $last = $e;
                    $msg = str_starts_with($e->getMessage(), 'contracts.') ? $e->getMessage() : 'contracts.err_generic';
                    if ($msg === 'contracts.err_generic') error_log('contract batch draft: ' . $e->getMessage());
                    // Out of budget or over the hourly limit: the rest would fail the same way.
                    if (in_array($msg, ['contracts.err_ai_budget', 'contracts.err_ask_rate', 'contracts.err_ai_off'], true)) $stop = $msg;
                }
            } else {
                $msg = $stop;
            }
            $this->progress?->lines([$key => [null, 'fail', t($msg), 'warn']]);
            $left[$it['title']] = $msg;
        }
        if (!$done && $last) throw $last;
        return [$done, self::reasons($left)];
    }

    /** Draft one clause with the settings of its own form, the same way as in a batch. Returns the question id. */
    public function draftClause(array $c, int $contractId, array $in): int
    {
        if (!self::canRun($c) || !ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->contracts->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $st = ContractVendorRisk::forContract($this->db, $this->contracts, $this, $contract);
        $key = self::field($in, 'clause'); $after = self::field($in, 'after');
        $p = array_column($st['prot'], null, 'key')[$key] ?? null;
        if (!$p) throw new InvalidArgumentException('contracts.err_not_found');
        // The place is a paragraph of the version the form showed.
        if ($after !== '' && (int)($st['newest']['id'] ?? 0) !== (int)($in['version_id'] ?? 0)) throw new InvalidArgumentException('contracts.err_apply_stale');
        $text = self::field($in, self::field($in, 'wording') === 'ai' ? 'text_ai' : 'text_standard');
        $new = self::field($in, 'place') === 'add' || $p['status'] === 'missing';
        $change = $new ? ContractService::withOverride($text, !empty($in['override']))
                       : self::draftRequest(['text' => $text, 'override' => !empty($in['override']), 'after' => $after, 'paras' => $st['paras']]);
        return $this->draftEdits($c, $contractId, 'risk', 0, $key, trim($text) === '' ? '' : $change, ['body' => self::field($in, 'comment'), 'vis' => self::field($in, 'comment_vis')]
                                 + ($new ? ['place' => ctype_digit($after) ? trim((string)($st['paras'][(int)$after] ?? '')) : ''] : []));
    }

    /** What the AI is asked to do for a clause that is in the contract. */
    private static function draftRequest(array $it): string
    {
        $text = ContractService::withOverride($it['text'], $it['override']);
        if (self::looksLikeInstruction($it['text']) || $it['after'] === '') return $text;
        $at = ctype_digit($it['after']) ? trim((string)($it['paras'][(int)$it['after']] ?? '')) : '';
        $where = $at !== '' ? 'at the end of the paragraph that reads "' . mb_strimwidth($at, 0, 200, '') . '"' : 'where it fits best';
        return 'Change the existing clause to this; if the contract has none, add it ' . $where . ":\n" . $text;
    }
}
