<?php
/**
 * Which outside services does a company use, judging by its public DNS records?
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Only DNS questions are asked, never a connection to the company or the service. A record proves that somebody set the
 * service up, not that our data is there; no record proves nothing. Lookups that fail are counted, never read as "no".
 */
class FourthPartyDetector
{
    const MAX_HOSTS = 40;      // known hostnames of one vendor asked about, beside the usual names
    const MAX_EVIDENCE = 6;    // records kept per service
    const GIVE_UP = 8;         // unanswered lookups after which a domain is left for another day

    public int $lookups = 0;
    public int $failures = 0;
    public bool $complete = true;   // the main domain answered
    /** Domains that answered every question. */
    public array $clean = [];
    /** Answered questions: ["MX example.com" => true]. */
    public array $answered = [];
    private int $silent = 0;        // unanswered lookups of the domain in hand
    /** @var callable(string, string): ?array  (name, TXT|MX|NS|CNAME) => values, null when the lookup failed */
    private $resolve;

    public function __construct(?callable $resolve = null)
    {
        $this->resolve = $resolve ?? [self::class, 'dns'];
    }

    /** One DNS question. No such name or no such record = [], no answer = null. */
    public static function dns(string $name, string $type): ?array
    {
        $rows = @dns_get_record($name . '.', ['TXT' => DNS_TXT, 'MX' => DNS_MX, 'NS' => DNS_NS, 'CNAME' => DNS_CNAME][$type]);
        if ($rows === false) return null;
        $out = [];
        foreach ($rows as $r) {
            if (($r['type'] ?? '') === $type) $out[] = (string)($type === 'TXT' ? ($r['txt'] ?? '') : ($r['target'] ?? ''));
        }
        return $out;
    }

    /**
     * Services a company uses:
     * [service key => ['confidence' => high|medium|low, 'evidence' => [['kind', 'host', 'value'], ...]]].
     * $domains: the company's own domains. $hosts: further known hostnames of the company.
     */
    public function detect(array $domains, array $hosts = []): array
    {
        $domains = array_values(array_unique(array_filter(array_map([self::class, 'hostname'], $domains))));
        $found = $all = [];
        foreach ($domains as $i => $d) {
            $this->silent = 0;
            foreach ($this->ask($d, 'TXT') as $t) $this->readTxt($found, $d, $t);
            foreach ($this->ask('_dmarc.' . $d, 'TXT') as $t) {
                if (stripos($t, 'v=dmarc1') === 0 && preg_match_all('/mailto:[^@,;\s]+@([a-z0-9.-]+)/i', $t, $m)) {
                    foreach ($m[1] as $h) $this->add($found, 'dmarc', 'dmarc', $h, '_dmarc.' . $d);
                }
            }
            foreach ($this->ask($d, 'MX') as $h) $this->add($found, 'host', 'mx', $h, $d);
            foreach ($this->ask($d, 'NS') as $h) $this->add($found, 'host', 'ns', $h, $d);
            // A domain that answers every name with the same target says nothing about the names we guess.
            $probe = 'fp-check-' . substr(hash('sha256', $d), 0, 10) . '.' . $d;
            $any = $this->ask($probe, 'CNAME', $answered);
            if (!$answered) $any = $this->ask($probe, 'CNAME', $answered);
            if ($i === 0 && !$answered) $this->complete = false;
            if (!$answered) continue; // without this answer the guessed names prove nothing
            $all = array_merge($all, $any);
            foreach (FourthPartyCatalog::LABELS as $l) {
                foreach ($this->ask("$l.$d", 'CNAME') as $h) if (!in_array($h, $any, true)) $this->add($found, 'host', 'cname', $h, "$l.$d");
            }
            foreach (FourthPartyCatalog::SELECTORS as $s) {
                foreach ($this->ask("$s._domainkey.$d", 'CNAME') as $h) if (!in_array($h, $any, true)) $this->add($found, 'host', 'dkim', $h, "$s._domainkey.$d");
            }
            if ($i === 0 && $this->silent >= self::GIVE_UP) $this->complete = false;
            if ($this->silent === 0) $this->clean[] = $d;
        }
        $this->silent = 0;
        foreach (self::pickHosts($hosts, $domains) as $n) {
            foreach ($this->ask($n, 'CNAME') as $h) if (!in_array($h, $all, true)) $this->add($found, 'host', 'cname', $h, $n);
        }
        return self::judge($found, $domains);
    }

    /** Values of a record. $answered tells "there is none" from "nobody answered". */
    private function ask(string $name, string $type, ?bool &$answered = null): array
    {
        $answered = false;
        if ($this->silent >= self::GIVE_UP) return [];
        $this->lookups++;
        $r = ($this->resolve)($name, $type);
        $answered = $r !== null;
        if ($answered) $this->answered["$type $name"] = true;
        else { $this->failures++; $this->silent++; }
        return array_map(fn($v) => $type === 'TXT' ? trim((string)$v) : strtolower(rtrim(trim((string)$v), '.')), $r ?? []);
    }

