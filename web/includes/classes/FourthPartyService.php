<?php
/**
 * Outside services (fourth parties) of vendors seen in public DNS: the weekly check, the list, and what people decide.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A finding is a hint. It changes no score and becomes a subprocessor only when a person adds it; then the company that
 * is already on record is used (SubprocessorMatcher), and a new one is made only when there is none.
 */
class FourthPartyService
{
    const DAYS = 7;            // between two checks of a vendor
    const MAX_IDS = 500;       // findings changed at once
    const FIRST_DAYS = 14;     // the first round over all vendors is reviewed as one piece of work

    // To-do items: one for a vendor, one for all that the first round found. Kept out of the vendor's cases.
    const ITEM_VENDOR = 'fourth_party_vendor';
    const ITEM_FIRST = 'fourth_party_first_round';

    private Database $db;
    /** @var callable|null */
    private $resolve;
    private static ?array $waiting = null;

    public function __construct(?Database $db = null, ?callable $resolve = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->resolve = $resolve;
    }

    /** Vendors whose check is due, never checked first. One without answers is tried again the next day. */
    public function due(int $limit = 5000): array
    {
        return array_map('intval', array_column($this->db->fetchAll(
            "SELECT v.id FROM vendor_onboarding_requests v LEFT JOIN vendor_fourth_party_checks c ON c.vendor_onboarding_id = v.id
              WHERE v.status NOT IN ('inactive', 'draft', 'rejected') AND COALESCE(v.vendor_domain, '') <> ''
                AND (c.checked_at IS NULL OR c.checked_at < UTC_TIMESTAMP() - INTERVAL " . (self::DAYS * 24 - 2) . " HOUR
                     OR (c.complete = 0 AND c.checked_at < UTC_TIMESTAMP() - INTERVAL 20 HOUR))
              ORDER BY c.checked_at IS NOT NULL, c.checked_at, v.id LIMIT " . max(1, $limit)
        ), 'id'));
    }

    /** Check vendors until $seconds are over. Returns ['vendors', 'found', 'failed', 'left']. */
    public function run(int $seconds = 1500): array
    {
        $end = time() + $seconds;
        $ids = $this->due();
        $st = ['vendors' => 0, 'found' => 0, 'failed' => 0, 'left' => 0];
        foreach ($ids as $i => $id) {
            if (time() >= $end) { $st['left'] = count($ids) - $i; break; }
            try {
                $r = $this->check($id);
            } catch (Throwable $e) {
                // For example a vendor that was deleted meanwhile. The others still get their check.
                error_log('Fourth party check of vendor ' . $id . ': ' . $e->getMessage());
                $r = ['found' => 0, 'complete' => false];
            }
            if ($r === null) continue;
            $st['vendors']++;
            $st['found'] += $r['found'];
            if (!$r['complete']) $st['failed']++;
        }
        return $st;
    }

