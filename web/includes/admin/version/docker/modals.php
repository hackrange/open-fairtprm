<?php /*
   includes/admin/version.php: Docker mode: the upgrade and redeploy confirmation modals. Included in place; runs in
   the page's scope.
*/ ?>
<!-- Docker Upgrade Modal -->
<div id="dockerUpgradeModal" class="modal">
    <div class="modal-content" style="max-width: 550px;">
        <span class="close" data-close="dockerUpgradeModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_version.confirm_docker_upgrade_heading')); ?></h3>

        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <div style="display: flex; align-items: start; gap: 10px;">
                <span style="font-size: 20px;">&#10003;</span>
                <div>
                    <strong style="color: #166534;"><?php echo e(t('admin_version.settings_safe_heading')); ?></strong>
                    <p style="margin: 5px 0 0; font-size: 13px; color: #15803d;">
                        <?php echo e(t('admin_version.settings_safe_detail_upgrade')); ?>
                    </p>
                </div>
            </div>
        </div>

        <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <strong style="color: #92400e;"><?php echo e(t('admin_version.what_happens_label')); ?></strong>
            <ul style="margin: 8px 0 0; padding-left: 20px; font-size: 13px; color: #78350f;">
                <li><?php echo e(t('admin_version.step_backup_auto')); ?></li>
                <li><?php echo e(t('admin_version.step_archive_applied')); ?></li>
                <li><?php echo e(t('admin_version.step_symlinks_restored')); ?></li>
                <li><?php echo e(t('admin_version.step_sql_applied')); ?></li>
            </ul>
        </div>

        <p style="color: #666; margin-bottom: 15px;">
            <?php echo e(t('admin_version.upgrading_to_label')); ?> <strong id="docker_upgrade_version_display" style="color: #333;"></strong>
        </p>

        <div class="form-group" style="margin-bottom: 20px;">
            <label for="docker_upgrade_confirm_input" style="font-weight: 500;"><?php echo t('admin_version.type_upgrade_confirm_label'); ?></label>
            <input type="text" id="docker_upgrade_confirm_input" class="form-control" placeholder="<?php echo e(t('admin_version.type_upgrade_confirm_placeholder')); ?>" autocomplete="off">
        </div>

        <form method="POST" action="admin.php?section=version" id="dockerUpgradeForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="docker_upgrade_target_version" name="target_version" value="">
            <input type="hidden" name="perform_docker_upgrade" value="1">

            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <button type="button" class="btn" style="background: #6b7280; color: white;" data-close="dockerUpgradeModal"><?php echo e(t('admin_version.cancel_button')); ?></button>
                <button type="button" id="dockerConfirmUpgradeBtn" class="btn btn-primary" disabled><?php echo e(t('admin_version.upgrade_button')); ?></button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var modal        = document.getElementById('dockerUpgradeModal');
    var confirmInput = document.getElementById('docker_upgrade_confirm_input');
    var confirmBtn   = document.getElementById('dockerConfirmUpgradeBtn');
    var verDisplay   = document.getElementById('docker_upgrade_version_display');
    var hiddenVer    = document.getElementById('docker_upgrade_target_version');
    var form         = document.getElementById('dockerUpgradeForm');

    function openModal(version) {
        verDisplay.textContent = 'v' + version;
        hiddenVer.value = version;
        confirmInput.value = '';
        confirmBtn.disabled = true;
        modal.style.display = 'flex';
    }

    document.querySelectorAll('.docker-upgrade-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openModal(this.getAttribute('data-version'));
        });
    });

    if (confirmInput) {
        confirmInput.addEventListener('input', function() {
            confirmBtn.disabled = (this.value !== 'UPGRADE');
        });
    }

    if (confirmBtn && form) {
        confirmBtn.addEventListener('click', function() {
            if (confirmInput.value !== 'UPGRADE') return;
            confirmBtn.disabled = true;
            confirmBtn.textContent = <?php echo json_encode(t('admin_version.js_upgrading_progress')); ?>;
            form.submit();
        });
    }
})();
</script>

