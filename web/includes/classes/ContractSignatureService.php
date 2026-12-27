<?php
/**
 * ContractSignatureService - built-in electronic signature for CLM.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal sends the version locked by "Ready for Signature" to one or more
 * signers (ours and theirs), all at once or in order. Everyone signs the
 * same fixed PDF, made when the request is created; its SHA-256 is recorded
 * with every signature.
 *
 * A signer (no login) opens their emailed link on contract-sign.php and:
 *   1. enters a one-time code emailed to them (attribution to the mailbox),
 *   2. consents to electronic records and signatures (text hash recorded),
 *   3. opens the document,
 *   4. types their name and confirms their intent to sign that document.
 * They may decline instead, with a reason; that ends the request.
 *
 * When the last signer signs, a certificate of completion (every signer's
 * steps, times, IP and the document hashes) is appended, the PDF is sealed
 * (ContractSeal), and the contract moves to Executed. Everyone is emailed.
 *
 * Every step is in the contract's hash-chained activity log. This is a
 * simple electronic signature (ESIGN, UETA, eIDAS Art. 25(1)); it is not an
 * advanced or qualified signature.
 *
 * Security mirrors the vendor portal: link tokens are never stored (SHA-256
 * only), every browser session needs a code (10 minutes, 5 tries, 1 a
 * minute, 5 an hour), 20 wrong codes lock the signer, and every action takes
 * the signer row found by token, never an id from the request.
 */

// The class is split into parts by concern; each part is a trait in includes/classes/ContractSignature/.
require_once __DIR__ . '/ContractSignature/SignerFlow.php';
require_once __DIR__ . '/ContractSignature/Layout.php';
require_once __DIR__ . '/ContractSignature/Finalize.php';
require_once __DIR__ . '/ContractSignature/Authority.php';
require_once __DIR__ . '/ContractSignature/Connector.php';

class ContractSignatureService
{
    use ContractSignerFlow, ContractSignLayout, ContractSignFinalize, ContractSignAuthority, ContractSignConnector;

    use ContractOtp;

    const MIN_DAYS = 1;
    const MAX_DAYS = 60;
    const DEFAULT_DAYS = 30;
    const MAX_SIGNERS = 10;
    const AFTER_DAYS = 60;          // signers may download the executed copy this long
    const OTP_TTL = 600;
    const OTP_TRIES = 5;
    const OTP_GAP = 60;
    const OTP_PER_HOUR = 5;
    const LOCK_AFTER = 20;
    const VERIFIED_TTL = 8 * 3600;
    const MESSAGE_MAX = 4000;
    const REASON_MAX = 2000;
    const SESSION_KEY = 'clm_sign_verified';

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

