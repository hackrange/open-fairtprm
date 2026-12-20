<?php
// includes/admin/api-tokens.php: POST handlers (CSRF checked): create, edit, revoke, reactivate and delete tokens, and
// add or remove allowed IPs. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_api-tokens.invalid_request');
    } else {
        $action = $_POST['api_action'] ?? '';

        if ($action === 'create_token') {
            try {
                $name = trim($_POST['token_name'] ?? '');
                $description = trim($_POST['token_description'] ?? '');
                $scope = in_array($_POST['token_scope'] ?? '', ['read', 'read_write']) ? $_POST['token_scope'] : 'read';
                $moduleAccess = apiTokenModules($_POST['module_access'] ?? null);
                $userId = (int)($_POST['token_user_id'] ?? $user['id']);
                $rateLimit = max(1, min(1000, (int)($_POST['rate_limit'] ?? 60)));
                $expiresAt = apiTokenExpiry($_POST['expires_at'] ?? null);
                $ips = array_filter(array_map('trim', explode("\n", $_POST['allowed_ips'] ?? '')));
                $userErr = apiTokenUserError($db, $acl, $session, $userId, (int)$user['id']);

                if (empty($name)) {
                    $error = t('admin_api-tokens.token_name_required');
                } elseif ($expiresAt === false) {
                    $error = t('admin_api-tokens.err_expiry');
                } elseif ($userErr !== null) {
                    $error = t($userErr);
                } elseif (empty($ips)) {
                    $error = t('admin_api-tokens.ip_required');
                } else {
                    // Validate all IPs are single addresses (no CIDR)
                    $invalidIps = [];
                    foreach ($ips as $ip) {
                        if (strpos($ip, '/') !== false || !filter_var($ip, FILTER_VALIDATE_IP)) {
                            $invalidIps[] = $ip;
                        }
                    }
                    if (!empty($invalidIps)) {
                        $error = t('admin_api-tokens.invalid_ips_prefix') . htmlspecialchars(implode(', ', $invalidIps));
                    } else {
                        $result = $apiService->createToken([
                            'name' => $name,
                            'description' => $description,
                            'scope' => $scope,
                            'module_access' => $moduleAccess,
                            'user_id' => $userId,
                            'rate_limit_per_minute' => $rateLimit,
                            'expires_at' => $expiresAt,
                            'allowed_ips' => $ips,
                        ], (int)$user['id']);

                        $newTokenRaw = $result['raw_token'];
                        $auth->audit($user['id'], 'api_token_created', 'api_tokens', $result['token_id'], [
                            'name' => $name, 'scope' => $scope, 'ip_count' => count($ips),
                        ]);
                        $success = t('admin_api-tokens.token_created');
                    }
                }
            } catch (Exception $e) {
                error_log('API token creation error: ' . $e->getMessage());
                $error = t('admin_api-tokens.token_create_failed');
            }
        } elseif ($action === 'revoke_token') {
            $tokenId = (int)($_POST['token_id'] ?? 0);
            if ($tokenId > 0) {
                $apiService->revokeToken($tokenId);
                $auth->audit($user['id'], 'api_token_revoked', 'api_tokens', $tokenId, []);
                $success = t('admin_api-tokens.token_revoked');
            }
        } elseif ($action === 'reactivate_token') {
            $tokenId = (int)($_POST['token_id'] ?? 0);
            if ($tokenId > 0) {
                $apiService->reactivateToken($tokenId);
                $auth->audit($user['id'], 'api_token_reactivated', 'api_tokens', $tokenId, []);
                $success = t('admin_api-tokens.token_reactivated');
            }
        } elseif ($action === 'delete_token') {
            $tokenId = (int)($_POST['token_id'] ?? 0);
            if ($tokenId > 0) {
                $apiService->deleteToken($tokenId);
                $auth->audit($user['id'], 'api_token_deleted', 'api_tokens', $tokenId, []);
                $success = t('admin_api-tokens.token_deleted');
            }
        } elseif ($action === 'edit_token') {
            $tokenId = (int)($_POST['token_id'] ?? 0);
            if ($tokenId > 0) {
                $name = trim($_POST['token_name'] ?? '');
                $editExpiry = apiTokenExpiry($_POST['expires_at'] ?? null);
                $editUser = (int)($_POST['token_user_id'] ?? $user['id']);
                $editCur = $db->fetchOne('SELECT user_id FROM api_tokens WHERE id = :id', [':id' => $tokenId]);
                $userErr = $editCur && (int)$editCur['user_id'] === $editUser ? null : apiTokenUserError($db, $acl, $session, $editUser, (int)$user['id']);
                if (empty($name)) {
                    $error = t('admin_api-tokens.token_name_required');
                } elseif ($editExpiry === false) {
                    $error = t('admin_api-tokens.err_expiry');
                } elseif ($userErr !== null) {
                    $error = t($userErr);
                } else {
                    $apiService->updateToken($tokenId, [
                        'name' => $name,
                        'description' => trim($_POST['token_description'] ?? ''),
                        'scope' => in_array($_POST['token_scope'] ?? '', ['read', 'read_write']) ? $_POST['token_scope'] : 'read',
                        'module_access' => json_encode(apiTokenModules($_POST['module_access'] ?? null)),
                        'user_id' => $editUser,
                        'rate_limit_per_minute' => max(1, min(1000, (int)($_POST['rate_limit'] ?? 60))),
                        'expires_at' => $editExpiry,
                    ]);
                    $auth->audit($user['id'], 'api_token_updated', 'api_tokens', $tokenId, ['name' => $name]);
                    $success = t('admin_api-tokens.token_updated');
                }
            }
        } elseif ($action === 'add_ip') {
            $tokenId = (int)($_POST['token_id'] ?? 0);
            $ip = trim($_POST['ip_address'] ?? '');
            $label = trim($_POST['ip_label'] ?? '');

            if (strpos($ip, '/') !== false) {
                $error = t('admin_api-tokens.cidr_not_allowed');
            } elseif (!filter_var($ip, FILTER_VALIDATE_IP)) {
                $error = t('admin_api-tokens.invalid_ip');
            } else {
                if ($apiService->addTokenIp($tokenId, $ip, $label)) {
                    $auth->audit($user['id'], 'api_token_ip_added', 'api_token_ips', $tokenId, ['ip' => $ip]);
                    $success = t('admin_api-tokens.ip_added');
                } else {
                    $error = t('admin_api-tokens.ip_already_whitelisted');
                }
            }
        } elseif ($action === 'remove_ip') {
            $ipId = (int)($_POST['ip_id'] ?? 0);
            if ($ipId > 0) {
                $db->delete('api_token_ips', 'id = :id', [':id' => $ipId]);
                $success = t('admin_api-tokens.ip_removed');
            }
        }
    }
}

