<?php
/**
 * ContractPolicy - who may do what with a contract (CLM), decided in one place.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Two layers:
 *
 * 1. Duties by role, chosen with a preset (CLM Settings > Access policy):
 *      small_team  admins, Cyber TPRM and Legal manage contracts; Procurement works on intake and drafting and
 *                  reads the rest. This is how the module has always behaved.
 *      enterprise  only Legal manages. Cyber TPRM reviews (reads and comments). Procurement as above. Auditors
 *                  read. An administrator account has no contract access of its own. A version is locked for
 *                  signature only with an approved approval package.
 *
 * 2. Restricted contracts, in either preset. A restricted contract is open only to its legal owner and to the
 *    people on its access list (contract_access_grants). That holds for every way of reaching it: the pages, file
 *    downloads, lists, counts, the dashboard, linked agreements, emails and the API. Nobody has a standing
 *    override. A user who manages contracts, or an administrator, can take exceptional access: a reason, a few
 *    hours, an email to the owner, and a review afterwards by a second person.
 *
 * Web requests carry the signed-in user as the "actor" (set by ContractService::ctx()). Scheduled jobs and the
 * external signing and portal pages have no actor and see every contract. An API token acts with its user's
 * roles and never sees a restricted contract.
 */
class ContractPolicy
{
    const PRESETS = ['small_team', 'enterprise'];
    /** Revision of the rules in this file. Recorded with decisions, with the preset and its change counter. */
    const RULES = '2026-12-21.3';
    const REASON_MIN = 20;
    // Temporary read access (ContractAccessService::delegateRead) runs to a day at most this far ahead.
    const READ_MAX_DAYS = 30;
    const HOURS_MIN = 1;
    const HOURS_MAX = 24;
    const HOURS_DEFAULT = 4;

    /** The signed-in user for this request (ContractService::ctx()); with 'api' => true for an API token; null = system. */
    private static ?array $actor = null;
    private static int $seq = 0;

    // ------------------------------------------------------------------
    // The preset and its revision
    // ------------------------------------------------------------------

    public static function preset(): string
    {
        $p = (string)getAppConfig('clm_policy_preset', 'small_team');
        return in_array($p, self::PRESETS, true) ? $p : 'small_team';
    }

    /** What an audit entry quotes: preset, rule revision and how often the preset was changed. */
    public static function revision(): string
    {
        return self::preset() . '/' . self::RULES . '/' . (int)getAppConfig('clm_policy_change_no', '0');
    }

    public static function exceptionalHours(): int
    {
        $h = (int)getAppConfig('clm_exceptional_hours', (string)self::HOURS_DEFAULT);
        return max(self::HOURS_MIN, min(self::HOURS_MAX, $h ?: self::HOURS_DEFAULT));
    }

    // ------------------------------------------------------------------
    // Duties by role
    // ------------------------------------------------------------------

    /**
     * What the user's roles allow under a preset, before any one contract is looked at.
     *   view    open contracts          manage  the legal side: edit, any status, send for signature, settings
     *   review  read and comment        intake  procurement: create, edit in intake and drafting
     */
    public static function roleCan(array $c, string $cap, ?string $preset = null): bool
    {
        $legal = !empty($c['legal']); $cyber = !empty($c['cyber']); $admin = !empty($c['admin']);
        $proc = !empty($c['procurement']); $aud = !empty($c['auditor']);
        if (($preset ?? self::preset()) === 'enterprise') {
            switch ($cap) {
                case 'manage': return $legal;
                case 'review': return $legal || $cyber;
                case 'intake': return $legal || $proc;
                case 'view':   return $legal || $cyber || $proc || $aud;
            }
            return false;
        }
        // Small team: administrators and Legal manage contracts; Cyber TPRM reads and comments, as in enterprise.
        switch ($cap) {
            case 'manage': return $admin || $legal;
            case 'review': return $admin || $legal || $cyber;
            case 'intake': case 'view': return $admin || $legal || $cyber || $proc;
        }
        return false;
    }

    /** The strongest duty a user holds under a preset: manage, review, intake, view or none. */
    public static function duty(array $c, ?string $preset = null): string
    {
        foreach (['manage', 'review', 'intake', 'view'] as $cap) if (self::roleCan($c, $cap, $preset)) return $cap;
        return 'none';
    }

    /** May take exceptional access: someone who manages contracts, or an administrator. Never the API. */
    public static function mayBreakGlass(array $c): bool
    {
        return empty($c['api']) && !empty($c['uid']) && (self::roleCan($c, 'manage') || !empty($c['admin']));
    }

    /** Enterprise: a version is locked for signature only with an approved approval package. */
    public static function approvalRequired(): bool
    {
        return self::preset() === 'enterprise';
    }

    // ------------------------------------------------------------------
    // The actor of this request
    // ------------------------------------------------------------------

    public static function setActor(?array $c): void
    {
        self::$actor = $c;
    }

    public static function actor(): ?array
    {
        return self::$actor;
    }

