<?php
require_once __DIR__ . '/SrsRatingClient.php';

/**
 * Black Kite API v2 client: one monitored company's cyber rating, grade and finding counts.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * API reference: https://app.blackkitetech.com/ApiDocs/v2/swagger/ . OAuth 2 client credentials; the access token
 * is fetched once per request run. The cyber rating runs from 0 to 100 with a letter grade. Scores exist only for
 * companies the account monitors: this client starts monitoring a company only when the admin allowed that (it
 * needs an ecosystem and uses a license), and removes what it added only when the admin allowed that too. Black
 * Kite does not hand a license back when a company is removed (see SrsRatingClient for the rules).
 * Black Kite is a trademark of Black Kite, Inc. FairTPRM is not associated with Black Kite.
 */
class BlackKiteClient extends SrsRatingClient
{
    private const API = 'https://app.blackkitetech.com/api/v2';
    private const LICENSES = ['ContinuousAnnual', 'Continuous60day', 'Inventory-only'];

    private ?string $token = null;

    protected function prefix(): string { return 'blackkite'; }
    protected function product(): string { return 'Black Kite'; }

    protected function hasCredentials(): bool
    {
        return ($this->cfg['client_id'] ?? '') !== '' && ($this->cfg['client_secret'] ?? '') !== '';
    }

    private function ecosystem(): int
    {
        return max(0, (int)($this->cfg['ecosystem_id'] ?? 0));
    }

    private function token(): ?string
    {
        if ($this->token !== null) return $this->token;
        [$st, $j] = $this->http('POST', self::API . '/oauth/token', ['Content-Type: application/json'], json_encode([
            'grant_type' => 'client_credentials', 'client_id' => (string)$this->cfg['client_id'], 'client_secret' => (string)$this->cfg['client_secret']]));
        if ($st !== 200 || !is_string($j['access_token'] ?? null) || $j['access_token'] === '') {
            $this->lastError = $this->reason($st, $j);
            return null;
        }
        return $this->token = $j['access_token'];
    }

    private function call(string $method, string $path, array $query = [], ?array $json = null): array
    {
        $t = $this->token();
        if ($t === null) return [0, null, ''];
        $headers = ['Authorization: Bearer ' . $t];
        if ($json !== null) $headers[] = 'Content-Type: application/json';
        return $this->http($method, self::API . $path . ($query ? '?' . http_build_query($query) : ''), $headers,
                           $json !== null ? json_encode($json) : null);
    }

    public function testConnection(): array
    {
        if (!$this->enabled) return ['success' => false, 'message' => 'Black Kite integration is disabled'];
        if (!$this->hasCredentials()) return ['success' => false, 'message' => 'Client ID and client secret are not configured'];
        [$st, $j] = $this->call('GET', '/status');
        if ($st === 200 && !empty($j['IsValid'])) return ['success' => true, 'message' => 'Connection successful'];
        return ['success' => false, 'message' => $this->reason($st, $j)];
    }

    /** The monitored company whose main domain is $host: [id, name], or null. */
    private function find(string $host): ?array
    {
        [$st, $j] = $this->call('POST', '/companies/search', [], ['GenericSearchText' => $host]);
        $key = is_array($j) ? (string)($j['Key'] ?? '') : '';
        if ($st !== 200 || !preg_match('/^[A-Za-z0-9-]{8,64}$/', $key)) { $this->lastError = $this->reason($st, $j); return null; }
        [$st, $j] = $this->call('GET', '/companies', ['key' => $key, 'page_size' => 50]);
        if ($st !== 200) { $this->lastError = $this->reason($st, $j); return null; }
        $eco = $this->ecosystem();
        $hit = null;
        foreach ((array)$j as $c) {
            if (!is_array($c) || strtolower((string)($c['MainDomainValue'] ?? '')) !== $host || (int)($c['Id'] ?? 0) < 1) continue;
            // Prefer the copy in the configured ecosystem when the account monitors the domain in several.
            if ($hit === null || ($eco > 0 && (int)($c['EcosystemId'] ?? 0) === $eco)) $hit = [(int)$c['Id'], (string)($c['Name'] ?? $host)];
        }
        $this->lastError = null;
        return $hit;
    }

    private function monitor(string $host): ?int
    {
        $lic = in_array($this->cfg['license_type'] ?? '', self::LICENSES, true) ? $this->cfg['license_type'] : '';
        if ($this->ecosystem() < 1 || $lic === '') {
            $this->lastError = 'Set the Black Kite ecosystem ID and license type that new companies are added with.';
            return null;
        }
        [$st, $j] = $this->call('POST', '/companies', [], ['MainDomainValue' => $host, 'EcosystemId' => $this->ecosystem(), 'LicenseType' => $lic]);
        if ($st === 200 && (int)($j['CompanyId'] ?? 0) > 0) return (int)$j['CompanyId'];
        $this->lastError = 'Black Kite did not start monitoring ' . $host . '. ' . $this->reason($st, $j);
        return null;
    }

    private function remove(int $id): bool
    {
        [$st] = $this->call('DELETE', '/companies/' . $id, $this->ecosystem() > 0 ? ['EcosystemId' => $this->ecosystem()] : []);
        return $st === 200;
    }

    public function scoreVendor(string $hostname, ?string $vendorName = null, bool $fetchDomains = false): ?array
    {
        if (!$this->isConfigured()) return $this->fail('Black Kite integration is not configured');
        $host = self::host($hostname);
        if ($host === '') return $this->fail('Not a valid domain: ' . mb_substr($hostname, 0, 100));
        if ($this->token() === null) return null;

        $found = $this->find($host);
        if ($found === null && $this->lastError !== null) return null;
        $added = false;
        if ($found === null) {
            if (!$this->autoMonitor) return $this->fail($this->notMonitored($host));
            $id = $this->monitor($host);
            if ($id === null) return null;
            $added = true;
            $found = [$id, $vendorName ?: $host];
        }
        [$id, $name] = $found;

        [$st, $j] = $this->call('GET', '/companies/' . $id . '/summary');
        $tech = is_array($j) ? ($j['TechnicalSummary'] ?? null) : null;
        if ($st !== 200 || !is_array($tech) || !is_numeric($tech['CyberRating'] ?? null)) {
            // A company added a moment ago is still being scanned. It is left in place so the next run finds its score.
            return $this->fail($added ? 'Black Kite started monitoring ' . $host . '. The first scan takes a while; score it again later.'
                                      : 'Black Kite has no rating for ' . $host . '. ' . $this->reason($st, $j));
        }
        $counts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
        [$st, $s] = $this->call('GET', '/companies/' . $id . '/findings/stats');
        if ($st === 200 && is_array($s)) {
            foreach (['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $k => $p) $counts[$k] = (int)($s[$p . '_Failed'] ?? 0);
        }
        $cats = [];
        foreach (['SafeGuard', 'Reputation', 'Resiliency', 'Privacy'] as $c) {
            $v = $tech[$c] ?? null;
            $n = is_array($v) ? ($v['Rating'] ?? $v['CyberRating'] ?? null) : $v;
            if (is_numeric($n)) $cats[$c] = (int)round((float)$n);
        }
        if ($added && $this->allowUnmonitor) $this->remove($id);
        $grade = strtoupper(substr((string)($tech['GradeLetter'] ?? ''), 0, 1));
        return $this->result((int)round((float)$tech['CyberRating']), in_array($grade, ['A', 'B', 'C', 'D', 'F'], true) ? $grade : 'F',
                             !$added, $counts, [], $cats, $name);
    }
}
