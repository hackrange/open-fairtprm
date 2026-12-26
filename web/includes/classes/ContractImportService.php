<?php
/**
 * Import of executed contracts from a legacy system (Contract Lifecycle Management).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * An upload is a ZIP holding contracts.csv and the contract files, or a CSV alone whose file column holds https
 * URLs. Nothing is created from an upload until a person who manages contracts has seen the preview and confirmed
 * it: preview() checks every row (fields, vendor match, the file, its malware scan and its digital signatures) and
 * keeps each file encrypted in the database; run() then creates each ready row through the same services a person
 * uses on the contract page, so the same rules, events and audit entries apply. A contract is never deleted here
 * (no contract ever is): a batch that is not wanted is discarded before it runs, and importing the same file again
 * skips every row whose legacy reference (external_ref) is already on a contract.
 *
 * Every contract needs a start and an end date (an evergreen contract has no end date). Dates: ContractImportDates.
 *
 * Nothing is assumed for a blank start or end date, currency (of a contract with a value), renewal type, status, access or date
 * signed: the row waits until the person who uploaded it answers in the preview (settle()).
 *
 * Vendor match, first key that is filled in: vendor_id (FairTPRM vendor ID), erp_supplier_id, vendor_domain (also
 * a vendor's sister domains), vendor_name (exact, case and spacing ignored). Two or more vendors for the same key, or keys
 * that point to different vendors:
 * the row waits for a person to choose. No vendor: the row is imported with its counterparty name only.
 */
require_once __DIR__ . '/ContractImport/Reader.php';
require_once __DIR__ . '/ContractImport/Check.php';
require_once __DIR__ . '/ContractImport/Run.php';
require_once __DIR__ . '/ContractImport/Template.php';
require_once __DIR__ . '/ContractImport/Activate.php';
require_once __DIR__ . '/ContractImport/Attribution.php';
require_once __DIR__ . '/ContractImport/Settle.php';
require_once __DIR__ . '/ContractImport/Dates.php';

class ContractImportService
{
    use ContractImportReader, ContractImportCheck, ContractImportRun, ContractImportTemplate, ContractImportActivate, ContractImportAttribution,
        ContractImportSettle, ContractImportDates;

    // Auto Attribution: rows per click, rows per AI call, characters of contract text, candidate vendors per row.
    const ATTRIBUTE_MAX = 20;
    const ATTRIBUTE_BATCH = 8;
    const ATTRIBUTE_TEXT = 3000;
    const ATTRIBUTE_SHORTLIST = 15;
    const MAX_ROWS = 500;
    const MAX_CSV_BYTES = 5 * 1024 * 1024;
    // Files of one batch together, as stored for the preview (each file at most ContractService::MAX_BYTES).
    const MAX_BATCH_BYTES = 1024 * 1024 * 1024;
    const CSV_NAME = 'contracts.csv';
    /** The number an approved vendor has until procurement gives it one (VendorStatus::PLACEHOLDER_VENDOR_ID). */
    const NO_VENDOR_ID = '99999';
    // Columns, in the order of the template. Only title is required; see the README in the template.
    const COLUMNS = ['external_ref', 'title', 'contract_type', 'vendor_id', 'erp_supplier_id', 'vendor_domain', 'vendor_name',
        'counterparty_name', 'effective_date', 'expiration_date', 'status', 'contract_value', 'currency', 'renewal_type',
        'renewal_term_months', 'notice_period_days', 'legal_owner_email', 'procurement_owner_email', 'parent_external_ref',
        'restricted', 'description', 'file', 'signed_date', 'signed_by', 'signing_service', 'signature_reference', 'override_reason'];
    // How dates such as 3/4/2027 are written in a file: month first or day first.
    const DATE_ORDERS = ['mdy', 'dmy'];
    // signed_date of a contract whose date signed nobody knows.
    const UNKNOWN = 'unknown';
    // Rows checked under older rules (which assumed blank facts) are not imported: the file is uploaded again.
    const RULES = 2;
    const STATUSES = ['executed', 'expired', 'terminated'];
    // Stored on a contract imported without a list of signers.
    const SIGNERS_DEFAULT = 'Not recorded in the legacy system';

    private Database $db;
    private ContractService $svc;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?: Database::getInstance();
        $this->svc = $svc ?: new ContractService($this->db);
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    /** May import: someone who manages contracts, acting as themselves (never read only, never the API). */
    public static function mayImport(array $c): bool
    {
        return ContractService::enabled() && empty($c['api']) && empty($c['read_only']) && !empty($c['uid']) && ContractService::isLegalSide($c);
    }

