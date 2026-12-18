<?php
/**
 * CLM + Microsoft 365: edit a Word version together in Word for the web.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal sends a Word version to a SharePoint library (Track Changes switched
 * on in the file), colleagues edit and comment in Word for the web under
 * their own Microsoft accounts, and legal brings the file back as a new
 * internal version based on the one sent, so every check an upload gets runs
 * on it. The vendor never sees SharePoint: the vendor portal is unchanged,
 * and comments that come back are internal until legal shares them.
 *
 * Microsoft Graph, app-only (client credentials, secret or certificate).
 * The tenant admin grants the app Sites.Selected and write on ONE site, so
 * the app can reach nothing else. Requests go only to login.microsoftonline.com,
 * graph.microsoft.com and *.sharepoint.com (Graph's download and upload-session
 * hosts), over HTTPS. Settings: CLM Settings (admins only); the secret and the
 * certificate's private key are stored encrypted and never shown again.
 */
class ContractSharePoint
{
    const LOGIN = 'https://login.microsoftonline.com';
    const GRAPH = 'https://graph.microsoft.com/v1.0';
    const TIMEOUT = 60;
    const SIMPLE_MAX = 4000000;      // Graph simple upload limit is 4 MB
    const CHUNK = 3276800;           // upload-session chunk, a multiple of 320 KiB
    const CHECK_EVERY = 60;          // seconds between automatic status checks
    const MOCK_FILE = '/tmp/fairtprm-graph-mock';

    /** app_config keys (without the clm_m365_ prefix) => encrypted? */
    const KEYS = ['enabled' => false, 'tenant' => false, 'client_id' => false, 'auth' => false, 'secret' => true,
                  'cert_pem' => false, 'cert_key' => true, 'site_url' => false, 'library' => false, 'folder' => false,
                  'link_scope' => false, 'site_id' => false, 'site_name' => false, 'drive_id' => false,
                  'checked_at' => false, 'check_result' => false];

    private Database $db;
    private array $cfg;
    private ?string $token = null;
    private int $tokenExp = 0;
    private int $timeout = self::TIMEOUT;

    public function __construct(Database $db, ?array $cfg = null)
    {
        $this->db = $db;
        $this->cfg = $cfg ?? self::config();
    }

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

    // ------------------------------------------------------- contract side

