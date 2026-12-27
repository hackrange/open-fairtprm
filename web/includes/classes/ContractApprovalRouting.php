<?php
/**
 * CLM approval rules: which approvals a contract needs before it can be locked for signature, and in what order.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A rule says: contracts of a type (or any type) worth at least an amount (or any amount) need the approval of
 * one named person, or of any one member of a group, at a step. Steps run in order; approvers in the same step are
 * asked together. With no rules nothing changes: the legal side picks approvers freely, or none.
 *
 * Careful by design:
 * - A contract with no value, or a value in another currency than the rule's, counts as over the threshold: an
 *   empty field must not be a way around an approval.
 * - The approvals are tied to the terms the rules look at (type, value, currency). Change one of them afterwards
 *   and the package no longer counts: it is withdrawn and asked for again.
 * - The rules are checked again when the version is locked for signature and when it is sent for signature, against
 *   the rules as they are then.
 */
class ContractApprovalRouting
{
    const MAX_STEP = 5;
    const MAX_RULES = 50;

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    /** Groups a rule can name: those whose members can open contracts under the current preset. */
    public static function groups(): array
    {
        return ContractPolicy::preset() === 'enterprise' ? ['legal', 'procurement', 'cyber_tprm'] : ContractApprovalService::GROUPS;
    }

    /** All rules, by step, each with the approver's display name. */
    public function rules(bool $activeOnly = false): array
    {
        return $this->db->fetchAll(
            "SELECT r.*, COALESCE(u.full_name, u.username) AS user_name, u.is_active AS user_active, g.display_name AS group_label
               FROM contract_approval_rules r LEFT JOIN users u ON u.id = r.approver_user_id
               LEFT JOIN acl_groups g ON g.group_name = r.approver_group
              WHERE " . ($activeOnly ? 'r.is_active = 1' : '1 = 1') . " ORDER BY r.step_no, r.id LIMIT " . (self::MAX_RULES * 2));
    }

    /** Does the rule apply to a contract with these terms? */
    public static function applies(array $rule, array $contract): bool
    {
        if ((string)($rule['contract_type'] ?? '') !== '' && (string)$rule['contract_type'] !== (string)$contract['contract_type']) return false;
        if ($rule['min_value'] === null) return true;
        // No value, or a value that cannot be compared: treated as over the threshold.
        if ($contract['contract_value'] === null || $contract['contract_value'] === '') return true;
        if ((string)($rule['currency'] ?? '') !== '' && strtoupper((string)$contract['currency']) !== strtoupper((string)$rule['currency'])) return true;
        return (float)$contract['contract_value'] >= (float)$rule['min_value'];
    }

    /** The active rules that apply to this contract, in step order. */
    public function matched(array $contract): array
    {
        return array_values(array_filter($this->rules(true), fn($r) => self::applies($r, $contract)));
    }

    /** A fingerprint of the terms the rules look at. */
    public static function termsHash(array $contract): string
    {
        $v = ($contract['contract_value'] === null || $contract['contract_value'] === '') ? '' : number_format((float)$contract['contract_value'], 2, '.', '');
        return hash('sha256', (string)$contract['contract_type'] . '|' . $v . '|' . strtoupper((string)$contract['currency']));
    }

    public function inGroup(int $uid, string $group): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT 1 FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id JOIN users u ON u.id = ug.user_id
              WHERE ug.user_id = :u AND g.group_name = :g AND g.is_active = 1 AND u.is_active = 1 LIMIT 1", [':u' => $uid, ':g' => $group]);
    }

    /** Can this user's approval satisfy the rule? */
    public function covers(array $rule, int $uid): bool
    {
        if ($rule['approver_user_id'] !== null) return (int)$rule['approver_user_id'] === $uid;
        return in_array((string)$rule['approver_group'], self::groups(), true) && $this->inGroup($uid, (string)$rule['approver_group']);
    }

    /** For the request form: each matched rule with the people who can satisfy it ($candidates: id => row, requester removed). */
    public function choices(array $contract, array $candidates): array
    {
        $out = [];
        foreach ($this->matched($contract) as $r) {
            $r['eligible'] = array_values(array_filter($candidates, fn($u) => $this->covers($r, (int)$u['id'])));
            $out[] = $r;
        }
        return $out;
    }

