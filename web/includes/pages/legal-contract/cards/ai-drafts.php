<?php // Legal contract page, card #aiDrafts: drafted edits that are waiting, applied together as one version. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="aiDrafts">
                    <?php if ($clmDrafts): ?>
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
                            <?php $adMiss = array_unique(array_merge([], ...array_column($ad['edits'], 'missing'))); if ($adMiss): ?><div class="clm-banner clm-banner-sign" data-draft-missing><?php echo e(t('contracts.dr_missing_exhibit', implode(', ', $adMiss))); ?></div><?php endif; ?>
                            <?php if ($ad['comment'] !== ''): ?><div class="clm-small" data-draft-comment><?php echo e(t($ad['vis'] === 'shared' ? 'contracts.vr_comment_shared' : 'contracts.vr_comment_internal')); ?>: <?php echo e($ad['comment']); ?></div><?php endif; ?>
                            <details><summary class="clm-small"><?php echo e(t('contracts.dr_show')); ?></summary>
                                <?php foreach ($ad['edits'] as $ed): ?>
                                <div style="margin:8px 0;" data-fits="<?php echo $ed['not'] === '' ? '1' : '0'; ?>">
                                    <?php if ($ed['not'] === ''): ?><label class="clm-small"><input type="checkbox" name="pick[<?php echo $adq; ?>][]" value="<?php echo (int)$ed['i']; ?>" checked> <?php echo e(t('contracts.sug_pick')); ?></label>
                                    <?php else: ?><span class="clm-small"><?php echo e(t($ed['not'])); ?></span><?php endif; ?>
                                    <div class="clm-sug-grid">
                                        <div><div class="clm-small"><?php echo e(t(isset($ed['clause']) ? 'contracts.sug_new_clause' : ($ed['before'] === '' ? 'contracts.sug_new' : 'contracts.sug_before'))); ?></div><?php if (isset($ed['clause'])): ?><div data-clause-place><?php echo e($clmClausePlace($ed['at'])); ?></div><?php else: ?><div class="clm-sug-before"><?php echo $ed['before'] === '' ? '&mdash;' : nl2br(e($ed['before'])); ?></div><?php endif; ?></div>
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
                    <?php endif; ?>
                    <?php if ($clmDraftsLeft): ?>
                    <div id="aiDraftsLeft">
                        <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.dr_left_heading', count($clmDraftsLeft))); ?></h3>
                        <p class="clm-small"><?php echo e(t('contracts.dr_left_help')); ?></p>
                        <ul>
                            <?php foreach ($clmDraftsLeft as $al): ?>
                            <li data-left-clause="<?php echo e($al['key']); ?>"><strong><?php echo e($al['title']); ?></strong> <span class="clm-small"><?php echo e(t('contracts.dr_left_from', $al['version'])); ?></span>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;" data-disable-on-submit>
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="ai_draft_drop">
                                    <input type="hidden" name="question_id" value="<?php echo (int)$al['question_id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-sm clm-btn-outline"><?php echo e(t('contracts.dr_left_drop')); ?></button>
                                </form></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php $alAgain = array_intersect_key($clmDraftsLeft, $clmRiskPick); if ($alAgain): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="aiDraftsAgain" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="clauses_batch">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmVersions[0]['id']; ?>">
                            <input type="hidden" name="wording" value="ai">
                            <?php foreach ($alAgain as $ak => $al): $aw = trim((string)$clmRiskPick[$ak]['suggestion']); $an = isset($al['edits'][0]['clause']); ?>
                            <input type="hidden" name="pick[]" value="<?php echo e($ak); ?>">
                            <?php foreach (['wording' => 'ai', 'text_ai' => $aw, 'place' => $an ? 'add' : 'replace', 'comment' => $al['comment'], 'comment_vis' => $al['vis']] as $af => $av): ?><input type="hidden" name="own[<?php echo e($ak); ?>][<?php echo $af; ?>]" value="<?php echo e($av); ?>"><?php endforeach; ?>
                            <?php endforeach; ?>
                            <button type="submit" class="clm-btn clm-btn-outline" data-ai-to="aiDrafts" data-ai-wait="<?php echo e(t('contracts.pg_drafting')); ?>"><?php echo e(t('contracts.dr_left_again')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
