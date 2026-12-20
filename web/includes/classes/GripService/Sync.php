<?php
// GripService: Paging, domain extraction, the full sync run, its log and progress, and app and user upserts. A trait of
// GripService: methods only; its constants and properties stay on the class.

trait GripServiceSync
{
    /** @return array<int,array> All items across pages. */
    /**
     * Page through a Grip list endpoint (offset/limit).
     *
     * Grip sometimes returns FEWER rows than the limit in the middle of a list
     * (e.g. 199 of 200), so a short page is NOT the end of the data. Stopping
     * there silently truncated every sync to a fraction of the tenant's apps.
     * We advance the offset by the page size we asked for and stop only on an
     * empty page; a repeated page or the MAX_PAGES cap also ends the loop.
     */
    private function fetchAll(string $relativeUrl, ?string $what = null): array
    {
        $what = $what ?? "Grip fetch {$relativeUrl}";
        $all = [];
        $prevHash = null;
        for ($page = 0, $offset = 0; $page < self::MAX_PAGES; $page++, $offset += self::PAGE_SIZE) {
            $res = $this->request($relativeUrl, ['offset' => $offset, 'limit' => self::PAGE_SIZE]);
            if (!$res['success']) {
                throw new RuntimeException("{$what} failed at offset {$offset}: " . ($res['error'] ?: 'HTTP ' . $res['http_code']));
            }
            $rows = is_array($res['data']) ? $res['data'] : [];
            if (empty($rows)) return $all;
            $hash = md5(json_encode($rows));
            if ($hash === $prevHash) {
                error_log("{$what}: offset {$offset} repeated the previous page; stopping");
                return $all;
            }
            $prevHash = $hash;
            foreach ($rows as $row) $all[] = $row;
        }
        error_log("{$what}: hit the " . self::MAX_PAGES . "-page cap; list may be incomplete");
        return $all;
    }

    // ------------------------------------------------------------------
    // Domain normalization
    // ------------------------------------------------------------------

    /**
     * Reduce a URL/host to its registrable domain.
     *   https://www.united.com         -> united.com
     *   http://color.redhat.com        -> redhat.com
     *   https://api.foo.bar.example.io -> example.io
     *   https://foo.example.co.uk      -> example.co.uk
     */
    public static function extractDomain(?string $urlOrHost): string
    {
        if (!$urlOrHost) return '';
        $s = trim($urlOrHost);
        if ($s === '') return '';
        if (strpos($s, '://') === false) $s = '//' . $s;
        $parts = @parse_url($s);
        if (!$parts || empty($parts['host'])) {
            $s = ltrim($s, '/');
            $parts = ['host' => preg_replace('#[/?#].*$#', '', $s)];
        }
        $host = strtolower($parts['host']);
        if (strpos($host, ':') !== false) $host = explode(':', $host, 2)[0];
        if (strpos($host, 'www.') === 0) $host = substr($host, 4);
        if (filter_var($host, FILTER_VALIDATE_IP)) return $host;

        $labels = array_values(array_filter(explode('.', $host), fn($l) => $l !== ''));
        $n = count($labels);
        if ($n <= 2) return implode('.', $labels);

        // Two-label public suffixes we care about - keep last 3 labels for these.
        $multiLabelTlds = [
            'co.uk','org.uk','ac.uk','gov.uk','com.au','net.au','org.au','co.nz',
            'co.jp','com.br','com.mx','co.in','co.za','com.sg','com.cn',
        ];
        $lastTwo = $labels[$n - 2] . '.' . $labels[$n - 1];
        if (in_array($lastTwo, $multiLabelTlds, true) && $n >= 3) {
            return $labels[$n - 3] . '.' . $lastTwo;
        }
        return $labels[$n - 2] . '.' . $labels[$n - 1];
    }

    // ------------------------------------------------------------------
    // Sync
    // ------------------------------------------------------------------

