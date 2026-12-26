<?php
/**
 * Shared Sidebar Navigation
 *
 * Renders the consistent left vertical navigation across all pages.
 * Uses <details>/<summary> elements for collapsible sections matching index.php.
 *
 * Usage: Set $currentPage before including this file, e.g.:
 *   $currentPage = 'srs';
 *   include __DIR__ . '/includes/sidebar_nav.php';
 *
 * Valid $currentPage values:
 *   dashboard, vendor_onboarding, vendor_onboarding_tasks, new_request,
 *   annual_reviews, open_cases, assigned_to_me_cases, closed_cases,
 *   expiring_contracts_cases, cyber_todo, cyber_todo_assigned, contracts,
 *   fair, srs, vendor_domains, 4th_party, cve_search, shadow_saas,
 *   assessments, assessments_pending, assessments_in_progress,
 *   assessments_completed, reports, profile, admin
 */

// Ensure we have the base variables
require __DIR__ . '/sidebar/setup.php';
?>
<style nonce="<?php echo cspNonce(); ?>">
    /* Collapsible nav groups (Shadow SaaS with Grip). Pages carry their own copy
       of the base sidebar CSS; these rules ride with the include instead. */
    .sidebar .sb-group > details > summary { list-style: none; cursor: pointer; }
    .sidebar .sb-group > details > summary::-webkit-details-marker { display: none; }
    .sidebar .sb-group-head { display: flex; align-items: center; gap: 10px; padding: 10px 20px; color: var(--nav-font-color); font-size: 14px; transition: background 0.2s; user-select: none; }
    .sidebar .sidebar-module .sb-group-head { font-size: 12px; padding-top: 9px; padding-bottom: 9px; }
    .sidebar .sb-group-head:hover { background: rgba(255,255,255,0.1); }
    .sidebar .sb-group-head .icon { width: 20px; text-align: center; }
    .sidebar .sb-group-head::after { content: '\25B8'; margin-left: auto; font-size: 10px; opacity: 0.6; transition: transform 0.2s ease; }
    .sidebar .sb-group-head .badge + * { margin-left: 0; }
    .sidebar .sb-group > details[open] > .sb-group-head::after { transform: rotate(90deg); }
    .sidebar .sb-group-active { font-weight: 500; }
    .sidebar .sb-sub { margin: 0; padding: 0; }
    .sidebar .sb-sub > li > a, .sidebar .sb-sub .sb-group-head { padding-left: 50px; }
    .sidebar .sb-sub .sb-sub > li > a { padding-left: 64px; }
    /* On a closed section: the number waiting inside it. Drawn from the attribute, so the title's text stays the title. */
    .sidebar .nav-inside { margin: 0 auto 0 8px; }
    .sidebar .nav-inside::after { content: attr(data-n); }
    .sidebar .nav-inside::after, .sidebar .sidebar-nav li a #navContractsCount { display: inline-block; padding: 1px 7px; border-radius: 10px; background: #dc2626; color: #fff; font-size: 10px; font-weight: 700; letter-spacing: 0; }
    .sidebar details[open] > summary > .nav-inside { display: none; }
</style>
<aside class="sidebar">
    <div class="sidebar-brand">
        <a href="index.php">
            <img src="<?php echo e($theme['logo_url']); ?>" alt="Logo"/>
        </a>
        <div class="brand-title"><?php echo e(t('nav.brand')); ?></div>
    </div>
    <button type="button" class="sidebar-search" data-cmdp-open aria-keyshortcuts="/ Control+K" aria-label="<?php echo e(t('nav.palette.open')); ?>">
        <span class="icon"><img src="app/icons/search-refraction.svg" alt="" width="16" height="16"></span>
        <span><?php echo e(t('nav.palette.button')); ?></span><kbd>/</kbd>
    </button>
    <div class="sidebar-content">
    <?php include __DIR__ . '/partials/pending-signatures-nav.php'; ?>
    <?php if ($isStakeholderOnly): ?>
<?php require __DIR__ . '/sidebar/stakeholder.php'; ?>
    <?php else: ?>
    <!-- Full sidebar for admins, procurement, cyber tprm, cyber grc -->
    <style>
    .sidebar-module + .sidebar-module {
        border-top: 2px solid var(--theme-button-color, #3c3c39);
    }
    .sidebar-module { border-top: 1px solid rgba(255,255,255,0.08); margin-top: 4px; }
    .sidebar-module:first-of-type { margin-top: 0; border-top: none; }
    .sidebar-module > summary.sidebar-module-header { display: flex; align-items: center; padding: 12px 20px 8px; cursor: pointer; list-style: none !important; list-style-type: none !important; user-select: none; }
    .sidebar-module > summary.sidebar-module-header::-webkit-details-marker { display: none !important; }
    .sidebar-module > summary.sidebar-module-header::marker { display: none !important; content: none !important; font-size: 0; }
    .sidebar-module > summary.sidebar-module-header::before,
    .sidebar-module > summary.sidebar-module-header::after { content: none !important; display: none !important; }
    .sidebar-module-header .module-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--theme-button-color, #ff6543); opacity: 1; transition: opacity 0.2s; }
    .sidebar-module-header .module-label::after { content: '\25B8'; display: inline-block; margin-left: 6px; transition: transform 0.2s ease; }
    .sidebar-module[open] > .sidebar-module-header .module-label::after { transform: rotate(90deg); }
    .sidebar-module-header:hover .module-label { opacity: 0.8; }
    .sidebar-module-body { padding-top: 0; padding-bottom: 4px; position: relative; }
    .sidebar-module-body::before { content: ""; display: block; height: 2px; background: var(--theme-button-color, #ff6543); margin: 0 20px 8px; opacity: 0.5; border-radius: 1px; }
    .sidebar-module .sidebar-nav li a { font-size: 12px; padding-top: 9px; padding-bottom: 9px; }
    .sidebar-module .sidebar-section { margin-bottom: 16px; }
    .sidebar-module .sidebar-section:first-child { margin-top: 4px; }
    .sidebar-module .sidebar-section-title { font-size: 9px; }
    .sidebar-nav li a .badge-danger { background: #dc3545; color: #fff; }
    </style>

<?php require __DIR__ . '/sidebar/tprm.php'; ?>

<?php require __DIR__ . '/sidebar/grc.php'; ?>

<?php require __DIR__ . '/sidebar/utility.php'; ?>
    <?php endif; ?>
    </div><!-- /.sidebar-content -->
</aside>
<?php require __DIR__ . '/sidebar/script.php'; ?>
<?php include __DIR__ . '/partials/command-palette.php'; ?>
