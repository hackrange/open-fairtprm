<?php
// GripService: Posture Management role: per-user tenant grants, scoping and the dashboard summary. A trait of
// GripService: methods only; its constants and properties stay on the class.

trait GripServicePostureAccess
{
    /**
     * Does user $userId hold posture.view through an active TENANT-SCOPED group
     * (i.e. needs tenant grants)? The full-view groups (administrator /
     * cyber_tprm / auditor) carry posture.view too but see every tenant.
     */
    public function userHasPostureView(int $userId): bool
    {
        try {
            return (bool)$this->db->fetchOne(
                "SELECT 1 AS x FROM user_acl_groups ug
                   JOIN acl_groups g ON g.id = ug.group_id AND g.is_active = 1
                   JOIN acl_group_permissions gp ON gp.group_id = g.id
                   JOIN acl_permissions p ON p.id = gp.permission_id AND p.permission_code = :c
                  WHERE ug.user_id = :u AND g.group_name NOT IN ('administrator', 'cyber_tprm', 'auditor') LIMIT 1",
                [':c' => self::PERM_POSTURE_VIEW, ':u' => $userId]
            );
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Ids of active tenant-scoped groups that carry posture.view (the Users modal shows the tenant picker for them). */
    public function postureViewGroupIds(): array
    {
        try {
            return array_map('intval', array_column($this->db->fetchAll(
                "SELECT DISTINCT g.id FROM acl_groups g
                   JOIN acl_group_permissions gp ON gp.group_id = g.id
                   JOIN acl_permissions p ON p.id = gp.permission_id AND p.permission_code = :c
                  WHERE g.is_active = 1 AND g.group_name NOT IN ('administrator', 'cyber_tprm', 'auditor')",
                [':c' => self::PERM_POSTURE_VIEW]
            ), 'id'));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Active users who may approve posture waiver requests and see every
     * tenant: super admins, the administrator group, and full-view users
     * (administrator / cyber_tprm / auditor) holding posture.waiver_approve.
     * Tenant-scoped approvers are left out of the email so a notice never names
     * a check outside their tenants. [['id','email','full_name'], ...]
     */
    public function postureWaiverApprovers(): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT DISTINCT u.id, u.email, u.full_name FROM users u
                  WHERE u.is_active = 1 AND u.email <> ''
                    AND (u.is_super_admin = 1
                         OR EXISTS (SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id AND g.is_active = 1
                                     WHERE ug.user_id = u.id AND g.group_name = 'administrator')
                         OR (EXISTS (SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id AND g.is_active = 1
                                      WHERE ug.user_id = u.id AND g.group_name IN ('cyber_tprm', 'auditor'))
                             AND EXISTS (SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id AND g.is_active = 1
                                           JOIN acl_group_permissions gp ON gp.group_id = g.id
                                           JOIN acl_permissions p ON p.id = gp.permission_id AND p.permission_code = :c
                                          WHERE ug.user_id = u.id)))
                  ORDER BY u.id",
                [':c' => self::PERM_WAIVER_APPROVE]
            );
        } catch (Throwable $e) {
            error_log('postureWaiverApprovers failed: ' . $e->getMessage());
            return [];
        }
        return array_values(array_filter($rows, fn($r) => filter_var((string)$r['email'], FILTER_VALIDATE_EMAIL)));
    }

    /** Key that identifies one connected tenant: integration type + Grip tenant id. */
    public static function postureTenantKey(?string $integrationType, ?string $tenantId): string
    {
        return (string)$integrationType . '|' . (string)$tenantId;
    }

    /**
     * The connected SaaS tenants (Grip SSPM integrations) present in the
     * posture mirror, keyed by postureTenantKey(), with a display name and
     * check counts. These are the only tenants a Posture Management grant may name.
     */
    public function connectedPostureTenants(): array
    {
        $out = [];
        try {
            $rows = $this->db->fetchAll(
                "SELECT COALESCE(integration_type, '') AS integration_type, tenant_id, MAX(tenant_name) AS tenant_name,
                        COUNT(*) AS checks, SUM(status = 'Fail') AS failing
                   FROM shadow_saas_grip_posture_checks
                  WHERE tenant_id IS NOT NULL AND tenant_id <> ''
                  GROUP BY COALESCE(integration_type, ''), tenant_id"
            );
        } catch (Throwable $e) {
            error_log('connectedPostureTenants failed: ' . $e->getMessage());
            return [];
        }
        foreach ($rows as $r) {
            $k = self::postureTenantKey($r['integration_type'], $r['tenant_id']);
            $out[$k] = [
                'key'              => $k,
                'integration_type' => (string)$r['integration_type'],
                'tenant_id'        => (string)$r['tenant_id'],
                'tenant_name'      => (string)($r['tenant_name'] ?? ''),
                'checks'           => (int)$r['checks'],
                'failing'          => (int)$r['failing'],
            ];
        }
        uasort($out, fn($a, $b) => strnatcasecmp($a['tenant_name'] ?: $a['tenant_id'], $b['tenant_name'] ?: $b['tenant_id']));
        return $out;
    }

    /** Tenant keys granted to one user (may include tenants no longer connected). */
    public function postureTenantGrants(int $userId): array
    {
        try {
            $rows = $this->db->fetchAll(
                'SELECT integration_type, tenant_id FROM shadow_saas_posture_tenant_access WHERE user_id = :u',
                [':u' => $userId]
            );
        } catch (Throwable $e) {
            error_log('postureTenantGrants failed: ' . $e->getMessage());
            return [];
        }
        return array_map(fn($r) => self::postureTenantKey($r['integration_type'], $r['tenant_id']), $rows);
    }

    /** Every user's granted tenant keys: [user_id => [key, ...]]. */
    public function allPostureTenantGrants(): array
    {
        $out = [];
        try {
            foreach ($this->db->fetchAll('SELECT user_id, integration_type, tenant_id FROM shadow_saas_posture_tenant_access') as $r) {
                $out[(int)$r['user_id']][] = self::postureTenantKey($r['integration_type'], $r['tenant_id']);
            }
        } catch (Throwable $e) {
            error_log('allPostureTenantGrants failed: ' . $e->getMessage());
        }
        return $out;
    }

    /**
     * Replace a user's tenant grants. Posted keys are only a UI hint: each must
     * name a tenant currently present in the posture mirror, anything else is
     * dropped. Returns ['added' => [...], 'removed' => [...]] as tenant labels
     * for the audit log.
     */
    public function setPostureTenantGrants(int $userId, array $keys, ?int $grantedBy): array
    {
        $connected = $this->connectedPostureTenants();
        $want = [];
        foreach ($keys as $k) {
            $k = (string)$k;
            if (isset($connected[$k])) $want[$k] = $connected[$k];
        }
        $have = array_flip($this->postureTenantGrants($userId));
        $added = $removed = [];
        $this->db->beginTransaction();
        try {
            foreach (array_diff_key($have, $want) as $k => $_) {
                [$type, $tid] = explode('|', $k, 2) + [1 => ''];
                $this->db->query(
                    'DELETE FROM shadow_saas_posture_tenant_access WHERE user_id = :u AND integration_type = :t AND tenant_id = :i',
                    [':u' => $userId, ':t' => $type, ':i' => $tid]
                );
                $removed[] = $k;
            }
            foreach (array_diff_key($want, $have) as $k => $t) {
                $this->db->query(
                    'INSERT INTO shadow_saas_posture_tenant_access (user_id, integration_type, tenant_id, tenant_name, granted_by)
                     VALUES (:u, :t, :i, :n, :b)',
                    [':u' => $userId, ':t' => $t['integration_type'], ':i' => $t['tenant_id'], ':n' => $t['tenant_name'] ?: null, ':b' => $grantedBy ?: null]
                );
                $added[] = $t['tenant_name'] !== '' ? $t['tenant_name'] . ' (' . $t['integration_type'] . ')' : $k;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return ['added' => $added, 'removed' => $removed];
    }

    /**
     * Product family of an SSPM integration type or an ITDR threat source, so
     * the two can be matched: "Microsoft 365" and "AzureAD API" are both
     * 'microsoft'. Unknown names fall back to their first word.
     */
    public static function sspmFamily(?string $name): string
    {
        $n = strtolower(trim((string)$name));
        if ($n === '') return '';
        $map = [
            'microsoft'   => '/microsoft|azure|entra|\bo365\b|office ?365|\baad\b|exchange|sharepoint|teams|defender|onedrive/',
            'google'      => '/google|\bgw\b|g ?suite|workspace|gmail/',
            'okta'        => '/okta/',
            'salesforce'  => '/salesforce|sfdc/',
            'github'      => '/github/',
            'crowdstrike' => '/crowdstrike|falcon/',
            'servicenow'  => '/servicenow|service ?now/',
            'rubrik'      => '/rubrik/',
            'slack'       => '/slack/',
            'zoom'        => '/zoom/',
            'box'         => '/\bbox\b/',
            'dropbox'     => '/dropbox/',
            'atlassian'   => '/atlassian|jira|confluence/',
            'aws'         => '/\baws\b|amazon web services/',
        ];
        foreach ($map as $fam => $re) if (preg_match($re, $n)) return $fam;
        return preg_split('/[^a-z0-9]+/', $n, -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';
    }

    /**
     * Attribute ITDR threats to connected tenants. Grip threats carry no tenant
     * id, only a source (e.g. "AzureAD API"), so a threat belongs to a tenant
     * only when EXACTLY ONE connected tenant shares the source's product family.
     * With two tenants of one family the threat is unattributable and a scoped
     * user does not see it (never over-grant).
     * Returns the threats a scoped user may see, each with 'tenant_key' set.
     */
    public function scopeThreatsToTenants(array $threats, array $scopeKeys): array
    {
        $byFamily = [];
        foreach ($this->connectedPostureTenants() as $k => $t) $byFamily[self::sspmFamily($t['integration_type'])][] = $k;
        $out = [];
        foreach ($threats as $t) {
            $fam = self::sspmFamily((string)($t['source'] ?? ''));
            $cands = $fam !== '' ? ($byFamily[$fam] ?? []) : [];
            if (count($cands) !== 1 || !in_array($cands[0], $scopeKeys, true)) continue;
            $t['tenant_key'] = $cands[0];
            $out[] = $t;
        }
        return $out;
    }

    /**
     * Figures for the dashboard's Posture Management card, over the checks in
     * $scope (null = every tenant; array = granted tenant keys). Same score as
     * the posture page: Pass / (Pass + Fail), waived checks left out.
     * Returns ['score','pass','fail','high_fail','tenants','pending'] or null
     * when there are no checks in scope. 'pending' = waiver requests awaiting
     * approval on those checks.
     */
    public function postureDashboardSummary(?array $scope): ?array
    {
        try {
            $rows = $this->db->fetchAll('SELECT uuid, status, severity, waived_findings, unwaived_findings, integration_type, tenant_id FROM shadow_saas_grip_posture_checks');
        } catch (Throwable $e) {
            error_log('postureDashboardSummary failed: ' . $e->getMessage());
            return null;
        }
        $pass = $fail = $highFail = 0;
        $tenants = [];
        $uuids = [];
        foreach ($rows as $r) {
            $k = self::postureTenantKey($r['integration_type'] ?? '', $r['tenant_id'] ?? '');
            if ($scope !== null && !in_array($k, $scope, true)) continue;
            $uuids[] = (string)$r['uuid'];
            $tenants[$k] = true;
            $st = self::effectivePostureStatus($r);
            if ($st === 'Pass') $pass++;
            if ($st === 'Fail') { $fail++; if (($r['severity'] ?? '') === 'High') $highFail++; }
        }
        if (!$uuids) return null;
        $pending = 0;
        try {
            foreach ($this->db->fetchAll("SELECT check_uuid FROM shadow_saas_posture_waiver_requests WHERE status = 'pending'") as $p) {
                if (in_array((string)$p['check_uuid'], $uuids, true)) $pending++;
            }
        } catch (Throwable $e) {}
        return [
            'score'     => ($pass + $fail) > 0 ? (int)round(100 * $pass / ($pass + $fail)) : 0,
            'pass'      => $pass,
            'fail'      => $fail,
            'high_fail' => $highFail,
            'tenants'   => count($tenants),
            'pending'   => $pending,
        ];
    }

    /** Drop every tenant grant of a user (they left the Posture Management group). */
    public function clearPostureTenantGrants(int $userId): int
    {
        try {
            return $this->db->query('DELETE FROM shadow_saas_posture_tenant_access WHERE user_id = :u', [':u' => $userId])->rowCount();
        } catch (Throwable $e) {
            error_log('clearPostureTenantGrants failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Posture visibility for the signed-in user: null = every tenant (admin,
     * cyber_tprm, auditor); an array of tenant keys = a user holding posture.view
     * (the Posture Management group, or a custom group given it) limited to the
     * tenants granted to them (possibly none). false = no posture access at all.
     * posture.view only counts while Grip is enabled.
     *
     * @return array|null|false
     */
    public function postureScopeForCurrentUser()
    {
        $acl = ACL::getInstance();
        if (Session::getInstance()->get('is_super_admin') || $acl->hasGroup(self::POSTURE_FULL_GROUPS)) return null;
        if (!$this->isEnabled() || !$acl->hasPermission(self::PERM_POSTURE_VIEW)) return false;
        $uid = (int)(Auth::getInstance()->getUser()['id'] ?? 0);
        return $uid > 0 ? $this->postureTenantGrants($uid) : [];
    }
}
