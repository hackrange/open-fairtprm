<?php
/**
 * Vendor type-ahead for the contract forms (New contract, Edit details).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * GET ?q=<at least 2 characters>[&contract=<id>]. Finds vendors by company name, domain (also sister domains),
 * primary contact email or primary contact name, from the same list the forms offered before (every vendor that is
 * not rejected and has a name). Open to the people who may file a new contract, or who may edit the contract named
 * in contract=. Returns at most 15 matches; a contact is shown only when the search matched that contact.
 */
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$vsOut = function (int $code, array $body) { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; };
if (!Auth::getInstance()->isAuthenticated()) $vsOut(401, ['ok' => false]);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') $vsOut(405, ['ok' => false]);
if (!ContractService::enabled()) $vsOut(404, ['ok' => false]);
$db = Database::getInstance();
$vsCtx = ContractService::ctx();
$vsAllowed = ContractService::canIntake($vsCtx);
$vsContract = (int)($_GET['contract'] ?? 0);
if (!$vsAllowed && $vsContract > 0) {
    $vsSvc = new ContractService($db);
    $vsRow = $vsSvc->get($vsContract);
    $vsAllowed = $vsRow && $vsSvc->canEdit($vsCtx, $vsRow);
}
if (!$vsAllowed) $vsOut(403, ['ok' => false]);
$vsQ = trim(preg_replace('/\s+/u', ' ', is_string($_GET['q'] ?? null) ? $_GET['q'] : ''));
if (mb_strlen($vsQ) < 2 || mb_strlen($vsQ) > 100) $vsOut(200, ['ok' => true, 'items' => []]);
$vsLike = '%' . addcslashes(mb_strtolower($vsQ), '\\%_') . '%';
$vsRows = $db->fetchAll(
    "SELECT id, vendor_name, vendor_domain, vendor_sisterdomains, primary_contact_email, primary_contact_details
       FROM vendor_onboarding_requests
      WHERE status NOT IN ('rejected') AND vendor_name <> ''
        AND (LOWER(vendor_name) LIKE :a OR LOWER(vendor_domain) LIKE :b OR LOWER(COALESCE(vendor_sisterdomains, '')) LIKE :c
             OR LOWER(COALESCE(primary_contact_email, '')) LIKE :d OR LOWER(COALESCE(primary_contact_details, '')) LIKE :e)
      ORDER BY (LOWER(vendor_name) LIKE :f) DESC, (LOWER(vendor_domain) LIKE :g) DESC, vendor_name
      LIMIT 15",
    [':a' => $vsLike, ':b' => $vsLike, ':c' => $vsLike, ':d' => $vsLike, ':e' => $vsLike,
     ':f' => addcslashes(mb_strtolower($vsQ), '\\%_') . '%', ':g' => addcslashes(mb_strtolower($vsQ), '\\%_') . '%']);
$vsNeedle = mb_strtolower($vsQ);
$vsItems = [];
foreach ($vsRows as $r) {
    $hit = fn($v) => $v !== null && $v !== '' && mb_strpos(mb_strtolower((string)$v), $vsNeedle) !== false;
    $via = $hit($r['vendor_name']) ? 'name' : ($hit($r['vendor_domain']) || $hit($r['vendor_sisterdomains']) ? 'domain'
         : ($hit($r['primary_contact_email']) ? 'email' : 'contact'));
    $vsItems[] = ['id' => (int)$r['id'], 'name' => (string)$r['vendor_name'], 'domain' => (string)$r['vendor_domain'], 'via' => $via,
                  'contact' => $via === 'email' ? (string)$r['primary_contact_email'] : ($via === 'contact' ? mb_substr((string)$r['primary_contact_details'], 0, 120) : '')];
}
$vsOut(200, ['ok' => true, 'items' => $vsItems]);
