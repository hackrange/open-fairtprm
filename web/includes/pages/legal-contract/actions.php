<?php
// Legal contract page: form posts (CSRF checked), then post/redirect/get back to the right card.
// Page scope variables; see legal-contract.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contracts.saved'];
    // Signing links are shown once, to copy; only their hashes are stored.
    $clmSignLinks = function (array $links) use ($session) {
        $enc = new Encryption();
        $session->set('contracts_sign_new', array_map(fn($l) => ['name' => $l['name'], 'email' => $l['email'],
            'url' => $enc->encrypt($l['url']), 'emailed' => (bool)$l['emailed']], $links));
    };
    // A review goes on when the page is closed; a waiting page sends a run id to follow its steps.
    $clmAiRun = function (callable $do) use ($db, $clmCtx, $clmId) {
        ignore_user_abort(true);
        $svc = new ContractReviewService($db);
        $svc->progress = ContractReviewProgress::start((int)$clmCtx['uid'], $clmId, is_string($_POST['progress'] ?? null) ? $_POST['progress'] : '');
        try { $do($svc); } finally { $svc->progress?->end(); }
    };
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } elseif ($clmInactive) {
        // An imported contract that is not activated yet changes only by Activate or Delete (legal-contract-import.php).
        $flash = ['err', 'contracts.act_err_edit'];
    } elseif (!empty($clmCtx['read_only'])) {
        // Temporary read access: nothing on this page may be changed (ContractService::logEvent refuses it too).
        $flash = ['err', 'contracts.err_read_only'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'delete_request':
                    (new ContractDeletionService($db, $clmSvc))->request($clmCtxFull, $clmId, (string)($_POST['delete_reason'] ?? ''), !empty($_POST['del_ok']));
                    $flash = ['ok', 'contracts.del_requested'];
                    break;
                case 'delete_now':
                    (new ContractDeletionService($db, $clmSvc))->deleteNow($clmCtxFull, $clmId, (string)($_POST['delete_reason'] ?? ''), !empty($_POST['del_ok']));
                    $flash = ['ok', 'contracts.del_deleted'];
                    break;
                case 'delete_approve':
                    (new ContractDeletionService($db, $clmSvc))->approve($clmCtxFull, (int)($_POST['request_id'] ?? 0), (string)($_POST['decision_note'] ?? ''), !empty($_POST['del_ok']));
                    $flash = ['ok', 'contracts.del_deleted'];
                    break;
                case 'delete_reject':
                    (new ContractDeletionService($db, $clmSvc))->reject($clmCtxFull, (int)($_POST['request_id'] ?? 0), (string)($_POST['decision_note'] ?? ''));
                    $flash = ['ok', 'contracts.del_rejected'];
                    break;
                case 'hold_place':
                    (new ContractHoldService($db, $clmSvc))->place($clmCtxFull, $clmId, (string)($_POST['hold_matter'] ?? ''), (string)($_POST['hold_reason'] ?? ''));
                    $flash = ['ok', 'contracts.hold_placed'];
                    break;
                case 'hold_release':
                    (new ContractHoldService($db, $clmSvc))->release($clmCtxFull, $clmId, (int)($_POST['hold_id'] ?? 0), (string)($_POST['hold_reason'] ?? ''));
                    $flash = ['ok', 'contracts.hold_released'];
                    break;
                case 'delete_cancel':
                    (new ContractDeletionService($db, $clmSvc))->cancel($clmCtxFull, (int)($_POST['request_id'] ?? 0));
                    $flash = ['ok', 'contracts.del_cancelled'];
                    break;
                case 'details':
                    $clmSvc->updateDetails($clmCtx, $clmId, $_POST);
                    if (array_key_exists('procurement_owner_id', $_POST) && ContractRenewalService::canManage($clmCtx)) {
                        $clmRenewSvc->updateTerms($clmCtx, $clmId, ['procurement_owner_id' => (string)$_POST['procurement_owner_id']]);
                    }
                    break;
                case 'renewal':
                    $clmRenewSvc->updateTerms($clmCtx, $clmId, array_intersect_key($_POST, array_flip(['renewal_type', 'renewal_term_months',
                        'notice_period_days', 'procurement_owner_id', 'parent_contract_id', 'external_ref'])));
                    $flash = ['ok', 'contracts.rn_saved'];
                    break;
                case 'renewal_decision':
                    $clmRenewSvc->decide($clmCtx, $clmId, isset($_POST['clear']) ? '' : (string)($_POST['decision'] ?? ''), (string)($_POST['decision_note'] ?? ''));
                    $flash = ['ok', 'contracts.rn_decided'];
                    break;
                case 'prepare_agreed':
                    $clmSvc->prepareAgreed($clmCtx, $clmId, (int)($_POST['agreement_id'] ?? 0), (string)($_POST['final_override'] ?? ''));
                    $flash = ['ok', 'contracts.agreed_prepared'];
                    break;
                case 'status':
                    $clmSvc->changeStatus($clmCtx, $clmId, (string)($_POST['to_status'] ?? ''),
                                          ((int)($_POST['signature_version_id'] ?? 0)) ?: null, (string)($_POST['status_note'] ?? ''), (string)($_POST['final_override'] ?? ''),
                                          null, (string)($_POST['exec_reason'] ?? ''));
                    $flash = ['ok', 'contracts.status_saved'];
                    break;
                case 'sign_as_is':
                    $clmSvc->signAsIs($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), (string)($_POST['reason'] ?? ''), !empty($_POST['accept_changes']));
                    $flash = ['ok', 'contracts.sas_done'];
                    break;
                case 'exec_review':
                    (new ContractExecutionService($db))->review($clmCtx, $clmSvc, $clmId, (int)($_POST['evidence_id'] ?? 0), (string)($_POST['review_note'] ?? ''));
                    $flash = ['ok', 'contracts.exec_reviewed'];
                    break;
                case 'exec_late':
                    // The signed copy of a contract that is already executed, found later.
                    $f = $_FILES['executed_file'] ?? null;
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                        throw new InvalidArgumentException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
                            ? 'contracts.err_too_large' : 'contracts.err_file');
                    }
                    try {
                        (new ContractSignatureService($db, $clmSvc))->recordExternal($clmCtx, $clmId, $f['tmp_name'], (string)$f['name'],
                            ['service' => (string)($_POST['ext_service'] ?? ''), 'reference' => (string)($_POST['ext_reference'] ?? ''), 'signed_on' => (string)($_POST['ext_signed_on'] ?? ''),
                             'signers' => (string)($_POST['ext_signers'] ?? ''), 'override' => (string)($_POST['ext_override'] ?? ''), 'late' => true]);
                        $flash = ['ok', 'contracts.exec_late_saved'];
                    } catch (ContractExternalCheck $x) {
                        $flash = ['err', 'contracts.err_exec_late_check'];
                    }
                    break;
                case 'exec_correct':
                    (new ContractExecutionService($db))->correct($clmCtx, $clmSvc, $clmId, (int)($_POST['evidence_id'] ?? 0),
                        ['signed_on' => (string)($_POST['signed_on'] ?? ''), 'signers' => (string)($_POST['signers'] ?? ''), 'reference' => (string)($_POST['reference'] ?? '')], (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.exec_corrected'];
                    break;
                case 'exec_rescind':
                    (new ContractExecutionService($db))->requestRescind($clmCtx, $clmSvc, $clmId, (int)($_POST['evidence_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.exec_rescind_asked'];
                    break;
                case 'exec_rescind_confirm': case 'exec_rescind_drop':
                    (new ContractExecutionService($db))->decideRescind($clmCtx, $clmSvc, $clmId, (int)($_POST['evidence_id'] ?? 0), $_POST['op'] === 'exec_rescind_confirm');
                    $flash = ['ok', $_POST['op'] === 'exec_rescind_confirm' ? 'contracts.exec_rescind_done' : 'contracts.exec_rescind_dropped'];
                    break;
                case 'upload':
                    $f = $_FILES['contract_file'] ?? null;
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                        throw new InvalidArgumentException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
                            ? 'contracts.err_too_large' : 'contracts.err_file');
                    }
                    $clmSvc->addVersion($clmCtx, $clmId, $f['tmp_name'], (string)$f['name'], (string)($_POST['source'] ?? ''),
                                        ((int)($_POST['based_on_version_id'] ?? 0)) ?: null, (string)($_POST['version_note'] ?? ''));
                    $flash = ['ok', 'contracts.uploaded'];
                    break;
                case 'review_return':
                    // The copy back from internal review done by hand in SharePoint.
                    $f = $_FILES['review_file'] ?? null;
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                        throw new InvalidArgumentException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
                            ? 'contracts.err_too_large' : 'contracts.err_file');
                    }
                    $clmSvc->returnReviewCopy($clmCtx, $clmId, $f['tmp_name'], (int)($_POST['based_on_version_id'] ?? 0));
                    $flash = ['ok', 'contracts.rc_returned'];
                    break;
                case 'notice_record':
                    $f = $_FILES['notice_proof'] ?? null;
                    $nPath = null;
                    if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                            throw new InvalidArgumentException(in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'contracts.err_too_large' : 'contracts.err_file');
                        }
                        $nPath = $f['tmp_name'];
                    }
                    (new ContractNoticeService($db, $clmSvc))->record($clmCtx, $clmId, array_intersect_key($_POST, array_flip(['kind', 'sent_on', 'sent_time', 'method', 'sent_to', 'note'])),
                                                                   $nPath, (string)($f['name'] ?? ''));
                    $flash = ['ok', 'contracts.nt_recorded'];
                    break;
                case 'term_add':
                    (new ContractTermsService($db))->addTerm($clmCtx, $clmId, array_intersect_key($_POST, array_flip(['term_key', 'value_num', 'value_text', 'responsible',
                        'scope_contract_id', 'effective_from', 'effective_to', 'version_id', 'source_locator', 'source_quote', 'predecessor_id'])));
                    $flash = ['ok', 'contracts.tm_added'];
                    break;
                case 'term_confirm':
                    (new ContractTermsService($db))->confirmTerm($clmCtx, $clmId, (int)($_POST['term_id'] ?? 0));
                    $flash = ['ok', 'contracts.tm_confirmed'];
                    break;
                case 'term_void': case 'relation_void':
                    $tmWhat = $_POST['op'] === 'term_void' ? 'term' : 'relation';
                    (new ContractTermsService($db))->void($clmCtx, $clmId, $tmWhat, (int)($_POST[$tmWhat . '_id'] ?? 0), (string)($_POST['void_reason'] ?? ''));
                    $flash = ['ok', 'contracts.tm_voided'];
                    break;
                case 'relation_add':
                    (new ContractTermsService($db))->addRelation($clmCtx, $clmId, array_intersect_key($_POST, array_flip(['kind', 'target_contract_id', 'scope_contract_id',
                        'effective_from', 'effective_to', 'note'])));
                    $flash = ['ok', 'contracts.tm_rel_added'];
                    break;
                case 'notice_void':
                    (new ContractNoticeService($db, $clmSvc))->void($clmCtx, $clmId, (int)($_POST['notice_id'] ?? 0), (string)($_POST['void_reason'] ?? ''));
                    $flash = ['ok', 'contracts.nt_voided'];
                    break;
                case 'sla': case 'obligation_add': case 'obligation_confirm': case 'obligation_dismiss': case 'obligation_replace': case 'obligation_close': case 'obligation_reassign': case 'obligation_event': case 'obligation_find':
                    require __DIR__ . ($_POST['op'] === 'sla' ? '/sla-actions.php' : '/obligation-actions.php');
                    break;
                case 'letter_save': case 'letter_email': case 'letter_handoff': case 'letter_recall': case 'letter_cancel': case 'letter_complete':
                    require __DIR__ . '/letter-actions.php';
                    break;
                case 'approval_request':
                    (new ContractApprovalService($db, $clmSvc))->request($clmCtx, $clmId, (array)($_POST['approvers'] ?? []), (string)($_POST['note'] ?? ''),
                        array_filter((array)($_POST['rule_pick'] ?? []), fn($v, $k) => is_int($k) && is_string($v) && ctype_digit($v), ARRAY_FILTER_USE_BOTH), !empty($_POST['keep_access']));
                    $flash = ['ok', 'contracts.ap_requested'];
                    break;
                case 'approval_decide':
                    $apTo = (string)($_POST['decision'] ?? '');
                    (new ContractApprovalService($db, $clmSvc))->decide($clmCtx, $clmId, (int)($_POST['package_id'] ?? 0), $apTo, (string)($_POST['comment'] ?? ''));
                    $flash = ['ok', $apTo === 'rejected' ? 'contracts.ap_decided_rejected' : 'contracts.ap_decided_approved'];
                    break;
                case 'approval_withdraw':
                    (new ContractApprovalService($db, $clmSvc))->withdraw($clmCtx, $clmId, (int)($_POST['package_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.ap_withdrawn'];
                    break;
                case 'duty_reassign':
                    // The task must belong to this contract: the page the user is on is the one they may open.
                    $dutyId = (int)($_POST['task_id'] ?? 0);
                    $dutySvc = new ContractIdentityService($db, $clmSvc);
                    $dutyMine = false;
                    foreach ($dutySvc->forContract($clmId) as $dutyRows) foreach ($dutyRows as $dutyRow) if ((int)$dutyRow['id'] === $dutyId) $dutyMine = $dutyRow['kind'];
                    if ($dutyMine === false) throw new RuntimeException('contracts.err_id_task');
                    $dutySvc->resolve($clmCtx, $dutyId, (int)($_POST['user_id'] ?? 0), (string)($_POST['note'] ?? ''));
                    $flash = ['ok', $dutyMine === 'signer' ? 'contracts.duty_closed' : 'contracts.duty_saved'];
                    break;
                case 'access_restrict':
                    (new ContractAccessService($db, $clmSvc))->restrict($clmCtx, $clmId, (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.acc_saved_restricted'];
                    break;
                case 'access_unrestrict':
                    (new ContractAccessService($db, $clmSvc))->unrestrict($clmCtx, $clmId, (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.acc_saved_unrestricted'];
                    break;
                case 'access_grant':
                    (new ContractAccessService($db, $clmSvc))->grant($clmCtx, $clmId, (int)($_POST['user_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.acc_saved_granted'];
                    break;
                case 'access_revoke': case 'access_keep':
                    $acDo = $_POST['op'] === 'access_keep' ? 'keep' : 'revoke';
                    (new ContractAccessService($db, $clmSvc))->$acDo($clmCtx, $clmId, (int)($_POST['entry_id'] ?? 0));
                    $flash = ['ok', $acDo === 'keep' ? 'contracts.acc_saved_kept' : 'contracts.acc_saved_revoked'];
                    break;
                case 'access_read_give':
                    (new ContractAccessService($db, $clmSvc))->delegateRead($clmCtx, $clmId, (int)($_POST['user_id'] ?? 0), (string)($_POST['reason'] ?? ''), (string)($_POST['until'] ?? ''));
                    $flash = ['ok', 'contracts.xr_saved_given'];
                    break;
                case 'access_read_answer':
                    $give = ($_POST['answer'] ?? '') === 'give';
                    (new ContractAccessService($db, $clmSvc))->answerRead($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0), $give, (string)($_POST['until'] ?? ''), (string)($_POST['note'] ?? ''));
                    $flash = ['ok', $give ? 'contracts.xq_saved_given' : 'contracts.xq_saved_declined'];
                    break;
                case 'access_read_end':
                    (new ContractAccessService($db, $clmSvc))->endRead($clmCtx, $clmId, (int)($_POST['entry_id'] ?? 0));
                    $flash = ['ok', 'contracts.xr_saved_ended'];
                    break;
                case 'delegate':
                    $clmSvc->delegate($clmCtx, $clmId, (int)($_POST['user_id'] ?? 0));
                    $flash = ['ok', 'contracts.delegated'];
                    break;
                case 'revoke':
                    $clmSvc->revokeDelegation($clmCtx, $clmId, (int)($_POST['user_id'] ?? 0));
                    $flash = ['ok', 'contracts.revoked'];
                    break;
                case 'ai_review':
                    @set_time_limit(1200); // a review is several AI calls (batches sized to the platform)
                    $clmAiVersion = (int)($_POST['version_id'] ?? 0);
                    $clmAiRun(fn($s) => $s->run($clmCtx, $clmId, $clmAiVersion));
                    $flash = ['ok', 'contracts.ai_done'];
                    break;
                case 'final_review':
                    @set_time_limit(1500); // a clause review (unless one can be reused) plus the consistency check
                    $clmAiRun(fn($s) => $s->finalReview($clmCtx, $clmId));
                    $flash = ['ok', 'contracts.fr_done'];
                    break;
                case 'final_draft':
                    // One send-back item into exact edits of the newest version, to review and apply.
                    @set_time_limit(600);
                    (new ContractReviewService($db))->draftEdits($clmCtx, $clmId, 'final', (int)($_POST['final_id'] ?? 0), (string)($_POST['item'] ?? ''), (string)($_POST['text'] ?? ''));
                    $flash = ['ok', 'contracts.draft_done'];
                    break;
                case 'comment_add':
                    $clmSvc->addComment($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), (string)($_POST['body'] ?? ''), (string)($_POST['quote'] ?? ''), (string)($_POST['visibility'] ?? ''));
                    $flash = ['ok', ($_POST['visibility'] ?? '') === 'shared' ? 'contracts.comment_shared_added' : 'contracts.note_added'];
                    break;
                case 'comment_visibility':
                    $cvAuthor = is_string($_POST['author'] ?? null) ? $_POST['author'] : null; $cvOne = (string)($_POST['comment_id'] ?? '');
                    if ($cvAuthor !== null || ($_POST['visibility'] ?? '') === 'shared') $clmSvc->shareSeen($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), $cvOne, $cvAuthor, (string)($_POST['seen'] ?? ''));
                    else $clmSvc->setCommentVisibility($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), $cvOne, (string)($_POST['visibility'] ?? ''));
                    $flash = ['ok', 'contracts.comment_visibility_saved'];
                    break;
                case 'resolve':
                    $rvDec = array_filter((array)($_POST['decision'] ?? []), fn($x) => is_string($x));
                    // Wording counts only for changes marked "Propose new wording" (the box shows only then).
                    $rvProp = array_filter((array)($_POST['proposal'] ?? []), fn($x, $i) => is_string($x) && ($rvDec[$i] ?? '') === 'propose', ARRAY_FILTER_USE_BOTH);
                    $rvAll = (string)($_POST['all'] ?? '');
                    if (in_array($rvAll, ['accept', 'reject'], true)) {
                        // "Accept all" / "Reject all": every change not decided one by one.
                        $rvN = count($clmSvc->revisions($clmId, (int)($_POST['version_id'] ?? 0))['groups']);
                        for ($i = 0; $i < $rvN; $i++) if (($rvDec[$i] ?? '') === '') $rvDec[$i] = $rvAll;
                    }
                    $clmSvc->resolveChanges($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), $rvDec, (array)($_POST['revert'] ?? []), $rvProp);
                    $flash = ['ok', 'contracts.resolved'];
                    break;
                case 'restore':
                    if (($_POST['confirm_restore'] ?? '') !== '1') throw new InvalidArgumentException('contracts.err_confirm_restore');
                    $clmSvc->restoreVersion($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0));
                    $flash = ['ok', 'contracts.restored'];
                    break;
                case 'm365_send':
                    (new ContractSharePoint($db))->send($clmSvc, $clmCtx, $clmId, (int)($_POST['version_id'] ?? 0));
                    $flash = ['ok', 'contracts.m365_sent'];
                    break;
                case 'm365_refresh':
                    $r = (new ContractSharePoint($db))->refresh($clmId, (int)($_POST['link_id'] ?? 0), true);
                    $flash = !empty($r['check_error']) ? ['err', (string)$r['check_error']] : ['ok', 'contracts.m365_checked'];
                    break;
                case 'm365_return':
                    @set_time_limit(300);
                    (new ContractSharePoint($db))->bringBack($clmSvc, $clmCtx, $clmId, (int)($_POST['link_id'] ?? 0));
                    $flash = ['ok', 'contracts.m365_returned'];
                    break;
                case 'm365_close':
                    if (empty($_POST['confirm_close'])) throw new InvalidArgumentException('contracts.m365_err_confirm');
                    (new ContractSharePoint($db))->close($clmSvc, $clmCtx, $clmId, (int)($_POST['link_id'] ?? 0));
                    $flash = ['ok', 'contracts.m365_closed'];
                    break;
                case 'clauses_batch':
                    // Several clauses with the same settings: added in one version, or drafted one after another.
                    $clmAiRun(function ($svc) use ($clmCtx, $clmId, &$flash) {
                        if ($svc->drafts($_POST)) $_POST['draft'] = '1';
                        [$baDone, $baLeft, $baStd] = $svc->batch($clmCtx, $clmId, $_POST);
                        $baKey = !empty($_POST['draft']) ? 'contracts.ba_drafted' : 'contracts.ba_added';
                        $flash = [$baDone ? 'ok' : 'err', $baDone ? $baKey . ($baLeft ? '_partly' : '') : 'contracts.ba_nothing', implode('; ', $baLeft) . ($baDone && $baStd ? ($baLeft ? '. ' : '') . t('contracts.ba_swapped', implode(', ', $baStd)) : '')];
                    });
                    break;
                case 'protections_add':
                    if (!empty($_POST['draft'])) {
                        @set_time_limit(600);
                        (new ContractReviewService($db))->draftClause($clmCtx, $clmId, $_POST);
                        $flash = ['ok', 'contracts.draft_done'];
                        break;
                    }
                    // Playbook protections into the newest Word version as tracked changes.
                    $prSt = ContractVendorRisk::forContract($db, $clmSvc, new ContractReviewService($db), $clm);
                    $prItems = [];
                    $prMode = (string)($_POST['mode'] ?? '');
                    if ($prMode === 'runbook') {
                        // A runbook adds only its own clauses: rewritten in place when found in the document, else added.
                        $prPrefix = (string)(ContractRunbooks::DEFS[(string)($_POST['runbook'] ?? '')]['prefix'] ?? '');
                        if ($prPrefix === '') throw new InvalidArgumentException('contracts.err_generic');
                        foreach ($prSt['prot'] as $pr) {
                            if (!ContractVendorRisk::addable($pr) || !str_starts_with((string)$pr['key'], $prPrefix)) continue;
                            $w = ContractVendorRisk::defaultWording($pr, $prSt['terms']);
                            $q = ($pr['verified'] && $pr['quote'] !== '') ? $pr['quote'] : '';
                            if ($w !== '' && !ContractReviewService::looksLikeInstruction($w)) $prItems[$pr['key']] = ['text' => $w, 'override' => $q === '' && $pr['status'] === 'deviates', 'quote' => $q, 'add_if_missing' => true];
                        }
                    } else {
                        $prKey = (string)($_POST['clause'] ?? '');
                        $prChoice = (string)($_POST['wording'] ?? 'standard') === 'ai' ? 'ai' : 'standard';
                        // Rewrite in place uses the review's own quote of the clause, never text from the form.
                        $prQuote = '';
                        if ((string)($_POST['place'] ?? '') === 'replace') {
                            foreach ($prSt['prot'] as $pr) if ($pr['key'] === $prKey && $pr['verified'] && $pr['quote'] !== '') $prQuote = $pr['quote'];
                            if ($prQuote === '') throw new InvalidArgumentException('contracts.err_sug_find');
                        }
                        $prItems[$prKey] = ['text' => (string)($_POST['text_' . $prChoice] ?? ''), 'override' => $prQuote === '' && !empty($_POST['override']), 'quote' => $prQuote,
                                            'comment' => (string)($_POST['comment'] ?? ''), 'comment_vis' => (string)($_POST['comment_vis'] ?? 'shared')];
                    }
                    $clmSvc->addProtections($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), $prItems, (string)($_POST['after'] ?? ''));
                    $flash = ['ok', 'contracts.prot_added'];
                    break;
                case 'pqc_check':
                    $rbTls = ContractRunbooks::checkTls($db, $clmSvc, $clmCtx, $clmId, (string)($_POST['host'] ?? ''));
                    $flash = ['ok', 'contracts.rb_tls_' . $rbTls['result']];
                    break;
                case 'ai_insert':
                    if (!empty($_POST['draft'])) {
                        // Turn the (edited) suggestion into exact edits across the document, to review and apply.
                        @set_time_limit(600);
                        (new ContractReviewService($db))->draftEdits($clmCtx, $clmId, 'review', (int)($_POST['review_id'] ?? 0), (string)($_POST['clause'] ?? ''), (string)($_POST['text'] ?? ''),
                            ['body' => (string)($_POST['comment'] ?? ''), 'vis' => (string)($_POST['comment_vis'] ?? '')]);
                        $flash = ['ok', 'contracts.draft_done'];
                        break;
                    }
                    (new ContractReviewService($db))->insertSuggestion($clmCtx, $clmId, (int)($_POST['review_id'] ?? 0), (string)($_POST['clause'] ?? ''),
                        (string)($_POST['text'] ?? ''), (string)($_POST['mode'] ?? ''), (string)($_POST['comment'] ?? ''), (string)($_POST['comment_vis'] ?? 'shared'));
                    $flash = ['ok', 'contracts.sug_ins_done'];
                    break;
                case 'ai_apply':
                    (new ContractReviewService($db))->applySuggestions($clmCtx, $clmId, (int)($_POST['question_id'] ?? 0), (array)($_POST['suggestion'] ?? []), (array)($_POST['after'] ?? []));
                    $flash = ['ok', 'contracts.applied'];
                    break;
                case 'ai_apply_drafts':
                    $apPick = array_intersect_key((array)($_POST['pick'] ?? []), array_flip(array_filter((array)($_POST['use'] ?? []), 'is_string')));
                    [, , $apLeft] = (new ContractReviewService($db))->applyDrafts($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), $apPick, array_filter((array)($_POST['after'] ?? []), 'is_array'));
                    $flash = $apLeft ? ['ok', 'contracts.dr_partly', implode(', ', $apLeft)] : ['ok', 'contracts.applied'];
                    break;
                case 'ai_draft_drop':
                    (new ContractReviewService($db))->dropDraft($clmCtx, $clmId, (int)($_POST['question_id'] ?? 0));
                    $flash = ['ok', 'contracts.dr_left_dropped'];
                    break;
                case 'ai_ask':
                    @set_time_limit(600); // one answer, retried once shorter if it was cut off
                    (new ContractReviewService($db))->ask($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), (string)($_POST['question'] ?? ''));
                    $flash = ['ok', 'contracts.ask_done'];
                    break;
                case 'portal_create':
                    $pRes = (new ContractPortalService($db, $clmSvc))->create($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0),
                        (string)($_POST['recipient_email'] ?? ''), (string)($_POST['recipient_name'] ?? ''), (int)($_POST['days'] ?? 0),
                        ($_POST['allow_upload'] ?? '') === '1', (string)($_POST['message'] ?? ''), ($_POST['send_email'] ?? '') === '1', is_string($_POST['edit_mode'] ?? null) ? $_POST['edit_mode'] : 'none');
                    // The link is shown once, to copy; only its hash is stored.
                    $session->set('contracts_portal_new', ['id' => $pRes['id'], 'url' => (new Encryption())->encrypt($pRes['url']), 'emailed' => $pRes['emailed']]);
                    $flash = ['ok', ($_POST['send_email'] ?? '') !== '1' ? 'contracts.portal_created' : ($pRes['emailed'] ? 'contracts.portal_emailed' : 'contracts.portal_email_failed')];
                    break;
                case 'portal_reveal':
                    $pUrl = (new ContractPortalService($db, $clmSvc))->reveal($clmCtx, $clmId, (int)($_POST['link_id'] ?? 0));
                    $session->set('contracts_portal_new', ['id' => (int)($_POST['link_id'] ?? 0), 'url' => (new Encryption())->encrypt($pUrl), 'emailed' => false, 'revealed' => true]);
                    $flash = ['ok', 'contracts.portal_revealed'];
                    break;
                case 'portal_mode': (new ContractPortalService($db, $clmSvc))->setEditMode($clmCtx, $clmId, (int)($_POST['link_id'] ?? 0), (string)($_POST['edit_mode'] ?? '')); $flash = ['ok', 'contracts.portal_mode_saved']; break;
                case 'portal_revoke': (new ContractPortalService($db, $clmSvc))->revoke($clmCtx, $clmId, (int)($_POST['link_id'] ?? 0)); $flash = ['ok', 'contracts.portal_revoked']; break;
                case 'sign_create':
                    $rows = [];
                    foreach ((array)($_POST['signers'] ?? []) as $r) {
                        if (is_array($r)) $rows[] = array_map(fn($x) => is_string($x) ? $x : '', $r);
                    }
                    $spotMap = array_filter(array_map(fn($x) => is_string($x) ? $x : 'auto', (array)($_POST['spot_map'] ?? [])),
                                     fn($x, $k) => is_string($k) && preg_match('/^[A-Za-z0-9]{1,40}$/', $k) && preg_match('/^(auto|none|\d{1,2})$/', $x), ARRAY_FILTER_USE_BOTH);
                    // The places as they are on the page: what was moved since they were last saved counts.
                    if (is_string($_POST['layout'] ?? null) && $_POST['layout'] !== '') (new ContractSignatureService($db, $clmSvc))->saveLayoutIfChanged($clmCtx, $clmId, $_POST['layout']);
                    if (($_POST['via'] ?? '') === 'docusign') {
                        // Through the DocuSign connector. A lost answer is not an error to repeat: the envelope is looked up later.
                        try {
                            (new ContractDocuSignService($db, $clmSvc))->send($clmCtx, $clmId, $rows, ($_POST['sequential'] ?? '') === '1', (int)($_POST['days'] ?? 0),
                                                                             (string)($_POST['message'] ?? ''), $spotMap, ($_POST['printed_read'] ?? '') === '1');
                            $flash = ['ok', 'contracts.ds_sent_flash'];
                        } catch (DocuSignException $dx) {
                            if (!($dx->status === 0 || $dx->status >= 500 || $dx->status === 429) || !(new ContractSignatureService($db, $clmSvc))->connectorOpen($clmId)) throw $dx;
                            $flash = ['ok', 'contracts.ds_pending_flash'];
                        }
                        break;
                    }
                    if (($_POST['via'] ?? '') === 'adobesign') {
                        // Through the Acrobat Sign connector; a lost answer is looked up later, never sent again.
                        try {
                            (new ContractAdobeSignService($db, $clmSvc))->send($clmCtx, $clmId, $rows, ($_POST['sequential'] ?? '') === '1', (int)($_POST['days'] ?? 0),
                                                                              (string)($_POST['message'] ?? ''), $spotMap, ($_POST['printed_read'] ?? '') === '1');
                            $flash = ['ok', 'contracts.as_sent_flash'];
                        } catch (AdobeSignException $ax) {
                            if (!($ax->status === 0 || $ax->status >= 500 || $ax->status === 429) || !(new ContractSignatureService($db, $clmSvc))->connectorOpen($clmId)) throw $ax;
                            $flash = ['ok', 'contracts.as_pending_flash'];
                        }
                        break;
                    }
                    $sRes = (new ContractSignatureService($db, $clmSvc))->create($clmCtx, $clmId, $rows, ($_POST['sequential'] ?? '') === '1',
                        (int)($_POST['days'] ?? 0), (string)($_POST['message'] ?? ''), $spotMap, ($_POST['printed_read'] ?? '') === '1');
                    $clmSignLinks($sRes['links']);
                    $flash = ['ok', array_filter($sRes['links'], fn($l) => !$l['emailed']) ? 'contracts.sign_sent_email_failed' : 'contracts.sign_sent'];
                    break;
                case 'ds_check':
                    $conn = new ContractDocuSignService($db, $clmSvc);
                    $conn->check($clmCtx, $clmId, (int)($_POST['row_id'] ?? 0));
                    $flash = $conn->checkWait === '' ? ['ok', 'contracts.ds_checked_flash'] : ['ok', 'contracts.sign_check_wait', substr(ContractService::localTime($conn->checkWait), 11)];
                    break;
                case 'ds_void':
                    (new ContractDocuSignService($db, $clmSvc))->void($clmCtx, $clmId, (int)($_POST['row_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.ds_voided_flash'];
                    break;
                case 'as_check':
                    $conn = new ContractAdobeSignService($db, $clmSvc);
                    $conn->check($clmCtx, $clmId, (int)($_POST['row_id'] ?? 0));
                    $flash = $conn->checkWait === '' ? ['ok', 'contracts.as_checked_flash'] : ['ok', 'contracts.sign_check_wait', substr(ContractService::localTime($conn->checkWait), 11)];
                    break;
                case 'as_cancel':
                    (new ContractAdobeSignService($db, $clmSvc))->cancel($clmCtx, $clmId, (int)($_POST['row_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.as_cancelled_flash'];
                    break;
                case 'sign_resend':
                    $clmSignLinks([(new ContractSignatureService($db, $clmSvc))->resend($clmCtx, $clmId, (int)($_POST['signer_id'] ?? 0))]);
                    $flash = ['ok', 'contracts.sign_resent'];
                    break;
                case 'sign_void':
                    (new ContractSignatureService($db, $clmSvc))->void($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.sign_voided'];
                    break;
                case 'sign_recheck':
                    $ok = (new ContractSignatureService($db, $clmSvc))->recheckExternal($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0));
                    $flash = ['ok', $ok ? 'contracts.ext_recheck_ok' : 'contracts.ext_recheck_same'];
                    break;
                case 'sign_external':
                    $f = $_FILES['executed_file'] ?? null;
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                        throw new InvalidArgumentException(($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE
                            ? 'contracts.err_too_large' : 'contracts.err_file');
                    }
                    $extIn = ['service' => (string)($_POST['ext_service'] ?? ''), 'reference' => (string)($_POST['ext_reference'] ?? ''),
                              'signed_on' => (string)($_POST['ext_signed_on'] ?? ''), 'signers' => (string)($_POST['ext_signers'] ?? ''),
                              'note' => (string)($_POST['ext_note'] ?? ''), 'override' => (string)($_POST['ext_override'] ?? '')];
                    try {
                        (new ContractSignatureService($db, $clmSvc))->recordExternal($clmCtx, $clmId, $f['tmp_name'], (string)$f['name'], $extIn);
                        $flash = ['ok', 'contracts.ext_recorded'];
                    } catch (ContractExternalCheck $x) {
                        // Show what the check found; the form comes back filled in, asking why to accept it.
                        unset($extIn['override']);
                        $session->set('contracts_ext_check', ['contract' => $clmId, 'check' => $x->check, 'issues' => $x->issues, 'form' => $extIn,
                                                              'file' => mb_substr(basename((string)$f['name']), 0, 200)]);
                        $flash = ['err', 'contracts.err_ext_check'];
                    }
                    break;
                case 'sign_file_vendor':
                    (new ContractSignatureService($db, $clmSvc))->fileWithVendor($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0));
                    $flash = ['ok', 'contracts.sign_filed'];
                    break;
                case 'cert_mode':
                    (new ContractSignatureService($db, $clmSvc))->setCertificateMode($clmCtx, $clmId, (string)($_POST['certificate_mode'] ?? ''));
                    $flash = ['ok', 'contracts.cert_mode_saved'];
                    break;
                case 'sign_layout_save':
                    $n = (new ContractSignatureService($db, $clmSvc))->saveLayout($clmCtx, $clmId, (string)($_POST['layout'] ?? ''));
                    $flash = ['ok', $n ? 'contracts.sd_saved' : 'contracts.sd_cleared'];
                    break;
                case 'sign_finalize':
                    $done = (new ContractSignatureService($db, $clmSvc))->retryFinalize($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0));
                    $flash = $done ? ['ok', 'contracts.sign_completed'] : ['err', 'contracts.err_seal'];
                    break;
                case 'coi_req_save':
                    if (!$clmLegalSide || !$clmSvc->canEdit($clmCtx, $clm)) throw new RuntimeException('contracts.err_denied');
                    (new VendorCoiService($db))->saveRequirements($clmId, (array)($_POST['req'] ?? []), $clmCtx['uid']);
                    $flash = ['ok', 'contracts.coi_req_saved'];
                    break;
                case 'coi_request':
                    if (!$clmLegalSide || empty($clm['vendor_request_id'])) throw new RuntimeException('contracts.err_denied');
                    $coiSent = (new VendorCoiService($db))->request((int)$clm['vendor_request_id'], $clmCtx['uid']);
                    $flash = ['ok', $coiSent['emailed'] ? 'contracts.coi_requested' : 'contracts.coi_requested_noemail', $coiSent['email']];
                    $clmSvc->logEvent($clmId, $clmCtx, 'coi_requested', ['assessment' => $coiSent['assessment_id'], 'emailed' => $coiSent['emailed']]);
                    break;
                default:
                    $flash = ['err', 'contracts.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contracts.')) { error_log('legal-contract: ' . $msg); $msg = 'contracts.err_generic'; }
            $flash = ['err', $msg, ($e instanceof ContractSharePointException || $e instanceof DocuSignException || $e instanceof ContractApprovalRuleError || $e instanceof ContractNotFinalError || $e instanceof ContractCleanCopyError) ? $e->detail : ''];
        }
    }
    $session->set('contracts_flash', $flash);
    $clmOp = (string)($_POST['op'] ?? '');
    $clmDraft = (!empty($_POST['draft']) && in_array($clmOp, ['ai_insert', 'protections_add'], true)) || $clmOp === 'final_draft';
    $clmDraftV = $clmDraft ? (int)($clmSvc->versions($clmId)[0]['id'] ?? 0) : 0;
    $clmAnchor = $clmDraft ? ($flash[0] === 'ok' ? '&ai=' . $clmDraftV . '#aiAsk' : ($clmOp === 'ai_insert' ? '#aiReview' : ($clmOp === 'final_draft' ? '#finalReview' : '#vendorRisk')))
               : ($clmOp === 'final_review' ? '#finalReview'
               : ($clmOp === 'ai_review' ? '&ai=' . (int)($_POST['version_id'] ?? 0) . '#aiReview'
               : ($clmOp === 'ai_insert' && $flash[0] !== 'ok' ? '#aiReview'
               : ($clmOp === 'ai_ask' ? '&ai=' . (int)($_POST['version_id'] ?? 0) . '#aiAsk'
               : ($clmOp === 'resolve' && $flash[0] !== 'ok' ? '#theirChanges'
               : ($clmOp === 'comment_visibility' || ($clmOp === 'comment_add' && ($_POST['visibility'] ?? '') !== 'shared') ? '&cv=' . (int)($_POST['version_id'] ?? 0) . '#comments'
               : ((str_starts_with($clmOp, 'm365_') && !($clmOp === 'm365_return' && $flash[0] === 'ok')) || ($clmOp === 'review_return' && $flash[0] !== 'ok') ? '#m365'
               : ($clmOp === 'pqc_check' || ($clmOp === 'protections_add' && ($_POST['mode'] ?? '') === 'runbook') ? '#runbooks'
               : (in_array($clmOp, ['portal_create', 'portal_mode', 'portal_revoke', 'portal_reveal', 'protections_add'], true) ? ($clmOp === 'protections_add' ? '#vendorRisk' : '#portal')
               : ($clmOp === 'sign_layout_save' ? ($flash[0] === 'ok' ? '#signSend' : '#signDesign')
               : ($clmOp === 'sign_external' && $flash[0] !== 'ok' ? '#signExternal'
               : (str_starts_with($clmOp, 'sign_') || $clmOp === 'cert_mode' || ($clmOp === 'prepare_agreed' && $flash[0] === 'ok') ? '#signatures'
               : ($flash[0] === 'ok' && in_array($clmOp, ['upload', 'restore', 'ai_apply', 'ai_insert', 'comment_add', 'resolve', 'm365_return', 'review_return'], true) ? '#versions' : '')))))))))))));
    if (in_array($clmOp, ['renewal', 'renewal_decision'], true)) $clmAnchor = '#renewal';
    if (in_array($clmOp, ['notice_record', 'notice_void'], true)) $clmAnchor = '#notices';
    if (str_starts_with($clmOp, 'letter_')) $clmAnchor = ($clmOp === 'letter_complete' || $clmOp === 'letter_email') && $flash[0] === 'ok' ? '#notices' : '#letters';
    if ($flash[0] === 'err' && $flash[1] === 'contracts.err_final_required') $clmAnchor = $clmOp === 'prepare_agreed' ? '#clmAgreed' : '#statusCard';
    if ($flash[0] === 'err' && $flash[1] === 'contracts.err_exec_reason') $clmAnchor = '#statusCard';
    if (str_starts_with($clmOp, 'exec_')) $clmAnchor = '#execution';
    if ($clmOp === 'clauses_batch') $clmAnchor = $flash[0] !== 'ok' ? '#vendorRisk' : (!empty($_POST['draft']) ? '#aiDrafts' : '#versions');
    $clmAnchor = ['ai_draft_drop' => '#aiDrafts', 'duty_reassign' => '#approvals'][$clmOp] ?? $clmAnchor;
    if ($clmOp === 'ai_apply_drafts') $clmAnchor = $flash[0] === 'ok' ? '#versions' : '#aiDrafts';
    if ($clmOp === 'sign_as_is' && $flash[0] === 'err') $clmAnchor = '#finalReview';
    if (str_starts_with($clmOp, 'term_') || str_starts_with($clmOp, 'relation_')) $clmAnchor = '#terms';
    $clmAnchor = ['access' => '#access', 'coi' => '#insurance', 'hold' => '#hold', 'delete' => '#deletion', 'obligation' => '#obligations', 'sla' => '#serviceCredits'][strtok($clmOp, '_')] ?? $clmAnchor;
    // Deleted: the contract page is gone, the list says so.
    if (in_array($clmOp, ['delete_approve', 'delete_now'], true) && $flash[0] === 'ok') { header('Location: legal-contracts.php'); exit; }
    header('Location: legal-contract.php?id=' . $clmId . $clmAnchor);
    exit;
}
