<?php
/**
 * Who may change a FAIR analysis: its author, administrators and Cyber TPRM. Who may delete it: its author and
 * administrators. Legal changes only its own; auditors only read.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class FairAnalysisAccess
{
    /** Days without a change after which a draft that was never completed is deleted (cron/fair-draft-cleanup.php). */
    const DRAFT_DAYS = 5;

    /** Administrators by any of the ways to be one: the account flag, a super admin, or the Administrators group. */
    public static function isAdministrator(): bool
    {
        return Auth::getInstance()->isAdmin() || (bool)Session::getInstance()->get('is_super_admin') || hasGroup('administrator');
    }

    public static function mayEdit(int $authorId, int $userId): bool
    {
        return !hasGroup('auditor') && ($authorId === $userId || self::isAdministrator() || hasGroup('cyber_tprm'));
    }

    public static function mayDelete(int $authorId, int $userId): bool
    {
        return !hasGroup('auditor') && ($authorId === $userId || self::isAdministrator());
    }

    /** Delete one analysis for the signed-in user. False when it does not exist or is not theirs to delete. */
    public static function delete(Database $db, int $id, int $userId): bool
    {
        $row = $db->fetchOne('SELECT user_id, vendor_name, status FROM tprm_results WHERE id = :id', [':id' => $id]);
        if (!$row || !self::mayDelete((int)$row['user_id'], $userId)) return false;
        Auth::getInstance()->audit($userId, 'fair_analysis_delete', 'tprm_results', $id,
            ['old' => ['vendor_name' => $row['vendor_name'], 'status' => $row['status'], 'author' => (int)$row['user_id']]]);
        $db->delete('tprm_results', 'id = :id', [':id' => $id]);
        return true;
    }

    /** Delete the old drafts, each on the audit log. Returns how many; $dryRun only counts them. */
    public static function purgeDrafts(Database $db, bool $dryRun = false): int
    {
        $old = "status = 'draft' AND completed_at IS NULL AND updated_at < NOW() - INTERVAL " . self::DRAFT_DAYS . ' DAY';
        $rows = $db->fetchAll("SELECT id, user_id, vendor_name, updated_at FROM tprm_results WHERE $old ORDER BY id");
        // Changes to a completed analysis that were never submitted follow the same rule
        $n = (new FairPendingDrafts($db, new Encryption()))->purge(self::DRAFT_DAYS, $dryRun);
        if ($dryRun) return $n + count($rows);
        foreach ($rows as $r) {
            // Checked again here: someone may have saved or submitted it meanwhile
            if ($db->query("DELETE FROM tprm_results WHERE id = :id AND $old", [':id' => $r['id']])->rowCount() !== 1) continue;
            Auth::recordEvent(null, 'fair_draft_purge', 'tprm_results', (int)$r['id'],
                ['vendor_name' => $r['vendor_name'], 'status' => 'draft', 'author' => (int)$r['user_id'], 'last_change' => $r['updated_at']]);
            $n++;
        }
        return $n;
    }
}
