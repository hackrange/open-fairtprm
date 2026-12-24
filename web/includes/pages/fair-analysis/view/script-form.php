<?php /*
   fair-analysis.php: Page script, part 1: vendor autocomplete, enrichment, calculations and form behavior. Included
   in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Vendor autocomplete for both name and domain fields + enrichment
        (function() {
            const vendorNameInput = document.getElementById('vendor_name');
            const vendorNameResults = document.getElementById('vendor_name_results');
            const domainInput = document.getElementById('vendor_domain');
            const domainResults = document.getElementById('vendor_domain_results');
            const piiInput = document.getElementById('pii_record_count');
            const spiiInput = document.getElementById('spii_record_count');
            const soxInput = document.getElementById('sox_record_count');
            const businessImpactInput = document.getElementById('business_impact');
            const securityScoreInput = document.getElementById('security_score');
            const iso27001Input = document.getElementById('iso_27001_certified');
            const scopeOfWorkInput = document.getElementById('scope_of_work');
            const enrichmentStatus = document.getElementById('enrichmentStatus');

            // The page draws its own drop-down over the list; it follows only when told the value changed
            function setGrade(grade) {
                securityScoreInput.value = grade;
                securityScoreInput.dispatchEvent(new Event('change', {bubbles: true}));
            }

            let currentResults = [];
            let selectedIndex = -1;
            let activeResultsContainer = null;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text || '';
                return div.innerHTML;
            }

            function setupAutocomplete(input, resultsContainer) {
                if (!input || !resultsContainer) return;

                let debounceTimer = null;

                input.addEventListener('input', function() {
                    const query = this.value.trim();
                    if (debounceTimer) clearTimeout(debounceTimer);

                    if (query.length < 2) {
                        hideResults(resultsContainer);
                        return;
                    }

                    debounceTimer = setTimeout(function() {
                        searchVendors(query, resultsContainer);
                    }, 300);
                });

                input.addEventListener('keydown', function(e) {
                    if (!resultsContainer.classList.contains('active')) return;

                    const items = resultsContainer.querySelectorAll('.autocomplete-item');
                    if (items.length === 0) return;

                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                        updateSelection(items);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        selectedIndex = Math.max(selectedIndex - 1, 0);
                        updateSelection(items);
                    } else if (e.key === 'Enter' && selectedIndex >= 0) {
                        e.preventDefault();
                        selectVendor(currentResults[selectedIndex]);
                    } else if (e.key === 'Escape') {
                        hideResults(resultsContainer);
                    }
                });

                input.addEventListener('blur', function() {
                    setTimeout(function() { hideResults(resultsContainer); }, 200);
                });
            }

            function searchVendors(query, resultsContainer) {
                activeResultsContainer = resultsContainer;
                fetch('api/search-fair-vendors.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.vendors.length > 0) {
                            currentResults = data.vendors;
                            showResults(data.vendors, resultsContainer);
                        } else {
                            hideResults(resultsContainer);
                        }
                    })
                    .catch(err => {
                        console.error('Search error:', err);
                        hideResults(resultsContainer);
                    });
            }

            function showResults(vendors, container) {
                container.innerHTML = '';
                selectedIndex = -1;

                vendors.forEach((vendor, index) => {
                    const div = document.createElement('div');
                    div.className = 'autocomplete-item';

                    const nameDisplay = vendor.name || '(No name)';
                    const domainDisplay = vendor.domain || '(No domain)';

                    div.innerHTML =
                        '<span class="vendor-source">' + (vendor.source === 'fair' ? 'FAIR' : 'Onboarding') + '</span>' +
                        '<div class="vendor-domain">' + escapeHtml(nameDisplay) + '</div>' +
                        '<div class="vendor-name">' + escapeHtml(domainDisplay) + '</div>';

                    div.addEventListener('click', function() {
                        selectVendor(vendor);
                    });

                    container.appendChild(div);
                });

                container.classList.add('active');
            }

            function hideResults(container) {
                if (container) {
                    container.classList.remove('active');
                }
                selectedIndex = -1;
            }

            function updateSelection(items) {
                items.forEach((item, i) => {
                    item.classList.toggle('selected', i === selectedIndex);
                });
                if (selectedIndex >= 0) {
                    items[selectedIndex].scrollIntoView({ block: 'nearest' });
                }
            }

            // Show enrichment loading indicator
            function showEnrichmentLoading() {
                if (enrichmentStatus) {
                    enrichmentStatus.innerHTML = '<span class="enrichment-loading">Enriching vendor data...</span>';
                }
            }

            // Show enrichment results
            function showEnrichmentResult(count) {
                if (enrichmentStatus && count > 0) {
                    enrichmentStatus.innerHTML = '<span class="enrichment-badge">' + count + ' fields auto-populated from vendor data</span>';
                    setTimeout(function() { enrichmentStatus.innerHTML = ''; }, 5000);
                } else if (enrichmentStatus) {
                    enrichmentStatus.innerHTML = '';
                }
            }

            // Apply enrichment data from the API
            function applyEnrichmentData(data) {
                let fieldsPopulated = 0;

                // Helper: set a textarea/input value if it's currently empty
                function setIfEmpty(id, value) {
                    if (!value) return false;
                    var el = document.getElementById(id);
                    if (el && !el.value) {
                        el.value = value;
                        fieldsPopulated++;
                        return true;
                    }
                    return false;
                }

                // PII/SPII/SOX
                if (piiInput && (!piiInput.value || piiInput.value === '0') && data.pii_record_count > 0) {
                    piiInput.value = data.pii_record_count; fieldsPopulated++;
                }
                if (spiiInput && (!spiiInput.value || spiiInput.value === '0') && data.spii_record_count > 0) {
                    spiiInput.value = data.spii_record_count; fieldsPopulated++;
                }
                if (soxInput && (!soxInput.value || soxInput.value === '0') && data.sox_record_count > 0) {
                    soxInput.value = data.sox_record_count; fieldsPopulated++;
                }

                // Security score
                if (securityScoreInput && !securityScoreInput.value && data.security_score) {
                    setGrade(data.security_score); fieldsPopulated++;
                }

                // ISO 27001
                if (iso27001Input && data.has_valid_iso_27001) {
                    iso27001Input.checked = true; fieldsPopulated++;
                }
                var isoNote = document.getElementById('isoCertNote');
                var iso = data.iso_certificate || {};
                if (isoNote) {
                    isoNote.hidden = iso.state !== 'expired' && iso.state !== 'undated';
                    isoNote.textContent = iso.state === 'expired'
                        ? <?php echo json_encode(t('fair-analysis.iso_expired'), JSON_HEX_TAG | JSON_HEX_AMP); ?>.replace('%s', iso.expiry)
                        : <?php echo json_encode(t('fair-analysis.iso_undated'), JSON_HEX_TAG | JSON_HEX_AMP); ?>;
                }

                // Certifications
                setIfEmpty('certifications', data.certifications);

                // Third-party vendor list (from technologies)
                setIfEmpty('third_party_vendor_list', data.third_party_vendor_list);

                // Scope of work
                if (scopeOfWorkInput && !scopeOfWorkInput.value && data.scope_of_work) {
                    scopeOfWorkInput.value = data.scope_of_work; fieldsPopulated++;
                }

                // Business impact
                if (businessImpactInput && !businessImpactInput.value && data.business_impact) {
                    businessImpactInput.value = data.business_impact; fieldsPopulated++;
                }

                // Threat intelligence (enhanced with signal summary)
                setIfEmpty('threat_intelligence', data.threat_intelligence);

                // Fallback: legacy vulnerability_summary if no full threat_intelligence
                if (!data.threat_intelligence) {
                    var threatInput = document.getElementById('threat_intelligence');
                    if (threatInput && !threatInput.value && data.vulnerability_summary) {
                        threatInput.value = '[Security scanner findings] ' + data.vulnerability_summary;
                        fieldsPopulated++;
                    }
                }

                // New enrichment fields from SRS, assessments, onboarding
                setIfEmpty('vulnerability_data', data.vulnerability_data);
                setIfEmpty('configuration_data', data.configuration_data);
                setIfEmpty('msa', data.msa);
                setIfEmpty('risk_assessment', data.risk_assessment);
                setIfEmpty('vendor_risk_assessment', data.vendor_risk_assessment);
                setIfEmpty('compliance_data', data.compliance_data);
                setIfEmpty('compliance', data.compliance);
                setIfEmpty('medium_of_data', data.medium_of_data);
                setIfEmpty('security_questionnaire', data.security_questionnaire);
                setIfEmpty('vendor_performance', data.vendor_performance);
                setIfEmpty('supply_chain_risk_mgmt', data.supply_chain_risk_mgmt);

                // Assessment-mapped security control fields (only if not already filled)
                setIfEmpty('security_governance', data.security_governance);
                setIfEmpty('incident_response_plan', data.incident_response_plan);
                setIfEmpty('continuous_monitoring', data.continuous_monitoring);
                setIfEmpty('security_awareness_training', data.security_awareness_training);
                setIfEmpty('vulnerability_management', data.vulnerability_management);
                setIfEmpty('patch_management', data.patch_management);
                setIfEmpty('access_controls', data.access_controls);
                setIfEmpty('data_encryption', data.data_encryption);
                setIfEmpty('network_security', data.network_security);

                // Vendor cyber insurance coverage
                var insuranceInput = document.getElementById('vendor_cyber_insurance_coverage');
                if (insuranceInput && (!insuranceInput.value || insuranceInput.value === '0') && data.vendor_cyber_insurance_coverage) {
                    insuranceInput.value = data.vendor_cyber_insurance_coverage;
                    fieldsPopulated++;
                }

                // ISO 27001 inferred fields -- only fill empty fields (after assessment fields,
                // so assessment-specific data takes priority over generic ISO inferences)
                if (data.iso_inferred_fields) {
                    var inferredMap = {
                        'vulnerability_management': 'vulnerability_management',
                        'compliance': 'compliance',
                        'security_governance': 'security_governance',
                        'incident_response_plan': 'incident_response_plan',
                        'continuous_monitoring': 'continuous_monitoring',
                        'security_awareness_training': 'security_awareness_training',
                        'patch_management': 'patch_management',
                        'access_controls': 'access_controls',
                        'data_encryption': 'data_encryption',
                        'network_security': 'network_security'
                    };
                    for (var key in inferredMap) {
                        var el = document.getElementById(inferredMap[key]);
                        if (el && !el.value && data.iso_inferred_fields[key]) {
                            el.value = data.iso_inferred_fields[key];
                            fieldsPopulated++;
                        }
                    }
                }

                // Populate Security Intelligence Summary card
                populateIntelCard(data);

                return fieldsPopulated;
            }

            // Populate the Security Intelligence Summary card from enrichment data
            function populateIntelCard(data) {
                var card = document.getElementById('securityIntelCard');
                if (!card) return;

                var hasIntel = false;

                // Shodan section
                var shodanSection = document.getElementById('intelShodanSection');
                if (data.shodan_intel && data.shodan_intel.available) {
                    var si = data.shodan_intel;
                    document.getElementById('intelShodanScore').textContent = si.score + '/100 (Grade ' + si.grade + ')';

                    var positiveItems = [];
                    if (si.has_waf) positiveItems.push('WAF/CDN');
                    if (si.has_tls13) positiveItems.push('TLS 1.3');
                    if (si.has_hsts) positiveItems.push('HSTS');
                    if (si.has_enterprise_cloud) positiveItems.push('Enterprise Cloud');
                    if (si.has_no_cves) positiveItems.push('No CVEs');
                    if (si.has_dmarc_reject) positiveItems.push('DMARC Reject');
                    if (si.has_spf_hard_fail) positiveItems.push('SPF Hard Fail');

                    var negativeItems = [];
                    if (si.critical_cves > 0) negativeItems.push(si.critical_cves + ' Critical CVEs');
                    if (si.high_cves > 0) negativeItems.push(si.high_cves + ' High CVEs');
                    if (si.has_exposed_db) negativeItems.push('DB Exposed');
                    if (si.has_exposed_admin) negativeItems.push('Admin Exposed');
                    if (si.has_tls10) negativeItems.push('TLS 1.0');
                    if (si.has_no_dmarc) negativeItems.push('No DMARC');
                    if (si.has_no_spf) negativeItems.push('No SPF');
                    if (si.has_self_signed) negativeItems.push('Self-Signed Cert');
                    if (si.has_shared_hosting) negativeItems.push('Shared Hosting');

                    var posEl = document.getElementById('intelShodanPositive');
                    var negEl = document.getElementById('intelShodanNegative');
                    posEl.innerHTML = positiveItems.length > 0 ? positiveItems.map(function(s){return '<span style="margin-right:6px;">&#10003; '+s+'</span>';}).join('') : '';
                    negEl.innerHTML = negativeItems.length > 0 ? negativeItems.map(function(s){return '<span style="margin-right:6px;">&#10007; '+s+'</span>';}).join('') : '';

                    shodanSection.style.display = 'block';
                    hasIntel = true;
                }

                // UpGuard section
                var ugSection = document.getElementById('intelUpguardSection');
                if (data.upguard_intel && data.upguard_intel.available) {
                    var ui = data.upguard_intel;
                    document.getElementById('intelUpguardScore').textContent = ui.score + '/950 (Grade ' + ui.grade + ')';
                    document.getElementById('intelUpguardRisks').textContent =
                        'Critical: ' + ui.critical_risks + '  High: ' + ui.high_risks + '  Medium: ' + ui.medium_risks;
                    ugSection.style.display = 'block';
                    hasIntel = true;
                }

                // Revenue cap
                var rcSection = document.getElementById('intelRevCapSection');
                if (data.revenue_cap && data.revenue_cap > 0) {
                    document.getElementById('intelRevCap').textContent = '$' + data.revenue_cap.toLocaleString('en-US', {maximumFractionDigits: 0}) + ' max ALE';
                    rcSection.style.display = 'block';
                    hasIntel = true;
                }

                card.style.display = hasIntel ? 'block' : 'none';
            }

            function selectVendor(vendor) {
                // Fill vendor name and domain immediately
                if (vendorNameInput) vendorNameInput.value = vendor.name || '';
                if (domainInput) domainInput.value = vendor.domain || '';

                // Fill basic fields from search results
                if (piiInput && (!piiInput.value || piiInput.value === '0') && vendor.pii_record_count > 0) {
                    piiInput.value = vendor.pii_record_count;
                }
                if (spiiInput && (!spiiInput.value || spiiInput.value === '0') && vendor.spii_record_count > 0) {
                    spiiInput.value = vendor.spii_record_count;
                }
                if (soxInput && (!soxInput.value || soxInput.value === '0') && vendor.sox_record_count > 0) {
                    soxInput.value = vendor.sox_record_count;
                }
                if (businessImpactInput && !businessImpactInput.value && vendor.business_impact) {
                    businessImpactInput.value = vendor.business_impact;
                }
                if (securityScoreInput && !securityScoreInput.value && vendor.security_score) {
                    setGrade(vendor.security_score);
                }
                if (iso27001Input && vendor.iso_27001_certified) {
                    iso27001Input.checked = vendor.iso_27001_certified == 1;
                }
                if (scopeOfWorkInput && !scopeOfWorkInput.value && vendor.scope_of_work) {
                    scopeOfWorkInput.value = vendor.scope_of_work;
                }

                hideResults(vendorNameResults);
                hideResults(domainResults);

                // Call enrichment API for additional data (technologies, certs, ISO inference)
                showEnrichmentLoading();
                fetch('api/enrich-fair-vendor.php?vendor_name=' + encodeURIComponent(vendor.name || '') +
                      '&vendor_domain=' + encodeURIComponent(vendor.domain || ''))
                    .then(function(r) { return r.json(); })
                    .then(function(result) {
                        if (result.success && result.data) {
                            var count = applyEnrichmentData(result.data);
                            showEnrichmentResult(count);
                        } else {
                            showEnrichmentResult(0);
                        }
                    })
                    .catch(function() { showEnrichmentResult(0); });

                // Also fetch SRS data if domain exists (for vuln/config data from UpGuard)
                if (vendor.domain) {
                    fetchSRSData(vendor.domain);
                }
            }

            // SRS data lookup
            const srsAvailable = <?php echo $srsAvailable ? 'true' : 'false'; ?>;
            const vulnerabilityDataInput = document.getElementById('vulnerability_data');
            const configurationDataInput = document.getElementById('configuration_data');
            let srsLookupTimer = null;

            function fetchSRSData(domain) {
                if (!srsAvailable || !domain) return;

                fetch('api/get-srs-data.php?domain=' + encodeURIComponent(domain))
                    .then(response => response.json())
                    .then(result => {
                        if (result.success && result.data) {
                            applySRSData(result.data);
                        }
                    })
                    .catch(err => {
                        console.error('SRS lookup error:', err);
                    });
            }

            function applySRSData(data) {
                if (securityScoreInput && data.grade) {
                    if (!securityScoreInput.value) {
                        setGrade(data.grade);
                    }
                }

                if (vulnerabilityDataInput && data.vulnerability_data) {
                    if (vulnerabilityDataInput.value && !vulnerabilityDataInput.value.includes('[SRS Data]')) {
                        vulnerabilityDataInput.value = '[SRS Data - Score: ' + data.score + ' (' + data.grade + ')]\n' +
                            data.vulnerability_data + '\n\n' +
                            '[Previous Notes]\n' + vulnerabilityDataInput.value;
                    } else if (!vulnerabilityDataInput.value) {
                        vulnerabilityDataInput.value = '[SRS Data - Score: ' + data.score + ' (' + data.grade + ')]\n' +
                            data.vulnerability_data;
                    }
                }

                if (configurationDataInput && data.configuration_data) {
                    if (configurationDataInput.value && !configurationDataInput.value.includes('[SRS Data]')) {
                        configurationDataInput.value = '[SRS Data - Score: ' + data.score + ' (' + data.grade + ')]\n' +
                            data.configuration_data + '\n\n' +
                            '[Previous Notes]\n' + configurationDataInput.value;
                    } else if (!configurationDataInput.value) {
                        configurationDataInput.value = '[SRS Data - Score: ' + data.score + ' (' + data.grade + ')]\n' +
                            data.configuration_data;
                    }
                }
            }

            // Trigger SRS lookup when domain field loses focus
            if (domainInput && srsAvailable) {
                domainInput.addEventListener('blur', function() {
                    const domain = this.value.trim();
                    if (domain && domain.includes('.')) {
                        if (srsLookupTimer) clearTimeout(srsLookupTimer);
                        srsLookupTimer = setTimeout(function() {
                            fetchSRSData(domain);
                        }, 500);
                    }
                });
            }

            // Initialize autocomplete on both fields
            setupAutocomplete(vendorNameInput, vendorNameResults);
            setupAutocomplete(domainInput, domainResults);

            // Auto-enrich on page load if editing an existing analysis with a vendor.
            // This fills any empty fields from onboarding, SRS, Shodan, assessments, etc.
            // The applyEnrichmentData() function only sets fields that are currently empty,
            // so existing data is never overwritten.
            var isEditMode = <?php echo json_encode($editMode); ?>;
            if (isEditMode && vendorNameInput && vendorNameInput.value) {
                showEnrichmentLoading();
                fetch('api/enrich-fair-vendor.php?vendor_name=' + encodeURIComponent(vendorNameInput.value) +
                      '&vendor_domain=' + encodeURIComponent((domainInput && domainInput.value) || ''))
                    .then(function(r) { return r.json(); })
                    .then(function(result) {
                        if (result.success && result.data) {
                            var count = applyEnrichmentData(result.data);
                            showEnrichmentResult(count);
                        } else {
                            showEnrichmentResult(0);
                        }
                    })
                    .catch(function() { showEnrichmentResult(0); });

                // Also fetch SRS data for vulnerability/configuration fields
                if (domainInput && domainInput.value) {
                    fetchSRSData(domainInput.value);
                }
            }
        })();

