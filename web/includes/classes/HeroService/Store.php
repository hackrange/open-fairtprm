<?php
// HeroService: Storing vendors, issues and users, projecting to Shadow SaaS, contacts, scores and helpers. A trait of
// HeroService: methods only; its constants and properties stay on the class.

trait HeroServiceStore
{

    // ------------------------------------------------------------------
    // Upserts
    // ------------------------------------------------------------------

    private function upsertVendors(array $vendors, array $issueAgg): int
    {
        $count = 0;
        foreach ($vendors as $v) {
            $vendor = is_array($v['vendor'] ?? null) ? $v['vendor'] : [];
            $aspects = is_array($v['aspects'] ?? null) ? $v['aspects'] : [];
            $canonical = (string)($vendor['canonical_domain'] ?? '');
            if ($canonical === '') continue;
            $domain = self::extractDomain($canonical);
            $agg = $issueAgg[$domain] ?? ['count' => 0, 'worst' => ''];
            $row = [
                'hero_id'               => $canonical,
                'commercial_name'       => $vendor['commercial_name'] ?? null,
                'canonical_domain'      => $canonical,
                'domain'                => $domain ?: null,
                'associated_domains'    => json_encode($vendor['associated_domains'] ?? []),
                'status'                => $v['status'] ?? null,
                'commercial_engagement' => $aspects['commercial_engagement'] ?? null,
                'authorization'         => $aspects['authorization'] ?? null,
                'activity'              => $aspects['activity'] ?? null,
                'hero_url'              => $v['hero_url'] ?? null,
                'open_issue_count'      => (int)($agg['count'] ?? 0),
                'worst_issue_severity'  => ($agg['worst'] ?? '') ?: null,
                'derived_risk_score'    => $this->deriveScore($agg),
                'updated_at_hero'       => $this->parseDate($v['updated_at'] ?? null),
                'raw_payload'           => json_encode($v),
            ];
            $this->upsert('shadow_saas_hero_vendors', $row, 'hero_id');
            $count++;
        }
        return $count;
    }

    private function upsertIssues(array $issues): int
    {
        $count = 0;
        foreach ($issues as $a) {
            $vendor = is_array($a['vendor'] ?? null) ? $a['vendor'] : [];
            $id = (string)($a['id'] ?? '');
            if ($id === '') continue;
            $row = [
                'issue_id'        => $id,
                'type'            => $a['type'] ?? null,
                'severity'        => $a['severity'] ?? null,
                'status'          => $a['status'] ?? null,
                'title'           => $a['title'] ?? null,
                'vendor_domain'   => self::extractDomain($vendor['domain'] ?? '') ?: null,
                'vendor_name'     => $vendor['name'] ?? null,
                'opened_at'       => $this->parseDate($a['opened_at'] ?? null),
                'updated_at_hero' => $this->parseDate($a['updated_at'] ?? null),
                'resolved_at'     => $this->parseDate($a['resolved_at'] ?? null),
                'resolution'      => json_encode($a['resolution'] ?? null),
                'raw_payload'     => json_encode($a),
            ];
            $this->upsert('shadow_saas_hero_issues', $row, 'issue_id');
            $count++;
        }
        return $count;
    }

    private function upsertUsers(string $vendorDomain, array $users): int
    {
        $count = 0;
        $vd = self::extractDomain($vendorDomain) ?: $vendorDomain;
        foreach ($users as $u) {
            $email = (string)($u['email'] ?? '');
            if ($email === '') continue;
            $row = [
                // Fixed-length surrogate PK (domain+email can exceed index limits).
                'user_key'      => sha1($vd . '|' . strtolower($email)),
                'vendor_domain' => $vd,
                'email'         => $email,
                'name'          => $u['name'] ?? null,
                'email_count'   => isset($u['email_count']) ? (int)$u['email_count'] : 0,
                'sources'       => json_encode($u['sources'] ?? []),
                'raw_payload'   => json_encode($u),
            ];
            $this->upsert('shadow_saas_hero_users', $row, 'user_key');
            $count++;
        }
        return $count;
    }

