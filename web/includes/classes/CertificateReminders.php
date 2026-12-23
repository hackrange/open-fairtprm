<?php
declare(strict_types=1);

/**
 * Certificates filed on a vendor's Documents tab: which ones run out, and the reminder email about them.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every active Cyber TPRM member gets one email that lists what is new to them: a certificate 30 days before it
 * expires, and again once it has expired. A certificate with a later one of the same type on file is left out.
 */
class CertificateReminders
{
    public const WARNING_DAYS = 30;

    public function __construct(private Database $db)
    {
    }

    /** Certificates that expire within $days or have expired, soonest first. */
    public function expiring(int $days, ?string $today = null): array
    {
        $rows = $this->db->fetchAll(
            "SELECT vd.id, vd.vendor_request_id, vd.certification_type, vd.certification_expiration_date, r.vendor_name,
                    DATEDIFF(vd.certification_expiration_date, :today) AS days_until_expiry
             FROM vendor_documents vd
             JOIN vendor_onboarding_requests r ON r.id = vd.vendor_request_id
             WHERE vd.document_type = 'certification' AND vd.is_active = 1
               AND vd.certification_expiration_date <= DATE_ADD(:today2, INTERVAL " . $days . " DAY)
               AND NOT EXISTS (
                   SELECT 1 FROM vendor_documents n
                   WHERE n.vendor_request_id = vd.vendor_request_id AND n.document_type = 'certification' AND n.is_active = 1
                     AND COALESCE(n.certification_type, '') = COALESCE(vd.certification_type, '')
                     AND n.certification_expiration_date > vd.certification_expiration_date)
             ORDER BY vd.certification_expiration_date, vd.id
             LIMIT 5000",
            [':today' => $today ?? date('Y-m-d'), ':today2' => $today ?? date('Y-m-d')]
        );
        foreach ($rows as &$row) {
            $type = trim((string)$row['certification_type']);
            $row['label'] = $type === '' ? 'Certificate' : $type . ' certificate';
        }
        return $rows;
    }

    /** Send what is due. $send(recipient, rows) returns true when the email went out. */
    public function run(?string $today = null, bool $dryRun = false, ?callable $send = null): array
    {
        $st = ['certificates' => 0, 'emails' => 0, 'errors' => []];
        $due = $this->expiring(self::WARNING_DAYS, $today);
        $st['certificates'] = count($due);
        if (!$due) return $st;
        $send = $send ?? [$this, 'email'];
        $people = $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.email, u.full_name FROM users u
             JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
             WHERE g.group_name = 'cyber_tprm' AND u.is_active = 1 AND u.email <> ''"
        );
        foreach ($people as $p) {
            $new = [];
            foreach ($due as $row) {
                $key = [':d' => $row['id'], ':u' => $p['id'], ':t' => $row['days_until_expiry'] < 0 ? 'expired' : 'warning',
                        ':e' => $row['certification_expiration_date']];
                $done = $this->db->fetchOne(
                    "SELECT id FROM vendor_contract_reminders WHERE vendor_document_id = :d AND recipient_user_id = :u
                       AND reminder_type = :t AND expiration_date = :e AND status = 'sent'", $key);
                if (!$done) $new[] = [$row, $key];
            }
            if (!$new) continue;
            if ($dryRun) { $st['emails']++; continue; }
            if (!$send($p, array_column($new, 0))) {
                $st['errors'][] = 'Email to user ' . $p['id'] . ' was not sent';
                continue;
            }
            $st['emails']++;
            foreach ($new as [, $key]) {
                $this->db->query(
                    "INSERT INTO vendor_contract_reminders
                        (vendor_document_id, recipient_user_id, reminder_type, expiration_date, status, email_sent_to, sent_at)
                     VALUES (:d, :u, :t, :e, 'sent', :m, NOW())
                     ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW()", $key + [':m' => $p['email']]);
            }
        }
        return $st;
    }

    /** One email with every certificate that is new to this person. */
    public function email(array $person, array $rows): bool
    {
        return (new EmailService($this->db, new Encryption()))->sendCertificateReminder($person, $rows);
    }
}
