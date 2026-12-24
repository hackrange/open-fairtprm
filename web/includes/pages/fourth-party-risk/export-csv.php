<?php
// fourth-party-risk.php: CSV exports. Included in place; runs in the page's scope.
// Handle CSV exports
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if ($searchMode === 'subprocessors') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="subprocessors-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Subprocessor', 'Domain', 'Country', 'Vendor Count', 'Vendors']);
        foreach ($spConcentration as $r) {
            csvPutRow($out, [$r['subprocessor_name'], $r['subprocessor_domain'] ?? '', $r['country'] ?? '', $r['vendor_count'], $r['vendor_names'] ?? '']);
        }
        fclose($out);
        exit;
    } elseif ($resultType === 'vendor_tech') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="vendor-technologies-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $searchQuery) . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Technology', 'Version', 'Category', 'Vendor', 'Domain', 'Detected On', 'Port', 'Confidence', 'Method', 'CVEs', 'Last Seen']);
        foreach ($results as $r) {
            $cveIds = '';
            $cRaw = !empty($r['cves']) ? (is_string($r['cves']) ? json_decode($r['cves'], true) : $r['cves']) : [];
            if (is_array($cRaw)) $cveIds = implode('; ', array_column($cRaw, 'id'));
            csvPutRow($out, [
                $r['technology_name'], $r['technology_version'] ?? '', $r['technology_category'],
                $r['vendor_name'] ?? '', $r['vendor_domain'], $r['detected_on'] ?? '',
                $r['detected_port'] ?? '', $r['detection_confidence'] ?? '', $r['detection_method'] ?? '',
                $cveIds, $r['last_seen_at'] ?? ''
            ]);
        }
        fclose($out);
        exit;
    } elseif ($resultType === 'tech_vendors') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="technology-vendors-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $searchQuery) . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Vendor Name', 'Domain', 'Version', 'Category', 'Detected On', 'Port', 'Confidence', 'CVEs', 'Last Seen']);
        foreach ($results as $r) {
            $cveIds2 = '';
            $cRaw2 = !empty($r['cves']) ? (is_string($r['cves']) ? json_decode($r['cves'], true) : $r['cves']) : [];
            if (is_array($cRaw2)) $cveIds2 = implode('; ', array_column($cRaw2, 'id'));
            csvPutRow($out, [
                $r['vendor_name'] ?? '', $r['vendor_domain'], $r['technology_version'] ?? '',
                $r['technology_category'], $r['detected_on'] ?? '', $r['detected_port'] ?? '',
                $r['detection_confidence'] ?? '', $cveIds2, $r['last_seen_at'] ?? ''
            ]);
        }
        fclose($out);
        exit;
    } elseif ($resultType === 'cve_vendors') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="cve-impact-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $searchQuery) . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        // Check if results are from VIEW (have cve_id column) or from tech-based search
        $isViewResult = !empty($results) && isset($results[0]['cve_id']);
        if ($isViewResult) {
            csvPutRow($out, ['Vendor Name', 'Domain', 'Subdomain', 'IP Address', 'CVE', 'CVSS', 'Severity', 'Waived', $shodanDisplayName, $upguardDisplayName]);
            foreach ($results as $r) {
                csvPutRow($out, [
                    $r['vendor_name'] ?? '', $r['vendor_domain'] ?? '', $r['subdomain'] ?? '',
                    $r['ip_address'] ?? '', $r['cve_id'] ?? '', $r['cvss_score'] ?? '',
                    $r['severity'] ?? '', !empty($r['waived']) ? 'Yes' : 'No',
                    $r['shodan_detected'] ? 'Yes' : 'No',
                    $r['upguard_detected'] ? 'Yes' : 'No'
                ]);
            }
        } else {
            csvPutRow($out, ['Vendor Name', 'Domain', 'Technology', 'Version', 'Category', 'Detected On', 'Port', 'CVEs', 'Last Seen']);
            foreach ($results as $r) {
                $cveIds3 = '';
                $cRaw3 = !empty($r['cves']) ? (is_string($r['cves']) ? json_decode($r['cves'], true) : $r['cves']) : [];
                if (is_array($cRaw3)) $cveIds3 = implode('; ', array_column($cRaw3, 'id'));
                csvPutRow($out, [
                    $r['vendor_name'] ?? '', $r['vendor_domain'], $r['technology_name'],
                    $r['technology_version'] ?? '', $r['technology_category'],
                    $r['detected_on'] ?? '', $r['detected_port'] ?? '', $cveIds3, $r['last_seen_at'] ?? ''
                ]);
            }
        }
        fclose($out);
        exit;
    } elseif (!empty($concentrationRaw)) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="technology-concentration-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Technology', 'Category', 'Vendor Count']);
        foreach ($concentrationRaw as $r) {
            csvPutRow($out, [$r['technology_name'], $r['technology_category'], $r['vendor_count']]);
        }
        fclose($out);
        exit;
    }
}
