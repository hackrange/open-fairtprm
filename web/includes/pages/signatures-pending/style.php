<?php // Pending Signatures: styles (inside <head>). ?>
    <style>
        @font-face { font-family: "FairSign"; src: url("app/fonts/dancing-script/DancingScript.ttf") format("truetype"); font-display: swap; }
        .sa-page > * { max-width: 1100px; }
        .clm-btn { background: var(--theme-button-color); color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font: inherit; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; }
        .clm-btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .clm-btn-sm { padding: 4px 10px; font-size: 12px; }
        .clm-banner { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; border: 1px solid; }
        .clm-banner-ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .clm-banner-err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .sa-intro, .sa-muted { color: #6b7280; font-size: 13px; }
        .sa-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px 18px; margin: 0 0 16px; }
        .sa-card h2 { font-size: 16px; margin: 0 0 8px; display: flex; align-items: center; gap: 8px; }
        .sa-count { display: inline-block; min-width: 22px; padding: 1px 8px; border-radius: 999px; background: #e0e7ff; color: #3730a3; font-size: 12px; text-align: center; }
        .sa-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .sa-table th, .sa-table td { text-align: left; padding: 8px; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .sa-table th { color: #6b7280; font-weight: 500; font-size: 12px; }
        .sa-table tr.sa-current td { background: #f5f7ff; }
        .sa-signers { list-style: none; padding: 0; margin: 8px 0; font-size: 13px; }
        .sa-signers li { padding: 3px 0; } .sa-signers li.me { font-weight: 600; }
        .sa-msg { border-left: 3px solid #d1d5db; margin: 8px 0; padding: 4px 10px; color: #374151; font-size: 13px; }
        .sa-form label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        .sa-form input[type=text], .sa-form input[type=password], .sa-form input:not([type]), .sa-form textarea { width: 100%; max-width: 420px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; box-sizing: border-box; }
        .sa-form select, .sa-form input[type=date], .sa-form input[type=datetime-local], .sa-form input[type=file] { max-width: 420px; padding: 7px 9px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; font-size: 13px; background: #fff; color: #111827; box-sizing: border-box; }
        .sa-form p { margin: 10px 0 0; }
        .sa-form label.sa-check { font-weight: normal; display: flex; gap: 8px; align-items: flex-start; }
        .sa-auth { display: flex; gap: 12px; flex-wrap: wrap; }
        .sa-consent { font-size: 12px; color: #374151; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px 10px; margin: 10px 0; }
        .sa-sigbox { border: 1px solid #e5e7eb; border-radius: 8px; padding: 8px; background: #fff; max-width: 420px; margin: 8px 0; }
        .sa-sigbox img { max-width: 100%; max-height: 90px; display: block; }
        .sa-decline { margin-top: 14px; font-size: 13px; } .sa-decline summary { cursor: pointer; color: #6b7280; }
        .cp-sigkind { border: 0; padding: 0; margin: 14px 0 6px; display: flex; gap: 16px; flex-wrap: wrap; }
        .cp-sigkind legend { font-weight: 600; margin-bottom: 4px; padding: 0; font-size: 13px; }
        .cp-sigkind label { font-weight: normal !important; display: inline-flex !important; gap: 6px; margin: 0 !important; }
        .cp-k { display: none; margin-top: 6px; }
        #signForm:has(#k_typed:checked) .cp-k-typed, #signForm:has(#k_drawn:checked) .cp-k-drawn, #signForm:has(#k_uploaded:checked) .cp-k-uploaded { display: block; }
        .cp-sig-preview { font-family: "FairSign", cursive; font-size: 34px; color: #142878; border-bottom: 1px solid #94a3b8; padding: 4px 6px; min-height: 52px; overflow: hidden; white-space: nowrap; max-width: 420px; }
        .cp-pad { width: 100%; max-width: 600px; height: 180px; border: 1px dashed #94a3b8; border-radius: 6px; background: #fff; touch-action: none; cursor: crosshair; display: block; }
        .cp-small { color: #6b7280; font-size: 12px; } .cp-err { color: #b91c1c; }
        .cp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .cp-btn { display: inline-block; border-radius: 6px; padding: 6px 12px; font: inherit; font-size: 13px; cursor: pointer; }
        .cp-btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
    </style>
