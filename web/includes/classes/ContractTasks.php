<?php
/**
 * ContractTasks: what the signed-in person has to do in contracts, on one list. Works without email.
 *
 * It shows only contracts the person may open anyway, plus signatures asked of them and obligations they own. A task ends when the work is done
 * in the contract; there is nothing to tick off here.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class ContractTasks
{
    const OWNER_KINDS = ['replace', 'agreed', 'rejected', 'reply', 'lock', 'send', 'next'];
    const RENEW_DAYS = 30;
    /** One lookup for the sidebar, the dashboard card and the page of one request. */
    private static array $kept = [];

    public function __construct(private Database $db) {}

    /** ['mine' => tasks of this person, 'unowned' => work without an active owner, for those who manage contracts]. */
    public function forUser(array $c): array
    {
        $uid = (int)($c['uid'] ?? 0);
        if ($uid <= 0 || !ContractService::enabled()) return ['mine' => [], 'unowned' => []];
        return self::$kept[$uid] ??= $this->collect($c, $uid);
    }

    /** For the sidebar and the dashboard: [how many tasks, may work in contracts, contracts to approve or review]. Leaves the reader of the page as set. */
    public static function forMenu(Database $db): array
    {
        if (!ContractService::enabled()) return [0, false, 0];
        $reader = ContractPolicy::actor();
        try {
            $c = ContractService::ctx();
            $mine = (new self($db))->forUser($c)['mine'];
            return [count($mine), ContractPolicy::roleCan($c, 'view'), self::toReview($mine)];
        } catch (Throwable $e) {
            error_log('CLM tasks: ' . $e->getMessage());
            return [0, false, 0];
        } finally {
            ContractPolicy::setActor($reader);
        }
    }

    /** How many contracts wait for this person's approval, or for them to read a version. A contract counts once. */
    private static function toReview(array $tasks): int
    {
        $review = fn($k) => in_array($k['kind'], ['approve', 'reply'], true) || ($k['kind'] === 'next' && $k['status'] === 'legal_review');
        return count(array_unique(array_map(fn($k) => strtok($k['href'], '#'), array_filter($tasks, $review))));
    }

    private function collect(array $c, int $uid): array
    {
        $mine = []; $unowned = [];
        foreach ((new ContractSigningAuthority($this->db))->pending($uid) as $s) {
            $mine[] = ['kind' => 'sign', 'title' => (string)$s['title'], 'party_name' => (string)$s['party'], 'since' => ContractTimeline::ts($s['sent_at']),
                       'due' => ContractTimeline::ts($s['expires_at']), 'href' => 'signatures-pending.php?s=' . (int)$s['signer_id'] . '#saSign'];
        }
        // Obligations: the named owner has them without any access to the contract
        [$own, $check, $lost] = (new ContractObligations($this->db))->tasks($c);
        $ob = fn(string $kind, array $r): array => ['kind' => $kind, 'title' => $r['title'] . ' (' . $r['contract_title'] . ')', 'party_name' => (string)$r['party_name'], 'status' => '',
            'since' => ContractTimeline::ts($r['since']), 'due' => $r['due_at'] ? ContractTimeline::ts($r['due_at']) : null, 'href' => 'contract-obligation.php?id=' . (int)$r['id']];
        foreach ($own as $r) $mine[] = $ob('obligation', $r);
        foreach ($check as $r) $mine[] = $ob('ob_check', $r);
        foreach ($lost as $r) $unowned[] = $ob('obligation', $r);
        // Service credits: months to close (also without access to the contract), credits to claim, misses that repeat
        $sla = (new ContractSla($this->db))->tasks($c);
        $sl = fn(string $kind, array $r, int $since, ?string $due = null): array => ['kind' => $kind, 'title' => $r['title'] . ' (' . $r['contract_title'] . ')', 'party_name' => (string)$r['party_name'], 'status' => '',
            'since' => $since, 'due' => $due ? (int)(new DateTime($due . ' 23:59:59'))->format('U') : null, 'href' => 'contract-sla.php?id=' . (int)$r['chain_id']];
        $over = fn(array $r): int => (int)(new DateTime($r['waiting'][0] . '-01'))->modify('+1 month')->format('U');
        foreach ($sla['month'] as $r) $mine[] = $sl('sla_month', $r, $over($r));
        foreach ($sla['lost'] as $r) $unowned[] = $sl('sla_month', $r, $over($r));
        foreach ($sla['claim'] as $r) $mine[] = $sl('sla_claim', ['title' => $r['title'] . ' ' . $r['month']] + $r, ContractTimeline::ts($r['closed_at']), $r['claim_due']);
        foreach ($sla['exit'] as $r) $mine[] = ['href' => 'legal-contract.php?id=' . (int)$r['id'] . '#serviceCredits'] + $sl('sla_exit', $r, (int)(new DateTime($r['repeated'][0] . '-01'))->format('U'));
        if (ContractService::canView($c)) {
            $manages = ContractService::isLegalSide($c);
            [$vis, $p] = ContractPolicy::scope($c, 'k');
            $rows = $this->db->fetchAll(
                "SELECT k.id, k.title, k.status, k.legal_owner_id, k.created_at, k.status_changed_at, COALESCE(v.vendor_name, k.counterparty_name) AS party_name
                   FROM contracts k LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id
                  WHERE $vis AND k.status NOT IN ('executed', 'expired', 'terminated')
                    AND (k.legal_owner_id = :o " . ($manages ? "OR k.legal_owner_id IS NULL OR EXISTS (SELECT 1 FROM contract_identity_tasks i WHERE i.contract_id = k.id AND i.status = 'open') " : '') . "
                         OR EXISTS (SELECT 1 FROM contract_approvals a WHERE a.contract_id = k.id AND a.user_id = :a AND a.status = 'pending'))", [':o' => $uid, ':a' => $uid] + $p);
            $waits = $rows ? (new ContractTimeline($this->db, new ContractService($this->db)))->waits($rows) : [];
            foreach ($rows as $k) {
                foreach ($waits[(int)$k['id']] ?? [] as $w) {
                    $owners = in_array($w['kind'], self::OWNER_KINDS, true);
                    $task = ['kind' => $w['kind'], 'title' => (string)$k['title'], 'party_name' => (string)$k['party_name'], 'since' => $w['since'], 'due' => $w['due'], 'status' => $k['status'],
                             'href' => 'legal-contract.php?id=' . (int)$k['id'] . ($w['kind'] === 'approve' ? '#approvals' : '')];
                    if ($w['user_id'] === $uid && ($w['kind'] === 'approve' || ($owners && $manages))) $mine[] = $task;
                    elseif ($owners && $w['user_id'] === 0 && $manages) $unowned[] = $task;
                }
            }
            $mine = array_merge($mine, $this->renewals($c, $uid));
        }
        // What has a date first, the nearest on top; then what has waited longest
        $order = fn($a, $b) => [$a['due'] ?? PHP_INT_MAX, $a['since'], $a['title']] <=> [$b['due'] ?? PHP_INT_MAX, $b['since'], $b['title']];
        usort($mine, $order); usort($unowned, $order);
        return ['mine' => $mine, 'unowned' => $unowned];
    }

    /** Signed contracts of this person whose notice day is near and nobody has decided yet. */
    private function renewals(array $c, int $uid): array
    {
        if (!ContractRenewalService::canManage($c)) return [];
        [$vis, $p] = ContractPolicy::scope($c, 'k', true);
        $today = ContractRenewalService::today();
        $rows = $this->db->fetchAll(
            "SELECT k.id, k.title, k.notice_deadline, COALESCE(v.vendor_name, k.counterparty_name) AS party_name
               FROM contracts k LEFT JOIN vendor_onboarding_requests v ON v.id = k.vendor_request_id
              WHERE $vis AND k.status = 'executed' AND (k.renewal_decision IS NULL OR k.renewal_decision = '') AND (k.legal_owner_id = :o OR k.procurement_owner_id = :q)
                AND k.notice_deadline BETWEEN :d0 AND :d1", [':o' => $uid, ':q' => $uid, ':d0' => $today,
                ':d1' => (new DateTime($today))->modify('+' . self::RENEW_DAYS . ' days')->format('Y-m-d')] + $p);
        return array_map(function ($r) {
            $due = (int)(new DateTime($r['notice_deadline'] . ' 23:59:59'))->format('U');
            return ['kind' => 'renew', 'title' => (string)$r['title'], 'party_name' => (string)$r['party_name'], 'since' => $due - self::RENEW_DAYS * 86400, 'due' => $due,
                    'href' => 'legal-contract.php?id=' . (int)$r['id'] . '#renewal'];
        }, $rows);
    }
}