<!-- Docker Redeploy Modal -->
<div id="dockerRedeployModal" class="modal">
    <div class="modal-content" style="max-width: 550px;">
        <span class="close" data-close="dockerRedeployModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_version.confirm_redeploy_heading')); ?></h3>

        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <div style="display: flex; align-items: start; gap: 10px;">
                <span style="font-size: 20px;">&#10003;</span>
                <div>
                    <strong style="color: #166534;"><?php echo e(t('admin_version.settings_safe_heading')); ?></strong>
                    <p style="margin: 5px 0 0; font-size: 13px; color: #15803d;">
                        <?php echo e(t('admin_version.settings_safe_detail_redeploy')); ?>
                    </p>
                </div>
            </div>
        </div>

        <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <strong style="color: #92400e;"><?php echo e(t('admin_version.what_happens_label')); ?></strong>
            <ul style="margin: 8px 0 0; padding-left: 20px; font-size: 13px; color: #78350f;">
                <li><?php echo e(t('admin_version.step_backup_auto')); ?></li>
                <li><?php echo e(t('admin_version.step_reapply_files')); ?></li>
                <li><?php echo e(t('admin_version.step_symlinks_restored')); ?></li>
                <li><?php echo e(t('admin_version.step_sql_opcache')); ?></li>
            </ul>
        </div>

        <p style="color: #666; margin-bottom: 15px;">
            <?php echo e(t('admin_version.reapplying_label')); ?> <strong id="docker_redeploy_version_display" style="color: #333;"></strong>
        </p>

        <div class="form-group" style="margin-bottom: 20px;">
            <label for="docker_redeploy_confirm_input" style="font-weight: 500;"><?php echo t('admin_version.type_redeploy_confirm_label'); ?></label>
            <input type="text" id="docker_redeploy_confirm_input" class="form-control" placeholder="<?php echo e(t('admin_version.type_redeploy_confirm_placeholder')); ?>" autocomplete="off">
        </div>

        <form method="POST" action="admin.php?section=version" id="dockerRedeployForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="docker_redeploy_target_version" name="target_version" value="">
            <input type="hidden" name="perform_docker_redeploy" value="1">

            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <button type="button" class="btn" style="background: #6b7280; color: white;" data-close="dockerRedeployModal"><?php echo e(t('admin_version.cancel_button')); ?></button>
                <button type="button" id="dockerConfirmRedeployBtn" class="btn btn-primary" disabled><?php echo e(t('admin_version.redeploy_button_label')); ?></button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var modal        = document.getElementById('dockerRedeployModal');
    var confirmInput = document.getElementById('docker_redeploy_confirm_input');
    var confirmBtn   = document.getElementById('dockerConfirmRedeployBtn');
    var verDisplay   = document.getElementById('docker_redeploy_version_display');
    var hiddenVer    = document.getElementById('docker_redeploy_target_version');
    var form         = document.getElementById('dockerRedeployForm');

    function openModal(version) {
        verDisplay.textContent = 'v' + version;
        hiddenVer.value = version;
        confirmInput.value = '';
        confirmBtn.disabled = true;
        modal.style.display = 'flex';
    }

    document.querySelectorAll('.docker-redeploy-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openModal(this.getAttribute('data-version'));
        });
    });

    if (confirmInput) {
        confirmInput.addEventListener('input', function() {
            confirmBtn.disabled = (this.value !== 'REDEPLOY');
        });
    }

    if (confirmBtn && form) {
        confirmBtn.addEventListener('click', function() {
            if (confirmInput.value !== 'REDEPLOY') return;
            confirmBtn.disabled = true;
            confirmBtn.textContent = <?php echo json_encode(t('admin_version.js_redeploying_progress')); ?>;
            form.submit();
        });
    }
})();
</script>
