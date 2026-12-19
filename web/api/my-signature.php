<?php
/**
 * The logged-in signing authority's own stored signature (PNG). Nobody else's: there is no id parameter.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
require_once __DIR__ . '/../includes/init.php';
if (!Auth::getInstance()->isAuthenticated()) { http_response_code(401); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET'); exit; }
$uid = (int)(Auth::getInstance()->getUser()['id'] ?? 0);
$sa = new ContractSigningAuthority();
if (!$sa->isAuthority($uid)) { http_response_code(403); exit; }
try { $png = $sa->signatureImage($uid); } catch (Throwable $e) { http_response_code(500); exit; }
if ($png === '') { http_response_code(404); exit; }
header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($png));
echo $png;
