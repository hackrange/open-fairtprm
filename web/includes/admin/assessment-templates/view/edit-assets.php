<?php /*
   includes/admin/assessment-templates.php: Edit view: builder styles and scripts. Included in place; runs in the
   page's scope.
*/ ?>
<style>
/* Keep tall modals (e.g. the Question editor with options + conditional logic +
   role controls) usable on short viewports by scrolling within the modal. */
#questionModal .modal-content,
#sectionModal .modal-content {
    max-height: 90vh;
    overflow-y: auto;
}
.builder-section {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 15px;
    background: #fafbfc;
}
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    flex-wrap: wrap;
    gap: 10px;
}
.section-header-left { display: flex; align-items: center; }
.section-header-right { display: flex; gap: 5px; flex-wrap: wrap; }
.question-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 4px;
    margin-bottom: 4px;
    font-size: 13px;
    flex-wrap: wrap;
    gap: 8px;
}
.question-row-left { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0; }
.question-row-right { display: flex; gap: 4px; flex-shrink: 0; }
.q-type-badge {
    background: #dbeafe;
    color: #1e40af;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    flex-shrink: 0;
}
.q-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>

<script src="app/js/template-builder.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
<script nonce="<?php echo cspNonce(); ?>">
// Pass data to JS
const templateId = <?php echo (int)$editTemplate['id']; ?>;
let csrfToken = <?php echo json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const allQuestions = <?php echo json_encode($allQuestionsFlat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
// Custom (added) section/question ids — only these expose the role controls in the builder.
const customSectionIds = <?php echo json_encode(array_values(array_map('intval', array_keys($builderCustomMaps['sections'])))); ?>;
const customQuestionIds = <?php echo json_encode(array_values(array_map('intval', array_keys($builderCustomMaps['questions'])))); ?>;

// Question data cache for editing
const questionDataCache = <?php echo json_encode(
    array_reduce(
        array_merge(...array_map(function($s) { return $s['questions']; }, $editTemplate['sections'])),
        function($carry, $q) {
            $carry[$q['id']] = $q;
            return $carry;
        },
        []
    ),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT
); ?>;

// Field name usage map: field_name -> question_id (for duplicate detection)
const usedFieldNames = <?php echo json_encode($usedFieldNames, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

// Warn when a field_name is already used by another question in this template
document.getElementById('qModalFieldName')?.addEventListener('change', function() {
    var warning = document.getElementById('fieldNameWarning');
    var editingId = parseInt(document.getElementById('qModalId').value) || 0;
    var val = this.value;
    if (val && usedFieldNames[val] && usedFieldNames[val] !== editingId) {
        warning.textContent = <?php echo json_encode(t('admin_assessment-templates.js_field_warning_prefix')); ?> + val + <?php echo json_encode(t('admin_assessment-templates.js_field_warning_suffix')); ?>;
        warning.style.display = 'block';
    } else {
        warning.style.display = 'none';
    }
});

(function() {
    var modeSel = document.getElementById('editCertMode');
    var promptGroup = document.getElementById('editCertPromptGroup');
    var minimalGroup = document.getElementById('editMinimalGroup');
    var countLabel = document.getElementById('minimalCountLabel');

    function updateMinimalCount() {
        if (!countLabel) return;
        var n = document.querySelectorAll('.minimal-q-checkbox:checked').length;
        if (n > 0) {
            var tpl = countLabel.getAttribute('data-count-template') || '%d';
            countLabel.textContent = tpl.replace('%d', n);
        } else {
            countLabel.textContent = countLabel.getAttribute('data-none') || '';
        }
    }

    function syncEditMode() {
        var mode = modeSel ? modeSel.value : 'none';
        if (promptGroup) promptGroup.style.display = (mode === 'skip' || mode === 'minimal') ? 'block' : 'none';
        if (minimalGroup) minimalGroup.style.display = (mode === 'minimal') ? 'block' : 'none';
    }

    modeSel?.addEventListener('change', syncEditMode);
    document.getElementById('minimalSelectAll')?.addEventListener('click', function() {
        document.querySelectorAll('.minimal-q-checkbox').forEach(function(cb) { cb.checked = true; });
        updateMinimalCount();
    });
    document.getElementById('minimalClearAll')?.addEventListener('click', function() {
        document.querySelectorAll('.minimal-q-checkbox').forEach(function(cb) { cb.checked = false; });
        updateMinimalCount();
    });
    document.querySelectorAll('.minimal-q-checkbox').forEach(function(cb) {
        cb.addEventListener('change', updateMinimalCount);
    });
    document.querySelector('form [name="category"]')?.addEventListener('change', function() {
        document.getElementById('editCertUploadGroup').style.display = this.value === 'vendor_assessment' ? '' : 'none';
    });

    syncEditMode();
    updateMinimalCount();
})();
</script>
