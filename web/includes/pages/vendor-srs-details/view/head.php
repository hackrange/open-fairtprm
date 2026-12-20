<?php /*
   vendor-srs-details.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>SRS Details - <?php echo e($vendor['vendor_name'] ?? 'Vendor'); ?> - TPRM</title>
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
        .user-menu .btn-configure {
            background: var(--theme-button-color);
            color: white !important;
        }
        .user-menu .btn-configure:hover {
            filter: brightness(1.1);
        }

        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: var(--nav-fill-color);
            padding: 0;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }
        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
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
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sidebar-section-title::-webkit-details-marker { display: none; }
        .sidebar-section-title::after {
            content: '\25BC';
            font-size: 8px;
            opacity: 0.5;
            transition: transform 0.2s ease;
            margin-right: 2px;
        }
        .sidebar-section:not([open]) .sidebar-section-title::after {
            transform: rotate(-90deg);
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

        .main-content { flex: 1; padding: 25px; overflow-y: auto; }

        .back-link { display: inline-flex; align-items: center; gap: 5px; color: #666; text-decoration: none; margin-bottom: 20px; }
        .back-link:hover { color: var(--theme-header-color); }

        .page-header { margin-bottom: 30px; }
        .page-header h1 { margin: 0 0 10px 0; color: #333; font-size: 28px; }
        .page-header .subtitle { color: #666; font-size: 14px; }

        .alert { padding: 12px 16px; margin-bottom: 20px; border-radius: 6px; font-size: 14px; }
        .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
        .alert-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }

        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        @media (max-width: 768px) { .grid { grid-template-columns: 1fr; } }

        .card { background: white; border: 1px solid #e5e7eb; border-radius: 10px; padding: 25px; margin-bottom: 20px; }
        .card h3 { margin: 0 0 20px 0; color: var(--theme-header-color); font-size: 16px; font-weight: 600; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }

        .score-display { text-align: center; padding: 30px 20px; }
        .score-value { font-size: 72px; font-weight: 700; line-height: 1; }
        .score-grade { font-size: 48px; font-weight: 600; margin-left: 10px; }
        .score-grade.grade-a { color: #166534; }
        .score-grade.grade-b { color: #15803d; }
        .score-grade.grade-c { color: #ca8a04; }
        .score-grade.grade-d { color: #ea580c; }
        .score-grade.grade-f { color: #dc2626; }
        .score-label { color: #666; font-size: 14px; margin-top: 10px; }
        .score-date { color: #999; font-size: 12px; margin-top: 5px; }

        .risk-counts { display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-top: 20px; }
        .risk-count { text-align: center; padding: 15px; border-radius: 8px; }
        .risk-count.critical { background: #450a0a; border: 1px solid #7f1d1d; }
        .risk-count.high { background: #fef2f2; border: 1px solid #fecaca; }
        .risk-count.medium { background: #fff7ed; border: 1px solid #fed7aa; }
        .risk-count.low { background: #fefce8; border: 1px solid #fef08a; }
        .risk-count.info { background: #f0f9ff; border: 1px solid #bae6fd; }
        .risk-count .count { font-size: 28px; font-weight: 700; }
        .risk-count.critical .count { color: #fef2f2; }
        .risk-count.critical .label { color: #fef2f2; }
        .risk-count.high .count { color: #dc2626; }
        .risk-count.medium .count { color: #ea580c; }
        .risk-count.low .count { color: #ca8a04; }
        .risk-count.info .count { color: #0284c7; }
        .risk-count .label { font-size: 12px; color: #666; margin-top: 5px; }

        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .info-item label { font-size: 12px; color: #666; display: block; margin-bottom: 4px; }
        .info-item .value { font-size: 14px; color: #333; font-weight: 500; }

        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 500; transition: all 0.2s; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--theme-header-color); color: white; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #f8f9fa; padding: 10px; text-align: left; font-weight: 500; border-bottom: 2px solid #dee2e6; }
        td { padding: 10px; border-bottom: 1px solid #dee2e6; }
        tr:hover { background: #f9fafb; }

        .badge { padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 500; }
        .badge-critical { background: #450a0a; color: #fef2f2; }
        .badge-high { background: #fef2f2; color: #991b1b; }
        .badge-medium { background: #fff7ed; color: #9a3412; }
        .badge-low { background: #fefce8; color: #854d0e; }
        .badge-info { background: #f0f9ff; color: #075985; }

        .tier-badge { padding: 4px 10px; border-radius: 15px; font-size: 12px; font-weight: 500; }
        .tier-1 { background: #fef2f2; color: #991b1b; }
        .tier-2 { background: #fef3c7; color: #92400e; }
        .tier-3 { background: #f0fdf4; color: #166534; }

        .chart-container { height: 300px; }

        .no-data { text-align: center; padding: 40px 20px; color: #666; }
        .no-data .icon { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }

        .action-bar { display: flex; gap: 10px; align-items: center; margin-bottom: 20px; flex-wrap: wrap; }
        .page-title { font-size: 18px; font-weight: 600; color: #333; }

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

        @media (max-width: 768px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; }
            .grid { grid-template-columns: 1fr; }
            .vendor-search-container { width: 100% !important; min-width: 0 !important; }
        }
    </style>
</head>
