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
$clmId = (int)($_GET['id'] ?? $_POST['contract_id'] ?? 0);
// Access given only to approve ends with the decision: that person sees that it was recorded, not a refusal.
if (in_array($session->get('contracts_flash')[1] ?? '', ['contracts.ap_decided_approved', 'contracts.ap_decided_rejected'], true) && !(ContractService::canView($clmCtx) && (new ContractService($db))->get($clmId))) require __DIR__ . '/includes/pages/legal-contract/approval-done.php';
// Someone who may take exceptional access reaches this page for that purpose, even with no CLM role.
if (!ContractService::enabled() || !(ContractService::canView($clmCtx) || ContractPolicy::mayBreakGlass($clmCtx))) {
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
$clm = $clmId ? $clmSvc->get($clmId) : null;
// Opened only through temporary read access: from here on this request reads as someone without a contract role.
if ($clm && ContractPolicy::readOnly($db, $clmCtx, $clm)) {
    $clmCtx = ContractPolicy::readerCtx($clmCtx);
    ContractPolicy::setActor($clmCtx);
}
// Imported, not activated yet (only its importer and administrators get here): read only, with Activate and Delete.
$clmCtxFull = $clmCtx;
$clmInactive = $clm && !empty($clm['inactive']);
if ($clmInactive) $clmCtx = ContractPolicy::readerCtx($clmCtx) + ['inactive_view' => true];
if (!$clm) {
    // The contract exists but this user may not open it: a notice that names nothing, and exceptional access.
    $clmStub = $clmId ? $clmSvc->stub($clmId) : null;
    if ($clmStub) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['op'] ?? '') === 'access_exceptional') {
            $flash = ['err', 'contracts.err_csrf'];
            if (isset($_POST['csrf_token']) && $security->validateCSRFToken($_POST['csrf_token'])) {
                try {
                    $until = (new ContractAccessService($db, $clmSvc))->breakGlass($clmCtx, $clmId, (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contracts.xa_taken'];
                } catch (Throwable $e) {
                    $m = $e->getMessage();
                    if (!str_starts_with($m, 'contracts.')) { error_log('exceptional access: ' . $m); $m = 'contracts.err_generic'; }
                    $flash = ['err', $m];
                }
            }
            $session->set('contracts_flash', $flash);
            header('Location: legal-contract.php?id=' . $clmId . ($flash[0] === 'ok' ? '#access' : ''));
            exit;
        }
        // A new token only after the posted one was checked: generating one replaces it.
        $csrfToken = $security->generateCSRFToken();
        require __DIR__ . '/includes/pages/legal-contract/restricted.php';
        exit;
    }
    http_response_code(404);
    die(e(t('contracts.err_not_found')));
}
$clmLegalSide = ContractService::isLegalSide($clmCtx);
$clmRenewSvc = new ContractRenewalService($db, $clmSvc);

