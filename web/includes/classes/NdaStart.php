<?php
/**
 * NdaStart - the reusable link another company can use to ask for an NDA.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One link for everybody, so it gives nothing away: no template, no names, and nothing about earlier requests. A
 * visitor leaves a few details and confirms an emailed code; then the request waits until a person here checks it and
 * sends the normal invitation (NdaRequests). Off until clm_nda_start_enabled is 1 and the legal side made a link.
 * Emails that leave before a person here looked at a request carry nothing the visitor typed. People here are told by
 * a scheduled job (cron/clm-nda-requests.php), so the time an answer takes says nothing about whom it went to.
 */
require_once __DIR__ . '/NdaRequests.php';

class NdaStart
{
    use ContractOtp;

    const OTP_TTL = 600;
    const OTP_TRIES = 5;
    const OTP_GAP = 45;
    const OTP_PER_HOUR = 3;
    const LOCK_AFTER = 10;
    /** A request nobody confirmed ends after this time, so a mailbox gets a few codes and no more. */
    const CONFIRM_TTL = 3600;
    const SESSION_KEY = 'clm_nda_start';
    /** Requests within 24 hours. */
    const PER_ADDRESS = 3;
    const PER_IP = 10;
    const PER_DAY = 300;
    /** Requests that wait for us at one time; one email an hour about all new ones; days a handled one is kept. */
    const MAX_WAITING = 200;
    const NOTICE_GAP = 3300;
    const KEEP_DAYS = 90;

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null) { $this->db = $db ?? Database::getInstance(); }

    private function enc(): Encryption { return $this->enc ??= new Encryption(); }
    private static function now(int $ago = 0): string { return gmdate('Y-m-d H:i:s', time() - $ago); }

    public static function enabled(): bool
    {
        return NdaTemplates::enabled() && (string)getAppConfig('clm_nda_start_enabled', '0') === '1';
    }

    // ------------------------------------------------------------------ the link (legal side)

    private static function mayManage(array $c): bool
    {
        return self::enabled() && NdaRequests::maySend($c) && ContractService::isLegalSide($c);
    }

    /** The link in use, for the legal side only. */
    public function link(array $c): string
    {
        if (!self::mayManage($c)) return '';
        $l = $this->db->fetchOne("SELECT token_enc FROM nda_start_links WHERE closed_at IS NULL ORDER BY id DESC LIMIT 1");
        $t = $l ? $this->enc()->decrypt((string)$l['token_enc']) : null;
        return is_string($t) && $t !== '' ? self::url($t) : '';
    }

    /** A new link; the one before stops at once. */
    public function makeLink(array $c): void
    {
        if (!self::mayManage($c)) throw new RuntimeException('contracts.err_denied');
        $token = bin2hex(random_bytes(32));
        $id = $this->locked(function () use ($c, $token) {
            $this->close($c);
            return (int)$this->db->insert('nda_start_links', ['token_hash' => hash('sha256', $token), 'token_enc' => $this->enc()->encrypt($token), 'created_by' => (int)$c['uid'], 'created_at' => self::now()]);
        });
        Auth::recordEvent((int)$c['uid'], 'nda_start_link_created', 'nda_start_links', $id, []);
    }

    public function closeLink(array $c): void
    {
        if (!self::mayManage($c)) throw new RuntimeException('contracts.err_denied');
        if ($this->close($c)) Auth::recordEvent((int)$c['uid'], 'nda_start_link_closed', 'nda_start_links', null, []);
    }

    private function close(array $c): bool
    {
        return $this->db->query("UPDATE nda_start_links SET closed_at = :n, closed_by = :u WHERE closed_at IS NULL", [':n' => self::now(), ':u' => (int)$c['uid']])->rowCount() > 0;
    }

    public static function url(string $token): string { return baseUrl('nda-start.php?k=' . rawurlencode($token)); }

    // ------------------------------------------------------------------ the visitor

    public function findLink(string $token): ?array
    {
        if (!self::enabled() || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        return $this->db->fetchOne("SELECT * FROM nda_start_links WHERE token_hash = :h AND closed_at IS NULL", [':h' => hash('sha256', $token)]) ?: null;
    }

    /** The request this browser started on this link and has not confirmed yet. */
    public function current(array $link): ?array
    {
        $id = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_int($id)) return null;
        return $this->db->fetchOne("SELECT * FROM nda_start_requests WHERE id = :i AND link_id = :l AND state = 'new' AND failed_total < " . self::LOCK_AFTER . " AND created_at > :d",
                                   [':i' => $id, ':l' => (int)$link['id'], ':d' => self::now(self::CONFIRM_TTL)]) ?: null;
    }

    public function forget(): void { unset($_SESSION[self::SESSION_KEY]); }

    /** Takes the details and sends the code. 'sent' | 'failed' */
    public function begin(array $link, array $in, string $ip): string
    {
        $get = fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $email = self::email($get('email')); $here = self::email($get('our_contact'));
        $row = ['link_id' => (int)$link['id'], 'contact_name' => self::name($get('name')), 'contact_email' => $email, 'email_key' => self::mailbox($email),
                'company' => self::company($get('company')), 'our_contact' => $here, 'ip' => self::network($ip), 'created_at' => self::now()];
        // One at a time, so that requests sent together cannot pass the limits together.
        $id = $this->locked(function () use ($row) {
            $n = $this->db->fetchOne("SELECT COUNT(*) AS total, COALESCE(SUM(email_key = :e), 0) AS mail, COALESCE(SUM(ip = :ip), 0) AS ip FROM nda_start_requests WHERE created_at > :d",
                                     [':e' => $row['email_key'], ':ip' => $row['ip'], ':d' => self::now(86400)]);
            $wait = (int)$this->db->fetchOne("SELECT COUNT(*) AS n FROM nda_start_requests WHERE state = 'waiting'")['n'];
            if ((int)$n['total'] >= self::PER_DAY || (int)$n['mail'] >= self::PER_ADDRESS || (int)$n['ip'] >= self::PER_IP || $wait >= self::MAX_WAITING) throw new RuntimeException('nda.start_err_busy');
            return (int)$this->db->insert('nda_start_requests', $row);
        });
        $_SESSION[self::SESSION_KEY] = $id;
        return $this->sendCode($link, $this->current($link) ?? throw new RuntimeException('contract-portal.err_closed'));
    }

    /** 'sent' | 'wait' | 'limit' | 'failed' */
    public function sendCode(array $link, array $r): string
    {
        $claim = $this->otpClaimSend('nda_start_requests', (int)$r['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('nda_start_requests', (int)$r['id'], self::otpHash($link, $r, $code));
        // Anybody can type any address here: no name, company or text of theirs goes into this email.
        return $this->mail('contract_portal_code', ['recipient_name' => 'there', 'contract_title' => t('nda.start_h'), 'company_name' => (string)getAppConfig('company_name', ''),
                                                    'code' => $code, 'minutes' => (string)intdiv(self::OTP_TTL, 60)], $r['contact_email']) ? 'sent' : 'failed';
    }

    private static function otpHash(array $link, array $r, string $code): string { return hash('sha256', 'nda-start:' . $r['id'] . ':' . $link['token_hash'] . ':' . $code); }

    /** 'ok' | 'wrong' | 'expired' | 'locked'. After 'ok' the request waits for a person here. */
    public function confirm(array $link, array $r, string $code): string
    {
        [$res, $failed] = $this->otpCheck('nda_start_requests', (int)$r['id'], "state = 'new' AND failed_total < " . self::LOCK_AFTER, fn($c) => self::otpHash($link, $r, $c), (string)preg_replace('/\s+/', '', $code));
        if ($res === 'wrong' && $failed >= self::LOCK_AFTER) { $this->forget(); return 'locked'; }
        if ($res !== 'ok') return $res;
        $this->db->query("UPDATE nda_start_requests SET state = 'waiting', sponsor_id = :u WHERE id = :i AND state = 'new'", [':u' => $this->sponsor((string)$r['our_contact']), ':i' => (int)$r['id']]);
        $this->forget();
        return 'ok';
    }

    /** The named person here, when that person may invite companies. Never shown to the visitor. */
    private function sponsor(string $email): ?int
    {
        $rows = $this->db->fetchAll("SELECT id FROM users WHERE email = :e AND is_active = 1 LIMIT 2", [':e' => $email]);
        return count($rows) === 1 && NdaRequests::maySend(ContractAccessService::ctxOf($this->db, (int)$rows[0]['id']) ?? []) ? (int)$rows[0]['id'] : null;
    }

    // ------------------------------------------------------------------ the scheduled job

    /** Tells people here what is new, puts back what got stuck, deletes what is no longer needed. Returns counts. */
    public function housekeeping(): array
    {
        $out = ['told' => 0, 'emails' => 0, 'back' => 0, 'deleted' => 0, 'failed' => 0];
        $out['deleted'] = $this->db->query("DELETE FROM nda_start_requests WHERE (state = 'new' AND created_at < :a) OR (state IN ('invited', 'dismissed') AND handled_at < :b)",
                                           [':a' => self::now(2 * 86400), ':b' => self::now(self::KEEP_DAYS * 86400)])->rowCount();
        // Claimed, but the invitation was never recorded: a person looks again.
        $out['back'] = $this->db->query("UPDATE nda_start_requests SET state = 'waiting', handled_by = NULL, handled_at = NULL WHERE state = 'invited' AND request_id IS NULL AND handled_at < :a", [':a' => self::now(600)])->rowCount();
        if (!self::enabled() || !$this->canMail() || $this->db->fetchOne("SELECT id FROM nda_start_requests WHERE notified_at > :d LIMIT 1", [':d' => self::now(self::NOTICE_GAP)])) return $out;
        $new = $this->db->fetchAll("SELECT id, sponsor_id FROM nda_start_requests WHERE state = 'waiting' AND notified_at IS NULL");
        if (!$new) return $out;
        $to = [];
        foreach ($new as $n) {
            $u = $n['sponsor_id'] !== null && NdaRequests::maySend(ContractAccessService::ctxOf($this->db, (int)$n['sponsor_id']) ?? [])
                ? $this->db->fetchOne("SELECT email FROM users WHERE id = :u AND is_active = 1", [':u' => (int)$n['sponsor_id']]) : null;
            foreach ($u ? [(string)$u['email']] : ($legal ??= (new ContractPortalService($this->db, new ContractService($this->db)))->legalRecipients([])) as $m) $to[$m][] = (int)$n['id'];
            $out['told'] += $this->db->query("UPDATE nda_start_requests SET notified_at = :n WHERE id = :i AND notified_at IS NULL", [':n' => self::now(), ':i' => (int)$n['id']])->rowCount();
        }
        $reached = [];
        foreach ($to as $m => $ids) {
            $count = count($ids);
            $ok = $this->mail('contract_portal_activity', ['contract_title' => 'NDA', 'party' => '', 'who' => $count === 1 ? 'A company' : "$count companies", 'activity' => 'asked for an NDA', 'text' => '',
                                                                           'contract_url' => baseUrl('legal-nda.php#start')], $m);
            $out[$ok ? 'emails' : 'failed']++;
            if ($ok) $reached += array_flip($ids);
        }
        // Nobody was reached (mail is off or down): the next run tries again.
        foreach (array_diff(array_column($new, 'id'), array_keys($reached)) as $id) $this->db->query("UPDATE nda_start_requests SET notified_at = NULL WHERE id = :i", [':i' => (int)$id]);
        return $out;
    }

    // ------------------------------------------------------------------ our side

    /** What waits: the legal side sees all, others only requests that name them. */
    public function waiting(array $c): array
    {
        if (!self::enabled() || !NdaRequests::maySend($c)) return [];
        $all = ContractService::isLegalSide($c);
        // Only the legal side learns that an address is known already: that NDA may be a colleague's.
        return $this->db->fetchAll(
            "SELECT s.id, s.contact_name, s.contact_email, s.company, s.our_contact, s.sponsor_id, s.created_at, u.full_name AS sponsor,
                    " . ($all ? "(SELECT COUNT(*) FROM nda_requests r WHERE r.contact_email = s.contact_email AND r.state NOT IN ('declined', 'cancelled'))" : '0') . " AS earlier
               FROM nda_start_requests s LEFT JOIN users u ON u.id = s.sponsor_id
              WHERE s.state = 'waiting'" . ($all ? '' : ' AND s.sponsor_id = :u') . " ORDER BY s.id LIMIT " . self::MAX_WAITING, $all ? [] : [':u' => (int)$c['uid']]);
    }

    /** A person here checked it: the normal invitation goes out in their name. Returns what NdaRequests::create() gives. */
    public function invite(array $c, int $id, int $templateId, string $purpose): array
    {
        $r = $this->claim($c, $id, 'invited');
        try {
            $q = (new NdaRequests($this->db))->create($c, $templateId, $purpose, (string)$r['contact_name'], (string)$r['contact_email'], true);
        } catch (Throwable $e) {
            $this->db->query("UPDATE nda_start_requests SET state = 'waiting', handled_by = NULL, handled_at = NULL WHERE id = :i AND state = 'invited' AND request_id IS NULL", [':i' => $id]);
            throw $e;
        }
        $this->db->query("UPDATE nda_start_requests SET request_id = :r WHERE id = :i", [':r' => $q['id'], ':i' => $id]);
        return $q;
    }

    /** Nothing is sent to the visitor. */
    public function dismiss(array $c, int $id): void
    {
        $this->claim($c, $id, 'dismissed');
        Auth::recordEvent((int)$c['uid'], 'nda_start_dismissed', 'nda_start_requests', $id, []);
    }

    /** The requests this person saw in the list, never one that came in since. */
    public function dismissAll(array $c, string $ids): void
    {
        if (!self::mayManage($c)) throw new RuntimeException('contracts.err_denied');
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $ids)), fn($i) => $i > 0))), 0, self::MAX_WAITING);
        if (!$ids) return;
        $n = $this->db->query("UPDATE nda_start_requests SET state = 'dismissed', handled_by = ?, handled_at = ? WHERE state = 'waiting' AND id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")", [(int)$c['uid'], self::now(), ...$ids])->rowCount();
        Auth::recordEvent((int)$c['uid'], 'nda_start_dismissed', 'nda_start_requests', null, ['new' => ['count' => $n]]);
    }

    private function claim(array $c, int $id, string $to): array
    {
        $r = $this->db->fetchOne("SELECT * FROM nda_start_requests WHERE id = :i", [':i' => $id]);
        if (!self::enabled() || !NdaRequests::maySend($c) || !$r || $r['state'] === 'new' || (!ContractService::isLegalSide($c) && (int)$r['sponsor_id'] !== (int)$c['uid'])) throw new RuntimeException('contracts.err_denied');
        $st = $this->db->query("UPDATE nda_start_requests SET state = :s, handled_by = :u, handled_at = :n WHERE id = :i AND state = 'waiting'", [':s' => $to, ':u' => (int)$c['uid'], ':n' => self::now(), ':i' => $id]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.nda_err_state');
        return $r;
    }

    // ------------------------------------------------------------------ helpers

    private static function email(string $s): string
    {
        $s = strtolower($s);
        // Plain addresses only: a quoted name can hold any text, and is one mailbox in many spellings.
        if (strlen($s) > 254 || !filter_var($s, FILTER_VALIDATE_EMAIL) || !preg_match("~^[a-z0-9._%+'&-]+@[a-z0-9.-]+\.[a-z0-9-]{2,}$~D", $s)) throw new InvalidArgumentException('nda.start_err_email');
        return $s;
    }

    /** name+anything@ and, at Gmail, n.a.m.e@ reach one mailbox: they share one limit. */
    private static function mailbox(string $email): string
    {
        [$n, $d] = [substr($email, 0, strrpos($email, '@')), substr($email, strrpos($email, '@') + 1)];
        $n = explode('+', $n, 2)[0];
        if (in_array($d, ['gmail.com', 'googlemail.com'], true)) { $n = str_replace('.', '', $n); $d = 'gmail.com'; }
        return "$n@$d";
    }

    /** An IPv6 visitor has a whole /64 of addresses: it counts as one. */
    private static function network(string $ip): string
    {
        $b = @inet_pton($ip);
        if ($b === false) return '';
        if (strlen($b) !== 16) return $ip;
        if (str_starts_with($b, str_repeat("\0", 10) . "\xff\xff")) return (string)inet_ntop(substr($b, 12));
        return inet_ntop(substr($b, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    /** One at a time across all visitors. */
    private function locked(callable $f): mixed
    {
        if ((int)($this->db->fetchOne("SELECT GET_LOCK('clm_nda_start', 5) AS l")['l'] ?? 0) !== 1) throw new RuntimeException('nda.start_err_busy');
        try { return $f(); } finally { $this->db->query("DO RELEASE_LOCK('clm_nda_start')"); }
    }

    private static function name(string $s): string
    {
        try { return NdaRequests::person($s); } catch (InvalidArgumentException $e) { throw new InvalidArgumentException('nda.start_err_name'); }
    }

    private static function company(string $s): string { return NdaTemplates::value('their_company', $s); }

    protected function canMail(): bool { return (new EmailService($this->db, new Encryption()))->isEnabled(); }

    protected function mail(string $key, array $plain, string $to): bool
    {
        try { return !empty((new EmailService($this->db, new Encryption()))->sendContractEmail($key, $plain, $to)['success']); }
        catch (Throwable $e) { error_log("NDA start email ($key): " . $e->getMessage()); return false; }
    }
}
