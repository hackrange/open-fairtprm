<?php
/**
 * ContractImportService: reading an upload. A ZIP is never extracted to disk: contracts.csv and each file a row
 * names are read from it by name, within size limits, so a name with "../" or an absolute path reaches nothing
 * outside the archive, and an entry that claims a small size but holds more is cut off at the limit.
 */
trait ContractImportReader
{
    /** ['kind' => zip|csv, 'csv' => text, 'zip' => ?ZipArchive, 'entries' => [normalized name => index]] */
    private function openUpload(string $path, string $name): array
    {
        $size = @filesize($path);
        if (!$size) throw new InvalidArgumentException('contracts.imp_err_empty');
        $fh = @fopen($path, 'rb');
        $magic = $fh ? (string)fread($fh, 4) : '';
        if ($fh) fclose($fh);
        if ($magic === "PK\x03\x04") {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::RDONLY) !== true) throw new InvalidArgumentException('contracts.imp_err_zip');
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                if (!$st || str_ends_with((string)$st['name'], '/')) continue;
                $n = self::entryName((string)$st['name']);
                if ($n === null || str_starts_with($n, '__MACOSX/')) continue;
                if (!isset($entries[$n])) $entries[$n] = $i;
            }
            $csvAt = $entries[self::CSV_NAME] ?? null;
            if ($csvAt === null) {
                // The only CSV at the top of the archive will do as well.
                $top = array_values(array_filter(array_keys($entries), fn($k) => !str_contains($k, '/') && str_ends_with(strtolower($k), '.csv')));
                if (count($top) === 1) $csvAt = $entries[$top[0]];
            }
            if ($csvAt === null) { $zip->close(); throw new InvalidArgumentException('contracts.imp_err_no_csv'); }
            $csv = $this->entryBytes($zip, $csvAt, self::MAX_CSV_BYTES);
            if ($csv === null) { $zip->close(); throw new InvalidArgumentException('contracts.imp_err_csv_size'); }
            return ['kind' => 'zip', 'csv' => $csv, 'zip' => $zip, 'entries' => $entries];
        }
        if ($size > self::MAX_CSV_BYTES) throw new InvalidArgumentException('contracts.imp_err_csv_size');
        $csv = (string)file_get_contents($path);
        if (!preg_match('/\.(csv|txt)$/i', $name) && preg_match('/[\x00-\x08\x0e-\x1f]/', substr($csv, 0, 4096))) {
            throw new InvalidArgumentException('contracts.imp_err_kind');
        }
        return ['kind' => 'csv', 'csv' => $csv, 'zip' => null, 'entries' => []];
    }

    /** A ZIP entry or a CSV file value as one comparable name: forward slashes, no "./", never ".." or absolute. */
    private static function entryName(string $n): ?string
    {
        $n = str_replace('\\', '/', trim($n));
        while (str_starts_with($n, './')) $n = substr($n, 2);
        $n = ltrim($n, '/');
        if ($n === '' || preg_match('#(^|/)\.\.(/|$)#', $n) || preg_match('/[\x00-\x1f]/', $n) || preg_match('#^[A-Za-z]:#', $n)) return null;
        return preg_replace('#/+#', '/', $n);
    }

    /** At most $max bytes of an entry, or null when it holds more (whatever size the archive claims). */
    private function entryBytes(ZipArchive $zip, int $index, int $max): ?string
    {
        $st = $zip->statIndex($index);
        if (!$st || (int)$st['size'] > $max) return null;
        $s = $zip->getStream((string)$st['name']);
        if (!$s) return null;
        $out = '';
        while (!feof($s) && strlen($out) <= $max) {
            $chunk = fread($s, 65536);
            if ($chunk === false || $chunk === '') break;
            $out .= $chunk;
        }
        fclose($s);
        return strlen($out) > $max ? null : $out;
    }

    /**
     * [header, rows, unknown columns]. Each row: ['row_no' => line in the file, 'values' => column => value].
     * UTF-8 (a byte order mark is dropped); comma, semicolon or tab, as the header line uses.
     */
    private function parseCsv(string $csv): array
    {
        if (str_starts_with($csv, "\xEF\xBB\xBF")) $csv = substr($csv, 3);
        if (!mb_check_encoding($csv, 'UTF-8')) throw new InvalidArgumentException('contracts.imp_err_utf8');
        $first = strtok($csv, "\n") ?: '';
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $delim = (string)array_key_first($counts);
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $csv);
        rewind($fh);
        $head = fgetcsv($fh, null, $delim, '"', '');
        if (!$head) { fclose($fh); throw new InvalidArgumentException('contracts.imp_err_header'); }
        $head = array_map(fn($h) => preg_replace('/[^a-z0-9_]/', '', str_replace([' ', '-'], '_', strtolower(trim((string)$h)))), $head);
        if (!in_array('title', $head, true)) { fclose($fh); throw new InvalidArgumentException('contracts.imp_err_header'); }
        if (count($head) !== count(array_unique(array_filter($head)))) { fclose($fh); throw new InvalidArgumentException('contracts.imp_err_header_dup'); }
        $unknown = array_values(array_diff(array_filter($head), self::COLUMNS));
        $rows = [];
        $line = 1;
        while (($vals = fgetcsv($fh, null, $delim, '"', '')) !== false) {
            $line++;
            if ($vals === [null] || !array_filter($vals, fn($v) => trim((string)$v) !== '')) continue;
            if (count($rows) >= self::MAX_ROWS) { fclose($fh); throw new InvalidArgumentException('contracts.imp_err_rows'); }
            $row = [];
            foreach ($head as $i => $h) {
                if ($h !== '' && in_array($h, self::COLUMNS, true)) $row[$h] = trim((string)($vals[$i] ?? ''));
            }
            $rows[] = ['row_no' => $line, 'values' => $row, 'extra' => count($vals) > count($head)];
        }
        fclose($fh);
        if (!$rows) throw new InvalidArgumentException('contracts.imp_err_no_rows');
        return [$head, $rows, $unknown];
    }
}
