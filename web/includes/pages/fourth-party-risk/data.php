<?php
// fourth-party-risk.php: Load the page data: templates, search mode, technology, CVE and subprocessor results. Included
// in place; runs in the page's scope.
// Load assessment templates for bulk assign modal
$assessmentService = isset($assessmentService) ? $assessmentService : new VendorAssessmentService();
$assessmentTemplates = $assessmentService->getTemplates(true, 'vendor_assessment');

// Determine search mode and execute
$searchMode = isset($_GET['mode']) ? $_GET['mode'] : '';
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$results = [];
$resultType = ''; // 'vendor_tech', 'tech_vendors', 'cve_vendors', or ''
$concentration = [];
$techSuggestions = [];
$isCveSearch = false;
$isExport = isset($_GET['export']) && $_GET['export'] === 'csv';
$fpPgParams = Pagination::getParams(['per_page' => 50, 'sort_column' => '', 'sort_dir' => 'ASC']);
$fpPerPage = $fpPgParams['per_page'];
$fpCurrentPage = $fpPgParams['page'];
$totalResults = 0;
$fpPg = null;

if ($techTableExists) {
    if (!empty($searchQuery)) {
        if ($searchMode === 'vendor') {
            if (!$isExport) {
                $totalResults = $shodanService->countTechnologiesByVendor($searchQuery);
                $fpPg = Pagination::paginate($totalResults, $fpPerPage, $fpCurrentPage);
                $results = $shodanService->getTechnologiesByVendor($searchQuery, $fpPerPage, $fpPg['offset']);
            } else {
                $results = $shodanService->getTechnologiesByVendor($searchQuery, 50000, 0);
            }
            $resultType = 'vendor_tech';
        } elseif ($searchMode === 'cve') {
            // Dedicated CVE search mode — auto-detect CVE ID vs vendor/domain
            $isCveSearch = true;
            if (preg_match('/^CVE/i', trim($searchQuery))) {
                // CVE ID search
                $searchQuery = strtoupper(trim($searchQuery));
                $results = $shodanService->searchCVEView($searchQuery);
                if (empty($results)) {
                    $results = $shodanService->getVendorsByCVE($searchQuery);
                }
            } else {
                // Vendor name or domain search within CVE view
                $results = $shodanService->searchCVEByVendor($searchQuery);
            }
            $resultType = 'cve_vendors';
            $totalResults = count($results);
        } elseif ($searchMode === 'technology') {
            // Detect CVE pattern (e.g., CVE-2024-1234) and route to CVE VIEW search
            if (preg_match('/^CVE-\d{4}-\d+$/i', trim($searchQuery))) {
                $isCveSearch = true;
                $searchQuery = strtoupper(trim($searchQuery));
                // Use the database VIEW for precise per-finding CVE results
                $results = $shodanService->searchCVEView($searchQuery);
                // Fallback to technology-based CVE search if VIEW not available
                if (empty($results)) {
                    $results = $shodanService->getVendorsByCVE($searchQuery);
                }
                $resultType = 'cve_vendors';
                $totalResults = count($results);
            } else {
                // Load all detections with safety limit, then group & paginate in PHP
                $results = $shodanService->getVendorsByTechnology($searchQuery, $isExport ? 50000 : 2000, 0);
                $resultType = 'tech_vendors';
                $totalResults = count($results);
            }
        }
    }

    // Always load concentration data for default view
    $concentrationRaw = $shodanService->getTechnologyConcentration(500);

    // Also load technology name suggestions for autocomplete
    $techSuggestions = array_column($concentrationRaw, 'technology_name');

    // Concentration pagination, filtering, and sorting
    $concParams = Pagination::getParams([
        'prefix' => 'c_', 'per_page' => 25, 'sort_column' => 'vendor_count',
        'sort_dir' => 'DESC', 'valid_sort_columns' => ['technology_name', 'technology_category', 'vendor_count']
    ]);

    $concentration = $concentrationRaw;

    // Collect unique categories for filter dropdown
    $concCategories = [];
    foreach ($concentrationRaw as $c) {
        foreach (explode(',', $c['technology_category']) as $cat) {
            $concCategories[trim($cat)] = true;
        }
    }
    $concCategories = array_keys($concCategories);
    sort($concCategories);

    // Filter by category
    $concCatFilter = isset($_GET['c_cat']) ? trim($_GET['c_cat']) : '';
    if ($concCatFilter !== '') {
        $concentration = array_filter($concentration, function($c) use ($concCatFilter) {
            return strpos(',' . $c['technology_category'] . ',', ',' . $concCatFilter . ',') !== false;
        });
    }

    // Filter by text search
    $concSearchFilter = isset($_GET['c_q']) ? trim($_GET['c_q']) : '';
    if ($concSearchFilter !== '') {
        $q = strtolower($concSearchFilter);
        $concentration = array_filter($concentration, function($c) use ($q) {
            return strpos(strtolower($c['technology_name']), $q) !== false;
        });
    }

    // Sort
    $concSortCol = $concParams['sort_column'];
    $concSortDir = $concParams['sort_dir'];
    usort($concentration, function($a, $b) use ($concSortCol, $concSortDir) {
        if ($concSortCol === 'vendor_count') {
            $cmp = (int)$a['vendor_count'] - (int)$b['vendor_count'];
        } else {
            $cmp = strcasecmp($a[$concSortCol] ?? '', $b[$concSortCol] ?? '');
        }
        return $concSortDir === 'ASC' ? $cmp : -$cmp;
    });

    // Paginate
    $concentration = array_values($concentration);
    $concPg = Pagination::paginate(count($concentration), $concParams['per_page'], $concParams['page']);
    $concentrationPage = array_slice($concentration, $concPg['offset'], $concParams['per_page']);
}

