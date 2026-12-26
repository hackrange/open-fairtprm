<?php
/**
 * ContractImportService: checking each row before anything is created. The same limits as the contract page
 * (ContractService::cleanDetails, ContractRenewalService::cleanTerms, ContractSignatureService::recordExternal)
 * are checked here so the preview shows them; those services check again when the row is imported.
 */
trait ContractImportCheck
{
    private array $vendorIndex = [];

    /** Checked rows: row_no, status ready|error, fields, errors [[key, args...]], vendor and file facts, bytes. */
    private function checkRows(array $c, array $rows, array $src, string $dateOrder): array
    {
        $this->indexVendors();
        $owners = [];
        foreach ($this->svc->ownerCandidates() as $u) $owners[(int)$u['id']] = true;
        $procs = [];
        foreach ((new ContractRenewalService($this->db, $this->svc))->procurementOwnerCandidates() as $u) $procs[(int)$u['id']] = true;
        $refsInFile = [];
        foreach ($rows as $r) {
            $ref = (string)($r['values']['external_ref'] ?? '');
            if ($ref !== '') $refsInFile[$ref] = ($refsInFile[$ref] ?? 0) + 1;
        }
        $parents = [];
        $bytesTotal = 0;
        $out = [];
        foreach ($rows as $r) {
            $v = $r['values'] + array_fill_keys(self::COLUMNS, '');
            $err = [];
            if ($r['extra']) $err[] = ['imp_err_extra_cells'];
            $f = $this->cleanFields($v, $err, $owners, $procs, (int)$c['uid'], $dateOrder);
            if ($f['external_ref'] !== '') {
                if ($refsInFile[$f['external_ref']] > 1) $err[] = ['imp_err_ref_dup', $f['external_ref']];
                $have = $this->db->fetchOne("SELECT id FROM contracts WHERE external_ref = :r", [':r' => $f['external_ref']]);
                if ($have) $err[] = ['imp_err_ref_exists', $f['external_ref']];
            }
            if ($f['parent_external_ref'] !== '') {
                if ($f['parent_external_ref'] === $f['external_ref']) {
                    $err[] = ['imp_err_parent_self'];
                } elseif (!isset($refsInFile[$f['parent_external_ref']])) {
                    $p = $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE external_ref = :r", [':r' => $f['parent_external_ref']]);
                    if (!$p || !ContractPolicy::sees($this->db, $c, $p)) $err[] = ['imp_err_parent', $f['parent_external_ref']];
                } else {
                    $parents[$f['external_ref']] = $f['parent_external_ref'];
                }
            }
            [$vid, $how, $cand] = $this->matchVendor($v, $err);
            if ($vid === null && $how !== 'ambiguous' && $f['counterparty_name'] === '') $err[] = ['imp_err_party'];
            $file = ['file_name' => '', 'file_sha256' => '', 'file_size' => 0, 'signature_verdict' => '', 'bytes' => null];
            if ($f['file'] !== '') {
                $file = $this->checkFile($f, $src, $err);
                $bytesTotal += $file['file_size'];
                if ($bytesTotal > self::MAX_BATCH_BYTES) { $err[] = ['imp_err_batch_size']; $file['bytes'] = null; }
            }
            $out[] = ['row_no' => (int)$r['row_no'], 'fields' => $f, 'errors' => $err, 'vendor_request_id' => $vid, 'vendor_match' => $how,
                      'vendor_candidates' => $cand, 'status' => $err ? 'error' : 'ready'] + $file;
        }
        // A loop of parents within the file (A under B, B under A) can never be created.
        foreach ($out as &$o) {
            $seen = [];
            for ($at = $o['fields']['external_ref']; $at !== '' && isset($parents[$at]); $at = $parents[$at]) {
                if (isset($seen[$at])) { $o['errors'][] = ['imp_err_parent_loop']; $o['status'] = 'error'; break; }
                $seen[$at] = true;
            }
        }
        unset($o);
        return $out;
    }

