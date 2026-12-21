<?php
// BackupService: Applying SQL updates, and the connection (re-encryption is in ReEncrypt.php). A trait of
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