    private function readTxt(array &$found, string $d, string $t): void
    {
        if (stripos($t, 'v=spf1') === 0) {
            if (preg_match_all('/(?:\b(?:include|a|mx|exists):|\bredirect=)([a-z0-9._%{}-]+)/i', $t, $m)) {
                foreach ($m[1] as $h) $this->add($found, 'spf', 'spf', strtolower($h), $d);
            }
            return;
        }
        $key = preg_match('/^([a-z0-9][a-z0-9_.-]*?)\.?\s*[=:]/i', $t, $m) ? strtolower($m[1]) : '';
        $low = strtolower($t);
        foreach (FourthPartyCatalog::SERVICES as $k => $s) {
            foreach (['txt', 'weak'] as $f) {
                foreach ($s[$f] ?? [] as $x) {
                    // "name*": the record starts with it and goes on with a value of the customer.
                    if (str_ends_with($x, '*') ? str_starts_with($low, rtrim($x, '*')) : $x === $key) $this->note($found, $k, $f, $d, rtrim($x, '*-_'));
                }
            }
        }
    }

    /** A record that points to $h: note every service that owns it, by the longest matching name only. */
    private function add(array &$found, string $field, string $kind, string $h, string $at): void
    {
        $h = strtolower(rtrim($h, '.'));
        // Amazon numbers its name servers: ns-512.awsdns-00.net
        $is = preg_replace('/\.awsdns-\d+\.(?:com|net|org|co\.uk)$/D', '.awsdns.com', $h);
        $best = 0; $hits = [];
        foreach (FourthPartyCatalog::SERVICES as $k => $s) {
            foreach ($s[$field] ?? [] as $suffix) {
                if ($is !== $suffix && !str_ends_with($is, '.' . $suffix)) continue;
                if (strlen($suffix) > $best) { $best = strlen($suffix); $hits = []; }
                if (strlen($suffix) === $best) $hits[$k] = true;
            }
        }
        foreach (array_keys($hits) as $k) $this->note($found, (string)$k, $kind, $at, $h);
    }

    private function note(array &$found, string $key, string $kind, string $host, string $value): void
    {
        // The value of a verification record is left out: only its name matters.
        $found[$key]["$kind|$host|$value"] = ['kind' => $kind === 'weak' ? 'txt' : $kind, 'host' => mb_substr($host, 0, 253), 'value' => mb_substr($value, 0, 253), 'weak' => $kind === 'weak'];
    }

    /** Confidence per service; a company's own services are left out. */
    private static function judge(array $found, array $domains): array
    {
        $out = [];
        foreach ($found as $k => $ev) {
            $s = FourthPartyCatalog::SERVICES[$k];
            $own = array_filter([$s[1], ...array_filter($s['also'] ?? [], fn($a) => str_contains($a, '.')), ...($s['host'] ?? [])]);
            foreach ($domains as $d) foreach ($own as $o) if ($d === $o || str_ends_with($o, '.' . $d) || str_ends_with($d, '.' . $o)) continue 3;
            $kinds = array_unique(array_map(fn($e) => $e['kind'], array_filter($ev, fn($e) => !$e['weak'])));
            $inUse = array_intersect($kinds, ['cname', 'mx', 'ns']);
            $order = ['mx' => 0, 'cname' => 1, 'ns' => 2, 'dkim' => 3, 'spf' => 4, 'txt' => 5, 'dmarc' => 6];
            usort($ev, fn($a, $b) => $order[$a['kind']] <=> $order[$b['kind']] ?: strcmp($a['host'] . $a['value'], $b['host'] . $b['value']));
            $out[$k] = [
                'confidence' => $inUse || count($kinds) > 1 ? 'high' : ($kinds ? 'medium' : 'low'),
                'evidence' => array_map(fn($e) => ['kind' => $e['kind'], 'host' => $e['host'], 'value' => $e['value']], array_slice($ev, 0, self::MAX_EVIDENCE)),
            ];
        }
        ksort($out);
        return $out;
    }

    /** Known hostnames worth a question: the usual names, below another level (support.eu.example.com). */
    private static function pickHosts(array $hosts, array $domains): array
    {
        $asked = []; $labels = array_flip(FourthPartyCatalog::LABELS);
        foreach ($domains as $d) foreach (FourthPartyCatalog::LABELS as $l) $asked["$l.$d"] = true;
        $out = [];
        foreach ($hosts as $h) {
            $h = self::hostname((string)$h);
            if ($h !== '' && isset($labels[strstr($h, '.', true)]) && !isset($asked[$h])) $out[$h] = strlen($h);
        }
        asort($out);
        return array_slice(array_map('strval', array_keys($out)), 0, self::MAX_HOSTS);
    }

    /** A plain host name, or '' when it is not one. */
    public static function hostname(string $h): string
    {
        $h = normalizeVendorDomain($h);
        if ($h !== '' && function_exists('idn_to_ascii')) $h = (string)idn_to_ascii($h);
        return strlen($h) <= 200 && preg_match('/^(?:[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/D', $h) ? $h : '';
    }
}
