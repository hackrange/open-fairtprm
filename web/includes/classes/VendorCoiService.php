<?php
/**
 * Certificates of insurance (COI).
 *
 * A vendor returns the COI form: the certificate is filed in the vendor's documents (type Contract,
 * "Certificate of Insurance"), its facts are kept in vendor_coi, and AI (when on) reads the certificate
 * as a cross-check. Contracts list the insurance they require; gaps() compares the two.
 */
require_once __DIR__ . '/VendorCoi/Ai.php';
require_once __DIR__ . '/VendorCoi/Requirements.php';
require_once __DIR__ . '/VendorCoi/Reminders.php';

class VendorCoiService
{
    use VendorCoiAi, VendorCoiRequirements, VendorCoiReminders;

    public const SLUG = 'coi-certificate-of-insurance';
    public const DOC_TYPE = 'Certificate of Insurance';
    public const COVERAGES = ['cyber', 'general_liability', 'professional', 'umbrella'];
    public const EXPIRING_DAYS = 30;
    private const MAX_LIMIT = 9999999999999.0;

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public static function templateId(Database $db): int
    {
        return (int)($db->fetchOne("SELECT id FROM assessment_templates WHERE slug = :s AND is_active = 1", [':s' => self::SLUG])['id'] ?? 0);
    }

    /** A limit as typed ("$1,000,000", "2M", "1.5 million"): a positive number, or null. */
    public static function parseLimit($raw): ?float
    {
        if ($raw === null || is_bool($raw) || is_array($raw)) return null;
        if (is_int($raw) || is_float($raw)) $n = (float)$raw;
        else {
            $s = strtolower(trim((string)$raw));
            $s = str_replace([',', '$', 'usd', ' '], '', $s);
            $mult = 1.0;
            if (preg_match('/^([0-9.]+)(m|mm|million)$/', $s, $m)) { $s = $m[1]; $mult = 1e6; }
            elseif (preg_match('/^([0-9.]+)(k|thousand)$/', $s, $m)) { $s = $m[1]; $mult = 1e3; }
            if (!preg_match('/^[0-9]+(\.[0-9]+)?$/', $s)) return null;
            $n = (float)$s * $mult;
        }
        return ($n > 0 && $n <= self::MAX_LIMIT) ? round($n, 2) : null;
    }

    /** Y-m-d, or null. */
    public static function parseDate($raw): ?string
    {
        $s = trim((string)$raw);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return null;
        [$y, $m, $d] = array_map('intval', explode('-', $s));
        return checkdate($m, $d, $y) && $y >= 1990 && $y <= 2200 ? $s : null;
    }

    /** Coverage map with only known keys and valid limits. */
    private static function cleanCoverages($in): array
    {
        $out = [];
        if (!is_array($in)) return $out;
        foreach (self::COVERAGES as $c) {
            $v = self::parseLimit($in[$c] ?? null);
            if ($v !== null) $out[$c] = $v;
        }
        return $out;
    }

