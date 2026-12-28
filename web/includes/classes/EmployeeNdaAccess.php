<?php
/**
 * EmployeeNdaAccess - who may open employee NDAs: people in the HR and Employment Legal roles, and nobody else.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Nobody holds these roles automatically. The administrator flag, the Legal role and every other role open nothing
 * here, and neither does a session that acts as someone else. Whoever is added to one of the roles is reported to
 * Employment Legal. An administrator can open the list read-only in an emergency, with a written reason, for a few
 * hours, and Employment Legal is told at once.
 *
 * Roles are read from the database at every request, never from the session, so a removal works immediately.
 */
class EmployeeNdaAccess
{
    const HR = 'employee_nda_hr';
    const LEGAL = 'employee_nda_legal';
    const ROLES = [self::HR => ['Human Resources (HR)', 'Sends employee NDAs, follows them up and keeps the signed copies (CLM)'],
                   self::LEGAL => ['Employment Legal', 'Writes and publishes employee NDA templates and answers questions about them (CLM)']];
    const EMERGENCY_HOURS = 4;
    /** How many people of Employment Legal the last emergency() could tell. */
    public static int $told = 0;

    public static function enabled(): bool
    {
        return ContractService::enabled() && (string)getAppConfig('clm_employee_nda_enabled', '0') === '1';
    }

    /**
     * The roles exist while the feature is on; switched off they are hidden and give nothing. A group that a customer made
     * under one of these names is never touched and opens nothing (is_system). Switching on tells Employment Legal who is in.
     */
    public static function ensureRoles(Database $db, bool $on): void
    {
        $new = false;
        foreach (self::ROLES as $name => [$label, $desc]) {
            $row = $db->fetchOne("SELECT id, is_active, is_system FROM acl_groups WHERE group_name = :g", [':g' => $name]);
            if (!$row) {
                if ($on) $db->insert('acl_groups', ['group_name' => $name, 'display_name' => $label, 'description' => $desc, 'is_active' => 1, 'is_system' => 1]);
            } elseif (!(int)$row['is_system']) {
                error_log("Employee NDA: the group name $name is used by a custom group; the role is not available");
            } elseif ((int)$row['is_active'] !== ($on ? 1 : 0)) {
                $db->update('acl_groups', ['is_active' => $on ? 1 : 0], 'id = :id', [':id' => (int)$row['id']]);
                $new = $on;
            }
        }
        if ($new && self::enabled()) self::tellMembers($db);
    }

    /** Roles given while the feature was off were reported to nobody: say who can open employee NDAs from now on. */
    private static function tellMembers(Database $db): void
    {
        try {
            $list = '';
            foreach (self::ROLES as $name => [$label]) foreach (self::people($db, $name) as $p) $list .= "\n" . $label . ': ' . $p['full_name'];
            if ($list !== '') static::tellLegal($db, 'Employee NDAs were switched on.', 'These people can open employee NDAs:' . $list . "\nIf someone should not, ask an administrator to remove the role.");
        } catch (Throwable $e) {
            error_log('Employee NDA member notice: ' . $e->getMessage());
        }
    }

