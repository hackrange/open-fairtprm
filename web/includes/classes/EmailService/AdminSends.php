<?php
// EmailService: Seeding default templates, the annual review reminder and admin test sends. A trait of EmailService:
// methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceAdminSends
{
    /**
     * Seeds the email_templates table with factory defaults if it exists but is empty.
     * Called from the admin email settings page on first load after migration.
     * Uses getDefaultTemplateContent() so there's one source of truth for defaults.
     *
     * @param Database $db The database instance
     * @return bool True if templates were seeded, false otherwise
     */
    public static function seedDefaultTemplates(Database $db): bool
    {
        try {
            // Define the templates to seed: [category, key, display_name, available_variables]
            $templates = [
                ['vendor', 'assessment_request', 'Assessment Request (Default)', '["vendor_name","assessment_name","sender_name","question_count","time_needed","assessment_url","greeting","contact_name","full_name","from_name","company_name","expires_at","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['vendor', 'assessment_7_days_before', 'Assessment Reminder - 7 Days', '["vendor_name","assessment_name","assessment_url","greeting","contact_name","expires_at","days_left","from_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['vendor', 'assessment_3_days_before', 'Assessment Reminder - 3 Days', '["vendor_name","assessment_name","assessment_url","greeting","contact_name","expires_at","days_left","from_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['vendor', 'assessment_expiry_day', 'Assessment Reminder - Expiry Day', '["vendor_name","assessment_name","assessment_url","greeting","contact_name","expires_at","days_left","from_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['stakeholder', '30_days_before', 'Annual Review - 30 Day Reminder', '["vendor_name","review_url","due_date","from_name","company_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['stakeholder', 'due_date', 'Annual Review - Due Today', '["vendor_name","review_url","due_date","from_name","company_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['stakeholder', 'overdue', 'Annual Review - Overdue Notice', '["vendor_name","review_url","due_date","days_overdue","from_name","company_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['procurement', 'contract_expiring', 'Contract Expiring Soon', '["contract_name","vendor_name","expiration_date","days_until_expiry","contract_type","contract_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['procurement', 'contract_expired', 'Contract Expired', '["contract_name","vendor_name","expiration_date","days_overdue","contract_type","contract_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['procurement', 'case_assigned', 'Contract Case Assigned', '["case_title","vendor_name","assigned_by","case_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['shadow_saas', 'privacy_risk_increase', 'Privacy Risk Increased (digest)', '["change_count","change_rows_html","change_rows_text","run_date","shadow_saas_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['shadow_saas', 'saas_request', 'Shadow SaaS Request (to the app user)', '["app_name","app_domain","requester_name","requester_email","message","sender_name","choice_buttons_html","choice_links_text","request_url","expires_at","company_name","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['shadow_saas', 'saas_request_submitted', 'Shadow SaaS Request Submitted (to reviewers)', '["app_name","app_domain","choice_label","requester_email","submitter_name","submitter_ip","submitted_at","answer_rows_html","answer_rows_text","review_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['shadow_saas', 'posture_waiver_requested', 'Posture Waiver Requested (to approvers)', '["check_id","tenant_name","requester_name","requester_email","finding_count","expires_at","justification","review_url","header_color","button_color","footer_color","system_title","logo_img"]'],
                ['shadow_saas', 'posture_waiver_decided', 'Posture Waiver Decided (to the requester)', '["check_id","tenant_name","requester_name","decision","decision_lower","decided_by","decision_note","check_url","header_color","button_color","footer_color","system_title","logo_img"]'],
            ];

            // Check if table has any rows
            $count = $db->fetchOne("SELECT COUNT(*) as cnt FROM email_templates");
            if ($count && (int)$count['cnt'] > 0) {
                // Already seeded -- update available_variables on existing rows
                // and insert any new templates that were added since initial seeding
                $seededNew = false;
                foreach ($templates as $tpl) {
                    $existing = $db->fetchOne(
                        "SELECT id FROM email_templates WHERE template_category = ? AND template_key = ? AND assessment_template_id IS NULL",
                        [$tpl[0], $tpl[1]]
                    );
                    if ($existing) {
                        $db->query(
                            "UPDATE email_templates SET available_variables = ? WHERE template_category = ? AND template_key = ? AND assessment_template_id IS NULL",
                            [$tpl[3], $tpl[0], $tpl[1]]
                        );
                    } else {
                        // New template added since initial seeding -- insert it
                        $defaults = self::getDefaultTemplateContent($tpl[0], $tpl[1]);
                        if ($defaults) {
                            $db->query(
                                "INSERT IGNORE INTO email_templates (template_category, template_key, assessment_template_id, display_name, email_subject, email_body_html, email_body_text, available_variables)
                                 VALUES (?, ?, NULL, ?, ?, ?, ?, ?)",
                                [$tpl[0], $tpl[1], $tpl[2], $defaults['subject'], $defaults['html'], $defaults['text'], $tpl[3]]
                            );
                            $seededNew = true;
                        }
                    }
                }
                return $seededNew;
            }

            foreach ($templates as $tpl) {
                $defaults = self::getDefaultTemplateContent($tpl[0], $tpl[1]);
                if (!$defaults) continue;

                $db->query(
                    "INSERT IGNORE INTO email_templates (template_category, template_key, assessment_template_id, display_name, email_subject, email_body_html, email_body_text, available_variables)
                     VALUES (?, ?, NULL, ?, ?, ?, ?, ?)",
                    [$tpl[0], $tpl[1], $tpl[2], $defaults['subject'], $defaults['html'], $defaults['text'], $tpl[3]]
                );
            }

            return true;
        } catch (Exception $e) {
            error_log('EmailService: Failed to seed default templates - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * The main event -- sends an annual review reminder email to a stakeholder.
     *
     * Takes the vendor info, the stakeholder's email, what flavor of reminder
     * we're sending (30 days heads-up, due today, or the dreaded "overdue"),
     * and the due date. Spins up PHPMailer, builds a pretty HTML email, and
     * launches it into the SMTP void.
     *
     * Returns true if the email gods accepted our offering, false if they smited us.
     */
    public function sendAnnualReviewReminder($vendor, $stakeholderEmail, $reminderType, $dueDate) {
        if (!$this->enabled) {
            error_log("EmailService: Email notifications are disabled");
            return false;
        }

        if (empty($stakeholderEmail)) {
            error_log("EmailService: No stakeholder email provided");
            return false;
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($stakeholderEmail);

            $emailData = $this->getEmailContent($vendor, $reminderType, $dueDate);
            $mail->Subject = $emailData['subject'];
            $mail->Body = $emailData['html'];
            $mail->AltBody = $emailData['text'];

            $this->sendEmail($mail);
            return true;

        } catch (Exception $e) {
            error_log("EmailService: Failed to send email - " . $e->getMessage());
            return false;
        }
    }

    /**
     * Sends a test email to verify SMTP configuration is working.
     * Returns an array with 'success' (bool) and 'message' (string) for UI feedback.
     */
    public function sendTestEmail($recipientEmail) {
        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid recipient email address.'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $branding = self::getEmailBrandingVars();
            $mail->Subject = $branding['system_title'] . ' - Test Email';

            $timestamp = date('F j, Y \a\t g:i A T');
            $isGraph = $this->getEmailMethod() === 'microsoft_graph';

            if ($isGraph) {
                $transportLabel = 'Microsoft 365 Graph API';
                $senderEmail = htmlspecialchars($this->config['email_ms_sender'] ?? '');
                $tenantId = htmlspecialchars($this->config['email_ms_tenant_id'] ?? '');
                $configMessage = "your Microsoft 365 Graph API configuration is working correctly.";
                $configRows = <<<ROWS
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Transport</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">Microsoft 365 Graph API</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Tenant ID</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$tenantId}</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Sender</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$senderEmail}</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Sent At</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$timestamp}</td></tr>
ROWS;
                $altBody = "{$branding['system_title']} - Test Email\n\nThis is a test email. Your Microsoft 365 Graph API configuration is working correctly.\n\nTransport: Microsoft 365 Graph API\nTenant ID: {$tenantId}\nSender: {$senderEmail}\nSent At: {$timestamp}";
            } else {
                $smtpHost = htmlspecialchars($this->config['smtp_host'] ?? 'localhost');
                $smtpPort = htmlspecialchars($this->config['smtp_port'] ?? '25');
                $smtpEnc = htmlspecialchars($this->config['smtp_encryption'] ?? 'none');
                $fromEmail = htmlspecialchars($this->config['email_from_email'] ?? 'noreply@example.com');
                $fromName = htmlspecialchars($this->config['email_from_name'] ?? 'TPRM System');
                $configMessage = "your SMTP configuration is working correctly.";
                $configRows = <<<ROWS
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Transport</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">SMTP</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">SMTP Host</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$smtpHost}</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">SMTP Port</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$smtpPort}</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Encryption</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$smtpEnc}</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">From</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$fromName} &lt;{$fromEmail}&gt;</td></tr>
                                <tr><td style="padding: 8px 12px; background: #f8f9fa; border: 1px solid #dee2e6; font-weight: bold; color: #495057;">Sent At</td><td style="padding: 8px 12px; border: 1px solid #dee2e6; color: #333;">{$timestamp}</td></tr>
ROWS;
                $altBody = "{$branding['system_title']} - Test Email\n\nThis is a test email. Your SMTP configuration is working correctly.\n\nSMTP Host: {$smtpHost}\nSMTP Port: {$smtpPort}\nEncryption: {$smtpEnc}\nFrom: {$fromName} <{$fromEmail}>\nSent At: {$timestamp}";
            }

            $mail->Body = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background-color: {$branding["header_color"]}; padding: 30px; text-align: center;">{$branding["logo_img"]}
                            <h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{$branding["system_title"]}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #D4EDDA; border-left: 4px solid #28A745; padding: 15px 30px;">
                            <p style="margin: 0; color: #155724; font-size: 16px; font-weight: bold;">Test Email - Configuration Verified</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                This is a test email from {$branding['system_title']}. If you're reading this, {$configMessage}
                            </p>
                            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
{$configRows}
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: {$branding["footer_color"]}; padding: 20px 30px;">
                            <p style="margin: 0; color: #ffffff; font-size: 12px;">This is a test email from {$branding["system_title"]} admin panel. No action is required.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

            $mail->AltBody = $altBody;

            $this->sendEmail($mail);
            return ['success' => true, 'message' => "Test email sent successfully to {$recipientEmail}"];

        } catch (Exception $e) {
            error_log("EmailService: Test email failed - " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send test email: ' . $e->getMessage()];
        }
    }

    /**
     * Sends a test email using a specific template with sample data.
     */
    public function sendTemplateTest(array $template, string $recipientEmail): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'message' => 'Email notifications are disabled.'];
        }
        if (empty($recipientEmail) || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid recipient email address.'];
        }

        try {
            $baseUrl = rtrim(getAppConfig('base_url', ''), '/');
            if (empty($baseUrl)) {
                $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
            }
            $sampleVars = [
                'vendor_name' => 'Acme Corporation',
                'assessment_url' => $baseUrl . '/assessment.php?token=sample-test-preview',
                'review_url' => $baseUrl . '/index.php',
                'contract_url' => $baseUrl . '/index.php',
                'case_url' => $baseUrl . '/index.php',
                'greeting' => 'Dear Vendor Contact,',
                'contact_name' => 'Jane Smith',
                'full_name' => 'Jane Smith',
                'from_name' => 'TPRM Admin',
                'company_name' => getAppConfig('company_name', '') ?: 'Your Company',
                'expires_at' => date('F j, Y', strtotime('+30 days')),
                'due_date' => date('F j, Y', strtotime('+30 days')),
                'days_left' => '7',
                'days_overdue' => '5',
                'days_until_expiry' => '14',
                'contract_name' => 'Cloud Services Agreement',
                'contract_type' => 'SaaS Subscription',
                'expiration_date' => date('F j, Y', strtotime('+14 days')),
                'case_title' => 'Contract Renewal - Acme Corporation',
                'assigned_by' => 'TPRM Admin',
                // Shadow SaaS privacy risk increase digest
                'change_count' => '1',
                'run_date' => date('M j, Y g:i A'),
                'shadow_saas_url' => $baseUrl . '/shadow-saas.php',
                'change_rows_html' => '<tr><td style="padding:12px 15px;border-bottom:1px solid #e5e7eb;"><div style="margin-bottom:6px;"><strong style="color:#111827;font-size:14px;">Acme Corporation</strong> <span style="color:#6b7280;font-size:12px;">acme.example</span></div>'
                    . '<div style="font-size:13px;color:#374151;margin:2px 0;">Privacy: <span style="color:#6b7280;">Medium</span> &rarr; <span style="display:inline-block;background:#DC2626;color:#fff;font-size:11px;padding:1px 7px;border-radius:3px;font-weight:600;">High</span></div>'
                    . '<div style="margin:4px 0 4px 10px;padding:6px 10px;border-left:3px solid #d1d5db;color:#4b5563;font-size:12px;">&ldquo;We may use Customer Content to train and improve our machine learning models.&rdquo;<div style="color:#9ca3af;font-size:11px;margin-top:2px;">https://acme.example/privacy</div></div></td></tr>',
                'change_rows_text' => "1. Acme Corporation (acme.example)\n   Privacy: Medium -> High\n      \"We may use Customer Content to train and improve our machine learning models.\" (https://acme.example/privacy)\n",
                // Shadow SaaS requests
                'app_name' => 'Acme Notes',
                'app_domain' => 'acmenotes.example',
                'requester_name' => 'Jane Smith',
                'requester_email' => 'jane.smith@example.com',
                'message' => '',
                'sender_name' => 'TPRM Admin',
                'choice_buttons_html' => self::choiceButtonsHtml([['label' => 'Personal Use', 'description' => 'I use it on my own, for my individual work.'], ['label' => 'Business Use', 'description' => 'My team or the business relies on it.']], fn($i) => $baseUrl . '/shadow-saas-request.php?t=sample&c=' . $i, (self::getEmailBrandingVars()['button_color'] ?? '#35a0a3')),
                'choice_links_text' => "Personal Use: {$baseUrl}/shadow-saas-request.php?t=sample&c=0\nBusiness Use: {$baseUrl}/shadow-saas-request.php?t=sample&c=1\n",
                'request_url' => $baseUrl . '/shadow-saas-request.php?t=sample',
                'choice_label' => 'Personal Use',
                'submitter_name' => 'Jane Smith',
                'submitter_ip' => '203.0.113.10',
                'submitted_at' => date('M j, Y g:i A'),
                'answer_rows_html' => '<tr><td style="padding:10px 15px;border-bottom:1px solid #e5e7eb;font-size:13px;"><div style="color:#6b7280;">What do you use this application for?</div><div style="color:#111827;margin-top:2px;">Personal meeting notes.</div></td></tr>',
                'answer_rows_text' => "- What do you use this application for?\n  Personal meeting notes.\n",
                'review_url' => $baseUrl . '/shadow-saas-requests.php',
            ];

            $branding = self::getEmailBrandingVars();
            $allVars = array_merge($branding, $sampleVars);

            $htmlBody = $template['email_body_html'];
            $textBody = $template['email_body_text'] ?? '';
            $subject = $template['email_subject'] ?? 'Test Email';

            // renderTemplate also resolves {{#key}}...{{/key}} blocks, as a real send does.
            $htmlBody = $this->renderTemplate($htmlBody, $allVars);
            $textBody = $this->renderTemplate($textBody, $allVars);
            $subject = $this->renderTemplate($subject, $allVars);

            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = '[TEST] ' . $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            $this->sendEmail($mail);

            return ['success' => true, 'message' => "Test email sent to {$recipientEmail} using template \"{$template['template_key']}\"."];
        } catch (\Exception $e) {
            error_log("EmailService: Template test failed - " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send test email: ' . $e->getMessage()];
        }
    }
}
