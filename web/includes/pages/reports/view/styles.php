<?php /*
   reports.php: Page styles. Included in place; runs in the page's scope.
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

        /* Full height page layout */
        .page {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Hide default navbar decorations */
        .page-header {
            display: none !important;
        }

        /* Top Bar - User Menu Only */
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
        .user-menu a:hover {
            background: rgba(255,101,67,0.2);
        }

        /* Main Layout */
        .main-layout {
            display: flex;
            flex: 1 1 auto;
            min-height: 0;
        }

        /* Sidebar - Customizable Navigation */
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

        /* Sidebar Brand/Logo */
        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand a {
            display: block;
        }
        .sidebar-brand img {
            max-width: 100%;
            height: auto;
        }
        .sidebar-brand .brand-title {
            color: var(--nav-font-color);
            font-size: 13px;
            font-weight: 500;
            margin-top: 8px;
            opacity: 0.9;
        }

        .sidebar-content {
            flex: 1;
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar-section {
            margin-bottom: 25px;
        }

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

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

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

        .sidebar-nav li a .icon {
            font-size: 16px;
            width: 20px;
            text-align: center;
            opacity: 0.9;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 35px 40px;
            background: #f9fafb;
            min-width: 0;
            overflow-y: auto;
        }
        .page-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 18px;
            text-align: center;
        }
        .stat-value {
            font-size: 28px;
            font-weight: 600;
            color: var(--theme-header-color);
            margin-bottom: 5px;
        }
        .stat-label {
            color: #666;
            font-size: 13px;
        }
        .risk-distribution {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .risk-distribution h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 0;
        }
        .risk-bar {
            margin-bottom: 10px;
        }
        .risk-bar:last-child {
            margin-bottom: 0;
        }
        .risk-bar-clickable {
            cursor: pointer;
            transition: all 0.2s;
        }
        .risk-bar-clickable:hover {
            transform: translateX(3px);
        }
        .risk-bar-clickable:hover .risk-bar-progress {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .risk-bar-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 13px;
        }
        .risk-bar-label a {
            color: inherit;
            text-decoration: none;
            display: flex;
            justify-content: space-between;
            width: 100%;
        }
        .risk-bar-label a:hover {
            color: var(--theme-header-color);
        }
        .risk-bar-progress {
            height: 20px;
            background: #f3f4f6;
            border-radius: 4px;
            overflow: hidden;
        }
        .risk-bar-fill {
            height: 100%;
            transition: width 0.3s ease;
        }
        .card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 500;
            border-bottom: 2px solid #e5e7eb;
            color: #374151;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }
        tr:hover {
            background: #f9fafb;
        }

        th.sortable {
            cursor: pointer;
            user-select: none;
            transition: background 0.2s;
        }
        th.sortable:hover {
            background: #e9ecef;
        }
        th.sortable a {
            color: #374151;
            text-decoration: none;
            display: block;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            border: none;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        .btn-primary {
            background: var(--theme-button-color);
            color: white;
        }
        .btn-primary:hover {
            filter: brightness(1.1);
        }
        .btn-secondary { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .btn-secondary:hover { background: #f3f4f6; color: #374151; }
        .no-match { text-align: center; padding: 48px 20px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; }
        .no-match h3 { font-size: 16px; font-weight: 600; color: #374151; margin: 0 0 16px; }

        .btn-delete {
            color: #dc3545;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            padding: 0;
            transition: all 0.2s;
        }
        .btn-delete:hover {
            color: #a71d2a;
            text-decoration: underline;
        }

        /* Search and filter controls */
        .controls-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .search-box {
            flex: 1;
            min-width: 200px;
            max-width: 350px;
            position: relative;
        }
        .search-box input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
        }
        .search-box input:focus {
            outline: none;
            border-color: var(--theme-header-color);
        }
        .filter-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .filter-group label {
            font-size: 13px;
            color: #666;
            white-space: nowrap;
            font-weight: 500;
        }
        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
            min-width: 120px;
        }
        .per-page-group {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .per-page-group label {
            font-size: 12px;
            color: #666;
        }
        .per-page-group select {
            padding: 6px 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 12px;
        }

        /* Pagination */
        .pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px 20px;
            border-top: 1px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 10px;
        }
        .pagination-info {
            font-size: 13px;
            color: #666;
        }
        .pagination {
            display: flex;
            gap: 4px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .pagination li a, .pagination li span {
            display: inline-block;
            padding: 6px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            font-size: 13px;
            transition: all 0.2s;
        }
        .pagination li a:hover {
            background: #f3f4f6;
            border-color: #ccc;
        }
        .pagination li.active span {
            background: var(--theme-header-color);
            color: white;
            border-color: var(--theme-header-color);
        }
        .pagination li.disabled span {
            color: #ccc;
            cursor: not-allowed;
        }
        .sortable-header {
            cursor: pointer;
            user-select: none;
        }
        .sortable-header a {
            color: white;
            text-decoration: none;
            display: block;
        }
        .sortable-header:hover {
            background: rgba(0,0,0,0.1);
        }

        /* Responsive - Tablet */
        @media (max-width: 992px) {
            .main-layout {
                flex-direction: column;
            }
            .sidebar {
                width: 100% !important;
                min-width: 100% !important;
                max-width: 100% !important;
            }
            .main-content {
                padding: 25px 20px;
            }
        }

        /* Responsive - Mobile */
        @media (max-width: 576px) {
            .top-bar {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .main-content {
                padding: 20px 15px;
            }
        }

        /* Hide preloader */
        .preloader { display: none !important; }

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
