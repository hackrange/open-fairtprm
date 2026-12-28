<?php // CLM settings, card #holidays: company holidays, left out when an obligation is due after business days. Page scope variables; see legal-clm-settings.php. ?>
                <section class="cs-card" id="holidays">
                    <h2><?php echo e(t('contracts.ob_hd_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.ob_hd_help')); ?></p>
                    <form method="post" action="legal-clm-settings.php" id="hdForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="holidays">
                        <label class="pb-label" for="hd_days"><?php echo e(t('contracts.ob_hd_label')); ?></label>
                        <textarea id="hd_days" name="holidays" rows="6" maxlength="6000" placeholder="2027-01-01" style="width:100%; max-width:260px; font-family:monospace;"><?php echo e(implode("\n", ContractObligations::holidays())); ?></textarea>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.save')); ?></button></p>
                    </form>
                </section>
