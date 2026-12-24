/**
 * Assessment Template Builder JS
 *
 * AJAX-based section/question management for the admin template builder.
 * Uses up/down arrows for reordering (no external drag-and-drop library needed).
 */

// ============================================================
// HELPERS
// ============================================================

function builderFetch(url, data) {
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);
    for (const [key, val] of Object.entries(data)) {
        formData.append(key, val);
    }
    return fetch(url, { method: 'POST', body: formData })
        .then(r => r.json())
        .then(result => {
            if (result.csrf_token) csrfToken = result.csrf_token;
            return result;
        });
}

function reloadPage() {
    window.location.reload();
}

// ============================================================
// ROLE VISIBILITY HELPERS (onboarding templates only)
// The .sec-visible-role / .q-visible-role checkboxes only exist when the
// template category is 'onboarding', so every helper is a no-op otherwise.
// ============================================================

function setRoleCheckboxes(selector, roles) {
    var arr = [];
    if (Array.isArray(roles)) {
        arr = roles;
    } else if (typeof roles === 'string' && roles) {
        try { var p = JSON.parse(roles); if (Array.isArray(p)) arr = p; } catch (e) {}
    }
    document.querySelectorAll(selector).forEach(function(cb) { cb.checked = arr.indexOf(cb.value) !== -1; });
}

function getRoleCheckboxes(selector) {
    var out = [];
    document.querySelectorAll(selector).forEach(function(cb) { if (cb.checked) out.push(cb.value); });
    return out;
}

// ============================================================
// SECTION OPERATIONS
// ============================================================

// Role controls (visible/editable) only apply to CUSTOM (added) sections/questions.
// Standard/default onboarding questions never show them (they are not gated).
function setRoleControlsVisible(containerId, show) {
    var el = document.getElementById(containerId);
    if (el) el.style.display = show ? 'block' : 'none';
}
function isCustomSectionId(id) {
    return typeof customSectionIds !== 'undefined' && customSectionIds.indexOf(parseInt(id, 10)) !== -1;
}
function isCustomQuestionId(id) {
    return typeof customQuestionIds !== 'undefined' && customQuestionIds.indexOf(parseInt(id, 10)) !== -1;
}

function addSection() {
    document.getElementById('sectionModalId').value = '';
    document.getElementById('sectionModalName').value = '';
    document.getElementById('sectionModalDesc').value = '';
    setRoleCheckboxes('.sec-visible-role', []);
    setRoleCheckboxes('.sec-editable-role', []);
    // A new section is an addition => custom => allow role controls.
    setRoleControlsVisible('sectionModalRoleControls', true);
    document.getElementById('sectionModalTitle').textContent = 'Add Section';
    document.getElementById('sectionModal').style.display = 'block';
}

function editSection(sectionId, name, description, visibleRoles, editableRoles) {
    document.getElementById('sectionModalId').value = sectionId;
    document.getElementById('sectionModalName').value = name;
    document.getElementById('sectionModalDesc').value = description;
    setRoleCheckboxes('.sec-visible-role', visibleRoles);
    setRoleCheckboxes('.sec-editable-role', editableRoles);
    setRoleControlsVisible('sectionModalRoleControls', isCustomSectionId(sectionId));
    document.getElementById('sectionModalTitle').textContent = 'Edit Section';
    document.getElementById('sectionModal').style.display = 'block';
}

function saveSection() {
    var sectionId = document.getElementById('sectionModalId').value;
    var name = document.getElementById('sectionModalName').value.trim();
    var desc = document.getElementById('sectionModalDesc').value.trim();

    if (!name) { alert('Section name is required.'); return; }

    var data = {
        template_id: templateId,
        name: name,
        description: desc,
        visible_roles: JSON.stringify(getRoleCheckboxes('.sec-visible-role')),
        editable_roles: JSON.stringify(getRoleCheckboxes('.sec-editable-role'))
    };
    if (sectionId) data.section_id = sectionId;

    builderFetch('api/template-section-save.php', data).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to save section.');
        }
    }).catch(function() {
        alert('Failed to save section.');
    });
}

