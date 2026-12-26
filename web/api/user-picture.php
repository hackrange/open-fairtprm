<?php
/**
 * A person's profile picture, for signed-in people. The address carries the version the page was given: pictures
 * cannot be found by counting through user ids, and a new picture has a new address. GET only.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once __DIR__ . '/../includes/init.php';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if (!Auth::getInstance()->isAuthenticated()) { http_response_code(401); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { http_response_code(405); exit; }
session_write_close();
$u = $_GET['u'] ?? ''; $v = $_GET['v'] ?? '';
$picture = is_string($u) && ctype_digit($u) && is_string($v) && preg_match('/^[0-9a-f]{32}$/', $v)
    ? (new UserPicture(Database::getInstance()))->read((int)$u, $v) : null;
if ($picture === null) { http_response_code(404); exit; }
header('Content-Type: image/jpeg');
header('Content-Length: ' . strlen($picture));
header('Cache-Control: private, max-age=604800');
header_remove('Pragma'); header_remove('Expires');
echo $picture;
