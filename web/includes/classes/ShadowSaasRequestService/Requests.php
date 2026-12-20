<?php
// ShadowSaasRequestService: Creating, emailing and resending requests for Shadow SaaS apps. A trait of
// ShadowSaasRequestService: methods only; its constants and properties stay on the class.

trait ShadowSaasRequestServiceRequests
{

    // ---------------------------------------------------------------------
    // Creating and sending requests
    // ---------------------------------------------------------------------

    /** The app context for a shadow_saas row, or null when it does not exist. */
    public function appFromShadowRow(int $id): ?array
    {
        $r = $this->db->fetchOne("SELECT id, vendor_name, vendor_domain, grip_id FROM shadow_saas WHERE id = :id", [':id' => $id]);
        if (!$r) return null;
        return ['shadow_saas_id' => (int)$r['id'], 'grip_saas_id' => $r['grip_id'] ?: null,
                'app_name' => (string)$r['vendor_name'], 'app_domain' => $r['vendor_domain'] ?: null];
    }

    /** The app context for a Grip app id (Shadow SaaS row first, then the Grip mirror). */
    public function appFromGripId(string $gripId, string $fallbackName = '', string $fallbackDomain = ''): array
    {
        $r = $this->db->fetchOne("SELECT id, vendor_name, vendor_domain FROM shadow_saas WHERE grip_id = :g LIMIT 1", [':g' => $gripId]);
        if ($r) {
            return ['shadow_saas_id' => (int)$r['id'], 'grip_saas_id' => $gripId,
                    'app_name' => (string)$r['vendor_name'], 'app_domain' => $r['vendor_domain'] ?: null];
        }
        return ['shadow_saas_id' => null, 'grip_saas_id' => $gripId,
                'app_name' => $fallbackName !== '' ? $fallbackName : $gripId, 'app_domain' => $fallbackDomain ?: null];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Create one request per address and email each one. $app comes from
     * appFromShadowRow / appFromGripId, or is a free-typed name + domain.
     * $names optionally maps a lowercased address to the person's name.
     * Addresses that already have an open, unexpired request for the same app
     * are skipped rather than sent twice.
     *
     * @return array{sent:int, failed:int, skipped:int, ids:int[], error:?string}
     */
    public function createRequests(array $app, array $emails, ?string $message, int $sentBy, array $names = []): array
    {
        $res = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'ids' => [], 'error' => null];
        $appName = trim((string)($app['app_name'] ?? ''));
        if ($appName === '') { $res['error'] = 'no_app'; return $res; }
        if (!$this->choices()) { $res['error'] = 'no_choices'; return $res; }
        $emails = self::parseEmails(implode(',', $emails))['valid'];
        if (!$emails) { $res['error'] = 'no_recipients'; return $res; }
        if (count($emails) > self::MAX_RECIPIENTS) { $res['error'] = 'too_many'; return $res; }

        $message = $message !== null ? trim($message) : '';
        $message = $message === '' ? null : mb_substr($message, 0, 2000);
        $expires = date('Y-m-d H:i:s', time() + self::expiryDays() * 86400);

        foreach ($emails as $email) {
            if ($this->hasOpenRequest($app, $email)) { $res['skipped']++; continue; }
            $token = bin2hex(random_bytes(32));
            $id = (int)$this->db->insert('shadow_saas_requests', [
                'token_hash'      => self::hashToken($token),
                'shadow_saas_id'  => $app['shadow_saas_id'] ?? null,
                'grip_saas_id'    => $app['grip_saas_id'] ?? null,
                'app_name'        => mb_substr($appName, 0, 500),
                'app_domain'      => !empty($app['app_domain']) ? mb_substr((string)$app['app_domain'], 0, 255) : null,
                'requester_email' => $email,
                'requester_name'  => isset($names[$email]) && trim((string)$names[$email]) !== '' ? mb_substr(trim((string)$names[$email]), 0, 255) : null,
                'message'         => $message,
                'status'          => 'sent',
                'sent_by'         => $sentBy ?: null,
                'sent_at'         => date('Y-m-d H:i:s'),
                'expires_at'      => $expires,
            ]);
            $res['ids'][] = $id;
            $ok = $this->sendRequestEmail($id, $token);
            $ok ? $res['sent']++ : $res['failed']++;
        }
        return $res;
    }

    private function hasOpenRequest(array $app, string $email): bool
    {
        $in = implode(',', array_fill(0, count(self::OPEN_STATUSES), '?'));
        $params = self::OPEN_STATUSES;
        $params[] = $email;
        if (!empty($app['shadow_saas_id'])) {
            $match = 'shadow_saas_id = ?'; $params[] = (int)$app['shadow_saas_id'];
        } elseif (!empty($app['grip_saas_id'])) {
            $match = 'grip_saas_id = ?'; $params[] = (string)$app['grip_saas_id'];
        } else {
            $match = 'app_name = ?'; $params[] = (string)$app['app_name'];
        }
        $params[] = date('Y-m-d H:i:s');
        return (bool)$this->db->fetchOne(
            "SELECT id FROM shadow_saas_requests WHERE status IN ({$in}) AND requester_email = ? AND {$match} AND expires_at > ? LIMIT 1",
            $params
        );
    }

    /** Email the request link; records the outcome on the row. */
    public function sendRequestEmail(int $id, string $token): bool
    {
        $req = $this->get($id);
        if (!$req) return false;
        $mail = new EmailService($this->db, new Encryption());
        if (!$mail->isEnabled()) {
            $this->db->update('shadow_saas_requests', ['email_status' => 'disabled', 'email_error' => 'Email is disabled.'], 'id = :id', [':id' => $id]);
            return false;
        }
        $sender = $req['sent_by'] ? $this->db->fetchOne("SELECT full_name, email FROM users WHERE id = :id", [':id' => (int)$req['sent_by']]) : null;
        $r = $mail->sendShadowSaasRequest($req, self::linkUrl($token), $this->choices(), $sender ?: []);
        $this->db->update('shadow_saas_requests', [
            'email_status' => !empty($r['success']) ? 'sent' : 'failed',
            'email_error'  => !empty($r['success']) ? null : mb_substr((string)($r['error'] ?? 'Send failed'), 0, 500),
        ], 'id = :id', [':id' => $id]);
        return !empty($r['success']);
    }

    public static function linkUrl(string $token, ?int $choice = null): string
    {
        return baseUrl('shadow-saas-request.php?t=' . rawurlencode($token) . ($choice !== null ? '&c=' . $choice : ''));
    }

    /**
     * New link + fresh expiry + email again. The old link stops working.
     * Only for requests still waiting on the user.
     */
    public function resend(int $id): bool
    {
        $req = $this->get($id);
        if (!$req || !in_array($req['status'], self::OPEN_STATUSES, true)) return false;
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + self::expiryDays() * 86400);
        $this->db->update('shadow_saas_requests', [
            'token_hash' => self::hashToken($token),
            'expires_at' => $expires,
            'sent_at'    => date('Y-m-d H:i:s'),
        ], 'id = :id', [':id' => $id]);
        if (!empty($req['assessment_id'])) {
            $this->db->update('vendor_assessments', ['expires_at' => $expires], 'id = :id AND status != :done', [':id' => (int)$req['assessment_id'], ':done' => 'completed']);
        }
        return $this->sendRequestEmail($id, $token);
    }
}
