<?php
/**
 * PublicRegistries: vendors looked up in public certification registries (today: the FedRAMP Marketplace).
 *
 * The whole published list is downloaded once a day and compared here, so no vendor name leaves this server. A match
 * is only a suggestion until Cyber TPRM or an administrator confirms it. Nothing here is a certificate on file: no
 * score, FAIR figure or document reads these tables.
 *
 * Author: Tim Rice
 */
final class PublicRegistries
{
    public const FEDRAMP_URL = 'https://raw.githubusercontent.com/FedRAMP/marketplace-fedramp-gov-data/main/data.json';
    private const MAX_BYTES = 30 * 1024 * 1024;
    /** Company forms and filler words that do not tell two companies apart. */
    private const NOISE = '/\b(incorporated|inc|llc|llp|lp|ltd|limited|corporation|corp|company|co|plc|gmbh|ag|sa|bv|holdings|group|usa|us|the)\b/u';

    public function __construct(private Database $db) {}

    public static function enabled(): bool
    {
        return getAppConfig('cron_public_registries_enabled', '0') === '1';
    }

    /** Download the FedRAMP list. Only the fixed address, only public servers, no redirects, a size and a time limit. */
    public static function download(): string
    {
        $target = OutboundGuard::publicTarget(self::FEDRAMP_URL);
        if ($target === null) throw new RuntimeException('The address of the FedRAMP list does not resolve to a public server');
        $body = '';
        $ch = curl_init(self::FEDRAMP_URL);
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'FairTPRM', CURLOPT_HTTPHEADER => ['Accept: application/json, text/plain'],
            CURLOPT_WRITEFUNCTION => function ($ch, string $part) use (&$body): int {
                $body .= $part;
                return strlen($body) > self::MAX_BYTES ? 0 : strlen($part);
            },
        ] + OutboundGuard::curlOptions($target));
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (strlen($body) > self::MAX_BYTES) throw new RuntimeException('The FedRAMP list is larger than expected');
        if (!$ok || $code !== 200) throw new RuntimeException('Download failed: HTTP ' . $code . ' ' . curl_error($ch));
        return $body;
    }

    /**
     * Read a FedRAMP list into the table. The last good copy stays when the file is broken or far shorter than before.
     * An entry that is gone is kept and marked, so that a confirmed match can say so.
     * @return array{entries: int, removed: int}
     */
    public function importFedramp(string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) throw new RuntimeException('The FedRAMP list is larger than expected');
        $products = json_decode($json, true, 32)['data']['Products'] ?? null;
        if (!is_array($products)) throw new RuntimeException('The file is not a FedRAMP product list');
        $text = fn($v, int $max): string => is_scalar($v) ? mb_substr(trim(preg_replace('/[\p{C}\s]+/u', ' ', (string)$v) ?? ''), 0, $max) : '';
        $rows = [];
        foreach ($products as $p) {
            if (!is_array($p)) continue;
            $id = $text($p['id'] ?? '', 40);
            $provider = $text($p['csp'] ?? '', 255);
            if (!preg_match('/^[A-Za-z0-9_-]+$/', $id) || $provider === '') continue;
            $rows[$id] = [$id, $provider, $text($p['cso'] ?? '', 255), $text($p['status'] ?? '', 60), $text($p['impact_level'] ?? '', 40),
                self::host($text($p['website'] ?? '', 500)), preg_match('/^(\d{4}-\d{2}-\d{2})T/', $text($p['auth_date'] ?? '', 40), $m) ? $m[1] : null];
        }
        $before = (int)($this->db->fetchOne("SELECT COUNT(*) AS n FROM registry_entries WHERE registry = 'fedramp' AND listed = 1")['n'] ?? 0);
        if (!$rows || count($rows) < $before / 2) {
            throw new RuntimeException(sprintf('The new list has %d entries, the last one had %d. Kept the last one.', count($rows), $before));
        }
        $this->db->beginTransaction();
        try {
            $this->db->query("UPDATE registry_entries SET listed = 0 WHERE registry = 'fedramp'");
            foreach (array_chunk($rows, 100) as $chunk) {
                $this->db->query('INSERT INTO registry_entries (registry, external_id, provider, service, status, level, website_host, listed_on, listed) VALUES '
                    . implode(', ', array_fill(0, count($chunk), "('fedramp', ?, ?, ?, ?, ?, ?, ?, 1)"))
                    . ' ON DUPLICATE KEY UPDATE provider = VALUES(provider), service = VALUES(service), status = VALUES(status), level = VALUES(level),
                        website_host = VALUES(website_host), listed_on = VALUES(listed_on), listed = 1', array_merge(...$chunk));
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        $this->db->query("INSERT INTO app_config (config_key, config_value) VALUES ('registry_fedramp_checked_at', ?)
            ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)", [gmdate('Y-m-d H:i:s')]);
        $now = (int)$this->db->fetchOne("SELECT COUNT(*) AS n FROM registry_entries WHERE registry = 'fedramp' AND listed = 1")['n'];
        return ['entries' => $now, 'removed' => max(0, $before - $now)];
    }

    /** Host of a website address or domain, lower case and without "www."; '' when there is none. */
    public static function host(string $address): string
    {
        $address = strtolower(trim($address));
        if ($address === '') return '';
        $host = parse_url(str_contains($address, '://') ? $address : 'https://' . $address, PHP_URL_HOST);
        $host = is_string($host) ? preg_replace('/^www\./', '', rtrim($host, '.')) : '';
        return preg_match('/^(?=.{4,253}$)([a-z0-9-]+\.)+[a-z][a-z0-9-]*$/', $host) ? $host : '';
    }

    /** A company name reduced to what tells it apart: "Acme Holdings, Inc." is "acme". */
    public static function nameKey(string $name): string
    {
        $name = preg_replace('/\([^)]*\)/u', ' ', mb_strtolower($name)) ?? '';
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? '';
        $key = trim(preg_replace('/\s+/u', ' ', preg_replace(self::NOISE, ' ', $name) ?? '') ?? '');
        return mb_strlen($key) >= 2 ? $key : trim($name);
    }

    /** Why an entry may be this vendor: 'domain', 'name' or null. The same site or a part of it counts as the same domain. */
    public static function reason(string $vendorHost, string $vendorKey, array $entry): ?string
    {
        $host = (string)$entry['website_host'];
        if ($vendorHost !== '' && $host !== '' && ($host === $vendorHost || str_ends_with($host, '.' . $vendorHost) || str_ends_with($vendorHost, '.' . $host))) return 'domain';
        return $vendorKey !== '' && $vendorKey === self::nameKey((string)$entry['provider']) ? 'name' : null;
    }

    /**
     * What the vendor card shows: confirmed matches first, then open suggestions; rejected ones apart.
     * @return array{confirmed: list<array>, suggested: list<array>, rejected: list<array>, checked_at: ?string}
     */
    public function forVendor(int $vendorId, string $name, string $domain): array
    {
        $out = ['confirmed' => [], 'suggested' => [], 'rejected' => [], 'checked_at' => getAppConfig('registry_fedramp_checked_at', '') ?: null];
        $host = self::host($domain);
        $key = self::nameKey($name);
        foreach ($this->db->fetchAll('SELECT e.*, m.decision, m.seen_status, m.seen_level, m.decided_at, u.full_name AS decided_by_name
              FROM registry_entries e
              LEFT JOIN vendor_registry_matches m ON m.entry_id = e.id AND m.vendor_request_id = ?
              LEFT JOIN users u ON u.id = m.decided_by
             WHERE e.listed = 1 OR m.id IS NOT NULL ORDER BY e.provider, e.service, e.id', [$vendorId]) as $entry) {
            $entry['reason'] = self::reason($host, $key, $entry);
            $entry['changed'] = $entry['decision'] === 'confirmed' && (!$entry['listed'] || $entry['seen_status'] !== $entry['status'] || $entry['seen_level'] !== $entry['level']);
            if ($entry['decision'] !== null) $out[$entry['decision']][] = $entry;
            elseif ($entry['reason'] !== null) $out['suggested'][] = $entry;
        }
        return $out;
    }

    /**
     * Record that an entry is, or is not, this vendor; null takes the decision back. The caller has checked the role.
     * Only an entry the card shows for this vendor is accepted.
     */
    public function decide(int $vendorId, string $name, string $domain, int $entryId, ?string $decision, int $userId): bool
    {
        if ($decision !== null && !in_array($decision, ['confirmed', 'rejected'], true)) return false;
        $shown = $this->forVendor($vendorId, $name, $domain);
        $entry = array_column(array_merge($shown['confirmed'], $shown['suggested'], $shown['rejected']), null, 'id')[$entryId] ?? null;
        if ($entry === null) return false;
        if ($decision === null) {
            $this->db->query('DELETE FROM vendor_registry_matches WHERE vendor_request_id = ? AND entry_id = ?', [$vendorId, $entryId]);
        } else {
            $this->db->query('INSERT INTO vendor_registry_matches (vendor_request_id, entry_id, decision, seen_status, seen_level, decided_by, decided_at)
                VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE decision = VALUES(decision), seen_status = VALUES(seen_status),
                seen_level = VALUES(seen_level), decided_by = VALUES(decided_by), decided_at = VALUES(decided_at)',
                [$vendorId, $entryId, $decision, $entry['status'], $entry['level'], $userId]);
        }
        Auth::recordEvent($userId, 'vendor_registry_match', 'vendor_onboarding_requests', $vendorId, [
            'old' => ['decision' => $entry['decision']],
            'new' => ['decision' => $decision, 'registry' => $entry['registry'], 'entry' => $entry['external_id'], 'provider' => $entry['provider'], 'status' => $entry['status']],
        ]);
        return true;
    }

    public static function link(array $entry): string
    {
        return 'https://www.fedramp.gov/marketplace/products/' . rawurlencode((string)$entry['external_id']) . '/';
    }
}
