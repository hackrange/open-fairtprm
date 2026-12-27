<?php
require_once __DIR__ . '/ContractSignature/AdobeFields.php';

/**
 * CLM Acrobat Sign connector: send the locked version for signature through Adobe Acrobat Sign and bring the signed
 * copy back.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * - Sending uses the same checks, the same locked version and the same PDF bytes as the built-in e-signature.
 *   Acrobat Sign adds its own signature page; the document's signature spots are not passed on.
 * - No agreement is sent twice. Our own id (the agreement's externalId, also written into its name) is stored
 *   before Acrobat Sign is called; when the answer is lost, the agreement is looked up by that id first and only
 *   created again when Acrobat Sign has none. The uploaded document is reused for seven days.
 * - Acrobat Sign is the source of truth for status. A webhook message carries no signature, so it is believed for
 *   nothing: it only makes the connector read that agreement from the API (at most once a minute). The scheduled
 *   job also reads every open agreement at most once in 15 minutes, and any nudged one it missed.
 * - On completion the signed PDF with Acrobat Sign's audit report is downloaded and recorded through the "signed
 *   elsewhere" path: kept byte for byte, checked, filed, the contract becomes Executed.
 * - Cancelled (also when a signer declines) and expired agreements close the row and leave the contract Ready for
 *   signature.
 */
class ContractAdobeSignService
{
    use ContractAdobeSignFields;

    const OPEN = ['creating', 'sent'];
    const POLL_SECONDS = 900;
    /** The "Read the status now" button. */
    const CHECK_SECONDS = 60;
    public string $checkWait = '';
    const MAX_ATTEMPTS = 5;
    /** The uploaded document lives seven days at Acrobat Sign; a send older than this is never retried. */
    const RETRY_SECONDS = 6 * 86400;
    const MIN_DAYS = 1;
    const MAX_DAYS = 120;
    const WEBHOOK_MAX_BYTES = 1048576;
    const NUDGE_SECONDS = 60;
    const DONE = ['SIGNED', 'APPROVED', 'ACCEPTED', 'DELIVERED', 'FORM_FILLED'];

    private Database $db;
    private ContractService $svc;
    private ?AdobeSignClient $client;

    public function __construct(?Database $db = null, ?ContractService $svc = null, ?AdobeSignClient $client = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
        $this->client = $client;
    }

    public static function ready(): bool
    {
        return ContractService::enabled() && AdobeSignClient::ready();
    }

