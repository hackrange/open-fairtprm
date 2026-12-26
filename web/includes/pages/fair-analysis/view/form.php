<?php /*
   fair-analysis.php: Main layout: sidebar and the analysis form. Included in place; runs in the page's scope.
*/ ?>
        <!-- Main Layout with Sidebar -->
        <div class="main-layout">
            <?php $currentPage = 'fair'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <main class="main-content">
                <!-- Welcome Header with Search -->
                <div class="welcome-header">
                    <div>
                        <h1 style="font-size: 18px; font-weight: 600; color: #333; margin: 0 0 5px 0;"><?php echo e(t('fair-analysis.heading')); ?></h1>
                        <p style="color: #666; margin: 0; font-size: 14px;"><?php echo e(t('fair-analysis.subheading')); ?></p>
                    </div>
                    <?php if ($isAdmin || $isCyberTPRM || $isProcurement): ?>
                    <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                        <input type="text" id="vendorSearchInput" placeholder="<?php echo e(t('fair-analysis.search_placeholder')); ?>"
                               class="focus-ring"
                               style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                               <?php if ($isProcurement && !$isAdmin && !$isCyberTPRM): ?>data-link-base="vendor-onboarding.php"<?php endif; ?>>
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128270;</span>
                        <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                    </div>
                    <?php endif; ?>

                </div>

                <div id="enrichmentStatus"></div>

                <!-- Security Intelligence Summary (populated via JS after vendor enrichment) -->
                <div id="securityIntelCard" style="display: none; margin-bottom: 20px;">
                    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 16px 20px;">
                        <h4 style="margin: 0 0 12px 0; font-size: 14px; color: #0c4a6e; font-weight: 600;"><?php echo e(t('fair-analysis.security_intel_summary')); ?></h4>
                        <div style="display: flex; gap: 24px; flex-wrap: wrap; font-size: 13px; color: #334155;">
                            <div id="intelShodanSection" style="display: none;">
                                <strong style="color: #0c4a6e;"><?php echo e((new ShodanService())->getScoringConfig()['display_name']); ?>:</strong>
                                <span id="intelShodanScore"></span>
                                <div id="intelShodanPositive" style="color: #059669; margin-top: 4px;"></div>
                                <div id="intelShodanNegative" style="color: #dc2626; margin-top: 2px;"></div>
                            </div>
                            <div id="intelUpguardSection" style="display: none;">
                                <strong style="color: #0c4a6e;"><?php echo e((new SRSService())->getScoringConfig()['display_name']); ?>:</strong>
                                <span id="intelUpguardScore"></span>
                                <div id="intelUpguardRisks" style="margin-top: 4px;"></div>
                            </div>
                            <div id="intelRevCapSection" style="display: none;">
                                <strong style="color: #0c4a6e;"><?php echo e(t('fair-analysis.revenue_cap')); ?></strong>
                                <span id="intelRevCap"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" style="white-space: pre-line;"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <?php if ($pendingDraft): ?>
                <form method="POST" action="fair-analysis.php?id=<?php echo $analysisId; ?>" id="pendingDraft" class="alert alert-info" data-confirm="<?php echo e(t('fair-analysis.draft_discard_confirm')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <?php echo e(t('fair-analysis.draft_banner', $pendingDraft['by'] ?: '-', date('M d, Y H:i', strtotime($pendingDraft['at'])))); ?>
                    <button type="submit" name="discard_draft" value="1" class="btn btn-sm btn-secondary"><?php echo e(t('fair-analysis.draft_discard')); ?></button>
                </form>
                <?php endif; ?>

                <form method="POST" action="fair-analysis.php<?php echo $editMode ? '?id=' . $analysisId : ''; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <?php if ($editMode): ?><input type="hidden" name="seen" value="<?php echo e($pendingDrafts->stamp($analysisId)); ?>"><?php endif; ?>
                    <?php if ($vendorHasOne): ?>
                    <p id="vendorHasOne" class="alert alert-info">
                        <label><input type="checkbox" name="update_existing" value="<?php echo $vendorHasOne; ?>"> <?php echo e(t('fair-analysis.save_over')); ?></label>
                        <a href="view-result.php?id=<?php echo $vendorHasOne; ?>" target="_blank" rel="noopener"><?php echo e(t('fair-analysis.save_over_open')); ?></a>
                    </p>
                    <?php endif; ?>


                    <!-- Vendor Information -->
                    <div class="section-header">
                        <h3><?php echo e(t('fair-analysis.section_vendor_info')); ?></h3>
                    </div>
                    <div class="section-content">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="vendor_name" class="required"><?php echo e(t('fair-analysis.lbl_vendor_name')); ?></label>
                                <div class="autocomplete-container" style="position: relative;">
                                    <input type="text" id="vendor_name" name="vendor_name" class="form-control"
                                           value="<?php echo e($analysis['vendor_name'] ?? ''); ?>"
                                           autocomplete="off" required>
                                    <div id="vendor_name_results" class="autocomplete-results"></div>
                                </div>
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_type_search')); ?></small>
                            </div>
                            <div class="form-group">
                                <label for="vendor_domain"><?php echo e(t('fair-analysis.lbl_vendor_domain')); ?></label>
                                <div class="autocomplete-container" style="position: relative;">
                                    <input type="text" id="vendor_domain" name="vendor_domain" class="form-control"
                                           placeholder="example.com"
                                           value="<?php echo e($analysis['vendor_domain'] ?? ''); ?>"
                                           autocomplete="off">
                                    <div id="vendor_domain_results" class="autocomplete-results"></div>
                                </div>
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_enter_domain')); ?></small>
                            </div>
                        </div>
                    </div>

                    <!-- Cyber Security Section -->
                    <div class="section-header">
                        <h3><?php echo e(t('fair-analysis.section_cyber_security')); ?></h3>
                    </div>
                    <div class="section-content">
                        <div class="form-group">
                            <label for="msa"><?php echo e(t('fair-analysis.lbl_msa')); ?></label>
                            <textarea id="msa" name="msa" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_msa')); ?>"><?php echo e($analysis['msa'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="scope_of_work"><?php echo e(t('fair-analysis.lbl_scope_of_work')); ?></label>
                            <textarea id="scope_of_work" name="scope_of_work" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_scope_of_work')); ?>"><?php echo e($analysis['scope_of_work'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="medium_of_data"><?php echo e(t('fair-analysis.lbl_medium_of_data')); ?></label>
                            <textarea id="medium_of_data" name="medium_of_data" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_medium_of_data')); ?>"><?php echo e($analysis['medium_of_data'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="certifications"><?php echo e(t('fair-analysis.lbl_certifications')); ?></label>
                            <textarea id="certifications" name="certifications" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_certifications')); ?>"><?php echo e($analysis['certifications'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="compliance"><?php echo e(t('fair-analysis.lbl_compliance')); ?></label>
                            <textarea id="compliance" name="compliance" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_compliance')); ?>"><?php echo e($analysis['compliance'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="security_governance"><?php echo e(t('fair-analysis.lbl_security_governance')); ?></label>
                            <textarea id="security_governance" name="security_governance" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_security_governance')); ?>"><?php echo e($analysis['security_governance'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="incident_response_plan"><?php echo e(t('fair-analysis.lbl_incident_response')); ?></label>
                            <textarea id="incident_response_plan" name="incident_response_plan" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_incident_response')); ?>"><?php echo e($analysis['incident_response_plan'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="continuous_monitoring"><?php echo e(t('fair-analysis.lbl_continuous_monitoring')); ?></label>
                            <textarea id="continuous_monitoring" name="continuous_monitoring" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_continuous_monitoring')); ?>"><?php echo e($analysis['continuous_monitoring'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="supply_chain_risk_mgmt"><?php echo e(t('fair-analysis.lbl_supply_chain')); ?></label>
                            <textarea id="supply_chain_risk_mgmt" name="supply_chain_risk_mgmt" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_supply_chain')); ?>"><?php echo e($analysis['supply_chain_risk_mgmt'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="security_awareness_training"><?php echo e(t('fair-analysis.lbl_security_awareness')); ?></label>
                            <textarea id="security_awareness_training" name="security_awareness_training" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_security_awareness')); ?>"><?php echo e($analysis['security_awareness_training'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="vulnerability_management"><?php echo e(t('fair-analysis.lbl_vuln_management')); ?></label>
                            <textarea id="vulnerability_management" name="vulnerability_management" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_vuln_management')); ?>"><?php echo e($analysis['vulnerability_management'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="patch_management"><?php echo e(t('fair-analysis.lbl_patch_management')); ?></label>
                            <textarea id="patch_management" name="patch_management" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_patch_management')); ?>"><?php echo e($analysis['patch_management'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="access_controls"><?php echo e(t('fair-analysis.lbl_access_controls')); ?></label>
                            <textarea id="access_controls" name="access_controls" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_access_controls')); ?>"><?php echo e($analysis['access_controls'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="data_encryption"><?php echo e(t('fair-analysis.lbl_data_encryption')); ?></label>
                            <textarea id="data_encryption" name="data_encryption" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_data_encryption')); ?>"><?php echo e($analysis['data_encryption'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="network_security"><?php echo e(t('fair-analysis.lbl_network_security')); ?></label>
                            <textarea id="network_security" name="network_security" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_network_security')); ?>"><?php echo e($analysis['network_security'] ?? ''); ?></textarea>
                        </div>

                    </div>

                    <!-- Vendor Risk Section -->
                    <div class="section-header">
                        <h3><?php echo e(t('fair-analysis.section_vendor_risk')); ?></h3>
                    </div>
                    <div class="section-content">
                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="security_score" class="required"><?php echo e(t('fair-analysis.lbl_security_score')); ?></label>
                                <select id="security_score" name="security_score" class="form-control" required>
                                    <option value=""><?php echo e(t('fair-analysis.opt_select_grade')); ?></option>
                                    <option value="A" <?php echo (($analysis['security_score'] ?? '') === 'A') ? 'selected' : ''; ?>><?php echo e(t('fair-analysis.opt_grade_a')); ?></option>
                                    <option value="B" <?php echo (($analysis['security_score'] ?? '') === 'B') ? 'selected' : ''; ?>><?php echo e(t('fair-analysis.opt_grade_b')); ?></option>
                                    <option value="C" <?php echo (($analysis['security_score'] ?? '') === 'C') ? 'selected' : ''; ?>><?php echo e(t('fair-analysis.opt_grade_c')); ?></option>
                                    <option value="D" <?php echo (($analysis['security_score'] ?? '') === 'D') ? 'selected' : ''; ?>><?php echo e(t('fair-analysis.opt_grade_d', number_format(FairCalculator::VULN_GRADE_D, 1))); ?></option>
                                    <option value="F" <?php echo (($analysis['security_score'] ?? '') === 'F') ? 'selected' : ''; ?>><?php echo e(t('fair-analysis.opt_grade_f', number_format(FairCalculator::VULN_GRADE_F, 1))); ?></option>
                                </select>
                                <small style="color: #666; font-size: 12px;">
                                    <?php echo e(t('fair-analysis.hint_grade_multipliers')); ?>
                                    <?php if ($srsAvailable): ?>
                                    <span style="color: #28a745;"><?php echo e(t('fair-analysis.hint_srs_active')); ?></span>
                                    <?php endif; ?>
                                </small>
                                <?php // An old reason stands only while the grade on file is the one it was given for
                                $saved = json_decode((string)($analysis['calc_factors'] ?? ''), true) ?: [];
                                $savedReason = !empty($saved['grade_reason']) && ($saved['grade_on_file'] ?? '') === FairCalculator::gradeReplaced('', FairCalculator::vendorIdByName((string)($analysis['vendor_name'] ?? ''))) ? $saved['grade_reason']['text'] : ''; ?>
                                <label for="grade_reason" style="margin-top: 8px; font-size: 13px; font-weight: normal;"><?php echo e(t('fair-analysis.grade_reason')); ?></label>
                                <input type="text" id="grade_reason" name="grade_reason" class="form-control" maxlength="500" value="<?php echo e((string)($analysis['grade_reason'] ?? $savedReason)); ?>">
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.grade_reason_help')); ?></small>
                            </div>
                            <div class="form-group">
                                <label for="iso_27001_certified"><?php echo e(t('fair-analysis.lbl_iso_cert')); ?></label>
                                <div style="padding: 10px 0;">
                                    <input type="checkbox" id="iso_27001_certified" name="iso_27001_certified" value="1" <?php echo isset($analysis['iso_27001_certified']) && $analysis['iso_27001_certified'] ? 'checked' : ''; ?>>
                                    <label for="iso_27001_certified" style="display: inline; margin-left: 8px; font-weight: normal;">
                                        <?php echo e(t('fair-analysis.lbl_iso_certified_check')); ?>
                                    </label>
                                </div>
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_iso_indicates')); ?></small>
                                <small id="isoCertNote" class="fair-iso-note"<?php $isoNote = FairEvidence::isoNote($isoCertificate ?? []); if ($isoNote === '') echo ' hidden'; ?>><?php echo e($isoNote); ?></small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="vulnerability_data"><?php echo e(t('fair-analysis.lbl_vuln_data')); ?></label>
                            <textarea id="vulnerability_data" name="vulnerability_data" class="form-control"
                                      placeholder="Vendor's vulnerability data, including the number and severity of vulnerabilities<?php echo $srsAvailable ? ' (Auto-populated from SRS)' : ''; ?>"><?php echo e($analysis['vulnerability_data'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="configuration_data"><?php echo e(t('fair-analysis.lbl_config_data')); ?></label>
                            <textarea id="configuration_data" name="configuration_data" class="form-control"
                                      placeholder="Vendor's configuration data<?php echo $srsAvailable ? ' (Auto-populated from SRS)' : ''; ?>"><?php echo e($analysis['configuration_data'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="compliance_data"><?php echo e(t('fair-analysis.lbl_compliance_data')); ?></label>
                            <textarea id="compliance_data" name="compliance_data" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_compliance_data')); ?>"><?php echo e($analysis['compliance_data'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="risk_assessment"><?php echo e(t('fair-analysis.lbl_risk_assessment')); ?></label>
                            <textarea id="risk_assessment" name="risk_assessment" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_risk_assessment')); ?>"><?php echo e($analysis['risk_assessment'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="threat_intelligence"><?php echo e(t('fair-analysis.lbl_threat_intel')); ?></label>
                            <textarea id="threat_intelligence" name="threat_intelligence" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_threat_intel')); ?>"><?php echo e($analysis['threat_intelligence'] ?? ''); ?></textarea>
                        </div>

                    </div>

                    <!-- SRS Input Section -->
                    <div class="section-header">
                        <h3><?php echo e(t('fair-analysis.section_srs_input')); ?></h3>
                    </div>
                    <div class="section-content">
                        <div class="form-group">
                            <label for="vendor_risk_assessment"><?php echo e(t('fair-analysis.lbl_vendor_risk_assessment')); ?></label>
                            <textarea id="vendor_risk_assessment" name="vendor_risk_assessment" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_vendor_risk_assessment')); ?>"><?php echo e($analysis['vendor_risk_assessment'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="security_questionnaire"><?php echo e(t('fair-analysis.lbl_security_questionnaire')); ?></label>
                            <textarea id="security_questionnaire" name="security_questionnaire" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_security_questionnaire')); ?>"><?php echo e($analysis['security_questionnaire'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="compliance_questionnaire"><?php echo e(t('fair-analysis.lbl_compliance_questionnaire')); ?></label>
                            <textarea id="compliance_questionnaire" name="compliance_questionnaire" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_compliance_questionnaire')); ?>"><?php echo e($analysis['compliance_questionnaire'] ?? ''); ?></textarea>
                        </div>

                        <?php $sharing = trim((string)($analysis['data_sharing'] ?? '')); $sharingOptions = ['' => t('fair-analysis.not_answered'), 'Yes' => t('fair-analysis.opt_yes'), 'No' => t('fair-analysis.opt_no')];
                        if (!isset($sharingOptions[$sharing])) $sharingOptions[$sharing] = $sharing; // the words of an import ?>
                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="data_sharing"><?php echo e(t('fair-analysis.lbl_data_sharing')); ?></label>
                                <select id="data_sharing" name="data_sharing" class="form-control">
                                    <?php foreach ($sharingOptions as $value => $label): ?>
                                    <option value="<?php echo e((string)$value); ?>"<?php echo (string)$value === $sharing ? ' selected' : ''; ?>><?php echo e($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_data_sharing')); ?></small>
                            </div>
                            <div class="form-group"<?php echo trim((string)($analysis['data_classification'] ?? '')) === '' ? ' hidden' : ''; // only an import sets it ?>>
                                <label for="data_classification"><?php echo e(t('fair-analysis.lbl_data_classification')); ?></label>
                                <input type="text" id="data_classification" name="data_classification" class="form-control" maxlength="500" value="<?php echo e($analysis['data_classification'] ?? ''); ?>">
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_imported')); ?></small>
                            </div>
                        </div>

                        <p class="fair-count-note"><?php echo e(t('fair-analysis.counts_note')); ?></p>
                        <div class="form-row-3">
                            <div class="form-group">
                                <label for="pii_record_count"><?php echo e(t('fair-analysis.lbl_pii_records')); ?></label>
                                <input type="number" id="pii_record_count" name="pii_record_count" class="form-control" min="0"
                                       required value="<?php echo e((string)($analysis['pii_record_count'] ?? '')); ?>"
                                       placeholder="<?php echo e(t('fair-analysis.ph_pii_count')); ?>">
                                <small style="color: #666; font-size: 12px;"><?php echo e($recordRateHint($calculationDefaults['pii_breach_cost_per_record'])); ?></small>
                            </div>
                            <div class="form-group">
                                <label for="spii_record_count"><?php echo e(t('fair-analysis.lbl_spii_records')); ?></label>
                                <input type="number" id="spii_record_count" name="spii_record_count" class="form-control" min="0"
                                       required value="<?php echo e((string)($analysis['spii_record_count'] ?? '')); ?>"
                                       placeholder="<?php echo e(t('fair-analysis.ph_spii_count')); ?>">
                                <small style="color: #666; font-size: 12px;"><?php echo e($recordRateHint($calculationDefaults['spii_breach_cost_per_record'])); ?></small>
                            </div>
                            <div class="form-group">
                                <label for="sox_record_count"><?php echo e(t('fair-analysis.lbl_sox_records')); ?></label>
                                <input type="number" id="sox_record_count" name="sox_record_count" class="form-control" min="0"
                                       required value="<?php echo e((string)($analysis['sox_record_count'] ?? '')); ?>"
                                       placeholder="<?php echo e(t('fair-analysis.ph_sox_count')); ?>">
                                <small style="color: #666; font-size: 12px;">$<?php echo number_format($calculationDefaults['sox_breach_penalty'], 2); ?> flat fine</small>
                            </div>
                        </div>
                        <div class="fair-count-missing" id="countsMissing" role="alert" hidden>
                            <?php echo e(t('fair-analysis.counts_blank')); ?> <strong id="countsMissingNames"></strong>
                            <button type="button" id="countsZeroBtn" class="btn btn-secondary"><?php echo e(t('fair-analysis.counts_zero_btn')); ?></button>
                        </div>

                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="business_impact"><?php echo e(t('fair-analysis.lbl_business_impact')); ?></label>
                                <input type="number" id="business_impact" name="business_impact" class="form-control"
                                       min="0" step="0.01"
                                       value="<?php echo e($analysis['business_impact'] ?? ''); ?>"
                                       placeholder="e.g., 100000">
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_business_impact')); ?></small>
                            </div>
                            <div class="form-group">
                                <label for="vendor_cyber_insurance_coverage"><?php echo e(t('fair-analysis.lbl_cyber_insurance')); ?></label>
                                <input type="number" id="vendor_cyber_insurance_coverage" name="vendor_cyber_insurance_coverage"
                                       class="form-control" min="0" step="0.01"
                                       value="<?php echo e($analysis['vendor_cyber_insurance_coverage'] ?? ''); ?>"
                                       placeholder="e.g., 1000000">
                                <small style="color: #666; font-size: 12px;"><?php echo e(t('fair-analysis.hint_cyber_insurance')); ?></small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="vendor_performance"><?php echo e(t('fair-analysis.lbl_vendor_performance')); ?></label>
                            <textarea id="vendor_performance" name="vendor_performance" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_vendor_performance')); ?>"><?php echo e($analysis['vendor_performance'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Vendor's Third-Party Vendors Section -->
                    <div class="section-header">
                        <h3><?php echo e(t('fair-analysis.section_third_party')); ?></h3>
                    </div>
                    <div class="section-content">
                        <div class="form-group">
                            <label for="third_party_vendor_list"><?php echo e(t('fair-analysis.lbl_tp_vendor_list')); ?></label>
                            <textarea id="third_party_vendor_list" name="third_party_vendor_list" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_tp_vendor_list')); ?>"><?php echo e($analysis['third_party_vendor_list'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="third_party_risk_assessment"><?php echo e(t('fair-analysis.lbl_tp_risk_assessment')); ?></label>
                            <textarea id="third_party_risk_assessment" name="third_party_risk_assessment" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_tp_risk_assessment')); ?>"><?php echo e($analysis['third_party_risk_assessment'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="third_party_security_questionnaire"><?php echo e(t('fair-analysis.lbl_tp_security_q')); ?></label>
                            <textarea id="third_party_security_questionnaire" name="third_party_security_questionnaire" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_tp_security_q')); ?>"><?php echo e($analysis['third_party_security_questionnaire'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="third_party_compliance_questionnaire"><?php echo e(t('fair-analysis.lbl_tp_compliance_q')); ?></label>
                            <textarea id="third_party_compliance_questionnaire" name="third_party_compliance_questionnaire" class="form-control"
                                      placeholder="<?php echo e(t('fair-analysis.ph_tp_compliance_q')); ?>"><?php echo e($analysis['third_party_compliance_questionnaire'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- AI-Assisted FAIR Analysis Section (only shown when enabled) -->
                    <?php if ($fairAiAvailable): ?>
                    <div class="section-header" id="aiAnalysisSection">
                        <h3><?php echo e(t('fair-analysis.section_assisted')); ?></h3>
                    </div>
                    <div class="section-content">
                        <p style="color: #64748b; font-size: 13px; margin-bottom: 12px;"><?php echo e(t('fair-analysis.assisted_desc')); ?></p>
                        <button type="button" id="aiAnalysisBtn" class="btn btn-secondary" style="margin-bottom: 15px;">
                            <img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);"><?php echo e(t('fair-analysis.btn_run_assisted')); ?>
                        </button>
                        <div id="aiAnalysisLoading" style="display: none; padding: 20px; text-align: center; color: #64748b;">
                            <div style="display: inline-block; width: 24px; height: 24px; border: 3px solid #e2e8f0; border-top: 3px solid #1e3a5f; border-radius: 50%; animation: spin 1s linear infinite; margin-bottom: 8px;"></div>
                            <p style="margin: 0; font-size: 13px;"><?php echo e(t('fair-analysis.analyzing')); ?></p>
                            <style>@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>
                        </div>
                        <div id="aiResultsPanel" style="display: none;">
                            <div style="background: #fefce8; border: 1px solid #fde68a; border-radius: 8px; padding: 16px; margin-bottom: 15px;">
                                <h4 style="margin: 0 0 12px 0; font-size: 14px; color: #92400e;"><?php echo e(t('fair-analysis.results_title')); ?></h4>
                                <div style="overflow-x: auto;">
                                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                                        <thead>
                                            <tr style="border-bottom: 2px solid #fde68a;">
                                                <th style="text-align: left; padding: 6px 8px; color: #78716c;"><?php echo e(t('fair-analysis.th_metric')); ?></th>
                                                <th style="text-align: right; padding: 6px 8px; color: #78716c;"><?php echo e(t('fair-analysis.th_estimate')); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody id="aiResultsBody">
                                            <!-- Populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                                <p style="margin: 10px 0 0; font-size: 12px; color: #57534e;"><?php echo e(t('fair-analysis.review_figures_note')); ?></p>
                                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #fde68a; font-size: 13px; color: #57534e;">
                                    <strong><?php echo e(t('fair-analysis.review_explained')); ?></strong> <span id="aiReasoning"></span>
                                </div>
                                <div id="aiChecksRow" style="margin-top: 8px; font-size: 13px; color: #57534e;">
                                    <strong><?php echo e(t('fair-analysis.review_checks')); ?></strong>
                                    <ul id="aiChecks" style="margin: 4px 0 0; padding-left: 18px;"></ul>
                                </div>
                                <div style="margin-top: 15px; display: flex; gap: 10px;">
                                    <button type="button" id="aiNoteBtn" class="btn btn-primary" style="font-size: 13px;"><?php echo e(t('fair-analysis.btn_add_note')); ?></button>
                                    <button type="button" id="aiDismissBtn" class="btn btn-outline" style="font-size: 13px;"><?php echo e(t('fair-analysis.btn_dismiss')); ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Form Actions -->
                    <p class="form-help" id="draftNote"><?php echo e(t('fair-analysis.draft_note', FairAnalysisAccess::DRAFT_DAYS)); ?></p>
                    <div class="form-actions">
                        <a href="fair_results.php" class="btn btn-outline"><?php echo e(t('fair-analysis.btn_cancel')); ?></a>
                        <button type="submit" name="save_draft" formnovalidate class="btn btn-secondary"><?php echo e(t('fair-analysis.btn_save_draft')); ?></button>
                        <button type="submit" name="submit" class="btn btn-primary"><?php echo e(t('fair-analysis.btn_submit')); ?></button>
                    </div>
                </form>
            </main>
        </div>
