<?php /*
   vendor-srs-details.php: Score history card and charts. Included in place; runs in the page's scope.
*/ ?>
            <?php if (count($scoreHistory) > 1 || count($shodanScoreHistory) > 1): ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;" data-action="toggleScoreHistory">
                    <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.score_history')); ?></h3>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" data-action="exportScoreHistory" style="padding: 4px 12px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                        <span id="scoreHistArrow" style="color: #9ca3af; font-size: 14px; transition: transform 0.2s;">&#9660;</span>
                    </div>
                </div>
                <div id="scoreHistBody" style="display: none; margin-top: 12px;">

                <?php if (count($scoreHistory) > 1 && count($shodanScoreHistory) > 1): ?>
                <div style="display: flex; gap: 8px; margin-bottom: 15px;">
                    <button type="button" data-action="toggleHistoryTab" data-arg="upguard" id="histTabUpguard" style="padding: 6px 16px; border: 1px solid #e5e7eb; border-radius: 6px; background: var(--theme-header-color); color: white; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e($upguardName); ?></button>
                    <button type="button" data-action="toggleHistoryTab" data-arg="shodan" id="histTabShodan" style="padding: 6px 16px; border: 1px solid #e5e7eb; border-radius: 6px; background: white; color: #374151; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e($shodanName); ?></button>
                </div>
                <?php endif; ?>

                <?php if (count($scoreHistory) > 1): ?>
                <div id="historyUpguard">
                <table style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th><?php echo e(t('vendor-srs-details.col_date')); ?></th>
                            <th><?php echo e($upguardName); ?> Score</th>
                            <th><?php echo e(t('vendor-srs-details.col_grade')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_critical')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_high')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_medium')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_low')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_info')); ?></th>
                        </tr>
                    </thead>
                    <tbody id="ugHistTbody"></tbody>
                </table>
                <div id="ugHistPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
                <?php endif; ?>

                <?php if (count($shodanScoreHistory) > 1): ?>
                <div id="historyShodan" style="<?php echo count($scoreHistory) > 1 ? 'display: none;' : ''; ?>">
                <table style="font-size: 12px;">
                    <thead>
                        <tr>
                            <th><?php echo e(t('vendor-srs-details.col_date')); ?></th>
                            <th><?php echo e($shodanName); ?> Score</th>
                            <th><?php echo e(t('vendor-srs-details.col_grade')); ?></th>
                            <?php if (array_filter(array_column($shodanScoreHistory, 'traffic_light'))): ?>
                            <th><?php echo e(t('vendor-srs-details.col_risk')); ?></th>
                            <?php endif; ?>
                            <th><?php echo e(t('vendor-srs-details.col_open_ports')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_vulns')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_critical')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_high')); ?></th>
                        </tr>
                    </thead>
                    <tbody id="shHistTbody"></tbody>
                </table>
                <div id="shHistPagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; padding: 8px 0;"></div>
                </div>
                <?php endif; ?>

                </div>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                const gradeClasses = {A:'grade-a',B:'grade-b',C:'grade-c',D:'grade-d',F:'grade-f'};
                const perPage = 10;
                function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
                function pagHtml(page, totalPages, fnName, total, start, end) {
                    let pag = '<span style="font-size:12px;color:#6b7280;">Showing ' + (start+1) + '-' + Math.min(end, total) + ' of ' + total + '</span>';
                    if (totalPages > 1) {
                        pag += '<span style="display:flex;gap:4px;">';
                        if (page > 1) pag += '<button data-action="' + fnName + '" data-arg="' + (page-1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">&laquo; Prev</button>';
                        for (let i = 1; i <= totalPages; i++) {
                            if (i === page) pag += '<button style="padding:3px 10px;border:1px solid var(--theme-header-color,#2563eb);border-radius:4px;background:var(--theme-header-color,#2563eb);color:white;font-size:12px;cursor:default;">' + i + '</button>';
                            else pag += '<button data-action="' + fnName + '" data-arg="' + i + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">' + i + '</button>';
                        }
                        if (page < totalPages) pag += '<button data-action="' + fnName + '" data-arg="' + (page+1) + '" style="padding:3px 10px;border:1px solid #d1d5db;border-radius:4px;background:white;cursor:pointer;font-size:12px;">Next &raquo;</button>';
                        pag += '</span>';
                    }
                    return pag;
                }

                // UpGuard history
                <?php if (count($scoreHistory) > 1): ?>
                const ugHistData = <?php echo json_encode(array_values(array_map(function($h) use ($srsService, $upguardDisplayMode, $upguardMaxScore) {
                    $grade = $srsService->calculateGrade(intval($h['score']));
                    return [
                        'date' => date('M j, Y g:i A', strtotime($h['scored_at'])),
                        'score' => displayUpguardScore(intval($h['score']), $upguardDisplayMode, $upguardMaxScore),
                        'grade' => $grade,
                        'critical' => intval($h['critical_risks'] ?? 0),
                        'high' => intval($h['high_risks']),
                        'medium' => intval($h['medium_risks']),
                        'low' => intval($h['low_risks']),
                        'info' => intval($h['info_risks']),
                        'raw_score' => intval($h['score']),
                    ];
                }, $scoreHistory))); ?>;
                const ugTotalPages = Math.ceil(ugHistData.length / perPage);
                function renderUgHist(page) {
                    const start = (page - 1) * perPage;
                    const slice = ugHistData.slice(start, start + perPage);
                    let html = '';
                    slice.forEach(h => {
                        const gc = gradeClasses[h.grade] || 'grade-f';
                        html += '<tr><td>' + esc(h.date) + '</td><td><strong>' + esc(String(h.score)) + '</strong></td>'
                            + '<td><span class="score-grade ' + gc + '" style="font-size:16px;">' + esc(h.grade) + '</span></td>'
                            + '<td>' + h.critical + '</td><td>' + h.high + '</td><td>' + h.medium + '</td><td>' + h.low + '</td><td>' + h.info + '</td></tr>';
                    });
                    document.getElementById('ugHistTbody').innerHTML = html;
                    document.getElementById('ugHistPagination').innerHTML = pagHtml(page, ugTotalPages, 'renderUgHist', ugHistData.length, start, start + perPage);
                }
                window.renderUgHist = renderUgHist;
                <?php endif; ?>

                // Shodan history
                <?php if (count($shodanScoreHistory) > 1): ?>
                const hasTL = <?php echo json_encode((bool)array_filter(array_column($shodanScoreHistory, 'traffic_light'))); ?>;
                const shHistData = <?php echo json_encode(array_values(array_map(function($sh) use ($shodanService) {
                    $grade = $shodanService->gradeOf($sh);
                    return [
                        'date' => date('M j, Y g:i A', strtotime($sh['scored_at'])),
                        'score' => $grade === null ? null : intval($sh['score']),
                        'grade' => $grade ?? '',
                        'coverage' => isset($sh['coverage']) ? intval($sh['coverage']) : null,
                        'traffic_light' => $sh['traffic_light'] ?? null,
                        'open_ports' => intval($sh['open_ports_count'] ?? 0),
                        'vulns' => intval($sh['vuln_count'] ?? 0),
                        'critical' => intval($sh['critical_vulns'] ?? 0),
                        'high' => intval($sh['high_vulns'] ?? 0),
                    ];
                }, $shodanScoreHistory))); ?>;
                const notEnough = <?php echo json_encode(t('vendor-srs-details.not_enough')); ?>, checkedShare = <?php echo json_encode(str_replace('123', '{n}', t('vendor-srs-details.checked_share', 123))); ?>;
                const shTotalPages = Math.ceil(shHistData.length / perPage);
                const tlColors = {green:'#16a34a', yellow:'#eab308', red:'#dc2626'};
                const riskLabels = {green:<?php echo json_encode(t('vendor-srs-details.tl_acceptable')); ?>, yellow:<?php echo json_encode(t('vendor-srs-details.tl_needs_improvement')); ?>, red:<?php echo json_encode(t('vendor-srs-details.tl_unacceptable')); ?>};
                function renderShHist(page) {
                    const start = (page - 1) * perPage;
                    const slice = shHistData.slice(start, start + perPage);
                    let html = '';
                    slice.forEach(h => {
                        const gc = gradeClasses[h.grade] || 'grade-f';
                        let tlHtml = '';
                        if (hasTL) {
                            if (h.traffic_light) {
                                const c = tlColors[h.traffic_light] || '#9ca3af';
                                const label = riskLabels[h.traffic_light] || h.traffic_light;
                                tlHtml = '<td><span style="display:inline-flex;align-items:center;gap:5px;"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' + c + ';box-shadow:0 0 4px ' + c + ';"></span>' + label + '</span></td>';
                            } else tlHtml = '<td>-</td>';
                        }
                        html += '<tr><td>' + esc(h.date) + '</td><td>' + (h.score === null ? esc(notEnough) : '<strong>' + h.score + '%</strong>') + (h.coverage === null ? '' : '<div style="font-size:11px;color:#6b7280;">' + esc(checkedShare.replace('{n}', h.coverage)) + '</div>') + '</td>'
                            + '<td>' + (h.grade ? '<span class="score-grade ' + gc + '" style="font-size:16px;">' + esc(h.grade) + '</span>' : '-') + '</td>'
                            + tlHtml
                            + '<td>' + h.open_ports + '</td><td>' + h.vulns + '</td><td>' + h.critical + '</td><td>' + h.high + '</td></tr>';
                    });
                    document.getElementById('shHistTbody').innerHTML = html;
                    document.getElementById('shHistPagination').innerHTML = pagHtml(page, shTotalPages, 'renderShHist', shHistData.length, start, start + perPage);
                }
                window.renderShHist = renderShHist;
                <?php endif; ?>

                let histInitialized = false;
                window.toggleScoreHistory = function() {
                    const body = document.getElementById('scoreHistBody');
                    const arrow = document.getElementById('scoreHistArrow');
                    const showing = body.style.display === 'none';
                    body.style.display = showing ? '' : 'none';
                    arrow.style.transform = showing ? 'rotate(180deg)' : 'rotate(0deg)';
                    if (showing && !histInitialized) {
                        histInitialized = true;
                        <?php if (count($scoreHistory) > 1): ?>renderUgHist(1);<?php endif; ?>
                        <?php if (count($shodanScoreHistory) > 1): ?>renderShHist(1);<?php endif; ?>
                    }
                };

                window.toggleHistoryTab = function(tab) {
                    const ugDiv = document.getElementById('historyUpguard');
                    const shDiv = document.getElementById('historyShodan');
                    const ugBtn = document.getElementById('histTabUpguard');
                    const shBtn = document.getElementById('histTabShodan');
                    if (tab === 'upguard') {
                        if (ugDiv) ugDiv.style.display = '';
                        if (shDiv) shDiv.style.display = 'none';
                        if (ugBtn) { ugBtn.style.background = 'var(--theme-header-color)'; ugBtn.style.color = 'white'; }
                        if (shBtn) { shBtn.style.background = 'white'; shBtn.style.color = '#374151'; }
                    } else {
                        if (ugDiv) ugDiv.style.display = 'none';
                        if (shDiv) shDiv.style.display = '';
                        if (shBtn) { shBtn.style.background = 'var(--theme-header-color)'; shBtn.style.color = 'white'; }
                        if (ugBtn) { ugBtn.style.background = 'white'; ugBtn.style.color = '#374151'; }
                    }
                };

                window.exportScoreHistory = function() {
                    const rows = [];
                    <?php if (count($scoreHistory) > 1): ?>
                    const ugName = <?php echo json_encode($upguardName); ?>;
                    rows.push(['Provider','Date','Score','Grade','Critical','High','Medium','Low','Info'].join(','));
                    ugHistData.forEach(h => {
                        rows.push([ugName, '"' + h.date + '"', h.raw_score, h.grade, h.critical, h.high, h.medium, h.low, h.info].join(','));
                    });
                    <?php endif; ?>
                    <?php if (count($shodanScoreHistory) > 1): ?>
                    const shName = <?php echo json_encode($shodanName); ?>;
                    <?php if (count($scoreHistory) <= 1): ?>
                    rows.push(['Provider','Date','Score','Grade','Risk','Open Ports','Vulns','Critical','High'].join(','));
                    <?php else: ?>
                    rows.push('');
                    rows.push(['Provider','Date','Score','Grade','Risk','Open Ports','Vulns','Critical','High'].join(','));
                    <?php endif; ?>
                    const csvRiskLabels = {green:'Acceptable', yellow:'Needs Improvement', red:'Unacceptable'};
                    shHistData.forEach(h => {
                        rows.push([shName, '"' + h.date + '"', h.score === null ? '' : h.score, h.grade || '"' + notEnough + '"', csvRiskLabels[h.traffic_light] || h.traffic_light || '', h.open_ports, h.vulns, h.critical, h.high].join(','));
                    });
                    <?php endif; ?>
                    const blob = new Blob([rows.join('\n')], {type:'text/csv'});
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $vendor['vendor_name']) . '_score_history_' . date('Y-m-d') . '.csv'); ?>;
                    a.click();
                    URL.revokeObjectURL(a.href);
                };
            })();
            </script>
            <?php endif; ?>
