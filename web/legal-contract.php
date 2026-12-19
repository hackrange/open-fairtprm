<?php
/**
 * Legal > Contracts > one contract
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Status and the legal-review lock, versions (kept byte-for-byte) with what
 * the review of each found (tracked changes, comments, hidden text, risky
 * content, and changes made without track changes), upload, version compare
 * with a Word redline, delegation of edit rights to procurement, and the
 * hash-chained activity log.
 *
 * Access and every rule: ContractService. POSTs are CSRF-checked and redirect
 * back (post/redirect/get) with a flash message.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$clmCtx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::canView($clmCtx)) {
    http_response_code(403);
    die(e(t('contracts.access_denied')));
}
$isAdmin = $clmCtx['admin'];
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = ($isCyberTPRM || $isAdmin);
$showSRSModule = ($isCyberTPRM || $isAdmin);
$clmSvc = new ContractService($db);
$clmId = (int)($_GET['id'] ?? $_POST['contract_id'] ?? 0);
$clm = $clmId ? $clmSvc->get($clmId) : null;
if (!$clm) {
    http_response_code(404);
    die(e(t('contracts.err_not_found')));
}
$clmLegalSide = ContractService::isLegalSide($clmCtx);
$clmRenewSvc = new ContractRenewalService($db, $clmSvc);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contracts.saved'];
    // Signing links are shown once, to copy; only their hashes are stored.
    $clmSignLinks = function (array $links) use ($session) {
        $enc = new Encryption();
        $session->set('contracts_sign_new', array_map(fn($l) => ['name' => $l['name'], 'email' => $l['email'],
            'url' => $enc->encrypt($l['url']), 'emailed' => (bool)$l['emailed']], $links));
    };
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'details':
                    $clmSvc->updateDetails($clmCtx, $clmId, $_POST);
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
                case 'exec_review':
                    (new ContractExecutionService($db))->review($clmCtx, $clmSvc, $clmId, (int)($_POST['evidence_id'] ?? 0), (string)($_POST['review_note'] ?? ''));
                    $flash = ['ok', 'contracts.exec_reviewed'];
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
                    (new ContractReviewService($db))->run($clmCtx, $clmId, $clmAiVersion);
                    $flash = ['ok', 'contracts.ai_done'];
                    break;
                case 'final_review':
                    @set_time_limit(1500); // a clause review (unless one can be reused) plus the consistency check
                    (new ContractReviewService($db))->finalReview($clmCtx, $clmId);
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
                    $clmSvc->setCommentVisibility($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), (string)($_POST['comment_id'] ?? ''), (string)($_POST['visibility'] ?? ''));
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
                case 'protections_add':
                    if (!empty($_POST['draft'])) {
                        @set_time_limit(600);
                        $prChoice = (string)($_POST['wording'] ?? 'standard') === 'ai' ? 'ai' : 'standard';
                        (new ContractReviewService($db))->draftEdits($clmCtx, $clmId, 'risk', 0, (string)($_POST['clause'] ?? ''), (string)($_POST['text_' . $prChoice] ?? ''));
                        $flash = ['ok', 'contracts.draft_done'];
                        break;
                    }
                    // Playbook protections into the newest Word version as tracked changes.
                    $prSt = ContractVendorRisk::forContract($db, $clmSvc, new ContractReviewService($db), $clm);
                    $prItems = [];
                    $prMode = (string)($_POST['mode'] ?? '');
                    // A runbook adds only its own clauses.
                    $prPrefix = $prMode === 'runbook' ? (ContractRunbooks::DEFS[(string)($_POST['runbook'] ?? '')]['prefix'] ?? null) : '';
                    if ($prPrefix === null) throw new InvalidArgumentException('contracts.err_generic');
                    if ($prMode === 'all' || $prMode === 'runbook') {
                        foreach ($prSt['prot'] as $pr) {
                            if (!ContractVendorRisk::addable($pr)) continue;
                            if ($prPrefix !== '' && !str_starts_with((string)$pr['key'], $prPrefix)) continue;
                            $w = ContractVendorRisk::defaultWording($pr, $prSt['terms']);
                            // Found in the document: rewritten in place (added if it can no longer be found).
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
                        (new ContractReviewService($db))->draftEdits($clmCtx, $clmId, 'review', (int)($_POST['review_id'] ?? 0), (string)($_POST['clause'] ?? ''), (string)($_POST['text'] ?? ''));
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
                case 'ai_ask':
                    @set_time_limit(600); // one answer, retried once shorter if it was cut off
                    (new ContractReviewService($db))->ask($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0), (string)($_POST['question'] ?? ''));
                    $flash = ['ok', 'contracts.ask_done'];
                    break;
                case 'portal_create':
                    $pRes = (new ContractPortalService($db, $clmSvc))->create($clmCtx, $clmId, (int)($_POST['version_id'] ?? 0),
                        (string)($_POST['recipient_email'] ?? ''), (string)($_POST['recipient_name'] ?? ''), (int)($_POST['days'] ?? 0),
                        ($_POST['allow_upload'] ?? '') === '1', (string)($_POST['message'] ?? ''), ($_POST['send_email'] ?? '') === '1');
                    // The link is shown once, to copy; only its hash is stored.
                    $session->set('contracts_portal_new', ['id' => $pRes['id'], 'url' => (new Encryption())->encrypt($pRes['url']), 'emailed' => $pRes['emailed']]);
                    $flash = ['ok', ($_POST['send_email'] ?? '') !== '1' ? 'contracts.portal_created' : ($pRes['emailed'] ? 'contracts.portal_emailed' : 'contracts.portal_email_failed')];
                    break;
                case 'portal_reveal':
                    $pUrl = (new ContractPortalService($db, $clmSvc))->reveal($clmCtx, $clmId, (int)($_POST['link_id'] ?? 0));
                    $session->set('contracts_portal_new', ['id' => (int)($_POST['link_id'] ?? 0), 'url' => (new Encryption())->encrypt($pUrl), 'emailed' => false, 'revealed' => true]);
                    $flash = ['ok', 'contracts.portal_revealed'];
                    break;
                case 'portal_revoke':
                    (new ContractPortalService($db, $clmSvc))->revoke($clmCtx, $clmId, (int)($_POST['link_id'] ?? 0));
                    $flash = ['ok', 'contracts.portal_revoked'];
                    break;
                case 'sign_create':
                    $rows = [];
                    foreach ((array)($_POST['signers'] ?? []) as $r) {
                        if (is_array($r)) $rows[] = array_map(fn($x) => is_string($x) ? $x : '', $r);
                    }
                    $sRes = (new ContractSignatureService($db, $clmSvc))->create($clmCtx, $clmId, $rows, ($_POST['sequential'] ?? '') === '1',
                        (int)($_POST['days'] ?? 0), (string)($_POST['message'] ?? ''),
                        array_filter(array_map(fn($x) => is_string($x) ? $x : 'auto', (array)($_POST['spot_map'] ?? [])),
                                     fn($x, $k) => is_string($k) && preg_match('/^[A-Za-z0-9]{1,40}$/', $k) && preg_match('/^(auto|none|\d{1,2})$/', $x), ARRAY_FILTER_USE_BOTH));
                    $clmSignLinks($sRes['links']);
                    $flash = ['ok', array_filter($sRes['links'], fn($l) => !$l['emailed']) ? 'contracts.sign_sent_email_failed' : 'contracts.sign_sent'];
                    break;
                case 'sign_resend':
                    $clmSignLinks([(new ContractSignatureService($db, $clmSvc))->resend($clmCtx, $clmId, (int)($_POST['signer_id'] ?? 0))]);
                    $flash = ['ok', 'contracts.sign_resent'];
                    break;
                case 'sign_void':
                    (new ContractSignatureService($db, $clmSvc))->void($clmCtx, $clmId, (int)($_POST['request_id'] ?? 0), (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.sign_voided'];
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
                default:
                    $flash = ['err', 'contracts.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contracts.')) { error_log('legal-contract: ' . $msg); $msg = 'contracts.err_generic'; }
            $flash = ['err', $msg, $e instanceof ContractSharePointException ? $e->detail : ''];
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
               : (in_array($clmOp, ['portal_create', 'portal_revoke', 'portal_reveal', 'protections_add'], true) ? ($clmOp === 'protections_add' ? '#vendorRisk' : '#portal')
               : ($clmOp === 'sign_layout_save' ? '#signDesign'
               : ($clmOp === 'sign_external' && $flash[0] !== 'ok' ? '#signExternal'
               : (str_starts_with($clmOp, 'sign_') || $clmOp === 'cert_mode' || ($clmOp === 'prepare_agreed' && $flash[0] === 'ok') ? '#signatures'
               : ($flash[0] === 'ok' && in_array($clmOp, ['upload', 'restore', 'ai_apply', 'ai_insert', 'comment_add', 'resolve', 'm365_return', 'review_return'], true) ? '#versions' : '')))))))))))));
    if (in_array($clmOp, ['renewal', 'renewal_decision'], true)) $clmAnchor = '#renewal';
    if ($flash[0] === 'err' && $flash[1] === 'contracts.err_final_required') $clmAnchor = $clmOp === 'prepare_agreed' ? '#clmAgreed' : '#statusCard';
    if ($flash[0] === 'err' && $flash[1] === 'contracts.err_exec_reason') $clmAnchor = '#statusCard';
    if ($clmOp === 'exec_review') $clmAnchor = '#execution';
    header('Location: legal-contract.php?id=' . $clmId . $clmAnchor);
    exit;
}

$clmFlash = $session->get('contracts_flash');
if ($clmFlash) $session->set('contracts_flash', null);

$clmCanEdit = $clmSvc->canEdit($clmCtx, $clm);
$clmCanUpload = $clmSvc->canUpload($clmCtx, $clm);
$clmTransitions = $clmSvc->allowedTransitions($clmCtx, $clm);
$clmIsDelegate = !$clmLegalSide && $clmSvc->isDelegate($clmId, (int)$clmCtx['uid']);
$clmVersions = $clmSvc->versions($clmId);
$clmById = [];
foreach ($clmVersions as $v) $clmById[(int)$v['id']] = $v;
$clmLatestOurs = 0;
foreach ($clmVersions as $v) if ($v['source'] === 'internal') { $clmLatestOurs = (int)$v['id']; break; }
$clmChain = $clmSvc->verifyChain($clmId);
$clmEvents = $clmSvc->events($clmId, 300);
$clmDelegates = $clmLegalSide ? $clmSvc->delegations($clmId) : [];
$clmProcurement = $clmLegalSide ? $clmSvc->groupMembers('procurement') : [];
$clmOwners = $clmLegalSide ? $clmSvc->ownerCandidates() : [];
$clmPartyNames = $clmCanEdit ? $clmSvc->counterpartySuggestions() : [];
$clmVendors = $clmCanEdit ? $db->fetchAll("SELECT id, vendor_name FROM vendor_onboarding_requests WHERE status NOT IN ('rejected') AND vendor_name <> '' ORDER BY vendor_name LIMIT 3000") : [];
$clmOffice = ContractOffice::available();
// Renewal: key dates, the decision, and related agreements.
$clmRenewCan = ContractRenewalService::canManage($clmCtx);
$clmRnLegal = ContractService::isLegalSide($clmCtx);
// Once legal holds the contract, procurement keeps only its owner field and the ERP
// reference; it never ends a contract, and leaves a decision the legal side recorded alone.
$clmRnSignedLock = !$clmRnLegal && !$clmSvc->canEdit($clmCtx, $clm);
$clmRnDecLocked = !$clmRnLegal && $clm['renewal_decision'] && !empty($clm['renewal_decided_by_legal']);
$clmRnDecisions = $clmRnLegal ? ContractRenewalService::DECISIONS : array_values(array_diff(ContractRenewalService::DECISIONS, ['terminate']));
$clmStanding = ContractRenewalService::standing($clm);
$clmRelated = $clmRenewSvc->related($clmId);
$clmProcOwners = $clmRenewCan ? $clmRenewSvc->procurementOwnerCandidates() : [];
$clmParents = $clmRenewCan ? $clmRenewSvc->parentCandidates($clmId, $clm['vendor_request_id'] ? (int)$clm['vendor_request_id'] : null) : [];
// The current parent is always offered, so saving the form never drops it silently.
if ($clmRenewCan && $clm['parent_contract_id'] && !in_array((int)$clm['parent_contract_id'], array_map('intval', array_column($clmParents, 'id')), true)) {
    $clmCurParent = $db->fetchOne("SELECT c.id, c.title, c.contract_type, v.vendor_name FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id WHERE c.id = :id",
                                  [':id' => (int)$clm['parent_contract_id']]);
    if ($clmCurParent) array_unshift($clmParents, $clmCurParent);
}
$clmToday = ContractRenewalService::today();
$clmWhen = function (?string $date) use ($clmToday): string {
    $d = ContractRenewalService::daysUntil($date, $clmToday);
    if ($d === null) return '';
    if ($d === 0) return t('contracts.rn_today');
    if ($d === 1) return t('contracts.rn_tomorrow');
    return $d > 0 ? t('contracts.rn_in_days', $d) : t('contracts.rn_ago', -$d);
};
$clmLevel = function (?string $date) use ($clmToday): string {
    $d = ContractRenewalService::daysUntil($date, $clmToday);
    return $d === null ? 'none' : ($d < 0 ? 'overdue' : ($d <= 30 ? 'urgent' : ($d <= 90 ? 'soon' : 'later')));
};
// Comments on one version: Word comments (internal / shared) and internal notes.
$clmCv = (int)($_GET['cv'] ?? 0);
if (!isset($clmById[$clmCv])) $clmCv = $clmVersions ? (int)$clmVersions[0]['id'] : 0;
$clmComments = []; $clmCommentsErr = false;
try { $clmComments = $clmCv ? $clmSvc->comments($clmId, $clmCv) : []; } catch (Throwable $e) { $clmCommentsErr = true; }
$clmNotes = $clmCv ? $clmSvc->notes($clmId, $clmCv) : [];
$clmCanComment = $clmSvc->canComment($clmCtx, $clm);

// Vendor portal: secure links for the other party, and what they sent back.
$clmPortalSvc = new ContractPortalService($db, $clmSvc);
$clmPortalCan = $clmPortalSvc->canShare($clmCtx, $clm);
$clmPortalCanRevoke = $clmLegalSide || $clmIsDelegate;
$clmPortalLinks = $clmPortalSvc->links($clmId);
$clmPortalMsgs = $clmPortalSvc->messages($clmId);
// The other party's agreement that still waits for legal (shown as a banner, on its version row, and in the list).
$clmAgreed = $clmSvc->pendingAgreement($clm);
$clmAgreedV = $clmAgreed ? $clmSvc->version($clmId, (int)$clmAgreed['version_id']) : null;
$clmAgreedIssues = $clmAgreedV ? $clmSvc->finalityIssues($clmAgreedV) : [];
$clmPortalNew = $session->get('contracts_portal_new');
if ($clmPortalNew) {
    $session->set('contracts_portal_new', null);
    $u = (new Encryption())->decrypt((string)$clmPortalNew['url']);
    $clmPortalNew['url'] = is_string($u) ? $u : '';
}

// E-signature: requests for the locked version, and links shown once.
$clmSigSvc = new ContractSignatureService($db, $clmSvc);
$clmSigCan = ContractSignatureService::canManage($clmCtx);
$clmSigRequests = $clmSigSvc->requests($clmId);
$clmSigBlock = $clmSigCan ? $clmSigSvc->blocker($clm) : 'contracts.err_denied';
$clmSigReasons = [];
foreach ($clmSigRequests as $sr) if ($sr['state'] === 'declined') $clmSigReasons += $clmSigSvc->declineReasons((int)$sr['id']);
$clmSigNew = $session->get('contracts_sign_new');
if ($clmSigNew) {
    $session->set('contracts_sign_new', null);
    $enc = new Encryption();
    foreach ($clmSigNew as &$sn) { $u = $enc->decrypt((string)$sn['url']); $sn['url'] = is_string($u) ? $u : ''; }
    unset($sn);
}
$clmSigShow = $clmSigRequests || in_array($clm['status'], ['ready_for_signature', 'executed'], true);
// Signed elsewhere (DocuSign...): legal can record it on any contract that is not closed and has a version.
$clmExtCan = $clmSigCan && !in_array($clm['status'], ContractService::CLOSED, true) && $clmVersions;
$clmSigShow = $clmSigShow || $clmExtCan;
$clmExtCheck = $session->get('contracts_ext_check');
if ($clmExtCheck) $session->set('contracts_ext_check', null);
if (!$clmExtCheck || (int)($clmExtCheck['contract'] ?? 0) !== $clmId) $clmExtCheck = null;
$clmExtForm = $clmExtCheck['form'] ?? [];
/** One checked signature, as a line for people. */
function clmSigLine(array $g): string
{
    $who = trim($g['subject'] . ($g['organization'] !== '' && $g['organization'] !== $g['subject'] ? ', ' . $g['organization'] : ''), ', ');
    if ($g['timestamp']) $who = t('contracts.ext_sig_timestamp', $who !== '' ? $who : '-');
    $bits = [$who !== '' ? $who : t('contracts.ext_sig_unknown')];
    if ($g['issuer'] !== '') $bits[] = t('contracts.ext_sig_issuer', $g['issuer']);
    if ($g['signed_at'] !== '') $bits[] = t('contracts.ext_sig_at', $g['signed_at']);
    $bits[] = t($g['integrity'] === 'ok' ? 'contracts.ext_sig_intact' : ($g['integrity'] === 'unsupported' ? 'contracts.ext_sig_unsupported' : 'contracts.ext_sig_broken'));
    $bits[] = t($g['trusted'] ? 'contracts.ext_sig_trusted' : 'contracts.ext_sig_untrusted');
    if ($g['cert_expired']) $bits[] = t('contracts.ext_sig_expired', $g['valid_to']);
    return implode(' · ', $bits);
}

// AI review (CLM option clm_ai_review_enabled): latest review of the chosen version.
$clmAiSvc = new ContractReviewService($db);
$clmAiOption = ContractReviewService::optionOn();
$clmAiOn = $clmAiOption && $clmAiSvc->enabled();
$clmAiCanRun = $clmAiOn && ContractReviewService::canRun($clmCtx) && $clmVersions;
$clmAiLatest = $clmAiOption ? $clmAiSvc->latestByVersion($clmId) : [];
$clmAiVid = (int)($_GET['ai'] ?? 0);
if (!isset($clmById[$clmAiVid])) $clmAiVid = $clmVersions ? (int)$clmVersions[0]['id'] : 0;
$clmReview = ($clmAiOption && $clmAiVid && isset($clmAiLatest[$clmAiVid])) ? $clmAiSvc->get($clmId, (int)$clmAiLatest[$clmAiVid]['id']) : null;
$clmPlaybook = $clmAiOption ? array_column($clmAiSvc->playbook(false), null, 'clause_key') : [];
$clmAsk = ($clmAiOption && $clmAiVid && $clmLegalSide) ? $clmAiSvc->questions($clmId, $clmAiVid) : [];
$clmFinal = [];
foreach ($clmVersions as $v) $clmFinal[(int)$v['id']] = $clmSvc->finalityIssues($v);
// Final review: the newest version's (else the most recent of any version), which versions pass,
// and whether the signature gate is on (only while the AI review can run).
$clmFrLatest = $clmAiOption ? $clmAiSvc->finalLatestByVersion($clmId) : [];
$clmFrPass = [];
foreach ($clmFrLatest as $frVid => $frRow) $clmFrPass[$frVid] = $frRow['status'] === 'completed' && $frRow['verdict'] === 'ready';
$clmFrNewest = $clmVersions ? (int)$clmVersions[0]['id'] : 0;
$clmFrRow = $clmFrLatest[$clmFrNewest] ?? ($clmFrLatest ? reset($clmFrLatest) : null);
$clmFr = $clmFrRow ? $clmAiSvc->finalGet($clmId, (int)$clmFrRow['id']) : null;
$clmFrReq = $clmAiOn && ContractReviewService::finalRequiredSetting();

// Execution evidence: how this contract became Executed, and a pending exception to review.
$clmExec = (new ContractExecutionService($db))->current($clmId);

// Word for the web: a version out for internal editing in SharePoint.
$clmM365Ready = ContractSharePoint::ready();
$clmM365 = $clmM365Ready || $clmLegalSide ? new ContractSharePoint($db) : null;
$clmM365Links = $clmM365 ? $clmM365->links($clmId) : [];
$clmM365Open = null;
foreach ($clmM365Links as $l) if (in_array($l['status'], ['open', 'missing'], true)) { $clmM365Open = $l; break; }
if ($clmM365Open && $clmM365Open['status'] === 'open' && $clmM365Ready && $clmLegalSide) $clmM365Open = $clmM365->refresh($clmId, (int)$clmM365Open['id']);
$clmM365Docx = array_values(array_filter($clmVersions, fn($v) => $v['mime_type'] !== ContractService::PDF));
// Internal review in SharePoint by hand (no connection needed): download a
// copy with Track Changes on, then upload the reviewed file against it.
$clmReviewByHand = function (bool $secondary) use ($clmM365Docx, $clmId, &$csrfToken): string {
    $opts = '';
    foreach ($clmM365Docx as $v) $opts .= '<option value="' . (int)$v['id'] . '">v' . (int)$v['version_no'] . ' - ' . e($v['original_filename']) . '</option>';
    $h = $secondary ? '<details class="clm-rc" id="reviewByHand" style="margin-top:10px;"><summary class="clm-small">' . e(t('contracts.rc_by_hand')) . '</summary>'
                    : '<div class="clm-rc" id="reviewByHand">';
    $h .= '<p class="clm-small" style="margin:6px 0;">' . e(t('contracts.rc_help')) . '</p>'
        . '<form method="get" action="api/contract-file.php" id="rcDownload" class="clm-row" style="align-items:flex-end;">'
        . '<input type="hidden" name="contract_id" value="' . (int)$clmId . '"><input type="hidden" name="review_copy" value="1">'
        . '<div><label for="rcVer">' . e(t('contracts.rc_step1')) . '</label><select id="rcVer" name="version_id">' . $opts . '</select></div>'
        . '<button type="submit" class="clm-btn">' . e(t('contracts.rc_download_btn')) . '</button></form>'
        . '<form method="post" enctype="multipart/form-data" action="legal-contract.php?id=' . (int)$clmId . '" id="rcReturn" class="clm-row" data-disable-on-submit style="align-items:flex-end; margin-top:10px;">'
        . '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="op" value="review_return">'
        . '<div><label for="rcFile">' . e(t('contracts.rc_step2')) . '</label><input id="rcFile" type="file" name="review_file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div>'
        . '<div><label for="rcBase">' . e(t('contracts.rc_from')) . '</label><select id="rcBase" name="based_on_version_id">' . $opts . '</select></div>'
        . '<button type="submit" class="clm-btn clm-btn-outline">' . e(t('contracts.rc_upload_btn')) . '</button></form>';
    return $h . ($secondary ? '</details>' : '</div>');
};

