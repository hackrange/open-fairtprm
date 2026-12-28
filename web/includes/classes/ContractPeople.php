<?php
/**
 * CLM: who can be chosen in a people field of the contract pages, and the search behind it.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One rule per role, as SQL, used by the type-ahead (api/contract-people-search.php) and by the candidate lists the
 * save checks use, so what a field offers and what the server accepts cannot drift apart. The search runs in the
 * database: a page never loads the whole user list, however many accounts there are.
 */
class ContractPeople
{
    const LIMIT = 15;
    /** What a people field can ask for. 'ref' names the approval rule or the open duty. */
    const ROLES = ['access', 'read', 'delegate', 'approver', 'rule', 'duty', 'legal_owner', 'procurement_owner', 'rule_setting', 'handoff', 'obligation'];

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    /** SQL on users u, fixed text only: active users of this kind (any, named, approver, legal_owner, procurement, procurement_owner). */
    public static function kindSql(string $kind): string
    {
        $ent = ContractPolicy::preset() === 'enterprise';
        $in = fn(array $g) => "EXISTS (SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
                                WHERE ug.user_id = u.id AND g.is_active = 1 AND g.group_name IN ('" . implode("','", $g) . "'))";
        $owner = $ent ? $in(['legal']) : '(u.is_admin = 1 OR ' . $in(['legal', 'administrator']) . ')';
        $approver = $ent ? $in(['legal', 'procurement', 'cyber_tprm'])
                         : '(u.is_admin = 1 OR u.is_super_admin = 1 OR ' . $in(ContractApprovalService::GROUPS) . ')';
        $who = match ($kind) {
            'any' => '1 = 1',
            // Someone the legal side asks by name, a business owner for example. Auditors only read, and in the enterprise
            // preset an administrator account alone still does not make an approver.
            'named' => "($approver OR NOT (u.is_admin = 1 OR u.is_super_admin = 1 OR " . $in(['administrator', 'auditor']) . '))',
            // Enterprise preset: an administrator account alone does not make someone an approver or an owner.
            'approver' => $approver,
            'legal_owner' => $owner,
            'procurement' => $in(['procurement']),
            'procurement_owner' => '(' . $in(['procurement']) . " OR $owner)",
        };
        return "u.is_active = 1 AND $who";
    }

    /** Everyone of a kind, for the checks made when a choice is saved: id => row. $ids: only these people. */
    public static function all(Database $db, string $kind, ?array $ids = null): array
    {
        $out = [];
        if ($ids === []) return [];
        $only = $ids === null ? '' : ' AND u.id IN (' . implode(',', array_map('intval', $ids)) . ')';
        foreach ($db->fetchAll('SELECT u.id, u.full_name, u.username, u.email FROM users u WHERE ' . self::kindSql($kind) . $only . ' ORDER BY u.full_name, u.username') as $r) $out[(int)$r['id']] = $r;
        return $out;
    }

    /** May $c use this field? The same people who see the form that holds it. $k: the contract, null on New contract. */
    public function allowed(array $c, string $role, ?array $k): bool
    {
        if (!in_array($role, self::ROLES, true) || empty($c['uid'])) return false;
        if ($role === 'rule_setting') return $k === null && ContractAccessService::mayConfigure($c);
        $legal = ContractService::isLegalSide($c);
        if ($k === null) {
            return ContractService::canIntake($c) && ($role === 'legal_owner' ? $legal : ($role === 'procurement_owner' && ContractRenewalService::canManage($c)));
        }
        if (!ContractPolicy::sees($this->db, $c, $k)) return false;
        // Temporary read access, and an imported contract not activated yet, change nothing: no field to fill.
        if (!empty($k['inactive']) || ContractPolicy::readOnly($this->db, $c, $k)) return false;
        return match ($role) {
            'read' => ContractAccessService::mayDelegateRead($c),
            'procurement_owner' => ContractRenewalService::canManage($c),
            default => $legal,
        };
    }

    /** The people a field offers for this text, best match first. An empty text matches everyone (used to ask "is there anyone?"). */
    public function find(array $c, string $role, string $q, ?array $k, int $ref = 0, int $limit = self::LIMIT): array
    {
        $kind = ['access' => 'any', 'read' => 'any', 'obligation' => 'any', 'delegate' => 'procurement', 'handoff' => 'procurement', 'approver' => 'named', 'rule' => 'approver', 'rule_setting' => 'approver',
                 'legal_owner' => 'legal_owner', 'procurement_owner' => 'procurement_owner'][$role] ?? '';
        $cid = (int)($k['id'] ?? 0); $p = []; $more = [];
        if ($role === 'access') {
            $more[] = "u.id <> :own AND NOT EXISTS (SELECT 1 FROM contract_access_grants x WHERE x.contract_id = :cid AND x.user_id = u.id AND x.kind <> 'read'
                        AND x.revoked_at IS NULL AND (x.expires_at IS NULL OR x.expires_at > UTC_TIMESTAMP()))";
            $p += [':own' => (int)($k['legal_owner_id'] ?? 0), ':cid' => $cid];
        } elseif ($role === 'read') {
            $more[] = "u.id <> :me AND NOT EXISTS (SELECT 1 FROM contract_access_grants x WHERE x.contract_id = :cid AND x.user_id = u.id AND x.kind = 'read'
                        AND x.revoked_at IS NULL AND (x.expires_at IS NULL OR x.expires_at > UTC_TIMESTAMP()))";
            $p += [':me' => (int)$c['uid'], ':cid' => $cid];
        } elseif ($role === 'delegate') {
            $more[] = 'NOT EXISTS (SELECT 1 FROM contract_delegations d WHERE d.contract_id = :cid AND d.user_id = u.id AND d.revoked_at IS NULL)';
            $p[':cid'] = $cid;
        } elseif ($role === 'approver') {
            $more[] = 'u.id <> :me';
            $p[':me'] = (int)$c['uid'];
        } elseif ($role === 'rule') {
            $rule = $k ? (array_column((new ContractApprovalRouting($this->db))->matched($k), null, 'id')[$ref] ?? null) : null;
            if (!$rule) return [];
            $more[] = 'u.id <> :me';
            $p[':me'] = (int)$c['uid'];
            if ($rule['approver_user_id'] !== null) { $more[] = 'u.id = :one'; $p[':one'] = (int)$rule['approver_user_id']; }
            elseif (!in_array((string)$rule['approver_group'], ContractApprovalRouting::groups(), true)) return [];
            else {
                $more[] = 'EXISTS (SELECT 1 FROM user_acl_groups rg JOIN acl_groups gg ON gg.id = rg.group_id WHERE rg.user_id = u.id AND gg.is_active = 1 AND gg.group_name = :grp)';
                $p[':grp'] = (string)$rule['approver_group'];
            }
        } elseif ($role === 'duty') {
            $t = $this->db->fetchOne("SELECT kind, ref_id, former_user_id FROM contract_identity_tasks WHERE id = :id AND contract_id = :c AND status = 'open'", [':id' => $ref, ':c' => $cid]);
            $kind = ['approval' => 'approver', 'legal_owner' => 'legal_owner', 'procurement_owner' => 'procurement_owner'][$t['kind'] ?? ''] ?? '';
            if (!$kind) return [];
            $more[] = 'u.id <> :old';
            $p[':old'] = (int)$t['former_user_id'];
            if ($t['kind'] === 'approval') {
                // Not the person who asked, and nobody who already has a part in that approval.
                $more[] = 'NOT EXISTS (SELECT 1 FROM contract_approvals a JOIN contract_approval_packages ap ON ap.id = a.package_id JOIN contract_approvals o ON o.package_id = ap.id
                            WHERE a.id = :ap AND (ap.requested_by = u.id OR o.user_id = u.id))';
                $p[':ap'] = (int)$t['ref_id'];
            }
        }
        if ($role === 'obligation') $more[] = ContractObligations::NO_AUDITOR;
        if ($role === 'obligation' && !empty($k['restricted'])) {
            // The owner of an obligation learns what the contract asks: on a restricted one only people who can open it.
            $more[] = "(u.id = :own OR EXISTS (SELECT 1 FROM contract_access_grants x WHERE x.contract_id = :cid AND x.user_id = u.id
                        AND x.revoked_at IS NULL AND (x.expires_at IS NULL OR x.expires_at > UTC_TIMESTAMP())))";
            $p += [':own' => (int)($k['legal_owner_id'] ?? 0), ':cid' => $cid];
        }
        if ($kind === '') return [];
        $order = 'u.full_name, u.username';
        $like = fn(string $w) => addcslashes(mb_strtolower($w), '\\%_');
        // Every word must be found, in any order: "legal mary" finds Mary Legal.
        foreach (array_slice(preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $i => $w) {
            $more[] = "(LOWER(COALESCE(u.full_name, '')) LIKE :n$i OR LOWER(u.username) LIKE :u$i OR LOWER(COALESCE(u.email, '')) LIKE :e$i)";
            $p[":n$i"] = $p[":u$i"] = $p[":e$i"] = '%' . $like($w) . '%';
        }
        if (trim($q) !== '') { $order = "(LOWER(COALESCE(u.full_name, '')) LIKE :first) DESC, $order"; $p[':first'] = $like(trim($q)) . '%'; }
        return $this->db->fetchAll('SELECT u.id, u.full_name, u.username, u.email FROM users u WHERE ' . implode(' AND ', array_merge([self::kindSql($kind)], $more))
            . " ORDER BY $order LIMIT " . max(1, min(50, $limit)), $p);
    }

    /** Is there anyone to choose at all? */
    public function any(array $c, string $role, ?array $k, int $ref = 0): bool
    {
        return (bool)$this->find($c, $role, '', $k, $ref, 1);
    }

    /** The name to show for a stored user id; '' when there is none. */
    public function name(int $id): string
    {
        $u = $id > 0 ? $this->db->fetchOne('SELECT full_name, username FROM users WHERE id = :id', [':id' => $id]) : null;
        return $u ? (string)($u['full_name'] ?: $u['username']) : '';
    }
}
