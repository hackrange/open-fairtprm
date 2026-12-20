<?php
// Auth: Admin impersonation: start, stop and its state. A trait of Auth: methods only; its constants and properties
// stay on the class.

trait AuthImpersonation
{
    /**
     * Impersonate another user -- admin superpower for debugging and support.
     *
     * This lets an admin "become" another user to see exactly what they see.
     * We stash the original admin session so we can restore it later (see
     * stopImpersonation). There are guardrails here:
     * - Only admins/super admins can do this
     * - Can't impersonate yourself (that would be weird)
     * - Can't nest impersonations (Inception rules don't apply here)
     * - Regular admins can't impersonate super admins (hierarchy matters)
     *
     * @param int $targetUserId User ID to impersonate
     * @return array ['success' => bool, 'message' => string]
     */
    public function impersonate($targetUserId) {
        try {
            // Check if current user has the juice to do this
            $currentUserId = $this->getUserId();
            $isSuperAdmin = $this->session->get('is_super_admin');
            $isAdmin = $this->session->get('is_admin');

            if (!$isSuperAdmin && !$isAdmin) {
                return ['success' => false, 'message' => 'Only administrators can impersonate users'];
            }

            // No impersonating yourself, weirdo
            if ($currentUserId == $targetUserId) {
                return ['success' => false, 'message' => 'Cannot impersonate yourself'];
            }

            // No impersonation-ception -- one level deep max
            if ($this->isImpersonating()) {
                return ['success' => false, 'message' => 'Already impersonating another user. Stop current impersonation first.'];
            }

            // Look up the target user -- they need to exist and be active
            $targetUser = $this->db->fetchOne(
                'SELECT * FROM users WHERE id = :id AND is_active = 1',
                [':id' => $targetUserId]
            );

            if (!$targetUser) {
                return ['success' => false, 'message' => 'User not found or inactive'];
            }

            // Hierarchy check: only super admins may impersonate ANY admin account
            // (Administrator flag, Super Administrator flag, or administrator group).
            if (!$isSuperAdmin && ACL::getInstance()->isAdminAccount($targetUserId)) {
                return ['success' => false, 'message' => 'Only super administrators can impersonate administrators'];
            }

            // Stash the current admin's session data so we can put Humpty Dumpty
            // back together again when they're done playing dress-up
            $originalSession = [
                'user_id' => $this->session->get('user_id'),
                'username' => $this->session->get('username'),
                'email' => $this->session->get('email'),
                'full_name' => $this->session->get('full_name'),
                'is_admin' => $this->session->get('is_admin'),
                'is_super_admin' => $this->session->get('is_super_admin'),
                'acl_groups' => $this->session->get('acl_groups'),
                'login_time' => $this->session->get('login_time')
            ];
            $this->session->set('impersonation_original', $originalSession);
            $this->session->set('impersonation_started', time());

            // Leave a trail in the audit log -- this is important for accountability
            $this->logAudit($currentUserId, 'impersonation_start', 'users', $targetUserId, [
                'admin_user_id' => $currentUserId,
                'target_user_id' => $targetUserId,
                'target_username' => $targetUser['username']
            ]);

            // Now swap the session over to the target user
            $this->session->set('user_id', $targetUser['id']);
            $this->session->set('username', $targetUser['username']);
            $this->session->set('email', $targetUser['email']);
            $this->session->set('full_name', $targetUser['full_name']);
            $this->session->set('is_admin', $targetUser['is_admin']);
            $this->session->set('is_super_admin', $targetUser['is_super_admin'] ?? 0);

            // Load ACL groups for the impersonated user so permissions are accurate
            try {
                $acl = ACL::getInstance();
                $userGroups = $acl->getUserGroups($targetUser['id']);
                $this->session->set('acl_groups', $userGroups);
            } catch (Exception $e) {
                error_log('Failed to load ACL groups for impersonated user ' . $targetUser['id'] . ': ' . $e->getMessage());
                $this->session->set('acl_groups', []);
            }

            return [
                'success' => true,
                'message' => 'Now impersonating ' . $targetUser['full_name']
            ];

        } catch (Exception $e) {
            error_log('Impersonation error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during impersonation'];
        }
    }

