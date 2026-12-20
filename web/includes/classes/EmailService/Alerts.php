<?php
// EmailService: Breach alerts and digests, the procurement digest and privacy risk increases. A trait of EmailService:
// methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceAlerts
{
    /**
     * Send a breach/cyber alert notification email.
     */
    public function sendBreachAlert(array $alert, string $recipientEmail): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Email is disabled.'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);

            $sourceUrls = json_decode($alert['source_urls'] ?? '[]', true) ?: [];
            $sourceLinksHtml = '';
            $sourceLinksText = '';
            foreach ($sourceUrls as $i => $url) {
                $num = $i + 1;
                $sourceLinksHtml .= '<p style="margin:4px 0;"><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" style="color:#166534;text-decoration:underline;">Source ' . $num . ': ' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '</a></p>';
                $sourceLinksText .= "  Source {$num}: {$url}\n";
            }

            $severityColors = [
                'critical' => ['bg' => '#FEE2E2', 'border' => '#DC2626', 'text' => '#991B1B'],
                'high'     => ['bg' => '#FFEDD5', 'border' => '#EA580C', 'text' => '#9A3412'],
                'medium'   => ['bg' => '#FEF3C7', 'border' => '#CA8A04', 'text' => '#854D0E'],
                'low'      => ['bg' => '#DCFCE7', 'border' => '#16A34A', 'text' => '#166534'],
            ];
            $sc = $severityColors[$alert['severity']] ?? $severityColors['medium'];

            $alertUrl = rtrim(baseUrl('breach-alerts.php'), '/');

            $vars = [
                'severity'             => strtoupper($alert['severity'] ?? 'MEDIUM'),
                'title'                => $alert['title'] ?? '',
                'alert_type'           => ucfirst(str_replace('_', ' ', $alert['alert_type'] ?? 'other')),
                'affected_entity'      => $alert['affected_entity'] ?? '',
                'affected_entity_type' => ucfirst($alert['affected_entity_type'] ?? 'vendor'),
                'vendor_count'         => (string)($alert['vendor_count'] ?? 0),
                'detected_date'        => date('M j, Y g:i A', strtotime($alert['created_at'] ?? 'now')),
                'summary'              => $alert['summary'] ?? '',
                'ai_analysis'          => $alert['ai_analysis'] ?? '',
                'source_links_html'    => $sourceLinksHtml,
                'source_links_text'    => $sourceLinksText,
                'alert_url'            => $alertUrl,
                'severity_color'       => $sc['bg'],
                'severity_border'      => $sc['border'],
                'severity_text_color'  => $sc['text'],
            ];

            $dbTemplate = $this->getTemplateFromDb('breach_alert', 'breach_notification');
            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body    = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                $mail->Subject = $vars['severity'] . ' Alert: ' . $vars['title'];
                $mail->Body    = '<h2>' . htmlspecialchars($vars['title']) . '</h2><p>' . htmlspecialchars($vars['summary']) . '</p><p>Sources:</p>' . $sourceLinksHtml;
                $mail->AltBody = $vars['title'] . "\n\n" . $vars['summary'] . "\n\nSources:\n" . $sourceLinksText;
            }

            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Breach alert email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a digest email summarizing multiple breach/cyber alerts.
     * One email per recipient instead of one per alert.
     */
    public function sendBreachAlertDigest(array $alerts, string $recipientEmail): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Email is disabled.'];
        }

        if (empty($alerts)) {
            return ['success' => false, 'error' => 'No alerts to send.'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);

            $severityColors = [
                'critical' => ['bg' => '#FEE2E2', 'border' => '#DC2626', 'text' => '#991B1B', 'badge' => '#DC2626'],
                'high'     => ['bg' => '#FFEDD5', 'border' => '#EA580C', 'text' => '#9A3412', 'badge' => '#EA580C'],
                'medium'   => ['bg' => '#FEF3C7', 'border' => '#CA8A04', 'text' => '#854D0E', 'badge' => '#CA8A04'],
                'low'      => ['bg' => '#DCFCE7', 'border' => '#16A34A', 'text' => '#166534', 'badge' => '#16A34A'],
            ];

            $alertUrl = rtrim(baseUrl('breach-alerts.php'), '/');

            // Count severities
            $severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0];
            foreach ($alerts as $a) {
                $sev = strtolower($a['severity'] ?? 'medium');
                if (isset($severityCounts[$sev])) $severityCounts[$sev]++;
            }

            // Build severity summary text
            $sevParts = [];
            foreach ($severityCounts as $sev => $cnt) {
                if ($cnt > 0) $sevParts[] = $cnt . ' ' . ucfirst($sev);
            }
            $severitySummary = implode(', ', $sevParts);

            // Determine highest severity for banner color
            $highestSeverity = 'low';
            foreach (['critical', 'high', 'medium', 'low'] as $sev) {
                if ($severityCounts[$sev] > 0) { $highestSeverity = $sev; break; }
            }
            $bannerColor = $severityColors[$highestSeverity];

            // Build individual alert rows for HTML
            $alertRowsHtml = '';
            $alertRowsText = '';
            foreach ($alerts as $i => $alert) {
                $sev = strtolower($alert['severity'] ?? 'medium');
                $sc = $severityColors[$sev] ?? $severityColors['medium'];
                $title = htmlspecialchars($alert['title'] ?? '', ENT_QUOTES, 'UTF-8');
                $entity = htmlspecialchars($alert['affected_entity'] ?? '', ENT_QUOTES, 'UTF-8');
                $type = ucfirst(str_replace('_', ' ', $alert['alert_type'] ?? 'other'));
                $summary = htmlspecialchars($alert['summary'] ?? '', ENT_QUOTES, 'UTF-8');
                $date = date('M j, Y g:i A', strtotime($alert['created_at'] ?? 'now'));

                // Shadow SaaS / impacted-users indicator (Grip breach feed). A
                // Shadow SaaS breach has no onboarded vendor; show the tag plus
                // the count of users potentially impacted, e.g. "Shadow SaaS / 17 users".
                $isShadow = (($alert['affected_entity_type'] ?? '') === 'shadow_saas');
                $impacted = (isset($alert['impacted_user_count']) && $alert['impacted_user_count'] !== null && $alert['impacted_user_count'] !== '')
                    ? (int)$alert['impacted_user_count'] : null;
                $shadowTagHtml = $isShadow
                    ? ' <span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:11px;padding:1px 6px;border-radius:3px;font-weight:600;">Shadow SaaS' . ($impacted !== null ? ' / ' . $impacted . ' users' : '') . '</span>'
                    : ($impacted !== null ? ' &middot; ' . $impacted . ' users impacted' : '');
                $shadowTagText = $isShadow
                    ? ' | Shadow SaaS' . ($impacted !== null ? " / {$impacted} users" : '')
                    : ($impacted !== null ? " | {$impacted} users impacted" : '');

                $alertRowsHtml .= '<tr><td style="padding:12px 15px;border-bottom:1px solid #e5e7eb;">'
                    . '<div style="margin-bottom:4px;">'
                    . '<span style="display:inline-block;background:' . $sc['badge'] . ';color:#fff;font-size:11px;padding:2px 8px;border-radius:3px;font-weight:600;text-transform:uppercase;margin-right:8px;">' . strtoupper($sev) . '</span>'
                    . '<strong style="color:#333;font-size:14px;">' . $title . '</strong>'
                    . '</div>'
                    . '<div style="color:#666;font-size:13px;margin-bottom:4px;">' . $entity . ' &middot; ' . $type . ' &middot; ' . $date . $shadowTagHtml . '</div>'
                    . '<div style="color:#4b5563;font-size:13px;line-height:1.5;">' . $summary . '</div>'
                    . '</td></tr>';

                $num = $i + 1;
                $alertRowsText .= "{$num}. [" . strtoupper($sev) . "] " . ($alert['title'] ?? '') . "\n"
                    . "   Entity: " . ($alert['affected_entity'] ?? '') . " | Type: {$type} | Date: {$date}{$shadowTagText}\n"
                    . "   " . ($alert['summary'] ?? '') . "\n\n";
            }

            $alertCount = count($alerts);
            $vars = [
                'alert_count'       => (string)$alertCount,
                'severity_summary'  => $severitySummary,
                'alert_rows_html'   => $alertRowsHtml,
                'alert_rows_text'   => $alertRowsText,
                'alert_url'         => $alertUrl,
                'scan_date'         => date('M j, Y g:i A'),
                'severity_color'    => $bannerColor['bg'],
                'severity_border'   => $bannerColor['border'],
                'severity_text_color' => $bannerColor['text'],
            ];

            $dbTemplate = $this->getTemplateFromDb('breach_alert', 'breach_digest');
            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body    = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                // Fallback if template not in DB
                $mail->Subject = "Breach Alert Digest: {$alertCount} New Alert(s)";
                $mail->Body    = '<h2>Breach Alert Digest</h2><p>' . $alertCount . ' new alert(s) detected: ' . htmlspecialchars($severitySummary) . '</p><table>' . $alertRowsHtml . '</table><p><a href="' . htmlspecialchars($alertUrl) . '">View All Alerts</a></p>';
                $mail->AltBody = "BREACH ALERT DIGEST\n{$alertCount} new alert(s): {$severitySummary}\n\n{$alertRowsText}\nView alerts: {$alertUrl}";
            }

            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Breach alert digest email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Send a digest email summarizing vendors currently in review (in_review +
     * ai_review statuses) along with their latest procurement update.
     * One email per recipient. Modeled on sendBreachAlertDigest().
     *
     * Each $vendors element = ['id','vendor_name','status','update_text','update_date'].
     */
    public function sendProcurementDigest(array $vendors, string $recipientEmail): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Email is disabled.'];
        }

        if (empty($vendors)) {
            return ['success' => false, 'error' => 'No vendor updates to send.'];
        }

        try {
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);

            $appUrl = rtrim(baseUrl('procurement-cyber-status.php'), '/');

            // Status badge styling per onboarding status.
            $statusBadges = [
                'in_review' => ['label' => 'In Review', 'bg' => '#DBEAFE', 'text' => '#1E40AF'],
                'ai_review' => ['label' => 'AI Review', 'bg' => '#EDE9FE', 'text' => '#5B21B6'],
            ];

            // Build individual update rows for HTML and text.
            $updateRowsHtml = '';
            $updateRowsText = '';
            foreach ($vendors as $i => $vendor) {
                $status = $vendor['status'] ?? '';
                $badge = $statusBadges[$status] ?? ['label' => ucwords(str_replace('_', ' ', $status)), 'bg' => '#F3F4F6', 'text' => '#374151'];

                $vendorName = htmlspecialchars($vendor['vendor_name'] ?? '', ENT_QUOTES, 'UTF-8');
                $badgeLabel = htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8');
                $updateText = htmlspecialchars($vendor['update_text'] ?? '', ENT_QUOTES, 'UTF-8');
                $updateDate = $vendor['update_date'] ?? '';
                $dateDisplay = $updateDate ? date('M j, Y g:i A', strtotime($updateDate)) : '';
                $dateDisplayHtml = htmlspecialchars($dateDisplay, ENT_QUOTES, 'UTF-8');

                $updateRowsHtml .= '<tr>'
                    . '<td style="padding:12px 15px;border-bottom:1px solid #e5e7eb;vertical-align:top;">'
                    . '<div style="margin-bottom:4px;">'
                    . '<strong style="color:#333;font-size:14px;">' . $vendorName . '</strong>'
                    . '<span style="display:inline-block;background:' . $badge['bg'] . ';color:' . $badge['text'] . ';font-size:11px;padding:2px 8px;border-radius:3px;font-weight:600;margin-left:8px;">' . $badgeLabel . '</span>'
                    . '</div>'
                    . '<div style="color:#666;font-size:13px;margin-bottom:4px;">' . $dateDisplayHtml . '</div>'
                    . '<div style="color:#4b5563;font-size:13px;line-height:1.5;">' . nl2br($updateText) . '</div>'
                    . '</td></tr>';

                $num = $i + 1;
                $updateRowsText .= "{$num}. " . ($vendor['vendor_name'] ?? '') . " [" . $badge['label'] . "]\n"
                    . "   Updated: {$dateDisplay}\n"
                    . "   " . ($vendor['update_text'] ?? '') . "\n\n";
            }

            $vendorCount = count($vendors);
            $vars = [
                'vendor_count'     => (string)$vendorCount,
                'digest_date'      => date('Y-m-d'),
                'update_rows_html' => $updateRowsHtml,
                'update_rows_text' => $updateRowsText,
                'app_url'          => $appUrl,
            ];

            $dbTemplate = $this->getTemplateFromDb('procurement_digest', 'procurement_update_digest');
            if ($dbTemplate) {
                $mail->Subject = $this->renderWithBranding($dbTemplate['email_subject'], $vars);
                $mail->Body    = $this->renderWithBranding($dbTemplate['email_body_html'], $vars);
                $mail->AltBody = $this->renderWithBranding($dbTemplate['email_body_text'], $vars);
            } else {
                // Fallback if template not in DB
                $mail->Subject = "Procurement Update Digest: {$vendorCount} Vendor(s) in Review";
                $mail->Body    = '<h2>Procurement Update Digest</h2><p>' . $vendorCount . ' vendor(s) in review.</p><table>' . $updateRowsHtml . '</table><p><a href="' . htmlspecialchars($appUrl) . '">View Procurement Cyber Status</a></p>';
                $mail->AltBody = "PROCUREMENT UPDATE DIGEST\n{$vendorCount} vendor(s) in review.\n\n{$updateRowsText}\nView: {$appUrl}";
            }

            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Procurement digest email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Digest of vendors whose AI privacy / file-sharing rating went up
     * (VendorPrivacyService::sendIncreaseAlerts). Template shadow_saas /
     * privacy_risk_increase, editable on Admin > Email > Shadow SaaS. Every
     * value from a vendor website is HTML-escaped before it reaches the email.
     *
     * Each $changes element: domain, vendor_name, privacy_from/to/up,
     * sharing_from/to/up, evidence (list of {field, quote, url, source}), summary.
     */
    public function sendPrivacyRiskIncrease(array $changes, string $recipientEmail): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Email is disabled.'];
        }
        if (empty($changes)) {
            return ['success' => false, 'error' => 'No changes to send.'];
        }
        try {
            [$subject, $html, $text] = $this->buildPrivacyRiskIncrease($changes);
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Privacy risk increase email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
