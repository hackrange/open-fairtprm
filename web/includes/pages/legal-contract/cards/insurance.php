<?php
// Legal contract page: insurance card (what the contract requires, the vendor's certificate of insurance, gaps). Page scope.
$coiSvc = new VendorCoiService($db);
$coiVid = (int)($clm['vendor_request_id'] ?? 0);
$coiReqs = $coiSvc->requirements($clmId);
$coi = $coiSvc->assessed($coiVid);
$coiGaps = $coiSvc->gaps($coiReqs, $coi);
$coiBlock = VendorCoiService::blocking($coiGaps);
$coiMis = $coi ? VendorCoiService::mismatches($coi) : [];
$coiOpen = $coiVid ? $coiSvc->openRequest($coiVid) : null;
$coiCanEdit = $clmLegalSide && $clmCanEdit;
$coiMoney = fn($v) => '$' . number_format((float)$v, 0);
$coiLvl = ['current' => 'later', 'expiring' => 'urgent', 'expired' => 'overdue', 'undated' => 'soon', 'future' => 'soon'];
?>
                <div class="clm-card" id="insurance" data-coi-status="<?php echo e($coi ? $coi['status'] : 'none'); ?>">
                    <h2><?php echo e(t('contracts.coi_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.coi_help')); ?></p>
                    <?php if ($coiBlock): ?>
                    <div class="clm-banner clm-banner-err" id="coiGaps"><strong><?php echo e(t('contracts.coi_gaps', count($coiBlock))); ?></strong>
                        <ul style="margin:4px 0 0 18px; padding:0;">
                        <?php foreach ($coiBlock as $g): ?>
                            <li data-gap="<?php echo e($g['code'] . (isset($g['coverage']) ? ':' . $g['coverage'] : '')); ?>"><?php
                                echo e(isset($g['coverage'])
                                    ? t('contracts.coi_gap_' . $g['code'], t('contracts.coi_cov_' . $g['coverage']), $coiMoney($g['need']), $coiMoney($g['have'] ?? 0))
                                    : t('contracts.coi_gap_' . $g['code'], (string)($g['date'] ?? ''))); ?></li>
                        <?php endforeach; ?>
                        </ul></div>
                    <?php elseif ($coiReqs && $coiGaps): ?>
                    <div class="clm-banner" id="coiExpiring"><?php echo e(t('contracts.coi_gap_expiring', (string)$coi['expiration_date'])); ?></div>
                    <?php elseif ($coiReqs && $coi): ?>
                    <div class="clm-banner clm-banner-ok" id="coiMet"><?php echo e(t('contracts.coi_met')); ?></div>
                    <?php endif; ?>

                    <?php if (!$coiVid): ?>
                    <p class="clm-small" id="coiNoVendor"><?php echo e(t('contracts.coi_no_vendor')); ?></p>
                    <?php elseif (!$coi): ?>
                    <p class="clm-small" id="coiNone"><?php echo e(t('contracts.coi_none')); ?></p>
                    <?php else: ?>
                    <p class="clm-small" id="coiOnFile" style="margin-bottom:4px;">
                        <span class="clm-rn-pill lvl-<?php echo e($coiLvl[$coi['status']]); ?>"><?php echo e(t('contracts.coi_st_' . $coi['status'])); ?></span>
                        <?php echo e(t('contracts.coi_on_file', (string)($coi['insurer'] ?? '-'), (string)($coi['effective_date'] ?? '-'), (string)($coi['expiration_date'] ?? '-'))); ?>
                        <?php if (!empty($coi['document_id'])): ?> <a href="vendor-onboarding.php?id=<?php echo $coiVid; ?>&tab=documents" id="coiDocLink"><?php echo e(t('contracts.coi_view_doc')); ?></a><?php endif; ?>
                    </p>
                    <?php if (!empty($coi['next'])): $coiNx = $coi['next']; ?>
                    <p class="clm-small" id="coiNext" data-next-start="<?php echo e((string)$coiNx['effective_date']); ?>" style="margin:0 0 4px;"><?php
                        echo e(t('contracts.coi_next', (string)($coiNx['insurer'] ?? '-'), (string)$coiNx['effective_date'], (string)($coiNx['expiration_date'] ?? '-'))); ?></p>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($coiReqs || $coi): ?>
                    <table class="clm-ai-table" id="coiTable" style="margin-top:6px;">
                        <thead><tr><th><?php echo e(t('contracts.coi_col_cov')); ?></th><th><?php echo e(t('contracts.coi_col_req')); ?></th><th><?php echo e(t('contracts.coi_col_have')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach (VendorCoiService::COVERAGES as $c): if (!isset($coiReqs[$c]) && !($coi && VendorCoiService::effectiveLimit($coi, $c)[0] !== null)) continue;
                              [$have, $src] = $coi ? VendorCoiService::effectiveLimit($coi, $c) : [null, null]; ?>
                            <tr data-coverage="<?php echo e($c); ?>">
                                <td><?php echo e(t('contracts.coi_cov_' . $c)); ?></td>
                                <td><?php echo isset($coiReqs[$c]) ? e($coiMoney($coiReqs[$c])) : '<span class="clm-small">-</span>'; ?></td>
                                <td><?php echo $have !== null ? e($coiMoney($have)) . ($src === 'ai' ? ' <span class="clm-small">' . e(t('contracts.coi_src_ai')) . '</span>' : '') : '<span class="clm-small">' . e(t('contracts.coi_not_shown')) . '</span>'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>

                    <?php if ($coi): ?>
                    <p class="clm-small" id="coiAi" data-ai="<?php echo e($coi['ai_status']); ?>"><?php echo e(t('contracts.coi_ai_' . $coi['ai_status'])); ?></p>
                    <?php if ($coiMis): ?>
                    <div class="clm-banner" id="coiMismatch"><strong><?php echo e(t('contracts.coi_mismatch')); ?></strong>
                        <?php echo e(implode('; ', array_map(fn($k, $v) => (in_array($k, VendorCoiService::COVERAGES, true) ? t('contracts.coi_cov_' . $k) . ': ' . $coiMoney($v[0]) . ' / ' . $coiMoney($v[1])
                            : t('contracts.coi_f_' . $k) . ': ' . $v[0] . ' / ' . $v[1]), array_keys($coiMis), $coiMis))); ?></div>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($coiOpen): ?>
                    <p class="clm-small" id="coiOpen"><?php echo e(t('contracts.coi_open', (string)$coiOpen['vendor_email'], substr(ContractService::localTime((string)$coiOpen['created_at']), 0, 10))); ?></p>
                    <?php elseif ($coiVid && $clmLegalSide): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="coiRequest" data-disable-on-submit style="margin:8px 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="coi_request">
                        <button type="submit" class="clm-btn clm-btn-outline"><?php echo e($coi ? t('contracts.coi_request_new') : t('contracts.coi_request')); ?></button>
                    </form>
                    <?php endif; ?>

                    <?php if ($coiCanEdit): ?>
                    <details id="coiReqEdit"<?php echo $coiReqs ? '' : ' open'; ?>>
                        <summary class="clm-small"><?php echo e(t('contracts.coi_req_edit')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="coiReqForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="coi_req_save">
                            <p class="clm-small" style="margin:4px 0;"><?php echo e(t('contracts.coi_req_help')); ?></p>
                            <div class="clm-grid">
                            <?php foreach (VendorCoiService::COVERAGES as $c): ?>
                            <div><label for="coi_req_<?php echo e($c); ?>"><?php echo e(t('contracts.coi_cov_' . $c)); ?></label>
                            <input type="text" inputmode="decimal" maxlength="20" name="req[<?php echo e($c); ?>]" id="coi_req_<?php echo e($c); ?>"
                                   value="<?php echo isset($coiReqs[$c]) ? e((string)(0 + $coiReqs[$c])) : ''; ?>" placeholder="<?php echo e(t('contracts.coi_req_ph')); ?>"></div>
                            <?php endforeach; ?>
                            </div>
                            <button type="submit" class="clm-btn" style="margin-top:10px;"><?php echo e(t('contracts.coi_req_save')); ?></button>
                        </form>
                    </details>
                    <?php elseif (!$coiReqs): ?>
                    <p class="clm-small" id="coiNoReq"><?php echo e(t('contracts.coi_no_req')); ?></p>
                    <?php endif; ?>
                </div>
