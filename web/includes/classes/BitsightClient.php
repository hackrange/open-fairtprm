<?php
require_once __DIR__ . '/SrsRatingClient.php';

/**
 * Bitsight API client: one company's security rating, risk vector grades and findings.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * API reference: https://bitsight.stoplight.io/docs/v1-schema . HTTP Basic, the API token as the user name and an
 * empty password. Ratings run from 250 to 900. Flow: search the company by domain, read its details, count its
 * findings by severity. A company the account cannot read is subscribed only when the admin allowed it, and a
 * subscription this client added is removed only when the admin allowed that too (see SrsRatingClient).
 * Bitsight is a trademark of BitSight Technologies, Inc. FairTPRM is not associated with Bitsight.
 */
class BitsightClient extends SrsRatingClient
{
    private const API = 'https://api.bitsighttech.com/ratings/v1';
    private const MAX_RISKS = 100;
    // Bitsight severity runs 1 to 10: minor below 4, moderate below 7, material below 9, severe from 9.
    private const BANDS = ['critical' => [9, null], 'high' => [7, 9], 'medium' => [4, 7], 'low' => [null, 4]];

    protected function prefix(): string { return 'bitsight'; }
    protected function product(): string { return 'Bitsight'; }
    protected function hasCredentials(): bool { return ($this->cfg['api_token'] ?? '') !== ''; }

    private function call(string $method, string $path, array $query = [], ?array $json = null): array
    {
        $headers = ['Authorization: Basic ' . base64_encode(($this->cfg['api_token'] ?? '') . ':')];
        if ($json !== null) $headers[] = 'Content-Type: application/json';
        return $this->http($method, self::API . $path . ($query ? '?' . http_build_query($query) : ''), $headers,
                           $json !== null ? json_encode($json) : null);
    }

    public function testConnection(): array
    {
        if (!$this->enabled) return ['success' => false, 'message' => 'Bitsight integration is disabled'];
        if (!$this->hasCredentials()) return ['success' => false, 'message' => 'API token is not configured'];
        [$st, $j] = $this->call('GET', '/companies/search', ['domain' => 'example.com', 'limit' => 1]);
        return $st === 200 ? ['success' => true, 'message' => 'Connection successful'] : ['success' => false, 'message' => $this->reason($st, $j)];
    }

    /** The GUID Bitsight lists first for a domain; an exact primary domain match wins. */
    private function findGuid(string $host): ?string
    {
        [$st, $j] = $this->call('GET', '/companies/search', ['domain' => $host, 'limit' => 10]);
        if ($st !== 200) { $this->lastError = $this->reason($st, $j); return null; }
        $rows = array_values(array_filter((array)($j['results'] ?? []), fn($r) => is_array($r) && self::guid($r['guid'] ?? '') !== ''));
        if (!$rows) { $this->lastError = 'Bitsight has no company for ' . $host; return null; }
        foreach ($rows as $r) if (strtolower((string)($r['primary_domain'] ?? '')) === $host) return self::guid($r['guid']);
        return self::guid($rows[0]['guid']);
    }

    private static function guid($v): string
    {
        return is_string($v) && preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', $v) ? strtolower($v) : '';
    }

    /** Company details, or null when the account may not read them or no rating is published. */
    private function details(string $guid): ?array
    {
        [$st, $j] = $this->call('GET', '/companies/' . $guid);
        if ($st === 200 && is_array($j) && isset($j['rating']) && is_numeric($j['rating'])) return $j;
        if ($st !== 200) $this->lastError = $this->reason($st, $j);
        return null;
    }

    private function subscribe(string $guid): bool
    {
        $type = preg_match('/^[a-z0-9_-]{1,60}$/', $this->cfg['subscription_type'] ?? '') ? $this->cfg['subscription_type'] : 'continuous_monitoring';
        [$st, $j] = $this->call('POST', '/subscriptions/', [], [$type => ['companies' => [['guid' => $guid]]]]);
        if ($st >= 200 && $st < 300) return true;
        $this->lastError = 'Bitsight did not add the subscription. ' . $this->reason($st, $j);
        return false;
    }

