<?php
// APIService: The OpenAPI document shell and its security schemes. A trait of APIService: methods only; its constants
// and properties stay on the class.

trait APIServiceSwagger
{
    /**
     * Generate OpenAPI 3.1 / Swagger specification.
     */
    public function getSwaggerSpec(string $baseUrl): array {
        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'TPRM & GRC Unified API',
                'description' => 'RESTful API for Third-Party Risk Management and Governance, Risk & Compliance.',
                'version' => '2.6.2',
                'contact' => ['name' => 'API Support'],
            ],
            'servers' => [['url' => rtrim($baseUrl, '/') . '/api/v2']],
            'security' => [['bearerAuth' => []]],
            'components' => [
                'schemas' => [
                    'ContractWrite' => ['type' => 'object', 'additionalProperties' => false, 'properties' => [
                        'title' => ['type' => 'string', 'maxLength' => 200],
                        'contract_type' => ['type' => 'string', 'enum' => ['msa', 'psa', 'sow', 'order_form', 'dpa', 'nda', 'baa', 'amendment', 'renewal', 'side_letter', 'license', 'other']],
                        'vendor_id' => ['type' => 'integer', 'nullable' => true],
                        'counterparty_name' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Needed when there is no vendor_id'],
                        'contract_value' => ['type' => 'number', 'nullable' => true],
                        'currency' => ['type' => 'string', 'pattern' => '^[A-Z]{3}$'],
                        'effective_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                        'expiration_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                        'description' => ['type' => 'string', 'maxLength' => 5000],
                        'external_ref' => ['type' => 'string', 'maxLength' => 100, 'nullable' => true, 'description' => 'The ERP or procurement reference; unique'],
                        'renewal_type' => ['type' => 'string', 'enum' => ['fixed', 'auto', 'evergreen']],
                        'renewal_term_months' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 120, 'nullable' => true],
                        'notice_period_days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 730, 'nullable' => true, 'description' => 'The notice deadline is worked out from it'],
                        'parent_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'The agreement this one sits under (no loops)'],
                    ]],
                ],
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'API Token',
                        'description' => 'API token prefixed with tprm_. Must be accompanied by whitelisted source IP.',
                    ],
                ],
            ],
            'paths' => $this->getSwaggerPaths(),
        ];
    }
}
