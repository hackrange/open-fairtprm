<?php
// Auth: Two-factor (TOTP): verify, enable, confirm and disable. A trait of Auth: methods only; its constants and
// properties stay on the class.

trait AuthTotp
{
    /**
     * Verify TOTP code -- the second half of the 2FA handshake.
     *
     * User already passed the password check and now needs to prove they have
     * their authenticator app handy. We decrypt their stored TOTP secret,
     * check the code, and if it's legit, finish the login process.
     *
     * @param int $userId User ID
     * @param string $code TOTP code (those 6 magical digits)
     * @return array ['success' => bool, 'message' => string]
     */
    public function verifyTOTP($userId, $code) {
        try {
            // Make sure the user exists and is active -- no ghost logins
            $user = $this->db->fetchOne(
                'SELECT * FROM users WHERE id = :id AND is_active = 1',
                [':id' => $userId]
            );

            if (!$user || !$user['totp_enabled']) {
                return ['success' => false, 'message' => 'TOTP not enabled for this user'];
            }

            // Step 1: Is this account in the penalty box? The TOTP step gets the
            // same lockout treatment as the password step. Without this, someone
            // who already has the password gets unlimited guesses at six digits,
            // which is a few hundred thousand requests -- not a real second factor.
            if ($user['account_locked_until'] && strtotime($user['account_locked_until']) > time()) {
                $lockoutRemaining = strtotime($user['account_locked_until']) - time();
                $minutes = ceil($lockoutRemaining / 60);
                return [
                    'success' => false,
                    'message' => "Account is locked. Please try again in {$minutes} minute(s)."
                ];
            }

            // Decrypt the stored TOTP secret and verify the code.
            // The secret is encrypted at rest because we're not animals.
            $secret = $this->encryption->decrypt($user['totp_secret']);
            $totp = new TOTP();

            if (!$totp->verifyCode($secret, $code)) {
                // Count this against the same failed-attempt budget as a bad
                // password, so max_login_attempts / lockout_duration apply here too.
                $this->handleFailedLogin($userId);
                $this->logAudit($userId, 'totp_verification_failed', 'users', $userId);
                return ['success' => false, 'message' => 'Invalid TOTP code'];
            }

            // Code checks out! Wipe the failed attempt slate, clean up the
            // pending state, and let them in.
            $this->db->update('users', [
                'failed_login_attempts' => 0,
                'account_locked_until' => null
            ], 'id = :id', [':id' => $user['id']]);

            $this->session->remove('pending_totp_user_id');
            $this->establishSession($user);

            $this->logAudit($userId, 'totp_verification_success', 'users', $userId);

            return ['success' => true, 'message' => 'TOTP verification successful'];

        } catch (Exception $e) {
            error_log('TOTP verification error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during TOTP verification'];
        }
    }

