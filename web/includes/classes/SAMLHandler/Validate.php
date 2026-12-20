<?php
// SAMLHandler: Response validation: settings, status, signature, digest, ids and conditions. A trait of SAMLHandler:
// methods only; its constants and properties stay on the class.

trait SAMLHandlerValidate
{
    /**
     * Build the onelogin/php-saml settings array from the stored saml_config row.
     */
    private function buildOneLoginSettings() {
        $settings = [
            'strict' => true,
            'sp' => [
                'entityId' => $this->spEntityId,
                'assertionConsumerService' => [
                    'url'     => $this->spAcsUrl,
                    'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST',
                ],
                'NameIDFormat' => 'urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress',
            ],
            'idp' => [
                'entityId' => $this->idpEntityId,
                'singleSignOnService' => [
                    'url'     => $this->idpSsoUrl,
                    'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
                ],
                'x509cert' => $this->idpCertificate,
            ],
            'security' => [
                'wantAssertionsSigned'  => true,
                'wantMessagesSigned'    => false,
                'wantNameId'            => true,
                'requestedAuthnContext' => false,
            ],
        ];

        // Pin Destination validation to the externally visible SP origin.
        $acsParts = parse_url($this->spAcsUrl);
        if ($acsParts && !empty($acsParts['scheme']) && !empty($acsParts['host'])) {
            $settings['baseurl'] = $acsParts['scheme'] . '://' . $acsParts['host']
                . (!empty($acsParts['port']) ? ':' . $acsParts['port'] : '');
        }

        if (!empty($this->idpSloUrl)) {
            $settings['idp']['singleLogoutService'] = [
                'url'     => $this->idpSloUrl,
                'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
            ];
        }
        if (!empty($this->spSloUrl)) {
            $settings['sp']['singleLogoutService'] = [
                'url'     => $this->spSloUrl,
                'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect',
            ];
        }

        return $settings;
    }

    /**
     * Normalize onelogin getAttributes() output (always arrays) to the shape the
     * rest of this class expects: single value as scalar, multiple as array.
     */
    private function normalizeAttributes(array $attributes) {
        $out = [];
        foreach ($attributes as $name => $values) {
            if (is_array($values)) {
                $out[$name] = (count($values) === 1) ? $values[0] : $values;
            } else {
                $out[$name] = $values;
            }
        }
        return $out;
    }

    /**
     * Validate the StatusCode in the SAML Response.
     */
    private function validateStatus(DOMDocument $doc) {
        $statusCodes = $doc->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:protocol', 'StatusCode');
        if ($statusCodes->length === 0) {
            throw new Exception('No StatusCode in SAML Response');
        }

        $value = $statusCodes->item(0)->getAttribute('Value');
        if ($value !== 'urn:oasis:names:tc:SAML:2.0:status:Success') {
            // Try to get a status message for better error reporting
            $statusMessages = $doc->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:protocol', 'StatusMessage');
            $msg = $statusMessages->length > 0 ? $statusMessages->item(0)->textContent : $value;
            throw new Exception('SAML authentication failed: ' . $msg);
        }
    }

