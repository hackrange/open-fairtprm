<?php /*
   grc-frameworks.php: Page styles. Included in place; runs in the page's scope.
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

        .section-header { font-size: 18px; font-weight: 600; color: #333; margin: 30px 0 16px; padding-bottom: 8px; border-bottom: 2px solid #e5e7eb; }
        .section-header:first-of-type { margin-top: 0; }

        /* === Summary Stats Bar === */
        .stats-bar { display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
        .stat-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px 22px; flex: 1; min-width: 140px; }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; color: #111; line-height: 1; }
        .stat-card .stat-label { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.8px; margin-top: 6px; font-weight: 500; }
        .stat-card.accent { border-left: 4px solid var(--theme-button-color, #35a0a3); }

        /* === Year Pills === */
        .year-pills { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        .year-pill { padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 500; border: 1px solid #d1d5db; background: #fff; color: #374151; cursor: pointer; text-decoration: none; transition: all 0.15s; }
        .year-pill:hover { background: #f3f4f6; border-color: #9ca3af; }
        .year-pill.active { background: var(--theme-button-color, #35a0a3); color: #fff; border-color: var(--theme-button-color, #35a0a3); }

        /* === Scope Groups === */
        .scope-group { margin-bottom: 32px; }
        .scope-group-header { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 8px; border-bottom: 2px solid #e5e7eb; cursor: pointer; user-select: none; }
        .scope-group-header .scope-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
        .scope-group-header .scope-title { font-size: 16px; font-weight: 600; color: #333; }
        .scope-group-header .scope-count { font-size: 12px; color: #9ca3af; font-weight: 400; margin-left: 4px; }
        .scope-group-header .scope-chevron { margin-left: auto; font-size: 18px; color: #9ca3af; transition: transform 0.2s; }
        .scope-group.collapsed .scope-chevron { transform: rotate(-90deg); }
        .scope-group.collapsed .framework-grid { display: none; }

        /* === Framework Cards (Redesigned) === */
        .framework-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px; }
        .fw-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 0; overflow: hidden; transition: box-shadow 0.2s, transform 0.15s; position: relative; }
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
        .fw-card-measure { font-size: 11px; line-height: 1.45; color: #6b7280; margin-top: 4px; }
        .fw-card-name { font-size: 15px; font-weight: 600; color: #1f2937; margin: 4px 0 0; line-height: 1.3; }
        .fw-card-scope { display: inline-block; font-size: 10px; font-weight: 600; padding: 2px 8px; border-radius: 10px; color: #fff; margin-top: 6px; }
        .fw-card-maturity { display: flex; justify-content: space-between; align-items: center; padding: 6px 22px; border-top: 1px solid #f3f4f6; margin-top: 16px; background: #f0fdf4; }
        .maturity-label { font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; }
        .maturity-value { font-size: 15px; font-weight: 700; color: #059669; }
        .fw-card-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; border-top: 1px solid #f3f4f6; }
        .fw-metric { text-align: center; padding: 12px 4px; border-right: 1px solid #f3f4f6; }
        .fw-metric:last-child { border-right: none; }
        .fw-metric-val { font-size: 16px; font-weight: 700; color: #111; }
        .fw-metric-val.green { color: #059669; }
        .fw-metric-val.amber { color: #d97706; }
        .fw-metric-val.red { color: #dc2626; }
        .fw-metric-val.gray { color: #6b7280; }
        .fw-metric-lbl { font-size: 9px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }
        .fw-card-actions { display: flex; gap: 6px; padding: 12px 22px; border-top: 1px solid #f3f4f6; background: #fafbfc; }
        .fw-card-actions form { display: inline; }
        .fw-card-actions .btn-sm { font-size: 11px; padding: 4px 10px; }

        /* === Inline Scope Assignment === */
        .scope-assign { display: inline-flex; align-items: center; gap: 4px; margin-top: 6px; }
        .scope-assign select { font-size: 11px; padding: 2px 6px; border: 1px dashed #d1d5db; border-radius: 6px; background: #f9fafb; color: #6b7280; cursor: pointer; appearance: auto; }
        .scope-assign select:focus { border-color: var(--theme-button-color); outline: none; }

        .grc-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .grc-table th { background: #f3f4f6; padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .grc-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: top; }
        .grc-table tr:hover td { background: #f9fafb; }

        .req-indent-0 td:first-child { padding-left: 16px; font-weight: 600; }
        .req-indent-1 td:first-child { padding-left: 36px; }
        .req-indent-2 td:first-child { padding-left: 56px; }
        .req-indent-3 td:first-child { padding-left: 76px; }

        .badge-count { display: inline-block; background: #e5e7eb; color: #374151; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 500; }
        .badge-count.has-controls { background: #d1fae5; color: #065f46; }

        .grc-form { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .grc-form label { display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 4px; }
        .grc-form input, .grc-form select, .grc-form textarea { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; margin-bottom: 12px; font-family: inherit; }
        .grc-form textarea { min-height: 80px; resize: vertical; }
        .grc-form .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; gap: 16px; }

        .btn { display: inline-block; padding: 8px 20px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; transition: background 0.2s; }
        .btn-primary { background: var(--theme-button-color, #ff6543); color: #fff; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f3f4f6; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .back-link { display: inline-block; margin-bottom: 16px; color: #6b7280; text-decoration: none; font-size: 13px; }
        .back-link:hover { color: #333; }

        .scope-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .scope-table th { background: #f3f4f6; padding: 10px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .scope-table td { padding: 10px 16px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: middle; }
        .scope-table tr:hover td { background: #f9fafb; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-danger:hover { opacity: 0.9; }

        /* Risk Heatmap */
        .heatmap-wrapper { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 30px; max-width: 500px; }
        .heatmap-wrapper h3 { margin: 0 0 16px; font-size: 15px; color: #333; }
        .heatmap { display: grid; grid-template-columns: 30px repeat(5, 1fr); grid-template-rows: repeat(5, 1fr) 30px; gap: 2px; max-width: 350px; }
        .heatmap-cell { display: flex; align-items: center; justify-content: center; min-height: 50px; border-radius: 4px; font-size: 14px; font-weight: 600; color: #fff; }
        .heatmap-label { display: flex; align-items: center; justify-content: center; font-size: 10px; color: #6b7280; font-weight: 600; }
        .hc-critical { background: <?php echo e($rc['colors']['critical']); ?>; }
        .hc-high { background: <?php echo e($rc['colors']['high']); ?>; }
        .hc-medium { background: <?php echo e($rc['colors']['medium']); ?>; }
        .hc-low { background: <?php echo e($rc['colors']['low']); ?>; }

        @media (max-width: 900px) {
            .framework-grid { grid-template-columns: 1fr; }
            .stats-bar { flex-direction: column; }
            .grc-form .form-row { grid-template-columns: 1fr; }
            .fw-card-metrics { grid-template-columns: repeat(2, 1fr); }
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
