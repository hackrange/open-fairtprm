<?php // Legal contract page, card #aiAsk. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="aiAsk">
                    <h2><?php echo e(t('contracts.ask_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.ask_help', $askV)); ?></p>
                    <?php
                    if ($clmDrafts): ?><p class="clm-small" id="askDrafts"><a href="#aiDrafts"><?php echo e(t('contracts.dr_link', count($clmDrafts))); ?></a></p><?php endif;
                    // The newest draft per clause is current; older ones for the same clause are folded away.
                    $askNewest = [];
                    foreach ($clmAsk as $q) if (is_array($q['answer']) && is_string($q['answer']['draft']['key'] ?? null)) $askNewest[$q['answer']['draft']['key']] = max($askNewest[$q['answer']['draft']['key']] ?? 0, (int)$q['id']);
                    ?>
                    <?php foreach ($clmAsk as $q): $qa = $q['answer'];
                        $qKey = is_array($qa) && is_string($qa['draft']['key'] ?? null) ? $qa['draft']['key'] : '';
                        $qOld = $qKey !== '' && $askNewest[$qKey] > (int)$q['id'];
                        $qSugs = is_array($qa) ? ($qa['suggestions'] ?? []) : [];
                        $qApplied = array_values(array_filter(array_map(fn($x) => (int)($x['applied_version'] ?? 0), $qSugs)));
                        $qOpen = array_filter($qSugs, fn($x) => !empty($x['applicable']) && empty($x['applied_version'])); ?>
                    <div class="clm-ask-item<?php echo $qOld ? ' clm-ask-old' : ''; ?>" id="aiq-<?php echo (int)$q['id']; ?>" data-question="<?php echo (int)$q['id']; ?>" data-status="<?php echo e($q['status']); ?>"<?php echo $qOld ? ' data-superseded="1"' : ''; ?>>
                        <div class="clm-ask-q"><strong><?php echo e($q['asked_by_name']); ?></strong> <span class="clm-small"><?php echo e(ContractService::localTime($q['created_at'])); ?></span>
                            <?php if ($qKey !== '' && $qApplied && !$qOpen): ?><span class="clm-pill clm-good" data-draft-state="applied"><?php echo e(t('contracts.sug_applied', max($qApplied))); ?></span>
                            <?php elseif ($qOld): ?><span class="clm-pill" data-draft-state="replaced"><?php echo e(t('contracts.ask_replaced')); ?></span>
                            <?php elseif ($qKey !== '' && $qOpen): ?><span class="clm-pill clm-warn" data-draft-state="pending"><?php echo e(t('contracts.vr_draft_pill')); ?></span>
                            <?php elseif ($qKey !== '' && $q['status'] === 'answered'): ?><span class="clm-pill clm-good" data-draft-state="none"><?php echo e(t('contracts.vr_draft_none_pill')); ?></span><?php endif; ?>
                            <div><?php echo nl2br(e($q['question'])); ?></div></div>
                        <?php if ($qOld): ?><details class="clm-ask-fold"><summary class="clm-small"><?php echo e(t('contracts.ask_replaced_show')); ?></summary><?php endif; ?>
                        <?php if ($q['status'] === 'answered' && is_array($qa)): ?>
                        <div class="clm-ask-a">
                            <span class="clm-pill clm-basis-<?php echo e($qa['basis']); ?>" data-basis="<?php echo e($qa['basis']); ?>"><?php echo e(t('contracts.ask_basis_' . $qa['basis'])); ?></span>
                            <div class="clm-ask-text"><?php echo nl2br(e($qa['answer'])); ?></div>
                            <?php foreach ($qa['quotes'] as $qq): ?>
                            <div class="clm-quote<?php echo $qq['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $qq['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($qq['quote']); ?>&rdquo;<div class="clm-small"><?php echo e($qq['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($qq['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $qq['paragraphs']))); ?><?php endif; ?></div></div>
                            <?php endforeach; ?>
                            <?php if (!empty($qa['suggestions'])): $canApply = $clmAiOn && $clmCanUpload && (int)$q['version_id'] === (int)$clmVersions[0]['id'] && ($clmById[(int)$q['version_id']]['mime_type'] ?? '') !== ContractService::PDF; ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sugs" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="ai_apply">
                                <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                <div class="clm-small" style="font-weight:600; margin:8px 0 4px;"><?php echo e(t('contracts.sug_heading')); ?></div>
                                <?php foreach ($qa['suggestions'] as $si => $sg): $sgOk = $canApply && !empty($sg['applicable']) && empty($sg['applied_version']); ?>
                                <div class="clm-sug" data-suggestion="<?php echo (int)$si; ?>" data-applicable="<?php echo !empty($sg['applicable']) ? '1' : '0'; ?>">
                                    <?php $sgDraft = !empty($qa['draft']); ?>
                                    <?php if ($sgOk): ?><label class="clm-small"><input type="checkbox" name="suggestion[]" value="<?php echo (int)$si; ?>"<?php echo $sgDraft ? ' checked' : ''; ?>> <?php echo e(t('contracts.sug_pick')); ?></label><?php endif; ?>
                                    <?php if ($sgDraft && $sg['paragraph']): ?><span class="clm-small"><?php echo e(t('contracts.ai_paragraphs', (int)$sg['paragraph'])); ?></span><?php endif; ?>
                                    <?php if (!empty($sg['applied_version'])): ?><span class="clm-pill clm-good"><?php echo e(t('contracts.sug_applied', (int)$sg['applied_version'])); ?></span><?php endif; ?>
                                    <div class="clm-sug-grid">
                                        <div><div class="clm-small"><?php echo e(t(isset($sg['clause']) ? 'contracts.sug_new_clause' : ($sg['before'] === '' ? 'contracts.sug_new' : 'contracts.sug_before'))); ?></div><?php if (isset($sg['clause'])): ?><div data-clause-place><?php echo e($clmClausePlace((string)$sg['at'])); ?></div><?php else: ?><div class="clm-sug-before"><?php echo $sg['before'] === '' ? '&mdash;' : nl2br(e($sg['before'])); ?></div><?php endif; ?></div>
                                        <div><div class="clm-small"><?php echo e(t('contracts.sug_after')); ?></div><?php if ($sgOk && $sgDraft): ?><textarea class="clm-sug-after-edit" name="after[<?php echo (int)$si; ?>]" rows="4" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" style="width:100%;" aria-label="<?php echo e(t('contracts.sug_after')); ?>"><?php echo e($sg['after']); ?></textarea><?php else: ?><div class="clm-sug-after"><?php echo nl2br(e($sg['after_applied'] ?? $sg['after'])); ?></div><?php endif; ?></div>
                                    </div>
                                    <?php if ($sg['why'] !== ''): ?><div class="clm-small"><?php echo e($sg['why']); ?></div><?php endif; ?>
                                    <?php if (empty($sg['applicable'])): ?><div class="clm-small clm-sug-na"><?php echo e(t('contracts.sug_not_applicable')); ?></div><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <?php if ($canApply && array_filter($qa['suggestions'], fn($x) => !empty($x['applicable']) && empty($x['applied_version']))): ?>
                                <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.sug_apply', (int)$clmVersions[0]['version_no'] + 1)); ?></button>
                                <div class="clm-small"><?php echo e(t('contracts.sug_apply_help')); ?></div>
                                <?php elseif (!$canApply): ?><div class="clm-small"><?php echo e(t('contracts.sug_cannot_apply')); ?></div><?php endif; ?>
                            </form>
                            <?php endif; ?>
                            <?php if (!empty($qa['injection'])): ?><div class="clm-banner clm-banner-err clm-ask-inj"><?php echo e(t('contracts.ask_injection')); ?></div><?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="clm-banner clm-banner-err clm-ask-failed"><?php echo e(t($q['error'] ?: 'contracts.err_ai_failed')); ?></div>
                        <?php endif; ?>
                        <?php if ($qOld): ?></details><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!$clmAsk): ?><p class="clm-small" id="askNone"><?php echo e(t('contracts.ask_none', $askV)); ?></p><?php endif; ?>
                    <?php if ($clmAiOn): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="askForm" data-disable-on-submit data-ai-wait="<?php echo e(t('contracts.pg_asking')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ai_ask">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmAiVid; ?>">
                        <label for="askQuestion"><?php echo e(t('contracts.ask_label')); ?></label>
                        <textarea id="askQuestion" name="question" rows="3" maxlength="<?php echo ContractReviewService::ASK_MAX_CHARS; ?>" style="width:100%;"></textarea>
                        <div class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.ask_examples')); ?>
                            <?php foreach (['ask_ex1', 'ask_ex2', 'ask_ex3'] as $ex): ?>
                            <button type="button" class="clm-chip" data-set-field="question" data-set-value="<?php echo e(t('contracts.' . $ex)); ?>"><?php echo e(t('contracts.' . $ex)); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="clm-btn" id="askSubmit"><?php echo e(t('contracts.ask_submit', $askV)); ?></button>
                    </form>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:10px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                </div>
