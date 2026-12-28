<?php // Employee NDAs: one NDA. Page scope variables; see employee-ndas.php.
require __DIR__ . '/head.php';
$r = $enOne; $x = (int)$r['id']; $enOpen = in_array($r['state'], EmployeeNdas::OPEN, true); $enSends = EmployeeNdaAccess::maySend($enCtx); $enLegal = EmployeeNdaAccess::mayDecide($enCtx);
$enT = $enTpl->get((int)$r['template_id']);
$enBtn = fn(string $op, string $label, string $more = ''): string => '<form method="post" action="employee-ndas.php" style="display:inline;" class="en-' . $op . '">' . $enHidden($op, $x) . $more . '<button type="submit" class="clm-btn clm-btn-outline clm-btn-sm">' . e(t($label)) . '</button></form> '; ?>
                <p><a href="employee-ndas.php"><?php echo e(t('employee-nda.back')); ?></a></p>
                <div class="sa-card" id="one" data-state="<?php echo e($r['state']); ?>" data-hold="<?php echo e($r['hold']); ?>"><h2><?php echo e($r['name']); ?></h2>
                    <p><strong><?php echo e($r['state'] === 'held' ? t('employee-nda.ls_' . $r['hold']) : t($r['state'] === 'signed' ? 'employee-nda.ls_signed' : 'nda.ls_' . $r['state'])); ?></strong><br><?php echo e($r['email']); ?><br>
                        <span class="sa-muted"><?php echo e($enT['name'] . ' ' . t('nda.revision', (int)$enT['revision']) . ', ' . $enT['employer']); ?><?php if ($r['work_state'] !== ''): ?>, <?php echo e(EmployeeNdaTemplates::STATES[$r['work_state']] ?? $r['work_state']); ?><?php endif; ?><br><?php echo e(t('employee-nda.mode') . ': ' . t('employee-nda.mode_' . $r['mode'])); ?><?php if ($r['custom']): ?><br><?php echo e(t('employee-nda.custom')); ?><?php endif; ?></span></p>
                    <?php if ($enDiff = EmployeeNdas::changed($r)): ?><div id="enChanged"><strong><?php echo e(t('employee-nda.changed_h')); ?></strong><ul class="sa-signers"><?php foreach ($enDiff as $k => [$was, $is]): ?><li><?php echo e(t('employee-nda.' . $k)); ?>: <?php echo e($was !== '' ? $was : '-'); ?> &rarr; <?php echo e($is !== '' ? $is : '-'); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                    <?php if ($r['state'] === 'declined' && $enSends && ($w = $enSvc->closedReason($enCtx, $x)) !== ''): ?><div class="sa-msg" id="enWhy"><?php echo e($w); ?></div><?php endif; ?>
                    <?php if ($r['state'] === 'signed'): ?><p><a class="clm-btn" id="enCopy" href="employee-ndas.php?id=<?php echo $x; ?>&amp;copy=1"><?php echo e(t('employee-nda.signed_btn')); ?></a></p><?php endif; ?>
                    <?php if ($enSends): ?>
                        <?php if ($r['hold'] === 'details') echo $enBtn('confirm_details', 'employee-nda.confirm_details', '<input type="hidden" name="generation" value="' . (int)$r['generation'] . '">');
                        if ($enOpen || $r['state'] === 'signed') echo $enBtn('resend', 'nda.resend', '<input type="hidden" name="send" value="1">');
                        if ($enOpen) echo $enBtn('cancel', 'nda.cancel');
                        if ($enOpen && !in_array($r['hold'], ['question', 'change'], true) && ($enPub = $enTpl->published())): ?>
                    <details id="enAssign"><summary><?php echo e(t('employee-nda.assign')); ?></summary><form method="post" action="employee-ndas.php" class="sa-form"><?php echo $enHidden('assign', $x); ?><label for="enNew"><?php echo e(t('nda.tpl_h')); ?></label>
                        <select id="enNew" name="template_id"><?php foreach ($enPub as $tp): ?><option value="<?php echo (int)$tp['id']; ?>"><?php echo e($tp['name'] . ', ' . $tp['employer'] . ' (' . implode(', ', $tp['states']) . ')'); ?></option><?php endforeach; ?></select>
                        <p><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('employee-nda.assign')); ?></button></p></form></details>
                        <?php endif; endif; ?>
                </div>
                <?php if ($enCtx['legal'] || $enCtx['emergency']): $enTalk = $enSvc->messagesFor($enCtx, $x); $enProp = $enSvc->proposals($enCtx, $x); $enSeen = '<input type="hidden" name="seen" value="' . max([0, ...array_map(fn($m) => (int)$m['id'], $enTalk)]) . '">'; ?>
                <?php if ($enProp): ?><div class="sa-card" id="proposals"><h2><?php echo e(t('employee-nda.proposals_h')); ?></h2>
                    <?php foreach ($enProp as $v): $vid = (int)$v['id']; ?><div class="sa-msg" data-version="<?php echo $vid; ?>" data-status="<?php echo e($v['status']); ?>"><?php echo e(ContractService::localTime($v['created_at'])); ?> &middot; <?php echo e(t('employee-nda.vs_' . $v['status'])); ?> &middot; <a href="employee-ndas.php?id=<?php echo $x; ?>&amp;proposal=<?php echo $vid; ?>"><?php echo e(t('nda.tpl_open')); ?></a>
                        <?php if ($v['status'] === 'sent'): $enDoc = $enSvc->proposal($enCtx, $x, $vid); $enRev = ContractDocx::listRevisions($enDoc); ?>
                        <ol class="en-changes"><?php foreach ($enRev['groups'] as $g): ?><li><?php if ($g['removed'] !== ''): ?><del><?php echo e($g['removed']); ?></del> <?php endif; ?><?php if ($g['added'] !== ''): ?><ins><?php echo e($g['added']); ?></ins><?php endif; ?><br><span class="sa-muted"><?php echo e(mb_strimwidth($g['paragraph'], 0, 300, '...')); ?></span></li><?php endforeach; ?></ol>
                        <?php if (array_filter($enRev['groups'], fn($g) => max(mb_strlen($g['added']), mb_strlen($g['removed'])) >= ContractReviewService::EDIT_MAX)): ?><p class="clm-banner clm-banner-err" id="enLong"><?php echo e(t('employee-nda.long_change')); ?></p><?php endif; ?>
                        <?php if ($enRev['other']): ?><p class="clm-banner clm-banner-err"><?php echo e(t('employee-nda.other_changes', (int)$enRev['other'])); ?></p><?php endif; ?>
                        <?php foreach (ContractDocx::listComments($enDoc) as $cm): ?><div class="sa-msg"><?php echo e($cm['text']); ?></div><?php endforeach; ?>
                        <?php if ($enLegal && $r['hold'] === 'change'): ?>
                        <form method="post" action="employee-ndas.php" enctype="multipart/form-data" class="sa-form" id="enDecide"><?php echo $enHidden('decide', $x), $enSeen; ?><input type="hidden" name="version" value="<?php echo $vid; ?>"><input type="hidden" name="sha" value="<?php echo e($v['sha256']); ?>">
                            <?php foreach (['refused', 'accepted', 'replaced'] as $h): ?><label class="sa-check" for="enHow_<?php echo $h; ?>"><input type="radio" id="enHow_<?php echo $h; ?>" name="how" value="<?php echo $h; ?>"<?php echo $h === 'refused' ? ' checked' : ''; ?>> <span><?php echo e(t('employee-nda.how_' . $h)); ?></span></label><?php endforeach; ?>
                            <label for="enReplace"><?php echo e(t('employee-nda.replace_file')); ?></label><input type="file" id="enReplace" name="document" accept=".docx"> <a href="employee-ndas.php?id=<?php echo $x; ?>&amp;current=1"><?php echo e(t('employee-nda.current')); ?></a>
                            <label class="sa-check" for="enSure"><input type="checkbox" id="enSure" name="confirm" value="1"> <span><?php echo e(t('employee-nda.decide_sure')); ?></span></label>
                            <p><button type="submit" class="clm-btn"><?php echo e(t('employee-nda.decide_btn')); ?></button></p></form><?php endif; endif; ?></div><?php endforeach; ?></div><?php endif; ?>
                <div class="sa-card" id="talk"><h2><?php echo e(t('employee-nda.talk_h')); ?></h2><p class="sa-muted"><?php echo e(t('employee-nda.talk_p')); ?></p>
                    <?php foreach ($enTalk as $m): ?><div class="sa-msg" data-audience="<?php echo e($m['audience']); ?>"><strong><?php echo e($m['user_id'] === null ? $r['name'] : (string)$m['full_name']); ?></strong> <span class="sa-muted"><?php echo e(ContractService::localTime($m['created_at'])); ?> &middot; <?php echo e(t('employee-nda.aud_' . $m['audience'])); ?></span>
                        <?php if ($m['quote'] !== ''): ?><br><span class="sa-muted">&ldquo;<?php echo e($m['quote']); ?>&rdquo;</span><?php endif; ?><br><span style="white-space:pre-wrap;"><?php echo e($m['body']); ?></span></div><?php endforeach; ?>
                    <?php if ($enLegal): ?>
                    <?php if ($enOpen): ?><form method="post" action="employee-ndas.php" class="sa-form" id="enAnswer"><?php echo $enHidden('answer', $x); ?><label for="enBody"><?php echo e(t('employee-nda.answer', $r['name'])); ?></label><textarea id="enBody" name="body" rows="3" maxlength="4000" required></textarea>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('employee-nda.answer_btn')); ?></button></p></form><?php endif; ?>
                    <?php if ($r['hold'] === 'question') echo $enBtn('close_question', 'employee-nda.close_question', $enSeen); ?>
                    <details id="enNoteBox"><summary><?php echo e(t('employee-nda.note')); ?></summary><form method="post" action="employee-ndas.php" class="sa-form" id="enNote"><?php echo $enHidden('note', $x); ?><label for="enNoteBody"><?php echo e(t('employee-nda.note_p')); ?></label><textarea id="enNoteBody" name="body" rows="3" maxlength="4000" required></textarea>
                        <p><button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('employee-nda.note_btn')); ?></button></p></form></details><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="sa-card" id="history"><h2><?php echo e(t('employee-nda.history_h')); ?></h2><?php $enHist = $enSvc->history($enCtx, $x); ?>
                    <?php if (!$enHist['ok']): ?><p class="clm-banner clm-banner-err" id="enBroken"><?php echo e(t('employee-nda.history_broken')); ?></p><?php endif; ?>
                    <ul class="sa-signers"><?php foreach ($enHist['events'] as $ev): ?><li><?php echo e(ContractService::localTime($ev['created_at'])); ?> &middot; <?php echo e(t('employee-nda.ev_' . $ev['event'])); ?> &middot; <?php echo e($ev['user_id'] === null ? t('employee-nda.employee') : $ev['actor']); ?></li><?php endforeach; ?></ul></div>
