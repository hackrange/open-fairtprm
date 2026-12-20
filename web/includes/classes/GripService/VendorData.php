<?php
// GripService: Vendor enrichment from Grip: scorecard ratings, app data and domain resolution. A trait of GripService:
// methods only; its constants and properties stay on the class.

trait GripServiceVendorData
{
    /**
     * Stamp onboarded vendors with the SecurityScorecard letter rating (A/B/C/D/F)
     * of the Grip app matching their registrable domain. Builds the domain→rating
     * map from the apps already fetched this run (the persisted mirror is sparse).
     * Onboarded vendors are excluded from the Shadow SaaS list, so this is how they
     * get an SSC value for the sortable column on vendor-srs-list.php.
     */
    private function enrichVendorScorecardRatings(array $apps): void
    {
        // domain => ['rating' => letter|'', 'data' => curated array|null]
        $byDomain = [];
        foreach ($apps as $app) {
            $dom = !empty($app['url']) ? (string)self::extractDomain($app['url']) : '';
            if ($dom === '') continue;
            $g = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
            $r = self::scorecardLetter($g);
            $data = $this->curateVendorGripAppData($g);
            // Carry the Grip app id so the "SaaS Data" tab can deep-link the
            // active-accounts count to grip-saas-users.php?id=<grip_id>.
            $gid = (string)($app['id'] ?? '');
            if ($data !== null && $gid !== '') $data['grip_id'] = $gid;
            // First instance of a domain wins; merge so a later instance can fill
            // a gap the first one left (rating present here, data present there).
            if (!isset($byDomain[$dom])) {
                $byDomain[$dom] = ['rating' => $r, 'data' => $data];
            } else {
                if ($byDomain[$dom]['rating'] === '' && $r !== '') $byDomain[$dom]['rating'] = $r;
                if (empty($byDomain[$dom]['data']) && !empty($data))  $byDomain[$dom]['data'] = $data;
            }
        }
        if (!$byDomain) return;
        foreach ($byDomain as $dom => $info) {
            $fields = [];
            if ($info['rating'] !== '')    $fields['security_scorecard_rating'] = $info['rating'];
            if (!empty($info['data']))     $fields['grip_app_data'] = json_encode($info['data']);
            if (!$fields) continue;
            try {
                $this->db->update(
                    'vendor_onboarding_requests',
                    $fields,
                    "LOWER(vendor_domain) = :d AND status != 'inactive'",
                    [':d' => strtolower($dom)]
                );
            } catch (Throwable $e) {
                error_log('Vendor Grip enrich update failed for ' . $dom . ': ' . $e->getMessage());
            }
        }
    }

    /** SecurityScorecard letter (A/B/C/D/F) from a Grip app's gripData, or ''. */
    private static function scorecardLetter(array $g): string
    {
        $r = (isset($g['securityScorecardRating']) && is_string($g['securityScorecardRating']) && $g['securityScorecardRating'] !== '')
            ? strtoupper(substr(trim($g['securityScorecardRating']), 0, 1)) : '';
        return in_array($r, ['A', 'B', 'C', 'D', 'F'], true) ? $r : '';
    }

    /**
     * Stamp one vendor with the Grip telemetry of the app it was onboarded from
     * (grip_app_data + SecurityScorecard rating), so the "SaaS Data" tab keeps
     * the Grip data immediately instead of waiting for the next sync to match it
     * by domain. Onboarding deletes the shadow_saas row, so this is the hand-off.
     * Live single-app fetch; best effort. @return bool true when something was stamped
     */
    public function stampVendorFromApp(int $vendorId, string $gripId): bool
    {
        if ($vendorId <= 0 || !$this->isConfigured()) return false;
        $app = $this->getAppDetail($gripId);
        if (!$app) return false;
        $g = is_array($app['gripData'] ?? null) ? $app['gripData'] : [];
        $fields = [];
        if (($r = self::scorecardLetter($g)) !== '') $fields['security_scorecard_rating'] = $r;
        $data = $this->curateVendorGripAppData($g);
        if ($data !== null) {
            $data['grip_id'] = trim($gripId);
            $fields['grip_app_data'] = json_encode($data);
        }
        if (!$fields) return false;
        $this->db->update('vendor_onboarding_requests', $fields, 'id = :id', [':id' => $vendorId]);
        return true;
    }

