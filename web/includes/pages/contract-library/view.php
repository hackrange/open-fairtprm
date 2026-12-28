<?php // One contract and the library of approved texts: the page. Page scope variables; see contract-library.php.
$clUrl = fn(array $x = []): string => 'contract-library.php?' . http_build_query(array_filter($x + ['id' => $clId, 'q' => $clQ], fn($v) => $v !== '' && $v !== null));
$clCsrf = '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '">'; ?>
                <h1 class="page-title"><?php echo e(t($clStart ? 'contracts.lib_start_h' : 'contracts.lib_clause_h')); ?></h1>
                <p class="sa-intro"><a href="legal-contract.php?id=<?php echo $clId; ?>#versions" id="clBack">&larr; <?php echo e($clK['title']); ?></a> &middot; <?php echo e((string)$clK['counterparty_name']); ?> &middot; <?php echo e(t('contracts.type_' . $clK['contract_type'])); ?></p>
                <?php if ($clErr !== ''): ?><div class="clm-banner clm-banner-err" id="clErr" role="alert" data-key="<?php echo e($clErr); ?>"><?php echo e(t($clErr)); ?></div><?php endif; ?>
                <?php if ($clForm): $clT = (int)$clForm['template']['id']; $clMissing = array_keys($clForm['known'], '', true); ?>
                <div class="sa-card" id="clForm">
                    <h2><?php echo e($clForm['template']['name']); ?> <span class="sa-muted"><?php echo e(t('nda.revision', (int)$clForm['template']['revision'])); ?></span></h2>
                    <?php if ($clForm['known']): ?><p class="sa-muted"><?php echo e(t('contracts.lib_from_record')); ?></p>
                    <table class="sa-table" id="clKnown"><tbody><?php foreach ($clForm['known'] as $f => $x): ?><tr data-field="<?php echo e($f); ?>"><th scope="row"><?php echo e(t('contracts.lib_f_' . $f)); ?></th><td><?php echo $x === '' ? '<strong>' . e(t('contracts.lib_missing')) . '</strong>' : e($x); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
                    <?php if ($clMissing): ?><p id="clMissing"><?php echo e(t('contracts.lib_err_record')); ?> <a href="legal-contract.php?id=<?php echo $clId; ?>#details"><?php echo e(t('contracts.lib_to_details')); ?></a></p>
                    <?php else: ?>
                    <form method="post" action="<?php echo e($clUrl(['template' => $clT])); ?>" class="sa-form" id="clFill"><?php echo $clCsrf; ?><input type="hidden" name="op" value="preview">
                        <?php foreach ($clForm['own'] as $f => $l): ?><label for="clF_<?php echo e($f); ?>"><?php echo e($l); ?></label><input type="text" id="clF_<?php echo e($f); ?>" name="field[<?php echo e($f); ?>]" value="<?php echo e($clGiven[$f] ?? ''); ?>" maxlength="<?php echo ContractTemplates::VALUE_MAX; ?>" required><?php endforeach; ?>
                        <p><button type="submit" class="clm-btn<?php echo $clPreview ? ' clm-btn-outline' : ''; ?>"><?php echo e(t('contracts.lib_preview')); ?></button></p></form><?php endif; ?>
                </div>
                <?php if ($clPreview): ?>
                <div class="sa-card" id="clPreview"><h2><?php echo e(t('contracts.lib_preview_h')); ?></h2><p class="sa-muted"><?php echo e(t('contracts.lib_preview_p')); ?></p>
                    <div tabindex="0" role="region" aria-label="<?php echo e(t('contracts.lib_preview_h')); ?>" style="max-height:480px; overflow:auto; border:1px solid #d1d5db; border-radius:6px; padding:12px 16px;"><?php foreach ($clPreview[2] as $x): ?><p style="margin:6px 0;"><?php echo e($x); ?></p><?php endforeach; ?></div>
                    <form method="post" action="<?php echo e($clUrl(['template' => $clT])); ?>" class="sa-form" id="clStart" data-disable-on-submit><?php echo $clCsrf; ?><input type="hidden" name="op" value="start"><input type="hidden" name="seen" value="<?php echo e($clPreview[1]); ?>">
                        <?php foreach (array_intersect_key($clGiven, $clForm['own']) as $f => $x): ?><input type="hidden" name="field[<?php echo e($f); ?>]" value="<?php echo e($x); ?>"><?php endforeach; ?>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.lib_use')); ?></button></p></form></div><?php endif; ?>
                <p><a href="<?php echo e($clUrl()); ?>"><?php echo e(t('contracts.lib_other')); ?></a></p>
                <?php elseif (!$clList): ?>
                <div class="sa-card" id="clNothing"><p style="margin:0;"><?php echo e(t('contracts.lib_nothing')); ?></p></div>
                <?php else: ?>
                <p class="sa-muted"><?php echo e($clStart ? t('contracts.lib_start_p') : t('contracts.lib_clause_p', (int)$clTarget['version_no'])); ?></p>
                <form method="get" action="contract-library.php" class="cp-row" style="margin-bottom:14px;" role="search"><input type="hidden" name="id" value="<?php echo $clId; ?>">
                    <input type="search" name="q" id="clQ" value="<?php echo e($clQ); ?>" maxlength="100" placeholder="<?php echo e(t('contracts.lib_search')); ?>" aria-label="<?php echo e(t('contracts.lib_search')); ?>" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; min-width:220px;">
                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_show')); ?></button></form>
                <div class="sa-card" id="clList" data-total="<?php echo (int)$clList['total']; ?>">
                    <?php if (!$clList['rows']): ?><p style="margin:0;"><?php echo e(t($clStart ? 'contracts.lib_none_type' : 'contracts.lib_none_clause')); ?></p><?php endif; ?>
                    <?php foreach ($clList['rows'] as $r): $clR = (int)$r['id']; ?>
                    <div class="sa-msg" data-text="<?php echo $clR; ?>"><strong><?php echo e($r['name']); ?></strong> <span class="sa-muted"><?php echo e(t('nda.revision', (int)$r['revision'])); ?></span>
                        <?php if ($clStart): ?><p><a class="clm-btn clm-btn-sm" href="<?php echo e('contract-library.php?id=' . $clId . '&template=' . $clR); ?>"><?php echo e(t('contracts.lib_choose')); ?></a></p>
                        <?php else: ?><?php if ($r['guidance'] !== ''): ?><br><em><?php echo e($r['guidance']); ?></em><?php endif; ?>
                        <details><summary><?php echo e(t('contracts.lib_read')); ?></summary><?php foreach (explode("\n", $r['body']) as $x): ?><p style="margin:6px 0;"><?php echo e($x); ?></p><?php endforeach; ?>
                        <form method="post" action="<?php echo e($clUrl()); ?>" class="sa-form cl-insert" data-disable-on-submit><?php echo $clCsrf; ?><input type="hidden" name="op" value="clause"><input type="hidden" name="clause_id" value="<?php echo $clR; ?>"><input type="hidden" name="version_id" value="<?php echo (int)$clTarget['id']; ?>"><input type="hidden" name="seen" value="<?php echo e(ContractClauses::fingerprint($r)); ?>">
                            <label for="clA<?php echo $clR; ?>"><?php echo e(t('contracts.lib_place')); ?></label><input type="text" id="clA<?php echo $clR; ?>" name="after" inputmode="numeric" pattern="[0-9]{0,5}" maxlength="5" list="clPlaces" placeholder="<?php echo e(t('contracts.vr_after_auto')); ?>">
                            <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.lib_insert')); ?></button></p></form></details><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($clPlaces): ?><datalist id="clPlaces"><?php foreach ($clPlaces as $i => $x): ?><option value="<?php echo $i + 1; ?>"><?php echo e(mb_strimwidth(trim($x), 0, 80, '...')); ?></option><?php endforeach; ?></datalist><?php endif; ?>
                    <?php if ($clList['pages'] > 1): ?><p class="sa-muted" id="clPages"><?php echo e(t('contracts.ob_page', min($clPage, $clList['pages']), $clList['pages'])); ?>
                        <?php if ($clPage > 1): ?><a href="<?php echo e($clUrl(['page' => $clPage - 1])); ?>" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($clPage < $clList['pages']): ?><a href="<?php echo e($clUrl(['page' => $clPage + 1])); ?>" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                </div>
                <?php endif; ?>
