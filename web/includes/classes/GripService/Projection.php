<?php
// GripService: Projecting Grip apps into Shadow SaaS and incident alerts into breach alerts. A trait of GripService:
// methods only; its constants and properties stay on the class.

trait GripServiceProjection
{
    /**
     * Project SaaS apps into the existing shadow_saas table so the legacy UI
     * continues to render. Match by grip_id (when present) or by domain;
     * otherwise insert new rows. Skip any domain already onboarded as a vendor.
     *
     * Returns ['upserts' => int, 'grip_ids' => string[]] - the grip_ids
     * touched in this run feed the tombstone-delete pass in syncAll().
     */
    private function projectAppsToShadowSaas(array $apps, ?int $userId): array
    {
        $upserts = 0;
        $seenGripIds = [];
        $createdBy = $userId ?: 0;
        foreach ($apps as $app) {
            $g  = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
            $pc = is_array($g['primaryContact'] ?? null) ? $g['primaryContact'] : [];
            $domain = self::extractDomain($app['url'] ?? null);
            $name = trim((string)($app['name'] ?? ''));
            if ($name === '') continue;

            // Skip if domain already exists as an active vendor onboarding row.
            if ($domain !== '') {
                try {
                    $existingVendor = $this->db->fetchOne(
                        "SELECT id FROM vendor_onboarding_requests WHERE vendor_domain = :d AND status != 'inactive'",
                        [':d' => $domain]
                    );
                    if ($existingVendor) continue;
                } catch (Throwable $e) {}
            }

            $oa = is_array($g['oauthScopes'] ?? null) ? $g['oauthScopes'] : [];
            $oauthHigh = (int)($oa['high']['count'] ?? 0);
            $riskTypeParts = [];
            if (!empty($g['sanctionTag']))           $riskTypeParts[] = 'Sanction: ' . $g['sanctionTag'];
            if (!empty($ai = $g['aiDepth']['level'] ?? '')) $riskTypeParts[] = 'AI: ' . $ai;
            if ($oauthHigh > 0)                      $riskTypeParts[] = $oauthHigh . ' high-risk OAuth scope(s)';
            $compliances = is_array($g['compliances'] ?? null) ? implode(', ', $g['compliances']) : '';

            // Best-available relationship contact: primary contact name, then
            // primary contact email, then business owner. (buisnessOwner is a
            // typo present in some Grip payloads; honor both spellings.)
            $relationshipManager = trim((string)($pc['name'] ?? ''));
            if ($relationshipManager === '') {
                $relationshipManager = trim((string)($pc['email'] ?? ''));
            }
            if ($relationshipManager === '') {
                $relationshipManager = trim((string)($g['buisnessOwner'] ?? $g['businessOwner'] ?? ''));
            }

            $gripId = (string)($app['id'] ?? '') ?: null;
            if ($gripId !== null) { $seenGripIds[] = $gripId; }

            $update = [
                'vendor_name'          => $name,
                'vendor_domain'        => $domain ?: null,
                'description'          => trim(($g['aiDepth']['description'] ?? '') . ($compliances ? "\nCompliances: " . $compliances : '')) ?: null,
                // Store the 1-5 score in the DB (Grip's API gives 0-100; bucket it
                // here so shadow_saas holds 1-5 directly, not just at display time).
                'risk_score'           => self::bucketScore($g['riskScore'] ?? null),
                'risk_type'            => $riskTypeParts ? implode('; ', $riskTypeParts) : null,
                'number_of_users'      => isset($g['numberOfUsers']) ? (int)$g['numberOfUsers'] : null,
                'application_category' => $g['category'] ?? null,
                'mfasupport'           => !empty($g['mfaSupported']) ? 'Yes' : null,
                // SecurityScorecard letter rating (A/B/C/D/F) - Grip exposes no
                // numeric SSC score, only this grade.
                'security_scorecard_rating' => (isset($g['securityScorecardRating']) && is_string($g['securityScorecardRating']) && $g['securityScorecardRating'] !== '')
                    ? strtoupper(substr(trim($g['securityScorecardRating']), 0, 1)) : null,
                // Grip's own sanction decision, kept as a column (not only inside
                // risk_type) so "sanctioned in Grip, not in TPRM" can be filtered.
                'grip_sanction_tag'    => (isset($g['sanctionTag']) && is_string($g['sanctionTag']) && trim($g['sanctionTag']) !== '')
                    ? $this->clip(strtolower(trim($g['sanctionTag'])), 20) : null,
                'grip_id'              => $gripId,
                'source'               => 'grip',
                'grip_app_classification' => self::normalizeEnum($g['appClassification'] ?? null, self::APP_CLASSIFICATIONS),
                'grip_mfa_status'      => self::normalizeEnum($g['mfaStatus'] ?? null, self::MFA_STATUSES),
                // Grip's AI depth, kept as its own columns so the AI badge and the
                // row details never depend on parsing risk_type.
                'grip_ai_depth_level'  => (is_string($g['aiDepth']['level'] ?? null) && trim($g['aiDepth']['level']) !== '') ? $this->clip(trim($g['aiDepth']['level']), 255) : null,
                'grip_ai_depth_description' => (is_string($g['aiDepth']['description'] ?? null) && trim($g['aiDepth']['description']) !== '') ? trim($g['aiDepth']['description']) : null,
            ];
            // Grip's per-app breach history. breaches_in_three_years feeds the
            // onboarding PII/PHI justification, so it is filled from Grip when
            // Grip reports a history (an empty list means "none recorded" -> 0).
            $breaches = self::normalizeBreachHistory($g['breachHistory'] ?? null);
            if ($breaches !== null) {
                $update['grip_breach_history'] = $breaches ? json_encode($breaches) : null;
                $update['breaches_in_three_years'] = self::countRecentBreaches($breaches, 3);
            }

            $existing = null;
            if (!empty($update['grip_id'])) {
                $existing = $this->db->fetchOne("SELECT id, relationship_manager, status, grip_sanction_tag FROM shadow_saas WHERE grip_id = :gid LIMIT 1", [':gid' => $update['grip_id']]);
            }
            if (!$existing && $domain !== '') {
                $existing = $this->db->fetchOne("SELECT id, relationship_manager, status, grip_sanction_tag FROM shadow_saas WHERE vendor_domain = :d LIMIT 1", [':d' => $domain]);
            }
            if ($existing) {
                // Dismissed rows are an explicit admin decision - leave them
                // fully intact (no field updates from Grip) until Grip's own
                // sanction state changes. Moving off Tolerated in Grip
                // (Sanctioned, Unsanctioned, Under Review, ...) brings the row
                // back to Pending so the two systems agree.
                if (($existing['status'] ?? '') === 'dismissed') {
                    if ($update['grip_sanction_tag'] === ($existing['grip_sanction_tag'] ?? null)) {
                        continue;
                    }
                    if ($update['grip_sanction_tag'] !== 'tolerated') {
                        $update['status'] = 'pending';
                    }
                }
                // Only stamp the relationship manager if the row doesn't already
                // have one - manual edits in the UI win over Grip's value.
                if (empty($existing['relationship_manager']) && $relationshipManager !== '') {
                    $update['relationship_manager'] = $relationshipManager;
                }
                // A locally Denied row (status 'unsanctioned', Grip Unsanctioned)
                // follows Grip when someone there moves it on: Sanctioned, Under
                // Review or New bring it back to Pending.
                if (($existing['status'] ?? '') === 'unsanctioned'
                    && $update['grip_sanction_tag'] !== ($existing['grip_sanction_tag'] ?? null)
                    && !in_array($update['grip_sanction_tag'], ['unsanctioned', 'tolerated', null], true)) {
                    $update['status'] = 'pending';
                }
                // Tolerated in Grip is the counterpart of Dismissed here
                // (shadow-saas.php marks dismissed Grip apps Tolerated).
                if ($update['grip_sanction_tag'] === 'tolerated') {
                    $update['status'] = 'dismissed';
                }
                $this->db->update('shadow_saas', $update, 'id = :id', [':id' => $existing['id']]);
            } else {
                $update['created_by'] = $createdBy;
                $update['status'] = $update['grip_sanction_tag'] === 'tolerated' ? 'dismissed' : 'pending';
                if ($relationshipManager !== '') {
                    $update['relationship_manager'] = $relationshipManager;
                }
                $this->db->insert('shadow_saas', $update);
            }
            $upserts++;
        }
        return ['upserts' => $upserts, 'grip_ids' => $seenGripIds];
    }

