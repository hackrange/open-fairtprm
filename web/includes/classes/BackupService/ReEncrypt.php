<?php
// BackupService: moving a restored database from the source instance's encryption key to this one's. A trait of
// BackupService: methods only; its constants and properties stay on the class.
//
// A backup taken on another instance holds values encrypted with that instance's key. They are spread over many
// tables (settings, FAIR results, uploaded files, mirrored records, signatures), and new ones are added with new
// features, so there is no list of columns here to fall out of date. Every text and binary column of every table is
// read, and a value is re-encrypted only when its authentication code verifies with the source key. Nothing else
// can verify, so ordinary data is never touched, and a second run finds nothing left to do.

trait BackupServiceReEncrypt
{
    /**
     * Re-encrypt every value that the source key can read with this instance's key.
     *
     * @param string $oldKeyBase64 The source instance's encryption key (base64)
     * @return int Number of values re-encrypted; details are in $this->lastReEncrypt
     * @throws \InvalidArgumentException When the key is not a 256-bit key
     */
    public function reEncryptData(string $oldKeyBase64): int
    {
        $this->lastReEncrypt = $this->walkEncrypted($oldKeyBase64, true);
        return (int)$this->lastReEncrypt['total'];
    }

    /**
     * Count, per table and column, the values that the given key can read. Changes nothing.
     *
     * @return array{total:int, columns:array<string,int>, failed:array<string,string>}
     */
    public function encryptedCensus(string $keyBase64): array
    {
        return $this->walkEncrypted($keyBase64, false);
    }

    /**
     * How the values that are certainly encrypted (protected settings, two-factor secrets) stand after a restore:
     * readable with this instance's key, readable with the source key, or with neither.
     *
     * @return array{current:int, source:int, unreadable:int}
     */
    public function keyState(string $sourceKeyBase64 = ''): array
    {
        $cur = $this->reencKey('');
        $src = null;
        try { $src = $sourceKeyBase64 !== '' ? $this->reencKey($sourceKeyBase64) : null; } catch (\InvalidArgumentException $e) { $src = null; }
        $pdo = $this->connect();
        $state = ['current' => 0, 'source' => 0, 'unreadable' => 0];
        $sets = ["SELECT config_value v FROM `app_config` WHERE is_encrypted = 1 AND config_value IS NOT NULL AND config_value != ''",
                 "SELECT totp_secret v FROM `users` WHERE totp_secret IS NOT NULL AND totp_secret != ''"];
        foreach ($sets as $sql) {
            try { $vals = $pdo->query($sql)->fetchAll(\PDO::FETCH_COLUMN); } catch (\PDOException $e) { continue; }
            foreach ($vals as $v) {
                $bin = base64_decode((string)$v, true);
                if ($bin !== false && $this->reencVerifies($bin, $cur)) $state['current']++;
                elseif ($bin !== false && $src !== null && $this->reencVerifies($bin, $src)) $state['source']++;
                else $state['unreadable']++;
            }
        }
        return $state;
    }

    /**
     * Bring the keys in order after a restore and say what happened:
     *   ok           nothing to do, this instance's key reads the data
     *   reencrypted  the source key was right and the data now uses this instance's key
     *   needs_key    the data was encrypted elsewhere and no source key was given
     *   wrong_key    a source key was given and it does not read the data
     *
     * @return array{state:string, count:int, failed:array<string,string>}
     */
    public function settleKeys(string $sourceKeyBase64): array
    {
        $sourceKeyBase64 = trim($sourceKeyBase64);
        $none = ['state' => 'ok', 'count' => 0, 'failed' => []];
        if ($sourceKeyBase64 !== '') {
            // A key was given: look everywhere, whatever the settings say. A restore that stopped half way, or one
            // made by a version that re-encrypted three tables only, leaves the settings readable and the rest not.
            try {
                $n = $this->reEncryptData($sourceKeyBase64);
                if ($n > 0) return ['state' => 'reencrypted', 'count' => $n, 'failed' => $this->lastReEncrypt['failed']];
            } catch (\InvalidArgumentException $e) {
                // not a key at all: judged below like a key that reads nothing
            }
        }
        $st = $this->keyState();
        // A few unreadable values beside readable ones are damaged data, not another instance's backup.
        if ($st['unreadable'] > 0 && $st['unreadable'] >= $st['current']) {
            return ['state' => $sourceKeyBase64 === '' ? 'needs_key' : 'wrong_key'] + $none;
        }
        return $none;
    }