    /** Run $fn with no actor (a scheduled job's view), then put the actor back. */
    public static function asSystem(callable $fn)
    {
        $keep = self::$actor;
        self::$actor = null;
        try { return $fn(); } finally { self::$actor = $keep; }
    }

    // ------------------------------------------------------------------
    // One contract
    // ------------------------------------------------------------------

    /** Is this user on the contract's access list right now? $full: not counting temporary read access. */
    public static function onList(Database $db, int $contractId, int $uid, bool $full = false): bool
    {
        if ($uid <= 0) return false;
        return (bool)$db->fetchOne(
            "SELECT id FROM contract_access_grants WHERE contract_id = :c AND user_id = :u AND revoked_at IS NULL
                AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())" . ($full ? " AND kind <> 'read'" : '') . " LIMIT 1", [':c' => $contractId, ':u' => $uid]);
    }

    /**
     * Does $c open this contract only through temporary read access? Then it is read only, whatever the role:
     * the contract page works with readerCtx(). $contract needs id, restricted, legal_owner_id.
     */
    public static function readOnly(Database $db, ?array $c, array $contract): bool
    {
        if ($c === null || !empty($c['api'])) return false;
        $uid = (int)($c['uid'] ?? 0);
        if (self::roleCan($c, 'view') && (empty($contract['restricted']) || ($uid > 0 && (int)($contract['legal_owner_id'] ?? 0) === $uid))) return false;
        if (self::onList($db, (int)$contract['id'], $uid, true)) return false;
        return self::onList($db, (int)$contract['id'], $uid);
    }

    /** The same person without any contract role: may read what they can open, change nothing. */
    public static function readerCtx(array $c): array
    {
        return array_merge($c, ['admin' => false, 'cyber' => false, 'legal' => false, 'procurement' => false, 'auditor' => false,
                                'listed' => true, 'read_only' => true]);
    }

    /** Has the user any live entry on any access list? Lets a user with no CLM role reach the pages. */
    public static function listedAnywhere(Database $db, int $uid): bool
    {
        if ($uid <= 0) return false;
        try {
            return (bool)$db->fetchOne(
                "SELECT id FROM contract_access_grants WHERE user_id = :u AND revoked_at IS NULL
                    AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) LIMIT 1", [':u' => $uid]);
        } catch (Throwable $e) {
            return false; // before the table exists
        }
    }

    /**
     * May $c open this contract at all? null actor = system = yes. $contract needs id, restricted, legal_owner_id.
     * Being on the access list opens a contract even without a CLM role (read only: the role decides the rest).
     */
    public static function sees(Database $db, ?array $c, array $contract): bool
    {
        if ($c === null) return true;
        // An imported contract that is not activated yet: only its importer and administrators (see inactiveSql).
        if (!array_key_exists('inactive', $contract) || !array_key_exists('requested_by', $contract)) {
            $contract += $db->fetchOne("SELECT inactive, requested_by FROM contracts WHERE id = :id", [':id' => (int)($contract['id'] ?? 0)]) ?: [];
        }
        if (!empty($contract['inactive']) && !self::handlesInactive($c, $contract)) return false;
        $restricted = !empty($contract['restricted']);
        // An API token acts with its user's roles and never reaches a restricted contract.
        if (!empty($c['api'])) return !$restricted && self::roleCan($c, 'view');
        $uid = (int)($c['uid'] ?? 0);
        if (self::roleCan($c, 'view')) {
            if (!$restricted) return true;
            if ($uid > 0 && (int)($contract['legal_owner_id'] ?? 0) === $uid) return true;
        }
        return self::onList($db, (int)$contract['id'], $uid);
    }

    /**
     * The same rule as SQL, for lists, counts and reports: [condition, params]. $a is the alias of `contracts`.
     * Always combine it into the WHERE clause before any LIMIT, count or sum.
     */
    public static function scope(?array $c, string $a = 'c', bool $write = false): array
    {
        // $write: contracts this user may change, if their role allows it; temporary read access does not count.
        // Inactive (imported, not activated) contracts are in no list, count or report: see inactiveSql().
        if ($c === null) return ["$a.inactive = 0", []];
        if (!empty($c['api'])) return [self::roleCan($c, 'view') ? "$a.restricted = 0 AND $a.inactive = 0" : '0 = 1', []];
        $uid = (int)($c['uid'] ?? 0);
        $n = ++self::$seq;
        $listed = "EXISTS (SELECT 1 FROM contract_access_grants pg$n WHERE pg$n.contract_id = $a.id AND pg$n.user_id = :pgu$n
                           AND pg$n.revoked_at IS NULL AND (pg$n.expires_at IS NULL OR pg$n.expires_at > UTC_TIMESTAMP())"
                . ($write ? " AND pg$n.kind <> 'read'" : '') . ")";
        if (!self::roleCan($c, 'view')) return ["$a.inactive = 0 AND $listed", [":pgu$n" => $uid]];
        return ["$a.inactive = 0 AND ($a.restricted = 0 OR $a.legal_owner_id = :pou$n OR $listed)", [":pou$n" => $uid, ":pgu$n" => $uid]];
    }

