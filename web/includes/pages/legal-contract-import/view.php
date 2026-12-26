<?php // Legal > Contracts > Import executed contracts: the page. Page scope variables; see legal-contract-import.php. ?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.imp_heading')); ?> - <?php echo e(t('contracts.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include dirname(__DIR__, 2) . '/partials/legal_page_styles.php'; ?>
    <style>
        .clm-back { font-size:13px; color:#6b7280; text-decoration:none; }
        .clm-note { font-size:13px; color:#6b7280; margin: -6px 0 16px; }
        .imp-card { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:16px 20px; margin-bottom:16px; }
        .imp-card h2 { font-size:16px; margin:0 0 8px; }
        .imp-row { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
        .imp-row label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .imp-table { width:100%; border-collapse:collapse; font-size:13px; margin-top:10px; }
        .imp-table th { text-align:left; font-size:12px; color:#6b7280; border-bottom:1px solid #e5e7eb; padding:6px 8px; }
        .imp-table td { border-bottom:1px solid #f3f4f6; padding:6px 8px; vertical-align:top; }
        .imp-table ul { margin:0; padding-left:16px; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-good { background:#d1fae5; color:#065f46; }
        .clm-warn { background:#fef3c7; color:#92400e; }
        .clm-bad { background:#fee2e2; color:#991b1b; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 16px; font-size:13px; cursor:pointer; text-decoration:none; display:inline-block; }
        .clm-btn-outline { background:#fff; color:#374151; border:1px solid #d1d5db; }
        .clm-small { font-size:12px; color:#6b7280; }
        .clm-banner { padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border:1px solid; }
        .clm-banner-ok { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
        .clm-banner-err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'legal_contracts'; include dirname(__DIR__, 2) . '/sidebar_nav.php'; ?>

            <main class="main-content">
                <a class="clm-back" href="legal-contracts.php">&larr; <?php echo e(t('contracts.back')); ?></a>
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('contracts.imp_heading')); ?></h1>
                </div>
                <p class="clm-note"><?php echo e(t('contracts.imp_intro')); ?></p>

                <?php if (is_array($impFlash)): ?>
                <div class="clm-banner <?php echo $impFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="impFlash" role="status"><?php echo e(t((string)$impFlash[1], ...array_map('strval', array_slice($impFlash, 2)))); ?></div>
                <?php endif; ?>

                <?php if ($impMayImport): ?>
                <div class="imp-card" id="impUpload">
                    <h2><?php echo e(t('contracts.imp_upload_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.imp_upload_help', ContractImportService::MAX_ROWS, (int)(ContractService::MAX_BYTES / 1048576), $impMaxMb)); ?></p>
                    <p class="clm-small"><a class="clm-btn clm-btn-outline" id="impTemplate" href="legal-contract-import.php?download=template"><?php echo e(t('contracts.imp_template')); ?></a>
                        <a class="clm-btn clm-btn-outline" id="impCsv" href="legal-contract-import.php?download=csv"><?php echo e(t('contracts.imp_template_csv')); ?></a>
                        <?php echo e(t('contracts.imp_template_help')); ?></p>
                    <form method="post" action="legal-contract-import.php" enctype="multipart/form-data" class="imp-row" id="impForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="upload">
                        <div><label for="import_file"><?php echo e(t('contracts.imp_file')); ?></label>
                            <input type="file" id="import_file" name="import_file" accept=".zip,.csv,application/zip,text/csv" required></div>
                        <div><label for="date_order"><?php echo e(t('contracts.imp_date_order')); ?></label>
                            <select id="date_order" name="date_order">
                                <option value=""><?php echo e(t('contracts.imp_date_order_none')); ?></option>
                                <option value="mdy"><?php echo e(t('contracts.imp_date_order_mdy')); ?></option>
                                <option value="dmy"><?php echo e(t('contracts.imp_date_order_dmy')); ?></option>
                            </select></div>
                        <button type="submit" class="clm-btn" id="impUploadBtn"><?php echo e(t('contracts.imp_check')); ?></button>
                    </form>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/waiting.php'; ?>

                <?php if ($impB): $impSt = (string)$impB['status']; ?>
                <div class="imp-card" id="impBatch" data-batch="<?php echo (int)$impB['id']; ?>" data-status="<?php echo e($impSt); ?>">
                    <h2><?php echo e(t('contracts.imp_batch_heading', (int)$impB['id'], (string)$impB['file_name'])); ?>
                        <span class="clm-pill <?php echo $impSt === 'imported' ? 'clm-good' : ($impSt === 'discarded' ? '' : 'clm-warn'); ?>" id="impStatus"><?php echo e(t('contracts.imp_st_' . $impSt)); ?></span></h2>
                    <p class="clm-small" style="margin-top:0;" id="impCounts"><?php echo e(t('contracts.imp_counts', (int)$impB['row_count'], (int)$impB['ready_count'], (int)$impB['imported_count'],
                        (string)($impB['created_by_name'] ?? '-'), ContractService::localTime((string)$impB['created_at']))); ?></p>
                    <?php if ($impSt === 'queued'): ?>
                    <p class="clm-small" id="impRunning"><?php echo e(t('contracts.imp_running', (string)($impB['imported_by_name'] ?? '-'))); ?>
                        <a href="legal-contract-import.php?batch=<?php echo (int)$impB['id']; ?>"><?php echo e(t('contracts.imp_reload')); ?></a></p>
                    <?php endif; ?>
                    <table class="imp-table" id="impRows">
                        <thead><tr><?php if ($impSt === 'preview' && $impAttOn): ?><th><input type="checkbox" form="impSelForm" data-select-all="rows[]" id="impAllRows" aria-label="<?php echo e(t('contracts.att_select_all')); ?>"></th><?php endif; ?><th><?php echo e(t('contracts.imp_col_row')); ?></th><th><?php echo e(t('contracts.imp_col_contract')); ?></th><th><?php echo e(t('contracts.imp_col_vendor')); ?></th>
                            <th><?php echo e(t('contracts.imp_col_file')); ?></th><th><?php echo e(t('contracts.imp_col_status')); ?></th><th><?php echo e(t('contracts.imp_col_notes')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($impRows as $r): $f = $r['fields']; ?>
                        <tr data-row="<?php echo (int)$r['row_no']; ?>" data-status="<?php echo e($r['status']); ?>" data-match="<?php echo e($r['vendor_match']); ?>">
                            <?php if ($impSt === 'preview' && $impAttOn): ?><td><input type="checkbox" form="impSelForm" name="rows[]" value="<?php echo (int)$r['id']; ?>" aria-label="<?php echo e(t('contracts.att_select_row', (int)$r['row_no'])); ?>"></td><?php endif; ?>
                            <td><?php echo (int)$r['row_no']; ?></td>
                            <td><?php if ($r['contract_id'] && $r['contract_visible']): ?><a href="legal-contract.php?id=<?php echo (int)$r['contract_id']; ?>"><?php echo e((string)($f['title'] ?? '')); ?></a><?php else: ?><?php echo e((string)($f['title'] ?? '')); ?><?php endif; ?>
                                <?php if (($f['external_ref'] ?? '') !== ''): ?><div class="clm-small"><?php echo e($f['external_ref']); ?></div><?php endif; ?>
                                <div class="clm-small imp-dates"><?php echo e(t('contracts.imp_dates', ($f['effective_date'] ?? '') ?: '?', ($f['expiration_date'] ?? '') ?: (($f['renewal_type'] ?? '') === 'evergreen' ? t('contracts.imp_no_end') : '?'))); ?></div>
                                <div class="clm-small"><?php echo e(t('contracts.type_' . (in_array($f['contract_type'] ?? '', ContractService::TYPES, true) ? $f['contract_type'] : 'other'))); ?> &middot; <?php echo e(in_array($f['status'] ?? '', ContractImportService::STATUSES, true) ? t('contracts.imp_st_row_' . $f['status']) : '?'); ?></div></td>
                            <td>
                                <?php if ($impSt === 'preview' && in_array($r['vendor_match'], ['ambiguous', 'chosen'], true) && $r['vendor_candidates']): ?>
                                <form method="post" action="legal-contract-import.php" class="imp-row imp-choose">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="choose">
                                    <input type="hidden" name="batch_id" value="<?php echo (int)$impB['id']; ?>">
                                    <input type="hidden" name="row_id" value="<?php echo (int)$r['id']; ?>">
                                    <select name="vendor_id" aria-label="<?php echo e(t('contracts.imp_choose')); ?>">
                                        <option value="0"><?php echo e(t('contracts.imp_no_vendor')); ?></option>
                                        <?php foreach ($r['vendor_candidates'] as $v): ?><option value="<?php echo (int)$v; ?>"<?php echo (int)$r['vendor_request_id'] === (int)$v ? ' selected' : ''; ?>><?php echo e($impNames[$v] ?? ('#' . $v)); ?></option><?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="clm-btn clm-btn-outline" style="padding:4px 10px;"><?php echo e(t('contracts.imp_choose')); ?></button>
                                </form>
                                <?php elseif ($r['vendor_request_id']): ?>
                                <?php echo e((string)$r['vendor_name']); ?><div class="clm-small"><?php echo e(t('contracts.imp_m_' . preg_replace('/[^a-z_]/', '', $r['vendor_match']))); ?></div>
                                <?php else: ?>
                                <span class="clm-small"><?php echo e(t('contracts.imp_no_vendor')); ?></span><?php if (($f['counterparty_name'] ?? '') !== ''): ?><div><?php echo e($f['counterparty_name']); ?></div><?php endif; ?>
                                <?php endif; ?>
                                <?php $impProp = $r; require __DIR__ . '/proposal.php'; ?>
                            </td>
                            <td><?php if ($r['file_name'] !== ''): ?><?php echo e($r['file_name']); ?><div class="clm-small"><?php echo e(number_format((int)$r['file_size'] / 1024, 0)); ?> KB<?php if ($r['signature_verdict'] !== ''): ?> &middot; <?php echo e(t('contracts.imp_sig_' . preg_replace('/[^a-z_]/', '', $r['signature_verdict']))); ?><?php endif; ?></div>
                                <?php elseif (($f['file'] ?? '') === ''): ?><span class="clm-small"><?php echo e(t('contracts.imp_no_file')); ?></span><?php endif; ?></td>
                            <td><span class="clm-pill <?php echo $r['status'] === 'imported' ? 'clm-good' : ($r['status'] === 'ready' ? '' : 'clm-bad'); ?>"><?php echo e(t('contracts.imp_rs_' . $r['status'])); ?></span>
                                <?php if ($r['contract_inactive']): ?><span class="clm-pill clm-warn imp-inactive"><?php echo e(t('contracts.act_inactive')); ?></span><?php endif; ?></td>
                            <td><?php if ($r['errors'] || $r['message'] !== ''): ?><ul class="imp-errors">
                                <?php foreach ($r['errors'] as $er): ?><li><?php echo e(impErr((array)$er)); ?></li><?php endforeach; ?>
                                <?php if ($r['message'] !== ''): ?><li><?php echo e(t((string)$r['message'])); ?></li><?php endif; ?>
                            </ul><?php endif; ?>
<?php $impAsks = $impSt === 'preview' ? ContractImportService::asks($r['errors']) : []; require __DIR__ . '/questions.php'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($impSt === 'preview' && $impAttOn): ?>
                    <form method="post" action="legal-contract-import.php" class="imp-row" id="impSelForm" style="margin-top:10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="batch_id" value="<?php echo (int)$impB['id']; ?>">
                        <span class="clm-small"><?php echo e(t('contracts.att_selected_rows')); ?></span>
                        <button type="submit" name="op" value="propose" class="clm-btn clm-btn-outline" id="impPropose"><?php echo e(t('contracts.att_button')); ?></button>
                        <button type="submit" name="op" value="accept" class="clm-btn clm-btn-outline" id="impAccept"><?php echo e(t('contracts.att_accept')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($impSt === 'preview'): ?>
                    <form method="post" action="legal-contract-import.php" class="imp-row" id="impGoForm" style="margin-top:14px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="queue">
                        <input type="hidden" name="batch_id" value="<?php echo (int)$impB['id']; ?>">
                        <label class="clm-small" style="font-weight:400;"><input type="checkbox" name="confirm" value="1" required id="impConfirm"> <?php echo e(t('contracts.imp_confirm', (int)$impB['ready_count'])); ?></label>
                        <button type="submit" class="clm-btn" id="impGo"<?php echo (int)$impB['ready_count'] === 0 ? ' disabled' : ''; ?>><?php echo e(t('contracts.imp_go', (int)$impB['ready_count'])); ?></button>
                    </form>
                    <form method="post" action="legal-contract-import.php" id="impDiscardForm" style="margin-top:8px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="discard">
                        <input type="hidden" name="batch_id" value="<?php echo (int)$impB['id']; ?>">
                        <button type="submit" class="clm-btn clm-btn-outline" id="impDiscard"><?php echo e(t('contracts.imp_discard')); ?></button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($impHistory): ?>
                <div class="imp-card" id="impHistory">
                    <h2><?php echo e(t('contracts.imp_history')); ?></h2>
                    <table class="imp-table">
                        <thead><tr><th>#</th><th><?php echo e(t('contracts.imp_col_file')); ?></th><th><?php echo e(t('contracts.imp_col_status')); ?></th><th><?php echo e(t('contracts.imp_col_rows')); ?></th><th><?php echo e(t('contracts.imp_col_by')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($impHistory as $h): ?>
                        <tr data-batch="<?php echo (int)$h['id']; ?>"><td><?php if ((int)$h['created_by'] === (int)$clmCtx['uid']): ?><a href="legal-contract-import.php?batch=<?php echo (int)$h['id']; ?>"><?php echo (int)$h['id']; ?></a><?php else: ?><?php echo (int)$h['id']; ?><?php endif; ?></td><td><?php echo e($h['file_name']); ?></td>
                            <td><?php echo e(t('contracts.imp_st_' . $h['status'])); ?></td>
                            <td><?php echo e(t('contracts.imp_hist_rows', (int)$h['row_count'], (int)$h['ready_count'], (int)$h['imported_count'])); ?></td>
                            <td><?php echo e((string)($h['created_by_name'] ?? '-')); ?>, <?php echo e(ContractService::localTime((string)$h['created_at'])); ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <?php include dirname(__DIR__, 2) . '/scroll_to_top.php'; ?>
    <script src="app/js/contract-import.js"></script>
</body>
</html>
