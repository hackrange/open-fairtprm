<?php /*
   includes/admin/workflows.php: Page script: template and question pickers, conditions and multi-target actions.
   Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Pre-loaded template question data for dynamic dropdowns
var templateQuestionData = <?php echo json_encode($templateQuestionData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

// Track current question data for value population
var currentQuestions = [];

function onSourceTemplateChange(templateId) {
    var qSelect = document.getElementById('ruleQuestion');
    var vSelect = document.getElementById('ruleConditionValue');
    var vText = document.getElementById('ruleConditionValueText');

    // Reset downstream dropdowns
    qSelect.innerHTML = '<option value="">' + <?php echo json_encode(t('admin_workflows.opt_select_question')); ?> + '</option>';
    vSelect.innerHTML = '<option value="">' + <?php echo json_encode(t('admin_workflows.opt_select_question_first')); ?> + '</option>';
    vSelect.style.display = '';
    vText.style.display = 'none';
    vText.value = '';

    if (!templateId || !templateQuestionData[templateId]) {
        currentQuestions = [];
        return;
    }

    currentQuestions = templateQuestionData[templateId];
    var currentSection = '';
    currentQuestions.forEach(function(q) {
        var opt = document.createElement('option');
        opt.value = q.id;
        var prefix = q.section ? '[' + q.section + '] ' : '';
        var text = q.text.length > 60 ? q.text.substring(0, 57) + '...' : q.text;
        opt.textContent = prefix + text;
        opt.setAttribute('data-type', q.type);
        qSelect.appendChild(opt);
    });
}

function onQuestionChange(questionId) {
    var vSelect = document.getElementById('ruleConditionValue');
    var vText = document.getElementById('ruleConditionValueText');

    vSelect.innerHTML = '<option value="">--</option>';
    vSelect.style.display = '';
    vText.style.display = 'none';
    vText.value = '';

    if (!questionId) return;

    // Find the question in current data
    var question = null;
    for (var i = 0; i < currentQuestions.length; i++) {
        if (currentQuestions[i].id == questionId) {
            question = currentQuestions[i];
            break;
        }
    }

    if (!question) return;

    // For types with predefined options, show dropdown
    var hasOptions = ['select', 'radio', 'checkbox', 'button_group', 'button_group_multi'].indexOf(question.type) !== -1;
    if (hasOptions && question.options && question.options.length > 0) {
        question.options.forEach(function(opt) {
            var el = document.createElement('option');
            el.value = opt;
            el.textContent = opt;
            vSelect.appendChild(el);
        });
    } else {
        // For text/textarea/number/email types, show a free-text input instead
        vSelect.style.display = 'none';
        vSelect.removeAttribute('name');
        vText.style.display = '';
        vText.setAttribute('name', 'condition_value');
    }
}

// Show the fields that apply to the chosen trigger and condition, and keep
// `required` only on visible inputs (a hidden required field blocks submit).
function syncRuleFormVisibility() {
    var event = document.getElementById('ruleTriggerEvent').value;
    var completed = event === 'assessment_completed';
    var operator = document.getElementById('ruleConditionOperator').value;
    var needsQuestion = completed && operator === 'equals';

    document.getElementById('ruleCompletedFields').style.display = completed ? '' : 'none';
    document.getElementById('ruleApprovedHelp').style.display = completed ? 'none' : '';
    document.getElementById('ruleQuestionFields').style.display = needsQuestion ? '' : 'none';

    var src = document.getElementById('ruleSourceTemplate');
    var q = document.getElementById('ruleQuestion');
    var vSelect = document.getElementById('ruleConditionValue');
    var vText = document.getElementById('ruleConditionValueText');
    src.required = completed;
    q.required = needsQuestion;
    vSelect.required = needsQuestion && vSelect.style.display !== 'none';
    vText.required = needsQuestion && vText.style.display !== 'none';
    syncSourceTargetLock();
}

// A template can't trigger itself: disable (and untick) the source in the target list.
function syncSourceTargetLock() {
    var completed = document.getElementById('ruleTriggerEvent').value === 'assessment_completed';
    var srcId = completed ? document.getElementById('ruleSourceTemplate').value : '';
    document.querySelectorAll('#ruleTargetList label[data-target-id]').forEach(function(label) {
        var box = label.querySelector('input[type="checkbox"]');
        var isSource = srcId !== '' && label.getAttribute('data-target-id') === srcId;
        label.classList.toggle('is-source', isSource);
        box.disabled = isSource;
        if (isSource) box.checked = false;
    });
}

function setRuleTargets(ids) {
    var wanted = {};
    (ids || []).forEach(function(id) { wanted[String(id)] = true; });
    document.querySelectorAll('#ruleTargetList input[type="checkbox"]').forEach(function(box) {
        box.checked = !!wanted[box.value];
    });
}

function openCreateRule() {
    resetRuleModal();
    openRuleModal();
}

function openRuleModal() {
    var modal = document.getElementById('ruleModal');
    modal.style.display = 'block';
    var body = modal.querySelector('.rule-modal-body');
    if (body) body.scrollTop = 0;
}

function resetRuleModal() {
    document.getElementById('ruleModalTitle').textContent = <?php echo json_encode(t('admin_workflows.modal_title_create')); ?>;
    document.getElementById('ruleId').value = '';
    document.getElementById('ruleName').value = '';
    document.getElementById('ruleDescription').value = '';
    document.getElementById('ruleTriggerEvent').value = 'assessment_completed';
    document.getElementById('ruleConditionOperator').value = 'always';
    document.getElementById('ruleSourceTemplate').value = '';
    document.getElementById('ruleQuestion').innerHTML = '<option value="">' + <?php echo json_encode(t('admin_workflows.opt_select_template_first')); ?> + '</option>';
    document.getElementById('ruleConditionValue').innerHTML = '<option value="">' + <?php echo json_encode(t('admin_workflows.opt_select_question_first')); ?> + '</option>';
    document.getElementById('ruleConditionValue').style.display = '';
    document.getElementById('ruleConditionValue').setAttribute('name', 'condition_value');
    document.getElementById('ruleConditionValueText').style.display = 'none';
    document.getElementById('ruleConditionValueText').removeAttribute('name');
    document.getElementById('ruleConditionValueText').value = '';
    setRuleTargets([]);
    document.getElementById('ruleAssignTo').value = 'vendor';

    var btn = document.getElementById('ruleSubmitBtn');
    btn.name = 'create_rule';
    btn.textContent = <?php echo json_encode(t('admin_workflows.create_rule_submit')); ?>;
    syncRuleFormVisibility();
}

function editRule(dataStr) {
    var data = typeof dataStr === 'string' ? JSON.parse(dataStr) : dataStr;
    resetRuleModal();
    document.getElementById('ruleModalTitle').textContent = <?php echo json_encode(t('admin_workflows.modal_title_edit')); ?>;
    document.getElementById('ruleId').value = data.id;
    document.getElementById('ruleName').value = data.name;
    document.getElementById('ruleDescription').value = data.description || '';
    document.getElementById('ruleTriggerEvent').value = data.trigger_event === 'vendor_approved' ? 'vendor_approved' : 'assessment_completed';
    document.getElementById('ruleConditionOperator').value = data.condition_operator === 'always' ? 'always' : 'equals';

    if (data.source_template_id) {
        // Set source template and trigger question population
        document.getElementById('ruleSourceTemplate').value = data.source_template_id;
        onSourceTemplateChange(String(data.source_template_id));
    }

    if (data.condition_operator !== 'always' && data.question_id) {
        // Set question after population
        document.getElementById('ruleQuestion').value = data.question_id;
        onQuestionChange(String(data.question_id));

        // Set condition value: try dropdown first, fall back to text input
        var vSelect = document.getElementById('ruleConditionValue');
        var vText = document.getElementById('ruleConditionValueText');
        if (vSelect.style.display !== 'none') {
            vSelect.value = data.condition_value;
            // If value not found in options, switch to text
            if (vSelect.value !== data.condition_value) {
                vSelect.style.display = 'none';
                vSelect.removeAttribute('name');
                vText.style.display = '';
                vText.setAttribute('name', 'condition_value');
                vText.value = data.condition_value;
            }
        } else {
            vText.value = data.condition_value;
        }
    }

    setRuleTargets(data.target_template_ids || []);
    document.getElementById('ruleAssignTo').value = data.assign_to || 'vendor';

    var btn = document.getElementById('ruleSubmitBtn');
    btn.name = 'update_rule';
    btn.textContent = <?php echo json_encode(t('admin_workflows.update_rule_submit')); ?>;

    syncRuleFormVisibility();
    openRuleModal();
}

document.getElementById('ruleTriggerEvent').addEventListener('change', syncRuleFormVisibility);
document.getElementById('ruleConditionOperator').addEventListener('change', syncRuleFormVisibility);
// Runs after the delegated onSourceTemplateChange handler on document.body.
document.getElementById('ruleSourceTemplate').addEventListener('change', function() {
    setTimeout(syncRuleFormVisibility, 0);
});
document.getElementById('ruleQuestion').addEventListener('change', function() {
    setTimeout(syncRuleFormVisibility, 0);
});

// Fix form submission: ensure condition_value name is set on the right input,
// and require at least one target template.
document.getElementById('ruleForm').addEventListener('submit', function(e) {
    var anyTarget = document.querySelector('#ruleTargetList input[type="checkbox"]:checked');
    if (!anyTarget) {
        e.preventDefault();
        alert(<?php echo json_encode(t('admin_workflows.error_target_required')); ?>);
        return;
    }
    var vSelect = document.getElementById('ruleConditionValue');
    var vText = document.getElementById('ruleConditionValueText');
    if (vText.style.display !== 'none') {
        vSelect.removeAttribute('name');
        vText.setAttribute('name', 'condition_value');
    } else {
        vSelect.setAttribute('name', 'condition_value');
        vText.removeAttribute('name');
    }
});
</script>