    // ------------------------------------------------------------------
    // Breach projection (optional - Grip security incidents -> Breach Alerts)
    // ------------------------------------------------------------------

    /**
     * Whether the Breach / Cyber Alert subsystem itself is enabled
     * (admin.php?section=email -> breach_alert_enabled). The Grip breach feed
     * must never write into a disabled breach system. Mirrors the gate used by
     * cron/breach-monitor.php.
     */
    private function isBreachSystemEnabled(): bool
    {
        try {
            $r = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'breach_alert_enabled'");
            return $r && ($r['config_value'] ?? '') === '1';
        } catch (Throwable $e) { return false; }
    }

    /**
     * Project Grip "Security Incident Detected" alerts into the Breach Alerts
     * system (cyber_breach_alerts, via BreachAlertService). Each such alert is a
     * breach/incident Grip has flagged against a SaaS application.
     *
     *  - If the app's registrable domain matches an ONBOARDED (approved) vendor,
     *    the breach is linked to that vendor (affected_entity_type 'vendor').
     *  - Otherwise the breach is STILL recorded, tagged as Shadow SaaS
     *    (affected_entity_type 'shadow_saas') with the number of users
     *    potentially impacted, so an admin sees e.g. "Shadow SaaS / 17 users".
     *
     * createAlert() dedups on affected_entity|alert_type, so re-runs (scheduled
     * or manual) never create duplicates. Reuses the alerts already fetched by
     * syncAll() - no additional Grip API call.
     *
     * @return int number of NEW breach rows created this run.
     */
    private function projectIncidentAlertsToBreachSystem(array $alerts): int
    {
        if (!class_exists('BreachAlertService')) {
            error_log('Grip breach projection: BreachAlertService unavailable');
            return 0;
        }
        $breach  = BreachAlertService::getInstance();
        $created = 0;

        foreach ($alerts as $a) {
            // Grip's breach/incident alerts are exactly this alertType; everything
            // else (unmanaged app, OAuth grant, etc.) is posture noise, not a breach.
            if (($a['alertType'] ?? '') !== 'Security Incident Detected') continue;
            if (!self::alertIsOnApp($a)) continue;
            $rel = is_array($a['relatedEntity'] ?? null) ? $a['relatedEntity'] : [];

            $gripId  = (string)($rel['id'] ?? ($a['relatedEntityId'] ?? ''));
            $appRow  = $gripId !== ''
                ? $this->db->fetchOne("SELECT name, domain, number_of_users FROM shadow_saas_grip_apps WHERE grip_id = :g", [':g' => $gripId])
                : null;
            // Resolve the app's registrable domain from Grip's telemetry: the apps
            // mirror, the Shadow SaaS list, then a live single-app API fetch. This
            // keeps the breach labelled "Company (domain)" even for incident apps
            // that aren't in the local Shadow SaaS list (e.g. OpenAI).
            $domain  = $this->resolveGripAppDomain($gripId, trim((string)($appRow['domain'] ?? '')));
            $appName = trim((string)($rel['name'] ?? '')) ?: trim((string)($appRow['name'] ?? ''));
            if ($appName === '') $appName = $domain;
            if ($appName === '') continue; // nothing to key the breach on
            $impacted = (isset($appRow['number_of_users']) && $appRow['number_of_users'] !== null)
                ? (int)$appRow['number_of_users'] : null;

            // Onboarded (approved) vendor match by registrable domain.
            $vendor = null;
            if ($domain !== '') {
                $vendor = $this->db->fetchOne(
                    "SELECT id, vendor_name FROM vendor_onboarding_requests WHERE vendor_domain = :d AND status = 'approved' LIMIT 1",
                    [':d' => $domain]
                );
            }

            $sev = strtolower((string)($a['alertSeverity'] ?? 'high'));
            if (!in_array($sev, ['critical', 'high', 'medium', 'low'], true)) $sev = 'high';

            $uf       = is_array($a['uniqueFieldsData'] ?? null) ? $a['uniqueFieldsData'] : [];
            $moreUrl  = trim((string)($uf['more_info_url'] ?? ''));
            $detected = $this->parseDate($a['createdAt'] ?? null);
            $descr    = trim((string)($a['description'] ?? ''));

            $meta = [];
            if ($detected)          $meta[] = 'Detected by Grip: ' . $detected;
            if ($impacted !== null) $meta[] = $impacted . ' user(s) potentially impacted in your environment';
            if (!empty($uf['incident_type']) && is_array($uf['incident_type'])) {
                $meta[] = 'Incident type: ' . implode(', ', array_map('strval', $uf['incident_type']));
            }
            $mitigation = trim((string)($a['mitigationDescription'] ?? ''));
            if ($mitigation !== '') $meta[] = 'Recommended action: ' . $mitigation;
            $meta[]  = 'Source: Grip Security' . (!empty($a['alertId']) ? ' (alert ' . $a['alertId'] . ')' : '')
                     . (!empty($a['policyReadableId']) ? ', policy #' . (int)$a['policyReadableId'] : '') . '.';
            $summary = trim($descr . ($meta ? "\n\n" . implode("\n", $meta) : ''));

            $sources = [];
            if ($moreUrl !== '')        $sources[] = $moreUrl;
            if (!empty($a['alertUrl'])) $sources[] = $a['alertUrl'];

            $data = [
                'alert_type'  => 'data_breach',
                'severity'    => $sev,
                'summary'     => $summary,
                'source_urls' => $sources,
            ];
            // First-party feed: Grip tells us which SaaS app the incident is on,
            // so there is no AI mis-attribution risk and no evidence to fetch.
            $data['skip_verification'] = true;

            if ($vendor) {
                $data['title']                = $this->clip($vendor['vendor_name'] . ' — security incident reported by Grip', 500);
                $data['affected_entity']      = $vendor['vendor_name'];
                $data['affected_entity_type'] = 'vendor';
                $data['affected_vendor_ids']  = json_encode([(int)$vendor['id']]);
                $data['vendor_count']         = 1;
            } else {
                // No onboarded vendor - record as a Shadow SaaS breach.
                $data['title']                = $this->clip($appName . ' — security incident reported by Grip', 500);
                $data['affected_entity']      = $appName;
                $data['affected_entity_type'] = 'shadow_saas';
                $data['vendor_count']         = 0;
            }

            // Has this Grip app already produced a breach? Key off the stored
            // grip_saas_id so a Shadow SaaS breach can be promoted to a vendor
            // breach when that vendor is onboarded later - without creating a
            // duplicate even when the Grip app name and vendor name differ.
            $existing = ($gripId !== '')
                ? $this->db->fetchOne("SELECT id FROM cyber_breach_alerts WHERE grip_saas_id = :g ORDER BY id LIMIT 1", [':g' => $gripId])
                : null;

            $newId = 0;
            if ($existing) {
                $newId = (int)$existing['id'];
            } else {
                try {
                    $res = $breach->createAlert($data);
                } catch (Throwable $e) {
                    error_log('Grip breach createAlert failed for ' . $appName . ': ' . $e->getMessage());
                    continue;
                }
                if (!empty($res['success']))      { $created++; $newId = (int)$res['id']; }
                elseif (!empty($res['existing_id'])) { $newId = (int)$res['existing_id']; }
            }

            // Persist impacted user count, the Grip app id, and the resolved domain
            // (columns added in v2.6.2.sql) so the Breach UI can drill into affected
            // users and label the alert "Company (domain)". Applied on create and on
            // re-sync so older rows backfill. Guarded so a pre-migration schema can't
            // fatal the sync.
            if ($newId > 0) {
                $upd = [];
                if ($impacted !== null) $upd['impacted_user_count'] = $impacted;
                if ($gripId !== '')     $upd['grip_saas_id'] = $gripId;
                if ($domain !== '')     $upd['affected_domain'] = $domain;
                // Promote to a vendor breach (moves it into "Your Vendors" and drops the
                // Shadow SaaS indicator) when the vendor is now onboarded. The impacted
                // user count / Grip app id are preserved, so the affected-users drill-down
                // stays available.
                if ($vendor) {
                    $upd['title']                = $this->clip($vendor['vendor_name'] . ' — security incident reported by Grip', 500);
                    $upd['affected_entity']      = $vendor['vendor_name'];
                    $upd['affected_entity_type'] = 'vendor';
                    $upd['affected_vendor_ids']  = json_encode([(int)$vendor['id']]);
                    $upd['vendor_count']         = 1;
                }
                if ($upd) {
                    try { $this->db->update('cyber_breach_alerts', $upd, 'id = :id', [':id' => $newId]); }
                    catch (Throwable $e) { error_log('Grip breach row enrich failed: ' . $e->getMessage()); }
                }
            }

            // Snapshot this app's users into shadow_saas_grip_app_users for the
            // breach drill-down, regardless of dedup outcome, so the affected-users
            // list stays current. Best-effort: a failure never aborts the sync.
            if ($gripId !== '') {
                try { $this->syncAppUsers($gripId); }
                catch (Throwable $e) { error_log('Grip app-users snapshot failed for ' . $gripId . ': ' . $e->getMessage()); }
            }
        }
        return $created;
    }

