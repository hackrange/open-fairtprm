<?php
/**
 * Handing a departed person's unassigned records to someone else, or closing them as not needed.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Each item is taken under a row lock and only while it is still unassigned. The record is changed only when it is
 * still in the state the departure left it (column still empty, still naming the departed person, vendor or action
 * still there and open); otherwise the item is closed as "changed since" and nothing is written to the record.
 * The new person must be active, not departed, and allowed to hold that kind of record (see Items::items()).
 */
trait UserDepartureReassign
{
    /** May $uid hold items of this kind? */
    public function eligible(int $uid, string $item): bool
    {
        $it = self::items()[$item] ?? null;
        if (!$it) return false;
        $u = $this->db->fetchOne("SELECT id, is_active, is_admin, is_super_admin, departed_at FROM users WHERE id = :id", [':id' => $uid]);
        if (!$u || !(int)$u['is_active'] || $u['departed_at'] !== null) return false;
        if ($it['groups'] === null || (int)$u['is_super_admin']) return true;
        if ((int)$u['is_admin'] && in_array('administrator', $it['groups'], true)) return true;
        $ph = implode(',', array_fill(0, count($it['groups']), '?'));
        return (bool)$this->db->fetchOne("SELECT 1 AS x FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
            WHERE ug.user_id = ? AND g.is_active = 1 AND g.group_name IN ($ph)", array_merge([$uid], $it['groups']));
    }

    /** People who can take items over: active, not departed. */
    public function people(): array
    {
        return $this->db->fetchAll("SELECT id, full_name, username FROM users WHERE is_active = 1 AND departed_at IS NULL
            ORDER BY COALESCE(NULLIF(full_name, ''), username)");
    }

    /**
     * Reassign items to $to. Returns ['done' => n, 'changed' => n, 'refused' => n]; refused items (the person may not
     * hold them) stay unassigned. Every item reassigned or closed is written to the ledger and to the audit log.
     */
    public function reassign(int $byId, array $itemIds, int $to, string $note = ''): array
    {
        $this->mustManage($byId);
        $itemIds = array_slice(array_values(array_unique(array_filter(array_map('intval', $itemIds), fn($x) => $x > 0))), 0, self::BATCH_MAX);
        if (!$itemIds) throw new InvalidArgumentException('admin_handover.err_none');
        $person = $this->db->fetchOne("SELECT id, is_active, departed_at FROM users WHERE id = :id", [':id' => $to]);
        if (!$person || !(int)$person['is_active'] || $person['departed_at'] !== null) throw new InvalidArgumentException('admin_handover.err_person');
        $note = mb_substr(trim($note), 0, self::NOTE_MAX);
        $out = ['done' => 0, 'changed' => 0, 'refused' => 0];
        $log = [];
        foreach ($itemIds as $iid) {
            $this->db->beginTransaction();
            try {
                $i = $this->db->fetchOne("SELECT * FROM user_handover_items WHERE id = :id FOR UPDATE", [':id' => $iid]);
                if (!$i || $i['status'] !== 'unassigned') { $this->db->rollback(); continue; }
                if ((int)$i['former_user_id'] === $to || !$this->eligible($to, (string)$i['item'])) {
                    $this->db->rollback(); $out['refused']++; continue;
                }
                $ok = $this->giveTo($i, $to, $byId);
                $this->db->query("UPDATE user_handover_items SET status = :s, reassigned_to = :t, reassigned_by = :b, reassigned_at = :at, note = :n
                    WHERE id = :id", [':s' => $ok ? 'reassigned' : 'changed', ':t' => $ok ? $to : null, ':b' => $byId, ':at' => self::now(),
                    ':n' => $ok ? ($note ?: null) : 'admin_handover.note_changed', ':id' => $iid]);
                $this->db->commit();
                $out[$ok ? 'done' : 'changed']++;
                $log[] = ['item' => $iid, 'kind' => $i['item'], 'record' => $i['record_id'] !== null ? (int)$i['record_id'] : null, 'ok' => $ok];
            } catch (Throwable $e) {
                $this->db->rollback();
                throw $e;
            }
        }
        if ($log) Auth::recordEvent($byId, 'user_handover_reassigned', 'user_handover_items', null, ['to' => $to, 'note' => $note, 'items' => $log]);
        return $out;
    }

    /** Close unassigned items as not needed (with a note); the record itself is not changed. */
    public function dismiss(int $byId, array $itemIds, string $note): int
    {
        $this->mustManage($byId);
        $note = trim($note);
        if (mb_strlen($note) < self::NOTE_MIN) throw new InvalidArgumentException('admin_handover.err_note');
        $itemIds = array_slice(array_values(array_unique(array_filter(array_map('intval', $itemIds), fn($x) => $x > 0))), 0, self::BATCH_MAX);
        if (!$itemIds) throw new InvalidArgumentException('admin_handover.err_none');
        $ph = implode(',', array_fill(0, count($itemIds), '?'));
        $n = $this->db->query("UPDATE user_handover_items SET status = 'dismissed', reassigned_by = ?, reassigned_at = ?, note = ?
            WHERE status = 'unassigned' AND id IN ($ph)", array_merge([$byId, self::now(), mb_substr($note, 0, self::NOTE_MAX)], $itemIds))->rowCount();
        if ($n) Auth::recordEvent($byId, 'user_handover_dismissed', 'user_handover_items', null, ['items' => $itemIds, 'note' => $note]);
        return $n;
    }

    /** Write $to into the record; false when the record is no longer as the departure left it. */
    private function giveTo(array $i, int $to, int $byId): bool
    {
        $it = self::items()[$i['item']] ?? null;
        if (!$it) return false;
        $rid = $i['record_id'] !== null ? (int)$i['record_id'] : 0;
        $former = (int)$i['former_user_id'];
        $snap = json_decode((string)$i['snapshot'], true) ?: [];
        switch ($it['kind']) {
            case 'clear':
                return $this->db->query("UPDATE {$it['table']} SET {$it['col']} = :t WHERE id = :id AND {$it['col']} IS NULL",
                    [':t' => $to, ':id' => $rid])->rowCount() > 0;
            case 'keep':
                return $this->db->query("UPDATE {$it['table']} SET {$it['col']} = :t WHERE id = :id AND {$it['col']} = :f",
                    [':t' => $to, ':id' => $rid, ':f' => $former])->rowCount() > 0;
            case 'json':
                $a = $this->db->fetchOne("SELECT assignees FROM vendor_scheduled_actions WHERE id = :id AND status IN ('pending', 'in_progress', 'problem')
                    FOR UPDATE", [':id' => $rid]);
                if (!$a) return false;
                $list = self::idList($a['assignees']);
                if (!in_array($to, $list, true)) $list[] = $to;
                $this->db->query("UPDATE vendor_scheduled_actions SET assignees = :a WHERE id = :id", [':a' => json_encode(array_values($list)), ':id' => $rid]);
                return true;
        }
        if ($i['item'] === 'vendor_stakeholder') {
            $req = (int)($snap['request_id'] ?? 0);
            if (!$req || !$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id", [':id' => $req])) return false;
            $role = in_array($snap['role'] ?? '', ['owner', 'stakeholder', 'reviewer', 'alternate'], true) ? $snap['role'] : 'stakeholder';
            if ($role === 'owner' && $this->db->fetchOne("SELECT id FROM vendor_onboarding_stakeholders WHERE request_id = :r AND role = 'owner'", [':r' => $req])) {
                return false;
            }
            // Already on the vendor: nothing to add, and the vendor is covered.
            if ($this->db->fetchOne("SELECT id FROM vendor_onboarding_stakeholders WHERE request_id = :r AND user_id = :u", [':r' => $req, ':u' => $to])) {
                return true;
            }
            $this->db->query("INSERT INTO vendor_onboarding_stakeholders (request_id, user_id, role, assigned_by) VALUES (:r, :u, :ro, :b)",
                [':r' => $req, ':u' => $to, ':ro' => $role, ':b' => $byId]);
            return true;
        }
        if ($i['item'] === 'posture_tenant') {
            $type = (string)($snap['integration_type'] ?? '');
            $tid = (string)($snap['tenant_id'] ?? '');
            if ($type === '' || $tid === '') return false;
            if ($this->db->fetchOne("SELECT 1 AS x FROM shadow_saas_posture_tenant_access WHERE user_id = :u AND integration_type = :t AND tenant_id = :i",
                [':u' => $to, ':t' => $type, ':i' => $tid])) return true;
            $this->db->query("INSERT INTO shadow_saas_posture_tenant_access (user_id, integration_type, tenant_id, tenant_name, granted_by, granted_at)
                VALUES (:u, :t, :i, :n, :b, :at)", [':u' => $to, ':t' => $type, ':i' => $tid, ':n' => $snap['tenant_name'] ?? null, ':b' => $byId,
                ':at' => self::now()]);
            return true;
        }
        return false;
    }
}
