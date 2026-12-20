<?php /*
   download-pdf.php: Page and print styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        /* Print-specific styles */
        @media print {
            @page {
                size: letter;
                margin: 0.75in 0.5in;
            }

            body {
                margin: 0;
                padding: 0;
            }

            .page-break {
                page-break-after: always;
            }

            .no-print {
                display: none !important;
            }

            .print-only {
                display: block !important;
            }
        }

        /* Screen-only styles */
        @media screen {
            .print-only {
                display: none !important;
            }
        }

        /* General styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11pt;
            line-height: 1.6;
            color: #333;
            background: #fff;
        }

        .container {
            max-width: 8.5in;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header styles */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 3px solid #ff6543;
            margin-bottom: 15px;
        }

        .report-header .logo {
            width: 209px;
            height: 39px;
            object-fit: contain;
        }

        .report-header .report-info {
            text-align: right;
        }

        .report-header .report-info h1 {
            font-size: 20pt;
            color: #000000;
            margin-bottom: 5px;
        }

        .report-header .report-info .subtitle {
            font-size: 12pt;
            color: #666;
            font-weight: 600;
        }

        .report-header .report-info p {
            font-size: 9pt;
            color: #999;
            margin-top: 3px;
        }

        /* Vendor title */
        .vendor-title {
            background: #000000;
            color: white;
            padding: 12px 20px;
            margin-bottom: 15px;
            border-radius: 6px;
            text-align: center;
        }

        .vendor-title h2 {
            font-size: 18pt;
            margin-bottom: 5px;
        }

        .vendor-title .subtitle {
            font-size: 10pt;
            opacity: 0.9;
        }

        /* FAIR Results Box */
        .fair-results {
            background: #f8f9fa;
            border: 3px solid #ff6543;
            border-radius: 6px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .fair-results h3 {
            color: #ff6543;
            font-size: 14pt;
            margin-bottom: 12px;
            text-align: center;
            border-bottom: 2px solid #ffc211;
            padding-bottom: 8px;
        }

        .fair-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-top: 12px;
        }

        .fair-metric {
            background: white;
            padding: 10px 12px;
            border-radius: 4px;
            border-left: 4px solid #ffc211;
        }

        .fair-metric .label {
            font-size: 8pt;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 4px;
        }

        .fair-metric .value {
            font-size: 14pt;
            font-weight: bold;
            color: #333;
        }

        .fair-metric .description {
            font-size: 7pt;
            color: #999;
            margin-top: 2px;
            font-style: italic;
        }

        .risk-level-box {
            background: white;
            padding: 12px;
            border-radius: 4px;
            border: 2px solid <?php echo $riskColor; ?>;
            text-align: center;
        }

        .risk-level-box .label {
            font-size: 9pt;
            color: #666;
            margin-bottom: 5px;
        }

        .risk-level-box .value {
            font-size: 20pt;
            font-weight: bold;
            color: <?php echo $riskColor; ?>;
        }

        /* Executive Summary Section */
        .executive-summary {
            background: white;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 18px;
            margin-bottom: 20px;
        }

        .executive-summary h3 {
            color: #ff6543;
            font-size: 13pt;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0f0f0;
        }

        .executive-summary h4 {
            color: #333;
            font-size: 11pt;
            margin-top: 15px;
            margin-bottom: 8px;
        }

        .executive-summary p {
            margin-bottom: 10px;
            text-align: justify;
            font-size: 10pt;
            line-height: 1.5;
        }

        .executive-summary ul {
            margin-left: 18px;
            margin-bottom: 12px;
        }

        .executive-summary li {
            margin-bottom: 6px;
            font-size: 10pt;
            line-height: 1.5;
        }

        .executive-summary strong {
            font-weight: 600;
        }

        /* Section styles */
        .section {
            margin-bottom: 15px;
        }

        .section-header {
            background: #000000;
            color: white;
            padding: 8px 15px;
            font-size: 10pt;
            font-weight: 600;
            margin-bottom: 10px;
            border-radius: 4px;
        }

        .field {
            margin-bottom: 8px;
            padding: 8px 10px;
            background: #f8f9fa;
            border-left: 3px solid #ffc211;
            border-radius: 3px;
        }

        .field-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 3px;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .field-value {
            color: #333;
            font-size: 9pt;
            line-height: 1.4;
        }

        /* Compact vendor profile for page 1 */
        .vendor-profile-compact {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }

        .vendor-profile-compact .field {
            margin-bottom: 0;
        }

        /* Print button */
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 30px;
            background: #ffc211;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14pt;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(255, 194, 17, 0.3);
            z-index: 1000;
        }

        .print-button:hover {
            background: #e6ae0f;
        }

        .generate-button {
            position: fixed;
            top: 80px;
            right: 20px;
            padding: 12px 24px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 12pt;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
            z-index: 1000;
        }

        .generate-button:hover {
            background: #218838;
        }

        .alert-message {
            position: fixed;
            top: 260px;
            right: 20px;
            max-width: 300px;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 11pt;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .summary-placeholder {
            background: #fff3cd;
            border: 2px dashed #ffc107;
            padding: 30px;
            text-align: center;
            border-radius: 8px;
            color: #856404;
        }

        .summary-placeholder h4 {
            color: #856404;
            margin-bottom: 10px;
        }

        /* Footer */
        .report-footer {
            margin-top: 30px;
            padding-top: 12px;
            border-top: 2px solid #e0e0e0;
            text-align: center;
            font-size: 9pt;
            color: #999;
        }

        .confidential-notice {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            margin: 15px 0 10px 0;
            border-radius: 4px;
            text-align: center;
            font-weight: 600;
            font-size: 9pt;
            color: #856404;
        }
    </style>