    private function cleanFields(array $v, array &$err, array $owners, array $procs, int $uid, string $dateOrder): array
    {
        $txt = fn(string $s, int $max) => mb_substr(trim((string)preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $s)), 0, $max);
        $f = ['rules' => self::RULES];
        $f['external_ref'] = $txt($v['external_ref'], 101);
        if (mb_strlen($f['external_ref']) > 100) $err[] = ['imp_err_ref_long'];
        $f['title'] = $txt($v['title'], 201);
        if ($f['title'] === '' || mb_strlen($f['title']) > 200) $err[] = ['imp_err_title'];
        $f['contract_type'] = strtolower($v['contract_type']) ?: 'other';
        if (!in_array($f['contract_type'], ContractService::TYPES, true)) $err[] = ['imp_err_type', $v['contract_type'], implode(', ', ContractService::TYPES)];
        foreach (['effective_date', 'expiration_date', 'signed_date'] as $k) {
            $raw = trim($v[$k]);
            $f[$k] = '';
            if ($raw === '') continue;
            if ($k === 'signed_date' && strtolower($raw) === self::UNKNOWN) { $f[$k] = self::UNKNOWN; continue; }
            $d = self::readDate($raw, $dateOrder);
            if (is_string($d)) $f[$k] = $d;
            else $err[] = [$d === false ? 'imp_err_date_pick' : 'imp_err_date', $k, $raw];
        }
        if ($f['effective_date'] !== '' && $f['expiration_date'] !== '' && $f['expiration_date'] < $f['effective_date']) $err[] = ['imp_err_date_order'];
        $st = strtolower($v['status']);
        // Blank: asked in the preview, never assumed (ContractImportSettle).
        if ($st === '') $err[] = ['imp_ask_status'];
        elseif (!in_array($st, self::STATUSES, true)) $err[] = ['imp_err_status', $v['status']];
        $f['status'] = $st;
        $val = str_replace(' ', '', $v['contract_value']);
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $val)) $val = str_replace(',', '', $val);
        if ($val !== '' && (!is_numeric($val) || (float)$val < 0 || (float)$val > 1e13)) { $err[] = ['imp_err_value', $v['contract_value']]; $val = ''; }
        $f['contract_value'] = $val;
        // The currency only matters with a value; without one the column's default is stored.
        $f['currency'] = strtoupper($v['currency']) ?: ($val === '' ? 'USD' : '');
        if ($f['currency'] === '') $err[] = ['imp_ask_currency'];
        elseif (!preg_match('/^[A-Z]{3}$/', $f['currency'])) $err[] = ['imp_err_currency', $v['currency']];
        $f['renewal_type'] = strtolower($v['renewal_type']);
        if ($f['renewal_type'] === '') $err[] = ['imp_ask_renewal'];
        elseif (!in_array($f['renewal_type'], ContractRenewalService::RENEWAL_TYPES, true)) $err[] = ['imp_err_renewal_type', $v['renewal_type']];
        // Start and end are needed; an evergreen contract has no end date.
        if (trim($v['effective_date']) === '') $err[] = ['imp_ask_start'];
        if (trim($v['expiration_date']) === '' && $f['renewal_type'] !== 'evergreen') $err[] = ['imp_ask_end'];
        foreach (['renewal_term_months' => [1, 120], 'notice_period_days' => [1, 730]] as $k => [$lo, $hi]) {
            $f[$k] = $v[$k];
            if ($f[$k] !== '' && (!ctype_digit($f[$k]) || (int)$f[$k] < $lo || (int)$f[$k] > $hi)) $err[] = ['imp_err_range', $k, $lo, $hi];
        }
        if (!in_array($f['renewal_type'], ['', 'auto'], true)) $f['renewal_term_months'] = '';
        $f['legal_owner_id'] = $this->userByEmail($v['legal_owner_email'], $owners, 'legal_owner_email', $err) ?? (isset($owners[$uid]) ? $uid : 0);
        $f['procurement_owner_id'] = $this->userByEmail($v['procurement_owner_email'], $procs, 'procurement_owner_email', $err) ?? 0;
        $f['parent_external_ref'] = $txt($v['parent_external_ref'], 100);
        $rs = strtolower($v['restricted']);
        if (!in_array($rs, ['', 'yes', 'no', 'true', 'false', '1', '0', 'y', 'n'], true)) $err[] = ['imp_err_restricted', $v['restricted']];
        if ($rs === '') $err[] = ['imp_ask_restricted'];
        // Treated as restricted until someone says it is not.
        $f['restricted'] = in_array($rs, ['', 'yes', 'true', '1', 'y'], true);
        $f['counterparty_name'] = $txt($v['counterparty_name'], 255);
        $f['description'] = $txt($v['description'], 5000);
        $f['file'] = trim($v['file']);
        $f['signed_by'] = $txt($v['signed_by'], 1000);
        $f['signing_service'] = strtolower($v['signing_service']) ?: 'other';
        if (!isset(ContractSignatureService::EXTERNAL_SERVICES[$f['signing_service']])) {
            $err[] = ['imp_err_service', $v['signing_service'], implode(', ', array_keys(ContractSignatureService::EXTERNAL_SERVICES))];
        }
        $f['signature_reference'] = $txt($v['signature_reference'], 200);
        $f['override_reason'] = $txt(preg_replace('/\s+/u', ' ', $v['override_reason']), 1000);
        if ($f['file'] !== '') {
            if (trim($v['signed_date']) === '') $err[] = ['imp_ask_signed'];
            elseif ($f['signed_date'] !== '' && $f['signed_date'] !== self::UNKNOWN && ($f['signed_date'] < '2000-01-01' || $f['signed_date'] > date('Y-m-d'))) $err[] = ['imp_err_signed_range', $f['signed_date']];
        }
        return $f;
    }

    /** User id for an email among $allowed (id => true); null when the cell is empty. */
    private function userByEmail(string $email, array $allowed, string $col, array &$err): ?int
    {
        $email = trim($email);
        if ($email === '') return null;
        foreach ($this->db->fetchAll("SELECT id FROM users WHERE LOWER(email) = LOWER(:e) AND is_active = 1", [':e' => $email]) as $u) {
            if (isset($allowed[(int)$u['id']])) return (int)$u['id'];
        }
        $err[] = ['imp_err_user', $col, $email];
        return 0;
    }

    private function indexVendors(): void
    {
        $ix = ['vendor_id' => [], 'erp_supplier_id' => [], 'vendor_domain' => [], 'vendor_name' => []];
        foreach ($this->db->fetchAll("SELECT id, vendor_name, vendor_domain, vendor_sisterdomains, vendor_id, erp_supplier_id
                                        FROM vendor_onboarding_requests WHERE status NOT IN ('rejected')") as $v) {
            $id = (int)$v['id'];
            // The placeholder number says nothing about which vendor it is
            if (!in_array(trim((string)$v['vendor_id']), ['', self::NO_VENDOR_ID], true)) $ix['vendor_id'][strtolower(trim((string)$v['vendor_id']))][$id] = true;
            if (trim((string)$v['erp_supplier_id']) !== '') $ix['erp_supplier_id'][strtolower(trim((string)$v['erp_supplier_id']))][$id] = true;
            foreach (array_merge([(string)$v['vendor_domain']], preg_split('/[\s,;]+/', (string)$v['vendor_sisterdomains']) ?: []) as $d) {
                $d = normalizeVendorDomain($d);
                if ($d !== '') $ix['vendor_domain'][$d][$id] = true;
            }
            $n = self::nameKey((string)$v['vendor_name']);
            if ($n !== '') $ix['vendor_name'][$n][$id] = true;
        }
        $this->vendorIndex = $ix;
    }

    private static function nameKey(string $n): string
    {
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $n)), 'UTF-8');
    }

    /**
     * [vendor id or null, how, candidates]. The first key that is filled in decides; a given ID that matches nothing
     * is an error, and so is a later key that points to other vendors only: then a person chooses.
     */
    private function matchVendor(array $v, array &$err): array
    {
        foreach (['vendor_id', 'erp_supplier_id', 'vendor_domain', 'vendor_name'] as $k) {
            $raw = trim((string)$v[$k]);
            if ($raw === '' || ($k === 'vendor_id' && $raw === self::NO_VENDOR_ID)) continue;
            $key = $k === 'vendor_domain' ? normalizeVendorDomain($raw) : ($k === 'vendor_name' ? self::nameKey($raw) : strtolower($raw));
            $ids = array_keys($this->vendorIndex[$k][$key] ?? []);
            if (count($ids) === 1) {
                $other = $this->otherVendors($v, $k, (int)$ids[0]);
                if ($other) { $err[] = ['imp_err_vendor_choose']; return [null, 'ambiguous', array_merge([(int)$ids[0]], $other)]; }
                return [(int)$ids[0], $k, []];
            }
            if (count($ids) > 1) { $err[] = ['imp_err_vendor_choose']; return [null, 'ambiguous', array_map('intval', $ids)]; }
            if ($k === 'vendor_id' || $k === 'erp_supplier_id') { $err[] = ['imp_err_vendor_unknown', $k, $raw]; return [null, 'none', []]; }
        }
        return [null, 'none', []];
    }

    /** Vendors named by the IDs or the domain after key $after when those do not include $id (names are too loose to object). */
    private function otherVendors(array $v, string $after, int $id): array
    {
        $keys = ['vendor_id', 'erp_supplier_id', 'vendor_domain'];
        foreach (array_slice($keys, (int)array_search($after, array_merge($keys, ['vendor_name']), true) + 1) as $k) {
            $raw = trim((string)$v[$k]);
            $ids = $raw === '' ? [] : array_keys($this->vendorIndex[$k][$k === 'vendor_domain' ? normalizeVendorDomain($raw) : strtolower($raw)] ?? []);
            if ($ids && !in_array($id, $ids, true)) return array_map('intval', $ids);
        }
        return [];
    }

    /** The row's file, checked: a PDF, within the size limit, clean, and its digital signatures inspected. */
    private function checkFile(array $f, array $src, array &$err): array
    {
        $out = ['file_name' => '', 'file_sha256' => '', 'file_size' => 0, 'signature_verdict' => '', 'bytes' => null];
        $loc = $f['file'];
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $loc)) {
            if (stripos($loc, 'https://') !== 0) { $err[] = ['imp_err_url_https']; return $out; }
            [$bytes, $why] = $this->fetchUrl($loc);
            $name = basename((string)parse_url($loc, PHP_URL_PATH)) ?: 'contract.pdf';
        } else {
            if ($src['kind'] !== 'zip') { $err[] = ['imp_err_file_csv', $loc]; return $out; }
            $n = self::entryName($loc);
            $at = $n !== null ? ($src['entries'][$n] ?? null) : null;
            if ($at === null && $n !== null) {
                // Same name in another case, if exactly one entry has it.
                $hit = array_values(array_filter(array_keys($src['entries']), fn($k) => strtolower($k) === strtolower($n)));
                if (count($hit) === 1) $at = $src['entries'][$hit[0]];
            }
            if ($at === null) { $err[] = ['imp_err_file_missing', $loc]; return $out; }
            $bytes = $this->entryBytes($src['zip'], $at, ContractService::MAX_BYTES);
            $why = $bytes === null ? 'imp_err_file_size' : '';
            $name = basename($n);
        }
        if ($bytes === null) { $err[] = [$why ?: 'imp_err_file_size']; return $out; }
        $out['file_name'] = mb_substr($name, 0, 255);
        $out['file_size'] = strlen($bytes);
        $out['file_sha256'] = hash('sha256', $bytes);
        if (strncmp($bytes, '%PDF-', 5) !== 0 || (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== 'application/pdf') { $err[] = ['imp_err_file_pdf']; return $out; }
        $tmp = tempnam(sys_get_temp_dir(), 'cimp');
        try {
            file_put_contents($tmp, $bytes);
            $scan = (new VirusScanService())->scan($tmp);
            if (empty($scan['clean'])) { $err[] = ['imp_err_malware']; return $out; }
        } catch (Throwable $e) {
            $err[] = ['imp_err_scan']; return $out;
        } finally {
            @unlink($tmp);
        }
        require_once dirname(__DIR__) . '/ContractPdfSig.php';
        $chk = ContractPdfSig::inspect($bytes);
        $out['signature_verdict'] = (string)$chk['verdict'];
        $digital = in_array($f['signing_service'], ContractSignatureService::DIGITAL_SERVICES, true);
        $issue = in_array($chk['verdict'], ['invalid', 'modified'], true) || ($digital && !in_array($chk['verdict'], ['valid', 'valid_untrusted'], true));
        if ($issue && mb_strlen($f['override_reason']) < 10) $err[] = ['imp_err_signature', (string)$chk['verdict']];
        $out['bytes'] = $bytes;
        return $out;
    }

    /** [bytes or null, error key]. https only, public addresses only (every hop), at most MAX_BYTES, three redirects. */
    private function fetchUrl(string $url): array
    {
        for ($hop = 0; $hop <= 3; $hop++) {
            $t = OutboundGuard::publicTarget($url);
            if ($t === null || $t['scheme'] !== 'https') return [null, 'imp_err_url_blocked'];
            $buf = '';
            $over = false;
            $ch = curl_init($url);
            curl_setopt_array($ch, OutboundGuard::curlOptions($t) + [
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_HEADER => false, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT => 'FairTPRM contract import',
                CURLOPT_WRITEFUNCTION => function ($ch, $data) use (&$buf, &$over) {
                    $buf .= $data;
                    if (strlen($buf) > ContractService::MAX_BYTES) { $over = true; return 0; }
                    return strlen($data);
                },
            ]);
            curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $next = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $failed = curl_errno($ch) !== 0;
            curl_close($ch);
            if ($over) return [null, 'imp_err_file_size'];
            if ($code >= 300 && $code < 400 && $next !== '') { $url = $next; continue; }
            if ($failed || $code !== 200) return [null, 'imp_err_url_fetch'];
            return [$buf, ''];
        }
        return [null, 'imp_err_url_fetch'];
    }
}
