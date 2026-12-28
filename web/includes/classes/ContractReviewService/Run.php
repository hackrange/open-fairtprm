<?php
// ContractReviewService: Running an AI review of a contract version against the playbook. A trait of
// ContractReviewService: methods only; its constants and properties stay on the class.

trait ContractReviewServiceRun
{
    /** Where the steps of a run are shown, when a page waits for them. */
    public ?ContractReviewProgress $progress = null;

    /**
     * Run a review of one version. Returns the review id. A failed AI call or
     * an unusable answer is stored as a failed review and rethrown as an
     * i18n key.
     */
    public function run(array $c, int $contractId, int $versionId): int
    {
        if (!$this->enabled()) throw new RuntimeException('contracts.err_ai_off');
        if (!self::canRun($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->contracts->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $v = $this->contracts->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $playbook = $this->playbook(true, (string)$contract['contract_type']);
        if (!$playbook) throw new RuntimeException('contracts.err_ai_no_playbook');

        $view = $this->readerView($v);
        $paras = [];
        foreach ($view['text'] as $p) {
            $p = trim((string)$p);
            if ($p !== '') $paras[] = ['n' => count($paras) + 1, 'text' => $p];
        }
        $docChars = array_sum(array_map(fn($p) => mb_strlen($p['text']), $paras));
        if (!$paras) throw new RuntimeException('contracts.err_ai_empty');
        if ($docChars > self::MAX_DOC_CHARS) throw new RuntimeException('contracts.err_ai_too_long');
        $this->progress?->lines(['read' => [t('contracts.pg_read', (int)$v['version_no'], count($paras)), 'done']]);

        // Changes from the base version, both sides as a reader sees them.
        $base = $this->baseVersion($contractId, $v);
        $changes = [];
        if ($base) {
            $bview = $this->readerView($base);
            [$ta, $tb] = ContractService::comparable($bview['text'], $base['mime_type'] === ContractService::PDF,
                                                     $view['text'], $v['mime_type'] === ContractService::PDF);
            $silent = $this->contracts->versionAnalysis($v)['silent']['changes'] ?? [];
            foreach (TextDiff::changes($ta, $tb, self::MAX_CHANGES) as $i => $ch) {
                $untracked = false;
                foreach ($silent as $s) {
                    if (TextDiff::similarity((string)($s['after'] ?? ''), $ch['after']) >= 0.6
                        || ($ch['after'] === '' && TextDiff::similarity((string)($s['before'] ?? ''), $ch['before']) >= 0.6)) {
                        $untracked = true;
                        break;
                    }
                }
                $changes[] = ['id' => 'C' . ($i + 1), 'kind' => $ch['kind'], 'tracked' => !$untracked,
                              'before' => mb_substr($ch['before'], 0, self::EDIT_MAX), 'after' => mb_substr($ch['after'], 0, self::EDIT_MAX)];
            }
        }

        $contractInfo = ['title' => (string)$contract['title'], 'type' => (string)$contract['contract_type'],
                         'counterparty' => (string)($contract['vendor_name'] ?: $contract['counterparty_name'])];
        // What we know about the vendor (from our own records, trusted) and
        // the clauses that risk makes required for this contract.
        $risk = ContractVendorRisk::profile($this->db, $contract['vendor_request_id'] ? (int)$contract['vendor_request_id'] : null);
        $riskKeys = array_keys($risk['factors'] ?? []);
        if ($riskKeys) $contractInfo['vendor_risk'] = ContractVendorRisk::forPrompt($risk);
        $pbItems = array_map(function ($p) use ($riskKeys) {
            $item = ['key' => $p['clause_key'], 'title' => $p['title'], 'severity' => $p['severity'],
                     'preferred' => $p['preferred'], 'fallback' => $p['fallback'], 'red_line' => $p['red_line']];
            $because = array_values(array_intersect(ContractVendorRisk::triggers($p), $riskKeys));
            if ($because) $item['required_because'] = ContractVendorRisk::promptLabels($because);
            return $item;
        }, $playbook);
        // Every step of this run in order, the ones ahead as waiting.
        $steps = $base ? ['compare' => [t('contracts.pg_compare', (int)$base['version_no'], count($changes)), 'done']] : [];
        if ($riskKeys) $steps['risk'] = [t('contracts.pg_risk', count($riskKeys)), 'done'];
        foreach ($pbItems as $p) $steps['c:' . $p['key']] = [$p['title'], 'wait'];
        if ($changes) $steps['changes'] = [t('contracts.pg_changes', count($changes)), 'wait'];
        $this->progress?->lines($steps + ['overview' => [t('contracts.pg_overview'), 'wait'], 'quotes' => [t('contracts.pg_quotes'), 'wait']]);
        $injection = self::injectionScan($view);
        $row = [
            'contract_id' => $contractId, 'version_id' => $versionId, 'base_version_id' => $base ? (int)$base['id'] : null,
            'model' => 'test', 'cost_usd' => null,
            'excluded_hidden' => count($view['hidden']), 'injection_count' => count($injection),
            'requested_by' => $c['uid'] ?: null,
        ];

        $calls = 0; $ok = 0; $cost = null; $failedItems = ['clauses' => [], 'changes' => []]; $overviewFailed = false;
        // One AI call for one task. Returns the decoded answer, or null when the
        // answer is unreadable (usually cut off at the platform's output limit).
        // A failed call (platform down, monthly limit) stops the whole review.
        $ask = function (string $task, array $payload) use (&$calls, &$ok, &$cost, $contractInfo, $paras, &$row): ?array {
            if (++$calls > self::MAX_CALLS) throw new RuntimeException('contracts.err_ai_parse');
            $input = ['task' => $task, 'contract' => $contractInfo] + $payload + ['paragraphs' => $paras];
            $messages = [
                ['role' => 'system', 'content' => self::SYSTEM],
                ['role' => 'user', 'content' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)],
            ];
            // Current models think before answering and that thinking counts
            // against max_tokens (8000 cut Haiku 5.5's full answer off). The
            // Custom platform's gateway sets its own limit and ignores this;
            // batching below keeps each answer small either way.
            $options = ['feature' => 'contract_review', 'max_tokens' => 16000, 'temperature' => 0, 'timeout' => 240];
            $res = $this->complete ? ($this->complete)($messages, $options)
                                   : AIPlatformService::getInstance()->chatCompletion($messages, $options);
            if (!$this->complete && $row['model'] === 'test') $row['model'] = mb_substr(AIPlatformService::getInstance()->billingModel($options), 0, 120);
            if (isset($res['cost_usd'])) $cost = ($cost ?? 0.0) + (float)$res['cost_usd'];
            if (empty($res['success'])) {
                error_log('contract review: AI call failed: ' . mb_substr((string)($res['error'] ?? ''), 0, 300));
                throw new RuntimeException(!empty($res['budget_blocked']) ? 'contracts.err_ai_budget' : 'contracts.err_ai_failed');
            }
            $d = self::parse((string)($res['content'] ?? ''), $task);
            if ($d !== null) $ok++;
            return $d;
        };
        // Clauses or changes in batches; a batch whose answer is unreadable is
        // halved and retried. Returns the answers and the smallest batch that
        // had to be used (0 when no batch was split).
        $batched = function (string $task, array $items, string $idKey, int $size) use ($ask, $pbItems, &$failedItems): array {
            $out = []; $split = 0;
            $queue = array_chunk($items, max(1, $size));
            while ($queue) {
                $batch = array_shift($queue);
                $this->batchProgress($task, $batch, null, count($out), count($items));
                $d = $ask($task, [$task === 'clauses' ? 'playbook' : 'changes' => $batch]);
                if ($d !== null) {
                    $want = array_flip(array_column($batch, $idKey));
                    foreach ($d[$task] as $x) if (is_array($x) && isset($want[(string)($x[$task === 'clauses' ? 'key' : 'id'] ?? '')])) $out[] = $x;
                    $this->batchProgress($task, $batch, $d[$task], count($out), count($items));
                    continue;
                }
                if (count($batch) === 1) { $failedItems[$task][] = (string)$batch[0][$idKey]; $this->batchProgress($task, $batch, [], count($out), count($items)); continue; }
                $half = (int)ceil(count($batch) / 2);
                $split = $split ? min($split, $half) : $half;
                array_unshift($queue, array_slice($batch, 0, $half), array_slice($batch, $half));
            }
            return [$out, $split];
        };

        try {
            $sizes = [];
            foreach (self::BATCH_KEYS as $task => $cfgKey) {
                $def = $task === 'clauses' ? self::CLAUSE_BATCH : self::CHANGE_BATCH;
                $sizes[$task] = max(1, min($def, (int)(getAppConfig($cfgKey, (string)$def) ?: $def)));
            }
            [$gotClauses, $splitC] = $batched('clauses', $pbItems, 'key', $sizes['clauses']);
            [$gotChanges, $splitX] = $changes ? $batched('changes', $changes, 'id', $sizes['changes']) : [[], 0];
            // The overview sees the merged findings, so the summary matches them.
            $findings = [
                'clauses' => array_map(fn($x) => ['key' => (string)($x['key'] ?? ''), 'status' => (string)($x['status'] ?? ''),
                                                  'analysis' => mb_substr((string)($x['analysis'] ?? ''), 0, 400)], $gotClauses),
                'changes' => array_map(function ($x) use ($changes) {
                    $t = null; foreach ($changes as $ch) if ($ch['id'] === ($x['id'] ?? null)) $t = $ch['tracked'];
                    return ['id' => (string)($x['id'] ?? ''), 'tracked' => $t, 'risk' => (string)($x['risk'] ?? ''),
                            'favors' => (string)($x['favors'] ?? ''), 'effect' => mb_substr((string)($x['effect'] ?? ''), 0, 400)];
                }, $gotChanges),
            ];
            $this->progress?->lines(['overview' => [null, 'run']]);
            $ov = $ask('overview', ['playbook_titles' => array_column($pbItems, 'title'), 'findings' => $findings]);
            if ($ov === null) $overviewFailed = true;
            $this->progress?->lines(['overview' => [null, $ov === null ? 'fail' : 'done'], 'quotes' => [null, 'run']]);
            if ($ok === 0) throw new RuntimeException('contracts.err_ai_parse');
        } catch (RuntimeException $e) {
            $row['cost_usd'] = $cost;
            $id = (int)$this->db->insert('contract_ai_reviews', $row + ['status' => 'failed', 'error' => $e->getMessage()]);
            $this->contracts->logEvent($contractId, $c, 'ai_review', ['version' => (int)$v['version_no'], 'review_id' => $id, 'status' => 'failed']);
            throw $e;
        }
        $row['cost_usd'] = $cost;
        // Remember what the platform handled: start at the size that worked
        // after a split, otherwise creep back up toward the default.
        foreach (['clauses' => $splitC, 'changes' => $splitX] as $task => $split) {
            $def = $task === 'clauses' ? self::CLAUSE_BATCH : self::CHANGE_BATCH;
            $next = $split ? $split : min($def, $sizes[$task] + 1);
            if ($next !== $sizes[$task]) {
                $this->db->query("INSERT INTO app_config (config_key, config_value, description) VALUES (:k, :v, :d)
                                  ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)",
                                 [':k' => self::BATCH_KEYS[$task], ':v' => (string)$next,
                                  ':d' => 'CLM AI review: ' . $task . ' per AI call (learned from the platform output limit)']);
                getAppConfig('x', null, true);
            }
        }
        $parsed = ['summary' => $ov['summary'] ?? '', 'clauses' => $gotClauses, 'changes' => $gotChanges, 'other_issues' => $ov['other_issues'] ?? []];

        $result = $this->ground($parsed, $playbook, $changes, $paras);
        $result['injection'] = $injection;
        $result['hidden_excluded'] = array_map(fn($h) => ['reason' => $h['reason'], 'text' => $h['text']], array_slice($view['hidden'], 0, 50));
        $result['base_version_no'] = $base ? (int)$base['version_no'] : null;
        $result['paragraph_count'] = count($paras);
        $result['calls'] = $calls;
        $result['not_reviewed'] = $failedItems;
        $result['overview_failed'] = $overviewFailed;

        $sev = array_column($playbook, 'severity', 'clause_key');
        $high = 0; $unverified = 0;
        foreach ($result['clauses'] as $cl) {
            if (in_array($cl['status'], ['deviates', 'missing'], true) && ($sev[$cl['key']] ?? '') === 'high') $high++;
            if (!$cl['verified']) $unverified++;
        }
        foreach ($result['changes'] as $ch) if ($ch['risk'] === 'high') $high++;
        foreach ($result['other_issues'] as $is) {
            if ($is['risk'] === 'high') $high++;
            if (!$is['verified']) $unverified++;
        }

        $this->db->beginFresh('contracts', $contractId);
        try {
            $id = (int)$this->db->insert('contract_ai_reviews', $row + [
                'status' => 'completed', 'result' => $this->enc()->encrypt($result),
                'high_count' => $high, 'unverified_count' => $unverified,
            ]);
            $this->contracts->logEvent($contractId, $c, 'ai_review', ['version' => (int)$v['version_no'], 'review_id' => $id,
                                       'status' => 'completed', 'high' => $high, 'unverified' => $unverified]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->progress?->lines(['quotes' => [null, 'done']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_ai_review', 'contracts', $contractId,
                          ['new' => ['version' => (int)$v['version_no'], 'review_id' => $id, 'model' => $row['model'], 'high' => $high]]);
        return $id;
    }

    /** Show a batch as being checked ($found null), or what came back for it. */
    private function batchProgress(string $task, array $batch, ?array $found, int $done, int $of): void
    {
        if (!$this->progress) return;
        if ($task === 'changes') {
            $this->progress->lines(['changes' => [null, $found !== null && $done >= $of ? 'done' : 'run', "$done / $of"]]);
            return;
        }
        $status = $found === null ? [] : array_column(array_filter($found, 'is_array'), 'status', 'key');
        $steps = [];
        foreach ($batch as $p) {
            $s = $status[$p['key']] ?? null;
            $steps['c:' . $p['key']] = $found === null ? [null, 'run']
                : (is_string($s) && in_array($s, self::CLAUSE_STATUS, true) ? [null, 'done', t('contracts.ai_status_' . $s), ['meets' => 'good', 'fallback' => 'good', 'deviates' => 'warn', 'missing' => 'warn'][$s] ?? ''] : [null, 'fail']);
        }
        $this->progress->lines($steps);
    }
}
