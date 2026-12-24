<?php /*
   grc-risks.php: Page script: score calculation, autosave and event wiring. Included in place; runs in the page's
   scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Auto-calculate inherent score when likelihood/impact change
var likelihoodMap = {rare:1, unlikely:2, possible:3, likely:4, almost_certain:5};
var impactMap = {insignificant:1, minor:2, moderate:3, major:4, catastrophic:5};
var lSel = document.getElementById('likelihood');
var iSel = document.getElementById('impact');
var scoreDisp = document.getElementById('inherent-score-display');
if (lSel && iSel && scoreDisp) {
    function updateScore() {
        var score = (likelihoodMap[lSel.value] || 3) * (impactMap[iSel.value] || 3);
        scoreDisp.textContent = score;
    }
    lSel.addEventListener('change', updateScore);
    iSel.addEventListener('change', updateScore);
}

// Autosave every 30 seconds for forms with class .grc-autosave-form
var autosaveTimer;
document.querySelectorAll('.grc-autosave-form').forEach(function(form) {
    form.addEventListener('input', function() {
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(function() { grcAutosave(form); }, 5000);
    });
});
function grcAutosave(form) {
    var data = {};
    new FormData(form).forEach(function(v, k) { if (k !== 'csrf_token') data[k] = v; });
    fetch('/api/grc-autosave.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            csrf_token: document.querySelector('input[name=csrf_token]').value,
            form_type: form.dataset.formType || 'unknown',
            form_id: form.dataset.formId || null,
            draft_data: data
        })
    }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.csrf_token) document.querySelector('input[name=csrf_token]').value = d.csrf_token;
        var indicator = form.querySelector('.autosave-status');
        if (indicator) { indicator.textContent = <?php echo json_encode(t('grc-risks.js_draft_saved')); ?>; setTimeout(function() { indicator.textContent = ''; }, 3000); }
    });
}

// --- Risk Register: Search, Heatmap Filter, Sorting, Pagination ---
// All event listeners attached via addEventListener (CSP-safe, no inline handlers)
(function() {
    var rows = Array.prototype.slice.call(document.querySelectorAll('tr.risk-row'));
    if (!rows.length) return;

    var currentPage = 1;
    var perPage = 25;
    var heatmapLikelihood = null;
    var heatmapImpact = null;
    var sortKey = null;
    var sortDir = 'asc';
    var likelihoodLabels = {1:<?php echo json_encode(t('grc-risks.label_rare')); ?>, 2:<?php echo json_encode(t('grc-risks.label_unlikely')); ?>, 3:<?php echo json_encode(t('grc-risks.label_possible')); ?>, 4:<?php echo json_encode(t('grc-risks.label_likely')); ?>, 5:<?php echo json_encode(t('grc-risks.label_almost_certain')); ?>};
    var impactLabels = {1:<?php echo json_encode(t('grc-risks.label_insignificant')); ?>, 2:<?php echo json_encode(t('grc-risks.label_minor')); ?>, 3:<?php echo json_encode(t('grc-risks.label_moderate')); ?>, 4:<?php echo json_encode(t('grc-risks.label_major')); ?>, 5:<?php echo json_encode(t('grc-risks.label_catastrophic')); ?>};

    var searchTitle = document.getElementById('searchTitle');
    var searchControls = document.getElementById('searchControls');
    var filterCategory = document.getElementById('filterCategory');
    var filterLikelihood = document.getElementById('filterLikelihood');
    var filterImpact = document.getElementById('filterImpact');
    var filterTreatment = document.getElementById('filterTreatment');
    var clearBtn = document.getElementById('clearFiltersBtn');
    var heatmapLabel = document.getElementById('heatmapFilterLabel');
    var pageInfo = document.getElementById('pageInfo');
    var paginationControls = document.getElementById('paginationControls');
    var perPageSelect = document.getElementById('perPageSelect');
    var tbody = document.querySelector('.grc-table tbody');
    var dropdownFilters = [filterCategory, filterLikelihood, filterImpact, filterTreatment];

    var numericKeys = {likelihood:1, impact:1, inherent:1, residual:1};

    function updateDropdownStyles() {
        dropdownFilters.forEach(function(sel) {
            if (sel) sel.classList.toggle('filter-active', sel.value !== '');
        });
    }

    function getFilteredRows() {
        var titleQuery = searchTitle ? searchTitle.value.toLowerCase().trim() : '';
        var controlQuery = searchControls ? searchControls.value.toLowerCase().trim() : '';
        var catVal = filterCategory ? filterCategory.value : '';
        var likVal = filterLikelihood ? filterLikelihood.value : '';
        var impVal = filterImpact ? filterImpact.value : '';
        var treatVal = filterTreatment ? filterTreatment.value : '';
        var filtered = [];
        rows.forEach(function(row) {
            var matchTitle = !titleQuery || (row.dataset.title || '').indexOf(titleQuery) !== -1;
            var matchControls = !controlQuery || (row.dataset.controls || '').indexOf(controlQuery) !== -1;
            var matchCategory = !catVal || row.dataset.category === catVal;
            var matchLikelihood = !likVal || row.dataset.likelihood === likVal;
            var matchImpact = !impVal || row.dataset.impact === impVal;
            var matchTreatment = !treatVal || row.dataset.treatment === treatVal;
            var matchHeatmap = true;
            if (heatmapLikelihood !== null && heatmapImpact !== null) {
                matchHeatmap = parseInt(row.dataset.likelihood) === heatmapLikelihood && parseInt(row.dataset.impact) === heatmapImpact;
            }
            if (matchTitle && matchControls && matchCategory && matchLikelihood && matchImpact && matchTreatment && matchHeatmap) {
                filtered.push(row);
            }
        });
        return filtered;
    }

    function doSort(key, dir) {
        var isNumeric = key in numericKeys;
        rows.sort(function(a, b) {
            var aVal = a.dataset[key] || '';
            var bVal = b.dataset[key] || '';
            if (isNumeric) {
                aVal = parseFloat(aVal) || 0;
                bVal = parseFloat(bVal) || 0;
                return dir === 'asc' ? aVal - bVal : bVal - aVal;
            }
            aVal = aVal.toLowerCase();
            bVal = bVal.toLowerCase();
            if (aVal < bVal) return dir === 'asc' ? -1 : 1;
            if (aVal > bVal) return dir === 'asc' ? 1 : -1;
            return 0;
        });
        rows.forEach(function(row) { tbody.appendChild(row); });
    }

    function restoreDefaultSort() {
        rows.sort(function(a, b) {
            var aI = parseFloat(a.dataset.inherent) || 0;
            var bI = parseFloat(b.dataset.inherent) || 0;
            if (bI !== aI) return bI - aI;
            var aR = (a.dataset.ref || '').toLowerCase();
            var bR = (b.dataset.ref || '').toLowerCase();
            return aR < bR ? -1 : (aR > bR ? 1 : 0);
        });
        rows.forEach(function(row) { tbody.appendChild(row); });
    }

    function updateSortHeaders() {
        document.querySelectorAll('.grc-table th.sortable').forEach(function(th) {
            th.classList.remove('sort-asc', 'sort-desc');
            if (sortKey && th.dataset.sortKey === sortKey) {
                th.classList.add(sortDir === 'asc' ? 'sort-asc' : 'sort-desc');
            }
        });
    }

    function updateHeatmapSelection() {
        document.querySelectorAll('.heatmap-cell').forEach(function(cell) {
            cell.classList.remove('heatmap-selected');
            if (heatmapLikelihood !== null && parseInt(cell.dataset.likelihood) === heatmapLikelihood && parseInt(cell.dataset.impact) === heatmapImpact) {
                cell.classList.add('heatmap-selected');
            }
        });
    }

    function paginate(target) {
        var filtered = getFilteredRows();
        var totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
        if (target === 'prev') {
            currentPage = Math.max(1, currentPage - 1);
        } else if (target === 'next') {
            currentPage = Math.min(totalPages, currentPage + 1);
        } else {
            currentPage = parseInt(target) || 1;
        }
        renderTable();
        var table = document.querySelector('.grc-table');
        if (table) table.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function renderTable() {
        var filtered = getFilteredRows();
        var totalFiltered = filtered.length;
        var totalPages = Math.max(1, Math.ceil(totalFiltered / perPage));
        if (currentPage > totalPages) currentPage = totalPages;

        var start = (currentPage - 1) * perPage;
        var end = start + perPage;

        rows.forEach(function(row) { row.classList.add('risk-row-hidden'); });
        for (var i = 0; i < filtered.length; i++) {
            if (i >= start && i < end) {
                filtered[i].classList.remove('risk-row-hidden');
            }
        }

        if (pageInfo) {
            if (totalFiltered === 0) {
                pageInfo.textContent = <?php echo json_encode(t('grc-risks.js_no_risks_match')); ?>;
            } else {
                pageInfo.textContent = 'Showing ' + (start + 1) + '-' + Math.min(end, totalFiltered) + ' of ' + totalFiltered + ' risk' + (totalFiltered !== 1 ? 's' : '');
            }
        }

        // Build pagination buttons (no inline onclick - uses event delegation)
        if (paginationControls) {
            var html = '';
            html += '<button data-page="prev" ' + (currentPage <= 1 ? 'disabled' : '') + '>&laquo; ' + <?php echo json_encode(t('grc-risks.js_prev')); ?> + '</button>';
            var startPage = Math.max(1, currentPage - 2);
            var endPage = Math.min(totalPages, startPage + 4);
            if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);
            for (var p = startPage; p <= endPage; p++) {
                html += '<button data-page="' + p + '" class="' + (p === currentPage ? 'active' : '') + '">' + p + '</button>';
            }
            html += '<button data-page="next" ' + (currentPage >= totalPages ? 'disabled' : '') + '>' + <?php echo json_encode(t('grc-risks.js_next')); ?> + ' &raquo;</button>';
            paginationControls.innerHTML = html;
        }

        // Show/hide clear button
        var hasFilters = (searchTitle && searchTitle.value.trim() !== '') ||
                         (searchControls && searchControls.value.trim() !== '') ||
                         (filterCategory && filterCategory.value !== '') ||
                         (filterLikelihood && filterLikelihood.value !== '') ||
                         (filterImpact && filterImpact.value !== '') ||
                         (filterTreatment && filterTreatment.value !== '') ||
                         heatmapLikelihood !== null ||
                         sortKey !== null;
        if (clearBtn) clearBtn.classList.toggle('visible', hasFilters);

        // Show/hide heatmap label (no inline onclick - uses event delegation)
        if (heatmapLabel) {
            if (heatmapLikelihood !== null && heatmapImpact !== null) {
                heatmapLabel.innerHTML = <?php echo json_encode(t('grc-risks.js_heatmap_prefix')); ?> + ' ' + (likelihoodLabels[heatmapLikelihood] || heatmapLikelihood) + ' &times; ' + <?php echo json_encode(t('grc-risks.js_impact_label')); ?> + ' ' + (impactLabels[heatmapImpact] || heatmapImpact) + ' <span class="heatmap-dismiss" style="cursor:pointer;font-weight:bold;margin-left:4px;" title="' + <?php echo json_encode(t('grc-risks.js_remove_heatmap_filter')); ?> + '">&times;</span>';
                heatmapLabel.classList.add('visible');
            } else {
                heatmapLabel.classList.remove('visible');
            }
        }

        updateDropdownStyles();
        updateSortHeaders();
    }

    // --- Attach all event listeners (CSP-safe) ---

    // Text search inputs
    if (searchTitle) searchTitle.addEventListener('input', function() { currentPage = 1; renderTable(); });
    if (searchControls) searchControls.addEventListener('input', function() { currentPage = 1; renderTable(); });

    // Dropdown filters
    dropdownFilters.forEach(function(sel) {
        if (sel) sel.addEventListener('change', function() { currentPage = 1; renderTable(); });
    });

    // Clear Filters button
    if (clearBtn) clearBtn.addEventListener('click', function() {
        if (searchTitle) searchTitle.value = '';
        if (searchControls) searchControls.value = '';
        if (filterCategory) filterCategory.value = '';
        if (filterLikelihood) filterLikelihood.value = '';
        if (filterImpact) filterImpact.value = '';
        if (filterTreatment) filterTreatment.value = '';
        heatmapLikelihood = null;
        heatmapImpact = null;
        updateHeatmapSelection();
        sortKey = null;
        sortDir = 'asc';
        restoreDefaultSort();
        currentPage = 1;
        renderTable();
    });

    // Heatmap cell clicks
    document.querySelectorAll('.heatmap-cell').forEach(function(cell) {
        cell.addEventListener('click', function() {
            var l = parseInt(cell.dataset.likelihood);
            var imp = parseInt(cell.dataset.impact);
            if (heatmapLikelihood === l && heatmapImpact === imp) {
                heatmapLikelihood = null;
                heatmapImpact = null;
            } else {
                heatmapLikelihood = l;
                heatmapImpact = imp;
            }
            updateHeatmapSelection();
            currentPage = 1;
            renderTable();
        });
    });

    // Heatmap label dismiss (event delegation for dynamically-created X span)
    if (heatmapLabel) heatmapLabel.addEventListener('click', function(e) {
        if (e.target.classList.contains('heatmap-dismiss')) {
            heatmapLikelihood = null;
            heatmapImpact = null;
            updateHeatmapSelection();
            currentPage = 1;
            renderTable();
        }
    });

    // Sortable column headers
    document.querySelectorAll('.grc-table th.sortable').forEach(function(th) {
        th.addEventListener('click', function() {
            var key = th.dataset.sortKey;
            if (sortKey === key) {
                if (sortDir === 'asc') {
                    sortDir = 'desc';
                } else {
                    sortKey = null;
                    sortDir = 'asc';
                }
            } else {
                sortKey = key;
                sortDir = 'asc';
            }
            if (sortKey) {
                doSort(sortKey, sortDir);
            } else {
                restoreDefaultSort();
            }
            currentPage = 1;
            renderTable();
        });
    });

    // Pagination controls (event delegation for dynamically-created buttons)
    if (paginationControls) paginationControls.addEventListener('click', function(e) {
        var btn = e.target.closest('button[data-page]');
        if (btn && !btn.disabled) {
            paginate(btn.dataset.page);
        }
    });

    // Per-page select
    if (perPageSelect) perPageSelect.addEventListener('change', function() {
        perPage = parseInt(perPageSelect.value) || 25;
        currentPage = 1;
        renderTable();
    });

    // Delete risk confirm dialogs (event delegation)
    document.querySelectorAll('.delete-risk-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var ref = form.dataset.riskRef || '';
            if (!confirm(<?php echo json_encode(t('grc-risks.js_delete_confirm_prefix')); ?> + ref + <?php echo json_encode(t('grc-risks.js_delete_confirm_suffix')); ?>)) {
                e.preventDefault();
            }
        });
    });

    // CSV Download — exports the currently filtered/sorted rows
    var csvBtn = document.getElementById('downloadCsvBtn');
    if (csvBtn) csvBtn.addEventListener('click', function() {
        var filtered = getFilteredRows();
        var csvRows = [];
        // Header row
        csvRows.push([<?php echo json_encode(t('grc-risks.csv_reference')); ?>,<?php echo json_encode(t('grc-risks.csv_title')); ?>,<?php echo json_encode(t('grc-risks.csv_category')); ?>,<?php echo json_encode(t('grc-risks.csv_owner')); ?>,<?php echo json_encode(t('grc-risks.csv_likelihood')); ?>,<?php echo json_encode(t('grc-risks.csv_impact')); ?>,<?php echo json_encode(t('grc-risks.csv_inherent_score')); ?>,<?php echo json_encode(t('grc-risks.csv_residual_score')); ?>,<?php echo json_encode(t('grc-risks.csv_treatment')); ?>,<?php echo json_encode(t('grc-risks.csv_status')); ?>,<?php echo json_encode(t('grc-risks.csv_mitigating_controls')); ?>].join(','));
        var likLabels = {1:<?php echo json_encode(t('grc-risks.label_rare')); ?>,2:<?php echo json_encode(t('grc-risks.label_unlikely')); ?>,3:<?php echo json_encode(t('grc-risks.label_possible')); ?>,4:<?php echo json_encode(t('grc-risks.label_likely')); ?>,5:<?php echo json_encode(t('grc-risks.label_almost_certain')); ?>};
        var impLabels = {1:<?php echo json_encode(t('grc-risks.label_insignificant')); ?>,2:<?php echo json_encode(t('grc-risks.label_minor')); ?>,3:<?php echo json_encode(t('grc-risks.label_moderate')); ?>,4:<?php echo json_encode(t('grc-risks.label_major')); ?>,5:<?php echo json_encode(t('grc-risks.label_catastrophic')); ?>};
        // Text as the table shows it, quoted; a leading formula character is kept from running in a spreadsheet.
        function csvText(v) {
            v = String(v || '').trim();
            if (/^[=+\-@]./.test(v)) v = "'" + v;
            return v.replace(/"/g, '""');
        }
        filtered.forEach(function(row) {
            var cells = row.querySelectorAll('td');
            function cell(i) { return csvText(cells[i] ? cells[i].textContent : ''); }
            var ref = csvText(row.dataset.ref);
            var title = cell(1);
            var category = cell(2);
            var owner = cell(3);
            var likelihood = cell(4) || likLabels[parseInt(row.dataset.likelihood)] || '';
            var impact = cell(5) || impLabels[parseInt(row.dataset.impact)] || '';
            var inherent = row.dataset.inherent || '0';
            var residual = row.dataset.residual || '0';
            var treatment = cell(8);
            var status = cell(9);
            var controls = csvText(row.dataset.controlNames);
            csvRows.push([
                '"' + ref + '"',
                '"' + title + '"',
                '"' + category + '"',
                '"' + owner + '"',
                '"' + likelihood + '"',
                '"' + impact + '"',
                inherent,
                residual,
                '"' + treatment + '"',
                '"' + status + '"',
                '"' + controls + '"'
            ].join(','));
        });
        var blob = new Blob([csvRows.join('\r\n')], {type: 'text/csv;charset=utf-8;'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'risk-register-' + new Date().toISOString().slice(0,10) + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });

    // Initial render
    renderTable();
})();
</script>
<?php $draftType = 'risk_edit'; require __DIR__ . '/../../../partials/grc-draft-restore.php'; ?>
