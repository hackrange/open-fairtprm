<?php
/**
 * CLM DocuSign connector: send the locked version for signature through DocuSign and bring the signed copy back.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * - Sending uses the same checks, the same locked version and the same PDF bytes as the built-in e-signature.
 * - No envelope is sent twice. A transaction id is stored before DocuSign is called; when the answer is lost, the
 *   envelope is looked up by that id first and only posted again (with the same id) when DocuSign has none.
 * - DocuSign is the source of truth for status. A Connect message, once its HMAC is verified, only makes the
 *   connector read the envelope from the API; nothing in the message itself is believed. A scheduled job reads
 *   every open envelope as well, never more often than once in 15 minutes for one envelope.
 * - On completion the combined PDF (documents and certificate of completion) is downloaded and recorded through
 *   the "signed elsewhere" path: kept byte for byte, checked, filed, the contract becomes Executed.
 * - Declined and voided envelopes close the row and leave the contract Ready for signature.
 */
class ContractDocuSignService
{
    const OPEN = ['creating', 'sent', 'delivered'];
    const POLL_SECONDS = 900;
    /** The "Read the status now" button. */
    const CHECK_SECONDS = 60;
    public string $checkWait = '';
    const MAX_ATTEMPTS = 5;
    /** DocuSign remembers a transaction id for seven days; a send older than this is never retried. */
    const RETRY_SECONDS = 6 * 86400;
    const MIN_DAYS = 1;
    const MAX_DAYS = 120;
    const WEBHOOK_MAX_BYTES = 1048576;

    private Database $db;
    private ContractService $svc;
    private ?DocuSignClient $client;

    public function __construct(?Database $db = null, ?ContractService $svc = null, ?DocuSignClient $client = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
        $this->client = $client;
    }

    public static function ready(): bool
    {
        return ContractService::enabled() && DocuSignClient::ready();
    }

