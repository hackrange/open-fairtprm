<?php /*
   vendor-detailed-summary.php: Report styles (screen and print). Included in place; runs in the page's scope.
*/ ?>
    <style>
        /* === Print Styles === */
        @media print {
            @page {
                size: letter;
                margin: 0.6in 0.5in 0.8in 0.5in;
                @bottom-center {
                    content: "Confidential — <?php echo e($vendor['vendor_name']); ?> — Page " counter(page) " of " counter(pages);
                    font-size: 7pt;
                    color: #9ca3af;
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                }
            }
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .page-break { page-break-after: always; }
            .avoid-break { page-break-inside: avoid; }
            .report-footer { display: none; }
            canvas { max-width: 100% !important; max-height: 250px !important; }
        }

        /* === Base === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 10pt;
            line-height: 1.5;
            color: #1f2937;
            background: #fff;
        }
        .container { max-width: 8.5in; margin: 0 auto; padding: 20px; }

        /* === Header === */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 3px solid <?php echo e($headerColor); ?>;
            margin-bottom: 16px;
        }
        .report-header .logo { width: 200px; height: 38px; object-fit: contain; }
        .report-header .report-info { text-align: right; }
        .report-header .report-info h1 { font-size: 18pt; color: #111827; margin-bottom: 2px; }
        .report-header .report-info .subtitle { font-size: 11pt; color: #4b5563; font-weight: 600; }
        .report-header .report-info p { font-size: 8pt; color: #9ca3af; margin-top: 2px; }

        /* === Section Headers === */
        .section-title {
            font-size: 13pt;
            font-weight: 700;
            color: #111827;
            border-bottom: 2px solid <?php echo e($headerColor); ?>;
            padding-bottom: 4px;
            margin: 18px 0 10px 0;
        }
        .section-title-sm {
            font-size: 11pt;
            font-weight: 700;
            color: #374151;
            margin: 14px 0 8px 0;
        }

        /* === Vendor Info Bar === */
        .vendor-bar {
            background: #111827;
            color: white;
            padding: 12px 18px;
            border-radius: 6px;
            margin-bottom: 16px;
            text-align: center;
        }
        .vendor-bar h2 { font-size: 16pt; margin-bottom: 2px; }
        .vendor-bar .sub { font-size: 9pt; opacity: 0.85; }

        /* === Info Grid === */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }
        .info-item { background: #f9fafb; padding: 8px 10px; border-radius: 4px; border-left: 3px solid <?php echo e($headerColor); ?>; }
        .info-item .label { font-size: 7pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; }
        .info-item .value { font-size: 10pt; font-weight: 600; color: #111827; }

        /* === Score Cards === */
        .score-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 16px; }
        .score-card {
            background: #f9fafb;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 14px;
            text-align: center;
        }
        .score-card .source { font-size: 8pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 6px; }
        .score-card .score-value { font-size: 24pt; font-weight: 800; color: #111827; }
        .score-card .grade {
            display: inline-block;
            font-size: 14pt;
            font-weight: 800;
            width: 36px; height: 36px;
            line-height: 36px;
            border-radius: 50%;
            color: white;
            margin-top: 4px;
        }
        .score-card .scored-date { font-size: 7pt; color: #9ca3af; margin-top: 4px; }

        /* === Charts === */
        .chart-container { margin-bottom: 16px; }
        .chart-container canvas { max-height: 260px; }
        .chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .chart-half { position: relative; }
        .chart-half canvas { max-height: 220px; width: 100% !important; height: auto !important; }

        /* === NIST Table === */
        table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px; }
        th, td { padding: 6px 8px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f3f4f6; font-weight: 700; color: #374151; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.3px; }
        td { color: #4b5563; }
        .severity-critical { color: #dc2626; font-weight: 700; }
        .severity-high { color: #ea580c; font-weight: 700; }
        .severity-medium { color: #d97706; font-weight: 600; }
        .severity-low { color: #2563eb; }
        .severity-info { color: #6b7280; }

        /* === Score Bar === */
        .score-bar {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .score-bar-fill {
            height: 10px;
            border-radius: 5px;
            background: <?php echo e($headerColor); ?>;
        }
        .score-bar-bg {
            flex: 1;
            height: 10px;
            border-radius: 5px;
            background: #e5e7eb;
            overflow: hidden;
        }

        /* === AI Section === */
        .ai-section {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 14px;
        }
        .ai-section h4 { font-size: 11pt; color: #1e293b; margin-bottom: 6px; }
        .ai-section p { margin-bottom: 8px; font-size: 9.5pt; color: #475569; }
        .ai-section ul { margin: 6px 0 8px 18px; }
        .ai-section li { margin-bottom: 3px; font-size: 9.5pt; color: #475569; }
        .ai-placeholder { color: #94a3b8; font-style: italic; font-size: 9pt; padding: 12px; text-align: center; }
        .ai-spinner { display: none; text-align: center; padding: 20px; color: #64748b; }
        .ai-spinner.active { display: block; }

        /* === FAIR Box === */
        .fair-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .fair-metric {
            background: #fff;
            padding: 10px 12px;
            border-radius: 4px;
            border-left: 4px solid <?php echo e($headerColor); ?>;
            border: 1px solid #e5e7eb;
        }
        .fair-metric .label { font-size: 7pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.3px; }
        .fair-metric .value { font-size: 13pt; font-weight: 700; color: #111827; }
        .fair-metric .desc { font-size: 7pt; color: #9ca3af; font-style: italic; }

        /* === Technology Pills === */
        .tech-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
        .tech-category { font-size: 8pt; font-weight: 700; color: #374151; text-transform: uppercase; margin-bottom: 3px; letter-spacing: 0.3px; }
        .tech-item { font-size: 8.5pt; color: #4b5563; padding: 2px 0; }

        /* === Buttons === */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 10pt;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: <?php echo e($headerColor); ?>; color: white; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-secondary { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
        .btn-secondary:hover { background: #e5e7eb; }
        .action-bar { display: flex; gap: 8px; margin-bottom: 16px; }

        /* === Footer === */
        .report-footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 2px solid #e5e7eb;
            font-size: 7pt;
            color: #9ca3af;
            text-align: center;
        }

        /* === Page Break === */
        .page-break { page-break-after: always; }
    </style>
