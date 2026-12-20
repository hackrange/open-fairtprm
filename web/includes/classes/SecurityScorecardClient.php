<?php
require_once __DIR__ . '/SrsRatingClient.php';

/**
 * SecurityScorecard API client: one company's score, grade, factor scores and issue summary.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * API reference: https://securityscorecard.readme.io/reference . Header "Authorization: Token <key>". Scores run
 * from 0 to 100 with a letter grade. A company must be in one of the account's portfolios before its scorecard can
 * be read; this client adds it to the configured portfolio only when the admin allowed that, and removes what it
 * added only when the admin allowed that too (see SrsRatingClient).
 * SecurityScorecard is a trademark of SecurityScorecard, Inc. FairTPRM is not associated with SecurityScorecard.
 */
class SecurityScorecardClient extends SrsRatingClient
{
    private const API = 'https://api.securityscorecard.io';
    private const MAX_RISKS = 200;

    protected function prefix(): string { return 'securityscorecard'; }
    protected function product(): string { return 'SecurityScorecard'; }
    protected function hasCredentials(): bool { return ($this->cfg['api_token'] ?? '') !== ''; }

    private function call(string $method, string $path): array
    {
        return $this->http($method, self::API . $path, ['Authorization: Token ' . ($this->cfg['api_token'] ?? '')]);
    }

    /** The portfolio companies are added to and removed from, or '' when none is set. */
    private function portfolio(): string
    {
        $p = (string)($this->cfg['portfolio_id'] ?? '');
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $p) ? $p : '';
    }

    public function testConnection(): array
    {
        if (!$this->enabled) return ['success' => false, 'message' => 'SecurityScorecard integration is disabled'];
        if (!$this->hasCredentials()) return ['success' => false, 'message' => 'API token is not configured'];
        [$st, $j] = $this->call('GET', '/portfolios');
        return $st === 200 ? ['success' => true, 'message' => 'Connection successful'] : ['success' => false, 'message' => $this->reason($st, $j)];
    }

    private function company(string $host): ?array
    {
        [$st, $j] = $this->call('GET', '/companies/' . rawurlencode($host));
        if ($st === 200 && is_array($j) && isset($j['score']) && is_numeric($j['score'])) return $j;
        if ($st !== 200) $this->lastError = $this->reason($st, $j);
        return null;
    }

    private function inPortfolio(string $method, string $host): bool
    {
        [$st, $j] = $this->call($method, '/portfolios/' . $this->portfolio() . '/companies/' . rawurlencode($host));
        if ($st >= 200 && $st < 300) return true;
        $this->lastError = $this->reason($st, $j);
        return false;
    }

    /** Factor scores and the issue types behind them. Not fatal when the license lacks factors. */
    private function factors(string $host): array
    {
        $counts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
        [$st, $j] = $this->call('GET', '/companies/' . rawurlencode($host) . '/factors');
        $cats = [];
        $risks = [];
        foreach (($st === 200 ? (array)($j['entries'] ?? []) : []) as $f) {
            if (!is_array($f)) continue;
            $factor = (string)($f['name'] ?? '');
            if ($factor !== '' && isset($f['score']) && is_numeric($f['score'])) $cats[$factor] = (int)$f['score'];
            foreach ((array)($f['issue_summary'] ?? []) as $i) {
                $sev = is_array($i) ? (string)($i['severity'] ?? '') : '';
                if (!isset($counts[$sev]) || (int)($i['count'] ?? 0) < 1) continue;   // "positive" signals are not risks
                $counts[$sev] += (int)$i['count'];
                if (count($risks) < self::MAX_RISKS) {
                    $type = (string)($i['type'] ?? '');
                    $risks[] = self::risk($type, ucfirst(str_replace('_', ' ', $type)), $factor, $sev, '', (int)$i['count'] . ' finding(s)', null);
                }
            }
        }
        return [$counts, $risks, $cats];
    }

    public function scoreVendor(string $hostname, ?string $vendorName = null, bool $fetchDomains = false): ?array
    {
        if (!$this->isConfigured()) return $this->fail('SecurityScorecard integration is not configured');
        $host = self::host($hostname);
        if ($host === '') return $this->fail('Not a valid domain: ' . mb_substr($hostname, 0, 100));

        $c = $this->company($host);
        $added = false;
        if ($c === null) {
            if (!$this->autoMonitor) return $this->fail($this->notMonitored($host));
            if ($this->portfolio() === '') return $this->fail('Set the SecurityScorecard portfolio ID that companies are added to.');
            if (!$this->inPortfolio('PUT', $host)) return $this->fail('SecurityScorecard did not add ' . $host . ' to the portfolio. ' . $this->lastError);
            $added = true;
            $c = $this->company($host);
            if ($c === null) {
                if ($this->allowUnmonitor) $this->inPortfolio('DELETE', $host);
                return $this->fail('SecurityScorecard has no score for ' . $host . ' yet. Try again later.');
            }
        }
        [$counts, $risks, $cats] = $this->factors($host);
        if ($added && $this->allowUnmonitor) $this->inPortfolio('DELETE', $host);
        $grade = in_array((string)($c['grade'] ?? ''), ['A', 'B', 'C', 'D', 'F'], true) ? (string)$c['grade'] : 'F';
        return $this->result((int)round((float)$c['score']), $grade, !$added, $counts, $risks, $cats, (string)($c['name'] ?? $host));
    }
}
