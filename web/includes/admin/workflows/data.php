<?php
// includes/admin/workflows.php: Rules with their triggers and actions, templates, questions and targets for the form.
// Included in place; runs in the page's scope.
// ============================================================
// LOAD DATA
// ============================================================

// Load all rules with template and question names
$rules = [];
try {
    $rules = $db->fetchAll(
        "SELECT r.*,
                st.name AS source_template_name,
                st.category AS source_template_category,
                tt.name AS target_template_name,
                tt.category AS target_template_category,
                q.question_text,
                q.question_type
         FROM assessment_workflow_rules r
         LEFT JOIN assessment_templates st ON r.source_template_id = st.id
         LEFT JOIN assessment_templates tt ON r.target_template_id = tt.id
         LEFT JOIN assessment_questions q ON r.question_id = q.id
         ORDER BY r.created_at DESC"
    );
} catch (Exception $e) {
    // Table might not exist yet
}

// Load only active templates for dropdowns
$allTemplates = $assessmentService->getTemplates(true);

// Every template's name (active or not) so a rule's targets can be listed.
$templateNames = [];
try {
    foreach ($db->fetchAll('SELECT id, name, category FROM assessment_templates') as $tplRow) {
        $templateNames[(int)$tplRow['id']] = $tplRow;
    }
} catch (Exception $e) {
    // Table might not exist yet
}

$categoryLabels = [
    'vendor_assessment' => t('admin_workflows.category_vendor_assessment'),
    'procurement' => t('admin_workflows.category_procurement'),
    'onboarding' => t('admin_workflows.category_onboarding'),
    'user_request' => t('admin_assessment-templates.cat_user_request'),
];

// Build template→questions JSON for dynamic dropdowns
$templateQuestionData = [];
foreach ($allTemplates as $tpl) {
    $questions = [];
    try {
        $sections = $assessmentService->getSections($tpl['id']);
        foreach ($sections as $sec) {
            $sectionQuestions = $assessmentService->getQuestions($sec['id']);
            foreach ($sectionQuestions as $q) {
                $options = [];
                if (!empty($q['options'])) {
                    if (is_string($q['options'])) {
                        $decoded = json_decode($q['options'], true);
                        $options = is_array($decoded) ? $decoded : [];
                    } elseif (is_array($q['options'])) {
                        $options = $q['options'];
                    }
                }
                $questions[] = [
                    'id' => (int)$q['id'],
                    'text' => $q['question_text'],
                    'type' => $q['question_type'],
                    'options' => $options,
                    'section' => $sec['name'],
                ];
            }
        }
    } catch (Exception $e) {
        // Skip templates with issues
    }
    $templateQuestionData[$tpl['id']] = $questions;
}
