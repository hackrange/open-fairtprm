<?php
/**
 * Email Service - The Carrier Pigeon of the TPRM System
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This wraps the Composer-managed PHPMailer (6.x) and turns it into a
 * convenient email-slinging machine. It pulls all SMTP settings straight from
 * the database so nobody has to hardcode credentials like a caveman. The main gig
 * is firing off annual vendor review reminder emails -- you know, the ones everyone
 * ignores until the third "OVERDUE" notice. Handles encryption for passwords too,
 * because storing plaintext SMTP creds is a fireable offense.
 *
 * SECURITY: PHPMailer is loaded from Composer (vendor/) instead of the old
 * hand-vendored 5.2.9 copy, which carried the CVE-2016-10033/10045 mail-transport
 * RCE (GHSA-5f37-gxvh-23v6). This class only ever uses the SMTP transport, but the
 * ancient bundled library is removed outright so the vulnerable code no longer
 * ships at all.
 */

use PHPMailer\PHPMailer\PHPMailer;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/EmailService/Transport.php';
require_once __DIR__ . '/EmailService/Templates.php';
require_once __DIR__ . '/EmailService/AdminSends.php';
require_once __DIR__ . '/EmailService/Assessments.php';
require_once __DIR__ . '/EmailService/Notices.php';
require_once __DIR__ . '/EmailService/Alerts.php';
require_once __DIR__ . '/EmailService/ShadowSaas.php';
require_once __DIR__ . '/EmailService/Legal.php';


class EmailService {
    use EmailServiceTransport,
        EmailServiceTemplates,
        EmailServiceAdminSends,
        EmailServiceAssessments,
        EmailServiceNotices,
        EmailServiceAlerts,
        EmailServiceShadowSaas,
        EmailServiceLegal;

    private $db;
    private $encryption;
    private $config = [];
    private $enabled = false;  // Guilty until proven innocent -- emails stay off until config says otherwise
    private $graphAccessToken = null;
    private $graphTokenExpiry = 0;

    /**
     * Constructor - Wire up the database and encryption, then go raid the config table.
     * If the DB or encryption blows up here, well, no emails for anyone today.
     */
    public function __construct(Database $db, Encryption $encryption) {
        $this->db = $db;
        $this->encryption = $encryption;
        $this->loadConfig();
    }

    /**
     * Returns the factory-default template content for a given category and key.
     * Used by the admin UI's "Reset to Default" button. Static so it can be called
     * without an EmailService instance.
     *
     * @return array|null ['subject' => string, 'html' => string, 'text' => string] or null
     */
    public static function getDefaultTemplateContent(string $category, string $key): ?array
    {
        $defaults = [
            'vendor' => require __DIR__ . '/Email/VendorTemplates.php',
            'stakeholder' => require __DIR__ . '/Email/StakeholderTemplates.php',
            'procurement' => require __DIR__ . '/Email/ProcurementTemplates.php',
            'legal' => require __DIR__ . '/Email/LegalTemplates.php',
            'shadow_saas' => require __DIR__ . '/Email/ShadowSaasTemplates.php',
            'grc' => require __DIR__ . '/Email/GrcTemplates.php',
        ];

        return $defaults[$category][$key] ?? null;
    }

    // =========================================================================
    // BREACH / CYBER ALERT EMAIL
    // =========================================================================

}
