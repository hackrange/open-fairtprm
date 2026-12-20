<?php
// admin-users-import.php: The CSV import: file checks, header mapping, row validation, creating users and groups, and
// results. Included in place; runs in the page's scope.
    $file = $_FILES['csv_file'];

    // ---- FILE VALIDATION ----
    // Make sure the upload didn't blow up, isn't too big, and is actually a CSV
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = t('admin-users-import.file_upload_error');
    } elseif ($file['size'] > 10485760) { // 10MB limit -- that's a LOT of users
        $error = t('admin-users-import.file_too_large');
    } elseif (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['csv', 'txt'])) {
        $error = t('admin-users-import.invalid_file_type');
    } else {
        // Open the CSV file for reading
        $handle = fopen($file['tmp_name'], 'r');

        if ($handle !== false) {
            // ---- PARSE HEADERS ----
            // Read the first row as column headers and normalize them.
            // People use all kinds of names for the same thing ("Name", "Full Name",
            // "display_name", "FULLNAME"...) so we lowercase and clean them up.
            $rawHeaders = fgetcsv($handle, 0, ',', '"', '\\');

            $headers = [];
            $headerMapping = [];
            foreach ($rawHeaders as $idx => $h) {
                // Strip everything that isn't a letter or number, collapse underscores
                $normalized = strtolower(trim($h));
                $normalized = preg_replace('/[^a-z0-9]/', '_', $normalized);
                $normalized = preg_replace('/_+/', '_', $normalized);
                $normalized = trim($normalized, '_');
                $headers[$idx] = $normalized;
                $headerMapping[$normalized] = $idx;
            }

            // ---- FLEXIBLE FIELD MAPPING ----
            // Map a bunch of common column name variations to our expected field names.
            // Because everyone names their CSV columns differently and we're not gonna
            // make them rename them just because we're picky.
            $fieldAliases = [
                'username' => ['username', 'user_name', 'user', 'login', 'userid', 'user_id'],
                'full_name' => ['full_name', 'fullname', 'name', 'display_name', 'displayname'],
                'email' => ['email', 'email_address', 'emailaddress', 'e_mail'],
                'password' => ['password', 'pass', 'pwd'],
                'groups' => ['groups', 'group', 'roles', 'role', 'acl_groups'],
                'status' => ['status', 'active', 'is_active', 'enabled', 'state']
            ];

            // Build the final column index mapping by checking each alias
            $columnMap = [];
            foreach ($fieldAliases as $field => $aliases) {
                foreach ($aliases as $alias) {
                    if (isset($headerMapping[$alias])) {
                        $columnMap[$field] = $headerMapping[$alias];
                        break;
                    }
                }
            }

            // ---- PROCESS ROWS ----
            $rowNumber = 1;
            $successCount = 0;
            $errorCount = 0;
            $importedUserIds = []; // Track imported user IDs for audit/revert

            // What counts as a valid status value
            $validStatuses = ['active', 'inactive', '1', '0', 'yes', 'no', ''];

            // Wrap everything in a transaction -- if something goes wrong mid-import,
            // we can roll it all back instead of leaving half-created users everywhere
            $db->beginTransaction();

            try {
                while (($data = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                    $rowNumber++;

                    // Skip blank rows -- Excel loves to add these at the end
                    if (empty(array_filter($data))) {
                        continue;
                    }

                    try {
                        // Helper closure to grab field values by our mapped column names
                        $getField = function($field) use ($columnMap, $data) {
                            if (!isset($columnMap[$field])) {
                                return '';
                            }
                            return isset($data[$columnMap[$field]]) ? $data[$columnMap[$field]] : '';
                        };

                        // ---- VALIDATE REQUIRED FIELDS ----
                        // Username, full name, and email are non-negotiable
                        $usernameRaw = $getField('username');
                        $fullNameRaw = $getField('full_name');
                        $emailRaw = $getField('email');

                        if (empty(trim($usernameRaw))) {
                            throw new Exception('Username is required (column not found or empty). Available columns: ' . implode(', ', $rawHeaders));
                        }
                        if (empty(trim($fullNameRaw))) {
                            throw new Exception('Full name is required (column not found or empty)');
                        }
                        if (empty(trim($emailRaw))) {
                            throw new Exception('Email is required (column not found or empty)');
                        }

                        $username = trim($usernameRaw);
                        $fullName = trim($fullNameRaw);
                        $email = trim($emailRaw);

                        // Username format check -- letters, numbers, dots, underscores, hyphens, and @
                        // The @ is for email-style usernames which some SAML setups use
                        if (!preg_match('/^[a-zA-Z0-9._@-]+$/', $username)) {
                            throw new Exception('Invalid username format. Use only letters, numbers, dots, underscores, hyphens, and @.');
                        }

                        // Email format check -- PHP's built-in validator handles the heavy lifting
                        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            throw new Exception('Invalid email format');
                        }

                        // ---- UNIQUENESS CHECKS ----
                        // Can't have two users with the same username or email.
                        // That would be... confusing.
                        $existingUser = $db->fetchOne(
                            'SELECT id FROM users WHERE username = :username',
                            [':username' => $username]
                        );
                        if ($existingUser) {
                            throw new Exception('Username already exists: ' . $username);
                        }

                        $existingEmail = $db->fetchOne(
                            'SELECT id FROM users WHERE email = :email',
                            [':email' => $email]
                        );
                        if ($existingEmail) {
                            throw new Exception('Email already exists: ' . $email);
                        }

                        // ---- PASSWORD HANDLING ----
                        // If they left the password blank, we generate a random one.
                        // The generated password shows up in the results so the admin
                        // can communicate it to the user. Yes, this is slightly terrifying.
                        $password = trim($getField('password'));
                        $generatedPassword = false;
                        if (empty($password)) {
                            $password = generateRandomPassword(16);
                            $generatedPassword = true;
                        } elseif (strlen($password) < 8) {
                            throw new Exception('Password must be at least 8 characters');
                        }

                        // Hash the password because storing plaintext passwords is a crime against humanity
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                        // ---- STATUS HANDLING ----
                        // Default to active because most imports are for new hires, not departures
                        $statusValue = strtolower(trim($getField('status')));
                        if (empty($statusValue)) {
                            $statusValue = 'active';
                        }
                        $isActive = 1; // Default to active
                        if (in_array($statusValue, ['inactive', '0', 'no', 'false', 'disabled'])) {
                            $isActive = 0;
                        }

                        // ---- GROUP ASSIGNMENT ----
                        // Parse the comma-separated group names and look them up.
                        // Valid groups get assigned, invalid ones get mentioned in the results.
                        $groupNames = array_filter(array_map('trim', explode(',', $getField('groups'))));
                        $validGroups = [];
                        $invalidGroups = [];

                        $deniedGroups = [];
                        foreach ($groupNames as $gn) {
                            $gnLower = strtolower($gn);
                            if (isset($groupsByName[$gnLower])) {
                                // SECURITY: only super administrators may create
                                // administrators, including through an import.
                                if ($gnLower === 'administrator' && !Session::getInstance()->get('is_super_admin')) {
                                    $deniedGroups[] = $gn;
                                } else {
                                    $validGroups[] = $groupsByName[$gnLower];
                                }
                            } else {
                                $invalidGroups[] = $gn;
                            }
                        }

                        // ---- CREATE THE USER ----
                        // Insert into the users table. Not an admin, not a super admin --
                        // those privileges are granted separately for obvious reasons.
                        $newUserId = $db->insert('users', [
                            'username' => $username,
                            'password_hash' => $passwordHash,
                            'email' => $email,
                            'full_name' => $fullName,
                            'is_active' => $isActive,
                            'is_admin' => 0,
                            'is_super_admin' => 0
                        ]);

                        // Assign the user to their groups
                        $assignedGroups = [];
                        foreach ($validGroups as $group) {
                            try {
                                $db->insert('user_acl_groups', [
                                    'user_id' => $newUserId,
                                    'group_id' => $group['id'],
                                    'assigned_by' => $user['id']
                                ]);
                                $assignedGroups[] = $group['group_name'];
                            } catch (Exception $e) {
                                // Group assignment failed -- maybe a duplicate. Move on.
                            }
                        }

                        // ---- BUILD RESULT MESSAGE ----
                        // Tell the admin what happened for this row
                        $message = 'User created successfully';
                        if ($generatedPassword) {
                            $message .= ' (Password: ' . $password . ')';
                        }
                        if (!empty($assignedGroups)) {
                            $message .= ' [Groups: ' . implode(', ', $assignedGroups) . ']';
                        }
                        if (!empty($invalidGroups)) {
                            $message .= ' [Invalid groups ignored: ' . implode(', ', $invalidGroups) . ']';
                        }
                        if (!empty($deniedGroups)) {
                            $message .= ' [Not assigned, only a super administrator can grant: ' . implode(', ', $deniedGroups) . ']';
                        }

                        $successCount++;
                        $importedUserIds[] = $newUserId;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'username' => $username,
                            'email' => $email,
                            'status' => 'success',
                            'message' => $message
                        ];

                    } catch (Exception $e) {
                        // This row failed but we keep going -- no reason to abort
                        // the whole import because one row had a typo
                        $errorCount++;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'username' => $username ?? ($usernameRaw ?? 'Unknown'),
                            'email' => $email ?? ($emailRaw ?? ''),
                            'status' => 'error',
                            'message' => $e->getMessage()
                        ];
                    }
                }

                // If we made it here without a fatal exception, commit everything
                $db->commit();

                // ---- AUDIT LOGGING ----
                // Record the import in the activity log so there's a paper trail.
                // Compliance loves paper trails almost as much as they love spreadsheets.
                if ($successCount > 0 && !empty($importedUserIds)) {
                    try {
                        $importedUsernames = [];
                        foreach ($importResults as $result) {
                            if ($result['status'] === 'success') {
                                $importedUsernames[] = $result['username'];
                            }
                        }

                        $metadata = json_encode([
                            'user_ids' => $importedUserIds,
                            'usernames' => $importedUsernames,
                            'file_name' => $file['name'],
                            'total_rows' => $rowNumber - 1,
                            'success_count' => $successCount,
                            'error_count' => $errorCount
                        ]);

                        $description = "Imported {$successCount} users from CSV file: {$file['name']}";
                        if ($errorCount > 0) {
                            $description .= " ({$errorCount} rows failed)";
                        }
                        // Show first 20 usernames in the log, truncate if there are more
                        $description .= "\n\nImported users: " . implode(', ', array_slice($importedUsernames, 0, 20));
                        if (count($importedUsernames) > 20) {
                            $description .= " and " . (count($importedUsernames) - 20) . " more...";
                        }

                        $db->query(
                            "INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, title, description, metadata, status, created_by)
                             VALUES ('user_import', 'users', 0, 'import', :title, :description, :metadata, 'closed', :created_by)",
                            [
                                ':title' => "User Import: {$successCount} users",
                                ':description' => $description,
                                ':metadata' => $metadata,
                                ':created_by' => $user['id']
                            ]
                        );

                        $auth->audit($user['id'], 'case_create', 'cyber_todo_activities', null, [
                            'new' => [
                                'todo_type' => 'user_import',
                                'title' => "User Import: {$successCount} users",
                                'user_count' => $successCount,
                                'error_count' => $errorCount,
                            ]
                        ]);
                    } catch (Exception $e) {
                        // If audit logging fails, the import still succeeded. Not ideal but not fatal.
                        error_log('Failed to log user import activity: ' . $e->getMessage());
                    }
                }

                $success = "Successfully imported {$successCount} user" . ($successCount !== 1 ? 's' : '');
                if ($errorCount > 0) {
                    $success .= " ({$errorCount} failed)";
                }

            } catch (Exception $e) {
                // Something went really wrong -- roll back all the user creations
                $db->rollback();
                $error = 'Import failed: ' . $e->getMessage();
            }

            fclose($handle);
        } else {
            $error = t('admin-users-import.unable_to_read');
        }
    }
