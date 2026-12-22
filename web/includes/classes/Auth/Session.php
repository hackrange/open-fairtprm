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
        // What this session was opened with: revalidateSession() ends it when the password changes.
        $this->session->set('cred_stamp', self::credStamp($user['password_hash'] ?? ''));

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
    private function handleFailedLogin($userId, ?string $countedName = null) {
        $user = $this->db->fetchOne(
            'SELECT failed_login_attempts, account_locked_until, last_failed_login FROM users WHERE id = :id',
            [':id' => $userId]
        );
        $lockoutDuration = (int)$this->config->get('auth.lockout_duration', 1800);

        // A lock that is over starts the count again. Left at the limit, one wrong password every half hour
        // would keep an account locked for good. So does a count nobody added to for as long as a lock lasts.
        $lockOver = !empty($user['account_locked_until']) && strtotime($user['account_locked_until']) <= time();
        $stale = !empty($user['last_failed_login']) && strtotime($user['last_failed_login']) < time() - $lockoutDuration;
        $kept = ($lockOver || $stale) ? 0 : (int)($user['failed_login_attempts'] ?? 0);
        $attempts = $kept + 1;
        if ($countedName !== null) {
            // A wrong password is counted from the recorded tries of all addresses inside the lock time (this one
            // is already in). One address is held to about half the limit, so a lock takes wrong tries from two
            // places. A lock that is over starts the records again as well: only this try stays.
            if ($lockOver) { $this->forgetSourceFailures($countedName, true); $this->noteSourceFailure($countedName); }
            $recorded = $this->sourceFailures($countedName, false);
            // Never below the count the second-factor step has built up: a wrong password must not reset it.
            if ($recorded !== null) $attempts = max($kept, $recorded);
        }
        $maxAttempts = $this->config->get('auth.max_login_attempts', 5);

        $updateData = [
            'failed_login_attempts' => $attempts,
            'last_failed_login' => date('Y-m-d H:i:s')
        ];
        if ($lockOver) $updateData['account_locked_until'] = null;

        // If they've hit the limit, slam the door shut for a while
        if ($attempts >= $maxAttempts) {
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
    /** Fingerprint of the credentials a session was opened with. It changes when the password changes. */
    public static function credStamp(?string $passwordHash): string
    {
        return hash('sha256', 'cred|' . (string)$passwordHash);
    }

    /**
     * Once per request (init.php): the session is only a copy of the account, so it is checked against the account.
     * The session ends when the person who signed in is missing, switched off or departed, when their password
     * has changed since they signed in, when the session is older than auth.session_max_lifetime (12 hours,
     * 0 = no limit), or when they impersonate someone and are no longer an administrator (or that account is no
     * longer usable). Otherwise the admin flags and the name in the session are replaced by the account's own,
     * so rights taken away in Admin > Users stop working on the next request. Any error ends the session.
     */
    public function revalidateSession(): bool
    {
        if ($this->session->get('authenticated', false) !== true) return true;
        $uid = (int)$this->session->get('user_id');
        $orig = $this->session->get('impersonation_original');
        $ownerId = is_array($orig) ? (int)($orig['user_id'] ?? 0) : $uid;
        $why = '';
        $u = $o = null;
        try {
            $load = fn(int $id) => $id > 0 ? ($this->db->fetchOne('SELECT * FROM users WHERE id = :id', [':id' => $id]) ?: null) : null;
            $live = fn(?array $r) => $r !== null && (int)$r['is_active'] === 1 && ($r['departed_at'] ?? null) === null;
            $o = $load($ownerId);
            $u = $ownerId === $uid ? $o : $load($uid);
            if (!$live($o)) $why = 'account not active';
            elseif (!$live($u)) $why = 'impersonated account not active';
            else {
                $stamp = $this->session->get('cred_stamp');
                $now = self::credStamp($o['password_hash'] ?? '');
                // A session opened before this check existed has no stamp yet: it gets one now.
                if (!is_string($stamp) || $stamp === '') $this->session->set('cred_stamp', $now);
                elseif (!hash_equals($stamp, $now)) $why = 'password changed';
            }
            if ($why === '') {
                $max = (int)$this->config->get('auth.session_max_lifetime', 43200);
                $since = (int)$this->session->get('login_time', 0);
                if ($max > 0 && $since > 0 && time() - $since > $max) $why = 'session older than the limit';
            }
            if ($why === '' && is_array($orig) && !ACL::getInstance()->isAdminAccount($ownerId)) $why = 'impersonating without admin rights';
        } catch (Throwable $e) {
            error_log('Session check failed: ' . $e->getMessage());
            $why = 'account check failed';
        }
        if ($why !== '') {
            $this->logAudit($ownerId ?: null, 'session_ended', 'users', $ownerId ?: null, ['reason' => $why]);
            $this->session->destroy();
            return false;
        }
        foreach (['username', 'email', 'full_name', 'is_admin'] as $k) $this->session->set($k, $u[$k]);
        $this->session->set('is_super_admin', $u['is_super_admin'] ?? 0);
        if (is_array($orig)) {
            foreach (['username', 'email', 'full_name', 'is_admin'] as $k) $orig[$k] = $o[$k];
            $orig['is_super_admin'] = $o['is_super_admin'] ?? 0;
            $this->session->set('impersonation_original', $orig);
        }
        return true;
    }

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
