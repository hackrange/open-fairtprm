<?php /*
   shadow-saas-posture.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style nonce="<?php echo cspNonce(); ?>">
        :root {
            --theme-header-color: <?php echo e($theme['header_color'] ?? '#1e3a5f'); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color'] ?? '#1e293b'); ?>;
            --theme-button-color: <?php echo e($theme['button_color'] ?? '#2563eb'); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color'] ?? '#1e293b'); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color'] ?? '#ffffff'); ?>;
            --sidebar-width: <?php echo e($theme['nav_width'] ?? '260'); ?>px;
            --pp-pass: #16a34a; --pp-fail: #dc2626; --pp-muted: #9ca3af;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', sans-serif; background: #f9fafb; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .top-bar { background: #fff; border-bottom: 1px solid #e5e7eb; padding: 10px 20px; display: flex; justify-content: flex-end; align-items: center; flex-shrink: 0; }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a { color: #333; text-decoration: none; padding: 8px 15px; border-radius: 4px; background: rgba(255,101,67,0.1); transition: background 0.2s; font-size: 14px; }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .sidebar { width: var(--sidebar-width); min-width: var(--sidebar-width); max-width: var(--sidebar-width); background: var(--nav-fill-color); padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title { color: var(--nav-font-color); font-size: 13px; font-weight: 500; margin-top: 8px; opacity: 0.9; }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title { color: var(--nav-font-color); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 1.5px; padding: 0 20px; margin-bottom: 10px; opacity: 0.6; cursor: pointer; list-style: none; display: flex; align-items: center; justify-content: space-between; }
        .sidebar-section-title::-webkit-details-marker { display: none; }
        .sidebar-section-title::after { content: '\25BC'; font-size: 8px; opacity: 0.5; transition: transform 0.2s ease; margin-right: 2px; }
        .sidebar-section:not([open]) .sidebar-section-title::after { transform: rotate(-90deg); }
        .sidebar-nav { list-style: none; margin: 0; padding: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 10px; padding: 10px 20px; color: var(--nav-font-color); text-decoration: none; font-size: 14px; transition: background 0.2s; }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); font-weight: 500; border-left: 3px solid var(--theme-button-color); }
        .sidebar-nav li a .icon { width: 20px; text-align: center; font-size: 16px; }
        .sidebar-module { border-top: 1px solid rgba(255,255,255,0.08); margin-top: 4px; }
        .sidebar-module:first-of-type { margin-top: 0; border-top: none; }
        .sidebar-module > summary.sidebar-module-header { display: flex; align-items: center; padding: 12px 20px 8px; cursor: pointer; list-style: none; user-select: none; }
        .sidebar-module > summary.sidebar-module-header::-webkit-details-marker { display: none; }
        .sidebar-module-header .module-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--theme-button-color, #ff6543); }
        .sidebar-module-body { padding-top: 0; padding-bottom: 4px; position: relative; }
        .sidebar-module-body::before { content: ""; display: block; height: 2px; background: var(--theme-button-color, #ff6543); margin: 0 20px 8px; opacity: 0.5; border-radius: 1px; }
        .sidebar-module .sidebar-nav li a { font-size: 12px; padding-top: 9px; padding-bottom: 9px; }
        .sidebar-module .sidebar-section { margin-bottom: 16px; }
        .sidebar-module .sidebar-section-title { font-size: 9px; }
        .main-content { flex: 1; padding: 30px; overflow-y: auto; min-width: 0; }
        .page-title { font-size: 24px; font-weight: 600; color: #1f2937; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .alert-danger { background: #fee2e2; color: #991b1b; }
        .alert-success { background: #dcfce7; color: #166534; }

        /* Shadow SaaS section tabs (shared look with shadow-saas.php) */
        .ss-tabs { display: flex; gap: 4px; border-bottom: 2px solid #e5e7eb; margin: 0 0 22px; flex-wrap: wrap; }
        .ss-tabs a { padding: 9px 18px; font-size: 14px; font-weight: 500; color: #6b7280; text-decoration: none; border-bottom: 2px solid transparent; margin-bottom: -2px; }
        .ss-tabs a:hover { color: #111827; }
        .ss-tabs a.active { color: var(--theme-button-color); border-bottom-color: var(--theme-button-color); }

        .pp-muted { color: var(--pp-muted); }
        .pp-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 15px; flex-wrap: wrap; margin-bottom: 18px; }
        .pp-head p { color: #6b7280; font-size: 14px; margin: 6px 0 0; }
        .pp-btn { background: var(--theme-button-color); color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; }
        .pp-btn.secondary { background: #6b7280; }

        .pp-cards { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(220px, 1fr) minmax(260px, 1.3fr); gap: 16px; margin-bottom: 22px; }
        .pp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 18px; min-width: 0; }
        .pp-card h3 { font-size: 13px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; margin: 0 0 12px; }
        .pp-score { font-size: 40px; font-weight: 700; color: #111827; line-height: 1; }
        .pp-score small { font-size: 15px; font-weight: 500; color: #6b7280; margin-left: 8px; }
        .pp-bar { display: flex; height: 8px; border-radius: 4px; overflow: hidden; background: #e5e7eb; margin: 14px 0 8px; }
        .pp-bar .p { background: var(--pp-pass); }
        .pp-bar .f { background: var(--pp-fail); }
        .pp-legend { display: flex; gap: 14px; font-size: 12px; color: #6b7280; flex-wrap: wrap; }
        .pp-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; vertical-align: middle; }
        .pp-rowstat { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 7px 0; border-top: 1px solid #f3f4f6; font-size: 14px; color: #374151; }
        .pp-rowstat:first-of-type { border-top: none; }
        .pp-rowstat a { color: inherit; text-decoration: none; }
        .pp-rowstat a:hover { color: var(--theme-button-color); }
        .pp-rowstat .v { font-weight: 600; white-space: nowrap; }
        .pp-rowstat .sub { color: #9ca3af; font-size: 12px; margin-left: 6px; }

        .pp-chips { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
        .pp-chip { font-size: 13px; padding: 5px 12px; border-radius: 6px; text-decoration: none; border: 1px solid #e5e7eb; background: #fff; color: #374151; }
        .pp-chip.on { background: var(--theme-button-color); color: #fff; border-color: var(--theme-button-color); font-weight: 600; }
        .pp-filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
        .pp-filters select, .pp-filters input[type=search] { padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; background: #fff; max-width: 100%; }

        .pp-list { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; }
        .pp-row > summary { display: grid; grid-template-columns: 150px 110px 80px minmax(0, 1fr) 80px 110px; gap: 12px; align-items: center; padding: 12px 16px; cursor: pointer; list-style: none; border-top: 1px solid #f3f4f6; font-size: 14px; color: #374151; }
        .pp-row:first-of-type > summary { border-top: none; }
        .pp-row > summary::-webkit-details-marker { display: none; }
        .pp-row > summary:hover { background: #f9fafb; }
        .pp-row[open] > summary { background: #f9fafb; }
        .pp-listhead { display: grid; grid-template-columns: 150px 110px 80px minmax(0, 1fr) 80px 110px; gap: 12px; padding: 10px 16px; background: #f9fafb; border-bottom: 2px solid #e5e7eb; font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; }
        .pp-id { font-weight: 600; color: #111827; }
        .pp-tenant { font-size: 12px; color: #6b7280; }
        .pp-num { text-align: right; font-variant-numeric: tabular-nums; }
        .pp-pill { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 11px; font-weight: 600; }
        .sev-High { background: #fee2e2; color: #991b1b; }
        .sev-Medium { background: #ffedd5; color: #9a3412; }
        .sev-Low { background: #e0f2fe; color: #075985; }
        .st-Fail { background: #fee2e2; color: #991b1b; }
        .st-Pass { background: #dcfce7; color: #166534; }
        .st-Undetectable, .st-Excluded, .st-Pending { background: #f3f4f6; color: #4b5563; }
        .st-Requested { background: #fef3c7; color: #92400e; }
        .st-Waived { background: #ede9fe; color: #5b21b6; margin-left: 4px; }
        .pp-waive { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; display: flex; flex-direction: column; gap: 6px; font-size: 13px; }
        .pp-waive textarea { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; }
        .pp-waive-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .pp-waive-row input[type=date] { padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; }
        tr.pp-waived td { background: #faf5ff; }
        .pp-waiver-note { font-size: 12px; color: #374151; margin-top: 4px; max-width: 320px; white-space: pre-wrap; }
        .pp-revoke { margin-top: 6px; cursor: pointer; border: 1px solid #ddd6fe; background: #fff; }
        .pp-hidden-form { display: none; }
        .pp-body { padding: 4px 16px 18px 16px; background: #f9fafb; border-top: 1px solid #f3f4f6; font-size: 14px; color: #374151; }
        .pp-body h4 { font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; margin: 16px 0 6px; }
        .pp-body ol { margin: 4px 0 0 18px; padding: 0; }
        .pp-body .pp-sub { font-weight: 600; margin: 6px 0 2px; }
        .pp-comp { display: flex; flex-wrap: wrap; gap: 6px; }
        .pp-comp span { background: #eef2ff; color: #3730a3; border-radius: 6px; padding: 3px 8px; font-size: 12px; }
        .pp-kv { display: grid; grid-template-columns: max-content 1fr; gap: 4px 14px; margin: 0; font-size: 13px; }
        .pp-kv dt { color: #6b7280; }
        .pp-kv dd { margin: 0; word-break: break-word; }
        .pp-empty { text-align: center; padding: 50px 20px; color: #6b7280; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; }

        .data-table { width: 100%; border-collapse: collapse; background: white; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; }
        .data-table th { background: #f9fafb; padding: 11px 14px; text-align: left; font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; border-bottom: 2px solid #e5e7eb; white-space: nowrap; }
        .data-table td { padding: 11px 14px; font-size: 14px; color: #374151; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .pp-pager { display: flex; gap: 10px; align-items: center; justify-content: flex-end; margin-top: 14px; font-size: 13px; color: #6b7280; }

        .footer-modern { background: var(--theme-footer-color, #1f2937); color: rgba(255,255,255,0.7); padding: 20px 30px; font-size: 13px; }
        .footer-modern-body { max-width: 1400px; margin: 0 auto; }

        .pp-requests { margin: 0 0 18px; }
        .pp-req { border-top: 1px solid #f0f0f0; padding: 10px 0; }
        .pp-req:first-of-type { border-top: 0; }
        .pp-req-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px; align-items: center; }
        .pp-req-actions form { display: flex; gap: 6px; align-items: center; margin: 0; }
        .pp-req-actions input[type=text] { padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; min-width: 220px; }
        @media (max-width: 1100px) { .pp-cards { grid-template-columns: 1fr; } }
        @media (max-width: 860px) {
            .pp-listhead { display: none; }
            .pp-row > summary { grid-template-columns: 1fr auto; }
            .pp-row > summary .pp-hide-sm { display: none; }
        }
        @media (max-width: 768px) {
            .main-layout { flex-direction: column; }
            .sidebar { width: 100%; max-width: 100%; min-width: 0; }
            .main-content { padding: 16px; }
        }
    </style>
