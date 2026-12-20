<?php
// BackupService: Restoring a dump: dropping objects and splitting statements. A trait of BackupService: methods only;
// its constants and properties stay on the class.

trait BackupServiceRestore
{
    /**
     * Restore a .sql dump file.
     * Strips DEFINER clauses so you don't get privilege errors, and handles
     * the DELIMITER blocks that PDO can't deal with natively.
     *
     * @param string $filePath The SQL file to restore
     * @throws \Exception If the file can't be read or the restore fails
     */
    public function restore(string $filePath): void
    {
        // A large restore can run for many minutes and the dump is read into
        // memory for quote-aware parsing; never let the default 300s execution
        // limit or the 2G web memory cap abort a restore in progress.
        @set_time_limit(0);
        @ini_set('memory_limit', '-1');

        $pdo = $this->connect();

        $sql = file_get_contents($filePath);
        if ($sql === false) {
            throw new \Exception('Unable to read backup file');
        }

        // Strip DEFINER clauses to avoid privilege errors on restore
        $sql = preg_replace('/DEFINER[ ]*=[ ]*`[^`]*`@`[^`]*`/', '', $sql);

        // Remap MySQL 8.0+ collations that MariaDB doesn't support.
        // utf8mb4_0900_ai_ci is MySQL 8.0's default but doesn't exist in MariaDB.
        $sql = str_replace('utf8mb4_0900_ai_ci', 'utf8mb4_unicode_ci', $sql);
        $sql = str_replace('utf8mb4_0900_as_ci', 'utf8mb4_unicode_ci', $sql);
        $sql = str_replace('utf8mb4_0900_as_cs', 'utf8mb4_bin', $sql);

        // Strip DELIMITER blocks -- PDO cannot handle DELIMITER commands.
        // Re-join the delimited statements with standard semicolons.
        $sql = preg_replace('/DELIMITER\s+;;\s*\n?/', '', $sql);
        $sql = preg_replace('/DELIMITER\s+;\s*\n?/', '', $sql);
        $sql = str_replace(' ;;', ';', $sql);

        // Split into individual statements using a quote-aware parser.
        // We can't just explode on ';' because encrypted data and string
        // literals frequently contain semicolons. Ask me how I know.
        $statements = self::splitStatements($sql);

        // Separate views from other statements so they run after all tables
        // exist. Views often reference tables that appear later in the dump,
        // which causes "table doesn't exist" errors during sequential replay.
        $mainStatements = [];
        $viewStatements = [];
        foreach ($statements as $stmt) {
            $trimmed = ltrim($stmt);
            if (preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(ALGORITHM\s*=\s*\S+\s+)?(SQL\s+SECURITY\s+\S+\s+)?VIEW\s+/i', $trimmed)) {
                $viewStatements[] = $stmt;
            } else {
                $mainStatements[] = $stmt;
            }
        }

        $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

        // Drop all existing views and tables first so the restore starts clean.
        // This handles old-format backups (CREATE TABLE IF NOT EXISTS / INSERT IGNORE)
        // that wouldn't otherwise replace existing data.
        $this->dropAllObjects($pdo);

        $errors = [];

        // Execute tables, inserts, procedures, triggers first
        foreach ($mainStatements as $stmt) {
            try {
                $pdo->exec($stmt);
            } catch (\PDOException $e) {
                $errors[] = $e->getMessage();
                error_log('Restore statement error: ' . $e->getMessage());
            }
        }

        // Execute views last, now that all tables exist
        foreach ($viewStatements as $stmt) {
            try {
                $pdo->exec($stmt);
            } catch (\PDOException $e) {
                $errors[] = $e->getMessage();
                error_log('Restore view error: ' . $e->getMessage());
            }
        }

        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

        if (!empty($errors)) {
            throw new \Exception(count($errors) . ' statement(s) had errors during restore. Check the error log for details.');
        }
    }

    /**
     * Drop all views, triggers, routines, and tables in the current database.
     * Views and triggers must go first (they depend on tables). Foreign key
     * checks should be disabled by the caller.
     */
    private function dropAllObjects(\PDO $pdo): void
    {
        // Drop triggers first (they reference tables)
        $triggers = $pdo->query("SHOW TRIGGERS")->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($triggers as $trigger) {
            $name = $trigger['Trigger'];
            if (preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
                $pdo->exec("DROP TRIGGER IF EXISTS `{$name}`");
            }
        }

        // Drop views (they reference tables)
        $dbName = $this->dbConfig['database'];
        $views = $pdo->query(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.VIEWS WHERE TABLE_SCHEMA = "
            . $pdo->quote($dbName)
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($views as $view) {
            if (preg_match('/^[a-zA-Z0-9_]+$/', $view)) {
                $pdo->exec("DROP VIEW IF EXISTS `{$view}`");
            }
        }

        // Drop stored procedures
        $procs = $pdo->query(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA = "
            . $pdo->quote($dbName) . " AND ROUTINE_TYPE = 'PROCEDURE'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($procs as $proc) {
            if (preg_match('/^[a-zA-Z0-9_]+$/', $proc)) {
                $pdo->exec("DROP PROCEDURE IF EXISTS `{$proc}`");
            }
        }

        // Drop stored functions
        $funcs = $pdo->query(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA = "
            . $pdo->quote($dbName) . " AND ROUTINE_TYPE = 'FUNCTION'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($funcs as $func) {
            if (preg_match('/^[a-zA-Z0-9_]+$/', $func)) {
                $pdo->exec("DROP FUNCTION IF EXISTS `{$func}`");
            }
        }

        // Drop all tables last (FK checks are off, so order doesn't matter)
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            if (preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
        }
    }

    /**
     * Split a SQL dump into individual statements, respecting quoted strings.
     *
     * A naive explode(';') won't cut it here -- encrypted blobs and string
     * literals are packed with semicolons, and SQL comments use -- which can
     * appear inside COMMENT clauses and quoted data. This parser walks the
     * string character by character, tracking quote state so it only splits
     * on semicolons that are actually statement terminators.
     *
     * @return string[]
     */
    private static function splitStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $len = strlen($sql);
        $i = 0;

        while ($i < $len) {
            $ch = $sql[$i];

            // Single-line comment outside quotes: skip to end of line
            if ($ch === '-' && ($i + 1 < $len) && $sql[$i + 1] === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            // Multi-line comment outside quotes: skip to closing */
            if ($ch === '/' && ($i + 1 < $len) && $sql[$i + 1] === '*') {
                $i += 2;
                while ($i < $len) {
                    if ($sql[$i] === '*' && ($i + 1 < $len) && $sql[$i + 1] === '/') {
                        $i += 2;
                        break;
                    }
                    $i++;
                }
                continue;
            }

            // Quoted string: copy verbatim until matching close quote
            if ($ch === "'" || $ch === '"') {
                $quote = $ch;
                $current .= $ch;
                $i++;
                while ($i < $len) {
                    $current .= $sql[$i];
                    if ($sql[$i] === '\\') {
                        // Escaped character -- grab the next one too
                        $i++;
                        if ($i < $len) {
                            $current .= $sql[$i];
                        }
                    } elseif ($sql[$i] === $quote) {
                        break;
                    }
                    $i++;
                }
                $i++;
                continue;
            }

            // Statement terminator -- flush current statement
            if ($ch === ';') {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                $i++;
                continue;
            }

            $current .= $ch;
            $i++;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}
