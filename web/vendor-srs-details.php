<?php
/**
 * SRS Vendor Details - The Full Dossier on a Single Vendor's Security Posture
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is where you go when you want to know EVERYTHING about a specific vendor's
 * security rating. It's basically the vendor's permanent record. You get the current
 * UpGuard score with a big fat letter grade, a trend chart showing score history over
 * time (so you can see if they're getting better or slowly catching fire), risk counts
 * broken down by severity (critical/high/medium/low/info), category-level scores,
 * and a table of every identified vulnerability. Oh, and you can edit the vendor's
 * tier, type, status, and stakeholder right from here because who wants to click
 * through five pages just to change a dropdown? Also ties into FAIR analysis and
 * vendor assessments because we believe in one-stop shopping.
 */

// Standard init: load the framework and demand authentication
require_once 'includes/init.php';
requireAuth();

// Assemble the Justice League of singleton instances
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// Grab the vendor ID from the URL -- no ID means you probably got here by accident
$vendorId = isset($_GET['id']) ? intval($_GET['id']) : 0;

require __DIR__ . '/includes/pages/vendor-srs-details/access.php';

if (!$vendorId) {
    redirect('vendor-onboarding-list.php');
}

// Fetch the full vendor record from the database. If they don't exist, bail out.
$vendor = $db->fetchOne(
    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
    [':id' => $vendorId]
);

if (!$vendor) {
    redirect('vendor-onboarding-list.php?error=not_found');
}

// Spin up the SRS service for scoring operations
require_once __DIR__ . '/includes/classes/SRSService.php';
$srsService = new SRSService();

// Spin up Shodan service if available
require_once __DIR__ . '/includes/classes/ShodanService.php';
$shodanService = new ShodanService();
$shodanAvailable = $shodanService->isAvailable();
$shodanName = $shodanService->getScoringConfig()['display_name'] ?? 'Shodan';
$upguardName = $srsService->getScoringConfig()['display_name'] ?? t('common.outside_rating');

// Check if cron-based rescoring is enabled for either service
$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'upguard_use_cron'");
$upguardUseCron = ($_cronRow && $_cronRow['config_value'] === '1');
$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'shodan_use_cron'");
$shodanUseCron = ($_cronRow && $_cronRow['config_value'] === '1');

// Detect where the user came from so the "Back" button actually goes back to
// wherever they were, not just a hardcoded page. It's called being a good host.
$referrer = $_SERVER['HTTP_REFERER'] ?? '';
$backUrl = 'vendor-srs-list.php'; // Default fallback
$backTitle = 'SRS Vendor List'; // Default title

if (!empty($referrer)) {
    // Extract the page name from referrer
    $referrerPath = parse_url($referrer, PHP_URL_PATH);
    $referrerPage = basename($referrerPath);

    // Map page names to titles
    $pageTitles = [
        'index.php' => 'Dashboard',
        'cyber-todo.php' => 'Cyber To-Do',
        'vendor-srs-list.php' => 'SRS Vendor List',
        'vendor-onboarding-list.php' => 'Vendor Onboarding',
        'vendor-onboarding.php' => 'Vendor Details',
        'fair_dashboard.php' => 'FAIR Dashboard',
        'reports.php' => 'Reports'
    ];

    if (isset($pageTitles[$referrerPage])) {
        $backUrl = $referrerPage;
        $backTitle = $pageTitles[$referrerPage];

        // Preserve query string if present
        $referrerQuery = parse_url($referrer, PHP_URL_QUERY);
        if (!empty($referrerQuery)) {
            $backUrl .= '?' . $referrerQuery;
        }
    }
}

$error = '';
$success = '';
$restoreScroll = 0;

require __DIR__ . '/includes/pages/vendor-srs-details/actions.php';

require __DIR__ . '/includes/pages/vendor-srs-details/data.php';

require __DIR__ . '/includes/pages/vendor-srs-details/helpers.php';
// If no data in 90 days but we have score history, use all history for trend
if (empty($trendData) && !empty($scoreHistory)) {
    $trendData = array_reverse(array_map(function($h) {
        return [
            'date' => date('Y-m-d', strtotime($h['scored_at'])),
            'score' => (int)$h['score'],
            'grade' => $h['score_grade']
        ];
    }, $scoreHistory));
}

$csrfToken = $security->generateCSRFToken();
?>
<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/head.php'; ?>
<body>
    <div class="page">
<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/header.php'; ?>

        <?php if ($latestScore || $shodanLatestScore): ?>
