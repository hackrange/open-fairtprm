<?php // Legal contract page, card #compare. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="compare">
                    <h2><?php echo e(t('contracts.compare_heading')); ?></h2>
                    <form method="get" action="legal-contract.php#compare" class="clm-row">
                        <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                        <div><label for="c_from"><?php echo e(t('contracts.compare_from')); ?></label><select id="c_from" name="from">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $cmpFrom === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <div><label for="c_to"><?php echo e(t('contracts.compare_to')); ?></label><select id="c_to" name="to">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $cmpTo === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.compare_btn')); ?></button>
                    </form>
                    <?php if ($clmCmp): ?>
                    <div style="margin:14px 0 8px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                        <a class="clm-btn clm-btn-outline" id="redlineDocx" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;redline=1&amp;from=<?php echo (int)$cmpFrom; ?>&amp;to=<?php echo (int)$cmpTo; ?>"><?php echo e(t('contracts.redline_download')); ?></a>
                        <span class="clm-small"><?php echo e($clmCmp['pdf'] ? t('contracts.compare_help_pdf') : ($clmOffice ? t('contracts.compare_help_office') : t('contracts.compare_help'))); ?></span>
                    </div>
                    <div class="clm-redline" id="redline">
                        <?php $nChanged = 0; foreach ($clmCmp['redline'] as $p):
                            $isChanged = $p['mark'] !== '=' || count(array_filter($p['segs'], fn($s) => $s[0] !== '=')) > 0;
                            if ($isChanged) $nChanged++;
                            $cls = $p['mark'] === '+' ? 'clm-p-add' : ($p['mark'] === '-' ? 'clm-p-del' : ($isChanged ? '' : 'clm-p-same')); ?>
                        <p class="<?php echo $cls; ?>"><?php echo clmSegs($p['segs']); ?></p>
                        <?php endforeach; ?>
                        <?php if ($nChanged === 0): ?><p class="clm-chain-ok"><?php echo e(t('contracts.compare_identical')); ?></p><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
