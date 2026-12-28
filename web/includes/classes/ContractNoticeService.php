<?php
/**
 * Notices sent to the other party (non-renewal, termination, renegotiation).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal records when and how a notice went out, to whom, with optional proof
 * (stored encrypted, virus scanned). The notice deadline in force at the time
 * is kept with it, so "on time" stays true after an auto-renewal moves the
 * deadline. A wrong record is voided with a reason, never deleted. Everything
 * is logged on the contract's hash-chained activity log.
 *
 * Access: legal side records and voids; anyone who can open the contract can
 * see the notices and download proof. A notice letter (ContractNoticeLetter)
 * that Legal handed to a procurement user can be completed by that user only.
 */
class ContractNoticeService
{
    const KINDS = ['non_renewal', 'termination', 'renegotiation', 'other'];
    const METHODS = ['email', 'certified_mail', 'courier', 'portal', 'hand', 'other'];
    // Kinds that end the contract: the ones that matter for the notice deadline.
    const ENDING = ['non_renewal', 'termination'];
    const PROOF_MAX = 10485760; // 10 MB
    const PROOF_TYPES = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'message/rfc822' => 'eml'];
    const VOID_MIN = 10;
    const TIME_RE = '/^([01]\d|2[0-3]):[0-5]\d$/';

    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    private static function clean(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', mb_scrub($s, 'UTF-8')) ?? '') ?? ''), 0, $max);
    }

    /** Record a notice. $proofPath is an uploaded temp file (already checked with is_uploaded_file) or null. */
    public function record(array $c, int $contractId, array $in, ?string $proofPath = null, string $proofName = ''): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $row = $this->checked($this->closedContract($contractId), $in, false);
        if ($proofPath !== null) $row += self::proof($proofPath, $proofName);
        $this->db->beginFresh('contracts', $contractId);
        try {
            $id = $this->insert($c, $row);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, $id, $row);
        return $id;
    }

    /**
     * Record the notice a letter produced and close the letter, in one transaction. For a letter sent by hand:
     * the legal side (draft or handed off), or the procurement user it was handed to. The time of day is required.
     */
    public function completeLetter(array $c, int $contractId, int $letterId, array $in, ?string $proofPath = null, string $proofName = ''): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::canView($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->closedContract($contractId);
        // Checked before the file is scanned, and again under the row lock.
        // "sending" is a letter whose email went out but was never recorded: only the legal side gets that far.
        $states = ContractService::isLegalSide($c) ? ['draft', 'handed_off', 'sending'] : ['handed_off'];
        $this->letterFor($c, $contractId, $letterId, $states, false);
        $proof = $proofPath !== null ? self::proof($proofPath, $proofName) : [];
        return $this->closeLetter($c, $k, $letterId, $in, $proof, $states);
    }

    /** The same for a letter the app just emailed (status sending): legal side only, the PDF is the proof. */
    public function completeEmailed(array $c, int $contractId, int $letterId, array $in, string $pdf, string $pdfName): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $proof = ['proof_name' => $pdfName, 'proof_mime' => 'application/pdf', 'proof_size' => strlen($pdf),
                  'proof_sha256' => hash('sha256', $pdf), 'proof_data' => (new Encryption())->encryptRaw($pdf)];
        return $this->closeLetter($c, $this->closedContract($contractId), $letterId, $in, $proof, ['sending']);
    }

    /**
     * The letter row when this user may complete it. The legal side may complete any open letter; a procurement
     * user only one that is handed off to them. Anything else is "not found" or "denied", never a hint.
     */
    private function letterFor(array $c, int $contractId, int $letterId, array $states, bool $lock): array
    {
        $l = $this->db->fetchOne("SELECT id, kind, status, handoff_to FROM contract_notice_letters WHERE id = :id AND contract_id = :c" . ($lock ? ' FOR UPDATE' : ''),
                                 [':id' => $letterId, ':c' => $contractId]);
        if (!$l) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c)) {
            $mine = !empty($c['procurement']) && (int)$c['uid'] > 0 && $l['status'] === 'handed_off' && (int)$l['handoff_to'] === (int)$c['uid'];
            if (!$mine) throw new RuntimeException('contracts.err_denied');
        }
        if (!in_array($l['status'], $states, true)) throw new InvalidArgumentException('contracts.err_nl_state');
        return $l;
    }

    private function closeLetter(array $c, array $k, int $letterId, array $in, array $proof, array $states): int
    {
        $contractId = (int)$k['id'];
        $this->db->beginFresh('contracts', $contractId);
        try {
            $l = $this->letterFor($c, $contractId, $letterId, $states, true);
            $row = $this->checked($k, ['kind' => $l['kind']] + $in, true) + $proof + ['letter_id' => $letterId];
            $id = $this->insert($c, $row);
            $this->db->update('contract_notice_letters', ['status' => 'sent', 'notice_id' => $id, 'updated_at' => gmdate('Y-m-d H:i:s'),
                              'updated_by' => ((int)$c['uid']) ?: null], 'id = :id', [':id' => $letterId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, $id, $row);
        return $id;
    }

    private function closedContract(int $contractId): array
    {
        $k = $this->svc->get($contractId);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if (!in_array($k['status'], ContractService::CLOSED, true)) throw new InvalidArgumentException('contracts.err_nt_status');
        return $k;
    }

    /** Validated notice columns. The time of day is optional unless $needTime; never in the future. */
    private function checked(array $k, array $in, bool $needTime): array
    {
        $kind = (string)($in['kind'] ?? '');
        $method = (string)($in['method'] ?? '');
        if (!in_array($kind, self::KINDS, true) || !in_array($method, self::METHODS, true)) throw new InvalidArgumentException('contracts.err_generic');
        $on = (string)($in['sent_on'] ?? '');
        $dt = DateTime::createFromFormat('!Y-m-d', $on);
        if (!$dt || $dt->format('Y-m-d') !== $on) throw new InvalidArgumentException('contracts.err_date');
        if ($on > date('Y-m-d')) throw new InvalidArgumentException('contracts.err_nt_future');
        $time = trim((string)($in['sent_time'] ?? ''));
        if ($time === '' && $needTime) throw new InvalidArgumentException('contracts.err_nt_time');
        if ($time !== '') {
            if (!preg_match(self::TIME_RE, $time)) throw new InvalidArgumentException('contracts.err_nt_time');
            if ($on === date('Y-m-d') && $time > date('H:i')) throw new InvalidArgumentException('contracts.err_nt_future');
        }
        $to = self::clean((string)($in['sent_to'] ?? ''), 255);
        if ($to === '') throw new InvalidArgumentException('contracts.err_nt_to');
        $note = self::clean((string)($in['note'] ?? ''), 1000);
        return ['contract_id' => (int)$k['id'], 'kind' => $kind, 'sent_on' => $on, 'sent_time' => $time === '' ? null : $time . ':00', 'method' => $method,
                'sent_to' => $to, 'note' => $note === '' ? null : $note, 'deadline_then' => $k['notice_deadline'] ?: null];
    }

    /** Insert the row and log it on the contract; the caller holds the transaction. */
    private function insert(array $c, array $row): int
    {
        $id = (int)$this->db->insert('contract_notices', $row + ['recorded_by' => ((int)$c['uid']) ?: null]);
        $this->svc->logEvent((int)$row['contract_id'], $c, 'notice_recorded', ['notice' => $id, 'kind' => $row['kind'], 'sent_on' => $row['sent_on'],
            'sent_time' => $row['sent_time'] ? substr($row['sent_time'], 0, 5) : null, 'method' => $row['method'], 'on_time' => self::onTime($row),
            'proof_sha256' => $row['proof_sha256'] ?? null, 'letter' => $row['letter_id'] ?? null]);
        return $id;
    }

    private function audit(array $c, int $id, array $row): void
    {
        Auth::recordEvent($c['uid'] ?: null, 'contract_notice_recorded', 'contracts', (int)$row['contract_id'],
                          ['new' => ['notice' => $id, 'kind' => $row['kind'], 'sent_on' => $row['sent_on'], 'method' => $row['method'], 'letter' => $row['letter_id'] ?? null]]);
    }

    /** Checked, scanned and encrypted proof columns (also for the proof of an obligation). */
    public static function proof(string $path, string $name): array
    {
        $size = @filesize($path);
        if (!$size) throw new InvalidArgumentException('contracts.err_file');
        if ($size > self::PROOF_MAX) throw new InvalidArgumentException('contracts.err_too_large');
        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::PROOF_TYPES[$mime])) throw new InvalidArgumentException('contracts.err_nt_proof_type');
        try {
            $scan = (new VirusScanService())->scan($path);
            if (empty($scan['clean'])) throw new InvalidArgumentException('contracts.err_malware');
        } catch (RuntimeException $e) {
            if ($e instanceof InvalidArgumentException) throw $e;
            throw new RuntimeException('contracts.err_scan_unavailable');
        }
        $bytes = (string)file_get_contents($path);
        $base = preg_replace('/[^A-Za-z0-9._ -]/', '_', pathinfo($name, PATHINFO_FILENAME)) ?: 'notice-proof';
        return ['proof_name' => mb_substr($base, 0, 200) . '.' . self::PROOF_TYPES[$mime], 'proof_mime' => $mime, 'proof_size' => strlen($bytes),
                'proof_sha256' => hash('sha256', $bytes), 'proof_data' => (new Encryption())->encryptRaw($bytes)];
    }

    /** Void a wrong record (legal side, with a reason). The row stays. */
    public function void(array $c, int $contractId, int $noticeId, string $reason): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $reason = self::clean($reason, 500);
        if (mb_strlen($reason) < self::VOID_MIN) throw new InvalidArgumentException('contracts.err_nt_void_reason');
        $this->db->beginFresh('contracts', $contractId);
        try {
            $n = $this->db->fetchOne("SELECT id, kind, sent_on, voided_at FROM contract_notices WHERE id = :id AND contract_id = :c FOR UPDATE",
                                     [':id' => $noticeId, ':c' => $contractId]);
            if (!$n) throw new InvalidArgumentException('contracts.err_not_found');
            if ($n['voided_at'] !== null) throw new InvalidArgumentException('contracts.err_nt_voided');
            $this->db->update('contract_notices', ['voided_at' => gmdate('Y-m-d H:i:s'), 'voided_by' => ((int)$c['uid']) ?: null, 'void_reason' => $reason],
                              'id = :id', [':id' => $noticeId]);
            $this->svc->logEvent($contractId, $c, 'notice_voided', ['notice' => $noticeId, 'kind' => $n['kind'], 'sent_on' => $n['sent_on'], 'reason' => $reason]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_notice_voided', 'contracts', $contractId, ['new' => ['notice' => $noticeId, 'reason' => $reason]]);
    }

    /** True / false against the deadline in force when it was sent; null when there was none. */
    public static function onTime(array $n): ?bool
    {
        return empty($n['deadline_then']) ? null : (string)$n['sent_on'] <= (string)$n['deadline_then'];
    }

    /** Notices for one contract, newest first, without the proof bytes. */
    public function forContract(int $contractId): array
    {
        $rows = $this->db->fetchAll("SELECT n.id, n.kind, n.sent_on, n.sent_time, n.letter_id, n.method, n.sent_to, n.note, n.deadline_then, n.proof_name, n.proof_size, n.proof_sha256,
                                            n.created_at, n.voided_at, n.void_reason, u.full_name AS recorded_name, vu.full_name AS voided_name
                                       FROM contract_notices n
                                       LEFT JOIN users u ON u.id = n.recorded_by LEFT JOIN users vu ON vu.id = n.voided_by
                                      WHERE n.contract_id = :c ORDER BY n.sent_on DESC, n.sent_time DESC, n.id DESC", [':c' => $contractId]);
        foreach ($rows as &$r) $r['on_time'] = self::onTime($r);
        unset($r);
        return $rows;
    }

    /** The newest standing notice that ends the contract, or null. */
    public static function ending(array $notices): ?array
    {
        foreach ($notices as $n) if ($n['voided_at'] === null && in_array($n['kind'], self::ENDING, true)) return $n;
        return null;
    }

    /** Proof bytes for download, after the caller checked ContractService::canView. Logged. */
    public function proofFile(array $c, int $contractId, int $noticeId): array
    {
        $n = $this->db->fetchOne("SELECT id, proof_name, proof_mime, proof_sha256, proof_data FROM contract_notices WHERE id = :id AND contract_id = :c",
                                 [':id' => $noticeId, ':c' => $contractId]);
        if (!$n || $n['proof_data'] === null) throw new InvalidArgumentException('contracts.err_not_found');
        $bytes = (new Encryption())->decryptRaw((string)$n['proof_data']);
        if (!is_string($bytes) || !hash_equals((string)$n['proof_sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $this->svc->logEvent($contractId, $c, 'notice_proof_downloaded', ['notice' => $noticeId, 'sha256' => $n['proof_sha256']]);
        return ['name' => (string)$n['proof_name'], 'mime' => (string)$n['proof_mime'], 'bytes' => $bytes];
    }

    /**
     * Whether a standing notice that ends the contract went out by the notice deadline (the deadline in force when
     * it was sent; the contract's own when none was kept). A contract without a notice deadline needs no proof.
     */
    public function provenOnTime(array $k): bool
    {
        if (empty($k['notice_deadline'])) return true;
        return (bool)$this->db->fetchOne("SELECT 1 FROM contract_notices n WHERE n.contract_id = :c AND n.voided_at IS NULL
                AND n.kind IN ('non_renewal', 'termination') AND n.sent_on <= COALESCE(n.deadline_then, :d) LIMIT 1",
            [':c' => (int)$k['id'], ':d' => (string)$k['notice_deadline']]);
    }

    /**
     * Contracts (executed, decision terminate, deadline near or past) whose ending notice is not proven: none on
     * record, or ('late' = 1) only one sent after the deadline.
     */
    public function unsent(int $withinDays = 30): array
    {
        [$vis, $vp] = ContractPolicy::actorScope('c');
        return $this->db->fetchAll("SELECT c.id, c.title, c.notice_deadline, c.expiration_date, c.counterparty_name, v.vendor_name,
                                           EXISTS (SELECT 1 FROM contract_notices l WHERE l.contract_id = c.id AND l.voided_at IS NULL
                                                     AND l.kind IN ('non_renewal', 'termination')) AS late
                                      FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                                     WHERE c.status = 'executed' AND c.renewal_decision = 'terminate' AND $vis
                                       AND COALESCE(c.notice_deadline, c.expiration_date) IS NOT NULL
                                       AND COALESCE(c.notice_deadline, c.expiration_date) <= :lim
                                       AND NOT EXISTS (SELECT 1 FROM contract_notices n WHERE n.contract_id = c.id AND n.voided_at IS NULL
                                                         AND n.kind IN ('non_renewal', 'termination')
                                                         AND n.sent_on <= COALESCE(n.deadline_then, c.notice_deadline, n.sent_on))
                                     ORDER BY COALESCE(c.notice_deadline, c.expiration_date) LIMIT 50",
                                   [':lim' => date('Y-m-d', strtotime('+' . max(0, $withinDays) . ' days'))] + $vp);
    }
}
