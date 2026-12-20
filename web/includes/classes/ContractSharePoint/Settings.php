<?php
// ContractSharePoint: Graph settings: config, readiness, saving, clearing credentials and the connection test. A trait
// of ContractSharePoint: methods only; its constants and properties stay on the class.

trait ContractSharePointSettings
{

    // ------------------------------------------------------------ settings

    public static function config(): array
    {
        $out = [];
        foreach (self::KEYS as $k => $enc) $out[$k] = (string)getAppConfig('clm_m365_' . $k, '');
        if ($out['auth'] !== 'certificate') $out['auth'] = 'secret';
        if ($out['library'] === '') $out['library'] = 'Documents';
        if ($out['folder'] === '') $out['folder'] = 'FairTPRM Contracts';
        if ($out['link_scope'] !== 'organization') $out['link_scope'] = 'site';
        return $out;
    }

    /** Switched on and a connection test has found the site and library. */
    public static function ready(?array $cfg = null): bool
    {
        $cfg = $cfg ?? self::config();
        return $cfg['enabled'] === '1' && $cfg['tenant'] !== '' && $cfg['client_id'] !== '' && $cfg['site_id'] !== '' && $cfg['drive_id'] !== ''
            && ($cfg['auth'] === 'certificate' ? $cfg['cert_key'] !== '' && $cfg['cert_pem'] !== '' : $cfg['secret'] !== '');
    }

    public static function setConfig(Database $db, string $key, string $value): void
    {
        if (!array_key_exists($key, self::KEYS)) throw new InvalidArgumentException('unknown setting');
        $enc = self::KEYS[$key];
        $stored = ($enc && $value !== '') ? (new Encryption())->encrypt($value) : $value;
        $db->query("INSERT INTO app_config (config_key, config_value, is_encrypted, description) VALUES (:k, :v, :e, :d)
                    ON DUPLICATE KEY UPDATE config_value = VALUES(config_value), is_encrypted = VALUES(is_encrypted)",
                   [':k' => 'clm_m365_' . $key, ':v' => $stored, ':e' => $enc ? 1 : 0, ':d' => 'CLM Microsoft 365 (SharePoint) setting']);
        getAppConfig('', null, true);
    }

