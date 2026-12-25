<?php
/**
 * Vendor Onboarding Form
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the big kahuna -- the vendor onboarding intake form. When a new vendor
 * wants to do business with us, they get to go through this 3-section questionnaire
 * covering everything from "what's your company name" to "are you going to touch
 * our source code" (please say no).
 *
 * The form supports draft saving, auto-save every 60 seconds (because browser crashes
 * are a thing), stakeholder assignment with type-ahead search, vendor domain auto-fill,
 * SRS security scoring integration, FAIR analysis linking, and a permission model
 * more complex than your average MMORPG skill tree.
 *
 * Statuses flow like this: draft -> submitted -> in_review -> approved (or inactive).
 * Think of it as the vendor's hero's journey, except the dragon is a CSRF token.
 */

// Initialize the app framework and make sure the user is logged in
require_once 'includes/init.php';
requireAuth();
require __DIR__ . '/includes/pages/vendor-onboarding/tier-log.php';
require __DIR__ . '/includes/pages/vendor-onboarding/setup.php';

if ($showVendorTabs) {
    require __DIR__ . '/includes/pages/vendor-onboarding/data-tabs.php';
    require __DIR__ . '/includes/pages/vendor-onboarding/data-procurement.php';
}
require __DIR__ . '/includes/pages/vendor-onboarding/tab-access.php';

require __DIR__ . '/includes/pages/vendor-onboarding/post-cases-actions.php';
require __DIR__ . '/includes/pages/vendor-onboarding/post-cases-tier.php';
require __DIR__ . '/includes/pages/vendor-onboarding/post-contract-access.php';
require __DIR__ . '/includes/pages/vendor-onboarding/post-registry-match.php';
require __DIR__ . '/includes/pages/vendor-onboarding/post-certificate-check.php';

// Administrative action handlers -- delete, deactivate, status transitions
// Each action in post-form.php checks its own right again; this only decides who gets that far.
$canProcessForm = $canEdit || $canDeactivate || $canDelete || !empty($canEditProcurementFields) || $canAssignStakeholders;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canProcessForm && !isset($_POST['update_tier']) && !isset($_POST['update_ccpa_flag']) && !isset($_POST['ask_contract_access']) && !isset($_POST['registry_entry']) && !isset($_POST['certificate_check'])) {
    // CSRF check first -- always. No token, no service.
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-onboarding.err_csrf_retry');
    } else {
        require __DIR__ . '/includes/pages/vendor-onboarding/post-form.php';
    }
}

// Generate a fresh CSRF token. On GET requests or successful POSTs, we always
// generate a new one. On failed POSTs, we reuse the existing one so the user
// can try again without the token being invalidated.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($success)) {
    $csrfToken = $security->generateCSRFToken();
} else {
    $csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
}

// The categories a vendor can fall into. If none of these fit,
// there's always "OTHER" -- the junk drawer of vendor types.
$vendorTypes = [
    'GENERAL OPERATIONS',
    'TECHNOLOGY',
    'PROFESSIONAL SERVICES',
    'FINANCIAL SERVICES',
    'MARKETING',
    'HR/BENEFITS',
    'FACILITIES',
    'LEGAL',
    'OTHER'
];

// Simple helper to safely pull a value from the request array.
// Falls back to a default if the field doesn't exist or is null.
// Used about 50 times in the form below, so yeah, it earns its keep.
function getFieldValue($request, $field, $default = '') {
    return isset($request[$field]) ? $request[$field] : $default;
}
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo $editMode ? t('vendor-onboarding.title_dashboard') : t('vendor-onboarding.title_new'); ?> - TPRM</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
    <?php require __DIR__ . '/includes/pages/vendor-onboarding/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/view-top.php'; ?>
                <?php if ($showTemplateSelection): ?>
                <?php require __DIR__ . '/includes/pages/vendor-onboarding/view-templates.php'; ?>
                <?php else: ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-vendor.php'; ?>
                    <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-vendor-saas-custom.php'; ?>
                <?php if ($showVendorTabs): ?>
                <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-cases.php'; ?>
                <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-action-plan.php'; ?>
                <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-assessments-fair.php'; ?>
                <?php if ($tabAllowed['risks']): ?>
                <!-- Tab: Risks -->
                <div id="vendorTabContent_risks" style="<?php echo $activeTab !== 'risks' ? 'display: none;' : ''; ?>">
                <?php if (!$isProcurementOnly): ?>
                    <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-risks.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-risks-findings.php'; ?>
                <?php else: ?>
                    <?php require __DIR__ . '/includes/pages/vendor-onboarding/report-1.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/report-2.php'; ?>

                        </div><!-- /.proc-container -->
                    </div><!-- /.proc-report -->
                <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($tabAllowed['documents'] && $tabAllowed['subprocessors']): ?>
                <?php require __DIR__ . '/includes/pages/vendor-onboarding/tab-documents.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/documents-modals.php'; ?>

                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" id="docCancelBtn" style="padding: 10px 20px; border: 1px solid #d1d5db; background: white; color: #666; border-radius: 6px; cursor: pointer; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                            <button type="button" id="docUploadBtn" style="padding: 10px 20px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_upload')); ?></button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/contract-modal.php'; ?>

                <?php endif; ?><!-- /showTemplateSelection else -->

            </main><!-- /.main-content -->
        </div><!-- /.main-layout -->

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('vendor-onboarding.alt_footer_logo')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-onboarding.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <?php require __DIR__ . '/includes/pages/vendor-onboarding/js-assessments.php'; ?>
        <?php if ($showVendorTabs): ?>
        <?php require __DIR__ . '/includes/pages/vendor-onboarding/js-pricing.php'; ?>

                var xhr = new XMLHttpRequest();
                xhr.addEventListener('load', function() {
                    saveBtn.disabled = false;
                    saveBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_save_changes')); ?>;
                    try {
                        var resp = JSON.parse(xhr.responseText);
                        if (resp.csrf_token) updateAllCsrfTokens(resp.csrf_token);
                        if (resp.success) {
                            window.location.href = 'vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=documents';
                        } else {
                            errEl.textContent = resp.message || <?php echo json_encode(t('vendor-onboarding.js_save_failed')); ?>;
                            errEl.style.display = '';
                        }
                    } catch (e) {
                        errEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_save_failed')); ?>;
                        errEl.style.display = '';
                    }
                });
                xhr.addEventListener('error', function() {
                    saveBtn.disabled = false;
                    saveBtn.textContent = <?php echo json_encode(t('vendor-onboarding.btn_save_changes')); ?>;
                    errEl.textContent = <?php echo json_encode(t('vendor-onboarding.js_network_error')); ?>;
                    errEl.style.display = '';
                });
                xhr.open('POST', 'api/vendor-document-edit.php');
                xhr.send(fd);
            });
        })();
        <?php endif; ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding/js-subprocessors.php'; ?>
        <?php require __DIR__ . '/includes/pages/vendor-onboarding/js-assignees.php'; ?>
    <?php require __DIR__ . '/includes/pages/vendor-onboarding/js-reassign.php'; ?>
    <?php require __DIR__ . '/includes/pages/vendor-onboarding/js-report.php'; ?>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
