<?php
// includes/admin/backup.php: POST handlers (CSRF checked): create, delete and restore backups, and restore from an
// uploaded file. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_backup.invalid_request');
    } elseif (isset($_POST['create_backup'])) {
        try {
            $dbConfig = $config->get('database');
            $backupDir = $_appRoot . '/db_backup';

            // Create backup directory if it doesn't exist
            if (!is_dir($backupDir)) {
                if (!mkdir($backupDir, 0700, true)) {
                    throw new Exception('Failed to create backup directory');
                }
                // Write .htaccess to deny web access
                file_put_contents($backupDir . '/.htaccess', "Order deny,allow\nDeny from all\n");
                // Write index.html as extra protection
                file_put_contents($backupDir . '/index.html', '');
            }

            $timestamp = date('Y-m-d_His');
            $filename = 'tprm_database_backup_' . $timestamp . '.sql';
            $filePath = $backupDir . '/' . $filename;

            $backupService = new BackupService($config->get('database'));
            $backupService->dump($filePath);

            // Verify the backup file was created and has content
            if (!file_exists($filePath) || filesize($filePath) === 0) {
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                throw new Exception('Backup file was empty or not created');
            }

            // Set secure permissions on the backup file
            chmod($filePath, 0600);

            $fileSize = filesize($filePath);
            $formattedSize = $fileSize > 1048576
                ? round($fileSize / 1048576, 2) . ' MB'
                : round($fileSize / 1024, 2) . ' KB';

            $auth->audit($user['id'], 'backup_create', 'database', null, [
                'new' => ['filename' => $filename, 'size' => $formattedSize]
            ]);
            $success = t('admin_backup.create_success_prefix') . $filename . ' (' . $formattedSize . ')';
        } catch (Exception $e) {
            error_log('Error creating database backup: ' . $e->getMessage());
            $error = t('admin_backup.create_failed');
        }
    } elseif (isset($_POST['delete_backup'])) {
        try {
            $backupDir = $_appRoot . '/db_backup';
            $requestedFile = basename($_POST['backup_filename'] ?? '');
            $filePath = $backupDir . '/' . $requestedFile;

            if (!preg_match('/^tprm_database_backup_\d{4}-\d{2}-\d{2}_\d{6}\.sql$/', $requestedFile)) {
                throw new Exception('Invalid backup filename');
            }

            if (!file_exists($filePath)) {
                throw new Exception('Backup file not found');
            }

            if (!unlink($filePath)) {
                throw new Exception('Failed to delete backup file');
            }

            $auth->audit($user['id'], 'backup_delete', 'database', null, [
                'old' => ['filename' => $requestedFile]
            ]);
            $success = t('admin_backup.delete_success_prefix') . $requestedFile;
        } catch (Exception $e) {
            error_log('Error deleting backup: ' . $e->getMessage());
            $error = t('admin_backup.delete_failed');
        }
    } elseif (isset($_POST['restore_backup'])) {
        try {
            $backupDir = $_appRoot . '/db_backup';
            $requestedFile = basename($_POST['backup_filename'] ?? '');
            $filePath = $backupDir . '/' . $requestedFile;

            if (!preg_match('/^tprm_database_backup_\d{4}-\d{2}-\d{2}_\d{6}\.sql$/', $requestedFile)) {
                throw new Exception('Invalid backup filename');
            }

            if (!file_exists($filePath) || !is_file($filePath)) {
                throw new Exception('Backup file not found');
            }

            if (filesize($filePath) === 0) {
                throw new Exception('Backup file is empty');
            }

            // Create a pre-restore backup automatically
            $preRestoreFile = $backupDir . '/tprm_database_backup_' . date('Y-m-d_His') . '.sql';
            $backupService = new BackupService($config->get('database'));
            $backupService->dump($preRestoreFile);
            if (!file_exists($preRestoreFile) || filesize($preRestoreFile) === 0) {
                if (file_exists($preRestoreFile)) unlink($preRestoreFile);
                throw new Exception('Failed to create pre-restore safety backup.');
            }
            chmod($preRestoreFile, 0600);

            // Restore directly — BackupService handles DEFINER stripping internally
            $backupService->restore($filePath);

            // Re-apply SQL migrations to bring schema up to date
            $backupService->applySqlUpdates();

            // Detect encryption key mismatch: try decrypting a sample value
            $encKeyMismatch = false;
            try {
                $testPdo = new PDO(
                    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                        $config->get('database.host'),
                        $config->get('database.port', 3306),
                        $config->get('database.database')),
                    $config->get('database.username'),
                    $config->get('database.password'),
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $sample = $testPdo->query(
                    "SELECT config_value FROM app_config WHERE is_encrypted = 1 AND config_value IS NOT NULL AND config_value != '' LIMIT 1"
                )->fetchColumn();
                if ($sample) {
                    $testEnc = new Encryption();
                    try {
                        $testEnc->decrypt($sample);
                    } catch (Exception $hmacEx) {
                        $encKeyMismatch = true;
                    }
                }
            } catch (Exception $detectEx) {
                error_log('Encryption mismatch detection error: ' . $detectEx->getMessage());
            }

            if ($encKeyMismatch) {
                $sourceKey = trim($_POST['source_encryption_key'] ?? '');
                if ($sourceKey !== '') {
                    // Re-encrypt with the provided source key
                    $reEncCount = $backupService->reEncryptData($sourceKey);
                    try {
                        $auth->audit($user['id'], 'backup_restore', 'database', null, [
                            'new' => ['restored_from' => $requestedFile, 'safety_backup' => basename($preRestoreFile), 're_encrypted' => $reEncCount]
                        ]);
                    } catch (Exception $e) {
                        error_log('Audit after restore failed: ' . $e->getMessage());
                    }
                    while (ob_get_level()) ob_end_clean();
                    $_SESSION['flash_success'] = t('admin_backup.restore_reenc_1') . $requestedFile . t('admin_backup.restore_reenc_2') . $reEncCount . t('admin_backup.restore_reenc_3') . basename($preRestoreFile) . '.';
                    header('Location: admin.php?section=backup');
                    exit;
                } else {
                    // No source key provided — ask the user for it
                    while (ob_get_level()) ob_end_clean();
                    $_SESSION['flash_error'] = t('admin_backup.restore_key_mismatch');
                    $_SESSION['flash_needs_key'] = true;
                    header('Location: admin.php?section=backup');
                    exit;
                }
            }

            try {
                $auth->audit($user['id'], 'backup_restore', 'database', null, [
                    'new' => ['restored_from' => $requestedFile, 'safety_backup' => basename($preRestoreFile)]
                ]);
            } catch (Exception $e) {
                error_log('Audit after restore failed: ' . $e->getMessage());
            }

            // Redirect for a clean page load — the DB was just replaced, so
            // rendering inline with stale singletons/session state can crash.
            while (ob_get_level()) ob_end_clean();
            $_SESSION['flash_success'] = t('admin_backup.restore_success_1') . $requestedFile . t('admin_backup.restore_success_2') . basename($preRestoreFile) . '.';
            header('Location: admin.php?section=backup');
            exit;
        } catch (Exception $e) {
            error_log('Error restoring database: ' . $e->getMessage());
            // Redirect even on error — DB may be in an inconsistent state
            while (ob_get_level()) ob_end_clean();
            $_SESSION['flash_error'] = t('admin_backup.restore_failed_prefix') . $e->getMessage();
            header('Location: admin.php?section=backup');
            exit;
        }
    } elseif (isset($_POST['upload_restore_backup'])) {
        try {
            $dbConfig = $config->get('database');
            $backupDir = $_appRoot . '/db_backup';

            // Create backup directory if it doesn't exist
            if (!is_dir($backupDir)) {
                if (!mkdir($backupDir, 0700, true)) {
                    throw new Exception('Failed to create backup directory');
                }
                file_put_contents($backupDir . '/.htaccess', "Order deny,allow\nDeny from all\n");
                file_put_contents($backupDir . '/index.html', '');
            }

            if (!isset($_FILES['backup_upload']) || $_FILES['backup_upload']['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload_max_filesize limit',
                    UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form MAX_FILE_SIZE limit',
                    UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded',
                    UPLOAD_ERR_NO_FILE    => 'No file was selected for upload',
                    UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary folder',
                    UPLOAD_ERR_CANT_WRITE => 'Server failed to write file to disk',
                    UPLOAD_ERR_EXTENSION  => 'Upload blocked by a PHP extension',
                ];
                $errCode = $_FILES['backup_upload']['error'] ?? UPLOAD_ERR_NO_FILE;
                throw new Exception($uploadErrors[$errCode] ?? 'Unknown upload error');
            }

            $uploadedFile = $_FILES['backup_upload'];

            // Validate file extension
            $originalName = basename($uploadedFile['name']);
            if (!preg_match('/\.sql$/i', $originalName)) {
                throw new Exception('Only .sql files are allowed');
            }

            // Validate file is not empty
            if ($uploadedFile['size'] === 0) {
                throw new Exception('Uploaded file is empty');
            }

            // Quick content validation: check first bytes for SQL-like content
            $handle = fopen($uploadedFile['tmp_name'], 'r');
            $header = fread($handle, 1024);
            fclose($handle);
            if (stripos($header, 'CREATE') === false
                && stripos($header, 'INSERT') === false
                && stripos($header, 'DROP') === false
                && stripos($header, '--') !== 0
                && stripos($header, '/*') !== 0) {
                throw new Exception('File does not appear to be a valid SQL dump');
            }

            // Save the uploaded file to db_backup with a proper name
            $timestamp = date('Y-m-d_His');
            $savedName = 'tprm_database_backup_' . $timestamp . '.sql';
            $savedPath = $backupDir . '/' . $savedName;

            if (!move_uploaded_file($uploadedFile['tmp_name'], $savedPath)) {
                throw new Exception('Failed to save uploaded file');
            }
            chmod($savedPath, 0600);

            // Create a pre-restore safety backup
            $preRestoreFile = $backupDir . '/tprm_database_backup_' . date('Y-m-d_His', strtotime('+1 second')) . '.sql';
            // Ensure unique filename
            $safetyTs = time();
            $preRestoreFile = $backupDir . '/tprm_database_backup_' . date('Y-m-d_His', $safetyTs) . '.sql';
            if (file_exists($preRestoreFile)) {
                $preRestoreFile = $backupDir . '/tprm_database_backup_' . date('Y-m-d_His', $safetyTs + 1) . '.sql';
            }

            $backupService = new BackupService($config->get('database'));
            $backupService->dump($preRestoreFile);
            if (!file_exists($preRestoreFile) || filesize($preRestoreFile) === 0) {
                if (file_exists($preRestoreFile)) unlink($preRestoreFile);
                throw new Exception('Failed to create pre-restore safety backup via PHP/PDO.');
            }
            chmod($preRestoreFile, 0600);

            // Restore directly — BackupService handles DEFINER stripping internally
            $backupService->restore($savedPath);

            // Re-apply SQL migrations to bring schema up to date
            $backupService->applySqlUpdates();

            // Detect encryption key mismatch: try decrypting a sample value
            $encKeyMismatch = false;
            try {
                $testPdo = new PDO(
                    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                        $config->get('database.host'),
                        $config->get('database.port', 3306),
                        $config->get('database.database')),
                    $config->get('database.username'),
                    $config->get('database.password'),
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $sample = $testPdo->query(
                    "SELECT config_value FROM app_config WHERE is_encrypted = 1 AND config_value IS NOT NULL AND config_value != '' LIMIT 1"
                )->fetchColumn();
                if ($sample) {
                    $testEnc = new Encryption();
                    try {
                        $testEnc->decrypt($sample);
                    } catch (Exception $hmacEx) {
                        $encKeyMismatch = true;
                    }
                }
            } catch (Exception $detectEx) {
                error_log('Encryption mismatch detection error: ' . $detectEx->getMessage());
            }

            if ($encKeyMismatch) {
                $sourceKey = trim($_POST['source_encryption_key'] ?? '');
                if ($sourceKey !== '') {
                    $reEncCount = $backupService->reEncryptData($sourceKey);
                    try {
                        $auth->audit($user['id'], 'backup_upload_restore', 'database', null, [
                            'new' => ['uploaded_file' => $originalName, 'saved_as' => $savedName, 're_encrypted' => $reEncCount]
                        ]);
                    } catch (Exception $e) {
                        error_log('Audit after upload restore failed: ' . $e->getMessage());
                    }
                    while (ob_get_level()) ob_end_clean();
                    $_SESSION['flash_success'] = t('admin_backup.upload_restore_reenc_1') . $originalName . t('admin_backup.upload_restore_reenc_2') . $reEncCount . t('admin_backup.upload_restore_reenc_3') . $savedName . '.';
                    header('Location: admin.php?section=backup');
                    exit;
                } else {
                    while (ob_get_level()) ob_end_clean();
                    $_SESSION['flash_error'] = t('admin_backup.restore_key_mismatch');
                    $_SESSION['flash_needs_key'] = true;
                    header('Location: admin.php?section=backup');
                    exit;
                }
            }

            try {
                $auth->audit($user['id'], 'backup_upload_restore', 'database', null, [
                    'new' => ['uploaded_file' => $originalName, 'saved_as' => $savedName]
                ]);
            } catch (Exception $e) {
                error_log('Audit after upload restore failed: ' . $e->getMessage());
            }

            // Redirect for a clean page load — the DB was just replaced, so
            // rendering inline with stale singletons/session state can crash.
            while (ob_get_level()) ob_end_clean();
            $_SESSION['flash_success'] = t('admin_backup.upload_restore_success_1') . $originalName . t('admin_backup.upload_restore_success_2') . $savedName . t('admin_backup.upload_restore_success_3');
            header('Location: admin.php?section=backup');
            exit;
        } catch (Exception $e) {
            error_log('Error restoring database from upload: ' . $e->getMessage());
            // Redirect even on error — DB may be in an inconsistent state
            while (ob_get_level()) ob_end_clean();
            $_SESSION['flash_error'] = t('admin_backup.upload_restore_failed_prefix') . $e->getMessage();
            header('Location: admin.php?section=backup');
            exit;
        }
    }
}