    public function links(int $contractId): array
    {
        return $this->db->fetchAll("SELECT l.*, cv.version_no, rv.version_no AS returned_version_no, u.full_name AS sent_by_name, u.username AS sent_by_username
                                      FROM contract_m365_links l
                                      JOIN contract_versions cv ON cv.id = l.version_id
                                 LEFT JOIN contract_versions rv ON rv.id = l.returned_version_id
                                 LEFT JOIN users u ON u.id = l.sent_by
                                     WHERE l.contract_id = :c ORDER BY l.id DESC", [':c' => $contractId]);
    }

    public function openLink(int $contractId): ?array
    {
        foreach ($this->links($contractId) as $l) if ($l['status'] === 'open') return $l;
        return null;
    }

    private function link(int $contractId, int $linkId): array
    {
        foreach ($this->links($contractId) as $l) if ((int)$l['id'] === $linkId) return $l;
        throw new InvalidArgumentException('contracts.err_not_found');
    }

    private function mayEdit(ContractService $svc, array $c, array $contract): void
    {
        if (!ContractService::isLegalSide($c) || !$svc->canUpload($c, $contract)) throw new RuntimeException('contracts.err_locked');
        if (!self::ready($this->cfg)) throw new RuntimeException('contracts.m365_err_not_ready');
    }

    /** Send a Word version to SharePoint for internal editing. Returns the link row id. */
    public function send(ContractService $svc, array $c, int $contractId, int $versionId): int
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $this->mayEdit($svc, $c, $contract);
        if ($this->openLink($contractId)) throw new RuntimeException('contracts.m365_err_already_out');
        $v = $svc->version($contractId, $versionId);
        if (!$v) throw new InvalidArgumentException('contracts.err_not_found');
        if ($v['mime_type'] !== ContractDocx::MIME) throw new InvalidArgumentException('contracts.m365_err_pdf');

        $bytes = ContractDocx::trackingOn($svc->versionBytes($v));
        $folder = $this->cfg['folder'] . '/' . self::cleanName($contractId . ' - ' . (string)$contract['title'], 120);
        $base = preg_replace('/\.docx$/i', '', (string)$v['original_filename']);
        $name = self::cleanName('v' . (int)$v['version_no'] . ' - ' . $base, 150) . '.docx';
        $this->ensureFolder($folder);
        $item = $this->upload($folder, $name, $bytes);
        $url = (string)($item['webUrl'] ?? '');
        if ($this->cfg['link_scope'] === 'organization') $url = $this->orgLink((string)$item['id']) ?: $url;
        if (!self::allowedHost($url)) throw new ContractSharePointException('contracts.m365_err_graph', 'webUrl');
        $this->db->query("INSERT INTO contract_m365_links (contract_id, version_id, drive_id, item_id, file_name, web_url, sent_ctag, remote_ctag,
                                 remote_modified_at, last_checked_at, status, sent_by, sent_at)
                          VALUES (:c, :v, :d, :i, :n, :u, :t, :t2, :m, UTC_TIMESTAMP(), 'open', :by, UTC_TIMESTAMP())",
                         [':c' => $contractId, ':v' => $versionId, ':d' => $this->cfg['drive_id'], ':i' => (string)$item['id'],
                          ':n' => mb_substr((string)($item['name'] ?? $name), 0, 255), ':u' => mb_substr($url, 0, 2000),
                          ':t' => (string)($item['cTag'] ?? ''), ':t2' => (string)($item['cTag'] ?? ''), ':m' => self::utc($item['lastModifiedDateTime'] ?? null),
                          ':by' => $c['uid'] ?: null]);
        $id = (int)$this->db->lastInsertId();
        $svc->logEvent($contractId, $c, 'm365_sent', ['version' => (int)$v['version_no'], 'file' => mb_substr((string)($item['name'] ?? $name), 0, 255)]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_m365_sent', 'contracts', $contractId, ['version' => (int)$v['version_no']]);
        return $id;
    }

