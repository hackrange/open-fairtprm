<?php // vendor-onboarding: page styles. ?>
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
        body { margin: 0; font-family: 'Roboto', sans-serif; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .page-header { display: none !important; }
        .preloader { display: none !important; }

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
        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-menu a {
            color: #333;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            background: rgba(255,101,67,0.1);
            transition: background 0.2s;
            font-size: 14px;
        }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }

        /* Main Layout */
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width) !important;
            min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important;
            background: var(--nav-fill-color) !important;
            padding: 0;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title {
            color: var(--nav-font-color);
            font-size: 13px;
            font-weight: 500;
            margin-top: 8px;
            opacity: 0.9;
        }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--nav-font-color);
            opacity: 0.5;
            padding: 0 20px;
            margin-bottom: 10px;
        }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 20px;
            color: var(--nav-font-color);
            opacity: 0.85;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .sidebar-nav li a:hover {
            background: rgba(255,255,255,0.1);
            opacity: 1;
            border-left-color: var(--nav-font-color);
        }
        .sidebar-nav li a.active {
            background: rgba(255,255,255,0.15);
            opacity: 1;
            border-left-color: var(--nav-font-color);
            font-weight: 500;
        }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            color: var(--nav-font-color);
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 35px 40px;
            background: #f9fafb;
            min-width: 0;
            overflow-y: auto;
        }
        .section-header {
            background: var(--theme-header-color);
            color: white;
            padding: 15px 20px;
            border-radius: 8px 8px 0 0;
            margin-top: 25px;
        }
        .section-header:first-of-type { margin-top: 0; }
        .section-header h3 { margin: 0; font-size: 18px; font-weight: 500; }
        .section-content {
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 25px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        .form-group .question-number {
            color: var(--theme-header-color);
            font-weight: 600;
            margin-right: 8px;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            font-family: 'Roboto', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--theme-header-color);
            box-shadow: 0 0 0 3px rgba(53,160,163,0.1);
        }
        .form-control:disabled {
            background-color: #f5f5f5;
            cursor: not-allowed;
        }
        textarea.form-control { min-height: 80px; resize: vertical; }
        .form-hint {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }
        /* Vendor Dashboard Card Layout */
        .vendor-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .vendor-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .ccpa-badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:12px; font-weight:600; margin-right:4px; }
        .ccpa-badge-in { background:#ede9fe; color:#5b21b6; }
        .ccpa-badge-out { background:#f3f4f6; color:#4b5563; }
        .ccpa-badge-high { background:#fef2f2; color:#991b1b; }
        .ccpa-badge-std { background:#fef3c7; color:#92400e; }
        .vendor-card-full {
            grid-column: 1 / -1;
        }
        .vendor-card-header {
            background: #f8f9fa;
            padding: 12px 16px;
            font-weight: 600;
            font-size: 14px;
            color: #333;
            border-bottom: 1px solid #e5e7eb;
        }
        .vendor-card-body {
            padding: 16px;
        }
        .vendor-field-row {
            display: flex;
            padding: 6px 0;
            font-size: 13px;
            border-bottom: 1px solid #f3f4f6;
        }
        .vendor-field-row:last-child { border-bottom: none; }
        .vendor-field-label {
            color: #6b7280;
            min-width: 180px;
            max-width: 60%;
            padding-right: 12px;
            flex-shrink: 0;
        }
        .vendor-field-value {
            color: #333;
            font-weight: 500;
            flex: 1;
        }
        .vendor-field-value.empty {
            color: #9ca3af;
            font-style: italic;
            font-weight: 400;
        }
        .vendor-field-justification {
            padding-left: 180px;
            font-size: 12px;
            color: #6b7280;
            font-style: italic;
            padding-bottom: 6px;
            border-bottom: 1px solid #f3f4f6;
        }
        .yes-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            background: #dcfce7;
            color: #166534;
        }
        .no-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            background: #fef2f2;
            color: #991b1b;
        }
        .unknown-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            background: #f3f4f6;
            color: #6b7280;
        }
        .severity-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
        }
        .severity-low { background: #dcfce7; color: #166534; }
        .severity-moderate { background: #fef3c7; color: #92400e; }
        .severity-high { background: #fed7aa; color: #9a3412; }
        .severity-severe { background: #fef2f2; color: #991b1b; }
        .vendor-stakeholder-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            margin-bottom: 10px;
            font-size: 14px;
        }
        @media (max-width: 576px) {
            .vendor-cards-grid { grid-template-columns: 1fr; }
            .vendor-field-row { flex-direction: column; gap: 2px; }
            .vendor-field-label { min-width: 0; }
            .vendor-field-justification { padding-left: 0; }
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: var(--theme-button-color);
            color: white;
        }
        .btn-primary:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-outline {
            background: white;
            color: var(--theme-header-color);
            border: 2px solid var(--theme-header-color);
        }
        .btn-outline:hover {
            background: var(--theme-header-color);
            color: white;
        }
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        .status-draft { background: #ffc107; color: #000; }
        .status-submitted { background: #17a2b8; color: #fff; }
        .status-in_review { background: #6f42c1; color: #fff; }
        .status-ai_review { background: #4338ca; color: #fff; }
        .status-evaluation { background: #0ea5e9; color: #fff; }
        .status-approved { background: #28a745; color: #fff; }
        .status-rejected { background: #dc3545; color: #fff; }
        .status-inactive { background: #6c757d; color: #fff; }
        .page-title-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-title { font-size: 18px; font-weight: 600; color: #333; }

        /* Footer */
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }
        .footer-modern .brand img { max-height: 45px; }

        /* Responsive - Tablet */
        @media (max-width: 992px) {
            .main-layout { flex-direction: column; }
            .sidebar {
                width: 100% !important;
                min-width: 100% !important;
                max-width: 100% !important;
            }
            .sidebar-brand {
                display: flex;
                align-items: center;
                gap: 15px;
                padding: 15px 20px;
            }
            .sidebar-brand img { max-width: 150px; }
            .sidebar-brand .brand-title { margin-top: 0; }
            .sidebar-content { padding: 10px 0; }
            .sidebar-section { margin-bottom: 10px; }
            .sidebar-section-title { padding: 0 15px; margin-bottom: 8px; }
            .sidebar-nav {
                display: flex;
                flex-wrap: wrap;
                padding: 0 10px;
            }
            .sidebar-nav li { flex: 0 0 auto; }
            .sidebar-nav li a {
                padding: 8px 14px;
                border-radius: 6px;
                margin: 3px;
                border-left: none;
            }
            .sidebar-nav li a:hover,
            .sidebar-nav li a.active {
                border-left: none;
                background: rgba(255,255,255,0.2);
            }
            .main-content { padding: 25px 20px; }
        }

        /* Responsive - Mobile */
        @media (max-width: 576px) {
            .top-bar {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .top-bar > span { margin-right: 0 !important; }
            .user-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            .sidebar-brand { flex-direction: column; text-align: center; }
            .sidebar-nav { flex-direction: column; padding: 0 10px; }
            .sidebar-nav li { width: 100%; }
            .sidebar-nav li a { margin: 2px 0; border-radius: 6px; }
            .main-content { padding: 20px 15px; }
            .form-actions { flex-direction: column; }
            .form-actions .btn { width: 100%; text-align: center; }
            .vendor-search-container {
                width: 100% !important;
                min-width: 0 !important;
            }
        }
        @media (max-width: 768px) {
            .form-actions { flex-direction: column; }
            .form-actions .btn { width: 100%; text-align: center; }
        }
        /* Autocomplete styles */
        .autocomplete-wrapper {
            position: relative;
        }
        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 250px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .autocomplete-item {
            padding: 10px 14px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.15s;
        }
        .autocomplete-item:last-child {
            border-bottom: none;
        }
        .autocomplete-item:hover,
        .autocomplete-item.highlighted {
            background: #f8f9fa;
        }
        .autocomplete-item .user-name {
            font-weight: 500;
            color: #333;
        }
        .autocomplete-item .user-email {
            font-size: 12px;
            color: #666;
            margin-top: 2px;
        }
        .autocomplete-no-results {
            padding: 12px 14px;
            color: #666;
            font-style: italic;
        }
        .autocomplete-loading {
            padding: 12px 14px;
            color: #666;
            text-align: center;
        }
        details summary::-webkit-details-marker { display: none; }
        details[open] > summary .details-arrow { transform: rotate(90deg); }
        details > summary .details-arrow { display: inline-block; transition: transform 0.2s; }

        /* Template Selection Cards */
        .template-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 16px;
        }
        .template-card {
            display: block;
            padding: 24px;
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
            text-align: left;
            font-family: inherit;
            font-size: inherit;
            width: 100%;
        }
        .template-card:hover {
            border-color: var(--theme-header-color);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transform: translateY(-2px);
        }
        .template-card-title {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 8px 0;
        }
        .template-card-desc {
            font-size: 13px;
            color: #6b7280;
            margin: 0 0 12px 0;
            line-height: 1.4;
        }
        .reg-card { margin-bottom: 20px; padding: 14px 16px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; color: #374151; }
        .reg-card h4 { margin: 0 0 4px; font-size: 14px; font-weight: 600; color: #333; }
        .reg-card p, .reg-meta { margin: 0; font-size: 12px; color: #6b7280; }
        .reg-row { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px 16px; padding: 10px 0; border-top: 1px solid #e5e7eb; margin-top: 10px; }
        .reg-name { font-weight: 600; overflow-wrap: anywhere; }
        .reg-changed { font-size: 12px; font-weight: 600; color: #92400e; }
        .reg-row form { display: flex; flex-wrap: wrap; gap: 6px; align-items: flex-start; }
        .reg-row button { padding: 5px 12px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; color: #374151; font: inherit; font-size: 12px; cursor: pointer; }
        .reg-card summary { margin-top: 10px; font-size: 12px; cursor: pointer; }
        .template-card-meta {
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
