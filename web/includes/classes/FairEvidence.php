<?php
/**
 * What a vendor's completed assessments and certificates say, for a FAIR analysis. The one reader behind the prefill of
 * a new analysis, the edit page and the vendor lookup on the form.
 *
 * Every completed questionnaire counts (the newest of each template): a newer certificate or questionnaire does not hide
 * the answers of another one. The newest answer wins, an older one only fills what is still empty.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
class FairEvidence
{
    /** Longest text the summaries may add to a note (the columns hold 64 KB, encrypted). */
    private const SUMMARY_LIMIT = 24000;

    /** Fields a valid ISO 27001 certificate describes when no answer does. */
    private const ISO_FIELDS = ['certifications', 'compliance', 'security_governance', 'incident_response_plan', 'continuous_monitoring',
        'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management', 'patch_management', 'access_controls',
        'data_encryption', 'network_security'];

    /** The newest completed assessment of each template; certificates of insurance are read by VendorCoiService. */
    private array $assessments = [];
    private array $answers = [];
    private array $certificates = [];

    public function __construct(private Database $db, private int $vendorId)
    {
        $rows = $db->fetchAll(
            "SELECT va.id, va.template_id, va.completed_at, va.certificate_uploaded, va.certificate_expiry,
                    t.slug AS template_slug, t.name AS template_name
               FROM vendor_assessments va JOIN assessment_templates t ON t.id = va.template_id
              WHERE va.vendor_request_id = :v AND va.status = 'completed' AND t.slug <> 'coi-certificate-of-insurance'
              ORDER BY va.completed_at DESC, va.id DESC",
            [':v' => $vendorId]
        );
        foreach ($rows as $row) $this->assessments[$row['template_id']] ??= $row;
        foreach ($this->assessments as $a) {
            $this->answers[(int)$a['id']] = $db->fetchAll(
                "SELECT q.question_text, r.response_value, s.name AS section_name
                   FROM vendor_assessment_responses r
                   JOIN assessment_questions q ON q.id = r.question_id
                   JOIN assessment_sections s ON s.id = q.section_id
                  WHERE r.assessment_id = :a AND r.response_value IS NOT NULL AND r.response_value <> ''
                  ORDER BY s.sort_order, q.sort_order",
                [':a' => $a['id']]
            );
        }
        // An upload and a document on file are the same kind of proof; any one that is valid today counts
        $this->certificates = array_merge(
            $db->fetchAll(
                "SELECT va.certificate_expiry AS expiry, va.certificate_valid_from AS starts, NULL AS covers FROM vendor_assessments va JOIN assessment_templates t ON t.id = va.template_id
                  WHERE va.vendor_request_id = :v AND va.status = 'completed' AND va.certificate_uploaded = 1 AND t.slug = 'iso-27001-2022'",
                [':v' => $vendorId]
            ),
            $db->fetchAll(
                "SELECT certification_expiration_date AS expiry, certification_valid_from AS starts, certification_covers_service AS covers FROM vendor_documents
                  WHERE vendor_request_id = :v AND is_active = 1 AND certification_type LIKE '%ISO%27001%'",
                [':v' => $vendorId]
            )
        );
    }

    /**
     * The ISO 27001 certificate on file: state 'valid', 'future' (starts later), 'scope' (does not cover the service we
     * use), 'undated' (no expiry date recorded), 'expired' or 'none', with its dates. Only 'valid' lowers a figure by
     * itself. The last day of a certificate still counts. scope_known: somebody recorded that it covers the service.
     */
    public function isoCertificate(): array
    {
        $day = fn($v): ?string => ($d = substr((string)$v, 0, 10)) > '0000-00-00' ? $d : null;
        $today = date('Y-m-d');
        $best = ['state' => 'none', 'expiry' => null, 'starts' => null, 'scope_known' => false];
        $rank = array_flip(['valid', 'future', 'scope', 'undated', 'expired', 'none']);
        foreach ($this->certificates as $c) {
            [$expiry, $starts] = [$day($c['expiry']), $day($c['starts'])];
            $state = match (true) {
                $expiry !== null && $expiry < $today => 'expired',
                $c['covers'] !== null && !(int)$c['covers'] => 'scope',
                $expiry === null => 'undated',
                $starts !== null && $starts > $today => 'future',
                default => 'valid',
            };
            $one = ['state' => $state, 'expiry' => $expiry, 'starts' => $starts, 'scope_known' => (int)$c['covers'] === 1];
            if (($rank[$state] <=> $rank[$best['state']] ?: $best['scope_known'] <=> $one['scope_known'] ?: (string)$best['expiry'] <=> (string)$expiry) < 0) $best = $one;
        }
        return $best;
    }

    /** What to tell the person at the certificate's box; empty when there is nothing to check. */
    public static function isoNote(array $iso): string
    {
        $on = fn(?string $d): string => $d ? date('M j, Y', strtotime($d)) : '';
        return match ($iso['state'] ?? 'none') {
            'expired' => t('fair-analysis.iso_expired', $on($iso['expiry'])),
            'undated' => t('fair-analysis.iso_undated'),
            'future' => t('fair-analysis.iso_future', $on($iso['starts'])),
            'scope' => t('fair-analysis.iso_scope'),
            'valid' => $iso['scope_known'] ? '' : t('fair-analysis.iso_scope_unknown'),
            default => '',
        };
    }

    /** Values for the form's fields, from the answers first and then from a valid certificate. */
    public function fields(): array
    {
        $out = [];
        foreach ($this->assessments as $a) {
            $out += self::map((string)$a['template_slug'], $this->answers[(int)$a['id']]);
        }
        $iso = $this->isoCertificate();
        if ($iso['state'] === 'valid') {
            $out += array_fill_keys(self::ISO_FIELDS, 'Valid ISO 27001:2022 Certificate (Expires: ' . date('M j, Y', strtotime($iso['expiry'])) . ')');
        }
        return $out;
    }

    /** True when a completed questionnaire says the vendor stores or processes our data. */
    public function storesOurData(): bool
    {
        foreach ($this->answers as $rows) {
            foreach ($rows as $r) {
                if (stripos($r['question_text'], 'store or process any of our data') !== false && $r['response_value'] === 'Yes') return true;
            }
        }
        return false;
    }

    /** All answers as text, newest assessment first. */
    public function summary(): string
    {
        $text = '';
        foreach ($this->assessments as $a) {
            $sections = [];
            foreach ($this->answers[(int)$a['id']] as $r) $sections[$r['section_name']][] = $r['question_text'] . ': ' . $r['response_value'];
            if (!$sections) continue;
            $one = 'From ' . $a['template_name'] . ' Assessment (Completed: ' . date('M j, Y', strtotime((string)$a['completed_at'])) . "):\n\n";
            foreach ($sections as $name => $lines) $one .= "[$name]\n" . implode("\n", $lines) . "\n\n";
            $text .= $one;
        }
        return strlen($text) <= self::SUMMARY_LIMIT ? $text : mb_strcut($text, 0, self::SUMMARY_LIMIT, 'UTF-8') . "\n[shortened]\n\n";
    }

    /** Which records the values came from, for the saved version of an analysis. */
    public function sources(): array
    {
        return ['iso_27001' => $this->isoCertificate(), 'assessments' => array_values(array_map(fn($a) => [
            'id' => (int)$a['id'], 'template' => $a['template_slug'], 'completed_at' => $a['completed_at'],
            'certificate' => (bool)$a['certificate_uploaded'], 'certificate_expiry' => $a['certificate_expiry'],
        ], $this->assessments))];
    }

    /** One questionnaire's answers as form fields. */
    private static function map(string $slug, array $rows): array
    {
        $m = [];
        $first = function (string $field, string $value) use (&$m) { if (!isset($m[$field])) $m[$field] = $value; };
        $add = function (string $field, string $value) use (&$m) { $m[$field] = isset($m[$field]) ? $m[$field] . '; ' . $value : $value; };
        foreach ($rows as $row) {
            $q = strtolower($row['question_text']);
            $v = (string)$row['response_value'];
            $has = fn(string $t): bool => str_contains($q, $t);
            if ($slug === 'tier-2-vendor') {
                if ($has('security awareness training')) $first('security_awareness_training', $v === 'Yes'
                    ? 'Yes - Employees are required to complete security awareness training.' : 'No - Security awareness training not required.');
                if ($has('use a firewall')) $first('network_security', $v === 'Yes' ? 'Firewalls are used.' : 'No firewall in use.');
                if ($has('applying security patches')) $first('patch_management', match ($v) {
                    'Yes, automated' => 'Yes, automated - Vendor has automated patch management process.',
                    'Yes, manual' => 'Yes, manual - Vendor has manual patch management process.',
                    default => 'No - No formal patch management process.'});
                if ($has('information security policy')) $first('security_governance', match ($v) {
                    'Yes' => 'Yes - Vendor has a documented information security policy.',
                    'In Development' => 'In Development - Information security policy is being developed.',
                    default => 'No - No documented information security policy.'});
                if ($has('antivirus') || $has('anti-malware')) $first('vulnerability_management', $v === 'Yes'
                    ? 'Antivirus/anti-malware software is in use.' : 'No antivirus/anti-malware software.');
                if ($has('encrypt data at rest and in transit')) $first('data_encryption', $v);
                if ($has('where will the data be stored') && $v !== 'Not Applicable') $first('medium_of_data', $v);
                if ($has('data retention and disposal')) $first('compliance', "Data Retention Policy: $v");
                if ($has('description of services')) $first('scope_of_work', $v);
            } elseif ($slug === 'iso-27001-2022') {
                if ($has('documented information security policy')) $first('security_governance', "Information Security Policy: $v");
                if ($has('security awareness training program')) $first('security_awareness_training', $v);
                if ($has('data encrypted at rest')) $add('data_encryption', "At Rest: $v");
                if ($has('data encrypted in transit')) $add('data_encryption', "In Transit: $v");
                if ($has('encryption standards')) $add('data_encryption', "Standards: $v");
                if ($has('principle of least privilege')) $add('access_controls', "Least Privilege: $v");
                if ($has('multi-factor authentication')) $add('access_controls', "MFA: $v");
                if ($has('password policy')) $add('access_controls', "Password Policy: $v");
                if ($has('incident response plan')) $add('incident_response_plan', "Incident Response Plan: $v");
                if ($has('notify affected parties')) $add('incident_response_plan', "Breach Notification: $v");
                if ($has('vulnerability assessment')) $add('vulnerability_management', "Vulnerability Assessments: $v");
                if ($has('penetration testing')) $add('vulnerability_management', "Penetration Testing: $v");
                if ($has('business continuity plan')) $add('continuous_monitoring', "Business Continuity Plan: $v");
                if ($has('disaster recovery plan')) $add('continuous_monitoring', "Disaster Recovery Plan: $v");
                if ($has('compliance frameworks')) $first('compliance', "Frameworks: $v");
                if ($has('certifications do they hold')) $first('certifications', "Data Center Certifications: $v");
                if ($has('change management')) $first('supply_chain_risk_mgmt', "Change Management: $v");
            }
        }
        return $m;
    }
}