    /** Ask SharePoint whether the copy has changed. Quiet: returns the row (with 'check_error' on failure). */
    public function refresh(int $contractId, int $linkId, bool $force = false): array
    {
        $l = $this->link($contractId, $linkId);
        if ($l['status'] !== 'open') return $l;
        $last = $l['last_checked_at'] ? strtotime($l['last_checked_at'] . ' UTC') : 0;
        if (!$force && $last && time() - $last < self::CHECK_EVERY) return $l;
        $this->timeout = $force ? self::TIMEOUT : 6;   // a check on page load must not hold the page up
        try {
            $it = $this->item((string)$l['drive_id'], (string)$l['item_id']);
            $by = (string)($it['lastModifiedBy']['user']['displayName'] ?? $it['lastModifiedBy']['application']['displayName'] ?? '');
            $this->db->query("UPDATE contract_m365_links SET remote_ctag = :t, remote_modified_at = :m, remote_modified_by = :b, last_checked_at = UTC_TIMESTAMP()
                               WHERE id = :id", [':t' => (string)($it['cTag'] ?? ''), ':m' => self::utc($it['lastModifiedDateTime'] ?? null),
                                                  ':b' => mb_substr($by, 0, 190), ':id' => $linkId]);
        } catch (Throwable $e) {
            if ($e instanceof ContractSharePointException && $e->status === 404) {
                $this->db->query("UPDATE contract_m365_links SET status = 'missing', last_checked_at = UTC_TIMESTAMP() WHERE id = :id", [':id' => $linkId]);
            } else {
                $this->db->query("UPDATE contract_m365_links SET last_checked_at = UTC_TIMESTAMP() WHERE id = :id", [':id' => $linkId]);
            }
            return $this->link($contractId, $linkId) + ['check_error' => $e instanceof ContractSharePointException ? $e->getMessage() : 'contracts.m365_err_network'];
        } finally {
            $this->timeout = self::TIMEOUT;
        }
        return $this->link($contractId, $linkId);
    }

    public static function changed(array $l): bool
    {
        return (string)$l['remote_ctag'] !== '' && (string)$l['remote_ctag'] !== (string)$l['sent_ctag'];
    }

    /** Download the SharePoint copy and save it as a new internal version. Returns the version id. */
    public function bringBack(ContractService $svc, array $c, int $contractId, int $linkId): int
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        $this->mayEdit($svc, $c, $contract);
        $l = $this->link($contractId, $linkId);
        if ($l['status'] !== 'open') throw new RuntimeException('contracts.m365_err_not_open');
        $it = $this->item((string)$l['drive_id'], (string)$l['item_id']);
        $by = (string)($it['lastModifiedBy']['user']['displayName'] ?? '');
        $bytes = $this->content((string)$l['drive_id'], (string)$l['item_id']);
        $tmp = tempnam(sys_get_temp_dir(), 'm365_');
        try {
            file_put_contents($tmp, $bytes);
            $note = $by !== '' ? t('contracts.m365_note_by', (int)$l['version_no'], $by) : t('contracts.m365_note', (int)$l['version_no']);
            $vid = $svc->addVersion($c, $contractId, $tmp, (string)$l['file_name'], 'internal', (int)$l['version_id'], mb_substr($note, 0, 500));
        } finally {
            @unlink($tmp);
        }
        $svc->copyCommentFlags((int)$l['version_id'], $vid);
        $this->db->query("UPDATE contract_m365_links SET status = 'returned', returned_version_id = :v, remote_ctag = :t, closed_by = :by, closed_at = UTC_TIMESTAMP()
                           WHERE id = :id", [':v' => $vid, ':t' => (string)($it['cTag'] ?? ''), ':by' => $c['uid'] ?: null, ':id' => $linkId]);
        $nv = $svc->version($contractId, $vid);
        $svc->logEvent($contractId, $c, 'm365_returned', ['version' => (int)($nv['version_no'] ?? 0), 'from' => (int)$l['version_no']]);
        Auth::recordEvent($c['uid'] ?: null, 'contract_m365_returned', 'contracts', $contractId, ['version' => (int)($nv['version_no'] ?? 0)]);
        return $vid;
    }

    /** Stop tracking the SharePoint copy (the file itself stays in SharePoint). */
    public function close(ContractService $svc, array $c, int $contractId, int $linkId): void
    {
        $contract = $svc->get($contractId);
        if (!$contract) throw new InvalidArgumentException('contracts.err_not_found');
        if (!ContractService::isLegalSide($c) || !$svc->canUpload($c, $contract)) throw new RuntimeException('contracts.err_locked');
        $l = $this->link($contractId, $linkId);
        if (!in_array($l['status'], ['open', 'missing'], true)) throw new RuntimeException('contracts.m365_err_not_open');
        $this->db->query("UPDATE contract_m365_links SET status = 'closed', closed_by = :by, closed_at = UTC_TIMESTAMP() WHERE id = :id",
                         [':by' => $c['uid'] ?: null, ':id' => $linkId]);
        $svc->logEvent($contractId, $c, 'm365_closed', ['version' => (int)$l['version_no']]);
    }

    // ---------------------------------------------------------------- Graph

    private function resolveSite(string $url): array
    {
        $p = self::parseSiteUrl($url);
        if (!$p) throw new ContractSharePointException('contracts.m365_err_site');
        $path = $p['path'] === '' ? '/sites/' . rawurlencode($p['host']) : '/sites/' . rawurlencode($p['host']) . ':' . self::encPath($p['path']);
        return $this->json('GET', $this->graphBase() . $path . '?$select=id,name,displayName,webUrl');
    }

    private function drives(string $siteId): array
    {
        $r = $this->json('GET', $this->graphBase() . '/sites/' . rawurlencode($siteId) . '/drives?$select=id,name,webUrl');
        return (array)($r['value'] ?? []);
    }

    private function driveBase(?string $driveId = null): string
    {
        $d = $driveId ?? $this->cfg['drive_id'];
        if (!preg_match('/^[A-Za-z0-9!._-]{1,200}$/', $d)) throw new ContractSharePointException('contracts.m365_err_not_ready');
        return $this->graphBase() . '/drives/' . rawurlencode($d);
    }

    private function ensureFolder(string $folder): void
    {
        $parent = '';
        foreach (explode('/', $folder) as $seg) {
            $url = $parent === '' ? $this->driveBase() . '/root/children' : $this->driveBase() . '/root:' . self::encPath('/' . $parent) . ':/children';
            try {
                $this->json('POST', $url, json_encode(['name' => $seg, 'folder' => new stdClass(), '@microsoft.graph.conflictBehavior' => 'fail']), ['Content-Type: application/json']);
            } catch (ContractSharePointException $e) {
                if ($e->status !== 409) throw $e;   // already there
            }
            $parent = $parent === '' ? $seg : $parent . '/' . $seg;
        }
    }

    private function upload(string $folder, string $name, string $bytes): array
    {
        $path = self::encPath('/' . $folder . '/' . $name);
        if (strlen($bytes) <= self::SIMPLE_MAX) {
            return $this->json('PUT', $this->driveBase() . '/root:' . $path . ':/content?@microsoft.graph.conflictBehavior=rename', $bytes,
                               ['Content-Type: ' . ContractDocx::MIME]);
        }
        $s = $this->json('POST', $this->driveBase() . '/root:' . $path . ':/createUploadSession',
                         json_encode(['item' => ['@microsoft.graph.conflictBehavior' => 'rename']]), ['Content-Type: application/json']);
        $up = (string)($s['uploadUrl'] ?? '');
        if (!self::allowedHost($up)) throw new ContractSharePointException('contracts.m365_err_graph', 'uploadUrl');
        $total = strlen($bytes);
        for ($off = 0; $off < $total; $off += self::CHUNK) {
            $chunk = substr($bytes, $off, self::CHUNK);
            $end = $off + strlen($chunk) - 1;
            // The upload URL carries its own authorization: no bearer token.
            $r = $this->http('PUT', $up, $chunk, ['Content-Range: bytes ' . $off . '-' . $end . '/' . $total], false);
            if ($r['status'] === 200 || $r['status'] === 201) return (array)json_decode($r['body'], true);
            if ($r['status'] !== 202) $this->fail($r);
        }
        throw new ContractSharePointException('contracts.m365_err_graph', 'upload');
    }

    private function item(string $driveId, string $itemId): array
    {
        if (!preg_match('/^[A-Za-z0-9!._-]{1,200}$/', $itemId)) throw new ContractSharePointException('contracts.m365_err_graph', 'item');
        return $this->json('GET', $this->driveBase($driveId) . '/items/' . rawurlencode($itemId) . '?$select=id,name,webUrl,cTag,eTag,size,lastModifiedDateTime,lastModifiedBy');
    }

    private function content(string $driveId, string $itemId): string
    {
        if (!preg_match('/^[A-Za-z0-9!._-]{1,200}$/', $itemId)) throw new ContractSharePointException('contracts.m365_err_graph', 'item');
        $r = $this->http('GET', $this->driveBase($driveId) . '/items/' . rawurlencode($itemId) . '/content', null, []);
        if ($r['status'] === 302 || $r['status'] === 301 || $r['status'] === 307) {
            $loc = (string)($r['headers']['location'] ?? '');
            if (!self::allowedHost($loc)) throw new ContractSharePointException('contracts.m365_err_graph', 'download');
            // A pre-authenticated download URL: no bearer token.
            $r = $this->http('GET', $loc, null, [], false);
        }
        if ($r['status'] !== 200) $this->fail($r);
        if (strlen($r['body']) > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        return $r['body'];
    }

    private function orgLink(string $itemId): ?string
    {
        try {
            $r = $this->json('POST', $this->driveBase() . '/items/' . rawurlencode($itemId) . '/createLink',
                             json_encode(['type' => 'edit', 'scope' => 'organization']), ['Content-Type: application/json']);
            $u = (string)($r['link']['webUrl'] ?? '');
            return self::allowedHost($u) ? $u : null;
        } catch (ContractSharePointException $e) {
            return null;    // the tenant may not allow organization links: fall back to the file's own address
        }
    }

    private function token(): string
    {
        if ($this->token !== null && time() < $this->tokenExp - 60) return $this->token;
        if (!self::validTenant($this->cfg['tenant']) || !self::isGuid($this->cfg['client_id'])) throw new ContractSharePointException('contracts.m365_err_not_ready');
        $url = $this->loginBase() . '/' . rawurlencode($this->cfg['tenant']) . '/oauth2/v2.0/token';
        $form = ['client_id' => $this->cfg['client_id'], 'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials'];
        if ($this->cfg['auth'] === 'certificate') {
            $form['client_assertion_type'] = 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer';
            $form['client_assertion'] = $this->assertion($url);
        } else {
            if ($this->cfg['secret'] === '') throw new ContractSharePointException('contracts.m365_err_not_ready');
            $form['client_secret'] = $this->cfg['secret'];
        }
        $r = $this->http('POST', $url, http_build_query($form), ['Content-Type: application/x-www-form-urlencoded'], false);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !is_array($j) || empty($j['access_token'])) {
            // Only Microsoft's error code (AADSTS...), never the response text.
            $code = is_array($j) && preg_match('/AADSTS\d+/', (string)($j['error_description'] ?? ''), $m) ? $m[0] : (is_array($j) ? (string)($j['error'] ?? '') : '');
            throw new ContractSharePointException('contracts.m365_err_signin', preg_replace('/[^A-Za-z0-9_]/', '', mb_substr($code, 0, 40)), $r['status']);
        }
        $this->token = (string)$j['access_token'];
        $this->tokenExp = time() + (int)($j['expires_in'] ?? 3599);
        return $this->token;
    }

    /** RS256 client assertion for certificate sign-in. */
    private function assertion(string $aud): string
    {
        $thumb = self::certThumb($this->cfg['cert_pem']);
        $key = @openssl_pkey_get_private($this->cfg['cert_key']);
        if (!$thumb || !$key) throw new ContractSharePointException('contracts.m365_err_not_ready');
        $b64 = fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $now = time();
        $in = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'x5t' => $b64($thumb)])) . '.'
            . $b64(json_encode(['aud' => $aud, 'iss' => $this->cfg['client_id'], 'sub' => $this->cfg['client_id'],
                                'jti' => bin2hex(random_bytes(16)), 'nbf' => $now - 60, 'iat' => $now, 'exp' => $now + 600]));
        if (!openssl_sign($in, $sig, $key, OPENSSL_ALGO_SHA256)) throw new ContractSharePointException('contracts.m365_err_not_ready');
        return $in . '.' . $b64($sig);
    }

    private function json(string $method, string $url, ?string $body = null, array $headers = []): array
    {
        $r = $this->http($method, $url, $body, $headers);
        if ($r['status'] < 200 || $r['status'] > 299) $this->fail($r);
        $j = json_decode($r['body'], true);
        if (!is_array($j)) throw new ContractSharePointException('contracts.m365_err_graph', 'json', $r['status']);
        return $j;
    }

    /** @return never */
    private function fail(array $r): void
    {
        $j = json_decode($r['body'], true);
        $code = is_array($j) ? (string)($j['error']['code'] ?? '') : '';
        $key = match (true) {
            $r['status'] === 401, $r['status'] === 403 => 'contracts.m365_err_denied',
            $r['status'] === 404 => 'contracts.m365_err_missing',
            $r['status'] === 423 => 'contracts.m365_err_locked_file',
            $r['status'] === 0 => 'contracts.m365_err_network',
            default => 'contracts.m365_err_graph',
        };
        throw new ContractSharePointException($key, preg_replace('/[^A-Za-z0-9_.]/', '', mb_substr($code, 0, 60)) ?: (string)$r['status'], $r['status']);
    }

    private function http(string $method, string $url, ?string $body, array $headers, bool $auth = true): array
    {
        if (!self::allowedHost($url)) throw new ContractSharePointException('contracts.m365_err_graph', 'host');
        if ($auth) $headers[] = 'Authorization: Bearer ' . $this->token();
        $headers[] = 'Accept: application/json';
        $rh = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout),
            CURLOPT_PROTOCOLS => self::mockBase() ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$rh) {
                $p = strpos($line, ':');
                if ($p !== false) $rh[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                return strlen($line);
            },
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        elseif ($method === 'POST' || $method === 'PUT') curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        $out = curl_exec($ch);
        $status = $out === false ? 0 : (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        unset($ch);
        return ['status' => $status, 'headers' => $rh, 'body' => $out === false ? '' : (string)$out];
    }

    // -------------------------------------------------------------- helpers

    /**
     * Tests only: a mock Graph at http://127.0.0.1:<port>, named in a file
     * that root owns and nobody else can write (the web server cannot create
     * it). Never set in production.
     */
    private static function mockBase(): ?string
    {
        clearstatcache(true, self::MOCK_FILE);
        if (!@is_file(self::MOCK_FILE) || @fileowner(self::MOCK_FILE) !== 0 || (@fileperms(self::MOCK_FILE) & 0022)) return null;
        $u = trim((string)@file_get_contents(self::MOCK_FILE));
        return preg_match('#^http://127\.0\.0\.1:\d{2,5}$#', $u) ? $u : null;
    }

    private function loginBase(): string { return ($m = self::mockBase()) ? $m . '/login' : self::LOGIN; }
    private function graphBase(): string { return ($m = self::mockBase()) ? $m . '/graph/v1.0' : self::GRAPH; }

    public static function allowedHost(string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return false;
        $host = strtolower($p['host']);
        $scheme = strtolower($p['scheme'] ?? '');
        if ($m = self::mockBase()) {
            $mp = parse_url($m);
            return $scheme === 'http' && $host === $mp['host'] && (int)($p['port'] ?? 80) === (int)$mp['port'];
        }
        if ($scheme !== 'https' || (isset($p['port']) && (int)$p['port'] !== 443)) return false;
        return $host === 'login.microsoftonline.com' || $host === 'graph.microsoft.com'
            || (bool)preg_match('/^[a-z0-9-]+(-my)?\.sharepoint\.com$/', $host);
    }

    /** https://<tenant>.sharepoint.com[/sites/<name>|/teams/<name>] => host + path. */
    public static function parseSiteUrl(string $url): ?array
    {
        $p = parse_url($url);
        if (!is_array($p) || strtolower($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['port']) || isset($p['query']) || isset($p['fragment'])) return null;
        $host = strtolower($p['host']);
        if (!preg_match('/^[a-z0-9-]+\.sharepoint\.com$/', $host)) return null;
        $path = rtrim((string)($p['path'] ?? ''), '/');
        if ($path !== '' && !preg_match('#^/(sites|teams)/[A-Za-z0-9._-]{1,120}$#', $path)) return null;
        return ['host' => $host, 'path' => $path];
    }

    public static function isGuid(string $s): bool
    {
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s);
    }

    public static function validTenant(string $s): bool
    {
        return self::isGuid($s) || (bool)preg_match('/^(?=.{3,120}$)[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', $s);
    }

    /** SHA-1 of the certificate's DER bytes (the "x5t" Entra ID matches), or null. */
    public static function certThumb(string $pem): ?string
    {
        $x = @openssl_x509_read($pem);
        if (!$x) return null;
        if (!openssl_x509_export($x, $out)) return null;
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $out), true);
        return $der ? sha1($der, true) : null;
    }

    /** A name SharePoint accepts: no " * : < > ? / \ | # % or control characters, no leading/trailing dots or spaces. */
    public static function cleanName(string $s, int $max): string
    {
        $s = preg_replace('/[\x00-\x1f"*:<>?\/\\\\|#%~&{}]+/u', '-', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        $s = trim(mb_substr($s, 0, $max), " .-");
        return $s === '' ? 'Contract' : $s;
    }

    /** Folder path (segments split on /), each cleaned; null when it is unusable. */
    public static function cleanFolder(string $f): ?string
    {
        if ($f === '') return '';
        if (mb_strlen($f) > 200) return null;
        $segs = [];
        foreach (explode('/', $f) as $seg) {
            $seg = trim($seg);
            if ($seg === '') continue;
            if ($seg === '.' || $seg === '..') return null;
            $segs[] = self::cleanName($seg, 80);
        }
        return count($segs) > 5 ? null : implode('/', $segs);
    }

    private static function encPath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private static function utc($iso): ?string
    {
        if (!is_string($iso) || $iso === '') return null;
        $t = strtotime($iso);
        return $t ? gmdate('Y-m-d H:i:s', $t) : null;
    }
}

class ContractSharePointException extends RuntimeException
{
    public string $detail;
    public int $status;

    public function __construct(string $key, string $detail = '', int $status = 0)
    {
        parent::__construct($key);
        $this->detail = $detail;
        $this->status = $status;
    }
}
