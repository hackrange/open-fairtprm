<?php
// CLM Settings: the Acrobat Sign connector (administrators). Page scope ($db, $csrfToken, csMsg()).
$as = AdobeSignClient::config();
$asReady = AdobeSignClient::ready($as);
$asCheck = json_decode($as['check_result'], true);
$asRedirectUri = baseUrl('legal-clm-settings.php');
$asHookOk = str_starts_with(baseUrl('api/adobesign-webhook.php'), 'https://');
?>
                <section class="cs-card" id="adobesign">
                    <h2><?php echo e(t('contracts.as_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.as_intro')); ?></p>
                    <div class="cs-status" id="asStatus">
                        <?php if ($asReady): ?>
                        <span class="clm-pill cs-on"><?php echo e(t('contracts.cs_connected')); ?></span>
                        <span><?php echo e(t('contracts.as_connected_to', $as['account_email'] !== '' ? $as['account_email'] : '-', preg_replace('#^https?://#', '', $as['api_base']))); ?></span>
                        <?php elseif ($as['enabled'] === '1'): ?>
                        <span class="clm-pill cs-bad"><?php echo e(t('contracts.cs_not_connected')); ?></span>
                        <?php if ($as['refresh_token'] === ''): ?><span id="asNeedsSignin"><?php echo e(t('contracts.as_needs_signin')); ?></span>
                        <?php elseif (is_array($asCheck) && empty($asCheck['ok'])): ?><span><?php echo e(csMsg((string)($asCheck['error'] ?? 'contracts.err_generic'), (string)($asCheck['detail'] ?? ''))); ?></span><?php endif; ?>
                        <?php else: ?>
                        <span class="clm-pill cs-off"><?php echo e(t('contracts.cs_off')); ?></span>
                        <?php endif; ?>
                        <?php if ($as['checked_at'] !== ''): ?><span class="clm-small"><?php echo e(t('contracts.cs_checked', ContractService::localTime($as['checked_at']))); ?></span><?php endif; ?>
                        <?php if ($as['webhook'] === '1'): ?><span class="clm-small" id="asHookState"><?php echo e(t($as['webhook_id'] !== '' ? 'contracts.as_hook_on' : 'contracts.as_hook_pending')); ?></span><?php endif; ?>
                    </div>

                    <form method="post" action="legal-clm-settings.php" id="asForm" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="as_save">
                        <div class="clm-grid">
                            <div class="wide"><label style="display:flex; gap:6px; align-items:center; font-weight:500;"><input type="checkbox" name="enabled" id="asEnabled" value="1" style="width:auto;"<?php echo $as['enabled'] === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.as_f_enabled')); ?></label></div>
                            <div><label for="asClient"><?php echo e(t('contracts.as_f_client')); ?></label>
                                <input id="asClient" name="client_id" maxlength="200" value="<?php echo e($as['client_id']); ?>"></div>
                            <div><label for="asSecret"><?php echo e(t('contracts.as_f_secret')); ?></label>
                                <input id="asSecret" name="client_secret" type="password" autocomplete="new-password" maxlength="200" placeholder="<?php echo e($as['client_secret'] !== '' ? t('contracts.cs_saved_keep') : ''); ?>"></div>
                            <div class="wide"><label for="asAuthHost"><?php echo e(t('contracts.as_f_host')); ?></label>
                                <input id="asAuthHost" name="auth_host" maxlength="300" placeholder="<?php echo e(AdobeSignClient::AUTH_HOST); ?>" value="<?php echo e($as['auth_host']); ?>">
                                <div class="clm-small"><?php echo e(t('contracts.as_f_host_help')); ?></div></div>
                            <div class="wide"><label><?php echo e(t('contracts.as_f_redirect')); ?></label>
                                <code id="asRedirectUri"><?php echo e($asRedirectUri); ?></code>
                                <div class="clm-small"><?php echo e(t('contracts.as_f_redirect_help')); ?></div></div>
                            <div class="wide"><label><?php echo e(t('contracts.as_f_scopes')); ?></label>
                                <code id="asScopes"><?php echo e(AdobeSignClient::SCOPE); ?></code>
                                <div class="clm-small"><?php echo e(t('contracts.as_f_scopes_help')); ?></div></div>
                            <div class="wide"><label style="display:flex; gap:6px; align-items:center; font-weight:500;"><input type="checkbox" name="webhook" id="asWebhook" value="1" style="width:auto;"<?php echo $as['webhook'] === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.as_f_webhook')); ?></label>
                                <div class="clm-small"><?php echo e(t('contracts.as_f_webhook_help')); ?></div>
                                <?php if (!$asHookOk): ?><div class="clm-small" id="asHookHttp"><?php echo e(t('contracts.as_err_webhook_https')); ?></div><?php endif; ?></div>
                        </div>
                        <button type="submit" class="clm-btn" id="asSave"><?php echo e(t('contracts.as_save')); ?></button>
                    </form>
                    <?php if ($as['client_id'] !== '' && $as['client_secret'] !== ''): ?>
                    <div id="asConnectForm" style="margin-top:8px;">
                        <a class="clm-btn<?php echo $asReady ? ' clm-btn-outline' : ''; ?>" id="asConnect" href="legal-clm-settings.php?as_connect=1&amp;t=<?php echo e(rawurlencode($csrfToken)); ?>"><?php echo e(t($as['refresh_token'] !== '' ? 'contracts.as_reconnect' : 'contracts.as_connect')); ?></a>
                        <span class="clm-small"><?php echo e(t('contracts.as_connect_help')); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($as['refresh_token'] !== ''): ?>
                    <form method="post" action="legal-clm-settings.php" id="asTestForm" style="margin-top:8px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="as_test">
                        <button type="submit" class="clm-btn clm-btn-outline" id="asTest"><?php echo e(t('contracts.cs_test')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($as['client_secret'] !== '' || $as['refresh_token'] !== ''): ?>
                    <form method="post" action="legal-clm-settings.php" class="pb-delete" id="asClear">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="as_clear">
                        <label><input type="checkbox" name="confirm_clear" value="1" required> <?php echo e(t('contracts.as_confirm_clear')); ?></label>
                        <button type="submit" class="clm-btn clm-btn-danger"><?php echo e(t('contracts.as_clear')); ?></button>
                    </form>
                    <?php endif; ?>
                </section>

                <details class="cs-card" id="asSteps">
                    <summary><strong><?php echo e(t('contracts.as_steps_heading')); ?></strong></summary>
                    <ol class="cs-steps">
                        <li><?php echo e(t('contracts.as_step1')); ?></li>
                        <li><?php echo e(t('contracts.as_step2')); ?></li>
                        <li><?php echo e(t('contracts.as_step3')); ?><br><code>user_read agreement_read agreement_write agreement_send webhook_read webhook_write</code></li>
                        <li><?php echo e(t('contracts.as_step4')); ?></li>
                        <li><?php echo e(t('contracts.as_step5')); ?><br><code>secure.adobesign.com</code> <code>*.adobesign.com</code> <code>*.echosign.com</code></li>
                        <li><?php echo e(t('contracts.as_step6')); ?></li>
                    </ol>
                    <p class="clm-small"><?php echo e(t('contracts.as_limits')); ?></p>
                    <p class="clm-small"><?php echo e(t('contracts.as_trademark')); ?></p>
                </details>
