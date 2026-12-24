<?php /*
   grc-audits.php: Audit list. Included in place; runs in the page's scope.
*/ ?>
            <!-- Audit List -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <form method="get" class="filter-bar">
                    <div>
                        <label for="al-status"><?php echo e(t('grc-audits.status')); ?></label>
                        <select id="al-status" name="status" class="auto-submit">
                            <option value=""><?php echo e(t('grc-audits.all_statuses')); ?></option>
                            <?php foreach (['planning', 'fieldwork', 'reporting', 'remediation', 'closed'] as $s): ?>
                            <option value="<?php echo e($s); ?>" <?php echo ($_GET['status'] ?? '') === $s ? 'selected' : ''; ?>><?php echo e(GRCService::auditStatusLabel($s)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="al-framework-id"><?php echo e(t('grc-audits.framework')); ?></label>
                        <select id="al-framework-id" name="framework_id" class="auto-submit">
                            <option value=""><?php echo e(t('grc-audits.all_frameworks')); ?></option>
                            <?php foreach ($frameworks as $fw): if (!isset($auditedFrameworks[$fw['id']]) && (int)($_GET['framework_id'] ?? 0) !== (int)$fw['id']) continue; ?>
                            <option value="<?php echo (int)$fw['id']; ?>" <?php echo ((int)($_GET['framework_id'] ?? 0)) === (int)$fw['id'] ? 'selected' : ''; ?>><?php echo e($fw['code'] . ' - ' . $fw['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-bottom:0;"><?php echo e(t('grc-audits.filter')); ?></button>
                </form>
                <?php if (!$readOnly): ?>
                <a href="grc-audits.php?new=1" class="btn btn-primary">+ <?php echo e(t('grc-audits.new_audit')); ?></a>
                <?php endif; ?>
            </div>

            <table class="grc-table">
                <thead>
                    <tr>
                        <th><?php echo e(t('grc-audits.reference')); ?></th>
                        <th><?php echo e(t('grc-audits.title')); ?></th>
                        <th><?php echo e(t('grc-audits.status')); ?></th>
                        <th><?php echo e(t('grc-audits.type')); ?></th>
                        <th><?php echo e(t('grc-audits.framework')); ?></th>
                        <th><?php echo e(t('grc-audits.scope')); ?></th>
                        <th><?php echo e(t('grc-audits.lead_auditor')); ?></th>
                        <th><?php echo e(t('grc-audits.findings')); ?></th>
                        <th><?php echo e(t('grc-audits.open')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($audits)): ?>
                    <tr><td colspan="9" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc-audits.no_audits_found')); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($audits as $a): ?>
                    <tr>
                        <td><a href="grc-audits.php?view=<?php echo (int)$a['id']; ?>" style="color:#3b82f6;text-decoration:none;font-weight:500;"><?php echo e($a['audit_ref']); ?></a></td>
                        <td><?php echo e($a['title']); ?></td>
                        <td><span class="status-badge status-<?php echo e($a['status']); ?>"><?php echo e(GRCService::auditStatusLabel($a['status'])); ?></span></td>
                        <td><?php echo e(GRCService::auditTypeLabel($a['audit_type'])); ?></td>
                        <td><?php echo e($a['framework_code'] ?? '-'); ?></td>
                        <td><?php echo e($a['scope_name'] ?? '-'); ?></td>
                        <td><?php echo e($a['lead_auditor_name'] ?? '-'); ?></td>
                        <td style="text-align:center;"><?php echo (int)$a['finding_count']; ?></td>
                        <td style="text-align:center;<?php echo (int)$a['open_findings'] > 0 ? 'color:#dc3545;font-weight:600;' : ''; ?>"><?php echo (int)$a['open_findings']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
