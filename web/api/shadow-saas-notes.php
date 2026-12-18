<?php
/**
 * Shadow SaaS app notes API
 *
 * The Notes modal in a Shadow SaaS app's details (Applications and New tabs)
 * keeps a review log per app: why it was approved, the status of
 * communication with its users, and so on.
 *
 *   GET  ?id=<shadow_saas id>                                -> the app's notes, oldest first
 *   POST {csrf_token, id, note} (JSON)                      -> add a note
 *   POST {csrf_token, id, action: "edit", note_id, note}    -> edit your own note
 *   POST {csrf_token, id, action: "delete", note_id}        -> delete a note
 *
 * Who: the Shadow SaaS pages' own rule. Administrator, cyber_tprm and auditor
 * may read; only administrator and cyber_tprm may add (auditors are read-only
 * there). Whoever may add may edit and delete the notes they wrote; an
 * administrator may also delete anyone's (never edit them). Ownership is
 * enforced in the UPDATE / DELETE itself. Each edit and delete is audited with
 * the text it replaced or removed. Notes are returned as plain text for the
 * page to render with textContent; created_at / edited_at are UTC (ISO 8601, Z).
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

function ssNoteUtc(?string $at): ?string
{
    if ($at === null || $at === '') return null;
    try {
        return (new DateTime($at, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    } catch (Exception $e) {
        return $at;
    }
}

/** A note for the page, with what this user may do to it. */
function ssNoteRow(array $r): array
{
    global $user, $canAdd, $isAdmin;
    $mine = $r['user_id'] !== null && (int)$r['user_id'] === (int)$user['id'];
    return [
        'id'         => (int)$r['id'],
        'author'     => (string)$r['author_name'],
        'note'       => (string)$r['note'],
        'created_at' => ssNoteUtc((string)$r['created_at']),
        'edited_at'  => ssNoteUtc($r['edited_at'] ?? null),
        'can_edit'   => $canAdd && $mine,
        'can_delete' => ($canAdd && $mine) || $isAdmin,
    ];
}

/** Plain text: normalized newlines, no control characters but tab and newline, capped. Exits on a bad note. */
function ssNoteText($raw, string $next): string
{
    $note = str_replace(["\r\n", "\r"], "\n", is_string($raw) ? $raw : '');
    $note = trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $note) ?? '');
    if ($note === '') {
        ssNotesOut(400, ['success' => false, 'message' => 'Write a note first.', 'csrf_token' => $next]);
    }
    if (mb_strlen($note) > SS_NOTE_MAX) {
        ssNotesOut(400, ['success' => false, 'message' => 'A note can be at most ' . SS_NOTE_MAX . ' characters.', 'csrf_token' => $next]);
    }
    return $note;
}

const SS_NOTE_COLS = 'id, user_id, author_name, note, created_at, edited_at';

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
            'SELECT ' . SS_NOTE_COLS . ' FROM shadow_saas_notes WHERE shadow_saas_id = :id ORDER BY id',
            [':id' => $id]
        );
    } catch (Throwable $e) {
        error_log('Shadow SaaS notes read failed: ' . $e->getMessage());
        ssNotesOut(503, ['success' => false, 'message' => 'Notes are not available yet. Restart the container to apply the database update.']);
    }
    ssNotesOut(200, ['success' => true, 'can_add' => $canAdd, 'is_admin' => $isAdmin, 'notes' => array_map('ssNoteRow', $rows)]);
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

$action = (string)($input['action'] ?? 'add');
if (!in_array($action, ['add', 'edit', 'delete'], true)) {
    ssNotesOut(400, ['success' => false, 'message' => 'Unknown action.', 'csrf_token' => $next]);
}
// Adding and editing need the add right; deleting needs it too unless an administrator.
if (!$canAdd && !($action === 'delete' && $isAdmin)) {
    ssNotesOut(403, ['success' => false, 'message' => 'Access denied.', 'csrf_token' => $next]);
}

$id = (int)($input['id'] ?? 0);
$app = $id > 0 ? $db->fetchOne('SELECT id, vendor_name FROM shadow_saas WHERE id = :id', [':id' => $id]) : null;
if (!$app) {
    ssNotesOut(404, ['success' => false, 'message' => 'Application not found.', 'csrf_token' => $next]);
}