    /**
     * A COI form was completed: file the certificate with the vendor, keep its facts, queue the AI read.
     * Runs once per assessment; anything else is ignored.
     */
    public function onAssessmentCompleted(int $assessmentId): void
    {
        $a = $this->db->fetchOne("SELECT va.id, va.vendor_request_id, va.created_by, t.slug FROM vendor_assessments va
                                    JOIN assessment_templates t ON t.id = va.template_id WHERE va.id = :id", [':id' => $assessmentId]);
        if (!$a || $a['slug'] !== self::SLUG || empty($a['vendor_request_id'])) return;
        if ($this->db->fetchOne("SELECT id FROM vendor_coi WHERE assessment_id = :a", [':a' => $assessmentId])) return;

        $ans = [];
        foreach ($this->db->fetchAll("SELECT q.field_name, r.response_value, r.file_path FROM vendor_assessment_responses r
                                       JOIN assessment_questions q ON q.id = r.question_id
                                      WHERE r.assessment_id = :a AND q.field_name LIKE 'coi\\_%'", [':a' => $assessmentId]) as $r) {
            $ans[(string)$r['field_name']] = $r;
        }
        $cov = [];
        foreach (self::COVERAGES as $c) $cov[$c] = $ans['coi_' . $c]['response_value'] ?? null;
        $cov = self::cleanCoverages($cov);
        $eff = self::parseDate($ans['coi_effective']['response_value'] ?? '');
        $exp = self::parseDate($ans['coi_expiration']['response_value'] ?? '');
        $insurer = mb_substr(trim((string)($ans['coi_insurer']['response_value'] ?? '')), 0, 255);
        $vid = (int)$a['vendor_request_id'];

        $file = null;
        if (preg_match('/^db:([0-9a-f-]{32,36})$/i', (string)($ans['coi_file']['file_path'] ?? ''), $m)) {
            // Only a file uploaded to this assessment.
            $file = $this->db->fetchOne("SELECT id, original_filename, mime_type, file_size, encrypted_data FROM assessment_files
                                          WHERE file_uuid = :u AND assessment_id = :a", [':u' => $m[1], ':a' => $assessmentId]);
        }
        $by = (int)$a['created_by'];
        if ($by > 0 && !$this->db->fetchOne("SELECT id FROM users WHERE id = :u", [':u' => $by])) $by = 0;

        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $docId = null;
            if ($file && $by > 0) {
                $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
                // The stored bytes are already encrypted with the app key; vendor documents use the same scheme.
                $docId = (int)$this->db->insert('vendor_documents', [
                    'file_uuid' => vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)),
                    'vendor_request_id' => $vid,
                    'document_type' => 'contract',
                    'contract_name' => self::DOC_TYPE . ($insurer !== '' ? ' - ' . mb_substr($insurer, 0, 180) : ''),
                    'contract_type' => self::DOC_TYPE,
                    'contract_creation_date' => $eff,
                    'contract_expiration_date' => $exp,
                    'is_active' => 1,
                    'description' => 'Returned with the COI form.',
                    'original_filename' => mb_substr((string)$file['original_filename'], 0, 255),
                    'mime_type' => (string)$file['mime_type'],
                    'file_size' => (int)$file['file_size'],
                    'encrypted_data' => $file['encrypted_data'],
                    'uploaded_by' => $by,
                ]);
            }
            $coiId = (int)$this->db->insert('vendor_coi', [
                'vendor_request_id' => $vid,
                'assessment_id' => $assessmentId,
                'document_id' => $docId,
                'insurer' => $insurer !== '' ? $insurer : null,
                'effective_date' => $eff,
                'expiration_date' => $exp,
                'coverages' => $this->enc()->encrypt(json_encode($cov)),
            ]);
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own) $this->db->rollback();
            throw $e;
        }
        if ($file && $by > 0) $this->queueAi($coiId, $file, $by);
    }

    /**
     * A certificate uploaded by hand on the vendor's Documents tab counts like a returned one: contracts and FAIR read
     * its dates and limits, and AI reads the file. $limits is what the person typed, by coverage.
     */
    public function onDocumentFiled(int $documentId, array $limits, int $userId): void
    {
        $d = $this->db->fetchOne('SELECT * FROM vendor_documents WHERE id = :id AND contract_type = :t', [':id' => $documentId, ':t' => self::DOC_TYPE]);
        if (!$d || $this->db->fetchOne('SELECT id FROM vendor_coi WHERE document_id = :d', [':d' => $documentId])) return;
        $coiId = (int)$this->db->insert('vendor_coi', [
            'vendor_request_id' => (int)$d['vendor_request_id'],
            'document_id' => $documentId,
            'effective_date' => $d['contract_creation_date'],
            'expiration_date' => $d['contract_expiration_date'],
            'coverages' => $this->enc()->encrypt(json_encode(self::cleanCoverages($limits))),
        ]);
        $this->queueAi($coiId, $d, $userId);
    }

    /** One vendor_coi row with its coverages (and the AI read) decrypted. */
    private function hydrate(?array $r): ?array
    {
        if (!$r) return null;
        $r['coverages'] = self::cleanCoverages(json_decode((string)$this->enc()->decrypt((string)$r['coverages']), true));
        $ai = $r['ai_result'] ? json_decode((string)$this->enc()->decrypt((string)$r['ai_result']), true) : null;
        $r['ai'] = is_array($ai) ? $ai : null;
        unset($r['ai_result']);
        $r['status'] = self::statusOf($r);
        return $r;
    }

    /** The vendor's COI that runs latest (the newest on file when dates tie or are missing). */
    public function latest(int $vendorRequestId): ?array
    {
        if ($vendorRequestId <= 0) return null;
        return $this->hydrate($this->db->fetchOne("SELECT * FROM vendor_coi WHERE vendor_request_id = :v
                     ORDER BY expiration_date IS NULL, expiration_date DESC, id DESC LIMIT 1", [':v' => $vendorRequestId]) ?: null);
    }

    /** The certificate whose period covers the day (the one that started last when periods overlap), or null. */
    public function inForce(int $vendorRequestId, ?string $asOf = null): ?array
    {
        if ($vendorRequestId <= 0) return null;
        return $this->hydrate($this->db->fetchOne("SELECT * FROM vendor_coi WHERE vendor_request_id = :v
                      AND expiration_date >= :d1 AND (effective_date IS NULL OR effective_date <= :d2)
                    ORDER BY effective_date IS NULL, effective_date DESC, id DESC LIMIT 1",
            [':v' => $vendorRequestId, ':d1' => $asOf ?? date('Y-m-d'), ':d2' => $asOf ?? date('Y-m-d')]) ?: null);
    }

    /** The next certificate that has not started on the day (the earliest start), or null. */
    public function upcoming(int $vendorRequestId, ?string $asOf = null): ?array
    {
        if ($vendorRequestId <= 0) return null;
        return $this->hydrate($this->db->fetchOne("SELECT * FROM vendor_coi WHERE vendor_request_id = :v AND effective_date > :d
                    ORDER BY effective_date, id DESC LIMIT 1", [':v' => $vendorRequestId, ':d' => $asOf ?? date('Y-m-d')]) ?: null);
    }

    /**
     * The certificate to judge the vendor's cover by on the day: the one in force; without one, the one that runs
     * latest (expired, undated or not started, which its status says). 'in_force' tells the two apart and 'next'
     * is a certificate on file that starts later, so an early renewal shows without counting before its first day.
     */
    public function assessed(int $vendorRequestId, ?string $asOf = null): ?array
    {
        $coi = $this->inForce($vendorRequestId, $asOf);
        $in = $coi !== null;
        $coi = $coi ?? $this->latest($vendorRequestId);
        if (!$coi) return null;
        $coi['in_force'] = $in;
        $next = $this->upcoming($vendorRequestId, $asOf);
        $coi['next'] = $next && (int)$next['id'] !== (int)$coi['id'] ? $next : null;
        return $coi;
    }

    /** current, expiring (within EXPIRING_DAYS), expired, future (not started yet), or undated. */
    public static function statusOf(array $coi): string
    {
        $exp = $coi['expiration_date'] ?? null;
        if (!$exp) return 'undated';
        $today = date('Y-m-d');
        if (!empty($coi['effective_date']) && $coi['effective_date'] > $today && $exp >= $today) return 'future';
        if ($exp < $today) return 'expired';
        return $exp <= date('Y-m-d', strtotime('+' . self::EXPIRING_DAYS . ' days')) ? 'expiring' : 'current';
    }

    /**
     * The limit to judge a coverage by: the lower of what the vendor entered and what AI read on the certificate.
     * Returns [limit|null, source: vendor|ai|both|null].
     */
    public static function effectiveLimit(array $coi, string $coverage): array
    {
        $v = $coi['coverages'][$coverage] ?? null;
        $a = isset($coi['ai']['coverages'][$coverage]) ? self::parseLimit($coi['ai']['coverages'][$coverage]) : null;
        if ($v !== null && $a !== null) return [min($v, $a), 'both'];
        if ($v !== null) return [$v, 'vendor'];
        if ($a !== null) return [$a, 'ai'];
        return [null, null];
    }

    /** Where what the vendor entered and what AI read disagree: [field => [vendor, ai]]. */
    public static function mismatches(array $coi): array
    {
        if (empty($coi['ai'])) return [];
        $out = [];
        foreach (self::COVERAGES as $c) {
            $v = $coi['coverages'][$c] ?? null;
            $a = self::parseLimit($coi['ai']['coverages'][$c] ?? null);
            if ($v !== null && $a !== null && abs($v - $a) > max(1.0, 0.01 * max($v, $a))) $out[$c] = [$v, $a];
        }
        foreach (['effective_date', 'expiration_date'] as $f) {
            $a = self::parseDate($coi['ai'][$f] ?? '');
            if (!empty($coi[$f]) && $a !== null && $a !== $coi[$f]) $out[$f] = [$coi[$f], $a];
        }
        return $out;
    }

    /**
     * Cyber cover for FAIR: the limit of the certificate in force on the day. Null when none is in force: an expired,
     * undated or not yet started certificate is never used for a calculation without a person entering the figure.
     */
    public function cyberLimit(int $vendorRequestId, ?string $asOf = null): ?float
    {
        $coi = $this->inForce($vendorRequestId, $asOf);
        return $coi ? self::effectiveLimit($coi, 'cyber')[0] : null;
    }
}
