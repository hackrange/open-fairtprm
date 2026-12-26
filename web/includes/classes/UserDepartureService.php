<?php
/**
 * People who leave: removing an account keeps who did and who held what, and hands their records over.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Removing a person (Admin > Users, or a SCIM DELETE from the identity provider) no longer erases the account row.
 * The account becomes "departed": it can never sign in again (password, two-factor secret, administrator flags,
 * groups, sessions and API and embed tokens are taken away), it is hidden from every list of people, its email is
 * cleared and its user name is freed, while the name stays so every record still says who created or approved it.
 *
 * What the person was responsible for (vendors, stakeholder seats, scheduled actions, Cyber and GRC work, owners and
 * approvers, Posture tenants) is written to a permanent handover ledger and becomes unassigned; an administrator
 * then reassigns it, all at once or a few at a time, or closes items that are no longer needed. The ledger is never
 * changed afterwards except to record who took an item over: it keeps who held which record, in which role, and
 * which access was revoked. Contract duties go to the contract handover queue (ContractIdentityService).
 * A plain deactivation (leave, suspension) changes none of this.
 */
require_once __DIR__ . '/UserDeparture/Items.php';
require_once __DIR__ . '/UserDeparture/Reassign.php';

class UserDepartureService
{
    use UserDepartureItems, UserDepartureReassign;