    /**
     * Project vendors into shadow_saas (source='hero'). Match by hero_id then
     * domain; skip already-onboarded domains; preserve dismissed rows.
     * @return array{upserts:int, hero_ids:string[]}
     */
    private function projectVendorsToShadowSaas(array $vendors, array $issueAgg, ?int $userId): array
    {
        $upserts = 0;
        $seenHeroIds = [];
        $createdBy = $userId ?: 0;
        foreach ($vendors as $v) {
            $vendor = is_array($v['vendor'] ?? null) ? $v['vendor'] : [];
            $aspects = is_array($v['aspects'] ?? null) ? $v['aspects'] : [];
            $canonical = (string)($vendor['canonical_domain'] ?? '');
            if ($canonical === '') continue;
            $domain = self::extractDomain($canonical);
            $name = trim((string)($vendor['commercial_name'] ?? '')) ?: $domain;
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

            $agg = $issueAgg[$domain] ?? ['count' => 0, 'worst' => ''];

            // risk_type: open-issue summary + notable aspects (parallels Grip's
            // synthesized "; "-joined risk_type string).
            $riskTypeParts = [];
            if (($agg['count'] ?? 0) > 0) {
                $riskTypeParts[] = $agg['count'] . ' open issue(s)' . (!empty($agg['worst']) ? ' (worst: ' . $agg['worst'] . ')' : '');
            }
            if (!empty($aspects['authorization']) && $aspects['authorization'] !== 'no_indication') $riskTypeParts[] = 'Authorization: ' . $aspects['authorization'];
            if (!empty($aspects['activity']) && $aspects['activity'] !== 'no_indication')           $riskTypeParts[] = 'Activity: ' . $aspects['activity'];
            if (!empty($aspects['commercial_engagement']) && $aspects['commercial_engagement'] !== 'none') $riskTypeParts[] = 'Commercial: ' . $aspects['commercial_engagement'];

            $descParts = [];
            if (!empty($v['status'])) $descParts[] = 'HERO status: ' . $v['status'];
            if (!empty($vendor['associated_domains']) && is_array($vendor['associated_domains'])) {
                $descParts[] = 'Associated domains: ' . implode(', ', $vendor['associated_domains']);
            }

            $heroId = $canonical;
            $seenHeroIds[] = $heroId;

            $update = [
                'vendor_name'          => $name,
                'vendor_domain'        => $domain ?: null,
                'description'          => $descParts ? implode("\n", $descParts) : null,
                'risk_score'           => $this->deriveScore($agg),
                'risk_type'            => $riskTypeParts ? implode('; ', $riskTypeParts) : null,
                'application_category' => null,
                'hero_id'              => $heroId,
                'source'               => 'hero',
            ];

            $existing = null;
            if (!empty($update['hero_id'])) {
                $existing = $this->db->fetchOne("SELECT id, status FROM shadow_saas WHERE hero_id = :hid LIMIT 1", [':hid' => $update['hero_id']]);
            }
            if (!$existing && $domain !== '') {
                $existing = $this->db->fetchOne("SELECT id, status FROM shadow_saas WHERE vendor_domain = :d LIMIT 1", [':d' => $domain]);
            }
            if ($existing) {
                if (($existing['status'] ?? '') === 'dismissed') {
                    continue;
                }
                $this->db->update('shadow_saas', $update, 'id = :id', [':id' => $existing['id']]);
            } else {
                $update['created_by'] = $createdBy;
                $update['status'] = 'pending';
                $this->db->insert('shadow_saas', $update);
            }
            $upserts++;
        }
        return ['upserts' => $upserts, 'hero_ids' => $seenHeroIds];
    }

    /** Set shadow_saas.number_of_users for a Hero vendor (always refreshed). */
    private function applyVendorUserCount(string $vendorDomain, int $count): void
    {
        $domain = self::extractDomain($vendorDomain) ?: $vendorDomain;
        try {
            $this->db->update(
                'shadow_saas',
                ['number_of_users' => $count],
                "source = 'hero' AND vendor_domain = :d",
                [':d' => $domain]
            );
        } catch (Throwable $e) { /* non-fatal */ }
    }

    /**
     * Pick the single primary contact for a vendor: the highest-email_count user
     * (prefer a named one on ties). Returns null if there are no usable users.
     */
    private function pickTopContact(array $users): ?array
    {
        $best = null;
        $bestCount = -1;
        $bestNamed = false;
        foreach ($users as $u) {
            if (empty($u['email'])) continue;
            $cnt = (int)($u['email_count'] ?? 0);
            $named = trim((string)($u['name'] ?? '')) !== '';
            if ($cnt > $bestCount || ($cnt === $bestCount && $named && !$bestNamed)) {
                $best = $u;
                $bestCount = $cnt;
                $bestNamed = $named;
            }
        }
        return $best;
    }

    /**
     * Derive the Shadow SaaS relationship manager for a vendor from its most-
     * active observed user (highest email_count; prefer one with a display name).
     * Only stamps rows where it's still empty, so manual UI edits win — exactly
     * like GripService treats relationship_manager.
     */
    private function applyRelationshipManager(string $vendorDomain, array $users): void
    {
        if (empty($users)) return;
        $domain = self::extractDomain($vendorDomain) ?: $vendorDomain;

        $bestCount = -1;
        $bestNamed = false;
        $contact = '';
        foreach ($users as $u) {
            $cnt = (int)($u['email_count'] ?? 0);
            $name = trim((string)($u['name'] ?? ''));
            $email = trim((string)($u['email'] ?? ''));
            $named = ($name !== '');
            // Prefer higher email_count; on a tie prefer a user that has a name.
            if ($cnt > $bestCount || ($cnt === $bestCount && $named && !$bestNamed)) {
                $candidate = $name !== '' ? $name : $email;
                if ($candidate !== '') {
                    $bestCount = $cnt;
                    $bestNamed = $named;
                    $contact = $candidate;
                }
            }
        }
        if ($contact === '') return;

        try {
            $this->db->update(
                'shadow_saas',
                ['relationship_manager' => $contact],
                "source = 'hero' AND vendor_domain = :d AND (relationship_manager IS NULL OR relationship_manager = '')",
                [':d' => $domain]
            );
        } catch (Throwable $e) { /* non-fatal */ }
    }

    /** Map a per-vendor issue aggregate to a stored 1-5 score (null when no open issues). */
    private function deriveScore(array $agg): ?int
    {
        $worst = $agg['worst'] ?? '';
        if ($worst === '' || ($agg['count'] ?? 0) <= 0) return null;
        return self::SEVERITY_SCORE[$worst] ?? null;
    }

    // ------------------------------------------------------------------
    // Tiny helpers
    // ------------------------------------------------------------------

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

    /** True if an admin has requested this run be aborted (status flipped to 'aborting'). */
    private function isCancelled(int $logId): bool
    {
        try {
            $r = $this->db->fetchOne("SELECT status FROM shadow_saas_hero_sync_log WHERE id = :id", [':id' => $logId]);
            return $r && ($r['status'] ?? '') === 'aborting';
        } catch (Throwable $e) { return false; }
    }

    /** Latest sync log row, or null if none. */
    public function getLastSync(): ?array
    {
        try {
            $row = $this->db->fetchOne("SELECT * FROM shadow_saas_hero_sync_log ORDER BY id DESC LIMIT 1");
            return $row ?: null;
        } catch (Throwable $e) { return null; }
    }
}
