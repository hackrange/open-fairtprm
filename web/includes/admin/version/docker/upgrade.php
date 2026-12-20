<?php
// includes/admin/version.php: Docker mode: the in-place upgrade or redeploy of the selected image version. Included in
// place; runs in the page's scope.
        // Redeploy re-pulls and re-applies the CURRENTLY installed version. It exists
        // for the case where a fix was published under the same tag (a rolling re-push):
        // the normal upgrade list never offers it because getNewerDockerVersions() only
        // surfaces strictly-newer versions. Everything downstream (backup, layer
        // download, in-place file apply, SQL migration, OPcache flush + Apache reload)
        // is shared with the upgrade path.
        $isRedeploy = isset($_POST['perform_docker_redeploy']);
        $upgradeLog = [];
        $selectedVersion = $isRedeploy ? ltrim($currentVersion, 'v') : ($_POST['target_version'] ?? '');
        $upgradeFailed = false;

        if ($isRedeploy) {
            // Redeploy always targets the installed version -- nothing to validate
            // against the "newer versions" list.
            $versionValid = true;
            $upgradeLog[] = ['step' => 'Validate version', 'status' => 'ok', 'detail' => 'redeploy v' . $selectedVersion];
        } else {
            // Validate the selected version exists in newer versions from registry
            $versionValid = false;
            foreach ($newerVersions as $nv) {
                if ($nv['version'] === $selectedVersion) {
                    $versionValid = true;
                    break;
                }
            }

            if (!$versionValid) {
                $error = t('admin_version.err_version_not_available');
                $upgradeLog[] = ['step' => 'Validate version', 'status' => 'error', 'detail' => 'v' . $selectedVersion . ' not in available upgrades'];
                $upgradeFailed = true;
            } else {
                $upgradeLog[] = ['step' => 'Validate version', 'status' => 'ok', 'detail' => 'v' . $selectedVersion];
            }
        }

        // ---- Step 1: Fetch image manifests from Docker registry ----
        $targetTag = 'v' . $selectedVersion;
        $currentTag = ltrim($currentVersion, 'v');
        $currentTag = 'v' . $currentTag;

        $regUser = $registryUser !== '' ? $registryUser : null;
        $regPass = $registryPass !== '' ? $registryPass : null;

        $targetManifest = null;
        $currentManifest = null;
        $newLayers = [];

        if (!$upgradeFailed) {
            $targetManifest = fetchDockerManifest($registryHost, $dockerImageName, $targetTag, $regUser, $regPass);
            if ($targetManifest === false) {
                $error = t('admin_version.err_manifest_fetch_prefix') . $targetTag . t('admin_version.err_manifest_fetch_suffix');
                $upgradeLog[] = ['step' => 'Fetch manifests', 'status' => 'error', 'detail' => 'Failed to get manifest for ' . $registryHost . '/' . $dockerImageName . ':' . $targetTag];
                $upgradeFailed = true;
            }
        }

        if (!$upgradeFailed) {
            if ($isRedeploy) {
                // Same tag in and out, so a current-vs-target layer diff would be empty.
                // The Dockerfile places the whole app in its final layer: the closing RUN
                // cp's every patched file into /var/www/html and then `chown -R` re-owns
                // the entire web root, so that top layer is a complete /var/www/html
                // snapshot. Re-applying just that layer refreshes all application code
                // without re-downloading the multi-hundred-MB OS base layers.
                $topLayer = !empty($targetManifest['layers']) ? end($targetManifest['layers']) : null;
                if ($topLayer === null) {
                    $error = t('admin_version.err_manifest_no_layers');
                    $upgradeLog[] = ['step' => 'Fetch manifests', 'status' => 'error', 'detail' => 'Empty layer list for ' . $targetTag];
                    $upgradeFailed = true;
                } else {
                    $newLayers[] = $topLayer;
                    $sz = $topLayer['size'] ?? 0;
                    $sizeStr = $sz > 1048576 ? round($sz / 1048576, 2) . ' MB' : round($sz / 1024, 2) . ' KB';
                    $upgradeLog[] = ['step' => 'Fetch manifests', 'status' => 'ok', 'detail' => 'Redeploy: applying top application layer, ' . $sizeStr . ' to download'];
                }
            } else {
                $currentManifest = fetchDockerManifest($registryHost, $dockerImageName, $currentTag, $regUser, $regPass);
                // Build set of current layer digests
                $currentDigests = [];
                if ($currentManifest !== false && !empty($currentManifest['layers'])) {
                    foreach ($currentManifest['layers'] as $layer) {
                        $currentDigests[$layer['digest']] = true;
                    }
                }

                // Find layers in target that don't exist in current
                foreach ($targetManifest['layers'] as $layer) {
                    if (!isset($currentDigests[$layer['digest']])) {
                        $newLayers[] = $layer;
                    }
                }

                if (empty($newLayers)) {
                    $error = t('admin_version.err_no_new_layers');
                    $upgradeLog[] = ['step' => 'Fetch manifests', 'status' => 'error', 'detail' => 'Target image has no new layers compared to current (are they identical?)'];
                    $upgradeFailed = true;
                } else {
                    $totalSize = 0;
                    foreach ($newLayers as $l) $totalSize += ($l['size'] ?? 0);
                    $sizeStr = $totalSize > 1048576
                        ? round($totalSize / 1048576, 2) . ' MB'
                        : round($totalSize / 1024, 2) . ' KB';
                    $upgradeLog[] = ['step' => 'Fetch manifests', 'status' => 'ok', 'detail' => count($newLayers) . ' new layer(s), ' . $sizeStr . ' to download'];
                }
            }
        }

        // ---- Step 2: Auto-backup database ----
        if (!$upgradeFailed) {
            try {
                $backupDir = '/persistent/db_backup';
                if (!is_dir($backupDir)) {
                    mkdir($backupDir, 0700, true);
                }

                $timestamp = date('Y-m-d_His');
                $backupFilename = 'tprm_database_backup_' . $timestamp . '.sql';
                $backupPath = $backupDir . '/' . $backupFilename;

                $backupService = new BackupService($config->get('database'));
                $backupService->dump($backupPath);

                if (!file_exists($backupPath) || filesize($backupPath) === 0) {
                    if (file_exists($backupPath)) unlink($backupPath);
                    throw new Exception('Backup file was empty or not created');
                }
                chmod($backupPath, 0600);

                $backupSize = filesize($backupPath);
                $formattedSize = $backupSize > 1048576
                    ? round($backupSize / 1048576, 2) . ' MB'
                    : round($backupSize / 1024, 2) . ' KB';

                $auth->audit($user['id'], 'backup_create', 'database', null, [
                    'new' => ['filename' => $backupFilename, 'size' => $formattedSize, 'trigger' => 'docker_upgrade']
                ]);
                $upgradeLog[] = ['step' => 'Database backup', 'status' => 'ok', 'detail' => $backupFilename . ' (' . $formattedSize . ')'];
            } catch (Exception $e) {
                error_log('Pre-upgrade backup failed: ' . $e->getMessage());
                $error = t('admin_version.err_backup_failed');
                $upgradeLog[] = ['step' => 'Database backup', 'status' => 'error', 'detail' => $e->getMessage()];
                $upgradeFailed = true;
            }
        }

        // ---- Step 3: Download and extract new layers from registry ----
        $tempDir = null;
        $stagingDir = null;
        if (!$upgradeFailed) {
            $tempDir = sys_get_temp_dir() . '/tprm_upgrade_' . time() . '_' . getmypid();
            $stagingDir = $tempDir . '/staging';
            if (!@mkdir($stagingDir, 0700, true)) {
                $error = t('admin_version.err_temp_dir');
                $upgradeLog[] = ['step' => 'Download layers', 'status' => 'error', 'detail' => 'Could not create temp dir'];
                $upgradeFailed = true;
                $tempDir = null;
            }
        }

        if (!$upgradeFailed && $tempDir) {
            $downloadedCount = 0;
            foreach ($newLayers as $idx => $layer) {
                $layerFile = $tempDir . '/layer_' . $idx . '.tar.gz';
                $ok = downloadDockerBlob($registryHost, $dockerImageName, $layer['digest'], $layerFile, $regUser, $regPass);
                if (!$ok) {
                    $error = t('admin_version.err_download_layer');
                    $upgradeLog[] = ['step' => 'Download layers', 'status' => 'error', 'detail' => 'Could not download layer ' . ($idx + 1) . ' (' . substr($layer['digest'], 7, 12) . '...)'];
                    $upgradeFailed = true;
                    break;
                }

                // Extract layer to staging directory (layers stack in order)
                list($tarOut, $tarCode) = runShellCommand(['tar', '-xzf', $layerFile, '-C', $stagingDir], $tempDir);
                @unlink($layerFile);
                if ($tarCode !== 0) {
                    $error = t('admin_version.err_extract_layer');
                    $upgradeLog[] = ['step' => 'Download layers', 'status' => 'error', 'detail' => 'Extraction failed for layer ' . ($idx + 1) . ': ' . implode(' ', $tarOut)];
                    $upgradeFailed = true;
                    break;
                }
                $downloadedCount++;
            }

            if (!$upgradeFailed) {
                $upgradeLog[] = ['step' => 'Download layers', 'status' => 'ok', 'detail' => 'Downloaded and extracted ' . $downloadedCount . ' layer(s) from registry'];
            }
        }

        // ---- Step 4: Apply updated files from staging to web root ----
        if (!$upgradeFailed && $stagingDir) {
            $stagedWebRoot = $stagingDir . '/var/www/html';
            if (!is_dir($stagedWebRoot)) {
                // The layers may not contain /var/www/html changes (e.g., only VERSION changed at root)
                // Check for VERSION file at the root of the layer
                $stagedVersion = $stagingDir . '/var/www/html';
                $error = t('admin_version.err_no_app_files');
                $upgradeLog[] = ['step' => 'Apply files', 'status' => 'error', 'detail' => 'Layer extraction did not contain /var/www/html. The image may not have application code changes.'];
                $upgradeFailed = true;
            } else {
                // Copy files individually to handle symlink-to-directory conflicts
                list($findStagedOut, $findStagedCode) = runShellCommand(['find', $stagedWebRoot, '-type', 'f', '-o', '-type', 'l'], $tempDir);
                $fileCount = 0;
                $cpErrors = [];
                foreach (array_filter($findStagedOut) as $stagedFile) {
                    $stagedFile = trim($stagedFile);
                    if ($stagedFile === '') continue;
                    // Skip symlinks pointing to directories (persistent mount points)
                    if (is_link($stagedFile) && is_dir($stagedFile)) continue;
                    // Skip OverlayFS whiteout markers (.wh.*). These are layer
                    // delete-markers (e.g. sql_updates purged old migration files), not
                    // real content. Copying them fails when the target is a symlink to a
                    // persistent dir, and we must NOT honor them as deletions either --
                    // that would wipe migration-tracking state (.applied_hashes /
                    // applied_updates.json) on the persistent volume. An in-place apply
                    // only ever adds/updates files, never deletes.
                    if (strpos(basename($stagedFile), '.wh.') === 0) continue;
                    $relPath = substr($stagedFile, strlen($stagedWebRoot));
                    $targetFile = $webRoot . $relPath;
                    $targetDir = dirname($targetFile);
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0755, true);
                    }
                    if (file_exists($targetFile) || is_link($targetFile)) {
                        @unlink($targetFile);
                    }
                    if (@copy($stagedFile, $targetFile)) {
                        @chmod($targetFile, fileperms($stagedFile) & 0777);
                        $fileCount++;
                    } else {
                        $cpErrors[] = 'Failed to copy: ' . $relPath;
                    }
                }
                if (!empty($cpErrors)) {
                    $error = t('admin_version.err_copy_files');
                    $upgradeLog[] = ['step' => 'Apply files', 'status' => 'error', 'detail' => implode("\n", $cpErrors)];
                    $upgradeFailed = true;
                } else {
                    $upgradeLog[] = ['step' => 'Apply files', 'status' => 'ok', 'detail' => $fileCount . ' file(s) applied to web root'];
                }
            }

            // Cleanup temp dir
            if ($tempDir) {
                runShellCommand(['rm', '-rf', $tempDir], sys_get_temp_dir());
            }
        }

        // ---- Step 5: Re-create Docker persistent symlinks ----
        if (!$upgradeFailed) {
            $restoredLinks = [];

            // Sync any new SQL files from the upgrade into /persistent/sql_updates/
            $extractedSqlDir = $webRoot . '/sql_updates';
            if (is_dir($extractedSqlDir) && !is_link($extractedSqlDir)) {
                $newSqlFiles = glob($extractedSqlDir . '/*.sql') ?: [];
                foreach ($newSqlFiles as $sf) {
                    $dest = '/persistent/sql_updates/' . basename($sf);
                    if (!file_exists($dest) || md5_file($sf) !== md5_file($dest)) {
                        copy($sf, $dest);
                    }
                }
            }

            // Directory symlinks
            $dirSymlinks = [
                '/persistent/config/logs'    => $webRoot . '/config/logs',
                '/persistent/sql_updates'    => $webRoot . '/sql_updates',
                '/persistent/db_backup'      => $webRoot . '/db_backup',
            ];
            foreach ($dirSymlinks as $target => $link) {
                if (is_dir($link) && !is_link($link)) {
                    runShellCommand(['rm', '-rf', $link], $webRoot);
                } elseif (is_link($link)) {
                    @unlink($link);
                }
                @symlink($target, $link);
                $restoredLinks[] = basename($link);
            }

            // File symlinks
            $fileSymlinks = [
                '/persistent/config/config.php' => $webRoot . '/config/config.php',
            ];
            foreach (['logo-default-418x78.png', 'logo-inverse-416x78.png', 'favicon.ico'] as $brandFile) {
                if (file_exists('/persistent/branding/' . $brandFile)) {
                    $fileSymlinks['/persistent/branding/' . $brandFile] = $webRoot . '/app/images/' . $brandFile;
                }
            }
            foreach ($fileSymlinks as $target => $link) {
                if ((file_exists($link) || is_link($link)) && !is_link($link)) {
                    @unlink($link);
                } elseif (is_link($link)) {
                    @unlink($link);
                }
                @symlink($target, $link);
                $restoredLinks[] = basename($link);
            }

            if (file_exists($webRoot . '/setup.php')) {
                @unlink($webRoot . '/setup.php');
                $restoredLinks[] = 'removed setup.php';
            }

            $upgradeLog[] = ['step' => 'Restore symlinks', 'status' => 'ok', 'detail' => 'Restored: ' . implode(', ', $restoredLinks)];

            // Update VERSION file
            file_put_contents($webRoot . '/VERSION', 'v' . $selectedVersion);
        }

        // ---- Step 6: Apply SQL migration ----
        if (!$upgradeFailed) {
            $sqlFile = '/persistent/sql_updates/v' . $selectedVersion . '.sql';
            if (!file_exists($sqlFile)) {
                $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'skip', 'detail' => 'No migration file: v' . $selectedVersion . '.sql'];
            } else {
                $hashDir = '/persistent/sql_updates/.applied_hashes';
                $hashFile = $hashDir . '/v' . $selectedVersion . '.sql.md5';
                $currentHash = md5_file($sqlFile);
                $alreadyApplied = file_exists($hashFile) && trim(file_get_contents($hashFile)) === $currentHash;

                if ($alreadyApplied) {
                    $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'skip', 'detail' => 'v' . $selectedVersion . '.sql already applied (hash match)'];
                } else {
                    try {
                        $sqlContent = file_get_contents($sqlFile);
                        if ($sqlContent === false || trim($sqlContent) === '') {
                            throw new Exception('Migration file is empty');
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

                        // Quote-aware SQL splitter
                        $statements = [];
                        $current = '';
                        $inString = false;
                        $len = strlen($sqlContent);
                        for ($i = 0; $i < $len; $i++) {
                            $ch = $sqlContent[$i];
                            if ($inString) {
                                $current .= $ch;
                                if ($ch === '\\' && $i + 1 < $len) {
                                    $current .= $sqlContent[++$i];
                                } elseif ($ch === "'") {
                                    if ($i + 1 < $len && $sqlContent[$i + 1] === "'") {
                                        $current .= $sqlContent[++$i];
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
                                    if ($stmt !== '') $statements[] = $stmt;
                                    $current = '';
                                } elseif ($ch === '-' && $i + 1 < $len && $sqlContent[$i + 1] === '-') {
                                    $eol = strpos($sqlContent, "\n", $i);
                                    $i = ($eol === false) ? $len : $eol;
                                } elseif ($ch === '/' && $i + 1 < $len && $sqlContent[$i + 1] === '*') {
                                    if ($i + 2 < $len && $sqlContent[$i + 2] === '!') {
                                        $end = strpos($sqlContent, '*/', $i + 2);
                                        if ($end !== false) {
                                            $current .= substr($sqlContent, $i, $end + 2 - $i);
                                            $i = $end + 1;
                                        } else {
                                            $current .= $ch;
                                        }
                                    } else {
                                        $end = strpos($sqlContent, '*/', $i + 2);
                                        $i = ($end === false) ? $len : $end + 1;
                                    }
                                } else {
                                    $current .= $ch;
                                }
                            }
                        }
                        $stmt = trim($current);
                        if ($stmt !== '') $statements[] = $stmt;

                        $stmtCount = 0;
                        $stmtNotices = [];
                        foreach ($statements as $stmt) {
                            if (empty($stmt)) continue;
                            try {
                                $pdo->exec($stmt);
                                $stmtCount++;
                            } catch (PDOException $stmtEx) {
                                $errCode = isset($stmtEx->errorInfo[1]) ? (int)$stmtEx->errorInfo[1] : 0;
                                if (in_array($errCode, [1060, 1061, 1050, 1068, 1091, 1553])) {
                                    $stmtNotices[] = $stmtEx->getMessage();
                                    error_log('Docker upgrade SQL notice (ignorable): ' . $stmtEx->getMessage());
                                    $stmtCount++;
                                } else {
                                    throw $stmtEx;
                                }
                            }
                        }

                        if (!is_dir($hashDir)) mkdir($hashDir, 0700, true);
                        file_put_contents($hashFile, $currentHash);

                        $logFile = '/persistent/sql_updates/applied_updates.json';
                        $logData = [];
                        if (file_exists($logFile)) {
                            $existing = json_decode(file_get_contents($logFile), true);
                            if (is_array($existing)) $logData = $existing;
                        }
                        $migrationFilename = 'v' . $selectedVersion . '.sql';
                        if (array_is_list($logData) || empty($logData)) {
                            $logData[] = [
                                'filename'   => $migrationFilename,
                                'applied_at' => date('Y-m-d H:i:s'),
                                'applied_by' => $user['username'] ?? 'unknown',
                                'file_size'  => filesize($sqlFile),
                            ];
                        } else {
                            $logData[$migrationFilename] = [
                                'applied_at' => date('Y-m-d H:i:s'),
                                'exit_code'  => 0,
                            ];
                        }
                        file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT));

                        $detail = $stmtCount . ' statement(s) executed';
                        if (!empty($stmtNotices)) {
                            $detail .= ', ' . count($stmtNotices) . ' ignorable notice(s)';
                        }
                        $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'ok', 'detail' => $detail];
                    } catch (Exception $e) {
                        error_log('Docker upgrade SQL error: ' . $e->getMessage());
                        $upgradeLog[] = ['step' => 'SQL migration', 'status' => 'error', 'detail' => $e->getMessage()];
                        $upgradeFailed = true;
                    }
                }
            }
        }

        // Audit log
        $auth->audit($user['id'], $isRedeploy ? 'docker_redeploy' : 'docker_upgrade', 'system', null, [
            'new' => [
                'target_version' => 'v' . $selectedVersion,
                'success' => !$upgradeFailed,
                'steps' => count($upgradeLog),
            ]
        ]);

        if (!$upgradeFailed) {
            postUpgradeRefresh($upgradeLog);
            $success = ($isRedeploy ? t('admin_version.success_redeploy_prefix') : t('admin_version.success_upgrade_prefix')) . $selectedVersion . t('admin_version.success_completed_suffix');
            $currentVersion = getAppVersion();
            $newerVersions = getNewerDockerVersions($dockerTags, $currentVersion);
        }
