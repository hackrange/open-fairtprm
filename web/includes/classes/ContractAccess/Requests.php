<?php
/**
 * ContractAccessService: asking for temporary read access to a restricted contract from the vendor's page.
 *
 * A restricted contract that is signed leaves a line in the vendor's documents: its type and its dates, never its
 * title or its file. Someone who sees that line and needs the contract asks for read access with a written reason.
 * The legal owner and the people on the access list are told; one of them gives read access until a date (the
 * rules of ContractAccessRead apply) or declines. Each step is on the contract's activity log and the audit log.
 */
trait ContractAccessRequests
{
    /** Open requests one person may have at a time, over all contracts. */
    const ASK_MAX_OPEN = 10;

    /** Contract states that leave a line in the vendor's documents: the ones whose signed copy would be filed there. */
    private const ASK_STATES = "'executed','expired'";

    /**
     * The restricted, signed contracts of a vendor as the vendor page lists them for $who: no title, no file.
     * 'state' is 'open' (may open it), 'asked' (their request is waiting) or 'ask'.
     */
    public function vendorRestricted(array $who, int $vendorRequestId): array
    {
        if (!ContractService::enabled() || $vendorRequestId <= 0) return [];
        $rows = $this->db->fetchAll("SELECT id, contract_type, effective_date, expiration_date, restricted, legal_owner_id FROM contracts
                                      WHERE vendor_request_id = :v AND restricted = 1 AND inactive = 0 AND status IN (" . self::ASK_STATES . ")
                                      ORDER BY expiration_date IS NULL, expiration_date, id", [':v' => $vendorRequestId]);
        $out = [];
        foreach ($rows as $k) {
            $asked = $this->db->fetchOne("SELECT created_at FROM contract_access_requests WHERE contract_id = :c AND user_id = :u AND status = 'open' LIMIT 1",
                                         [':c' => (int)$k['id'], ':u' => (int)$who['uid']]);
            $out[] = ['id' => (int)$k['id'], 'contract_type' => (string)$k['contract_type'], 'effective_date' => $k['effective_date'], 'expiration_date' => $k['expiration_date'],
                      'state' => ContractPolicy::sees($this->db, $who, $k) ? 'open' : ($asked ? 'asked' : 'ask'), 'asked_at' => $asked['created_at'] ?? null];
        }
        return $out;
    }

    /** Ask for read access to a restricted contract listed on a vendor's page. Returns the request id. */
    public function askRead(array $who, int $contractId, int $vendorRequestId, string $reason): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!empty($who['api']) || empty($who['uid'])) throw new RuntimeException('contracts.err_denied');
        $reason = $this->reason($reason);
        $this->db->beginTransaction();
        try {
            // Only a contract the vendor page lists: restricted, signed, and of the vendor the request came from.
            $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, counterparty_name, notice_deadline, expiration_date FROM contracts
                                       WHERE id = :id AND vendor_request_id = :v AND restricted = 1 AND inactive = 0 AND status IN (" . self::ASK_STATES . ") FOR UPDATE",
                                     [':id' => $contractId, ':v' => $vendorRequestId]);
            if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
            if (ContractPolicy::sees($this->db, $who, $k)) throw new RuntimeException('contracts.err_acc_read_sees');
            $open = $this->db->fetchAll("SELECT contract_id FROM contract_access_requests WHERE user_id = :u AND status = 'open'", [':u' => (int)$who['uid']]);
            if (in_array($contractId, array_map('intval', array_column($open, 'contract_id')), true)) throw new RuntimeException('contracts.err_ask_open');
            if (count($open) >= self::ASK_MAX_OPEN) throw new RuntimeException('contracts.err_ask_many');
            $rid = (int)$this->db->insert('contract_access_requests', ['contract_id' => $contractId, 'user_id' => (int)$who['uid'], 'reason' => $reason,
                                                                         'status' => 'open', 'created_at' => self::now()]);
            $this->svc->logEvent($contractId, $who, 'access_read_asked', ['request' => $rid, 'user_id' => (int)$who['uid'], 'reason' => $reason]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$who['uid'], 'contract_access_read_asked', 'contracts', $contractId, ['new' => ['request' => $rid, 'reason' => $reason]]);
        $this->tellAbout($k, $this->deciders($k, (int)$who['uid']), 'Temporary read access requested',
            (string)$who['name'] . ' asks to read this restricted contract. Reason given: ' . $reason . ' Give read access or decline on the contract\'s Access card.',
            baseUrl('legal-contract.php?id=' . (int)$k['id'] . '#access'), true);
        return $rid;
    }

    /** Requests waiting on a contract, oldest first, with names. */
    public function readRequests(int $contractId): array
    {
        return $this->db->fetchAll("SELECT r.id, r.user_id, r.reason, r.created_at, u.full_name, u.username FROM contract_access_requests r JOIN users u ON u.id = r.user_id
                                     WHERE r.contract_id = :c AND r.status = 'open' ORDER BY r.id", [':c' => $contractId]);
    }

    /**
     * Answer a request: give read access until $until (Y-m-d), or decline. Whoever may give read access to the
     * contract may answer; the access itself is given by delegateRead and follows its rules.
     */
    public function answerRead(array $c, int $contractId, int $requestId, bool $give, string $until, string $note): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::mayDelegateRead($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->db->fetchOne("SELECT id, title, restricted, legal_owner_id, counterparty_name, notice_deadline, expiration_date, vendor_request_id FROM contracts WHERE id = :id",
                                 [':id' => $contractId]);
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (ContractPolicy::readOnly($this->db, $c, $k)) throw new RuntimeException('contracts.err_denied');
        $r = $this->db->fetchOne("SELECT id, user_id, reason FROM contract_access_requests WHERE id = :r AND contract_id = :c AND status = 'open'", [':r' => $requestId, ':c' => $contractId]);
        if (!$r) throw new InvalidArgumentException('contracts.err_acc_entry');
        $note = mb_substr(trim($note), 0, self::REASON_MAX);
        $asker = self::ctxOf($this->db, (int)$r['user_id']);
        $grant = null;
        // Someone who can open the contract by now (added to the list meanwhile) needs no read access: the request is done.
        if ($give && $asker && !ContractPolicy::sees($this->db, $asker, $k)) {
            $grant = $this->delegateRead($c, $contractId, (int)$r['user_id'], 'Asked for: ' . (string)$r['reason'], $until);
        }
        $st = $this->db->query("UPDATE contract_access_requests SET status = :s, decided_at = :t, decided_by = :u, grant_id = :g, note = :n WHERE id = :r AND status = 'open'",
            [':s' => $give ? 'granted' : 'declined', ':t' => self::now(), ':u' => (int)$c['uid'], ':g' => $grant, ':n' => $note, ':r' => $requestId]);
        if ($st->rowCount() !== 1) throw new InvalidArgumentException('contracts.err_acc_entry');
        if (!$give) {
            $this->svc->logEvent($contractId, $c, 'access_read_declined', ['request' => $requestId, 'user_id' => (int)$r['user_id'], 'note' => $note]);
            Auth::recordEvent((int)$c['uid'], 'contract_access_read_declined', 'contracts', $contractId, ['new' => ['request' => $requestId, 'user_id' => (int)$r['user_id']]]);
        }
        // The person who asked is told. A declined request names nothing about the contract and links to the vendor.
        $to = [(int)$r['user_id']];
        if ($give) {
            $this->tellAbout($k, $to, 'Read access given', 'Your request to read this contract was answered: you can open it'
                . ($grant ? ' until the end of ' . $until : '') . '. Nothing in it can be changed.', baseUrl('legal-contract.php?id=' . (int)$k['id']), true);
        } else {
            $this->tellAbout($k, $to, 'Read access request declined', 'Your request to read restricted contract ' . (int)$k['id'] . ' was declined.'
                . ($note !== '' ? ' Note: ' . $note : ''), baseUrl('vendor-onboarding.php?id=' . (int)$k['vendor_request_id'] . '&tab=documents'), false);
        }
    }

    /** The legal owner and the people on the access list (not through read or exceptional access), without $except. */
    private function deciders(array $k, int $except): array
    {
        $ids = array_map('intval', array_column($this->db->fetchAll(
            "SELECT user_id FROM contract_access_grants WHERE contract_id = :c AND kind = 'grant' AND revoked_at IS NULL", [':c' => (int)$k['id']]), 'user_id'));
        if (!empty($k['legal_owner_id'])) $ids[] = (int)$k['legal_owner_id'];
        return array_values(array_diff(array_unique($ids), [$except]));
    }

    /** One short email about a contract to active users. $named: the reader may know the contract (title and dates go in). */
    private function tellAbout(array $k, array $userIds, string $headline, string $what, string $url, bool $named): void
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled() || !$userIds) return;
            $in = implode(',', array_map('intval', $userIds));
            foreach (array_filter(array_column($this->db->fetchAll("SELECT email FROM users WHERE is_active = 1 AND id IN ($in)"), 'email')) as $email) {
                $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => $headline, 'contract_title' => $named ? (string)$k['title'] : 'Restricted contract', 'what' => $what,
                    'party' => $named ? (string)($k['counterparty_name'] ?? '') : '-', 'renewal' => '-', 'notice_deadline' => $named ? (string)($k['notice_deadline'] ?: '-') : '-',
                    'expiration' => $named ? (string)($k['expiration_date'] ?: '-') : '-', 'decision' => '-', 'value' => '-', 'contract_url' => $url,
                ], (string)$email);
            }
        } catch (Throwable $e) {
            error_log('Read access request email: ' . $e->getMessage());
        }
    }
}
