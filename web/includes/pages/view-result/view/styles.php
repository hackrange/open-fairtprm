<?php /*
   view-result.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color']); ?>;
            --theme-button-color: <?php echo e($theme['button_color']); ?>;
        }

        /* Remove yellow background from navbar pseudo-element */
        nav.rd-navbar.rd-navbar-modern.rd-navbar-modern-1::before,
        nav.rd-navbar.rd-navbar-modern.rd-navbar-static::before {
            display: none !important;
        }
        .view-container {
            padding: 40px 0;
        }
        .section-header {
            
            color: white;
            padding: 15px 25px;
            border-radius: 8px 8px 0 0;
            margin-top: 25px;
        }
        .section-header:first-of-type {
            margin-top: 0;
        }
        .section-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 500;
        }
        .section-content {
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 8px 8px;
            padding: 25px;
        }
        .field-row {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .field-row:last-child {
            border-bottom: none;
        }
        .field-label {
            font-weight: 500;
            color: #666;
            margin-bottom: 8px;
        }
        .field-value {
            color: #333;
            white-space: pre-wrap;
        }
        .empty-value {
            color: #999;
            font-style: italic;
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            display: inline-block;
        }
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
            font-weight: 500;
        }
        .btn-primary {
            background: #ffc211;
            
            color: white;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .print-btn {
            background: #007bff;
            color: white;
        }
        .page-title { font-size: 18px; font-weight: 600; color: #333; }
        @media print {
            .no-print {
                display: none;
            }
            .section-header {
                background: #ff6543 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
        }
        .user-menu a {
            color: #333;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            background: rgba(255,101,67,0.1);
            transition: background 0.2s;
        }
        .user-menu a:hover {
            background: rgba(255,101,67,0.2);
        }
        .rd-navbar-brand {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            background-color: var(--theme-header-color);
            padding: 15px 20px;
            border-radius: 8px;
        }
        .rd-navbar-brand a,
        .rd-navbar-brand div {
            color: white !important;
        }
    </style>
