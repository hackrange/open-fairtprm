<?php // Vendor risk card: several clauses at once, added or drafted with the same settings (app/js/contract-clause-batch.js). Page scope variables; see legal-contract.php. ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="vrBatch" class="clm-vr-add-form clm-vb" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="clauses_batch">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                        <h4><?php echo e(t('contracts.ba_heading')); ?></h4>
                        <p class="clm-small"><?php echo e(t('contracts.ba_help')); ?><?php if (!($clmRiskSt['terms']['us_known'] && $clmRiskSt['terms']['them_known'])): ?> <?php echo e(t('contracts.vr_wording_unknown', $clmRiskSt['terms']['us'], $clmRiskSt['terms']['them'])); ?><?php endif; ?></p>
                        <div class="clm-vb-tools" hidden>
                            <button type="button" class="clm-btn clm-btn-outline clm-btn-sm" data-vb-pick="all"><?php echo e(t('contracts.ba_all')); ?></button>
                            <?php if (array_filter($clmRiskPick, fn($p) => $p['severity'] === 'high')): ?><button type="button" class="clm-btn clm-btn-outline clm-btn-sm" data-vb-pick="high"><?php echo e(t('contracts.ba_high')); ?></button><?php endif; ?>
                            <button type="button" class="clm-btn clm-btn-outline clm-btn-sm" data-vb-pick="none"><?php echo e(t('contracts.ba_clear')); ?></button>
                        </div>
                        <div class="clm-vb-list" role="group" aria-label="<?php echo e(t('contracts.ba_heading')); ?>">
                            <?php foreach ($clmRiskPick as $p): ?>
                            <label data-severity="<?php echo e($p['severity']); ?>"><input type="checkbox" name="pick[]" value="<?php echo e($p['key']); ?>"> <span><?php echo e($p['title']); ?></span>
                                <span class="clm-pill clm-risk-<?php echo e($p['severity']); ?>"><?php echo e(t('contracts.sev_' . $p['severity'])); ?></span>
                                <span class="clm-pill" data-vb-own hidden><?php echo e(t('contracts.ba_own')); ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <div class="clm-vb-opts">
                            <fieldset class="clm-vr-place"><legend class="clm-small"><?php echo e(t('contracts.ba_wording')); ?></legend>
                                <label><input type="radio" name="wording" value="standard" checked> <?php echo e(t('contracts.vr_wording_standard')); ?></label>
                                <?php $vbAi = count(array_filter($clmRiskPick, fn($p) => trim((string)$p['suggestion']) !== '')); ?><label><input type="radio" name="wording" value="ai"<?php echo $vbAi ? '' : ' disabled'; ?>> <?php echo e(t('contracts.vr_wording_ai')); ?></label>
                                <div class="clm-small"<?php echo $vbAi ? '' : ' data-vb-noai'; ?>><?php echo e($vbAi ? t('contracts.ba_ai_some', $vbAi, count($clmRiskPick)) : t('contracts.ba_ai_none')); ?></div>
                            </fieldset>
                            <fieldset class="clm-vr-place"><legend class="clm-small"><?php echo e(t('contracts.vr_place')); ?></legend>
                                <label><input type="radio" name="place" value="replace" checked> <?php echo e(t('contracts.ba_place_replace')); ?></label>
                                <label><input type="radio" name="place" value="add"> <?php echo e(t('contracts.vr_place_add')); ?></label>
                            </fieldset>
                            <div><?php echo $clmRiskAfterOpts('vb_after'); ?>
                                <label class="clm-small"><input type="checkbox" name="override" value="1"> <?php echo e(t('contracts.vr_override')); ?></label></div>
                            <div><label for="vb_cm"><?php echo e(t('contracts.ba_comment')); ?></label>
                                <textarea id="vb_cm" name="comment" rows="2" maxlength="2000" placeholder="<?php echo e(t('contracts.vr_comment_ph')); ?>"></textarea>
                                <select name="comment_vis" aria-label="<?php echo e(t('contracts.ba_comment')); ?>"><option value="shared"><?php echo e(t('contracts.vr_comment_shared')); ?></option><option value="internal"><?php echo e(t('contracts.vr_comment_internal')); ?></option></select></div>
                        </div>
                        <div class="clm-vb-go">
                            <button type="submit" class="clm-btn" data-ai-to="aiDrafts" data-vb-go="<?php echo e(t('contracts.ba_add_n', '{n}')); ?>"<?php if ($clmAiOn): ?> data-vb-draft="<?php echo e(t('contracts.ba_draft_n', '{n}')); ?>" data-vb-run="<?php echo e(t('contracts.ba_run_title')); ?>"<?php endif; ?>><?php echo e(t('contracts.ba_add')); ?></button>
                        </div>
                        <p class="clm-small" style="margin-bottom:0;"><?php echo e(t($clmAiOn ? 'contracts.ba_go_help' : 'contracts.ba_go_help_noai')); ?></p>
                    </form>
