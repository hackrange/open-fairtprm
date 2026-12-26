<?php
// Legal contract page, card #hold: legal holds (ContractHoldService). Everyone who opens the contract sees that it is
// on hold; matter and reasons are for the people who manage contracts. Page scope variables; see legal-contract.php.
$clmHoldSvc = new ContractHoldService($db, $clmSvc);
$clmHolds = $clmInactive ? [] : $clmHoldSvc->all($clmId);
$clmHoldActive = array_filter($clmHolds, fn($h) => $h['status'] === 'active');
$clmHoldMayPlace = !$clmInactive && $clmHoldSvc->mayPlace($clmCtxFull, $clm);
$clmHoldDetails = empty($clmCtx['read_only']) && $clmLegalSide;
if ($clmHoldActive || $clmHoldMayPlace || ($clmHolds && $clmHoldDetails)):
?>
                <div class="clm-card" id="hold" data-active="<?php echo count($clmHoldActive); ?>" style="border:1px solid <?php echo $clmHoldActive ? '#fca5a5' : '#e5e7eb'; ?>;">
                    <h2><?php echo e(t('contracts.hold_heading')); ?><?php if ($clmHoldActive): ?> <span class="clm-pill clm-bad" id="holdPill"><?php echo e(t('contracts.hold_on')); ?></span><?php endif; ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t($clmHoldActive ? 'contracts.hold_text_on' : 'contracts.hold_text_off')); ?></p>
                    <?php if ($clmHoldDetails): foreach ($clmHolds as $h): ?>
                    <div class="clm-hold" data-hold="<?php echo (int)$h['id']; ?>" data-status="<?php echo e($h['status']); ?>" style="border-top:1px solid #eee; padding:8px 0;">
                        <strong><?php echo e((string)$h['matter']); ?></strong> <span class="clm-pill<?php echo $h['status'] === 'active' ? ' clm-bad' : ''; ?>"><?php echo e(t('contracts.hold_st_' . $h['status'])); ?></span>
                        <div class="clm-small"><?php echo e(t('contracts.hold_placed_by', (string)($h['placed_name'] ?? '-'), ContractService::localTime((string)$h['placed_at']))); ?></div>
                        <div class="clm-small" style="white-space:pre-wrap;"><?php echo e((string)$h['reason']); ?></div>
                        <?php if ($h['status'] === 'released'): ?>
                        <div class="clm-small"><?php echo e(t('contracts.hold_released_by', (string)($h['released_name'] ?? '-'), ContractService::localTime((string)$h['released_at']))); ?></div>
                        <div class="clm-small" style="white-space:pre-wrap;"><?php echo e((string)$h['release_reason']); ?></div>
                        <?php elseif ($clmHoldSvc->mayRelease($clmCtxFull, $h, $clm)): ?>
                        <details class="clm-hold-release">
                            <summary class="clm-small"><?php echo e(t('contracts.hold_release_summary')); ?></summary>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="hold_id" value="<?php echo (int)$h['id']; ?>">
                                <label class="clm-small" for="hold_release_<?php echo (int)$h['id']; ?>"><?php echo e(t('contracts.hold_reason_label', ContractHoldService::REASON_MIN)); ?></label>
                                <textarea id="hold_release_<?php echo (int)$h['id']; ?>" name="hold_reason" rows="2" maxlength="2000" required minlength="<?php echo ContractHoldService::REASON_MIN; ?>" style="width:100%;"></textarea>
                                <button type="submit" name="op" value="hold_release" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.hold_release_button')); ?></button>
                            </form>
                        </details>
                        <?php elseif ((int)$h['placed_by'] === (int)$clmCtxFull['uid']): ?>
                        <div class="clm-small hold-other"><?php echo e(t('contracts.hold_err_self')); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; endif; ?>
                    <?php if ($clmHoldMayPlace): ?>
                    <details id="holdPlace">
                        <summary class="clm-small"><?php echo e(t('contracts.hold_place_summary')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="holdForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <label class="clm-small" for="hold_matter"><?php echo e(t('contracts.hold_matter')); ?></label>
                            <input id="hold_matter" name="hold_matter" maxlength="<?php echo ContractHoldService::MATTER_MAX; ?>" required style="width:100%;">
                            <label class="clm-small" for="hold_reason"><?php echo e(t('contracts.hold_reason_label', ContractHoldService::REASON_MIN)); ?></label>
                            <textarea id="hold_reason" name="hold_reason" rows="2" maxlength="2000" required minlength="<?php echo ContractHoldService::REASON_MIN; ?>" style="width:100%;"></textarea>
                            <button type="submit" name="op" value="hold_place" class="clm-btn clm-btn-outline" id="holdBtn"><?php echo e(t('contracts.hold_place_button')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>
<?php endif; ?>