// Vendor risk (internal only): the vendor's risk factors and the playbook
// protections they make required, checked against the most recent AI review;
// legal can add missing ones to the newest Word version as tracked changes.
$clmRiskSt = ContractVendorRisk::forContract($db, $clmSvc, $clmAiSvc, $clm);
$clmRisk = $clmRiskSt['profile'];
$clmRiskReview = $clmRiskSt['review'];
$clmRiskProt = $clmRiskSt['prot'];
$clmRiskGaps = $clmRiskSt['gaps'];
$clmRiskNewest = $clmRiskSt['newest'];
$clmRiskCanAdd = $clmLegalSide && $clmCanUpload && $clmRiskNewest && $clmRiskNewest['mime_type'] !== ContractService::PDF;
$clmRiskAddable = array_values(array_filter($clmRiskProt, fn($p) => ContractVendorRisk::addable($p) && ($w = ContractVendorRisk::defaultWording($p, $clmRiskSt['terms'])) !== '' && !ContractReviewService::looksLikeInstruction($w)));
$clmRunbooks = ContractRunbooks::forContract($db, $clmSvc, $clmRiskSt, $clm);
$clmRbDomain = $clmRunbooks ? ContractRunbooks::vendorDomain($db, $clm) : '';
$clmRiskAfterOpts = function (string $id) use ($clmRiskSt) {
    $h = '<label for="' . e($id) . '">' . e(t('contracts.vr_after')) . '</label><select id="' . e($id) . '" name="after"><option value="">' . e(t('contracts.vr_after_auto')) . '</option>';
    foreach ($clmRiskSt['paras'] as $i => $ptxt) $h .= '<option value="' . (int)$i . '">' . e(t('contracts.vr_after_para', $i + 1, mb_strimwidth(trim($ptxt), 0, 80, '...'))) . '</option>';
    return $h . '</select>';
};
$clmSigVersion = $clm['signature_version_id'] ? ($clmById[(int)$clm['signature_version_id']] ?? null) : null;

// Full review of each version (decrypted once, only for this page).
$clmAnalysis = [];
foreach ($clmVersions as $v) {
    $row = $clmSvc->version($clmId, (int)$v['id']);
    $clmAnalysis[(int)$v['id']] = $row ? $clmSvc->versionAnalysis($row) : [];
}
// The latest version's tracked changes and silent changes, to approve or push back on.
$clmLatest = $clmVersions[0] ?? null;
$clmRev = ['groups' => [], 'other' => 0]; $clmRevSilent = [];
$clmCanResolve = $clmLatest && $clmLatest['mime_type'] !== ContractService::PDF && $clmSvc->canResolve($clmCtx, $clm);
if ($clmCanResolve) {
    try { $clmRev = $clmSvc->revisions($clmId, (int)$clmLatest['id']); } catch (Throwable $e) { $clmCanResolve = false; }
    $clmRevSilent = $clmAnalysis[(int)$clmLatest['id']]['silent']['changes'] ?? [];
}

// Compare (GET from/to).
$clmCmp = null;
$cmpFrom = (int)($_GET['from'] ?? 0);
$cmpTo = (int)($_GET['to'] ?? 0);
if ($cmpFrom && $cmpTo && $cmpFrom !== $cmpTo && isset($clmById[$cmpFrom], $clmById[$cmpTo])) {
    try { $clmCmp = $clmSvc->compare($clmId, $cmpFrom, $cmpTo); } catch (Throwable $e) { $clmCmp = null; }
}
if (!$cmpTo && count($clmVersions) >= 2) { $cmpTo = (int)$clmVersions[0]['id']; $cmpFrom = (int)$clmVersions[1]['id']; }

$userNames = [];
$userIds = array_unique(array_filter(array_merge(
    array_map(fn($e) => (int)(json_decode((string)$e['detail'], true)['user_id'] ?? 0), $clmEvents))));
if ($userIds) {
    foreach ($db->fetchAll("SELECT id, full_name, username FROM users WHERE id IN (" . implode(',', array_map('intval', $userIds)) . ")") as $u) {
        $userNames[(int)$u['id']] = $u['full_name'] ?: $u['username'];
    }
}

function clmSegs(array $segs): string
{
    $h = '';
    foreach ($segs as [$op, $text]) {
        if ($op === '+') $h .= '<ins>' . e($text) . '</ins>';
        elseif ($op === '-') $h .= '<del>' . e($text) . '</del>';
        else $h .= e($text);
    }
    return $h;
}

function clmRiskText(string $code): string
{
    if (str_starts_with($code, 'field_')) return t('contracts.risk_field', strtoupper(substr($code, 6)));
    if (str_starts_with($code, 'external_')) return t('contracts.risk_external', substr($code, 9));
    if (in_array($code, ['embedded_objects', 'alt_chunk', 'protected'], true)) return t('contracts.risk_' . $code);
    return $code;
}

