<?php /*
   vendor-detailed-summary.php: Charts and the AI analysis request. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var themeColor = <?php echo json_encode($headerColor); ?>;
    var themeColorAlpha = themeColor + '33';

    // === NIST CSF Radar Chart ===
    var nistCtx = document.getElementById('nistRadarChart');
    if (nistCtx) {
        new Chart(nistCtx, {
            type: 'radar',
            data: {
                labels: [<?php echo json_encode(t('vendor-detailed-summary.nist_identify')); ?>, <?php echo json_encode(t('vendor-detailed-summary.nist_protect')); ?>, <?php echo json_encode(t('vendor-detailed-summary.nist_detect')); ?>, <?php echo json_encode(t('vendor-detailed-summary.nist_respond')); ?>, <?php echo json_encode(t('vendor-detailed-summary.nist_recover')); ?>],
                datasets: [{
                    label: <?php echo json_encode(t('vendor-detailed-summary.nist_csf_score_label')); ?>,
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
                    title: { display: true, text: <?php echo json_encode(t('vendor-detailed-summary.nist_maturity_title')); ?>, font: { size: 13 } }
                }
            }
        });
    }

    // === Score Trend Line Chart ===
    <?php if (!empty($trendLabels)): ?>
    var trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        var datasets = [];
        <?php if (!empty($ugTrendData)): ?>
        datasets.push({
            label: <?php echo json_encode($upguardName . ' (normalized %)'); ?>,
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
            label: <?php echo json_encode($shodanName . ' (%)'); ?>,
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
                    y: { beginAtZero: true, max: 100, title: { display: true, text: <?php echo json_encode(t('vendor-detailed-summary.axis_score_pct')); ?> } },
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
    var sevCtx = document.getElementById('severityChart');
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
    var catCtx = document.getElementById('categoryChart');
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
                label: <?php echo json_encode($upguardName); ?>,
                data: ugData,
                backgroundColor: 'rgba(59,130,246,0.7)',
                borderRadius: 3
            });
        }
        if (shData.some(function(v) { return v > 0; })) {
            catDatasets.push({
                label: <?php echo json_encode($shodanName); ?>,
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
                    x: { beginAtZero: true, max: 100, title: { display: true, text: <?php echo json_encode(t('vendor-detailed-summary.axis_score')); ?> } }
                },
                plugins: {
                    legend: { position: 'top', labels: { font: { size: 9 } } }
                }
            }
        });
    }
    <?php endif; ?>
})();

// === AI Generation (AJAX) ===
var _detailedCsrf = <?php echo json_encode($csrfToken); ?>;

function generateAiAnalysis() {
    var btn = document.getElementById('generateAiBtn');
    var section = document.getElementById('aiSection');
    var spinner = document.getElementById('aiSpinner');
    var results = document.getElementById('aiResults');
    var origText = btn ? btn.innerHTML : '';

    if (btn) {
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('vendor-detailed-summary.generating')); ?>;
    }
    // Show section with spinner
    if (section) section.style.display = 'block';
    if (spinner) spinner.classList.add('active');
    if (results) results.innerHTML = '';

    fetch('api/generate-detailed-summary.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            vendor_id: <?php echo (int)$vendorId; ?>,
            csrf_token: _detailedCsrf
        })
    })
    .then(function(r) {
        if (!r.ok) {
            return r.text().then(function(t) {
                throw new Error('HTTP ' + r.status + ': ' + t.substring(0, 200));
            });
        }
        return r.json();
    })
    .then(function(data) {
        if (data.csrf_token) _detailedCsrf = data.csrf_token;

        if (data.error) {
            if (spinner) spinner.classList.remove('active');
            if (section) section.style.display = 'none';
            alert(<?php echo json_encode(t('vendor-detailed-summary.js_analysis_failed')); ?> + data.error);
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
            return;
        }

        // Synchronous success response from generate-detailed-summary.php
        if (data.success && data.summary) {
            if (spinner) spinner.classList.remove('active');
            if (results) results.innerHTML = data.summary;
            if (btn) { btn.disabled = false; btn.innerHTML = origText; }
            return;
        }

        if (data.queued && data.job_id) {
            var pollInterval = setInterval(function() {
                fetch('api/ai-job-status.php?id=' + data.job_id)
                .then(function(r) { return r.json(); })
                .then(function(poll) {
                    if (poll.csrf_token) _detailedCsrf = poll.csrf_token;

                    if (poll.status === 'completed' && poll.result) {
                        clearInterval(pollInterval);
                        if (spinner) spinner.classList.remove('active');
                        if (poll.result.summary) {
                            if (results) results.innerHTML = poll.result.summary;
                        } else {
                            if (section) section.style.display = 'none';
                        }
                        if (btn) { btn.disabled = false; btn.innerHTML = origText; }
                    } else if (poll.status === 'failed') {
                        clearInterval(pollInterval);
                        if (spinner) spinner.classList.remove('active');
                        if (section) section.style.display = 'none';
                        alert(<?php echo json_encode(t('vendor-detailed-summary.js_analysis_failed')); ?> + (poll.error || <?php echo json_encode(t('vendor-detailed-summary.js_processing_failed')); ?>));
                        if (btn) { btn.disabled = false; btn.innerHTML = origText; }
                    }
                })
                .catch(function(err) {
                    clearInterval(pollInterval);
                    console.error('AI poll error:', err);
                    if (spinner) spinner.classList.remove('active');
                    if (section) section.style.display = 'none';
                    alert(<?php echo json_encode(t('vendor-detailed-summary.js_status_check_failed')); ?>);
                    if (btn) { btn.disabled = false; btn.innerHTML = origText; }
                });
            }, 3000);
        }
    })
    .catch(function(err) {
        console.error('AI generation error:', err);
        if (spinner) spinner.classList.remove('active');
        if (section) section.style.display = 'none';
        alert(<?php echo json_encode(t('vendor-detailed-summary.js_analysis_request_failed')); ?> + err.message);
        if (btn) { btn.disabled = false; btn.innerHTML = origText; }
    });
}

// Bind buttons via JS (inline onclick blocked by CSP)
document.getElementById('printBtn').addEventListener('click', function() { window.print(); });
var aiBtn = document.getElementById('generateAiBtn');
if (aiBtn) aiBtn.addEventListener('click', generateAiAnalysis);
</script>