    /**
     * Run a full hydration: pull SaaS / users / alerts, upsert mirror tables,
     * project SaaS rows into shadow_saas. Returns a summary array.
     */
    public function syncAll(string $triggerSource = 'cron', ?int $userId = null): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'error' => 'Grip is not configured'];
        }

        $logId = $this->openSyncLog($triggerSource, $userId);
        $appsCount = $usersCount = $alertsCount = $shadowUpserts = 0;
        $appsRemoved = $usersRemoved = $alertsRemoved = $shadowRemoved = 0;
        $breachesCreated = 0;
        try {
            // Hydrated (cached) mode refreshes the Grip mirror from the API on every
            // run. The bulk single-fetch tables (users, alerts) are cheap to rebuild
            // wholesale, so we truncate them for an exact reflection. The APPS and
            // per-app ROSTER tables are NOT truncated: they carry the delta state
            // (roster_signature) and the cached rosters that let the next sync SKIP
            // re-fetching unchanged apps - wiping them would force a full ~1-call-per-app
            // re-hydration every run. Apps/app_users staleness is instead handled by
            // upsert + tombstone (apps: last_synced_at; app_users: orphan cleanup below).
            // shadow_saas itself is left intact so onboarded/dismissed admin state survives.
            if ($this->useLocalData()) {
                foreach (['shadow_saas_grip_alerts', 'shadow_saas_grip_users'] as $mirror) {
                    try { $this->db->query("TRUNCATE TABLE `{$mirror}`"); }
                    catch (Throwable $e) { error_log("Grip hydrate truncate {$mirror} failed: " . $e->getMessage()); }
                }
            }

            // Use the DB clock as the tombstone reference so PHP/MySQL
            // clock skew can't trip the cleanup. Grab it BEFORE any upsert
            // bumps last_synced_at on the touched rows.
            $nowRow   = $this->db->fetchOne('SELECT NOW() AS now');
            $runStart = $nowRow['now'] ?? date('Y-m-d H:i:s');

            $apps = $this->fetchAll('');
            $appsCount = $this->upsertApps($apps);
            $shadowResult = $this->projectAppsToShadowSaas($apps, $userId);
            $shadowUpserts   = (int)($shadowResult['upserts'] ?? 0);
            $shadowGripIds   = $shadowResult['grip_ids'] ?? [];

            // SecurityScorecard ratings for onboarded vendors (matched by domain to
            // a Grip app). Onboarded vendors are excluded from the Shadow SaaS list,
            // so their SSC rating is stamped on vendor_onboarding_requests directly.
            try { $this->enrichVendorScorecardRatings($apps); }
            catch (Throwable $e) { error_log('Grip vendor SSC enrich failed: ' . $e->getMessage()); }

            // Cooperative cancellation: an admin can abort a running sync from the
            // Last Sync card, which flips this run's status to 'aborting'.
            if ($this->isCancelled($logId)) {
                $this->closeSyncLog($logId, 'aborted', $appsCount, $usersCount, $alertsCount, $shadowUpserts, 'Aborted by admin.');
                return ['success' => false, 'error' => 'aborted', 'log_id' => $logId, 'aborted' => true];
            }

            $usersData = $alertsData = [];
            try { $usersData  = $this->fetchAll('/public/users');   $usersCount  = $this->upsertUsers($usersData); }   catch (Throwable $e) { error_log('Grip users fetch failed: ' . $e->getMessage()); }
            try { $alertsData = $this->fetchAlerts();               $alertsCount = $this->upsertAlerts($alertsData); } catch (Throwable $e) { error_log('Grip alerts fetch failed: ' . $e->getMessage()); }
            // SSPM posture checks for the Shadow SaaS > Posture tab. One request.
            try { $this->syncPostureChecks(); } catch (Throwable $e) { error_log('Grip posture-checks sync failed: ' . $e->getMessage()); }
            // Waived posture findings: re-check coverage against Grip's current findings.
            try { $this->refreshPostureWaiverCoverage(); } catch (Throwable $e) { error_log('Grip waiver coverage refresh failed: ' . $e->getMessage()); }
            // Identity threats for the Shadow SaaS > ITDR page. One request.
            try { $this->syncThreats(); } catch (Throwable $e) { error_log('Grip threats sync failed: ' . $e->getMessage()); }
            // AI agents for Shadow SaaS > AI Security. One request.
            try { $this->syncAiAgents(); } catch (Throwable $e) { error_log('Grip AI agents sync failed: ' . $e->getMessage()); }

            // Tombstone cleanup: any row in a mirror table whose last_synced_at
            // pre-dates this run is no longer present in Grip. Skip cleanup
            // when the corresponding fetch returned zero rows - that usually
            // means a partial / failed pull and we don't want a bad fetch to
            // wipe the mirror.
            if (!empty($apps)) {
                $appsRemoved = $this->db->delete('shadow_saas_grip_apps', 'last_synced_at < :ts', [':ts' => $runStart]);
            }
            if (!empty($usersData)) {
                $usersRemoved = $this->db->delete('shadow_saas_grip_users', 'last_synced_at < :ts', [':ts' => $runStart]);
            }
            if (!empty($alertsData)) {
                $alertsRemoved = $this->db->delete('shadow_saas_grip_alerts', 'last_synced_at < :ts', [':ts' => $runStart]);
            }

            // shadow_saas tombstone: only drop pending Grip-projected rows
            // whose grip_id wasn't seen this run. Onboarded / dismissed rows
            // survive even after Grip drops the underlying app, so an admin's
            // workflow state is never silently lost.
            if (!empty($apps) && !empty($shadowGripIds)) {
                $placeholders = [];
                $params = [];
                foreach ($shadowGripIds as $i => $gid) {
                    $key = ':gid' . $i;
                    $placeholders[] = $key;
                    $params[$key] = $gid;
                }
                $shadowRemoved = $this->db->delete(
                    'shadow_saas',
                    "source = 'grip' AND status = 'pending' AND grip_id IS NOT NULL AND grip_id NOT IN (" . implode(',', $placeholders) . ')',
                    $params
                );
            }

            // PER-APP USER HYDRATION (Local/Hydrated mode only).
            //
            // In Local mode the UI serves the per-app roster exclusively from
            // shadow_saas_grip_app_users and never calls the API on a page view, so
            // the sync must snapshot the roster for every app that has users (not
            // just breached apps, which the breach projection below already covers).
            //
            // DELTA hydration: an app's roster is only re-fetched when it actually
            // changed. We key on a roster signature (user count + latest/last-usage
            // timestamps from the /saas list - already in hand, no extra call). When
            // the signature matches the stored one AND we still hold a roster for the
            // app, the cached rows are kept and NO API call is made. This drops a
            // repeat sync from ~one-call-per-app to just the changed apps - far less
            // taxing on Grip and much faster. Actual fetches are gently throttled.
            // Cooperative-cancellable; per-app failures are logged, counted, and
            // never abort the run (and never wipe a good cached roster).
            // Live mode runs the same loop over newly discovered apps only.
            $rosterFetched = $rosterSkipped = $rosterFailed = 0;
            if (!empty($apps)) {
                // Worklist: apps that have users, mapped to their current signature.
                $recentCutoff = time() - self::RECENT_ROSTER_DAYS * 86400;
                $work = [];
                foreach ($apps as $app) {
                    $appGid = (string)($app['id'] ?? '');
                    $g = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
                    if ($appGid === '' || (int)($g['numberOfUsers'] ?? 0) <= 0) continue;
                    if (!$this->useLocalData()) {
                        $first = strtotime((string)($g['firstEventTime'] ?? '')) ?: 0;
                        if ($first < $recentCutoff) continue;
                    }
                    $work[$appGid] = $this->rosterSignature($g);
                }

                // Preload delta state in two queries: the stored signatures and which
                // apps already hold a cached roster.
                $storedSig = [];
                foreach ($this->db->fetchAll("SELECT grip_id, roster_signature FROM shadow_saas_grip_apps WHERE roster_signature IS NOT NULL") as $r) {
                    $storedSig[(string)$r['grip_id']] = (string)$r['roster_signature'];
                }
                $haveRoster = [];
                foreach ($this->db->fetchAll("SELECT DISTINCT grip_saas_id FROM shadow_saas_grip_app_users") as $r) {
                    $haveRoster[(string)$r['grip_saas_id']] = true;
                }

                $total = count($work);
                $done = 0;
                $this->setRosterProgress($logId, 0, $total);
                foreach ($work as $appGid => $sig) {
                    if ($this->isCancelled($logId)) break;
                    $done++;
                    // Unchanged signature + roster already cached -> keep cache, no call.
                    if (isset($haveRoster[$appGid]) && ($storedSig[$appGid] ?? null) === $sig) {
                        $rosterSkipped++;
                        if ($done % 50 === 0 || $done === $total) $this->setRosterProgress($logId, $done, $total);
                        continue;
                    }
                    try {
                        $this->syncAppUsers($appGid);
                        $this->db->update('shadow_saas_grip_apps', ['roster_signature' => $sig], 'grip_id = :g', [':g' => $appGid]);
                        $rosterFetched++;
                    } catch (Throwable $e) {
                        $rosterFailed++;
                        error_log('Grip per-app hydration failed for ' . $appGid . ': ' . $e->getMessage());
                    }
                    // Gentle pacing between actual API fetches (skips cost nothing).
                    if (self::ROSTER_THROTTLE_MS > 0) usleep(self::ROSTER_THROTTLE_MS * 1000);
                    if ($done % 10 === 0 || $done === $total) $this->setRosterProgress($logId, $done, $total);
                }
                $this->setRosterProgress($logId, $total, $total);

                // Orphan cleanup: drop cached rosters whose app no longer exists in
                // the mirror (the apps tombstone above already removed vanished apps).
                try {
                    $this->db->query("DELETE FROM shadow_saas_grip_app_users WHERE grip_saas_id NOT IN (SELECT grip_id FROM shadow_saas_grip_apps)");
                } catch (Throwable $e) { error_log('Grip app_users orphan cleanup failed: ' . $e->getMessage()); }

                error_log("Grip roster hydration: {$rosterFetched} fetched, {$rosterSkipped} unchanged, {$rosterFailed} failed of {$total} apps with users");
            }

            // Optional: flow Grip "Security Incident Detected" alerts into the
            // Breach Alerts system. Gated by three switches (all required):
            //   1. Grip Shadow SaaS enabled  - implicit (this sync only runs for
            //      the enabled provider), but re-checked defensively.
            //   2. grip_breach_sync_enabled  - the per-feature toggle on the
            //      Shadow SaaS > Grip admin tab.
            //   3. breach_alert_enabled      - the Breach/Cyber Alert master
            //      switch on admin.php?section=email.
            // Only onboarded (approved) vendors receive breach rows, and
            // BreachAlertService::createAlert() dedups so re-runs never duplicate.
            // Reuses $alertsData already fetched above - no extra Grip API call.
            if ($this->breachSyncEnabled && $this->enabled && $this->isBreachSystemEnabled() && !empty($alertsData)) {
                try {
                    $breachesCreated = $this->projectIncidentAlertsToBreachSystem($alertsData);
                } catch (Throwable $e) {
                    error_log('Grip breach projection failed: ' . $e->getMessage());
                }
            }

            // Attach Grip user telemetry to vendor breaches (from any source) whose
            // vendor maps to a known Grip app - so onboarded vendors show the same
            // impacted-user count + drill-down as Grip-detected Shadow SaaS breaches.
            if ($this->breachSyncEnabled && $this->enabled && $this->isBreachSystemEnabled()) {
                try {
                    $this->enrichVendorBreachesWithGripTelemetry($apps);
                } catch (Throwable $e) {
                    error_log('Grip vendor-breach telemetry enrich failed: ' . $e->getMessage());
                }
            }

            // Queued sanction writes from bulk Shadow SaaS actions.
            try { $this->drainPendingSanctions(1000, 900); }
            catch (Throwable $e) { error_log('Grip queued sanction drain failed: ' . $e->getMessage()); }

            // TPRM -> Grip write-back (labels, primary contact) and justification
            // status refresh. Both are best effort and never fail the sync.
            $writeback = ['apps' => 0, 'writes' => 0, 'errors' => 0];
            try { $writeback = $this->reconcileWriteback(); }
            catch (Throwable $e) { error_log('Grip write-back reconcile failed: ' . $e->getMessage()); }
            try { $this->refreshJustificationStatuses(); }
            catch (Throwable $e) { error_log('Grip justification status refresh failed: ' . $e->getMessage()); }

            $this->closeSyncLog($logId, 'success', $appsCount, $usersCount, $alertsCount, $shadowUpserts, null);
            return [
                'success'              => true,
                'apps_fetched'         => $appsCount,
                'users_fetched'        => $usersCount,
                'alerts_fetched'       => $alertsCount,
                'shadow_saas_upserted' => $shadowUpserts,
                'apps_removed'         => $appsRemoved,
                'users_removed'        => $usersRemoved,
                'alerts_removed'       => $alertsRemoved,
                'shadow_saas_removed'  => $shadowRemoved,
                'breaches_created'     => $breachesCreated,
                'rosters_fetched'      => $rosterFetched,
                'rosters_unchanged'    => $rosterSkipped,
                'rosters_failed'       => $rosterFailed,
                'writeback_writes'     => $writeback['writes'],
                'writeback_errors'     => $writeback['errors'],
                'log_id'               => $logId,
            ];
        } catch (Throwable $e) {
            $this->closeSyncLog($logId, 'error', $appsCount, $usersCount, $alertsCount, $shadowUpserts, $e->getMessage());
            error_log('GripService::syncAll error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage(), 'log_id' => $logId];
        }
    }

    private function openSyncLog(string $source, ?int $userId): int
    {
        $this->db->insert('shadow_saas_grip_sync_log', [
            'started_at'     => date('Y-m-d H:i:s'),
            'trigger_source' => in_array($source, ['cron', 'manual', 'test'], true) ? $source : 'cron',
            'status'         => 'running',
            'triggered_by'   => $userId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Record roster-hydration progress on the running sync-log row so the admin
     * Last Sync card can render a live percentage. Best-effort: a failed update
     * never disrupts the sync. $total of 0 means "no roster phase".
     */
    private function setRosterProgress(int $logId, int $done, int $total): void
    {
        try {
            $this->db->update('shadow_saas_grip_sync_log', [
                'roster_done'  => max(0, $done),
                'roster_total' => max(0, $total),
            ], 'id = :id', [':id' => $logId]);
        } catch (Throwable $e) { /* progress is non-critical */ }
    }

    private function closeSyncLog(int $logId, string $status, int $apps, int $users, int $alerts, int $shadowSaas, ?string $err): void
    {
        try {
            $this->db->update('shadow_saas_grip_sync_log', [
                'finished_at'         => date('Y-m-d H:i:s'),
                'status'              => $status,
                'apps_fetched'        => $apps,
                'users_fetched'       => $users,
                'alerts_fetched'      => $alerts,
                'shadow_saas_upserted'=> $shadowSaas,
                'error_message'       => $err,
            ], 'id = :id', [':id' => $logId]);
        } catch (Throwable $e) { error_log('Grip sync log update failed: ' . $e->getMessage()); }
    }

    // ------------------------------------------------------------------
    // Upserts
    // ------------------------------------------------------------------

    private function upsertApps(array $apps): int
    {
        $count = 0;
        foreach ($apps as $app) {
            $g  = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
            $oa = is_array($g['oauthScopes'] ?? null) ? $g['oauthScopes'] : [];
            $pc = is_array($g['primaryContact'] ?? null) ? $g['primaryContact'] : [];
            $tc = is_array($g['termsAndConditions'] ?? null) ? $g['termsAndConditions'] : [];
            $ai = is_array($g['aiDepth'] ?? null) ? $g['aiDepth'] : [];

            $row = [
                'grip_id'                      => (string)($app['id'] ?? ''),
                'name'                         => $app['name'] ?? null,
                'url'                          => $app['url'] ?? null,
                'domain'                       => self::extractDomain($app['url'] ?? null),
                'logo_url'                     => $app['logoUrl'] ?? null,
                'category'                     => $g['category'] ?? null,
                'risk_score'                   => isset($g['riskScore']) ? (int)$g['riskScore'] : null,
                'sanction_tag'                 => $g['sanctionTag'] ?? null,
                'number_of_users'              => isset($g['numberOfUsers']) ? (int)$g['numberOfUsers'] : null,
                'number_of_onboarded_users'    => isset($g['numberOfOnboardedUsers']) ? (int)$g['numberOfOnboardedUsers'] : null,
                'number_of_offboarded_users'   => isset($g['numberOfOffboardedUsers']) ? (int)$g['numberOfOffboardedUsers'] : null,
                'sso_percentage'               => isset($g['SSOPercentage']) ? (int)$g['SSOPercentage'] : null,
                'access_removal_support'       => $g['accessRemovalSupport'] ?? null,
                'business_owner'               => $g['buisnessOwner'] ?? ($g['businessOwner'] ?? null),
                'app_instances_count'          => isset($g['appInstancesCount']) ? (int)$g['appInstancesCount'] : null,
                'last_known_usage'             => $this->parseDate($g['lastKnownUsage'] ?? null),
                'first_event_time'             => $this->parseDate($g['firstEventTime'] ?? null),
                'latest_event_time'            => $this->parseDate($g['latestEventTime'] ?? null),
                'unique_scopes_count'          => isset($g['uniqueScopesCount']) ? (int)$g['uniqueScopesCount'] : null,
                'mfa_supported'                => is_string($g['mfaSupported'] ?? null) ? $g['mfaSupported'] : (isset($g['mfaSupported']) ? json_encode($g['mfaSupported']) : null),
                'ai_depth_level'               => $ai['level'] ?? null,
                'ai_depth_description'         => $ai['description'] ?? null,
                'oauth_total'                  => isset($oa['total']) ? (int)$oa['total'] : null,
                'oauth_high'                   => isset($oa['high']['count']) ? (int)$oa['high']['count'] : null,
                'oauth_medium'                 => isset($oa['medium']['count']) ? (int)$oa['medium']['count'] : null,
                'oauth_low'                    => isset($oa['low']['count']) ? (int)$oa['low']['count'] : null,
                'primary_contact_name'         => $pc['name'] ?? null,
                'primary_contact_email'        => $pc['email'] ?? null,
                'primary_contact_user_id'      => $pc['userId'] ?? null,
                'labels'                       => json_encode($g['labels'] ?? []),
                'breach_history'               => ($bh = self::normalizeBreachHistory($g['breachHistory'] ?? null)) !== null ? json_encode($bh) : null,
                'app_classification'           => self::normalizeEnum($g['appClassification'] ?? null, self::APP_CLASSIFICATIONS),
                'mfa_status'                   => self::normalizeEnum($g['mfaStatus'] ?? null, self::MFA_STATUSES),
                'source_platforms'             => json_encode($g['sourcePlatforms'] ?? []),
                'assets'                       => json_encode($g['assets'] ?? []),
                'compliances'                  => json_encode($g['compliances'] ?? []),
                'saml_supported'               => json_encode($g['samlSupported'] ?? new stdClass()),
                'saas_users_roles'             => json_encode($g['saasUsersRoles'] ?? []),
                'terms_questions'              => json_encode($tc['questions'] ?? null),
                'terms_references'             => json_encode($tc['references'] ?? null),
                'oauth_scopes_high'            => json_encode($oa['high']['scopes'] ?? []),
                'oauth_scopes_medium'          => json_encode($oa['medium']['scopes'] ?? []),
                'oauth_scopes_low'             => json_encode($oa['low']['scopes'] ?? []),
                'raw_payload'                  => json_encode($app),
            ];
            if ($row['grip_id'] === '') continue;
            $this->upsert('shadow_saas_grip_apps', $this->encryptRow('shadow_saas_grip_apps', $row), 'grip_id');
            $count++;
        }
        return $count;
    }

    private function upsertUsers(array $users): int
    {
        $count = 0;
        foreach ($users as $u) {
            $g = is_array($u['gripData'] ?? null) ? $u['gripData'] : [];
            $activity = is_array($g['activity'] ?? null) ? $g['activity'] : [];
            $row = [
                'grip_id'                        => (string)($u['id'] ?? ''),
                'mail'                           => $u['mail'] ?? null,
                'aliases'                        => json_encode($u['aliases'] ?? []),
                'full_name'                      => $u['fullName'] ?? null,
                'display_name'                   => $u['displayName'] ?? null,
                'organizational_unit'            => $u['organizationalUnit'] ?? null,
                'manager_email'                  => $u['managerEmail'] ?? null,
                'user_type'                      => $u['type'] ?? null,
                'number_of_saas'                 => isset($g['numberOfSaas']) ? (int)$g['numberOfSaas'] : null,
                'sso_percentage'                 => isset($g['SSOPercentage']) ? (int)$g['SSOPercentage'] : null,
                'has_active_mailbox'             => isset($activity['hasActiveMailbox']) ? (int)(bool)$activity['hasActiveMailbox'] : null,
                'last_usage'                     => $this->parseDate($g['lastUsage'] ?? null),
                'first_event_time'               => $this->parseDate($g['firstEventTime'] ?? null),
                'latest_event_time'              => $this->parseDate($g['latestEventTime'] ?? null),
                'offboarding_workflow_status'    => $g['offboardingWorkflowStatus'] ?? null,
                'offboarding_workflow_timestamp' => $this->parseDate($g['offboardingWorkflowTimestamp'] ?? null),
                'roles'                          => json_encode($g['roles'] ?? []),
                'labels'                         => json_encode($g['labels'] ?? []),
                'platforms_activity'             => json_encode($activity['platformsActivity'] ?? []),
                'custom_fields'                  => json_encode($u['customFields'] ?? null),
                'raw_payload'                    => json_encode($u),
            ];
            if ($row['grip_id'] === '') continue;
            $this->upsert('shadow_saas_grip_users', $this->encryptRow('shadow_saas_grip_users', $row), 'grip_id');
            $count++;
        }
        return $count;
    }
}
