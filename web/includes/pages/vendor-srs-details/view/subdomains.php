<?php /*
   vendor-srs-details.php: Vendor subdomains card. Included in place; runs in the page's scope.
*/ ?>
            <?php if (!empty($vendorSubdomains)): ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleVendorDomains">
                    <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.vendor_domains_heading')); ?> (<span id="vdCountDisplay"><?php echo count($vendorSubdomains); ?></span>)</h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" data-action="exportVendorDomainsCSV" style="padding: 4px 12px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                        <span id="vendorDomainsArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                    </div>
                </div>
                <div id="vendorDomainsBody" style="display: none; margin-top: 12px;">
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 12px;">
                        <input type="text" id="vdSearch" placeholder="<?php echo e(t('vendor-srs-details.search_subdomain')); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; width: 220px;">
                        <select id="vdStatusFilter" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; cursor: pointer;">
                            <option value=""><?php echo e(t('vendor-srs-details.all_status')); ?></option>
                            <option value="1"><?php echo e(t('vendor-srs-details.active')); ?></option>
                            <option value="0"><?php echo e(t('vendor-srs-details.inactive')); ?></option>
                        </select>
                        <div style="display: flex; gap: 4px; align-items: center;">
                            <span style="font-size: 11px; color: #6b7280; margin-right: 2px;"><?php echo e(t('vendor-srs-details.grade_label')); ?></span>
                            <button type="button" class="vd-grade-btn" data-grade="" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid var(--theme-header-color,#2563eb);background:var(--theme-header-color,#2563eb);color:white;cursor:pointer;"><?php echo e(t('vendor-srs-details.all')); ?></button>
                            <button type="button" class="vd-grade-btn" data-grade="A" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid #166534;background:transparent;color:#166534;cursor:pointer;">A</button>
                            <button type="button" class="vd-grade-btn" data-grade="B" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid #1e40af;background:transparent;color:#1e40af;cursor:pointer;">B</button>
                            <button type="button" class="vd-grade-btn" data-grade="C" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid #92400e;background:transparent;color:#92400e;cursor:pointer;">C</button>
                            <button type="button" class="vd-grade-btn" data-grade="D" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid #9a3412;background:transparent;color:#9a3412;cursor:pointer;">D</button>
                            <button type="button" class="vd-grade-btn" data-grade="F" style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;border:2px solid #991b1b;background:transparent;color:#991b1b;cursor:pointer;">F</button>
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th data-action="vdSort" data-arg="domain" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_subdomain')); ?> <span id="vdSort_domain" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vdSort" data-arg="score" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_score')); ?> <span id="vdSort_score" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vdSort" data-arg="grade" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_grade')); ?> <span id="vdSort_grade" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vdSort" data-arg="active" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_status')); ?> <span id="vdSort_active" style="font-size:10px;color:#9ca3af;"></span></th>
                                <th data-action="vdSort" data-arg="last_scanned" style="cursor:pointer;user-select:none;"><?php echo e(t('vendor-srs-details.col_last_scanned')); ?> <span id="vdSort_last_scanned" style="font-size:10px;color:#9ca3af;"></span></th>
                            </tr>
                        </thead>
                        <tbody id="vendorDomainsTbody"></tbody>
                    </table>
                    <div id="vendorDomainsPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                const vdDataAll = <?php echo json_encode(array_values(array_map(function($r) use ($srsService) {
                    $score = $r['score'] !== null ? (int)$r['score'] : null;
                    $grade = $r['score_grade'] ?? ($score !== null ? $srsService->calculateGrade($score) : '-');
                    return [
                        'domain' => $r['subdomain'] ?? '',
                        'score' => $score,
                        'grade' => $grade,
                        'active' => (int)($r['is_active'] ?? 1),
                        'last_scanned' => !empty($r['last_scanned']) ? date('M j, Y', strtotime($r['last_scanned'])) : '-',
                        'last_scanned_raw' => !empty($r['last_scanned']) ? $r['last_scanned'] : '',
                    ];
                }, $vendorSubdomains))); ?>;
                const vdPerPage = 20;
                let vdFiltered = vdDataAll.slice();
                let vdSortCol = null;
                let vdSortAsc = true;
                let vdGradeFilter = '';
                let vdSearchTerm = '';
                let vdStatusFilter = '';

                function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

                function gradeColor(g) {
                    switch(g) {
                        case 'A': return 'background:#dcfce7;color:#166534;';
                        case 'B': return 'background:#dbeafe;color:#1e40af;';
                        case 'C': return 'background:#fef3c7;color:#92400e;';
                        case 'D': return 'background:#fed7aa;color:#9a3412;';
                        case 'F': return 'background:#fecaca;color:#991b1b;';
                        default: return 'background:#f3f4f6;color:#6b7280;';
                    }
                }
                function scoreColor(s) {
                    if (s === null) return '#6b7280';
                    if (s >= 850) return '#166534';
                    if (s >= 700) return '#1e40af';
                    if (s >= 500) return '#92400e';
                    if (s >= 300) return '#9a3412';
                    return '#991b1b';
                }

                const gradeOrder = {A:1, B:2, C:3, D:4, F:5, '-':6};

                function applyFiltersAndSort() {
                    vdFiltered = vdDataAll.filter(function(r) {
                        if (vdSearchTerm && r.domain.toLowerCase().indexOf(vdSearchTerm) === -1) return false;
                        if (vdStatusFilter !== '' && String(r.active) !== vdStatusFilter) return false;
                        if (vdGradeFilter && r.grade !== vdGradeFilter) return false;
                        return true;
                    });
                    if (vdSortCol) {
                        vdFiltered.sort(function(a, b) {
                            let va = a[vdSortCol], vb = b[vdSortCol];
                            if (vdSortCol === 'grade') {
                                va = gradeOrder[va] || 99;
                                vb = gradeOrder[vb] || 99;
                            } else if (vdSortCol === 'score') {
                                va = va !== null ? va : -1;
                                vb = vb !== null ? vb : -1;
                            } else if (vdSortCol === 'last_scanned') {
                                va = a.last_scanned_raw || '';
                                vb = b.last_scanned_raw || '';
                            } else if (vdSortCol === 'domain') {
                                va = (va || '').toLowerCase();
                                vb = (vb || '').toLowerCase();
                            }
                            if (va < vb) return vdSortAsc ? -1 : 1;
                            if (va > vb) return vdSortAsc ? 1 : -1;
                            return 0;
                        });
                    }
                    document.getElementById('vdCountDisplay').textContent = vdFiltered.length === vdDataAll.length ? vdDataAll.length : vdFiltered.length + ' / ' + vdDataAll.length;
                    updateSortIndicators();
                    renderVdPage(1);
                }

                function updateSortIndicators() {
                    ['domain','score','grade','active','last_scanned'].forEach(function(col) {
                        var el = document.getElementById('vdSort_' + col);
                        if (el) el.textContent = vdSortCol === col ? (vdSortAsc ? '\u25B2' : '\u25BC') : '';
                    });
                }

                function renderVdPage(page) {
                    var totalPages = Math.ceil(vdFiltered.length / vdPerPage);
                    if (page < 1) page = 1;
                    if (page > totalPages && totalPages > 0) page = totalPages;
                    var start = (page - 1) * vdPerPage;
                    var slice = vdFiltered.slice(start, start + vdPerPage);
                    var html = '';
                    if (slice.length === 0) {
                        html = '<tr><td colspan="5" style="text-align:center;color:#6b7280;padding:20px;">No domains match the current filters.</td></tr>';
                    }
                    slice.forEach(function(r) {
                        var scoreStr = r.score !== null ? r.score : '-';
                        var sColor = scoreColor(r.score);
                        var statusBadge = r.active ? '<span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;">Active</span>' : '<span style="background:#f3f4f6;color:#6b7280;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;">Inactive</span>';
                        html += '<tr>'
                            + '<td style="font-family:monospace;font-size:12px;">' + esc(r.domain) + '</td>'
                            + '<td style="font-weight:600;color:' + sColor + ';">' + esc(String(scoreStr)) + '</td>'
                            + '<td><span style="padding:2px 10px;border-radius:10px;font-size:11px;font-weight:600;' + gradeColor(r.grade) + '">' + esc(r.grade) + '</span></td>'
                            + '<td>' + statusBadge + '</td>'
                            + '<td>' + esc(r.last_scanned) + '</td>'
                            + '</tr>';
                    });
                    document.getElementById('vendorDomainsTbody').innerHTML = html;

                    var pag = '';
                    if (vdFiltered.length > 0) {
                        pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(start+vdPerPage, vdFiltered.length) + ' of ' + vdFiltered.length + '</span>';
                    } else {
                        pag = '<span style="font-size:12px;color:#6b7280;">0 results</span>';
                    }
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="vendorDomainsPage" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        var startP = Math.max(1, page - 3), endP = Math.min(totalPages, page + 3);
                        if (startP > 1) pag += '<button data-action="vendorDomainsPage" data-arg="1" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">1</button><span style="padding:3px 4px;color:#9ca3af;">...</span>';
                        for (var i = startP; i <= endP; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="vendorDomainsPage" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (endP < totalPages) pag += '<span style="padding:3px 4px;color:#9ca3af;">...</span><button data-action="vendorDomainsPage" data-arg="' + totalPages + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + totalPages + '</button>';
                        if (page < totalPages) pag += '<button data-action="vendorDomainsPage" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    document.getElementById('vendorDomainsPagination').innerHTML = pag;
                }

                window.vendorDomainsPage = renderVdPage;

                window.vdSort = function(col) {
                    if (vdSortCol === col) { vdSortAsc = !vdSortAsc; }
                    else { vdSortCol = col; vdSortAsc = (col === 'domain'); }
                    applyFiltersAndSort();
                };

                document.getElementById('vdSearch').addEventListener('input', function() {
                    vdSearchTerm = this.value.toLowerCase().trim();
                    applyFiltersAndSort();
                });
                document.getElementById('vdStatusFilter').addEventListener('change', function() {
                    vdStatusFilter = this.value;
                    applyFiltersAndSort();
                });

                var gradeButtons = document.querySelectorAll('.vd-grade-btn');
                var gradeActiveColors = {'': 'var(--theme-header-color,#2563eb)', A:'#166534', B:'#1e40af', C:'#92400e', D:'#9a3412', F:'#991b1b'};
                function setGradeFilter(grade) {
                    vdGradeFilter = grade;
                    gradeButtons.forEach(function(btn) {
                        var g = btn.getAttribute('data-grade');
                        if (g === grade) {
                            btn.style.background = gradeActiveColors[g] || gradeActiveColors[''];
                            btn.style.color = 'white';
                        } else {
                            btn.style.background = 'transparent';
                            btn.style.color = gradeActiveColors[g] || '#6b7280';
                        }
                    });
                    applyFiltersAndSort();
                }
                gradeButtons.forEach(function(btn) {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        setGradeFilter(this.getAttribute('data-grade'));
                    });
                });

                let vdInit = false;
                window.toggleVendorDomains = function() {
                    const body = document.getElementById('vendorDomainsBody');
                    const arrow = document.getElementById('vendorDomainsArrow');
                    const showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !vdInit) { vdInit = true; applyFiltersAndSort(); }
                };
                window.exportVendorDomainsCSV = function() {
                    var data = vdFiltered.length < vdDataAll.length ? vdFiltered : vdDataAll;
                    var csv = 'Subdomain,Score,Grade,Status,Last Scanned\n';
                    data.forEach(function(r) {
                        csv += '"' + (r.domain||'').replace(/"/g,'""') + '",' + (r.score !== null ? r.score : '') + ',' + r.grade + ',' + (r.active ? 'Active' : 'Inactive') + ',' + r.last_scanned + '\n';
                    });
                    var blob = new Blob([csv], {type: 'text/csv'});
                    var a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'vendor_domains_<?php echo preg_replace('/[^a-zA-Z0-9_.-]/', '_', $vendor['vendor_domain'] ?? 'vendor'); ?>.csv';
                    a.click();
                };
            })();
            </script>
            <?php endif; ?>
