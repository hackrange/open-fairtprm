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
    const ASSURANCE = ['verified', 'attested', 'overridden', 'exception_pending', 'exception_reviewed', 'unknown'];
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
        return in_array($assurance, ['overridden', 'exception_pending', 'unknown'], true) ? 'clm-warn' : '';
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
            "SELECT e.*, v.version_no, u.full_name AS recorded_name, w.full_name AS reviewed_name
               FROM contract_execution_evidence e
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
