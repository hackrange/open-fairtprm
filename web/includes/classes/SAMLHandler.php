<?php
require_once __DIR__ . '/SAMLHandler/Login.php';
require_once __DIR__ . '/SAMLHandler/Validate.php';
require_once __DIR__ . '/SAMLHandler/Attributes.php';
require_once __DIR__ . '/SAMLHandler/Logout.php';
require_once __DIR__ . '/SAMLHandler/Xml.php';

/**
 * SAML 2.0 Service Provider Handler
 *
 * Lightweight SAML SP implementation using PHP's built-in DOMDocument + OpenSSL.
 * Handles AuthnRequest generation, Response validation, metadata generation,
 * and Single Logout. The IdP does the heavy cryptographic lifting; this SP
 * consumes and validates SAML responses.
 */

class SAMLHandler {
    use SAMLHandlerLogin,
        SAMLHandlerValidate,
        SAMLHandlerAttributes,
        SAMLHandlerLogout,
        SAMLHandlerXml;

    private $db;
    private $config;
    private $enabled;

    // IdP settings
    private $idpEntityId;
    private $idpSsoUrl;
    private $idpSloUrl;
    private $idpCertificate;

    // SP settings
    private $spEntityId;
    private $spAcsUrl;
    private $spSloUrl;

    // Attribute mapping
    private $attributeMapping;
    private $groupAttribute;

    // Clock skew tolerance in seconds
    private const CLOCK_SKEW = 120;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->loadConfig();
    }

    // --- Private helpers ---

}
