<?php
// GripService: Waiver requests from Posture Management members: list, decide, notify, coverage. A trait of GripService:
// methods only; its constants and properties stay on the class.

trait GripServiceWaiverRequests
{
    /**
     * File waiver requests for findings of one posture check. $entities as for
     * addWaivers(). A finding that already has an active waiver or a pending
     * request is skipped. Returns the number filed.
     */
    public function addPostureWaiverRequests(string $checkUuid, array $entities, string $justification, ?string $expires, int $userId): int
    {
        $active  = $this->activeWaivers('posture', $checkUuid)[$checkUuid] ?? [];
        $pending = $this->postureWaiverRequests(['check' => $checkUuid, 'status' => 'pending']);
        $taken = [];
        foreach ($pending as $p) $taken[(string)$p['entity_key']] = true;
        $n = 0;
        foreach ($entities as $en) {
            $key = (string)($en['key'] ?? '');
            if (!preg_match('/^[0-9a-f]{64}$/', $key) || isset($active[$key]) || isset($taken[$key])) continue;
            $label = trim((string)($en['label'] ?? ''));
            $this->db->insert('shadow_saas_posture_waiver_requests', [
                'check_uuid'    => $this->clip($checkUuid, 64),
                'entity_key'    => $key,
                'entity_label'  => $label !== '' ? $this->enc()->encrypt($this->clip($label, 500)) : null,
                'justification' => $justification,
                'expires_at'    => $expires,
                'requested_by'  => $userId ?: null,
                'status'        => 'pending',
            ]);
            $taken[$key] = true;
            $n++;
        }
        return $n;
    }

