<?php
/**
 * Execution evidence: how each contract came to be Executed and how far that can be trusted.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every path into Executed records one row here: native signing (verified), a copy signed
 * elsewhere (verified, attested or accepted over a failed check), or an exception with a reason
 * that a second legal-side user reviews. Contracts executed before this existed are "unknown".
 */

class ContractExecutionService
{
    const SOURCES = ['native', 'external', 'exception', 'legacy'];
    const ASSURANCE = ['verified', 'attested', 'overridden', 'exception_pending', 'exception_reviewed', 'unknown', 'rescinded'];
    const REASON_MIN = 20;
    const REASON_MAX = 1000;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /** Assurance for a copy recorded as signed elsewhere, from the PDF check and any override. */
    public static function externalAssurance(string $service, string $verdict, string $override): string
    {
        if ($override !== '') return 'overridden';
        if (in_array($verdict, ['valid', 'valid_untrusted'], true)) return 'verified';
        return 'attested'; // wet ink, scans and services without a digital signature
    }

    /**
     * The separate facts behind one assurance level, so "verified" never hides that a certificate is not trusted:
     *   integrity  sealed (by this server) | intact | changed | failed | unreadable | no_signature | no_copy
     *   trust      internal (this server's seal) | trusted | untrusted | not_applicable
     *   review     none | override | pending | reviewed | rescinded
     * $verdict is what the signature check of the stored file said (ContractPdfSig), empty when there was none.
     */
    public static function facts(string $source, string $assurance, string $verdict): array
    {
        $integrity = ['valid' => 'intact', 'valid_untrusted' => 'intact', 'modified' => 'changed', 'invalid' => 'failed',
                      'unsupported' => 'unreadable', 'none' => 'no_signature'];
        if ($source === 'native') {
            $i = 'sealed'; $t = 'internal';
        } elseif ($source === 'external') {
            $i = $integrity[$verdict] ?? 'no_signature';
            $t = $verdict === 'valid' ? 'trusted' : ($verdict === 'valid_untrusted' ? 'untrusted' : 'not_applicable');
        } else {
            $i = 'no_copy'; $t = 'not_applicable';
        }
        $review = ['overridden' => 'override', 'exception_pending' => 'pending', 'exception_reviewed' => 'reviewed', 'rescinded' => 'rescinded'];
        return ['integrity' => $i, 'trust' => $t, 'review' => $review[$assurance] ?? 'none'];
    }