    /**
     * What this user may do: ['uid', 'name', 'email', 'hr', 'legal', 'emergency'], or null when that is nothing.
     * $acting: the session belongs to someone else (impersonation).
     */
    public static function of(Database $db, int $uid, bool $acting = false): ?array
    {
        if ($uid <= 0 || $acting || !self::enabled()) return null;
        $u = $db->fetchOne("SELECT id, full_name, username, email FROM users WHERE id = :u AND is_active = 1", [':u' => $uid]);
        if (!$u) return null;
        $has = array_column($db->fetchAll("SELECT g.group_name FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id
                                            WHERE ug.user_id = :u AND g.is_active = 1 AND g.is_system = 1 AND g.group_name IN (:h, :l)", [':u' => $uid, ':h' => self::HR, ':l' => self::LEGAL]), 'group_name');
        $c = ['uid' => $uid, 'name' => (string)($u['full_name'] ?: $u['username']), 'email' => strtolower(trim((string)$u['email'])),
              'hr' => in_array(self::HR, $has, true), 'legal' => in_array(self::LEGAL, $has, true), 'emergency' => false];
        if (!$has) $c['emergency'] = self::emergencyUntil($db, $uid) !== null;
        return $has || $c['emergency'] ? $c : null;
    }

    /** The signed-in user, or null. */
    public static function ctx(): ?array
    {
        $s = Session::getInstance();
        // The stored original is enough: an impersonation past its time limit is still not this person.
        return self::of(Database::getInstance(), (int)$s->get('user_id'), $s->get('impersonation_original') !== null);
    }

    /** May this person see this NDA? Never their own from the inside: they have their own link. */
    public static function sees(?array $c, array $nda): bool
    {
        return $c !== null && ($c['hr'] || $c['legal'] || $c['emergency']) && !self::isOwn($c, $nda);
    }

    /** Send, correct, cancel. */
    public static function maySend(?array $c): bool { return $c !== null && ($c['hr'] || $c['legal']); }

    /** Templates, questions and changes to the wording. */
    public static function mayDecide(?array $c): bool { return $c !== null && $c['legal']; }

    public static function isOwn(array $c, array $nda): bool
    {
        return (int)($nda['employee_user_id'] ?? 0) === $c['uid'] || ($c['email'] !== '' && $c['email'] === strtolower(trim((string)($nda['email'] ?? ''))));
    }

    /** Active people in a role. */
    public static function people(Database $db, string $role): array
    {
        return $db->fetchAll("SELECT DISTINCT u.id, u.full_name, u.email FROM users u JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
                               WHERE u.is_active = 1 AND g.is_active = 1 AND g.is_system = 1 AND g.group_name = :g ORDER BY u.full_name", [':g' => $role]);
    }

    /** Someone was added to a group: when it is one of the two roles, log it and tell Employment Legal. */
    public static function roleGiven(Database $db, int $uid, int $groupId, ?int $by): void
    {
        try {
            $g = $db->fetchOne("SELECT group_name, display_name FROM acl_groups WHERE id = :g AND is_system = 1", [':g' => $groupId]);
            if (!$g || !isset(self::ROLES[$g['group_name']])) return;
            Auth::recordEvent($by, 'employee_nda_role_given', 'user_acl_groups', $uid, ['user_id' => $uid, 'group_name' => $g['group_name']]);
            if (!self::enabled()) return;
            $name = fn(?int $id): string => $id ? (string)($db->fetchOne("SELECT COALESCE(NULLIF(full_name, ''), username) AS n FROM users WHERE id = :i", [':i' => $id])['n'] ?? '') : '';
            static::tellLegal($db, $name($uid) . ' was added to the role ' . $g['display_name'] . '.',
                'Added by: ' . ($name($by) ?: 'single sign-on or user sync') . "\nPeople in this role can open employee NDAs. If this was not intended, ask an administrator to remove the role.");
        } catch (Throwable $e) {
            // The role itself is already given; a failed notice is logged, never fatal.
            error_log('Employee NDA role notice: ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------ emergency access

    /** End of a running emergency access (UTC), or null. Only for people who are still administrators. */
    private static function emergencyUntil(Database $db, int $uid): ?string
    {
        $r = $db->fetchOne("SELECT until_at FROM employee_nda_access WHERE user_id = :u AND until_at > :n AND ended_at IS NULL ORDER BY until_at DESC LIMIT 1",
                           [':u' => $uid, ':n' => gmdate('Y-m-d H:i:s')]);
        return $r && ACL::getInstance()->isAdminAccount($uid) ? (string)$r['until_at'] : null;
    }

    /** Opens the list read-only for a few hours. Returns the end time (UTC). */
    public static function emergency(Database $db, int $uid, bool $acting, string $reason): string
    {
        if (!self::enabled() || $acting || $uid <= 0 || !ACL::getInstance()->isAdminAccount($uid)
            || !$db->fetchOne("SELECT id FROM users WHERE id = :u AND is_active = 1", [':u' => $uid])) throw new RuntimeException('contracts.err_denied');
        $reason = trim((string)preg_replace('/[^\P{C}\n]+/u', ' ', mb_scrub($reason, 'UTF-8')));
        if (mb_strlen($reason) < 20 || mb_strlen($reason) > 1000) throw new InvalidArgumentException('employee-nda.err_reason');
        $until = gmdate('Y-m-d H:i:s', time() + self::EMERGENCY_HOURS * 3600);
        $id = (int)$db->insert('employee_nda_access', ['user_id' => $uid, 'reason' => (new Encryption())->encrypt($reason), 'created_at' => gmdate('Y-m-d H:i:s'), 'until_at' => $until]);
        $u = $db->fetchOne("SELECT COALESCE(NULLIF(full_name, ''), username) AS n FROM users WHERE id = :i", [':i' => $uid]);
        // Email may be off or nobody may hold the role. The access still opens, and the audit log and the page say so.
        self::$told = static::tellLegal($db, $u['n'] . ' opened employee NDAs with emergency access.', 'Ends at ' . $until . " UTC. Reason given:\n" . $reason);
        Auth::recordEvent($uid, 'employee_nda_emergency_access', 'employee_nda_access', $id, ['until' => $until, 'employment_legal_told' => self::$told]);
        return $until;
    }

    /** Employment Legal ends it early. */
    public static function endEmergency(Database $db, ?array $c, int $id): void
    {
        if (!self::mayDecide($c)) throw new RuntimeException('contracts.err_denied');
        $st = $db->query("UPDATE employee_nda_access SET ended_at = :n, ended_by = :u WHERE id = :i AND ended_at IS NULL", [':n' => gmdate('Y-m-d H:i:s'), ':u' => $c['uid'], ':i' => $id]);
        if ($st->rowCount() === 1) Auth::recordEvent($c['uid'], 'employee_nda_emergency_ended', 'employee_nda_access', $id, []);
    }

    /** An email to every person of Employment Legal. It names no employee and carries no document. */
    public static function tellLegal(Database $db, string $what, string $text = '', string $link = 'employee-ndas.php'): int
    {
        $sent = 0;
        foreach (self::people($db, self::LEGAL) as $p) {
            if (!filter_var($p['email'], FILTER_VALIDATE_EMAIL)) continue;
            $sent += static::mail($db, ['recipient_name' => $p['full_name'], 'activity' => $what, 'text' => $text, 'contract_url' => baseUrl($link)], $p['email']) ? 1 : 0;
        }
        return $sent;
    }

    protected static function mail(Database $db, array $plain, string $to): bool
    {
        return !empty((new EmailService($db, new Encryption()))->sendContractEmail('employee_nda_notice', $plain, $to)['success']);
    }
}
