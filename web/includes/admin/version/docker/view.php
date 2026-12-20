<?php /*
   includes/admin/version.php: Docker mode: status, update server, redeploy, available and all versions, upgrade log.
   Included in place; runs in the page's scope.
*/ ?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_version.page_title')); ?></h1>
    <p><?php echo e(t('admin_version.subtitle_docker')); ?></p>
</div>

<!-- Current Status -->
<div class="card">
    <h3><?php echo e(t('admin_version.current_status_heading')); ?></h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.installed_version_label')); ?></div>
            <div style="font-size: 16px; font-weight: 600;">
                <span style="display: inline-block; padding: 2px 10px; background: #dbeafe; color: #1e40af; border-radius: 4px; font-size: 14px;"><?php echo e($currentVersion); ?></span>
            </div>
            <?php $vBuilt = getAppBuildDateLabel(); if ($vBuilt !== ''): ?>
            <div class="app-build-date" style="font-size: 12px; color: #6b7280; margin-top: 4px;"><?php echo e(t('admin_version.build_date', $vBuilt)); ?></div>
            <?php endif; ?>
        </div>
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.environment_label')); ?></div>
            <div style="font-size: 14px;">
                <span style="display: inline-block; padding: 2px 10px; background: #f3e8ff; color: #7c3aed; border-radius: 4px; font-size: 13px;"><?php echo e(t('admin_version.docker_container_badge')); ?></span>
            </div>
        </div>
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.latest_available_label')); ?></div>
            <div style="font-size: 14px;">
                <?php if ($registryError): ?>
                    <span style="color: #991b1b;"><?php echo e(t('admin_version.unable_to_check')); ?></span>
                <?php elseif (!empty($newerVersions)): ?>
                    <span style="color: #b45309;">v<?php echo e($newerVersions[0]['version']); ?> <?php echo e(t('admin_version.update_available_suffix')); ?></span>
                <?php elseif (!empty($allVersions)): ?>
                    <span style="color: #166534;"><?php echo e($currentVersion); ?> <?php echo e(t('admin_version.up_to_date_suffix')); ?></span>
                <?php else: ?>
                    <span style="color: #999;"><?php echo e(t('admin_version.no_versions_found')); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/upgrade-guide.php'; ?>

<!-- Update Server -->
<div class="card">
    <h3><?php echo e(t('admin_version.update_server_heading')); ?></h3>
    <p style="color: #555; font-size: 13px; margin: 0 0 14px;">
        Registry: <strong><?php echo e($registryHost); ?></strong>
    </p>
    <?php if ($registryUser !== ''): ?>
        <p style="color: #555; font-size: 13px; margin: 0 0 14px;">Authenticated as: <strong><?php echo e($registryUser); ?></strong></p>
    <?php endif; ?>
    <!-- Credentials form (host is locked — only user/pass are editable) -->
    <details style="margin-bottom: 16px;">
        <summary style="cursor: pointer; font-size: 13px; color: #6b7280;">Registry credentials (optional)</summary>
        <form method="POST" action="admin.php?section=version" style="margin-top: 12px;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="save_registry_credentials" value="1">
            <div style="display: flex; gap: 15px; max-width: 500px;">
                <div class="form-group" style="flex: 1;">
                    <label for="docker_registry_user"><?php echo e(t('admin_version.username_label')); ?></label>
                    <input type="text" id="docker_registry_user" name="docker_registry_user" class="form-control"
                           value="<?php echo e($registryUser); ?>"
                           placeholder="<?php echo e(t('admin_version.username_placeholder')); ?>" autocomplete="off">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="docker_registry_pass"><?php echo e(t('admin_version.password_label')); ?></label>
                    <input type="password" id="docker_registry_pass" name="docker_registry_pass" class="form-control"
                           value=""
                           placeholder="<?php echo e(t('admin_version.password_placeholder')); ?>" autocomplete="off">
                </div>
            </div>
            <button type="submit" class="btn btn-secondary" style="font-size: 13px; padding: 6px 14px;">Save credentials</button>
        </form>
    </details>
    <?php if ($registryError && $registryErrMsg): ?>
        <div class="alert alert-danger" style="margin-top: 10px;"><?php echo e($registryErrMsg); ?></div>
    <?php endif; ?>
</div>

