<?php /*
   includes/admin/version.php: Docker mode: how to upgrade by replacing the container with the new image, and a
   warning when this container was upgraded in place and so still runs an older image's OS packages. A container
   on the older database server (MariaDB before 11) is told that newer images change the operating system and
   the database server, which the Upgrade button does not do. The steps
   open in a dialog of their own, which closes only from its Close buttons or Escape, never from a click outside it.
   Included in place; runs in the page's scope.
*/
$ugState = versionImageState($webRoot);
// The version the steps aim at: the newest one the registry lists, else the one installed.
$ugTarget = !empty($newerVersions) ? (string)$newerVersions[0]['version'] : (string)$currentVersion;
$ugTarget = ltrim(trim($ugTarget), 'vV');
$ugTarget = preg_match('/^[0-9]+(\.[0-9]+){1,3}$/', $ugTarget) ? $ugTarget : '';
$ugImage = $registryHost . '/' . $dockerImageName . ':v' . ($ugTarget !== '' ? $ugTarget : 'X.Y.Z');
$ugHost = preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/', (string)gethostname()) ? (string)gethostname() : 'CONTAINER';
$ugFiles = versionBuildTimeLabel($ugState['files_built']);
$ugImageBuilt = versionBuildTimeLabel($ugState['image_built']);
// 3.1.0 moved the image to Ubuntu 26.04 with MariaDB 11.8; an image without the record is older than that.
$ugOldDb = versionDbServerMajor($ugState['packages']) < 11;
$ugCode = 'display:block; margin:6px 0 4px; padding:8px 12px; background:#0f172a; color:#e2e8f0; border-radius:6px; font-family:Menlo,Consolas,monospace; font-size:12.5px; white-space:pre-wrap; word-break:break-all;';
?>
<div class="card" id="upgradeGuide" data-in-place="<?php echo $ugState['in_place'] ? '1' : '0'; ?>">
    <h3><?php echo e(t('admin_version.ug_heading')); ?></h3>
    <?php if ($ugState['in_place']): ?>
    <div class="alert alert-warning" id="upgradeGuideWarning" style="margin-bottom: 14px;">
        <strong><?php echo e(t('admin_version.ug_warn_title')); ?></strong><br>
        <?php echo e($ugImageBuilt !== ''
            ? t('admin_version.ug_warn_dated', $ugFiles, $ugImageBuilt)
            : t('admin_version.ug_warn_undated', $ugFiles)); ?>
        <?php echo e(t('admin_version.ug_warn_fix')); ?>
    </div>
    <?php endif; ?>
    <?php if ($ugOldDb): ?>
    <div class="alert alert-warning" id="upgradeGuideDbNotice" style="margin-bottom: 14px;">
        <strong><?php echo e(t('admin_version.ug_db_title')); ?></strong><br>
        <?php echo e(t('admin_version.ug_db_body')); ?>
    </div>
    <?php endif; ?>
    <p style="color: #555; font-size: 13px; margin: 0 0 12px;"><?php echo e(t('admin_version.ug_intro')); ?></p>
    <button type="button" class="btn btn-primary" id="upgradeGuideOpen"><?php echo e(t('admin_version.ug_open')); ?></button>
</div>

<!-- Not a .modal: the page-wide modal handling closes those on an outside click, and these steps are read
     while typing in a terminal next to the browser. -->
