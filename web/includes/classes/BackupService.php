<?php
declare(strict_types=1);

require_once __DIR__ . '/BackupService/Dump.php';
require_once __DIR__ . '/BackupService/Restore.php';
require_once __DIR__ . '/BackupService/Updates.php';
require_once __DIR__ . '/BackupService/ReEncrypt.php';

/**
 * Database Backup & Restore Service
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The "oh crap" insurance policy for your database. Dumps the entire DB to a SQL
 * file using pure PHP/PDO -- no mysqldump binary required, which is great because
 * Docker containers rarely come with it pre-installed. Produces output compatible
 * with standard mysql/mariadb CLI import.
 *
 * Also handles restore, because what good is a backup if you can't actually use it?
 * Strips DEFINER clauses on restore so you don't get privilege errors, and handles
 * the DELIMITER weirdness that PDO can't deal with natively.
 *
 * Batches INSERT statements in groups of 100 rows to keep memory usage sane,
 * because some people have tables with millions of rows and we'd rather not
 * OOM-kill the PHP process during a backup.
 */
class BackupService
{
    use BackupServiceDump,
        BackupServiceRestore,
        BackupServiceUpdates,
        BackupServiceReEncrypt;

    // 100 rows per INSERT batch -- enough to be efficient, not enough to blow up memory
    private const BATCH_SIZE = 100;

    private array $dbConfig;

    /** What the last reEncryptData() did: total, per "table.column" counts, and tables that failed. */
    public array $lastReEncrypt = ['total' => 0, 'columns' => [], 'failed' => []];

    public function __construct(array $dbConfig)
    {
        $this->dbConfig = $dbConfig;
    }

}
