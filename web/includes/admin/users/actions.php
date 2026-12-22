<?php
// includes/admin/users.php: POST handlers: create, update, sync groups, activate or deactivate, delete with
// reassignment, and impersonation. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: privilege-tier enforcement. Only super administrators may grant/revoke
    // admin & super-admin status, assign the administrator group, or act on a super-admin
    // account. requireAdmin() (which gates this page) is satisfied by ordinary admins too,
    // so these checks must be made explicitly here.
    $callerIsSuperAdmin = (bool)$session->get('is_super_admin');
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_users.err_invalid_request');
    } elseif (isset($_POST['create_user'])) {
        try {
            $username = trim($_POST['username'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            // SECURITY: only super administrators may create privileged accounts.
            $isAdmin = (isset($_POST['is_admin']) && $callerIsSuperAdmin) ? 1 : 0;
            $isSuperAdmin = (isset($_POST['is_super_admin']) && $callerIsSuperAdmin) ? 1 : 0;

            if (empty($username) || empty($fullName) || empty($email) || empty($password)) {
                $error = t('admin_users.err_all_fields_required');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = t('admin_users.err_invalid_email');
            } elseif (strlen($password) < 8) {
                $error = t('admin_users.err_password_min_length');
            } elseif ($acl->emailInUse($email)) {
                // One account per email: SAML signs a person in to the account that has their email.
                $error = t('admin_users.err_email_exists');
            } else {
                $existing = $db->fetchOne('SELECT id FROM users WHERE username = :username', [':username' => $username]);
                if ($existing) {
                    $error = t('admin_users.err_username_exists');
                } else {
                    $newUserId = $db->insert('users', [
                        'username' => $username,
                        'full_name' => $fullName,
                        'email' => $email,
                        'password_hash' => (new Encryption())->hashPassword($password),
                        'is_admin' => $isAdmin,
                        'is_super_admin' => $isSuperAdmin,
                        'is_active' => 1
                    ]);

                    // Auto-assign ACL groups based on admin flags
                    if ($isSuperAdmin) {
                        $adminGroup = $acl->getGroupByName('administrator');
                        if ($adminGroup) {
                            $acl->assignUserToGroup($newUserId, $adminGroup['id']);
                        }
                    }
                    if ($isAdmin) {
                        $cyberGroup = $acl->getGroupByName('cyber_tprm');
                        if ($cyberGroup) {
                            $acl->assignUserToGroup($newUserId, $cyberGroup['id']);
                        }
                    }

                    $auth->audit($user['id'], 'user_create', 'users', $newUserId, [
                        'new' => ['username' => $username, 'email' => $email, 'full_name' => $fullName, 'is_admin' => $isAdmin, 'is_super_admin' => $isSuperAdmin]
                    ]);
                    $success = t('admin_users.user_created');
                }
            }
        } catch (Exception $e) {
            error_log('Error creating user: ' . $e->getMessage());
            $error = t('admin_users.err_create_failed');
        }
    } elseif (isset($_POST['update_user'])) {
        try {
            $userId = intval($_POST['user_id'] ?? 0);
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
            $isSuperAdmin = isset($_POST['is_super_admin']) ? 1 : 0;
            $newPassword = $_POST['new_password'] ?? '';

            if (empty($fullName) || empty($email)) {
                $error = t('admin_users.err_name_email_required');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = t('admin_users.err_invalid_email');
            } elseif (!empty($newPassword) && strlen($newPassword) < 8) {
                $error = t('admin_users.err_password_min_length');
            } elseif ($acl->emailInUse($email, $userId)) {
                $error = t('admin_users.err_email_exists');
            } elseif (!$callerIsSuperAdmin && ($__t = $db->fetchOne('SELECT is_super_admin FROM users WHERE id = ?', [$userId])) && !empty($__t['is_super_admin'])) {
                // SECURITY: only super administrators may modify a super-admin account.
                $error = t('admin_users.err_only_super_modify');
            } elseif (!$callerIsSuperAdmin && $userId !== (int)$auth->getUserId() && $acl->isAdminAccount($userId)) {
                // SECURITY: only super administrators manage administrator accounts
                // (name, email, password included -- a password reset is a takeover).
                $error = t('admin_users.err_only_super_manage_admins');
            } else {
                $oldUser = $db->fetchOne('SELECT full_name, email, is_admin, is_super_admin FROM users WHERE id = ?', [$userId]);
                // SECURITY: non-super-admins cannot grant or revoke admin / super-admin
                // privileges -- preserve the target's existing flags regardless of POST.
                if (!$callerIsSuperAdmin) {
                    $isAdmin = (int)($oldUser['is_admin'] ?? 0);
                    $isSuperAdmin = (int)($oldUser['is_super_admin'] ?? 0);
                }
                $updateData = [
                    'full_name' => $fullName,
                    'email' => $email,
                    'is_admin' => $isAdmin,
                    'is_super_admin' => $isSuperAdmin
                ];

                if (!empty($newPassword)) {
                    $updateData['password_hash'] = (new Encryption())->hashPassword($newPassword);
                }

                $db->update('users', $updateData, 'id = :id', [':id' => $userId]);
                // An administrator who sets their own password here stays signed in; every other session of the
                // account ends at its next request (AuthSession::revalidateSession).
                if (!empty($newPassword) && (int)$userId === (int)$user['id'] && !$auth->isImpersonating()) {
                    Session::getInstance()->set('cred_stamp', Auth::credStamp($updateData['password_hash']));
                }
                $auditNew = ['full_name' => $fullName, 'email' => $email, 'is_admin' => $isAdmin, 'is_super_admin' => $isSuperAdmin];
                if (!empty($newPassword)) { $auditNew['password_reset'] = true; }
                $auth->audit($user['id'], 'user_update', 'users', $userId, [
                    'old' => $oldUser ?: [],
                    'new' => $auditNew
                ]);

                // Sync ACL groups with the admin flags, but ONLY when a flag actually
                // changed. Re-syncing on every save stripped roles granted another way:
                // editing a group-only admin's email removed the administrator group,
                // and editing any Cyber TPRM member's name removed cyber_tprm.
                $adminGroup = $acl->getGroupByName('administrator');
                $cyberGroup = $acl->getGroupByName('cyber_tprm');
                $wasSuperAdmin = !empty($oldUser['is_super_admin']);
                $wasAdmin = !empty($oldUser['is_admin']);

                if ($adminGroup && (bool)$isSuperAdmin !== $wasSuperAdmin) {
                    if ($isSuperAdmin) {
                        $acl->assignUserToGroup($userId, $adminGroup['id']);
                    } else {
                        $acl->removeUserFromGroup($userId, $adminGroup['id']);
                    }
                }

                if ($cyberGroup && (bool)$isAdmin !== $wasAdmin) {
                    if ($isAdmin) {
                        $acl->assignUserToGroup($userId, $cyberGroup['id']);
                    } else {
                        $acl->removeUserFromGroup($userId, $cyberGroup['id']);
                    }
                }

                $success = t('admin_users.user_updated') . (!empty($newPassword) ? t('admin_users.password_reset_suffix') : '');
            }
        } catch (Exception $e) {
            error_log('Error updating user: ' . $e->getMessage());
            $error = t('admin_users.err_update_failed');
        }
    } elseif (isset($_POST['sync_user_groups'])) {
        // Batch group sync: receives desired group IDs and computes the diff server-side.
        // Single POST avoids CSRF token rotation race condition.
        try {
            $userId = intval($_POST['user_id'] ?? 0);
            $desiredGroupIds = array_map('intval', json_decode($_POST['group_ids'] ?? '[]', true) ?: []);
            // Posture Management (Grip SSPM tenant access): the group and its
            // tenant picker are offered only while Grip is enabled. With Grip off
            // the group is hidden from the modal, so leave an existing membership
            // exactly as it is rather than reading its absence as a removal.
            require_once __DIR__ . '/../../classes/GripService.php';
            $__grip = new GripService();
            $__gripOn = $__grip->isEnabled();
            $__postureGroup = $acl->getGroupByName(GripService::POSTURE_GROUP);
            $__postureGroupId = $__postureGroup ? (int)$__postureGroup['id'] : 0;

            // SECURITY: only super administrators may modify a super-admin's groups.
            $__targetSuper = $db->fetchOne('SELECT is_super_admin FROM users WHERE id = ?', [$userId]);

            // Fetch current group assignments
            $currentRows = $db->fetchAll(
                'SELECT g.id, g.group_name FROM user_acl_groups ug JOIN acl_groups g ON g.id = ug.group_id WHERE ug.user_id = ?',
                [$userId]
            );
            $currentGroupIds = array_column($currentRows, 'id');
            $currentGroupMap = array_column($currentRows, 'group_name', 'id');

            $toAdd = array_diff($desiredGroupIds, $currentGroupIds);
            $toRemove = array_diff($currentGroupIds, $desiredGroupIds);

            // SECURITY: enforce privilege tiering for non-super-admin callers.
            if (!$callerIsSuperAdmin) {
                if ($__targetSuper && !empty($__targetSuper['is_super_admin'])) {
                    // Cannot touch a super-admin's groups at all.
                    $toAdd = [];
                    $toRemove = [];
                    $error = t('admin_users.err_only_super_modify_groups');
                } elseif ($userId !== (int)$auth->getUserId() && $acl->isAdminAccount($userId)) {
                    // Cannot regroup another administrator account at all.
                    $toAdd = [];
                    $toRemove = [];
                    $error = t('admin_users.err_only_super_manage_admins');
                } else {
                    // Cannot grant OR revoke the administrator group (privilege
                    // escalation / demotion), not even on their own account.
                    $adminGroup = $acl->getGroupByName('administrator');
                    if ($adminGroup) {
                        $toAdd = array_diff($toAdd, [$adminGroup['id']]);
                        $toRemove = array_diff($toRemove, [$adminGroup['id']]);
                    }
                }
            }

            if ($__postureGroupId && !$__gripOn) {
                $toAdd = array_diff($toAdd, [$__postureGroupId]);
                $toRemove = array_diff($toRemove, [$__postureGroupId]);
            }

            foreach ($toRemove as $groupId) {
                $acl->removeUserFromGroup($userId, $groupId);
                $auth->audit($user['id'], 'user_group_remove', 'user_acl_groups', $userId, [
                    'old' => ['user_id' => $userId, 'group_id' => $groupId, 'group_name' => $currentGroupMap[$groupId] ?? '']
                ]);
            }

            foreach ($toAdd as $groupId) {
                $acl->assignUserToGroup($userId, $groupId);
                $group = $db->fetchOne('SELECT group_name FROM acl_groups WHERE id = ?', [$groupId]);
                $auth->audit($user['id'], 'user_group_assign', 'user_acl_groups', $userId, [
                    'new' => ['user_id' => $userId, 'group_id' => $groupId, 'group_name' => $group['group_name'] ?? '']
                ]);
            }

            // Tenant grants follow posture.view: set from the picker while any of the
            // user's groups carries it (Posture Management, or a custom group given
            // the permission), cleared when none does. Keys are re-validated against
            // the connected tenants in GripService::setPostureTenantGrants().
            $__tenantChanges = 0;
            if ($__gripOn && $userId > 0) {
                if ($__grip->userHasPostureView($userId)) {
                    $__keys = json_decode($_POST['posture_tenants'] ?? '[]', true);
                    $__res = $__grip->setPostureTenantGrants($userId, is_array($__keys) ? array_map('strval', $__keys) : [], (int)$user['id']);
                    $__tenantChanges = count($__res['added']) + count($__res['removed']);
                    if ($__tenantChanges) {
                        $auth->audit($user['id'], 'posture_tenant_access', 'shadow_saas_posture_tenant_access', $userId, [
                            'new' => ['user_id' => $userId, 'granted' => $__res['added'], 'revoked' => $__res['removed']],
                        ]);
                    }
                } elseif (($__cleared = $__grip->clearPostureTenantGrants($userId)) > 0) {
                    $__tenantChanges = $__cleared;
                    $auth->audit($user['id'], 'posture_tenant_access', 'shadow_saas_posture_tenant_access', $userId, [
                        'old' => ['user_id' => $userId, 'revoked_all' => $__cleared],
                    ]);
                }
            }

            if (empty($error)) {
                $changes = count($toAdd) + count($toRemove) + $__tenantChanges;
                $success = $changes > 0 ? t('admin_users.user_groups_updated') : t('admin_users.no_group_changes');
            }
        } catch (Exception $e) {
            error_log('Error syncing user groups: ' . $e->getMessage());
            $error = t('admin_users.err_update_groups_failed');
        }
    } elseif (isset($_POST['impersonate_user'])) {
        try {
            $targetUserId = intval($_POST['target_user_id'] ?? 0);
            $result = $auth->impersonate($targetUserId);
            if ($result['success']) {
                header('Location: index.php');
                exit;
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            error_log('Error impersonating user: ' . $e->getMessage());
            $error = t('admin_users.err_impersonate_failed');
        }
    } elseif (isset($_POST['stop_impersonation'])) {
        try {
            $result = $auth->stopImpersonation();
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            error_log('Error stopping impersonation: ' . $e->getMessage());
            $error = t('admin_users.err_stop_impersonation_failed');
        }
    } elseif (isset($_POST['toggle_user_active'])) {
        try {
            $toggleUserId = intval($_POST['toggle_user_id'] ?? 0);
            $currentUserId = $auth->getUserId();

            if ($toggleUserId <= 0) {
                $error = t('admin_users.err_invalid_user_id');
            } elseif ($toggleUserId == $currentUserId) {
                $error = t('admin_users.err_cannot_deactivate_self');
            } else {
                $targetUser = $db->fetchOne('SELECT id, username, full_name, is_active, is_super_admin FROM users WHERE id = :id', [':id' => $toggleUserId]);
                if (!$targetUser) {
                    $error = t('admin_users.err_user_not_found');
                } elseif (!$callerIsSuperAdmin && !empty($targetUser['is_super_admin'])) {
                    // SECURITY: only super administrators may activate/deactivate a super-admin.
                    $error = t('admin_users.err_only_super_change');
                } elseif (!$callerIsSuperAdmin && $acl->isAdminAccount($toggleUserId)) {
                    // SECURITY: only super administrators manage administrator accounts.
                    $error = t('admin_users.err_only_super_manage_admins');
                } else {
                    $newActive = $targetUser['is_active'] ? 0 : 1;
                    $db->update('users', ['is_active' => $newActive], 'id = :id', [':id' => $toggleUserId]);
                    $auth->audit($user['id'], $newActive ? 'user_activate' : 'user_deactivate', 'users', $toggleUserId, [
                        'old' => ['is_active' => $targetUser['is_active']],
                        'new' => ['is_active' => $newActive]
                    ]);
                    $success = 'User "' . $targetUser['full_name'] . '" has been ' . ($newActive ? 'activated' : 'deactivated');
                }
            }
        } catch (Exception $e) {
            error_log('Error toggling user active status: ' . $e->getMessage());
            $error = t('admin_users.err_update_status_failed');
        }
    } elseif (isset($_POST['delete_user'])) {
        try {
            $deleteUserId = intval($_POST['delete_user_id'] ?? 0);
            $reassignUserId = intval($_POST['reassign_user_id'] ?? 0);
            $currentUserId = $auth->getUserId();

            if ($deleteUserId <= 0) {
                $error = t('admin_users.err_invalid_user_id');
            } elseif ($deleteUserId == $currentUserId) {
                $error = t('admin_users.err_cannot_delete_self');
            } else {
                // Get user info for confirmation message
                $userToDelete = $db->fetchOne('SELECT username, full_name, is_super_admin FROM users WHERE id = :id', [':id' => $deleteUserId]);

                if (!$userToDelete) {
                    $error = t('admin_users.err_user_not_found');
                } elseif (!$callerIsSuperAdmin && !empty($userToDelete['is_super_admin'])) {
                    // SECURITY: only super administrators may delete a super-admin.
                    $error = t('admin_users.err_only_super_delete');
                } elseif (!$callerIsSuperAdmin && $acl->isAdminAccount($deleteUserId)) {
                    // SECURITY: only super administrators manage administrator accounts.
                    $error = t('admin_users.err_only_super_manage_admins');
                } else {
                    $db->beginTransaction();

                    // Reassign vendors if a reassign user is specified
                    $reassignedVendors = 0;
                    $reassignedStakeholders = 0;

                    if ($reassignUserId > 0 && $reassignUserId != $deleteUserId) {
                        // Reassign vendor ownership (created_by)
                        $stmt = $db->query(
                            'UPDATE vendor_onboarding_requests SET created_by = :new_user WHERE created_by = :old_user',
                            [':new_user' => $reassignUserId, ':old_user' => $deleteUserId]
                        );
                        $reassignedVendors = $stmt->rowCount();

                        // Reassign stakeholder assignments
                        // First, delete any duplicate assignments that would occur
                        $db->query(
                            'DELETE s1 FROM vendor_onboarding_stakeholders s1
                             INNER JOIN vendor_onboarding_stakeholders s2
                             ON s1.request_id = s2.request_id AND s2.user_id = :new_user
                             WHERE s1.user_id = :old_user',
                            [':new_user' => $reassignUserId, ':old_user' => $deleteUserId]
                        );

                        // Then reassign remaining stakeholder entries
                        $stmt = $db->query(
                            'UPDATE vendor_onboarding_stakeholders SET user_id = :new_user WHERE user_id = :old_user',
                            [':new_user' => $reassignUserId, ':old_user' => $deleteUserId]
                        );
                        $reassignedStakeholders = $stmt->rowCount();
                    }

                    // Delete user's group assignments
                    $db->query('DELETE FROM user_acl_groups WHERE user_id = :user_id', [':user_id' => $deleteUserId]);

                    // Delete the user
                    $db->query('DELETE FROM users WHERE id = :id', [':id' => $deleteUserId]);

                    $db->commit();

                    $auth->audit($user['id'], 'user_delete', 'users', $deleteUserId, [
                        'old' => ['username' => $userToDelete['username'], 'full_name' => $userToDelete['full_name'], 'reassigned_to' => $reassignUserId ?: null, 'reassigned_vendors' => $reassignedVendors, 'reassigned_stakeholders' => $reassignedStakeholders]
                    ]);
                    $success = 'User "' . $userToDelete['full_name'] . '" (' . $userToDelete['username'] . ') has been deleted';
                    if ($reassignedVendors > 0 || $reassignedStakeholders > 0) {
                        $success .= '. Reassigned ' . $reassignedVendors . ' vendor(s) and ' . $reassignedStakeholders . ' stakeholder assignment(s).';
                    }
                }
            }
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error deleting user: ' . $e->getMessage());
            $error = t('admin_users.err_delete_failed');
        }
    }
}

