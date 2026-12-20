<?php
// includes/admin/updates.php: POST handlers (CSRF checked): upload, apply and delete SQL update files. Included in
// place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_updates.invalid_request');
    } elseif (!$session->get('is_super_admin') && array_intersect_key($_POST, ['upload_sql_update' => 1, 'apply_sql_update' => 1, 'delete_sql_update' => 1])) {
        // An update file can change any row, including the ones only a super administrator may change. Upload
        // and delete are held to the same rule: otherwise another admin could swap the file that gets applied.
        $__refusedFile = basename((string)($_POST['update_filename'] ?? ''));
        $__refusedAct = isset($_POST['apply_sql_update']) ? 'apply' : (isset($_POST['delete_sql_update']) ? 'delete' : 'upload');
        Auth::recordEvent(isset($user['id']) ? (int)$user['id'] : null, 'sql_update_' . $__refusedAct, 'sql_updates', null, [
            'filename' => preg_match('/^[a-zA-Z0-9._-]+\.sql$/i', $__refusedFile) ? $__refusedFile : '', 'result' => 'refused',
        ]);
        $error = t('admin_updates.err_super_admin_only');

    } elseif (isset($_POST['upload_sql_update'])) {
        try {
            $updatesDir = $_appRoot . '/sql_updates';

            // Create directory if it doesn't exist
            if (!is_dir($updatesDir)) {
                if (!mkdir($updatesDir, 0700, true)) {
                    throw new Exception('Failed to create SQL updates directory');
                }
                file_put_contents($updatesDir . '/.htaccess', "Order deny,allow\nDeny from all\n");
                file_put_contents($updatesDir . '/index.html', '');
            }

            if (!isset($_FILES['sql_update_file']) || $_FILES['sql_update_file']['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload_max_filesize limit',
                    UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form MAX_FILE_SIZE limit',
                    UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded',
                    UPLOAD_ERR_NO_FILE    => 'No file was selected for upload',
                    UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary folder',
                    UPLOAD_ERR_CANT_WRITE => 'Server failed to write file to disk',
                    UPLOAD_ERR_EXTENSION  => 'Upload blocked by a PHP extension',
                ];
                $errCode = $_FILES['sql_update_file']['error'] ?? UPLOAD_ERR_NO_FILE;
                throw new Exception($uploadErrors[$errCode] ?? 'Unknown upload error');
            }

            $uploadedFile = $_FILES['sql_update_file'];

            // Validate file extension -- only .sql allowed
            $originalName = basename($uploadedFile['name']);
            if (!preg_match('/\.sql$/i', $originalName)) {
                throw new Exception('Only .sql files are allowed');
            }

            // Sanitize the filename: only allow alphanumeric, hyphens, underscores, dots
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            if (!preg_match('/\.sql$/i', $safeName)) {
                $safeName .= '.sql';
            }

            if ($uploadedFile['size'] === 0) {
                throw new Exception('Uploaded file is empty');
            }

            // Content validation: check first bytes for SQL-like content
            $handle = fopen($uploadedFile['tmp_name'], 'r');
            $header = fread($handle, 1024);
            fclose($handle);
            if (stripos($header, 'CREATE') === false
                && stripos($header, 'INSERT') === false
                && stripos($header, 'ALTER') === false
                && stripos($header, 'UPDATE') === false
                && stripos($header, 'DROP') === false
                && stripos($header, 'DELETE') === false
                && stripos($header, '--') !== 0
                && stripos($header, '/*') !== 0) {
                throw new Exception('File does not appear to contain valid SQL statements');
            }

            $destPath = $updatesDir . '/' . $safeName;

            // Prevent overwriting existing files
            if (file_exists($destPath)) {
                throw new Exception('A file named "' . $safeName . '" already exists. Delete it first or use a different name.');
            }

            if (!move_uploaded_file($uploadedFile['tmp_name'], $destPath)) {
                throw new Exception('Failed to save uploaded file');
            }
            chmod($destPath, 0600);

            $success = t('admin_updates.upload_success_prefix') . $safeName;
        } catch (Exception $e) {
            error_log('Error uploading SQL update: ' . $e->getMessage());
            $error = t('admin_updates.upload_failed');
        }

    } elseif (isset($_POST['apply_sql_update'])) {
        // What the audit entry will say: the file's name and hash and how it went, never the SQL itself.
        $__sqlAudit = ['filename' => '', 'sha256' => null, 'result' => 'failed'];
        try {
            $updatesDir = $_appRoot . '/sql_updates';
            $requestedFile = basename($_POST['update_filename'] ?? '');

            if (empty($requestedFile)) {
                throw new Exception('No update file specified');
            }

            // Strict filename validation -- only .sql files with safe characters
            if (!preg_match('/^[a-zA-Z0-9._-]+\.sql$/i', $requestedFile)) {
                throw new Exception('Invalid filename');
            }

            $__sqlAudit['filename'] = $requestedFile;
            $filePath = $updatesDir . '/' . $requestedFile;
            if (!file_exists($filePath) || !is_file($filePath)) {
                throw new Exception('Update file not found: ' . $requestedFile);
            }

            $sqlContent = file_get_contents($filePath);
            if ($sqlContent === false || trim($sqlContent) === '') {
                throw new Exception('Unable to read update file or file is empty');
            }
            $__sqlAudit['sha256'] = hash('sha256', $sqlContent);

            // Execute the SQL update
            $dbConfig = $config->get('database');
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $dbConfig['host'],
                $dbConfig['port'] ?? 3306,
                $dbConfig['database'],
                $dbConfig['charset'] ?? 'utf8mb4'
            );
            $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Execute statements individually for better error handling.
            // Uses a quote-aware splitter so semicolons inside string
            // literals (e.g. HTML email templates) don't break the parse.
            // Ignorable errors (duplicate column, duplicate key, table already
            // exists) are logged but don't stop execution -- this makes
            // migrations safe to re-run on both MySQL and MariaDB.

            // Quote-aware SQL statement splitter: splits on semicolons
            // only when they are outside single-quoted string literals.
            // Handles escaped quotes (\' and '') inside strings.
            $statements = [];
            $current = '';
            $inString = false;
            $len = strlen($sqlContent);
            for ($i = 0; $i < $len; $i++) {
                $ch = $sqlContent[$i];
                if ($inString) {
                    $current .= $ch;
                    if ($ch === '\\' && $i + 1 < $len) {
                        $current .= $sqlContent[++$i]; // skip escaped char
                    } elseif ($ch === "'") {
                        if ($i + 1 < $len && $sqlContent[$i + 1] === "'") {
                            $current .= $sqlContent[++$i]; // skip doubled quote
                        } else {
                            $inString = false;
                        }
                    }
                } else {
                    if ($ch === "'") {
                        $inString = true;
                        $current .= $ch;
                    } elseif ($ch === ';') {
                        $stmt = trim($current);
                        if ($stmt !== '') {
                            $statements[] = $stmt;
                        }
                        $current = '';
                    } elseif ($ch === '-' && $i + 1 < $len && $sqlContent[$i + 1] === '-') {
                        // Skip single-line comment
                        $eol = strpos($sqlContent, "\n", $i);
                        $i = ($eol === false) ? $len : $eol;
                    } elseif ($ch === '/' && $i + 1 < $len && $sqlContent[$i + 1] === '*') {
                        // Keep MySQL conditional comments (/*!...*/), skip regular comments
                        if ($i + 2 < $len && $sqlContent[$i + 2] === '!') {
                            // Conditional comment — keep it as part of the statement
                            $end = strpos($sqlContent, '*/', $i + 2);
                            if ($end !== false) {
                                $current .= substr($sqlContent, $i, $end + 2 - $i);
                                $i = $end + 1;
                            } else {
                                $current .= $ch;
                            }
                        } else {
                            // Regular comment — skip
                            $end = strpos($sqlContent, '*/', $i + 2);
                            $i = ($end === false) ? $len : $end + 1;
                        }
                    } else {
                        $current .= $ch;
                    }
                }
            }
            $stmt = trim($current);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }

            $stmtNotices = [];
            foreach ($statements as $stmt) {
                if (empty($stmt)) continue;
                try {
                    // Use query() and fully drain any result set rather than
                    // exec(). Idempotency guards in migration files run a no-op
                    // branch via PREPARE/EXECUTE; if that branch (or any other
                    // statement) returns rows, exec() leaves them unbuffered on
                    // the connection and the very next statement fails with
                    // MySQL errno 2014 ("Cannot execute queries while other
                    // unbuffered queries are active"). Draining the cursor keeps
                    // the connection clean for the next statement.
                    $result = $pdo->query($stmt);
                    if ($result instanceof PDOStatement) {
                        do {
                            $result->fetchAll(PDO::FETCH_NUM);
                        } while ($result->nextRowset());
                        $result->closeCursor();
                    }
                } catch (PDOException $stmtEx) {
                    $errCode = isset($stmtEx->errorInfo[1]) ? (int)$stmtEx->errorInfo[1] : 0;
                    // Ignorable errors for idempotent migrations:
                    // 1060 = Duplicate column name (column already exists)
                    // 1061 = Duplicate key name (index already exists)
                    // 1050 = Table already exists (without IF NOT EXISTS)
                    // 1068 = Multiple primary key defined
                    // 1091 = Can't DROP index; check that it exists
                    // 1553 = Cannot drop index needed by FK (replacement already exists)
                    if (in_array($errCode, [1060, 1061, 1050, 1068, 1091, 1553])) {
                        $stmtNotices[] = $stmtEx->getMessage();
                        error_log('SQL update notice (ignorable): ' . $stmtEx->getMessage());
                    } else {
                        throw $stmtEx;
                    }
                }
            }

            // Log the applied update
            $logFile = $updatesDir . '/applied_updates.json';
            $log = [];
            if (file_exists($logFile)) {
                $logData = json_decode(file_get_contents($logFile), true);
                if (is_array($logData)) {
                    $log = $logData;
                }
            }
            $log[] = [
                'filename' => $requestedFile,
                'applied_at' => date('Y-m-d H:i:s'),
                'applied_by' => $user['username'] ?? 'unknown',
                'file_size' => filesize($filePath),
            ];
            file_put_contents($logFile, json_encode($log, JSON_PRETTY_PRINT));

            $__sqlAudit['result'] = 'applied';
            $success = t('admin_updates.apply_success_prefix') . $requestedFile;
        } catch (PDOException $e) {
            error_log('SQL update execution error: ' . $e->getMessage());
            $__sqlAudit['result'] = 'failed_sql';
            $error = t('admin_updates.apply_failed_sql');
        } catch (Exception $e) {
            error_log('Error applying SQL update: ' . $e->getMessage());
            $error = t('admin_updates.apply_failed');
        }
        Auth::recordEvent(isset($user['id']) ? (int)$user['id'] : null, 'sql_update_apply', 'sql_updates', null, $__sqlAudit);

    } elseif (isset($_POST['delete_sql_update'])) {
        try {
            $updatesDir = $_appRoot . '/sql_updates';
            $requestedFile = basename($_POST['update_filename'] ?? '');

            if (empty($requestedFile)) {
                throw new Exception('No update file specified');
            }

            if (!preg_match('/^[a-zA-Z0-9._-]+\.sql$/i', $requestedFile)) {
                throw new Exception('Invalid filename');
            }

            $filePath = $updatesDir . '/' . $requestedFile;
            if (!file_exists($filePath) || !is_file($filePath)) {
                throw new Exception('Update file not found');
            }

            if (!unlink($filePath)) {
                throw new Exception('Failed to delete update file');
            }

            $success = t('admin_updates.delete_success_prefix') . $requestedFile;
        } catch (Exception $e) {
            error_log('Error deleting SQL update: ' . $e->getMessage());
            $error = t('admin_updates.delete_failed');
        }
    }
}
