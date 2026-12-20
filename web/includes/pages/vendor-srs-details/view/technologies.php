<?php /*
   vendor-srs-details.php: Fourth-party technologies card. Included in place; runs in the page's scope.
*/ ?>
            <?php if (!empty($vendorTechnologies)): ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleVendorTech">
                    <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.fourth_party_tech_heading')); ?> (<span id="vtCountDisplay"><?php echo count($vendorTechnologies); ?></span>)</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <a href="fourth-party-risk.php" style="padding: 4px 12px; background: var(--theme-header-color, #2563eb); color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer; text-decoration: none;"><?php echo e(t('vendor-srs-details.fourth_party_risk_link')); ?></a>
                        <button type="button" data-action="exportVendorTechCSV" style="padding: 4px 12px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                        <span id="vendorTechArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                    </div>
                </div>
                <div id="vendorTechBody" style="display: none; margin-top: 12px;">
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 12px;">
                        <input type="text" id="vtSearch" placeholder="<?php echo e(t('vendor-srs-details.search_technology')); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; width: 220px;">
                        <select id="vtCategoryFilter" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; cursor: pointer;">
                            <option value=""><?php echo e(t('vendor-srs-details.all_categories')); ?></option>
                        </select>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th data-action="vtSort" data-arg="name" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_technology')); ?> <span id="vtSort_name" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="version" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_version')); ?> <span id="vtSort_version" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="category" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_category')); ?> <span id="vtSort_category" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="detected_on" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_detected_on')); ?> <span id="vtSort_detected_on" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="port" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_port')); ?> <span id="vtSort_port" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="confidence" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_confidence')); ?> <span id="vtSort_confidence" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="cve_count" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_cves')); ?> <span id="vtSort_cve_count" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vtSort" data-arg="last_seen" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_last_seen')); ?> <span id="vtSort_last_seen" style="font-size:10px;color:#9ca3af;"></span></th>
                            </tr>
                        </thead>
                        <tbody id="vendorTechTbody"></tbody>
                    </table>
                    <div id="vendorTechPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                var vtDataAll = <?php echo json_encode(array_values(array_map(function($t) {
                    $cves = !empty($t['cves']) ? (is_string($t['cves']) ? json_decode($t['cves'], true) : $t['cves']) : [];
                    return [
                        'name' => $t['technology_name'],
                        'version' => $t['technology_version'] ?? '-',
                        'category' => $t['technology_category'],
                        'detected_on' => $t['detected_on'] ?? '-',
                        'port' => $t['detected_port'] ? (int)$t['detected_port'] : null,
                        'confidence' => $t['detection_confidence'] ?? 'medium',
                        'method' => $t['detection_method'] ?? '-',
                        'cves' => is_array($cves) ? $cves : [],
                        'cve_count' => is_array($cves) ? count($cves) : 0,
                        'last_seen' => !empty($t['last_seen_at']) ? date('M j, Y', strtotime($t['last_seen_at'])) : '-',
                        'last_seen_raw' => $t['last_seen_at'] ?? ''
                    ];
                }, $vendorTechnologies))); ?>;

                var vtPerPage = 20;
                var vtFiltered = vtDataAll.slice();
                var vtSortCol = null;
                var vtSortAsc = true;
                var vtSearchTerm = '';
                var vtCategoryFilter = '';

                // Populate category dropdown
                var categories = {};
                vtDataAll.forEach(function(r) { if (r.category) categories[r.category] = true; });
                var catSelect = document.getElementById('vtCategoryFilter');
                Object.keys(categories).sort().forEach(function(c) {
                    var opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c.replace(/_/g, ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); });
                    catSelect.appendChild(opt);
                });

                function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

                var categoryColors = {
                    'web_server': '#1e40af', 'cdn_waf': '#7c3aed', 'cloud_platform': '#0891b2',
                    'framework': '#059669', 'js_library': '#d97706', 'database': '#dc2626',
                    'email_gateway': '#9333ea', 'dns_provider': '#0d9488', 'programming_language': '#4f46e5',
                    'cms': '#e11d48', 'ssl_ca': '#6b7280', 'admin_panel': '#be123c', 'other': '#6b7280'
                };
                function catBadge(cat) {
                    var color = categoryColors[cat] || '#6b7280';
                    var label = cat.replace(/_/g, ' ').replace(/\b\w/g, function(l) { return l.toUpperCase(); });
                    return '<span style="padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;background:' + color + '15;color:' + color + ';">' + esc(label) + '</span>';
                }
                function confBadge(conf) {
                    var colors = { high: '#166534', medium: '#92400e', low: '#991b1b' };
                    var bgs = { high: '#dcfce7', medium: '#fef3c7', low: '#fef2f2' };
                    return '<span style="padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;background:' + (bgs[conf]||'#f3f4f6') + ';color:' + (colors[conf]||'#6b7280') + ';">' + esc(conf||'medium') + '</span>';
                }
                function cveBadges(cves) {
                    if (!cves || !cves.length) return '<span style="font-size:11px;color:#9ca3af;">-</span>';
                    var sevColors = { critical:'#991b1b', high:'#c2410c', medium:'#b45309', low:'#166534', unknown:'#6b7280' };
                    var sevBgs = { critical:'#fef2f2', high:'#fff7ed', medium:'#fffbeb', low:'#f0fdf4', unknown:'#f3f4f6' };
                    var html = '';
                    var shown = cves.slice(0, 3);
                    shown.forEach(function(c) {
                        var sev = c.severity || 'unknown';
                        html += '<a href="https://nvd.nist.gov/vuln/detail/' + encodeURIComponent(c.id) + '" target="_blank" rel="noopener" style="display:inline-block;padding:1px 6px;border-radius:8px;font-size:9px;font-weight:600;margin:1px 2px;background:' + (sevBgs[sev]||'#f3f4f6') + ';color:' + (sevColors[sev]||'#6b7280') + ';text-decoration:none;" title="CVSS: ' + (c.cvss||'N/A') + ' (' + sev + ')">' + esc(c.id) + '</a>';
                    });
                    if (cves.length > 3) {
                        html += '<span style="font-size:9px;color:#6b7280;margin-left:2px;">+' + (cves.length - 3) + ' more</span>';
                    }
                    return html;
                }

                function applyVtFiltersAndSort() {
                    vtFiltered = vtDataAll.filter(function(r) {
                        if (vtSearchTerm && r.name.toLowerCase().indexOf(vtSearchTerm) === -1 && r.detected_on.toLowerCase().indexOf(vtSearchTerm) === -1) return false;
                        if (vtCategoryFilter && r.category !== vtCategoryFilter) return false;
                        return true;
                    });
                    if (vtSortCol) {
                        vtFiltered.sort(function(a, b) {
                            var va = a[vtSortCol], vb = b[vtSortCol];
                            if (vtSortCol === 'last_seen') { va = a.last_seen_raw; vb = b.last_seen_raw; }
                            if (vtSortCol === 'port') { va = va || 0; vb = vb || 0; return vtSortAsc ? va - vb : vb - va; }
                            if (va === null) va = '';
                            if (vb === null) vb = '';
                            va = String(va).toLowerCase(); vb = String(vb).toLowerCase();
                            if (va < vb) return vtSortAsc ? -1 : 1;
                            if (va > vb) return vtSortAsc ? 1 : -1;
                            return 0;
                        });
                    }
                    document.getElementById('vtCountDisplay').textContent = vtFiltered.length;
                    ['name','version','category','detected_on','port','confidence','cve_count','last_seen'].forEach(function(c) {
                        document.getElementById('vtSort_' + c).textContent = vtSortCol === c ? (vtSortAsc ? '▲' : '▼') : '';
                    });
                    renderVtPage(1);
                }

                function renderVtPage(page) {
                    var totalPages = Math.max(1, Math.ceil(vtFiltered.length / vtPerPage));
                    if (page > totalPages) page = totalPages;
                    var start = (page - 1) * vtPerPage;
                    var rows = vtFiltered.slice(start, start + vtPerPage);
                    var html = '';
                    rows.forEach(function(r) {
                        html += '<tr>'
                            + '<td style="font-weight:600;font-size:12px;">' + esc(r.name) + '</td>'
                            + '<td style="font-size:12px;font-family:monospace;">' + esc(r.version) + '</td>'
                            + '<td>' + catBadge(r.category) + '</td>'
                            + '<td style="font-size:12px;font-family:monospace;">' + esc(r.detected_on) + '</td>'
                            + '<td style="font-size:12px;">' + (r.port ? esc(String(r.port)) : '-') + '</td>'
                            + '<td>' + confBadge(r.confidence) + '</td>'
                            + '<td>' + cveBadges(r.cves) + '</td>'
                            + '<td style="font-size:12px;">' + esc(r.last_seen) + '</td>'
                            + '</tr>';
                    });
                    document.getElementById('vendorTechTbody').innerHTML = html;

                    var pag = '';
                    if (vtFiltered.length > 0) {
                        pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(start+vtPerPage, vtFiltered.length) + ' of ' + vtFiltered.length + '</span>';
                    } else {
                        pag = '<span style="font-size:12px;color:#6b7280;">0 results</span>';
                    }
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="vendorTechPage" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        var startP = Math.max(1, page - 3), endP = Math.min(totalPages, page + 3);
                        if (startP > 1) pag += '<button data-action="vendorTechPage" data-arg="1" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">1</button><span style="padding:3px 4px;color:#9ca3af;">...</span>';
                        for (var i = startP; i <= endP; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="vendorTechPage" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (endP < totalPages) pag += '<span style="padding:3px 4px;color:#9ca3af;">...</span><button data-action="vendorTechPage" data-arg="' + totalPages + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + totalPages + '</button>';
                        if (page < totalPages) pag += '<button data-action="vendorTechPage" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    document.getElementById('vendorTechPagination').innerHTML = pag;
                }

                window.vendorTechPage = renderVtPage;

                window.vtSort = function(col) {
                    if (vtSortCol === col) { vtSortAsc = !vtSortAsc; }
                    else { vtSortCol = col; vtSortAsc = (col === 'name'); }
                    applyVtFiltersAndSort();
                };

                document.getElementById('vtSearch').addEventListener('input', function() {
                    vtSearchTerm = this.value.toLowerCase().trim();
                    applyVtFiltersAndSort();
                });
                document.getElementById('vtCategoryFilter').addEventListener('change', function() {
                    vtCategoryFilter = this.value;
                    applyVtFiltersAndSort();
                });

                var vtInit = false;
                window.toggleVendorTech = function() {
                    var body = document.getElementById('vendorTechBody');
                    var arrow = document.getElementById('vendorTechArrow');
                    var showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !vtInit) { vtInit = true; applyVtFiltersAndSort(); }
                };
                window.exportVendorTechCSV = function() {
                    var data = vtFiltered.length < vtDataAll.length ? vtFiltered : vtDataAll;
                    var csv = 'Technology,Version,Category,Detected On,Port,Confidence,Method,CVEs,Last Seen\n';
                    data.forEach(function(r) {
                        var cveIds = (r.cves||[]).map(function(c){return c.id;}).join('; ');
                        csv += '"' + (r.name||'').replace(/"/g,'""') + '","' + (r.version||'').replace(/"/g,'""') + '",' + r.category + ',"' + (r.detected_on||'').replace(/"/g,'""') + '",' + (r.port||'') + ',' + r.confidence + ',' + r.method + ',"' + cveIds.replace(/"/g,'""') + '",' + r.last_seen + '\n';
                    });
                    var blob = new Blob([csv], {type: 'text/csv'});
                    var a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'vendor_technologies_<?php echo preg_replace('/[^a-zA-Z0-9_.-]/', '_', $vendor['vendor_domain'] ?? 'vendor'); ?>.csv';
                    a.click();
                };
            })();
            </script>
            <?php endif; ?>
