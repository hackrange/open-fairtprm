<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: SQL Updates
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The database migration page for people who don't use database migrations.
 * Upload .sql files, preview them before running (please do this), apply them
 * to the database, and keep a log of what was applied when and by whom.
 *
 * Think of it as a manual Flyway or Liquibase, but with more clicking and
 * less YAML. Perfect for hotfixes, schema changes, and that one ALTER TABLE
 * you keep meaning to run but keep forgetting about.
 *
 * Security: validates file contents for SQL-like patterns, restricts to .sql
 * extensions, stores files with safe permissions, and logs everything because
 * audit trails are your friend when something breaks at 3am.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

// The app's web root (the handlers live in a subfolder, so not __DIR__ there)
$_appRoot = dirname(__DIR__, 2);

// ============================================================================
// POST Handlers: upload_sql_update, apply_sql_update, delete_sql_update
// ============================================================================
require __DIR__ . '/updates/actions.php';

// ============================================================================
// Data Loading
// ============================================================================
$updatesDir = $_appRoot . '/sql_updates';
// Any admin can read this page; running a file is for super administrators (the handler checks again).
$__canApplySql = (bool)$session->get('is_super_admin');

// ============================================================================
// HTML: SQL Updates UI
// ============================================================================
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_updates.page_title')); ?></h1>
    <p><?php echo t('admin_updates.page_intro'); ?></p>
</div>

