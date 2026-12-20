<?php
// GripService: TPRM to Grip write-back: labels, primary contact and reconcile. A trait of GripService: methods only;
// its constants and properties stay on the class.

trait GripServiceWriteback
{
    public function writebackEnabled(): bool { return $this->writebackEnabled && $this->isEnabled(); }

    /** POST /public/saas/{id}/label with {"label": ...}. */
    public function addLabel(string $gripId, string $label): array
    {
        if (!self::isGripUuid($gripId)) return ['success' => false, 'error' => 'Invalid Grip app id'];
        $res = $this->request('/' . rawurlencode($gripId) . '/label', [], 'POST', ['label' => $label]);
        return ['success' => !empty($res['success']), 'error' => !empty($res['success']) ? '' : ($res['error'] ?: 'HTTP ' . $res['http_code'])];
    }

    /** DELETE /public/saas/{id}/label with {"label": ...}. A 404 (already gone) counts as success. */
    public function removeLabel(string $gripId, string $label): array
    {
        if (!self::isGripUuid($gripId)) return ['success' => false, 'error' => 'Invalid Grip app id'];
        $res = $this->request('/' . rawurlencode($gripId) . '/label', [], 'DELETE', ['label' => $label]);
        $ok = !empty($res['success']) || (int)($res['http_code'] ?? 0) === 404;
        return ['success' => $ok, 'error' => $ok ? '' : ($res['error'] ?: 'HTTP ' . $res['http_code'])];
    }

    /** GET /public/users/{mail}/id. Returns the Grip userId, or null when the email is not a Grip user. */
    public function getUserIdByEmail(string $email): ?string
    {
        $key = strtolower(trim($email));
        if ($key === '' || !filter_var($key, FILTER_VALIDATE_EMAIL)) return null;
        if (array_key_exists($key, $this->userIdCache)) return $this->userIdCache[$key] ?: null;
        $res = $this->request('/public/users/' . rawurlencode($key) . '/id');
        $id = (!empty($res['success']) && is_array($res['data'] ?? null)) ? (string)($res['data']['userId'] ?? '') : '';
        if ($id !== '' && !self::isGripUuid($id)) $id = '';
        // Only cache a definite answer; a transient failure is retried next time.
        if ($id !== '' || in_array((int)($res['http_code'] ?? 0), [404, 422], true)) $this->userIdCache[$key] = $id;
        return $id !== '' ? $id : null;
    }

    /** POST /public/saas/{id}/update-primary-contact?user_id=... */
    public function setPrimaryContact(string $gripId, string $userId): array
    {
        if (!self::isGripUuid($gripId) || !self::isGripUuid($userId)) return ['success' => false, 'error' => 'Invalid Grip id'];
        $res = $this->request('/' . rawurlencode($gripId) . '/update-primary-contact', ['user_id' => $userId], 'POST');
        return ['success' => !empty($res['success']), 'error' => !empty($res['success']) ? '' : ($res['error'] ?: 'HTTP ' . $res['http_code'])];
    }

    public static function isGripUuid(string $id): bool
    {
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', trim($id));
    }

    /**
     * The TPRM picture of one Grip app: the onboarded vendor it maps to (by
     * registrable domain, any status but inactive) and/or its Shadow SaaS row.
     */
    private function tprmStateForApp(string $gripId): array
    {
        $app = $this->db->fetchOne("SELECT grip_id, domain, labels, primary_contact_user_id FROM shadow_saas_grip_apps WHERE grip_id = :g", [':g' => $gripId]);
        $vendor = null;
        $domain = trim((string)($app['domain'] ?? ''));
        if ($domain !== '') {
            $vendor = $this->db->fetchOne(
                "SELECT id, vendor_tier, relationship_manager FROM vendor_onboarding_requests
                  WHERE vendor_domain = :d AND status NOT IN ('inactive', 'rejected') ORDER BY id LIMIT 1",
                [':d' => $domain]
            ) ?: null;
        }
        $row = $this->db->fetchOne("SELECT status, grip_sanction_tag FROM shadow_saas WHERE grip_id = :g LIMIT 1", [':g' => $gripId]) ?: null;
        return ['app' => $app ?: null, 'vendor' => $vendor, 'row' => $row];
    }

