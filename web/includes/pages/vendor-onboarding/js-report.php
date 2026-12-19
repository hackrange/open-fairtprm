<?php // vendor-onboarding: scripts: procurement report charts and printing. ?>
    <?php if ($isProcurementOnly && $showVendorTabs): ?>
    <!-- Chart.js for procurement detailed summary report -->
    <script src="app/js/chart.min.js" nonce="<?php echo cspNonce(); ?>"></script>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var themeColor = <?php echo json_encode($headerColor); ?>;
        var themeColorAlpha = themeColor + '33';

        // === NIST CSF Radar Chart ===
        var nistCtx = document.getElementById('procNistRadarChart');
        if (nistCtx) {
            new Chart(nistCtx, {
                type: 'radar',
                data: {
                    labels: ['Identify', 'Protect', 'Detect', 'Respond', 'Recover'],
                    datasets: [{
                        label: 'NIST CSF Score',
                        data: <?php echo json_encode(array_values($nistScores)); ?>,
                        borderColor: themeColor,
                        backgroundColor: themeColorAlpha,
                        borderWidth: 2,
                        pointBackgroundColor: themeColor,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 1,
                    scales: {
                        r: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { stepSize: 20, font: { size: 9 } },
                            pointLabels: { font: { size: 11, weight: 'bold' } }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'NIST CSF 2.0 Maturity', font: { size: 13 } }
                    }
                }
            });
        }

        // === Score Trend Line Chart ===
        <?php if (!empty($trendLabels)): ?>
        var trendCtx = document.getElementById('procTrendChart');
        if (trendCtx) {
            var datasets = [];
            <?php if (!empty($ugTrendData)): ?>
            datasets.push({
                label: <?php echo json_encode($upguardDisplayName . ' (normalized %)'); ?>,
                data: <?php echo json_encode($ugTrendData); ?>,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59,130,246,0.1)',
                fill: false,
                tension: 0.3,
                pointRadius: 2,
                spanGaps: true
            });
            <?php endif; ?>
            <?php if (!empty($shTrendData)): ?>
            datasets.push({
                label: <?php echo json_encode($shodanDisplayName . ' (%)'); ?>,
                data: <?php echo json_encode($shTrendData); ?>,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245,158,11,0.1)',
                fill: false,
                tension: 0.3,
                pointRadius: 2,
                spanGaps: true
            });
            <?php endif; ?>
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($trendLabels); ?>,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, max: 100, title: { display: true, text: 'Score (%)' } },
                        x: { ticks: { maxTicksToShow: 12, font: { size: 8 } } }
                    },
                    plugins: {
                        legend: { position: 'top', labels: { font: { size: 9 } } }
                    }
                }
            });
        }
        <?php endif; ?>

        // === Severity Doughnut Chart ===
        <?php if (array_sum($severityCounts) > 0): ?>
        var sevCtx = document.getElementById('procSeverityChart');
        if (sevCtx) {
            new Chart(sevCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Critical', 'High', 'Medium', 'Low', 'Info'],
                    datasets: [{
                        data: <?php echo json_encode(array_values($severityCounts)); ?>,
                        backgroundColor: ['#dc2626', '#ea580c', '#d97706', '#2563eb', '#6b7280'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 1.4,
                    plugins: {
                        legend: { position: 'right', labels: { font: { size: 9 }, padding: 8 } }
                    }
                }
            });
        }
        <?php endif; ?>

        // === Category Scores Horizontal Bar Chart ===
        <?php if (!empty($ugCategoryScores) || !empty($shCategoryScores)): ?>
        var catCtx = document.getElementById('procCategoryChart');
        if (catCtx) {
            var allCats = {};
            <?php foreach ($ugCategoryScores as $cat => $val): ?>
            allCats[<?php echo json_encode(ucwords(str_replace('_', ' ', $cat))); ?>] = { ug: <?php echo (int)$val; ?>, sh: 0 };
            <?php endforeach; ?>
            <?php foreach ($shCategoryScores as $cat => $val): ?>
            var catLabel = <?php echo json_encode(ucwords(str_replace('_', ' ', $cat))); ?>;
            if (!allCats[catLabel]) allCats[catLabel] = { ug: 0, sh: 0 };
            allCats[catLabel].sh = <?php echo (int)$val; ?>;
            <?php endforeach; ?>

            var catLabels = Object.keys(allCats);
            var ugData = catLabels.map(function(c) { return allCats[c].ug; });
            var shData = catLabels.map(function(c) { return allCats[c].sh; });

            var catDatasets = [];
            if (ugData.some(function(v) { return v > 0; })) {
                catDatasets.push({
                    label: <?php echo json_encode($upguardDisplayName); ?>,
                    data: ugData,
                    backgroundColor: 'rgba(59,130,246,0.7)',
                    borderRadius: 3
                });
            }
            if (shData.some(function(v) { return v > 0; })) {
                catDatasets.push({
                    label: <?php echo json_encode($shodanDisplayName); ?>,
                    data: shData,
                    backgroundColor: 'rgba(245,158,11,0.7)',
                    borderRadius: 3
                });
            }

            new Chart(catCtx, {
                type: 'bar',
                data: { labels: catLabels, datasets: catDatasets },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        x: { beginAtZero: true, max: 100, title: { display: true, text: 'Score' } }
                    },
                    plugins: {
                        legend: { position: 'top', labels: { font: { size: 9 } } }
                    }
                }
            });
        }
        <?php endif; ?>

        // === Pre-capture chart canvases as static images ===
        function procCaptureCharts() {
            var images = {};
            ['procNistRadarChart', 'procTrendChart', 'procSeverityChart', 'procShCatChart'].forEach(function(id) {
                var canvas = document.getElementById(id);
                if (canvas && canvas.width > 0 && canvas.height > 0) {
                    try { images[id] = canvas.toDataURL('image/png'); } catch (e) {}
                }
            });
            return images;
        }

        // === Replace canvas elements with pre-captured images in cloned HTML ===
        function procReplaceCanvases(container, chartImages) {
            Object.keys(chartImages).forEach(function(id) {
                var canvas = container.querySelector('#' + id);
                if (canvas) {
                    var img = document.createElement('img');
                    img.src = chartImages[id];
                    img.style.maxWidth = '100%';
                    img.style.height = 'auto';
                    canvas.parentNode.replaceChild(img, canvas);
                }
            });
        }

        // === Print / Save as PDF — opens clean popup window ===
        var procPrintBtn = document.getElementById('procPrintBtn');
        if (procPrintBtn) {
            procPrintBtn.addEventListener('click', function() {
                var chartImages = procCaptureCharts();

                var reportEl = document.querySelector('.proc-report');
                if (!reportEl) return;
                var reportHtml = reportEl.querySelector('.proc-container').innerHTML;
                // Strip the action bar and empty commentary placeholder from cloned content
                var tmp = document.createElement('div');
                tmp.innerHTML = reportHtml;
                var actionBar = tmp.querySelector('.proc-action-bar');
                if (actionBar) actionBar.remove();
                var emptyPlaceholder = tmp.querySelector('#procCommentaryPlaceholder');
                if (emptyPlaceholder) emptyPlaceholder.remove();
                procReplaceCanvases(tmp, chartImages);
                reportHtml = tmp.innerHTML;

                // Collect inline styles from the proc-report stylesheet
                var styles = '';
                document.querySelectorAll('style').forEach(function(s) {
                    if (s.textContent.indexOf('proc-report') !== -1 || s.textContent.indexOf('proc-container') !== -1) {
                        styles += s.textContent;
                    }
                });

                var w = window.open('', '_blank');
                if (!w) { alert(<?php echo json_encode(t('vendor-onboarding.js_allow_popups')); ?>); return; }
                w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8">'
                    + '<title>Vendor Detailed Assessment — <?php echo e(addslashes($request['vendor_name'] ?? '')); ?></title>'
                    + '<style>'
                    + 'body { margin: 0; padding: 0; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 10pt; line-height: 1.5; color: #1f2937; }'
                    + '.proc-container { max-width: 8.5in; margin: 0 auto; padding: 20px; }'
                    + '.print-toolbar { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 20px; display: flex; gap: 10px; align-items: center; font-family: sans-serif; }'
                    + '.print-toolbar button { padding: 8px 20px; background: #1e3a5f; color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }'
                    + '@media print { @page { size: letter; margin: 0.6in 0.5in 0.8in 0.5in; } body { margin: 0; padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } .no-print { display: none !important; } .proc-page-break { page-break-after: always; } .proc-avoid-break { page-break-inside: avoid; } .print-toolbar { display: none !important; } }'
                    + styles
                    + '</style></head><body>'
                    + '<div class="print-toolbar no-print">'
                    + '<button id="printBtn">' + <?php echo json_encode(t('vendor-onboarding.btn_print_pdf')); ?> + '</button>'
                    + '<span style="color: #64748b; font-size: 12px;">' + <?php echo json_encode(t('vendor-onboarding.js_print_hint')); ?> + '</span>'
                    + '</div>'
                    + '<div class="proc-report"><div class="proc-container">' + reportHtml + '</div></div>'
                    + '<script>document.getElementById("printBtn").addEventListener("click", function() { window.print(); });<\/script>'
                    + '</body></html>');
                w.document.close();

                // Auto-trigger browser print dialog after content is ready
                setTimeout(function() { w.print(); }, 400);
            });
        }

        // === Generate Commentary (AI) — full report with commentary injected ===
        var procCommentaryBtn = document.getElementById('procCommentaryBtn');
        if (procCommentaryBtn) {
            var procCsrf = csrfToken;
            procCommentaryBtn.addEventListener('click', function() {
                var btn = procCommentaryBtn;
                var origText = btn.textContent;
                btn.disabled = true;
                btn.textContent = <?php echo json_encode(t('vendor-onboarding.js_generating')); ?>;

                var w = window.open('', '_blank');
                if (w) {
                    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Generating Commentary...</title>'
                        + '<style>body{font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0;background:#f8fafc;color:#475569;}'
                        + '.loader{text-align:center;}.spinner{width:40px;height:40px;border:4px solid #e2e8f0;border-top:4px solid #1e3a5f;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 16px;}'
                        + '@keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}</style></head>'
                        + '<body><div class="loader"><div class="spinner"></div><p>Generating Commentary...</p><p style="font-size:12px;color:#94a3b8;">This may take a moment</p></div></body></html>');
                    w.document.close();
                }

                fetch('api/generate-srs-summary.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        vendor_id: <?php echo (int)$requestId; ?>,
                        csrf_token: procCsrf
                    })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.csrf_token) procCsrf = data.csrf_token;

                    if (data.error) {
                        btn.disabled = false;
                        btn.textContent = origText;
                        if (w) w.close();
                        alert(<?php echo json_encode(t('vendor-onboarding.js_error_prefix')); ?> + data.error);
                        return;
                    }

                    if (data.queued && data.job_id) {
                        var pollInterval = setInterval(function() {
                            fetch('api/ai-job-status.php?id=' + data.job_id)
                            .then(function(r) { return r.json(); })
                            .then(function(poll) {
                                if (poll.csrf_token) procCsrf = poll.csrf_token;
                                if (poll.status === 'completed' && poll.result) {
                                    clearInterval(pollInterval);
                                    btn.disabled = false;
                                    btn.textContent = origText;
                                    data.summary = poll.result.summary;
                                    procApplyCommentary(data, w);
                                } else if (poll.status === 'failed') {
                                    clearInterval(pollInterval);
                                    btn.disabled = false;
                                    btn.textContent = origText;
                                    if (w) w.close();
                                    alert(<?php echo json_encode(t('vendor-onboarding.js_error_prefix')); ?> + (poll.error || <?php echo json_encode(t('vendor-onboarding.js_processing_failed')); ?>));
                                }
                            })
                            .catch(function() {
                                clearInterval(pollInterval);
                                btn.disabled = false;
                                btn.textContent = origText;
                                if (w) w.close();
                                alert(<?php echo json_encode(t('vendor-onboarding.js_check_status_failed')); ?>);
                            });
                        }, 3000);
                        return;
                    }
                })
                .catch(function(err) {
                    btn.disabled = false;
                    btn.textContent = origText;
                    if (w) w.close();
                    alert(<?php echo json_encode(t('vendor-onboarding.js_error_prefix')); ?> + (err.message || <?php echo json_encode(t('vendor-onboarding.js_request_failed')); ?>));
                    console.error(err);
                });

                function procApplyCommentary(data, w) {
                    var chartImages = procCaptureCharts();

                    // Clone the full report, inject commentary into the placeholder
                    var reportEl = document.querySelector('.proc-report');
                    if (!reportEl) { if (w) w.close(); return; }
                    var reportHtml = reportEl.querySelector('.proc-container').innerHTML;

                    // Strip action bar from cloned content
                    var tmp = document.createElement('div');
                    tmp.innerHTML = reportHtml;
                    var actionBar = tmp.querySelector('.proc-action-bar');
                    if (actionBar) actionBar.remove();
                    procReplaceCanvases(tmp, chartImages);

                    // Inject AI commentary into the placeholder
                    var placeholder = tmp.querySelector('#procCommentaryPlaceholder');
                    if (placeholder) {
                        placeholder.innerHTML = '<div style="page-break-before: always; padding: 20px 24px; margin-bottom: 16px; font-size: 9.5pt; line-height: 1.7;">'
                            + '<h3 class="proc-section-title" style="margin-top: 0;">' + <?php echo json_encode(t('vendor-onboarding.label_summary')); ?> + '</h3>'
                            + data.summary
                            + '</div>';
                    }
                    reportHtml = tmp.innerHTML;

                    // Collect proc-report styles
                    var styles = '';
                    document.querySelectorAll('style').forEach(function(s) {
                        if (s.textContent.indexOf('proc-report') !== -1 || s.textContent.indexOf('proc-container') !== -1) {
                            styles += s.textContent;
                        }
                    });

                    if (!w || w.closed) w = window.open('', '_blank');
                    if (!w) { alert(<?php echo json_encode(t('vendor-onboarding.js_allow_popups_short')); ?>); return; }

                    var vendorName = <?php echo json_encode($request['vendor_name'] ?? t('vendor-onboarding.js_unknown_vendor')); ?>;
                    w.document.open();
                    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8">'
                        + '<title>Vendor Detailed Assessment with Commentary — ' + vendorName + '</title>'
                        + '<style>'
                        + 'body { margin: 0; padding: 0; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 10pt; line-height: 1.5; color: #1f2937; }'
                        + '.proc-container { max-width: 8.5in; margin: 0 auto; padding: 20px; }'
                        + '.print-toolbar { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 20px; display: flex; gap: 10px; align-items: center; }'
                        + '.print-toolbar button { padding: 8px 20px; background: #1e3a5f; color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; }'
                        + '@media print { @page { size: letter; margin: 0.6in 0.5in 0.8in 0.5in; } body { margin: 0; padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } .no-print { display: none !important; } .proc-page-break { page-break-after: always; } .proc-avoid-break { page-break-inside: avoid; } .print-toolbar { display: none !important; } }'
                        + styles
                        + '</style></head><body>'
                        + '<div class="print-toolbar no-print">'
                        + '<button id="printBtn">' + <?php echo json_encode(t('vendor-onboarding.btn_print_pdf')); ?> + '</button>'
                        + '<span style="color: #64748b; font-size: 12px;">' + <?php echo json_encode(t('vendor-onboarding.js_print_hint')); ?> + '</span>'
                        + '</div>'
                        + '<div class="proc-report"><div class="proc-container">' + reportHtml + '</div></div>'
                        + '<script>document.getElementById("printBtn").addEventListener("click", function() { window.print(); });<\/script>'
                        + '</body></html>');
                    w.document.close();

                    // Auto-trigger browser print dialog after content is ready
                    setTimeout(function() { w.print(); }, 400);
                }
            });
        }
    })();
    </script>
    <?php endif; ?>