    /**
     * Stop impersonating and restore the original admin session.
     *
     * Pulls the stashed admin session data back out and replaces the
     * impersonated user's session with it. Like waking up from a dream.
     *
     * @return array ['success' => bool, 'message' => string]
     */
    public function stopImpersonation() {
        try {
            if (!$this->isImpersonating()) {
                return ['success' => false, 'message' => 'Not currently impersonating anyone'];
            }

            $originalSession = $this->session->get('impersonation_original');
            $impersonatedUserId = $this->session->get('user_id');

            // Log the end of impersonation for audit trail
            $this->logAudit($originalSession['user_id'], 'impersonation_end', 'users', $impersonatedUserId, [
                'admin_user_id' => $originalSession['user_id'],
                'impersonated_user_id' => $impersonatedUserId
            ]);

            // Put all the original admin session values back where they belong
            $this->session->set('user_id', $originalSession['user_id']);
            $this->session->set('username', $originalSession['username']);
            $this->session->set('email', $originalSession['email']);
            $this->session->set('full_name', $originalSession['full_name']);
            $this->session->set('is_admin', $originalSession['is_admin']);
            $this->session->set('is_super_admin', $originalSession['is_super_admin']);
            $this->session->set('acl_groups', $originalSession['acl_groups']);
            $this->session->set('login_time', $originalSession['login_time']);

            // Clean up the impersonation breadcrumbs
            $this->session->remove('impersonation_original');
            $this->session->remove('impersonation_started');

            return [
                'success' => true,
                'message' => 'Impersonation ended. Restored to ' . $originalSession['full_name']
            ];

        } catch (Exception $e) {
            error_log('Stop impersonation error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while stopping impersonation'];
        }
    }

    /**
     * Are we currently wearing someone else's hat?
     * Checks if there's stashed original session data (the telltale sign of impersonation).
     * Also enforces a 30-minute maximum impersonation window -- if the timer's up,
     * auto-reverts to the original admin session.
     *
     * @return bool True if currently impersonating another user
     */
    public function isImpersonating() {
        if ($this->session->get('impersonation_original') === null) {
            return false;
        }

        // Enforce 30-minute max impersonation duration
        $started = $this->session->get('impersonation_started');
        if ($started && (time() - $started) > 1800) {
            $this->stopImpersonation();
            return false;
        }

        return true;
    }

    /**
     * Get the real admin's user ID while impersonating.
     * Returns null if we're not in impersonation mode.
     * Useful for "who's really driving this bus" checks.
     *
     * @return int|null Original user ID or null if not impersonating
     */
    public function getOriginalUserId() {
        $original = $this->session->get('impersonation_original');
        return $original ? $original['user_id'] : null;
    }

    /**
     * Get the real admin's username while impersonating.
     * Same deal as getOriginalUserId but for the username.
     *
     * @return string|null Original username or null if not impersonating
     */
    public function getOriginalUsername() {
        $original = $this->session->get('impersonation_original');
        return $original ? $original['username'] : null;
    }

    /**
     * Get full impersonation details -- who's pretending to be whom.
     * Returns null if not impersonating. Handy for displaying that
     * "you are impersonating X" banner in the UI so admins don't
     * accidentally wreck someone else's data.
     *
     * @return array|null Impersonation details or null if not impersonating
     */
    public function getImpersonationInfo() {
        if (!$this->isImpersonating()) {
            return null;
        }

        $original = $this->session->get('impersonation_original');
        return [
            'original_user_id' => $original['user_id'],
            'original_username' => $original['username'],
            'original_full_name' => $original['full_name'],
            'impersonating_user_id' => $this->session->get('user_id'),
            'impersonating_username' => $this->session->get('username'),
            'impersonating_full_name' => $this->session->get('full_name'),
            'started_at' => $this->session->get('impersonation_started')
        ];
    }
}
