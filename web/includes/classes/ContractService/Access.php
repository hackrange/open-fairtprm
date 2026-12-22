<?php
// ContractService: Encryption, local time, the request context and who may view, edit, upload or move a contract. A
// trait of ContractService: methods only; its constants and properties stay on the class.

trait ContractServiceAccess
{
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
        $c = [
            'uid' => (int)($u['id'] ?? 0),
            'name' => (string)($u['full_name'] ?? $u['username'] ?? ''),
            'admin' => (bool)($session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator')),
            'cyber' => hasGroup('cyber_tprm'),
            'legal' => hasGroup('legal'),
            'procurement' => hasGroup('procurement'),
            'auditor' => hasGroup('auditor'),
            'ip' => $ip,
            // Super administrators alone take exceptional access and delete without a second person; neither
            // holds while an administrator acts as another user.
            'super' => (bool)$session->get('is_super_admin'),
            'impersonated' => !empty($session->get('impersonation_original')),
        ];
        // On someone's access list: may reach the pages without a CLM role, and sees only those contracts.
        $c['listed'] = !ContractPolicy::roleCan($c, 'view') && ContractPolicy::listedAnywhere(Database::getInstance(), $c['uid']);
        // From here on this request reads contracts as this user (restricted contracts: ContractPolicy).
        ContractPolicy::setActor($c);
        return $c;
    }

    /** Manages contracts: the legal side. Which roles that is depends on the access policy preset. */
    public static function isLegalSide(array $c): bool
    {
        return ContractPolicy::roleCan($c, 'manage');
    }

    /** Reads and comments without managing (enterprise preset: Cyber TPRM). */
    public static function canReview(array $c): bool
    {
        return ContractPolicy::roleCan($c, 'review');
    }

    /** May reach the contract pages at all. One contract: ContractPolicy::sees(), applied by get(). */
    public static function canView(array $c): bool
    {
        return ContractPolicy::roleCan($c, 'view') || !empty($c['listed']);
    }

    /** May create contracts and work on them in intake and drafting. */
    public static function canIntake(array $c): bool
    {
        return ContractPolicy::roleCan($c, 'intake');
    }

    public function isDelegate(int $contractId, int $userId): bool
    {
        return (bool)$this->db->fetchOne(
            "SELECT id FROM contract_delegations WHERE contract_id = :c AND user_id = :u AND revoked_at IS NULL LIMIT 1",
            [':c' => $contractId, ':u' => $userId]);
    }

    public function canEdit(array $c, array $contract): bool
    {
        if (!ContractPolicy::sees($this->db, $c, $contract)) return false;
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
        if (!ContractPolicy::sees($this->db, $c, $contract)) return [];
        if (self::isLegalSide($c)) return array_values(array_diff(self::STATUSES, [$st]));
        if (!empty($c['procurement'])) {
            if ($st === 'intake') return ['drafting', 'legal_review'];
            if ($st === 'drafting') return ['legal_review'];
        }
        return [];
    }
}
