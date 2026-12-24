<?php /*
   grc-controls.php: Sidebar, header, the control detail or list, and the footer. Included in place; runs in the
   page's scope.
*/ ?>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/../../../sidebar_nav.php'; ?>

        <main class="main-content">
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-controls.internal_controls')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc-controls.intro')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

            <?php if ($controlDetail && $viewId > 0): ?>
            <!-- Control Detail View -->
            <a href="grc-controls.php" class="back-link">&larr; <?php echo e(t('grc-controls.back_to_controls')); ?></a>

            <div class="detail-card">
                <h3><?php echo e($controlDetail['control_ref']); ?> - <?php echo e($controlDetail['title']); ?></h3>
                <div class="detail-grid">
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.status')); ?></div><div class="value"><span class="status-badge status-<?php echo e($controlDetail['implementation_status']); ?>"><?php echo e(str_replace('_', ' ', $controlDetail['implementation_status'])); ?></span></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.type')); ?></div><div class="value"><?php echo e(ucfirst($controlDetail['control_type'] ?? '-')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.category')); ?></div><div class="value"><?php echo e(ucfirst($controlDetail['control_category'] ?? '-')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.owner')); ?></div><div class="value"><?php echo e($controlDetail['owner_name'] ?? t('grc-controls.unassigned')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.frequency')); ?></div><div class="value"><?php echo e(ucfirst(str_replace('_', ' ', $controlDetail['frequency'] ?? '-'))); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.risk_level')); ?></div><div class="value"><?php echo e(ucfirst($controlDetail['risk_level'] ?? '-')); ?></div></div>
                </div>
                <?php if (!empty($controlDetail['description'])): ?>
                <p style="font-size:13px;color:#374151;margin:0;"><?php echo e($controlDetail['description']); ?></p>
                <?php endif; ?>
                <?php if (!$readOnly): ?>
                <div style="margin-top:16px;">
                    <a href="grc-controls.php?edit=<?php echo (int)$controlDetail['id']; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc-controls.edit_control')); ?></a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Control tests (attestations from the integration that owns them; read-only here) -->
            <?php
                $ctDue = $controlDetail['next_test_due'] ?? null;
                $ctOverdue = grcControlTestOverdue($ctDue);
            ?>
            <div class="detail-card" id="control-tests">
                <h3><?php echo e(t('grc-controls.tests')); ?> (<?php echo (int)$controlTestsTotal; ?>)</h3>
                <div class="detail-grid">
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.effectiveness')); ?></div><div class="value"><?php echo e(ucfirst(str_replace('_', ' ', (string)($controlDetail['effectiveness'] ?? 'not_tested')))); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.last_tested')); ?></div><div class="value"><?php echo !empty($controlDetail['last_tested_at']) ? e(date('M j, Y H:i', strtotime($controlDetail['last_tested_at']))) : e(t('grc-controls.never_tested')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc-controls.next_test_due')); ?></div><div class="value<?php echo $ctOverdue ? ' test-due-overdue' : ''; ?>" data-test-due="<?php echo $ctOverdue ? 'overdue' : 'ok'; ?>"><?php if (!empty($ctDue)): ?><?php echo e(date('M j, Y', strtotime($ctDue))); ?><?php if ($ctOverdue): ?><span class="test-overdue-tag"><?php echo e(t('grc-controls.overdue')); ?></span><?php endif; ?><?php else: ?>-<?php endif; ?></div></div>
                </div>
                <?php if (!empty($controlTests)): ?>
                <p class="test-note"><?php echo e(t('grc-controls.tests_read_only')); ?><?php if ($controlTestsTotal > count($controlTests)): ?> <?php echo e(t('grc-controls.tests_showing_latest', count($controlTests), $controlTestsTotal)); ?><?php endif; ?></p>
                <table class="grc-table" id="control-tests-table">
                    <thead><tr><th><?php echo e(t('grc-controls.test_date')); ?></th><th><?php echo e(t('grc-controls.tested_by')); ?></th><th><?php echo e(t('grc-controls.what_tested')); ?></th><th><?php echo e(t('grc-controls.expected_result')); ?></th><th><?php echo e(t('grc-controls.outcome')); ?></th><th><?php echo e(t('grc-controls.test_result')); ?></th><th><?php echo e(t('grc-controls.failure_reason')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($controlTests as $ct): ?>
                    <tr data-test-id="<?php echo (int)$ct['id']; ?>">
                        <td style="white-space:nowrap;"><?php echo e(date('M j, Y H:i', strtotime($ct['tested_at']))); ?><br><span class="test-source"><?php echo e(grcControlTestSourceLabel((string)$ct['source'])); ?></span></td>
                        <td><?php echo e($ct['tested_by']); ?></td>
                        <td><div class="test-text"><?php echo e($ct['what_tested']); ?></div></td>
                        <td><div class="test-text"><?php echo e($ct['expected_result']); ?></div></td>
                        <td><div class="test-text"><?php echo e($ct['outcome']); ?></div></td>
                        <td><span class="test-chip test-chip-<?php echo $ct['result'] === 'pass' ? 'pass' : 'fail'; ?>"><?php echo e(t($ct['result'] === 'pass' ? 'grc-controls.test_pass' : 'grc-controls.test_fail')); ?></span></td>
                        <td><div class="test-text"><?php echo $ct['failure_reason'] !== null && $ct['failure_reason'] !== '' ? e($ct['failure_reason']) : '-'; ?></div></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;margin:0;"><?php echo e(t(!empty($controlDetail['last_tested_at']) ? 'grc-controls.no_tests_dated' : 'grc-controls.no_tests')); ?></p>
                <?php endif; ?>
            </div>

            <!-- Mapped Requirements -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-controls.mapped_requirements')); ?> (<?php echo count($controlDetail['requirements']); ?>)</h3>
                <?php if (!empty($controlDetail['requirements'])): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-controls.framework')); ?></th><th><?php echo e(t('grc-controls.requirement')); ?></th><th><?php echo e(t('grc-controls.coverage')); ?></th><?php if (!$readOnly): ?><th><?php echo e(t('grc-controls.actions')); ?></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($controlDetail['requirements'] as $req): ?>
                    <tr>
                        <td><?php echo e($req['framework_code']); ?></td>
                        <td><?php echo e($req['requirement_ref']); ?> - <?php echo e($req['requirement_title']); ?></td>
                        <td>
                            <?php if (!$readOnly): ?>
                            <form method="post" style="display:inline;" class="coverage-form">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="update_coverage">
                                <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                                <input type="hidden" name="requirement_id" value="<?php echo (int)$req['requirement_id']; ?>">
                                <select name="coverage" class="js-autosubmit" style="padding:4px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;cursor:pointer;background:#fff;">
                                    <option value="full" <?php echo ($req['coverage'] ?? 'full') === 'full' ? 'selected' : ''; ?>><?php echo e(t('grc-controls.full')); ?></option>
                                    <option value="partial" <?php echo ($req['coverage'] ?? '') === 'partial' ? 'selected' : ''; ?>><?php echo e(t('grc-controls.partial')); ?></option>
                                </select>
                            </form>
                            <?php else: ?>
                            <?php echo e(ucfirst($req['coverage'] ?? 'full')); ?>
                            <?php endif; ?>
                        </td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="unmap">
                                <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                                <input type="hidden" name="requirement_id" value="<?php echo (int)$req['requirement_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?php echo e(t('grc-controls.confirm_remove_mapping')); ?>"><?php echo e(t('grc-controls.unmap')); ?></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-controls.no_requirements_mapped')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <!-- Typeahead: search by requirement OR question -->
                <div style="margin-top:12px;">
                    <label style="font-size:12px;color:#6b7280;"><?php echo e(t('grc-controls.add_mapping_label')); ?></label>
                    <div style="position:relative;">
                        <input type="text" id="req_map_search" autocomplete="off" placeholder="<?php echo e(t('grc-controls.search_req_or_q_ph')); ?>" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;box-sizing:border-box;">
                        <div id="req_map_dropdown" style="display:none;position:absolute;z-index:1000;top:100%;left:0;right:0;max-height:300px;overflow-y:auto;background:#fff;border:1px solid #d1d5db;border-top:none;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,0.15);"></div>
                    </div>
                </div>
                <!-- Preview panel for question-based mapping -->
                <div id="bulk_map_preview" style="display:none;margin-top:12px;border:1px solid #d1d5db;border-radius:8px;padding:16px;background:#f9fafb;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <strong id="bulk_map_title" style="font-size:13px;color:#333;"></strong>
                        <button type="button" id="bulk_map_cancel" class="btn btn-sm btn-outline" style="font-size:11px;"><?php echo e(t('grc-controls.cancel')); ?></button>
                    </div>
                    <table class="grc-table" style="margin-bottom:12px;">
                        <thead><tr><th style="width:30px;"><input type="checkbox" id="bulk_check_all" checked></th><th><?php echo e(t('grc-controls.framework')); ?></th><th><?php echo e(t('grc-controls.requirement')); ?></th><th><?php echo e(t('grc-controls.strength')); ?></th><th><?php echo e(t('grc-controls.coverage')); ?></th></tr></thead>
                        <tbody id="bulk_map_body"></tbody>
                    </table>
                    <form method="post" id="bulk_map_form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="bulk_map">
                        <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                        <input type="hidden" name="requirement_ids" id="bulk_req_ids">
                        <input type="hidden" name="coverages" id="bulk_coverages">
                        <button type="submit" class="btn btn-primary" id="bulk_map_submit"><?php echo e(t('grc-controls.map_selected')); ?></button>
                    </form>
                </div>
                <!-- Single requirement mapping form (hidden, used when a single requirement is picked) -->
                <form method="post" id="single_map_form" style="display:none;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="map">
                    <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                    <input type="hidden" name="requirement_id" id="single_req_id">
                    <input type="hidden" name="coverage" id="single_coverage" value="full">
                </form>
                <?php endif; ?>
            </div>

            <!-- Linked Evidence -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-controls.linked_evidence')); ?> (<?php echo count($controlDetail['evidence']); ?>)</h3>
                <?php if (!empty($controlDetail['evidence'])): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-controls.reference')); ?></th><th><?php echo e(t('grc-controls.title')); ?></th><th><?php echo e(t('grc-controls.type')); ?></th><th><?php echo e(t('grc-controls.status')); ?></th><th><?php echo e(t('grc-controls.valid_until')); ?></th><?php if (!$readOnly): ?><th><?php echo e(t('grc-controls.actions')); ?></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($controlDetail['evidence'] as $ev): ?>
                    <tr>
                        <td><a href="grc-evidence.php?view=<?php echo (int)$ev['id']; ?>" style="color:#3b82f6;text-decoration:none;font-weight:500;"><?php echo e($ev['evidence_ref']); ?></a></td>
                        <td><?php echo e($ev['title']); ?></td>
                        <td><?php echo e(GRCService::evidenceTypeLabel($ev['evidence_type'] ?? null)); ?></td>
                        <td><?php echo e(GRCService::evidenceStatusLabel($ev)); ?></td>
                        <td><?php echo $ev['valid_until'] ? e(date('M j, Y', strtotime($ev['valid_until']))) : '-'; ?></td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <?php if (in_array((int)$ev['id'], $ctestEvidenceIds, true)): ?>
                            <span class="test-source" title="<?php echo e(t('grc-controls.control_test_evidence_locked')); ?>"><?php echo e(t('grc-controls.owned_by_test')); ?></span>
                            <?php else: ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="unlink_evidence">
                                <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                                <input type="hidden" name="evidence_id" value="<?php echo (int)$ev['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" data-confirm="<?php echo e(t('grc-controls.confirm_unlink_evidence')); ?>"><?php echo e(t('grc-controls.unlink')); ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-controls.no_evidence_linked')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <!-- Link Existing Evidence -->
                <?php if (!empty($availableEvidence)): ?>
                <form method="post" style="display:flex;gap:8px;align-items:flex-end;margin-top:12px;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="link_evidence">
                    <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                    <div style="flex:1;">
                        <label style="font-size:12px;color:#6b7280;"><?php echo e(t('grc-controls.link_existing_evidence')); ?></label>
                        <select name="evidence_id" required style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                            <option value=""><?php echo e(t('grc-controls.select_evidence')); ?></option>
                            <?php foreach ($availableEvidence as $ae): ?>
                            <option value="<?php echo (int)$ae['id']; ?>"><?php echo e($ae['evidence_ref'] . ' - ' . $ae['title'] . ' (' . GRCService::evidenceTypeLabel($ae['evidence_type']) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo e(t('grc-controls.link')); ?></button>
                </form>
                <?php endif; ?>

                <!-- Create New Evidence -->
                <div style="margin-top:16px;border-top:1px solid #e5e7eb;padding-top:16px;">
                    <button type="button" class="btn btn-sm btn-outline" data-toggle-target="newEvidenceForm">+ <?php echo e(t('grc-controls.new_evidence')); ?></button>
                    <form method="post" enctype="multipart/form-data" id="newEvidenceForm" style="display:none;margin-top:12px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="upload_evidence">
                        <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">

                        <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div>
                                <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.title_required_label')); ?></label>
                                <input type="text" name="title" required placeholder="<?php echo e(t('grc-controls.evidence_title_ph')); ?>" style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                            </div>
                            <div>
                                <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.type')); ?></label>
                                <select name="evidence_type" style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                                    <option value="document"><?php echo e(t('grc-controls.ev_document')); ?></option>
                                    <option value="screenshot"><?php echo e(t('grc-controls.ev_screenshot')); ?></option>
                                    <option value="report"><?php echo e(t('grc-controls.ev_report')); ?></option>
                                    <option value="configuration"><?php echo e(t('grc-controls.ev_configuration')); ?></option>
                                    <option value="certificate"><?php echo e(t('grc-controls.ev_certificate')); ?></option>
                                    <option value="policy"><?php echo e(t('grc-controls.ev_policy')); ?></option>
                                    <option value="api_log"><?php echo e(t('grc-controls.ev_api_log')); ?></option>
                                    <option value="manual_upload"><?php echo e(t('grc-controls.ev_manual_upload')); ?></option>
                                </select>
                            </div>
                        </div>

                        <div style="margin-top:8px;">
                            <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.description')); ?></label>
                            <textarea name="evidence_description" placeholder="<?php echo e(t('grc-controls.optional_description_ph')); ?>" rows="2" style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;font-family:inherit;resize:vertical;"></textarea>
                        </div>

                        <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:8px;">
                            <div>
                                <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.upload_file')); ?></label>
                                <input type="file" name="evidence_file" style="width:100%;font-size:13px;">
                            </div>
                            <div>
                                <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.valid_until')); ?></label>
                                <input type="date" name="valid_until" style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                            </div>
                        </div>

                        <div style="margin-top:8px;">
                            <label style="font-size:12px;color:#6b7280;display:block;margin-bottom:4px;"><?php echo e(t('grc-controls.external_url_optional')); ?></label>
                            <input type="url" name="external_url" placeholder="https://..." style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        </div>

                        <div style="margin-top:12px;">
                            <button type="submit" class="btn btn-primary"><?php echo e(t('grc-controls.create_link_evidence')); ?></button>
                            <button type="button" class="btn btn-outline" data-toggle-target="newEvidenceForm" data-toggle-mode="hide"><?php echo e(t('grc-controls.cancel')); ?></button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <?php elseif ($showForm && !$readOnly): ?>
            <!-- Create/Edit Form -->
            <a href="grc-controls.php" class="back-link">&larr; <?php echo e(t('grc-controls.back_to_controls')); ?></a>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo $editId > 0 ? e(t('grc-controls.edit_control')) : e(t('grc-controls.create_control')); ?><span class="autosave-status"></span></h3>
                <form method="post" class="grc-autosave-form" data-form-type="control_edit" data-form-id="<?php echo $editId > 0 ? (int)$controlDetail['id'] : 'new'; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="<?php echo $editId > 0 ? 'update' : 'create'; ?>">
                    <?php if ($editId > 0): ?>
                    <input type="hidden" name="control_id" value="<?php echo (int)$controlDetail['id']; ?>">
                    <?php endif; ?>

                    <label for="title"><?php echo e(t('grc-controls.title')); ?></label>
                    <input type="text" id="title" name="title" value="<?php echo e($controlDetail['title'] ?? ''); ?>" required placeholder="<?php echo e(t('grc-controls.control_title_ph')); ?>">

                    <label for="description"><?php echo e(t('grc-controls.description')); ?></label>
                    <textarea id="description" name="description" placeholder="<?php echo e(t('grc-controls.describe_control_ph')); ?>"><?php echo e($controlDetail['description'] ?? ''); ?></textarea>

                    <div class="form-row-3">
                        <div>
                            <label for="control_type"><?php echo e(t('grc-controls.type')); ?></label>
                            <select id="control_type" name="control_type">
                                <?php foreach (['preventive', 'detective', 'corrective', 'directive'] as $t): ?>
                                <option value="<?php echo e($t); ?>" <?php echo ($controlDetail['control_type'] ?? '') === $t ? 'selected' : ''; ?>><?php echo e(ucfirst($t)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="control_category"><?php echo e(t('grc-controls.category')); ?></label>
                            <select id="control_category" name="control_category">
                                <?php foreach (['technical', 'administrative', 'physical'] as $c): ?>
                                <option value="<?php echo e($c); ?>" <?php echo ($controlDetail['control_category'] ?? '') === $c ? 'selected' : ''; ?>><?php echo e(ucfirst($c)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="implementation_status"><?php echo e(t('grc-controls.status')); ?></label>
                            <select id="implementation_status" name="implementation_status">
                                <?php foreach (['planned', 'in_progress', 'implemented', 'not_applicable'] as $s): ?>
                                <option value="<?php echo e($s); ?>" <?php echo ($controlDetail['implementation_status'] ?? '') === $s ? 'selected' : ''; ?>><?php echo e(ucfirst(str_replace('_', ' ', $s))); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div>
                            <label for="owner_user_id"><?php echo e(t('grc-controls.owner')); ?></label>
                            <select id="owner_user_id" name="owner_user_id">
                                <option value=""><?php echo e(t('grc-controls.select_owner')); ?></option>
                                <?php foreach ($users as $u): ?>
                                <option value="<?php echo (int)$u['id']; ?>" <?php echo ((int)($controlDetail['owner_user_id'] ?? 0)) === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="frequency"><?php echo e(t('grc-controls.frequency')); ?></label>
                            <select id="frequency" name="frequency">
                                <?php foreach (['ad_hoc', 'daily', 'weekly', 'monthly', 'quarterly', 'annually', 'continuous'] as $f): ?>
                                <option value="<?php echo e($f); ?>" <?php echo ($controlDetail['frequency'] ?? '') === $f ? 'selected' : ''; ?>><?php echo e(ucfirst(str_replace('_', ' ', $f))); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="risk_level"><?php echo e(t('grc-controls.risk_level')); ?></label>
                            <select id="risk_level" name="risk_level">
                                <?php foreach (['low', 'medium', 'high', 'critical'] as $rl): ?>
                                <option value="<?php echo e($rl); ?>" <?php echo ($controlDetail['risk_level'] ?? '') === $rl ? 'selected' : ''; ?>><?php echo e(ucfirst($rl)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <label for="notes"><?php echo e(t('grc-controls.notes')); ?></label>
                    <textarea id="notes" name="notes" placeholder="<?php echo e(t('grc-controls.additional_notes_ph')); ?>"><?php echo e($controlDetail['notes'] ?? ''); ?></textarea>

                    <button type="submit" class="btn btn-primary"><?php echo $editId > 0 ? e(t('grc-controls.update_control')) : e(t('grc-controls.create_control')); ?></button>
                    <a href="grc-controls.php" class="btn btn-outline"><?php echo e(t('grc-controls.cancel')); ?></a>
                </form>
            </div>

            <?php else: ?>
            <!-- Control List -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <form method="get" class="filter-bar">
                    <div>
                        <label for="ct-status"><?php echo e(t('grc-controls.status')); ?></label>
                        <select id="ct-status" name="status" class="js-autosubmit">
                            <option value=""><?php echo e(t('grc-controls.all_statuses')); ?></option>
                            <?php foreach (['planned', 'in_progress', 'implemented', 'not_applicable'] as $s): ?>
                            <option value="<?php echo e($s); ?>" <?php echo ($filters['status'] ?? '') === $s ? 'selected' : ''; ?>><?php echo e(ucfirst(str_replace('_', ' ', $s))); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ct-type"><?php echo e(t('grc-controls.type')); ?></label>
                        <select id="ct-type" name="type" class="js-autosubmit">
                            <option value=""><?php echo e(t('grc-controls.all_types')); ?></option>
                            <?php foreach (['preventive', 'detective', 'corrective', 'directive'] as $t): ?>
                            <option value="<?php echo e($t); ?>" <?php echo ($filters['type'] ?? '') === $t ? 'selected' : ''; ?>><?php echo e(ucfirst($t)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ct-framework-id"><?php echo e(t('grc-controls.framework')); ?></label>
                        <select id="ct-framework-id" name="framework_id" class="js-autosubmit">
                            <option value=""><?php echo e(t('grc-controls.all_frameworks')); ?></option>
                            <?php foreach ($frameworks as $fw): ?>
                            <option value="<?php echo (int)$fw['id']; ?>" <?php echo ((int)($filters['framework_id'] ?? 0)) === (int)$fw['id'] ? 'selected' : ''; ?>><?php echo e($fw['code']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ct-search"><?php echo e(t('grc-controls.search')); ?></label>
                        <input id="ct-search" type="text" name="search" value="<?php echo e($filters['search'] ?? ''); ?>" placeholder="<?php echo e(t('grc-controls.ref_or_title_ph')); ?>">
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-bottom:0;"><?php echo e(t('grc-controls.filter')); ?></button>
                </form>
                <?php if (!$readOnly): ?>
                <a href="grc-controls.php?new=1" class="btn btn-primary">+ <?php echo e(t('grc-controls.new_control')); ?></a>
                <?php endif; ?>
            </div>

            <div style="overflow-x:auto;">
            <table class="grc-table controls-list">
                <thead>
                    <tr>
                        <th><?php echo e(t('grc-controls.reference')); ?></th>
                        <th><?php echo e(t('grc-controls.title')); ?></th>
                        <th><?php echo e(t('grc-controls.status')); ?></th>
                        <th><?php echo e(t('grc-controls.type')); ?></th>
                        <th><?php echo e(t('grc-controls.owner')); ?></th>
                        <th><?php echo e(t('grc-controls.requirements')); ?></th>
                        <th><?php echo e(t('grc-controls.evidence')); ?></th>
                        <th><?php echo e(t('grc-controls.frameworks')); ?></th>
                        <th><?php echo e(t('grc-controls.last_test')); ?></th>
                        <th><?php echo e(t('grc-controls.next_due')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($controls)): ?>
                    <tr><td colspan="10" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc-controls.no_controls_found')); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($controls as $c): ?>
                    <tr>
                        <td><a href="grc-controls.php?view=<?php echo (int)$c['id']; ?>" style="color:#3b82f6;text-decoration:none;font-weight:500;"><?php echo e($c['control_ref']); ?></a></td>
                        <td><?php echo e($c['title']); ?></td>
                        <td><span class="status-badge status-<?php echo e($c['implementation_status']); ?>"><?php echo e(str_replace('_', ' ', $c['implementation_status'])); ?></span></td>
                        <td><?php echo e(ucfirst($c['control_type'] ?? '-')); ?></td>
                        <td><?php echo e($c['owner_name'] ?? '-'); ?></td>
                        <td style="text-align:center;"><?php echo (int)$c['mapped_requirements']; ?></td>
                        <td style="text-align:center;"><?php echo (int)$c['evidence_count']; ?></td>
                        <td style="font-size:12px;color:#6b7280;"><?php echo e($c['frameworks'] ?? '-'); ?></td>
                        <?php $lt = $lastTests[(int)$c['id']] ?? null; $cDue = $c['next_test_due'] ?? null; $cOverdue = grcControlTestOverdue($cDue); ?>
                        <td style="white-space:nowrap;" data-last-test="<?php echo $lt ? e($lt['result']) : (!empty($c['last_tested_at']) ? 'date' : 'none'); ?>"><?php if ($lt): ?><span class="test-chip test-chip-<?php echo $lt['result'] === 'pass' ? 'pass' : 'fail'; ?>"><?php echo e(t($lt['result'] === 'pass' ? 'grc-controls.test_pass' : 'grc-controls.test_fail')); ?></span> <span style="font-size:12px;color:#6b7280;"><?php echo e(date('M j, Y', strtotime($lt['tested_at']))); ?></span><?php elseif (!empty($c['last_tested_at'])): ?><span style="font-size:12px;color:#6b7280;"><?php echo e(date('M j, Y', strtotime($c['last_tested_at']))); ?></span><?php else: ?><span style="font-size:12px;color:#9ca3af;"><?php echo e(t('grc-controls.never_tested')); ?></span><?php endif; ?></td>
                        <td style="white-space:nowrap;font-size:12px;" class="<?php echo $cOverdue ? 'test-due-overdue' : ''; ?>" data-test-due="<?php echo $cOverdue ? 'overdue' : 'ok'; ?>"><?php echo !empty($cDue) ? e(date('M j, Y', strtotime($cDue))) : '-'; ?><?php if ($cOverdue): ?><span class="test-overdue-tag"><?php echo e(t('grc-controls.overdue')); ?></span><?php endif; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>

        </main>
    </div>
    <!-- Footer -->
    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('grc-controls.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

