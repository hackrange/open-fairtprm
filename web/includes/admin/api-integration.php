<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: API Integration (OpenWebUI / LibreChat / Custom)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Unified AI configuration panel. Supports three platforms:
 *   - OpenWebUI: JWT bearer token auth, /api/chat/completions
 *   - LibreChat: API key auth, /api/v1/chat/completions
 *   - Custom:    User-supplied curl-style headers + body template;
 *                the literal token SAMPLE inside --data-raw is replaced
 *                with the prompt at request time.
 *
 * Only one platform can be active at a time, or AI can be disabled entirely.
 * AIPlatformService handles the dispatch.
 *
 * Reachable as ?section=api (canonical) or ?section=openwebui (legacy alias).
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

require __DIR__ . '/api-integration/actions.php';
require __DIR__ . '/api-integration/data.php';
// ============================================================================
// HTML
// ============================================================================
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_api-integration.title')); ?></h1>
    <p><?php echo e(t('admin_api-integration.intro')); ?></p>
</div>

<form method="POST" action="admin.php?section=<?php echo e($section); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

<?php require __DIR__ . '/api-integration/view/platforms.php'; ?>
<?php require __DIR__ . '/api-integration/view/costs.php'; ?>
<?php require __DIR__ . '/api-integration/view/script.php'; ?>
