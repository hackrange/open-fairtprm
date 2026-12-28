<?php
/**
 * Signer side of e-signature: link, one-time code, consent, view, sign, decline.
 * Part of ContractSignatureService (a trait so the class stays readable); uses its helpers and constants.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSignerFlow
{
    // ------------------------------------------------------------------
    // Signer side (no login): everything below takes a signer row from
    // findByToken(), never an id from the request.
    // ------------------------------------------------------------------

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        // The signing link, or the download link from the completion email.
        $h = self::hashToken($token);
        $s = $this->db->fetchOne("SELECT * FROM contract_signers WHERE (token_hash = :h OR download_token_hash = :h2) AND invited_at IS NOT NULL",
                                 [':h' => $h, ':h2' => $h]);
        // A signing authority signs in the app, never through a signing link (their download link still works).
        if ($s && !empty($s['user_id']) && hash_equals((string)$s['token_hash'], $h)) return null;
        return $s ?: null;
    }

    /**
     * open | signed (waiting for others) | completed | declined | voided |
     * expired | locked | invalid
     */
    public function state(array $s, ?array $req = null): string
    {
        if (!ContractService::enabled()) return 'invalid';
        $req ??= $this->request((int)$s['request_id']);
        if (!$req || !$this->svc->get((int)$req['contract_id'])) return 'invalid';
        $rs = $this->requestState($req);
        if ($rs === 'completed') {
            return self::ts((string)$req['completed_at']) > time() - self::AFTER_DAYS * 86400 ? 'completed' : 'expired';
        }
        if ($rs !== 'out') return $rs;
        if ($s['locked_at'] !== null) return 'locked';
        if ($s['declined_at'] !== null) return 'declined';
        if ($s['signed_at'] !== null) return 'signed';
        return 'open';
    }

    /** States in which the code step is offered (and the session may be verified). */
    public static function usable(string $state): bool
    {
        return in_array($state, ['open', 'signed', 'completed'], true);
    }

    /** The actor recorded for signer actions (never has a user id). */
    public static function signerCtx(array $s): array
    {
        $ip = '';
        try { $ip = (string)Security::getInstance()->getClientIP(); } catch (Throwable $e) {}
        return ['uid' => 0, 'name' => mb_substr($s['name'] . ' <' . $s['email'] . '> (signer)', 0, 255), 'admin' => false, 'cyber' => false,
                'legal' => false, 'procurement' => false, 'ip' => $ip, 'signer_id' => (int)$s['id']];
    }

    private function requireState(array $s, array $ok): array
    {
        $req = $this->request((int)$s['request_id']);
        if (!$req || !in_array($this->state($s, $req), $ok, true)) throw new RuntimeException('contract-sign.err_closed');
        return $req;
    }

    public function markOpened(array $s): void
    {
        $now = self::now();
        $this->db->query(
            "UPDATE contract_signers SET open_count = open_count + 1, last_opened_at = :n, first_opened_at = COALESCE(first_opened_at, :n2) WHERE id = :id",
            [':n' => $now, ':n2' => $now, ':id' => (int)$s['id']]);
    }

    public function isVerified(array $s): bool
    {
        if ($s['verified_at'] === null) return false;
        $v = $_SESSION[self::SESSION_KEY][(int)$s['id']] ?? null;
        return is_array($v) && hash_equals((string)($v['h'] ?? ''), (string)$s['token_hash']) && (int)($v['t'] ?? 0) > time() - self::VERIFIED_TTL;
    }

    /** Email a one-time code. Returns 'sent' | 'wait' | 'limit' | 'failed'. */
    public function sendCode(array $s): string
    {
        $req = $this->requireState($s, ['open', 'signed', 'completed']);
        $contract = $this->svc->get((int)$req['contract_id']);
        $claim = $this->otpClaimSend('contract_signers', (int)$s['id']);
        if ($claim !== 'ok') return $claim;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->otpStore('contract_signers', (int)$s['id'], self::otpHash($s, $code));
        $ok = $this->mail('contract_sign_code', [
            'recipient_name' => (string)$s['name'],
            'contract_title' => (string)$contract['title'],
            'company_name' => (string)getAppConfig('company_name', ''),
            'code' => $code,
            'minutes' => (string)intdiv(self::OTP_TTL, 60),
        ], (string)$s['email']);
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), $ok ? 'sign_code_sent' : 'sign_code_failed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id']]);
        return $ok ? 'sent' : 'failed';
    }

    private static function otpHash(array $s, string $code): string
    {
        return hash('sha256', $s['id'] . ':' . $s['token_hash'] . ':' . $code);
    }

    /** Check a code. Returns 'ok' | 'wrong' | 'expired' | 'locked'. Attempts are counted atomically (ContractOtp). */
    public function verifyCode(array $s, string $code): string
    {
        $req = $this->requireState($s, ['open', 'signed', 'completed']);
        $code = preg_replace('/\s+/', '', $code);
        [$res, $failed] = $this->otpCheck('contract_signers', (int)$s['id'], 'locked_at IS NULL', fn($c) => self::otpHash($s, $c), $code);
        $ctx = self::signerCtx($s);
        if ($res === 'ok') {
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                try { Session::getInstance()->regenerateId(); } catch (Throwable $e) { @session_regenerate_id(true); }
            }
            $_SESSION[self::SESSION_KEY][(int)$s['id']] = ['h' => (string)$s['token_hash'], 't' => time()];
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_verified', ['request' => (int)$req['id'], 'signer' => (int)$s['id']]);
            return 'ok';
        }
        if ($res !== 'wrong') return $res;
        if ($failed >= self::LOCK_AFTER) {
            $st = $this->db->query("UPDATE contract_signers SET locked_at = :n, otp_hash = NULL WHERE id = :id AND locked_at IS NULL",
                                   [':n' => self::now(), ':id' => (int)$s['id']]);
            if ($st->rowCount() === 1) {
                $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_locked', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
                $this->notifyLegal($req, $s, 'locked', '');
            }
            return 'locked';
        }
        $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_code_wrong', ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'failed' => $failed]);
        return 'wrong';
    }

    /** Record consent to electronic records and signatures. */
    public function consent(array $s, string $language): void
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] !== null) return;
        $text = self::consentText();
        $sha = hash('sha256', $text);
        // The exact text and its language are kept: the hash alone cannot be matched to wording after an edit.
        $this->db->update('contract_signers', ['consent_at' => self::now(), 'consent_sha256' => $sha, 'consent_lang' => mb_substr($language, 0, 10),
                                               'consent_text' => $text], 'id = :id', [':id' => (int)$s['id']]);
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_consent',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'consent_sha256' => $sha, 'language' => mb_substr($language, 0, 10)]);
    }

    /** What the signing page shows once the signer is verified. */
    public function view(array $s): array
    {
        $req = $this->request((int)$s['request_id']);
        $contract = $this->svc->get((int)$req['contract_id']);
        $v = $this->svc->version((int)$req['contract_id'], (int)$req['version_id']);
        $msg = $req['message'] !== null && $req['message'] !== '' ? $this->enc()->decrypt((string)$req['message']) : '';
        $from = $this->db->fetchOne("SELECT full_name FROM users WHERE id = :u", [':u' => (int)$req['created_by']]);
        $others = [];
        foreach ($this->signers((int)$req['id']) as $o) {
            $others[] = ['name' => (string)$o['name'], 'company' => (string)$o['company'], 'me' => (int)$o['id'] === (int)$s['id'],
                         'signed' => $o['signed_at'] !== null];
        }
        return [
            'title' => (string)$contract['title'],
            'type' => (string)$contract['contract_type'],
            'version_no' => (int)$v['version_no'],
            'pages' => (int)$req['document_pages'],
            'sha256' => (string)$req['document_sha256'],
            'executed_sha256' => (string)($req['executed_sha256'] ?? ''),
            'has_certificate' => !empty($req['certificate_pdf']),
            'message' => is_string($msg) ? $msg : '',
            'from' => (string)($from['full_name'] ?? ''),
            'expires_at' => (string)$req['expires_at'],
            'signers' => $others,
            'consented' => $s['consent_at'] !== null,
            'viewed' => $s['viewed_at'] !== null,
            // Where this signer's signature goes: pages in the document, or [] = a signature page.
            'placement' => $this->placementsSummary($req)[(int)$s['id']] ?? [],
        ];
    }

    /** [bytes, filename] of the document to sign (verified, consented). Records the first view. */
    public function document(array $s): array
    {
        $req = $this->requireState($s, ['open', 'signed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] === null) throw new RuntimeException('contract-sign.err_consent');
        $pdf = $this->pdfFor($req, 'document');
        if ($s['viewed_at'] === null) {
            $this->db->query("UPDATE contract_signers SET viewed_at = :n WHERE id = :id AND viewed_at IS NULL", [':n' => self::now(), ':id' => (int)$s['id']]);
        }
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_viewed',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'document_sha256' => (string)$req['document_sha256']]);
        return [$pdf, $this->fileName($req, 'to-sign')];
    }

    /** [bytes, filename] of the executed copy (verified, completed). */
    public function executed(array $s): array
    {
        $req = $this->requireState($s, ['completed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $pdf = $this->pdfFor($req, 'executed');
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_executed_download',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'executed_sha256' => (string)$req['executed_sha256']]);
        return [$pdf, $this->fileName($req, 'executed')];
    }

    /** [bytes, filename] of the separate Certificate of Completion (verified, completed). */
    public function certificate(array $s): array
    {
        $req = $this->requireState($s, ['completed']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $pdf = $this->pdfFor($req, 'certificate');
        $this->svc->logEvent((int)$req['contract_id'], self::signerCtx($s), 'sign_certificate_download',
                             ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'certificate_sha256' => (string)$req['certificate_sha256']]);
        return [$pdf, $this->fileName($req, 'certificate of completion')];
    }

    const CERT_MODES = ['attached', 'separate'];

    /** The Certificate of Completion for a contract: its own choice, else the setting, else attached. */
    public static function certificateMode(array $contract): string
    {
        $m = (string)($contract['certificate_mode'] ?? '');
        if (in_array($m, self::CERT_MODES, true)) return $m;
        $d = (string)getAppConfig('clm_certificate_mode', 'attached');
        return in_array($d, self::CERT_MODES, true) ? $d : 'attached';
    }

    /** Legal: this contract's certificate choice ('' = use the setting). Applies when signing completes. */
    public function setCertificateMode(array $c, int $contractId, string $mode): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        if ($mode !== '' && !in_array($mode, self::CERT_MODES, true)) throw new InvalidArgumentException('contracts.err_cert_mode');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (in_array($contract['status'], ['executed', 'expired', 'terminated'], true)) throw new RuntimeException('contracts.err_cert_mode_closed');
        $old = (string)($contract['certificate_mode'] ?? '');
        if ($old === $mode) return;
        $this->db->update('contracts', ['certificate_mode' => $mode === '' ? null : $mode], 'id = :id', [':id' => $contractId]);
        $this->svc->logEvent($contractId, $c, 'cert_mode_changed', ['from' => $old ?: 'default', 'to' => $mode ?: 'default']);
    }

    public function fileName(array $req, string $suffix): string
    {
        $contract = $this->svc->get((int)$req['contract_id']);
        $base = preg_replace('/[^\p{L}\p{N} ._-]+/u', '', (string)($contract['title'] ?? 'contract')) ?: 'contract';
        return mb_substr(trim($base), 0, 80) . ' - ' . $suffix . '.pdf';
    }

    /**
     * Sign. $docSha is the document hash the page showed and the signer
     * confirmed; it must be the request's. Returns 'signed' or 'completed'.
     */
    public function sign(array $s, string $typedName, string $title, string $docSha, bool $intent, string $sigKind = 'typed', string $sigBytes = ''): string
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        if ($s['consent_at'] === null) throw new RuntimeException('contract-sign.err_consent');
        if ($s['viewed_at'] === null) throw new RuntimeException('contract-sign.err_view_first');
        if (!$intent) throw new InvalidArgumentException('contract-sign.err_intent');
        $typedName = self::oneLine($typedName, 200);
        if (mb_strlen($typedName) < 2) throw new InvalidArgumentException('contract-sign.err_name');
        if (!preg_match('/^[a-f0-9]{64}$/', $docSha) || !hash_equals((string)$req['document_sha256'], $docSha)) {
            throw new RuntimeException('contract-sign.err_changed');
        }
        // In order: the signer must be among those whose turn it is.
        if (!in_array((int)$s['id'], array_map(fn($x) => (int)$x['id'], $this->dueSignersAll($req)), true)) {
            throw new RuntimeException('contract-sign.err_closed');
        }
        $title = self::oneLine($title, 200);
        // The signature placed in the document: the typed name in a handwriting
        // font, or a drawn / uploaded signature (re-drawn; only the ink is kept).
        require_once dirname(__DIR__) . '/ContractSignSpots.php';
        if (!in_array($sigKind, ['typed', 'drawn', 'uploaded'], true)) throw new InvalidArgumentException('contract-sign.err_sig_image');
        $sigPng = $sigKind === 'typed' ? ContractSignSpots::typedPng($typedName) : ContractSignSpots::cleanImage($sigBytes);
        $sigSha = hash('sha256', $sigPng);
        $ctx = self::signerCtx($s);
        $contractRow = $this->svc->get((int)$req['contract_id']);
        // The statement the signer ticked, as the page showed it.
        $intentText = t('contract-sign.intent', (string)($contractRow['title'] ?? ''), substr($docSha, 0, 12));
        $ua = mb_substr(self::oneLine((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255), 0, 255);
        $this->db->beginFresh('contracts', (int)$req['contract_id']);
        try {
            $this->db->fetchOne("SELECT id FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => (int)$req['id']]);
            $fresh = $this->request((int)$req['id']);
            if ($this->requestState($fresh) !== 'out') throw new RuntimeException('contract-sign.err_closed');
            // An NDA whose template Legal withdrew a moment ago is not signed any more.
            if (!class_exists('NdaRequests')) require_once dirname(__DIR__) . '/NdaRequests.php';
            if (NdaRequests::standingIssue($this->db, $contractRow) !== '') throw new RuntimeException('contract-sign.err_closed');
            $n = $this->db->query(
                "UPDATE contract_signers SET signed_at = :n, signed_name = :nm, signed_title = :t, sign_ip = :ip, sign_user_agent = :ua,
                        sign_doc_sha256 = :sha, intent_text = :it, signature_kind = :sk, signature_png = :sp, signature_sha256 = :ss
                  WHERE id = :id AND signed_at IS NULL AND declined_at IS NULL AND locked_at IS NULL",
                [':n' => self::now(), ':nm' => $typedName, ':t' => $title, ':ip' => mb_substr($ctx['ip'], 0, 45), ':ua' => $ua,
                 ':sha' => $docSha, ':it' => $intentText, ':sk' => $sigKind, ':sp' => $this->enc()->encryptRaw($sigPng), ':ss' => $sigSha, ':id' => (int)$s['id']]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) throw new RuntimeException('contract-sign.err_closed');
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'signed', [
                'request' => (int)$req['id'], 'signer' => (int)$s['id'], 'email' => (string)$s['email'], 'typed_name' => $typedName,
                'document_sha256' => $docSha, 'consent_sha256' => (string)$s['consent_sha256'], 'user_agent' => $ua,
                'signature_kind' => $sigKind, 'signature_sha256' => $sigSha,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($req, $s, 'signed', '');
        $left = array_filter($this->signers((int)$req['id']), fn($x) => $x['signed_at'] === null);
        if (!$left) {
            return $this->finalize((int)$req['id'], $ctx) ? 'completed' : 'signed';
        }
        $this->inviteDue((int)$req['id'], $ctx);
        return 'signed';
    }

    /** Decline: the request ends; legal is told. */
    public function decline(array $s, string $reason): void
    {
        $req = $this->requireState($s, ['open']);
        if (!$this->isVerified($s)) throw new RuntimeException('contract-sign.err_verify');
        $reason = self::clean($reason, self::REASON_MAX);
        if ($reason === '') throw new InvalidArgumentException('contract-sign.err_reason');
        $ctx = self::signerCtx($s);
        $this->db->beginFresh('contracts', (int)$req['contract_id']);
        try {
            $this->db->fetchOne("SELECT id FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => (int)$req['id']]);
            $n = $this->db->query("UPDATE contract_signers SET declined_at = :n, decline_reason = :r WHERE id = :id AND signed_at IS NULL AND declined_at IS NULL",
                                  [':n' => self::now(), ':r' => $this->enc()->encrypt($reason), ':id' => (int)$s['id']]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) throw new RuntimeException('contract-sign.err_closed');
            $this->db->query("UPDATE contract_signature_requests SET status = 'declined' WHERE id = :id AND status = 'out'", [':id' => (int)$req['id']]);
            $this->svc->logEvent((int)$req['contract_id'], $ctx, 'sign_declined',
                                 ['request' => (int)$req['id'], 'signer' => (int)$s['id'], 'reason_sha256' => hash('sha256', $reason)]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->notifyLegal($req, $s, 'declined', $reason);
    }

    /** Decline reasons of a request (legal side). */
    public function declineReasons(int $requestId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT id, decline_reason FROM contract_signers WHERE request_id = :r AND decline_reason IS NOT NULL", [':r' => $requestId]) as $r) {
            $d = $this->enc()->decrypt((string)$r['decline_reason']);
            $out[(int)$r['id']] = is_string($d) ? $d : '';
        }
        return $out;
    }
}
