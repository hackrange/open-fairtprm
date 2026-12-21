<?php
// VendorCoiService: the insurance a contract requires, the gaps against the vendor's COI, and asking the vendor for one.

trait VendorCoiRequirements
{
    /** [coverage => minimum limit] for a contract. */
    public function requirements(int $contractId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT coverage, min_limit FROM contract_insurance_requirements WHERE contract_id = :c", [':c' => $contractId]) as $r) {
            if (in_array($r['coverage'], self::COVERAGES, true)) $out[$r['coverage']] = (float)$r['min_limit'];
        }
        return $out;
    }

    /**
     * Replace a contract's requirements from the form: req[<coverage>] = minimum (blank = not required).
     * Callers check the user may edit the contract. Returns the new requirements.
     */
    public function saveRequirements(int $contractId, array $in, int $userId): array
    {
        $want = [];
        foreach (self::COVERAGES as $c) {
            $raw = trim((string)($in[$c] ?? ''));
            if ($raw === '') continue;
            $v = self::parseLimit($raw);
            if ($v === null) throw new RuntimeException('contracts.err_coi_limit');
            $want[$c] = $v;
        }
        $old = $this->requirements($contractId);
        $this->db->beginTransaction();
        try {
            $this->db->query("DELETE FROM contract_insurance_requirements WHERE contract_id = :c", [':c' => $contractId]);
            foreach ($want as $c => $v) {
                $this->db->insert('contract_insurance_requirements', ['contract_id' => $contractId, 'coverage' => $c,
                                  'min_limit' => $v, 'updated_by' => $userId ?: null]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        if ($old != $want) {
            Auth::recordEvent($userId, 'contract_insurance_saved', 'contracts', $contractId, ['old' => $old, 'new' => $want]);
        }
        return $want;
    }

    /**
     * What is wrong with the vendor's insurance for this contract. Each gap: [code, coverage?, need?, have?].
     * Codes: no_coi, expired, expiring, undated, missing (a required coverage not shown), below (under the minimum).
     * No requirements means no gaps.
     */
    public function gaps(array $reqs, ?array $coi): array
    {
        if (!$reqs) return [];
        if (!$coi) return [['code' => 'no_coi']];
        $out = [];
        // A certificate about to expire is no gap when the renewed one is already on file and follows without a break.
        $next = $coi['next'] ?? null;
        $renewed = $coi['status'] === 'expiring' && $next && !empty($next['expiration_date'])
            && $next['effective_date'] <= date('Y-m-d', strtotime($coi['expiration_date'] . ' +1 day'));
        if ($coi['status'] === 'future') {
            $out[] = ['code' => 'future', 'date' => $coi['effective_date']];
        } elseif (in_array($coi['status'], ['expired', 'expiring', 'undated'], true) && !$renewed) {
            $out[] = ['code' => $coi['status'], 'date' => $coi['expiration_date']];
        }
        foreach ($reqs as $c => $need) {
            [$have] = self::effectiveLimit($coi, $c);
            if ($have === null) $out[] = ['code' => 'missing', 'coverage' => $c, 'need' => $need];
            elseif ($have < $need) $out[] = ['code' => 'below', 'coverage' => $c, 'need' => $need, 'have' => $have];
        }
        return $out;
    }

    /** Gaps that block (everything but a COI that is about to expire). */
    public static function blocking(array $gaps): array
    {
        return array_values(array_filter($gaps, fn($g) => $g['code'] !== 'expiring'));
    }

    /** The COI form already out with this vendor (not completed, not expired), or null. */
    public function openRequest(int $vendorRequestId): ?array
    {
        $tpl = self::templateId($this->db);
        if (!$tpl || $vendorRequestId <= 0) return null;
        return $this->db->fetchOne("SELECT id, vendor_email, created_at, expires_at FROM vendor_assessments
                 WHERE template_id = :t AND vendor_request_id = :v AND status IN ('pending', 'in_progress')
                   AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY id DESC LIMIT 1",
                 [':t' => $tpl, ':v' => $vendorRequestId]) ?: null;
    }

    /**
     * Send the COI form to the vendor's assessment contact. The signed-in sender must be allowed to send the template;
     * $system (the daily reminder job, no session) skips that check and sends on behalf of $userId.
     * Returns ['assessment_id', 'email', 'emailed' => bool]. Errors are contracts.err_coi_* keys.
     */
    public function request(int $vendorRequestId, int $userId, bool $system = false): array
    {
        require_once __DIR__ . '/../VendorAssessmentService.php';
        $tplId = self::templateId($this->db);
        $tpl = $tplId ? $this->db->fetchOne("SELECT id, send_groups, module FROM assessment_templates WHERE id = :id", [':id' => $tplId]) : null;
        if (!$tpl || (!$system && !in_array(VendorAssessmentService::templateSendAccess($tpl, VendorAssessmentService::sendContext()), ['full', 'assigned'], true))) {
            throw new RuntimeException('contracts.err_coi_send_denied');
        }
        $vendor = $this->db->fetchOne("SELECT * FROM vendor_onboarding_requests WHERE id = :v", [':v' => $vendorRequestId]);
        if (!$vendor) throw new RuntimeException('contracts.err_coi_no_vendor');
        if ($this->openRequest($vendorRequestId)) throw new RuntimeException('contracts.err_coi_open');
        $to = VendorAssessmentService::assessmentRecipientFor($this->db, $vendor);
        $email = (string)$to['email']; $name = $to['name'];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('contracts.err_coi_no_contact');

        $vas = new VendorAssessmentService($this->db);
        $created = $vas->createAssessment($tplId, (string)$vendor['vendor_name'], $email, $name ?: null, $email, $vendorRequestId, $userId, 30);
        $aid = (int)$created['id'];
        $emailed = false;
        try {
            require_once __DIR__ . '/../EmailService.php';
            $mail = new EmailService($this->db, $this->enc());
            if ($mail->isEnabled()) {
                $url = baseUrl('vendor-assessment.php?token=' . rawurlencode((string)$created['uuid']));
                $r = $mail->sendAssessmentEmail($email, (string)$vendor['vendor_name'], $url, $name ?: null, $tplId, null, $created['expires_at'] ?? null);
                $emailed = !empty($r['success']);
                VendorAssessmentService::auditEvent($this->db, $emailed ? 'assessment_sent' : 'assessment_send_failed', $aid,
                    ['recipient_email' => $email, 'recipient_name' => $name, 'trigger' => $system ? 'coi_reminder' : 'coi_request',
                     'error' => $emailed ? null : ($r['message'] ?? null)], $userId);
                if ($emailed) VendorAssessmentService::recordInitialSend($this->db, $aid, $email, $created['expires_at'] ?? null);
            }
        } catch (Throwable $e) {
            error_log('COI request email failed for assessment ' . $aid . ': ' . $e->getMessage());
        }
        return ['assessment_id' => $aid, 'email' => $email, 'emailed' => $emailed];
    }
}
