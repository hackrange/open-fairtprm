<?php // Legal contract page, inside #finalReview: Legal skips the final review. Page scope variables; see legal-contract.php.
$siShow = $clmAiOn && !$frDone && ContractService::isLegalSide($clmCtx) && in_array('ready_for_signature', $clmTransitions, true) && $clmVersions && empty($clmFrPass[$clmFrNewest]);
if ($siShow):
    $siV = $clmSvc->version($clmId, $clmFrNewest);
    $siIssue = $clmSvc->signAsIsIssue($clm, $siV);
    $siClean = (bool)$clmSvc->finalityIssues($siV); ?>
                    <details id="signAsIs" style="margin-bottom:12px;"<?php echo !empty($clmFlash) && in_array($clmFlash[1], ['contracts.err_sas_reason', 'contracts.err_sas_accept'], true) ? ' open' : ''; ?>>
                        <summary><?php echo e(t('contracts.sas_summary', $frNewestNo)); ?></summary>
                        <?php if ($siIssue !== ''): ?>
                        <p class="clm-banner clm-banner-sign" id="sasBlocked" style="margin:8px 0 0;"><?php echo e(t($siIssue)); ?><?php if ($siIssue === 'contracts.err_not_final'): ?> (<?php echo e($clmSvc->finalityDetail($siV)); ?>)<?php else: ?> <a href="#approvals"><?php echo e(t('contracts.sas_approvals')); ?></a><?php endif; ?></p>
                        <?php else: ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="sasForm" data-disable-on-submit style="margin-top:8px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_as_is">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmFrNewest; ?>">
                            <label for="sasReason"><?php echo e(t('contracts.sas_reason')); ?></label>
                            <input id="sasReason" name="reason" required minlength="10" maxlength="1000" style="width:100%;">
                            <?php if ($siClean): ?>
                            <label style="display:flex; gap:8px; align-items:flex-start; margin:8px 0; font-weight:400;"><input type="checkbox" name="accept_changes" value="1" id="sasAccept" required style="width:auto; margin-top:3px;">
                                <span><?php echo e(t('contracts.sas_accept', (int)$siV['tracked_insertions'] + (int)$siV['tracked_deletions'] + (int)$siV['tracked_formatting'], (int)$siV['comment_count'])); ?></span></label>
                            <?php endif; ?>
                            <div style="margin-top:8px;"><button type="submit" class="clm-btn clm-btn-outline" id="sasGo"><?php echo e(t('contracts.sas_go')); ?></button> <span class="clm-small"><?php echo e(t('contracts.sas_help')); ?></span></div>
                        </form>
                        <?php endif; ?>
                    </details>
<?php endif; ?>
