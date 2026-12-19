<?php
/**
 * ContractRunbooks: step-by-step checklists that put required language into
 * a contract when the vendor or the contract carries a given risk.
 *
 *   ccpa     the vendor is in scope for CCPA: its role (service provider,
 *            third party, data source, high-risk processing), the CCPA
 *            clauses for that role, the vendor's CCPA questionnaire and a
 *            review of the newest version.
 *   pqc      the vendor handles sensitive data: the quantum-safe encryption
 *            clause and a live check that the vendor's server agrees to a
 *            post-quantum TLS key exchange.
 *   renewal  the contract renews automatically: the no-increase renewal
 *            pricing clause and the notice period on record.
 *
 * A runbook's clauses are the active playbook clauses whose key starts with
 * its prefix (legal can edit their wording, fallback and red line in the
 * playbook). Statuses come from ContractVendorRisk::forContract(); this class
 * only reads, except checkTls(), which records its result in the contract's
 * hash-chained event log.
 */
class ContractRunbooks
{
    public const DEFS = [
        'ccpa'    => ['factor' => 'ccpa', 'prefix' => 'ccpa_'],
        'pqc'     => ['factor' => 'sensitive_pii', 'prefix' => 'pqc_'],
        'renewal' => ['factor' => 'auto_renewal', 'prefix' => 'renewal_'],
    ];
    private const CCPA_TEMPLATE = 'ccpa-vendor-privacy';
    /** Seconds between two TLS checks of one contract. */
    private const CHECK_GAP = 15;
    /** Seconds between two TLS checks by one user (any contract). */
    private const USER_GAP = 5;
    /** TLS checks that may run at once in the whole app. */
    private const PROBE_SLOTS = 3;

    /**
     * The runbooks that apply, each with its steps:
     * ['key', 'clauses' => protections, 'addable' => protections to add,
     *  'steps' => [['key', 'state' => done|todo|wait|na, ...facts]], 'ready' => bool].
     */
    public static function forContract(Database $db, ContractService $svc, array $riskSt, array $contract): array
    {
        $profile = $riskSt['profile'] ?? null;
        $factors = $profile['factors'] ?? [];
        if (!$factors) return [];
        $newestNo = (int)($riskSt['newest']['version_no'] ?? 0);
        $out = [];
        foreach (self::DEFS as $key => $def) {
            if (!isset($factors[$def['factor']])) continue;
            $clauses = array_values(array_filter($riskSt['prot'] ?? [], fn($p) => str_starts_with((string)$p['key'], $def['prefix'])));
            $addable = array_values(array_filter($clauses, function ($p) use ($riskSt) {
                if (!ContractVendorRisk::addable($p)) return false;
                $w = ContractVendorRisk::defaultWording($p, $riskSt['terms'] ?? []);
                return $w !== '' && !ContractReviewService::looksLikeInstruction($w);
            }));
            $steps = [];
            if ($key === 'ccpa') $steps[] = self::ccpaRole($factors);
            $steps[] = self::clauseStep($clauses);
            if ($key === 'ccpa') $steps[] = self::questionnaireStep($db, (int)($profile['vendor_id'] ?? 0));
            if ($key === 'pqc') $steps[] = self::tlsStep($db, (int)$contract['id']);
            if ($key === 'renewal') $steps[] = self::noticeStep($contract);
            $steps[] = self::reviewStep($riskSt, $newestNo);
            $ready = !array_filter($steps, fn($s) => !in_array($s['state'], ['done', 'na'], true));
            $out[] = ['key' => $key, 'clauses' => $clauses, 'addable' => $addable, 'steps' => $steps, 'ready' => $ready];
        }
        return $out;
    }

    /** The vendor's CCPA role(s) from the onboarding answers. */
    private static function ccpaRole(array $factors): array
    {
        // Every in-scope vendor processes personal information for us; the
        // answers add the roles that call for more terms.
        $roles = ['service_provider'];
        if (isset($factors['ccpa_third_party'])) $roles[] = 'third_party';
        if (isset($factors['ccpa_data_source'])) $roles[] = 'data_source';
        if (isset($factors['ccpa_high_risk'])) $roles[] = 'high_risk';
        return ['key' => 'role', 'state' => 'done', 'roles' => $roles];
    }

    private static function clauseStep(array $clauses): array
    {
        if (!$clauses) return ['key' => 'clauses', 'state' => 'na', 'count' => 0, 'open' => 0];
        $open = array_filter($clauses, fn($p) => !in_array($p['status'], ['meets', 'fallback'], true));
        $waiting = array_filter($open, fn($p) => $p['status'] === 'added');
        $state = !$open ? 'done' : (count($waiting) === count($open) ? 'wait' : 'todo');
        return ['key' => 'clauses', 'state' => $state, 'count' => count($clauses), 'open' => count($open), 'waiting' => count($waiting)];
    }

    /** The vendor's latest CCPA questionnaire and its open gaps. */
    private static function questionnaireStep(Database $db, int $vendorId): array
    {
        $s = ['key' => 'questionnaire', 'state' => 'todo', 'assessment_id' => 0, 'status' => '', 'open' => 0, 'high_open' => 0, 'vendor_id' => $vendorId];
        if ($vendorId <= 0) return $s;
        try {
            $a = $db->fetchOne("SELECT a.id, a.status FROM vendor_assessments a JOIN assessment_templates t ON t.id = a.template_id
                                 WHERE a.vendor_request_id = :v AND t.slug = :slug ORDER BY a.id DESC LIMIT 1",
                               [':v' => $vendorId, ':slug' => self::CCPA_TEMPLATE]);
        } catch (Throwable $e) { $a = null; }
        if (!$a) return $s;
        $s['assessment_id'] = (int)$a['id'];
        $s['status'] = (string)$a['status'];
        if ($a['status'] !== 'completed') { $s['state'] = 'wait'; return $s; }
        try {
            $sum = (new VendorAssessmentService())->gapSummary((int)$a['id']);
            $s['open'] = (int)$sum['open'];
            $s['high_open'] = (int)$sum['high_open'];
        } catch (Throwable $e) { /* gaps unavailable */ }
        $s['state'] = $s['open'] > 0 ? 'todo' : 'done';
        return $s;
    }

