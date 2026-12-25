<?php
/**
 * CertificateEvidence: the ISO 27001 certificates on file for a vendor, and who confirmed them. The one reader for FAIR
 * analyses and loss scenarios: a certificate counts only after a person has looked at it.
 *
 * A certificate is a document on the vendor's Documents tab ("document:<id>") or a file sent with a questionnaire
 * ("assessment:<id>"). Decisions are only ever added. Each keeps the dates and the file's hash as they were confirmed; when
 * the certificate is changed, switched off or deleted, the confirmation ends and the new state needs its own.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class CertificateEvidence
{
    public function __construct(private Database $db) {}

    /** Certificates on file now: subject, name, expiry, starts, covers (1, 0 or null), since (UTC), link, print. */
    private function onFile(int $vendorId): array
    {
        $day = fn($v): ?string => ($d = substr((string)$v, 0, 10)) > '0000-00-00' ? $d : null; $out = [];
        foreach ($this->db->fetchAll("SELECT id, file_uuid, original_filename, file_size, certification_type, certification_expiration_date, certification_valid_from, certification_covers_service, created_at
                FROM vendor_documents WHERE vendor_request_id = ? AND is_active = 1 AND certification_type LIKE '%ISO%27001%' ORDER BY id", [$vendorId]) as $d) {
            $out[] = ['subject' => 'document:' . $d['id'], 'name' => (string)$d['original_filename'], 'expiry' => $day($d['certification_expiration_date']), 'starts' => $day($d['certification_valid_from']),
                'covers' => $d['certification_covers_service'] === null ? null : (int)$d['certification_covers_service'], 'since' => $d['created_at'],
                'link' => 'api/vendor-document-download.php?uuid=' . rawurlencode($d['file_uuid']), 'file' => $d['file_uuid'] . '|' . $d['file_size']];
        }
        foreach ($this->db->fetchAll("SELECT va.id, va.uuid, va.completed_at, va.certificate_path, va.certificate_expiry, va.certificate_valid_from FROM vendor_assessments va
                JOIN assessment_templates t ON t.id = va.template_id WHERE va.vendor_request_id = ? AND va.status = 'completed' AND va.certificate_uploaded = 1 AND t.slug = 'iso-27001-2022' ORDER BY va.id", [$vendorId]) as $a) {
            $out[] = ['subject' => 'assessment:' . $a['id'], 'name' => '', 'expiry' => $day($a['certificate_expiry']), 'starts' => $day($a['certificate_valid_from']), 'covers' => null,
                'since' => gmdate('Y-m-d H:i:s', strtotime((string)$a['completed_at'])), 'link' => 'api/assessment-certificate-download.php?uuid=' . rawurlencode($a['uuid']), 'file' => (string)$a['certificate_path']];
        }
        foreach ($out as &$c) $c['print'] = hash('sha256', json_encode([$c['file'], $c['expiry'], $c['starts'], $c['covers']]));
        return $out;
    }

    /** Every decision about the vendor's certificates, oldest first. */
    private function decisions(int $vendorId): array
    {
        try {
            return $this->db->fetchAll('SELECT c.*, u.full_name FROM certificate_checks c LEFT JOIN users u ON u.id = c.decided_by WHERE c.vendor_request_id = ? ORDER BY c.id', [$vendorId]);
        } catch (Throwable $e) {
            error_log('Certificate checks: ' . $e->getMessage()); // until the database update has run, nothing is confirmed
            return [];
        }
    }

    /**
     * The certificates on file, each with its state: 'valid', 'unconfirmed', 'future' (starts later), 'scope' (does not cover
     * the service we use), 'undated' or 'expired'. 'check' is the decision that stands, 'changed' says that one ended.
     */
    public function all(int $vendorId): array
    {
        $last = []; $today = date('Y-m-d'); $out = [];
        foreach ($this->decisions($vendorId) as $d) $last[$d['subject']] = $d;
        foreach ($this->onFile($vendorId) as $c) {
            $d = $last[$c['subject']] ?? null; $stands = $d && $d['event'] === 'confirmed' && hash_equals($d['fingerprint'], $c['print']);
            $c['check'] = $stands ? $d : null; $c['changed'] = $d && !$stands && in_array($d['event'], ['confirmed', 'ended'], true);
            $c['state'] = match (true) {
                $c['expiry'] !== null && $c['expiry'] < $today => 'expired', // its last day still counts
                $c['covers'] === 0 => 'scope',
                $c['expiry'] === null => 'undated',
                !$stands => 'unconfirmed',
                $c['starts'] !== null && $c['starts'] > $today => 'future',
                default => 'valid',
            };
            $out[] = $c;
        }
        return $out;
    }

    /** Confirm a certificate as it was shown ($seen: its 'print'), or take that back. The caller has checked who may. False when it does not apply. */
    public function decide(int $vendorId, string $subject, bool $confirm, int $userId, ?string $seen = null): bool
    {
        $this->refresh($vendorId, null); // one changed without notice ends before the new state is decided
        $c = array_column($this->all($vendorId), null, 'subject')[$subject] ?? null;
        if ($c === null || ($seen !== null && !hash_equals($c['print'], $seen)) || ($confirm ? $c['state'] !== 'unconfirmed' : !$c['check'])) return false;
        $hash = $confirm ? $this->contentHash($subject) : (string)$c['check']['content_hash'];
        if ($hash === null) return false; // a file that does not open cannot have been checked
        $this->record($vendorId, $c, $confirm ? 'confirmed' : 'undone', $hash, $userId);
        return true;
    }

    /** End the confirmations whose certificate was changed, switched off or deleted. Called wherever that happens. */
    public function refresh(int $vendorId, ?int $userId): void
    {
        $now = array_column($this->onFile($vendorId), null, 'subject'); $last = [];
        foreach ($this->decisions($vendorId) as $d) $last[$d['subject']] = $d;
        foreach ($last as $subject => $d) {
            if ($d['event'] !== 'confirmed' || (isset($now[$subject]) && hash_equals($d['fingerprint'], $now[$subject]['print']))) continue;
            $this->record($vendorId, ['subject' => $subject, 'print' => $d['fingerprint'], 'expiry' => $d['valid_until'], 'starts' => $d['valid_from']], 'ended', $d['content_hash'], $userId);
        }
    }

    private function record(int $vendorId, array $c, string $event, string $hash, ?int $userId): void
    {
        $this->db->insert('certificate_checks', ['vendor_request_id' => $vendorId, 'subject' => $c['subject'], 'event' => $event, 'content_hash' => $hash, 'fingerprint' => $c['print'],
            'valid_from' => $c['starts'], 'valid_until' => $c['expiry'], 'decided_by' => $userId, 'decided_at' => gmdate('Y-m-d H:i:s')]);
        Auth::recordEvent($userId, 'certificate_' . $event, 'vendor_onboarding_requests', $vendorId, ['new' => ['certificate' => $c['subject'], 'valid_from' => $c['starts'], 'valid_until' => $c['expiry']]]);
    }

    /** The hash of the file itself, so that a renamed copy is known as the same certificate. Null when it does not open. */
    private function contentHash(string $subject): ?string
    {
        [$kind, $id] = explode(':', $subject); $sealed = null;
        if ($kind === 'document') $sealed = $this->db->fetchOne('SELECT encrypted_data FROM vendor_documents WHERE id = ?', [(int)$id])['encrypted_data'] ?? null;
        else {
            $path = (string)($this->db->fetchOne('SELECT certificate_path FROM vendor_assessments WHERE id = ?', [(int)$id])['certificate_path'] ?? '');
            if (!str_starts_with($path, 'db:')) return hash('sha256', 'path|' . $path); // kept outside the database by an old version
            $sealed = $this->db->fetchOne('SELECT encrypted_data FROM assessment_files WHERE file_uuid = ? AND assessment_id = ?', [substr($path, 3), (int)$id])['encrypted_data'] ?? null;
        }
        try { $bytes = $sealed === null ? '' : (string)(new Encryption())->decryptRaw($sealed); } catch (Throwable $e) { $bytes = ''; }
        return $bytes === '' ? null : hash('sha256', $bytes);
    }

    /**
     * The certificates as claims for FairClaims, times in UTC: one for each confirmation with what was confirmed, a withdrawal
     * where it ended, and an unverified one for each certificate nobody has confirmed. 'gap': the moment one ended is not known.
     *
     * @return array{claims:array,gap:bool}
     */
    public function claims(int $vendorId): array
    {
        $claims = []; $open = []; $gap = false; $now = array_column($this->all($vendorId), null, 'subject');
        $base = ['control' => 'iso_27001', 'family' => 'certificate', 'finding' => 'good', 'service' => '', 'event' => 'claim', 'supersedes' => null, 'verified' => true, 'covers' => 1];
        foreach ($this->decisions($vendorId) as $d) {
            $s = $d['subject'];
            if ($d['event'] === 'confirmed') {
                $open[$s] = $s . '#' . $d['id'];
                $claims[] = ['id' => $open[$s], 'root' => 'certificate:' . substr($d['content_hash'], 0, 40), 'observed_at' => $d['decided_at'], 'known_at' => $d['decided_at'], 'valid_from' => $d['valid_from'], 'valid_until' => $d['valid_until']] + $base;
            } elseif (isset($open[$s])) {
                $claims[] = ['id' => $s . '#' . $d['id'], 'root' => $open[$s], 'event' => 'withdrawal', 'supersedes' => $open[$s], 'observed_at' => $d['decided_at'], 'known_at' => $d['decided_at'], 'valid_from' => null, 'valid_until' => null] + $base;
                unset($open[$s]);
            }
        }
        foreach ($open as $s => $id) {
            if (!empty($now[$s]['check'])) continue;
            $gap = true; $at = array_column($claims, 'known_at', 'id')[$id]; // changed behind our back: it never counts
            $claims[] = ['id' => $id . '-', 'root' => $id, 'event' => 'withdrawal', 'supersedes' => $id, 'observed_at' => $at, 'known_at' => $at, 'valid_from' => null, 'valid_until' => null] + $base;
        }
        foreach ($now as $s => $c) if (!$c['check']) {
            $claims[] = ['id' => $s, 'root' => $s, 'observed_at' => $c['since'], 'known_at' => $c['since'], 'valid_from' => $c['starts'], 'valid_until' => $c['expiry'], 'verified' => false, 'covers' => $c['covers'] ?? 1] + $base;
        }
        return ['claims' => $claims, 'gap' => $gap];
    }
}
