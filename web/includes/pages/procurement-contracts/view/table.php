<?php /*
   procurement-contracts.php: The All Contracts table: one row per contract with cost, renewal terms, type and
   expiry. Included in place; runs in the page's scope.
*/ ?>
                <table class="contracts-table" id="contractsTable">
                    <thead>
                        <tr>
                            <th><?php echo e(t('procurement-contracts.th_vendor')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_contract_name')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_type')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_created')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_expires')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_status')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_uploaded_by')); ?></th>
                            <th><?php echo e(t('procurement-contracts.th_actions')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allContracts as $contract):
                            $contractType = strtolower(str_replace(' ', '_', $contract['contract_type'] ?? ''));
                            $isActive = $contract['is_active'] ? 1 : 0;
                            $isExpiring = false;
                            if ($isActive && !empty($contract['contract_expiration_date'])) {
                                $expDate = new DateTime($contract['contract_expiration_date']);
                                $ninetyDays = (clone $today)->modify('+90 days');
                                $isExpiring = ($expDate <= $ninetyDays);
                            }
                        ?>
                        <tr data-type="<?php echo e($contractType); ?>"
                            data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                            data-expiring="<?php echo $isExpiring ? '1' : '0'; ?>"
                            data-search="<?php echo e(strtolower(($contract['vendor_name'] ?? '') . ' ' . ($contract['contract_name'] ?? '') . ' ' . ($contract['original_filename'] ?? ''))); ?>">
                            <td>
                                <a href="vendor-onboarding.php?id=<?php echo (int)$contract['vendor_request_id']; ?>" class="vendor-link">
                                    <?php echo e($contract['vendor_name'] ?: t('procurement-contracts.unknown_vendor')); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo e($contract['contract_name'] ?: $contract['original_filename']); ?>
                                <div class="meta-info"><?php echo e($contract['original_filename']); ?></div>
                                <?php
                                // Contract Pricing Summary (mirrors vendor-onboarding.php)
                                if (!empty($contract['contract_pricing'])):
                                    $pricing = json_decode($contract['contract_pricing'], true);
                                    if (is_array($pricing)):
                                        $annualFee = floatval($pricing['annualFee'] ?? 0);
                                        $unitPrice = floatval($pricing['unitPrice'] ?? 0);
                                        $includedUnits = intval($pricing['includedUnits'] ?? 0);
                                        $oneTimeFees = floatval($pricing['oneTimeFees'] ?? 0);
                                        $priceIncreaseCap = floatval($pricing['priceIncreaseCap'] ?? 0);
                                        $renewalUplift = ($pricing['renewalUplift'] ?? '') === 'Y';
                                        $unitTotal = $unitPrice * $includedUnits;

                                        if ($annualFee > 0) {
                                            $recurringAnnual = $annualFee;
                                        } elseif ($unitTotal > 0) {
                                            $recurringAnnual = $unitTotal;
                                        } else {
                                            $recurringAnnual = 0;
                                        }

                                        $termYears = 1;
                                        if (!empty($contract['contract_creation_date']) && !empty($contract['contract_expiration_date'])) {
                                            $dtStart = new DateTime($contract['contract_creation_date']);
                                            $dtEnd = new DateTime($contract['contract_expiration_date']);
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
                                <div class="contract-pricing-summary">
                                    <?php if (!empty($pricing['contractId'])): ?>
                                    <div class="pricing-row">Contract ID: <span style="color: #334155; font-weight: 500;"><?php echo e($pricing['contractId']); ?></span>
                                        <?php
                                            // Only render the link when it is an http(s) URL. e() blocks attribute
                                            // breakout but NOT the scheme, so a stored `javascript:` value would be a
                                            // clickable stored-XSS vector for the reviewer. Allow-list the scheme,
                                            // matching the pattern used for theme logo URLs in init.php.
                                            $sorLink = (string)($pricing['systemOfRecordLink'] ?? '');
                                            $sorScheme = $sorLink !== '' ? strtolower((string)parse_url($sorLink, PHP_URL_SCHEME)) : '';
                                        ?>
                                        <?php if (in_array($sorScheme, ['http', 'https'], true)): ?>
                                            &middot; <a href="<?php echo e($sorLink); ?>" target="_blank" rel="noopener" style="color: #2563eb; text-decoration: none;"><?php echo e(t('procurement-contracts.system_of_record')); ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="pricing-row">
                                        <?php if (!empty($pricing['billingFrequency'])): ?>
                                            <?php echo e($pricing['billingFrequency']); ?> billing
                                        <?php endif; ?>
                                        <?php if ($annualFee > 0): ?>
                                            &middot; Annual: $<?php echo number_format($annualFee, 2); ?>
                                        <?php endif; ?>
                                        <?php if ($oneTimeFees > 0): ?>
                                            &middot; One-time: $<?php echo number_format($oneTimeFees, 2); ?>
                                        <?php endif; ?>
                                        <?php if ($termYears > 1): ?>
                                            &middot; <?php echo rtrim(rtrim(number_format($termYears, 1), '0'), '.'); ?>-year term
                                        <?php endif; ?>
                                    </div>
                                    <?php $overagePrice = floatval($pricing['overagePrice'] ?? 0); ?>
                                    <?php if ($unitPrice > 0 || $includedUnits > 0 || $overagePrice > 0): ?>
                                    <div class="pricing-row">
                                        <?php if ($unitPrice > 0): ?>
                                            Price/Unit: <span style="color: #334155; font-weight: 600;">$<?php echo number_format($unitPrice, 2); ?></span>
                                        <?php endif; ?>
                                        <?php if ($includedUnits > 0): ?>
                                            <?php echo $unitPrice > 0 ? '&middot;' : ''; ?> Units: <span style="color: #334155; font-weight: 600;"><?php echo number_format($includedUnits); ?></span>
                                        <?php endif; ?>
                                        <?php if ($unitPrice > 0 && $includedUnits > 0): ?>
                                            &middot; Unit Total: <span style="color: #334155; font-weight: 600;">$<?php echo number_format($unitTotal, 2); ?></span>
                                        <?php endif; ?>
                                        <?php if ($overagePrice > 0): ?>
                                            &middot; Overage: <span style="color: #334155; font-weight: 600;">$<?php echo number_format($overagePrice, 2); ?>/unit</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div style="font-weight: 600; color: #1e293b;">
                                        Current Term: $<?php echo number_format($currentTermCost, 2); ?>
                                        <span style="font-weight: 400; color: #64748b;">($<?php echo number_format($recurringAnnual, 2); ?>/yr)</span>
                                    </div>
                                    <?php if ($priceIncreaseCap > 0): ?>
                                    <div style="font-weight: 600; color: <?php echo ($forecastPerYear > $recurringAnnual) ? '#d97706' : '#16a34a'; ?>; margin-top: 2px;">
                                        Forecast Renewal: $<?php echo number_format($forecastTerm, 2); ?>
                                        <span style="font-weight: 400; font-size: 10px;">($<?php echo number_format($forecastPerYear, 2); ?>/yr, +<?php echo rtrim(rtrim(number_format($priceIncreaseCap, 2), '0'), '.'); ?>% cap)</span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($pricing['renewalType'])): ?>
                                    <div style="color: #64748b; margin-top: 3px;">
                                        <?php echo e($pricing['renewalType']); ?>
                                        <?php if (!empty($pricing['renewalNoticeWindow'])): ?>
                                            &middot; Notice: <?php echo e($pricing['renewalNoticeWindow']); ?>
                                        <?php endif; ?>
                                        <?php if ($renewalUplift): ?>
                                            &middot; <span style="color: #d97706;">Uplift clause</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php
                                    endif;
                                endif;
                                ?>
                            </td>
                            <td>
                                <?php if (!empty($contract['contract_type'])): ?>
                                <span class="type-badge"><?php echo e($contract['contract_type']); ?></span>
                                <?php else: ?>
                                <span class="meta-info">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo !empty($contract['contract_creation_date'])
                                    ? date('M j, Y', strtotime($contract['contract_creation_date']))
                                    : '<span class="meta-info">-</span>'; ?>
                            </td>
                            <td>
                                <?php if (!empty($contract['contract_expiration_date'])): ?>
                                    <?php
                                    $expDate = new DateTime($contract['contract_expiration_date']);
                                    $isExpired = $expDate < $today;
                                    ?>
                                    <span style="<?php echo $isExpired && $contract['is_active'] ? 'color: #dc3545; font-weight: 600;' : ''; ?>">
                                        <?php echo date('M j, Y', strtotime($contract['contract_expiration_date'])); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="meta-info"><?php echo e(t('procurement-contracts.no_expiration')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($contract['is_active']): ?>
                                <span class="status-active"><?php echo e(t('procurement-contracts.status_active')); ?></span>
                                <?php else: ?>
                                <span class="status-inactive"><?php echo e(t('procurement-contracts.status_inactive')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="meta-info">
                                <?php echo e($contract['uploaded_by_name'] ?: t('procurement-contracts.unknown')); ?>
                                <div><?php echo date('M j, Y', strtotime($contract['created_at'])); ?></div>
                            </td>
                            <td>
                                <?php
                                $viewableMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif'];
                                if (in_array($contract['mime_type'], $viewableMimes)):
                                ?>
                                <a href="api/vendor-document-download.php?uuid=<?php echo e($contract['file_uuid']); ?>&view=1" target="_blank" class="action-btn" title="<?php echo e(t('procurement-contracts.view_document')); ?>"><?php echo e(t('procurement-contracts.view')); ?></a>
                                <?php endif; ?>
                                <a href="api/vendor-document-download.php?uuid=<?php echo e($contract['file_uuid']); ?>&download=1" class="action-btn" title="<?php echo e(t('procurement-contracts.download_document')); ?>"><?php echo e(t('procurement-contracts.download')); ?></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
