<?php
/**
 * Subprocessors of one vendor from a CSV file: subprocessor name, domain, description.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A subprocessor whose domain is already known is linked to the vendor, never created again. Without a domain match
 * the name decides; a known name with a different domain is another company, and the row is reported. What is already
 * linked stays as it is. Rows that cannot be read are reported and the others are imported.
 */
class SubprocessorImport
{
    const MAX_BYTES = 1048576;
    const MAX_ROWS = 500;
    const MAX_DESCRIPTION = 5000;
    // Header cell (lower case, letters only) => field.
    const HEADERS = ['subprocessorname' => 'name', 'subprocessor' => 'name', 'name' => 'name', 'domain' => 'domain', 'subprocessordomain' => 'domain',
                     'website' => 'domain', 'description' => 'description', 'servicedescription' => 'description', 'service' => 'description'];

    private Database $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /** The CSV to download: the columns and two example rows (rows on example.com are never imported). */
    public static function template(): string
    {
        $fh = fopen('php://temp', 'r+');
        csvPutRow($fh, ['Subprocessor name', 'Domain', 'Description']);
        csvPutRow($fh, ['Example Hosting Inc.', 'hosting.example.com', 'Cloud hosting of the application (example row, leave it out)']);
        csvPutRow($fh, ['Example Support Ltd.', 'support.example.com', 'Customer support tickets (example row, leave it out)']);
        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }

