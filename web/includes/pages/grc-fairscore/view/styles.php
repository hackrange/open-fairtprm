<?php /*
   grc-fairscore.php: Page styles. Included in place; runs in the page's scope.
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

        /* Section headers */
        .section-header { font-size: 18px; font-weight: 600; color: #333; margin: 30px 0 16px; padding-bottom: 8px; border-bottom: 2px solid #e5e7eb; }
        .section-header:first-of-type { margin-top: 0; }

        /* Assessment selector */
        .assessment-selector { display: flex; align-items: center; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
        .assessment-selector label { font-size: 14px; font-weight: 600; color: #374151; white-space: nowrap; }
        .assessment-selector select { padding: 8px 16px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; color: #374151; cursor: pointer; min-width: 320px; }
        .assessment-selector .assessment-meta { font-size: 12px; color: #6b7280; display: flex; gap: 16px; align-items: center; }
        .assessment-selector .assessment-meta .status-pill { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: capitalize; }
        .status-draft { background: #f3f4f6; color: #6b7280; }
        .status-in_progress { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #d1fae5; color: #065f46; }

        /* Overview stat cards */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; position: relative; overflow: hidden; }
        .stat-card .stat-value { font-size: 32px; font-weight: 700; color: #333; line-height: 1.1; }
        .stat-card .stat-label { font-size: 13px; color: #6b7280; margin-top: 4px; }
        .stat-card .stat-sub { font-size: 11px; color: #9ca3af; margin-top: 6px; }
        .stat-card.success { border-left: 4px solid #28a745; }
        .stat-card.warning { border-left: 4px solid #f59e0b; }
        .stat-card.danger { border-left: 4px solid #dc3545; }
        .stat-card.info { border-left: 4px solid #3b82f6; }
        .stat-card.neutral { border-left: 4px solid #6b7280; }
        .stat-card .fairscore-ring { position: absolute; top: 12px; right: 16px; width: 56px; height: 56px; }
        .stat-card .fairscore-ring svg { width: 56px; height: 56px; transform: rotate(-90deg); }
        .stat-card .fairscore-ring .ring-track { fill: none; stroke: #e5e7eb; stroke-width: 5; }
        .stat-card .fairscore-ring .ring-fill { fill: none; stroke-width: 5; stroke-linecap: round; }
        .stat-card .fairscore-ring .ring-label { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #333; }

        /* Chart layouts */
        .chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .chart-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; }
        .chart-card h3 { margin: 0 0 16px; font-size: 15px; color: #333; font-weight: 600; }
        .chart-card canvas { max-height: 400px; }

        .chart-full { grid-column: 1 / -1; }

        /* Radar container */
        .radar-container { display: flex; align-items: center; justify-content: center; gap: 30px; }
        .radar-wrap { flex: 1; max-width: 520px; min-width: 320px; }
        .radar-legend { flex-shrink: 0; min-width: 180px; }
        .radar-legend-item { display: flex; align-items: center; gap: 8px; padding: 5px 0; font-size: 12px; color: #374151; }
        .radar-legend-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .radar-legend-score { font-weight: 700; margin-left: auto; padding-left: 12px; font-size: 13px; }

        /* Domain score cards grid */
        .domain-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .domain-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px; position: relative; overflow: hidden; transition: box-shadow 0.2s, transform 0.15s; }
        .domain-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,0.08); transform: translateY(-2px); }
        .domain-card .domain-accent { position: absolute; top: 0; left: 0; right: 0; height: 4px; }
        .domain-card .domain-code { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #9ca3af; margin-top: 4px; }
        .domain-card .domain-name { font-size: 13px; font-weight: 600; color: #1f2937; margin: 4px 0 10px; line-height: 1.3; }
        .domain-card .domain-score-big { font-size: 28px; font-weight: 700; line-height: 1; }
        .domain-card .domain-score-label { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .domain-card .domain-bar { height: 6px; background: #e5e7eb; border-radius: 3px; margin-top: 12px; overflow: hidden; }
        .domain-card .domain-bar-fill { height: 100%; border-radius: 3px; transition: width 0.8s ease; }
        .domain-card .domain-stats { display: flex; gap: 12px; margin-top: 8px; font-size: 11px; color: #6b7280; }
        .domain-card .domain-stats span { display: flex; align-items: center; gap: 3px; }
        .domain-card .domain-stats .dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }

        /* Risk heatmap */
        .heatmap-wrapper { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 30px; }
        .heatmap-wrapper h3 { margin: 0 0 16px; font-size: 15px; color: #333; }
        .heatmap { display: grid; grid-template-columns: 30px repeat(5, 1fr); grid-template-rows: repeat(5, 1fr) 30px; gap: 2px; max-width: 400px; }
        .heatmap-cell { display: flex; align-items: center; justify-content: center; min-height: 55px; border-radius: 4px; font-size: 14px; font-weight: 600; color: #fff; }
        .heatmap-label { display: flex; align-items: center; justify-content: center; font-size: 10px; color: #6b7280; font-weight: 600; }
        .hc-critical { background: <?php echo e($rc['colors']['critical']); ?>; }
        .hc-high     { background: <?php echo e($rc['colors']['high']);     ?>; }
        .hc-medium   { background: <?php echo e($rc['colors']['medium']);   ?>; }
        .hc-low      { background: <?php echo e($rc['colors']['low']);      ?>; }

        /* Gap analysis table */
        .gap-table { width: 100%; border-collapse: collapse; }
        .gap-table th { background: #f3f4f6; padding: 10px 14px; text-align: left; font-size: 11px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .gap-table td { padding: 10px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: top; }
        .gap-table tr:hover td { background: #f9fafb; }
        .severity-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: uppercase; }
        .severity-non_conforming { background: #fee2e2; color: #991b1b; }
        .severity-partial { background: #fef3c7; color: #92400e; }

        /* Maturity targets comparison */
        .target-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .target-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px; }
        .target-card .target-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .target-card .target-domain { font-size: 13px; font-weight: 600; color: #1f2937; }
        .target-card .target-code { font-size: 10px; font-weight: 700; color: #9ca3af; letter-spacing: 1px; }
        .target-card .target-bar-wrap { position: relative; height: 24px; background: #f3f4f6; border-radius: 12px; overflow: hidden; margin-bottom: 8px; }
        .target-card .target-bar-actual { position: absolute; top: 0; left: 0; height: 100%; border-radius: 12px; transition: width 0.6s ease; }
        .target-card .target-bar-marker { position: absolute; top: -2px; width: 3px; height: 28px; background: #1f2937; border-radius: 2px; }
        .target-card .target-values { display: flex; justify-content: space-between; font-size: 12px; }
        .target-card .target-actual-val { font-weight: 700; }
        .target-card .target-target-val { color: #6b7280; }
        .target-card .target-status { font-size: 11px; margin-top: 4px; }

        /* Framework compliance bars */
        .fw-compliance-item { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
        .fw-compliance-item .fw-code { font-size: 12px; font-weight: 600; color: #374151; min-width: 80px; text-align: right; }
        .fw-compliance-item .fw-bar-wrap { flex: 1; height: 22px; background: #f3f4f6; border-radius: 11px; overflow: hidden; position: relative; }
        .fw-compliance-item .fw-bar-fill { height: 100%; border-radius: 11px; transition: width 0.8s ease; display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; }
        .fw-compliance-item .fw-bar-label { font-size: 11px; font-weight: 700; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.2); }
        .fw-compliance-item .fw-bar-label-outside { font-size: 11px; font-weight: 600; color: #6b7280; margin-left: 8px; }
        .fw-compliance-item .fw-name { font-size: 11px; color: #6b7280; min-width: 100px; }

        /* Empty state */
        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state .empty-icon { font-size: 48px; margin-bottom: 16px; opacity: 0.3; }
        .empty-state p { font-size: 15px; color: #6b7280; margin: 0 0 16px; }
        .empty-state a { display: inline-block; padding: 10px 24px; border-radius: 8px; background: var(--theme-button-color, #ff6543); color: #fff; text-decoration: none; font-size: 14px; font-weight: 500; }

        /* Print friendly */
        @media print {
            .sidebar, .top-bar, .assessment-selector { display: none !important; }
            .main-content { padding: 20px !important; }
            .chart-row { break-inside: avoid; }
        }

        @media (max-width: 1100px) {
            .chart-row { grid-template-columns: 1fr; }
            .radar-container { flex-direction: column; }
            .radar-legend { min-width: auto; }
        }
        @media (max-width: 768px) {
            .main-content { padding: 20px !important; }
            .stat-grid { grid-template-columns: 1fr 1fr; }
            .domain-grid { grid-template-columns: 1fr; }
            .target-grid { grid-template-columns: 1fr; }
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
