<?php // Legal contract page: styles (inside <head>). ?>
    <style>
        .clm-back { font-size:13px; color:#6b7280; text-decoration:none; }
        .clm-propose { display:none; margin-top:8px; }
        .clm-propose textarea { width:100%; box-sizing:border-box; font:inherit; font-size:13px; }
        .clm-rev:has(input[value="propose"]:checked) .clm-propose { display:block; }
        .clm-card { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:16px 20px; margin-bottom:20px; }
        .clm-card h2 { font-size:16px; font-weight:600; color:#333; margin:0 0 12px; }
        .clm-card :where(textarea, select, input:not([type=checkbox], [type=radio], [type=file], [type=hidden])) { padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font:inherit; font-size:13px; }
        .clm-card :where(form > label[for]) { display:block; font-size:12px; font-weight:600; color:#555; margin:8px 0 4px; }
        .clm-table { font-size:13px; border-collapse:collapse; }
        .clm-table th { font-size:12px; font-weight:600; color:#6b7280; text-align:left; vertical-align:top; padding:5px 24px 5px 0; white-space:nowrap; }
        .clm-table td { padding:5px 0; vertical-align:top; overflow-wrap:anywhere; }
        .clm-meta { display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:10px 20px; font-size:13px; }
        .clm-meta dt { color:#6b7280; font-weight:500; font-size:12px; }
        .clm-meta dd { margin:2px 0 0; color:#111827; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-st-intake, .clm-st-drafting { background:#e0f2fe; color:#075985; }
        .clm-st-legal_review, .clm-st-negotiation, .clm-st-approval { background:#ede9fe; color:#5b21b6; }
        .clm-st-ready_for_signature { background:#fef3c7; color:#92400e; }
        .clm-st-executed { background:#dcfce7; color:#166534; }
        .clm-st-expired, .clm-st-terminated { background:#f3f4f6; color:#6b7280; }
<?php require __DIR__ . '/timeline-style.php'; ?>
        .clm-next { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 10px; margin:0 0 12px; padding:10px 14px; border-left:4px solid #0f766e; border-radius:6px; background:#f0fdfa; font-size:14px; color:#134e4a; }
        .clm-next a { margin-left:auto; font-weight:600; color:#0f766e; }
        .clm-next-wait { border-left-color:#94a3b8; background:#f8fafc; color:#334155; }
        .clm-next-wait a { color:#334155; }
        .clm-tabs { position:sticky; top:0; z-index:40; display:flex; gap:4px; overflow-x:auto; background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:6px; margin:0 0 16px; }
        .clm-tabs[hidden], .clm-tabs button[hidden], .clm-tab-off { display:none; }
        .clm-tabs button { flex:none; border:0; border-radius:6px; background:none; padding:8px 14px; font:inherit; font-size:13px; font-weight:600; color:#374151; cursor:pointer; white-space:nowrap; }
        .clm-tabs button:hover { background:#f3f4f6; }
        .clm-tabs button[aria-current] { background:#0f766e; color:#fff; }
        .clm-tabs button:focus-visible { outline:2px solid #0f766e; outline-offset:-2px; }
        .clm-tabs .clm-tab-all { margin-left:auto; font-weight:500; }
        .clm-tabbed [id] { scroll-margin-top:72px; }
        @media (min-width: 769px) { .main-content.clm-tabbed { overflow:visible; } } /* else the bar scrolls away with the page */
        @media print { .clm-tabs { display:none; } .clm-card.clm-tab-off { display:block; } }
        /* What the last action did stays in sight for a while: the page opens at the card it was about, not at the top. */
        #clmFlash { position:fixed; top:12px; left:0; right:0; width:fit-content; max-width:min(760px, calc(100vw - 32px)); margin:0 auto; box-sizing:border-box; z-index:2000; box-shadow:0 4px 16px rgba(0,0,0,.2); animation:clm-flash 0s 20s forwards; }
        @keyframes clm-flash { to { position:static; width:auto; max-width:none; margin:0 0 16px; box-shadow:none; } }
        .clm-warn { background:#fef2f2; color:#991b1b; }
        #p_email { scroll-margin-top:200px; } /* the Send to vendor buttons lead here: keep the card's title in sight */
        .clm-sign-side th { background:#f3f4f6; color:#111827; font-size:13px; font-weight:600; text-align:left; text-transform:none; letter-spacing:0; }
        .clm-sign-side .clm-btn { margin-left:12px; padding:4px 10px; font-size:12px; }
        .clm-ap { width:min(640px, calc(100vw - 32px)); max-height:85vh; box-sizing:border-box; border:0; border-radius:10px; padding:20px 24px; background:#fff; color:#111827; box-shadow:0 20px 50px rgba(0,0,0,.3); }
        .clm-ap[open] { display:flex; flex-direction:column; }
        .clm-ap::backdrop { background:rgba(17,24,39,.5); }
        .clm-ap h2 { font-size:16px; font-weight:600; margin:0 0 10px; }
        .clm-ap-top { display:flex; gap:12px; align-items:center; }
        .clm-ap progress { flex:1; height:8px; }
        .clm-ap-lines { list-style:none; margin:12px 0; padding:0; overflow:auto; font-size:13px; }
        .clm-ap-lines li { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:6px 4px; border-bottom:1px solid #f3f4f6; }
        .clm-ap-lines li[data-state="wait"] { color:#6b7280; }
        .clm-ap-lines li[data-state="run"] { font-weight:600; }
        .clm-ap-lines li[data-state="run"] .clm-pill { background:#dbeafe; color:#1e40af; }
        .clm-ap-lines li[data-state="fail"] .clm-pill { background:#fef2f2; color:#991b1b; }
        .clm-good { background:#dcfce7; color:#166534; }
        .clm-banner { padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border:1px solid; }
        .clm-banner-lock { background:#f5f3ff; border-color:#ddd6fe; color:#4c1d95; }
        .clm-banner-sign { background:#fffbeb; border-color:#fde68a; color:#78350f; }
        .clm-banner-ok { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
        .clm-banner-err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
        .clm-row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; }
        .clm-row label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-row input, .clm-row select, .clm-row textarea { padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px 18px; margin-top:10px; }
        .clm-grid label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-grid input, .clm-grid select, .clm-grid textarea { width:100%; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid input[type=file] { border:0; padding:4px 0; }
        input[type=file]::file-selector-button { font:inherit; font-size:13px; padding:6px 12px; margin-right:10px; border:1px solid #d1d5db; border-radius:6px; background:#fff; color:#374151; cursor:pointer; }
        .clm-grid .wide { grid-column: 1 / -1; }
        .clm-grid input[type=checkbox] { width:auto; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 14px; font-size:13px; cursor:pointer; text-decoration:none; display:inline-block; }
        .clm-btn:hover, .clm-btn:focus { color:#fff; } /* a link styled as a button: not the color links get */
        .clm-btn-outline { background:#fff; color:#374151; border:1px solid #d1d5db; }
        .clm-btn-outline:hover, .clm-btn-outline:focus { color:#374151; }
        .clm-sign-wrap { overflow-x:auto; }
        .clm-sign-rows th, .clm-sign-rows td { padding:6px; }
        .clm-sign-rows td input, .clm-sign-rows td select { width:100%; min-width:90px; box-sizing:border-box; }
        .clm-small { font-size:12px; color:#6b7280; }
        .clm-sd-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:8px 0; position:sticky; top:0; z-index:5; background:#fff; padding:6px 0; border-bottom:1px solid #e5e7eb; }
        .clm-tabbed .clm-sd-bar { top:54px; } /* below the tab bar, which stays at the top too */
        .clm-sd-palette { display:flex; flex-wrap:wrap; gap:6px; }
        .clm-sd-tool { border:1px dashed #6b7280; background:#f9fafb; border-radius:4px; padding:4px 10px; font-size:13px; cursor:grab; touch-action:none; user-select:none; }
        .clm-sd-tool:focus-visible, .clm-sd-field:focus-visible { outline:2px solid #2563eb; outline-offset:1px; }
        .clm-sd-pages { display:flex; flex-direction:column; align-items:center; gap:14px; background:#f3f4f6; padding:14px; max-height:80vh; overflow:auto; border-radius:6px; }
        .clm-sd-page { position:relative; width:100%; max-width:816px; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.25); }
        .clm-sd-page img { display:block; width:100%; height:auto; user-select:none; -webkit-user-drag:none; pointer-events:none; }
        .clm-sd-pageno { position:absolute; top:-12px; left:0; font-size:11px; color:#6b7280; }
        .clm-sd-field { position:absolute; box-sizing:border-box; border:2px solid var(--sd, #2563eb); background:color-mix(in srgb, var(--sd, #2563eb) 14%, transparent); border-radius:3px; font-size:11px; line-height:1.1; color:#111; cursor:move; touch-action:none; user-select:none; overflow:visible; }
        .clm-sd-field span { position:absolute; left:3px; top:1px; right:16px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; pointer-events:none; }
        .clm-sd-field.over { outline:2px dashed #b91c1c; outline-offset:1px; }
        .clm-sd-field.sel { box-shadow:0 0 0 2px #fff, 0 0 0 4px var(--sd, #2563eb); z-index:3; }
        .clm-sd-x { position:absolute; top:-9px; right:-9px; width:18px; height:18px; border-radius:50%; border:0; background:#111; color:#fff; font-size:12px; line-height:18px; padding:0; cursor:pointer; display:none; }
        .clm-sd-field.sel .clm-sd-x, .clm-sd-field:hover .clm-sd-x { display:block; }
        .clm-sd-rz { position:absolute; right:-5px; bottom:-5px; width:10px; height:10px; background:var(--sd, #2563eb); border:1px solid #fff; cursor:nwse-resize; touch-action:none; }
        .clm-sd-tag { position:absolute; box-sizing:border-box; border:1px dashed #9ca3af; background:rgba(156,163,175,.15); pointer-events:none; }
        .clm-sd-swatch { display:inline-block; width:14px; height:10px; vertical-align:middle; }
        .clm-sd-tagsw { border:1px dashed #9ca3af; background:rgba(156,163,175,.15); }
        .clm-sd-ghost { position:fixed; z-index:1000; pointer-events:none; border:2px dashed #2563eb; background:rgba(37,99,235,.12); font-size:11px; padding:2px 4px; border-radius:3px; }
        .clm-sd-save { margin-top:10px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .vendor-table td { font-size:13px; vertical-align:top; }
        .vendor-table td a { color:#1d4ed8; text-decoration:none; }
        .clm-review { border-top:1px solid #f3f4f6; padding:10px 0; }
        .clm-review summary { cursor:pointer; font-weight:600; font-size:13px; color:#333; }
        .clm-review h3 { font-size:13px; font-weight:600; margin:12px 0 6px; color:#374151; }
        #aiReview h3 { font-size:14px; font-weight:600; color:#374151; }
        .clm-ask-item { border-top:1px solid #eef0f3; padding:12px 0; }
        .clm-ask-old { opacity:.75; }
        .clm-nt-void td { opacity:.6; }
        .clm-nt-voidf > summary { cursor:pointer; }
        .clm-ask-fold > summary { cursor:pointer; margin-top:4px; }
        .clm-vr-progress { margin:4px 0 8px; font-weight:600; }
        .clm-vr-group { margin:8px 0; border:1px solid #eef0f3; border-radius:8px; padding:4px 10px; }
        .clm-vr-group > summary { cursor:pointer; font-weight:600; padding:6px 0; }
        .clm-vr-group[data-phase="done"] > summary { color:#5b6472; }
        .clm-vr-draft { margin-top:6px; }
        .clm-vr-draft .clm-small { margin-top:2px; }
        .clm-vr-more { margin:4px 0 6px; }
        .clm-vr-more > summary { cursor:pointer; }
        .clm-vr-analysis { margin:4px 0; }
        .clm-ask-q div { margin-top:4px; }
        .clm-ask-a { margin:8px 0 0 16px; padding-left:12px; border-left:3px solid #2e9e9b; }
        .clm-ask-text { margin:6px 0; line-height:1.5; }
        .clm-basis-found { background:#dcfce7; color:#166534; }
        .clm-basis-partial { background:#fef3c7; color:#92400e; }
        .clm-basis-not_found { background:#f3f4f6; color:#374151; }
        .clm-rn-tiles { display:grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-top:10px; }
        .clm-rn-tile { border:1px solid #e5e7eb; border-radius:10px; padding:12px 14px; background:#fff; position:relative; overflow:hidden; }
        .clm-rn-tile::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:#d1d5db; }
        .clm-rn-tile.lvl-overdue::before { background:#dc2626; } .clm-rn-tile.lvl-urgent::before { background:#ea580c; }
        .clm-rn-tile.lvl-soon::before { background:#d97706; } .clm-rn-tile.lvl-later::before { background:#16a34a; }
        .clm-rn-tile .k { font-size:12px; color:#6b7280; font-weight:500; }
        .clm-rn-tile .v { font-size:18px; font-weight:600; color:#111827; margin-top:4px; }
        .clm-rn-tile .s { font-size:12px; color:#6b7280; margin-top:2px; }
        .clm-rn-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:600; background:#f3f4f6; color:#374151; white-space:nowrap; }
        .clm-rn-pill.lvl-overdue { background:#fee2e2; color:#991b1b; } .clm-rn-pill.lvl-urgent { background:#ffedd5; color:#9a3412; }
        .clm-rn-pill.lvl-soon { background:#fef3c7; color:#92400e; } .clm-rn-pill.lvl-later { background:#dcfce7; color:#166534; }
        .clm-rn-dec { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-top:8px; }
        .clm-rn-dec label.opt { display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:13px; cursor:pointer; background:#fff; }
        .clm-rn-dec label.opt:has(input:checked) { border-color:#2563eb; background:#eff6ff; color:#1e3a8a; }
        .clm-rn-rel { list-style:none; margin:6px 0 0; padding:0; font-size:13px; }
        .clm-rn-rel li { padding:6px 0; border-top:1px solid #f3f4f6; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .clm-chip { display:inline-block; margin:4px 6px 0 0; padding:4px 10px; border:1px solid #d1d5db; border-radius:14px; background:#fff; font-size:12px; color:#374151; cursor:pointer; text-align:left; }
        .clm-chip:hover { background:#f3f4f6; }
        .clm-sug { border:1px solid #e5e7eb; border-radius:6px; padding:8px 10px; margin:6px 0; }
        .clm-sug-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin:4px 0; }
        .clm-sug-before { background:#fef2f2; padding:6px 8px; border-radius:4px; text-decoration:line-through; text-decoration-color:#dc2626; }
        .clm-sug-after { background:#f0fdf4; padding:6px 8px; border-radius:4px; }
        .clm-sug-na { color:#92400e; }
        .clm-restore summary { cursor:pointer; color:#2e9e9b; margin-top:6px; }
        .clm-restore-form { margin-top:6px; }
        .clm-btn-sm { padding:4px 10px; font-size:12px; }
        .clm-cmt { border-left:3px solid #d1d5db; padding:6px 10px; margin:8px 0; }
        .clm-cmt-internal { border-left-color:#f59e0b; background:#fffbeb; }
        .clm-cmt-shared { border-left-color:#22c55e; }
        .clm-vis-form { margin-top:4px; }
        .clm-rev label, .clm-silent label { font-size:13px; }
        .clm-change { border-left:3px solid #fca5a5; background:#fff7f7; padding:8px 10px; margin:6px 0; font-size:13px; }
        .clm-change .ctx { color:#9ca3af; font-size:12px; margin-bottom:4px; }
        .clm-hidden { border-left:3px solid #f59e0b; background:#fffbeb; padding:8px 10px; margin:6px 0; font-size:13px; }
        ins { background:#dcfce7; color:#14532d; text-decoration:underline; }
        del { background:#fee2e2; color:#7f1d1d; text-decoration:line-through; }
        .clm-redline p { margin:0 0 8px; font-size:13px; line-height:1.5; }
        .clm-redline p.clm-p-add { border-left:3px solid #22c55e; padding-left:8px; }
        .clm-redline p.clm-p-del { border-left:3px solid #ef4444; padding-left:8px; }
        .clm-redline p.clm-p-same { color:#6b7280; }
        .clm-chain-ok { color:#166534; font-weight:600; }
        .clm-chain-bad { color:#991b1b; font-weight:600; }
        .clm-mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size:12px; }
        .clm-ai-meets { background:#dcfce7; color:#166534; }
        .clm-ai-fallback { background:#e0f2fe; color:#075985; }
        .clm-ai-deviates { background:#fee2e2; color:#991b1b; }
        .clm-ai-missing { background:#fef3c7; color:#92400e; }
        .clm-ai-not_applicable, .clm-ai-not_reviewed, .clm-ai-not_checked { background:#f3f4f6; color:#4b5563; }
        .clm-ai-added { background:#ede9fe; color:#5b21b6; }
        .clm-m365 { margin-top:14px; padding:12px 14px; border:1px solid #dbeafe; background:#f8fbff; border-radius:8px; }
        .clm-m365 a.clm-btn { display:inline-block; text-decoration:none; }
        .clm-m365 .clm-warn { color:#b45309; }
        .clm-vr-add { margin-top:8px; }
        .clm-vr-add > summary { display:inline-block; cursor:pointer; list-style:none; }
        .clm-vr-add > summary::-webkit-details-marker { display:none; }
        .clm-vr-add-form { margin-top:8px; padding:10px; border:1px solid #e5e7eb; border-radius:8px; background:#fafafa; }
        .clm-vr-add-form textarea, .clm-vr-add-form select { width:100%; box-sizing:border-box; margin:4px 0 8px; font-size:13px; }
        .clm-vr-add-form label { display:block; font-size:13px; }
        .clm-vb { margin:6px 0 14px; } .clm-vb h4 { margin:0; font-size:14px; } .clm-vb-tools { display:flex; gap:8px; flex-wrap:wrap; margin:6px 0; } .clm-vb-tools[hidden] { display:none; }
        .clm-vb-list { display:grid; grid-template-columns:repeat(auto-fill, minmax(270px, 1fr)); gap:4px 14px; margin:8px 0 12px; }
        .clm-vb-opts { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:10px 18px; }
        .clm-vb-go { display:flex; gap:10px; flex-wrap:wrap; margin-top:8px; } .clm-vb-go button:disabled { opacity:.5; cursor:not-allowed; }
        .clm-vr-add-form:not(:has([data-instruction]:checked)) [data-vr-instruction] { display:none; }
        .clm-vr-add-form:has([data-instruction]:checked) [data-vr-insert] { display:none; }
        .clm-fair { margin:10px 0; padding:10px 14px; border:1px solid #e5e7eb; border-radius:8px; }
        .clm-fair-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px 20px; margin:0; }
        .clm-fair-grid dt { font-size:13px; color:#4b5563; }
        .clm-fair-grid dd { margin:0; font-size:20px; font-weight:600; font-variant-numeric:tabular-nums; }
        .clm-fair-grid p { margin:2px 0 0; }
        .clm-fair-low { margin:8px 0 0; font-size:13px; font-weight:600; color:#92400e; }
        .clm-vr-factors { list-style:none; padding:0; margin:8px 0 4px; display:flex; flex-wrap:wrap; gap:8px; }
        .clm-vr-factors li { border:1px solid #fde68a; background:#fffbeb; border-radius:8px; padding:6px 10px; font-size:13px; max-width:100%; }
        .clm-vr-factors li .clm-small { display:block; }
        .clm-vr-factors details { margin-top:4px; }
        .clm-vr-gap td:first-child { border-left:3px solid #ef4444; }
        .clm-rb { border-top:1px solid #e5e7eb; padding-top:10px; margin-top:10px; }
        .clm-rb h3 { margin:0 0 4px; font-size:14px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .clm-rb-ok { background:#d1fae5; color:#065f46; }
        .clm-rb-todo { background:#fef3c7; color:#92400e; }
        .clm-rb-steps { margin:0; padding-left:0; list-style:none; }
        .clm-rb-steps > li { position:relative; padding:6px 0 6px 28px; border-bottom:1px dashed #e5e7eb; }
        .clm-rb-steps > li:last-child { border-bottom:0; }
        .clm-rb-mark { position:absolute; left:0; top:6px; width:20px; height:20px; border-radius:50%; text-align:center; line-height:20px; font-size:12px; font-weight:700; background:#e5e7eb; color:#374151; }
        .clm-rb-steps > li[data-state="done"] .clm-rb-mark { background:#10b981; color:#ffffff; }
        .clm-rb-steps > li[data-state="wait"] .clm-rb-mark { background:#f59e0b; color:#ffffff; }
        .clm-rb-steps > li[data-state="todo"] .clm-rb-mark { background:#ffffff; border:2px solid #f59e0b; line-height:16px; color:#b45309; }
        .clm-rb-clauses { margin:4px 0 0; padding-left:18px; font-size:13px; }
        .clm-sr { position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0 0 0 0); white-space:nowrap; }
        .clm-vr-pos { font-size:12px; color:#4b5563; margin-top:6px; }
        .clm-risk-high { background:#fee2e2; color:#991b1b; }
        .clm-ap-approved { background:#d1fae5; color:#065f46; }
        .clm-ap-rejected { background:#fee2e2; color:#991b1b; }
        .clm-ap-open { background:#fef3c7; color:#78350f; }
        .clm-risk-medium { background:#fef3c7; color:#92400e; }
        .clm-risk-low { background:#f3f4f6; color:#4b5563; }
        .clm-quote { border-left:3px solid #cbd5e1; padding:4px 10px; margin:6px 0; color:#334155; font-size:13px; }
        .clm-quote-bad { border-left-color:#f59e0b; background:#fffbeb; }
        .clm-sl-table { margin-top: 6px; border-collapse: collapse; } .clm-sl-table th, .clm-sl-table td { padding: 3px 18px 3px 0; text-align: left; } .clm-sl-table th { font-size: 12px; font-weight: 500; color: #6b7280; }
        .clm-ai-table td { vertical-align:top; font-size:13px; }
        .clm-ai-list { list-style:none; padding:0; margin:0; }
        .clm-ai-list > li { border-top:1px solid #f3f4f6; padding:10px 0; font-size:13px; }
        .clm-ai-summary { font-size:14px; line-height:1.55; background:#f8fafc; border-radius:6px; padding:10px 14px; }
    </style>
