<?php
// Auth: Password login. A trait of Auth: methods only; its constants and properties stay on the class.

trait AuthLogin
{
    /**
     * Authenticate user with username and password.
     *
     * This is the big one -- the main login flow. Here's the play-by-play:
     * 1. Look up the user (bail if they don't exist, but don't tell the attacker which part was wrong)
     * 2. Check if the account is locked (too many failed attempts = timeout corner)
     * 3. Verify the password hash (Argon2id or bcrypt, we're not savages)
     * 4. Opportunistically rehash if the password hash algorithm got upgraded
     * 5. Reset failed login counters on success (forgiveness is a virtue)
     * 6. If TOTP is enabled, pump the brakes and ask for the second factor
     * 7. Otherwise, roll out the red carpet and establish the session
     *
     * @param string $username Username
     * @param string $password Password
     * @return array ['success' => bool, 'message' => string, 'requires_totp' => bool, 'user_id' => int]
     */
    public function login($username, $password) {
        try {
            // Step 1: Find the user in the database. Active users only -- no zombies.
            $user = $this->db->fetchOne(
                'SELECT * FROM users WHERE username = :username AND is_active = 1',
                [':username' => $username]
            );

            // No user found? Log it and give a vague error so attackers can't enumerate usernames
            if (!$user) {
                $this->logAudit(null, 'login_failed', 'users', null, [
                    'username' => $username,
                    'reason' => 'user_not_found'
                ]);
                // Spend the time one password check takes (against the hash of a discarded random value), so the
                // answer does not come faster for a name that does not exist.
                $this->encryption->verifyPassword((string)$password, '$argon2id$v=19$m=65536,t=4,p=3$djAyZFdRRWhQQnFzWUhLbA$OJBUsUksBZmsseGbWxpn15IANqHCLzows+ChCbVFCi8');
                return ['success' => false, 'message' => 'Invalid username or password'];
            }

            // Step 2: Is this account in the penalty box? Check lockout timer.
            // The password is checked before the lock is mentioned: only someone who knows it learns that the
            // account is locked (and so that it exists). A wrong password gets the one answer every wrong one gets.
            $passwordOk = $this->encryption->verifyPassword($password, $user['password_hash']);
            if ($user['account_locked_until'] && strtotime($user['account_locked_until']) > time()) {
                if (!$passwordOk) {
                    $this->logAudit($user['id'], 'login_failed', 'users', $user['id'], ['username' => $username, 'reason' => 'account_locked']);
                    return ['success' => false, 'message' => 'Invalid username or password'];
                }
                $lockoutRemaining = strtotime($user['account_locked_until']) - time();
                $minutes = ceil($lockoutRemaining / 60);
                return [
                    'success' => false,
                    'message' => "Account is locked. Please try again in {$minutes} minute(s)."
                ];
            }

            if (!$passwordOk) {
                $this->handleFailedLogin($user['id']);
                $this->logAudit($user['id'], 'login_failed', 'users', $user['id'], [
                    'username' => $username,
                    'reason' => 'invalid_password'
                ]);
                return ['success' => false, 'message' => 'Invalid username or password'];
            }

            // Step 4: While we have the plaintext password handy, check if the hash
            // needs upgrading. Maybe we bumped Argon2 params or switched from bcrypt.
            // Opportunistic rehashing is the polite thing to do.
            if ($this->encryption->needsRehash($user['password_hash'])) {
                $newHash = $this->encryption->hashPassword($password);
                $this->db->update('users', ['password_hash' => $newHash], 'id = :id', [':id' => $user['id']]);
                // The session is stamped with the hash (establishSession): it must be the one now stored.
                $user['password_hash'] = $newHash;
            }

            // Step 5: TOTP check -- if 2FA is enabled, we need that second factor before
            // we let them fully in. Stash the user ID so the TOTP verification step knows
            // who we're dealing with.
            //
            // SECURITY (OPE-028): do NOT reset failed_login_attempts / account_locked_until
            // here when a second factor is still pending. Login is not complete until TOTP
            // passes, so clearing the counter now would let a correct password repeatedly
            // reset the lockout that protects the TOTP step, defeating its brute-force
            // protection. The counter is cleared only once authentication is fully
            // complete -- in Step 7 below for non-2FA users, and in verifyTOTP() on a
            // successful code for 2FA users.
            if ($user['totp_enabled']) {
                $this->session->set('pending_totp_user_id', $user['id']);
                return [
                    'success' => false,
                    'message' => 'TOTP verification required',
                    'requires_totp' => true,
                    'user_id' => $user['id']
                ];
            }

            // Step 6: No 2FA? Authentication is complete -- wipe the failed attempt slate
            // clean now that the only required factor has succeeded.
            $this->db->update('users', [
                'failed_login_attempts' => 0,
                'account_locked_until' => null
            ], 'id = :id', [':id' => $user['id']]);

            // Step 7: Build the session and party on.
            $this->establishSession($user);

            $this->logAudit($user['id'], 'login_success', 'users', $user['id'], [
                'username' => $username
            ]);

            return [
                'success' => true,
                'message' => 'Login successful',
                'user_id' => $user['id']
            ];

        } catch (Exception $e) {
            // Something went sideways. Log it, but don't leak details to the user.
            error_log('Login error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
}