function deleteSection(sectionId) {
    if (!confirm('Delete this section and all its questions? This cannot be undone.')) return;

    builderFetch('api/template-section-delete.php', {
        section_id: sectionId,
        template_id: templateId
    }).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to delete section.');
        }
    }).catch(function() {
        alert('Failed to delete section.');
    });
}

function reorderSection(sectionId, direction) {
    var sections = document.querySelectorAll('.builder-section');
    var ids = Array.from(sections).map(function(el) { return parseInt(el.dataset.sectionId); });
    var idx = ids.indexOf(sectionId);

    if (direction === 'up' && idx > 0) {
        ids.splice(idx, 1);
        ids.splice(idx - 1, 0, sectionId);
    } else if (direction === 'down' && idx < ids.length - 1) {
        ids.splice(idx, 1);
        ids.splice(idx + 1, 0, sectionId);
    } else {
        return;
    }

    builderFetch('api/template-section-reorder.php', {
        template_id: templateId,
        section_ids: JSON.stringify(ids)
    }).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to reorder sections.');
        }
    });
}

// ============================================================
// QUESTION OPERATIONS
// ============================================================

function addQuestion(sectionId) {
    document.getElementById('qModalId').value = '';
    document.getElementById('qModalSectionId').value = sectionId;
    document.getElementById('qModalText').value = '';
    document.getElementById('qModalType').value = 'text';
    document.getElementById('qModalRequired').value = '1';
    document.getElementById('qModalHelp').value = '';
    if (document.getElementById('qModalFieldName')) document.getElementById('qModalFieldName').value = '';
    document.getElementById('qModalOptions').value = '';
    document.getElementById('qModalDependsOn').value = '';
    loadDependsOnValues([]);
    setGapRule({});
    setRoleCheckboxes('.q-visible-role', []);
    setRoleCheckboxes('.q-editable-role', []);
    // A new question is an addition => custom => allow role controls.
    setRoleControlsVisible('qModalRoleControls', true);
    document.getElementById('questionModalTitle').textContent = 'Add Question';
    toggleOptionsEditor();
    document.getElementById('questionModal').style.display = 'block';
}

function editQuestion(questionId) {
    var q = questionDataCache[questionId];
    if (!q) { alert('Question data not found.'); return; }

    document.getElementById('qModalId').value = q.id;
    document.getElementById('qModalSectionId').value = q.section_id;
    document.getElementById('qModalText').value = q.question_text;
    document.getElementById('qModalType').value = q.question_type;
    document.getElementById('qModalRequired').value = q.is_required ? '1' : '0';
    document.getElementById('qModalHelp').value = q.help_text || '';
    if (document.getElementById('qModalFieldName')) document.getElementById('qModalFieldName').value = q.field_name || '';

    // Set options
    var opts = q.options;
    if (Array.isArray(opts)) {
        document.getElementById('qModalOptions').value = opts.join('\n');
    } else if (typeof opts === 'string' && opts) {
        try {
            var parsed = JSON.parse(opts);
            document.getElementById('qModalOptions').value = Array.isArray(parsed) ? parsed.join('\n') : opts;
        } catch(e) {
            document.getElementById('qModalOptions').value = opts;
        }
    } else {
        document.getElementById('qModalOptions').value = '';
    }

    // Set conditional logic (one value or a JSON list meaning "any of")
    document.getElementById('qModalDependsOn').value = q.depends_on_question_id || '';
    loadDependsOnValues(parseValueList(q.depends_on_value));
    setGapRule(q);

    setRoleCheckboxes('.q-visible-role', q.visible_roles);
    setRoleCheckboxes('.q-editable-role', q.editable_roles);
    setRoleControlsVisible('qModalRoleControls', isCustomQuestionId(questionId));

    document.getElementById('questionModalTitle').textContent = 'Edit Question';
    toggleOptionsEditor();
    document.getElementById('questionModal').style.display = 'block';
}

