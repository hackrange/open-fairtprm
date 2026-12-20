<?php
// ACL: Group lookups and per-group permission grants and revokes. A trait of ACL: methods only; its constants and
// properties stay on the class.

trait ACLGroups
{
    public function getGroupByName($groupName) {
        return $this->db->fetchOne(
            'SELECT * FROM acl_groups WHERE group_name = :group_name',
            [':group_name' => $groupName]
        );
    }

    /**
     * Get all active groups in the system.
     * Returns them sorted by display_name for nice UI rendering.
     * Only includes active groups -- deactivated ones are effectively invisible.
     *
     * @return array Array of group records
     */
    public function getAllGroups() {
        return $this->db->fetchAll(
            'SELECT * FROM acl_groups WHERE is_active = 1 ORDER BY display_name'
        );
    }

    /**
     * Get group assignments for ALL users in a single query.
     *
     * This is the bulk version of getUserGroups() -- instead of hitting the DB
     * once per user (N+1 problem), we grab everything in one shot and organize
     * it into a nice associative array keyed by user_id. Essential for pages
     * that display a list of users with their groups (like the admin user list).
     *
     * @return array Associative array: [user_id => [group_name, group_name, ...], ...]
     */
    public function getAllUserGroups() {
        $query = "
            SELECT ug.user_id, g.group_name
            FROM acl_groups g
            INNER JOIN user_acl_groups ug ON g.id = ug.group_id
            WHERE g.is_active = 1
            ORDER BY ug.user_id, g.group_name
        ";

        $results = $this->db->fetchAll($query);

        // Organize into [user_id => [groups...]] format
        $userGroups = [];
        foreach ($results as $row) {
            $userId = $row['user_id'];
            if (!isset($userGroups[$userId])) {
                $userGroups[$userId] = [];
            }
            $userGroups[$userId][] = $row['group_name'];
        }

        return $userGroups;
    }

    /**
     * Get all permissions assigned to a specific group.
     * Joins through the acl_group_permissions pivot table to get the full
     * permission records. Sorted by module, resource, action for organized display.
     *
     * @param int $groupId Group ID
     * @return array Array of permission records
     */
    public function getGroupPermissions($groupId) {
        $query = "
            SELECT p.*
            FROM acl_permissions p
            INNER JOIN acl_group_permissions gp ON p.id = gp.permission_id
            WHERE gp.group_id = :group_id
            ORDER BY p.module, p.resource, p.action
        ";

        return $this->db->fetchAll($query, [':group_id' => $groupId]);
    }

    /**
     * Grant a permission to a group.
     *
     * Creates a row in acl_group_permissions. Idempotent -- granting an
     * already-granted permission is a no-op. Clears the cache for ALL users
     * in the affected group, because all their permissions just changed.
     * That's the beauty and the cost of group-based permissions.
     *
     * @param int $groupId Group ID
     * @param int $permissionId Permission ID
     * @param int|null $grantedBy Who's granting this (null = current user)
     * @return bool True on success
     */
    public function grantPermissionToGroup($groupId, $permissionId, $grantedBy = null) {
        if ($grantedBy === null) {
            $grantedBy = $this->session->get('user_id');
        }

        try {
            // Already granted? Cool, we're done here.
            $existing = $this->db->fetchOne(
                'SELECT 1 FROM acl_group_permissions WHERE group_id = :group_id AND permission_id = :permission_id',
                [':group_id' => $groupId, ':permission_id' => $permissionId]
            );

            if ($existing) {
                return true; // Already granted, no need to double-dip
            }

            $this->db->insert('acl_group_permissions', [
                'group_id' => $groupId,
                'permission_id' => $permissionId,
                'granted_by' => $grantedBy
            ]);

            // Clear cache for ALL users in this group -- their permissions just changed
            $this->clearCacheForGroup($groupId);

            return true;
        } catch (Exception $e) {
            error_log('ACL Error: Failed to grant permission to group - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Revoke a permission from a group.
     *
     * Removes the permission-to-group mapping and clears cache for all
     * affected users. This is the "you can't do that anymore" operation.
     *
     * @param int $groupId Group ID
     * @param int $permissionId Permission ID to revoke
     * @return bool True on success
     */
    public function revokePermissionFromGroup($groupId, $permissionId) {
        try {
            $this->db->delete(
                'acl_group_permissions',
                'group_id = :group_id AND permission_id = :permission_id',
                [':group_id' => $groupId, ':permission_id' => $permissionId]
            );

            // Nuke the cache for everyone in this group
            $this->clearCacheForGroup($groupId);

            return true;
        } catch (Exception $e) {
            error_log('ACL Error: Failed to revoke permission from group - ' . $e->getMessage());
            return false;
        }
    }
}
