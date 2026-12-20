<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Version Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Dual-mode version management:
 *
 * Docker mode (detected via /.dockerenv):
 *   - Queries a Docker registry v2 API for available fairtprm image tags
 *   - Shows only versions newer than the currently installed version
 *   - Never allows downgrade
 *   - Settings, database, branding, and all persistent data are safe across
 *     upgrades because they live on Docker volumes (/persistent, mariadb_data)
 *
 * Non-Docker mode (bare-metal / VM):
 *   - Pulls application updates from fairtprm.com as tar.gz release archives
 *   - CSV manifest at https://fairtprm.com/versions/versions.csv
 *   - Full upgrade process with backup, extract, migrate
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

$webRoot = dirname(dirname(__DIR__));
$isDocker = is_dir('/persistent');

// Non-Docker settings
$versionsUrl = 'https://fairtprm.com/versions/versions.csv';
$downloadBaseUrl = 'https://fairtprm.com/versions/';

// Docker settings
$defaultRegistryHost = 'dockerregistry.fairtprm.com';
$dockerImageName = 'fairtprm';

// Guard against double-declaration: admin.php includes section files twice
// (once for POST handling under ob_start, once for rendering).
if (!function_exists('fetchVersionsCsv')):
require __DIR__ . '/version/helpers.php';

// An in-place upgrade leaves behind what the new version no longer ships: clear it the first time this page runs.
foreach (removeRetiredFiles($webRoot) as $retiredPath) {
    error_log('Version: removed retired directory ' . $retiredPath);
}

/**
 * Encrypt a string for session storage using AES-256-GCM.
 * Key is derived from the session ID so ciphertext is useless outside this session.
 */
function encryptForSession(string $plaintext): string {
    $key = hash('sha256', session_id() . __FILE__, true);
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    return base64_encode($iv . $tag . $ciphertext);
}

function decryptFromSession(string $encoded): string {
    $key = hash('sha256', session_id() . __FILE__, true);
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 28) return '';
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ciphertext = substr($raw, 28);
    $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return ($plaintext !== false) ? $plaintext : '';
}
require __DIR__ . '/version/helpers-registry.php';
endif; // function guard

// ============================================================================
// Current version (shared by both modes)
// ============================================================================
$currentVersion = getAppVersion();

// ============================================================================
// DOCKER MODE
// ============================================================================
if ($isDocker):

// Registry host is hard-locked to the official registry — never user-supplied.
// Accepting docker_registry_host from POST (even with CSRF protection) would
// let a threat actor trick an admin into upgrading from a malicious registry.
// If the host needs to change for a deployment, it is set here in code, not
// through the UI.
$registryHost = $defaultRegistryHost;
unset($_SESSION['docker_registry_host']); // clear any poisoned value from old sessions

$registryUser = '';
$registryPass = '';

// Credentials (optional, for authenticated registries) are picked up from
// session only — they are written there by the CSRF-protected POST handler
// below, never from raw POST outside that block.
if (isset($_SESSION['docker_registry_user'])) {
    $registryUser = !empty($_SESSION['docker_registry_user']) ? decryptFromSession($_SESSION['docker_registry_user']) : '';
    $registryPass = !empty($_SESSION['docker_registry_pass']) ? decryptFromSession($_SESSION['docker_registry_pass']) : '';
}

$dockerTags     = [];
$newerVersions  = [];
$registryError  = false;
$registryErrMsg = '';

if (validateRegistryHost($registryHost)) {
    $fetchError = '';
    $dockerTags = fetchDockerTags(
        $registryHost, $dockerImageName, $fetchError,
        $registryUser !== '' ? $registryUser : null,
        $registryPass !== '' ? $registryPass : null
    );
    if ($dockerTags === false) {
        $registryError  = true;
        $registryErrMsg = $fetchError;
        $dockerTags     = [];
    } else {
        $newerVersions = getNewerDockerVersions($dockerTags, $currentVersion);
    }
} else {
    $registryError  = true;
    $registryErrMsg = t('admin_version.err_invalid_registry_host');
}

// Build "all versions" list for reference table (only valid semver tags)
$allVersions = [];
foreach ($dockerTags as $tag) {
    $ver = parseDockerTagVersion($tag);
    if ($ver !== null) {
        $allVersions[] = ['tag' => $tag, 'version' => $ver];
    }
}
usort($allVersions, function ($a, $b) {
    return version_compare($b['version'], $a['version']);
});

// ============================================================================
// Docker In-Place Upgrade POST Handler
// ============================================================================
$upgradeLog = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_version.err_invalid_request');
    } elseif (isset($_POST['save_registry_credentials'])) {
        // Credentials are saved inside the CSRF block so a forged cross-site
        // POST cannot inject registry credentials into the admin's session.
        $registryUser = trim($_POST['docker_registry_user'] ?? '');
        $registryPass = $_POST['docker_registry_pass'] ?? '';
        $_SESSION['docker_registry_user'] = $registryUser !== '' ? encryptForSession($registryUser) : '';
        $_SESSION['docker_registry_pass'] = $registryPass !== '' ? encryptForSession($registryPass) : '';
        $success = t('admin_version.registry_creds_saved');
    } elseif (isset($_POST['perform_docker_upgrade']) || isset($_POST['perform_docker_redeploy'])) {
        require __DIR__ . '/version/docker/upgrade.php';
    }
}

?>

<?php require __DIR__ . '/version/docker/view.php'; ?>

<?php require __DIR__ . '/version/docker/modals.php'; ?>

<?php
// ============================================================================
// NON-DOCKER MODE: Original tar.gz upgrade system
// ============================================================================
else:

// Available versions from remote CSV
$availableVersions = fetchVersionsCsv($versionsUrl);
$versionsFetchError = ($availableVersions === false);
if ($versionsFetchError) {
    $availableVersions = [];
}

// ============================================================================
// POST Handler: perform_version_upgrade (non-Docker only)
// ============================================================================
$upgradeLog = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_version.err_invalid_request');
    } elseif (isset($_POST['perform_version_upgrade'])) {
        require __DIR__ . '/version/classic/upgrade.php';
    }
}

// Last applied migration
$lastApplied = null;
$logFile = $webRoot . '/sql_updates/applied_updates.json';
if (file_exists($logFile)) {
    $logData = json_decode(file_get_contents($logFile), true);
    if (is_array($logData) && !empty($logData)) {
        $lastApplied = end($logData);
    }
}

// ============================================================================
// HTML: Non-Docker Version Management UI
// ============================================================================
?>
<?php require __DIR__ . '/version/classic/view.php'; ?>
<?php require __DIR__ . '/version/classic/modal.php'; ?>
<?php endif; // end Docker vs non-Docker ?>
