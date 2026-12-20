<?php
// VendorPrivacyService: Readiness, the background runner, scope, due list, batches and the review queue. A trait of
// VendorPrivacyService: methods only; its constants and properties stay on the class.

trait VendorPrivacyServiceRunner
{
    /**
     * Why the review cannot run right now, as an i18n key suffix, or null when
     * it can: 'grip_off', 'ai_off', 'use_ai_off', 'budget'.
     */
    public static function notReadyReason(?Database $db = null): ?string
    {
        $db = $db ?: Database::getInstance();
        $g = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'grip_enabled'");
        if (($g['config_value'] ?? '0') !== '1') return 'grip_off';
        $ai = AIPlatformService::getInstance();
        if (!$ai->isEnabled()) return 'ai_off';
        $v = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'grip_ai_privacy_enabled'");
        if (($v['config_value'] ?? '0') !== '1') return 'use_ai_off';
        if ($ai->budgetBlocks(false) !== null) return 'budget';
        return null;
    }

    /** True while a review process holds $lockName (checked without waiting). */
    public static function isRunning(string $lockName = self::LOCK_FILE): bool
    {
        // Read-only and never create it: a lock file created here by another user
        // (root cron vs www-data) would block that user's runs.
        $path = sys_get_temp_dir() . '/' . $lockName;
        if (!is_file($path)) return false;
        $fp = @fopen($path, 'r');
        if (!$fp) return false;
        $free = flock($fp, LOCK_EX | LOCK_NB);
        if ($free) flock($fp, LOCK_UN);
        fclose($fp);
        return !$free;
    }

