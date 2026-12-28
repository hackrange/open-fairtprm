<?php // Employee NDAs: templates and emergency access, for Employment Legal. Page scope variables; see employee-ndas.php.
if (!EmployeeNdaAccess::mayDecide($enCtx)) return;
$enAll = $enTpl->all();
$enStates = function (string $id): void { ?>
                        <fieldset style="border:0;padding:0;margin:10px 0;"><legend style="font-size:13px;font-weight:600;"><?php echo e(t('employee-nda.states')); ?></legend><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));">
                            <?php foreach (EmployeeNdaTemplates::STATES as $c => $n): ?><label class="sa-check" style="margin:2px 0;" for="<?php echo e($id . $c); ?>"><input type="checkbox" id="<?php echo e($id . $c); ?>" name="states[]" value="<?php echo $c; ?>"> <span><?php echo e($n); ?></span></label><?php endforeach; ?></div></fieldset>
<?php }; ?>
                <div class="sa-card" id="templates"><h2><?php echo e(t('nda.tpl_h')); ?></h2><p class="sa-muted"><?php echo e(t('nda.tpl_p')); ?></p><p class="clm-banner clm-banner-err" id="enCounsel"><?php echo e(t('employee-nda.counsel')); ?></p>
                    <?php foreach ($enAll as $tp): $x = (int)$tp['id']; ?>
                    <div class="sa-msg" data-template="<?php echo $x; ?>" data-status="<?php echo e($tp['status']); ?>"><strong><?php echo e($tp['name']); ?></strong> <?php echo e(t('nda.revision', (int)$tp['revision'])); ?> &middot; <?php echo e(t('nda.ts_' . $tp['status'])); ?>
                        &middot; <a href="employee-ndas.php?template=<?php echo $x; ?>"><?php echo e(t('nda.tpl_open')); ?></a>
                        <br><span class="sa-muted"><?php echo e(t('employee-nda.employer') . ': ' . $tp['employer']); ?><br><?php echo e(t('employee-nda.states') . ': ' . implode(', ', $tp['states'])); ?><br><?php echo e(t('employee-nda.mode') . ': ' . t('employee-nda.mode_' . $tp['mode'])); ?><?php if ($tp['close_reason'] !== ''): ?><br><?php echo e($tp['close_reason']); ?><?php endif; ?></span>
                        <?php if ($tp['status'] === 'draft' && (int)$tp['created_by'] === $enCtx['uid']): ?><br><span class="sa-muted"><?php echo e(t('employee-nda.second')); ?></span>
                        <?php elseif ($tp['status'] === 'draft'): ?>
                        <form method="post" action="employee-ndas.php" class="sa-form en-publish"><?php echo $enHidden('template_publish', $x); ?><input type="hidden" name="print" value="<?php echo e(EmployeeNdaTemplates::fingerprint($tp)); ?>">
                            <label class="sa-check" for="enOk<?php echo $x; ?>"><input type="checkbox" id="enOk<?php echo $x; ?>" name="reviewed" value="1" required> <span><?php echo e(t('employee-nda.reviewed', implode(', ', $tp['states']))); ?></span></label>
                            <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('nda.tpl_publish')); ?></button></form><?php endif; ?>
                        <?php if (in_array($tp['status'], ['published', 'retired'], true)): ?>
                        <details><summary><?php echo e(t('nda.tpl_stop')); ?></summary><form method="post" action="employee-ndas.php" class="sa-form en-close"><?php echo $enHidden('template_close', $x); ?>
                            <?php if ($tp['status'] === 'published'): ?><label class="sa-check" for="enR<?php echo $x; ?>"><input type="radio" id="enR<?php echo $x; ?>" name="how" value="retired" checked> <span><?php echo e(t('nda.tpl_retire')); ?></span></label><?php endif; ?>
                            <label class="sa-check" for="enW<?php echo $x; ?>"><input type="radio" id="enW<?php echo $x; ?>" name="how" value="withdrawn"<?php echo $tp['status'] === 'retired' ? ' checked' : ''; ?>> <span><?php echo e(t('nda.tpl_withdraw')); ?></span></label>
                            <label for="enWhy<?php echo $x; ?>"><?php echo e(t('nda.tpl_reason')); ?></label><input type="text" id="enWhy<?php echo $x; ?>" name="reason" maxlength="500">
                            <p><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('nda.tpl_stop')); ?></button></p></form></details><?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!array_filter($enAll, fn($x) => $x['name'] === EmployeeNdaText::NAME)): ?>
                    <details id="enDefaultBox"><summary><?php echo e(t('nda.default_h')); ?></summary><form method="post" action="employee-ndas.php" class="sa-form" id="enDefault"><?php echo $enHidden('template_default'); ?><p class="sa-muted"><?php echo e(t('employee-nda.default_p')); ?></p>
                        <label for="enEmployerD"><?php echo e(t('employee-nda.employer')); ?></label><input type="text" id="enEmployerD" name="employer" maxlength="200" required value="<?php echo e((string)getAppConfig('company_name', '')); ?>">
                        <?php $enStates('enSD'); echo $enModes('enModeD', EmployeeNdaTemplates::MODES, 'comment'); ?><p><button type="submit" class="clm-btn"><?php echo e(t('nda.default_btn')); ?></button></p></form></details><?php endif; ?>
                    <details id="enAddBox"><summary><?php echo e(t('nda.add_h')); ?></summary>
                    <form method="post" action="employee-ndas.php" enctype="multipart/form-data" class="sa-form" id="enAdd"><?php echo $enHidden('template_add'); ?>
                        <p class="sa-muted"><?php echo e(t('nda.add_p')); ?> <code>{{<?php echo implode('}}</code> <code>{{', array_keys(EmployeeNdaTemplates::FIELDS)); ?>}}</code></p>
                        <label for="enBased"><?php echo e(t('nda.based_on')); ?></label><select id="enBased" name="based_on"><option value="0"><?php echo e(t('nda.based_new')); ?></option><?php foreach ($enAll as $tp): ?><option value="<?php echo (int)$tp['id']; ?>"><?php echo e($tp['name'] . ' ' . t('nda.revision', (int)$tp['revision'])); ?></option><?php endforeach; ?></select>
                        <label for="enTName"><?php echo e(t('nda.tpl_name')); ?></label><input type="text" id="enTName" name="name" maxlength="150">
                        <label for="enFile"><?php echo e(t('nda.tpl_file')); ?></label><input type="file" id="enFile" name="document" accept=".docx" required>
                        <label for="enEmployerA"><?php echo e(t('employee-nda.employer')); ?></label><input type="text" id="enEmployerA" name="employer" maxlength="200" required value="<?php echo e((string)getAppConfig('company_name', '')); ?>">
                        <?php $enStates('enSA'); echo $enModes('enModeA', EmployeeNdaTemplates::MODES, 'comment'); ?>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('nda.add_btn')); ?></button></p></form></details>
                </div>
                <?php $enRun = $db->fetchAll("SELECT a.id, a.reason, a.until_at, u.full_name FROM employee_nda_access a JOIN users u ON u.id = a.user_id WHERE a.until_at > :n AND a.ended_at IS NULL", [':n' => gmdate('Y-m-d H:i:s')]);
                if ($enRun): ?><div class="sa-card" id="running"><h2><?php echo e(t('employee-nda.emergency_h')); ?></h2><?php foreach ($enRun as $a): ?>
                    <div class="sa-msg"><strong><?php echo e($a['full_name']); ?></strong> <?php echo e(ContractService::localTime($a['until_at'])); ?><br><?php echo e((string)(new Encryption())->decrypt($a['reason'])); ?>
                        <form method="post" action="employee-ndas.php"><?php echo $enHidden('emergency_end', (int)$a['id']); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('employee-nda.emergency_end')); ?></button></form></div><?php endforeach; ?></div><?php endif; ?>
