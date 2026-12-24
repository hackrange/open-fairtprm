<?php /*
   grc-assessment.php: Assessment detail: progress, scores, filters, domain tabs and questions. Included in place;
   runs in the page's scope.
*/ ?>
    <!-- ═══════════ ASSESSMENT DETAIL VIEW ═══════════ -->
    <a href="grc-assessment.php" class="back-link"><?php echo t('grc-assessment.back_to_assessments'); ?></a>

    <div class="detail-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <h3 style="margin:0 0 8px;font-size:18px;"><?php echo e($assessmentDetail['assessment_ref']); ?> &mdash; <?php echo e($assessmentDetail['title']); ?></h3>
            <div style="display:flex;gap:8px;align-items:center;">
                <span class="status-badge status-<?php echo e($assessmentDetail['status']); ?>"><?php echo e(GRCService::assessmentStatusLabel($assessmentDetail['status'])); ?></span>
                <?php if ($canManage): ?>
                <button class="btn btn-sm btn-outline" data-action="open-edit-assessment"><?php echo e(t('grc-assessment.edit')); ?></button>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($assessmentDetail['description']): ?>
        <p style="color:#6b7280;font-size:13px;margin:0 0 12px;"><?php echo e($assessmentDetail['description']); ?></p>
        <?php endif; ?>
        <div class="detail-grid">
            <div class="detail-item"><div class="label"><?php echo e(t('grc-assessment.type')); ?></div><div class="value"><?php echo e(GRCService::assessmentTypeLabel($assessmentDetail['assessment_type'])); ?></div></div>
            <div class="detail-item"><div class="label"><?php echo e(t('grc-assessment.lead_auditor')); ?></div><div class="value"><?php echo e($assessmentDetail['lead_auditor_name'] ?? t('grc-assessment.unassigned')); ?></div></div>
            <div class="detail-item"><div class="label"><?php echo e(t('grc-assessment.planned_period')); ?></div><div class="value"><?php echo e($assessmentDetail['planned_start'] ?? '—'); ?> <?php echo e(t('grc-assessment.to')); ?> <?php echo e($assessmentDetail['planned_end'] ?? '—'); ?></div></div>
            <div class="detail-item"><div class="label"><?php echo e(t('grc-assessment.scope')); ?></div><div class="value"><?php echo e($assessmentDetail['scope'] ?? t('grc-assessment.full_organization')); ?></div></div>
        </div>
    </div>

    <!-- Progress & Scores -->
    <?php if ($progress): ?>
    <div class="detail-card">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:24px;align-items:center;">
            <div>
                <div class="label" style="font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;margin-bottom:6px;"><?php echo e(t('grc-assessment.progress')); ?></div>
                <div class="progress-bar-custom">
                    <div class="progress-bar-fill" id="progressBar" style="width:<?php echo $progress['progress_pct']; ?>%"><?php echo $progress['progress_pct']; ?>%</div>
                </div>
                <div style="font-size:11px;color:#6b7280;margin-top:4px;"><?php echo $progress['answered']; ?> <?php echo e(t('grc-assessment.of')); ?> <?php echo $progress['total_questions']; ?> <?php echo e(t('grc-assessment.answered_lc')); ?></div>
            </div>
            <div style="text-align:center;">
                <div class="label" style="font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;margin-bottom:6px;"><?php echo e(t('grc-assessment.csf_maturity')); ?></div>
                <?php $fs = (float)($assessmentDetail['overall_fairscore'] ?? 0); ?>
                <span id="csfMaturityScore" class="fairscore-big <?php echo $fs >= 3 ? 'fairscore-good' : ($fs >= 2 ? 'fairscore-ok' : 'fairscore-low'); ?>"><?php echo $assessmentDetail['overall_fairscore'] ?? '—'; ?></span>
                <span style="font-size:14px;color:#6b7280;"> / 4.00</span>
            </div>
            <div style="text-align:center;">
                <div class="label" style="font-size:11px;font-weight:600;text-transform:uppercase;color:#6b7280;margin-bottom:6px;"><?php echo e(t('grc-assessment.compliance')); ?></div>
                <span id="compliancePct" class="fairscore-big" style="color:#3b82f6;"><?php echo $assessmentDetail['overall_compliance_pct'] ?? '—'; ?></span>
                <span style="font-size:14px;color:#6b7280;">%</span>
            </div>
            <div>
                <button class="btn btn-sm btn-primary" data-action="generate-report"><?php echo e(t('grc-assessment.generate_report')); ?></button>
                <?php
                $hasReport = !empty($assessmentDetail['report_file_name']);
                if ($hasReport): ?>
                <a href="api/grc-assessment-report.php?action=download&id=<?php echo $viewId; ?>" class="btn btn-sm btn-success"><?php echo e(t('grc-assessment.download_pdf')); ?></a>
                <?php endif; ?>
                <span class="autosave-indicator" id="autosaveIndicator" style="opacity:0.5;"><?php echo e(t('grc-assessment.autosave_active')); ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($answerable !== null): ?>
    <div class="alert alert-info" data-contributor-hint><?php echo e(t('grc-assessment.contributor_hint')); ?></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <?php if ($myTasksFilter): ?>
    <div style="background:#eff6ff;border:1px solid #93c5fd;border-radius:8px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;">
        <span style="font-size:14px;font-weight:500;color:#1e40af;"><?php echo e(t('grc-assessment.my_tasks_only', count($responses))); ?></span>
        <a href="grc-assessment.php?view=<?php echo $viewId; ?>" class="btn btn-sm btn-outline" style="color:#1e40af;border-color:#93c5fd;"><?php echo e(t('grc-assessment.show_all_questions')); ?></a>
    </div>
    <?php endif; ?>

    <!-- Filter Toggle Bar -->
    <div id="hideAnsweredBar" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
        <div id="hideAnsweredInfo" style="font-size:13px;color:#6b7280;display:none;">
            <?php echo e(t('grc-assessment.showing')); ?> <span id="hiddenCount">0</span> <?php echo e(t('grc-assessment.of')); ?> <?php echo count($responses); ?> <?php echo e(t('grc-assessment.questions_lc')); ?>
        </div>
        <div style="margin-left:auto;display:flex;gap:6px;">
            <?php
            $unansweredCount = 0;
            foreach ($responses as $r_check) {
                $rAnswered = ((int)($r_check['maturity_rating'] ?? 0) > 0 || ($r_check['conformity_status'] ?? 'not_assessed') !== 'not_assessed');
                if (!$rAnswered) $unansweredCount++;
            }
            if ($unansweredCount > 0): ?>
            <button type="button" id="showUnansweredBtn" class="btn btn-sm btn-warning" data-action="show-unanswered"><?php echo e(t('grc-assessment.show_unanswered', $unansweredCount)); ?></button>
            <?php endif; ?>
            <button type="button" id="toggleAnsweredBtn" class="btn btn-sm btn-outline" data-action="toggle-answered"><?php echo e(t('grc-assessment.show_audited')); ?></button>
        </div>
    </div>

    <!-- Domain Tabs -->
    <div style="overflow-x:auto;white-space:nowrap;margin-bottom:20px;">
        <a href="grc-assessment.php?view=<?php echo $viewId; ?><?php echo $myTasksFilter ? '&my_tasks=1' : ''; ?>" class="domain-tab <?php echo !$activeDomain ? 'active' : ''; ?>"><?php echo e(t('grc-assessment.all_domains')); ?></a>
        <?php foreach ($domains as $dom): ?>
        <a href="grc-assessment.php?view=<?php echo $viewId; ?>&domain=<?php echo $dom['id']; ?><?php echo $myTasksFilter ? '&my_tasks=1' : ''; ?>"
           class="domain-tab <?php echo $activeDomain === (int)$dom['id'] ? 'active' : ''; ?>"
           title="<?php echo e($dom['name']); ?>">
            <?php echo e($dom['domain_code']); ?>
            <?php
            $domHasScore = false;
            foreach ($domainScores as $ds) {
                if ((int)$ds['domain_id'] === (int)$dom['id'] && $ds['average_score'] !== null) {
                    $dsColor = $ds['average_score'] >= 3 ? '#28a745' : ($ds['average_score'] >= 2 ? '#f59e0b' : '#dc3545');
                    echo '<span class="domain-score-badge" data-domain-code="' . e($dom['domain_code']) . '" style="background:' . $dsColor . ';color:#fff;padding:1px 6px;border-radius:8px;font-size:10px;margin-left:4px;">' . $ds['average_score'] . '</span>';
                    $domHasScore = true;
                }
            }
            if (!$domHasScore) {
                echo '<span class="domain-score-badge" data-domain-code="' . e($dom['domain_code']) . '" style="display:none;color:#fff;padding:1px 6px;border-radius:8px;font-size:10px;margin-left:4px;"></span>';
            }
            ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="detail-card" id="filterEmpty" style="text-align:center;padding:40px;color:#6b7280;" hidden><?php echo e(t('grc-assessment.nothing_audited')); ?></div>
    <!-- Questions -->
    <div id="questionsContainer">
    <?php
    $currentDomain = '';
    foreach ($responses as $r):
        if ($r['domain_code'] !== $currentDomain):
            if ($currentDomain !== '') echo '</div>';
            $currentDomain = $r['domain_code'];
    ?>
        <div class="domain-group">
            <h3 class="section-header"><?php echo e($r['domain_code']); ?> &mdash; <?php echo e($r['domain_name']); ?></h3>
    <?php endif; ?>

        <?php $isAnswered = ((int)($r['maturity_rating'] ?? 0) > 0 || ($r['conformity_status'] ?? 'not_assessed') !== 'not_assessed'); ?>
        <?php $isValidated = ($r['validation_status'] === 'validated'); ?>
        <?php $locked = $readOnly || ($answerable !== null && !isset($answerable[(int)$r['question_id']])); ?>
        <div class="question-card" id="q-<?php echo (int)$r['question_id']; ?>" data-question-id="<?php echo (int)$r['question_id']; ?>" data-answered="<?php echo $isAnswered ? '1' : '0'; ?>" data-validated="<?php echo $isValidated ? '1' : '0'; ?>"<?php echo $locked ? ' data-locked' : ''; ?>>
            <div style="display:grid;grid-template-columns:1fr 280px;gap:16px;">
                <div>
                    <div style="margin-bottom:6px;">
                        <span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#1f2937;color:#fff;margin-right:6px;"><?php echo e($r['question_ref']); ?></span>
                        <span style="font-size:14px;font-weight:500;color:#333;"><?php echo e($r['question_text']); ?></span>
                        <?php if ($r['validation_status'] === 'validated'): ?>
                            <span class="validated-badge"><?php echo e(t('grc-assessment.validated')); ?></span>
                        <?php elseif ($r['validation_status'] === 'rejected'): ?>
                            <span class="rejected-badge"><?php echo e(t('grc-assessment.rejected')); ?></span>
                        <?php endif; ?>
                        <?php
                        $qTasks = $tasksByQuestion[(int)$r['question_id']] ?? [];
                        $activeTasks = array_filter($qTasks, function($qt) { return in_array($qt['status'], ['open', 'in_progress']); });
                        if (!empty($activeTasks)):
                            $hasLate = false;
                            $todayDate = date('Y-m-d');
                            foreach ($activeTasks as $qt) {
                                if (!empty($qt['due_date']) && $qt['due_date'] < $todayDate) { $hasLate = true; break; }
                            }
                        ?>
                            <?php if ($hasLate): ?>
                            <span class="assigned-late-badge"><?php echo e(t('grc-assessment.assigned_past_due')); ?></span>
                            <?php else: ?>
                            <span class="assigned-badge"><?php echo e(t('grc-assessment.assigned')); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['guidance']): ?>
                    <details style="margin-top:4px;">
                        <summary style="font-size:12px;color:#6b7280;cursor:pointer;"><?php echo e(t('grc-assessment.guidance_examples')); ?></summary>
                        <div style="margin-top:6px;padding:8px;background:#f9fafb;border-radius:6px;font-size:12px;color:#374151;">
                            <p style="margin:0 0 4px;"><?php echo nl2br(e($r['guidance'])); ?></p>
                            <?php if ($r['control_examples']): ?>
                            <p style="margin:0;color:#6b7280;font-style:italic;"><?php echo e($r['control_examples']); ?></p>
                            <?php endif; ?>
                            <div style="margin-top:8px;border-top:1px solid #e5e7eb;padding-top:8px;">
                                <button class="btn btn-xs btn-outline assistant-btn" data-action="explain-further" data-question-id="<?php echo (int)$r['question_id']; ?>" style="font-size:11px;"><?php echo e(t('grc-assessment.explain_further')); ?></button>
                                <div class="explain-further-content" id="explain-<?php echo (int)$r['question_id']; ?>" style="display:none;margin-top:8px;"></div>
                            </div>
                        </div>
                    </details>
                    <?php endif; ?>
                </div>
                <div>
                    <!-- Maturity Rating -->
                    <div style="margin-bottom:8px;">
                        <div style="font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:4px;"><?php echo e(t('grc-assessment.maturity')); ?></div>
                        <div class="maturity-btn-group">
                            <?php
                            $mc = getMaturityConfig();
                            for ($i = 1; $i <= $mc['level_count']; $i++):
                                $mField = 'maturity_' . $i . '_desc';
                                $active = ((int)$r['maturity_rating'] === $i) ? 'active m-' . $i : '';
                            ?>
                            <button type="button" class="maturity-btn <?php echo $active; ?>"
                                    data-rating="<?php echo $i; ?>"
                                    data-question="<?php echo (int)$r['question_id']; ?>"
                                    title="<?php echo e($r[$mField] ?? ''); ?>"
                                    <?php echo $locked ? 'disabled' : ''; ?>>
                                <?php echo $i; ?>
                            </button>
                            <?php endfor; ?>
                            <button type="button" class="maturity-btn <?php echo $r['conformity_status'] === 'not_applicable' ? 'active m-na' : ''; ?>"
                                    data-rating="na"
                                    data-question="<?php echo (int)$r['question_id']; ?>"
                                    title="<?php echo e(t('grc-assessment.not_applicable')); ?>"
                                    <?php echo $locked ? 'disabled' : ''; ?>>
                                N/A
                            </button>
                        </div>
                    </div>

                    <!-- Conformity Status -->
                    <div style="margin-bottom:8px;">
                        <select class="conformity-select" aria-label="<?php echo e(t('grc-assessment.status') . ' ' . $r['question_ref']); ?>"
                                data-question="<?php echo (int)$r['question_id']; ?>"
                                <?php echo $locked ? 'disabled' : ''; ?>>
                            <option value="not_assessed" <?php echo $r['conformity_status'] === 'not_assessed' ? 'selected' : ''; ?>><?php echo e(t('grc-assessment.not_assessed')); ?></option>
                            <option value="conforming" <?php echo $r['conformity_status'] === 'conforming' ? 'selected' : ''; ?>><?php echo e(t('grc-assessment.conforming')); ?></option>
                            <option value="partial" <?php echo $r['conformity_status'] === 'partial' ? 'selected' : ''; ?>><?php echo e(t('grc-assessment.partial')); ?></option>
                            <option value="non_conforming" <?php echo $r['conformity_status'] === 'non_conforming' ? 'selected' : ''; ?>><?php echo e(t('grc-assessment.non_conforming')); ?></option>
                            <option value="not_applicable" <?php echo $r['conformity_status'] === 'not_applicable' ? 'selected' : ''; ?>><?php echo e(t('grc-assessment.not_applicable')); ?></option>
                        </select>
                    </div>

                    <!-- Actions Row -->
                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                        <button class="btn btn-xs btn-outline notes-toggle" data-question="<?php echo (int)$r['question_id']; ?>">
                            <?php echo e(t('grc-assessment.notes')); ?> <?php if ($r['notes']): ?><span style="background:#3b82f6;color:#fff;padding:1px 5px;border-radius:8px;font-size:9px;margin-left:2px;">1</span><?php endif; ?>
                        </button>
                        <button class="btn btn-xs btn-info" data-action="show-frameworks" data-question-id="<?php echo (int)$r['question_id']; ?>"><?php echo e(t('grc-assessment.frameworks')); ?></button>
                        <button class="btn btn-xs btn-outline assistant-btn" data-action="get-guidance" data-question-id="<?php echo (int)$r['question_id']; ?>"><?php echo e(t('grc-assessment.assistant')); ?></button>
                        <?php $isGap = in_array($r['conformity_status'], ['non_conforming', 'partial'], true); ?>
                        <span class="gap-badge"<?php echo $isGap ? '' : ' hidden'; ?>><?php echo e(t('grc-assessment.gap')); ?></span>
                    </div>
                </div>
            </div>

            <!-- Guidance Panel (Assistant, hidden by default) -->
            <div class="guidance-panel" id="guidance-<?php echo (int)$r['question_id']; ?>" style="display:none;margin-top:12px;border-top:1px solid #e5e7eb;padding-top:12px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <span class="evidence-section-label" style="margin:0;"><?php echo e(t('grc-assessment.assistant_guidance')); ?></span>
                    <button class="btn btn-xs btn-outline" data-action="close-guidance" data-question-id="<?php echo (int)$r['question_id']; ?>" style="font-size:11px;"><?php echo e(t('grc-assessment.close')); ?></button>
                </div>
                <div class="guidance-content" id="guidance-content-<?php echo (int)$r['question_id']; ?>">
                    <p style="color:#9ca3af;font-size:12px;font-style:italic;"><?php echo e(t('grc-assessment.click_assistant')); ?></p>
                </div>
            </div>

            <!-- Notes Panel (hidden by default) -->
            <div class="notes-panel" id="notes-<?php echo (int)$r['question_id']; ?>" style="display:none;margin-top:12px;border-top:1px solid #e5e7eb;padding-top:12px;">
                <div style="display:flex;gap:6px;align-items:center;margin-bottom:6px;">
                    <textarea class="notes-textarea"
                              data-question="<?php echo (int)$r['question_id']; ?>"
                              rows="2"
                              placeholder="<?php echo e(t('grc-assessment.notes_placeholder')); ?>"
                              style="flex:1;"
                              <?php echo $locked ? 'readonly' : ''; ?>><?php echo e($r['notes'] ?? ''); ?></textarea>
                    <?php if (!$locked): ?>
                    <button class="btn-rewrite" data-action="assistant-rewrite" data-question-id="<?php echo (int)$r['question_id']; ?>" title="<?php echo e(t('grc-assessment.assistant_rewrite')); ?>"><?php echo e(t('grc-assessment.rewrite')); ?></button>
                    <?php endif; ?>
                </div>
                <?php if ($r['assessor_name']): ?>
                <div style="font-size:11px;color:#6b7280;margin-top:4px;"><?php echo e(t('grc-assessment.last_assessed_by')); ?> <?php echo e($r['assessor_name']); ?> <?php echo e(t('grc-assessment.on')); ?> <?php echo e($r['assessed_at']); ?></div>
                <?php endif; ?>

                <?php if ($canManage || $isAuditor): ?>
                <div style="margin-top:8px;display:flex;gap:6px;">
                    <?php if ($canManage): ?>
                    <button class="btn btn-xs btn-warning" data-action="open-task" data-question-id="<?php echo (int)$r['question_id']; ?>" data-question-ref="<?php echo e($r['question_ref']); ?>"><?php echo e(t('grc-assessment.assign_task')); ?></button>
                    <button class="btn btn-xs btn-danger" data-action="open-risk" data-question-id="<?php echo (int)$r['question_id']; ?>" data-question-ref="<?php echo e($r['question_ref']); ?>" data-question-text="<?php echo e($r['question_text']); ?>"><?php echo e(t('grc-assessment.log_risk')); ?></button>
                    <?php endif; ?>
                    <button class="btn btn-xs btn-success" data-action="validate-response" data-response-id="<?php echo (int)$r['id']; ?>" data-status="validated"><?php echo e(t('grc-assessment.validate')); ?></button>
                    <button class="btn btn-xs btn-danger" data-action="validate-response" data-response-id="<?php echo (int)$r['id']; ?>" data-status="rejected"><?php echo e(t('grc-assessment.reject')); ?></button>
                </div>
                <?php endif; ?>

                <!-- Evidence Section -->
                <div class="evidence-section" data-response-id="<?php echo (int)$r['id']; ?>">
                    <div class="evidence-section-label"><?php echo e(t('grc-assessment.evidence_attachments')); ?></div>
                    <ul class="evidence-list" id="ev-list-<?php echo (int)$r['id']; ?>">
                        <li style="color:#9ca3af;font-style:italic;border:none;background:none;padding:2px 0;"><?php echo e(t('grc-assessment.loading')); ?></li>
                    </ul>
                    <?php if (!$locked): ?>
                    <div class="evidence-upload-row">
                        <input type="file" id="ev-file-<?php echo (int)$r['id']; ?>"
                               accept=".pdf,.png,.jpg,.jpeg,.gif,.docx,.xlsx,.doc,.xls,.csv,.txt,.json,.xml">
                        <button class="btn-upload" data-action="upload-evidence" data-response-id="<?php echo (int)$r['id']; ?>"><?php echo e(t('grc-assessment.upload')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php endforeach; ?>
    <?php if ($currentDomain !== '') echo '</div>'; ?>
    </div>

