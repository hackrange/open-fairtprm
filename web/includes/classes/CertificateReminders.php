<?php
declare(strict_types=1);

/**
 * Certificates filed on a vendor's Documents tab: which ones run out, and the reminder email about them.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The recipients (Admin > Scheduler: active Cyber TPRM members, a list of addresses, or both) each get one email that
 * lists what is new to them: a certificate 30 days before it expires, and again once it has expired. A certificate with a later one of the same type on file is left out.
 * A certificate of insurance filed by hand counts too; one returned with the COI form has its own reminders.
 */
class CertificateReminders
{
    public const WARNING_DAYS = 30;
    public const MAX_EMAILS = 20;
    private const KEY_GROUP = 'certificate_reminder_cyber_tprm';
    private const KEY_EMAILS = 'certificate_reminder_emails';

    public function __construct(private Database $db)
    {
    }

    /** The saved choice: ['cyber_tprm' => bool, 'emails' => string[]]. Cyber TPRM until something else is saved. */
    public static function recipients(Database $db): array
    {
        $cfg = array_column($db->fetchAll('SELECT config_key, config_value FROM app_config WHERE config_key IN (:g, :e)',
            [':g' => self::KEY_GROUP, ':e' => self::KEY_EMAILS]), 'config_value', 'config_key');
        return ['cyber_tprm' => ($cfg[self::KEY_GROUP] ?? '1') === '1', 'emails' => self::parseEmails($cfg[self::KEY_EMAILS] ?? '') ?? []];
    }

    /** Addresses separated by commas, semicolons or line breaks, each once; null when one is wrong or there are too many. */
    public static function parseEmails(string $typed): ?array
    {
        $list = array_values(array_unique(array_map('strtolower', preg_split('/[\s,;]+/', $typed, -1, PREG_SPLIT_NO_EMPTY) ?: [])));
        foreach ($list as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
        }
        return count($list) > self::MAX_EMAILS ? null : $list;
    }

    /** Save the choice; true when it differs from the one before. */
    public static function saveRecipients(Database $db, bool $cyberTprm, array $emails): bool
    {
        $changed = self::recipients($db) != ['cyber_tprm' => $cyberTprm, 'emails' => $emails];
        foreach ([[self::KEY_GROUP, $cyberTprm ? '1' : '0', 'Certificate reminders go to Cyber TPRM'],
                  [self::KEY_EMAILS, implode(', ', $emails), 'Certificate reminders also go to these addresses']] as [$key, $value, $text]) {
            $db->query('INSERT INTO app_config (config_key, config_value, description) VALUES (:k, :v, :d)
                        ON DUPLICATE KEY UPDATE config_value = :v2', [':k' => $key, ':v' => $value, ':d' => $text, ':v2' => $value]);
        }
        return $changed;
    }

    /** Everyone a choice ('cyber_tprm', 'emails') stands for, each address once: [['id' => user id or null, 'email', 'full_name']]. */
    public static function people(Database $db, array $cfg): array
    {
        $out = [];
        if ($cfg['cyber_tprm']) {
            $members = $db->fetchAll(
                "SELECT DISTINCT u.id, u.email, u.full_name FROM users u
                 JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
                 WHERE g.group_name = 'cyber_tprm' AND u.is_active = 1 AND u.email <> ''"
            );
            foreach ($members as $u) $out[strtolower($u['email'])] ??= $u;
        }
        foreach ($cfg['emails'] as $email) {
            $out[$email] ??= $db->fetchOne('SELECT id, email, full_name FROM users WHERE is_active = 1 AND LOWER(email) = :e LIMIT 1', [':e' => $email])
                ?: ['id' => null, 'email' => $email, 'full_name' => ''];
        }
        return array_values($out);
    }

    /** Certificates that expire within $days or have expired, soonest first. */
    public function expiring(int $days, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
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
             UNION ALL
             SELECT vd.id, vd.vendor_request_id, 'Insurance', vd.contract_expiration_date, r.vendor_name,
                    DATEDIFF(vd.contract_expiration_date, :today3)
             FROM vendor_documents vd
             JOIN vendor_onboarding_requests r ON r.id = vd.vendor_request_id
             WHERE vd.document_type = 'contract' AND vd.contract_type = :coi AND vd.is_active = 1
               AND vd.contract_expiration_date <= DATE_ADD(:today4, INTERVAL " . $days . " DAY)
               AND NOT EXISTS (SELECT 1 FROM vendor_coi c WHERE c.document_id = vd.id AND c.assessment_id IS NOT NULL)
               AND NOT EXISTS (SELECT 1 FROM vendor_coi c
                   WHERE c.vendor_request_id = vd.vendor_request_id AND c.expiration_date > vd.contract_expiration_date)
               AND NOT EXISTS (
                   SELECT 1 FROM vendor_documents n
                   WHERE n.vendor_request_id = vd.vendor_request_id AND n.document_type = 'contract' AND n.contract_type = :coi2
                     AND n.is_active = 1 AND n.contract_expiration_date > vd.contract_expiration_date)
             ORDER BY certification_expiration_date, id
             LIMIT 5000",
            [':today' => $today, ':today2' => $today, ':today3' => $today, ':today4' => $today,
             ':coi' => VendorCoiService::DOC_TYPE, ':coi2' => VendorCoiService::DOC_TYPE]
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
        foreach (self::people($this->db, self::recipients($this->db)) as $p) {
            $new = [];
            foreach ($due as $row) {
                $key = [':d' => $row['id'], ':t' => $row['days_until_expiry'] < 0 ? 'expired' : 'warning',
                        ':e' => $row['certification_expiration_date']];
                $done = $this->db->fetchOne(
                    "SELECT id FROM vendor_contract_reminders WHERE vendor_document_id = :d
                       AND (recipient_user_id = :u OR LOWER(email_sent_to) = :m)
                       AND reminder_type = :t AND expiration_date = :e AND status = 'sent' LIMIT 1",
                    $key + [':u' => $p['id'], ':m' => strtolower($p['email'])]);
                if (!$done) $new[] = [$row, $key];
            }
            if (!$new) continue;
            if ($dryRun) { $st['emails']++; continue; }
            if (!$send($p, array_column($new, 0))) {
                $st['errors'][] = 'Email to ' . ($p['id'] ? 'user ' . $p['id'] : 'a listed address') . ' was not sent';
                continue;
            }
            $st['emails']++;
            foreach ($new as [, $key]) {
                $this->db->query(
                    "INSERT INTO vendor_contract_reminders
                        (vendor_document_id, recipient_user_id, reminder_type, expiration_date, status, email_sent_to, sent_at)
                     VALUES (:d, :u, :t, :e, 'sent', :m, NOW())
                     ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW()", $key + [':u' => $p['id'], ':m' => $p['email']]);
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
