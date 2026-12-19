<?php
/**
 * ContractService - Contract Lifecycle Management (Legal > Contracts).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Contracts move through statuses (Intake, Drafting, Legal Review,
 * Negotiation, Approval, Ready for Signature, Executed, Expired, Terminated)
 * and hold versions: every file is kept byte-for-byte (encrypted, SHA-256 of
 * the original) so what was sent or received can always be produced exactly.
 *
 * Who may do what (enforced here, not in the page):
 *   - view: admin, cyber_tprm, legal, procurement.
 *   - legal side (admin, cyber_tprm, legal): edit, upload, any status change,
 *     delegate. Ready for Signature locks the chosen version: no uploads until
 *     legal moves the contract back.
 *   - procurement: edits and uploads in Intake and Drafting, and may send the
 *     contract to Legal Review. During Legal Review, Negotiation and Approval
 *     procurement is view-only unless a legal-side user delegates edit rights
 *     on that contract (audited, revocable).
 *
 * Counterparty versions are compared with the version they were based on:
 * our text against the returned document with its tracked changes REJECTED.
 * Whatever differs was changed without track changes (a "silent" change).
 *
 * contract_events is a per-contract SHA-256 hash chain: each entry hashes the
 * previous one, so an edited or deleted row breaks verification.
 */

class ContractService
{
    const TYPES = ['msa', 'psa', 'sow', 'order_form', 'dpa', 'nda', 'baa', 'amendment', 'renewal', 'side_letter', 'license', 'other'];
    const STATUSES = ['intake', 'drafting', 'legal_review', 'negotiation', 'approval', 'ready_for_signature', 'executed', 'expired', 'terminated'];
    /** Procurement is view-only here unless delegated. */
    const LEGAL_HOLD = ['legal_review', 'negotiation', 'approval'];
    /** No new versions: the signature version is locked, or the contract is done. */
    const NO_UPLOAD = ['ready_for_signature', 'executed', 'expired', 'terminated'];
    const CLOSED = ['executed', 'expired', 'terminated'];
    const MAX_BYTES = 10 * 1024 * 1024;
    const PDF = 'application/pdf';

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public static function enabled(): bool
    {
        return VendorAssessmentService::moduleEnabled('clm');
    }

    /** A UTC DATETIME from these tables in the app's time zone. */
    public static function localTime(?string $utc): string
    {
        if (!$utc) return '';
        try {
            $d = new DateTime($utc, new DateTimeZone('UTC'));
            $d->setTimezone(new DateTimeZone(date_default_timezone_get()));
            return $d->format('Y-m-d H:i');
        } catch (Exception $e) {
            return (string)$utc;
        }
    }

    // ------------------------------------------------------------------
    // Access
    // ------------------------------------------------------------------