// Subprocessor concentration data (mode=subprocessors)
$spConcentration = [];
$spConcentrationPage = [];
$spConcPg = null;
if ($searchMode === 'subprocessors') {
    try {
        $spConcentrationRaw = $db->fetchAll(
            "SELECT s.id, s.subprocessor_name, s.subprocessor_domain, s.country, s.linked_vendor_id,
                    COUNT(m.id) AS vendor_count,
                    GROUP_CONCAT(DISTINCT v.vendor_name ORDER BY v.vendor_name SEPARATOR ', ') AS vendor_names
             FROM vendor_subprocessors s
             JOIN vendor_subprocessor_mappings m ON m.subprocessor_id = s.id
             JOIN vendor_onboarding_requests v ON m.vendor_onboarding_id = v.id
             GROUP BY s.id
             ORDER BY vendor_count DESC, s.subprocessor_name ASC"
        );
    } catch (Exception $e) {
        $spConcentrationRaw = [];
    }

    // Filter by text search
    $spSearchFilter = isset($_GET['sp_q']) ? trim($_GET['sp_q']) : '';
    $spConcentration = $spConcentrationRaw;
    if ($spSearchFilter !== '') {
        $sq = strtolower($spSearchFilter);
        $spConcentration = array_filter($spConcentration, function($r) use ($sq) {
            return strpos(strtolower($r['subprocessor_name']), $sq) !== false
                || strpos(strtolower($r['subprocessor_domain'] ?? ''), $sq) !== false
                || strpos(strtolower($r['country'] ?? ''), $sq) !== false;
        });
    }

    // Sort & paginate
    $spConcParams = Pagination::getParams([
        'prefix' => 'sp_', 'per_page' => 25, 'sort_column' => 'vendor_count',
        'sort_dir' => 'DESC', 'valid_sort_columns' => ['subprocessor_name', 'country', 'vendor_count']
    ]);
    $spSortCol = $spConcParams['sort_column'];
    $spSortDir = $spConcParams['sort_dir'];
    usort($spConcentration, function($a, $b) use ($spSortCol, $spSortDir) {
        if ($spSortCol === 'vendor_count') {
            $cmp = (int)$a['vendor_count'] - (int)$b['vendor_count'];
        } else {
            $cmp = strcasecmp($a[$spSortCol] ?? '', $b[$spSortCol] ?? '');
        }
        return $spSortDir === 'ASC' ? $cmp : -$cmp;
    });
    $spConcentration = array_values($spConcentration);
    $spConcPg = Pagination::paginate(count($spConcentration), $spConcParams['per_page'], $spConcParams['page']);
    $spConcentrationPage = array_slice($spConcentration, $spConcPg['offset'], $spConcParams['per_page']);

    // Per-subprocessor vendor lists (id + name) for the vendor count's list and the "Send Assessment" selector.
    // Built once and keyed by subprocessor id; the bulk_assign_assessment POST handler
    // re-validates every vendor id, so this is only used for display.
    $spVendorsBySub = [];
    $spServices = [];
    if (!empty($spConcentrationPage)) {
        try {
            $spVendorRows = $db->fetchAll(
                "SELECT m.subprocessor_id, v.id AS vendor_id, v.vendor_name, m.service_description
                 FROM vendor_subprocessor_mappings m
                 JOIN vendor_onboarding_requests v ON m.vendor_onboarding_id = v.id
                 WHERE m.subprocessor_id IN (" . implode(',', array_fill(0, count($spConcentrationPage), '?')) . ")
                 ORDER BY v.vendor_name ASC",
                array_map('intval', array_column($spConcentrationPage, 'id'))
            );
            foreach ($spVendorRows as $vr) {
                $spVendorsBySub[(int)$vr['subprocessor_id']][] = [
                    'id'   => (int)$vr['vendor_id'],
                    'name' => $vr['vendor_name'],
                ];
                $spServices[(int)$vr['subprocessor_id']][(int)$vr['vendor_id']] = trim((string)$vr['service_description']);
            }
        } catch (Exception $e) {
            $spVendorsBySub = [];
        }
    }
}
