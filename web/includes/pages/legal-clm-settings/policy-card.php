<?php
// CLM settings, card #policy: the access policy preset, what it changes for each person, exceptional access hours,
// and exceptional access waiting for review. Page scope variables; see legal-clm-settings.php.
$polSvc = new ContractAccessService($db);
$polNow = ContractPolicy::preset();
$polOther = $polNow === 'enterprise' ? 'small_team' : 'enterprise';
$polPending = $polSvc->pendingPreset();
$polRows = $polSvc->comparison();
$polReview = $polSvc->toReview($clmCtx);
$polDuty = fn(string $d) => t('contracts.pol_duty_' . $d);
?>
                <section class="cs-card" id="policy" data-preset="<?php echo e($polNow); ?>">
                    <h2><?php echo e(t('contracts.pol_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.pol_help')); ?></p>
                    <ul class="clm-small" style="padding-left:18px;">
                        <li><strong><?php echo e(t('contracts.pol_small_team')); ?></strong>: <?php echo e(t('contracts.pol_small_team_desc')); ?></li>
                        <li><strong><?php echo e(t('contracts.pol_enterprise')); ?></strong>: <?php echo e(t('contracts.pol_enterprise_desc')); ?></li>
                    </ul>
                    <p id="polCurrent"><strong><?php echo e(t('contracts.pol_current', t('contracts.pol_' . $polNow))); ?></strong>
                        <span class="clm-small clm-mono" id="polRevision"><?php echo e(t('contracts.pol_revision', ContractPolicy::revision())); ?></span></p>
                    <?php if ($polPending): ?>
                    <div class="clm-banner clm-banner-sign" id="polPendingBox"><?php echo e(t('contracts.pol_pending', (string)($polPending['by_name'] ?? '-'), t('contracts.pol_' . $polPending['to']), ContractService::localTime((string)($polPending['at'] ?? '')))); ?>
                        <div style="margin-top:8px;">
                        <?php if (!empty($clmCtx['legal']) && (int)$polPending['by'] !== (int)$clmCtx['uid']): ?>
                        <form method="post" action="legal-clm-settings.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="policy_confirm">
                            <button type="submit" class="clm-btn" id="polConfirmBtn"><?php echo e(t('contracts.pol_confirm_btn')); ?></button>
                        </form>
                        <?php endif; ?>
                        <form method="post" action="legal-clm-settings.php" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="policy_cancel">
                            <button type="submit" class="clm-btn clm-btn-outline" id="polCancelBtn"><?php echo e(t('contracts.pol_cancel_btn')); ?></button>
                        </form>
                        </div>
                    </div>
                    <?php else: ?>
                    <form method="post" action="legal-clm-settings.php" id="polForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="policy_set">
                        <input type="hidden" name="preset" value="<?php echo e($polOther); ?>">
                        <label class="clm-small"><input type="checkbox" name="confirm" value="1" required id="polAck"> <?php echo e(t($polOther === 'enterprise' ? 'contracts.pol_ack_enterprise' : 'contracts.pol_ack_small_team')); ?></label>
                        <div style="margin-top:8px;"><button type="submit" class="clm-btn" id="polSwitchBtn"><?php echo e(t('contracts.pol_switch_btn', t('contracts.pol_' . $polOther))); ?></button></div>
                    </form>
                    <?php endif; ?>

                    <h3 style="margin-top:18px;"><?php echo e(t('contracts.pol_compare_heading')); ?></h3>
                    <p class="clm-small"><?php echo e(t('contracts.pol_compare_help')); ?></p>
                    <table class="vendor-table" id="polCompare" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.pol_col_person')); ?></th><th><?php echo e(t('contracts.pol_small_team')); ?></th><th><?php echo e(t('contracts.pol_enterprise')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($polRows as $pr): ?>
                        <tr data-user="<?php echo (int)$pr['id']; ?>" data-small="<?php echo e($pr['small_team']); ?>" data-enterprise="<?php echo e($pr['enterprise']); ?>"<?php echo $pr['small_team'] !== $pr['enterprise'] ? ' style="font-weight:600;"' : ''; ?>>
                            <td><?php echo e($pr['name']); ?></td><td><?php echo e($polDuty($pr['small_team'])); ?></td><td><?php echo e($polDuty($pr['enterprise'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <form method="post" action="legal-clm-settings.php" class="clm-row" id="polHoursForm" style="margin-top:18px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="policy_hours">
                        <div><label for="pol_hours"><?php echo e(t('contracts.pol_hours_label')); ?></label>
                            <input type="number" id="pol_hours" name="hours" min="<?php echo ContractPolicy::HOURS_MIN; ?>" max="<?php echo ContractPolicy::HOURS_MAX; ?>" value="<?php echo ContractPolicy::exceptionalHours(); ?>" required style="width:90px;"></div>
                        <button type="submit" class="clm-btn clm-btn-outline" id="polHoursBtn"><?php echo e(t('contracts.pol_save_hours')); ?></button>
                    </form>

                    <h3 style="margin-top:18px;" id="policyReview"><?php echo e(t('contracts.pol_review_heading')); ?></h3>
                    <?php if (!$polReview): ?>
                    <p class="clm-small" id="polReviewNone"><?php echo e(t('contracts.pol_review_none')); ?></p>
                    <?php endif; ?>
                    <?php foreach ($polReview as $xr): ?>
                    <div class="clm-xa" data-entry="<?php echo (int)$xr['id']; ?>" data-own="<?php echo $xr['own'] ? 1 : 0; ?>" style="border-top:1px solid #e5e7eb; padding:10px 0;">
                        <div><strong><?php echo e($xr['full_name'] ?: $xr['username']); ?></strong>
                            <?php if ($xr['title'] !== null): ?><a href="legal-contract.php?id=<?php echo (int)$xr['contract_id']; ?>#activity"><?php echo e((string)$xr['title']); ?></a>
                            <?php else: ?><span><?php echo e(t('contracts.pol_review_hidden', (int)$xr['contract_id'])); ?></span><?php endif; ?>
                            <span class="clm-small"><?php echo e(ContractService::localTime($xr['created_at'])); ?> &rarr; <?php echo e(ContractService::localTime($xr['revoked_at'] ?: $xr['expires_at'])); ?></span></div>
                        <div class="clm-small"><?php echo e($xr['reason']); ?></div>
                        <?php if ($xr['own']): ?>
                        <div class="clm-small"><?php echo e(t('contracts.pol_review_own')); ?></div>
                        <?php elseif (ContractService::isLegalSide($clmCtx)): ?>
                        <form method="post" action="legal-clm-settings.php" class="clm-row" style="margin-top:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="policy_review">
                            <input type="hidden" name="entry_id" value="<?php echo (int)$xr['id']; ?>">
                            <div style="flex:1; min-width:220px;"><label for="xr_<?php echo (int)$xr['id']; ?>"><?php echo e(t('contracts.pol_review_note')); ?></label><input id="xr_<?php echo (int)$xr['id']; ?>" name="note" maxlength="1000" minlength="10" required style="width:100%;"></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.pol_review_btn')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </section>
