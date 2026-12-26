<?php
/**
 * FairPendingDrafts: changes to a completed FAIR analysis that nobody has submitted yet, one set for each analysis. The
 * completed result stays as it is until they are. Stored encrypted; they go when submitted, discarded or old.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairPendingDrafts
{
    public function __construct(private Database $db, private Encryption $encryption) {}

    /** The draft with its fields and who saved it, or null. The caller has checked the access. */
    public function get(int $analysisId): ?array
    {
        $r = $this->db->fetchOne('SELECT d.*, u.full_name FROM fair_analysis_drafts d LEFT JOIN users u ON u.id = d.saved_by WHERE d.analysis_id = ?', [$analysisId]);
        $fields = $r ? json_decode((string)$this->encryption->decrypt($r['fields']), true) : null;
        return is_array($fields) ? ['by' => (string)$r['full_name'], 'at' => $r['saved_at'], 'revision' => (int)$r['revision'], 'fields' => $fields] : null;
    }

    /** @param array<string,mixed> $fields as the form shows them */
    public function save(int $analysisId, ?int $userId, array $fields): void
    {
        $sealed = $this->encryption->encrypt(json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->db->query('INSERT INTO fair_analysis_drafts (analysis_id, saved_by, saved_at, revision, fields) VALUES (?, ?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE saved_by = VALUES(saved_by), saved_at = VALUES(saved_at), revision = revision + 1, fields = VALUES(fields)',
            [$analysisId, $userId, date('Y-m-d H:i:s'), $sealed]);
    }

    public function drop(int $analysisId): bool
    {
        return $this->db->query('DELETE FROM fair_analysis_drafts WHERE analysis_id = ?', [$analysisId])->rowCount() === 1;
    }

    /** What the analysis is at now: another value later says that somebody saved it in between. */
    public function stamp(int $analysisId): string
    {
        $r = $this->db->fetchOne('SELECT (SELECT COALESCE(MAX(id), 0) FROM fair_analysis_versions WHERE analysis_id = ?) AS v,
            (SELECT CONCAT(saved_at, revision) FROM fair_analysis_drafts WHERE analysis_id = ?) AS d', [$analysisId, $analysisId]);
        return hash('sha256', $r['v'] . '|' . $r['d']);
    }

    /** Who saved the analysis or its draft last. */
    public function lastBy(int $analysisId): string
    {
        $d = $this->get($analysisId);
        if ($d) return $d['by'];
        return (string)($this->db->fetchOne('SELECT u.full_name FROM fair_analysis_versions v LEFT JOIN users u ON u.id = v.saved_by WHERE v.analysis_id = ? ORDER BY v.id DESC LIMIT 1', [$analysisId])['full_name'] ?? '');
    }

    /** Delete the drafts nobody has changed for this many days. Returns how many; $dryRun only counts them. */
    public function purge(int $days, bool $dryRun = false): int
    {
        // Compared in the application's time zone, in which saved_at is written
        $before = date('Y-m-d H:i:s', time() - $days * 86400); $n = 0;
        foreach ($this->db->fetchAll('SELECT analysis_id, saved_by, saved_at FROM fair_analysis_drafts WHERE saved_at < ?', [$before]) as $r) {
            if (!$dryRun && $this->db->query('DELETE FROM fair_analysis_drafts WHERE analysis_id = ? AND saved_at < ?', [$r['analysis_id'], $before])->rowCount() !== 1) continue;
            if (!$dryRun) Auth::recordEvent(null, 'fair_draft_purge', 'tprm_results', (int)$r['analysis_id'], ['status' => 'changes not submitted', 'author' => (int)$r['saved_by'], 'last_change' => $r['saved_at']]);
            $n++;
        }
        return $n;
    }
}
