<?php
// EmailService: Legal emails: CCPA in-scope notices and contract emails. A trait of EmailService: methods only; its
// constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceLegal
{
    /**
     * Tell a legal group member that a vendor is in CCPA scope (template
     * legal / ccpa_vendor_in_scope; a customized copy in email_templates wins).
     * $plain values are escaped into the HTML.
     */
    public function sendLegalCcpaInScope(array $plain, string $recipientEmail): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            $tpl = $this->getTemplateFromDb('legal', 'ccpa_vendor_in_scope') ?: (function () {
                $d = self::getDefaultTemplateContent('legal', 'ccpa_vendor_in_scope');
                return $d ? ['email_subject' => $d['subject'], 'email_body_html' => $d['html'], 'email_body_text' => $d['text']] : null;
            })();
            if (!$tpl) throw new Exception('Email template legal/ccpa_vendor_in_scope not found.');
            $esc = [];
            foreach ($plain as $k => $v) $esc[$k] = nl2br(htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'));
            $esc['vendor_url'] = htmlspecialchars((string)($plain['vendor_url'] ?? ''), ENT_QUOTES, 'UTF-8');
            $subjectVars = array_map(fn($v) => preg_replace('/[\r\n]+/', ' ', (string)$v), $plain);
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = preg_replace('/[\r\n]+/', ' ', $this->renderWithBranding((string)$tpl['email_subject'], $subjectVars));
            $mail->Body    = $this->renderWithBranding((string)$tpl['email_body_html'], $esc);
            $mail->AltBody = $this->renderWithBranding((string)($tpl['email_body_text'] ?? ''), $plain);
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('CCPA legal email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * CLM emails (templates legal / contract_portal_* and contract_sign_request,
     * contract_sign_code, contract_sign_completed, contract_sign_activity; a
     * customized copy in email_templates wins).
     * $plain values are escaped into the HTML; URLs are escaped as attributes.
     * "{{" in a value is broken up so text from the other party can never
     * pull another template variable in.
     */
    /**
     * A notice letter to the other party: the text Legal wrote, escaped, with the letter attached as a PDF.
     * Replies and a copy go to the legal user who sent it. No template variables are read from the text.
     */
    public function sendContractNoticeLetter(string $to, string $toName, string $subject, string $text, string $pdf, string $pdfName,
                                             string $replyTo = '', string $replyName = ''): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            $one = fn(string $s) => mb_substr(trim(preg_replace('/[\r\n]+/', ' ', $s)), 0, 200);
            $mail = $this->createMailer();
            $mail->addAddress($to, $one($toName));
            if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo, $one($replyName));
                if (strcasecmp($replyTo, $to) !== 0) $mail->addCC($replyTo, $one($replyName));
            }
            $mail->Subject = $one($subject);
            $mail->Body    = '<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222222; line-height: 1.6;">'
                           . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</div>';
            $mail->AltBody = $text;
            $mail->addStringAttachment($pdf, $pdfName, 'base64', 'application/pdf');
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Contract notice letter email error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /** The template without the detail rows this message has nothing for (approvals and access requests share it). */
    private static function withoutEmptyRows(array $tpl, array $plain): array
    {
        foreach (['party', 'renewal', 'notice_deadline', 'expiration', 'decision', 'value'] as $f) {
            if (!in_array(trim((string)($plain[$f] ?? '')), ['', '-'], true)) continue;
            $cell = '(?:(?!</?tr\b).)*';
            $tpl['email_body_html'] = preg_replace('~[ \t]*<tr\b[^>]*>' . $cell . '\{\{' . $f . '\}\}' . $cell . '</tr>\R?~su', '', (string)$tpl['email_body_html']) ?? $tpl['email_body_html'];
            $tpl['email_body_text'] = preg_replace('~^[^\n{]*\{\{' . $f . '\}\}[ \t]*(?:\R|\z)~mu', '', (string)($tpl['email_body_text'] ?? '')) ?? $tpl['email_body_text'];
        }
        return $tpl;
    }

    public function sendContractEmail(string $key, array $plain, string $recipientEmail): array
    {
        if (!in_array($key, ['contract_portal_link', 'contract_portal_code', 'contract_portal_activity',
                             'contract_sign_request', 'contract_sign_code', 'contract_sign_completed', 'contract_sign_activity',
                             'contract_renewal_alert', 'contract_coi_alert', 'employee_nda_notice', 'employee_nda_person'], true)) {
            return ['success' => false, 'error' => 'Unknown contract email ' . $key];
        }
        if (!$this->isEnabled()) return ['success' => false, 'error' => 'Email is disabled.'];
        try {
            $tpl = $this->getTemplateFromDb('legal', $key) ?: (function () use ($key) {
                $d = self::getDefaultTemplateContent('legal', $key);
                return $d ? ['email_subject' => $d['subject'], 'email_body_html' => $d['html'], 'email_body_text' => $d['text']] : null;
            })();
            if (!$tpl) throw new Exception('Email template legal/' . $key . ' not found.');
            if ($key === 'contract_renewal_alert') $tpl = self::withoutEmptyRows($tpl, $plain);
            $plain = array_map(fn($v) => str_replace(['{{', '}}'], ['{ {', '} }'], (string)$v), $plain);
            $esc = [];
            foreach ($plain as $k => $v) $esc[$k] = nl2br(htmlspecialchars($v, ENT_QUOTES, 'UTF-8'));
            foreach (['portal_url', 'contract_url', 'sign_url', 'download_url'] as $u) {
                if (isset($plain[$u])) $esc[$u] = htmlspecialchars($plain[$u], ENT_QUOTES, 'UTF-8');
            }
            $subjectVars = array_map(fn($v) => mb_substr(preg_replace('/[\r\n]+/', ' ', $v), 0, 150), $plain);
            $mail = $this->createMailer();
            $mail->addAddress($recipientEmail);
            $mail->Subject = preg_replace('/[\r\n]+/', ' ', $this->renderWithBranding((string)$tpl['email_subject'], $subjectVars));
            $mail->Body    = $this->renderWithBranding((string)$tpl['email_body_html'], $esc);
            $mail->AltBody = $this->renderWithBranding((string)($tpl['email_body_text'] ?? ''), $plain);
            $this->sendEmail($mail);
            return ['success' => true];
        } catch (Exception $e) {
            error_log('Contract email (' . $key . ') error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
