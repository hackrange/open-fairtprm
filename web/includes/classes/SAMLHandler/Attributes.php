<?php
// SAMLHandler: Reading attributes and mapping them to a user and groups. A trait of SAMLHandler: methods only; its
// constants and properties stay on the class.

trait SAMLHandlerAttributes
{
    /** Profile fields of a user => names identity providers commonly send them under, after the configured mapping. */
    private const PROFILE = [
        'job_title'  => ['title', 'jobTitle', 'urn:oid:2.5.4.12'],
        'department' => ['department', 'urn:oid:2.16.840.1.113730.3.1.2'],
    ];

    /**
     * Extract attribute statements from the assertion.
     */
    private function extractAttributes(DOMElement $assertion) {
        $ns = 'urn:oasis:names:tc:SAML:2.0:assertion';
        $attributes = [];

        $attrStatements = $assertion->getElementsByTagNameNS($ns, 'AttributeStatement');
        if ($attrStatements->length === 0) {
            return $attributes;
        }

        $attrNodes = $attrStatements->item(0)->getElementsByTagNameNS($ns, 'Attribute');
        for ($i = 0; $i < $attrNodes->length; $i++) {
            $attr = $attrNodes->item($i);
            $name = $attr->getAttribute('Name');

            $values = [];
            $valueNodes = $attr->getElementsByTagNameNS($ns, 'AttributeValue');
            for ($j = 0; $j < $valueNodes->length; $j++) {
                $values[] = trim($valueNodes->item($j)->textContent);
            }

            // Store single values as string, multiple as array
            $attributes[$name] = count($values) === 1 ? $values[0] : $values;
        }

        return $attributes;
    }

    /**
     * Map SAML attributes to user fields based on configured attribute_mapping.
     */
    public function mapAttributesToUser($nameId, array $attributes) {
        $user = [
            'email' => $nameId, // default: NameID is email
        ];

        // Default mappings if none configured
        $mapping = $this->attributeMapping;
        if (empty($mapping)) {
            $mapping = [
                'email' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress',
                'full_name' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name',
                'first_name' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname',
                'last_name' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname',
                'username' => 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name',
            ];
        }

        foreach ($mapping as $userField => $samlAttr) {
            $val = is_string($samlAttr) && $samlAttr !== '' ? self::textValue($attributes[$samlAttr] ?? null) : '';
            if ($val !== '') $user[$userField] = $val;
        }

        // If full_name not found via mapping, try common alternative attribute names
        if (empty($user['full_name'])) {
            $nameAttrs = [
                'displayName', 'name', 'cn', 'commonName',
                'urn:oid:2.16.840.1.113730.3.1.241', // displayName (LDAP)
                'urn:oid:2.5.4.3',                    // cn (LDAP)
            ];
            foreach ($nameAttrs as $attr) {
                if (($val = self::textValue($attributes[$attr] ?? null)) !== '') {
                    $user['full_name'] = $val;
                    break;
                }
            }
        }

        // Build full_name from first_name + last_name if still empty
        if (empty($user['full_name'])) {
            $firstName = $user['first_name'] ?? '';
            $lastName  = $user['last_name'] ?? '';

            // Also try common alternative attribute names for first/last
            if (empty($firstName)) {
                $fnAttrs = ['givenName', 'firstName', 'urn:oid:2.5.4.42'];
                foreach ($fnAttrs as $attr) {
                    if (($firstName = self::textValue($attributes[$attr] ?? null)) !== '') break;
                }
            }
            if (empty($lastName)) {
                $lnAttrs = ['sn', 'surname', 'lastName', 'urn:oid:2.5.4.4'];
                foreach ($lnAttrs as $attr) {
                    if (($lastName = self::textValue($attributes[$attr] ?? null)) !== '') break;
                }
            }

            $combined = trim($firstName . ' ' . $lastName);
            if (!empty($combined)) {
                $user['full_name'] = $combined;
            }
        }

        // Ensure email is set
        if (empty($user['email'])) {
            $user['email'] = $nameId;
        }

        foreach (self::PROFILE as $field => $names) {
            if (!empty($user[$field])) continue;
            foreach ($names as $attr) {
                if (($val = self::textValue($attributes[$attr] ?? null)) !== '') { $user[$field] = $val; break; }
            }
        }

        return $user;
    }

    /** The first usable text of an attribute. An empty list, a blank or anything that is not text counts as not sent. */
    private static function textValue($value): string
    {
        foreach (is_array($value) ? $value : [$value] as $v) {
            if (!is_string($v)) continue;
            $v = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', mb_scrub($v, 'UTF-8')));
            if ($v !== '') return $v;
        }
        return '';
    }

    /**
     * Keeps job title and department current from the identity provider. What was not sent stays as it is, and a
     * failure here never stops the sign-in. Neither field gives access to anything.
     */
    public static function saveProfile($db, array $user, array $mapped): void
    {
        $set = [];
        foreach (array_keys(self::PROFILE) as $field) {
            $val = mb_substr((string)($mapped[$field] ?? ''), 0, 100);
            if ($val !== '' && $val !== (string)($user[$field] ?? '')) $set[$field] = $val;
        }
        if (!$set) return;
        try {
            $db->update('users', $set, 'id = :id', [':id' => (int)$user['id']]);
        } catch (Throwable $e) {
            error_log('SAML profile fields not saved: ' . $e->getMessage());
        }
    }

    /**
     * Get SAML group values from attributes.
     */
    public function getGroupsFromAttributes(array $attributes) {
        if (empty($this->groupAttribute)) {
            return [];
        }

        $groups = $attributes[$this->groupAttribute] ?? [];
        if (is_string($groups)) {
            $groups = [$groups];
        }

        return $groups;
    }
}
