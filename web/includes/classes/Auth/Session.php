<?php
// Auth: Sessions, failed login handling, current user checks and logout. A trait of Auth: methods only; its constants
// and properties stay on the class.

trait AuthSession
{
    /**
     * Establish user session -- the "welcome aboard" routine.
     *
     * Once authentication is fully complete (password + optional TOTP), this method
     * builds out the entire session with user data. Regenerates the session ID first
     * to prevent session fixation attacks (security 101, folks). Then loads up all the
     * user's info, ACL groups, timestamps, and persists the session to the database
     * for good measure. It's like checking into a hotel -- you get your key card,
     * your room preferences are loaded, and the front desk knows you're here.
     *
     * @param array $user User data from the database
     */
    private function establishSession($user) {
        // Regenerate session ID to prevent session fixation. This is non-negotiable.
        $this->session->regenerateId();

        // Load up the session with all the user goodies
        $this->session->set('user_id', $user['id']);
        $this->session->set('username', $user['username']);
        $this->session->set('email', $user['email']);
        $this->session->set('full_name', $user['full_name']);
        $this->session->set('is_admin', $user['is_admin']);
        $this->session->set('is_super_admin', $user['is_super_admin'] ?? 0);
        $this->session->set('authenticated', true);
        $this->session->set('login_time', time());

        // Pull in ACL group memberships so we know what this user can do.
        // If ACL loading fails, we give them an empty set (better safe than sorry).
        try {
            $acl = ACL::getInstance();
            $userGroups = $acl->getUserGroups($user['id']);
            $this->session->set('acl_groups', $userGroups);
        } catch (Exception $e) {
            error_log('Failed to load ACL groups for user ' . $user['id'] . ': ' . $e->getMessage());
            $this->session->set('acl_groups', []);
        }

        // Update the last login timestamp -- nice for audit trails and "last seen" features
        $this->db->update('users', [
            'last_login' => date('Y-m-d H:i:s')
        ], 'id = :id', [':id' => $user['id']]);

        // Persist the session to the database so we can track active sessions
        $this->session->saveToDatabase($user['id']);
    }

    /**
     * Handle a failed login attempt -- the "three strikes and you're out" logic.
     *
     * Increments the failed attempt counter and checks if we've hit the threshold.
     * If so, locks the account for a configurable duration (default 30 minutes).
     * This is our brute-force protection. Not the fanciest, but it works.
     * Bots hate this one weird trick.
     *
     * @param int $userId User ID of the account being hammered
     */
    private function handleFailedLogin($userId) {
        // Grab current fail count
        $user = $this->db->fetchOne(
            'SELECT failed_login_attempts FROM users WHERE id = :id',
            [':id' => $userId]
        );

        $attempts = ($user['failed_login_attempts'] ?? 0) + 1;
        $maxAttempts = $this->config->get('auth.max_login_attempts', 5);

        $updateData = [
            'failed_login_attempts' => $attempts,
            'last_failed_login' => date('Y-m-d H:i:s')
        ];

        // If they've hit the limit, slam the door shut for a while
        if ($attempts >= $maxAttempts) {
            $lockoutDuration = $this->config->get('auth.lockout_duration', 1800);
            $updateData['account_locked_until'] = date('Y-m-d H:i:s', time() + $lockoutDuration);
            $this->logAudit($userId, 'account_locked', 'users', $userId, [
                'new' => ['attempts' => $attempts, 'locked_until' => $updateData['account_locked_until']]
            ]);
        }

        $this->db->update('users', $updateData, 'id = :id', [':id' => $userId]);
    }

    /**
     * Quick check: is the current user authenticated?
     * Just peeks at the session flag. Nothing fancy.
     *
     * @return bool True if the user is logged in
     */
    public function isAuthenticated() {
        return $this->session->get('authenticated', false) === true;
    }

    /**
     * Quick check: is the current user an admin?
     * Uses loose comparison (==) because the DB might store it as string "1".
     *
     * @return bool True if admin
     */
    public function isAdmin() {
        return $this->session->get('is_admin', false) == 1;
    }

    /**
     * Get the current user's ID from the session.
     * Returns null if nobody's logged in. Pretty self-explanatory.
     *
     * @return int|null User ID or null
     */
    public function getUserId() {
        return $this->session->get('user_id');
    }

    /**
     * Get a summary of the current user's data from the session.
     * Handy for "who am I" type displays. Returns null if not authenticated
     * because we don't serve strangers.
     *
     * @return array|null User data or null
     */
    public function getUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }

        return [
            'id' => $this->session->get('user_id'),
            'username' => $this->session->get('username'),
            'email' => $this->session->get('email'),
            'full_name' => $this->session->get('full_name'),
            'is_admin' => $this->session->get('is_admin')
        ];
    }

    /**
     * Logout -- the "I'm done here" button.
     * Logs the event for audit purposes, then nukes the session from orbit.
     * It's the only way to be sure.
     */
    public function logout() {
        $userId = $this->getUserId();
        if ($userId) {
            $this->logAudit($userId, 'logout', 'users', $userId);
        }

        $this->session->destroy();
    }
}
