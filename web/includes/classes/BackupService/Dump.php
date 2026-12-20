<?php
// BackupService: Writing a database dump. A trait of BackupService: methods only; its constants and properties stay on
// the class.

trait BackupServiceDump
{
    /**
     * Dump the database to a .sql file.
     * Works without any external binaries -- uses the app's existing PDO connection.
     * Tables, data, procedures, functions, and triggers all get dumped.
     *
     * @param string $filePath Where to write the SQL dump
     * @throws \Exception If the file can't be opened or the DB connection fails
     */
    public function dump(string $filePath): void
    {
        // Backups of large databases / large cells must not be killed by the
        // default 300s web execution limit, and reading big BLOB cells needs
        // headroom. These only relax limits for this long-running operation.
        @set_time_limit(0);
        @ini_set('memory_limit', '-1');

        $pdo = $this->connect();

        $fp = fopen($filePath, 'w');
        if (!$fp) {
            throw new \Exception('Unable to open backup file for writing');
        }

        $dbName = $this->dbConfig['database'];

        // Header -- metadata so future-you knows what this file is
        fwrite($fp, "-- Database Backup (PHP/PDO)\n");
        fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
        fwrite($fp, "-- Database: " . $dbName . "\n");
        fwrite($fp, "-- --------------------------------------------------------\n\n");
        fwrite($fp, "SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;\n");
        fwrite($fp, "SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
        fwrite($fp, "SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;\n");
        fwrite($fp, "SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;\n");
        fwrite($fp, "SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;\n");
        fwrite($fp, "SET NAMES utf8mb4;\n\n");

        // Dump all tables: schema first, then data
        $tables = $pdo->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
                continue;
            }
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);

            if (isset($createStmt['Create View'])) {
                // It's a view -- DROP first, then CREATE OR REPLACE
                fwrite($fp, "--\n-- View `{$table}`\n--\n\n");
                fwrite($fp, "DROP VIEW IF EXISTS `{$table}`;\n");
                $ddl = preg_replace('/DEFINER[ ]*=[ ]*`[^`]*`@`[^`]*`\s*/', '', $createStmt['Create View']);
                $ddl = preg_replace('/^CREATE\b/', 'CREATE OR REPLACE', $ddl);
                fwrite($fp, $ddl . ";\n\n");
                continue; // Views have no data to dump
            }

            $ddl = $createStmt['Create Table'] ?? null;
            if ($ddl === null) {
                continue;
            }

            // DROP then CREATE so restores replace existing data
            fwrite($fp, "--\n-- Table structure for `{$table}`\n--\n\n");
            fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");
            fwrite($fp, $ddl . ";\n\n");

            // Data dump with batched INSERTs for memory efficiency
            $rowCount = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            if ($rowCount > 0) {
                fwrite($fp, "--\n-- Data for `{$table}` ({$rowCount} rows)\n--\n\n");
                fwrite($fp, "LOCK TABLES `{$table}` WRITE;\n");

                $stmt = $pdo->query("SELECT * FROM `{$table}`");
                $columns = null;
                $batch = [];

                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    if ($columns === null) {
                        $columns = array_keys($row);
                        $colList = '`' . implode('`, `', $columns) . '`';
                    }
                    $values = [];
                    foreach ($row as $val) {
                        $values[] = ($val === null) ? 'NULL' : $pdo->quote((string)$val);
                    }
                    $batch[] = '(' . implode(',', $values) . ')';

                    if (count($batch) >= self::BATCH_SIZE) {
                        fwrite($fp, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if (!empty($batch)) {
                    fwrite($fp, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }

                fwrite($fp, "UNLOCK TABLES;\n\n");
            }
        }

        // Dump stored procedures
        $procedures = $pdo->query(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA = "
            . $pdo->quote($dbName) . " AND ROUTINE_TYPE = 'PROCEDURE'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($procedures as $procName) {
            fwrite($fp, "--\n-- Procedure `{$procName}`\n--\n\n");
            fwrite($fp, "DROP PROCEDURE IF EXISTS `{$procName}`;\n");
            fwrite($fp, "DELIMITER ;;\n");
            $create = $pdo->query("SHOW CREATE PROCEDURE `{$procName}`")->fetch(\PDO::FETCH_ASSOC);
            if (!empty($create['Create Procedure'])) {
                $procSql = preg_replace('/DEFINER[ ]*=[ ]*`[^`]*`@`[^`]*`/', '', $create['Create Procedure']);
                fwrite($fp, $procSql . " ;;\n");
            }
            fwrite($fp, "DELIMITER ;\n\n");
        }

        // Dump stored functions
        $functions = $pdo->query(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES WHERE ROUTINE_SCHEMA = "
            . $pdo->quote($dbName) . " AND ROUTINE_TYPE = 'FUNCTION'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($functions as $funcName) {
            fwrite($fp, "--\n-- Function `{$funcName}`\n--\n\n");
            fwrite($fp, "DROP FUNCTION IF EXISTS `{$funcName}`;\n");
            fwrite($fp, "DELIMITER ;;\n");
            $create = $pdo->query("SHOW CREATE FUNCTION `{$funcName}`")->fetch(\PDO::FETCH_ASSOC);
            if (!empty($create['Create Function'])) {
                $funcSql = preg_replace('/DEFINER[ ]*=[ ]*`[^`]*`@`[^`]*`/', '', $create['Create Function']);
                fwrite($fp, $funcSql . " ;;\n");
            }
            fwrite($fp, "DELIMITER ;\n\n");
        }

        // Dump triggers
        $triggers = $pdo->query("SHOW TRIGGERS")->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($triggers as $trigger) {
            $trigName = $trigger['Trigger'];
            fwrite($fp, "--\n-- Trigger `{$trigName}`\n--\n\n");
            fwrite($fp, "DROP TRIGGER IF EXISTS `{$trigName}`;\n");
            fwrite($fp, "DELIMITER ;;\n");
            $create = $pdo->query("SHOW CREATE TRIGGER `{$trigName}`")->fetch(\PDO::FETCH_ASSOC);
            if (!empty($create['SQL Original Statement'])) {
                $trigSql = preg_replace('/DEFINER[ ]*=[ ]*`[^`]*`@`[^`]*`/', '', $create['SQL Original Statement']);
                fwrite($fp, $trigSql . " ;;\n");
            }
            fwrite($fp, "DELIMITER ;\n\n");
        }

        // Footer -- restore original settings
        fwrite($fp, "SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;\n");
        fwrite($fp, "SET SQL_MODE=@OLD_SQL_MODE;\n");
        fwrite($fp, "SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;\n");
        fwrite($fp, "SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;\n");
        fwrite($fp, "SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;\n");
        fclose($fp);
    }
}