<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/summary-grid.php'; ?>

            <?php if ($fairAnalysis): ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.fair_analysis')); ?></h3>
                    <div style="display: flex; gap: 8px;">
                        <a href="download-pdf.php?id=<?php echo intval($fairAnalysis['id']); ?>" target="_blank" class="btn btn-secondary" style="padding: 5px 14px; font-size: 12px; text-decoration: none;"><?php echo e(t('vendor-srs-details.view_pdf')); ?></a>
                        <?php if (!$isStakeholderView && canUseFair() && FairAnalysisAccess::mayEdit((int)$fairAnalysis['user_id'], (int)$user['id'])): ?><a href="fair-analysis.php?id=<?php echo intval($fairAnalysis['id']); ?>" target="_blank" class="btn btn-secondary" style="padding: 5px 14px; font-size: 12px; text-decoration: none;"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                    </div>
                </div>
                <table style="font-size: 12px; margin-top: 12px;">
                    <thead>
                        <tr>
                            <th><?php echo e(t('vendor-srs-details.col_status')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_risk_level')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_lef')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_ale')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_iso27001')); ?></th>
                            <th><?php echo e(t('vendor-srs-details.col_created')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <span class="badge" style="background: <?php echo $fairAnalysis['status'] === 'completed' ? '#dcfce7' : '#fef3c7'; ?>; color: <?php echo $fairAnalysis['status'] === 'completed' ? '#166534' : '#92400e'; ?>;">
                                    <?php echo e(ucfirst($fairAnalysis['status'] ?? 'Draft')); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $riskLevel = $fairAnalysis['risk_output'] ?? '-';
                                $riskColor = '#6b7280';
                                $riskBg = '#f3f4f6';
                                if ($riskLevel === 'Critical') { $riskColor = '#991b1b'; $riskBg = '#fef2f2'; }
                                elseif ($riskLevel === 'High') { $riskColor = '#c2410c'; $riskBg = '#fff7ed'; }
                                elseif ($riskLevel === 'Medium') { $riskColor = '#b45309'; $riskBg = '#fffbeb'; }
                                elseif ($riskLevel === 'Low') { $riskColor = '#166534'; $riskBg = '#f0fdf4'; }
                                ?>
                                <span class="badge" style="background: <?php echo $riskBg; ?>; color: <?php echo $riskColor; ?>;">
                                    <?php echo e($riskLevel); ?>
                                </span>
                            </td>
                            <td><?php echo !empty($fairAnalysis['loss_event_frequency']) ? e(formatFrequency($fairAnalysis['loss_event_frequency'])) : '-'; ?></td>
                            <td><?php echo !empty($fairAnalysis['ale']) ? '$' . e(number_format((float)$fairAnalysis['ale'], 0)) : '-'; ?></td>
                            <td>
                                <?php if ($fairAnalysis['iso_27001_certified']): ?>
                                    <span style="color: #166534;">&#10003; <?php echo e(t('vendor-srs-details.yes')); ?></span>
                                <?php else: ?>
                                    <span style="color: #999;"><?php echo e(t('vendor-srs-details.no')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($fairAnalysis['created_at'])); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php $trendScores = count($trendData) + count($shodanTrendData); ?>
            <?php if ($trendScores >= 1): ?>
            <div class="card">
                <h3>Score Trend (<?php echo $trendingDays; ?> Days)<?php echo $trendScores > 1 ? ' - ' . $trendScores . ' scores' : ''; ?></h3>
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
            <?php endif; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/risks.php'; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/subdomains.php'; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/technologies.php'; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/findings.php'; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/history.php'; ?>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/export-data.php'; ?>

        <?php else: ?>
            <div class="card">
                <div class="no-data">
                    <div class="icon"><img src="app/icons/bar-chart-square-02.svg" alt="" width="32" height="32"></div>
                    <h3><?php echo e(t('vendor-srs-details.no_score_data')); ?></h3>
                    <p><?php echo e(t('vendor-srs-details.no_score_data_desc')); ?></p>
                    <?php if (empty($vendor['vendor_domain'])): ?>
                        <p style="color: #dc2626;"><?php echo e(t('vendor-srs-details.domain_required_note')); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Modals (Tier, Type, Status, Stakeholder) -->
    <?php if (!$isStakeholderView): ?>
    <?php include __DIR__ . '/includes/partials/srs-modals.php'; ?>
    <?php endif; ?>

    <?php if (count($trendData) >= 1 || count($shodanTrendData) >= 1): ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Store trend data for use after Chart.js loads
        window.trendChartData = <?php echo json_encode($trendData); ?>;
        window.shodanTrendData = <?php echo json_encode($shodanTrendData); ?>;
        window.trendChartMaxScore = <?php echo intval($upguardMaxScore); ?>;
        window.trendChartColor = <?php echo json_encode($theme['header_color']); ?>;
        window.upguardDisplayMode = <?php echo json_encode($upguardDisplayMode); ?>;
        window.upguardName = <?php echo json_encode($upguardName); ?>;
        window.shodanName = <?php echo json_encode($shodanName); ?>;

        function initTrendChart() {
            try {
                const trendData = window.trendChartData;
                const shodanData = window.shodanTrendData;
                const maxScore = window.trendChartMaxScore;
                const displayMode = window.upguardDisplayMode || 'raw';
                const isPercentage = displayMode === 'percentage';

                if ((!trendData || trendData.length === 0) && (!shodanData || shodanData.length === 0)) {
                    console.warn('No trend data available');
                    return;
                }

                const canvas = document.getElementById('trendChart');
                if (!canvas) {
                    console.error('Canvas element not found');
                    return;
                }

                if (typeof Chart === 'undefined') {
                    console.error('Chart.js not loaded');
                    document.getElementById('trendChart').parentElement.innerHTML = '<p style="text-align: center; color: #666; padding: 20px;">Chart library not available</p>';
                    return;
                }

                // Merge all dates from both datasets for labels
                const allDates = new Set();
                if (trendData) trendData.forEach(d => allDates.add(d.date));
                if (shodanData) shodanData.forEach(d => allDates.add(d.date));
                const labels = Array.from(allDates).sort();

                // Build datasets
                const datasets = [];
                const ugName = window.upguardName || '';
                const shName = window.shodanName || '';

                if (trendData && trendData.length > 0) {
                    const upguardMap = {};
                    trendData.forEach(d => {
                        upguardMap[d.date] = isPercentage && maxScore > 0
                            ? Math.floor((d.score / maxScore) * 100)
                            : d.score;
                    });
                    datasets.push({
                        label: isPercentage ? ugName + ' Score (%)' : ugName + ' Score',
                        data: labels.map(d => upguardMap[d] ?? null),
                        borderColor: window.trendChartColor,
                        backgroundColor: window.trendChartColor + '20',
                        fill: false,
                        tension: 0.3,
                        pointRadius: 6,
                        pointHoverRadius: 8,
                        borderWidth: 2,
                        spanGaps: true,
                        yAxisID: 'y'
                    });
                }

                const hasUpguard = trendData && trendData.length > 0;

                if (shodanData && shodanData.length > 0) {
                    const shodanMap = {};
                    shodanData.forEach(d => { shodanMap[d.date] = d.score; });
                    datasets.push({
                        label: shName + ' Score (%)',
                        data: labels.map(d => shodanMap[d] ?? null),
                        borderColor: '#0ea5e9',
                        backgroundColor: '#0ea5e920',
                        fill: false,
                        tension: 0.3,
                        pointRadius: 6,
                        pointHoverRadius: 8,
                        borderWidth: 2,
                        borderDash: hasUpguard ? [5, 3] : [],
                        spanGaps: true,
                        yAxisID: hasUpguard ? 'y2' : 'y'
                    });
                }

                // Add average score line when both platforms have data
                const hasBoth = hasUpguard && shodanData && shodanData.length > 0;
                if (hasBoth) {
                    const upguardPctMap = {};
                    trendData.forEach(d => {
                        upguardPctMap[d.date] = maxScore > 0 ? Math.floor((d.score / maxScore) * 100) : 0;
                    });
                    const shodanMap = {};
                    shodanData.forEach(d => { shodanMap[d.date] = d.score; });

                    const avgData = labels.map(d => {
                        const ug = upguardPctMap[d];
                        const sh = shodanMap[d];
                        if (ug !== undefined && sh !== undefined) return Math.round((ug + sh) / 2);
                        if (ug !== undefined) return ug;
                        if (sh !== undefined) return sh;
                        return null;
                    });

                    datasets.push({
                        label: <?php echo json_encode(t('vendor-srs-details.chart_avg_score')); ?>,
                        data: avgData,
                        borderColor: '#8b5cf6',
                        backgroundColor: '#8b5cf620',
                        fill: false,
                        tension: 0.3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2,
                        borderDash: [2, 2],
                        spanGaps: true,
                        yAxisID: 'y2'
                    });
                }

                const ctx = canvas.getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: { labels: labels, datasets: datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                min: 0,
                                max: (hasUpguard ? (isPercentage ? 100 : maxScore) : 100),
                                position: 'left',
                                title: {
                                    display: true,
                                    text: hasBoth
                                        ? (isPercentage ? ugName + ' (%)' : ugName + ' Score')
                                        : (hasUpguard ? (isPercentage ? 'Score (%)' : 'Score') : shName + ' (%)')
                                }
                            },
                            y2: {
                                min: 0,
                                max: 100,
                                position: 'right',
                                display: hasBoth,
                                title: {
                                    display: hasBoth,
                                    text: shName + ' / Avg (%)'
                                },
                                grid: {
                                    drawOnChartArea: false
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: <?php echo json_encode(t('vendor-srs-details.chart_axis_date')); ?>
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: datasets.length > 1
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const color = context.dataset.borderColor;
                                        const isPercentDataset = color === '#0ea5e9' || color === '#8b5cf6';
                                        const suffix = isPercentDataset ? '%' : (isPercentage ? '%' : '');
                                        return context.dataset.label + ': ' + context.parsed.y + suffix;
                                    }
                                }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error creating chart:', error);
            }
        }
    </script>
    <script src="app/js/chart.min.js"></script>
    <script nonce="<?php echo cspNonce(); ?>">
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initTrendChart);
        } else {
            initTrendChart();
        }
    </script>
    <?php endif; ?>

    <script src="app/js/vendor-search.js?v=3.1.0"></script>
    <?php if ($canDelete): ?>
    <script nonce="<?php echo cspNonce(); ?>">
        function deleteVendor() {
            const vendorName = <?php echo json_encode($vendor['vendor_name'] ?? 'this vendor'); ?>;
            if (!confirm('Are you sure you want to PERMANENTLY DELETE this vendor and all associated assessments, FAIR analyses, and SRS scores? This cannot be undone!')) return;
            if (!confirm('This is your final warning. Click OK to permanently delete "' + vendorName + '" and all related data.')) return;
            document.getElementById('deleteVendorForm').submit();
        }
    </script>
    <?php endif; ?>
    <script nonce="<?php echo cspNonce(); ?>">
        function clearScoreHistory() {
            if (!confirm('Are you sure you want to clear ALL score history (every source) for this vendor? This cannot be undone.')) return;
            document.getElementById('clearScoreHistoryForm').submit();
        }
    </script>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('vendor-srs-details.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-srs-details.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

<?php require __DIR__ . '/includes/pages/vendor-srs-details/view/exec-summary.php'; ?>
<script src="app/js/mobile-nav.js?v=3"></script>
<script nonce="<?php echo cspNonce(); ?>">
function scrollToSection(sectionId) {
    var el = document.getElementById(sectionId);
    if (!el) return;
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    el.style.transition = 'box-shadow 0.3s';
    el.style.boxShadow = '0 0 0 3px #fbbf24';
    setTimeout(function() { el.style.boxShadow = ''; }, 1200);
}
</script>
<script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
<script nonce="<?php echo cspNonce(); ?>">
document.querySelectorAll('.scroll-preserve-form').forEach(function(form) {
    form.addEventListener('submit', function() {
        var scrollInput = form.querySelector('input[name="_scroll"]');
        if (scrollInput) scrollInput.value = window.scrollY;
    });
});
</script>
<?php if ($restoreScroll > 0): ?>
<script nonce="<?php echo cspNonce(); ?>">window.scrollTo(0, <?php echo intval($restoreScroll); ?>);</script>
<?php endif; ?>
<?php if ($isRescoring): ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var vendorId = <?php echo $vendorId; ?>;
    var banner = document.getElementById('rescoreStatusBanner');

    // Poll for rescore completion every 3 seconds.
    // The cron/rescore-queue.php worker processes the job in the background.
    var pollInterval = setInterval(function() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'api-rescore-status.php?id=' + vendorId, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState !== 4) return;
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (!data.status) {
                        clearInterval(pollInterval);
                        window.location.href = 'vendor-srs-details.php?id=' + vendorId;
                    } else if (data.status && data.status.indexOf('processing') === 0 && banner) {
                        var span = banner.querySelector('span:last-child');
                        if (span && span.textContent.indexOf('Scoring in progress') === -1) {
                            span.textContent = span.textContent.replace('Waiting for background processor', 'Scoring in progress');
                        }
                        var cancelBtn = document.getElementById('cancelRescoreBtn');
                        if (cancelBtn) cancelBtn.closest('form').style.display = 'none';
                    }
                } catch (e) {}
            }
        };
        xhr.send();
    }, 3000);
})();
</script>
<?php endif; ?>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
<?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
