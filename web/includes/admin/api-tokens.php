<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: API Token Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages RESTful API bearer tokens with IP whitelisting. Tokens are SHA-512
 * hashed and shown exactly once at creation. Each token is locked to specific
 * IP addresses (single IPs only, no CIDR ranges) and can be scoped to
 * read or read_write access for TPRM, GRC, or both modules.
 *
 * Also includes the API testing playground (Swagger UI) and request logs.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

$apiService = APIService::getInstance();
if (!isset($newTokenRaw)) $newTokenRaw = null;
$proto = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http'));

require __DIR__ . '/api-tokens/helpers.php';
require __DIR__ . '/api-tokens/actions.php';
require __DIR__ . '/api-tokens/data.php';
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_api-tokens.page_title')); ?></h1>
    <p><?php echo e(t('admin_api-tokens.page_desc')); ?></p>
</div>

<!-- Tabs -->
<style>
    .api-tabs { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:20px; }
    .api-tabs a {
        display:inline-block; padding:8px 16px; border-radius:6px; font-size:13px; font-weight:500;
        text-decoration:none; color:#374151; background:#f3f4f6; border:1px solid #e5e7eb; transition:all 0.2s;
    }
    .api-tabs a:hover { background:#e5e7eb; color:#111827; }
    .api-tabs a.active { background:#374151; color:#fff; border-color:#374151; }
</style>
<div class="api-tabs">
    <a href="admin.php?section=api-management&api_tab=tokens" class="<?php echo $apiTab === 'tokens' ? 'active' : ''; ?>"><?php echo e(t('admin_api-tokens.tab_tokens')); ?></a>
    <a href="admin.php?section=api-management&api_tab=create" class="<?php echo $apiTab === 'create' ? 'active' : ''; ?>"><?php echo e(t('admin_api-tokens.tab_create')); ?></a>
    <a href="admin.php?section=api-management&api_tab=logs" class="<?php echo $apiTab === 'logs' ? 'active' : ''; ?>"><?php echo e(t('admin_api-tokens.tab_logs')); ?></a>
    <a href="admin.php?section=api-management&api_tab=playground" class="<?php echo $apiTab === 'playground' ? 'active' : ''; ?>"><?php echo e(t('admin_api-tokens.tab_playground')); ?></a>
    <a href="admin.php?section=api-management&api_tab=docs" class="<?php echo $apiTab === 'docs' ? 'active' : ''; ?>"><?php echo e(t('admin_api-tokens.tab_docs')); ?></a>
</div>

<?php if ($newTokenRaw): ?>
<div class="card" style="background:#fff3cd;border:2px solid #f59e0b;margin-bottom:20px;padding:20px;">
    <h3 style="margin:0 0 10px;color:#92400e;"><?php echo e(t('admin_api-tokens.new_token_heading')); ?></h3>
    <div style="background:#1f2937;color:#10b981;padding:16px;border-radius:8px;font-family:monospace;font-size:14px;word-break:break-all;margin-bottom:12px;">
        <?php echo e($newTokenRaw); ?>
    </div>
    <p style="color:#92400e;font-size:13px;margin:0;"><?php echo e(t('admin_api-tokens.copy_token_now')); ?></p>
</div>
<?php endif; ?>

<?php if ($apiTab === 'tokens'): ?>
<!-- Token List -->
<div class="card">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_prefix')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_name')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_scope')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_user')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_ips')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_requests_24h')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_last_used')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_status')); ?></th>
                <th style="padding:12px;text-align:left;font-size:12px;"><?php echo e(t('admin_api-tokens.col_actions')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tokens as $t): ?>
            <tr style="border-bottom:1px solid #e5e7eb;">
                <td style="padding:12px;font-family:monospace;font-size:12px;"><?php echo e($t['token_prefix']); ?>...</td>
                <td style="padding:12px;"><?php echo e($t['name']); ?></td>
                <td style="padding:12px;"><span style="padding:2px 8px;border-radius:4px;font-size:11px;background:<?php echo $t['scope'] === 'read_write' ? '#fee2e2' : '#e0f2fe'; ?>"><?php echo e($t['scope']); ?></span></td>
                <td style="padding:12px;font-size:12px;"><?php echo e($t['user_name']); ?></td>
                <td style="padding:12px;"><?php echo (int)$t['ip_count']; ?></td>
                <td style="padding:12px;"><?php echo number_format((int)$t['requests_24h']); ?></td>
                <td style="padding:12px;font-size:12px;"><?php echo $t['last_used_at'] ? e(date('M j, g:i A', strtotime($t['last_used_at']))) : '<span style="color:#9ca3af;">' . t('admin_api-tokens.never_used') . '</span>'; ?></td>
                <td style="padding:12px;">
                    <?php if ($t['is_active']): ?>
                    <span style="color:#28a745;font-size:12px;"><?php echo e(t('admin_api-tokens.status_active')); ?></span>
                    <?php else: ?>
                    <span style="color:#dc3545;font-size:12px;"><?php echo e(t('admin_api-tokens.status_revoked')); ?></span>
                    <?php endif; ?>
                </td>
                <td style="padding:12px;white-space:nowrap;">
                    <a href="admin.php?section=api-management&edit_token=<?php echo $t['id']; ?>" style="font-size:12px;margin-right:8px;"><?php echo e(t('admin_api-tokens.action_edit')); ?></a>
                    <?php if ($t['is_active']): ?>
                    <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('admin_api-tokens.confirm_revoke')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="api_action" value="revoke_token">
                        <input type="hidden" name="token_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" style="border:none;background:none;color:#d97706;cursor:pointer;font-size:12px;"><?php echo e(t('admin_api-tokens.action_revoke')); ?></button>
                    </form>
                    <?php else: ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="api_action" value="reactivate_token">
                        <input type="hidden" name="token_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" style="border:none;background:none;color:#059669;cursor:pointer;font-size:12px;"><?php echo e(t('admin_api-tokens.action_reactivate')); ?></button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('admin_api-tokens.confirm_delete')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="api_action" value="delete_token">
                        <input type="hidden" name="token_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;"><?php echo e(t('admin_api-tokens.action_delete')); ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($tokens)): ?>
            <tr><td colspan="9" style="padding:40px;text-align:center;color:#9ca3af;"><?php echo e(t('admin_api-tokens.no_tokens')); ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php elseif ($apiTab === 'edit' && $editToken): ?>
