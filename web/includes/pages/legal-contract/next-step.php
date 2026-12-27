<?php
// Legal contract page: one line above the tabs saying what to do next, or who the contract waits on (ContractNextStep).
// Page scope variables; see legal-contract.php. The timeline card uses the same $tlWaits.
$tlWaits = $clmInactive ? [] : ((new ContractTimeline($db, $clmSvc))->waits([$clm])[(int)$clmId] ?? []);
$nsNew = (int)($clmVersions[0]['id'] ?? 0);
$ns = $clmInactive || $clmReadOnly ? null : ContractNextStep::find([
    'uid' => (int)$clmCtx['uid'], 'status' => (string)$clm['status'], 'legal' => $clmLegalSide, 'upload' => $clmCanUpload,
    'portal' => $clmPortalCan, 'to_legal' => !$clmLegalSide && in_array('legal_review', $clmTransitions, true),
    'newest' => (int)($clmVersions[0]['version_no'] ?? 0), 'waits' => $tlWaits, 'drafts' => count($clmDrafts),
    'theirs' => $clmCanResolve && ($clmLatest['source'] ?? '') === 'counterparty' ? count($clmRev['groups']) - count(array_filter($clmRevOurs)) : 0,
    'ai' => $clmAiCanRun ? ($clmAiLatest[$nsNew]['status'] ?? '') === 'completed' : null, 'final' => $clmFrReq ? !empty($clmFrPass[$nsNew]) : null,
    'rules' => $clmApNeed, 'approved' => $clmApCurrent && $clmApCurrent['status'] === 'approved' && $clmApStanding === '' && (int)$clmApCurrent['version_id'] === $nsNew,
    'sent' => (bool)$clmPortalLinks, 'block' => $clmSigBlock,
    'notice' => ($clmStanding['key'] ?? '') === 'notice' && $clmStanding['days'] <= 90 && !$clm['renewal_decision'] ? (int)$clmStanding['days'] : null,
]);
if ($ns):
    [$nsStep, $nsGo, $nsNo, $nsMine] = $ns;
    $nsText = $nsStep === 'wait' ? implode('; ', array_map(fn($w) => ($w['name'] !== '' ? $w['name'] : t('contracts.tl_nobody')) . ' (' . t('contracts.tk_' . $w['kind']) . ')', array_slice($tlWaits, 0, 3)))
            : ($nsStep === 'blocked' ? t($clmSigBlock) : ($nsNo !== null ? t('contracts.ns_' . $nsStep, $nsNo) : t('contracts.ns_' . $nsStep))); ?>
                <div class="clm-next<?php echo $nsMine ? '' : ' clm-next-wait'; ?>" id="clmNext" data-step="<?php echo e($nsStep); ?>">
                    <strong><?php echo e(t($nsMine ? 'contracts.ns_heading' : 'contracts.ns_waiting')); ?></strong>
                    <span><?php echo e($nsText); ?></span>
                    <a href="<?php echo e((str_contains($nsGo, '.php') ? '' : '#') . $nsGo); ?>"><?php echo e(t($nsMine ? 'contracts.ns_go' : 'contracts.ns_see')); ?></a>
                </div>
<?php endif; ?>
