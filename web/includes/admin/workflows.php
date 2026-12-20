<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Assessment Workflow Rules
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Centralized management of assessment workflow rules. Each rule defines:
 * "When [source template] is completed (always, or when [question] equals
 * [value]), automatically create [target templates] for that vendor", or
 * "When a vendor is approved, automatically create [target templates]".
 *
 * Rules fire on assessment completion or vendor approval. The recipient gets
 * an email with each new assessment link. Assessments a rule creates run the
 * rules again when they are completed, so rules chain. Duplicate checks keep a
 * rule from re-firing, and a template already in the chain is never re-created.
 */

require_once __DIR__ . '/../classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();
$assessmentService->initializeTables();

$ruleTriggerEvents = [VendorAssessmentService::RULE_EVENT_ASSESSMENT_COMPLETED, VendorAssessmentService::RULE_EVENT_VENDOR_APPROVED];
$ruleConditionOperators = ['equals', 'always'];
$ruleMaxTargets = 20;

/**
 * Validate a create/update POST into an assessment_workflow_rules row. Every
 * value is re-checked server-side: the trigger and condition are allowlisted,
 * every template must be an active template, the question must belong to the
 * source template, and the source can never be one of its own targets.
 * Returns ['row' => [...], 'targets' => [...]] or ['error' => message].
 */
$parseRulePost = function (array $post) use ($assessmentService, $ruleTriggerEvents, $ruleConditionOperators, $ruleMaxTargets) {
    $name = trim((string)($post['rule_name'] ?? ''));
    $description = trim((string)($post['rule_description'] ?? ''));
    $event = (string)($post['trigger_event'] ?? VendorAssessmentService::RULE_EVENT_ASSESSMENT_COMPLETED);
    if (!in_array($event, $ruleTriggerEvents, true)) $event = VendorAssessmentService::RULE_EVENT_ASSESSMENT_COMPLETED;
    $operator = (string)($post['condition_operator'] ?? 'equals');
    if (!in_array($operator, $ruleConditionOperators, true)) $operator = 'equals';
    $assignTo = (string)($post['assign_to'] ?? 'vendor');
    if (!in_array($assignTo, ['vendor', 'stakeholder', 'creator'], true)) $assignTo = 'vendor';

    $activeIds = [];
    foreach ($assessmentService->getTemplates(true) as $tpl) $activeIds[(int)$tpl['id']] = true;

    $targets = [];
    $rawTargets = $post['target_template_ids'] ?? [];
    if (!is_array($rawTargets)) $rawTargets = [$rawTargets];
    foreach ($rawTargets as $v) {
        $v = (int)$v;
        if ($v > 0 && isset($activeIds[$v])) $targets[$v] = $v;
    }
    $targets = array_values($targets);

    if ($name === '' || mb_strlen($name) > 255) return ['error' => t('admin_workflows.error_all_fields_required')];
    if (empty($targets)) return ['error' => t('admin_workflows.error_target_required')];
    if (count($targets) > $ruleMaxTargets) return ['error' => sprintf(t('admin_workflows.error_too_many_targets'), $ruleMaxTargets)];

    $sourceTemplateId = null;
    $questionId = null;
    $conditionValue = null;
    if ($event === VendorAssessmentService::RULE_EVENT_ASSESSMENT_COMPLETED) {
        $sourceTemplateId = (int)($post['source_template_id'] ?? 0);
        if (!$sourceTemplateId || !isset($activeIds[$sourceTemplateId])) return ['error' => t('admin_workflows.error_all_fields_required')];
        if (in_array($sourceTemplateId, $targets, true)) return ['error' => t('admin_workflows.error_templates_must_differ')];
        if ($operator === 'equals') {
            $questionId = (int)($post['question_id'] ?? 0);
            $conditionValue = trim((string)($post['condition_value'] ?? ''));
            if (!$questionId || $conditionValue === '' || mb_strlen($conditionValue) > 255) return ['error' => t('admin_workflows.error_all_fields_required')];
            if (!$assessmentService->questionBelongsToTemplate($questionId, $sourceTemplateId)) return ['error' => t('admin_workflows.error_question_not_in_template')];
        }
    } else {
        // Approval has no source template and no question.
        $operator = 'always';
    }

    return [
        'targets' => $targets,
        'row' => [
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'trigger_event' => $event,
            'source_template_id' => $sourceTemplateId,
            'question_id' => $questionId,
            'condition_operator' => $operator,
            'condition_value' => $conditionValue,
            'target_template_id' => $targets[0],
            'target_template_ids' => json_encode($targets),
            'assign_to' => $assignTo,
        ],
    ];
};

require __DIR__ . '/workflows/actions.php';
require __DIR__ . '/workflows/data.php';
?>

