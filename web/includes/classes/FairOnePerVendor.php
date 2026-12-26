<?php
/**
 * FairOnePerVendor: a vendor has one FAIR analysis. Finds the one it has, and the vendors that still have several.
 *
 * Two analyses belong to one vendor when they lead to the same vendor on file, by name or by a domain that only this
 * vendor uses. For vendors that are not on file the name decides, then the domain.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairOnePerVendor
{
    private const LOCK = 'fair_one_per_vendor';
    /** @var array{name:array<string,int>,domain:array<string,int[]>}|null */
    private ?array $onFile = null;

    public function __construct(private Database $db, private Encryption $encryption) {}

    /** Look and save as one step: two people starting the same vendor at once end up with one analysis. */
    public function lock(): void
    {
        if (!$this->tryLock()) throw new RuntimeException('Another analysis is being saved');
    }

    public function tryLock(): bool
    {
        return (int)($this->db->fetchOne("SELECT GET_LOCK('" . self::LOCK . "', 10) AS ok")['ok'] ?? 0) === 1;
    }

    public function unlock(): void
    {
        $this->db->fetchOne("SELECT RELEASE_LOCK('" . self::LOCK . "') AS ok");
    }

    private static function name(?string $v): string { return mb_strtolower(trim((string)$v)); }

    private static function domain(?string $v): string { return trim((string)$v) === '' ? '' : mb_strtolower(normalizeVendorDomain((string)$v)); }

    /** The vendor on file an analysis belongs to, or null. */
    private function vendorOf(string $name, string $domain): ?int
    {
        if ($this->onFile === null) {
            $this->onFile = ['name' => [], 'domain' => []];
            // Of two records with one name the one in use counts: it comes last
            foreach ($this->db->fetchAll("SELECT id, vendor_name, vendor_domain FROM vendor_onboarding_requests ORDER BY (status IN ('inactive', 'rejected')) DESC, updated_at, id") as $v) {
                if (($n = self::name($v['vendor_name'])) !== '') $this->onFile['name'][$n] = (int)$v['id'];
                if (($d = self::domain($v['vendor_domain'])) !== '') $this->onFile['domain'][$d][$n] = (int)$v['id'];
            }
        }
        if (isset($this->onFile['name'][$name])) return $this->onFile['name'][$name];
        $by = $domain === '' ? [] : ($this->onFile['domain'][$domain] ?? []);
        return count($by) === 1 ? reset($by) : null;
    }

    /** @return array<int,array<int,array>> the analyses of each vendor, the one that counts first */
    private function perVendor(): array
    {
        $groups = []; $at = []; $next = 0;
        foreach ($this->db->fetchAll("SELECT r.id, r.user_id, r.vendor_name, r.vendor_domain, r.status, r.completed_at, r.updated_at, u.full_name AS author
               FROM tprm_results r LEFT JOIN users u ON u.id = r.user_id
              ORDER BY (r.status = 'completed') DESC, (r.completed_at IS NOT NULL) DESC, COALESCE(r.completed_at, r.updated_at) DESC, r.id DESC") as $r) {
            $keys = $this->keys((string)$r['vendor_name'], (string)$r['vendor_domain']);
            $g = null;
            foreach ($keys as $k) $g ??= $at[$k] ?? null;
            $g ??= $next++;
            foreach ($keys as $k) $at[$k] ??= $g;
            $groups[$g][] = $r;
        }
        return $groups;
    }

    /** What an analysis is known by. A domain that several vendors on file share says nothing. */
    private function keys(string $name, string $domain): array
    {
        $n = self::name($name); $d = self::domain($domain); $v = $this->vendorOf($n, $d);
        if ($v !== null) return ["v:$v"];
        return array_values(array_filter([$n === '' ? '' : "n:$n", $d === '' || isset($this->onFile['domain'][$d]) ? '' : "d:$d"]));
    }

    /** The analysis this vendor has already, or null. $except: the one being edited. */
    public function existing(string $name, string $domain = '', int $except = 0): ?array
    {
        $keys = $this->keys($name, $domain);
        foreach ($this->perVendor() as $group) {
            foreach ($group as $r) {
                if ((int)$r['id'] === $except || !array_intersect($keys, $this->keys((string)$r['vendor_name'], (string)$r['vendor_domain']))) continue;
                foreach ($group as $first) if ((int)$first['id'] !== $except) return $first;
            }
        }
        return null;
    }

    /** Would this analysis stay with its vendor under this name and domain? Then other analyses of that vendor are no news. */
    public function staysWith(int $id, string $name, string $domain): bool
    {
        $r = $this->db->fetchOne('SELECT vendor_name, vendor_domain FROM tprm_results WHERE id = ?', [$id]);
        return $r && array_intersect($this->keys($name, $domain), $this->keys((string)$r['vendor_name'], (string)$r['vendor_domain']));
    }

    /** Vendors with more than one analysis, made before there was one for each. */
    public function duplicates(): array
    {
        return array_values(array_filter($this->perVendor(), fn($g) => count($g) > 1));
    }

    /**
     * Keep one analysis of a vendor that has several; the others become part of its history. Returns how many were
     * joined, or null when this one cannot be kept. The caller has checked that an administrator asked for it.
     */
    public function keep(int $id, int $userId): ?int
    {
        $versions = new FairAnalysisVersions($this->db, $this->encryption);
        $this->lock();
        try {
            $group = array_values(array_filter($this->duplicates(), fn($g) => in_array($id, array_map('intval', array_column($g, 'id')), true)))[0] ?? null;
            $kept = $group ? array_values(array_filter($group, fn($r) => (int)$r['id'] === $id))[0] : null;
            // A draft never replaces a result
            if (!$kept || ($kept['status'] !== 'completed' && $group[0]['status'] === 'completed')) return null;
            $this->db->beginTransaction();
            $versions->keepOriginal($id);
            foreach ($group as $r) {
                if ((int)$r['id'] === $id) continue;
                $versions->keepOriginal((int)$r['id']);
                $this->db->query('UPDATE fair_analysis_versions SET analysis_id = ? WHERE analysis_id = ?', [$id, (int)$r['id']]);
                $this->db->delete('tprm_results', 'id = :id', [':id' => (int)$r['id']]);
                Auth::getInstance()->audit($userId, 'fair_analysis_joined', 'tprm_results', $id,
                    ['old' => ['analysis' => (int)$r['id'], 'vendor_name' => $r['vendor_name'], 'status' => $r['status'], 'author' => (int)$r['user_id']]]);
            }
            $this->db->commit();
            return count($group) - 1;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        } finally {
            $this->unlock();
        }
    }
}
