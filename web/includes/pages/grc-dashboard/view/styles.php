<?php /*
   grc-dashboard.php: Page styles. Included in place; runs in the page's scope.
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
        a { text-decoration: none; }
        a:hover { text-decoration: none; }
        body { margin: 0; font-family: 'Roboto', sans-serif; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .page-header { display: none !important; }
        .top-bar { background: #fff; border-bottom: 1px solid #e5e7eb; padding: 10px 20px; display: flex; justify-content: flex-end; align-items: center; flex-shrink: 0; }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a { color: #333; text-decoration: none; padding: 8px 15px; border-radius: 4px; background: rgba(255,101,67,0.1); transition: background 0.2s; font-size: 14px; }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .sidebar { width: var(--sidebar-width) !important; min-width: var(--sidebar-width) !important; max-width: var(--sidebar-width) !important; background: var(--nav-fill-color) !important; padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title { color: var(--nav-font-color); font-size: 13px; font-weight: 500; margin-top: 8px; opacity: 0.9; }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--nav-font-color); opacity: 0.5; padding: 0 20px; margin-bottom: 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: var(--nav-font-color); opacity: 0.85; text-decoration: none; font-size: 13px; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); opacity: 1; border-left-color: var(--nav-font-color); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); opacity: 1; border-left-color: var(--nav-font-color); font-weight: 500; }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge { margin-left: auto; background: rgba(255,255,255,0.2); color: var(--nav-font-color); font-size: 10px; padding: 2px 7px; border-radius: 10px; }
        .main-content { flex: 1; padding: 35px 40px; background: #f9fafb; min-width: 0; overflow-y: auto; }

        /* Filter bar */
        .filter-bar { display: flex; align-items: center; gap: 20px; margin-bottom: 28px; flex-wrap: wrap; }
        .year-pills { display: flex; gap: 6px; align-items: center; }
        .year-pill { padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 500; border: 1px solid #d1d5db; background: #fff; color: #374151; cursor: pointer; text-decoration: none; transition: all 0.15s; }
        .year-pill:hover { background: #f3f4f6; border-color: #9ca3af; }
        .year-pill.active { background: var(--theme-button-color, #35a0a3); color: #fff; border-color: var(--theme-button-color, #35a0a3); }
        .scope-filter-wrap { display: flex; align-items: center; gap: 8px; }
        .scope-filter-wrap label { font-size: 13px; font-weight: 500; color: #374151; white-space: nowrap; }
        .scope-filter-wrap select { padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 20px; font-size: 13px; background: #fff; color: #374151; cursor: pointer; }

        /* Dashboard cards */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; color: #333; }
        .stat-card .stat-label { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .stat-card.success { border-left: 4px solid #28a745; }
        .stat-card.warning { border-left: 4px solid #f59e0b; }
        .stat-card.danger { border-left: 4px solid #dc3545; }
        .stat-card.info { border-left: 4px solid #3b82f6; }

        /* Framework compliance cards — donut style */
        .framework-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; margin-bottom: 30px; }
        .fw-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; transition: box-shadow 0.2s, transform 0.15s; }
        .fw-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,0.08); transform: translateY(-2px); }
        .fw-card-link { display: block; text-decoration: none; color: inherit; padding: 22px 22px 0; }
        .fw-card-top { display: flex; align-items: flex-start; gap: 16px; }
        .fw-donut { position: relative; width: 64px; height: 64px; flex-shrink: 0; }
        .fw-donut svg { width: 64px; height: 64px; transform: rotate(-90deg); }
        .fw-donut .donut-track { fill: none; stroke: #e5e7eb; stroke-width: 6; }
        .fw-donut .donut-fill { fill: none; stroke-width: 6; stroke-linecap: round; transition: stroke-dashoffset 0.8s ease; }
        .fw-donut .donut-pct { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #333; }
        .fw-card-info { flex: 1; min-width: 0; }
        .fw-card-code { font-size: 10px; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .fw-card-name { font-size: 15px; font-weight: 600; color: #1f2937; margin: 4px 0 0; line-height: 1.3; }
        .fw-card-scope { display: inline-block; font-size: 10px; font-weight: 600; padding: 2px 8px; border-radius: 10px; color: #fff; margin-top: 6px; }
        .fw-card-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; border-top: 1px solid #f3f4f6; margin-top: 16px; }
        .fw-metric { text-align: center; padding: 12px 4px; border-right: 1px solid #f3f4f6; }
        .fw-metric:last-child { border-right: none; }
        .fw-metric-val { font-size: 16px; font-weight: 700; color: #111; }
        .fw-metric-val.green { color: #059669; }
        .fw-metric-val.amber { color: #d97706; }
        .fw-metric-val.red { color: #dc2626; }
        .fw-metric-val.gray { color: #6b7280; }
        .fw-metric-lbl { font-size: 9px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }

        /* Section headers */
        .section-header { font-size: 18px; font-weight: 600; color: #333; margin: 30px 0 16px; padding-bottom: 8px; border-bottom: 2px solid #e5e7eb; }
        .section-header:first-of-type { margin-top: 0; }

        /* Monitor status */
        .monitor-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .monitor-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; display: flex; align-items: center; gap: 12px; }
        .monitor-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
        .monitor-dot.pass { background: #28a745; }
        .monitor-dot.fail { background: #dc3545; }
        .monitor-dot.warning { background: #f59e0b; }
        .monitor-dot.error { background: #dc3545; }
        .monitor-dot.not_run { background: #9ca3af; }
        .monitor-info { flex: 1; }
        .monitor-name { font-size: 13px; font-weight: 500; color: #333; }
        .monitor-detail { font-size: 11px; color: #6b7280; margin-top: 2px; }

        /* Chart containers */
        .chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .chart-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; }
        .chart-card h3 { margin: 0 0 16px; font-size: 15px; color: #333; }
        .chart-card canvas { max-height: 300px; }

        @media (max-width: 900px) {
            .chart-row { grid-template-columns: 1fr; }
            .framework-grid { grid-template-columns: 1fr; }
        }
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }
    </style>
