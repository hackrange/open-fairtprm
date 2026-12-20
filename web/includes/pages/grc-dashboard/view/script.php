<?php /*
   grc-dashboard.php: Page script: the dashboard charts. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Control Implementation Status - Doughnut Chart
var controlData = <?php echo json_encode($stats['controls_by_status']); ?>;
var labels = controlData.map(function(d) { return d.implementation_status.replace('_', ' ').replace(/\b\w/g, function(l){return l.toUpperCase();}); });
var values = controlData.map(function(d) { return parseInt(d.count); });
var colors = controlData.map(function(d) {
    switch(d.implementation_status) {
        case 'implemented': return '#28a745';
        case 'in_progress': return '#3b82f6';
        case 'planned': return '#f59e0b';
        case 'not_applicable': return '#9ca3af';
        default: return '#e5e7eb';
    }
});

new Chart(document.getElementById('controlStatusChart'), {
    type: 'doughnut',
    data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 0 }] },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 12 } } } } }
});

// Framework Compliance - Horizontal Bar Chart (clickable to audit)
var fwData = <?php echo json_encode(array_values(array_filter(array_map(function($fs) {
    if (!$fs) return null;
    return [
        'code' => $fs['framework']['code'],
        'pct' => $fs['compliance_percentage'],
        'link' => !empty($fs['is_audit_based']) ? 'grc-audits.php?view=' . (int)$fs['audit_id'] : 'grc-frameworks.php?framework_id=' . (int)$fs['framework']['id']
    ];
}, $frameworkStatus)))); ?>;
var fwLabels = fwData.map(function(d) { return d.code; });
var fwValues = fwData.map(function(d) { return d.pct; });
var fwColors = fwValues.map(function(v) { return v >= 80 ? '#28a745' : (v >= 50 ? '#f59e0b' : '#dc3545'); });

// Scope filter dropdown
var scopeEl = document.getElementById('scopeFilter');
if (scopeEl) {
    scopeEl.addEventListener('change', function() {
        var yr = this.getAttribute('data-year');
        var p = 'grc-dashboard.php?year=' + yr;
        if (this.value) p += '&scope=' + this.value;
        window.location.href = p;
    });
}

// Audit filter dropdown
var auditEl = document.getElementById('auditFilter');
if (auditEl) {
    auditEl.addEventListener('change', function() {
        var yr = this.getAttribute('data-year');
        var scopeId = this.getAttribute('data-scope');
        var p = 'grc-dashboard.php?year=' + yr;
        if (scopeId && scopeId !== '0') p += '&scope=' + scopeId;
        if (this.value) p += '&audit=' + this.value;
        window.location.href = p;
    });
}

var fwChart = new Chart(document.getElementById('frameworkChart'), {
    type: 'bar',
    data: {
        labels: fwLabels,
        datasets: [{ label: <?php echo json_encode(t('grc-dashboard.chart_compliance_pct')); ?>, data: fwValues, backgroundColor: fwColors, borderWidth: 0, borderRadius: 6 }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: { x: { beginAtZero: true, max: 100, ticks: { callback: function(v) { return v + '%'; } } } },
        plugins: { legend: { display: false } },
        onClick: function(e) {
            var points = fwChart.getElementsAtEventForMode(e, 'nearest', { intersect: true }, true);
            if (points.length > 0) {
                var idx = points[0].index;
                if (fwData[idx] && fwData[idx].link) {
                    window.location.href = fwData[idx].link;
                }
            }
        },
        onHover: function(e, elements) {
            e.native.target.style.cursor = elements.length > 0 ? 'pointer' : 'default';
        }
    }
});
</script>
