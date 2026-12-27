<?php // Legal contract page, card #aiDrafts: drafted edits that are waiting, applied together as one version. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="aiDrafts">
                    <h2><?php echo e(t('contracts.dr_heading', count($clmDrafts))); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.dr_help')); ?></p>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="aiDraftsForm" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ai_apply_drafts">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmVersions[0]['id']; ?>">
                        <?php foreach ($clmDrafts as $ad): $adq = (int)$ad['question_id']; ?>
                        <div class="clm-sug" data-draft-clause="<?php echo e($ad['key']); ?>">
                            <label><input type="checkbox" name="use[]" value="<?php echo $adq; ?>" checked> <strong><?php echo e($ad['title']); ?></strong></label>
                            <span class="clm-small"><?php echo e(t('contracts.dr_count', $ad['fits'], $ad['version'])); ?></span>
                            <?php if ($ad['comment'] !== ''): ?><div class="clm-small" data-draft-comment><?php echo e(t($ad['vis'] === 'shared' ? 'contracts.vr_comment_shared' : 'contracts.vr_comment_internal')); ?>: <?php echo e($ad['comment']); ?></div><?php endif; ?>
                            <details><summary class="clm-small"><?php echo e(t('contracts.dr_show')); ?></summary>
                                <?php foreach ($ad['edits'] as $ed): ?>
                                <div style="margin:8px 0;" data-fits="<?php echo $ed['not'] === '' ? '1' : '0'; ?>">
                                    <?php if ($ed['not'] === ''): ?><label class="clm-small"><input type="checkbox" name="pick[<?php echo $adq; ?>][]" value="<?php echo (int)$ed['i']; ?>" checked> <?php echo e(t('contracts.sug_pick')); ?></label>
                                    <?php else: ?><span class="clm-small"><?php echo e(t($ed['not'])); ?></span><?php endif; ?>
                                    <div class="clm-sug-grid">
                                        <div><div class="clm-small"><?php echo e($ed['before'] === '' ? t('contracts.sug_new') : t('contracts.sug_before')); ?></div><div class="clm-sug-before"><?php echo $ed['before'] === '' ? '&mdash;' : nl2br(e($ed['before'])); ?></div></div>
                                        <div><div class="clm-small"><?php echo e(t('contracts.sug_after')); ?></div><?php if ($ed['not'] === ''): ?><textarea class="clm-sug-after-edit" name="after[<?php echo $adq; ?>][<?php echo (int)$ed['i']; ?>]" rows="4" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" style="width:100%;" aria-label="<?php echo e(t('contracts.sug_after')); ?>"><?php echo e($ed['after']); ?></textarea><?php else: ?><div class="clm-sug-after"><?php echo nl2br(e($ed['after'])); ?></div><?php endif; ?></div>
                                    </div>
                                    <?php if ($ed['why'] !== ''): ?><div class="clm-small"><?php echo e($ed['why']); ?></div><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </details>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="clm-btn" id="aiDraftsApply"><?php echo e(t('contracts.dr_apply', (int)$clmVersions[0]['version_no'] + 1)); ?></button>
                        <div class="clm-small"><?php echo e(t('contracts.sug_apply_help')); ?></div>
                    </form>
                </div>
