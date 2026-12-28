<?php
// Legal contract page: what to look at before the locked version goes out for signature. A warning: nothing is stopped. Page scope.
$scCoi = new VendorCoiService($db);
$scNeed = $scCoi->requirements($clmId);
$scGaps = $scNeed ? VendorCoiService::blocking($scCoi->gaps($scNeed, $scCoi->assessed((int)($clm['vendor_request_id'] ?? 0)))) : [];
$scText = $clmSigVersion ? implode("\n", $clmSvc->versionText($clmSvc->version($clmId, (int)$clmSigVersion['id']))) : '';
$scMade = ContractReviewService::madeUpAddresses($scText);
if ($scGaps || $scMade): ?>
                    <div class="clm-banner" id="signCheck" role="note" style="margin:10px 0;">
                        <strong><?php echo e(t('contracts.sc_heading')); ?></strong>
                        <ul style="margin:4px 0 0 18px; padding:0;">
                        <?php foreach ($scGaps as $g): ?>
                            <li data-check="insurance"><?php echo e(clmCoiGap($g)); ?></li>
                        <?php endforeach; ?>
                        <?php if ($scMade): ?>
                            <li data-check="address"><?php echo e(t('contracts.sc_address', implode(', ', array_slice($scMade, 0, 5)))); ?></li>
                        <?php endif; ?>
                        </ul>
                        <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.sc_help')); ?></p>
                    </div>
<?php endif; ?>
