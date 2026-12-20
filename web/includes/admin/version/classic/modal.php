<?php /*
   includes/admin/version.php: Classic mode: the upgrade confirmation modal. Included in place; runs in the page's
   scope.
*/ ?>
<!-- Upgrade Confirmation Modal -->
<div id="upgradeModal" class="modal">
    <div class="modal-content" style="max-width: 550px;">
        <span class="close" id="closeUpgradeModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_version.confirm_version_upgrade_heading')); ?></h3>

        <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <div style="display: flex; align-items: start; gap: 10px;">
                <span style="font-size: 20px;">&#9888;</span>
                <div>
                    <strong style="color: #92400e;"><?php echo e(t('admin_version.modify_files_heading')); ?></strong>
                    <p style="margin: 5px 0 0; font-size: 13px; color: #78350f;">
                        <?php echo e(t('admin_version.modify_files_detail')); ?>
                    </p>
                </div>
            </div>
        </div>

        <p style="color: #666; margin-bottom: 15px;">
            <?php echo e(t('admin_version.upgrading_to_label')); ?> <strong id="upgrade_version_display" style="color: #333;"></strong>
        </p>

        <div class="form-group" style="margin-bottom: 20px;">
            <label for="upgrade_confirm_input" style="font-weight: 500;"><?php echo t('admin_version.type_upgrade_confirm_label'); ?></label>
            <input type="text" id="upgrade_confirm_input" class="form-control" placeholder="<?php echo e(t('admin_version.type_upgrade_confirm_placeholder')); ?>" autocomplete="off">
        </div>

        <form method="POST" action="admin.php?section=version" id="upgradeForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="upgrade_target_version" name="target_version" value="">
            <input type="hidden" id="upgrade_target_filename" name="target_filename" value="">
            <input type="hidden" name="perform_version_upgrade" value="1">

            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <button type="button" class="btn btn-secondary" id="cancelUpgradeBtn"><?php echo e(t('admin_version.cancel_button')); ?></button>
                <button type="button" id="confirmUpgradeBtn" class="btn btn-primary" disabled><?php echo e(t('admin_version.upgrade_button')); ?></button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var targetSelect = document.getElementById('target_version');
    var openBtn = document.getElementById('openUpgradeModalBtn');
    var modal = document.getElementById('upgradeModal');
    var closeBtn = document.getElementById('closeUpgradeModal');
    var cancelBtn = document.getElementById('cancelUpgradeBtn');
    var confirmInput = document.getElementById('upgrade_confirm_input');
    var confirmBtn = document.getElementById('confirmUpgradeBtn');
    var versionDisplay = document.getElementById('upgrade_version_display');
    var hiddenVersion = document.getElementById('upgrade_target_version');
    var hiddenFilename = document.getElementById('upgrade_target_filename');
    var form = document.getElementById('upgradeForm');

    if (targetSelect && openBtn) {
        targetSelect.addEventListener('change', function() {
            openBtn.disabled = !this.value;
        });
    }

    function openModal() {
        if (!targetSelect || !targetSelect.value) return;
        var selected = targetSelect.options[targetSelect.selectedIndex];
        versionDisplay.textContent = 'v' + targetSelect.value;
        hiddenVersion.value = targetSelect.value;
        hiddenFilename.value = selected.getAttribute('data-filename') || '';
        confirmInput.value = '';
        confirmBtn.disabled = true;
        modal.style.display = 'flex';
    }

    function closeModal() {
        modal.style.display = 'none';
        confirmInput.value = '';
        confirmBtn.disabled = true;
    }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });
    }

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
