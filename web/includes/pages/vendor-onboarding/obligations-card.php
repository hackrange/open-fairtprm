<?php // vendor-onboarding, Documents tab: what this vendor owes us and has not done in time. A fact only: no score, rating or FAIR figure reads it. Page scope variables.
$obMissed = [];
try { if (class_exists('ContractService') && ContractService::enabled() && $requestId > 0) $obMissed = (new ContractObligations($db))->missedByVendor(ContractService::ctx(), (int)$requestId); }
catch (Throwable $e) { error_log('vendor-onboarding obligations: ' . $e->getMessage()); }
if ($obMissed): ?>
                        <div id="vendorObligations" style="margin-bottom: 20px;">
                            <h4 style="margin: 0 0 4px; font-size: 14px; font-weight: 600; color: #333;"><?php echo e(t('contracts.ob_vendor')); ?></h4>
                            <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px;"><?php echo e(t('contracts.ob_vendor_help')); ?></p>
                            <?php foreach ($obMissed as $obM): ?>
                            <div class="ob-missed" style="border: 1px solid #e5e7eb; border-left: 4px solid #dc2626; border-radius: 6px; padding: 12px 16px; margin-bottom: 8px;">
                                <a href="contract-obligation.php?id=<?php echo (int)$obM['id']; ?>" style="font-size: 14px; font-weight: 600;"><?php echo e($obM['title']); ?></a>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 4px;"><?php echo e(t('contracts.ob_due')); ?>: <?php echo e(ContractService::localTime((string)$obM['due_at'])); ?> &middot; <?php echo e($obM['contract_title']); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
<?php endif; ?>
