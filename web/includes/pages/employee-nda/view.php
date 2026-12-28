<?php // Employee NDA: what the invited person sees. Page scope variables; see employee-nda.php.
if (!in_array($state, ['open', 'signed'], true)): ?>
        <div class="cp-card"><h2><?php echo e(t('nda.st_' . $state)); ?></h2><p><?php echo e(t('nda.st_' . $state . '_body')); ?></p></div>
<?php elseif ($step === 1): ?>
        <div class="cp-card" id="verifyCard">
            <h2><?php echo e(t('contract-portal.verify_heading')); ?></h2>
            <p><?php echo e(t('contract-portal.verify_intro', ContractPortalService::maskEmail($nda['email']))); ?></p>
            <form method="post" action="employee-nda.php" class="cp-row"><?php echo $hidden('send_code'); ?>
                <button type="submit" class="cp-btn<?php echo $nda['otp_hash'] !== null ? ' cp-btn-outline' : ''; ?>" id="sendCode"><?php echo e(t($nda['otp_hash'] !== null ? 'contract-portal.send_again' : 'contract-portal.send_code')); ?></button></form>
            <?php if ($nda['otp_hash'] !== null): ?>
            <form method="post" action="employee-nda.php" id="verifyForm"><?php echo $hidden('verify'); ?>
                <label for="code"><?php echo e(t('contract-portal.code_label')); ?></label>
                <input type="text" class="cp-code" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
                <div class="cp-row"><button type="submit" class="cp-btn" id="verifySubmit"><?php echo e(t('contract-portal.verify_btn')); ?></button></div></form>
            <?php endif; ?>
            <?php if (EmployeeNdaSignin::offered()): ?>
            <form method="post" action="employee-nda.php" id="ssoForm"><?php echo $hidden('sso'); ?><p class="cp-small"><?php echo e(t('employee-nda.sso_p')); ?></p>
                <button type="submit" class="cp-btn cp-btn-outline" id="ssoSubmit"><?php echo e(t('employee-nda.sso_btn')); ?></button></form>
            <?php endif; ?>
        </div>
<?php elseif ($state === 'signed'): ?>
        <div class="cp-card" id="signedCard"><h2><?php echo e(t('employee-nda.signed_h')); ?></h2><p><?php echo e(t('employee-nda.signed_p')); ?></p>
            <a class="cp-btn" id="ndaCopy" href="<?php echo e($self); ?>&amp;pdf=1"><?php echo e(t('employee-nda.signed_btn')); ?></a></div>
<?php else: ?>
        <ol class="cp-steps"><?php foreach ([1 => 'nda.step_verify', 2 => 'nda.step_details', 3 => 'employee-nda.step_read'] as $i => $k): ?><li<?php echo $i === $step ? ' aria-current="step"' : ''; ?>><?php echo e(t($k)); ?></li><?php endforeach; ?></ol>
        <?php if ($view['hold'] !== ''): ?>
        <div class="cp-card" id="holdCard"><h2><?php echo e(t('employee-nda.hold_' . $view['hold'])); ?></h2><p><?php echo e(t('employee-nda.hold_' . $view['hold'] . '_p')); ?></p></div>
        <?php endif; ?>
        <?php if ($step === 2): $val = fn(string $k): string => (string)($typed[$k] ?? ($k === 'work_state' ? $view['state'] : ($view['fields'][$k] ?? ''))); ?>
        <div class="cp-card" id="detailsCard">
            <h2><?php echo e(t('employee-nda.details_h')); ?></h2>
            <p><?php echo e(t('employee-nda.details_p', rtrim((string)$view['employer'], '.'))); ?></p>
            <form method="post" action="employee-nda.php" id="detailsForm"><?php echo $hidden('details'); ?>
                <label for="nd_email"><?php echo e(t('employee-nda.email')); ?></label><input type="text" id="nd_email" value="<?php echo e($view['email']); ?>" readonly>
                <?php foreach (EmployeeNdas::DETAILS as $k => [$max, $must]): ?>
                <label for="<?php echo $k; ?>"><?php echo e(t('employee-nda.' . $k)); ?></label>
                <input type="text" id="<?php echo $k; ?>" name="<?php echo $k; ?>" maxlength="<?php echo $max; ?>"<?php echo $must ? ' required autocomplete="name"' : ''; ?> value="<?php echo e($val($k)); ?>">
                <?php endforeach; ?>
                <label for="work_state"><?php echo e(t('employee-nda.work_state')); ?></label>
                <select id="work_state" name="work_state" required><option value=""><?php echo e(t('nda.choose')); ?></option>
                    <?php foreach (EmployeeNdaTemplates::STATES as $c => $n): ?><option value="<?php echo $c; ?>"<?php echo $val('work_state') === $c ? ' selected' : ''; ?>><?php echo e($n); ?></option><?php endforeach; ?></select>
                <p class="cp-small"><?php echo e(t('employee-nda.details_fine')); ?></p>
                <div class="cp-row"><button type="submit" class="cp-btn" id="detailsSubmit"><?php echo e(t('nda.details_btn')); ?></button></div></form>
        </div>
        <?php else: ?>
        <?php if ($text): ?>
        <div class="cp-card" id="readCard">
            <h2><?php echo e(t('nda.read_h')); ?></h2>
            <p><?php echo e(t('nda.read_p')); ?></p>
            <div class="cp-doc" id="ndaText" tabindex="0" role="region" aria-label="<?php echo e(t('nda.read_h')); ?>"><?php foreach ($text as $i => $p) echo '<p><span class="n">', $i + 1, '</span>', e($p), "</p>\n"; ?></div>
            <div class="cp-row"><a class="cp-btn cp-btn-outline" id="ndaDownload" href="<?php echo e($self); ?>&amp;pdf=1"><?php echo e(t('employee-nda.download')); ?></a>
                <?php if (!$waiting && !$view['custom']): ?><a id="ndaEdit" href="<?php echo e($self); ?>&amp;edit=1"><?php echo e(t('nda.change_details')); ?></a><?php endif; ?></div>
        </div>
        <?php endif; ?>
        <?php if (!$waiting): ?>
        <div class="cp-card" id="signCard">
            <h2><?php echo e(t('employee-nda.sign_h')); ?></h2><p><?php echo e(t('employee-nda.sign_p')); ?></p>
            <form method="post" action="employee-nda.php" id="signForm"><?php echo $hidden('sign'); ?>
                <input type="hidden" name="generation" value="<?php echo (int)$view['generation']; ?>"><input type="hidden" name="digest" value="<?php echo e($view['digest']); ?>">
                <div class="cp-note"><?php echo e(t('contract-sign.consent_text')); ?></div>
                <label class="cp-check" for="consent"><input type="checkbox" id="consent" name="consent" value="1"> <span><?php echo e(t('contract-sign.consent_check')); ?></span></label>
                <label class="cp-check" for="intent"><input type="checkbox" id="intent" name="intent" value="1"> <span><?php echo e(t('employee-nda.intent')); ?></span></label>
                <label for="typed"><?php echo e(t('contract-sign.typed_name')); ?> (<?php echo e((string)$view['fields']['employee_name']); ?>)</label>
                <input type="text" id="typed" name="typed" maxlength="100" autocomplete="off" required>
                <div class="cp-row"><button type="submit" class="cp-btn" id="signSubmit"><?php echo e(t('employee-nda.sign_btn')); ?></button></div></form>
        </div>
        <?php endif; endif; ?>
        <?php if ($talk): ?>
        <div class="cp-card" id="talkCard"><h2><?php echo e(t('employee-nda.talk_h')); ?></h2>
            <?php foreach ($talk as $m): ?><div class="cp-talk<?php echo $m['user_id'] !== null ? ' them' : ''; ?>"><strong><?php echo e($m['user_id'] !== null ? t('employee-nda.talk_them') : t('employee-nda.talk_you')); ?></strong> <span class="cp-small"><?php echo e(ContractService::localTime($m['created_at'])); ?></span><?php if ($m['quote'] !== ''): ?><br><span class="cp-small">&ldquo;<?php echo e(mb_strimwidth($m['quote'], 0, 200, '...')); ?>&rdquo;</span><?php endif; ?>