<div id="upgradeGuideModal" role="dialog" aria-modal="true" aria-labelledby="upgradeGuideTitle" hidden
     style="position: fixed; inset: 0; z-index: 10050; background: rgba(15, 23, 42, 0.6); overflow-y: auto; padding: 30px 16px;">
    <div id="upgradeGuideDialog" style="max-width: 820px; margin: 0 auto; background: #ffffff; border-radius: 10px; padding: 24px 28px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);">
        <div style="display: flex; justify-content: space-between; align-items: start; gap: 16px; margin-bottom: 12px;">
            <h3 id="upgradeGuideTitle" style="margin: 0; font-size: 20px; line-height: 1.3; color: var(--theme-header-color);"><?php echo e(t('admin_version.ug_heading')); ?></h3>
            <button type="button" class="btn btn-secondary upgrade-guide-close" aria-label="<?php echo e(t('admin_version.ug_close')); ?>" style="padding: 2px 10px; font-size: 18px; line-height: 1.2;">&times;</button>
        </div>
    <ol id="upgradeGuideSteps" style="font-size: 13px; color: #374151; line-height: 1.6; padding-left: 20px; margin: 0;">
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_host')); ?>
                <code style="<?php echo $ugCode; ?>">docker inspect -f '{{ index .Config.Labels "com.docker.compose.project.working_dir" }}' <?php echo e($ugHost); ?></code>
                <?php echo e(t('admin_version.ug_step_cd')); ?>
                <code style="<?php echo $ugCode; ?>">cd /path/printed/above</code>
            </li>
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_backup')); ?>
                <a href="admin.php?section=backup" target="_blank" rel="noopener" style="color: #2563eb; text-decoration: underline; font-weight: 600;"><?php echo e(t('admin.nav_database_backup')); ?></a>
                <div id="upgradeGuideDbStep" style="margin-top: 8px; padding: 8px 12px; background: #fffbeb; border-left: 3px solid #d97706; border-radius: 4px;">
                    <strong><?php echo e(t('admin_version.ug_step_db_title')); ?></strong>
                    <?php echo e(t('admin_version.ug_step_db')); ?>
                </div>
            </li>
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_tag')); ?>
                <code style="<?php echo $ugCode; ?>">image: <?php echo e($ugImage); ?></code>
            </li>
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_pull')); ?>
                <code style="<?php echo $ugCode; ?>">docker compose pull</code>
                <?php echo e(t('admin_version.ug_step_login', $registryHost)); ?>
            </li>
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_up')); ?>
                <code style="<?php echo $ugCode; ?>">docker compose up -d</code>
                <strong><?php echo e(t('admin_version.ug_step_never')); ?></strong>
            </li>
            <li style="margin-bottom: 10px;"><?php echo e(t('admin_version.ug_step_check')); ?>
                <code style="<?php echo $ugCode; ?>">docker compose ps</code>
                <?php echo e(t('admin_version.ug_step_check2')); ?>
            </li>
            <li><?php echo e(t('admin_version.ug_step_prune')); ?>
                <code style="<?php echo $ugCode; ?>">docker image prune -f</code>
            </li>
        </ol>
        <p style="color: #6b7280; font-size: 12px; margin: 12px 0 0;"><?php echo e(t('admin_version.ug_note_legacy')); ?></p>
        <?php if ($ugState['packages']): ?>
        <details style="margin-top: 12px;">
            <summary style="cursor: pointer; font-size: 13px; color: #6b7280;"><?php echo e($ugImageBuilt !== '' ? t('admin_version.ug_packages_dated', $ugImageBuilt) : t('admin_version.ug_packages')); ?></summary>
            <code id="upgradeGuidePackages" style="<?php echo $ugCode; ?>"><?php echo e(implode("\n", $ugState['packages'])); ?></code>
        </details>
        <?php endif; ?>
        <div style="display: flex; justify-content: flex-end; padding-top: 15px; margin-top: 15px; border-top: 1px solid #e5e7eb;">
            <button type="button" class="btn btn-primary upgrade-guide-close"><?php echo e(t('admin_version.ug_close')); ?></button>
        </div>
    </div>
</div>
<script nonce="<?php echo cspNonce(); ?>">
(function () {
    var modal = document.getElementById('upgradeGuideModal'), open = document.getElementById('upgradeGuideOpen');
    if (!modal || !open) return;
    function show(on) { modal.hidden = !on; document.body.style.overflow = on ? 'hidden' : ''; if (!on) open.focus(); }
    open.addEventListener('click', function () { show(true); modal.querySelector('.upgrade-guide-close').focus(); });
    modal.querySelectorAll('.upgrade-guide-close').forEach(function (b) { b.addEventListener('click', function () { show(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) show(false); });
})();
</script>
