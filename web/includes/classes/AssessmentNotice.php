<?php
declare(strict_types=1);

/**
 * "A vendor submitted an assessment": the optional email to the team (Admin > Email Settings > Vendor). Off by default.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * It goes to active Cyber TPRM members, a list of addresses, or both. It names the vendor and the assessment and links
 * to the answers, which need a sign-in; no answer is in the email. The person who asked for the assessment is not told.
 */
class AssessmentNotice
{
    private const KEYS = ['enabled' => 'assessment_submitted_email_enabled', 'cyber_tprm' => 'assessment_submitted_email_cyber_tprm',
        'emails' => 'assessment_submitted_email_recipients'];

    /** The saved choice: ['enabled' => bool, 'cyber_tprm' => bool, 'emails' => string[]]. */
    public static function settings(Database $db): array
    {
        $cfg = array_column($db->fetchAll('SELECT config_key, config_value FROM app_config WHERE config_key IN (:a, :b, :c)',
            [':a' => self::KEYS['enabled'], ':b' => self::KEYS['cyber_tprm'], ':c' => self::KEYS['emails']]), 'config_value', 'config_key');
        return ['enabled' => ($cfg[self::KEYS['enabled']] ?? '0') === '1', 'cyber_tprm' => ($cfg[self::KEYS['cyber_tprm']] ?? '1') === '1',
            'emails' => CertificateReminders::parseEmails($cfg[self::KEYS['emails']] ?? '') ?? []];
    }

    public static function save(Database $db, bool $enabled, bool $cyberTprm, array $emails): void
    {
        foreach ([[self::KEYS['enabled'], $enabled ? '1' : '0', 'Email the team when a vendor submits an assessment'],
                  [self::KEYS['cyber_tprm'], $cyberTprm ? '1' : '0', 'That email goes to Cyber TPRM'],
                  [self::KEYS['emails'], implode(', ', $emails), 'That email also goes to these addresses']] as [$key, $value, $text]) {
            $db->query('INSERT INTO app_config (config_key, config_value, description) VALUES (:k, :v, :d)
                        ON DUPLICATE KEY UPDATE config_value = :v2', [':k' => $key, ':v' => $value, ':d' => $text, ':v2' => $value]);
        }
    }

    /**
     * Send it for an assessment that was just submitted ($assessment is the row from before). Never throws: the
     * vendor's submission stands whatever happens to the email. False when nothing was sent.
     */
    public static function submitted(Database $db, array $assessment): bool
    {
        try {
            // Staff may submit a completed assessment again to correct it; a Shadow SaaS request has its own emails
            if (($assessment['status'] ?? '') === 'completed' || ($assessment['template_category'] ?? '') === 'user_request') return false;
            $cfg = self::settings($db);
            if (!$cfg['enabled']) return false;
            $to = array_column(CertificateReminders::people($db, $cfg), 'email');
            if (!$to) return false;
            $sent = (new EmailService($db, new Encryption()))->sendAssessmentSubmitted($to, $assessment);
            if ($sent) VendorAssessmentService::auditEvent($db, 'assessment_submitted_email', (int)$assessment['id'], ['recipients' => count($to)]);
            return $sent;
        } catch (Throwable $e) {
            error_log('Assessment submitted email failed: ' . $e->getMessage());
            return false;
        }
    }
}
