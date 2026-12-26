<?php
/**
 * ContractImportService: running a confirmed batch. The page only queues it; the import job (cron/clm-import.php,
 * every minute) creates the contracts as the person who confirmed, with that person's roles read again from the
 * database. Each row goes through the services of the contract page: create, renewal terms (external reference,
 * parent), the file as version 1, recorded as signed elsewhere (signature check, evidence, filed with the vendor),
 * then the status and the restriction. A row that fails keeps its reason; the contract made so far stays, as every
 * contract does, and says on its activity log that it came from this import.
 */
trait ContractImportRun
{
    /** Confirm a previewed batch: its ready rows are imported by the import job, as $c. */
    public function queue(array $c, int $batchId): void
    {
        $this->must($c);
        $this->recount($batchId);
        $b = $this->batchFor($c, $batchId);
        if (!$b || $b['status'] !== 'preview') throw new RuntimeException('contracts.imp_err_state');
        foreach ($this->db->fetchAll("SELECT fields FROM contract_import_rows WHERE batch_id = :b AND status = 'ready'", [':b' => $batchId]) as $r) {
            if ((json_decode((string)$r['fields'], true)['rules'] ?? 0) !== self::RULES) throw new RuntimeException('contracts.imp_err_rules');
        }
        if ((int)$b['ready_count'] === 0) throw new RuntimeException('contracts.imp_err_none_ready');
        $st = $this->db->query("UPDATE contract_import_batches SET status = 'queued', imported_by = :u, imported_at = :t WHERE id = :b AND status = 'preview' AND created_by = :c",
                               [':u' => (int)$c['uid'], ':t' => gmdate('Y-m-d H:i:s'), ':b' => $batchId, ':c' => (int)$c['uid']]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.imp_err_state');
        // Rows that were not ready are not imported: their files are not kept.
        $this->db->query("UPDATE contract_import_rows SET staged_data = NULL WHERE batch_id = :b AND status <> 'ready'", [':b' => $batchId]);
        Auth::recordEvent((int)$c['uid'], 'contract_import_confirm', 'contract_import_batches', $batchId, ['new' => ['ready' => (int)$b['ready_count']]]);
    }

    /** The import job: queued batches, oldest first, until $seconds have passed. Returns counts. */
    public function processQueue(int $seconds = 50): array
    {
        $out = ['batches' => 0, 'imported' => 0, 'failed' => 0, 'errors' => []];
        if (!ContractService::enabled()) return $out;
        $until = time() + $seconds;
        foreach ($this->db->fetchAll("SELECT id FROM contract_import_batches WHERE status = 'queued' ORDER BY id LIMIT 20") as $b) {
            if (time() >= $until) break;
            $out['batches']++;
            $r = $this->runBatch((int)$b['id'], $until);
            $out['imported'] += $r['imported']; $out['failed'] += $r['failed'];
            if ($r['error'] !== '') $out['errors'][] = 'batch ' . (int)$b['id'] . ': ' . $r['error'];
        }
        return $out;
    }

    private function runBatch(int $batchId, int $until): array
    {
        $res = ['imported' => 0, 'failed' => 0, 'error' => ''];
        $b = $this->batch($batchId);
        if (!$b || $b['status'] !== 'queued') return $res;
        $c = ContractAccessService::ctxOf($this->db, (int)$b['imported_by']);
        if ($c) $c += ['ip' => '', 'listed' => false];
        // The person who confirmed may have lost the right since: nothing is created for them then.
        if (!$c || !self::mayImport($c)) {
            $this->db->query("UPDATE contract_import_rows SET status = 'failed', message = 'contracts.imp_err_importer', staged_data = NULL
                               WHERE batch_id = :b AND status = 'ready'", [':b' => $batchId]);
            $this->finishBatch($batchId);
            $res['error'] = 'the person who confirmed may no longer import';
            return $res;
        }
        ContractPolicy::setActor($c);
        $made = [];
        foreach ($this->db->fetchAll("SELECT r.external_ref, r.contract_id FROM (SELECT JSON_UNQUOTE(JSON_EXTRACT(fields, '$.external_ref')) external_ref, contract_id
                                        FROM contract_import_rows WHERE batch_id = :b AND status = 'imported') r", [':b' => $batchId]) as $m) {
            if ((string)$m['external_ref'] !== '') $made[(string)$m['external_ref']] = (int)$m['contract_id'];
        }
        // Parents first: a row whose parent is in this batch waits until the parent is done.
        $todo = $this->db->fetchAll("SELECT id, row_no, fields FROM contract_import_rows WHERE batch_id = :b AND status = 'ready' ORDER BY row_no", [':b' => $batchId]);
        $todo = array_map(fn($r) => $r + ['f' => json_decode((string)$r['fields'], true) ?: []], $todo);
        $inBatch = [];
        foreach ($todo as $r) if ($r['f']['external_ref'] !== '') $inBatch[$r['f']['external_ref']] = true;
        while ($todo && time() < $until) {
            $progress = false;
            foreach ($todo as $i => $r) {
                $p = (string)$r['f']['parent_external_ref'];
                if ($p !== '' && isset($inBatch[$p]) && !isset($made[$p])) continue;
                unset($todo[$i]);
                $progress = true;
                $cid = $this->importRow($c, $batchId, (int)$r['id'], (int)$r['row_no'], $r['f'], $made);
                if ($cid) { $res['imported']++; if ($r['f']['external_ref'] !== '') $made[$r['f']['external_ref']] = $cid; }
                else { $res['failed']++; unset($inBatch[(string)$r['f']['external_ref']]); }
                if (time() >= $until) break;
            }
            if (!$progress) break;
        }
        // Rows whose parent in this batch failed can never be made.
        foreach ($todo as $r) {
            $p = (string)$r['f']['parent_external_ref'];
            if ($p !== '' && !isset($inBatch[$p]) && !isset($made[$p])) {
                $this->db->query("UPDATE contract_import_rows SET status = 'failed', message = 'contracts.imp_err_parent_failed', staged_data = NULL WHERE id = :r",
                                 [':r' => (int)$r['id']]);
                $res['failed']++;
            }
        }
        $left = (int)$this->db->fetchOne("SELECT COUNT(*) n FROM contract_import_rows WHERE batch_id = :b AND status = 'ready'", [':b' => $batchId])['n'];
        if ($left === 0) $this->finishBatch($batchId); else $this->recount($batchId);
        return $res;
    }

    private function finishBatch(int $batchId): void
    {
        $this->db->query("UPDATE contract_import_batches SET status = 'imported' WHERE id = :b AND status = 'queued'", [':b' => $batchId]);
        $this->recount($batchId);
    }

    /** One row; returns the contract id, or 0 when it failed (the reason is kept on the row). */
    private function importRow(array $c, int $batchId, int $rowId, int $rowNo, array $f, array $made): int
    {
        $row = $this->db->fetchOne("SELECT vendor_request_id, vendor_match, file_name, staged_data FROM contract_import_rows WHERE id = :r AND status = 'ready'", [':r' => $rowId]);
        if (!$row) return 0;
        $tag = 'import #' . $batchId . ', row ' . $rowNo;
        $cid = 0;
        $tmp = null;
        try {
            if (($f['rules'] ?? 0) !== self::RULES) throw new RuntimeException('contracts.imp_err_rules');
            $vendor = (int)$row['vendor_request_id'];
            $party = $f['counterparty_name'];
            if ($party === '' && $vendor) $party = (string)($this->db->fetchOne("SELECT vendor_name FROM vendor_onboarding_requests WHERE id = :v", [':v' => $vendor])['vendor_name'] ?? '');
            $cid = $this->svc->create($c, ['title' => $f['title'], 'contract_type' => $f['contract_type'], 'vendor_request_id' => $vendor,
                'counterparty_name' => $party, 'contract_value' => $f['contract_value'], 'currency' => $f['currency'],
                'effective_date' => $f['effective_date'], 'expiration_date' => $f['expiration_date'], 'description' => $f['description'],
                'legal_owner_id' => (int)$f['legal_owner_id']]);
            // Inactive until the importer activates it: in no list, count, job or API until then (ContractPolicy).
            $this->db->query("UPDATE contracts SET inactive = 1 WHERE id = :k", [':k' => $cid]);
            $this->db->query("UPDATE contract_import_rows SET contract_id = :k WHERE id = :r", [':k' => $cid, ':r' => $rowId]);
            $parent = 0;
            if ($f['parent_external_ref'] !== '') {
                $parent = $made[$f['parent_external_ref']] ?? (int)($this->db->fetchOne("SELECT id FROM contracts WHERE external_ref = :x", [':x' => $f['parent_external_ref']])['id'] ?? 0);
                if (!$parent) throw new InvalidArgumentException('contracts.imp_err_parent_failed');
            }
            (new ContractRenewalService($this->db, $this->svc))->updateTerms($c, $cid, ['renewal_type' => $f['renewal_type'],
                'renewal_term_months' => $f['renewal_term_months'], 'notice_period_days' => $f['notice_period_days'],
                'procurement_owner_id' => (int)$f['procurement_owner_id'], 'parent_contract_id' => $parent, 'external_ref' => $f['external_ref']]);
            $sha = '';
            if ($row['staged_data'] !== null) {
                $bytes = (string)$this->enc()->decryptRaw($row['staged_data']);
                $tmp = tempnam(sys_get_temp_dir(), 'cimp');
                file_put_contents($tmp, $bytes);
                $sha = hash('sha256', $bytes);
                $this->svc->addVersion($c, $cid, $tmp, (string)$row['file_name'], 'internal', null, 'Executed copy imported from a legacy system (' . $tag . ')');
                (new ContractSignatureService($this->db, $this->svc))->recordExternal($c, $cid, $tmp, (string)$row['file_name'], [
                    'service' => $f['signing_service'], 'reference' => $f['signature_reference'], 'signed_on' => $f['signed_date'] === self::UNKNOWN ? '' : $f['signed_date'],
                    'signed_unknown' => $f['signed_date'] === self::UNKNOWN,
                    'signers' => $f['signed_by'] !== '' ? $f['signed_by'] : self::SIGNERS_DEFAULT,
                    'note' => 'Imported from a legacy system (' . $tag . ')', 'override' => $f['override_reason']]);
            } else {
                $this->executedWithoutCopy($c, $cid, $tag);
            }
            if ($f['status'] !== 'executed') $this->svc->changeStatus($c, $cid, $f['status'], null, 'Imported as ' . $f['status'] . ' (' . $tag . ')');
            if ($f['restricted']) (new ContractAccessService($this->db, $this->svc))->restrict($c, $cid, 'Restricted when imported from a legacy system (' . $tag . ')');
            $this->svc->logEvent($cid, $c, 'imported', ['batch' => $batchId, 'row' => $rowNo, 'external_ref' => $f['external_ref'],
                'vendor_match' => (string)$row['vendor_match'], 'sha256' => $sha, 'status' => $f['status'], 'answered' => $f['answered'] ?? []]);
            $this->db->query("UPDATE contract_import_rows SET status = 'imported', staged_data = NULL, message = '' WHERE id = :r", [':r' => $rowId]);
            return $cid;
        } catch (Throwable $e) {
            $m = $e->getMessage();
            if ($e instanceof ContractExternalCheck) $m = 'contracts.imp_err_signature_run';
            if (!str_starts_with($m, 'contracts.')) { error_log('contract import row ' . $rowId . ': ' . $m); $m = 'contracts.err_generic'; }
            $this->db->query("UPDATE contract_import_rows SET status = 'failed', message = :m, staged_data = NULL WHERE id = :r", [':m' => mb_substr($m, 0, 255), ':r' => $rowId]);
            // The half-made contract goes (it was never active); its record says why.
            if ($cid) (new ContractDeletionService($this->db, $this->svc))->purgeFailedImport($cid, 'Import #' . $batchId . ', row ' . $rowNo . ' failed: ' . $m);
            return 0;
        } finally {
            if ($tmp) @unlink($tmp);
        }
    }

    /** Executed with no signed copy on record (the legacy system had none): evidence 'legacy'; a copy can be added later. */
    private function executedWithoutCopy(array $c, int $cid, string $tag): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $this->db->update('contracts', ['status' => 'executed', 'status_changed_at' => $now], 'id = :id', [':id' => $cid]);
            $this->svc->logEvent($cid, $c, 'status_changed', ['from' => 'intake', 'to' => 'executed', 'by' => 'import', 'note' => $tag]);
            (new ContractExecutionService($this->db))->record($cid, 'legacy', 'unknown', null, null, '',
                'Imported from a legacy system without a signed copy (' . $tag . ')', (int)$c['uid'] ?: null);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
