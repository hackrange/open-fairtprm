<?php
require_once __DIR__ . '/Auth/Login.php';
require_once __DIR__ . '/Auth/Totp.php';
require_once __DIR__ . '/Auth/Session.php';
require_once __DIR__ . '/Auth/Impersonation.php';

/**
 * Authentication Manager - The Bouncer of This Application
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is where all the "who are you and prove it" logic lives. Login, logout,
 * password checks, TOTP two-factor auth, account lockouts for the hammering bots,
 * session bootstrapping, and even admin impersonation (for when you need to see
 * things through someone else's eyes without stealing their lunch). If your user
 * can't get in, this class is probably the reason -- and that's a good thing.
 * Think of it as the velvet rope at the nightclub, except it actually works.
 */

class Auth {
    use AuthLogin,
        AuthTotp,
        AuthSession,
        AuthImpersonation;

    // Singleton instance -- there can be only one bouncer
    private static $instance = null;

    // All the tools we need to do our job: database, session, crypto, security, config
    private $db;
    private $session;
    private $encryption;
    private $security;
    private $config;

    /**
     * Private constructor because we're a singleton and don't want anyone
     * running around creating multiple Auth instances like it's a free buffet.
     * Grabs references to basically every other core class because authentication
     * touches EVERYTHING.
     */
    private function __construct() {
        $this->db = Database::getInstance();
        $this->session = Session::getInstance();
        $this->encryption = new Encryption();
        $this->security = Security::getInstance();
        $this->config = Config::getInstance();
    }

    /**
     * The classic singleton getInstance pattern.
     * First call builds it, every other call just returns the same instance.
     * Like a loyal dog -- always the same one waiting for you at the door.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Log an audit event -- the private version.
     *
     * Writes a record to the audit_log table with who did what, when, and from
     * where (IP + user agent). This is the kind of stuff that saves your bacon
     * during a security incident investigation. If logging fails, we just
     * error_log it because we don't want audit failures to break the app.
     *
     * @param int|null $userId User ID (null for anonymous actions like failed logins)
     * @param string $action Action performed
     * @param string $tableName Table name being affected
     * @param int|null $recordId Record ID being affected
     * @param array $data Additional context data
     */
    private function logAudit($userId, $action, $tableName, $recordId = null, $data = []) {
        try {
            $this->db->insert('audit_log', [
                'user_id' => $userId,
                'action' => $action,
                'table_name' => $tableName,
                'record_id' => $recordId,
                'old_values' => !empty($data['old']) ? json_encode($data['old']) : null,
                'new_values' => !empty($data['new']) ? json_encode($data['new']) : (!empty($data) ? json_encode($data) : null),
                'ip_address' => $this->security->getClientIP(),
                'user_agent' => $this->security->getUserAgent()
            ]);

            // Probabilistic log retention purge (~1% of writes)
            if (random_int(1, 100) === 1) {
                $retentionRow = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'log_retention_days'");
                $retentionDays = intval($retentionRow['config_value'] ?? 90);
                if ($retentionDays > 0) {
                    $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$retentionDays} days"));
                    $this->db->query("DELETE FROM audit_log WHERE created_at < ?", [$cutoffDate]);
                }
            }
        } catch (Exception $e) {
            // Don't let audit logging failures break the actual operation
            error_log('Failed to log audit: ' . $e->getMessage());
        }
    }

    /**
     * Login via SAML -- establish session for a SAML-authenticated user.
     *
     * Called by the SAML ACS endpoint after the IdP has authenticated the user
     * and the SAML response has been validated. Skips password verification
     * (the IdP already handled that) and goes straight to session establishment.
     *
     * @param array $user User data from the database
     * @return array ['success' => bool, 'message' => string]
     */
    public function loginViaSaml($user) {
        try {
            if (!$user || empty($user['id'])) {
                return ['success' => false, 'message' => 'Invalid user data'];
            }

            if (!$user['is_active']) {
                return ['success' => false, 'message' => 'Account is disabled'];
            }

            $this->establishSession($user);

            return [
                'success' => true,
                'message' => 'SAML login successful',
                'user_id' => $user['id']
            ];

        } catch (Exception $e) {
            error_log('SAML login error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during SAML login'];
        }
    }

    // Prevent cloning -- singletons don't do mitosis
    private function __clone() {}

    // Prevent unserialization -- no Frankenstein instances allowed
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }

    /**
     * Public audit logging method -- the externally-facing version.
     *
     * Same as logAudit but callable from outside the class. Used when other
     * parts of the app need to log auth-related events (like impersonation
     * logging from controllers). Just a thin wrapper around the private method.
     *
     * @param int|null $userId User ID
     * @param string $action Action performed
     * @param string $tableName Table name
     * @param int|null $recordId Record ID
     * @param array $data Additional data
     */
    public function audit($userId, $action, $tableName, $recordId = null, $data = []) {
        $this->logAudit($userId, $action, $tableName, $recordId, $data);
    }

    /**
     * Audit an event from anywhere, cron included, without the session-bound
     * instance (cron and the public assessment form have no logged-in user).
     * $userId null means the signed-in web user when there is one, else System.
     * Never throws: an audit failure must not break the action it records.
     */
    public static function recordEvent(?int $userId, string $action, ?string $tableName, ?int $recordId, array $values): void {
        try {
            $web = PHP_SAPI !== 'cli';
            if ($userId === null && $web && session_status() === PHP_SESSION_ACTIVE) {
                $userId = (int)($_SESSION['user_id'] ?? 0) ?: null;
            }
            $sec = $web ? Security::getInstance() : null;
            Database::getInstance()->insert('audit_log', [
                'user_id'    => $userId,
                'action'     => substr($action, 0, 100),
                'table_name' => $tableName,
                'record_id'  => $recordId,
                'old_values' => null,
                'new_values' => json_encode($values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                'ip_address' => $sec ? $sec->getClientIP() : null,
                'user_agent' => $sec ? $sec->getUserAgent() : 'cron',
            ]);
        } catch (Throwable $e) {
            error_log('Failed to log audit event ' . $action . ': ' . $e->getMessage());
        }
    }
}
