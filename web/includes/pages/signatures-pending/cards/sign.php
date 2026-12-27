<?php // Pending Signatures: review and sign one contract with the stored signature. Page scope variables. ?>
                <section class="sa-card" id="saSign" data-signer="<?php echo (int)$saView['signer_id']; ?>">
                    <h2><?php echo e(t('contracts.sa_sign_heading', $saView['title'])); ?></h2>
                    <?php if ($saFlashInCard): ?><div class="clm-banner clm-banner-err" id="saFlash" role="alert"><?php echo e(t($saFlash[1])); ?></div><?php endif; ?>
                    <p class="sa-muted"><?php echo e(t('contracts.sa_sign_meta', (int)$saView['version_no'], (int)$saView['pages'], (string)$saView['from'], ContractService::localTime((string)$saView['expires_at']))); ?></p>
                    <?php if ($saView['message'] !== ''): ?><blockquote class="sa-msg"><?php echo nl2br(e($saView['message'])); ?></blockquote><?php endif; ?>
                    <ul class="sa-signers">
                        <?php foreach ($saView['signers'] as $o): ?>
                        <li<?php echo $o['me'] ? ' class="me"' : ''; ?>><?php echo e($o['name']); ?><?php echo $o['company'] !== '' ? ' · ' . e($o['company']) : ''; ?>
                            <span class="clm-rn-pill<?php echo $o['signed'] ? ' lvl-none' : ''; ?>"><?php echo e(t($o['signed'] ? 'contracts.sa_has_signed' : ($o['me'] ? 'contracts.sa_you' : 'contracts.sa_waiting'))); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><a class="clm-btn clm-btn-outline" id="saOpenDoc" href="api/signature-pending-file.php?s=<?php echo (int)$saView['signer_id']; ?>" target="_blank" rel="noopener"><?php echo e(t('contracts.sa_open_doc')); ?></a>
                        <span class="sa-muted" id="saDocState" data-viewed="<?php echo $saView['viewed'] ? '1' : '0'; ?>" data-viewed-text="<?php echo e(t('contracts.sa_doc_viewed')); ?>"><?php echo e(t($saView['viewed'] ? 'contracts.sa_doc_viewed' : 'contracts.sa_doc_first')); ?></span></p>
                    <p class="sa-muted"><?php echo e($saView['placement'] ? t('contract-sign.placed_pages', implode(', ', $saView['placement'])) : t('contract-sign.placed_page')); ?> SHA-256 <code><?php echo e(substr($saView['sha256'], 0, 16)); ?>…</code></p>
                    <?php if (!$saSig): ?>
                    <div class="clm-banner clm-banner-err" id="saNeedSig"><?php echo e(t('contracts.sa_need_sig')); ?> <a href="#saMySig"><?php echo e(t('contracts.sa_set_up')); ?></a></div>
                    <?php else: ?>
                    <form method="post" action="signatures-pending.php" id="saSignForm" class="sa-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="sign">
                        <input type="hidden" name="signer_id" value="<?php echo (int)$saView['signer_id']; ?>">
                        <input type="hidden" name="doc_sha256" value="<?php echo e($saView['sha256']); ?>">
                        <div class="sa-sigbox"><img src="api/my-signature.php" alt="<?php echo e(t('contracts.sa_sig_alt')); ?>" id="saSigImg"></div>
                        <label for="sa_title"><?php echo e(t('contract-sign.signed_title_label')); ?></label>
                        <input id="sa_title" name="signed_title" maxlength="200" value="<?php echo e((string)($saSig['title'] ?: $saView['title_given'])); ?>">
                        <p class="sa-consent"><?php echo e(ContractSignatureService::consentText()); ?></p>
                        <label class="sa-check"><input type="checkbox" name="intent" value="1" required id="sa_intent"> <?php echo e(t('contract-sign.intent', $saView['title'], substr($saView['sha256'], 0, 12))); ?></label>
                        <?php if ($saView['nda']): ?>
                        <label class="sa-check" id="saNda"><input type="checkbox" name="nda_read" value="1" required id="sa_nda"> <span><?php echo e(t('contracts.sa_nda_read')); ?><br><strong><?php echo nl2br(e(implode("\n", $saView['nda']))); ?></strong></span></label>
                        <?php endif; ?>
                        <div class="sa-auth">
                            <div><label for="sa_pw"><?php echo e(t('contracts.sa_password')); ?></label><input id="sa_pw" type="password" name="password" required autocomplete="current-password"></div>
                            <?php if ($saTotp): ?><div><label for="sa_otp"><?php echo e(t('contracts.sa_otp')); ?></label><input id="sa_otp" name="otp" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autocomplete="one-time-code"></div><?php endif; ?>
                        </div>
                        <p class="sa-muted"><?php echo e(t('contracts.sa_auth_help')); ?></p>
                        <button type="submit" class="clm-btn" id="saSignBtn"<?php echo $saView['viewed'] ? '' : ' disabled'; ?>><?php echo e(t('contracts.sa_sign_btn')); ?></button>
                    </form>
                    <?php endif; ?>
                    <details class="sa-decline" id="saDecline">
                        <summary><?php echo e(t('contracts.sa_decline')); ?></summary>
                        <form method="post" action="signatures-pending.php" class="sa-form">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="decline">
                            <input type="hidden" name="signer_id" value="<?php echo (int)$saView['signer_id']; ?>">
                            <label for="sa_reason"><?php echo e(t('contract-sign.decline_reason')); ?></label>
                            <textarea id="sa_reason" name="reason" maxlength="2000" required rows="3"></textarea>
                            <div class="sa-auth">
                                <div><label for="sa_pw2"><?php echo e(t('contracts.sa_password')); ?></label><input id="sa_pw2" type="password" name="password" required autocomplete="current-password"></div>
                                <?php if ($saTotp): ?><div><label for="sa_otp2"><?php echo e(t('contracts.sa_otp')); ?></label><input id="sa_otp2" name="otp" inputmode="numeric" maxlength="7" required autocomplete="one-time-code"></div><?php endif; ?>
                            </div>
                            <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.sa_decline_btn')); ?></button>
                        </form>
                    </details>
                </section>
