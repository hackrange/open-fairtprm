<?php
// SAMLHandler: SP metadata and single logout requests and responses. A trait of SAMLHandler: methods only; its
// constants and properties stay on the class.

trait SAMLHandlerLogout
{
    /**
     * Generate SP Metadata XML.
     */
    public function generateMetadataXml() {
        $entityId = htmlspecialchars($this->spEntityId, ENT_XML1, 'UTF-8');
        $acsUrl = htmlspecialchars($this->spAcsUrl, ENT_XML1, 'UTF-8');
        $sloUrl = htmlspecialchars($this->spSloUrl ?: '', ENT_XML1, 'UTF-8');

        $sloDescriptor = '';
        if (!empty($this->spSloUrl)) {
            $sloDescriptor = <<<XML

            <md:SingleLogoutService
                Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect"
                Location="{$sloUrl}"/>
XML;
        }

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<md:EntityDescriptor xmlns:md="urn:oasis:names:tc:SAML:2.0:metadata"
    entityID="{$entityId}">
    <md:SPSSODescriptor
        AuthnRequestsSigned="false"
        WantAssertionsSigned="true"
        protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">
        <md:NameIDFormat>urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress</md:NameIDFormat>{$sloDescriptor}
        <md:AssertionConsumerService
            Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST"
            Location="{$acsUrl}"
            index="0"
            isDefault="true"/>
    </md:SPSSODescriptor>
</md:EntityDescriptor>
XML;

        return $xml;
    }

    /**
     * Process a SAML LogoutRequest from the IdP.
     * Returns the NameID from the request.
     */
    public function processLogoutRequest($samlRequest) {
        $decoded = base64_decode($samlRequest, true);
        if ($decoded === false) {
            throw new Exception('Invalid base64 in SAMLRequest');
        }

        // Try to inflate (HTTP-Redirect binding uses DEFLATE)
        $inflated = @gzinflate($decoded);
        $xmlStr = $inflated !== false ? $inflated : $decoded;

        $doc = $this->parseXml($xmlStr);

        $logoutRequests = $doc->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:protocol', 'LogoutRequest');
        if ($logoutRequests->length === 0) {
            throw new Exception('No LogoutRequest found');
        }

        $nameIdNodes = $doc->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:assertion', 'NameID');
        $nameId = $nameIdNodes->length > 0 ? trim($nameIdNodes->item(0)->textContent) : '';

        return ['nameId' => $nameId];
    }

    /**
     * Build a SAML LogoutResponse to send back to the IdP.
     */
    public function buildLogoutResponse($inResponseTo = '') {
        $id = '_' . bin2hex(random_bytes(16));
        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');
        $destination = htmlspecialchars($this->idpSloUrl, ENT_XML1, 'UTF-8');
        $issuer = htmlspecialchars($this->spEntityId, ENT_XML1, 'UTF-8');
        $inResponseToAttr = !empty($inResponseTo) ? ' InResponseTo="' . htmlspecialchars($inResponseTo, ENT_XML1, 'UTF-8') . '"' : '';

        $xml = <<<XML
<samlp:LogoutResponse xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol"
    xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion"
    ID="{$id}"
    Version="2.0"
    IssueInstant="{$issueInstant}"
    Destination="{$destination}"{$inResponseToAttr}>
    <saml:Issuer>{$issuer}</saml:Issuer>
    <samlp:Status>
        <samlp:StatusCode Value="urn:oasis:names:tc:SAML:2.0:status:Success"/>
    </samlp:Status>
</samlp:LogoutResponse>
XML;

        return $xml;
    }

    /**
     * Get the SLO redirect URL with an encoded LogoutResponse.
     */
    public function getLogoutResponseUrl($inResponseTo = '') {
        if (empty($this->idpSloUrl)) {
            return null;
        }

        $response = $this->buildLogoutResponse($inResponseTo);
        $deflated = gzdeflate($response);
        $encoded = base64_encode($deflated);

        $separator = (strpos($this->idpSloUrl, '?') === false) ? '?' : '&';
        return $this->idpSloUrl . $separator . http_build_query(['SAMLResponse' => $encoded]);
    }

    /**
     * Get the SP-initiated logout URL to redirect to IdP SLO.
     */
    public function getLogoutUrl() {
        if (empty($this->idpSloUrl)) {
            return null;
        }

        $id = '_' . bin2hex(random_bytes(16));
        $issueInstant = gmdate('Y-m-d\TH:i:s\Z');

        $session = Session::getInstance();
        $nameId = $session->get('saml_name_id', '');
        $sessionIndex = $session->get('saml_session_index', '');

        $sessionIndexXml = '';
        if (!empty($sessionIndex)) {
            $sessionIndexXml = '<samlp:SessionIndex>' . htmlspecialchars($sessionIndex, ENT_XML1, 'UTF-8') . '</samlp:SessionIndex>';
        }

        $xml = <<<XML
<samlp:LogoutRequest xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol"
    xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion"
    ID="{$id}"
    Version="2.0"
    IssueInstant="{$issueInstant}"
    Destination="{$this->idpSloUrl}">
    <saml:Issuer>{$this->spEntityId}</saml:Issuer>
    <saml:NameID Format="urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress">{$nameId}</saml:NameID>
    {$sessionIndexXml}
</samlp:LogoutRequest>
XML;

        $deflated = gzdeflate($xml);
        $encoded = base64_encode($deflated);

        $separator = (strpos($this->idpSloUrl, '?') === false) ? '?' : '&';
        return $this->idpSloUrl . $separator . http_build_query(['SAMLRequest' => $encoded]);
    }
}