    private function unsubscribe(string $guid): bool
    {
        [$st] = $this->call('POST', '/subscriptions/bulk', [], ['delete' => [['guid' => $guid]]]);
        return $st >= 200 && $st < 300;
    }

    /** Findings that affect the rating, counted per severity band. Not fatal when the license lacks findings. */
    private function findings(string $guid): array
    {
        $counts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
        foreach (self::BANDS as $sev => [$from, $below]) {
            $q = ['limit' => 1, 'affects_rating' => 'true'];
            if ($from !== null) $q['severity_gte'] = $from;
            if ($below !== null) $q['severity_lt'] = $below;
            [$st, $j] = $this->call('GET', '/companies/' . $guid . '/findings', $q);
            if ($st !== 200) return [$counts, []];
            $counts[$sev] = (int)($j['count'] ?? 0);
        }
        [$st, $j] = $this->call('GET', '/companies/' . $guid . '/findings', ['limit' => self::MAX_RISKS, 'affects_rating' => 'true', 'sort' => '-severity']);
        $risks = [];
        foreach (($st === 200 ? (array)($j['results'] ?? []) : []) as $f) {
            if (!is_array($f)) continue;
            $n = (float)($f['severity'] ?? 0);
            $sev = $n >= 9 ? 'critical' : ($n >= 7 ? 'high' : ($n >= 4 ? 'medium' : 'low'));
            $hosts = [];
            foreach ((array)($f['assets'] ?? []) as $a) if (is_array($a) && !empty($a['asset'])) $hosts[] = (string)$a['asset'];
            $label = (string)($f['risk_vector_label'] ?? $f['risk_vector'] ?? '');
            $risks[] = self::risk((string)($f['temporary_id'] ?? $f['evidence_key'] ?? ''), $label, (string)($f['risk_category'] ?? ''), $sev,
                                  implode(', ', array_slice($hosts, 0, 10)), (string)($f['evidence_key'] ?? ''), self::when($f['first_seen'] ?? null));
        }
        return [$counts, $risks];
    }

    public function scoreVendor(string $hostname, ?string $vendorName = null, bool $fetchDomains = false): ?array
    {
        if (!$this->isConfigured()) return $this->fail('Bitsight integration is not configured');
        $host = self::host($hostname);
        if ($host === '') return $this->fail('Not a valid domain: ' . mb_substr($hostname, 0, 100));
        $guid = $this->findGuid($host);
        if ($guid === null) return null;

        $d = $this->details($guid);
        $added = false;
        if ($d === null) {
            if (!$this->autoMonitor) return $this->fail($this->notMonitored($host));
            if (!$this->subscribe($guid)) return null;
            $added = true;
            $d = $this->details($guid);
            if ($d === null) {
                if ($this->allowUnmonitor) $this->unsubscribe($guid);
                return $this->fail('Bitsight has no rating for ' . $host . ' yet. Try again later.');
            }
        }
        [$counts, $risks] = $this->findings($guid);
        $cats = [];
        foreach ((array)($d['rating_details'] ?? []) as $slug => $v) {
            if (is_array($v) && isset($v['rating']) && is_numeric($v['rating'])) $cats[(string)($v['name'] ?? $slug)] = (int)$v['rating'];
        }
        if ($added && $this->allowUnmonitor) $this->unsubscribe($guid);
        $score = (int)$d['rating'];
        // Bitsight publishes no overall letter grade; SRSService grades the number against the configured thresholds.
        $grade = $score >= 740 ? 'A' : ($score >= 640 ? 'C' : 'F');
        return $this->result($score, $grade, !$added, $counts, $risks, $cats, (string)($d['name'] ?? $host));
    }
}
