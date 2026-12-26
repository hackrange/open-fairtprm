<?php // vendor-onboarding: Documents tab, ISO 27001 certificates and who confirmed them. Data: post-certificate-check.php.
if ($vendorCertificates): $certDay = fn(string $d): string => date('M j, Y', strtotime($d)); ?>
                        <section class="reg-card" id="certificatesCard">
                            <h4><?php echo e(t('vendor-onboarding.cert_heading')); ?></h4>
                            <p><?php echo e(t('vendor-onboarding.cert_help')); ?></p>
                            <?php foreach ($vendorCertificates as $cert): ?>
                            <div class="reg-row" data-certificate="<?php echo e($cert['subject']); ?>" data-state="<?php echo e($cert['state']); ?>">
                                <div>
                                    <div class="reg-name"><?php echo e($cert['name'] !== '' ? $cert['name'] : t('vendor-onboarding.cert_questionnaire')); ?></div>
                                    <div><?php echo e(match ($cert['state']) { 'expired' => t('vendor-onboarding.cert_expired_on', $certDay($cert['expiry'])), 'scope' => t('vendor-onboarding.cert_scope'),
                                        'undated' => t('vendor-onboarding.cert_undated'), 'future' => t('vendor-onboarding.cert_future', $certDay($cert['starts'])), default => t('vendor-onboarding.cert_until', $certDay($cert['expiry'])) }); ?></div>
                                    <?php if ($cert['changed'] && $cert['state'] === 'unconfirmed'): ?><div class="reg-changed"><?php echo e(t('vendor-onboarding.cert_changed')); ?></div><?php endif; ?>
                                    <div class="reg-meta"><?php
                                        if ($cert['check']) echo e(t('vendor-onboarding.cert_by', $cert['check']['full_name'] ?? '-', ContractService::localTime((string)$cert['check']['decided_at'])));
                                        elseif ($cert['state'] === 'unconfirmed') echo e(t('vendor-onboarding.cert_waiting')); ?>
                                        <a href="<?php echo e($cert['link']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(t('vendor-onboarding.cert_open')); ?></a></div>
                                </div>
                                <?php if ($canCheckCertificates && ($cert['check'] || $cert['state'] === 'unconfirmed')): ?>
                                <form method="post" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=documents">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="certificate_check" value="<?php echo e($cert['subject']); ?>">
                                    <input type="hidden" name="certificate_print" value="<?php echo e($cert['print']); ?>">
                                    <button type="submit" name="certificate_action" value="<?php echo $cert['check'] ? 'undo' : 'confirm'; ?>"><?php echo e(t('vendor-onboarding.' . ($cert['check'] ? 'cert_undo' : 'cert_confirm'))); ?></button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </section>
<?php endif; ?>