<?php require __DIR__ . '/api-tokens/view/edit.php'; ?>
<?php elseif ($apiTab === 'create'): ?>
<?php require __DIR__ . '/api-tokens/view/create.php'; ?>
<?php elseif ($apiTab === 'logs'): ?>
<?php require __DIR__ . '/api-tokens/view/logs.php'; ?>
<?php elseif ($apiTab === 'playground'):
    $baseUrl = $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $swaggerSpec = $apiService->getSwaggerSpec($baseUrl);
    $paths = $swaggerSpec['paths'] ?? [];
    // Group endpoints by tag
    $tagGroups = [];
    foreach ($paths as $path => $methods) {
        foreach ($methods as $method => $spec) {
            $tag = $spec['tags'][0] ?? 'Other';
            $tagGroups[$tag][] = ['path' => $path, 'method' => strtoupper($method), 'spec' => $spec];
        }
    }
?>
<?php require __DIR__ . '/api-tokens/view/playground.php'; ?>
<?php elseif ($apiTab === 'docs'): ?>
<!-- Swagger / Postman Documentation -->
<div class="card">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.docs_heading')); ?></h3>
    <p style="color:#6b7280;margin-bottom:20px;"><?php echo e(t('admin_api-tokens.docs_desc')); ?></p>

    <div style="display:flex;gap:16px;">
        <a href="/api/v2/swagger.json" target="_blank" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:8px;">
            <img src="app/icons/file-07.svg" alt="" width="16" height="16"> OpenAPI / Swagger JSON
        </a>
        <a href="/api/v2/postman" target="_blank" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:8px;background:#f59e0b;border-color:#f59e0b;">
            <img src="app/icons/file-03.svg" alt="" width="16" height="16"> Postman Collection
        </a>
    </div>

    <div style="margin-top:24px;">
        <h4 style="font-size:14px;margin:0 0 8px;"><?php echo e(t('admin_api-tokens.docs_auth_heading')); ?></h4>
        <p style="font-size:13px;color:#374151;"><?php echo e(t('admin_api-tokens.docs_auth_desc')); ?></p>
        <pre style="background:#1f2937;color:#a3e635;padding:12px;border-radius:6px;font-size:12px;">Authorization: Bearer tprm_your_token_here</pre>
        <p style="font-size:13px;color:#374151;margin-top:8px;"><?php echo e(t('admin_api-tokens.docs_ip_note')); ?></p>
    </div>

    <div style="margin-top:24px;">
        <h4 style="font-size:14px;margin:0 0 8px;"><?php echo e(t('admin_api-tokens.docs_base_url_heading')); ?></h4>
        <pre style="background:#f3f4f6;color:#374151;padding:12px;border-radius:6px;font-size:12px;"><?php echo e($proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')); ?>/api/v2</pre>
    </div>
</div>
<?php endif; ?>
