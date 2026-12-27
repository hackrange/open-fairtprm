<?php
// Vendor risk card: "Add to document" form for one protection ($pr). Page scope variables.
?>
                                <?php $std = ContractVendorRisk::clauseText($pr, $clmRiskSt['terms']); $sug = trim($pr['suggestion']); $sugIns = $sug !== '' && ContractReviewService::looksLikeInstruction($sug); $fid = 'vradd_' . preg_replace('/[^a-z0-9_]/', '', $pr['key']); ?>
                                <details class="clm-vr-add" id="<?php echo e($fid); ?>"><summary class="clm-btn clm-btn-outline"><?php echo e(t(!empty($pr['draft']) ? 'contracts.vr_add_again' : 'contracts.vr_add_btn')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-vr-add-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="protections_add">
                                        <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                                        <input type="hidden" name="clause" value="<?php echo e($pr['key']); ?>">
                                        <p class="clm-small"<?php if (!($clmRiskSt['terms']['us_known'] && $clmRiskSt['terms']['them_known'])) echo ' data-terms-unknown="1"'; ?>><?php echo e(t($clmRiskSt['terms']['us_known'] && $clmRiskSt['terms']['them_known'] ? 'contracts.vr_wording_help' : 'contracts.vr_wording_unknown', $clmRiskSt['terms']['us'], $clmRiskSt['terms']['them'])); ?></p>
                                        <?php if ($std === ''): ?><p class="clm-small"><?php echo e(t('contracts.vr_no_wording')); ?></p><?php endif; ?>
                                        <label><input type="radio" name="wording" value="standard"<?php echo ($std !== '' || $sug === '') ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_wording_standard')); ?></label>
                                        <textarea name="text_standard" rows="5" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" aria-label="<?php echo e(t('contracts.vr_wording_standard')); ?>"><?php echo e($std); ?></textarea>
                                        <?php if ($sug !== ''): ?>
                                        <label><input type="radio" name="wording" value="ai"<?php echo $sugIns ? ' data-instruction="1"' : ''; ?><?php echo $std === '' ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_wording_ai')); ?></label>
                                        <textarea name="text_ai" rows="4" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" aria-label="<?php echo e(t('contracts.vr_wording_ai')); ?>"><?php echo e($sug); ?></textarea>
                                        <?php endif; ?>
                                        <?php $inPlace = $pr['verified'] && $pr['quote'] !== ''; ?>
                                        <?php if ($inPlace): ?>
                                        <fieldset class="clm-vr-place"><legend class="clm-small"><?php echo e(t('contracts.vr_place')); ?></legend>
                                            <label><input type="radio" name="place" value="replace" checked> <?php echo e(t('contracts.vr_place_replace')); ?></label>
                                            <label><input type="radio" name="place" value="add"> <?php echo e(t('contracts.vr_place_add')); ?></label>
                                        </fieldset>
                                        <?php endif; ?>
                                        <div class="clm-vr-addopts">
                                        <label class="clm-small"><input type="checkbox" name="override" value="1"<?php echo ($pr['status'] === 'deviates' && !$inPlace) ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_override')); ?></label>
                                        <div><?php echo $clmRiskAfterOpts($fid . '_after'); ?></div>
                                        </div>
                                        <label for="<?php echo e($fid); ?>_cm"><?php echo e(t('contracts.vr_comment')); ?></label>
                                        <textarea id="<?php echo e($fid); ?>_cm" name="comment" rows="2" maxlength="2000" placeholder="<?php echo e(t('contracts.vr_comment_ph')); ?>"></textarea>
                                        <select name="comment_vis" aria-label="<?php echo e(t('contracts.vr_comment')); ?>"><option value="shared"><?php echo e(t('contracts.vr_comment_shared')); ?></option><option value="internal"><?php echo e(t('contracts.vr_comment_internal')); ?></option></select>
                                        <div style="margin-top:8px;"><button type="submit" class="clm-btn" name="draft" value="1" data-vr-draft data-ai-wait="<?php echo e(t('contracts.pg_drafting')); ?>"><?php echo e(t('contracts.draft_btn')); ?></button>
                                            <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                        <?php // The suggestion is directions to an editor: it can be drafted, not inserted (style.php swaps the two). ?>
                                        <?php if ($sugIns): ?><p class="clm-small" data-vr-instruction><?php echo e(t('contracts.err_text_instruction')); ?></p><?php endif; ?>
                                        <div style="margin-top:6px;"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" data-vr-insert><?php echo e(t('contracts.vr_add_submit')); ?></button></div>
                                    </form>
                                </details>
