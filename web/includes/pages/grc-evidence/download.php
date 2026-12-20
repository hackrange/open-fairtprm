<?php
// grc-evidence.php: Evidence file download: decrypted, integrity checked, sent as an attachment with a safe type.
// Included in place; runs in the page's scope.
// Download handler
if (isset($_GET['download']) && is_numeric($_GET['download'])) {
    $evId = (int)$_GET['download'];
    $ev = $db->fetchOne('SELECT * FROM grc_evidence WHERE id = :id', [':id' => $evId]);
    if ($ev && !empty($ev['encrypted_data'])) {
        try {
            $decrypted = $encryption->decryptRaw($ev['encrypted_data']);
            // Integrity: evidence recorded with a SHA-256 (signed open-ctem reports)
            // is only served when the stored bytes still match it.
            if (!empty($ev['content_sha256']) && !hash_equals($ev['content_sha256'], hash('sha256', $decrypted))) {
                throw new Exception('evidence integrity check failed');
            }
            // SECURITY: sanitize filename (no CR/LF/quote header injection) and only
            // serve a known-renderable MIME inline-safely; anything else is forced to
            // octet-stream. Always attachment + nosniff to prevent stored-XSS sniffing.
            $filename = str_replace(["\r", "\n", '"', "\0"], '', basename($ev['file_name'] ?? ('evidence_' . $evId)));
            $allowedMimes = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'text/plain', 'text/csv',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            $mime = in_array($ev['file_mime'] ?? '', $allowedMimes, true) ? $ev['file_mime'] : 'application/octet-stream';
            header('Content-Type: ' . $mime);
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($decrypted));
            echo $decrypted;
            exit;
        } catch (Exception $ex) {
            $msg = t('grc-evidence.decrypt_failed');
            $msgType = 'danger';
        }
    } else {
        $msg = t('grc-evidence.file_not_found');
        $msgType = 'danger';
    }
}
