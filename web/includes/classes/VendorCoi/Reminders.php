<?php
// VendorCoiService: the daily COI expiry reminders (cron/coi-reminders.php) and who receives them (CLM Settings).
// Only vendors with an open or in-force contract that requires insurance. 30 days before the certificate expires the
// vendor is sent the COI form and the recipients are told; on expiry with no newer certificate the recipients are told
// again. Each stage runs once per certificate; it is recorded only when something went out, so failures retry.

trait VendorCoiReminders
{
    public const REMIND_DAYS = 30;
    private const MAX_NOTIFY_EMAILS = 20;

    /** ['groups' => [...], 'emails' => [...]]. Both empty means the contracts' legal owners. */
    public function notifySettings(): array
    {
        $get = fn(string $k) => (string)($this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = :k", [':k' => $k])['config_value'] ?? '');
        $split = fn(string $v) => array_values(array_filter(array_map('trim', explode(',', $v)), 'strlen'));
        return ['groups' => $split($get('clm_coi_notify_groups')), 'emails' => $split(strtolower($get('clm_coi_notify_emails')))];
    }

    /** Save who receives COI emails. Returns error keys (nothing saved if any). */
    public function saveNotifySettings(array $in, int $userId): array
    {
        $errs = [];
        $valid = array_column($this->db->fetchAll("SELECT group_name FROM acl_groups WHERE is_active = 1"), 'group_name');
        $groups = array_values(array_unique(array_map('strval', (array)($in['groups'] ?? []))));
        if (array_diff($groups, $valid)) $errs[] = 'contracts.coi_rs_err_groups';
        $emails = array_values(array_unique(array_filter(preg_split('/[\s,;]+/', strtolower((string)($in['emails'] ?? ''))) ?: [], 'strlen')));
        if (count($emails) > self::MAX_NOTIFY_EMAILS || array_filter($emails, fn($e) => !filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($e) > 254)) {
            $errs[] = 'contracts.coi_rs_err_emails';
        }
        if ($errs) return $errs;
        $old = $this->notifySettings();
        foreach (['clm_coi_notify_groups' => implode(',', $groups), 'clm_coi_notify_emails' => implode(',', $emails)] as $k => $v) {
            $this->db->query("INSERT INTO app_config (config_key, config_value) VALUES (:k, :v) ON DUPLICATE KEY UPDATE config_value = :v2",
                             [':k' => $k, ':v' => $v, ':v2' => $v]);
        }
        $new = ['groups' => $groups, 'emails' => $emails];
        if ($old != $new) Auth::recordEvent($userId, 'coi_notify_settings_saved', 'app_config', null, ['old' => $old, 'new' => $new]);
        return [];
    }

    /** The vendor's open or in-force contracts that require insurance. */
    private function insuredContracts(int $vendorRequestId): array
    {
        return $this->db->fetchAll("SELECT c.id, c.title, c.legal_owner_id, c.requested_by, c.restricted FROM contracts c
                 WHERE c.vendor_request_id = :v AND c.inactive = 0 AND c.status NOT IN ('expired', 'terminated')
                   AND EXISTS (SELECT 1 FROM contract_insurance_requirements r WHERE r.contract_id = c.id) ORDER BY c.id", [':v' => $vendorRequestId]);
    }

    /**
     * Who gets a vendor's COI emails: [['email', 'name', 'inapp' => bool]]. In-app recipients can open every listed
     * contract and see its details; anyone else (a typed address outside the app) gets the email without them.
     */
    public function coiRecipients(array $contracts): array
    {
        $cfg = $this->notifySettings();
        $renew = new ContractRenewalService($this->db);
        $canOpen = function (int $uid) use ($renew): bool {
            $ctx = $renew->userCtx($uid);
            return $ctx && ContractService::canView($ctx);
        };
        $users = [];
        if (!$cfg['groups'] && !$cfg['emails']) {
            $ids = array_values(array_unique(array_filter(array_map(fn($c) => (int)$c['legal_owner_id'], $contracts))));
            if ($ids) $users = $this->db->fetchAll("SELECT id, email, full_name FROM users WHERE is_active = 1 AND id IN (" . implode(',', $ids) . ")");
        }
        foreach ($cfg['groups'] as $g) {
            $users = array_merge($users, $this->db->fetchAll("SELECT DISTINCT u.id, u.email, u.full_name FROM users u
                       JOIN user_acl_groups ug ON ug.user_id = u.id JOIN acl_groups gr ON gr.id = ug.group_id
                      WHERE gr.group_name = :g AND gr.is_active = 1 AND u.is_active = 1", [':g' => $g]));
        }
        $out = [];
        foreach ($users as $u) {
            $em = strtolower(trim((string)$u['email']));
            if (filter_var($em, FILTER_VALIDATE_EMAIL) && $canOpen((int)$u['id'])) $out[$em] = ['email' => $em, 'name' => (string)$u['full_name'], 'inapp' => true];
        }
        foreach ($cfg['emails'] as $em) {
            if (isset($out[$em]) || !filter_var($em, FILTER_VALIDATE_EMAIL)) continue;
            $u = $this->db->fetchOne("SELECT id, full_name FROM users WHERE is_active = 1 AND LOWER(email) = :e LIMIT 1", [':e' => $em]);
            $out[$em] = ['email' => $em, 'name' => (string)($u['full_name'] ?? ''), 'inapp' => $u && $canOpen((int)$u['id'])];
        }
        return array_values($out);
    }

    /**
     * Run the reminders for $today (Y-m-d, app time). $send(vendor, coi, stage, contracts, recipients, requestNote)
     * returns how many emails went out; tests pass a recorder. Returns counts and errors.
     */
    public function runReminders(?string $today = null, bool $dryRun = false, ?callable $send = null): array
    {
        $st = ['renewal' => 0, 'expired' => 0, 'requested' => 0, 'emails' => 0, 'skipped' => 0, 'errors' => []];
        if (!ContractService::enabled()) return $st;
        $today = $today ?? date('Y-m-d');
        $horizon = date('Y-m-d', strtotime($today . ' +' . self::REMIND_DAYS . ' days'));
        $send = $send ?? [$this, 'reminderEmail'];
        $vids = array_column($this->db->fetchAll("SELECT DISTINCT c.vendor_request_id v FROM contracts c
                 WHERE c.vendor_request_id IS NOT NULL AND c.inactive = 0 AND c.status NOT IN ('expired', 'terminated')
                   AND EXISTS (SELECT 1 FROM contract_insurance_requirements r WHERE r.contract_id = c.id)"), 'v');
        foreach ($vids as $vid) {
            $vid = (int)$vid;
            $coi = $this->latest($vid);
            if (!$coi || empty($coi['expiration_date']) || $coi['expiration_date'] > $horizon) continue;
            $stage = $coi['expiration_date'] < $today ? 'expired' : 'renewal';
            if ($this->db->fetchOne("SELECT id FROM coi_reminders WHERE coi_id = :c AND stage = :s", [':c' => (int)$coi['id'], ':s' => $stage])) {
                $st['skipped']++;
                continue;
            }
            $vendor = $this->db->fetchOne("SELECT id, vendor_name FROM vendor_onboarding_requests WHERE id = :v", [':v' => $vid]);
            $contracts = $this->insuredContracts($vid);
            if (!$vendor || !$contracts) continue;
            $st[$stage]++;
            $open = $this->openRequest($vid);
            $note = $open ? 'open' : 'none';
            if ($dryRun) { if (!$open) $st['requested']++; continue; }
            $aid = null;
            if (!$open) {
                $by = 0;
                foreach ($contracts as $c) foreach ([(int)$c['legal_owner_id'], (int)$c['requested_by']] as $u) {
                    if (!$by && $u > 0 && $this->db->fetchOne("SELECT id FROM users WHERE id = :u AND is_active = 1", [':u' => $u])) $by = $u;
                }
                try {
                    if (!$by) throw new RuntimeException('contracts.err_coi_no_sender');
                    $r = $this->request($vid, $by, true);
                    $aid = (int)$r['assessment_id'];
                    $note = $r['emailed'] ? 'sent' : 'created';
                    $st['requested']++;
                } catch (Throwable $e) {
                    $note = 'failed';
                    $st['errors'][] = 'Vendor ' . $vid . ': could not request a COI (' . $e->getMessage() . ')';
                }
            }
            $sent = (int)$send($vendor, $coi, $stage, $contracts, $this->coiRecipients($contracts), $note);
            $st['emails'] += $sent;
            if ($sent === 0 && $aid === null) {
                $st['errors'][] = 'Vendor ' . $vid . ': nothing delivered; will retry';
                continue;
            }
            $this->db->insert('coi_reminders', ['coi_id' => (int)$coi['id'], 'stage' => $stage, 'assessment_id' => $aid, 'emails' => $sent]);
            $svc = new ContractService($this->db);
            $ctx = ['uid' => 0, 'name' => 'COI reminders', 'ip' => '', 'admin' => false, 'cyber' => false, 'legal' => false, 'procurement' => false];
            foreach ($contracts as $c) {
                $svc->logEvent((int)$c['id'], $ctx, 'coi_reminder', ['stage' => $stage, 'request' => $note, 'emails' => $sent,
                               'expires' => $coi['expiration_date'], 'assessment' => $aid]);
            }
        }
        return $st;
    }

    /** The reminder email to each recipient; returns how many went out. */
    public function reminderEmail(array $vendor, array $coi, string $stage, array $contracts, array $to, string $note): int
    {
        if (!$to) return 0;
        try {
            $mail = new EmailService($this->db, $this->enc());
        } catch (Throwable $e) {
            error_log('COI reminder email: ' . $e->getMessage());
            return 0;
        }
        $days = (int)floor((strtotime((string)$coi['expiration_date']) - strtotime(date('Y-m-d'))) / 86400);
        $ask = ['sent' => 'We have emailed the vendor the COI form asking for a renewed certificate.',
                'created' => 'A COI form was created for the vendor, but email is off: send them the link from their Assessments tab.',
                'open' => 'A COI form is already out with the vendor.',
                'failed' => 'The vendor could not be asked automatically. Ask them from the contract\'s Insurance card.',
                'none' => ''][$note] ?? '';
        $plain = [
            'headline' => $stage === 'expired' ? 'Certificate of insurance expired'
                : ($days <= 0 ? 'Certificate of insurance expires today' : 'Certificate of insurance expires in ' . $days . ' day' . ($days === 1 ? '' : 's')),
            'what' => ($stage === 'expired' ? 'The certificate expired on ' . $coi['expiration_date'] . ' and no newer one has been received. '
                : 'The vendor\'s certificate of insurance is about to expire. ') . $ask,
            'party' => (string)$vendor['vendor_name'],
            'insurer' => (string)($coi['insurer'] ?? '-'),
            'expiration' => (string)$coi['expiration_date'],
        ];
        // A restricted contract is not named in an email that goes to a group.
        $open = array_values(array_filter($contracts, fn($c) => empty($c['restricted'])));
        $inapp = $plain + ['contracts' => implode("\n", array_map(fn($c) => (string)$c['title'], $open)),
                           'contract_url' => $open ? baseUrl('legal-contract.php?id=' . (int)$open[0]['id'] . '#insurance') : ''];
        $outside = $plain + ['contracts' => '', 'contract_url' => ''];
        $sent = 0;
        foreach ($to as $r) {
            $res = $mail->sendContractEmail('contract_coi_alert', $r['inapp'] ? $inapp : $outside, (string)$r['email']);
            if (!empty($res['success'])) $sent++;
        }
        return $sent;
    }
}
