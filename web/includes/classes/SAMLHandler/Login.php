<?php
// SAMLHandler: Config, the AuthnRequest and login URL, and processing the IdP response. A trait of SAMLHandler: methods
// only; its constants and properties stay on the class.

trait SAMLHandlerLogin
{
    private function loadConfig() {
        $row = $this->db->fetchOne('SELECT * FROM saml_config LIMIT 1');
        if (!$row) {
            $this->enabled = false;
            return;
        }

        $this->enabled        = (bool)$row['is_enabled'];
        $this->idpEntityId    = $row['idp_entity_id'] ?? '';
        $this->idpSsoUrl      = $row['idp_sso_url'] ?? '';
        $this->idpSloUrl      = $row['idp_slo_url'] ?? '';
        $this->idpCertificate = $row['idp_certificate'] ?? '';
        $this->spEntityId     = $row['sp_entity_id'] ?? '';
        $this->spAcsUrl       = $row['sp_acs_url'] ?? '';
        $this->spSloUrl       = $row['sp_slo_url'] ?? '';
        $this->groupAttribute = $row['group_attribute'] ?? 'groups';

        $this->attributeMapping = [];
        if (!empty($row['attribute_mapping'])) {
            $decoded = json_decode($row['attribute_mapping'], true);
            if (is_array($decoded)) {
                $this->attributeMapping = $decoded;
            }
        }
    }

    public function isEnabled() {
        return $this->enabled
            && !empty($this->idpEntityId)
            && !empty($this->idpSsoUrl)
            && !empty($this->idpCertificate)
            && !empty($this->spEntityId)
            && !empty($this->spAcsUrl);
    }

    /**
     * Build a SAML AuthnRequest XML string and return the request ID.
     */
    public function buildAuthnRequest() {
        $id = '_' . bin2hex(random_bytes(16));
        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');

        $xml = <<<XML
<samlp:AuthnRequest xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol"
    xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion"
    ID="{$id}"
    Version="2.0"
    IssueInstant="{$issueInstant}"
    Destination="{$this->idpSsoUrl}"
    AssertionConsumerServiceURL="{$this->spAcsUrl}"
    ProtocolBinding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST">
    <saml:Issuer>{$this->spEntityId}</saml:Issuer>
    <samlp:NameIDPolicy Format="urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress" AllowCreate="true"/>
</samlp:AuthnRequest>
XML;

        return ['id' => $id, 'xml' => $xml];
    }

    /**
     * Get the full redirect URL for SP-initiated SSO.
     */
    public function getLoginUrl($relayState = '') {
        $request = $this->buildAuthnRequest();

        // Store request ID in session for InResponseTo validation
        $session = Session::getInstance();
        $session->set('saml_request_id', $request['id']);

        // Deflate + base64 encode for HTTP-Redirect binding
        $deflated = gzdeflate($request['xml']);
        $encoded = base64_encode($deflated);

        $params = ['SAMLRequest' => $encoded];
        if (!empty($relayState)) {
            $params['RelayState'] = $relayState;
        }

        $separator = (strpos($this->idpSsoUrl, '?') === false) ? '?' : '&';
        return $this->idpSsoUrl . $separator . http_build_query($params);
    }

