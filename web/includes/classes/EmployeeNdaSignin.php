<?php
/**
 * EmployeeNdaSignin - an employee proves who they are for one NDA with the company's single sign-on.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * It gives no FairTPRM account, no session and no role. The identity provider's answer comes back to saml/acs.php without
 * our session cookie (SameSite=Strict), so it is kept here under a random one-time id for a few minutes, and only the
 * browser that began the sign-in for this NDA can use it. Every detail the provider sends is optional.
 */
class EmployeeNdaSignin
{
    /** RelayState of these sign-ins. */
    const RELAY = '/employee-nda-return';
    const SESSION_KEY = 'employee_nda_signin';
    const BEGIN_TTL = 900;
    const RESULT_TTL = 300;
    /** Names providers commonly use for the state someone works in. */
    private const STATE_NAMES = ['state', 'st', 'workState', 'work_state', 'region', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/stateorprovince', 'urn:oid:2.5.4.8'];

    /** Offered only when single sign-on is complete; any problem with it just leaves the emailed code. */
    public static function offered(): bool
    {
        try { return EmployeeNdaAccess::enabled() && (new SAMLHandler())->isEnabled(); } catch (Throwable $e) { return false; }
    }

    /** The address to send the browser to. */
    public static function begin(Database $db, EmployeeNdas $ndas, array $r, string $token): string
    {
        if (!in_array($ndas->state($r), ['open', 'signed'], true) || !self::offered()) throw new RuntimeException('contract-portal.err_closed');
        $db->query("DELETE FROM employee_nda_signins WHERE expires_at < :n LIMIT 200", [':n' => gmdate('Y-m-d H:i:s', time() - 3600)]);
        $n = (int)$db->fetchOne("SELECT COUNT(*) n FROM employee_nda_signins WHERE nda_id = :i", [':i' => (int)$r['id']])['n'];
        if ($n >= 20) throw new RuntimeException('contract-portal.err_slow_down');
        $s = Session::getInstance();
        $was = $s->get('saml_request_id');
        $url = (new SAMLHandler())->getLoginUrl(self::RELAY);
        $req = (string)$s->get('saml_request_id');
        // An ordinary sign-in begun in another tab is not disturbed.
        if ($was) $s->set('saml_request_id', $was); else $s->remove('saml_request_id');
        $db->insert('employee_nda_signins', ['nda_id' => (int)$r['id'], 'request_hash' => hash('sha256', $req), 'created_at' => gmdate('Y-m-d H:i:s'), 'expires_at' => gmdate('Y-m-d H:i:s', time() + self::BEGIN_TTL)]);
        $_SESSION[self::SESSION_KEY] = ['id' => (int)$r['id'], 'token' => $token, 'req' => hash('sha256', $req), 't' => time()];
        return $url;
    }

    /** Is this answer one of ours? Decided by the request it answers; the RelayState alone also keeps it out of the normal sign-in. */
    public static function concerns(Database $db, string $relay, string $inResponseTo): bool
    {
        if ($relay === self::RELAY) return true;
        if ($inResponseTo === '') return false;
        try {
            return (bool)$db->fetchOne("SELECT id FROM employee_nda_signins WHERE request_hash = :h", [':h' => hash('sha256', $inResponseTo)]);
        } catch (Throwable $e) {
            // An upgrade whose SQL update is not applied yet: there can be no such sign-in.
            return false;
        }
    }

    /** From saml/acs.php, after the answer was validated. Returns the path to send the browser to. */
    public static function receive(Database $db, string $inResponseTo, string $email, array $mapped, array $attributes): string
    {
        $row = $inResponseTo !== '' ? $db->fetchOne("SELECT s.id, s.nda_id, n.email FROM employee_nda_signins s JOIN employee_ndas n ON n.id = s.nda_id WHERE s.request_hash = :h AND s.result_hash IS NULL AND s.expires_at > :n",
                                                      [':h' => hash('sha256', $inResponseTo), ':n' => gmdate('Y-m-d H:i:s')]) : null;
        if (!$row || !EmployeeNdaAccess::enabled()) return '/employee-nda.php?s=none';
        $ok = $email !== '' && hash_equals(strtolower(trim((string)(new Encryption())->decrypt((string)$row['email']))), $email);
        $d = [];
        if ($ok) {
            $d = ['employee_name' => EmployeeNdas::known('employee_name', $mapped['full_name'] ?? ''), 'job_title' => EmployeeNdas::known('job_title', $mapped['job_title'] ?? ''), 'department' => EmployeeNdas::known('department', $mapped['department'] ?? ''), 'work_state' => ''];
            foreach ([$mapped['state'] ?? null, ...array_map(fn($k) => $attributes[$k] ?? null, self::STATE_NAMES)] as $v) {
                $v = is_array($v) ? ($v[0] ?? null) : $v;
                if (is_string($v) && ($d['work_state'] = EmployeeNdaTemplates::state($v)) !== '') break;
            }
        }
        $once = bin2hex(random_bytes(32));
        $st = $db->query("UPDATE employee_nda_signins SET result_hash = :r, result = :o, details = :d, expires_at = :e WHERE id = :i AND result_hash IS NULL",
                         [':r' => hash('sha256', $once), ':o' => $ok ? 'ok' : 'mismatch', ':d' => $ok ? (new Encryption())->encrypt((string)json_encode(array_filter($d, 'strlen'), JSON_UNESCAPED_UNICODE)) : null,
                          ':e' => gmdate('Y-m-d H:i:s', time() + self::RESULT_TTL), ':i' => (int)$row['id']]);
        if (!$ok) Auth::recordEvent(null, 'employee_nda_signin_refused', 'employee_ndas', (int)$row['nda_id'], ['new' => ['reason' => 'another person signed in']]);
        return '/employee-nda.php?s=' . ($st->rowCount() === 1 ? $once : 'none');
    }

    /** Back on our page: ['token' => link to go on with, 'flash' => message]. Works once, and only in the browser that began. */
    public static function finish(Database $db, EmployeeNdas $ndas, string $once): array
    {
        $s = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);
        if (!is_array($s) || (int)$s['t'] < time() - self::BEGIN_TTL - self::RESULT_TTL) return ['token' => '', 'flash' => null];
        $no = ['token' => (string)$s['token'], 'flash' => ['err', 'employee-nda.sso_failed']];
        if (!preg_match('/^[a-f0-9]{64}$/', $once)) return $no;
        $p = [':r' => hash('sha256', $once), ':q' => (string)$s['req'], ':i' => (int)$s['id'], ':n' => gmdate('Y-m-d H:i:s')];
        $st = $db->query("UPDATE employee_nda_signins SET used_at = :n WHERE result_hash = :r AND request_hash = :q AND nda_id = :i AND used_at IS NULL AND expires_at > :n2", $p + [':n2' => $p[':n']]);
        if ($st->rowCount() !== 1) return $no;
        $row = $db->fetchOne("SELECT result, details FROM employee_nda_signins WHERE result_hash = :r", [':r' => $p[':r']]);
        $r = $ndas->findByToken((string)$s['token']);
        if ($row['result'] !== 'ok') return ['token' => (string)$s['token'], 'flash' => ['err', 'employee-nda.sso_other']];
        if (!$r || (int)$r['id'] !== (int)$s['id'] || !in_array($ndas->state($r), ['open', 'signed'], true)) return $no;
        $ndas->prefill($r, (array)json_decode((string)(new Encryption())->decrypt((string)$row['details']), true));
        $db->query("UPDATE employee_nda_signins SET details = NULL WHERE result_hash = :r", [':r' => $p[':r']]);
        $ndas->markVerified($r, 'sso');
        return ['token' => (string)$s['token'], 'flash' => ['ok', 'contract-portal.verified']];
    }
}