    private function as(): AdobeSignClient
    {
        return $this->client ??= new AdobeSignClient($this->db);
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    private static function sys(): array
    {
        return ['uid' => 0, 'name' => 'Acrobat Sign connector', 'ip' => ''];
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    /** The reference written into the agreement's name: what a person sees, and a second way to find it. */
    public static function nameTag(string $externalId): string
    {
        return '[FT-' . strtoupper(substr(str_replace('-', '', $externalId), 0, 12)) . ']';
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
        unset($r['request_body'], $r['transient_id']);
        return $r;
    }

    /** Agreements of a contract, newest first. */
    public function forContract(int $contractId): array
    {
        return array_map(fn($r) => $this->hydrate($r), $this->db->fetchAll(
            "SELECT a.*, u.full_name AS created_by_name FROM contract_adobesign_agreements a LEFT JOIN users u ON u.id = a.created_by
              WHERE a.contract_id = :c ORDER BY a.id DESC LIMIT 20", [':c' => $contractId]));
    }

    private function row(int $id, ?int $contractId = null): array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_adobesign_agreements WHERE id = :id", [':id' => $id]);
        if (!$r || ($contractId !== null && (int)$r['contract_id'] !== $contractId)) throw new InvalidArgumentException('contracts.as_not_found');
        return $r;
    }

    // ------------------------------------------------------------------ sending

    /**
     * Send the locked version through Acrobat Sign. $signers as for the built-in e-signature. Returns the row id.
     * The row and its external id exist before Acrobat Sign is called.
     */
    public function send(array $c, int $contractId, array $signers, bool $sequential, int $days, string $message, array $spotChoice = [], bool $confirmed = false): int
    {
        if (!self::ready()) throw new RuntimeException('contracts.as_err_off');
        if ($days < self::MIN_DAYS || $days > self::MAX_DAYS) throw new InvalidArgumentException('contracts.err_sign_days');
        $sig = new ContractSignatureService($this->db, $this->svc);
        $pk = $sig->signingPackage($c, $contractId, $signers, $spotChoice, $confirmed);
        foreach ($pk['signers'] as $s) {
            if (mb_strlen($s['name']) > 100 || strlen($s['email']) > 100) throw new InvalidArgumentException('contracts.as_err_signer_long');
        }
        // A PDF that already carries a digital signature would lose it when Acrobat Sign adds its signature page.
        if (strpos($pk['pdf'], '/ByteRange') !== false) throw new RuntimeException('contracts.as_err_signed_pdf');
        $k = $pk['contract'];
        $ext = self::uuid();
        $name = mb_substr(preg_replace('/\s+/u', ' ', (string)$k['title']), 0, 200) . ' ' . self::nameTag($ext);
        $message = mb_substr(trim($message), 0, 2000);
        $sets = [];
        $shown = [];
        foreach ($pk['signers'] as $i => $s) {
            $n = $i + 1;
            $sets[] = ['memberInfos' => [['email' => $s['email'], 'name' => $s['name']]], 'order' => $sequential ? $n : 1, 'role' => 'SIGNER'];
            $shown[] = ['name' => $s['name'], 'email' => $s['email'], 'party' => $s['party'], 'order' => $sequential ? $n : 1, 'status' => 'created'];
        }
        $body = ['name' => $name, 'participantSetsInfo' => $sets, 'signatureType' => 'ESIGN', 'state' => 'IN_PROCESS',
                 'externalId' => ['id' => $ext], 'expirationTime' => gmdate('Y-m-d\TH:i:s\Z', time() + $days * 86400)];
        if ($message !== '') $body['message'] = $message;
        // With fields placed: a draft first, sent by putting the fields on it (post()).
        $fields = self::fieldList($pk);
        if ($fields) $body = ['state' => 'AUTHORING', 'clm_fields' => $fields] + $body;
        $cfg = AdobeSignClient::config();
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            if ($sig->connectorOpen($contractId) || $sig->openRequest($contractId)) throw new RuntimeException('contracts.err_ds_open');
            $id = (int)$this->db->insert('contract_adobesign_agreements', [
                'contract_id' => $contractId, 'version_id' => (int)$pk['version']['id'], 'document_sha256' => $pk['sha256'], 'external_id' => $ext, 'status' => 'creating',
                'api_base' => $cfg['api_base'], 'account_email' => mb_substr($cfg['account_email'], 0, 200), 'name' => mb_substr($name, 0, 255),
                'sequential' => $sequential ? 1 : 0, 'expire_days' => $days,
                'signers' => $this->enc()->encrypt(json_encode($shown, JSON_UNESCAPED_UNICODE)), 'request_body' => $this->enc()->encrypt(json_encode($body, JSON_UNESCAPED_UNICODE)),
                'created_by' => (int)$c['uid'] ?: null, 'created_at' => self::now()]);
            $this->svc->logEvent($contractId, $c, 'adobesign_requested', ['row' => $id, 'version' => (int)$pk['version']['version_no'], 'sha256' => $pk['sha256'],
                                 'signers' => count($shown), 'order' => $sequential ? 'sequential' : 'parallel', 'external_id' => $ext]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_adobesign_send', 'contracts', $contractId, ['new' => ['row' => $id, 'signers' => count($shown)]]);
        $this->post($id, $pk['pdf'], (string)$k['title']);
        return $id;
    }

    /** The one place an agreement is created at Acrobat Sign; the row stays 'creating' if the outcome is unknown. */
    private function post(int $id, string $pdf, string $title): void
    {
        $r = $this->row($id);
        $body = json_decode((string)$this->enc()->decrypt((string)$r['request_body']), true);
        if (!is_array($body) || hash('sha256', $pdf) !== $r['document_sha256']) throw new RuntimeException('contracts.as_err_request');
        $this->db->query("UPDATE contract_adobesign_agreements SET attempts = attempts + 1 WHERE id = :id", [':id' => $id]);
        try {
            // The uploaded document is reused while Acrobat Sign keeps it; uploading creates nothing anyone sees.
            $tid = $r['transient_id'] ? (string)$this->enc()->decrypt((string)$r['transient_id']) : '';
            if ($tid === '' || strtotime((string)$r['transient_at'] . ' UTC') < time() - self::RETRY_SECONDS) {
                $tid = $this->as()->upload($pdf, $title);
                $this->db->update('contract_adobesign_agreements', ['transient_id' => $this->enc()->encrypt($tid), 'transient_at' => self::now()], 'id = :id', [':id' => $id]);
            }
            $body['fileInfos'] = [['transientDocumentId' => $tid]];
            $fields = $body['clm_fields'] ?? [];
            unset($body['clm_fields']);
            $agr = $this->as()->createAgreement($body);
            if ($fields) $this->placeFields($agr, $fields, $this->hydrate($r)['signers']);
        } catch (AdobeSignException $e) {
            // Nothing reached Acrobat Sign, or it said no: final. Lost answer or server error: looked up later.
            $unknown = $e->status === 0 || $e->status >= 500 || $e->status === 429;
            $this->db->update('contract_adobesign_agreements', ['error' => mb_substr($e->getMessage() . ' ' . $e->detail, 0, 200)]
                              + ($unknown ? [] : ['status' => 'failed', 'request_body' => null, 'transient_id' => null]), 'id = :id', [':id' => $id]);
            if (!$unknown) $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'adobesign_failed', ['row' => $id, 'error' => $e->detail]);
            throw $e;
        }
        $this->adopt($id, $agr);
    }

    /** The agreement exists: remember its id. Only a row still 'creating' is changed. */
    private function adopt(int $id, string $agreementId): void
    {
        $r = $this->row($id);
        $n = $this->db->query("UPDATE contract_adobesign_agreements SET agreement_id = :a, status = 'sent', as_status = 'OUT_FOR_SIGNATURE', sent_at = :n,
                                      status_at = :n2, error = '', request_body = NULL, transient_id = NULL WHERE id = :id AND status = 'creating'",
                              [':a' => $agreementId, ':n' => self::now(), ':n2' => self::now(), ':id' => $id])->rowCount();
        if ($n === 1) $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'adobesign_sent', ['row' => $id, 'agreement' => $agreementId, 'sha256' => (string)$r['document_sha256']]);
    }

    /**
     * A row still 'creating': find out whether Acrobat Sign has the agreement. Adopt it if so; otherwise create it
     * again, a limited number of times and only while the uploaded document is kept. Returns the status afterwards.
     */
    public function resume(int $id): string
    {
        $r = $this->row($id);
        if ($r['status'] !== 'creating') return (string)$r['status'];
        $found = $this->as()->findByExternalId((string)$r['external_id'], self::nameTag((string)$r['external_id']));
        if ($found) {
            try {
                $this->finishDraft($r, (string)$found['id']);
            } catch (AdobeSignException $e) {
                $final = $e->status >= 400 && $e->status < 500 && $e->status !== 429;
                $this->db->update('contract_adobesign_agreements', ['error' => mb_substr($e->getMessage() . ' ' . $e->detail, 0, 200)]
                                  + ($final ? ['status' => 'failed', 'request_body' => null, 'transient_id' => null] : []), 'id = :id', [':id' => $id]);
                if ($final) $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'adobesign_failed', ['row' => $id, 'error' => $e->detail]);
                return $final ? 'failed' : 'creating';
            }
            $this->adopt($id, (string)$found['id']);
            return 'sent';
        }
        $old = strtotime((string)$r['created_at'] . ' UTC') < time() - self::RETRY_SECONDS;
        $k = $this->svc->get((int)$r['contract_id']);
        $v = $k ? $this->svc->version((int)$r['contract_id'], (int)$r['version_id']) : null;
        $still = $k && $v && $k['status'] === 'ready_for_signature' && (int)$k['signature_version_id'] === (int)$r['version_id'];
        if ($old || (int)$r['attempts'] >= self::MAX_ATTEMPTS || !$still) {
            $this->db->update('contract_adobesign_agreements', ['status' => 'failed', 'request_body' => null, 'transient_id' => null,
                              'error' => $old ? 'too old to retry' : ($still ? 'gave up after retries' : 'contract changed')], 'id = :id AND status = :s', [':id' => $id, ':s' => 'creating']);
            $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'adobesign_failed', ['row' => $id, 'error' => $old ? 'too_old' : ($still ? 'retries' : 'contract_changed')]);
            return 'failed';
        }
        $pdf = (new ContractSignatureService($this->db, $this->svc))->signingPdf($v);
        $this->post($id, $pdf, (string)$k['title']);
        return (string)$this->row($id)['status'];
    }