    private function ds(): DocuSignClient
    {
        return $this->client ??= new DocuSignClient($this->db);
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private static function sys(): array
    {
        return ['uid' => 0, 'name' => 'DocuSign connector', 'ip' => ''];
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    private function enc(): Encryption
    {
        return new Encryption();
    }

    // ------------------------------------------------------------------ reading

    private function hydrate(array $r): array
    {
        $s = $r['signers'] ? json_decode((string)$this->enc()->decrypt((string)$r['signers']), true) : [];
        $r['signers'] = is_array($s) ? $s : [];
        unset($r['request_body']);
        return $r;
    }

    /** Envelopes of a contract, newest first. */
    public function forContract(int $contractId): array
    {
        return array_map(fn($r) => $this->hydrate($r), $this->db->fetchAll(
            "SELECT e.*, u.full_name AS created_by_name FROM contract_docusign_envelopes e LEFT JOIN users u ON u.id = e.created_by
              WHERE e.contract_id = :c ORDER BY e.id DESC LIMIT 20", [':c' => $contractId]));
    }

    private function row(int $id, ?int $contractId = null): array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_docusign_envelopes WHERE id = :id", [':id' => $id]);
        if (!$r || ($contractId !== null && (int)$r['contract_id'] !== $contractId)) throw new InvalidArgumentException('contracts.ds_err_not_found');
        return $r;
    }

    // ------------------------------------------------------------------ sending

    /** Fixed-position tabs for one signer from the document's signature spots (points from the top left, as DocuSign). */
    private static function tabs(array $spots, int $position, array $sizes, int $pages): array
    {
        $map = ['signature' => 'signHereTabs', 'initials' => 'initialHereTabs', 'date' => 'dateSignedTabs', 'name' => 'fullNameTabs',
                'title' => 'titleTabs', 'company' => 'companyTabs', 'email' => 'emailAddressTabs'];
        $tabs = [];
        // Our spots count pages from 0, DocuSign from 1.
        foreach ($spots as $s) {
            if (!isset($map[$s['kind']])) continue;
            // DocuSign puts the top left corner of a signature (72 by 37 points) at the position. Drawn boxes: filled,
            // standing on the foot of the box. A tag in the text: the signature stands on its line.
            if (!empty($s['placed']) && in_array($s['kind'], ['signature', 'initials'], true)) {
                $scale = max(0.5, min(2.0, ($s['y2'] - $s['y1']) / 37, ($s['x2'] - $s['x1']) / 72));
                $tabs[$map[$s['kind']]][] = ['documentId' => '1', 'pageNumber' => (string)((int)$s['page'] + 1), 'scaleValue' => (string)round($scale, 2),
                                             'xPosition' => (string)max(0, (int)round((float)$s['x1'])), 'yPosition' => (string)max(0, (int)round($s['y2'] - 37 * $scale))];
                continue;
            }
            $lift = in_array($s['kind'], ['signature', 'initials'], true) ? 22 : 2;
            $tabs[$map[$s['kind']]][] = ['documentId' => '1', 'pageNumber' => (string)((int)$s['page'] + 1),
                                         'xPosition' => (string)max(0, (int)round((float)$s['x1'])), 'yPosition' => (string)max(0, (int)round((float)$s['y1']) - $lift)];
        }
        if (empty($tabs['signHereTabs'])) {
            // No spot for this signer: DocuSign needs one place to sign, so it goes at the foot of the last page.
            $h = (float)($sizes[$pages - 1][1] ?? $sizes[$pages][1] ?? 792);
            $i = $position - 1;
            $tabs['signHereTabs'][] = ['documentId' => '1', 'pageNumber' => (string)$pages, 'xPosition' => (string)(72 + ($i % 2) * 260),
                                       'yPosition' => (string)max(0, (int)$h - 120 - 60 * intdiv($i, 2))];
        }
        return $tabs;
    }

    /**
     * Send the locked version through DocuSign. $signers as for the built-in e-signature. Returns the row id.
     * The row and its transaction id exist before DocuSign is called.
     */
    public function send(array $c, int $contractId, array $signers, bool $sequential, int $days, string $message, array $spotChoice = [], bool $confirmed = false): int
    {
        if (!self::ready()) throw new RuntimeException('contracts.ds_err_off');
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) throw new InvalidArgumentException('contracts.err_sign_days');
        $sig = new ContractSignatureService($this->db, $this->svc);
        $pk = $sig->signingPackage($c, $contractId, $signers, $spotChoice, $confirmed);
        foreach ($pk['signers'] as $s) {
            if (mb_strlen($s['name']) > 100 || strlen($s['email']) > 100) throw new InvalidArgumentException('contracts.ds_err_signer_long');
        }
        // DocuSign refuses a PDF that already carries a digital signature.
        if (strpos($pk['pdf'], '/ByteRange') !== false) throw new RuntimeException('contracts.ds_err_signed_pdf');
        $k = $pk['contract'];
        $subject = mb_substr('Please sign: ' . preg_replace('/\s+/u', ' ', (string)$k['title']), 0, 100);
        $message = mb_substr(trim($message), 0, 2000);
        $recipients = [];
        $shown = [];
        foreach ($pk['signers'] as $i => $s) {
            $n = $i + 1;
            $recipients[] = ['email' => $s['email'], 'name' => $s['name'], 'recipientId' => (string)$n, 'routingOrder' => (string)($sequential ? $n : 1),
                             'tabs' => self::tabs($pk['fields'][$n] ?? [], $n, $pk['sizes'], $pk['pages'])];
            $shown[] = ['name' => $s['name'], 'email' => $s['email'], 'party' => $s['party'], 'order' => $sequential ? $n : 1, 'status' => 'created'];
        }
        $cfg = DocuSignClient::config();
        $tx = self::uuid();
        $body = ['emailSubject' => $subject, 'status' => 'sent', 'transactionId' => $tx,
                 'allowReassign' => 'false', 'allowMarkup' => 'false', 'enableWetSign' => 'false',
                 'recipients' => ['signers' => $recipients],
                 'customFields' => ['textCustomFields' => [['name' => 'clm_contract_id', 'value' => (string)$contractId, 'show' => 'false', 'required' => 'false'],
                                                           ['name' => 'clm_correlation_id', 'value' => $tx, 'show' => 'false', 'required' => 'false']]],
                 'notification' => ['useAccountDefaults' => 'false', 'reminders' => ['reminderEnabled' => 'true', 'reminderDelay' => '3', 'reminderFrequency' => '3'],
                                    'expirations' => ['expireEnabled' => 'true', 'expireAfter' => (string)$days, 'expireWarn' => (string)min(5, max(0, $days - 1))]]];
        if ($message !== '') $body['emailBlurb'] = $message;
        $hook = self::webhookUrl($cfg);
        if ($hook !== '') {
            $body['eventNotification'] = ['url' => $hook, 'requireAcknowledgment' => 'true', 'loggingEnabled' => 'true', 'deliveryMode' => 'SIM', 'includeHMAC' => 'true',
                'events' => ['envelope-sent', 'envelope-delivered', 'envelope-completed', 'envelope-declined', 'envelope-voided', 'recipient-completed', 'recipient-declined'],
                'eventData' => ['version' => 'restv2.1']];
        }
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            if ($sig->connectorOpen($contractId) || $sig->openRequest($contractId)) throw new RuntimeException('contracts.err_ds_open');
            $id = (int)$this->db->insert('contract_docusign_envelopes', [
                'contract_id' => $contractId, 'version_id' => (int)$pk['version']['id'], 'document_sha256' => $pk['sha256'], 'transaction_id' => $tx, 'status' => 'creating',
                'environment' => $cfg['env'], 'account_id' => $cfg['account_id'], 'subject' => $subject, 'sequential' => $sequential ? 1 : 0, 'expire_days' => $days,
                'signers' => $this->enc()->encrypt(json_encode($shown, JSON_UNESCAPED_UNICODE)), 'request_body' => $this->enc()->encrypt(json_encode($body, JSON_UNESCAPED_UNICODE)),
                'created_by' => (int)$c['uid'] ?: null, 'created_at' => self::now()]);
            $this->svc->logEvent($contractId, $c, 'docusign_requested', ['row' => $id, 'version' => (int)$pk['version']['version_no'], 'sha256' => $pk['sha256'],
                                 'signers' => count($shown), 'order' => $sequential ? 'sequential' : 'parallel', 'transaction' => $tx]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_docusign_send', 'contracts', $contractId, ['new' => ['row' => $id, 'signers' => count($shown)]]);
        $this->post($id, $pk['pdf'], (string)$k['title']);
        return $id;
    }

    private static function webhookUrl(array $cfg): string
    {
        if ($cfg['webhook'] !== '1' || $cfg['hmac_key'] === '') return '';
        $u = baseUrl('api/docusign-connect.php');
        return str_starts_with($u, 'https://') ? $u : '';
    }

    /** The one place DocuSign is asked to create an envelope. Leaves the row 'creating' when the outcome is unknown. */
    private function post(int $id, string $pdf, string $title): void
    {
        $r = $this->row($id);
        $body = json_decode((string)$this->enc()->decrypt((string)$r['request_body']), true);
        if (!is_array($body) || hash('sha256', $pdf) !== $r['document_sha256']) throw new RuntimeException('contracts.ds_err_request');
        $name = trim(preg_replace('/[^\p{L}\p{N} ._-]+/u', ' ', $title)) ?: 'Contract';
        $body['documents'] = [['documentBase64' => base64_encode($pdf), 'name' => mb_substr($name, 0, 90) . '.pdf', 'fileExtension' => 'pdf', 'documentId' => '1']];
        $this->db->query("UPDATE contract_docusign_envelopes SET attempts = attempts + 1 WHERE id = :id", [':id' => $id]);
        try {
            $env = $this->ds()->createEnvelope($body);
        } catch (DocuSignException $e) {
            // Nothing reached DocuSign, or it said no: final. A lost answer or a server error: unknown, looked up later.
            $unknown = $e->status === 0 || $e->status >= 500 || $e->status === 429;
            $this->db->update('contract_docusign_envelopes', ['error' => mb_substr($e->getMessage() . ' ' . $e->detail, 0, 200)] + ($unknown ? [] : ['status' => 'failed', 'request_body' => null]),
                              'id = :id', [':id' => $id]);
            if (!$unknown) $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'docusign_failed', ['row' => $id, 'error' => $e->detail]);
            throw $e;
        }
        $this->adopt($id, $env);
    }

    /** The envelope exists: remember its id. Only a row still 'creating' is changed. */
    private function adopt(int $id, string $envelopeId): void
    {
        $r = $this->row($id);
        $n = $this->db->query("UPDATE contract_docusign_envelopes SET envelope_id = :e, status = 'sent', ds_status = 'sent', sent_at = :n, status_at = :n2, error = '', request_body = NULL
                                WHERE id = :id AND status = 'creating'", [':e' => strtolower($envelopeId), ':n' => self::now(), ':n2' => self::now(), ':id' => $id])->rowCount();
        if ($n === 1) $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'docusign_sent', ['row' => $id, 'envelope' => strtolower($envelopeId), 'sha256' => (string)$r['document_sha256']]);
    }

    /**
     * A row still 'creating': find out whether DocuSign has the envelope. Adopt it if so; otherwise post again with
     * the same transaction id, a limited number of times and only while DocuSign still remembers the id.
     * Returns the row's status afterwards.
     */
    public function resume(int $id): string
    {
        $r = $this->row($id);
        if ($r['status'] !== 'creating') return (string)$r['status'];
        $found = $this->ds()->findByTransaction((string)$r['transaction_id']);
        if ($found) {
            $this->adopt($id, (string)$found['envelopeId']);
            return 'sent';
        }
        $old = strtotime((string)$r['created_at'] . ' UTC') < time() - self::RETRY_SECONDS;
        $k = $this->svc->get((int)$r['contract_id']);
        $v = $k ? $this->svc->version((int)$r['contract_id'], (int)$r['version_id']) : null;
        $still = $k && $v && $k['status'] === 'ready_for_signature' && (int)$k['signature_version_id'] === (int)$r['version_id'];
        if ($old || (int)$r['attempts'] >= self::MAX_ATTEMPTS || !$still) {
            $this->db->update('contract_docusign_envelopes', ['status' => 'failed', 'request_body' => null, 'error' => $old ? 'too old to retry' : ($still ? 'gave up after retries' : 'contract changed')],
                              'id = :id AND status = :s', [':id' => $id, ':s' => 'creating']);
            $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'docusign_failed', ['row' => $id, 'error' => $old ? 'too_old' : ($still ? 'retries' : 'contract_changed')]);
            return 'failed';
        }
        $pdf = (new ContractSignatureService($this->db, $this->svc))->signingPdf($v);
        $this->post($id, $pdf, (string)$k['title']);
        return (string)$this->row($id)['status'];
    }

    // ------------------------------------------------------------------ status

    private static function mapStatus(string $ds): ?string
    {
        return match (strtolower($ds)) {
            'sent' => 'sent', 'delivered' => 'delivered', 'completed' => 'completed', 'declined' => 'declined', 'voided' => 'voided',
            default => null,   // created, signed (a recipient status), processing, template...
        };
    }

    private static function utc(?string $iso): ?string
    {
        $t = $iso ? strtotime($iso) : false;
        return $t ? gmdate('Y-m-d H:i:s', $t) : null;
    }

    /**
     * Read the envelope from DocuSign and act on what it says. Without $force an envelope read less than 15 minutes
     * ago is left alone. Returns the row's status afterwards.
     */
    public function refresh(int $id, bool $force = false): string
    {
        $r = $this->row($id);
        if ($r['status'] === 'creating') return $this->resume($id);
        if (!in_array($r['status'], self::OPEN, true)) return (string)$r['status'];
        if (!$force && $r['checked_at'] && strtotime($r['checked_at'] . ' UTC') > time() - self::POLL_SECONDS) return (string)$r['status'];
        $e = $this->ds()->envelope((string)$r['envelope_id']);
        if (strtolower((string)($e['envelopeId'] ?? '')) !== (string)$r['envelope_id']) throw new DocuSignException('contracts.ds_err_request', 'mismatch');
        $ds = strtolower((string)($e['status'] ?? ''));
        $to = self::mapStatus($ds) ?? (string)$r['status'];
        $signers = $this->hydrate($r)['signers'];
        $declined = '';
        foreach ((array)($e['recipients']['signers'] ?? []) as $rc) {
            $i = (int)($rc['recipientId'] ?? 0) - 1;
            if (!isset($signers[$i])) continue;
            $signers[$i]['status'] = preg_replace('/[^a-z]/', '', strtolower((string)($rc['status'] ?? ''))) ?: 'created';
            $signers[$i]['at'] = self::utc($rc['signedDateTime'] ?? $rc['declinedDateTime'] ?? $rc['deliveredDateTime'] ?? null);
            if ($signers[$i]['status'] === 'declined') $declined = mb_substr(trim((string)($rc['declinedReason'] ?? '')), 0, 180);
        }
        $set = ['ds_status' => mb_substr($ds, 0, 30), 'checked_at' => self::now(), 'status_at' => self::utc($e['statusChangedDateTime'] ?? null) ?? $r['status_at'],
                'signers' => $this->enc()->encrypt(json_encode($signers, JSON_UNESCAPED_UNICODE))];
        if ($to === 'completed') {
            $this->db->update('contract_docusign_envelopes', $set, 'id = :id', [':id' => $id]);
            return $this->complete($id, $e, $signers) ? 'completed' : (string)$this->row($id)['status'];
        }
        if ($to === 'declined' || $to === 'voided') $set['void_reason'] = mb_substr($to === 'voided' ? trim((string)($e['voidedReason'] ?? '')) : $declined, 0, 200);
        $n = $this->db->update('contract_docusign_envelopes', $set + ['status' => $to], 'id = :id AND status = :s', [':id' => $id, ':s' => $r['status']]);
        if ($to !== $r['status'] && in_array($to, ['declined', 'voided', 'delivered'], true)) {
            $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'docusign_' . $to, ['row' => $id, 'envelope' => (string)$r['envelope_id']]
                                 + (isset($set['void_reason']) && $set['void_reason'] !== '' ? ['reason' => $set['void_reason']] : []));
        }
        return $to;
    }