    /** The key bytes with the cipher facts needed to check a value; '' means this instance's key. */
    private function reencKey(string $keyBase64): array
    {
        $cfg = \Config::getInstance();
        $key = base64_decode($keyBase64 !== '' ? trim($keyBase64) : (string)$cfg->get('encryption.key'), true);
        if ($key === false || strlen($key) !== 32) throw new \InvalidArgumentException('Encryption key must be 32 bytes (256 bits)');
        $cipher = (string)$cfg->get('encryption.cipher', 'AES-256-CBC');
        $digest = (string)$cfg->get('encryption.digest', 'sha256');
        return ['key' => $key, 'digest' => $digest, 'iv' => (int)openssl_cipher_iv_length($cipher),
                'mac' => strlen(hash($digest, '', true)), 'block' => stripos($cipher, 'CBC') !== false ? 16 : 1,
                'enc' => new \Encryption($keyBase64 !== '' ? trim($keyBase64) : null)];
    }

    /** True when the bytes are IV + authentication code + ciphertext and the code verifies with the key. */
    private function reencVerifies(string $bin, array $k): bool
    {
        $head = $k['iv'] + $k['mac'];
        $n = strlen($bin) - $head;
        if ($n < $k['block'] || $n % $k['block'] !== 0) return false;
        $mac = hash_hmac($k['digest'], substr($bin, 0, $k['iv']) . substr($bin, $head), $k['key'], true);
        return hash_equals(substr($bin, $k['iv'], $k['mac']), $mac);
    }

    /** Raw ciphertext of the source key as raw ciphertext of this instance's key; null when it is not that. */
    private function reencRaw(string $bin, array $old, ?array $new, int $depth): ?string
    {
        if (!$this->reencVerifies($bin, $old)) return null;
        if ($new === null) return $bin;                      // counting only
        $plain = $old['enc']->decryptRaw($bin);
        // A value encrypted inside an encrypted value (a protected field of a protected record).
        if ($depth < 3) $plain = $this->reencValue($plain, $old, $new, $depth + 1) ?? $plain;
        return $new['enc']->encryptRaw($plain);
    }

    /** Base64 text of raw ciphertext; null when it is not ciphertext of the source key. */
    private function reencBase64(string $b64, array $old, ?array $new, int $depth): ?string
    {
        $bin = base64_decode($b64, true);
        if ($bin === false) return null;
        $out = $this->reencRaw($bin, $old, $new, $depth);
        return $out === null ? null : base64_encode($out);
    }

    /**
     * One stored value. Ciphertext is the whole value (base64 in text columns, raw in binary ones) or sits inside
     * it: in JSON, in a serialized array, after a prefix. The new ciphertext has the length of the old one, so
     * lengths recorded around it stay true. Returns the new value, or null when nothing in it uses the source key.
     */
    private function reencValue(string $v, array $old, ?array $new, int $depth = 0): ?string
    {
        $min = $old['iv'] + $old['mac'] + $old['block'];
        $len = strlen($v);
        if ($len < $min) return null;
        $b64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';
        $minB64 = (int)(ceil($min / 3) * 4);
        $body = strspn($v, $b64);
        if ($body + strspn($v, '=', $body) === $len) {       // nothing but base64
            return $len >= $minB64 ? $this->reencBase64($v, $old, $new, $depth) : null;
        }
        $raw = $this->reencRaw($v, $old, $new, $depth);
        if ($raw !== null) return $raw;
        if ($len < $minB64 + 1) return null;
        // Runs of base64 inside other text. JSON writes "/" as "\/", so that pair counts as part of a run.
        $out = ''; $pos = 0; $changed = false;
        while ($pos < $len) {
            $skip = strcspn($v, $b64, $pos);
            if ($skip > 0) { $out .= substr($v, $pos, $skip); $pos += $skip; }
            if ($pos >= $len) break;
            $start = $pos;
            // A value that starts with "/" is written "\/" too: its backslash was just taken for text. Give it back
            // to the run (an even number of backslashes is escaped backslashes, not part of the slash).
            for ($bs = 0; $v[$start] === '/' && $start - $bs > 0 && $v[$start - $bs - 1] === '\\'; $bs++) {}
            if ($bs % 2 === 1) {
                $start--;
                $out = substr($out, 0, -1);
            }
            while (true) {
                $pos += strspn($v, $b64, $pos);
                if ($pos + 1 < $len && $v[$pos] === '\\' && $v[$pos + 1] === '/') { $pos += 2; continue; }
                break;
            }
            $pos += strspn($v, '=', $pos, 2);
            $run = substr($v, $start, $pos - $start);
            $sub = null;
            if (strlen($run) >= $minB64) {
                $escaped = strpos($run, '\\/') !== false;
                $sub = $this->reencBase64($escaped ? str_replace('\\/', '/', $run) : $run, $old, $new, $depth);
                if ($sub !== null && $escaped) $sub = str_replace('/', '\\/', $sub);
            }
            if ($sub !== null) $changed = true;
            $out .= $sub ?? $run;
        }
        return $changed ? $out : null;
    }

