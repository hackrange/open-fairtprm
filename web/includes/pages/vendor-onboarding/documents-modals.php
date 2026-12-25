<?php // vendor-onboarding: document and contract pricing modals. ?>

                        <!-- Contract fields -->
                        <div id="docContractFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_contract_name')); ?> <span style="color: #dc2626;">*</span></label>
                                <input type="text" id="docContractName" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_contract_name')); ?>">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_contract_type')); ?> <span style="color: #dc2626;">*</span></label>
                                <select id="docContractType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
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
                                    <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_creation_date')); ?> <span style="color: #dc2626;">*</span></label>
                                    <input type="date" id="docContractCreation" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                </div>
                                <div style="flex: 1;">
                                    <label id="docContractExpirationLabel" style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_expiration_date')); ?> <span id="docContractExpirationReq" style="color: #dc2626;">*</span></label>
                                    <input type="date" id="docContractExpiration" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                </div>
                            </div>

                            <!-- Limits on a certificate of insurance -->
                            <div id="docCoiFields" style="display: none; border-top: 1px solid #e5e7eb; padding-top: 12px; margin-top: 4px;">
                                <div style="font-weight: 600; font-size: 13px; color: #333; margin-bottom: 4px;"><?php echo e(t('contracts.coi_limits_heading')); ?></div>
                                <p style="margin: 0 0 8px; font-size: 12px; color: #555;"><?php echo e(t('contracts.coi_limits_help')); ?></p>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <?php foreach (VendorCoiService::COVERAGES as $cov): ?>
                                    <div>
                                        <label for="docCoi_<?php echo $cov; ?>" style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('contracts.coi_cov_' . $cov)); ?></label>
                                        <input type="text" inputmode="decimal" id="docCoi_<?php echo $cov; ?>" data-coi-limit="<?php echo $cov; ?>" placeholder="$1,000,000" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;">
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Contract Pricing Fields (Order Form / PO only) -->
                            <div id="docPricingFields" style="display: none; border-top: 1px solid #e5e7eb; padding-top: 12px; margin-top: 4px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                    <div style="font-weight: 600; font-size: 13px; color: #333;"><?php echo t('vendor-onboarding.pricing_terms_heading'); ?></div>
                                    <?php if ($docAiEnabled): ?>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <button type="button" id="docPricingAiBtn" style="padding: 4px 10px; background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 4px; font-size: 11px; cursor: pointer; font-weight: 500; white-space: nowrap;"><?php echo e(t('vendor-onboarding.btn_extract_document')); ?></button>
                                        <span id="docPricingAiStatus" style="font-size: 11px; color: #6b7280; display: none;"></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_contract_id_plain')); ?></label>
                                        <input type="text" id="docPricing_contractId" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_contract_id')); ?>">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_sor_link')); ?></label>
                                        <input type="url" id="docPricing_systemOfRecordLink" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="https://...">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_renewal_type')); ?></label>
                                        <select id="docPricing_renewalType" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
                                            <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                            <option value="Auto-Renew"><?php echo e(t('vendor-onboarding.opt_auto_renew')); ?></option>
                                            <option value="Manual"><?php echo e(t('vendor-onboarding.opt_manual')); ?></option>
                                            <option value="Evergreen"><?php echo e(t('vendor-onboarding.opt_evergreen')); ?></option>
                                        </select>
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_billing_frequency')); ?></label>
                                        <select id="docPricing_billingFrequency" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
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
                                        <input type="text" id="docPricing_renewalNoticeWindow" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_90days')); ?>">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_termination_rights')); ?></label>
                                        <input type="text" id="docPricing_terminationRights" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_notice')); ?>">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_annual_fee')); ?></label>
                                        <input type="number" step="0.01" min="0" id="docPricing_annualFee" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_unit_price')); ?></label>
                                        <input type="number" step="0.01" min="0" id="docPricing_unitPrice" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_included_units')); ?> <span style="color: #9ca3af; font-weight: 400;"><?php echo e(t('vendor-onboarding.hint_included_units')); ?></span></label>
                                        <input type="number" step="1" min="0" id="docPricing_includedUnits" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_overage_price')); ?></label>
                                        <input type="number" step="0.01" min="0" id="docPricing_overagePrice" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_onetime_fees')); ?></label>
                                        <input type="number" step="0.01" min="0" id="docPricing_oneTimeFees" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_price_cap')); ?></label>
                                        <input type="number" step="0.01" min="0" max="100" id="docPricing_priceIncreaseCap" style="width: 100%; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px; box-sizing: border-box;" placeholder="0.00">
                                    </div>
                                </div>
                                <div style="margin-bottom: 6px;">
                                    <label style="display: block; margin-bottom: 4px; font-size: 12px; color: #555;"><?php echo e(t('vendor-onboarding.label_renewal_uplift')); ?></label>
                                    <select id="docPricing_renewalUplift" style="width: auto; padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 5px; font-size: 12px;">
                                        <option value=""><?php echo e(t('vendor-onboarding.opt_na')); ?></option>
                                        <option value="Y"><?php echo e(t('vendor-onboarding.yes')); ?></option>
                                        <option value="N"><?php echo e(t('vendor-onboarding.no')); ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Certification fields -->
                        <div id="docCertFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_cert_type')); ?> <span style="color: #dc2626;">*</span></label>
                                <select id="docCertType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                    <option value=""><?php echo e(t('vendor-onboarding.opt_select_generic')); ?></option>
                                    <?php foreach (require INCLUDES_PATH . '/partials/certification-types.php' as $certOption): ?>
                                    <option value="<?php echo e($certOption); ?>"><?php echo e($certOption); ?></option>
                                    <?php endforeach; ?>
                                    <option value="Other"><?php echo e(t('vendor-onboarding.vtype_other')); ?></option>
                                </select>
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_expiration_date')); ?> <span style="color: #dc2626;">*</span></label>
                                <input type="date" id="docCertExpiration" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label for="docCertFrom" style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_cert_from')); ?></label>
                                <input type="date" id="docCertFrom" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label for="docCertCovers" style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_cert_covers')); ?></label>
                                <select id="docCertCovers" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value=""><?php echo e(t('fair-analysis.not_answered')); ?></option>
                                    <option value="1"><?php echo e(t('fair-analysis.opt_yes')); ?></option>
                                    <option value="0"><?php echo e(t('fair-analysis.opt_no')); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Other fields -->
                        <div id="docOtherFields" style="display: none;">
                            <div style="margin-bottom: 12px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_description')); ?></label>
                                <textarea id="docDescription" rows="3" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; box-sizing: border-box;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_doc_description')); ?>"></textarea>
                            </div>
                        </div>

                        <!-- Upload progress -->
                        <div id="docUploadProgress" style="display: none; margin-bottom: 16px;">
                            <div style="background: #e5e7eb; border-radius: 4px; height: 8px; overflow: hidden;">
                                <div id="docProgressBar" style="background: var(--theme-button-color, #35a0a3); height: 100%; width: 0%; transition: width 0.3s;"></div>
                            </div>
                            <div id="docProgressText" style="font-size: 12px; color: #6b7280; margin-top: 4px; text-align: center;"><?php echo e(t('vendor-onboarding.uploading_text')); ?></div>
                        </div>

                        <div id="docUploadError" style="display: none; margin-bottom: 16px; padding: 10px 14px; background: #fef2f2; color: #dc2626; border-radius: 6px; font-size: 13px;"></div>
