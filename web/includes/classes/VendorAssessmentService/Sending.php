<?php
// VendorAssessmentService: Send bookkeeping and access: undelivered notices, initial send, send context, send groups
// and outcomes. A trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceSending
{

    /**
     * A workflow could not email its assessment: send the vendor's stakeholder
     * the link and the reason, unless the stakeholder was the one it failed to
     * reach. Returns audit fields describing what happened.
     */
    private function tellStakeholderUndelivered(EmailService $emailService, int $vendorRequestId, string $failedEmail, string $ruleLabel, string $reason,
                                                string $vendorName, string $assessmentUrl, int $templateId, ?string $fullName, string $expiresAt): array
    {
        $stakeholder = $vendorRequestId > 0 ? self::stakeholderFor($this->db, $vendorRequestId) : null;
        if (!$stakeholder || $stakeholder['email'] === $failedEmail) {
            return [];
        }
        $note = 'The workflow rule "' . $ruleLabel . '" created this assessment for ' . $vendorName
              . ' but could not email it. ' . $reason . ' '
              . 'Send the vendor the link below, or add their contact email and use Email on the vendor\'s Assessments tab.';
        $r = $emailService->sendAssessmentEmail(
            $stakeholder['email'], $vendorName, $assessmentUrl, null, $templateId, $fullName, $expiresAt, null,
            ['stakeholder_note' => $note, 'to_name' => $stakeholder['name'] ?? '']
        );
        return [
            'stakeholder_email'    => $stakeholder['email'],
            'stakeholder_delivery' => !empty($r['success']) ? 'notified_undelivered' : 'copy_failed',
        ];
    }

    /**
     * Record that an assessment's first email went out, so the reminders cron
     * (phase 1, initial send) does not send it again.
     */
    public static function recordInitialSend(Database $db, int $assessmentId, string $email, ?string $expiresAt): void
    {
        try {
            $expiresDate = $expiresAt ? date('Y-m-d', strtotime($expiresAt)) : date('Y-m-d', strtotime('+30 days'));
            $db->query(
                "INSERT INTO vendor_assessment_reminders (assessment_id, reminder_type, expires_at, sent_at, email_sent_to, status)
                 VALUES (?, 'initial', ?, NOW(), ?, 'sent')
                 ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW(), email_sent_to = VALUES(email_sent_to)",
                [$assessmentId, $expiresDate, $email]
            );
        } catch (Throwable $e) {
            error_log('Assessment reminder tracking insert failed: ' . $e->getMessage());
        }
    }

    /**
     * Email an existing assessment's link to $to, write the audit entry and note the send for the reminder job.
     * Used by the Email window and by Resend. Returns ['success' => bool, 'message' => string].
     */
    public static function emailLink(Database $db, EmailService $mail, int $assessmentId, string $to, int $userId, string $trigger): array
    {
        $a = $db->fetchOne(
            'SELECT va.id, va.uuid, va.vendor_name, va.vendor_contact_name, va.template_id, va.expires_at, va.status,
                    vor.primary_contact_details AS full_name, t.name AS assessment_name
             FROM vendor_assessments va
             LEFT JOIN vendor_onboarding_requests vor ON vor.id = va.vendor_request_id
             LEFT JOIN assessment_templates t ON t.id = va.template_id
             WHERE va.id = :id', [':id' => $assessmentId]);
        if (!$a || $a['status'] === 'completed') return ['success' => false, 'message' => 'This assessment is already completed.'];
        $r = $mail->sendAssessmentEmail($to, (string)$a['vendor_name'], baseUrl('vendor-assessment.php?token=' . rawurlencode((string)$a['uuid'])),
            $a['vendor_contact_name'] ?: null, $a['template_id'] ? (int)$a['template_id'] : null, $a['full_name'] ?: null,
            $a['expires_at'] ?: null, $a['assessment_name'] ?: null);
        $ok = !empty($r['success']);
        self::auditEvent($db, $ok ? 'assessment_sent' : 'assessment_send_failed', $assessmentId, [
            'recipient_email' => $to,
            'recipient_name'  => $a['vendor_contact_name'] ?: null,
            'trigger'         => $trigger,
            'error'           => $ok ? null : ($r['message'] ?? null),
        ], $userId);
        if ($ok) self::recordInitialSend($db, $assessmentId, $to, $a['expires_at'] ?: null);
        return ['success' => $ok, 'message' => (string)($r['message'] ?? '')];
    }

    /**
     * The signed-in user's standing for sending assessments:
     *   full        admin, super admin or cyber_tprm: may send any template
     *   groups      their active ACL group names (lowercase)
     *   assigned    holds assessment.send_assigned (send templates listing a group of theirs)
     *   all_vendors may act on every vendor (onboarding.read or an org-wide group)
     */
    public static function sendContext(): array
    {
        $session = Session::getInstance();
        $auth = Auth::getInstance();
        $acl = ACL::getInstance();
        $full = (bool)$session->get('is_super_admin') || $auth->isAdmin()
            || $acl->hasGroup(['administrator', 'cyber_tprm']);
        return [
            'full'        => $full,
            'groups'      => array_map('strtolower', $acl->getUserGroups()),
            'assigned'    => $acl->hasPermission('assessment.send_assigned'),
            'all_vendors' => $full || $acl->hasPermission('onboarding.read')
                || $acl->hasGroup(['procurement', 'legal']),
        ];
    }

    /** The ACL group names a template's send_groups lists (sanitized, lowercase). */
    public static function templateSendGroups($raw): array
    {
        $list = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($list)) return [];
        $out = [];
        foreach ($list as $g) {
            $g = strtolower(trim((string)$g));
            if ($g !== '' && preg_match('/^[a-z0-9_]{1,64}$/', $g) && !in_array($g, $out, true)) $out[] = $g;
        }
        return $out;
    }

    /**
     * How a user may send one template:
     *   full     admin / cyber_tprm: any template, any vendor
     *   assigned the template lists one of the user's groups and they hold
     *            assessment.send_assigned
     *   deny     the template lists groups and none applies to the user
     *   default  the template lists no groups: the page's usual rules apply
     */
    public static function templateSendAccess(array $template, array $ctx): string
    {
        // A template of a module that is off (Admin > Features) cannot be sent.
        if (!self::moduleEnabled($template['module'] ?? null)) return 'deny';
        if (!empty($ctx['full'])) return 'full';
        $groups = self::templateSendGroups($template['send_groups'] ?? null);
        if (!$groups) return 'default';
        if (!empty($ctx['assigned']) && array_intersect($groups, $ctx['groups'] ?? [])) return 'assigned';
        return 'deny';
    }

    /**
     * May this user send or resend this assessment? Org-wide reviewers (admin,
     * cyber_tprm, procurement) may; anyone else only when they created the
     * assessment, created its vendor, or are linked to the vendor as stakeholder
     * or alternate (the scope vendor-assessments.php lists for them). Callers
     * refuse auditors before asking: they are read-only on assessments.
     */
    public static function canSendAssessment(Database $db, array $assessment, int $userId, bool $isReviewer, ?array $ctx = null): bool
    {
        // A template can name the groups allowed to send it (send_groups). That
        // restriction wins over the reviewer shortcut: only admin, cyber_tprm and
        // members of a listed group holding assessment.send_assigned may send it.
        $ctx = $ctx ?? self::sendContext();
        $tpl = $db->fetchOne('SELECT id, send_groups, module FROM assessment_templates WHERE id = :id',
            [':id' => (int)($assessment['template_id'] ?? 0)]) ?: [];
        $access = self::templateSendAccess($tpl, $ctx);
        if ($access === 'full') return true;
        if ($access === 'deny') return false;
        if ($access === 'assigned' && !empty($ctx['all_vendors'])) return true;
        if ($access === 'default' && $isReviewer) return true;
        if ($userId <= 0) return false;
        if ((int)($assessment['created_by'] ?? 0) === $userId) return true;
        $vrid = (int)($assessment['vendor_request_id'] ?? 0);
        if ($vrid <= 0) return false;
        return !empty($db->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_requests r
             WHERE r.id = :rid AND (r.created_by = :uid
               OR EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders s WHERE s.request_id = r.id AND s.user_id = :uid2))',
            [':rid' => $vrid, ':uid' => $userId, ':uid2' => $userId]
        ));
    }

    /**
     * May the signed-in user be handed this assessment's link (Copy link, the Edit link, a fillable export that
     * carries it)? The link is the key to the vendor form, so it leaves the server only for people who may send
     * that assessment. Auditors never get it, and a user request form's link is for administrators and Cyber TPRM.
     */
    public static function mayHoldLink(Database $db, array $assessment, ?array $ctx = null): bool
    {
        $uid = (int)(Auth::getInstance()->getUserId() ?: 0);
        if ($uid <= 0) return false;
        $ctx = $ctx ?? self::sendContext();
        if (!empty($ctx['full'])) return true;
        $acl = ACL::getInstance();
        if ($acl->hasGroup('auditor')) return false;
        $category = $assessment['template_category'] ?? null;
        if ($category === null) {
            $category = $db->fetchOne('SELECT category FROM assessment_templates WHERE id = :id',
                [':id' => (int)($assessment['template_id'] ?? 0)])['category'] ?? '';
        }
        if ($category === 'user_request') return false;
        $reviewer = $acl->hasGroup(['procurement', 'legal']);
        if (!$reviewer && !$acl->hasGroup('stakeholder') && empty($ctx['assigned'])) return false;
        return self::canSendAssessment($db, $assessment, $uid, $reviewer, $ctx);
    }

    /**
     * Blank the link of every row the signed-in user may not hold (see mayHoldLink), so no view can print it by
     * mistake. Each row keeps has_link: whether the assessment has a link at all.
     */
    public static function withholdLinks(Database $db, array $rows): array
    {
        $ctx = self::sendContext();
        foreach ($rows as &$r) {
            $r['has_link'] = !empty($r['uuid']);
            if (!empty($r['uuid']) && !self::mayHoldLink($db, $r, $ctx)) $r['uuid'] = '';
        }
        unset($r);
        return $rows;
    }

    /**
     * The latest email outcome of each assessment, from the audit log:
     * [assessment_id => ['ok' => bool, 'at' => UTC 'Y-m-d H:i:s', 'to' => email, 'error' => ?string]].
     * Assessments never emailed are absent.
     */
    public static function lastSendOutcomes(Database $db, array $assessmentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $assessmentIds), fn($i) => $i > 0)));
        if (!$ids) return [];
        $out = [];
        try {
            $rows = $db->fetchAll(
                "SELECT record_id, action, new_values, created_at FROM audit_log
                 WHERE table_name = 'vendor_assessments'
                   AND action IN ('assessment_sent', 'assessment_send_failed')
                   AND record_id IN (" . implode(',', $ids) . ")
                 ORDER BY id"
            );
        } catch (Throwable $e) {
            error_log('lastSendOutcomes lookup failed: ' . $e->getMessage());
            return [];
        }
        foreach ($rows as $r) {
            $v = json_decode((string)$r['new_values'], true) ?: [];
            $out[(int)$r['record_id']] = [
                'ok'    => $r['action'] === 'assessment_sent',
                'at'    => (string)$r['created_at'],
                'to'    => (string)($v['recipient_email'] ?? ''),
                'error' => isset($v['error']) ? (string)$v['error'] : null,
            ];
        }
        return $out;
    }
}
