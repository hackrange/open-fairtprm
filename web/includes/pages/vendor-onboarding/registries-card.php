<?php // vendor-onboarding: Documents tab, what public registries list for this vendor. Data: post-registry-match.php.
if ($vendorRegistries !== null):
    $regRow = function (array $r) use ($canDecideRegistry, $requestId, $csrfToken): void {
        $actions = match ($r['decision']) { 'confirmed' => $r['changed'] && $r['listed'] ? ['confirm' => 'reg_accept', 'undo' => 'reg_undo'] : ['undo' => 'reg_undo'],
            'rejected' => ['undo' => 'reg_undo'], default => ['confirm' => 'reg_confirm', 'reject' => 'reg_reject'] }; ?>
                            <div class="reg-row" data-entry="<?php echo (int)$r['id']; ?>" data-state="<?php echo e($r['decision'] ?? 'suggested'); ?>">
                                <div>
                                    <div class="reg-name"><?php echo e($r['provider']); ?> &middot; <?php echo e($r['service']); ?></div>
                                    <div><?php echo e($r['status']); ?><?php if ($r['level'] !== '') echo ' &middot; ' . e(t('vendor-onboarding.reg_level', $r['level'])); ?><?php
                                        if ($r['listed_on'] && $r['status'] === 'FedRAMP Authorized') echo ' &middot; ' . e(t('vendor-onboarding.reg_since', date('M j, Y', strtotime($r['listed_on'])))); ?></div>
                                    <?php if ($r['changed']): ?>
                                    <div class="reg-changed"><?php echo e($r['listed'] ? t('vendor-onboarding.reg_changed', trim($r['seen_status'] . ', ' . $r['seen_level'], ', ')) : t('vendor-onboarding.reg_removed')); ?></div>
                                    <?php endif; ?>
                                    <div class="reg-meta"><?php
                                        if ($r['decision'] !== null) echo e(t('vendor-onboarding.reg_by_' . $r['decision'], $r['decided_by_name'] ?? '-', ContractService::localTime((string)$r['decided_at'])));
                                        else echo e(t('vendor-onboarding.reg_why_' . $r['reason'])); ?>
                                        <a href="<?php echo e(PublicRegistries::link($r)); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(t('vendor-onboarding.reg_open')); ?></a></div>
                                </div>
                                <?php if ($canDecideRegistry): ?>
                                <form method="post" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=documents">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="registry_entry" value="<?php echo (int)$r['id']; ?>">
                                    <?php foreach ($actions as $value => $label): ?>
                                    <button type="submit" name="registry_action" value="<?php echo $value; ?>"><?php echo e(t('vendor-onboarding.' . $label)); ?></button>
                                    <?php endforeach; ?>
                                </form>
                                <?php endif; ?>
                            </div>
    <?php }; ?>
                        <section class="reg-card" id="registriesCard">
                            <h4><?php echo e(t('vendor-onboarding.reg_heading')); ?></h4>
                            <p><?php echo e(t('vendor-onboarding.reg_help')); ?></p>
                            <?php foreach (array_merge($vendorRegistries['confirmed'], $vendorRegistries['suggested']) as $regEntry) $regRow($regEntry); ?>
                            <p id="regChecked" style="margin-top: 10px;"><?php
                                if ($vendorRegistries['checked_at'] === null) echo e(t('vendor-onboarding.reg_not_yet'));
                                else echo e((!$vendorRegistries['confirmed'] && !$vendorRegistries['suggested'] ? t('vendor-onboarding.reg_none') . ' ' : '')
                                    . t('vendor-onboarding.reg_checked', ContractService::localTime($vendorRegistries['checked_at']))); ?>
                                <?php echo e(t('vendor-onboarding.reg_star')); ?>
                                <a href="https://cloudsecurityalliance.org/star/registry" target="_blank" rel="noopener noreferrer"><?php echo e(t('vendor-onboarding.reg_star_link')); ?></a></p>
                            <?php if ($vendorRegistries['rejected']): ?>
                            <details>
                                <summary><?php echo e(t('vendor-onboarding.reg_rejected', count($vendorRegistries['rejected']))); ?></summary>
                                <?php foreach ($vendorRegistries['rejected'] as $regEntry) $regRow($regEntry); ?>
                            </details>
                            <?php endif; ?>
                        </section>
<?php endif; ?>
