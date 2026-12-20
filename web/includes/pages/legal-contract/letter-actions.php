<?php
// Legal contract page: notice letter form posts. Runs inside the POST switch of actions.php (CSRF already checked);
// sets $flash. Page scope variables.
$nlSvc = new ContractNoticeLetter($db, $clmSvc);
$nlId = (int)($_POST['letter_id'] ?? 0);
// Only the legal side may end a contract, so only its forms carry the Terminate option; decide() checks again.
$nlEnd = function () use ($clmRenewSvc, $clmCtx, $clmId, $clmSvc) {
    if (empty($_POST['set_terminate']) || !ContractService::isLegalSide($clmCtx)) return true;
    $k = $clmSvc->get($clmId);
    if (!$k || $k['status'] !== 'executed' || $k['renewal_decision'] === 'terminate') return true;
    try {
        $clmRenewSvc->decide($clmCtx, $clmId, 'terminate', t('contracts.nl_decision_note'));
        return true;
    } catch (Throwable $e) {
        error_log('legal-contract: decision after notice letter: ' . $e->getMessage());
        return false;
    }
};
switch ((string)$_POST['op']) {
    case 'letter_save':
        $nlSvc->save($clmCtx, $clmId, $nlId, array_intersect_key($_POST, array_flip(['kind', 'recipient_name', 'recipient_email', 'recipient_address',
            'subject', 'body', 'letter_date', 'signer_name', 'signer_title'])));
        $flash = ['ok', $nlId ? 'contracts.nl_saved' : 'contracts.nl_created'];
        break;
    case 'letter_email':
        $nlSvc->email($clmCtx, $clmId, $nlId);
        $flash = $nlEnd() ? ['ok', 'contracts.nl_emailed'] : ['err', 'contracts.err_nl_decision'];
        break;
    case 'letter_handoff':
        $nlSvc->handOff($clmCtx, $clmId, $nlId, (int)($_POST['user_id'] ?? 0), (string)($_POST['email_text'] ?? ''));
        $flash = $nlEnd() ? ['ok', 'contracts.nl_handed'] : ['err', 'contracts.err_nl_decision'];
        break;
    case 'letter_recall':
        $nlSvc->recall($clmCtx, $clmId, $nlId);
        $flash = ['ok', 'contracts.nl_recalled'];
        break;
    case 'letter_cancel':
        $nlSvc->cancel($clmCtx, $clmId, $nlId);
        $flash = ['ok', 'contracts.nl_cancelled'];
        break;
    case 'letter_complete':
        $f = $_FILES['notice_proof'] ?? null;
        $nPath = null;
        if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new InvalidArgumentException(in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'contracts.err_too_large' : 'contracts.err_file');
            }
            $nPath = $f['tmp_name'];
        }
        (new ContractNoticeService($db, $clmSvc))->completeLetter($clmCtx, $clmId, $nlId,
            array_intersect_key($_POST, array_flip(['sent_on', 'sent_time', 'method', 'sent_to', 'note'])), $nPath, (string)($f['name'] ?? ''));
        $flash = $nlEnd() ? ['ok', 'contracts.nt_recorded'] : ['err', 'contracts.err_nl_decision'];
        break;
}
