<?php
// CLM settings, card #approvalRules: which approvals a contract needs before it can be locked for signature.
// Page scope variables; see legal-clm-settings.php. Open to the people who may configure the policy.
$aprSvc = new ContractApprovalRouting($db);
$aprRows = $aprSvc->rules();
$aprPeople = (new ContractApprovalService($db))->candidates();
$aprGroups = array_column($db->fetchAll("SELECT group_name, display_name FROM acl_groups WHERE is_active = 1"), 'display_name', 'group_name');
$aprWhen = function (array $r): string {
    $type = (string)($r['contract_type'] ?? '') !== '' ? t('contracts.type_' . $r['contract_type']) : t('contracts.apr_any_type');
    $val = $r['min_value'] === null ? t('contracts.apr_any_value')
         : trim(t('contracts.apr_value_min', number_format((float)$r['min_value'], 2), (string)($r['currency'] ?? '')));
    return $type . ', ' . $val;
};
?>
                <section class="cs-card" id="approvalRules">
                    <h2><?php echo e(t('contracts.apr_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.apr_intro')); ?></p>
                    <p class="clm-small"><?php echo e(t('contracts.apr_safe')); ?> <?php echo e(t('contracts.apr_safe_risk')); ?></p>
                    <form method="post" action="legal-clm-settings.php" id="aprDistinct">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="aprule_distinct">
                        <label><input type="checkbox" name="distinct" value="1"<?php echo ContractApprovalRouting::distinct() ? ' checked' : ''; ?>> <?php echo e(t('contracts.apr_distinct')); ?></label>
                        <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.apr_distinct_save')); ?></button>
                        <p class="clm-small"><?php echo e(t('contracts.apr_distinct_help')); ?></p>
                    </form>
                    <?php if (!$aprRows): ?>
                    <p class="clm-small" id="aprNone"><?php echo e(t('contracts.apr_none')); ?></p>
                    <?php else: ?>
                    <table class="vendor-table" id="aprTable" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.apr_col_step')); ?></th><th><?php echo e(t('contracts.apr_col_name')); ?></th><th><?php echo e(t('contracts.apr_col_when')); ?></th>
                            <th><?php echo e(t('contracts.apr_col_who')); ?></th><th><?php echo e(t('contracts.apr_col_state')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($aprRows as $ar): $arOn = (int)$ar['is_active'] === 1; ?>
                        <tr data-rule="<?php echo (int)$ar['id']; ?>" data-active="<?php echo $arOn ? 1 : 0; ?>">
                            <td><?php echo (int)$ar['step_no']; ?></td>
                            <td><?php echo e((string)$ar['name']); ?></td>
                            <td><?php echo e($aprWhen($ar)); ?></td>
                            <td><?php if ($ar['approver_user_id'] !== null): ?><?php echo e(!empty($ar['user_active']) && isset($aprPeople[(int)$ar['approver_user_id']])
                                    ? (string)$ar['user_name'] : t('contracts.apr_who_gone', (string)($ar['user_name'] ?? ('#' . (int)$ar['approver_user_id'])))); ?>
                                <?php else: ?><?php echo e(t('contracts.apr_who_group', (string)($ar['group_label'] ?: $ar['approver_group']))); ?><?php endif; ?></td>
                            <td><span class="clm-pill <?php echo $arOn ? 'cs-on' : 'cs-off'; ?>"><?php echo e(t($arOn ? 'contracts.apr_on' : 'contracts.apr_off')); ?></span></td>
                            <td style="white-space:nowrap;">
                                <form method="post" action="legal-clm-settings.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="aprule_toggle">
                                    <input type="hidden" name="rule_id" value="<?php echo (int)$ar['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline apr-toggle"><?php echo e(t($arOn ? 'contracts.apr_switch_off' : 'contracts.apr_switch_on')); ?></button>
                                </form>
                                <form method="post" action="legal-clm-settings.php" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="aprule_delete">
                                    <input type="hidden" name="rule_id" value="<?php echo (int)$ar['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-danger apr-delete"><?php echo e(t('contracts.apr_delete')); ?></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                    <form method="post" action="legal-clm-settings.php" id="aprForm" style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="aprule_add">
                        <h3 style="margin:0 0 6px; font-size:14px;"><?php echo e(t('contracts.apr_add_heading')); ?></h3>
                        <div class="clm-grid">
                            <div><label for="aprName"><?php echo e(t('contracts.apr_f_name')); ?></label><input id="aprName" name="name" maxlength="120" required minlength="3"></div>
                            <div><label for="aprType"><?php echo e(t('contracts.apr_f_type')); ?></label>
                                <select id="aprType" name="contract_type"><option value=""><?php echo e(t('contracts.apr_any_type')); ?></option>
                                    <?php foreach (ContractService::TYPES as $at): ?><option value="<?php echo e($at); ?>"><?php echo e(t('contracts.type_' . $at)); ?></option><?php endforeach; ?>
                                </select></div>
                            <div><label for="aprMin"><?php echo e(t('contracts.apr_f_min')); ?></label><input id="aprMin" name="min_value" inputmode="decimal" maxlength="15" pattern="\d{1,12}(\.\d{1,2})?"></div>
                            <div><label for="aprCur"><?php echo e(t('contracts.apr_f_currency')); ?></label><input id="aprCur" name="currency" maxlength="3" pattern="[A-Za-z]{3}" style="text-transform:uppercase;"></div>
                            <div><label for="aprStep"><?php echo e(t('contracts.apr_f_step')); ?></label>
                                <select id="aprStep" name="step_no"><?php for ($as = 1; $as <= ContractApprovalRouting::MAX_STEP; $as++): ?><option value="<?php echo $as; ?>"><?php echo $as; ?></option><?php endfor; ?></select></div>
                            <div><label for="aprApprover"><?php echo e(t('contracts.apr_f_approver')); ?></label>
                                <select id="aprApprover" name="approver" required>
                                    <optgroup label="<?php echo e(t('contracts.apr_opt_groups')); ?>">
                                        <?php foreach (ContractApprovalRouting::groups() as $ag): ?><option value="g:<?php echo e($ag); ?>"><?php echo e((string)($aprGroups[$ag] ?? $ag)); ?></option><?php endforeach; ?>
                                    </optgroup>
                                    <option value="person"><?php echo e(t('contracts.apr_opt_users')); ?></option>
                                </select></div>
                            <div data-pp-when="aprApprover=person" hidden><label for="aprPerson"><?php echo e(t('contracts.apr_opt_users')); ?></label>
                                <?php $pp = ['id' => 'aprPerson', 'name' => 'approver_user', 'role' => 'rule_setting', 'required' => true];
                                require __DIR__ . '/../legal-contract/people-picker.php'; ?></div>
                        </div>
                        <button type="submit" class="clm-btn" id="aprAdd"><?php echo e(t('contracts.apr_add_btn')); ?></button>
                    </form>
                </section>
