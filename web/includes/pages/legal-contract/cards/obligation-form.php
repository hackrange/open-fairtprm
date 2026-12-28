<?php
// Legal contract page: fields of an obligation, for a new one and for a change. Set before including: $ob (row or []),
// $obKey (makes the ids unique). Page scope variables; see legal-contract.php and cards/obligations.php.
$ov = fn(string $k, $d = ''): string => (string)($ob[$k] ?? $d);
$oi = 'ob' . $obKey . '_';
?>
            <div class="clm-grid" data-obligation-form>
                <div class="wide"><label for="<?php echo $oi; ?>title"><?php echo e(t('contracts.ob_f_title')); ?></label><input id="<?php echo $oi; ?>title" name="title" required maxlength="200" value="<?php echo e($ov('title')); ?>"></div>
                <div><label for="<?php echo $oi; ?>who"><?php echo e(t('contracts.ob_who')); ?></label><select id="<?php echo $oi; ?>who" name="who">
                    <?php foreach (['them', 'us'] as $x): ?><option value="<?php echo $x; ?>"<?php echo $ov('who', 'them') === $x ? ' selected' : ''; ?>><?php echo e(t('contracts.ob_who_' . $x)); ?></option><?php endforeach; ?></select></div>
                <div><label for="<?php echo $oi; ?>kind"><?php echo e(t('contracts.ob_f_kind')); ?></label><select id="<?php echo $oi; ?>kind" name="kind" data-ob-kind>
                    <?php foreach (ContractObligations::KINDS as $x): ?><option value="<?php echo $x; ?>"<?php echo $ov('kind', 'once') === $x ? ' selected' : ''; ?>><?php echo e(t('contracts.ob_kind_' . $x)); ?></option><?php endforeach; ?></select></div>
                <div data-ob-for="once repeat"><label for="<?php echo $oi; ?>first"><?php echo e(t('contracts.ob_f_first')); ?></label><input id="<?php echo $oi; ?>first" type="date" name="first_due" value="<?php echo e($ov('first_due')); ?>"></div>
                <div data-ob-for="repeat"><label for="<?php echo $oi; ?>every"><?php echo e(t('contracts.ob_f_every')); ?></label><input id="<?php echo $oi; ?>every" type="number" min="1" max="120" name="every_months" value="<?php echo e($ov('every_months', '12')); ?>"></div>
                <div data-ob-for="event"><label for="<?php echo $oi; ?>term"><?php echo e(t('contracts.ob_f_term')); ?></label><select id="<?php echo $oi; ?>term" name="term_key">
                    <option value=""><?php echo e(t('contracts.ob_f_term_none')); ?></option>
                    <?php foreach (array_keys(ContractObligations::TERMS) as $x): ?><option value="<?php echo $x; ?>"<?php echo $ov('term_key') === $x ? ' selected' : ''; ?>><?php echo e(t('contracts.tm_k_' . $x)); ?></option><?php endforeach; ?></select></div>
                <div data-ob-for="event"><label for="<?php echo $oi; ?>n"><?php echo e(t('contracts.ob_f_offset')); ?></label><div class="clm-row" style="gap:6px;">
                    <input id="<?php echo $oi; ?>n" type="number" min="0" max="87600" name="offset_n" value="<?php echo e($ov('offset_n')); ?>" style="max-width:110px;">
                    <select name="offset_unit" aria-label="<?php echo e(t('contracts.ob_f_unit')); ?>"><?php foreach (ContractObligationClock::UNITS as $x): ?><option value="<?php echo $x; ?>"<?php echo $ov('offset_unit', 'hours') === $x ? ' selected' : ''; ?>><?php echo e(t('contracts.ob_u_' . $x)); ?></option><?php endforeach; ?></select></div></div>
                <div><label for="<?php echo $oi; ?>owner"><?php echo e(t('contracts.ob_owner')); ?></label>
                    <?php $pp = ['id' => $oi . 'owner', 'name' => 'owner_id', 'role' => 'obligation', 'contract' => $clmId, 'value' => (int)$ov('owner_id'), 'label' => $ov('owner_name')]; require __DIR__ . '/../people-picker.php'; ?></div>
                <div><label for="<?php echo $oi; ?>backup"><?php echo e(t('contracts.ob_backup')); ?></label>
                    <?php $pp = ['id' => $oi . 'backup', 'name' => 'backup_id', 'role' => 'obligation', 'contract' => $clmId, 'value' => (int)$ov('backup_id'), 'label' => $ov('backup_name')]; require __DIR__ . '/../people-picker.php'; ?></div>
                <div><label for="<?php echo $oi; ?>rem"><?php echo e(t('contracts.ob_f_remind')); ?></label><input id="<?php echo $oi; ?>rem" type="number" min="0" max="<?php echo ContractObligations::REMIND_MAX; ?>" name="remind_days" value="<?php echo e($ov('remind_days', '14')); ?>"></div>
                <div><label for="<?php echo $oi; ?>loc"><?php echo e(t('contracts.tm_locator')); ?></label><input id="<?php echo $oi; ?>loc" name="source_locator" maxlength="120" value="<?php echo e($ov('source_locator')); ?>" placeholder="<?php echo e(t('contracts.tm_locator_ph')); ?>"></div>
                <div class="wide"><label for="<?php echo $oi; ?>quote"><?php echo e(t('contracts.tm_quote')); ?></label><textarea id="<?php echo $oi; ?>quote" name="source_quote" rows="2" maxlength="2000"><?php echo e($ov('source_quote')); ?></textarea></div>
                <div class="wide"><label style="font-weight:normal;"><input type="checkbox" name="proof_needed" value="1"<?php echo $ov('proof_needed', '1') === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.ob_f_proof')); ?></label>
                    <label style="font-weight:normal;"><input type="checkbox" name="survives_end" value="1"<?php echo $ov('survives_end', '0') === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.ob_f_survives')); ?></label></div>
            </div>