    /**
     * Start the review script in the background with $args and confirm it
     * really started: the script writes the token we pass once it holds its
     * lock. Returns null on success, else an i18n key suffix explaining why not.
     */
    public static function startBackground(array $args, string $lockName = self::LOCK_FILE): ?string
    {
        $script = realpath(__DIR__ . '/../../../cron/vendor-privacy-review.php');
        if (!$script || !is_file($script)) return 'script_missing';
        if (self::isRunning($lockName)) return 'already_running';
        $log = self::LOG_FILE;
        if (!(is_file($log) ? is_writable($log) : is_writable(dirname($log)))) {
            $log = sys_get_temp_dir() . '/cron-vendor-privacy-review.log';
        }
        $token = bin2hex(random_bytes(8));
        $marker = sys_get_temp_dir() . '/fairtprm_vendor_privacy.started';
        @unlink($marker);
        $argStr = '';
        foreach ($args as $a) $argStr .= ' ' . escapeshellarg($a);
        $cmd = sprintf('nohup %s %s%s --token=%s >> %s 2>&1 &',
            escapeshellarg(PHP_BINDIR . '/php'), escapeshellarg($script), $argStr, $token, escapeshellarg($log));
        // exec() is disabled by the web hardening; proc_open is permitted.
        $proc = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) return 'failed';
        foreach ($pipes as $p) fclose($p);
        proc_close($proc);
        for ($i = 0; $i < 40; $i++) {           // up to 8 s
            usleep(200000);
            clearstatcache(true, $marker);
            if (is_file($marker) && trim((string)@file_get_contents($marker)) === $token) return null;
        }
        return 'failed';
    }

    public function intervalDays(): int { return max(7, min(365, (int)($this->cfg['interval_days'] ?? 30) ?: 30)); }
    public function dailyCap(): int { return max(1, min(5000, (int)($this->cfg['daily_cap'] ?? 150) ?: 150)); }
    public function modelOverride(): string { return trim($this->cfg['model'] ?? ''); }

    /** Rates this review is billed at (shared with every AI feature; set on API Integration). */
    public function prices(): array
    {
        $ai = AIPlatformService::getInstance();
        return $ai->prices(null, $ai->billingModel($this->modelOverride() !== '' ? ['model' => $this->modelOverride()] : []));
    }

    /** The model id this review will be billed under (override, else the platform's default). */
    public function effectiveModel(): string
    {
        $m = $this->modelOverride();
        if ($m !== '') return $m;
        try { return AIPlatformService::getInstance()->billingModel([]); } catch (Throwable $e) { return ''; }
    }

    // =========================================================================
    // Scope and scheduling
    // =========================================================================

    /** Lower-case host without scheme, path or leading "www.". */
    public static function normDomain(?string $d): string
    {
        $d = strtolower(normalizeVendorDomain((string)$d));
        $d = preg_replace('~:\d+$~', '', $d);
        if (str_starts_with($d, 'www.')) $d = substr($d, 4);
        return preg_match('~^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$~', $d) ? $d : '';
    }

    /**
     * Every domain in scope: all Shadow SaaS rows (any status) and onboarded
     * vendors. domain => ['name', 'users', 'unsanctioned', 'source'].
     */
    public function scope(): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT vendor_name, vendor_domain, status, number_of_users FROM shadow_saas WHERE vendor_domain IS NOT NULL AND vendor_domain <> ''") as $r) {
            $d = self::normDomain($r['vendor_domain']);
            if ($d === '') continue;
            $cur = $out[$d] ?? ['name' => (string)$r['vendor_name'], 'users' => 0, 'unsanctioned' => false, 'source' => 'shadow_saas'];
            $cur['users'] = max($cur['users'], (int)$r['number_of_users']);
            $cur['unsanctioned'] = $cur['unsanctioned'] || $r['status'] === 'unsanctioned';
            $out[$d] = $cur;
        }
        foreach ($this->db->fetchAll("SELECT vendor_name, vendor_domain FROM vendor_onboarding_requests WHERE vendor_domain IS NOT NULL AND vendor_domain <> ''") as $r) {
            $d = self::normDomain($r['vendor_domain']);
            if ($d === '' || isset($out[$d])) continue;
            $out[$d] = ['name' => (string)$r['vendor_name'], 'users' => 0, 'unsanctioned' => false, 'source' => 'vendor'];
        }
        return $out;
    }

    /**
     * Domains due for review, most important first: never reviewed (by users,
     * unsanctioned first), then the longest overdue.
     * @return array<int,array{domain:string,name:string}>
     */
    public function dueList(int $limit): array
    {
        $scope = $this->scope();
        if (!$scope) return [];
        $rows = [];
        foreach ($this->db->fetchAll("SELECT domain, next_due_at FROM vendor_privacy_reviews") as $r) $rows[$r['domain']] = $r['next_due_at'];
        $now = date('Y-m-d H:i:s');
        $due = [];
        foreach ($scope as $d => $info) {
            $next = $rows[$d] ?? null;
            if ($next !== null && $next > $now) continue;
            $due[] = ['domain' => $d, 'name' => $info['name'], 'k' => [$next === null ? 0 : 1, $next ?? '', $info['unsanctioned'] ? 0 : 1, -$info['users'], $d]];
        }
        usort($due, fn($a, $b) => $a['k'] <=> $b['k']);
        return array_map(fn($x) => ['domain' => $x['domain'], 'name' => $x['name']], array_slice($due, 0, $limit));
    }

    /**
     * Review up to $limit due domains within $seconds. Returns counters.
     */
    public function runBatch(int $limit, int $seconds, ?callable $log = null): array
    {
        $t0 = time();
        $res = ['reviewed' => 0, 'ai_calls' => 0, 'unchanged' => 0, 'unknown' => 0, 'failed' => 0, 'cost' => 0.0, 'remaining' => 0, 'budget_stopped' => false];
        $list = $this->dueList($limit);
        foreach ($list as $i => $item) {
            if (time() - $t0 > $seconds) { $res['remaining'] = count($list) - $i; break; }
            try {
                $r = $this->reviewDomain($item['domain'], $item['name']);
                $res['reviewed']++;
                if ($r['ai_called']) $res['ai_calls']++;
                if ($r['outcome'] === 'unchanged') $res['unchanged']++;
                if ($r['outcome'] === 'unknown') $res['unknown']++;
                $res['cost'] += $r['cost'];
                if ($log) $log(sprintf('%s: %s privacy=%s sharing=%s cost=$%.4f', $item['domain'], $r['outcome'], $r['privacy_risk'], $r['sharing_risk'], $r['cost']));
            } catch (VendorPrivacyBudgetReached $e) {
                // Not the vendor's fault: leave it due and stop the batch.
                $res['budget_stopped'] = true;
                $res['remaining'] = count($list) - $i;
                if ($log) $log('Stopped: ' . $e->getMessage());
                break;
            } catch (Throwable $e) {
                $res['failed']++;
                $this->saveError($item['domain'], $item['name'], $e->getMessage());
                if ($log) $log($item['domain'] . ': FAILED ' . $e->getMessage());
            }
        }
        return $res;
    }

    // =========================================================================
    // Manual queue ("Review privacy now")
    // =========================================================================

    /**
     * Queue domains for a forced review. $items = [domain => vendor name].
     * Returns how many were queued (already-queued domains count once).
     */
    public static function queue(Database $db, array $items, int $userId): int
    {
        $n = 0;
        foreach ($items as $d => $name) {
            $d = self::normDomain((string)$d);
            if ($d === '') continue;
            $db->query("INSERT INTO vendor_privacy_queue (domain, vendor_name, requested_by, requested_at) VALUES (:d, :n, :u, NOW())
                        ON DUPLICATE KEY UPDATE requested_at = requested_at",
                [':d' => $d, ':n' => mb_substr((string)$name, 0, 255), ':u' => $userId]);
            $n++;
        }
        return $n;
    }

    /** Domains waiting in the manual queue (domain => true). */
    public static function queuedDomains(Database $db): array
    {
        try {
            return array_fill_keys(array_column($db->fetchAll("SELECT domain FROM vendor_privacy_queue"), 'domain'), true);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Review queued domains, oldest first. Each item is claimed by deleting it,
     * so the scheduled run and a queue run never review the same request twice.
     * Stops (leaving the rest queued) when the monthly AI limit is reached.
     */
    public function runQueue(int $seconds, ?callable $log = null): array
    {
        $t0 = time();
        $res = ['reviewed' => 0, 'failed' => 0, 'cost' => 0.0, 'budget_stopped' => false];
        $prev = $this->interactive;
        $this->interactive = true;
        try {
            while (time() - $t0 <= $seconds) {
                $item = $this->db->fetchOne("SELECT domain, vendor_name FROM vendor_privacy_queue ORDER BY requested_at, domain LIMIT 1");
                if (!$item) break;
                $claimed = $this->db->query("DELETE FROM vendor_privacy_queue WHERE domain = :d", [':d' => $item['domain']])->rowCount();
                if (!$claimed) continue;
                try {
                    $r = $this->reviewDomain($item['domain'], (string)$item['vendor_name'], true);
                    $res['reviewed']++;
                    $res['cost'] += $r['cost'];
                    if ($log) $log(sprintf('%s (requested): %s privacy=%s sharing=%s cost=$%.4f', $item['domain'], $r['outcome'], $r['privacy_risk'], $r['sharing_risk'], $r['cost']));
                } catch (VendorPrivacyBudgetReached $e) {
                    // Put it back; it runs once the limit resets.
                    self::queue($this->db, [$item['domain'] => $item['vendor_name']], 0);
                    $res['budget_stopped'] = true;
                    if ($log) $log('Stopped: ' . $e->getMessage());
                    break;
                } catch (Throwable $e) {
                    $res['failed']++;
                    $this->saveError($item['domain'], (string)$item['vendor_name'], $e->getMessage());
                    if ($log) $log($item['domain'] . ' (requested): FAILED ' . $e->getMessage());
                }
            }
        } finally {
            $this->interactive = $prev;
        }
        return $res;
    }

    /**
     * Queue the given vendors and start the queue runner. Shared by the Shadow
     * SaaS bulk action and the vendor page. Returns [queued count, error key or null].
     */
    public static function requestReview(Database $db, array $items, int $userId): array
    {
        if (($why = self::notReadyReason($db)) !== null) return [0, 'not_ready_' . $why];
        $items = array_slice($items, 0, self::MANUAL_MAX, true);
        if (!$items) return [0, 'none_selected'];
        $n = self::queue($db, $items, $userId);
        // A queue run already going will pick these up; otherwise start one.
        if (!self::isRunning(self::QUEUE_LOCK_FILE)) {
            $why = self::startBackground(['--queue', '--verbose'], self::QUEUE_LOCK_FILE);
            if ($why !== null && $why !== 'already_running') return [$n, 'start_' . $why];
        }
        return [$n, null];
    }
}
