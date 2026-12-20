<?php /*
   vendor-annual-review.php: Page styles. Included in place; runs in the page's scope.
*/ ?>
    <style>
        /* Theme variables -- pulled from the database because we're fancy */
        :root {
            --theme-header-color: <?= preg_match('/^#[0-9a-fA-F]{3,6}$/', $theme['header_color']) ? $theme['header_color'] : '#333' ?>;
            --theme-sidebar-color: <?= preg_match('/^#[0-9a-fA-F]{3,6}$/', $theme['sidebar_color']) ? $theme['sidebar_color'] : '#2c3e50' ?>;
            --theme-button-color: <?= preg_match('/^#[0-9a-fA-F]{3,6}$/', $theme['button_color']) ? $theme['button_color'] : '#3498db' ?>;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f5f5f5;
            line-height: 1.6;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--theme-header-color);
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover { text-decoration: underline; }
        .page-header {
            background: white;
            padding: 25px 30px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        .page-subtitle {
            font-size: 14px;
            color: #666;
        }

        /* Alert boxes -- traffic-light style warnings about due dates */
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 14px;
        }
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        /* Vendor context card -- the "here's what you're reviewing" summary */
        .vendor-context {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .vendor-context h3 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }
        .context-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        .context-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .context-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .context-value {
            font-size: 14px;
            color: #333;
        }

        /* The main review form -- where the magic happens */
        .review-form {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 30px;
            border-bottom: 1px solid #eee;
        }
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .form-section h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        .form-section p {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        .form-label .required {
            color: #dc3545;
        }

        /* Radio buttons for yes/no questions -- because dropdowns are overkill */
        .radio-group {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .radio-option input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .radio-option label {
            font-size: 14px;
            color: #333;
            cursor: pointer;
        }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--theme-button-color);
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Stakeholder reassignment section -- hidden by default, shown when "No" is clicked */
        .stakeholder-reassign {
            display: none;
            margin-top: 15px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .stakeholder-reassign.show {
            display: block;
        }

        /* Autocomplete for user search -- rolls its own because why use a library */
        .autocomplete-wrapper {
            position: relative;
        }
        .autocomplete-suggestions {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 6px 6px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
        }
        .autocomplete-suggestion {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
        }
        .autocomplete-suggestion:last-child {
            border-bottom: none;
        }
        .autocomplete-suggestion:hover,
        .autocomplete-suggestion.highlighted {
            background: #f8f9fa;
        }
        .autocomplete-suggestion .name {
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }
        .autocomplete-suggestion .email {
            font-size: 12px;
            color: #666;
            margin-top: 2px;
        }
        .autocomplete-loading {
            padding: 12px 15px;
            text-align: center;
            color: #666;
            font-size: 13px;
        }

        /* The blue highlight box showing who you've selected as the new stakeholder */
        .selected-stakeholder {
            display: none;
            margin-top: 10px;
            padding: 12px;
            background: #e7f5ff;
            border: 1px solid #339af0;
            border-radius: 6px;
        }
        .selected-stakeholder.show {
            display: block;
        }
        .selected-stakeholder .name {
            font-weight: 500;
            color: #1864ab;
            font-size: 14px;
        }
        .selected-stakeholder .email {
            font-size: 12px;
            color: #495057;
            margin-top: 2px;
        }
        .contact-field {
            margin-bottom: 15px;
        }
        .help-text {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }

        /* Current scope display box -- shows the existing product/service description */
        .current-scope-box {
            background: #f0f7ff;
            border: 1px solid #b8d4f0;
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        .current-scope-header {
            background: #e1eef9;
            padding: 12px 15px;
            font-weight: 600;
            font-size: 14px;
            color: #1a5a96;
            border-bottom: 1px solid #b8d4f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .current-scope-icon {
            font-size: 16px;
        }
        .current-scope-content {
            padding: 15px;
            font-size: 14px;
            color: #333;
            line-height: 1.7;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .current-scope-content .no-scope {
            color: #666;
            font-style: italic;
        }

        /* Form action buttons at the bottom */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: var(--theme-button-color);
            color: white;
        }
        .btn-primary:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }
        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            filter: brightness(1.1);
        }

        /* Error message box -- appears when form validation fails */
        .error-message {
            display: none;
            padding: 12px 15px;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 6px;
            margin-top: 20px;
            font-size: 14px;
        }
        .error-message.show {
            display: block;
        }
    </style>