    /**
     * Waiver requests with requester / decider names and decrypted labels,
     * newest first. Filters: check (uuid), status, requested_by (user id), id.
     */
    public function postureWaiverRequests(array $f = [], int $limit = 500): array
    {
        $where = ['1=1'];
        $params = [];
        if (isset($f['id']))           { $where[] = 'r.id = :id';            $params[':id'] = (int)$f['id']; }
        if (isset($f['check']))        { $where[] = 'r.check_uuid = :c';     $params[':c'] = (string)$f['check']; }
        if (isset($f['status']))       { $where[] = 'r.status = :s';         $params[':s'] = (string)$f['status']; }
        if (isset($f['requested_by'])) { $where[] = 'r.requested_by = :rb';  $params[':rb'] = (int)$f['requested_by']; }
        if (isset($f['waiver_ids'])) {
            $ids = array_values(array_filter(array_map('intval', (array)$f['waiver_ids'])));
            if (!$ids) return [];
            $ph = [];
            foreach ($ids as $i => $wid) { $ph[] = ':w' . $i; $params[':w' . $i] = $wid; }
            $where[] = 'r.waiver_id IN (' . implode(',', $ph) . ')';
        }
        $out = [];
        try {
            $rows = $this->db->fetchAll(
                'SELECT r.*, ru.full_name AS requested_by_name, du.full_name AS decided_by_name
                   FROM shadow_saas_posture_waiver_requests r
                   LEFT JOIN users ru ON ru.id = r.requested_by
                   LEFT JOIN users du ON du.id = r.decided_by
                  WHERE ' . implode(' AND ', $where) . '
                  ORDER BY r.id DESC LIMIT ' . max(1, min(5000, $limit)),
                $params
            );
        } catch (Throwable $e) {
            error_log('Posture waiver requests load failed: ' . $e->getMessage());
            return [];
        }
        foreach ($rows as $r) {
            if (!empty($r['entity_label'])) {
                try { $r['entity_label'] = $this->enc()->decrypt((string)$r['entity_label']); } catch (Throwable $e) { $r['entity_label'] = ''; }
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Number of requests awaiting approval (for the nav badge / overview card). */
    public function pendingPostureWaiverRequestCount(): int
    {
        try {
            return (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM shadow_saas_posture_waiver_requests WHERE status = 'pending'")['n'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Decide one pending request. 'approve' re-validates the requested expiry
     * and that Grip still reports the finding, then creates the waiver (waived_by
     * = the approver) and links it; a finding Grip no longer reports closes the
     * request as 'obsolete'. 'reject' and 'withdraw' just close it.
     * Returns ['ok' => bool, 'status' => new status, 'request' => row, 'error' => key].
     * Authorization (who may approve / withdraw) is the caller's job.
     */
    public function decidePostureWaiverRequest(int $id, string $decision, int $userId, string $note = ''): array
    {
        $req = $this->postureWaiverRequests(['id' => $id, 'status' => 'pending'], 1)[0] ?? null;
        if (!$req) return ['ok' => false, 'error' => 'request_not_found'];
        $note = trim($note) !== '' ? $this->clip(trim($note), 2000) : null;
        $close = function (string $status, ?int $waiverId = null) use ($id, $userId, $note) {
            // Guarded on status so two approvers cannot both act on one request.
            return $this->db->query(
                "UPDATE shadow_saas_posture_waiver_requests
                    SET status = :s, decided_by = :u, decided_at = NOW(), decision_note = :n, waiver_id = :w
                  WHERE id = :id AND status = 'pending'",
                [':s' => $status, ':u' => $userId ?: null, ':n' => $note, ':w' => $waiverId, ':id' => $id]
            )->rowCount() > 0;
        };
        if ($decision === 'reject' || $decision === 'withdraw') {
            $st = $decision === 'reject' ? 'rejected' : 'withdrawn';
            return $close($st) ? ['ok' => true, 'status' => $st, 'request' => $req] : ['ok' => false, 'error' => 'request_not_found'];
        }
        if ($decision !== 'approve') return ['ok' => false, 'error' => 'request_not_found'];

        $in = self::validateWaiverInput((string)$req['justification'], (string)($req['expires_at'] ?? ''));
        if (isset($in['error'])) return ['ok' => false, 'error' => 'request_' . $in['error'], 'request' => $req];
        $live = $this->getAllPostureFindings((string)$req['check_uuid']);
        if ($live === null) return ['ok' => false, 'error' => 'findings_failed', 'request' => $req];
        $current = false;
        foreach ($live as $f) {
            if (self::findingKey($f) === $req['entity_key']) { $current = true; break; }
        }
        if (!$current) {
            return $close('obsolete') ? ['ok' => true, 'status' => 'obsolete', 'request' => $req] : ['ok' => false, 'error' => 'request_not_found'];
        }
        $uuid = (string)$req['check_uuid'];
        $this->addWaivers('posture', $uuid, [['key' => $req['entity_key'], 'label' => (string)$req['entity_label']]], $in['justification'], $in['expires'], $userId);
        $w = $this->activeWaivers('posture', $uuid)[$uuid][$req['entity_key']] ?? null;
        if (!$close('approved', $w ? (int)$w['id'] : null)) return ['ok' => false, 'error' => 'request_not_found'];
        $this->refreshPostureWaiverCoverage($uuid);
        return ['ok' => true, 'status' => 'approved', 'request' => $req];
    }

    /**
     * EmailService for waiver notices, or null when they should not go out:
     * waiver emails switched off (Admin > Email > Shadow SaaS,
     * posture_waiver_email_enabled; default on), email disabled, or unavailable.
     */
    private function waiverMailer(): ?EmailService
    {
        if (getAppConfig('posture_waiver_email_enabled', '1') === '0') return null;
        try {
            require_once __DIR__ . '/../EmailService.php';
            $m = new EmailService($this->db, $this->enc());
            return $m->isEnabled() ? $m : null;
        } catch (Throwable $e) {
            error_log('Posture waiver mailer unavailable: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Split a recipient list (commas, semicolons, spaces or new lines) into
     * lowercase, de-duplicated addresses. Returns ['valid' => [...],
     * 'invalid' => [...]] so the settings form can refuse a bad one by name.
     */
    public static function parseWaiverRecipients(string $raw): array
    {
        $valid = $invalid = [];
        foreach (preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $a) {
            $a = strtolower(trim($a));
            if (filter_var($a, FILTER_VALIDATE_EMAIL)) $valid[$a] = true; else $invalid[] = $a;
        }
        return ['valid' => array_keys($valid), 'invalid' => array_values(array_unique($invalid))];
    }

    /**
     * Email who should act on a new waiver request: the addresses configured
     * in Admin > Email > Shadow SaaS (posture_waiver_email_recipients) when
     * there are any, otherwise every approver who sees all tenants
     * (postureWaiverApprovers). The requester is never emailed about their own
     * request. One email per recipient per submission. Never throws; returns
     * the number sent.
     */
    public function notifyPostureWaiverRequested(array $check, int $count, string $justification, ?string $expires, array $requester): int
    {
        if ($count < 1 || !($mail = $this->waiverMailer())) return 0;
        $plain = [
            'check_id'        => (string)($check['posture_check_id'] ?? ''),
            'tenant_name'     => trim((string)($check['tenant_name'] ?? '') . (!empty($check['integration_type']) ? ' (' . $check['integration_type'] . ')' : '')),
            'requester_name'  => (string)($requester['full_name'] ?? ''),
            'requester_email' => (string)($requester['email'] ?? ''),
            'finding_count'   => (string)$count,
            'expires_at'      => $expires ? date('M j, Y', strtotime($expires)) : 'No expiry',
            'justification'   => $justification,
            'review_url'      => baseUrl('shadow-saas-posture.php?id=' . rawurlencode((string)($check['uuid'] ?? ''))),
        ];
        $configured = self::parseWaiverRecipients((string)getAppConfig('posture_waiver_email_recipients', ''))['valid'];
        $to = $configured ?: array_values(array_map(
            fn($a) => strtolower((string)$a['email']),
            array_filter($this->postureWaiverApprovers(), fn($a) => (int)$a['id'] !== (int)($requester['id'] ?? 0))
        ));
        $self = strtolower((string)($requester['email'] ?? ''));
        $sent = 0;
        foreach (array_unique($to) as $addr) {
            if ($addr === '' || $addr === $self) continue;
            if (!empty($mail->sendPostureWaiverEmail('posture_waiver_requested', $plain, $addr)['success'])) $sent++;
        }
        return $sent;
    }

    /**
     * Email the requester the outcome of their request ($status approved,
     * rejected or obsolete; a withdrawal sends nothing). Never throws; returns
     * the number sent (0 or 1).
     */
    public function notifyPostureWaiverDecided(array $req, string $status, string $decidedBy, ?string $note): int
    {
        if (!in_array($status, ['approved', 'rejected', 'obsolete'], true) || !($mail = $this->waiverMailer())) return 0;
        try {
            $u = $this->db->fetchOne("SELECT email, full_name FROM users WHERE id = :id AND is_active = 1", [':id' => (int)($req['requested_by'] ?? 0)]);
            $check = $this->db->fetchOne("SELECT uuid, posture_check_id, tenant_name, integration_type FROM shadow_saas_grip_posture_checks WHERE uuid = :u", [':u' => (string)$req['check_uuid']]);
        } catch (Throwable $e) {
            return 0;
        }
        if (!$u || !filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL)) return 0;
        $label = ['approved' => 'Approved', 'rejected' => 'Rejected', 'obsolete' => 'Closed'][$status];
        $plain = [
            'check_id'       => (string)($check['posture_check_id'] ?? $req['check_uuid']),
            'tenant_name'    => trim((string)($check['tenant_name'] ?? '') . (!empty($check['integration_type']) ? ' (' . $check['integration_type'] . ')' : '')),
            'requester_name' => (string)$u['full_name'],
            'decision'       => $label,
            'decision_lower' => $status === 'obsolete' ? 'closed because Grip no longer reports the finding' : strtolower($label),
            'decided_by'     => $decidedBy,
            'decision_note'  => (string)($note ?? ''),
            'check_url'      => baseUrl('shadow-saas-posture.php?id=' . rawurlencode((string)$req['check_uuid'])),
        ];
        return !empty($mail->sendPostureWaiverEmail('posture_waiver_decided', $plain, (string)$u['email'])['success']) ? 1 : 0;
    }

    /** Every current finding of a posture check (paged, capped), or null when Grip could not be read. */
    public function getAllPostureFindings(string $uuid): ?array
    {
        $all = [];
        for ($off = 0; $off < self::WAIVER_FINDINGS_CAP; $off += self::PAGE_SIZE) {
            $res = $this->getPostureFindingsPage($uuid, $off, self::PAGE_SIZE);
            if (!$res['success']) return null;
            if (!$res['rows']) break;
            foreach ($res['rows'] as $f) if (is_array($f)) $all[] = $f;
        }
        return $all;
    }

    /**
     * Re-check how many of a posture check's current findings are covered by an
     * active waiver, against Grip's live findings, and store the counts on the
     * check. Without $uuid: every failing check that has (or had) waivers.
     * A check is fully waived when it has waived findings and no unwaived ones.
     * @return int checks updated
     */
    public function refreshPostureWaiverCoverage(?string $uuid = null): int
    {
        if (!$this->isEnabled()) return 0;
        $waivers = $this->activeWaivers('posture', $uuid);
        if ($uuid !== null) {
            $targets = [$uuid];
        } else {
            $targets = array_keys($waivers);
            foreach ($this->db->fetchAll("SELECT uuid FROM shadow_saas_grip_posture_checks WHERE waived_findings IS NOT NULL") as $r) $targets[] = (string)$r['uuid'];
            $targets = array_values(array_unique($targets));
        }
        $n = 0;
        foreach ($targets as $u) {
            $check = $this->db->fetchOne("SELECT uuid, status FROM shadow_saas_grip_posture_checks WHERE uuid = :u", [':u' => $u]);
            if (!$check) continue;
            $mine = $waivers[$u] ?? [];
            if (!$mine) {
                $this->db->update('shadow_saas_grip_posture_checks', ['waived_findings' => null, 'unwaived_findings' => null, 'waivers_checked_at' => date('Y-m-d H:i:s')], 'uuid = :u', [':u' => $u]);
                $n++;
                continue;
            }
            $findings = $this->getAllPostureFindings($u);
            if ($findings === null) continue; // Grip unreachable: keep the last known coverage
            $waived = $unwaived = 0;
            foreach ($findings as $f) {
                if (array_key_exists('isCurrentlyViolating', $f) && $f['isCurrentlyViolating'] === false) continue;
                if (isset($mine[self::findingKey($f)])) $waived++; else $unwaived++;
            }
            $this->db->update('shadow_saas_grip_posture_checks', ['waived_findings' => $waived, 'unwaived_findings' => $unwaived, 'waivers_checked_at' => date('Y-m-d H:i:s')], 'uuid = :u', [':u' => $u]);
            $n++;
        }
        return $n;
    }

    /** FairTPRM's view of a posture check's status: a failing check whose current findings are all waived is 'Waived'. */
    public static function effectivePostureStatus(array $check): string
    {
        $st = (string)($check['status'] ?? '');
        if ($st === 'Fail' && (int)($check['waived_findings'] ?? 0) > 0 && ($check['unwaived_findings'] ?? null) !== null && (int)$check['unwaived_findings'] === 0) {
            return 'Waived';
        }
        return $st;
    }
}
