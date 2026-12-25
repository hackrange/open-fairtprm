<?php /*
   fair-scenarios.php: Styles of its own; the rest comes from the FAIR dashboard.
*/ ?>
    <style>
        .fs-pad { padding: 20px 24px; }
        .fs-pad h2 { font-size: 16px; font-weight: 600; color: #1f2937; margin: 0 0 12px; }
        .fs-pad h3 { font-size: 14px; font-weight: 600; color: #1f2937; margin: 18px 0 8px; }
        .fs-figures { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; }
        .fs-figure strong { display: block; font-size: 22px; font-weight: 600; color: #1f2937; line-height: 1.3; overflow-wrap: anywhere; }
        .fs-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px 18px; align-items: start; }
        .fs-grid .fs-wide { grid-column: 1 / -1; }
        .fs-field label, .fs-field legend { display: block; font-size: 13px; font-weight: 500; color: #374151; margin: 0 0 4px; }
        .fs-field input, .fs-field select, .fs-field textarea { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; background: #fff; color: #1f2937; }
        .fs-field input[type=checkbox], .fs-field input[type=radio] { width: auto; margin-right: 6px; }
        .fs-field .fd-note { margin-top: 4px; }
        .fs-radio { display: flex; flex-direction: column; gap: 8px; border: 0; margin: 0; padding: 0; }
        .fs-radio label { font-weight: 400; }
        .fs-row { border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 12px; padding: 14px 16px; }
        .fs-kv { border-collapse: collapse; font-size: 14px; width: 100%; }
        .fs-kv th { color: #6b7280; font-weight: 500; padding: 6px 16px 6px 0; text-align: left; vertical-align: top; width: 220px; }
        .fs-kv td { color: #1f2937; padding: 6px 0; }
        .fs-warn { background: #fef3c7; border-radius: 6px; color: #92400e; font-size: 13px; margin: 14px 0 0; padding: 10px 14px; }
        .fs-inline { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
        .fs-inline .fs-field { min-width: 150px; }
        .status-approved { background: #dcfce7; color: #166534; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .status-replaced { background: #f3f4f6; color: #4b5563; }
        .alert ul { margin: 6px 0 0; padding-left: 20px; }
        [hidden] { display: none !important; }
    </style>
