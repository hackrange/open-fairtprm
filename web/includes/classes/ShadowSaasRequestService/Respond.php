<?php
// ShadowSaasRequestService: The recipient side: token lookup, status, choosing, business onboarding, attestation and
// answers. A trait of ShadowSaasRequestService: methods only; its constants and properties stay on the class.

trait ShadowSaasRequestServiceRespond
{

    // ---------------------------------------------------------------------
    // Public link (shadow-saas-request.php)
    // ---------------------------------------------------------------------

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        $r = $this->db->fetchOne("SELECT * FROM shadow_saas_requests WHERE token_hash = :h", [':h' => self::hashToken($token)]);
        return $r ?: null;
    }

    public static function isExpired(array $req): bool
    {
        return !empty($req['expires_at']) && strtotime($req['expires_at']) < time();
    }

    /** Status for display: an open request past its expiry reads "expired". */
    public static function displayStatus(array $req): string
    {
        if (in_array($req['status'], self::OPEN_STATUSES, true) && self::isExpired($req)) return 'expired';
        return (string)$req['status'];
    }

    public function markOpened(array $req): void
    {
        if ($req['status'] === 'sent') {
            $this->db->update('shadow_saas_requests', ['status' => 'opened', 'opened_at' => date('Y-m-d H:i:s')],
                'id = :id AND status = :s', [':id' => (int)$req['id'], ':s' => 'sent']);
        }
    }

    /**
     * The user picked choice $index. Creates (or reuses) the form behind it and
     * returns ['uuid' => assessment token] or ['error' => key]. Switching to a
     * different choice before submitting closes the earlier form.
     */
    public function choose(array $req, int $index): array
    {
        if (!in_array($req['status'], self::OPEN_STATUSES, true)) return ['error' => 'closed'];
        if (self::isExpired($req)) return ['error' => 'expired'];
        $choices = $this->choices();
        if (!isset($choices[$index])) return ['error' => 'bad_choice'];
        $choice = $choices[$index];
        $assessments = new VendorAssessmentService();

        // Same choice again: continue the form already started.
        if ($req['assessment_id'] && (int)$req['choice_index'] === $index && (int)$req['template_id'] === $choice['template_id']) {
            $a = $assessments->getAssessmentById((int)$req['assessment_id']);
            if ($a && $a['status'] !== 'completed' && !$assessments->isExpired($a)) return ['uuid' => $a['uuid']];
        }
        // A different choice: retire the earlier, unsubmitted form.
        if ($req['assessment_id']) {
            $this->db->update('vendor_assessments', ['expires_at' => date('Y-m-d H:i:s', time() - 1)],
                'id = :id AND status != :done', [':id' => (int)$req['assessment_id'], ':done' => 'completed']);
        }

        $days = max(1, (int)ceil((strtotime($req['expires_at']) - time()) / 86400));
        $sentBy = $req['sent_by'] ? (int)$req['sent_by'] : null;
        $vendorRequestId = null;
        if ($choice['kind'] === 'business') {
            if (!$sentBy) return ['error' => 'no_owner'];
            $vendorRequestId = $this->createBusinessDraft($req, $sentBy);
        }
        $created = $assessments->createAssessment(
            $choice['template_id'],
            (string)$req['app_name'],
            (string)$req['requester_email'],
            $req['requester_name'] ?: null,
            // No contact email: the reminder cron mails vendor wording to any
            // assessment that has one, and these forms have their own lifecycle.
            null,
            $vendorRequestId,
            $sentBy,
            $days
        );
        $this->db->update('shadow_saas_requests', [
            'status'            => 'in_progress',
            'choice_index'      => $index,
            'choice_label'      => $choice['label'],
            'choice_kind'       => $choice['kind'],
            'template_id'       => $choice['template_id'],
            'assessment_id'     => (int)$created['id'],
            'vendor_request_id' => $vendorRequestId,
            'chosen_at'         => date('Y-m-d H:i:s'),
        ], 'id = :id', [':id' => (int)$req['id']]);
        return ['uuid' => $created['uuid']];
    }

    /**
     * Business Use (or Onboard on an approved request): a draft vendor
     * onboarding request owned by $ownerId, normally whoever sent the request
     * (so it shows up in their vendor list like any onboarding draft).
     * Reuses the draft of an earlier Business choice on this request.
     */
    private function createBusinessDraft(array $req, int $ownerId): int
    {
        if (!empty($req['vendor_request_id'])) {
            $v = $this->db->fetchOne("SELECT id, status FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$req['vendor_request_id']]);
            if ($v && $v['status'] === 'draft') return (int)$v['id'];
        }
        require_once dirname(__DIR__, 2) . '/partials/shadow-saas-helpers.php';
        $entry = $req['shadow_saas_id']
            ? $this->db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => (int)$req['shadow_saas_id']])
            : null;
        if (!$entry) {
            $entry = ['vendor_name' => $req['app_name'], 'vendor_domain' => normalizeVendorDomain((string)$req['app_domain']), 'relationship_manager' => null];
        }
        $data = shadowSaasOnboardDraftData($entry, $ownerId);
        if (empty($data['relationship_manager'])) {
            $data['relationship_manager'] = trim(($req['requester_name'] ?? '') . ' <' . $req['requester_email'] . '>');
        }
        $data['last_autosave'] = date('Y-m-d H:i:s');
        $vid = (int)$this->db->insert('vendor_onboarding_requests', $data);
        $this->db->insert('vendor_onboarding_stakeholders', [
            'request_id' => $vid, 'user_id' => $ownerId, 'role' => 'owner', 'assigned_by' => $ownerId,
        ]);
        return $vid;
    }

    /**
     * Onboard the app of an approved request (e.g. Personal Use the company now
     * wants to own): a draft vendor owned by $by, and the app leaves Shadow SaaS
     * the same way a Business submission does. Returns the vendor onboarding id,
     * or null when the request is not approved or already has a vendor.
     */
    public function onboard(int $id, int $by): ?int
    {
        $req = $this->get($id);
        if (!$req || $req['status'] !== 'approved') return null;
        if (!empty($req['vendor_request_id'])) {
            if ($this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$req['vendor_request_id']])) return null;
            $req['vendor_request_id'] = null;   // the linked vendor was deleted
        }
        $vid = $this->createBusinessDraft($req, $by);
        $this->db->update('shadow_saas_requests', ['vendor_request_id' => $vid], 'id = :id', [':id' => $id]);
        $req['vendor_request_id'] = $vid;
        $this->finishBusinessOnboard($req);
        return $vid;
    }

    /** The open request behind a public assessment, or null. */
    public function getByAssessment(int $assessmentId): ?array
    {
        $r = $this->db->fetchOne("SELECT * FROM shadow_saas_requests WHERE assessment_id = :a ORDER BY id DESC LIMIT 1", [':a' => $assessmentId]);
        return $r ?: null;
    }

    /**
     * The User Request attestation from api/assessment-submit.php, recorded on
     * the request before the assessment is completed.
     */
    public function recordAttestation(int $assessmentId, string $first, string $last, string $ip, string $userAgent): void
    {
        $this->db->update('shadow_saas_requests', [
            'submitter_first_name' => mb_substr($first, 0, 100),
            'submitter_last_name'  => mb_substr($last, 0, 100),
            'submitter_ip'         => mb_substr($ip, 0, 45),
            'submitter_user_agent' => mb_substr($userAgent, 0, 500),
            'attested_at'          => date('Y-m-d H:i:s'),
        ], 'assessment_id = :a', [':a' => $assessmentId]);
    }

    /**
     * Hook from VendorAssessmentService::updateStatus('completed'). Marks the
     * request submitted, finishes the Shadow SaaS -> onboarding hand-off for a
     * Business choice, and emails the reviewers once. A re-submit (?edit=1)
     * keeps the first submission time and does not notify again.
     */
    public function onAssessmentCompleted(int $assessmentId): void
    {
        $req = $this->getByAssessment($assessmentId);
        if (!$req || !in_array($req['status'], array_merge(self::OPEN_STATUSES, ['submitted']), true)) return;
        $a = $this->db->fetchOne("SELECT submitter_name, submitter_ip_address, attested_at FROM vendor_assessments WHERE id = :id", [':id' => $assessmentId]);
        $upd = ['status' => 'submitted'];
        if (empty($req['submitted_at'])) $upd['submitted_at'] = date('Y-m-d H:i:s');
        // Business (onboarding) forms use the standard attestation; keep its IP/time on the request too.
        if (empty($req['attested_at']) && $a) {
            $upd['submitter_ip'] = $a['submitter_ip_address'] ?: null;
            $upd['attested_at'] = $a['attested_at'] ?: null;
        }
        $this->db->update('shadow_saas_requests', $upd, 'id = :id', [':id' => (int)$req['id']]);

        if ($req['choice_kind'] === 'business' && $req['vendor_request_id']) {
            $this->finishBusinessOnboard($req);
        }
        if (empty($req['notified_at'])) {
            $this->notifySubmitted((int)$req['id']);
        }
    }

    /**
     * The business form is in: the app is now a vendor in onboarding review, so
     * it leaves Shadow SaaS the same way Onboard does (Grip telemetry copied to
     * the vendor, then the shadow_saas row removed).
     */
    private function finishBusinessOnboard(array $req): void
    {
        $entry = $req['shadow_saas_id']
            ? $this->db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => (int)$req['shadow_saas_id']])
            : null;
        if (!$entry) return;
        $vid = (int)$req['vendor_request_id'];
        if (($entry['source'] ?? '') === 'grip' && !empty($entry['grip_id'])) {
            try {
                require_once __DIR__ . '/../GripService.php';
                (new GripService())->stampVendorFromApp($vid, (string)$entry['grip_id']);
            } catch (Throwable $e) {
                error_log('Shadow SaaS request ' . $req['id'] . ' Grip data for vendor ' . $vid . ' failed: ' . $e->getMessage());
            }
        }
        $this->db->query("DELETE FROM shadow_saas WHERE id = ?", [(int)$entry['id']]);
    }

    /** Email the reviewers that a form came in. Returns the number of emails sent. */
    public function notifySubmitted(int $id): int
    {
        $req = $this->get($id);
        if (!$req) return 0;
        $to = self::recipients();
        if (!$to) return 0;
        $mail = new EmailService($this->db, new Encryption());
        if (!$mail->isEnabled()) return 0;
        $answers = $req['assessment_id'] ? $this->answers((int)$req['assessment_id']) : [];
        $sent = 0;
        foreach ($to as $addr) {
            $r = $mail->sendShadowSaasRequestSubmitted($req, $answers, $addr);
            if (!empty($r['success'])) $sent++;
        }
        if ($sent > 0) {
            $this->db->update('shadow_saas_requests', ['notified_at' => date('Y-m-d H:i:s')], 'id = :id', [':id' => $id]);
        }
        return $sent;
    }

    /**
     * The visible questions and answers of a submitted form, in template order:
     * list of ['section' => ..., 'question' => ..., 'answer' => string].
     */
    public function answers(int $assessmentId): array
    {
        $a = $this->db->fetchOne("SELECT template_id FROM vendor_assessments WHERE id = :id", [':id' => $assessmentId]);
        if (!$a) return [];
        $svc = new VendorAssessmentService();
        $responses = $svc->getResponses($assessmentId);
        $out = [];
        foreach ($svc->getSections((int)$a['template_id']) as $s) {
            foreach ($svc->getQuestions((int)$s['id'], $assessmentId) as $q) {
                if (!$svc->isQuestionVisible($q, $responses)) continue;
                $raw = $responses[$q['id']]['response_value'] ?? null;
                if ($raw === null || $raw === '') continue;
                $dec = json_decode((string)$raw, true);
                $val = is_array($dec) ? implode(', ', array_map('strval', $dec)) : (string)$raw;
                if ($q['question_type'] === 'file') $val = '[file]';
                $out[] = ['section' => (string)$s['name'], 'question' => (string)$q['question_text'], 'answer' => $val];
            }
        }
        return $out;
    }
}
