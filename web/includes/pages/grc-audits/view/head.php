<?php /*
   grc-audits.php: Document head and page styles. Included in place; runs in the page's scope.
*/ ?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-audits.browser_title')); ?></title>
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

        .section-header { font-size: 18px; font-weight: 600; color: #333; margin: 30px 0 16px; padding-bottom: 8px; border-bottom: 2px solid #e5e7eb; }
        .section-header:first-of-type { margin-top: 0; }

        .grc-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        .grc-table th { background: #f3f4f6; padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 600; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .grc-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #333; vertical-align: top; }
        .grc-table tr:hover td { background: #f9fafb; }

        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; align-items: flex-end; }
        .filter-bar label { display: block; font-size: 11px; font-weight: 600; color: #6b7280; text-transform: uppercase; margin-bottom: 4px; }
        .filter-bar select { padding: 7px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; min-width: 140px; }

        .grc-form { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .grc-form label, .grc-form-fields label { display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 4px; }
        .grc-form input, .grc-form select, .grc-form textarea, .grc-form-fields input, .grc-form-fields select, .grc-form-fields textarea { width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; margin-bottom: 12px; font-family: inherit; }
        .grc-form textarea, .grc-form-fields textarea { min-height: 80px; resize: vertical; }
        .grc-form .form-row, .grc-form-fields .form-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; gap: 16px; }
        .grc-form .form-row-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }

        .btn { display: inline-block; padding: 8px 20px; border-radius: 6px; font-size: 13px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; transition: background 0.2s; }
        .btn-primary { background: var(--theme-button-color, #ff6543); color: #fff; }
        .btn-primary:hover { opacity: 0.9; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #374151; }
        .btn-outline:hover { background: #f3f4f6; }
        .btn-success { background: #28a745; color: #fff; }
        .btn-info { background: #3b82f6; color: #fff !important; }
        .btn-info:hover { opacity: 0.9; text-decoration: none; }
        .export-menu { display: none; position: absolute; right: 0; top: 100%; margin-top: 4px; background: #fff; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 100; min-width: 100px; overflow: hidden; }
        .export-menu.show { display: block; }
        .export-menu a { display: block; padding: 8px 16px; font-size: 13px; color: #333; text-decoration: none; }
        .export-menu a:hover { background: #f3f4f6; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .back-link { display: inline-block; margin-bottom: 16px; color: #6b7280; text-decoration: none; font-size: 13px; }
        .back-link:hover { color: #333; }

        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 500; text-transform: capitalize; }
        .status-planning { background: #f3f4f6; color: #6b7280; }
        .status-fieldwork { background: #dbeafe; color: #1e40af; }
        .status-reporting { background: #fef3c7; color: #92400e; }
        .status-remediation { background: #fce7f3; color: #9d174d; }
        .status-closed { background: #d1fae5; color: #065f46; }
        .status-not_assessed { background: #f3f4f6; color: #6b7280; }
        .status-conforming { background: #d1fae5; color: #065f46; }
        .status-non_conforming { background: #fee2e2; color: #991b1b; }
        .status-partially_conforming { background: #fef3c7; color: #92400e; }
        .status-not_applicable { background: #e5e7eb; color: #6b7280; }
        .btn-danger { background: #dc3545; color: #fff; }
        .btn-danger:hover { opacity: 0.9; }

        .severity-critical { color: #991b1b; font-weight: 600; }
        .severity-high { color: #dc3545; font-weight: 600; }
        .severity-medium { color: #f59e0b; }
        .severity-low { color: #3b82f6; }
        .severity-informational { color: #6b7280; }

        .detail-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; margin-bottom: 20px; }
        .detail-card h3 { margin: 0 0 12px; font-size: 15px; color: #333; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .detail-item { font-size: 13px; }
        .detail-item .label { color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase; margin-bottom: 2px; }
        .detail-item .value { color: #333; }

        /* Notes button */
        .btn-notes { padding:3px 10px; border:1px solid #d1d5db; border-radius:4px; font-size:11px; background:#fff; color:#6b7280; cursor:pointer; white-space:nowrap; }
        .btn-notes:hover { background:#f3f4f6; color:#333; }
        .btn-notes.has-notes { background:#dbeafe; color:#1e40af; border-color:#93c5fd; }

        /* Requirement info "?" button */
        .btn-req-info { width:22px; height:22px; border-radius:50%; border:1px solid #93c5fd; background:#eff6ff; color:#3b82f6; font-size:12px; font-weight:700; cursor:pointer; line-height:20px; padding:0; text-align:center; }
        .btn-req-info:hover { background:#3b82f6; color:#fff; }

        /* Modal overlay */
        .grc-modal-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:10000; justify-content:center; align-items:center; }
        .grc-modal-overlay.active { display:flex; }
        .grc-modal { background:#fff; border-radius:10px; width:700px; max-width:92vw; max-height:85vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
        .grc-modal-header { padding:16px 20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; }
        .grc-modal-header h4 { margin:0; font-size:15px; color:#333; }
        .grc-modal-close { background:none; border:none; font-size:22px; cursor:pointer; color:#6b7280; padding:0 4px; line-height:1; }
        .grc-modal-close:hover { color:#333; }
        .grc-modal-body { padding:20px; overflow-y:auto; flex:1; }
        .grc-modal-footer { padding:14px 20px; border-top:1px solid #e5e7eb; display:flex; gap:8px; justify-content:flex-end; }

        /* Notes modal textarea */
        .notes-textarea { width:100%; min-height:160px; border:1px solid #d1d5db; border-radius:6px; padding:10px; font-size:13px; font-family:inherit; resize:vertical; }
        .notes-textarea:focus { outline:none; border-color:#3b82f6; box-shadow:0 0 0 2px rgba(59,130,246,0.15); }

        /* AI refine preview */
        .refine-preview { background:#f0fdf4; border:1px solid #86efac; border-radius:6px; padding:12px; margin-top:12px; font-size:13px; color:#14532d; display:none; }
        .refine-preview-label { font-size:11px; font-weight:600; text-transform:uppercase; color:#059669; margin-bottom:6px; }

        /* Evidence section in notes modal */
        .evidence-section { margin-top:16px; border-top:1px solid #e5e7eb; padding-top:14px; }
        .evidence-section-label { font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; margin-bottom:8px; }
        .evidence-list { list-style:none; padding:0; margin:0 0 10px; }
        .evidence-list li { display:flex; align-items:center; gap:8px; padding:6px 8px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:5px; margin-bottom:4px; font-size:12px; }
        .evidence-list li .ev-icon { font-size:14px; flex-shrink:0; }
        .evidence-list li .ev-info { flex:1; min-width:0; }
        .evidence-list li .ev-title { font-weight:500; color:#333; }
        .evidence-list li .ev-meta { color:#9ca3af; font-size:10px; }
        .evidence-list li .ev-remove { background:none; border:none; color:#dc3545; cursor:pointer; font-size:14px; padding:0 4px; flex-shrink:0; }
        .evidence-list li .ev-remove:hover { color:#b91c1c; }
        .evidence-upload-row { display:flex; gap:8px; align-items:center; }
        .evidence-upload-row input[type="file"] { flex:1; font-size:12px; }
        .btn-upload { padding:4px 12px; font-size:11px; border:1px solid #3b82f6; background:#eff6ff; color:#1e40af; border-radius:4px; cursor:pointer; white-space:nowrap; }
        .btn-upload:hover { background:#dbeafe; }
        .btn-upload:disabled { opacity:0.5; cursor:not-allowed; }

        /* Requirement detail modal body */
        .req-detail-content h5 { font-size:13px; font-weight:600; color:#1e40af; margin:14px 0 6px; }
        .req-detail-content h5:first-child { margin-top:0; }
        .req-detail-content p { font-size:13px; color:#374151; margin:0 0 8px; line-height:1.5; }
        .req-detail-content ul { margin:4px 0 10px 18px; padding:0; font-size:13px; }
        .req-detail-content li { margin-bottom:4px; color:#374151; line-height:1.5; }

        .btn-ai { background:linear-gradient(135deg,#8b5cf6,#6366f1); color:#fff; border:none; padding:6px 14px; border-radius:5px; font-size:12px; cursor:pointer; }
        .btn-ai:hover { opacity:0.9; }
        .btn-ai:disabled { opacity:0.5; cursor:not-allowed; }

        .spinner-sm { display:inline-block; width:14px; height:14px; border:2px solid #fff; border-top-color:transparent; border-radius:50%; animation:spin .6s linear infinite; vertical-align:middle; margin-right:4px; }
        @keyframes spin { to { transform:rotate(360deg); } }

        @media (max-width: 900px) {
            .grc-form .form-row, .grc-form-fields .form-row, .grc-form .form-row-3 { grid-template-columns: 1fr; }
            .detail-grid { grid-template-columns: 1fr; }
            .filter-bar { flex-direction: column; }
            .grc-modal { width: 95vw; }
        }
        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }
    </style>
</head>