    /** The latest quantum-safe TLS check recorded for this contract. */
    private static function tlsStep(Database $db, int $contractId): array
    {
        $s = ['key' => 'tls', 'state' => 'todo', 'result' => '', 'host' => '', 'group' => '', 'at' => null];
        $ev = $db->fetchOne("SELECT detail, created_at FROM contract_events WHERE contract_id = :c AND event = 'pqc_checked' ORDER BY id DESC LIMIT 1",
                            [':c' => $contractId]);
        if (!$ev) return $s;
        $d = json_decode((string)$ev['detail'], true) ?: [];
        $s['result'] = in_array($d['result'] ?? '', ['pqc', 'classical', 'refused', 'unreachable'], true) ? $d['result'] : 'unreachable';
        $s['host'] = PqcProbe::cleanHost((string)($d['host'] ?? ''));
        $s['group'] = preg_match('/^[A-Za-z0-9x]{1,24}$/', (string)($d['group'] ?? '')) ? (string)$d['group'] : '';
        $s['at'] = $ev['created_at'];
        $s['state'] = $s['result'] === 'pqc' ? 'done' : 'todo';
        return $s;
    }

    private static function noticeStep(array $contract): array
    {
        $days = $contract['notice_period_days'] ?? null;
        return ['key' => 'notice', 'state' => ($days !== null && $days !== '') ? 'done' : 'todo',
                'type' => (string)($contract['renewal_type'] ?? ''), 'days' => $days === null || $days === '' ? null : (int)$days,
                'deadline' => $contract['notice_deadline'] ?? null];
    }

    private static function reviewStep(array $riskSt, int $newestNo): array
    {
        if (!ContractReviewService::optionOn()) return ['key' => 'review', 'state' => 'na', 'reviewed' => 0, 'newest' => $newestNo];
        $rev = (int)($riskSt['review_version_no'] ?? 0);
        return ['key' => 'review', 'state' => ($riskSt['review'] && $newestNo > 0 && $rev === $newestNo) ? 'done' : 'todo',
                'reviewed' => $rev, 'newest' => $newestNo];
    }

    /** The vendor's own domain (normalized), '' if none. */
    public static function vendorDomain(Database $db, array $contract): string
    {
        if (empty($contract['vendor_request_id'])) return '';
        $v = $db->fetchOne("SELECT vendor_domain FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$contract['vendor_request_id']]);
        $d = function_exists('normalizeVendorDomain') ? (string)normalizeVendorDomain((string)($v['vendor_domain'] ?? '')) : '';
        return PqcProbe::cleanHost($d);
    }

    /**
     * Check whether the vendor's server agrees to a quantum-safe TLS key
     * exchange and record the result. The host is the vendor's domain or one
     * of its subdomains (never any other host); legal side only.
     */
    public static function checkTls(Database $db, ContractService $svc, array $c, int $contractId, string $host): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $domain = self::vendorDomain($db, $contract);
        if ($domain === '') throw new InvalidArgumentException('contracts.rb_err_no_domain');
        $host = trim($host) === '' ? $domain : PqcProbe::cleanHost($host);
        if ($host === '' || ($host !== $domain && !str_ends_with($host, '.' . $domain))) throw new InvalidArgumentException('contracts.rb_err_host');
        // One check at a time per contract, per user, and at most PROBE_SLOTS
        // in the whole app; the gaps are checked while holding the locks.
        $locks = [];
        $take = function (string $name) use ($db, &$locks): bool {
            $ok = (int)($db->fetchOne("SELECT GET_LOCK(:n, 0) AS l", [':n' => $name])['l'] ?? 0) === 1;
            if ($ok) $locks[] = $name;
            return $ok;
        };
        try {
            if (!$take('clm_pqc_c' . $contractId) || !$take('clm_pqc_u' . (int)($c['uid'] ?? 0))) throw new InvalidArgumentException('contracts.rb_err_wait');
            $slot = false;
            for ($i = 0; $i < self::PROBE_SLOTS && !$slot; $i++) $slot = $take('clm_pqc_slot' . $i);
            if (!$slot) throw new InvalidArgumentException('contracts.rb_err_wait');
            $last = $db->fetchOne("SELECT created_at FROM contract_events WHERE contract_id = :c AND event = 'pqc_checked' ORDER BY id DESC LIMIT 1", [':c' => $contractId]);
            if ($last && strtotime($last['created_at'] . ' UTC') > time() - self::CHECK_GAP) throw new InvalidArgumentException('contracts.rb_err_wait');
            $mine = $db->fetchOne("SELECT created_at FROM contract_events WHERE user_id = :u AND event = 'pqc_checked' ORDER BY id DESC LIMIT 1", [':u' => (int)($c['uid'] ?? 0)]);
            if ($mine && strtotime($mine['created_at'] . ' UTC') > time() - self::USER_GAP) throw new InvalidArgumentException('contracts.rb_err_wait');
            $r = PqcProbe::probe($host);
            $svc->logEvent($contractId, $c, 'pqc_checked', ['host' => $host, 'result' => $r['result'], 'group' => $r['group'], 'detail' => $r['detail']]);
            return $r;
        } finally {
            foreach ($locks as $n) $db->fetchOne("SELECT RELEASE_LOCK(:n) AS r", [':n' => $n]);
        }
    }
}
