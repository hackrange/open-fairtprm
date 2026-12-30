<?php
/**
 * Finds the subprocessor (fourth party) that is already on record for a company, so that none is created twice.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The same domain is the same company. Without that, the same name is the same company when legal forms are left out
 * ("Skilljar, Inc." = "Skilljar"), unless both have a domain and the domains differ.
 */
class SubprocessorMatcher
{
    /** @var array<int, array{id: int, name: string, key: string, domain: string}> */
    private array $rows = [];

    public function __construct(array $rows)
    {
        foreach ($rows as $r) $this->remember((int)$r['id'], (string)$r['subprocessor_name'], (string)($r['subprocessor_domain'] ?? ''));
    }

    public static function load(Database $db): self
    {
        return new self($db->fetchAll('SELECT id, subprocessor_name, subprocessor_domain FROM vendor_subprocessors ORDER BY id'));
    }

    /** Run $work while nobody else adds subprocessors, so that two people never create the same one. */
    public static function alone(Database $db, callable $work): mixed
    {
        $lock = 'subprocessors:' . substr(hash('sha256', (string)$db->fetchOne('SELECT DATABASE() d')['d']), 0, 20);
        if ((int)($db->fetchOne('SELECT GET_LOCK(:l, 10) g', [':l' => $lock])['g'] ?? 0) !== 1) throw new RuntimeException('Subprocessors are being changed by someone else');
        try {
            return $work();
        } finally {
            $db->fetchOne('SELECT RELEASE_LOCK(:l) r', [':l' => $lock]);
        }
    }

    public function remember(int $id, string $name, string $domain): void
    {
        $this->rows[$id] = ['id' => $id, 'name' => $name, 'key' => self::nameKey($name), 'domain' => normalizeVendorDomain($domain)];
    }

    public function name(int $id): string
    {
        return $this->rows[$id]['name'] ?? '';
    }

    /** A name without legal form, punctuation and case. Text in brackets counts: "Acme (Maps)" is not "Acme". */
    public static function nameKey(string $name): string
    {
        $n = mb_strtolower(trim($name));
        $n = preg_replace('/[.\'’]/u', '', $n);
        $n = trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', $n));
        $legal = 'inc|incorporated|llc|ltd|limited|corp|corporation|co|company|gmbh|plc|bv|nv|sa|sas|sarl|srl|spa|ag|ab|as|oy|kk|pty|pte|pvt|lp|llp';
        while (preg_match('/^(.+) (?:' . $legal . ')$/u', $n, $m)) $n = $m[1];
        return $n !== '' ? $n : mb_strtolower(trim($name));
    }

    /** Is this the same name, legal form aside? */
    public function sameName(int $id, string $name): bool
    {
        return ($this->rows[$id]['key'] ?? '') === self::nameKey($name);
    }

    /** The subprocessor for a name and a domain, or 0. */
    public function find(string $name, string $domain = ''): int
    {
        $key = self::nameKey($name);
        $domain = normalizeVendorDomain($domain);
        $byDomain = $byCompany = $byName = 0;
        $label = self::label($domain);
        foreach ($this->rows as $r) {
            $sameName = $key !== '' && $r['key'] === $key;
            if ($domain !== '' && $r['domain'] === $domain) {
                if ($sameName) return $r['id'];
                // Several products of one company share its domain: the company itself ("Acme" for acme.com) before them.
                if ($r['key'] === $label) $byCompany = $byCompany ?: $r['id'];
                $byDomain = $byDomain ?: $r['id'];
            } elseif ($sameName && ($domain === '' || $r['domain'] === '')) {
                $byName = $byName ?: $r['id'];
            }
        }
        return $byCompany ?: $byDomain ?: $byName;
    }

    /** "acme" of acme.com, acme.co.uk and cloud.acme.com. */
    private static function label(string $domain): string
    {
        $p = explode('.', $domain);
        array_pop($p);
        if (count($p) > 1 && strlen((string)end($p)) <= 3) array_pop($p);
        return (string)end($p);
    }

    /** Every subprocessor that is this service or its company, the closest first. */
    public function forService(string $serviceKey): array
    {
        $s = FourthPartyCatalog::SERVICES[$serviceKey] ?? null;
        if (!$s) return [];
        $domains = [$s[1] => 0]; $names = [self::nameKey($s[0]) => 0];
        foreach ($s['also'] ?? [] as $i => $a) {
            if (str_contains($a, '.')) $domains += [$a => 10 + $i];
            else $names += [self::nameKey($a) => 10 + $i];
        }
        $hits = [];
        foreach ($this->rows as $r) {
            $d = $domains[$r['domain']] ?? null;
            $n = $names[$r['key']] ?? null;
            // Another domain: the same company only when it has the very name of the service.
            if ($d === null && ($n === null || ($r['domain'] !== '' && $n !== 0))) continue;
            // The service itself (its own domain or name) before the company behind it.
            $hits[$r['id']] = 1000 * min($d ?? 100, $n ?? 100) + ($d ?? 100) + ($n ?? 100);
        }
        asort($hits);
        return array_keys($hits);
    }
}