    /** Read every candidate column of every table; with $write, replace what the key can read. */
    private function walkEncrypted(string $keyBase64, bool $write): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '-1');
        $old = $this->reencKey($keyBase64);
        $new = $write ? $this->reencKey('') : null;
        $rep = ['total' => 0, 'columns' => [], 'failed' => []];
        if ($write && hash_equals($old['key'], $new['key'])) return $rep;

        $meta = $this->connect();
        $min = $old['iv'] + $old['mac'] + $old['block'];
        $types = "'char','varchar','tinytext','text','mediumtext','longtext','json','binary','varbinary','tinyblob','blob','mediumblob','longblob'";
        $rows = $meta->query(
            "SELECT c.TABLE_NAME t, c.COLUMN_NAME c, c.DATA_TYPE d, c.EXTRA x, c.COLUMN_KEY k, c.CHARACTER_MAXIMUM_LENGTH m
               FROM information_schema.COLUMNS c
               JOIN information_schema.TABLES tb ON tb.TABLE_SCHEMA = c.TABLE_SCHEMA AND tb.TABLE_NAME = c.TABLE_NAME
              WHERE c.TABLE_SCHEMA = DATABASE() AND tb.TABLE_TYPE = 'BASE TABLE'
              ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION")->fetchAll(\PDO::FETCH_ASSOC);
        $tables = [];
        foreach ($rows as $r) {
            $t = $r['t'];
            $tables[$t] ??= ['cols' => [], 'pk' => [], 'keep' => []];
            $x = strtolower((string)$r['x']);
            $generated = strpos($x, 'generated') !== false || strpos($x, 'virtual') !== false || strpos($x, 'persistent') !== false
                      || strpos($x, 'stored') !== false;
            if ($r['k'] === 'PRI') $tables[$t]['pk'][] = $r['c'];
            // A column that stamps itself on every update keeps its value: re-encrypting is not an edit.
            if (strpos($x, 'on update') !== false) $tables[$t]['keep'][] = $r['c'];
            if ($generated || strpos($types, "'" . strtolower((string)$r['d']) . "'") === false) continue;
            if ($r['m'] !== null && (int)$r['m'] < $min) continue;
            $tables[$t]['cols'][] = $r['c'];
        }

        // Rows are streamed on a second connection, so a table of large files is never held in memory at once.
        $reader = $this->connect();
        $unbuffered = class_exists('\\Pdo\\Mysql') ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : constant('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY');
        $reader->setAttribute($unbuffered, false);
        $q = static fn(string $n): string => '`' . str_replace('`', '``', $n) . '`';
        foreach ($tables as $t => $info) {
            if (!$info['cols']) continue;
            try {
                $long = implode(' OR ', array_map(fn($c) => 'LENGTH(' . $q($c) . ') >= ' . $min, $info['cols']));
                $sel = array_unique(array_merge($info['pk'], $info['cols']));
                $st = $reader->query('SELECT ' . implode(', ', array_map($q, $sel)) . ' FROM ' . $q($t) . ' WHERE ' . $long);
                $keep = '';
                foreach ($info['keep'] as $c) $keep .= ', ' . $q($c) . ' = ' . $q($c);
                while (($row = $st->fetch(\PDO::FETCH_ASSOC)) !== false) {
                    $set = [];
                    foreach ($info['cols'] as $c) {
                        $v = $row[$c];
                        if (!is_string($v) || strlen($v) < $min) continue;
                        $nv = $this->reencValue($v, $old, $new);
                        if ($nv === null) continue;
                        $set[$c] = $nv;
                        $rep['columns']["$t.$c"] = ($rep['columns']["$t.$c"] ?? 0) + 1;
                        $rep['total']++;
                    }
                    if (!$write || !$set) continue;
                    if ($info['pk']) {
                        $sql = 'UPDATE ' . $q($t) . ' SET ' . implode(', ', array_map(fn($c) => $q($c) . ' = ?', array_keys($set))) . $keep
                             . ' WHERE ' . implode(' AND ', array_map(fn($c) => $q($c) . ' = ?', $info['pk']));
                        $args = array_values($set);
                        foreach ($info['pk'] as $c) $args[] = $row[$c];
                        $meta->prepare($sql)->execute($args);
                    } else {
                        // No primary key: the old ciphertext itself names the row (it is random, so unique).
                        foreach ($set as $c => $nv) {
                            $meta->prepare('UPDATE ' . $q($t) . ' SET ' . $q($c) . ' = ?' . $keep . ' WHERE BINARY ' . $q($c) . ' = ?')
                                 ->execute([$nv, $row[$c]]);
                        }
                    }
                }
                $st->closeCursor();
            } catch (\Throwable $e) {
                try { if (isset($st) && $st) $st->closeCursor(); } catch (\Throwable $ignored) { }
                // One table that cannot be read or written must not leave the others on the old key.
                $rep['failed'][$t] = get_class($e);
                error_log('reEncrypt: table ' . $t . ': ' . $e->getMessage());
            }
        }
        return $rep;
    }
}
