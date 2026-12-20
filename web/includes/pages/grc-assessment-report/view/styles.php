<?php /*
   grc-assessment-report.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color']); ?>;
            --theme-button-color: <?php echo e($theme['button_color']); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color']); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color']); ?>;
            --sidebar-width: <?php echo e($theme['nav_width']); ?>px;
        }
        * { box-sizing: border-box; }
        a { text-decoration: none; }
        a:hover { text-decoration: none; }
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
        .sidebar-section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--nav-font-color); opacity: 0.5; padding: 0 20px; margin-bottom: 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: var(--nav-font-color); opacity: 0.85; text-decoration: none; font-size: 13px; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); opacity: 1; border-left-color: var(--nav-font-color); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); opacity: 1; border-left-color: var(--nav-font-color); font-weight: 500; }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge { margin-left: auto; background: rgba(255,255,255,0.2); color: var(--nav-font-color); font-size: 10px; padding: 2px 7px; border-radius: 10px; }
        .main-content { flex: 1 1 auto; overflow-y: auto; padding: 30px; background: #f9fafb; min-width: 0; }
        .btn { display: inline-block; padding: 8px 18px; font-size: 14px; font-weight: 500; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; line-height: 1.4; }
        .btn-sm { padding: 6px 14px; font-size: 13px; }
        .btn-xs { padding: 3px 10px; font-size: 11px; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .btn-success { background: #059669; color: #fff; }
        .btn-success:hover { background: #047857; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f9fafb; }
        .btn-danger { background: #dc3545; color: #fff; }

        /* Report Editor Styles */
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        .report-header h1 { font-size: 22px; font-weight: 700; color: #1e3a5f; margin: 0; }
        .report-header .report-meta { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .report-actions { display: flex; gap: 8px; align-items: center; }

        .section-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 20px; overflow: hidden; }
        .section-header { display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; background: #f8fafc; border-bottom: 1px solid #e5e7eb; cursor: pointer; }
        .section-header h3 { margin: 0; font-size: 15px; font-weight: 600; color: #1e3a5f; }
        .section-header .section-type { font-size: 11px; padding: 2px 10px; border-radius: 10px; font-weight: 500; }
        .type-editable { background: #dbeafe; color: #1e40af; }
        .type-data { background: #f3f4f6; color: #6b7280; }
        .section-body { padding: 20px; display: none; }
        .section-body.open { display: block; }
        .section-textarea { width: 100%; min-height: 140px; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; line-height: 1.6; font-family: inherit; resize: vertical; }
        .section-textarea:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
        .section-textarea:read-only { background: #f9fafb; color: #6b7280; cursor: not-allowed; }

        .section-toolbar { display: flex; gap: 6px; margin-top: 10px; align-items: center; }
        .btn-assist { padding: 4px 12px; font-size: 11px; border: 1px solid #8b5cf6; background: #f5f3ff; color: #6d28d9; border-radius: 4px; cursor: pointer; }
        .btn-assist:hover { background: #ede9fe; }
        .btn-assist:disabled { opacity: 0.5; cursor: not-allowed; }

        .assist-preview { background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 6px; padding: 12px 14px; font-size: 12px; line-height: 1.6; margin-top: 10px; }
        .assist-preview .assist-text { white-space: pre-wrap; color: #374151; margin-bottom: 10px; }
        .assist-preview .assist-actions { display: flex; gap: 6px; }

        /* Data tables */
        .data-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .data-table th { background: #1e3a5f; color: #fff; padding: 8px 10px; text-align: left; font-weight: 600; font-size: 11px; }
        .data-table td { padding: 6px 10px; border-bottom: 1px solid #e5e7eb; }
        .data-table tr:nth-child(even) td { background: #f9fafb; }
        .score-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; color: #fff; font-weight: 600; font-size: 10px; }
        .bar-outer { background: #e5e7eb; border-radius: 4px; height: 8px; width: 100%; }
        .bar-inner { border-radius: 4px; height: 8px; }

        .stat-row { display: flex; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
        .stat-card { flex: 1; min-width: 130px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; text-align: center; }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; margin: 4px 0; }
        .stat-card .stat-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; }

        .status-msg { padding: 10px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; }
        .status-msg.success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .status-msg.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }
    </style>
