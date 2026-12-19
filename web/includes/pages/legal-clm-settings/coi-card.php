<?php
// CLM Settings: who receives the certificate of insurance expiry emails. Page scope ($db, $csrfToken, $rsGroups).
$coiNotify = (new VendorCoiService($db))->notifySettings();
?>
                <section class="cs-card" id="coiSettings">
                    <h2><?php echo e(t('contracts.coi_rs_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.coi_rs_intro')); ?></p>
                    <form method="post" action="legal-clm-settings.php" id="coiRsForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="coi">
                        <fieldset style="border:0; padding:0; margin:0 0 10px;"><legend style="font-size:13px; font-weight:500;"><?php echo e(t('contracts.coi_rs_groups')); ?></legend>
                            <?php foreach ($rsGroups as $rg): ?>
                            <label style="display:inline-flex; gap:6px; align-items:center; margin:4px 14px 0 0; font-size:13px;"><input type="checkbox" name="groups[]" value="<?php echo e($rg['group_name']); ?>"<?php echo in_array($rg['group_name'], $coiNotify['groups'], true) ? ' checked' : ''; ?>> <?php echo e($rg['display_name'] ?: $rg['group_name']); ?></label>
                            <?php endforeach; ?>
                        </fieldset>
                        <label for="coi_rs_emails"><?php echo e(t('contracts.coi_rs_emails')); ?></label>
                        <textarea id="coi_rs_emails" name="emails" rows="2" maxlength="5000" style="width:100%;"><?php echo e(implode(', ', $coiNotify['emails'])); ?></textarea>
                        <p class="clm-small" style="margin:2px 0 10px;"><?php echo e(t('contracts.coi_rs_help')); ?></p>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.save')); ?></button>
                    </form>
                </section>
