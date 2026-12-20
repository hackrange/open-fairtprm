<?php
/**
 * ZipPartReader: read members of an uploaded zip container (xlsx and the like) with a limit on unpacked size.
 *
 * A few kilobytes of zip can unpack to gigabytes, so a member is never read whole on trust. The size the archive
 * declares is checked first, and the bytes are then read through a stream that stops at the limit, so a header
 * that understates the size gains nothing. One reader also keeps a running total for its archive.
 *
 * The limits sit far above real documents: the parts read here are the shared strings and sheet XML of a
 * spreadsheet, which reach tens of megabytes only in very large workbooks.
 */
class ZipPartTooLargeException extends RuntimeException {}

class ZipPartReader
{
    /** Largest unpacked size of one member, in bytes. */
    public const MAX_PART = 64 * 1024 * 1024;
    /** Largest unpacked size of all members read from one archive, in bytes. */
    public const MAX_TOTAL = 192 * 1024 * 1024;

    private ZipArchive $zip;
    private int $maxPart;
    private int $maxTotal;
    private int $spent = 0;

    public function __construct(ZipArchive $zip, int $maxPart = self::MAX_PART, int $maxTotal = self::MAX_TOTAL)
    {
        $this->zip = $zip;
        $this->maxPart = $maxPart;
        $this->maxTotal = $maxTotal;
    }

    /**
     * The bytes of one member, or false when the archive has no such member or it cannot be read (what
     * ZipArchive::getFromName() returns for those). Throws ZipPartTooLargeException past a limit.
     */
    public function read(string $name)
    {
        $st = $this->zip->statName($name);
        if ($st === false) {
            return false;
        }
        $left = $this->maxTotal - $this->spent;
        $limit = min($this->maxPart, $left);
        if ((int)$st['size'] > $limit) {
            throw new ZipPartTooLargeException($this->describe($name, (int)$st['size'] > $this->maxPart));
        }
        $fh = $this->zip->getStream($name);
        if ($fh === false) {
            return false;
        }
        $data = '';
        try {
            // Read one byte past the limit: getting it proves the member is larger than its header said.
            while (!feof($fh) && strlen($data) <= $limit) {
                $chunk = fread($fh, min(1048576, $limit + 1 - strlen($data)));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $data .= $chunk;
            }
        } finally {
            fclose($fh);
        }
        if (strlen($data) > $limit) {
            throw new ZipPartTooLargeException($this->describe($name, strlen($data) > $this->maxPart));
        }
        $this->spent += strlen($data);
        return $data;
    }

    private function describe(string $name, bool $partLimit): string
    {
        $safe = preg_replace('/[^\x20-\x7E]/', '?', substr($name, 0, 120));
        return $partLimit
            ? "zip member {$safe} unpacks to more than {$this->maxPart} bytes"
            : "zip members unpack to more than {$this->maxTotal} bytes in total (at {$safe})";
    }
}