    /**
     * Validate and save the settings form. A blank secret or private key keeps
     * the saved one. Returns the problems found (i18n keys); nothing is saved
     * when there are any.
     */
    public static function saveSettings(Database $db, array $in): array
    {
        $old = self::config();
        $v = [
            'enabled' => !empty($in['enabled']) ? '1' : '0',
            'tenant' => strtolower(trim((string)($in['tenant'] ?? ''))),
            'client_id' => strtolower(trim((string)($in['client_id'] ?? ''))),
            'auth' => (string)($in['auth'] ?? '') === 'certificate' ? 'certificate' : 'secret',
            'site_url' => rtrim(trim((string)($in['site_url'] ?? '')), '/'),
            'library' => trim((string)($in['library'] ?? '')),
            'folder' => trim(str_replace('\\', '/', (string)($in['folder'] ?? '')), " /"),
            'link_scope' => (string)($in['link_scope'] ?? '') === 'organization' ? 'organization' : 'site',
        ];
        $secret = trim((string)($in['secret'] ?? ''));
        $certPem = trim((string)($in['cert_pem'] ?? ''));
        $certKey = trim((string)($in['cert_key'] ?? ''));
        $err = [];
        if ($v['tenant'] !== '' && !self::validTenant($v['tenant'])) $err[] = 'contracts.m365_err_tenant';
        if ($v['client_id'] !== '' && !self::isGuid($v['client_id'])) $err[] = 'contracts.m365_err_client';
        if ($v['site_url'] !== '' && !self::parseSiteUrl($v['site_url'])) $err[] = 'contracts.m365_err_site';
        if ($v['library'] === '') $v['library'] = 'Documents';
        if (mb_strlen($v['library']) > 120 || preg_match('/[\x00-\x1f]/', $v['library'])) $err[] = 'contracts.m365_err_library';
        $folder = self::cleanFolder($v['folder']);
        if ($folder === null) $err[] = 'contracts.m365_err_folder';
        else $v['folder'] = $folder === '' ? 'FairTPRM Contracts' : $folder;
        if ($certPem !== '' && !self::certThumb($certPem)) $err[] = 'contracts.m365_err_cert';
        if ($certKey !== '' && !@openssl_pkey_get_private($certKey)) $err[] = 'contracts.m365_err_key';
        $pem = $certPem !== '' ? $certPem : $old['cert_pem'];
        $key = $certKey !== '' ? $certKey : $old['cert_key'];
        if (!$err && $v['auth'] === 'certificate' && $pem !== '' && $key !== '' && !@openssl_x509_check_private_key($pem, $key)) $err[] = 'contracts.m365_err_pair';
        if (!$err && $v['enabled'] === '1') {
            if ($v['tenant'] === '' || $v['client_id'] === '' || $v['site_url'] === '') $err[] = 'contracts.m365_err_incomplete';
            elseif ($v['auth'] === 'secret' && $secret === '' && $old['secret'] === '') $err[] = 'contracts.m365_err_incomplete';
            elseif ($v['auth'] === 'certificate' && ($pem === '' || $key === '')) $err[] = 'contracts.m365_err_incomplete';
        }
        if ($err) return array_values(array_unique($err));

        // A different tenant, app, site or library must be tested again.
        $where = fn(array $a) => [$a['tenant'], $a['client_id'], $a['site_url'], mb_strtolower($a['library'])];
        if ($where($v) !== $where($old)) foreach (['site_id', 'site_name', 'drive_id', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        foreach ($v as $k => $val) self::setConfig($db, $k, $val);
        if ($secret !== '') self::setConfig($db, 'secret', $secret);
        if ($certPem !== '') self::setConfig($db, 'cert_pem', $certPem);
        if ($certKey !== '') self::setConfig($db, 'cert_key', $certKey);
        return [];
    }

    /** Forget the secret and private key and switch the integration off. */
    public static function clearCredentials(Database $db): void
    {
        foreach (['secret', 'cert_key', 'cert_pem', 'site_id', 'site_name', 'drive_id', 'checked_at', 'check_result'] as $k) self::setConfig($db, $k, '');
        self::setConfig($db, 'enabled', '0');
    }

    /**
     * Sign in, find the site and library, and make sure the contracts folder
     * exists (which proves the app can write). Saves what it found.
     */
    public function testConnection(): array
    {
        try {
            $site = $this->resolveSite($this->cfg['site_url']);
            $drive = null;
            foreach ($this->drives($site['id']) as $d) {
                if (mb_strtolower((string)$d['name']) === mb_strtolower($this->cfg['library'])) { $drive = $d; break; }
            }
            if (!$drive) throw new ContractSharePointException('contracts.m365_err_no_library', $this->cfg['library']);
            $this->cfg['site_id'] = (string)$site['id'];
            $this->cfg['drive_id'] = (string)$drive['id'];
            $this->ensureFolder($this->cfg['folder']);
            $res = ['ok' => true, 'site' => (string)($site['displayName'] ?? $site['name'] ?? ''), 'library' => (string)$drive['name'], 'folder' => $this->cfg['folder']];
            self::setConfig($this->db, 'site_id', $this->cfg['site_id']);
            self::setConfig($this->db, 'site_name', mb_substr($res['site'], 0, 200));
            self::setConfig($this->db, 'drive_id', $this->cfg['drive_id']);
        } catch (ContractSharePointException $e) {
            $res = ['ok' => false, 'error' => $e->getMessage(), 'detail' => $e->detail];
            self::setConfig($this->db, 'site_id', '');
            self::setConfig($this->db, 'drive_id', '');
        }
        self::setConfig($this->db, 'checked_at', gmdate('Y-m-d H:i:s'));
        self::setConfig($this->db, 'check_result', json_encode($res));
        return $res;
    }
}