    const BATCH_MAX = 200;
    const NOTE_MIN = 10;
    const NOTE_MAX = 500;
    const AREAS = ['vendors', 'cyber', 'grc', 'posture', 'access'];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function isDeparted(Database $db, int $userId): bool
    {
        try {
            $r = $db->fetchOne("SELECT departed_at FROM users WHERE id = :id", [':id' => $userId]);
            return $r && $r['departed_at'] !== null;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Mark $userId as departed and release everything they held. $source is 'admin' or 'scim'; $byId is the
     * administrator (null for SCIM). With $reassignTo, every released item that person may hold is given to them
     * at once. Calling it again for a departed account changes nothing and returns the first departure.
     */
    public function depart(int $userId, string $source, ?int $byId, int $reassignTo = 0): array
    {
        $source = in_array($source, ['admin', 'scim'], true) ? $source : 'admin';
        if ($byId !== null && $byId === $userId) throw new InvalidArgumentException('admin_handover.err_self');
        $this->db->beginTransaction();
        try {
            $u = $this->db->fetchOne("SELECT * FROM users WHERE id = :id FOR UPDATE", [':id' => $userId]);
            if (!$u) throw new InvalidArgumentException('admin_handover.err_not_found');
            if ($u['departed_at'] !== null) {
                $this->db->rollback();
                $d = $this->db->fetchOne("SELECT id FROM user_departures WHERE user_id = :u ORDER BY id LIMIT 1", [':u' => $userId]);
                return ['departure_id' => $d ? (int)$d['id'] : 0, 'already' => true, 'released' => [], 'reassigned' => null];
            }
            $groups = array_column($this->db->fetchAll("SELECT g.group_name FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
                WHERE ug.user_id = :u ORDER BY g.group_name", [':u' => $userId]), 'group_name');
            $byName = $byId ? $this->db->fetchOne("SELECT COALESCE(NULLIF(full_name, ''), username) AS n FROM users WHERE id = :id", [':id' => $byId]) : null;
            $now = self::now();
            $name = (string)($u['full_name'] ?: $u['username']);
            $this->db->query("INSERT INTO user_departures (user_id, former_name, former_username, source, departed_by, departed_by_name, departed_at, groups_held)
                VALUES (:u, :n, :un, :s, :b, :bn, :at, :g)", [':u' => $userId, ':n' => mb_substr($name, 0, 255), ':un' => (string)$u['username'],
                ':s' => $source, ':b' => $byId, ':bn' => $byName['n'] ?? null, ':at' => $now, ':g' => json_encode($groups)]);
            $dep = (int)$this->db->lastInsertId();
            $released = $this->releaseAll($dep, $userId);
            $revoked = $this->revokeAll($dep, $userId);
            $this->db->query("DELETE FROM user_acl_groups WHERE user_id = :u", [':u' => $userId]);
            (new UserPicture($this->db))->remove($userId);
            // The account stays for history: no way back in, no contact details, user name free for a new account.
            $this->db->query("UPDATE users SET is_active = 0, is_admin = 0, is_super_admin = 0, email = '', email_live = NULL, password_hash = :p,
                totp_enabled = 0, totp_secret = NULL, username = :un, departed_at = :at, departed_by = :b WHERE id = :id",
                [':p' => '!departed:' . bin2hex(random_bytes(16)), ':un' => mb_substr('departed-' . $userId . '-' . $u['username'], 0, 100),
                ':at' => $now, ':b' => $byId, ':id' => $userId]);
            $summary = ['released' => $released, 'revoked' => $revoked, 'groups' => count($groups),
                'was_admin' => (int)$u['is_admin'], 'was_super_admin' => (int)$u['is_super_admin'], 'was_active' => (int)$u['is_active']];
            $this->db->query("UPDATE user_departures SET summary = :s WHERE id = :id", [':s' => json_encode($summary), ':id' => $dep]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
        // Contract duties (approvals, owners, signers, grants) have their own queue; record how many it opened.
        ContractIdentityService::notify($this->db, $userId, $source, $name);
        try {
            $summary['contract_tasks'] = (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM contract_identity_tasks WHERE former_user_id = :u
                AND status = 'open'", [':u' => $userId])['n'] ?? 0);
            $this->db->query("UPDATE user_departures SET summary = :s WHERE id = :id", [':s' => json_encode($summary), ':id' => $dep]);
        } catch (Throwable $e) {
            error_log('user departure contract count: ' . $e->getMessage());
        }
        Auth::recordEvent($byId, 'user_departed', 'users', $userId, ['departure' => $dep, 'name' => $name, 'username' => (string)$u['username'],
            'source' => $source, 'groups' => $groups, 'summary' => $summary]);
        $re = null;
        if ($reassignTo > 0 && $byId) {
            $ids = array_column($this->db->fetchAll("SELECT id FROM user_handover_items WHERE departure_id = :d AND status = 'unassigned'",
                [':d' => $dep]), 'id');
            $re = ['done' => 0, 'changed' => 0, 'refused' => 0];
            foreach (array_chunk($ids, self::BATCH_MAX) as $chunk) {
                foreach ($this->reassign($byId, $chunk, $reassignTo) as $k => $v) $re[$k] += $v;
            }
        }
        return ['departure_id' => $dep, 'already' => false, 'released' => $released, 'revoked' => $revoked, 'reassigned' => $re];
    }

    /** Departures, newest first, with how many items still wait. */
    public function departures(int $limit = 200): array
    {
        return $this->db->fetchAll("SELECT d.*, (SELECT COUNT(*) FROM user_handover_items i WHERE i.departure_id = d.id AND i.status = 'unassigned') AS open_items,
            (SELECT COUNT(*) FROM user_handover_items i WHERE i.departure_id = d.id AND i.status <> 'revoked') AS all_items
            FROM user_departures d ORDER BY d.departed_at DESC, d.id DESC LIMIT " . max(1, min(500, $limit)));
    }

    public function departure(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM user_departures WHERE id = :id", [':id' => $id]) ?: null;
    }

    /** The ledger of one departure, with the names of the people who took items over. */
    public function ledgerOf(int $departureId): array
    {
        return $this->db->fetchAll("SELECT i.*, COALESCE(NULLIF(t.full_name, ''), t.username) AS to_name, COALESCE(NULLIF(b.full_name, ''), b.username) AS by_name
            FROM user_handover_items i LEFT JOIN users t ON t.id = i.reassigned_to LEFT JOIN users b ON b.id = i.reassigned_by
            WHERE i.departure_id = :d ORDER BY FIELD(i.status, 'unassigned', 'changed', 'reassigned', 'dismissed', 'revoked'), i.area, i.item, i.label",
            [':d' => $departureId]);
    }

    public function openCount(): int
    {
        try {
            return (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM user_handover_items WHERE status = 'unassigned'")['n'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** Only an active administrator who has not departed manages handovers. */
    private function mustManage(int $byId): void
    {
        $u = $this->db->fetchOne("SELECT is_active, is_admin, is_super_admin, departed_at FROM users WHERE id = :id", [':id' => $byId]);
        $admin = $u && (int)$u['is_active'] && $u['departed_at'] === null && ((int)$u['is_admin'] || (int)$u['is_super_admin']
            || $this->db->fetchOne("SELECT 1 AS x FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
                WHERE ug.user_id = :u AND g.group_name = 'administrator' AND g.is_active = 1", [':u' => $byId]));
        if (!$admin) throw new RuntimeException('admin_handover.err_denied');
    }
}
