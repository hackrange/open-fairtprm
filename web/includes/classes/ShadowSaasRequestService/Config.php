<?php
// ShadowSaasRequestService: Request method, expiry, attestation text, recipients and the choice templates. A trait of
// ShadowSaasRequestService: methods only; its constants and properties stay on the class.

trait ShadowSaasRequestServiceConfig
{

    // ---------------------------------------------------------------------
    // Configuration
    // ---------------------------------------------------------------------

    /** The method the admin picked (grip | fairtprm), whatever Grip's state. */
    public static function configuredMethod(): string
    {
        return getAppConfig('shadow_saas_request_method', self::METHOD_GRIP) === self::METHOD_FAIRTPRM
            ? self::METHOD_FAIRTPRM : self::METHOD_GRIP;
    }

    /**
     * The method actually in force. Grip's justification needs Grip, so with
     * Grip off FairTPRM is the only way to send a request.
     */
    public static function method(): string
    {
        if (self::configuredMethod() === self::METHOD_FAIRTPRM) return self::METHOD_FAIRTPRM;
        return getAppConfig('grip_enabled', '0') === '1' ? self::METHOD_GRIP : self::METHOD_FAIRTPRM;
    }

    public static function usesFairTprm(): bool
    {
        return self::method() === self::METHOD_FAIRTPRM;
    }

    public static function expiryDays(): int
    {
        $d = (int)getAppConfig('shadow_saas_request_expiry_days', '14');
        return ($d >= 1 && $d <= 365) ? $d : 14;
    }

    public static function defaultAttestationText(): string
    {
        return 'I attest that the information I have provided is true, accurate and complete. I understand that misrepresenting how I use this application may lead to disciplinary action.';
    }

    public static function attestationText(): string
    {
        $t = trim((string)getAppConfig('shadow_saas_request_attestation', ''));
        return $t !== '' ? $t : self::defaultAttestationText();
    }

    /** Reviewers notified when a request form is submitted. */
    public static function recipients(): array
    {
        return self::parseEmails((string)getAppConfig('shadow_saas_request_recipients', ''))['valid'];
    }

    /**
     * Split a comma / semicolon / whitespace / newline separated list.
     * Returns ['valid' => unique lowercased addresses, 'invalid' => the rest].
     */
    public static function parseEmails(string $raw): array
    {
        $valid = []; $invalid = [];
        foreach (preg_split('/[\s,;]+/', $raw) as $a) {
            $a = trim($a);
            if ($a === '') continue;
            if (filter_var($a, FILTER_VALIDATE_EMAIL) && strlen($a) <= 255) {
                $valid[strtolower($a)] = true;
            } else {
                $invalid[] = $a;
            }
        }
        return ['valid' => array_keys($valid), 'invalid' => $invalid];
    }

    /** Active templates a choice can open, keyed by id. */
    public function choiceTemplates(): array
    {
        $out = [];
        $cats = array_keys(self::CHOICE_KINDS);
        $in = implode(',', array_fill(0, count($cats), '?'));
        foreach ($this->db->fetchAll("SELECT id, name, slug, category FROM assessment_templates WHERE is_active = 1 AND category IN ({$in}) ORDER BY category DESC, name", $cats) as $t) {
            $out[(int)$t['id']] = $t;
        }
        return $out;
    }

    /** The factory choices: Personal Use + Business Use, when their templates exist. */
    public function defaultChoices(): array
    {
        $choices = [];
        foreach ([[self::DEFAULT_PERSONAL_SLUG, 'Personal Use', 'I use it on my own, for my individual work.'],
                  [self::DEFAULT_BUSINESS_SLUG, 'Business Use', 'My team or the business relies on it.']] as [$slug, $label, $desc]) {
            $t = $this->db->fetchOne("SELECT id FROM assessment_templates WHERE slug = :s AND is_active = 1", [':s' => $slug]);
            if ($t) $choices[] = ['label' => $label, 'description' => $desc, 'template_id' => (int)$t['id']];
        }
        return $choices;
    }

    /**
     * The configured choices, each with its template and flow (personal /
     * business). Choices whose template is gone, inactive or of another
     * category are dropped, so a request can never open a form it shouldn't.
     */
    public function choices(): array
    {
        $raw = json_decode((string)getAppConfig('shadow_saas_request_choices', ''), true);
        if (!is_array($raw) || !$raw) $raw = $this->defaultChoices();
        $templates = $this->choiceTemplates();
        $out = [];
        foreach (array_slice(array_values($raw), 0, self::MAX_CHOICES) as $c) {
            if (!is_array($c)) continue;
            $tid = (int)($c['template_id'] ?? 0);
            $label = trim((string)($c['label'] ?? ''));
            if ($label === '' || !isset($templates[$tid])) continue;
            $out[] = [
                'label'         => mb_substr($label, 0, 60),
                'description'   => mb_substr(trim((string)($c['description'] ?? '')), 0, 200),
                'template_id'   => $tid,
                'template_name' => (string)$templates[$tid]['name'],
                'kind'          => self::CHOICE_KINDS[$templates[$tid]['category']],
            ];
        }
        return $out;
    }

    /**
     * Validate the choice rows posted from Admin > Email (label, description,
     * template_id arrays). Returns [choices, errors]. Empty rows are skipped.
     */
    public function validateChoices(array $labels, array $descriptions, array $templateIds): array
    {
        $templates = $this->choiceTemplates();
        $choices = []; $errors = [];
        foreach (array_keys($labels) as $i) {
            $label = trim((string)($labels[$i] ?? ''));
            $tid = (int)($templateIds[$i] ?? 0);
            $desc = trim((string)($descriptions[$i] ?? ''));
            if ($label === '' && $tid === 0) continue;
            if ($label === '' || mb_strlen($label) > 60) { $errors[] = 'label'; continue; }
            if (!isset($templates[$tid])) { $errors[] = 'template'; continue; }
            $choices[] = ['label' => $label, 'description' => mb_substr($desc, 0, 200), 'template_id' => $tid];
        }
        if (count($choices) > self::MAX_CHOICES) $errors[] = 'too_many';
        if (!$choices) $errors[] = 'none';
        return [$choices, array_values(array_unique($errors))];
    }
}
