<?php /*
   vendor-assessment-view.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', sans-serif; background: #f9fafb; }

        /* Top header bar with assessment name and status badge */
        .header {
            background: white;
            border-bottom: 3px solid var(--theme-header-color);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header h1 { font-size: 20px; margin: 0; color: #333; }
        .header-meta { color: #666; font-size: 13px; }

        .container { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }

        /* Back link -- the escape hatch */
        .back-link {
            display: inline-flex; align-items: center; gap: 5px;
            color: var(--theme-header-color); text-decoration: none;
            font-size: 14px; margin-bottom: 20px;
        }
        .back-link:hover { text-decoration: underline; }

        /* Summary cards -- at-a-glance info about the assessment */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
        }
        .summary-card label {
            display: block;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .summary-card .value {
            font-size: 16px;
            font-weight: 500;
            color: #333;
        }

        /* Status badges -- color-coded for your viewing pleasure */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-in-progress { background: #dbeafe; color: #1e40af; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-expired { background: #fef2f2; color: #991b1b; }

        /* Progress bar in the summary cards */
        .progress-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 8px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 0.3s;
        }

        /* Section cards -- each one holds a group of questions and responses */
        .section-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .section-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .section-header h3 {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        .section-status {
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 12px;
        }
        .section-complete { background: #dcfce7; color: #166534; }
        .section-incomplete { background: #fef3c7; color: #92400e; }

        .section-body { padding: 20px; }

        /* Individual question/response pairs */
        .question-item {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        .question-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .question-text {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .question-text .required { color: #ef4444; }
        .response-value {
            background: #f9fafb;
            padding: 12px 15px;
            border-radius: 6px;
            color: #333;
            font-size: 14px;
        }
        .response-value.empty {
            color: #999;
            font-style: italic;
        }
        .response-file a {
            color: var(--theme-header-color);
            text-decoration: none;
        }
        .response-file a:hover { text-decoration: underline; }

        /* Special section for when the vendor uploaded an ISO certificate */
        .certificate-section {
            background: #f0fdf4;
            border: 2px solid #22c55e;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }
        .certificate-section h3 {
            color: #166534;
            margin: 0 0 10px 0;
        }
        .certificate-section a {
            color: #166534;
            font-weight: 500;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: var(--theme-header-color); color: white; }

        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start; }
            .summary-cards { grid-template-columns: 1fr 1fr; }
        }
        .pdf-report-btn { display:inline-block; padding:7px 14px; border:1px solid var(--theme-header-color); color: var(--theme-header-color); border-radius:6px; text-decoration:none; font-size:13px; font-weight:500; background:#fff; }
        .pdf-report-btn:hover { background:#f3f4f6; }
        .gap-flash { padding:10px 14px; border-radius:6px; margin:0 0 14px; font-size:14px; }
        .gap-flash-ok { background:#dcfce7; color:#166534; } .gap-flash-err { background:#fef2f2; color:#991b1b; }
        .gaps-card { border-left:4px solid #dc2626; }
        .gap-intro { margin:0 0 12px; color:#4b5563; font-size:13px; }
        .gap-item { border:1px solid #e5e7eb; border-radius:8px; padding:12px 14px; margin-bottom:10px; background:#fff; }
        .gap-top { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:6px; font-size:12px; }
        .gap-sev { font-weight:700; padding:2px 8px; border-radius:10px; }
        .gap-sev-high .gap-sev { background:#fef2f2; color:#991b1b; } .gap-sev-medium .gap-sev { background:#fef3c7; color:#92400e; } .gap-sev-low .gap-sev { background:#f3f4f6; color:#374151; }
        .gap-status { padding:2px 8px; border-radius:10px; background:#eef2ff; color:#3730a3; }
        .gap-status-resolved, .gap-status-not_applicable { background:#dcfce7; color:#166534; } .gap-status-accepted { background:#f3f4f6; color:#374151; }
        .gap-section { color:#6b7280; }
        .gap-answer, .gap-expected { font-size:13px; margin-top:4px; } .gap-expected { color:#166534; }
        .gap-guidance { font-size:13px; color:#374151; background:#f9fafb; border-left:3px solid #9ca3af; padding:6px 10px; margin-top:6px; }
        .gap-note { font-size:13px; margin-top:6px; color:#1f2937; } .gap-by { display:block; color:#6b7280; font-size:12px; }
        .gap-action-link { font-size:13px; margin-top:6px; }
        .gap-form { display:inline-flex; gap:6px; align-items:center; margin:8px 8px 0 0; flex-wrap:wrap; }
        .gap-form select, .gap-form input[type=text] { padding:5px 8px; border:1px solid #d1d5db; border-radius:4px; font-size:13px; }
        .gap-form input[type=text] { min-width:260px; }
        .gap-btn { padding:5px 12px; border-radius:4px; border:1px solid var(--theme-header-color); background: var(--theme-header-color); color:#fff; font-size:13px; cursor:pointer; }
        .gap-btn-outline { background:#fff; color: var(--theme-header-color); }
    </style>