function clmEventText(array $ev, array $userNames): string
{
    $d = json_decode((string)$ev['detail'], true) ?: [];
    switch ($ev['event']) {
        case 'created': return t('contracts.ev_created', (string)($d['title'] ?? ''));
        case 'status_changed':
            $s = t('contracts.ev_status', t('contracts.status_' . ($d['from'] ?? '')), t('contracts.status_' . ($d['to'] ?? '')));
            if (isset($d['signature_version'])) $s .= ' ' . t('contracts.ev_signature_version', (int)$d['signature_version']);
            if (!empty($d['unlocked_version_id'])) $s .= ' ' . t('contracts.ev_unlocked');
            if (($d['final_review'] ?? '') === 'passed') $s .= ' ' . t('contracts.ev_final_passed');
            if (!empty($d['note'])) $s .= ': ' . $d['note'];
            if (($d['final_review'] ?? '') === 'overridden') $s .= ' ' . t('contracts.ev_final_overridden', (string)($d['final_override'] ?? ''));
            if (($d['execution'] ?? '') === 'exception') $s .= ' ' . t('contracts.ev_exec_exception', (string)($d['execution_reason'] ?? ''));
            return $s;
        case 'execution_reviewed':
            return t('contracts.ev_exec_reviewed') . (!empty($d['note']) ? ': ' . $d['note'] : '');
        case 'm365_sent': return t('contracts.ev_m365_sent', (int)($d['version'] ?? 0));
        case 'm365_returned': return t('contracts.ev_m365_returned', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'm365_closed': return t('contracts.ev_m365_closed', (int)($d['version'] ?? 0));
        case 'clause_replaced': return t(!empty($d['edited']) ? 'contracts.ev_clause_replaced_edited' : 'contracts.ev_clause_replaced', (int)($d['version'] ?? 0), (string)($GLOBALS['clmPlaybook'][(string)($d['key'] ?? '')]['title'] ?? ($d['key'] ?? '')), (int)($d['from'] ?? 0));
        case 'pqc_checked': return t('contracts.ev_pqc_checked', PqcProbe::cleanHost((string)($d['host'] ?? '')), t('contracts.rb_res_' . (in_array($d['result'] ?? '', ['pqc', 'classical', 'refused', 'unreachable'], true) ? $d['result'] : 'unreachable')));
        case 'protections_added': return t('contracts.ev_protections_added', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0), count((array)($d['keys'] ?? [])));
        case 'version_uploaded':
            return t('contracts.ev_version', (int)($d['version'] ?? 0), t('contracts.source_' . ($d['source'] ?? 'internal')), (string)($d['file'] ?? ''), substr((string)($d['sha256'] ?? ''), 0, 12));
        case 'downloaded': return t('contracts.ev_downloaded', (int)($d['version'] ?? 0));
        case 'redline_downloaded': return t('contracts.ev_redline', (int)($d['from'] ?? 0), (int)($d['to'] ?? 0));
        case 'pdf_downloaded': return t('contracts.ev_pdf', (int)($d['version'] ?? 0));
        case 'comment_visibility': return t($d['visibility'] === 'shared' ? 'contracts.ev_comment_shared' : 'contracts.ev_comment_internal', (int)($d['version'] ?? 0));
        case 'comment_added': return t('contracts.ev_comment_added', (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'note_added': return t('contracts.ev_note_added', (int)($d['version'] ?? 0));
        case 'external_copy': return t('contracts.ev_external_copy', (int)($d['version'] ?? 0), (int)($d['removed'] ?? 0), (int)($d['kept'] ?? 0));
        case 'changes_resolved': return !empty($d['proposed'])
            ? t('contracts.ev_resolved_proposed', (int)($d['from'] ?? 0), (int)($d['accepted'] ?? 0), (int)($d['rejected'] ?? 0), (int)$d['proposed'], (int)($d['reverted'] ?? 0), (int)($d['version'] ?? 0))
            : t('contracts.ev_resolved', (int)($d['from'] ?? 0), (int)($d['accepted'] ?? 0), (int)($d['rejected'] ?? 0), (int)($d['reverted'] ?? 0), (int)($d['version'] ?? 0));
        case 'portal_link_created': return t('contracts.ev_portal_created', (int)($d['version'] ?? 0), (string)($d['email'] ?? ''), ContractService::localTime($d['expires'] ?? null));
        case 'portal_link_emailed': return t('contracts.ev_portal_emailed', (string)($d['email'] ?? ''));
        case 'portal_link_email_failed': return t('contracts.ev_portal_email_failed', (string)($d['email'] ?? ''));
        case 'portal_link_revealed': return t('contracts.ev_portal_revealed', (string)($d['email'] ?? ''));
        case 'portal_link_revoked': return t('contracts.ev_portal_revoked', (string)($d['email'] ?? ''));
        case 'portal_code_sent': return t('contracts.ev_portal_code_sent');
        case 'portal_code_failed': return t('contracts.ev_portal_code_failed');
        case 'portal_verified': return t('contracts.ev_portal_verified');
        case 'portal_code_wrong': return t('contracts.ev_portal_code_wrong', (int)($d['failed'] ?? 0));
        case 'portal_locked': return t('contracts.ev_portal_locked');
        case 'portal_download': return t('contracts.ev_portal_download', (int)($d['version'] ?? 0), (int)($d['removed'] ?? 0));
        case 'portal_message': return t('contracts.ev_portal_message', (int)($d['version'] ?? 0));
        case 'executed_filed': return t('contracts.ev_executed_filed');
        case 'sign_recorded_external': return t('contracts.ev_sign_recorded_external', (string)(ContractSignatureService::EXTERNAL_SERVICES[$d['service'] ?? ''] ?? '-'),
                                                  t('contracts.ext_verdict_' . (string)($d['verdict'] ?? 'none')), substr((string)($d['executed_sha256'] ?? ''), 0, 12));
        case 'executed_file_failed': return t('contracts.ev_executed_file_failed');
        case 'portal_agreed': return t('contracts.ev_portal_agreed', (int)($d['version'] ?? 0));
        case 'agreed_prepared': return t('contracts.ev_agreed_prepared', (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'portal_legal_notified': return t('contracts.ev_portal_notified', (int)($d['sent'] ?? 0));
        case 'version_restored': return t('contracts.ev_restored', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'review_copy_downloaded': return t('contracts.ev_rc_downloaded', (int)($d['version'] ?? 0));
        case 'review_copy_returned': return t('contracts.ev_rc_returned', (int)($d['version'] ?? 0), (int)($d['from'] ?? 0));
        case 'ai_edits_drafted': return t('contracts.ev_edits_drafted', (int)($d['applicable'] ?? 0), (string)($GLOBALS['clmPlaybook'][(string)($d['key'] ?? '')]['title'] ?? ($d['title'] ?? ($d['key'] ?? ''))), (int)($d['version'] ?? 0));
        case 'final_review': return ($d['status'] ?? '') === 'failed' ? t('contracts.ev_final_failed', (int)($d['version'] ?? 0))
            : t(($d['verdict'] ?? '') === 'ready' ? 'contracts.ev_final_ready' : 'contracts.ev_final_not_ready', (int)($d['version'] ?? 0), (int)($d['items'] ?? 0), (int)($d['blocking'] ?? 0));
        case 'ai_suggestions_applied': return t('contracts.ev_applied', (int)($d['count'] ?? 0), (int)($d['from'] ?? 0), (int)($d['version'] ?? 0));
        case 'ai_question': return t(($d['status'] ?? '') === 'failed' ? 'contracts.ev_ai_question_failed' : 'contracts.ev_ai_question', (int)($d['version'] ?? 0));
        case 'ai_review': return ($d['status'] ?? '') === 'failed' ? t('contracts.ev_ai_failed', (int)($d['version'] ?? 0))
                                                                     : t('contracts.ev_ai', (int)($d['version'] ?? 0), (int)($d['high'] ?? 0));
        case 'delegated': return t('contracts.ev_delegated', $userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0)));
        case 'delegation_revoked': return t('contracts.ev_revoked', $userNames[(int)($d['user_id'] ?? 0)] ?? ('#' . (int)($d['user_id'] ?? 0)));
        case 'details_updated': return t('contracts.ev_details', implode(', ', array_keys((array)($d['new'] ?? []))));
        case 'renewal_updated': return t('contracts.ev_renewal_updated', implode(', ', array_keys((array)($d['new'] ?? []))));
        case 'renewal_decided': return t('contracts.ev_renewal_decided', !empty($d['to']) ? t('contracts.rn_dec_' . $d['to']) : t('contracts.rn_dec_none'))
                                      . (!empty($d['note']) ? ': ' . $d['note'] : '');
        case 'auto_renewed': return t('contracts.ev_auto_renewed', (string)($d['from'] ?? ''), (string)($d['to'] ?? ''));
        case 'sign_request_created': return t('contracts.ev_sign_created', (int)($d['version'] ?? 0), count((array)($d['signers'] ?? [])));
        case 'sign_invited': return t('contracts.ev_sign_invited', (string)($d['email'] ?? ''));
        case 'sign_invite_failed': return t('contracts.ev_sign_invite_failed', (string)($d['email'] ?? ''));
        case 'sign_code_sent': return t('contracts.ev_sign_code_sent');
        case 'sign_code_failed': return t('contracts.ev_sign_code_failed');
        case 'sign_verified': return t('contracts.ev_sign_verified');
        case 'sign_code_wrong': return t('contracts.ev_sign_code_wrong', (int)($d['failed'] ?? 0));
        case 'sign_locked': return t('contracts.ev_sign_locked');
        case 'sign_consent': return t('contracts.ev_sign_consent');
        case 'sign_viewed': return t('contracts.ev_sign_viewed');
        case 'signed': return t('contracts.ev_signed', (string)($d['typed_name'] ?? ''));
        case 'sign_declined': return t('contracts.ev_sign_declined');
        case 'sign_voided': return t('contracts.ev_sign_voided', (string)($d['reason'] ?? ''));
        case 'sign_completed': return t('contracts.ev_sign_completed', substr((string)($d['executed_sha256'] ?? ''), 0, 12));
        case 'sign_seal_failed': return t('contracts.ev_sign_seal_failed');
        case 'sign_layout_saved': return t('contracts.ev_sign_layout_saved', (int)($d['version'] ?? 0), (int)($d['fields'] ?? 0));
        case 'sign_legal_notified': return t('contracts.ev_portal_notified', (int)($d['sent'] ?? 0));
        case 'sign_completed_notified': return t('contracts.ev_sign_completed_notified');
        case 'sign_executed_download': return t('contracts.ev_sign_executed_download');
        case 'sign_pdf_downloaded': return t(($d['which'] ?? '') === 'executed' ? 'contracts.ev_sign_pdf_executed' : (($d['which'] ?? '') === 'certificate' ? 'contracts.ev_sign_pdf_certificate' : 'contracts.ev_sign_pdf_document'));
        case 'sign_certificate_download': return t('contracts.ev_sign_certificate_download');
        case 'cert_mode_changed': return t('contracts.ev_cert_mode_changed', t('contracts.cert_mode_' . (($d['to'] ?? '') === 'default' ? 'default_short' : (string)($d['to'] ?? ''))));
    }
    return (string)$ev['event'];
}
$csrfToken = $security->generateCSRFToken();
$fmtBytes = fn(int $b) => $b >= 1048576 ? sprintf('%.1f MB', $b / 1048576) : sprintf('%d KB', max(1, (int)round($b / 1024)));
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e($clm['title']); ?> - <?php echo e(t('contracts.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
    <style>
        .clm-back { font-size:13px; color:#6b7280; text-decoration:none; }
        .clm-propose { display:none; margin-top:8px; }
        .clm-propose textarea { width:100%; box-sizing:border-box; font:inherit; font-size:13px; }
        .clm-rev:has(input[value="propose"]:checked) .clm-propose { display:block; }
        .clm-card { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:16px 20px; margin-bottom:20px; }
        .clm-card h2 { font-size:16px; font-weight:600; color:#333; margin:0 0 12px; }
        .clm-meta { display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:10px 20px; font-size:13px; }
        .clm-meta dt { color:#6b7280; font-weight:500; font-size:12px; }
        .clm-meta dd { margin:2px 0 0; color:#111827; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-st-intake, .clm-st-drafting { background:#e0f2fe; color:#075985; }
        .clm-st-legal_review, .clm-st-negotiation, .clm-st-approval { background:#ede9fe; color:#5b21b6; }
        .clm-st-ready_for_signature { background:#fef3c7; color:#92400e; }
        .clm-st-executed { background:#dcfce7; color:#166534; }
        .clm-st-expired, .clm-st-terminated { background:#f3f4f6; color:#6b7280; }
        .clm-warn { background:#fef2f2; color:#991b1b; }
        .clm-good { background:#dcfce7; color:#166534; }
        .clm-banner { padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border:1px solid; }
        .clm-banner-lock { background:#f5f3ff; border-color:#ddd6fe; color:#4c1d95; }
        .clm-banner-sign { background:#fffbeb; border-color:#fde68a; color:#78350f; }
        .clm-banner-ok { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
        .clm-banner-err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
        .clm-row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; }
        .clm-row label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-row input, .clm-row select, .clm-row textarea { padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px 18px; margin-top:10px; }
        .clm-grid label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-grid input, .clm-grid select, .clm-grid textarea { width:100%; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid .wide { grid-column: 1 / -1; }
        .clm-grid input[type=checkbox] { width:auto; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 14px; font-size:13px; cursor:pointer; text-decoration:none; display:inline-block; }
        .clm-btn-outline { background:#fff; color:#374151; border:1px solid #d1d5db; }
        .clm-small { font-size:12px; color:#6b7280; }
        .clm-sd-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:8px 0; position:sticky; top:0; z-index:5; background:#fff; padding:6px 0; border-bottom:1px solid #e5e7eb; }
        .clm-sd-palette { display:flex; flex-wrap:wrap; gap:6px; }
        .clm-sd-tool { border:1px dashed #6b7280; background:#f9fafb; border-radius:4px; padding:4px 10px; font-size:13px; cursor:grab; touch-action:none; user-select:none; }
        .clm-sd-tool:focus-visible, .clm-sd-field:focus-visible { outline:2px solid #2563eb; outline-offset:1px; }
        .clm-sd-pages { display:flex; flex-direction:column; align-items:center; gap:14px; background:#f3f4f6; padding:14px; max-height:80vh; overflow:auto; border-radius:6px; }
        .clm-sd-page { position:relative; width:100%; max-width:816px; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.25); }
        .clm-sd-page img { display:block; width:100%; height:auto; user-select:none; -webkit-user-drag:none; pointer-events:none; }
        .clm-sd-pageno { position:absolute; top:-12px; left:0; font-size:11px; color:#6b7280; }
        .clm-sd-field { position:absolute; box-sizing:border-box; border:2px solid var(--sd, #2563eb); background:color-mix(in srgb, var(--sd, #2563eb) 14%, transparent); border-radius:3px; font-size:11px; line-height:1.1; color:#111; cursor:move; touch-action:none; user-select:none; overflow:visible; }
        .clm-sd-field span { position:absolute; left:3px; top:1px; right:16px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; pointer-events:none; }
        .clm-sd-field.sel { box-shadow:0 0 0 2px #fff, 0 0 0 4px var(--sd, #2563eb); z-index:3; }
        .clm-sd-x { position:absolute; top:-9px; right:-9px; width:18px; height:18px; border-radius:50%; border:0; background:#111; color:#fff; font-size:12px; line-height:18px; padding:0; cursor:pointer; display:none; }
        .clm-sd-field.sel .clm-sd-x, .clm-sd-field:hover .clm-sd-x { display:block; }
        .clm-sd-rz { position:absolute; right:-5px; bottom:-5px; width:10px; height:10px; background:var(--sd, #2563eb); border:1px solid #fff; cursor:nwse-resize; touch-action:none; }
        .clm-sd-tag { position:absolute; box-sizing:border-box; border:1px dashed #9ca3af; background:rgba(156,163,175,.15); pointer-events:none; }
        .clm-sd-swatch { display:inline-block; width:14px; height:10px; vertical-align:middle; }
        .clm-sd-tagsw { border:1px dashed #9ca3af; background:rgba(156,163,175,.15); }
        .clm-sd-ghost { position:fixed; z-index:1000; pointer-events:none; border:2px dashed #2563eb; background:rgba(37,99,235,.12); font-size:11px; padding:2px 4px; border-radius:3px; }
        .clm-sd-save { margin-top:10px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .vendor-table td { font-size:13px; vertical-align:top; }
        .vendor-table td a { color:#1d4ed8; text-decoration:none; }
        .clm-review { border-top:1px solid #f3f4f6; padding:10px 0; }
        .clm-review summary { cursor:pointer; font-weight:600; font-size:13px; color:#333; }
        .clm-review h3 { font-size:13px; font-weight:600; margin:12px 0 6px; color:#374151; }
        #aiReview h3 { font-size:14px; font-weight:600; color:#374151; }
        .clm-ask-item { border-top:1px solid #eef0f3; padding:12px 0; }
        .clm-ask-q div { margin-top:4px; }
        .clm-ask-a { margin:8px 0 0 16px; padding-left:12px; border-left:3px solid #2e9e9b; }
        .clm-ask-text { margin:6px 0; line-height:1.5; }
        .clm-basis-found { background:#dcfce7; color:#166534; }
        .clm-basis-partial { background:#fef3c7; color:#92400e; }
        .clm-basis-not_found { background:#f3f4f6; color:#374151; }
        .clm-rn-tiles { display:grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-top:10px; }
        .clm-rn-tile { border:1px solid #e5e7eb; border-radius:10px; padding:12px 14px; background:#fff; position:relative; overflow:hidden; }
        .clm-rn-tile::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:#d1d5db; }
        .clm-rn-tile.lvl-overdue::before { background:#dc2626; } .clm-rn-tile.lvl-urgent::before { background:#ea580c; }
        .clm-rn-tile.lvl-soon::before { background:#d97706; } .clm-rn-tile.lvl-later::before { background:#16a34a; }
        .clm-rn-tile .k { font-size:12px; color:#6b7280; font-weight:500; }
        .clm-rn-tile .v { font-size:18px; font-weight:600; color:#111827; margin-top:4px; }
        .clm-rn-tile .s { font-size:12px; color:#6b7280; margin-top:2px; }
        .clm-rn-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:600; background:#f3f4f6; color:#374151; white-space:nowrap; }
        .clm-rn-pill.lvl-overdue { background:#fee2e2; color:#991b1b; } .clm-rn-pill.lvl-urgent { background:#ffedd5; color:#9a3412; }
        .clm-rn-pill.lvl-soon { background:#fef3c7; color:#92400e; } .clm-rn-pill.lvl-later { background:#dcfce7; color:#166534; }
        .clm-rn-dec { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-top:8px; }
        .clm-rn-dec label.opt { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:13px; cursor:pointer; background:#fff; }
        .clm-rn-dec label.opt:has(input:checked) { border-color:#2563eb; background:#eff6ff; color:#1e3a8a; }
        .clm-rn-rel { list-style:none; margin:6px 0 0; padding:0; font-size:13px; }
        .clm-rn-rel li { padding:6px 0; border-top:1px solid #f3f4f6; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .clm-chip { display:inline-block; margin:4px 6px 0 0; padding:4px 10px; border:1px solid #d1d5db; border-radius:14px; background:#fff; font-size:12px; color:#374151; cursor:pointer; text-align:left; }
        .clm-chip:hover { background:#f3f4f6; }
        .clm-sug { border:1px solid #e5e7eb; border-radius:6px; padding:8px 10px; margin:6px 0; }
        .clm-sug-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin:4px 0; }
        .clm-sug-before { background:#fef2f2; padding:6px 8px; border-radius:4px; text-decoration:line-through; text-decoration-color:#dc2626; }
        .clm-sug-after { background:#f0fdf4; padding:6px 8px; border-radius:4px; }
        .clm-sug-na { color:#92400e; }
        .clm-restore summary { cursor:pointer; color:#2e9e9b; margin-top:6px; }
        .clm-restore-form { margin-top:6px; }
        .clm-btn-sm { padding:4px 10px; font-size:12px; }
        .clm-cmt { border-left:3px solid #d1d5db; padding:6px 10px; margin:8px 0; }
        .clm-cmt-internal { border-left-color:#f59e0b; background:#fffbeb; }
        .clm-cmt-shared { border-left-color:#22c55e; }
        .clm-vis-form { margin-top:4px; }
        .clm-rev label, .clm-silent label { font-size:13px; }
        .clm-change { border-left:3px solid #fca5a5; background:#fff7f7; padding:8px 10px; margin:6px 0; font-size:13px; }
        .clm-change .ctx { color:#9ca3af; font-size:12px; margin-bottom:4px; }
        .clm-hidden { border-left:3px solid #f59e0b; background:#fffbeb; padding:8px 10px; margin:6px 0; font-size:13px; }
        ins { background:#dcfce7; color:#14532d; text-decoration:underline; }
        del { background:#fee2e2; color:#7f1d1d; text-decoration:line-through; }
        .clm-redline p { margin:0 0 8px; font-size:13px; line-height:1.5; }
        .clm-redline p.clm-p-add { border-left:3px solid #22c55e; padding-left:8px; }
        .clm-redline p.clm-p-del { border-left:3px solid #ef4444; padding-left:8px; }
        .clm-redline p.clm-p-same { color:#6b7280; }
        .clm-chain-ok { color:#166534; font-weight:600; }
        .clm-chain-bad { color:#991b1b; font-weight:600; }
        .clm-mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size:12px; }
        .clm-ai-meets { background:#dcfce7; color:#166534; }
        .clm-ai-fallback { background:#e0f2fe; color:#075985; }
        .clm-ai-deviates { background:#fee2e2; color:#991b1b; }
        .clm-ai-missing { background:#fef3c7; color:#92400e; }
        .clm-ai-not_applicable, .clm-ai-not_reviewed, .clm-ai-not_checked { background:#f3f4f6; color:#4b5563; }
        .clm-ai-added { background:#ede9fe; color:#5b21b6; }
        .clm-m365 { margin-top:14px; padding:12px 14px; border:1px solid #dbeafe; background:#f8fbff; border-radius:8px; }
        .clm-m365 a.clm-btn { display:inline-block; text-decoration:none; }
        .clm-m365 .clm-warn { color:#b45309; }
        .clm-vr-add { margin-top:8px; }
        .clm-vr-add > summary { display:inline-block; cursor:pointer; list-style:none; }
        .clm-vr-add > summary::-webkit-details-marker { display:none; }
        .clm-vr-add-form { margin-top:8px; padding:10px; border:1px solid #e5e7eb; border-radius:8px; background:#fafafa; }
        .clm-vr-add-form textarea, .clm-vr-add-form select { width:100%; box-sizing:border-box; margin:4px 0 8px; font-size:13px; }
        .clm-vr-add-form label { display:block; font-size:13px; }
        .clm-vr-factors { list-style:none; padding:0; margin:8px 0 4px; display:flex; flex-wrap:wrap; gap:8px; }
        .clm-vr-factors li { border:1px solid #fde68a; background:#fffbeb; border-radius:8px; padding:6px 10px; font-size:13px; max-width:100%; }
        .clm-vr-factors li .clm-small { display:block; }
        .clm-vr-factors details { margin-top:4px; }
        .clm-vr-gap td:first-child { border-left:3px solid #ef4444; }
        .clm-rb { border-top:1px solid #e5e7eb; padding-top:10px; margin-top:10px; }
        .clm-rb h3 { margin:0 0 4px; font-size:14px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .clm-rb-ok { background:#d1fae5; color:#065f46; }
        .clm-rb-todo { background:#fef3c7; color:#92400e; }
        .clm-rb-steps { margin:0; padding-left:0; list-style:none; }
        .clm-rb-steps > li { position:relative; padding:6px 0 6px 28px; border-bottom:1px dashed #e5e7eb; }
        .clm-rb-steps > li:last-child { border-bottom:0; }
        .clm-rb-mark { position:absolute; left:0; top:6px; width:20px; height:20px; border-radius:50%; text-align:center; line-height:20px; font-size:12px; font-weight:700; background:#e5e7eb; color:#374151; }
        .clm-rb-steps > li[data-state="done"] .clm-rb-mark { background:#10b981; color:#ffffff; }
        .clm-rb-steps > li[data-state="wait"] .clm-rb-mark { background:#f59e0b; color:#ffffff; }
        .clm-rb-steps > li[data-state="todo"] .clm-rb-mark { background:#ffffff; border:2px solid #f59e0b; line-height:16px; color:#b45309; }
        .clm-rb-clauses { margin:4px 0 0; padding-left:18px; font-size:13px; }
        .clm-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
        .clm-vr-pos { font-size:12px; color:#4b5563; margin-top:6px; }
        .clm-risk-high { background:#fee2e2; color:#991b1b; }
        .clm-risk-medium { background:#fef3c7; color:#92400e; }
        .clm-risk-low { background:#f3f4f6; color:#4b5563; }
        .clm-quote { border-left:3px solid #cbd5e1; padding:4px 10px; margin:6px 0; color:#334155; font-size:13px; }
        .clm-quote-bad { border-left-color:#f59e0b; background:#fffbeb; }
        .clm-ai-table td { vertical-align:top; font-size:13px; }
        .clm-ai-list { list-style:none; padding:0; margin:0; }
        .clm-ai-list > li { border-top:1px solid #f3f4f6; padding:10px 0; font-size:13px; }
        .clm-ai-summary { font-size:14px; line-height:1.55; background:#f8fafc; border-radius:6px; padding:10px 14px; }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'legal_contracts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <a class="clm-back" href="legal-contracts.php">&larr; <?php echo e(t('contracts.back')); ?></a>
                <div class="page-header-row" style="margin-top:8px;">
                    <h1 class="page-title"><?php echo e($clm['title']); ?>
                        <span class="clm-pill clm-st-<?php echo e($clm['status']); ?>" id="clmStatus"><?php echo e(t('contracts.status_' . $clm['status'])); ?></span><?php if ($clmExec && in_array($clm['status'], ['executed', 'expired'], true)): ?> <a href="#execution" class="clm-pill <?php echo e(ContractExecutionService::tone((string)$clmExec['assurance'])); ?>" id="clmExecPill"><?php echo e(t('contracts.exec_a_' . $clmExec['assurance'])); ?></a><?php endif; ?>
                    </h1>
                </div>

                <?php if ($clmFlash): ?>
                <div class="clm-banner <?php echo $clmFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" role="<?php echo $clmFlash[0] === 'ok' ? 'status' : 'alert'; ?>" id="clmFlash"><?php echo e(t((string)$clmFlash[1])); ?><?php if (!empty($clmFlash[2])): ?> (<?php echo e((string)$clmFlash[2]); ?>)<?php endif; ?></div>
                <?php endif; ?>

                <?php if ($clmAgreed && $clmAgreedV): $agWho = $clmAgreed['recipient_name'] !== '' ? $clmAgreed['recipient_name'] . ' (' . $clmAgreed['recipient_email'] . ')' : $clmAgreed['recipient_email']; ?>
                <div class="clm-banner clm-banner-ok" id="clmAgreed" data-agreement="<?php echo (int)$clmAgreed['id']; ?>" data-version="<?php echo (int)$clmAgreed['version_no']; ?>">
                    <strong><?php echo e(t('contracts.agreed_banner', $agWho, (int)$clmAgreed['version_no'], ContractService::localTime($clmAgreed['created_at']))); ?></strong>
                    <?php if ((int)$clmAgreed['newer'] > 0): ?><div id="clmAgreedNewer" style="margin-top:4px;"><?php echo e(t('contracts.agreed_newer', (int)$clmAgreed['version_no'])); ?></div><?php endif; ?>
                    <?php if ($clmLegalSide): ?>
                    <div style="margin-top:6px;"><?php echo e($clmAgreedIssues ? t('contracts.agreed_next_clean', (int)$clmAgreed['version_no'], implode(', ', array_map('t', $clmAgreedIssues))) : t('contracts.agreed_next', (int)$clmAgreed['version_no'])); ?></div>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="prepareAgreedForm" style="margin-top:8px;" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="prepare_agreed">
                        <input type="hidden" name="agreement_id" value="<?php echo (int)$clmAgreed['id']; ?>">
                        <?php if ($clmAiOn && empty($clmFrPass[(int)$clmAgreed['version_id']])): ?>
                        <div class="clm-small" id="frAgreedWarn" style="margin-bottom:6px;"><?php echo e(t('contracts.fr_gate_warn', (int)$clmAgreed['version_no'])); ?> <?php echo e(t($clmFrReq ? 'contracts.fr_gate_required' : 'contracts.fr_gate_optional')); ?></div>
                        <?php if ($clmFrReq): ?><label for="ag_fo" class="clm-small"><?php echo e(t('contracts.fr_override_label')); ?></label><input id="ag_fo" name="final_override" maxlength="1000" style="width:100%; margin-bottom:6px;"><?php endif; ?>
                        <?php endif; ?>
                        <button type="submit" class="clm-btn" id="prepareAgreed"><?php echo e(t('contracts.agreed_prepare_btn', (int)$clmAgreed['version_no'])); ?></button>
                    </form>
                    <?php else: ?>
                    <div style="margin-top:6px;"><?php echo e(t('contracts.agreed_next_other')); ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($clmSigVersion): ?>
                <div class="clm-banner clm-banner-sign" id="clmSignLock"><?php echo e(t('contracts.banner_signature', (int)$clmSigVersion['version_no'], substr($clmSigVersion['sha256'], 0, 16))); ?></div>
                <?php elseif (in_array($clm['status'], ContractService::LEGAL_HOLD, true) && !$clmLegalSide): ?>
                <div class="clm-banner clm-banner-lock" id="clmLegalLock"><?php echo e($clmIsDelegate ? t('contracts.banner_delegate') : t('contracts.banner_view_only')); ?></div>
                <?php endif; ?>

                <div class="clm-card">
                    <dl class="clm-meta">
                        <div><dt><?php echo e(t('contracts.f_type')); ?></dt><dd><?php echo e(t('contracts.type_' . $clm['contract_type'])); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.col_party')); ?></dt><dd>
                            <?php if ($clm['vendor_request_id']): ?><a href="vendor-onboarding.php?id=<?php echo (int)$clm['vendor_request_id']; ?>"><?php echo e($clm['vendor_name']); ?></a><?php if ($clm['counterparty_name'] !== ''): ?> (<?php echo e($clm['counterparty_name']); ?>)<?php endif; ?>
                            <?php else: ?><?php echo e($clm['counterparty_name']); ?><?php endif; ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_owner')); ?></dt><dd><?php echo e($clm['owner_name'] ?: '-'); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.requested_by')); ?></dt><dd><?php echo e($clm['requested_by_name'] ?: '-'); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_value')); ?></dt><dd><?php echo $clm['contract_value'] !== null ? e(number_format((float)$clm['contract_value'], 2) . ' ' . $clm['currency']) : '-'; ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_effective')); ?></dt><dd><?php echo e($clm['effective_date'] ?: '-'); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_expiration')); ?></dt><dd><?php echo e($clm['expiration_date'] ?: '-'); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.status_since')); ?></dt><dd><?php echo e(ContractService::localTime($clm['status_changed_at'])); ?></dd></div>
                    </dl>
                    <?php if (trim((string)$clm['description']) !== ''): ?>
                    <p style="margin:12px 0 0; font-size:13px; white-space:pre-wrap;"><?php echo e($clm['description']); ?></p>
                    <?php endif; ?>

                    <?php if ($clmCanEdit): ?>
                    <details style="margin-top:12px;" id="editDetails">
                        <summary class="clm-small" style="cursor:pointer;"><?php echo e(t('contracts.edit_details')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="details">
                            <div class="clm-grid">
                                <div class="wide"><label for="d_title"><?php echo e(t('contracts.f_title')); ?></label><input id="d_title" name="title" maxlength="200" required value="<?php echo e($clm['title']); ?>"></div>
                                <div><label for="d_type"><?php echo e(t('contracts.f_type')); ?></label><select id="d_type" name="contract_type">
                                    <?php foreach (ContractService::TYPES as $ty): ?><option value="<?php echo e($ty); ?>"<?php echo $clm['contract_type'] === $ty ? ' selected' : ''; ?>><?php echo e(t('contracts.type_' . $ty)); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="d_vendor"><?php echo e(t('contracts.f_vendor')); ?></label><select id="d_vendor" name="vendor_request_id">
                                    <option value=""><?php echo e(t('contracts.f_vendor_none')); ?></option>
                                    <?php foreach ($clmVendors as $vv): ?><option value="<?php echo (int)$vv['id']; ?>"<?php echo (int)$clm['vendor_request_id'] === (int)$vv['id'] ? ' selected' : ''; ?>><?php echo e($vv['vendor_name']); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="d_party"><?php echo e(t('contracts.f_counterparty')); ?></label><input id="d_party" name="counterparty_name" maxlength="255" list="d_party_list" autocomplete="off" value="<?php echo e($clm['counterparty_name']); ?>">
                                    <datalist id="d_party_list"><?php foreach ($clmPartyNames as $pn): ?><option value="<?php echo e($pn); ?>"></option><?php endforeach; ?></datalist></div>
                                <div><label for="d_value"><?php echo e(t('contracts.f_value')); ?></label><input id="d_value" name="contract_value" inputmode="decimal" value="<?php echo e((string)$clm['contract_value']); ?>"></div>
                                <div><label for="d_cur"><?php echo e(t('contracts.f_currency')); ?></label><input id="d_cur" name="currency" maxlength="3" value="<?php echo e($clm['currency']); ?>"></div>
                                <div><label for="d_eff"><?php echo e(t('contracts.f_effective')); ?></label><input id="d_eff" type="date" name="effective_date" value="<?php echo e((string)$clm['effective_date']); ?>"></div>
                                <div><label for="d_exp"><?php echo e(t('contracts.f_expiration')); ?></label><input id="d_exp" type="date" name="expiration_date" value="<?php echo e((string)$clm['expiration_date']); ?>"></div>
                                <?php if ($clmLegalSide): ?>
                                <div><label for="d_owner"><?php echo e(t('contracts.f_owner')); ?></label><select id="d_owner" name="legal_owner_id">
                                    <option value=""><?php echo e(t('contracts.f_owner_none')); ?></option>
                                    <?php foreach ($clmOwners as $ow): ?><option value="<?php echo (int)$ow['id']; ?>"<?php echo (int)$clm['legal_owner_id'] === (int)$ow['id'] ? ' selected' : ''; ?>><?php echo e($ow['full_name'] ?: $ow['username']); ?></option><?php endforeach; ?>
                                </select></div>
                                <?php endif; ?>
                                <div class="wide"><label for="d_desc"><?php echo e(t('contracts.f_description')); ?></label><textarea id="d_desc" name="description" rows="3" maxlength="5000"><?php echo e((string)$clm['description']); ?></textarea></div>
                            </div>
                            <button type="submit" class="clm-btn" style="margin-top:10px;"><?php echo e(t('contracts.save')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>

                <div class="clm-card" id="renewal">
                    <h2><?php echo e(t('contracts.rn_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.rn_help')); ?></p>
                    <?php if (!$clm['expiration_date'] && $clm['renewal_type'] !== 'evergreen'): ?><p class="clm-small" id="rnNoDates"><?php echo e(t('contracts.rn_no_dates')); ?></p><?php endif; ?>
                    <div class="clm-rn-tiles">
                        <div class="clm-rn-tile lvl-<?php echo e($clm['renewal_decision'] === 'renew' ? 'none' : $clmLevel($clm['notice_deadline'])); ?>" id="rnNotice">
                            <div class="k"><?php echo e(t('contracts.rn_notice')); ?></div>
                            <div class="v"><?php echo e($clm['notice_deadline'] ?: t('contracts.rn_not_set')); ?></div>
                            <div class="s"><?php echo e($clm['notice_deadline'] ? $clmWhen($clm['notice_deadline']) . ' · ' . t('contracts.rn_notice_days', (int)$clm['notice_period_days']) : t('contracts.rn_notice_help')); ?></div>
                        </div>
                        <div class="clm-rn-tile lvl-<?php echo e($clmLevel($clm['expiration_date'])); ?>" id="rnExpiry">
                            <div class="k"><?php echo e(t('contracts.f_expiration')); ?></div>
                            <div class="v"><?php echo e($clm['expiration_date'] ?: ($clm['renewal_type'] === 'evergreen' ? t('contracts.rn_type_evergreen') : t('contracts.rn_not_set'))); ?></div>
                            <div class="s"><?php echo e($clmWhen($clm['expiration_date'])); ?></div>
                        </div>
                        <div class="clm-rn-tile" id="rnType">
                            <div class="k"><?php echo e(t('contracts.f_renewal_type')); ?></div>
                            <div class="v" style="font-size:15px;"><?php echo e(t('contracts.rn_type_' . $clm['renewal_type'])); ?></div>
                            <div class="s"><?php echo e($clm['renewal_type'] === 'auto' && $clm['renewal_term_months'] ? t('contracts.rn_term', (int)$clm['renewal_term_months']) : ''); ?></div>
                        </div>
                        <div class="clm-rn-tile" id="rnOwners">
                            <div class="k"><?php echo e(t('contracts.f_proc_owner')); ?></div>
                            <div class="v" style="font-size:15px;"><?php echo e($clm['procurement_owner_name'] ?: '-'); ?></div>
                            <div class="s"><?php echo e($clm['external_ref'] ? t('contracts.f_external_ref') . ': ' . $clm['external_ref'] : ''); ?></div>
                        </div>
                    </div>

                    <h3 style="margin:16px 0 0; font-size:14px;"><?php echo e(t('contracts.rn_decision')); ?>
                        <span class="clm-rn-pill<?php echo $clm['renewal_decision'] ? ' lvl-later' : ''; ?>" id="rnDecision"><?php echo e($clm['renewal_decision'] ? t('contracts.rn_dec_' . $clm['renewal_decision']) : t('contracts.rn_dec_none')); ?></span></h3>
                    <?php if ($clm['renewal_decision']): ?>
                    <p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.rn_decided_by', $clm['decided_by_name'] ?: '-', ContractService::localTime($clm['renewal_decided_at']))); ?><?php if ($clm['renewal_decision_note']): ?> · <?php echo e($clm['renewal_decision_note']); ?><?php endif; ?></p>
                    <?php endif; ?>
                    <?php if ($clmRenewCan && $clmRnDecLocked): ?>
                    <p class="clm-small" style="margin:4px 0 0;" id="rnDecLocked"><?php echo e(t('contracts.rn_legal_decided_note')); ?></p>
                    <?php elseif ($clmRenewCan): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="rnDecideForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="renewal_decision">
                        <div class="clm-rn-dec">
                            <?php foreach ($clmRnDecisions as $dc): ?>
                            <label class="opt"><input type="radio" name="decision" value="<?php echo e($dc); ?>"<?php echo $clm['renewal_decision'] === $dc ? ' checked' : ''; ?> required> <?php echo e(t('contracts.rn_dec_' . $dc)); ?></label>
                            <?php endforeach; ?>
                            <input name="decision_note" maxlength="1000" placeholder="<?php echo e(t('contracts.rn_dec_note')); ?>" aria-label="<?php echo e(t('contracts.rn_dec_note')); ?>" value="<?php echo e((string)$clm['renewal_decision_note']); ?>" style="flex:1; min-width:200px;">
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.rn_dec_save')); ?></button>
                        </div>
                    </form>
                    <?php if ($clm['renewal_decision']): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:6px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="renewal_decision">
                        <button type="submit" name="clear" value="1" class="clm-btn clm-btn-outline clm-btn-sm" id="rnClear"><?php echo e(t('contracts.rn_dec_clear')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if (!$clmRnLegal): ?><p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.rn_proc_terminate_note')); ?></p><?php endif; ?>
                    <?php endif; ?>

                    <h3 style="margin:16px 0 0; font-size:14px;"><?php echo e(t('contracts.rn_related')); ?></h3>
                    <?php if (!$clmRelated['parent'] && !$clmRelated['children']): ?>
                    <p class="clm-small" style="margin:4px 0 0;" id="rnNoRelated"><?php echo e(t('contracts.rn_none_related')); ?></p>
                    <?php else: ?>
                    <ul class="clm-rn-rel" id="rnRelated">
                        <?php if ($clmRelated['parent']): $rp = $clmRelated['parent']; ?>
                        <li data-rel="parent"><span class="clm-rn-pill"><?php echo e(t('contracts.rn_parent')); ?></span>
                            <a href="legal-contract.php?id=<?php echo (int)$rp['id']; ?>"><?php echo e($rp['title']); ?></a>
                            <span class="clm-small"><?php echo e(t('contracts.type_' . $rp['contract_type']) . ' · ' . t('contracts.status_' . $rp['status']) . ($rp['expiration_date'] ? ' · ' . t('contracts.f_expiration') . ' ' . $rp['expiration_date'] : '')); ?></span></li>
                        <?php endif; ?>
                        <?php foreach ($clmRelated['children'] as $rc): ?>
                        <li data-rel="child"><span class="clm-rn-pill"><?php echo e(t('contracts.type_' . $rc['contract_type'])); ?></span>
                            <a href="legal-contract.php?id=<?php echo (int)$rc['id']; ?>"><?php echo e($rc['title']); ?></a>
                            <span class="clm-small"><?php echo e(t('contracts.status_' . $rc['status']) . ($rc['effective_date'] ? ' · ' . t('contracts.f_effective') . ' ' . $rc['effective_date'] : '') . ($rc['expiration_date'] ? ' · ' . t('contracts.f_expiration') . ' ' . $rc['expiration_date'] : '')); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <?php if ($clmRenewCan): ?>
                    <details style="margin-top:12px;" id="rnEdit">
                        <summary class="clm-small" style="cursor:pointer;"><?php echo e(t('contracts.rn_edit')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="rnForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="renewal">
                            <div class="clm-grid">
                                <div><label for="rn_type"><?php echo e(t('contracts.f_renewal_type')); ?></label><select id="rn_type" name="renewal_type"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?>>
                                    <?php foreach (ContractRenewalService::RENEWAL_TYPES as $rt): ?><option value="<?php echo e($rt); ?>"<?php echo $clm['renewal_type'] === $rt ? ' selected' : ''; ?>><?php echo e(t('contracts.rn_type_' . $rt)); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="rn_term"><?php echo e(t('contracts.f_renewal_term')); ?></label><input id="rn_term" name="renewal_term_months" type="number" min="1" max="120"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?> value="<?php echo e((string)$clm['renewal_term_months']); ?>"></div>
                                <div><label for="rn_notice"><?php echo e(t('contracts.f_notice_days')); ?></label><input id="rn_notice" name="notice_period_days" type="number" min="1" max="730"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?> value="<?php echo e((string)$clm['notice_period_days']); ?>"></div>
                                <div><label for="rn_powner"><?php echo e(t('contracts.f_proc_owner')); ?></label><select id="rn_powner" name="procurement_owner_id">
                                    <option value=""><?php echo e(t('contracts.f_owner_none')); ?></option>
                                    <?php foreach ($clmProcOwners as $po): ?><option value="<?php echo (int)$po['id']; ?>"<?php echo (int)$clm['procurement_owner_id'] === (int)$po['id'] ? ' selected' : ''; ?>><?php echo e($po['full_name'] ?: $po['username']); ?></option><?php endforeach; ?>
                                </select></div>
                                <div class="wide"><label for="rn_parent"><?php echo e(t('contracts.f_parent')); ?></label><select id="rn_parent" name="parent_contract_id"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?>>
                                    <option value=""><?php echo e(t('contracts.f_parent_none')); ?></option>
                                    <?php foreach ($clmParents as $pp): ?><option value="<?php echo (int)$pp['id']; ?>"<?php echo (int)$clm['parent_contract_id'] === (int)$pp['id'] ? ' selected' : ''; ?>><?php echo e($pp['title'] . ' (' . t('contracts.type_' . $pp['contract_type']) . ($pp['vendor_name'] ? ', ' . $pp['vendor_name'] : '') . ')'); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="rn_ref"><?php echo e(t('contracts.f_external_ref')); ?></label><input id="rn_ref" name="external_ref" maxlength="100" value="<?php echo e((string)$clm['external_ref']); ?>"></div>
                            </div>
                            <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.rn_form_help')); ?></p>
                            <?php if ($clmRnSignedLock): ?><p class="clm-small" style="margin:6px 0 0;" id="rnSignedLock"><?php echo e(t('contracts.rn_proc_signed_note')); ?></p><?php endif; ?>
                            <button type="submit" class="clm-btn" style="margin-top:10px;"><?php echo e(t('contracts.save')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>

                <?php if ($clmRunbooks): ?>
                <div class="clm-card" id="runbooks">
                    <h2><?php echo e(t('contracts.rb_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.rb_help')); ?></p>
                    <?php foreach ($clmRunbooks as $rb): $rbOpen = count(array_filter($rb['steps'], fn($x) => !in_array($x['state'], ['done', 'na'], true))); ?>
                    <section class="clm-rb" data-runbook="<?php echo e($rb['key']); ?>" data-ready="<?php echo $rb['ready'] ? '1' : '0'; ?>">
                        <h3><?php echo e(t('contracts.rb_' . $rb['key'] . '_title')); ?>
                            <?php if ($rb['ready']): ?><span class="clm-pill clm-rb-ok"><?php echo e(t('contracts.rb_ready')); ?></span>
                            <?php else: ?><span class="clm-pill clm-rb-todo"><?php echo e(t('contracts.rb_open', $rbOpen)); ?></span><?php endif; ?></h3>
                        <p class="clm-small" style="margin:0 0 6px;"><?php echo e(t('contracts.rb_' . $rb['key'] . '_intro')); ?></p>
                        <ol class="clm-rb-steps">
                        <?php foreach ($rb['steps'] as $st): ?>
                            <li data-step="<?php echo e($st['key']); ?>" data-state="<?php echo e($st['state']); ?>">
                                <span class="clm-rb-mark" aria-hidden="true"><?php echo ['done' => '&#10003;', 'wait' => '&#8230;', 'na' => '&#8211;'][$st['state']] ?? '&#9675;'; ?></span>
                                <span class="clm-sr"><?php echo e(t('contracts.rb_state_' . $st['state'])); ?>:</span>
                                <?php if ($st['key'] === 'role'): ?>
                                <strong><?php echo e(t('contracts.rb_step_role')); ?></strong>
                                <div class="clm-small"><?php echo e(implode('; ', array_map(fn($r) => t('contracts.rb_role_' . $r), $st['roles']))); ?></div>
                                <div class="clm-small"><?php echo e(t('contracts.rb_role_help')); ?></div>
                                <?php elseif ($st['key'] === 'clauses'): ?>
                                <strong><?php echo e(t('contracts.rb_step_clauses')); ?></strong>
                                <?php if (!$rb['clauses']): ?><div class="clm-small"><?php echo e(t('contracts.rb_no_clauses')); ?></div><?php endif; ?>
                                <ul class="clm-rb-clauses">
                                    <?php foreach ($rb['clauses'] as $pr): ?>
                                    <li data-clause="<?php echo e($pr['key']); ?>" data-status="<?php echo e($pr['status']); ?>"><?php echo e($pr['title']); ?>:
                                        <span class="clm-small"><?php echo e($pr['status'] === 'not_checked' ? t('contracts.vr_status_not_checked') : ($pr['status'] === 'added' ? t('contracts.vr_status_added', $pr['added_in']) : t('contracts.ai_status_' . $pr['status']))); ?></span></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if ($rb['addable'] && $clmRiskCanAdd): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row clm-rb-add" data-disable-on-submit style="align-items:flex-end; margin-top:4px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="protections_add">
                                    <input type="hidden" name="mode" value="runbook">
                                    <input type="hidden" name="runbook" value="<?php echo e($rb['key']); ?>">
                                    <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                                    <div><?php echo $clmRiskAfterOpts('rbAfter_' . $rb['key']); ?></div>
                                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.rb_add', count($rb['addable']))); ?></button>
                                </form>
                                <?php elseif ($rb['addable'] && $clmLegalSide && $clmRiskNewest && $clmRiskNewest['mime_type'] === ContractService::PDF): ?>
                                <div class="clm-small"><?php echo e(t('contracts.vr_pdf')); ?></div>
                                <?php endif; ?>
                                <?php elseif ($st['key'] === 'questionnaire'): ?>
                                <strong><?php echo e(t('contracts.rb_step_questionnaire')); ?></strong>
                                <div class="clm-small">
                                <?php if (!$st['assessment_id']): ?><?php echo e(t('contracts.rb_q_none')); ?> <a href="legal-ccpa-vendors.php"><?php echo e(t('contracts.rb_q_send')); ?></a>
                                <?php elseif ($st['status'] !== 'completed'): ?><?php echo e(t('contracts.rb_q_pending')); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>"><?php echo e(t('contracts.rb_q_view')); ?></a>
                                <?php elseif ($st['open'] > 0): ?><?php echo e(t('contracts.rb_q_gaps', $st['open'], $st['high_open'])); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>#gaps"><?php echo e(t('contracts.rb_q_view_gaps')); ?></a>
                                <?php else: ?><?php echo e(t('contracts.rb_q_done')); ?> <a href="vendor-assessment-view.php?id=<?php echo (int)$st['assessment_id']; ?>"><?php echo e(t('contracts.rb_q_view')); ?></a><?php endif; ?>
                                </div>
                                <?php elseif ($st['key'] === 'tls'): ?>
                                <strong><?php echo e(t('contracts.rb_step_tls')); ?></strong>
                                <div class="clm-small" id="rbTlsResult" data-result="<?php echo e($st['result']); ?>"><?php
                                    if ($st['result'] === '') echo e(t('contracts.rb_tls_never'));
                                    else echo e(t('contracts.rb_tls_last', $st['host'], t('contracts.rb_res_' . $st['result']), $st['group'] !== '' ? $st['group'] : '-', ContractService::localTime($st['at']))); ?></div>
                                <?php if ($st['result'] !== '' && $st['result'] !== 'pqc'): ?><div class="clm-small"><?php echo e(t('contracts.rb_tls_next')); ?></div><?php endif; ?>
                                <?php if ($clmLegalSide && $clmRbDomain !== ''): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="rbTlsForm" data-disable-on-submit style="align-items:flex-end; margin-top:4px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="pqc_check">
                                    <div><label class="clm-small" for="rbTlsHost" style="display:block;"><?php echo e(t('contracts.rb_tls_host')); ?></label>
                                        <input type="text" id="rbTlsHost" name="host" maxlength="253" placeholder="<?php echo e($clmRbDomain); ?>" value="<?php echo e($st['host'] !== '' ? $st['host'] : $clmRbDomain); ?>"></div>
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.rb_tls_check')); ?></button>
                                </form>
                                <div class="clm-small"><?php echo e(t('contracts.rb_tls_help', $clmRbDomain)); ?></div>
                                <?php elseif ($clmRbDomain === ''): ?><div class="clm-small"><?php echo e(t('contracts.rb_err_no_domain')); ?></div><?php endif; ?>
                                <?php elseif ($st['key'] === 'notice'): ?>
                                <strong><?php echo e(t('contracts.rb_step_notice')); ?></strong>
                                <div class="clm-small"><?php echo $st['days'] !== null
                                    ? e(t('contracts.rb_notice_set', $st['days'], $st['deadline'] ? substr((string)$st['deadline'], 0, 10) : '-'))
                                    : e(t('contracts.rb_notice_none')) . ' <a href="#renewal">' . e(t('contracts.rb_notice_link')) . '</a>'; ?></div>
                                <?php elseif ($st['key'] === 'review'): ?>
                                <strong><?php echo e(t('contracts.rb_step_review')); ?></strong>
                                <div class="clm-small"><?php
                                    if ($st['state'] === 'na') echo e(t('contracts.rb_review_off'));
                                    elseif ($st['state'] === 'done') echo e(t('contracts.rb_review_done', $st['newest']));
                                    else echo e(t('contracts.rb_review_todo', $st['newest'])) . ' <a href="#aiReview">' . e(t('contracts.rb_review_link')) . '</a>'; ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        </ol>
                    </section>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="clm-card" id="vendorRisk">
                    <h2><?php echo e(t('contracts.vr_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.vr_help')); ?></p>
                    <?php if (!$clmRisk): ?>
                    <p class="clm-small" id="vrNoVendor"><?php echo e(t('contracts.vr_no_vendor')); ?></p>
                    <?php elseif (!$clmRisk['factors']): ?>
                    <p class="clm-small" id="vrNone"><?php echo e(t('contracts.vr_none')); ?></p>
                    <?php else: ?>
                    <?php if ($clmRiskGaps): ?>
                    <div class="clm-banner clm-banner-err" id="vrGaps"><strong><?php echo e(t('contracts.vr_gaps', count($clmRiskGaps))); ?></strong>
                        <?php echo e(implode(', ', array_column($clmRiskGaps, 'title'))); ?></div>
                    <?php endif; ?>
                    <h3 style="margin:10px 0 0; font-size:14px;"><?php echo e(t('contracts.vr_concerns', count($clmRisk['factors']))); ?></h3>
                    <ul class="clm-vr-factors" id="vrFactors">
                        <?php foreach ($clmRisk['factors'] as $fk => $fv): ?>
                        <li data-factor="<?php echo e($fk); ?>"><strong><?php echo e(t('contracts.vr_f_' . $fk)); ?></strong>
                            <?php if ($fv['facts']): ?><span class="clm-small"><?php echo e(implode(' · ', $fv['facts'])); ?></span><?php endif; ?>
                            <?php if ($fv['note'] !== ''): ?><details><summary class="clm-small"><?php echo e(t('contracts.vr_note')); ?></summary><div class="clm-small"><?php echo nl2br(e($fv['note'])); ?></div></details><?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($clmRiskProt): ?>
                    <h3 style="margin:14px 0 4px; font-size:14px;"><?php echo e(t('contracts.vr_protect_heading')); ?></h3>
                    <p class="clm-small" style="margin-top:0;" id="vrProtectHelp"><?php
                        if ($clmRiskReview && $clmRiskSt['review_version_no'] === (int)$clmVersions[0]['version_no']) echo e(t('contracts.vr_protect_help', $clmRiskSt['review_version_no']));
                        elseif ($clmRiskReview) echo e(t('contracts.vr_protect_help_older', $clmRiskSt['review_version_no']));
                        elseif (!$clmAiOn) echo e(t('contracts.vr_protect_help_off'));
                        else echo e(t('contracts.vr_protect_help_none', (int)($clmVersions[0]['version_no'] ?? 0))); ?></p>
                    <?php if ($clmLegalSide && $clmCanUpload && $clmRiskNewest && $clmRiskNewest['mime_type'] === ContractService::PDF && $clmRiskAddable): ?>
                    <p class="clm-small" id="vrPdf"><?php echo e(t('contracts.vr_pdf')); ?></p>
                    <?php elseif ($clmRiskCanAdd && $clmRiskAddable): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="vrAddAll" class="clm-row" data-disable-on-submit style="margin:6px 0 10px; align-items:flex-end;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="protections_add">
                        <input type="hidden" name="mode" value="all">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                        <div><?php echo $clmRiskAfterOpts('vrAddAllAfter'); ?></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.vr_add_all', count($clmRiskAddable))); ?></button>
                        <p class="clm-small" style="flex-basis:100%; margin:4px 0 0;"><?php echo e(t('contracts.vr_add_all_help')); ?></p>
                    </form>
                    <?php endif; ?>
                    <table class="vendor-table clm-ai-table" id="vrProtections" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.vr_col_protection')); ?></th><th><?php echo e(t('contracts.vr_col_because')); ?></th><th><?php echo e(t('contracts.vr_col_status')); ?></th><th><?php echo e(t('contracts.vr_col_include')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($clmRiskProt as $pr): $gap = ContractVendorRisk::isGap($pr); ?>
                        <tr data-clause="<?php echo e($pr['key']); ?>" data-status="<?php echo e($pr['status']); ?>"<?php echo $gap ? ' class="clm-vr-gap"' : ''; ?>>
                            <td style="min-width:140px;"><strong><?php echo e($pr['title']); ?></strong>
                                <div><span class="clm-pill clm-risk-<?php echo e($pr['severity']); ?>"><?php echo e(t('contracts.sev_' . $pr['severity'])); ?></span></div></td>
                            <td class="clm-small"><?php echo e(implode(', ', array_map(fn($k) => t('contracts.vr_f_' . $k), $pr['because']))); ?></td>
                            <td style="min-width:120px;"><span class="clm-pill clm-ai-<?php echo e($pr['status']); ?>"><?php echo e($pr['status'] === 'not_checked' ? t('contracts.vr_status_not_checked') : ($pr['status'] === 'added' ? t('contracts.vr_status_added', $pr['added_in']) : t('contracts.ai_status_' . $pr['status']))); ?></span>
                                <?php if ($pr['quote'] !== '' && !$gap): ?><div class="clm-quote<?php echo $pr['verified'] ? '' : ' clm-quote-bad'; ?>">&ldquo;<?php echo e(mb_strimwidth($pr['quote'], 0, 220, '...')); ?>&rdquo;<?php if (!$pr['verified']): ?><div class="clm-small"><?php echo e(t('contracts.ai_quote_bad')); ?></div><?php endif; ?></div><?php endif; ?>
                                <?php if ($pr['paragraphs']): ?><div class="clm-small"><?php echo e(t('contracts.ai_paragraphs', implode(', ', $pr['paragraphs']))); ?></div><?php endif; ?></td>
                            <td>
                                <?php if ($gap && $pr['analysis'] !== ''): ?><div><?php echo e($pr['analysis']); ?></div><?php endif; ?>
                                <?php if ($pr['status'] === 'added'): ?>
                                <span class="clm-small"><?php echo e(t('contracts.vr_added_help')); ?></span>
                                <?php elseif ($gap || $pr['status'] === 'not_checked' || $pr['status'] === 'not_applicable' || $pr['status'] === 'not_reviewed'): ?>
                                <div class="clm-vr-include"><strong><?php echo e(t('contracts.vr_include_label')); ?></strong> <?php echo e($pr['preferred']); ?></div>
                                <?php if ($gap && $pr['suggestion'] !== ''): ?><details style="margin-top:6px;"><summary class="clm-small"><?php echo e(t('contracts.ai_suggestion')); ?></summary><div class="clm-quote"><?php echo nl2br(e($pr['suggestion'])); ?></div></details><?php endif; ?>
                                <?php if ($pr['fallback'] !== ''): ?><div class="clm-vr-pos"><strong><?php echo e(t('contracts.pb_f_fallback')); ?>:</strong> <?php echo e($pr['fallback']); ?></div><?php endif; ?>
                                <?php if ($pr['red_line'] !== ''): ?><div class="clm-vr-pos"><strong><?php echo e(t('contracts.pb_f_red_line')); ?>:</strong> <?php echo e($pr['red_line']); ?></div><?php endif; ?>
                                <?php if ($clmRiskCanAdd): $std = ContractVendorRisk::clauseText($pr, $clmRiskSt['terms']); $sug = trim($pr['suggestion']); $fid = 'vradd_' . preg_replace('/[^a-z0-9_]/', '', $pr['key']); ?>
                                <details class="clm-vr-add" id="<?php echo e($fid); ?>"><summary class="clm-btn clm-btn-outline"><?php echo e(t('contracts.vr_add_btn')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-vr-add-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="protections_add">
                                        <input type="hidden" name="version_id" value="<?php echo (int)$clmRiskNewest['id']; ?>">
                                        <input type="hidden" name="clause" value="<?php echo e($pr['key']); ?>">
                                        <p class="clm-small"><?php echo e(t('contracts.vr_wording_help', $clmRiskSt['terms']['us'], $clmRiskSt['terms']['them'])); ?></p>
                                        <?php if ($std === ''): ?><p class="clm-small"><?php echo e(t('contracts.vr_no_wording')); ?></p><?php endif; ?>
                                        <label><input type="radio" name="wording" value="standard"<?php echo ($std !== '' || $sug === '') ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_wording_standard')); ?></label>
                                        <textarea name="text_standard" rows="5" maxlength="4000" aria-label="<?php echo e(t('contracts.vr_wording_standard')); ?>"><?php echo e($std); ?></textarea>
                                        <?php if ($sug !== ''): ?>
                                        <label><input type="radio" name="wording" value="ai"<?php echo $std === '' ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_wording_ai')); ?></label>
                                        <textarea name="text_ai" rows="4" maxlength="4000" aria-label="<?php echo e(t('contracts.vr_wording_ai')); ?>"><?php echo e($sug); ?></textarea>
                                        <?php endif; ?>
                                        <?php $inPlace = $pr['verified'] && $pr['quote'] !== ''; ?>
                                        <?php if ($inPlace): ?>
                                        <fieldset class="clm-vr-place"><legend class="clm-small"><?php echo e(t('contracts.vr_place')); ?></legend>
                                            <label><input type="radio" name="place" value="replace" checked> <?php echo e(t('contracts.vr_place_replace')); ?></label>
                                            <label><input type="radio" name="place" value="add"> <?php echo e(t('contracts.vr_place_add')); ?></label>
                                        </fieldset>
                                        <?php endif; ?>
                                        <div class="clm-vr-addopts">
                                        <label class="clm-small"><input type="checkbox" name="override" value="1"<?php echo ($pr['status'] === 'deviates' && !$inPlace) ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_override')); ?></label>
                                        <div><?php echo $clmRiskAfterOpts($fid . '_after'); ?></div>
                                        </div>
                                        <label for="<?php echo e($fid); ?>_cm"><?php echo e(t('contracts.vr_comment')); ?></label>
                                        <textarea id="<?php echo e($fid); ?>_cm" name="comment" rows="2" maxlength="2000" placeholder="<?php echo e(t('contracts.vr_comment_ph')); ?>"></textarea>
                                        <select name="comment_vis" aria-label="<?php echo e(t('contracts.vr_comment')); ?>"><option value="shared"><?php echo e(t('contracts.vr_comment_shared')); ?></option><option value="internal"><?php echo e(t('contracts.vr_comment_internal')); ?></option></select>
                                        <div style="margin-top:8px;"><button type="submit" class="clm-btn" name="draft" value="1" data-vr-draft><?php echo e(t('contracts.draft_btn')); ?></button>
                                            <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                        <div style="margin-top:6px;"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" data-vr-insert><?php echo e(t('contracts.vr_add_submit')); ?></button></div>
                                    </form>
                                </details>
                                <?php endif; ?>
                                <?php else: ?>
                                <span class="clm-small"><?php echo e(t('contracts.vr_covered')); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($clmRiskReview && !$clmRiskGaps && !array_filter($clmRiskProt, fn($x) => !in_array($x['status'], ['meets', 'fallback'], true))): ?>
                    <div class="clm-banner clm-banner-ok" id="vrAllOk"><?php echo e(t('contracts.vr_all_ok')); ?></div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($clmTransitions): ?>
                <div class="clm-card" id="statusCard">
                    <h2><?php echo e(t('contracts.change_status')); ?></h2>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="status">
                        <div><label for="s_to"><?php echo e(t('contracts.move_to')); ?></label>
                            <select id="s_to" name="to_status" required>
                                <?php $clmNext = ContractService::STATUSES[array_search($clm['status'], ContractService::STATUSES, true) + 1] ?? '';
                                      foreach ($clmTransitions as $st): ?><option value="<?php echo e($st); ?>"<?php echo $st === $clmNext ? ' selected' : ''; ?>><?php echo e(t('contracts.status_' . $st)); ?></option><?php endforeach; ?>
                            </select></div>
                        <?php if (in_array('ready_for_signature', $clmTransitions, true) && $clmVersions): ?>
                        <div><label for="s_ver"><?php echo e(t('contracts.signature_version')); ?></label>
                            <select id="s_ver" name="signature_version_id">
                                <?php foreach ($clmVersions as $v): $fi = $clmFinal[(int)$v['id']] ?? []; ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $fi ? ' data-not-final="1"' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?><?php if ($fi): ?> (<?php echo e(t('contracts.not_final', implode(', ', array_map('t', $fi)))); ?>)<?php endif; ?><?php if ($clmAiOn): ?> - <?php echo e(t(!empty($clmFrPass[(int)$v['id']]) ? 'contracts.fr_opt_ready' : 'contracts.fr_opt_none')); ?><?php endif; ?></option><?php endforeach; ?>
                            </select></div>
                        <?php if ($clmFrReq): ?>
                        <div style="flex-basis:100%;"><label for="s_fo"><?php echo e(t('contracts.fr_override_label')); ?></label><input id="s_fo" name="final_override" maxlength="1000" style="width:100%;"></div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <div style="flex:1; min-width:200px;"><label for="s_note"><?php echo e(t('contracts.note')); ?></label><input id="s_note" name="status_note" maxlength="1000" style="width:100%;"></div>
                        <?php if (in_array('executed', $clmTransitions, true)): ?>
                        <div style="flex-basis:100%;"><label for="s_ex"><?php echo e(t('contracts.exec_reason_label')); ?></label><input id="s_ex" name="exec_reason" maxlength="1000" style="width:100%;">
                            <span class="clm-small"><?php echo e(t('contracts.exec_reason_help')); ?></span></div>
                        <?php endif; ?>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.apply')); ?></button>
                    </form>
                    <?php if ($clmAiOn && in_array('ready_for_signature', $clmTransitions, true) && $clmVersions && empty($clmFrPass[$clmFrNewest])): ?>
                    <p class="clm-banner clm-banner-sign" id="frGateWarn" style="margin:8px 0 0;"><?php echo e(t('contracts.fr_gate_warn', (int)$clmVersions[0]['version_no'])); ?> <?php echo e(t($clmFrReq ? 'contracts.fr_gate_required' : 'contracts.fr_gate_optional')); ?> <a href="#finalReview"><?php echo e(t('contracts.fr_gate_link')); ?></a></p>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:8px 0 0;"><?php echo e(t('contracts.status_help')); ?> <?php echo e(t('contracts.final_help')); ?></p>
                </div>
                <?php endif; ?>

                <?php if ($clmExec && in_array($clm['status'], ContractService::CLOSED, true)): require __DIR__ . '/includes/pages/legal-contract/execution.php'; endif; ?>

                <div class="clm-card" id="versions">
                    <h2><?php echo e(t('contracts.versions')); ?></h2>
                    <?php if (!$clmVersions): ?>
                    <p class="clm-small"><?php echo e(t('contracts.no_versions_yet')); ?></p>
                    <?php else: ?>
                    <table class="vendor-table" style="box-shadow:none; margin-bottom:10px;">
                        <thead><tr>
                            <th><?php echo e(t('contracts.col_version')); ?></th><th><?php echo e(t('contracts.col_file')); ?></th>
                            <th><?php echo e(t('contracts.col_source')); ?></th><th><?php echo e(t('contracts.col_uploaded')); ?></th>
                            <th><?php echo e(t('contracts.col_review')); ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($clmVersions as $v): $vid = (int)$v['id']; ?>
                        <tr data-version="<?php echo (int)$v['version_no']; ?>">
                            <td><strong>v<?php echo (int)$v['version_no']; ?></strong><?php if ((int)$clm['signature_version_id'] === $vid): ?> <span class="clm-pill clm-st-ready_for_signature"><?php echo e(t('contracts.for_signature')); ?></span><?php endif; ?></td>
                            <td><a class="clm-dl" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo $vid; ?>"><?php echo e($v['original_filename']); ?></a>
                                <?php if ($clmOffice && $v['mime_type'] !== ContractService::PDF): ?> <a class="clm-pdf clm-small" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo $vid; ?>&amp;pdf=1" title="<?php echo e(t('contracts.pdf_title')); ?>"><?php echo e(t('contracts.pdf_link')); ?></a><?php endif; ?>
                                <div class="clm-small"><?php echo e($fmtBytes((int)$v['file_size'])); ?> &middot; <span class="clm-mono" title="SHA-256 <?php echo e($v['sha256']); ?>">SHA-256 <?php echo e(substr($v['sha256'], 0, 12)); ?></span></div>
                                <?php if ($v['note'] !== ''): ?><div class="clm-small"><?php echo e($v['note']); ?></div><?php endif; ?></td>
                            <td><?php echo e(t('contracts.source_' . $v['source'])); ?><?php if ($v['based_on_version_id'] && isset($clmById[(int)$v['based_on_version_id']])): ?><div class="clm-small"><?php echo e(t('contracts.based_on', (int)$clmById[(int)$v['based_on_version_id']]['version_no'])); ?></div><?php endif; ?></td>
                            <td><?php echo e($v['uploaded_by_name'] ?: (!empty($v['portal_link_id']) ? t('contracts.portal_uploader', (string)($v['portal_name'] ?: $v['portal_email'])) : '-')); ?><div class="clm-small"><?php echo e(ContractService::localTime($v['uploaded_at'])); ?></div></td>
                            <td>
                                <?php if ($v['silent_count'] === null): ?>
                                <?php elseif ((int)$v['silent_count'] > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_silent', (int)$v['silent_count'])); ?></span>
                                <?php else: ?><span class="clm-pill clm-good"><?php echo e(t('contracts.badge_no_silent')); ?></span><?php endif; ?>
                                <?php if ($clmAgreed && (int)$clmAgreed['version_id'] === (int)$v['id']): ?><span class="clm-pill clm-st-approval clm-agreed-pill"><?php echo e(t('contracts.agreed_pill')); ?></span><?php endif; ?>
                                <?php $clmHidReal = isset($clmAnalysis[(int)$v['id']]['hidden']) ? count(ContractDocx::realHidden($clmAnalysis[(int)$v['id']]['hidden'])) : (int)$v['hidden_count']; ?>
                                <?php if ($clmHidReal > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_hidden', $clmHidReal)); ?></span><?php endif; ?>
                                <?php if ((int)$v['risk_count'] > 0): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_risks', (int)$v['risk_count'])); ?></span><?php endif; ?>
                                <?php $tc = (int)$v['tracked_insertions'] + (int)$v['tracked_deletions'] + (int)$v['tracked_formatting']; if ($tc > 0): ?><span class="clm-pill"><?php echo e(t('contracts.badge_tracked', $tc)); ?></span><?php endif; ?>
                                <?php if ((int)$v['comment_count'] > 0): ?><span class="clm-pill"><?php echo e(t('contracts.badge_comments', (int)$v['comment_count'])); ?></span><?php endif; ?>
                                <?php if ($clmCanUpload && $v !== $clmVersions[0]): ?>
                                <details class="clm-restore"><summary class="clm-small"><?php echo e(t('contracts.restore_link')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-restore-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="restore">
                                        <input type="hidden" name="version_id" value="<?php echo $vid; ?>">
                                        <label class="clm-small"><input type="checkbox" name="confirm_restore" value="1" required> <?php echo e(t('contracts.restore_confirm', (int)$v['version_no'], (int)$clmVersions[0]['version_no'] + 1)); ?></label>
                                        <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.restore_button', (int)$v['version_no'])); ?></button>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php foreach ($clmVersions as $v): $an = $clmAnalysis[(int)$v['id']] ?? []; $sil = $an['silent'] ?? null;
                        $clmHid = ContractDocx::realHidden($an['hidden'] ?? []);
                        $clmPlace = array_values(array_filter($an['hidden'] ?? [], fn($h) => ContractDocx::isSignaturePlaceholder((string)($h['text'] ?? ''))));
                        $hasReview = $sil || !empty($an['returned']) || !empty($an['hidden']) || !empty($an['risks']) || !empty($an['comments']) || !empty($an['authors']) || !empty($an['meta']);
                        if (!$hasReview) continue; ?>
                    <details class="clm-review" id="review-v<?php echo (int)$v['version_no']; ?>"<?php echo ((int)$v['silent_count'] > 0 || $clmHid || !empty($an['returned'])) && $v === $clmVersions[0] ? ' open' : ''; ?>>
                        <summary><?php echo e(t('contracts.review_of', (int)$v['version_no'])); ?></summary>
                        <?php $ret = $an['returned'] ?? null; if ($ret): ?>
                        <div class="clm-banner <?php echo $ret['status'] === 'matched' ? 'clm-banner-ok' : 'clm-banner-err'; ?> clm-returned" data-returned="<?php echo e($ret['status']); ?>">
                            <?php echo e($ret['status'] === 'matched' ? t(!empty($ret['override']) ? 'contracts.returned_override' : 'contracts.returned_matched', (int)$ret['version_no'])
                                       : t('contracts.returned_' . $ret['status'])); ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($sil): ?>
                        <h3><?php echo e(t('contracts.silent_heading', (int)$sil['base_version_no'])); ?></h3>
                        <p class="clm-small"><?php echo e($sil['method'] === 'pdf_text' ? t('contracts.silent_help_pdf') : t('contracts.silent_help')); ?></p>
                        <?php if (!$sil['changes']): ?>
                        <p class="clm-small clm-chain-ok"><?php echo e(t('contracts.silent_none')); ?></p>
                        <?php endif; ?>
                        <?php foreach ($sil['changes'] as $ch): ?>
                        <div class="clm-change">
                            <?php if ($ch['context'] !== ''): ?><div class="ctx"><?php echo e(t('contracts.after_paragraph')); ?> &ldquo;<?php echo e(mb_strimwidth($ch['context'], 0, 120, '...')); ?>&rdquo;</div><?php endif; ?>
                            <strong><?php echo e(t('contracts.change_' . $ch['kind'])); ?>:</strong> <?php echo clmSegs($ch['segs']); ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmHid): ?>
                        <h3><?php echo e(t('contracts.hidden_heading')); ?></h3>
                        <p class="clm-small"><?php echo e(t('contracts.hidden_help')); ?></p>
                        <?php foreach ($clmHid as $hf): ?>
                        <div class="clm-hidden"><strong><?php echo e(t('contracts.hidden_' . $hf['reason'])); ?></strong> (<?php echo e(t('contracts.paragraph_n', (int)$hf['paragraph'])); ?>): &ldquo;<?php echo e($hf['text']); ?>&rdquo;</div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmPlace): ?>
                        <details class="clm-placeholders" id="placeholders-v<?php echo (int)$v['version_no']; ?>">
                            <summary><strong><?php echo e(t('contracts.placeholder_heading', count($clmPlace))); ?></strong></summary>
                            <p class="clm-small"><?php echo e(t('contracts.placeholder_help')); ?></p>
                            <ul class="clm-small clm-mono"><?php foreach ($clmPlace as $hf): ?><li><?php echo e(t('contracts.paragraph_n', (int)$hf['paragraph'])); ?>: <?php echo e($hf['text']); ?></li><?php endforeach; ?></ul>
                        </details>
                        <?php endif; ?>
                        <?php if (!empty($an['risks'])): ?>
                        <h3><?php echo e(t('contracts.risks_heading')); ?></h3>
                        <ul class="clm-small"><?php foreach ($an['risks'] as $rk): ?><li><?php echo e(clmRiskText((string)$rk['code'])); ?><?php if ($rk['detail'] !== ''): ?>: <span class="clm-mono"><?php echo e($rk['detail']); ?></span><?php endif; ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($an['comments'])): ?>
                        <h3><?php echo e(t('contracts.comments_heading')); ?></h3>
                        <p class="clm-small"><?php echo e(t('contracts.comments_help')); ?></p>
                        <ul class="clm-small"><?php foreach ($an['comments'] as $cm): ?><li><strong><?php echo e($cm['author'] ?: '?'); ?></strong>: <?php echo e($cm['text']); ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($an['authors']) || !empty($an['meta'])): ?>
                        <h3><?php echo e(t('contracts.metadata_heading')); ?></h3>
                        <p class="clm-small">
                            <?php if (!empty($an['authors'])): ?><?php echo e(t('contracts.change_authors')); ?>: <?php echo e(implode(', ', $an['authors'])); ?><br><?php endif; ?>
                            <?php foreach (($an['meta'] ?? []) as $mk => $mv): ?><?php echo e($mk); ?>: <?php echo e($mv); ?><br><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                    </details>
                    <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($clmLegalSide && ($clmM365Ready || $clmM365Open || $isAdmin || ($clmCanUpload && $clmM365Docx))): ?>
                    <div id="m365" class="clm-m365">
                        <h2 style="font-size:14px;"><?php echo e(t('contracts.m365_heading')); ?></h2>
                        <?php if ($clmM365Open): $mo = $clmM365Open; $moId = (int)$mo['id']; ?>
                        <div class="clm-m365-out" data-status="<?php echo e($mo['status']); ?>" data-changed="<?php echo ContractSharePoint::changed($mo) ? '1' : '0'; ?>">
                            <p style="margin:0 0 6px;"><strong><?php echo e(t('contracts.m365_out', (int)$mo['version_no'], (string)($mo['sent_by_name'] ?: $mo['sent_by_username'] ?: '-'), ContractService::localTime($mo['sent_at']))); ?></strong></p>
                            <?php if ($mo['status'] === 'missing'): ?>
                            <p class="clm-small" id="m365Missing"><?php echo e(t('contracts.m365_missing')); ?></p>
                            <?php else: ?>
                            <p style="margin:0 0 8px;"><a class="clm-btn" id="m365Open" href="<?php echo e($mo['web_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(t('contracts.m365_open')); ?></a>
                                <span class="clm-small" style="margin-left:8px;"><?php echo e($mo['file_name']); ?></span></p>
                            <p class="clm-small" id="m365State"><?php echo e(ContractSharePoint::changed($mo)
                                ? t('contracts.m365_changed', ContractService::localTime($mo['remote_modified_at']), (string)($mo['remote_modified_by'] ?: '-'))
                                : t('contracts.m365_unchanged')); ?><?php if (!empty($mo['check_error'])): ?> <span class="clm-warn"><?php echo e(t((string)$mo['check_error'])); ?></span><?php endif; ?>
                                <?php if ($mo['last_checked_at']): ?> <?php echo e(t('contracts.m365_checked_at', ContractService::localTime($mo['last_checked_at']))); ?><?php endif; ?></p>
                            <?php endif; ?>
                            <?php if ($clmCanUpload): ?>
                            <div class="clm-row" style="gap:8px; align-items:center;">
                                <?php if ($mo['status'] === 'open' && $clmM365Ready): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Return" data-disable-on-submit>
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_return"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.m365_return_btn')); ?></button>
                                </form>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Refresh">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_refresh"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.m365_refresh_btn')); ?></button>
                                </form>
                                <?php endif; ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Close" class="clm-small" style="display:flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_close"><input type="hidden" name="link_id" value="<?php echo $moId; ?>">
                                    <label><input type="checkbox" name="confirm_close" value="1" required> <?php echo e(t('contracts.m365_confirm_close')); ?></label>
                                    <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.m365_close_btn')); ?></button>
                                </form>
                            </div>
                            <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.m365_return_help')); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php elseif (!$clmM365Ready): ?>
                        <p class="clm-small" id="m365Setup"><?php echo e(t('contracts.m365_not_set_up')); ?><?php if ($isAdmin): ?> <a href="legal-clm-settings.php"><?php echo e(t('contracts.cs_link')); ?></a><?php endif; ?></p>
                        <?php if ($clmCanUpload && $clmM365Docx) echo $clmReviewByHand(false); ?>
                        <?php elseif ($clmCanUpload && $clmM365Docx): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="m365Send" class="clm-row" data-disable-on-submit style="align-items:flex-end;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="m365_send">
                            <div><label for="m365Ver"><?php echo e(t('contracts.m365_version')); ?></label><select id="m365Ver" name="version_id">
                                <?php foreach ($clmM365Docx as $v): ?><option value="<?php echo (int)$v['id']; ?>">v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                            </select></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.m365_send_btn')); ?></button>
                        </form>
                        <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.m365_send_help')); ?></p>
                        <?php echo $clmReviewByHand(true); ?>
                        <?php elseif ($clmCanUpload): ?>
                        <p class="clm-small"><?php echo e(t('contracts.m365_need_word')); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($clmCanUpload): ?>
                    <?php if ($clmM365Open && $clmM365Open['status'] === 'open'): ?><p class="clm-banner" id="m365UploadWarn" style="margin-top:14px; background:#fffbeb; border-color:#fcd34d; color:#92400e;"><?php echo e(t('contracts.m365_upload_warn', (int)$clmM365Open['version_no'])); ?></p><?php endif; ?>
                    <form method="post" enctype="multipart/form-data" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:14px;" id="uploadForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="upload">
                        <h2 style="font-size:14px;"><?php echo e(t('contracts.upload_heading')); ?></h2>
                        <div class="clm-row">
                            <div><label for="u_file"><?php echo e(t('contracts.f_file')); ?></label><input id="u_file" type="file" name="contract_file" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required></div>
                            <div><label for="u_src"><?php echo e(t('contracts.f_source')); ?></label><select id="u_src" name="source">
                                <option value="internal"><?php echo e(t('contracts.source_internal')); ?></option>
                                <option value="counterparty"><?php echo e(t('contracts.source_counterparty')); ?></option>
                            </select></div>
                            <?php if ($clmVersions): ?>
                            <div><label for="u_base"><?php echo e(t('contracts.f_based_on')); ?></label><select id="u_base" name="based_on_version_id">
                                <option value=""><?php echo e(t('contracts.f_based_on_auto')); ?></option>
                                <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>">v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                            </select></div>
                            <?php endif; ?>
                            <div style="flex:1; min-width:180px;"><label for="u_note"><?php echo e(t('contracts.note')); ?></label><input id="u_note" name="version_note" maxlength="1000" style="width:100%;"></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.upload_btn')); ?></button>
                        </div>
                        <p class="clm-small" style="margin:8px 0 0;"><?php echo e(t('contracts.upload_help')); ?></p>
                    </form>
                    <?php endif; ?>
                </div>


                <?php if ($clmCanResolve && ($clmRev['groups'] || $clmRevSilent)): $lv = (int)$clmLatest['version_no']; ?>
                <div class="clm-card" id="theirChanges">
                    <h2><?php echo e(t('contracts.resolve_heading', $lv)); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.resolve_help')); ?></p>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="resolveForm" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="resolve">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmLatest['id']; ?>">
                        <?php if ($clmRev['groups']): ?>
                        <h3 style="margin:10px 0 6px; font-size:14px;"><?php echo e(t('contracts.resolve_tracked', count($clmRev['groups']))); ?></h3>
                        <?php foreach ($clmRev['groups'] as $gi => $g): ?>
                        <div class="clm-sug clm-rev" data-revision="<?php echo (int)$gi; ?>" data-kind="<?php echo e($g['kind']); ?>">
                            <div class="clm-small"><strong><?php echo e(t('contracts.rev_' . $g['kind'])); ?></strong> - <?php echo e($g['author'] ?: '?'); ?> <?php echo e($g['date']); ?></div>
                            <?php if ($g['paragraph'] !== ''): ?><div class="clm-small" style="color:#6b7280;">&ldquo;<?php echo e(mb_strimwidth($g['paragraph'], 0, 220, '...')); ?>&rdquo;</div><?php endif; ?>
                            <div class="clm-change" style="border-left-color:#cbd5e1; background:#f8fafc;"><?php if ($g['removed'] !== ''): ?><del><?php echo e($g['removed']); ?></del> <?php endif; ?><?php if ($g['added'] !== ''): ?><ins><?php echo e($g['added']); ?></ins><?php endif; ?></div>
                            <label><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="accept"> <?php echo e(t('contracts.rev_accept')); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="reject"> <?php echo e(t('contracts.rev_reject')); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="propose"> <?php echo e(t('contracts.rev_propose')); ?></label>
                            <label style="margin-left:12px;"><input type="radio" name="decision[<?php echo (int)$gi; ?>]" value="" checked> <?php echo e(t('contracts.rev_leave')); ?></label>
                            <div class="clm-propose">
                                <label for="proposal_<?php echo (int)$gi; ?>" class="clm-small"><?php echo e(t('contracts.propose_label')); ?></label>
                                <textarea id="proposal_<?php echo (int)$gi; ?>" name="proposal[<?php echo (int)$gi; ?>]" rows="2" maxlength="4000"><?php echo e($g['added'] !== '' ? $g['added'] : $g['removed']); ?></textarea>
                                <div class="clm-small"><?php echo e(t('contracts.propose_help')); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($clmRev['other']): ?><p class="clm-small" id="revOther"><?php echo e(t('contracts.resolve_other', (int)$clmRev['other'])); ?></p><?php endif; ?>
                        <?php if ($clmRevSilent): ?>
                        <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.resolve_silent', count($clmRevSilent))); ?></h3>
                        <?php foreach ($clmRevSilent as $si => $ch): $rv = ContractService::revertEdit($ch); ?>
                        <div class="clm-sug clm-silent" data-silent="<?php echo (int)$si; ?>" data-revertable="<?php echo $rv ? '1' : '0'; ?>">
                            <div class="clm-change"><strong><?php echo e(t('contracts.change_' . $ch['kind'])); ?>:</strong> <?php echo clmSegs($ch['segs']); ?></div>
                            <?php if (!empty($ch['ours_rejected'])): ?><div class="clm-small clm-ours-rejected"><?php echo e(t('contracts.silent_ours_rejected')); ?></div><?php endif; ?>
                            <?php if ($rv): ?>
                            <label><input type="checkbox" name="revert[]" value="<?php echo (int)$si; ?>"> <?php echo e(t('contracts.revert_label')); ?></label>
                            <?php else: ?><span class="clm-small"><?php echo e(t('contracts.revert_unavailable')); ?></span><?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="clm-row" style="margin-top:10px; gap:8px;">
                            <button type="submit" class="clm-btn" id="resolveSubmit"><?php echo e(t('contracts.resolve_submit')); ?></button>
                            <?php if ($clmRev['groups']): ?>
                            <button type="submit" class="clm-btn clm-btn-outline" name="all" value="accept" id="resolveAcceptAll"><?php echo e(t('contracts.resolve_accept_all')); ?></button>
                            <button type="submit" class="clm-btn clm-btn-outline" name="all" value="reject" id="resolveRejectAll"><?php echo e(t('contracts.resolve_reject_all')); ?></button>
                            <?php endif; ?>
                        </div>
                        <p class="clm-small"><?php echo e(t('contracts.resolve_after')); ?></p>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($clmVersions): $cvRow = $clmById[$clmCv]; $cvWord = $cvRow['mime_type'] !== ContractService::PDF;
                    $cvInternal = count(array_filter($clmComments, fn($x) => $x['visibility'] === 'internal')); ?>
                <?php if ($clmSigShow): ?>
                <div class="clm-card" id="signatures">
                    <h2><?php echo e(t('contracts.sign_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.sign_help')); ?></p>
                    <?php $clmCertDefault = ContractSignatureService::certificateMode(['certificate_mode' => null]); $clmCertOwn = (string)($clm['certificate_mode'] ?? ''); ?>
                    <?php if ($clmSigCan && !in_array($clm['status'], ContractService::CLOSED, true)): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="certModeForm" class="clm-small" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:0 0 10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="cert_mode">
                        <label for="certificate_mode" style="margin:0;"><?php echo e(t('contracts.cert_mode_label')); ?></label>
                        <select name="certificate_mode" id="certificate_mode">
                            <option value=""<?php echo $clmCertOwn === '' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_default', t('contracts.cert_mode_' . $clmCertDefault))); ?></option>
                            <option value="attached"<?php echo $clmCertOwn === 'attached' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_attached')); ?></option>
                            <option value="separate"<?php echo $clmCertOwn === 'separate' ? ' selected' : ''; ?>><?php echo e(t('contracts.cert_mode_separate')); ?></option>
                        </select>
                        <button type="submit" class="clm-btn clm-btn-outline" id="certModeSave"><?php echo e(t('contracts.cert_mode_save')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($clmSigNew): ?>
                    <div class="clm-banner" id="signNewLinks" style="background:#ecfdf5; border-color:#10b981; color:#065f46;">
                        <div><?php echo e(t('contracts.sign_new_links')); ?></div>
                        <?php foreach ($clmSigNew as $i => $sn): ?>
                        <label style="display:block; font-size:12px; margin-top:6px;" for="signNewUrl<?php echo (int)$i; ?>"><?php echo e($sn['name'] . ' <' . $sn['email'] . '>'); ?><?php if (!$sn['emailed']): ?> <strong><?php echo e(t('contracts.sign_not_emailed')); ?></strong><?php endif; ?></label>
                        <input type="text" readonly class="clm-sign-new-url" id="signNewUrl<?php echo (int)$i; ?>" data-email="<?php echo e($sn['email']); ?>" value="<?php echo e($sn['url']); ?>" style="width:100%; font-family:monospace; font-size:12px;">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php foreach ($clmSigRequests as $sr): ?>
                    <div class="clm-sign-request" data-sign-request="<?php echo (int)$sr['id']; ?>" data-state="<?php echo e($sr['state']); ?>" style="border-top:1px solid #eee; padding:10px 0;">
                        <?php if ($sr['method'] === 'external'): $extSvc = ContractSignatureService::EXTERNAL_SERVICES[$sr['external_service']] ?? 'other';
                            $extName = in_array($extSvc, ['wet_ink', 'other'], true) ? t('contracts.ext_service_' . $extSvc) : $extSvc; ?>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;" class="clm-sign-external" data-service="<?php echo e($sr['external_service']); ?>">
                            <span class="clm-pill clm-sign-state"><?php echo e(t('contracts.ext_state', $extName)); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.ext_line', (string)$sr['external_signed_on'], (string)$sr['external_signers'], (string)($sr['created_by_name'] ?? '-'), ContractService::localTime($sr['created_at']))); ?></span>
                        </div>
                        <?php if ($sr['external_ref'] !== ''): ?><div class="clm-small"><?php echo e(t('contracts.ext_ref', (string)$sr['external_ref'])); ?></div><?php endif; ?>
                        <?php $extChk = json_decode((string)$sr['external_check'], true) ?: []; ?>
                        <div class="clm-banner clm-ext-verdict <?php echo in_array($sr['external_verdict'], ['valid'], true) ? 'clm-banner-ok' : ($sr['external_verdict'] === 'valid_untrusted' ? 'clm-banner-sign' : 'clm-banner-err'); ?>" data-verdict="<?php echo e($sr['external_verdict']); ?>" style="margin:6px 0;">
                            <strong><?php echo e(t('contracts.ext_verdict_' . ($sr['external_verdict'] !== '' ? $sr['external_verdict'] : 'none'))); ?></strong>
                            <?php foreach (($extChk['signatures'] ?? []) as $g): ?><div class="clm-small clm-ext-sig"><?php echo e(clmSigLine($g)); ?></div><?php endforeach; ?>
                            <?php if (!empty($extChk['envelope_id'])): ?><div class="clm-small"><?php echo e(t('contracts.ext_envelope', (string)$extChk['envelope_id'])); ?></div><?php endif; ?>
                            <?php if ($sr['external_override'] !== ''): ?><div class="clm-small clm-ext-override"><?php echo e(t('contracts.ext_override_shown', (string)$sr['external_override'])); ?></div><?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                            <span class="clm-pill clm-sign-state"><?php echo e(t('contracts.sign_state_' . $sr['state'])); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.sign_request_line', (int)$sr['version_no'], (int)$sr['document_pages'], (string)($sr['created_by_name'] ?? '-'), ContractService::localTime($sr['created_at']))); ?></span>
                            <span class="clm-small"><?php echo e(t($sr['signing_order'] === 'sequential' ? 'contracts.sign_order_sequential' : 'contracts.sign_order_parallel')); ?></span>
                        </div>
                        <div class="clm-small" style="font-family:monospace;">SHA-256 <?php echo e($sr['document_sha256']); ?></div>
                        <?php endif; ?>
                        <?php if ($sr['method'] !== 'external'): ?>
                        <?php if ($sr['state'] === 'out'): ?><div class="clm-small"><?php echo e(t('contracts.sign_expires', ContractService::localTime($sr['expires_at']))); ?></div><?php endif; ?>
                        <?php if ($sr['state'] === 'voided'): ?><div class="clm-small"><?php echo e(t('contracts.sign_void_reason', (string)$sr['void_reason'])); ?></div><?php endif; ?>
                        <?php if ($sr['seal_error'] && $sr['state'] === 'out'): ?><div class="clm-banner" style="margin:8px 0;"><?php echo e(t('contracts.sign_seal_failed_help')); ?></div><?php endif; ?>
                        <table class="vendor-table" style="box-shadow:none; margin:8px 0;">
                            <thead><tr><th>#</th><th><?php echo e(t('contracts.sign_col_signer')); ?></th><th><?php echo e(t('contracts.sign_col_step')); ?></th><th><?php echo e(t('contracts.sign_col_when')); ?></th><th></th></tr></thead>
                            <tbody>
                            <?php $srPlace = $sr['method'] === 'fairtprm' ? $clmSigSvc->placementsSummary($sr) : []; ?>
                            <?php foreach ($sr['signers'] as $sg): ?>
                            <tr data-signer="<?php echo (int)$sg['id']; ?>" data-step="<?php echo e($sg['step']); ?>">
                                <td><?php echo (int)$sg['sign_order']; ?></td>
                                <td><?php echo e($sg['name']); ?> &lt;<?php echo e($sg['email']); ?>&gt;
                                    <div class="clm-small clm-sign-place"><?php echo e(!empty($srPlace[(int)$sg['id']]) ? t('contracts.sign_places_pages', implode(', ', $srPlace[(int)$sg['id']])) : t('contracts.sign_places_page')); ?></div>
                                    <div class="clm-small"><?php echo e(trim(($sg['title'] !== '' ? $sg['title'] . ', ' : '') . $sg['company'], ', ')); ?> <?php echo e(t($sg['party'] === 'ours' ? 'contracts.sign_party_ours' : 'contracts.sign_party_theirs')); ?></div></td>
                                <td><span class="clm-pill"><?php echo e(t('contracts.sign_step_' . $sg['step'])); ?></span>
                                    <?php if ($sg['step'] === 'signed'): ?><div class="clm-small"><?php echo e(t('contracts.sign_as', (string)$sg['signed_name'])); ?></div><?php endif; ?>
                                    <?php if ($sg['step'] === 'declined' && isset($clmSigReasons[(int)$sg['id']])): ?><div class="clm-small clm-sign-reason" style="white-space:pre-wrap;"><?php echo e($clmSigReasons[(int)$sg['id']]); ?></div><?php endif; ?></td>
                                <td class="clm-small"><?php echo e(ContractService::localTime($sg['signed_at'] ?? $sg['declined_at'] ?? $sg['viewed_at'] ?? $sg['consent_at'] ?? $sg['verified_at'] ?? $sg['invited_at'] ?? null)); ?></td>
                                <td><?php if ($clmSigCan && $sr['state'] === 'out' && in_array($sg['step'], ['invited', 'opened', 'verified', 'consented', 'viewed', 'locked'], true)): ?>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="sign_resend">
                                        <input type="hidden" name="signer_id" value="<?php echo (int)$sg['id']; ?>">
                                        <button type="submit" class="clm-btn clm-btn-outline clm-sign-resend" style="padding:3px 10px;"><?php echo e(t('contracts.sign_resend')); ?></button>
                                    </form><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                            <?php if ($sr['method'] !== 'external'): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-doc" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=document"><?php echo e(t('contracts.sign_download_document')); ?></a>
                            <?php endif; ?>
                            <?php if ((int)$sr['has_executed']): ?>
                            <a class="clm-btn clm-sign-executed" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=executed"><?php echo e(t('contracts.sign_download_executed')); ?></a>
                            <span class="clm-small" style="font-family:monospace;">SHA-256 <?php echo e((string)$sr['executed_sha256']); ?></span>
                            <?php if ((int)($sr['has_certificate'] ?? 0)): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-certificate" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_request=<?php echo (int)$sr['id']; ?>&amp;which=certificate"><?php echo e(t('contracts.sign_download_certificate')); ?></a>
                            <?php endif; ?>
                            <?php if ($sr['vendor_document_id'] !== null && !empty($clm['vendor_request_id'])): ?>
                            <a class="clm-btn clm-btn-outline clm-sign-filed" href="vendor-onboarding.php?id=<?php echo (int)$clm['vendor_request_id']; ?>&amp;tab=documents"><?php echo e(t('contracts.sign_filed_link')); ?></a>
                            <?php elseif ($clmSigCan && $sr['state'] === 'completed' && !empty($clm['vendor_request_id'])): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_file_vendor">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" id="signFileVendor"><?php echo e(t('contracts.sign_file_btn')); ?></button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($clmSigCan && $sr['state'] === 'out' && $sr['all_signed']): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_finalize">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <button type="submit" class="clm-btn" id="signFinalize"><?php echo e(t('contracts.sign_finalize')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($clmSigCan && $sr['state'] === 'out'): ?>
                        <details style="margin-top:8px;" class="clm-sign-void">
                            <summary style="cursor:pointer; font-size:13px;"><?php echo e(t('contracts.sign_void')); ?></summary>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sign-void-form">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="sign_void">
                                <input type="hidden" name="request_id" value="<?php echo (int)$sr['id']; ?>">
                                <label for="void_reason_<?php echo (int)$sr['id']; ?>"><?php echo e(t('contracts.sign_void_label')); ?></label>
                                <input id="void_reason_<?php echo (int)$sr['id']; ?>" name="reason" maxlength="1000" required style="width:100%;">
                                <button type="submit" class="clm-btn clm-btn-outline" style="margin-top:6px;"><?php echo e(t('contracts.sign_void_btn')); ?></button>
                            </form>
                        </details>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($clmSigCan && $clmSigBlock === ''): ?>
                    <?php $clmDesign = $clmSigSvc->designer($clm); ?>
                    <?php if ($clmDesign): ?>
                    <details id="signDesign" class="clm-sd"<?php echo $clmDesign['fields'] ? '' : ' open'; ?> style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.sd_heading')); ?>
                            <span class="clm-small" id="sdCount"><?php echo e(t('contracts.sd_count', count($clmDesign['fields']))); ?></span></summary>
                        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.sd_help')); ?></p>
                        <div class="clm-sd-bar" id="sdBar">
                            <label for="sdSigner"><?php echo e(t('contracts.sd_for')); ?></label>
                            <select id="sdSigner">
                                <?php for ($n = 1; $n <= 6; $n++): ?><option value="<?php echo $n; ?>"><?php echo e(t('contracts.sd_signer', $n)); ?></option><?php endfor; ?>
                            </select>
                            <span class="clm-sd-palette" id="sdPalette" role="group" aria-label="<?php echo e(t('contracts.sd_palette')); ?>">
                                <?php foreach (ContractSignSpots::KINDS as $k): ?>
                                <button type="button" class="clm-sd-tool" data-kind="<?php echo e($k); ?>" title="<?php echo e(t('contracts.sd_tool_help')); ?>"><?php echo e(t('contracts.sd_kind_' . $k)); ?></button>
                                <?php endforeach; ?>
                            </span>
                        </div>
                        <div class="clm-sd-legend clm-small"><span class="clm-sd-swatch clm-sd-tagsw"></span> <?php echo e(t('contracts.sd_tags_legend')); ?></div>
                        <div class="clm-sd-pages" id="sdPages"
                             data-src="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;sign_page="
                             data-design="<?php echo e(json_encode($clmDesign)); ?>"
                             data-labels="<?php echo e(json_encode([
                                 'signers' => array_map(fn($n) => t('contracts.sd_signer', $n), range(1, 6)),
                                 'kinds' => array_combine(ContractSignSpots::KINDS, array_map(fn($k) => t('contracts.sd_kind_' . $k), ContractSignSpots::KINDS)),
                                 'remove' => t('contracts.sd_remove'), 'page' => t('contracts.sd_page', '{n}'), 'count' => t('contracts.sd_count', '{n}'),
                                 'unsaved' => t('contracts.sd_unsaved'), 'tag' => t('contracts.sd_tag'), 'field' => t('contracts.sd_field_label', '{kind}', '{signer}'),
                             ], JSON_UNESCAPED_UNICODE)); ?>"></div>
                        <noscript><p class="clm-small"><?php echo e(t('contracts.sd_noscript')); ?></p></noscript>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="sdForm" class="clm-sd-save">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_layout_save">
                            <input type="hidden" name="layout" id="sdLayout" value="<?php echo e(json_encode($clmDesign['fields'])); ?>">
                            <button type="submit" class="clm-btn" id="sdSave"><?php echo e(t('contracts.sd_save')); ?></button>
                            <button type="button" class="clm-btn clm-btn-outline" id="sdClear"><?php echo e(t('contracts.sd_clear')); ?></button>
                            <span class="clm-small" id="sdState" aria-live="polite"></span>
                        </form>
                    </details>
                    <?php endif; ?>
                    <details id="signSend" open style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.sign_send_heading', $clmSigVersion ? (int)$clmSigVersion['version_no'] : 0)); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="signForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_create">
                            <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.sign_signers_help')); ?></p>
                            <table class="vendor-table clm-sign-rows" style="box-shadow:none;">
                                <thead><tr><th>#</th><th><?php echo e(t('contracts.sign_f_name')); ?></th><th><?php echo e(t('contracts.sign_f_email')); ?></th><th><?php echo e(t('contracts.sign_f_title')); ?></th><th><?php echo e(t('contracts.sign_f_company')); ?></th><th><?php echo e(t('contracts.sign_f_party')); ?></th></tr></thead>
                                <tbody>
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                <tr>
                                    <td><?php echo $i + 1; ?></td>
                                    <td><input name="signers[<?php echo $i; ?>][name]" id="s_name_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_name')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][email]" id="s_email_<?php echo $i; ?>" type="email" maxlength="254" aria-label="<?php echo e(t('contracts.sign_f_email')); ?> <?php echo $i + 1; ?>"<?php echo $i === 0 ? ' required' : ''; ?>></td>
                                    <td><input name="signers[<?php echo $i; ?>][title]" id="s_title_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_title')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><input name="signers[<?php echo $i; ?>][company]" id="s_company_<?php echo $i; ?>" maxlength="200" aria-label="<?php echo e(t('contracts.sign_f_company')); ?> <?php echo $i + 1; ?>"></td>
                                    <td><select name="signers[<?php echo $i; ?>][party]" id="s_party_<?php echo $i; ?>" aria-label="<?php echo e(t('contracts.sign_f_party')); ?> <?php echo $i + 1; ?>">
                                        <option value="theirs"><?php echo e(t('contracts.sign_party_theirs')); ?></option>
                                        <option value="ours"><?php echo e(t('contracts.sign_party_ours')); ?></option>
                                    </select></td>
                                </tr>
                                <?php endfor; ?>
                                </tbody>
                            </table>
                            <div class="clm-grid">
                                <div><label for="sign_days"><?php echo e(t('contracts.sign_f_days')); ?></label><input id="sign_days" name="days" type="number" min="<?php echo ContractSignatureService::MIN_DAYS; ?>" max="<?php echo ContractSignatureService::MAX_DAYS; ?>" value="<?php echo ContractSignatureService::DEFAULT_DAYS; ?>" required></div>
                                <div><label style="font-weight:normal; margin-top:24px;"><input type="checkbox" name="sequential" value="1" id="sign_sequential"> <?php echo e(t('contracts.sign_f_sequential')); ?></label></div>
                                <div class="wide"><label for="sign_msg"><?php echo e(t('contracts.sign_f_message')); ?></label><textarea id="sign_msg" name="message" rows="3" maxlength="<?php echo ContractSignatureService::MESSAGE_MAX; ?>"></textarea></div>
                            </div>
                            <?php $clmSpots = $clmSigSvc->previewSpots($clm); ?>
                            <div id="signSpots" class="clm-sign-spots" data-groups="<?php echo count($clmSpots); ?>" style="margin-top:10px;">
                                <strong style="font-size:13px;"><?php echo e(t('contracts.spots_heading')); ?></strong>
                                <?php if (!$clmSpots): ?>
                                <p class="clm-small" id="signSpotsNone"><?php echo e(t('contracts.spots_none')); ?></p>
                                <?php else: ?>
                                <p class="clm-small"><?php echo e(t('contracts.spots_help')); ?></p>
                                <table class="vendor-table" style="box-shadow:none;">
                                    <thead><tr><th><?php echo e(t('contracts.spots_col_group')); ?></th><th><?php echo e(t('contracts.spots_col_where')); ?></th><th><?php echo e(t('contracts.spots_col_signer')); ?></th></tr></thead>
                                    <tbody>
                                    <?php foreach ($clmSpots as $gk => $g): ?>
                                    <tr data-spot-group="<?php echo e($gk); ?>">
                                        <td><?php echo e($g['party'] === 'ours' ? t('contracts.spots_ours') : ($g['party'] === 'theirs' ? t('contracts.spots_theirs') : ($g['index'] !== null ? t('contracts.spots_numbered', (int)$g['index']) : $gk))); ?>
                                            <div class="clm-small"><?php echo e(implode(', ', array_map(fn($k) => t('contracts.spot_kind_' . $k), $g['kinds']))); ?></div></td>
                                        <td class="clm-small"><?php echo e(t('contracts.spots_where', (int)$g['spots'], implode(', ', $g['pages']))); ?></td>
                                        <td><select name="spot_map[<?php echo e($gk); ?>]" aria-label="<?php echo e(t('contracts.spots_col_signer')); ?>">
                                            <option value="auto"><?php echo e(t('contracts.spots_auto')); ?></option>
                                            <?php for ($n = 1; $n <= ContractSignatureService::MAX_SIGNERS; $n++): ?><option value="<?php echo $n; ?>"><?php echo e(t('contracts.spots_signer_n', $n)); ?></option><?php endfor; ?>
                                            <option value="none"><?php echo e(t('contracts.spots_leave')); ?></option>
                                        </select></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <p class="clm-small"><?php echo e(t('contracts.spots_fallback')); ?></p>
                                <?php endif; ?>
                            </div>
                            <p class="clm-small" style="margin:8px 0;"><?php echo e(t('contracts.sign_send_help')); ?></p>
                            <button type="submit" class="clm-btn" id="signSubmit"><?php echo e(t('contracts.sign_send_btn')); ?></button>
                        </form>
                    </details>
                    <?php elseif (!$clmSigRequests || $clm['status'] === 'ready_for_signature'): ?>
                    <p class="clm-small" id="signBlocked" data-key="<?php echo e($clmSigBlock); ?>"><?php echo e(t($clmSigBlock === 'contracts.err_sign_open' ? 'contracts.sign_one_open' : ($clmSigBlock === 'contracts.err_denied' ? 'contracts.sign_legal_only' : $clmSigBlock))); ?></p>
                    <?php endif; ?>
                    <?php if ($clmExtCan): ?>
                    <details id="signExternal" style="margin-top:12px;"<?php echo $clmExtCheck ? ' open' : ''; ?>>
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.ext_heading')); ?></summary>
                        <p class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.ext_help')); ?></p>
                        <?php if ($clmExtCheck): $xc = $clmExtCheck['check']; ?>
                        <div class="clm-banner clm-banner-err" id="extCheck" data-verdict="<?php echo e($xc['verdict']); ?>">
                            <strong><?php echo e(t('contracts.ext_check_failed', (string)$clmExtCheck['file'], t('contracts.ext_verdict_' . $xc['verdict']))); ?></strong>
                            <?php foreach ($xc['signatures'] as $g): ?><div class="clm-small clm-ext-sig"><?php echo e(clmSigLine($g)); ?></div><?php endforeach; ?>
                            <?php if (in_array('envelope', $clmExtCheck['issues'], true)): ?><div class="clm-small" id="extEnvelopeMismatch"><?php echo e(t('contracts.ext_envelope_mismatch', (string)$xc['envelope_id'], (string)($clmExtForm['reference'] ?? ''))); ?></div><?php endif; ?>
                            <div style="margin-top:6px;"><?php echo e(t('contracts.ext_check_next')); ?></div>
                        </div>
                        <?php endif; ?>
                        <form method="post" enctype="multipart/form-data" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="extForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="sign_external">
                            <div class="clm-row">
                                <div><label for="ext_service"><?php echo e(t('contracts.ext_service')); ?></label>
                                    <select id="ext_service" name="ext_service" required>
                                        <?php foreach (ContractSignatureService::EXTERNAL_SERVICES as $k => $nm): ?>
                                        <option value="<?php echo e($k); ?>"<?php echo ($clmExtForm['service'] ?? '') === $k ? ' selected' : ''; ?>><?php echo e(in_array($nm, ['wet_ink', 'other'], true) ? t('contracts.ext_service_' . $nm) : $nm); ?></option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <div><label for="ext_reference"><?php echo e(t('contracts.ext_reference')); ?></label><input id="ext_reference" name="ext_reference" maxlength="200" value="<?php echo e((string)($clmExtForm['reference'] ?? '')); ?>" placeholder="<?php echo e(t('contracts.ext_reference_ph')); ?>"></div>
                                <div><label for="ext_signed_on"><?php echo e(t('contracts.ext_signed_on')); ?></label><input type="date" id="ext_signed_on" name="ext_signed_on" required max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e((string)($clmExtForm['signed_on'] ?? date('Y-m-d'))); ?>"></div>
                            </div>
                            <label for="ext_signers"><?php echo e(t('contracts.ext_signers')); ?></label>
                            <input id="ext_signers" name="ext_signers" maxlength="1000" required style="width:100%;" placeholder="<?php echo e(t('contracts.ext_signers_ph')); ?>" value="<?php echo e((string)($clmExtForm['signers'] ?? '')); ?>">
                            <label for="ext_file"><?php echo e(t('contracts.ext_file')); ?></label>
                            <input type="file" id="ext_file" name="executed_file" accept="application/pdf,.pdf" required>
                            <label for="ext_note"><?php echo e(t('contracts.note')); ?></label>
                            <input id="ext_note" name="ext_note" maxlength="2000" style="width:100%;" value="<?php echo e((string)($clmExtForm['note'] ?? '')); ?>">
                            <?php if ($clmExtCheck): ?>
                            <label for="ext_override"><?php echo e(t('contracts.ext_override')); ?></label>
                            <textarea id="ext_override" name="ext_override" maxlength="1000" rows="2" style="width:100%;"></textarea>
                            <?php endif; ?>
                            <button type="submit" class="clm-btn" id="extSubmit" style="margin-top:8px;"><?php echo e(t('contracts.ext_submit')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="clm-card" id="portal">
                    <h2><?php echo e(t('contracts.portal_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.portal_help')); ?></p>
                    <?php if ($clmM365Open && $clmM365Open['status'] === 'open'): ?><p class="clm-banner" id="m365PortalWarn" style="background:#fffbeb; border-color:#fcd34d; color:#92400e;"><?php echo e(t('contracts.m365_portal_warn', (int)$clmM365Open['version_no'])); ?></p><?php endif; ?>
                    <?php if ($clmPortalNew): ?>
                    <div class="clm-banner" id="portalNewLink" data-link="<?php echo (int)$clmPortalNew['id']; ?>" style="background:#ecfdf5; border-color:#10b981; color:#065f46;">
                        <div><?php echo e(t(!empty($clmPortalNew['revealed']) ? 'contracts.portal_reveal_copy' : ($clmPortalNew['emailed'] ? 'contracts.portal_new_emailed' : 'contracts.portal_new_copy'))); ?></div>
                        <input type="text" readonly id="portalNewUrl" value="<?php echo e($clmPortalNew['url']); ?>" style="width:100%; margin-top:6px; font-family:monospace; font-size:12px;" aria-label="<?php echo e(t('contracts.portal_link_label')); ?>">
                    </div>
                    <?php endif; ?>
                    <?php if ($clmPortalMsgs): ?>
                    <h3 style="font-size:14px; margin:14px 0 6px;"><?php echo e(t('contracts.portal_msgs_heading')); ?></h3>
                    <ul class="clm-portal-msgs" style="list-style:none; padding:0; margin:0;">
                        <?php foreach ($clmPortalMsgs as $pm): ?>
                        <li class="clm-portal-msg" data-portal-msg="<?php echo (int)$pm['id']; ?>" data-kind="<?php echo e($pm['kind']); ?>" style="border-top:1px solid #eee; padding:8px 0; font-size:13px;">
                            <strong><?php echo e($pm['recipient_name'] ?: $pm['recipient_email']); ?></strong>
                            <span class="clm-small"><?php echo e(ContractService::localTime($pm['created_at'])); ?></span>
                            <?php if ($pm['kind'] === 'agreed'): ?><span class="clm-pill clm-st-approval"><?php echo e(t('contracts.portal_agreed_pill', (int)$pm['version_no'])); ?></span><?php endif; ?>
                            <?php if ($pm['body'] !== ''): ?><div style="white-space:pre-wrap; margin-top:4px;"><?php echo e($pm['body']); ?></div><?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php if ($clmPortalLinks): ?>
                    <table class="vendor-table" style="box-shadow:none; margin:12px 0;">
                        <thead><tr><th><?php echo e(t('contracts.portal_col_to')); ?></th><th><?php echo e(t('contracts.col_version')); ?></th><th><?php echo e(t('contracts.portal_col_state')); ?></th><th><?php echo e(t('contracts.portal_col_activity')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($clmPortalLinks as $pl): ?>
                        <tr data-portal-link="<?php echo (int)$pl['id']; ?>" data-state="<?php echo e($pl['state']); ?>">
                            <td><?php echo e($pl['recipient_name'] !== '' ? $pl['recipient_name'] . ' <' . $pl['recipient_email'] . '>' : $pl['recipient_email']); ?>
                                <div class="clm-small"><?php echo e(t('contracts.portal_sent_by', (string)($pl['created_by_name'] ?? '-'), ContractService::localTime($pl['created_at']))); ?></div></td>
                            <td>v<?php echo (int)$pl['version_no']; ?><?php if (!(int)$pl['allow_upload']): ?><div class="clm-small"><?php echo e(t('contracts.portal_no_upload')); ?></div><?php endif; ?></td>
                            <td><span class="clm-pill"><?php echo e(t('contracts.portal_state_' . $pl['state'])); ?></span>
                                <div class="clm-small"><?php echo e(t('contracts.portal_expires', ContractService::localTime($pl['expires_at']))); ?></div></td>
                            <td class="clm-small"><?php echo e(t('contracts.portal_activity', (int)$pl['open_count'], (int)$pl['upload_count'])); ?>
                                <?php if ($pl['last_opened_at']): ?><div><?php echo e(t('contracts.portal_last_opened', ContractService::localTime($pl['last_opened_at']))); ?></div><?php endif; ?></td>
                            <td><?php if ($clmPortalCanRevoke && $pl['state'] === 'open'): ?>
                                <?php if ((int)$pl['can_reveal']): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="portal_reveal">
                                    <input type="hidden" name="link_id" value="<?php echo (int)$pl['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline clm-portal-reveal" style="padding:3px 10px;"><?php echo e(t('contracts.portal_reveal')); ?></button>
                                </form>
                                <?php else: ?><span class="clm-small clm-portal-noreveal"><?php echo e(t('contracts.portal_reveal_old')); ?></span><?php endif; ?>
                                <?php endif; ?>
                                <?php if ($clmPortalCanRevoke && in_array($pl['state'], ['open', 'closed'], true)): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="portal_revoke">
                                    <input type="hidden" name="link_id" value="<?php echo (int)$pl['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline clm-portal-revoke" style="padding:3px 10px;"><?php echo e(t('contracts.revoke')); ?></button>
                                </form><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                    <?php if ($clmPortalCan && $clmVersions): ?>
                    <details id="portalShare"<?php echo !$clmPortalLinks ? ' open' : ''; ?> style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.portal_share_heading')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="portalForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="portal_create">
                            <div class="clm-grid">
                                <div><label for="p_email"><?php echo e(t('contracts.portal_f_email')); ?></label><input id="p_email" name="recipient_email" type="email" maxlength="254" required></div>
                                <div><label for="p_name"><?php echo e(t('contracts.portal_f_name')); ?></label><input id="p_name" name="recipient_name" maxlength="200"></div>
                                <div><label for="p_ver"><?php echo e(t('contracts.portal_f_version')); ?></label><select id="p_ver" name="version_id">
                                    <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo (int)$v['id'] === ($clmLatestOurs ?: (int)$clmVersions[0]['id']) ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?> (<?php echo e(t('contracts.source_' . $v['source'])); ?>)</option><?php endforeach; ?>
                                </select></div>
                                <div><label for="p_days"><?php echo e(t('contracts.portal_f_days')); ?></label><input id="p_days" name="days" type="number" min="<?php echo ContractPortalService::MIN_DAYS; ?>" max="<?php echo ContractPortalService::MAX_DAYS; ?>" value="<?php echo ContractPortalService::DEFAULT_DAYS; ?>" required></div>
                                <div class="wide"><label for="p_msg"><?php echo e(t('contracts.portal_f_message')); ?></label><textarea id="p_msg" name="message" rows="3" maxlength="<?php echo ContractPortalService::MESSAGE_MAX; ?>"></textarea></div>
                                <div class="wide">
                                    <label style="font-weight:normal;"><input type="checkbox" name="allow_upload" value="1" id="p_upload" checked> <?php echo e(t('contracts.portal_f_upload')); ?></label>
                                    <label style="font-weight:normal;"><input type="checkbox" name="send_email" value="1" id="p_send" checked> <?php echo e(t('contracts.portal_f_send')); ?></label>
                                </div>
                            </div>
                            <p class="clm-small" style="margin:8px 0;"><?php echo e(t('contracts.portal_share_help')); ?></p>
                            <?php $frPv = $clmLatestOurs ?: (int)$clmVersions[0]['id']; if ($clmAiOn && empty($clmFrPass[$frPv])): ?>
                            <p class="clm-small" id="frPortalWarn" style="margin:8px 0; color:#92400e;"><?php echo e(t('contracts.fr_portal_warn', (int)$clmById[$frPv]['version_no'])); ?> <a href="#finalReview"><?php echo e(t('contracts.fr_gate_link')); ?></a></p>
                            <?php endif; ?>
                            <button type="submit" class="clm-btn" id="portalSubmit"><?php echo e(t('contracts.portal_share_btn')); ?></button>
                        </form>
                    </details>
                    <?php elseif (!$clmPortalLinks): ?>
                    <p class="clm-small" id="portalNone"><?php echo e(t(in_array($clm['status'], ContractService::CLOSED, true) ? 'contracts.portal_closed' : ($clmVersions ? 'contracts.portal_none' : 'contracts.portal_no_versions'))); ?></p>
                    <?php endif; ?>
                </div>

                <div class="clm-card" id="comments">
                    <h2><?php echo e(t('contracts.cmt_card_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.cmt_card_help')); ?></p>
                    <form method="get" action="legal-contract.php#comments" class="clm-row" style="align-items:flex-end;">
                        <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                        <div><label for="cv"><?php echo e(t('contracts.col_version')); ?></label><select id="cv" name="cv">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $clmCv === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <div><button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ai_show')); ?></button></div>
                    </form>
                    <?php if ($cvWord): ?>
                    <p style="margin:10px 0;"><a class="clm-btn clm-btn-sm" id="externalCopy" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo (int)$clmCv; ?>&amp;external=1"><?php echo e(t('contracts.external_copy', (int)$cvRow['version_no'])); ?></a>
                        <span class="clm-small"><?php echo e(t('contracts.external_copy_help', $cvInternal, count($clmComments) - $cvInternal)); ?></span></p>
                    <?php endif; ?>
                    <?php if ($clmCommentsErr): ?><div class="clm-banner clm-banner-err"><?php echo e(t('contracts.err_corrupt')); ?></div><?php endif; ?>
                    <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.word_comments_heading', count($clmComments))); ?></h3>
                    <?php if (!$clmComments): ?><p class="clm-small" id="noWordComments"><?php echo e(t('contracts.no_word_comments')); ?></p><?php endif; ?>
                    <?php foreach ($clmComments as $cm): ?>
                    <div class="clm-cmt clm-cmt-<?php echo e($cm['visibility']); ?>" data-comment="<?php echo e($cm['id']); ?>" data-visibility="<?php echo e($cm['visibility']); ?>">
                        <span class="clm-pill <?php echo $cm['visibility'] === 'internal' ? 'clm-warn' : 'clm-good'; ?>"><?php echo e(t('contracts.vis_' . $cm['visibility'])); ?></span>
                        <?php if ($cm['parent'] !== ''): ?><span class="clm-small"><?php echo e(t('contracts.comment_reply')); ?></span><?php endif; ?>
                        <strong><?php echo e($cm['author'] ?: '?'); ?></strong> <span class="clm-small"><?php echo e($cm['date']); ?></span>
                        <div><?php echo nl2br(e($cm['text'])); ?></div>
                        <?php if ($clmCanComment): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-vis-form" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="comment_visibility">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                            <input type="hidden" name="comment_id" value="<?php echo e($cm['id']); ?>">
                            <input type="hidden" name="visibility" value="<?php echo $cm['visibility'] === 'internal' ? 'shared' : 'internal'; ?>">
                            <button type="submit" class="clm-btn clm-btn-sm clm-btn-outline"><?php echo e($cm['visibility'] === 'internal' ? t('contracts.make_shared') : t('contracts.make_internal')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <h3 style="margin:14px 0 6px; font-size:14px;"><?php echo e(t('contracts.notes_heading', count($clmNotes))); ?></h3>
                    <?php foreach ($clmNotes as $n): ?>
                    <div class="clm-cmt clm-cmt-internal clm-note" data-note="<?php echo (int)$n['id']; ?>">
                        <span class="clm-pill clm-warn"><?php echo e(t('contracts.vis_internal')); ?></span> <strong><?php echo e($n['author'] ?: '-'); ?></strong> <span class="clm-small"><?php echo e(ContractService::localTime($n['created_at'])); ?></span>
                        <?php if ($n['quote'] !== ''): ?><div class="clm-quote">&ldquo;<?php echo e($n['quote']); ?>&rdquo;</div><?php endif; ?>
                        <div><?php echo nl2br(e($n['body'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="commentForm" data-disable-on-submit style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="comment_add">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmCv; ?>">
                        <label for="commentBody"><?php echo e(t('contracts.comment_label', (int)$cvRow['version_no'])); ?></label>
                        <textarea id="commentBody" name="body" rows="3" maxlength="4000" style="width:100%;"></textarea>
                        <label for="commentQuote"><?php echo e(t('contracts.comment_quote_label')); ?></label>
                        <input type="text" id="commentQuote" name="quote" maxlength="600" style="width:100%;">
                        <div class="clm-small" style="margin:6px 0;">
                            <label><input type="radio" name="visibility" value="internal" checked> <?php echo e(t('contracts.comment_as_internal')); ?></label><br>
                            <?php $cvCanShare = $clmCanComment && $cvWord && $clmCanUpload && $clmCv === (int)$clmVersions[0]['id']; ?>
                            <label><input type="radio" name="visibility" value="shared"<?php echo $cvCanShare ? '' : ' disabled'; ?>> <?php echo e(t('contracts.comment_as_shared', (int)$clmVersions[0]['version_no'] + 1)); ?></label>
                            <?php if (!$cvCanShare): ?><div><?php echo e(t('contracts.comment_share_unavailable')); ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="clm-btn" id="commentSubmit"><?php echo e(t('contracts.comment_submit')); ?></button>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($clmAiOption && $clmVersions): $frNewestNo = (int)$clmVersions[0]['version_no'];
                    $frCanDraft = $clmAiOn && $clmLegalSide && $clmCanUpload && $clmVersions[0]['mime_type'] !== ContractService::PDF; ?>
                <div class="clm-card" id="finalReview">
                    <h2><?php echo e(t('contracts.fr_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.fr_help')); ?></p>
                    <?php if (!$clmAiOn): ?>
                    <p class="clm-small" id="frOff"><?php echo e(t('contracts.ai_not_configured')); ?></p>
                    <?php elseif ($clmAiCanRun): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="frRunForm" data-disable-on-submit style="margin-bottom:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="final_review">
                        <button type="submit" class="clm-btn" id="frRun"><?php echo e(t('contracts.fr_run', $frNewestNo)); ?></button>
                        <span class="clm-small"><?php echo e(t('contracts.fr_run_help')); ?></span>
                    </form>
                    <?php endif; ?>

                    <?php if ($clmFr): $frRes = $clmFr['result'] ?? null; $frVno = (int)($clmById[(int)$clmFr['version_id']]['version_no'] ?? 0); ?>
                    <p class="clm-small" id="frMeta"><?php echo e(t('contracts.fr_meta', $frVno, $clmFr['requested_by_name'] ?: '-', ContractService::localTime($clmFr['created_at']), $clmFr['model'])); ?>
                        <?php if (!empty($frRes['clause_review_reused'])): ?> <?php echo e(t('contracts.fr_reused')); ?><?php endif; ?></p>
                    <?php if ((int)$clmFr['version_id'] !== $clmFrNewest): ?>
                    <div class="clm-banner clm-banner-sign" id="frStale"><?php echo e(t('contracts.fr_stale', $frVno, $frNewestNo)); ?></div>
                    <?php endif; ?>
                    <?php if ($clmFr['status'] === 'failed' || !$frRes): ?>
                    <div class="clm-banner clm-banner-err" id="frFailed"><?php echo e(t($clmFr['error'] ?: 'contracts.err_ai_failed')); ?></div>
                    <?php else: ?>
                    <div class="clm-banner <?php echo $frRes['verdict'] === 'ready' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="frVerdict" data-verdict="<?php echo e($frRes['verdict']); ?>">
                        <strong><?php echo e($frRes['verdict'] === 'ready' ? t('contracts.fr_ready', $frVno) : t('contracts.fr_not_ready', $frVno, (int)$frRes['blocking'])); ?></strong>
                        <?php if (empty($frRes['complete'])): ?><div id="frIncomplete"><?php echo e(t('contracts.fr_incomplete')); ?></div><?php endif; ?>
                        <?php if (!empty($frRes['prompt_leak'])): ?><div id="frLeak"><?php echo e(t('contracts.fr_leak')); ?></div><?php endif; ?>
                    </div>
                    <?php if ($frRes['summary'] !== ''): ?><div class="clm-ai-summary" id="frSummary"><?php echo nl2br(e($frRes['summary'])); ?></div><?php endif; ?>
                    <?php if ($frRes['items']): ?>
                    <h3 style="margin:16px 0 8px;"><?php echo e(t('contracts.fr_list_heading', count($frRes['items']))); ?></h3>
                    <table class="vendor-table clm-ai-table" id="frItems" style="box-shadow:none;">
                        <thead><tr><th>#</th><th><?php echo e(t('contracts.fr_col_item')); ?></th><th><?php echo e(t('contracts.ai_col_finding')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($frRes['items'] as $it): $itTitle = $it['title'] !== '' ? $it['title'] : t($it['code'] ?: 'contracts.fr_item'); ?>
                        <tr data-item="<?php echo e($it['id']); ?>" data-source="<?php echo e($it['source']); ?>" data-severity="<?php echo e($it['severity']); ?>" data-blocking="<?php echo !empty($it['blocking']) ? '1' : '0'; ?>">
                            <td style="white-space:nowrap;"><?php echo e($it['id']); ?></td>
                            <td style="min-width:170px;"><strong><?php echo e($itTitle); ?></strong>
                                <div><span class="clm-pill clm-risk-<?php echo e($it['severity']); ?>"><?php echo e(t('contracts.sev_' . $it['severity'])); ?></span>
                                    <?php if ($it['title'] !== '' && $it['code'] !== ''): ?><span class="clm-pill"><?php echo e(t($it['code'])); ?></span><?php endif; ?>
                                    <?php if (!empty($it['required'])): ?><span class="clm-pill clm-warn"><?php echo e(t('contracts.fr_required')); ?></span><?php endif; ?></div></td>
                            <td>
                                <?php if (!empty($it['was'])): ?><div class="clm-small" data-regression="1"><?php echo e(t('contracts.fr_was', (int)$it['was']['version'], t('contracts.ai_status_' . $it['was']['status']))); ?></div><?php endif; ?>
                                <?php if ($it['source'] === 'consistency' && !empty($it['quotes'])): ?>
                                    <?php foreach ($it['quotes'] as $q): ?>
                                    <div class="clm-quote<?php echo $q['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $q['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($q['quote']); ?>&rdquo;
                                        <div class="clm-small"><?php echo e($q['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($q['paragraph']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', (string)$q['paragraph'])); ?><?php endif; ?></div></div>
                                    <?php endforeach; ?>
                                <?php elseif ($it['quote'] !== ''): $qok = (bool)($it['quote_ok'] ?? $it['verified']); ?>
                                    <div class="clm-quote<?php echo $qok ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $qok ? '1' : '0'; ?>">&ldquo;<?php echo e($it['quote']); ?>&rdquo;
                                        <?php if (in_array($it['source'], ['clause', 'regression', 'issue'], true) || $it['paragraphs']): ?><div class="clm-small"><?php echo e($qok ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($it['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $it['paragraphs']))); ?><?php endif; ?></div><?php endif; ?></div>
                                <?php endif; ?>
                                <?php if ($it['detail'] !== ''): ?><div><?php echo e($it['source'] === 'injection' ? t('contracts.ai_where_' . $it['detail']) : $it['detail']); ?></div><?php endif; ?>
                                <?php if ($it['severity'] === 'high' && empty($it['blocking'])): ?><div class="clm-small"><?php echo e(t('contracts.fr_unverified_note')); ?></div><?php endif; ?>
                                <?php if ($it['source'] === 'open'): ?><div class="clm-small"><a href="<?php echo $it['code'] === 'contracts.final_comments' ? '#comments' : '#versions'; ?>"><?php echo e(t('contracts.fr_open_link')); ?></a></div><?php endif; ?>
                                <?php if (!empty($it['draftable']) && $frCanDraft && $clmFr['status'] === 'completed'): $frId = 'fr_' . (int)$clmFr['id'] . '_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$it['id']); ?>
                                <details class="clm-fr-draft" data-item="<?php echo e($it['id']); ?>" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t('contracts.fr_draft_summary')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-fr-form" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="final_draft">
                                        <input type="hidden" name="final_id" value="<?php echo (int)$clmFr['id']; ?>">
                                        <input type="hidden" name="item" value="<?php echo e($it['id']); ?>">
                                        <label class="clm-small" for="<?php echo e($frId); ?>_text"><?php echo e(t('contracts.fr_draft_label')); ?></label>
                                        <textarea id="<?php echo e($frId); ?>_text" name="text" rows="4" maxlength="4000" required style="width:100%;"><?php echo e($it['fix'] !== '' ? $it['fix'] : ''); ?></textarea>
                                        <?php if ((int)$clmFr['version_id'] !== $clmFrNewest): ?><div class="clm-small"><?php echo e(t('contracts.sug_ins_newer', $frVno, $frNewestNo)); ?></div><?php endif; ?>
                                        <div style="margin-top:6px;"><button type="submit" class="clm-btn" data-fr-draft><?php echo e(t('contracts.draft_btn')); ?></button>
                                            <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p class="clm-small" id="frNoItems"><?php echo e(t('contracts.fr_no_items')); ?></p>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:10px 0 0;"><a href="legal-contract.php?id=<?php echo (int)$clmId; ?>&amp;ai=<?php echo (int)$clmFr['version_id']; ?>#aiReview"><?php echo e(t('contracts.fr_full_review')); ?></a></p>
                    <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="clm-small" id="frNone"><?php echo e(t('contracts.fr_none', $frNewestNo)); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($clmAiOption): ?>
                <div class="clm-card" id="aiReview">
                    <h2><?php echo e(t('contracts.ai_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.ai_help')); ?></p>
                    <?php if (!$clmAiOn): ?>
                    <p class="clm-small" id="aiOff"><?php echo e(t('contracts.ai_not_configured')); ?></p>
                    <?php endif; ?>
                    <?php if ($clmVersions): ?>
                    <div class="clm-row" style="margin-bottom:12px;">
                        <form method="get" action="legal-contract.php#aiReview" class="clm-row">
                            <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                            <div><label for="ai_v"><?php echo e(t('contracts.ai_version')); ?></label>
                                <select id="ai_v" name="ai">
                                    <?php foreach ($clmVersions as $v): $lr = $clmAiLatest[(int)$v['id']] ?? null; ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $clmAiVid === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?><?php echo $lr ? ' (' . e(t('contracts.ai_reviewed')) . ')' : ''; ?></option><?php endforeach; ?>
                                </select></div>
                            <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ai_show')); ?></button>
                        </form>
                        <?php if ($clmAiCanRun): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="aiRunForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="ai_review">
                            <input type="hidden" name="version_id" value="<?php echo (int)$clmAiVid; ?>">
                            <button type="submit" class="clm-btn" id="aiRun"><?php echo e(t('contracts.ai_run', (int)($clmById[$clmAiVid]['version_no'] ?? 0))); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($clmReview): $rv = $clmReview; $res = $rv['result'] ?? null; ?>
                    <p class="clm-small" id="aiMeta"><?php echo e(t('contracts.ai_meta', (int)($clmById[(int)$rv['version_id']]['version_no'] ?? 0),
                        $rv['requested_by_name'] ?: '-', ContractService::localTime($rv['created_at']), $rv['model'])); ?>
                        <?php if (!empty($res['base_version_no'])): ?> <?php echo e(t('contracts.ai_meta_base', (int)$res['base_version_no'])); ?><?php endif; ?></p>
                    <?php if ($rv['status'] === 'failed'): ?>
                    <div class="clm-banner clm-banner-err" id="aiFailed"><?php echo e(t($rv['error'] ?: 'contracts.err_ai_failed')); ?></div>
                    <?php elseif ($res): ?>
                        <?php if ($res['injection']): ?>
                        <div class="clm-banner clm-banner-err" id="aiInjection"><strong><?php echo e(t('contracts.ai_injection', count($res['injection']))); ?></strong>
                            <ul style="margin:6px 0 0 18px; padding:0;"><?php foreach ($res['injection'] as $inj): ?><li><span class="clm-pill"><?php echo e(t('contracts.ai_where_' . $inj['where'])); ?></span> <?php echo e($inj['text']); ?></li><?php endforeach; ?></ul></div>
                        <?php endif; ?>
                        <?php if ($res['hidden_excluded']): ?>
                        <div class="clm-banner clm-banner-sign" id="aiHidden"><?php echo e(t('contracts.ai_hidden_excluded', count($res['hidden_excluded']))); ?></div>
                        <?php endif; ?>
                        <?php $clmNr = count($res['not_reviewed']['clauses'] ?? []) + count($res['not_reviewed']['changes'] ?? []); if ($clmNr || !empty($res['overview_failed'])): ?>
                        <div class="clm-banner clm-banner-sign" id="aiPartial"><?php echo e(t('contracts.ai_partial', $clmNr)); ?></div>
                    <?php endif; ?>
                    <?php if ((int)$rv['unverified_count'] > 0): ?>
                        <div class="clm-banner clm-banner-sign" id="aiUnverified"><?php echo e(t('contracts.ai_unverified', (int)$rv['unverified_count'])); ?></div>
                        <?php endif; ?>
                        <?php if ($res['summary'] !== ''): ?><div class="clm-ai-summary" id="aiSummary"><?php echo nl2br(e($res['summary'])); ?></div><?php endif; ?>

                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_playbook_heading')); ?></h3>
                        <table class="vendor-table clm-ai-table" id="aiClauses" style="box-shadow:none;">
                            <thead><tr><th><?php echo e(t('contracts.ai_col_clause')); ?></th><th><?php echo e(t('contracts.ai_col_result')); ?></th><th><?php echo e(t('contracts.ai_col_finding')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($res['clauses'] as $cl): $pb = $clmPlaybook[$cl['key']] ?? null; ?>
                            <tr data-clause="<?php echo e($cl['key']); ?>" data-status="<?php echo e($cl['status']); ?>">
                                <td style="min-width:150px;"><strong><?php echo e($pb['title'] ?? $cl['key']); ?></strong>
                                    <?php if ($pb): ?><div><span class="clm-pill clm-risk-<?php echo e($pb['severity']); ?>"><?php echo e(t('contracts.sev_' . $pb['severity'])); ?></span></div><?php endif; ?></td>
                                <td style="white-space:nowrap;"><span class="clm-pill clm-ai-<?php echo e($cl['status']); ?>"><?php echo e(t('contracts.ai_status_' . $cl['status'])); ?></span></td>
                                <td>
                                    <?php if ($cl['quote'] !== ''): ?>
                                    <div class="clm-quote<?php echo $cl['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $cl['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($cl['quote']); ?>&rdquo;
                                        <div class="clm-small"><?php echo e($cl['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($cl['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $cl['paragraphs']))); ?><?php endif; ?></div></div>
                                    <?php elseif (!$cl['verified']): ?>
                                    <div class="clm-quote clm-quote-bad" data-verified="0"><span class="clm-small"><?php echo e(t('contracts.ai_quote_none')); ?></span></div>
                                    <?php endif; ?>
                                    <?php if ($cl['analysis'] !== ''): ?><div><?php echo e($cl['analysis']); ?></div><?php endif; ?>
                                    <?php if ($cl['suggestion'] !== ''):
                                        $sgLatest = $clmVersions[0] ?? null;
                                        $sgCan = $clmLegalSide && $clmCanUpload && $sgLatest && $sgLatest['mime_type'] !== ContractService::PDF && $rv['status'] === 'completed';
                                        $sgFound = in_array($cl['status'], ['meets', 'fallback', 'deviates'], true) && $cl['verified'] && $cl['quote'] !== '';
                                        $sgId = 'sg_' . (int)$rv['id'] . '_' . preg_replace('/[^A-Za-z0-9_]/', '_', (string)$cl['key']); ?>
                                    <details class="clm-sug-ins" data-clause="<?php echo e($cl['key']); ?>" style="margin-top:6px;"><summary class="clm-small"><?php echo e(t($sgCan ? 'contracts.sug_ins_summary' : 'contracts.ai_suggestion')); ?></summary>
                                        <?php if (!$sgCan): ?>
                                        <div class="clm-quote"><?php echo nl2br(e($cl['suggestion'])); ?></div>
                                        <?php else: ?>
                                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sug-form" data-disable-on-submit>
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="op" value="ai_insert">
                                            <input type="hidden" name="review_id" value="<?php echo (int)$rv['id']; ?>">
                                            <input type="hidden" name="clause" value="<?php echo e($cl['key']); ?>">
                                            <label class="clm-small" for="<?php echo e($sgId); ?>_text"><?php echo e(t('contracts.sug_ins_edit')); ?></label>
                                            <textarea id="<?php echo e($sgId); ?>_text" name="text" rows="5" maxlength="4000" required style="width:100%;"><?php echo e($cl['suggestion']); ?></textarea>
                                            <div class="clm-small" style="margin:4px 0;">
                                                <?php if ($sgFound): ?>
                                                <label><input type="radio" name="mode" value="replace" checked> <?php echo e(t('contracts.sug_ins_replace')); ?></label><br>
                                                <?php endif; ?>
                                                <label><input type="radio" name="mode" value="add"<?php echo $sgFound ? '' : ' checked'; ?>> <?php echo e(t('contracts.sug_ins_add')); ?></label>
                                            </div>
                                            <label class="clm-small" for="<?php echo e($sgId); ?>_comment"><?php echo e(t('contracts.sug_ins_comment')); ?></label>
                                            <textarea id="<?php echo e($sgId); ?>_comment" name="comment" rows="2" maxlength="2000" style="width:100%;"></textarea>
                                            <select name="comment_vis" aria-label="<?php echo e(t('contracts.sug_ins_comment')); ?>">
                                                <option value="shared"><?php echo e(t('contracts.vr_comment_shared')); ?></option>
                                                <option value="internal"><?php echo e(t('contracts.vr_comment_internal')); ?></option>
                                            </select>
                                            <?php if ((int)$rv['version_id'] !== (int)$sgLatest['id']): ?><div class="clm-small"><?php echo e(t('contracts.sug_ins_newer', (int)($clmById[(int)$rv['version_id']]['version_no'] ?? 0), (int)$sgLatest['version_no'])); ?></div><?php endif; ?>
                                            <div style="margin-top:6px;"><button type="submit" class="clm-btn" name="draft" value="1" data-sug-draft><?php echo e(t('contracts.draft_btn')); ?></button>
                                                <span class="clm-small"><?php echo e(t('contracts.draft_help')); ?></span></div>
                                            <div style="margin-top:6px;"><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" data-sug-insert><?php echo e(t('contracts.sug_ins_btn', (int)$sgLatest['version_no'])); ?></button>
                                                <span class="clm-small"><?php echo e(t('contracts.sug_ins_help')); ?></span></div>
                                        </form>
                                        <?php endif; ?>
                                    </details>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if ($res['changes']): ?>
                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_changes_heading', (int)($res['base_version_no'] ?? 0))); ?></h3>
                        <ul class="clm-ai-list" id="aiChanges">
                            <?php foreach ($res['changes'] as $ch): ?>
                            <li data-change="<?php echo e($ch['id']); ?>" data-risk="<?php echo e($ch['risk']); ?>">
                                <div style="margin-bottom:4px;">
                                    <span class="clm-pill <?php echo $ch['tracked'] ? '' : 'clm-warn'; ?>"><?php echo e($ch['tracked'] ? t('contracts.ai_tracked') : t('contracts.ai_untracked')); ?></span>
                                    <?php if (empty($ch['missing'])): ?>
                                    <span class="clm-pill clm-risk-<?php echo e($ch['risk']); ?>"><?php echo e(t('contracts.risk_' . $ch['risk'])); ?></span>
                                    <span class="clm-small"><?php echo e(t('contracts.favors_' . $ch['favors'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="clm-change" style="border-left-color:#cbd5e1; background:#f8fafc;"><?php echo clmSegs(TextDiff::words($ch['before'], $ch['after'])); ?></div>
                                <div><?php echo $ch['effect'] !== '' ? e($ch['effect']) : '<span class="clm-small">' . e(t('contracts.ai_not_explained')) . '</span>'; ?></div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>

                        <?php if ($res['other_issues']): ?>
                        <h3 style="margin:18px 0 8px;"><?php echo e(t('contracts.ai_issues_heading')); ?></h3>
                        <ul class="clm-ai-list" id="aiIssues">
                            <?php foreach ($res['other_issues'] as $is): ?>
                            <li data-risk="<?php echo e($is['risk']); ?>"><span class="clm-pill clm-risk-<?php echo e($is['risk']); ?>"><?php echo e(t('contracts.risk_' . $is['risk'])); ?></span> <strong><?php echo e($is['title']); ?></strong>
                                <?php if ($is['quote'] !== ''): ?><div class="clm-quote<?php echo $is['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $is['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($is['quote']); ?>&rdquo;<div class="clm-small"><?php echo e($is['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?></div></div><?php endif; ?>
                                <div><?php echo e($is['issue']); ?></div></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                        <p class="clm-small" style="margin:14px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                    <?php endif; ?>
                    <?php elseif ($clmVersions): ?>
                    <p class="clm-small" id="aiNone"><?php echo e(t('contracts.ai_none', (int)($clmById[$clmAiVid]['version_no'] ?? 0))); ?></p>
                    <?php endif; ?>
                    <?php if ($clmLegalSide): ?><p class="clm-small" style="margin:10px 0 0;"><a href="legal-contract-playbook.php"><?php echo e(t('contracts.playbook_link')); ?></a></p><?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($clmAiOption && $clmLegalSide && $clmVersions): $askV = (int)($clmById[$clmAiVid]['version_no'] ?? 0); ?>
                <div class="clm-card" id="aiAsk">
                    <h2><?php echo e(t('contracts.ask_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.ask_help', $askV)); ?></p>
                    <?php foreach ($clmAsk as $q): $qa = $q['answer']; ?>
                    <div class="clm-ask-item" data-question="<?php echo (int)$q['id']; ?>" data-status="<?php echo e($q['status']); ?>">
                        <div class="clm-ask-q"><strong><?php echo e($q['asked_by_name']); ?></strong> <span class="clm-small"><?php echo e($q['created_at']); ?></span>
                            <div><?php echo nl2br(e($q['question'])); ?></div></div>
                        <?php if ($q['status'] === 'answered' && is_array($qa)): ?>
                        <div class="clm-ask-a">
                            <span class="clm-pill clm-basis-<?php echo e($qa['basis']); ?>" data-basis="<?php echo e($qa['basis']); ?>"><?php echo e(t('contracts.ask_basis_' . $qa['basis'])); ?></span>
                            <div class="clm-ask-text"><?php echo nl2br(e($qa['answer'])); ?></div>
                            <?php foreach ($qa['quotes'] as $qq): ?>
                            <div class="clm-quote<?php echo $qq['verified'] ? '' : ' clm-quote-bad'; ?>" data-verified="<?php echo $qq['verified'] ? '1' : '0'; ?>">&ldquo;<?php echo e($qq['quote']); ?>&rdquo;<div class="clm-small"><?php echo e($qq['verified'] ? t('contracts.ai_quote_ok') : t('contracts.ai_quote_bad')); ?><?php if ($qq['paragraphs']): ?> &middot; <?php echo e(t('contracts.ai_paragraphs', implode(', ', $qq['paragraphs']))); ?><?php endif; ?></div></div>
                            <?php endforeach; ?>
                            <?php if (!empty($qa['suggestions'])): $canApply = $clmAiOn && $clmCanUpload && (int)$q['version_id'] === (int)$clmVersions[0]['id'] && ($clmById[(int)$q['version_id']]['mime_type'] ?? '') !== ContractService::PDF; ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-sugs" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="ai_apply">
                                <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>">
                                <div class="clm-small" style="font-weight:600; margin:8px 0 4px;"><?php echo e(t('contracts.sug_heading')); ?></div>
                                <?php foreach ($qa['suggestions'] as $si => $sg): $sgOk = $canApply && !empty($sg['applicable']) && empty($sg['applied_version']); ?>
                                <div class="clm-sug" data-suggestion="<?php echo (int)$si; ?>" data-applicable="<?php echo !empty($sg['applicable']) ? '1' : '0'; ?>">
                                    <?php $sgDraft = !empty($qa['draft']); ?>
                                    <?php if ($sgOk): ?><label class="clm-small"><input type="checkbox" name="suggestion[]" value="<?php echo (int)$si; ?>"<?php echo $sgDraft ? ' checked' : ''; ?>> <?php echo e(t('contracts.sug_pick')); ?></label><?php endif; ?>
                                    <?php if ($sgDraft && $sg['paragraph']): ?><span class="clm-small"><?php echo e(t('contracts.ai_paragraphs', (int)$sg['paragraph'])); ?></span><?php endif; ?>
                                    <?php if (!empty($sg['applied_version'])): ?><span class="clm-pill clm-good"><?php echo e(t('contracts.sug_applied', (int)$sg['applied_version'])); ?></span><?php endif; ?>
                                    <div class="clm-sug-grid">
                                        <div><div class="clm-small"><?php echo e($sg['before'] === '' ? t('contracts.sug_new') : t('contracts.sug_before')); ?></div><div class="clm-sug-before"><?php echo $sg['before'] === '' ? '&mdash;' : nl2br(e($sg['before'])); ?></div></div>
                                        <div><div class="clm-small"><?php echo e(t('contracts.sug_after')); ?></div><?php if ($sgOk && $sgDraft): ?><textarea class="clm-sug-after-edit" name="after[<?php echo (int)$si; ?>]" rows="4" maxlength="2000" style="width:100%;" aria-label="<?php echo e(t('contracts.sug_after')); ?>"><?php echo e($sg['after']); ?></textarea><?php else: ?><div class="clm-sug-after"><?php echo nl2br(e($sg['after_applied'] ?? $sg['after'])); ?></div><?php endif; ?></div>
                                    </div>
                                    <?php if ($sg['why'] !== ''): ?><div class="clm-small"><?php echo e($sg['why']); ?></div><?php endif; ?>
                                    <?php if (empty($sg['applicable'])): ?><div class="clm-small clm-sug-na"><?php echo e(t('contracts.sug_not_applicable')); ?></div><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                                <?php if ($canApply && array_filter($qa['suggestions'], fn($x) => !empty($x['applicable']) && empty($x['applied_version']))): ?>
                                <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.sug_apply', (int)$clmVersions[0]['version_no'] + 1)); ?></button>
                                <div class="clm-small"><?php echo e(t('contracts.sug_apply_help')); ?></div>
                                <?php elseif (!$canApply): ?><div class="clm-small"><?php echo e(t('contracts.sug_cannot_apply')); ?></div><?php endif; ?>
                            </form>
                            <?php endif; ?>
                            <?php if (!empty($qa['injection'])): ?><div class="clm-banner clm-banner-err clm-ask-inj"><?php echo e(t('contracts.ask_injection')); ?></div><?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="clm-banner clm-banner-err clm-ask-failed"><?php echo e(t($q['error'] ?: 'contracts.err_ai_failed')); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!$clmAsk): ?><p class="clm-small" id="askNone"><?php echo e(t('contracts.ask_none', $askV)); ?></p><?php endif; ?>
                    <?php if ($clmAiOn): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="askForm" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="ai_ask">
                        <input type="hidden" name="version_id" value="<?php echo (int)$clmAiVid; ?>">
                        <label for="askQuestion"><?php echo e(t('contracts.ask_label')); ?></label>
                        <textarea id="askQuestion" name="question" rows="3" maxlength="<?php echo ContractReviewService::ASK_MAX_CHARS; ?>" style="width:100%;"></textarea>
                        <div class="clm-small" style="margin:6px 0;"><?php echo e(t('contracts.ask_examples')); ?>
                            <?php foreach (['ask_ex1', 'ask_ex2', 'ask_ex3'] as $ex): ?>
                            <button type="button" class="clm-chip" data-set-field="question" data-set-value="<?php echo e(t('contracts.' . $ex)); ?>"><?php echo e(t('contracts.' . $ex)); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="clm-btn" id="askSubmit"><?php echo e(t('contracts.ask_submit', $askV)); ?></button>
                    </form>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:10px 0 0;"><?php echo e(t('contracts.ai_disclaimer')); ?></p>
                </div>
                <?php endif; ?>

                <?php if (count($clmVersions) >= 2): ?>
                <div class="clm-card" id="compare">
                    <h2><?php echo e(t('contracts.compare_heading')); ?></h2>
                    <form method="get" action="legal-contract.php#compare" class="clm-row">
                        <input type="hidden" name="id" value="<?php echo (int)$clmId; ?>">
                        <div><label for="c_from"><?php echo e(t('contracts.compare_from')); ?></label><select id="c_from" name="from">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $cmpFrom === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <div><label for="c_to"><?php echo e(t('contracts.compare_to')); ?></label><select id="c_to" name="to">
                            <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $cmpTo === (int)$v['id'] ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?></option><?php endforeach; ?>
                        </select></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.compare_btn')); ?></button>
                    </form>
                    <?php if ($clmCmp): ?>
                    <div style="margin:14px 0 8px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                        <a class="clm-btn clm-btn-outline" id="redlineDocx" href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;redline=1&amp;from=<?php echo (int)$cmpFrom; ?>&amp;to=<?php echo (int)$cmpTo; ?>"><?php echo e(t('contracts.redline_download')); ?></a>
                        <span class="clm-small"><?php echo e($clmCmp['pdf'] ? t('contracts.compare_help_pdf') : ($clmOffice ? t('contracts.compare_help_office') : t('contracts.compare_help'))); ?></span>
                    </div>
                    <div class="clm-redline" id="redline">
                        <?php $nChanged = 0; foreach ($clmCmp['redline'] as $p):
                            $isChanged = $p['mark'] !== '=' || count(array_filter($p['segs'], fn($s) => $s[0] !== '=')) > 0;
                            if ($isChanged) $nChanged++;
                            $cls = $p['mark'] === '+' ? 'clm-p-add' : ($p['mark'] === '-' ? 'clm-p-del' : ($isChanged ? '' : 'clm-p-same')); ?>
                        <p class="<?php echo $cls; ?>"><?php echo clmSegs($p['segs']); ?></p>
                        <?php endforeach; ?>
                        <?php if ($nChanged === 0): ?><p class="clm-chain-ok"><?php echo e(t('contracts.compare_identical')); ?></p><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($clmLegalSide): ?>
                <div class="clm-card" id="delegation">
                    <h2><?php echo e(t('contracts.delegation_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.delegation_help')); ?></p>
                    <?php if ($clmDelegates): ?>
                    <ul style="font-size:13px; padding-left:18px;">
                        <?php foreach ($clmDelegates as $dg): ?>
                        <li data-delegate="<?php echo (int)$dg['user_id']; ?>"><?php echo e($dg['full_name'] ?: $dg['username']); ?>
                            <span class="clm-small"><?php echo e(t('contracts.delegated_by', (string)($dg['granted_by_name'] ?? '-'), ContractService::localTime($dg['granted_at']))); ?></span>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="revoke">
                                <input type="hidden" name="user_id" value="<?php echo (int)$dg['user_id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" style="padding:3px 10px;"><?php echo e(t('contracts.revoke')); ?></button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php $delegatedIds = array_map(fn($d) => (int)$d['user_id'], $clmDelegates);
                          $grantable = array_filter($clmProcurement, fn($u) => !in_array((int)$u['id'], $delegatedIds, true)); ?>
                    <?php if ($grantable): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="delegate">
                        <div><label for="g_user"><?php echo e(t('contracts.delegate_to')); ?></label><select id="g_user" name="user_id">
                            <?php foreach ($grantable as $u): ?><option value="<?php echo (int)$u['id']; ?>"><?php echo e($u['full_name'] ?: $u['username']); ?></option><?php endforeach; ?>
                        </select></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.delegate_btn')); ?></button>
                    </form>
                    <?php elseif (!$clmProcurement): ?>
                    <p class="clm-small"><?php echo e(t('contracts.no_procurement')); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="clm-card" id="activity">
                    <h2><?php echo e(t('contracts.activity_heading')); ?></h2>
                    <p class="clm-small" id="chainStatus">
                        <?php if ($clmChain['ok']): ?>
                        <span class="clm-chain-ok"><?php echo e(t('contracts.chain_ok', (int)$clmChain['count'])); ?></span>
                        <?php else: ?>
                        <span class="clm-chain-bad"><?php echo e(t('contracts.chain_broken', (int)$clmChain['broken_at'])); ?></span>
                        <?php endif; ?>
                    </p>
                    <table class="vendor-table" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.col_when')); ?></th><th><?php echo e(t('contracts.col_who')); ?></th><th><?php echo e(t('contracts.col_what')); ?></th><th>IP</th></tr></thead>
                        <tbody>
                        <?php foreach ($clmEvents as $ev): ?>
                        <tr data-event="<?php echo e($ev['event']); ?>">
                            <td style="white-space:nowrap;"><?php echo e(ContractService::localTime($ev['created_at'])); ?></td>
                            <td><?php echo e($ev['user_name'] ?: '-'); ?></td>
                            <td><?php echo e(clmEventText($ev, $userNames)); ?></td>
                            <td class="clm-mono"><?php echo e($ev['ip_address']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
    <script src="app/js/contract-sign-designer.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