<!-- Re-apply current version (redeploy) -->
<?php if (!$registryError): ?>
<div class="card">
    <h3><?php echo e(t('admin_version.reapply_heading')); ?></h3>
    <p style="color: #555; font-size: 14px; margin-top: 0;">
        <?php echo e(t('admin_version.reapply_desc_prefix')); ?><strong>v<?php echo e(ltrim($currentVersion, 'v')); ?></strong><?php echo t('admin_version.reapply_desc_suffix'); ?>
    </p>
    <button type="button" class="btn btn-primary docker-redeploy-btn"
            data-version="<?php echo e(ltrim($currentVersion, 'v')); ?>">
        <?php echo e(t('admin_version.redeploy_button_label')); ?> v<?php echo e(ltrim($currentVersion, 'v')); ?>
    </button>
</div>
<?php endif; ?>

<!-- Available Updates (only newer versions) -->
<?php if (!empty($newerVersions)): ?>
<div class="card">
    <h3><?php echo e(t('admin_version.available_updates_heading')); ?></h3>
    <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
        <strong style="color: #166534;">&#10003; <?php echo e(t('admin_version.settings_safe_heading')); ?></strong>
        <span style="font-size: 13px; color: #15803d;">
            <?php echo e(t('admin_version.settings_safe_detail_updates')); ?>
        </span>
    </div>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_version.th_version')); ?></th>
                <th><?php echo e(t('admin_version.th_image')); ?></th>
                <th><?php echo e(t('admin_version.th_status')); ?></th>
                <th style="width: 120px;"><?php echo e(t('admin_version.th_action')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($newerVersions as $nv): ?>
            <tr>
                <td><strong>v<?php echo e($nv['version']); ?></strong></td>
                <td style="font-size: 12px; color: #666;"><?php echo e($registryHost . '/' . $dockerImageName . ':v' . $nv['version']); ?></td>
                <td><span class="badge badge-blue"><?php echo e(t('admin_version.badge_available')); ?></span></td>
                <td>
                    <button type="button" class="btn btn-sm btn-primary docker-upgrade-btn"
                            data-version="<?php echo e($nv['version']); ?>"
                            data-registry="<?php echo e($registryHost); ?>">
                        <?php echo e(t('admin_version.upgrade_button')); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- All Registry Versions (reference) -->
<?php if (!empty($allVersions)): ?>
<div class="card">
    <h3><?php echo e(t('admin_version.all_registry_versions_heading')); ?></h3>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_version.th_tag')); ?></th>
                <th><?php echo e(t('admin_version.th_version')); ?></th>
                <th><?php echo e(t('admin_version.th_status')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allVersions as $av):
                $cmp = version_compare($av['version'], ltrim($currentVersion, 'v'));
            ?>
            <tr>
                <td><strong><?php echo e($av['tag']); ?></strong></td>
                <td>v<?php echo e($av['version']); ?></td>
                <td>
                    <?php if ($cmp === 0): ?>
                        <span class="badge badge-success"><?php echo e(t('admin_version.badge_installed')); ?></span>
                    <?php elseif ($cmp > 0): ?>
                        <span class="badge badge-blue"><?php echo e(t('admin_version.badge_newer')); ?></span>
                    <?php else: ?>
                        <span class="badge" style="background: #f3f4f6; color: #6b7280;"><?php echo e(t('admin_version.badge_older')); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($upgradeLog !== null): ?>
<div class="card">
    <h3><?php echo e(t('admin_version.upgrade_log_heading')); ?></h3>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_version.th_step')); ?></th>
                <th><?php echo e(t('admin_version.th_status')); ?></th>
                <th><?php echo e(t('admin_version.th_details')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($upgradeLog as $entry): ?>
            <tr>
                <td><strong><?php echo e($entry['step']); ?></strong></td>
                <td>
                    <?php if ($entry['status'] === 'ok'): ?>
                        <span style="display: inline-block; padding: 2px 8px; background: #dcfce7; color: #166534; border-radius: 4px; font-size: 12px; font-weight: 500;"><?php echo e(t('admin_version.status_ok')); ?></span>
                    <?php elseif ($entry['status'] === 'skip'): ?>
                        <span style="display: inline-block; padding: 2px 8px; background: #dbeafe; color: #1e40af; border-radius: 4px; font-size: 12px; font-weight: 500;"><?php echo e(t('admin_version.status_skipped')); ?></span>
                    <?php else: ?>
                        <span style="display: inline-block; padding: 2px 8px; background: #fef2f2; color: #991b1b; border-radius: 4px; font-size: 12px; font-weight: 500;"><?php echo e(t('admin_version.status_error')); ?></span>
                    <?php endif; ?>
                </td>
                <td style="font-size: 13px; color: #555; white-space: pre-line;"><?php echo e($entry['detail']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
