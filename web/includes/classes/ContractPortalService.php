<?php
/**
 * ContractPortalService - the CLM vendor portal (secure expiring links).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal shares one version of a contract with someone on the other party's
 * legal team. They get an emailed link to contract-portal.php where they can
 * download the version (internal comments left out, stamped so their reply is
 * matched to it), upload their reply, send a message, or say they agree.
 *
 * Security:
 *   - The link token (32 random bytes) is never stored: only its SHA-256.
 *   - Holding the link is not enough. Every browser session must enter a
 *     one-time code emailed to the recipient (6 digits, 10 minutes, 5 tries
 *     per code, at most 5 codes an hour). 20 wrong codes in all lock the link.
 *   - A link expires (1 to 60 days), can be revoked, and is superseded when
 *     the same person is sent a newer link for the same contract.
 *   - Uploads go through ContractService::addVersion (type check, size limit,
 *     malware scan, silent-change check) as a counterparty version, and stop
 *     once the contract is Ready for Signature or closed.
 *   - Every action is in the contract's hash-chained activity log.
 */

require_once __DIR__ . '/ContractPortalEdit.php';

class ContractPortalService
{
    use ContractOtp, ContractPortalEdit;

    const MIN_DAYS = 1;
    const MAX_DAYS = 60;
    const DEFAULT_DAYS = 14;
    const OTP_TTL = 600;           // seconds a code is good for
    const OTP_TRIES = 5;           // wrong entries before a code is void
    const OTP_GAP = 60;            // seconds between codes
    const OTP_PER_HOUR = 5;
    const LOCK_AFTER = 20;         // wrong codes in all before the link locks
    const VERIFIED_TTL = 8 * 3600; // a verified browser session lasts this long
    const MAX_UPLOADS = 25;        // per link
    const UPLOAD_GAP = 15;         // seconds between uploads
    const MAX_MESSAGES = 50;       // per link
    const MESSAGE_MAX = 4000;
    const MAX_DRAFT_SAVES = 500;   // per link, in the browser editor
    const MAX_EDIT_CALLS = 240;    // opening, saving, checking, per link and hour
    const SENDING_TTL = 300;       // seconds a draft counts as being sent
    const DRAFT_GAP = 2;           // seconds between saved drafts
    const SESSION_KEY = 'clm_portal_verified';

