<?php
/**
 * ContractApprovedText - what templates and clauses of the contract library share: revisions, and who approves them.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * draft > published > retired | withdrawn. A published revision never changes: an edit is a new draft of the same name.
 * Someone of the legal side other than its author publishes it. A contract made with an approved text gets no shortcut:
 * approvals, final review and signing are the same as for any other contract.
 *
 * The class that uses this trait names its table (TABLE) and the word for the audit log (KIND).
 */
trait ContractApprovedText
{
    private Database $db;
    private ContractService $svc;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null, ?ContractService $svc = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->svc = $svc ?? new ContractService($this->db);
    }

    private function enc(): Encryption { return $this->enc ??= new Encryption(); }

    /** Who writes, publishes and withdraws. Not while acting as somebody else: a text is approved in one's own name. */
    public static function manages(array $c): bool
    {
        return ContractService::enabled() && ContractService::isLegalSide($c) && (int)$c['uid'] > 0 && empty($c['auditor']) && empty($c['impersonated']);
    }

    private function mayManage(array $c): void
    {
        if (!self::manages($c)) throw new RuntimeException('contracts.err_denied');
    }

    /** One line of plain text. */
    private static function line(string $s, int $max): string
    {
        $s = trim((string)preg_replace('/[\p{Z}\p{C}]+/u', ' ', $s));
        return mb_substr($s, 0, $max);
    }

    /** One page: what Legal manages, or only the published ones. $type: a contract type, or '' for all. */
    public function page(bool $published, string $type, string $q, int $page): array
    {
        $w = $published ? "t.status = 'published'" : '1 = 1'; $p = [];
        if ($type !== '') { $w .= ' AND ' . self::typeSql(); $p[':ty'] = $type; }
        if ($q !== '') { $w .= ' AND t.name LIKE :q'; $p[':q'] = '%' . addcslashes($q, '\\%_') . '%'; }
        $n = (int)$this->db->fetchOne('SELECT COUNT(*) AS n FROM ' . self::TABLE . " t WHERE $w", $p)['n'];
        $rows = $this->db->fetchAll('SELECT ' . self::COLUMNS . ', cu.full_name AS created_name, pu.full_name AS published_name FROM ' . self::TABLE . " t
              LEFT JOIN users cu ON cu.id = t.created_by LEFT JOIN users pu ON pu.id = t.published_by
             WHERE $w ORDER BY t.name, t.revision DESC, t.id LIMIT " . self::PAGE . ' OFFSET ' . (max(1, min(100000, $page)) - 1) * self::PAGE, $p);
        return ['total' => $n, 'pages' => max(1, (int)ceil($n / self::PAGE)), 'rows' => array_map(fn($r) => $this->row($r), $rows)];
    }

    public function get(int $id): ?array
    {
        $r = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM ' . self::TABLE . ' t WHERE t.id = :i', [':i' => $id]);
        return $r ? $this->row($r) : null;
    }

    /** What the publisher read is what gets published: everything that ends up in a contract. */
    public static function fingerprint(array $t): string
    {
        return hash('sha256', json_encode(array_map(fn($k) => $t[$k], self::SEALED), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * All revisions of this name, newest first, locked. Two drafts at the same moment never get the same number.
     * The index is named on purpose: on a small table the server would read, and lock, the texts of everybody else too.
     */
    private function revisions(string $name): array
    {
        return $this->db->fetchAll('SELECT id, revision, status, published_at FROM ' . self::TABLE . ' FORCE INDEX (uq_clib_' . self::KIND . ') WHERE name = :n ORDER BY revision DESC FOR UPDATE', [':n' => $name]);
    }

    /** Store a new draft; $base: the revision it is made from. */
    private function draft(array $c, string $name, ?array $base, array $row): int
    {
        $this->db->beginFresh();
        try {
            $last = $this->revisions($name)[0] ?? null;
            if ($last && !$base) throw new InvalidArgumentException('contracts.lib_err_name_used');
            $id = (int)$this->db->insert(self::TABLE, $row + ['name' => $name, 'revision' => (int)($last['revision'] ?? 0) + 1, 'based_on_id' => $base ? (int)$base['id'] : null,
                'created_by' => (int)$c['uid'], 'created_at' => gmdate('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            // Two people used the same new name at the same moment.
            if (str_contains($e->getMessage(), 'uq_clib_')) throw new InvalidArgumentException($base ? 'contracts.lib_err_state' : 'contracts.lib_err_name_used');
            throw $e;
        }
        $this->audit($c, 'created', $id);
        return $id;
    }

    /** A second person of the legal side publishes; the revision before it retires in the same step. */
    public function publish(array $c, int $id, string $seen): void
    {
        $this->mayManage($c);
        $ready = function (?array $t) use ($c, $seen): array {
            if (!$t || $t['status'] !== 'draft' || !hash_equals(self::fingerprint($t), $seen)) throw new RuntimeException('contracts.lib_err_state');
            if (!(int)$t['created_by'] || (int)$t['created_by'] === (int)$c['uid']) throw new RuntimeException('contracts.lib_err_second');
            return $t;
        };
        $t = $ready($this->get($id));
        // Slow (virus scan, Word to PDF), so before the lock. What was checked is what the fingerprint names.
        $this->verify($t);
        $this->db->beginFresh();
        try {
            $all = $this->revisions((string)$t['name']);
            $t = $ready($this->get($id));
            // An old draft never replaces a newer text.
            foreach ($all as $r) if ((int)$r['revision'] > (int)$t['revision'] && $r['published_at'] !== null) throw new RuntimeException('contracts.lib_err_older');
            $now = gmdate('Y-m-d H:i:s');
            foreach ($all as $r) if ($r['status'] === 'published') {
                $this->db->query('UPDATE ' . self::TABLE . " SET status = 'retired', closed_by = :u, closed_at = :a WHERE id = :i", [':u' => (int)$c['uid'], ':a' => $now, ':i' => (int)$r['id']]);
            }
            $st = $this->db->query('UPDATE ' . self::TABLE . " SET status = 'published', published_by = :u, published_at = :a WHERE id = :i AND status = 'draft'", [':u' => (int)$c['uid'], ':a' => $now, ':i' => $id]);
            if ($st->rowCount() !== 1) throw new RuntimeException('contracts.lib_err_state');
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->audit($c, 'published', $id);
    }

    /** $how: retired (no longer offered) or withdrawn (should not have been used; a reason is needed). Contracts keep their text. */
    public function close(array $c, int $id, string $how, string $reason = ''): void
    {
        $this->mayManage($c);
        $reason = self::line($reason, 500);
        $from = ['retired' => "'published'", 'withdrawn' => "'draft', 'published', 'retired'"][$how] ?? throw new InvalidArgumentException('contracts.lib_err_state');
        if ($how === 'withdrawn' && mb_strlen($reason) < 10) throw new InvalidArgumentException('contracts.lib_err_reason');
        $st = $this->db->query('UPDATE ' . self::TABLE . " SET status = :s, closed_by = :u, closed_at = :a, close_reason = :r WHERE id = :i AND status IN ($from)",
                               [':s' => $how, ':u' => (int)$c['uid'], ':a' => gmdate('Y-m-d H:i:s'), ':r' => $reason, ':i' => $id]);
        if ($st->rowCount() !== 1) throw new RuntimeException('contracts.lib_err_state');
        $this->audit($c, $how, $id, $reason);
    }

    /** Contracts this revision went into, newest first: up to 101 of those this user may open. */
    public function uses(array $c, int $id): array
    {
        if (!ContractService::canView($c)) return [];
        [$w, $p] = ContractPolicy::scope($c, 'k');
        return $this->db->fetchAll("SELECT DISTINCT k.id, k.title, k.status, k.counterparty_name FROM contract_text_uses x JOIN contracts k ON k.id = x.contract_id
              WHERE x.kind = :kd AND x.text_id = :i AND $w ORDER BY k.id DESC LIMIT 101", [':kd' => self::KIND, ':i' => $id] + $p);
    }

    /**
     * Behind the lock of the contract, before the version is stored: the text is still published, and the contract is still
     * of the type it was chosen for. Whoever withdraws a text afterwards finds this contract in the list of uses.
     */
    private function stillGood(int $id, int $contractId, array $was): array
    {
        $t = $this->db->fetchOne('SELECT status FROM ' . self::TABLE . ' WHERE id = :i LOCK IN SHARE MODE', [':i' => $id]);
        if (!$t || $t['status'] !== 'published') throw new RuntimeException('contracts.lib_err_gone');
        $k = $this->svc->get($contractId);
        if (!$k || $k['contract_type'] !== $was['contract_type']) throw new RuntimeException('contracts.lib_err_changed');
        return $k;
    }

    /** This revision went into this version. Inside the transaction that stores the version, or right after it. */
    private function used(array $c, int $id, int $contractId, int $versionId): void
    {
        $this->db->insert('contract_text_uses', ['kind' => self::KIND, 'text_id' => $id, 'contract_id' => $contractId, 'version_id' => $versionId,
            'used_by' => (int)$c['uid'] ?: null, 'used_at' => gmdate('Y-m-d H:i:s')]);
    }

    /** A contract this user may open and add a version to. */
    private function editable(array $c, int $contractId): array
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        $k = $this->svc->get($contractId);
        if (!$k || !ContractPolicy::sees($this->db, $c, $k)) throw new InvalidArgumentException('contracts.err_not_found');
        if (!empty($c['impersonated'])) throw new RuntimeException('contracts.lib_err_impersonated');
        if (!empty($k['inactive']) || !empty($c['auditor']) || ContractPolicy::readOnly($this->db, $c, $k) || !$this->svc->canUpload($c, $k)) throw new RuntimeException('contracts.err_denied');
        return $k;
    }

    private function audit(array $c, string $what, int $id, string $reason = ''): void
    {
        $t = $this->get($id);
        Auth::recordEvent((int)$c['uid'] ?: null, 'contract_' . self::KIND . '_' . $what, self::TABLE, $id,
            ['new' => ['name' => $t['name'], 'revision' => (int)$t['revision'], 'status' => $t['status']] + ($reason !== '' ? ['reason' => $reason] : [])]);
    }
}
