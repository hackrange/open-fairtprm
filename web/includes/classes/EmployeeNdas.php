<?php
/**
 * EmployeeNdas - an NDA for one employee: invitation, details, reading, signing.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * invited > preview > signed, or > held when something needs a person first: a state no text covers, details that do not
 * read like details, a question, other wording. Only the invited person can sign; nobody can be named instead.
 * It never becomes a contract and no other part of the product reads these tables. Everything on the employee's side takes a row
 * from findByToken(), never an id from the request; everything on our side asks EmployeeNdaAccess about this one NDA.
 */
class EmployeeNdas
{
    use ContractOtp;
    use EmployeeNdaSigning;
    use EmployeeNdaTalk;

    const OTP_TTL = 600;
    const OTP_TRIES = 5;
    const OTP_GAP = 45;
    const OTP_PER_HOUR = 6;
    const LOCK_AFTER = 20;
    /** As on the contract page: the editor needs more than a few minutes. */
    const VERIFIED_TTL = 28800;
    const SESSION_KEY = 'employee_nda_verified';
    const DAYS = 14;
    const COPY_DAYS = 30;
    const MAX_CHANGES = 50;
    const MAX_SENDS = 20;
    const SEND_GAP = 60;
    const OPEN = ['invited', 'preview', 'held'];
    /** What the employee may correct. The employer comes from the approved text, the email address ties the invitation to the person. */
    const DETAILS = ['employee_name' => [100, true], 'job_title' => [100, false], 'department' => [100, false]];
    private const NONE = 'Not provided';

