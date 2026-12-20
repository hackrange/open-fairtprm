<?php /*
   vendor-assessment.php: Second half of the page styles (closes the style element and head). Included in place; runs
   in the page's scope.
*/ ?>
        .button-group-option {
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-weight: normal;
            padding: 10px 18px;
            border: 2px solid #e5e7eb;
            border-radius: 25px;
            transition: all 0.2s;
            font-size: 14px;
            color: #333;
            background: white;
        }
        .button-group-option:hover {
            border-color: var(--theme-header-color, #22c55e);
            background: rgba(0,0,0,0.02);
        }
        .button-group-option input[type="radio"] { display: none; }
        .button-group-option input[type="checkbox"] { display: none; }
        .button-group-option.selected {
            border-color: var(--theme-header-color, #22c55e);
            background: rgba(34,197,94,0.08);
            font-weight: 500;
        }
        .button-group-container + .question-check {
            top: 12px;
        }

        /* File upload drop zone -- click or drag to upload */
        .file-upload {
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .file-upload:hover {
            border-color: var(--primary-color);
            background: rgba(255,101,67,0.02);
        }
        .file-upload.has-file {
            border-color: #22c55e;
            background: #f0fdf4;
        }
        .file-upload input {
            display: none;
        }
        .file-upload-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        .file-upload-text {
            color: #666;
            font-size: 14px;
        }
        .file-upload-text strong {
            color: var(--primary-color);
        }

        /* Navigation buttons (Previous / Next / Submit) */
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e5e7eb;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        .btn-primary:hover {
            filter: brightness(1.1);
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .btn-success {
            background: #22c55e;
            color: white;
        }
        .btn-success:hover {
            background: #16a34a;
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* The little floating "Saving..." indicator in the bottom-right corner */
        .autosave-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 10px 18px;
            border-radius: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        .autosave-indicator.show {
            opacity: 1;
            transform: translateY(0);
        }
        .autosave-indicator.saving {
            color: #f59e0b;
        }
        .autosave-indicator.saved {
            color: #22c55e;
        }
        .autosave-indicator.error {
            color: #ef4444;
        }

        /* Certificate upload modal -- pops up asking if they have an ISO cert */
        .cert-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .cert-modal-overlay.show {
            display: flex;
        }
        .cert-modal {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .cert-modal h2 {
            margin: 0 0 15px 0;
            color: #333;
        }
        .cert-modal p {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        .cert-modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 20px;
        }
        .cert-modal-buttons .btn {
            min-width: 120px;
        }
        .cert-modal-upload {
            display: none;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        .cert-modal-upload.show {
            display: block;
        }

        /* Incomplete questions modal */
        .incomplete-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .incomplete-modal-overlay.show {
            display: flex;
        }
        .incomplete-modal {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .incomplete-modal h2 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 1.3em;
        }
        .incomplete-modal .modal-subtitle {
            color: #666;
            margin: 0 0 20px 0;
            font-size: 0.95em;
        }
        .incomplete-modal .modal-body {
            overflow-y: auto;
            flex: 1;
            margin-bottom: 20px;
        }
        .incomplete-modal .section-group {
            margin-bottom: 16px;
        }
        .incomplete-modal .section-group-header {
            font-weight: 600;
            color: #1a365d;
            font-size: 0.95em;
            padding: 6px 0;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 6px;
        }
        .incomplete-modal .question-link {
            display: block;
            padding: 8px 12px;
            color: #2563eb;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.9em;
            cursor: pointer;
            transition: background 0.15s;
        }
        .incomplete-modal .question-link-parent {
            display: block;
            font-size: 12px;
            color: #6b7280;
            margin-top: 2px;
        }
        .question .missing-note {
            margin: 4px 0 8px;
            padding: 6px 10px;
            border-left: 3px solid #ef4444;
            background: #fef2f2;
            color: #991b1b;
            font-size: 13px;
            border-radius: 4px;
        }
        .incomplete-modal .question-link:hover {
            background: #eff6ff;
        }
        .incomplete-modal .question-link::before {
            content: "\25cb";
            margin-right: 8px;
            color: #ef4444;
        }
        .incomplete-modal .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        /* Certificate upload section (the full-page version, not the modal) */
        .certificate-section {
            text-align: center;
            padding: 40px 20px;
        }
        .certificate-section h2 {
            margin-bottom: 15px;
        }
        .certificate-section p {
            color: #666;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .certificate-section .or-divider {
            display: flex;
            align-items: center;
            margin: 30px 0;
            color: #999;
        }
        .certificate-section .or-divider::before,
        .certificate-section .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }
        .certificate-section .or-divider span {
            padding: 0 15px;
            font-size: 14px;
        }

        /* Completed view -- the "you're done, go home" screen */
        .completed-message {
            text-align: center;
            padding: 60px 20px;
        }
        .completed-message .icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        .completed-message h2 {
            color: #22c55e;
            margin-bottom: 10px;
        }
        .completed-message p {
            color: #666;
            max-width: 500px;
            margin: 0 auto;
        }

        /* Responsive styles -- make it work on phones too */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            .form-card {
                padding: 20px;
            }
            .section-list {
                flex-direction: column;
            }
            .section-item {
                justify-content: flex-start;
            }
            .nav-buttons {
                flex-direction: column;
            }
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
