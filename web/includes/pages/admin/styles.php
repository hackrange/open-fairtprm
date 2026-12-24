<?php /*
   admin.php: Page styles for the Administration layout. Included in place; runs in the page's scope.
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
        body { margin: 0; font-family: 'Roboto', sans-serif; background: #f9fafb; }
        .main-content a:not(.btn) { color: #374151; }
        .main-content a:not(.btn):hover { color: var(--theme-footer-color, #374151); text-decoration: none; }

        .page { display: flex; flex-direction: column; min-height: 100vh; }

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

        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }

        .sidebar {
            width: var(--sidebar-width) !important;
            min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important;
            background: var(--nav-fill-color) !important;
            padding: 0; flex-shrink: 0;
            display: flex; flex-direction: column;
        }
        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title {
            color: var(--nav-font-color);
            font-size: 13px; font-weight: 500;
            margin-top: 8px; opacity: 0.9;
        }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title {
            font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 1.5px;
            color: var(--nav-font-color); opacity: 0.5;
            padding: 0 20px; margin-bottom: 10px;
        }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a {
            display: flex; align-items: center; gap: 10px;
            padding: 11px 20px; color: var(--nav-font-color);
            opacity: 0.85; text-decoration: none; font-size: 13px;
            transition: all 0.2s; border-left: 3px solid transparent;
        }
        .sidebar-nav li a:hover {
            background: rgba(255,255,255,0.1); opacity: 1;
            border-left-color: var(--nav-font-color);
        }
        .sidebar-nav li a.active {
            background: rgba(255,255,255,0.15); opacity: 1;
            border-left-color: var(--nav-font-color); font-weight: 500;
        }
        .sidebar-nav li a .icon {
            font-size: 16px; width: 20px; text-align: center; opacity: 0.9;
        }

        .main-content {
            flex: 1; padding: 30px 35px;
            background: #f9fafb; min-width: 0; overflow-y: auto;
        }
        .page-header-bar {
            margin-bottom: 25px;
        }
        .page-header-bar h1 {
            font-size: 24px; margin: 0 0 5px 0; color: #333; font-weight: 600;
        }
        .page-header-bar p {
            color: #666; margin: 0; font-size: 14px;
        }

        .card {
            background: white; border: 1px solid #e5e7eb;
            border-radius: 10px; padding: 25px; margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .card h3 {
            color: var(--theme-header-color); margin: 0 0 20px 0;
            font-size: 16px; font-weight: 600;
            padding-bottom: 12px; border-bottom: 2px solid #f0f0f0;
        }
        .card h4 { font-size: 14px; font-weight: 600; } /* below the card's own title */
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block; margin-bottom: 6px;
            color: #333; font-weight: 500; font-size: 13px;
        }
        .form-control, .form-select {
            width: 100%; padding: 10px 12px;
            border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        select.form-control {
            height: 42px;
            line-height: 1.5;
            padding-top: 8px;
            padding-bottom: 8px;
        }
        textarea.form-control { min-height: 80px; }
        .form-control:focus, .form-select:focus {
            outline: none; border-color: var(--theme-header-color);
        }
        .form-help { color: #666; font-size: 12px; margin-top: 4px; }

        .btn {
            padding: 10px 20px; border: none; border-radius: 4px;
            cursor: pointer; font-size: 13px; font-weight: 500;
            transition: all 0.2s;
        }
        .btn-primary { background: var(--theme-header-color); color: white; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }

        .alert {
            padding: 12px 16px; margin-bottom: 20px; border-radius: 6px; font-size: 14px;
        }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #f8f9fa; padding: 10px; text-align: left; font-weight: 500; border-bottom: 2px solid #dee2e6; }
        td { padding: 10px; border-bottom: 1px solid #dee2e6; }
        .badge {
            padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 500;
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fef2f2; color: #991b1b; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-purple { background: #f3e8ff; color: #7c3aed; }

        .modal {
            display: none; position: fixed; z-index: 1000;
            left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto; /* a long dialog scrolls, so its buttons can be reached */
        }
        .modal-content {
            display: block; background-color: #fff; margin: 5% auto; padding: 25px;
            border: 1px solid #888; border-radius: 8px;
            width: 90%; max-width: 500px;
        }
        .modal-content > h3 { font-size: 18px; font-weight: 600; }
        .close { color: #aaa; float: right; font-size: 24px; cursor: pointer; }
        .close:hover { color: #000; }

        .checkbox-label { display: flex; align-items: center; gap: 8px; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
        .form-row .form-group { margin-bottom: 15px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }

        @media (max-width: 992px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100% !important; min-width: 100% !important; max-width: 100% !important; }
            .sidebar-brand { display: flex; align-items: center; gap: 15px; padding: 15px 20px; }
            .sidebar-brand img { max-width: 150px; }
            .sidebar-brand .brand-title { margin-top: 0; }
            .sidebar-content { padding: 10px 0; }
            .sidebar-nav { display: flex; flex-wrap: wrap; padding: 0 10px; }
            .sidebar-nav li { flex: 0 0 auto; }
            .sidebar-nav li a { padding: 8px 14px; border-radius: 6px; margin: 3px; border-left: none; }
            .main-content { padding: 20px; }
        }
        .page-title { font-size: 18px; font-weight: 600; color: #333; }
        .settings-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 13px; color: #6b7280; margin: 0 0 14px; }
        .settings-crumb a { color: var(--theme-header-color, #2563eb); text-decoration: none; }
        .settings-crumb a:hover { text-decoration: underline; }
        .settings-crumb [aria-current] { color: #374151; font-weight: 500; }
        .settings-area-blurb { color: #666; margin: 0 0 14px; }
        .settings-links { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; }
        .settings-link { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 6px; color: #374151;
                         text-decoration: none; background: #fff; }
        .settings-link:hover, .settings-link:focus-visible { border-color: var(--theme-header-color, #2563eb); color: var(--theme-header-color, #2563eb); }
        .settings-home-link { margin-bottom: 6px; }

        /* Footer styling */
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
            overflow: visible;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; white-space: nowrap; }
        .footer-modern .brand img { max-height: 45px; }
    </style>
