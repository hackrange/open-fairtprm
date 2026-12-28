<?php // Legal > Contracts > Search by term: the page. Page scope variables; see contract-terms.php.
$tsKind = ContractTermsService::$TERMS[$ts['term']] ?? '';
$tsPages = max(1, (int)ceil(count($tsRes['rows']) / ContractTermSearch::PAGE));
$tsPage = is_string($_GET['page'] ?? null) && ctype_digit($_GET['page']) ? min($tsPages, max(1, (int)$_GET['page'])) : 1;
$tsBox = 'padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; max-width:100%;';
$tsField = fn(string $id, string $label, bool $on = true): string => '<div id="' . $id . 'Box"' . ($on ? '' : ' hidden') . '><label for="' . $id . '" style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">' . e($label) . '</label>';
// The search as it was understood, so that a figure read differently than meant is noticed.
$tsAsked = [t('contracts.tm_k_' . ($ts['term'] ?: 'incident_notice'))];
if ($ts['num'] !== null) $tsAsked[] = t('contracts.ts_op_' . $ts['op']) . ' ' . ContractTermSearch::show(['value_num' => $ts['num'], 'value_text' => '', 'unit' => $tsKind === 'money' ? $ts['currency'] : $tsKind]);
elseif ($tsKind === 'text' && $ts['value'] !== '') $tsAsked[] = '"' . $ts['value'] . '"';
if ($ts['who'] !== '') $tsAsked[] = t('contracts.tm_responsible') . ': ' . t('contracts.tm_resp_' . $ts['who']);
?>
                <h1 class="page-title"><?php echo e(t('contracts.ts_heading')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.ts_intro')); ?></p>
                <form method="get" action="contract-terms.php" id="tsForm" role="search" class="sa-card" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
                    <?php echo $tsField('tsTerm', t('contracts.tm_col_term')); ?><select id="tsTerm" name="term" required style="<?php echo $tsBox; ?>"><option value=""></option>
                        <?php foreach (ContractTermsService::$TERMS as $k => $u): ?><option value="<?php echo e($k); ?>" data-kind="<?php echo e($u); ?>"<?php echo $k === $ts['term'] ? ' selected' : ''; ?>><?php echo e(t('contracts.tm_k_' . $k)); ?></option><?php endforeach; ?></select></div>
                    <?php echo $tsField('tsOp', t('contracts.ts_condition'), $tsKind !== 'text'); ?><select id="tsOp" name="op" style="<?php echo $tsBox; ?>">
                        <?php foreach (ContractTermSearch::OPS as $o): ?><option value="<?php echo $o; ?>"<?php echo $o === $ts['op'] ? ' selected' : ''; ?>><?php echo e(t('contracts.ts_op_' . $o)); ?></option><?php endforeach; ?></select></div>
                    <?php echo $tsField('tsValue', t('contracts.ts_value'), $tsKind === 'text' || $ts['op'] !== 'any'); ?><input type="text" id="tsValue" name="value" value="<?php echo e($ts['value']); ?>" maxlength="100" size="14" style="<?php echo $tsBox; ?>"<?php if ($ts['err']) echo ' aria-invalid="true" aria-describedby="tsErr"'; ?>>
                        <?php foreach (['hours', 'days', 'percent'] as $u): ?><span data-unit="<?php echo $u; ?>"<?php echo $u === $tsKind ? '' : ' hidden'; ?>><?php echo e(t('contracts.tm_unit_' . $u)); ?></span><?php endforeach; ?></div>
                    <?php echo $tsField('tsCur', t('contracts.f_currency'), $tsKind === 'money' && $ts['op'] !== 'any'); ?><input type="text" id="tsCur" name="currency" value="<?php echo e($ts['currency'] ?: 'USD'); ?>" maxlength="3" size="4" style="<?php echo $tsBox; ?>"></div>
                    <?php echo $tsField('tsWho', t('contracts.tm_responsible')); ?><select id="tsWho" name="who" style="<?php echo $tsBox; ?>">
                        <?php foreach (ContractTermSearch::WHO as $w): ?><option value="<?php echo $w; ?>"<?php echo $w === $ts['who'] ? ' selected' : ''; ?>><?php echo e(t($w === '' ? 'contracts.ts_who_any' : 'contracts.tm_resp_' . $w)); ?></option><?php endforeach; ?></select></div>
                    <?php echo $tsField('tsType', t('contracts.f_type')); ?><select id="tsType" name="type" style="<?php echo $tsBox; ?>"><option value=""><?php echo e(t('contracts.lib_all_types')); ?></option>
                        <?php foreach (ContractService::TYPES as $x): ?><option value="<?php echo $x; ?>"<?php echo $x === $ts['type'] ? ' selected' : ''; ?>><?php echo e(t('contracts.type_' . $x)); ?></option><?php endforeach; ?></select></div>
                    <?php echo $tsField('tsQ', t('contracts.ts_q')); ?><input type="search" id="tsQ" name="q" value="<?php echo e($ts['q']); ?>" maxlength="100" style="<?php echo $tsBox; ?>"></div>
                    <label class="sa-check" for="tsEnded"><input type="checkbox" id="tsEnded" name="ended" value="1"<?php echo $ts['ended'] ? ' checked' : ''; ?>> <span><?php echo e(t('contracts.ts_ended')); ?></span></label>
                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.ts_search')); ?></button>
                </form>
                <?php if ($ts['err']): ?><div class="clm-banner clm-banner-err" id="tsErr" role="alert"><?php echo e(t($ts['err'])); ?></div>
                <?php elseif ($ts['term'] !== ''): ?>
                <p id="tsAsked"><strong><?php echo e(implode(' · ', $tsAsked)); ?></strong></p>
                <p id="tsLists"><?php foreach (ContractTermSearch::LISTS as $l): ?><a class="clm-btn<?php echo $l === $ts['list'] ? '' : ' clm-btn-outline'; ?>" data-list="<?php echo $l; ?>" data-n="<?php echo (int)$tsRes['counts'][$l]; ?>" href="<?php echo e($tsUrl(['list' => $l])); ?>"<?php echo $l === $ts['list'] ? ' aria-current="page"' : ''; ?>><?php echo e(t('contracts.ts_l_' . $l)); ?> (<?php echo (int)$tsRes['counts'][$l]; ?>)</a>
                    <?php endforeach; ?><a class="clm-btn clm-btn-outline" id="tsCsv" href="<?php echo e($tsUrl(['csv' => 1])); ?>">CSV</a></p>
                <div class="sa-card" id="tsList" data-list="<?php echo e($ts['list']); ?>">
                    <p class="sa-muted" style="margin-top:0;"><?php echo e(t('contracts.ts_h_' . $ts['list'])); ?></p>
                    <?php if (!$tsRes['rows']): ?><p style="margin:0;" id="tsNone"><?php echo e(t('contracts.ts_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.tk_col_contract')); ?></th><th><?php echo e(t('contracts.f_type')); ?></th><?php if ($ts['list'] !== 'missing'): ?><th><?php echo e(t('contracts.tm_col_value')); ?></th><th><?php echo e(t('contracts.tm_responsible')); ?></th><th><?php echo e(t('contracts.tm_col_source')); ?></th><?php endif; ?><?php if ($ts['list'] !== 'match'): ?><th><?php echo e(t('contracts.ts_look')); ?></th><?php endif; ?></tr></thead>
                        <tbody><?php foreach (array_slice($tsRes['rows'], ($tsPage - 1) * ContractTermSearch::PAGE, ContractTermSearch::PAGE) as $r): $tsS = $tsSaid($r); ?>
                        <tr data-contract="<?php echo (int)$r['id']; ?>" data-why="<?php echo e($r['why']); ?>">
                            <td><a href="legal-contract.php?id=<?php echo (int)$r['id']; ?>#terms"><strong><?php echo e($r['title']); ?></strong></a><br><span class="sa-muted"><?php echo e((string)$r['party']); ?></span></td>
                            <td><?php echo e(t('contracts.type_' . $r['contract_type'])); ?><?php if ($r['status'] !== 'executed'): ?><br><span class="sa-muted"><?php echo e(t('contracts.status_' . $r['status'])); ?></span><?php endif; ?></td>
                            <?php if ($ts['list'] !== 'missing'): ?>
                            <td><?php foreach ($tsS as $s): ?><div><strong><?php echo e(ContractTermSearch::show($s)); ?></strong></div><?php endforeach; ?></td>
                            <td><?php foreach ($tsS as $s): ?><div><?php echo e($tsWho($s)); ?></div><?php endforeach; ?></td>
                            <td><?php foreach ($tsS as $s): ?><div><?php if ((int)$s['contract_id'] === (int)$r['id']): echo e(t('contracts.tm_this_contract')); else: ?><a href="legal-contract.php?id=<?php echo (int)$s['contract_id']; ?>#terms"><?php echo e((string)$s['source_title']); ?></a><?php endif; ?>, <?php echo e((string)$s['source_locator']); ?>
                                <?php if ((string)$s['source_quote'] !== ''): ?><details><summary class="sa-muted"><?php echo e(t('contracts.tm_quote')); ?></summary><blockquote style="margin:4px 0; font-size:inherit;"><?php echo e($s['source_quote']); ?></blockquote></details><?php endif; ?></div><?php endforeach; ?></td>
                            <?php endif; ?>
                            <?php if ($ts['list'] !== 'match'): ?><td><?php echo e($tsWhy($r)); ?></td><?php endif; ?>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <?php if ($tsPages > 1): ?><p class="sa-muted" id="tsPages"><?php echo e(t('contracts.ob_page', $tsPage, $tsPages)); ?>
                        <?php if ($tsPage > 1): ?><a href="<?php echo e($tsUrl(['page' => $tsPage - 1])); ?>" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($tsPage < $tsPages): ?><a href="<?php echo e($tsUrl(['page' => $tsPage + 1])); ?>" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php if ($tsRes['other']): ?><p class="sa-muted" id="tsOther" data-n="<?php echo (int)$tsRes['other']; ?>"><?php echo e(t('contracts.ts_other', $tsRes['other'])); ?></p><?php endif; ?>
                <?php endif; ?>
