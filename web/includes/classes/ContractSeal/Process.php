<?php
// ContractSeal: Temp folders and running external tools under resource limits. A trait of ContractSeal: methods only;
// its constants and properties stay on the class.

trait ContractSealProcess
{
    private function tmpDir(): string
    {
        $d = rtrim(sys_get_temp_dir(), '/') . '/clmseal_' . bin2hex(random_bytes(8));
        if (!mkdir($d, 0700)) throw new RuntimeException('contracts.err_seal');
        return $d;
    }

    private function rmDir(string $d): void
    {
        foreach (glob($d . '/*') ?: [] as $f) @unlink($f);
        @rmdir($d);
    }

    /** Run a command (argv array, no shell). Pipes only: open_basedir blocks /dev/null descriptors. */
    /**
     * Run a tool. Its input can come from the other party (portal uploads),
     * so it runs under prlimit: memory, CPU time and output size are capped
     * on top of the wall-clock timeout.
     */
    private function run(array $argv): int
    {
        static $prlimit = null;
        if ($prlimit === null) {
            $prlimit = false;
            $prlimit = $this->exec(['/usr/bin/prlimit', '--version']) === 0;
        }
        if ($prlimit) {
            $argv = array_merge(['/usr/bin/prlimit', '--as=' . self::TOOL_MEM, '--cpu=' . self::TOOL_TIMEOUT, '--fsize=' . self::TOOL_FSIZE, '--core=0', '--'], $argv);
        }
        return $this->exec($argv);
    }

    private function exec(array $argv): int
    {
        $p = proc_open($argv, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($p)) return -1;
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $deadline = time() + self::TOOL_TIMEOUT;
        while (true) {
            $st = proc_get_status($p);
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            if (!$st['running']) break;
            if (time() > $deadline) { proc_terminate($p, 9); break; }
            usleep(20000);
        }
        fclose($pipes[1]); fclose($pipes[2]);
        $code = proc_close($p);
        return isset($st['exitcode']) && $st['exitcode'] !== -1 ? (int)$st['exitcode'] : $code;
    }
}
