<?php
// CLM Settings: the DocuSign connector (administrators). Page scope ($db, $csrfToken, csMsg()).
$ds = DocuSignClient::config();
$dsReady = DocuSignClient::ready($ds);
$dsCheck = json_decode($ds['check_result'], true);
$dsHook = baseUrl('api/docusign-connect.php');
$dsConsent = ($ds['integration_key'] !== '') ? (new DocuSignClient($db, $ds))->consentUrl(baseUrl('legal-clm-settings.php')) : '';
?>
                <section class="cs-card" id="docusign">
                    <h2><?php echo e(t('contracts.ds_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.ds_intro')); ?></p>
                    <div class="cs-status" id="dsStatus">
                        <?php if ($dsReady): ?>
                        <span class="clm-pill cs-on"><?php echo e(t('contracts.cs_connected')); ?></span>
                        <span><?php echo e(t('contracts.ds_connected_to', $ds['account_name'] !== '' ? $ds['account_name'] : $ds['account_id'], t('contracts.ds_env_' . $ds['env']))); ?></span>
                        <?php elseif ($ds['enabled'] === '1'): ?>
                        <span class="clm-pill cs-bad"><?php echo e(t('contracts.cs_not_connected')); ?></span>
                        <?php if (is_array($dsCheck) && empty($dsCheck['ok'])): ?><span><?php echo e(csMsg((string)($dsCheck['error'] ?? 'contracts.err_generic'), (string)($dsCheck['detail'] ?? ''))); ?></span><?php endif; ?>
                        <?php else: ?>
                        <span class="clm-pill cs-off"><?php echo e(t('contracts.cs_off')); ?></span>
                        <?php endif; ?>
                        <?php if ($ds['checked_at'] !== ''): ?><span class="clm-small"><?php echo e(t('contracts.cs_checked', ContractService::localTime($ds['checked_at']))); ?></span><?php endif; ?>
                    </div>

                    <form method="post" action="legal-clm-settings.php" id="dsForm" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ds_save">
                        <div class="clm-grid">
                            <div class="wide"><label style="display:flex; gap:6px; align-items:center; font-weight:500;"><input type="checkbox" name="enabled" id="dsEnabled" value="1" style="width:auto;"<?php echo $ds['enabled'] === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.ds_f_enabled')); ?></label></div>
                            <div><label for="dsEnv"><?php echo e(t('contracts.ds_f_env')); ?></label>
                                <select id="dsEnv" name="env">
                                    <option value="demo"<?php echo $ds['env'] === 'demo' ? ' selected' : ''; ?>><?php echo e(t('contracts.ds_env_demo')); ?></option>
                                    <option value="production"<?php echo $ds['env'] === 'production' ? ' selected' : ''; ?>><?php echo e(t('contracts.ds_env_production')); ?></option>
                                </select></div>
                            <div><label for="dsAccount"><?php echo e(t('contracts.ds_f_account')); ?></label>
                                <input id="dsAccount" name="account_id" maxlength="36" value="<?php echo e($ds['account_id']); ?>" placeholder="00000000-0000-0000-0000-000000000000">
                                <div class="clm-small"><?php echo e(t('contracts.ds_f_account_help')); ?></div></div>
                            <div><label for="dsKey"><?php echo e(t('contracts.ds_f_key')); ?></label>
                                <input id="dsKey" name="integration_key" maxlength="36" value="<?php echo e($ds['integration_key']); ?>" placeholder="00000000-0000-0000-0000-000000000000"></div>
                            <div><label for="dsUser"><?php echo e(t('contracts.ds_f_user')); ?></label>
                                <input id="dsUser" name="user_id" maxlength="36" value="<?php echo e($ds['user_id']); ?>" placeholder="00000000-0000-0000-0000-000000000000"></div>
                            <div class="wide"><label for="dsPem"><?php echo e(t('contracts.ds_f_pem')); ?></label>
                                <textarea id="dsPem" name="private_key" rows="3" maxlength="8000" style="font-family:monospace; font-size:11px;" placeholder="<?php echo e($ds['private_key'] !== '' ? t('contracts.cs_saved_keep') : '-----BEGIN RSA PRIVATE KEY-----'); ?>"></textarea>
                                <div class="clm-small"><?php echo e(t('contracts.ds_f_pem_help')); ?></div></div>
                            <div class="wide"><label style="display:flex; gap:6px; align-items:center; font-weight:500;"><input type="checkbox" name="webhook" id="dsWebhook" value="1" style="width:auto;"<?php echo $ds['webhook'] === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.ds_f_webhook')); ?></label>
                                <div class="clm-small"><?php echo e(t('contracts.ds_f_webhook_help')); ?> <code id="dsHookUrl"><?php echo e($dsHook); ?></code></div>
                                <?php if (!str_starts_with($dsHook, 'https://')): ?><div class="clm-small" id="dsHookHttp"><?php echo e(t('contracts.ds_f_webhook_https')); ?></div><?php endif; ?></div>
                            <div class="wide"><label for="dsHmac"><?php echo e(t('contracts.ds_f_hmac')); ?></label>
                                <input id="dsHmac" name="hmac_key" type="password" autocomplete="new-password" maxlength="200" placeholder="<?php echo e($ds['hmac_key'] !== '' ? t('contracts.cs_saved_keep') : ''); ?>">
                                <div class="clm-small"><?php echo e(t('contracts.ds_f_hmac_help')); ?></div></div>
                        </div>
                        <button type="submit" class="clm-btn" id="dsSave"><?php echo e(t('contracts.ds_save')); ?></button>
                    </form>
                    <?php if ($ds['enabled'] === '1'): ?>
                    <form method="post" action="legal-clm-settings.php" id="dsTestForm" style="margin-top:8px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ds_test">
                        <button type="submit" class="clm-btn clm-btn-outline" id="dsTest"><?php echo e(t('contracts.cs_test')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($ds['private_key'] !== '' || $ds['hmac_key'] !== ''): ?>
                    <form method="post" action="legal-clm-settings.php" class="pb-delete" id="dsClear">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ds_clear">
                        <label><input type="checkbox" name="confirm_clear" value="1" required> <?php echo e(t('contracts.ds_confirm_clear')); ?></label>
                        <button type="submit" class="clm-btn clm-btn-danger"><?php echo e(t('contracts.ds_clear')); ?></button>
                    </form>
                    <?php endif; ?>
                </section>

                <details class="cs-card" id="dsSteps">
                    <summary><strong><?php echo e(t('contracts.ds_steps_heading')); ?></strong></summary>
                    <ol class="cs-steps">
                        <li><?php echo e(t('contracts.ds_step1')); ?></li>
                        <li><?php echo e(t('contracts.ds_step2')); ?></li>
                        <li><?php echo e(t('contracts.ds_step3')); ?><?php if ($dsConsent !== ''): ?><br><a href="<?php echo e($dsConsent); ?>" target="_blank" rel="noopener noreferrer" id="dsConsentLink"><?php echo e(t('contracts.ds_consent_link')); ?></a><?php endif; ?></li>
                        <li><?php echo e(t('contracts.ds_step4')); ?></li>
                        <li><?php echo e(t('contracts.ds_step5')); ?><br><code>account.docusign.com</code> <code>account-d.docusign.com</code> <code>*.docusign.net</code></li>
                        <li><?php echo e(t('contracts.ds_step6')); ?></li>
                    </ol>
                    <p class="clm-small"><?php echo e(t('contracts.ds_limits')); ?></p>
                    <p class="clm-small"><?php echo e(t('contracts.ds_trademark')); ?></p>
                </details>
