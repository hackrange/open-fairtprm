<?php
// ACL: SAML group sync and the permission cache. A trait of ACL: methods only; its constants and properties stay on the
// class.

trait ACLSync
{
    /**
     * Synchronize a user's ACL groups based on SAML assertion group claims.
     *
     * Looks up saml_group_mappings to determine which ACL groups should be
     * assigned based on IdP groups. Groups that are mapped but not present in
     * the SAML assertion are removed. Groups that are NOT mapped to any SAML
     * group are left untouched (preserving any manually-assigned roles).
     *
     * @param int $userId The user to sync groups for
     * @param array $samlGroups Array of group names from the SAML assertion
     * @return array ['added' => [...], 'removed' => [...]]
     */
    public function syncSamlGroups($userId, array $samlGroups) {
        $added = [];
        $removed = [];

        try {
            // Get all active SAML group mappings with auto_assign enabled
            $mappings = $this->db->fetchAll(
                'SELECT sgm.saml_group_name, sgm.acl_group_id, ag.group_name, ag.display_name
                 FROM saml_group_mappings sgm
                 JOIN acl_groups ag ON ag.id = sgm.acl_group_id AND ag.is_active = 1
                 WHERE sgm.auto_assign = 1'
            );

            if (empty($mappings)) {
                return ['added' => $added, 'removed' => $removed];
            }

            // Build lookup: which ACL group IDs are mapped to SAML groups
            $allMappedGroupIds = [];
            $shouldHaveGroupIds = [];

            foreach ($mappings as $mapping) {
                $aclGroupId = (int)$mapping['acl_group_id'];
                $allMappedGroupIds[$aclGroupId] = $mapping['display_name'];

                // If the user has this SAML group in their assertion, they should have the ACL group
                if (in_array($mapping['saml_group_name'], $samlGroups, true)) {
                    $shouldHaveGroupIds[$aclGroupId] = $mapping['display_name'];
                }
            }

            // Get user's current group IDs
            $currentAssignments = $this->db->fetchAll(
                'SELECT ug.group_id FROM user_acl_groups ug WHERE ug.user_id = :user_id',
                [':user_id' => $userId]
            );
            $currentGroupIds = array_column($currentAssignments, 'group_id');
            $currentGroupIds = array_map('intval', $currentGroupIds);

            // Add groups the user should have but doesn't
            foreach ($shouldHaveGroupIds as $groupId => $displayName) {
                if (!in_array($groupId, $currentGroupIds, true)) {
                    $this->assignUserToGroup($userId, $groupId);
                    $added[] = $displayName;
                }
            }

            // Remove SAML-mapped groups the user should no longer have
            // Only remove groups that ARE in the SAML mapping table (leave manual assignments alone)
            foreach ($currentGroupIds as $currentGroupId) {
                if (isset($allMappedGroupIds[$currentGroupId]) && !isset($shouldHaveGroupIds[$currentGroupId])) {
                    $this->removeUserFromGroup($userId, $currentGroupId);
                    $removed[] = $allMappedGroupIds[$currentGroupId];
                }
            }

            if (!empty($added) || !empty($removed)) {
                $this->clearCache($userId);
            }

        } catch (Exception $e) {
            error_log('ACL Error: Failed to sync SAML groups for user ' . $userId . ' - ' . $e->getMessage());
        }

        return ['added' => $added, 'removed' => $removed];
    }

    /**
     * Clear cached groups and permissions for a specific user.
     * Called after any change to a user's group memberships so stale
     * data doesn't hang around causing confusion.
     *
     * @param int $userId User ID whose cache needs clearing
     */
    private function clearCache($userId) {
        unset($this->cache['user_groups_' . $userId]);
        unset($this->cache['user_permissions_' . $userId]);
    }

    /**
     * Clear cache for ALL users in a given group.
     *
     * When a group's permissions change, every user in that group might be
     * affected. So we look up all users in the group and clear each of their
     * caches. It's the nuclear option for cache invalidation, but correctness
     * beats performance when it comes to security permissions. You really
     * don't want someone keeping a permission after it's been revoked because
     * of a stale cache.
     *
     * @param int $groupId Group ID whose users need cache clearing
     */
    private function clearCacheForGroup($groupId) {
        // Find all users in this group
        $users = $this->db->fetchAll(
            'SELECT user_id FROM user_acl_groups WHERE group_id = :group_id',
            [':group_id' => $groupId]
        );

        // Clear cache for each one
        foreach ($users as $user) {
            $this->clearCache($user['user_id']);
        }
    }
}