    /**
     * Process a SAML Response from the IdP.
     * Returns extracted user attributes on success, throws on failure.
     *
     * @param string $samlResponse Base64-encoded SAMLResponse from POST
     * @return array ['nameId' => string, 'attributes' => array, 'sessionIndex' => string|null, 'inResponseTo' => string]
     * @throws Exception on validation failure
     */
    public function processResponse($samlResponse) {
        $xml = base64_decode($samlResponse, true);
        if ($xml === false) {
            throw new Exception('Invalid base64 in SAMLResponse');
        }

        // Signature, digest, XML Signature Wrapping (XSW), Conditions, Audience,
        // Destination and InResponseTo validation are delegated to the vetted
        // onelogin/php-saml library (backed by robrichards/xmlseclibs). The prior
        // hand-rolled DOM/OpenSSL validator was vulnerable to signature wrapping:
        // it verified the signature over one element but read identity from a
        // different (attacker-controlled) element. The library binds the two.
        if (!class_exists('OneLogin\\Saml2\\Response')) {
            $autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
            if (is_file($autoload)) {
                require_once $autoload;
            }
        }
        if (!class_exists('OneLogin\\Saml2\\Response')) {
            throw new Exception('SAML library (onelogin/php-saml) is not installed');
        }

        $settings = new \OneLogin\Saml2\Settings($this->buildOneLoginSettings(), false);

        // Honour reverse-proxy headers so Destination/ACS-URL checks compare against
        // the externally visible HTTPS URL, not the container-internal http:8080.
        \OneLogin\Saml2\Utils::setProxyVars(true);

        $response = new \OneLogin\Saml2\Response($settings, $samlResponse);

        // Bind the response to our outstanding AuthnRequest (InResponseTo) if present.
        $session = Session::getInstance();
        $expectedId = $session->get('saml_request_id');

        if (!$response->isValid($expectedId ?: null)) {
            $err = $response->getErrorException();
            $msg = $err ? $err->getMessage() : ($response->getError() ?: 'SAML response validation failed');
            throw new Exception('SAML validation failed: ' . $msg);
        }
        $session->remove('saml_request_id');

        $nameId = $response->getNameId();
        if (empty($nameId)) {
            throw new Exception('No NameID found in SAML Assertion');
        }

        // A valid response signs in once. A second copy inside its validity window is a replay.
        if (!$this->claimAssertion($response, (string)$xml)) {
            Auth::recordEvent(null, 'saml_replay_refused', 'saml_used_assertions', null, ['name_id' => (string)$nameId]);
            throw new Exception('SAML validation failed: this sign-in response was already used');
        }

        return [
            'nameId'       => $nameId,
            'attributes'   => $this->normalizeAttributes($response->getAttributes()),
            'sessionIndex' => $response->getSessionIndex(),
            'inResponseTo' => (string)$response->getXMLDocument()->documentElement->getAttribute('InResponseTo'),
        ];
    }

    /**
     * Remember a validated assertion so the same one cannot sign in twice (the session cookie is SameSite=Strict,
     * so the IdP's POST arrives without the session and InResponseTo alone cannot bind it). Returns false for a
     * replay. A missing table (an upgrade whose SQL update is not applied yet) or any other storage error lets
     * the login through and is logged: this check must never lock users out.
     *
     * @param object $response The validated OneLogin response
     * @param string $xml The decoded response, the fallback key when the assertion carries no ID
     */
    private function claimAssertion($response, string $xml): bool
    {
        // The library accepts an assertion for a few minutes past NotOnOrAfter (clock drift): keep the row longer.
        $keepPast = 600;
        try {
            $assertionId = (string)$response->getAssertionId();
            $key = hash('sha256', $assertionId !== '' ? $this->idpEntityId . "\n" . $assertionId : $xml);
            $now = time();
            $notOnOrAfter = (int)$response->getAssertionNotOnOrAfter();
            $expires = max($notOnOrAfter, $now) + $keepPast;

            // All times are written and compared as UTC strings built here, whatever the app or database time zone.
            $this->db->query('DELETE FROM saml_used_assertions WHERE expires_at < :now LIMIT 500', [':now' => gmdate('Y-m-d H:i:s', $now)]);
            $stmt = $this->db->query(
                'INSERT IGNORE INTO saml_used_assertions (assertion_id, expires_at, created_at) VALUES (:id, :expires, :created)',
                [':id' => $key, ':expires' => gmdate('Y-m-d H:i:s', $expires), ':created' => gmdate('Y-m-d H:i:s', $now)]
            );
            // The primary key makes this atomic: no row written means the assertion was already there.
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('SAML used-assertion store unavailable, replay check skipped: ' . $e->getMessage());
            return true;
        }
    }

    /**
     * The one account a SAML sign-in with this email is for: the row, or null when there is none. An email that
     * matches more than one account signs in nobody (RuntimeException): picking one of them would let the owner
     * of the other account in as that person.
     */
    public static function accountForEmail($db, string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') return null;
        $rows = $db->fetchAll('SELECT * FROM users WHERE LOWER(TRIM(email)) = :e AND departed_at IS NULL ORDER BY id LIMIT 2', [':e' => $email]);
        if (count($rows) > 1) throw new RuntimeException('saml.ambiguous_email');
        return $rows[0] ?? null;
    }
}
