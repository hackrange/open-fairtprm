<?php // Legal contract page, card #finalReview. Page scope variables; see legal-contract.php. ?>
                <?php $frDone = in_array((string)$clm['status'], ['executed', 'expired', 'terminated'], true); // nothing left to review before signing ?>
                <div class="clm-card" id="finalReview">
                    <h2><?php echo e(t('contracts.fr_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.fr_help')); ?></p>
                    <?php if (!$clmAiOn): ?>
                    <p class="clm-small" id="frOff"><?php echo e(t('contracts.ai_not_configured')); ?></p>
                    <?php elseif ($clmAiCanRun && !$frDone): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="frRunForm" data-disable-on-submit data-ai-run="<?php echo e(t('contracts.pg_title_final', $frNewestNo)); ?>" data-ai-to="finalReview" style="margin-bottom:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="final_review">
                        <button type="submit" class="clm-btn" id="frRun"><?php echo e(t('contracts.fr_run', $frNewestNo)); ?></button>
                        <span class="clm-small"><?php echo e(t('contracts.fr_run_help')); ?></span>
                    </form>
                    <?php endif; ?>

                    <?php if ($clmPortalCan && $clmVersions && !$frDone && $clm['status'] !== 'ready_for_signature'): ?><p style="margin:0 0 12px;"><a class="clm-btn clm-btn-outline" href="#p_email" id="frSendVendor"><?php echo e(t('contracts.send_vendor')); ?></a> <span class="clm-small"><?php echo e(t('contracts.send_vendor_help')); ?></span></p><?php endif; ?>
                    <?php require __DIR__ . '/sign-as-is.php'; ?>

                    <?php if ($clmFr): $frRes = $clmFr['result'] ?? null; $frVno = (int)($clmById[(int)$clmFr['version_id']]['version_no'] ?? 0); ?>
                    <p class="clm-small" id="frMeta"><?php echo e(t('contracts.fr_meta', $frVno, $clmFr['requested_by_name'] ?: '-', ContractService::localTime($clmFr['created_at']), $clmFr['model'])); ?>
                        <?php if (!empty($frRes['clause_review_reused'])): ?> <?php echo e(t('contracts.fr_reused')); ?><?php endif; ?></p>
                    <?php if ((int)$clmFr['version_id'] !== $clmFrNewest): ?>
                    <div class="clm-banner clm-banner-sign" id="frStale"><?php echo e(t('contracts.fr_stale', $frVno, $frNewestNo)); ?></div>
                    <?php endif; ?>
                    <?php if ($clmFr['status'] === 'failed' || !$frRes): ?>
                    <div class="clm-banner clm-banner-err" id="frFailed"><?php echo e(t($clmFr['error'] ?: 'contracts.err_ai_failed')); ?></div>
                    <?php else: ?>
                    <div class="clm-banner <?php echo $frRes['verdict'] === 'ready' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="frVerdict" data-verdict="<?php echo e($frRes['verdict']); ?>">
                        <strong><?php echo e($frRes['verdict'] === 'ready' ? t('contracts.fr_ready', $frVno) : t('contracts.fr_not_ready', $frVno, (int)$frRes['blocking'])); ?></strong>
                        <?php if (empty($frRes['complete'])): ?><div id="frIncomplete"><?php echo e(t('contracts.fr_incomplete')); ?></div><?php endif; ?>
                        <?php if (!empty($frRes['prompt_leak'])): ?><div id="frLeak"><?php echo e(t('contracts.fr_leak')); ?></div><?php endif; ?>
                    </div>
                    <?php if ($frRes['summary'] !== ''): ?><div class="clm-ai-summary" id="frSummary"><?php echo nl2br(e($frRes['summary'])); ?></div><?php endif; ?>
                    <?php if ($frRes['items']): ?>
                    <h3 style="margin:16px 0 8px; font-size:15px; font-weight:600;"><?php echo e(t('contracts.fr_list_heading', count($frRes['items']))); ?></h3>
                    <table class="vendor-table clm-ai-table" id="frItems" style="box-shadow:none;">
                        <thead><tr><th>#</th><th><?php echo e(t('contracts.fr_col_item')); ?></th><th><?php echo e(t('contracts.ai_col_finding')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($frRes['items'] as $it): $itTitle = $it['title'] !== '' ? $it['title'] : t($it['code'] ?: 'contracts.fr_item'); ?>
                        <tr data-item="<?php echo e($it['id']); ?>" data-source="<?php echo e($it['source']); ?>" data-severity="<?php echo e($it['severity']); ?>" data-blocking="<?php echo !empty($it['blocking']) ? '1' : '0'; ?>">
                            <td style="white-space:nowrap;"><?php echo e($it['id']); ?></td>
                            <td style="min-width:170px;"><strong><?php echo e($itTitle); ?></strong>
                                <div><span class="clm-pill clm-risk-<?php echo e($it['severity']); ?>"><?php echo e(t('contracts.sev_' . $it['severity'])); ?></span>
                                    <?php if ($it['title'] !== '' && $it['code'] !== ''): ?><span class="clm-pill"><?php echo e(t($it['code'])); ?></span><?php endif; ?>
                                    <?php if (!empty($it['required'])): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.fr_required')); ?></span><?php endif; ?></div></td>
                            <td>
                                <?php if (!empty($it['was'])): ?><div class="clm-small" data-regression="1"><?php echo e(t('contracts.fr_was', (int)$it['was']['version'], t('contracts.ai_status_' . $it['was']['status']))); ?></div><?php endif; ?>
                                <?php if ($it['source'] === 'consistency' && !empty($it['quotes'])): ?>
                                    <?php foreach ($it['quotes'] as $q): ?>
                                    <div class="clm-quote<?php echo $q['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $q['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($q['quote']); ?>&rdquo;
                                        <div class="clm-small"><?php echo e($q['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($q['paragraph']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', (string)$q['paragraph'])); ?><?php endif; ?></div></div>
                                    <?php endforeach; ?>
                                <?php elseif ($it['quote'] !== ''): $qok = (bool)($it['quote_ok'] ?? $it['verified']); ?>
                                    <div class="clm-quote<?php echo $qok ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $qok ? '1' : '0'; ?>">&ldquo;<?php echo e($it['quote']); ?>&rdquo;
                                        <?php if (in_array($it['source'], ['clause', 'regression', 'issue'], true) || $it['paragraphs']): ?><div class="clm-small"><?php echo e($qok ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($it['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $it['paragraphs']))); ?><?php endif; ?></div><?php endif; ?></div>
                                <?php endif; ?>
                                <?php if ($it['detail'] !== ''): ?><div><?php echo e($it['source'] === 'injection' ? t('contracts.ai_where_' . $it['detail']) : $it['detail']); ?></div><?php endif; ?>
                                <?php if ($it['severity'] === 'high' && empty($it['blocking'])): ?><div class="clm-small"><?php echo e(t('contracts.fr_unverified_note')); ?></div><?php endif; ?>
                                <?php if ($it['source'] === 'open'): ?><div class="clm-small"><a href="<?php echo $it['code'] === 'contracts.final_comments' ? '#comments' : '#versions'; ?>"><?php echo e(t('contracts.fr_open_link')); ?></a></div><?php endif; ?>
                                <?php if (!empty($it['draftable']) && $frCanDraft && $clmFr['status'] === 'completed'): $frId = 'fr_' . (int)$clmFr['id'] . '_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$it['id']); ?>
                                <details class="clm-fr-draft" data-item="<?php echo e($it['id']); ?>" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t('contracts.fr_draft_summary')); ?></summary>
                                    <form data-ai-wait="<?php echo e(t('contracts.pg_drafting')); ?>" method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-fr-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="final_draft">
                                        <input type="hidden" name="final_id" value="<?php echo (int)$clmFr['id']; ?>">
                                        <input type="hidden" name="item" value="<?php echo e($it['id']); ?>">
                                        <label class="clm-small" for="<?php echo e($frId); ?>_text"><?php echo e(t('contracts.fr_draft_label')); ?></label>
                                        <textarea id="<?php echo e($frId); ?>_text" name="text" rows="4" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" required style="width:100%;"><?php echo e($it['fix'] !== '' ? $it['fix'] : ''); ?></textarea>
                                        <?php if ((int)$clmFr['version_id'] !== $clmFrNewest): ?><div class="clm-small"><?php echo e(t('contracts.sug_ins_newer', $frVno, $frNewestNo)); ?></div><?php endif; ?>
                                        <div style="margin-top:6px;"><button type="submit" class="clm-btn" data-fr-draft><?php echo e(t('contracts.draft_btn')); ?></button>
                                            <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="clm-small" id="frNoItems"><?php echo e(t('contracts.fr_no_items')); ?></p>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:10px 0 0;"><a href="legal-contract.php?id=<?php echo (int)$clmId; ?>&amp;ai=<?php echo (int)$clmFr['version_id']; ?>#aiReview"><?php echo e(t('contracts.fr_full_review')); ?></a></p>
                    <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="clm-small" id="frNone"><?php echo e($frDone ? t('contracts.fr_none_signed') : t('contracts.fr_none', $frNewestNo)); ?></p>
                    <?php endif; ?>
                </div>
