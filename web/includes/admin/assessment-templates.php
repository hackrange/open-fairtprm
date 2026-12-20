<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Assessment Template Builder
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages assessment templates: list, create, edit (builder UI), duplicate,
 * toggle active/inactive, delete. The edit view is a full form builder with
 * AJAX-based section/question management.
 */

require_once __DIR__ . '/../classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();
$assessmentService->initializeTables();

$action = $_GET['action'] ?? 'list';
$templateId = isset($_GET['template_id']) ? intval($_GET['template_id']) : 0;

// Groups a template can be restricted to ("Who can send"). Admin and
// cyber_tprm always may send any template, so they are not offered.
$sendGroupChoices = [];
try {
    $sendGroupChoices = $db->fetchAll(
        "SELECT group_name, display_name FROM acl_groups
          WHERE is_active = 1 AND group_name NOT IN ('administrator', 'cyber_tprm')
          ORDER BY display_name");
} catch (Exception $e) { $sendGroupChoices = []; }

require __DIR__ . '/assessment-templates/actions.php';
// ============================================================
// LOAD DATA
// ============================================================
$allTemplates = $assessmentService->getTemplates(false);
$editTemplate = null;
if ($action === 'edit' && $templateId) {
    $editTemplate = $assessmentService->getTemplateWithSectionsAndQuestions($templateId);
    if (!$editTemplate) {
        $error = t('admin_assessment-templates.not_found');
        $action = 'list';
    }
}

$categoryLabels = [
    'vendor_assessment' => t('admin_assessment-templates.cat_vendor_assessment'),
    'procurement' => t('admin_assessment-templates.cat_procurement'),
    'onboarding' => t('admin_assessment-templates.cat_onboarding'),
    'user_request' => t('admin_assessment-templates.cat_user_request'),
];
?>

<?php if ($action === 'list'): ?>
<?php require __DIR__ . '/assessment-templates/view/list.php'; ?>

<?php elseif ($action === 'edit' && $editTemplate): ?>
<?php require __DIR__ . '/assessment-templates/view/edit-meta.php'; ?>
<?php require __DIR__ . '/assessment-templates/view/edit-builder.php'; ?>
<?php require __DIR__ . '/assessment-templates/view/edit-assets.php'; ?>

<?php endif; ?>
