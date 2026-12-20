<?php /*
   vendor-srs-details.php: Raw Shodan findings table. Included in place; runs in the page's scope.
*/ ?>
            <?php if (!empty($legacyFindings)): ?>
            <div class="card" id="shodan-findings">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleRawFindings">
                    <h3 style="margin: 0;"><?php echo e($shodanName); ?> Raw Findings (<?php echo count($legacyFindings); ?>)</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <?php if (!empty($shodanIPs) && !$isStakeholderView): ?>
                        <form method="POST" style="display: inline;" data-stop-propagation>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <button type="submit" name="rescan_all_ips"
                                    style="padding: 4px 12px; background: #0891b2; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"
                                    data-confirm="Request Shodan to rescan <?php echo count($shodanIPs); ?> IP<?php echo count($shodanIPs) !== 1 ? 's' : ''; ?>? This uses scan credits."
                                    title="Request Shodan to rescan all <?php echo count($shodanIPs); ?> IP(s) — uses scan credits">
                                &#8635; <?php echo e(t('vendor-srs-details.request_rescan')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <button type="button" data-action="exportRawFindings" style="padding: 4px 12px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                        <span id="rawFindingsArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                    </div>
                </div>
                <div id="rawFindingsBody" style="display: none; margin-top: 12px;">
                    <?php
                    $lowFidelityCveCount = count(array_filter($legacyFindings, function ($f) {
                        return ($f['finding_type'] ?? '') === 'vulnerability'
                            && array_key_exists('verified', $f) && $f['verified'] !== null
                            && (int)$f['verified'] === 0;
                    }));
                    if ($lowFidelityCveCount > 0):
                    ?>
                    <div style="margin-bottom: 10px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 11px; color: #475569;">
                        <strong style="color: #334155;"><?php echo $lowFidelityCveCount; ?></strong> CVE<?php echo $lowFidelityCveCount !== 1 ? 's are' : ' is'; ?> tagged <span style="background:#f3f4f6;color:#6b7280;padding:1px 6px;border-radius:8px;font-size:9px;font-weight:600;">LOW FIDELITY &mdash; NOT SCORED</span>: these are version/banner-inferred by <?php echo e($shodanName); ?> and not actively confirmed, so they are shown for awareness but excluded from the score.
                    </div>
                    <?php endif; ?>
                    <table style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th><?php echo e(t('vendor-srs-details.col_type')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_ip_address')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_subdomain')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_port')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_details')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_cvss')); ?></th>
                            </tr>
                        </thead>
                        <tbody id="rawFindingsTbody"></tbody>
                    </table>
                    <div id="rawFindingsPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            const isStakeholderView = <?php echo json_encode($isStakeholderView); ?>;
            function linkifyCvesJs(text) {
                if (!text) return text;
                return text.replace(/\b(CVE-\d{4}-\d{4,})\b/g, '<a href="https://nvd.nist.gov/vuln/detail/$1" target="_blank" rel="noopener" style="color:#991b1b;font-weight:600;text-decoration:none;" title="View $1 on NVD">$1</a>');
            }
            (function() {
                const rawCsrfToken = <?php echo json_encode($csrfToken); ?>;
                const rawData = <?php echo json_encode(array_values(array_map(function($f) {
                    return [
                        'type' => $f['finding_type'] ?? '',
                        'ip' => $f['ip_address'] ?? '-',
                        'subdomain' => $f['subdomain'] ?? '-',
                        'port' => $f['port'] ? ($f['port'] . ($f['protocol'] ? '/' . $f['protocol'] : '')) : '-',
                        'cve_id' => $f['cve_id'] ?? '',
                        'service_name' => $f['service_name'] ?? '',
                        'description' => $f['description'] ?? '',
                        'cvss' => $f['cvss_score'] ?? null,
                        'protocol' => $f['protocol'] ?? '',
                        // 1 = Shodan-confirmed, 0 = version-inferred (low fidelity, not
                        // scored), null = pre-fidelity data / not applicable.
                        'verified' => array_key_exists('verified', $f) && $f['verified'] !== null ? (int)$f['verified'] : null,
                    ];
                }, $legacyFindings))); ?>;
                const perPage = 10;
                let currentPage = 1;
                const totalPages = Math.ceil(rawData.length / perPage);

                function typeBadge(t) {
                    const m = {vulnerability: 'badge-critical', open_port: 'badge-medium', service: 'badge-info'};
                    const l = {vulnerability: 'CVE', open_port: 'Port', service: 'Service'};
                    return '<span class="badge ' + (m[t]||'badge-info') + '">' + (l[t]||t) + '</span>';
                }
                function cvssHtml(v) {
                    if (v === null) return '-';
                    v = parseFloat(v);
                    let c = '#6b7280';
                    if (v >= 9) c = '#991b1b'; else if (v >= 7) c = '#dc2626'; else if (v >= 4) c = '#ea580c'; else c = '#ca8a04';
                    return '<span style="font-weight:600;color:' + c + ';">' + v.toFixed(1) + '</span>';
                }
                function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

                function renderRawPage(page) {
                    currentPage = page;
                    const start = (page - 1) * perPage;
                    const slice = rawData.slice(start, start + perPage);
                    let html = '';
                    slice.forEach(f => {
                        let details = '';
                        if (f.cve_id) details += '<strong>' + linkifyCvesJs(esc(f.cve_id)) + '</strong>';
                        else if (f.service_name) details += esc(f.service_name);
                        if (f.description) details += '<span style="color:#666;"> - ' + linkifyCvesJs(esc(f.description)) + '</span>';
                        if (f.type === 'vulnerability' && f.verified === 0) {
                            details += ' <span style="background:#f3f4f6;color:#6b7280;padding:1px 6px;border-radius:8px;font-size:9px;font-weight:600;white-space:nowrap;" title="Version/banner-inferred by Shodan and not actively confirmed. Shown for awareness but excluded from the score (low fidelity).">LOW FIDELITY &mdash; NOT SCORED</span>';
                        }
                        let excludeBtn = '';
                        if (f.subdomain && f.subdomain !== '-' && !isStakeholderView) {
                            excludeBtn = ' <form method="POST" style="display:inline;" data-stop-propagation>'
                                + '<input type="hidden" name="csrf_token" value="' + esc(rawCsrfToken) + '">'
                                + '<input type="hidden" name="exclude_subdomain" value="' + esc(f.subdomain) + '">'
                                + '<button type="submit" style="padding:1px 5px;background:#ef4444;color:white;border:none;border-radius:3px;font-size:9px;cursor:pointer;vertical-align:middle;margin-left:2px;" data-confirm="Exclude \'' + esc(f.subdomain) + '\' from all future Shodan scans? This is a global setting." title="Add to excluded domains list">&#10005;</button>'
                                + '</form>';
                        }
                        html += '<tr><td>' + typeBadge(f.type) + '</td>'
                            + '<td style="font-family:monospace;font-size:12px;">' + esc(f.ip) + '</td>'
                            + '<td style="font-family:monospace;font-size:12px;">' + esc(f.subdomain) + excludeBtn + '</td>'
                            + '<td>' + esc(f.port) + '</td>'
                            + '<td style="max-width:300px;">' + details + '</td>'
                            + '<td>' + cvssHtml(f.cvss) + '</td></tr>';
                    });
                    document.getElementById('rawFindingsTbody').innerHTML = html;

                    // Pagination controls
                    let pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(start+perPage, rawData.length) + ' of ' + rawData.length + '</span>';
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="rawFindingsPage" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        for (let i = 1; i <= totalPages; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="rawFindingsPage" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (page < totalPages) pag += '<button data-action="rawFindingsPage" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    document.getElementById('rawFindingsPagination').innerHTML = pag;
                }

                window.rawFindingsPage = renderRawPage;

                window.toggleRawFindings = function() {
                    const body = document.getElementById('rawFindingsBody');
                    const arrow = document.getElementById('rawFindingsArrow');
                    const showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !document.getElementById('rawFindingsTbody').innerHTML) renderRawPage(1);
                };

                window.exportRawFindings = function() {
                    const headers = ['Type','IP Address','Subdomain','Port','CVE ID','Service','Description','CVSS'];
                    const rows = [headers.join(',')];
                    rawData.forEach(f => {
                        rows.push([f.type, f.ip, f.subdomain, f.port, f.cve_id, f.service_name,
                            '"' + (f.description||'').replace(/"/g,'""') + '"',
                            f.cvss !== null ? f.cvss : ''
                        ].join(','));
                    });
                    const blob = new Blob([rows.join('\n')], {type:'text/csv'});
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $vendor['vendor_name']) . '_raw_findings_' . date('Y-m-d') . '.csv'); ?>;
                    a.click();
                    URL.revokeObjectURL(a.href);
                };
            })();
            </script>
            <?php endif; ?>