<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_workflows.page_title')); ?></h1>
    <p><?php echo e(t('admin_workflows.page_subtitle')); ?></p>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h3 style="margin:0;"><?php echo e(t('admin_workflows.rules_heading')); ?></h3>
        <button class="btn btn-primary" data-action="openCreateRule"><?php echo e(t('admin_workflows.create_rule_button')); ?></button>
    </div>

    <?php if (empty($rules)): ?>
    <div style="text-align:center; padding:40px; color:#666;">
        <h3><?php echo e(t('admin_workflows.empty_heading')); ?></h3>
        <p><?php echo e(t('admin_workflows.empty_text')); ?></p>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th><?php echo e(t('admin_workflows.th_rule_name')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_when')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_condition')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_then_create')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_assign_to')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_status')); ?></th>
                    <th><?php echo e(t('admin_workflows.th_actions')); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rules as $rule): ?>
                <tr>
                    <td>
                        <strong><?php echo e($rule['name']); ?></strong>
                        <?php if ($rule['description']): ?>
                        <br><span style="font-size:12px; color:#666;"><?php echo e(mb_strimwidth($rule['description'], 0, 60, '...')); ?></span>
                        <?php endif; ?>
                    </td>
                    <?php
                    $ruleEvent = $rule['trigger_event'] ?? 'assessment_completed';
                    $ruleOperator = $rule['condition_operator'] ?? 'equals';
                    $ruleTargets = VendorAssessmentService::ruleTargetTemplateIds($rule);
                    ?>
                    <td>
                        <?php if ($ruleEvent === 'vendor_approved'): ?>
                        <?php echo e(t('admin_workflows.event_vendor_approved_short')); ?>
                        <?php else: ?>
                        <?php echo e($rule['source_template_name'] ?? t('admin_workflows.deleted_template')); ?>
                        <br><span class="badge badge-blue" style="font-size:10px;"><?php echo e($categoryLabels[$rule['source_template_category'] ?? ''] ?? $rule['source_template_category'] ?? ''); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="max-width:240px;">
                        <?php if ($ruleOperator === 'always' || $ruleEvent === 'vendor_approved'): ?>
                        <span class="badge badge-purple" style="font-size:11px;"><?php echo e(t('admin_workflows.condition_always_short')); ?></span>
                        <?php else: ?>
                        <span style="font-size:13px;"><?php echo e(mb_strimwidth($rule['question_text'] ?? t('admin_workflows.deleted_question'), 0, 60, '...')); ?></span>
                        <br><span style="font-size:12px; color:#666;"><?php echo e(t('admin_workflows.th_equals')); ?></span>
                        <code style="background:#f3f4f6; padding:2px 6px; border-radius:3px; font-size:12px;"><?php echo e($rule['condition_value']); ?></code>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($ruleTargets as $i => $tid): $tplRow = $templateNames[$tid] ?? null; ?>
                        <?php if ($i > 0): ?><br><?php endif; ?>
                        <?php echo e($tplRow['name'] ?? t('admin_workflows.deleted_template')); ?>
                        <?php if ($tplRow): ?><span class="badge badge-blue" style="font-size:10px;"><?php echo e($categoryLabels[$tplRow['category'] ?? ''] ?? $tplRow['category'] ?? ''); ?></span><?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <?php
                        $assignLabels = ['vendor' => t('admin_workflows.assign_vendor'), 'stakeholder' => t('admin_workflows.assign_stakeholder'), 'creator' => t('admin_workflows.assign_creator')];
                        echo e($assignLabels[$rule['assign_to'] ?? 'vendor'] ?? t('admin_workflows.assign_vendor'));
                        ?>
                    </td>
                    <td>
                        <span class="badge <?php echo $rule['is_active'] ? 'badge-success' : ''; ?>" style="<?php echo !$rule['is_active'] ? 'background:#e5e7eb; color:#6b7280;' : ''; ?>">
                            <?php echo e($rule['is_active'] ? t('admin_workflows.status_active') : t('admin_workflows.status_inactive')); ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap;">
                        <button class="btn btn-sm btn-primary" data-action="editRule" data-arg="<?php echo e(json_encode([
                            'id' => $rule['id'],
                            'name' => $rule['name'],
                            'description' => $rule['description'] ?? '',
                            'trigger_event' => $ruleEvent,
                            'condition_operator' => $ruleOperator,
                            'source_template_id' => $rule['source_template_id'] !== null ? (int)$rule['source_template_id'] : null,
                            'question_id' => $rule['question_id'] !== null ? (int)$rule['question_id'] : null,
                            'condition_value' => $rule['condition_value'] ?? '',
                            'target_template_ids' => $ruleTargets,
                            'assign_to' => $rule['assign_to'] ?? 'vendor',
                        ])); ?>"><?php echo e(t('admin_workflows.action_edit')); ?></button>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="rule_id" value="<?php echo (int)$rule['id']; ?>">
                            <button type="submit" name="toggle_rule" class="btn btn-sm" style="background:<?php echo $rule['is_active'] ? '#6b7280' : '#22c55e'; ?>; color:white;">
                                <?php echo e($rule['is_active'] ? t('admin_workflows.action_disable') : t('admin_workflows.action_enable')); ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('admin_workflows.confirm_delete_rule')); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="rule_id" value="<?php echo (int)$rule['id']; ?>">
                            <button type="submit" name="delete_rule" class="btn btn-sm" style="background:#ef4444; color:white;"><?php echo e(t('admin_workflows.action_delete')); ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- How It Works info card -->
<div class="card">
    <h3><?php echo e(t('admin_workflows.how_heading')); ?></h3>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:20px; margin-top:15px;">
        <div style="text-align:center; padding:15px;">
            <div style="font-size:28px; margin-bottom:8px;">1.</div>
            <strong><?php echo e(t('admin_workflows.step1_heading')); ?></strong>
            <p style="font-size:13px; color:#666; margin-top:5px;"><?php echo e(t('admin_workflows.step1_text')); ?></p>
        </div>
        <div style="text-align:center; padding:15px;">
            <div style="font-size:28px; margin-bottom:8px;">2.</div>
            <strong><?php echo e(t('admin_workflows.step2_heading')); ?></strong>
            <p style="font-size:13px; color:#666; margin-top:5px;"><?php echo e(t('admin_workflows.step2_text')); ?></p>
        </div>
        <div style="text-align:center; padding:15px;">
            <div style="font-size:28px; margin-bottom:8px;">3.</div>
            <strong><?php echo e(t('admin_workflows.step3_heading')); ?></strong>
            <p style="font-size:13px; color:#666; margin-top:5px;"><?php echo e(t('admin_workflows.step3_text')); ?></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/workflows/view/modal.php'; ?>
<?php require __DIR__ . '/workflows/view/script.php'; ?>
