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

class ContractSignatureService
{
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
        if (!ContractSeal::available()) return 'contracts.err_sign_unavailable';
        $v = $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']);
        if (!$v) return 'contracts.err_signature_version';
        if ($v['mime_type'] !== ContractService::PDF && !ContractOffice::available()) return 'contracts.err_sign_unavailable';
        return '';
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
    public function create(array $c, int $contractId, array $signers, bool $sequential, int $days, string $message, array $spotChoice = []): array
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
        if ($this->svc->finalityIssues($v)) throw new RuntimeException('contracts.err_not_final');

        // The one PDF everyone signs: normalized so the seal can be added later.
        // The same bytes the designer showed, so placed fields land where they were put.
        $seal = new ContractSeal($this->db);
        $cache = $this->signCache($v);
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
            if ($this->openRequest($contractId)) throw new RuntimeException('contracts.err_sign_open');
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
                'document_sha256' => $sha, 'pages' => $pages, 'order' => $sequential ? 'sequential' : 'parallel', 'expires' => $expires,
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
        foreach ($rows as $r) {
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
            $out[] = ['name' => $name, 'email' => $email, 'party' => $party,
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
        $url = self::signUrl($token);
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

    // ------------------------------------------------------------------
    // Signer side (no login): everything below takes a signer row from
    // findByToken(), never an id from the request.
    // ------------------------------------------------------------------

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        // The signing link, or the download link from the completion email.
        $h = self::hashToken($token);
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE (token_hash = :h OR download_token_hash = :h2) AND invited_at IS NOT NULL",
                                 [':h' => $h, ':h2' => $h]);
        return $s ?: null;
    }

    /**
     * open | signed (waiting for others) | completed | declined | voided |
     * expired | locked | invalid
     */
    public function state(array $s, ?array $req = null): string
    {
        if (!ContractService::enabled()) return 'invalid';
        $req ??= $this->request((int)$s['request_id']);
        if (!$req || !$this->svc->get((int)$req['contract_id'])) return 'invalid';
        $rs = $this->requestState($req);
        if ($rs === 'completed') {
            return self::ts((string)$req['completed_at']) > time() - self::AFTER_DAYS * 86400 ? 'completed' : 'expired';
        }
        if ($rs !== 'out') return $rs;
        if ($s['locked_at'] !== null) return 'locked';
        if ($s['declined_at'] !== null) return 'declined';
        if ($s['signed_at'] !== null) return 'signed';
        return 'open';
    }

    /** States in which the code step is offered (and the session may be verified). */
    public static function usable(string $state): bool
    {
        return in_array($state, ['open', 'signed', 'completed'], true);
    }

    /** The actor recorded for signer actions (never has a user id). */
    public static function signerCtx(array $s): array
    {
        $ip = '';
        try { $ip = (string)Security::getInstance()->getClientIP(); } catch (Throwable $e) {}
        return ['uid' => 0, 'name' => mb_substr($s['name'] . ' <' . $s['email'] . '> (signer)', 0, 255), 'admin' => false, 'cyber' => false,
                'legal' => false, 'procurement' => false, 'ip' => $ip, 'signer_id' => (int)$s['id']];
    }

    private function requireState(array $s, array $ok): array
    {
        $req = $this->request((int)$s['request_id']);
        if (!$req || !in_array($this->state($s, $req), $ok, true)) throw new RuntimeException('contract-sign.err_closed');
        return $req;
    }

    public function markOpened(array $s): void
    {
        $now = self::now();
        $this->db->query(
            "UPDATE contract_signers SET open_count = open_count + 1, last_opened_at = :n, first_opened_at = COALESCE(first_opened_at, :n2) WHERE id = :id",
            [':n' => $now, ':n2' => $now, ':id' => (int)$s['id']]);
    }

    public function isVerified(array $s): bool
    {
        if ($s['verified_at'] === null) return false;
        $v = $_SESSION[self::SESSION_KEY][(int)$s['id']] ?? null;
        return is_array($v) && hash_equals((string)($v['h'] ?? ''), (string)$s['token_hash']) && (int)($v['t'] ?? 0) > time() - self::VERIFIED_TTL;
    }

