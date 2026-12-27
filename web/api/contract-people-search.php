<?php
/**
 * People type-ahead for the contract pages (access, edit access, owners, approvers, replacements, approval rules).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * GET ?role=<field>&q=<at least 2 characters>[&contract=<id>][&ref=<rule or duty id>]. Answers with at most 15 people
 * the field may hold, matched on name, username or email. Open only to someone who may fill in that field on that
 * contract (ContractPeople::allowed); the save checks the choice again.
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$psOut = function (int $code, array $body) { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
if (!Auth::getInstance()->isAuthenticated()) $psOut(401, ['ok' => false]);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') $psOut(405, ['ok' => false]);
if (!ContractService::enabled()) $psOut(404, ['ok' => false]);
$db = Database::getInstance();
$psCtx = ContractService::ctx();
$psSvc = new ContractService($db);
$psPeople = new ContractPeople($db, $psSvc);
$psText = fn(string $k) => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
$psRole = $psText('role');
$psId = (int)$psText('contract');
$psK = $psId > 0 ? $psSvc->get($psId) : null;
// A contract that does not exist and one this user may not see get the same answer.
if (($psId > 0 && !$psK) || !$psPeople->allowed($psCtx, $psRole, $psK)) $psOut(403, ['ok' => false]);
$psQ = trim(preg_replace('/\s+/u', ' ', $psText('q')) ?? '');
if (mb_strlen($psQ) < 2 || mb_strlen($psQ) > 100) $psOut(200, ['ok' => true, 'items' => [], 'more' => false]);
$psRows = $psPeople->find($psCtx, $psRole, $psQ, $psK, (int)$psText('ref'), ContractPeople::LIMIT + 1);
$psItems = array_map(fn($r) => ['id' => (int)$r['id'], 'name' => (string)($r['full_name'] ?: $r['username']), 'meta' => (string)($r['email'] ?: $r['username'])],
    array_slice($psRows, 0, ContractPeople::LIMIT));
$psOut(200, ['ok' => true, 'items' => $psItems, 'more' => count($psRows) > ContractPeople::LIMIT]);
