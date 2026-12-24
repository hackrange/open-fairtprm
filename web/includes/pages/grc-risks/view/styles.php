<?php /*
   grc-risks.php: Page styles. Included in place; runs in the page's scope.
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

        .grc-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .grc-table th { background: #f3f4f6; padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .grc-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: top; }
        .grc-table tr:hover td { background: #f9fafb; }

        .grc-form { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .grc-form label { display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 4px; }
        .grc-form input, .grc-form select, .grc-form textarea { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; margin-bottom: 12px; font-family: inherit; }
        .grc-form textarea { min-height: 80px; resize: vertical; }
        .grc-form .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; gap: 16px; }
        .grc-form .form-row-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .grc-form .form-row-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; }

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

        .detail-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 20px; }
        .detail-card h3 { margin: 0 0 12px; font-size: 15px; color: #333; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .detail-item { font-size: 13px; }
        .detail-item .label { color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
        .detail-item .value { color: #333; }

        .risk-score { display: inline-block; padding: 4px 12px; border-radius: 6px; font-weight: 700; font-size: 14px; }
        .risk-score.critical { background: <?php echo e($rc['colors']['critical']); ?>; color: #fff; }
        .risk-score.high     { background: <?php echo e($rc['colors']['high']);     ?>; color: #fff; }
        .risk-score.medium   { background: <?php echo e($rc['colors']['medium']);   ?>; color: #fff; }
        .risk-score.low      { background: <?php echo e($rc['colors']['low']);      ?>; color: #fff; }

        .autosave-status { font-size: 12px; color: #28a745; margin-left: 12px; }

        /* Heatmap */
        .heatmap-wrapper { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 30px; max-width: 500px; }
        .heatmap-wrapper h3 { margin: 0 0 16px; font-size: 15px; color: #333; }
        .heatmap { display: grid; grid-template-columns: 30px repeat(5, 1fr); grid-template-rows: repeat(5, 1fr) 30px; gap: 2px; max-width: 350px; }
        .heatmap-cell { display: flex; align-items: center; justify-content: center; min-height: 50px; border-radius: 4px; font-size: 14px; font-weight: 600; color: #fff; }
        .heatmap-label { display: flex; align-items: center; justify-content: center; font-size: 10px; color: #6b7280; font-weight: 600; }
        .hc-critical { background: <?php echo e($rc['colors']['critical']); ?>; }
        .hc-high     { background: <?php echo e($rc['colors']['high']);     ?>; }
        .hc-medium   { background: <?php echo e($rc['colors']['medium']);   ?>; }
        .hc-low      { background: <?php echo e($rc['colors']['low']);      ?>; }

        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }

        /* Search & Filter Bar */
        .risk-filter-bar { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; flex-wrap: wrap; }
        .risk-filter-bar input, .risk-filter-bar select { padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; }
        .risk-filter-bar input { min-width: 220px; }
        .risk-filter-bar select { min-width: 150px; color: #374151; background: #fff; cursor: pointer; }
        .risk-filter-bar input:focus, .risk-filter-bar select:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.15); }
        .risk-filter-bar select.filter-active { border-color: #3b82f6; background: #eff6ff; }
        .heatmap-active-label { font-size: 12px; color: #6b7280; background: #f3f4f6; padding: 6px 12px; border-radius: 6px; display: none; align-items: center; gap: 6px; }
        .heatmap-active-label.visible { display: inline-flex; }

        /* The register: the title takes the free width and shows three lines; the rest stays as narrow as its content */
        .risk-table-wrap { overflow-x: auto; margin-bottom: 20px; }
        .risk-table { margin-bottom: 0; }
        .risk-table th, .risk-table td { padding-left: 8px; padding-right: 8px; }
        .risk-table th { font-size: 11px; letter-spacing: 0; }
        .risk-table th.sortable { padding-right: 20px; }
        .risk-table th.sortable::after { right: 5px; }
        .risk-table .risk-title { width: 32%; min-width: 240px; }
        .risk-table .risk-title span { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; overflow-wrap: anywhere; }

        /* Sortable Columns */
        .grc-table th.sortable { cursor: pointer; user-select: none; position: relative; padding-right: 24px; transition: background 0.15s; }
        .grc-table th.sortable:hover { background: #e5e7eb; }
        .grc-table th.sortable::after { content: '\2195'; position: absolute; right: 8px; top: 50%; transform: translateY(-50%); font-size: 11px; color: #9ca3af; }
        .grc-table th.sortable.sort-asc::after { content: '\2191'; color: #3b82f6; }
        .grc-table th.sortable.sort-desc::after { content: '\2193'; color: #3b82f6; }
        .btn-clear { background: #fff; border: 1px solid #d1d5db; color: #374151; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s; display: none; }
        .btn-clear:hover { background: #f3f4f6; border-color: #9ca3af; }
        .btn-clear.visible { display: inline-block; }

        /* Clickable Heatmap */
        .heatmap-cell { cursor: pointer; transition: transform 0.15s, box-shadow 0.15s; }
        .heatmap-cell:hover { transform: scale(1.08); box-shadow: 0 2px 8px rgba(0,0,0,0.2); z-index: 1; position: relative; }
        .heatmap-cell.heatmap-selected { outline: 3px solid #1d4ed8; outline-offset: -2px; transform: scale(1.08); }

        /* Pagination */
        .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; flex-wrap: wrap; gap: 12px; }
        .pagination-bar .page-info { font-size: 13px; color: #6b7280; }
        .pagination-controls { display: flex; align-items: center; gap: 4px; }
        .pagination-controls button { padding: 6px 12px; border: 1px solid #d1d5db; background: #fff; border-radius: 6px; font-size: 13px; cursor: pointer; color: #374151; transition: all 0.2s; }
        .pagination-controls button:hover:not(:disabled) { background: #f3f4f6; border-color: #9ca3af; }
        .pagination-controls button:disabled { opacity: 0.4; cursor: default; }
        .pagination-controls button.active { background: var(--theme-button-color, #ff6543); color: #fff; border-color: var(--theme-button-color, #ff6543); }
        .pagination-controls select { padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; }
        .risk-row-hidden { display: none !important; }

        @media (max-width: 900px) {
            .grc-form .form-row, .grc-form .form-row-3, .grc-form .form-row-4 { grid-template-columns: 1fr; }
            .detail-grid { grid-template-columns: 1fr; }
            .risk-filter-bar { flex-direction: column; align-items: stretch; }
            .risk-filter-bar input, .risk-filter-bar select { min-width: 100%; }
        }
    </style>
