<?php /*
   vendor-srs-details.php: UpGuard risks card. Included in place; runs in the page's scope.
*/ ?>
            <?php if (!empty($risks)): ?>
            <div class="card" id="upguard-risks">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleIdentifiedRisks">
                    <h3 style="margin: 0;"><?php echo e($upguardName); ?> Identified Risks (<?php echo count($risks); ?>)</h3>
                    <span id="identifiedRisksArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                </div>
                <div id="identifiedRisksBody" style="display: none; margin-top: 12px;">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo e(t('vendor-srs-details.col_severity')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_risk_name')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_host')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_category')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_description')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_first_seen')); ?></th>
                        </tr>
                    </thead>
                    <tbody id="identifiedRisksTbody"></tbody>
                </table>
                <div id="identifiedRisksPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                const risksData = <?php echo json_encode(array_values(array_map(function($r) {
                    return [
                        'severity' => $r['severity'] ?? '',
                        'name' => $r['risk_name'] ?? '',
                        'host' => $r['risk_host'] ?? '',
                        'category' => $r['risk_category'] ?? '',
                        'description' => $r['description'] ?? '',
                        'first_seen' => !empty($r['first_seen']) ? date('M j, Y', strtotime($r['first_seen'])) : '-',
                    ];
                }, $risks))); ?>;
                const perPage = 20;
                const totalPages = Math.ceil(risksData.length / perPage);
                function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

                function renderRisksPage(page) {
                    const start = (page - 1) * perPage;
                    const slice = risksData.slice(start, start + perPage);
                    let html = '';
                    slice.forEach(r => {
                        html += '<tr><td><span class="badge badge-' + esc(r.severity) + '">' + esc(r.severity.charAt(0).toUpperCase() + r.severity.slice(1)) + '</span></td>'
                            + '<td>' + esc(r.name) + '</td>'
                            + '<td style="font-family:monospace;font-size:11px;max-width:200px;word-break:break-all;">' + esc(r.host || '-') + '</td>'
                            + '<td>' + esc(r.category) + '</td>'
                            + '<td style="max-width:300px;">' + esc(r.description) + '</td>'
                            + '<td>' + esc(r.first_seen) + '</td></tr>';
                    });
                    document.getElementById('identifiedRisksTbody').innerHTML = html;

                    let pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(start+perPage, risksData.length) + ' of ' + risksData.length + '</span>';
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="identifiedRisksPage" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        for (let i = 1; i <= totalPages; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="identifiedRisksPage" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (page < totalPages) pag += '<button data-action="identifiedRisksPage" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    document.getElementById('identifiedRisksPagination').innerHTML = pag;
                }

                window.identifiedRisksPage = renderRisksPage;
                let risksInit = false;
                window.toggleIdentifiedRisks = function() {
                    const body = document.getElementById('identifiedRisksBody');
                    const arrow = document.getElementById('identifiedRisksArrow');
                    const showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !risksInit) { risksInit = true; renderRisksPage(1); }
                };
            })();
            </script>
            <?php endif; ?>
