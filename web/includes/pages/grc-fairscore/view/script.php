<?php /*
   grc-fairscore.php: Page script: the assessment selector and charts. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Assessment selector
var assessmentSelect = document.getElementById('assessmentSelect');
if (assessmentSelect) {
    assessmentSelect.addEventListener('change', function() {
        if (this.value) {
            window.location.href = 'grc-fairscore.php?id=' + encodeURIComponent(this.value);
        }
    });
}

<?php if ($assessment && !empty($domainScores)): ?>
// --- DATA PREPARATION ---
var domainLabels = <?php echo json_encode(array_map(function($ds) { return $ds['domain_code']; }, $domainScores)); ?>;
var domainNames = <?php echo json_encode(array_map(function($ds) { return $ds['domain_name']; }, $domainScores)); ?>;
var domainValues = <?php echo json_encode(array_map(function($ds) { return $ds['average_score'] !== null ? (float)$ds['average_score'] : 0; }, $domainScores)); ?>;
var domainColors = domainValues.map(function(v) {
    if (v === 0) return '#6b7280';
    if (v >= 3.0) return '#28a745';
    if (v >= 2.0) return '#f59e0b';
    return '#dc3545';
});

// --- RADAR CHART (Centerpiece) ---
var radarCtx = document.getElementById('radarChart');
if (radarCtx) {
    var themeColor = getComputedStyle(document.documentElement).getPropertyValue('--theme-button-color').trim() || '#35a0a3';

    // Build target data if available
    var targetValues = <?php
        $tv = [];
        foreach ($domainScores as $ds) {
            $code = $ds['domain_code'];
            if (isset($targetLookup[$code]) && $targetLookup[$code]['target_score'] > 0) {
                $tv[] = (float)$targetLookup[$code]['target_score'];
            } else {
                $tv[] = null;
            }
        }
        echo json_encode($tv);
    ?>;
    var hasTargetData = targetValues.some(function(v) { return v !== null; });

    var radarDatasets = [{
        label: <?php echo json_encode(t('grc-fairscore.chart_csf_maturity')); ?>,
        data: domainValues,
        borderColor: themeColor,
        backgroundColor: themeColor + '22',
        borderWidth: 2.5,
        pointBackgroundColor: domainColors,
        pointBorderColor: domainColors,
        pointRadius: 5,
        pointHoverRadius: 7,
        fill: true
    }];

    if (hasTargetData) {
        var targetFilled = targetValues.map(function(v) { return v !== null ? v : 0; });
        radarDatasets.push({
            label: <?php echo json_encode(t('grc-fairscore.chart_target')); ?>,
            data: targetFilled,
            borderColor: '#6b728088',
            backgroundColor: '#6b728011',
            borderWidth: 1.5,
            borderDash: [6, 4],
            pointBackgroundColor: '#6b7280',
            pointBorderColor: '#6b7280',
            pointRadius: 3,
            pointHoverRadius: 5,
            fill: true
        });
    }

    new Chart(radarCtx, {
        type: 'radar',
        data: {
            labels: domainLabels,
            datasets: radarDatasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                r: {
                    beginAtZero: true,
                    min: 0,
                    max: 4,
                    ticks: {
                        stepSize: 1,
                        font: { size: 11 },
                        color: '#9ca3af',
                        backdropColor: 'transparent',
                        callback: function(val) {
                            var labels = ['', <?php echo json_encode(t('grc-fairscore.level_initial')); ?>, <?php echo json_encode(t('grc-fairscore.level_developing')); ?>, <?php echo json_encode(t('grc-fairscore.level_managed')); ?>, <?php echo json_encode(t('grc-fairscore.level_optimized')); ?>];
                            return labels[val] || val;
                        }
                    },
                    grid: {
                        color: '#e5e7eb'
                    },
                    angleLines: {
                        color: '#e5e7eb'
                    },
                    pointLabels: {
                        font: { size: 12, weight: '600' },
                        color: '#374151'
                    }
                }
            },
            plugins: {
                legend: {
                    display: hasTargetData,
                    position: 'bottom',
                    labels: { font: { size: 12 }, usePointStyle: true, padding: 20 }
                },
                tooltip: {
                    callbacks: {
                        title: function(items) {
                            var idx = items[0].dataIndex;
                            return domainLabels[idx] + ' - ' + domainNames[idx];
                        },
                        label: function(item) {
                            return item.dataset.label + ': ' + item.raw.toFixed(2) + ' / 4.00';
                        }
                    }
                }
            }
        }
    });
}

// --- DOMAIN BAR CHART ---
var domainBarCtx = document.getElementById('domainBarChart');
if (domainBarCtx) {
    new Chart(domainBarCtx, {
        type: 'bar',
        data: {
            labels: domainLabels,
            datasets: [{
                label: <?php echo json_encode(t('grc-fairscore.chart_domain_score')); ?>,
                data: domainValues,
                backgroundColor: domainColors.map(function(c) { return c + 'cc'; }),
                borderColor: domainColors,
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    max: 4,
                    ticks: {
                        stepSize: 1,
                        font: { size: 11 },
                        callback: function(val) {
                            var labels = ['0', <?php echo json_encode(t('grc-fairscore.axis_1_initial')); ?>, <?php echo json_encode(t('grc-fairscore.axis_2_developing')); ?>, <?php echo json_encode(t('grc-fairscore.axis_3_managed')); ?>, <?php echo json_encode(t('grc-fairscore.axis_4_optimized')); ?>];
                            return labels[val] || val;
                        }
                    },
                    grid: { color: '#f3f4f6' }
                },
                y: {
                    ticks: { font: { size: 11, weight: '500' }, color: '#374151' },
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function(items) {
                            var idx = items[0].dataIndex;
                            return domainLabels[idx] + ' - ' + domainNames[idx];
                        },
                        label: function(item) {
                            return <?php echo json_encode(t('grc-fairscore.chart_score_prefix')); ?> + item.raw.toFixed(2) + ' / 4.00';
                        }
                    }
                }
            }
        }
    });
}

<?php if ($hasTargets): ?>
// --- TARGET COMPARISON RADAR ---
var targetRadarCtx = document.getElementById('targetRadarChart');
if (targetRadarCtx) {
    var tLabels = [];
    var tActuals = [];
    var tTargets = [];
    var tColors = [];

    <?php foreach ($targets as $t):
        if (empty($t['target_score']) || $t['target_score'] <= 0) continue;
        $actualScore = 0;
        foreach ($domainScores as $ds) {
            if ($ds['domain_code'] === $t['domain_code']) {
                $actualScore = $ds['average_score'] !== null ? (float)$ds['average_score'] : 0;
                break;
            }
        }
    ?>
    tLabels.push(<?php echo json_encode($t['domain_code']); ?>);
    tActuals.push(<?php echo $actualScore; ?>);
    tTargets.push(<?php echo (float)$t['target_score']; ?>);
    tColors.push(<?php echo json_encode(fairScoreColor($actualScore ?: null)); ?>);
    <?php endforeach; ?>

    if (tLabels.length > 0) {
        var tTheme = getComputedStyle(document.documentElement).getPropertyValue('--theme-button-color').trim() || '#35a0a3';
        new Chart(targetRadarCtx, {
            type: 'radar',
            data: {
                labels: tLabels,
                datasets: [
                    {
                        label: <?php echo json_encode(t('grc-fairscore.chart_actual')); ?>,
                        data: tActuals,
                        borderColor: tTheme,
                        backgroundColor: tTheme + '22',
                        borderWidth: 2.5,
                        pointBackgroundColor: tColors,
                        pointBorderColor: tColors,
                        pointRadius: 5,
                        fill: true
                    },
                    {
                        label: <?php echo json_encode(t('grc-fairscore.chart_target')); ?>,
                        data: tTargets,
                        borderColor: '#ef4444',
                        backgroundColor: '#ef444411',
                        borderWidth: 2,
                        borderDash: [6, 4],
                        pointBackgroundColor: '#ef4444',
                        pointBorderColor: '#ef4444',
                        pointRadius: 4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    r: {
                        beginAtZero: true,
                        min: 0,
                        max: 4,
                        ticks: { stepSize: 1, font: { size: 10 }, color: '#9ca3af', backdropColor: 'transparent' },
                        grid: { color: '#e5e7eb' },
                        angleLines: { color: '#e5e7eb' },
                        pointLabels: { font: { size: 11, weight: '600' }, color: '#374151' }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { font: { size: 12 }, usePointStyle: true, padding: 20 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(item) {
                                return item.dataset.label + ': ' + item.raw.toFixed(2) + ' / 4.00';
                            }
                        }
                    }
                }
            }
        });
    }
}
<?php endif; ?>

<?php endif; /* end if assessment && domainScores */ ?>
</script>
