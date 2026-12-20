<?php /*
   fourth-party-risk.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo $searchMode === 'cve' ? e(t('fourth-party-risk.cve_search')) : e(t('fourth-party-risk.page_title')); ?> - TPRM</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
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
            background: #fff; border-bottom: 1px solid #e5e7eb;
            padding: 10px 20px; display: flex; justify-content: flex-end;
            align-items: center; flex-shrink: 0;
        }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a {
            color: #333; text-decoration: none; padding: 8px 15px;
            border-radius: 4px; background: rgba(255,101,67,0.1);
            transition: background 0.2s; font-size: 14px;
        }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .user-menu .btn-configure { background: var(--theme-button-color); color: white !important; }
        .user-menu .btn-configure:hover { filter: brightness(1.1); }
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
        .sidebar-section-title {
            color: var(--nav-font-color); font-size: 11px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 1.5px; padding: 0 20px;
            margin-bottom: 10px; opacity: 0.6;
            cursor: pointer; list-style: none;
            display: flex; align-items: center; justify-content: space-between;
        }
        .sidebar-section-title::-webkit-details-marker { display: none; }
        .sidebar-section-title::after {
            content: '\25BC'; font-size: 8px; opacity: 0.5;
            transition: transform 0.2s ease; margin-right: 2px;
        }
        .sidebar-section:not([open]) .sidebar-section-title::after {
            transform: rotate(-90deg);
        }
        .sidebar-nav { list-style: none; margin: 0; padding: 0; }
        .sidebar-nav li a {
            display: flex; align-items: center; gap: 10px; padding: 10px 20px;
            color: var(--nav-font-color); text-decoration: none; font-size: 14px;
            transition: all 0.2s; opacity: 0.85;
        }
        .sidebar-nav li a:hover { opacity: 1; background: rgba(255,255,255,0.1); }
        .sidebar-nav li a.active { opacity: 1; background: rgba(255,255,255,0.15); border-right: 3px solid var(--nav-font-color); }
        .sidebar-nav li a .icon { font-size: 16px; }
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .page-title { font-size: 24px; font-weight: 600; color: #1f2937; }

        .stat-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; border: 1px solid #e5e7eb; }
        .stat-card .stat-label { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; color: #1f2937; }

        .search-section { background: white; border-radius: 10px; border: 1px solid #e5e7eb; padding: 20px; margin-bottom: 25px; }
        .search-row { display: flex; gap: 15px; flex-wrap: wrap; }
        .search-box { flex: 1; min-width: 300px; }
        .search-box label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .search-box .search-input-row { display: flex; gap: 8px; }
        .search-box input[type="text"] {
            flex: 1; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px;
            font-size: 14px; outline: none;
        }
        .search-box input[type="text"]:focus { border-color: var(--theme-button-color); box-shadow: 0 0 0 3px rgba(255,101,67,0.1); }
        .btn-search {
            padding: 10px 20px; background: var(--theme-button-color); color: white;
            border: none; border-radius: 8px; font-size: 14px; cursor: pointer;
        }
        .btn-search:hover { filter: brightness(1.1); }

        .card { background: white; border-radius: 10px; border: 1px solid #e5e7eb; padding: 20px; margin-bottom: 20px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 10px 12px; font-size: 12px; font-weight: 600; color: #6b7280; border-bottom: 2px solid #e5e7eb; }
        th.sortable { cursor: pointer; user-select: none; position: relative; padding-right: 22px; }
        th.sortable:hover { color: #374151; }
        th.sortable::after { content: '\2195'; position: absolute; right: 6px; top: 50%; transform: translateY(-50%); font-size: 10px; opacity: 0.4; }
        th.sortable.sort-asc::after { content: '\25B2'; opacity: 0.8; }
        th.sortable.sort-desc::after { content: '\25BC'; opacity: 0.8; }
        td { padding: 10px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #374151; }
        tr:hover { background: #f9fafb; }

        .badge { padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; display: inline-block; }

        .conc-row { cursor: pointer; }
        .conc-row:hover { background: #f0f4ff !important; }

        .pagination-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 20px; flex-wrap: wrap; gap: 12px;
        }
        .pagination-info { font-size: 13px; color: #6b7280; }
        .pagination {
            display: flex; list-style: none; gap: 4px; padding: 0; margin: 0;
        }
        .pagination li a, .pagination li span {
            display: inline-block; padding: 6px 12px; border: 1px solid #d1d5db;
            border-radius: 6px; font-size: 13px; text-decoration: none; color: #374151;
        }
        .pagination li a:hover { background: #f3f4f6; }
        .pagination li.active span {
            background: var(--theme-button-color); color: white; border-color: var(--theme-button-color);
        }
        .pagination li.disabled span { color: #d1d5db; cursor: not-allowed; }
        .per-page-group { display: flex; align-items: center; gap: 8px; margin-left: auto; }
        .per-page-group label { font-size: 12px; color: #666; }
        .per-page-group select { padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px; }

        .footer { background: var(--theme-footer-color); padding: 20px 30px; flex-shrink: 0; }
        .footer-content { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 15px; }
        .footer p { margin: 0; color: rgba(255,255,255,0.7); font-size: 13px; }
    </style>
</head>
