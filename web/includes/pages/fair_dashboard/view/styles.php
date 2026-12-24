<?php /*
   fair_dashboard.php: Styles of the dashboard itself; the page frame is in includes/partials/fair-page-styles.php.
*/ ?>
    <style>
        .fd-head { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
        .fd-head > div:first-child { flex: 1 1 300px; }
        .fd-find .fd-search { width: 220px; }
        .page-title { font-size: 22px; font-weight: 600; line-height: 1.3; color: #1f2937; margin: 0; }
        .fd-sub { color: #6b7280; font-size: 14px; margin: 4px 0 0; text-wrap: balance; }
        .fd-panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 20px; }
        .fd-label { color: #6b7280; font-size: 13px; line-height: 1.4; }
        .fd-note { color: #6b7280; font-size: 12px; line-height: 1.5; margin: 0; }
        .fd-none { color: #9ca3af; }

        .fd-summary { display: grid; grid-template-columns: minmax(230px, 1fr) 2fr; }
        .fd-loss, .fd-mix { padding: 20px 24px; }
        .fd-evaluated { border-top: 1px solid #e5e7eb; }
        .fd-evaluated .fd-loss-value { font-size: 22px; }
        .fd-counted { border-top: 1px solid #e5e7eb; padding: 10px 24px; }
        .fd-mix { border-left: 1px solid #e5e7eb; }
        .fd-loss-value { font-size: 30px; font-weight: 600; line-height: 1.25; color: #1f2937; margin: 4px 0; overflow-wrap: anywhere; }
        .fd-bar { display: flex; gap: 2px; height: 12px; margin: 14px 0 12px; }
        .fd-bar span { background: var(--risk); min-width: 6px; }
        .fd-bar span:first-child { border-radius: 3px 0 0 3px; }
        .fd-bar span:last-child { border-radius: 0 3px 3px 0; }
        .fd-bar span:only-child { border-radius: 3px; }
        .fd-legend { display: flex; flex-wrap: wrap; gap: 6px 20px; list-style: none; margin: 0; padding: 0; font-size: 13px; color: #374151; }

        .fd-tools { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 14px 24px; border-bottom: 1px solid #e5e7eb; }
        .fd-tabs { display: flex; gap: 4px; }
        .fd-tabs button { background: none; border: 0; border-radius: 6px; padding: 7px 12px; font: inherit; font-size: 13px; color: #4b5563; cursor: pointer; }
        .fd-tabs button:hover { background: #f3f4f6; }
        .fd-tabs button span { color: #6b7280; margin-left: 4px; }
        .fd-tabs button[aria-pressed="true"] { background: #f3f4f6; color: #1f2937; font-weight: 600; }
        .fd-search { width: 260px; max-width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; background: #fff; color: #1f2937; }
        .fd-search:focus-visible, .fd-tabs button:focus-visible { outline: 2px solid var(--theme-button-color); outline-offset: 1px; }

        .fd-find { position: relative; }
        .fd-found { position: absolute; top: calc(100% + 4px); left: 0; right: 0; max-height: 400px; overflow-y: auto; z-index: 1000; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }

        .fd-scroll { overflow-x: auto; }
        .fd-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .fd-table th { padding: 11px 12px; text-align: left; font-size: 12px; font-weight: 500; color: #6b7280; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .fd-table td { padding: 12px; color: #374151; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
        .fd-table th:first-child, .fd-table td:first-child { padding-left: 24px; }
        .fd-table th:last-child, .fd-table td:last-child { padding-right: 24px; }
        .fd-table tbody tr:last-child td { border-bottom: 0; }
        .fd-table tbody tr:hover { background: #f9fafb; }
        .fd-table .num { text-align: right; font-variant-numeric: tabular-nums; padding-right: 32px; }
        .fd-vendor { color: #1f2937; font-weight: 500; text-decoration: none; }
        .fd-vendor:hover { color: var(--theme-button-color); text-decoration: underline; }
        .fd-date { white-space: nowrap; }
        .fd-actions { text-align: right; white-space: nowrap; font-size: 13px; }
        .fd-actions a { color: #374151; margin-right: 14px; text-decoration: none; }
        .fd-actions a:hover { text-decoration: underline; }
        .fd-actions form { display: inline; }
        .fd-nomatch { padding: 28px 24px; margin: 0; text-align: center; color: #6b7280; font-size: 14px; }
        .fd-recheck { padding: 14px 20px; }
        .fd-recheck summary { color: #92400e; cursor: pointer; font-size: 14px; font-weight: 600; }
        .fd-recheck ul { list-style: none; margin: 12px 0 0; padding: 0; }
        .fd-recheck li { border-top: 1px solid #f3f4f6; font-size: 14px; padding: 10px 0; }
        .fd-recheck li strong { margin-left: 10px; }
        .fd-recheck li .fd-note { display: block; }
        .fd-empty { padding: 48px 24px; text-align: center; }
        .fd-empty h2 { font-size: 16px; font-weight: 600; color: #1f2937; margin: 0 0 6px; }
        .fd-empty p { color: #6b7280; font-size: 14px; margin: 0 auto 18px; max-width: 460px; }
        .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }

        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 992px) { .main-layout { flex-direction: column; } .main-content { padding: 24px 16px; } }
        @media (max-width: 760px) {
            .fd-summary { grid-template-columns: 1fr; }
            .fd-mix { border-left: 0; border-top: 1px solid #e5e7eb; }
            .fd-search { width: 100%; }
        }
    </style>