    // ------------------------------------------------------------------ status

    /** Our row status for an Acrobat Sign agreement status; null while it is still out. */
    public static function mapStatus(string $s): ?string
    {
        $s = strtoupper($s);
        if (in_array($s, self::DONE, true)) return 'completed';
        return match ($s) {
            'CANCELLED', 'ABANDONED' => 'cancelled',
            'EXPIRED' => 'expired',
            default => null,   // OUT_FOR_SIGNATURE, OUT_FOR_APPROVAL, WAITING_FOR_..., AUTHORING, ...
        };
    }

    /** Participant status by email, from the members call. */
    private function memberStatus(string $agreementId): array
    {
        $out = [];
        try {
            $m = $this->as()->members($agreementId);
        } catch (AdobeSignException $e) {
            return $out;
        }
        foreach ((array)($m['participantSets'] ?? []) as $set) {
            foreach ((array)($set['memberInfos'] ?? []) as $mi) {
                $em = strtolower((string)($mi['email'] ?? ''));
                if ($em !== '') $out[$em] = preg_replace('/[^a-z_]/', '', strtolower((string)($mi['status'] ?? $set['status'] ?? ''))) ?: '';
            }
        }
        return $out;
    }

    /**
     * Read the agreement from Acrobat Sign and act on what it says. Without $force an agreement read less than 15
     * minutes ago is left alone. Returns the row's status afterwards.
     */
    public function refresh(int $id, bool $force = false): string
    {
        $r = $this->row($id);
        if ($r['status'] === 'creating') return $this->resume($id);
        if (!in_array($r['status'], self::OPEN, true)) return (string)$r['status'];
        if (!$force && $r['checked_at'] && strtotime($r['checked_at'] . ' UTC') > time() - self::POLL_SECONDS) return (string)$r['status'];
        $a = $this->as()->agreement((string)$r['agreement_id']);
        if ((string)($a['id'] ?? '') !== (string)$r['agreement_id']) throw new AdobeSignException('contracts.as_err_request', 'mismatch');
        $st = strtoupper(preg_replace('/[^A-Za-z_]/', '', (string)($a['status'] ?? '')));
        $to = self::mapStatus($st) ?? (string)$r['status'];
        $signers = $this->hydrate($r)['signers'];
        $ms = $this->memberStatus((string)$r['agreement_id']);
        foreach ($signers as $i => $s) if (isset($ms[strtolower((string)$s['email'])]) && $ms[strtolower((string)$s['email'])] !== '') $signers[$i]['status'] = $ms[strtolower((string)$s['email'])];
        $set = ['as_status' => mb_substr($st, 0, 40), 'checked_at' => self::now(), 'due_at' => null,
                'signers' => $this->enc()->encrypt(json_encode($signers, JSON_UNESCAPED_UNICODE))];
        if ($st !== (string)$r['as_status']) $set['status_at'] = self::now();
        if ($to === 'completed') {
            $this->db->update('contract_adobesign_agreements', $set, 'id = :id', [':id' => $id]);
            return $this->complete($id, $signers) ? 'completed' : (string)$this->row($id)['status'];
        }
        if ($to === 'cancelled') {
            $declined = array_filter($signers, fn($s) => in_array($s['status'] ?? '', ['rejected', 'declined'], true));
            $set['close_reason'] = $declined ? 'declined' : 'cancelled';
        }
        $this->db->update('contract_adobesign_agreements', $set + ['status' => $to], 'id = :id AND status = :s', [':id' => $id, ':s' => $r['status']]);
        if ($to !== $r['status'] && in_array($to, ['cancelled', 'expired'], true)) {
            $this->svc->logEvent((int)$r['contract_id'], self::sys(), 'adobesign_' . $to, ['row' => $id, 'agreement' => (string)$r['agreement_id'],
                                 'reason' => $set['close_reason'] ?? $to]);
        }
        return $to;
    }