    /** Download the signed copy and record it, once. False when another request is doing it or it must be tried again. */
    private function complete(int $id, array $e, array $signers): bool
    {
        // One process at a time; a claim older than ten minutes is from a run that died.
        $claim = $this->db->query("UPDATE contract_docusign_envelopes SET completing_at = :n WHERE id = :id AND status IN ('sent', 'delivered')
                                    AND (completing_at IS NULL OR completing_at < :old)", [':n' => self::now(), ':id' => $id, ':old' => gmdate('Y-m-d H:i:s', time() - 600)])->rowCount();
        if ($claim !== 1) return false;
        $r = $this->row($id);
        $cid = (int)$r['contract_id'];
        $tmp = null;
        try {
            // The envelope was for the version locked then. If the contract is closed or locked on another version
            // now, the copy is not recorded against it: the row is closed and says so.
            $k = $this->svc->get($cid);
            if (!$k || $k['status'] !== 'ready_for_signature' || (int)$k['signature_version_id'] !== (int)$r['version_id']) {
                $this->db->update('contract_docusign_envelopes', ['status' => 'completed', 'completed_at' => self::now(), 'completing_at' => null,
                                  'error' => 'signed copy not recorded: the contract was no longer waiting for this signature'], 'id = :id', [':id' => $id]);
                $this->svc->logEvent($cid, self::sys(), 'docusign_unrecorded', ['row' => $id, 'envelope' => (string)$r['envelope_id']]);
                return true;
            }
            $pdf = $this->ds()->document((string)$r['envelope_id'], 'combined');
            if (strlen($pdf) > ContractService::MAX_BYTES) throw new RuntimeException('contracts.err_too_large');
            $tmp = tempnam(sys_get_temp_dir(), 'dsc');
            file_put_contents($tmp, $pdf);
            $done = self::utc($e['completedDateTime'] ?? $e['statusChangedDateTime'] ?? null) ?? self::now();
            // The date in the application's time zone, never in the future.
            $on = min(date('Y-m-d', strtotime($done . ' UTC')), date('Y-m-d'));
            $names = implode('; ', array_map(fn($s) => $s['name'] . ' <' . $s['email'] . '>', $signers));
            $sig = new ContractSignatureService($this->db, $this->svc);
            $rid = $sig->recordFromConnector(self::sys(), $cid, $tmp, 'docusign-' . $r['envelope_id'] . '.pdf',
                ['service' => 'docusign', 'reference' => (string)$r['envelope_id'], 'signed_on' => $on, 'signers' => mb_substr($names, 0, 1000),
                 'note' => 'Sent and brought back by the DocuSign connector.'],
                'Downloaded from DocuSign by the connector over an authenticated connection (envelope ' . $r['envelope_id'] . ', account ' . $r['account_id'] . ').');
            $this->db->update('contract_docusign_envelopes', ['status' => 'completed', 'completed_at' => $done, 'request_id' => $rid, 'completing_at' => null, 'error' => ''],
                              'id = :id', [':id' => $id]);
            $this->svc->logEvent($cid, self::sys(), 'docusign_completed', ['row' => $id, 'envelope' => (string)$r['envelope_id'], 'request' => $rid, 'sha256' => hash('sha256', $pdf)]);
            return true;
        } catch (Throwable $x) {
            $msg = $x instanceof DocuSignException ? $x->getMessage() . ' ' . $x->detail : $x->getMessage();
            $this->db->update('contract_docusign_envelopes', ['completing_at' => null, 'error' => mb_substr($msg, 0, 200)], 'id = :id', [':id' => $id]);
            error_log('DocuSign completion (row ' . $id . '): ' . $msg);
            return false;
        } finally {
            if ($tmp) @unlink($tmp);
        }
    }

    /** Legal side voids an envelope that is still out, with a reason. */
    public function void(array $c, int $contractId, int $id, string $reason): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractSignatureService::canManage($c) || !$this->svc->get($contractId)) throw new RuntimeException('contracts.err_denied');
        $reason = trim(preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 200) throw new InvalidArgumentException('contracts.ds_err_reason');
        $r = $this->row($id, $contractId);
        if ($r['status'] === 'creating') {
            // Is there an envelope after all? Then it is voided like any other.
            if ($this->resume($id) === 'failed') return;
            $r = $this->row($id, $contractId);
        }
        if (!in_array($r['status'], ['sent', 'delivered'], true)) throw new RuntimeException('contracts.ds_err_state');
        $this->ds()->void((string)$r['envelope_id'], $reason);
        $n = $this->db->update('contract_docusign_envelopes', ['status' => 'voided', 'ds_status' => 'voided', 'void_reason' => $reason, 'status_at' => self::now(), 'checked_at' => self::now()],
                               'id = :id AND status IN (\'sent\', \'delivered\')', [':id' => $id]);
        $this->svc->logEvent($contractId, $c, 'docusign_voided', ['row' => $id, 'envelope' => (string)$r['envelope_id'], 'reason' => $reason, 'by' => 'us']);
        Auth::recordEvent($c['uid'] ?: null, 'contract_docusign_void', 'contracts', $contractId, ['new' => ['row' => $id, 'reason' => $reason]]);
    }

    /**
     * Legal side asks for the status now: a fresh read, but not twice within a minute. A skipped read leaves the time
     * the next one is possible (UTC) in $checkWait. Returns the row's status.
     */
    public function check(array $c, int $contractId, int $id): string
    {
        if (!ContractSignatureService::canManage($c) || !$this->svc->get($contractId)) throw new RuntimeException('contracts.err_denied');
        $r = $this->row($id, $contractId);
        $last = $r['checked_at'] ? (int)strtotime($r['checked_at'] . ' UTC') : 0;
        if ($r['status'] !== 'creating' && $last > time() - self::CHECK_SECONDS) {
            $this->checkWait = gmdate('Y-m-d H:i:s', $last + self::CHECK_SECONDS);
            return (string)$r['status'];
        }
        $this->checkWait = '';
        return $this->refresh($id, true);
    }

    // ------------------------------------------------------------------ job and webhook

    /** The scheduled job: finish sends whose answer was lost, then read open envelopes that are due. */
    public function poll(int $limit = 40): array
    {
        $out = ['resumed' => 0, 'read' => 0, 'completed' => 0, 'closed' => 0, 'errors' => []];
        if (!self::ready()) return $out;
        $due = gmdate('Y-m-d H:i:s', time() - self::POLL_SECONDS);
        $rows = $this->db->fetchAll("SELECT id, status FROM contract_docusign_envelopes
                                      WHERE (status = 'creating' AND created_at < :c) OR (status IN ('sent', 'delivered') AND (checked_at IS NULL OR checked_at < :d))
                                      ORDER BY COALESCE(checked_at, created_at) LIMIT " . max(1, min(200, $limit)),
                                    [':c' => gmdate('Y-m-d H:i:s', time() - 120), ':d' => $due]);
        foreach ($rows as $r) {
            try {
                $to = $r['status'] === 'creating' ? $this->resume((int)$r['id']) : $this->refresh((int)$r['id']);
                $r['status'] === 'creating' ? $out['resumed']++ : $out['read']++;
                if ($to === 'completed') $out['completed']++;
                elseif (in_array($to, ['declined', 'voided', 'failed'], true)) $out['closed']++;
            } catch (Throwable $e) {
                $out['errors'][] = 'row ' . (int)$r['id'] . ': ' . $e->getMessage() . ($e instanceof DocuSignException ? ' ' . $e->detail : '');
                // Throttled: stop this run, the next one continues.
                if ($e instanceof DocuSignException && $e->status === 429) break;
            }
        }
        $this->db->query("DELETE FROM contract_docusign_events WHERE received_at < :o", [':o' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        return $out;
    }

    /** True when one of the X-DocuSign-Signature-N values is the HMAC-SHA256 of the raw body under our key. */
    public static function validHmac(string $raw, array $signatures, string $key): bool
    {
        if ($key === '' || $raw === '') return false;
        $want = base64_encode(hash_hmac('sha256', $raw, $key, true));
        $ok = false;
        foreach ($signatures as $s) if (is_string($s) && hash_equals($want, trim($s))) $ok = true;
        return $ok;
    }

    /**
     * A Connect message. Returns the HTTP status to answer with. The message is only a hint: after its HMAC is
     * verified and a repeat is filtered out, the envelope is read from DocuSign.
     */
    public function webhook(string $raw, array $signatures): int
    {
        $cfg = DocuSignClient::config();
        if (!self::ready() || $cfg['webhook'] !== '1' || $cfg['hmac_key'] === '') return 404;
        if (strlen($raw) > self::WEBHOOK_MAX_BYTES) return 413;
        if (!self::validHmac($raw, $signatures, $cfg['hmac_key'])) return 401;
        $j = json_decode($raw, true);
        $env = strtolower((string)($j['data']['envelopeId'] ?? ''));
        if (!is_array($j) || !DocuSignClient::isGuid($env)) return 200;
        $first = $this->db->query("INSERT IGNORE INTO contract_docusign_events (event_key, envelope_id, event, received_at) VALUES (:k, :e, :ev, :n)",
                                  [':k' => hash('sha256', $raw), ':e' => $env, ':ev' => mb_substr(preg_replace('/[^a-z-]/', '', strtolower((string)($j['event'] ?? ''))), 0, 60), ':n' => self::now()])->rowCount() === 1;
        if (!$first) return 200;
        $r = $this->db->fetchOne("SELECT id FROM contract_docusign_envelopes WHERE envelope_id = :e", [':e' => $env]);
        if (!$r) return 200;
        try {
            $this->refresh((int)$r['id'], true);
        } catch (Throwable $e) {
            // The scheduled job reads the envelope again; DocuSign need not repeat the message.
            error_log('DocuSign webhook (row ' . (int)$r['id'] . '): ' . $e->getMessage());
        }
        return 200;
    }
}