    /**
     * Attach Grip user telemetry to existing vendor breaches. A breach about an
     * onboarded vendor may have come from another source (the AI breach monitor)
     * and so carry no Grip data. When that vendor's registrable domain matches a
     * known Grip SaaS app, stamp the breach with the app's user count + id (and
     * snapshot its users) so it shows the same impacted-user drill-down as a
     * Grip-detected Shadow SaaS breach. Only fills gaps - never overwrites a
     * breach that already has a Grip app id. @return int breaches enriched
     */
    private function enrichVendorBreachesWithGripTelemetry(array $apps): int
    {
        // Build a registrable-domain → {grip_id, users} map from the apps already
        // fetched this run (authoritative; the persisted mirror is sparse). When a
        // domain has several app instances, keep the one with the most users.
        $byDomain = [];
        foreach ($apps as $app) {
            $gid = (string)($app['id'] ?? '');
            $dom = !empty($app['url']) ? (string)self::extractDomain($app['url']) : '';
            if ($gid === '' || $dom === '') continue;
            $g   = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
            $num = isset($g['numberOfUsers']) ? (int)$g['numberOfUsers'] : 0;
            if (!isset($byDomain[$dom]) || $num > $byDomain[$dom]['num']) {
                $byDomain[$dom] = ['grip_id' => $gid, 'num' => $num];
            }
        }
        if (!$byDomain) return 0;

        $enriched = 0;
        $rows = $this->db->fetchAll(
            "SELECT id, affected_vendor_ids, affected_domain FROM cyber_breach_alerts
             WHERE affected_entity_type = 'vendor' AND (grip_saas_id IS NULL OR grip_saas_id = '')"
        );
        foreach ($rows as $r) {
            // Resolve the vendor's registrable domain.
            $domain = trim((string)($r['affected_domain'] ?? ''));
            if ($domain === '') {
                $ids = json_decode($r['affected_vendor_ids'] ?? '[]', true);
                $vid = (is_array($ids) && !empty($ids)) ? (int)$ids[0] : 0;
                if ($vid > 0) {
                    $v = $this->db->fetchOne("SELECT vendor_domain FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vid]);
                    $domain = $v ? trim((string)($v['vendor_domain'] ?? '')) : '';
                }
            }
            if ($domain === '') continue;
            $domain = (string)self::extractDomain($domain) ?: $domain;
            if (!isset($byDomain[$domain])) continue;

            $app = $byDomain[$domain];
            $upd = [
                'grip_saas_id'        => $app['grip_id'],
                'affected_domain'     => $domain,
                'impacted_user_count' => (int)$app['num'],
            ];
            // The affected-users roster is captured lazily by grip-saas-users.php on
            // first view, so no (potentially large) snapshot fetch is done here.
            try {
                $this->db->update('cyber_breach_alerts', $upd, 'id = :id', [':id' => (int)$r['id']]);
                $enriched++;
            } catch (Throwable $e) {
                error_log('Vendor breach Grip enrich failed for alert ' . $r['id'] . ': ' . $e->getMessage());
            }
        }
        return $enriched;
    }
}