    /**
     * Curate the subset of a Grip app's gripData surfaced on the vendor-onboarding
     * "SaaS Data" tab. Returns null when nothing useful is present so we never
     * stamp an empty JSON blob over a vendor record. Values are normalized to
     * display-ready scalars/arrays; the view does the final formatting.
     */
    private function curateVendorGripAppData(array $g): ?array
    {
        $ai = is_array($g['aiDepth'] ?? null) ? $g['aiDepth'] : [];
        $aiLevel = trim((string)($ai['level'] ?? ''));
        $aiDesc  = trim((string)($ai['description'] ?? ''));
        $compliances = [];
        if (is_array($g['compliances'] ?? null)) {
            foreach ($g['compliances'] as $c) {
                $c = trim((string)$c);
                if ($c !== '') $compliances[] = $c;
            }
        }
        // SAML/MFA support in Grip can be a bool, a string, or an object map.
        $saml = $this->normalizeSupportFlag($g['samlSupported'] ?? null);
        $mfa  = $this->normalizeSupportFlag($g['mfaSupported'] ?? null);

        $data = [
            'first_event_time'    => $this->parseDate($g['firstEventTime'] ?? null),
            'number_of_users'     => isset($g['numberOfUsers']) ? (int)$g['numberOfUsers'] : null,
            'last_known_usage'    => $this->parseDate($g['lastKnownUsage'] ?? null),
            'sanction_tag'        => isset($g['sanctionTag']) && $g['sanctionTag'] !== '' ? (string)$g['sanctionTag'] : null,
            'category'            => isset($g['category']) && $g['category'] !== '' ? (string)$g['category'] : null,
            'ai_depth'            => ($aiLevel !== '' || $aiDesc !== '') ? trim($aiLevel . ($aiDesc !== '' ? ($aiLevel !== '' ? ' — ' : '') . $aiDesc : '')) : null,
            'compliances'         => $compliances ?: null,
            'saml_supported'      => $saml,
            'mfa_supported'       => $mfa,
        ];
        foreach ($data as $v) {
            if ($v !== null && $v !== [] && $v !== '') return $data;
        }
        return null;
    }

    /**
     * Reduce Grip's SAML/MFA support telemetry (bool | string | object map of
     * providers) to a human label: 'Yes'/'No', the raw string, or a comma list
     * of the supported providers. Returns null when nothing is known.
     */
    private function normalizeSupportFlag($val): ?string
    {
        if ($val === null) return null;
        if (is_bool($val)) return $val ? 'Yes' : 'No';
        if (is_string($val)) { $val = trim($val); return $val !== '' ? $val : null; }
        if (is_array($val)) {
            $providers = [];
            foreach ($val as $k => $v) {
                $on = is_bool($v) ? $v : (is_string($v) ? !in_array(strtolower(trim($v)), ['', '0', 'false', 'no'], true) : (bool)$v);
                if ($on) $providers[] = is_string($k) ? $k : (string)$v;
            }
            if ($providers) return implode(', ', $providers);
            return !empty($val) ? 'Yes' : 'No';
        }
        return null;
    }

    /**
     * Resolve a Grip SaaS app's registrable domain, most-local source first:
     *   1. the value already known to the caller (apps-mirror domain),
     *   2. the apps mirror url, 3. the Shadow SaaS list (vendor_domain),
     *   4. a live single-app API fetch (GET /public/saas/{id} → url) - Grip's
     *      domain telemetry, which covers incident apps absent from local tables.
     * Cached per run. Returns '' when no domain can be determined.
     */
    private function resolveGripAppDomain(string $gripId, string $known = ''): string
    {
        $known = trim($known);
        if ($known !== '') return $known;
        if ($gripId === '') return '';
        if (array_key_exists($gripId, $this->appDomainCache)) return $this->appDomainCache[$gripId];

        $domain = '';
        $row = $this->db->fetchOne("SELECT domain, url FROM shadow_saas_grip_apps WHERE grip_id = :g", [':g' => $gripId]);
        if ($row) {
            $domain = trim((string)($row['domain'] ?? ''));
            if ($domain === '' && !empty($row['url'])) $domain = (string)self::extractDomain($row['url']);
        }
        if ($domain === '') {
            $ss = $this->db->fetchOne("SELECT vendor_domain FROM shadow_saas WHERE grip_id = :g LIMIT 1", [':g' => $gripId]);
            if ($ss) $domain = trim((string)($ss['vendor_domain'] ?? ''));
        }
        if ($domain === '' && $this->isConfigured()) {
            try {
                $res = $this->request('/' . rawurlencode($gripId));
                if (!empty($res['success']) && is_array($res['data']) && !empty($res['data']['url'])) {
                    $domain = (string)self::extractDomain($res['data']['url']);
                }
            } catch (Throwable $e) {
                error_log('Grip app domain fetch failed for ' . $gripId . ': ' . $e->getMessage());
            }
        }
        $this->appDomainCache[$gripId] = $domain;
        return $domain;
    }
}
