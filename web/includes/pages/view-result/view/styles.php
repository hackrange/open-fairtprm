<?php /*
   view-result.php: Styles of the analysis itself; the page frame is in includes/partials/fair-page-styles.php.
*/ ?>
    <style>
        .result-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; }
        .result-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .page-title { font-size: 18px; font-weight: 600; color: #333; margin: 0 0 5px; }
        .result-vendor { color: #666; font-size: 14px; margin: 0; }
        .result-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px 24px; margin-bottom: 20px; }
        .result-card h2 { font-size: 16px; font-weight: 600; color: #333; margin: 0 0 12px; }
        .result-card h3 { font-size: 14px; font-weight: 600; color: #333; margin: 18px 0 6px; }
        .result-meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; font-size: 13px; color: #374151; }
        .result-figures { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; }
        .result-figure { border: 1px solid #e5e7eb; border-left: 3px solid var(--theme-button-color); border-radius: 6px; padding: 12px 14px; }
        .figure-value { font-size: 18px; font-weight: 600; color: #333; margin: 2px 0 4px; }
        .field-row { display: grid; grid-template-columns: 240px 1fr; gap: 16px; padding: 10px 0; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .field-row:last-child { border-bottom: none; }
        .field-label { color: #6b7280; font-size: 13px; font-weight: 500; }
        .field-value { color: #374151; white-space: pre-wrap; overflow-wrap: anywhere; }
        .field-note { color: #6b7280; font-size: 12px; line-height: 1.6; margin: 0; }
        .result-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 6px; padding: 10px 14px; margin: 16px 0 0; font-size: 13px; }
        .version-banner { margin: 0 0 20px; }
        .version-table { width: 100%; border-collapse: collapse; font-size: 13px; color: #374151; }
        .version-table th, .version-table td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e5e7eb; }
        .version-table th { color: #6b7280; font-weight: 500; }
        .version-scroll { overflow-x: auto; }
        .factor-list { margin: 0 0 6px; padding-left: 18px; font-size: 13px; color: #374151; line-height: 1.7; }
        @media (max-width: 700px) { .field-row { grid-template-columns: 1fr; gap: 4px; } }
        @media print {
            .no-print, .sidebar { display: none !important; }
            .main-content { padding: 0; background: #fff; }
            .result-card { break-inside: avoid; }
        }
    </style>