<div class="card">
    <h3><?php echo e(t('admin_updates.upload_heading')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;">
        <?php echo t('admin_updates.upload_desc'); ?>
    </p>
<?php if ($__canApplySql): ?>
    <form method="POST" action="admin.php?section=updates" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label for="sql_update_file"><?php echo e(t('admin_updates.select_file_label')); ?></label>
            <input type="file" id="sql_update_file" name="sql_update_file" class="form-control" accept=".sql" required
                   style="padding: 8px; border: 2px dashed #ddd; border-radius: 6px; cursor: pointer;"
                   data-file-display="updateFileName">
            <div id="updateFileName" style="margin-top: 8px; font-size: 13px; color: #666;"></div>
            <div class="form-help"><?php echo t('admin_updates.upload_help'); ?></div>
        </div>
        <button type="submit" name="upload_sql_update" class="btn btn-primary"><?php echo e(t('admin_updates.upload_button')); ?></button>
    </form>
    <?php else: ?>
    <div class="form-help"><?php echo e(t('admin_updates.err_super_admin_only')); ?></div>
    <?php endif; ?>
</div>

<div class="card">
    <h3><?php echo e(t('admin_updates.available_heading')); ?></h3>
    <?php
    $updateFiles = [];
    if (is_dir($updatesDir)) {
        $files = glob($updatesDir . '/*.sql');
        foreach ($files as $file) {
            $updateFiles[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'modified' => filemtime($file),
            ];
        }
        usort($updateFiles, function($a, $b) {
            return strcmp($a['filename'], $b['filename']);
        });
    }

    // Load applied updates log (handles both entrypoint and admin panel formats)
    $appliedLog = [];
    $logFile = $updatesDir . '/applied_updates.json';
    $logData = [];
    if (file_exists($logFile)) {
        $rawLog = json_decode(file_get_contents($logFile), true);
        if (is_array($rawLog)) {
            // Detect format: entrypoint writes {"file.sql": {"applied_at":...}}
            // admin panel writes [{"filename": "file.sql", "applied_at":...}]
            if (array_is_list($rawLog)) {
                // Array format from admin panel
                $logData = $rawLog;
                foreach ($rawLog as $entry) {
                    if (isset($entry['filename'])) {
                        $appliedLog[$entry['filename']] = $entry;
                    }
                }
            } else {
                // Object format from entrypoint
                foreach ($rawLog as $fname => $meta) {
                    $entry = array_merge(['filename' => $fname, 'applied_by' => 'entrypoint'], is_array($meta) ? $meta : []);
                    $appliedLog[$fname] = $entry;
                    $logData[] = $entry;
                }
            }
        }
    }
    // Start-up and the Version page apply update files themselves and note the checksum of what they applied there.
    foreach ($updateFiles as $updateFile) {
        $hashFile = '/persistent/sql_updates/.applied_hashes/' . $updateFile['filename'] . '.md5';
        if (isset($appliedLog[$updateFile['filename']]) || !is_readable($hashFile)
            || trim((string)file_get_contents($hashFile)) !== md5_file($updatesDir . '/' . $updateFile['filename'])) {
            continue;
        }
        $entry = ['filename' => $updateFile['filename'], 'applied_at' => date('Y-m-d H:i:s', filemtime($hashFile)),
                  'applied_by' => t('admin_updates.applied_by_platform')];
        $appliedLog[$updateFile['filename']] = $entry;
        $logData[] = $entry;
    }
    ?>
    <?php if (empty($updateFiles)): ?>
        <p style="color: #999;"><?php echo e(t('admin_updates.empty_state')); ?></p>
    <?php else: ?>
        <p style="color: #666; margin-bottom: 15px;">
            <?php echo t('admin_updates.storage_note'); ?>
        </p>
        <table>
            <thead>
                <tr>
                    <th><?php echo e(t('admin_updates.th_filename')); ?></th>
                    <th><?php echo e(t('admin_updates.th_size')); ?></th>
                    <th><?php echo e(t('admin_updates.th_uploaded')); ?></th>
                    <th><?php echo e(t('admin_updates.th_status')); ?></th>
                    <th><?php echo e(t('admin_updates.th_actions')); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($updateFiles as $updateFile): ?>
                <?php $wasApplied = isset($appliedLog[$updateFile['filename']]); ?>
                <tr>
                    <td><strong><?php echo e($updateFile['filename']); ?></strong></td>
                    <td>
                        <?php
                        if ($updateFile['size'] > 1048576) {
                            echo round($updateFile['size'] / 1048576, 2) . ' MB';
                        } else {
                            echo round($updateFile['size'] / 1024, 2) . ' KB';
                        }
                        ?>
                    </td>
                    <td><?php echo date('M j, Y g:i A', $updateFile['modified']); ?></td>
                    <td>
                        <?php if ($wasApplied): ?>
                            <span style="display: inline-block; padding: 2px 8px; background: #dcfce7; color: #166534; border-radius: 4px; font-size: 12px; font-weight: 500;">
                                <?php echo e(t('admin_updates.status_applied')); ?> <?php echo date('M j, Y g:i A', strtotime($appliedLog[$updateFile['filename']]['applied_at'])); ?>
                                <?php echo e(t('admin_updates.status_applied_by')); ?> <?php echo e($appliedLog[$updateFile['filename']]['applied_by']); ?>
                            </span>
                        <?php else: ?>
                            <span style="display: inline-block; padding: 2px 8px; background: #fef3c7; color: #92400e; border-radius: 4px; font-size: 12px; font-weight: 500;"><?php echo e(t('admin_updates.status_pending')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <button type="button" class="btn btn-sm" style="background: #6366f1; color: white;" data-action="previewSqlUpdate" data-arg="<?php echo e($updateFile['filename']); ?>"><?php echo e(t('admin_updates.btn_preview')); ?></button>
                        <?php if ($__canApplySql): ?>
                        <button type="button" class="btn <?php echo $wasApplied ? 'btn-secondary' : 'btn-primary'; ?> btn-sm" data-action="confirmApplyUpdate" data-arg="<?php echo e($updateFile['filename']); ?>"><?php echo e(t($wasApplied ? 'admin_updates.btn_apply_again' : 'admin_updates.btn_apply')); ?></button>
                        <?php else: ?>
                        <button type="button" class="btn btn-primary btn-sm" disabled style="opacity: 0.5; cursor: not-allowed;" title="<?php echo e(t('admin_updates.err_super_admin_only')); ?>"><?php echo e(t('admin_updates.btn_apply')); ?></button>
                        <?php endif; ?>
<?php if ($__canApplySql): ?>
                        <form method="POST" action="admin.php?section=updates" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="update_filename" value="<?php echo e($updateFile['filename']); ?>">
                            <button type="submit" name="delete_sql_update" class="btn btn-sm" style="background: #dc2626; color: white;" data-confirm="<?php echo e(t('admin_updates.delete_confirm')); ?>"><?php echo e(t('admin_updates.btn_delete')); ?></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if (!empty($appliedLog)): ?>
<div class="card">
    <h3><?php echo e(t('admin_updates.history_heading')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('admin_updates.history_desc')); ?></p>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_updates.th_filename')); ?></th>
                <th><?php echo e(t('admin_updates.th_applied_at')); ?></th>
                <th><?php echo e(t('admin_updates.th_applied_by')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Show full log in reverse chronological order
            $fullLog = is_array($logData) ? array_reverse($logData) : [];
            foreach ($fullLog as $entry): ?>
            <tr>
                <td><strong><?php echo e($entry['filename']); ?></strong></td>
                <td><?php echo e($entry['applied_at']); ?></td>
                <td><?php echo e($entry['applied_by']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h3><?php echo e(t('admin_updates.info_heading')); ?></h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
        <div>
            <h4 style="font-size: 14px; color: #333; margin: 0 0 8px;"><?php echo e(t('admin_updates.info_storage_heading')); ?></h4>
            <p style="font-size: 13px; color: #666; margin: 0;">
                <?php echo e(t('admin_updates.info_storage_prefix')); ?> <code style="background: #f3f4f6; padding: 2px 6px; border-radius: 3px;"><?php echo e($updatesDir); ?></code>
                <?php echo t('admin_updates.info_storage_suffix'); ?>
            </p>
        </div>
        <div>
            <h4 style="font-size: 14px; color: #333; margin: 0 0 8px;"><?php echo e(t('admin_updates.info_security_heading')); ?></h4>
            <p style="font-size: 13px; color: #666; margin: 0;">
                <?php echo e(t('admin_updates.info_security_body')); ?>
            </p>
        </div>
        <div>
            <h4 style="font-size: 14px; color: #333; margin: 0 0 8px;"><?php echo e(t('admin_updates.info_bestpractice_heading')); ?></h4>
            <p style="font-size: 13px; color: #666; margin: 0;">
                <?php echo e(t('admin_updates.info_bestpractice_body')); ?>
            </p>
        </div>
        <div>
            <h4 style="font-size: 14px; color: #333; margin: 0 0 8px;"><?php echo e(t('admin_updates.info_cli_heading')); ?></h4>
            <div style="background: #1e1e1e; color: #d4d4d4; padding: 10px 15px; border-radius: 6px; font-family: monospace; font-size: 12px; margin-top: 5px;">
                <code style="color: #ce9178;">mysql</code> <code style="color: #9cdcfe;">-u tprm_user -p tprm</code> <code style="color: #6a9955;">< update_file.sql</code>
            </div>
        </div>
    </div>
</div>

<!-- Apply Update Confirmation Modal -->
<div id="applyUpdateModal" class="modal">
    <div class="modal-content">
        <span class="close" data-close="applyUpdateModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_updates.modal_confirm_heading')); ?></h3>
        <div style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <strong style="color: #92400e;"><?php echo e(t('admin_updates.modal_warning_label')); ?></strong>
            <span style="font-size: 13px; color: #78350f;">
                <?php echo e(t('admin_updates.modal_warning_body')); ?>
            </span>
        </div>
        <p><?php echo e(t('admin_updates.modal_apply_prompt_prefix')); ?> <strong id="applyUpdateFilename"></strong>?</p>
        <form method="POST" action="admin.php?section=updates">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" id="apply_update_filename" name="update_filename" value="">
            <input type="hidden" name="apply_sql_update" value="1">
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn" style="background: #6b7280; color: white;" data-close="applyUpdateModal"><?php echo e(t('admin_updates.btn_cancel')); ?></button>
                <button type="submit" class="btn btn-primary" data-disable-on-click="<?php echo e(t('admin_updates.btn_applying')); ?>"><?php echo e(t('admin_updates.btn_apply_update')); ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Preview SQL Modal -->
<div id="previewSqlModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <span class="close" data-close="previewSqlModal">&times;</span>
        <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo e(t('admin_updates.modal_preview_prefix')); ?> <span id="previewFilename"></span></h3>
        <pre id="previewSqlContent" style="background: #1e1e1e; color: #d4d4d4; padding: 20px; border-radius: 6px; max-height: 500px; overflow: auto; font-size: 13px; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word;"></pre>
        <div style="display: flex; justify-content: flex-end; margin-top: 15px;">
            <button type="button" class="btn" style="background: #6b7280; color: white;" data-close="previewSqlModal"><?php echo e(t('admin_updates.btn_close')); ?></button>
        </div>
    </div>
</div>

<script nonce="<?php echo cspNonce(); ?>">
function confirmApplyUpdate(filename) {
    document.getElementById('applyUpdateFilename').textContent = filename;
    document.getElementById('apply_update_filename').value = filename;
    document.getElementById('applyUpdateModal').style.display = 'flex';
}

function previewSqlUpdate(filename) {
    document.getElementById('previewFilename').textContent = filename;
    document.getElementById('previewSqlContent').textContent = <?php echo json_encode(t('admin_updates.js_loading')); ?>;
    document.getElementById('previewSqlModal').style.display = 'flex';

    fetch('api/preview-sql-update.php?file=' + encodeURIComponent(filename))
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                document.getElementById('previewSqlContent').textContent = data.content;
            } else {
                document.getElementById('previewSqlContent').textContent = <?php echo json_encode(t('admin_updates.js_error_prefix')); ?> + (data.error || <?php echo json_encode(t('admin_updates.js_could_not_load')); ?>);
            }
        })
        .catch(function(err) {
            document.getElementById('previewSqlContent').textContent = <?php echo json_encode(t('admin_updates.js_error_loading_preview')); ?> + err.message;
        });
}
</script>