    /** Record evidence. Runs inside the caller's transaction; one row per signature request. */
    public function record(int $contractId, string $source, string $assurance, ?int $requestId, ?int $versionId,
                           string $sha256, string $reason, ?int $by): int
    {
        if (!in_array($source, self::SOURCES, true) || !in_array($assurance, self::ASSURANCE, true)) {
            throw new InvalidArgumentException('contracts.err_generic');
        }
        if ($requestId) {
            $have = $this->db->fetchOne("SELECT id FROM contract_execution_evidence WHERE signature_request_id = :r", [':r' => $requestId]);
            if ($have) return (int)$have['id'];
        }
        return (int)$this->db->insert('contract_execution_evidence', [
            'contract_id' => $contractId, 'source' => $source, 'assurance' => $assurance,
            'signature_request_id' => $requestId ?: null, 'version_id' => $versionId ?: null,
            'executed_sha256' => preg_match('/^[a-f0-9]{64}$/', $sha256) ? $sha256 : null,
            'reason' => mb_substr($reason, 0, self::REASON_MAX), 'recorded_by' => $by ?: null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** Pill class for an assurance level on the contract page. */
    public static function tone(string $assurance): string
    {
        if ($assurance === 'verified') return 'clm-good';
        return in_array($assurance, ['overridden', 'exception_pending', 'unknown', 'rescinded'], true) ? 'clm-warn' : '';
    }

    /** Validates the reason for marking a contract executed without a signed copy. */
    public static function exceptionReason(?string $reason): string
    {
        $r = trim(preg_replace('/\s+/u', ' ', (string)$reason));
        if (mb_strlen($r) < self::REASON_MIN) throw new RuntimeException('contracts.err_exec_reason');
        if (mb_strlen($r) > self::REASON_MAX) throw new InvalidArgumentException('contracts.err_ext_long');
        return $r;
    }

    /** The newest evidence row for a contract, with names, or null. */
    public function current(int $contractId): ?array
    {
        $r = $this->db->fetchOne(
            "SELECT e.*, v.version_no, u.full_name AS recorded_name, w.full_name AS reviewed_name, rq.full_name AS rescind_requested_name, rb.full_name AS rescinded_name,
                    sr.method AS request_method, sr.external_signed_on, sr.external_signers, sr.external_ref, sr.external_verdict
               FROM contract_execution_evidence e
               LEFT JOIN users rq ON rq.id = e.rescind_requested_by LEFT JOIN users rb ON rb.id = e.rescinded_by
               LEFT JOIN contract_signature_requests sr ON sr.id = e.signature_request_id
               LEFT JOIN contract_versions v ON v.id = e.version_id AND v.contract_id = e.contract_id
               LEFT JOIN users u ON u.id = e.recorded_by
               LEFT JOIN users w ON w.id = e.reviewed_by
              WHERE e.contract_id = :c ORDER BY e.id DESC LIMIT 1", [':c' => $contractId]);
        return $r ?: null;
    }

    /** Whether this user may review a pending exception: legal side, and not the person who recorded it. */
    public static function canReview(array $c, array $ev): bool
    {
        return ($ev['assurance'] ?? '') === 'exception_pending' && ContractService::isLegalSide($c)
            && (int)$c['uid'] > 0 && (int)$c['uid'] !== (int)($ev['recorded_by'] ?? 0);
    }

    /** A second legal-side user confirms an exception. The original reason and recorder stay as they were. */
    public function review(array $c, ContractService $svc, int $contractId, int $evidenceId, string $note): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!$svc->get($contractId)) throw new InvalidArgumentException('contracts.err_not_found');
        $note = mb_substr(trim(preg_replace('/\s+/u', ' ', $note)), 0, self::REASON_MAX);
        $this->db->beginTransaction();
        try {
            $ev = $this->db->fetchOne("SELECT * FROM contract_execution_evidence WHERE id = :id AND contract_id = :c FOR UPDATE",
                                      [':id' => $evidenceId, ':c' => $contractId]);
            if (!$ev) throw new InvalidArgumentException('contracts.err_not_found');
            if (($ev['assurance'] ?? '') !== 'exception_pending') throw new RuntimeException('contracts.err_exec_not_pending');
            if (!self::canReview($c, $ev)) throw new RuntimeException('contracts.err_exec_review_self');
            $this->db->query(
                "UPDATE contract_execution_evidence SET assurance = 'exception_reviewed', reviewed_by = :u, reviewed_at = :t, review_note = :n
                  WHERE id = :id AND assurance = 'exception_pending'",
                [':u' => (int)$c['uid'], ':t' => gmdate('Y-m-d H:i:s'), ':n' => $note, ':id' => $evidenceId]);
            $svc->logEvent($contractId, $c, 'execution_reviewed', ['evidence' => $evidenceId, 'note' => $note]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'] ?: null, 'contract_execution_reviewed', 'contracts', $contractId, ['new' => ['evidence' => $evidenceId]]);
    }

    /** True when no signed copy stands behind the contract's newest evidence: none, unknown, an exception, or rescinded. */
    public function lacksCopy(int $contractId): bool
    {
        $ev = $this->current($contractId);
        return !$ev || in_array($ev['assurance'], ['unknown', 'exception_pending', 'exception_reviewed', 'rescinded'], true);
    }

    private static function plainReason(string $reason): string
    {
        $r = trim(preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($r) < self::REASON_MIN || mb_strlen($r) > self::REASON_MAX) throw new InvalidArgumentException('contracts.err_exec_reason_short');
        return $r;
    }

    private function legalEvidence(array $c, ContractService $svc, int $contractId, int $evidenceId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c) || (int)$c['uid'] <= 0) throw new RuntimeException('contracts.err_denied');
        if (!$svc->get($contractId)) throw new InvalidArgumentException('contracts.err_not_found');
        $ev = $this->db->fetchOne("SELECT * FROM contract_execution_evidence WHERE id = :id AND contract_id = :c FOR UPDATE", [':id' => $evidenceId, ':c' => $contractId]);
        $new = $this->current($contractId);
        // Only the evidence in force can be corrected or rescinded.
        if (!$ev || !$new || (int)$new['id'] !== $evidenceId) throw new InvalidArgumentException('contracts.err_not_found');
        if ($ev['assurance'] === 'rescinded') throw new RuntimeException('contracts.err_exec_rescinded');
        return $ev;
    }

    /**
     * Correct what was typed in when a copy signed elsewhere was recorded: the signing date, the signers, the
     * reference. The file is never changed (a wrong file is a rescission). Old and new values go to the log.
     */
    public function correct(array $c, ContractService $svc, int $contractId, int $evidenceId, array $in, string $reason): void
    {
        $reason = self::plainReason($reason);
        $on = (string)($in['signed_on'] ?? '');
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $on) ? DateTime::createFromFormat('!Y-m-d', $on) : false;
        // Blank only when the date is recorded as unknown (checked below).
        if ($on !== '' && (!$d || $d->format('Y-m-d') !== $on || $on < '2000-01-01' || $on > date('Y-m-d'))) throw new InvalidArgumentException('contracts.err_ext_date');
        $signers = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($in['signers'] ?? ''))));
        $ref = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($in['reference'] ?? '')));
        if ($signers === '') throw new InvalidArgumentException('contracts.err_ext_signers');
        if (mb_strlen($ref) > 200 || mb_strlen($signers) > 1000) throw new InvalidArgumentException('contracts.err_ext_long');
        $this->db->beginTransaction();
        try {
            $ev = $this->legalEvidence($c, $svc, $contractId, $evidenceId);
            $r = $ev['signature_request_id'] ? $this->db->fetchOne("SELECT id, method, external_signed_on, external_signers, external_ref FROM contract_signature_requests
                                                                   WHERE id = :id AND contract_id = :c FOR UPDATE", [':id' => (int)$ev['signature_request_id'], ':c' => $contractId]) : null;
            if (!$r || $r['method'] !== 'external') throw new RuntimeException('contracts.err_exec_correct_kind');
            if ($on === '' && $r['external_signed_on'] !== null) throw new InvalidArgumentException('contracts.err_ext_date');
            $old = ['signed_on' => (string)$r['external_signed_on'], 'signers' => (string)$r['external_signers'], 'reference' => (string)$r['external_ref']];
            $new = ['signed_on' => $on, 'signers' => $signers, 'reference' => $ref];
            if ($old === $new) throw new InvalidArgumentException('contracts.err_exec_correct_same');
            $this->db->update('contract_signature_requests', ['external_signed_on' => $on === '' ? null : $on, 'external_signers' => $signers, 'external_ref' => $ref], 'id = :id', [':id' => (int)$r['id']]);
            $svc->logEvent($contractId, $c, 'execution_corrected', ['evidence' => $evidenceId, 'request' => (int)$r['id'], 'old' => $old, 'new' => $new, 'reason' => $reason]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_execution_corrected', 'contracts', $contractId, ['old' => $old, 'new' => $new + ['reason' => $reason]]);
    }

    /**
     * Rescission, step 1: a legal-side user says the recorded execution is wrong (wrong file, wrong contract, signed
     * by someone without authority) and why. Nothing changes until a second legal-side user confirms.
     */
    public function requestRescind(array $c, ContractService $svc, int $contractId, int $evidenceId, string $reason): void
    {
        $reason = self::plainReason($reason);
        $this->db->beginTransaction();
        try {
            $ev = $this->legalEvidence($c, $svc, $contractId, $evidenceId);
            if ($ev['rescind_requested_by'] !== null) throw new RuntimeException('contracts.err_exec_rescind_open');
            $this->db->update('contract_execution_evidence', ['rescind_reason' => $reason, 'rescind_requested_by' => (int)$c['uid'], 'rescind_requested_at' => gmdate('Y-m-d H:i:s')],
                              'id = :id', [':id' => $evidenceId]);
            $svc->logEvent($contractId, $c, 'execution_rescind_requested', ['evidence' => $evidenceId, 'reason' => $reason]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_execution_rescind_requested', 'contracts', $contractId, ['new' => ['evidence' => $evidenceId, 'reason' => $reason]]);
    }

    /** Step 2: another legal-side user confirms, or anyone on the legal side drops the request. */
    public function decideRescind(array $c, ContractService $svc, int $contractId, int $evidenceId, bool $confirm): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $ev = $this->legalEvidence($c, $svc, $contractId, $evidenceId);
            if ($ev['rescind_requested_by'] === null) throw new RuntimeException('contracts.err_exec_rescind_none');
            if (!$confirm) {
                $this->db->update('contract_execution_evidence', ['rescind_reason' => '', 'rescind_requested_by' => null, 'rescind_requested_at' => null], 'id = :id', [':id' => $evidenceId]);
                $svc->logEvent($contractId, $c, 'execution_rescind_dropped', ['evidence' => $evidenceId, 'reason' => (string)$ev['rescind_reason']]);
            } else {
                if ((int)$ev['rescind_requested_by'] === (int)$c['uid']) throw new RuntimeException('contracts.err_exec_rescind_self');
                $now = gmdate('Y-m-d H:i:s');
                $this->db->update('contract_execution_evidence', ['assurance' => 'rescinded', 'rescinded_by' => (int)$c['uid'], 'rescinded_at' => $now], 'id = :id', [':id' => $evidenceId]);
                // The signed copy stays on file, marked as no longer the executed copy.
                if ($ev['signature_request_id']) {
                    $this->db->query("UPDATE contract_signature_requests SET status = 'voided', voided_at = :n, voided_by = :u, void_reason = :r WHERE id = :id AND status = 'completed'",
                                     [':n' => $now, ':u' => (int)$c['uid'], ':r' => mb_substr('Execution rescinded: ' . $ev['rescind_reason'], 0, 1000), ':id' => (int)$ev['signature_request_id']]);
                }
                $k = $this->db->fetchOne("SELECT status, signature_version_id FROM contracts WHERE id = :id", [':id' => $contractId]);
                $svc->logEvent($contractId, $c, 'execution_rescinded', ['evidence' => $evidenceId, 'reason' => (string)$ev['rescind_reason'], 'requested_by' => (int)$ev['rescind_requested_by']]);
                // An executed contract goes back to negotiation, unlocked. An expired or terminated one keeps its status.
                if ($k['status'] === 'executed') {
                    $this->db->update('contracts', ['status' => 'negotiation', 'status_changed_at' => $now, 'signature_version_id' => null], 'id = :id', [':id' => $contractId]);
                    $svc->logEvent($contractId, $c, 'status_changed', ['from' => 'executed', 'to' => 'negotiation', 'by' => 'rescission', 'unlocked_version_id' => (int)$k['signature_version_id']]);
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], $confirm ? 'contract_execution_rescinded' : 'contract_execution_rescind_dropped', 'contracts', $contractId, ['new' => ['evidence' => $evidenceId]]);
    }

    /** Counts by assurance for executed and expired contracts (newest row per contract; none = unknown). */
    public function summary(): array
    {
        [$vis, $vp] = ContractPolicy::actorScope('c');
        $rows = $this->db->fetchAll(
            "SELECT COALESCE(e.assurance, 'unknown') a, COUNT(*) n FROM contracts c
               LEFT JOIN contract_execution_evidence e ON e.id = (SELECT MAX(x.id) FROM contract_execution_evidence x WHERE x.contract_id = c.id)
              WHERE c.status IN ('executed', 'expired') AND $vis GROUP BY a", $vp);
        $out = array_fill_keys(self::ASSURANCE, 0);
        foreach ($rows as $r) $out[$r['a']] = (int)$r['n'];
        return $out;
    }
}
