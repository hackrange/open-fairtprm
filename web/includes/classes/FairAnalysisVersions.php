<?php
/**
 * Every saved state of a FAIR analysis: its inputs, its figures and what they were based on. Saving an analysis again
 * changes tprm_results but never a version. A version is one encrypted record; it goes when its analysis is deleted.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class FairAnalysisVersions
{
    /** Columns of tprm_results that are stored as plain text. */
    public const PLAIN = ['id', 'user_id', 'vendor_name', 'vendor_domain', 'security_score', 'securityscorecard_rating', 'iso_27001_certified',
        'pii_record_count', 'spii_record_count', 'sox_record_count', 'risk_output', 'executive_summary', 'status', 'created_at', 'updated_at', 'completed_at'];

    public function __construct(private Database $db, private Encryption $encryption) {}

    /** Before an analysis is changed: keep the state it had, when it was saved before versions existed. */
    public function keepOriginal(int $analysisId): void
    {
        if ($this->db->fetchOne('SELECT id FROM fair_analysis_versions WHERE analysis_id = :a LIMIT 1', [':a' => $analysisId])) return;
        $row = $this->db->fetchOne('SELECT user_id, UNIX_TIMESTAMP(updated_at) AS saved FROM tprm_results WHERE id = :a', [':a' => $analysisId]);
        if ($row) $this->record($analysisId, (int)$row['user_id'], 'original', [], date('Y-m-d H:i:s', (int)$row['saved'] ?: time()));
    }

    /** Store the state the analysis has now. $basis: what the figures were worked out from. */
    public function record(int $analysisId, ?int $userId, string $event, array $basis = [], ?string $savedAt = null): void
    {
        $row = $this->db->fetchOne('SELECT * FROM tprm_results WHERE id = :a', [':a' => $analysisId]);
        if (!$row) return;
        foreach ($row as $k => $v) {
            if ($v !== null && $v !== '' && !in_array($k, self::PLAIN, true)) $row[$k] = $this->encryption->decrypt($v);
        }
        $this->db->insert('fair_analysis_versions', [
            'analysis_id' => $analysisId, 'saved_by' => $userId, 'saved_at' => $savedAt ?? date('Y-m-d H:i:s'), 'event' => $event, 'status' => $row['status'],
            'snapshot' => $this->encryption->encrypt(json_encode(['analysis' => $row, 'basis' => $basis],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)),
        ]);
    }

    /** The versions of one analysis, newest first, with the figure each one had. The caller has checked the access. */
    public function all(int $analysisId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT v.*, u.full_name FROM fair_analysis_versions v LEFT JOIN users u ON u.id = v.saved_by
              WHERE v.analysis_id = :a ORDER BY v.saved_at DESC, v.id DESC LIMIT 100', [':a' => $analysisId]
        );
        foreach ($rows as &$r) {
            $s = json_decode((string)$this->encryption->decrypt($r['snapshot']), true) ?: [];
            unset($r['snapshot']);
            $done = $r['status'] === 'completed';
            $r['ale'] = $done && is_numeric($s['analysis']['ale'] ?? null) ? (float)$s['analysis']['ale'] : null;
            $r['basis'] = !$done || !empty($s['basis']); // false: nobody recorded what the figures were worked out from
            $r['risk'] = $done ? (string)($s['analysis']['risk_output'] ?? '') : '';
        }
        return $rows;
    }

    /** One version of this analysis, decrypted, or null. */
    public function one(int $analysisId, int $versionId): ?array
    {
        $r = $this->db->fetchOne('SELECT * FROM fair_analysis_versions WHERE id = :v AND analysis_id = :a', [':v' => $versionId, ':a' => $analysisId]);
        $s = $r ? json_decode((string)$this->encryption->decrypt($r['snapshot']), true) : null;
        return is_array($s['analysis'] ?? null) ? ['saved_at' => $r['saved_at'], 'analysis' => $s['analysis'], 'basis' => $s['basis'] ?? []] : null;
    }
}
