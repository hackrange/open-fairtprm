<?php /*
   grc-assessment.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-assessment.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color']); ?>;
            --theme-button-color: <?php echo e($theme['button_color']); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color']); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color']); ?>;
            --sidebar-width: <?php echo e($theme['nav_width']); ?>px;
        }
        * { box-sizing: border-box; }
        a { text-decoration: none; }
        a:hover { text-decoration: none; }
        body { margin: 0; font-family: 'Roboto', sans-serif; }
        .page { display: flex; flex-direction: column; min-height: 100vh; }
        .page-header { display: none !important; }
        .top-bar { background: #fff; border-bottom: 1px solid #e5e7eb; padding: 10px 20px; display: flex; justify-content: flex-end; align-items: center; flex-shrink: 0; }
        .user-menu { display: flex; align-items: center; gap: 12px; }
        .user-menu a { color: #333; text-decoration: none; padding: 8px 15px; border-radius: 4px; background: rgba(255,101,67,0.1); transition: background 0.2s; font-size: 14px; }
        .user-menu a:hover { background: rgba(255,101,67,0.2); }
        .main-layout { display: flex; flex: 1 1 auto; min-height: 0; }
        .sidebar { width: var(--sidebar-width) !important; min-width: var(--sidebar-width) !important; max-width: var(--sidebar-width) !important; background: var(--nav-fill-color) !important; padding: 0; flex-shrink: 0; display: flex; flex-direction: column; }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title { color: var(--nav-font-color); font-size: 13px; font-weight: 500; margin-top: 8px; opacity: 0.9; }
        .sidebar-content { flex: 1; padding: 20px 0; overflow-y: auto; }
        .sidebar-section { margin-bottom: 25px; }
        .sidebar-section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: var(--nav-font-color); opacity: 0.5; padding: 0 20px; margin-bottom: 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 10px; padding: 11px 20px; color: var(--nav-font-color); opacity: 0.85; text-decoration: none; font-size: 13px; transition: all 0.2s; border-left: 3px solid transparent; }
        .sidebar-nav li a:hover { background: rgba(255,255,255,0.1); opacity: 1; border-left-color: var(--nav-font-color); }
        .sidebar-nav li a.active { background: rgba(255,255,255,0.15); opacity: 1; border-left-color: var(--nav-font-color); font-weight: 500; }
        .sidebar-nav li a .icon { font-size: 16px; width: 20px; text-align: center; opacity: 0.9; }
        .sidebar-nav li a .badge { margin-left: auto; background: rgba(255,255,255,0.2); color: var(--nav-font-color); font-size: 10px; padding: 2px 7px; border-radius: 10px; }
        .main-content { flex: 1; padding: 35px 40px; background: #f9fafb; min-width: 0; overflow-y: auto; }

        .grc-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .grc-table th { background: #f3f4f6; padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .grc-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: top; }
        .grc-table tr:hover td { background: #f9fafb; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #93c5fd; }

        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 500; text-transform: capitalize; }
        .status-draft { background: #f3f4f6; color: #6b7280; }
        .status-in_progress { background: #dbeafe; color: #1e40af; }
        .status-under_review { background: #fef3c7; color: #92400e; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-archived { background: #e5e7eb; color: #6b7280; }

        .detail-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 20px; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .detail-item { font-size: 13px; }
        .detail-item .label { color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
        .detail-item .value { color: #333; }

        .btn { display: inline-block; padding: 8px 20px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; transition: background 0.2s; }
        .btn-primary { background: var(--theme-button-color, #ff6543); color: #fff; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        .btn-xs { padding: 2px 8px; font-size: 11px; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f3f4f6; }
        .btn-success { background: #28a745; color: #fff; }
        .btn-info { background: #3b82f6; color: #fff !important; }
        .btn-info:hover { opacity: 0.9; text-decoration: none; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-warning { background: #f59e0b; color: #fff; }

        .grc-form { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .grc-form label { display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 4px; }
        .grc-form input, .grc-form select, .grc-form textarea { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; margin-bottom: 12px; font-family: inherit; }
        .grc-form textarea { min-height: 80px; resize: vertical; }
        .grc-form .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; gap: 16px; }

        .question-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 12px; transition: border-color 0.2s; }
        .question-card:hover { border-color: #93c5fd; }

        .domain-tab { display: inline-block; padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 500; text-decoration: none; border: 1px solid #d1d5db; color: #374151; margin: 2px; transition: all 0.2s; }
        .domain-tab:hover { background: #f3f4f6; text-decoration: none; color: #333; }
        .domain-tab.active { background: var(--theme-button-color, #ff6543); color: #fff; border-color: transparent; }

        .maturity-btn-group { display: flex; gap: 2px; }
        .maturity-btn { padding: 4px 10px; border: 1px solid #d1d5db; background: #fff; cursor: pointer; font-size: 12px; font-weight: 600; border-radius: 4px; margin: 0 !important; transition: all 0.2s; }
        .maturity-btn:hover { background: #f3f4f6; }
        .maturity-btn.active.m-1 { background: #dc3545; color: #fff; border-color: #dc3545; }
        .maturity-btn.active.m-2 { background: #f59e0b; color: #fff; border-color: #f59e0b; }
        .maturity-btn.active.m-3 { background: #3b82f6; color: #fff; border-color: #3b82f6; }
        .maturity-btn.active.m-4 { background: #28a745; color: #fff; border-color: #28a745; }
        .maturity-btn.active.m-5 { background: #7c3aed; color: #fff; border-color: #7c3aed; }
        .maturity-btn.active.m-na { background: #6b7280; color: #fff; border-color: #6b7280; }
        .maturity-btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .progress-bar-custom { height: 20px; background: #e5e7eb; border-radius: 10px; overflow: hidden; }
        .progress-bar-fill { height: 100%; background: linear-gradient(90deg, #3b82f6, #28a745); border-radius: 10px; transition: width 0.5s ease; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px; font-weight: 600; }

        .fairscore-big { font-size: 32px; font-weight: 700; }
        .fairscore-good { color: #28a745; }
        .fairscore-ok { color: #f59e0b; }
        .fairscore-low { color: #dc3545; }

        .back-link { display: inline-block; margin-bottom: 16px; color: #6b7280; text-decoration: none; font-size: 13px; }
        .back-link:hover { color: #333; }

        .notes-panel textarea { width: 100%; border: 1px solid #d1d5db; border-radius: 6px; padding: 8px; font-size: 13px; font-family: inherit; resize: vertical; }
        .notes-panel textarea:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,0.15); }

        .gap-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; background: #fee2e2; color: #991b1b; }

        .evidence-section { margin-top: 10px; border-top: 1px solid #e5e7eb; padding-top: 10px; }
        .evidence-section-label { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 6px; }
        .evidence-list { list-style: none; padding: 0; margin: 0 0 8px; }
        .evidence-list li { display: flex; align-items: center; gap: 6px; padding: 5px 8px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 5px; margin-bottom: 3px; font-size: 12px; }
        .evidence-list li .ev-title { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; color: #333; }
        .evidence-list li .ev-meta { color: #9ca3af; font-size: 10px; flex-shrink: 0; }
        .evidence-list li .ev-remove { background: none; border: none; color: #dc3545; cursor: pointer; font-size: 13px; padding: 0 3px; flex-shrink: 0; }
        .evidence-list li .ev-remove:hover { color: #b91c1c; }
        .evidence-upload-row { display: flex; gap: 6px; align-items: center; }
        .evidence-upload-row input[type="file"] { flex: 1; font-size: 11px; }
        .btn-upload { padding: 3px 10px; font-size: 11px; border: 1px solid #3b82f6; background: #eff6ff; color: #1e40af; border-radius: 4px; cursor: pointer; white-space: nowrap; }
        .btn-upload:hover { background: #dbeafe; }
        .btn-upload:disabled { opacity: 0.5; cursor: not-allowed; }
        .validated-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; background: #d1fae5; color: #065f46; }
        .rejected-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; background: #fee2e2; color: #991b1b; }
        .assigned-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; background: #dbeafe; color: #1e40af; }
        .assigned-late-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; background: #fee2e2; color: #991b1b; }
        .assistant-btn { border-color: #8b5cf6 !important; color: #7c3aed !important; }
        .assistant-btn:hover { background: #f5f3ff !important; }
        .guidance-content { background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 6px; padding: 12px 14px; font-size: 12px; line-height: 1.6; color: #374151; }
        .guidance-content h2 { font-size: 13px; font-weight: 700; color: #6d28d9; margin: 10px 0 4px; }
        .guidance-content h2:first-child { margin-top: 0; }
        .guidance-content ul { margin: 0 0 6px 16px; padding: 0; }
        .guidance-content li { margin-bottom: 2px; }
        .btn-rewrite { padding: 4px 10px; font-size: 11px; border: 1px solid #8b5cf6; background: #f5f3ff; color: #6d28d9; border-radius: 4px; cursor: pointer; white-space: nowrap; align-self: flex-start; margin-top: 2px; }
        .btn-rewrite:hover { background: #ede9fe; }
        .btn-rewrite:disabled { opacity: 0.5; cursor: not-allowed; }
        .rewrite-preview { background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 6px; padding: 10px 12px; font-size: 12px; margin-top: 6px; }
        .rewrite-preview .rewrite-text { white-space: pre-wrap; color: #374151; margin-bottom: 8px; }
        .rewrite-preview .rewrite-actions { display: flex; gap: 6px; }
        .autosave-indicator { font-size: 10px; color: #9ca3af; margin-left: 8px; transition: opacity 0.3s; }

        .conformity-select { padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; width: 100%; }

        /* Modal overlay - matching existing GRC pages */
        .grc-modal-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:10000; justify-content:center; align-items:center; }
        .grc-modal-overlay.active { display:flex; }
        .grc-modal { background:#fff; border-radius:10px; width:600px; max-width:92vw; max-height:85vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
        .grc-modal.modal-lg { width:800px; }
        .grc-modal-header { padding:16px 20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; }
        .grc-modal-header h4 { margin:0; font-size:15px; color:#333; }
        .grc-modal-close { background:none; border:none; font-size:22px; cursor:pointer; color:#6b7280; padding:0 4px; line-height:1; }
        .grc-modal-close:hover { color:#333; }
        .grc-modal-body { padding:20px; overflow-y:auto; flex:1; }
        .grc-modal-footer { padding:14px 20px; border-top:1px solid #e5e7eb; display:flex; gap:8px; justify-content:flex-end; }

        .section-header { font-size: 16px; font-weight: 600; color: #333; margin: 24px 0 12px; padding-bottom: 6px; border-bottom: 2px solid #e5e7eb; }

        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }

        @media (max-width: 900px) {
            .detail-grid { grid-template-columns: 1fr; }
            .grc-modal { width: 95vw; }
            .main-content { padding: 20px; }
            .grc-form .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