function toggleOptionsEditor() {
    var type = document.getElementById('qModalType').value;
    var show = ['select', 'radio', 'checkbox', 'button_group', 'button_group_multi'].indexOf(type) !== -1;
    document.getElementById('optionsEditorGroup').style.display = show ? 'block' : 'none';

    // Convenience mapping defaults: when the admin picks the VAT type, default the
    // field name to the dedicated vat_number column so the answer maps to the
    // vendor record automatically (only if a field name isn't already chosen).
    var fieldSel = document.getElementById('qModalFieldName');
    if (fieldSel && type === 'vat' && !fieldSel.value) {
        var hasVat = Array.prototype.some.call(fieldSel.options, function (o) { return o.value === 'vat_number'; });
        if (hasVat) fieldSel.value = 'vat_number';
    }
}

// A stored condition / compliant-answer list: '' , one value, or a JSON array.
function parseValueList(raw) {
    if (raw === null || raw === undefined) return [];
    if (Array.isArray(raw)) return raw.map(String);
    raw = String(raw).trim();
    if (raw === '') return [];
    if (raw.charAt(0) === '[') {
        try { var l = JSON.parse(raw); if (Array.isArray(l)) return l.map(String); } catch (e) {}
    }
    return [raw];
}

// Build a list of checkboxes (textContent only) into a container.
function renderChoiceList(container, values, selected, cls) {
    container.innerHTML = '';
    values.forEach(function(v) {
        var label = document.createElement('label');
        label.style.cssText = 'display:flex; align-items:center; gap:6px; font-weight:normal; font-size:13px; cursor:pointer;';
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.className = cls;
        cb.value = v;
        cb.checked = selected.indexOf(v) !== -1;
        label.appendChild(cb);
        label.appendChild(document.createTextNode(v));
        container.appendChild(label);
    });
}

function checkedValues(cls) {
    return Array.prototype.slice.call(document.querySelectorAll('.' + cls + ':checked')).map(function(cb) { return cb.value; });
}

function loadDependsOnValues(selected) {
    if (!Array.isArray(selected)) selected = checkedValues('qb-depends-value');
    var sel = document.getElementById('qModalDependsOn');
    var box = document.getElementById('qModalDependsValues');
    var text = document.getElementById('qModalDependsText');
    box.innerHTML = '';
    text.style.display = 'none';
    text.value = '';
    if (!sel.value) return;

    var opt = sel.options[sel.selectedIndex];
    var options = [];
    try { options = JSON.parse(opt.dataset.options || '[]'); } catch (e) {}

    if (Array.isArray(options) && options.length > 0) {
        // Any of the checked answers shows this question.
        renderChoiceList(box, options.map(String), selected, 'qb-depends-value');
    } else {
        // Free-text parent: one exact value (or leave empty for "any answer").
        text.style.display = '';
        text.value = selected.length ? selected[0] : '';
    }
}

function currentOptionLines() {
    return document.getElementById('qModalOptions').value.split('\n')
        .map(function(l) { return l.trim(); }).filter(function(l) { return l; });
}

// Compliant answers are picked from this question's own options.
function renderCompliantChoices(selected) {
    if (!Array.isArray(selected)) selected = checkedValues('qb-compliant-value');
    var type = document.getElementById('qModalType').value;
    var hasOptions = ['select', 'radio', 'checkbox', 'button_group', 'button_group_multi'].indexOf(type) !== -1;
    var lines = hasOptions ? currentOptionLines() : [];
    renderChoiceList(document.getElementById('qModalCompliantValues'), lines, selected, 'qb-compliant-value');
    document.getElementById('qModalCompliantEmpty').style.display = lines.length ? 'none' : '';
}

function setGapRule(q) {
    renderCompliantChoices(parseValueList(q.compliant_values));
    document.getElementById('qModalGapUnanswered').checked = String(q.gap_if_unanswered || '0') === '1';
    document.getElementById('qModalGapSeverity').value = q.gap_severity || '';
    document.getElementById('qModalGapGuidance').value = q.gap_guidance || '';
}

document.addEventListener('DOMContentLoaded', function() {
    var opts = document.getElementById('qModalOptions');
    if (opts) opts.addEventListener('input', function() { renderCompliantChoices(); });
    var type = document.getElementById('qModalType');
    if (type) type.addEventListener('change', function() { renderCompliantChoices(); });
});

