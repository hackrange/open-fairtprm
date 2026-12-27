<?php
/**
 * Shared page chrome styles (top bar, sidebar, main area, tables, footer) for
 * the Legal pages. Expects $theme from getUserTheme().
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
?>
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

        .page {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .page-header { display: none !important; }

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

        .main-layout {
            display: flex;
            flex: 1 1 auto;
            min-height: 0;
        }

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

        .main-content {
            flex: 1;
            padding: 35px 40px;
            background: #f9fafb;
            min-width: 0;
            overflow-y: auto;
        }

        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title { font-size: 22px; font-weight: 600; color: #333; margin: 0; }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }

        /* Vendor list table */
        .vendor-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .vendor-table th, .vendor-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .vendor-table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .vendor-table tr:hover { background: #fafafa; }
        .vendor-table tr:last-child td { border-bottom: none; }
        .vendor-table tr.selected { background: #fff5f2; }

        .vendor-link {
            color: var(--theme-header-color);
            text-decoration: none;
            font-weight: 500;
        }
        .vendor-link:hover { text-decoration: underline; }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-badge.in_review { background: #fff3cd; color: #856404; }
        .status-badge.ai_review { background: #e0e7ff; color: #3730a3; }

        .meta-info { font-size: 12px; color: #888; }

        /* Update history detail panel */
        .detail-panel {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 25px 30px;
            margin-bottom: 30px;
        }
        .detail-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .detail-header h2 { font-size: 18px; font-weight: 600; color: #333; margin: 0; }

        .update-item {
            border-left: 3px solid var(--theme-header-color);
            padding: 12px 18px;
            margin-bottom: 14px;
            background: #f9fafb;
            border-radius: 0 6px 6px 0;
        }
        .update-item:last-child { margin-bottom: 0; }
        .update-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
            font-size: 12px;
            color: #888;
        }
        .update-meta .update-author { color: #555; font-weight: 500; }
        .update-text {
            font-size: 14px;
            color: #333;
            line-height: 1.5;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 8px;
        }
        .empty-state h3 { color: #666; margin-bottom: 10px; font-size: 18px; font-weight: 600; }
        .empty-state p { color: #999; }

        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }

        .preloader { display: none !important; }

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

        @media (max-width: 576px) {
            .top-bar {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .user-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            .sidebar-nav {
                flex-direction: column;
                padding: 0 10px;
            }
            .sidebar-nav li { width: 100%; }
            .sidebar-nav li a {
                margin: 2px 0;
                border-radius: 6px;
            }
            .main-content { padding: 20px 15px; }
            .vendor-table { display: block; overflow-x: auto; }
        }
            /* Vendor type-ahead on the contract forms (includes/pages/legal-contract/vendor-picker.php) */
        .clm-vp { position:relative; }
        .clm-vp-row { display:flex; gap:4px; align-items:center; position:relative; }
        .clm-vp-row input { flex:1; min-width:0; }
        .clm-vp-clear { border:1px solid #d1d5db; background:#fff; color:#6b7280; border-radius:6px; width:30px; height:30px; line-height:1; cursor:pointer; font-size:16px; }
        .clm-vp-clear:hover { color:#111827; background:#f3f4f6; }
        .clm-vp-list { position:absolute; z-index:30; left:0; right:0; top:100%; margin:2px 0 0; padding:4px 0; list-style:none; background:#fff;
                       border:1px solid #d1d5db; border-radius:6px; box-shadow:0 6px 16px rgba(0,0,0,0.12); max-height:280px; overflow-y:auto; }
        .clm-vp-list li { padding:6px 10px; cursor:pointer; display:flex; flex-direction:column; gap:1px; }
        .clm-vp-list li[aria-selected="true"], .clm-vp-list li[role="option"]:hover { background:#eff6ff; }
        .clm-vp-list li.clm-vp-empty { cursor:default; color:#6b7280; }
        .clm-vp-name { font-weight:500; color:#111827; }
        .clm-vp-meta { color:#6b7280; }
        .clm-vp-status { font-size:12px; line-height:1.4; margin-top:3px; }
        .clm-vp-status[data-state="linked"] { color:#047857; }
        .clm-vp-status[data-state="unlinked"] { color:#b45309; }
        .clm-pp { min-width:240px; }
        .clm-pp-tags { list-style:none; margin:4px 0 6px; padding:0; display:flex; flex-wrap:wrap; gap:6px; }
        .clm-pp-tags[hidden] { display:none; }
        .clm-pp-tags li { display:inline-flex; align-items:center; gap:4px; background:#eff6ff; color:#1e3a8a; border:1px solid #bfdbfe; border-radius:14px; padding:3px 6px 3px 10px; font-size:13px; }
        .clm-pp-x { border:0; background:none; color:#1e3a8a; font-size:15px; line-height:1; padding:2px 4px; border-radius:10px; cursor:pointer; }
        .clm-pp-x:hover { background:#dbeafe; }
    </style>
