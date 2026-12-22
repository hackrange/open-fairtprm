<?php
/**
 * Which vendor cases a user gets in lists and counts.
 *
 * One rule for the case lists, the sidebar and the dashboard, and the same one the vendor page applies when it
 * shows a vendor's cases: a list never names a case its reader could not see on the vendor's own page.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class CaseScope
{
    private const BASE = "%1\$sreference_type = 'vendor_onboarding_requests' AND (%1\$sparent_id IS NULL OR %1\$sparent_id = 0)";

    /**
     * 'own_closed' for procurement or legal without a wider role (closed cases they opened or were assigned, as on
     * the vendor page), 'vendors' for stakeholders (the vendors they are listed on), 'all' for the roles that read
     * every vendor, 'none' otherwise. The narrow roles are asked first: a wide flag must not undo them.
     */
    public static function mode(bool $procurementOnly, bool $stakeholderOnly, bool $readsAll): string
    {
        return $procurementOnly ? 'own_closed' : ($stakeholderOnly ? 'vendors' : ($readsAll ? 'all' : 'none'));
    }

    /**
     * The WHERE text and its positional values for top-level cases of one status ('open' or 'closed') in a mode,
     * or null when the reader gets none. $alias is the table alias with its dot ('a.') or empty.
     *
     * @return array{0:string,1:array}|null
     */
    public static function where(Database $db, string $mode, int $userId, string $status, string $alias = ''): ?array
    {
        $sql = sprintf(self::BASE, $alias) . ' AND ' . $alias . ($status === 'closed' ? "status = 'closed'" : "status IN ('open','in_progress')");
        if ($mode === 'all') return [$sql, []];
        if ($mode === 'own_closed') {
            if ($status !== 'closed') return null;
            return [$sql . " AND ({$alias}created_by = ? OR {$alias}assigned_to = ?)", [$userId, $userId]];
        }
        if ($mode === 'vendors') {
            $ids = array_map('intval', array_column($db->fetchAll(
                'SELECT request_id FROM vendor_onboarding_stakeholders WHERE user_id = :uid', [':uid' => $userId]), 'request_id'));
            if (!$ids) return null;
            return [$sql . " AND {$alias}reference_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
        }
        return null;
    }

    /** @return array{0:int,1:int} open and closed case counts for the reader */
    public static function counts(Database $db, string $mode, int $userId): array
    {
        $out = [];
        foreach (['open', 'closed'] as $status) {
            $w = self::where($db, $mode, $userId, $status);
            $out[] = $w === null ? 0 : (int)($db->fetchOne('SELECT COUNT(*) AS c FROM cyber_todo_activities WHERE ' . $w[0], $w[1])['c'] ?? 0);
        }
        return $out;
    }
}
