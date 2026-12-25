<?php // vendor-onboarding: scripts: AI pricing extraction and document handling. ?>
        (function() {
            var docFile = null;
            var fileInput = document.getElementById('docFileInput');
            var modal = document.getElementById('docUploadModal');
            if (!fileInput || !modal) return;

            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    docFile = this.files[0];
                    var size = docFile.size >= 1048576 ? (docFile.size / 1048576).toFixed(1) + ' MB' : (docFile.size / 1024).toFixed(1) + ' KB';
                    document.getElementById('docFileInfo').textContent = docFile.name + ' (' + size + ')';
                    document.getElementById('docType').value = '';
                    document.getElementById('docContractFields').style.display = 'none';
                    document.getElementById('docCertFields').style.display = 'none';
                    document.getElementById('docOtherFields').style.display = 'none';
                    document.getElementById('docPricingFields').style.display = 'none';
                    document.getElementById('docUploadProgress').style.display = 'none';
                    document.getElementById('docUploadError').style.display = 'none';
                    document.getElementById('docUploadBtn').disabled = false;
                    document.getElementById('docContractCreation').value = new Date().toISOString().split('T')[0];
                    // Clear pricing fields
                    ['contractId','systemOfRecordLink','renewalNoticeWindow','terminationRights',
                     'annualFee','unitPrice','includedUnits','overagePrice','oneTimeFees','priceIncreaseCap'].forEach(function(f) {
                        var el = document.getElementById('docPricing_' + f);
                        if (el) el.value = '';
                    });
                    ['renewalType','billingFrequency','renewalUplift'].forEach(function(f) {
                        var el = document.getElementById('docPricing_' + f);
                        if (el) el.value = '';
                    });
                    modal.style.display = 'flex';
                }
            });

            document.getElementById('docType').addEventListener('change', function() {
                document.getElementById('docContractFields').style.display = this.value === 'contract' ? '' : 'none';
                document.getElementById('docCertFields').style.display = this.value === 'certification' ? '' : 'none';
                document.getElementById('docOtherFields').style.display = this.value === 'other' ? '' : 'none';
            });

            document.getElementById('docContractType').addEventListener('change', function() {
                var needsExp = (this.value === 'Master Service Agreement' || this.value === 'PO');
                document.getElementById('docContractExpirationReq').style.display = needsExp ? '' : 'none';
                var showPricing = (this.value === 'Order Form' || this.value === 'PO');
                document.getElementById('docPricingFields').style.display = showPricing ? '' : 'none';
                document.getElementById('docCoiFields').style.display = this.value === 'Certificate of Insurance' ? '' : 'none';
            });

            function closeDocModal() {
                modal.style.display = 'none';
                docFile = null;
                fileInput.value = '';
            }

            document.getElementById('docCancelBtn').addEventListener('click', closeDocModal);
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeDocModal();
            });

            document.getElementById('docUploadBtn').addEventListener('click', function() {
                var type = document.getElementById('docType').value;
                if (!type) { alert(<?php echo json_encode(t('vendor-onboarding.js_select_doc_type')); ?>); return; }

                if (type === 'contract') {
                    if (!document.getElementById('docContractName').value.trim()) { alert(<?php echo json_encode(t('vendor-onboarding.js_contract_name_required')); ?>); return; }
                    var cType = document.getElementById('docContractType').value;
                    if (!cType) { alert(<?php echo json_encode(t('vendor-onboarding.js_contract_type_required')); ?>); return; }
                    if (!document.getElementById('docContractCreation').value) { alert(<?php echo json_encode(t('vendor-onboarding.js_creation_date_required')); ?>); return; }
                    if ((cType === 'Master Service Agreement' || cType === 'PO') && !document.getElementById('docContractExpiration').value) { alert(<?php echo json_encode(t('vendor-onboarding.js_expiration_required')); ?>); return; }
                }
                if (type === 'certification') {
                    if (!document.getElementById('docCertType').value) { alert(<?php echo json_encode(t('vendor-onboarding.js_cert_type_required')); ?>); return; }
                    if (!document.getElementById('docCertExpiration').value) { alert(<?php echo json_encode(t('vendor-onboarding.js_cert_expiration_required')); ?>); return; }
                }

                var fd = new FormData();
                fd.append('file', docFile);
                fd.append('csrf_token', csrfToken);
                fd.append('vendor_request_id', '<?php echo $requestId; ?>');
                fd.append('document_type', type);

                if (type === 'contract') {
                    var cTypeVal = document.getElementById('docContractType').value;
                    fd.append('contract_name', document.getElementById('docContractName').value.trim());
                    fd.append('contract_type', cTypeVal);
                    fd.append('contract_creation_date', document.getElementById('docContractCreation').value);
                    fd.append('contract_expiration_date', document.getElementById('docContractExpiration').value);
                    if (cTypeVal === 'Certificate of Insurance') {
                        var limits = {};
                        document.querySelectorAll('[data-coi-limit]').forEach(function(el) { if (el.value.trim()) limits[el.dataset.coiLimit] = el.value.trim(); });
                        fd.append('coi_limits', JSON.stringify(limits));
                    }
                    if (cTypeVal === 'Order Form' || cTypeVal === 'PO') {
                        var pricingFields = ['contractId','systemOfRecordLink','renewalType','billingFrequency',
                            'renewalNoticeWindow','terminationRights','annualFee','unitPrice','includedUnits',
                            'overagePrice','oneTimeFees','priceIncreaseCap','renewalUplift'];
                        var pricing = {};
                        pricingFields.forEach(function(f) {
                            var el = document.getElementById('docPricing_' + f);
                            if (el && el.value !== '') pricing[f] = el.value;
                        });
                        if (Object.keys(pricing).length > 0) {
                            fd.append('contract_pricing', JSON.stringify(pricing));
                        }
                    }
                } else if (type === 'certification') {
                    fd.append('certification_type', document.getElementById('docCertType').value);
                    fd.append('certification_expiration_date', document.getElementById('docCertExpiration').value);
                    fd.append('certification_valid_from', document.getElementById('docCertFrom').value);
                    fd.append('certification_covers_service', document.getElementById('docCertCovers').value);
                } else if (type === 'other') {
                    fd.append('description', document.getElementById('docDescription').value.trim());
                }

                var xhr = new XMLHttpRequest();
                var progressDiv = document.getElementById('docUploadProgress');
                var progressBar = document.getElementById('docProgressBar');
                var progressText = document.getElementById('docProgressText');
                var errorDiv = document.getElementById('docUploadError');

                progressDiv.style.display = '';
                errorDiv.style.display = 'none';
                document.getElementById('docUploadBtn').disabled = true;

                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var pct = Math.round((e.loaded / e.total) * 100);
                        progressBar.style.width = pct + '%';
                        progressText.textContent = pct + '%';
                    }
                });

                xhr.addEventListener('load', function() {
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                        if (resp.success) {
                            window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=documents';
                        } else {
                            errorDiv.textContent = resp.message || <?php echo json_encode(t('vendor-onboarding.js_upload_failed')); ?>;
                            errorDiv.style.display = '';
                            progressDiv.style.display = 'none';
                            document.getElementById('docUploadBtn').disabled = false;
                        }
                    } catch (e) {
                        errorDiv.textContent = <?php echo json_encode(t('vendor-onboarding.js_unexpected_server')); ?>;
                        errorDiv.style.display = '';
                        progressDiv.style.display = 'none';
                        document.getElementById('docUploadBtn').disabled = false;
                    }
                });

                xhr.addEventListener('error', function() {
                    errorDiv.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error_upload')); ?>;
                    errorDiv.style.display = '';
                    progressDiv.style.display = 'none';
                    document.getElementById('docUploadBtn').disabled = false;
                });

                xhr.open('POST', 'api/vendor-document-upload.php');
                xhr.send(fd);
            });
        })();

        // AI Extract Pricing handlers
        <?php if ($docAiEnabled): ?>
        (function() {
            var pricingFieldNames = ['contractId','systemOfRecordLink','renewalType','billingFrequency',
                'renewalNoticeWindow','terminationRights','annualFee','unitPrice','includedUnits',
                'overagePrice','oneTimeFees','priceIncreaseCap','renewalUplift'];

            function populatePricingFields(prefix, pricing) {
                var filled = 0;
                var skipped = 0;
                pricingFieldNames.forEach(function(f) {
                    if (pricing[f] !== undefined && pricing[f] !== '') {
                        var el = document.getElementById(prefix + f);
                        if (el) {
                            // Don't overwrite fields that already have values
                            if (el.value !== '' && el.value !== null) {
                                skipped++;
                                return;
                            }
                            el.value = pricing[f];
                            filled++;
                        }
                    }
                });
                return {filled: filled, skipped: skipped};
            }

            // Poll AI job for contract pricing extraction results
            function pollPricingJob(jobId, btn, statusEl, fieldPrefix) {
                var pollInterval = setInterval(function() {
                    fetch('api/ai-job-status.php?id=' + jobId)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.csrf_token) updateAllCsrfTokens(data.csrf_token);

                        if (data.status === 'completed' && data.result) {
                            clearInterval(pollInterval);
                            btn.disabled = false;
                            btn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                            if (data.result.pricing) {
                                var result = populatePricingFields(fieldPrefix, data.result.pricing);
                                if (result.filled > 0) {
                                    statusEl.textContent = 'Filled ' + result.filled + ' field' + (result.filled !== 1 ? 's' : '') + (result.skipped > 0 ? ' (' + result.skipped + ' kept)' : '');
                                    statusEl.style.color = '#16a34a';
                                } else if (result.skipped > 0) {
                                    statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_all_populated')); ?>;
                                    statusEl.style.color = '#9ca3af';
                                } else {
                                    statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_no_pricing_data')); ?>;
                                    statusEl.style.color = '#9ca3af';
                                }
                            } else {
                                statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_no_pricing_data')); ?>;
                                statusEl.style.color = '#9ca3af';
                            }
                            statusEl.style.display = '';
                        } else if (data.status === 'failed') {
                            clearInterval(pollInterval);
                            btn.disabled = false;
                            btn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                            statusEl.textContent = data.error || <?php echo json_encode(t('vendor-onboarding.js_extraction_failed')); ?>;
                            statusEl.style.color = '#dc2626';
                            statusEl.style.display = '';
                        }
                        // pending/processing: keep polling
                    })
                    .catch(function() {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                        statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                        statusEl.style.color = '#dc2626';
                        statusEl.style.display = '';
                    });
                }, 3000);
            }

            // Upload modal AI button
            var docAiBtn = document.getElementById('docPricingAiBtn');
            if (docAiBtn) {
                docAiBtn.addEventListener('click', function() {
                    var fileInput = document.getElementById('docFileInput');
                    if (!fileInput || !fileInput.files || !fileInput.files[0]) {
                        alert(<?php echo json_encode(t('vendor-onboarding.js_select_file_first')); ?>);
                        return;
                    }

                    var statusEl = document.getElementById('docPricingAiStatus');
                    docAiBtn.disabled = true;
                    docAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.js_extracting')); ?>;
                    statusEl.textContent = '';
                    statusEl.style.display = 'none';

                    var fd = new FormData();
                    fd.append('file', fileInput.files[0]);
                    fd.append('csrf_token', csrfToken);

                    var xhr = new XMLHttpRequest();
                    xhr.addEventListener('load', function() {
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                            if (resp.queued && resp.job_id) {
                                pollPricingJob(resp.job_id, docAiBtn, statusEl, 'docPricing_');
                            } else {
                                docAiBtn.disabled = false;
                                docAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                                statusEl.textContent = resp.error || <?php echo json_encode(t('vendor-onboarding.js_extraction_failed')); ?>;
                                statusEl.style.color = '#dc2626';
                                statusEl.style.display = '';
                            }
                        } catch (e) {
                            docAiBtn.disabled = false;
                            docAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                            statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_unexpected_response')); ?>;
                            statusEl.style.color = '#dc2626';
                            statusEl.style.display = '';
                        }
                    });
                    xhr.addEventListener('error', function() {
                        docAiBtn.disabled = false;
                        docAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                        statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                        statusEl.style.color = '#dc2626';
                        statusEl.style.display = '';
                    });
                    xhr.open('POST', 'api/contract-pricing-ai-extract.php');
                    xhr.send(fd);
                });
            }

            // Edit modal AI button
            var editAiBtn = document.getElementById('editPricingAiBtn');
            if (editAiBtn) {
                editAiBtn.addEventListener('click', function() {
                    var docId = document.getElementById('editDocId').value;
                    if (!docId) {
                        alert(<?php echo json_encode(t('vendor-onboarding.js_no_document_loaded')); ?>);
                        return;
                    }

                    var statusEl = document.getElementById('editPricingAiStatus');
                    editAiBtn.disabled = true;
                    editAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.js_extracting')); ?>;
                    statusEl.textContent = '';
                    statusEl.style.display = 'none';

                    var fd = new FormData();
                    fd.append('document_id', docId);
                    fd.append('csrf_token', csrfToken);

                    var xhr = new XMLHttpRequest();
                    xhr.addEventListener('load', function() {
                        try {
                            var resp = JSON.parse(xhr.responseText);
                            if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                            if (resp.queued && resp.job_id) {
                                pollPricingJob(resp.job_id, editAiBtn, statusEl, 'editPricing_');
                            } else {
                                editAiBtn.disabled = false;
                                editAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                                statusEl.textContent = resp.error || <?php echo json_encode(t('vendor-onboarding.js_extraction_failed')); ?>;
                                statusEl.style.color = '#dc2626';
                                statusEl.style.display = '';
                            }
                        } catch (e) {
                            editAiBtn.disabled = false;
                            editAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                            statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_unexpected_response')); ?>;
                            statusEl.style.color = '#dc2626';
                            statusEl.style.display = '';
                        }
                    });
                    xhr.addEventListener('error', function() {
                        editAiBtn.disabled = false;
                        editAiBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_extract_document')); ?>;
                        statusEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                        statusEl.style.color = '#dc2626';
                        statusEl.style.display = '';
                    });
                    xhr.open('POST', 'api/contract-pricing-ai-extract.php');
                    xhr.send(fd);
                });
            }
        })();
        <?php endif; ?>

        function deleteDocument(arg) {
            var parts = arg.split(',');
            var id = parts[0];
            var filename = parts.slice(1).join(',');
            if (!confirm(<?php echo json_encode(t('vendor-onboarding.js_delete_confirm_prefix')); ?> + filename + <?php echo json_encode(t('vendor-onboarding.js_delete_confirm_suffix')); ?>)) return;
            var fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('document_id', id);
            var xhr = new XMLHttpRequest();
            xhr.addEventListener('load', function() {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                    if (resp.success) {
                        window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=documents';
                    } else {
                        alert(resp.message || <?php echo json_encode(t('vendor-onboarding.js_delete_failed')); ?>);
                    }
                } catch (e) { alert(<?php echo json_encode(t('vendor-onboarding.js_delete_failed')); ?>); }
            });
            xhr.addEventListener('error', function() { alert(<?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>); });
            xhr.open('POST', 'api/vendor-document-delete.php');
            xhr.send(fd);
        }

        function toggleDocumentStatus(id) {
            var fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('document_id', id);
            var xhr = new XMLHttpRequest();
            xhr.addEventListener('load', function() {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                    if (resp.success) {
                        window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=documents';
                    } else {
                        alert(resp.message || <?php echo json_encode(t('vendor-onboarding.js_status_update_failed')); ?>);
                    }
                } catch (e) { alert(<?php echo json_encode(t('vendor-onboarding.js_status_update_failed')); ?>); }
            });
            xhr.addEventListener('error', function() { alert(<?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>); });
            xhr.open('POST', 'api/vendor-document-toggle-status.php');
            xhr.send(fd);
        }

        function editDocumentMeta(docId) {
            var btn = document.querySelector('[data-action="editDocumentMeta"][data-arg="' + docId + '"]');
            if (!btn) return;

            var modal = document.getElementById('docEditModal');
            if (!modal) return;

            // Populate fields from data attributes
            document.getElementById('editDocId').value = docId;
            document.getElementById('editDocType').value = btn.getAttribute('data-doc-type') || 'other';
            document.getElementById('editDocActive').value = btn.getAttribute('data-is-active') || '1';
            document.getElementById('editContractName').value = btn.getAttribute('data-contract-name') || '';
            document.getElementById('editContractType').value = btn.getAttribute('data-contract-type') || '';
            document.getElementById('editContractCreation').value = btn.getAttribute('data-contract-creation') || '';
            document.getElementById('editContractExpiration').value = btn.getAttribute('data-contract-expiration') || '';
            document.getElementById('editCertType').value = btn.getAttribute('data-cert-type') || '';
            document.getElementById('editCertExpiration').value = btn.getAttribute('data-cert-expiration') || '';
            document.getElementById('editCertFrom').value = btn.getAttribute('data-cert-from') || '';
            document.getElementById('editCertCovers').value = btn.getAttribute('data-cert-covers') || '';
            document.getElementById('editDocDescription').value = btn.getAttribute('data-description') || '';
            document.getElementById('editDocError').style.display = 'none';

            // Populate pricing fields from data attribute
            var pricingFields = ['contractId','systemOfRecordLink','renewalType','billingFrequency',
                'renewalNoticeWindow','terminationRights','annualFee','unitPrice','includedUnits',
                'overagePrice','oneTimeFees','priceIncreaseCap','renewalUplift'];
            var pricingData = {};
            try {
                var raw = btn.getAttribute('data-contract-pricing');
                if (raw) pricingData = JSON.parse(raw);
            } catch(e) {}
            pricingFields.forEach(function(f) {
                var el = document.getElementById('editPricing_' + f);
                if (el) el.value = pricingData[f] || '';
            });

            // Show/hide type-specific fields
            toggleEditDocFields();
            modal.style.display = 'flex';
        }

        function toggleEditDocFields() {
            var type = document.getElementById('editDocType').value;
            document.getElementById('editContractFields').style.display = type === 'contract' ? '' : 'none';
            document.getElementById('editCertFields').style.display = type === 'certification' ? '' : 'none';
            document.getElementById('editOtherFields').style.display = type === 'other' ? '' : 'none';
            var cType = document.getElementById('editContractType').value;
            var showPricing = (type === 'contract' && (cType === 'Order Form' || cType === 'PO'));
            document.getElementById('editPricingFields').style.display = showPricing ? '' : 'none';
        }

        (function() {
            var editModal = document.getElementById('docEditModal');
            var editType = document.getElementById('editDocType');
            var cancelBtn = document.getElementById('editDocCancelBtn');
            var saveBtn = document.getElementById('editDocSaveBtn');
            if (!editModal) return;

            if (editType) editType.addEventListener('change', toggleEditDocFields);
            var editCType = document.getElementById('editContractType');
            if (editCType) editCType.addEventListener('change', toggleEditDocFields);

            if (cancelBtn) cancelBtn.addEventListener('click', function() {
                editModal.style.display = 'none';
            });

            editModal.addEventListener('click', function(e) {
                if (e.target === editModal) editModal.style.display = 'none';
            });

            if (saveBtn) saveBtn.addEventListener('click', function() {
                var docId = document.getElementById('editDocId').value;
                var docType = document.getElementById('editDocType').value;
                var errEl = document.getElementById('editDocError');
                errEl.style.display = 'none';

                var fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fd.append('document_id', docId);
                fd.append('document_type', docType);
                fd.append('is_active', document.getElementById('editDocActive').value);

                if (docType === 'contract') {
                    var editCTypeVal = document.getElementById('editContractType').value;
                    fd.append('contract_name', document.getElementById('editContractName').value);
                    fd.append('contract_type', editCTypeVal);
                    fd.append('contract_creation_date', document.getElementById('editContractCreation').value);
                    fd.append('contract_expiration_date', document.getElementById('editContractExpiration').value);
                    if (editCTypeVal === 'Order Form' || editCTypeVal === 'PO') {
                        var ePricingFields = ['contractId','systemOfRecordLink','renewalType','billingFrequency',
                            'renewalNoticeWindow','terminationRights','annualFee','unitPrice','includedUnits',
                            'overagePrice','oneTimeFees','priceIncreaseCap','renewalUplift'];
                        var ePricing = {};
                        ePricingFields.forEach(function(f) {
                            var el = document.getElementById('editPricing_' + f);
                            if (el && el.value !== '') ePricing[f] = el.value;
                        });
                        fd.append('contract_pricing', Object.keys(ePricing).length > 0 ? JSON.stringify(ePricing) : '');
                    } else {
                        fd.append('contract_pricing', '');
                    }
                } else if (docType === 'certification') {
                    fd.append('certification_type', document.getElementById('editCertType').value);
                    fd.append('certification_expiration_date', document.getElementById('editCertExpiration').value);
                    fd.append('certification_valid_from', document.getElementById('editCertFrom').value);
                    fd.append('certification_covers_service', document.getElementById('editCertCovers').value);
                } else {
                    fd.append('description', document.getElementById('editDocDescription').value);
                }

                saveBtn.disabled = true;
                saveBtn.textContent = <?php echo json_encode(t('vendor-onboarding.js_saving')); ?>;
