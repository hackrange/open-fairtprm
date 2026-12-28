<?php
// ContractService: Contract details: cleaning input, owner candidates, create, update and status changes. A trait of
// ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceRecords
{
    private function cleanDetails(array $c, array $in, bool $legalSide): array
    {
        $title = trim((string)($in['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 200) throw new InvalidArgumentException('contracts.err_title');
        $type = (string)($in['contract_type'] ?? 'other');
        if (!in_array($type, self::TYPES, true)) throw new InvalidArgumentException('contracts.err_type');
        $vendor = (int)($in['vendor_request_id'] ?? 0);
        if ($vendor && !$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vendor])) {
            throw new InvalidArgumentException('contracts.err_vendor');
        }
        $value = trim((string)($in['contract_value'] ?? ''));
        if ($value !== '' && (!is_numeric($value) || (float)$value < 0 || (float)$value > 1e13)) throw new InvalidArgumentException('contracts.err_value');
        $cur = strtoupper(trim((string)($in['currency'] ?? 'USD')));
        if (!preg_match('/^[A-Z]{3}$/', $cur)) throw new InvalidArgumentException('contracts.err_currency');
        $dates = [];
        foreach (['effective_date', 'expiration_date'] as $k) {
            $d = trim((string)($in[$k] ?? ''));
            if ($d === '') { $dates[$k] = null; continue; }
            $dt = DateTime::createFromFormat('!Y-m-d', $d);
            if (!$dt || $dt->format('Y-m-d') !== $d) throw new InvalidArgumentException('contracts.err_date');
            $dates[$k] = $d;
        }
        if ($dates['effective_date'] && $dates['expiration_date'] && $dates['expiration_date'] < $dates['effective_date']) {
            throw new InvalidArgumentException('contracts.err_date_order');
        }
        $out = [
            'title' => $title, 'contract_type' => $type, 'vendor_request_id' => $vendor ?: null,
            'counterparty_name' => mb_substr(trim((string)($in['counterparty_name'] ?? '')), 0, 255),
            'contract_value' => $value === '' ? null : round((float)$value, 2), 'currency' => $cur,
            'effective_date' => $dates['effective_date'], 'expiration_date' => $dates['expiration_date'],
            'description' => mb_substr(trim((string)($in['description'] ?? '')), 0, 5000),
        ];
        if ($out['vendor_request_id'] === null && $out['counterparty_name'] === '') throw new InvalidArgumentException('contracts.err_party');
        if ($legalSide && array_key_exists('legal_owner_id', $in)) {
            $owner = (int)$in['legal_owner_id'];
            if ($owner && !in_array($owner, array_map(fn($u) => (int)$u['id'], $this->ownerCandidates()), true)) {
                throw new InvalidArgumentException('contracts.err_owner');
            }
            $out['legal_owner_id'] = $owner ?: null;
        }
        return $out;
    }

    /** Legal owners: the people who manage contracts. Legal, plus administrators in the small-team preset. */
    public function ownerCandidates(): array
    {
        return array_values(ContractPeople::all($this->db, 'legal_owner'));
    }

    public function create(array $c, array $in): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canIntake($c)) throw new RuntimeException('contracts.err_denied');
        $row = $this->cleanDetails($c, $in, self::isLegalSide($c));
        $row['status'] = 'intake';
        $row['requested_by'] = $c['uid'] ?: null;
        $row['status_changed_at'] = gmdate('Y-m-d H:i:s');
        $this->db->beginFresh();
        try {
            $id = (int)$this->db->insert('contracts', $row);
            $this->logEvent($id, $c, 'created', ['title' => $row['title'], 'type' => $row['contract_type'],
                                                  'vendor_request_id' => $row['vendor_request_id'], 'counterparty' => $row['counterparty_name']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_create', 'contracts', $id, ['new' => $row]);
        return $id;
    }

    private function newestId(int $id): int
    {
        return (int)($this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0);
    }

    public function updateDetails(array $c, int $id, array $in): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canEdit($c, $contract)) throw new RuntimeException('contracts.err_locked');
        // An owner who has since left stays until someone else is chosen: saving other details neither fails nor drops them.
        if (!empty($in['legal_owner_id']) && (int)$in['legal_owner_id'] === (int)$contract['legal_owner_id']) unset($in['legal_owner_id']);
        $row = $this->cleanDetails($c, $in, self::isLegalSide($c));
        $old = array_intersect_key($contract, $row);
        $changed = array_filter($row, fn($v, $k) => (string)($old[$k] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
        if (!$changed) return;
        $this->db->beginFresh();
        try {
            // On legal hold the vendor stays: another one would leave the first without protection.
            if (array_key_exists('vendor_request_id', $changed)) {
                $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $id]);
                if (ContractHoldService::active($this->db, $id, true)) throw new RuntimeException('contracts.hold_err_change');
            }
            $this->db->update('contracts', $changed, 'id = :id', [':id' => $id]);
            if (array_key_exists('expiration_date', $changed)) (new ContractRenewalService($this->db, $this))->syncNoticeDeadline($id);
            $this->logEvent($id, $c, 'details_updated', ['old' => array_intersect_key($old, $changed), 'new' => $changed]);
            // The copy filed with the vendor follows the contract's term.
            if (array_key_exists('expiration_date', $changed)) (new ContractFiledDates($this->db, $this))->sync($c, $id, 'details');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_update', 'contracts', $id,
                          ['old' => array_intersect_key($old, $changed), 'new' => $changed]);
    }

    public function changeStatus(array $c, int $id, string $to, ?int $signatureVersionId = null, string $note = '', ?string $finalOverride = null,
                                 ?int $finalCoveredBy = null, ?string $execReason = null, ?int $newest = null): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!in_array($to, $this->allowedTransitions($c, $contract), true)) throw new RuntimeException('contracts.err_transition');
        $note = mb_substr(trim($note), 0, 1000);
        // The version that was the newest when this was decided: another one added since has not been looked at.
        $newest ??= $this->newestId($id);
        // An envelope out through a connector is for the locked version: void it first (that is a call to the service).
        if ($contract['status'] === 'ready_for_signature' && $to !== 'ready_for_signature') {
            require_once __DIR__ . '/../ContractSignatureService.php';
            if ((new ContractSignatureService($this->db, $this))->connectorOpen($id)) throw new RuntimeException('contracts.err_ds_open');
        }
        // Executed by hand (no signature record) is an exception: a reason now, a second legal user reviews it.
        // Signing in FairTPRM or recording a copy signed elsewhere are the evidence paths.
        $exec = null;
        if ($to === 'executed') {
            if (!class_exists('ContractExecutionService')) require_once __DIR__ . '/../ContractExecutionService.php';
            $exec = ContractExecutionService::exceptionReason($execReason);
        }
        $set = ['status' => $to, 'status_changed_at' => gmdate('Y-m-d H:i:s')];
        $detail = ['from' => $contract['status'], 'to' => $to];
        if ($to === 'ready_for_signature') {
            $vid = $signatureVersionId ?: (int)($this->db->fetchOne(
                "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0);
            $v = $vid ? $this->version($id, $vid) : null;
            if (!$v) throw new InvalidArgumentException('contracts.err_signature_version');
            if ($this->finalityIssues($v)) throw new ContractNotFinalError($this->finalityDetail($v));
            // Final review gate (CLM setting): a passing final review of this version, or a reason.
            if (!class_exists('ContractReviewService')) require_once __DIR__ . '/../ContractReviewService.php';
            // $finalCoveredBy: the agreed version a clean copy was made from (same text, changes accepted).
            $gate = (new ContractReviewService($this->db))->finalGate($c, $id, $finalCoveredBy ?: (int)$v['id'], $finalOverride, (bool)$finalCoveredBy);
            if (!class_exists('ContractApprovalService')) require_once __DIR__ . '/../ContractApprovalService.php';
            $approval = (new ContractApprovalService($this->db, $this))->gate($id, (int)$v['id'], $finalCoveredBy);
            // Enterprise preset: no version is locked for signature without an approved package.
            if ($approval['state'] === 'none' && ContractPolicy::approvalRequired()) throw new RuntimeException('contracts.err_ap_required');
            if ($approval['state'] === 'approved') $detail['approval_package'] = $approval['package'];
            $detail['policy'] = ContractPolicy::revision();
            $set['signature_version_id'] = (int)$v['id'];
            $detail += ['signature_version' => (int)$v['version_no'], 'sha256' => $v['sha256'], 'final_review' => $gate];
            if ($gate === 'overridden') $detail['final_override'] = mb_substr(trim((string)$finalOverride), 0, 1000);
        } elseif ($to === 'executed' && $contract['status'] !== 'ready_for_signature') {
            // Marked executed without the signature step: same gate, on the newest version.
            $nv = (int)($this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0);
            if ($nv) {
                if (!class_exists('ContractReviewService')) require_once __DIR__ . '/../ContractReviewService.php';
                $detail['final_review'] = (new ContractReviewService($this->db))->finalGate($c, $id, $nv, $finalOverride);
                if ($detail['final_review'] === 'overridden') $detail['final_override'] = mb_substr(trim((string)$finalOverride), 0, 1000);
            }
        } elseif ($to !== 'executed' && $contract['status'] === 'ready_for_signature') {
            $set['signature_version_id'] = null;
            $detail['unlocked_version_id'] = (int)$contract['signature_version_id'];
        }
        if ($note !== '') $detail['note'] = $note;
        if ($exec !== null) $detail += ['execution' => 'exception', 'execution_reason' => $exec];
        $this->db->beginFresh('contracts', $id);
        try {
            // The checks above took a moment. Behind the lock: still the same status, the same locked version and the same newest one.
            $now = $this->db->fetchOne("SELECT status, signature_version_id FROM contracts WHERE id = :id", [':id' => $id]);
            if (!$now || $now['status'] !== $contract['status'] || (int)$now['signature_version_id'] !== (int)$contract['signature_version_id']) throw new RuntimeException('contracts.err_transition');
            if (in_array($to, ['ready_for_signature', 'executed'], true) && $this->newestId($id) !== $newest) throw new RuntimeException('contracts.err_sas_newer');
            $this->db->update('contracts', $set, 'id = :id', [':id' => $id]);
            $this->logEvent($id, $c, 'status_changed', $detail);
            if ($exec !== null) {
                $ev = (int)($contract['signature_version_id'] ?: ($this->db->fetchOne(
                    "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0));
                (new ContractExecutionService($this->db))->record($id, 'exception', 'exception_pending', null, $ev ?: null, '', $exec, (int)$c['uid'] ?: null);
            }
            // A signature request is for the locked version: it ends when the lock does.
            if ($contract['status'] === 'ready_for_signature' && $to !== 'ready_for_signature') {
                require_once __DIR__ . '/../ContractSignatureService.php';
                (new ContractSignatureService($this->db, $this))->voidOpenFor($c, $id, 'status: ' . $to);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_status', 'contracts', $id,
                          ['old' => ['status' => $contract['status']], 'new' => $detail]);
        if ($to === 'legal_review' && !self::isLegalSide($c)) $this->tellLegal($c, $this->get($id) ?? $contract, $note);
    }

    /** A contract reached Legal: its owner, or the legal group, hears about it. Best effort; the status stands either way. */
    private function tellLegal(array $c, array $k, string $note): void
    {
        try {
            if (!class_exists('ContractPortalService')) require_once __DIR__ . '/../ContractPortalService.php';
            $mail = new EmailService($this->db, new Encryption());
            if (!$mail->isEnabled()) return;
            $who = trim((string)($c['name'] ?? '')) ?: 'A colleague';
            $sent = 0;
            foreach ((new ContractPortalService($this->db, $this))->legalRecipients($k) as $to) {
                $r = $mail->sendContractEmail('contract_renewal_alert', [
                    'headline' => 'Ready for legal review', 'contract_title' => (string)$k['title'],
                    'what' => $who . ' sent this contract to Legal for review.' . ($note !== '' ? "\nNote: " . $note : ''),
                    'party' => (string)($k['counterparty_name'] ?: ($k['vendor_name'] ?? '')), 'renewal' => '-', 'notice_deadline' => (string)($k['notice_deadline'] ?: '-'),
                    'expiration' => (string)($k['expiration_date'] ?: '-'), 'decision' => '-',
                    'value' => ($k['contract_value'] ?? null) !== null ? number_format((float)$k['contract_value'], 2) . ' ' . $k['currency'] : '-',
                    'contract_url' => baseUrl('legal-contract.php?id=' . (int)$k['id']),
                ], $to);
                if (!empty($r['success'])) $sent++;
            }
            $this->logEvent((int)$k['id'], ['uid' => 0, 'name' => 'system'], 'legal_review_notified', ['sent' => $sent]);
        } catch (Throwable $e) {
            error_log('Legal review email: ' . $e->getMessage());
        }
    }
}
