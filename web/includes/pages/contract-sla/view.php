<?php
// Service page: the terms, the month to close, downtime, and the months with their credits. Page scope variables; see contract-sla.php.
$slWork = $slV['as'] === 'work'; $slRecords = $slV['as'] !== 'reader'; $slOwn = $slV['own_name'];
$slZone = new DateTimeZone($slV['rule']['zone']); $slToday = date('Y-m-d');
$slAt = fn(string $utc): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($slZone)->format('Y-m-d H:i:s');
$slLong = fn(int $s): string => sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
$slForm = function (string $op, array $hidden = [], string $more = '') use ($csrfToken, $slId): void {
    echo '<form method="post" action="contract-sla.php?id=', $slId, '" class="sa-form" data-sla-op="', $op, '" data-disable-on-submit ', $more, '><input type="hidden" name="csrf_token" value="', e($csrfToken), '"><input type="hidden" name="op" value="', $op, '">';
    foreach ($hidden as $k => $v) echo '<input type="hidden" name="', $k, '" value="', e((string)$v), '">';
};
$slN = 0;
// One labeled field; every id on the page is its own.
$slInput = function (string $name, string $label, string $attr = '', string $value = '') use (&$slN): void {
    $id = 'sl_' . $name . '_' . ++$slN;
    echo '<label for="', $id, '">', e(t($label)), '</label><input id="', $id, '" name="', $name, '" value="', e($value), '" ', $attr ?: 'type="text"', '>';
};
$slWhy = 'type="text" required minlength="' . ContractSla::REASON_MIN . '" maxlength="500"';
$slRef = 'type="text" required maxlength="80"'; $slDate = 'type="date" required max="' . $slToday . '"';
$slSend = fn(string $label, bool $quiet = false): string => '<p><button type="submit" class="clm-btn' . ($quiet ? ' clm-btn-outline' : '') . '">' . e(t($label)) . '</button></p></form>';
?>
                <h1 class="page-title"><?php echo e($slV['rule']['title']); ?></h1>
                <?php if ($slFlash): ?><div class="clm-banner clm-banner-<?php echo $slFlash[0] === 'ok' ? 'ok' : 'err'; ?>" id="slFlash" role="status"><?php echo e($slFlash[2] !== null ? t($slFlash[1], (string)$slFlash[2]) : t($slFlash[1])), $slFlash[3] !== null ? ' ' . e(t($slFlash[3])) : ''; ?></div><?php endif; ?>
                <div class="sa-card" id="slTerms">
                    <p style="margin-top:0;"><?php echo e(t('contracts.tk_col_contract')); ?>: <?php if ($slV['opens']): ?><a href="legal-contract.php?id=<?php echo (int)$slV['contract']['id']; ?>#serviceCredits"><?php echo e($slV['contract']['title']); ?></a><?php else: echo e($slV['contract']['title']); endif; ?></p>
                    <?php foreach (array_reverse($slV['rules']) as $sl): ?>
                    <div class="sa-muted"><?php if (!$slV['money']): echo e(t('contracts.sl_r_target', ContractSla::pct((int)$sl['target'])) . ' · ' . t('contracts.sl_r_months', $sl['first_month'], $sl['last_month'] ?? t('contracts.sl_r_open')) . ' · ' . $sl['zone']); else: require __DIR__ . '/rule.php'; endif; ?></div>
                    <?php endforeach; ?>
                    <div class="sa-muted"><?php echo e(t('contracts.ob_owner')); ?>: <?php echo e((string)($slV['rule']['owner_name'] ?? '-')); ?><?php if ($slV['rule']['backup_name']): ?> (<?php echo e(t('contracts.ob_backup')); ?>: <?php echo e($slV['rule']['backup_name']); ?>)<?php endif; ?></div>
                </div>
                <?php if ($slV['repeated']): ?><div class="clm-banner clm-banner-err" data-sla-repeated><?php echo e(t('contracts.sl_repeated', $slV['repeated'][1], $slV['repeated'][0])); ?></div><?php endif; ?>
                <?php if (!$slOwn && $slRecords): ?><p class="sa-muted" id="slAsOther"><?php echo e(t('contracts.err_sla_impersonated')); ?></p><?php endif; ?>
                <?php if ($slV['waiting']): $slNext = $slV['waiting'][0]; ?>
                <div class="sa-card" id="slClose" data-month="<?php echo e($slNext); ?>"><h2><?php echo e(t('contracts.sl_close_month', $slNext)); ?></h2>
                    <p class="sa-muted"><?php echo $slV['next'] ? e(t('contracts.sl_so_far', $slLong($slV['next']['down']), $slV['next']['shown'])) : e(t('contracts.sl_so_far_none')); ?>
                        <?php if (count($slV['waiting']) > 1): ?><?php echo e(t('contracts.sl_waiting', count($slV['waiting']))); ?><?php endif; ?></p>
                    <?php if ($slRecords && $slOwn): $slForm('close', ['month' => $slNext]); ?>
                        <label class="sa-check"><input type="radio" name="complete" value="1" required> <?php echo e(t('contracts.sl_complete')); ?></label>
                        <label class="sa-check"><input type="radio" name="complete" value="0"> <?php echo e(t('contracts.sl_not_measured')); ?></label>
                        <?php $slInput('note', 'contracts.sl_close_note', 'type="text" maxlength="2000"'); ?>
                        <?php echo $slSend('contracts.sl_close_btn'); ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($slRecords): ?>
                <div class="sa-card" id="slRecord"><h2><?php echo e(t('contracts.sl_time_add')); ?></h2>
                    <p class="sa-muted"><?php echo e(t('contracts.sl_time_help', $slV['rule']['zone'])); ?></p>
                    <?php $slForm('time', [], 'id="slTimeForm"'); ?>
                        <label for="sl_kind"><?php echo e(t('contracts.sl_kind')); ?></label><select id="sl_kind" name="kind"><option value="down"><?php echo e(t('contracts.sl_k_down')); ?></option><option value="excluded"><?php echo e(t('contracts.sl_k_excluded')); ?></option></select>
                        <div class="cp-row"><div><?php $slInput('start', 'contracts.sl_start', 'type="datetime-local" step="1" required'); ?></div><div><?php $slInput('end', 'contracts.sl_end', 'type="datetime-local" step="1" required'); ?></div></div>
                        <?php $slInput('ref', 'contracts.sl_time_ref', $slRef); $slInput('reason', 'contracts.sl_time_reason', 'type="text" maxlength="500"'); echo $slSend('contracts.sl_time_add'); ?>
                    <details class="sa-decline"><summary><?php echo e(t('contracts.sl_import')); ?></summary>
                        <p class="sa-muted"><?php echo e(t('contracts.sl_import_help')); ?></p><pre class="sa-muted">start,end,ref,kind,reason