require __DIR__ . '/includes/pages/legal-contract/helpers.php';
require __DIR__ . '/includes/pages/legal-contract/actions.php';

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
// Duties whose holder can no longer act (account deactivated, deleted or out of the role): the legal side reassigns.
$clmDutySvc = new ContractIdentityService($db, $clmSvc);
$clmDuties = $clmLegalSide ? $clmDutySvc->forContract($clmId) : [];
if ($clmDuties && $clmDutySvc->tidy() > 0) $clmDuties = $clmDutySvc->forContract($clmId);
// Access: restricted or not, who is on the access list, and whether this user is here on exceptional access.
$clmAccSvc = new ContractAccessService($db, $clmSvc);
$clmAccList = $clmAccSvc->accessList($clmId);
// Temporary read access is shown on its own; it is not a place on the access list.
$clmReadList = array_values(array_filter($clmAccList, fn($g) => $g['kind'] === 'read'));
$clmAccList = array_values(array_filter($clmAccList, fn($g) => $g['kind'] !== 'read'));
$clmReadOnly = !empty($clmCtx['read_only']);
$clmMayGiveRead = ContractAccessService::mayDelegateRead($clmCtx);
$clmReadMine = null;
foreach ($clmReadList as $rg) if ((int)$rg['user_id'] === (int)$clmCtx['uid']) $clmReadMine = $rg;
// Requests for read access made from the vendor's page: answered by whoever may give read access here.
$clmReadRequests = ($clmMayGiveRead && !$clmReadOnly) ? $clmAccSvc->readRequests($clmId) : [];
$clmPeople = new ContractPeople($db, $clmSvc);
$clmAccMine = null;
foreach ($clmAccList as $ag) if ($ag['kind'] === 'exceptional' && (int)$ag['user_id'] === (int)$clmCtx['uid']) $clmAccMine = $ag;
// Approval packages: who approved which exact version.
$clmApSvc = new ContractApprovalService($db, $clmSvc);
$clmApPackages = $clmApSvc->forContract($clmId);
$clmApCurrent = $clmApSvc->current($clmId);
$clmApNewest = $clmVersions ? $clmVersions[0] : null;
$clmApCanManage = $clmLegalSide && !in_array($clm['status'], ContractService::NO_UPLOAD, true);
// Approval rules: what applies to this contract, who can answer for each rule, and whether an approved package still stands.
$clmApRouting = new ContractApprovalRouting($db);
$clmApRules = $clmApCanManage ? array_map(fn($r) => $r + ['eligible' => $clmPeople->find($clmCtx, 'rule', '', $clm, (int)$r['id'], 1)], $clmApRouting->matched($clm)) : [];
$clmApNeed = (bool)$clmApRouting->matched($clm);
$clmApStanding = ($clmApCurrent && $clmApCurrent['status'] === 'approved') ? $clmApRouting->standing($clm, $clmApCurrent) : '';
$clmPartyNames = $clmCanEdit ? $clmSvc->counterpartySuggestions() : [];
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
$clmParents = $clmRenewCan ? $clmRenewSvc->parentCandidates($clmId, $clm['vendor_request_id'] ? (int)$clm['vendor_request_id'] : null) : [];
// The current parent is always offered, so saving the form never drops it silently.
if ($clmRenewCan && $clm['parent_contract_id'] && !in_array((int)$clm['parent_contract_id'], array_map('intval', array_column($clmParents, 'id')), true)) {
    // Not when the parent is a restricted contract this user may not open: the link is kept without naming it.
    [$clmPw, $clmPp] = ContractPolicy::actorScope('c');
    $clmCurParent = $db->fetchOne("SELECT c.id, c.title, c.contract_type, v.vendor_name FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id WHERE c.id = :id AND $clmPw",
                                  [':id' => (int)$clm['parent_contract_id']] + $clmPp);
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
$clmNotices = (new ContractNoticeService($db, $clmSvc))->forContract($clmId);
$clmNoticeEnding = ContractNoticeService::ending($clmNotices);
// Notice letters: drafts are legal only; hand-off targets and the mail switch matter only to the legal side.
$clmLetterSvc = new ContractNoticeLetter($db, $clmSvc);
$clmLetters = in_array($clm['status'], ContractService::CLOSED, true) ? $clmLetterSvc->forContract($clmCtx, $clmId) : [];
$clmLetterOwner = $clmLegalSide ? $clmLetterSvc->handoffSuggestion($clm) : '';
$clmMailOn = $clmLegalSide && $clmLetterSvc->mailOn();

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
$clmRiskPick = ContractReviewService::pickable($clmRiskSt);
$clmDrafts = $clmAiOn && $clmLegalSide && $clmCanUpload ? $clmAiSvc->pendingDrafts($clmId) : [];
// Drafts that never went in and no longer fit, unless a later review found the clause covered.
$clmRiskDone = array_column(array_filter($clmRiskProt, fn($p) => in_array($p['status'], ['meets', 'fallback'], true)), 'key');
$clmDraftsLeft = $clmAiOn && $clmLegalSide && $clmCanUpload ? array_diff_key($clmAiSvc->leftDrafts($clmId), array_flip($clmRiskDone)) : [];
$clmRunbooks = ContractRunbooks::forContract($db, $clmSvc, $clmRiskSt, $clm);
$clmRbDomain = $clmRunbooks ? ContractRunbooks::vendorDomain($db, $clm) : '';
// Where a drafted new clause goes, in words.
$clmClausePlace = fn(string $at): string => $at === '' ? t('contracts.vr_after_auto') : t('contracts.sug_after_para', mb_strimwidth($at, 0, 120, '...'));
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
$clmRev = ['groups' => [], 'other' => 0]; $clmRevSilent = []; $clmRevOurs = [];
$clmCanResolve = $clmLatest && $clmLatest['mime_type'] !== ContractService::PDF && $clmSvc->canResolve($clmCtx, $clm);
if ($clmCanResolve) {
    try { $clmRev = $clmSvc->revisions($clmId, (int)$clmLatest['id']); } catch (Throwable $e) { $clmCanResolve = false; }
    $clmRevOurs = $clmSvc->ownRevisions($clmId, $clmLatest, $clmRev['groups']);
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
    array_map(fn($e) => (int)(json_decode((string)$e['detail'], true)['user_id'] ?? 0), $clmEvents),
    array_merge([], ...array_map(fn($p) => array_map(fn($a) => (int)$a['user_id'], $p['approvers']), $clmApPackages)))));
