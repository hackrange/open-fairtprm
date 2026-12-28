<?php // Legal > Contracts > Templates: the page. Page scope variables; see legal-templates.php.
$ltHidden = fn(string $op, int $id = 0): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="op" value="' . e($op) . '">'
    . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');
$ltTypes = fn(string $list): string => $list === '' ? t('contracts.lib_all_types') : implode(', ', array_map(fn($x) => t('contracts.type_' . $x), explode(',', $list)));
$ltDates = function (string $id, string $now = 'us') { ?>
                            <label for="<?php echo e($id); ?>"><?php echo e(t('contracts.lib_dates')); ?></label>
                            <select id="<?php echo e($id); ?>" name="dates"><?php foreach (ContractTemplates::DATES as $k => $f): ?><option value="<?php echo e($k); ?>"<?php echo $k === $now ? ' selected' : ''; ?>><?php echo e(date($f, 1799150400)); ?></option><?php endforeach; ?></select>
<?php }; ?>
                <h1 class="page-title"><?php echo e(t('contracts.lib_heading')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.lib_intro')); ?></p>
                <?php if ($ltFlash): ?><div class="clm-banner <?php echo $ltFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="ltFlash" role="<?php echo $ltFlash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($ltFlash[1]); ?>"><?php echo e(t($ltFlash[1])); ?></div><?php endif; ?>
                <p id="ltWhat"><a class="clm-btn<?php echo $ltClauses ? ' clm-btn-outline' : ''; ?>" href="legal-templates.php"<?php echo $ltClauses ? '' : ' aria-current="page"'; ?>><?php echo e(t('contracts.lib_templates')); ?></a>
                    <a class="clm-btn<?php echo $ltClauses ? '' : ' clm-btn-outline'; ?>" href="legal-templates.php?what=clauses"<?php echo $ltClauses ? ' aria-current="page"' : ''; ?>><?php echo e(t('contracts.lib_clauses')); ?></a></p>
                <form method="get" action="legal-templates.php" class="cp-row" style="margin-bottom:14px;" role="search"><?php if ($ltClauses): ?><input type="hidden" name="what" value="clauses"><?php endif; ?>
                    <select name="type" id="ltType" aria-label="<?php echo e(t('contracts.lib_type')); ?>" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px;"><option value=""><?php echo e(t('contracts.lib_all_types')); ?></option>
                        <?php foreach (ContractService::TYPES as $x): ?><option value="<?php echo $x; ?>"<?php echo $x === $ltType ? ' selected' : ''; ?>><?php echo e(t('contracts.type_' . $x)); ?></option><?php endforeach; ?></select>
                    <input type="search" name="q" id="ltQ" value="<?php echo e($ltQ); ?>" maxlength="100" placeholder="<?php echo e(t('contracts.lib_search')); ?>" aria-label="<?php echo e(t('contracts.lib_search')); ?>" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; min-width:220px;">
                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_show')); ?></button></form>
                <?php if ($ltMay): ?>
                <div class="sa-card" id="ltAdd"><details><summary><strong><?php echo e(t($ltClauses ? 'contracts.lib_add_clause' : 'contracts.lib_add_template')); ?></strong></summary>
                    <form method="post" action="<?php echo e($ltUrl()); ?>" class="sa-form" id="ltAddForm"<?php echo $ltClauses ? '' : ' enctype="multipart/form-data"'; ?>><?php echo $ltHidden('add'); ?>
                        <?php if (!$ltClauses): ?><p class="sa-muted"><?php echo e(t('contracts.lib_fields_help')); ?> <code>{{<?php echo implode('}}</code> <code>{{', ContractTemplates::KNOWN); ?>}}</code></p><?php endif; ?>
                        <label for="ltName"><?php echo e(t($ltClauses ? 'contracts.lib_clause_name' : 'contracts.lib_name')); ?></label><input type="text" id="ltName" name="name" maxlength="150" required>
                        <?php if ($ltClauses): ?>
                        <label for="ltBody"><?php echo e(t('contracts.lib_body')); ?></label><textarea id="ltBody" name="body" rows="8" maxlength="<?php echo ContractClauses::BODY_MAX; ?>" required></textarea>
                        <label for="ltGuide"><?php echo e(t('contracts.lib_guidance')); ?></label><input type="text" id="ltGuide" name="guidance" maxlength="500">
                        <fieldset style="border:0; padding:0; margin:8px 0;"><legend style="font-size:inherit;"><?php echo e(t('contracts.lib_for_types')); ?></legend>
                            <?php foreach (ContractService::TYPES as $x): ?><label class="sa-check" for="ltT_<?php echo $x; ?>"><input type="checkbox" id="ltT_<?php echo $x; ?>" name="types[]" value="<?php echo $x; ?>"> <span><?php echo e(t('contracts.type_' . $x)); ?></span></label><?php endforeach; ?></fieldset>
                        <?php else: ?>
                        <label for="ltCType"><?php echo e(t('contracts.lib_type')); ?></label><select id="ltCType" name="contract_type"><?php foreach (ContractService::TYPES as $x): ?><option value="<?php echo $x; ?>"><?php echo e(t('contracts.type_' . $x)); ?></option><?php endforeach; ?></select>
                        <label for="ltFile"><?php echo e(t('contracts.lib_file')); ?></label><input type="file" id="ltFile" name="document" accept=".docx" required>
                        <?php $ltDates('ltDates'); endif; ?>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.lib_add_btn')); ?></button></p></form></details></div>
                <?php endif; ?>
                <div class="sa-card" id="ltList" data-total="<?php echo (int)$lt['total']; ?>">
                    <?php if (!$lt['rows']): ?><p style="margin:0;"><?php echo e(t($ltMay ? 'contracts.lib_none' : 'contracts.lib_none_published')); ?></p><?php endif; ?>
                    <?php foreach ($lt['rows'] as $r): $ltId = (int)$r['id']; $ltMine = (int)$r['created_by'] === (int)$clmCtx['uid']; ?>
                    <div class="sa-msg" data-text="<?php echo $ltId; ?>" data-status="<?php echo e($r['status']); ?>"><strong><?php echo e($r['name']); ?></strong> <?php echo e(t('nda.revision', (int)$r['revision'])); ?> &middot; <span class="lt-status"><?php echo e(t('contracts.lib_st_' . $r['status'])); ?></span>
                        <?php if (!$ltClauses): ?>&middot; <a href="legal-templates.php?file=<?php echo $ltId; ?>"><?php echo e(t('contracts.lib_open')); ?></a><?php endif; ?>
                        <br><span class="sa-muted"><?php echo e($ltTypes((string)($ltClauses ? $r['contract_types'] : $r['contract_type']))); ?> &middot; <?php echo e(t('contracts.lib_written', (string)($r['created_name'] ?? '-'), ContractService::localTime($r['created_at'])));
                            if ($r['published_at']) echo ' &middot; ' . e(t('contracts.lib_published_by', (string)($r['published_name'] ?? '-'), ContractService::localTime($r['published_at']))); ?></span>
                        <?php if ($r['close_reason'] !== ''): ?><br><span class="sa-muted"><?php echo e($r['close_reason']); ?></span><?php endif; ?>
                        <?php if ($ltClauses): if ($r['guidance'] !== ''): ?><br><em><?php echo e($r['guidance']); ?></em><?php endif; ?>
                        <details><summary><?php echo e(t('contracts.lib_read')); ?></summary><?php foreach (explode("\n", $r['body']) as $x): ?><p style="margin:6px 0;"><?php echo e($x); ?></p><?php endforeach; ?></details>
                        <?php elseif ($r['labels'] && $r['status'] === 'draft' && $ltMay && $ltMine): ?>
                        <form method="post" action="<?php echo e($ltUrl()); ?>" class="sa-form lt-labels"><?php echo $ltHidden('labels', $ltId); ?><p class="sa-muted"><?php echo e(t('contracts.lib_labels_help')); ?></p>
                            <?php foreach ($r['labels'] as $f => $l): ?><label for="ltL<?php echo $ltId . '_' . e($f); ?>"><code>{{<?php echo e($f); ?>}}</code></label><input type="text" id="ltL<?php echo $ltId . '_' . e($f); ?>" name="label[<?php echo e($f); ?>]" value="<?php echo e($l); ?>" maxlength="150" required><?php endforeach; ?>
                            <p><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.lib_labels_btn')); ?></button></p></form>
                        <?php elseif ($r['labels']): ?><br><span class="sa-muted"><?php echo e(t('contracts.lib_asks', implode(', ', $r['labels']))); ?></span><?php endif; ?>
                        <?php if ($ltMay && $r['status'] === 'draft' && $ltMine): ?><br><span class="sa-muted lt-second"><?php echo e(t('contracts.lib_second')); ?></span>
                        <?php elseif ($ltMay && $r['status'] === 'draft'): ?>
                        <form method="post" action="<?php echo e($ltUrl()); ?>" class="sa-form lt-publish"><?php echo $ltHidden('publish', $ltId); ?><input type="hidden" name="seen" value="<?php echo e($ltSvc::fingerprint($r)); ?>">
                            <label class="sa-check" for="ltOk<?php echo $ltId; ?>"><input type="checkbox" id="ltOk<?php echo $ltId; ?>" name="confirm" value="1" required> <span><?php echo e(t('contracts.lib_confirm')); ?></span></label>
                            <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.lib_publish')); ?></button></form><?php endif; ?>
                        <?php if ($ltMay && $r['status'] !== 'draft' && ($ltUses = $ltSvc->uses($clmCtx, $ltId))): ?>
                        <details class="lt-uses"><summary><?php echo e(t('contracts.lib_uses', count($ltUses) > 100 ? '100+' : (string)count($ltUses))); ?></summary><ul><?php foreach (array_slice($ltUses, 0, 100) as $u): ?><li><a href="legal-contract.php?id=<?php echo (int)$u['id']; ?>"><?php echo e($u['title']); ?></a> <span class="sa-muted"><?php echo e((string)$u['counterparty_name']); ?> &middot; <?php echo e(t('contracts.status_' . $u['status'])); ?></span></li><?php endforeach; ?></ul></details><?php endif; ?>
                        <?php if ($ltMay): ?>
                        <details class="lt-new"><summary><?php echo e(t('contracts.lib_new_rev')); ?></summary><form method="post" action="<?php echo e($ltUrl()); ?>" class="sa-form"<?php echo $ltClauses ? '' : ' enctype="multipart/form-data"'; ?>><?php echo $ltHidden('add'); ?><input type="hidden" name="based_on" value="<?php echo $ltId; ?>">
                            <?php if ($ltClauses): ?><label for="ltB<?php echo $ltId; ?>"><?php echo e(t('contracts.lib_body')); ?></label><textarea id="ltB<?php echo $ltId; ?>" name="body" rows="8" maxlength="<?php echo ContractClauses::BODY_MAX; ?>" required><?php echo e($r['body']); ?></textarea>
                            <label for="ltG<?php echo $ltId; ?>"><?php echo e(t('contracts.lib_guidance')); ?></label><input type="text" id="ltG<?php echo $ltId; ?>" name="guidance" maxlength="500" value="<?php echo e($r['guidance']); ?>">
                            <?php foreach (array_filter(explode(',', $r['contract_types'])) as $x): ?><input type="hidden" name="types[]" value="<?php echo e($x); ?>"><?php endforeach; ?>
                            <?php else: ?><label for="ltF<?php echo $ltId; ?>"><?php echo e(t('contracts.lib_file')); ?></label><input type="file" id="ltF<?php echo $ltId; ?>" name="document" accept=".docx" required><?php $ltDates('ltD' . $ltId, $r['date_format']); endif; ?>
                            <p><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.lib_add_btn')); ?></button></p></form></details>
                        <?php if ($r['status'] !== 'withdrawn'): ?>
                        <details class="lt-close"><summary><?php echo e(t('contracts.lib_stop')); ?></summary><form method="post" action="<?php echo e($ltUrl()); ?>" class="sa-form"><?php echo $ltHidden('close', $ltId); ?>
                            <?php if ($r['status'] === 'published'): ?><label class="sa-check" for="ltR<?php echo $ltId; ?>"><input type="radio" id="ltR<?php echo $ltId; ?>" name="how" value="retired" checked> <span><?php echo e(t('contracts.lib_retire')); ?></span></label><?php endif; ?>
                            <label class="sa-check" for="ltW<?php echo $ltId; ?>"><input type="radio" id="ltW<?php echo $ltId; ?>" name="how" value="withdrawn"<?php echo $r['status'] === 'published' ? '' : ' checked'; ?>> <span><?php echo e(t('contracts.lib_withdraw')); ?></span></label>
                            <label for="ltY<?php echo $ltId; ?>"><?php echo e(t('contracts.lib_reason')); ?></label><input type="text" id="ltY<?php echo $ltId; ?>" name="reason" maxlength="500">
                            <p><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.lib_stop')); ?></button></p></form></details><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($lt['pages'] > 1): ?><p class="sa-muted" id="ltPages"><?php echo e(t('contracts.ob_page', min($ltPage, $lt['pages']), $lt['pages'])); ?>
                        <?php if ($ltPage > 1): ?><a href="<?php echo e($ltUrl(['page' => $ltPage - 1])); ?>" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($ltPage < $lt['pages']): ?><a href="<?php echo e($ltUrl(['page' => $ltPage + 1])); ?>" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                </div>