    public static function signUrl(string $token): string
    {
        return baseUrl('contract-sign.php?t=' . rawurlencode($token));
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

    private static function oneLine(string $s, int $max): string
    {
        return self::clean(preg_replace('/\s+/u', ' ', $s) ?? '', $max);
    }

    /** The consent text a signer agrees to (current language). Its SHA-256 is recorded. */
    public static function consentText(): string
    {
        return t('contract-sign.consent_text');
    }

    // ------------------------------------------------------------------
    // Legal side
    // ------------------------------------------------------------------

    /** Only legal-side users send for signature, void or resend. */
    public static function canManage(array $c): bool
    {
        return ContractService::isLegalSide($c);
    }

    /** Why this contract cannot be sent for signature now (i18n key) or ''. */
    public function blocker(array $contract): string
    {
        if ((string)$contract['status'] !== 'ready_for_signature' || empty($contract['signature_version_id'])) return 'contracts.err_sign_status';
        if ($this->openRequest((int)$contract['id'])) return 'contracts.err_sign_open';
        if ($this->connectorOpen((int)$contract['id'])) return 'contracts.err_ds_open';
        if (!ContractSeal::available()) return 'contracts.err_sign_unavailable';
        $v = $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']);
        if (!$v) return 'contracts.err_signature_version';
        if ($v['mime_type'] !== ContractService::PDF && !ContractOffice::available()) return 'contracts.err_sign_unavailable';
        // Approval rules are checked again at the moment of sending, against the terms and rules as they are now.
        if (!class_exists('ContractApprovalService')) require_once __DIR__ . '/ContractApprovalService.php';
        return (new ContractApprovalService($this->db, $this->svc))->dispatchIssue($contract);
    }

    public function openRequest(int $contractId): ?array
    {
        // An overdue request counts as expired (requestState), so it does not block a new one.
        $r = $this->db->fetchOne("SELECT * FROM contract_signature_requests WHERE contract_id = :c AND status = 'out' AND expires_at > :now
                                  ORDER BY id DESC LIMIT 1", [':c' => $contractId, ':now' => self::now()]);
        return $r ?: null;
    }

    /**
     * Send the locked version for signature.
     * $signers: [['name', 'email', 'title', 'company', 'party' => ours|theirs], ...] in signing order.
     * Returns ['id' => request id, 'links' => [['name', 'email', 'url', 'emailed'], ...]] (links shown once).
     */
    public function create(array $c, int $contractId, array $signers, bool $sequential, int $days, string $message, array $spotChoice = [], bool $confirmed = false): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $block = $this->blocker($contract);
        if ($block !== '') throw new RuntimeException($block);
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) throw new InvalidArgumentException('contracts.err_sign_days');
        $list = $this->validSigners($signers);
        $message = self::clean($message, self::MESSAGE_MAX);
        $v = $this->svc->version($contractId, (int)$contract['signature_version_id']);
        if ($this->svc->finalityIssues($v)) throw new ContractNotFinalError($this->svc->finalityDetail($v));

        // The one PDF everyone signs: normalized so the seal can be added later.
        // The same bytes the designer showed, so placed fields land where they were put.
        $seal = new ContractSeal($this->db);
        $cache = $this->signCache($v);
        $this->heldBack($cache, $contractId, $list, $confirmed);
        $pdf = $cache['pdf'];
        $pages = $seal->pageCount($pdf);
        if ($pages < 1) throw new RuntimeException('contracts.err_sign_pdf');
        $sha = hash('sha256', $pdf);
        $now = self::now();
        $expires = gmdate('Y-m-d H:i:s', time() + $days * 86400);
        // Signature spots in the very PDF that is signed, and who signs in each.
        require_once __DIR__ . '/ContractSignSpots.php';
        $spots = array_merge($cache['spots'], ContractSignSpots::placedSpots($this->layoutFields($v, $cache['sizes']), $cache['sizes']));
        $groups = ContractSignSpots::assign($spots, $list, $spotChoice);

        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            // The PDF took a while: everything that allowed this is asked again.
            $contract = $this->svc->get($contractId) ?? ['status' => ''];
            $block = $this->blocker($contract);
            if ($block !== '') throw new RuntimeException($block);
            if ((int)$contract['signature_version_id'] !== (int)$v['id']) throw new RuntimeException('contracts.err_signature_version');
            $rid = (int)$this->db->insert('contract_signature_requests', [
                'contract_id' => $contractId, 'version_id' => (int)$v['id'], 'status' => 'out',
                'signing_order' => $sequential ? 'sequential' : 'parallel',
                'document_pdf' => $this->enc()->encryptRaw($pdf), 'document_sha256' => $sha, 'document_pages' => $pages,
                'message' => $message !== '' ? $this->enc()->encrypt($message) : null,
                'created_by' => $c['uid'] ?: null, 'created_at' => $now, 'expires_at' => $expires,
            ]);
            $sids = [];
            foreach ($list as $i => $s) {
                $sids[$i + 1] = (int)$this->db->insert('contract_signers', [
                    'request_id' => $rid, 'contract_id' => $contractId, 'sign_order' => $sequential ? $i + 1 : 1,
                    'party' => $s['party'], 'name' => $s['name'], 'email' => $s['email'], 'title' => $s['title'], 'company' => $s['company'],
                    'user_id' => $s['user_id'],
                    // Replaced with a real token when the signer is invited.
                    'token_hash' => self::hashToken(bin2hex(random_bytes(32))),
                ]);
            }
            foreach ($groups as &$g) $g['signer_id'] = $g['signer'] !== null ? ($sids[$g['signer']] ?? null) : null;
            unset($g);
            $this->db->update('contract_signature_requests', ['spots_json' => json_encode(['spots' => $spots, 'groups' => $groups], JSON_UNESCAPED_UNICODE)],
                              'id = :id', [':id' => $rid]);
            $this->svc->logEvent($contractId, $c, 'sign_request_created', [
                'request' => $rid, 'version' => (int)$v['version_no'], 'version_sha256' => (string)$v['sha256'],
                'document_sha256' => $sha, 'pages' => $pages, 'confirmed' => $confirmed, 'order' => $sequential ? 'sequential' : 'parallel', 'expires' => $expires,
                'signers' => array_map(fn($s) => $s['email'], $list),
                'spots' => array_map(fn($g) => ['spots' => $g['spots'], 'pages' => $g['pages'], 'signer' => $g['signer'] !== null ? ($list[$g['signer'] - 1]['email'] ?? null) : null], $groups),
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_sign_request', 'contracts', $contractId,
                          ['new' => ['request' => $rid, 'signers' => array_map(fn($s) => $s['email'], $list)]]);
        return ['id' => $rid, 'links' => $this->inviteDue($rid, $c)];
    }

    /** Validated, de-duplicated signer rows (blank rows skipped). */
    private function validSigners(array $rows): array
    {
        $out = []; $seen = [];
        $sa = null;
        foreach ($rows as $r) {
            $uid = (int)($r['authority'] ?? 0);
            if ($uid > 0) {
                // A signing authority signs for our side in the app: who they are comes from their account, not the form.
                $sa ??= new ContractSigningAuthority($this->db);
                if (!$sa->isAuthority($uid)) throw new InvalidArgumentException('contracts.err_sign_authority');
                $u = $this->db->fetchOne("SELECT full_name, email, job_title FROM users WHERE id = :u", [':u' => $uid]);
                $r = ['name' => (string)$u['full_name'], 'email' => (string)$u['email'], 'party' => 'ours',
                      'title' => trim((string)($r['title'] ?? '')) !== '' ? (string)$r['title'] : (string)($u['job_title'] ?? ''),
                      'company' => trim((string)($r['company'] ?? '')) !== '' ? (string)$r['company'] : (string)getAppConfig('company_name', '')];
            }
            $name = self::oneLine((string)($r['name'] ?? ''), 200);
            $email = strtolower(trim((string)($r['email'] ?? '')));
            if ($name === '' && $email === '') continue;
            if ($name === '') throw new InvalidArgumentException('contracts.err_sign_name');
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) {
                throw new InvalidArgumentException('contracts.err_sign_email');
            }
            if (isset($seen[$email])) throw new InvalidArgumentException('contracts.err_sign_duplicate');
            $seen[$email] = true;
            $party = ($r['party'] ?? '') === 'ours' ? 'ours' : 'theirs';
            $out[] = ['name' => $name, 'email' => $email, 'party' => $party, 'user_id' => $uid > 0 ? $uid : null,
                      'title' => self::oneLine((string)($r['title'] ?? ''), 200), 'company' => self::oneLine((string)($r['company'] ?? ''), 200)];
        }
        if (!$out) throw new InvalidArgumentException('contracts.err_sign_none');
        if (count($out) > self::MAX_SIGNERS) throw new InvalidArgumentException('contracts.err_sign_many');
        return $out;
    }

