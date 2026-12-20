<?php /*
   breach-alerts.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color'] ?? '#1e3a5f'); ?>;
            --theme-header-font-color: <?php echo e($theme['header_font_color'] ?? '#ffffff'); ?>;
            --theme-button-color: <?php echo e($theme['button_color'] ?? '#2563eb'); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color'] ?? '#1e293b'); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color'] ?? '#1e293b'); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color'] ?? '#ffffff'); ?>;
            --sidebar-width: <?php echo e($theme['nav_width'] ?? '260'); ?>px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', sans-serif; background: #f9fafb; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .top-bar {
            background: #fff; border-bottom: 1px solid #e5e7eb; padding: 10px 20px;
            display: flex; justify-content: flex-end; align-items: center; flex-shrink: 0;
        }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a {
            color: #333; text-decoration: none; padding: 8px 15px; border-radius: 4px;
            background: rgba(255,101,67,0.1); transition: background 0.2s; font-size: 14px;
        }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .sidebar {
            width: var(--sidebar-width); min-width: var(--sidebar-width); max-width: var(--sidebar-width);
            background: var(--nav-fill-color); padding: 0; flex-shrink: 0; display: flex; flex-direction: column;
        }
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
        .sidebar-section summary { list-style: none; cursor: pointer; user-select: none; }
        .sidebar-section summary::-webkit-details-marker { display: none; }
        .sidebar-module { border-top: 1px solid rgba(255,255,255,0.08); margin-top: 4px; }
        .sidebar-module:first-of-type { margin-top: 0; border-top: none; }
        .sidebar-module > summary.sidebar-module-header { display: flex; align-items: center; padding: 12px 20px 8px; cursor: pointer; list-style: none; list-style-type: none; user-select: none; }
        .sidebar-module > summary.sidebar-module-header::-webkit-details-marker { display: none; }
        .sidebar-module > summary.sidebar-module-header::marker { display: none; content: none; font-size: 0; }
        .sidebar-module > summary.sidebar-module-header::before,
        .sidebar-module > summary.sidebar-module-header::after { content: none; display: none; }
        .sidebar-module-header .module-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--theme-button-color, #ff6543); opacity: 1; transition: opacity 0.2s; }
        .sidebar-module-header:hover .module-label { opacity: 0.8; }
        .sidebar-module-body { padding-top: 0; padding-bottom: 4px; position: relative; }
        .sidebar-module-body::before { content: ""; display: block; height: 2px; background: var(--theme-button-color, #ff6543); margin: 0 20px 8px; opacity: 0.5; border-radius: 1px; }
        .sidebar-module .sidebar-nav li a { font-size: 12px; padding-top: 9px; padding-bottom: 9px; }
        .sidebar-module .sidebar-section { margin-bottom: 16px; }
        .sidebar-module .sidebar-section:first-child { margin-top: 4px; }
        .sidebar-module .sidebar-section-title { font-size: 9px; }
        .sidebar-nav li a .badge-danger { background: #dc3545; color: #fff; }
        .main-content { flex: 1; padding: 25px; overflow-y: auto; }
        .btn { padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; border: none; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--theme-button-color); color: white; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-danger { background: #dc2626; color: white; }
        .btn-success { background: #059669; color: white; }
        .btn-info { background: #2563eb; color: white; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-xs { padding: 4px 10px; font-size: 12px; border-radius: 4px; border: none; cursor: pointer; }
        .alert-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 12px; overflow: hidden; }
        .alert-card-header { display: flex; align-items: center; gap: 12px; padding: 14px 20px; cursor: pointer; }
        .alert-card-header:hover { background: #f9fafb; }
        .alert-card-body { display: none; padding: 0 20px 16px; border-top: 1px solid #f3f4f6; }
        .alert-card-body.open { display: block; }
        .severity-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #fff; }
        .status-pill { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
        .entity-type-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 500; background: #e0e7ff; color: #3730a3; }
        .entity-type-badge.osint { background: #fce7f3; color: #9d174d; }
        .entity-type-badge.shadow-saas { background: #fef3c7; color: #92400e; }
        .unverified-badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; cursor: help; }
        .verify-note { margin-top: 14px; padding: 10px 12px; border-radius: 6px; background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; font-size: 12px; line-height: 1.5; }
        .verify-note strong { display: block; margin-bottom: 3px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; }
        .source-link { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 4px; font-size: 12px; color: #166534; text-decoration: none; margin: 2px; }
        .source-link:hover { background: #dcfce7; }
        .stat-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px 20px; text-align: center; }
        .stat-card .stat-number { font-size: 28px; font-weight: 700; color: #333; }
        .stat-card .stat-label { font-size: 12px; color: #6b7280; margin-top: 4px; }
        .filter-tabs { display: flex; gap: 4px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-tab { padding: 6px 14px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; color: #6b7280; text-decoration: none; background: #fff; }
        .filter-tab:hover { background: #f9fafb; color: #374151; }
        .filter-tab.active { background: var(--theme-header-color); color: #fff; border-color: var(--theme-header-color); }
        .vendor-impact { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; background: #fef3c7; border-radius: 4px; font-size: 11px; color: #92400e; font-weight: 600; }
        .users-impact { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; background: #dbeafe; border-radius: 4px; font-size: 11px; color: #1e40af; font-weight: 600; }
        @media (max-width: 768px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; }
        }

        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; white-space: nowrap; }
        .footer-modern .brand img { max-height: 45px; }
    </style>
