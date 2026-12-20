<?php
// EmailService: Contract expiry reminders, case assignment notices and the GRC task digest. A trait of EmailService:
// methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceNotices
{
    /**
     * Send a contract expiry reminder email (expiring soon or expired).
     * Follows the same pattern as sendAnnualReviewReminder().
     */
    public function sendContractExpiryReminder(array $contract, string $recipientEmail, string $reminderType): bool
    {
        if (!$this->enabled || empty($recipientEmail)) {
            return false;
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);

            $contractName = htmlspecialchars($contract['contract_name'] ?? 'Unknown Contract', ENT_QUOTES, 'UTF-8');
            $vendorName = htmlspecialchars($contract['vendor_name'] ?? 'Unknown Vendor', ENT_QUOTES, 'UTF-8');
            $contractType = htmlspecialchars($contract['contract_type'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
            $expirationDate = date('F j, Y', strtotime($contract['contract_expiration_date']));
            $daysUntilExpiry = (int)$contract['days_until_expiry'];

            $contractUrl = baseUrl('procurement-contracts.php?filter=expiring');

            $templateKey = ($reminderType === 'expired' || $reminderType === 'expiring_today_expired') ? 'contract_expired' : 'contract_expiring';
            $dbTemplate = $this->getTemplateFromDb('procurement', $templateKey);

            $vars = [
                'contract_name' => $contractName,
                'vendor_name' => $vendorName,
                'expiration_date' => $expirationDate,
                'days_until_expiry' => (string)abs($daysUntilExpiry),
                'days_overdue' => (string)abs($daysUntilExpiry),
                'contract_type' => $contractType,
                'contract_url' => $contractUrl,
            ];

            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                $defaults = self::getDefaultTemplateContent('procurement', $templateKey);
                if ($defaults) {
                    $mail->Subject = $this->renderWithBranding($defaults['subject'], $vars);
                    $mail->Body = $this->renderWithBranding($defaults['html'], $vars);
                    $mail->AltBody = $this->renderWithBranding($defaults['text'], $vars);
                } else {
                    $mail->Subject = "Contract Expiry Notice: {$contractName}";
                    $mail->Body = "Contract {$contractName} for vendor {$vendorName} requires attention. Expiration date: {$expirationDate}.";
                    $mail->AltBody = $mail->Body;
                }
            }

            $this->sendEmail($mail);
            return true;
        } catch (Exception $e) {
            error_log("EmailService: Contract expiry reminder failed - " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a case assignment notification email.
     */
    public function sendCaseAssignmentNotification(array $caseData, string $recipientEmail, string $assignerName): bool
    {
        if (!$this->enabled || empty($recipientEmail)) {
            return false;
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);

            // Default target is the procurement expiring-contracts list, but a
            // caller (e.g. a fired scheduled action) can override it with a deep
            // link to the relevant page via $caseData['url'].
            $caseUrl = !empty($caseData['url'])
                ? (string)$caseData['url']
                : baseUrl('vendor-onboarding-list.php?view=expiring_contracts');

            $vars = [
                'case_title' => htmlspecialchars($caseData['title'] ?? 'Contract Case', ENT_QUOTES, 'UTF-8'),
                'vendor_name' => htmlspecialchars($caseData['vendor_name'] ?? 'Unknown Vendor', ENT_QUOTES, 'UTF-8'),
                'assigned_by' => htmlspecialchars($assignerName, ENT_QUOTES, 'UTF-8'),
                'case_url' => $caseUrl,
            ];

            $dbTemplate = $this->getTemplateFromDb('procurement', 'case_assigned');
            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                $defaults = self::getDefaultTemplateContent('procurement', 'case_assigned');
                if ($defaults) {
                    $mail->Subject = $this->renderWithBranding($defaults['subject'], $vars);
                    $mail->Body = $this->renderWithBranding($defaults['html'], $vars);
                    $mail->AltBody = $this->renderWithBranding($defaults['text'], $vars);
                } else {
                    $mail->Subject = "Contract Case Assigned: " . ($caseData['title'] ?? 'Contract Case');
                    $mail->Body = "A contract case has been assigned to you by {$assignerName}.";
                    $mail->AltBody = $mail->Body;
                }
            }

            $this->sendEmail($mail);
            return true;
        } catch (Exception $e) {
            error_log("EmailService: Case assignment notification failed - " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a GRC task assignment digest email to a user.
     * Groups all open/in-progress tasks assigned to the user into a single email
     * instead of spamming one email per task.
     *
     * @param string $recipientEmail  The assignee's email address
     * @param string $recipientName   The assignee's display name
     * @param array  $tasks           Array of task rows (with assessment_title, task_ref, etc.)
     * @param string $assessmentUrl   Base URL to the GRC assessment page
     * @return bool
     */
    public function sendGrcTaskDigest(string $recipientEmail, string $recipientName, array $tasks, string $assessmentUrl): bool
    {
        if (!$this->enabled || empty($recipientEmail) || empty($tasks)) {
            return false;
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail, $recipientName);

            $taskCount = count($tasks);
            $criticalCount = 0;
            $highCount = 0;
            $overdueTasks = 0;
            $today = date('Y-m-d');

            // Build the task list HTML table rows
            $taskRowsHtml = '';
            $taskRowsText = '';
            foreach ($tasks as $task) {
                $priority = $task['priority'] ?? 'medium';
                if ($priority === 'critical') $criticalCount++;
                if ($priority === 'high') $highCount++;

                $isOverdue = (!empty($task['due_date']) && $task['due_date'] < $today && $task['status'] !== 'completed');
                if ($isOverdue) $overdueTasks++;

                $priorityColors = [
                    'critical' => '#dc3545',
                    'high'     => '#fd7e14',
                    'medium'   => '#ffc107',
                    'low'      => '#6c757d',
                ];
                $pColor = $priorityColors[$priority] ?? '#6c757d';
                $pLabel = ucfirst($priority);

                $ref = htmlspecialchars($task['task_ref'] ?? '', ENT_QUOTES, 'UTF-8');
                $title = htmlspecialchars($task['title'] ?? '', ENT_QUOTES, 'UTF-8');
                $assessTitle = htmlspecialchars($task['assessment_title'] ?? '', ENT_QUOTES, 'UTF-8');
                $dueDate = !empty($task['due_date']) ? date('M j, Y', strtotime($task['due_date'])) : 'No due date';
                $status = ucfirst(str_replace('_', ' ', $task['status'] ?? 'open'));
                $overdueFlag = $isOverdue ? ' style="color:#dc3545;font-weight:bold;"' : '';

                $taskRowsHtml .= "<tr>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\">{$ref}</td>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\">{$title}</td>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\">{$assessTitle}</td>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\"><span style=\"background:{$pColor};color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;\">{$pLabel}</span></td>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\"{$overdueFlag}>{$dueDate}" . ($isOverdue ? ' (OVERDUE)' : '') . "</td>";
                $taskRowsHtml .= "<td style=\"padding:8px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;\">{$status}</td>";
                $taskRowsHtml .= "</tr>\n";

                $taskRowsText .= "- [{$ref}] {$title} | {$assessTitle} | Priority: {$pLabel} | Due: {$dueDate}" . ($isOverdue ? ' (OVERDUE)' : '') . " | Status: {$status}\n";
            }

            $urgentCount = $criticalCount + $highCount;

            $vars = [
                'recipient_name'  => htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8'),
                'task_count'      => (string)$taskCount,
                'urgent_count'    => (string)$urgentCount,
                'critical_count'  => (string)$criticalCount,
                'high_count'      => (string)$highCount,
                'overdue_count'   => (string)$overdueTasks,
                'task_rows_html'  => $taskRowsHtml,
                'task_rows_text'  => $taskRowsText,
                'assessment_url'  => $assessmentUrl,
            ];

            $dbTemplate = $this->getTemplateFromDb('grc', 'task_digest');
            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body    = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                // Hardcoded fallback template
                $subject = "GRC Task Summary: {$taskCount} task(s) assigned to you";
                if ($urgentCount > 0) {
                    $subject = "GRC Task Summary: {$taskCount} task(s) assigned ({$urgentCount} urgent)";
                }

                $html = $this->buildGrcTaskDigestHtml($vars);
                $text = $this->buildGrcTaskDigestText($vars);

                $mail->Subject = $this->renderWithBranding($subject, $vars);
                $mail->Body    = $this->renderWithBranding($html, $vars);
                $mail->AltBody = $this->renderWithBranding($text, $vars);
            }

            $this->sendEmail($mail);
            return true;
        } catch (Exception $e) {
            error_log("EmailService: GRC task digest failed for {$recipientEmail} - " . $e->getMessage());
            return false;
        }
    }

    /**
     * Build the default HTML template for GRC task digest emails.
     */
    private function buildGrcTaskDigestHtml(array $vars): string
    {
        $urgentBanner = '';
        if ((int)($vars['overdue_count'] ?? 0) > 0) {
            $urgentBanner = '<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:12px 16px;margin-bottom:16px;color:#991b1b;font-size:13px;">'
                . '<strong>Attention:</strong> You have ' . $vars['overdue_count'] . ' overdue task(s) that require immediate action.'
                . '</div>';
        }

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
<tr><td align="center">
<table width="640" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);">
  <!-- Header -->
  <tr><td style="background:{{header_color}};padding:24px 32px;">
    <h1 style="margin:0;color:#ffffff;font-size:20px;font-weight:600;">GRC Task Assignment Summary</h1>
  </td></tr>
  <!-- Body -->
  <tr><td style="padding:24px 32px;">
    <p style="margin:0 0 16px;color:#374151;font-size:14px;">Hello {{recipient_name}},</p>
    <p style="margin:0 0 16px;color:#374151;font-size:14px;">You have <strong>{{task_count}} task(s)</strong> assigned to you in the GRC Assessment module.</p>
    {$urgentBanner}
    <!-- Task Table -->
    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:6px;overflow:hidden;margin-bottom:20px;">
      <tr style="background:#f9fafb;">
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Ref</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Task</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Assessment</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Priority</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Due</th>
        <th style="padding:10px 12px;text-align:left;font-size:12px;color:#6b7280;font-weight:600;border-bottom:2px solid #e5e7eb;">Status</th>
      </tr>
      {{task_rows_html}}
    </table>
    <p style="text-align:center;margin:20px 0;">
      <a href="{{assessment_url}}" style="display:inline-block;background:{{button_color}};color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:6px;font-size:14px;font-weight:600;">View My Tasks</a>
    </p>
  </td></tr>
  <!-- Footer -->
  <tr><td style="background:{{footer_color}};padding:16px 32px;text-align:center;">
    <p style="margin:0;color:#ffffff;font-size:12px;opacity:0.8;">{{system_title}}</p>
  </td></tr>
</table>
</td></tr></table>
</body></html>
HTML;
    }

    /**
     * Build the default plain-text template for GRC task digest emails.
     */
    private function buildGrcTaskDigestText(array $vars): string
    {
        $overdue = ((int)($vars['overdue_count'] ?? 0) > 0)
            ? "\nATTENTION: You have {$vars['overdue_count']} overdue task(s) requiring immediate action.\n"
            : '';

        return <<<TEXT
GRC Task Assignment Summary

Hello {$vars['recipient_name']},

You have {$vars['task_count']} task(s) assigned to you in the GRC Assessment module.
{$overdue}
Your Tasks:
{$vars['task_rows_text']}
View your tasks: {$vars['assessment_url']}
TEXT;
    }
}