    /** Signers whose turn it is and who have not been invited yet. */
    private function dueSigners(array $req): array
    {
        $rows = $this->signers((int)$req['id']);
        $pending = array_values(array_filter($rows, fn($s) => $s['signed_at'] === null && $s['declined_at'] === null));
        if (!$pending) return [];
        if ($req['signing_order'] === 'sequential') {
            $turn = min(array_map(fn($s) => (int)$s['sign_order'], $pending));
            $pending = array_values(array_filter($pending, fn($s) => (int)$s['sign_order'] === $turn));
        }
        return array_values(array_filter($pending, fn($s) => $s['invited_at'] === null));
    }

    /** Invite every signer whose turn has come. Returns the links (shown once to legal). */
    private function inviteDue(int $requestId, array $c): array
    {
        $req = $this->request($requestId);
        if (!$req || $req['status'] !== 'out') return [];
        $links = [];
        foreach ($this->dueSigners($req) as $s) {
            // Claimed: two signatures landing at once must not both invite (and rotate the link of) the next signer.
            $l = $this->invite($req, $s, $c, true);
            if ($l) $links[] = $l;
        }
        return $links;
    }

    /** New token for a signer and the invitation email. The previous link stops working. */
    private function invite(array $req, array $s, array $c, bool $firstOnly = false): ?array
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $token = bin2hex(random_bytes(32));
        // The old code belonged to the old link: the per-minute wait goes with it (the hourly limit stays).
        $st = $this->db->query(
            "UPDATE contract_signers SET token_hash = :h, invited_at = :n, otp_hash = NULL, otp_expires_at = NULL, otp_tries = 0,
                    verified_at = NULL, otp_sent_at = NULL
              WHERE id = :id" . ($firstOnly ? " AND invited_at IS NULL" : ""),
            [':h' => self::hashToken($token), ':n' => self::now(), ':id' => (int)$s['id']]);
        if ($st->rowCount() !== 1) {
            if ($firstOnly) return null;
            throw new RuntimeException('contracts.err_sign_signer');
        }
        // A signing authority signs in the app (password again), so their email links to Pending Signatures:
        // the token link is never sent to them.
        $url = !empty($s['user_id']) ? baseUrl('signatures-pending.php?s=' . (int)$s['id'] . '#saSign') : self::signUrl($token);
        $msg = $req['message'] !== null && $req['message'] !== '' ? $this->enc()->decrypt((string)$req['message']) : '';
        $from = $this->db->fetchOne("SELECT full_name FROM users WHERE id = :u", [':u' => (int)$req['created_by']]);
        $emailed = $this->mail('contract_sign_request', [
            'recipient_name' => (string)$s['name'],
            'contract_title' => (string)$contract['title'],
            'sender_name' => (string)($from['full_name'] ?? $c['name'] ?? ''),
            'company_name' => (string)getAppConfig('company_name', ''),
            'message' => is_string($msg) ? $msg : '',
            'expires_at' => ContractService::localTime((string)$req['expires_at']),
            'sign_url' => $url,
            'in_app' => !empty($s['user_id']) ? '1' : '', 'by_code' => empty($s['user_id']) ? '1' : '',
        ], (string)$s['email']);
        $this->svc->logEvent((int)$req['contract_id'], $c, $emailed ? 'sign_invited' : 'sign_invite_failed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'email' => (string)$s['email']]);
        return ['name' => (string)$s['name'], 'email' => (string)$s['email'], 'url' => $url, 'emailed' => $emailed];
    }

