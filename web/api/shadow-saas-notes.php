<?php
/**
 * Shadow SaaS app notes API
 *
 * The Notes modal in a Shadow SaaS app's details (Applications and New tabs)
 * keeps an append-only review log per app: why it was approved, the status of
 * communication with its users, and so on.
 *
 *   GET  ?id=<shadow_saas id>                 -> the app's notes, oldest first
 *   POST {csrf_token, id, note} (JSON)       -> add a note
 *
 * Who: the Shadow SaaS pages' own rule. Administrator, cyber_tprm and auditor
 * may read; only administrator and cyber_tprm may add (auditors are read-only
 * there). Notes are returned as plain text for the page to render with
 * textContent; created_at is UTC (ISO 8601, Z).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once '../includes/init.php';

requireAuth();

$auth = Auth::getInstance();
$acl = ACL::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();

$isAdmin = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor = $acl->hasGroup('auditor');
$canRead = $isAdmin || $isCyberTPRM || $isAuditor;
$canAdd = $isAdmin || $isCyberTPRM;

const SS_NOTE_MAX = 5000;

function ssNotesOut(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ssNoteRow(array $r): array
{
    $at = (string)$r['created_at'];
    try {
        $at = (new DateTime($at, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    } catch (Exception $e) {
        // Leave the stored value as is.
    }
    return [
        'id'         => (int)$r['id'],
        'author'     => (string)$r['author_name'],
        'note'       => (string)$r['note'],
        'created_at' => $at,
    ];
}

if (!$canRead) {
    ssNotesOut(403, ['success' => false, 'message' => 'Access denied.']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $app = $id > 0 ? $db->fetchOne('SELECT id FROM shadow_saas WHERE id = :id', [':id' => $id]) : null;
    if (!$app) {
        ssNotesOut(404, ['success' => false, 'message' => 'Application not found.']);
    }
    try {
        $rows = $db->fetchAll(
            'SELECT id, author_name, note, created_at FROM shadow_saas_notes WHERE shadow_saas_id = :id ORDER BY id',
            [':id' => $id]
        );
    } catch (Throwable $e) {
        error_log('Shadow SaaS notes read failed: ' . $e->getMessage());
        ssNotesOut(503, ['success' => false, 'message' => 'Notes are not available yet. Restart the container to apply the database update.']);
    }
    ssNotesOut(200, ['success' => true, 'can_add' => $canAdd, 'notes' => array_map('ssNoteRow', $rows)]);
}

if ($method !== 'POST') {
    ssNotesOut(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input) || !$security->validateCSRFToken((string)($input['csrf_token'] ?? ''))) {
    ssNotesOut(403, ['success' => false, 'message' => 'Invalid request. Reload the page and try again.']);
}
// The token is single-use: hand back the next one with every answer below.
$next = $security->getCSRFToken();

if (!$canAdd) {
    ssNotesOut(403, ['success' => false, 'message' => 'Access denied.', 'csrf_token' => $next]);
}

$id = (int)($input['id'] ?? 0);
$app = $id > 0 ? $db->fetchOne('SELECT id, vendor_name FROM shadow_saas WHERE id = :id', [':id' => $id]) : null;
if (!$app) {
    ssNotesOut(404, ['success' => false, 'message' => 'Application not found.', 'csrf_token' => $next]);
}

// Plain text: normalize newlines, drop control characters other than tab and
// newline, and cap the length.
$note = str_replace(["\r\n", "\r"], "\n", (string)($input['note'] ?? ''));
$note = trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $note) ?? '');
if ($note === '') {
    ssNotesOut(400, ['success' => false, 'message' => 'Write a note first.', 'csrf_token' => $next]);
}
if (mb_strlen($note) > SS_NOTE_MAX) {
    ssNotesOut(400, ['success' => false, 'message' => 'A note can be at most ' . SS_NOTE_MAX . ' characters.', 'csrf_token' => $next]);
}

$author = trim((string)($user['full_name'] ?? '')) ?: (string)($user['username'] ?? '');
try {
    $noteId = (int)$db->insert('shadow_saas_notes', [
        'shadow_saas_id' => $id,
        'user_id'        => (int)$user['id'],
        'author_name'    => mb_substr($author, 0, 255),
        'note'           => $note,
    ]);
    $row = $db->fetchOne('SELECT id, author_name, note, created_at FROM shadow_saas_notes WHERE id = :id', [':id' => $noteId]);
} catch (Throwable $e) {
    error_log('Shadow SaaS note insert failed: ' . $e->getMessage());
    ssNotesOut(503, ['success' => false, 'message' => 'The note could not be saved.', 'csrf_token' => $next]);
}

$auth->audit((int)$user['id'], 'shadow_saas_note_added', 'shadow_saas', $id, [
    'new' => ['note_id' => $noteId, 'vendor_name' => (string)$app['vendor_name'], 'length' => mb_strlen($note)],
]);

ssNotesOut(200, ['success' => true, 'note' => ssNoteRow($row), 'csrf_token' => $next]);