    /**
     * Enable TOTP for a user -- the "I want to be extra secure" button.
     *
     * Generates a fresh secret, encrypts it, stores it in the DB, and
     * hands back a QR code URL so the user can scan it with their
     * authenticator app. Note: TOTP isn't actually "on" yet -- they still
     * need to confirm with a valid code (see confirmTOTP).
     *
     * @param int $userId User ID
     * @return array ['success' => bool, 'secret' => string, 'qr_url' => string]
     */
    public function enableTOTP($userId) {
        try {
            $user = $this->db->fetchOne(
                'SELECT * FROM users WHERE id = :id',
                [':id' => $userId]
            );

            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }

            // Two-factor is on: a new setup would replace the authenticator in use with one shown to whoever holds
            // the session. It is switched off first (which asks for the password or a current code).
            if (!empty($user['totp_enabled'])) {
                return ['success' => false, 'message' => 'Two-factor sign-in is already on. Switch it off first to set it up again.'];
            }

            // Generate a shiny new secret and encrypt it before storage
            $totp = new TOTP();
            $secret = $totp->generateSecret();
            $encryptedSecret = $this->encryption->encrypt($secret);

            // Stash the encrypted secret -- TOTP isn't enabled yet, just staged
            $this->db->update('users', [
                'totp_secret' => $encryptedSecret
            ], 'id = :id', [':id' => $userId]);

            // Build the QR code URL and provisioning URI for authenticator apps
            $qrUrl = $totp->getQRCodeUrl($secret, $user['username']);
            $provisioningUri = $totp->getProvisioningUri($secret, $user['username']);

            return [
                'success' => true,
                'secret' => $secret,
                'qr_url' => $qrUrl,
                'provisioning_uri' => $provisioningUri
            ];

        } catch (Exception $e) {
            error_log('Enable TOTP error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to enable TOTP'];
        }
    }

    /**
     * Confirm TOTP setup -- prove you actually scanned the QR code.
     *
     * The user enters a code from their authenticator app to prove they've
     * set it up correctly. If valid, we flip the totp_enabled flag to 1.
     * This two-step dance prevents users from locking themselves out by
     * enabling 2FA without actually having the app configured.
     *
     * @param int $userId User ID
     * @param string $code TOTP code from authenticator app
     * @return array ['success' => bool, 'message' => string]
     */
    public function confirmTOTP($userId, $code) {
        try {
            $user = $this->db->fetchOne(
                'SELECT * FROM users WHERE id = :id',
                [':id' => $userId]
            );

            // Can't confirm something that was never started
            if (!$user || !$user['totp_secret']) {
                return ['success' => false, 'message' => 'TOTP setup not initiated'];
            }
            if (!empty($user['totp_enabled'])) {
                return ['success' => false, 'message' => 'Two-factor sign-in is already on.'];
            }

            // Decrypt the secret and see if the code matches
            $secret = $this->encryption->decrypt($user['totp_secret']);
            $totp = new TOTP();

            if (!$totp->verifyCode($secret, $code)) {
                return ['success' => false, 'message' => 'Invalid TOTP code'];
            }

            // Boom! TOTP is now officially enabled. Welcome to the 2FA club.
            $this->db->update('users', [
                'totp_enabled' => 1
            ], 'id = :id', [':id' => $userId]);

            $this->logAudit($userId, 'totp_enabled', 'users', $userId);

            return ['success' => true, 'message' => 'TOTP enabled successfully'];

        } catch (Exception $e) {
            error_log('Confirm TOTP error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to confirm TOTP'];
        }
    }

    /**
     * Disable TOTP for a user -- the "I lost my phone" escape hatch.
     *
     * Nukes the stored secret and flips the flag off. Simple and irreversible.
     * They'll need to go through enableTOTP + confirmTOTP again to re-enable.
     *
     * @param int $userId User ID
     * @return array ['success' => bool, 'message' => string]
     */
    public function disableTOTP($userId) {
        try {
            $this->db->update('users', [
                'totp_enabled' => 0,
                'totp_secret' => null
            ], 'id = :id', [':id' => $userId]);

            $this->logAudit($userId, 'totp_disabled', 'users', $userId);

            return ['success' => true, 'message' => 'TOTP disabled successfully'];

        } catch (Exception $e) {
            error_log('Disable TOTP error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to disable TOTP'];
        }
    }

    /**
     * Does the person at the keyboard hold the account's password or its authenticator right now? Asked before a
     * change that weakens the account (switching off two-factor sign-in): an open session alone is not enough.
     * A wrong answer counts as a failed sign-in, so guessing locks the account like guessing at the login page.
     */
    public function reauthenticate(int $userId, string $password, string $code): bool
    {
        try {
            $u = $this->db->fetchOne('SELECT * FROM users WHERE id = :id AND is_active = 1', [':id' => $userId]);
            if (!$u) return false;
            if (!empty($u['account_locked_until']) && strtotime($u['account_locked_until']) > time()) return false;
            $ok = $password !== '' && $this->encryption->verifyPassword($password, (string)$u['password_hash']);
            if (!$ok && preg_match('/^\d{6}$/', $code) && !empty($u['totp_enabled']) && !empty($u['totp_secret'])) {
                $ok = (new TOTP())->verifyCode($this->encryption->decrypt($u['totp_secret']), $code);
            }
            if (!$ok) {
                $this->handleFailedLogin($userId);
                $this->logAudit($userId, 'reauthentication_failed', 'users', $userId);
            }
            return $ok;
        } catch (Throwable $e) {
            error_log('Reauthentication error: ' . $e->getMessage());
            return false;
        }
    }
}
