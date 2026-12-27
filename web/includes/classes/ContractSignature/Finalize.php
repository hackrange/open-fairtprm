<?php
/**
 * E-signature completion: sealing, external signed copies, filing with the vendor, emails.
 * Part of ContractSignatureService (a trait so the class stays readable); uses its helpers and constants.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
trait ContractSignFinalize
{
    // ------------------------------------------------------------------
    // Completion
    // ------------------------------------------------------------------

    /** Legal retries sealing after a failure. */
    public function retryFinalize(array $c, int $contractId, int $requestId): bool
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $req = $this->request($requestId);
        if (!$req || (int)$req['contract_id'] !== $contractId) throw new InvalidArgumentException('contracts.err_sign_request');
        // Only the newest request, while the contract is still Ready for Signature, can execute it.
        $newest = (int)($this->db->fetchOne("SELECT MAX(id) AS m FROM contract_signature_requests WHERE contract_id = :c", [':c' => $contractId])['m'] ?? 0);
        $contract = $this->svc->get($contractId);
        if ($newest !== $requestId || !$contract || $contract['status'] !== 'ready_for_signature') throw new RuntimeException('contracts.err_sign_closed');
        return $this->finalize($requestId, $c);
    }

    /**
     * Everyone signed: append the certificate, seal, store, move the contract
     * to Executed and tell everyone. Returns false (and records why) when
     * sealing fails; the request stays open for a retry.
     */
    private function finalize(int $requestId, array $c): bool
    {
        // One sealing at a time per request: a concurrent last signature waits, then sees "completed".
        $lock = 'clm_sign_finalize_' . $requestId;
        $got = (int)($this->db->fetchOne("SELECT GET_LOCK(:k, 120) AS l", [':k' => $lock])['l'] ?? 0);
        if ($got !== 1) return false;
        try {
            return $this->finalizeLocked($requestId, $c);
        } finally {
            $this->db->fetchOne("SELECT RELEASE_LOCK(:k) AS l", [':k' => $lock]);
        }
    }

    private function finalizeLocked(int $requestId, array $c): bool
    {
        $req = $this->request($requestId);
        if (!$req || $req['status'] !== 'out') return $req && $req['status'] === 'completed';
        $signers = $this->signers($requestId);
        if (!$signers || array_filter($signers, fn($s) => $s['signed_at'] === null)) return false;
        $contractId = (int)$req['contract_id'];
        try {
            $seal = new ContractSeal($this->db);
            $doc = $this->pdfFor($req, 'document');
            $completedAt = self::now();
            // Each signature (and name, title, date...) in the document's own spots;
            // anyone with no signature spot gets a signature page after the document.
            [$stamps, $onPage] = $this->placements($req, $signers);
            $placedBy = [];
            $parts = [$doc];
            $sigPage = null;
            if ($stamps) {
                [$probe, $placed] = $seal->stamp($doc, array_column($stamps, 'stamp'));
                foreach ($placed as $i) if ($stamps[$i]['kind'] === 'signature') $placedBy[$stamps[$i]['signer']][] = $stamps[$i]['stamp']['page'] + 1;
            }
            $pageFor = array_values(array_filter($signers, fn($x) => empty($placedBy[(int)$x['id']])));
            if ($pageFor) $parts[] = $sigPage = $this->signaturePagePdf($req, $pageFor);
            $contract = $this->svc->get($contractId);
            $certMode = self::certificateMode($contract);
            $sealer = trim((string)getAppConfig('company_name', '')) ?: 'FairTPRM';
            $title = mb_substr((string)$contract['title'], 0, 120);
            $certPdf = null;
            $certSha = null;
            if ($certMode === 'attached') $parts[] = $this->certificatePdf($req, $signers, $completedAt, $seal->certFingerprint(), $placedBy);
            $joined = $seal->unite($parts);
            if ($stamps) [$joined] = $seal->stamp($joined, array_column($stamps, 'stamp'));
            // The exact bytes everyone signed travel inside the executed copy.
            $joined = $seal->attach($joined, $this->fileName($req, 'signed'), $doc,
                                    'The document as signed, SHA-256 ' . (string)$req['document_sha256']);
            $record = $this->signerRecord($req, $signers);
            // Each signer's consent notice and intent statement, word for word, in the language shown.
            if ($certMode === 'attached') $joined = $seal->attach($joined, $this->recordName($req), $record,
                                    'Consent notices and intent statements as shown to each signer', 'text/plain');
            $sealed = $seal->seal($joined, 'Executed: ' . $title, $sealer);
            $pdf = $sealed['pdf'];
            $sha = hash('sha256', $pdf);
            if ($certMode === 'separate') {
                // Its own sealed document, naming the executed agreement by its SHA-256;
                // the signed file and the signer record travel with the certificate.
                $cj = $seal->unite([$this->certificatePdf($req, $signers, $completedAt, $seal->certFingerprint(), $placedBy, $sha)]);
                $cj = $seal->attach($cj, $this->fileName($req, 'signed'), $doc, 'The document as signed, SHA-256 ' . (string)$req['document_sha256']);
                $cj = $seal->attach($cj, $this->recordName($req), $record, 'Consent notices and intent statements as shown to each signer', 'text/plain');
                $certPdf = $seal->seal($cj, 'Certificate of Completion: ' . $title, $sealer)['pdf'];
                $certSha = hash('sha256', $certPdf);
            }
        } catch (Throwable $e) {
            $why = str_starts_with($e->getMessage(), 'contracts.err_') ? $e->getMessage() : 'contracts.err_seal';
            if ($why === 'contracts.err_seal') error_log('Contract seal: ' . $e->getMessage());
            $this->db->update('contract_signature_requests', ['seal_error' => $why], 'id = :id', [':id' => $requestId]);
            $this->svc->logEvent($contractId, $c, 'sign_seal_failed', ['request' => $requestId, 'error' => $why]);
            $this->notifyLegal($req, null, 'seal_failed', '');
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $n = $this->db->query(
                "UPDATE contract_signature_requests SET status = 'completed', completed_at = :n, executed_pdf = :p, executed_sha256 = :s,
                        certificate_mode = :cm, certificate_pdf = :cp, certificate_sha256 = :cs,
                        seal_fingerprint = :f, tsa_time = :t, seal_error = NULL WHERE id = :id AND status = 'out'",
                [':n' => $completedAt, ':p' => $this->enc()->encryptRaw($pdf), ':s' => $sha, ':f' => (new ContractSeal($this->db))->certFingerprint(),
                 ':cm' => $certMode, ':cp' => $certPdf !== null ? $this->enc()->encryptRaw($certPdf) : null, ':cs' => $certSha,
                 ':t' => $sealed['tsa_time'], ':id' => $requestId]);
            if (method_exists($n, 'rowCount') && $n->rowCount() !== 1) { $this->db->rollback(); return false; }
            $contract = $this->svc->get($contractId);
            $this->db->update('contracts', ['status' => 'executed', 'status_changed_at' => $completedAt], 'id = :id', [':id' => $contractId]);
            $sys = ['uid' => 0, 'name' => 'system', 'ip' => ''];
            $this->svc->logEvent($contractId, $sys, 'sign_completed', [
                'request' => $requestId, 'document_sha256' => (string)$req['document_sha256'], 'executed_sha256' => $sha,
                'seal' => true, 'timestamp' => $sealed['tsa'], 'signers' => count($signers),
            ]);
            $this->svc->logEvent($contractId, $sys, 'status_changed', ['from' => (string)$contract['status'], 'to' => 'executed', 'by' => 'signature', 'request' => $requestId]);
            $this->execution()->record($contractId, 'native', 'verified', $requestId, (int)$req['version_id'], $sha, '', null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent(null, 'contract_executed', 'contracts', $contractId, ['new' => ['request' => $requestId, 'executed_sha256' => $sha]]);
        $this->notifyCompleted($requestId);
        // File the executed copy with the vendor. Never undoes the signing: a failure is logged
        // and legal can retry it from the contract page.
        try {
            $this->fileWithVendor(['uid' => 0, 'name' => 'system', 'ip' => ''], $contractId, $requestId);
        } catch (Throwable $e) {
            error_log('Contract executed copy not filed (request ' . $requestId . '): ' . $e->getMessage());
            $this->svc->logEvent($contractId, ['uid' => 0, 'name' => 'system', 'ip' => ''], 'executed_file_failed',
                                 ['request' => $requestId, 'error' => mb_substr($e->getMessage(), 0, 200)]);
        }
        return true;
    }

    /** Services whose executed copies always carry their own digital signature. */
    const DIGITAL_SERVICES = ['docusign', 'adobe_sign', 'dropbox_sign', 'pandadoc'];

    private function execution(): ContractExecutionService
    {
        if (!class_exists('ContractExecutionService')) require_once dirname(__DIR__) . '/ContractExecutionService.php';
        return new ContractExecutionService($this->db);
    }

    /** Services a contract can be recorded as signed through (key => shown name). */
    const EXTERNAL_SERVICES = ['docusign' => 'DocuSign', 'adobe_sign' => 'Adobe Acrobat Sign', 'dropbox_sign' => 'Dropbox Sign',
        'pandadoc' => 'PandaDoc', 'wet_ink' => 'wet_ink', 'other' => 'other'];

    /**
     * Record the contract as signed elsewhere (DocuSign, Adobe Sign, a signed
     * paper copy...): the executed PDF is uploaded and kept byte for byte,
     * never sealed or changed (that would break the other service's own
     * signature), with its SHA-256, the service, its reference, the date
     * signed and who signed. Open signature requests are voided, the
     * contract becomes Executed, and the copy is filed with the vendor.
     * Legal side only; any status but closed.
     *
     * $f: service, reference, signed_on (Y-m-d), signers, note. With $f['late'] the copy belongs to a contract that
     * is already Executed or Expired and has no signed copy on record (executed before evidence was kept, or marked
     * executed with a reason): the copy and its evidence are added, the status is left as it is.
     */
    public function recordExternal(array $c, int $contractId, string $path, string $origName, array $f): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        // The connector records a copy it downloaded itself: there is no person to check (see recordFromConnector).
        if (!$this->connectorCall && !self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $contract = $this->svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $late = !empty($f['late']) && !$this->connectorCall;
        if ($late) {
            if (!in_array($contract['status'], ['executed', 'expired'], true) || !$this->execution()->lacksCopy($contractId)) throw new RuntimeException('contracts.err_exec_late_state');
        } elseif (in_array($contract['status'], ContractService::CLOSED, true)) {
            throw new RuntimeException('contracts.err_ext_closed');
        }
        if (!$this->connectorCall && $this->connectorOpen($contractId)) throw new RuntimeException('contracts.err_ds_open');
        $service = (string)($f['service'] ?? '');
        if (!isset(self::EXTERNAL_SERVICES[$service])) throw new InvalidArgumentException('contracts.err_ext_service');
        $ref = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($f['reference'] ?? '')));
        $signers = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($f['signers'] ?? ''))));
        $note = trim((string)($f['note'] ?? ''));
        if (mb_strlen($ref) > 200 || mb_strlen($signers) > 1000 || mb_strlen($note) > 2000) throw new InvalidArgumentException('contracts.err_ext_long');
        if ($signers === '') throw new InvalidArgumentException('contracts.err_ext_signers');
        $on = (string)($f['signed_on'] ?? '');
        // Only the import of legacy contracts says that nobody knows the date; it stays unknown (null).
        $unknown = !empty($f['signed_unknown']) && $on === '';
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) ? DateTime::createFromFormat('!Y-m-d', $on) : false;
        if (!$unknown && (!$d || $d->format('Y-m-d') !== $on || $on < '2000-01-01' || $on > date('Y-m-d'))) throw new InvalidArgumentException('contracts.err_ext_date');
        $size = @filesize($path);
        if ($size === false || $size <= 0) throw new InvalidArgumentException('contracts.err_file');
        if ($size > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        $pdf = (string)file_get_contents($path);
        if (strncmp($pdf, '%PDF-', 5) !== 0 || (new finfo(FILEINFO_MIME_TYPE))->buffer($pdf) !== 'application/pdf') throw new InvalidArgumentException('contracts.err_ext_pdf');
        $sha = hash('sha256', $pdf);
        // Check the file's own digital signatures (DocuSign, Adobe Sign...). Services that
        // always sign digitally must pass, or legal records why they accept it anyway.
        require_once dirname(__DIR__) . '/ContractPdfSig.php';
        $chk = ContractPdfSig::inspect($pdf);
        $hasSig = $chk['signatures'] !== [];
        if ($ref === '' && $chk['envelope_id'] !== '') $ref = $chk['envelope_id'];
        $issues = [];
        if (in_array($service, self::DIGITAL_SERVICES, true) && !in_array($chk['verdict'], ['valid', 'valid_untrusted'], true)) $issues[] = 'verdict';
        if (in_array($chk['verdict'], ['invalid', 'modified'], true)) $issues[] = 'verdict';
        if ($service === 'docusign' && $chk['envelope_id'] !== '' && $ref !== ''
            && strtoupper(str_replace('-', '', $ref)) !== str_replace('-', '', $chk['envelope_id'])) $issues[] = 'envelope';
        $override = trim(preg_replace('/\s+/u', ' ', (string)($f['override'] ?? '')));
        if (mb_strlen($override) > 1000) throw new InvalidArgumentException('contracts.err_ext_long');
        if ($issues && $override === '') {
            // The caller shows what was found and asks for a reason to record it anyway.
            throw new ContractExternalCheck($chk, array_values(array_unique($issues)));
        }
        if (!$issues) $override = '';
        $vid = (int)($contract['signature_version_id'] ?: ($this->db->fetchOne(
            "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $contractId])['id'] ?? 0));
        if (!$vid) throw new RuntimeException('contracts.err_ext_no_version');
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $cur = $this->svc->get($contractId);
            if (!$late && in_array($cur['status'], ContractService::CLOSED, true)) throw new RuntimeException('contracts.err_ext_closed');
            if ($late && (!in_array($cur['status'], ['executed', 'expired'], true) || !$this->execution()->lacksCopy($contractId))) throw new RuntimeException('contracts.err_exec_late_state');
            $this->voidOpenFor($c, $contractId, 'signed elsewhere: ' . self::EXTERNAL_SERVICES[$service]);
            $enc = $this->enc()->encryptRaw($pdf);
            $rid = (int)$this->db->insert('contract_signature_requests', [
                'contract_id' => $contractId, 'version_id' => $vid, 'status' => 'completed', 'method' => 'external',
                'external_service' => $service, 'external_ref' => $ref, 'external_signed_on' => $unknown ? null : $on, 'external_signers' => $signers,
                'external_has_signature' => $hasSig ? 1 : 0, 'external_verdict' => $chk['verdict'],
                'external_check' => json_encode(['signatures' => $chk['signatures'], 'envelope_id' => $chk['envelope_id']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'external_override' => $override, 'signing_order' => 'parallel',
                'document_pdf' => $enc, 'document_sha256' => $sha, 'document_pages' => 0,
                'message' => $note !== '' ? $this->enc()->encrypt($note) : null,
                'created_by' => (int)$c['uid'] ?: null, 'created_at' => $now, 'expires_at' => $now, 'completed_at' => $now,
                'executed_pdf' => $enc, 'executed_sha256' => $sha,
            ]);
            if (!$late) $this->db->update('contracts', ['status' => 'executed', 'status_changed_at' => $now], 'id = :id', [':id' => $contractId]);
            $this->svc->logEvent($contractId, $c, 'sign_recorded_external', [
                'request' => $rid, 'service' => $service, 'reference' => $ref, 'signed_on' => $on, 'signers' => $signers,
                'executed_sha256' => $sha, 'digital_signature' => $hasSig, 'verdict' => $chk['verdict'],
                'signed_by' => array_values(array_filter(array_map(fn($x) => trim($x['subject'] . ($x['organization'] !== '' ? ', ' . $x['organization'] : ''), ', '), $chk['signatures']))),
                'override' => $override, 'file' => mb_substr(basename($origName), 0, 200),
            ] + ($late ? ['late' => true] : []));
            // Already signed elsewhere, so not blocked; whether the final review passed is kept for the audit trail.
            if (!class_exists('ContractReviewService')) require_once dirname(__DIR__) . '/ContractReviewService.php';
            $frSvc = new ContractReviewService($this->db);
            $fGate = $frSvc->finalPassed($contractId, $vid) ? 'passed' : (ContractReviewService::finalRequiredSetting() ? 'not_passed' : 'not_required');
            if (!$late) $this->svc->logEvent($contractId, $c, 'status_changed', ['from' => (string)$cur['status'], 'to' => 'executed', 'by' => 'external', 'request' => $rid,
                                                                     'final_review' => $fGate]);
            $this->execution()->record($contractId, 'external', ContractExecutionService::externalAssurance($service, (string)$chk['verdict'], $override),
                                       $rid, $vid, $sha, $override, (int)$c['uid'] ?: null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'] ?: null, $late ? 'contract_execution_recorded_late' : 'contract_executed', 'contracts', $contractId,
                          ['new' => ['request' => $rid, 'executed_sha256' => $sha, 'external_service' => $service]]);
        try {
            $this->fileWithVendor($c, $contractId, $rid);
        } catch (Throwable $e) {
            if ($e->getMessage() !== 'contracts.err_file_no_vendor') {
                error_log('Contract executed copy not filed (request ' . $rid . '): ' . $e->getMessage());
                $this->svc->logEvent($contractId, $c, 'executed_file_failed', ['request' => $rid, 'error' => mb_substr($e->getMessage(), 0, 200)]);
            }
        }
        return $rid;
    }

    /**
     * Check the certificates of a recorded copy again. The file never changes, but the authorities this server knows
     * do: a copy recorded as "issuer not in the list" can be traced after an update. Only that result is replaced, and
     * only by a full pass; the old and new results go to the event log. Returns whether the copy now passes.
     */
    public function recheckExternal(array $c, int $contractId, int $requestId): bool
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $this->db->beginTransaction();
        try {
            $r = $this->db->fetchOne("SELECT id, method, external_verdict, executed_pdf, executed_sha256 FROM contract_signature_requests
                                      WHERE id = :id AND contract_id = :c FOR UPDATE", [':id' => $requestId, ':c' => $contractId]);
            if (!$r || $r['method'] !== 'external' || $r['executed_pdf'] === null) throw new InvalidArgumentException('contracts.err_not_found');
            if ($r['external_verdict'] !== 'valid_untrusted') { $this->db->commit(); return $r['external_verdict'] === 'valid'; }
            $pdf = $this->enc()->decryptRaw($r['executed_pdf']);
            if (!hash_equals((string)$r['executed_sha256'], hash('sha256', $pdf))) throw new RuntimeException('contracts.err_integrity');
            require_once dirname(__DIR__) . '/ContractPdfSig.php';
            $chk = ContractPdfSig::inspect($pdf);
            $ok = $chk['verdict'] === 'valid';
            if ($ok) {
                $this->db->update('contract_signature_requests', ['external_verdict' => 'valid', 'external_check' => json_encode(
                    ['signatures' => $chk['signatures'], 'envelope_id' => $chk['envelope_id']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)], 'id = :id', [':id' => $requestId]);
                $this->svc->logEvent($contractId, $c, 'sign_rechecked', ['request' => $requestId, 'old' => 'valid_untrusted', 'new' => 'valid', 'executed_sha256' => (string)$r['executed_sha256']]);
            }
            $this->db->commit();
            return $ok;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /** The vendor document type an executed contract is filed as (the Documents tab's list). */
    const VENDOR_DOC_TYPES = ['msa' => 'Master Service Agreement', 'psa' => 'Professional Services Agreement', 'sow' => 'Statement of Work',
        'order_form' => 'Order Form', 'dpa' => 'DPA', 'nda' => 'NDA', 'baa' => 'Business Associate Agreement', 'amendment' => 'Amendment',
        'renewal' => 'Renewal', 'license' => 'License Agreement', 'other' => 'Other'];

    /**
     * File a completed request's executed copy (the sealed PDF with its
     * certificate) in the linked vendor's Documents tab, once. Returns the
     * vendor document id, or null when the contract has no vendor. Done by
     * the system at completion; legal can do it later ($c a person), e.g.
     * after linking the vendor or if filing failed. A copy already filed is
     * reused, never duplicated; if that document was deleted it is filed again.
     */
    public function fileWithVendor(array $c, int $contractId, int $requestId): ?int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $system = (int)($c['uid'] ?? 0) === 0 && ($c['name'] ?? '') === 'system';
        if (!$system && !$this->connectorCall && !self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $this->db->beginTransaction();
        try {
            $req = $this->db->fetchOne("SELECT * FROM contract_signature_requests WHERE id = :id FOR UPDATE", [':id' => $requestId]);
            if (!$req || (int)$req['contract_id'] !== $contractId) throw new InvalidArgumentException('contracts.err_not_found');
            if ($req['status'] !== 'completed' || $req['executed_pdf'] === null) throw new RuntimeException('contracts.err_sign_not_done');
            $contract = $this->svc->get((int)$req['contract_id']);
            // Expired counts too: a signed copy found after the contract ran out is still filed with the vendor.
            if (!$contract || !in_array($contract['status'], ['executed', 'expired'], true)) throw new RuntimeException('contracts.err_sign_not_done');
            // An imported contract that is not activated yet is filed with the vendor when it is activated.
            if (!empty($contract['inactive'])) { $this->db->commit(); return null; }
            // A restricted contract stays inside the contract module: the vendor's documents are open to whole roles,
            // the contract only to the people on its access list. Nothing is filed while it is restricted.
            if (!empty($contract['restricted'])) {
                if ($system || $this->connectorCall) { $this->db->commit(); return null; }
                throw new RuntimeException('contracts.err_file_restricted');
            }
            if ($req['vendor_document_id'] !== null) { $this->db->commit(); return (int)$req['vendor_document_id']; }
            $vid = (int)($contract['vendor_request_id'] ?? 0);
            if (!$vid || !$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :v", [':v' => $vid])) {
                if ($system) { $this->db->commit(); return null; }
                throw new RuntimeException('contracts.err_file_no_vendor');
            }
            $pdf = $this->pdfFor($req, 'executed');
            // uploaded_by must be a person: who did it, else the legal owner, else who sent it for signature.
            $by = 0;
            foreach ([(int)($c['uid'] ?? 0), (int)($contract['legal_owner_id'] ?? 0), (int)$req['created_by']] as $u) {
                if ($u > 0 && $this->db->fetchOne("SELECT id FROM users WHERE id = :u", [':u' => $u])) { $by = $u; break; }
            }
            if (!$by) throw new RuntimeException('contracts.err_file_no_user');
            // The date it was signed: as recorded for a copy signed elsewhere (null: unknown), else when the last person signed here.
            $signed = $req['method'] === 'external' ? ($req['external_signed_on'] === null ? null : new DateTime((string)$req['external_signed_on']))
                : (new DateTime((string)$req['completed_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
            $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
            $docId = $this->db->insert('vendor_documents', [
                'file_uuid' => vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)),
                'vendor_request_id' => $vid,
                'document_type' => 'contract',
                'contract_name' => mb_substr((string)$contract['title'], 0, 240) . ' (signed)',
                'contract_type' => self::VENDOR_DOC_TYPES[$contract['contract_type']] ?? 'Other',
                'contract_creation_date' => $signed?->format('Y-m-d'),
                'contract_expiration_date' => $contract['expiration_date'] ?: null,
                'is_active' => 1,
                'original_filename' => $this->fileName($req, 'executed'),
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdf),
                'encrypted_data' => $this->enc()->encryptRaw($pdf),
                'uploaded_by' => $by,
            ]);
            $this->db->query("UPDATE contract_signature_requests SET vendor_document_id = :d WHERE id = :id", [':d' => $docId, ':id' => $requestId]);
            ContractHoldService::protect($this->db, $contractId);
            $this->svc->logEvent((int)$contract['id'], $c, 'executed_filed', ['request' => $requestId, 'vendor_document' => (int)$docId,
                                 'vendor_request' => $vid, 'executed_sha256' => (string)$req['executed_sha256']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($by, 'document_upload', 'vendor_documents', (int)$docId,
                          ['new' => ['vendor_request_id' => $vid, 'source' => 'contract', 'contract_id' => (int)$contract['id'], 'request' => $requestId]]);
        return (int)$docId;
    }

    /**
     * Take a contract's signed copies back out of the vendor's documents: the contract has become restricted, and
     * a copy there would stay open to whole roles. The signed PDF itself stays with its signature request, so it
     * can be filed again when the restriction is lifted. Runs inside the caller's transaction. Returns the ids of
     * the removed documents.
     */
    public function withdrawFiledCopies(array $c, int $contractId): array
    {
        $ids = [];
        $rows = $this->db->fetchAll("SELECT id, vendor_document_id FROM contract_signature_requests
                                      WHERE contract_id = :c AND vendor_document_id IS NOT NULL FOR UPDATE", [':c' => $contractId]);
        foreach ($rows as $r) {
            $doc = (int)$r['vendor_document_id'];
            $this->db->query("UPDATE contract_signature_requests SET vendor_document_id = NULL WHERE id = :id", [':id' => (int)$r['id']]);
            $this->db->query("DELETE FROM vendor_contract_reminders WHERE vendor_document_id = :d", [':d' => $doc]);
            // Also on legal hold: the signed PDF stays with the contract, only the copy open to whole roles goes.
            $this->db->query("DELETE FROM contract_hold_items WHERE vendor_document_id = :d", [':d' => $doc]);
            $this->db->query("DELETE FROM vendor_documents WHERE id = :d", [':d' => $doc]);
            $ids[] = $doc;
        }
        if ($ids) $this->svc->logEvent($contractId, $c, 'executed_copy_withdrawn', ['vendor_documents' => $ids, 'why' => 'contract restricted']);
        return $ids;
    }


    // ------------------------------------------------------------------
    // Email
    // ------------------------------------------------------------------

    private function mail(string $key, array $plain, string $to): bool
    {
        try {
            $mail = new EmailService($this->db, new Encryption());
            $r = $mail->sendContractEmail($key, $plain, $to);
            return !empty($r['success']);
        } catch (Throwable $e) {
            error_log('Contract signature email (' . $key . '): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Composer's autoloader, for Dompdf. init.php does not load it, so the
     * signature page and certificate must not rely on something earlier in
     * the request (an email) having done so: the last signer's request had not.
     */
    private static function loadDompdf(): void
    {
        if (!class_exists(\Dompdf\Options::class)) require_once dirname(__DIR__, 3) . '/vendor/autoload.php';
    }

    /** Tell legal what a signer did. $what: signed | declined | locked | seal_failed. */
    private function notifyLegal(array $req, ?array $s, string $what, string $text): void
    {
        try {
            $contract = $this->svc->get((int)$req['contract_id']);
            if (!$contract) return;
            $plain = [
                'contract_title' => (string)$contract['title'],
                'who' => $s ? $s['name'] . ' (' . $s['email'] . ')' : '-',
                'activity' => [
                    'signed' => 'Signed',
                    'declined' => 'Declined to sign',
                    'locked' => 'Entered too many wrong codes: their link is locked',
                    'seal_failed' => 'Everyone signed, but sealing the executed copy failed. Open the contract to retry.',
                ][$what] ?? $what,
                'text' => $text,
                'contract_url' => baseUrl('legal-contract.php?id=' . (int)$contract['id'] . '#signatures'),
            ];
            $sent = 0;
            foreach ((new ContractPortalService($this->db, $this->svc))->legalRecipients($contract) as $to) {
                if ($this->mail('contract_sign_activity', $plain, $to)) $sent++;
            }
            $this->svc->logEvent((int)$contract['id'], $s ? self::signerCtx($s) : ['uid' => 0, 'name' => 'system'], 'sign_legal_notified',
                                 ['request' => (int)$req['id'], 'what' => $what, 'sent' => $sent]);
        } catch (Throwable $e) {
            error_log('Contract signature notify: ' . $e->getMessage());
        }
    }

    /** How an email greets one of our users: their name, or the address when the account has none. */
    private function nameOf(string $email): string
    {
        $u = $this->db->fetchOne("SELECT full_name FROM users WHERE email = :e AND is_active = 1 ORDER BY id LIMIT 1", [':e' => $email]);
        return trim((string)($u['full_name'] ?? '')) ?: $email;
    }

    /** Everyone hears the contract is executed: signers get their link back, legal the contract page. */
    private function notifyCompleted(int $requestId): void
    {
        try {
            $req = $this->request($requestId);
            $contract = $this->svc->get((int)$req['contract_id']);
            foreach ($this->signers($requestId) as $s) {
                // A second link for the download; the signing link (and the signer's
                // session on it) keeps working, so whoever signed last lands on "done".
                $token = bin2hex(random_bytes(32));
                $this->db->update('contract_signers', ['download_token_hash' => self::hashToken($token)], 'id = :id', [':id' => (int)$s['id']]);
                $this->mail('contract_sign_completed', [
                    'recipient_name' => (string)$s['name'], 'contract_title' => (string)$contract['title'],
                    'download_url' => self::signUrl($token), 'executed_sha256' => (string)$req['executed_sha256'],
                ], (string)$s['email']);
            }
            foreach ((new ContractPortalService($this->db, $this->svc))->legalRecipients($contract) as $to) {
                $this->mail('contract_sign_completed', [
                    'recipient_name' => $this->nameOf($to), 'contract_title' => (string)$contract['title'],
                    'download_url' => baseUrl('legal-contract.php?id=' . (int)$contract['id'] . '#signatures'),
                    'executed_sha256' => (string)$req['executed_sha256'],
                ], $to);
            }
            $this->svc->logEvent((int)$contract['id'], ['uid' => 0, 'name' => 'system'], 'sign_completed_notified', ['request' => $requestId]);
        } catch (Throwable $e) {
            error_log('Contract signature completed notify: ' . $e->getMessage());
        }
    }
}
