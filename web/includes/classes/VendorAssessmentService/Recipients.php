<?php
// VendorAssessmentService: Audit events, assessment recipients and stakeholders. A trait of VendorAssessmentService:
// methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceRecipients
{

    /**
     * Audit an assessment lifecycle event (assessment_sent, _reminder_sent,
     * _send_failed, _answered) with who it concerns: the vendor, the assessment,
     * and whatever the caller adds (recipient_email, trigger, ...). Works from
     * web requests and cron. Never throws. The magic-link uuid is never logged:
     * it is the respondent's credential.
     */
    public static function auditEvent(Database $db, string $action, int $assessmentId, array $details = [], ?int $userId = null): void
    {
        $row = null;
        try {
            $row = $db->fetchOne(
                "SELECT a.vendor_name, a.vendor_request_id, a.vendor_contact_name, a.vendor_contact_email, a.status, t.name AS assessment_name
                 FROM vendor_assessments a LEFT JOIN assessment_templates t ON t.id = a.template_id
                 WHERE a.id = :id",
                [':id' => $assessmentId]
            );
        } catch (Throwable $e) {
            error_log('Assessment audit lookup failed: ' . $e->getMessage());
        }
        $values = [
            'vendor_name'       => $row['vendor_name'] ?? null,
            'assessment_name'   => $row['assessment_name'] ?? null,
            'assessment_id'     => $assessmentId,
            'vendor_request_id' => isset($row['vendor_request_id']) ? (int)$row['vendor_request_id'] : null,
        ] + $details;
        unset($values['uuid']);
        Auth::recordEvent($userId, $action, 'vendor_assessments', $assessmentId, array_filter($values, fn($v) => $v !== null && $v !== ''));
    }

    /**
     * Who a vendor's assessments go to: the questionnaire respondent when the
     * vendor has one ticked as the default, else the primary contact. $vendor is
     * a vendor_onboarding_requests row; the respondent columns are read by id
     * when the row does not carry them. Returns ['email', 'name', 'source'].
     */
    public static function assessmentRecipientFor(Database $db, array $vendor): array
    {
        if (!array_key_exists('questionnaire_respondent_default', $vendor) && !empty($vendor['id'])) {
            try {
                $r = $db->fetchOne("SELECT questionnaire_respondent_email, questionnaire_respondent_name, questionnaire_respondent_default FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$vendor['id']]);
                if ($r) $vendor += $r;
            } catch (Throwable $e) {
                // Columns not there yet: fall back to the primary contact.
            }
        }
        $resp = strtolower(trim((string)($vendor['questionnaire_respondent_email'] ?? '')));
        if ((int)($vendor['questionnaire_respondent_default'] ?? 0) === 1 && filter_var($resp, FILTER_VALIDATE_EMAIL)) {
            // Their own name when given; never the primary contact's (a different person).
            $rName = trim((string)($vendor['questionnaire_respondent_name'] ?? ''));
            return ['email' => $resp, 'name' => $rName !== '' ? $rName : null, 'source' => 'respondent'];
        }
        $primary = trim((string)($vendor['primary_contact_email'] ?? ''));
        $name = trim((string)($vendor['primary_contact_details'] ?? ''));
        return ['email' => $primary, 'name' => $name !== '' ? $name : null, 'source' => 'primary'];
    }

    /**
     * The internal stakeholder for a vendor: the assigned stakeholder, else the
     * user who created the vendor (the same rule the vendor page displays).
     * Returns ['email', 'name'] or null when nobody with a valid email is found.
     */
    public static function stakeholderFor(Database $db, int $vendorRequestId): ?array
    {
        if ($vendorRequestId <= 0) return null;
        try {
            $u = $db->fetchOne(
                "SELECT u.full_name, u.username, u.email
                 FROM vendor_onboarding_stakeholders vs
                 JOIN users u ON vs.user_id = u.id
                 WHERE vs.request_id = :rid AND vs.role = 'stakeholder'
                 ORDER BY vs.assigned_at DESC
                 LIMIT 1",
                [':rid' => $vendorRequestId]
            );
            if (!$u) {
                $u = $db->fetchOne(
                    "SELECT u.full_name, u.username, u.email
                     FROM vendor_onboarding_requests r
                     JOIN users u ON u.id = r.created_by
                     WHERE r.id = :rid",
                    [':rid' => $vendorRequestId]
                );
            }
        } catch (Throwable $e) {
            error_log('stakeholderFor lookup failed: ' . $e->getMessage());
            return null;
        }
        $email = strtolower(trim((string)($u['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
        $name = trim((string)($u['full_name'] ?? '')) ?: trim((string)($u['username'] ?? ''));
        return ['email' => $email, 'name' => $name !== '' ? $name : null];
    }
}
