<?php
// ContractSharePoint: Microsoft Graph calls: site, drives, folders, uploads, items, links, token and HTTP. A trait of
// ContractSharePoint: methods only; its constants and properties stay on the class.

trait ContractSharePointGraph
{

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
}
