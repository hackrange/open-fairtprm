<?php
/**
 * What a departed person was responsible for, and how each kind is let go and given to someone else.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every entry names the table, the column that holds the person and how it is released:
 *   clear  the column is emptied (the record shows as unassigned); reassigning fills it if it is still empty.
 *   keep   the column cannot be empty: it keeps naming the departed person until someone is assigned.
 *   row    an access row (vendor stakeholder, Posture tenant) is removed; reassigning adds it for the new person.
 *   json   the person is taken out of a list of assignees; reassigning adds the new person to it.
 * Closed work (done tasks, accepted evidence, closed findings) is history and is never touched: only open work and
 * standing responsibilities (owners, approvers, leads) are released. 'groups' limits who may take the item over to
 * the people the page that assigns it would offer; null means any active person.
 * Contract duties are not listed here: ContractIdentityService has its own handover queue for them.
 */
trait UserDepartureItems
{
    private static function grcWork(): array { return ['administrator', 'cyber_grc', 'grc_contributors']; }
    private static function grcOwn(): array { return ['administrator', 'cyber_grc']; }

    /** The catalog of releasable items, keyed by item name. */
    public static function items(): array
    {
        $open = function (string $t, string $col, string $label, string $statuses, string $area, array $groups, string $kind = 'clear', string $role = "''"): array {
            $where = $statuses === '' ? '' : " AND status IN ($statuses)";
            return ['area' => $area, 'kind' => $kind, 'table' => $t, 'col' => $col, 'groups' => $groups,
                'select' => "SELECT id, $label AS label, $role AS role FROM $t WHERE $col = :u$where"];
        };
        return [
            'vendor_requester' => ['area' => 'vendors', 'kind' => 'keep', 'table' => 'vendor_onboarding_requests', 'col' => 'created_by',
                'groups' => null, 'select' => "SELECT id, vendor_name AS label, '' AS role FROM vendor_onboarding_requests WHERE created_by = :u"],
            'vendor_stakeholder' => ['area' => 'vendors', 'kind' => 'row', 'table' => 'vendor_onboarding_stakeholders', 'col' => 'user_id',
                'groups' => null, 'select' => "SELECT s.id, v.vendor_name AS label, COALESCE(s.role, 'stakeholder') AS role
                    FROM vendor_onboarding_stakeholders s JOIN vendor_onboarding_requests v ON v.id = s.request_id WHERE s.user_id = :u"],
            'vendor_action' => ['area' => 'vendors', 'kind' => 'json', 'table' => 'vendor_scheduled_actions', 'col' => 'assignees',
                'groups' => ['cyber_tprm'], 'select' => "SELECT a.id, CONCAT(v.vendor_name, ': ', a.action) AS label, '' AS role, a.assignees AS list
                    FROM vendor_scheduled_actions a JOIN vendor_onboarding_requests v ON v.id = a.request_id
                    WHERE a.status IN ('pending', 'in_progress', 'problem') AND a.assignees LIKE :like"],
            'cyber_todo' => $open('cyber_todo_activities', 'assigned_to', 'title', "'open', 'in_progress', 'deferred'", 'cyber', ['administrator', 'cyber_tprm']),
            'grc_task' => $open('grc_assessment_tasks', 'assigned_to', 'title', "'open', 'in_progress', 'blocked'", 'grc', self::grcWork()),
            'grc_assignment' => $open('grc_assessment_assignments', 'assigned_to', "CONCAT('#', assessment_id)", "'assigned', 'in_progress'", 'grc',
                self::grcWork(), 'keep', "COALESCE(role, '')"),
            'grc_evidence' => $open('grc_evidence_requests', 'assigned_to', 'title', "'pending', 'in_progress'", 'grc', self::grcWork()),
            'grc_audit_evidence' => $open('grc_audit_evidence_requests', 'assigned_to', 'LEFT(description, 200)', "'requested', 'in_progress'", 'grc', self::grcWork()),
            'grc_finding' => $open('grc_audit_findings', 'assigned_to', 'title', "'open', 'in_remediation'", 'grc', self::grcWork()),
            'grc_remediation' => $open('grc_remediation_plans', 'assigned_to', 'title', "'open', 'in_progress', 'overdue'", 'grc', self::grcWork()),
            'grc_maturity' => $open('grc_maturity_targets', 'assigned_to', "CONCAT('#', domain_id)", "'not_started', 'in_progress', 'at_risk'", 'grc', self::grcWork()),
            'grc_policy_review' => ['area' => 'grc', 'kind' => 'clear', 'table' => 'grc_policy_review_schedule', 'col' => 'reviewer_user_id',
                'groups' => self::grcOwn(), 'select' => "SELECT r.id, COALESCE(p.title, CONCAT('#', r.policy_id)) AS label, '' AS role
                    FROM grc_policy_review_schedule r LEFT JOIN grc_policies p ON p.id = r.policy_id
                    WHERE r.reviewer_user_id = :u AND r.status IN ('pending', 'in_progress', 'overdue')"],
            'grc_control_owner' => $open('grc_internal_controls', 'owner_user_id', 'title', '', 'grc', self::grcOwn()),
            'grc_policy_owner' => $open('grc_policies', 'owner_user_id', 'title', '', 'grc', self::grcOwn()),
            'grc_policy_approver' => $open('grc_policies', 'approver_user_id', 'title', '', 'grc', self::grcOwn()),
            'grc_risk_owner' => $open('grc_risk_register', 'owner_user_id', 'title', '', 'grc', self::grcOwn()),
            'grc_audit_lead' => ['area' => 'grc', 'kind' => 'clear', 'table' => 'grc_audits', 'col' => 'lead_auditor_user_id', 'groups' => self::grcOwn(),
                'select' => "SELECT id, title AS label, '' AS role FROM grc_audits WHERE lead_auditor_user_id = :u AND status <> 'closed'"],
            'posture_tenant' => ['area' => 'posture', 'kind' => 'row', 'table' => 'shadow_saas_posture_tenant_access', 'col' => 'user_id',
                'groups' => ['posture_management'], 'select' => "SELECT NULL AS id, COALESCE(NULLIF(tenant_name, ''), tenant_id) AS label,
                    integration_type AS role, integration_type, tenant_id, tenant_name, granted_by, granted_at
                    FROM shadow_saas_posture_tenant_access WHERE user_id = :u"],
        ];
    }

    /** Write every item of $userId to the ledger and let it go. Runs inside depart()'s transaction. */
    private function releaseAll(int $departureId, int $userId): array
    {
        $count = [];
        foreach (self::items() as $name => $it) {
            $args = [':u' => $userId];
            if ($it['kind'] === 'json') $args = [':like' => '%' . $userId . '%'];
            foreach ($this->db->fetchAll($it['select'], $args) as $r) {
                $snap = null;
                if ($it['kind'] === 'json') {
                    $list = self::idList($r['list'] ?? '');
                    if (!in_array($userId, $list, true)) continue;
                    $rest = array_values(array_diff($list, [$userId]));
                    $this->db->query("UPDATE vendor_scheduled_actions SET assignees = :a WHERE id = :id",
                        [':a' => $rest ? json_encode($rest) : null, ':id' => (int)$r['id']]);
                } elseif ($it['kind'] === 'clear') {
                    $this->db->query("UPDATE {$it['table']} SET {$it['col']} = NULL WHERE id = :id AND {$it['col']} = :u",
                        [':id' => (int)$r['id'], ':u' => $userId]);
                } elseif ($name === 'vendor_stakeholder') {
                    $snap = $this->db->fetchOne("SELECT request_id, role, assigned_by, assigned_at FROM vendor_onboarding_stakeholders WHERE id = :id",
                        [':id' => (int)$r['id']]);
                    $this->db->query("DELETE FROM vendor_onboarding_stakeholders WHERE id = :id", [':id' => (int)$r['id']]);
                } elseif ($name === 'posture_tenant') {
                    $snap = ['integration_type' => $r['integration_type'], 'tenant_id' => $r['tenant_id'], 'tenant_name' => $r['tenant_name'],
                        'granted_by' => $r['granted_by'], 'granted_at' => $r['granted_at']];
                    $this->db->query("DELETE FROM shadow_saas_posture_tenant_access WHERE user_id = :u AND integration_type = :t AND tenant_id = :i",
                        [':u' => $userId, ':t' => $r['integration_type'], ':i' => $r['tenant_id']]);
                }
                // A stakeholder seat is recorded by its vendor: the seat row itself is gone.
                $rid = $name === 'vendor_stakeholder' ? (int)($snap['request_id'] ?? 0) : ($r['id'] !== null ? (int)$r['id'] : null);
                $this->ledger($departureId, $userId, $it['area'], $name, $rid,
                    (string)$r['label'], (string)$r['role'], $snap, 'unassigned');
                $count[$it['area']] = ($count[$it['area']] ?? 0) + 1;
            }
        }
        return $count;
    }

    /** Access that ends with the person and is never handed over: it is recorded and revoked. */
    private function revokeAll(int $departureId, int $userId): array
    {
        $n = ['tokens' => 0, 'embed_tokens' => 0, 'sessions' => 0];
        foreach ($this->db->fetchAll("SELECT id, name FROM api_tokens WHERE user_id = :u AND is_active = 1", [':u' => $userId]) as $t) {
            $this->db->query("UPDATE api_tokens SET is_active = 0 WHERE id = :id", [':id' => (int)$t['id']]);
            $this->ledger($departureId, $userId, 'access', 'api_token', (int)$t['id'], (string)$t['name'], '', null, 'revoked');
            $n['tokens']++;
        }
        foreach ($this->db->fetchAll("SELECT id, name FROM embed_tokens WHERE user_id = :u AND is_active = 1", [':u' => $userId]) as $t) {
            $this->db->query("UPDATE embed_tokens SET is_active = 0 WHERE id = :id", [':id' => (int)$t['id']]);
            $this->ledger($departureId, $userId, 'access', 'embed_token', (int)$t['id'], (string)$t['name'], '', null, 'revoked');
            $n['embed_tokens']++;
        }
        $n['sessions'] = $this->db->query("DELETE FROM sessions WHERE user_id = :u", [':u' => $userId])->rowCount();
        return $n;
    }

    private function ledger(int $dep, int $uid, string $area, string $item, ?int $rid, string $label, string $role, ?array $snap, string $status): void
    {
        $this->db->query("INSERT INTO user_handover_items (departure_id, former_user_id, area, item, record_id, label, role, snapshot, status, created_at)
            VALUES (:d, :u, :a, :i, :r, :l, :ro, :s, :st, :at)", [':d' => $dep, ':u' => $uid, ':a' => $area, ':i' => $item, ':r' => $rid,
            ':l' => mb_substr($label, 0, 255), ':ro' => mb_substr($role, 0, 32), ':s' => $snap ? json_encode($snap) : null, ':st' => $status,
            ':at' => self::now()]);
    }

    /** User ids from a JSON list as stored by the scheduled actions form; anything else is ignored. */
    private static function idList($raw): array
    {
        $v = json_decode((string)$raw, true);
        if (!is_array($v)) return [];
        return array_values(array_unique(array_filter(array_map('intval', $v), fn($x) => $x > 0)));
    }
}
