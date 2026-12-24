<?php
// EmailService: Configuration, the SMTP mailer, Microsoft Graph sending and the send entry point. A trait of
// EmailService: methods only; its constants and properties stay on the class.

use PHPMailer\PHPMailer\PHPMailer;

trait EmailServiceTransport
{
    /**
     * Raids the app_config table for anything that smells like email/SMTP settings.
     * Decrypts passwords on the fly because we're not animals who store plaintext.
     * If the DB takes a nap, we just disable email and quietly log the shame.
     */
    private function loadConfig() {
        try {
            // Grab every config row that starts with email_ or smtp_ -- cast a wide net
            $configs = $this->db->fetchAll(
                "SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE 'email_%' OR config_key LIKE 'smtp_%'"
            );

            foreach ($configs as $row) {
                $value = $row['config_value'];

                // If somebody bothered to encrypt this value, let's decrypt it.
                // Otherwise we'd just be emailing base64 gibberish as our password.
                if ($row['is_encrypted'] == 1 && !empty($value)) {
                    $value = $this->encryption->decrypt($value);
                }

                $this->config[$row['config_key']] = $value;
            }

            // Only flip the switch if someone explicitly set email_enabled to '1'
            $this->enabled = isset($this->config['email_enabled']) && $this->config['email_enabled'] === '1';
        } catch (Exception $e) {
            // Something went sideways -- log it and pretend email doesn't exist
            error_log("EmailService: Failed to load config - " . $e->getMessage());
            $this->enabled = false;
        }
    }

    /**
     * Quick sanity check: are emails even turned on?
     * Spoiler: half the time they're not, and you'll spend 20 minutes debugging
     * before you check this flag. Ask me how I know.
     */
    public function isEnabled() {
        return $this->enabled;
    }

