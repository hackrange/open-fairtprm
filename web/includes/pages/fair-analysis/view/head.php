<?php /*
   fair-analysis.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e(t('fair-analysis.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <link rel="stylesheet" href="app/css/style.css">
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

        /* Main Layout */
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .main-content { flex: 1; padding: 35px 40px; background: #f9fafb; min-width: 0; overflow-y: auto; }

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

        /* Welcome header */
        .welcome-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 25px; flex-wrap: wrap; gap: 15px;
        }

        /* Form styles */
        .section-header {
            background: var(--theme-header-color, #35a0a3); color: white; padding: 15px 20px; border-radius: 8px 8px 0 0; margin-top: 25px;
        }
        .section-header:first-of-type { margin-top: 0; }
        .section-header h3 { margin: 0; font-size: 18px; font-weight: 500; }
        .section-content {
            background: white; border: 1px solid #ddd; border-top: none;
            border-radius: 0 0 8px 8px; padding: 25px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; color: #333; font-weight: 500; font-size: 14px; }
        .form-control {
            width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px;
            font-size: 14px; font-family: 'Roboto', sans-serif;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-control:focus { outline: none; border-color: #ff6543; box-shadow: 0 0 0 3px rgba(255,101,67,0.1); }
        textarea.form-control { min-height: 80px; resize: vertical; }
        .form-actions {
            margin-top: 25px; padding-top: 25px; border-top: 2px solid #f0f0f0; text-align: right;
        }
        .btn {
            padding: 10px 24px; border: none; border-radius: 4px; font-size: 14px;
            font-weight: 500; cursor: pointer; transition: all 0.3s; margin-left: 10px;
        }
        .btn-primary { background: var(--theme-button-color, #ffc211); color: white; }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-1px); box-shadow: 0 4px 8px rgba(0,0,0,0.15); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-outline { background: white; color: #ff6543; border: 2px solid #ff6543; }
        .btn-outline:hover { background: #ff6543; color: white; }
        .alert { padding: 15px 20px; margin-bottom: 20px; border-radius: 6px; font-size: 14px; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #e8f1fb; color: #1e3a5f; border: 1px solid #c5d9ee; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .required::after { content: " *"; color: #dc3545; }

        /* Compact form grid rows */
        .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) {
            .form-row-2, .form-row-3 { grid-template-columns: 1fr; }
            .main-content { padding: 20px 15px; }
        }

        /* Autocomplete styles */
        .autocomplete-container { position: relative; }
        .autocomplete-results {
            position: absolute; top: 100%; left: 0; right: 0; background: white;
            border: 1px solid #ddd; border-top: none; border-radius: 0 0 4px 4px;
            max-height: 250px; overflow-y: auto; z-index: 1000; display: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .autocomplete-results.active { display: block; }
        .autocomplete-item { padding: 10px 15px; cursor: pointer; border-bottom: 1px solid #eee; }
        .autocomplete-item:last-child { border-bottom: none; }
        .autocomplete-item:hover, .autocomplete-item.selected { background: #f0f7ff; }
        .autocomplete-item .vendor-domain { font-weight: 500; color: #333; }
        .autocomplete-item .vendor-name { font-size: 12px; color: #666; }
        .autocomplete-item .vendor-source { font-size: 11px; color: #999; float: right; }

        /* Enrichment indicator */
        .enrichment-badge {
            display: inline-block; background: #d4edda; color: #155724;
            font-size: 12px; padding: 4px 10px; border-radius: 12px; margin-top: 8px;
        }
        .enrichment-loading {
            display: inline-block; background: #fff3cd; color: #856404;
            font-size: 12px; padding: 4px 10px; border-radius: 12px; margin-top: 8px;
        }

        /* Footer */
        .footer-modern, .bg-gray-13 { background-color: var(--theme-footer-color) !important; padding: 30px 0; color: #fff; width: 100%; overflow: visible; }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; white-space: nowrap; }
        .footer-modern .brand img { max-height: 45px; }
        .fair-iso-note { display: block; color: #92400e; font-size: 12px; margin-top: 4px; }
        .fair-iso-note[hidden] { display: none; }
        .fair-count-note { color: #666; font-size: 12px; margin: 0 0 8px; }
        .fair-count-missing { margin: 0 0 16px; padding: 12px 14px; border: 1px solid #fde68a; border-radius: 6px; background: #fefce8; color: #92400e; font-size: 13px; }
        .fair-count-missing .btn { margin-left: 8px; }
    </style>
</head>