<?php echo e($m['body']); ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="cp-card">
            <?php if ($ndas->mayEdit($nda)): $since = $ndas->editSince($nda); ?>
            <details class="cp-more" id="proposeBox"><summary><?php echo e(t('nda.propose_h')); ?></summary><p><?php echo e(t('employee-nda.propose_p')); ?></p>
                <?php if ($since !== ''): ?><p class="cp-small"><?php echo e(t('contract-portal.edit_draft_at', ContractService::localTime($since))); ?></p><?php endif; ?>
                <a class="cp-btn cp-btn-outline" id="ndaEditor" href="employee-nda-edit.php?t=<?php echo e(rawurlencode($token)); ?>"><?php echo e(t($since !== '' ? 'contract-portal.edit_continue' : 'contract-portal.edit_open_redline')); ?></a></details>
            <?php endif; ?>
            <details class="cp-more" id="askBox"<?php echo $kept['op'] === 'ask' ? ' open' : ''; ?>><summary><?php echo e(t('nda.ask_h')); ?></summary><p><?php echo e(t('employee-nda.ask_p')); ?></p>
                <form method="post" action="employee-nda.php"><?php echo $hidden('ask'); ?><input type="hidden" name="generation" value="<?php echo (int)$view['generation']; ?>">
                    <?php if ($text && $view['mode'] !== 'sign' && $step === 3): ?>
                    <label for="paragraph"><?php echo e(t('employee-nda.about')); ?></label><select id="paragraph" name="paragraph"><option value=""><?php echo e(t('employee-nda.about_all')); ?></option>
                        <?php foreach ($text as $i => $p): ?><option value="<?php echo $i; ?>"><?php echo ($i + 1), ': ', e(mb_strimwidth($p, 0, 80, '...')); ?></option><?php endforeach; ?></select>
                    <?php endif; ?>
                    <label for="askBody"><?php echo e(t('nda.ask_label')); ?></label><textarea id="askBody" name="body" rows="4" maxlength="4000" required><?php echo $kept['op'] === 'ask' ? e($kept['text']) : ''; ?></textarea>
                    <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="askSubmit"><?php echo e(t('nda.ask_btn')); ?></button></div></form></details>
            <details class="cp-more" id="declineBox"<?php echo $kept['op'] === 'decline' ? ' open' : ''; ?>><summary><?php echo e(t('employee-nda.decline_h')); ?></summary><p><?php echo e(t('employee-nda.decline_p')); ?></p>
                <form method="post" action="employee-nda.php"><?php echo $hidden('decline'); ?><label for="reason"><?php echo e(t('nda.decline_label')); ?></label><input type="text" id="reason" name="reason" maxlength="1000" value="<?php echo $kept['op'] === 'decline' ? e($kept['text']) : ''; ?>">
                    <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="declineSubmit"><?php echo e(t('nda.decline_btn')); ?></button></div></form></details>
        </div>
<?php endif; ?>
