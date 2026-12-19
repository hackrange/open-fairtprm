/**
 * Legal > Contracts > Dashboard charts.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Reads the inert JSON block #clmDashData written by legal-clm-dashboard.php
 * and draws each chart with Chart.js. Labels are drawn on canvas (never as
 * HTML), and a click only follows links to known app pages built by the
 * server. Colors are a validated colorblind-safe set; every chart has a
 * table view on the page, so color never carries meaning alone.
 */
(function () {
    'use strict';
    var el = document.getElementById('clmDashData');
    if (!el || typeof Chart === 'undefined') return;
    var data;
    try { data = JSON.parse(el.textContent || '{}'); } catch (e) { return; }

    var C = { blue: '#257de0', orange: '#f47230', aqua: '#00b894', ink: '#191919', ink2: '#666666', grid: '#e7e7e7', critical: '#dc3c3d', surface: '#ffffff' };
    // Dark mode: light ink, faint grid, and the card's own color for the
    // gaps between marks.
    if (typeof window.fairThemeIsDark === 'function' && window.fairThemeIsDark()) {
      var card = document.querySelector('.db-card');
      C.ink = '#e3e6eb'; C.ink2 = '#aab1bc'; C.grid = 'rgba(255, 255, 255, 0.12)';
      C.surface = card ? getComputedStyle(card).backgroundColor : '#161616';
    }
    Chart.defaults.font.family = "'Roboto', sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = C.ink2;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.tooltip.backgroundColor = '#191919';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 6;
    Chart.defaults.plugins.tooltip.displayColors = true;
    Chart.defaults.plugins.tooltip.boxPadding = 4;
    Chart.defaults.plugins.legend.labels.boxWidth = 10;
    Chart.defaults.plugins.legend.labels.boxHeight = 10;
    Chart.defaults.plugins.legend.labels.useBorderRadius = true;
    Chart.defaults.plugins.legend.labels.borderRadius = 2;
    Chart.defaults.plugins.legend.labels.color = C.ink2;

    var nf0 = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 });
    var nf1 = new Intl.NumberFormat(undefined, { maximumFractionDigits: 1 });
    var compact = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });

    // Only same-origin app pages the server builds; anything else is ignored.
    function safeLink(href) {
        if (typeof href !== 'string') return null;
        return /^(legal-contracts\.php|legal-contract\.php|vendor-onboarding\.php)\?[A-Za-z0-9_=&%.\-]*$/.test(href) ? href : null;
    }
    function go(href) { var h = safeLink(href); if (h) window.location.href = h; }

    function bar(color) {
        return { backgroundColor: color, hoverBackgroundColor: color, borderRadius: 4, borderSkipped: 'start',
                 maxBarThickness: 28, categoryPercentage: 0.8, barPercentage: 0.9, borderWidth: 0 };
    }
    function axes(horizontal, valueFmt) {
        var value = { beginAtZero: true, grid: { color: C.grid, drawTicks: false }, border: { display: false },
                      ticks: { precision: 0, padding: 6, callback: valueFmt || function (v) { return compact.format(v); } } };
        var cat = { grid: { display: false }, border: { color: C.grid }, ticks: { padding: 4, autoSkip: !horizontal,
                    callback: function (v) { var l = String(this.getLabelForValue(v)); return l.length > 30 ? l.slice(0, 29) + '\u2026' : l; } } };
        return horizontal ? { x: value, y: cat } : { x: cat, y: value };
    }
    function make(id, cfg) {
        var cv = document.getElementById(id);
        if (!cv) return null;
        cfg.options = cfg.options || {};
        cfg.options.interaction = cfg.options.interaction || { mode: 'nearest', intersect: false, axis: cfg.options.indexAxis === 'y' ? 'y' : 'x' };
        return new Chart(cv, cfg);
    }
    function clickTo(links, single) {
        return {
            onClick: function (evt, els) {
                if (single) { go(single); return; }
                if (els && els.length && links) go(links[els[0].index]);
            },
            onHover: function (evt, els) {
                var t = evt.native && evt.native.target;
                if (t) t.style.cursor = (single || (els && els.length && links && safeLink(links[els[0].index]))) ? 'pointer' : 'default';
            }
        };
    }
    function merge(a, b) { for (var k in b) if (Object.prototype.hasOwnProperty.call(b, k)) a[k] = b[k]; return a; }

    // Pipeline: contracts in each status (one series).
    if (data.pipeline) {
        make('dbPipeline', {
            type: 'bar',
            data: { labels: data.pipeline.labels, datasets: [merge({ data: data.pipeline.values, label: '' }, bar(C.blue))] },
            options: merge({ indexAxis: 'y', scales: axes(true), plugins: { legend: { display: false } } }, clickTo(data.pipeline.links))
        });
    }

    // Next 12 months: expirations and notice deadlines (two series, one axis).
    if (data.renewals) {
        make('dbRenewals', {
            type: 'bar',
            data: { labels: data.renewals.labels, datasets: [
                merge({ data: data.renewals.expirations, label: data.renewals.s_expirations }, bar(C.blue)),
                merge({ data: data.renewals.notices, label: data.renewals.s_notices }, bar(C.orange))
            ] },
            options: merge({ scales: axes(false), plugins: { legend: { position: 'top', align: 'end' } } }, clickTo(null, data.renewals.link))
        });
        make('dbValueExp', {
            type: 'bar',
            data: { labels: data.renewals.labels, datasets: [merge({ data: data.renewals.value, label: data.renewals.s_value }, bar(C.blue))] },
            options: merge({ scales: axes(false), plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return ' ' + nf0.format(c.parsed.y) + ' ' + data.renewals.s_value; } } } } },
                clickTo(null, data.renewals.link))
        });
    }

    // Average days in each stage.
    if (data.stages) {
        make('dbStages', {
            type: 'bar',
            data: { labels: data.stages.labels, datasets: [merge({ data: data.stages.values, label: data.stages.s_days }, bar(C.blue))] },
            options: merge({ indexAxis: 'y', scales: axes(true, function (v) { return nf0.format(v); }), plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return ' ' + nf1.format(c.parsed.x) + ' ' + data.stages.s_days; } } } } },
                clickTo(data.stages.links))
        });
    }

    // Signed per month (change over time: a line with visible points).
    if (data.executed) {
        make('dbExecuted', {
            type: 'line',
            data: { labels: data.executed.labels, datasets: [{ data: data.executed.values, label: data.executed.s_signed, borderColor: C.blue,
                backgroundColor: 'rgba(37,125,224,0.10)', fill: true, tension: 0.3, cubicInterpolationMode: 'monotone', borderWidth: 2, pointRadius: 4, pointHoverRadius: 6,
                pointBackgroundColor: C.blue, pointBorderColor: C.surface, pointBorderWidth: 2 }] },
            options: { scales: axes(false), plugins: { legend: { display: false } }, interaction: { mode: 'index', intersect: false } }
        });
    }

    // Value in force by vendor (top 10).
    if (data.vendors) {
        make('dbVendors', {
            type: 'bar',
            data: { labels: data.vendors.labels, datasets: [merge({ data: data.vendors.values, label: data.vendors.s_value }, bar(C.blue))] },
            options: merge({ indexAxis: 'y', scales: axes(true), plugins: { legend: { display: false },
                tooltip: { callbacks: { label: function (c) { return ' ' + nf0.format(c.parsed.x) + ' ' + data.vendors.s_value; } } } } },
                clickTo(data.vendors.links))
        });
    }

    // Contracts by type (open and in force).
    if (data.types) {
        make('dbTypes', {
            type: 'bar',
            data: { labels: data.types.labels, datasets: [merge({ data: data.types.values, label: '' }, bar(C.blue))] },
            options: merge({ indexAxis: 'y', scales: axes(true), plugins: { legend: { display: false } } }, clickTo(data.types.links))
        });
    }

    // Renewal decisions for contracts in the renewal window.
    if (data.decisions) {
        make('dbDecisions', {
            type: 'bar',
            data: { labels: data.decisions.labels, datasets: [merge({ data: data.decisions.values, label: '' }, bar(C.blue))] },
            options: merge({ indexAxis: 'y', scales: axes(true), plugins: { legend: { display: false } } }, clickTo(null, data.decisions.link))
        });
    }

    // Playbook gaps: missing and deviating clauses (stacked, two series, a 2px surface gap between segments).
    if (data.gaps) {
        var g1 = merge({ data: data.gaps.missing, label: data.gaps.s_missing, stack: 's' }, bar(C.blue));
        var g2 = merge({ data: data.gaps.deviates, label: data.gaps.s_deviates, stack: 's' }, bar(C.orange));
        g1.borderWidth = g2.borderWidth = { right: 2 }; g1.borderColor = g2.borderColor = C.surface;
        g1.borderSkipped = g2.borderSkipped = false; g1.borderRadius = g2.borderRadius = 0;
        var gx = axes(true); gx.x.stacked = true; gx.y.stacked = true;
        make('dbGaps', {
            type: 'bar',
            data: { labels: data.gaps.labels, datasets: [g1, g2] },
            options: { indexAxis: 'y', scales: gx, plugins: { legend: { position: 'top', align: 'end' } } }
        });
    }

    // The currency selector applies on change too (the button stays for keyboard users).
    var cur = document.getElementById('db_cur');
    if (cur && cur.form) cur.addEventListener('change', function () { cur.form.submit(); });
})();
