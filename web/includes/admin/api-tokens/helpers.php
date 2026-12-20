<?php
// includes/admin/api-tokens.php: Module list and user-facing error helpers (guarded: the section is included twice).
// Included in place; runs in the page's scope.
// ============================================================================
// POST Handlers
// ============================================================================
if (!function_exists('apiTokenModules')) {
    /** Module grants: only known modules; nothing chosen means TPRM + GRC (as before). */
    function apiTokenModules($in): array {
        $mods = array_values(array_unique(array_intersect(array_map('strval', is_array($in) ? $in : []), ['both', 'tprm', 'grc', 'clm'])));
        return $mods ?: ['both'];
    }
    /** An expiry date (YYYY-MM-DD or YYYY-MM-DDTHH:MM), or null. */
    /** Expiry as 'Y-m-d H:i:s', null for none, false when the value does not parse (never fail open). */
    function apiTokenExpiry($in) {
        if ($in === null || (is_string($in) && trim($in) === '')) return null;
        if (!is_string($in)) return false;
        $in = trim($in);
        foreach (['Y-m-d' => '!Y-m-d', 'Y-m-d\\TH:i' => '!Y-m-d\\TH:i', 'Y-m-d\\TH:i:s' => '!Y-m-d\\TH:i:s', 'Y-m-d H:i:s' => '!Y-m-d H:i:s', 'Y-m-d H:i' => '!Y-m-d H:i'] as $out => $f) {
            $d = DateTime::createFromFormat($f, $in);
            if ($d && $d->format($out) === $in) {
                return $f === '!Y-m-d' ? $d->format('Y-m-d 23:59:59') : $d->format('Y-m-d H:i:s');
            }
        }
        return false;
    }
}
if (!function_exists('apiTokenUserError')) {
    /**
     * The user a token acts as must be active, and only a super admin may mint
     * or move a token onto another admin account (the token would carry that
     * account's rights). Returns an error key, or null when allowed.
     */
    function apiTokenUserError($db, $acl, $session, int $targetId, int $callerId): ?string {
        if ($targetId <= 0 || !$db->fetchOne('SELECT id FROM users WHERE id = :id AND is_active = 1', [':id' => $targetId])) return 'admin_api-tokens.err_token_user';
        if ($targetId !== $callerId && !$session->get('is_super_admin') && $acl->isAdminAccount($targetId)) return 'admin_api-tokens.err_token_user_admin';
        return null;
    }
}

