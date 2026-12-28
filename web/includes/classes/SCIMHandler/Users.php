<?php
// SCIMHandler: User operations: read, list, create, replace, patch and deactivate. A trait of SCIMHandler: methods
// only; its constants and properties stay on the class.

trait SCIMHandlerUsers
{
    /** SCIM enterprise extension: identity providers such as Okta send the department here. */
    private const ENTERPRISE = 'urn:ietf:params:scim:schemas:extension:enterprise:2.0:User';

    // ========================================================================
    // User CRUD
    // ========================================================================

    private function getUser($id) {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE id = :id AND departed_at IS NULL',
            [':id' => intval($id)]
        );

        if (!$user) {
            $this->sendError(404, 'User not found', 'noTarget');
            return;
        }

        $this->sendJson(200, $this->formatUser($user));
    }

    private function listUsers() {
        $startIndex = max(1, intval($_GET['startIndex'] ?? 1));
        $count = min(100, max(1, intval($_GET['count'] ?? 100)));
        $filter = $_GET['filter'] ?? '';

        $where = '1=1';
        $params = [];

        // Parse basic SCIM filter (supports userName eq "value" and email eq "value")
        if (!empty($filter)) {
            $parsed = $this->parseFilter($filter);
            if ($parsed) {
                $where = $parsed['where'];
                $params = $parsed['params'];
            }
        }

        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as cnt FROM users WHERE departed_at IS NULL AND ({$where})",
            $params
        );
        $totalResults = intval($total['cnt']);

        $offset = $startIndex - 1;
        $users = $this->db->fetchAll(
            "SELECT * FROM users WHERE departed_at IS NULL AND ({$where}) ORDER BY id ASC LIMIT {$count} OFFSET {$offset}",
            $params
        );

        $resources = [];
        foreach ($users as $user) {
            $resources[] = $this->formatUser($user);
        }

        $this->sendJson(200, [
            'schemas'      => [self::SCHEMA_LIST],
            'totalResults' => $totalResults,
            'startIndex'   => $startIndex,
            'itemsPerPage' => $count,
            'Resources'    => $resources,
        ]);
    }

    private function createUser() {
        $input = $this->getJsonInput();

        $userName = $input['userName'] ?? '';
        if (empty($userName)) {
            $this->sendError(400, 'userName is required', 'invalidValue');
            return;
        }

        // Extract email from emails array or fall back to userName
        $email = $this->extractEmail($input) ?: $userName;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->sendError(400, 'Valid email address is required', 'invalidValue');
            return;
        }

        // Check for existing user by userName or email
        $existing = $this->db->fetchOne(
            'SELECT id FROM users WHERE username = :u OR LOWER(TRIM(email)) = :e',
            [':u' => $userName, ':e' => strtolower(trim($email))]
        );

        if ($existing) {
            $this->sendError(409, 'User already exists', 'uniqueness');
            return;
        }

        // Extract name
        $fullName = $this->extractFullName($input) ?: $userName;

        // Generate a random password (SCIM users authenticate via SSO)
        $encryption = new Encryption();
        $randomPassword = $encryption->hashPassword(bin2hex(random_bytes(32)));

        // Check auto-activate setting from SAML config
        $samlConfig = $this->db->fetchOne('SELECT auto_activate FROM saml_config LIMIT 1');
        $defaultActive = ($samlConfig['auto_activate'] ?? 1) ? 1 : 0;
        $isActive = isset($input['active']) ? ($input['active'] ? 1 : 0) : $defaultActive;

        // Ensure unique username (allow @ for email-based usernames)
        $baseUsername = preg_replace('/[^a-zA-Z0-9._@-]/', '', $userName);
        if (empty($baseUsername)) {
            $baseUsername = $email;
        }
        $finalUsername = $baseUsername;
        $counter = 1;
        while ($this->db->fetchOne('SELECT id FROM users WHERE username = :u', [':u' => $finalUsername])) {
            $finalUsername = $baseUsername . $counter;
            $counter++;
        }

        $this->db->insert('users', [
            'username'      => $finalUsername,
            'email'         => strtolower($email),
            'full_name'     => $fullName,
            'password_hash' => $randomPassword,
            'is_active'     => $isActive,
            'is_admin'      => 0,
            'department'    => self::profileText(self::departmentOf($input)),
            'job_title'     => self::profileText($input['title'] ?? null),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE username = :u',
            [':u' => $finalUsername]
        );

        if (!$user) {
            $this->sendError(500, 'Failed to create user', 'noTarget');
            return;
        }

        // Auto-assign to stakeholder group
        $stakeholderGroup = $this->db->fetchOne(
            "SELECT id FROM acl_groups WHERE group_name = 'stakeholder' AND is_active = 1"
        );
        if ($stakeholderGroup) {
            $acl = ACL::getInstance();
            $acl->assignUserToGroup($user['id'], $stakeholderGroup['id'], null);
        }

        $this->logAudit('scim_user_created', $user['id'], [
            'username' => $finalUsername, 'email' => $email, 'default_group' => 'stakeholder'
        ]);

        $this->sendJson(201, $this->formatUser($user));
    }

    /** Department as sent: at the top level, or in the enterprise extension, where the standard puts it. */
    private static function departmentOf(array $input)
    {
        $ext = $input[self::ENTERPRISE] ?? null;
        return $input['department'] ?? (is_array($ext) ? ($ext['department'] ?? null) : null)
            ?? $input[self::ENTERPRISE . ':department'] ?? null;
    }

    /** Text that fits the column, or null: a list, a blank or an over-long value must not fail the request. */
    private static function profileText($value): ?string
    {
        $value = is_scalar($value) && !is_bool($value) ? trim(mb_scrub((string)$value, 'UTF-8')) : '';
        return $value === '' ? null : mb_substr($value, 0, 100);
    }

    private function replaceUser($id) {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE id = :id AND departed_at IS NULL',
            [':id' => intval($id)]
        );

        if (!$user) {
            $this->sendError(404, 'User not found', 'noTarget');
            return;
        }

        $input = $this->getJsonInput();

        $email = $this->extractEmail($input) ?: $user['email'];
        $fullName = $this->extractFullName($input) ?: $user['full_name'];
        $isActive = isset($input['active']) ? ($input['active'] ? 1 : 0) : $user['is_active'];

        $updateData = [
            'email'     => strtolower($email),
            'full_name' => $fullName,
            'is_active' => $isActive,
        ];

        if (self::departmentOf($input) !== null) {
            $updateData['department'] = self::profileText(self::departmentOf($input));
        }
        if (isset($input['title'])) {
            $updateData['job_title'] = self::profileText($input['title']);
        }

        // One account per email, also through the identity provider's channel.
        if (ACL::getInstance()->emailInUse($updateData['email'], (int)$user['id'])) {
            $this->sendError(409, 'Email is used by another user', 'uniqueness');
            return;
        }

        $this->db->update('users', $updateData, 'id = :id', [':id' => $user['id']]);

        $this->logAudit('scim_user_updated', $user['id'], $updateData);
        // Contract duties of a deactivated account go to the reassignment queue (safe to repeat).
        if (!$isActive) ContractIdentityService::notify($this->db, (int)$user['id'], 'scim');

        $updated = $this->db->fetchOne('SELECT * FROM users WHERE id = :id', [':id' => $user['id']]);
        $this->sendJson(200, $this->formatUser($updated));
    }

    private function patchUser($id) {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE id = :id AND departed_at IS NULL',
            [':id' => intval($id)]
        );

        if (!$user) {
            $this->sendError(404, 'User not found', 'noTarget');
            return;
        }

        $input = $this->getJsonInput();
        $operations = $input['Operations'] ?? $input['operations'] ?? [];

        if (empty($operations)) {
            $this->sendError(400, 'No operations provided', 'invalidValue');
            return;
        }

        $updateData = [];

        foreach ($operations as $op) {
            $operation = strtolower($op['op'] ?? '');
            $path = $op['path'] ?? '';
            $value = $op['value'] ?? null;

            if ($operation === 'replace' || $operation === 'add') {
                if ($path === 'active' || (empty($path) && isset($value['active']))) {
                    $activeVal = $path === 'active' ? $value : $value['active'];
                    $updateData['is_active'] = $activeVal ? 1 : 0;
                }
                if (empty($path) && is_array($value)) {
                    // Bulk replace: value is an object of attributes
                    if (isset($value['name'])) {
                        $updateData['full_name'] = $this->extractFullName(['name' => $value['name']]) ?: $user['full_name'];
                    }
                    if (isset($value['emails'])) {
                        $email = $this->extractEmail(['emails' => $value['emails']]);
                        if ($email) {
                            $updateData['email'] = strtolower($email);
                        }
                    }
                    if (self::departmentOf($value) !== null) {
                        $updateData['department'] = self::profileText(self::departmentOf($value));
                    }
                    if (isset($value['title'])) {
                        $updateData['job_title'] = self::profileText($value['title']);
                    }
                } elseif ($path === 'userName' || $path === 'emails[type eq \"work\"].value') {
                    // Don't change username to avoid breaking existing references
                    // but update email if it's an email change
                    if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $updateData['email'] = strtolower($value);
                    }
                } elseif ($path === 'name.givenName' || $path === 'name.familyName') {
                    // Handle partial name updates
                    $parts = explode(' ', $user['full_name'], 2);
                    $given = $parts[0] ?? '';
                    $family = $parts[1] ?? '';
                    if ($path === 'name.givenName') {
                        $given = $value;
                    } else {
                        $family = $value;
                    }
                    $updateData['full_name'] = trim($given . ' ' . $family);
                } elseif ($path === 'name.formatted') {
                    $updateData['full_name'] = $value;
                } elseif ($path === self::ENTERPRISE && is_array($value)) {
                    if (isset($value['department'])) $updateData['department'] = self::profileText($value['department']);
                } elseif ($path === 'department' || $path === self::ENTERPRISE . ':department') {
                    $updateData['department'] = self::profileText($value);
                } elseif ($path === 'title') {
                    $updateData['job_title'] = self::profileText($value);
                }
            } elseif ($operation === 'remove') {
                if ($path === 'department' || $path === self::ENTERPRISE . ':department') {
                    $updateData['department'] = null;
                } elseif ($path === 'title') {
                    $updateData['job_title'] = null;
                }
            }
        }

        if (isset($updateData['email']) && ACL::getInstance()->emailInUse($updateData['email'], (int)$user['id'])) {
            $this->sendError(409, 'Email is used by another user', 'uniqueness');
            return;
        }

        if (!empty($updateData)) {
            $this->db->update('users', $updateData, 'id = :id', [':id' => $user['id']]);
            $this->logAudit('scim_user_patched', $user['id'], $updateData);
            if (isset($updateData['is_active']) && !$updateData['is_active']) ContractIdentityService::notify($this->db, (int)$user['id'], 'scim');
        }

        $updated = $this->db->fetchOne('SELECT * FROM users WHERE id = :id', [':id' => $user['id']]);
        $this->sendJson(200, $this->formatUser($updated));
    }

    private function deleteUser($id) {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE id = :id AND departed_at IS NULL',
            [':id' => intval($id)]
        );

        if (!$user) {
            $this->sendError(404, 'User not found', 'noTarget');
            return;
        }

        // The identity provider removed the person: the account is kept as departed (no sign-in, no contact details,
        // name kept on its records) and what they held waits in Admin > Departed users. A deactivation is a PATCH.
        $this->logAudit('scim_user_deleted', $user['id'], ['username' => $user['username']]);
        (new UserDepartureService($this->db))->depart((int)$user['id'], 'scim', null);

        http_response_code(204);
        exit;
    }
}
