<?php
// includes/admin/api-tokens.php: Tokens, the selected or edited token and request logs for the active tab. Included in
// place; runs in the page's scope.
// ============================================================================
// Data Loading
// ============================================================================
$tokens = $apiService->getTokens();
$apiTab = $_GET['api_tab'] ?? 'tokens';
$activeUsers = $db->fetchAll('SELECT id, full_name, email FROM users WHERE is_active = 1 ORDER BY full_name');

// Request logs (if viewing logs tab)
$requestLogs = [];
if ($apiTab === 'logs') {
    $logFilters = [];
    if (!empty($_GET['log_token_id'])) $logFilters['token_id'] = (int)$_GET['log_token_id'];
    $requestLogs = $apiService->getRequestLogs($logFilters, 100);
}

// Selected token IPs
$selectedTokenIps = [];
$selectedTokenId = (int)($_GET['manage_token'] ?? 0);
if ($selectedTokenId > 0) {
    $selectedTokenIps = $apiService->getTokenIps($selectedTokenId);
}

// Edit token view
$editTokenId = (int)($_GET['edit_token'] ?? 0);
$editToken = null;
$editTokenIps = [];
if ($editTokenId > 0) {
    $editToken = $apiService->getToken($editTokenId);
    $editTokenIps = $apiService->getTokenIps($editTokenId);
    if ($editToken) $apiTab = 'edit';
}

// ============================================================================
// HTML
// ============================================================================
