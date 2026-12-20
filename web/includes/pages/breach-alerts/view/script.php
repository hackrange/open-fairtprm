<?php /*
   breach-alerts.php: Page script: scan progress polling, bulk selection and the action toolbar. Included in place;
   runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Toggle alert card expand/collapse
document.querySelectorAll('.alert-card-header').forEach(function(header) {
    header.addEventListener('click', function() {
        this.nextElementSibling.classList.toggle('open');
        var arrow = this.querySelector('.toggle-arrow');
        if (arrow) arrow.textContent = this.nextElementSibling.classList.contains('open') ? '\u25B2' : '\u25BC';
    });
});
// Resolve form - prompt for notes
document.querySelectorAll('.resolve-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        var n = prompt('Resolution notes:');
        if (!n) { e.preventDefault(); return; }
        form.querySelector('[name=resolution_notes]').value = n;
    });
});
// Keep a click on a control inside a clickable row from reaching the row.
// Wired here rather than with an inline onclick, which the CSP discards.
document.querySelectorAll('[data-stop-propagation]').forEach(function(el) {
    el.addEventListener('click', function(e) { e.stopPropagation(); });
});

// Confirm dialogs for data-confirm buttons
document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (!confirm(el.getAttribute('data-confirm'))) {
            e.preventDefault();
        }
    });
});

// Bulk multi-select (acknowledge / false positive / delete)
(function() {
    var toolbar = document.getElementById('bulk-toolbar');
    if (!toolbar) return;
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.bulk-cb'));
    var selectAll = document.getElementById('bulk-select-all');
    var countEl = document.getElementById('bulk-count');
    var form = document.getElementById('bulk-form');
    var idContainer = document.getElementById('bulk-id-container');
    var opInput = document.getElementById('bulk-op-input');
    var labels = <?php echo json_encode([
        'zero'          => t('breach-alerts.bulk_selected_zero'),
        'one'           => t('breach-alerts.bulk_selected_one'),
        'many'          => t('breach-alerts.bulk_selected_many'),
        'confirmDelete' => t('breach-alerts.bulk_confirm_delete'),
        'confirmFp'     => t('breach-alerts.bulk_confirm_false_positive'),
    ]); ?>;

    function selected() { return boxes.filter(function(b) { return b.checked; }); }
    function refresh() {
        var n = selected().length;
        // Toolbar (with Check All) stays visible at all times.
        if (n === 0) countEl.textContent = '';
        else if (n === 1) countEl.textContent = labels.one;
        else countEl.textContent = labels.many.replace('%d', n);
        selectAll.checked = n > 0 && n === boxes.length;
        selectAll.indeterminate = n > 0 && n < boxes.length;
    }
    boxes.forEach(function(b) { b.addEventListener('change', refresh); });
    selectAll.addEventListener('change', function() {
        boxes.forEach(function(b) { b.checked = selectAll.checked; });
        refresh();
    });
    toolbar.querySelectorAll('[data-bulk-op]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var ids = selected().map(function(b) { return b.value; });
            if (!ids.length) return;
            var op = btn.getAttribute('data-bulk-op');
            if (op === 'delete' && !confirm(labels.confirmDelete.replace('%d', ids.length))) return;
            if (op === 'false_positive' && !confirm(labels.confirmFp.replace('%d', ids.length))) return;
            idContainer.innerHTML = '';
            ids.forEach(function(id) {
                var inp = document.createElement('input');
                inp.type = 'hidden'; inp.name = 'alert_ids[]'; inp.value = id;
                idContainer.appendChild(inp);
            });
            opInput.value = op;
            form.submit();
        });
    });
    refresh();
})();

// Background scan polling
(function() {
    var scanning = <?php echo $scanRunning ? 'true' : 'false'; ?>;
    var pollTimer = null;
    var progressEl = document.getElementById('scan-progress');
    var progressText = document.getElementById('scan-progress-text');
    // scan buttons are now handled via .scan-btn class

    function pollScanStatus() {
        fetch('api-breach-scan-status.php', { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.status === 'scanning') {
                    // Still running — show batch progress if available
                    if (data.result && progressText) {
                        progressText.textContent = data.result;
                    }
                    return;
                }
                // Scan finished
                clearInterval(pollTimer);
                scanning = false;

                if (progressEl) {
                    progressEl.style.background = '#dcfce7';
                    progressEl.style.color = '#166534';
                    progressEl.style.borderColor = '#bbf7d0';
                }
                if (progressText) {
                    progressText.textContent = data.result || 'Scan complete.';
                }

                // Re-enable button
                document.querySelectorAll('.scan-btn').forEach(function(btn) {
                    btn.disabled = false;
                    btn.style.opacity = '';
                    btn.style.cursor = '';
                });

                // Auto-refresh after brief delay so user sees the result message
                setTimeout(function() {
                    window.location.href = 'breach-alerts.php?scan_complete=1&scan_result=' + encodeURIComponent(data.result || 'Scan complete.');
                }, 2000);
            })
            .catch(function() {
                // Network error — keep trying
            });
    }

    if (scanning) {
        pollTimer = setInterval(pollScanStatus, 3000);
    }

    // Also start polling after form submit (in case page reloads with scan just queued)
    var scanFormDiv = document.getElementById('scan-form');
    if (scanFormDiv && !scanning) {
        scanFormDiv.querySelectorAll('form').forEach(function(form) {
            form.addEventListener('submit', function() {
                setTimeout(function() {
                    scanning = true;
                    if (progressEl) progressEl.style.display = 'flex';
                    document.querySelectorAll('.scan-btn').forEach(function(btn) {
                        btn.disabled = true;
                        btn.style.opacity = '0.5';
                        btn.style.cursor = 'not-allowed';
                    });
                    pollTimer = setInterval(pollScanStatus, 3000);
                }, 500);
            });
        });
    }
})();
</script>
