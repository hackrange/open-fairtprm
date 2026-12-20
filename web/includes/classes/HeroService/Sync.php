<?php
// HeroService: The full sync run, issue aggregation by domain and the sync log. A trait of HeroService: methods only;
// its constants and properties stay on the class.

trait HeroServiceSync
{

    // ------------------------------------------------------------------
    // Sync
    // ------------------------------------------------------------------

    /**
     * Full hydration: pull issues + vendors (+ per-vendor users), upsert the
     * shadow_saas_hero_* mirror tables, and project vendors into shadow_saas.
     */
    public function syncAll(string $triggerSource = 'cron', ?int $userId = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'HERO is not configured'];
        }

        $logId = $this->openSyncLog($triggerSource, $userId);
        $vendorsCount = $usersCount = $issuesCount = $shadowUpserts = 0;
        try {
            $nowRow   = $this->db->fetchOne('SELECT NOW() AS now');
            $runStart = $nowRow['now'] ?? date('Y-m-d H:i:s');

            // Issues first — they drive the derived per-vendor risk score.
            $issues = $this->fetchAllCursor('/v1/issues');
            $issuesCount = $this->upsertIssues($issues);
            $issueAgg = $this->aggregateIssuesByDomain($issues);

            // Vendors → mirror + project (with derived score) into shadow_saas.
            $vendors = $this->fetchAllCursor('/v1/vendors');
            $vendorsCount = $this->upsertVendors($vendors, $issueAgg);
            $shadowResult = $this->projectVendorsToShadowSaas($vendors, $issueAgg, $userId);
            $shadowUpserts  = (int)($shadowResult['upserts'] ?? 0);
            $seenHeroIds    = $shadowResult['hero_ids'] ?? [];

            // Per-vendor users (HERO has no global users list). Best-effort; a
            // single vendor's failure must not abort the whole run.
            $usersSeen = false;
            $vIdx = 0;
            foreach ($vendors as $v) {
                // Cooperative cancellation: an admin can abort a running sync from
                // the Last Sync card, which flips this run's status to 'aborting'.
                if ((++$vIdx % 5) === 0 && $this->isCancelled($logId)) {
                    $this->closeSyncLog($logId, 'aborted', $vendorsCount, $usersCount, $issuesCount, $shadowUpserts, 'Aborted by admin.');
                    return ['success' => false, 'error' => 'aborted', 'log_id' => $logId, 'aborted' => true];
                }
                $cdomain = (string)($v['vendor']['canonical_domain'] ?? '');
                if ($cdomain === '') continue;
                // Gentle proactive throttle so 671 sequential user calls don't trip
                // HERO's rate limiter (429); request() also backs off on a 429.
                usleep($this->throttleUsec);
                try {
                    // Sample the FIRST PAGE of the vendor's users to pick the
                    // primary contact (highest email_count) and an observed-user
                    // count. Paging every vendor's full user list across 671
                    // vendors is far too slow for the scheduled job (some vendors
                    // have thousands of users); first-page is exact for the vast
                    // majority and a good representative for the rest.
                    $vu = $this->fetchUsersPage('/v1/vendors/' . rawurlencode($cdomain) . '/users');
                    // Number of users observed interacting with the vendor — the
                    // closest HERO analog to Grip's numberOfUsers. Always refreshed.
                    $this->applyVendorUserCount($cdomain, count($vu));
                    $top = $this->pickTopContact($vu);
                    if ($top !== null) {
                        $usersSeen = true;
                        $usersCount += $this->upsertUsers($cdomain, [$top]);
                        $this->applyRelationshipManager($cdomain, [$top]);
                    }
                } catch (Throwable $e) {
                    error_log("HERO users fetch failed for {$cdomain}: " . $e->getMessage());
                }
            }

            // Tombstone cleanup (scoped to this provider). Guarded by a non-empty
            // fetch so a partial/failed pull can't wipe the mirror.
            if (!empty($vendors)) {
                $this->db->delete('shadow_saas_hero_vendors', 'last_synced_at < :ts', [':ts' => $runStart]);
            }
            if ($usersSeen) {
                $this->db->delete('shadow_saas_hero_users', 'last_synced_at < :ts', [':ts' => $runStart]);
            }
            if (!empty($issues)) {
                $this->db->delete('shadow_saas_hero_issues', 'last_synced_at < :ts', [':ts' => $runStart]);
            }

            // shadow_saas tombstone: drop only pending hero-projected rows whose
            // hero_id wasn't seen this run; onboarded/dismissed rows survive.
            if (!empty($vendors) && !empty($seenHeroIds)) {
                $placeholders = [];
                $params = [];
                foreach ($seenHeroIds as $i => $hid) {
                    $k = ':hid' . $i;
                    $placeholders[] = $k;
                    $params[$k] = $hid;
                }
                $this->db->delete(
                    'shadow_saas',
                    "source = 'hero' AND status = 'pending' AND hero_id IS NOT NULL AND hero_id NOT IN (" . implode(',', $placeholders) . ')',
                    $params
                );
            }

            $this->closeSyncLog($logId, 'success', $vendorsCount, $usersCount, $issuesCount, $shadowUpserts, null);
            return [
                'success'              => true,
                'apps_fetched'         => $vendorsCount,   // generic keys for the shared driver/UI
                'users_fetched'        => $usersCount,
                'alerts_fetched'       => $issuesCount,
                'shadow_saas_upserted' => $shadowUpserts,
                'log_id'               => $logId,
            ];
        } catch (Throwable $e) {
            $this->closeSyncLog($logId, 'error', $vendorsCount, $usersCount, $issuesCount, $shadowUpserts, $e->getMessage());
            error_log('HeroService::syncAll error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage(), 'log_id' => $logId];
        }
    }

    /** Build domain -> ['count'=>open issue count, 'worst'=>severity string]. */
    private function aggregateIssuesByDomain(array $issues): array
    {
        $agg = [];
        foreach ($issues as $a) {
            if (($a['status'] ?? '') !== 'open') continue;
            $domain = self::extractDomain($a['vendor']['domain'] ?? '');
            if ($domain === '') continue;
            $sev = strtolower((string)($a['severity'] ?? ''));
            if (!isset($agg[$domain])) $agg[$domain] = ['count' => 0, 'worst' => ''];
            $agg[$domain]['count']++;
            $curRank = self::SEVERITY_RANK[$agg[$domain]['worst']] ?? 0;
            $newRank = self::SEVERITY_RANK[$sev] ?? 0;
            if ($newRank > $curRank) $agg[$domain]['worst'] = $sev;
        }
        return $agg;
    }

    private function openSyncLog(string $source, ?int $userId): int
    {
        $this->db->insert('shadow_saas_hero_sync_log', [
            'started_at'     => date('Y-m-d H:i:s'),
            'trigger_source' => in_array($source, ['cron', 'manual', 'test'], true) ? $source : 'cron',
            'status'         => 'running',
            'triggered_by'   => $userId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    private function closeSyncLog(int $logId, string $status, int $vendors, int $users, int $issues, int $shadowSaas, ?string $err): void
    {
        try {
            $this->db->update('shadow_saas_hero_sync_log', [
                'finished_at'          => date('Y-m-d H:i:s'),
                'status'               => $status,
                'vendors_fetched'      => $vendors,
                'users_fetched'        => $users,
                'issues_fetched'       => $issues,
                'shadow_saas_upserted' => $shadowSaas,
                'error_message'        => $err,
            ], 'id = :id', [':id' => $logId]);
        } catch (Throwable $e) { error_log('HERO sync log update failed: ' . $e->getMessage()); }
    }
}