    /** Email a one-time code. Returns 'sent' | 'wait' | 'limit' | 'failed'. */
    public function sendCode(array $s): string
    {
        $req = $this->requireState($s, ['open', 'signed', 'completed']);
        $contract = $this->svc->get((int)$req['contract_id']);
        $claim = $this->otpClaimSend('contract_signers', (int)$s['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('contract_signers', (int)$s['id'], self::otpHash($s, $code));
        $ok = $this->mail('contract_sign_code', [
            'recipient_name' => (string)$s['name'],
            'contract_title' => (string)$contract['title'],
            'company_name' => (string)getAppConfig('company_name', ''),
            'code' => $code,
            'minutes' => (string)intdiv(self::OTP_TTL, 60),
        ], (string)$s['email']);
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), $ok ? 'sign_code_sent' : 'sign_code_failed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id']]);
        return $ok ? 'sent' : 'failed';
    }

    private static function otpHash(array $s, string $code): string
    {
        return hash('sha256', $s['id'] . ':' . $s['token_hash'] . ':' . $code);
    }

    /** Check a code. Returns 'ok' | 'wrong' | 'expired' | 'locked'. Attempts are counted atomically (ContractOtp). */
    public function verifyCode(array $s, string $code): string
    {
        $req = $this->requireState($s, ['open', 'signed', 'completed']);
        $code = preg_replace('/\s+/', '', $code);
        [$res, $failed] = $this->otpCheck('contract_signers', (int)$s['id'], 'locked_at IS NULL', fn($c) => self::otpHash($s, $c), $code);
        $ctx = self::signerCtx($s);
        if ($res === 'ok') {
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                try { Session::getInstance()->regenerateId(); } catch (Throwable $e) { @session_regenerate_id(true); }
            }
            $_SESSION[self::SESSION_KEY][(int)$s['id']] = ['h' => (string)$s['token_hash'], 't' => time()];
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_verified', ['request' => (int)$req['id'], 'signer' => (int)$s['id']]);
            return 'ok';
        }
        if ($res !== 'wrong') return $res;
        if ($failed >= self::LOCK_AFTER) {
            $st = $this->db->query("UPDATE contract_signers SET locked_at = :n, otp_hash = NULL WHERE id = :id AND locked_at IS NULL",
                                   [':n' => self::now(), ':id' => (int)$s['id']]);
            if ($st->rowCount() === 1) {
                $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_locked', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
                $this->notifyLegal($req, $s, 'locked', '');
            }
            return 'locked';
        }
        $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_code_wrong', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
        return 'wrong';
    }

    /** Record consent to electronic records and signatures. */
    public function consent(array $s, string $language): void
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] !== null) return;
        $text = self::consentText();
        $sha = hash('sha256', $text);
        // The exact text and its language are kept: the hash alone cannot be matched to wording after an edit.
        $this->db->update('contract_signers', ['consent_at' => self::now(), 'consent_sha256' => $sha, 'consent_lang' => mb_substr($language, 0, 10),
                                               'consent_text' => $text], 'id = :id', [':id' => (int)$s['id']]);
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_consent',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'consent_sha256' => $sha, 'language' => mb_substr($language, 0, 10)]);
    }

    /** What the signing page shows once the signer is verified. */
    public function view(array $s): array
    {
        $req = $this->request((int)$s['request_id']);
        $contract = $this->svc->get((int)$req['contract_id']);
        $v = $this->svc->version((int)$req['contract_id'], (int)$req['version_id']);
        $msg = $req['message'] !== null && $req['message'] !== '' ? $this->enc()->decrypt((string)$req['message']) : '';
        $from = $this->db->fetchOne("SELECT full_name FROM users WHERE id = :u", [':u' => (int)$req['created_by']]);
        $others = [];
        foreach ($this->signers((int)$req['id']) as $o) {
            $others[] = ['name' => (string)$o['name'], 'company' => (string)$o['company'], 'me' => (int)$o['id'] === (int)$s['id'],
                         'signed' => $o['signed_at'] !== null];
        }
        return [
            'title' => (string)$contract['title'],
            'type' => (string)$contract['contract_type'],
            'version_no' => (int)$v['version_no'],
            'pages' => (int)$req['document_pages'],
            'sha256' => (string)$req['document_sha256'],
            'executed_sha256' => (string)($req['executed_sha256'] ?? ''),
            'has_certificate' => !empty($req['certificate_pdf']),
            'message' => is_string($msg) ? $msg : '',
            'from' => (string)($from['full_name'] ?? ''),
            'expires_at' => (string)$req['expires_at'],
            'signers' => $others,
            'consented' => $s['consent_at'] !== null,
            'viewed' => $s['viewed_at'] !== null,
            // Where this signer's signature goes: pages in the document, or [] = a signature page.
            'placement' => $this->placementsSummary($req)[(int)$s['id']] ?? [],
        ];
    }

    /** [bytes, filename] of the document to sign (verified, consented). Records the first view. */
    public function document(array $s): array
    {
        $req = $this->requireState($s, ['open', 'signed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] === null) throw new RuntimeException('contract-sign.err_consent');
        $pdf = $this->pdfFor($req, 'document');
        if ($s['viewed_at'] === null) {
            $this->db->query("UPDATE contract_signers SET viewed_at = :n WHERE id = :id AND viewed_at IS NULL", [':n' => self::now(), ':id' => (int)$s['id']]);
        }
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_viewed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'document_sha256' => (string)$req['document_sha256']]);
        return [$pdf, $this->fileName($req, 'to-sign')];
    }

    /** [bytes, filename] of the executed copy (verified, completed). */
    public function executed(array $s): array
    {
        $req = $this->requireState($s, ['completed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $pdf = $this->pdfFor($req, 'executed');
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_executed_download',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'executed_sha256' => (string)$req['executed_sha256']]);
        return [$pdf, $this->fileName($req, 'executed')];
    }

    /** [bytes, filename] of the separate Certificate of Completion (verified, completed). */
    public function certificate(array $s): array
    {
        $req = $this->requireState($s, ['completed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $pdf = $this->pdfFor($req, 'certificate');
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_certificate_download',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'certificate_sha256' => (string)$req['certificate_sha256']]);
        return [$pdf, $this->fileName($req, 'certificate of completion')];
    }

    const CERT_MODES = ['attached', 'separate'];

    /** The Certificate of Completion for a contract: its own choice, else the setting, else attached. */
    public static function certificateMode(array $contract): string
    {
        $m = (string)($contract['certificate_mode'] ?? '');
        if (in_array($m, self::CERT_MODES, true)) return $m;
        $d = (string)getAppConfig('clm_certificate_mode', 'attached');
        return in_array($d, self::CERT_MODES, true) ? $d : 'attached';
    }

    /** Legal: this contract's certificate choice ('' = use the setting). Applies when signing completes. */
    public function setCertificateMode(array $c, int $contractId, string $mode): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        if ($mode !== '' && !in_array($mode, self::CERT_MODES, true)) throw new InvalidArgumentException('contracts.err_cert_mode');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (in_array($contract['status'], ['executed', 'expired', 'terminated'], true)) throw new RuntimeException('contracts.err_cert_mode_closed');
        $old = (string)($contract['certificate_mode'] ?? '');
        if ($old === $mode) return;
        $this->db->update('contracts', ['certificate_mode' => $mode === '' ? null : $mode], 'id = :id', [':id' => $contractId]);
        $this->svc->logEvent($contractId, $c, 'cert_mode_changed', ['from' => $old ?: 'default', 'to' => $mode ?: 'default']);
    }

    public function fileName(array $req, string $suffix): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $base = preg_replace('/[^\p{L}\p{N} ._-]+/u', '', (string)($contract['title'] ?? 'contract')) ?: 'contract';
        return mb_substr(trim($base), 0, 80) . ' - ' . $suffix . '.pdf';
    }

    /**
     * Sign. $docSha is the document hash the page showed and the signer
     * confirmed; it must be the request's. Returns 'signed' or 'completed'.
     */
    public function sign(array $s, string $typedName, string $title, string $docSha, bool $intent, string $sigKind = 'typed', string $sigBytes = ''): string
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] === null) throw new RuntimeException('contract-sign.err_consent');
        if ($s['viewed_at'] === null) throw new RuntimeException('contract-sign.err_view_first');
        if (!$intent) throw new InvalidArgumentException('contract-sign.err_intent');
        $typedName = self::oneLine($typedName, 200);
        if (mb_strlen($typedName) < 2) throw new InvalidArgumentException('contract-sign.err_name');
        if (!preg_match('/^[a-f0-9]{64}$/', $docSha) || !hash_equals((string)$req['document_sha256'], $docSha)) {
            throw new RuntimeException('contract-sign.err_changed');
        }
        // In order: the signer must be among those whose turn it is.
        if (!in_array((int)$s['id'], array_map(fn($x) => (int)$x['id'], $this->dueSignersAll($req)), true)) {
            throw new RuntimeException('contract-sign.err_closed');
        }
        $title = self::oneLine($title, 200);
        // The signature placed in the document: the typed name in a handwriting
        // font, or a drawn / uploaded signature (re-drawn; only the ink is kept).
        require_once __DIR__ . '/ContractSignSpots.php';
        if (!in_array($sigKind, ['typed', 'drawn', 'uploaded'], true)) throw new InvalidArgumentException('contract-sign.err_sig_image');
        $sigPng = $sigKind === 'typed' ? ContractSignSpots::typedPng($typedName) : ContractSignSpots::cleanImage($sigBytes);
        $sigSha = hash('sha256', $sigPng);
        $ctx = self::signerCtx($s);
        $contractRow = $this->svc->get((int)$req['contract_id']);
        // The statement the signer ticked, as the page showed it.
        $intentText = t('contract-sign.intent', (string)($contractRow['title'] ?? ''), substr($docSha, 0, 12));
        $ua = mb_substr(self::oneLine((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255), 0, 255);
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => (int)$req['id']]);
            $fresh = $this->request((int)$req['id']);
            if ($this->requestState($fresh) !== 'out') throw new RuntimeException('contract-sign.err_closed');
            $n = $this->db->query(
                "UPDATE contract_signers SET signed_at = :n, signed_name = :nm, signed_title = :t, sign_ip = :ip, sign_user_agent = :ua,
                        sign_doc_sha256 = :sha, intent_text = :it, signature_kind = :sk, signature_png = :sp, signature_sha256 = :ss
                  WHERE id = :id AND signed_at IS NULL AND declined_at IS NULL AND locked_at IS NULL",
                [':n' => self::now(), ':nm' => $typedName, ':t' => $title, ':ip' => mb_substr($ctx['ip'], 0, 45), ':ua' => $ua,
                 ':sha' => $docSha, ':it' => $intentText, ':sk' => $sigKind, ':sp' => $this->enc()->encryptRaw($sigPng), ':ss' => $sigSha, ':id' => (int)$s['id']]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) throw new RuntimeException('contract-sign.err_closed');
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'signed', [
                'request' => (int)$req['id'], 'signer' => (int)$s['id'], 'email' => (string)$s['email'], 'typed_name' => $typedName,
                'document_sha256' => $docSha, 'consent_sha256' => (string)$s['consent_sha256'], 'user_agent' => $ua,
                'signature_kind' => $sigKind, 'signature_sha256' => $sigSha,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($req, $s, 'signed', '');
        $left = array_filter($this->signers((int)$req['id']), fn($x) => $x['signed_at'] === null);
        if (!$left) {
            return $this->finalize((int)$req['id'], $ctx) ? 'completed' : 'signed';
        }
        $this->inviteDue((int)$req['id'], $ctx);
        return 'signed';
    }

    /** Decline: the request ends; legal is told. */
    public function decline(array $s, string $reason): void
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $reason = self::clean($reason, self::REASON_MAX);
        if ($reason === '') throw new InvalidArgumentException('contract-sign.err_reason');
        $ctx = self::signerCtx($s);
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => (int)$req['id']]);
            $n = $this->db->query("UPDATE contract_signers SET declined_at = :n, decline_reason = :r WHERE id = :id AND signed_at IS NULL AND declined_at IS NULL",
                                  [':n' => self::now(), ':r' => $this->enc()->encrypt($reason), ':id' => (int)$s['id']]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) throw new RuntimeException('contract-sign.err_closed');
            $this->db->query("UPDATE contract_signature_requests SET status = 'declined' WHERE id = :id AND status = 'out'", [':id' => (int)$req['id']]);
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_declined',
                                 ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'reason_sha256' => hash('sha256', $reason)]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($req, $s, 'declined', $reason);
    }

    /** Decline reasons of a request (legal side). */
    public function declineReasons(int $requestId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT id, decline_reason FROM contract_signers WHERE request_id = :r AND decline_reason IS NOT NULL", [':r' => $requestId]) as $r) {
            $d = $this->enc()->decrypt((string)$r['decline_reason']);
            $out[(int)$r['id']] = is_string($d) ? $d : '';
        }
        return $out;
    }

    // ------------------------------------------------------------------
    // Completion
    // ------------------------------------------------------------------

    /** Legal retries sealing after a failure. */
    public function retryFinalize(array $c, int $contractId, int $requestId): bool
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $req = $this->request($requestId);
        if (!$req || (int)$req['contract_id'] !== $contractId) throw new InvalidArgumentException('contracts.err_sign_request');
        // Only the newest request, while the contract is still Ready for Signature, can execute it.
        $newest = (int)($this->db->fetchOne("SELECT MAX(id) AS m FROM contract_signature_requests WHERE contract_id = :c", [':c' => $contractId])['m'] ?? 0);
        $contract = $this->svc->get($contractId);
        if ($newest !== $requestId || !$contract || $contract['status'] !== 'ready_for_signature') throw new RuntimeException('contracts.err_sign_closed');
        return $this->finalize($requestId, $c);
    }

    /**
     * Everyone signed: append the certificate, seal, store, move the contract
     * to Executed and tell everyone. Returns false (and records why) when
     * sealing fails; the request stays open for a retry.
     */
    private function finalize(int $requestId, array $c): bool
    {
        // One sealing at a time per request: a concurrent last signature waits, then sees "completed".
        $lock = 'clm_sign_finalize_' . $requestId;
        $got = (int)($this->db->fetchOne("SELECT GET_LOCK(:k, 120) AS l", [':k' => $lock])['l'] ?? 0);
        if ($got !== 1) return false;
        try {
            return $this->finalizeLocked($requestId, $c);
        } finally {
            $this->db->fetchOne("SELECT RELEASE_LOCK(:k) AS l", [':k' => $lock]);
        }
    }

    private function finalizeLocked(int $requestId, array $c): bool
    {
        $req = $this->request($requestId);
        if (!$req || $req['status'] !== 'out') return $req && $req['status'] === 'completed';
        $signers = $this->signers($requestId);
        if (!$signers || array_filter($signers, fn($s) => $s['signed_at'] === null)) return false;
        $contractId = (int)$req['contract_id'];
        try {
            $seal = new ContractSeal($this->db);
            $doc = $this->pdfFor($req, 'document');
            $completedAt = self::now();
            // Each signature (and name, title, date...) in the document's own spots;
            // anyone with no signature spot gets a signature page after the document.
            [$stamps, $onPage] = $this->placements($req, $signers);
            $placedBy = [];
            $parts = [$doc];
            $sigPage = null;
            if ($stamps) {
                [$probe, $placed] = $seal->stamp($doc, array_column($stamps, 'stamp'));
                foreach ($placed as $i) if ($stamps[$i]['kind'] === 'signature') $placedBy[$stamps[$i]['signer']][] = $stamps[$i]['stamp']['page'] + 1;
            }
            $pageFor = array_values(array_filter($signers, fn($x) => empty($placedBy[(int)$x['id']])));
            if ($pageFor) $parts[] = $sigPage = $this->signaturePagePdf($req, $pageFor);
            $contract = $this->svc->get($contractId);
            $certMode = self::certificateMode($contract);
            $sealer = trim((string)getAppConfig('company_name', '')) ?: 'FairTPRM';
            $title = mb_substr((string)$contract['title'], 0, 120);
            $certPdf = null;
            $certSha = null;
            if ($certMode === 'attached') $parts[] = $this->certificatePdf($req, $signers, $completedAt, $seal->certFingerprint(), $placedBy);
            $joined = $seal->unite($parts);
            if ($stamps) [$joined] = $seal->stamp($joined, array_column($stamps, 'stamp'));
            // The exact bytes everyone signed travel inside the executed copy.
            $joined = $seal->attach($joined, $this->fileName($req, 'signed'), $doc,
                                    'The document as signed, SHA-256 ' . (string)$req['document_sha256']);
            $record = $this->signerRecord($req, $signers);
            // Each signer's consent notice and intent statement, word for word, in the language shown.
            if ($certMode === 'attached') $joined = $seal->attach($joined, $this->recordName($req), $record,
                                    'Consent notices and intent statements as shown to each signer', 'text/plain');
            $sealed = $seal->seal($joined, 'Executed: ' . $title, $sealer);
            $pdf = $sealed['pdf'];
            $sha = hash('sha256', $pdf);
            if ($certMode === 'separate') {
                // Its own sealed document, naming the executed agreement by its SHA-256;
                // the signed file and the signer record travel with the certificate.
                $cj = $seal->unite([$this->certificatePdf($req, $signers, $completedAt, $seal->certFingerprint(), $placedBy, $sha)]);
                $cj = $seal->attach($cj, $this->fileName($req, 'signed'), $doc, 'The document as signed, SHA-256 ' . (string)$req['document_sha256']);
                $cj = $seal->attach($cj, $this->recordName($req), $record, 'Consent notices and intent statements as shown to each signer', 'text/plain');
                $certPdf = $seal->seal($cj, 'Certificate of Completion: ' . $title, $sealer)['pdf'];
                $certSha = hash('sha256', $certPdf);
            }
        } catch (Throwable $e) {
            $why = str_starts_with($e->getMessage(), 'contracts.err_') ? $e->getMessage() : 'contracts.err_seal';
            if ($why === 'contracts.err_seal') error_log('Contract seal: ' . $e->getMessage());
            $this->db->update('contract_signature_requests', ['seal_error' => $why], 'id = :id', [':id' => $requestId]);
            $this->svc->logEvent($contractId, $c, 'sign_seal_failed', ['request' => $requestId, 'error' => $why]);
            $this->notifyLegal($req, null, 'seal_failed', '');
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $n = $this->db->query(
                "UPDATE contract_signature_requests SET status = 'completed', completed_at = :n, executed_pdf = :p, executed_sha256 = :s,
                        certificate_mode = :cm, certificate_pdf = :cp, certificate_sha256 = :cs,
                        seal_fingerprint = :f, tsa_time = :t, seal_error = NULL WHERE id = :id AND status = 'out'",
                [':n' => $completedAt, ':p' => $this->enc()->encryptRaw($pdf), ':s' => $sha, ':f' => (new ContractSeal($this->db))->certFingerprint(),
                 ':cm' => $certMode, ':cp' => $certPdf !== null ? $this->enc()->encryptRaw($certPdf) : null, ':cs' => $certSha,
                 ':t' => $sealed['tsa_time'], ':id' => $requestId]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) { $this->db->rollback(); return false; }
            $contract = $this->svc->get($contractId);
            $this->db->update('contracts', ['status' => 'executed', 'status_changed_at' => $completedAt], 'id = :id', [':id' => $contractId]);
            $sys = ['uid' => 0, 'name' => 'system', 'ip' => ''];
            $this->svc->logEvent($contractId, $sys, 'sign_completed', [
                'request' => $requestId, 'document_sha256' => (string)$req['document_sha256'], 'executed_sha256' => $sha,
                'seal' => true, 'timestamp' => $sealed['tsa'], 'signers' => count($signers),
            ]);
            $this->svc->logEvent($contractId, $sys, 'status_changed', ['from' => (string)$contract['status'], 'to' => 'executed', 'by' => 'signature', 'request' => $requestId]);
            $this->execution()->record($contractId, 'native', 'verified', $requestId, (int)$req['version_id'], $sha, '', null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent(null, 'contract_executed', 'contracts', $contractId, ['new' => ['request' => $requestId, 'executed_sha256' => $sha]]);
        $this->notifyCompleted($requestId);
        // File the executed copy with the vendor. Never undoes the signing: a failure is logged
        // and legal can retry it from the contract page.
        try {
            $this->fileWithVendor(['uid' => 0, 'name' => 'system', 'ip' => ''], $contractId, $requestId);
        } catch (Throwable $e) {
            error_log('Contract executed copy not filed (request ' . $requestId . '): ' . $e->getMessage());
            $this->svc->logEvent($contractId, ['uid' => 0, 'name' => 'system', 'ip' => ''], 'executed_file_failed',
                                 ['request' => $requestId, 'error' => mb_substr($e->getMessage(), 0, 200)]);
        }
        return true;
    }

    /** Services whose executed copies always carry their own digital signature. */
    const DIGITAL_SERVICES = ['docusign', 'adobe_sign', 'dropbox_sign', 'pandadoc'];

    private function execution(): ContractExecutionService
    {
        if (!class_exists('ContractExecutionService')) require_once __DIR__ . '/ContractExecutionService.php';
        return new ContractExecutionService($this->db);
    }

    /** Services a contract can be recorded as signed through (key => shown name). */
    const EXTERNAL_SERVICES = ['docusign' => 'DocuSign', 'adobe_sign' => 'Adobe Acrobat Sign', 'dropbox_sign' => 'Dropbox Sign',
        'pandadoc' => 'PandaDoc', 'wet_ink' => 'wet_ink', 'other' => 'other'];

    /**
     * Record the contract as signed elsewhere (DocuSign, Adobe Sign, a signed
     * paper copy...): the executed PDF is uploaded and kept byte for byte,
     * never sealed or changed (that would break the other service's own
     * signature), with its SHA-256, the service, its reference, the date
     * signed and who signed. Open signature requests are voided, the
     * contract becomes Executed, and the copy is filed with the vendor.
     * Legal side only; any status but closed.
     *
     * $f: service, reference, signed_on (Y-m-d), signers, note.
     */
    public function recordExternal(array $c, int $contractId, string $path, string $origName, array $f): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (in_array($contract['status'], ContractService::CLOSED, true)) throw new RuntimeException('contracts.err_ext_closed');
        $service = (string)($f['service'] ?? '');
        if (!isset(self::EXTERNAL_SERVICES[$service])) throw new InvalidArgumentException('contracts.err_ext_service');
        $ref = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($f['reference'] ?? '')));
        $signers = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($f['signers'] ?? ''))));
        $note = trim((string)($f['note'] ?? ''));
        if (mb_strlen($ref) > 200 || mb_strlen($signers) > 1000 || mb_strlen($note) > 2000) throw new InvalidArgumentException('contracts.err_ext_long');
        if ($signers === '') throw new InvalidArgumentException('contracts.err_ext_signers');
        $on = (string)($f['signed_on'] ?? '');
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) ? DateTime::createFromFormat('!Y-m-d', $on) : false;
        if (!$d || $d->format('Y-m-d') !== $on || $on < '2000-01-01' || $on > date('Y-m-d')) throw new InvalidArgumentException('contracts.err_ext_date');
        $size = @filesize($path);
        if ($size === false || $size <= 0) throw new InvalidArgumentException('contracts.err_file');
        if ($size > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $pdf = (string)file_get_contents($path);
        if (strncmp($pdf, '%PDF-', 5) !== 0 || (new finfo(FILEINFO_MIME_TYPE))->buffer($pdf) !== 'application/pdf') throw new InvalidArgumentException('contracts.err_ext_pdf');
        $sha = hash('sha256', $pdf);
        // Check the file's own digital signatures (DocuSign, Adobe Sign...). Services that
        // always sign digitally must pass, or legal records why they accept it anyway.
        require_once __DIR__ . '/ContractPdfSig.php';
        $chk = ContractPdfSig::inspect($pdf);
        $hasSig = $chk['signatures'] !== [];
        if ($ref === '' && $chk['envelope_id'] !== '') $ref = $chk['envelope_id'];
        $issues = [];
        if (in_array($service, self::DIGITAL_SERVICES, true) && !in_array($chk['verdict'], ['valid', 'valid_untrusted'], true)) $issues[] = 'verdict';
        if (in_array($chk['verdict'], ['invalid', 'modified'], true)) $issues[] = 'verdict';
        if ($service === 'docusign' && $chk['envelope_id'] !== '' && $ref !== ''
            && strtoupper(str_replace('-', '', $ref)) !== str_replace('-', '', $chk['envelope_id'])) $issues[] = 'envelope';
        $override = trim(preg_replace('/\s+/u', ' ', (string)($f['override'] ?? '')));
        if (mb_strlen($override) > 1000) throw new InvalidArgumentException('contracts.err_ext_long');
        if ($issues && $override === '') {
            // The caller shows what was found and asks for a reason to record it anyway.
            throw new ContractExternalCheck($chk, array_values(array_unique($issues)));
        }
        if (!$issues) $override = '';
        $vid = (int)($contract['signature_version_id'] ?: ($this->db->fetchOne(
            "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $contractId])['id'] ?? 0));
        if (!$vid) throw new RuntimeException('contracts.err_ext_no_version');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $cur = $this->svc->get($contractId);
            if (in_array($cur['status'], ContractService::CLOSED, true)) throw new RuntimeException('contracts.err_ext_closed');
            $this->voidOpenFor($c, $contractId, 'signed elsewhere: ' . self::EXTERNAL_SERVICES[$service]);
            $enc = $this->enc()->encryptRaw($pdf);
            $rid = (int)$this->db->insert('contract_signature_requests', [
                'contract_id' => $contractId, 'version_id' => $vid, 'status' => 'completed', 'method' => 'external',
                'external_service' => $service, 'external_ref' => $ref, 'external_signed_on' => $on, 'external_signers' => $signers,
                'external_has_signature' => $hasSig ? 1 : 0, 'external_verdict' => $chk['verdict'],
                'external_check' => json_encode(['signatures' => $chk['signatures'], 'envelope_id' => $chk['envelope_id']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'external_override' => $override, 'signing_order' => 'parallel',
                'document_pdf' => $enc, 'document_sha256' => $sha, 'document_pages' => 0,
                'message' => $note !== '' ? $this->enc()->encrypt($note) : null,
                'created_by' => (int)$c['uid'] ?: null, 'created_at' => $now, 'expires_at' => $now, 'completed_at' => $now,
                'executed_pdf' => $enc, 'executed_sha256' => $sha,
            ]);
            $this->db->update('contracts', ['status' => 'executed', 'status_changed_at' => $now], 'id = :id', [':id' => $contractId]);
            $this->svc->logEvent($contractId, $c, 'sign_recorded_external', [
                'request' => $rid, 'service' => $service, 'reference' => $ref, 'signed_on' => $on, 'signers' => $signers,
                'executed_sha256' => $sha, 'digital_signature' => $hasSig, 'verdict' => $chk['verdict'],
                'signed_by' => array_values(array_filter(array_map(fn($x) => trim($x['subject'] . ($x['organization'] !== '' ? ', ' . $x['organization'] : ''), ', '), $chk['signatures']))),
                'override' => $override, 'file' => mb_substr(basename($origName), 0, 200),
            ]);
            // Already signed elsewhere, so not blocked; whether the final review passed is kept for the audit trail.
            if (!class_exists('ContractReviewService')) require_once __DIR__ . '/ContractReviewService.php';
            $fGate = (new ContractReviewService($this->db))->finalPassed($contractId, $vid) ? 'passed' : 'not_passed';
            $this->svc->logEvent($contractId, $c, 'status_changed', ['from' => (string)$cur['status'], 'to' => 'executed', 'by' => 'external', 'request' => $rid,
                                                                     'final_review' => $fGate]);
            $this->execution()->record($contractId, 'external', ContractExecutionService::externalAssurance($service, (string)$chk['verdict'], $override),
                                       $rid, $vid, $sha, $override, (int)$c['uid'] ?: null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'] ?: null, 'contract_executed', 'contracts', $contractId,
                          ['new' => ['request' => $rid, 'executed_sha256' => $sha, 'external_service' => $service]]);
        try {
            $this->fileWithVendor($c, $contractId, $rid);
        } catch (Throwable $e) {
            if ($e->getMessage() !== 'contracts.err_file_no_vendor') {
                error_log('Contract executed copy not filed (request ' . $rid . '): ' . $e->getMessage());
                $this->svc->logEvent($contractId, $c, 'executed_file_failed', ['request' => $rid, 'error' => mb_substr($e->getMessage(), 0, 200)]);
            }
        }
        return $rid;
    }

    /** The vendor document type an executed contract is filed as (the Documents tab's list). */
    const VENDOR_DOC_TYPES = ['msa' => 'Master Service Agreement', 'psa' => 'Professional Services Agreement', 'sow' => 'Statement of Work',
        'order_form' => 'Order Form', 'dpa' => 'DPA', 'nda' => 'NDA', 'baa' => 'Business Associate Agreement', 'amendment' => 'Amendment',
        'renewal' => 'Renewal', 'license' => 'License Agreement', 'other' => 'Other'];

    /**
     * File a completed request's executed copy (the sealed PDF with its
     * certificate) in the linked vendor's Documents tab, once. Returns the
     * vendor document id, or null when the contract has no vendor. Done by
     * the system at completion; legal can do it later ($c a person), e.g.
     * after linking the vendor or if filing failed. A copy already filed is
     * reused, never duplicated; if that document was deleted it is filed again.
     */
    public function fileWithVendor(array $c, int $contractId, int $requestId): ?int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $system = (int)($c['uid'] ?? 0) === 0 && ($c['name'] ?? '') === 'system';
        if (!$system && !self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $this->db->beginTransaction();
        try {
            $req = $this->db->fetchOne("SELECT * FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => $requestId]);
            if (!$req || (int)$req['contract_id'] !== $contractId) throw new InvalidArgumentException('contracts.err_not_found');
            if ($req['status'] !== 'completed' || $req['executed_pdf'] === null) throw new RuntimeException('contracts.err_sign_not_done');
            $contract = $this->svc->get((int)$req['contract_id']);
            if (!$contract || $contract['status'] !== 'executed') throw new RuntimeException('contracts.err_sign_not_done');
            if ($req['vendor_document_id'] !== null) { $this->db->commit(); return (int)$req['vendor_document_id']; }
            $vid = (int)($contract['vendor_request_id'] ?? 0);
            if (!$vid || !$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :v", [':v' => $vid])) {
                if ($system) { $this->db->commit(); return null; }
                throw new RuntimeException('contracts.err_file_no_vendor');
            }
            $pdf = $this->pdfFor($req, 'executed');
            // uploaded_by must be a person: who did it, else the legal owner, else who sent it for signature.
            $by = 0;
            foreach ([(int)($c['uid'] ?? 0), (int)($contract['legal_owner_id'] ?? 0), (int)$req['created_by']] as $u) {
                if ($u > 0 && $this->db->fetchOne("SELECT id FROM users WHERE id = :u", [':u' => $u])) { $by = $u; break; }
            }
            if (!$by) throw new RuntimeException('contracts.err_file_no_user');
            // The date it was signed: as recorded for a copy signed elsewhere, else when the last person signed here.
            $signed = $req['external_signed_on'] !== null ? new DateTime((string)$req['external_signed_on'])
                : (new DateTime((string)$req['completed_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
            $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
            $docId = $this->db->insert('vendor_documents', [
                'file_uuid' => vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)),
                'vendor_request_id' => $vid,
                'document_type' => 'contract',
                'contract_name' => mb_substr((string)$contract['title'], 0, 240) . ' (signed)',
                'contract_type' => self::VENDOR_DOC_TYPES[$contract['contract_type']] ?? 'Other',
                'contract_creation_date' => $signed->format('Y-m-d'),
                'contract_expiration_date' => $contract['expiration_date'] ?: null,
                'is_active' => 1,
                'original_filename' => $this->fileName($req, 'executed'),
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdf),
                'encrypted_data' => $this->enc()->encryptRaw($pdf),
                'uploaded_by' => $by,
            ]);
            $this->db->query("UPDATE contract_signature_requests SET vendor_document_id = :d WHERE id = :id", [':d' => $docId, ':id' => $requestId]);
            $this->svc->logEvent((int)$contract['id'], $c, 'executed_filed', ['request' => $requestId, 'vendor_document' => (int)$docId,
                                 'vendor_request' => $vid, 'executed_sha256' => (string)$req['executed_sha256']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($by, 'document_upload', 'vendor_documents', (int)$docId,
                          ['new' => ['vendor_request_id' => $vid, 'source' => 'contract', 'contract_id' => (int)$contract['id'], 'request' => $requestId]]);
        return (int)$docId;
    }

    /** A signer's signature image (PNG), checked against its hash; '' when there is none. */
    public function signatureImage(array $s): string
    {
        if (empty($s['signature_png'])) return '';
        $b = $this->enc()->decryptRaw($s['signature_png']);
        if (!is_string($b) || !hash_equals((string)$s['signature_sha256'], hash('sha256', $b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** The date a signer signed, as written in the document (app time zone). */
    private static function signedDate(array $s): string
    {
        $d = new DateTime((string)$s['signed_at'], new DateTimeZone('UTC'));
        return $d->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('F j, Y');
    }

    /**
     * Stamps for every signed signer's spots: [[...], ...] with 'stamp'
     * (ContractSeal::stamp item), 'signer' (id) and 'kind'; and the ids with
     * spots. Signers whose signature could not be placed get the signature page.
     */
    private function placements(array $req, array $signers): array
    {
        require_once __DIR__ . '/ContractSignSpots.php';
        $map = json_decode((string)($req['spots_json'] ?? ''), true) ?: [];
        $groups = $map['groups'] ?? [];
        $out = [];
        $with = [];
        foreach ($signers as $sg) {
            $id = (int)$sg['id'];
            $mine = array_values(array_filter($map['spots'] ?? [], fn($sp) => isset($groups[$sp['group']]) && (int)($groups[$sp['group']]['signer_id'] ?? 0) === $id && $sp['kind'] !== 'other'));
            if (!$mine || $sg['signed_at'] === null) continue;
            $png = $this->signatureImage($sg);
            if ($png === '') continue;
            $with[] = $id;
            $f = ['name' => (string)$sg['signed_name'], 'title' => (string)($sg['signed_title'] !== '' ? $sg['signed_title'] : $sg['title']),
                  'company' => (string)$sg['company'], 'email' => (string)$sg['email'], 'date' => self::signedDate($sg)];
            foreach (ContractSignSpots::stampsFor($mine, $png, $f) as $k => $st) {
                $out[] = ['stamp' => $st, 'signer' => $id, 'kind' => str_starts_with($st['label'], 'Signature:') ? 'signature' : 'other'];
            }
        }
        return [$out, $with];
    }

    /**
     * The version as the PDF sent for signature, with its tag spots and page
     * sizes: ['pdf', 'spots', 'sizes']. Made once per version (Word versions
     * need LibreOffice) and kept encrypted, so the designer's pages and the
     * PDF sent are the same bytes.
     */
    private function signCache(array $v): array
    {
        require_once __DIR__ . '/ContractSignSpots.php';
        $meta = json_decode((string)($v['sign_spots'] ?? ''), true);
        if (is_array($meta) && ($meta['sha256'] ?? '') === $v['sha256'] && isset($meta['sizes'], $meta['pdf_sha256']) && !empty($v['sign_pdf'])) {
            $pdf = $this->enc()->decryptRaw($v['sign_pdf']);
            if (is_string($pdf) && hash_equals((string)$meta['pdf_sha256'], hash('sha256', $pdf))) {
                return ['pdf' => $pdf, 'spots' => (array)($meta['spots'] ?? []), 'sizes' => (array)$meta['sizes']];
            }
        }
        $seal = new ContractSeal($this->db);
        $pdf = $seal->unite([$this->svc->versionPdf($v)]);
        if ($seal->pageCount($pdf) < 1) throw new RuntimeException('contracts.err_sign_pdf');
        $spots = ContractSignSpots::detect($seal->words($pdf));
        $sizes = $seal->pageSizes($pdf);
        $meta = ['sha256' => $v['sha256'], 'pdf_sha256' => hash('sha256', $pdf), 'spots' => $spots, 'sizes' => $sizes];
        $this->db->update('contract_versions', ['sign_spots' => json_encode($meta, JSON_UNESCAPED_UNICODE), 'sign_pdf' => $this->enc()->encryptRaw($pdf)],
                          'id = :id', [':id' => (int)$v['id']]);
        return ['pdf' => $pdf, 'spots' => $spots, 'sizes' => $sizes];
    }

    /** The designer fields saved for this version (checked again against its pages). */
    private function layoutFields(array $v, array $sizes): array
    {
        $l = json_decode((string)($v['sign_layout'] ?? ''), true);
        if (!is_array($l) || ($l['sha256'] ?? '') !== $v['sha256']) return [];
        try {
            return ContractSignSpots::layoutFields($l['fields'] ?? [], $sizes, self::MAX_SIGNERS);
        } catch (InvalidArgumentException $e) {
            return [];
        }
    }

    /** The version locked for signature, if legal may design or send it now. */
    private function designable(array $c, int $contractId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $block = $this->blocker($contract);
        if ($block !== '') throw new RuntimeException($block);
        $v = $this->svc->version($contractId, (int)$contract['signature_version_id']);
        if (!$v) throw new RuntimeException('contracts.err_signature_version');
        return [$contract, $v];
    }

    /**
     * The signature spots in the version locked for signature, for legal to
     * check before sending: group => ['spots', 'pages', 'kinds', 'party',
     * 'index']. Tags in the document and fields placed in the designer.
     */
    public function previewSpots(array $contract): array
    {
        require_once __DIR__ . '/ContractSignSpots.php';
        $v = $contract['signature_version_id'] ? $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']) : null;
        if (!$v) return [];
        try {
            $cache = $this->signCache($v);
        } catch (Throwable $e) {
            return [];
        }
        $out = ContractSignSpots::assign(array_merge($cache['spots'], ContractSignSpots::placedSpots($this->layoutFields($v, $cache['sizes']), $cache['sizes'])), []);
        foreach ($out as &$g) unset($g['signer'], $g['auto']);
        return $out;
    }

    /**
     * What the designer needs: page sizes (points), the saved fields, and the
     * tag spots found in the document (shown, not movable). [] when the PDF
     * cannot be made.
     */
    public function designer(array $contract): array
    {
        require_once __DIR__ . '/ContractSignSpots.php';
        $v = $contract['signature_version_id'] ? $this->svc->version((int)$contract['id'], (int)$contract['signature_version_id']) : null;
        if (!$v) return [];
        try {
            $cache = $this->signCache($v);
        } catch (Throwable $e) {
            return [];
        }
        $tags = [];
        foreach ($cache['spots'] as $sp) {
            if ($sp['kind'] === 'other') continue;
            $tags[] = ['p' => (int)$sp['page'], 'x' => round($sp['x1'], 2), 'y' => round($sp['y1'], 2), 'w' => round($sp['x2'] - $sp['x1'], 2), 'h' => round($sp['y2'] - $sp['y1'], 2), 'k' => $sp['kind']];
        }
        return ['version' => (int)$v['version_no'], 'pages' => array_map(fn($z) => [round((float)$z[0], 2), round((float)$z[1], 2)], $cache['sizes']),
                'fields' => $this->layoutFields($v, $cache['sizes']), 'tags' => $tags];
    }

    /** Save the designer's fields ($json: the list) for the version locked for signature. Returns the number saved. */
    public function saveLayout(array $c, int $contractId, string $json): int
    {
        require_once __DIR__ . '/ContractSignSpots.php';
        [, $v] = $this->designable($c, $contractId);
        if (strlen($json) > 100000) throw new InvalidArgumentException('contracts.err_layout');
        try {
            $raw = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('contracts.err_layout');
        }
        $cache = $this->signCache($v);
        $fields = ContractSignSpots::layoutFields($raw, $cache['sizes'], self::MAX_SIGNERS);
        $this->db->update('contract_versions', ['sign_layout' => $fields ? json_encode(['sha256' => $v['sha256'], 'fields' => $fields]) : null],
                          'id = :id', [':id' => (int)$v['id']]);
        $kinds = [];
        foreach ($fields as $f) $kinds[$f['k']] = ($kinds[$f['k']] ?? 0) + 1;
        $this->svc->logEvent($contractId, $c, 'sign_layout_saved', ['version' => (int)$v['version_no'], 'fields' => count($fields), 'kinds' => $kinds,
                             'signers' => array_values(array_unique(array_map(fn($f) => $f['s'], $fields)))]);
        return count($fields);
    }

    /** A page (0-based) of the PDF to be signed, as a PNG, for the designer. */
    public function designerPage(array $c, int $contractId, int $page): string
    {
        [, $v] = $this->designable($c, $contractId);
        $cache = $this->signCache($v);
        if ($page < 0 || $page >= count($cache['sizes'])) throw new InvalidArgumentException('contracts.err_layout');
        $png = (new ContractSeal($this->db))->pageImage($cache['pdf'], $page);
        if ($png === '') throw new RuntimeException('contracts.err_sign_pdf');
        return $png;
    }

    /** Where each signer's signature goes, for the pages: signer id => [pages] (empty = the signature page). */
    public function placementsSummary(array $req): array
    {
        $map = json_decode((string)($req['spots_json'] ?? ''), true) ?: [];
        $out = [];
        foreach ($map['groups'] ?? [] as $g) {
            if (empty($g['signer_id']) || !in_array('signature', $g['kinds'] ?? [], true)) continue;
            $out[(int)$g['signer_id']] = array_values(array_unique(array_merge($out[(int)$g['signer_id']] ?? [], $g['pages'] ?? [])));
        }
        return $out;
    }

    /** "Signatures" page(s) for signers with no signature spot in the document. */
    public function signaturePagePdf(array $req, array $signers): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $h = fn($x) => htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
        $blocks = '';
        foreach ($signers as $sg) {
            $png = $this->signatureImage($sg);
            $blocks .= '<div class="b"><div class="sig">' . ($png !== '' ? '<img src="data:image/png;base64,' . base64_encode($png) . '">' : '') . '</div>'
                . '<div class="line"></div><table>'
                . '<tr><th>Name</th><td>' . $h($sg['signed_name']) . '</td></tr>'
                . (($sg['signed_title'] ?: $sg['title']) !== '' ? '<tr><th>Title</th><td>' . $h($sg['signed_title'] ?: $sg['title']) . '</td></tr>' : '')
                . ($sg['company'] !== '' ? '<tr><th>Company</th><td>' . $h($sg['company']) . '</td></tr>' : '')
                . '<tr><th>Email</th><td>' . $h($sg['email']) . '</td></tr>'
                . '<tr><th>Date</th><td>' . $h(self::signedDate($sg)) . '</td></tr></table></div>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #111; }
            h1 { font-size: 15pt; margin: 0 0 4px; } .sub { color: #555; margin: 0 0 18px; }
            .b { width: 46%; display: inline-block; vertical-align: top; margin: 0 3% 26px 0; page-break-inside: avoid; }
            .sig { height: 70px; } .sig img { max-height: 66px; max-width: 100%; }
            .line { border-top: 1px solid #333; margin: 2px 0 6px; }
            th { text-align: left; color: #555; font-weight: normal; padding: 1px 10px 1px 0; width: 70px; } td { padding: 1px 0; }
        </style></head><body><h1>Signatures</h1><p class="sub">' . $h($contract['title'] ?? '') . '</p>' . $blocks . '</body></html>';
        self::loadDompdf();
        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isPhpEnabled', false);
        $opt->set('isJavascriptEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $d = new \Dompdf\Dompdf($opt);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
    }

    private function recordName(array $req): string
    {
        return mb_substr(preg_replace('/\.pdf$/', '', $this->fileName($req, 'signer record')), 0, 120) . '.txt';
    }

    /** UTF-8 text: per signer, the consent notice and intent statement exactly as recorded. */
    public function signerRecord(array $req, array $signers): string
    {
        $out = "Electronic signature record, request " . (int)$req['id'] . "\n"
             . "Document signed: SHA-256 " . $req['document_sha256'] . "\n";
        foreach ($signers as $s) {
            $out .= "\n==== " . $s['name'] . ' <' . $s['email'] . ">\n"
                  . "Consent (" . ($s['consent_at'] ?? '-') . " UTC, language " . ($s['consent_lang'] ?: '-') . ', SHA-256 ' . ($s['consent_sha256'] ?? '-') . "):\n"
                  . ($s['consent_text'] ?? '') . "\n"
                  . "--\nIntent statement ticked when signing (" . ($s['signed_at'] ?? '-') . " UTC):\n"
                  . ($s['intent_text'] ?? '') . "\n"
                  . "Typed name: " . $s['signed_name'] . "\n";
        }
        return $out;
    }

    /** Certificate of completion (English: it is a legal record and must read the same to everyone). */
    public function certificatePdf(array $req, array $signers, string $completedAt, string $fingerprint, array $placedBy = [], string $executedSha = ''): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $v = $this->svc->version((int)$req['contract_id'], (int)$req['version_id']);
        $from = $this->db->fetchOne("SELECT full_name, email FROM users WHERE id = :u", [':u' => (int)$req['created_by']]);
        $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $utc = fn($s) => $s ? $h($s) . ' UTC' : '-';
        $company = (string)getAppConfig('company_name', '');
        $events = $this->db->fetchAll(
            "SELECT event, user_name, ip_address, created_at, detail FROM contract_events WHERE contract_id = :c AND id >= COALESCE((
                SELECT MIN(id) FROM contract_events WHERE contract_id = :c2 AND event = 'sign_request_created'
                   AND JSON_EXTRACT(detail, '$.request') = :r), 0) ORDER BY id ASC LIMIT 400",
            [':c' => (int)$req['contract_id'], ':c2' => (int)$req['contract_id'], ':r' => (int)$req['id']]);
        $labels = [
            'sign_request_created' => 'Sent for signature', 'sign_invited' => 'Invitation emailed', 'sign_invite_failed' => 'Invitation email failed',
            'sign_code_sent' => 'One-time code emailed', 'sign_verified' => 'Email verified with one-time code', 'sign_code_wrong' => 'Wrong code entered',
            'sign_consent' => 'Consented to electronic records and signatures', 'sign_viewed' => 'Opened the document', 'signed' => 'Signed',
            'sign_seal_failed' => 'Sealing failed (retried)',
        ];
        $rows = '';
        foreach ($events as $e) {
            $d = json_decode((string)$e['detail'], true) ?: [];
            if ((int)($d['request'] ?? 0) !== (int)$req['id'] || !isset($labels[$e['event']])) continue;
            $rows .= '<tr><td>' . $utc($e['created_at']) . '</td><td>' . $h($labels[$e['event']]) . '</td><td>' . $h($e['user_name']) . '</td><td>' . $h($e['ip_address']) . '</td></tr>';
        }
        $blocks = '';
        foreach ($signers as $s) {
            $blocks .= '<div class="signer"><table class="kv">'
                . '<tr><th>Signer</th><td><b>' . $h($s['name']) . '</b>' . ($s['title'] !== '' ? ', ' . $h($s['title']) : '') . ($s['company'] !== '' ? ', ' . $h($s['company']) : '') . '</td></tr>'
                . '<tr><th>Email</th><td>' . $h($s['email']) . ' (' . ($s['party'] === 'ours' ? 'our side' : 'other party') . ')</td></tr>'
                . '<tr><th>Signature</th><td>' . (($png = $this->signatureImage($s)) !== '' ? '<img class="sigimg" src="data:image/png;base64,' . base64_encode($png) . '"><br>' : '')
                . '<span class="small">' . $h(['typed' => 'Typed name: ', 'drawn' => 'Drawn by the signer; typed name: ', 'uploaded' => 'Image uploaded by the signer; typed name: '][$s['signature_kind'] ?? 'typed'] ?? 'Typed name: ') . '</span>'
                . '<span class="sig">' . $h($s['signed_name']) . '</span>' . ($s['signed_title'] !== '' ? '<br>' . $h($s['signed_title']) : '')
                . '<br><span class="small">' . (!empty($placedBy[(int)$s['id']]) ? 'Placed in the document on page(s) ' . $h(implode(', ', array_unique($placedBy[(int)$s['id']]))) : 'Placed on the signature page after the document')
                . ($s['signature_sha256'] ? '; image SHA-256 <span class="mono">' . $h($s['signature_sha256']) . '</span>' : '') . '</span></td></tr>'
                . '<tr><th>Invited</th><td>' . $utc($s['invited_at']) . '</td></tr>'
                . '<tr><th>Email verified</th><td>' . $utc($s['verified_at']) . ' (one-time code sent to the address above)</td></tr>'
                . '<tr><th>Consent</th><td>' . $utc($s['consent_at']) . ', language ' . $h($s['consent_lang'] ?: '-') . ' (full text in the attached record)<br><span class="mono">text SHA-256 ' . $h($s['consent_sha256']) . '</span></td></tr>'
                . '<tr><th>Opened document</th><td>' . $utc($s['viewed_at']) . '</td></tr>'
                . '<tr><th>Signed</th><td>' . $utc($s['signed_at']) . ' from IP ' . $h($s['sign_ip']) . '</td></tr>'
                . '<tr><th>Signed document</th><td>fingerprint on the signing page and in the intent statement the signer ticked (full statement in the attached record)<br><span class="mono">SHA-256 ' . $h($s['sign_doc_sha256']) . '</span></td></tr>'
                . '<tr><th>Browser</th><td class="small">' . $h($s['sign_user_agent']) . '</td></tr>'
                . '</table></div>';
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #111; }
            h1 { font-size: 17pt; margin: 0 0 4px; } h2 { font-size: 12pt; margin: 16px 0 6px; border-bottom: 1px solid #999; padding-bottom: 2px; }
            .sub { color: #555; margin: 0 0 12px; } table { border-collapse: collapse; width: 100%; }
            .kv th { text-align: left; width: 28%; vertical-align: top; padding: 2px 6px 2px 0; color: #444; font-weight: bold; }
            .kv td { padding: 2px 0; vertical-align: top; } .mono { font-family: "DejaVu Sans Mono", monospace; font-size: 8pt; word-break: break-all; }
            .small { font-size: 7.5pt; color: #555; } .signer { border: 1px solid #ccc; padding: 8px; margin: 0 0 8px; page-break-inside: avoid; }
            .sig { font-family: "DejaVu Serif", serif; font-style: italic; font-size: 12pt; } .sigimg { max-height: 44px; max-width: 220px; }
            .ev th, .ev td { border-bottom: 1px solid #ddd; padding: 3px 4px; text-align: left; font-size: 8pt; vertical-align: top; }
            .note { font-size: 8pt; color: #444; margin-top: 12px; }
        </style></head><body>
            <h1>Certificate of Completion</h1>
            <p class="sub">' . $h($company !== '' ? $company . ' - ' : '') . 'electronic signature record, generated ' . $utc($completedAt) . '</p>
            <h2>Document</h2><table class="kv">
              <tr><th>Contract</th><td>' . $h($contract['title']) . ' (contract ' . (int)$contract['id'] . ', request ' . (int)$req['id'] . ')</td></tr>
              <tr><th>Other party</th><td>' . $h($contract['vendor_name'] ?? '' ?: $contract['counterparty_name'] ?: '-') . '</td></tr>
              <tr><th>Version</th><td>v' . (int)$v['version_no'] . ' ' . $h($v['original_filename']) . '<br><span class="mono">original file SHA-256 ' . $h($v['sha256']) . '</span></td></tr>
              <tr><th>Document signed</th><td>' . (int)$req['document_pages'] . ' page(s), ' . ($executedSha !== '' ? 'in the separate executed agreement' : 'shown before this certificate') . '. The exact file signed is attached to this PDF as &quot;' . $h($this->fileName($req, 'signed')) . '&quot; (see your PDF reader\'s attachments); its SHA-256 is<br><span class="mono">' . $h($req['document_sha256']) . '</span></td></tr>
              ' . ($executedSha !== '' ? '<tr><th>Executed agreement</th><td>' . $h($this->fileName($req, 'executed')) . ', a separate sealed PDF with the signatures in place. This certificate belongs to the file whose SHA-256 is<br><span class="mono">' . $h($executedSha) . '</span></td></tr>' : '') . '
              <tr><th>Sent by</th><td>' . $h($from['full_name'] ?? '-') . ' ' . $h(isset($from['email']) ? '<' . $from['email'] . '>' : '') . ' on ' . $utc($req['created_at']) . '</td></tr>
              <tr><th>Signing order</th><td>' . ($req['signing_order'] === 'sequential' ? 'One after another, in the order below' : 'All at once') . '</td></tr>
              <tr><th>Completed</th><td>' . $utc($completedAt) . '</td></tr>
            </table>
            <h2>Signers</h2>' . $blocks . '
            <h2>History</h2><table class="ev"><tr><th>Time</th><th>Event</th><th>By</th><th>IP</th></tr>' . $rows . '</table>
            <h2>Seal</h2><table class="kv">
              <tr><th>Digital seal</th><td>Applied by ' . $h($company !== '' ? $company : 'this system') . ' after the last signature. Any change to this PDF invalidates it; check it in a PDF reader\'s signature panel.</td></tr>
              <tr><th>Seal certificate</th><td class="mono">SHA-256 ' . $h($fingerprint) . '</td></tr>
              <tr><th>Activity log</th><td>Every step above is also recorded in the contract\'s hash-chained activity log.</td></tr>
            </table>
            <p class="note">Each signer was identified by a one-time code sent to their email address, consented to use electronic records and signatures, opened the document and adopted the signature shown (typed, drawn or uploaded, with their typed name), confirming the document SHA-256 above. This is an electronic signature under the U.S. ESIGN Act and UETA and a simple electronic signature under eIDAS.</p>
        </body></html>';
        self::loadDompdf();
        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('isPhpEnabled', false);
        $opt->set('isJavascriptEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $d = new \Dompdf\Dompdf($opt);
        $d->loadHtml($html, 'UTF-8');
        $d->setPaper('letter', 'portrait');
        $d->render();
        return (string)$d->output();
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
            error_log('Contract signature email (' . $key . '): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Composer's autoloader, for Dompdf. init.php does not load it, so the
     * signature page and certificate must not rely on something earlier in
     * the request (an email) having done so: the last signer's request had not.
     */
    private static function loadDompdf(): void
    {
        if (!class_exists(\Dompdf\Options::class)) require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
    }

    /** Tell legal what a signer did. $what: signed | declined | locked | seal_failed. */
    private function notifyLegal(array $req, ?array $s, string $what, string $text): void
    {
        try {
            $contract = $this->svc->get((int)$req['contract_id']);
            if (!$contract) return;
            $plain = [
                'contract_title' => (string)$contract['title'],
                'who' => $s ? $s['name'] . ' (' . $s['email'] . ')' : '-',
                'activity' => [
                    'signed' => 'Signed',
                    'declined' => 'Declined to sign',
                    'locked' => 'Entered too many wrong codes: their link is locked',
                    'seal_failed' => 'Everyone signed, but sealing the executed copy failed. Open the contract to retry.',
                ][$what] ?? $what,
                'text' => $text,
                'contract_url' => baseUrl('legal-contract.php?id=' . (int)$contract['id'] . '#signatures'),
            ];
            $sent = 0;
            foreach ((new ContractPortalService($this->db, $this->svc))->legalRecipients($contract) as $to) {
                if ($this->mail('contract_sign_activity', $plain, $to)) $sent++;
            }
            $this->svc->logEvent((int)$contract['id'], $s ? self::signerCtx($s) : ['uid' => 0, 'name' => 'system'], 'sign_legal_notified',
                                 ['request' => (int)$req['id'], 'what' => $what, 'sent' => $sent]);
        } catch (Throwable $e) {
            error_log('Contract signature notify: ' . $e->getMessage());
        }
    }

    /** Everyone hears the contract is executed: signers get their link back, legal the contract page. */
    private function notifyCompleted(int $requestId): void
    {
        try {
            $req = $this->request($requestId);
            $contract = $this->svc->get((int)$req['contract_id']);
            foreach ($this->signers($requestId) as $s) {
                // A second link for the download; the signing link (and the signer's
                // session on it) keeps working, so whoever signed last lands on "done".
                $token = bin2hex(random_bytes(32));
                $this->db->update('contract_signers', ['download_token_hash' => self::hashToken($token)], 'id = :id', [':id' => (int)$s['id']]);
                $this->mail('contract_sign_completed', [
                    'recipient_name' => (string)$s['name'], 'contract_title' => (string)$contract['title'],
                    'download_url' => self::signUrl($token), 'executed_sha256' => (string)$req['executed_sha256'],
                ], (string)$s['email']);
            }
            foreach ((new ContractPortalService($this->db, $this->svc))->legalRecipients($contract) as $to) {
                $this->mail('contract_sign_completed', [
                    'recipient_name' => $to, 'contract_title' => (string)$contract['title'],
                    'download_url' => baseUrl('legal-contract.php?id=' . (int)$contract['id'] . '#signatures'),
                    'executed_sha256' => (string)$req['executed_sha256'],
                ], $to);
            }
            $this->svc->logEvent((int)$contract['id'], ['uid' => 0, 'name' => 'system'], 'sign_completed_notified', ['request' => $requestId]);
        } catch (Throwable $e) {
            error_log('Contract signature completed notify: ' . $e->getMessage());
        }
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
