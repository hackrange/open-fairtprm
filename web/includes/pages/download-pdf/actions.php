<?php
// download-pdf.php: POST: generate the executive summary (CSRF), then store it. Included in place; runs in the page's
// scope.
// Handle Generate Summary button click
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_summary'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('download-pdf.invalid_request');
    } else {
        // Generate executive summary and sanitize HTML before storing
        $executiveSummary = sanitizeExecutiveSummaryHtml(generateExecutiveSummary($decryptedResult));

        // Store it in the database
        try {
            $db->update('tprm_results',
                ['executive_summary' => $executiveSummary],
                'id = :id',
                [':id' => $id]
            );
            $result['executive_summary'] = $executiveSummary;
            $success = t('download-pdf.summary_generated');
        } catch (Exception $e) {
            error_log('Failed to save executive summary: ' . $e->getMessage());
            $error = t('download-pdf.summary_save_failed');
        }
    }
}
