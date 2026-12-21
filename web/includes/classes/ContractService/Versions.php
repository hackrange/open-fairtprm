<?php
// ContractService: Reading contracts, lists, counts and versions with their bytes, text and analysis. A trait of
// ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceVersions
{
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
        if (!$r) return null;
        // A restricted contract does not exist for a user who is not on its access list.
        $actor = ContractPolicy::actor();
        if ($actor !== null && !ContractPolicy::sees($this->db, $actor, $r)) return null;
        // A linked parent the user may not open is not named.
        if ($actor !== null && $r['parent_contract_id'] && $r['parent_title'] !== null) {
            $par = $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE id = :p", [':p' => (int)$r['parent_contract_id']]);
            if ($par && !ContractPolicy::sees($this->db, $actor, $par)) $r['parent_title'] = null;
        }
        return $r;
    }

    /** id, title, restricted and legal owner of a contract, whoever asks. For the "restricted" notice only. */
    public function stub(int $id): ?array
    {
        return $this->db->fetchOne("SELECT id, restricted, legal_owner_id, status FROM contracts WHERE id = :id", [':id' => $id]) ?: null;
    }

    public function listContracts(string $view = 'active', string $search = '', string $status = '', string $type = ''): array
    {
        [$scope, $p] = ContractPolicy::actorScope('c');
        $where = [$scope];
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
                       c.contract_value, c.currency, c.external_ref, c.renewal_type, c.notice_deadline, c.restricted, v.vendor_name, o.full_name AS owner_name,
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
        [$scope, $sp] = ContractPolicy::actorScope('c');
        $r = $this->db->fetchOne("SELECT COUNT(*) AS total,
                SUM(c.status NOT IN ('executed', 'expired', 'terminated')) AS active,
                SUM(c.status IN ('legal_review', 'negotiation', 'approval')) AS review,
                SUM(c.status = 'ready_for_signature') AS signature,
                SUM(c.status IN ('executed', 'expired', 'terminated')) AS closed
              FROM contracts c WHERE $scope", $sp) ?: [];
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
}