    /**
     * Creates and configures a PHPMailer instance with all SMTP settings from the database.
     * Handles host, port, encryption, authentication, TLS peer verification, and from address.
     */
    private function createMailer() {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $this->config['smtp_host'] ?? 'localhost';
        $mail->Port = intval($this->config['smtp_port'] ?? 25);

        // Fail in seconds, not PHPMailer's default 300: an unanswered server
        // left "Send test email" (and every send) spinning for five minutes.
        $mail->Timeout = 30;                       // opening the connection
        $mail->getSMTPInstance()->Timelimit = 30;  // waiting for each reply (default 300)

        $encryption = $this->config['smtp_encryption'] ?? 'none';
        // Port 465 is implicit TLS only (RFC 8314): the server says nothing
        // until a TLS handshake, so STARTTLS ("TLS") there waits forever.
        if ($encryption === 'tls' && $mail->Port === 465) $encryption = 'ssl';
        if ($encryption === 'tls') {
            $mail->SMTPSecure = 'tls';
        } elseif ($encryption === 'ssl') {
            $mail->SMTPSecure = 'ssl';
        } else {
            // Preserve the behavior of the previous (5.2.9) library, which had no
            // opportunistic TLS: when the admin selected "none", do not let 6.x
            // silently upgrade to STARTTLS, so an internal relay keeps working
            // exactly as before. Admins who want TLS select it explicitly above.
            $mail->SMTPAutoTLS = false;
        }

        if (!empty($this->config['smtp_username'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['smtp_username'];
            $mail->Password = $this->config['smtp_password'] ?? '';
        }

        $mail->setFrom(
            $this->config['email_from_email'] ?? 'noreply@example.com',
            $this->config['email_from_name'] ?? 'TPRM System'
        );

        $mail->XMailer = 'FairTPRM 2.0.0';
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        return $mail;
    }

    /**
     * Returns the configured email transport method: 'smtp' or 'microsoft_graph'.
     */
    public function getEmailMethod(): string
    {
        return $this->config['email_method'] ?? 'smtp';
    }

    /**
     * Obtains an OAuth2 access token for Microsoft Graph API using client credentials flow.
     * Caches the token in memory for the duration of the request to avoid repeated auth calls.
     */
    private function getGraphAccessToken(): string
    {
        if ($this->graphAccessToken && time() < $this->graphTokenExpiry) {
            return $this->graphAccessToken;
        }

        $tenantId = $this->config['email_ms_tenant_id'] ?? '';
        $clientId = $this->config['email_ms_client_id'] ?? '';
        $clientSecret = $this->config['email_ms_client_secret'] ?? '';

        if (empty($tenantId) || empty($clientId) || empty($clientSecret)) {
            throw new Exception('Microsoft 365 Graph API credentials are not configured.');
        }

        $tokenUrl = "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token";
        $postFields = http_build_query([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'scope' => 'https://graph.microsoft.com/.default',
            'grant_type' => 'client_credentials',
        ]);

        $ch = curl_init($tokenUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception('Graph API token request failed: ' . $curlError);
        }

        $data = json_decode($response, true);
        if ($httpCode !== 200 || empty($data['access_token'])) {
            $errorDesc = $data['error_description'] ?? $data['error'] ?? 'Unknown error';
            throw new Exception('Graph API token request failed: ' . $errorDesc);
        }

        $this->graphAccessToken = $data['access_token'];
        $this->graphTokenExpiry = time() + ($data['expires_in'] ?? 3600) - 60;

        return $this->graphAccessToken;
    }

    /**
     * Sends an email via Microsoft Graph API using the /users/{sender}/sendMail endpoint.
     * Expects a fully configured PHPMailer object (for subject, body, recipients, etc.)
     * but routes delivery through Graph instead of SMTP.
     */
    private function sendViaGraph(PHPMailer $mail): void
    {
        $token = $this->getGraphAccessToken();
        $sender = $this->config['email_ms_sender'] ?? '';

        if (empty($sender)) {
            throw new Exception('Microsoft 365 sender email is not configured.');
        }

        // Build recipient arrays from PHPMailer's address lists
        $toRecipients = [];
        foreach ($mail->getToAddresses() as $addr) {
            $recipient = ['emailAddress' => ['address' => $addr[0]]];
            if (!empty($addr[1])) {
                $recipient['emailAddress']['name'] = $addr[1];
            }
            $toRecipients[] = $recipient;
        }

        $ccRecipients = [];
        foreach ($mail->getCCAddresses() as $addr) {
            $recipient = ['emailAddress' => ['address' => $addr[0]]];
            if (!empty($addr[1])) {
                $recipient['emailAddress']['name'] = $addr[1];
            }
            $ccRecipients[] = $recipient;
        }

        $bccRecipients = [];
        foreach ($mail->getBCCAddresses() as $addr) {
            $recipient = ['emailAddress' => ['address' => $addr[0]]];
            if (!empty($addr[1])) {
                $recipient['emailAddress']['name'] = $addr[1];
            }
            $bccRecipients[] = $recipient;
        }

        $message = [
            'subject' => $mail->Subject,
            'body' => [
                'contentType' => $mail->ContentType === 'text/html' ? 'HTML' : 'Text',
                'content' => $mail->Body,
            ],
            'toRecipients' => $toRecipients,
        ];

        if (!empty($ccRecipients)) {
            $message['ccRecipients'] = $ccRecipients;
        }
        if (!empty($bccRecipients)) {
            $message['bccRecipients'] = $bccRecipients;
        }

        foreach ($mail->getReplyToAddresses() as $addr) {
            $message['replyTo'][] = ['emailAddress' => ['address' => $addr[0]] + (!empty($addr[1]) ? ['name' => $addr[1]] : [])];
        }
        // Attachments added from memory (addStringAttachment): [0] bytes, [2] name, [4] type, [5] true.
        foreach ($mail->getAttachments() as $att) {
            if (empty($att[5])) continue;
            $message['attachments'][] = ['@odata.type' => '#microsoft.graph.fileAttachment', 'name' => (string)$att[2],
                                         'contentType' => (string)$att[4], 'contentBytes' => base64_encode((string)$att[0])];
        }

        $payload = json_encode(['message' => $message, 'saveToSentItems' => false]);
        $graphUrl = "https://graph.microsoft.com/v1.0/users/" . urlencode($sender) . "/sendMail";

        $ch = curl_init($graphUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception('Graph API sendMail request failed: ' . $curlError);
        }

        // 202 Accepted is the success response for sendMail
        if ($httpCode !== 202) {
            $data = json_decode($response, true);
            $errorMsg = $data['error']['message'] ?? "HTTP {$httpCode}";
            throw new Exception('Graph API sendMail failed: ' . $errorMsg);
        }
    }

    /**
     * Put the first real sentence of a message at the top as hidden preview text: without it an inbox shows the header
     * title under every subject. A plain message with neither a <body> tag nor a header table is left as it is.
     */
    public static function withPreheader(string $html): string
    {
        if (strpos($html, 'data-preheader') !== false) return $html;
        if (preg_match('/<body\b[^>]*>/i', $html, $body, PREG_OFFSET_CAPTURE)) $at = $body[0][1] + strlen($body[0][0]);
        elseif (preg_match('/^\s*<table\b/i', $html)) $at = 0;
        else return $html;

        preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', substr($html, $at), $paragraphs);
        $line = $second = null;
        foreach ($paragraphs[1] as $p) {
            $text = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($p), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            // Not a greeting, not a label, and never a sign-in code on a locked screen
            if (mb_strlen($text) < 25 || preg_match('/^(hello|hi|dear)\b[^.]{0,80}$/iu', $text) || preg_match('/\b\d{6}\b/', $text)) continue;
            if (preg_match('/\b(do not reply|automated (message|email|notification))\b/i', $text)) continue;
            if ($line === null) $line = $text;
            else $second ??= $text;
            // A headline is the same in every message of its kind: a sentence further down says more
            if (mb_strlen($text) >= 60 || preg_match('/[.!?]$/u', $text)) { $line = $second = $text; break; }
        }
        $line = $second ?? $line; // two short lines: the headline and what happened
        if ($line === null) return $html;
        $line = mb_strlen($line) > 140 ? rtrim(mb_substr($line, 0, 137)) . '...' : $line;
        $hidden = '<div data-preheader style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#ffffff;">'
            . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . str_repeat('&#847;&zwnj;&nbsp;', 60) . '</div>';
        return substr($html, 0, $at) . $hidden . substr($html, $at);
    }

    /**
     * Unified email dispatch: routes to either PHPMailer SMTP or Graph API
     * based on the configured email_method. Accepts a fully configured PHPMailer instance.
     */
    private function sendEmail(PHPMailer $mail): void
    {
        $mail->Body = self::withPreheader((string)$mail->Body);
        if ($this->getEmailMethod() === 'microsoft_graph') {
            $this->sendViaGraph($mail);
        } else {
            $mail->send();
        }
    }
}