    /** Send a signer a fresh link (their old one stops working). Returns the link, shown once. */
    public function resend(array $c, int $contractId, int $signerId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE id = :id AND contract_id = :c", [':id' => $signerId, ':c' => $contractId]);
        if (!$s) throw new InvalidArgumentException('contracts.err_sign_signer');
        $req = $this->request((int)$s['request_id']);
        if (!$req || $this->requestState($req) !== 'out') throw new RuntimeException('contracts.err_sign_closed');
        if ($s['signed_at'] !== null || $s['declined_at'] !== null || $s['invited_at'] === null) throw new RuntimeException('contracts.err_sign_signer');
        if ($s['locked_at'] !== null) {
            $this->db->update('contract_signers', ['locked_at' => null, 'failed_total' => 0], 'id = :id', [':id' => $signerId]);
        }
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE id = :id", [':id' => $signerId]);
        return $this->invite($req, $s, $c);
    }

    public function void(array $c, int $contractId, int $requestId, string $reason): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $req = $this->request($requestId);
        if (!$req || (int)$req['contract_id'] !== $contractId) throw new InvalidArgumentException('contracts.err_sign_request');
        if ($req['status'] !== 'out') throw new RuntimeException('contracts.err_sign_closed');
        $reason = self::clean($reason, 1000);
        if ($reason === '') throw new InvalidArgumentException('contracts.err_sign_reason');
        $this->db->beginTransaction();
        try {
            $this->voidLocked($c, $requestId, $contractId, $reason);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_sign_void', 'contracts', $contractId, ['old' => ['request' => $requestId]]);
    }

    /** Void inside the caller's transaction. */
    private function voidLocked(array $c, int $requestId, int $contractId, string $reason): void
    {
        $n = $this->db->query("UPDATE contract_signature_requests SET status = 'voided', voided_at = :n, voided_by = :u, void_reason = :r
                                WHERE id = :id AND status = 'out'",
                              [':n' => self::now(), ':u' => $c['uid'] ?: null, ':r' => $reason, ':id' => $requestId]);
        if (method_exists($n, 'rowCount') && $n->rowCount() === 1) {
            $this->svc->logEvent($contractId, $c, 'sign_voided', ['request' => $requestId, 'reason' => $reason]);
        }
    }

    /** Called by ContractService::changeStatus when a contract leaves Ready for Signature. */
    public function voidOpenFor(array $c, int $contractId, string $reason): void
    {
        foreach ($this->db->fetchAll("SELECT id FROM contract_signature_requests WHERE contract_id = :c AND status = 'out'", [':c' => $contractId]) as $r) {
            $this->voidLocked($c, (int)$r['id'], $contractId, $reason);
        }
    }