2027-03-04 14:05,2027-03-04 15:20,INC-1042,down,
2027-03-09 22:00,2027-03-10 00:00,CHG-77,excluded,Announced maintenance</pre>
                        <?php $slForm('import', [], 'enctype="multipart/form-data"'); $slInput('csv', 'contracts.sl_import_file', 'type="file" accept=".csv,text/csv" required'); echo $slSend('contracts.sl_import', true); ?>
                    </details>
                </div>
                <?php endif; ?>
                <div class="sa-card" id="slMonths"><h2><?php echo e(t('contracts.sl_months')); ?></h2>
                    <?php if (!$slV['months']): ?><p class="sa-muted"><?php echo e(t('contracts.sl_months_none')); ?></p><?php endif; ?>
                    <?php foreach ($slV['months'] as $m): $slM = ['month_id' => (int)$m['id']]; $slHas = $slV['money'] && $m['state'] === 'missed'; ?>
                    <div class="sa-msg" data-month="<?php echo e($m['month']); ?>" data-state="<?php echo e($m['state']); ?>"<?php if ($slHas): ?> data-claim="<?php echo e($m['claim']); ?>" data-owed="<?php echo (int)$m['owed']; ?>"<?php endif; ?>>
                        <strong><?php echo e($m['month']); ?></strong> <?php echo e(t('contracts.sl_st_' . $m['state'])); ?><?php if ($m['shown'] !== null): ?>: <?php echo e(t('contracts.sl_m_figures', $m['shown'], ContractSla::pct((int)$m['target']), $slLong((int)$m['down_s']))); ?><?php endif; ?>
                        <?php if ($m['closed_name'] && $m['state'] !== 'open'): ?><span class="sa-muted">(<?php echo e($m['closed_name']); ?>, <?php echo e(ContractService::localTime($m['closed_at'])); ?>)</span><?php endif; ?>
                        <?php if ($m['note'] !== ''): ?><div class="sa-muted"><?php echo nl2br(e($m['note'])); ?></div><?php endif; ?>
                        <?php if ($slHas): ?>
                        <div><?php echo e(t('contracts.sl_m_credit', ContractSla::money((int)$m['credit_minor'], $m['currency']), ContractSla::pct((int)$m['credit_pct']))); ?><?php if ((int)$m['full_minor'] > (int)$m['credit_minor']): ?> <span class="sa-muted"><?php echo e(t('contracts.sl_m_cut', ContractSla::money((int)$m['full_minor'], $m['currency']))); ?></span><?php endif; ?></div>
                        <div><?php echo e(t('contracts.sl_owed')); ?>: <strong><?php echo e(ContractSla::money((int)$m['owed'], $m['currency'])); ?></strong> · <?php echo e(t('contracts.sl_c_' . $m['claim'])); ?><?php if ($m['claim'] === 'due' && $m['claim_due']): ?>, <span<?php echo $m['claim_due'] < $slToday ? ' style="color:#b91c1c;"' : ''; ?>><?php echo e(t('contracts.sl_claim_by', $m['claim_due'])); ?></span><?php endif; ?><?php if ($m['claim_on']): ?> (<?php echo e($m['claim_on'] . ($m['claim_ref'] !== '' ? ', ' . $m['claim_ref'] : '')); ?>)<?php endif; ?><?php if ($m['claim_reason'] !== ''): ?> <span class="sa-muted"><?php echo e($m['claim_reason']); ?></span><?php endif; ?></div>
                        <?php foreach ($m['entries'] as $x): ?>
                        <div class="sa-muted" data-entry="<?php echo e($x['kind']); ?>"><?php echo e($x['booked_on'] . ' · ' . t('contracts.sl_e_' . $x['kind']) . ' · ' . ContractSla::money((int)$x['amount_minor'], $m['currency']) . ' · ' . $x['ref'] . ' · ' . ($x['by_name'] ?? '-') . ($x['reason'] !== '' ? ' · ' . $x['reason'] : '')); ?>
                            <?php if ($slWork && $slOwn && $x['kind'] === 'settlement'): ?><details><summary><?php echo e(t('contracts.sl_reverse')); ?></summary><?php $slForm('reverse', $slM + ['entry_id' => (int)$x['id']]);
                                $slInput('amount', 'contracts.sl_amount', 'type="text" required inputmode="decimal" maxlength="20"'); $slInput('ref', 'contracts.sl_ref', $slRef); $slInput('on', 'contracts.sl_on', $slDate, $slToday); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_reverse', true); ?></details><?php endif; ?></div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($slWork && $slOwn && $slHas && ($m['credit_minor'] > 0 || $m['entries'])): ?>
                        <div class="cp-row">
                            <?php if (in_array($m['claim'], ['due', 'refused', 'dropped'], true) && $m['owed'] > 0): ?><details><summary><?php echo e(t('contracts.sl_claim')); ?></summary><?php $slForm('claim', $slM); $slInput('on', 'contracts.sl_claim_on', $slDate, $slToday); $slInput('ref', 'contracts.sl_claim_ref', 'type="text" maxlength="80"'); echo $slSend('contracts.sl_claim'); ?></details><?php endif; ?>
                            <?php if ($m['claim'] !== 'dropped' && $m['owed'] > 0): ?><details><summary><?php echo e(t('contracts.sl_receive')); ?></summary><?php $slForm('receive', $slM); $slInput('amount', 'contracts.sl_amount', 'type="text" required inputmode="decimal" maxlength="20"');
                                $slInput('ref', 'contracts.sl_ref', $slRef); $slInput('on', 'contracts.sl_on', $slDate, $slToday); echo $slSend('contracts.sl_receive'); ?></details><?php endif; ?>
                            <?php if ($m['claim'] === 'sent'): ?><details><summary><?php echo e(t('contracts.sl_refused')); ?></summary><?php $slForm('refused', $slM); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_refused', true); ?></details><?php endif; ?>
                            <?php if (in_array($m['claim'], ['due', 'sent', 'refused'], true) && $m['owed'] > 0): ?><details><summary><?php echo e(t('contracts.sl_drop')); ?></summary><?php $slForm('dropped', $slM); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_drop', true); ?></details><?php endif; ?>
                            <details><summary><?php echo e(t('contracts.sl_adjust')); ?></summary><p class="sa-muted"><?php echo e(t('contracts.sl_adjust_help')); ?></p><?php $slForm('adjust', $slM); $slInput('amount', 'contracts.sl_amount', 'type="text" required maxlength="20"');
                                $slInput('ref', 'contracts.sl_ref', $slRef); $slInput('on', 'contracts.sl_on', $slDate, $slToday); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_adjust', true); ?></details>
                        </div>
                        <?php endif; ?>
                        <?php if ($slRecords && $slOwn && $m['state'] !== 'open' && (!$slV['money'] || ($m['claim_on'] === null && !$m['entries']))): ?>
                        <details class="sa-decline"><summary><?php echo e(t('contracts.sl_reopen')); ?></summary><?php $slForm('reopen', $slM); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_reopen', true); ?></details>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="sa-card" id="slTimes"><h2><?php echo e(t('contracts.sl_times')); ?></h2>
                    <?php if (!$slV['times']): ?><p class="sa-muted"><?php echo e(t('contracts.sl_times_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.sl_start')); ?></th><th><?php echo e(t('contracts.sl_end')); ?></th><th><?php echo e(t('contracts.sl_kind')); ?></th><th><?php echo e(t('contracts.sl_time_ref')); ?></th><th></th></tr></thead>
                        <tbody><?php foreach ($slV['times'] as $x): $slGone = $x['voided_at'] !== null; ?>
                        <tr data-time="<?php echo e($x['ref']); ?>" data-voided="<?php echo $slGone ? 1 : 0; ?>"<?php echo $slGone ? ' style="text-decoration:line-through;"' : ''; ?>>
                            <td><?php echo e($slAt($x['start_at'])); ?></td><td><?php echo e($slAt($x['end_at'])); ?></td>
                            <td><?php echo e(t('contracts.sl_k_' . $x['kind'])); ?></td><td><?php echo e($x['ref']); ?><br><span class="sa-muted"><?php echo e(trim(($x['by_name'] ?? '-') . ' · ' . $x['reason'], ' ·')); ?></span></td>
                            <td><?php if ($slGone): ?><?php echo e($x['void_reason']); ?><?php elseif ($slRecords): ?><details><summary><?php echo e(t('contracts.sl_void')); ?></summary><?php $slForm('void', ['time_id' => (int)$x['id']]); $slInput('reason', 'contracts.ob_reason', $slWhy); echo $slSend('contracts.sl_void', true); ?></details><?php endif; ?></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <?php if ($slV['times_pages'] > 1): ?><p class="sa-muted" id="slTimesPages"><?php echo e(t('contracts.ob_page', min($slTimes, $slV['times_pages']), $slV['times_pages'])); ?>
                        <?php if ($slTimes > 1): ?><a href="contract-sla.php?id=<?php echo $slId; ?>&amp;times=<?php echo $slTimes - 1; ?>#slTimes" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($slTimes < $slV['times_pages']): ?><a href="contract-sla.php?id=<?php echo $slId; ?>&amp;times=<?php echo $slTimes + 1; ?>#slTimes" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                    <?php endif; ?>
                </div>
