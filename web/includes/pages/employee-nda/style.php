<?php // Employee NDA: styles (inside <head>). Page scope: $headerColor, $buttonColor. ?>
    <style nonce="<?php echo cspNonce(); ?>">
        :root { --hdr: <?php echo e($headerColor); ?>; --btn: <?php echo e($buttonColor); ?>; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f4f4f5; color: #1f2937; }
        .cp-head { background: var(--hdr); color: #fff; padding: 24px 16px; text-align: center; }
        .cp-head img { max-width: 220px; max-height: 76px; padding: 8px 14px; background: #fff; border-radius: 8px; }
        /* A company logo keeps its white plate in dark mode too; the default logo turns white there. */
        .cp-head img:not([src*="logo-default"]):not(.keep-colors) { background: #fff; }
        .cp-head h1 { margin: 10px 0 0; font-size: 20px; font-weight: 600; }
        .cp-wrap { max-width: 720px; margin: 0 auto; padding: 24px 16px 48px; }
        .cp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 22px 24px; margin-bottom: 16px; }
        .cp-card h2 { margin: 0 0 8px; font-size: 19px; }
        .cp-card h3 { margin: 0 0 8px; font-size: 16px; }
        .cp-card p { line-height: 1.6; font-size: 15px; margin: 0 0 12px; }
        .cp-sub { color: #6b7280; font-size: 14px; }
        .cp-small { color: #6b7280; font-size: 12px; }
        .cp-note { background: #f9fafb; border-left: 3px solid #d1d5db; padding: 10px 14px; margin: 0 0 14px; font-size: 14px; color: #374151; white-space: pre-wrap; }
        .cp-btn { display: inline-block; background: var(--btn); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; font-size: 15px; cursor: pointer; text-decoration: none; }
        .cp-btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
        .cp-btn:focus-visible { outline: 3px solid #1f2937; outline-offset: 2px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        input[type=text], select, textarea { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        input.cp-code { max-width: 200px; letter-spacing: 6px; font-size: 22px; text-align: center; }
        .cp-check { display: flex; gap: 8px; align-items: flex-start; font-weight: normal; font-size: 14px; }
        .cp-check input { margin-top: 3px; }
        .cp-msg { border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 14px; }
        .cp-ok { background: #dcfce7; color: #166534; }
        .cp-err { background: #fee2e2; color: #991b1b; }
        .cp-list { list-style: none; padding: 0; margin: 0; font-size: 14px; }
        .cp-list li { padding: 8px 0; border-top: 1px solid #f1f5f9; }
        .cp-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
        .cp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
        input[type=email] { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        .cp-steps { display: flex; flex-wrap: wrap; gap: 6px 18px; list-style: none; padding: 0; margin: 0 0 16px; font-size: 14px; color: #6b7280; }
        .cp-steps [aria-current] { color: #1f2937; font-weight: 600; }
        .cp-doc { max-height: 60vh; overflow: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 18px; margin: 12px 0; }
        .cp-doc p { font-size: 15px; }
        details.cp-more { border-top: 1px solid #e5e7eb; padding: 10px 0; }
        details.cp-more summary { cursor: pointer; font-size: 15px; }
        fieldset { border: 0; padding: 0; margin: 14px 0 0; }
        legend { font-weight: 600; padding: 0; }
        .cp-talk { border-left: 3px solid #d1d5db; padding: 4px 12px; margin: 10px 0; font-size: 14px; white-space: pre-wrap; }
        .cp-talk.them { border-left-color: var(--btn); }
        .cp-doc .n { color: #6b7280; font-size: 12px; margin-right: 6px; }
    </style>
