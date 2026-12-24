<?php
/**
 * Pictures of the user guide, for signed-in people only (app/docs/.htaccess sends every request here).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once __DIR__ . '/../includes/init.php';

if (!Auth::getInstance()->isAuthenticated()) {
    http_response_code(403);
    exit;
}
session_write_close(); // a page of the guide asks for many pictures at once

$name = $_GET['name'] ?? '';
$file = is_string($name) && preg_match('/\A[a-z0-9-]{1,80}\.png\z/', $name) ? __DIR__ . '/../app/docs/' . $name : '';
if ($file === '' || !is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($file);
