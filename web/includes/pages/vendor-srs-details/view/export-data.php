<?php /*
   vendor-srs-details.php: Raw data export. Included in place; runs in the page's scope.
*/ ?>
            <?php if ($latestScore || $shodanLatestScore): ?>
            <script nonce="<?php echo cspNonce(); ?>">
            window.exportRawData = function() {
                function csvEsc(val) {
                    if (val === null || val === undefined) return '';
                    val = String(val);
                    if (val.indexOf(',') !== -1 || val.indexOf('"') !== -1 || val.indexOf('\n') !== -1 || val.indexOf('\r') !== -1) {
                        return '"' + val.replace(/"/g, '""') + '"';
                    }
                    return val;
                }

                var rows = [];
                var ugName = <?php echo json_encode($upguardName); ?>;
                var shName = <?php echo json_encode($shodanName); ?>;
                var vendorName = <?php echo json_encode($vendor['vendor_name']); ?>;
                var vendorDomain = <?php echo json_encode($vendor['vendor_domain'] ?? ''); ?>;

                // === VENDOR SUMMARY ===
                rows.push('=== VENDOR SUMMARY ===');
                rows.push(['Vendor','Domain','Source','Score','Grade','Scored At'].map(csvEsc).join(','));
                <?php if ($latestScore): ?>
                rows.push([vendorName, vendorDomain, ugName,
                    <?php echo json_encode((string)displayUpguardScore(intval($latestScore['score']), $upguardDisplayMode, $upguardMaxScore)); ?>,
                    <?php echo json_encode($srsService->calculateGrade(intval($latestScore['score']))); ?>,
                    <?php echo json_encode(date('M j, Y g:i A', strtotime($latestScore['scored_at']))); ?>
                ].map(csvEsc).join(','));
                <?php endif; ?>
                <?php if ($shodanLatestScore): ?>
                rows.push([vendorName, vendorDomain, shName,
                    <?php echo json_encode($shodanService->gradeOf($shodanLatestScore) === null ? '' : (string)intval($shodanLatestScore['score'])); ?>,
                    <?php echo json_encode($shodanService->gradeOf($shodanLatestScore) ?? t('vendor-srs-details.not_enough')); ?>,
                    <?php echo json_encode(date('M j, Y g:i A', strtotime($shodanLatestScore['scored_at']))); ?>
                ].map(csvEsc).join(','));
                <?php endif; ?>

                // === FINDINGS ===
                <?php
                $hasUgRisks = !empty($risks);
                $exportFindingsRaw = array_filter($shodanFindings, function($f) use ($shodanWaiverLookup) {
                    $sig = $f['service_name'] ?? '';
                    $sub = $f['subdomain'] ?? '';
                    if (!empty($sig) && !empty($sub) && isset($shodanWaiverLookup[$sig . ':' . $sub])) {
                        return false;
                    }
                    return true;
                });
                $hasShFindings = !empty($exportFindingsRaw);
                if ($hasUgRisks || $hasShFindings):
                ?>
                rows.push('');
                rows.push('=== FINDINGS ===');
                rows.push(['Source','Category','Type','Severity','Name','Description','Host','IP Address','Port','Protocol','Service','CVE ID','CVSS','Points','Confidence','Proof','First Seen'].map(csvEsc).join(','));
                var findingsSeen = {};
                <?php if ($hasUgRisks): ?>
                var ugRisks = <?php echo json_encode(array_values(array_map(function($r) {
                    return [
                        'severity' => $r['severity'] ?? '',
                        'name' => $r['risk_name'] ?? '',
                        'host' => $r['risk_host'] ?? '',
                        'category' => $r['risk_category'] ?? '',
                        'description' => $r['description'] ?? '',
                        'first_seen' => !empty($r['first_seen']) ? date('M j, Y', strtotime($r['first_seen'])) : '',
                    ];
                }, $risks))); ?>;
                ugRisks.forEach(function(r) {
                    var key = ugName + '|' + r.category + '|' + r.name + '|' + r.host + '||';
                    if (findingsSeen[key]) return;
                    findingsSeen[key] = true;
                    rows.push([ugName, r.category, 'Risk', r.severity, r.name, r.description, r.host, '', '', '', '', '', '', '', '', '', r.first_seen].map(csvEsc).join(','));
                });
                <?php endif; ?>
                <?php if ($hasShFindings): ?>
                var shFindings = <?php echo json_encode(array_values(array_map(function($f) {
                    $proofStr = '';
                    if (!empty($f['proof'])) {
                        $p = is_array($f['proof']) ? $f['proof'] : json_decode($f['proof'], true);
                        if (is_array($p)) {
                            $parts = [];
                            foreach ($p as $k => $v) { $parts[] = $k . ': ' . $v; }
                            $proofStr = implode(' | ', $parts);
                        }
                    }
                    return [
                        'category' => $f['category'] ?? '',
                        'finding_type' => $f['finding_type'] ?? '',
                        'severity' => $f['severity'] ?? '',
                        'service_name' => $f['service_name'] ?? '',
                        'description' => $f['description'] ?? '',
                        'subdomain' => $f['subdomain'] ?? '',
                        'ip_address' => $f['ip_address'] ?? '',
                        'port' => $f['port'] ?? '',
                        'protocol' => $f['protocol'] ?? '',
                        'cve_id' => $f['cve_id'] ?? '',
                        'cvss_score' => $f['cvss_score'] ?? '',
                        'points' => $f['points'] ?? '',
                        'confidence' => $f['confidence'] ?? '',
                        'proof' => $proofStr,
                    ];
                }, $exportFindingsRaw))); ?>;
                shFindings.forEach(function(f) {
                    var key = shName + '|' + f.category + '|' + f.service_name + '|' + f.subdomain + '|' + f.port + '|' + f.cve_id;
                    if (findingsSeen[key]) return;
                    findingsSeen[key] = true;
                    rows.push([shName, f.category, f.finding_type, f.severity, f.service_name, f.description, f.subdomain, f.ip_address, f.port, f.protocol, f.service_name, f.cve_id, f.cvss_score, f.points, f.confidence, f.proof, ''].map(csvEsc).join(','));
                });
                <?php endif; ?>
                <?php endif; ?>

                // === CATEGORY SCORES ===
                <?php
                $ugCatExport = [];
                if (!empty($latestScore['category_scores'])) {
                    $ugCatExport = is_string($latestScore['category_scores'])
                        ? json_decode($latestScore['category_scores'], true) ?: []
                        : $latestScore['category_scores'];
                }
                $shCatExport = [];
                if ($shodanLatestScore && !empty($shodanLatestScore['category_scores'])) {
                    $shCatExport = is_string($shodanLatestScore['category_scores'])
                        ? json_decode($shodanLatestScore['category_scores'], true) ?: []
                        : $shodanLatestScore['category_scores'];
                }
                if (!empty($ugCatExport) || !empty($shCatExport)):
                ?>
                var ugCats = <?php echo json_encode($ugCatExport); ?>;
                var shCats = <?php echo json_encode($shCatExport); ?>;
                if (Object.keys(ugCats).length || Object.keys(shCats).length) {
                    rows.push('');
                    rows.push('=== CATEGORY SCORES ===');
                    rows.push(['Source','Category','Score'].map(csvEsc).join(','));
                    Object.keys(ugCats).forEach(function(k) {
                        rows.push([ugName, k.replace(/_/g, ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); }), ugCats[k]].map(csvEsc).join(','));
                    });
                    Object.keys(shCats).forEach(function(k) {
                        rows.push([shName, k.replace(/_/g, ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); }), shCats[k]].map(csvEsc).join(','));
                    });
                }
                <?php endif; ?>

                // === SCORE HISTORY ===
                <?php if (count($scoreHistory) > 1 || count($shodanScoreHistory) > 1): ?>
                rows.push('');
                rows.push('=== SCORE HISTORY ===');
                rows.push(['Source','Date','Score','Grade','Critical','High','Medium','Low','Info','Risk Level','Open Ports','Vulns'].map(csvEsc).join(','));
                <?php if (count($scoreHistory) > 1): ?>
                var ugHist = <?php echo json_encode(array_values(array_map(function($h) use ($srsService, $upguardDisplayMode, $upguardMaxScore) {
                    return [
                        'date' => date('M j, Y g:i A', strtotime($h['scored_at'])),
                        'score' => displayUpguardScore(intval($h['score']), $upguardDisplayMode, $upguardMaxScore),
                        'grade' => $srsService->calculateGrade(intval($h['score'])),
                        'critical' => intval($h['critical_risks'] ?? 0),
                        'high' => intval($h['high_risks']),
                        'medium' => intval($h['medium_risks']),
                        'low' => intval($h['low_risks']),
                        'info' => intval($h['info_risks']),
                    ];
                }, $scoreHistory))); ?>;
                ugHist.forEach(function(h) {
                    rows.push([ugName, h.date, h.score, h.grade, h.critical, h.high, h.medium, h.low, h.info, '', '', ''].map(csvEsc).join(','));
                });
                <?php endif; ?>
                <?php if (count($shodanScoreHistory) > 1): ?>
                var csvRiskLabels = {green:'Acceptable', yellow:'Needs Improvement', red:'Unacceptable'};
                var shHist = <?php echo json_encode(array_values(array_map(function($sh) use ($shodanService) {
                    return [
                        'date' => date('M j, Y g:i A', strtotime($sh['scored_at'])),
                        'score' => $shodanService->gradeOf($sh) === null ? '' : intval($sh['score']),
                        'grade' => $shodanService->gradeOf($sh) ?? t('vendor-srs-details.not_enough'),
                        'traffic_light' => $sh['traffic_light'] ?? '',
                        'open_ports' => intval($sh['open_ports_count'] ?? 0),
                        'vulns' => intval($sh['vuln_count'] ?? 0),
                        'critical' => intval($sh['critical_vulns'] ?? 0),
                        'high' => intval($sh['high_vulns'] ?? 0),
                    ];
                }, $shodanScoreHistory))); ?>;
                shHist.forEach(function(h) {
                    rows.push([shName, h.date, h.score, h.grade, h.critical, h.high, '', '', '', csvRiskLabels[h.traffic_light] || h.traffic_light || '', h.open_ports, h.vulns].map(csvEsc).join(','));
                });
                <?php endif; ?>
                <?php endif; ?>

                // === DOMAINS ===
                <?php if (!empty($vendorSubdomains)): ?>
                var vdData = <?php echo json_encode(array_values(array_map(function($r) use ($srsService) {
                    $score = $r['score'] !== null ? (int)$r['score'] : null;
                    $grade = $r['score_grade'] ?? ($score !== null ? $srsService->calculateGrade($score) : '');
                    return [
                        'domain' => $r['subdomain'] ?? '',
                        'score' => $score,
                        'grade' => $grade,
                        'active' => (int)($r['is_active'] ?? 1),
                        'last_scanned' => !empty($r['last_scanned']) ? date('M j, Y', strtotime($r['last_scanned'])) : '',
                    ];
                }, $vendorSubdomains))); ?>;
                if (vdData.length) {
                    rows.push('');
                    rows.push('=== DOMAINS ===');
                    rows.push(['Source','Subdomain','Score','Grade','Status','Last Scanned'].map(csvEsc).join(','));
                    vdData.forEach(function(d) {
                        rows.push([ugName, d.domain, d.score !== null ? d.score : '', d.grade, d.active ? 'Active' : 'Inactive', d.last_scanned].map(csvEsc).join(','));
                    });
                }
                <?php endif; ?>

                // === TECHNOLOGIES ===
                <?php if (!empty($vendorTechnologies)): ?>
                var vtData = <?php echo json_encode(array_values(array_map(function($t) {
                    $cves = !empty($t['cves']) ? (is_string($t['cves']) ? json_decode($t['cves'], true) : $t['cves']) : [];
                    return [
                        'name' => $t['technology_name'],
                        'version' => $t['technology_version'] ?? '',
                        'category' => $t['technology_category'],
                        'detected_on' => $t['detected_on'] ?? '',
                        'port' => $t['detected_port'] ? (int)$t['detected_port'] : '',
                        'confidence' => $t['detection_confidence'] ?? '',
                        'method' => $t['detection_method'] ?? '',
                        'cves' => is_array($cves) ? implode('; ', array_filter(array_map(fn($c) => is_array($c) ? (string)($c['id'] ?? '') : (string)$c, $cves))) : '',
                        'last_seen' => !empty($t['last_seen_at']) ? date('M j, Y', strtotime($t['last_seen_at'])) : '',
                    ];
                }, $vendorTechnologies))); ?>;
                if (vtData.length) {
                    rows.push('');
                    rows.push('=== TECHNOLOGIES ===');
                    rows.push(['Source','Technology','Version','Category','Detected On','Port','Confidence','Method','CVEs','Last Seen'].map(csvEsc).join(','));
                    vtData.forEach(function(t) {
                        rows.push([shName, t.name, t.version, t.category, t.detected_on, t.port, t.confidence, t.method, t.cves, t.last_seen].map(csvEsc).join(','));
                    });
                }
                <?php endif; ?>

                // Download CSV
                var blob = new Blob([rows.join('\n')], {type:'text/csv'});
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $vendor['vendor_name']) . '_raw_data_' . date('Y-m-d') . '.csv'); ?>;
                a.click();
                URL.revokeObjectURL(a.href);
            };
            </script>
            <?php endif; ?>
