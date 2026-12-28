<?php
/**
 * ContractAccessService: temporary read access, delegated by someone in Legal, Procurement or an administrator who
 * can open the contract themselves. Read only, whatever the person's role; a written reason; it ends on a date at
 * most READ_MAX_DAYS away (or earlier, by the person who gave it or by Legal). The legal owner and the people on
 * the access list are told. Each step is on the contract's activity log and the audit log.
 */
trait ContractAccessRead
{
    /** May this person give temporary read access (to a contract they can open)? */
    public static function mayDelegateRead(array $c): bool
    {
        return empty($c['api']) && !empty($c['uid']) && (!empty($c['legal']) || !empty($c['procurement']) || !empty($c['admin']));
    }

    /** The last day temporary read access may run to, from today (app time zone). */
    public static function readMaxDate(): string
    {
        return date('Y-m-d', strtotime('+' . ContractPolicy::READ_MAX_DAYS . ' days'));
    }

    /** Give $userId read access to the contract until the end of $until (Y-m-d). Returns the entry id. */
    public function delegateRead(array $c, int $contractId, int $userId, string $reason, string $until): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::mayDelegateRead($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, counterparty_name, notice_deadline, expiration_date FROM contracts WHERE id = :id",
                                 [':id' => $contractId]);
        // Only for a contract the person giving it can open, and never through access they hold only to read.
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (ContractPolicy::readOnly($this->db, $c, $k)) throw new RuntimeException('contracts.err_denied');
        $reason = $this->reason($reason);
        $dt = DateTime::createFromFormat('!Y-m-d', $until);
        if (!$dt || $dt->format('Y-m-d') !== $until) throw new InvalidArgumentException('contracts.err_date');
        if ($until < date('Y-m-d') || $until > self::readMaxDate()) throw new InvalidArgumentException('contracts.err_acc_read_until');
        if ($userId === (int)$c['uid']) throw new InvalidArgumentException('contracts.err_acc_user');
        $who = self::ctxOf($this->db, $userId);
        if (!$who) throw new InvalidArgumentException('contracts.err_acc_user');
        if (ContractPolicy::sees($this->db, $who, $k)) throw new RuntimeException('contracts.err_acc_read_sees');
        // End of that day in the app's time zone, stored in UTC like every other expiry.
        $end = gmdate('Y-m-d H:i:s', (int)strtotime($until . ' 23:59:59'));
        $this->db->beginFresh('contracts', $contractId);
        try {
            $gid = (int)$this->db->insert('contract_access_grants', ['contract_id' => $contractId, 'user_id' => $userId, 'kind' => 'read', 'reason' => $reason,
                'granted_by' => (int)$c['uid'], 'created_at' => self::now(), 'expires_at' => $end]);
            $this->svc->logEvent($contractId, $c, 'access_read_given', ['entry' => $gid, 'user_id' => $userId, 'reason' => $reason, 'until' => $end, 'policy' => ContractPolicy::revision()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_access_read_given', 'contracts', $contractId, ['new' => ['entry' => $gid, 'user_id' => $userId, 'until' => $end, 'reason' => $reason]]);
        $this->tellRead($k, $c, (string)$who['name'], $reason, $end);
        return $gid;
    }

    /** End temporary read access early: the person who gave it, or someone in Legal who can open the contract. */
    public function endRead(array $c, int $contractId, int $grantId): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $k = $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE id = :id", [':id' => $contractId]);
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        $g = $this->db->fetchOne("SELECT id, user_id, granted_by FROM contract_access_grants WHERE id = :g AND contract_id = :c AND kind = 'read' AND revoked_at IS NULL",
                                 [':g' => $grantId, ':c' => $contractId]);
        if (!$g) throw new InvalidArgumentException('contracts.err_acc_entry');
        $mine = (int)$g['granted_by'] === (int)$c['uid'] && self::mayDelegateRead($c);
        if (!$mine && !(ContractService::isLegalSide($c) && !ContractPolicy::readOnly($this->db, $c, $k))) throw new RuntimeException('contracts.err_denied');
        $st = $this->db->query("UPDATE contract_access_grants SET revoked_at = :t, revoked_by = :u WHERE id = :g AND revoked_at IS NULL",
                               [':t' => self::now(), ':u' => (int)$c['uid'] ?: null, ':g' => $grantId]);
        if ($st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_acc_entry');
        $this->svc->logEvent($contractId, $c, 'access_read_ended', ['entry' => $grantId, 'user_id' => (int)$g['user_id']]);
        Auth::recordEvent((int)$c['uid'], 'contract_access_read_ended', 'contracts', $contractId, ['old' => ['entry' => $grantId, 'user_id' => (int)$g['user_id']]]);
    }

    /** Live temporary read entries of a contract, with names. */
    public function readEntries(int $contractId): array
    {
        return $this->db->fetchAll("SELECT g.id, g.user_id, g.reason, g.created_at, g.expires_at, g.granted_by, u.full_name, u.username, b.full_name AS granted_by_name
               FROM contract_access_grants g JOIN users u ON u.id = g.user_id LEFT JOIN users b ON b.id = g.granted_by
              WHERE g.contract_id = :c AND g.kind = 'read' AND g.revoked_at IS NULL AND g.expires_at > UTC_TIMESTAMP() ORDER BY g.expires_at, g.id", [':c' => $contractId]);
    }

    private function tellRead(array $k, array $c, string $whoName, string $reason, string $end): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled()) return;
            $ids = array_map('intval', array_column($this->db->fetchAll(
                "SELECT user_id FROM contract_access_grants WHERE contract_id = :c AND kind = 'grant' AND revoked_at IS NULL", [':c' => (int)$k['id']]), 'user_id'));
            if (!empty($k['legal_owner_id'])) $ids[] = (int)$k['legal_owner_id'];
            $ids = array_values(array_diff(array_unique($ids), [(int)$c['uid']]));
            if (!$ids) return;
            foreach (array_filter(array_column($this->db->fetchAll("SELECT email FROM users WHERE is_active = 1 AND id IN (" . implode(',', $ids) . ")"), 'email')) as $email) {
                $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => 'Temporary read access given', 'contract_title' => (string)$k['title'],
                    'what' => (string)$c['name'] . ' gave ' . $whoName . ' read access to this contract until ' . ContractService::localTime($end) . '. Reason given: ' . $reason,
                    'party' => (string)($k['counterparty_name'] ?? ''), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                    'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => '-', 'value' => '-',
                    'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#access'),
                ], (string)$email);
            }
        } catch (Throwable $e) {
            error_log('Read access email: ' . $e->getMessage());
        }
    }
}
