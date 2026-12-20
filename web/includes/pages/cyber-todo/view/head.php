<?php /*
   cyber-todo.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e(t('cyber-todo.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
    <!-- style.css removed - causes layout conflicts with custom page styling -->
    <style>
        #completed-section summary::-webkit-details-marker { display: none; }
        #completed-section[open] .completed-arrow { transform: rotate(90deg); }
        #import-audit-section summary::-webkit-details-marker { display: none; }
        #import-audit-section[open] .import-audit-arrow { transform: rotate(90deg); }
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

        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }

        /* Sidebar - Matching index.php style */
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
        .sidebar-nav li a .badge {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            color: var(--nav-font-color);
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
        }

        .main-content { flex: 1; padding: 25px; overflow-y: auto; }

        .alert { padding: 12px 16px; margin-bottom: 20px; border-radius: 6px; font-size: 14px; }
        .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }

        .stats-row {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px; margin-bottom: 25px;
        }
        .stat-card {
            background: white; border: 1px solid #e5e7eb; border-radius: 8px;
            padding: 15px; text-align: center; cursor: pointer;
            transition: all 0.2s; text-decoration: none; display: block;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .stat-card .value { font-size: 24px; font-weight: 600; color: var(--theme-header-color); }
        .stat-card .label { font-size: 12px; color: #666; margin-top: 4px; }

        .todo-card {
            background: white; border: 1px solid #e5e7eb; border-radius: 10px;
            margin-bottom: 15px; overflow: hidden;
        }
        .todo-header {
            display: flex; align-items: center; gap: 12px; padding: 15px 20px;
            border-left: 4px solid #6b7280; cursor: pointer;
            transition: background 0.2s;
        }
        .todo-header:hover { background: #f9fafb; }
        .todo-header.expanded { background: #f9fafb; }
        .todo-header .title { font-weight: 500; color: #333; flex: 1; }
        .todo-header .badge {
            font-size: 10px; padding: 3px 10px; border-radius: 12px;
            font-weight: 500; white-space: nowrap;
        }
        .todo-header .meta { font-size: 12px; color: #666; }
        .todo-header .activity-indicator {
            font-size: 11px; color: #666; background: #f3f4f6;
            padding: 3px 8px; border-radius: 10px;
        }
        .todo-header .expand-icon { color: #999; transition: transform 0.2s; }
        .todo-header.expanded .expand-icon { transform: rotate(180deg); }

        .todo-body { display: none; padding: 0 20px 20px; border-top: 1px solid #e5e7eb; }
        .todo-body.show { display: block; }

        .todo-description {
            font-size: 13px; color: #666; padding: 15px 0;
            border-bottom: 1px solid #f3f4f6; margin-bottom: 15px;
        }

        .todo-actions { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .btn {
            padding: 8px 16px; border: none; border-radius: 4px;
            cursor: pointer; font-size: 13px; font-weight: 500;
            transition: all 0.2s; text-decoration: none; display: inline-block;
        }
        .btn-primary { background: var(--theme-button-color); color: white; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }

        .activities-section h4 { font-size: 13px; color: #666; margin: 0 0 12px 0; font-weight: 500; }
        .activity-list { margin-bottom: 20px; }
        .activity-item {
            background: #f9fafb; border-radius: 6px; padding: 12px;
            margin-bottom: 8px; font-size: 13px;
        }
        .activity-item .activity-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 6px;
        }
        .activity-item .activity-meta { font-size: 11px; color: #999; }
        .activity-item .activity-text { color: #333; }
        .activity-item .status-badge {
            font-size: 10px; padding: 2px 8px; border-radius: 10px; font-weight: 500;
        }
        .status-open { background: #fef3c7; color: #92400e; }
        .status-in_progress { background: #dbeafe; color: #1e40af; }
        .status-closed { background: #dcfce7; color: #166534; }
        .status-deferred { background: #f3f4f6; color: #6b7280; }

        .add-activity-form {
            background: #f9fafb; border-radius: 8px; padding: 15px;
        }
        .form-row { display: flex; gap: 10px; margin-bottom: 10px; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 150px; }
        .form-group label { display: block; font-size: 12px; color: #666; margin-bottom: 4px; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 8px 10px; border: 1px solid #ddd;
            border-radius: 4px; font-size: 13px;
        }
        .form-group textarea { min-height: 60px; resize: vertical; }

        /* Typeahead dropdown for Assign To */
        .assign-to-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 180px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .assign-to-dropdown .assign-option {
            padding: 8px 10px;
            cursor: pointer;
            font-size: 13px;
            color: #333;
            border-bottom: 1px solid #f3f4f6;
        }
        .assign-to-dropdown .assign-option:last-child { border-bottom: none; }
        .assign-to-dropdown .assign-option:hover,
        .assign-to-dropdown .assign-option.highlighted {
            background: #f0f0ff;
            color: #4f46e5;
        }
        .assign-to-dropdown .assign-option .assign-username {
            font-size: 11px;
            color: #999;
            margin-left: 6px;
        }
        .assign-to-dropdown .no-results {
            padding: 8px 10px;
            font-size: 12px;
            color: #999;
            font-style: italic;
        }

        .empty-state { text-align: center; padding: 60px 20px; color: #666; }
        .empty-state .icon { font-size: 50px; margin-bottom: 15px; opacity: 0.5; }

        @media (max-width: 768px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; }
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }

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
</head>
