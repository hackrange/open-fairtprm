<?php
/**
 * Live progress of one AI review, for the window that waits for it.
 *
 * The run writes its steps to a small file; api/contract-ai-progress.php reads it while the run goes on. The page makes
 * up a random run id, and the file name also depends on the user and the contract, so nobody reads another person's run.
 * It holds step texts and clause titles only, never contract text. Files older than a day are removed.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class ContractReviewProgress
{
    private array $lines = [];
    private bool $ended = false;

    private function __construct(private string $file) {}

    /** Null when the page sent no usable run id: the run then goes on without progress. */
    public static function start(int $uid, int $contractId, string $run): ?self
    {
        $file = self::path($uid, $contractId, $run);
        if ($file === null) return null;
        if (!is_dir(dirname($file)) && !@mkdir(dirname($file), 0700) && !is_dir(dirname($file))) return null;
        foreach (glob(dirname($file) . '/*.json') ?: [] as $old) if ((int)@filemtime($old) < time() - 86400) @unlink($old);
        if (is_file($file)) return null; // a run id is used once
        $p = new self($file);
        $p->write();
        return $p;
    }

    /** ['lines' => [...], 'ended' => bool, 'quiet' => seconds since the last step], or null when there is no such run. */
    public static function read(int $uid, int $contractId, string $run): ?array
    {
        $file = self::path($uid, $contractId, $run);
        if ($file === null) return null;
        clearstatcache(true, $file);
        $d = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
        return is_array($d) ? $d + ['quiet' => max(0, time() - (int)@filemtime($file))] : null;
    }

    private static function path(int $uid, int $contractId, string $run): ?string
    {
        if ($uid <= 0 || $contractId <= 0 || !preg_match('/^[a-f0-9]{32}$/', $run)) return null;
        return sys_get_temp_dir() . '/clm-progress/' . hash('sha256', "$uid|$contractId|$run") . '.json';
    }

    /** Add or change steps: id => [text, state (wait, run, done, fail), note, tone (good, warn or '')]; null keeps the text. */
    public function lines(array $steps): void
    {
        foreach ($steps as $id => $s) {
            $this->lines[$id] = ['id' => (string)$id, 'text' => $s[0] ?? $this->lines[$id]['text'] ?? '', 'state' => $s[1], 'note' => $s[2] ?? '', 'tone' => $s[3] ?? ''];
        }
        $this->write();
    }

    public function end(): void
    {
        $this->ended = true;
        $this->write();
    }

    /** Written aside and renamed, so a reader never sees half a file. Progress never stops a review: errors are ignored. */
    private function write(): void
    {
        $tmp = $this->file . '.' . getmypid();
        if (@file_put_contents($tmp, json_encode(['lines' => array_values($this->lines), 'ended' => $this->ended], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) === false) return;
        @chmod($tmp, 0600);
        if (!@rename($tmp, $this->file)) @unlink($tmp);
    }
}
