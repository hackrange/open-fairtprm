<?php // Legal contract page, inside #signForm: the signers. Row 1 is the vendor's, row 2 ours; every row can change side. Page scope; see legal-contract.php.
// The legal entity named on the contract signs it; the vendor record may carry a brand or a sister company.
$sgCompany = [trim((string)$clm['counterparty_name']) ?: (string)$clm['vendor_name'], (string)getAppConfig('company_name', '')];
$sgMe = $db->fetchOne('SELECT full_name, email, job_title FROM users WHERE id = ?', [(int)$user['id']]) ?: [];
$sgTheirs = t('contracts.sign_side_theirs', $sgCompany[0] !== '' ? $sgCompany[0] : t('contracts.sign_party_theirs'));
$sgOurs = t('contracts.sign_side_ours', $sgCompany[1] !== '' ? $sgCompany[1] : t('contracts.sign_party_ours')); ?>
                            <div class="clm-sign-wrap"><table class="vendor-table clm-sign-rows" style="box-shadow:none;">
                                <thead><tr><th>#</th><th><?php echo e(t('contracts.sign_f_name')); ?></th><th><?php echo e(t('contracts.sign_f_email')); ?></th><th><?php echo e(t('contracts.sign_f_title')); ?></th><th><?php echo e(t('contracts.sign_f_company')); ?></th><th><?php echo e(t('contracts.sign_f_party')); ?></th><?php if ($clmAuthorities): ?><th><?php echo e(t('contracts.sign_f_authority')); ?></th><?php endif; ?></tr></thead>
                                <tbody>
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                <?php if ($i < 2): ?>
                                <tr class="clm-sign-side"><th colspan="7" id="s_side_<?php echo $i; ?>" data-theirs="<?php echo e($sgTheirs); ?>" data-ours="<?php echo e($sgOurs); ?>"><span><?php echo e($i === 0 ? $sgTheirs : $sgOurs); ?></span><?php if ($i === 1): ?>
                                    <button type="button" class="clm-btn clm-btn-outline" id="signUseMe" hidden data-name="<?php echo e($sgMe['full_name'] ?? ''); ?>" data-email="<?php echo e($sgMe['email'] ?? ''); ?>" data-title="<?php echo e($sgMe['job_title'] ?? ''); ?>"><?php echo e(t('contracts.sign_use_me')); ?></button><?php endif; ?></th></tr>
                                <?php endif; ?>
                                <tr<?php echo $i > 1 ? ' class="clm-sign-more"' : ''; ?>>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><input name="signers[<?php echo $i; ?>][name]" id="s_name_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_name')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][email]" id="s_email_<?php echo $i; ?>" type="email" maxlength="254" aria-label="<?php echo e(t('contracts.sign_f_email')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][title]" id="s_title_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_title')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><input name="signers[<?php echo $i; ?>][company]" id="s_company_<?php echo $i; ?>" maxlength="200" value="<?php echo e($sgCompany[$i] ?? ''); ?>" aria-label="<?php echo e(t('contracts.sign_f_company')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><select name="signers[<?php echo $i; ?>][party]" id="s_party_<?php echo $i; ?>" aria-label="<?php echo e(t('contracts.sign_f_party')); ?> <?php echo $i + 1; ?>">
                                        <option value="theirs"><?php echo e(t('contracts.sign_party_theirs')); ?></option>
                                        <option value="ours"<?php echo $i === 1 ? ' selected' : ''; ?>><?php echo e(t('contracts.sign_party_ours')); ?></option>
                                    </select></td>
                                    <?php if ($clmAuthorities): ?>
                                    <td><select name="signers[<?php echo $i; ?>][authority]" id="s_authority_<?php echo $i; ?>" class="clm-sign-authority" aria-label="<?php echo e(t('contracts.sign_f_authority')); ?> <?php echo $i + 1; ?>">
                                        <option value=""><?php echo e(t('contracts.sign_authority_none')); ?></option>
                                        <?php foreach ($clmAuthorities as $au): ?>
                                        <option value="<?php echo (int)$au['id']; ?>" data-name="<?php echo e($au['full_name']); ?>" data-email="<?php echo e($au['email']); ?>" data-title="<?php echo e($au['job_title']); ?>"><?php echo e($au['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select></td>
                                    <?php endif; ?>
                                </tr>
                                <?php endfor; ?>
                                </tbody>
                            </table></div>
                            <p style="margin:8px 0;"><button type="button" class="clm-btn clm-btn-outline" id="signAddRow" hidden><?php echo e(t('contracts.sign_add_row')); ?></button></p>
                            <p class="clm-banner clm-banner-sign" id="signNoOurs" hidden><?php echo e(t('contracts.sign_no_ours')); ?></p>
