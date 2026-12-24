<?php /*
   download-pdf.php: The report sheet, on screen and printed; the page frame is in includes/partials/fair-page-styles.php.
*/ ?>
    <style>
        .rp-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; max-width: 860px; margin: 0 auto 16px; }
        .rp-back { color: #4b5563; font-size: 14px; text-decoration: none; }
        .rp-back:hover { color: #1f2937; text-decoration: underline; }
        .rp-bar form { margin: 0; }
        .rp-message { max-width: 860px; margin: 0 auto 16px; padding: 12px 16px; border-radius: 6px; font-size: 14px; }
        .rp-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .rp-bad { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

        .rp-sheet { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 40px 48px; color: #374151; font-size: 14px; line-height: 1.55; }
        .rp-head { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding-bottom: 20px; margin-bottom: 28px; border-bottom: 1px solid #e5e7eb; }
        .rp-logo { max-width: 200px; max-height: 42px; object-fit: contain; }
        .rp-stamp { margin-left: auto; text-align: right; color: #6b7280; font-size: 12px; }
        .rp-sheet h1 { font-size: 26px; font-weight: 600; line-height: 1.25; letter-spacing: 0; color: #1f2937; margin: 0; overflow-wrap: anywhere; }
        .rp-sheet h2 { font-size: 15px; font-weight: 600; line-height: 1.4; letter-spacing: 0; color: #1f2937; margin: 30px 0 6px; }
        .rp-sub { color: #6b7280; margin: 4px 0 24px; }
        .rp-label { color: #6b7280; font-size: 13px; }
        .rp-note { color: #6b7280; font-size: 12px; }
        .rp-lead { display: grid; grid-template-columns: 1fr 1fr; background: #f9fafb; border-radius: 6px; padding: 20px 24px; gap: 24px; }
        .rp-big { font-size: 28px; font-weight: 600; line-height: 1.3; color: #1f2937; }
        .rp-big.risk-mark::before { width: 14px; height: 14px; border-radius: 3px; }

        .rp-table { width: 100%; border-collapse: collapse; }
        .rp-table th, .rp-table td { padding: 10px 0; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        .rp-table tr:last-child th, .rp-table tr:last-child td { border-bottom: 0; }
        .rp-table th { text-align: left; font-weight: 500; color: #374151; }
        .rp-table th span { display: block; font-weight: 400; font-size: 12px; color: #6b7280; }
        .rp-table td { text-align: right; font-variant-numeric: tabular-nums; color: #1f2937; white-space: nowrap; }
        .rp-scope { margin-top: 12px; }
        .rp-scope p { margin: 4px 0 0; white-space: pre-line; overflow-wrap: anywhere; }

        .rp-summary h3, .rp-summary h4, .rp-summary h5 { font-size: 14px; font-weight: 600; letter-spacing: 0; line-height: 1.4; color: #1f2937; margin: 16px 0 4px; }
        .rp-summary p { margin: 0 0 10px; }
        .rp-summary ul, .rp-summary ol { margin: 0 0 10px; padding-left: 20px; }
        .rp-summary li { display: list-item; margin-bottom: 4px; }
        .rp-summary ul li { list-style: disc; }
        .rp-hint { margin: 28px 0 0; color: #6b7280; font-size: 13px; }
        .rp-foot { margin-top: 36px; padding-top: 14px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 12px; }

        @media (max-width: 760px) { .main-content { padding: 20px 12px; } .rp-sheet { padding: 24px 20px; } .rp-lead { grid-template-columns: 1fr; } }

        @media print {
            @page { size: letter; margin: 0.7in; }
            .no-print, .sidebar, .mobile-nav-toggle { display: none !important; }
            body, .main-content { background: #fff !important; }
            .main-layout, .page { display: block !important; min-height: 0; }
            .main-content { padding: 0 !important; overflow: visible; }
            .rp-sheet { max-width: none; border: 0; border-radius: 0; padding: 0; }
            .rp-lead, .risk-mark::before { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .rp-lead, .rp-table tr { break-inside: avoid; }
            .rp-sheet h2 { break-after: avoid; }
        }
    </style>
