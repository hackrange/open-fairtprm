<?php
// Legal contract page: fields of a service credit rule, for a new one and for a change. Set before including: $sl (row or
// []), $slKey (makes the ids unique). Page scope variables; see legal-contract.php and cards/service-credits.php.
$sv = fn(string $k, $d = ''): string => (string)($sl[$k] ?? $d);
$si = 'sl' . $slKey . '_';
$sp = fn(string $k): string => isset($sl[$k]) ? ContractSla::pct((int)$sl[$k]) : '';
// An amount as it is typed: '1234.50', without the currency.
$sm = fn(string $k): string => isset($sl[$k]) ? str_replace(',', '', strtok(ContractSla::money((int)$sl[$k], $sl['currency']), ' ')) : '';
$st = json_decode($sv('tiers', '[]'), true) ?: [];
$slField = function (string $id, string $name, string $label, string $value, string $attr = '') use ($si): void {
    echo '<div><label for="', $si, $id, '">', e(t($label)), '</label><input id="', $si, $id, '" name="', $name, '" value="', e($value), '" ', $attr, '></div>';
};
?>
            <div class="clm-grid" data-sla-form>
                <div class="wide"><label for="<?php echo $si; ?>title"><?php echo e(t('contracts.sl_f_title')); ?></label><input id="<?php echo $si; ?>title" name="title" required maxlength="200" value="<?php echo e($sv('title')); ?>"></div>
                <?php $slField('target', 'target', 'contracts.sl_f_target', $sp('target'), 'required inputmode="decimal" maxlength="8" placeholder="99.9"'); ?>
                <?php $slField('claim', 'claim_days', 'contracts.sl_f_claim_days', $sv('claim_days'), 'type="number" min="1" max="730"'); ?>
                <?php $slField('fee', 'fee', 'contracts.sl_f_fee', $sm('fee_minor'), 'inputmode="decimal" maxlength="20" placeholder="40000.00"'); ?>
                <?php $slField('cur', 'currency', 'contracts.sl_f_currency', $sv('currency', 'USD'), 'required maxlength="3" pattern="[A-Za-z]{3}"'); ?>
                <div><label for="<?php echo $si; ?>per"><?php echo e(t('contracts.sl_f_fee_months')); ?></label><select id="<?php echo $si; ?>per" name="fee_months">
                    <?php foreach (ContractSla::FEE_MONTHS as $x): ?><option value="<?php echo $x; ?>"<?php echo $sv('fee_months', '1') === (string)$x ? ' selected' : ''; ?>><?php echo e(t('contracts.sl_per_' . $x)); ?></option><?php endforeach; ?></select></div>
                <div class="wide"><span class="clm-small"><?php echo e(t('contracts.sl_f_tiers')); ?></span>
                    <?php for ($x = 0; $x < min(ContractSla::TIERS_MAX, max(3, count($st) + 1)); $x++): ?>
                    <div class="clm-row" style="gap:6px; margin-top:4px;"><input name="below[]" inputmode="decimal" maxlength="8" style="max-width:130px;" aria-label="<?php echo e(t('contracts.sl_f_below', $x + 1)); ?>" placeholder="<?php echo e(t('contracts.sl_below')); ?>" value="<?php echo isset($st[$x]) ? e(ContractSla::pct((int)$st[$x][0])) : ''; ?>">
                        <input name="credit[]" inputmode="decimal" maxlength="8" style="max-width:130px;" aria-label="<?php echo e(t('contracts.sl_f_credit', $x + 1)); ?>" placeholder="<?php echo e(t('contracts.sl_credit_pct')); ?>" value="<?php echo isset($st[$x]) ? e(ContractSla::pct((int)$st[$x][1])) : ''; ?>"></div>
                    <?php endfor; ?></div>
                <?php $slField('capm', 'cap_month', 'contracts.sl_f_cap_month', $sp('cap_month'), 'inputmode="decimal" maxlength="8"'); ?>
                <?php $slField('capy', 'cap_year', 'contracts.sl_f_cap_year', $sm('cap_year'), 'inputmode="decimal" maxlength="20"'); ?>
                <?php $slField('first', 'first_month', !empty($sl['id']) ? 'contracts.sl_f_from' : 'contracts.sl_f_first', !empty($sl['id']) && $sv('status') === 'confirmed' ? '' : $sv('first_month'), 'type="month" required min="2000-01" max="2099-12" placeholder="2027-01" pattern="20[0-9][0-9]-[0-9][0-9]"'); ?>
                <?php $slField('last', 'last_month', 'contracts.sl_f_last', $sv('last_month'), 'type="month" min="2000-01" max="2099-12" placeholder="2027-12" pattern="20[0-9][0-9]-[0-9][0-9]"'); ?>
                <?php $slField('zone', 'zone', 'contracts.sl_f_zone', $sv('zone', 'UTC'), 'required maxlength="64" list="slZones"'); ?>
                <div><label for="<?php echo $si; ?>rn"><?php echo e(t('contracts.sl_f_repeat')); ?></label><div class="clm-row" style="gap:6px;">
                    <input id="<?php echo $si; ?>rn" name="repeat_n" type="number" min="1" max="36" style="max-width:68px;" value="<?php echo e($sv('repeat_n')); ?>">
                    <span class="clm-small"><?php echo e(t('contracts.sl_f_repeat_within')); ?></span>
                    <input name="repeat_m" type="number" min="1" max="36" style="max-width:68px;" aria-label="<?php echo e(t('contracts.sl_f_repeat_m')); ?>" value="<?php echo e($sv('repeat_m')); ?>"></div></div>
                <?php foreach (['owner', 'backup'] as $slP): ?><div><label for="<?php echo $si . $slP; ?>"><?php echo e(t('contracts.ob_' . $slP)); ?></label>
                    <?php $pp = ['id' => $si . $slP, 'name' => $slP . '_id', 'role' => 'obligation', 'contract' => $clmId, 'value' => (int)$sv($slP . '_id'), 'label' => $sv($slP . '_name')]; require __DIR__ . '/../people-picker.php'; ?></div><?php endforeach; ?>
                <?php $slField('loc', 'source_locator', 'contracts.tm_locator', $sv('source_locator'), 'maxlength="120" placeholder="' . e(t('contracts.tm_locator_ph')) . '"'); ?>
                <div class="wide"><label for="<?php echo $si; ?>quote"><?php echo e(t('contracts.tm_quote')); ?></label><textarea id="<?php echo $si; ?>quote" name="source_quote" rows="2" maxlength="2000"><?php echo e($sv('source_quote')); ?></textarea></div>
            </div>
