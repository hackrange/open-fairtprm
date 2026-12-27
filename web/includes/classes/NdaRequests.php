<?php
/**
 * NdaRequests - an NDA another company fills in, reads and accepts by itself, by invitation.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * invited > preview > signing, or > review when anything is not standard: a change, a question, another signer, a rule
 * that asks for an approval. The document is always made here from the published template and checked fields. Accepting
 * the wording is not signing: each signer gets a link and a code of their own (ContractSignatureService).
 * Everything on the guest side takes a row from findByToken(), never an id from the request.
 */
require_once __DIR__ . '/NdaTemplates.php';
require_once __DIR__ . '/NdaRouting.php';
require_once __DIR__ . '/ContractPortalService.php';
require_once __DIR__ . '/ContractSignatureService.php';

class NdaRequests
{
    use ContractOtp;

    const OTP_TTL = 600;
    const OTP_TRIES = 5;
    const OTP_GAP = 45;
    const OTP_PER_HOUR = 6;
    const LOCK_AFTER = 20;
    const VERIFIED_TTL = 1800;
    const SESSION_KEY = 'clm_nda_verified';
    const DAYS = 14;
    const SIGN_DAYS = 14;
    const MAX_CHANGES = 50;
    const OPEN = ['invited', 'preview'];
    /** What the other party fills in; the rest comes from us. */
    const THEIRS = ['their_company', 'their_address'];
    /** The address in parts: a short box each leaves little room for anything but an address. Part => must be filled. */
    const ADDRESS = ['street' => true, 'city' => true, 'region' => false, 'postal' => false, 'country' => true];
    const INVITES_PER_DAY = 40;
    const MAX_SENDS = 10;
    const SEND_GAP = 60;