    private Database $db;
    private ContractService $svc;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function linkUrl(string $token): string
    {
        return baseUrl('contract-portal.php?t=' . rawurlencode($token));
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private static function ts(?string $utc): int
    {
        return $utc ? (int)strtotime($utc . ' UTC') : 0;
    }

    private static function clean(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', mb_scrub($s, 'UTF-8')) ?? ''), 0, $max);
    }

    /** "j***@example.com": enough for the recipient to recognize, not to harvest. */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false || $at < 1) return '***';
        return mb_substr($email, 0, 1) . '***' . substr($email, $at);
    }

    // ------------------------------------------------------------------
    // Legal side
    // ------------------------------------------------------------------

    /** Legal-side users and procurement delegates may share; not once the contract is closed. */
    public function canShare(array $c, array $contract): bool
    {
        if (in_array((string)$contract['status'], ContractService::CLOSED, true)) return false;
        return ContractService::isLegalSide($c) || $this->svc->isDelegate((int)$contract['id'], (int)$c['uid']);
    }

    /**
     * Create a link for one version and (optionally) email it.
     * Returns ['id' => linkId, 'url' => link, 'emailed' => bool].
     * The URL is returned for the sender to copy. The token is also stored
     * encrypted (lookups use only its hash), so the sender's side can show the
     * link again later with reveal(); every reveal is logged.
     */
    public function create(array $c, int $contractId, int $versionId, string $email, string $name, int $days,
                           bool $allowUpload, string $message, bool $sendEmail, string $editMode = 'none'): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canShare($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->svc->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) {
            throw new InvalidArgumentException('contracts.err_portal_email');
        }
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) throw new InvalidArgumentException('contracts.err_portal_days');
        if (!in_array($editMode, self::editModes(), true)) throw new InvalidArgumentException('contracts.err_portal_mode');
        if (!$allowUpload || $v['mime_type'] === ContractService::PDF) $editMode = 'none'; // nothing to edit, or no way back
        $name = self::clean(str_replace(["\r", "\n"], ' ', $name), 200);
        $message = self::clean($message, self::MESSAGE_MAX);
        // A Word version must produce a clean copy before anyone gets a link to it.
        if ($v['mime_type'] !== ContractService::PDF) $this->svc->shareableCopy($contractId, $v);

        $token = bin2hex(random_bytes(32));
        $now = self::now();
        $expires = gmdate('Y-m-d H:i:s', time() + $days * 86400);
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            // One live link per person per contract: older ones stop working.
            $old = $this->db->fetchAll(
                "SELECT id FROM contract_portal_links WHERE contract_id = :c AND recipient_email = :e AND revoked_at IS NULL",
                [':c' => $contractId, ':e' => $email]);
            foreach ($old as $o) {
                $this->db->update('contract_portal_links', ['revoked_at' => $now, 'revoked_by' => $c['uid'] ?: null, 'revoke_reason' => 'superseded'],
                                  'id = :id', [':id' => (int)$o['id']]);
            }
            $id = (int)$this->db->insert('contract_portal_links', [
                'contract_id' => $contractId, 'version_id' => (int)$v['id'], 'token_hash' => self::hashToken($token),
                'token_enc' => $this->enc()->encrypt($token),
                'recipient_email' => $email, 'recipient_name' => $name,
                'message' => $message !== '' ? $this->enc()->encrypt($message) : null,
                'allow_upload' => $allowUpload ? 1 : 0, 'edit_mode' => $editMode, 'created_by' => $c['uid'] ?: null,
                'created_at' => $now, 'expires_at' => $expires,
            ]);
            if ($editMode !== 'none') $this->carryDraft(array_column($old, 'id'), $id, (int)$v['id'], $name, $editMode);
            $this->svc->logEvent($contractId, $c, 'portal_link_created', [
                'link' => $id, 'version' => (int)$v['version_no'], 'email' => $email, 'expires' => $expires,
                'upload' => $allowUpload, 'edit' => $editMode, 'superseded' => array_map(fn($o) => (int)$o['id'], $old),
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_portal_link', 'contracts', $contractId,
                          ['new' => ['link' => $id, 'version' => (int)$v['version_no'], 'email' => $email, 'expires' => $expires]]);
        $url = self::linkUrl($token);
        $emailed = false;
        if ($sendEmail) {
            $emailed = $this->mail('contract_portal_link', [
                'recipient_name' => $name !== '' ? $name : $email,
                'contract_title' => (string)$contract['title'],
                'sender_name' => (string)($c['name'] ?? ''),
                'company_name' => (string)getAppConfig('company_name', ''),
                'version_no' => (string)(int)$v['version_no'],
                'message' => $message,
                'expires_at' => ContractService::localTime($expires),
                'portal_url' => $url,
            ], $email);
            $this->svc->logEvent($contractId, $c, $emailed ? 'portal_link_emailed' : 'portal_link_email_failed', ['link' => $id, 'email' => $email]);
        }
        return ['id' => $id, 'url' => $url, 'emailed' => $emailed];
    }

    public function revoke(array $c, int $contractId, int $linkId): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!(ContractService::isLegalSide($c) || $this->svc->isDelegate($contractId, (int)$c['uid']))) throw new RuntimeException('contracts.err_denied');
        $l = $this->db->fetchOne("SELECT * FROM contract_portal_links WHERE id = :id AND contract_id = :c", [':id' => $linkId, ':c' => $contractId]);
        if (!$l) throw new InvalidArgumentException('contracts.err_portal_link');
        if ($l['revoked_at'] !== null) return;
        $this->db->beginTransaction();
        try {
            $this->db->update('contract_portal_links', ['revoked_at' => self::now(), 'revoked_by' => $c['uid'] ?: null, 'revoke_reason' => 'revoked'],
                              'id = :id', [':id' => $linkId]);
            $this->svc->logEvent($contractId, $c, 'portal_link_revoked', ['link' => $linkId, 'email' => (string)$l['recipient_email']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_portal_revoke', 'contracts', $contractId, ['old' => ['link' => $linkId]]);
    }

    /**
     * Show a link again (for example to paste into a message after the email
     * went out). Same rights as revoking; only a link that still works; logged
     * in the contract's activity and the audit log. Returns the URL.
     */
    public function reveal(array $c, int $contractId, int $linkId): string
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!(ContractService::isLegalSide($c) || $this->svc->isDelegate($contractId, (int)$c['uid']))) throw new RuntimeException('contracts.err_denied');
        $l = $this->db->fetchOne("SELECT * FROM contract_portal_links WHERE id = :id AND contract_id = :c", [':id' => $linkId, ':c' => $contractId]);
        if (!$l) throw new InvalidArgumentException('contracts.err_portal_link');
        if ($this->state($l, $contract) !== 'open') throw new RuntimeException('contracts.err_portal_reveal_closed');
        $token = $l['token_enc'] ? $this->enc()->decrypt((string)$l['token_enc']) : null;
        if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/', $token) || !hash_equals((string)$l['token_hash'], self::hashToken($token))) {
            throw new RuntimeException('contracts.err_portal_reveal_old');
        }
        $this->svc->logEvent($contractId, $c, 'portal_link_revealed', ['link' => $linkId, 'email' => (string)$l['recipient_email']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_portal_reveal', 'contracts', $contractId, ['link' => $linkId]);
        return self::linkUrl($token);
    }

    /** Links of a contract, newest first, with their state. */
    public function links(int $contractId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT l.id, l.contract_id, l.version_id, l.recipient_email, l.recipient_name, l.allow_upload, l.edit_mode, l.created_at, l.expires_at,
                    l.revoked_at, l.revoke_reason, l.first_opened_at, l.last_opened_at, l.open_count, l.verified_at, l.upload_count,
                    (l.token_enc IS NOT NULL) AS can_reveal, v.version_no, u.full_name AS created_by_name
               FROM contract_portal_links l
               JOIN contract_versions v ON v.id = l.version_id
               LEFT JOIN users u ON u.id = l.created_by
              WHERE l.contract_id = :c ORDER BY l.id DESC LIMIT 200", [':c' => $contractId]);
        $contract = $this->svc->get($contractId);
        foreach ($rows as &$r) $r['state'] = $this->state($r, $contract);
        unset($r);
        return $rows;
    }

    /** Messages and agreements from the other party, newest first. */
    public function messages(int $contractId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT m.id, m.link_id, m.kind, m.body, m.created_at, m.ip_address, v.version_no, l.recipient_email, l.recipient_name
               FROM contract_portal_messages m
               JOIN contract_portal_links l ON l.id = m.link_id
               JOIN contract_versions v ON v.id = m.version_id
              WHERE m.contract_id = :c ORDER BY m.id DESC LIMIT 200", [':c' => $contractId]);
        foreach ($rows as &$r) {
            $b = $r['body'] !== '' ? $this->enc()->decrypt((string)$r['body']) : '';
            $r['body'] = is_string($b) ? $b : '';
        }
        unset($r);
        return $rows;
    }

    // ------------------------------------------------------------------
    // Portal side (no login): everything below takes a link row from
    // findByToken(), never an id from the request.
    // ------------------------------------------------------------------

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $l = $this->db->fetchOne("SELECT * FROM contract_portal_links WHERE token_hash = :h", [':h' => self::hashToken($token)]);
        return $l ?: null;
    }

    /** open | expired | revoked | superseded | locked | closed | invalid */
    public function state(array $l, ?array $contract = null): string
    {
        if (!ContractService::enabled()) return 'invalid';
        $contract ??= $this->svc->get((int)$l['contract_id']);
        if (!$contract) return 'invalid';
        if ($l['revoked_at'] !== null) {
            return in_array($l['revoke_reason'], ['superseded', 'locked'], true) ? (string)$l['revoke_reason'] : 'revoked';
        }
        if (self::ts($l['expires_at']) <= time()) return 'expired';
        if (in_array((string)$contract['status'], ContractService::CLOSED, true)) return 'closed';
        return 'open';
    }

    /** What the portal shows once the visitor is verified. */
    public function view(array $l): array
    {
        $contract = $this->svc->get((int)$l['contract_id']);
        $v = $this->svc->version((int)$l['contract_id'], (int)$l['version_id']);
        $msg = $l['message'] !== null && $l['message'] !== '' ? $this->enc()->decrypt((string)$l['message']) : '';
        $uploads = $this->db->fetchAll(
            "SELECT version_no, original_filename, file_size, sha256, uploaded_at, note FROM contract_versions
              WHERE portal_link_id = :l ORDER BY version_no DESC", [':l' => (int)$l['id']]);
        $sent = $this->db->fetchAll(
            "SELECT kind, created_at FROM contract_portal_messages WHERE link_id = :l ORDER BY id DESC LIMIT 50", [':l' => (int)$l['id']]);
        $from = $this->db->fetchOne("SELECT full_name FROM users WHERE id = :u", [':u' => (int)$l['created_by']]);
        return [
            'title' => (string)$contract['title'],
            'type' => (string)$contract['contract_type'],
            'status' => (string)$contract['status'],
            'version_no' => (int)$v['version_no'],
            'filename' => (string)$v['original_filename'],
            'is_pdf' => $v['mime_type'] === ContractService::PDF,
            'sha256' => (string)$v['sha256'],
            'message' => is_string($msg) ? $msg : '',
            'from' => (string)($from['full_name'] ?? ''),
            'expires_at' => (string)$l['expires_at'],
            'can_upload' => $this->canUploadVia($l, $contract),
            'edit' => $this->editInfo($l),
            'upload_blocked' => (int)$l['allow_upload'] === 1 && !$this->canUploadVia($l, $contract),
            'uploads' => $uploads,
            'sent' => $sent,
        ];
    }

    private function canUploadVia(array $l, array $contract): bool
    {
        return (int)$l['allow_upload'] === 1
            && !in_array((string)$contract['status'], ContractService::NO_UPLOAD, true)
            && (int)$l['upload_count'] < self::MAX_UPLOADS;
    }

    /** The actor recorded for portal actions (never has a user id). */
    public static function portalCtx(array $l): array
    {
        $ip = '';
        try { $ip = (string)Security::getInstance()->getClientIP(); } catch (Throwable $e) {}
        $who = $l['recipient_name'] !== '' ? $l['recipient_name'] . ' <' . $l['recipient_email'] . '>' : (string)$l['recipient_email'];
        return ['uid' => 0, 'name' => mb_substr($who . ' (portal)', 0, 255), 'admin' => false, 'cyber' => false, 'legal' => false,
                'procurement' => false, 'ip' => $ip, 'portal_link_id' => (int)$l['id']];
    }

    private function requireOpen(array $l): array
    {
        $contract = $this->svc->get((int)$l['contract_id']);
        if ($this->state($l, $contract) !== 'open') throw new RuntimeException('contract-portal.err_closed');
        return $contract;
    }

    public function markOpened(array $l): void
    {
        $now = self::now();
        $this->db->query(
            "UPDATE contract_portal_links SET open_count = open_count + 1, last_opened_at = :n, first_opened_at = COALESCE(first_opened_at, :n2) WHERE id = :id",
            [':n' => $now, ':n2' => $now, ':id' => (int)$l['id']]);
    }

    public function isVerified(array $l): bool
    {
        if ($l['verified_at'] === null) return false;
        $s = $_SESSION[self::SESSION_KEY][(int)$l['id']] ?? null;
        return is_array($s) && hash_equals((string)($s['h'] ?? ''), (string)$l['token_hash']) && (int)($s['t'] ?? 0) > time() - self::VERIFIED_TTL;
    }

    /** Email a one-time code. Returns 'sent' | 'wait' | 'limit' | 'failed'. */
    public function sendCode(array $l): string
    {
        $contract = $this->requireOpen($l);
        $claim = $this->otpClaimSend('contract_portal_links', (int)$l['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('contract_portal_links', (int)$l['id'], self::otpHash($l, $code));
        $ok = $this->mail('contract_portal_code', [
            'recipient_name' => $l['recipient_name'] !== '' ? (string)$l['recipient_name'] : (string)$l['recipient_email'],
            'contract_title' => (string)$contract['title'],
            'company_name' => (string)getAppConfig('company_name', ''),
            'code' => $code,
            'minutes' => (string)intdiv(self::OTP_TTL, 60),
        ], (string)$l['recipient_email']);
        $this->svc->logEvent((int)$l['contract_id'], self::portalCtx($l), $ok ? 'portal_code_sent' : 'portal_code_failed', ['link' => (int)$l['id']]);
        return $ok ? 'sent' : 'failed';
    }

    private static function otpHash(array $l, string $code): string
    {
        return hash('sha256', $l['id'] . ':' . $l['token_hash'] . ':' . $code);
    }

    /** Check a code. Returns 'ok' | 'wrong' | 'expired' | 'locked'. Attempts are counted atomically (ContractOtp). */
    public function verifyCode(array $l, string $code): string
    {
        $this->requireOpen($l);
        $code = preg_replace('/\s+/', '', $code);
        [$res, $failed] = $this->otpCheck('contract_portal_links', (int)$l['id'], 'revoked_at IS NULL', fn($c) => self::otpHash($l, $c), $code);
        $ctx = self::portalCtx($l);
        if ($res === 'ok') {
            // New session id: a session fixed before the code was entered is worthless.
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                try { Session::getInstance()->regenerateId(); } catch (Throwable $e) { @session_regenerate_id(true); }
            }
            $_SESSION[self::SESSION_KEY][(int)$l['id']] = ['h' => (string)$l['token_hash'], 't' => time()];
            $this->svc->logEvent((int)$l['contract_id'], $ctx, 'portal_verified', ['link' => (int)$l['id']]);
            return 'ok';
        }
        if ($res !== 'wrong') return $res;
        if ($failed >= self::LOCK_AFTER) {
            $st = $this->db->query("UPDATE contract_portal_links SET revoked_at = :n, revoke_reason = 'locked', otp_hash = NULL WHERE id = :id AND revoked_at IS NULL",
                                   [':n' => self::now(), ':id' => (int)$l['id']]);
            if ($st->rowCount() === 1) {
                $this->svc->logEvent((int)$l['contract_id'], $ctx, 'portal_locked', ['link' => (int)$l['id'], 'failed' => $failed]);
                $this->notifyLegal($l, 'locked', '');
            }
            return 'locked';
        }
        $this->svc->logEvent((int)$l['contract_id'], $ctx, 'portal_code_wrong', ['link' => (int)$l['id'], 'failed' => $failed]);
        return 'wrong';
    }

    /** [bytes, filename, mime] of the shared version for a verified visitor. */
    public function download(array $l): array
    {
        $this->requireOpen($l);
        if (!$this->isVerified($l)) throw new RuntimeException('contract-portal.err_verify');
        $v = $this->svc->version((int)$l['contract_id'], (int)$l['version_id']);
        if (!$v) throw new RuntimeException('contract-portal.err_closed');
        if ($v['mime_type'] === ContractService::PDF) {
            $bytes = $this->svc->versionBytes($v);
            $removed = 0;
        } else {
            [$bytes, $rm] = $this->svc->shareableCopy((int)$l['contract_id'], $v);
            $removed = count($rm);
        }
        $this->svc->logEvent((int)$l['contract_id'], self::portalCtx($l), 'portal_download',
                             ['link' => (int)$l['id'], 'version' => (int)$v['version_no'], 'removed' => $removed, 'sha256' => hash('sha256', $bytes)]);
        return [$bytes, (string)$v['original_filename'], (string)$v['mime_type']];
    }

    /** A reply from the other party. Returns the new version id. */
    public function upload(array $l, string $tmpPath, string $origName, string $note): int
    {
        $contract = $this->requireOpen($l);
        if (!$this->isVerified($l)) throw new RuntimeException('contract-portal.err_verify');
        if (!$this->canUploadVia($l, $contract)) throw new RuntimeException('contract-portal.err_upload_closed');
        if (self::ts($l['last_upload_at']) > time() - self::UPLOAD_GAP) throw new RuntimeException('contract-portal.err_slow_down');
        $note = self::clean($note, 1000);
        // Claim the slot first, so two parallel posts cannot both pass the limits.
        $claimed = $this->db->query(
            "UPDATE contract_portal_links SET upload_count = upload_count + 1, last_upload_at = :n
              WHERE id = :id AND upload_count < :max AND (last_upload_at IS NULL OR last_upload_at <= :gap)",
            [':n' => self::now(), ':id' => (int)$l['id'], ':max' => self::MAX_UPLOADS, ':gap' => gmdate('Y-m-d H:i:s', time() - self::UPLOAD_GAP)]);
        if (method_exists($claimed, 'rowCount') && $claimed->rowCount() !== 1) throw new RuntimeException('contract-portal.err_slow_down');
        try {
            $vid = $this->svc->addVersion(self::portalCtx($l), (int)$l['contract_id'], $tmpPath, $origName, 'counterparty', null, $note,
                                          (int)$l['version_id']);
        } catch (Throwable $e) {
            $this->db->query("UPDATE contract_portal_links SET upload_count = GREATEST(upload_count, 1) - 1 WHERE id = :id", [':id' => (int)$l['id']]);
            throw $e;
        }
        $v = $this->svc->version((int)$l['contract_id'], $vid);
        $this->notifyLegal($l, 'upload', $note, (int)($v['version_no'] ?? 0));
        return $vid;
    }

    /** A message, or "we agree to this version" ($kind 'agreed'). */
    public function post(array $l, string $kind, string $body): void
    {
        $this->requireOpen($l);
        if (!$this->isVerified($l)) throw new RuntimeException('contract-portal.err_verify');
        if (!in_array($kind, ['message', 'agreed'], true)) throw new InvalidArgumentException('contract-portal.err_generic');
        $body = self::clean($body, self::MESSAGE_MAX);
        if ($kind === 'message' && $body === '') throw new InvalidArgumentException('contract-portal.err_message_empty');
        $n = (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM contract_portal_messages WHERE link_id = :l", [':l' => (int)$l['id']])['n'] ?? 0);
        if ($n >= self::MAX_MESSAGES) throw new RuntimeException('contract-portal.err_message_limit');
        $ctx = self::portalCtx($l);
        $v = $this->svc->version((int)$l['contract_id'], (int)$l['version_id']);
        $this->db->beginTransaction();
        try {
            $mid = (int)$this->db->insert('contract_portal_messages', [
                'link_id' => (int)$l['id'], 'contract_id' => (int)$l['contract_id'], 'version_id' => (int)$l['version_id'],
                'kind' => $kind, 'body' => $this->enc()->encrypt($body), 'ip_address' => mb_substr($ctx['ip'], 0, 45), 'created_at' => self::now(),
            ]);
            $this->svc->logEvent((int)$l['contract_id'], $ctx, $kind === 'agreed' ? 'portal_agreed' : 'portal_message', [
                'link' => (int)$l['id'], 'message' => $mid, 'version' => (int)$v['version_no'], 'sha256' => hash('sha256', $body),
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($l, $kind, $body, (int)$v['version_no']);
    }

    // ------------------------------------------------------------------
    // Email
    // ------------------------------------------------------------------

    private function mail(string $key, array $plain, string $to): bool
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            $r = $mail->sendContractEmail($key, $plain, $to);
            return !empty($r['success']);
        } catch (Throwable $e) {
            error_log('Contract portal email (' . $key . '): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Who hears about portal activity: the contract's legal owner, or every active legal group member when it has
     * none. For a restricted contract the group is cut down to the members on its access list: the email names the
     * contract and the other party, which the rest of the group may not see.
     */
    public function legalRecipients(array $contract): array
    {
        if (!empty($contract['legal_owner_id'])) {
            $o = $this->db->fetchOne("SELECT email FROM users WHERE id = :u AND is_active = 1", [':u' => (int)$contract['legal_owner_id']]);
            if ($o && filter_var((string)$o['email'], FILTER_VALIDATE_EMAIL)) return [(string)$o['email']];
        }
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.email FROM users u
               JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
              WHERE g.group_name = 'legal' AND g.is_active = 1 AND u.is_active = 1 AND u.email <> ''");
        if (!empty($contract['restricted'])) {
            $may = ContractPolicy::mayNotify($this->db, $contract, array_column($rows, 'id'));
            $rows = array_values(array_filter($rows, fn($r) => in_array((int)$r['id'], $may, true)));
        }
        $emails = array_values(array_unique(array_filter(array_map(fn($r) => (string)$r['email'], $rows), fn($e) => (bool)filter_var($e, FILTER_VALIDATE_EMAIL))));
        return array_slice($emails, 0, 50);
    }

    /** Tell legal what the other party did. $what: upload | message | agreed | locked. */
    private function notifyLegal(array $l, string $what, string $text, int $versionNo = 0): void
    {
        try {
            $contract = $this->svc->get((int)$l['contract_id']);
            if (!$contract) return;
            $plain = [
                'contract_title' => (string)$contract['title'],
                'party' => (string)($contract['vendor_name'] ?: $contract['counterparty_name'] ?: '-'),
                'who' => $l['recipient_name'] !== '' ? $l['recipient_name'] . ' (' . $l['recipient_email'] . ')' : (string)$l['recipient_email'],
                'activity' => [
                    'upload' => 'Uploaded a new version' . ($versionNo ? ' (v' . $versionNo . ')' : ''),
                    'message' => 'Sent a message',
                    'agreed' => 'Agreed to v' . $versionNo . ' as shared',
                    'locked' => 'Entered too many wrong codes: the link is locked',
                ][$what] ?? $what,
                'text' => $text,
                'contract_url' => baseUrl('legal-contract.php?id=' . (int)$contract['id'] . '#portal'),
            ];
            $sent = 0;
            foreach ($this->legalRecipients($contract) as $to) {
                if ($this->mail('contract_portal_activity', $plain, $to)) $sent++;
            }
            $this->svc->logEvent((int)$contract['id'], self::portalCtx($l), 'portal_legal_notified', ['link' => (int)$l['id'], 'what' => $what, 'sent' => $sent]);
        } catch (Throwable $e) {
            error_log('Contract portal notify: ' . $e->getMessage());
        }
    }
}
