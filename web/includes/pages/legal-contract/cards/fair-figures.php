<?php
// Legal contract page, vendor risk card: the vendor's FAIR figures for the negotiation. Internal only. Page scope.
require_once __DIR__ . '/../../../FairCalculator.php';
$ffVid = (int)($clm['vendor_request_id'] ?? 0);
if ($ffVid && VendorFairFigures::mayRead()):
    try { $ff = (new VendorFairFigures($db, new Encryption()))->forVendor($ffVid); } catch (Throwable $e) { error_log('Contract FAIR figures: ' . $e->getMessage()); $ff = null; }
    $ffMoney = fn(float $v): string => '$' . number_format($v);
?>
                    <div class="clm-fair" id="fairFigures">
                        <h3 style="margin:10px 0 4px; font-size:14px;"><?php echo e(t('contracts.ff_heading')); ?></h3>
                        <?php if (!$ff): ?>
                        <p class="clm-small" id="ffNone"><?php echo e(t('contracts.ff_none')); ?>
                            <?php if (canUseFair()): ?><a href="fair-analysis.php?from_onboarding=<?php echo $ffVid; ?>"><?php echo e(t('contracts.ff_create')); ?></a><?php endif; ?></p>
                        <?php else:
                            $ffCoi = new VendorCoiService($db);
                            $ffNeed = $ffCoi->requirements($clmId)['cyber'] ?? null;
                            $ffCert = $ffCoi->assessed($ffVid);
                            $ffHave = $ffCert ? VendorCoiService::effectiveLimit($ffCert, 'cyber')[0] : null; ?>
                        <dl class="clm-fair-grid">
                            <div><dt><?php echo e(t('contracts.ff_ale')); ?></dt><dd id="ffAle"><?php echo e($ffMoney($ff['ale'])); ?></dd><p class="clm-small"><?php echo e(t('contracts.ff_ale_help')); ?></p></div>
                            <div><dt><?php echo e(t('contracts.ff_worst')); ?></dt><dd id="ffWorst"><?php echo e($ffMoney($ff['incident'])); ?></dd><p class="clm-small"><?php echo e(t('contracts.ff_worst_help')); ?><?php
                                if ($ff['years']) echo ' ' . e(t('contracts.ff_years', number_format(max(1, round($ff['years']))))); ?></p></div>
                            <div><dt><?php echo e(t('contracts.ff_insurance')); ?></dt><dd id="ffInsurance"><?php echo e($ffMoney($ff['insurance'])); ?></dd><p class="clm-small"><?php echo e(t('contracts.ff_insurance_help')); ?></p></div>
                        </dl>
                        <?php foreach (['contract' => $ffNeed, 'certificate' => $ffHave] as $what => $limit): if ($limit === null || $limit >= $ff['insurance']) continue; ?>
                        <p class="clm-fair-low" data-low="<?php echo $what; ?>"><?php echo e(t('contracts.ff_low_' . $what, $ffMoney((float)$limit))); ?></p>
                        <?php endforeach; ?>
                        <?php if ($ff['outdated']): ?><p class="clm-fair-low" id="ffOutdated"><?php echo e(t('contracts.ff_outdated')); ?></p><?php endif; ?>
                        <p class="clm-small"><?php echo e(t('contracts.ff_use')); ?>
                            <a href="view-result.php?id=<?php echo $ff['id']; ?>"><?php echo e(t('contracts.ff_open', date('Y-m-d', strtotime((string)$ff['on'])))); ?></a></p>
                        <?php endif; ?>
                    </div>
<?php endif; ?>