    /**
     * Turn the chosen approvers into package rows. $picked: rule id => user id (who answers for the rule);
     * $extra: more user ids, asked at step 1. Every matched rule must have someone who can satisfy it; a person who
     * answers for rules at different steps is asked once, at the later step.
     * Returns [user id => ['step' => n, 'rule' => rule id or null]].
     */
    public function plan(array $contract, array $picked, array $extra, array $candidates, int $requester): array
    {
        $rows = []; $used = [];
        $distinct = self::distinct();
        foreach ($this->matched($contract) as $r) {
            $uid = (int)($picked[(int)$r['id']] ?? 0);
            // A rule that names one person needs no choice.
            if ($r['approver_user_id'] !== null) $uid = (int)$r['approver_user_id'];
            if ($uid === $requester) throw new ContractApprovalRuleError('contracts.err_ap_rule_self', (string)$r['name']);
            if (!$uid || !isset($candidates[$uid]) || !$this->covers($r, $uid)) throw new ContractApprovalRuleError('contracts.err_ap_rule_unmet', (string)$r['name']);
            if ($distinct && isset($used[$uid])) throw new ContractApprovalRuleError('contracts.err_ap_rule_distinct', (string)$r['name']);
            $used[$uid] = true;
            $step = (int)$r['step_no'];
            if (!isset($rows[$uid]) || $rows[$uid]['step'] < $step) $rows[$uid] = ['step' => $step, 'rule' => (int)$r['id']];
        }
        foreach ($extra as $uid) {
            $uid = (int)$uid;
            if ($uid && !isset($rows[$uid])) $rows[$uid] = ['step' => 1, 'rule' => null];
        }
        return $rows;
    }

    /** The matched rules no approval of this package satisfies (rule rows). Empty = the package covers the rules. */
    public function gaps(array $contract, int $packageId): array
    {
        $need = $this->matched($contract);
        if (!$need) return [];
        $ok = array_map('intval', array_column($this->db->fetchAll(
            "SELECT user_id FROM contract_approvals WHERE package_id = :p AND status = 'approved'", [':p' => $packageId]), 'user_id'));
        $out = [];
        if (self::distinct()) return $this->unmatched($need, $ok);
        foreach ($need as $r) {
            $met = false;
            foreach ($ok as $uid) if ($this->covers($r, $uid)) { $met = true; break; }
            if (!$met) $out[] = $r;
        }
        return $out;
    }

    /** CLM Settings: must every rule be answered by a different person? Off unless switched on. */
    public static function distinct(): bool
    {
        return (string)getAppConfig('clm_approval_distinct', '0') === '1';
    }

