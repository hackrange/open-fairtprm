<?php
// GripService: Justifications, app detail, per-app user rosters and row helpers. A trait of GripService: methods only;
// its constants and properties stay on the class.

trait GripServiceAppUsers
{
    /**
     * POST /public/actions/justification/send for one user of one app. Never
     * retried on timeout (a retry could message the user twice). Records the
     * request in shadow_saas_grip_justifications either way.
     */
    public function sendJustification(string $gripSaasId, string $userGripId, string $userMail, string $platform, int $sentBy): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Grip integration is not enabled'];
        if (!self::isGripUuid($gripSaasId) || !self::isGripUuid($userGripId)) return ['success' => false, 'error' => 'Invalid Grip id'];
        if (!in_array($platform, self::JUSTIFICATION_PLATFORMS, true)) return ['success' => false, 'error' => 'Unknown platform'];
        $res = $this->request('/public/actions/justification/send', [], 'POST', [
            'userId'                => $userGripId,
            'saasApplicationId'     => $gripSaasId,
            'communicationPlatform' => $platform,
        ], false);
        $reqId = (!empty($res['success']) && is_array($res['data'] ?? null)) ? (string)($res['data']['requestId'] ?? '') : '';
        $ok = !empty($res['success']);
        $err = $ok ? '' : ($res['error'] ?: 'HTTP ' . $res['http_code']);
        $this->db->insert('shadow_saas_grip_justifications', [
            'grip_saas_id' => $gripSaasId,
            'user_grip_id' => $userGripId,
            'user_mail'    => $userMail !== '' ? $this->enc()->encrypt($userMail) : null,
            'platform'     => $platform,
            'request_id'   => $reqId !== '' ? $this->clip($reqId, 64) : null,
            'status'       => $ok ? 'Sent' : 'failed',
            'last_error'   => $ok ? null : $this->clip($err, 500),
            'sent_by'      => $sentBy ?: null,
        ]);
        return ['success' => $ok, 'error' => $err, 'request_id' => $reqId];
    }

    /** Refresh the status of open justification requests (newest first, capped). */
    public function refreshJustificationStatuses(?string $gripSaasId = null, int $cap = 100): int
    {
        if (!$this->isEnabled()) return 0;
        $final = "'" . implode("','", self::JUSTIFICATION_FINAL) . "'";
        $sql = "SELECT id, request_id FROM shadow_saas_grip_justifications
                 WHERE request_id IS NOT NULL AND status NOT IN ({$final}, 'failed')
                   AND created_at > (NOW() - INTERVAL 60 DAY)";
        $params = [];
        if ($gripSaasId !== null) { $sql .= ' AND grip_saas_id = :g'; $params[':g'] = $gripSaasId; }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(500, $cap));
        $n = 0;
        foreach ($this->db->fetchAll($sql, $params) as $j) {
            if (!self::isGripUuid((string)$j['request_id'])) continue;
            $res = $this->request('/public/actions/justification/' . rawurlencode($j['request_id']) . '/status');
            $status = (!empty($res['success']) && is_array($res['data'] ?? null)) ? (string)($res['data']['status'] ?? '') : '';
            if ($status !== '') {
                $this->db->update('shadow_saas_grip_justifications', ['status' => $this->clip($status, 32)], 'id = :id', [':id' => (int)$j['id']]);
                $n++;
            }
        }
        return $n;
    }

    /** Justification requests for one app, PII decrypted, newest first. */
    public function getJustifications(string $gripSaasId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT j.*, u.full_name AS sent_by_name FROM shadow_saas_grip_justifications j
               LEFT JOIN users u ON u.id = j.sent_by
              WHERE j.grip_saas_id = :g ORDER BY j.id DESC",
            [':g' => $gripSaasId]
        );
        foreach ($rows as &$r) {
            if (!empty($r['user_mail'])) {
                try { $r['user_mail'] = $this->enc()->decrypt((string)$r['user_mail']); } catch (Throwable $e) {}
            }
        }
        return $rows;
    }

    public function getAppDetail(string $gripId): ?array
    {
        $gripId = trim($gripId);
        if ($gripId === '') return null;
        try {
            $res = $this->request('/' . rawurlencode($gripId));
            if (!empty($res['success']) && is_array($res['data'] ?? null)) return $res['data'];
        } catch (Throwable $e) {
            error_log('Grip app detail fetch failed for ' . $gripId . ': ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Live fetch of the users for one Grip SaaS app
     * (GET /public/saas/{id}/users). Returns the raw array of {user, saasUser}.
     *
     * A page request that still fails after request()'s built-in retry/backoff is
     * a HARD failure: we throw rather than return a partial/empty roster, so the
     * snapshot sync can preserve the app's existing rows instead of replacing a
     * good roster with a truncated one. Callers that prefer best-effort (the live
     * page) catch the exception.
     */
    public function getUsersForApp(string $gripId): array
    {
        $gripId = trim($gripId);
        if ($gripId === '') return [];
        // Paginate - large apps can have many users. fetchAll() pages until an
        // empty page (Grip can return a short page mid-roster) and throws on a
        // hard failure.
        return $this->fetchAll('/' . rawurlencode($gripId) . '/users', "Grip roster fetch for {$gripId}");
    }

    /**
     * Refresh the per-app user snapshot (shadow_saas_grip_app_users) for one Grip
     * SaaS app - replaces the app's rows wholesale (per-app sets are small).
     * @return int users stored
     */
    /**
     * Roster change signature for an app, derived from cheap fields already present
     * in the /saas list response (no extra API call). When this is unchanged between
     * syncs the per-app roster is treated as unchanged and skipped. We fold in the
     * user counts plus the latest-activity / last-usage timestamps so both
     * membership changes and activity changes invalidate the cache.
     */
    private function rosterSignature(array $gripData): string
    {
        return sha1(implode('|', [
            (int)($gripData['numberOfUsers'] ?? 0),
            (int)($gripData['numberOfOnboardedUsers'] ?? 0),
            (int)($gripData['numberOfOffboardedUsers'] ?? 0),
            (string)($gripData['latestEventTime'] ?? ''),
            (string)($gripData['lastKnownUsage'] ?? ''),
        ]));
    }

    private function syncAppUsers(string $gripId): int
    {
        $gripId = trim($gripId);
        if ($gripId === '') return 0;

        // Fetch FIRST. getUsersForApp() throws on a hard (post-retry) API failure,
        // so a timeout propagates here BEFORE we touch the stored roster - the
        // existing rows are left intact and the caller logs the app as failed.
        $users = $this->getUsersForApp($gripId);

        // Normalise, de-duplicating on the table's PK (grip_saas_id, user_grip_id)
        // so a repeated user can't break a multi-row insert.
        $rows = [];
        foreach ($users as $entry) {
            $row = $this->mapGripAppUser($entry, $gripId);
            // Encrypt PII on the way to the DB. (mapGripAppUser is shared with the
            // live page fetch, which renders plaintext, so we encrypt HERE on the
            // persistence path only - never inside the mapper.)
            if ($row !== null) $rows[(string)$row['user_grip_id']] = $this->encryptRow('shadow_saas_grip_app_users', $row);
        }

        // Replace the app's roster atomically: delete + re-insert inside one
        // transaction so a mid-write error rolls back to the previous roster
        // rather than leaving the app half-populated.
        $this->db->beginTransaction();
        try {
            $this->db->delete('shadow_saas_grip_app_users', 'grip_saas_id = :g', [':g' => $gripId]);
            $count = 0;
            if ($rows) {
                // Bulk insert in chunks - one statement per ~200 rows instead of one
                // per user, so a large roster loads in seconds, not minutes.
                $cols  = array_keys(reset($rows));
                $colSql = '`' . implode('`,`', $cols) . '`';
                foreach (array_chunk(array_values($rows), 200) as $chunk) {
                    $placeholders = [];
                    $bind = [];
                    foreach ($chunk as $i => $row) {
                        $ph = [];
                        foreach ($cols as $c) { $k = ':' . $c . $i; $ph[] = $k; $bind[$k] = $row[$c]; }
                        $placeholders[] = '(' . implode(',', $ph) . ')';
                    }
                    $sql = "INSERT INTO `shadow_saas_grip_app_users` ($colSql) VALUES " . implode(',', $placeholders);
                    $this->db->query($sql, $bind);
                    $count += count($chunk);
                }
            }
            $this->db->commit();
            return $count;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Normalise one Grip {user, saasUser} entry into a shadow_saas_grip_app_users
     * row (same shape whether persisted or rendered live). Returns null if the
     * entry has no user id. Used by both the snapshot sync and the live page fetch.
     */
    private function mapGripAppUser(array $entry, string $gripId): ?array
    {
        $u   = is_array($entry['user'] ?? null) ? $entry['user'] : [];
        $su  = is_array($entry['saasUser'] ?? null) ? $entry['saasUser'] : [];
        $g   = is_array($u['gripData'] ?? null) ? $u['gripData'] : [];
        $act = is_array($g['activity'] ?? null) ? $g['activity'] : [];
        $userGripId = (string)($u['id'] ?? ($su['userId'] ?? ''));
        if ($userGripId === '') return null;
        return [
            'grip_saas_id'        => $gripId,
            'user_grip_id'        => $userGripId,
            'mail'                => $u['mail'] ?? null,
            'full_name'           => $u['fullName'] ?? null,
            'display_name'        => $u['displayName'] ?? null,
            'organizational_unit' => $u['organizationalUnit'] ?? null,
            'manager_email'       => $u['managerEmail'] ?? null,
            'user_type'           => $u['type'] ?? null,
            'authentication_type' => $su['authenticationType'] ?? null,
            'sso'                 => isset($su['SSO']) ? (int)(bool)$su['SSO'] : null,
            'unique_scopes_count' => isset($su['uniqueScopesCount']) ? (int)$su['uniqueScopesCount'] : null,
            'number_of_saas'      => isset($g['numberOfSaas']) ? (int)$g['numberOfSaas'] : null,
            'has_active_mailbox'  => isset($act['hasActiveMailbox']) ? (int)(bool)$act['hasActiveMailbox'] : null,
            'first_event_time'    => $this->parseDate($su['firstEventTime'] ?? ($g['firstEventTime'] ?? null)),
            'latest_event_time'   => $this->parseDate($su['latestEventTime'] ?? ($g['latestEventTime'] ?? null)),
            'last_usage'          => $this->parseDate($su['lastUsage'] ?? ($g['lastUsage'] ?? null)),
            'platforms_activity'  => json_encode($act['platformsActivity'] ?? []),
            // NOTE: raw_payload is intentionally NOT stored on the per-app roster.
            // It was an encrypted copy of the full entry JSON that nothing renders
            // (grip-saas-users.php drops it before display) yet dominated this
            // table's size (~80% of each row). Omitting it shrinks the roster table
            // ~4-5x; the flattened columns above carry everything the UI/API need.
        ];
    }

    /**
     * Fetch a single page of an app's users live from Grip, normalised to the
     * snapshot row shape - so the drill-down can render just the requested page
     * (e.g. 100 of 4862) instead of syncing the whole roster on first view.
     * @return array list of normalised user rows for [offset, offset+limit)
     */
    public function getAppUsersPage(string $gripId, int $offset, int $limit): array
    {
        $gripId = trim($gripId);
        if ($gripId === '' || !$this->isConfigured()) return [];
        $offset = max(0, $offset);
        $limit  = max(1, min($limit, 1000));
        $base   = '/' . rawurlencode($gripId) . '/users';
        $rows   = [];
        $cursor = $offset;
        // Grip caps a page at PAGE_SIZE, so gather the window [offset, offset+limit)
        // in chunks. Bound by the cursor, not the row count: a short page leaves
        // fewer rows than asked for, and topping up would spill past the window.
        $end = $offset + $limit;
        while ($cursor < $end) {
            $chunk = min(self::PAGE_SIZE, $end - $cursor);
            $res = $this->request($base, ['offset' => $cursor, 'limit' => $chunk]);
            if (empty($res['success']) || !is_array($res['data']) || empty($res['data'])) break;
            foreach ($res['data'] as $entry) {
                $row = $this->mapGripAppUser($entry, $gripId);
                if ($row !== null) $rows[] = $row;
            }
            // Advance by what we ASKED for: Grip can return a short page mid-list,
            // so neither the row count nor a short page marks the end.
            $cursor += $chunk;
        }
        return $rows;
    }

    /**
     * Public, on-demand refresh of one app's user snapshot. Used by the
     * grip-saas-users.php drill-down to lazily populate
     * shadow_saas_grip_app_users the first time a (non-breached) app's user
     * count is opened, since the breach projection only snapshots breached apps.
     * No-op unless Grip is configured. @return int users stored
     */
    public function refreshAppUsers(string $gripId): int
    {
        if (!$this->isConfigured()) return 0;
        return $this->syncAppUsers($gripId);
    }

    // ------------------------------------------------------------------
    // Tiny helpers
    // ------------------------------------------------------------------

    /** Trim a string to a max length (multibyte-safe). */
    /**
     * On-demand roster fetch for apps Grip first saw in the last $days days that
     * have users but no cached roster yet (the "New" tab's Refresh button, so
     * patient zero is available before the next scheduled sync). Capped and
     * throttled. @return int rosters fetched
     */
    public function refreshRecentRosters(int $days, int $cap = 200): int
    {
        if (!$this->isEnabled()) return 0;
        $days = max(1, min($days, 365));
        // first_event_time is stored in the app time zone (parseDate), so the
        // cutoff is computed in PHP rather than with the database's NOW().
        $rows = $this->db->fetchAll(
            "SELECT a.grip_id FROM shadow_saas_grip_apps a
              WHERE a.first_event_time >= :cutoff
                AND a.number_of_users > 0
                AND NOT EXISTS (SELECT 1 FROM shadow_saas_grip_app_users u WHERE u.grip_saas_id = a.grip_id)
              ORDER BY a.first_event_time DESC
              LIMIT " . max(1, min($cap, 500)),
            [':cutoff' => date('Y-m-d H:i:s', time() - $days * 86400)]
        );
        $n = 0;
        foreach ($rows as $r) {
            try {
                $this->syncAppUsers((string)$r['grip_id']);
                $n++;
            } catch (Throwable $e) {
                error_log('Grip recent roster fetch failed for ' . $r['grip_id'] . ': ' . $e->getMessage());
            }
            if (self::ROSTER_THROTTLE_MS > 0) usleep(self::ROSTER_THROTTLE_MS * 1000);
        }
        return $n;
    }

    private function clip(string $s, int $max): string
    {
        return (mb_strlen($s) > $max) ? mb_substr($s, 0, $max) : $s;
    }

    private function upsert(string $table, array $row, string $key): void
    {
        $existing = $this->db->fetchOne("SELECT {$key} FROM {$table} WHERE {$key} = :k LIMIT 1", [':k' => $row[$key]]);
        if ($existing) {
            $this->db->update($table, $row, "{$key} = :k", [':k' => $row[$key]]);
        } else {
            $this->db->insert($table, $row);
        }
    }

    private function parseDate($val): ?string
    {
        if (empty($val) || !is_string($val)) return null;
        $ts = strtotime($val);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }
}
