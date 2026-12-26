<?php
/**
 * ContractTimeline: how a contract got where it is, how long each step took, and who it waits on now.
 *
 * Nothing is stored for it. The steps come from the activity log, the waits from the approvals, signatures, portal links
 * and versions as they are at this moment, so it cannot say something else than those do. It never decides anything.
 * The caller has checked that the user may open the contracts it hands in.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class ContractTimeline
{
    /** Steps still ahead, shown hollow. */
    const AHEAD = ['ready_for_signature', 'executed'];

    public function __construct(private Database $db, private ContractService $svc) {}

    /**
     * The steps in order: status, from, to (null = now), seconds, live. 'imported' = signed before it came here, so
     * the steps before are unknown. 'total' is the time from the start until it was signed or ended, or until now.
     */
    public function history(array $contract, ?int $now = null): array
    {
        $now ??= time();
        $steps = []; $imported = false;
        foreach ($this->db->fetchAll("SELECT event, detail, created_at FROM contract_events WHERE contract_id = :c AND event IN ('created', 'status_changed') ORDER BY id",
                                     [':c' => (int)$contract['id']]) as $ev) {
            $d = json_decode((string)$ev['detail'], true) ?: [];
            $at = self::ts($ev['created_at']);
            if (($d['by'] ?? '') === 'import') { $steps = []; $imported = true; }
            $to = $ev['event'] === 'created' ? 'intake' : (string)($d['to'] ?? '');
            if (!$steps && !$imported && $ev['event'] === 'status_changed') $steps[] = ['status' => (string)($d['from'] ?? 'intake'), 'from' => self::ts($contract['created_at'])];
            if (in_array($to, ContractService::STATUSES, true)) $steps[] = ['status' => $to, 'from' => $at];
        }
        if (!$steps) $steps[] = ['status' => (string)$contract['status'], 'from' => self::ts($contract['created_at'])];
        $n = count($steps); $end = $now;
        for ($i = $n - 1; $i >= 0 && in_array($steps[$i]['status'], ContractService::CLOSED, true); $i--) $end = $steps[$i]['from'];
        $round = 0;
        foreach ($steps as $i => &$s) {
            $s['live'] = $i === $n - 1 && !in_array($s['status'], ContractService::CLOSED, true);
            $s['to'] = $i < $n - 1 ? $steps[$i + 1]['from'] : null;
            // A clock that was set back never gives a negative time
            $s['seconds'] = max(0, ($s['to'] ?? $now) - $s['from']);
            if ($s['status'] === 'negotiation') $s['round'] = ++$round;
        }
        unset($s);
        $closed = in_array($steps[$n - 1]['status'], ContractService::CLOSED, true);
        return ['steps' => $steps, 'imported' => $imported, 'rounds' => $round, 'total' => $imported ? null : max(0, $end - $steps[0]['from']),
                'ahead' => $closed ? [] : array_values(array_diff(self::AHEAD, [$steps[$n - 1]['status']]))];
    }

    /**
     * Who each of these contracts waits on: contract id => list of waits, the longest first. A wait has party (ours or
     * theirs), kind, user_id (0 = nobody in particular), name, since, due (or null) and ref (for its link).
     */
    public function waits(array $contracts): array
    {
        $by = [];
        foreach ($contracts as $k) if (!in_array($k['status'], ContractService::CLOSED, true)) $by[(int)$k['id']] = $k;
        $out = array_fill_keys(array_keys($by), []);
        foreach (array_chunk(array_keys($by), 1000) as $ids) {
            $in = implode(',', $ids);
            foreach ([$this->approvals($in), $this->portal($in), $this->signatures($in), $this->envelopes($in)] as $rows) {
                foreach ($rows as [$cid, $w]) $out[$cid][] = $w;
            }
            foreach ($this->db->fetchAll("SELECT contract_id, MIN(created_at) AS at FROM contract_identity_tasks WHERE contract_id IN ($in) AND status = 'open' GROUP BY contract_id") as $r) {
                $out[(int)$r['contract_id']][] = $this->owner($by[(int)$r['contract_id']], 'replace', $r['at']);
            }
            $newest = array_column($this->db->fetchAll("SELECT v.contract_id, v.source, v.uploaded_at, v.version_no, v.id FROM contract_versions v
                JOIN (SELECT contract_id, MAX(version_no) n FROM contract_versions WHERE contract_id IN ($in) GROUP BY contract_id) m ON m.contract_id = v.contract_id AND m.n = v.version_no"), null, 'contract_id');
            $packs = array_column($this->db->fetchAll("SELECT p.contract_id, p.status, p.version_id, p.closed_at, p.created_at FROM contract_approval_packages p
                JOIN (SELECT contract_id, MAX(id) n FROM contract_approval_packages WHERE contract_id IN ($in) GROUP BY contract_id) m ON m.n = p.id"), null, 'contract_id');
            $agreed = array_column($this->db->fetchAll("SELECT DISTINCT contract_id FROM contract_portal_messages WHERE contract_id IN ($in) AND kind = 'agreed'"), 'contract_id', 'contract_id');
            foreach ($ids as $id) if ($w = $this->ownerWait($by[$id], $newest[$id] ?? null, $packs[$id] ?? null, isset($agreed[$id]), $out[$id])) $out[$id][] = $w;
        }
        $this->nameOwners($out);
        foreach ($out as &$list) usort($list, fn($a, $b) => $a['since'] <=> $b['since']);
        return $out;
    }

    /** What the legal owner has to do next, when nobody else has to act first (or the other party has answered). */
    private function ownerWait(array $k, ?array $v, ?array $p, bool $agreed, array $others): ?array
    {
        if ($agreed && ($a = $this->svc->pendingAgreement($k)) && (int)$a['newer'] === 0) return $this->owner($k, 'agreed', $a['created_at']);
        if ($k['status'] === 'ready_for_signature') return $others ? null : $this->owner($k, 'send', $k['status_changed_at'] ?? $k['created_at']);
        $current = $v && $p && (int)$p['version_id'] === (int)$v['id'];
        if ($current && $p['status'] === 'rejected') return $this->owner($k, 'rejected', $p['closed_at'] ?? $p['created_at']);
        if ($v && $v['source'] === 'counterparty' && !$current) return $this->owner($k, 'reply', $v['uploaded_at']);
        if ($others) return null;
        if ($current && $p['status'] === 'approved') return $this->owner($k, 'lock', $p['closed_at'] ?? $p['created_at']);
        return $this->owner($k, 'next', $k['status_changed_at'] ?? $k['created_at']);
    }

    private function owner(array $k, string $kind, ?string $since): array
    {
        return ['party' => 'ours', 'kind' => $kind, 'user_id' => (int)($k['legal_owner_id'] ?? 0), 'name' => '', 'since' => self::ts($since ?: $k['created_at']), 'due' => null, 'ref' => 0];
    }

    private function nameOwners(array &$out): void
    {
        $ids = [];
        foreach ($out as $l) foreach ($l as $w) if ($w['user_id'] && $w['name'] === '') $ids[$w['user_id']] = true;
        if (!$ids) return;
        $names = [];
        foreach ($this->db->fetchAll('SELECT id, full_name, username FROM users WHERE is_active = 1 AND id IN (' . implode(',', array_map('intval', array_keys($ids))) . ')') as $u) $names[(int)$u['id']] = $u['full_name'] ?: $u['username'];
        // An owner whose account is gone or switched off cannot act: shown as nobody
        foreach ($out as &$l) foreach ($l as &$w) if ($w['user_id'] && $w['name'] === '') { $w['name'] = $names[$w['user_id']] ?? ''; if ($w['name'] === '') $w['user_id'] = 0; }
    }

    /** Approvers whose step it is. A later step waits for the earlier one, not on its people. */
    private function approvals(string $in): array
    {
        $rows = $this->db->fetchAll(
            "SELECT a.contract_id, a.user_id, COALESCE(NULLIF(u.full_name, ''), u.username) AS name, COALESCE(a.notified_at, p.created_at) AS at
               FROM contract_approvals a JOIN contract_approval_packages p ON p.id = a.package_id AND p.status = 'open' JOIN users u ON u.id = a.user_id
              WHERE a.contract_id IN ($in) AND a.status = 'pending'
                AND a.step_no = (SELECT MIN(a2.step_no) FROM contract_approvals a2 WHERE a2.package_id = a.package_id
                                  AND (a2.status = 'pending' OR (a2.status = 'reassigned' AND a2.replaced_by IS NULL)))");
        return array_map(fn($r) => [(int)$r['contract_id'], ['party' => 'ours', 'kind' => 'approve', 'user_id' => (int)$r['user_id'], 'name' => (string)$r['name'],
                                                            'since' => self::ts($r['at']), 'due' => null, 'ref' => 0]], $rows);
    }

    /** A link sent to the other party that is still good and has no answer yet. */
    private function portal(string $in): array
    {
        $rows = $this->db->fetchAll(
            "SELECT l.contract_id, l.recipient_name, l.recipient_email, l.created_at, l.expires_at FROM contract_portal_links l
              WHERE l.contract_id IN ($in) AND l.revoked_at IS NULL AND l.expires_at > UTC_TIMESTAMP() AND l.last_upload_at IS NULL
                AND NOT EXISTS (SELECT 1 FROM contract_portal_messages m WHERE m.link_id = l.id)
                AND NOT EXISTS (SELECT 1 FROM contract_versions v WHERE v.contract_id = l.contract_id AND v.source = 'counterparty' AND v.uploaded_at > l.created_at)");
        return array_map(fn($r) => [(int)$r['contract_id'], ['party' => 'theirs', 'kind' => 'portal', 'user_id' => 0, 'name' => (string)($r['recipient_name'] ?: $r['recipient_email']),
                                                            'since' => self::ts($r['created_at']), 'due' => self::ts($r['expires_at']), 'ref' => 0]], $rows);
    }

    /** Signers whose turn it is, in the signing of FairTPRM itself. */
    private function signatures(string $in): array
    {
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.contract_id, s.user_id, s.party, s.name, COALESCE(s.invited_at, r.created_at) AS at, r.expires_at
               FROM contract_signers s JOIN contract_signature_requests r ON r.id = s.request_id
              WHERE s.contract_id IN ($in) AND r.status = 'out' AND r.expires_at > UTC_TIMESTAMP() AND s.signed_at IS NULL AND s.declined_at IS NULL
                AND (r.signing_order = 'parallel' OR s.sign_order = (SELECT MIN(s2.sign_order) FROM contract_signers s2 WHERE s2.request_id = r.id AND s2.signed_at IS NULL))");
        return array_map(fn($r) => [(int)$r['contract_id'], ['party' => $r['party'] === 'ours' ? 'ours' : 'theirs', 'kind' => 'sign', 'user_id' => (int)$r['user_id'], 'name' => (string)$r['name'],
                                                            'since' => self::ts($r['at']), 'due' => self::ts($r['expires_at']), 'ref' => (int)$r['id']]], $rows);
    }

    /** Signers whose turn it is at DocuSign or Acrobat Sign, as last read from there. */
    private function envelopes(string $in): array
    {
        $rows = array_merge(
            $this->db->fetchAll("SELECT contract_id, signers, sequential, COALESCE(sent_at, created_at) AS at FROM contract_docusign_envelopes WHERE contract_id IN ($in) AND status IN ('sent', 'delivered')"),
            $this->db->fetchAll("SELECT contract_id, signers, sequential, COALESCE(sent_at, created_at) AS at FROM contract_adobesign_agreements WHERE contract_id IN ($in) AND status = 'sent'"));
        $out = []; $enc = null;
        foreach ($rows as $r) {
            $enc ??= new Encryption();
            $plain = $r['signers'] ? $enc->decrypt((string)$r['signers']) : '';
            $open = array_filter(is_string($plain) ? (json_decode($plain, true) ?: []) : [], fn($s) => !in_array((string)($s['status'] ?? ''), ['completed', 'signed', 'approved'], true));
            $turn = $open ? min(array_map(fn($s) => (int)($s['order'] ?? 1), $open)) : 1;
            foreach ($open as $s) {
                if ($r['sequential'] && (int)($s['order'] ?? 1) !== $turn) continue;
                $out[] = [(int)$r['contract_id'], ['party' => ($s['party'] ?? '') === 'ours' ? 'ours' : 'theirs', 'kind' => 'sign_service', 'user_id' => 0, 'name' => (string)($s['name'] ?? ''),
                                                   'since' => self::ts($r['at']), 'due' => null, 'ref' => 0]];
            }
            if (!$open) $out[] = [(int)$r['contract_id'], ['party' => 'ours', 'kind' => 'sign_service', 'user_id' => 0, 'name' => '', 'since' => self::ts($r['at']), 'due' => null, 'ref' => 0]];
        }
        return $out;
    }

    /** Full days and the hours left over, not calendar days: two minutes across midnight are two minutes. */
    public static function duration(int $seconds): string
    {
        if ($seconds < 60) return t('contracts.tl_under_minute');
        if ($seconds < 3600) return t('contracts.tl_minutes', intdiv($seconds, 60));
        if ($seconds < 86400) return t('contracts.tl_hours', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
        return t('contracts.tl_days', intdiv($seconds, 86400), intdiv($seconds % 86400, 3600));
    }

    public static function ts(?string $utc): int
    {
        return $utc ? (int)(new DateTime($utc, new DateTimeZone('UTC')))->format('U') : 0;
    }
}