    private function must(array $c): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::mayImport($c)) throw new RuntimeException('contracts.err_denied');
    }

    /**
     * Check an upload and keep it as a batch to preview. $path: the uploaded file; $name: its name as uploaded.
     * $dateOrder: how 3/4/2027 is meant, one of DATE_ORDERS, or '' when nobody said.
     * Returns the batch id. Errors of the whole upload (not a ZIP or CSV, no contracts.csv, too many rows, no title
     * column) are thrown; errors of single rows are kept on the rows.
     */
    public function preview(array $c, string $path, string $name, string $dateOrder = ''): int
    {
        $this->must($c);
        if (!in_array($dateOrder, self::DATE_ORDERS, true)) $dateOrder = '';
        $name = mb_substr(basename(str_replace(["\0", '\\'], ['', '/'], $name)), 0, 255) ?: 'upload';
        $src = $this->openUpload($path, $name);
        try {
            [$head, $rows, $unknown] = $this->parseCsv($src['csv']);
            $checked = $this->checkRows($c, $rows, $src, $dateOrder);
        } finally {
            if ($src['zip']) $src['zip']->close();
        }
        $ready = count(array_filter($checked, fn($r) => $r['status'] === 'ready'));
        $this->db->beginTransaction();
        try {
            $bid = (int)$this->db->insert('contract_import_batches', [
                'file_name' => $name, 'file_sha256' => (string)hash_file('sha256', $path), 'status' => 'preview',
                'row_count' => count($checked), 'ready_count' => $ready, 'created_by' => (int)$c['uid'], 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            foreach ($checked as $r) {
                $this->db->insert('contract_import_rows', [
                    'batch_id' => $bid, 'row_no' => $r['row_no'], 'status' => $r['status'],
                    'fields' => json_encode($r['fields'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    'errors' => json_encode($r['errors'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    'vendor_request_id' => $r['vendor_request_id'], 'vendor_match' => $r['vendor_match'],
                    'vendor_candidates' => json_encode($r['vendor_candidates']),
                    'file_name' => mb_substr($r['file_name'], 0, 255), 'file_sha256' => $r['file_sha256'], 'file_size' => $r['file_size'],
                    'signature_verdict' => $r['signature_verdict'],
                    'staged_data' => $r['bytes'] !== null ? $this->enc()->encryptRaw($r['bytes']) : null,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_import_preview', 'contract_import_batches', $bid,
            ['new' => ['file' => $name, 'rows' => count($checked), 'ready' => $ready, 'date_order' => $dateOrder, 'ignored_columns' => $unknown]]);
        return $bid;
    }

    /** A batch, or null. Every person who may import sees every batch (the contracts it made follow their own rules). */
    public function batch(int $id): ?array
    {
        return $this->db->fetchOne("SELECT b.*, u.full_name AS created_by_name, i.full_name AS imported_by_name FROM contract_import_batches b
                LEFT JOIN users u ON u.id = b.created_by LEFT JOIN users i ON i.id = b.imported_by WHERE b.id = :id", [':id' => $id]) ?: null;
    }

    /**
     * A batch for the person who uploaded it, or null. Its rows hold everything the file said, restricted contracts
     * included, so nobody else opens or changes it; others see it only in the list of recent imports.
     */
    public function batchFor(array $c, int $id): ?array
    {
        $b = $this->batch($id);
        return $b && self::mayImport($c) && (int)$b['created_by'] === (int)$c['uid'] ? $b : null;
    }

    /** The rows of a batch, decoded, without file data. Titles of contracts made are shown only to people who may open them. */
    public function rows(array $c, int $batchId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT r.id, r.row_no, r.status, r.fields, r.errors, r.vendor_request_id, r.vendor_match, r.vendor_candidates,
                    r.file_name, r.file_sha256, r.file_size, r.signature_verdict, r.contract_id, r.message, v.vendor_name,
                    r.proposed_vendor_id, r.proposal, pv.vendor_name AS proposed_name, pv.status AS proposed_status,
                    k.id AS k_id, k.restricted AS k_r, k.legal_owner_id AS k_o, k.inactive AS k_in, k.requested_by AS k_rb
               FROM contract_import_rows r LEFT JOIN vendor_onboarding_requests v ON v.id = r.vendor_request_id
               LEFT JOIN vendor_onboarding_requests pv ON pv.id = r.proposed_vendor_id
               LEFT JOIN contracts k ON k.id = r.contract_id WHERE r.batch_id = :b ORDER BY r.row_no", [':b' => $batchId]) as $r) {
            $r['fields'] = json_decode((string)$r['fields'], true) ?: [];
            $r['errors'] = json_decode((string)$r['errors'], true) ?: [];
            $r['vendor_candidates'] = array_map('intval', json_decode((string)$r['vendor_candidates'], true) ?: []);
            $r['contract_visible'] = $r['k_id'] !== null && ContractPolicy::sees($this->db, $c, ['id' => (int)$r['k_id'], 'restricted' => (int)$r['k_r'],
                'legal_owner_id' => $r['k_o'], 'inactive' => (int)$r['k_in'], 'requested_by' => (int)$r['k_rb']]);
            $r['contract_inactive'] = $r['k_id'] !== null && (int)$r['k_in'] === 1;
            $r['proposal'] = json_decode((string)$r['proposal'], true) ?: null;
            unset($r['k_id'], $r['k_r'], $r['k_o'], $r['k_in'], $r['k_rb']);
            $out[] = $r;
        }
        return $out;
    }

    /** Recent batches, newest first. */
    public function batches(int $limit = 20): array
    {
        return $this->db->fetchAll("SELECT b.id, b.created_by, b.file_name, b.status, b.row_count, b.ready_count, b.imported_count, b.created_at, b.imported_at,
                u.full_name AS created_by_name FROM contract_import_batches b LEFT JOIN users u ON u.id = b.created_by
              ORDER BY b.id DESC LIMIT " . max(1, min(200, $limit)));
    }

    /** Vendor names for the choice on an ambiguous row: id => name. */
    public function vendorNames(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) return [];
        $out = [];
        foreach ($this->db->fetchAll("SELECT id, vendor_name, vendor_domain FROM vendor_onboarding_requests WHERE id IN (" . implode(',', $ids) . ")") as $v) {
            $out[(int)$v['id']] = trim((string)$v['vendor_name'] . ((string)$v['vendor_domain'] !== '' ? ' (' . $v['vendor_domain'] . ')' : ''));
        }
        return $out;
    }

    /**
     * Choose the vendor of a row whose vendor matched more than one (or link none: $vendorId 0). Only a vendor
     * of that row's candidates may be chosen.
     */
    public function chooseVendor(array $c, int $batchId, int $rowId, int $vendorId): void
    {
        $this->must($c);
        $b = $this->batchFor($c, $batchId);
        if (!$b || $b['status'] !== 'preview') throw new RuntimeException('contracts.imp_err_state');
        $r = $this->db->fetchOne("SELECT id, fields, errors, vendor_match, vendor_candidates FROM contract_import_rows WHERE id = :r AND batch_id = :b",
                                 [':r' => $rowId, ':b' => $batchId]);
        if (!$r || !in_array($r['vendor_match'], ['ambiguous', 'chosen'], true)) throw new InvalidArgumentException('contracts.imp_err_row');
        $cand = array_map('intval', json_decode((string)$r['vendor_candidates'], true) ?: []);
        if ($vendorId !== 0 && !in_array($vendorId, $cand, true)) throw new InvalidArgumentException('contracts.imp_err_row');
        $fields = json_decode((string)$r['fields'], true) ?: [];
        $errors = array_values(array_filter(json_decode((string)$r['errors'], true) ?: [], fn($e) => ($e[0] ?? '') !== 'imp_err_vendor_choose'));
        // No vendor chosen: the row needs a counterparty name of its own.
        if ($vendorId === 0 && trim((string)($fields['counterparty_name'] ?? '')) === '') $errors[] = ['imp_err_party'];
        if ($vendorId !== 0 && trim((string)($fields['counterparty_name'] ?? '')) === '') {
            $errors = array_values(array_filter($errors, fn($e) => ($e[0] ?? '') !== 'imp_err_party'));
        }
        $this->db->query("UPDATE contract_import_rows SET vendor_request_id = :v, vendor_match = 'chosen', errors = :e, status = :s WHERE id = :r",
            [':v' => $vendorId ?: null, ':e' => json_encode($errors, JSON_UNESCAPED_UNICODE), ':s' => $errors ? 'error' : 'ready', ':r' => $rowId]);
        $this->recount($batchId);
        Auth::recordEvent((int)$c['uid'], 'contract_import_vendor_chosen', 'contract_import_batches', $batchId, ['new' => ['row' => $rowId, 'vendor_request_id' => $vendorId ?: null]]);
    }

    /** Drop a batch that was not run: its files are removed, the batch and its rows stay as a record. */
    public function discard(array $c, int $batchId): void
    {
        $this->must($c);
        $st = $this->db->query("UPDATE contract_import_batches SET status = 'discarded', closed_by = :u, closed_at = :t WHERE id = :b AND status = 'preview' AND created_by = :c",
                               [':u' => (int)$c['uid'], ':t' => gmdate('Y-m-d H:i:s'), ':b' => $batchId, ':c' => (int)$c['uid']]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.imp_err_state');
        $this->db->query("UPDATE contract_import_rows SET staged_data = NULL WHERE batch_id = :b", [':b' => $batchId]);
        Auth::recordEvent((int)$c['uid'], 'contract_import_discard', 'contract_import_batches', $batchId, ['old' => ['status' => 'preview']]);
    }

    private function recount(int $batchId): void
    {
        $this->db->query("UPDATE contract_import_batches b SET ready_count = (SELECT COUNT(*) FROM contract_import_rows r WHERE r.batch_id = b.id AND r.status = 'ready'),
                imported_count = (SELECT COUNT(*) FROM contract_import_rows r WHERE r.batch_id = b.id AND r.status = 'imported') WHERE b.id = :b", [':b' => $batchId]);
    }
}
