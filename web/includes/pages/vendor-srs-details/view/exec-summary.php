<?php /*
   vendor-srs-details.php: AI executive summary report. Included in place; runs in the page's scope.
*/ ?>
<?php if ($aiEnabled && ($latestScore || $shodanLatestScore)): ?>
<script nonce="<?php echo cspNonce(); ?>">
var execSummaryCsrf = <?php echo json_encode($csrfToken); ?>;

function generateExecSummary() {
    const btn = document.getElementById('execSummaryBtn');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<img src="app/icons/hourglass-01.svg" alt="" width="16" height="16" style="vertical-align: middle; filter: brightness(0) invert(1);"> Generating...';

    // Open window immediately (in click context) to avoid popup blocker
    const w = window.open('', '_blank');
    if (w) {
        w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Generating Executive Summary...</title>'
            + '<style>body{font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0;background:#f8fafc;color:#475569;}'
            + '.loader{text-align:center;}.spinner{width:40px;height:40px;border:4px solid #e2e8f0;border-top:4px solid #1e3a5f;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 16px;}'
            + '@keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}</style></head>'
            + '<body><div class="loader"><div class="spinner"></div><p>Generating Executive Summary...</p><p style="font-size:12px;color:#94a3b8;">This may take a moment</p></div></body></html>');
        w.document.close();
    }

    fetch('api/generate-srs-summary.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            vendor_id: <?php echo $vendorId; ?>,
            csrf_token: execSummaryCsrf
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.csrf_token) execSummaryCsrf = data.csrf_token;

        if (data.error) {
            btn.disabled = false;
            btn.innerHTML = origText;
            if (w) w.close();
            alert('Error: ' + data.error);
            return;
        }

        if (data.queued && data.job_id) {
            var pollInterval = setInterval(function() {
                fetch('api/ai-job-status.php?id=' + data.job_id)
                .then(function(r) { return r.json(); })
                .then(function(poll) {
                    if (poll.csrf_token) execSummaryCsrf = poll.csrf_token;
                    if (poll.status === 'completed' && poll.result) {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = origText;
                        openExecReport(poll.result.summary, w);
                    } else if (poll.status === 'failed') {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = origText;
                        if (w) w.close();
                        alert('Error: ' + (poll.error || 'Processing failed.'));
                    }
                })
                .catch(function() {
                    clearInterval(pollInterval);
                    btn.disabled = false;
                    btn.innerHTML = origText;
                    if (w) w.close();
                    alert('Failed to check status. Please try again.');
                });
            }, 3000);
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = origText;
        if (w) w.close();
        alert('Failed to generate summary. Please try again.');
        console.error(err);
    });
}