    /**
     * Validate XML digital signature against the IdP certificate.
     */
    private function validateSignature(DOMDocument $doc) {
        $nsDS = 'http://www.w3.org/2000/09/xmldsig#';

        $signatureNodes = $doc->getElementsByTagNameNS($nsDS, 'Signature');
        if ($signatureNodes->length === 0) {
            throw new Exception('No XML Signature found in SAML Response');
        }

        // Use the first Signature element found
        $signatureNode = $signatureNodes->item(0);

        // Get SignedInfo and canonicalize it
        $signedInfoNodes = $signatureNode->getElementsByTagNameNS($nsDS, 'SignedInfo');
        if ($signedInfoNodes->length === 0) {
            throw new Exception('No SignedInfo element in Signature');
        }
        $signedInfo = $signedInfoNodes->item(0);

        // Determine canonicalization method
        $c14nMethod = 'http://www.w3.org/2001/10/xml-exc-c14n#'; // default exc-c14n
        $c14nNodes = $signedInfo->getElementsByTagNameNS($nsDS, 'CanonicalizationMethod');
        if ($c14nNodes->length > 0) {
            $c14nMethod = $c14nNodes->item(0)->getAttribute('Algorithm');
        }

        $canonicalSignedInfo = $this->canonicalize($signedInfo, $c14nMethod);

        // Get signature value
        $sigValueNodes = $signatureNode->getElementsByTagNameNS($nsDS, 'SignatureValue');
        if ($sigValueNodes->length === 0) {
            throw new Exception('No SignatureValue element in Signature');
        }
        $signatureValue = base64_decode(preg_replace('/\s+/', '', $sigValueNodes->item(0)->textContent));

        // Determine signature algorithm
        $sigMethodNodes = $signedInfo->getElementsByTagNameNS($nsDS, 'SignatureMethod');
        $algorithm = OPENSSL_ALGO_SHA256; // default
        if ($sigMethodNodes->length > 0) {
            $algoUri = $sigMethodNodes->item(0)->getAttribute('Algorithm');
            $algorithm = $this->mapSignatureAlgorithm($algoUri);
        }

        // Load IdP certificate
        $cert = $this->loadCertificate();
        $publicKey = openssl_pkey_get_public($cert);
        if ($publicKey === false) {
            throw new Exception('Failed to load IdP certificate: ' . openssl_error_string());
        }

        // Verify the signature
        $result = openssl_verify($canonicalSignedInfo, $signatureValue, $publicKey, $algorithm);

        if ($result !== 1) {
            throw new Exception('XML Signature verification failed: ' . openssl_error_string());
        }

        // Verify digest of the referenced element
        $this->validateDigest($doc, $signedInfo);
    }

    /**
     * Validate the digest value in the Reference element.
     */
    private function validateDigest(DOMDocument $doc, DOMElement $signedInfo) {
        $nsDS = 'http://www.w3.org/2000/09/xmldsig#';

        $referenceNodes = $signedInfo->getElementsByTagNameNS($nsDS, 'Reference');
        if ($referenceNodes->length === 0) {
            return; // No references to validate
        }

        $reference = $referenceNodes->item(0);
        $uri = $reference->getAttribute('URI');

        // Find the referenced element
        if (empty($uri) || $uri === '') {
            $referencedNode = $doc->documentElement;
        } else {
            $refId = ltrim($uri, '#');
            $referencedNode = $this->findById($doc, $refId);
            if ($referencedNode === null) {
                throw new Exception('Referenced element not found: ' . $uri);
            }
        }

        // Apply transforms
        $transformNodes = $reference->getElementsByTagNameNS($nsDS, 'Transform');
        $c14nMethod = 'http://www.w3.org/2001/10/xml-exc-c14n#';
        $enveloped = false;
        $inclusivePrefixes = null;

        for ($i = 0; $i < $transformNodes->length; $i++) {
            $transform = $transformNodes->item($i);
            $algo = $transform->getAttribute('Algorithm');
            if ($algo === 'http://www.w3.org/2000/09/xmldsig#enveloped-signature') {
                $enveloped = true;
            } elseif (strpos($algo, 'c14n') !== false || strpos($algo, 'C14N') !== false) {
                $c14nMethod = $algo;
                // Check for InclusiveNamespaces PrefixList (used by exc-c14n)
                $incNs = $transform->getElementsByTagNameNS('http://www.w3.org/2001/10/xml-exc-c14n#', 'InclusiveNamespaces');
                if ($incNs->length > 0) {
                    $prefixList = $incNs->item(0)->getAttribute('PrefixList');
                    if ($prefixList !== '') {
                        $inclusivePrefixes = explode(' ', $prefixList);
                    }
                }
            }
        }

        // For enveloped signature, remove the Signature element before canonicalization
        if ($enveloped) {
            // Remove the Signature from the original tree temporarily
            $sigNode = $referencedNode->getElementsByTagNameNS($nsDS, 'Signature')->item(0);
            $sigParent = $sigNode ? $sigNode->parentNode : null;
            $sigNext = $sigNode ? $sigNode->nextSibling : null;
            if ($sigNode && $sigParent) {
                $sigParent->removeChild($sigNode);
            }
            $canonicalData = $this->canonicalize($referencedNode, $c14nMethod, $inclusivePrefixes);
            // Restore the Signature
            if ($sigNode && $sigParent) {
                if ($sigNext) {
                    $sigParent->insertBefore($sigNode, $sigNext);
                } else {
                    $sigParent->appendChild($sigNode);
                }
            }
        } else {
            $canonicalData = $this->canonicalize($referencedNode, $c14nMethod, $inclusivePrefixes);
        }

        // Determine digest algorithm
        $digestMethodNodes = $reference->getElementsByTagNameNS($nsDS, 'DigestMethod');
        $digestAlgo = 'sha256';
        if ($digestMethodNodes->length > 0) {
            $digestAlgo = $this->mapDigestAlgorithm($digestMethodNodes->item(0)->getAttribute('Algorithm'));
        }

        // Get expected digest
        $digestValueNodes = $reference->getElementsByTagNameNS($nsDS, 'DigestValue');
        if ($digestValueNodes->length === 0) {
            throw new Exception('No DigestValue in Reference');
        }
        $expectedDigest = base64_decode(trim($digestValueNodes->item(0)->textContent));

        // Compute actual digest
        $actualDigest = hash($digestAlgo, $canonicalData, true);

        if (!hash_equals($expectedDigest, $actualDigest)) {
            throw new Exception('Digest value mismatch - SAML Response may have been tampered with');
        }
    }