if ($action !== 'add') {
    $noteId = (int)($input['note_id'] ?? 0);
    $old = $noteId > 0 ? $db->fetchOne('SELECT ' . SS_NOTE_COLS . ' FROM shadow_saas_notes WHERE id = :n AND shadow_saas_id = :id',
                                       [':n' => $noteId, ':id' => $id]) : null;
    if (!$old) {
        ssNotesOut(404, ['success' => false, 'message' => 'Note not found.', 'csrf_token' => $next]);
    }
    $mine = $old['user_id'] !== null && (int)$old['user_id'] === (int)$user['id'];
    if ($action === 'edit') {
        if (!$mine) {
            ssNotesOut(403, ['success' => false, 'message' => 'You can only edit your own notes.', 'csrf_token' => $next]);
        }
        $note = ssNoteText($input['note'] ?? '', $next);
        try {
            // The author check is part of the UPDATE, so it holds even if the note changed hands meanwhile.
            $db->query('UPDATE shadow_saas_notes SET note = :t, edited_at = UTC_TIMESTAMP() WHERE id = :n AND shadow_saas_id = :id AND user_id = :u',
                       [':t' => $note, ':n' => $noteId, ':id' => $id, ':u' => (int)$user['id']]);
            $row = $db->fetchOne('SELECT ' . SS_NOTE_COLS . ' FROM shadow_saas_notes WHERE id = :n AND shadow_saas_id = :id', [':n' => $noteId, ':id' => $id]);
        } catch (Throwable $e) {
            error_log('Shadow SaaS note edit failed: ' . $e->getMessage());
            ssNotesOut(503, ['success' => false, 'message' => 'The note could not be saved.', 'csrf_token' => $next]);
        }
        if (!$row || (int)$row['user_id'] !== (int)$user['id']) {
            ssNotesOut(404, ['success' => false, 'message' => 'Note not found.', 'csrf_token' => $next]);
        }
        if ($old['note'] !== $note) {
            $auth->audit((int)$user['id'], 'shadow_saas_note_edited', 'shadow_saas', $id, [
                'old' => ['note_id' => $noteId, 'note' => (string)$old['note']],
                'new' => ['note_id' => $noteId, 'vendor_name' => (string)$app['vendor_name'], 'length' => mb_strlen($note)],
            ]);
        }
        ssNotesOut(200, ['success' => true, 'note' => ssNoteRow($row), 'csrf_token' => $next]);
    }
    // delete: your own (with the add right), or any as an administrator.
    if (!(($canAdd && $mine) || $isAdmin)) {
        ssNotesOut(403, ['success' => false, 'message' => 'You can only delete your own notes.', 'csrf_token' => $next]);
    }
    try {
        $st = $isAdmin
            ? $db->query('DELETE FROM shadow_saas_notes WHERE id = :n AND shadow_saas_id = :id', [':n' => $noteId, ':id' => $id])
            : $db->query('DELETE FROM shadow_saas_notes WHERE id = :n AND shadow_saas_id = :id AND user_id = :u', [':n' => $noteId, ':id' => $id, ':u' => (int)$user['id']]);
    } catch (Throwable $e) {
        error_log('Shadow SaaS note delete failed: ' . $e->getMessage());
        ssNotesOut(503, ['success' => false, 'message' => 'The note could not be deleted.', 'csrf_token' => $next]);
    }
    if (method_exists($st, 'rowCount') && $st->rowCount() !== 1) {
        ssNotesOut(404, ['success' => false, 'message' => 'Note not found.', 'csrf_token' => $next]);
    }
    $auth->audit((int)$user['id'], 'shadow_saas_note_deleted', 'shadow_saas', $id, [
        'old' => ['note_id' => $noteId, 'author' => (string)$old['author_name'], 'author_id' => $old['user_id'] !== null ? (int)$old['user_id'] : null,
                  'created_at' => ssNoteUtc((string)$old['created_at']), 'note' => (string)$old['note']],
        'new' => ['vendor_name' => (string)$app['vendor_name'], 'by' => $mine ? 'author' : 'administrator'],
    ]);
    ssNotesOut(200, ['success' => true, 'deleted' => $noteId, 'csrf_token' => $next]);
}

$note = ssNoteText($input['note'] ?? '', $next);

$author = trim((string)($user['full_name'] ?? '')) ?: (string)($user['username'] ?? '');
try {
    $noteId = (int)$db->insert('shadow_saas_notes', [
        'shadow_saas_id' => $id,
        'user_id'        => (int)$user['id'],
        'author_name'    => mb_substr($author, 0, 255),
        'note'           => $note,
    ]);
    $row = $db->fetchOne('SELECT ' . SS_NOTE_COLS . ' FROM shadow_saas_notes WHERE id = :id', [':id' => $noteId]);
} catch (Throwable $e) {
    error_log('Shadow SaaS note insert failed: ' . $e->getMessage());
    ssNotesOut(503, ['success' => false, 'message' => 'The note could not be saved.', 'csrf_token' => $next]);
}

$auth->audit((int)$user['id'], 'shadow_saas_note_added', 'shadow_saas', $id, [
    'new' => ['note_id' => $noteId, 'vendor_name' => (string)$app['vendor_name'], 'length' => mb_strlen($note)],
]);

ssNotesOut(200, ['success' => true, 'note' => ssNoteRow($row), 'csrf_token' => $next]);
