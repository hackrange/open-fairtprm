<?php // vendor-onboarding: scripts: subprocessors. ?>

        // ============================================================
        // SUBPROCESSOR MANAGEMENT
        // ============================================================
        function removeSubprocessor(arg) {
            var parts = arg.split(',');
            var mappingId = parts[0];
            var name = parts.slice(1).join(',');
            if (!confirm(<?php echo json_encode(t('vendor-onboarding.js_remove_confirm_prefix')); ?> + name + <?php echo json_encode(t('vendor-onboarding.js_remove_confirm_suffix')); ?>)) return;
            var fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('mapping_id', mappingId);
            var xhr = new XMLHttpRequest();
            xhr.addEventListener('load', function() {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                    if (resp.success) {
                        window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=subprocessors';
                    } else {
                        alert(resp.message || <?php echo json_encode(t('vendor-onboarding.js_remove_failed')); ?>);
                    }
                } catch (e) { alert(xhr.status === 403 ? <?php echo json_encode(t('vendor-onboarding.js_page_expired')); ?> : <?php echo json_encode(t('vendor-onboarding.js_remove_failed')); ?>); }
            });
            xhr.addEventListener('error', function() { alert(<?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>); });
            xhr.open('POST', 'api/vendor-subprocessor-remove.php');
            xhr.send(fd);
        }

        function editSubprocessor(mappingId) {
            var btn = document.querySelector('[data-action="editSubprocessor"][data-arg="' + mappingId + '"]');
            if (!btn) return;
            var modal = document.getElementById('editSubprocessorModal');
            if (!modal) return;
            document.getElementById('editSpMappingId').value = mappingId;
            document.getElementById('editSpName').value = btn.getAttribute('data-sp-name') || '';
            document.getElementById('editSpDomain').value = btn.getAttribute('data-sp-domain') || '';
            document.getElementById('editSpCountry').value = btn.getAttribute('data-sp-country') || '';
            document.getElementById('editSpService').value = btn.getAttribute('data-sp-service') || '';
            document.getElementById('editSpData').value = btn.getAttribute('data-sp-data') || '';
            document.getElementById('editSpError').style.display = 'none';

            var linkedId = btn.getAttribute('data-sp-linked') || '0';
            var linkedName = btn.getAttribute('data-sp-linked-name') || '';
            document.getElementById('editSpLinkedVendorId').value = linkedId !== '0' ? linkedId : '';
            if (linkedId !== '0' && linkedName) {
                document.getElementById('editSpLinkedVendorSearch').value = '';
                document.getElementById('editSpLinkedVendorLabel').textContent = linkedName;
                document.getElementById('editSpLinkedVendorSelected').style.display = '';
            } else {
                document.getElementById('editSpLinkedVendorSearch').value = '';
                document.getElementById('editSpLinkedVendorSelected').style.display = 'none';
            }
            modal.style.display = 'flex';
        }

        // Subprocessor modal IIFE
        (function() {
            var addModal = document.getElementById('addSubprocessorModal');
            var editModal = document.getElementById('editSubprocessorModal');
            if (!addModal && !editModal) return;

            // Close buttons
            document.querySelectorAll('.spModalClose').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (addModal) addModal.style.display = 'none';
                    if (editModal) editModal.style.display = 'none';
                });
            });

            // Open Add modal
            var addBtn = document.getElementById('addSubprocessorBtn');
            if (addBtn && addModal) {
                addBtn.addEventListener('click', function() {
                    document.getElementById('addSpName').value = '';
                    document.getElementById('addSpId').value = '';
                    document.getElementById('addSpDomain').value = '';
                    document.getElementById('addSpCountry').value = '';
                    document.getElementById('addSpService').value = '';
                    document.getElementById('addSpData').value = '';
                    document.getElementById('addSpLinkedVendorId').value = '';
                    document.getElementById('addSpLinkedVendorSearch').value = '';
                    document.getElementById('addSpLinkedVendorSelected').style.display = 'none';
                    document.getElementById('addSpError').style.display = 'none';
                    document.getElementById('addSpNameDropdown').style.display = 'none';
                    addModal.style.display = 'flex';
                });
            }

            // Autocomplete for subprocessor name (Add modal)
            var spNameInput = document.getElementById('addSpName');
            var spNameDropdown = document.getElementById('addSpNameDropdown');
            var spIdHidden = document.getElementById('addSpId');
            var spSearchTimer = null;

            if (spNameInput) {
                spNameInput.addEventListener('input', function() {
                    var q = spNameInput.value.trim();
                    spIdHidden.value = '';
                    if (q.length < 1) { spNameDropdown.style.display = 'none'; return; }
                    clearTimeout(spSearchTimer);
                    spSearchTimer = setTimeout(function() {
                        var xhr = new XMLHttpRequest();
                        xhr.addEventListener('load', function() {
                            try {
                                var resp = JSON.parse(xhr.responseText);
                                var html = '';
                                var hasResults = false;

                                // Existing subprocessors section
                                if (resp.success && resp.results && resp.results.length > 0) {
                                    hasResults = true;
                                    html += '<div style="padding: 6px 14px; font-size: 11px; font-weight: 700; color: #7c3aed; background: #f5f3ff; text-transform: uppercase; letter-spacing: 0.5px;">' + <?php echo json_encode(t('vendor-onboarding.js_existing_subprocessors')); ?> + '</div>';
                                    html += resp.results.map(function(r) {
                                        return '<div style="padding: 10px 14px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f3f4f6;" ' +
                                            'data-sp-id="' + r.id + '" data-sp-name="' + r.subprocessor_name.replace(/"/g, '&quot;') + '" ' +
                                            'data-sp-domain="' + (r.subprocessor_domain || '').replace(/"/g, '&quot;') + '" ' +
                                            'data-sp-country="' + (r.country || '').replace(/"/g, '&quot;') + '">' +
                                            '<strong>' + r.subprocessor_name.replace(/</g, '&lt;') + '</strong>' +
                                            (r.subprocessor_domain ? ' <span style="color:#6b7280;">(' + r.subprocessor_domain.replace(/</g, '&lt;') + ')</span>' : '') +
                                            ' <span style="color:#9ca3af; font-size:11px;">used by ' + r.vendor_count + ' vendor(s)</span>' +
                                            '</div>';
                                    }).join('');
                                }

                                // Monitored vendors section
                                if (resp.success && resp.vendors && resp.vendors.length > 0) {
                                    hasResults = true;
                                    html += '<div style="padding: 6px 14px; font-size: 11px; font-weight: 700; color: #1d4ed8; background: #eff6ff; text-transform: uppercase; letter-spacing: 0.5px;">' + <?php echo json_encode(t('vendor-onboarding.js_monitored_vendors')); ?> + '</div>';
                                    html += resp.vendors.map(function(v) {
                                        return '<div style="padding: 10px 14px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f3f4f6;" ' +
                                            'data-vendor-id="' + v.id + '" data-vendor-name="' + (v.vendor_name || '').replace(/"/g, '&quot;') + '" ' +
                                            'data-vendor-domain="' + (v.vendor_domain || '').replace(/"/g, '&quot;') + '">' +
                                            '<span style="background:#dbeafe; color:#1d4ed8; font-size:10px; padding:1px 6px; border-radius:8px; font-weight:600; margin-right:6px;">' + <?php echo json_encode(t('vendor-onboarding.tab_vendor')); ?> + '</span>' +
                                            '<strong>' + (v.vendor_name || '').replace(/</g, '&lt;') + '</strong>' +
                                            (v.vendor_domain ? ' <span style="color:#6b7280;">(' + v.vendor_domain.replace(/</g, '&lt;') + ')</span>' : '') +
                                            '</div>';
                                    }).join('');
                                }

                                // Shadow SaaS apps not yet onboarded (e.g. a tolerated app that is
                                // really another vendor's subprocessor)
                                if (resp.success && resp.shadow_saas && resp.shadow_saas.length > 0) {
                                    hasResults = true;
                                    var spEsc = function(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); };
                                    html += '<div style="padding: 6px 14px; font-size: 11px; font-weight: 700; color: #6d28d9; background: #f5f3ff; text-transform: uppercase; letter-spacing: 0.5px;">' + spEsc(<?php echo json_encode(t('vendor-onboarding.js_shadow_saas_apps')); ?>) + '</div>';
                                    html += resp.shadow_saas.map(function(a) {
                                        return '<div style="padding: 10px 14px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f3f4f6;" ' +
                                            'data-shadow-id="' + spEsc(a.id) + '" data-shadow-name="' + spEsc(a.vendor_name) + '" ' +
                                            'data-shadow-domain="' + spEsc(a.vendor_domain) + '">' +
                                            '<span style="background:#ede9fe; color:#6d28d9; font-size:10px; padding:1px 6px; border-radius:8px; font-weight:600; margin-right:6px;">' + spEsc(a.status_label) + '</span>' +
                                            '<strong>' + spEsc(a.vendor_name) + '</strong>' +
                                            (a.vendor_domain ? ' <span style="color:#6b7280;">(' + spEsc(a.vendor_domain) + ')</span>' : '') +
                                            '</div>';
                                    }).join('');
                                }

                                if (hasResults) {
                                    spNameDropdown.innerHTML = html;
                                    spNameDropdown.style.display = '';
                                } else {
                                    spNameDropdown.style.display = 'none';
                                }
                            } catch(e) { spNameDropdown.style.display = 'none'; }
                        });
                        xhr.open('GET', 'api/search-subprocessors.php?q=' + encodeURIComponent(q));
                        xhr.send();
                    }, 250);
                });

                spNameDropdown.addEventListener('click', function(e) {
                    // Existing subprocessor selected
                    var spItem = e.target.closest('[data-sp-id]');
                    if (spItem) {
                        spIdHidden.value = spItem.getAttribute('data-sp-id');
                        spNameInput.value = spItem.getAttribute('data-sp-name');
                        document.getElementById('addSpDomain').value = spItem.getAttribute('data-sp-domain') || '';
                        document.getElementById('addSpCountry').value = spItem.getAttribute('data-sp-country') || '';
                        spNameDropdown.style.display = 'none';
                        return;
                    }
                    // Shadow SaaS app selected: fill name and domain; it is not a
                    // vendor, so nothing is linked
                    var ssItem = e.target.closest('[data-shadow-id]');
                    if (ssItem) {
                        spIdHidden.value = '';
                        spNameInput.value = ssItem.getAttribute('data-shadow-name') || '';
                        document.getElementById('addSpDomain').value = ssItem.getAttribute('data-shadow-domain') || '';
                        document.getElementById('addSpLinkedVendorId').value = '';
                        document.getElementById('addSpLinkedVendorSelected').style.display = 'none';
                        spNameDropdown.style.display = 'none';
                        return;
                    }
                    // Monitored vendor selected — fill name, domain, and auto-link
                    var vItem = e.target.closest('[data-vendor-id]');
                    if (vItem) {
                        var vName = vItem.getAttribute('data-vendor-name') || '';
                        var vDomain = vItem.getAttribute('data-vendor-domain') || '';
                        var vId = vItem.getAttribute('data-vendor-id');
                        spIdHidden.value = '';
                        spNameInput.value = vName;
                        document.getElementById('addSpDomain').value = vDomain;
                        // Auto-set linked vendor
                        document.getElementById('addSpLinkedVendorId').value = vId;
                        document.getElementById('addSpLinkedVendorLabel').textContent = vName;
                        document.getElementById('addSpLinkedVendorSelected').style.display = '';
                        spNameDropdown.style.display = 'none';
                    }
                });

                document.addEventListener('click', function(e) {
                    if (!spNameInput.contains(e.target) && !spNameDropdown.contains(e.target)) {
                        spNameDropdown.style.display = 'none';
                    }
                });
            }

            // Vendor autocomplete helper (shared for add/edit linked vendor)
            function setupVendorAutocomplete(searchInput, dropdown, hiddenInput, selectedDiv, labelSpan, clearBtn, onSelect) {
                if (!searchInput) return;
                var timer = null;
                searchInput.addEventListener('input', function() {
                    var q = searchInput.value.trim();
                    if (q.length < 2) { dropdown.style.display = 'none'; return; }
                    clearTimeout(timer);
                    timer = setTimeout(function() {
                        var xhr = new XMLHttpRequest();
                        xhr.addEventListener('load', function() {
                            try {
                                var resp = JSON.parse(xhr.responseText);
                                if (resp.success && resp.vendors && resp.vendors.length > 0) {
                                    dropdown.innerHTML = resp.vendors.map(function(v) {
                                        return '<div style="padding: 10px 14px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f3f4f6;" data-vid="' + v.id + '" data-vname="' + (v.vendor_name || '').replace(/"/g, '&quot;') + '" data-vdomain="' + (v.vendor_domain || '').replace(/"/g, '&quot;') + '">' +
                                            '<strong>' + (v.vendor_name || '').replace(/</g, '&lt;') + '</strong>' +
                                            (v.vendor_domain ? ' <span style="color:#6b7280;">(' + v.vendor_domain.replace(/</g, '&lt;') + ')</span>' : '') +
                                            '</div>';
                                    }).join('');
                                    dropdown.style.display = '';
                                } else { dropdown.style.display = 'none'; }
                            } catch(e) { dropdown.style.display = 'none'; }
                        });
                        xhr.open('GET', 'api/search-vendors.php?q=' + encodeURIComponent(q));
                        xhr.send();
                    }, 250);
                });
                dropdown.addEventListener('click', function(e) {
                    var item = e.target.closest('[data-vid]');
                    if (!item) return;
                    hiddenInput.value = item.getAttribute('data-vid');
                    searchInput.value = '';
                    labelSpan.textContent = item.getAttribute('data-vname');
                    selectedDiv.style.display = '';
                    dropdown.style.display = 'none';
                    if (onSelect) {
                        onSelect({
                            id: item.getAttribute('data-vid'),
                            vendor_name: item.getAttribute('data-vname'),
                            vendor_domain: item.getAttribute('data-vdomain') || ''
                        });
                    }
                });
                if (clearBtn) {
                    clearBtn.addEventListener('click', function() {
                        hiddenInput.value = '';
                        selectedDiv.style.display = 'none';
                    });
                }
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                        dropdown.style.display = 'none';
                    }
                });
            }

            // Set up linked vendor autocomplete for Add modal — auto-fill name & domain
            setupVendorAutocomplete(
                document.getElementById('addSpLinkedVendorSearch'),
                document.getElementById('addSpLinkedVendorDropdown'),
                document.getElementById('addSpLinkedVendorId'),
                document.getElementById('addSpLinkedVendorSelected'),
                document.getElementById('addSpLinkedVendorLabel'),
                document.getElementById('addSpLinkedVendorClear'),
                function(vendor) {
                    var nameEl = document.getElementById('addSpName');
                    var domainEl = document.getElementById('addSpDomain');
                    if (nameEl && !nameEl.value.trim()) nameEl.value = vendor.vendor_name;
                    if (domainEl && !domainEl.value.trim()) domainEl.value = vendor.vendor_domain;
                }
            );

            // Set up linked vendor autocomplete for Edit modal
            setupVendorAutocomplete(
                document.getElementById('editSpLinkedVendorSearch'),
                document.getElementById('editSpLinkedVendorDropdown'),
                document.getElementById('editSpLinkedVendorId'),
                document.getElementById('editSpLinkedVendorSelected'),
                document.getElementById('editSpLinkedVendorLabel'),
                document.getElementById('editSpLinkedVendorClear')
            );

            // Import from a CSV file
            var impBtn = document.getElementById('importSpBtn');
            if (impBtn) {
                var impModal = document.getElementById('importSpModal'), impFile = document.getElementById('importSpFile');
                var impOut = document.getElementById('importSpResult'), impGo = document.getElementById('importSpSubmit'), impChanged = false;
                var impSay = function(text, ok) {
                    var d = document.createElement('div'); d.textContent = text; d.style.color = ok ? '#065f46' : '#991b1b'; impOut.appendChild(d); return d;
                };
                impBtn.addEventListener('click', function() { impOut.textContent = ''; impFile.value = ''; impModal.style.display = 'flex'; impFile.focus(); });
                document.getElementById('importSpClose').addEventListener('click', function() {
                    if (impChanged) window.location.href = 'vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&tab=subprocessors';
                    else impModal.style.display = 'none';
                });
                impGo.addEventListener('click', function() {
                    impOut.textContent = '';
                    if (!impFile.files.length) { impSay(<?php echo json_encode(t('vendor-onboarding.spi_err_file')); ?>, false); return; }
                    impGo.disabled = true;
                    var fd = new FormData();
                    fd.append('csrf_token', csrfToken);
                    fd.append('vendor_onboarding_id', '<?php echo (int)$requestId; ?>');
                    fd.append('csv_file', impFile.files[0]);
                    var xhr = new XMLHttpRequest();
                    xhr.addEventListener('load', function() {
                        impGo.disabled = false;
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                            if (!resp.success) { impSay(resp.message, false); return; }
                            impChanged = impChanged || resp.changed;
                            impSay(resp.summary, true).style.fontWeight = '600';
                            resp.lines.forEach(function(l) { impSay(l.text, l.ok).setAttribute('data-result', l.result); });
                            impFile.value = '';
                        } catch (e) { impSay(xhr.status === 403 ? <?php echo json_encode(t('vendor-onboarding.js_page_expired')); ?> : <?php echo json_encode(t('vendor-onboarding.spi_err_failed')); ?>, false); }
                    });
                    xhr.addEventListener('error', function() { impGo.disabled = false; impSay(<?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>, false); });
                    xhr.open('POST', 'api/vendor-subprocessor-import.php');
                    xhr.send(fd);
                });
            }

            // Add subprocessor submit
            var addSubmit = document.getElementById('addSpSubmit');
            if (addSubmit) {
                addSubmit.addEventListener('click', function() {
                    var name = document.getElementById('addSpName').value.trim();
                    if (!name) {
                        var err = document.getElementById('addSpError');
                        err.textContent = <?php echo json_encode(t('vendor-onboarding.js_sp_name_required')); ?>;
                        err.style.display = '';
                        return;
                    }
                    addSubmit.disabled = true;
                    var fd = new FormData();
                    fd.append('csrf_token', csrfToken);
                    fd.append('vendor_onboarding_id', '<?php echo $requestId; ?>');
                    var spId = document.getElementById('addSpId').value;
                    if (spId) fd.append('subprocessor_id', spId);
                    fd.append('subprocessor_name', name);
                    fd.append('subprocessor_domain', document.getElementById('addSpDomain').value.trim());
                    fd.append('country', document.getElementById('addSpCountry').value.trim());
                    fd.append('linked_vendor_id', document.getElementById('addSpLinkedVendorId').value);
                    fd.append('service_description', document.getElementById('addSpService').value.trim());
                    fd.append('data_shared', document.getElementById('addSpData').value.trim());
                    var xhr = new XMLHttpRequest();
                    xhr.addEventListener('load', function() {
                        addSubmit.disabled = false;
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                            if (resp.success) {
                                window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=subprocessors';
                            } else {
                                var err = document.getElementById('addSpError');
                                err.textContent = resp.message || <?php echo json_encode(t('vendor-onboarding.js_add_sp_failed')); ?>;
                                err.style.display = '';
                            }
                        } catch(e) {
                            var err = document.getElementById('addSpError');
                            err.textContent = xhr.status === 403 ? <?php echo json_encode(t('vendor-onboarding.js_page_expired')); ?> : <?php echo json_encode(t('vendor-onboarding.js_add_sp_failed')); ?>;
                            err.style.display = '';
                        }
                    });
                    xhr.addEventListener('error', function() {
                        addSubmit.disabled = false;
                        var err = document.getElementById('addSpError');
                        err.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                        err.style.display = '';
                    });
                    xhr.open('POST', 'api/vendor-subprocessor-add.php');
                    xhr.send(fd);
                });
            }

            // Edit subprocessor submit
            var editSubmit = document.getElementById('editSpSubmit');
            if (editSubmit) {
                editSubmit.addEventListener('click', function() {
                    var name = document.getElementById('editSpName').value.trim();
                    if (!name) {
                        var err = document.getElementById('editSpError');
                        err.textContent = <?php echo json_encode(t('vendor-onboarding.js_sp_name_required')); ?>;
                        err.style.display = '';
                        return;
                    }
                    editSubmit.disabled = true;
                    var fd = new FormData();
                    fd.append('csrf_token', csrfToken);
                    fd.append('mapping_id', document.getElementById('editSpMappingId').value);
                    fd.append('subprocessor_name', name);
                    fd.append('subprocessor_domain', document.getElementById('editSpDomain').value.trim());
                    fd.append('country', document.getElementById('editSpCountry').value.trim());
                    fd.append('linked_vendor_id', document.getElementById('editSpLinkedVendorId').value);
                    fd.append('service_description', document.getElementById('editSpService').value.trim());
                    fd.append('data_shared', document.getElementById('editSpData').value.trim());
                    var xhr = new XMLHttpRequest();
                    xhr.addEventListener('load', function() {
                        editSubmit.disabled = false;
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                            if (resp.success) {
                                window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=subprocessors';
                            } else {
                                var err = document.getElementById('editSpError');
                                err.textContent = resp.message || <?php echo json_encode(t('vendor-onboarding.js_update_sp_failed')); ?>;
                                err.style.display = '';
                            }
                        } catch(e) {
                            var err = document.getElementById('editSpError');
                            err.textContent = xhr.status === 403 ? <?php echo json_encode(t('vendor-onboarding.js_page_expired')); ?> : <?php echo json_encode(t('vendor-onboarding.js_update_sp_failed')); ?>;
                            err.style.display = '';
                        }
                    });
                    xhr.addEventListener('error', function() {
                        editSubmit.disabled = false;
                        var err = document.getElementById('editSpError');
                        err.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                        err.style.display = '';
                    });
                    xhr.open('POST', 'api/vendor-subprocessor-edit.php');
                    xhr.send(fd);
                });
            }
        })();

        // Toggle reply form visibility
        // Score dropdown toggle
        function toggleOnbScoreMenu() {
            var menu = document.getElementById('onbScoreMenu');
            if (menu) menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        document.addEventListener('click', function(e) {
            var menu = document.getElementById('onbScoreMenu');
            var dropdown = document.getElementById('onbScoreDropdown');
            if (menu && dropdown && !dropdown.contains(e.target)) menu.style.display = 'none';

            // Severity filter buttons
            var btn = e.target.closest('[data-filter-severity]');
            if (btn) {
                var sev = btn.getAttribute('data-filter-severity');
                var tableId = btn.getAttribute('data-filter-table');
                var table = document.getElementById(tableId);
                if (!table) return;
                var rows = table.querySelectorAll('tbody tr[data-severity]');
                var isActive = btn.classList.contains('sev-filter-active');

                // Clear active state on ALL filter buttons targeting this table
                document.querySelectorAll('[data-filter-table="' + tableId + '"]').forEach(function(b) {
                    b.classList.remove('sev-filter-active');
                    b.style.outline = 'none';
                    b.style.boxShadow = 'none';
                });

                // Open the parent <details> if collapsed
                var details = table.closest('details');
                if (details && !details.open) details.open = true;

                if (isActive) {
                    // Remove filter — show all rows
                    rows.forEach(function(r) { r.style.display = ''; });
                } else {
                    // Apply filter — highlight all buttons for this severity+table
                    var firstChild = btn.querySelector('div');
                    var borderColor = btn.style.color || (firstChild && firstChild.style.color) || 'var(--theme-header-color)';
                    document.querySelectorAll('[data-filter-table="' + tableId + '"][data-filter-severity="' + sev + '"]').forEach(function(b) {
                        b.classList.add('sev-filter-active');
                        b.style.outline = '2px solid ' + borderColor;
                        b.style.boxShadow = '0 0 0 3px ' + borderColor + '22';
                    });
                    rows.forEach(function(r) {
                        r.style.display = r.getAttribute('data-severity') === sev ? '' : 'none';
                    });
                }

                // Scroll table into view
                table.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });

        function toggleReplyForm(caseId) {
            var form = document.getElementById('replyForm_' + caseId);
            if (form) {
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
                if (form.style.display === 'block') {
                    var textarea = form.querySelector('textarea');
                    if (textarea) textarea.focus();
                }
            }
        }