    /** Download the signed copy and record it, once. False when another request is on it or it must be tried again. */
    private function complete(int $id, array $signers): bool
    {
        $claim = $this->db->query("UPDATE contract_adobesign_agreements SET completing_at = :n WHERE id = :id AND status = 'sent'
                                    AND (completing_at IS NULL OR completing_at < :old)", [':n' => self::now(), ':id' => $id, ':old' => gmdate('Y-m-d H:i:s', time() - 600)])->rowCount();
        if ($claim !== 1) return false;
        $r = $this->row($id);
        $cid = (int)$r['contract_id'];
        $tmp = null;
        try {
            $k = $this->svc->get($cid);
            if (!$k || $k['status'] !== 'ready_for_signature' || (int)$k['signature_version_id'] !== (int)$r['version_id']) {
                $this->db->update('contract_adobesign_agreements', ['status' => 'completed', 'completed_at' => self::now(), 'completing_at' => null,
                                  'error' => 'signed copy not recorded: the contract was no longer waiting for this signature'], 'id = :id', [':id' => $id]);
                $this->svc->logEvent($cid, self::sys(), 'adobesign_unrecorded', ['row' => $id, 'agreement' => (string)$r['agreement_id']]);
                return true;
            }
            $pdf = $this->as()->combined((string)$r['agreement_id']);
            if (strlen($pdf) > ContractService::MAX_BYTES) throw new RuntimeException('contracts.err_too_large');
            $tmp = tempnam(sys_get_temp_dir(), 'asc');
            file_put_contents($tmp, $pdf);
            $on = date('Y-m-d');
            $names = implode('; ', array_map(fn($s) => $s['name'] . ' <' . $s['email'] . '>', $signers));
            $sig = new ContractSignatureService($this->db, $this->svc);
            $rid = $sig->recordFromConnector(self::sys(), $cid, $tmp, 'acrobat-sign-' . preg_replace('/[^A-Za-z0-9_-]/', '', substr((string)$r['agreement_id'], 0, 60)) . '.pdf',
                ['service' => 'adobe_sign', 'reference' => mb_substr((string)$r['agreement_id'], 0, 100), 'signed_on' => $on, 'signers' => mb_substr($names, 0, 1000),
                 'note' => 'Sent and brought back by the Acrobat Sign connector.'],
                'Downloaded from Acrobat Sign by the connector over an authenticated connection (agreement ' . $r['agreement_id'] . ', sender ' . $r['account_email'] . ').');
            $this->db->update('contract_adobesign_agreements', ['status' => 'completed', 'completed_at' => self::now(), 'request_id' => $rid, 'completing_at' => null, 'error' => ''],
                              'id = :id', [':id' => $id]);
            $this->svc->logEvent($cid, self::sys(), 'adobesign_completed', ['row' => $id, 'agreement' => (string)$r['agreement_id'], 'request' => $rid, 'sha256' => hash('sha256', $pdf)]);
            return true;
        } catch (Throwable $x) {
            $msg = $x instanceof AdobeSignException ? $x->getMessage() . ' ' . $x->detail : $x->getMessage();
            $this->db->update('contract_adobesign_agreements', ['completing_at' => null, 'error' => mb_substr($msg, 0, 200)], 'id = :id', [':id' => $id]);
            error_log('Acrobat Sign completion (row ' . $id . '): ' . $msg);
            return false;
        } finally {
            if ($tmp) @unlink($tmp);
        }
    }

    /** Legal side cancels an agreement that is still out, with a reason. */
    public function cancel(array $c, int $contractId, int $id, string $reason): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractSignatureService::canManage($c) || !$this->svc->get($contractId)) throw new RuntimeException('contracts.err_denied');
        $reason = trim(preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 200) throw new InvalidArgumentException('contracts.ds_err_reason');
        $r = $this->row($id, $contractId);
        if ($r['status'] === 'creating') {
            if ($this->resume($id) === 'failed') return;
            $r = $this->row($id, $contractId);
        }
        if ($r['status'] !== 'sent') throw new RuntimeException('contracts.as_err_state');
        $this->as()->cancel((string)$r['agreement_id'], $reason);
        $this->db->update('contract_adobesign_agreements', ['status' => 'cancelled', 'as_status' => 'CANCELLED', 'close_reason' => mb_substr($reason, 0, 200),
                          'status_at' => self::now(), 'checked_at' => self::now()], 'id = :id AND status = \'sent\'', [':id' => $id]);
        $this->svc->logEvent($contractId, $c, 'adobesign_cancelled', ['row' => $id, 'agreement' => (string)$r['agreement_id'], 'reason' => $reason, 'by' => 'us']);
        Auth::recordEvent($c['uid'] ?: null, 'contract_adobesign_cancel', 'contracts', $contractId, ['new' => ['row' => $id, 'reason' => $reason]]);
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