    /** The signed-in user's roles, as every check below takes them. */
    public static function ctx(): array
    {
        $auth = Auth::getInstance();
        $session = Session::getInstance();
        $u = $auth->getUser() ?: [];
        $ip = '';
        try { $ip = (string)Security::getInstance()->getClientIP(); } catch (Throwable $e) {}
        return [
            'uid' => (int)($u['id'] ?? 0),
            'name' => (string)($u['full_name'] ?? $u['username'] ?? ''),
            'admin' => (bool)($session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator')),
            'cyber' => hasGroup('cyber_tprm'),
            'legal' => hasGroup('legal'),
            'procurement' => hasGroup('procurement'),
            'ip' => $ip,
        ];
    }

    public static function isLegalSide(array $c): bool
    {
        return !empty($c['admin']) || !empty($c['cyber']) || !empty($c['legal']);
    }

    public static function canView(array $c): bool
    {
        return self::isLegalSide($c) || !empty($c['procurement']);
    }

    public function isDelegate(int $contractId, int $userId): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT id FROM contract_delegations WHERE contract_id = :c AND user_id = :u AND revoked_at IS NULL LIMIT 1",
            [':c' => $contractId, ':u' => $userId]);
    }

    public function canEdit(array $c, array $contract): bool
    {
        if (self::isLegalSide($c)) return true;
        if (empty($c['procurement'])) return false;
        $st = (string)$contract['status'];
        if (in_array($st, ['intake', 'drafting'], true)) return true;
        if (in_array($st, self::LEGAL_HOLD, true)) return $this->isDelegate((int)$contract['id'], (int)$c['uid']);
        return false;
    }

    public function canUpload(array $c, array $contract): bool
    {
        return !in_array((string)$contract['status'], self::NO_UPLOAD, true) && $this->canEdit($c, $contract);
    }

    /** Statuses this user may move the contract to. */
    public function allowedTransitions(array $c, array $contract): array
    {
        $st = (string)$contract['status'];
        if (self::isLegalSide($c)) return array_values(array_diff(self::STATUSES, [$st]));
        if (!empty($c['procurement'])) {
            if ($st === 'intake') return ['drafting', 'legal_review'];
            if ($st === 'drafting') return ['legal_review'];
        }
        return [];
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    public function get(int $id): ?array
    {
        $r = $this->db->fetchOne(
            "SELECT c.*, v.vendor_name, o.full_name AS owner_name, q.full_name AS requested_by_name,
                    po.full_name AS procurement_owner_name, du.full_name AS decided_by_name, pc.title AS parent_title
               FROM contracts c
               LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
               LEFT JOIN users po ON po.id = c.procurement_owner_id
               LEFT JOIN users du ON du.id = c.renewal_decided_by
               LEFT JOIN contracts pc ON pc.id = c.parent_contract_id
               LEFT JOIN users o ON o.id = c.legal_owner_id
               LEFT JOIN users q ON q.id = c.requested_by
              WHERE c.id = :id", [':id' => $id]);
        return $r ?: null;
    }

    public function listContracts(string $view = 'active', string $search = '', string $status = '', string $type = ''): array
    {
        $where = [];
        $p = [];
        if (in_array($status, self::STATUSES, true)) { $where[] = 'c.status = :fst'; $p[':fst'] = $status; }
        if (in_array($type, self::TYPES, true)) { $where[] = 'c.contract_type = :fty'; $p[':fty'] = $type; }
        if ($view === 'active') $where[] = "c.status NOT IN ('executed', 'expired', 'terminated')";
        elseif ($view === 'review') $where[] = "c.status IN ('legal_review', 'negotiation', 'approval')";
        elseif ($view === 'signature') $where[] = "c.status = 'ready_for_signature'";
        elseif ($view === 'closed') $where[] = "c.status IN ('executed', 'expired', 'terminated')";
        $search = trim($search);
        if ($search !== '') {
            $where[] = "(c.title LIKE :s1 OR c.counterparty_name LIKE :s2 OR v.vendor_name LIKE :s3)";
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $p += [':s1' => $like, ':s2' => $like, ':s3' => $like];
        }
        $sql = "SELECT c.id, c.title, c.contract_type, c.status, c.counterparty_name, c.expiration_date, c.updated_at,
                       c.contract_value, c.currency, c.external_ref, c.renewal_type, c.notice_deadline, v.vendor_name, o.full_name AS owner_name,
                       (SELECT MAX(version_no) FROM contract_versions WHERE contract_id = c.id) AS latest_version,
                       (SELECT silent_count FROM contract_versions WHERE contract_id = c.id ORDER BY version_no DESC LIMIT 1) AS latest_silent,
                       (SELECT hidden_count FROM contract_versions WHERE contract_id = c.id ORDER BY version_no DESC LIMIT 1) AS latest_hidden,
                       (SELECT v2.version_no FROM contract_portal_messages m JOIN contract_versions v2 ON v2.id = m.version_id
                         WHERE m.contract_id = c.id AND m.kind = 'agreed' ORDER BY m.id DESC LIMIT 1) AS agreed_version
                  FROM contracts c
                  LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
                  LEFT JOIN users o ON o.id = c.legal_owner_id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY c.updated_at DESC LIMIT 1000";
        return $this->db->fetchAll($sql, $p);
    }

    public function counts(): array
    {
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total,
                SUM(status NOT IN ('executed', 'expired', 'terminated')) AS active,
                SUM(status IN ('legal_review', 'negotiation', 'approval')) AS review,
                SUM(status = 'ready_for_signature') AS signature,
                SUM(status IN ('executed', 'expired', 'terminated')) AS closed
              FROM contracts") ?: [];
        $renewals = 0;
        try { $renewals = (new ContractRenewalService($this->db, $this))->countUpcoming(); } catch (Throwable $e) { /* before the v2.6.2.sql columns exist */ }
        return array_map('intval', ['all' => $r['total'] ?? 0, 'active' => $r['active'] ?? 0, 'review' => $r['review'] ?? 0,
                                    'signature' => $r['signature'] ?? 0, 'closed' => $r['closed'] ?? 0, 'renewals' => $renewals]);
    }

    /** Versions without file bytes or text. */
    public function versions(int $contractId): array
    {
        return $this->db->fetchAll(
            "SELECT v.id, v.contract_id, v.version_no, v.source, v.based_on_version_id, v.original_filename, v.mime_type,
                    v.file_size, v.sha256, v.tracked_insertions, v.tracked_deletions, v.tracked_formatting, v.comment_count,
                    v.hidden_count, v.risk_count, v.silent_count, v.note, v.uploaded_at, v.uploaded_by, u.full_name AS uploaded_by_name,
                    v.portal_link_id, pl.recipient_email AS portal_email, pl.recipient_name AS portal_name
               FROM contract_versions v LEFT JOIN users u ON u.id = v.uploaded_by
               LEFT JOIN contract_portal_links pl ON pl.id = v.portal_link_id
              WHERE v.contract_id = :c ORDER BY v.version_no DESC", [':c' => $contractId]);
    }

    public function version(int $contractId, int $versionId): ?array
    {
        $r = $this->db->fetchOne("SELECT * FROM contract_versions WHERE id = :v AND contract_id = :c",
                                 [':v' => $versionId, ':c' => $contractId]);
        return $r ?: null;
    }

    public function versionBytes(array $v): string
    {
        $b = $this->enc()->decryptRaw($v['encrypted_data']);
        if (!is_string($b) || !hash_equals((string)$v['sha256'], hash('sha256', $b))) {
            throw new RuntimeException('contracts.err_integrity');
        }
        return $b;
    }

    public function versionText(array $v, string $view = 'accepted'): array
    {
        $col = $view === 'rejected' ? 'text_rejected' : 'text_accepted';
        if (empty($v[$col])) return [];
        $d = $this->enc()->decrypt($v[$col]);
        return is_array($d) ? $d : [];
    }

    public function versionAnalysis(array $v): array
    {
        if (empty($v['analysis'])) return [];
        $d = $this->enc()->decrypt($v['analysis']);
        return is_array($d) ? $d : [];
    }

    const PART_MARKERS = ['[Headers]', '[Footers]', '[Footnotes]', '[Endnotes]'];

    /** Split Word text into body and the header/footer/note parts after it. */
    private static function splitParts(array $t): array
    {
        $cut = false;
        foreach (self::PART_MARKERS as $m) {
            $k = array_search($m, $t, true);
            if ($k !== false && ($cut === false || $k < $cut)) $cut = $k;
        }
        if ($cut === false) return [$t, []];
        return [array_slice($t, 0, $cut), array_values(array_diff(array_slice($t, $cut), self::PART_MARKERS))];
    }

    /**
     * Make two texts comparable. A PDF has no parts: its printed headers and
     * footers are lines in the text, so a Word side keeps only its body and
     * the PDF side drops lines equal to the Word side's headers and footers.
     */
    public static function comparable(array $a, bool $aPdf, array $b, bool $bPdf): array
    {
        if ($aPdf === $bPdf) return [$a, $b];
        [$wordBody, $extras] = $aPdf ? self::splitParts($b) : self::splitParts($a);
        $drop = array_flip(array_map([TextDiff::class, 'normalize'], $extras));
        $pdf = array_values(array_filter($aPdf ? $a : $b, fn($p) => !isset($drop[TextDiff::normalize((string)$p)])));
        return $aPdf ? [$pdf, $wordBody] : [$wordBody, $pdf];
    }

    /** Redline between two versions of one contract (accepted views). */
    public function compare(int $contractId, int $fromId, int $toId): array
    {
        $a = $this->version($contractId, $fromId);
        $b = $this->version($contractId, $toId);
        if (!$a || !$b) throw new InvalidArgumentException('contracts.err_version');
        $aPdf = $a['mime_type'] === self::PDF; $bPdf = $b['mime_type'] === self::PDF;
        [$ta, $tb] = self::comparable($this->versionText($a, 'accepted'), $aPdf, $this->versionText($b, 'accepted'), $bPdf);
        $red = TextDiff::redline($ta, $tb);
        $pdf = $aPdf || $bPdf;
        return ['from' => $a, 'to' => $b, 'redline' => $red, 'pdf' => $pdf];
    }

    /**
     * Word redline between two compared versions. With LibreOffice and two
     * Word versions it is the formatting-preserving compare of the documents
     * themselves; otherwise (a PDF on either side, or no LibreOffice in this
     * container) the text redline. Returns [bytes, 'formatted'|'text'].
     */
    public function redline(array $contract, array $cmp, string $author): array
    {
        if (!$cmp['pdf'] && ContractOffice::available()) {
            try {
                $label = sprintf('Compare v%d to v%d', $cmp['from']['version_no'], $cmp['to']['version_no']);
                return [ContractOffice::compare($this->versionBytes($cmp['from']), $this->versionBytes($cmp['to']),
                                                $label, gmdate('Y-m-d\TH:i:s\Z')), 'formatted'];
            } catch (ContractOfficeException $e) {
                error_log('contracts: formatted redline unavailable, using text redline: ' . $e->getMessage());
            }
        }
        return [$this->redlineDocx($contract, $cmp, $author), 'text'];
    }

    /** A PDF of a version: PDFs as stored, Word versions printed with every tracked change accepted. */
    public function versionPdf(array $v): string
    {
        $bytes = $this->versionBytes($v);
        return $v['mime_type'] === self::PDF ? $bytes : ContractOffice::pdf($bytes);
    }

    /**
     * Why a version cannot be the one signed (i18n keys; empty = it can).
     * A signature copy must read the same to everyone who opens it: no open
     * tracked changes or comments, no text a reader cannot see, and nothing
     * that can change the text after signing (fields or links that pull
     * outside content, embedded or external objects). Edit protection alone
     * is not a reason.
     */
    public function finalityIssues(array $v): array
    {
        $issues = [];
        if ((int)$v['tracked_insertions'] + (int)$v['tracked_deletions'] + (int)$v['tracked_formatting'] > 0) $issues[] = 'contracts.final_tracked';
        if ((int)$v['comment_count'] > 0) $issues[] = 'contracts.final_comments';
        if ((int)$v['hidden_count'] > 0) {
            // Counted again from the analysis: versions stored before placeholders were told apart.
            $full = isset($v['analysis']) ? $v : $this->version((int)$v['contract_id'], (int)$v['id']);
            $an = $full ? $this->versionAnalysis($full) : [];
            if (!$full || !isset($an['hidden']) || ContractDocx::realHidden($an['hidden'])) $issues[] = 'contracts.final_hidden';
        }
        if ((int)$v['risk_count'] > 0) {
            $full = isset($v['analysis']) ? $v : $this->version((int)$v['contract_id'], (int)$v['id']);
            $risks = $full ? ($this->versionAnalysis($full)['risks'] ?? []) : [];
            if (array_filter($risks, fn($r) => ($r['code'] ?? '') !== 'protected')) $issues[] = 'contracts.final_risks';
        }
        return $issues;
    }

    public function redlineDocx(array $contract, array $cmp, string $author): string
    {
        $head = [
            (string)$contract['title'],
            sprintf('v%d (%s) -> v%d (%s)', $cmp['from']['version_no'], $cmp['from']['original_filename'],
                    $cmp['to']['version_no'], $cmp['to']['original_filename']),
        ];
        return ContractDocx::buildRedline($cmp['redline'], $head, $author !== '' ? $author : 'FairTPRM',
                                         gmdate('Y-m-d\TH:i:s\Z'), (string)$contract['title']);
    }

    public function delegations(int $contractId): array
    {
        return $this->db->fetchAll(
            "SELECT d.id, d.user_id, d.granted_at, u.full_name, u.username, g.full_name AS granted_by_name
               FROM contract_delegations d JOIN users u ON u.id = d.user_id LEFT JOIN users g ON g.id = d.granted_by
              WHERE d.contract_id = :c AND d.revoked_at IS NULL ORDER BY d.granted_at", [':c' => $contractId]);
    }

    public function groupMembers(string $group): array
    {
        return $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.full_name, u.username FROM users u
               JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups g ON g.id = ug.group_id
              WHERE g.group_name = :g AND g.is_active = 1 AND u.is_active = 1 ORDER BY u.full_name", [':g' => $group]);
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    private function cleanDetails(array $c, array $in, bool $legalSide): array
    {
        $title = trim((string)($in['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 200) throw new InvalidArgumentException('contracts.err_title');
        $type = (string)($in['contract_type'] ?? 'other');
        if (!in_array($type, self::TYPES, true)) throw new InvalidArgumentException('contracts.err_type');
        $vendor = (int)($in['vendor_request_id'] ?? 0);
        if ($vendor && !$this->db->fetchOne("SELECT id FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vendor])) {
            throw new InvalidArgumentException('contracts.err_vendor');
        }
        $value = trim((string)($in['contract_value'] ?? ''));
        if ($value !== '' && (!is_numeric($value) || (float)$value < 0 || (float)$value > 1e13)) throw new InvalidArgumentException('contracts.err_value');
        $cur = strtoupper(trim((string)($in['currency'] ?? 'USD')));
        if (!preg_match('/^[A-Z]{3}$/', $cur)) throw new InvalidArgumentException('contracts.err_currency');
        $dates = [];
        foreach (['effective_date', 'expiration_date'] as $k) {
            $d = trim((string)($in[$k] ?? ''));
            if ($d === '') { $dates[$k] = null; continue; }
            $dt = DateTime::createFromFormat('!Y-m-d', $d);
            if (!$dt || $dt->format('Y-m-d') !== $d) throw new InvalidArgumentException('contracts.err_date');
            $dates[$k] = $d;
        }
        if ($dates['effective_date'] && $dates['expiration_date'] && $dates['expiration_date'] < $dates['effective_date']) {
            throw new InvalidArgumentException('contracts.err_date_order');
        }
        $out = [
            'title' => $title, 'contract_type' => $type, 'vendor_request_id' => $vendor ?: null,
            'counterparty_name' => mb_substr(trim((string)($in['counterparty_name'] ?? '')), 0, 255),
            'contract_value' => $value === '' ? null : round((float)$value, 2), 'currency' => $cur,
            'effective_date' => $dates['effective_date'], 'expiration_date' => $dates['expiration_date'],
            'description' => mb_substr(trim((string)($in['description'] ?? '')), 0, 5000),
        ];
        if ($out['vendor_request_id'] === null && $out['counterparty_name'] === '') throw new InvalidArgumentException('contracts.err_party');
        if ($legalSide && array_key_exists('legal_owner_id', $in)) {
            $owner = (int)$in['legal_owner_id'];
            if ($owner && !in_array($owner, array_map(fn($u) => (int)$u['id'], $this->ownerCandidates()), true)) {
                throw new InvalidArgumentException('contracts.err_owner');
            }
            $out['legal_owner_id'] = $owner ?: null;
        }
        return $out;
    }

    /** Legal owners: legal group members, plus admins and Cyber TPRM. */
    public function ownerCandidates(): array
    {
        $seen = [];
        foreach (['legal', 'cyber_tprm', 'administrator'] as $g) {
            foreach ($this->groupMembers($g) as $u) $seen[(int)$u['id']] = $u;
        }
        foreach ($this->db->fetchAll("SELECT id, full_name, username FROM users WHERE is_admin = 1 AND is_active = 1") as $u) $seen[(int)$u['id']] = $u;
        uasort($seen, fn($a, $b) => strcasecmp((string)$a['full_name'], (string)$b['full_name']));
        return array_values($seen);
    }

    public function create(array $c, array $in): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canView($c)) throw new RuntimeException('contracts.err_denied');
        $row = $this->cleanDetails($c, $in, self::isLegalSide($c));
        $row['status'] = 'intake';
        $row['requested_by'] = $c['uid'] ?: null;
        $row['status_changed_at'] = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $id = (int)$this->db->insert('contracts', $row);
            $this->logEvent($id, $c, 'created', ['title' => $row['title'], 'type' => $row['contract_type'],
                                                  'vendor_request_id' => $row['vendor_request_id'], 'counterparty' => $row['counterparty_name']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_create', 'contracts', $id, ['new' => $row]);
        return $id;
    }

    public function updateDetails(array $c, int $id, array $in): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canEdit($c, $contract)) throw new RuntimeException('contracts.err_locked');
        $row = $this->cleanDetails($c, $in, self::isLegalSide($c));
        $old = array_intersect_key($contract, $row);
        $changed = array_filter($row, fn($v, $k) => (string)($old[$k] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
        if (!$changed) return;
        $this->db->beginTransaction();
        try {
            $this->db->update('contracts', $changed, 'id = :id', [':id' => $id]);
            if (array_key_exists('expiration_date', $changed)) (new ContractRenewalService($this->db, $this))->syncNoticeDeadline($id);
            $this->logEvent($id, $c, 'details_updated', ['old' => array_intersect_key($old, $changed), 'new' => $changed]);
            // The copy filed with the vendor follows the contract's term.
            if (array_key_exists('expiration_date', $changed)) (new ContractFiledDates($this->db, $this))->sync($c, $id, 'details');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_update', 'contracts', $id,
                          ['old' => array_intersect_key($old, $changed), 'new' => $changed]);
    }

    public function changeStatus(array $c, int $id, string $to, ?int $signatureVersionId = null, string $note = '', ?string $finalOverride = null,
                                 ?int $finalCoveredBy = null, ?string $execReason = null): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!in_array($to, $this->allowedTransitions($c, $contract), true)) throw new RuntimeException('contracts.err_transition');
        $note = mb_substr(trim($note), 0, 1000);
        // Executed by hand (no signature record) is an exception: a reason now, a second legal user reviews it.
        // Signing in FairTPRM or recording a copy signed elsewhere are the evidence paths.
        $exec = null;
        if ($to === 'executed') {
            if (!class_exists('ContractExecutionService')) require_once __DIR__ . '/ContractExecutionService.php';
            $exec = ContractExecutionService::exceptionReason($execReason);
        }
        $set = ['status' => $to, 'status_changed_at' => gmdate('Y-m-d H:i:s')];
        $detail = ['from' => $contract['status'], 'to' => $to];
        if ($to === 'ready_for_signature') {
            $vid = $signatureVersionId ?: (int)($this->db->fetchOne(
                "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0);
            $v = $vid ? $this->version($id, $vid) : null;
            if (!$v) throw new InvalidArgumentException('contracts.err_signature_version');
            if ($this->finalityIssues($v)) throw new RuntimeException('contracts.err_not_final');
            // Final review gate (CLM setting): a passing final review of this version, or a reason.
            if (!class_exists('ContractReviewService')) require_once __DIR__ . '/ContractReviewService.php';
            // $finalCoveredBy: the agreed version a clean copy was made from (same text, changes accepted).
            $gate = (new ContractReviewService($this->db))->finalGate($c, $id, $finalCoveredBy ?: (int)$v['id'], $finalOverride, (bool)$finalCoveredBy);
            $set['signature_version_id'] = (int)$v['id'];
            $detail += ['signature_version' => (int)$v['version_no'], 'sha256' => $v['sha256'], 'final_review' => $gate];
            if ($gate === 'overridden') $detail['final_override'] = mb_substr(trim((string)$finalOverride), 0, 1000);
        } elseif ($to === 'executed' && $contract['status'] !== 'ready_for_signature') {
            // Marked executed without the signature step: same gate, on the newest version.
            $nv = (int)($this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0);
            if ($nv) {
                if (!class_exists('ContractReviewService')) require_once __DIR__ . '/ContractReviewService.php';
                $detail['final_review'] = (new ContractReviewService($this->db))->finalGate($c, $id, $nv, $finalOverride);
                if ($detail['final_review'] === 'overridden') $detail['final_override'] = mb_substr(trim((string)$finalOverride), 0, 1000);
            }
        } elseif ($to !== 'executed' && $contract['status'] === 'ready_for_signature') {
            $set['signature_version_id'] = null;
            $detail['unlocked_version_id'] = (int)$contract['signature_version_id'];
        }
        if ($note !== '') $detail['note'] = $note;
        if ($exec !== null) $detail += ['execution' => 'exception', 'execution_reason' => $exec];
        $this->db->beginTransaction();
        try {
            $this->db->update('contracts', $set, 'id = :id', [':id' => $id]);
            $this->logEvent($id, $c, 'status_changed', $detail);
            if ($exec !== null) {
                $ev = (int)($contract['signature_version_id'] ?: ($this->db->fetchOne(
                    "SELECT id FROM contract_versions WHERE contract_id = :c ORDER BY version_no DESC LIMIT 1", [':c' => $id])['id'] ?? 0));
                (new ContractExecutionService($this->db))->record($id, 'exception', 'exception_pending', null, $ev ?: null, '', $exec, (int)$c['uid'] ?: null);
            }
            // A signature request is for the locked version: it ends when the lock does.
            if ($contract['status'] === 'ready_for_signature' && $to !== 'ready_for_signature') {
                require_once __DIR__ . '/ContractSignatureService.php';
                (new ContractSignatureService($this->db, $this))->voidOpenFor($c, $id, 'status: ' . $to);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_status', 'contracts', $id,
                          ['old' => ['status' => $contract['status']], 'new' => $detail]);
    }

    /**
     * Store a version. $path is the uploaded temp file; it is kept unchanged.
     * Only .docx (not macro-enabled) and PDF are accepted; files are virus
     * scanned. Returns the new version id.
     */
    // ------------------------------------------------------------------
    // Comments. Word comments live in the file; each one is internal or
    // shared (contract_comment_visibility). Defaults fail safe: every comment
    // in one of our own versions, and any comment written by one of our users,
    // is internal until someone marks it shared. Internal notes
    // (contract_notes) never go into a file.
    // ------------------------------------------------------------------

    /** Lower-cased names our users go by (full name and username). */
    private function ourNames(): array
    {
        $n = [];
        foreach ($this->db->fetchAll("SELECT full_name, username FROM users") as $u) {
            foreach ([$u['full_name'], $u['username']] as $x) { $x = mb_strtolower(trim((string)$x)); if ($x !== '') $n[$x] = true; }
        }
        return $n;
    }

    /** Word comments of one version with their visibility. */
    public function comments(int $contractId, int $versionId): array
    {
        $v = $this->version($contractId, $versionId);
        if (!$v || $v['mime_type'] === self::PDF) return [];
        $list = ContractDocx::listComments($this->versionBytes($v));
        if (!$list) return [];
        $flags = [];
        foreach ($this->db->fetchAll("SELECT comment_id, visibility FROM contract_comment_visibility WHERE version_id = :v", [':v' => (int)$v['id']]) as $f) $flags[$f['comment_id']] = $f['visibility'];
        $ours = $this->ourNames();
        foreach ($list as &$c) {
            $mine = isset($ours[mb_strtolower(trim($c['author']))]);
            $c['ours'] = $mine;
            $c['set'] = isset($flags[$c['id']]);
            $c['visibility'] = $flags[$c['id']] ?? (($v['source'] === 'internal' || $mine) ? 'internal' : 'shared');
        }
        unset($c);
        // A reply to an internal comment cannot be shared on its own.
        $vis = array_column($list, 'visibility', 'id');
        foreach ($list as &$c) if ($c['parent'] !== '' && ($vis[$c['parent']] ?? '') === 'internal') $c['visibility'] = 'internal';
        unset($c);
        return $list;
    }

    public function canComment(array $c, array $contract): bool
    {
        return self::canView($c) && (self::isLegalSide($c) || $this->canUpload($c, $contract));
    }

    public function setCommentVisibility(array $c, int $contractId, int $versionId, string $commentId, string $visibility): void
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canComment($c, $contract)) throw new RuntimeException('contracts.err_denied');
        if (!in_array($visibility, ['internal', 'shared'], true)) throw new InvalidArgumentException('contracts.err_generic');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if (!in_array($commentId, array_column($this->comments($contractId, $versionId), 'id'), true)) throw new InvalidArgumentException('contracts.err_not_found');
        $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, :vis, :u)
                          ON DUPLICATE KEY UPDATE visibility = VALUES(visibility), set_by = VALUES(set_by), set_at = CURRENT_TIMESTAMP",
                         [':v' => (int)$v['id'], ':c' => $commentId, ':vis' => $visibility, ':u' => $c['uid'] ?: null]);
        $this->logEvent($contractId, $c, 'comment_visibility', ['version' => (int)$v['version_no'], 'comment_id' => $commentId, 'visibility' => $visibility]);
    }

    /** Carry visibility choices to a version made from another one (same comment ids). */
    /**
     * Carry comment visibility into a version made from another one (restore,
     * applied suggestions, comment added, changes resolved). The EFFECTIVE
     * visibility is carried, defaults included: a new version of ours must not
     * quietly turn the other party's own comments internal (the default for
     * comments in our versions), nor make an internal one shared.
     */
    public function copyCommentFlags(int $fromVersionId, int $toVersionId): void
    {
        $this->db->query("INSERT IGNORE INTO contract_comment_visibility (version_id, comment_id, visibility, set_by, set_at)
                          SELECT :to, comment_id, visibility, set_by, set_at FROM contract_comment_visibility WHERE version_id = :from",
                         [':to' => $toVersionId, ':from' => $fromVersionId]);
        $row = $this->db->fetchOne("SELECT contract_id FROM contract_versions WHERE id = :v", [':v' => $fromVersionId]);
        if (!$row) return;
        foreach ($this->comments((int)$row['contract_id'], $fromVersionId) as $cm) {
            if ($cm['set']) continue;
            $this->db->query("INSERT IGNORE INTO contract_comment_visibility (version_id, comment_id, visibility, set_by, set_at)
                              VALUES (:v, :c, :vis, NULL, CURRENT_TIMESTAMP)", [':v' => $toVersionId, ':c' => (string)$cm['id'], ':vis' => $cm['visibility']]);
        }
    }

    public function notes(int $contractId, int $versionId): array
    {
        $rows = $this->db->fetchAll("SELECT n.id, n.body, n.quote, n.created_by, n.created_at, u.full_name, u.username
                                       FROM contract_notes n LEFT JOIN users u ON u.id = n.created_by
                                      WHERE n.contract_id = :c AND n.version_id = :v ORDER BY n.id",
                                    [':c' => $contractId, ':v' => $versionId]);
        foreach ($rows as &$r) {
            $b = $this->enc()->decrypt((string)$r['body']); $r['body'] = is_string($b) ? $b : '';
            $q = $r['quote'] !== null && $r['quote'] !== '' ? $this->enc()->decrypt((string)$r['quote']) : '';
            $r['quote'] = is_string($q) ? $q : '';
            $r['author'] = (string)($r['full_name'] ?: $r['username'] ?: '');
            unset($r['full_name'], $r['username']);
        }
        unset($r);
        return $rows;
    }

    private static function cleanText(string $s, int $max): string
    {
        return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', mb_scrub($s, 'UTF-8')) ?? ''), 0, $max);
    }

    /** Find the one visible paragraph of a version that contains $quote. */
    private function paragraphWith(array $v, string $quote): string
    {
        $q = TextDiff::normalize($quote);
        $hits = [];
        foreach ($this->versionText($v, 'accepted') as $p) {
            if ($q !== '' && str_contains(TextDiff::normalize((string)$p), $q)) $hits[] = (string)$p;
        }
        if (count($hits) !== 1) throw new InvalidArgumentException('contracts.err_comment_anchor');
        return $hits[0];
    }

    /**
     * Add a comment. 'internal': a note kept only in FairTPRM. 'shared': a real
     * Word comment, written into a new version of the latest Word file (upload
     * locks apply) and marked shared. Returns the note id or the new version id.
     */
    public function addComment(array $c, int $contractId, int $versionId, string $body, string $quote, string $visibility): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::canView($c)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $body = self::cleanText($body, 4000);
        $quote = self::cleanText($quote, 600);
        if (mb_strlen($body) < 1) throw new InvalidArgumentException('contracts.err_comment_empty');
        if ($visibility === 'internal') {
            $id = (int)$this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => (int)$v['id'],
                'body' => $this->enc()->encrypt($body), 'quote' => $quote !== '' ? $this->enc()->encrypt($quote) : null, 'created_by' => $c['uid'] ?: null]);
            $this->logEvent($contractId, $c, 'note_added', ['version' => (int)$v['version_no'], 'note_id' => $id]);
            return $id;
        }
        if ($visibility !== 'shared') throw new InvalidArgumentException('contracts.err_generic');
        if (!$this->canComment($c, $contract)) throw new RuntimeException('contracts.err_denied');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $latest = $this->versions($contractId)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        if ($quote === '') throw new InvalidArgumentException('contracts.err_comment_anchor');
        $para = $this->paragraphWith($v, $quote);
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        [$bytes, $cid] = ContractDocx::addComment($this->versionBytes($v), $para, $body, $author, gmdate('Y-m-d\TH:i:s\Z'));
        $tmp = tempnam(sys_get_temp_dir(), 'ccm_');
        try {
            file_put_contents($tmp, $bytes);
            $newVid = $this->addVersion($c, $contractId, $tmp, (string)$v['original_filename'], 'internal', (int)$v['id'],
                                        t('contracts.comment_note', (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                          ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $newVid, ':c' => $cid, ':u' => $c['uid'] ?: null]);
        $new = $this->version($contractId, $newVid);
        $this->logEvent($contractId, $c, 'comment_added', ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'comment_id' => $cid]);
        return $newVid;
    }

    /**
     * Add playbook protections to the latest Word version as tracked
     * insertions (the other party accepts, rejects or comments on each one in
     * Word), in a new internal version. $items: clause_key => ['text' =>
     * clause wording, 'override' => bool (lead with "Notwithstanding anything
     * to the contrary"), 'comment' => optional text, 'comment_vis' =>
     * 'shared' (a Word comment on the clause) | 'internal' (a note)].
     * $after: '' = before the signature block, or the index (0-based) of a
     * visible paragraph to insert after. Titles come from the playbook, never
     * from the form. Returns the new version id.
     */
    public function addProtections(array $c, int $contractId, int $versionId, array $items, string $after): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_prot_pdf');
        $latest = $this->versions($contractId)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        $pb = [];
        foreach ($this->db->fetchAll("SELECT clause_key, title, contract_types FROM contract_playbook WHERE is_active = 1") as $r) {
            $types = array_filter(array_map('trim', explode(',', (string)$r['contract_types'])));
            if (!$types || in_array((string)$contract['contract_type'], $types, true)) $pb[(string)$r['clause_key']] = (string)$r['title'];
        }
        $clauses = []; $notes = [];
        foreach ($items as $key => $it) {
            $key = (string)$key;
            if (!is_array($it) || !isset($pb[$key])) continue;
            $text = self::cleanText(preg_replace('/\s+/u', ' ', (string)($it['text'] ?? '')) ?? '', 4000);
            if ($text === '') continue;
            // An editor's instruction ("Replace the second sentence of para. 25 ...") is never pasted in as contract text.
            if (ContractReviewService::looksLikeInstruction($text)) throw new InvalidArgumentException('contracts.err_text_instruction');
            if (!empty($it['override']) && !preg_match('/^notwithstanding\b/i', $text)) {
                $text = 'Notwithstanding anything to the contrary in this Agreement, ' . $text;
            }
            $comment = self::cleanText((string)($it['comment'] ?? ''), 2000);
            $vis = (string)($it['comment_vis'] ?? 'shared');
            if (!in_array($vis, ['shared', 'internal'], true)) throw new InvalidArgumentException('contracts.err_generic');
            $clauses[$key] = ['heading' => $pb[$key], 'text' => $text, 'quote' => (string)($it['quote'] ?? ''),
                              'raw' => self::cleanText(preg_replace('/\s+/u', ' ', (string)($it['text'] ?? '')) ?? '', 4000), 'add_if_missing' => !empty($it['add_if_missing'])];
            if ($comment !== '') $notes[$key] = ['body' => $comment, 'vis' => $vis];
        }
        if (!$clauses) throw new InvalidArgumentException('contracts.err_prot_none');
        if (count($clauses) > 30) throw new InvalidArgumentException('contracts.err_generic');
        $anchor = '';
        if ($after !== '') {
            if (!ctype_digit($after)) throw new InvalidArgumentException('contracts.err_generic');
            $paras = array_values(array_filter(array_map('strval', $this->versionText($v, 'accepted')), fn($t) => trim($t) !== ''));
            if (!isset($paras[(int)$after])) throw new InvalidArgumentException('contracts.err_apply_not_found');
            $anchor = $paras[(int)$after];
        }
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $when = gmdate('Y-m-d\TH:i:s\Z');
        // A clause the review found in the document is rewritten where it is
        // (the quote comes from the stored review, never the form); one it
        // did not find is added as a new clause.
        $edits = []; $byKey = []; $usedParas = [];
        foreach ($clauses as $key => $cl) {
            if ($cl['quote'] === '') continue;
            $at = $this->locateQuote($v, $cl['quote']);
            if ($at !== null && isset($usedParas[$at['para']])) $at = null;
            if ($at === null) {
                if (!$cl['add_if_missing']) throw new InvalidArgumentException('contracts.err_sug_find');
                continue;
            }
            $usedParas[$at['para']] = true;
            $edits[$key] = ['paragraph' => $at['para'], 'before' => $at['before'], 'after' => $cl['raw']];
            $byKey[$key] = $at['prefix'] . $cl['raw'] . $at['suffix'];
        }
        $bytes = $this->versionBytes($v);
        if ($edits) $bytes = ContractDocx::applyEdits($bytes, array_values($edits), $author, $when);
        $adds = array_diff_key($clauses, $edits);
        if ($adds) {
            [$bytes, $texts] = ContractDocx::insertClauses($bytes, $anchor, array_values(array_map(fn($cl) => ['heading' => $cl['heading'], 'text' => $cl['text']], $adds)), $author, $when);
            $byKey += array_combine(array_keys($adds), $texts);
        }
        $shared = [];
        foreach ($notes as $key => $n) {
            if ($n['vis'] !== 'shared') continue;
            [$bytes, $cid] = ContractDocx::addComment($bytes, $byKey[$key], $n['body'], $author, $when);
            $shared[] = $cid;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'cpr_');
        try {
            file_put_contents($tmp, $bytes);
            $newVid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                        t('contracts.prot_note', count($clauses), (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        foreach ($shared as $cid) {
            $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                              ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $newVid, ':c' => $cid, ':u' => $c['uid'] ?: null]);
        }
        foreach ($notes as $key => $n) {
            if ($n['vis'] !== 'internal') continue;
            $this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => $newVid, 'body' => $this->enc()->encrypt($n['body']),
                'quote' => $this->enc()->encrypt(mb_substr($byKey[$key], 0, 600)), 'created_by' => $c['uid'] ?: null]);
        }
        $new = $this->version($contractId, $newVid);
        $detail = ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'keys' => array_keys($clauses),
                   'replaced' => array_keys($edits), 'comments' => count($shared), 'notes' => count($notes) - count($shared)];
        $this->logEvent($contractId, $c, 'protections_added', $detail);
        Auth::recordEvent($c['uid'] ?: null, 'contract_protections_added', 'contracts', $contractId, ['new' => $detail]);
        return $newVid;
    }

    /**
     * Replace the paragraph holding $quote (the AI review's own quote of the
     * clause, never text from the browser) in the newest Word version with
     * $text, as a tracked deletion and insertion by this user, in a new
     * internal version. The quote must be found in exactly one paragraph.
     * Optional comment as with addProtections(). Returns the new version id.
     */
    public function replaceClause(array $c, int $contractId, string $key, string $quote, string $text, string $comment, string $vis, bool $edited): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->versions($contractId)[0] ?? null;
        $v = $v ? $this->version($contractId, (int)$v['id']) : null;
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_prot_pdf');
        if (!in_array($vis, ['shared', 'internal'], true)) throw new InvalidArgumentException('contracts.err_generic');
        $text = self::cleanText(preg_replace('/\s+/u', ' ', $text) ?? '', 4000);
        if ($text === '') throw new InvalidArgumentException('contracts.err_sug_empty');
        if (ContractReviewService::looksLikeInstruction($text)) throw new InvalidArgumentException('contracts.err_text_instruction');
        $comment = self::cleanText($comment, 2000);
        $at = $this->locateQuote($v, $quote);
        if ($at === null) throw new InvalidArgumentException('contracts.err_sug_find');
        $author = mb_substr((string)($c['name'] ?? '') ?: 'Legal', 0, 120);
        $when = gmdate('Y-m-d\TH:i:s\Z');
        $bytes = ContractDocx::applyEdits($this->versionBytes($v), [['paragraph' => $at['para'], 'before' => $at['before'], 'after' => $text]], $author, $when);
        $shared = null;
        if ($comment !== '' && $vis === 'shared') [$bytes, $shared] = ContractDocx::addComment($bytes, $at['prefix'] . $text . $at['suffix'], $comment, $author, $when);
        $tmp = tempnam(sys_get_temp_dir(), 'crc_');
        try {
            file_put_contents($tmp, $bytes);
            $title = (string)($this->db->fetchOne("SELECT title FROM contract_playbook WHERE clause_key = :k", [':k' => $key])['title'] ?? $key);
            $newVid = $this->addVersion($c, $contractId, $tmp, $this->versionName($contractId, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                        t('contracts.sug_ins_note', $title, (int)$v['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $newVid);
        if ($shared !== null) {
            $this->db->query("INSERT INTO contract_comment_visibility (version_id, comment_id, visibility, set_by) VALUES (:v, :c, 'shared', :u)
                              ON DUPLICATE KEY UPDATE visibility = 'shared'", [':v' => $newVid, ':c' => $shared, ':u' => $c['uid'] ?: null]);
        } elseif ($comment !== '') {
            $this->db->insert('contract_notes', ['contract_id' => $contractId, 'version_id' => $newVid, 'body' => $this->enc()->encrypt($comment),
                'quote' => $this->enc()->encrypt(mb_substr($text, 0, 600)), 'created_by' => $c['uid'] ?: null]);
        }
        $new = $this->version($contractId, $newVid);
        $detail = ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'key' => $key, 'edited' => $edited,
                   'comment' => $comment === '' ? 'none' : $vis];
        $this->logEvent($contractId, $c, 'clause_replaced', $detail);
        Auth::recordEvent($c['uid'] ?: null, 'contract_clause_replaced', 'contracts', $contractId, ['new' => $detail]);
        return $newVid;
    }

    /**
     * Where an AI review's quote of a clause sits in version $v: the one
     * paragraph holding its longest unbroken piece ("..." marks gaps), and
     * the span to rewrite, from the start of the sentence the quote begins in
     * to the end of the sentence it ends in, in the paragraph's own
     * characters. A number or heading before it ("4. Limitation of
     * Liability.") and sentences after it stay. Null when the quote is not
     * found in exactly one paragraph.
     * @return array{para:string, before:string, prefix:string, suffix:string}|null
     */
    private function locateQuote(array $v, string $quote): ?array
    {
        $pieces = array_values(array_filter(array_map('trim', preg_split('/\s*(?:\.\.\.|\x{2026})\s*/u', TextDiff::normalize($quote)) ?: []), fn($p) => $p !== ''));
        if (!$pieces) return null;
        $longest = $pieces; usort($longest, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $needle = $longest[0];
        if (mb_strlen($needle) < 8) return null;
        $paras = array_values(array_filter(array_map('strval', $this->versionText($v, 'accepted')), fn($t) => trim($t) !== ''));
        $hits = array_values(array_filter($paras, fn($p) => str_contains(TextDiff::normalize($p), $needle)));
        if (count($hits) !== 1) return null;
        $para = $hits[0];
        // Normalized text of the paragraph, with each character's position in the original.
        $chars = mb_str_split($para);
        $n = count($chars);
        $norm = ''; $map = []; $space = true;
        foreach ($chars as $i => $ch) {
            $t = TextDiff::normalize($ch);
            if ($t === '' && $ch !== "\u{200B}") $t = ' ';
            foreach (mb_str_split($t) as $nc) {
                if ($nc === ' ') { if ($space) continue; $space = true; } else { $space = false; }
                $norm .= $nc; $map[] = $i;
            }
        }
        $first = mb_strpos($norm, $pieces[0]);
        if ($first === false) $first = mb_strpos($norm, $needle);
        $last = end($pieces);
        $lastAt = mb_strpos($norm, $last, (int)$first);
        $endNorm = $lastAt === false ? mb_strpos($norm, $needle) + mb_strlen($needle) : $lastAt + mb_strlen($last);
        $start = $map[(int)$first];
        $end = $map[max(0, $endNorm - 1)] + 1;
        // Back to the start of the sentence, after ". ", ": " or "; ".
        for ($j = $start - 1; $j >= 1; $j--) {
            if (preg_match('/\s/u', $chars[$j]) && in_array($chars[$j - 1], ['.', ':', ';'], true)) { $start = $j + 1; break; }
            if ($j === 1) $start = 0;
        }
        if ($start === 1) $start = 0;
        // On to the end of the sentence: a "." or ";" before a space or the paragraph end.
        if (!in_array($chars[$end - 1], ['.', ';'], true)) {
            $stop = $n;
            for ($j = $end; $j < $n; $j++) {
                if (in_array($chars[$j], ['.', ';'], true) && ($j + 1 === $n || preg_match('/\s/u', $chars[$j + 1]))) { $stop = $j + 1; break; }
            }
            $end = $stop;
        }
        while ($start < $end && preg_match('/\s/u', $chars[$start])) $start++;
        while ($end > $start && preg_match('/\s/u', $chars[$end - 1])) $end--;
        if ($end <= $start) return null;
        return ['para' => $para, 'before' => implode('', array_slice($chars, $start, $end - $start)),
                'prefix' => implode('', array_slice($chars, 0, $start)), 'suffix' => implode('', array_slice($chars, $end))];
    }

    /**
     * A Word version prepared for internal review in SharePoint (or any
     * shared drive) by hand, when Word for the web is not connected: Track
     * Changes switched on, every comment kept (it stays inside our
     * organization). Legal only. Returns [bytes, file name]; logged.
     */
    public function reviewCopy(array $c, int $contractId, int $versionId): array
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_not_found');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.m365_err_pdf');
        $bytes = ContractDocx::trackingOn($this->versionBytes($v));
        $base = preg_replace('/\.docx$/i', '', (string)$v['original_filename']) ?? 'contract';
        $name = 'v' . (int)$v['version_no'] . ' - ' . mb_substr(preg_replace('/[\x00-\x1f\\\\\/:*?"<>|]/u', '_', $base) ?? 'contract', 0, 150) . ' (internal review).docx';
        $this->logEvent($contractId, $c, 'review_copy_downloaded', ['version' => (int)$v['version_no'], 'sha256' => hash('sha256', $bytes)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_review_copy_downloaded', 'contracts', $contractId, ['new' => ['version' => (int)$v['version_no']]]);
        return [$bytes, $name];
    }

    /**
     * The copy back from internal review: saved as a new internal version
     * based on the version it was made from, named file_vNN.docx, with that
     * version's comment visibility carried over. Word only. Returns the id.
     */
    public function returnReviewCopy(array $c, int $contractId, string $tmpPath, int $basedOn): int
    {
        $contract = $this->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c) || !$this->canUpload($c, $contract)) throw new RuntimeException('contracts.err_denied');
        $from = $this->version($contractId, $basedOn);
        if (!$from) throw new InvalidArgumentException('contracts.err_version');
        $fh = @fopen($tmpPath, 'rb'); $magic = $fh ? (string)fread($fh, 4) : ''; if ($fh) fclose($fh);
        if ($magic !== "PK\x03\x04") throw new InvalidArgumentException('contracts.rc_err_word');
        $vid = $this->addVersion($c, $contractId, $tmpPath, $this->versionName($contractId, (string)$from['original_filename']), 'internal', (int)$from['id'],
                                 t('contracts.rc_note', (int)$from['version_no']));
        $this->copyCommentFlags((int)$from['id'], $vid);
        $nv = $this->version($contractId, $vid);
        $this->logEvent($contractId, $c, 'review_copy_returned', ['version' => (int)$nv['version_no'], 'from' => (int)$from['version_no']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_review_copy_returned', 'contracts', $contractId, ['new' => ['version' => (int)$nv['version_no'], 'from' => (int)$from['version_no']]]);
        return $vid;
    }

    /** Suffixes earlier releases added to a version's file name; stripped from names made now. */
    const NAME_SUFFIXES = ['legal-edits', 'reviewed', 'protections', 'clause', 'for-signature'];

    /**
     * File name for a version this app makes from another: the original name
     * without any "_vNN" or suffix earlier steps added, then "_v" and the
     * number the new version gets ("ACME.docx" -> "ACME_v20.docx", and
     * "ACME-reviewed-protections.docx" or "ACME_v19.docx" -> "ACME_v20.docx").
     */
    public function versionName(int $contractId, string $original, int $max = 200): string
    {
        $base = preg_replace('/\.(docx|pdf)$/i', '', $original) ?? $original;
        $re = '/(?:[-_ ](?:' . implode('|', array_map(fn($x) => preg_quote($x, '/'), self::NAME_SUFFIXES)) . ')|[-_ ]v\d+)$/i';
        for ($i = 0; $i < 50 && preg_match($re, $base); $i++) $base = preg_replace($re, '', $base) ?? $base;
        $base = trim($base) !== '' ? trim($base) : 'contract';
        $next = (int)($this->db->fetchOne("SELECT COALESCE(MAX(version_no), 0) + 1 AS n FROM contract_versions WHERE contract_id = :c", [':c' => $contractId])['n'] ?? 1);
        return mb_substr($base, 0, $max) . '_v' . $next . '.docx';
    }

    /** Clause keys added as protections (or replaced from the AI review), by the version number they were added in. */
    /**
     * The newest AI draft per playbook clause: key => [question_id, version (drafted on), edits (applicable),
     * applied (version it went into, 0 if not applied)]. Built from the hash-chained activity log.
     */
    public function draftsByClause(int $contractId): array
    {
        $out = []; $applied = [];
        foreach ($this->db->fetchAll("SELECT event, detail FROM contract_events WHERE contract_id = :c
                                        AND event IN ('ai_edits_drafted', 'ai_suggestions_applied') ORDER BY id", [':c' => $contractId]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            if (!is_array($d)) continue;
            $qid = (int)($d['question_id'] ?? 0);
            if ($r['event'] === 'ai_suggestions_applied') { if ($qid) $applied[$qid] = (int)($d['version'] ?? 0); continue; }
            $k = is_string($d['key'] ?? null) ? $d['key'] : '';
            if ($k === '' || !$qid) continue;
            $out[$k] = ['question_id' => $qid, 'version' => (int)($d['version'] ?? 0), 'edits' => (int)($d['applicable'] ?? 0), 'applied' => 0];
        }
        foreach ($out as &$o) $o['applied'] = $applied[$o['question_id']] ?? 0;
        unset($o);
        return $out;
    }

    public function protectionsAdded(int $contractId): array
    {
        $out = [];
        $drafted = []; // question id => clause key, for applied drafts logged before the key was recorded
        foreach ($this->db->fetchAll("SELECT event, detail FROM contract_events WHERE contract_id = :c
                                        AND event IN ('protections_added', 'clause_replaced', 'ai_edits_drafted', 'ai_suggestions_applied') ORDER BY id",
                                     [':c' => $contractId]) as $r) {
            $d = json_decode((string)$r['detail'], true);
            if (!is_array($d)) continue;
            if ($r['event'] === 'ai_edits_drafted') {
                if (is_string($d['key'] ?? null) && $d['key'] !== '') $drafted[(int)($d['question_id'] ?? 0)] = $d['key'];
                continue;
            }
            if ($r['event'] === 'ai_suggestions_applied') {
                $k = (string)($d['key'] ?? ($drafted[(int)($d['question_id'] ?? 0)] ?? ''));
                if ($k !== '' && (int)($d['count'] ?? 0) > 0) $out[$k] = (int)($d['version'] ?? 0);
                continue;
            }
            foreach ($r['event'] === 'clause_replaced' ? [(string)($d['key'] ?? '')] : (array)($d['keys'] ?? []) as $k) if ($k !== '') $out[(string)$k] = (int)($d['version'] ?? 0);
        }
        return $out;
    }

    /**
     * A copy of a Word version for the other party: every internal comment
     * (and replies to it) removed. The stored file is not changed.
     * Returns [bytes, removedCount, keptCount].
     */
    public function externalCopy(array $c, int $contractId, int $versionId): array
    {
        if (!self::canView($c)) throw new RuntimeException('contracts.err_denied');
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        [$bytes, $removed, $left] = $this->shareableCopy($contractId, $v);
        $this->logEvent($contractId, $c, 'external_copy', ['version' => (int)$v['version_no'], 'removed' => count($removed), 'kept' => count($left)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_external_copy', 'contracts', $contractId,
                          ['new' => ['version' => (int)$v['version_no'], 'removed' => count($removed), 'kept' => count($left)]]);
        return [$bytes, count($removed), count($left)];
    }

    /**
     * The bytes the other party may see: a Word version with every internal
     * comment (and replies to it) removed, Track Changes switched on, and
     * stamped with its version. Does no
     * access check: callers (externalCopy, the vendor portal) do.
     * Returns [bytes, removedIds, keptComments].
     */
    public function shareableCopy(int $contractId, array $v): array
    {
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $list = $this->comments($contractId, (int)$v['id']);
        $internal = array_column(array_filter($list, fn($x) => $x['visibility'] === 'internal'), 'id');
        [$bytes, $removed] = ContractDocx::removeComments($this->versionBytes($v), $internal);
        $left = ContractDocx::listComments($bytes);
        // Never hand out a file that still holds an internal comment.
        if (array_intersect(array_column($left, 'id'), $internal)) throw new RuntimeException('contracts.err_generic');
        // Track Changes on, so every edit the other party makes shows as a tracked change.
        $bytes = ContractDocx::trackingOn($bytes);
        // Stamp it, so the copy the other party sends back is matched to this version.
        $bytes = ContractDocx::stamp($bytes, $this->stampFor($contractId, (int)$v['id']));
        return [$bytes, $removed, $left];
    }

    /**
     * The text of a returned Word file as the other party left it, for the
     * silent-change check. Their tracked changes are rejected (they are listed
     * separately), but tracked changes that were already pending in the version
     * we sent are OURS, still waiting on them: those count as accepted, so an
     * untracked edit inside one of them is seen in place, and a clause of ours
     * they have not decided on is not "removed". A change is ours when its
     * author and date match a tracked change in what we sent. Word keeps both
     * but saves the date to the minute (22:15:12 comes back as 22:15:00), so
     * dates are compared to the minute.
     * Returns [paragraphs, set of our pending inserted paragraphs (normalized)].
     */
    private function asTheyLeftIt(array $base, string $newBytes, array $rejected): array
    {
        $key = function (array $g): string {
            $t = strtotime((string)$g['date']);
            return $g['author'] . "\0" . ($t ? gmdate('Y-m-d H:i', $t) : (string)$g['date']);
        };
        try {
            $baseRev = ContractDocx::listRevisions($this->versionBytes($base))['groups'];
            if (!$baseRev) return [$rejected, []];
            $ours = []; $pending = [];
            foreach ($baseRev as $g) {
                $ours[$key($g)] = true;
                if ($g['kind'] === 'insert' && trim($g['added']) !== '' && trim($g['added']) === trim($g['paragraph'])) {
                    $pending[trim((string)preg_replace('/\s+/u', ' ', $g['added']))] = true;
                }
            }
            $dec = [];
            foreach (ContractDocx::listRevisions($newBytes)['groups'] as $i => $g) $dec[$i] = isset($ours[$key($g)]) ? 'accept' : 'reject';
            if (!in_array('accept', $dec, true)) return [$rejected, $pending];
            [$resolved] = ContractDocx::resolveRevisions($newBytes, $dec);
            $t = tempnam(sys_get_temp_dir(), 'csl_');
            try {
                file_put_contents($t, $resolved);
                $text = ContractDocx::analyze($t)['accepted'] ?? null;
            } finally {
                @unlink($t);
            }
            return [is_array($text) ? $text : $rejected, $pending];
        } catch (Throwable $e) {
            error_log('contract silent baseline: ' . $e->getMessage());
            return [$rejected, []];
        }
    }

    /** Per-install key for stamps; created on first use. */
    private function stampKey(): string
    {
        $k = (string)getAppConfig('clm_stamp_key', '');
        if (strlen($k) < 32) {
            $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_stamp_key', :v)", [':v' => bin2hex(random_bytes(32))]);
            $k = (string)($this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_stamp_key'")['config_value'] ?? '');
            getAppConfig('x', null, true);
        }
        return $k;
    }

    /** "FT1.<contract>.<version>.<mac>": the mac stops anyone pointing a file at another version. */
    public function stampFor(int $contractId, int $versionId): string
    {
        $body = "FT1.$contractId.$versionId";
        return $body . '.' . substr(hash_hmac('sha256', $body, $this->stampKey()), 0, 32);
    }

    /** [contractId, versionId] from a genuine stamp, or null. */
    public function readStamp(string $stamp): ?array
    {
        if (!preg_match('/^FT1\.(\d{1,10})\.(\d{1,10})\.([0-9a-f]{32})$/', $stamp, $m)) return null;
        $want = substr(hash_hmac('sha256', "FT1.$m[1].$m[2]", $this->stampKey()), 0, 32);
        return hash_equals($want, $m[3]) ? [(int)$m[1], (int)$m[2]] : null;
    }

    /** Tracked changes in a Word version that can be accepted / rejected one by one. */
    public function revisions(int $contractId, int $versionId): array
    {
        $v = $this->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) return ['groups' => [], 'other' => 0];
        return ContractDocx::listRevisions($this->versionBytes($v));
    }

    /** Who may approve / reject the other party's changes: legal, or a delegate while uploads are open. */
    public function canResolve(array $c, array $contract): bool
    {
        return $this->canUpload($c, $contract)
            && (self::isLegalSide($c) || $this->isDelegate((int)$contract['id'], (int)$c['uid']));
    }

    /**
     * A tracked change that puts our wording back for one change made without
     * track changes: [paragraph (their text), before (theirs), after (ours)],
     * the smallest whole-word span that occurs once in their paragraph; null
     * when it cannot be done here (a removed paragraph).
     */
    public static function revertEdit(array $ch): ?array
    {
        $theirs = (string)($ch['after'] ?? ''); $ours = (string)($ch['before'] ?? '');
        if ($theirs === '' || ($ch['kind'] ?? '') === 'removed') return null;
        if (($ch['kind'] ?? '') === 'added') return ['paragraph' => $theirs, 'before' => $theirs, 'after' => ''];
        $tt = preg_split('/(\s+)/u', $theirs, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $to = preg_split('/(\s+)/u', $ours, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $n = count($tt); $m = count($to);
        $p = 0; while ($p < $n && $p < $m && $tt[$p] === $to[$p]) $p++;
        $q = 0; while ($q < $n - $p && $q < $m - $p && $tt[$n - 1 - $q] === $to[$m - 1 - $q]) $q++;
        for (;;) {
            $midT = implode('', array_slice($tt, $p, $n - $p - $q));
            $midO = implode('', array_slice($to, $p, $m - $p - $q));
            if (trim($midT) !== '' && mb_substr_count($theirs, $midT) === 1) break;
            if ($p > 0) $p--; elseif ($q > 0) $q--; else return null;
        }
        return ['paragraph' => $theirs, 'before' => $midT, 'after' => $midO];
    }

    /**
     * Approve or push back on the other party's version in one step: accept or
     * reject each of their tracked changes ($decisions = [index => accept|reject])
     * and put our wording back, as tracked changes in the user's name, for
     * changes they made without track changes ($reverts = [index of the
     * version's silent changes]). Saved as a NEW internal version based on
     * theirs; their version is kept as received.
     */
    public function resolveChanges(array $c, int $id, int $versionId, array $decisions, array $reverts, array $proposals = []): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!$this->canResolve($c, $contract)) throw new RuntimeException('contracts.err_locked');
        $v = $this->version($id, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        if ($v['mime_type'] === self::PDF) throw new InvalidArgumentException('contracts.err_apply_pdf');
        $latest = $this->versions($id)[0] ?? null;
        if (!$latest || (int)$latest['id'] !== (int)$v['id']) throw new InvalidArgumentException('contracts.err_apply_stale');
        $bytes = $this->versionBytes($v);
        if (!hash_equals((string)$v['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');

        $dec = []; $prop = [];
        foreach ($decisions as $i => $what) {
            if ($what === '' || $what === null) continue;
            if (!is_numeric($i) || !in_array($what, ['accept', 'reject', 'propose'], true)) throw new InvalidArgumentException('contracts.err_revision');
            $dec[(int)$i] = $what;
            if ($what === 'propose') {
                // One paragraph's worth of plain text: line breaks become spaces, control characters go.
                $w = trim(preg_replace('/\s+/u', ' ', preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)($proposals[$i] ?? ''))));
                if ($w === '') throw new InvalidArgumentException('contracts.err_propose_empty');
                if (mb_strlen($w) > 4000) throw new InvalidArgumentException('contracts.err_propose_long');
                $prop[(int)$i] = $w;
            }
        }
        $silent = $this->versionAnalysis($v)['silent']['changes'] ?? [];
        $edits = [];
        foreach (array_unique(array_map('intval', $reverts)) as $i) {
            $e = isset($silent[$i]) ? self::revertEdit($silent[$i]) : null;
            if (!$e) throw new InvalidArgumentException('contracts.err_revert');
            $edits[] = $e;
        }
        if (!$dec && !$edits) throw new InvalidArgumentException('contracts.err_resolve_none');

        $acc = $rej = $pro = 0;
        if ($dec) {
            try {
                [$bytes, $acc, $rej, $pro] = ContractDocx::resolveRevisions($bytes, $dec, $prop, (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            } catch (ContractDocxException $e) {
                throw new InvalidArgumentException($e->getMessage());
            }
        }
        if ($edits) {
            try {
                $bytes = ContractDocx::applyEdits($bytes, $edits, (string)$c['name'], gmdate('Y-m-d\TH:i:s\Z'));
            } catch (ContractDocxException $e) {
                throw new InvalidArgumentException(in_array($e->getMessage(), ['contracts.err_apply_not_found', 'contracts.err_apply_complex', 'contracts.err_apply_theirs'], true) ? 'contracts.err_revert_complex' : $e->getMessage());
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'crv_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename']), 'internal', (int)$v['id'],
                                     $pro ? t('contracts.resolved_note_proposed', (int)$v['version_no'], $acc, $rej, $pro, count($edits))
                                          : t('contracts.resolved_note', (int)$v['version_no'], $acc, $rej, count($edits)));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$v['id'], $vid);
        $new = $this->version($id, $vid);
        $this->logEvent($id, $c, 'changes_resolved', ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'],
                        'accepted' => $acc, 'rejected' => $rej, 'proposed' => $pro, 'reverted' => count($edits)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_changes_resolved', 'contracts', $id,
                          ['new' => ['version' => (int)$new['version_no'], 'from' => (int)$v['version_no'], 'accepted' => $acc, 'rejected' => $rej, 'proposed' => $pro, 'reverted' => count($edits)]]);
        return $vid;
    }

    /**
     * The other party's latest "we agree" through the portal, while it still
     * waits for legal: the contract is not yet Ready for Signature or closed.
     * null when there is none (or it has been acted on). 'newer' = versions
     * added after the one they agreed to.
     */
    public function pendingAgreement(array $contract): ?array
    {
        if ($contract['status'] === 'ready_for_signature' || in_array($contract['status'], self::CLOSED, true)) return null;
        $a = $this->db->fetchOne(
            "SELECT m.id, m.version_id, m.created_at, v.version_no, v.mime_type, l.recipient_email, l.recipient_name
               FROM contract_portal_messages m
               JOIN contract_portal_links l ON l.id = m.link_id
               JOIN contract_versions v ON v.id = m.version_id AND v.contract_id = m.contract_id
              WHERE m.contract_id = :c AND m.kind = 'agreed' ORDER BY m.id DESC LIMIT 1", [':c' => (int)$contract['id']]);
        if (!$a) return null;
        $a['newer'] = (int)$this->db->fetchOne("SELECT COUNT(*) n FROM contract_versions WHERE contract_id = :c AND version_no > :n",
                                               [':c' => (int)$contract['id'], ':n' => (int)$a['version_no']])['n'];
        return $a;
    }

    /**
     * Prepare the version the other party agreed to for signature, in one
     * step: a clean copy of it (every tracked change accepted, every Word
     * comment removed, change tracking off) is added as a new internal version
     * based on it, and the contract moves to Ready for Signature with that copy
     * locked. A PDF is locked as it is. The agreed version itself is kept as
     * received. Legal side only (Ready for Signature is theirs to set).
     */
    public function prepareAgreed(array $c, int $id, int $agreementId, ?string $finalOverride = null): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        $a = $this->pendingAgreement($contract);
        if (!$a || (int)$a['id'] !== $agreementId) throw new InvalidArgumentException('contracts.err_agreement');
        $v = $this->version($id, (int)$a['version_id']);
        if (!$v) throw new InvalidArgumentException('contracts.err_version');
        $who = $a['recipient_name'] !== '' ? $a['recipient_name'] : $a['recipient_email'];
        // The final review gate is checked on the agreed version before any clean copy is made.
        if (!class_exists('ContractReviewService')) require_once __DIR__ . '/ContractReviewService.php';
        (new ContractReviewService($this->db))->finalGate($c, $id, (int)$v['id'], $finalOverride, true);
        // Already clean (or a PDF): lock the very version they agreed to.
        if ($v['mime_type'] === self::PDF || !$this->finalityIssues($v)) {
            $this->changeStatus($c, $id, 'ready_for_signature', (int)$v['id'], t('contracts.agreed_lock_note', (int)$v['version_no'], $who), $finalOverride);
            return (int)$v['id'];
        }
        $bytes = $this->versionBytes($v);
        if (!hash_equals((string)$v['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $flat = ContractDocx::flatten($bytes);
        $ids = array_column(ContractDocx::listComments($flat), 'id');
        if ($ids) [$flat] = ContractDocx::removeComments($flat, $ids);
        $tmp = tempnam(sys_get_temp_dir(), 'cag_');
        try {
            file_put_contents($tmp, $flat);
            $vid = $this->addVersion($c, $id, $tmp, $this->versionName($id, (string)$v['original_filename'], 190), 'internal', (int)$v['id'],
                                     t('contracts.agreed_clean_note', (int)$v['version_no'], $who));
        } finally {
            @unlink($tmp);
        }
        $this->logEvent($id, $c, 'agreed_prepared', ['from' => (int)$v['version_no'], 'version' => (int)$this->version($id, $vid)['version_no'],
                        'agreement' => (int)$a['id'], 'comments_removed' => count($ids)]);
        // Anything a clean copy cannot fix (hidden text, outside content) still stops the lock, with the reasons shown.
        $this->changeStatus($c, $id, 'ready_for_signature', $vid, t('contracts.agreed_lock_note', (int)$v['version_no'], $who), $finalOverride, (int)$v['id']);
        return $vid;
    }

    /**
     * Names for the counterparty field's suggestions: counterparties already
     * used on contracts, and vendor names. Only for people who can create or
     * edit contracts (who see every contract and vendor anyway).
     */
    public function counterpartySuggestions(): array
    {
        $rows = $this->db->fetchAll(
            "SELECT n FROM (SELECT DISTINCT counterparty_name AS n FROM contracts WHERE counterparty_name <> ''
              UNION SELECT DISTINCT vendor_name FROM vendor_onboarding_requests WHERE status NOT IN ('rejected') AND vendor_name <> '') u
             ORDER BY n LIMIT 3000");
        return array_values(array_unique(array_map(fn($r) => (string)$r['n'], $rows)));
    }

    /**
     * Restore an earlier version: adds a NEW version that is a byte-for-byte
     * copy of it. Nothing is deleted or overwritten, so the history keeps every
     * step (including the versions after the one restored), and the same
     * upload locks apply (legal review, Ready for Signature).
     */
    public function restoreVersion(array $c, int $id, int $fromVersionId): int
    {
        $from = $this->version($id, $fromVersionId);
        if (!$from) throw new InvalidArgumentException('contracts.err_version');
        $latest = $this->versions($id)[0] ?? null;
        if ($latest && (int)$latest['id'] === (int)$from['id']) throw new InvalidArgumentException('contracts.err_restore_latest');
        $bytes = $this->versionBytes($from);
        if (!hash_equals((string)$from['sha256'], hash('sha256', $bytes))) throw new RuntimeException('contracts.err_integrity');
        $tmp = tempnam(sys_get_temp_dir(), 'crs_');
        try {
            file_put_contents($tmp, $bytes);
            $vid = $this->addVersion($c, $id, $tmp, (string)$from['original_filename'], 'internal', (int)$from['id'],
                                     t('contracts.restored_note', (int)$from['version_no']));
        } finally {
            @unlink($tmp);
        }
        $this->copyCommentFlags((int)$from['id'], $vid);
        $new = $this->version($id, $vid);
        $this->logEvent($id, $c, 'version_restored', ['version' => (int)$new['version_no'], 'from' => (int)$from['version_no'], 'sha256' => (string)$from['sha256']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_version_restore', 'contracts', $id,
                          ['new' => ['version' => (int)$new['version_no'], 'from' => (int)$from['version_no']]]);
        return $vid;
    }

    /**
     * $c from ctx(), or from ContractPortalService::portalCtx() for an upload
     * through the vendor portal (that service checks the link first; here a
     * portal upload is always "counterparty" and only the status gates it).
     * $defaultBase: compare with this version when the file carries no stamp.
     */
    public function addVersion(array $c, int $id, string $path, string $origName, string $source, ?int $basedOn, string $note, ?int $defaultBase = null): int
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        $contract = $this->get($id);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $portalLink = !empty($c['portal_link_id']) ? (int)$c['portal_link_id'] : null;
        if ($portalLink) {
            if (in_array((string)$contract['status'], self::NO_UPLOAD, true)) throw new RuntimeException('contracts.err_locked');
            $source = 'counterparty';
            $basedOn = null;
        } elseif (!$this->canUpload($c, $contract)) {
            throw new RuntimeException('contracts.err_locked');
        }
        if (!in_array($source, ['internal', 'counterparty'], true)) throw new InvalidArgumentException('contracts.err_source');
        $size = @filesize($path);
        if (!$size) throw new InvalidArgumentException('contracts.err_file');
        if ($size > self::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime !== self::PDF) {
            if (!in_array($mime, [ContractDocx::MIME, 'application/zip', 'application/octet-stream'], true) || !ContractDocx::isDocx($path)) {
                throw new InvalidArgumentException('contracts.err_type_file');
            }
            $mime = ContractDocx::MIME;
        }
        try {
            $scan = (new VirusScanService())->scan($path);
            if (empty($scan['clean'])) throw new InvalidArgumentException('contracts.err_malware');
        } catch (RuntimeException $e) {
            if ($e instanceof InvalidArgumentException) throw $e;
            throw new RuntimeException('contracts.err_scan_unavailable');
        }

        if ($mime === self::PDF) {
            $text = ContractDocx::pdfText($path);
            $an = ['format' => 'pdf', 'accepted' => $text, 'rejected' => $text, 'stats' => ['insertions' => 0, 'deletions' => 0, 'moves' => 0, 'formatting' => 0],
                   'authors' => [], 'hidden' => [], 'risks' => [], 'comments' => [], 'meta' => []];
        } else {
            $an = ContractDocx::analyze($path) + ['format' => 'docx'];
        }
        $bytes = (string)file_get_contents($path);
        $sha = hash('sha256', $bytes);
        $name = mb_substr(basename(str_replace(["\0", '\\'], ['', '/'], $origName)), 0, 255) ?: 'document';

        // A copy we sent ("for the other party") carries a stamp naming its
        // version: a returned copy is compared with exactly what was sent.
        if ($mime === ContractDocx::MIME) {
            $stampRaw = '';
            try { $stampRaw = ContractDocx::readStamp($bytes); } catch (Throwable $e) { }
            if ($stampRaw !== '') {
                $st = $this->readStamp($stampRaw);
                $sent = $st && $st[0] === $id ? $this->version($id, $st[1]) : null;
                if (!$st) $an['returned'] = ['status' => 'invalid'];
                elseif ($st[0] !== $id) $an['returned'] = ['status' => 'other_contract'];
                elseif (!$sent) $an['returned'] = ['status' => 'invalid'];
                else {
                    $an['returned'] = ['status' => 'matched', 'version_id' => (int)$sent['id'], 'version_no' => (int)$sent['version_no'],
                                       'override' => $basedOn && $basedOn !== (int)$sent['id']];
                    if (!$basedOn) $basedOn = (int)$sent['id'];
                }
            }
        }

        // Silent changes: what we sent vs what came back with its tracked changes rejected.
        $base = null;
        if (!$basedOn && $defaultBase) $basedOn = $defaultBase;
        if ($basedOn) {
            $base = $this->version($id, $basedOn);
            if (!$base) throw new InvalidArgumentException('contracts.err_version');
        } elseif ($source === 'counterparty') {
            $r = $this->db->fetchOne("SELECT id FROM contract_versions WHERE contract_id = :c AND source = 'internal' ORDER BY version_no DESC LIMIT 1", [':c' => $id]);
            if ($r) $base = $this->version($id, (int)$r['id']);
        }
        $silent = null;
        if ($base && $source === 'counterparty') {
            $basePdf = $base['mime_type'] === self::PDF; $newPdf = $mime === self::PDF;
            $pdf = $basePdf || $newPdf;
            $theirs = $an['rejected'];
            $oursPending = [];
            if (!$pdf) [$theirs, $oursPending] = $this->asTheyLeftIt($base, $bytes, $an['rejected']);
            [$baseText, $newText] = self::comparable($this->versionText($base, 'accepted'), $basePdf, $theirs, $newPdf);
            $changes = TextDiff::changes($baseText, $newText);
            // A paragraph of ours that was still a tracked insertion when we sent it and is
            // gone now: they rejected our change (Word leaves no trace of a rejection).
            $norm = fn($t) => trim((string)preg_replace('/\s+/u', ' ', (string)$t));
            foreach ($changes as &$chg) {
                if ($chg['kind'] === 'removed' && isset($oursPending[$norm($chg['before'])])) $chg['ours_rejected'] = true;
            }
            unset($chg);
            $an['silent'] = ['base_version_id' => (int)$base['id'], 'base_version_no' => (int)$base['version_no'],
                             'method' => $pdf ? 'pdf_text' : 'docx_rejected', 'changes' => $changes];
            $silent = count($changes);
        }

        $analysis = $an;
        unset($analysis['accepted'], $analysis['rejected']);
        $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $id]);
            $no = (int)($this->db->fetchOne("SELECT COALESCE(MAX(version_no), 0) + 1 AS n FROM contract_versions WHERE contract_id = :c", [':c' => $id])['n'] ?? 1);
            $vid = (int)$this->db->insert('contract_versions', [
                'contract_id' => $id, 'version_no' => $no, 'source' => $source,
                'based_on_version_id' => $base ? (int)$base['id'] : null,
                'original_filename' => $name, 'mime_type' => $mime, 'file_size' => strlen($bytes), 'sha256' => $sha,
                'encrypted_data' => $this->enc()->encryptRaw($bytes),
                'text_accepted' => $this->enc()->encrypt(array_values($an['accepted'])),
                'text_rejected' => $this->enc()->encrypt(array_values($an['rejected'])),
                'analysis' => $this->enc()->encrypt($analysis),
                'tracked_insertions' => (int)$an['stats']['insertions'] + (int)$an['stats']['moves'],
                'tracked_deletions' => (int)$an['stats']['deletions'],
                'tracked_formatting' => (int)$an['stats']['formatting'],
                // Signature-tool placeholders are listed but are not "hidden text".
                'comment_count' => count($an['comments']), 'hidden_count' => count(ContractDocx::realHidden($an['hidden'])),
                'risk_count' => count($an['risks']), 'silent_count' => $silent,
                'note' => mb_substr(trim($note), 0, 1000), 'uploaded_by' => $c['uid'] ?: null,
                'portal_link_id' => $portalLink,
            ]);
            $this->db->query("UPDATE contracts SET updated_at = CURRENT_TIMESTAMP WHERE id = :id", [':id' => $id]);
            $this->logEvent($id, $c, 'version_uploaded', [
                'version' => $no, 'source' => $source, 'file' => $name, 'sha256' => $sha, 'bytes' => strlen($bytes),
                'based_on' => $base ? (int)$base['version_no'] : null, 'silent_changes' => $silent,
                'hidden_text' => count(ContractDocx::realHidden($an['hidden'])),
                'signature_placeholders' => count($an['hidden']) - count(ContractDocx::realHidden($an['hidden'])), 'risks' => count($an['risks']),
                'returned' => $an['returned']['status'] ?? null,
                'portal_link' => $portalLink,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_version_upload', 'contracts', $id,
                          ['new' => ['version' => $no, 'source' => $source, 'sha256' => $sha, 'silent_changes' => $silent]]);
        return $vid;
    }

    public function delegate(array $c, int $id, int $userId): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        if (!$this->get($id)) throw new InvalidArgumentException('contracts.err_not_found');
        if (!in_array($userId, array_map(fn($u) => (int)$u['id'], $this->groupMembers('procurement')), true)) {
            throw new InvalidArgumentException('contracts.err_delegate_user');
        }
        if ($this->isDelegate($id, $userId)) return;
        $this->db->beginTransaction();
        try {
            $this->db->insert('contract_delegations', ['contract_id' => $id, 'user_id' => $userId, 'granted_by' => $c['uid'] ?: null]);
            $this->logEvent($id, $c, 'delegated', ['user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_delegate', 'contracts', $id, ['new' => ['user_id' => $userId]]);
    }

    public function revokeDelegation(array $c, int $id, int $userId): void
    {
        if (!self::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::isLegalSide($c)) throw new RuntimeException('contracts.err_denied');
        if (!$this->isDelegate($id, $userId)) return;
        $this->db->beginTransaction();
        try {
            $this->db->update('contract_delegations', ['revoked_at' => gmdate('Y-m-d H:i:s'), 'revoked_by' => $c['uid'] ?: null],
                              'contract_id = :c AND user_id = :u AND revoked_at IS NULL', [':c' => $id, ':u' => $userId]);
            $this->logEvent($id, $c, 'delegation_revoked', ['user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_delegate_revoke', 'contracts', $id, ['old' => ['user_id' => $userId]]);
    }

    // ------------------------------------------------------------------
    // Hash-chained activity log
    // ------------------------------------------------------------------

    private static function chainHash(string $prev, int $cid, ?int $uid, string $event, string $detail, string $at): string
    {
        return hash('sha256', implode("\n", [$prev, $cid, (string)($uid ?? ''), $event, $detail, $at]));
    }

    /** Append an event. Callers that change data wrap both in one transaction. */
    public function logEvent(int $contractId, array $c, string $event, array $detail): void
    {
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $this->db->fetchOne("SELECT id FROM contracts WHERE id = :id FOR UPDATE", [':id' => $contractId]);
            $prev = (string)($this->db->fetchOne("SELECT hash FROM contract_events WHERE contract_id = :c ORDER BY id DESC LIMIT 1",
                                                 [':c' => $contractId])['hash'] ?? str_repeat('0', 64));
            $uid = !empty($c['uid']) ? (int)$c['uid'] : null;
            $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $at = gmdate('Y-m-d H:i:s');
            $this->db->insert('contract_events', [
                'contract_id' => $contractId, 'user_id' => $uid, 'user_name' => mb_substr((string)($c['name'] ?? ''), 0, 255),
                'event' => $event, 'detail' => $json, 'ip_address' => mb_substr((string)($c['ip'] ?? ''), 0, 45),
                'created_at' => $at, 'prev_hash' => $prev, 'hash' => self::chainHash($prev, $contractId, $uid, $event, $json, $at),
            ]);
            if ($own) $this->db->commit();
        } catch (Throwable $e) {
            if ($own) $this->db->rollback();
            throw $e;
        }
    }

    public function events(int $contractId, int $limit = 500): array
    {
        return $this->db->fetchAll("SELECT * FROM contract_events WHERE contract_id = :c ORDER BY id DESC LIMIT " . max(1, min(5000, $limit)),
                                   [':c' => $contractId]);
    }

    /** ['ok' => bool, 'count' => n, 'broken_at' => event id or null]. */
    public function verifyChain(int $contractId): array
    {
        $prev = str_repeat('0', 64);
        $n = 0;
        foreach ($this->db->fetchAll("SELECT * FROM contract_events WHERE contract_id = :c ORDER BY id ASC", [':c' => $contractId]) as $e) {
            $n++;
            $uid = $e['user_id'] !== null ? (int)$e['user_id'] : null;
            $h = self::chainHash($prev, $contractId, $uid, (string)$e['event'], (string)$e['detail'], (string)$e['created_at']);
            if (!hash_equals((string)$e['prev_hash'], $prev) || !hash_equals((string)$e['hash'], $h)) {
                return ['ok' => false, 'count' => $n, 'broken_at' => (int)$e['id']];
            }
            $prev = $h;
        }
        return ['ok' => true, 'count' => $n, 'broken_at' => null];
    }
}
