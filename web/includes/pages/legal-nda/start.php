<?php // Legal > NDAs: requests from the reusable link, and the link itself. Page scope variables; see legal-nda.php.
if (!NdaStart::enabled()) return;
$ndWait = $ndStart->waiting($ndCtx);
if (!$ndLegal && !$ndWait) return;
$ndLink = $ndStart->link($ndCtx); ?>
                <div class="sa-card" id="start">
                    <h2><?php echo e(t('nda.start_wait_h')); ?> <span class="sa-count"><?php echo count($ndWait); ?></span></h2>
                    <p class="sa-muted"><?php echo e(t('nda.start_wait_p')); ?></p>
                    <?php foreach ($ndWait as $w): $wid = (int)$w['id']; ?>
                    <div class="sa-msg" data-start="<?php echo $wid; ?>"><strong><?php echo e($w['company']); ?></strong> &middot; <?php echo e($w['contact_name']); ?> &middot; <?php echo e($w['contact_email']); ?>
                        <br><span class="sa-muted"><?php echo e(t('nda.start_names', (string)$w['our_contact'])); ?><?php echo $w['sponsor_id'] === null ? ' ' . e(t('nda.start_unknown')) : ''; ?> &middot; <?php echo e(ContractService::localTime($w['created_at'])); ?></span>
                        <?php if ((int)$w['earlier'] > 0): ?><br><span class="nd-earlier"><?php echo e(t('nda.start_earlier')); ?></span><?php endif; ?>
                        <?php foreach ($ndPublished as $tp): $wk = $wid . '_' . (int)$tp['id']; ?>
                        <form method="post" action="legal-nda.php" class="sa-form nd-start-invite" data-template="<?php echo (int)$tp['id']; ?>"><?php echo $ndHidden('start_invite', $wid); ?><input type="hidden" name="template_id" value="<?php echo (int)$tp['id']; ?>">
                            <label for="ndSP<?php echo $wk; ?>"><?php echo e($tp['name']); ?>: <?php echo e(t('nda.purpose')); ?></label>
                            <select id="ndSP<?php echo $wk; ?>" name="purpose" required><option value=""><?php echo e(t('nda.choose')); ?></option><?php foreach ($tp['purposes'] as $pu): ?><option value="<?php echo e($pu); ?>"><?php echo e($pu); ?></option><?php endforeach; ?></select>
                            <p><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('nda.start_invite')); ?></button></p></form>
                        <?php endforeach; ?>
                        <form method="post" action="legal-nda.php" class="nd-start-dismiss"><?php echo $ndHidden('start_dismiss', $wid); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('nda.start_dismiss')); ?></button></form>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($ndLegal && count($ndWait) > 1): ?>
                    <details id="ndDismissAll"><summary><?php echo e(t('nda.start_dismiss_all')); ?></summary><p class="sa-muted"><?php echo e(t('nda.start_dismiss_all_p')); ?></p>
                        <form method="post" action="legal-nda.php"><?php echo $ndHidden('start_dismiss_all'); ?><input type="hidden" name="ids" value="<?php echo e(implode(',', array_column($ndWait, 'id'))); ?>"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('nda.start_dismiss_all')); ?></button></form></details><?php endif; ?>
                    <?php if ($ndLegal): ?>
                    <p style="margin-top:18px;"><strong><?php echo e(t('nda.start_link_h')); ?></strong><br><span class="sa-muted"><?php echo e(t('nda.start_link_p')); ?></span></p>
                    <?php if ($ndLink !== ''): ?><div class="sa-form"><label for="ndStartUrl"><?php echo e(t('nda.start_link_label')); ?></label><input type="text" id="ndStartUrl" readonly value="<?php echo e($ndLink); ?>"><p></p></div><?php endif; ?>
                    <form method="post" action="legal-nda.php" style="display:inline;" id="ndLinkMake"><?php echo $ndHidden('start_link'); ?><button type="submit" class="clm-btn<?php echo $ndLink !== '' ? ' clm-btn-outline' : ''; ?> clm-btn-sm"><?php echo e(t($ndLink !== '' ? 'nda.start_link_new' : 'nda.start_link_make')); ?></button></form>
                    <?php if ($ndLink !== ''): ?><form method="post" action="legal-nda.php" style="display:inline;" id="ndLinkClose"><?php echo $ndHidden('start_close'); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('nda.start_link_close')); ?></button></form><?php endif; ?>
                    <?php endif; ?>
                </div>
