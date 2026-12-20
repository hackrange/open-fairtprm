<?php
// ContractRenewalService: Renewal alert settings and date helpers, and a contract's renewal standing. A trait of
// ContractRenewalService: methods only; its constants and properties stay on the class.

trait ContractRenewalServiceSettings
{

    // ------------------------------------------------------------------
    // Settings and pure date logic
    // ------------------------------------------------------------------

    private function config(string $key, string $default): string
    {
        $r = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = :k", [':k' => $key]);
        return $r && $r['config_value'] !== null ? (string)$r['config_value'] : $default;
    }

    public function alertsEnabled(): bool
    {
        return $this->config('clm_renewal_alerts_enabled', '1') === '1';
    }

    /** Alert milestones, largest first, each 1 to 365 days. */
    public function alertDays(): array
    {
        $days = array_values(array_unique(array_filter(array_map('intval', explode(',', $this->config('clm_renewal_alert_days', ''))),
                                                       fn($d) => $d >= 1 && $d <= 365)));
        if (!$days) $days = self::DEFAULT_ALERT_DAYS;
        rsort($days);
        return $days;
    }

    public function notifyGroups(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->config('clm_renewal_notify_groups', 'legal,procurement'))),
                                         fn($g) => preg_match('/^[a-z0-9_]{1,50}$/', $g)));
    }

    public function defaultTermMonths(): int
    {
        $m = (int)$this->config('clm_renewal_default_term_months', '12');
        return $m >= 1 && $m <= 120 ? $m : 12;
    }

    /**
     * Save the alert settings. Returns error keys (nothing saved if any).
     * Groups must be existing active groups; days are 1 to 365.
     */
    public function saveSettings(array $in): array
    {
        $errs = [];
        $days = array_values(array_unique(array_map('trim', explode(',', (string)($in['alert_days'] ?? '')))));
        $days = array_values(array_filter($days, fn($d) => $d !== ''));
        if (!$days || count($days) > 12 || array_filter($days, fn($d) => !ctype_digit($d) || (int)$d < 1 || (int)$d > 365)) $errs[] = 'contracts.rs_err_days';
        $valid = array_column($this->db->fetchAll("SELECT group_name FROM acl_groups WHERE is_active = 1"), 'group_name');
        $groups = array_values(array_unique(array_map('strval', (array)($in['groups'] ?? []))));
        if (array_diff($groups, $valid)) $errs[] = 'contracts.rs_err_groups';
        $term = trim((string)($in['default_term'] ?? ''));
        if (!ctype_digit($term) || (int)$term < 1 || (int)$term > 120) $errs[] = 'contracts.rs_err_term';
        if ($errs) return $errs;
        $intDays = array_map('intval', $days);
        rsort($intDays);
        $vals = ['clm_renewal_alerts_enabled' => !empty($in['enabled']) ? '1' : '0', 'clm_renewal_alert_days' => implode(',', $intDays),
                 'clm_renewal_notify_groups' => implode(',', $groups), 'clm_renewal_default_term_months' => (string)(int)$term];
        foreach ($vals as $k => $v) {
            $this->db->query("INSERT INTO app_config (config_key, config_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE config_value = :v2",
                             [':k' => $k, ':v' => $v, ':v2' => $v]);
        }
        return [];
    }

    /** The last day to give notice: expiration minus the notice period. */
    public static function noticeDeadline(?string $expiration, $noticeDays): ?string
    {
        if (!$expiration || $noticeDays === null || $noticeDays === '' || (int)$noticeDays <= 0) return null;
        $d = DateTime::createFromFormat('!Y-m-d', $expiration);
        return $d ? $d->modify('-' . (int)$noticeDays . ' days')->format('Y-m-d') : null;
    }

    /** Whole days from $today to $date (negative once past). */
    public static function daysUntil(?string $date, string $today): ?int
    {
        if (!$date) return null;
        $a = DateTime::createFromFormat('!Y-m-d', $today);
        $b = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$a || !$b) return null;
        return (int)$a->diff($b)->format('%r%a');
    }

    /** Add whole months, clamped to the month's last day (Jan 31 + 1 month = Feb 28/29). */
    public static function addMonths(string $date, int $months): string
    {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        $day = (int)$d->format('d');
        $first = (clone $d)->modify('first day of this month')->modify('+' . $months . ' months');
        $last = (int)$first->format('t');
        return $first->setDate((int)$first->format('Y'), (int)$first->format('m'), min($day, $last))->format('Y-m-d');
    }

    /** The application's today (app time zone), as the dates are business dates. */
    public static function today(): string
    {
        return (new DateTime('now'))->format('Y-m-d');
    }

    /**
     * Where a contract stands on renewal: the next key date, days left and a
     * level (overdue, urgent within 30 days, soon within 90, later, none).
     */
    public static function standing(array $k, ?string $today = null): array
    {
        $today = $today ?: self::today();
        $notice = $k['notice_deadline'] ?? null;
        $exp = $k['expiration_date'] ?? null;
        $type = (string)($k['renewal_type'] ?? 'fixed');
        $nDays = self::daysUntil($notice, $today);
        $eDays = self::daysUntil($exp, $today);
        if ($type === 'evergreen' && !$exp) return ['key' => null, 'date' => null, 'days' => null, 'level' => 'none'];
        if ($notice && $nDays !== null && $nDays >= 0 && ($k['renewal_decision'] ?? '') !== 'renew') {
            $key = 'notice'; $date = $notice; $days = $nDays;
        } elseif ($exp) {
            $key = 'expiry'; $date = $exp; $days = $eDays;
        } else {
            return ['key' => null, 'date' => null, 'days' => null, 'level' => 'none'];
        }
        $level = $days < 0 ? 'overdue' : ($days <= 30 ? 'urgent' : ($days <= 90 ? 'soon' : 'later'));
        return ['key' => $key, 'date' => $date, 'days' => $days, 'level' => $level];
    }
}
