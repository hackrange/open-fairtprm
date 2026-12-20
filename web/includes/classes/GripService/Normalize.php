<?php
// GripService: Normalizing enums and breach history, breach counts and score buckets; cancel check and last sync. A
// trait of GripService: methods only; its constants and properties stay on the class.

trait GripServiceNormalize
{
    /** Return $val if it is one of $allowed (case-insensitive), in canonical case; else null. */
    public static function normalizeEnum($val, array $allowed): ?string
    {
        if (!is_string($val)) return null;
        foreach ($allowed as $a) {
            if (strcasecmp(trim($val), $a) === 0) return $a;
        }
        return null;
    }

    /**
     * Normalize Grip's gripData.breachHistory into [{date: Y-m-d|null, types: [..],
     * url: http(s) url|null}], newest first. Returns null when Grip sent no
     * history field at all (so callers can leave existing values alone), [] for
     * an empty history.
     */
    public static function normalizeBreachHistory($raw): ?array
    {
        if (!is_array($raw)) return null;
        $out = [];
        foreach ($raw as $b) {
            if (!is_array($b)) continue;
            $ts = isset($b['date']) && is_string($b['date']) ? strtotime($b['date']) : false;
            $types = [];
            foreach ((array)($b['breachTypes'] ?? []) as $t) {
                if (is_string($t) && trim($t) !== '') $types[] = mb_substr(trim($t), 0, 100);
            }
            $url = isset($b['url']) && is_string($b['url']) && preg_match('#^https?://#i', trim($b['url'])) ? mb_substr(trim($b['url']), 0, 2048) : null;
            $out[] = ['date' => $ts ? date('Y-m-d', $ts) : null, 'types' => array_slice($types, 0, 20), 'url' => $url];
        }
        usort($out, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
        return array_slice($out, 0, 100);
    }

    /** Number of breaches dated within the last $years years. */
    public static function countRecentBreaches(array $breaches, int $years): int
    {
        $cut = date('Y-m-d', strtotime("-{$years} years"));
        return count(array_filter($breaches, fn($b) => !empty($b['date']) && $b['date'] >= $cut));
    }

    public static function bucketScore($raw): ?int
    {
        if ($raw === null || $raw === '') return null;
        $n = (int)$raw;
        if ($n <= 0)  return 0;
        if ($n <= 20) return 1;
        if ($n <= 40) return 2;
        if ($n <= 60) return 3;
        if ($n <= 80) return 4;
        return 5;
    }

    /** True if an admin has requested this run be aborted (status flipped to 'aborting'). */
    private function isCancelled(int $logId): bool
    {
        try {
            $r = $this->db->fetchOne("SELECT status FROM shadow_saas_grip_sync_log WHERE id = :id", [':id' => $logId]);
            return $r && ($r['status'] ?? '') === 'aborting';
        } catch (Throwable $e) { return false; }
    }

    /** Latest sync log row, or null if none. */
    public function getLastSync(): ?array
    {
        try {
            $row = $this->db->fetchOne("SELECT * FROM shadow_saas_grip_sync_log ORDER BY id DESC LIMIT 1");
            return $row ?: null;
        } catch (Throwable $e) { return null; }
    }
}
