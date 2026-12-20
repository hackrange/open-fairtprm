<?php /*
   vendor-srs-details.php: Shodan findings in the older layout (no categories). Included in place; runs in the page's
   scope.
*/ ?>
            <?php if (!empty($shodanFindings)): ?>
            <div class="card" id="shodan-findings">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleOldFindings">
                    <h3 style="margin: 0;"><?php echo e($shodanName); ?> Findings (<?php echo count($shodanFindings); ?>)</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" data-action="exportOldFindings" style="padding: 4px 12px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                        <span id="oldFindingsArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                    </div>
                </div>
                <div id="oldFindingsBody" style="display: none; margin-top: 12px;">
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
                        <tbody id="oldFindingsTbody"></tbody>
                    </table>
                    <div id="oldFindingsPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                const oldCsrfToken = <?php echo json_encode($csrfToken); ?>;
                const oldData = <?php echo json_encode(array_values(array_map(function($f) {
                    return [
                        'type' => $f['finding_type'] ?? '',
                        'ip' => $f['ip_address'] ?? '-',
                        'subdomain' => $f['subdomain'] ?? '-',
                        'port' => $f['port'] ? ($f['port'] . ($f['protocol'] ? '/' . $f['protocol'] : '')) : '-',
                        'cve_id' => $f['cve_id'] ?? '',
                        'service_name' => $f['service_name'] ?? '',
                        'description' => $f['description'] ?? '',
                        'cvss' => $f['cvss_score'] ?? null,
                    ];
                }, $shodanFindings))); ?>;
                const perPage = 10;
                let currentPage = 1;
                const totalPages = Math.ceil(oldData.length / perPage);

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

                function renderOldPage(page) {
                    currentPage = page;
                    const start = (page - 1) * perPage;
                    const slice = oldData.slice(start, start + perPage);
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
                                + '<input type="hidden" name="csrf_token" value="' + esc(oldCsrfToken) + '">'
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
                    document.getElementById('oldFindingsTbody').innerHTML = html;

                    let pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(start+perPage, oldData.length) + ' of ' + oldData.length + '</span>';
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="oldFindingsPage" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        for (let i = 1; i <= totalPages; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="oldFindingsPage" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (page < totalPages) pag += '<button data-action="oldFindingsPage" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    document.getElementById('oldFindingsPagination').innerHTML = pag;
                }

                window.oldFindingsPage = renderOldPage;

                window.toggleOldFindings = function() {
                    const body = document.getElementById('oldFindingsBody');
                    const arrow = document.getElementById('oldFindingsArrow');
                    const showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !document.getElementById('oldFindingsTbody').innerHTML) renderOldPage(1);
                };

                window.exportOldFindings = function() {
                    const headers = ['Type','IP Address','Subdomain','Port','CVE ID','Service','Description','CVSS'];
                    const rows = [headers.join(',')];
                    oldData.forEach(f => {
                        rows.push([f.type, f.ip, f.subdomain, f.port, f.cve_id, f.service_name,
                            '"' + (f.description||'').replace(/"/g,'""') + '"',
                            f.cvss !== null ? f.cvss : ''
                        ].join(','));
                    });
                    const blob = new Blob([rows.join('\n')], {type:'text/csv'});
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $vendor['vendor_name']) . '_findings_' . date('Y-m-d') . '.csv'); ?>;
                    a.click();
                    URL.revokeObjectURL(a.href);
                };
            })();
            </script>
            <?php endif; ?>