    /**
     * Find an element by its ID attribute (checks both 'ID' and 'Id').
     */
    private function findById(DOMDocument $doc, $id) {
        $xpath = new DOMXPath($doc);
        // Try common ID attribute names
        foreach (['ID', 'Id', 'id'] as $attr) {
            $nodes = $xpath->query("//*[@{$attr}='{$id}']");
            if ($nodes->length > 0) {
                return $nodes->item(0);
            }
        }
        return null;
    }

    /**
     * Validate Conditions element: NotBefore, NotOnOrAfter, Audience.
     */
    private function validateConditions(DOMElement $assertion) {
        $conditions = $assertion->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:assertion', 'Conditions');
        if ($conditions->length === 0) {
            return; // No conditions to validate
        }

        $cond = $conditions->item(0);
        $now = time();

        $notBefore = $cond->getAttribute('NotBefore');
        if (!empty($notBefore)) {
            $nbTime = strtotime($notBefore);
            if ($nbTime !== false && ($now + self::CLOCK_SKEW) < $nbTime) {
                throw new Exception('SAML Assertion not yet valid (NotBefore: ' . $notBefore . ')');
            }
        }

        $notOnOrAfter = $cond->getAttribute('NotOnOrAfter');
        if (!empty($notOnOrAfter)) {
            $noaTime = strtotime($notOnOrAfter);
            if ($noaTime !== false && ($now - self::CLOCK_SKEW) >= $noaTime) {
                throw new Exception('SAML Assertion has expired (NotOnOrAfter: ' . $notOnOrAfter . ')');
            }
        }

        // Validate Audience Restriction
        $audiences = $assertion->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:assertion', 'Audience');
        if ($audiences->length > 0) {
            $matched = false;
            for ($i = 0; $i < $audiences->length; $i++) {
                if (trim($audiences->item($i)->textContent) === $this->spEntityId) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                throw new Exception('Audience restriction mismatch: expected ' . $this->spEntityId);
            }
        }
    }
}
