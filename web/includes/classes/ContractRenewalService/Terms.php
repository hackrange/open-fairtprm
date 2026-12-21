<?php
// ContractRenewalService: Term updates under the reference lock, owner candidates, cleaning terms and the renewal
// decision. A trait of ContractRenewalService: methods only; its constants and properties stay on the class.

trait ContractRenewalServiceTerms
{
    /** The CLM role context of any user (for checks on someone other than the caller). */
    public function userCtx(int $uid): ?array
    {
        if ($uid <= 0) return null;
        $u = $this->db->fetchOne('SELECT id, is_admin, is_super_admin, is_active FROM users WHERE id = :id', [':id' => $uid]);
        if (!$u || (int)$u['is_active'] !== 1) return null;
        $g = array_column($this->db->fetchAll('SELECT g.group_name FROM acl_groups g JOIN user_acl_groups ug ON ug.group_id = g.id
                                                WHERE ug.user_id = :u AND g.is_active = 1', [':u' => $uid]), 'group_name');
        return ['uid' => $uid, 'admin' => (int)$u['is_super_admin'] === 1 || (int)$u['is_admin'] === 1 || in_array('administrator', $g, true),
                'cyber' => in_array('cyber_tprm', $g, true), 'legal' => in_array('legal', $g, true), 'procurement' => in_array('procurement', $g, true)];
    }

    /** A unique-key violation, whether raw PDO or wrapped by Database::query(). */
    public static function isDuplicateKey(Throwable $e): bool
    {
        for ($x = $e; $x; $x = $x->getPrevious()) {
            if ($x instanceof PDOException && (string)$x->getCode() === '23000') return true;
            if (preg_match('/SQLSTATE\[23000\].*\b1062\b|Duplicate entry/', $x->getMessage())) return true;
        }
        return false;
    }

    /** Refuse term changes the caller may not make (see PROCUREMENT_SIGNED_FIELDS); $row is from cleanTerms(). */
    public function assertTermsAllowed(array $c, array $k, array $row): void
    {
        // Procurement changes everything while it may edit the contract (intake,
        // drafting, or as a delegate); after that only its owner and the ERP reference.
        if (ContractService::isLegalSide($c) || $this->svc->canEdit($c, $k)) return;
        $changed = array_filter($row, fn($v, $f) => $f !== 'notice_deadline' && (string)($k[$f] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
        if (array_diff(array_keys($changed), self::PROCUREMENT_SIGNED_FIELDS)) throw new RuntimeException('contracts.err_rn_legal_only');
    }

    /** Serialize writes of one ERP reference (MariaDB/MySQL named lock, re-entrant in one session). */
    public function withRefLock(?string $ref, callable $fn)
    {
        if ($ref === null || $ref === '') return $fn();
        // Same equality as the unique key (utf8mb4_unicode_ci: case, accents, trailing spaces).
        $w = $this->db->fetchOne("SELECT HEX(WEIGHT_STRING(CONVERT(:r USING utf8mb4) COLLATE utf8mb4_unicode_ci)) w", [':r' => $ref]);
        $name = 'clm_ref_' . substr(hash('sha256', (string)($w['w'] ?? $ref)), 0, 40);
        $got = $this->db->fetchOne('SELECT GET_LOCK(:n, 10) l', [':n' => $name]);
        if ((int)($got['l'] ?? 0) !== 1) throw new RuntimeException('contracts.err_busy');
        try {
            return $fn();
        } finally {
            $this->db->fetchOne('SELECT RELEASE_LOCK(:n) l', [':n' => $name]);
        }
    }

    /** Procurement / sourcing owners: procurement members plus the legal-side owners. */
    public function procurementOwnerCandidates(): array
    {
        $seen = [];
        foreach ($this->svc->groupMembers('procurement') as $u) $seen[(int)$u['id']] = $u;
        foreach ($this->svc->ownerCandidates() as $u) $seen[(int)$u['id']] = $u;
        uasort($seen, fn($a, $b) => strcasecmp((string)$a['full_name'], (string)$b['full_name']));
        return array_values($seen);
    }

    /**
     * Renewal terms, relationships and the ERP reference. Allowed in every
     * status (these are about the agreement, not its text), so procurement can
     * keep a signed contract's renewal terms current.
     */
    public function updateTerms(array $c, int $id, array $in): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($id);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        $ref = array_key_exists('external_ref', $in) ? trim((string)$in['external_ref']) : null;
        $changed = $this->withRefLock($ref, function () use ($c, $id, $in, $k) {
            $row = $this->cleanTerms($id, $in, $k);
            $changed = array_filter($row, fn($v, $f) => (string)($k[$f] ?? '') !== (string)($v ?? ''), ARRAY_FILTER_USE_BOTH);
            if (!$changed) return [];
            $this->assertTermsAllowed($c, $k, $row);
            $this->db->beginTransaction();
            try {
                $this->db->update('contracts', $changed, 'id = :id', [':id' => $id]);
                $this->svc->logEvent($id, $c, 'renewal_updated', ['old' => array_intersect_key($k, $changed), 'new' => $changed]);
                $this->db->commit();
            } catch (Throwable $e) {
                $this->db->rollback();
                if (self::isDuplicateKey($e)) throw new InvalidArgumentException('contracts.err_external_ref_taken');
                throw $e;
            }
            return $changed;
        });
        if (!$changed) return;
        Auth::recordEvent($c['uid'] ?: null, 'contract_renewal_update', 'contracts', $id, ['old' => array_intersect_key($k, $changed), 'new' => $changed]);
    }

    /** Validated renewal fields; the notice deadline is always derived, never taken from input. */
    public function cleanTerms(int $id, array $in, array $current): array
    {
        $out = [];
        $type = array_key_exists('renewal_type', $in) ? (string)$in['renewal_type'] : (string)($current['renewal_type'] ?? 'fixed');
        if (!in_array($type, self::RENEWAL_TYPES, true)) throw new InvalidArgumentException('contracts.err_renewal_type');
        $out['renewal_type'] = $type;
        foreach (['renewal_term_months' => [1, 120], 'notice_period_days' => [1, 730]] as $f => [$lo, $hi]) {
            $v = array_key_exists($f, $in) ? trim((string)$in[$f]) : (string)($current[$f] ?? '');
            if ($v === '') { $out[$f] = null; continue; }
            if (!ctype_digit($v) || (int)$v < $lo || (int)$v > $hi) throw new InvalidArgumentException('contracts.err_' . $f);
            $out[$f] = (int)$v;
        }
        if ($type !== 'auto') $out['renewal_term_months'] = null;
        if (array_key_exists('procurement_owner_id', $in)) {
            $o = (int)$in['procurement_owner_id'];
            if ($o && !in_array($o, array_map(fn($u) => (int)$u['id'], $this->procurementOwnerCandidates()), true)) {
                throw new InvalidArgumentException('contracts.err_owner');
            }
            $out['procurement_owner_id'] = $o ?: null;
        }
        if (array_key_exists('parent_contract_id', $in)) {
            // A link to an agreement this user may not open was not on their form: it is kept, never dropped or changed.
            $cur = (int)($this->db->fetchOne("SELECT parent_contract_id p FROM contracts WHERE id = :id", [':id' => $id])['p'] ?? 0);
            $curRow = $cur ? $this->db->fetchOne("SELECT id, restricted, legal_owner_id FROM contracts WHERE id = :id", [':id' => $cur]) : null;
            $hidden = $curRow && !ContractPolicy::sees($this->db, ContractPolicy::actor(), $curRow);
            if (!$hidden && (int)$in['parent_contract_id'] !== $cur) $out['parent_contract_id'] = $this->validParent($id, (int)$in['parent_contract_id']);
        }
        if (array_key_exists('external_ref', $in)) {
            $ref = trim((string)$in['external_ref']);
            if (!mb_check_encoding($ref, 'UTF-8') || mb_strlen($ref) > 100 || preg_match('/[\x00-\x1f\x7f]/u', $ref)) throw new InvalidArgumentException('contracts.err_external_ref');
            $out['external_ref'] = $ref === '' ? null : $ref;
            if ($out['external_ref'] !== null && $this->db->fetchOne("SELECT id FROM contracts WHERE external_ref = :r AND id <> :id",
                                                                     [':r' => $out['external_ref'], ':id' => $id])) {
                throw new InvalidArgumentException('contracts.err_external_ref_taken');
            }
        }
        $out['notice_deadline'] = self::noticeDeadline($current['expiration_date'] ?? null, $out['notice_period_days']);
        return $out;
    }

    /** Keep the stored notice deadline in step after the expiration changes. */
    public function syncNoticeDeadline(int $id): void
    {
        $k = $this->db->fetchOne("SELECT expiration_date, notice_period_days, notice_deadline FROM contracts WHERE id = :id", [':id' => $id]);
        if (!$k) return;
        $nd = self::noticeDeadline($k['expiration_date'], $k['notice_period_days']);
        if ((string)$nd !== (string)$k['notice_deadline']) $this->db->update('contracts', ['notice_deadline' => $nd], 'id = :id', [':id' => $id]);
    }

    public function decide(array $c, int $id, string $decision, string $note): void
    {
        if (!ContractService::enabled()) throw new RuntimeException('contracts.err_module_off');
        if (!self::canManage($c)) throw new RuntimeException('contracts.err_denied');
        $k = $this->svc->get($id);
        if (!$k) throw new InvalidArgumentException('contracts.err_not_found');
        if ($decision === '') $decision = null;
        elseif (!in_array($decision, self::DECISIONS, true)) throw new InvalidArgumentException('contracts.err_decision');
        if (!ContractService::isLegalSide($c)) {
            // Procurement may record renew or renegotiate; ending a contract is legal's call,
            // and a decision the legal side recorded stays until the legal side changes it.
            if ($decision === 'terminate') throw new RuntimeException('contracts.err_rn_legal_only');
            if ($k['renewal_decision'] && !empty($k['renewal_decided_by_legal'])) {
                throw new RuntimeException('contracts.err_rn_legal_decided');
            }
        }
        $note = mb_substr(trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', '', $note)), 0, 1000);
        $row = ['renewal_decision' => $decision, 'renewal_decision_note' => $note === '' ? null : $note,
                'renewal_decided_by' => $decision ? ((int)$c['uid'] ?: null) : null, 'renewal_decided_at' => $decision ? gmdate('Y-m-d H:i:s') : null,
                'renewal_decided_by_legal' => $decision && ContractService::isLegalSide($c) ? 1 : 0];
        $this->db->beginTransaction();
        try {
            $this->db->update('contracts', $row, 'id = :id', [':id' => $id]);
            $this->svc->logEvent($id, $c, 'renewal_decided', ['from' => $k['renewal_decision'], 'to' => $decision, 'note' => $row['renewal_decision_note']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        Auth::recordEvent($c['uid'] ?: null, 'contract_renewal_decision', 'contracts', $id, ['old' => ['renewal_decision' => $k['renewal_decision']], 'new' => $row]);
    }
}
