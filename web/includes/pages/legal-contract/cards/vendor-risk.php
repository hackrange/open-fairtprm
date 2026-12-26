<?php
// Legal contract page: vendor risk card (risks, required protections, add to document). Page scope variables.
?>
                <div class="clm-card" id="vendorRisk">
                    <h2><?php echo e(t('contracts.vr_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.vr_help')); ?></p>
                    <?php require __DIR__ . '/fair-figures.php'; ?>
                    <?php if (!$clmRisk): ?>
                    <p class="clm-small" id="vrNoVendor"><?php echo e(t('contracts.vr_no_vendor')); ?></p>
                    <?php elseif (!$clmRisk['factors']): ?>
                    <p class="clm-small" id="vrNone"><?php echo e(t('contracts.vr_none')); ?></p>
                    <?php else: ?>
                    <?php $vrOpenGaps = array_values(array_filter($clmRiskProt, fn($p) => ContractVendorRisk::isGap($p) && ($p['phase'] ?? 'todo') === 'todo')); ?>
                    <?php if ($vrOpenGaps): ?>
                    <div class="clm-banner clm-banner-err" id="vrGaps"><strong><?php echo e(t('contracts.vr_gaps', count($vrOpenGaps))); ?></strong>
                        <?php echo e(implode(', ', array_column($vrOpenGaps, 'title'))); ?></div>
                    <?php endif; ?>
                    <h3 style="margin:10px 0 0; font-size:14px;"><?php echo e(t('contracts.vr_concerns', count($clmRisk['factors']))); ?></h3>
                    <ul class="clm-vr-factors" id="vrFactors">
                        <?php foreach ($clmRisk['factors'] as $fk => $fv): ?>
                        <li data-factor="<?php echo e($fk); ?>"><strong><?php echo e(t('contracts.vr_f_' . $fk)); ?></strong>
                            <?php if ($fv['facts']): ?><span class="clm-small"><?php echo e(implode(' · ', $fv['facts'])); ?></span><?php endif; ?>
                            <?php if ($fv['note'] !== ''): ?><details><summary class="clm-small"><?php echo e(t('contracts.vr_note')); ?></summary><div class="clm-small"><?php echo nl2br(e($fv['note'])); ?></div></details><?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($clmRiskProt): ?>
                    <h3 style="margin:14px 0 4px; font-size:14px;"><?php echo e(t('contracts.vr_protect_heading')); ?></h3>
                    <p class="clm-small" style="margin-top:0;" id="vrProtectHelp"><?php
                        if ($clmRiskReview && $clmRiskSt['review_version_no'] === (int)$clmVersions[0]['version_no']) echo e(t('contracts.vr_protect_help', $clmRiskSt['review_version_no']));
                        elseif ($clmRiskReview) echo e(t('contracts.vr_protect_help_older', $clmRiskSt['review_version_no']));
                        elseif (!$clmAiOn) echo e(t('contracts.vr_protect_help_off'));
                        else echo e(t('contracts.vr_protect_help_none', (int)($clmVersions[0]['version_no'] ?? 0))); ?></p>
                    <?php if ($clmLegalSide && $clmCanUpload && $clmRiskNewest && $clmRiskNewest['mime_type'] === ContractService::PDF && $clmRiskAddable): ?>
                    <p class="clm-small" id="vrPdf"><?php echo e(t('contracts.vr_pdf')); ?></p>
                    <?php elseif ($clmRiskCanAdd && $clmRiskAddable): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="vrAddAll" class="clm-row" data-disable-on-submit style="margin:6px 0 10px; align-items:flex-end;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="protections_add">
                        <input type="hidden" name="mode" value="all">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                        <div><?php echo $clmRiskAfterOpts('vrAddAllAfter'); ?></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.vr_add_all', count($clmRiskAddable))); ?></button>
                        <p class="clm-small" style="flex-basis:100%; margin:4px 0 0;"><?php echo e(t('contracts.vr_add_all_help')); ?><?php if (!($clmRiskSt['terms']['us_known'] && $clmRiskSt['terms']['them_known'])): ?> <?php echo e(t('contracts.vr_wording_unknown', $clmRiskSt['terms']['us'], $clmRiskSt['terms']['them'])); ?><?php endif; ?></p>
                    </form>
                    <?php endif; ?>
                    <?php
                    $vrPhases = ['todo' => [], 'progress' => [], 'done' => []];
                    foreach ($clmRiskProt as $pr) $vrPhases[$pr['phase'] ?? 'todo'][] = $pr;
                    $vrDraftUrl = fn(array $d) => $d['edits'] > 0 && $clmDrafts ? '#aiDrafts' : 'legal-contract.php?id=' . (int)$clmId . '&ai=' . (int)$clmRiskNewest['id'] . '#aiq-' . (int)$d['question_id'];
                    ?>
                    <p class="clm-vr-progress" id="vrProgress"><?php echo e(t('contracts.vr_progress', count($vrPhases['todo']), count($vrPhases['progress']), count($vrPhases['done']))); ?></p>
                    <div id="vrProtections">
                    <?php foreach ($vrPhases as $phase => $rows): if (!$rows) continue; ?>
                    <details class="clm-vr-group" data-phase="<?php echo e($phase); ?>"<?php echo $phase === 'done' ? '' : ' open'; ?>>
                        <summary><?php echo e(t('contracts.vr_group_' . $phase, count($rows))); ?></summary>
                        <table class="vendor-table clm-ai-table" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.vr_col_protection')); ?></th><th><?php echo e(t('contracts.vr_col_because')); ?></th><th><?php echo e(t('contracts.vr_col_status')); ?></th><th><?php echo e(t('contracts.vr_col_include')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $pr): $gap = ContractVendorRisk::isGap($pr); $dr = $pr['draft'] ?? null; ?>
                        <tr data-clause="<?php echo e($pr['key']); ?>" data-status="<?php echo e($pr['status']); ?>" data-phase="<?php echo e($phase); ?>"<?php echo $gap ? ' class="clm-vr-gap"' : ''; ?>>
                            <td style="min-width:140px;"><strong><?php echo e($pr['title']); ?></strong>
                                <div><span class="clm-pill clm-risk-<?php echo e($pr['severity']); ?>"><?php echo e(t('contracts.sev_' . $pr['severity'])); ?></span></div></td>
                            <td class="clm-small"><?php echo e(implode(', ', array_map(fn($k) => t('contracts.vr_f_' . $k), $pr['because']))); ?></td>
                            <td style="min-width:140px;"><span class="clm-pill clm-ai-<?php echo e($pr['status']); ?>"><?php echo e($pr['status'] === 'not_checked' ? t('contracts.vr_status_not_checked') : ($pr['status'] === 'added' ? t('contracts.vr_status_added', $pr['added_in']) : t('contracts.ai_status_' . $pr['status']))); ?></span>
                                <?php if ($dr): ?>
                                <div class="clm-vr-draft" data-draft="<?php echo (int)$dr['question_id']; ?>" data-edits="<?php echo (int)$dr['edits']; ?>">
                                    <?php if ($dr['edits'] > 0): ?>
                                    <span class="clm-pill clm-warn"><?php echo e(t('contracts.vr_draft_pill')); ?></span>
                                    <div class="clm-small"><?php echo e(t('contracts.vr_draft_pending', (int)$dr['edits'], (int)$dr['version'])); ?></div>
                                    <a class="clm-small" href="<?php echo e($vrDraftUrl($dr)); ?>"><?php echo e(t('contracts.vr_draft_open')); ?></a>
                                    <?php else: ?>
                                    <span class="clm-pill clm-good"><?php echo e(t('contracts.vr_draft_none_pill')); ?></span>
                                    <div class="clm-small"><?php echo e(t('contracts.vr_draft_none', (int)$dr['version'])); ?></div>
                                    <a class="clm-small" href="<?php echo e($vrDraftUrl($dr)); ?>"><?php echo e(t('contracts.vr_draft_see')); ?></a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($pr['quote'] !== '' && !$gap): ?><div class="clm-quote<?php echo $pr['verified'] ? '' : ' clm-quote-bad'; ?>">&ldquo;<?php echo e(mb_strimwidth($pr['quote'], 0, 220, '...')); ?>&rdquo;<?php if (!$pr['verified']): ?><div class="clm-small"><?php echo e(t('contracts.ai_quote_bad')); ?></div><?php endif; ?></div><?php endif; ?>
                                <?php if ($pr['paragraphs']): ?><div class="clm-small"><?php echo e(t('contracts.ai_paragraphs', implode(', ', $pr['paragraphs']))); ?></div><?php endif; ?></td>
                            <td>
                                <?php if ($pr['status'] === 'added'): ?>
                                <span class="clm-small"><?php echo e(t('contracts.vr_added_help')); ?></span>
                                <?php elseif ($gap || $pr['status'] === 'not_checked' || $pr['status'] === 'not_applicable' || $pr['status'] === 'not_reviewed'): ?>
                                <div class="clm-vr-include"><strong><?php echo e(t('contracts.vr_include_label')); ?></strong> <?php echo e(ContractVendorRisk::guidance($pr['preferred'], $clmRiskSt['terms'])); ?></div>
                                <?php if (($gap && ($pr['analysis'] !== '' || $pr['suggestion'] !== '')) || $pr['fallback'] !== '' || $pr['red_line'] !== ''): ?>
                                <details class="clm-vr-more"><summary class="clm-small"><?php echo e(t('contracts.vr_details')); ?></summary>
                                    <?php if ($gap && $pr['analysis'] !== ''): ?><div class="clm-vr-analysis"><?php echo e($pr['analysis']); ?></div><?php endif; ?>
                                    <?php if ($gap && $pr['suggestion'] !== ''): ?><div class="clm-small" style="font-weight:600; margin-top:6px;"><?php echo e(t('contracts.ai_suggestion')); ?></div><div class="clm-quote"><?php echo nl2br(e($pr['suggestion'])); ?></div><?php endif; ?>
                                    <?php if ($pr['fallback'] !== ''): ?><div class="clm-vr-pos"><strong><?php echo e(t('contracts.pb_f_fallback')); ?>:</strong> <?php echo e(ContractVendorRisk::guidance($pr['fallback'], $clmRiskSt['terms'])); ?></div><?php endif; ?>
                                    <?php if ($pr['red_line'] !== ''): ?><div class="clm-vr-pos"><strong><?php echo e(t('contracts.pb_f_red_line')); ?>:</strong> <?php echo e(ContractVendorRisk::guidance($pr['red_line'], $clmRiskSt['terms'])); ?></div><?php endif; ?>
                                </details>
                                <?php endif; ?>
                                <?php if ($clmRiskCanAdd): require __DIR__ . '/vendor-risk-add.php'; endif; ?>
                                <?php else: ?>
                                <span class="clm-small"><?php echo e(t('contracts.vr_covered')); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        </table>
                    </details>
                    <?php endforeach; ?>
                    </div>
                    <?php if ($clmRiskReview && !$clmRiskGaps && !array_filter($clmRiskProt, fn($x) => !in_array($x['status'], ['meets', 'fallback'], true))): ?>
                    <div class="clm-banner clm-banner-ok" id="vrAllOk"><?php echo e(t('contracts.vr_all_ok')); ?></div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
