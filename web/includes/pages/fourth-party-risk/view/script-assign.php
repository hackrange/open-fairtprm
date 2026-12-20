<?php /*
   fourth-party-risk.php: Page script, part 2: bulk assign, CVE assign, subprocessor send, sortable tables. Included
   in place; runs in the page's scope.
*/ ?>
    // Bulk Assign Assessment — selection and modal
    (function() {
        var selectAll = document.getElementById('blastSelectAll');
        var assignBtn = document.getElementById('blastAssignBtn');
        var countSpan = document.getElementById('blastSelectedCount');
        var bulkInclude = document.getElementById('bulkIncludeStakeholder');
        if (bulkInclude) {
            var bulkAlt = document.getElementById('bulkIncludeAlternates');
            var syncBulkStakeholder = function() {
                document.getElementById('bulkStakeholderNoteWrap').style.display = (bulkInclude.checked || (bulkAlt && bulkAlt.checked)) ? '' : 'none';
            };
            bulkInclude.addEventListener('change', syncBulkStakeholder);
            if (bulkAlt) bulkAlt.addEventListener('change', syncBulkStakeholder);
            syncBulkStakeholder();
        }
        var modal = document.getElementById('bulkAssessmentModal');
        var closeBtn = document.getElementById('bulkAssessmentClose');
        var cancelBtn = document.getElementById('bulkAssessmentCancel');
        var vendorIdsInput = document.getElementById('bulkAssessmentVendorIds');
        var vendorSummary = document.getElementById('bulkAssessmentVendorSummary');
        var vendorList = document.getElementById('bulkAssessmentVendorList');
        if (!selectAll || !assignBtn || !modal) return;

        function getCheckboxes() {
            return document.querySelectorAll('.vendor-select-cb');
        }

        function getChecked() {
            return document.querySelectorAll('.vendor-select-cb:checked');
        }

        function updateState() {
            var all = getCheckboxes();
            var checked = getChecked();
            var count = checked.length;
            countSpan.textContent = count;
            assignBtn.disabled = count === 0;
            assignBtn.style.opacity = count === 0 ? '0.5' : '1';

            if (all.length === 0) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            } else if (count === 0) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            } else if (count === all.length) {
                selectAll.checked = true;
                selectAll.indeterminate = false;
            } else {
                selectAll.checked = false;
                selectAll.indeterminate = true;
            }
        }

        selectAll.addEventListener('change', function() {
            var checked = this.checked;
            getCheckboxes().forEach(function(cb) { cb.checked = checked; });
            updateState();
        });

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('vendor-select-cb')) {
                updateState();
            }
        });

        function openModal() {
            var checked = getChecked();
            if (!checked.length) return;
            var ids = [];
            var names = [];
            checked.forEach(function(cb) {
                ids.push(parseInt(cb.value, 10));
                names.push(cb.getAttribute('data-vendor-name'));
            });
            vendorIdsInput.value = JSON.stringify(ids);
            vendorSummary.textContent = ids.length + ' vendor' + (ids.length !== 1 ? 's' : '') + ' selected';
            vendorList.innerHTML = names.map(function(n) {
                return '<div style="padding: 3px 0; border-bottom: 1px solid #f3f4f6;">' + n.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>';
            }).join('');
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        assignBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
        });
    })();

    // CVE Bulk Assign Assessment — selection and modal
    (function() {
        var selectAll = document.getElementById('cveSelectAll');
        var assignBtn = document.getElementById('cveAssignBtn');
        var countSpan = document.getElementById('cveSelectedCount');
        var modal = document.getElementById('bulkAssessmentModal');
        var vendorIdsInput = document.getElementById('bulkAssessmentVendorIds');
        var vendorSummary = document.getElementById('bulkAssessmentVendorSummary');
        var vendorList = document.getElementById('bulkAssessmentVendorList');
        if (!selectAll || !assignBtn || !modal) return;

        function getCheckboxes() {
            return document.querySelectorAll('.cve-vendor-select-cb');
        }

        // De-duplicate checked vendors by vendor_onboarding_id
        function getUniqueChecked() {
            var seen = {};
            var unique = [];
            document.querySelectorAll('.cve-vendor-select-cb:checked').forEach(function(cb) {
                var vid = cb.value;
                if (!seen[vid]) {
                    seen[vid] = true;
                    unique.push(cb);
                }
            });
            return unique;
        }

        function updateCveState() {
            var all = getCheckboxes();
            var unique = getUniqueChecked();
            var count = unique.length;
            countSpan.textContent = count;
            assignBtn.disabled = count === 0;
            assignBtn.style.opacity = count === 0 ? '0.5' : '1';

            // Count unique vendor IDs among all checkboxes
            var allVids = {};
            all.forEach(function(cb) { allVids[cb.value] = true; });
            var totalUnique = Object.keys(allVids).length;

            if (totalUnique === 0) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            } else if (count === 0) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            } else if (count === totalUnique) {
                selectAll.checked = true;
                selectAll.indeterminate = false;
            } else {
                selectAll.checked = false;
                selectAll.indeterminate = true;
            }
        }

        // When a checkbox is toggled in flat table, sync all checkboxes with same vendor ID
        document.addEventListener('change', function(e) {
            if (!e.target.classList.contains('cve-vendor-select-cb')) return;
            var vid = e.target.value;
            var checked = e.target.checked;
            document.querySelectorAll('.cve-vendor-select-cb[value="' + vid + '"]').forEach(function(cb) {
                cb.checked = checked;
            });
            updateCveState();
        });

        selectAll.addEventListener('change', function() {
            var checked = this.checked;
            getCheckboxes().forEach(function(cb) { cb.checked = checked; });
            updateCveState();
        });

        assignBtn.addEventListener('click', function() {
            var unique = getUniqueChecked();
            if (!unique.length) return;
            var ids = [];
            var names = [];
            unique.forEach(function(cb) {
                ids.push(parseInt(cb.value, 10));
                names.push(cb.getAttribute('data-vendor-name'));
            });
            vendorIdsInput.value = JSON.stringify(ids);
            vendorSummary.textContent = ids.length + ' vendor' + (ids.length !== 1 ? 's' : '') + ' selected';
            vendorList.innerHTML = names.map(function(n) {
                return '<div style="padding: 3px 0; border-bottom: 1px solid #f3f4f6;">' + n.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>';
            }).join('');
            modal.style.display = 'flex';
        });

        var closeBtn = document.getElementById('bulkAssessmentClose');
        var cancelBtn = document.getElementById('bulkAssessmentCancel');
        function closeModal() { modal.style.display = 'none'; }
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
        });
    })();

    // Subprocessor "Send Assessment" — pick vendors using a subprocessor, then assign
    (function() {
        var modal = document.getElementById('spVendorSelectModal');
        var bulkModal = document.getElementById('bulkAssessmentModal');
        if (!modal || !bulkModal) return;
        var subNameEl = document.getElementById('spVendorSelectSubName');
        var listEl = document.getElementById('spVendorSelectList');
        var selectAll = document.getElementById('spVendorSelectAll');
        var continueBtn = document.getElementById('spVendorSelectContinue');
        var countSpan = document.getElementById('spVendorSelectCount');
        var closeBtn = document.getElementById('spVendorSelectClose');
        var cancelBtn = document.getElementById('spVendorSelectCancel');
        var vendorIdsInput = document.getElementById('bulkAssessmentVendorIds');
        var vendorSummary = document.getElementById('bulkAssessmentVendorSummary');
        var vendorList = document.getElementById('bulkAssessmentVendorList');

        function getCheckboxes() { return listEl.querySelectorAll('.sp-vendor-cb'); }
        function getChecked() { return listEl.querySelectorAll('.sp-vendor-cb:checked'); }

        function updateState() {
            var all = getCheckboxes();
            var count = getChecked().length;
            countSpan.textContent = count;
            continueBtn.disabled = count === 0;
            continueBtn.style.opacity = count === 0 ? '0.5' : '1';
            if (all.length === 0 || count === 0) {
                selectAll.checked = false;
                selectAll.indeterminate = false;
            } else if (count === all.length) {
                selectAll.checked = true;
                selectAll.indeterminate = false;
            } else {
                selectAll.checked = false;
                selectAll.indeterminate = true;
            }
        }

        function openModal(name, vendors) {
            subNameEl.textContent = name;
            listEl.innerHTML = '';
            selectAll.checked = false;
            selectAll.indeterminate = false;
            if (!vendors.length) {
                var empty = document.createElement('div');
                empty.style.cssText = 'padding: 8px 0; font-size: 13px; color: #9ca3af;';
                empty.textContent = <?php echo json_encode(t('fourth-party-risk.js_no_vendors_linked')); ?>;
                listEl.appendChild(empty);
            }
            vendors.forEach(function(v) {
                var label = document.createElement('label');
                label.style.cssText = 'display: flex; align-items: center; gap: 8px; padding: 5px 0; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #374151; cursor: pointer;';
                var cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.className = 'sp-vendor-cb';
                cb.value = String(v.id);
                cb.setAttribute('data-vendor-name', v.name);
                cb.style.cssText = 'width: 15px; height: 15px; cursor: pointer;';
                var span = document.createElement('span');
                span.textContent = v.name;
                label.appendChild(cb);
                label.appendChild(span);
                listEl.appendChild(label);
            });
            updateState();
            modal.style.display = 'flex';
        }

        function closeModal() { modal.style.display = 'none'; }

        document.querySelectorAll('.sp-send-assessment-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var name = btn.getAttribute('data-sp-name') || '';
                var vendors = [];
                try { vendors = JSON.parse(btn.getAttribute('data-sp-vendors') || '[]'); } catch (e) { vendors = []; }
                openModal(name, vendors);
            });
        });

        selectAll.addEventListener('change', function() {
            var checked = this.checked;
            getCheckboxes().forEach(function(cb) { cb.checked = checked; });
            updateState();
        });
        listEl.addEventListener('change', function(e) {
            if (e.target.classList.contains('sp-vendor-cb')) updateState();
        });

        continueBtn.addEventListener('click', function() {
            var checked = getChecked();
            if (!checked.length) return;
            var ids = [], names = [];
            checked.forEach(function(cb) {
                ids.push(parseInt(cb.value, 10));
                names.push(cb.getAttribute('data-vendor-name'));
            });
            vendorIdsInput.value = JSON.stringify(ids);
            vendorSummary.textContent = ids.length + ' vendor' + (ids.length !== 1 ? 's' : '') + ' selected';
            vendorList.innerHTML = names.map(function(n) {
                return '<div style="padding: 3px 0; border-bottom: 1px solid #f3f4f6;">' + n.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</div>';
            }).join('');
            closeModal();
            bulkModal.style.display = 'flex';
        });

        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
        });

        // The Assign Assessment modal's own close/cancel handlers live in the
        // blast/cve IIFEs, which early-return in subprocessors mode (their
        // toolbars don't render there). Wire them here so the modal is always
        // dismissable when opened from the subprocessor flow. Idempotent with
        // the blast/cve wiring in technology/CVE modes (both just hide it).
        var bulkClose = document.getElementById('bulkAssessmentClose');
        var bulkCancel = document.getElementById('bulkAssessmentCancel');
        function closeBulk() { bulkModal.style.display = 'none'; }
        if (bulkClose) bulkClose.addEventListener('click', closeBulk);
        if (bulkCancel) bulkCancel.addEventListener('click', closeBulk);
        bulkModal.addEventListener('click', function(e) { if (e.target === bulkModal) closeBulk(); });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && bulkModal.style.display === 'flex') closeBulk();
        });
    })();

    // Generic sortable table handler
    (function() {
        document.querySelectorAll('th.sortable').forEach(function(th) {
            th.addEventListener('click', function() {
                var table = th.closest('table');
                var tbodyId = table.getAttribute('data-sortable-table');
                var tbody = document.getElementById(tbodyId);
                if (!tbody) return;

                var colIdx = parseInt(th.getAttribute('data-sort-col'), 10);
                var isNumeric = th.hasAttribute('data-sort-type') && th.getAttribute('data-sort-type') === 'numeric';

                // Toggle direction
                var wasAsc = th.classList.contains('sort-asc');
                // Clear all sort indicators in this table
                table.querySelectorAll('th.sortable').forEach(function(h) {
                    h.classList.remove('sort-asc', 'sort-desc');
                });
                var dir = wasAsc ? -1 : 1;
                th.classList.add(dir === 1 ? 'sort-asc' : 'sort-desc');

                var rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort(function(a, b) {
                    var aText = (a.cells[colIdx] ? a.cells[colIdx].textContent.trim() : '');
                    var bText = (b.cells[colIdx] ? b.cells[colIdx].textContent.trim() : '');
                    if (isNumeric) {
                        var aNum = parseFloat(aText), bNum = parseFloat(bText);
                        if (isNaN(aNum)) aNum = -1;
                        if (isNaN(bNum)) bNum = -1;
                        return (aNum - bNum) * dir;
                    }
                    // Auto-detect numeric values (port numbers, scores)
                    var aNum2 = parseFloat(aText), bNum2 = parseFloat(bText);
                    if (!isNaN(aNum2) && !isNaN(bNum2) && aText.match(/^[\d.]+$/) && bText.match(/^[\d.]+$/)) {
                        return (aNum2 - bNum2) * dir;
                    }
                    return aText.localeCompare(bText) * dir;
                });
                rows.forEach(function(row) { tbody.appendChild(row); });
            });
        });
    })();
    </script>
