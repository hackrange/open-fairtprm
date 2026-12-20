<?php /*
   includes/admin/version.php: Classic mode: status, available versions and the upgrade log. Included in place; runs
   in the page's scope.
*/ ?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_version.page_title')); ?></h1>
    <p><?php echo e(t('admin_version.subtitle_nondocker')); ?></p>
</div>

<div class="card">
    <h3><?php echo e(t('admin_version.current_status_heading')); ?></h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.installed_version_label')); ?></div>
            <div style="font-size: 16px; font-weight: 600; color: #333;">
                <span style="display: inline-block; padding: 2px 10px; background: #dbeafe; color: #1e40af; border-radius: 4px; font-size: 14px;"><?php echo e($currentVersion); ?></span>
            </div>
            <?php $vBuilt = getAppBuildDateLabel(); if ($vBuilt !== ''): ?>
            <div class="app-build-date" style="font-size: 12px; color: #6b7280; margin-top: 4px;"><?php echo e(t('admin_version.build_date', $vBuilt)); ?></div>
            <?php endif; ?>
        </div>
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.latest_available_label')); ?></div>
            <div style="font-size: 14px; color: #333;">
                <?php if ($versionsFetchError): ?>
                    <span style="color: #991b1b;"><?php echo e(t('admin_version.could_not_fetch_version')); ?></span>
                <?php elseif (!empty($availableVersions)): ?>
                    <?php
                    $latest = end($availableVersions);
                    $latestDisplay = 'v' . $latest['version'];
                    $isUpToDate = ($currentVersion === $latestDisplay);
                    ?>
                    <?php if ($isUpToDate): ?>
                        <span style="color: #166534;">v<?php echo e($latest['version']); ?> <?php echo e(t('admin_version.up_to_date_suffix')); ?></span>
                    <?php else: ?>
                        <span style="color: #b45309;">v<?php echo e($latest['version']); ?> <?php echo e(t('admin_version.update_available_suffix')); ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: #999;"><?php echo e(t('admin_version.no_versions_found')); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;"><?php echo e(t('admin_version.last_migration_label')); ?></div>
            <div style="font-size: 14px; color: #333;">
                <?php if ($lastApplied): ?>
                    <strong><?php echo e($lastApplied['filename']); ?></strong>
                    <span style="color: #666; font-size: 12px;"><?php echo e(t('admin_version.migration_on_label')); ?> <?php echo e($lastApplied['applied_at']); ?> <?php echo e(t('admin_version.migration_by_label')); ?> <?php echo e($lastApplied['applied_by']); ?></span>
                <?php else: ?>
                    <span style="color: #999;"><?php echo e(t('admin_version.none_label')); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($availableVersions)): ?>
<div class="card">
    <h3><?php echo e(t('admin_version.available_versions_heading')); ?></h3>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_version.th_version')); ?></th>
                <th><?php echo e(t('admin_version.th_release_date')); ?></th>
                <th><?php echo e(t('admin_version.th_archive')); ?></th>
                <th><?php echo e(t('admin_version.th_status')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (array_reverse($availableVersions) as $ver): ?>
            <tr>
                <td><strong>v<?php echo e($ver['version']); ?></strong></td>
                <td><?php echo e($ver['date']); ?></td>
                <td style="font-size: 12px; color: #666;"><?php echo e($ver['filename']); ?></td>
                <td>
                    <?php if ($currentVersion === 'v' . $ver['version']): ?>
                        <span class="badge badge-success"><?php echo e(t('admin_version.badge_installed')); ?></span>
                    <?php else: ?>
                        <span class="badge badge-blue"><?php echo e(t('admin_version.badge_available')); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h3><?php echo e(t('admin_version.version_upgrade_heading')); ?></h3>
    <?php if ($versionsFetchError): ?>
        <div class="alert alert-danger"><?php echo e(t('admin_version.unable_fetch_versions_alert')); ?></div>
    <?php elseif (empty($availableVersions)): ?>
        <div class="alert alert-danger"><?php echo e(t('admin_version.no_versions_available_alert')); ?></div>
    <?php else: ?>
        <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <strong style="color: #92400e;"><?php echo e(t('admin_version.important_label')); ?></strong>
            <span style="font-size: 13px; color: #78350f;">
                <?php echo e(t('admin_version.upgrade_important_note')); ?>
            </span>
        </div>

        <div class="form-group">
            <label for="target_version"><?php echo e(t('admin_version.target_version_label')); ?></label>
            <select id="target_version" class="form-control" style="max-width: 300px;">
                <option value=""><?php echo e(t('admin_version.select_version_option')); ?></option>
                <?php foreach (array_reverse($availableVersions) as $ver): ?>
                    <option value="<?php echo e($ver['version']); ?>" data-filename="<?php echo e($ver['filename']); ?>">
                        v<?php echo e($ver['version']); ?> (<?php echo e($ver['date']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-help"><?php echo e(t('admin_version.target_version_help')); ?></div>
        </div>

        <button type="button" class="btn btn-primary" id="openUpgradeModalBtn" disabled><?php echo e(t('admin_version.upgrade_button')); ?></button>
    <?php endif; ?>
</div>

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

