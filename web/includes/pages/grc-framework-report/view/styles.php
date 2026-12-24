<?php /*
   grc-framework-report.php: Page and print styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --nav-fill-color: <?php echo e($navFill); ?>;
            --nav-font-color: <?php echo e($navFont); ?>;
            --theme-button-color: <?php echo e($btnColor); ?>;
            --theme-header-color: <?php echo e($headerColor); ?>;
            --theme-footer-color: <?php echo e($footerColor); ?>;
            --sidebar-width: <?php echo e($sidebarWidth); ?>;
        }
        * { box-sizing: border-box; }
        a { text-decoration: none; }
        body { margin: 0; font-family: 'Roboto', sans-serif; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .page-header { display: none !important; }
        .top-bar { background: #fff; border-bottom: 1px solid #e5e7eb; padding: 10px 20px; display: flex; justify-content: flex-end; align-items: center; flex-shrink: 0; }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a { color: #333; text-decoration: none; padding: 8px 15px; border-radius: 4px; background: rgba(255,101,67,0.1); transition: background 0.2s; font-size: 14px; }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .sidebar { width: var(--sidebar-width) !important; min-width: var(--sidebar-width) !important; max-width: var(--sidebar-width) !important; background: var(--nav-fill-color) !important; padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title { color: var(--nav-font-color); font-size: 13px; font-weight: 500; margin-top: 8px; opacity: 0.9; }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--nav-font-color); opacity: 0.5; padding: 0 20px; margin-bottom: 10px; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; }
        .sidebar-section-title::-webkit-details-marker { display: none; }
        .sidebar-section-title::after { content: '\25BC'; font-size: 8px; opacity: 0.5; transition: transform 0.2s ease; margin-right: 2px; }
        .sidebar-section:not([open]) .sidebar-section-title::after { transform: rotate(-90deg); }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: var(--nav-font-color); opacity: 0.85; text-decoration: none; font-size: 13px; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); opacity: 1; border-left-color: var(--nav-font-color); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); opacity: 1; border-left-color: var(--nav-font-color); font-weight: 500; }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge { margin-left: auto; background: rgba(255,255,255,0.2); color: var(--nav-font-color); font-size: 10px; padding: 2px 7px; border-radius: 10px; }
        .sidebar .icon svg { color: var(--nav-font-color, #ffffff); }

        /* Module wrappers (TPRM / GRC collapsible sections) */
        .sidebar-module { border-top: 1px solid rgba(255,255,255,0.08); margin-top: 4px; }
        .sidebar-module:first-of-type { margin-top: 0; border-top: none; }
        .sidebar-module > summary.sidebar-module-header { display: flex; align-items: center; padding: 12px 20px 8px; cursor: pointer; list-style: none; user-select: none; }
        .sidebar-module > summary.sidebar-module-header::-webkit-details-marker { display: none; }
        .sidebar-module > summary.sidebar-module-header::marker { display: none; content: none; font-size: 0; }
        .sidebar-module > summary.sidebar-module-header::before,
        .sidebar-module > summary.sidebar-module-header::after { content: none; display: none; }
        .sidebar-module-header .module-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--theme-button-color, #ff6543); opacity: 1; transition: opacity 0.2s; }
        .sidebar-module-header:hover .module-label { opacity: 0.8; }
        .sidebar-module-body { padding-top: 0; padding-bottom: 4px; position: relative; }
        .sidebar-module-body::before { content: ''; display: block; height: 2px; background: var(--theme-button-color, #ff6543); margin: 0 20px 8px; opacity: 0.5; border-radius: 1px; }
        .sidebar-module .sidebar-nav li a { font-size: 12px; padding-top: 9px; padding-bottom: 9px; }
        .sidebar-module .sidebar-section { margin-bottom: 16px; }
        .sidebar-module .sidebar-section:first-child { margin-top: 4px; }
        .sidebar-module .sidebar-section-title { font-size: 9px; }
        .sidebar-nav li a .badge-danger { background: #dc3545; color: #fff; }

        .main-content { flex: 1; padding: 35px 40px; background: #f9fafb; min-width: 0; overflow-y: auto; }

        .back-link { display: inline-block; margin-bottom: 16px; color: #6b7280; text-decoration: none; font-size: 13px; }
        .back-link:hover { color: #333; }

        /* Assessment Header */
        .report-header { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px; margin-bottom: 28px; }
        .report-title { font-size: 22px; font-weight: 700; color: #111; margin: 0 0 4px; }
        .report-subtitle { font-size: 14px; color: #6b7280; margin: 0 0 20px; }
        .header-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
        .coverage-base { font-size: 11px; line-height: 1.45; color: #6b7280; margin: 4px 0 0; }
        .header-field { }
        .header-field .label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; color: #9ca3af; margin-bottom: 3px; }
        .header-field .value { font-size: 14px; color: #333; font-weight: 500; }
        .status-badge { display: inline-block; padding: 3px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .scope-notes { margin-top: 16px; padding-top: 16px; border-top: 1px solid #f3f4f6; }
        .scope-notes .label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.8px; color: #9ca3af; margin-bottom: 6px; }
        .scope-notes .value { font-size: 13px; color: #444; line-height: 1.6; white-space: pre-wrap; }

        /* Summary Stats */
        .stats-bar { display: flex; gap: 14px; margin-bottom: 28px; flex-wrap: wrap; }
        .stat-card { background: #fff; border: 2px solid #e5e7eb; border-radius: 10px; padding: 16px 20px; flex: 1; min-width: 120px; text-align: center; cursor: pointer; transition: border-color 0.2s, box-shadow 0.2s; user-select: none; }
        .stat-card:hover { border-color: #9ca3af; }
        .stat-card.active-filter { border-color: var(--theme-button-color, #ff6543); box-shadow: 0 0 0 3px rgba(255,101,67,0.15); }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; line-height: 1; }
        .stat-card .stat-label { font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 5px; font-weight: 500; }
        .req-card.filter-hidden { display: none; }

        /* Risk Heatmap */
        .heatmap-wrapper { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 28px; max-width: 500px; }
        .heatmap-wrapper h3 { margin: 0 0 16px; font-size: 15px; color: #333; }
        .heatmap { display: grid; grid-template-columns: 30px repeat(5, 1fr); grid-template-rows: repeat(5, 1fr) 30px; gap: 2px; max-width: 350px; }
        .heatmap-cell { display: flex; align-items: center; justify-content: center; min-height: 50px; border-radius: 4px; font-size: 14px; font-weight: 600; color: #fff; }
        .heatmap-label { display: flex; align-items: center; justify-content: center; font-size: 10px; color: #6b7280; font-weight: 600; }
        .hc-critical { background: <?php echo e($rc['colors']['critical']); ?>; }
        .hc-high { background: <?php echo e($rc['colors']['high']); ?>; }
        .hc-medium { background: <?php echo e($rc['colors']['medium']); ?>; }
        .hc-low { background: <?php echo e($rc['colors']['low']); ?>; }

        /* Requirement Cards */
        .req-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 16px; overflow: hidden; }
        .req-header { padding: 16px 20px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: flex-start; gap: 12px; }
        .req-ref { font-size: 14px; font-weight: 700; color: var(--theme-button-color); white-space: nowrap; min-width: 70px; }
        .req-title { font-size: 14px; font-weight: 600; color: #333; flex: 1; }
        .req-status { flex-shrink: 0; }
        .req-desc { padding: 0 20px; font-size: 12px; color: #6b7280; margin: 0; line-height: 1.5; }
        .req-desc:not(:empty) { padding-top: 10px; padding-bottom: 10px; border-bottom: 1px solid #f3f4f6; }

        .question-block { padding: 16px 20px; border-bottom: 1px solid #f3f4f6; }
        .question-block:last-child { border-bottom: none; }
        .q-header { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
        .q-ref { font-size: 12px; font-weight: 700; color: #6d28d9; background: #f5f3ff; padding: 2px 8px; border-radius: 4px; white-space: nowrap; }
        .q-text { font-size: 13px; color: #333; flex: 1; line-height: 1.5; }
        .q-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 10px; }
        .q-detail { }
        .q-detail .label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; }
        .q-detail .value { font-size: 13px; color: #333; margin-top: 2px; }
        .q-notes { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 14px; font-size: 12px; color: #444; line-height: 1.6; white-space: pre-wrap; margin-bottom: 10px; }
        .q-notes-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 4px; }
        .evidence-list { list-style: none; padding: 0; margin: 0; }
        .evidence-list li { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 4px; font-size: 11px; color: #1e40af; margin-right: 6px; margin-bottom: 4px; }
        .evidence-list li a { color: #1e40af; text-decoration: none; }
        .evidence-list li a:hover { text-decoration: underline; }
        .maturity-bar { display: flex; gap: 3px; margin-top: 2px; }
        .maturity-bar span { width: 22px; height: 8px; border-radius: 2px; background: #e5e7eb; }
        .maturity-bar span.filled { background: #059669; }
        .maturity-bar span.filled.low { background: #dc2626; }
        .maturity-bar span.filled.mid { background: #d97706; }

        .no-questions { padding: 16px 20px; font-size: 12px; color: #9ca3af; font-style: italic; }

        /* Print Button */
        .print-bar { display: flex; gap: 10px; margin-bottom: 20px; align-items: center; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; transition: background 0.2s; }
        .btn-primary { background: var(--theme-button-color, #ff6543); color: #fff; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f3f4f6; }

        /* Validation label */
        .validation-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 500; }

        /* Print Styles */
        @media print {
            .top-bar, .sidebar, .print-bar, .back-link, .footer-modern { display: none !important; }
            .main-layout { display: block !important; }
            .main-content { padding: 0 !important; background: #fff !important; }
            .page { min-height: auto; }
            .report-header { border: 2px solid #333; break-inside: avoid; }
            .req-card { break-inside: avoid; border: 1px solid #ccc; }
            .req-card.filter-hidden { display: block !important; }
            .stat-card.active-filter { border-color: #ccc !important; box-shadow: none !important; }
            .question-block { break-inside: avoid; }
            .stats-bar { break-inside: avoid; }
            .stat-card { border: 1px solid #ccc; }
            .heatmap-wrapper { break-before: page; break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .heatmap-cell { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .hc-critical { background: <?php echo e($rc['colors']['critical']); ?> !important; }
            .hc-high { background: <?php echo e($rc['colors']['high']); ?> !important; }
            .hc-medium { background: <?php echo e($rc['colors']['medium']); ?> !important; }
            .hc-low { background: <?php echo e($rc['colors']['low']); ?> !important; }
            body { font-size: 11px; }
            .report-title { font-size: 18px; }
            .req-ref { font-size: 12px; }
            .req-title { font-size: 12px; }
            .q-text { font-size: 11px; }
            a { color: #333 !important; }
            @page { margin: 1cm; }
        }
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }
    </style>