    public function request(int $id): ?array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_signature_requests WHERE id = :id", [':id' => $id]);
        return $r ?: null;
    }

    public function signers(int $requestId): array
    {
        return $this->db->fetchAll("SELECT * FROM contract_signers WHERE request_id = :r ORDER BY sign_order, id", [':r' => $requestId]);
    }

    /** out | completed | declined | voided | expired (an overdue request counts as expired). */
    public function requestState(array $req): string
    {
        if ($req['status'] === 'out' && self::ts((string)$req['expires_at']) <= time()) return 'expired';
        return (string)$req['status'];
    }

    /** Requests of a contract, newest first, with signers and their step. Blobs left out. */
    public function requests(int $contractId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT r.id, r.contract_id, r.version_id, r.status, r.signing_order, r.document_sha256, r.document_pages, r.created_at,
                    r.expires_at, r.completed_at, r.executed_sha256, r.seal_fingerprint, r.tsa_time, r.seal_error, r.voided_at,
                    r.void_reason, r.vendor_document_id, r.method, r.external_service, r.external_ref, r.external_signed_on, r.external_signers,
                    r.external_has_signature, r.external_verdict, r.external_check, r.external_override, r.spots_json, r.certificate_mode, r.certificate_sha256, (r.certificate_pdf IS NOT NULL) AS has_certificate, v.version_no, u.full_name AS created_by_name, (r.executed_pdf IS NOT NULL) AS has_executed
               FROM contract_signature_requests r
               JOIN contract_versions v ON v.id = r.version_id
               LEFT JOIN users u ON u.id = r.created_by
              WHERE r.contract_id = :c ORDER BY r.id DESC LIMIT 50", [':c' => $contractId]);
        foreach ($rows as &$r) {
            $r['state'] = $this->requestState($r);
            $r['signers'] = [];
            $due = $r['state'] === 'out' ? array_column($this->dueSignersAll($r), 'id') : [];
            foreach ($this->signers((int)$r['id']) as $s) {
                $s['step'] = $this->signerStep($s, in_array((int)$s['id'], $due, true));
                unset($s['token_hash'], $s['otp_hash'], $s['decline_reason']);
                $r['signers'][] = $s;
            }
            $r['all_signed'] = $r['signers'] && !array_filter($r['signers'], fn($s) => $s['signed_at'] === null);
        }
        unset($r);
        return $rows;
    }

    /** Signers whose turn it is (invited or not). */
    private function dueSignersAll(array $req): array
    {
        $pending = array_values(array_filter($this->signers((int)$req['id']), fn($s) => $s['signed_at'] === null && $s['declined_at'] === null));
        if (!$pending || $req['signing_order'] !== 'sequential') return $pending;
        $turn = min(array_map(fn($s) => (int)$s['sign_order'], $pending));
        return array_values(array_filter($pending, fn($s) => (int)$s['sign_order'] === $turn));
    }

    /** waiting | invited | opened | verified | consented | viewed | signed | declined | locked */
    private function signerStep(array $s, bool $due): string
    {
        if ($s['signed_at'] !== null) return 'signed';
        if ($s['declined_at'] !== null) return 'declined';
        if ($s['locked_at'] !== null) return 'locked';
        if ($s['invited_at'] === null) return $due ? 'invited' : 'waiting';
        if ($s['viewed_at'] !== null) return 'viewed';
        if ($s['consent_at'] !== null) return 'consented';
        if ($s['verified_at'] !== null) return 'verified';
        if ($s['first_opened_at'] !== null) return 'opened';
        return 'invited';
    }

    /** Decrypted PDF of a request: the document signed, or the executed copy. */
    public function pdfFor(array $req, string $which): string
    {
        if ($which === 'certificate') {
            if (empty($req['certificate_pdf'])) throw new RuntimeException('contracts.err_no_certificate');
            $b = $this->enc()->decryptRaw($req['certificate_pdf']);
            if (!is_string($b) || !hash_equals((string)$req['certificate_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
            return $b;
        }
        if ($which === 'executed') {
            if ($req['executed_pdf'] === null) throw new RuntimeException('contracts.err_sign_not_done');
            $b = $this->enc()->decryptRaw($req['executed_pdf']);
            if (!is_string($b) || !hash_equals((string)$req['executed_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
            return $b;
        }
        $b = $this->enc()->decryptRaw($req['document_pdf']);
        if (!is_string($b) || !hash_equals((string)$req['document_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

}

/** recordExternal(): the file's signatures did not pass; carries what was found for the page to show. */
class ContractExternalCheck extends RuntimeException
{
    public array $check;
    public array $issues;

    public function __construct(array $check, array $issues)
    {
        parent::__construct('contracts.err_ext_check');
        $this->check = $check;
        $this->issues = $issues;
    }
}
