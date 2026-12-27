<?php
/**
 * E-signature by a signing authority, in the app (no emailed code).
 * Part of ContractSignatureService (a trait so the class stays readable); uses its helpers and constants.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The signer row must be assigned to the logged-in user (user_id) and the user must still be a signing authority.
 * Signing and declining need the account password again (and the authenticator code when the account uses one);
 * failures count toward the same lock as wrong emailed codes. Then the normal signing path runs, so the document
 * hash, signing order, consent and seal rules are exactly the same as for any other signer.
 */
trait ContractSignAuthority
{
    /** The signer row assigned to this user, or an exception. */
    public function authoritySigner(int $uid, int $signerId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!(new ContractSigningAuthority($this->db))->isAuthority($uid)) throw new RuntimeException('contracts.err_denied');
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE id = :id AND user_id = :u", [':id' => $signerId, ':u' => $uid]);
        if (!$s) throw new InvalidArgumentException('contracts.err_not_found');
        // The signer's account changed since the request went out: held until the legal side sends a new request.
        if ((new ContractIdentityService($this->db))->signerHeld($signerId)) throw new RuntimeException('contracts.err_sa_held');
        // Their turn has come only once they are invited (sequential order); before that there is nothing to open.
        if ($s['invited_at'] === null) throw new RuntimeException('contracts.err_sa_not_yet');
        return $s;
    }

    /** The actor for an authority's actions: the signer, attributed to their user account. */
    private static function authorityCtx(array $s, int $uid): array
    {
        return ['uid' => $uid] + self::signerCtx($s);
    }

    /** Password (and authenticator code when enabled) again. Wrong answers count toward the signer lock. */
    private function stepUp(array $s, int $uid, string $password, string $otp): void
    {
        $req = $this->requireState($s, ['open']);
        $u = $this->db->fetchOne("SELECT password_hash, totp_enabled FROM users WHERE id = :u AND is_active = 1", [':u' => $uid]);
        $ok = $u && $password !== '' && password_verify($password, (string)$u['password_hash']);
        if ($ok && !empty($u['totp_enabled'])) {
            $ok = preg_match('/^\d{6}$/', preg_replace('/\s+/', '', $otp)) === 1 && Auth::getInstance()->verifyTOTP($uid, preg_replace('/\s+/', '', $otp));
        }
        if ($ok) return;
        $this->db->query("UPDATE contract_signers SET failed_total = failed_total + 1 WHERE id = :id", [':id' => (int)$s['id']]);
        $failed = (int)$this->db->fetchOne("SELECT failed_total FROM contract_signers WHERE id = :id", [':id' => (int)$s['id']])['failed_total'];
        $ctx = self::authorityCtx($s, $uid);
        $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_auth_failed', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
        Auth::recordEvent($uid, 'contract_sign_auth_failed', 'contracts', (int)$req['contract_id'], ['new' => ['signer' => (int)$s['id'], 'failed' => $failed]]);
        // Five wrong passwords lock this request for them (emailed codes allow more: those are guessed, not known).
        if ($failed >= 5) {
            $st = $this->db->query("UPDATE contract_signers SET locked_at = :n WHERE id = :id AND locked_at IS NULL", [':n' => self::now(), ':id' => (int)$s['id']]);
            if ($st->rowCount() === 1) {
                $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_locked', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
                $this->notifyLegal($req, $s, 'locked', '');
            }
            throw new RuntimeException('contracts.err_sa_locked');
        }
        throw new RuntimeException('contracts.err_sa_auth');
    }

    /** Marks this signer verified for the current session (the normal signing path checks it). */
    private function authorityVerified(array $s): array
    {
        if ($s['verified_at'] === null) {
            $this->db->query("UPDATE contract_signers SET verified_at = :n WHERE id = :id AND verified_at IS NULL", [':n' => self::now(), ':id' => (int)$s['id']]);
        }
        $_SESSION[self::SESSION_KEY][(int)$s['id']] = ['h' => (string)$s['token_hash'], 't' => time()];
        return $this->db->fetchOne("SELECT * FROM contract_signers WHERE id = :id", [':id' => (int)$s['id']]);
    }

    private function authorityForget(array $s): void
    {
        unset($_SESSION[self::SESSION_KEY][(int)$s['id']]);
    }

    /** [bytes, filename] of the document to sign, for the assigned authority. Records the first view. */
    public function authorityDocument(int $uid, int $signerId): array
    {
        $s = $this->authoritySigner($uid, $signerId);
        $req = $this->requireState($s, ['open', 'signed']);
        $pdf = $this->pdfFor($req, 'document');
        if ($s['viewed_at'] === null) {
            $this->db->query("UPDATE contract_signers SET viewed_at = :n WHERE id = :id AND viewed_at IS NULL", [':n' => self::now(), ':id' => (int)$s['id']]);
        }
        $this->svc->logEvent((int)$req['contract_id'], self::authorityCtx($s, $uid), 'sign_viewed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'document_sha256' => (string)$req['document_sha256'], 'in_app' => true]);
        return [$pdf, $this->fileName($req, 'to-sign')];
    }

    /**
     * [bytes, filename] of a contract this user signed: the final copy once everyone signed, before that (or when the
     * request ended) the document they signed. $certificate: the separate Certificate of Completion.
     */
    public function authoritySigned(int $uid, int $signerId, bool $certificate = false): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!(new ContractSigningAuthority($this->db))->isAuthority($uid)) throw new RuntimeException('contracts.err_denied');
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE id = :id AND user_id = :u AND signed_at IS NOT NULL", [':id' => $signerId, ':u' => $uid]);
        $req = $s ? $this->request((int)$s['request_id']) : null;
        $done = $req && $req['status'] === 'completed';
        if (!$req || ($certificate && (!$done || empty($req['certificate_sha256'])))) throw new InvalidArgumentException('contracts.err_not_found');
        $which = $certificate ? 'certificate' : ($done && !empty($req['executed_sha256']) ? 'executed' : 'document');
        $pdf = $this->pdfFor($req, $which);
        $this->svc->logEvent((int)$req['contract_id'], self::authorityCtx($s, $uid), ['certificate' => 'sign_certificate_download', 'executed' => 'sign_executed_download', 'document' => 'sign_viewed'][$which],
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], $which . '_sha256' => (string)$req[$which . '_sha256'], 'in_app' => true]);
        return [$pdf, $this->fileName($req, ['certificate' => 'certificate of completion', 'executed' => 'executed', 'document' => 'signed-document'][$which])];
    }

    /** What the in-app signing view shows. */
    public function authorityView(int $uid, int $signerId): array
    {
        $s = $this->authoritySigner($uid, $signerId);
        $this->requireState($s, ['open']);
        return $this->view($s) + ['signer_id' => (int)$s['id'], 'name' => (string)$s['name'], 'title_given' => (string)$s['title'],
            'nda' => $this->ndaDetails((int)$s['contract_id'])];
    }

    /** Details the other side typed into a self-service NDA: our signer is the first of us to read them. */
    private function ndaDetails(int $contractId): ?array
    {
        if (!class_exists('NdaRequests')) require_once dirname(__DIR__) . '/NdaRequests.php';
        return NdaRequests::typedDetails($this->db, $contractId);
    }

    /** Sign with the stored signature. Returns 'signed' | 'completed'. */
    public function authoritySign(int $uid, int $signerId, string $password, string $otp, string $docSha, bool $intent, string $title, string $language, bool $ndaRead = false): string
    {
        $s = $this->authoritySigner($uid, $signerId);
        $sa = new ContractSigningAuthority($this->db);
        $sig = $sa->signature($uid);
        if (!$sig) throw new RuntimeException('contracts.err_sa_no_signature');
        if ($s['viewed_at'] === null) throw new RuntimeException('contract-sign.err_view_first');
        if (!$intent) throw new InvalidArgumentException('contract-sign.err_intent');
        if (!$ndaRead && $this->ndaDetails((int)$s['contract_id'])) throw new InvalidArgumentException('contracts.err_sa_nda');
        $this->stepUp($s, $uid, $password, $otp);
        if ($s['consent_at'] === null) {
            // The page shows the same consent text next to the sign button.
            $text = self::consentText();
            $this->db->update('contract_signers', ['consent_at' => self::now(), 'consent_sha256' => hash('sha256', $text),
                              'consent_lang' => mb_substr($language, 0, 10), 'consent_text' => $text], 'id = :id', [':id' => (int)$s['id']]);
        }
        $s = $this->authorityVerified($s);
        $title = trim($title) !== '' ? $title : (string)($sig['title'] ?? $s['title']);
        try {
            $kind = (string)$sig['kind'];
            $res = $this->sign($s, (string)$sig['typed_name'], $title, $docSha, true, $kind, $kind === 'typed' ? '' : $sa->signatureImage($uid));
        } finally {
            $this->authorityForget($s);
        }
        $this->svc->logEvent((int)$s['contract_id'], self::authorityCtx($s, $uid), 'signed_in_app',
                             ['request' => (int)$s['request_id'], 'signer' => (int)$s['id'], 'user' => $uid, 'signature_sha256' => (string)$sig['signature_sha256']]
                             + ($ndaRead ? ['nda_details_confirmed' => true] : []));
        Auth::recordEvent($uid, 'contract_signed_in_app', 'contracts', (int)$s['contract_id'], ['new' => ['signer' => (int)$s['id'], 'result' => $res]]);
        return $res;
    }

    /** Decline as the assigned authority (password again); the request ends and Legal is told. */
    public function authorityDecline(int $uid, int $signerId, string $password, string $otp, string $reason): void
    {
        $s = $this->authoritySigner($uid, $signerId);
        $this->stepUp($s, $uid, $password, $otp);
        $s = $this->authorityVerified($s);
        try {
            $this->decline($s, $reason);
        } finally {
            $this->authorityForget($s);
        }
        Auth::recordEvent($uid, 'contract_sign_declined_in_app', 'contracts', (int)$s['contract_id'], ['new' => ['signer' => (int)$s['id']]]);
    }
}
