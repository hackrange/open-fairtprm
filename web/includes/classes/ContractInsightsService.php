<?php
/**
 * CLM insights: the numbers behind Legal > Contracts > Dashboard.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Everything here is read-only and portfolio-wide; the page shows it to the
 * people who see every contract in Legal > Contracts (legal side and
 * procurement). Money is shown in one currency at a time; contracts in other
 * currencies are counted but never added together across currencies.
 *
 * Stage times come from the contract's activity log (status changes), so
 * they reflect what happened, not what the dates on the contract say.
 */
class ContractInsightsService
{
    /** Stages before signature whose time we measure, in order. */
    const STAGES = ['intake', 'drafting', 'legal_review', 'negotiation', 'approval', 'ready_for_signature'];
    /** Reviews decrypted at most for the deviation chart. */
    const REVIEW_SAMPLE = 400;
    /** Seconds a computed summary is reused while the data behind it is unchanged. */
    const CACHE_SECONDS = 900;

    private $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    /** Currencies in use, most common first (for the selector). */
    public function currencies(): array
    {
        [$vis, $vp] = ContractPolicy::actorScope('c');
        return array_column($this->db->fetchAll("SELECT c.currency, COUNT(*) n FROM contracts c WHERE c.contract_value IS NOT NULL AND $vis
                                                  GROUP BY c.currency ORDER BY n DESC, c.currency LIMIT 50", $vp), 'currency');
    }

    /**
     * summary() reused for CACHE_SECONDS per currency, so reloading the page
     * does not recompute it each time. Any change to contracts, their
     * activity, reviews or insurance (and a new day) changes the signature and
     * recomputes at once. A summary is shared only by users who see the same
     * contracts (ContractPolicy::scopeKey): restricting a contract or changing an
     * access list changes the key, so a cached summary never outlives a revocation.
     */
    public function cached(string $currency): array
    {
        $cur = preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';
        $key = 'summary_' . $cur . '_' . (ContractReviewService::optionOn() ? 'ai' : 'noai');
        // No restricted contract in play: one shared summary, as before. Otherwise one per group of users who
        // see the same contracts (the key column holds 32 characters, so the longer name is hashed).
        $scope = ContractPolicy::scopeKey($this->db, ContractPolicy::actor());
        if ($scope !== 'system' && strncmp($scope, 'all/', 4) !== 0) $key = md5($key . '|' . $scope);
        try {
            $sig = md5(json_encode([ContractRenewalService::today(),
                $this->db->fetchOne("SELECT COUNT(*) n, MAX(updated_at) u, MAX(status_changed_at) s FROM contracts"),
                $this->db->fetchOne("SELECT MAX(id) e FROM contract_events"),
                $this->db->fetchOne("SELECT COUNT(*) n, MAX(id) i, MAX(revoked_at) r, MAX(reviewed_at) w FROM contract_access_grants"),
                $this->db->fetchOne("SELECT MAX(id) r FROM contract_ai_reviews"),
                // Insurance needs attention when a certificate or a requirement changes.
                $this->db->fetchOne("SELECT COUNT(*) n, MAX(updated_at) u FROM contract_insurance_requirements"),
                $this->db->fetchOne("SELECT COUNT(*) n, MAX(updated_at) u FROM vendor_coi")]));
            $row = $this->db->fetchOne("SELECT payload FROM clm_insights_cache WHERE cache_key = :k AND created_at >= :t",
                                       [':k' => $key, ':t' => gmdate('Y-m-d H:i:s', time() - self::CACHE_SECONDS)]);
            $hit = $row ? json_decode((string)$row['payload'], true) : null;
            if (is_array($hit) && ($hit['sig'] ?? '') === $sig && isset($hit['data']['kpi'])) return $hit['data'];
        } catch (Throwable $e) {
            return $this->summary($cur);
        }
        $out = $this->summary($cur);
        try {
            $this->db->query("INSERT INTO clm_insights_cache (cache_key, payload, created_at) VALUES (:k, :p, :t)
                              ON DUPLICATE KEY UPDATE payload = VALUES(payload), created_at = VALUES(created_at)",
                             [':k' => $key, ':p' => json_encode(['sig' => $sig, 'data' => $out], JSON_INVALID_UTF8_SUBSTITUTE), ':t' => gmdate('Y-m-d H:i:s')]);
            // One row per currency and group of users who see the same contracts: drop the ones no longer in use.
            $this->db->query("DELETE FROM clm_insights_cache WHERE created_at < :old", [':old' => gmdate('Y-m-d H:i:s', time() - 86400)]);
        } catch (Throwable $e) {
            error_log('CLM insights cache: ' . $e->getMessage());
        }
        return $out;
    }

    public function summary(string $currency, ?string $today = null): array
    {
        $today = $today ?: ContractRenewalService::today();
        $t = new DateTime($today);
        $cur = preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';
        // Every figure counts only contracts this user may open (restricted contracts: ContractPolicy).
        $vis = fn() => ContractPolicy::actorScope('c');

        // ---- status counts ----
        $byStatus = array_fill_keys(ContractService::STATUSES, 0);
        [$w, $wp] = $vis();
        foreach ($this->db->fetchAll("SELECT c.status, COUNT(*) n FROM contracts c WHERE $w GROUP BY c.status", $wp) as $r) {
            if (isset($byStatus[$r['status']])) $byStatus[$r['status']] = (int)$r['n'];
        }
        $active = array_sum(array_diff_key($byStatus, array_flip(ContractService::CLOSED)));

        $byType = array_fill_keys(ContractService::TYPES, 0);
        [$w, $wp] = $vis();
        foreach ($this->db->fetchAll("SELECT c.contract_type, COUNT(*) n FROM contracts c WHERE c.status NOT IN ('expired', 'terminated') AND $w GROUP BY c.contract_type", $wp) as $r) {
            if (isset($byType[$r['contract_type']])) $byType[$r['contract_type']] = (int)$r['n'];
        }
        $byType = array_filter($byType);

        [$w, $wp] = $vis();
        $inForce = $this->db->fetchOne("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN c.currency = :c THEN c.contract_value END), 0) v,
                   SUM(c.contract_value IS NOT NULL AND c.currency <> :c2) other FROM contracts c WHERE c.status = 'executed' AND $w", [':c' => $cur, ':c2' => $cur] + $wp);

        // ---- renewals ----
        $renew = new ContractRenewalService($this->db);
        $up = $renew->upcoming(365, $today);
        $in90 = array_filter($up, fn($r) => $r['standing']['days'] !== null && $r['standing']['days'] >= 0 && $r['standing']['days'] <= 90);
        $notice30 = array_filter($up, fn($r) => $r['standing']['key'] === 'notice' && $r['standing']['days'] >= 0 && $r['standing']['days'] <= 30 && !$r['renewal_decision']);
        $decisions = ['undecided' => 0, 'renew' => 0, 'renegotiate' => 0, 'terminate' => 0];
        foreach (array_filter($up, fn($r) => ($r['standing']['days'] ?? 999) <= ContractRenewalService::WINDOW_DAYS) as $r) {
            $decisions[$r['renewal_decision'] ?: 'undecided']++;
        }

        // Next 12 months: expirations and notice deadlines of contracts in force, and the value expiring.
        $months = [];
        $m0 = (clone $t)->modify('first day of this month');
        for ($i = 0; $i < 12; $i++) {
            $k = (clone $m0)->modify("+$i months")->format('Y-m');
            $months[$k] = ['expirations' => 0, 'notices' => 0, 'value' => 0.0];
        }
        $end = (clone $m0)->modify('+12 months')->format('Y-m-d');
        [$w, $wp] = $vis();
        foreach ($this->db->fetchAll("SELECT c.expiration_date, c.notice_deadline, c.contract_value, c.currency FROM contracts c
                 WHERE c.status = 'executed' AND ((c.expiration_date >= :a1 AND c.expiration_date < :e1) OR (c.notice_deadline >= :a2 AND c.notice_deadline < :e2)) AND $w",
                 [':a1' => $m0->format('Y-m-d'), ':e1' => $end, ':a2' => $m0->format('Y-m-d'), ':e2' => $end] + $wp) as $r) {
            $em = $r['expiration_date'] ? substr($r['expiration_date'], 0, 7) : null;
            $nm = $r['notice_deadline'] ? substr($r['notice_deadline'], 0, 7) : null;
            if ($em && isset($months[$em])) {
                $months[$em]['expirations']++;
                if ($r['contract_value'] !== null && $r['currency'] === $cur) $months[$em]['value'] += (float)$r['contract_value'];
            }
            if ($nm && isset($months[$nm])) $months[$nm]['notices']++;
        }

        // ---- activity: stage times, executed per month, cycle time ----
        $since = (clone $t)->modify('-12 months')->format('Y-m-d 00:00:00');
        [$w, $wp] = $vis();
        $evs = $this->db->fetchAll("SELECT e.contract_id, e.event, e.detail, e.created_at FROM contract_events e
                 WHERE e.event IN ('created', 'status_changed') AND e.contract_id IN (
                       SELECT DISTINCT contract_id FROM contract_events WHERE created_at >= :s)
                   AND e.contract_id IN (SELECT c.id FROM contracts c WHERE $w)
                 ORDER BY e.contract_id, e.id LIMIT 50000", [':s' => $since] + $wp);
        $stageSum = array_fill_keys(self::STAGES, 0.0);
        $stageN = array_fill_keys(self::STAGES, 0);
        $executed = [];
        for ($i = 11; $i >= 0; $i--) $executed[(clone $m0)->modify("-$i months")->format('Y-m')] = 0;
        $cycles = [];
        $byContract = [];
        foreach ($evs as $e) $byContract[(int)$e['contract_id']][] = $e;
        $now = gmdate('Y-m-d H:i:s');
        foreach ($byContract as $list) {
            $stage = null; $at = null; $createdAt = null;
            foreach ($list as $e) {
                $d = json_decode((string)$e['detail'], true) ?: [];
                if ($e['event'] === 'created') { $stage = 'intake'; $at = $e['created_at']; $createdAt = $e['created_at']; continue; }
                $to = (string)($d['to'] ?? '');
                if ($stage !== null && $at !== null && in_array($stage, self::STAGES, true) && $at >= $since) {
                    $stageSum[$stage] += max(0, strtotime($e['created_at']) - strtotime($at)) / 86400;
                    $stageN[$stage]++;
                }
                if ($to === 'executed') {
                    $mk = substr(ContractService::localTime($e['created_at']), 0, 7);
                    if (isset($executed[$mk])) $executed[$mk]++;
                    if ($createdAt && $e['created_at'] >= $since) $cycles[] = max(0, strtotime($e['created_at']) - strtotime($createdAt)) / 86400;
                }
                $stage = $to; $at = $e['created_at'];
            }
            // Time so far in the stage a contract is still in counts too (that is where bottlenecks show).
            if ($stage !== null && $at !== null && in_array($stage, self::STAGES, true)) {
                $stageSum[$stage] += max(0, strtotime($now) - strtotime($at)) / 86400;
                $stageN[$stage]++;
            }
        }
        $stageDays = [];
        foreach (self::STAGES as $s) $stageDays[$s] = $stageN[$s] ? round($stageSum[$s] / $stageN[$s], 1) : null;

        // ---- value by vendor ----
        [$tw, $twp] = $vis();
        $topVendors = array_map(fn($r) => ['name' => (string)$r['name'], 'value' => (float)$r['v'], 'vendor_id' => $r['vid'] === null ? null : (int)$r['vid']],
            $this->db->fetchAll("SELECT c.vendor_request_id vid, COALESCE(v.vendor_name, c.counterparty_name) name, SUM(c.contract_value) v
                   FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                  WHERE c.status = 'executed' AND c.currency = :c AND c.contract_value IS NOT NULL AND $tw
                  GROUP BY c.vendor_request_id, COALESCE(v.vendor_name, c.counterparty_name) ORDER BY v DESC LIMIT 10", [':c' => $cur] + $twp));

        // ---- playbook deviations: the latest completed AI review of each open or in-force contract ----
        $dev = [];
        $reviewed = 0;
        // Only while AI review is on (the contract page hides reviews otherwise).
        [$lw, $lwp] = $vis();
        $latest = !ContractReviewService::optionOn() ? [] : $this->db->fetchAll("SELECT r.id, r.contract_id FROM contract_ai_reviews r
                 JOIN (SELECT contract_id, MAX(id) mid FROM contract_ai_reviews WHERE status = 'completed' GROUP BY contract_id) x ON x.mid = r.id
                 JOIN contracts c ON c.id = r.contract_id AND c.status NOT IN ('expired', 'terminated')
                 WHERE $lw ORDER BY r.id DESC LIMIT " . self::REVIEW_SAMPLE, $lwp);
        if ($latest) {
            $rs = new ContractReviewService($this->db);
            $titles = array_column($this->db->fetchAll("SELECT clause_key, title FROM contract_playbook"), 'title', 'clause_key');
            foreach ($latest as $l) {
                try { $rv = $rs->get((int)$l['contract_id'], (int)$l['id']); } catch (Throwable $e) { continue; }
                $clauses = $rv['result']['clauses'] ?? null;
                if (!is_array($clauses)) continue;
                $reviewed++;
                foreach ($clauses as $cl) {
                    $st = (string)($cl['status'] ?? '');
                    $key = (string)($cl['key'] ?? '');
                    if (!in_array($st, ['deviates', 'missing'], true) || $key === '') continue;
                    $dev[$key] = $dev[$key] ?? ['title' => (string)($titles[$key] ?? $key), 'deviates' => 0, 'missing' => 0];
                    $dev[$key][$st]++;
                }
            }
            uasort($dev, fn($a, $b) => ($b['deviates'] + $b['missing']) <=> ($a['deviates'] + $a['missing']) ?: strcmp($a['title'], $b['title']));
            $dev = array_slice($dev, 0, 10, true);
        }

        // ---- needs attention ----
        $attention = [];
        foreach ($up as $r) {
            $s = $r['standing'];
            if ($s['key'] === 'notice' && $s['days'] !== null && $s['days'] <= 30 && !$r['renewal_decision']) {
                $attention[] = ['id' => (int)$r['id'], 'title' => $r['title'], 'party' => $r['vendor_name'] ?: $r['counterparty_name'], 'reason' => 'notice', 'date' => $s['date'], 'days' => $s['days']];
            } elseif ($s['key'] === 'expiry' && $s['days'] !== null && $s['days'] <= 30 && $r['renewal_type'] !== 'auto' && !$r['renewal_decision']) {
                $attention[] = ['id' => (int)$r['id'], 'title' => $r['title'], 'party' => $r['vendor_name'] ?: $r['counterparty_name'], 'reason' => 'expiry', 'date' => $s['date'], 'days' => $s['days']];
            }
        }
        [$sw, $swp] = $vis();
        $stale = $this->db->fetchAll("SELECT c.id, c.title, c.status, c.status_changed_at, COALESCE(v.vendor_name, c.counterparty_name) party
                 FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                WHERE c.status IN ('legal_review', 'negotiation', 'approval', 'ready_for_signature') AND c.status_changed_at IS NOT NULL
                  AND c.status_changed_at < :cut AND $sw ORDER BY c.status_changed_at LIMIT 20",
                [':cut' => gmdate('Y-m-d H:i:s', strtotime($now) - 30 * 86400)] + $swp);
        foreach ($stale as $r) {
            $attention[] = ['id' => (int)$r['id'], 'title' => $r['title'], 'party' => $r['party'], 'reason' => 'stalled_' . $r['status'],
                            'date' => substr(ContractService::localTime($r['status_changed_at']), 0, 10),
                            'days' => -(int)floor((strtotime($now) - strtotime($r['status_changed_at'])) / 86400)];
        }
        // ---- insurance: a contract that requires cover whose vendor's certificate is missing, expired or short ----
        $coiSvc = new VendorCoiService($this->db);
        [$iw, $iwp] = $vis();
        foreach ($this->db->fetchAll("SELECT c.id, c.title, c.vendor_request_id vid, COALESCE(v.vendor_name, c.counterparty_name) party
                 FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                WHERE c.status NOT IN ('expired', 'terminated') AND EXISTS (SELECT 1 FROM contract_insurance_requirements r WHERE r.contract_id = c.id)
                  AND $iw ORDER BY c.id DESC LIMIT 200", $iwp) as $r) {
            $coi = $coiSvc->assessed((int)$r['vid']);
            $g = VendorCoiService::blocking($coiSvc->gaps($coiSvc->requirements((int)$r['id']), $coi));
            if (!$g) continue;
            $exp = $coi['expiration_date'] ?? null;
            $attention[] = ['id' => (int)$r['id'], 'title' => $r['title'], 'party' => $r['party'], 'reason' => 'insurance', 'gaps' => count($g),
                            'date' => (string)$exp, 'days' => $exp && $exp < substr($now, 0, 10) ? -(int)floor((strtotime($now) - strtotime($exp)) / 86400) : 0];
        }
        usort($attention, fn($a, $b) => $a['days'] <=> $b['days']);
        $attention = array_slice($attention, 0, 20);

        return [
            'currency' => $cur,
            'kpi' => [
                'active' => $active,
                'in_force' => (int)($inForce['n'] ?? 0),
                'value_in_force' => (float)($inForce['v'] ?? 0),
                'value_other_currencies' => (int)($inForce['other'] ?? 0),
                'awaiting_signature' => $byStatus['ready_for_signature'],
                'renewals_90' => count($in90),
                'notice_30_undecided' => count($notice30),
                'avg_cycle_days' => $cycles ? round(array_sum($cycles) / count($cycles), 1) : null,
                'cycle_sample' => count($cycles),
            ],
            'by_status' => $byStatus,
            'by_type' => $byType,
            'stage_days' => $stageDays,
            'renewal_months' => $months,
            'executed_months' => $executed,
            'top_vendors' => $topVendors,
            'decisions' => $decisions,
            'deviations' => array_values($dev),
            'deviation_keys' => array_keys($dev),
            'reviews_counted' => $reviewed,
            'attention' => $attention,
        ];
    }
}
