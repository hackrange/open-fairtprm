<?php
// includes/admin/version.php: Classic mode: the upgrade to a version from the update server. Included in place; runs in
// the page's scope.
        $upgradeLog = [];
        $selectedVersion = $_POST['target_version'] ?? '';
        $selectedFilename = $_POST['target_filename'] ?? '';

        // Validate version against the remote CSV manifest
        $availableVersions = fetchVersionsCsv($versionsUrl);
        $validVersion = false;
        if ($availableVersions !== false) {
            foreach ($availableVersions as $v) {
                if ($v['version'] === $selectedVersion && $v['filename'] === $selectedFilename) {
                    $validVersion = true;
                    break;
                }
            }
        }

        if (!$validVersion) {
            $error = t('admin_version.err_invalid_version_selected');
            $upgradeLog[] = ['step' => 'Validate version', 'status' => 'error', 'detail' => 'Version not found in manifest: ' . $selectedVersion];
        } else {
            $upgradeLog[] = ['step' => 'Validate version', 'status' => 'ok', 'detail' => 'v' . $selectedVersion];
            $upgradeFailed = false;

            // ---- Step 1: Auto-backup database ----
            try {
                $backupDir = $webRoot . '/db_backup';
                if (!is_dir($backupDir)) {
                    if (!mkdir($backupDir, 0700, true)) {
                        throw new Exception('Failed to create backup directory');
                    }
                    file_put_contents($backupDir . '/.htaccess', "Order deny,allow\nDeny from all\n");
                    file_put_contents($backupDir . '/index.html', '');
                }

                $timestamp = date('Y-m-d_His');
                $backupFilename = 'tprm_database_backup_' . $timestamp . '.sql';
                $backupPath = $backupDir . '/' . $backupFilename;

                $backupService = new BackupService($config->get('database'));
                $backupService->dump($backupPath);

                if (!file_exists($backupPath) || filesize($backupPath) === 0) {
                    if (file_exists($backupPath)) {
                        unlink($backupPath);
                    }
                    throw new Exception('Backup file was empty or not created');
                }
                chmod($backupPath, 0600);

                $backupSize = filesize($backupPath);
                $formattedSize = $backupSize > 1048576
                    ? round($backupSize / 1048576, 2) . ' MB'
                    : round($backupSize / 1024, 2) . ' KB';

                $auth->audit($user['id'], 'backup_create', 'database', null, [
                    'new' => ['filename' => $backupFilename, 'size' => $formattedSize, 'trigger' => 'version_upgrade']
                ]);
                $upgradeLog[] = ['step' => 'Database backup', 'status' => 'ok', 'detail' => $backupFilename . ' (' . $formattedSize . ')'];
            } catch (Exception $e) {
                error_log('Pre-upgrade backup failed: ' . $e->getMessage());
                $error = t('admin_version.err_pre_upgrade_backup_failed');
                $upgradeLog[] = ['step' => 'Database backup', 'status' => 'error', 'detail' => $e->getMessage()];
                $upgradeFailed = true;
            }

            // ---- Step 2: Download the release archive ----
            $tarPath = null;
            if (!$upgradeFailed) {
                // Sanitize filename -- only allow alphanumeric, hyphens, underscores, dots
                if (!preg_match('/^[a-zA-Z0-9._-]+\.tar\.gz$/', $selectedFilename)) {
                    $error = t('admin_version.err_invalid_archive_filename');
                    $upgradeLog[] = ['step' => 'Download archive', 'status' => 'error', 'detail' => 'Filename failed validation'];
                    $upgradeFailed = true;
                } else {
                    $tarPath = $webRoot . '/' . $selectedFilename;
                    $downloadUrl = $downloadBaseUrl . $selectedFilename;

                    if (!downloadArchive($downloadUrl, $tarPath)) {
                        $error = t('admin_version.err_download_archive');
                        $upgradeLog[] = ['step' => 'Download archive', 'status' => 'error', 'detail' => 'Could not download: ' . $selectedFilename];
                        $upgradeFailed = true;
                        $tarPath = null;
                    } else {
                        $tarSize = filesize($tarPath);
                        $formattedTarSize = $tarSize > 1048576
                            ? round($tarSize / 1048576, 2) . ' MB'
                            : round($tarSize / 1024, 2) . ' KB';
                        $upgradeLog[] = ['step' => 'Download archive', 'status' => 'ok', 'detail' => $selectedFilename . ' (' . $formattedTarSize . ')'];
                    }
                }
            }

            // (Step 3 merged into Step 6 below)

            // ---- Step 4: Record protected file state and save copies ----
            $setupExisted = false;
            $savedFavicon = null;
            $savedLogos = [];
            $savedConfig = null;
            $shelteredGit = false;
            $shelteredClaude = false;
            $shelteredDbBackup = false;
            if (!$upgradeFailed) {
                $setupExisted = file_exists($webRoot . '/setup.php');

                // Save config/config.php -- site-specific DB credentials and settings
                if (file_exists($webRoot . '/config/config.php')) {
                    $savedConfig = file_get_contents($webRoot . '/config/config.php');
                }

                // Save favicon content if it exists
                if (file_exists($webRoot . '/app/images/favicon.ico')) {
                    $savedFavicon = file_get_contents($webRoot . '/app/images/favicon.ico');
                }

                // Save logo file contents if they exist
                $logoFiles = glob($webRoot . '/app/images/logo-*') ?: [];
                foreach ($logoFiles as $logoFile) {
                    $savedLogos[basename($logoFile)] = file_get_contents($logoFile);
                }
            }

            // ---- Step 5: Shelter directories that must survive extraction ----
            if (!$upgradeFailed) {
                // Move .git out of the way so tar can't overwrite it
                if (is_dir($webRoot . '/.git') && !is_link($webRoot . '/.git')) {
                    if (@rename($webRoot . '/.git', $webRoot . '/.git.upgrade_shelter')) {
                        $shelteredGit = true;
                    }
                }
                // Move .claude out of the way
                if (is_dir($webRoot . '/.claude') && !is_link($webRoot . '/.claude')) {
                    if (@rename($webRoot . '/.claude', $webRoot . '/.claude.upgrade_shelter')) {
                        $shelteredClaude = true;
                    }
                }
                // Move db_backup out of the way -- contains database backup SQL files
                if (is_dir($webRoot . '/db_backup') && !is_link($webRoot . '/db_backup')) {
                    if (@rename($webRoot . '/db_backup', $webRoot . '/db_backup.upgrade_shelter')) {
                        $shelteredDbBackup = true;
                    }
                }
            }

            // ---- Step 6: Extract archive to temp dir, then copy to web root ----
            // Uses only POSIX-compatible flags (no --strip-components, --overwrite, etc.)
            $tempDir = null;
            if (!$upgradeFailed && $tarPath) {
                $tempDir = sys_get_temp_dir() . '/tprm_upgrade_' . time() . '_' . getmypid();
                if (!@mkdir($tempDir, 0700, true)) {
                    $error = t('admin_version.err_temp_extract_dir');
                    $upgradeLog[] = ['step' => 'Extract archive', 'status' => 'error', 'detail' => 'Could not create temp directory'];
                    $upgradeFailed = true;
                    $tempDir = null;
                }
            }

            // Extract to temp dir
            if (!$upgradeFailed && $tempDir) {
                list($tarOut, $tarCode) = runShellCommand(['tar', '-xzf', $tarPath, '-C', $tempDir], $webRoot);
                if ($tarCode !== 0) {
                    $error = t('admin_version.err_extract_archive');
                    $upgradeLog[] = ['step' => 'Extract archive', 'status' => 'error', 'detail' => implode("\n", $tarOut)];
                    runShellCommand(['rm', '-rf', $tempDir], $webRoot);
                    $tempDir = null;
                    $upgradeFailed = true;
                } else {
                    // Detect wrapper directory: if archive has a single top-level dir, use it
                    $sourceDir = $tempDir;
                    $entries = @scandir($tempDir);
                    if ($entries !== false) {
                        $entries = array_values(array_diff($entries, ['.', '..']));
                        if (count($entries) === 1 && is_dir($tempDir . '/' . $entries[0])) {
                            $sourceDir = $tempDir . '/' . $entries[0];
                            $upgradeLog[] = ['step' => 'Extract archive', 'status' => 'ok', 'detail' => 'Extracted (wrapper: ' . $entries[0] . '/)'];
                        } else {
                            $upgradeLog[] = ['step' => 'Extract archive', 'status' => 'ok', 'detail' => 'Extracted (no wrapper)'];
                        }
                    }

                    // Copy files individually to handle symlink-to-directory conflicts
                    list($findSrcOut, $findSrcCode) = runShellCommand(['find', $sourceDir, '-type', 'f', '-o', '-type', 'l'], $sourceDir);
                    $copyCount = 0;
                    $copyErrors = [];
                    foreach (array_filter($findSrcOut) as $srcFile) {
                        $srcFile = trim($srcFile);
                        if ($srcFile === '') continue;
                        // Skip symlinks pointing to directories (persistent mount points)
                        if (is_link($srcFile) && is_dir($srcFile)) continue;
                        $relPath = substr($srcFile, strlen($sourceDir));
                        $targetFile = $webRoot . $relPath;
                        $targetDir = dirname($targetFile);
                        if (!is_dir($targetDir)) {
                            @mkdir($targetDir, 0755, true);
                        }
                        if (file_exists($targetFile) || is_link($targetFile)) {
                            @unlink($targetFile);
                        }
                        if (@copy($srcFile, $targetFile)) {
                            @chmod($targetFile, fileperms($srcFile) & 0777);
                            $copyCount++;
                        } else {
                            $copyErrors[] = 'Failed to copy: ' . $relPath;
                        }
                    }
                    if (!empty($copyErrors)) {
                        $error = t('admin_version.err_copy_files_webroot');
                        $upgradeLog[] = ['step' => 'Copy files', 'status' => 'error', 'detail' => implode("\n", $copyErrors)];
                        $upgradeFailed = true;
                    } else {
                        $upgradeLog[] = ['step' => 'Copy files', 'status' => 'ok', 'detail' => $copyCount . ' file(s) applied to web root'];
                    }

                    // Clean up temp dir (rm -rf is safe -- does not follow symlinks)
                    runShellCommand(['rm', '-rf', $tempDir], $webRoot);
                    $tempDir = null;
                }
            }

            // ---- Step 7: Restore sheltered directories ----
            // Always restore these, even if extraction failed
            if ($shelteredGit) {
                // If tar extracted a .git, remove it first
                if (is_dir($webRoot . '/.git') || is_link($webRoot . '/.git')) {
                    runShellCommand(['rm', '-rf', $webRoot . '/.git'], $webRoot);
                }
                @rename($webRoot . '/.git.upgrade_shelter', $webRoot . '/.git');
            }
            if ($shelteredClaude) {
                // If tar extracted a .claude, remove it first
                if (is_dir($webRoot . '/.claude') || is_link($webRoot . '/.claude')) {
                    runShellCommand(['rm', '-rf', $webRoot . '/.claude'], $webRoot);
                }
                @rename($webRoot . '/.claude.upgrade_shelter', $webRoot . '/.claude');
            }
            if ($shelteredDbBackup) {
                // If tar extracted a db_backup, remove it first
                if (is_dir($webRoot . '/db_backup') || is_link($webRoot . '/db_backup')) {
                    runShellCommand(['rm', '-rf', $webRoot . '/db_backup'], $webRoot);
                }
                @rename($webRoot . '/db_backup.upgrade_shelter', $webRoot . '/db_backup');
            }

            // ---- Step 8: Handle protected files ----
            $protected = [];
            if (!$upgradeFailed) {
                // .git, .claude, and db_backup were sheltered
                $protected[] = '.git';
                $protected[] = '.claude';
                $protected[] = 'db_backup';

                // Restore config/config.php -- never overwrite site-specific config
                if ($savedConfig !== null) {
                    if (!is_dir($webRoot . '/config')) {
                        mkdir($webRoot . '/config', 0755, true);
                    }
                    file_put_contents($webRoot . '/config/config.php', $savedConfig);
                    $protected[] = 'config/config.php';
                }

                // Don't restore setup.php if it didn't already exist
                if (!$setupExisted && file_exists($webRoot . '/setup.php')) {
                    unlink($webRoot . '/setup.php');
                    $protected[] = 'setup.php';
                }

                // Restore saved favicon (overwrite whatever tar extracted)
                if ($savedFavicon !== null) {
                    file_put_contents($webRoot . '/app/images/favicon.ico', $savedFavicon);
                    $protected[] = 'favicon.ico';
                }

                // Restore saved logo files (overwrite whatever tar extracted)
                foreach ($savedLogos as $basename => $content) {
                    $logoPath = $webRoot . '/app/images/' . $basename;
                    file_put_contents($logoPath, $content);
                    $protected[] = $basename;
                }

                $protectedStr = !empty($protected) ? ' (preserved: ' . implode(', ', $protected) . ')' : '';
                $upgradeLog[] = ['step' => 'Protect files', 'status' => 'ok', 'detail' => 'File protections applied' . $protectedStr];

                // Update VERSION file
                file_put_contents($webRoot . '/VERSION', 'v' . $selectedVersion);
            }

            // ---- Cleanup: delete downloaded archive ----
            if ($tarPath !== null && file_exists($tarPath)) {
                @unlink($tarPath);
            }

            // ---- Step 9: Apply SQL migration ----
            if (!$upgradeFailed) {
                $sqlFile = $webRoot . '/sql_updates/v' . $selectedVersion . '.sql';
                if (!file_exists($sqlFile)) {
                    $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'skip', 'detail' => 'No migration file found: v' . $selectedVersion . '.sql'];
                } else {
                    // Check applied_updates.json
                    $logFile = $webRoot . '/sql_updates/applied_updates.json';
                    $appliedLog = [];
                    if (file_exists($logFile)) {
                        $logData = json_decode(file_get_contents($logFile), true);
                        if (is_array($logData)) {
                            $appliedLog = $logData;
                        }
                    }

                    $migrationFilename = 'v' . $selectedVersion . '.sql';
                    $alreadyApplied = false;
                    foreach ($appliedLog as $entry) {
                        if ($entry['filename'] === $migrationFilename) {
                            $alreadyApplied = true;
                            break;
                        }
                    }

                    if ($alreadyApplied) {
                        $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'skip', 'detail' => $migrationFilename . ' was already applied'];
                    } else {
                        // Apply the migration
                        try {
                            $sqlContent = file_get_contents($sqlFile);
                            if ($sqlContent === false || trim($sqlContent) === '') {
                                throw new Exception('Unable to read migration file or file is empty');
                            }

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

                            $cleanSql = preg_replace('/--.*$/m', '', $sqlContent);
                            $cleanSql = preg_replace('/\/\*.*?\*\//s', '', $cleanSql);
                            $cleanSql = preg_replace('/^\s*DELIMITER\s+.*$/mi', '', $cleanSql);
                            $statements = array_filter(array_map('trim', explode(';', $cleanSql)));

                            $stmtCount = 0;
                            $stmtNotices = [];
                            foreach ($statements as $stmt) {
                                if (empty($stmt)) continue;
                                try {
                                    $pdo->exec($stmt);
                                    $stmtCount++;
                                } catch (PDOException $stmtEx) {
                                    $errCode = isset($stmtEx->errorInfo[1]) ? (int)$stmtEx->errorInfo[1] : 0;
                                    if (in_array($errCode, [1060, 1061, 1050, 1068])) {
                                        $stmtNotices[] = $stmtEx->getMessage();
                                        error_log('Version upgrade SQL notice (ignorable): ' . $stmtEx->getMessage());
                                        $stmtCount++;
                                    } else {
                                        throw $stmtEx;
                                    }
                                }
                            }

                            // Log to applied_updates.json
                            $appliedLog[] = [
                                'filename'   => $migrationFilename,
                                'applied_at' => date('Y-m-d H:i:s'),
                                'applied_by' => $user['username'] ?? 'unknown',
                                'file_size'  => filesize($sqlFile),
                            ];
                            file_put_contents($logFile, json_encode($appliedLog, JSON_PRETTY_PRINT));

                            $detail = $stmtCount . ' statement(s) executed';
                            if (!empty($stmtNotices)) {
                                $detail .= ', ' . count($stmtNotices) . ' ignorable notice(s)';
                            }
                            $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'ok', 'detail' => $detail];
                        } catch (Exception $e) {
                            error_log('Version upgrade SQL error: ' . $e->getMessage());
                            $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'error', 'detail' => 'Migration failed: ' . $e->getMessage()];
                            $upgradeFailed = true;
                        }
                    }
                }
            }

            // Audit log
            $auth->audit($user['id'], 'version_upgrade', 'system', null, [
                'new' => [
                    'target_version' => 'v' . $selectedVersion,
                    'success' => !$upgradeFailed,
                    'steps' => count($upgradeLog),
                ]
            ]);

            if (!$upgradeFailed) {
                postUpgradeRefresh($upgradeLog);
                $success = t('admin_version.success_upgrade_prefix') . $selectedVersion . t('admin_version.success_completed_suffix');
            }
        }