function saveQuestion() {
    var questionId = document.getElementById('qModalId').value;
    var sectionId = document.getElementById('qModalSectionId').value;
    var text = document.getElementById('qModalText').value.trim();
    var type = document.getElementById('qModalType').value;
    var required = document.getElementById('qModalRequired').value;
    var helpText = document.getElementById('qModalHelp').value.trim();
    var optionsRaw = document.getElementById('qModalOptions').value.trim();
    var dependsOn = document.getElementById('qModalDependsOn').value;

    // Condition: checked answers ("any of"), or one free-text value.
    var dependsList = checkedValues('qb-depends-value');
    var dependsTextEl = document.getElementById('qModalDependsText');
    if (!dependsList.length && dependsTextEl && dependsTextEl.style.display !== 'none' && dependsTextEl.value.trim() !== '') {
        dependsList = [dependsTextEl.value.trim()];
    }
    var dependsValue = dependsList.length === 0 ? '' : (dependsList.length === 1 ? dependsList[0] : JSON.stringify(dependsList));

    if (!text) { alert('Question text is required.'); return; }
    if (dependsOn && !dependsValue) { alert(document.getElementById('qModalDependsOn').dataset.needAnswer || 'Pick the answer that shows this question.'); return; }

    // Parse options
    var options = '';
    if (['select', 'radio', 'checkbox', 'button_group', 'button_group_multi'].indexOf(type) !== -1 && optionsRaw) {
        var lines = optionsRaw.split('\n').map(function(l) { return l.trim(); }).filter(function(l) { return l; });
        if (lines.length === 0) {
            alert('Please add at least one option for this question type.');
            return;
        }
        options = JSON.stringify(lines);
    }

    var fieldNameEl = document.getElementById('qModalFieldName');
    var fieldName = fieldNameEl ? fieldNameEl.value.trim() : '';

    var data = {
        section_id: sectionId,
        question_text: text,
        question_type: type,
        is_required: required,
        help_text: helpText,
        options: options,
        field_name: fieldName,
        depends_on_question_id: dependsOn || '',
        depends_on_value: dependsValue || '',
        compliant_values: JSON.stringify(checkedValues('qb-compliant-value')),
        gap_if_unanswered: document.getElementById('qModalGapUnanswered').checked ? '1' : '0',
        gap_severity: document.getElementById('qModalGapSeverity').value,
        gap_guidance: document.getElementById('qModalGapGuidance').value.trim(),
        visible_roles: JSON.stringify(getRoleCheckboxes('.q-visible-role')),
        editable_roles: JSON.stringify(getRoleCheckboxes('.q-editable-role'))
    };
    if (questionId) data.question_id = questionId;

    builderFetch('api/template-question-save.php', data).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to save question.');
        }
    }).catch(function() {
        alert('Failed to save question.');
    });
}

function deleteQuestion(questionId, sectionId) {
    if (!confirm('Delete this field?\n\nWARNING: any data already stored for this field (across all vendors) will be permanently removed along with it. This cannot be undone.')) return;

    builderFetch('api/template-question-delete.php', {
        question_id: questionId,
        section_id: sectionId
    }).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to delete question.');
        }
    }).catch(function() {
        alert('Failed to delete question.');
    });
}

function reorderQuestion(questionId, sectionId, direction) {
    var container = document.querySelector('.questions-list[data-section-id="' + sectionId + '"]');
    if (!container) return;

    var rows = container.querySelectorAll('.question-row');
    var ids = Array.from(rows).map(function(el) { return parseInt(el.dataset.questionId); });
    var idx = ids.indexOf(questionId);

    if (direction === 'up' && idx > 0) {
        ids.splice(idx, 1);
        ids.splice(idx - 1, 0, questionId);
    } else if (direction === 'down' && idx < ids.length - 1) {
        ids.splice(idx, 1);
        ids.splice(idx + 1, 0, questionId);
    } else {
        return;
    }

    builderFetch('api/template-question-reorder.php', {
        section_id: sectionId,
        question_ids: JSON.stringify(ids)
    }).then(function(result) {
        if (result.success) {
            reloadPage();
        } else {
            alert(result.message || 'Failed to reorder questions.');
        }
    });
}

