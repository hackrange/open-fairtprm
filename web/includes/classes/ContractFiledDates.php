<?php
/**
 * One expiration date for Legal and Procurement.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A signed contract filed with the vendor (vendor_documents, linked through
 * contract_signature_requests.vendor_document_id) carries a copy of the CLM
 * expiration date. The CLM contract is the record: when its term changes
 * (details edited, auto-renewed) the filed copy follows, and the change is
 * logged on the contract. report() lists where the two still disagree,
 * read-only; syncAll() brings linked copies in line on request.
 */
class ContractFiledDates
{
    private Database $db;
    private ContractService $svc;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    /**
     * Point the filed copies of one contract at its current expiration date. Runs inside the
     * caller's transaction. Returns the documents changed: [[id, from, to], ...].
     */
    public function sync(array $c, int $contractId, string $why): array
    {
        $rows = $this->db->fetchAll("SELECT vd.id, vd.contract_expiration_date AS doc_exp, c.expiration_date AS clm_exp
                                       FROM contract_signature_requests s
                                       JOIN contracts c ON c.id = s.contract_id
                                       JOIN vendor_documents vd ON vd.id = s.vendor_document_id
                                      WHERE s.contract_id = :c AND NOT (vd.contract_expiration_date <=> c.expiration_date)
                                      FOR UPDATE", [':c' => $contractId]);
        $done = [];
        foreach ($rows as $r) {
            $this->db->update('vendor_documents', ['contract_expiration_date' => $r['clm_exp']], 'id = :id', [':id' => (int)$r['id']]);
            $done[] = ['id' => (int)$r['id'], 'from' => $r['doc_exp'], 'to' => $r['clm_exp']];
        }
        if ($done) {
            $this->svc->logEvent($contractId, $c, 'filed_dates_synced', ['why' => $why, 'documents' => $done]);
            foreach ($done as $d) {
                Auth::recordEvent($c['uid'] ?: null, 'vendor_document_expiration_synced', 'vendor_documents', $d['id'],
                                  ['old' => ['contract_expiration_date' => $d['from']], 'new' => ['contract_expiration_date' => $d['to'], 'contract_id' => $contractId]]);
            }
        }
        return $done;
    }

    /**
     * Where Legal's and Procurement's dates disagree. Read-only.
     *  linked:   filed copies of a CLM contract whose date differs, or that are still active after the
     *            contract was terminated.
     *  unlinked: active contract documents of a vendor that has an executed CLM contract, filed by hand
     *            (not from the contract). They may be the same agreement under two dates, or another one.
     */
    public function report(int $limit = 200): array
    {
        $lim = max(1, min(500, $limit));
        // Restricted contracts the reader may not open are left out of both lists.
        [$w1, $p1] = ContractPolicy::actorScope('c');
        [$w2, $p2] = ContractPolicy::actorScope('c');
        $linked = $this->db->fetchAll("SELECT c.id AS contract_id, c.title, c.status, c.expiration_date AS clm_exp,
                                              vd.id AS doc_id, vd.contract_name, vd.contract_expiration_date AS doc_exp, vd.is_active,
                                              vd.vendor_request_id, v.vendor_name
                                         FROM contract_signature_requests s
                                         JOIN contracts c ON c.id = s.contract_id
                                         JOIN vendor_documents vd ON vd.id = s.vendor_document_id
                                         LEFT JOIN vendor_onboarding_requests v ON v.id = vd.vendor_request_id
                                        WHERE (NOT (vd.contract_expiration_date <=> c.expiration_date)
                                               OR (c.status = 'terminated' AND vd.is_active = 1)) AND $w1
                                        ORDER BY c.expiration_date IS NULL, c.expiration_date, c.id LIMIT $lim", $p1);
        foreach ($linked as &$r) {
            $r['issue'] = (string)$r['doc_exp'] !== (string)$r['clm_exp'] ? 'date_differs' : 'ended_still_active';
        }
        unset($r);
        // A document of another known type (an NDA beside an MSA) is another agreement, not a second copy of this one.
        if (!class_exists('ContractSignatureService')) require_once __DIR__ . '/ContractSignatureService.php';
        $case = '';
        foreach (ContractSignatureService::VENDOR_DOC_TYPES as $k => $name) {
            if ($k === 'other') continue;
            $case .= " WHEN :k_$k THEN :n_$k";
            $p2[":k_$k"] = $k; $p2[":n_$k"] = $name;
        }
        $unlinked = $this->db->fetchAll("SELECT c.id AS contract_id, c.title, c.status, c.expiration_date AS clm_exp,
                                                vd.id AS doc_id, vd.contract_name, vd.contract_expiration_date AS doc_exp, vd.is_active,
                                                vd.vendor_request_id, v.vendor_name
                                           FROM vendor_documents vd
                                           JOIN contracts c ON c.vendor_request_id = vd.vendor_request_id AND c.status = 'executed'
                                           LEFT JOIN vendor_onboarding_requests v ON v.id = vd.vendor_request_id
                                          WHERE vd.document_type = 'contract' AND vd.is_active = 1 AND $w2
                                            AND (COALESCE(vd.contract_type, '') IN ('', 'Other') OR LOWER(REPLACE(vd.contract_type, ' ', '_')) = c.contract_type
                                                 OR vd.contract_type = CASE c.contract_type$case ELSE vd.contract_type END)
                                            AND NOT EXISTS (SELECT 1 FROM contract_signature_requests s WHERE s.vendor_document_id = vd.id)
                                          ORDER BY v.vendor_name, vd.contract_expiration_date LIMIT $lim", $p2);
        foreach ($unlinked as &$r) $r['issue'] = (string)$r['doc_exp'] === (string)$r['clm_exp'] ? 'unlinked_same' : 'unlinked_differs';
        unset($r);
        return ['linked' => $linked, 'unlinked' => $unlinked];
    }

    /** Legal side: bring every linked copy whose date differs in line with its contract. Returns documents changed. */
    public function syncAll(array $c): int
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!ContractService::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        [$w, $p] = ContractPolicy::scope($c, 'c', true);
        $ids = array_map('intval', array_column($this->db->fetchAll("SELECT DISTINCT s.contract_id
                  FROM contract_signature_requests s JOIN contracts c ON c.id = s.contract_id
                  JOIN vendor_documents vd ON vd.id = s.vendor_document_id
                 WHERE NOT (vd.contract_expiration_date <=> c.expiration_date) AND $w", $p), 'contract_id'));
        $n = 0;
        foreach ($ids as $cid) {
            $this->db->beginFresh('contracts', $cid);
            try {
                $n += count($this->sync($c, $cid, 'reconciled'));
                $this->db->commit();
            } catch (Throwable $e) {
                $this->db->rollback();
                throw $e;
            }
        }
        return $n;
    }

    /**
     * SQL condition for the procurement expiry job: true for a filed copy whose CLM contract is executed and
     * tracked by CLM renewal alerts, so the vendor does not get two reminders for one agreement.
     */
    public static function handledByClmSql(string $docAlias): string
    {
        return "EXISTS (SELECT 1 FROM contract_signature_requests s_clm JOIN contracts c_clm ON c_clm.id = s_clm.contract_id
                         WHERE s_clm.vendor_document_id = {$docAlias}.id AND c_clm.status = 'executed')";
    }
}