    /** Switch it on or off. The same people who edit the rules. */
    public function setDistinct(array $c, bool $on): void
    {
        if (!ContractAccessService::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        $was = self::distinct();
        $this->db->query("INSERT INTO app_config (config_key, config_value) VALUES ('clm_approval_distinct', :v) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)", [':v' => $on ? '1' : '0']);
        getAppConfig('x', null, true);
        Auth::recordEvent($c['uid'] ?: null, 'clm_approval_distinct', 'app_config', null, ['old' => ['distinct' => $was], 'new' => ['distinct' => $on]]);
    }

    /** The rules left without a person of their own when each approver may answer for one rule only. */
    private function unmatched(array $rules, array $people): array
    {
        $has = []; // person => index of the rule they answer for
        $place = function (int $i, array &$seen) use (&$place, &$has, $rules, $people): bool {
            foreach ($people as $uid) {
                if (isset($seen[$uid]) || !$this->covers($rules[$i], $uid)) continue;
                $seen[$uid] = true;
                if (!isset($has[$uid]) || $place($has[$uid], $seen)) { $has[$uid] = $i; return true; }
            }
            return false;
        };
        $out = [];
        foreach (array_keys($rules) as $i) { $seen = []; if (!$place($i, $seen)) $out[] = $rules[$i]; }
        return $out;
    }

    /**
     * The vendor's risks as our own records state them, "vendor id:risk,risk". Risks that come from outside feeds (rating,
     * breach news, policy review) move by themselves and are left out.
     */
    public function riskKeys(int $contractId): string
    {
        $vid = (int)($this->db->fetchOne("SELECT vendor_request_id FROM contracts WHERE id = :id", [':id' => $contractId])['vendor_request_id'] ?? 0);
        $f = $vid ? array_keys(ContractVendorRisk::profile($this->db, $vid)['factors'] ?? []) : [];
        return $vid . ':' . implode(',', array_diff($f, ['weak_security', 'breach', 'privacy_policy']));
    }

    /** Another vendor, or a risk that was not there when approval was asked for? A risk that went away changes nothing. */
    public function riskGrew(int $contractId, array $p): bool
    {
        if (!str_contains((string)($p['risk_keys'] ?? ''), ':')) return false; // asked for before this was recorded
        [$v0, $k0] = explode(':', (string)$p['risk_keys'], 2);
        [$v1, $k1] = explode(':', $this->riskKeys($contractId), 2);
        return $v0 !== $v1 || (bool)array_diff(array_filter(explode(',', $k1)), explode(',', $k0));
    }

    /**
     * Do the rules hold this package to its terms? When one applies now, and when one was behind the package: a value
     * lowered out of the rule's reach, or a rule switched off since, does not make the approval one for other terms.
     */
    public function bound(array $contract, int $packageId): bool
    {
        return $this->matched($contract) || $this->db->fetchOne("SELECT 1 FROM contract_approvals WHERE package_id = :p AND rule_id IS NOT NULL LIMIT 1", [':p' => $packageId]);
    }

    /**
     * Why an approved package no longer counts for this contract: '' (it counts), or an error key.
     * $p: the package row. Packages from before the rules existed carry no terms fingerprint and are not judged on it.
     */
    public function standing(array $contract, array $p): string
    {
        // With no rule in play the legal side chose the approvers freely: nothing to hold the package to.
        if (!$this->bound($contract, (int)$p['id'])) return '';
        if (($p['terms_hash'] ?? null) !== null && $p['terms_hash'] !== '' && !hash_equals((string)$p['terms_hash'], self::termsHash($contract))) return 'contracts.err_ap_stale_terms';
        if ($this->riskGrew((int)$contract['id'], $p)) return 'contracts.err_ap_stale_risk';
        if ($this->gaps($contract, (int)$p['id'])) return 'contracts.err_ap_rule_gap';
        return '';
    }

    // ------------------------------------------------------------------ editing the rules

    /** Add a rule. $in: name, contract_type, min_value, currency, step_no, approver ('g:<group>' or 'u:<id>'). */
    public function add(array $c, array $in, array $candidates): int
    {
        if (!ContractAccessService::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        $name = trim(preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) throw new InvalidArgumentException('contracts.err_apr_name');
        $type = (string)($in['contract_type'] ?? '');
        if ($type !== '' && !in_array($type, ContractService::TYPES, true)) throw new InvalidArgumentException('contracts.err_apr_type');
        $raw = trim((string)($in['min_value'] ?? ''));
        $min = null;
        if ($raw !== '') {
            if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $raw)) throw new InvalidArgumentException('contracts.err_apr_value');
            $min = $raw;
        }
        $cur = strtoupper(trim((string)($in['currency'] ?? '')));
        if ($cur !== '' && !preg_match('/^[A-Z]{3}$/', $cur)) throw new InvalidArgumentException('contracts.err_apr_currency');
        if ($min === null) $cur = '';
        $step = (int)($in['step_no'] ?? 1);
        if ($step < 1 || $step > self::MAX_STEP) throw new InvalidArgumentException('contracts.err_apr_step');
        $ap = (string)($in['approver'] ?? '');
        if ($ap === 'person') $ap = 'u:' . (is_scalar($in['approver_user'] ?? null) ? $in['approver_user'] : '');
        $group = null; $uid = null;
        if (preg_match('/^g:([a-z_]{1,50})$/', $ap, $m) && in_array($m[1], self::groups(), true)) $group = $m[1];
        elseif (preg_match('/^u:(\d{1,10})$/', $ap, $m) && isset($candidates[(int)$m[1]])) $uid = (int)$m[1];
        else throw new InvalidArgumentException('contracts.err_apr_approver');
        if ((int)$this->db->fetchOne("SELECT COUNT(*) AS n FROM contract_approval_rules")['n'] >= self::MAX_RULES) throw new RuntimeException('contracts.err_apr_many');
        $id = (int)$this->db->insert('contract_approval_rules', ['name' => $name, 'is_active' => 1, 'contract_type' => $type !== '' ? $type : null, 'min_value' => $min,
            'currency' => $cur !== '' ? $cur : null, 'step_no' => $step, 'approver_group' => $group, 'approver_user_id' => $uid, 'created_by' => (int)$c['uid'] ?: null]);
        Auth::recordEvent($c['uid'] ?: null, 'clm_approval_rule_added', 'contract_approval_rules', $id, ['new' => ['name' => $name, 'contract_type' => $type, 'min_value' => $min,
                          'currency' => $cur, 'step_no' => $step, 'approver_group' => $group, 'approver_user_id' => $uid]]);
        return $id;
    }

    /** Switch a rule on or off, or delete it. Both are audited with the rule as it was. */
    public function change(array $c, int $id, string $what): void
    {
        if (!ContractAccessService::mayConfigure($c)) throw new RuntimeException('contracts.err_denied');
        $r = $this->db->fetchOne("SELECT * FROM contract_approval_rules WHERE id = :id", [':id' => $id]);
        if (!$r) throw new InvalidArgumentException('contracts.err_apr_missing');
        if ($what === 'delete') {
            $this->db->query("DELETE FROM contract_approval_rules WHERE id = :id", [':id' => $id]);
            Auth::recordEvent($c['uid'] ?: null, 'clm_approval_rule_deleted', 'contract_approval_rules', $id, ['old' => $r]);
        } elseif ($what === 'toggle') {
            $to = (int)$r['is_active'] ? 0 : 1;
            $this->db->query("UPDATE contract_approval_rules SET is_active = :a WHERE id = :id", [':a' => $to, ':id' => $id]);
            Auth::recordEvent($c['uid'] ?: null, 'clm_approval_rule_' . ($to ? 'enabled' : 'disabled'), 'contract_approval_rules', $id, ['old' => ['is_active' => (int)$r['is_active']], 'new' => ['is_active' => $to]]);
        } else {
            throw new InvalidArgumentException('contracts.err_generic');
        }
    }
}

/** A rule that cannot be satisfied; detail is the rule's name, for the message. */
class ContractApprovalRuleError extends RuntimeException
{
    public string $detail;

    public function __construct(string $key, string $detail = '')
    {
        parent::__construct($key);
        $this->detail = $detail;
    }
}