if ($userIds) {
    foreach ($db->fetchAll("SELECT id, full_name, username FROM users WHERE id IN (" . implode(',', array_map('intval', $userIds)) . ")") as $u) {
        $userNames[(int)$u['id']] = $u['full_name'] ?: $u['username'];
    }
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
<?php require __DIR__ . '/includes/pages/legal-contract/style.php'; ?>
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
                    <?php if ($clmSigCan && $clmSigBlock === ''): ?><a class="clm-btn" href="#signSend" id="clmSendSign"><?php echo e(t('contracts.sign_send_btn')); ?></a>
                    <?php elseif ($clmPortalCan && $clmVersions && $clm['status'] !== 'ready_for_signature'): ?><a class="clm-btn" href="#p_email" id="clmSendVendor"><?php echo e(t('contracts.send_vendor')); ?></a><?php endif; ?>
                </div>

<?php require __DIR__ . '/includes/pages/legal-contract/next-step.php'; require __DIR__ . '/includes/pages/legal-contract/tabs.php'; require __DIR__ . '/includes/pages/legal-contract/cards/timeline.php'; ?>
                <?php if ($clmFlash): ?>
                <div class="clm-banner <?php echo $clmFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" role="<?php echo $clmFlash[0] === 'ok' ? 'status' : 'alert'; ?>" id="clmFlash"><?php $clmFl = [t((string)$clmFlash[1]), (string)($clmFlash[2] ?? '')]; echo e(str_contains($clmFl[0], '%s') ? str_replace('%s', $clmFl[1], $clmFl[0]) : $clmFl[0] . ($clmFl[1] !== '' ? ' (' . $clmFl[1] . ')' : '')); ?></div>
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

                <?php if ($clmDuties): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/duties.php'; ?>
                <?php endif; ?>
                <?php if ($clmAccMine): ?>
                <div class="clm-banner clm-banner-lock" id="clmExceptional"><?php echo e(t('contracts.xa_banner', ContractService::localTime($clmAccMine['expires_at']))); ?></div>
                <?php endif; ?>
                <?php if ($clmSigVersion && !in_array($clm['status'], ContractService::CLOSED, true)): ?>
                <div class="clm-banner clm-banner-sign" id="clmSignLock"><?php echo e(t('contracts.banner_signature', (int)$clmSigVersion['version_no'], substr($clmSigVersion['sha256'], 0, 16))); ?></div>
                <?php elseif (in_array($clm['status'], ContractService::LEGAL_HOLD, true) && !$clmLegalSide): ?>
                <div class="clm-banner clm-banner-lock" id="clmLegalLock"><?php echo e($clmIsDelegate ? t('contracts.banner_delegate') : t('contracts.banner_view_only')); ?></div>
                <?php endif; ?>

                <div class="clm-card" id="details">
                    <dl class="clm-meta">
                        <div><dt><?php echo e(t('contracts.f_type')); ?></dt><dd><?php echo e(t('contracts.type_' . $clm['contract_type'])); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.col_party')); ?></dt><dd>
                            <?php if ($clm['vendor_request_id']): ?><a href="vendor-onboarding.php?id=<?php echo (int)$clm['vendor_request_id']; ?>"><?php echo e($clm['vendor_name']); ?></a><?php if ($clm['counterparty_name'] !== ''): ?> (<?php echo e($clm['counterparty_name']); ?>)<?php endif; ?>
                            <?php else: ?><?php echo e($clm['counterparty_name']); ?><?php endif; ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_owner')); ?></dt><dd><?php echo e($clm['owner_name'] ?: '-'); ?></dd></div>
                        <div><dt><?php echo e(t('contracts.f_proc_owner')); ?></dt><dd id="sumProcOwner"><?php echo e($clm['procurement_owner_name'] ?: '-'); ?></dd></div>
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
                                <div><label for="d_vendor"><?php echo e(t('contracts.f_vendor')); ?></label>
                                <?php $vpId = 'd_vendor'; $vpVendorId = (int)$clm['vendor_request_id']; $vpContract = $clmId; $vpVendorName = (string)($clm['vendor_name'] ?? '');
                                require __DIR__ . '/includes/pages/legal-contract/vendor-picker.php'; ?></div>
                                <div><label for="d_party"><?php echo e(t('contracts.f_counterparty')); ?></label><input id="d_party" name="counterparty_name" maxlength="255" list="d_party_list" autocomplete="off" value="<?php echo e($clm['counterparty_name']); ?>">
                                    <datalist id="d_party_list"><?php foreach ($clmPartyNames as $pn): ?><option value="<?php echo e($pn); ?>"></option><?php endforeach; ?></datalist></div>
                                <div><label for="d_value"><?php echo e(t('contracts.f_value')); ?></label><input id="d_value" name="contract_value" inputmode="decimal" value="<?php echo e((string)$clm['contract_value']); ?>"></div>
                                <div><label for="d_cur"><?php echo e(t('contracts.f_currency')); ?></label><input id="d_cur" name="currency" maxlength="3" value="<?php echo e($clm['currency']); ?>"></div>
                                <div><label for="d_eff"><?php echo e(t('contracts.f_effective')); ?></label><input id="d_eff" type="date" name="effective_date" value="<?php echo e((string)$clm['effective_date']); ?>"></div>
                                <div><label for="d_exp"><?php echo e(t('contracts.f_expiration')); ?></label><input id="d_exp" type="date" name="expiration_date" value="<?php echo e((string)$clm['expiration_date']); ?>"></div>
                                <?php if ($clmLegalSide): ?>
                                <div><label for="d_owner"><?php echo e(t('contracts.f_owner')); ?></label><?php
                                $pp = ['id' => 'd_owner', 'name' => 'legal_owner_id', 'role' => 'legal_owner', 'contract' => $clmId, 'value' => (int)$clm['legal_owner_id'], 'label' => $clmPeople->name((int)$clm['legal_owner_id']), 'none' => t('contracts.f_owner_none')];
                                require __DIR__ . '/includes/pages/legal-contract/people-picker.php'; ?></div>
                                <?php endif; ?>
                                <?php if ($clmRenewCan): ?>
                                <div><label for="d_powner"><?php echo e(t('contracts.f_proc_owner')); ?></label><?php
                                $pp = ['id' => 'd_powner', 'name' => 'procurement_owner_id', 'role' => 'procurement_owner', 'contract' => $clmId, 'value' => (int)$clm['procurement_owner_id'], 'label' => $clmPeople->name((int)$clm['procurement_owner_id']), 'none' => t('contracts.f_owner_none')];
                                require __DIR__ . '/includes/pages/legal-contract/people-picker.php'; ?></div>
                                <?php endif; ?>
                                <div class="wide"><label for="d_desc"><?php echo e(t('contracts.f_description')); ?></label><textarea id="d_desc" name="description" rows="3" maxlength="5000"><?php echo e((string)$clm['description']); ?></textarea></div>
                            </div>
                            <button type="submit" class="clm-btn" style="margin-top:10px;"><?php echo e(t('contracts.save')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>

                <?php require __DIR__ . '/includes/pages/legal-contract/cards/renewal.php'; ?>
                <?php require __DIR__ . '/includes/pages/legal-contract/cards/terms.php'; ?>
                <?php require __DIR__ . '/includes/pages/legal-contract/cards/obligations.php'; ?>
                <?php require __DIR__ . '/includes/pages/legal-contract/cards/service-credits.php'; ?>

                <?php if ($clmRunbooks): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/runbooks.php'; ?>
                <?php endif; ?>

                <?php if ($clmDrafts || $clmDraftsLeft) require __DIR__ . '/includes/pages/legal-contract/cards/ai-drafts.php'; ?>
                <?php require __DIR__ . '/includes/pages/legal-contract/cards/vendor-risk.php'; ?>
                <?php require __DIR__ . '/includes/pages/legal-contract/cards/insurance.php'; ?>

<?php require __DIR__ . '/includes/pages/legal-contract/cards/hold.php'; ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/deletion.php'; ?>
                <?php if ($clmTransitions): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/status-card.php'; ?>
                <?php endif; ?>

                <?php if ($clmExec && (in_array($clm['status'], ContractService::CLOSED, true) || $clmExec['assurance'] === 'rescinded')): require __DIR__ . '/includes/pages/legal-contract/cards/execution.php'; endif; ?>

<?php require __DIR__ . '/includes/pages/legal-contract/cards/versions.php'; ?>
<?php if ($clmVersions && ($clmApPackages || $clmApCanManage)): require __DIR__ . '/includes/pages/legal-contract/cards/approvals.php'; endif; ?>


                <?php if ($clmCanResolve && ($clmRev['groups'] || $clmRevSilent)): $lv = (int)$clmLatest['version_no']; ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/their-changes.php'; ?>
                <?php endif; ?>

                <?php if ($clmVersions): $cvRow = $clmById[$clmCv]; $cvWord = $cvRow['mime_type'] !== ContractService::PDF;
                    $cvInternal = count(array_filter($clmComments, fn($x) => $x['visibility'] === 'internal')); ?>
                <?php if ($clmSigShow): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/signatures.php'; ?>
                <?php endif; ?>

<?php require __DIR__ . '/includes/pages/legal-contract/cards/portal.php'; ?>

<?php require __DIR__ . '/includes/pages/legal-contract/cards/comments.php'; ?>
                <?php endif; ?>

                <?php if ($clmAiOption && $clmVersions): $frNewestNo = (int)$clmVersions[0]['version_no'];
                    $frCanDraft = $clmAiOn && $clmLegalSide && $clmCanUpload && $clmVersions[0]['mime_type'] !== ContractService::PDF; ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/final-review.php'; ?>
                <?php endif; ?>

                <?php if ($clmAiOption): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/ai-review.php'; ?>
                <?php endif; ?>

                <?php if ($clmAiOption && $clmLegalSide && $clmVersions): $askV = (int)($clmById[$clmAiVid]['version_no'] ?? 0); ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/ai-ask.php'; ?>
                <?php endif; ?>

                <?php if (count($clmVersions) >= 2): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/compare.php'; ?>
                <?php endif; ?>

                <?php if ($clmLegalSide): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/delegation.php'; ?>
                <?php endif; ?>
                <?php if ($clmLegalSide || (int)$clm['restricted'] === 1 || $clmMayGiveRead || $clmReadOnly): ?>
<?php require __DIR__ . '/includes/pages/legal-contract/cards/access.php'; ?>
                <?php endif; ?>

<?php require __DIR__ . '/includes/pages/legal-contract/cards/activity.php'; ?>
                <script src="app/js/contract-tabs.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
    <script src="app/js/contract-clause-batch.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/contract-sign-designer.js?v=7" nonce="<?php echo cspNonce(); ?>"></script>
    <?php if ($clmAiCanRun) require __DIR__ . '/includes/pages/legal-contract/cards/ai-progress.php'; ?>
    <script src="app/js/vendor-picker.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/people-picker.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
