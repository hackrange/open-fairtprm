<?php /*
   shadow-saas-posture.php: Sidebar, header, the posture overview or check detail, and modals. Included in place;
   runs in the page's scope.
*/ ?>
<body>
    <div class="page">
        <?php renderImpersonationBanner(); ?>
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'shadow_saas_posture'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <main class="main-content">
                <?php $ssTab = 'posture'; $ssPostureOnly = $postureScoped; include __DIR__ . '/../../../partials/shadow-saas-tabs.php'; ?>

                <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

                <?php if (!$gripEnabled): ?>
                    <h1 class="page-title"><?php echo e(t('shadow-saas-posture.title')); ?></h1>
                    <div class="pp-empty"><?php echo e(t('shadow-saas-posture.grip_disabled')); ?></div>

                <?php elseif ($check): ?>
                    <!-- ===== Single check: violating entities, live from Grip ===== -->
                    <div class="pp-head">
                        <div>
                            <h1 class="page-title" style="margin:0;"><?php echo e($check['posture_check_id'] ?? ''); ?>
                                <span class="pp-pill st-<?php echo e($check['status'] ?? ''); ?>"><?php echo e($check['status'] ?? ''); ?></span>
                                <span class="pp-pill sev-<?php echo e($check['severity'] ?? ''); ?>"><?php echo e($check['severity'] ?? ''); ?></span>
                            </h1>
                            <p><?php echo e($check['description'] ?? ''); ?></p>
                            <p class="pp-tenant"><?php echo e(trim(($check['tenant_name'] ?? '') . ' · ' . ($check['security_domain'] ?? ''), ' ·')); ?></p>
                        </div>
                        <a class="pp-btn secondary" href="shadow-saas-posture.php">&larr; <?php echo e(t('shadow-saas-posture.back_to_posture')); ?></a>
                    </div>

                    <h2 style="font-size:16px;font-weight:600;color:#1f2937;margin:0 0 10px;"><?php echo e(t('shadow-saas-posture.findings_heading')); ?>
                        <?php if ($check['findings_count'] !== null): ?><span class="pp-muted">(<?php echo (int)$check['findings_count']; ?>)</span><?php endif; ?></h2>
                    <p class="pp-muted" style="font-size:13px;margin:0 0 12px;"><?php echo e(t('shadow-saas-posture.findings_live_note')); ?></p>

                    <?php if (($check['status'] ?? '') === 'Waived'): ?>
                        <div class="alert alert-info"><?php echo e(t('shadow-saas-waiver.check_waived', (string)($check['grip_status'] ?? 'Fail'))); ?></div>
                    <?php endif; ?>
                    <?php if ($findingsError): ?>
                        <div class="alert alert-danger"><?php echo e($findingsError); ?></div>
                    <?php elseif (!$findings): ?>
                        <div class="pp-empty"><?php echo e(t('shadow-saas-posture.no_findings')); ?></div>
                    <?php else: ?>
                        <?php if ($canRequest): ?><p class="pp-muted" style="font-size:13px;margin:0 0 8px;"><?php echo e(t('shadow-saas-waiver.request_note')); ?></p><?php endif; ?>
                        <?php if ($canSelectFindings): ?>
                        <form method="POST" id="ppWaiveForm" class="pp-waive">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="<?php echo $canManage ? 'waive_findings' : 'request_waiver'; ?>">
                            <input type="hidden" name="check_uuid" value="<?php echo e($viewId); ?>">
                            <label for="ppJustification"><?php echo e(t('shadow-saas-waiver.justification_label')); ?></label>
                            <textarea id="ppJustification" name="justification" rows="2" minlength="<?php echo (int)GripService::WAIVER_JUSTIFICATION_MIN; ?>" maxlength="<?php echo (int)GripService::WAIVER_JUSTIFICATION_MAX; ?>" required placeholder="<?php echo e(t('shadow-saas-waiver.justification_placeholder')); ?>"></textarea>
                            <div class="pp-waive-row">
                                <label for="ppExpires"><?php echo e(t('shadow-saas-waiver.expires_label')); ?></label>
                                <input type="date" id="ppExpires" name="expires_at" value="<?php echo e(date('Y-m-d', strtotime('+1 year'))); ?>" min="<?php echo e(date('Y-m-d')); ?>" max="<?php echo e(date('Y-m-d', strtotime('+3 years'))); ?>">
                                <span class="pp-muted"><?php echo e(t('shadow-saas-waiver.expires_help')); ?></span>
                                <button type="submit" class="pp-btn" id="ppWaiveBtn" data-confirm="<?php echo e(t($canManage ? 'shadow-saas-waiver.confirm' : 'shadow-saas-waiver.request_confirm')); ?>"><?php echo e(t($canManage ? 'shadow-saas-waiver.waive_selected' : 'shadow-saas-waiver.request_selected')); ?></button>
                            </div>
                        <?php endif; ?>
                        <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead><tr>
                                <?php if ($canSelectFindings): ?><th style="width:34px;"><input type="checkbox" id="ppWaiveAll" aria-label="<?php echo e(t('shadow-saas-waiver.select_all')); ?>"></th><?php endif; ?>
                                <th><?php echo e(t('shadow-saas-posture.col_entity')); ?></th>
                                <th><?php echo e(t('shadow-saas-posture.col_entity_type')); ?></th>
                                <th><?php echo e(t('shadow-saas-posture.col_status')); ?></th>
                                <th><?php echo e(t('shadow-saas-posture.col_violating')); ?></th>
                                <th><?php echo e(t('shadow-saas-posture.col_last_detected')); ?></th>
                                <th><?php echo e(t('shadow-saas-posture.col_details')); ?></th>
                                <th><?php echo e(t('shadow-saas-waiver.col_waiver')); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($findings as $f): if (!is_array($f)) continue;
                                $extra = is_array($f['extraData'] ?? null) ? array_slice($f['extraData'], 0, 6, true) : [];
                                $fKey = GripService::findingKey($f);
                                $fW = $checkWaivers[$fKey] ?? null;
                                $fR = $fW ? null : ($checkRequests[$fKey] ?? null);
                            ?>
                                <tr<?php echo $fW ? ' class="pp-waived"' : ''; ?>>
                                    <?php if ($canSelectFindings): ?><td><?php if (!$fW && !$fR): ?><input type="checkbox" class="pp-waive-box" name="finding_keys[]" value="<?php echo e($fKey); ?>" form="ppWaiveForm" aria-label="<?php echo e(t('shadow-saas-waiver.select_one')); ?>"><?php endif; ?></td><?php endif; ?>
                                    <td><strong><?php echo e((string)($f['displayName'] ?? ($f['entityIdentifier'] ?? ''))); ?></strong>
                                        <?php if (!empty($f['entityIdentifier']) && ($f['entityIdentifier'] ?? '') !== ($f['displayName'] ?? '')): ?><div class="pp-tenant"><?php echo e((string)$f['entityIdentifier']); ?></div><?php endif; ?></td>
                                    <td><?php echo e(trim(($f['entityCategory'] ?? '') . ' / ' . ($f['entityType'] ?? ''), ' /')); ?></td>
                                    <td><?php echo e((string)($f['status'] ?? '')); ?></td>
                                    <td><?php echo !empty($f['isCurrentlyViolating']) ? '<span class="pp-pill st-Fail">' . e(t('shadow-saas-posture.yes')) . '</span>' : '<span class="pp-pill st-Pass">' . e(t('shadow-saas-posture.no')) . '</span>'; ?></td>
                                    <td><?php echo ppDate($f['lastDetectedAt'] ?? null); ?></td>
                                    <td><?php if ($extra): ?><dl class="pp-kv"><?php foreach ($extra as $k => $v): ?><dt><?php echo e((string)$k); ?></dt><dd><?php echo e(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_SLASHES)); ?></dd><?php endforeach; ?></dl><?php else: ?><span class="pp-muted">&mdash;</span><?php endif; ?></td>
                                    <td><?php if ($fW): ?>
                                        <span class="pp-pill st-Waived"><?php echo e(t('shadow-saas-posture.status_waived')); ?></span>
                                        <div class="pp-waiver-note"><?php echo e($fW['justification']); ?></div>
                                        <div class="pp-tenant"><?php echo e(t('shadow-saas-waiver.by', (string)($fW['waived_by_name'] ?? '-'), date('M j, Y', strtotime((string)$fW['waived_at'])))); ?><?php if (!empty($fW['expires_at'])): ?> &middot; <?php echo e(t('shadow-saas-waiver.until', date('M j, Y', strtotime((string)$fW['expires_at'])))); ?><?php endif; ?></div>
                                        <?php if (isset($waiverRequesters[(int)$fW['id']])): $wr = $waiverRequesters[(int)$fW['id']]; ?><div class="pp-tenant"><?php echo e(t('shadow-saas-waiver.requested_by', (string)($wr['requested_by_name'] ?? '-'), date('M j, Y', strtotime((string)$wr['requested_at'])))); ?></div><?php endif; ?>
                                        <?php if ($canManage): ?><button type="submit" form="ppRevoke<?php echo (int)$fW['id']; ?>" class="pp-chip pp-revoke" data-confirm="<?php echo e(t('shadow-saas-waiver.revoke_confirm')); ?>"><?php echo e(t('shadow-saas-waiver.revoke')); ?></button><?php endif; ?>
                                    <?php elseif ($fR): ?>
                                        <span class="pp-pill st-Requested"><?php echo e(t('shadow-saas-waiver.pending_approval')); ?></span>
                                        <div class="pp-tenant"><a href="#ppReq<?php echo (int)$fR['id']; ?>"><?php echo e(t('shadow-saas-waiver.requested_by', (string)($fR['requested_by_name'] ?? '-'), date('M j, Y', strtotime((string)$fR['requested_at'])))); ?></a></div>
                                    <?php else: ?><span class="pp-muted">&mdash;</span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                        <?php if ($canSelectFindings): ?></form><?php endif; ?>
                        <?php if ($canManage): ?>
                        <?php foreach ($checkWaivers as $cw): ?>
                        <form method="POST" id="ppRevoke<?php echo (int)$cw['id']; ?>" class="pp-hidden-form">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="revoke_waiver">
                            <input type="hidden" name="waiver_id" value="<?php echo (int)$cw['id']; ?>">
                        </form>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($checkRequests): ?>
                        <div class="pp-card pp-requests" id="ppRequests">
                            <h3><?php echo e(t('shadow-saas-waiver.pending_requests_heading', count($checkRequests))); ?></h3>
                            <?php if ($canApprove): ?><p class="pp-muted" style="font-size:13px;margin:0 0 8px;"><?php echo e(t('shadow-saas-waiver.approve_note')); ?></p><?php endif; ?>
                            <?php foreach ($checkRequests as $rq): ?>
                            <div class="pp-req" id="ppReq<?php echo (int)$rq['id']; ?>">
                                <div><strong><?php echo e((string)($rq['entity_label'] ?: '-')); ?></strong></div>
                                <div class="pp-waiver-note"><?php echo e((string)$rq['justification']); ?></div>
                                <div class="pp-tenant"><?php echo e(t('shadow-saas-waiver.requested_by', (string)($rq['requested_by_name'] ?? '-'), date('M j, Y', strtotime((string)$rq['requested_at'])))); ?><?php if (!empty($rq['expires_at'])): ?> &middot; <?php echo e(t('shadow-saas-waiver.until', date('M j, Y', strtotime((string)$rq['expires_at'])))); ?><?php endif; ?></div>
                                <?php if ($canApprove): ?>
                                <div class="pp-req-actions">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="approve_waiver_request">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$rq['id']; ?>">
                                        <button type="submit" class="pp-btn" data-confirm="<?php echo e(t('shadow-saas-waiver.approve_confirm')); ?>"><?php echo e(t('shadow-saas-waiver.approve')); ?></button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="reject_waiver_request">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$rq['id']; ?>">
                                        <input type="text" name="decision_note" maxlength="2000" placeholder="<?php echo e(t('shadow-saas-waiver.reject_reason_placeholder')); ?>" aria-label="<?php echo e(t('shadow-saas-waiver.reject_reason_placeholder')); ?>">
                                        <button type="submit" class="pp-btn secondary" data-confirm="<?php echo e(t('shadow-saas-waiver.reject_confirm')); ?>"><?php echo e(t('shadow-saas-waiver.reject')); ?></button>
                                    </form>
                                </div>
                                <?php elseif ($canRequest && (int)$rq['requested_by'] === (int)$user['id']): ?>
                                <div class="pp-req-actions">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="withdraw_waiver_request">
                                        <input type="hidden" name="request_id" value="<?php echo (int)$rq['id']; ?>">
                                        <button type="submit" class="pp-btn secondary" data-confirm="<?php echo e(t('shadow-saas-waiver.withdraw_confirm')); ?>"><?php echo e(t('shadow-saas-waiver.withdraw')); ?></button>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="pp-pager">
                            <?php if ($fPage > 1): ?><a class="pp-chip" href="?<?php echo e(http_build_query(['id' => $viewId, 'page' => $fPage - 1])); ?>">&larr; <?php echo e(t('shadow-saas-posture.prev')); ?></a><?php endif; ?>
                            <span><?php echo e(t('shadow-saas-posture.page_n', $fPage)); ?></span>
                            <?php if (count($findings) >= $fPer): ?><a class="pp-chip" href="?<?php echo e(http_build_query(['id' => $viewId, 'page' => $fPage + 1])); ?>"><?php echo e(t('shadow-saas-posture.next')); ?> &rarr;</a><?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- ===== Overview ===== -->
                    <div class="pp-head">
                        <div>
                            <h1 class="page-title" style="margin:0;"><?php echo e(t('shadow-saas-posture.title')); ?></h1>
                            <p><?php echo e(t('shadow-saas-posture.intro')); ?></p>
                            <?php if ($lastSynced): ?><p class="pp-tenant"><?php echo e(t('shadow-saas-posture.last_synced', date('M j, Y g:i A', strtotime($lastSynced)))); ?></p><?php endif; ?>
                        </div>
                        <?php if ($canManage): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="refresh_posture">
                            <button type="submit" class="pp-btn"><?php echo e(t('shadow-saas-posture.refresh')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>

                    <?php if (!$checks): ?>
                        <div class="pp-empty"><?php echo e(t($postureScoped && !$postureScope ? 'shadow-saas-posture.no_tenants_granted' : 'shadow-saas-posture.no_data')); ?></div>
                    <?php else: ?>
                    <div class="pp-cards">
                        <div class="pp-card" id="pp-score">
                            <h3><?php echo e(t('shadow-saas-posture.general_score')); ?></h3>
                            <div class="pp-score"><?php echo $score; ?>%<small><?php echo (int)$ppCounts['Pass']; ?>/<?php echo (int)($ppCounts['Pass'] + $ppCounts['Fail']); ?></small></div>
                            <?php $tot = max(1, $ppCounts['Pass'] + $ppCounts['Fail']); ?>
                            <div class="pp-bar"><span class="p" style="width:<?php echo round(100 * $ppCounts['Pass'] / $tot, 2); ?>%"></span><span class="f" style="width:<?php echo round(100 * $ppCounts['Fail'] / $tot, 2); ?>%"></span></div>
                            <div class="pp-legend">
                                <span><span class="pp-dot" style="background:var(--pp-pass)"></span><?php echo e(t('shadow-saas-posture.pass')); ?> <?php echo (int)$ppCounts['Pass']; ?></span>
                                <span><span class="pp-dot" style="background:var(--pp-fail)"></span><?php echo e(t('shadow-saas-posture.fail')); ?> <?php echo (int)$ppCounts['Fail']; ?></span>
                                <span><span class="pp-dot" style="background:#d1d5db"></span><?php echo e(t('shadow-saas-posture.not_evaluated')); ?> <?php echo (int)($ppCounts['Undetectable'] + $ppCounts['Excluded'] + $ppCounts['Pending']); ?></span>
                                <?php if ($ppCounts['Waived'] > 0): ?><span><span class="pp-dot" style="background:#a78bfa"></span><?php echo e(t('shadow-saas-posture.status_waived')); ?> <?php echo (int)$ppCounts['Waived']; ?></span><?php endif; ?>
                            </div>
                            <?php if ($ppCounts['Waived'] > 0): ?><div class="pp-muted" style="font-size:12px;margin-top:6px;"><?php echo e(t('shadow-saas-waiver.score_note', (int)$ppCounts['Waived'])); ?></div><?php endif; ?>
                        </div>
                        <div class="pp-card">
                            <h3><?php echo e(t('shadow-saas-posture.lowest_tenants')); ?></h3>
                            <?php foreach (array_slice($tenants, 0, 5, true) as $tnKey => $tn): ?>
                            <div class="pp-rowstat">
                                <span><a href="<?php echo e(ppQuery(['tenant' => $tnKey])); ?>"><?php echo e($tn['name'] !== '' ? $tn['name'] : t('shadow-saas-posture.unknown')); ?></a><span class="sub"><?php echo e($tn['type']); ?></span></span>
                                <span class="v"><?php echo ppPct($tn['pass'], $tn['fail']); ?>%</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="pp-card">
                            <h3><?php echo e(t('shadow-saas-posture.top_failed_domains')); ?></h3>
                            <?php if (!$failedDomains): ?><div class="pp-muted" style="font-size:14px;"><?php echo e(t('shadow-saas-posture.no_failed_domains')); ?></div><?php endif; ?>
                            <?php foreach (array_slice($failedDomains, 0, 5, true) as $dn => $d): ?>
                            <div class="pp-rowstat">
                                <a href="<?php echo e(ppQuery(['status' => 'Fail', 'domain' => $dn, 'severity' => '', 'module' => '', 'q' => ''])); ?>" target="_blank" rel="noopener" title="<?php echo e(t('shadow-saas-posture.open_domain_new_tab')); ?>"><?php echo e($dn); ?></a>
                                <span class="v" title="<?php echo e(t('shadow-saas-posture.failed_of_evaluated')); ?>"><?php echo (int)$d['fail']; ?>/<?php echo (int)($d['fail'] + $d['pass']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($queueRequests): ?>
                    <div class="pp-card pp-requests" id="ppQueue">
                        <h3><?php echo e(t('shadow-saas-waiver.queue_heading', count($queueRequests))); ?></h3>
                        <?php foreach ($queueRequests as $rq): $qc = $checks[$rq['check_uuid']]; ?>
                        <div class="pp-rowstat">
                            <span><a href="?<?php echo e(http_build_query(['id' => $rq['check_uuid']])); ?>#ppReq<?php echo (int)$rq['id']; ?>"><?php echo e((string)($qc['posture_check_id'] ?? '')); ?></a>
                                <span class="sub"><?php echo e(trim(($qc['tenant_name'] ?? '') . ' · ' . ($rq['entity_label'] ?: '-'), ' ·')); ?></span></span>
                            <span class="pp-tenant"><?php echo e(t('shadow-saas-waiver.requested_by', (string)($rq['requested_by_name'] ?? '-'), date('M j, Y', strtotime((string)$rq['requested_at'])))); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php elseif ($myRequests): ?>
                    <div class="pp-card pp-requests" id="ppMyRequests">
                        <h3><?php echo e(t('shadow-saas-waiver.my_requests_heading')); ?></h3>
                        <?php foreach ($myRequests as $rq): $qc = $checks[$rq['check_uuid']]; ?>
                        <div class="pp-rowstat">
                            <span><a href="?<?php echo e(http_build_query(['id' => $rq['check_uuid']])); ?>"><?php echo e((string)($qc['posture_check_id'] ?? '')); ?></a>
                                <span class="sub"><?php echo e(trim(($qc['tenant_name'] ?? '') . ' · ' . ($rq['entity_label'] ?: '-'), ' ·')); ?></span>
                                <?php if (!empty($rq['decision_note'])): ?><span class="sub"><?php echo e(t('shadow-saas-waiver.decision_note', (string)$rq['decision_note'])); ?></span><?php endif; ?></span>
                            <span class="pp-pill st-<?php echo e(['pending' => 'Requested', 'approved' => 'Waived', 'rejected' => 'Fail'][$rq['status']] ?? 'Excluded'); ?>" title="<?php echo e(trim((string)($rq['decided_by_name'] ?? ''))); ?>"><?php echo e(t('shadow-saas-waiver.req_status_' . $rq['status'])); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="pp-chips">
                        <?php foreach (['Fail', 'Pass', 'Waived', 'Undetectable', 'Excluded', 'Pending', 'all'] as $sk):
                            if ($sk !== 'all' && $ppCounts[$sk] === 0 && $fStatus !== $sk) continue; ?>
                            <a class="pp-chip<?php echo $fStatus === $sk ? ' on' : ''; ?>" href="<?php echo e(ppQuery(['status' => $sk])); ?>"><?php echo e($sk === 'all' ? t('shadow-saas-posture.all') : t('shadow-saas-posture.status_' . strtolower($sk))); ?> (<?php echo $sk === 'all' ? count($checks) : (int)$ppCounts[$sk]; ?>)</a>
                        <?php endforeach; ?>
                    </div>

                    <form method="GET" class="pp-filters">
                        <input type="hidden" name="status" value="<?php echo e($fStatus); ?>">
                        <?php if (count($tenantNames) > 1): ?>
                        <select name="tenant" aria-label="<?php echo e(t('shadow-saas-posture.col_tenant')); ?>">
                            <option value=""><?php echo e(t('shadow-saas-posture.any_tenant')); ?></option>
                            <?php foreach ($tenantNames as $tk => $tn): ?><option value="<?php echo e($tk); ?>" <?php echo $fTenant === $tk ? 'selected' : ''; ?>><?php echo e(($tn['name'] !== '' ? $tn['name'] : t('shadow-saas-posture.unknown')) . ($tn['type'] !== '' ? ' (' . $tn['type'] . ')' : '')); ?></option><?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                        <select name="severity" aria-label="<?php echo e(t('shadow-saas-posture.col_severity')); ?>">
                            <option value=""><?php echo e(t('shadow-saas-posture.any_severity')); ?></option>
                            <?php foreach ($severityNames as $sv): ?><option value="<?php echo e($sv); ?>" <?php echo $fSeverity === $sv ? 'selected' : ''; ?>><?php echo e($sv); ?></option><?php endforeach; ?>
                        </select>
                        <select name="domain" aria-label="<?php echo e(t('shadow-saas-posture.col_domain')); ?>">
                            <option value=""><?php echo e(t('shadow-saas-posture.any_domain')); ?></option>
                            <?php foreach ($domainNames as $dn): ?><option value="<?php echo e($dn); ?>" <?php echo $fDomain === $dn ? 'selected' : ''; ?>><?php echo e($dn); ?></option><?php endforeach; ?>
                        </select>
                        <select name="module" aria-label="<?php echo e(t('shadow-saas-posture.col_module')); ?>">
                            <option value=""><?php echo e(t('shadow-saas-posture.any_module')); ?></option>
                            <?php foreach ($moduleNames as $mn): ?><option value="<?php echo e($mn); ?>" <?php echo $fModule === $mn ? 'selected' : ''; ?>><?php echo e($mn); ?></option><?php endforeach; ?>
                        </select>
                        <input type="search" name="q" value="<?php echo e($fQ); ?>" placeholder="<?php echo e(t('shadow-saas-posture.search_placeholder')); ?>">
                        <button type="submit" class="pp-btn"><?php echo e(t('shadow-saas-posture.filter')); ?></button>
                        <?php if ($fTenant !== '' || $fSeverity !== '' || $fDomain !== '' || $fModule !== '' || $fQ !== ''): ?><a class="pp-chip" href="<?php echo e(ppQuery(['tenant' => '', 'severity' => '', 'domain' => '', 'module' => '', 'q' => ''])); ?>"><?php echo e(t('shadow-saas-posture.clear')); ?></a><?php endif; ?>
                    </form>

                    <?php if (!$list): ?>
                        <div class="pp-empty"><?php echo e(t('shadow-saas-posture.no_matches')); ?></div>
                    <?php else: ?>
                    <div class="pp-list" id="pp-list">
                        <div class="pp-listhead">
                            <span><?php echo e(t('shadow-saas-posture.col_check')); ?></span>
                            <span class="pp-hide-sm"><?php echo e(t('shadow-saas-posture.col_tenant')); ?></span>
                            <span class="pp-hide-sm"><?php echo e(t('shadow-saas-posture.col_severity')); ?></span>
                            <span class="pp-hide-sm"><?php echo e(t('shadow-saas-posture.col_description')); ?></span>
                            <span class="pp-hide-sm pp-num"><?php echo e(t('shadow-saas-posture.col_findings')); ?></span>
                            <span><?php echo e(t('shadow-saas-posture.col_status')); ?></span>
                        </div>
                        <?php foreach ($list as $c):
                            $comp = json_decode((string)($c['compliance'] ?? '[]'), true);
                            $comp = is_array($comp) ? $comp : [];
                        ?>
                        <details class="pp-row" data-check="<?php echo e($c['uuid']); ?>">
                            <summary>
                                <span class="pp-id"><?php echo e($c['posture_check_id'] ?? ''); ?></span>
                                <span class="pp-tenant pp-hide-sm"><?php echo e($c['tenant_name'] ?? ''); ?><br><?php echo e($c['module'] ?? ''); ?></span>
                                <span class="pp-hide-sm"><span class="pp-pill sev-<?php echo e($c['severity'] ?? ''); ?>"><?php echo e($c['severity'] ?? ''); ?></span></span>
                                <span class="pp-hide-sm"><?php echo e($c['description'] ?? ''); ?></span>
                                <span class="pp-hide-sm pp-num"><?php echo $c['findings_count'] !== null ? (int)$c['findings_count'] : '<span class="pp-muted">N/A</span>'; ?></span>
                                <span><span class="pp-pill st-<?php echo e($c['status'] ?? ''); ?>"><?php echo e($c['status'] ?? ''); ?></span>
                                    <?php if (($c['status'] ?? '') === 'Fail' && (int)($c['waived_findings'] ?? 0) > 0): ?><span class="pp-pill st-Waived" title="<?php echo e(t('shadow-saas-waiver.partial_title')); ?>"><?php echo e(t('shadow-saas-waiver.partial', (int)$c['waived_findings'])); ?></span><?php endif; ?></span>
                            </summary>
                            <div class="pp-body">
                                <h4><?php echo e(t('shadow-saas-posture.col_description')); ?></h4>
                                <div><?php echo e($c['description'] ?? ''); ?> <span class="pp-muted">&middot; <?php echo e($c['security_domain'] ?? ''); ?></span></div>
                                <?php if (!empty($c['risk_description'])): ?>
                                    <h4><?php echo e(t('shadow-saas-posture.risk')); ?></h4><div><?php echo ppText($c['risk_description']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($c['mitigation_steps'])): ?>
                                    <h4><?php echo e(t('shadow-saas-posture.mitigation')); ?></h4><div><?php echo ppMitigation($c['mitigation_steps']); ?></div>
                                <?php endif; ?>
                                <?php if ($comp): ?>
                                    <h4><?php echo e(t('shadow-saas-posture.compliance')); ?></h4>
                                    <div class="pp-comp"><?php foreach ($comp as $cc): if (!is_array($cc)) continue; ?><span><?php echo e(trim(($cc['framework'] ?? '') . ' ' . ($cc['controlPath'] ?? ''))); ?></span><?php endforeach; ?></div>
                                <?php endif; ?>
                                <?php if (!empty($c['report_details'])): ?>
                                    <h4><?php echo e(t('shadow-saas-posture.report_details')); ?></h4><div><?php echo ppReport($c['report_details']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($c['status_override_reason']) || !empty($c['severity_override_reason'])): ?>
                                    <h4><?php echo e(t('shadow-saas-posture.overrides')); ?></h4>
                                    <?php if (!empty($c['status_override_reason'])): ?><div><?php echo e(t('shadow-saas-posture.status_override')); ?>: <?php echo ppText($c['status_override_reason']); ?></div><?php endif; ?>
                                    <?php if (!empty($c['severity_override_reason'])): ?><div><?php echo e(t('shadow-saas-posture.severity_override')); ?>: <?php echo ppText($c['severity_override_reason']); ?></div><?php endif; ?>
                                <?php endif; ?>
                                <h4><?php echo e(t('shadow-saas-posture.updated')); ?></h4>
                                <div><?php echo ppDate($c['updated_at_grip'] ?? null); ?></div>
                                <?php if ((int)($c['findings_count'] ?? 0) > 0): ?>
                                    <p style="margin:14px 0 0;"><a class="pp-btn" href="?<?php echo e(http_build_query(['id' => $c['uuid']])); ?>"><?php echo e(t('shadow-saas-posture.view_findings', (int)$c['findings_count'])); ?></a></p>
                                <?php endif; ?>
                            </div>
                        </details>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php"><img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;"></a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-domains.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
