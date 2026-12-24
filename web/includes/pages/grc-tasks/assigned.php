<?php
// grc-tasks.php: The remediation plans and risks of the signed-in user, read-only. Included in place; runs in the
// page's scope. Only the reader's own rows are read, so no audit has to be opened to anyone for this.
if ($filterView === 'mine'):
$myPlans = $db->fetchAll(
    "SELECT p.*, f.finding_ref, f.title AS finding_title, c.control_ref, c.title AS control_title
     FROM grc_remediation_plans p
     LEFT JOIN grc_audit_findings f ON f.id = p.finding_id
     LEFT JOIN grc_internal_controls c ON c.id = p.control_id
     WHERE p.assigned_to = :uid AND p.status IN ('open', 'in_progress', 'overdue')
     ORDER BY p.planned_completion IS NULL, p.planned_completion",
    [':uid' => (int)$user['id']]
);
$myRisks = $db->fetchAll(
    "SELECT id, risk_ref, title, status, review_date FROM grc_risk_register
     WHERE owner_user_id = :uid AND status != 'closed' ORDER BY inherent_risk_score DESC, risk_ref",
    [':uid' => (int)$user['id']]
);
$canOpenRisks = $isAdmin || $isCyberGRC || $isAuditor || hasGroup('grc_contributors');
?>
            <?php if (!empty($myPlans)): ?>
            <h2 style="font-size:18px;font-weight:600;color:#333;margin:32px 0 12px;" id="my-plans"><?php echo e(t('grc-tasks.my_plans')); ?></h2>
            <?php foreach ($myPlans as $plan):
                $planLate = !empty($plan['planned_completion']) && $plan['planned_completion'] < $today;
            ?>
            <details class="task-card<?php echo $planLate ? ' late' : ''; ?>">
                <summary style="cursor:pointer;">
                    <span class="task-ref"><?php echo e($plan['plan_ref']); ?></span>
                    <span class="priority-badge priority-<?php echo e($plan['priority']); ?>"><?php echo e(GRCService::priorityLabel($plan['priority'])); ?></span>
                    <span class="status-badge status-<?php echo e($plan['status']); ?>"><?php echo e(GRCService::taskStatusLabel($plan['status'])); ?></span>
                    <span style="font-size:15px;font-weight:500;color:#111827;margin-left:6px;"><?php echo e($plan['title']); ?></span>
                </summary>
                <?php if (!empty($plan['description'])): ?>
                <p style="font-size:13px;color:#4b5563;margin:12px 0 8px;"><?php echo nl2br(e($plan['description'])); ?></p>
                <?php endif; ?>
                <div class="task-meta" style="margin-top:8px;">
                    <?php if (!empty($plan['finding_ref'])): ?>
                    <span><?php echo e(t('grc-tasks.finding_label')); ?> <?php echo e($plan['finding_ref'] . ' - ' . $plan['finding_title']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($plan['control_ref'])): ?>
                    <span><?php echo e(t('grc-tasks.control_label')); ?> <?php echo e($plan['control_ref'] . ' - ' . $plan['control_title']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($plan['planned_completion'])): ?>
                    <span><?php echo e(t('grc-tasks.due_label')); ?> <?php echo e(date('M j, Y', strtotime($plan['planned_completion']))); ?></span>
                    <?php endif; ?>
                </div>
            </details>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($myRisks)): ?>
            <h2 style="font-size:18px;font-weight:600;color:#333;margin:32px 0 12px;" id="my-risks"><?php echo e(t('grc-tasks.my_risks')); ?></h2>
            <?php foreach ($myRisks as $risk): ?>
            <div class="task-card">
                <span class="task-ref"><?php echo e($risk['risk_ref']); ?></span>
                <span class="status-badge status-open"><?php echo e(GRCService::riskStatusLabel($risk['status'])); ?></span>
                <?php if ($canOpenRisks): ?>
                <a href="grc-risks.php?view=<?php echo (int)$risk['id']; ?>" style="color:#3b82f6;margin-left:6px;"><?php echo e($risk['title']); ?></a>
                <?php else: ?>
                <span style="margin-left:6px;"><?php echo e($risk['title']); ?></span>
                <?php endif; ?>
                <?php if (!empty($risk['review_date'])): ?>
                <span style="font-size:12px;color:#6b7280;margin-left:10px;"><?php echo e(t('grc-tasks.review_label')); ?> <?php echo e(date('M j, Y', strtotime($risk['review_date']))); ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
<?php endif; ?>
