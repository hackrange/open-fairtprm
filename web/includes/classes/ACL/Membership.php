<?php
// ACL: User checks and membership: groups, permissions, assigning and removing users, super admin accounts. A trait of
// ACL: methods only; its constants and properties stay on the class.

trait ACLMembership
{
    /**
     * Check if the current user belongs to a specific group (or any of several groups).
     *
     * You can pass a single group name or an array of group names. Returns true
     * if the user is in ANY of the specified groups (OR logic, not AND). The
     * comparison is case-insensitive because nobody should have to remember
     * whether it's "Admins" or "admins" or "ADMINS".
     *
     * @param string|array $groupNames Single group name or array of group names
     * @return bool True if the user belongs to at least one of the specified groups
     */
    public function hasGroup($groupNames) {
        $userId = $this->session->get('user_id');
        if (!$userId) {
            return false;
        }

        // Normalize to array so we can handle both single and multiple groups
        if (!is_array($groupNames)) {
            $groupNames = [$groupNames];
        }

        $userGroups = $this->getUserGroups($userId);

        // Case-insensitive check -- because capitalization shouldn't be a dealbreaker
        foreach ($groupNames as $groupName) {
            if (in_array(strtolower($groupName), array_map('strtolower', $userGroups))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the current user has a specific permission.
     *
     * This is the main "can I do this?" method. Short-circuits for super admins
     * and regular admins (they can do everything -- with great power and all that).
     * For mere mortals, it checks their merged permissions from all their group
     * memberships.
     *
     * @param string $permissionCode Permission code (e.g., 'vendor.create', 'analysis.read')
     * @return bool True if the user has the permission (or is admin/super admin)
     */
    public function hasPermission($permissionCode) {
        $userId = $this->session->get('user_id');
        if (!$userId) {
            return false;
        }

        // Super admins get the keys to the kingdom -- no questions asked
        if ($this->session->get('is_super_admin')) {
            return true;
        }

        // Legacy admin flag -- kept for backward compatibility with older code
        // that predates the ACL system
        if ($this->session->get('is_admin')) {
            return true;
        }

        // For everyone else, check their actual permissions from their groups
        $permissions = $this->getUserPermissions($userId);
        return in_array($permissionCode, $permissions);
    }

    /**
     * Get all group names for a user.
     *
     * Looks up which active ACL groups a user belongs to. Results are cached
     * in memory for the duration of the request so you can call this as many
     * times as you want without extra DB queries. Pass null to check the
     * currently logged-in user.
     *
     * @param int|null $userId User ID (null = current user from session)
     * @return array Array of group name strings
     */
    public function getUserGroups($userId = null) {
        // Default to current logged-in user if no ID provided
        if ($userId === null) {
            $userId = $this->session->get('user_id');
        }

        if (!$userId) {
            return [];
        }

        // Check the cache first -- maybe we already looked this up
        $cacheKey = 'user_groups_' . $userId;
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        // Hit the DB: join through the user_acl_groups pivot table
        // Only include active groups (is_active = 1)
        $query = "
            SELECT g.group_name
            FROM acl_groups g
            INNER JOIN user_acl_groups ug ON g.id = ug.group_id
            WHERE ug.user_id = :user_id AND g.is_active = 1
            ORDER BY g.group_name
        ";

        $result = $this->db->fetchAll($query, [':user_id' => $userId]);
        $groups = array_column($result, 'group_name');

        // Stash in cache for later
        $this->cache[$cacheKey] = $groups;

        return $groups;
    }

    /**
     * Get all permissions for a user, merged from all their group memberships.
     *
     * A user might be in multiple groups, each with different permissions. This
     * method unions all of them together into one flat array of permission codes.
     * Uses DISTINCT in the query because if two groups both grant 'vendor.read',
     * we only need it once. Cached per-user per-request.
     *
     * @param int|null $userId User ID (null = current user from session)
     * @return array Array of permission code strings
     */
    public function getUserPermissions($userId = null) {
        if ($userId === null) {
            $userId = $this->session->get('user_id');
        }

        if (!$userId) {
            return [];
        }

        // Check cache before querying
        $cacheKey = 'user_permissions_' . $userId;
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        // Three-way join: permissions -> group_permissions -> user_acl_groups
        // This merges permissions from ALL of the user's groups
        $query = "
            SELECT DISTINCT p.permission_code
            FROM acl_permissions p
            INNER JOIN acl_group_permissions gp ON p.id = gp.permission_id
            INNER JOIN user_acl_groups ug ON gp.group_id = ug.group_id
            WHERE ug.user_id = :user_id
            ORDER BY p.permission_code
        ";

        $result = $this->db->fetchAll($query, [':user_id' => $userId]);
        $permissions = array_column($result, 'permission_code');

        // Cache it
        $this->cache[$cacheKey] = $permissions;

        return $permissions;
    }

    /**
     * Assign a user to a group.
     *
     * Creates a row in the user_acl_groups pivot table. If the user is already
     * in the group, we just return true quietly (idempotent operation -- calling
     * it twice doesn't cause problems). Clears the cache for that user because
     * their permissions just changed.
     *
     * @param int $userId User ID to assign
     * @param int $groupId Group ID to assign them to
     * @param int|null $assignedBy Who's making this change (null = current user)
     * @return bool True on success
     */
    public function assignUserToGroup($userId, $groupId, $assignedBy = null) {
        // Default to current user as the one making the assignment
        if ($assignedBy === null) {
            $assignedBy = $this->session->get('user_id');
        }

        try {
            // Check if they're already in the group -- if so, nothing to do
            $existing = $this->db->fetchOne(
                'SELECT id FROM user_acl_groups WHERE user_id = :user_id AND group_id = :group_id',
                [':user_id' => $userId, ':group_id' => $groupId]
            );

            if ($existing) {
                return true; // Already assigned, no drama
            }

            // Create the group membership
            $this->db->insert('user_acl_groups', [
                'user_id' => $userId,
                'group_id' => $groupId,
                'assigned_by' => $assignedBy
            ]);

            // Bust the cache for this user since their permissions just changed
            $this->clearCache($userId);
            EmployeeNdaAccess::roleGiven($this->db, (int)$userId, (int)$groupId, $assignedBy !== null ? (int)$assignedBy : null);

            return true;
        } catch (Exception $e) {
            error_log('ACL Error: Failed to assign user to group - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a user from a group.
     *
     * Deletes the row from the pivot table and clears the user's permission cache.
     * Simple, clean, no questions asked. If they weren't in the group to begin with,
     * the delete just affects zero rows and life goes on.
     *
     * @param int $userId User ID
     * @param int $groupId Group ID
     * @return bool True on success
     */
    public function removeUserFromGroup($userId, $groupId) {
        try {
            $this->db->delete(
                'user_acl_groups',
                'user_id = :user_id AND group_id = :group_id',
                [':user_id' => $userId, ':group_id' => $groupId]
            );

            // Bust the cache since their permissions changed
            $this->clearCache($userId);

            return true;
        } catch (Exception $e) {
            error_log('ACL Error: Failed to remove user from group - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Look up a group by its name.
     * Returns the full group record or null if not found. Handy when you
     * have the group name but need the ID for other operations.
     *
     * @param string $groupName The group name to look up
     * @return array|null Group record or null
     */
    /**
     * Is this user an administrator account of any kind?
     *
     * Admin power comes from three places: the Super Administrator flag, the
     * Administrator flag, or membership of the `administrator` group. Only a
     * super administrator may create, edit, regroup, deactivate, delete or
     * impersonate an account for which this returns true. Read from the DB
     * every time (never the session), so it reflects the target user's
     * current state, not the caller's.
     *
     * @param int $userId Target user ID
     * @return bool True if the user holds admin power by flag or by group
     */
    /**
     * True when an account other than $exceptId already has this email. Letter case and outer spaces do not count.
     * The email is the sign-in identity for SAML, so every path that writes one asks here first.
     */
    public function emailInUse(string $email, int $exceptId = 0): bool
    {
        $email = strtolower(trim($email));
        if ($email === '') return false;
        return (bool)$this->db->fetchOne('SELECT id FROM users WHERE LOWER(TRIM(email)) = :e AND id <> :id LIMIT 1',
            [':e' => $email, ':id' => $exceptId]);
    }

    /**
     * The database rule behind emailInUse(): one live account per email (departed accounts carry no email and are
     * left out). The rule cannot exist while two accounts share an address, so this names those addresses and
     * adds the rule as soon as none are left.
     *
     * @return array{enforced: bool, duplicates: string[]}
     */
    public function emailUniqueState(): array
    {
        $has = fn(): bool => (bool)$this->db->fetchOne("SELECT 1 AS x FROM information_schema.statistics
            WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'uq_users_email' LIMIT 1");
        try {
            if ($has()) return ['enforced' => true, 'duplicates' => []];
            $rows = $this->db->fetchAll('SELECT MIN(email) AS email FROM users WHERE email_live = 1
                GROUP BY email HAVING COUNT(*) > 1 ORDER BY 1 LIMIT 20');
            if ($rows) return ['enforced' => false, 'duplicates' => array_column($rows, 'email')];
            $this->db->query('ALTER TABLE `users` ADD UNIQUE KEY `uq_users_email` (`email`, `email_live`)');
            return ['enforced' => $has(), 'duplicates' => []];
        } catch (Throwable $e) {
            error_log('Unique email rule: ' . $e->getMessage());
            return ['enforced' => false, 'duplicates' => []];
        }
    }

    public function isAdminAccount($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return false;
        }
        $row = $this->db->fetchOne(
            "SELECT 1 AS a FROM users u
              WHERE u.id = :id
                AND (u.is_admin = 1 OR u.is_super_admin = 1 OR EXISTS (
                     SELECT 1 FROM user_acl_groups ug
                       JOIN acl_groups g ON g.id = ug.group_id
                      WHERE ug.user_id = u.id AND g.group_name = 'administrator'))",
            [':id' => $userId]
        );
        return !empty($row);
    }
}