function openExecReport(aiSummary, w) {
    // Collect page data for the report
    const vendorName = <?php echo json_encode($vendor['vendor_name'] ?? 'Unknown Vendor'); ?>;
    const vendorDomain = <?php echo json_encode($vendor['vendor_domain'] ?? 'Not specified'); ?>;
    const vendorType = <?php echo json_encode($vendor['vendor_type'] ?? 'Not specified'); ?>;
    const vendorStatus = <?php echo json_encode(ucfirst(str_replace('_', ' ', $vendor['status'] ?? 'Unknown'))); ?>;
    const vendorTier = <?php echo json_encode(!empty($vendor['vendor_tier']) ? 'Tier ' . $vendor['vendor_tier'] : 'Not tiered'); ?>;
    const reportDate = <?php echo json_encode(date('F j, Y')); ?>;
    const logoUrl = <?php echo json_encode('app/images/logo-default-418x78.png'); ?>;
    const themeHeaderColor = <?php echo json_encode($theme['header_color']); ?>;
    const themeFooterColor = <?php echo json_encode($theme['footer_color']); ?>;

    // UpGuard data
    const ugName = <?php echo json_encode($upguardName); ?>;
    <?php if ($latestScore): ?>
    const ugScore = <?php echo json_encode(displayUpguardScore(intval($latestScore['score']), $upguardDisplayMode, $upguardMaxScore)); ?>;
    const ugGrade = <?php echo json_encode($srsService->calculateGrade(intval($latestScore['score']))); ?>;
    const ugScoredAt = <?php echo json_encode(date('M j, Y g:i A', strtotime($latestScore['scored_at']))); ?>;
    const ugRisks = {
        critical: <?php echo intval($latestScore['critical_risks'] ?? 0); ?>,
        high: <?php echo intval($latestScore['high_risks'] ?? 0); ?>,
        medium: <?php echo intval($latestScore['medium_risks'] ?? 0); ?>,
        low: <?php echo intval($latestScore['low_risks'] ?? 0); ?>,
        info: <?php echo intval($latestScore['info_risks'] ?? 0); ?>
    };
    <?php
    $ugCatScores = [];
    if (!empty($latestScore['category_scores'])) {
        $ugCatScores = is_string($latestScore['category_scores'])
            ? json_decode($latestScore['category_scores'], true) ?: []
            : $latestScore['category_scores'];
    }
    ?>
    const ugCategories = <?php echo json_encode($ugCatScores); ?>;
    const hasUg = true;
    <?php else: ?>
    const hasUg = false;
    const ugScore = '', ugGrade = '', ugScoredAt = '', ugRisks = {}, ugCategories = {};
    <?php endif; ?>

    // Shodan data
    const shName = <?php echo json_encode($shodanName); ?>;
    <?php if ($shodanLatestScore): ?>
    const shScore = <?php echo intval($shodanLatestScore['score']); ?>;
    const shGrade = <?php echo json_encode($shodanService->calculateGrade(intval($shodanLatestScore['score']))); ?>;
    const shTrafficLight = <?php echo json_encode($shodanLatestScore['traffic_light'] ?? null); ?>;
    const shScoredAt = <?php echo json_encode(date('M j, Y g:i A', strtotime($shodanLatestScore['scored_at']))); ?>;
    const shPorts = <?php echo intval($shodanLatestScore['open_ports_count'] ?? 0); ?>;
    const shVulns = <?php echo intval($shodanLatestScore['vuln_count'] ?? 0); ?>;
    const shCritVulns = <?php echo intval($shodanLatestScore['critical_vulns'] ?? 0); ?>;
    const shHighVulns = <?php echo intval($shodanLatestScore['high_vulns'] ?? 0); ?>;
    <?php
    $shCatScores = [];
    if (!empty($shodanLatestScore['category_scores'])) {
        $shCatScores = is_string($shodanLatestScore['category_scores'])
            ? json_decode($shodanLatestScore['category_scores'], true) ?: []
            : $shodanLatestScore['category_scores'];
    }
    ?>
    const shCategories = <?php echo json_encode($shCatScores); ?>;
    const hasSh = true;
    <?php else: ?>
    const hasSh = false;
    const shScore = 0, shGrade = '', shTrafficLight = null, shScoredAt = '', shPorts = 0, shVulns = 0, shCritVulns = 0, shHighVulns = 0, shCategories = {};
    <?php endif; ?>

    const stakeholder = <?php echo json_encode($assignedStakeholder ? ($assignedStakeholder['full_name'] ?? $assignedStakeholder['username']) : 'Not assigned'); ?>;

    // FAIR Analysis data
    <?php if ($fairAnalysis): ?>
    const hasFair = true;
    const fairData = {
        status: <?php echo json_encode(ucfirst($fairAnalysis['status'] ?? 'Draft')); ?>,
        riskLevel: <?php echo json_encode($fairAnalysis['risk_output'] ?? '-'); ?>,
        ale: <?php echo json_encode($fairAnalysis['ale'] ?? null); ?>,
        lef: <?php echo json_encode($fairAnalysis['loss_event_frequency'] ?? null); ?>,
        plm: <?php echo json_encode($fairAnalysis['primary_loss_magnitude'] ?? null); ?>,
        slm: <?php echo json_encode($fairAnalysis['secondary_loss_magnitude'] ?? null); ?>,
        recommendedCoverage: <?php echo json_encode($fairAnalysis['recommended_liability'] ?? null); ?>,
        cyberInsurance: <?php echo json_encode($fairAnalysis['vendor_cyber_insurance_coverage'] ?? null); ?>,
        scopeOfWork: <?php echo json_encode($fairAnalysis['scope_of_work'] ?? null); ?>,
        iso27001: <?php echo $fairAnalysis['iso_27001_certified'] ? 'true' : 'false'; ?>,
        createdAt: <?php echo json_encode(date('M j, Y', strtotime($fairAnalysis['created_at']))); ?>
    };
    <?php else: ?>
    const hasFair = false;
    const fairData = {};
    <?php endif; ?>

    // Build category score bars HTML
    function catBars(cats, label, maxVal) {
        if (!cats || Object.keys(cats).length === 0) return '';
        let html = '<h4 style="font-size:12px;color:#555;margin:12px 0 8px 0;">' + esc(label) + ' Category Scores</h4>';
        html += '<table style="width:100%;font-size:11px;border-collapse:collapse;">';
        for (const [cat, val] of Object.entries(cats)) {
            const name = cat.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
            const pct = maxVal > 0 ? Math.min(100, (val / maxVal) * 100) : 0;
            const color = pct >= 75 ? '#16a34a' : (pct >= 50 ? '#eab308' : '#dc2626');
            html += '<tr><td style="padding:3px 8px 3px 0;width:140px;color:#555;">' + esc(name) + '</td>'
                + '<td style="padding:3px 0;"><div style="background:#f3f4f6;border-radius:4px;height:14px;position:relative;">'
                + '<div style="background:' + color + ';height:100%;border-radius:4px;width:' + pct + '%;"></div>'
                + '</div></td>'
                + '<td style="padding:3px 0 3px 8px;width:40px;text-align:right;font-weight:600;color:#333;">' + val + '</td></tr>';
        }
        html += '</table>';
        return html;
    }

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    // Build the risk counts table
    let riskCountsHtml = '';
    if (hasUg) {
        riskCountsHtml = '<table style="width:100%;border-collapse:collapse;font-size:12px;margin-top:8px;">'
            + '<tr><td style="padding:4px 0;color:#991b1b;font-weight:600;">Critical</td><td style="text-align:right;font-weight:700;">' + ugRisks.critical + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#dc2626;">High</td><td style="text-align:right;font-weight:700;">' + ugRisks.high + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#ea580c;">Medium</td><td style="text-align:right;font-weight:700;">' + ugRisks.medium + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#ca8a04;">Low</td><td style="text-align:right;font-weight:700;">' + ugRisks.low + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#6b7280;">Info</td><td style="text-align:right;font-weight:700;">' + ugRisks.info + '</td></tr>'
            + '</table>';
    }

    // Risk level HTML
    let tlHtml = '';
    if (hasSh && shTrafficLight) {
        const tlColors = {green:'#16a34a', yellow:'#eab308', red:'#dc2626'};
        const execRiskLabels = {green:<?php echo json_encode(t('vendor-srs-details.tl_acceptable')); ?>, yellow:<?php echo json_encode(t('vendor-srs-details.tl_needs_improvement')); ?>, red:<?php echo json_encode(t('vendor-srs-details.tl_unacceptable')); ?>};
        const c = tlColors[shTrafficLight] || '#9ca3af';
        const rLabel = execRiskLabels[shTrafficLight] || shTrafficLight;
        tlHtml = '<span style="display:inline-flex;align-items:center;gap:5px;margin-left:10px;">'
            + '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' + c + ';"></span>'
            + rLabel + '</span>';
    }

    // Build full report HTML
    let reportHtml = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Executive Summary - ' + esc(vendorName) + '</title>'
        + '<style>'
        + '@page { size: A4; margin: 20mm 15mm 25mm 15mm; }'
        + '@media print {'
        + '  body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }'
        + '  .no-print { display: none !important; }'
        + '  .page-break { page-break-before: always; }'
        + '}'
        + 'body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; color: #1e293b; line-height: 1.5; margin: 0; padding: 0; font-size: 13px; }'
        + '.report-page { max-width: 800px; margin: 0 auto; padding: 30px 40px; }'
        + '.header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #1e3a5f; padding-bottom: 15px; margin-bottom: 20px; }'
        + '.header img { max-height: 50px; }'
        + '.header-right { text-align: right; font-size: 11px; color: #64748b; }'
        + '.report-title { font-size: 22px; font-weight: 700; color: #1e3a5f; margin: 0 0 4px 0; }'
        + '.report-subtitle { font-size: 14px; color: #475569; margin: 0; }'
        + '.section { margin-bottom: 18px; }'
        + '.section h3 { font-size: 15px; color: #1e3a5f; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin: 0 0 10px 0; }'
        + '.info-table { width: 100%; border-collapse: collapse; font-size: 12px; }'
        + '.info-table td { padding: 5px 10px; border: 1px solid #e2e8f0; }'
        + '.info-table .label { background: #f8fafc; font-weight: 600; color: #475569; width: 160px; }'
        + '.score-box { display: inline-block; text-align: center; padding: 12px 20px; border-radius: 8px; margin-right: 12px; }'
        + '.score-box .val { font-size: 28px; font-weight: 800; }'
        + '.score-box .lbl { font-size: 10px; color: #64748b; margin-top: 2px; }'
        + '.ai-summary h4 { font-size: 13px; color: #1e3a5f; margin: 14px 0 6px 0; }'
        + '.ai-summary p { margin: 0 0 8px 0; font-size: 12px; }'
        + '.ai-summary ul, .ai-summary ol { margin: 4px 0 8px 0; padding-left: 20px; font-size: 12px; }'
        + '.ai-summary li { margin-bottom: 3px; }'
        + '.footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 10px; color: #94a3b8; padding: 8px 0; border-top: 1px solid #e2e8f0; }'
        + '.print-bar { background: #f1f5f9; padding: 10px 40px; display: flex; gap: 10px; align-items: center; border-bottom: 1px solid #e2e8f0; }'
        + '.print-bar button { padding: 6px 16px; border: 1px solid #d1d5db; border-radius: 6px; background: white; cursor: pointer; font-size: 13px; transition: background 0.2s, border-color 0.2s; }'
        + '.print-bar button:hover { background: ' + themeHeaderColor + '; color: white; border-color: ' + themeHeaderColor + '; }'
        + '.print-bar .btn-primary { background: ' + themeFooterColor + '; color: white; border-color: ' + themeFooterColor + '; }'
        + '.print-bar .btn-primary:hover { background: ' + themeHeaderColor + '; border-color: ' + themeHeaderColor + '; }'
        + '</style></head><body>';

    // Print toolbar
    reportHtml += '<div class="print-bar no-print">'
        + '<button class="btn-primary" data-print>&#128424; Print / Save PDF</button>'
        + '<button data-close-window>Close</button>'
        + '<span style="margin-left:auto;font-size:12px;color:#64748b;">Use your browser\'s Print dialog to save as PDF</span>'
        + '</div>';

    reportHtml += '<div class="report-page">';

    // Header with logo
    reportHtml += '<div class="header">'
        + '<div><img src="' + logoUrl + '" alt="Logo"><h1 class="report-title" style="margin-top:10px;">Vendor Security Assessment</h1>'
        + '<p class="report-subtitle">Executive Summary Report</p></div>'
        + '<div class="header-right"><strong>' + esc(vendorName) + '</strong><br>' + esc(vendorDomain) + '<br><br>Report Date: ' + esc(reportDate) + '</div>'
        + '</div>';

    // Vendor Information
    reportHtml += '<div class="section"><h3>Vendor Information</h3>'
        + '<table class="info-table">'
        + '<tr><td class="label">Vendor Name</td><td>' + esc(vendorName) + '</td><td class="label">Domain</td><td>' + esc(vendorDomain) + '</td></tr>'
        + '<tr><td class="label">Vendor Type</td><td>' + esc(vendorType) + '</td><td class="label">Status</td><td>' + esc(vendorStatus) + '</td></tr>'
        + '<tr><td class="label">Tier</td><td>' + esc(vendorTier) + '</td><td class="label">Stakeholder</td><td>' + esc(stakeholder) + '</td></tr>'
        + '</table></div>';

    // Score Summary
    reportHtml += '<div class="section"><h3>Score Summary</h3><div>';
    if (hasUg) {
        const gradeColors = {A:'#16a34a',B:'#22c55e',C:'#eab308',D:'#ea580c',F:'#dc2626'};
        const gc = gradeColors[ugGrade] || '#6b7280';
        reportHtml += '<div class="score-box" style="border:2px solid ' + gc + ';">'
            + '<div class="val" style="color:' + gc + ';">' + esc(ugScore) + '</div>'
            + '<div class="lbl">' + esc(ugName) + ' Score</div>'
            + '<div style="font-size:20px;font-weight:700;color:' + gc + ';margin-top:2px;">Grade ' + esc(ugGrade) + '</div>'
            + '</div>';
    }
    if (hasSh) {
        const gradeColors = {A:'#16a34a',B:'#22c55e',C:'#eab308',D:'#ea580c',F:'#dc2626'};
        const gc2 = gradeColors[shGrade] || '#6b7280';
        reportHtml += '<div class="score-box" style="border:2px solid ' + gc2 + ';">'
            + '<div class="val" style="color:' + gc2 + ';">' + shScore + '%</div>'
            + '<div class="lbl">' + esc(shName) + ' Score' + tlHtml + '</div>'
            + '<div style="font-size:20px;font-weight:700;color:' + gc2 + ';margin-top:2px;">Grade ' + esc(shGrade) + '</div>'
            + '</div>';
    }
    reportHtml += '</div>';

    // Risk counts
    if (hasUg) {
        reportHtml += '<div style="margin-top:12px;"><h4 style="font-size:12px;color:#555;margin:0 0 4px 0;">' + esc(ugName) + ' Risk Counts</h4>' + riskCountsHtml + '</div>';
    }
    if (hasSh) {
        reportHtml += '<div style="margin-top:12px;"><h4 style="font-size:12px;color:#555;margin:0 0 4px 0;">' + esc(shName) + ' Infrastructure</h4>'
            + '<table style="width:100%;border-collapse:collapse;font-size:12px;">'
            + '<tr><td style="padding:4px 0;color:#555;">Open Ports</td><td style="text-align:right;font-weight:700;">' + shPorts + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#555;">Total Vulnerabilities</td><td style="text-align:right;font-weight:700;">' + shVulns + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#991b1b;">Critical CVEs</td><td style="text-align:right;font-weight:700;">' + shCritVulns + '</td></tr>'
            + '<tr><td style="padding:4px 0;color:#dc2626;">High CVEs</td><td style="text-align:right;font-weight:700;">' + shHighVulns + '</td></tr>'
            + '</table></div>';
    }

    // Category scores
    if (hasUg) reportHtml += catBars(ugCategories, ugName, 100);
    if (hasSh) reportHtml += catBars(shCategories, shName, 100);

    reportHtml += '</div>';

    // Helper functions for FAIR formatting
    function fmtDollar(v) { if (!v) return '-'; const n = parseFloat(v); return isNaN(n) ? esc(String(v)) : '$' + n.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0}); }
    function fmtNum(v) { if (!v) return '-'; const n = parseFloat(v); return isNaN(n) ? esc(String(v)) : n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }

    // FAIR Analysis section
    if (hasFair) {
        const riskColors = {Critical:'#991b1b',High:'#c2410c',Medium:'#b45309',Low:'#166534'};
        const riskBgs = {Critical:'#fef2f2',High:'#fff7ed',Medium:'#fffbeb',Low:'#f0fdf4'};
        const rl = fairData.riskLevel || '-';
        const rlc = riskColors[rl] || '#6b7280';
        const rlb = riskBgs[rl] || '#f3f4f6';

        reportHtml += '<div class="section"><h3>FAIR Analysis</h3>';

        // Scope of Work
        if (fairData.scopeOfWork) {
            reportHtml += '<div style="margin-bottom:14px;"><h4 style="font-size:12px;color:#555;margin:0 0 6px 0;">Scope of Work</h4>'
                + '<p style="font-size:12px;margin:0;color:#374151;">' + esc(fairData.scopeOfWork) + '</p></div>';
        }

        // FAIR metrics table
        reportHtml += '<table class="info-table">'
            + '<tr><td class="label">Risk Level</td><td><span style="display:inline-block;padding:2px 10px;border-radius:4px;background:' + rlb + ';color:' + rlc + ';font-weight:600;font-size:12px;">' + esc(rl) + '</span></td>'
            + '<td class="label">Status</td><td>' + esc(fairData.status || '-') + '</td></tr>'
            + '<tr><td class="label">Annual Loss Expectancy (ALE)</td><td><strong>' + fmtDollar(fairData.ale) + '</strong></td>'
            + '<td class="label">Loss Event Frequency (LEF)</td><td>' + fmtNum(fairData.lef) + '</td></tr>'
            + '<tr><td class="label">Primary Loss Magnitude (PLM)</td><td>' + fmtDollar(fairData.plm) + '</td>'
            + '<td class="label">Secondary Loss Magnitude (SLM)</td><td>' + fmtDollar(fairData.slm) + '</td></tr>'
            + '<tr><td class="label">Recommended Cyber Insurance</td><td><strong>' + fmtDollar(fairData.recommendedCoverage) + '</strong></td>'
            + '<td class="label">Current Vendor Coverage</td><td>' + fmtDollar(fairData.cyberInsurance) + '</td></tr>'
            + '</table></div>';
    }

    // AI-generated executive summary
    reportHtml += '<div class="section page-break">'
        + '<div class="ai-summary">' + aiSummary + '</div></div>';

    // Footer with page numbers (CSS counter)
    reportHtml += '</div>';
    reportHtml += '<style>'
        + 'body { counter-reset: page; }'
        + '@media print { @page { @bottom-center { content: "Page " counter(page); } } }'
        + '.page-number { display: none; }'
        + '@media print { .page-number { display: block; position: fixed; bottom: 10px; right: 15mm; font-size: 10px; color: #94a3b8; } }'
        + '</style>';
    reportHtml += '<div class="page-number"></div>';
    reportHtml += '<div class="footer no-print" style="position:fixed;bottom:0;left:0;right:0;text-align:center;padding:8px;background:white;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8;">Confidential - ' + esc(vendorName) + ' Security Assessment - ' + esc(reportDate) + '</div>';
    reportHtml += '</body></html>';

    // Write report to the target window, then attach event listeners
    // directly from the parent context (inline scripts are blocked by CSP)
    function writeReportAndBind(targetWindow) {
        targetWindow.document.open();
        targetWindow.document.write(reportHtml);
        targetWindow.document.close();
        var printBtn = targetWindow.document.querySelector('[data-print]');
        if (printBtn) printBtn.addEventListener('click', function() { targetWindow.print(); });
        var closeBtn = targetWindow.document.querySelector('[data-close-window]');
        if (closeBtn) closeBtn.addEventListener('click', function() { targetWindow.close(); });
    }

    if (!w || w.closed) {
        var w2 = window.open('', '_blank');
        if (!w2) { alert('Please allow popups for this site to view the report.'); return; }
        writeReportAndBind(w2);
    } else {
        writeReportAndBind(w);
    }
}
</script>
<?php endif; ?>
