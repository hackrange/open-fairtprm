<?php
/**
 * ContractImportService: facts the file left blank. Nothing is assumed for them: the row stays out of the import and
 * the preview asks the person who uploaded it. An answer is kept with the row as given by a person, not by the file.
 */
trait ContractImportSettle
{
    // Dates belong to one contract: never answered for all rows at once.
    private const ROW_DATES = ['effective_date', 'expiration_date', 'signed_date'];

    /** Question (field) => the error key that says it is open. */
    public static function questions(): array
    {
        return ['effective_date' => 'imp_ask_start', 'expiration_date' => 'imp_ask_end', 'currency' => 'imp_ask_currency', 'renewal_type' => 'imp_ask_renewal', 'status' => 'imp_ask_status',
                'restricted' => 'imp_ask_restricted', 'signed_date' => 'imp_ask_signed'];
    }

    /** The open questions of a row, from its errors [[key, ...], ...]. */
    public static function asks(array $errors): array
    {
        $keys = array_map(fn($e) => (string)($e[0] ?? ''), $errors);
        return array_keys(array_filter(self::questions(), fn($k) => in_array($k, $keys, true)));
    }

    /** Checked answers of one form: field => value to store; blank ones are left out. */
    private function answers(array $in): array
    {
        $out = [];
        $s = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        if (($v = strtoupper($s('currency'))) !== '') {
            if (!preg_match('/^[A-Z]{3}$/D', $v)) throw new InvalidArgumentException('contracts.imp_err_answer');
            $out['currency'] = $v;
        }
        foreach (['renewal_type' => ContractRenewalService::RENEWAL_TYPES, 'status' => self::STATUSES, 'restricted' => ['yes', 'no']] as $k => $allowed) {
            if (($v = $s($k)) === '') continue;
            if (!in_array($v, $allowed, true)) throw new InvalidArgumentException('contracts.imp_err_answer');
            $out[$k] = $k === 'restricted' ? $v === 'yes' : $v;
        }
        foreach (self::ROW_DATES as $k) {
            if (($v = $s($k)) === '') continue;
            $bad = self::readDate($v) !== $v || ($k === 'signed_date' && ($v < '2000-01-01' || $v > date('Y-m-d')));
            if ($bad) throw new InvalidArgumentException('contracts.imp_err_answer');
            $out[$k] = $v;
        }
        if (!empty($in['signed_unknown'])) $out['signed_date'] = self::UNKNOWN;
        return $out;
    }

    /**
     * Answer the open questions of a row; with $all the same answers go to every row that asks the same (a date
     * never does: it belongs to one contract). Only open questions are answered: what the file said stays.
     * Returns the number of rows changed.
     */
    public function settle(array $c, int $batchId, int $rowId, array $in, bool $all): int
    {
        $this->must($c);
        $answers = $this->answers($in);
        if (!$answers) throw new InvalidArgumentException('contracts.imp_err_answer');
        $this->db->beginTransaction();
        try {
            $b = $this->db->fetchOne("SELECT id, status, created_by FROM contract_import_batches WHERE id = :b FOR UPDATE", [':b' => $batchId]);
            if (!$b || $b['status'] !== 'preview' || (int)$b['created_by'] !== (int)$c['uid']) throw new RuntimeException('contracts.imp_err_state');
            $rows = $this->db->fetchAll("SELECT id, row_no, fields, errors FROM contract_import_rows WHERE batch_id = :b AND status = 'error' ORDER BY row_no", [':b' => $batchId]);
            $n = 0; $log = [];
            foreach ($rows as $r) {
                $own = (int)$r['id'] === $rowId;
                if (!$own && !$all) continue;
                $f = json_decode((string)$r['fields'], true) ?: [];
                $errors = json_decode((string)$r['errors'], true) ?: [];
                $now = array_intersect_key($answers, array_flip(self::asks($errors)));
                if (!$own) {
                    foreach (self::ROW_DATES as $k) if (($now[$k] ?? self::UNKNOWN) !== self::UNKNOWN) unset($now[$k]);
                }
                if (!$now) continue;
                foreach ($now as $k => $v) {
                    $f[$k] = $v;
                    $f['answered'][] = $k;
                    $errors = array_values(array_filter($errors, fn($e) => ($e[0] ?? '') !== self::questions()[$k]));
                }
                if (!in_array($f['renewal_type'], ['', 'auto'], true)) $f['renewal_term_months'] = '';
                // Evergreen: there is no end date to ask for.
                if ($f['renewal_type'] === 'evergreen') $errors = array_values(array_filter($errors, fn($e) => ($e[0] ?? '') !== 'imp_ask_end'));
                if (array_intersect_key($now, ['effective_date' => 1, 'expiration_date' => 1]) && $f['effective_date'] !== '' && $f['expiration_date'] !== '' && $f['expiration_date'] < $f['effective_date']) {
                    throw new InvalidArgumentException('contracts.imp_err_date_order');
                }
                $this->db->query("UPDATE contract_import_rows SET fields = :f, errors = :e, status = :s WHERE id = :r", [
                    ':f' => json_encode($f, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                    ':e' => json_encode($errors, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ':s' => $errors ? 'error' : 'ready', ':r' => (int)$r['id']]);
                $log[(int)$r['row_no']] = $now;
                $n++;
            }
            if (!$n) throw new InvalidArgumentException('contracts.imp_err_row');
            $this->recount($batchId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent((int)$c['uid'], 'contract_import_answered', 'contract_import_batches', $batchId, ['new' => ['rows' => $log]]);
        return $n;
    }
}
