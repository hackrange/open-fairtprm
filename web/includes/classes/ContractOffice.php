<?php
/**
 * ContractOffice - LibreOffice jobs for the CLM module.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   available()  is LibreOffice in this image? (In-place upgrades replace only
 *                the webroot, so an older container may not have it; every
 *                caller falls back to the pure-PHP text redline.)
 *   pdf()        a clean PDF of a Word version (all tracked changes accepted)
 *   compare()    a formatting-preserving Word redline between two versions:
 *                LibreOffice compares the two flattened documents and every
 *                difference becomes a native tracked change.
 *
 * The work runs in /usr/local/lib/fairtprm/clm_office.py (outside the
 * webroot) through proc_open with an argument list (no shell), in a private
 * 0700 work directory that is always removed, under a hard timeout, with at
 * most SLOTS jobs at once. Inputs are always ContractDocx::flatten() copies,
 * never the stored originals; macros never run and links are never updated.
 */

class ContractOfficeException extends RuntimeException {}

class ContractOffice
{
    const HELPER = '/usr/local/lib/fairtprm/clm_office.py';
    const SLOTS = 2;
    const WAIT_SECONDS = 60;
    const TIMEOUT_SECONDS = 90;

    private static ?bool $available = null;

    public static function available(): bool
    {
        if (self::$available === null) {
            try {
                [$code] = self::run(['probe'], 20);
                self::$available = $code === 0;
            } catch (Throwable $e) {
                self::$available = false;
            }
        }
        return self::$available;
    }

    /** A clean PDF (tracked changes accepted) of Word document bytes. */
    public static function pdf(string $docx): string
    {
        return self::job(function (string $dir) use ($docx) {
            file_put_contents("$dir/in.docx", ContractDocx::flatten($docx));
            self::must(self::run(['pdf', $dir, "$dir/in.docx", "$dir/out.pdf"]));
            return self::output("$dir/out.pdf");
        });
    }

    /**
     * Word redline from $base to $new with the original formatting. Every
     * difference is a tracked change attributed to $author at $dateUtc.
     */
    public static function compare(string $base, string $new, string $author, string $dateUtc): string
    {
        return self::job(function (string $dir) use ($base, $new, $author, $dateUtc) {
            file_put_contents("$dir/base.docx", ContractDocx::flatten($base));
            file_put_contents("$dir/new.docx", ContractDocx::flatten($new));
            self::must(self::run(['compare', $dir, "$dir/base.docx", "$dir/new.docx", "$dir/out.docx"]));
            return ContractDocx::retagRevisions(self::output("$dir/out.docx"), $author, $dateUtc);
        });
    }

    private static function job(callable $fn): string
    {
        if (!self::available()) throw new ContractOfficeException('contracts.err_office_unavailable');
        $lock = self::slot();
        $dir = sys_get_temp_dir() . '/fairtprm-office-' . bin2hex(random_bytes(8));
        if (!@mkdir($dir, 0700)) {
            self::release($lock);
            throw new ContractOfficeException('contracts.err_office_failed');
        }
        try {
            return $fn($dir);
        } finally {
            self::rmTree($dir);
            self::release($lock);
        }
    }

    private static function must(array $r): void
    {
        [$code, $err] = $r;
        if ($code === 0) return;
        error_log('ContractOffice: helper exit ' . $code . ' ' . mb_substr(trim($err), 0, 300));
        throw new ContractOfficeException($code === 4 ? 'contracts.err_office_open' : 'contracts.err_office_failed');
    }

    private static function output(string $path): string
    {
        $b = is_file($path) ? (string)file_get_contents($path) : '';
        if ($b === '') throw new ContractOfficeException('contracts.err_office_failed');
        return $b;
    }

    /** [exit code, stderr]. timeout(1) kills the helper; the helper kills LibreOffice. */
    private static function run(array $args, int $timeout = self::TIMEOUT_SECONDS): array
    {
        $cmd = array_merge(['/usr/bin/timeout', '-k', '5', (string)$timeout, '/usr/bin/python3', '-I', self::HELPER], $args);
        // Pipes only: open_basedir (web) refuses a ['file', '/dev/null'] descriptor.
        $p = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes,
                        null, ['PATH' => '/usr/bin:/bin', 'LANG' => 'C.UTF-8']);
        if (!is_resource($p)) return [127, 'proc_open failed'];
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        $err = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return [proc_close($p), $err];
    }

    /** Wait for one of SLOTS lock files; LibreOffice is heavy, so cap concurrency. */
    private static function slot()
    {
        $deadline = time() + self::WAIT_SECONDS;
        do {
            for ($i = 0; $i < self::SLOTS; $i++) {
                // Web (www-data) and CLI (root) share these files: whoever
                // creates one makes it 0666, and a file the other user made
                // is opened read-only (flock works on a read-only handle).
                $path = sys_get_temp_dir() . "/fairtprm-office-slot-$i.lock";
                $h = @fopen($path, 'c');
                if ($h) @chmod($path, 0666);
                else $h = @fopen($path, 'r');
                if ($h && flock($h, LOCK_EX | LOCK_NB)) return $h;
                if ($h) fclose($h);
            }
            usleep(250000);
        } while (time() < $deadline);
        throw new ContractOfficeException('contracts.err_office_busy');
    }

    private static function release($h): void
    {
        if (is_resource($h)) {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    private static function rmTree(string $dir): void
    {
        if (!is_dir($dir) || is_link($dir)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                                            RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }
}
