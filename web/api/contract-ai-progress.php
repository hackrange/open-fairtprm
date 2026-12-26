<?php
/**
 * Where a running AI review of a contract is, for the page that started it (Legal > Contracts).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   GET ?contract_id=&run=   run = the random id the page sent with the review
 *
 * Signed-in people who may run reviews, and only their own runs (see ContractReviewProgress). Answers are JSON.
 */

require_once __DIR__ . '/../includes/init.php';

$apOut = function (int $code, array $d): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if (!Auth::getInstance()->isAuthenticated()) $apOut(401, ['ok' => false]);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') $apOut(405, ['ok' => false]);
$apCtx = ContractService::ctx();
session_write_close(); // never hold up the review or the user's other pages
if (!ContractReviewService::canRun($apCtx)) $apOut(403, ['ok' => false]);
$apRun = $_GET['run'] ?? '';
$apData = ContractReviewProgress::read((int)$apCtx['uid'], (int)($_GET['contract_id'] ?? 0), is_string($apRun) ? $apRun : '');
$apData === null ? $apOut(404, ['ok' => false]) : $apOut(200, ['ok' => true] + $apData);
