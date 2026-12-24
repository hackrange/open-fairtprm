<?php /*
   profile.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color']); ?>;
            --theme-button-color: <?php echo e($theme['button_color']); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color']); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color']); ?>;
        }

        /* Remove yellow background from navbar pseudo-element */
        nav.rd-navbar.rd-navbar-modern.rd-navbar-modern-1::before,
        nav.rd-navbar.rd-navbar-modern.rd-navbar-static::before {
            display: none !important;
        }

        /* Use nav fill color for the entire navbar area */
        .rd-navbar-main-outer {
            background: var(--nav-fill-color) !important;
        }
        .profile-container {
            padding: 40px 0;
        }
        .card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 25px;
        }
        .card h3 {
            color: var(--theme-header-color);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        .page-title { font-size: 18px; font-weight: 600; color: #333; }
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .info-label {
            font-weight: 500;
            color: #666;
            width: 150px;
        }
        .info-value {
            color: #333;
        }
        .qr-code {
            text-align: center;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            margin: 20px 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        .btn-primary {
            background: var(--theme-button-color);
            color: white;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .password-wrapper {
            position: relative;
        }
        .password-wrapper .form-control {
            padding-right: 44px;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #888;
            padding: 0;
            line-height: 1;
            font-size: 16px;
        }
        .password-toggle:hover {
            color: #333;
        }
        .password-hints {
            margin-top: 10px;
            font-size: 13px;
            line-height: 1.8;
            padding: 10px 14px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }
        .password-hints .hint::before {
            content: '\25CB  ';
            font-size: 11px;
        }
        .password-hints .hint {
            color: #666;
        }
        .password-hints .hint.pass {
            color: #28a745;
        }
        .password-hints .hint.pass::before {
            content: '\2713  ';
        }
        .password-hints .hint.fail {
            color: #dc3545;
        }
        .password-hints .hint.fail::before {
            content: '\2717  ';
        }
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-secondary {
            background: #e2e3e5;
            color: #383d41;
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
        }
        .user-menu a {
            color: var(--nav-font-color);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            background: rgba(0,0,0,0.05);
            transition: background 0.2s;
        }
        .user-menu a:hover {
            background: rgba(0,0,0,0.1);
        }
        .rd-navbar-brand {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding: 15px 20px;
        }
        .rd-navbar-brand a,
        .rd-navbar-brand div {
            color: var(--nav-font-color) !important;
        }
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
            overflow: visible;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .footer-modern-body .rights, .footer-modern .rights span { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; white-space: nowrap; }
        .footer-modern .brand img { max-height: 45px; }
        .appearance-intro { color: #666; margin-bottom: 16px; }
        .appearance-options { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
        .appearance-option { display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer; padding: 10px; border: 2px solid #dee2e6; border-radius: 10px; min-width: 120px; background: #fff; }
        .appearance-option:hover { border-color: #adb5bd; }
        .appearance-option.selected, .appearance-option:has(input:checked) { border-color: var(--theme-button-color, #35a0a3); }
        .appearance-option input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .appearance-option:focus-within { outline: 2px solid var(--theme-button-color, #35a0a3); outline-offset: 2px; }
        .appearance-swatch { display: block; width: 96px; height: 60px; border-radius: 6px; border: 1px solid #ced4da; overflow: hidden; position: relative; }
        .appearance-swatch span { position: absolute; left: 10px; right: 10px; top: 12px; height: 8px; border-radius: 4px; box-shadow: 0 16px 0 0 currentColor; }
        .appearance-swatch-light { background: #ffffff; color: #d0d5db; }
        .appearance-swatch-light span { background: #d0d5db; }
        .appearance-swatch-dark { background: #1b1e24; color: #3f4652; }
        .appearance-swatch-dark span { background: #3f4652; }
        .appearance-swatch-system { background: linear-gradient(135deg, #ffffff 50%, #1b1e24 50%); color: #8a919e; }
        .appearance-swatch-system span { background: #8a919e; }
        .appearance-label { font-weight: 500; }
    </style>
