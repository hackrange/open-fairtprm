<?php
// EmailService: Assessment emails: send, stakeholder banner, content, HTML and text layouts, reminders. A trait of
// EmailService: methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceAssessments
{
    /**
     * Sends a vendor security assessment request email with the magic link.
     * Used when email is enabled and someone clicks "Email" on the assessments page
     * instead of falling back to a mailto: link.
     *
     * @param string $vendorEmail Recipient email address
     * @param string $vendorName Vendor's display name
     * @param string $assessmentUrl Full URL to the assessment form
     * @param string|null $contactName Optional contact person name
     * @return array ['success' => bool, 'message' => string]
     */
    /**
     * $options: 'cc' => [['email' => .., 'name' => ..], ...] adds CC recipients;
     * 'stakeholder_note' => plain text shown as a "For the Stakeholder" banner
     * above the message (used for the stakeholder's own copy only);
     * 'to_name' => display name for the To address (defaults to $contactName).
     */
    public function sendAssessmentEmail(string $vendorEmail, string $vendorName, string $assessmentUrl, ?string $contactName = null, ?int $assessmentTemplateId = null, ?string $fullName = null, ?string $expiresAt = null, ?string $assessmentName = null, array $options = []): array
    {
        if (!$this->enabled) {
            return ['success' => false, 'message' => 'Email notifications are disabled.'];
        }

        if (empty($vendorEmail) || !filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid vendor email address.'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($vendorEmail, $options['to_name'] ?? $contactName ?? '');
            foreach ((array)($options['cc'] ?? []) as $cc) {
                $ccEmail = trim((string)($cc['email'] ?? ''));
                if (filter_var($ccEmail, FILTER_VALIDATE_EMAIL) && strcasecmp($ccEmail, $vendorEmail) !== 0) {
                    $mail->addCC($ccEmail, (string)($cc['name'] ?? ''));
                }
            }
            $stakeholderNote = trim((string)($options['stakeholder_note'] ?? ''));

            $safeVendorName = htmlspecialchars($vendorName, ENT_QUOTES, 'UTF-8');
            $safeUrl = htmlspecialchars($assessmentUrl, ENT_QUOTES, 'UTF-8');
            $greeting = $contactName ? 'Dear ' . htmlspecialchars($contactName, ENT_QUOTES, 'UTF-8') . ',' : 'Hello,';

            // Try DB template first, fall back to hardcoded
            $dbTemplate = $this->getTemplateFromDb('vendor', 'assessment_request', $assessmentTemplateId);
            // Resolve the assessment (template) name for the subject/body. Callers may
            // pass it explicitly; otherwise look it up from the assessment template id
            // so every send path gets it without threading the value through.
            if (($assessmentName === null || $assessmentName === '') && $assessmentTemplateId !== null) {
                try {
                    $tplRow = $this->db->fetchOne(
                        "SELECT name FROM assessment_templates WHERE id = ?",
                        [(int)$assessmentTemplateId]
                    );
                    if ($tplRow && !empty($tplRow['name'])) {
                        $assessmentName = $tplRow['name'];
                    }
                } catch (Exception $e) {
                    // Non-fatal: subject simply omits the assessment name.
                }
            }

            $facts = array_map(fn($v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8'), $this->assessmentFacts($assessmentUrl, $assessmentTemplateId));
            if ($dbTemplate) {
                $dbTemplate = $this->nameTheAssessment($dbTemplate);
                $companyName = '';
                try { $companyName = getAppConfig('company_name', ''); } catch (Exception $e) {}
                $formattedExpiry = $expiresAt ? date('F j, Y', strtotime($expiresAt)) : date('F j, Y', strtotime('+30 days'));
                $vars = [
                    'vendor_name' => $safeVendorName,
                    'assessment_url' => $safeUrl,
                    'greeting' => $greeting,
                    'contact_name' => htmlspecialchars($contactName ?? '', ENT_QUOTES, 'UTF-8'),
                    'full_name' => htmlspecialchars($fullName ?? $contactName ?? '', ENT_QUOTES, 'UTF-8'),
                    'from_name' => htmlspecialchars($this->config['email_from_name'] ?? 'TPRM System', ENT_QUOTES, 'UTF-8'),
                    'company_name' => htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'),
                    'expires_at' => htmlspecialchars($formattedExpiry, ENT_QUOTES, 'UTF-8'),
                    'assessment_name' => htmlspecialchars($assessmentName ?? '', ENT_QUOTES, 'UTF-8'),
                ] + $facts;
                $mail->Subject = html_entity_decode($this->renderWithBranding($dbTemplate['email_subject'], $vars), ENT_QUOTES, 'UTF-8');
                $mail->Body = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
                if ($stakeholderNote !== '') $this->addStakeholderBanner($mail, $stakeholderNote);

                $this->sendEmail($mail);
                return ['success' => true, 'message' => "Assessment email sent to {$vendorEmail}"];
            }

            // Hardcoded fallback (used if email_templates table doesn't exist yet)
            $formattedExpiryFallback = $expiresAt ? date('F j, Y', strtotime($expiresAt)) : date('F j, Y', strtotime('+30 days'));
            $namePart = !empty($assessmentName) ? " ({$assessmentName})" : '';
            $safeNamePart = htmlspecialchars($namePart, ENT_QUOTES, 'UTF-8');
            $mail->Subject = "Security Assessment Request{$namePart} - {$vendorName}";
            $factsLine = ($facts['time_needed'] !== '' ? " It has {$facts['question_count']} questions and takes about {$facts['time_needed']}." : '')
                . ($facts['sender_name'] !== '' ? " The request was sent by {$facts['sender_name']}." : '');

            $mail->Body = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <tr>
                        <td style="background-color: {{header_color}}; padding: 30px; text-align: center;">{{logo_img}}
                            <h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{{system_title}}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #D1ECF1; border-left: 4px solid #17A2B8; padding: 15px 30px;">
                            <p style="margin: 0; color: #0C5460; font-size: 16px; font-weight: bold;">Security Assessment Request</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                {$greeting}
                            </p>
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                As part of our vendor risk management process, we require <strong>{$safeVendorName}</strong> to complete a security assessment{$safeNamePart}.{$factsLine}
                            </p>
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                Please click the button below to access and complete the assessment:
                            </p>
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{$safeUrl}" style="display: inline-block; padding: 15px 40px; background-color: {{button_color}}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">
                                            Complete Assessment
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                This link will expire on {$formattedExpiryFallback}. If you have any questions, please contact us.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: {{footer_color}}; padding: 20px 30px;">
                            <p style="margin: 0; color: #ffffff; font-size: 12px;">This is an automated notification from {{system_title}}. Please do not reply to this email.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
            // Apply branding to the fallback HTML
            $mail->Body = $this->renderWithBranding($mail->Body, []);

            $plainFacts = html_entity_decode($factsLine, ENT_QUOTES, 'UTF-8');
            $plainGreeting = $contactName ? "Dear {$contactName}," : 'Hello,';
            $mail->AltBody = <<<TEXT
{$plainGreeting}

As part of our vendor risk management process, we require {$vendorName} to complete a security assessment{$namePart}.{$plainFacts}

Please click the link below to access and complete the assessment:

{$assessmentUrl}

This link will expire on {$formattedExpiryFallback}. If you have any questions, please contact us.

Thank you,
Third Party Risk Management Team
TEXT;
            if ($stakeholderNote !== '') $this->addStakeholderBanner($mail, $stakeholderNote);

            $this->sendEmail($mail);
            return ['success' => true, 'message' => "Assessment email sent to {$vendorEmail}"];

        } catch (Exception $e) {
            error_log("EmailService: Assessment email failed - " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()];
        }
    }

    /**
     * Put a "For the Stakeholder" banner above an already-rendered assessment
     * email. The note is user text, so it is escaped and line breaks kept; it
     * goes right after <body> (or in front, for a body-less fragment).
     */
    private function addStakeholderBanner(PHPMailer $mail, string $note): void
    {
        $safe = nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8'), false);
        $banner = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px 20px 0 20px;"><tr><td align="center">'
            . '<table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #FFF8E1; border: 1px solid #F5C518; border-left: 6px solid #F59E0B; border-radius: 8px;"><tr>'
            . '<td style="padding: 16px 20px; font-family: Arial, sans-serif;">'
            . '<p style="margin: 0 0 8px 0; color: #92400E; font-size: 13px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase;">For the Stakeholder</p>'
            . '<p style="margin: 0; color: #451A03; font-size: 15px; line-height: 1.6;">' . $safe . '</p>'
            . '</td></tr></table></td></tr></table>';
        $html = (string)$mail->Body;
        $count = 0;
        $html = preg_replace_callback('/<body\b[^>]*>/i', function ($m) use ($banner) { return $m[0] . $banner; }, $html, 1, $count);
        $mail->Body = $count ? $html : $banner . $html;
        $mail->AltBody = "FOR THE STAKEHOLDER\n" . $note . "\n\n----------------------------------------\n\n" . (string)$mail->AltBody;
    }

    /**
     * Builds the email subject, HTML body, and plain text fallback based on reminder type.
     * This is where we decide how passive-aggressive the email should be.
     * 30 days out? Gentle nudge. Overdue? ALL CAPS SUBJECT LINE ENERGY.
     */
    private function getEmailContent($vendor, $reminderType, $dueDate) {
        $vendorName = htmlspecialchars($vendor['vendor_name'] ?? 'Unknown Vendor');
        $vendorId = intval($vendor['id']);
        $formattedDueDate = date('F j, Y', strtotime($dueDate));

        // Build the review URL so the stakeholder can click straight to the review page.
        $reviewUrl = baseUrl("vendor-annual-review.php?id={$vendorId}");

        // Pick the right tone based on urgency level
        switch ($reminderType) {
            case '30_days_before':
                // Friendly heads-up. "Hey, this is coming up. No rush. But also... rush."
                $subject = "Upcoming Vendor Review: {$vendorName}";
                $heading = "Annual Vendor Review Due Soon";
                $message = "The annual review for <strong>{$vendorName}</strong> is due in 30 days on <strong>{$formattedDueDate}</strong>.";
                $urgency = "due-soon";
                break;

            case 'due_date':
                // Today's the day. The "Action Required" in the subject means business.
                $subject = "Action Required: Vendor Review Due Today - {$vendorName}";
                $heading = "Annual Vendor Review Due Today";
                $message = "The annual review for <strong>{$vendorName}</strong> is due today, <strong>{$formattedDueDate}</strong>.";
                $urgency = "due-now";
                break;

            case 'overdue':
                // The nuclear option. Calculate how many days they've been slacking.
                $daysOverdue = floor((time() - strtotime($dueDate)) / 86400);
                $subject = "OVERDUE: Vendor Review Required - {$vendorName}";
                $heading = "Annual Vendor Review Overdue";
                $message = "The annual review for <strong>{$vendorName}</strong> was due on <strong>{$formattedDueDate}</strong> and is now <strong>{$daysOverdue} days overdue</strong>.";
                $urgency = "overdue";
                break;

            default:
                // Generic fallback -- shouldn't really hit this, but just in case
                $subject = "Vendor Review Reminder: {$vendorName}";
                $heading = "Annual Vendor Review Reminder";
                $message = "This is a reminder about the annual review for <strong>{$vendorName}</strong>.";
                $urgency = "reminder";
        }

        // Try DB template first, fall back to hardcoded
        $daysOverdueStr = isset($daysOverdue) ? (string)$daysOverdue : '0';
        $companyName = '';
        try { $companyName = getAppConfig('company_name', ''); } catch (Exception $e) {}
        $dbTemplate = $this->getTemplateFromDb('stakeholder', $reminderType);
        if ($dbTemplate) {
            $vars = [
                'vendor_name' => $vendorName,
                'review_url' => $reviewUrl,
                'due_date' => $formattedDueDate,
                'days_overdue' => $daysOverdueStr,
                'from_name' => htmlspecialchars($this->config['email_from_name'] ?? 'TPRM System', ENT_QUOTES, 'UTF-8'),
                'company_name' => htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8'),
            ];
            return [
                'subject' => $this->renderWithBranding($dbTemplate['email_subject'], $vars),
                'html' => $this->renderWithBranding($dbTemplate['email_body_html'], $vars),
                'text' => $this->renderWithBranding($dbTemplate['email_body_text'], $vars),
            ];
        }

        // Hardcoded fallback (used if email_templates table doesn't exist yet)
        $html = $this->getHtmlTemplate($heading, $message, $vendorName, $reviewUrl, $urgency);
        $text = $this->getTextTemplate($heading, $message, $vendorName, $reviewUrl);

        return [
            'subject' => $subject,
            'html' => $html,
            'text' => $text
        ];
    }

    /**
     * The fancy HTML email template.
     * Built with inline styles because email clients hate <style> tags more than
     * developers hate building email templates. Every. Single. Style. Is. Inline.
     * Yes, it's ugly in the code. Yes, it's the only way that works. Welcome to email dev.
     *
     * Color-codes the urgency banner so overdue = red and upcoming = yellow.
     * Because nothing motivates a stakeholder like a big red banner of shame.
     */
    private function getHtmlTemplate($heading, $message, $vendorName, $reviewUrl, $urgency) {
        $branding = self::getEmailBrandingVars();
        // Color palette for different urgency levels -- from "meh" blue to "oh crap" red
        $urgencyColors = [
            'due-soon' => ['bg' => '#FFF3CD', 'border' => '#FFC107', 'text' => '#856404'],
            'due-now' => ['bg' => '#FFF3CD', 'border' => '#FF9800', 'text' => '#856404'],
            'overdue' => ['bg' => '#F8D7DA', 'border' => '#DC3545', 'text' => '#721C24'],
            'reminder' => ['bg' => '#D1ECF1', 'border' => '#17A2B8', 'text' => '#0C5460']
        ];

        $colors = $urgencyColors[$urgency] ?? $urgencyColors['reminder'];

        // Here comes the monster HTML template. Nested tables because it's 2024
        // and we're still building emails like it's 1999. Thanks, Outlook.
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color: {$branding["header_color"]}; padding: 30px; text-align: center;">{$branding["logo_img"]}
                            <h1 style="margin: 10px 0 0 0; color: #ffffff; font-size: 20px;">{$branding["system_title"]}</h1>
                        </td>
                    </tr>

                    <!-- Alert Banner -->
                    <tr>
                        <td style="background-color: {$colors['bg']}; border-left: 4px solid {$colors['border']}; padding: 15px 30px;">
                            <p style="margin: 0; color: {$colors['text']}; font-size: 16px; font-weight: bold;">
                                {$heading}
                            </p>
                        </td>
                    </tr>

                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                {$message}
                            </p>

                            <p style="margin: 0 0 20px 0; color: #333333; font-size: 16px; line-height: 1.6;">
                                As the assigned stakeholder, you are required to complete the annual review, which includes:
                            </p>

                            <ul style="color: #333333; font-size: 16px; line-height: 1.8; margin: 0 0 20px 0;">
                                <li>Confirming your role as the current stakeholder</li>
                                <li>Reviewing and updating the scope of services</li>
                                <li>Verifying vendor contact information</li>
                            </ul>

                            <!-- CTA Button -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{$reviewUrl}" style="display: inline-block; padding: 15px 40px; background-color: {$branding["button_color"]}; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">
                                            Complete Review Now
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 20px 0 0 0; color: #666666; font-size: 14px; line-height: 1.6;">
                                If you are no longer the stakeholder for this vendor, you can reassign it during the review process.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: {$branding["footer_color"]}; padding: 20px 30px;">
                            <p style="margin: 0; color: #ffffff; font-size: 12px; line-height: 1.6;">
                                This is an automated notification from {$branding["system_title"]}. Please do not reply to this email.
                            </p>
                            <p style="margin: 10px 0 0 0; color: #ffffff; font-size: 12px;">
                                <strong>Vendor:</strong> {$vendorName}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Plain text email template for clients that can't handle our beautiful HTML.
     * Basically the same info but with ASCII art dividers because we're classy like that.
     * This is the email equivalent of a black coffee -- no frills, gets the job done.
     */
    private function getTextTemplate($heading, $message, $vendorName, $reviewUrl) {
        return <<<TEXT
{$heading}
==========================================

{$message}

As the assigned stakeholder, you are required to complete the annual review, which includes:
- Confirming your role as the current stakeholder
- Reviewing and updating the scope of services
- Verifying vendor contact information

Complete your review here:
{$reviewUrl}

If you are no longer the stakeholder for this vendor, you can reassign it during the review process.

==========================================
Vendor: {$vendorName}

This is an automated notification from {{system_title}}. Please do not reply to this email.
TEXT;
    }

    /**
     * Send an assessment expiry reminder email to the vendor contact.
     * Follows the same pattern as sendContractExpiryReminder().
     *
     * @param array  $assessment   Assessment row with vendor_name, vendor_contact_name, uuid, expires_at, etc.
     * @param string $vendorEmail  Recipient email address (vendor_contact_email)
     * @param string $reminderType One of '7_days_before', '3_days_before', 'expiry_day'
     * @return bool True if sent successfully
     */
    public function sendAssessmentReminder(array $assessment, string $vendorEmail, string $reminderType): bool
    {
        if (!$this->enabled || empty($vendorEmail)) {
            return false;
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($vendorEmail, $assessment['vendor_contact_name'] ?? '');

            $vendorName = htmlspecialchars($assessment['vendor_name'] ?? 'Unknown Vendor', ENT_QUOTES, 'UTF-8');
            $contactName = $assessment['vendor_contact_name'] ?? '';
            $greeting = $contactName ? 'Dear ' . htmlspecialchars($contactName, ENT_QUOTES, 'UTF-8') . ',' : 'Hello,';
            $expiresAt = date('F j, Y', strtotime($assessment['expires_at']));
            $assessmentUrl = baseUrl('vendor-assessment.php?token=' . $assessment['uuid']);
            $daysLeft = max(0, (int)floor((strtotime($assessment['expires_at']) - time()) / 86400));

            $templateKey = 'assessment_' . $reminderType;
            $dbTemplate = $this->getTemplateFromDb('vendor', $templateKey);

            // Resolve the assessment (template) name so it can appear in the subject/body.
            // Prefer a value already on the row; otherwise look it up from the template id.
            $assessmentName = $assessment['assessment_name'] ?? '';
            if ($assessmentName === '' && !empty($assessment['template_id'])) {
                try {
                    $tplRow = $this->db->fetchOne(
                        "SELECT name FROM assessment_templates WHERE id = ?",
                        [(int)$assessment['template_id']]
                    );
                    if ($tplRow && !empty($tplRow['name'])) {
                        $assessmentName = $tplRow['name'];
                    }
                } catch (Exception $e) {
                    // Non-fatal: subject simply omits the assessment name.
                }
            }

            $vars = [
                'vendor_name' => $vendorName,
                'assessment_url' => htmlspecialchars($assessmentUrl, ENT_QUOTES, 'UTF-8'),
                'greeting' => $greeting,
                'contact_name' => htmlspecialchars($contactName, ENT_QUOTES, 'UTF-8'),
                'expires_at' => htmlspecialchars($expiresAt, ENT_QUOTES, 'UTF-8'),
                'days_left' => (string)$daysLeft,
                'from_name' => htmlspecialchars($this->config['email_from_name'] ?? 'TPRM System', ENT_QUOTES, 'UTF-8'),
                'assessment_name' => htmlspecialchars($assessmentName, ENT_QUOTES, 'UTF-8'),
            ];

            if ($dbTemplate) {
                $dbTemplate = $this->nameTheAssessment($dbTemplate);
                $mail->Subject = html_entity_decode($this->renderWithBranding($dbTemplate['email_subject'], $vars), ENT_QUOTES, 'UTF-8');
                $mail->Body = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                $defaults = self::getDefaultTemplateContent('vendor', $templateKey);
                if ($defaults) {
                    $mail->Subject = html_entity_decode($this->renderWithBranding($defaults['subject'], $vars), ENT_QUOTES, 'UTF-8');
                    $mail->Body = $this->renderWithBranding($defaults['html'], $vars);
                    $mail->AltBody = $this->renderWithBranding($defaults['text'], $vars);
                } else {
                    $mail->Subject = "Assessment Reminder: {$vendorName}";
                    $mail->Body = "Your security assessment for {$vendorName} requires attention. Please complete it before {$expiresAt}.";
                    $mail->AltBody = $mail->Body;
                }
            }

            $this->sendEmail($mail);
            return true;
        } catch (Exception $e) {
            error_log("EmailService: Assessment reminder failed - " . $e->getMessage());
            return false;
        }
    }
}