    /** The scheduled job: finish sends whose answer was lost, then read open agreements that are due or were nudged. */
    public function poll(int $limit = 40): array
    {
        $out = ['resumed' => 0, 'read' => 0, 'completed' => 0, 'closed' => 0, 'errors' => []];
        if (!self::ready()) return $out;
        $rows = $this->db->fetchAll("SELECT id, status, due_at FROM contract_adobesign_agreements
                                      WHERE (status = 'creating' AND created_at < :c) OR (status = 'sent' AND (checked_at IS NULL OR checked_at < :d OR due_at IS NOT NULL))
                                      ORDER BY due_at IS NULL, COALESCE(checked_at, created_at) LIMIT " . max(1, min(200, $limit)),
                                    [':c' => gmdate('Y-m-d H:i:s', time() - 120), ':d' => gmdate('Y-m-d H:i:s', time() - self::POLL_SECONDS)]);
        foreach ($rows as $r) {
            try {
                $to = $r['status'] === 'creating' ? $this->resume((int)$r['id']) : $this->refresh((int)$r['id'], $r['due_at'] !== null);
                $r['status'] === 'creating' ? $out['resumed']++ : $out['read']++;
                if ($to === 'completed') $out['completed']++;
                elseif (in_array($to, ['cancelled', 'expired', 'failed'], true)) $out['closed']++;
            } catch (Throwable $e) {
                $out['errors'][] = 'row ' . (int)$r['id'] . ': ' . $e->getMessage() . ($e instanceof AdobeSignException ? ' ' . $e->detail : '');
                if ($e instanceof AdobeSignException && $e->status === 429) break;
            }
        }
        $this->db->query("DELETE FROM contract_adobesign_events WHERE received_at < :o", [':o' => gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        return $out;
    }

    /** The webhook address registered with Acrobat Sign: our listener with the secret that proves a call is for us. */
    public static function webhookUrl(?array $cfg = null): string
    {
        $cfg = $cfg ?? AdobeSignClient::config();
        if ($cfg['webhook_secret'] === '') return '';
        $u = baseUrl('api/adobesign-webhook.php') . '?k=' . rawurlencode($cfg['webhook_secret']);
        return str_starts_with($u, 'https://') ? $u : '';
    }

    /**
     * Make the registered listener match the setting: register it when the webhook is on and none is registered,
     * remove it when the webhook is off. Returns '' or an error key (the connector works without the listener).
     */
    public static function syncWebhook(Database $db): string
    {
        $cfg = AdobeSignClient::config();
        try {
            if ($cfg['webhook'] === '1' && $cfg['webhook_id'] === '') {
                $url = self::webhookUrl($cfg);
                if ($url === '') return 'contracts.as_err_webhook_https';
                $id = (new AdobeSignClient($db, $cfg))->createWebhook($url);
                AdobeSignClient::setConfig($db, 'webhook_id', $id);
                Auth::recordEvent(null, 'clm_adobesign_webhook_registered', 'app_config', null, ['webhook' => $id]);
            } elseif ($cfg['webhook'] !== '1' && $cfg['webhook_id'] !== '') {
                self::dropWebhook($db);
            }
        } catch (AdobeSignException $e) {
            error_log('Acrobat Sign webhook: ' . $e->getMessage() . ' ' . $e->detail);
            return 'contracts.as_err_webhook';
        }
        return '';
    }

    /** Remove the registered listener at Acrobat Sign and forget it. */
    public static function dropWebhook(Database $db): void
    {
        $cfg = AdobeSignClient::config();
        if ($cfg['webhook_id'] === '') return;
        if (AdobeSignClient::ready($cfg)) (new AdobeSignClient($db, $cfg))->deleteWebhook($cfg['webhook_id']);
        AdobeSignClient::setConfig($db, 'webhook_id', '');
        Auth::recordEvent(null, 'clm_adobesign_webhook_removed', 'app_config', null, ['webhook' => $cfg['webhook_id']]);
    }

    /** True when the call names our secret and our application (constant-time comparisons). */
    public static function webhookAuthentic(string $key, string $clientId, ?array $cfg = null): bool
    {
        $cfg = $cfg ?? AdobeSignClient::config();
        return $cfg['webhook'] === '1' && $cfg['webhook_secret'] !== '' && $cfg['client_id'] !== ''
            && hash_equals($cfg['webhook_secret'], $key) && hash_equals($cfg['client_id'], $clientId);
    }

    /**
     * A webhook notification, already authenticated by the listener. Returns [HTTP status, row id to read or 0].
     * The message is only a hint: a known agreement is marked due, and is read from Acrobat Sign by nudge() after
     * the answer has gone out (or by the scheduled job when that fails).
     */
    public function webhook(string $raw): array
    {
        if (!self::ready()) return [404, 0];
        if (strlen($raw) > self::WEBHOOK_MAX_BYTES) return [413, 0];
        $j = json_decode($raw, true);
        $agr = is_array($j) && is_array($j['agreement'] ?? null) ? (string)($j['agreement']['id'] ?? '') : '';
        if (!AdobeSignClient::isId($agr)) return [200, 0];
        $nid = (string)($j['webhookNotificationId'] ?? '');
        $key = AdobeSignClient::isToken($nid, 4, 120) ? 'n:' . $nid : 'h:' . hash('sha256', $raw);
        $first = $this->db->query("INSERT IGNORE INTO contract_adobesign_events (event_key, agreement_id, event, received_at) VALUES (:k, :a, :ev, :n)",
                                  [':k' => hash('sha256', $key), ':a' => $agr, ':ev' => mb_substr(preg_replace('/[^A-Z_]/', '', strtoupper((string)($j['event'] ?? ''))), 0, 60),
                                   ':n' => self::now()])->rowCount() === 1;
        if (!$first) return [200, 0];
        $r = $this->db->fetchOne("SELECT id FROM contract_adobesign_agreements WHERE agreement_id = :a AND status = 'sent'", [':a' => $agr]);
        if (!$r) return [200, 0];
        $this->db->query("UPDATE contract_adobesign_agreements SET due_at = :n WHERE id = :id", [':n' => self::now(), ':id' => (int)$r['id']]);
        return [200, (int)$r['id']];
    }

    /** Read a nudged agreement now, at most once a minute per agreement. Failures are left to the scheduled job. */
    public function nudge(int $id): void
    {
        $claim = $this->db->query("UPDATE contract_adobesign_agreements SET checked_at = :n WHERE id = :id AND status = 'sent'
                                    AND (checked_at IS NULL OR checked_at < :old)", [':n' => self::now(), ':id' => $id, ':old' => gmdate('Y-m-d H:i:s', time() - self::NUDGE_SECONDS)])->rowCount();
        if ($claim !== 1) return;
        try {
            $this->refresh($id, true);
        } catch (Throwable $e) {
            error_log('Acrobat Sign webhook (row ' . $id . '): ' . $e->getMessage());
        }
    }
}
