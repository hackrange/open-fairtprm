<?php // vendor-onboarding: contract fields modal. ?>

                <?php if ($showVendorTabs && ($isAdmin || $isCyberTPRM || $isProcurement)): ?>
                <!-- Edit Document Metadata Modal -->
                <div id="docEditModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                    <div style="background: white; padding: 30px; border-radius: 8px; max-width: 550px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
                        <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_edit_doc_meta')); ?></h3>
                        <input type="hidden" id="editDocId" value="">

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_document_type')); ?></label>
                            <select id="editDocType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                <option value="contract"><?php echo e(t('vendor-onboarding.filter_contract')); ?></option>
                                <?php if (!$isProcurementOnly): ?>
                                <option value="certification"><?php echo e(t('vendor-onboarding.th_certification')); ?></option>
                                <option value="other"><?php echo e(t('vendor-onboarding.vtype_other')); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_status')); ?></label>
                            <select id="editDocActive" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                <option value="1"><?php echo e(t('vendor-onboarding.label_active')); ?></option>
                                <option value="0"><?php echo e(t('vendor-onboarding.label_inactive')); ?></option>
                            </select>
                        </div>

                        <!-- Contract fields -->
                        <div id="editContractFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_contract_name')); ?></label>
                                <input type="text" id="editContractName" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_contract_name')); ?>">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_contract_type')); ?></label>
                                <select id="editContractType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                    <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                    <option value="NDA"><?php echo e(t('vendor-onboarding.opt_nda')); ?></option>
                                    <option value="DPA"><?php echo e(t('vendor-onboarding.opt_dpa')); ?></option>
                                    <option value="Master Service Agreement"><?php echo e(t('vendor-onboarding.opt_msa')); ?></option>
                                    <option value="Privacy"><?php echo e(t('vendor-onboarding.opt_privacy')); ?></option>
                                    <option value="Order Form"><?php echo e(t('vendor-onboarding.opt_order_form')); ?></option>
                                    <option value="PO"><?php echo e(t('vendor-onboarding.opt_po')); ?></option>
                                    <option value="Professional Services Agreement"><?php echo e(t('contracts.type_psa')); ?></option>
                                    <option value="Statement of Work"><?php echo e(t('contracts.type_sow')); ?></option>
                                    <option value="Business Associate Agreement"><?php echo e(t('contracts.type_baa')); ?></option>
                                    <option value="Amendment"><?php echo e(t('contracts.type_amendment')); ?></option>
                                    <option value="Renewal"><?php echo e(t('contracts.type_renewal')); ?></option>
                                    <option value="License Agreement"><?php echo e(t('contracts.type_license')); ?></option>
                                    <option value="Certificate of Insurance"><?php echo e(t('contracts.coi_doc_type')); ?></option>
                                    <option value="Other"><?php echo e(t('contracts.type_other')); ?></option>
                                </select>
                            </div>
                            <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                                <div style="flex: 1;">
                                    <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_creation_date')); ?></label>
                                    <input type="date" id="editContractCreation" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                </div>
                                <div style="flex: 1;">
                                    <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_expiration_date')); ?></label>
                                    <input type="date" id="editContractExpiration" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                </div>
                            </div>

                            <!-- Edit Pricing Fields (Order Form / PO only) -->
                            <div id="editPricingFields" style="display: none; border-top: 1px solid #e5e7eb; padding-top: 12px; margin-top: 4px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                    <div style="font-weight: 600; font-size: 13px; color: #333;"><?php echo t('vendor-onboarding.pricing_terms_heading'); ?></div>
                                    <?php if ($docAiEnabled): ?>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <button type="button" id="editPricingAiBtn" style="padding: 4px 10px; background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 500; white-space: nowrap;"><?php echo e(t('vendor-onboarding.btn_extract_document')); ?></button>
                                        <span id="editPricingAiStatus" style="font-size: 11px; color: #6b7280; display: none;"></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_contract_id_plain')); ?></label>
                                        <input type="text" id="editPricing_contractId" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_contract_id')); ?>">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_sor_link')); ?></label>
                                        <input type="url" id="editPricing_systemOfRecordLink" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="https://...">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_renewal_type')); ?></label>
                                        <select id="editPricing_renewalType" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
                                            <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                            <option value="Auto-Renew"><?php echo e(t('vendor-onboarding.opt_auto_renew')); ?></option>
                                            <option value="Manual"><?php echo e(t('vendor-onboarding.opt_manual')); ?></option>
                                            <option value="Evergreen"><?php echo e(t('vendor-onboarding.opt_evergreen')); ?></option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_billing_frequency')); ?></label>
                                        <select id="editPricing_billingFrequency" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
                                            <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                            <option value="Monthly"><?php echo e(t('vendor-onboarding.opt_monthly')); ?></option>
                                            <option value="Quarterly"><?php echo e(t('vendor-onboarding.opt_quarterly')); ?></option>
                                            <option value="Annually"><?php echo e(t('vendor-onboarding.opt_annually')); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_renewal_notice')); ?></label>
                                        <input type="text" id="editPricing_renewalNoticeWindow" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_90days')); ?>">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_termination_rights')); ?></label>
                                        <input type="text" id="editPricing_terminationRights" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_notice')); ?>">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_annual_fee')); ?></label>
                                        <input type="number" step="0.01" min="0" id="editPricing_annualFee" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_unit_price')); ?></label>
                                        <input type="number" step="0.01" min="0" id="editPricing_unitPrice" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_included_units')); ?> <span style="color: #9ca3af; font-weight: 400;"><?php echo e(t('vendor-onboarding.hint_included_units')); ?></span></label>
                                        <input type="number" step="1" min="0" id="editPricing_includedUnits" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_overage_price')); ?></label>
                                        <input type="number" step="0.01" min="0" id="editPricing_overagePrice" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_onetime_fees')); ?></label>
                                        <input type="number" step="0.01" min="0" id="editPricing_oneTimeFees" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_price_cap')); ?></label>
                                        <input type="number" step="0.01" min="0" max="100" id="editPricing_priceIncreaseCap" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="margin-bottom: 6px;">
                                    <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_renewal_uplift')); ?></label>
                                    <select id="editPricing_renewalUplift" style="width: auto; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
                                        <option value=""><?php echo e(t('vendor-onboarding.opt_na')); ?></option>
                                        <option value="Y"><?php echo e(t('vendor-onboarding.yes')); ?></option>
                                        <option value="N"><?php echo e(t('vendor-onboarding.no')); ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Certification fields -->
                        <div id="editCertFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_cert_type')); ?></label>
                                <select id="editCertType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                    <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                    <option value="SOC 2 Type II">SOC 2 Type II</option>
                                    <option value="ISO/IEC 27001">ISO/IEC 27001</option>
                                    <option value="PCI DSS">PCI DSS</option>
                                    <option value="HITRUST CSF">HITRUST CSF</option>
                                    <option value="NIST SP 800-171">NIST SP 800-171</option>
                                    <option value="NIST SP 800-53">NIST SP 800-53</option>
                                    <option value="NIST CSF">NIST CSF</option>
                                    <option value="CMMC">CMMC</option>
                                    <option value="FedRAMP">FedRAMP</option>
                                    <option value="SOC 2 Type I">SOC 2 Type I</option>
                                    <option value="SOC 1 Type II">SOC 1 Type II</option>
                                    <option value="ISO/IEC 27701">ISO/IEC 27701</option>
                                    <option value="ISO/IEC 27017">ISO/IEC 27017</option>
                                    <option value="ISO/IEC 27018">ISO/IEC 27018</option>
                                    <option value="HIPAA Attestation">HIPAA Attestation</option>
                                    <option value="CSA STAR">CSA STAR</option>
                                    <option value="CAIQ">CAIQ</option>
                                    <option value="ISO 22301">ISO 22301</option>
                                    <option value="StateRAMP">StateRAMP</option>
                                    <option value="Cyber Essentials">Cyber Essentials</option>
                                    <option value="TISAX">TISAX</option>
                                    <option value="Privacy Certification">Privacy Certification</option>
                                    <option value="Other"><?php echo e(t('vendor-onboarding.vtype_other')); ?></option>
                                </select>
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_expiration_date')); ?></label>
                                <input type="date" id="editCertExpiration" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>
                        </div>

                        <!-- Other fields -->
                        <div id="editOtherFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_description')); ?></label>
                                <textarea id="editDocDescription" rows="3" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_optional_desc')); ?>"></textarea>
                            </div>
                        </div>

                        <div id="editDocError" style="display: none; margin-bottom: 16px; padding: 10px 14px; background: #fef2f2; color: #dc2626; border-radius: 6px; font-size: 13px;"></div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" id="editDocCancelBtn" style="padding: 10px 20px; border: 1px solid #d1d5db; background: white; color: #666; border-radius: 6px; cursor: pointer; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                            <button type="button" id="editDocSaveBtn" style="padding: 10px 20px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_save_changes')); ?></button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