    private Database $db;
    private EmployeeNdaTemplates $tpl;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->tpl = new EmployeeNdaTemplates($this->db);
    }

    private function enc(): Encryption { return $this->enc ??= new Encryption(); }
    private static function now(int $plus = 0): string { return gmdate('Y-m-d H:i:s', time() + $plus); }

    /** The row with the email address and the details readable. */
    private function row(?array $r): ?array
    {
        if (!$r) return null;
        $r['email'] = (string)$this->enc()->decrypt((string)$r['email']);
        foreach (['given', 'fields'] as $k) $r[$k] = $r[$k] !== null ? (array)json_decode((string)$this->enc()->decrypt((string)$r[$k]), true) : [];
        $r['name'] = (string)($r['fields']['employee_name'] ?? $r['given']['employee_name'] ?? '');
        return $r;
    }

    private const LIST = 'id, template_id, hr_user_id, employee_user_id, email, state, hold, hold_before, mode, work_state, generation, given, fields, custom, created_at, sent_at, sends, expires_at, signed_at, signed_sha256, closed_at, failed_total';

    private function get(int $id): ?array { return $this->row($this->db->fetchOne("SELECT * FROM employee_ndas WHERE id = :i", [':i' => $id]) ?: null); }

    // ------------------------------------------------------------------ our side

    /** The NDA when this person may see it. Someone else's id, a missing one and one's own NDA give the same answer. */
    public function open(?array $c, int $id): array
    {
        $r = $c ? $this->get($id) : null;
        if (!$r || !EmployeeNdaAccess::sees($c, $r)) throw new RuntimeException('contracts.err_denied');
        return $r;
    }

    /** Opened on the page. During emergency access every look goes into the log. */
    public function look(?array $c, int $id): array
    {
        $r = $this->open($c, $id);
        if ($c['emergency']) $this->log($id, $c, 'viewed', []);
        return $r;
    }

    private function mine(?array $c, int $id): array
    {
        if (!EmployeeNdaAccess::maySend($c)) throw new RuntimeException('contracts.err_denied');
        return $this->open($c, $id);
    }

    private function decided(?array $c, int $id): array
    {
        if (!EmployeeNdaAccess::mayDecide($c)) throw new RuntimeException('contracts.err_denied');
        return $this->open($c, $id);
    }

    const PAGE = 100;

    /** One page of the list, newest first. */
    public function listFor(?array $c, int $page = 1): array
    {
        if ($c === null) return [];
        $rows = array_map(fn($r) => $this->row($r), $this->db->fetchAll('SELECT ' . self::LIST . ' FROM employee_ndas WHERE COALESCE(employee_user_id, 0) <> :u ORDER BY id DESC LIMIT ' . self::PAGE . ' OFFSET ' . (max(1, min(100000, $page)) - 1) * self::PAGE, [':u' => $c['uid']]));
        return array_values(array_filter($rows, fn($r) => EmployeeNdaAccess::sees($c, $r)));
    }

    /** ['id', 'url', 'emailed']; the link is shown once. The same open NDA is never sent to a person twice. */
    public function create(?array $c, int $templateId, string $name, string $email, string $title, string $dept, string $mode, bool $send): array
    {
        if (!EmployeeNdaAccess::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!EmployeeNdaAccess::maySend($c)) throw new RuntimeException('contracts.err_denied');
        $t = $this->tpl->get($templateId);
        if (!$t || $t['status'] !== 'published') throw new InvalidArgumentException('contracts.nda_err_template');
        if (!in_array($mode, self::modesOf($t), true)) throw new InvalidArgumentException('employee-nda.err_mode');
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('contracts.err_sign_email');
        $u = $this->db->fetchAll("SELECT id, full_name, job_title, department FROM users WHERE LOWER(TRIM(email)) = :e LIMIT 2", [':e' => $email]);
        $u = count($u) === 1 ? $u[0] : null;
        if (EmployeeNdaAccess::isOwn($c, ['email' => $email, 'employee_user_id' => $u['id'] ?? 0])) throw new RuntimeException('employee-nda.err_own');
        // Greeting of an email: no web address in the name.
        $given = ['employee_name' => NdaRequests::person($name)];
        foreach (['job_title' => $title, 'department' => $dept] as $k => $v) $given[$k] = trim($v) !== '' ? self::detail($k, $v) : self::known($k, $u[$k] ?? '');
        // The unique key below still decides when two people send at the same moment.
        if ($this->db->fetchOne("SELECT id FROM employee_ndas WHERE open_key = :k", [':k' => $this->openKey($email, $t)])) throw new RuntimeException('employee-nda.err_open');
        $token = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            $id = (int)$this->db->insert('employee_ndas', ['template_id' => $templateId, 'hr_user_id' => $c['uid'], 'employee_user_id' => $u['id'] ?? null, 'email' => $this->enc()->encrypt($email),
                'open_key' => $this->openKey($email, $t), 'mode' => $mode, 'given' => $this->json($given), 'token_hash' => hash('sha256', $token),
                'created_at' => self::now(), 'sent_at' => self::now(), 'expires_at' => self::now(self::DAYS * 86400)]);
            $this->log($id, $c, 'created', ['template' => $t['name'], 'revision' => (int)$t['revision'], 'mode' => $mode]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            if (str_contains($e->getMessage(), 'uq_enda_open') || $this->db->fetchOne("SELECT id FROM employee_ndas WHERE open_key = :k", [':k' => $this->openKey($email, $t)])) throw new RuntimeException('employee-nda.err_open');
            throw $e;
        }
        return ['id' => $id, 'url' => self::url($token), 'emailed' => $send && $this->invite($c, $this->get($id), $token)];
    }

    public static function modesOf(array $t): array { return array_slice(EmployeeNdaTemplates::MODES, 0, (int)array_search($t['mode'], EmployeeNdaTemplates::MODES, true) + 1); }

    public function count(?array $c): int
    {
        return $c === null ? 0 : (int)$this->db->fetchOne('SELECT COUNT(*) n FROM employee_ndas WHERE COALESCE(employee_user_id, 0) <> :u', [':u' => $c['uid']])['n'];
    }

    private function openKey(string $email, array $t): string
    {
        return hash_hmac('sha256', $email . "\n" . $t['name'], 'employee-nda' . Config::getInstance()->get('encryption.key'));
    }

    /** A new link; the old one stops working at once. Also after signing, for the person's own copy. */
    public function resend(?array $c, int $id, bool $send): array
    {
        $r = $this->mine($c, $id);
        $token = bin2hex(random_bytes(32));
        $st = $this->db->query("UPDATE employee_ndas SET token_hash = :h, expires_at = :e, verified_at = NULL, otp_hash = NULL, failed_total = 0, sent_at = :n, sends = sends + 1
                                 WHERE id = :i AND state IN ('invited', 'preview', 'held', 'signed') AND sends < :max AND sent_at <= :gap",
                               [':h' => hash('sha256', $token), ':e' => self::now(self::DAYS * 86400), ':i' => $id, ':n' => self::now(), ':max' => self::MAX_SENDS, ':gap' => self::now(-self::SEND_GAP)]);
        if ($st->rowCount() !== 1) throw new RuntimeException(in_array($r['state'], [...self::OPEN, 'signed'], true) ? 'contracts.nda_err_resend' : 'contracts.nda_err_state');
        $this->log($id, $c, 'link', []);
        return ['id' => $id, 'url' => self::url($token), 'emailed' => $send && $this->invite($c, $this->get($id), $token)];
    }

    public function cancel(?array $c, int $id): void
    {
        $r = $this->mine($c, $id);
        $this->move($r, self::OPEN, 'cancelled', ['closed_at' => self::now(), 'hold' => '', 'open_key' => null], $c, 'cancelled');
    }

    /** Another published text for this person: they read and confirm everything again. */
    public function assign(?array $c, int $id, int $templateId): void
    {
        $r = $this->mine($c, $id); $t = $this->tpl->get($templateId);
        if (!$t || $t['status'] !== 'published') throw new InvalidArgumentException('contracts.nda_err_template');
        if (in_array($r['hold'], ['question', 'change'], true)) throw new RuntimeException('employee-nda.err_waiting');
        $this->move($r, self::OPEN, 'invited', ['template_id' => $templateId, 'mode' => self::least($r['mode'], $t), 'open_key' => $this->openKey($r['email'], $t), 'hold' => ''] + $this->noText($r), $c, 'template',
                    ['template' => $t['name'], 'revision' => (int)$t['revision']]);
    }

    private static function least(string $mode, array $t): string { return in_array($mode, self::modesOf($t), true) ? $mode : (string)$t['mode']; }

    private function noText(array $r): array
    {
        return ['generation' => (int)$r['generation'] + 1, 'preview' => null, 'preview_digest' => null, 'preview_pdf' => null, 'custom' => 0];
    }

    /** HR read details that looked unusual and confirms them. */
    public function confirmDetails(?array $c, int $id, int $generation): void
    {
        $r = $this->mine($c, $id);
        if ($r['hold'] !== 'details' || $generation !== (int)$r['generation']) throw new RuntimeException('contracts.nda_err_state');
        $this->makePreview($r, $r['fields'], $r['work_state'], $this->tpl->get((int)$r['template_id']), $c, 'details_confirmed');
        $this->tellEmployee($r, 'Your agreement is ready to read');
    }

    /** What the employee changed: detail => [what we had, what they entered]. */
    public static function changed(array $r): array
    {
        $out = [];
        if ($r['fields']) foreach (['employee_name', 'job_title', 'department', 'work_state'] as $k) {
            $was = (string)($r['given'][$k] ?? ''); $is = (string)($r['fields'][$k] ?? '');
            if ($was !== $is) $out[$k] = [$was, $is];
        }
        return $out;
    }

    // ------------------------------------------------------------------ the employee

    public static function url(string $token): string { return baseUrl('employee-nda.php?t=' . rawurlencode($token)); }

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return $this->row($this->db->fetchOne("SELECT * FROM employee_ndas WHERE token_hash = :h", [':h' => hash('sha256', $token)]) ?: null);
    }

    /** open | signed | expired | paused (text withdrawn) | declined | cancelled | locked | invalid */
    public function state(array $r): string
    {
        if (!EmployeeNdaAccess::enabled()) return 'invalid';
        if (in_array($r['state'], ['declined', 'cancelled'], true)) return $r['state'];
        if ((int)$r['failed_total'] >= self::LOCK_AFTER) return 'locked';
        if (strtotime($r['expires_at'] . ' UTC') <= time()) return 'expired';
        if ($r['state'] === 'signed') return 'signed';
        $t = $this->tpl->get((int)$r['template_id']);
        return $t && in_array($t['status'], ['published', 'retired'], true) && $t['published_by'] ? 'open' : 'paused';
    }

    public function isVerified(array $r): bool
    {
        $s = $_SESSION[self::SESSION_KEY][(int)$r['id']] ?? null;
        return $r['verified_at'] !== null && is_array($s) && hash_equals((string)$r['token_hash'], (string)($s['h'] ?? '')) && (int)($s['t'] ?? 0) > time() - self::VERIFIED_TTL;
    }

    /** This browser proved who it is, by the emailed code or by single sign-on. */
    public function markVerified(array $r, string $by): void
    {
        // A session fixed before is worthless.
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) Session::getInstance()->regenerateId();
        $_SESSION[self::SESSION_KEY][(int)$r['id']] = ['h' => (string)$r['token_hash'], 't' => time()];
        $this->db->query("UPDATE employee_ndas SET verified_at = :n, verified_by = :b WHERE id = :i AND token_hash = :h", [':n' => self::now(), ':b' => $by, ':i' => (int)$r['id'], ':h' => $r['token_hash']]);
        $this->log((int)$r['id'], null, 'verified', ['by' => $by]);
    }

    private function live(array $r): void { if (!in_array($this->state($r), ['open', 'signed'], true)) throw new RuntimeException('contract-portal.err_closed'); }

    /** For everything that changes the NDA: an open one, in a browser that proved who it is. */
    private function working(array $r): void
    {
        if ($this->state($r) !== 'open') throw new RuntimeException('contract-portal.err_closed');
        if (!$this->isVerified($r)) throw new RuntimeException('contract-portal.err_verify');
    }

    /** 'sent' | 'wait' | 'limit' | 'failed' */
    public function sendCode(array $r): string
    {
        $this->live($r);
        $claim = $this->otpClaimSend('employee_ndas', (int)$r['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('employee_ndas', (int)$r['id'], self::otpHash($r, $code));
        return $this->mail('contract_portal_code', ['recipient_name' => $r['given']['employee_name'], 'contract_title' => 'your agreement', 'company_name' => (string)getAppConfig('company_name', ''),
            'code' => $code, 'minutes' => (string)intdiv(self::OTP_TTL, 60)], $r['email']) ? 'sent' : 'failed';
    }

    private static function otpHash(array $r, string $code): string { return hash('sha256', 'employee-nda:' . $r['id'] . ':' . $r['token_hash'] . ':' . $code); }

    /** 'ok' | 'wrong' | 'expired' | 'locked' */
    public function verifyCode(array $r, string $code): string
    {
        $this->live($r);
        [$res, $failed] = $this->otpCheck('employee_ndas', (int)$r['id'], 'failed_total < ' . self::LOCK_AFTER, fn($c) => self::otpHash($r, $c), (string)preg_replace('/\s+/', '', $code));
        if ($res === 'ok') $this->markVerified($r, 'code');
        return $res === 'wrong' && $failed >= self::LOCK_AFTER ? 'locked' : $res;
    }

    /** For a verified visitor: what to show. */
    public function view(array $r): array
    {
        $this->working($r);
        $t = $this->tpl->get((int)$r['template_id']);
        return ['employer' => $t['employer'], 'email' => $r['email'], 'fields' => $r['fields'] ?: ($r['given']['sso'] ?? []) + $r['given'], 'state' => $r['work_state'] ?: (string)($r['given']['sso']['work_state'] ?? ''), 'hold' => $r['state'] === 'held' ? $r['hold'] : '',
                'generation' => (int)$r['generation'], 'digest' => (string)$r['preview_digest'], 'ready' => $r['preview'] !== null, 'custom' => (bool)$r['custom'], 'mode' => $r['mode']];
    }

    /**
     * Details from single sign-on, offered in the form until they confirmed their own. Kept beside what HR entered, never
     * instead of it: HR still sees every difference, and unusual ones still wait for a person.
     */
    public function prefill(array $r, array $d): void
    {
        $d = array_filter(array_intersect_key($d, ['employee_name' => 1, 'job_title' => 1, 'department' => 1, 'work_state' => 1]), fn($v) => is_string($v) && $v !== '');
        if (!$d || $r['fields'] || $r['state'] !== 'invited') return;
        $this->db->query("UPDATE employee_ndas SET given = :g WHERE id = :i AND fields IS NULL AND state = 'invited'", [':g' => $this->json(['sso' => $d] + $r['given']), ':i' => (int)$r['id']]);
    }

    /** Their details and state. A new document each time; what they read before no longer counts. */
    public function saveDetails(array $r, array $in): string
    {
        $this->working($r);
        if ($r['custom'] || in_array($r['hold'], ['question', 'change'], true)) throw new RuntimeException('employee-nda.err_waiting');
        if ((int)$r['generation'] >= self::MAX_CHANGES) throw new RuntimeException('contract-portal.err_slow_down');
        $f = []; $odd = false;
        foreach (self::DETAILS as $k => [, $must]) {
            $v = is_string($in[$k] ?? null) ? trim($in[$k]) : '';
            $f[$k] = $v === '' && !$must ? '' : self::detail($k, $v);
            // Something that reads like a sentence goes into no agreement before a person saw it.
            $odd = $odd || ($f[$k] !== '' && $f[$k] !== ($r['given'][$k] ?? '') && !NdaTemplates::plain('street', $f[$k]));
        }
        $state = is_string($in['work_state'] ?? null) && isset(EmployeeNdaTemplates::STATES[$in['work_state']]) ? $in['work_state'] : '';
        if ($state === '') throw new InvalidArgumentException('employee-nda.err_state');
        $f['work_state'] = $state;
        $t = $this->tpl->get((int)$r['template_id']);
        if (!EmployeeNdaTemplates::covers($t, $state)) {
            $fit = array_values(array_filter($this->tpl->published(), fn($x) => $x['employer'] === $t['employer'] && in_array($state, $x['states'], true)));
            if (count($fit) !== 1) {
                $this->move($r, self::OPEN, 'held', ['hold' => 'state', 'work_state' => $state, 'fields' => $this->json($f)] + $this->noText($r), null, 'held', ['why' => 'state', 'state' => $state]);
                $this->tellLegal('An employee works in a state that no published text covers.', $r);
                return 'held';
            }
            $t = $fit[0];
        }
        if ($odd) {
            $this->move($r, self::OPEN, 'held', ['hold' => 'details', 'work_state' => $state, 'fields' => $this->json($f), 'template_id' => (int)$t['id'], 'open_key' => $this->openKey($r['email'], $t), 'mode' => self::least($r['mode'], $t)] + $this->noText($r), null, 'held', ['why' => 'details']);
            $this->tellHr($r, 'Please check the details an employee entered.');
            return 'held';
        }
        $this->makePreview($r, $f, $state, $t, null, 'details');
        return 'preview';
    }

    private function makePreview(array $r, array $f, string $state, array $t, ?array $c, string $event): void
    {
        if (!EmployeeNdaTemplates::covers($t, $state)) throw new RuntimeException('employee-nda.err_state');
        $v = ['employer' => $t['employer'], 'work_state' => EmployeeNdaTemplates::STATES[$state], 'effective_date' => date('F j, Y')];
        foreach (array_keys(self::DETAILS) as $k) $v[$k] = ($f[$k] ?? '') !== '' ? $f[$k] : self::NONE;
        $doc = ContractDocx::fillFields($this->tpl->document((int)$t['id']), $v);
        $this->move($r, self::OPEN, 'preview', ['hold' => '', 'template_id' => (int)$t['id'], 'open_key' => $this->openKey($r['email'], $t), 'mode' => self::least($r['mode'], $t), 'work_state' => $state, 'fields' => $this->json($f + ['effective_date' => $v['effective_date']]),
            'preview' => $this->enc()->encryptRaw($doc), 'preview_digest' => ContractDocx::contentDigest($doc)] + $this->noText($r), $c, $event,
            ['template' => $t['name'], 'revision' => (int)$t['revision'], 'state' => $state, 'changed' => array_keys(self::changed(['fields' => $f] + $r))]);
    }

    /** The Word file as they would sign it, checked against its fingerprint. */
    private function text(array $r): string
    {
        $b = $r['preview'] !== null ? $this->enc()->decryptRaw($r['preview']) : null;
        if (!is_string($b) || !hash_equals((string)$r['preview_digest'], ContractDocx::contentDigest($b))) throw new RuntimeException('contracts.err_integrity');
        return $b;
    }

    /** The document as paragraphs, to read on the page. */
    public function paragraphs(array $r): array
    {
        $this->working($r);
        return self::read($this->text($r));
    }

    private static function read(string $docx): array
    {
        $f = tempnam(sys_get_temp_dir(), 'enda_');
        try {
            file_put_contents($f, $docx);
            return array_values(array_filter(ContractDocx::analyze($f)['accepted'], fn($p) => trim($p) !== ''));
        } finally {
            @unlink($f);
        }
    }

    public function decline(array $r, string $reason): void
    {
        $this->working($r);
        $reason = self::clean($reason, 1000);
        $this->move($r, self::OPEN, 'declined', ['closed_at' => self::now(), 'closed_reason' => $reason !== '' ? $this->enc()->encrypt($reason) : null, 'hold' => '', 'open_key' => null], null, 'declined');
        // A person decides what follows: nothing else in the product hears of it.
        $this->tellHr($r, 'An employee declined the agreement.');
    }

    public function closedReason(?array $c, int $id): string
    {
        $r = $this->mine($c, $id);
        return $r['closed_reason'] !== null ? (string)$this->enc()->decrypt((string)$r['closed_reason']) : '';
    }

    // ------------------------------------------------------------------ inside

    /** One step, only from a state in $from and the generation and link we read, with its line in the log. */
    private function move(array $r, array $from, string $to, array $set, ?array $c, string $event, array $detail = [], string $and = ''): void
    {
        $p = [':st' => $to, ':id' => (int)$r['id'], ':g' => (int)$r['generation'], ':h' => (string)$r['token_hash'], ':ho' => (string)$r['hold']]; $s = [];
        foreach ($set as $k => $v) { $s[] = "`$k` = :s_$k"; $p[":s_$k"] = $v; }
        $this->together(function () use ($r, $from, $c, $event, $detail, $and, $s, $p) {
            $st = $this->db->query("UPDATE employee_ndas SET state = :st, " . implode(', ', $s) . " WHERE id = :id AND generation = :g AND token_hash = :h AND hold = :ho AND state IN ('" . implode("','", $from) . "')" . $and, $p);
            if ($st->rowCount() !== 1) throw new RuntimeException('nda.err_stale');
            $this->log((int)$r['id'], $c, $event, $detail);
        });
    }

    /** All of it or nothing. Inside a running transaction it joins that one. */
    private function together(callable $do): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $do();
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own) $this->db->rollback();
            if (str_contains($e->getMessage(), 'uq_enda_open')) throw new RuntimeException('employee-nda.err_open');
            throw $e;
        }
    }

    /** The NDA as it is this moment, locked until the transaction ends. $r: what the caller saw. */
    private function locked(array $r): array
    {
        $now = $this->row($this->db->fetchOne("SELECT * FROM employee_ndas WHERE id = :i AND token_hash = :h FOR UPDATE", [':i' => (int)$r['id'], ':h' => (string)$r['token_hash']]) ?: null);
        if (!$now || !in_array($now['state'], self::OPEN, true) || (int)$now['generation'] !== (int)$r['generation']) throw new RuntimeException('nda.err_stale');
        return $now;
    }

    private static function chain(string $prev, int $id, ?int $uid, string $event, string $json, string $at): string { return hash('sha256', implode("\n", [$prev, $id, (string)($uid ?? ''), $event, $json, $at])); }

    /** Every step, chained. $c null: the employee. No text of a message or a reason goes in here. */
    private function log(int $id, ?array $c, string $event, array $detail): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM employee_ndas WHERE id = :i FOR UPDATE", [':i' => $id]);
            $prev = (string)($this->db->fetchOne("SELECT hash FROM employee_nda_events WHERE nda_id = :i ORDER BY id DESC LIMIT 1", [':i' => $id])['hash'] ?? str_repeat('0', 64));
            $json = (string)json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); $at = self::now(); $uid = $c['uid'] ?? null;
            $this->db->insert('employee_nda_events', ['nda_id' => $id, 'user_id' => $uid, 'actor' => mb_substr((string)($c['name'] ?? 'employee'), 0, 255), 'event' => $event, 'detail' => $json,
                'ip_address' => mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), 'created_at' => $at, 'prev_hash' => $prev, 'hash' => self::chain($prev, $id, $uid, $event, $json, $at)]);
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own) $this->db->rollback();
            throw $e;
        }
    }

    /** ['events' => rows, 'ok' => is the chain unbroken]. */
    public function history(?array $c, int $id): array
    {
        $this->open($c, $id);
        return $this->events($id);
    }

    private function events(int $id): array
    {
        $rows = $this->db->fetchAll("SELECT * FROM employee_nda_events WHERE nda_id = :i ORDER BY id", [':i' => $id]); $prev = str_repeat('0', 64); $ok = (bool)$rows;
        foreach ($rows as $e) {
            $h = self::chain($prev, $id, $e['user_id'] !== null ? (int)$e['user_id'] : null, (string)$e['event'], (string)$e['detail'], (string)$e['created_at']);
            $ok = $ok && hash_equals($prev, (string)$e['prev_hash']) && hash_equals($h, (string)$e['hash']);
            $prev = $h;
        }
        return ['events' => $rows, 'ok' => $ok];
    }

    private function json(array $a): string { return $this->enc()->encrypt((string)json_encode($a, JSON_UNESCAPED_UNICODE)); }

    private static function detail(string $k, string $v): string { return NdaTemplates::text($v, self::DETAILS[$k][0]); }

    /** A detail from an account or single sign-on: unusable text counts as not sent, the employee types it. */
    public static function known(string $k, $v): string
    {
        try { return is_string($v) && trim($v) !== '' ? self::detail($k, $v) : ''; } catch (InvalidArgumentException $e) { return ''; }
    }

    private static function clean(string $s, int $max): string
    {
        return mb_substr(trim((string)preg_replace('/[^\P{C}\n\t]+/u', '', str_replace("\r\n", "\n", mb_scrub($s, 'UTF-8')))), 0, $max);
    }

    private function invite(array $c, array $r, string $token): bool
    {
        $t = $this->tpl->get((int)$r['template_id']);
        return $this->mail('employee_nda_person', ['recipient_name' => $r['given']['employee_name'], 'activity' => $r['state'] === 'signed' ? 'Your signed agreement' : 'An agreement for you to read', 'employer' => $t['employer'],
            'text' => $r['state'] === 'signed' ? 'You can download your copy with the link below.' : 'Please read it. You can ask questions before you sign, and you may show it to an attorney.',
            'expires_at' => ContractService::localTime($r['expires_at']), 'portal_url' => self::url($token)], $r['email']);
    }

    /** News for the employee. Only the hash of the link is stored, so the email points to the invitation. */
    private function tellEmployee(array $r, string $what): bool
    {
        return $this->mail('employee_nda_person', ['recipient_name' => $r['name'], 'activity' => $what, 'employer' => $this->tpl->get((int)$r['template_id'])['employer'],
            'text' => 'Open the link in your invitation to continue.', 'expires_at' => '', 'portal_url' => ''], $r['email']);
    }

    /** The person who sent it, or everyone in HR when that person no longer has the role. Names no employee. */
    private function tellHr(array $r, string $what): void
    {
        $all = EmployeeNdaAccess::people($this->db, EmployeeNdaAccess::HR);
        $one = array_filter([...$all, ...EmployeeNdaAccess::people($this->db, EmployeeNdaAccess::LEGAL)], fn($p) => (int)$p['id'] === (int)$r['hr_user_id']);
        foreach (array_slice($one ?: $all, 0, $one ? 1 : 50) as $p) $this->tell($p, $r, $what);
    }

    private function tellLegal(string $what, array $r): void
    {
        foreach (EmployeeNdaAccess::people($this->db, EmployeeNdaAccess::LEGAL) as $p) $this->tell($p, $r, $what);
    }

    private function tell(array $person, array $r, string $what): void
    {
        if ((int)$person['id'] === (int)($r['employee_user_id'] ?? 0) || !filter_var($person['email'], FILTER_VALIDATE_EMAIL)) return;
        $this->mail('employee_nda_notice', ['recipient_name' => $person['full_name'], 'activity' => $what, 'text' => '', 'contract_url' => baseUrl('employee-ndas.php?id=' . (int)$r['id'])], $person['email']);
    }

    protected function mail(string $key, array $plain, string $to): bool
    {
        try { return !empty((new EmailService($this->db, new Encryption()))->sendContractEmail($key, $plain, $to)['success']); }
        catch (Throwable $e) { error_log("Employee NDA email ($key): " . $e->getMessage()); return false; }
    }
}
