<?php // Employee NDAs: downloads and form posts (form key checked, then redirect). Page scope variables; see employee-ndas.php.
$enSend = function (string $bytes, string $name, string $type): never {
    header('Content-Type: ' . $type);
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($bytes));
    header('X-Content-Type-Options: nosniff');
    echo $bytes;
    exit;
};
if ($enCtx && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        if (isset($_GET['template'])) {
            if (!EmployeeNdaAccess::maySend($enCtx)) throw new RuntimeException('contracts.err_denied');
            $enSend($enTpl->document((int)$_GET['template']), 'Employee-NDA-template.docx', ContractDocx::MIME);
        }
        if ($enId && isset($_GET['copy'])) $enSend($enSvc->copyFor($enCtx, $enId), 'Signed-employee-NDA-' . $enId . '.pdf', 'application/pdf');
        if ($enId && isset($_GET['proposal'])) $enSend($enSvc->proposal($enCtx, $enId, (int)$_GET['proposal']), 'Proposed-changes-' . $enId . '.docx', ContractDocx::MIME);
        if ($enId && isset($_GET['current'])) $enSend($enSvc->current($enCtx, $enId), 'Employee-NDA-' . $enId . '.docx', ContractDocx::MIME);
    } catch (Throwable $e) {
        if (!str_starts_with($e->getMessage(), 'contracts.')) error_log('employee-ndas: ' . $e->getMessage());
        http_response_code(404);
        exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $id = (int)$p('id'); $op = preg_replace('/[^a-z_]/', '', $p('op'));
    $flash = ['ok', 'employee-nda.saved', '']; $go = 'employee-ndas.php' . ($id && !str_starts_with($op, 'template') && $op !== 'emergency_end' ? '?id=' . $id : '');
    $upload = function (): string {
        $f = $_FILES['document'] ?? null;
        if (!is_array($f) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) throw new InvalidArgumentException('contracts.err_file');
        if ((int)$f['size'] > ContractService::MAX_BYTES) throw new InvalidArgumentException('contracts.err_too_large');
        return (string)file_get_contents($f['tmp_name']);
    };
    $states = fn(): array => is_array($_POST['states'] ?? null) ? $_POST['states'] : [];
    try {
        if (!$security->validateCSRFToken($p('csrf_token'))) throw new RuntimeException('contracts.err_csrf');
        if (!$enCtx && $op !== 'emergency') throw new RuntimeException('contracts.err_denied');
        switch ($op) {
            case 'emergency': EmployeeNdaAccess::emergency($db, $enUid, $enActing, $p('reason')); $flash[1] = EmployeeNdaAccess::$told > 0 ? 'employee-nda.saved_emergency' : 'employee-nda.saved_emergency_untold'; break;
            case 'emergency_end': EmployeeNdaAccess::endEmergency($db, $enCtx, $id); break;
            case 'invite':
                $r = $enSvc->create($enCtx, (int)$p('template_id'), $p('name'), $p('email'), $p('job_title'), $p('department'), $p('mode'), $p('send') === '1');
                $flash = ['ok', $r['emailed'] ? 'nda.saved_invite_mailed' : 'nda.saved_invite', $r['url']]; break;
            case 'resend':
                $r = $enSvc->resend($enCtx, $id, $p('send') === '1');
                $flash = ['ok', $r['emailed'] ? 'nda.saved_invite_mailed' : 'nda.saved_invite', $r['url']]; break;
            case 'cancel': $enSvc->cancel($enCtx, $id); $flash[1] = 'nda.saved_cancel'; break;
            case 'assign': $enSvc->assign($enCtx, $id, (int)$p('template_id')); break;
            case 'confirm_details': $enSvc->confirmDetails($enCtx, $id, (int)$p('generation')); break;
            case 'answer': $enSvc->answer($enCtx, $id, $p('body'), true); break;
            case 'note': $enSvc->answer($enCtx, $id, $p('body'), false); break;
            case 'close_question': $enSvc->closeQuestion($enCtx, $id, (int)$p('seen')); break;
            case 'decide':
                if ($p('how') !== 'refused' && $p('confirm') !== '1') throw new InvalidArgumentException('nda.err_confirm');
                $enSvc->decide($enCtx, $id, (int)$p('version'), $p('sha'), $p('how'), (int)$p('seen'), $p('how') === 'replaced' ? $upload() : ''); break;
            case 'template_default': $enTpl->create($enCtx, EmployeeNdaText::NAME, EmployeeNdaText::docx(), $p('employer'), $states(), $p('mode')); $flash[1] = 'nda.saved_template_default'; break;
            case 'template_add': $enTpl->create($enCtx, $p('name'), $upload(), $p('employer'), $states(), $p('mode'), (int)$p('based_on') ?: null); $flash[1] = 'nda.saved_template_add'; break;
            case 'template_publish': $enTpl->publish($enCtx, $id, $p('print'), $p('reviewed') === '1'); $flash[1] = 'nda.saved_template_publish'; break;
            case 'template_close': $enTpl->close($enCtx, $id, $p('how'), $p('reason')); break;
            default: $flash = ['err', 'contracts.err_generic', ''];
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^(nda|employee-nda|contracts|contract-portal)\.(nda_)?err_[a-z_]+$/', $msg)) { error_log('employee-ndas: ' . $msg); $msg = 'contracts.err_generic'; }
        $flash = ['err', $msg, ''];
    }
    $session->set('employee_ndas_flash', $flash);
    header('Location: ' . $go . (str_starts_with($op, 'template') ? '#templates' : ''));
    exit;
}