    /**
     * May $c see, activate or delete an inactive contract (imported, not activated)? Its importer while they still
     * manage contracts, and administrators. Never an API token or someone with temporary read access.
     */
    public static function handlesInactive(?array $c, array $contract): bool
    {
        if ($c === null) return true;
        // The read-only view of an inactive contract, made by legal-contract.php once the real user passed this check.
        if (!empty($c['inactive_view']) && empty($c['api'])) return true;
        if (!empty($c['api']) || !empty($c['read_only']) || (int)($c['uid'] ?? 0) <= 0) return false;
        if (!empty($c['admin'])) return true;
        return (int)($contract['requested_by'] ?? 0) === (int)$c['uid'] && self::roleCan($c, 'manage');
    }

    /** The inactive contracts $c handles, as SQL: [condition, params]. $a is the alias of `contracts`. */
    public static function inactiveSql(array $c, string $a = 'c'): array
    {
        if (!empty($c['api']) || !empty($c['read_only']) || (int)($c['uid'] ?? 0) <= 0) return ['0 = 1', []];
        if (!empty($c['admin'])) return ["$a.inactive = 1", []];
        if (!self::roleCan($c, 'manage')) return ['0 = 1', []];
        $n = ++self::$seq;
        return ["$a.inactive = 1 AND $a.requested_by = :inu$n", [":inu$n" => (int)$c['uid']]];
    }

    /** scope() for the actor of this request. */
    public static function actorScope(string $a = 'c'): array
    {
        return self::scope(self::$actor, $a);
    }

    /**
     * A key for caches of portfolio summaries: users who see the same restricted contracts share one. Changes as
     * soon as a contract is restricted or an access list changes, so a cached summary never outlives a revocation.
     */
    public static function scopeKey(Database $db, ?array $c): string
    {
        if ($c === null) return 'system';
        try {
            $any = $db->fetchOne("SELECT COUNT(*) n FROM contracts WHERE restricted = 1");
            if (!(int)($any['n'] ?? 0) && self::roleCan($c, 'view')) return 'all/' . self::revision();
            [$w, $p] = self::scope($c, 'c');
            $ids = array_column($db->fetchAll("SELECT c.id FROM contracts c WHERE c.restricted = 1 AND $w ORDER BY c.id", $p), 'id');
            $role = self::roleCan($c, 'view') ? 'role' : 'listed';
            return $role . '/' . self::revision() . '/' . (int)$any['n'] . '/' . hash('sha256', implode(',', $ids));
        } catch (Throwable $e) {
            return 'user/' . (int)($c['uid'] ?? 0);
        }
    }

    /**
     * One decision, with what an audit entry needs. Actions: view, manage, review, intake.
     * Returns ['allow' => bool, 'rule' => short reason, 'revision' => policy revision].
     */
    public static function decide(Database $db, ?array $c, string $action, ?array $contract = null): array
    {
        $rev = self::revision();
        if ($c === null) return ['allow' => true, 'rule' => 'system', 'revision' => $rev];
        if ($contract !== null && !self::sees($db, $c, $contract)) {
            return ['allow' => false, 'rule' => !empty($contract['restricted']) ? 'restricted: not on the access list' : 'role: no access to contracts', 'revision' => $rev];
        }
        if ($action === 'view') {
            $ok = $contract !== null || self::roleCan($c, 'view');
            return ['allow' => $ok, 'rule' => $ok ? 'view' : 'role: no access to contracts', 'revision' => $rev];
        }
        $ok = self::roleCan($c, $action);
        return ['allow' => $ok, 'rule' => $ok ? "role: $action" : "role: may not $action under the " . self::preset() . ' preset', 'revision' => $rev];
    }

    /** Of these user ids, those who may be told about this contract (email). Unrestricted: everyone given. */
    public static function mayNotify(Database $db, array $contract, array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($contract['restricted']) || !$ids) return $ids;
        $in = implode(',', $ids);
        $ok = array_map('intval', array_column($db->fetchAll(
            "SELECT DISTINCT user_id FROM contract_access_grants WHERE contract_id = :c AND user_id IN ($in) AND revoked_at IS NULL
                AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())", [':c' => (int)$contract['id']]), 'user_id'));
        $owner = (int)($contract['legal_owner_id'] ?? 0);
        if ($owner && in_array($owner, $ids, true)) $ok[] = $owner;
        return array_values(array_unique($ok));
    }

    /** Email addresses of active users, filtered the same way. Addresses that belong to no user are dropped. */
    public static function mayNotifyEmails(Database $db, array $contract, array $emails): array
    {
        $emails = array_values(array_unique(array_filter(array_map('strval', $emails))));
        if (empty($contract['restricted']) || !$emails) return $emails;
        $out = [];
        foreach ($emails as $e) {
            $u = $db->fetchOne("SELECT id FROM users WHERE email = :e AND is_active = 1 LIMIT 1", [':e' => $e]);
            if ($u && self::mayNotify($db, $contract, [(int)$u['id']])) $out[] = $e;
        }
        return $out;
    }
}
