<?php
// ShodanService: Detected technologies: store, list, search by technology and CVE, concentration. A trait of
// ShodanService: methods only; its constants and properties stay on the class.

trait ShodanServiceTechnologies
{
    public function hasTechnologiesTable(): bool
    {
        if ($this->technologiesTableCache !== null) {
            return $this->technologiesTableCache;
        }

        try {
            $result = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_technologies'"
            );
            $this->technologiesTableCache = !empty($result);
        } catch (Exception $e) {
            $this->technologiesTableCache = false;
        }

        return $this->technologiesTableCache;
    }

    /**
     * Stores extracted technologies for a vendor.
     * Pattern: Mark existing rows is_current=0, then upsert detected technologies back to is_current=1.
     */
    public function storeTechnologies(int $vendorId, string $domain, array $technologies): void
    {
        if (!$this->hasTechnologiesTable() || empty($technologies)) {
            return;
        }

        try {
            // Mark all existing rows for this vendor as not current
            $this->db->query(
                'UPDATE vendor_technologies SET is_current = 0 WHERE vendor_onboarding_id = :vid',
                [':vid' => $vendorId]
            );

            $now = date('Y-m-d H:i:s');

            foreach ($technologies as $tech) {
                // detected_on can be null — default to domain
                $detectedOn = $tech['detected_on'] ?? $domain;

                // Serialize CVEs to JSON (empty array becomes null to save space)
                $cvesJson = !empty($tech['cves']) ? json_encode($tech['cves']) : null;

                // Try to INSERT with ON DUPLICATE KEY UPDATE (upsert)
                $sql = "INSERT INTO vendor_technologies
                    (vendor_onboarding_id, vendor_domain, technology_name, technology_category,
                     technology_version, detected_on, detected_port, detection_method,
                     detection_confidence, first_seen_at, last_seen_at, is_current, raw_evidence, cves)
                    VALUES
                    (:vid, :domain, :name, :category,
                     :version, :detected_on, :port, :method,
                     :confidence, :now, :now2, 1, :evidence, :cves)
                    ON DUPLICATE KEY UPDATE
                        technology_version = VALUES(technology_version),
                        detected_port = VALUES(detected_port),
                        detection_method = VALUES(detection_method),
                        detection_confidence = VALUES(detection_confidence),
                        last_seen_at = VALUES(last_seen_at),
                        is_current = 1,
                        raw_evidence = VALUES(raw_evidence),
                        cves = VALUES(cves)";

                $this->db->query($sql, [
                    ':vid'        => $vendorId,
                    ':domain'     => $domain,
                    ':name'       => $tech['technology_name'],
                    ':category'   => $tech['technology_category'],
                    ':version'    => $tech['technology_version'] ?? null,
                    ':detected_on' => $detectedOn,
                    ':port'       => $tech['detected_port'] ?? null,
                    ':method'     => $tech['detection_method'] ?? null,
                    ':confidence' => $tech['detection_confidence'] ?? 'medium',
                    ':now'        => $now,
                    ':now2'       => $now,
                    ':evidence'   => $tech['raw_evidence'] ?? null,
                    ':cves'       => $cvesJson,
                ]);
            }
        } catch (Exception $e) {
            error_log('ShodanService: Failed to store technologies: ' . $e->getMessage());
        }
    }

    /**
     * Get all current technologies for a vendor.
     */
    public function getTechnologiesForVendor(int $vendorId): array
    {
        if (!$this->hasTechnologiesTable()) {
            return [];
        }

        try {
            $exclude = $this->techExcludeSQL('technology_name');
            return $this->db->fetchAll(
                "SELECT * FROM vendor_technologies
                 WHERE vendor_onboarding_id = :vid AND is_current = 1
                   AND {$exclude}
                 ORDER BY technology_category, technology_name",
                [':vid' => $vendorId]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get all vendors using a specific technology.
     */
    public function getVendorsByTechnology(string $techName, int $limit = 200, int $offset = 0): array
    {
        if (!$this->hasTechnologiesTable()) {
            return [];
        }

        try {
            $aliases = $this->getTechAliases($techName);
            $placeholders = implode(',', array_fill(0, count($aliases), '?'));
            return $this->db->fetchAll(
                "SELECT vt.*, vor.vendor_name, vor.vendor_domain AS primary_domain, vor.status AS vendor_status
                 FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.technology_name IN ($placeholders) AND vt.is_current = 1
                   AND {$this->techExcludeSQL()}
                 ORDER BY vor.vendor_name
                 LIMIT {$limit} OFFSET {$offset}",
                array_values($aliases)
            );
        } catch (Exception $e) {
            return [];
        }
    }

    public function countVendorsByTechnology(string $techName): int
    {
        if (!$this->hasTechnologiesTable()) {
            return 0;
        }
        try {
            $aliases = $this->getTechAliases($techName);
            $placeholders = implode(',', array_fill(0, count($aliases), '?'));
            $row = $this->db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.technology_name IN ($placeholders) AND vt.is_current = 1
                   AND {$this->techExcludeSQL()}",
                array_values($aliases)
            );
            return (int)($row['cnt'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get all technology detections that have a specific CVE.
     */
    public function getVendorsByCVE(string $cveId, int $limit = 200, int $offset = 0): array
    {
        if (!$this->hasTechnologiesTable()) {
            return [];
        }

        try {
            return $this->db->fetchAll(
                "SELECT vt.*, vor.vendor_name, vor.vendor_domain AS primary_domain, vor.status AS vendor_status
                 FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.cves LIKE :cve_pattern AND vt.is_current = 1
                 ORDER BY vor.vendor_name, vt.technology_name
                 LIMIT {$limit} OFFSET {$offset}",
                [':cve_pattern' => '%' . $cveId . '%']
            );
        } catch (Exception $e) {
            return [];
        }
    }

    public function countVendorsByCVE(string $cveId): int
    {
        if (!$this->hasTechnologiesTable()) {
            return 0;
        }
        try {
            $row = $this->db->fetchOne(
                'SELECT COUNT(*) AS cnt FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.cves LIKE :cve_pattern AND vt.is_current = 1',
                [':cve_pattern' => '%' . $cveId . '%']
            );
            return (int)($row['cnt'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get technology concentration — count of vendors per technology, ranked.
     */
    public function getTechnologyConcentration(int $limit = 50): array
    {
        if (!$this->hasTechnologiesTable()) {
            return [];
        }

        try {
            $rows = $this->db->fetchAll(
                'SELECT technology_name,
                        GROUP_CONCAT(DISTINCT technology_category ORDER BY technology_category SEPARATOR \',\') AS technology_category,
                        COUNT(DISTINCT vendor_onboarding_id) AS vendor_count
                 FROM vendor_technologies
                 WHERE is_current = 1
                 GROUP BY technology_name
                 ORDER BY vendor_count DESC, technology_name ASC'
            );

            // Normalize names and re-aggregate
            $merged = [];
            foreach ($rows as $row) {
                $canonical = $this->normalizeTechName($row['technology_name']);
                if ($canonical === null) {
                    continue; // skip bare version strings
                }
                if (!isset($merged[$canonical])) {
                    $merged[$canonical] = [
                        'technology_name' => $canonical,
                        'categories' => [],
                        'vendor_ids' => [],
                    ];
                }
                foreach (explode(',', $row['technology_category']) as $cat) {
                    $merged[$canonical]['categories'][trim($cat)] = true;
                }
                // We need actual distinct vendor IDs for accurate counts when merging aliases
                $merged[$canonical]['vendor_ids'][$row['technology_name']] = true;
            }

            // Now get accurate vendor counts for merged entries by re-querying
            $result = [];
            foreach ($merged as $canonical => $info) {
                $aliases = array_keys($info['vendor_ids']);
                if (count($aliases) === 1 && $aliases[0] === $canonical) {
                    // No merging needed — use the original count from the row
                    $origRow = null;
                    foreach ($rows as $r) {
                        if ($r['technology_name'] === $canonical) {
                            $origRow = $r;
                            break;
                        }
                    }
                    $vendorCount = $origRow ? (int)$origRow['vendor_count'] : 0;
                } else {
                    // Multiple aliases merged — count distinct vendors across all of them
                    $placeholders = implode(',', array_fill(0, count($aliases), '?'));
                    $countRow = $this->db->fetchOne(
                        "SELECT COUNT(DISTINCT vendor_onboarding_id) AS vc FROM vendor_technologies WHERE is_current = 1 AND technology_name IN ($placeholders)",
                        array_values($aliases)
                    );
                    $vendorCount = $countRow ? (int)$countRow['vc'] : 0;
                }

                $cats = array_keys($info['categories']);
                sort($cats);
                $result[] = [
                    'technology_name' => $canonical,
                    'technology_category' => implode(',', $cats),
                    'vendor_count' => $vendorCount,
                ];
            }

            // Sort by vendor count desc, name asc
            usort($result, function ($a, $b) {
                return $b['vendor_count'] <=> $a['vendor_count'] ?: strcmp($a['technology_name'], $b['technology_name']);
            });

            return array_slice($result, 0, $limit);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Search technologies by partial name match.
     */
    public function searchTechnologies(string $query): array
    {
        if (!$this->hasTechnologiesTable() || empty(trim($query))) {
            return [];
        }

        try {
            return $this->db->fetchAll(
                'SELECT technology_name, technology_category,
                        COUNT(DISTINCT vendor_onboarding_id) AS vendor_count
                 FROM vendor_technologies
                 WHERE is_current = 1 AND technology_name LIKE :q
                 GROUP BY technology_name, technology_category
                 ORDER BY vendor_count DESC, technology_name ASC
                 LIMIT 50',
                [':q' => '%' . trim($query) . '%']
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Search CVEs using the view_cve_search database VIEW.
     * Returns per-finding rows with vendor info, subdomain, IP, and source detection flags.
     */
    public function searchCVEView(string $cveId): array
    {
        try {
            // Check if the view exists before querying
            $viewCheck = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'view_cve_search'"
            );
            if (empty($viewCheck)) {
                return [];
            }

            // Support both exact match (CVE-2024-38474) and partial/prefix match (CVE-2024)
            $isExact = (bool) preg_match('/^CVE-\d{4}-\d+$/i', $cveId);

            if ($isExact) {
                return $this->db->fetchAll(
                    'SELECT *
                     FROM view_cve_search
                     WHERE cve_id = :cve
                     ORDER BY vendor_name, subdomain, ip_address',
                    [':cve' => $cveId]
                );
            }

            // Partial match: prefix search with LIKE
            return $this->db->fetchAll(
                'SELECT *
                 FROM view_cve_search
                 WHERE cve_id LIKE :cve
                 ORDER BY cve_id, vendor_name, subdomain, ip_address',
                [':cve' => $cveId . '%']
            );
        } catch (Exception $e) {
            error_log('ShodanService: searchCVEView error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Search CVE view by vendor name or domain. Returns all CVEs for matching vendors.
     */
    public function searchCVEByVendor(string $query): array
    {
        try {
            $viewCheck = $this->db->fetchOne(
                "SELECT 1 AS ok FROM INFORMATION_SCHEMA.VIEWS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'view_cve_search'"
            );
            if (empty($viewCheck)) {
                return [];
            }

            $searchTerm = '%' . $query . '%';
            return $this->db->fetchAll(
                'SELECT *
                 FROM view_cve_search
                 WHERE vendor_name LIKE :name
                    OR vendor_domain LIKE :domain
                    OR vendor_domain = :exact
                    OR subdomain LIKE :sub
                 ORDER BY vendor_name, cve_id, subdomain, ip_address',
                [':name' => $searchTerm, ':domain' => $searchTerm, ':exact' => $query, ':sub' => $searchTerm]
            );
        } catch (Exception $e) {
            error_log('ShodanService: searchCVEByVendor error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all technologies for a vendor domain (used by 4th Party Risk page).
     */
    public function getTechnologiesByVendor(string $query, int $limit = 200, int $offset = 0): array
    {
        if (!$this->hasTechnologiesTable()) {
            return [];
        }

        try {
            $searchTerm = '%' . $query . '%';
            return $this->db->fetchAll(
                "SELECT vt.*, vor.vendor_name
                 FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.is_current = 1
                   AND {$this->techExcludeSQL()}
                   AND (vt.vendor_domain = :exact
                        OR vt.vendor_domain LIKE :search
                        OR vor.vendor_name LIKE :search2
                        OR vt.detected_on LIKE :search3)
                 ORDER BY vor.vendor_name, vt.technology_category, vt.technology_name
                 LIMIT {$limit} OFFSET {$offset}",
                [':exact' => $query, ':search' => $searchTerm, ':search2' => $searchTerm, ':search3' => $searchTerm]
            );
        } catch (Exception $e) {
            return [];
        }
    }

    public function countTechnologiesByVendor(string $query): int
    {
        if (!$this->hasTechnologiesTable()) {
            return 0;
        }
        try {
            $searchTerm = '%' . $query . '%';
            $row = $this->db->fetchOne(
                'SELECT COUNT(*) AS cnt FROM vendor_technologies vt
                 JOIN vendor_onboarding_requests vor ON vor.id = vt.vendor_onboarding_id
                 WHERE vt.is_current = 1
                   AND ' . $this->techExcludeSQL() . '
                   AND (vt.vendor_domain = :exact
                        OR vt.vendor_domain LIKE :search
                        OR vor.vendor_name LIKE :search2
                        OR vt.detected_on LIKE :search3)',
                [':exact' => $query, ':search' => $searchTerm, ':search2' => $searchTerm, ':search3' => $searchTerm]
            );
            return (int)($row['cnt'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * @deprecated Use getTechnologiesByVendor() instead
     */
    public function getTechnologiesByDomain(string $domain): array
    {
        return $this->getTechnologiesByVendor($domain);
    }
}
