<?php
/**
 * Authorized signers (group signing_authorities): people who sign contracts for the company, in the app.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The role (ACL group signing_authorities) exists only while the CLM module is on: switching CLM on creates or
 * re-activates it, switching it off deactivates it (hidden from role pickers, grants nothing). Legal assigns a
 * specific authority as an our-side signer when sending for signature; only that person sees and signs it.
 * They see what waits for their signature and every contract they signed, nothing else.
 * An authority keeps one signature (typed, drawn or uploaded), stored encrypted with its SHA-256.
 */
class ContractSigningAuthority
{
    const GROUP = 'signing_authorities';

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /** Create the role when CLM is switched on; deactivate it when switched off. */
    public static function ensureRole(Database $db, bool $on): void
    {
        $row = $db->fetchOne("SELECT id, is_active FROM acl_groups WHERE group_name = :g", [':g' => self::GROUP]);
        if (!$row) {
            if (!$on) return;
            $db->insert('acl_groups', ['group_name' => self::GROUP, 'display_name' => 'Authorized Signers',
                'description' => 'Signs contracts for the company in the app when Legal assigns them, and sees the contracts they signed (CLM)',
                'is_active' => 1, 'is_system' => 1]);
            return;
        }
        if ((int)$row['is_active'] !== ($on ? 1 : 0)) {
            $db->update('acl_groups', ['is_active' => $on ? 1 : 0], 'id = :id', [':id' => (int)$row['id']]);
        }
    }

