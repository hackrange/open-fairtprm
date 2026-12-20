<?php
// BackupService: Applying SQL updates, re-encrypting data after a key change, and the connection. A trait of
// BackupService: methods only; its constants and properties stay on the class.

trait BackupServiceUpdates
{
    /**
     * Apply all SQL update files after a restore to bring the schema up to date.
     *
     * Backups from older versions may be missing columns, indexes, or tables
     * that the current codebase expects. The sql_updates/ directory contains
     * idempotent migration files (ALTER TABLE IF NOT EXISTS, etc.) that are
     * safe to re-run. Uses --force so duplicate-column errors don't abort.
     *
     * @return int Number of SQL files applied
     */
    public function applySqlUpdates(): int
    {
        $sqlDir = dirname(dirname(__DIR__, 2)) . '/sql_updates';
        if (!is_dir($sqlDir)) {
            return 0;
        }

        $files = glob($sqlDir . '/*.sql');
        if (empty($files)) {
            return 0;
        }

        // Sort by version (natural/version sort)
        usort($files, 'strnatcasecmp');

        $pdo = $this->connect();
        $count = 0;

        foreach ($files as $file) {
            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                continue;
            }

            $statements = self::splitStatements($sql);
            foreach ($statements as $stmt) {
                try {
                    $pdo->exec($stmt);
                } catch (\PDOException $e) {
                    // Suppress expected idempotent errors (duplicate column/index/key)
                    $code = $e->getCode();
                    if (!in_array($code, ['42S21', '42000']) &&
                        !preg_match('/Duplicate (column|key) name/i', $e->getMessage())) {
                        error_log('SQL update error (' . basename($file) . '): ' . $e->getMessage());
                    }
                }
            }
            $count++;
        }

        return $count;
    }

    /**
     * Re-encrypt all encrypted data from an old key to the current instance key.
     *
     * When restoring a backup from a different instance, all encrypted data is
     * encrypted with the source instance's key. This method decrypts everything
     * with the old key and re-encrypts with the current key so the app works.
     *
     * @param string $oldKeyBase64 The source instance's encryption key (base64)
     * @return int Number of values re-encrypted
     */
    public function reEncryptData(string $oldKeyBase64): int
    {
        $oldEnc = new \Encryption($oldKeyBase64);
        $newEnc = new \Encryption();
        $pdo = $this->connect();
        $count = 0;

        // --- tprm_results: all encrypted FAIR/assessment columns ---
        $encryptedColumns = [
            'msa', 'scope_of_work', 'medium_of_data', 'certifications', 'compliance',
            'security_governance', 'incident_response_plan', 'continuous_monitoring',
            'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management',
            'patch_management', 'access_controls', 'data_encryption', 'network_security',
            'vulnerability_data', 'configuration_data', 'compliance_data', 'risk_assessment',
            'threat_intelligence', 'vendor_risk_assessment', 'security_questionnaire',
            'compliance_questionnaire', 'data_classification', 'data_sharing', 'business_impact',
            'vendor_performance', 'third_party_vendor_list', 'third_party_risk_assessment',
            'third_party_security_questionnaire', 'third_party_compliance_questionnaire',
            'vendor_cyber_insurance_coverage', 'ale', 'loss_event_frequency', 'loss_magnitude',
            'primary_loss_magnitude', 'secondary_loss_magnitude', 'recommended_liability',
            'cost_of_outage', 'cost_of_breach', 'sec_fines', 'compliance_fines',
            'insurance_premiums', 'daily_impact', 'total_cost_of_breach',
            'pii_breach_cost', 'spii_breach_cost', 'sox_breach_cost',
        ];

        // Filter to columns that actually exist in the table
        $existingCols = $pdo->query("SHOW COLUMNS FROM `tprm_results`")->fetchAll(\PDO::FETCH_COLUMN);
        $encryptedColumns = array_intersect($encryptedColumns, $existingCols);

        if (!empty($encryptedColumns)) {
            $selectCols = 'id, ' . implode(', ', array_map(fn($c) => "`$c`", $encryptedColumns));
            $rows = $pdo->query("SELECT {$selectCols} FROM `tprm_results`")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $updates = [];
                $params = [];
                foreach ($encryptedColumns as $col) {
                    if (empty($row[$col])) {
                        continue;
                    }
                    try {
                        $plaintext = $oldEnc->decrypt($row[$col]);
                        $newCiphertext = $newEnc->encrypt($plaintext);
                        $updates[] = "`{$col}` = ?";
                        $params[] = $newCiphertext;
                        $count++;
                    } catch (\Exception $e) {
                        // Skip values that fail to decrypt (may already use current key or be corrupt)
                        error_log("reEncrypt skip tprm_results.{$col} id={$row['id']}: " . $e->getMessage());
                    }
                }
                if (!empty($updates)) {
                    $params[] = $row['id'];
                    $sql = "UPDATE `tprm_results` SET " . implode(', ', $updates) . " WHERE id = ?";
                    $pdo->prepare($sql)->execute($params);
                }
            }
        }

        // --- app_config: rows where is_encrypted = 1 ---
        $configRows = $pdo->query(
            "SELECT id, config_value FROM `app_config` WHERE is_encrypted = 1 AND config_value IS NOT NULL AND config_value != ''"
        )->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($configRows as $row) {
            try {
                $plaintext = $oldEnc->decrypt($row['config_value']);
                $newCiphertext = $newEnc->encrypt($plaintext);
                $stmt = $pdo->prepare("UPDATE `app_config` SET config_value = ? WHERE id = ?");
                $stmt->execute([$newCiphertext, $row['id']]);
                $count++;
            } catch (\Exception $e) {
                error_log("reEncrypt skip app_config id={$row['id']}: " . $e->getMessage());
            }
        }

        // --- users: totp_secret ---
        $userRows = $pdo->query(
            "SELECT id, totp_secret FROM `users` WHERE totp_secret IS NOT NULL AND totp_secret != ''"
        )->fetchAll(\PDO::FETCH_ASSOC);

        foreach ($userRows as $row) {
            try {
                $plaintext = $oldEnc->decrypt($row['totp_secret']);
                $newCiphertext = $newEnc->encrypt($plaintext);
                $stmt = $pdo->prepare("UPDATE `users` SET totp_secret = ? WHERE id = ?");
                $stmt->execute([$newCiphertext, $row['id']]);
                $count++;
            } catch (\Exception $e) {
                error_log("reEncrypt skip users.totp_secret id={$row['id']}: " . $e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Create a fresh PDO connection using the stored config.
     * Separate from the app's singleton connection because backup/restore
     * operations might need different settings or a fresh state.
     */
    private function connect(): \PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $this->dbConfig['host'],
            $this->dbConfig['port'] ?? 3306,
            $this->dbConfig['database'],
            $this->dbConfig['charset'] ?? 'utf8mb4'
        );
        return new \PDO($dsn, $this->dbConfig['username'], $this->dbConfig['password'], [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
