<?php // Employee NDAs: invitations, the list and the templates. Page scope variables; see employee-ndas.php.
require __DIR__ . '/head.php';
if (!$enCtx): ?>
                <div class="sa-card" id="emergency"><h2><?php echo e(t('employee-nda.emergency_h')); ?></h2><p><?php echo e(t('employee-nda.emergency_p', EmployeeNdaAccess::EMERGENCY_HOURS)); ?></p>
                    <form method="post" action="employee-ndas.php" class="sa-form"><?php echo $enHidden('emergency'); ?><label for="enReason"><?php echo e(t('nda.tpl_reason')); ?></label><textarea id="enReason" name="reason" rows="3" minlength="20" maxlength="1000" required></textarea>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('employee-nda.emergency_btn')); ?></button></p></form></div>
<?php return; endif;
$enPage = max(1, (int)($_GET['page'] ?? 1)); $enTotal = $enSvc->count($enCtx); $enList = $enSvc->listFor($enCtx, $enPage); $enPublished = $enTpl->published(); ?>
                <p class="sa-intro"><?php echo e(t('employee-nda.intro')); ?></p>
                <?php if (EmployeeNdaAccess::maySend($enCtx)): ?>
                <div class="sa-card" id="invite"><h2><?php echo e(t('employee-nda.invite_h')); ?></h2>
                    <?php if (!$enPublished): ?><p id="enNone"><?php echo e(t('employee-nda.none')); ?></p><?php endif; ?>
                    <?php foreach ($enPublished as $tp): $x = (int)$tp['id']; ?>
                    <details<?php echo count($enPublished) === 1 ? ' open' : ''; ?>><summary><?php echo e($tp['name'] . ', ' . $tp['employer'] . ' (' . implode(', ', array_slice($tp['states'], 0, 8)) . (count($tp['states']) > 8 ? ', ...' : '') . ')'); ?></summary>
                    <form method="post" action="employee-ndas.php" class="sa-form en-invite" data-template="<?php echo $x; ?>"><?php echo $enHidden('invite'); ?><input type="hidden" name="template_id" value="<?php echo $x; ?>">
                        <label for="enName<?php echo $x; ?>"><?php echo e(t('employee-nda.employee_name')); ?></label><input type="text" id="enName<?php echo $x; ?>" name="name" maxlength="100" required>
                        <label for="enEmail<?php echo $x; ?>"><?php echo e(t('employee-nda.email')); ?></label><input type="text" id="enEmail<?php echo $x; ?>" name="email" maxlength="254" required>
                        <label for="enTitle<?php echo $x; ?>"><?php echo e(t('employee-nda.job_title')); ?></label><input type="text" id="enTitle<?php echo $x; ?>" name="job_title" maxlength="100">
                        <label for="enDept<?php echo $x; ?>"><?php echo e(t('employee-nda.department')); ?></label><input type="text" id="enDept<?php echo $x; ?>" name="department" maxlength="100">
                        <?php $m = EmployeeNdas::modesOf($tp); echo $enModes('enMode' . $x, $m, in_array('comment', $m, true) ? 'comment' : 'sign'); ?>
                        <label class="sa-check" for="enSend<?php echo $x; ?>"><input type="checkbox" id="enSend<?php echo $x; ?>" name="send" value="1" checked> <span><?php echo e(t('nda.send_mail')); ?></span></label>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('nda.invite_btn')); ?></button></p></form></details>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="sa-card" id="requests"><h2><?php echo e(t('nda.all_h')); ?> <span class="sa-count"><?php echo $enTotal; ?></span></h2>
                    <?php if (!$enList): ?><p><?php echo e(t('nda.list_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table"><thead><tr><th><?php echo e(t('employee-nda.employee')); ?></th><th><?php echo e(t('nda.col_state')); ?></th><th><?php echo e(t('nda.col_sent')); ?></th><th></th></tr></thead><tbody>
                    <?php foreach ($enList as $r): $late = in_array($r['state'], EmployeeNdas::OPEN, true) && strtotime($r['expires_at'] . ' UTC') <= time(); $s = $late ? 'expired' : $r['state']; ?>
                        <tr data-nda="<?php echo (int)$r['id']; ?>" data-state="<?php echo e($s); ?>"><td><?php echo e($r['name']); ?><br><span class="sa-muted"><?php echo e($r['email']); ?></span></td>
                            <td><?php echo e($s === 'held' ? t('employee-nda.ls_' . $r['hold']) : t(in_array($s, ['signed'], true) ? 'employee-nda.ls_signed' : 'nda.ls_' . $s)); ?><br><span class="sa-muted"><?php echo e($r['work_state']); ?></span></td>
                            <td><?php echo e(ContractService::localTime($r['sent_at'])); ?></td><td><a class="clm-btn clm-btn-outline clm-btn-sm" href="employee-ndas.php?id=<?php echo (int)$r['id']; ?>"><?php echo e(t('employee-nda.open')); ?></a></td></tr>
                    <?php endforeach; ?></tbody></table></div><?php endif; ?>
                    <?php if ($enTotal > EmployeeNdas::PAGE): ?><p id="enPages"><?php if ($enPage > 1): ?><a class="clm-btn clm-btn-outline clm-btn-sm" href="employee-ndas.php?page=<?php echo $enPage - 1; ?>"><?php echo e(t('admin_activity-log.previous')); ?></a> <?php endif; ?>
                        <?php if ($enPage * EmployeeNdas::PAGE < $enTotal): ?><a class="clm-btn clm-btn-outline clm-btn-sm" id="enNext" href="employee-ndas.php?page=<?php echo $enPage + 1; ?>"><?php echo e(t('admin_activity-log.next')); ?></a><?php endif; ?></p><?php endif; ?>
                </div>
<?php require __DIR__ . '/templates.php'; ?>
