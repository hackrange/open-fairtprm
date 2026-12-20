<?php
// includes/admin/version.php: Helpers: allowed update URLs, the versions CSV, downloads, shell commands, registry tags
// and versions. Included in place; runs in the page's scope.

/**
 * Validate that a URL points to an allowed domain (SSRF prevention).
 */
function validateVersionUrl(string $url): bool {
    $allowed = ['fairtprm.com', 'www.fairtprm.com'];
    $host = parse_url($url, PHP_URL_HOST);
    $scheme = parse_url($url, PHP_URL_SCHEME);
    return $host !== null && in_array($host, $allowed, true) && in_array($scheme, ['https'], true);
}

/**
 * Fetch and parse the versions CSV from the remote server.
 *
 * CSV format: version,filename,date
 * Example:    2.5.3,opensrs_version-2.5.3.tar.gz,2025-11-11
 *
 * @param string $url  URL to versions.csv
 * @return array|false  Array of version entries or false on failure
 */
function fetchVersionsCsv($url) {
    if (!validateVersionUrl($url)) { error_log('Version check blocked: invalid URL'); return false; }
    $content = false;

    // Try curl first
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $content = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($content === false || $httpCode !== 200) {
            $content = false;
        }
    }

    // Fallback to file_get_contents
    if ($content === false) {
        $context = stream_context_create([
            'http' => ['timeout' => 15, 'method' => 'GET'],
            'ssl'  => ['verify_peer' => true],
        ]);
        $content = @file_get_contents($url, false, $context);
    }

    if ($content === false) {
        return false;
    }

    $versions = [];
    $lines = array_filter(array_map('trim', explode("\n", $content)));
    foreach ($lines as $line) {
        if (empty($line)) continue;
        $parts = str_getcsv($line);
        if (count($parts) >= 3) {
            $versions[] = [
                'version'  => trim($parts[0]),
                'filename' => trim($parts[1]),
                'date'     => trim($parts[2]),
            ];
        }
    }
    return $versions;
}

/**
 * Download a file from a URL to a local path.
 *
 * @param string $url       Remote URL to download
 * @param string $destPath  Local file path to save to
 * @return bool  True on success, false on failure
 */
function downloadArchive($url, $destPath) {
    if (!validateVersionUrl($url)) { error_log('Download blocked: invalid URL'); return false; }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $fp = fopen($destPath, 'wb');
        if (!$fp) return false;
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        if (!$result || $httpCode !== 200) {
            @unlink($destPath);
            return false;
        }
        return true;
    }

    // Fallback to file_get_contents
    $context = stream_context_create([
        'http' => ['timeout' => 300],
        'ssl'  => ['verify_peer' => true],
    ]);
    $content = @file_get_contents($url, false, $context);
    if ($content === false) return false;
    return file_put_contents($destPath, $content) !== false;
}

/**
 * Run a shell command via proc_open (no shell interpretation).
 * Command is passed as an array to proc_open, which calls execve()
 * directly -- immune to injection.
 *
 * @param array  $cmd  Command and arguments as array
 * @param string $cwd  Working directory
 * @return array [output_lines, exit_code]
 */
function runShellCommand(array $cmd, $cwd) {
    if (!function_exists('proc_open') || !is_callable('proc_open')) {
        return [['proc_open is not available'], 1];
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($cmd, $descriptors, $pipes, $cwd);
    if (!is_resource($process)) {
        return [['Failed to start process'], 1];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    $combined = trim($stdout . "\n" . $stderr);
    $output = $combined !== '' ? explode("\n", $combined) : [];
    return [$output, $exitCode];
}

/**
 * Validate a Docker registry hostname (no scheme, no path, just host with optional port).
 */
function validateRegistryHost(string $host): bool {
    if (strlen($host) > 253 || strlen($host) < 1) return false;
    return (bool) preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9.-]*[a-zA-Z0-9])?(:\d{1,5})?$/', $host);
}

/**
 * Fetch available tags from a Docker registry v2 API.
 *
 * @param string $registryHost  Registry hostname (e.g. dockerregistry.fairtprm.com)
 * @param string $imageName     Image name (e.g. fairtprm)
 * @param string &$errorDetail  Populated with a human-readable error on failure
 * @return array|false  Array of tag strings or false on failure
 */
function fetchDockerTags(string $registryHost, string $imageName, string &$errorDetail = '', ?string $username = null, ?string $password = null) {
    if (!function_exists('curl_init')) {
        $errorDetail = 'PHP curl extension is not available.';
        return false;
    }

    $url = 'https://' . $registryHost . '/v2/' . $imageName . '/tags/list';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,  // SECURITY: verify registry TLS cert (prevents MITM of image/SQL artifacts)
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if ($username !== null && $username !== '') {
        curl_setopt($ch, CURLOPT_USERPWD, $username . ':' . ($password ?? ''));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode === 0) {
        $errorDetail = 'Could not connect to ' . $registryHost . '.';
        if ($curlErr) $errorDetail .= ' (' . $curlErr . ')';
        return false;
    }

    if ($httpCode === 401 || $httpCode === 403) {
        if ($username !== null && $username !== '') {
            $errorDetail = 'Authentication failed for ' . $registryHost . '. Check your username and password.';
        } else {
            $errorDetail = 'Authentication required by ' . $registryHost . '. Provide a username and password below.';
        }
        return false;
    }

    if ($httpCode !== 200) {
        $errorDetail = 'Registry returned HTTP ' . $httpCode . ' from ' . $registryHost . '.';
        return false;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || !isset($data['tags']) || !is_array($data['tags'])) {
        $errorDetail = 'Unexpected response format from ' . $registryHost . '.';
        return false;
    }

    return $data['tags'];
}

/**
 * Parse a Docker tag into a clean version string.
 * Only accepts strict semver: vX.Y.Z or X.Y.Z
 *
 * @return string|null  Cleaned version (e.g. "2.5.6") or null if not valid semver
 */
function parseDockerTagVersion(string $tag): ?string {
    if (preg_match('/^v?(\d+\.\d+\.\d+)$/', $tag, $m)) {
        return $m[1];
    }
    return null;
}

/**
 * Filter Docker tags to only those newer than the current version.
 * Returns sorted array (newest first). Never includes current or older versions.
 */
/**
 * When the running image was built, formatted in the app's time zone, or ''
 * when unknown (an image built before includes/build-info.php existed). The
 * Dockerfile writes that file with the UTC build time.
 */
function getAppBuildDateLabel(): string {
    $f = __DIR__ . '/../../build-info.php';
    if (!is_file($f)) return '';
    $info = @include $f;
    $raw = is_array($info) ? (string)($info['build_date'] ?? '') : '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $raw)) return '';
    try {
        return (new DateTime($raw, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->format('M j, Y g:i A T');
    } catch (Exception $e) {
        return '';
    }
}

function getNewerDockerVersions(array $tags, string $currentVersion): array {
    $currentClean = ltrim($currentVersion, 'v');
    $newer = [];

    foreach ($tags as $tag) {
        $ver = parseDockerTagVersion($tag);
        if ($ver !== null && version_compare($ver, $currentClean, '>')) {
            $newer[] = [
                'tag'     => $tag,
                'version' => $ver,
            ];
        }
    }

    usort($newer, function ($a, $b) {
        return version_compare($b['version'], $a['version']);
    });

    return $newer;
}