    /**
     * Labels FairTPRM wants on a Grip app:
     *   onboarded vendor (not inactive/rejected) -> Onboarded + Tier N
     *   Shadow SaaS dismissed     -> Tolerated
     *   Shadow SaaS denied        -> Denied
     *   pending, Under Review     -> Under Review
     * plus, from the AI privacy review ($privacy, a vendor_privacy_reviews row):
     *   Privacy High|Medium|Low and File Sharing High|Medium|Low (Unknown: none)
     */
    public static function desiredLabels(?array $vendor, ?array $row, ?array $privacy = null): array
    {
        $p = self::LABEL_PREFIX;
        $out = [];
        if ($vendor) {
            $out[] = $p . 'Onboarded';
            if (in_array((string)($vendor['vendor_tier'] ?? ''), ['1', '2', '3'], true)) $out[] = $p . 'Tier ' . $vendor['vendor_tier'];
        } elseif ($row) {
            switch ($row['status'] ?? '') {
                case 'dismissed':    $out[] = $p . 'Tolerated'; break;
                case 'unsanctioned': $out[] = $p . 'Denied'; break;
                case 'pending':      if (($row['grip_sanction_tag'] ?? '') === 'under review') $out[] = $p . 'Under Review'; break;
            }
        }
        if ($privacy && ($privacy['status'] ?? '') !== 'error') {
            if (in_array($privacy['privacy_risk'] ?? '', ['High', 'Medium', 'Low'], true)) $out[] = $p . 'Privacy ' . $privacy['privacy_risk'];
            if (in_array($privacy['sharing_risk'] ?? '', ['High', 'Medium', 'Low'], true)) $out[] = $p . 'File Sharing ' . $privacy['sharing_risk'];
        }
        return $out;
    }

    /** The AI privacy review for a Grip app's domain, or null (none, or privacy labels off). */
    private function privacyReviewForDomain(?string $domain): ?array
    {
        if (!$this->privacyLabelsEnabled) return null;
        $d = strtolower(trim((string)$domain));
        if (str_starts_with($d, 'www.')) $d = substr($d, 4);
        if ($d === '') return null;
        try {
            return $this->db->fetchOne("SELECT privacy_risk, sharing_risk, status FROM vendor_privacy_reviews WHERE domain = :d", [':d' => $d]) ?: null;
        } catch (Throwable $e) {
            return null;   // table not there yet
        }
    }

    /** Grip apps (grip_id list) whose domain is $domain or www.$domain. */
    public function gripIdsForDomain(string $domain): array
    {
        $d = strtolower(trim($domain));
        if ($d === '') return [];
        return array_column($this->db->fetchAll("SELECT grip_id FROM shadow_saas_grip_apps WHERE LOWER(domain) IN (:d, :w)", [':d' => $d, ':w' => 'www.' . $d]), 'grip_id');
    }