    /** Check one vendor and store what its DNS shows. */
    public function check(int $vendorId): ?array
    {
        $v = $this->db->fetchOne('SELECT id, vendor_domain, vendor_sisterdomains FROM vendor_onboarding_requests WHERE id = :i', [':i' => $vendorId]);
        if (!$v) return null;
        $hosts = array_column($this->db->fetchAll(
            "SELECT subdomain FROM vendor_subdomain_scores WHERE vendor_onboarding_id = :i
                AND SUBSTRING_INDEX(subdomain, '.', 1) IN ('" . implode("','", FourthPartyCatalog::LABELS) . "')
              ORDER BY CHAR_LENGTH(subdomain), subdomain LIMIT 500", [':i' => $vendorId]), 'subdomain');
        $domains = self::domains($v);
        $det = new FourthPartyDetector($this->resolve);
        $found = $det->detect($domains, $hosts);
        $before = $this->undecided($vendorId);
        $this->db->beginTransaction();
        try {
            $was = $this->db->fetchOne('SELECT first_checked_at t, rules, known_domains d FROM vendor_fourth_party_checks WHERE vendor_onboarding_id = :v', [':v' => $vendorId]);
            $same = $was && $was['t'] !== null && $was['rules'] === FourthPartyCatalog::version();
            $known = $same ? (json_decode((string)$was['d'], true) ?: []) : [];
            $late = !($was && $was['t'] !== null) && $this->afterFirstRound();
            $old = array_column($this->db->fetchAll('SELECT service_key, confidence, evidence FROM vendor_fourth_party_signals WHERE vendor_onboarding_id = :v AND is_current = 1', [':v' => $vendorId]), null, 'service_key');
            // A check with unanswered questions may not say that something is gone, except what was not seen for four weeks.
            $this->db->query('UPDATE vendor_fourth_party_signals SET is_current = 0 WHERE vendor_onboarding_id = :v'
                . ($det->failures ? ' AND last_seen_at < UTC_TIMESTAMP() - INTERVAL 28 DAY' : ''), [':v' => $vendorId]);
            foreach ($found as $key => $f) {
                $f['evidence'] = array_map(fn($e) => $e + ['seen' => gmdate('Y-m-d')], $f['evidence']);
                $news = $late || self::seenAt($f['evidence'], $known);
                if ($det->failures && isset($old[$key])) $f = self::keep($f, $old[$key], $det, $domains);
                $this->db->query(
                    'INSERT INTO vendor_fourth_party_signals (vendor_onboarding_id, service_key, confidence, evidence, first_seen_at, last_seen_at, is_current, is_news)
                     VALUES (:v, :k, :c, :e, UTC_TIMESTAMP(), UTC_TIMESTAMP(), 1, :n)
                     ON DUPLICATE KEY UPDATE confidence = VALUES(confidence), evidence = VALUES(evidence), last_seen_at = VALUES(last_seen_at), is_current = 1',
                    [':v' => $vendorId, ':k' => $key, ':c' => $f['confidence'], ':e' => json_encode($f['evidence'], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES), ':n' => (int)$news]
                );
            }
            $this->db->query(
                'INSERT INTO vendor_fourth_party_checks (vendor_onboarding_id, checked_at, first_checked_at, rules, known_domains, complete, lookups, failures, found)
                 VALUES (:v, UTC_TIMESTAMP(), IF(:ok = 1, UTC_TIMESTAMP(), NULL), :r, :d, :ok2, :l, :f, :n)
                 ON DUPLICATE KEY UPDATE checked_at = VALUES(checked_at), first_checked_at = COALESCE(first_checked_at, VALUES(first_checked_at)),
                     rules = IF(VALUES(complete) = 1, VALUES(rules), rules),
                     known_domains = IF(VALUES(complete) = 1, VALUES(known_domains), known_domains), complete = VALUES(complete),
                     lookups = VALUES(lookups), failures = VALUES(failures), found = VALUES(found)',
                [':v' => $vendorId, ':ok' => (int)$det->complete, ':r' => FourthPartyCatalog::version(),
                    ':d' => json_encode(array_values(array_unique(array_merge($known, $det->clean)))), ':ok2' => (int)$det->complete, ':l' => $det->lookups, ':f' => $det->failures, ':n' => count($found)]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->reopenItems($vendorId, array_diff_key($this->undecided($vendorId), $before));
        return ['found' => count($found), 'lookups' => $det->lookups, 'failures' => $det->failures, 'complete' => $det->complete];
    }

    /** A vendor that came after the first round over all vendors: everything it uses is news. */
    private function afterFirstRound(): bool
    {
        return (bool)$this->db->fetchOne('SELECT vendor_onboarding_id FROM vendor_fourth_party_checks WHERE first_checked_at < UTC_TIMESTAMP() - INTERVAL ' . self::FIRST_DAYS . ' DAY LIMIT 1');
    }

    /** Is one of the records at a domain that an earlier check with the same rules saw in full? Only then it is news. */
    private static function seenAt(array $evidence, array $domains): bool
    {
        foreach ($evidence as $e) foreach ($domains as $d) if ($e['host'] === $d || str_ends_with($e['host'], '.' . $d)) return true;
        return false;
    }

    /** Records of the last four weeks whose question had no answer this time stay beside what was seen now. */
    private static function keep(array $now, array $before, FourthPartyDetector $det, array $domains): array
    {
        $type = ['mx' => 'MX', 'ns' => 'NS', 'cname' => 'CNAME', 'dkim' => 'CNAME', 'txt' => 'TXT', 'spf' => 'TXT', 'dmarc' => 'TXT'];
        $domains = array_map([FourthPartyDetector::class, 'hostname'], $domains);
        $kept = 0;
        foreach (json_decode((string)$before['evidence'], true) ?: [] as $e) {
            if (isset($det->answered[($type[$e['kind']] ?? '') . ' ' . $e['host']]) || !self::seenAt([$e], $domains)) continue;
            if (($e['seen'] ?? '') < gmdate('Y-m-d', time() - 28 * 86400)) continue;
            $now['evidence'][] = $e;
            $kept++;
        }
        $rank = ['low' => 0, 'medium' => 1, 'high' => 2];
        if ($kept && ($rank[$before['confidence']] ?? 0) > $rank[$now['confidence']]) $now['confidence'] = $before['confidence'];
        $now['evidence'] = array_slice($now['evidence'], 0, FourthPartyDetector::MAX_EVIDENCE + 2);
        return $now;
    }

    /** High-confidence findings of a vendor nobody decided about: [service key => ['service', 'news']]. */
    private function undecided(int $vendorId): array
    {
        $out = [];
        foreach ($this->findings($vendorId) as $f) {
            if ($f['state'] === 'open' && $f['confidence'] === 'high') $out[$f['key']] = ['service' => $f['service'], 'news' => $f['news'], 'tier' => $f['tier']];
        }
        return $out;
    }

    /** Closed to-do items open again when they get more to review; their notes and assignee stay. */
    private function reopenItems(int $vendorId, array $added): void
    {
        $added = array_filter($added, fn($a) => $a['tier'] === '1');
        foreach ([[self::ITEM_VENDOR, $vendorId, true], [self::ITEM_FIRST, 1, false]] as [$type, $id, $news]) {
            $names = array_column(array_filter($added, fn($a) => $a['news'] === $news), 'service');
            if (!$names) continue;
            $r = $this->db->fetchOne("SELECT COUNT(*) n, SUM(status <> 'closed') o FROM cyber_todo_activities
                WHERE todo_type = 'fourth_party' AND reference_type = :t AND reference_id = :i", [':t' => $type, ':i' => $id]);
            if (!(int)($r['n'] ?? 0) || (int)$r['o']) continue;
            $this->db->query("INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, description, status, created_by)
                VALUES ('fourth_party', :t, :i, 'note', :d, 'open', 0)", [':t' => $type, ':i' => $id, ':d' => 'More to review: ' . implode(', ', array_slice($names, 0, 20))]);
        }
    }

    /** The vendor's own domains: the main one and its sister domains. */
    private static function domains(array $v): array
    {
        $all = array_merge([(string)$v['vendor_domain']], preg_split('/[\s,;"\[\]]+/', (string)$v['vendor_sisterdomains']) ?: []);
        return array_slice(array_values(array_filter($all, fn($d) => FourthPartyDetector::hostname($d) !== '')), 0, 10);
    }

    /**
     * Current findings with what is on record for them. $vendorId 0 = every vendor that is not inactive.
     * state: open (nobody decided), listed (the vendor's subprocessors have the company), dismissed.
     */
    public function findings(int $vendorId = 0): array
    {
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.vendor_onboarding_id, s.service_key, s.confidence, s.evidence, s.is_news, s.first_seen_at, s.last_seen_at, s.dismissed_at,
                    v.vendor_name, v.vendor_domain, v.vendor_tier
               FROM vendor_fourth_party_signals s JOIN vendor_onboarding_requests v ON v.id = s.vendor_onboarding_id
              WHERE s.is_current = 1 AND " . ($vendorId ? 'v.id = :v' : "v.status NOT IN ('inactive', 'draft', 'rejected')") . ' ORDER BY v.vendor_name, v.id',
            $vendorId ? [':v' => $vendorId] : []
        );
        if (!$rows) return [];
        $match = SubprocessorMatcher::load($this->db);
        $has = $this->linked($vendorId);
        $known = []; $out = [];
        foreach ($rows as $r) {
            $svc = FourthPartyCatalog::SERVICES[$r['service_key']] ?? null;
            if (!$svc) continue; // a service that is no longer in the catalog
            $ids = $known[$r['service_key']] ??= $match->forService($r['service_key']);
            $vid = (int)$r['vendor_onboarding_id'];
            $on = 0;
            foreach ($ids as $i) if (isset($has[$vid][$i])) { $on = $i; break; }
            $out[] = [
                'id' => (int)$r['id'], 'vendor_id' => $vid, 'vendor_name' => (string)$r['vendor_name'], 'vendor_domain' => (string)$r['vendor_domain'], 'tier' => (string)$r['vendor_tier'], 'news' => (bool)$r['is_news'],
                'key' => (string)$r['service_key'], 'service' => $svc[0], 'service_domain' => $svc[1], 'category' => $svc[2],
                'confidence' => (string)$r['confidence'], 'evidence' => json_decode((string)$r['evidence'], true) ?: [],
                'first_seen_at' => (string)$r['first_seen_at'], 'last_seen_at' => (string)$r['last_seen_at'],
                'state' => $on ? 'listed' : ($r['dismissed_at'] !== null ? 'dismissed' : 'open'),
                'company' => $on || $ids ? $match->name($on ?: $ids[0]) : '',
            ];
        }
        return $out;
    }

    /** Subprocessors on record: [vendor id => [subprocessor id => true]]. */
    private function linked(int $vendorId = 0): array
    {
        $has = [];
        $rows = $this->db->fetchAll('SELECT vendor_onboarding_id v, subprocessor_id s FROM vendor_subprocessor_mappings' . ($vendorId ? ' WHERE vendor_onboarding_id = :v' : ''),
            $vendorId ? [':v' => $vendorId] : []);
        foreach ($rows as $m) $has[(int)$m['v']][(int)$m['s']] = true;
        return $has;
    }

    /**
     * Vendors with high-confidence findings nobody decided about, for the to-do list and the sidebar; gathered once per
     * request: [vendor id => ['name', 'tier', 'old' => count, 'new' => [service, ...]]].
     */
    public function waiting(): array
    {
        if (self::$waiting !== null) return self::$waiting;
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.vendor_onboarding_id v, s.service_key, v.vendor_name, v.vendor_tier, s.is_news
               FROM vendor_fourth_party_signals s JOIN vendor_onboarding_requests v ON v.id = s.vendor_onboarding_id
              WHERE s.is_current = 1 AND s.dismissed_at IS NULL AND s.confidence = 'high' AND v.status NOT IN ('inactive', 'draft', 'rejected')
              ORDER BY s.id"
        );
        $out = [];
        $match = $rows ? SubprocessorMatcher::load($this->db) : null;
        $has = $rows ? $this->linked() : [];
        $known = [];
        foreach ($rows as $r) {
            $svc = FourthPartyCatalog::SERVICES[$r['service_key']] ?? null;
            if (!$svc) continue;
            $v = (int)$r['v'];
            foreach ($known[$r['service_key']] ??= $match->forService($r['service_key']) as $i) if (isset($has[$v][$i])) continue 2;
            $out[$v] ??= ['name' => (string)$r['vendor_name'], 'tier' => (string)$r['vendor_tier'], 'old' => 0, 'new' => []];
            if (!$r['is_news']) { $out[$v]['old']++; continue; }
            $out[$v]['new'][] = $svc[0];
        }
        return self::$waiting = $out;
    }

    /** Add findings to their vendors' subprocessors. Returns ['added', 'already', 'companies' (new ones)]. */
    public function addToSubprocessors(array $ids, int $userId): array
    {
        $rows = $this->pick($ids);
        $st = ['added' => 0, 'already' => 0, 'companies' => 0];
        if (!$rows) return $st;
        return SubprocessorMatcher::alone($this->db, function () use ($rows, $userId, $st) {
            $this->db->beginTransaction();
            try {
                $match = SubprocessorMatcher::load($this->db);
                foreach ($rows as $r) {
                    $vid = (int)$r['vendor_onboarding_id'];
                    $svc = FourthPartyCatalog::SERVICES[$r['service_key']];
                    $cands = $match->forService($r['service_key']);
                    $on = $cands ? $this->db->fetchOne('SELECT id FROM vendor_subprocessor_mappings WHERE vendor_onboarding_id = ? AND subprocessor_id IN ('
                        . implode(',', array_fill(0, count($cands), '?')) . ') LIMIT 1', array_merge([$vid], $cands)) : null;
                    if ($on) { $st['already']++; continue; }
                    $sid = $cands[0] ?? 0;
                    if (!$sid) {
                        // The same written name with another domain: that row keeps its domain, no second one is made.
                        $sid = (int)($this->db->fetchOne('SELECT id FROM vendor_subprocessors WHERE subprocessor_name = :n', [':n' => $svc[0]])['id'] ?? 0);
                        if ($sid && $this->db->fetchOne('SELECT id FROM vendor_subprocessor_mappings WHERE vendor_onboarding_id = :v AND subprocessor_id = :s', [':v' => $vid, ':s' => $sid])) { $st['already']++; continue; }
                    }
                    if (!$sid) {
                        $sid = (int)$this->db->insert('vendor_subprocessors', ['subprocessor_name' => $svc[0], 'subprocessor_domain' => $svc[1], 'created_by' => $userId]);
                        $match->remember($sid, $svc[0], $svc[1]);
                        $st['companies']++;
                    }
                    $map = (int)$this->db->insert('vendor_subprocessor_mappings', ['vendor_onboarding_id' => $vid, 'subprocessor_id' => $sid,
                        'service_description' => t('fourth-party-risk.fp_service_note', $svc[0]), 'added_by' => $userId]);
                    $this->db->query('UPDATE vendor_fourth_party_signals SET dismissed_at = NULL, dismissed_by = NULL WHERE id = :i', [':i' => (int)$r['id']]);
                    Auth::recordEvent($userId, 'subprocessor_add', 'vendor_subprocessor_mappings', $map,
                        ['new' => ['vendor_id' => $vid, 'subprocessor_id' => $sid, 'subprocessor_name' => $match->name($sid) ?: $svc[0], 'source' => 'dns', 'service' => $svc[0]]]);
                    $st['added']++;
                }
                $this->db->commit();
            } catch (Throwable $e) {
                $this->db->rollback();
                throw $e;
            }
            return $st;
        });
    }

    /** Set findings aside, or take them back. A dismissed one stays dismissed when it is seen again. */
    public function dismiss(array $ids, int $userId, bool $on = true): int
    {
        $n = 0;
        foreach ($this->pick($ids) as $r) {
            if (($r['dismissed_at'] !== null) === $on) continue;
            $this->db->query($on ? 'UPDATE vendor_fourth_party_signals SET dismissed_at = UTC_TIMESTAMP(), dismissed_by = :u WHERE id = :i'
                : 'UPDATE vendor_fourth_party_signals SET dismissed_at = NULL, dismissed_by = NULL WHERE id = :i', $on ? [':u' => $userId, ':i' => (int)$r['id']] : [':i' => (int)$r['id']]);
            Auth::recordEvent($userId, $on ? 'fourth_party_dismiss' : 'fourth_party_restore', 'vendor_fourth_party_signals', (int)$r['id'],
                ['new' => ['vendor_id' => (int)$r['vendor_onboarding_id'], 'service' => FourthPartyCatalog::SERVICES[$r['service_key']][0]]]);
            $n++;
        }
        return $n;
    }

    /** Existing current findings for ids from a request. */
    private function pick(array $ids): array
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map(fn($i) => is_scalar($i) ? (int)$i : 0, $ids), fn($i) => $i > 0))), 0, self::MAX_IDS);
        if (!$ids) return [];
        $rows = $this->db->fetchAll('SELECT id, vendor_onboarding_id, service_key, dismissed_at FROM vendor_fourth_party_signals WHERE is_current = 1 AND id IN ('
            . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id', $ids);
        return array_values(array_filter($rows, fn($r) => isset(FourthPartyCatalog::SERVICES[$r['service_key']])));
    }

    /** ['enabled' => bool, 'checked' => vendors checked, 'last' => UTC time or null] for the page. */
    public function status(): array
    {
        $r = $this->db->fetchOne('SELECT COUNT(*) n, MAX(checked_at) t FROM vendor_fourth_party_checks');
        return ['enabled' => getAppConfig('cron_fourth_party_dns_enabled', '0') === '1', 'checked' => (int)($r['n'] ?? 0), 'last' => $r['t'] ?? null];
    }
}
