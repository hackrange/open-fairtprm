<?php
/**
 * FairRuns: scenarios, frozen inputs and simulation runs in the database.
 *
 * Every channel (form, CSV import, planned replay) goes through submit() and start(). A run is known by the content it was
 * made from: asking for the same again returns the finished one. Workers take a run on a lease with a number that goes
 * up each time; one that comes back late has the old number and can no longer write anything.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairRuns
{
    public const DRAWS = [10000, 100000, 1000000];
    public const DEFAULT_SEED = 20261224;
    /** Runs of up to this many steps (FairScenario::work) are finished while the person waits; the scheduled job does the others. */
    public const AT_ONCE = 1500000;
    /** One simulated year may take this many steps, and a run is given up after this many tries. */
    private const MAX_STEPS = 20000;
    private const TRIES = 4;
    private const LEASE_SECONDS = 120;
    private const MAX_WORK = 3e7;

    public function __construct(private Database $db, private Encryption $encryption) {}

    /** Off until an administrator switches it on (Admin > FAIR Defaults). */
    public static function enabled(): bool
    {
        return getAppConfig('fair_simulation_enabled', '0') === '1';
    }

    private function seal(array $v): string
    {
        return $this->encryption->encrypt(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
    }

    private function open(?string $v): array
    {
        return $v ? (json_decode((string)$this->encryption->decrypt($v), true) ?: []) : [];
    }

    // ---- Scenarios ----

    /**
     * Save a scenario from the fields of any channel. A changed one becomes a new version; the versions before stay as they
     * are. The same content again only adds a line to the list of submissions.
     *
     * @return array{id:?int,errors:array}
     */
    public function submit(array $fields, int $vendorId, string $channel, int $userId, ?int $chain = null): array
    {
        $n = FairScenario::normalize($fields);
        if ($n['errors']) return ['id' => null, 'errors' => $n['errors']];
        $d = $n['definition']; $hash = hash('sha256', json_encode($d, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)); // sources and labels too
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne('SELECT id FROM vendor_onboarding_requests WHERE id = ? FOR UPDATE', [$vendorId]); // two saves at once: one after the other
            $last = $chain ? $this->db->fetchOne('SELECT * FROM fair_scenarios WHERE chain = ? AND vendor_request_id = ? ORDER BY version DESC LIMIT 1', [$chain, $vendorId])
                : $this->db->fetchOne('SELECT * FROM fair_scenarios WHERE vendor_request_id = ? AND service = ? AND name = ? ORDER BY id DESC LIMIT 1', [$vendorId, $d['service'], $d['name']]);
            if ($last && $last['definition_hash'] === $hash) $id = (int)$last['id'];
            else {
                unset($fields['csrf_token'], $fields['ale'], $fields['result']);
                $id = (int)$this->db->insert('fair_scenarios', ['chain' => $last['chain'] ?? 0, 'version' => (int)($last['version'] ?? 0) + 1, 'vendor_request_id' => $vendorId, 'service' => $d['service'],
                    'name' => $d['name'], 'definition' => $this->seal(['definition' => $d, 'fields' => $fields]), 'definition_hash' => $hash, 'status' => 'draft', 'created_by' => $userId, 'created_at' => gmdate('Y-m-d H:i:s')]);
                if (!$last) $this->db->update('fair_scenarios', ['chain' => $id], 'id = :id', [':id' => $id]);
            }
            $this->db->insert('fair_submissions', ['scenario_id' => $id, 'channel' => $channel, 'submitted_by' => $userId, 'submitted_at' => gmdate('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
        return ['id' => $id, 'errors' => []];
    }

    /** One version with its definition and the fields it was entered with, or null. The caller has checked the access. */
    public function scenario(int $id): ?array
    {
        $r = $this->db->fetchOne('SELECT s.*, v.vendor_name, v.vendor_tier FROM fair_scenarios s JOIN vendor_onboarding_requests v ON v.id = s.vendor_request_id WHERE s.id = ?', [$id]);
        return $r ? array_replace($r, $this->open($r['definition'])) : null;
    }

    // ---- Freezing and starting ----

    /**
     * Freeze what is known about these scenarios at a moment and start the run (or find the one that has been made).
     *
     * @param int[] $scenarioIds one, or several to be looked at together
     * @return array{run:?int,errors:array,new:bool}
     */
    public function start(array $scenarioIds, array $options = [], ?int $userId = null): array
    {
        $now = gmdate('Y-m-d H:i:s'); $asOf = $options['as_of'] ?? $now; $past = $asOf < $now;
        $items = $evidence = $errors = [];
        foreach ($scenarioIds as $sid) {
            $s = $this->scenario((int)$sid);
            if (!$s) return ['run' => null, 'errors' => [['scenario', 'missing']], 'new' => false];
            $claims = new FairClaims($this->db, $this->encryption); $all = $claims->collect((int)$s['vendor_request_id'], $asOf);
            if ($past && array_intersect($all['gaps'], array_column($s['definition']['rate']['effects'] ?? [], 'family'))) $errors[] = [$s['name'], 'history_unavailable'];
            $e = FairClaims::resolve($all['claims'], $s['service'], $asOf); $w = FairClaims::weigh($s['definition']['rate'], $e['findings']);
            $items[] = ['vendor' => $s['vendor_name'], 'definition' => $s['definition'], 'weak' => $w['weak'] ?? null];
            $evidence[] = ['scenario' => (int)$sid, 'used' => $e['used'], 'left_out' => $e['left_out'], 'conflicts' => $e['conflicts'], 'findings' => $e['findings'], 'weights' => $w];
        }
        $c = FairScenario::compile($items);
        if ($c['set'] && FairScenario::work($c['set']) > self::MAX_STEPS) $errors[] = ['rate', 'too_many_events'];
        if ($errors || $c['errors']) return ['run' => null, 'errors' => array_merge($errors, $c['errors']), 'new' => false];
        $facts = ['set' => $c['set'], 'day' => substr($asOf, 0, 10), 'left_out' => $c['left_out'], 'findings' => array_column($evidence, 'findings'),
            'conflicts' => array_map(fn($e) => array_map(fn($c) => [$c['control'], $c['decided']], $e['conflicts']), $evidence)];
        $content = $facts + ['as_of' => $asOf, 'map' => FairClaims::MAP_VERSION, 'scenarios' => array_map('intval', $scenarioIds), 'evidence' => $evidence];
        $hash = hash('sha256', FairScenario::canonical($facts + ['map' => FairClaims::MAP_VERSION]));
        $this->db->query('INSERT IGNORE INTO fair_snapshots (content_hash, as_of, content, created_at) VALUES (?, ?, ?, ?)', [$hash, $asOf, $this->seal($content), $now]);
        $snapshot = (int)$this->db->fetchOne('SELECT id FROM fair_snapshots WHERE content_hash = ?', [$hash])['id'];
        $r = $this->request($snapshot, $hash, $c['set'], $options, count($scenarioIds) === 1 ? (int)$scenarioIds[0] : null, null, null, $userId);
        // The same figures can rest on other evidence, or on that of another scenario: what each request was made with is kept
        $seen = hash('sha256', FairScenario::canonical([$past ? $asOf : '', array_map(fn($e) => [$e['scenario'], array_column($e['used'], 'id'), $e['left_out'], $e['conflicts']], $evidence)]));
        $this->db->query('INSERT INTO fair_run_requests (run_id, scenario_id, evidence_hash, as_of, evidence, asked_by, asked_at) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE as_of = VALUES(as_of), asked_at = VALUES(asked_at)',
            [$r['run'], count($scenarioIds) === 1 ? (int)$scenarioIds[0] : null, $seen, $asOf, $this->seal($evidence), $userId, $now]);
        $r['request'] = (int)$this->db->fetchOne('SELECT id FROM fair_run_requests WHERE run_id = ? AND evidence_hash = ?', [$r['run'], $seen])['id'];
        // The same run can be the newest again: evidence that went back to what it was
        $asked = $past ? $asOf : (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
        foreach ($scenarioIds as $sid) $this->db->query('INSERT INTO fair_run_scenarios (run_id, scenario_id, asked_for) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE asked_for = GREATEST(asked_for, VALUES(asked_for))', [$r['run'], (int)$sid, $asked]);
        return $r + ['errors' => []];
    }

    /** The same simulated years once more, less what our contracts pay back. The gross run is not touched. */
    public function startNet(int $grossRun, array $contracts, ?int $userId = null): int
    {
        $g = $this->run($grossRun);
        if (!$g || $g['status'] !== 'complete' || $g['kind'] !== 'gross' || !$g['draws']) throw new DomainException('Needs a finished run');
        usort($contracts, fn($a, $b) => strcmp($a['name'], $b['name']));
        return $this->request((int)$g['snapshot_id'], $g['run_key'], $g['snapshot']['set'], ['draws' => (int)$g['draws'], 'seed' => (int)$g['seed']], $g['scenario_id'] ? (int)$g['scenario_id'] : null, $grossRun, $contracts, $userId)['run'];
    }

    private function request(int $snapshot, string $contentHash, ?array $set, array $o, ?int $scenario, ?int $parent, ?array $contracts, ?int $userId): array
    {
        $seed = (int)($o['seed'] ?? self::DEFAULT_SEED); $draws = in_array((int)($o['draws'] ?? 0), self::DRAWS, true) || $parent ? (int)$o['draws'] : self::DRAWS[1];
        $exact = $set && $set['causes'] ? FairScenario::exact($set) : ['events' => null]; $state = $exact['events'] === null ? 'none' : 'annual';
        foreach ($set['causes'] ?? [] as $c) foreach ($c['lines'] as $l) if (($l['amount']['state'] ?? '') !== 'known') $state = 'none';
        if ($state === 'none') $draws = 0; // nothing to simulate: the run only records why
        elseif (!$parent && $exact['events'] > 1) $draws = (int)min($draws, max(1000, floor(self::MAX_WORK / FairScenario::work($set))));
        $steps = $draws ? FairScenario::work($set) : 0.0;
        $key = hash('sha256', FairScenario::canonical(['content' => $contentHash, 'engine' => FairSimulation::ENGINE, 'random' => FairRandom::VERSION, 'seed' => $seed, 'draws' => $draws,
            'net' => $contracts === null ? null : ['contracts' => $contracts, 'rules' => FairRecovery::VERSION]]));
        $made = $this->db->query('INSERT IGNORE INTO fair_runs (run_key, kind, parent_run_id, snapshot_id, scenario_id, engine, random_version, seed, draws, batch_size, contracts, status, created_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$key, $parent ? 'net' : 'gross', $parent, $snapshot, $scenario, FairSimulation::ENGINE, FairRandom::VERSION, $seed, $draws,
            max(50, (int)min(20000, floor(1e6 / max(1.0, $steps)))), $contracts === null ? null : $this->seal($contracts), 'queued', $userId, gmdate('Y-m-d H:i:s')])->rowCount() === 1;
        $id = (int)$this->db->fetchOne('SELECT id FROM fair_runs WHERE run_key = ?', [$key])['id'];
        // Asked for again after it failed: another try
        if (!$made) $made = $this->db->query("UPDATE fair_runs SET status = 'queued', tries = 0 WHERE id = ? AND status = 'failed'", [$id])->rowCount() === 1;
        if ($made && $draws * $steps <= self::AT_ONCE && microtime(true) < ($o['until'] ?? INF)) $this->work($id);
        return ['run' => $id, 'new' => $made];
    }

    /**
     * A run with its frozen inputs, contracts and result, or null; with the evidence of one request, or of the newest one.
     * Request 0 stands for the evidence of the very first request, for decisions made before requests were kept.
     */
    public function run(int $id, ?int $request = null): ?array
    {
        $r = $this->db->fetchOne('SELECT r.*, s.content, s.as_of FROM fair_runs r JOIN fair_snapshots s ON s.id = r.snapshot_id WHERE r.id = ?', [$id]);
        if (!$r) return null;
        $r['snapshot'] = $this->open($r['content']); unset($r['content']);
        $of = $r['parent_run_id'] ?: $id;
        $q = $request === 0 ? null : $this->db->fetchOne('SELECT id, as_of, evidence FROM fair_run_requests WHERE run_id = ?' . ($request ? ' AND id = ?' : ' ORDER BY as_of DESC, id DESC LIMIT 1'), $request ? [$of, $request] : [$of]);
        if ($request && !$q) return null;
        $r['request'] = $q ? (int)$q['id'] : null;
        if ($q) { $r['snapshot']['evidence'] = $this->open($q['evidence']); $r['as_of'] = $q['as_of']; }
        $r['result'] = $r['result'] ? $this->open($r['result']) : null; $r['contracts'] = $r['contracts'] ? $this->open($r['contracts']) : null;
        return $r;
    }

    // ---- Work ----

    /** Take a waiting run, or one whose worker has not been heard of. Returns [id, lease number] or null. */
    public function claim(?int $id = null): ?array
    {
        // One that ends every worker (out of memory) must not hold up the others for ever
        $this->db->query("UPDATE fair_runs SET status = 'failed' WHERE status = 'running' AND lease_until < UTC_TIMESTAMP() AND tries >= " . self::TRIES);
        for ($try = 0; $try < 5; $try++) {
            $row = $this->db->fetchOne("SELECT id, lease_generation g FROM fair_runs WHERE (status = 'queued' OR (status = 'running' AND lease_until < UTC_TIMESTAMP()))" . ($id ? ' AND id = ' . $id : '') . ' ORDER BY id LIMIT 1');
            if (!$row) return null;
            $n = $this->db->query("UPDATE fair_runs SET status = 'running', tries = tries + 1, lease_generation = lease_generation + 1, lease_until = UTC_TIMESTAMP() + INTERVAL " . self::LEASE_SECONDS . " SECOND
                WHERE id = ? AND lease_generation = ? AND (status = 'queued' OR (status = 'running' AND lease_until < UTC_TIMESTAMP()))", [$row['id'], $row['g']])->rowCount();
            if ($n === 1) return [(int)$row['id'], (int)$row['g'] + 1];
        }
        return null;
    }

    /** One part of a run. False when the lease is no longer ours: nothing is written then. */
    public function part(array $run, int $lease, int $no): bool
    {
        $first = $no * (int)$run['batch_size']; $count = min((int)$run['batch_size'], (int)$run['draws'] - $first);
        $data = FairSimulation::batch($run['snapshot']['set'], (int)$run['seed'], $first, $count, $run['contracts']);
        $kept = $this->db->query("UPDATE fair_runs SET lease_until = UTC_TIMESTAMP() + INTERVAL " . self::LEASE_SECONDS . " SECOND, parts_made = parts_made + 1
            WHERE id = ? AND status = 'running' AND lease_generation = ?", [$run['id'], $lease])->rowCount();
        if ($kept !== 1) return false;
        $this->db->query("INSERT IGNORE INTO fair_run_batches (run_id, batch_no, first_draw, draw_count, lease_generation, checksum, payload)
            SELECT id, ?, ?, ?, ?, ?, ? FROM fair_runs WHERE id = ? AND status = 'running' AND lease_generation = ?",
            [$no, $first, $count, $lease, hash('sha256', $data), $this->encryption->encryptRaw(gzcompress($data, 1)), $run['id'], $lease]);
        return true;
    }

    /** Do a run to its end, going on where an earlier worker stopped. True when it was finished here. */
    public function work(?int $id = null): bool
    {
        $c = $this->claim($id);
        if (!$c) return false;
        [$id, $lease] = $c;
        try {
            $run = $this->run($id); $have = array_column($this->db->fetchAll('SELECT batch_no FROM fair_run_batches WHERE run_id = ?', [$id]), 'batch_no');
            for ($no = 0; $no * (int)$run['batch_size'] < (int)$run['draws']; $no++) if (!in_array($no, $have) && !$this->part($run, $lease, $no)) return false;
            return $this->publish($run, $lease);
        } catch (Throwable $e) {
            error_log('FAIR simulation run ' . $id . ': ' . $e->getMessage());
            $this->db->query("UPDATE fair_runs SET status = 'failed' WHERE id = ? AND status = 'running' AND lease_generation = ?", [$id, $lease]);
            return false;
        }
    }

    /** All values of a run in the order of the draws. Refuses a gap, an overlap or a changed part. */
    public function values(int $id): array
    {
        $out = []; $next = 0;
        foreach ($this->db->fetchAll('SELECT * FROM fair_run_batches WHERE run_id = ? ORDER BY first_draw', [$id]) as $b) {
            $data = gzuncompress((string)$this->encryption->decryptRaw($b['payload']));
            if ((int)$b['first_draw'] !== $next || $data === false || hash('sha256', $data) !== $b['checksum'] || strlen($data) !== 8 * (int)$b['draw_count']) throw new DomainException('A part of the run is missing or damaged');
            $next += (int)$b['draw_count'];
            foreach (unpack('P*', $data) as $v) $out[] = $v;
        }
        return $out;
    }

    /** Write the result, if the lease is still ours. A finished result is never written again. */
    public function publish(array $run, int $lease): bool
    {
        $id = (int)$run['id']; $snap = $run['snapshot']; $set = $snap['set'];
        if (!(int)$run['draws']) {
            $result = ['state' => $snap['left_out'][0][1] ?? 'conditional_only', 'event' => $this->eventCosts($set)];
        } else {
            $values = $this->values($id);
            if (count($values) !== (int)$run['draws']) throw new DomainException('Not all draws are there');
            $result = ['state' => 'annual', 'event' => $this->eventCosts($set), 'simulated' => FairSimulation::summary($values), 'sum' => (string)array_sum($values)];
            if ($run['kind'] === 'gross') {
                $x = FairScenario::exact($set); $s = $result['simulated'];
                // A long tail can hide its largest losses from the draws: the page says so then
                $result += ['exact' => $x, 'agrees' => abs($s['mean'] - $x['mean']) <= max(1.0, 5 * $s['mean_error'])];
            } else {
                $gross = $this->run((int)$run['parent_run_id']);
                $result['recovered'] = $gross['result']['simulated']['mean'] - $result['simulated']['mean'];
            }
        }
        return $this->db->query("UPDATE fair_runs SET status = 'complete', result = ?, completed_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'running' AND lease_generation = ? AND lease_until > UTC_TIMESTAMP()",
            [$this->seal($result), $id, $lease])->rowCount() === 1;
    }

    /** Cost of one event for each cause: known even when nobody can say how often it happens. */
    private function eventCosts(array $set): array
    {
        return array_map(function ($c) {
            $whole = !array_filter($c['lines'], fn($l) => ($l['amount']['state'] ?? '') !== 'known'); [$always, $all] = FairScenario::eventCost($c['lines']);
            return ['cause' => $c['key'], 'always' => $always, 'mean' => $all, 'complete' => $whole];
        }, $set['causes']);
    }

    // ---- Our own contracts ----

    /** Contracts in use: id, name, terms and the fields they were entered with. */
    public function contracts(): array
    {
        return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'terms' => $this->open($r['terms']), 'fields' => $this->open($r['fields'])],
            $this->db->fetchAll('SELECT * FROM fair_contracts WHERE is_active = 1 ORDER BY name, id'));
    }

    /** @return array{id:?int,errors:array} A finished net run keeps its own copy of the terms, so a contract is only replaced. */
    public function addContract(array $in, int $userId): array
    {
        $in = array_intersect_key(array_filter($in, 'is_scalar'), array_flip(['name', 'deductible', 'share', 'event_limit', 'year_limit', 'renewal_month', 'processes', 'excluded'])); $n = FairRecovery::normalize($in);
        if ($n['errors']) return ['id' => null, 'errors' => $n['errors']];
        return ['id' => (int)$this->db->insert('fair_contracts', ['name' => $n['terms']['name'], 'terms' => $this->seal($n['terms']), 'fields' => $this->seal($in), 'entered_by' => $userId, 'entered_at' => gmdate('Y-m-d H:i:s')]), 'errors' => []];
    }

    public function dropContract(int $id): bool
    {
        return $this->db->query('UPDATE fair_contracts SET is_active = 0 WHERE id = ? AND is_active = 1', [$id])->rowCount() === 1;
    }

    // ---- Decisions: rules on top of a finished run ----

    /**
     * Apply the organization's rules to a run. Other rules give another row; the run is only read.
     * $rules: tier_factor, limit (cents a year) and chance (highest accepted chance to exceed it).
     */
    public function decide(int $runId, array $rules): array
    {
        $run = $this->run($runId);
        if (!$run || $run['status'] !== 'complete') throw new DomainException('Needs a finished run');
        $hash = hash('sha256', FairScenario::canonical(['run' => $run['run_key'], 'rules' => $rules]));
        $have = $this->db->fetchOne('SELECT result FROM fair_decisions WHERE rules_hash = ?', [$hash]);
        if ($have) return $this->open($have['result']);
        $out = ['rules' => $rules, 'state' => $run['result']['state']];
        if ($out['state'] === 'annual') {
            $out['by_tier'] = $run['result']['simulated']['mean'] * (float)($rules['tier_factor'] ?? 1.0);
            if (($rules['limit'] ?? null) !== null) {
                $out['above'] = FairSimulation::above($this->values($runId), (int)$rules['limit']);
                $out['within'] = $out['above']['p'] + 1.96 * $out['above']['error'] <= (float)$rules['chance'] && ($out['above']['at_most'] ?? 0.0) <= (float)$rules['chance'];
            }
        }
        $this->db->query('INSERT IGNORE INTO fair_decisions (run_id, rules_hash, result, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())', [$runId, $hash, $this->seal($out)]);
        return $out;
    }

    /** The organization's rules as set now, for a vendor of this tier. */
    public static function rules(?string $tier = null): array
    {
        $limit = trim((string)getAppConfig('fair_loss_limit', '')); $chance = (float)getAppConfig('fair_loss_limit_chance', '5');
        return ['tier_factor' => ['2' => 0.30, '3' => 0.10][(string)$tier] ?? 1.0, 'limit' => is_numeric($limit) && (float)$limit > 0 ? (int)round((float)$limit * 100) : null, 'chance' => $chance / 100];
    }

    // ---- Approval ----

    /**
     * Approve or reject a version together with the run it was judged by. Approving needs a finished run of this very
     * version and no open disagreement in its evidence. The version approved before stays readable, with its run.
     */
    public function review(int $scenarioId, int $runId, bool $approve, string $reason, int $userId, ?int $request = null): ?string
    {
        $s = $this->scenario($scenarioId); $r = $this->run($runId, $request); $reason = mb_substr(trim($reason), 0, 1000);
        if (!$s || $s['status'] !== 'draft') return 'not_open';
        if ($reason === '') return 'reason_required';
        if (!$r || count($r['snapshot']['evidence']) !== 1 || (int)$r['snapshot']['evidence'][0]['scenario'] !== $scenarioId || !$this->db->fetchOne('SELECT run_id FROM fair_run_scenarios WHERE run_id = ? AND scenario_id = ?', [$runId, $scenarioId]) || $r['kind'] !== 'gross' || $r['status'] !== 'complete') return 'needs_run';
        foreach ($approve ? $r['snapshot']['evidence'] : [] as $e) foreach ($e['conflicts'] as $c) if ($c['decided'] === null) return 'conflict_open';
        $this->db->beginTransaction();
        try {
            $n = $this->db->query("UPDATE fair_scenarios SET status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_reason = ?, review_run_id = ?, review_request_id = ? WHERE id = ? AND status = 'draft'",
                [$approve ? 'approved' : 'rejected', $userId, $this->encryption->encrypt($reason), $runId, $r['request'], $scenarioId])->rowCount();
            if ($n === 1 && $approve) $this->db->query("UPDATE fair_scenarios SET status = 'replaced' WHERE chain = ? AND status = 'approved' AND id <> ?", [$s['chain'], $scenarioId]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
        return $n === 1 ? null : 'not_open';
    }

    /**
     * What changed between two runs. Amounts are only set side by side where the same thing was measured; what lies between them is
     * named when it is known and called unexplained when it is not.
     *
     * @return array{comparable:bool,difference:?float,changed:string[]}
     */
    public static function compare(array $a, array $b): array
    {
        $changed = []; $one = fn(array $r): array => $r['snapshot']['set']['causes'] ?? [];
        $pick = fn(array $r, string $k): string => FairScenario::canonical(array_map(fn($c) => $k === 'rate' ? array_diff_key($c['rate'], ['p_weak' => 1]) : [$c['lines'], $c['reactions']], $one($r)));
        if ($pick($a, 'rate') !== $pick($b, 'rate')) $changed[] = 'rate';
        if ($pick($a, 'lines') !== $pick($b, 'lines')) $changed[] = 'costs';
        if (array_map(fn($c) => $c['rate']['p_weak'] ?? null, $one($a)) != array_map(fn($c) => $c['rate']['p_weak'] ?? null, $one($b))) $changed[] = 'evidence';
        if ($a['engine'] !== $b['engine'] || $a['random_version'] !== $b['random_version']) $changed[] = 'engine';
        if ((int)$a['seed'] !== (int)$b['seed'] || (int)$a['draws'] !== (int)$b['draws']) $changed[] = 'draws';
        $same = ($a['result']['state'] ?? '') === 'annual' && ($b['result']['state'] ?? '') === 'annual' && $a['kind'] === $b['kind'];
        return ['comparable' => $same, 'difference' => $same ? $b['result']['simulated']['mean'] - $a['result']['simulated']['mean'] : null, 'changed' => $changed];
    }
}
