<?php
// EmailService: Shadow SaaS emails: privacy risk body, request choice buttons, requests and posture waivers. A trait of
// EmailService: methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceShadowSaas
{
    /** [subject, html, text] of the privacy risk increase digest (separate from sending, for tests). */
    public function buildPrivacyRiskIncrease(array $changes): array
    {
            $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
            $badge = ['High' => '#DC2626', 'Medium' => '#D97706', 'Low' => '#16A34A', 'Unknown' => '#6B7280'];
            $rowsHtml = ''; $rowsText = '';
            foreach (array_values($changes) as $i => $c) {
                $lines = [];
                if (!empty($c['privacy_up'])) $lines[] = ['Privacy', $c['privacy_from'], $c['privacy_to'], ['trains_on_customer_data', 'customer_content_license', 'sells_or_shares_for_advertising', 'shares_with_third_parties', 'retention']];
                if (!empty($c['sharing_up'])) $lines[] = ['File Sharing', $c['sharing_from'], $c['sharing_to'], ['file_upload', 'ai_processes_files', 'external_file_sharing']];
                $url = baseUrl('shadow-saas.php?status=all&search=' . rawurlencode((string)$c['domain']));
                $rowsHtml .= '<tr><td style="padding:12px 15px;border-bottom:1px solid #e5e7eb;">'
                    . '<div style="margin-bottom:6px;"><a href="' . $h($url) . '" style="color:#111827;font-size:14px;font-weight:bold;text-decoration:none;">' . $h($c['vendor_name'] ?: $c['domain']) . '</a> <span style="color:#6b7280;font-size:12px;">' . $h($c['domain']) . '</span></div>';
                $rowsText .= ($i + 1) . '. ' . ($c['vendor_name'] ?: $c['domain']) . ' (' . $c['domain'] . ")\n";
                foreach ($lines as [$label, $from, $to, $fields]) {
                    $rowsHtml .= '<div style="font-size:13px;color:#374151;margin:2px 0;">' . $h($label) . ': '
                        . '<span style="color:#6b7280;">' . $h($from) . '</span> &rarr; '
                        . '<span style="display:inline-block;background:' . ($badge[$to] ?? '#6B7280') . ';color:#fff;font-size:11px;padding:1px 7px;border-radius:3px;font-weight:600;">' . $h($to) . '</span></div>';
                    $rowsText .= "   {$label}: {$from} -> {$to}\n";
                    foreach ((array)($c['evidence'] ?? []) as $ev) {
                        if (!is_array($ev) || !in_array($ev['field'] ?? '', $fields, true)) continue;
                        $src = ($ev['source'] ?? '') === 'ai_knowledge' ? 'AI product knowledge' : (($ev['source'] ?? '') === 'grip' ? 'Grip privacy data' : (string)($ev['url'] ?? ''));
                        $rowsHtml .= '<div style="margin:4px 0 4px 10px;padding:6px 10px;border-left:3px solid #d1d5db;color:#4b5563;font-size:12px;">&ldquo;' . $h(mb_substr((string)($ev['quote'] ?? ''), 0, 300)) . '&rdquo;'
                            . ($src !== '' ? '<div style="color:#9ca3af;font-size:11px;margin-top:2px;">' . $h($src) . '</div>' : '') . '</div>';
                        $rowsText .= '      "' . mb_substr((string)($ev['quote'] ?? ''), 0, 300) . '"' . ($src !== '' ? " ({$src})" : '') . "\n";
                        break;   // one quote per change keeps the digest short
                    }
                }
                $rowsHtml .= '</td></tr>';
                $rowsText .= "\n";
            }
            $vars = [
                'change_count'     => (string)count($changes),
                'change_rows_html' => $rowsHtml,
                'change_rows_text' => $rowsText,
                'run_date'         => date('M j, Y g:i A'),
                'shadow_saas_url'  => baseUrl('shadow-saas.php'),
            ];
            $tpl = $this->getTemplateFromDb('shadow_saas', 'privacy_risk_increase') ?: (function () {
                $d = self::getDefaultTemplateContent('shadow_saas', 'privacy_risk_increase');
                return $d ? ['email_subject' => $d['subject'], 'email_body_html' => $d['html'], 'email_body_text' => $d['text']] : null;
            })();
            return [
                $this->renderWithBranding($tpl['email_subject'], $vars),
                $this->renderWithBranding($tpl['email_body_html'], $vars),
                $this->renderWithBranding($tpl['email_body_text'], $vars),
            ];
    }
    /**
     * The request choice buttons: one bulletproof (table) button per choice,
     * with its optional description underneath. Labels and descriptions are
     * escaped; $urlFor($index) gives each button's link.
     */
    public static function choiceButtonsHtml(array $choices, callable $urlFor, string $buttonColor): string
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $buttonColor)) $buttonColor = '#35a0a3';
        $out = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 10px 0;">';
        foreach (array_values($choices) as $i => $c) {
            $out .= '<tr><td align="center" style="padding: 8px 0;">'
                . '<a href="' . $h($urlFor($i)) . '" style="display: inline-block; min-width: 220px; padding: 14px 30px; background-color: ' . $buttonColor . '; color: #ffffff; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">' . $h($c['label'] ?? '') . '</a>'
                . (!empty($c['description']) ? '<div style="color: #6b7280; font-size: 13px; margin-top: 6px;">' . $h($c['description']) . '</div>' : '')
                . '</td></tr>';
        }
        return $out . '</table>';
    }

    /** Render a shadow_saas template: HTML gets escaped values, text and subject raw ones. */
    private function renderShadowSaasTemplate(string $key, array $plain, array $rawHtml): array
    {
        $tpl = $this->getTemplateFromDb('shadow_saas', $key) ?: (function () use ($key) {
            $d = self::getDefaultTemplateContent('shadow_saas', $key);
            return $d ? ['email_subject' => $d['subject'], 'email_body_html' => $d['html'], 'email_body_text' => $d['text']] : null;
        })();
        if (!$tpl) throw new Exception('Email template shadow_saas/' . $key . ' not found.');
        $esc = [];
        foreach ($plain as $k => $v) $esc[$k] = nl2br(htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'));
        $subjectVars = array_map(fn($v) => preg_replace('/[\r\n]+/', ' ', (string)$v), $plain);
        return [
            preg_replace('/[\r\n]+/', ' ', $this->renderWithBranding((string)$tpl['email_subject'], $subjectVars)),
            $this->renderWithBranding((string)$tpl['email_body_html'], array_merge($esc, $rawHtml)),
            $this->renderWithBranding((string)($tpl['email_body_text'] ?? ''), $plain),
        ];
    }

    /**
     * [subject, html, text] of the request email to an app user (template
     * shadow_saas / saas_request). $choices from ShadowSaasRequestService::choices().
     */
    public function buildShadowSaasRequest(array $req, string $linkUrl, array $choices, array $sender = []): array
    {
        $urlFor = fn($i) => $linkUrl . '&c=' . (int)$i;
        $text = '';
        foreach (array_values($choices) as $i => $c) {
            $text .= $c['label'] . ': ' . $urlFor($i) . "\n" . (!empty($c['description']) ? '  ' . $c['description'] . "\n" : '');
        }
        $plain = [
            'app_name'          => (string)$req['app_name'],
            'app_domain'        => (string)($req['app_domain'] ?? ''),
            'requester_name'    => trim((string)($req['requester_name'] ?? '')) ?: (string)$req['requester_email'],
            'requester_email'   => (string)$req['requester_email'],
            'message'           => (string)($req['message'] ?? ''),
            'sender_name'       => trim((string)($sender['full_name'] ?? '')),
            'expires_at'        => !empty($req['expires_at']) ? date('F j, Y', strtotime($req['expires_at'])) : '',
            'request_url'       => $linkUrl,
            'choice_links_text' => $text,
        ];
        $raw = [
            'choice_buttons_html' => self::choiceButtonsHtml($choices, $urlFor, self::getEmailBrandingVars()['button_color']),
            'request_url'         => htmlspecialchars($linkUrl, ENT_QUOTES, 'UTF-8'),
        ];
        return $this->renderShadowSaasTemplate('saas_request', $plain, $raw);
    }

    public function sendShadowSaasRequest(array $req, string $linkUrl, array $choices, array $sender = []): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            [$subject, $html, $text] = $this->buildShadowSaasRequest($req, $linkUrl, $choices, $sender);
            $mail = $this->createMailer();
            $mail->addAddress((string)$req['requester_email']);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Shadow SaaS request email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * [subject, html, text] of the "request submitted" email to the reviewers
     * (template shadow_saas / saas_request_submitted). Every answer is escaped.
     */
    public function buildShadowSaasRequestSubmitted(array $req, array $answers): array
    {
        $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $rowsHtml = ''; $rowsText = '';
        foreach (array_slice($answers, 0, 40) as $a) {
            $ans = mb_substr((string)$a['answer'], 0, 1000);
            $rowsHtml .= '<tr><td style="padding:10px 15px;border-bottom:1px solid #e5e7eb;font-size:13px;">'
                . '<div style="color:#6b7280;">' . $h($a['question']) . '</div>'
                . '<div style="color:#111827;margin-top:2px;">' . nl2br($h($ans)) . '</div></td></tr>';
            $rowsText .= '- ' . $a['question'] . "\n  " . str_replace("\n", "\n  ", $ans) . "\n";
        }
        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td style="padding:10px 15px;font-size:13px;color:#6b7280;">No answers recorded.</td></tr>';
        }
        $name = trim(($req['submitter_first_name'] ?? '') . ' ' . ($req['submitter_last_name'] ?? ''));
        if ($name === '' && !empty($req['assessment_id'])) {
            $a = $this->db->fetchOne("SELECT submitter_name FROM vendor_assessments WHERE id = :id", [':id' => (int)$req['assessment_id']]);
            $name = trim((string)($a['submitter_name'] ?? ''));
        }
        $plain = [
            'app_name'         => (string)$req['app_name'],
            'app_domain'       => (string)($req['app_domain'] ?? ''),
            'choice_label'     => (string)($req['choice_label'] ?? ''),
            'requester_email'  => (string)$req['requester_email'],
            'submitter_name'   => $name !== '' ? $name : (string)$req['requester_email'],
            'submitter_ip'     => (string)($req['submitter_ip'] ?? ''),
            'submitted_at'     => date('M j, Y g:i A', strtotime($req['submitted_at'] ?? 'now')),
            'answer_rows_text' => $rowsText !== '' ? $rowsText : "No answers recorded.\n",
            'review_url'       => baseUrl('shadow-saas-requests.php?id=' . (int)$req['id']),
        ];
        $raw = [
            'answer_rows_html' => $rowsHtml,
            'review_url'       => $h($plain['review_url']),
        ];
        return $this->renderShadowSaasTemplate('saas_request_submitted', $plain, $raw);
    }

    public function sendShadowSaasRequestSubmitted(array $req, array $answers, string $recipientEmail): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            [$subject, $html, $text] = $this->buildShadowSaasRequestSubmitted($req, $answers);
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Shadow SaaS request submitted email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Posture waiver emails (templates shadow_saas / posture_waiver_requested
     * and posture_waiver_decided, editable on Admin > Email > Shadow SaaS).
     * $plain values are escaped into the HTML; finding names are deliberately
     * not part of either email (they can identify people).
     */
    public function buildPostureWaiverEmail(string $key, array $plain): array
    {
        if (!in_array($key, ['posture_waiver_requested', 'posture_waiver_decided'], true)) {
            throw new Exception('Unknown posture waiver template ' . $key);
        }
        $raw = [];
        foreach (['review_url', 'check_url'] as $u) {
            if (isset($plain[$u])) $raw[$u] = htmlspecialchars((string)$plain[$u], ENT_QUOTES, 'UTF-8');
        }
        return $this->renderShadowSaasTemplate($key, $plain, $raw);
    }

    public function sendPostureWaiverEmail(string $key, array $plain, string $recipientEmail): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            [$subject, $html, $text] = $this->buildPostureWaiverEmail($key, $plain);
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Posture waiver email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
