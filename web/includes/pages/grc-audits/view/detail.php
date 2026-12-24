<?php /*
   grc-audits.php: Audit detail: summary, requirements assessment, findings, remediation, artifacts, evidence
   requests. Included in place; runs in the page's scope.
*/ ?>
            <!-- Audit Detail -->
            <a href="grc-audits.php" class="back-link">&larr; <?php echo e(t('grc-audits.back_to_audits')); ?></a>

            <div class="detail-card">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <h3><?php echo e($auditDetail['audit_ref']); ?> - <?php echo e($auditDetail['title']); ?></h3>
                    <div style="display:flex;gap:8px;">
                        <?php if (!$readOnly): ?>
                        <a href="grc-audits.php?edit=<?php echo (int)$auditDetail['id']; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc-audits.edit')); ?></a>
                        <?php endif; ?>
                        <div class="export-dropdown" style="position:relative;display:inline-block;">
                            <button type="button" class="btn btn-sm btn-info" data-action="toggle-export"><?php echo e(t('grc-audits.export')); ?> &#9662;</button>
                            <div class="export-menu">
                                <a href="grc-audits.php?export=<?php echo (int)$auditDetail['id']; ?>&amp;format=pdf">PDF</a>
                                <a href="grc-audits.php?export=<?php echo (int)$auditDetail['id']; ?>&amp;format=rtf">RTF</a>
                            </div>
                        </div>
                        <?php if ($isAdmin): ?>
                        <form method="post" style="display:inline;" data-confirm="<?php echo e(t('grc-audits.confirm_delete_audit')); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="delete_audit">
                            <input type="hidden" name="audit_id" value="<?php echo (int)$auditDetail['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc-audits.delete_entire_audit')); ?></button>
                        </form>
                        <?php endif; ?>
                        <?php $hasReport = !empty($auditDetail['report_file_name']); ?>
                        <a href="grc-audit-report.php?audit_id=<?php echo (int)$auditDetail['id']; ?>" class="btn btn-sm btn-outline" style="background:#eef2ff;border-color:#6366f1;color:#4338ca;"><?php echo $hasReport ? e(t('grc-audits.recreate_report')) : e(t('grc-audits.generate_report')); ?></a>
                        <?php if ($hasReport): ?>
                        <a href="api/grc-report-download.php?audit_id=<?php echo (int)$auditDetail['id']; ?>" class="btn btn-sm btn-outline" style="background:#f0fdf4;border-color:#22c55e;color:#15803d;"><?php echo e(t('grc-audits.download_latest')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.status')); ?></div><div class="value"><span class="status-badge status-<?php echo e($auditDetail['status']); ?>"><?php echo e(GRCService::auditStatusLabel($auditDetail['status'])); ?></span></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.type')); ?></div><div class="value"><?php echo e(GRCService::auditTypeLabel($auditDetail['audit_type'])); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.framework')); ?></div><div class="value"><?php echo e($auditDetail['framework_name'] ?? ($auditDetail['framework_code'] ?? 'N/A')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.scope')); ?></div><div class="value"><?php echo e($auditDetail['scope_name'] ?? '-'); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.lead_auditor')); ?></div><div class="value"><?php echo e($auditDetail['lead_auditor_name'] ?? '-'); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.planned_dates')); ?></div><div class="value"><?php echo $auditDetail['planned_start'] ? e($auditDetail['planned_start'] . ' to ' . ($auditDetail['planned_end'] ?? '?')) : '-'; ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-audits.actual_dates')); ?></div><div class="value"><?php echo $auditDetail['actual_start'] ? e($auditDetail['actual_start'] . ' to ' . ($auditDetail['actual_end'] ?? 'ongoing')) : '-'; ?></div></div>
                </div>
                <?php if (!empty($auditDetail['description'])): ?>
                <p style="font-size:13px;color:#374151;"><?php echo e($auditDetail['description']); ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($frameworkRequirements)): ?>
            <!-- Framework Requirements Assessment -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-audits.framework_requirements')); ?> &mdash; <?php echo e($auditDetail['framework_name'] ?? $auditDetail['framework_code']); ?> (<?php echo count($frameworkRequirements); ?>)</h3>
                <?php
                    $assessedCount = 0;
                    $conformingCount = 0;
                    $nonConformingCount = 0;
                    foreach ($frameworkRequirements as $fr) {
                        $a = $requirementAssessments[(int)$fr['id']] ?? null;
                        if ($a && $a['assessment_status'] !== 'not_assessed') $assessedCount++;
                        if ($a && $a['assessment_status'] === 'conforming') $conformingCount++;
                        if ($a && $a['assessment_status'] === 'non_conforming') $nonConformingCount++;
                    }
                ?>
                <div style="display:flex;gap:20px;margin-bottom:16px;font-size:13px;">
                    <span><?php echo e(t('grc-audits.assessed_label')); ?> <strong><?php echo $assessedCount; ?>/<?php echo count($frameworkRequirements); ?></strong></span>
                    <span style="color:#065f46;"><?php echo e(t('grc-audits.conforming_label')); ?> <strong><?php echo $conformingCount; ?></strong></span>
                    <span style="color:#991b1b;"><?php echo e(t('grc-audits.non_conforming_label')); ?> <strong><?php echo $nonConformingCount; ?></strong></span>
                </div>

                <?php if (!$readOnly): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="save_requirement_assessments">
                    <input type="hidden" name="audit_id" value="<?php echo (int)$auditDetail['id']; ?>">
                <?php endif; ?>

                <div style="border:1px solid #e5e7eb;border-radius:6px;">
                <table class="grc-table" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th><?php echo e(t('grc-audits.ref')); ?></th>
                            <th><?php echo e(t('grc-audits.requirement')); ?></th>
                            <th><?php echo e(t('grc-audits.status')); ?></th>
                            <th><?php echo e(t('grc-audits.notes')); ?></th>
                            <th style="width:36px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($frameworkRequirements as $fr):
                        $assessment = $requirementAssessments[(int)$fr['id']] ?? null;
                        $currentStatus = $assessment['assessment_status'] ?? 'not_assessed';
                        $currentNotes = $assessment['notes'] ?? '';
                    ?>
                        <tr>
                            <td style="white-space:nowrap;font-weight:500;"><?php echo e($fr['requirement_ref']); ?></td>
                            <td title="<?php echo e($fr['description'] ?? ''); ?>"><?php echo e($fr['title']); ?></td>
                            <td>
                                <?php if (!$readOnly): ?>
                                <select name="assessments[<?php echo (int)$fr['id']; ?>]" aria-label="<?php echo e(t('grc-audits.status') . ' ' . $fr['requirement_ref']); ?>" style="padding:3px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:11px;width:auto;">
                                    <?php foreach (['not_assessed' => t('grc-audits.not_assessed'), 'conforming' => t('grc-audits.conforming'), 'non_conforming' => t('grc-audits.non_conforming'), 'partially_conforming' => t('grc-audits.partial'), 'not_applicable' => t('grc-audits.na')] as $sv => $sl): ?>
                                    <option value="<?php echo e($sv); ?>" <?php echo $currentStatus === $sv ? 'selected' : ''; ?>><?php echo e($sl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php else: ?>
                                <span class="status-badge status-<?php echo e($currentStatus); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $currentStatus))); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="hidden" name="assessment_notes[<?php echo (int)$fr['id']; ?>]" id="notes-val-<?php echo (int)$fr['id']; ?>" value="<?php echo e($currentNotes); ?>">
                                <?php if (!$readOnly): ?>
                                <button type="button" class="btn-notes <?php echo $currentNotes ? 'has-notes' : ''; ?>" data-action="open-notes" data-req-id="<?php echo (int)$fr['id']; ?>" data-req-ref="<?php echo e($fr['requirement_ref']); ?>" data-req-title="<?php echo e($fr['title']); ?>" title="<?php echo $currentNotes ? e($currentNotes) : e(t('grc-audits.add_notes_title')); ?>"><?php echo $currentNotes ? e(t('grc-audits.edit_notes')) : e(t('grc-audits.add_notes')); ?></button>
                                <?php else: ?>
                                <?php if ($currentNotes): ?>
                                <button type="button" class="btn-notes has-notes" data-action="open-notes" data-req-id="<?php echo (int)$fr['id']; ?>" data-req-ref="<?php echo e($fr['requirement_ref']); ?>" data-req-title="<?php echo e($fr['title']); ?>" title="<?php echo e($currentNotes); ?>"><?php echo e(t('grc-audits.view_notes')); ?></button>
                                <?php else: ?>
                                <span style="color:#9ca3af;font-size:11px;">—</span>
                                <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="btn-req-info" data-action="open-req-detail" data-req-id="<?php echo (int)$fr['id']; ?>" data-req-ref="<?php echo e($fr['requirement_ref']); ?>" data-req-title="<?php echo e($fr['title']); ?>" data-req-desc="<?php echo e($fr['description'] ?? ''); ?>" title="<?php echo e(t('grc-audits.view_req_details')); ?>">?</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>

                <?php if (!$readOnly): ?>
                    <button type="submit" class="btn btn-primary" style="margin-top:12px;"><?php echo e(t('grc-audits.save_assessments')); ?></button>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Findings -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-audits.findings')); ?> (<?php echo count($findings); ?>)</h3>
                <?php if (!empty($findings)): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-audits.ref')); ?></th><th><?php echo e(t('grc-audits.title')); ?></th><th><?php echo e(t('grc-audits.severity')); ?></th><th><?php echo e(t('grc-audits.status')); ?></th><th><?php echo e(t('grc-audits.control_requirement')); ?></th><?php if (!$readOnly): ?><th><?php echo e(t('grc-audits.actions')); ?></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($findings as $f): ?>
                    <tr>
                        <td><?php echo e($f['finding_ref']); ?></td>
                        <td><?php echo e($f['title']); ?></td>
                        <td><span class="severity-<?php echo e($f['severity']); ?>"><?php echo e(ucfirst($f['severity'])); ?></span></td>
                        <td><span class="status-badge status-<?php echo e(str_replace(' ', '_', $f['status'])); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $f['status']))); ?></span></td>
                        <td><?php echo $f['control_ref'] ? e($f['control_ref']) : ($f['requirement_ref'] ? e($f['requirement_ref']) : '-'); ?></td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="update_finding">
                                <input type="hidden" name="finding_id" value="<?php echo (int)$f['id']; ?>">
                                <input type="hidden" name="severity" value="<?php echo e($f['severity']); ?>">
                                <select name="finding_status" class="auto-submit" style="padding:3px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:11px;width:auto;">
                                    <?php foreach (['open', 'in_remediation', 'remediated', 'verified_closed', 'risk_accepted'] as $fs): ?>
                                    <option value="<?php echo e($fs); ?>" <?php echo $f['status'] === $fs ? 'selected' : ''; ?>><?php echo e(ucfirst(str_replace('_', ' ', $fs))); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-audits.no_findings')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <details style="margin-top:16px;">
                    <summary style="cursor:pointer;font-size:13px;font-weight:500;color:#374151;"><?php echo e(t('grc-audits.add_finding')); ?></summary>
                    <form method="post" class="grc-form-fields" style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="add_finding">
                        <input type="hidden" name="audit_id" value="<?php echo (int)$auditDetail['id']; ?>">
                        <div class="form-row">
                            <div>
                                <label for="au-finding-title"><?php echo e(t('grc-audits.finding_title')); ?></label>
                                <input id="au-finding-title" type="text" name="finding_title" required placeholder="<?php echo e(t('grc-audits.finding_title_ph')); ?>">
                            </div>
                            <div>
                                <label for="au-severity"><?php echo e(t('grc-audits.severity')); ?></label>
                                <select id="au-severity" name="severity">
                                    <option value="critical"><?php echo e(t('grc-audits.critical')); ?></option>
                                    <option value="high"><?php echo e(t('grc-audits.high')); ?></option>
                                    <option value="medium" selected><?php echo e(t('grc-audits.medium')); ?></option>
                                    <option value="low"><?php echo e(t('grc-audits.low')); ?></option>
                                    <option value="informational"><?php echo e(t('grc-audits.informational')); ?></option>
                                </select>
                            </div>
                        </div>
                        <label for="au-finding-type"><?php echo e(t('grc-audits.finding_type')); ?></label>
                        <select id="au-finding-type" name="finding_type">
                            <?php foreach (['nonconformity', 'observation', 'opportunity', 'strength'] as $ft): ?>
                            <option value="<?php echo $ft; ?>"><?php echo e(t('grc-audits.' . $ft)); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="au-finding-description"><?php echo e(t('grc-audits.description')); ?></label>
                        <textarea id="au-finding-description" name="finding_description" placeholder="<?php echo e(t('grc-audits.finding_desc_ph')); ?>" style="min-height:200px;resize:vertical;"></textarea>
                        <div class="form-row">
                            <div>
                                <label for="au-control-id"><?php echo e(t('grc-audits.related_control')); ?></label>
                                <select id="au-control-id" name="control_id">
                                    <option value=""><?php echo e(t('grc-audits.none')); ?></option>
                                    <?php foreach ($allControls as $ac): ?>
                                    <option value="<?php echo (int)$ac['id']; ?>"><?php echo e($ac['control_ref']); ?> - <?php echo e($ac['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="au-requirement-id"><?php echo e(t('grc-audits.related_requirement')); ?></label>
                                <select id="au-requirement-id" name="requirement_id">
                                    <option value=""><?php echo e(t('grc-audits.none')); ?></option>
                                    <?php foreach ($findingRequirements as $afr): ?>
                                    <option value="<?php echo (int)$afr['id']; ?>"><?php echo e($afr['requirement_ref']); ?> - <?php echo e($afr['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <label for="au-recommendation"><?php echo e(t('grc-audits.recommendation')); ?></label>
                        <textarea id="au-recommendation" name="recommendation" placeholder="<?php echo e(t('grc-audits.recommendation_ph')); ?>" style="min-height:200px;resize:vertical;"></textarea>
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc-audits.add_finding')); ?></button>
                    </form>
                </details>
                <?php endif; ?>
            </div>

            <!-- Remediation Plans -->
            <?php if (!empty($remediationPlans)): ?>
            <div class="detail-card">
                <h3><?php echo e(t('grc-audits.remediation_plans')); ?></h3>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-audits.title')); ?></th><th><?php echo e(t('grc-audits.assigned_to')); ?></th><th><?php echo e(t('grc-audits.target_date')); ?></th><th><?php echo e(t('grc-audits.status')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($remediationPlans as $rp):
                        $isOverdue = !empty($rp['planned_completion']) && strtotime($rp['planned_completion']) < time() && $rp['status'] !== 'completed';
                    ?>
                    <tr>
                        <td><?php echo e($rp['title']); ?></td>
                        <td><?php echo e($rp['assigned_to_name'] ?? '-'); ?></td>
                        <td style="<?php echo $isOverdue ? 'color:#dc3545;font-weight:600;' : ''; ?>"><?php echo $rp['planned_completion'] ? e(date('M j, Y', strtotime($rp['planned_completion']))) : '-'; ?><?php if ($isOverdue): ?> (<?php echo e(t('grc-audits.overdue')); ?>)<?php endif; ?></td>
                        <td><?php echo e(ucfirst(str_replace('_', ' ', $rp['status']))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Add Remediation (for open findings) -->
            <?php if (!$readOnly && !empty($findings)): ?>
            <?php $openFindings = array_filter($findings, function($f) { return in_array($f['status'], ['open', 'in_remediation']); }); ?>
            <?php if (!empty($openFindings)): ?>
            <div class="detail-card">
                <details>
                    <summary style="cursor:pointer;font-size:14px;font-weight:500;color:#333;"><?php echo e(t('grc-audits.add_remediation_plan')); ?></summary>
                    <form method="post" class="grc-form-fields" style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="add_remediation">
                        <div class="form-row">
                            <div>
                                <label for="au-finding-id"><?php echo e(t('grc-audits.finding')); ?></label>
                                <select id="au-finding-id" name="finding_id" required>
                                    <?php foreach ($openFindings as $of): ?>
                                    <option value="<?php echo (int)$of['id']; ?>"><?php echo e($of['finding_ref']); ?> - <?php echo e($of['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="au-plan-title"><?php echo e(t('grc-audits.plan_title')); ?></label>
                                <input id="au-plan-title" type="text" name="plan_title" required placeholder="<?php echo e(t('grc-audits.plan_title_ph')); ?>">
                            </div>
                        </div>
                        <label for="au-plan-description"><?php echo e(t('grc-audits.description')); ?></label>
                        <textarea id="au-plan-description" name="plan_description" placeholder="<?php echo e(t('grc-audits.plan_desc_ph')); ?>"></textarea>
                        <div class="form-row">
                            <div>
                                <label for="au-assigned-to"><?php echo e(t('grc-audits.assigned_to')); ?></label>
                                <select id="au-assigned-to" name="assigned_to">
                                    <option value=""><?php echo e(t('grc-audits.select')); ?></option>
                                    <?php foreach ($users_list as $u): ?>
                                    <option value="<?php echo (int)$u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="au-planned-completion"><?php echo e(t('grc-audits.target_completion')); ?></label>
                                <input id="au-planned-completion" type="date" name="planned_completion">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc-audits.add_remediation_plan')); ?></button>
                    </form>
                </details>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Audit artifacts (open-ctem evidence packages) -->
            <?php if (!empty($auditArtifacts) || ($ctemReady && !$readOnly)): ?>
            <div class="detail-card">
                <h3><?php echo e(t('grc-audits.artifacts')); ?></h3>
                <?php if (!empty($auditArtifacts)): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-audits.artifact_title')); ?></th><th><?php echo e(t('grc-audits.artifact_generated')); ?></th><th><?php echo e(t('grc-audits.artifact_notes')); ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($auditArtifacts as $art): ?>
                    <tr>
                        <td><?php echo e($art['title']); ?></td>
                        <td><?php echo e(date('M j, Y H:i', strtotime($art['generated_at']))); ?><br><span style="font-size:11px;color:#6b7280;"><?php echo e($art['generated_by_name'] ?? ''); ?></span></td>
                        <td style="font-size:12px;"><?php echo e($art['notes'] ?? ''); ?></td>
                        <td><a class="btn btn-sm btn-outline" href="grc-audits.php?download_artifact=<?php echo (int)$art['id']; ?>"><?php echo e(t('grc-audits.download')); ?></a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <?php if ($ctemReady && !$readOnly): ?>
                <form method="post" style="margin-top:10px;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="ctem_build_package">
                    <input type="hidden" name="audit_id" value="<?php echo (int)$auditDetail['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-primary"><?php echo e(t('grc-audits.ctem_build_package')); ?></button>
                    <span style="font-size:12px;color:#6b7280;margin-left:8px;"><?php echo e(t('grc-audits.ctem_build_package_help')); ?></span>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Evidence Requests -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-audits.evidence_requests')); ?></h3>
                <?php if (!empty($evidenceRequests)): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-audits.description')); ?></th><th><?php echo e(t('grc-audits.assigned_to')); ?></th><th><?php echo e(t('grc-audits.due_date')); ?></th><th><?php echo e(t('grc-audits.status')); ?></th><th><?php echo e(t('grc-audits.requested_by')); ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($evidenceRequests as $er): ?>
                    <tr>
                        <td><?php echo e($er['description']); ?><?php $erEv = json_decode($er['evidence_ids'] ?? '[]', true) ?: []; if ($erEv): ?><br><span style="font-size:11px;color:#6b7280;"><?php echo e(t('grc-audits.evidence_items', count($erEv))); ?></span><?php endif; ?></td>
                        <td><?php echo e($er['assigned_to_name'] ?? '-'); ?></td>
                        <td><?php echo $er['due_date'] ? e(date('M j, Y', strtotime($er['due_date']))) : '-'; ?></td>
                        <td><?php echo e(ucfirst($er['status'])); ?></td>
                        <td><?php echo e($er['requested_by_name'] ?? '-'); ?></td>
                        <td>
                            <?php if (!$readOnly && $ctemReady && !empty($er['control_id']) && isset($ctemControls[(int)$er['control_id']]) && $er['status'] !== 'accepted'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="ctem_collect_request">
                                <input type="hidden" name="request_id" value="<?php echo (int)$er['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline"><?php echo e(t('grc-audits.ctem_collect')); ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-audits.no_evidence_requests')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <details style="margin-top:12px;">
                    <summary style="cursor:pointer;font-size:13px;font-weight:500;color:#374151;"><?php echo e(t('grc-audits.request_evidence')); ?></summary>
                    <form method="post" class="grc-form-fields" style="margin-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="request_evidence">
                        <input type="hidden" name="audit_id" value="<?php echo (int)$auditDetail['id']; ?>">
                        <div class="form-row">
                            <div>
                                <label for="au-request-description"><?php echo e(t('grc-audits.description')); ?> <span style="color:#dc3545;">*</span></label>
                                <textarea id="au-request-description" name="request_description" required placeholder="<?php echo e(t('grc-audits.what_evidence_ph')); ?>"></textarea>
                            </div>
                            <div>
                                <label for="au-control-id-2"><?php echo e(t('grc-audits.related_control')); ?></label>
                                <select id="au-control-id-2" name="control_id">
                                    <option value=""><?php echo e(t('grc-audits.select_control')); ?></option>
                                    <?php foreach ($allControls as $ctrl): ?>
                                    <option value="<?php echo (int)$ctrl['id']; ?>"><?php echo e($ctrl['control_ref'] . ' - ' . $ctrl['title']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div>
                                <label for="au-request-assigned-to"><?php echo e(t('grc-audits.assign_to')); ?></label>
                                <select id="au-request-assigned-to" name="request_assigned_to">
                                    <option value=""><?php echo e(t('grc-audits.select')); ?></option>
                                    <?php foreach ($users_list as $u): ?>
                                    <option value="<?php echo (int)$u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="au-request-due-date"><?php echo e(t('grc-audits.due_date')); ?></label>
                                <input id="au-request-due-date" type="date" name="request_due_date">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc-audits.submit_request')); ?></button>
                    </form>
                </details>
                <?php endif; ?>
            </div>