    /** Active user in the active role, with CLM on. */
    public function isAuthority(int $uid): bool
    {
        if ($uid <= 0 || !ContractService::enabled()) return false;
        return (bool)$this->db->fetchOne(
            "SELECT 1 FROM users u JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
              WHERE u.id = :u AND u.is_active = 1 AND g.group_name = :g AND g.is_active = 1 LIMIT 1", [':u' => $uid, ':g' => self::GROUP]);
    }

    /** Authorities Legal can pick, by name. */
    public function authorities(): array
    {
        if (!ContractService::enabled()) return [];
        return $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.full_name, u.email, COALESCE(u.job_title, '') AS job_title
               FROM users u JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
              WHERE u.is_active = 1 AND g.group_name = :g AND g.is_active = 1 ORDER BY u.full_name", [':g' => self::GROUP]);
    }

    /** The user's stored signature (no image bytes), or null. */
    public function signature(int $uid): ?array
    {
        $r = $this->db->fetchOne("SELECT kind, typed_name, title, signature_sha256, updated_at FROM user_signatures WHERE user_id = :u", [':u' => $uid]);
        return $r ?: null;
    }

    /** The stored signature image (PNG), hash checked. */
    public function signatureImage(int $uid): string
    {
        $r = $this->db->fetchOne("SELECT signature_png, signature_sha256 FROM user_signatures WHERE user_id = :u", [':u' => $uid]);
        if (!$r) return '';
        $png = (new Encryption())->decryptRaw((string)$r['signature_png']);
        if (!is_string($png) || !hash_equals((string)$r['signature_sha256'], hash('sha256', $png))) throw new RuntimeException('contracts.err_integrity');
        return $png;
    }

    /** Save (replace) the user's signature. $kind: typed | drawn | uploaded; $bytes for drawn / uploaded. */
    public function saveSignature(int $uid, string $kind, string $typedName, string $title, string $bytes): void
    {
        if (!$this->isAuthority($uid)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($kind, ['typed', 'drawn', 'uploaded'], true)) throw new InvalidArgumentException('contract-sign.err_sig_image');
        $clean = fn(string $s) => mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', mb_scrub($s, 'UTF-8')) ?? ''), 0, 200);
        $typedName = $clean($typedName);
        $title = $clean($title);
        if (mb_strlen($typedName) < 2) throw new InvalidArgumentException('contract-sign.err_name');
        require_once __DIR__ . '/ContractSignSpots.php';
        $png = $kind === 'typed' ? ContractSignSpots::typedPng($typedName) : ContractSignSpots::cleanImage($bytes);
        $sha = hash('sha256', $png);
        $old = $this->signature($uid);
        $this->db->query(
            "INSERT INTO user_signatures (user_id, kind, typed_name, title, signature_png, signature_sha256, updated_at)
             VALUES (:u, :k, :n, :t, :p, :s, :d)
             ON DUPLICATE KEY UPDATE kind = VALUES(kind), typed_name = VALUES(typed_name), title = VALUES(title),
                                     signature_png = VALUES(signature_png), signature_sha256 = VALUES(signature_sha256), updated_at = VALUES(updated_at)",
            [':u' => $uid, ':k' => $kind, ':n' => $typedName, ':t' => $title === '' ? null : $title,
             ':p' => (new Encryption())->encryptRaw($png), ':s' => $sha, ':d' => gmdate('Y-m-d H:i:s')]);
        Auth::recordEvent($uid, 'signature_saved', 'user_signatures', $uid,
                          ['old' => ['sha256' => $old['signature_sha256'] ?? null], 'new' => ['kind' => $kind, 'sha256' => $sha]]);
    }

    public function deleteSignature(int $uid): void
    {
        $old = $this->signature($uid);
        if (!$old) return;
        $this->db->query("DELETE FROM user_signatures WHERE user_id = :u", [':u' => $uid]);
        Auth::recordEvent($uid, 'signature_deleted', 'user_signatures', $uid, ['old' => ['sha256' => $old['signature_sha256']]]);
    }

    /**
     * Contracts waiting for this user's signature now: assigned to them, request out and not expired, their turn,
     * not signed, declined or locked.
     */
    public function pending(int $uid): array
    {
        if (!$this->isAuthority($uid)) return [];
        $rows = $this->db->fetchAll(
            "SELECT s.id AS signer_id, s.request_id, s.sign_order, s.viewed_at, r.signing_order, r.expires_at, r.created_at AS sent_at,
                    r.contract_id, c.title, c.contract_type, COALESCE(v.vendor_name, c.counterparty_name) AS party, u.full_name AS sent_by
               FROM contract_signers s
               JOIN contract_signature_requests r ON r.id = s.request_id
               JOIN contracts c ON c.id = r.contract_id
               LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
               LEFT JOIN users u ON u.id = r.created_by
              WHERE s.user_id = :u AND s.signed_at IS NULL AND s.declined_at IS NULL AND s.locked_at IS NULL
                AND r.status = 'out' AND r.expires_at > :now
                AND NOT EXISTS (SELECT 1 FROM contract_identity_tasks t WHERE t.kind = 'signer' AND t.ref_id = s.id AND t.status = 'open')
              ORDER BY r.expires_at, s.id", [':u' => $uid, ':now' => gmdate('Y-m-d H:i:s')]);
        $out = [];
        foreach ($rows as $r) {
            if ($r['signing_order'] === 'sequential') {
                // Their turn only when no earlier signer is still open.
                $before = $this->db->fetchOne("SELECT COUNT(*) n FROM contract_signers WHERE request_id = :r AND sign_order < :o
                                                  AND signed_at IS NULL", [':r' => (int)$r['request_id'], ':o' => (int)$r['sign_order']]);
                if ((int)$before['n'] > 0) continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Every contract this user signed in the app, the newest first, whatever became of it since. */
    public function signed(int $uid): array
    {
        if (!$this->isAuthority($uid)) return [];
        return $this->db->fetchAll(
            "SELECT s.id AS signer_id, s.signed_at, IF(r.status = 'out' AND r.expires_at <= UTC_TIMESTAMP(), 'expired', r.status) AS request_status,
                    r.status = 'completed' AND r.certificate_sha256 IS NOT NULL AS has_certificate, c.title, c.contract_type, c.status, COALESCE(v.vendor_name, c.counterparty_name) AS party
               FROM contract_signers s
               JOIN contract_signature_requests r ON r.id = s.request_id
               JOIN contracts c ON c.id = r.contract_id
               LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
              WHERE s.user_id = :u AND s.signed_at IS NOT NULL ORDER BY s.signed_at DESC, s.id DESC", [':u' => $uid]);
    }

    public function pendingCount(int $uid): int
    {
        return count($this->pending($uid));
    }
}
