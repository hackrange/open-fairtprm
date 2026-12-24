<?php /*
   grc-audits.php: Create or edit an audit. Included in place; runs in the page's scope.
*/ ?>
            <!-- Create/Edit Audit -->
            <a href="grc-audits.php" class="back-link">&larr; <?php echo e(t('grc-audits.back_to_audits')); ?></a>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo $editAudit ? e(t('grc-audits.edit_audit')) : e(t('grc-audits.create_audit')); ?></h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="<?php echo $editAudit ? 'update_audit' : 'create_audit'; ?>">
                    <?php if ($editAudit): ?>
                    <input type="hidden" name="audit_id" value="<?php echo (int)$editAudit['id']; ?>">
                    <?php endif; ?>

                    <label for="title"><?php echo e(t('grc-audits.audit_title')); ?></label>
                    <input type="text" id="title" name="title" value="<?php echo e($editAudit['title'] ?? ''); ?>" required>

                    <label for="description"><?php echo e(t('grc-audits.description')); ?>
                        <?php if ($aiEnabled): ?>
                        <button type="button" class="btn-ai" data-action="ai-suggest-description" style="font-size:10px;padding:2px 8px;margin-left:8px;vertical-align:middle;"><?php echo e(t('grc-audits.suggest_with_ai')); ?></button>
                        <?php endif; ?>
                    </label>
                    <textarea id="description" name="description" style="min-height:100px;resize:vertical;"><?php echo e($editAudit['description'] ?? ''); ?></textarea>

                    <div class="form-row">
                        <div>
                            <label for="audit_type"><?php echo e(t('grc-audits.type')); ?></label>
                            <select id="audit_type" name="audit_type">
                                <?php foreach (['internal', 'external', 'certification', 'surveillance', 'readiness'] as $at): ?>
                                <option value="<?php echo e($at); ?>" <?php echo ($editAudit['audit_type'] ?? '') === $at ? 'selected' : ''; ?>><?php echo e(GRCService::auditTypeLabel($at)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="framework_id"><?php echo e(t('grc-audits.framework')); ?></label>
                            <select id="framework_id" name="framework_id">
                                <option value=""><?php echo e(t('grc-audits.none')); ?></option>
                                <?php foreach ($frameworks as $fw): if (!isset($loadedFrameworks[$fw['id']]) && (int)($editAudit['framework_id'] ?? 0) !== (int)$fw['id']) continue; ?>
                                <option value="<?php echo (int)$fw['id']; ?>" <?php echo ((int)($editAudit['framework_id'] ?? 0)) === (int)$fw['id'] ? 'selected' : ''; ?>><?php echo e($fw['code']); ?> - <?php echo e($fw['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label for="scope_id"><?php echo e(t('grc-audits.scope')); ?></label>
                            <select id="scope_id" name="scope_id">
                                <option value=""><?php echo e(t('grc-audits.select_scope')); ?></option>
                                <?php foreach ($scopes as $s): ?>
                                <option value="<?php echo (int)$s['id']; ?>" <?php echo ((int)($editAudit['scope_id'] ?? 0)) === (int)$s['id'] ? 'selected' : ''; ?>><?php echo e($s['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="lead_auditor_id"><?php echo e(t('grc-audits.lead_auditor')); ?></label>
                            <select id="lead_auditor_id" name="lead_auditor_id">
                                <option value=""><?php echo e(t('grc-audits.select')); ?></option>
                                <?php foreach ($leadChoices as $u): ?>
                                <option value="<?php echo (int)$u['id']; ?>" <?php echo ((int)($editAudit['lead_auditor_user_id'] ?? 0)) === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <?php if ($editAudit): ?>
                    <div>
                        <label for="status"><?php echo e(t('grc-audits.status')); ?></label>
                        <select id="status" name="status">
                            <?php foreach (['planning', 'fieldwork', 'reporting', 'remediation', 'closed'] as $as): ?>
                            <option value="<?php echo e($as); ?>" <?php echo ($editAudit['status'] ?? '') === $as ? 'selected' : ''; ?>><?php echo e(GRCService::auditStatusLabel($as)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div>
                            <label for="planned_start_date"><?php echo e(t('grc-audits.planned_start')); ?></label>
                            <input type="date" id="planned_start_date" name="planned_start_date" value="<?php echo e($editAudit['planned_start'] ?? ''); ?>">
                        </div>
                        <div>
                            <label for="planned_end_date"><?php echo e(t('grc-audits.planned_end')); ?></label>
                            <input type="date" id="planned_end_date" name="planned_end_date" value="<?php echo e($editAudit['planned_end'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo $editAudit ? e(t('grc-audits.update_audit')) : e(t('grc-audits.create_audit')); ?></button>
                    <a href="grc-audits.php" class="btn btn-outline"><?php echo e(t('grc-audits.cancel')); ?></a>
                </form>
            </div>

            <?php if ($aiEnabled): ?>
            <script nonce="<?php echo cspNonce(); ?>">
            (function() {
                var csrfToken = <?php echo json_encode($csrfToken); ?>;
                document.addEventListener('click', function(e) {
                    var btn = e.target.closest('[data-action="ai-suggest-description"]');
                    if (!btn) return;
                    var titleEl = document.getElementById('title');
                    var typeEl = document.getElementById('audit_type');
                    var fwEl = document.getElementById('framework_id');
                    var descEl = document.getElementById('description');
                    var title = titleEl ? titleEl.value.trim() : '';
                    var auditType = typeEl ? typeEl.value : '';
                    var fwText = fwEl && fwEl.selectedIndex > 0 ? fwEl.options[fwEl.selectedIndex].text : '';
                    if (!title) { alert(<?php echo json_encode(t('grc-audits.js_enter_audit_title')); ?>); return; }
                    btn.disabled = true;
                    btn.textContent = <?php echo json_encode(t('grc-audits.generating')); ?>;

                    fetch('api/grc-refine-notes.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            csrf_token: csrfToken,
                            notes: 'Generate a professional audit-friendly description for a ' + auditType + ' audit titled "' + title + '"' + (fwText ? ' covering the ' + fwText + ' framework' : '') + '. Write 2-3 sentences in formal language describing the audit scope, objectives, and methodology. Write in the affirmative present tense.',
                            requirement_ref: 'Audit Description',
                            requirement_title: title,
                            assessment_status: ''
                        })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.csrf_token) csrfToken = data.csrf_token;
                        if (data.queued && data.job_id) {
                            (function pollJob() {
                                setTimeout(function() {
                                    fetch('api/ai-job-status.php?id=' + data.job_id).then(function(r) { return r.json(); }).then(function(poll) {
                                        if (poll.csrf_token) csrfToken = poll.csrf_token;
                                        if (poll.status === 'completed' && poll.result) {
                                            btn.disabled = false; btn.textContent = <?php echo json_encode(t('grc-audits.suggest_with_ai')); ?>;
                                            if (poll.result.refined) { descEl.value = poll.result.refined; descEl.style.borderColor = '#6366f1'; setTimeout(function() { descEl.style.borderColor = ''; }, 2000); }
                                            else if (poll.result.content) { descEl.value = poll.result.content; descEl.style.borderColor = '#6366f1'; setTimeout(function() { descEl.style.borderColor = ''; }, 2000); }
                                        } else if (poll.status === 'failed') {
                                            btn.disabled = false; btn.textContent = <?php echo json_encode(t('grc-audits.suggest_with_ai')); ?>; alert('Error:' + (poll.error || 'Failed'));
                                        } else { pollJob(); }
                                    }).catch(function() { btn.disabled = false; btn.textContent = <?php echo json_encode(t('grc-audits.suggest_with_ai')); ?>; });
                                }, 3000);
                            })();
                            return;
                        }
                        btn.disabled = false;
                        btn.textContent = <?php echo json_encode(t('grc-audits.suggest_with_ai')); ?>;
                        if (data.error) { alert('Error:' + data.error); return; }
                        if (data.refined) {
                            descEl.value = data.refined;
                            descEl.style.borderColor = '#6366f1';
                            setTimeout(function() { descEl.style.borderColor = ''; }, 2000);
                        }
                    })
                    .catch(function(err) {
                        btn.disabled = false;
                        btn.textContent = <?php echo json_encode(t('grc-audits.suggest_with_ai')); ?>;
                        alert('Request failed: ' + err.message);
                    });
                });
            })();
            </script>
            <?php endif; ?>
