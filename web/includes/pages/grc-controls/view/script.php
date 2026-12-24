<?php /*
   grc-controls.php: Page script: filters, confirmations, autosave and the requirement and question typeahead.
   Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Filter controls submit their form on change. Wired here rather than with an
// inline onchange: the CSP is script-src 'self' plus a nonce, with no
// unsafe-inline, so inline event-handler attributes never run at all.
// Confirm dialogs and disclosure toggles are wired here rather than with inline
// onclick attributes: the CSP is script-src 'self' plus a nonce, with no
// unsafe-inline, so inline event-handler attributes never run at all. As inline
// handlers these confirms silently never fired, and destructive buttons
// submitted on a single click.
document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(ev) {
        if (!window.confirm(el.dataset.confirm)) {
            ev.preventDefault();
        }
    });
});
document.querySelectorAll('[data-toggle-target]').forEach(function(el) {
    el.addEventListener('click', function() {
        var t = document.getElementById(el.dataset.toggleTarget);
        if (!t) return;
        var mode = el.dataset.toggleMode || 'toggle';
        t.style.display = (mode === 'hide') ? 'none'
                        : (t.style.display === 'none' ? 'block' : 'none');
    });
});

document.querySelectorAll('.js-autosubmit').forEach(function(el) {
    el.addEventListener('change', function() {
        if (el.form) el.form.submit();
    });
});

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
        if (indicator) { indicator.textContent = <?php echo json_encode(t('grc-controls.js_draft_saved')); ?>; setTimeout(function() { indicator.textContent = ''; }, 3000); }
    });
}

// Typeahead data: requirements + questions
var reqMapData = <?php echo json_encode(array_map(function($ar) { return ['id' => (int)$ar['id'], 'l' => $ar['label'], 't' => 'req']; }, $allRequirements), JSON_HEX_TAG | JSON_HEX_APOS); ?>;
var questionMapData = <?php echo json_encode($questionDataList, JSON_HEX_TAG | JSON_HEX_APOS); ?>;
(function() {
    var input = document.getElementById('req_map_search');
    var dropdown = document.getElementById('req_map_dropdown');
    var preview = document.getElementById('bulk_map_preview');
    var singleForm = document.getElementById('single_map_form');
    if (!input || !dropdown) return;

    var activeIdx = -1;
    var filtered = [];

    function render(items) {
        filtered = items;
        activeIdx = -1;
        if (!items.length) { dropdown.style.display = 'none'; return; }
        dropdown.innerHTML = '';
        items.slice(0, 40).forEach(function(item, i) {
            var div = document.createElement('div');
            div.style.cssText = 'padding:8px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f3f4f6;';
            if (item.t === 'q') {
                div.innerHTML = '<span style="display:inline-block;background:#dbeafe;color:#1e40af;padding:1px 6px;border-radius:3px;font-size:11px;font-weight:600;margin-right:6px;">Q</span>' +
                    '<strong>' + escHtml(item.ref) + '</strong> — ' + escHtml(item.text.length > 90 ? item.text.substring(0, 90) + '...' : item.text) +
                    '<br><span style="font-size:11px;color:#6b7280;margin-left:28px;">' + item.reqs.length + <?php echo json_encode(t('grc-controls.js_mapped_requirement')); ?> + (item.reqs.length !== 1 ? 's' : '') + <?php echo json_encode(t('grc-controls.js_exact_strong_suffix')); ?> + '</span>';
            } else {
                div.innerHTML = '<span style="display:inline-block;background:#f0fdf4;color:#166534;padding:1px 6px;border-radius:3px;font-size:11px;font-weight:600;margin-right:6px;">R</span>' + escHtml(item.l);
            }
            div.addEventListener('mouseenter', function() { clearActive(); activeIdx = i; div.style.background = '#eff6ff'; });
            div.addEventListener('mouseleave', function() { div.style.background = ''; });
            div.addEventListener('mousedown', function(e) { e.preventDefault(); selectItem(item); });
            dropdown.appendChild(div);
        });
        if (items.length > 40) {
            var more = document.createElement('div');
            more.textContent = '... ' + (items.length - 40) + <?php echo json_encode(t('grc-controls.js_more_results')); ?>;
            more.style.cssText = 'padding:8px 12px;font-size:11px;color:#9ca3af;font-style:italic;';
            dropdown.appendChild(more);
        }
        dropdown.style.display = 'block';
    }

    function escHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    function clearActive() {
        var children = dropdown.children;
        for (var i = 0; i < children.length; i++) children[i].style.background = '';
    }

    function selectItem(item) {
        dropdown.style.display = 'none';
        if (item.t === 'q') {
            // Question selected: show bulk mapping preview
            showBulkPreview(item);
        } else {
            // Single requirement: submit directly with coverage prompt
            input.value = item.l;
            input.style.borderColor = '#22c55e';
            if (singleForm) {
                document.getElementById('single_req_id').value = item.id;
                document.getElementById('single_coverage').value = 'full';
                singleForm.submit();
            }
        }
    }

    function showBulkPreview(q) {
        if (!preview) return;
        input.value = q.ref + ' — ' + q.text.substring(0, 60) + '...';
        input.style.borderColor = '#3b82f6';
        document.getElementById('bulk_map_title').textContent = q.ref + ': ' + q.text;
        var tbody = document.getElementById('bulk_map_body');
        tbody.innerHTML = '';
        q.reqs.forEach(function(r) {
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td><input type="checkbox" class="bulk-check" data-rid="' + r.id + '" checked></td>' +
                '<td>' + escHtml(r.fw) + '</td>' +
                '<td>' + escHtml(r.ref) + ' - ' + escHtml(r.title) + '</td>' +
                '<td><span style="font-size:11px;padding:2px 6px;border-radius:3px;background:' + (r.strength === 'exact' ? '#dcfce7;color:#166534' : '#fef3c7;color:#92400e') + ';">' + escHtml(r.strength) + '</span></td>' +
                '<td><select class="bulk-coverage" data-rid="' + r.id + '" style="padding:4px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;"><option value="full">' + <?php echo json_encode(t('grc-controls.full')); ?> + '</option><option value="partial">' + <?php echo json_encode(t('grc-controls.partial')); ?> + '</option></select></td>';
            tbody.appendChild(tr);
        });
        preview.style.display = 'block';
        updateBulkButton();
    }

    function updateBulkButton() {
        var checked = document.querySelectorAll('.bulk-check:checked');
        var btn = document.getElementById('bulk_map_submit');
        if (btn) {
            btn.textContent = <?php echo json_encode(t('grc-controls.js_map_prefix')); ?> + checked.length + <?php echo json_encode(t('grc-controls.js_selected_requirement')); ?> + (checked.length !== 1 ? 's' : '');
            btn.disabled = checked.length === 0;
        }
    }

    // Bulk checkboxes
    document.addEventListener('change', function(e) {
        if (e.target.id === 'bulk_check_all') {
            document.querySelectorAll('.bulk-check').forEach(function(cb) { cb.checked = e.target.checked; });
            updateBulkButton();
        }
        if (e.target.classList.contains('bulk-check')) {
            updateBulkButton();
        }
    });

    // Bulk form submission: gather checked IDs and coverages
    var bulkForm = document.getElementById('bulk_map_form');
    if (bulkForm) {
        bulkForm.addEventListener('submit', function(e) {
            var ids = [], covs = [];
            document.querySelectorAll('.bulk-check:checked').forEach(function(cb) {
                var rid = cb.dataset.rid;
                ids.push(rid);
                var sel = document.querySelector('.bulk-coverage[data-rid="' + rid + '"]');
                covs.push(sel ? sel.value : 'full');
            });
            document.getElementById('bulk_req_ids').value = ids.join(',');
            document.getElementById('bulk_coverages').value = covs.join(',');
            if (ids.length === 0) { e.preventDefault(); return; }
        });
    }

    // Cancel button
    var cancelBtn = document.getElementById('bulk_map_cancel');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            preview.style.display = 'none';
            input.value = '';
            input.style.borderColor = '#d1d5db';
        });
    }

    input.addEventListener('input', function() {
        input.style.borderColor = '#d1d5db';
        if (preview) preview.style.display = 'none';
        var q = input.value.trim().toLowerCase();
        if (q.length < 2) { dropdown.style.display = 'none'; return; }
        var terms = q.split(/\s+/);

        // Search questions
        var qMatches = questionMapData.filter(function(qd) {
            var searchStr = (qd.ref + ' ' + qd.domain + ' ' + qd.text).toLowerCase();
            return terms.every(function(t) { return searchStr.indexOf(t) !== -1; });
        }).slice(0, 10).map(function(qd) {
            return { t: 'q', ref: qd.ref, text: qd.text, reqs: qd.reqs };
        });

        // Search requirements
        var rMatches = reqMapData.filter(function(r) {
            var ll = r.l.toLowerCase();
            return terms.every(function(t) { return ll.indexOf(t) !== -1; });
        }).slice(0, 30).map(function(r) {
            return { t: 'req', id: r.id, l: r.l };
        });

        // Questions first, then requirements
        var combined = qMatches.concat(rMatches);
        render(combined);
    });

    input.addEventListener('keydown', function(e) {
        var children = dropdown.children;
        var maxIdx = Math.min(filtered.length, 40) - 1;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (activeIdx < maxIdx) { activeIdx++; clearActive(); children[activeIdx].style.background = '#eff6ff'; children[activeIdx].scrollIntoView({block:'nearest'}); }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (activeIdx > 0) { activeIdx--; clearActive(); children[activeIdx].style.background = '#eff6ff'; children[activeIdx].scrollIntoView({block:'nearest'}); }
        } else if (e.key === 'Enter' && activeIdx >= 0 && activeIdx < filtered.length) {
            e.preventDefault();
            selectItem(filtered[activeIdx]);
        } else if (e.key === 'Escape') {
            dropdown.style.display = 'none';
        }
    });

    input.addEventListener('blur', function() {
        setTimeout(function() { dropdown.style.display = 'none'; }, 200);
    });

    input.addEventListener('focus', function() {
        if (input.value.trim().length >= 2 && filtered.length) dropdown.style.display = 'block';
    });
})();
</script>
<?php $draftType = 'control_edit'; require __DIR__ . '/../../../partials/grc-draft-restore.php'; ?>
