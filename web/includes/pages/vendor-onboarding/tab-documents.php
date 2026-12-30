<?php // vendor-onboarding: Documents and Subprocessors tabs. ?>

                <!-- Tab: Documents -->
                <div id="vendorTabContent_documents" style="<?php echo $activeTab !== 'documents' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.tab_documents')); ?></h3>
                            <?php if ($canManageDocs): ?>
                            <label for="docFileInput" style="padding: 8px 16px; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer;">
                                <?php echo e(t('vendor-onboarding.btn_upload_document')); ?>
                            </label>
                            <?php endif; ?>
                            <input type="file" id="docFileInput" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.csv,.xls,.xlsx,.html,.htm" style="display: none;">
                        </div>

                        <?php require __DIR__ . '/registries-card.php'; require __DIR__ . '/certificates-card.php'; require __DIR__ . '/obligations-card.php'; ?>
                        <?php if (!empty($vendorRestricted)): ?>
                        <div id="restrictedContracts" style="margin-bottom: 20px;">
                            <h4 style="margin: 0 0 4px; font-size: 14px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.rc_heading')); ?></h4>
                            <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px;"><?php echo e(t('vendor-onboarding.rc_help')); ?></p>
                            <?php foreach ($vendorRestricted as $rc):
                                $rcDate = fn($d) => $d ? date('M j, Y', strtotime((string)$d)) : t('vendor-onboarding.rc_no_date');
                                $rcType = t('contracts.type_' . $rc['contract_type']); ?>
                            <div class="rc-row" data-contract="<?php echo (int)$rc['id']; ?>" data-state="<?php echo e($rc['state']); ?>" style="border: 1px solid #e5e7eb; border-left: 4px solid #9ca3af; border-radius: 6px; padding: 12px 16px; margin-bottom: 8px;">
                                <div style="font-size: 14px; font-weight: 600; color: #333;"><?php echo e(t('contracts.restricted_title')); ?>
                                    <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; background: #fef2f2; color: #dc2626;"><?php echo e(t('contracts.acc_restricted_pill')); ?></span></div>
                                <div class="rc-dates" style="font-size: 12px; color: #6b7280; margin: 4px 0;"><?php echo e($rcType); ?> &middot; <?php echo e(t('vendor-onboarding.rc_dates', $rcDate($rc['effective_date']), $rcDate($rc['expiration_date']))); ?></div>
                                <?php if ($rc['state'] === 'open'): ?>
                                <a class="rc-open" href="legal-contract.php?id=<?php echo (int)$rc['id']; ?>" style="font-size: 13px;"><?php echo e(t('vendor-onboarding.rc_open')); ?></a>
                                <?php elseif ($rc['state'] === 'asked'): ?>
                                <div class="rc-asked" style="font-size: 12px; color: #6b7280;"><?php echo e(t('vendor-onboarding.rc_asked', ContractService::localTime((string)$rc['asked_at']))); ?></div>
                                <?php else: ?>
                                <details class="rc-ask">
                                    <summary style="font-size: 13px; cursor: pointer;"><?php echo e(t('vendor-onboarding.rc_ask')); ?></summary>
                                    <form method="post" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=documents" style="margin-top: 8px;" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="ask_contract_access" value="1">
                                        <input type="hidden" name="contract_id" value="<?php echo (int)$rc['id']; ?>">
                                        <label for="rc_reason_<?php echo (int)$rc['id']; ?>" style="display: block; font-size: 12px; color: #6b7280; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.rc_reason')); ?></label>
                                        <textarea id="rc_reason_<?php echo (int)$rc['id']; ?>" name="reason" required minlength="<?php echo (int)ContractPolicy::REASON_MIN; ?>" maxlength="1000" rows="2" style="width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 8px; font-size: 13px;"></textarea>
                                        <button type="submit" class="rc-send" style="margin-top: 8px; padding: 8px 16px; background: var(--theme-button-color, #35a0a3); color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer;"><?php echo e(t('vendor-onboarding.rc_send')); ?></button>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (empty($vendorDocuments)): ?>
                        <div style="padding: 40px 0; text-align: center;">
                            <div style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;">&#128196;</div>
                            <p style="color: #999; font-size: 14px; margin: 0;"><?php echo e(t('vendor-onboarding.no_documents')); ?></p>
                        </div>
                        <?php else: ?>
                        <?php
                            $docCounts = ['all' => count($vendorDocuments), 'contract' => 0, 'certification' => 0, 'other' => 0, 'active' => 0, 'inactive' => 0, 'expired' => 0];
                            foreach ($vendorDocuments as $d) {
                                $docCounts[$d['document_type']]++;
                                if (!empty($d['is_active'])) { $docCounts['active']++; } else { $docCounts['inactive']++; }
                                $cExp = $d['document_type'] === 'contract' && !empty($d['contract_expiration_date']) && strtotime($d['contract_expiration_date']) < time();
                                $certExp = $d['document_type'] === 'certification' && !empty($d['certification_expiration_date']) && strtotime($d['certification_expiration_date']) < time();
                                if ($cExp || $certExp) { $docCounts['expired']++; }
                            }
                        ?>
                        <div id="docFilterBar" style="display: flex; gap: 6px; margin-bottom: 16px; flex-wrap: wrap;">
                            <button type="button" class="doc-filter-btn doc-filter-active" data-filter="all" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: #374151; color: white;"><?php echo e(t('vendor-onboarding.filter_all')); ?> (<?php echo $docCounts['all']; ?>)</button>
                            <button type="button" class="doc-filter-btn" data-filter="contract" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.filter_contract')); ?> (<?php echo $docCounts['contract']; ?>)</button>
                            <?php if (!$isProcurementOnly): ?>
                            <button type="button" class="doc-filter-btn" data-filter="certification" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.th_certification')); ?> (<?php echo $docCounts['certification']; ?>)</button>
                            <button type="button" class="doc-filter-btn" data-filter="other" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.vtype_other')); ?> (<?php echo $docCounts['other']; ?>)</button>
                            <?php endif; ?>
                            <span style="border-left: 1px solid #e5e7eb; margin: 0 4px;"></span>
                            <button type="button" class="doc-filter-btn" data-filter="active" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.label_active')); ?> (<?php echo $docCounts['active']; ?>)</button>
                            <button type="button" class="doc-filter-btn" data-filter="inactive" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.label_inactive')); ?> (<?php echo $docCounts['inactive']; ?>)</button>
                            <?php if ($docCounts['expired'] > 0): ?>
                            <button type="button" class="doc-filter-btn" data-filter="expired" style="padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 16px; font-size: 12px; cursor: pointer; font-weight: 500; background: white; color: #374151;"><?php echo e(t('vendor-onboarding.cert_expired')); ?> (<?php echo $docCounts['expired']; ?>)</button>
                            <?php endif; ?>
                        </div>
                        <div id="docNoResults" style="display: none; padding: 30px 0; text-align: center; color: #999; font-size: 14px;"><?php echo e(t('vendor-onboarding.no_documents_match')); ?></div>
                        <div id="docCardList" style="display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($vendorDocuments as $doc):
                                $borderColor = '#9ca3af';
                                $typeBadgeBg = '#f3f4f6'; $typeBadgeColor = '#374151';
                                if ($doc['document_type'] === 'contract') {
                                    $borderColor = '#3b82f6'; $typeBadgeBg = '#dbeafe'; $typeBadgeColor = '#1e40af';
                                } elseif ($doc['document_type'] === 'certification') {
                                    $borderColor = '#22c55e'; $typeBadgeBg = '#dcfce7'; $typeBadgeColor = '#166534';
                                }

                                $docTitle = $doc['original_filename'];
                                if ($doc['document_type'] === 'contract' && !empty($doc['contract_name'])) {
                                    $docTitle = $doc['contract_name'];
                                } elseif ($doc['document_type'] === 'certification' && !empty($doc['certification_type'])) {
                                    $docTitle = $doc['certification_type'];
                                }

                                $fileSize = $doc['file_size'];
                                if ($fileSize >= 1048576) {
                                    $fileSizeStr = round($fileSize / 1048576, 1) . ' MB';
                                } elseif ($fileSize >= 1024) {
                                    $fileSizeStr = round($fileSize / 1024, 1) . ' KB';
                                } else {
                                    $fileSizeStr = $fileSize . ' B';
                                }
                            ?>
                            <?php
                                $isExpired = false;
                                if ($doc['document_type'] === 'contract' && !empty($doc['contract_expiration_date']) && strtotime($doc['contract_expiration_date']) < time()) $isExpired = true;
                                if ($doc['document_type'] === 'certification' && !empty($doc['certification_expiration_date']) && strtotime($doc['certification_expiration_date']) < time()) $isExpired = true;
                            ?>
                            <div class="doc-card" data-doc-type="<?php echo e($doc['document_type']); ?>" data-doc-status="<?php echo !empty($doc['is_active']) ? 'active' : 'inactive'; ?>" data-doc-expired="<?php echo $isExpired ? '1' : '0'; ?>" style="border: 1px solid #e5e7eb; border-left: 4px solid <?php echo $borderColor; ?>; border-radius: 8px; padding: 14px 18px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                            <span style="font-weight: 600; font-size: 14px; color: #333;"><?php echo e($docTitle); ?></span>
                                            <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; background: <?php echo $typeBadgeBg; ?>; color: <?php echo $typeBadgeColor; ?>;">
                                                <?php echo ucfirst($doc['document_type']); ?>
                                            </span>
                                            <?php if (!empty($doc['is_active'])): ?>
                                            <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; background: #dcfce7; color: #166534;"><?php echo e(t('vendor-onboarding.label_active')); ?></span>
                                            <?php else: ?>
                                            <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; background: #fef2f2; color: #dc2626;"><?php echo e(t('vendor-onboarding.label_inactive')); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">
                                            <?php echo e($doc['original_filename']); ?> &middot; <?php echo $fileSizeStr; ?>
                                        </div>
                                        <?php if ($doc['document_type'] === 'contract'): ?>
                                        <div style="font-size: 12px; color: #6b7280;">
                                            <?php echo e($doc['contract_type']); ?>
                                            <?php if (!empty($doc['contract_creation_date'])): ?>
                                                &middot; <?php echo date('M j, Y', strtotime($doc['contract_creation_date'])); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($doc['contract_expiration_date'])): ?>
                                                &ndash; <?php echo date('M j, Y', strtotime($doc['contract_expiration_date'])); ?>
                                                <?php if (strtotime($doc['contract_expiration_date']) < time()): ?>
                                                    <span style="color: #dc2626; font-weight: 500; margin-left: 4px;"><?php echo e(t('vendor-onboarding.cert_expired')); ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php
                                        // Contract Pricing Summary
                                        if (!empty($doc['contract_pricing'])):
                                            $pricing = json_decode($doc['contract_pricing'], true);
                                            if (is_array($pricing)):
                                                $annualFee = floatval($pricing['annualFee'] ?? 0);
                                                $unitPrice = floatval($pricing['unitPrice'] ?? 0);
                                                $includedUnits = intval($pricing['includedUnits'] ?? 0);
                                                $oneTimeFees = floatval($pricing['oneTimeFees'] ?? 0);
                                                $priceIncreaseCap = floatval($pricing['priceIncreaseCap'] ?? 0);
                                                $renewalUplift = ($pricing['renewalUplift'] ?? '') === 'Y';
                                                $unitTotal = $unitPrice * $includedUnits;

                                                // Annual recurring cost: annualFee is the total annual spend.
                                                // Unit pricing is the per-unit breakdown (informational).
                                                // Only fall back to unit math if no annualFee is set.
                                                if ($annualFee > 0) {
                                                    $recurringAnnual = $annualFee;
                                                } elseif ($unitTotal > 0) {
                                                    $recurringAnnual = $unitTotal;
                                                } else {
                                                    $recurringAnnual = 0;
                                                }

                                                // Contract term in years from creation/expiration dates
                                                $termYears = 1;
                                                if (!empty($doc['contract_creation_date']) && !empty($doc['contract_expiration_date'])) {
                                                    $dtStart = new DateTime($doc['contract_creation_date']);
                                                    $dtEnd = new DateTime($doc['contract_expiration_date']);
                                                    $diffDays = max(1, $dtStart->diff($dtEnd)->days);
                                                    $termYears = round($diffDays / 365.25, 1);
                                                    if ($termYears < 0.5) $termYears = 1;
                                                }

                                                $currentTermCost = ($recurringAnnual * $termYears) + $oneTimeFees;
                                                $forecastPerYear = $priceIncreaseCap > 0 ? $recurringAnnual * (1 + $priceIncreaseCap / 100) : $recurringAnnual;
                                                $forecastTerm = $forecastPerYear * $termYears;
                                                $hasCostData = ($annualFee > 0 || $unitTotal > 0 || $oneTimeFees > 0);
                                        ?>
                                        <?php if ($hasCostData): ?>
                                        <div style="margin-top: 8px; padding: 8px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 12px;">
                                            <?php if (!empty($pricing['contractId'])): ?>
                                            <div style="color: #64748b; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.label_contract_id')); ?> <span style="color: #334155; font-weight: 500;"><?php echo e($pricing['contractId']); ?></span>
                                                <?php
                                                    // A link only for an http(s) address: e() stops attribute breakout, not the scheme.
                                                    // Any other stored value is shown as text.
                                                    $sorLink = is_string($pricing['systemOfRecordLink'] ?? null) ? $pricing['systemOfRecordLink'] : '';
                                                    $sorScheme = $sorLink !== '' ? strtolower((string)parse_url($sorLink, PHP_URL_SCHEME)) : '';
                                                ?>
                                                <?php if (in_array($sorScheme, ['http', 'https'], true)): ?>
                                                    &middot; <a href="<?php echo e($sorLink); ?>" target="_blank" rel="noopener" style="color: #2563eb; text-decoration: none;"><?php echo e(t('vendor-onboarding.link_system_of_record')); ?></a>
                                                <?php elseif ($sorLink !== ''): ?>
                                                    &middot; <span class="sor-link-text"><?php echo e($sorLink); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                            <div style="color: #64748b; margin-bottom: 4px;">
                                                <?php if (!empty($pricing['billingFrequency'])): ?>
                                                    <?php echo e($pricing['billingFrequency']); ?> <?php echo e(t('vendor-onboarding.billing_suffix')); ?>
                                                <?php endif; ?>
                                                <?php if ($annualFee > 0): ?>
                                                    &middot; <?php echo e(t('vendor-onboarding.label_annual')); ?> $<?php echo number_format($annualFee, 2); ?>
                                                <?php endif; ?>
                                                <?php if ($oneTimeFees > 0): ?>
                                                    &middot; <?php echo e(t('vendor-onboarding.label_onetime')); ?> $<?php echo number_format($oneTimeFees, 2); ?>
                                                <?php endif; ?>
                                                <?php if ($termYears > 1): ?>
                                                    &middot; <?php echo rtrim(rtrim(number_format($termYears, 1), '0'), '.'); ?><?php echo e(t('vendor-onboarding.year_term_suffix')); ?>
                                                <?php endif; ?>
                                            </div>
                                            <?php
                                                $overagePrice = floatval($pricing['overagePrice'] ?? 0);
                                            if ($unitPrice > 0 || $includedUnits > 0 || $overagePrice > 0): ?>
                                            <div style="color: #475569; margin-bottom: 4px;">
                                                <?php if ($unitPrice > 0): ?>
                                                    <?php echo e(t('vendor-onboarding.label_price_unit')); ?> <span style="font-weight: 600;">$<?php echo number_format($unitPrice, 2); ?></span>
                                                <?php endif; ?>
                                                <?php if ($includedUnits > 0): ?>
                                                    <?php echo $unitPrice > 0 ? '&middot;' : ''; ?> <?php echo e(t('vendor-onboarding.label_units')); ?> <span style="font-weight: 600;"><?php echo number_format($includedUnits); ?></span>
                                                <?php endif; ?>
                                                <?php if ($unitPrice > 0 && $includedUnits > 0): ?>
                                                    &middot; <?php echo e(t('vendor-onboarding.label_unit_total')); ?> <span style="font-weight: 600;">$<?php echo number_format($unitTotal, 2); ?></span>
                                                <?php endif; ?>
                                                <?php if ($overagePrice > 0): ?>
                                                    &middot; <?php echo e(t('vendor-onboarding.label_overage')); ?> <span style="font-weight: 600;">$<?php echo number_format($overagePrice, 2); ?><?php echo e(t('vendor-onboarding.per_unit_suffix')); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                            <div style="font-weight: 600; color: #1e293b;">
                                                <?php echo e(t('vendor-onboarding.label_current_term')); ?> $<?php echo number_format($currentTermCost, 2); ?>
                                                <span style="font-weight: 400; font-size: 11px; color: #64748b;">($<?php echo number_format($recurringAnnual, 2); ?><?php echo e(t('vendor-onboarding.per_yr_suffix')); ?>)</span>
                                            </div>
                                            <?php if ($priceIncreaseCap > 0): ?>
                                            <div style="font-weight: 600; color: <?php echo ($forecastPerYear > $recurringAnnual) ? '#d97706' : '#16a34a'; ?>; margin-top: 2px;">
                                                <?php echo e(t('vendor-onboarding.label_forecast_renewal')); ?> $<?php echo number_format($forecastTerm, 2); ?>
                                                <span style="font-weight: 400; font-size: 11px;">($<?php echo number_format($forecastPerYear, 2); ?><?php echo e(t('vendor-onboarding.per_yr_with')); ?> <?php echo rtrim(rtrim(number_format($priceIncreaseCap, 2), '0'), '.'); ?>% <?php echo e(t('vendor-onboarding.cap_suffix')); ?>)</span>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($pricing['renewalType'])): ?>
                                            <div style="color: #64748b; margin-top: 4px; font-size: 11px;">
                                                <?php echo e($pricing['renewalType']); ?>
                                                <?php if (!empty($pricing['renewalNoticeWindow'])): ?>
                                                    &middot; <?php echo e(t('vendor-onboarding.label_notice')); ?> <?php echo e($pricing['renewalNoticeWindow']); ?>
                                                <?php endif; ?>
                                                <?php if ($renewalUplift): ?>
                                                    &middot; <span style="color: #d97706;"><?php echo e(t('vendor-onboarding.uplift_clause')); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        <?php
                                            endif;
                                        endif;
                                        ?>
                                        <?php elseif ($doc['document_type'] === 'certification'): ?>
                                        <div style="font-size: 12px; color: #6b7280;">
                                            <?php echo e($doc['certification_type']); ?>
                                            <?php if (!empty($doc['certification_expiration_date'])): ?>
                                                &middot; <?php echo e(t('vendor-onboarding.expires_prefix')); ?> <?php echo date('M j, Y', strtotime($doc['certification_expiration_date'])); ?>
                                                <?php if (strtotime($doc['certification_expiration_date']) < time()): ?>
                                                    <span style="color: #dc2626; font-weight: 500; margin-left: 4px;"><?php echo e(t('vendor-onboarding.cert_expired')); ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php elseif ($doc['document_type'] === 'other' && !empty($doc['description'])): ?>
                                        <div style="font-size: 12px; color: #6b7280;"><?php echo e($doc['description']); ?></div>
                                        <?php endif; ?>
                                        <div style="font-size: 11px; color: #9ca3af; margin-top: 6px;">
                                            <?php echo e(t('vendor-onboarding.uploaded_by_prefix')); ?> <?php echo e($doc['uploaded_by_name'] ?? t('vendor-onboarding.unknown')); ?> <?php echo e(t('vendor-onboarding.on_connector')); ?> <?php echo date('M j, Y g:i A', strtotime($doc['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 8px; align-items: center; flex-shrink: 0;">
                                        <?php if (in_array($doc['mime_type'], ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'])): ?>
                                        <a href="api/vendor-document-download.php?uuid=<?php echo urlencode($doc['file_uuid']); ?>&view=1" target="_blank"
                                           style="padding: 6px 12px; background: #eff6ff; color: #1d4ed8; border-radius: 4px; font-size: 12px; text-decoration: none; font-weight: 500;">
                                            <?php echo e(t('vendor-onboarding.btn_view')); ?>
                                        </a>
                                        <?php endif; ?>
                                        <a href="api/vendor-document-download.php?uuid=<?php echo urlencode($doc['file_uuid']); ?>"
                                           style="padding: 6px 12px; background: #f3f4f6; color: #374151; border-radius: 4px; font-size: 12px; text-decoration: none; font-weight: 500;">
                                            <?php echo e(t('vendor-onboarding.btn_download')); ?>
                                        </a>
                                        <?php if ($canManageDocs): ?>
                                        <button type="button" data-action="toggleDocumentStatus" data-arg="<?php echo $doc['id']; ?>"
                                                style="padding: 6px 12px; background: <?php echo !empty($doc['is_active']) ? '#fefce8' : '#f0fdf4'; ?>; color: <?php echo !empty($doc['is_active']) ? '#a16207' : '#16a34a'; ?>; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500;">
                                            <?php echo !empty($doc['is_active']) ? t('vendor-onboarding.btn_deactivate') : t('vendor-onboarding.btn_activate'); ?>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($isAdmin || $isCyberTPRM || ($isProcurement && $doc['document_type'] === 'contract')): ?>
                                        <button type="button" data-action="editDocumentMeta" data-arg="<?php echo $doc['id']; ?>"
                                                data-doc-type="<?php echo e($doc['document_type']); ?>"
                                                data-contract-name="<?php echo e($doc['contract_name'] ?? ''); ?>"
                                                data-contract-type="<?php echo e($doc['contract_type'] ?? ''); ?>"
                                                data-contract-creation="<?php echo e($doc['contract_creation_date'] ?? ''); ?>"
                                                data-contract-expiration="<?php echo e($doc['contract_expiration_date'] ?? ''); ?>"
                                                data-cert-type="<?php echo e($doc['certification_type'] ?? ''); ?>"
                                                data-cert-expiration="<?php echo e($doc['certification_expiration_date'] ?? ''); ?>"
                                                data-cert-from="<?php echo e($doc['certification_valid_from'] ?? ''); ?>" data-cert-covers="<?php echo e((string)($doc['certification_covers_service'] ?? '')); ?>"
                                                data-description="<?php echo e($doc['description'] ?? ''); ?>"
                                                data-contract-pricing="<?php echo e($doc['contract_pricing'] ?? ''); ?>"
                                                data-is-active="<?php echo $doc['is_active'] ? '1' : '0'; ?>"
                                                style="padding: 6px 12px; background: #eff6ff; color: #1d4ed8; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500;">
                                            <?php echo e(t('vendor-onboarding.btn_edit')); ?>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($isAdmin || $isCyberTPRM || ($isProcurement && $doc['document_type'] === 'contract')): ?>
                                        <button type="button" data-action="deleteDocument" data-arg="<?php echo $doc['id']; ?>,<?php echo e($doc['original_filename']); ?>"
                                                style="padding: 6px 12px; background: #fef2f2; color: #dc2626; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500;">
                                            <?php echo e(t('vendor-onboarding.btn_delete')); ?>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tab: Subprocessors (4th Party Supply Chain) -->
                <div id="vendorTabContent_subprocessors" style="<?php echo ($showVendorTabs && $activeTab !== 'subprocessors') ? 'display: none;' : ''; ?>">
                <div class="card" style="padding: 25px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <div>
                            <h3 style="margin: 0 0 4px 0; font-size: 16px; color: #1f2937;"><?php echo e(t('vendor-onboarding.section_subprocessors')); ?></h3>
                            <p style="margin: 0; font-size: 13px; color: #6b7280;"><?php echo e(t('vendor-onboarding.subprocessors_intro')); ?></p>
                        </div>
                        <?php if ($isAdmin || $isCyberTPRM || $isProcurement): require __DIR__ . '/subprocessor-import.php'; ?>
                        <button type="button" id="addSubprocessorBtn"
                                style="padding: 8px 16px; background: #7c3aed; color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap;">
                            <?php echo e(t('vendor-onboarding.btn_add_subprocessor')); ?>
                        </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($isAdmin || $isCyberTPRM) require __DIR__ . '/dns-services.php'; if (empty($vendorSubprocessors)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #9ca3af;">
                        <p style="font-size: 15px; font-weight: 600; margin: 0 0 6px 0;"><?php echo e(t('vendor-onboarding.no_subprocessors_heading')); ?></p>
                        <p style="font-size: 13px; margin: 0;"><?php echo e(t('vendor-onboarding.no_subprocessors_intro')); ?></p>
                    </div>
                    <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($vendorSubprocessors as $sp): ?>
                        <div style="border: 1px solid #e5e7eb; border-left: 4px solid #7c3aed; border-radius: 8px; padding: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 200px;">
                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                                        <span style="font-weight: 700; font-size: 15px; color: #1f2937;"><?php echo e($sp['subprocessor_name']); ?></span>
                                        <?php if ((int)$sp['vendor_count'] > 1): ?>
                                        <span style="background: #fef3c7; color: #92400e; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 600;"><?php echo e(t('vendor-onboarding.shared_by_prefix')); ?> <?php echo (int)$sp['vendor_count']; ?> <?php echo e(t('vendor-onboarding.vendors_suffix')); ?></span>
                                        <?php endif; ?>
                                        <?php if ($sp['linked_vendor_id']): ?>
                                        <a href="vendor-onboarding.php?id=<?php echo (int)$sp['linked_vendor_id']; ?>" style="background: #dbeafe; color: #1d4ed8; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 600; text-decoration: none;"><?php echo e(t('vendor-onboarding.badge_direct_vendor')); ?></a>
                                        <?php endif; ?>
                                        <?php if (!empty($sp['shadow_status'])): ?>
                                        <a href="shadow-saas.php?status=<?php echo e(urlencode($sp['shadow_status'])); ?>&amp;search=<?php echo e(urlencode($sp['shadow_search'])); ?>" title="<?php echo e(t('vendor-onboarding.badge_shadow_saas_title')); ?>" style="background: #f5f3ff; color: #6d28d9; border: 1px solid #c4b5fd; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 600; text-decoration: none;"><?php echo e(t('vendor-onboarding.badge_shadow_saas', $sp['shadow_label'])); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($sp['subprocessor_domain']): ?>
                                    <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.label_domain')); ?> <?php echo e($sp['subprocessor_domain']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($sp['country']): ?>
                                    <div style="font-size: 13px; color: #6b7280; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.label_country')); ?> <?php echo e($sp['country']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($sp['service_description']): ?>
                                    <div style="font-size: 13px; color: #374151; margin-top: 6px;"><strong><?php echo e(t('vendor-onboarding.service_prefix')); ?></strong> <?php echo e($sp['service_description']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($sp['data_shared']): ?>
                                    <div style="font-size: 13px; color: #374151; margin-top: 4px;"><strong><?php echo e(t('vendor-onboarding.label_data_shared')); ?></strong> <?php echo e($sp['data_shared']); ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 11px; color: #9ca3af; margin-top: 6px;">
                                        <?php echo e(t('vendor-onboarding.added_prefix')); ?> <?php echo date('M j, Y', strtotime($sp['created_at'])); ?>
                                        <?php if ($sp['added_by_name']): ?> <?php echo e(t('vendor-onboarding.by_connector')); ?> <?php echo e($sp['added_by_name']); ?><?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($isAdmin || $isCyberTPRM || $isProcurement): ?>
                                <div style="display: flex; gap: 6px; flex-shrink: 0;">
                                    <button type="button" data-action="editSubprocessor" data-arg="<?php echo (int)$sp['mapping_id']; ?>"
                                            data-sp-name="<?php echo e($sp['subprocessor_name']); ?>"
                                            data-sp-domain="<?php echo e($sp['subprocessor_domain'] ?? ''); ?>"
                                            data-sp-country="<?php echo e($sp['country'] ?? ''); ?>"
                                            data-sp-linked="<?php echo (int)($sp['linked_vendor_id'] ?? 0); ?>"
                                            data-sp-linked-name="<?php echo e($sp['linked_vendor_name'] ?? ''); ?>"
                                            data-sp-service="<?php echo e($sp['service_description'] ?? ''); ?>"
                                            data-sp-data="<?php echo e($sp['data_shared'] ?? ''); ?>"
                                            style="padding: 6px 12px; background: #eff6ff; color: #1d4ed8; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500;">
                                        <?php echo e(t('vendor-onboarding.btn_edit')); ?>
                                    </button>
                                    <button type="button" data-action="removeSubprocessor" data-arg="<?php echo (int)$sp['mapping_id']; ?>,<?php echo e($sp['subprocessor_name']); ?>"
                                            style="padding: 6px 12px; background: #fef2f2; color: #dc2626; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500;">
                                        <?php echo e(t('vendor-onboarding.btn_remove')); ?>
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                </div>

                <!-- Add Subprocessor Modal -->
                <div id="addSubprocessorModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
                    <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                        <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                            <h3 style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('vendor-onboarding.modal_add_subprocessor')); ?></h3>
                            <button type="button" class="spModalClose" style="background: none; border: none; font-size: 24px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                        </div>
                        <div style="padding: 24px;">
                            <div id="addSpError" style="display: none; background: #fef2f2; border: 1px solid #fca5a5; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; color: #991b1b;"></div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_subprocessor_name')); ?> *</label>
                                <div style="position: relative;">
                                    <input type="text" id="addSpName" maxlength="255" placeholder="<?php echo e(t('vendor-onboarding.placeholder_sp_name')); ?>" autocomplete="off"
                                           style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                                    <div id="addSpNameDropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #d1d5db; border-top: none; border-radius: 0 0 8px 8px; max-height: 200px; overflow-y: auto; z-index: 10; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></div>
                                </div>
                                <input type="hidden" id="addSpId" value="">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_domain_plain')); ?></label>
                                <input type="text" id="addSpDomain" maxlength="255" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_domain')); ?>"
                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_country_plain')); ?></label>
                                <input type="text" id="addSpCountry" maxlength="100" placeholder="<?php echo e(t('vendor-onboarding.placeholder_eg_country')); ?>"
                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_linked_vendor_long')); ?></label>
                                <div style="position: relative;">
                                    <input type="text" id="addSpLinkedVendorSearch" placeholder="<?php echo e(t('vendor-onboarding.search_vendors_placeholder')); ?>" autocomplete="off"
                                           style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                                    <div id="addSpLinkedVendorDropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #d1d5db; border-top: none; border-radius: 0 0 8px 8px; max-height: 200px; overflow-y: auto; z-index: 10; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></div>
                                </div>
                                <input type="hidden" id="addSpLinkedVendorId" value="">
                                <div id="addSpLinkedVendorSelected" style="display: none; margin-top: 6px; padding: 6px 10px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; font-size: 12px; color: #166534;">
                                    <span id="addSpLinkedVendorLabel"></span>
                                    <button type="button" id="addSpLinkedVendorClear" style="float: right; background: none; border: none; color: #991b1b; cursor: pointer; font-size: 11px; padding: 0;"><?php echo e(t('vendor-onboarding.btn_clear')); ?></button>
                                </div>
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_service_description')); ?></label>
                                <textarea id="addSpService" rows="2" placeholder="<?php echo e(t('vendor-onboarding.placeholder_sp_service')); ?>"
                                          style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_data_shared_plain')); ?></label>
                                <textarea id="addSpData" rows="2" placeholder="<?php echo e(t('vendor-onboarding.placeholder_sp_data')); ?>"
                                          style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                                <button type="button" class="spModalClose" style="padding: 10px 20px; background: #f3f4f6; color: #374151; border: none; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                <button type="button" id="addSpSubmit" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><?php echo e(t('vendor-onboarding.modal_add_subprocessor')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Subprocessor Modal -->
                <div id="editSubprocessorModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
                    <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                        <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                            <h3 style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('vendor-onboarding.modal_edit_subprocessor')); ?></h3>
                            <button type="button" class="spModalClose" style="background: none; border: none; font-size: 24px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                        </div>
                        <div style="padding: 24px;">
                            <div id="editSpError" style="display: none; background: #fef2f2; border: 1px solid #fca5a5; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; color: #991b1b;"></div>
                            <input type="hidden" id="editSpMappingId" value="">

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_subprocessor_name')); ?> *</label>
                                <input type="text" id="editSpName" maxlength="255"
                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                                <p style="margin: 4px 0 0; font-size: 11px; color: #9ca3af;"><?php echo e(t('vendor-onboarding.sp_name_hint')); ?></p>
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_domain_plain')); ?></label>
                                <input type="text" id="editSpDomain" maxlength="255"
                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_country_plain')); ?></label>
                                <input type="text" id="editSpCountry" maxlength="100"
                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_linked_vendor')); ?></label>
                                <div style="position: relative;">
                                    <input type="text" id="editSpLinkedVendorSearch" placeholder="<?php echo e(t('vendor-onboarding.search_vendors_placeholder')); ?>" autocomplete="off"
                                           style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                                    <div id="editSpLinkedVendorDropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #d1d5db; border-top: none; border-radius: 0 0 8px 8px; max-height: 200px; overflow-y: auto; z-index: 10; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></div>
                                </div>
                                <input type="hidden" id="editSpLinkedVendorId" value="">
                                <div id="editSpLinkedVendorSelected" style="display: none; margin-top: 6px; padding: 6px 10px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; font-size: 12px; color: #166534;">
                                    <span id="editSpLinkedVendorLabel"></span>
                                    <button type="button" id="editSpLinkedVendorClear" style="float: right; background: none; border: none; color: #991b1b; cursor: pointer; font-size: 11px; padding: 0;"><?php echo e(t('vendor-onboarding.btn_clear')); ?></button>
                                </div>
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_service_description')); ?></label>
                                <textarea id="editSpService" rows="2"
                                          style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_data_shared_plain')); ?></label>
                                <textarea id="editSpData" rows="2"
                                          style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>

                            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                                <button type="button" class="spModalClose" style="padding: 10px 20px; background: #f3f4f6; color: #374151; border: none; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                <button type="button" id="editSpSubmit" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_save_changes')); ?></button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php
                // Check if AI extraction is available for contract pricing
                // Check if AI extraction is available (OpenWebUI or LibreChat)
                $docAiEnabled = false;
                try {
                    $docAiEnabled = AIPlatformService::getInstance()->isEnabled();
                } catch (Exception $e) {}
                ?>
                <!-- Document Upload Modal -->
                <div id="docUploadModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                    <div style="background: white; padding: 30px; border-radius: 8px; max-width: 550px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
                        <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.btn_upload_document')); ?></h3>

                        <div id="docFileInfo" style="margin-bottom: 16px; padding: 10px 14px; background: #f9fafb; border-radius: 6px; font-size: 13px; color: #374151;"></div>

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_document_type')); ?> <span style="color: #dc2626;">*</span></label>
                            <select id="docType" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                                <option value=""><?php echo e(t('vendor-onboarding.opt_select_type')); ?></option>
                                <option value="contract"><?php echo e(t('vendor-onboarding.filter_contract')); ?></option>
                                <?php if (!$isProcurementOnly): ?>
                                <option value="certification"><?php echo e(t('vendor-onboarding.th_certification')); ?></option>
                                <option value="other"><?php echo e(t('vendor-onboarding.vtype_other')); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>
