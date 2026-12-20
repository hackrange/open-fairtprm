<?php
// SAMLHandler: XML parsing, canonicalization, algorithm mapping and certificate loading. A trait of SAMLHandler:
// methods only; its constants and properties stay on the class.

trait SAMLHandlerXml
{
    /**
     * Parse XML with security protections against XXE.
     */
    private function parseXml($xmlString) {
        // Reject DTDs outright. SAML never legitimately needs a DOCTYPE, and
        // allowing one enables XXE / billion-laughs entity-expansion DoS.
        if (preg_match('/<!DOCTYPE/i', $xmlString)) {
            throw new Exception('DOCTYPE declarations are not allowed in SAML XML');
        }

        $doc = new DOMDocument();

        // XXE protection: block external entity loading unconditionally (not
        // version-gated), and parse with no DTD load and no network access.
        $previousValue = libxml_use_internal_errors(true);
        if (function_exists('libxml_set_external_entity_loader')) {
            libxml_set_external_entity_loader(function () { return null; });
        }
        $loadFlags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING;

        if (!$doc->loadXML($xmlString, $loadFlags)) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            libxml_use_internal_errors($previousValue);
            $errorMsg = !empty($errors) ? $errors[0]->message : 'Unknown XML parse error';
            throw new Exception('Failed to parse SAML XML: ' . trim($errorMsg));
        }

        libxml_use_internal_errors($previousValue);

        return $doc;
    }

    /**
     * Canonicalize an XML node.
     */
    private function canonicalize(DOMNode $node, $method, ?array $inclusivePrefixes = null) {
        $exclusive = (strpos($method, 'exc-c14n') !== false || strpos($method, 'exc_c14n') !== false);
        $withComments = (strpos($method, 'WithComments') !== false || strpos($method, '#withComments') !== false);

        // C14N signature: C14N(bool $exclusive, bool $withComments, ?array $xpath, ?array $nsPrefixes)
        // The nsPrefixes param is the InclusiveNamespaces PrefixList for exc-c14n
        if ($exclusive && $inclusivePrefixes !== null) {
            return $node->C14N($exclusive, $withComments, null, $inclusivePrefixes);
        }
        return $node->C14N($exclusive, $withComments);
    }

    /**
     * Map XML signature algorithm URI to OpenSSL constant.
     */
    private function mapSignatureAlgorithm($uri) {
        $map = [
            'http://www.w3.org/2000/09/xmldsig#rsa-sha1'       => OPENSSL_ALGO_SHA1,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256' => OPENSSL_ALGO_SHA256,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha384' => OPENSSL_ALGO_SHA384,
            'http://www.w3.org/2001/04/xmldsig-more#rsa-sha512' => OPENSSL_ALGO_SHA512,
        ];

        return $map[$uri] ?? OPENSSL_ALGO_SHA256;
    }

    /**
     * Map XML digest algorithm URI to PHP hash algorithm name.
     */
    private function mapDigestAlgorithm($uri) {
        $map = [
            'http://www.w3.org/2000/09/xmldsig#sha1'       => 'sha1',
            'http://www.w3.org/2001/04/xmlenc#sha256'       => 'sha256',
            'http://www.w3.org/2001/04/xmldsig-more#sha384' => 'sha384',
            'http://www.w3.org/2001/04/xmlenc#sha512'       => 'sha512',
        ];

        return $map[$uri] ?? 'sha256';
    }

    /**
     * Load and format the IdP certificate for OpenSSL.
     */
    private function loadCertificate() {
        $cert = trim($this->idpCertificate);

        // If already has PEM headers, use as-is
        if (strpos($cert, '-----BEGIN CERTIFICATE-----') !== false) {
            return $cert;
        }

        // Strip any whitespace and wrap in PEM format
        $cert = preg_replace('/\s+/', '', $cert);
        $cert = "-----BEGIN CERTIFICATE-----\n" . chunk_split($cert, 64, "\n") . "-----END CERTIFICATE-----\n";

        return $cert;
    }
}
