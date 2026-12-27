<?php // Legal contract page, card #theirChanges. Page scope variables; see legal-contract.php. ?>
                <?php // Only our own pending changes: nothing of theirs to approve or push back on.
                $revAllOurs = $clmRev['groups'] && !$clmRevSilent && !in_array(false, $clmRevOurs, true); ?>
                <div class="clm-card" id="theirChanges" data-ours="<?php echo $revAllOurs ? '1' : '0'; ?>">
                    <h2><?php echo e(t($revAllOurs ? 'contracts.resolve_heading_ours' : 'contracts.resolve_heading', $lv)); ?></h2>
                    <p class="clm-small"><?php echo e(t($revAllOurs ? 'contracts.resolve_help_ours' : 'contracts.resolve_help')); ?></p>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="resolveForm" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="resolve">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmLatest['id']; ?>">
                        <?php if ($clmRev['groups']): ?>
                        <h3 style="margin:10px 0 6px; font-size:14px;"><?php echo e(t('contracts.resolve_tracked', count($clmRev['groups']))); ?></h3>
                        <?php foreach ($clmRev['groups'] as $gi => $g): $rk = !empty($clmRevOurs[$gi]) ? '_ours' : ''; ?>
                        <div class="clm-sug clm-rev" data-revision="<?php echo (int)$gi; ?>" data-kind="<?php echo e($g['kind']); ?>" data-ours="<?php echo $rk !== '' ? '1' : '0'; ?>">
                            <div class="clm-small"><strong><?php echo e(t('contracts.rev_' . $g['kind'])); ?></strong> - <?php echo e($g['author'] ?: '?'); ?> <?php echo e(ContractService::localTime($g['date'])); ?><?php if ($rk !== ''): ?> <span class="clm-pill"><?php echo e(t('contracts.rev_ours')); ?></span><?php endif; ?></div>
                            <?php if ($g['paragraph'] !== ''): ?><div class="clm-small" style="color:#6b7280;">&ldquo;<?php echo e(mb_strimwidth($g['paragraph'], 0, 220, '...')); ?>&rdquo;</div><?php endif; ?>
                            <div class="clm-change" style="border-left-color:#cbd5e1; background:#f8fafc;"><?php if ($g['removed'] !== ''): ?><del><?php echo e($g['removed']); ?></del> <?php endif; ?><?php if ($g['added'] !== ''): ?><ins><?php echo e($g['added']); ?></ins><?php endif; ?></div>
                            <label><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="accept"> <?php echo e(t('contracts.rev_accept' . $rk)); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="reject"> <?php echo e(t('contracts.rev_reject' . $rk)); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="propose"> <?php echo e(t('contracts.rev_propose' . $rk)); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="" checked> <?php echo e(t('contracts.rev_leave')); ?></label>
                            <div class="clm-propose">
                                <label for="proposal_<?php echo (int)$gi; ?>" class="clm-small"><?php echo e(t('contracts.propose_label' . $rk)); ?></label>
                                <textarea id="proposal_<?php echo (int)$gi; ?>" name="proposal[<?php echo (int)$gi; ?>]" rows="2" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>"><?php echo e($g['added'] !== '' ? $g['added'] : $g['removed']); ?></textarea>
                                <div class="clm-small"><?php echo e(t('contracts.propose_help' . $rk)); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmRev['other']): ?><p class="clm-small" id="revOther"><?php echo e(t('contracts.resolve_other', (int)$clmRev['other'])); ?></p><?php endif; ?>
                        <?php if ($clmRevSilent): ?>
                        <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.resolve_silent', count($clmRevSilent))); ?></h3>
                        <?php foreach ($clmRevSilent as $si => $ch): $rv = ContractService::revertEdit($ch); ?>
                        <div class="clm-sug clm-silent" data-silent="<?php echo (int)$si; ?>" data-revertable="<?php echo $rv ? '1' : '0'; ?>">
                            <div class="clm-change"><strong><?php echo e(t('contracts.change_' . $ch['kind'])); ?>:</strong> <?php echo clmSegs($ch['segs']); ?></div>
                            <?php if (!empty($ch['ours_rejected'])): ?><div class="clm-small clm-ours-rejected"><?php echo e(t('contracts.silent_ours_rejected')); ?></div><?php endif; ?>
                            <?php if ($rv): ?>
                            <label><input type="checkbox" name="revert[]" value="<?php echo (int)$si; ?>"> <?php echo e(t('contracts.revert_label')); ?></label>
                            <?php else: ?><span class="clm-small"><?php echo e(t('contracts.revert_unavailable')); ?></span><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="clm-row" style="margin-top:10px; gap:8px;">
                            <button type="submit" class="clm-btn" id="resolveSubmit"><?php echo e(t('contracts.resolve_submit')); ?></button>
                            <?php if ($clmRev['groups']): ?>
                            <button type="submit" class="clm-btn clm-btn-outline" name="all" value="accept" id="resolveAcceptAll"><?php echo e(t($revAllOurs ? 'contracts.resolve_accept_all_ours' : 'contracts.resolve_accept_all')); ?></button>
                            <button type="submit" class="clm-btn clm-btn-outline" name="all" value="reject" id="resolveRejectAll"><?php echo e(t($revAllOurs ? 'contracts.resolve_reject_all_ours' : 'contracts.resolve_reject_all')); ?></button>
                            <?php endif; ?>
                        </div>
                        <p class="clm-small"><?php echo e(t('contracts.resolve_after')); ?></p>
                    </form>
                </div>