    /** Rows of the file: [['row' => line, 'name' =>, 'domain' =>, 'description' =>], ...]. */
    public static function parse(string $csv): array
    {
        if (strlen($csv) > self::MAX_BYTES) throw new InvalidArgumentException('vendor-onboarding.spi_err_size');
        if (str_starts_with($csv, "\xEF\xBB\xBF")) $csv = substr($csv, 3);
        if (str_contains($csv, "\0")) throw new InvalidArgumentException('vendor-onboarding.spi_err_file');
        // Older spreadsheet programs save Windows-1252.
        if (!mb_check_encoding($csv, 'UTF-8')) $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);
        $first = strstr($csv, "\n", true) ?: $csv;
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $delim = (string)array_key_first($counts);
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $csv);
        rewind($fh);
        try {
            $at = [];
            foreach (fgetcsv($fh, null, $delim, '"', '') ?: [] as $i => $h) {
                $f = self::HEADERS[preg_replace('/[^a-z]/', '', strtolower((string)$h))] ?? null;
                if ($f !== null && !isset($at[$f])) $at[$f] = $i;
            }
            if (!isset($at['name'])) throw new InvalidArgumentException('vendor-onboarding.spi_err_header');
            $rows = [];
            for ($n = 2; ($v = fgetcsv($fh, null, $delim, '"', '')) !== false; $n++) {
                $r = ['row' => $n];
                foreach (['name', 'domain', 'description'] as $f) {
                    $r[$f] = trim((string)preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', (string)(isset($at[$f]) ? ($v[$at[$f]] ?? '') : '')));
                }
                if ($r['name'] . $r['domain'] . $r['description'] === '') continue;
                if (count($rows) >= self::MAX_ROWS) throw new InvalidArgumentException('vendor-onboarding.spi_err_rows');
                $rows[] = $r;
            }
        } finally {
            fclose($fh);
        }
        if (!$rows) throw new InvalidArgumentException('vendor-onboarding.spi_err_empty');
        return $rows;
    }

    /** Import the rows for a vendor. Returns [['row' =>, 'name' =>, 'result' => added|linked|already|error, 'why' => key], ...]. */
    public function run(int $vendorId, array $rows, int $userId): array
    {
        $out = [];
        $this->db->beginTransaction();
        try {
            // One import for this vendor at a time.
            if (!$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :v FOR UPDATE", [':v' => $vendorId])) {
                throw new InvalidArgumentException('vendor-onboarding.spi_err_vendor');
            }
            [$byDomain, $byName] = $this->known();
            foreach ($rows as $r) {
                $domain = normalizeVendorDomain($r['domain']);
                $why = $this->problem($r, $domain);
                if ($why !== '') { $out[] = $this->line($r, 'error', $why); continue; }
                $key = mb_strtolower($r['name']);
                $same = $byName[$key] ?? null;
                $hit = $domain === '' ? null : ($byDomain[$domain] ?? null);
                $id = 0;
                if ($hit) $id = $same && isset($hit[$same['id']]) ? $same['id'] : (int)array_key_first($hit);
                elseif ($same) {
                    if ($domain !== '' && $same['domain'] !== '') { $out[] = $this->line($r, 'error', 'spi_row_name_taken'); continue; }
                    $id = $same['id'];
                }
                $new = $id === 0;
                if ($new) {
                    // Names the database holds equal although they are written differently (accents, spaces at the end).
                    if ($this->db->fetchOne("SELECT id FROM vendor_subprocessors WHERE subprocessor_name = :n", [':n' => $r['name']])) {
                        $out[] = $this->line($r, 'error', 'spi_row_name_taken');
                        continue;
                    }
                    $id = (int)$this->db->insert('vendor_subprocessors', ['subprocessor_name' => $r['name'], 'subprocessor_domain' => $domain ?: null, 'created_by' => $userId]);
                    $byName[$key] = ['id' => $id, 'domain' => $domain];
                    if ($domain !== '') $byDomain[$domain][$id] = true;
                }
                if (!$new && $this->db->fetchOne("SELECT id FROM vendor_subprocessor_mappings WHERE vendor_onboarding_id = :v AND subprocessor_id = :s", [':v' => $vendorId, ':s' => $id])) {
                    $out[] = $this->line($r, 'already');
                    continue;
                }
                $map = (int)$this->db->insert('vendor_subprocessor_mappings', ['vendor_onboarding_id' => $vendorId, 'subprocessor_id' => $id,
                    'service_description' => $r['description'] ?: null, 'added_by' => $userId]);
                Auth::recordEvent($userId, 'subprocessor_add', 'vendor_subprocessor_mappings', $map,
                    ['new' => ['vendor_id' => $vendorId, 'subprocessor_id' => $id, 'subprocessor_name' => $r['name'], 'source' => 'csv']]);
                $out[] = $this->line($r, $new ? 'added' : 'linked');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return $out;
    }

    private function line(array $r, string $result, string $why = ''): array
    {
        return ['row' => (int)$r['row'], 'name' => mb_substr($r['name'] !== '' ? $r['name'] : $r['domain'], 0, 255), 'result' => $result, 'why' => $why];
    }

    /** Why a row cannot be imported, or ''. */
    private function problem(array $r, string $domain): string
    {
        if ($r['name'] === '') return 'spi_row_name';
        if (mb_strlen($r['name']) > 255 || mb_strlen($r['description']) > self::MAX_DESCRIPTION) return 'spi_row_long';
        if ($r['domain'] === '') return '';
        $ascii = function_exists('idn_to_ascii') ? (string)idn_to_ascii($domain) : $domain;
        if (strlen($ascii) > 253 || !preg_match('/^(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/D', $ascii)) return 'spi_row_domain';
        return preg_match('/(^|\.)example\.(com|org|net)$/D', $ascii) ? 'spi_row_example' : '';
    }

    /** Known subprocessors: [domain => [id => true], oldest first; lower-case name => [id, domain]]. */
    private function known(): array
    {
        $byDomain = $byName = [];
        foreach ($this->db->fetchAll("SELECT id, subprocessor_name, subprocessor_domain FROM vendor_subprocessors ORDER BY id") as $s) {
            $d = normalizeVendorDomain((string)$s['subprocessor_domain']);
            if ($d !== '') $byDomain[$d][(int)$s['id']] = true;
            $byName[mb_strtolower(trim((string)$s['subprocessor_name']))] ??= ['id' => (int)$s['id'], 'domain' => $d];
        }
        return [$byDomain, $byName];
    }
}
