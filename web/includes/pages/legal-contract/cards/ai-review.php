<?php // Legal contract page, card #aiReview. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="aiReview">
                    <h2><?php echo e(t('contracts.ai_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.ai_help')); ?></p>
                    <?php if (!$clmAiOn): ?>
                    <p class="clm-small" id="aiOff"><?php echo e(t('contracts.ai_not_configured')); ?></p>
                    <?php endif; ?>
                    <?php if ($clmVersions): ?>
                    <div class="clm-row" style="margin-bottom:12px;">
                        <form method="get" action="legal-contract.php#aiReview" class="clm-row">
                            <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                            <div><label for="ai_v"><?php echo e(t('contracts.ai_version')); ?></label>
                                <select id="ai_v" name="ai">
                                    <?php foreach ($clmVersions as $v): $lr = $clmAiLatest[(int)$v['id']] ?? null; ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $clmAiVid === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?><?php echo $lr ? ' (' . e(t('contracts.ai_reviewed')) . ')' : ''; ?></option><?php endforeach; ?>
                                </select></div>
                            <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ai_show')); ?></button>
                        </form>
                        <?php if ($clmAiCanRun): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="aiRunForm" data-disable-on-submit data-ai-run="<?php echo e(t('contracts.pg_title', (int)($clmById[$clmAiVid]['version_no'] ?? 0))); ?>" data-ai-to="aiReview">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="ai_review">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmAiVid; ?>">
                            <button type="submit" class="clm-btn" id="aiRun"><?php echo e(t('contracts.ai_run', (int)($clmById[$clmAiVid]['version_no'] ?? 0))); ?></button>
                            <span class="clm-small" id="aiRunHelp"><?php echo e(t('contracts.ai_run_help')); ?></span>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($clmReview): $rv = $clmReview; $res = $rv['result'] ?? null; ?>
                    <p class="clm-small" id="aiMeta"><?php echo e(t('contracts.ai_meta', (int)($clmById[(int)$rv['version_id']]['version_no'] ?? 0),
                        $rv['requested_by_name'] ?: '-', ContractService::localTime($rv['created_at']), $rv['model'])); ?>
                        <?php if (!empty($res['base_version_no'])): ?> <?php echo e(t('contracts.ai_meta_base', (int)$res['base_version_no'])); ?><?php endif; ?></p>
                    <?php if ($rv['status'] === 'failed'): ?>
                    <div class="clm-banner clm-banner-err" id="aiFailed"><?php echo e(t($rv['error'] ?: 'contracts.err_ai_failed')); ?></div>
                    <?php elseif ($res): ?>
                        <?php if ($res['injection']): ?>
                        <div class="clm-banner clm-banner-err" id="aiInjection"><strong><?php echo e(t('contracts.ai_injection', count($res['injection']))); ?></strong>
                            <ul style="margin:6px 0 0 18px; padding:0;"><?php foreach ($res['injection'] as $inj): ?><li><span class="clm-pill"><?php echo e(t('contracts.ai_where_' . $inj['where'])); ?></span> <?php echo e($inj['text']); ?></li><?php endforeach; ?></ul></div>
                        <?php endif; ?>
                        <?php if ($res['hidden_excluded']): ?>
                        <div class="clm-banner clm-banner-sign" id="aiHidden"><?php echo e(t('contracts.ai_hidden_excluded', count($res['hidden_excluded']))); ?></div>
                        <?php endif; ?>
                        <?php $clmNr = count($res['not_reviewed']['clauses'] ?? []) + count($res['not_reviewed']['changes'] ?? []); if ($clmNr || !empty($res['overview_failed'])): ?>
                        <div class="clm-banner clm-banner-sign" id="aiPartial"><?php echo e(t('contracts.ai_partial', $clmNr)); ?></div>
                    <?php endif; ?>
                    <?php if ((int)$rv['unverified_count'] > 0): ?>
                        <div class="clm-banner clm-banner-sign" id="aiUnverified"><?php echo e(t('contracts.ai_unverified', (int)$rv['unverified_count'])); ?></div>
                        <?php endif; ?>
                        <?php if ($res['summary'] !== ''): ?><div class="clm-ai-summary" id="aiSummary"><?php echo nl2br(e($res['summary'])); ?></div><?php endif; ?>

                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_playbook_heading')); ?></h3>
                        <table class="vendor-table clm-ai-table" id="aiClauses" style="box-shadow:none;">
                            <thead><tr><th><?php echo e(t('contracts.ai_col_clause')); ?></th><th><?php echo e(t('contracts.ai_col_result')); ?></th><th><?php echo e(t('contracts.ai_col_finding')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($res['clauses'] as $cl): $pb = $clmPlaybook[$cl['key']] ?? null; ?>
                            <tr data-clause="<?php echo e($cl['key']); ?>" data-status="<?php echo e($cl['status']); ?>">
                                <td style="min-width:150px;"><strong><?php echo e($pb['title'] ?? $cl['key']); ?></strong>
                                    <?php if ($pb): ?><div><span class="clm-pill clm-risk-<?php echo e($pb['severity']); ?>"><?php echo e(t('contracts.sev_' . $pb['severity'])); ?></span></div><?php endif; ?></td>
                                <td style="white-space:nowrap;"><span class="clm-pill clm-ai-<?php echo e($cl['status']); ?>"><?php echo e(t('contracts.ai_status_' . $cl['status'])); ?></span></td>
                                <td>
                                    <?php if ($cl['quote'] !== ''): ?>
                                    <div class="clm-quote<?php echo $cl['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $cl['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($cl['quote']); ?>&rdquo;
                                        <div class="clm-small"><?php echo e($cl['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($cl['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $cl['paragraphs']))); ?><?php endif; ?></div></div>
                                    <?php elseif (!$cl['verified']): ?>
                                    <div class="clm-quote clm-quote-bad" data-verified="0"><span class="clm-small"><?php echo e(t('contracts.ai_quote_none')); ?></span></div>
                                    <?php endif; ?>
                                    <?php if ($cl['analysis'] !== ''): ?><div><?php echo e($cl['analysis']); ?></div><?php endif; ?>
                                    <?php if ($cl['suggestion'] !== ''):
                                        $sgLatest = $clmVersions[0] ?? null;
                                        $sgCan = $clmLegalSide && $clmCanUpload && $sgLatest && $sgLatest['mime_type'] !== ContractService::PDF && $rv['status'] === 'completed';
                                        $sgFound = in_array($cl['status'], ['meets', 'fallback', 'deviates'], true) && $cl['verified'] && $cl['quote'] !== '';
                                        $sgId = 'sg_' . (int)$rv['id'] . '_' . preg_replace('/[^A-Za-z0-9_]/', '_', (string)$cl['key']); ?>
                                    <details class="clm-sug-ins" data-clause="<?php echo e($cl['key']); ?>" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t($sgCan ? 'contracts.sug_ins_summary' : 'contracts.ai_suggestion')); ?></summary>
                                        <?php if (!$sgCan): ?>
                                        <div class="clm-quote"><?php echo nl2br(e($cl['suggestion'])); ?></div>
                                        <?php else: ?>
                                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sug-form" data-disable-on-submit>
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="op" value="ai_insert">
                                            <input type="hidden" name="review_id" value="<?php echo (int)$rv['id']; ?>">
                                            <input type="hidden" name="clause" value="<?php echo e($cl['key']); ?>">
                                            <label class="clm-small" for="<?php echo e($sgId); ?>_text"><?php echo e(t('contracts.sug_ins_edit')); ?></label>
                                            <textarea id="<?php echo e($sgId); ?>_text" name="text" rows="5" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" required style="width:100%;"><?php echo e($cl['suggestion']); ?></textarea>
                                            <div class="clm-small" style="margin:4px 0;">
                                                <?php if ($sgFound): ?>
                                                <label><input type="radio" name="mode" value="replace" checked> <?php echo e(t('contracts.sug_ins_replace')); ?></label><br>
                                                <?php endif; ?>
                                                <label><input type="radio" name="mode" value="add"<?php echo $sgFound ? '' : ' checked'; ?>> <?php echo e(t('contracts.sug_ins_add')); ?></label>
                                            </div>
                                            <label class="clm-small" for="<?php echo e($sgId); ?>_comment"><?php echo e(t('contracts.sug_ins_comment')); ?></label>
                                            <textarea id="<?php echo e($sgId); ?>_comment" name="comment" rows="2" maxlength="2000" style="width:100%;"></textarea>
                                            <select name="comment_vis" aria-label="<?php echo e(t('contracts.sug_ins_comment')); ?>">
                                                <option value="shared"><?php echo e(t('contracts.vr_comment_shared')); ?></option>
                                                <option value="internal"><?php echo e(t('contracts.vr_comment_internal')); ?></option>
                                            </select>
                                            <?php if ((int)$rv['version_id'] !== (int)$sgLatest['id']): ?><div class="clm-small"><?php echo e(t('contracts.sug_ins_newer', (int)($clmById[(int)$rv['version_id']]['version_no'] ?? 0), (int)$sgLatest['version_no'])); ?></div><?php endif; ?>
                                            <div style="margin-top:6px;"><button type="submit" class="clm-btn" name="draft" value="1" data-sug-draft data-ai-wait="<?php echo e(t('contracts.pg_drafting')); ?>"><?php echo e(t('contracts.draft_btn')); ?></button>
                                                <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                            <?php if (ContractReviewService::looksLikeInstruction($cl['suggestion'])): ?>
                                            <p class="clm-small" data-sug-instruction style="margin:6px 0 0;"><?php echo e(t('contracts.err_text_instruction')); ?></p>
                                            <?php else: ?>
                                            <div style="margin-top:6px;"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" data-sug-insert><?php echo e(t('contracts.sug_ins_btn', (int)$sgLatest['version_no'])); ?></button>
                                                <span class="clm-small"><?php echo e(t('contracts.sug_ins_help')); ?></span></div>
                                            <?php endif; ?>
                                        </form>
                                        <?php endif; ?>
                                    </details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if ($res['changes']): ?>
                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_changes_heading', (int)($res['base_version_no'] ?? 0))); ?></h3>
                        <ul class="clm-ai-list" id="aiChanges">
                            <?php foreach ($res['changes'] as $ch): ?>
                            <li data-change="<?php echo e($ch['id']); ?>" data-risk="<?php echo e($ch['risk']); ?>">
                                <div style="margin-bottom:4px;">
                                    <span class="clm-pill <?php echo $ch['tracked'] ? '' : 'clm-warn'; ?>"><?php echo e($ch['tracked'] ? t('contracts.ai_tracked') : t('contracts.ai_untracked')); ?></span>
                                    <?php if (empty($ch['missing'])): ?>
                                    <span class="clm-pill clm-risk-<?php echo e($ch['risk']); ?>"><?php echo e(t('contracts.risk_' . $ch['risk'])); ?></span>
                                    <span class="clm-small"><?php echo e(t('contracts.favors_' . $ch['favors'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="clm-change" style="border-left-color:#cbd5e1; background:#f8fafc;"><?php echo clmSegs(TextDiff::words($ch['before'], $ch['after'])); ?></div>
                                <div><?php echo $ch['effect'] !== '' ? e($ch['effect']) : '<span class="clm-small">' . e(t('contracts.ai_not_explained')) . '</span>'; ?></div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>

                        <?php if ($res['other_issues']): ?>
                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_issues_heading')); ?></h3>
                        <ul class="clm-ai-list" id="aiIssues">
                            <?php foreach ($res['other_issues'] as $is): ?>
                            <li data-risk="<?php echo e($is['risk']); ?>"><span class="clm-pill clm-risk-<?php echo e($is['risk']); ?>"><?php echo e(t('contracts.risk_' . $is['risk'])); ?></span> <strong><?php echo e($is['title']); ?></strong>
                                <?php if ($is['quote'] !== ''): ?><div class="clm-quote<?php echo $is['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $is['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($is['quote']); ?>&rdquo;<div class="clm-small"><?php echo e($is['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?></div></div><?php endif; ?>
                                <div><?php echo e($is['issue']); ?></div></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                        <p class="clm-small" style="margin:14px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                    <?php endif; ?>
                    <?php elseif ($clmVersions): ?>
                    <p class="clm-small" id="aiNone"><?php echo e(t('contracts.ai_none', (int)($clmById[$clmAiVid]['version_no'] ?? 0))); ?></p>
                    <?php endif; ?>
                    <?php if ($clmLegalSide): ?><p class="clm-small" style="margin:10px 0 0;"><a href="legal-contract-playbook.php"><?php echo e(t('contracts.playbook_link')); ?></a></p><?php endif; ?>
                </div>