    /**
     * Resolve a relationship manager value to an email: an email as-is, else the
     * one active FairTPRM user whose full name or username matches exactly.
     */
    private function resolveContactEmail(string $rm): ?string
    {
        $rm = trim($rm);
        if ($rm === '') return null;
        if (filter_var($rm, FILTER_VALIDATE_EMAIL)) return strtolower($rm);
        $rows = $this->db->fetchAll(
            "SELECT email FROM users WHERE is_active = 1 AND (full_name = :n OR username = :u) LIMIT 2",
            [':n' => $rm, ':u' => $rm]
        );
        if (count($rows) !== 1) return null;
        $email = strtolower(trim((string)$rows[0]['email']));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * Bring one Grip app's FairTPRM labels and primary contact in line with
     * TPRM. Writes only differences. Returns ['writes' => n, 'errors' => [..]].
     * No-op unless write-back is enabled.
     */
    public function applyWriteback(string $gripId): array
    {
        $out = ['writes' => 0, 'errors' => []];
        if (!$this->writebackEnabled() || !self::isGripUuid($gripId)) return $out;
        $st = $this->tprmStateForApp($gripId);
        if (!$st['app']) return $out; // not in the mirror yet; the next sync picks it up
        $wb = $this->db->fetchOne("SELECT * FROM shadow_saas_grip_writeback WHERE grip_id = :g", [':g' => $gripId]) ?: [];

        // ---- labels ----
        $mirrorLabels = json_decode((string)($st['app']['labels'] ?? '[]'), true);
        $mirrorLabels = is_array($mirrorLabels) ? array_values(array_filter($mirrorLabels, 'is_string')) : [];
        $written = json_decode((string)($wb['labels'] ?? '[]'), true);
        $written = is_array($written) ? $written : [];
        $ours = fn(array $l) => array_values(array_filter($l, fn($x) => strpos($x, self::LABEL_PREFIX) === 0));
        $current = array_values(array_unique(array_merge($ours($mirrorLabels), $ours($written))));
        $desired = self::desiredLabels($st['vendor'], $st['row'], $this->privacyReviewForDomain($st['app']['domain'] ?? null));
        $final = $current;
        foreach (array_diff($current, $desired) as $label) {
            $r = $this->removeLabel($gripId, $label);
            $out['writes']++;
            if ($r['success']) $final = array_values(array_diff($final, [$label]));
            else $out['errors'][] = "remove label {$label}: {$r['error']}";
        }
        foreach (array_diff($desired, $current) as $label) {
            $r = $this->addLabel($gripId, $label);
            $out['writes']++;
            if ($r['success']) $final[] = $label;
            else $out['errors'][] = "add label {$label}: {$r['error']}";
        }
        $final = array_values(array_unique($final));
        $nonOurs = array_values(array_filter($mirrorLabels, fn($x) => strpos($x, self::LABEL_PREFIX) !== 0));

        // ---- primary contact (onboarded vendors only) ----
        $contact = [
            'contact_source'  => $wb['contact_source'] ?? null,
            'contact_user_id' => $wb['contact_user_id'] ?? null,
            'contact_status'  => $wb['contact_status'] ?? null,
        ];
        $mirrorContact = $this->decryptGripRow('shadow_saas_grip_apps', ['primary_contact_user_id' => $st['app']['primary_contact_user_id'] ?? null])['primary_contact_user_id'];
        $rm = trim((string)($st['vendor']['relationship_manager'] ?? ''));
        if ($rm !== '') {
            $unchanged = ($contact['contact_source'] === $rm)
                && (in_array($contact['contact_status'], ['not_grip_user', 'no_email'], true)
                    || ($contact['contact_status'] === 'set' && (string)$contact['contact_user_id'] === (string)$mirrorContact));
            if (!$unchanged) {
                $contact['contact_source'] = $rm;
                $email = $this->resolveContactEmail($rm);
                if ($email === null) {
                    $contact['contact_status'] = 'no_email';
                    $contact['contact_user_id'] = null;
                } elseif (($uid = $this->getUserIdByEmail($email)) === null) {
                    $contact['contact_status'] = 'not_grip_user';
                    $contact['contact_user_id'] = null;
                } elseif (strcasecmp($uid, (string)$mirrorContact) === 0) {
                    $contact['contact_status'] = 'set';
                    $contact['contact_user_id'] = $uid;
                } else {
                    $r = $this->setPrimaryContact($gripId, $uid);
                    $out['writes']++;
                    if ($r['success']) {
                        $contact['contact_status'] = 'set';
                        $contact['contact_user_id'] = $uid;
                        $mirrorContact = $uid;
                        $this->db->update('shadow_saas_grip_apps',
                            $this->encryptRow('shadow_saas_grip_apps', ['primary_contact_user_id' => $uid, 'primary_contact_email' => $email]),
                            'grip_id = :g', [':g' => $gripId]);
                    } else {
                        $contact['contact_status'] = 'error';
                        $out['errors'][] = "primary contact: {$r['error']}";
                    }
                }
            }
        }

        try {
            $this->db->update('shadow_saas_grip_apps', ['labels' => json_encode(array_merge($nonOurs, $final))], 'grip_id = :g', [':g' => $gripId]);
            $this->upsert('shadow_saas_grip_writeback', [
                'grip_id'         => $gripId,
                'vendor_id'       => isset($st['vendor']['id']) ? (int)$st['vendor']['id'] : null,
                'labels'          => json_encode($final),
                'contact_source'  => $contact['contact_source'] !== null ? $this->clip((string)$contact['contact_source'], 255) : null,
                'contact_user_id' => $contact['contact_user_id'],
                'contact_status'  => $contact['contact_status'],
                'last_error'      => $out['errors'] ? $this->clip(implode('; ', $out['errors']), 500) : null,
            ], 'grip_id');
        } catch (Throwable $e) {
            error_log('Grip write-back state save failed for ' . $gripId . ': ' . $e->getMessage());
        }
        return $out;
    }

    /**
     * Sync step: walk every Grip app TPRM has an opinion on (onboarded vendors
     * matched by domain, Shadow SaaS rows, and apps FairTPRM labeled before) and
     * apply write-back, up to WRITEBACK_CAP writes per run.
     */
    public function reconcileWriteback(): array
    {
        $sum = ['apps' => 0, 'writes' => 0, 'errors' => 0];
        if (!$this->writebackEnabled()) return $sum;
        $ids = [];
        foreach ($this->db->fetchAll(
            "SELECT DISTINCT a.grip_id FROM shadow_saas_grip_apps a
               JOIN vendor_onboarding_requests v ON v.vendor_domain = a.domain AND v.status NOT IN ('inactive', 'rejected')
              WHERE a.domain IS NOT NULL AND a.domain != ''") as $r) $ids[$r['grip_id']] = true;
        foreach ($this->db->fetchAll(
            "SELECT grip_id FROM shadow_saas WHERE source = 'grip' AND grip_id IS NOT NULL
               AND (status IN ('dismissed', 'unsanctioned') OR (status = 'pending' AND grip_sanction_tag = 'under review'))") as $r) $ids[$r['grip_id']] = true;
        foreach ($this->db->fetchAll("SELECT grip_id FROM shadow_saas_grip_writeback WHERE labels IS NOT NULL AND labels != '[]'") as $r) $ids[$r['grip_id']] = true;
        // Apps with a settled AI privacy rating get Privacy / File Sharing labels.
        if ($this->privacyLabelsEnabled) {
            try {
                foreach ($this->db->fetchAll(
                    "SELECT a.grip_id FROM shadow_saas_grip_apps a
                       JOIN vendor_privacy_reviews r ON r.domain = IF(LOWER(a.domain) LIKE 'www.%', SUBSTRING(LOWER(a.domain), 5), LOWER(a.domain))
                      WHERE r.status <> 'error' AND (r.privacy_risk <> 'Unknown' OR r.sharing_risk <> 'Unknown')") as $r) $ids[$r['grip_id']] = true;
            } catch (Throwable $e) {}
        }
        foreach (array_keys($ids) as $gid) {
            if ($sum['writes'] >= self::WRITEBACK_CAP) {
                error_log('Grip write-back: reached the per-run cap of ' . self::WRITEBACK_CAP . ' writes; the rest continue next sync');
                break;
            }
            try {
                $r = $this->applyWriteback((string)$gid);
            } catch (Throwable $e) {
                $r = ['writes' => 0, 'errors' => [$e->getMessage()]];
                error_log('Grip write-back failed for ' . $gid . ': ' . $e->getMessage());
            }
            $sum['apps']++;
            $sum['writes'] += $r['writes'];
            $sum['errors'] += count($r['errors']);
            if ($r['writes'] > 0 && self::WRITEBACK_THROTTLE_MS > 0) usleep(self::WRITEBACK_THROTTLE_MS * 1000);
        }
        return $sum;
    }
}
