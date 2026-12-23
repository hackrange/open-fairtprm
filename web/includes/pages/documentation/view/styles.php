<?php /*
   documentation.php: Page and print styles. Included in place; runs in the page's scope.
*/ ?>
    <style nonce="<?php echo $nonce; ?>">
        :root {
            --theme-header-color: <?php echo e($theme['header_color'] ?? '#35a0a3'); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color'] ?? '#1a1a2e'); ?>;
            --theme-button-color: <?php echo e($theme['button_color'] ?? '#ff6543'); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color'] ?? '#1a1a2e'); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color'] ?? '#ffffff'); ?>;
            --sidebar-width: <?php echo e($theme['nav_width'] ?? '260'); ?>px;
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', -apple-system, BlinkMacSystemFont, sans-serif; }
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
        .sidebar .icon svg { color: var(--nav-font-color, #ffffff); }

        .main-content { flex: 1; padding: 35px 40px; background: #f9fafb; min-width: 0; overflow-y: auto; scroll-behavior: smooth; }

        /* Documentation Content Styles */
        /* On narrower windows the text gives way to the contents list (244px plus a 24px gap) instead of running under it. */
        .doc-wrapper { max-width: min(900px, calc(100vw - var(--sidebar-width) - 308px)); }
        .doc-body { min-width: 0; }
        .doc-body h1 { font-size: 28px; font-weight: 700; color: #111827; margin: 0 0 6px; }
        .doc-body .doc-subtitle { font-size: 15px; color: #6b7280; margin-bottom: 24px; }

        /* Floating right-side TOC — anchored ~0.5in to the right of the
           900px article column (sidebar + 40px content padding + 900px
           article + 48px gap), clamped so it never runs off-screen. */
        .doc-sidebar-toc {
            width: 220px;
            position: fixed; top: 80px;
            left: min(calc(var(--sidebar-width) + 988px), calc(100vw - 244px));
            right: auto;
            max-height: calc(100vh - 110px); overflow-y: auto;
            background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
            padding: 16px 14px; font-size: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            z-index: 100;
        }
        .doc-sidebar-toc h4 { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #9ca3af; margin: 12px 0 4px; }
        .doc-sidebar-toc h4:first-child { margin-top: 0; }
        .doc-sidebar-toc a { display: block; padding: 3px 6px; color: #374151; text-decoration: none; font-size: 12px; line-height: 1.4; border-radius: 4px; border-left: 2px solid transparent; }
        .doc-sidebar-toc a:hover { color: var(--theme-button-color); background: #f9fafb; }
        .doc-sidebar-toc a.active-toc { color: var(--theme-button-color); border-left-color: var(--theme-button-color); background: #fff7ed; font-weight: 500; }
        .doc-sidebar-toc::-webkit-scrollbar { width: 4px; }
        .doc-sidebar-toc::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 2px; }
        @media (max-width: 1150px) { .doc-sidebar-toc { display: none; } .doc-wrapper { max-width: 960px; } }

        .doc-toc { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px 28px; margin-bottom: 32px; }
        .doc-toc h3 { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #374151; margin: 0 0 12px; }
        .doc-toc-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 8px 24px; }
        .doc-toc a { display: block; padding: 4px 0; color: #2563eb; text-decoration: none; font-size: 13px; line-height: 1.5; }
        .doc-toc a:hover { color: var(--theme-button-color); text-decoration: underline; }
        .doc-toc-section { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: #9ca3af; margin-top: 10px; margin-bottom: 4px; }
        .doc-toc-section:first-child { margin-top: 0; }

        .doc-section { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 28px 32px; margin-bottom: 24px; scroll-margin-top: 80px; }
        .doc-section h2 { font-size: 22px; font-weight: 700; color: #111827; margin: 0 0 16px; padding-bottom: 10px; border-bottom: 2px solid var(--theme-button-color, #ff6543); }
        .doc-section h3 { font-size: 17px; font-weight: 600; color: #1f2937; margin: 28px 0 10px; }
        .doc-section h4 { font-size: 15px; font-weight: 600; color: #374151; margin: 20px 0 8px; }
        .doc-section p { font-size: 14px; color: #374151; line-height: 1.7; margin: 0 0 12px; }
        .doc-section ul, .doc-section ol { font-size: 14px; color: #374151; line-height: 1.7; margin: 0 0 14px; padding-left: 24px; }
        .doc-section li { margin-bottom: 6px; }

        ol.steps { counter-reset: step; list-style: none; padding-left: 0; }
        ol.steps > li { counter-increment: step; position: relative; padding-left: 44px; margin-bottom: 14px; min-height: 30px; }
        ol.steps > li::before { content: counter(step); position: absolute; left: 0; top: 0; width: 28px; height: 28px; background: var(--theme-button-color, #ff6543); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; }

        .callout { padding: 14px 18px; border-radius: 8px; margin: 14px 0; font-size: 13px; line-height: 1.6; }
        .callout-info { background: #eff6ff; border-left: 4px solid #3b82f6; }
        .callout-success { background: #f0fdf4; border-left: 4px solid #22c55e; }
        .callout-warning { background: #fffbeb; border-left: 4px solid #f59e0b; }
        .callout-danger { background: #fef2f2; border-left: 4px solid #ef4444; }

        table.doc-table { width: 100%; border-collapse: collapse; margin: 12px 0 18px; font-size: 13px; }
        table.doc-table th { background: #1f2937; color: white; padding: 10px 14px; text-align: left; font-weight: 500; }
        table.doc-table td { padding: 9px 14px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        table.doc-table tr:nth-child(even) { background: #f9fafb; }
        table.doc-table code { background: #e5e7eb; padding: 1px 5px; border-radius: 3px; font-size: 12px; }

        .field-label { display: inline-block; background: #e0f2fe; color: #0369a1; padding: 1px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .btn-label { display: inline-block; background: #dcfce7; color: #15803d; padding: 1px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .menu-label { display: inline-block; background: #fef3c7; color: #92400e; padding: 1px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .status-label { display: inline-block; background: #f3e8ff; color: #7c3aed; padding: 1px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }

        .example-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px 18px; margin: 12px 0; font-size: 13px; }
        .example-box strong { color: #15803d; }

        .btn-doc { display: inline-flex; align-items: center; gap: 8px; padding: 8px 20px; background: var(--theme-button-color, #ff6543); color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; transition: opacity 0.2s; text-decoration: none; }
        .btn-doc:hover { opacity: 0.9; color: white; }

        /* Screenshot figures */
        figure.doc-figure { margin: 18px 0; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; background: #fbfcfd; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        figure.doc-figure img { display: block; width: 100%; height: auto; border-bottom: 1px solid #eef0f2; }
        figure.doc-figure figcaption { font-size: 12px; color: #6b7280; padding: 8px 14px; line-height: 1.5; }
        figure.doc-figure figcaption strong { color: #374151; }
        figure.doc-figure.narrow { max-width: 640px; }

        /* "New in <version>" badge */
        .new-badge { display: inline-block; vertical-align: middle; background: var(--theme-button-color, #ff6543); color: #fff; font-size: 10px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; padding: 2px 7px; border-radius: 10px; margin-left: 8px; }

        /* Doc-wide search bar — sticky so it stays visible while scrolling */
        .doc-search-wrap { position: sticky; top: 0; z-index: 40; background: #f9fafb; padding: 10px 0 6px; margin: 0 0 14px; }
        .doc-search-inner { position: relative; }
        .doc-search-input { width: 100%; padding: 11px 40px 11px 42px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box; font-family: inherit; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.07); }
        .doc-search-input:focus { outline: none; border-color: var(--theme-button-color, #ff6543); box-shadow: 0 0 0 3px rgba(255,101,67,0.12); }
        .doc-search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 15px; opacity: 0.45; pointer-events: none; }
        .doc-search-clear { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: #e5e7eb; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 13px; line-height: 22px; text-align: center; cursor: pointer; color: #6b7280; display: none; }
        .doc-search-clear:hover { background: #d1d5db; }
        .doc-search-status { font-size: 12px; color: #9ca3af; margin: 2px 0 10px 2px; }
        .doc-search-status mark { background: #fef08a; border-radius: 2px; padding: 0 2px; color: #111; font-weight: 600; }
        .doc-no-results { display: none; padding: 24px; text-align: center; color: #9ca3af; font-size: 14px; font-style: italic; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 24px; }
        /* Sidebar search mirror */
        .doc-sidebar-search { padding: 10px 12px 12px; border-bottom: 1px solid #e5e7eb; margin-bottom: 8px; }
        .doc-sidebar-search input { width: 100%; padding: 7px 10px 7px 30px; font-size: 12px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; font-family: inherit; background: #fff; }
        .doc-sidebar-search input:focus { outline: none; border-color: var(--theme-button-color, #ff6543); }
        .doc-sidebar-search-wrap { position: relative; }
        .doc-sidebar-search-icon { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); font-size: 12px; opacity: 0.4; pointer-events: none; }

        /* FAQ search + accordion */
        .faq-search-wrap { position: relative; margin: 6px 0 18px; }
        .faq-search { width: 100%; padding: 12px 16px 12px 40px; font-size: 14px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box; font-family: inherit; }
        .faq-search:focus { outline: none; border-color: var(--theme-button-color, #ff6543); box-shadow: 0 0 0 3px rgba(255,101,67,0.12); }
        .faq-search-wrap::before { content: "\1F50D"; position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 14px; opacity: 0.5; }
        .faq-count { font-size: 12px; color: #9ca3af; margin: 0 0 14px; }
        details.faq-item { border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 8px; background: #fff; overflow: hidden; }
        details.faq-item > summary { list-style: none; cursor: pointer; padding: 12px 16px; font-size: 14px; font-weight: 600; color: #1f2937; display: flex; align-items: center; gap: 8px; }
        details.faq-item > summary::-webkit-details-marker { display: none; }
        details.faq-item > summary::before { content: "+"; display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; flex-shrink: 0; background: #f3f4f6; border-radius: 4px; color: var(--theme-button-color, #ff6543); font-weight: 700; }
        details.faq-item[open] > summary::before { content: "\2212"; }
        details.faq-item[open] > summary { border-bottom: 1px solid #eef0f2; }
        details.faq-item .faq-body { padding: 12px 16px 16px; font-size: 13px; color: #374151; line-height: 1.7; }
        details.faq-item .faq-body p { font-size: 13px; margin: 0 0 10px; }
        .faq-tag { display: inline-block; background: #eef2ff; color: #4338ca; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 1px 7px; border-radius: 4px; margin-left: auto; }
        .faq-no-results { display: none; padding: 14px; color: #9ca3af; font-size: 13px; font-style: italic; }

        .doc-nav-bottom { display: flex; justify-content: space-between; margin-top: 16px; }
        .doc-nav-bottom a { color: #2563eb; text-decoration: none; font-size: 13px; }
        .doc-nav-bottom a:hover { text-decoration: underline; }

        /* Print-only elements (hidden on screen) */
        .print-cover, .print-intro, .print-toc { display: none; }

        /* Print Styles */
        @media print {
            .top-bar, .sidebar, .doc-toc, .btn-doc, .screen-only, .doc-sidebar-toc { display: none !important; }
            .doc-wrapper { display: block !important; max-width: 100% !important; }
            .main-layout { display: block !important; }
            .main-content { padding: 0 !important; background: #fff !important; }
            .doc-section { border: none; box-shadow: none; padding: 16px 0; }
            .doc-section h2 { break-after: avoid; }
            body { font-size: 11px; color: #1e293b; }
            figure.doc-figure { break-inside: avoid; box-shadow: none; max-width: 100%; }
            figure.doc-figure img { max-width: 100%; }
            .faq-search-wrap, .faq-count, .faq-no-results,
            .doc-search-wrap, .doc-search-status, .doc-no-results { display: none !important; }
            details.faq-item, details.faq-item .faq-body { display: block !important; }
            details.faq-item > summary::before, details.faq-item[open] > summary::before { content: "" !important; }

            /* Page setup & footer */
            @page {
                margin: 2cm 2cm 2.8cm 2cm;
                @bottom-left { content: "Fair TPRM & GRC Platform — v3.1.0"; font-size: 8px; color: #999; font-family: 'Roboto', sans-serif; }
                @bottom-right { content: "Page " counter(page) " of " counter(pages); font-size: 8px; color: #999; font-family: 'Roboto', sans-serif; }
            }

            /* === COVER PAGE === */
            .print-cover {
                display: flex !important;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                min-height: 90vh;
                text-align: center;
                page-break-after: always;
            }
            .print-cover .cover-logo { max-width: 300px; margin-bottom: 50px; }
            .print-cover .cover-rule { width: 120px; height: 3px; background: var(--theme-button-color, #ff6543); margin: 0 auto 30px; border-radius: 2px; }
            .print-cover h1 { font-size: 34px; font-weight: 700; color: #111; margin: 0 0 10px; letter-spacing: -0.5px; }
            .print-cover .cover-edition { font-size: 16px; color: #374151; font-weight: 400; margin-bottom: 6px; }
            .print-cover .cover-version { font-size: 13px; color: #6b7280; margin-bottom: 50px; }
            .print-cover .cover-rule-bottom { width: 60px; height: 2px; background: #d1d5db; margin: 0 auto 20px; }
            .print-cover .cover-meta { font-size: 11px; color: #9ca3af; line-height: 1.8; }
            .print-cover .cover-meta strong { color: #6b7280; }

            /* === INTRODUCTION PAGE === */
            .print-intro {
                display: block !important;
                page-break-after: always;
                padding: 20px 0;
            }
            .print-intro h2 { font-size: 22px; font-weight: 700; color: #111; margin: 0 0 18px; padding-bottom: 10px; border-bottom: 2px solid var(--theme-button-color, #ff6543); }
            .print-intro h3 { font-size: 15px; font-weight: 600; color: #1f2937; margin: 24px 0 8px; }
            .print-intro p { font-size: 12px; color: #374151; line-height: 1.7; margin: 0 0 10px; }
            .print-intro ul { font-size: 12px; color: #374151; line-height: 1.7; margin: 0 0 12px; padding-left: 20px; }
            .print-intro li { margin-bottom: 4px; }

            /* === TABLE OF CONTENTS (print overrides) === */
            .print-toc {
                border: none !important; border-radius: 0 !important;
                page-break-after: always;
                padding: 20px 0 !important;
            }
            .print-toc h2 {
                font-size: 22px !important; font-weight: 700; color: #111;
                margin: 0 0 24px !important; padding-bottom: 10px !important;
                border-bottom: 2px solid var(--theme-button-color, #ff6543) !important;
            }
            .toc-section-group { margin-bottom: 18px; }
            .toc-section-heading {
                font-size: 12px !important; font-weight: 700; color: #111;
                margin-bottom: 5px; padding: 3px 0;
                border-bottom: 1px solid #d1d5db;
            }
            a.toc-entry {
                padding: 2px 0 2px 16px !important;
                font-size: 11px !important; color: #1a56db !important;
            }
            a.toc-entry .toc-label { color: #1a56db !important; }
            a.toc-entry .toc-leader {
                display: block !important;
                flex: 1;
                border-bottom: 1px dotted #bbb;
                margin: 0 6px;
                min-width: 20px;
                position: relative;
                top: -3px;
            }
            a.toc-entry .toc-page {
                display: inline !important;
                white-space: nowrap;
                font-variant-numeric: tabular-nums;
                min-width: 20px;
                text-align: right;
                color: #1a56db;
            }

            /* Hide screen-only header in print */
            .doc-body > h1, .doc-body > .doc-subtitle, .doc-body > div:first-of-type { display: none !important; }
        }
    </style>
