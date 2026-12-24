<?php
// includes/admin/saml.php: POST handlers (CSRF checked): SAML IdP and SP settings, group mappings, and SCIM token
// generate and revoke. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_saml'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_saml.invalid_request');
    } else {
        // The four addresses must be full web addresses. A wrong one stops the save; nothing is blanked silently.
        $samlUrl = [];
        $samlBadUrl = [];
        foreach (['idp_sso_url', 'idp_slo_url', 'sp_acs_url', 'sp_slo_url'] as $field) {
            $samlUrl[$field] = trim((string)($_POST[$field] ?? ''));
            if ($samlUrl[$field] !== ''
                && (!filter_var($samlUrl[$field], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $samlUrl[$field]))) {
                $samlBadUrl[] = t('admin_saml.' . $field . '_label');
            }
        }
        if ($samlBadUrl) {
            $error = t('admin_saml.err_invalid_url', implode(', ', $samlBadUrl));
            // The page shows what was typed, not the stored values, so nothing has to be entered again.
            $samlTyped = $samlUrl + [
                'is_enabled' => isset($_POST['saml_enabled']) ? 1 : 0,
                'idp_entity_id' => trim((string)($_POST['idp_entity_id'] ?? '')),
                'idp_certificate' => trim((string)($_POST['idp_certificate'] ?? '')),
                'sp_entity_id' => trim((string)($_POST['sp_entity_id'] ?? '')),
                'group_attribute' => trim((string)($_POST['group_attribute'] ?? 'groups')),
                'auto_activate' => isset($_POST['auto_activate']) ? 1 : 0,
            ];
        } else {
            try {
                $db->beginTransaction();

                $samlConfig = [
                    'is_enabled' => isset($_POST['saml_enabled']) ? 1 : 0,
                    'idp_entity_id' => trim($_POST['idp_entity_id'] ?? ''),
                    'idp_sso_url' => $samlUrl['idp_sso_url'],
                    'idp_slo_url' => $samlUrl['idp_slo_url'],
                    'idp_certificate' => $this_idp_cert = (function($raw) {
                        $raw = trim($raw);
                        if (empty($raw)) return '';
                        // Strip PEM headers/footers and any stray dashes, then re-wrap cleanly
                        $base64 = preg_replace('/-----[A-Z ]+-----/', '', $raw);
                        $base64 = preg_replace('/[^A-Za-z0-9+\/=]/', '', $base64);
                        if (empty($base64)) return '';
                        return "-----BEGIN CERTIFICATE-----\n"
                             . chunk_split($base64, 64, "\n")
                             . "-----END CERTIFICATE-----";
                    })($_POST['idp_certificate'] ?? ''),
                    'sp_entity_id' => trim($_POST['sp_entity_id'] ?? ''),
                    'sp_acs_url' => $samlUrl['sp_acs_url'],
                    'sp_slo_url' => $samlUrl['sp_slo_url'],
                    'group_attribute' => trim($_POST['group_attribute'] ?? 'groups'),
                    'auto_activate' => isset($_POST['auto_activate']) ? 1 : 0
                ];

                // Sanitize group_attribute: only allow safe characters
                if (!preg_match('/^[a-zA-Z0-9_:.\-\/]{1,255}$/', $samlConfig['group_attribute'])) {
                    $samlConfig['group_attribute'] = 'groups';
                }

                $existing = $db->fetchOne('SELECT id FROM saml_config LIMIT 1');

                if ($existing) {
                    $db->update('saml_config', $samlConfig, 'id = :id', [':id' => $existing['id']]);
                } else {
                    $db->insert('saml_config', $samlConfig);
                }

                // Persist the local-login toggle to app_config — but only when config.php
                // is NOT overriding it. A disabled checkbox submits no value, so writing it
                // while overridden would clobber the stored DB value with '0' on every save.
                $localLoginSaved = null;
                if (!$localLoginOverridden) {
                    $localLoginSaved = isset($_POST['local_login_enabled']) ? '1' : '0';
                    $existingLL = $db->fetchOne("SELECT id FROM app_config WHERE config_key = 'local_login_enabled'");
                    if ($existingLL) {
                        $db->update('app_config', ['config_value' => $localLoginSaved], 'config_key = :key', [':key' => 'local_login_enabled']);
                    } else {
                        $db->insert('app_config', ['config_key' => 'local_login_enabled', 'config_value' => $localLoginSaved]);
                    }
                }

                $db->commit();
                $auth->audit($user['id'], 'config_update_saml', 'saml_config', null, [
                    'new' => array_merge(
                        ['is_enabled' => $samlConfig['is_enabled'], 'idp_entity_id' => $samlConfig['idp_entity_id'], 'sp_entity_id' => $samlConfig['sp_entity_id']],
                        $localLoginSaved !== null ? ['local_login_enabled' => $localLoginSaved] : []
                    )
                ]);
                $success = t('admin_saml.config_updated');
            } catch (Exception $e) {
                $db->rollback();
                error_log('Error updating SAML config: ' . $e->getMessage());
                $error = t('admin_saml.config_update_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: add_group_mapping
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_group_mapping'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_saml.invalid_request');
    } else {
        $samlGroupName = trim($_POST['saml_group_name'] ?? '');
        $aclGroupId = intval($_POST['acl_group_id'] ?? 0);
        $autoAssign = isset($_POST['auto_assign']) ? 1 : 0;

        if (empty($samlGroupName)) {
            $error = t('admin_saml.group_name_required');
        } elseif ($aclGroupId <= 0) {
            $error = t('admin_saml.select_acl_group');
        } elseif (!Session::getInstance()->get('is_super_admin')
                  && ($__g = $acl->getGroupById($aclGroupId)) && $__g['group_name'] === 'administrator') {
            // SECURITY: a mapping to the administrator group makes every member of
            // that IdP group an administrator at login; only super admins grant that.
            $error = t('admin_saml.err_only_super_admin_mapping');
        } else {
            try {
                // Check for duplicate
                $existing = $db->fetchOne(
                    'SELECT id FROM saml_group_mappings WHERE saml_group_name = :name',
                    [':name' => $samlGroupName]
                );
                if ($existing) {
                    $error = t('admin_saml.mapping_exists_prefix') . e($samlGroupName) . t('admin_saml.mapping_exists_suffix');
                } else {
                    $db->insert('saml_group_mappings', [
                        'saml_group_name' => $samlGroupName,
                        'acl_group_id' => $aclGroupId,
                        'auto_assign' => $autoAssign
                    ]);
                    $auth->audit($user['id'], 'saml_group_mapping_add', 'saml_group_mappings', null, [
                        'new' => ['saml_group_name' => $samlGroupName, 'acl_group_id' => $aclGroupId]
                    ]);
                    $success = t('admin_saml.mapping_added');
                }
            } catch (Exception $e) {
                error_log('Error adding SAML group mapping: ' . $e->getMessage());
                $error = t('admin_saml.mapping_add_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: delete_group_mapping
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_group_mapping'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_saml.invalid_request');
    } else {
        $mappingId = intval($_POST['mapping_id'] ?? 0);
        if ($mappingId > 0) {
            try {
                $mapping = $db->fetchOne(
                    'SELECT sgm.saml_group_name, ag.group_name FROM saml_group_mappings sgm
                       LEFT JOIN acl_groups ag ON ag.id = sgm.acl_group_id WHERE sgm.id = :id',
                    [':id' => $mappingId]
                );
                if ($mapping && ($mapping['group_name'] ?? '') === 'administrator' && !Session::getInstance()->get('is_super_admin')) {
                    // SECURITY: only super admins change who becomes an administrator.
                    throw new RuntimeException('admin_mapping_super_only');
                }
                unset($mapping['group_name']);
                $db->delete('saml_group_mappings', 'id = :id', [':id' => $mappingId]);
                $auth->audit($user['id'], 'saml_group_mapping_delete', 'saml_group_mappings', $mappingId, [
                    'old' => $mapping
                ]);
                $success = t('admin_saml.mapping_deleted');
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'admin_mapping_super_only') {
                    $error = t('admin_saml.err_only_super_admin_mapping');
                } else {
                    error_log('Error deleting SAML group mapping: ' . $e->getMessage());
                    $error = t('admin_saml.mapping_delete_failed');
                }
            } catch (Exception $e) {
                error_log('Error deleting SAML group mapping: ' . $e->getMessage());
                $error = t('admin_saml.mapping_delete_failed');
            }
        }
    }
}

// ============================================================================
// POST Handler: generate_scim_token
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_scim_token'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_saml.invalid_request');
    } else {
        try {
            // Generate a cryptographically secure token
            $plainToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $plainToken);

            // Store the hash in app_config
            $existing = $db->fetchOne("SELECT id FROM app_config WHERE config_key = 'scim_bearer_token_hash'");
            if ($existing) {
                $db->update('app_config', ['config_value' => $tokenHash], "config_key = 'scim_bearer_token_hash'");
            } else {
                $db->insert('app_config', [
                    'config_key' => 'scim_bearer_token_hash',
                    'config_value' => $tokenHash,
                    'is_encrypted' => 0
                ]);
            }

            $auth->audit($user['id'], 'scim_token_generated', 'app_config', null, [
                'new' => ['action' => 'token_generated']
            ]);

            // Store the plain token in session so we can display it once
            $session->set('scim_new_token', $plainToken);
            $success = t('admin_saml.scim_token_generated');
        } catch (Exception $e) {
            error_log('Error generating SCIM token: ' . $e->getMessage());
            $error = t('admin_saml.scim_token_generate_failed');
        }
    }
}

// ============================================================================
// POST Handler: revoke_scim_token
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['revoke_scim_token'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_saml.invalid_request');
    } else {
        try {
            $db->delete('app_config', "config_key = 'scim_bearer_token_hash'");
            $auth->audit($user['id'], 'scim_token_revoked', 'app_config', null, [
                'new' => ['action' => 'token_revoked']
            ]);
            $success = t('admin_saml.scim_token_revoked');
        } catch (Exception $e) {
            error_log('Error revoking SCIM token: ' . $e->getMessage());
            $error = t('admin_saml.scim_token_revoke_failed');
        }
    }
}
