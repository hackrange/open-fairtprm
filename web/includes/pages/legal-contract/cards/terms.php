<?php
// Legal contract page: effective terms card (which agreement's term governs this contract on a day, the terms stated
// here, how this agreement relates to others). Page scope variables; see legal-contract.php.
if (!class_exists('ContractTermsService')) require_once CLASSES_PATH . '/ContractTermsService.php';
$tmSvc = new ContractTermsService($db);
$tmAsOf = (string)($_GET['asof'] ?? '');
if (!preg_match(ContractTermsService::DATE_RE, $tmAsOf)) $tmAsOf = date('Y-m-d');
$tmPanel = $tmSvc->panel($clmCtx, $clmId, $tmAsOf);
$tmStated = $tmSvc->stated($clmId);
$tmRels = $tmSvc->relationsOf($clmCtx, $clmId);
$tmFamily = $tmSvc->family($clmCtx, $clmId);
$tmBelow = $clmLegalSide ? array_intersect_key($tmFamily, array_flip($tmSvc->below($clmId))) : [];
$tmVal = function (array $r): string {
    if ($r['value_num'] === null) return (string)$r['value_text'];
    $n = rtrim(rtrim(number_format((float)$r['value_num'], 4, '.', ','), '0'), '.');
    $u = (string)$r['unit'];
    $label = in_array($u, ['hours', 'days', 'percent'], true) ? t('contracts.tm_u_' . $u, $n) : $n . ' ' . $u;
    return $label . ((string)$r['value_text'] !== '' ? ' (' . $r['value_text'] . ')' : '');
};
$tmSrc = function (array $r) use ($clmId): string {
    $title = (int)$r['contract_id'] === $clmId ? t('contracts.tm_this_contract') : (string)$r['source_title'];
    return '<a href="legal-contract.php?id=' . (int)$r['contract_id'] . '#terms">' . e($title) . '</a>, ' . e((string)$r['source_locator']);
};
$tmVersions = $clmLegalSide ? $clmSvc->versions($clmId) : [];
?>
<div class="clm-card" id="terms">
    <h2><?php echo e(t('contracts.tm_heading')); ?></h2>
    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.tm_help')); ?></p>
    <form method="get" action="legal-contract.php" class="clm-row" id="tmAsOfForm" style="gap:6px; align-items:center;">
        <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
        <label for="tm_asof" class="clm-small"><?php echo e(t('contracts.tm_asof')); ?></label>
        <input id="tm_asof" type="date" name="asof" value="<?php echo e($tmAsOf); ?>">
        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.tm_show')); ?></button>
    </form>
    <?php if ($tmSvc->tooDeep($clmId)): ?><div class="clm-banner clm-banner-err" id="tmCut"><?php echo e(t('contracts.tm_cut', ContractTermsService::DEPTH)); ?></div><?php endif; ?>
    <?php if (!$tmPanel): ?>
    <p class="clm-small" id="tmNone"><?php echo e(t('contracts.tm_none')); ?></p>
    <?php else: ?>
    <table class="clm-ai-table" id="tmPanel" style="margin-top:8px; width:100%;">
        <thead><tr><th><?php echo e(t('contracts.tm_col_term')); ?></th><th><?php echo e(t('contracts.tm_col_value')); ?></th><th><?php echo e(t('contracts.tm_col_source')); ?></th></tr></thead>
        <tbody>
        <?php foreach ($tmPanel as $tk => $r): ?>
        <tr data-term="<?php echo e($tk); ?>" data-state="<?php echo e($r['state']); ?>">
            <td><?php echo e(t('contracts.tm_k_' . $tk)); ?><?php if ($r['unconfirmed']): ?><div class="clm-small"><?php echo e(t('contracts.tm_unconfirmed', $r['unconfirmed'])); ?></div><?php endif; ?></td>
            <?php if ($r['state'] === 'ok'): $v = $r['value']; ?>
            <td data-value="<?php echo e(ContractTermsService::valueKey($v)); ?>"><strong><?php echo e($tmVal($v)); ?></strong></td>
            <td><?php echo $tmSrc($v); ?>
                <?php if ((string)$v['source_quote'] !== ''): ?><details class="clm-small"><summary><?php echo e(t('contracts.tm_quote')); ?></summary><blockquote style="margin:4px 0;"><?php echo e($v['source_quote']); ?></blockquote></details><?php endif; ?>
                <?php foreach ($r['overridden'] as $o): ?><div class="clm-small" data-overridden="<?php echo (int)$o['id']; ?>"><?php echo e(t('contracts.tm_replaces', $tmVal($o))); ?> <?php echo $tmSrc($o); ?></div><?php endforeach; ?></td>
            <?php elseif ($r['state'] === 'conflict'): ?>
            <td colspan="2"><div class="clm-banner clm-banner-err" style="margin:0;"><strong><?php echo e(t(!empty($r['cut']) ? 'contracts.tm_cut' : 'contracts.tm_conflict', ContractTermsService::DEPTH)); ?></strong>
                <?php foreach ($r['standing'] as $o): ?><div><?php echo e($tmVal($o)); ?>: <?php echo $tmSrc($o); ?></div><?php endforeach; ?></div></td>
            <?php elseif ($r['state'] === 'restricted'): ?>
            <td colspan="2"><span class="clm-pill clm-warn"><?php echo e(t('contracts.tm_restricted')); ?></span></td>
            <?php else: ?>
            <td colspan="2" class="clm-small"><?php echo e(t('contracts.tm_none_confirmed')); ?></td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if ($tmStated): ?>
    <h3 style="margin:14px 0 4px; font-size:14px;"><?php echo e(t('contracts.tm_stated_heading')); ?></h3>
    <table class="clm-ai-table" id="tmStated">
        <tbody>
        <?php foreach ($tmStated as $s): $sVoid = $s['voided_at'] !== null; ?>
        <tr data-stated="<?php echo (int)$s['id']; ?>" data-status="<?php echo e($sVoid ? 'voided' : $s['status']); ?>"<?php echo $sVoid ? ' class="clm-nt-void"' : ''; ?>>
            <td><?php echo e(t('contracts.tm_k_' . $s['term_key'])); ?>: <strong><?php echo e($tmVal($s)); ?></strong>
                <div class="clm-small"><?php echo e((string)$s['source_locator']); ?><?php echo $s['version_no'] !== null ? ' · v' . (int)$s['version_no'] : ''; ?>
                    <?php if ($s['scope_contract_id'] !== null && (isset($tmFamily[(int)$s['scope_contract_id']]) || ContractTermsService::toldRestricted($clmCtx))): ?> · <?php echo e(t('contracts.tm_only_for', (string)($tmFamily[(int)$s['scope_contract_id']]['title'] ?? t('contracts.tm_hidden')))); ?><?php endif; ?>
                    <?php if ($s['effective_from'] || $s['effective_to']): ?> · <?php echo e(t('contracts.tm_period', (string)($s['effective_from'] ?: '-'), (string)($s['effective_to'] ?: '-'))); ?><?php endif; ?></div></td>
            <td class="nowrap"><span class="clm-rn-pill<?php echo $s['status'] === 'confirmed' && !$sVoid ? ' lvl-later' : ' lvl-soon'; ?>"><?php echo e(t($sVoid ? 'contracts.tm_st_voided' : 'contracts.tm_st_' . $s['status'])); ?></span>
                <div class="clm-small"><?php echo e($sVoid ? (string)$s['void_reason'] : ($s['status'] === 'confirmed' ? t('contracts.tm_confirmed_by', (string)($s['confirmed_name'] ?: '-')) : t('contracts.tm_entered_by', (string)($s['created_name'] ?: '-')))); ?></div></td>
            <td class="nowrap"><?php if ($clmLegalSide && !$sVoid): ?>
                <?php if ($s['status'] === 'proposed'): ?>
                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" data-disable-on-submit style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="term_confirm"><input type="hidden" name="term_id" value="<?php echo (int)$s['id']; ?>">
                    <button type="submit" class="clm-btn clm-btn-sm" data-confirm-term="<?php echo (int)$s['id']; ?>"><?php echo e(t('contracts.tm_confirm')); ?></button>
                </form>
                <?php endif; ?>
                <details class="clm-nt-voidf"><summary class="clm-small"><?php echo e(t('contracts.tm_void')); ?></summary>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="term_void"><input type="hidden" name="term_id" value="<?php echo (int)$s['id']; ?>">
                        <input name="void_reason" required minlength="<?php echo ContractTermsService::REASON_MIN; ?>" maxlength="500" aria-label="<?php echo e(t('contracts.tm_void_reason')); ?>" placeholder="<?php echo e(t('contracts.tm_void_reason')); ?>">
                        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.tm_void')); ?></button>
                    </form>
                </details>
            <?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php require __DIR__ . '/terms-relations.php'; ?>

    <?php if ($clmLegalSide): ?>
    <details style="margin-top:8px;" id="tmAdd">
        <summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.tm_add')); ?></summary>
        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="tmForm" data-disable-on-submit style="margin-top:8px;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="op" value="term_add">
            <div class="clm-grid">
                <div><label for="tm_key"><?php echo e(t('contracts.tm_col_term')); ?></label><select id="tm_key" name="term_key">
                    <?php foreach (ContractTermsService::$TERMS as $k => $u): ?><option value="<?php echo e($k); ?>" data-unit="<?php echo e($u); ?>"><?php echo e(t('contracts.tm_k_' . $k)); ?> (<?php echo e($u === 'money' ? (string)($clm['currency'] ?: 'USD') : t('contracts.tm_unit_' . $u)); ?>)</option><?php endforeach; ?>
                </select></div>
                <div><label for="tm_num"><?php echo e(t('contracts.tm_value_num')); ?></label><input id="tm_num" name="value_num" inputmode="decimal" maxlength="24"></div>
                <div class="wide"><label for="tm_text"><?php echo e(t('contracts.tm_value_text')); ?></label><input id="tm_text" name="value_text" maxlength="500"></div>
                <div><label for="tm_resp"><?php echo e(t('contracts.tm_responsible')); ?></label><select id="tm_resp" name="responsible">
                    <?php foreach (ContractTermsService::RESPONSIBLE as $rv): ?><option value="<?php echo e($rv); ?>"><?php echo e(t('contracts.tm_resp_' . ($rv === '' ? 'none' : $rv))); ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tm_scope"><?php echo e(t('contracts.tm_scope')); ?></label><select id="tm_scope" name="scope_contract_id">
                    <option value=""><?php echo e(t('contracts.tm_scope_all')); ?></option>
                    <?php foreach ($tmBelow as $b): ?><option value="<?php echo (int)$b['id']; ?>"><?php echo e($b['title']); ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tm_from"><?php echo e(t('contracts.tm_from')); ?></label><input id="tm_from" type="date" name="effective_from"></div>
                <div><label for="tm_to"><?php echo e(t('contracts.tm_to')); ?></label><input id="tm_to" type="date" name="effective_to"></div>
                <div><label for="tm_ver"><?php echo e(t('contracts.tm_version')); ?></label><select id="tm_ver" name="version_id">
                    <option value=""><?php echo e(t('contracts.tm_version_none')); ?></option>
                    <?php foreach ($tmVersions as $tv): ?><option value="<?php echo (int)$tv['id']; ?>">v<?php echo (int)$tv['version_no']; ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tm_loc"><?php echo e(t('contracts.tm_locator')); ?></label><input id="tm_loc" name="source_locator" required maxlength="120" placeholder="<?php echo e(t('contracts.tm_locator_ph')); ?>"></div>
                <div class="wide"><label for="tm_quote"><?php echo e(t('contracts.tm_quote')); ?></label><textarea id="tm_quote" name="source_quote" rows="2" required maxlength="2000"></textarea></div>
            </div>
            <div class="clm-small"><?php echo e(t('contracts.tm_add_help')); ?></div>
            <div style="margin-top:8px;"><button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_save')); ?></button></div>
        </form>
    </details>
    <?php endif; ?>
</div>
