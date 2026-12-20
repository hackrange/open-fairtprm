<?php /*
   vendor-assessments.php: Page styles. Included in place; runs in the page's scope.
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

        .page { display: flex; flex-direction: column; min-height: 100vh; }

        .top-bar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 20px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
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
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: var(--nav-fill-color);
            display: flex; flex-direction: column;
        }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title {
            color: var(--nav-font-color); font-size: 13px; font-weight: 500;
            margin-top: 8px; opacity: 0.9;
        }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.5px; color: var(--nav-font-color);
            opacity: 0.5; padding: 0 20px; margin-bottom: 10px;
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
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; }
        .sidebar-nav li a .badge {
            margin-left: auto; background: rgba(255,255,255,0.2);
            padding: 2px 8px; border-radius: 10px; font-size: 11px;
        }

        .main-content { flex: 1; padding: 30px 35px; background: #f9fafb; overflow-y: auto; }

        .page-header { margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .page-header h1 { font-size: 24px; margin: 0; color: #333; }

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

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; color: #333; font-weight: 500; font-size: 13px; }
        .form-group label .required { color: #ef4444; }
        .form-control, .form-select {
            width: 100%; padding: 10px 12px;
            border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        .form-control:focus, .form-select:focus { outline: none; border-color: var(--theme-header-color); }
        .form-help { color: #666; font-size: 12px; margin-top: 4px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        .btn {
            padding: 10px 20px; border: none; border-radius: 4px;
            cursor: pointer; font-size: 13px; font-weight: 500;
            transition: all 0.2s; text-decoration: none; display: inline-block;
        }
        .btn-primary { background: var(--theme-header-color); color: white; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .btn-danger { background: #ef4444; color: white; }

        .alert { padding: 12px 16px; margin-bottom: 20px; border-radius: 6px; font-size: 14px; }
        .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #f8f9fa; padding: 12px 10px; text-align: left; font-weight: 500; border-bottom: 2px solid #dee2e6; }
        td { padding: 12px 10px; border-bottom: 1px solid #dee2e6; vertical-align: middle; }
        tr:hover { background: #f9fafb; }

        .badge {
            padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 500;
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-in-progress { background: #dbeafe; color: #1e40af; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-expired { background: #fef2f2; color: #991b1b; }

        .status-filters { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
        .status-filters a {
            padding: 8px 16px; border-radius: 4px; font-size: 13px; font-weight: 500;
            text-decoration: none; color: #666; background: #f3f4f6;
            border: 1px solid #e5e7eb;
            transition: all 0.2s;
        }
        .status-filters a:hover { background: #e5e7eb; }
        .status-filters a.active { background: var(--theme-header-color); color: white; border-color: var(--theme-header-color); }

        .modal {
            display: none; position: fixed; z-index: 1000;
            left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff; margin: min(5vh, 40px) auto; padding: 25px;
            border: 1px solid #888; border-radius: 8px;
            width: 90%; max-width: 550px;
            /* Fits short windows: the form scrolls inside, the buttons stay in view. */
            max-height: calc(100vh - 2 * min(5vh, 40px)); box-sizing: border-box;
            display: flex; flex-direction: column;
        }
        .modal-content > form { flex: 1 1 auto; min-height: 0; overflow-y: auto; margin: 0 -6px; padding: 0 6px; }
        .modal-actions { position: sticky; bottom: 0; background: #fff; padding: 12px 0 2px; border-top: 1px solid #e5e7eb; z-index: 2; }
        .close { color: #aaa; float: right; font-size: 24px; cursor: pointer; }
        .close:hover { color: #000; }

        .empty-state {
            text-align: center; padding: 60px 20px; color: #666;
        }
        .empty-state .icon { font-size: 50px; margin-bottom: 15px; opacity: 0.5; }

        /* Search and filter controls */
        .controls-bar {
            display: flex; flex-wrap: wrap; gap: 15px; align-items: center;
            margin-bottom: 20px; padding: 15px; background: #f8f9fa;
            border-radius: 8px; border: 1px solid #e5e7eb;
        }
        .search-box {
            flex: 1; min-width: 200px; max-width: 350px;
            position: relative;
        }
        .search-box input {
            width: 100%; padding: 8px 12px;
            border: 1px solid #ddd; border-radius: 4px; font-size: 13px;
        }
        .search-box input:focus { outline: none; border-color: var(--theme-header-color); }
        .filter-group { display: flex; align-items: center; gap: 8px; }
        .filter-group label { font-size: 13px; color: #666; white-space: nowrap; }
        .filter-group select {
            padding: 8px 12px; border: 1px solid #ddd;
            border-radius: 4px; font-size: 13px; min-width: 150px;
        }
        .per-page-group { margin-left: auto; display: flex; align-items: center; gap: 8px; }
        .per-page-group label { font-size: 12px; color: #666; }
        .per-page-group select {
            padding: 6px 10px; border: 1px solid #ddd;
            border-radius: 4px; font-size: 12px;
        }

        /* Sortable headers */
        th.sortable {
            cursor: pointer; user-select: none;
            transition: background 0.2s;
        }
        th.sortable:hover { background: #e9ecef; }
        th.sortable .sort-icon { font-size: 10px; margin-left: 4px; opacity: 0.5; }
        th.sortable.active .sort-icon { opacity: 1; color: var(--theme-header-color); }

        /* Pagination */
        .pagination-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;
            flex-wrap: wrap; gap: 10px;
        }
        .pagination-info { font-size: 13px; color: #666; }
        .pagination {
            display: flex; gap: 4px; list-style: none; margin: 0; padding: 0;
        }
        .pagination li a, .pagination li span {
            display: inline-block; padding: 6px 12px;
            border: 1px solid #ddd; border-radius: 4px;
            text-decoration: none; color: #333; font-size: 13px;
            transition: all 0.2s;
        }
        .pagination li a:hover { background: #f3f4f6; border-color: #ccc; }
        .pagination li.active span {
            background: var(--theme-header-color); color: white;
            border-color: var(--theme-header-color);
        }
        .pagination li.disabled span { color: #ccc; cursor: not-allowed; }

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

        @media (max-width: 992px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100%; min-width: 100%; max-width: 100%; }
            .form-row { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header > div { flex-direction: column; width: 100%; }
            .vendor-search-container { min-width: 100% !important; width: 100% !important; }
        }
    </style>