    private Database $db;
    private ContractService $svc;
    private NdaTemplates $tpl;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = new ContractService($this->db);
        $this->tpl = new NdaTemplates($this->db);
    }

    private function enc(): Encryption { return $this->enc ??= new Encryption(); }
    private static function now(): string { return gmdate('Y-m-d H:i:s'); }

    // ------------------------------------------------------------------ our side

    /** Procurement, Cyber TPRM and the legal side may invite. */
    public static function maySend(array $c): bool
    {
        return NdaTemplates::enabled() && empty($c['impersonated']) && empty($c['auditor'])
            && (!empty($c['procurement']) || !empty($c['cyber']) || ContractService::isLegalSide($c));
    }

    /** Own requests; the legal side sees and handles all. */
    public function mayHandle(array $c, array $r): bool
    {
        return self::maySend($c) && (ContractService::isLegalSide($c) || (int)$r['sponsor_id'] === (int)$c['uid']);
    }

    public function get(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM nda_requests WHERE id = :i", [':i' => $id]) ?: null;
    }

    public function listFor(array $c, int $limit = 200): array
    {
        if (!self::maySend($c)) return [];
        $all = ContractService::isLegalSide($c);
        return $this->db->fetchAll(
            "SELECT r.id, r.state, r.purpose, r.contact_name, r.contact_email, r.contract_id, r.negotiated, r.created_at, r.expires_at, r.closed_reason,
                    t.name AS template_name, t.revision, u.full_name AS sponsor, k.status AS contract_status
               FROM nda_requests r JOIN nda_templates t ON t.id = r.template_id LEFT JOIN users u ON u.id = r.sponsor_id LEFT JOIN contracts k ON k.id = r.contract_id
              WHERE " . ($all ? '1 = 1' : 'r.sponsor_id = :u') . " ORDER BY r.id DESC LIMIT " . max(1, min(500, $limit)), $all ? [] : [':u' => (int)$c['uid']]);
    }

    /** ['id', 'url', 'emailed']; the link is shown once. */
    public function create(array $c, int $templateId, string $purpose, string $name, string $email, bool $send): array
    {
        if (!self::maySend($c)) throw new RuntimeException('contracts.err_denied');
        $t = $this->tpl->get($templateId);
        if (!$t || $t['status'] !== 'published') throw new InvalidArgumentException('contracts.nda_err_template');
        if (!in_array($purpose, $t['purposes'], true)) throw new InvalidArgumentException('contracts.nda_err_purpose');
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('contracts.err_sign_email');
        $name = self::person($name);
        $n = (int)$this->db->fetchOne("SELECT COUNT(*) AS n FROM nda_requests WHERE sponsor_id = :u AND created_at > :d", [':u' => (int)$c['uid'], ':d' => gmdate('Y-m-d H:i:s', time() - 86400)])['n'];
        if ($n >= self::INVITES_PER_DAY) throw new RuntimeException('contracts.nda_err_many');
        $token = bin2hex(random_bytes(32));
        $id = (int)$this->db->insert('nda_requests', [
            'template_id' => $templateId, 'purpose' => $purpose, 'sponsor_id' => (int)$c['uid'], 'contact_name' => $name, 'contact_email' => $email,
            'token_hash' => hash('sha256', $token), 'created_at' => self::now(), 'sent_at' => self::now(), 'expires_at' => gmdate('Y-m-d H:i:s', time() + self::DAYS * 86400)]);
        Auth::recordEvent((int)$c['uid'], 'nda_request_created', 'nda_requests', $id, ['new' => ['email' => $email, 'template' => $t['name'], 'revision' => (int)$t['revision']]]);
        return ['id' => $id, 'url' => self::url($token), 'emailed' => $send && $this->invite($c, $this->get($id), $token)];
    }

    /** A new link; the old one stops working at once. */
    public function resend(array $c, int $id, bool $send): array
    {
        $r = $this->get($id);
        if (!$r || !$this->mayHandle($c, $r)) throw new RuntimeException('contracts.err_denied');
        $token = bin2hex(random_bytes(32));
        $st = $this->db->query("UPDATE nda_requests SET token_hash = :h, expires_at = :e, verified_at = NULL, otp_hash = NULL, failed_total = 0, sent_at = :n, sends = sends + 1
                                 WHERE id = :i AND state IN ('invited', 'preview') AND sends < :max AND sent_at <= :gap",
                               [':h' => hash('sha256', $token), ':e' => gmdate('Y-m-d H:i:s', time() + self::DAYS * 86400), ':i' => $id, ':n' => self::now(), ':max' => self::MAX_SENDS, ':gap' => gmdate('Y-m-d H:i:s', time() - self::SEND_GAP)]);
        if ($st->rowCount() !== 1) throw new RuntimeException(in_array($r['state'], self::OPEN, true) ? 'contracts.nda_err_resend' : 'contracts.nda_err_state');
        Auth::recordEvent((int)$c['uid'], 'nda_request_resent', 'nda_requests', $id, []);
        return ['id' => $id, 'url' => self::url($token), 'emailed' => $send && $this->invite($c, $this->get($id), $token)];
    }

    public function cancel(array $c, int $id): void
    {
        $r = $this->get($id);
        if (!$r || !$this->mayHandle($c, $r)) throw new RuntimeException('contracts.err_denied');
        $this->move($r, self::OPEN, 'cancelled', ['closed_at' => self::now()]);
        Auth::recordEvent((int)$c['uid'], 'nda_request_cancelled', 'nda_requests', $id, []);
    }

    // ------------------------------------------------------------------ the other party

    public static function url(string $token): string { return baseUrl('nda.php?t=' . rawurlencode($token)); }

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return $this->db->fetchOne("SELECT * FROM nda_requests WHERE token_hash = :h", [':h' => hash('sha256', $token)]) ?: null;
    }

    /** open | expired | paused (template withdrawn) | review | signing | declined | cancelled | locked | invalid */
    public function state(array $r): string
    {
        if (!NdaTemplates::enabled()) return 'invalid';
        if (!in_array($r['state'], self::OPEN, true)) return (string)$r['state'];
        if ((int)$r['failed_total'] >= self::LOCK_AFTER) return 'locked';
        if (strtotime($r['expires_at'] . ' UTC') <= time()) return 'expired';
        return NdaTemplates::stands($this->tpl->get((int)$r['template_id'])) ? 'open' : 'paused';
    }

    public function isVerified(array $r): bool
    {
        $s = $_SESSION[self::SESSION_KEY][(int)$r['id']] ?? null;
        return $r['verified_at'] !== null && is_array($s) && hash_equals((string)$r['token_hash'], (string)($s['h'] ?? '')) && (int)($s['t'] ?? 0) > time() - self::VERIFIED_TTL;
    }

    /** 'sent' | 'wait' | 'limit' | 'failed' */
    public function sendCode(array $r): string
    {
        $this->open($r);
        $claim = $this->otpClaimSend('nda_requests', (int)$r['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('nda_requests', (int)$r['id'], self::otpHash($r, $code));
        return $this->mail('contract_portal_code', ['recipient_name' => $r['contact_name'], 'contract_title' => $this->tpl->get((int)$r['template_id'])['name'],
            'company_name' => (string)getAppConfig('company_name', ''), 'code' => $code, 'minutes' => (string)intdiv(self::OTP_TTL, 60)], $r['contact_email']) ? 'sent' : 'failed';
    }

    private static function otpHash(array $r, string $code): string { return hash('sha256', 'nda:' . $r['id'] . ':' . $r['token_hash'] . ':' . $code); }

    /** 'ok' | 'wrong' | 'expired' | 'locked' */
    public function verifyCode(array $r, string $code): string
    {
        $this->open($r);
        [$res, $failed] = $this->otpCheck('nda_requests', (int)$r['id'], 'failed_total < ' . self::LOCK_AFTER, fn($c) => self::otpHash($r, $c), (string)preg_replace('/\s+/', '', $code));
        if ($res === 'ok') {
            // A session fixed before the code was entered is worthless.
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) Session::getInstance()->regenerateId();
            $_SESSION[self::SESSION_KEY][(int)$r['id']] = ['h' => (string)$r['token_hash'], 't' => time()];
        }
        return $res === 'wrong' && $failed >= self::LOCK_AFTER ? 'locked' : $res;
    }

    /** For a verified visitor: the fields and, once made, what to accept. */
    public function view(array $r): array
    {
        $this->verified($r);
        return ['fields' => $this->fields($r), 'purpose' => (string)$r['purpose'], 'contact' => (string)$r['contact_name'], 'generation' => (int)$r['generation'],
                'digest' => (string)$r['preview_digest'], 'ready' => $r['state'] === 'preview'];
    }

    /** Their details: a new document each time, and an earlier acceptance no longer counts. */
    public function saveDetails(array $r, array $in): void
    {
        $this->verified($r);
        if ((int)$r['generation'] >= self::MAX_CHANGES) throw new RuntimeException('contract-portal.err_slow_down');
        $get = fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $parts = [];
        foreach (self::ADDRESS as $k => $must) if ($must || $get($k) !== '') $parts[$k] = NdaTemplates::value('their_address', $get($k));
        $this->makePreview($r, ['their_company' => NdaTemplates::value('their_company', $get('their_company')), 'their_address' => self::address($parts)], $parts);
    }

    private static function address(array $p): string
    {
        $area = trim(($p['region'] ?? '') . ' ' . ($p['postal'] ?? ''));
        return NdaTemplates::value('their_address', implode(', ', array_filter([$p['street'] ?? '', $p['city'] ?? '', $area, $p['country'] ?? ''], 'strlen')));
    }

    private function makePreview(array $r, array $theirs, array $parts): void
    {
        $f = $theirs + ['purpose' => (string)$r['purpose'], 'effective_date' => date('F j, Y'), 'our_company' => NdaTemplates::value('our_company', (string)getAppConfig('company_name', ''))];
        $doc = ContractDocx::fillFields($this->tpl->document((int)$r['template_id']), $f);
        $this->move($r, self::OPEN, 'preview', ['generation' => (int)$r['generation'] + 1, 'fields' => $this->enc()->encrypt(json_encode($f + ['parts' => $parts], JSON_UNESCAPED_UNICODE)),
            'preview' => $this->enc()->encryptRaw($doc), 'preview_digest' => ContractDocx::contentDigest($doc), 'accepted_digest' => null, 'accepted_generation' => null, 'accepted_at' => null]);
    }

    /** The document as they would sign it: bytes of the Word file. */
    public function preview(array $r): string
    {
        $this->verified($r);
        $b = $r['preview'] !== null ? $this->enc()->decryptRaw($r['preview']) : null;
        if (!is_string($b) || !hash_equals((string)$r['preview_digest'], ContractDocx::contentDigest($b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** The same document as paragraphs of text, to read on the page. */
    public function previewText(array $r): array
    {
        $f = tempnam(sys_get_temp_dir(), 'nda_');
        try {
            file_put_contents($f, $this->preview($r));
            return ContractDocx::analyze($f)['accepted'];
        } finally {
            @unlink($f);
        }
    }

    /**
     * They accept the wording they read ($generation, $digest). $signer: null when they sign themselves and state that
     * they may, else ['name', 'email', 'title'] of someone else. Returns 'signing' or 'review'.
     */
    public function accept(array $r, int $generation, string $digest, bool $mayact, string $title, ?array $signer = null): string
    {
        $this->verified($r);
        if ($r['state'] !== 'preview' || $generation !== (int)$r['generation'] || !hash_equals((string)$r['preview_digest'], $digest)) throw new RuntimeException('nda.err_stale');
        $f = $this->fields($r);
        if (($f['effective_date'] ?? '') !== date('F j, Y')) {
            // Read yesterday, accepted today: the date in the text would be before the agreement.
            $this->makePreview($r, array_intersect_key($f, array_flip(self::THEIRS)), (array)($f['parts'] ?? []));
            throw new RuntimeException('nda.err_new_day');
        }
        if (!$signer && !$mayact) throw new InvalidArgumentException('nda.err_authority');
        $sign = $signer ? ['name' => self::person((string)($signer['name'] ?? '')), 'email' => strtolower(trim((string)($signer['email'] ?? ''))), 'title' => self::title((string)($signer['title'] ?? ''))]
                        : ['name' => (string)$r['contact_name'], 'email' => (string)$r['contact_email'], 'title' => self::title($title)];
        if (!filter_var($sign['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('contracts.err_sign_email');
        $t = $this->tpl->get((int)$r['template_id']);
        $d = NdaRouting::evaluate($this->facts($r, $t, $f, !$signer));
        if ($d['route'] === NdaRouting::HOLD) throw new RuntimeException('nda.err_hold');
        $to = $d['route'] === NdaRouting::CLEAR ? 'signing' : 'review';
        // One of two clicks wins here; the other finds the state changed.
        $r = $this->move($r, ['preview'], $to, ['accepted_digest' => $digest, 'accepted_generation' => $generation, 'accepted_at' => self::now(),
            'authority_at' => $signer ? null : self::now(), 'decision' => json_encode($d + ['at' => self::now(), 'template' => (int)$t['id'], 'signer' => $sign], JSON_UNESCAPED_UNICODE)]);
        [$cid, $vid] = $this->toContract($r, $t, $f, $to === 'signing' ? 'ready_for_signature' : 'legal_review', $d);
        if ($to !== 'signing') { $this->tellLegal($cid, 'NDA accepted, needs Legal: ' . implode(', ', $d['reasons'])); return 'review'; }
        try {
            $sys = ['uid' => 0, 'name' => 'Standard NDA', 'legal' => true, 'admin' => false, 'cyber' => false, 'procurement' => false, 'ip' => ''];
            ContractPolicy::asSystem(fn() => (new ContractSignatureService($this->db, $this->svc))->create($sys, $cid, [
                ['party' => 'theirs', 'company' => $f['their_company']] + $sign, ['authority' => (int)$t['company_signer_id']]], true, self::SIGN_DAYS,
                // Our signer reads what the other side typed before signing.
                "Details filled in on the NDA form:\n" . $f['their_company'] . "\n" . $f['their_address']));
        } catch (Throwable $e) {
            // Nothing went out: Legal sends the locked version by hand, no second contract is made.
            error_log('NDA to signing: ' . $e->getMessage());
            $this->tellLegal($cid, 'NDA accepted, but it could not be sent for signature. Send it from the contract page.');
        }
        return 'signing';
    }

    /** They want other wording: from here on it is a contract in Legal review, with the editor or Word. Returns the link. */
    public function propose(array $r, string $question = ''): string
    {
        $this->verified($r);
        if ($r['state'] !== 'preview') throw new RuntimeException('nda.err_stale');
        // Signs that print nothing are no question.
        $question = trim((string)preg_replace('/[^\P{C}\n\t]+/u', '', mb_scrub($question, 'UTF-8')));
        $t = $this->tpl->get((int)$r['template_id']); $f = $this->fields($r);
        $d = ['route' => NdaRouting::REVIEW, 'reasons' => [$question !== '' ? 'no_unresolved_questions' : 'never_negotiated']];
        $r = $this->move($r, ['preview'], 'review', ['negotiated' => 1, 'decision' => json_encode($d + ['at' => self::now(), 'template' => (int)$t['id']])]);
        [$cid, $vid] = $this->toContract($r, $t, $f, 'legal_review', $d);
        $ps = new ContractPortalService($this->db, $this->svc);
        $sponsor = ContractAccessService::ctxOf($this->db, (int)$r['sponsor_id']) ?? ['uid' => 0, 'name' => 'Standard NDA'];
        try {
            $l = ContractPolicy::asSystem(fn() => $ps->create(['legal' => true] + $sponsor, $cid, $vid, $r['contact_email'], $r['contact_name'], self::DAYS, true, '', false, 'redline'));
        } catch (Throwable $e) {
            // Legal has the contract and hears what they asked; only the link has to be sent by hand.
            error_log('NDA link: ' . $e->getMessage());
            $this->tellLegal($cid, 'The other party wants to change or ask something about the NDA. Share the contract with them by hand.', $question);
            return '';
        }
        // The same mailbox was confirmed in this session a moment ago: no second code.
        $row = $this->db->fetchOne("SELECT * FROM contract_portal_links WHERE id = :i AND recipient_email = :e", [':i' => $l['id'], ':e' => $r['contact_email']]);
        $this->db->update('contract_portal_links', ['verified_at' => self::now()], 'id = :id', [':id' => (int)$row['id']]);
        $_SESSION[ContractPortalService::SESSION_KEY][(int)$row['id']] = ['h' => (string)$row['token_hash'], 't' => time()];
        if ($question !== '') ContractPolicy::asSystem(fn() => $ps->post(['verified_at' => self::now()] + $row, 'message', $question));
        else $this->tellLegal($cid, 'The other party wants to propose changes to the NDA.');
        return (string)$l['url'];
    }

    public function decline(array $r, string $reason): void
    {
        $this->verified($r);
        $this->move($r, self::OPEN, 'declined', ['closed_at' => self::now(), 'closed_reason' => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($reason, 'UTF-8'))), 0, 500)]);
    }

    /** What the other side typed into an NDA that no person of ours has read yet, for our signer to confirm; or null. */
    public static function typedDetails(Database $db, int $contractId): ?array
    {
        $r = $db->fetchOne("SELECT * FROM nda_requests WHERE contract_id = :c AND state = 'signing'", [':c' => $contractId]);
        if (!$r) return null;
        $f = (new self($db))->fields($r);
        return [(string)($f['their_company'] ?? ''), (string)($f['their_address'] ?? '')];
    }

    /** '' or why the NDA of this contract may not go out for signature: its template was withdrawn, or it changed since. */
    public static function standingIssue(Database $db, array $contract): string
    {
        $r = $db->fetchOne("SELECT id, template_id, state FROM nda_requests WHERE contract_id = :c", [':c' => (int)$contract['id']]);
        if (!$r || $r['state'] !== 'signing') return '';
        // Legal took it over since: a newer version stands on their own review.
        $v = $db->fetchOne("SELECT version_no FROM contract_versions WHERE id = :v AND contract_id = :c", [':v' => (int)($contract['signature_version_id'] ?? 0), ':c' => (int)$contract['id']]);
        if ($v && (int)$v['version_no'] > 1) return '';
        return NdaTemplates::stands((new NdaTemplates($db))->get((int)$r['template_id'])) ? '' : 'contracts.nda_err_withdrawn';
    }

    /** A template was withdrawn: signature requests of NDAs made from it that are not complete end now. */
    public function stopSigning(array $c, int $templateId, string $reason): void
    {
        $rows = $this->db->fetchAll("SELECT r.contract_id FROM nda_requests r JOIN contracts k ON k.id = r.contract_id
                                      WHERE r.template_id = :t AND r.state = 'signing' AND k.status = 'ready_for_signature'", [':t' => $templateId]);
        foreach ($rows as $x) {
            // One that cannot be ended here cannot be signed either: sign() asks standingIssue() again.
            try { ContractPolicy::asSystem(fn() => (new ContractSignatureService($this->db, $this->svc))->voidOpenFor($c, (int)$x['contract_id'], $reason)); }
            catch (Throwable $e) { error_log('NDA withdrawal: ' . $e->getMessage()); }
        }
    }

    // ------------------------------------------------------------------ inside

    /** What the route is decided on. Worked out here from the stored rows; nothing comes from the browser. */
    private function facts(array $r, array $t, array $f, bool $self): array
    {
        $again = null; $fieldsOk = true;
        try {
            $parts = (array)($f['parts'] ?? []);
            unset($f['parts']);
            $fieldsOk = NdaTemplates::plain('company', (string)$f['their_company']) && !array_diff_key($parts, self::ADDRESS) && self::address($parts) === $f['their_address'] && NdaTemplates::plain('address', $f['their_address']);
            foreach ($parts as $k => $v) $fieldsOk = $fieldsOk && NdaTemplates::plain($k, (string)$v);
            foreach ($f as $k => $v) $fieldsOk = $fieldsOk && NdaTemplates::value($k, (string)$v) === $v;
            $again = ContractDocx::fillFields($this->tpl->document((int)$t['id']), $f);
        } catch (Throwable $e) {
            $fieldsOk = false;
        }
        $same = $again !== null && hash_equals((string)$r['preview_digest'], ContractDocx::contentDigest($again));
        $sponsor = ContractAccessService::ctxOf($this->db, (int)$r['sponsor_id']);
        $k = ['contract_type' => 'nda', 'contract_value' => null, 'currency' => 'USD'];
        $clean = (int)$r['negotiated'] === 0;
        return ['track' => 'vendor_mnda', 'verified_identity' => $this->isVerified($r), 'valid_session' => true, 'correct_subject' => true,
            'current_revision' => true, 'active_relationship' => $sponsor !== null && self::maySend($sponsor), 'safe_artifact' => $again !== null, 'eligible_template' => NdaTemplates::stands($t),
            'standard_text' => $same, 'approved_fields_only' => $fieldsOk, 'complete_comparison' => $again !== null && ContractDocx::fieldNames($again) === [],
            'no_returned_file' => $clean, 'never_negotiated' => $clean, 'no_unresolved_questions' => $clean, 'no_unresolved_comments' => $clean,
            'no_special_conditions' => in_array($r['purpose'], $t['purposes'], true), 'known_jurisdiction' => true,
            'policy_allows_standard' => !(new ContractApprovalRouting($this->db))->matched($k) && !ContractReviewService::finalRequiredSetting(),
            'identified_parties' => !array_diff(self::THEIRS, array_keys($f)),
            'signer_authority_verified' => $self && (new ContractSigningAuthority($this->db))->isAuthority((int)$t['company_signer_id'])];
    }

    /** The contract, with the document they read as its first version. No vendor is created or guessed. */
    private function toContract(array $r, array $t, array $f, string $status, array $decision): array
    {
        $who = ['uid' => (int)$r['sponsor_id'], 'name' => 'Standard NDA', 'legal' => true, 'admin' => false, 'cyber' => false, 'procurement' => false, 'ip' => ''];
        return ContractPolicy::asSystem(function () use ($r, $t, $f, $status, $decision, $who) {
            $cid = (int)$this->db->insert('contracts', ['title' => mb_substr($t['name'] . ' - ' . $f['their_company'], 0, 200), 'contract_type' => 'nda', 'status' => 'drafting',
                'counterparty_name' => $f['their_company'], 'requested_by' => (int)$r['sponsor_id'] ?: null, 'status_changed_at' => self::now()]);
            $this->db->update('nda_requests', ['contract_id' => $cid], 'id = :id', [':id' => (int)$r['id']]);
            $tmp = tempnam(sys_get_temp_dir(), 'nda_');
            try {
                file_put_contents($tmp, (string)$this->enc()->decryptRaw($r['preview']));
                $vid = $this->svc->addVersion($who, $cid, $tmp, $t['name'] . '.docx', 'internal', null, '');
                $this->db->update('contracts', ['status' => $status, 'signature_version_id' => $status === 'ready_for_signature' ? $vid : null], 'id = :id', [':id' => $cid]);
                $this->svc->logEvent($cid, ['uid' => 0] + $who, $status === 'ready_for_signature' ? 'nda_cleared' : 'nda_to_review',
                    ['request' => (int)$r['id'], 'template' => $t['name'], 'revision' => (int)$t['revision'], 'template_sha256' => $t['sha256'], 'digest' => $r['preview_digest'],
                     'accepted_by' => $r['contact_email'], 'accepted_at' => $r['accepted_at'], 'reasons' => $decision['reasons']]);
            } catch (Throwable $e) {
                // The scanner was not there, for example: the contract made a moment ago goes again, and they can try once more.
                $this->db->query("DELETE FROM contracts WHERE id = :i", [':i' => $cid]);
                $this->db->query("UPDATE nda_requests SET state = 'preview', contract_id = NULL, accepted_digest = NULL, accepted_generation = NULL, accepted_at = NULL WHERE id = :i", [':i' => (int)$r['id']]);
                throw $e;
            } finally {
                @unlink($tmp);
            }
            return [$cid, $vid];
        });
    }

    /** One step, only from a state in $from and the generation we read. Returns the fresh row. */
    private function move(array $r, array $from, string $to, array $set): array
    {
        $p = [':st' => $to, ':id' => (int)$r['id'], ':g' => (int)$r['generation'], ':h' => (string)$r['token_hash']]; $s = [];
        foreach ($set as $k => $v) { $s[] = "`$k` = :s_$k"; $p[":s_$k"] = $v; }
        $st = $this->db->query("UPDATE nda_requests SET state = :st, " . implode(', ', $s) . " WHERE id = :id AND generation = :g AND token_hash = :h AND state IN ('" . implode("','", $from) . "')", $p);
        if ($st->rowCount() !== 1) throw new RuntimeException('nda.err_stale');
        return $this->get((int)$r['id']);
    }

    private function open(array $r): void { if ($this->state($r) !== 'open') throw new RuntimeException('contract-portal.err_closed'); }

    private function verified(array $r): void
    {
        $this->open($r);
        if (!$this->isVerified($r)) throw new RuntimeException('contract-portal.err_verify');
    }

    private function fields(array $r): array
    {
        $f = $r['fields'] !== null ? $this->enc()->decrypt((string)$r['fields']) : null;
        return is_string($f) ? (array)json_decode($f, true) : (is_array($f) ? $f : []);
    }

    private static function person(string $s): string
    {
        // The name goes into emails: no web address in it.
        if (preg_match('~[/:#]|\.\p{L}{2}~u', $s)) throw new InvalidArgumentException('contracts.err_sign_name');
        try { return NdaTemplates::value('their_company', $s); } catch (InvalidArgumentException $e) { throw new InvalidArgumentException('contracts.err_sign_name'); }
    }

    private static function title(string $s): string { return trim($s) === '' ? '' : mb_substr(NdaTemplates::value('their_company', $s), 0, 150); }

    private function invite(array $c, array $r, string $token): bool
    {
        return $this->mail('contract_portal_link', ['recipient_name' => $r['contact_name'], 'contract_title' => $this->tpl->get((int)$r['template_id'])['name'], 'sender_name' => (string)$c['name'],
            'company_name' => (string)getAppConfig('company_name', ''), 'version_no' => '1', 'message' => '', 'expires_at' => ContractService::localTime($r['expires_at']), 'portal_url' => self::url($token)], $r['contact_email']);
    }

    private function tellLegal(int $cid, string $what, string $text = ''): void
    {
        $k = ContractPolicy::asSystem(fn() => $this->svc->get($cid));
        foreach ((new ContractPortalService($this->db, $this->svc))->legalRecipients($k) as $to) {
            $this->mail('contract_portal_activity', ['contract_title' => $k['title'], 'party' => $k['counterparty_name'], 'who' => $k['counterparty_name'], 'activity' => $what, 'text' => $text,
                                                     'contract_url' => baseUrl('legal-contract.php?id=' . $cid)], $to);
        }
    }

    private function mail(string $key, array $plain, string $to): bool
    {
        try { return !empty((new EmailService($this->db, new Encryption()))->sendContractEmail($key, $plain, $to)['success']); }
        catch (Throwable $e) { error_log("NDA email ($key): " . $e->getMessage()); return false; }
    }
}
