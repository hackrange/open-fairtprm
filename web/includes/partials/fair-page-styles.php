<?php /*
   Page frame of the FAIR results pages (list and one analysis): top bar, sidebar, footer, buttons and status badges.
   Included in the <head>; needs $theme.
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
        body { margin: 0; }

        .page { display: flex !important; flex-direction: column; min-height: 100vh; opacity: 1 !important; visibility: visible !important; }
        .page-header { display: none !important; }

        /* Top Bar */
        .top-bar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 20px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            flex-shrink: 0;
        }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a {
            color: #333; text-decoration: none; padding: 8px 15px;
            border-radius: 4px; background: rgba(255,101,67,0.1);
            transition: background 0.2s; font-size: 14px;
        }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }

        /* Main Layout */
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .main-content {
            flex: 1; padding: 35px 40px; background: #f9fafb;
            min-width: 0; overflow-y: auto;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width) !important; min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important; background: var(--nav-fill-color) !important;
            padding: 0; flex-shrink: 0; display: flex; flex-direction: column;
        }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title { color: var(--nav-font-color); font-size: 13px; font-weight: 500; margin-top: 8px; opacity: 0.9; }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.5px; color: var(--nav-font-color); opacity: 0.5;
            padding: 0 20px; margin-bottom: 10px;
        }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a {
            display: flex; align-items: center; gap: 10px; padding: 11px 20px;
            color: var(--nav-font-color); opacity: 0.85; text-decoration: none;
            font-size: 13px; transition: all 0.2s; border-left: 3px solid transparent;
        }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); opacity: 1; border-left-color: var(--nav-font-color); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); opacity: 1; border-left-color: var(--nav-font-color); font-weight: 500; }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge { margin-left: auto; background: rgba(255,255,255,0.2); color: var(--nav-font-color); font-size: 10px; padding: 2px 7px; border-radius: 10px; }

        /* Footer */
        .footer-modern, .bg-gray-13 { background-color: var(--theme-footer-color) !important; padding: 30px 0; color: #fff; width: 100%; overflow: visible; }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; white-space: nowrap; }
        .footer-modern .brand img { max-height: 45px; }

        /* Buttons and badges */
        .btn { display: inline-block; padding: 8px 16px; border-radius: 6px; border: 1px solid transparent; font-size: 13px; font-weight: 500; line-height: 1.4; text-decoration: none; cursor: pointer; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .btn-primary { background: var(--theme-button-color); color: #fff; }
        .btn-primary:hover { opacity: 0.9; color: #fff; }
        .btn-secondary { background: #fff; color: #374151; border-color: #d1d5db; }
        .btn-secondary:hover { background: #f3f4f6; color: #374151; }
        .btn-danger { background: #fff; color: #dc2626; border-color: #fecaca; }
        .btn-danger:hover { background: #fef2f2; color: #dc2626; }
        .btn-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .link-danger { background: none; border: 0; padding: 0; font: inherit; color: #b91c1c; cursor: pointer; }
        .link-danger:hover { text-decoration: underline; }
        /* Risk levels: a small colored mark beside plain text */
        .risk-mark { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
        .risk-mark::before { content: ""; width: 9px; height: 9px; border-radius: 2px; background: var(--risk); flex: none; }
        .risk-none { --risk: #9ca3af; }
        .risk-very-low { --risk: #2f855a; }
        .risk-low { --risk: #7cb342; }
        .risk-medium { --risk: #e0a100; }
        .risk-high { --risk: #e8710a; }
        .risk-very-high { --risk: #d93025; }
        .risk-critical { --risk: #8b1a1a; }
        .status-badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 500; }
        .status-draft { background: #fef3c7; color: #92400e; }
        .status-completed { background: #dcfce7; color: #166534; }
    </style>
